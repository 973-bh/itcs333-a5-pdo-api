<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

function send_json(int $status, mixed $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function get_id(): ?int
{
    $id = $_GET['id'] ?? null;

    if ($id === null || filter_var($id, FILTER_VALIDATE_INT) === false) {
        return null;
    }

    return (int) $id;
}

function get_json_body(): array
{
    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        send_json(422, ['error' => 'validation', 'fields' => ['body' => 'Invalid JSON']]);
    }

    return $data;
}

function validate_product(array $data): array
{
    $errors = [];

    if (!isset($data['name']) || !is_string($data['name']) || trim($data['name']) === '') {
        $errors['name'] = 'Name is required.';
    } elseif (mb_strlen($data['name']) > 100) {
        $errors['name'] = 'Name must be 1-100 characters.';
    }

    if (!isset($data['price']) || !is_int($data['price']) && !is_float($data['price'])) {
        $errors['price'] = 'Price is required.';
    } elseif ($data['price'] < 0) {
        $errors['price'] = 'Price must be 0 or greater.';
    }

    if (isset($data['stock'])) {
        if (!is_int($data['stock']) || $data['stock'] < 0) {
            $errors['stock'] = 'Stock must be an integer 0 or greater.';
        }
    }

    return $errors;
}

if ($method === 'GET') {

    $id = get_id();

    if ($id !== null) {
        $stmt = $pdo->prepare(
            'SELECT id, name, price, stock FROM products WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product === false) {
            send_json(404, ['error' => 'not found']);
        }

        send_json(200, $product);
    }

    $stmt = $pdo->prepare(
        'SELECT id, name, price, stock FROM products ORDER BY id'
    );
    $stmt->execute();

    send_json(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

if ($method === 'POST') {

    $data = get_json_body();
    $errors = validate_product($data);

    if (!empty($errors)) {
        send_json(422, [
            'error' => 'validation',
            'fields' => $errors
        ]);
    }

    $name = trim($data['name']);
    $price = $data['price'];
    $stock = $data['stock'] ?? 0;

    $stmt = $pdo->prepare(
        'INSERT INTO products (name, price, stock)
         VALUES (:name, :price, :stock)'
    );

    $stmt->execute([
        'name' => $name,
        'price' => $price,
        'stock' => $stock
    ]);

    $id = (int) $pdo->lastInsertId();

    $stmt = $pdo->prepare(
        'SELECT id, name, price, stock FROM products WHERE id = :id'
    );
    $stmt->execute(['id' => $id]);

    send_json(201, $stmt->fetch(PDO::FETCH_ASSOC));
}

if ($method === 'PUT') {

    $id = get_id();

    if ($id === null) {
        send_json(404, ['error' => 'not found']);
    }

    $stmt = $pdo->prepare('SELECT id FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->fetch() === false) {
        send_json(404, ['error' => 'not found']);
    }

    $data = get_json_body();
    $errors = validate_product($data);

    if (!empty($errors)) {
        send_json(422, [
            'error' => 'validation',
            'fields' => $errors
        ]);
    }

    $name = trim($data['name']);
    $price = $data['price'];
    $stock = $data['stock'] ?? 0;

    $stmt = $pdo->prepare(
        'UPDATE products
         SET name = :name, price = :price, stock = :stock
         WHERE id = :id'
    );

    $stmt->execute([
        'name' => $name,
        'price' => $price,
        'stock' => $stock,
        'id' => $id
    ]);

    $stmt = $pdo->prepare(
        'SELECT id, name, price, stock FROM products WHERE id = :id'
    );
    $stmt->execute(['id' => $id]);

    send_json(200, $stmt->fetch(PDO::FETCH_ASSOC));
}

if ($method === 'DELETE') {

    $id = get_id();

    if ($id === null) {
        send_json(404, ['error' => 'not found']);
    }

    $stmt = $pdo->prepare('SELECT id FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->fetch() === false) {
        send_json(404, ['error' => 'not found']);
    }

    $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);

    send_json(200, ['deleted' => true]);
}

send_json(405, ['error' => 'method not allowed']);
<?php
// "Dev" customer API: unauthenticated PII leak via a dev vhost.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$customers = [
    1 => ['id' => 1, 'name' => 'Avery Stone', 'email' => 'avery.stone@example.com', 'tel' => '555-0101', 'ssn' => '222-33-4444'],
    2 => ['id' => 2, 'name' => 'Morgan Lee', 'email' => 'morgan.lee@example.com', 'tel' => '555-0102', 'ssn' => '111-22-3333'],
    3 => ['id' => 3, 'name' => 'Jordan Park', 'email' => 'jordan.park@example.com', 'tel' => '555-0103', 'ssn' => '333-44-5555'],
];

header('Content-Type: application/json');

if ($path === '/api/customers/' || $path === '/api/customers') {
    if (!isset($_GET['customer_id']) || $_GET['customer_id'] === '') {
        http_response_code(400);
        echo json_encode(['customer_id is required']);
        exit;
    }
    $id = (int)$_GET['customer_id'];
    if (isset($customers[$id])) {
        echo json_encode($customers[$id]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
    }
    exit;
}

if ($path === '/') {
    echo json_encode(['server' => 'dev-api', 'endpoints' => ['/api/customers/?customer_id=']]);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'not found']);

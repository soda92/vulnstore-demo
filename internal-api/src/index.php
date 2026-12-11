<?php
// "Internal" orders API. Not published through the proxy; reachable only
// from other containers (i.e. via the store SSRF).
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$orders = [
    '4dbc51716426d49f524e10d4437a5f5a' => [
        'id' => '4dbc51716426d49f524e10d4437a5f5a',
        'customer' => [
            'id' => 1, 'name' => 'Avery Stone', 'email' => 'avery.stone@example.com', 'tel' => '555-0101',
            'address' => ['line_1' => '100 Market Street', 'city' => 'Metropolis', 'state' => 'Example', 'zipcode' => '00001'],
        ],
        'items' => [['name' => 'Sticker Pack', 'cost' => '15.00']],
        'payment' => ['type' => 'Visa', 'number' => '4000000000000003', 'expires' => '05/2027', 'CVV2' => '123'],
    ],
    '5ae19241b4b55a360e677fdd9084c21c' => [
        'id' => '5ae19241b4b55a360e677fdd9084c21c',
        'customer' => [
            'id' => 2, 'name' => 'Morgan Lee', 'email' => 'morgan.lee@example.com', 'tel' => '555-0102',
            'address' => ['line_1' => '123 Example Street', 'city' => 'Springfield', 'state' => 'Example', 'zipcode' => '00000'],
        ],
        'items' => [['name' => 'Hoodie + Tee', 'cost' => '25.00']],
        'payment' => ['type' => 'MasterCard', 'number' => '4000000000000002', 'expires' => '01/2027', 'CVV2' => '456'],
    ],
    '70ac2193c8049fcea7101884fddef58e' => [
        'id' => '70ac2193c8049fcea7101884fddef58e',
        'customer' => [
            'id' => 3, 'name' => 'Jordan Park', 'email' => 'jordan.park@example.com', 'tel' => '555-0103',
            'address' => ['line_1' => '789 Demo Avenue', 'city' => 'Rivertown', 'state' => 'Example', 'zipcode' => '11111'],
        ],
        'items' => [['name' => 'Sticker Pack', 'cost' => '15.00']],
        'payment' => ['type' => 'Visa', 'number' => '4000000000000004', 'expires' => '12/2027', 'CVV2' => '789'],
    ],
];

header('Content-Type: application/json');

if ($path === '/') {
    echo json_encode(['server' => 'internal-api', 'endpoints' => ['/orders']]);
    exit;
}

if ($path === '/orders') {
    $out = [];
    foreach ($orders as $hash => $o) {
        $out[] = ['id' => $hash, 'endpoint' => '/orders/' . $hash];
    }
    echo json_encode($out);
    exit;
}

if (preg_match('#^/orders/([a-f0-9]{32})$#', $path, $m)) {
    if (isset($orders[$m[1]])) {
        echo json_encode($orders[$m[1]]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
    }
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Unknown Endpoint']);

<?php
// Stock service. The `?xml` query parameter switches it into XML mode:
// it parses the body before validating the token and reflects the token
// value in the error message -> in-band XXE.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$products = [
    1 => ['id' => 1, 'name' => 'Hoodie + Tee', 'stock' => 56],
    2 => ['id' => 2, 'name' => 'Sticker Pack', 'stock' => 120],
    3 => ['id' => 3, 'name' => 'Mug', 'stock' => 34],
    4 => ['id' => 4, 'name' => 'Cap', 'stock' => 12],
];

header('Content-Type: application/json');

if ($path === '/') {
    echo json_encode(['server' => 'stock', 'endpoints' => [['url' => '/product']]]);
    exit;
}

if (preg_match('#^/product/([0-9]+)$#', $path, $m)) {
    $id = (int)$m[1];

    if (isset($_GET['xml'])) {
        $body = file_get_contents('php://input');
        libxml_disable_entity_loader(false); // PHP 7.4: allow external entities
        $xml = @simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOENT);
        $token = $xml ? (string)$xml->{'X-Token'} : '';
        http_response_code(401);
        header('Content-Type: application/xml');
        echo '<?xml version="1.0"?><data><error>X-Token ' . $token . ' is invalid</error></data>';
        exit;
    }

    $ok = (($_SERVER['HTTP_X_TOKEN'] ?? '') === 'stock-token')
        || (($_SERVER['PHP_AUTH_USER'] ?? '') === 'stock');

    if (!$ok) {
        http_response_code(401);
        echo json_encode(['error' => 'X-Token ' . ($_SERVER['HTTP_X_TOKEN'] ?? '') . ' is invalid']);
        exit;
    }

    echo json_encode($products[$id] ?? ['error' => 'Item not found']);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Unknown Endpoint or Method Requested']);

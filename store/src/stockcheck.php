<?php
require __DIR__ . '/includes/functions.php';

$product_id = $_POST['product_id'] ?? '';
$server = $_POST['server'] ?? '';
$stockServer = getenv('STOCK_SERVER') ?: '127.0.0.1:8083';

// Weak allowlist: accepts the default stock endpoint or any string
// containing "stock". The "@" userinfo trick bypasses it.
if (strpos($server, 'stock') === false && $server !== $stockServer) {
    echo json_encode(['Server invalid']);
    exit;
}

// Intentional SSRF. The "@" userinfo trick redirects the real host while
// still passing the check. The "#" cuts the appended path.
$url = 'http://' . $server . '/product/' . urlencode((string)$product_id);
$ctx = stream_context_create([
    'http' => [
        'timeout' => 5,
        'ignore_errors' => true,
        'header' => "X-Token: stock-token\r\n",
    ],
]);

$resp = @file_get_contents($url, false, $ctx);
if ($resp === false) {
    echo json_encode(['error' => 'request failed']);
    exit;
}
echo $resp;

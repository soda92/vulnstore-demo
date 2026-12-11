<?php
require __DIR__ . '/includes/functions.php';
require_login();

$user = current_user();
$rawId = $_POST['id'] ?? '';
$orderId = (int)$rawId;
$conn = db();

$order = $conn->query("SELECT * FROM orders WHERE id = $orderId")->fetch_assoc();
if (!$order) {
    echo 'Order does not exist';
    exit;
}
if ((int)$order['user_id'] !== (int)$user['id']) {
    echo 'Order does not belong to this user_id';
    exit;
}

// Intentional command injection: $rawId is interpolated inside double
// quotes and never escaped before shell_exec().
shell_exec('/usr/local/bin/prince -o /tmp/out.pdf "' . $rawId . '" 2>&1');

header('Content-Type: application/pdf');
echo "%PDF-1.4\n";
echo "% fake PDF for order " . $orderId . "\n";
echo "%%EOF\n";

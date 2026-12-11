<?php
require __DIR__ . '/../includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$conn = db();

// Intentional IDOR: no ownership check on the order.
$order = $conn->query("SELECT * FROM orders WHERE id = $id")->fetch_assoc();
if (!$order) {
    http_response_code(404);
    echo 'Order not found';
    exit;
}

$customer = $conn->query('SELECT * FROM users WHERE id = ' . (int)$order['user_id'])->fetch_assoc();
$address = $conn->query('SELECT * FROM addresses WHERE id = ' . (int)$order['address_id'])->fetch_assoc();
$items = $conn->query('SELECT * FROM order_items WHERE order_id = ' . (int)$order['id']);

$page_title = 'Order #' . $order['id'];
include __DIR__ . '/../includes/header.php';
?>
<h1>Order # <?= (int)$order['id'] ?></h1>
<p><strong>Customer:</strong> <?= h($customer['name'] ?? '') ?> (<?= h($customer['email'] ?? '') ?>)</p>
<p><strong>Order Date:</strong> <?= h($order['created_at']) ?></p>
<!-- Intentional stored XSS: user_agent is not encoded. -->
<p><strong>User Agent:</strong> <strong><?= $order['user_agent'] ?></strong></p>

<h2>Shipping Address</h2>
<p>
  <?= h(trim(($address['title'] ?? '') . ' ' . ($address['fname'] ?? '') . ' ' . ($address['lname'] ?? ''))) ?><br>
  <?= h($address['line1'] ?? '') ?><br>
  <?= h($address['state'] ?? '') ?> <?= h($address['zipcode'] ?? '') ?>
</p>

<h2>Order Details</h2>
<table>
  <tr><th>Product</th><th>Cost</th></tr>
  <?php while ($it = $items->fetch_assoc()): ?>
    <tr><td><?= h($it['name']) ?></td><td>$<?= h($it['cost']) ?></td></tr>
  <?php endwhile; ?>
  <tr><th>Total</th><th>$<?= h($order['total']) ?></th></tr>
</table>

<form method="post" action="/pdf-generator.php">
  <input type="hidden" name="what" value="order">
  <input type="hidden" name="id" value="<?= (int)$order['id'] ?>">
  <button>PDF Receipt</button>
</form>
</body></html>

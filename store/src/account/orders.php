<?php
require __DIR__ . '/../includes/functions.php';
require_login();

$user = current_user();
$uid = (int)$user['id'];
$res = db()->query("SELECT * FROM orders WHERE user_id = $uid ORDER BY id DESC");

$page_title = 'Your Orders';
include __DIR__ . '/../includes/header.php';
?>
<h1>Your Orders</h1>
<table>
  <tr><th>Id</th><th>Date</th><th>Total</th><th></th></tr>
  <?php while ($o = $res->fetch_assoc()): ?>
    <tr>
      <td><?= (int)$o['id'] ?></td>
      <td><?= h($o['created_at']) ?></td>
      <td>$<?= h($o['total']) ?></td>
      <td><a href="/account/order.php?id=<?= (int)$o['id'] ?>">View</a></td>
    </tr>
  <?php endwhile; ?>
</table>
</body></html>

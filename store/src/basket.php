<?php
require __DIR__ . '/includes/functions.php';
require_login();

$conn = db();
$user = current_user();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add to basket
    if (isset($_POST['add_to_basket'], $_POST['product_id'])) {
        $pid = (int)$_POST['product_id'];
        $_SESSION['cart'][$pid] = ($_SESSION['cart'][$pid] ?? 0) + 1;
        header('Location: /basket.php');
        exit;
    }

    // Select shipping address. Intentional IDOR: no user_id filter.
    if (isset($_POST['address_id']) && !isset($_POST['card_no'])) {
        $aid = $_POST['address_id'];
        $a = $conn->query("SELECT * FROM addresses WHERE id = $aid")->fetch_assoc();
        if ($a) {
            $_SESSION['address'] = $a;
        }
        header('Location: /basket.php');
        exit;
    }

    // Place order
    if (isset($_POST['address_id'], $_POST['card_no'])) {
        $aid = (int)$_POST['address_id'];
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $total = 0.0;
        $items = [];
        foreach (($_SESSION['cart'] ?? []) as $pid => $qty) {
            $p = $conn->query('SELECT * FROM products WHERE id = ' . (int)$pid)->fetch_assoc();
            if ($p) {
                $total += (float)$p['cost'] * (int)$qty;
                $items[] = [$p, (int)$qty];
            }
        }
        $st = $conn->prepare('INSERT INTO orders (user_id, address_id, total, created_at, user_agent) VALUES (?, ?, ?, NOW(), ?)');
        $st->bind_param('iids', $uid, $aid, $total, $ua);
        $st->execute();
        $oid = $conn->insert_id;
        foreach ($items as $it) {
            $st2 = $conn->prepare('INSERT INTO order_items (order_id, product_id, name, cost) VALUES (?, ?, ?, ?)');
            $st2->bind_param('iisd', $oid, $it[0]['id'], $it[0]['name'], $it[0]['cost']);
            $st2->execute();
        }
        $_SESSION['cart'] = [];
        unset($_SESSION['address']);
        header('Location: /account/order.php?id=' . $oid);
        exit;
    }
}

$cart = $_SESSION['cart'] ?? [];
$items = [];
$total = 0.0;
foreach ($cart as $pid => $qty) {
    $p = $conn->query('SELECT * FROM products WHERE id = ' . (int)$pid)->fetch_assoc();
    if ($p) {
        $items[] = [$p, (int)$qty];
        $total += (float)$p['cost'] * (int)$qty;
    }
}
$addresses = $conn->query("SELECT * FROM addresses WHERE user_id = $uid");
$selected = $_SESSION['address'] ?? null;

$page_title = 'Basket';
include __DIR__ . '/includes/header.php';
?>
<h1>Shopping Basket</h1>
<table>
  <tr><th>Product</th><th>Qty</th><th>Cost</th></tr>
  <?php foreach ($items as $it): ?>
    <tr><td><?= h($it[0]['name']) ?></td><td><?= (int)$it[1] ?></td><td>$<?= h($it[0]['cost']) ?></td></tr>
  <?php endforeach; ?>
  <tr><th colspan="2">Total</th><th>$<?= number_format($total, 2) ?></th></tr>
</table>

<h2>Shipping Address</h2>
<?php if ($selected): ?>
  <p><strong><?= h($selected['title'] . ' ' . $selected['fname'] . ' ' . $selected['lname']) ?></strong><br>
  <?= h($selected['line1']) ?> <?= h($selected['state']) ?> <?= h($selected['zipcode']) ?></p>
<?php else: ?>
  <p>Please choose an address in your address book.</p>
<?php endif; ?>

<?php while ($a = $addresses->fetch_assoc()): ?>
  <form method="post" style="display:inline-block;margin-right:8px">
    <input type="hidden" name="address_id" value="<?= (int)$a['id'] ?>">
    <button><?= h($a['fname'] . ' ' . $a['lname']) ?></button>
  </form>
<?php endwhile; ?>
<p><a href="/account/addressbook.php">Add another address</a></p>

<h2>Payment Details</h2>
<form method="post">
  <input type="hidden" name="address_id" value="<?= $selected ? (int)$selected['id'] : 1 ?>">
  <label>Card number</label>
  <input name="card_no" placeholder="1234123412341234">
  <button>Make Payment</button>
</form>
</body></html>

<?php
require __DIR__ . '/includes/functions.php';

$id = $_GET['id'] ?? '1';
$conn = db();

// Intentional SQLi: numeric id concatenated into the query, errors shown.
$sql = "SELECT * FROM products WHERE id = $id LIMIT 1";
$res = $conn->query($sql);
if (!$res) {
    echo 'SQL error: ' . $conn->error;
    exit;
}
$p = $res->fetch_assoc();
if (!$p) {
    http_response_code(404);
    echo 'Product not found';
    exit;
}

$name = $_GET['name'] ?? $p['name'];
$discount = $_GET['discount'] ?? '';
$stockServer = getenv('STOCK_SERVER') ?: '127.0.0.1:8083';
$page_title = $name; // unescaped in <title> (XSS)
include __DIR__ . '/includes/header.php';
?>
<h1><?= h($p['name']) ?></h1>
<img src="/product/picture.php?file=<?= h($p['image']) ?>" width="160" alt="">
<p><?= h($p['description']) ?></p>
<p><strong>$<?= h($p['cost']) ?></strong></p>

<form method="post" action="/basket.php">
  <input type="hidden" name="add_to_basket" value="1">
  <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
  <label>Discount Code</label>
  <input name="discount" value="<?= str_replace(['<', '>'], '', $discount) ?>">
  <button type="submit">Add to basket</button>
</form>

<button class="checkstock" data-product-id="<?= (int)$p['id'] ?>">Check Stock</button>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$('.checkstock').click(function () {
  $.post('/stockcheck.php', {
    product_id: $(this).attr('data-product-id'),
    server: '<?= h($stockServer) ?>'
  }, function (resp) {
    alert(resp);
  });
});
</script>
</body></html>

<?php
require __DIR__ . '/includes/functions.php';

// Intentional open redirect: no validation of `r`.
if (isset($_GET['r'])) {
    header('Location: ' . $_GET['r']);
    exit;
}

$res = db()->query('SELECT * FROM products');
$page_title = 'Home';
include __DIR__ . '/includes/header.php';
?>
<h1>VulnStore</h1>
<p>Demo storefront. Intentionally vulnerable.</p>
<?php while ($p = $res->fetch_assoc()): ?>
  <div style="display:inline-block;width:200px;vertical-align:top;margin:8px">
    <h3><a href="/product.php?id=<?= (int)$p['id'] ?>"><?= h($p['name']) ?></a></h3>
    <img src="/product/picture.php?file=<?= h($p['image']) ?>" width="80" alt="">
    <p><?= h($p['description']) ?></p>
    <p>$<?= h($p['cost']) ?></p>
  </div>
<?php endwhile; ?>
</body></html>

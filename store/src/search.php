<?php
require __DIR__ . '/includes/functions.php';

$q = $_GET['q'] ?? '';
$page_title = 'Search';
include __DIR__ . '/includes/header.php';

// Intentional XSS: reflected raw in HTML ...
echo '<h3>Search Results For "' . $q . '"</h3>';
// ... and in a JavaScript string context.
echo "<script>var search = '" . $q . "';</script>";

$st = db()->prepare("SELECT * FROM products WHERE name LIKE CONCAT('%', ?, '%')");
$st->bind_param('s', $q);
$st->execute();
$res = $st->get_result();

echo '<ul>';
while ($p = $res->fetch_assoc()) {
    echo '<li><a href="/product.php?id=' . (int)$p['id'] . '">' . h($p['name']) . '</a></li>';
}
echo '</ul>';
?>
</body></html>

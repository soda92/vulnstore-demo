<?php
require __DIR__ . '/includes/functions.php';
require_login();

$conn = db();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order = $_POST['order_number'] ?? '';
    $reason = (int)($_POST['return_reason'] ?? 0);
    $info = $_POST['return_info'] ?? '';

    // Intentional blind SQLi: numeric, result discarded, errors suppressed.
    $conn->query("SELECT id FROM orders WHERE id = $order");

    // The return itself is always created.
    $order_safe = (int)$order;
    $st = $conn->prepare('INSERT INTO returns (order_number, reason, info, created_at) VALUES (?, ?, ?, NOW())');
    $st->bind_param('iis', $order_safe, $reason, $info);
    $st->execute();
    $rid = $conn->insert_id;

    header('Location: /returns.php?id=' . $rid . '&auth=' . md5((string)$rid));
    exit;
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $auth = $_GET['auth'] ?? '';
    if ($auth !== md5((string)$id)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
    $r = $conn->query("SELECT * FROM returns WHERE id = $id")->fetch_assoc();
    $page_title = 'Return Status';
    include __DIR__ . '/includes/header.php';
    ?>
    <h1>Return Status</h1>
    <p>Status: Awaiting Decision</p>
    <p>Order Number: <?= h($r['order_number']) ?></p>
    <p>Return Reason: <?= (int)$r['reason'] ?></p>
    <label>Return Information:</label>
    <div><textarea class="form-control"><?= $r['info'] ?></textarea></div>
    </body></html>
    <?php
    exit;
}

$page_title = 'Returns';
include __DIR__ . '/includes/header.php';
?>
<h1>Return Your Items</h1>
<p style="color:red"><?= h($msg) ?></p>
<form method="post">
  <label>Order Number</label><br>
  <input name="order_number"><br>
  <label>Return Reason</label><br>
  <select name="return_reason">
    <option value="1">Wrong Size</option>
    <option value="2">Damaged Goods</option>
    <option value="3">No Longer Required</option>
  </select><br>
  <label>Return Information</label><br>
  <textarea name="return_info"></textarea><br>
  <button>Create Return</button>
</form>
</body></html>

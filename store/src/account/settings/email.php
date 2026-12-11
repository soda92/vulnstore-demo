<?php
require __DIR__ . '/../../includes/functions.php';
require_login();

$user = current_user();

function make_csrf($uid) {
    $data = base64_encode(json_encode(['user_id' => $uid, 'timestamp' => time()]));
    $sig = md5($data . 'demo-secret');
    return base64_encode(json_encode(['data' => $data, 'signature' => $sig]));
}

function check_csrf($token) {
    $obj = json_decode(base64_decode($token), true);
    if (!is_array($obj) || !isset($obj['data'], $obj['signature'])) {
        return false;
    }
    return hash_equals(md5($obj['data'] . 'demo-secret'), $obj['signature']);
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Intentional CSRF bypass: only validated if the field is present.
    if (isset($_POST['csrf_protect']) && !check_csrf($_POST['csrf_protect'])) {
        $msg = 'Invalid Security Token';
    } else {
        $email = $_POST['change_email'] ?? '';
        $st = db()->prepare('UPDATE users SET email = ? WHERE id = ?');
        $st->bind_param('si', $email, $user['id']);
        $st->execute();
        $msg = 'Email has been updated';
        $user = current_user();
    }
}

$page_title = 'Change Email';
include __DIR__ . '/../../includes/header.php';
?>
<h1>Change Email</h1>
<p style="color:green"><?= h($msg) ?></p>
<form method="post">
  <input type="hidden" name="csrf_protect" value="<?= h(make_csrf($user['id'])) ?>">
  <label>Email</label>
  <input name="change_email" value="<?= h($user['email']) ?>">
  <button>Change Email</button>
</form>
</body></html>

<?php
require __DIR__ . '/../../includes/functions.php';
require_login();

$user = current_user();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = $_POST['change_password'] ?? '';
    $st = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
    $st->bind_param('si', $new, $user['id']);
    $st->execute();
    $msg = 'Password has been updated';
}

$page_title = 'Change Password';
include __DIR__ . '/../../includes/header.php';
?>
<h1>Change Password</h1>
<p style="color:green"><?= h($msg) ?></p>
<!-- Intentional CSRF: no token at all. -->
<form method="post">
  <label>New Password</label>
  <input name="change_password" type="password">
  <button>Change Password</button>
</form>
</body></html>

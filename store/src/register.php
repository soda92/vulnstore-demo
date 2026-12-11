<?php
require __DIR__ . '/includes/functions.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['register_email'] ?? '';
    $password = $_POST['register_password'] ?? '';
    if ($email && $password) {
        $st = db()->prepare('INSERT INTO users (email, password, name, role) VALUES (?, ?, ?, "customer")');
        $name = explode('@', $email)[0];
        $st->bind_param('sss', $email, $password, $name);
        $st->execute();
        $_SESSION['user_id'] = db()->insert_id;
        header('Location: /');
        exit;
    }
    $msg = 'Please fill out the form';
}

$page_title = 'Register';
include __DIR__ . '/includes/header.php';
?>
<h1>Register</h1>
<p style="color:red"><?= h($msg) ?></p>
<form method="post">
  <label>Email</label><br>
  <input name="register_email"><br>
  <label>Password</label><br>
  <input name="register_password" type="password"><br>
  <button>Register</button>
</form>
</body></html>

<?php
require __DIR__ . '/includes/functions.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['login_email'] ?? '';
    $password = $_POST['login_password'] ?? '';
    $st = db()->prepare('SELECT * FROM users WHERE email = ? AND password = ?');
    $st->bind_param('ss', $email, $password);
    $st->execute();
    $user = $st->get_result()->fetch_assoc();
    if ($user) {
        $_SESSION['user_id'] = (int)$user['id'];
        // Intentional open redirect after login.
        $next = $_GET['redirect_url'] ?? '/';
        header('Location: ' . $next);
        exit;
    }
    $msg = 'Invalid Email or Password combination';
}

$page_title = 'Login';
include __DIR__ . '/includes/header.php';
?>
<h1>Login</h1>
<p style="color:red"><?= h($msg) ?></p>
<form method="post">
  <label>Email</label><br>
  <input name="login_email"><br>
  <label>Password</label><br>
  <input name="login_password" type="password"><br>
  <button>Sign In</button>
</form>
<p>No account? <a href="/register.php">Register</a></p>
</body></html>

<?php $__u = current_user(); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>VulnStore - <?= $page_title ?? 'Home' ?></title>
<style>
body{font-family:system-ui,sans-serif;max-width:900px;margin:20px auto;padding:0 12px}
nav a{margin-right:12px}
table{border-collapse:collapse} td,th{border:1px solid #ccc;padding:4px 8px}
</style>
</head>
<body>
<nav>
  <a href="/">Home</a>
  <a href="/search.php">Search</a>
  <a href="/returns.php">Returns</a>
  <a href="/staff.php">Staff</a>
  <?php if ($__u): ?>
    <a href="/account/orders.php">Orders</a>
    <a href="/account/settings.php">Settings</a>
    <a href="/account/addressbook.php">Address Book</a>
    <a href="/logout.php">Logout (<?= h($__u['email']) ?>)</a>
  <?php else: ?>
    <a href="/login.php">Login</a>
    <a href="/register.php">Register</a>
  <?php endif; ?>
  <a href="/basket.php">Basket (<?= cart_count() ?>)</a>
</nav>
<hr>

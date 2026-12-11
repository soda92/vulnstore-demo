<?php
require __DIR__ . '/../includes/functions.php';
require_login();
$page_title = 'Settings';
include __DIR__ . '/../includes/header.php';
?>
<h1>Account Settings</h1>
<ul>
  <li><a href="/account/settings/email.php">Change Email</a></li>
  <li><a href="/account/settings/password.php">Change Password</a></li>
</ul>
</body></html>

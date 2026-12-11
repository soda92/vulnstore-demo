<?php
require __DIR__ . '/includes/functions.php';
session_destroy();
header('Location: /');
exit;

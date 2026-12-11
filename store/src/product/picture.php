<?php
// Intentional LFI: single-pass removal of "../" is bypassable with "....//".
$file = $_GET['file'] ?? '';
$file = str_replace('../', '', $file);

$base = __DIR__ . '/../images/';
$path = $base . $file;

if (!is_file($path)) {
    http_response_code(404);
    echo 'File does not exist';
    exit;
}

$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif'];
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
readfile($path);

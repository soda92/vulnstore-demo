<?php
if (session_status() === PHP_SESSION_NONE) {
    // /tmp is a tmpfs in the hardened/bridge deployment.
    ini_set('session.save_path', '/tmp');
    session_start();
}
require_once __DIR__ . '/db.php';

function h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function current_user() {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    if ($user !== null) {
        return $user;
    }
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->bind_param('i', $_SESSION['user_id']);
    $st->execute();
    $user = $st->get_result()->fetch_assoc() ?: null;
    return $user;
}

function require_login() {
    if (!current_user()) {
        $next = $_SERVER['REQUEST_URI'] ?? '/';
        header('Location: /login.php?redirect_url=' . urlencode($next));
        exit;
    }
}

function cart_count() {
    return array_sum($_SESSION['cart'] ?? []);
}

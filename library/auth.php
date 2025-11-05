<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php?msg=Please+login');
        exit;
    }
}

function require_admin() {
    if (!is_logged_in() || ($_SESSION['user']['role'] ?? 'student') !== 'admin') {
        header('Location: index.php?msg=Unauthorized');
        exit;
    }
}
?>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isWorker() {
    return isset($_SESSION['role']) && ($_SESSION['role'] == 'worker' || $_SESSION['role'] == 'admin');
}

function isClient() {
    return isset($_SESSION['role']) && ($_SESSION['role'] == 'client' || $_SESSION['role'] == 'admin');
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: index.php");
        exit;
    }
}

function requireWorker() {
    requireLogin();
    if (!isWorker()) {
        header("Location: index.php");
        exit;
    }
}
?>
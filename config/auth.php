<?php
// Authentication + per-user data helpers
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /paintpro/login.php");
        exit;
    }
}

function getUserName() {
    return isset($_SESSION['full_name']) ? $_SESSION['full_name'] : 'User';
}

function getUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : 'User';
}

function logout() {
    session_unset();
    session_destroy();
    header("Location: /paintpro/login.php");
    exit;
}

function currentUserId() {
    return (int)($_SESSION['user_id'] ?? 0);
}
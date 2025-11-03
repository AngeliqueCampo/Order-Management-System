<?php
session_start();
require_once __DIR__ . '/dbConfig.php';

// check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// check if user has specific role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// check if user is active
function isActive() {
    return isset($_SESSION['status']) && $_SESSION['status'] === 'active';
}

// require login
function requireLogin() {
    if (!isLoggedIn() || !isActive()) {
        header('Location: /pos_system/users/login.php');
        exit;
    }
}

// require specific role
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header('Location: /pos_system/index.php');
        exit;
    }
}

// get current user info
function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'full_name' => $_SESSION['full_name'],
        'role' => $_SESSION['role'],
        'status' => $_SESSION['status']
    ];
}
?>
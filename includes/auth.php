<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Session authentication helpers

function isCustomerLoggedIn() {
    return isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'customer';
}

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && $_SESSION['user_role'] === 'admin';
}

function requireCustomerLogin() {
    if (!isCustomerLoggedIn()) {
        header('Location: ' . BASE_URL . 'customer/login.php?msg=login_required');
        exit;
    }
}

function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header('Location: ' . BASE_URL . 'admin/login.php?msg=login_required');
        exit;
    }
}

define('BASE_URL', '/salon web based/');
?>

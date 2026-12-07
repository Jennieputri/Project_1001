
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Memastikan pengguna sudah login
 * dan memiliki role admin.
 */
function requireAdmin()
{
    if (
        !isset($_SESSION['user_id']) ||
        !isset($_SESSION['user_role']) ||
        $_SESSION['user_role'] !== 'admin'
    ) {
        header('Location: login.php');
        exit;
    }
}

<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
$isJson = stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;
$data = $isJson ? (json_decode(file_get_contents('php://input'), true) ?: []) : $_POST;
$code = (string) ($data['admin_code'] ?? '');
if (!hash_equals('121212', $code)) {
    if ($isJson) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Kode Admin salah.']);
    } else {
        header('Location: login.php?error=1');
    }
    exit;
}
session_regenerate_id(true);
$_SESSION['user_id'] = 'code-admin';
$_SESSION['user_name'] = 'Admin';
$_SESSION['username'] = 'admin';
$_SESSION['user_role'] = 'admin';
if ($isJson) {
    echo json_encode(['success' => true, 'redirect' => 'admin/dashboard.php']);
} else {
    header('Location: dashboard.php');
}

<?php
require_once __DIR__ . '/../includes/game-data.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
ensureGameTables($pdo);
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$name = trim((string) ($data['participant_name'] ?? ''));
$code = trim((string) ($data['game_code'] ?? ''));
if ($name === '' || mb_strlen($name) > 100 || $code === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Nama lengkap dan kode game wajib diisi.']);
    exit;
}
try {
    $roomQuery = $pdo->prepare('SELECT id, status FROM game_rooms WHERE room_code=?');
    $roomQuery->execute([$code]);
    $room = $roomQuery->fetch();
    if (!$room) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Kode game salah. Periksa kembali kode yang dimasukkan.']);
        exit;
    }
    if ($room['status'] !== 'waiting') {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Room ini sudah dimulai atau selesai. Minta kode room yang masih menunggu.']);
        exit;
    }
    session_regenerate_id(true);
    $token = bin2hex(random_bytes(32));
    $insert = $pdo->prepare('INSERT INTO lobby_players (room_id, participant_token, participant_name) VALUES (?, ?, ?)');
    $insert->execute([(int) $room['id'], $token, $name]);
    unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name']);
    $_SESSION['participant_name'] = $name;
    $_SESSION['game_code'] = $code;
    $_SESSION['room_id'] = (int) $room['id'];
    $_SESSION['participant_id'] = (int) $pdo->lastInsertId();
    $_SESSION['participant_token'] = $token;
    echo json_encode(['success' => true, 'redirect' => 'waiting-room.php']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server saat memeriksa kode game.']);
}

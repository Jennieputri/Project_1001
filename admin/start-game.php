<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/game-data.php';
ensureGameTables($pdo);

$total = (int) $pdo->query('SELECT COUNT(*) FROM quiz_bank')->fetchColumn();
$roomId = (int) ($_GET['room'] ?? activeRoomId($pdo));
$room = roomById($pdo, $roomId);
if (!$room || $room['status'] !== 'waiting') {
    header('Location: dashboard.php');
    exit;
}
if ($total < 20) {
    header('Location: ../waiting-room.php?admin=1&room=' . $roomId . '&error=' . rawurlencode('Permainan memerlukan minimal 20 pertanyaan.'));
    exit;
}
$start = $pdo->prepare("UPDATE game_rooms SET status='started', started_at=NOW() WHERE id=? AND status='waiting'");
$start->execute([$roomId]);
header('Location: ../waiting-room.php?admin=1&room=' . $roomId);
exit;

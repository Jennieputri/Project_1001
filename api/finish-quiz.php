<?php
require_once __DIR__ . '/../includes/game-data.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['participant_id'])) { http_response_code(401); echo json_encode(['success'=>false]); exit; }
if (!hash_equals(getGameCode($pdo), (string) ($_SESSION['game_code'] ?? '')) || gameStatus($pdo) !== 'started') { http_response_code(409); echo json_encode(['success'=>false]); exit; }
$roomId = (int) ($_SESSION['room_id'] ?? 0);
$stmt = $pdo->prepare('UPDATE lobby_players SET finished=1 WHERE id=? AND room_id=?');
$stmt->execute([(int) $_SESSION['participant_id'], $roomId]);
$counts = $pdo->prepare('SELECT COUNT(*) AS total, SUM(finished=1) AS finished FROM lobby_players WHERE room_id=?');
$counts->execute([$roomId]);
$roomCounts = $counts->fetch();
if ((int) $roomCounts['total'] > 0 && (int) $roomCounts['finished'] >= (int) $roomCounts['total']) {
    $complete = $pdo->prepare("UPDATE game_rooms SET status='completed', finished_at=NOW() WHERE id=? AND status='started'");
    $complete->execute([$roomId]);
}
$score = $pdo->prepare('SELECT score FROM lobby_players WHERE id=?');
$score->execute([(int) $_SESSION['participant_id']]);
echo json_encode(['success'=>true, 'score'=>(int) $score->fetchColumn()]);

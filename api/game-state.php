<?php
require_once __DIR__ . '/../includes/game-data.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['participant_id']) || !hash_equals(getGameCode($pdo), (string) ($_SESSION['game_code'] ?? ''))) {
    http_response_code(401); echo json_encode(['success'=>false]); exit;
}
$check = $pdo->prepare('SELECT id FROM lobby_players WHERE id=? AND room_id=?');
$check->execute([(int) $_SESSION['participant_id'], (int) ($_SESSION['room_id'] ?? 0)]);
if (!$check->fetchColumn()) { http_response_code(401); echo json_encode(['success'=>false]); exit; }
$list = $pdo->prepare('SELECT participant_name FROM lobby_players WHERE room_id=? ORDER BY joined_at, id');
$list->execute([(int) $_SESSION['room_id']]);
$participants = $list->fetchAll(PDO::FETCH_COLUMN);
echo json_encode(['success'=>true, 'status'=>gameStatus($pdo), 'count'=>count($participants), 'participants'=>$participants]);

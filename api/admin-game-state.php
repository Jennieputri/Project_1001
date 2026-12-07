<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/game-data.php';
header('Content-Type: application/json; charset=utf-8');
$roomId = isset($_GET['room']) ? (int) $_GET['room'] : activeRoomId($pdo);
$room = roomById($pdo, $roomId);
if (!$room) { http_response_code(404); echo json_encode(['success'=>false]); exit; }
$stmt = $pdo->prepare('SELECT participant_name FROM lobby_players WHERE room_id=? ORDER BY joined_at, id');
$stmt->execute([$roomId]);
$participants = $stmt->fetchAll(PDO::FETCH_COLUMN);
echo json_encode(['status'=>$room['status'], 'count'=>count($participants), 'participants'=>$participants, 'room'=>$room]);

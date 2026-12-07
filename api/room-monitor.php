<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/game-data.php';
header('Content-Type: application/json; charset=utf-8');

$roomId = (int) ($_GET['room'] ?? 0);
$room = roomById($pdo, $roomId);
if (!$room) { http_response_code(404); echo json_encode(['success'=>false]); exit; }

$playersQuery = $pdo->prepare("SELECT p.id, p.participant_name, p.score, p.finished,
    COUNT(a.id) AS answered,
    SUM(CASE WHEN a.is_correct=1 THEN 1 ELSE 0 END) AS correct_count,
    SUM(CASE WHEN a.is_correct=0 THEN 1 ELSE 0 END) AS wrong_count
    FROM lobby_players p LEFT JOIN lobby_answers a ON a.participant_id=p.id
    WHERE p.room_id=? GROUP BY p.id ORDER BY p.score DESC, p.joined_at, p.id");
$playersQuery->execute([$roomId]);
$players = $playersQuery->fetchAll();
$questionCount = (int) $pdo->query('SELECT COUNT(*) FROM (SELECT id FROM quiz_bank ORDER BY id LIMIT 20) q')->fetchColumn();
$questionStatsQuery = $pdo->prepare("SELECT q.id, q.question,
    SUM(CASE WHEN a.is_correct=1 THEN 1 ELSE 0 END) AS correct_count,
    SUM(CASE WHEN a.id IS NOT NULL AND a.is_correct=0 THEN 1 ELSE 0 END) AS wrong_count
    FROM (SELECT id, question FROM quiz_bank ORDER BY id LIMIT 20) q
    LEFT JOIN lobby_answers a ON a.question_id=q.id
    LEFT JOIN lobby_players p ON p.id=a.participant_id AND p.room_id=?
    WHERE a.id IS NULL OR p.id IS NOT NULL
    GROUP BY q.id, q.question ORDER BY q.id");
$questionStatsQuery->execute([$roomId]);
$stats = $questionStatsQuery->fetchAll();
foreach ($players as &$player) {
    $player['id'] = (int) $player['id'];
    $player['score'] = (int) $player['score'];
    $player['answered'] = (int) $player['answered'];
    $player['correct_count'] = (int) $player['correct_count'];
    $player['wrong_count'] = (int) $player['wrong_count'];
    $player['finished'] = (bool) $player['finished'];
    $player['current_question'] = min($questionCount, $player['answered'] + ($player['finished'] ? 0 : 1));
}
unset($player);
foreach ($stats as $index => &$stat) {
    $stat['number'] = $index + 1;
    $stat['correct_count'] = (int) $stat['correct_count'];
    $stat['wrong_count'] = (int) $stat['wrong_count'];
}
unset($stat);
echo json_encode(['success'=>true, 'room'=>$room, 'players'=>$players, 'question_count'=>$questionCount, 'question_stats'=>$stats]);

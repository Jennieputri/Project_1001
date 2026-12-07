<?php
require_once __DIR__ . '/../includes/game-data.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['participant_id']) || !hash_equals(getGameCode($pdo), (string) ($_SESSION['game_code'] ?? ''))) {
    http_response_code(401); echo json_encode(['success'=>false, 'message'=>'Sesi peserta tidak berlaku.']); exit;
}
if (gameStatus($pdo) !== 'started') {
    http_response_code(409); echo json_encode(['success'=>false, 'message'=>'Sesi permainan sudah ditutup.']); exit;
}
if (gameStatus($pdo) !== 'started') {
    http_response_code(409); echo json_encode(['success'=>false, 'message'=>'Kuis belum dimulai.']); exit;
}
$data = json_decode(file_get_contents('php://input'), true) ?: [];
$questionId = (int) ($data['question_id'] ?? 0);
$answer = strtoupper((string) ($data['answer'] ?? ''));
if ($questionId < 1 || !in_array($answer, ['A','B','C','D'], true)) {
    http_response_code(422); echo json_encode(['success'=>false, 'message'=>'Jawaban tidak valid.']); exit;
}
$stmt = $pdo->prepare('SELECT correct_option FROM quiz_bank WHERE id=?');
$stmt->execute([$questionId]);
$correct = $stmt->fetchColumn();
if (!$correct) { http_response_code(404); echo json_encode(['success'=>false, 'message'=>'Pertanyaan tidak ditemukan.']); exit; }
$isCorrect = hash_equals((string) $correct, $answer);
$save = $pdo->prepare('INSERT INTO lobby_answers (participant_id, question_id, selected_option, is_correct) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE selected_option=VALUES(selected_option), is_correct=VALUES(is_correct)');
$save->execute([(int) $_SESSION['participant_id'], $questionId, $answer, $isCorrect ? 1 : 0]);
$score = $pdo->prepare('UPDATE lobby_players SET score=(SELECT COUNT(*) FROM lobby_answers WHERE participant_id=? AND is_correct=1) WHERE id=?');
$score->execute([(int) $_SESSION['participant_id'], (int) $_SESSION['participant_id']]);
echo json_encode(['success'=>true, 'correct'=>$isCorrect, 'correct_option'=>$correct]);

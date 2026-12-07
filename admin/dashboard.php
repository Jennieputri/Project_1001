
<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/game-data.php';

requireAdmin();
ensureGameTables($pdo);

$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create_room') {
        $code = generateRoomCode($pdo);
        $stmt = $pdo->prepare("INSERT INTO game_rooms (room_code, status) VALUES (?, 'waiting')");
        $stmt->execute([$code]);
        $roomId = (int) $pdo->lastInsertId();
        $saveActive = $pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES ('active_room_id', ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $saveActive->execute([(string) $roomId]);
        $notice = 'Room ' . $code . ' berhasil dibuat.';
    } elseif ($action === 'add_question') {
        $question = trim($_POST['question'] ?? '');
        $options = [trim($_POST['option_a'] ?? ''), trim($_POST['option_b'] ?? ''), trim($_POST['option_c'] ?? ''), trim($_POST['option_d'] ?? '')];
        $answer = $_POST['correct_option'] ?? '';
        if ($question === '' || in_array('', $options, true) || !in_array($answer, ['A','B','C','D'], true)) {
            $notice = 'Isi pertanyaan, semua pilihan jawaban, dan jawaban benar.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO quiz_bank (question, option_a, option_b, option_c, option_d, correct_option) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$question, ...$options, $answer]);
            $notice = 'Pertanyaan berhasil ditambahkan.';
        }
    } elseif ($action === 'delete_question') {
        $stmt = $pdo->prepare('DELETE FROM quiz_bank WHERE id = ?');
        $stmt->execute([(int) ($_POST['question_id'] ?? 0)]);
        $notice = 'Pertanyaan berhasil dihapus.';
    } elseif ($action === 'update_question') {
        $questionId = (int) ($_POST['question_id'] ?? 0);
        $questionText = trim($_POST['question'] ?? '');
        $options = [trim($_POST['option_a'] ?? ''), trim($_POST['option_b'] ?? ''), trim($_POST['option_c'] ?? ''), trim($_POST['option_d'] ?? '')];
        $answer = $_POST['correct_option'] ?? '';
        if ($questionId < 1 || $questionText === '' || in_array('', $options, true) || !in_array($answer, ['A','B','C','D'], true)) {
            $notice = 'Pertanyaan dan seluruh pilihan jawaban harus diisi.';
        } else {
            $stmt = $pdo->prepare('UPDATE quiz_bank SET question=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=? WHERE id=?');
            $stmt->execute([$questionText, ...$options, $answer, $questionId]);
            $notice = 'Pertanyaan berhasil diperbarui.';
        }
    } elseif ($action === 'start_game') {
        $total = (int) $pdo->query('SELECT COUNT(*) FROM quiz_bank')->fetchColumn();
        if ($total < 20) {
            $notice = 'Tambahkan pertanyaan hingga minimal 20 soal sebelum memulai.';
        } else {
            $roomId = (int) ($_POST['room_id'] ?? activeRoomId($pdo));
            $startRoom = $pdo->prepare("UPDATE game_rooms SET status='started', started_at=NOW() WHERE id=? AND status='waiting'");
            $startRoom->execute([$roomId]);
            $notice = $startRoom->rowCount() ? 'Sesi dimulai. Peserta di room tersebut dapat mulai kuis.' : 'Room tidak ditemukan atau sudah tidak menunggu.';
        }
    } elseif ($action === 'finish_game') {
        $roomId = (int) ($_POST['room_id'] ?? 0);
        $finishRoom = $pdo->prepare("UPDATE game_rooms SET status='completed', finished_at=NOW() WHERE id=? AND status='started'");
        $finishRoom->execute([$roomId]);
        $notice = $finishRoom->rowCount() ? 'Kuis berhasil diselesaikan oleh admin.' : 'Room tidak ditemukan atau kuis sudah selesai.';
    } elseif ($action === 'delete_room') {
        $roomId = (int) ($_POST['room_id'] ?? 0);
        $checkRoom = $pdo->prepare("SELECT id FROM game_rooms WHERE id=? AND status='completed'");
        $checkRoom->execute([$roomId]);
        if (!$checkRoom->fetchColumn()) {
            $notice = 'Hanya room yang sudah selesai yang dapat dihapus.';
        } else {
            try {
                $pdo->beginTransaction();
                $deleteAnswers = $pdo->prepare('DELETE a FROM lobby_answers a INNER JOIN lobby_players p ON p.id=a.participant_id WHERE p.room_id=?');
                $deleteAnswers->execute([$roomId]);
                $deletePlayers = $pdo->prepare('DELETE FROM lobby_players WHERE room_id=?');
                $deletePlayers->execute([$roomId]);
                $deleteRoom = $pdo->prepare("DELETE FROM game_rooms WHERE id=? AND status='completed'");
                $deleteRoom->execute([$roomId]);
                $pdo->commit();
                $notice = 'Room selesai dan seluruh data pesertanya berhasil dihapus.';
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $notice = 'Room gagal dihapus. Silakan coba lagi.';
            }
        }
    } elseif ($action === 'reset_game') {
        $code = generateRoomCode($pdo);
        $create = $pdo->prepare("INSERT INTO game_rooms (room_code, status) VALUES (?, 'waiting')");
        $create->execute([$code]);
        $roomId = (int) $pdo->lastInsertId();
        $saveActive = $pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES ('active_room_id', ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");
        $saveActive->execute([(string) $roomId]);
        $notice = 'Room baru ' . $code . ' berhasil dibuka.';
    }
}
$questions = $pdo->query('SELECT id, question, option_a, option_b, option_c, option_d, correct_option FROM quiz_bank ORDER BY id DESC')->fetchAll();
$rooms = $pdo->query("SELECT r.id, r.room_code, r.status, r.created_at, COUNT(p.id) AS participant_count FROM game_rooms r LEFT JOIN lobby_players p ON p.room_id=r.id GROUP BY r.id ORDER BY r.id DESC")->fetchAll();
$roomsByStatus = ['waiting' => [], 'started' => [], 'completed' => []];
$activeId = activeRoomId($pdo);
foreach ($rooms as $room) {
    // Tampilkan hanya room menunggu yang aktif. Room menunggu lama tidak
    // memenuhi riwayat; room baru akan mengisi kartu ini saat dibuat.
    if ($room['status'] === 'waiting' && (int) $room['id'] !== $activeId) continue;
    $roomsByStatus[$room['status']][] = $room;
}
$activeRoom = roomById($pdo, $activeId);
$status = $activeRoom['status'] ?? 'waiting';
$participants = [];
if ($activeRoom) {
    $participantQuery = $pdo->prepare('SELECT participant_name FROM lobby_players WHERE room_id=? ORDER BY joined_at, id');
    $participantQuery->execute([$activeId]);
    $participants = $participantQuery->fetchAll(PDO::FETCH_COLUMN);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | PROJECT 1001</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f5f7;
            min-height: 100vh;
        }

        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            background: #c8102e;
            color: white;
            padding: 22px 35px;
        }

        header h1 {
            font-size: 25px;
        }

        header p {
            margin-top: 6px;
            opacity: 0.9;
        }

        main {
            padding: 35px;
        }

        .welcome {
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .welcome h2 {
            color: #c8102e;
            margin-bottom: 12px;
        }

        .welcome p {
            color: #555;
            line-height: 1.6;
        }

        .info {
            margin-top: 25px;
            padding: 20px;
            background: #fff0f2;
            border-left: 5px solid #c8102e;
            border-radius: 8px;
        }

        .info h3 {
            margin-bottom: 8px;
            color: #a90020;
        }
        .panel{background:#fff;padding:24px;border-radius:12px;margin-top:22px;box-shadow:0 3px 12px rgba(0,0,0,.06)}
        .panel h2{color:#a90020;margin-bottom:16px}.panel input,.panel textarea,.panel select{box-sizing:border-box;width:100%;padding:11px;margin:6px 0 14px;border:1px solid #ddd;border-radius:7px}.panel button{background:#c8102e;color:#fff;border:0;border-radius:7px;padding:11px 16px;cursor:pointer}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.notice{padding:12px;background:#eaf8ee;color:#176b37;border-radius:8px;margin-bottom:16px}.question{border-top:1px solid #eee;padding:16px 0}.question form{display:inline}.header-actions{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:flex-end}.header-actions a{color:#fff;text-decoration:none;white-space:nowrap;padding:9px 13px;border:1px solid #ffffff80;border-radius:7px}.header-actions a:hover{background:#ffffff20}
        .room-board{margin-top:22px;padding:26px;border-radius:22px;background-color:#111827;background-image:linear-gradient(#ffffff0a 1px,transparent 1px),linear-gradient(90deg,#ffffff0a 1px,transparent 1px),radial-gradient(ellipse at 50% 0%,#652348,#111827 65%);background-size:34px 34px,34px 34px,auto;color:#fff;box-shadow:0 18px 42px #11182730}.room-board-head{display:flex;min-height:130px;align-items:center;justify-content:center;text-align:center;margin-bottom:18px;border:1px solid #ffffffbc;border-radius:25px;background:#111111d9}.room-board h2{margin:0;color:#fff}.room-board-head h2{font-size:25px;letter-spacing:.02em}.room-board-head p{margin-top:7px;color:#e4e4e7}.room-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;align-items:stretch}.create-room-form{margin:0}.room-create,.room-category{width:100%;min-height:230px;border-radius:25px;color:#fff}.room-create{border:1px solid #ffffffbc;background:linear-gradient(145deg,#991b4d,#47162f);font-size:18px;font-weight:700;cursor:pointer;transition:transform .2s,box-shadow .2s}.room-create:hover{transform:translateY(-4px);box-shadow:0 14px 28px #0006}.room-create span{display:block;margin-bottom:9px;font-size:34px;font-weight:400}.room-category{padding:18px 15px;border:1px solid #ffffffbc;background:#111111dc;box-shadow:0 12px 28px #05071166;transition:transform .2s,background .2s}.room-category:hover{transform:translateY(-3px);background:#191919f0}.room-category h3{margin:0 0 13px;text-align:center;font-size:16px;line-height:1.25}.waiting-category h3{color:#ffd1df}.live-category h3{color:#b4f5e4}.done-category h3{color:#ddceff}.room-dropdown summary{margin-bottom:9px;padding:8px 10px;border:1px solid #ffffff36;border-radius:9px;color:#f4edf4;background:#ffffff0b;font-size:12px;cursor:pointer;list-style:none;display:flex;justify-content:space-between;align-items:center}.room-dropdown summary::-webkit-details-marker{display:none}.room-dropdown summary:after{content:"▾";font-size:15px;transition:transform .18s}.room-dropdown:not([open]) summary:after{transform:rotate(-90deg)}.category-room-list{display:grid;gap:9px;max-height:170px;overflow-y:auto;overflow-x:hidden;padding:1px 4px 1px 1px;scrollbar-color:#9b8b9b #ffffff18;scrollbar-width:thin}.category-room{display:grid;gap:7px;padding:10px;border:1px solid #ffffff30;border-radius:15px;background:linear-gradient(145deg,#29202c,#17151b);color:#fff;transition:.18s}.category-room:hover{transform:translateY(-2px);background:#302332;border-color:#ffffff8a}.room-entry-main{display:grid;gap:5px;color:#fff;text-decoration:none}.category-room .room-code{font-size:20px;letter-spacing:.04em}.category-room .room-state{margin:0;font-size:12px;color:#ded6e2}.category-room .room-meta{display:block;margin:1px 0 0;font-size:12px;color:#c9c5ce}.category-room .room-meta b{color:#fff}.room-action-form{margin:0}.room-action{width:100%;padding:9px 10px;border:0;border-radius:10px;color:#fff;font-weight:700;cursor:pointer;transition:filter .18s,transform .18s}.room-action:hover{filter:brightness(1.12);transform:translateY(-1px)}.start-action{background:linear-gradient(100deg,#0f9f6e,#087f67)}.finish-action{background:linear-gradient(100deg,#c0264b,#8f1745)}.empty-rooms{margin:4px 0;padding:14px 8px;text-align:center;color:#e4e4e7;border:1px dashed #ffffff45;border-radius:14px;font-size:13px}
        .delete-action{background:linear-gradient(100deg,#5c2634,#3c1d29);border:1px solid #ff9aac55}.delete-action:hover{background:linear-gradient(100deg,#8c2945,#5c1d34)}.delete-confirm-submit{background:linear-gradient(100deg,#c0264b,#8f1745)}
        .question form{display:inline-block;margin-right:0;vertical-align:middle}.question form+form{display:inline-block;margin-left:12px}.question form button{border-radius:7px;padding:10px 15px;transition:background .18s ease,transform .18s ease}.question form:first-of-type button{background:#668b84}.question form:first-of-type button:hover{background:#52766f;transform:translateY(-1px)}.question form:last-of-type button{background:#b98282}.question form:last-of-type button:hover{background:#a76d70;transform:translateY(-1px)}
        @media(max-width:1000px){.room-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:550px){.room-grid{grid-template-columns:1fr}.room-board{padding:17px}.room-category,.room-create{min-height:175px}.room-board-head{min-height:110px;padding:16px}}
        @media(max-width:650px){header{align-items:flex-start;flex-direction:column;padding:18px 20px}.header-actions{justify-content:flex-start}main{padding:20px}}
        .confirm-overlay{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;padding:20px;background:#090b16b8;backdrop-filter:blur(5px)}.confirm-overlay[hidden]{display:none}.confirm-dialog{width:min(430px,100%);padding:28px;border:1px solid #ffffff35;border-radius:20px;background:linear-gradient(145deg,#25212e,#151720);color:#fff;box-shadow:0 24px 70px #0009;text-align:center;animation:confirm-in .18s ease-out}.confirm-icon{display:grid;width:46px;height:46px;margin:0 auto 14px;place-items:center;border:1px solid #ff8298aa;border-radius:50%;background:#cf315126;color:#ff9aad;font-size:25px;font-weight:800}.confirm-dialog h2{margin:0 0 8px;font-size:22px}.confirm-dialog p{margin:0;color:#d2ced8;line-height:1.55}.confirm-actions{display:flex;justify-content:center;gap:10px;margin-top:23px}.confirm-actions button{padding:11px 17px;border:1px solid #ffffff35;border-radius:10px;color:#fff;font-weight:700;cursor:pointer}.confirm-cancel{background:#ffffff12}.confirm-submit{background:linear-gradient(100deg,#c0264b,#8f1745)}.confirm-actions button:hover{filter:brightness(1.15)}@keyframes confirm-in{from{opacity:0;transform:translateY(8px) scale(.98)}to{opacity:1;transform:translateY(0) scale(1)}}
            .question>form{display:block}.question-actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:14px}.question .question-actions button{width:auto;min-width:unset;margin:0;border:0;border-radius:7px;padding:10px 16px;color:#fff;cursor:pointer}.question .question-actions button:first-child{background:#668b84}.question .question-actions button:first-child:hover{background:#52766f}.question .question-actions button:last-child{background:#b98282}.question .question-actions button:last-child:hover{background:#a76d70}</style>
</head>

<body>


<header>
    <div>
        <h1>PROJECT 1001</h1>
        <p>Admin Dashboard</p>
    </div>

    <nav class="header-actions" aria-label="Navigasi Admin">
        <a href="../index.html">Kembali ke Halaman Utama</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main>

    <?php if ($notice !== ''): ?><div class="notice"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <section class="welcome">
        <h2>Selamat Datang, <?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8') ?>!</h2>
        <p>Anda berhasil masuk ke halaman Admin Dashboard PROJECT 1001.</p>
        <div class="info">
            <h3>Sistem E-Learning dan Kuis Fiber Optik</h3>
            <p>Atur room permainan dan kelola pertanyaan kuis.</p>
        </div>
    </section>

    <section class="room-board">
        <div class="room-grid">
            <form class="create-room-form" method="post"><input type="hidden" name="action" value="create_room"><button class="room-create" type="submit"><span>+</span>Create Room</button></form>
            <?php foreach ([
                'waiting' => ['Menunggu Peserta', 'waiting-category'],
                'started' => ['Sedang Berlangsung', 'live-category'],
                'completed' => ['Selesai', 'done-category'],
            ] as $roomStatus => [$categoryTitle, $categoryClass]): ?>
                <section class="room-category <?= $categoryClass ?>">
                    <h3><?= $categoryTitle ?></h3>
                    <details class="room-dropdown" open>
                        <summary>Pilih room <span>(<?= count($roomsByStatus[$roomStatus]) ?>)</span></summary>
                    <div class="category-room-list">
                        <?php foreach ($roomsByStatus[$roomStatus] as $room):
                            $target = $roomStatus === 'waiting' ? '../waiting-room.php?admin=1&room=' . (int) $room['id'] : ($roomStatus === 'started' ? 'room-live.php?room=' : 'room-results.php?room=') . (int) $room['id'];
                        ?>
                            <div class="category-room room-entry">
                                <a class="room-entry-main" href="<?= htmlspecialchars($target, ENT_QUOTES, 'UTF-8') ?>">
                                    <strong class="room-code"><?= htmlspecialchars((string) $room['room_code'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="room-state"><?= $categoryTitle ?></span>
                                    <span class="room-meta">Peserta: <b><?= (int) $room['participant_count'] ?> orang</b></span>
                                    <span class="room-meta">Terakhir Dibuat: <b><?= htmlspecialchars(date('d M Y, H:i', strtotime((string) $room['created_at'])), ENT_QUOTES, 'UTF-8') ?></b></span>
                                </a>
                                <?php if ($roomStatus === 'waiting'): ?>
                                    <form method="post" class="room-action-form"><input type="hidden" name="action" value="start_game"><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>"><button type="submit" class="room-action start-action">Mulai Sesi</button></form>
                                <?php elseif ($roomStatus === 'started'): ?>
                                    <form method="post" class="room-action-form" data-finish-confirm><input type="hidden" name="action" value="finish_game"><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>"><button type="submit" class="room-action finish-action">Selesaikan Kuis</button></form>
                                <?php elseif ($roomStatus === 'completed'): ?>
                                    <form method="post" class="room-action-form" data-delete-confirm><input type="hidden" name="action" value="delete_room"><input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>"><button type="submit" class="room-action delete-action">Hapus Room</button></form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$roomsByStatus[$roomStatus]): ?><p class="empty-rooms">Belum ada room</p><?php endif; ?>
                    </div>
                    </details>
                </section>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel">
        <h2>Tambah pertanyaan</h2>
        <form method="post"><input type="hidden" name="action" value="add_question"><label>Pertanyaan</label><textarea name="question" rows="3" required></textarea>
            <div class="grid"><div><label>Pilihan A</label><input name="option_a" required></div><div><label>Pilihan B</label><input name="option_b" required></div><div><label>Pilihan C</label><input name="option_c" required></div><div><label>Pilihan D</label><input name="option_d" required></div></div>
            <label>Jawaban benar</label><select name="correct_option"><option>A</option><option>B</option><option>C</option><option>D</option></select><button type="submit">Tambah pertanyaan</button>
        </form>
    </section>

    <section class="panel"><h2>Daftar pertanyaan</h2>
        <?php if (!$questions): ?><p>Belum ada pertanyaan.</p><?php endif; ?>
                <?php foreach ($questions as $question): ?>
            <div class="question">
                <form method="post">
                    <input type="hidden" name="question_id" value="<?= (int) $question['id'] ?>">
                    <label>Pertanyaan</label>
                    <textarea name="question" rows="2" required><?= htmlspecialchars($question['question'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    <div class="grid">
                        <?php foreach (['a','b','c','d'] as $letter): ?>
                            <div><label>Pilihan <?= strtoupper($letter) ?></label><input name="option_<?= $letter ?>" value="<?= htmlspecialchars($question['option_' . $letter], ENT_QUOTES, 'UTF-8') ?>" required></div>
                        <?php endforeach; ?>
                    </div>
                    <label>Jawaban benar</label>
                    <select name="correct_option">
                        <?php foreach (['A','B','C','D'] as $letter): ?><option <?= $question['correct_option'] === $letter ? 'selected' : '' ?>><?= $letter ?></option><?php endforeach; ?>
                    </select>
                    <div class="question-actions">
                        <button type="submit" name="action" value="update_question">Simpan perubahan</button>
                        <button type="submit" name="action" value="delete_question" formnovalidate onclick="return confirm('Hapus pertanyaan ini?')">Hapus</button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </section>

</main>
<div class="confirm-overlay" id="finish-confirm" hidden>
    <section class="confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="finish-confirm-title" aria-describedby="finish-confirm-text">
        <span class="confirm-icon" aria-hidden="true">!</span>
        <h2 id="finish-confirm-title">Selesaikan kuis?</h2>
        <p id="finish-confirm-text">Peserta di room ini tidak dapat melanjutkan setelah kuis diselesaikan.</p>
        <div class="confirm-actions">
            <button type="button" class="confirm-cancel" id="finish-cancel">Kembali</button>
            <button type="button" class="confirm-submit" id="finish-submit">Ya, Selesaikan</button>
        </div>
    </section>
</div>
<div class="confirm-overlay" id="delete-confirm" hidden>
    <section class="confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="delete-confirm-title" aria-describedby="delete-confirm-text">
        <span class="confirm-icon" aria-hidden="true">!</span>
        <h2 id="delete-confirm-title">Hapus room selesai?</h2>
        <p id="delete-confirm-text">Room, daftar peserta, nilai, dan analisis jawabannya akan dihapus permanen.</p>
        <div class="confirm-actions">
            <button type="button" class="confirm-cancel" id="delete-cancel">Batal</button>
            <button type="button" class="confirm-submit delete-confirm-submit" id="delete-submit">Ya, Hapus Room</button>
        </div>
    </section>
</div>
<script>
let formToFinish = null;
const finishDialog = document.getElementById('finish-confirm');
const finishCancel = document.getElementById('finish-cancel');
document.querySelectorAll('[data-finish-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        event.preventDefault();
        formToFinish = form;
        finishDialog.hidden = false;
        finishCancel.focus();
    });
});
function closeFinishDialog() {
    finishDialog.hidden = true;
    formToFinish = null;
}
finishCancel.addEventListener('click', closeFinishDialog);
document.getElementById('finish-submit').addEventListener('click', () => {
    if (formToFinish) formToFinish.submit();
});
finishDialog.addEventListener('click', event => {
    if (event.target === finishDialog) closeFinishDialog();
});
let formToDelete = null;
const deleteDialog = document.getElementById('delete-confirm');
const deleteCancel = document.getElementById('delete-cancel');
document.querySelectorAll('[data-delete-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        event.preventDefault();
        formToDelete = form;
        deleteDialog.hidden = false;
        deleteCancel.focus();
    });
});
function closeDeleteDialog() {
    deleteDialog.hidden = true;
    formToDelete = null;
}
deleteCancel.addEventListener('click', closeDeleteDialog);
document.getElementById('delete-submit').addEventListener('click', () => {
    if (formToDelete) formToDelete.submit();
});
deleteDialog.addEventListener('click', event => {
    if (event.target === deleteDialog) closeDeleteDialog();
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !finishDialog.hidden) closeFinishDialog();
    if (event.key === 'Escape' && !deleteDialog.hidden) closeDeleteDialog();
});
</script>
</body>
</html>

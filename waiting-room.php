<?php
require_once __DIR__ . '/includes/game-data.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$isAdmin = empty($_SESSION['participant_id']) && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
if (!$isAdmin && empty($_SESSION['participant_id'])) { header('Location: index.html'); exit; }
if (!$isAdmin && !hash_equals(getGameCode($pdo), (string) ($_SESSION['game_code'] ?? ''))) { header('Location: index.html'); exit; }
$name = $isAdmin ? (string) ($_SESSION['user_name'] ?? 'Admin') : (string) $_SESSION['participant_name'];
$roomId = $isAdmin ? (int) ($_GET['room'] ?? activeRoomId($pdo)) : (int) ($_SESSION['room_id'] ?? 0);
$room = roomById($pdo, $roomId);
if (!$room) { header('Location: admin/dashboard.php'); exit; }
$roomCode = (string) $room['room_code'];
$roomStatus = (string) $room['status'];
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Waiting Room | PROJECT 1001</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;font-family:Inter,Arial,sans-serif;color:#fff;background:radial-gradient(ellipse at 50% 10%,#ffb547 0,#7b3b91 24%,#281146 58%,#100b24 100%);overflow-x:hidden}.lobby{min-height:100vh;padding:22px clamp(16px,4vw,54px);position:relative;background-image:linear-gradient(transparent 72%,rgba(12,7,30,.68)),repeating-linear-gradient(90deg,transparent 0 79px,rgba(237,141,255,.09) 80px),repeating-linear-gradient(0deg,transparent 0 79px,rgba(237,141,255,.07) 80px)}.top{display:flex;align-items:center;justify-content:space-between;gap:14px}.brand{font-weight:800;letter-spacing:.12em}.count{border:1px solid #ffffff30;background:#21133ba8;border-radius:999px;padding:10px 17px}.center{text-align:center;margin:7vh auto 28px;max-width:700px}.center h1{font-size:clamp(34px,6vw,62px);margin:14px 0;text-shadow:0 4px 24px #f7a8ff88}.center p{font-size:17px;color:#f3e8ff}.orb{width:124px;height:124px;border-radius:50%;margin:0 auto 20px;display:grid;place-items:center;font-size:45px;background:linear-gradient(145deg,#ffe0a3,#d95adb);box-shadow:0 0 55px #f9a4ff9c,0 20px 0 -7px #713990}.players{display:flex;flex-wrap:wrap;justify-content:center;gap:15px;max-width:1050px;margin:25px auto}.player{width:112px;text-align:center;padding:12px 8px;border-radius:18px;background:#1c123bbd;border:1px solid #ffffff22;box-shadow:0 8px 24px #09051f66;animation:rise .4s ease both}.avatar{margin:0 auto 8px;width:54px;height:54px;border-radius:17px;display:grid;place-items:center;font-size:22px;font-weight:bold;background:linear-gradient(145deg,#ffb152,#da4e9d);color:#fff}.player:nth-child(3n) .avatar{background:linear-gradient(145deg,#51d8d0,#5578e8)}.player:nth-child(3n+1) .avatar{background:linear-gradient(145deg,#ffde77,#ff774d)}.player span{font-size:13px;overflow-wrap:anywhere}.foot{position:fixed;bottom:0;left:0;right:0;padding:16px;text-align:center;background:linear-gradient(transparent,#120a2bee);color:#e8dafa}.foot a{color:#ffc4ec}.waiting{display:inline-block;padding:12px 20px;border-radius:999px;background:#6b46ad88;border:1px solid #ffffff35}.pulse{display:inline-block;width:8px;height:8px;background:#7cffc8;border-radius:50%;margin-right:9px;box-shadow:0 0 14px #7cffc8}@keyframes rise{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}@media(max-width:600px){.center{margin-top:8vh}.players{gap:9px}.player{width:calc(33.3% - 8px);min-width:90px}.top{font-size:13px}}
/* Animated human avatars with names below */
.players{align-items:flex-end;gap:18px;max-width:1100px}.player{width:126px;min-height:160px;padding:10px 8px 12px;transition:transform .2s,background .2s}.player:hover{transform:translateY(-6px);background:#34205bcf}.player .avatar{position:relative;display:block;width:88px;height:116px;margin:0 auto 1px;border-radius:0;background:none!important;font-size:initial}.person{position:absolute;inset:0;animation:personBob 2s ease-in-out infinite;filter:drop-shadow(0 5px 3px #0a061755)}.person span{position:absolute;display:block}.person .hair{z-index:3;left:30px;top:8px;width:29px;height:17px;border-radius:50% 50% 25% 20%;background:var(--hair);transform:rotate(-8deg)}.person .head{z-index:2;left:31px;top:14px;width:27px;height:31px;border-radius:46% 48% 43% 43%;background:var(--skin);box-shadow:inset -4px -2px #00000012}.person .head:before{content:"";position:absolute;left:7px;top:13px;width:3px;height:4px;border-radius:50%;background:#382138;box-shadow:10px 0 #382138}.person .head:after{content:"";position:absolute;left:10px;top:21px;width:7px;height:3px;border-bottom:1.5px solid #9a4352;border-radius:50%}.person .neck{z-index:1;left:40px;top:40px;width:10px;height:11px;background:var(--skin)}.person .body{z-index:2;left:26px;top:48px;width:37px;height:39px;border-radius:13px 13px 7px 7px;background:linear-gradient(100deg,var(--shirt),#ffffff55,var(--shirt))}.person .body:after{content:"";position:absolute;left:17px;top:4px;height:24px;border-left:2px solid #ffffff70}.person .arm{z-index:1;top:51px;width:11px;height:31px;border-radius:9px;background:var(--shirt);transform-origin:top center}.person .arm.left{left:22px;transform:rotate(13deg)}.person .arm.right{left:56px;transform:rotate(-21deg);animation:wave 2s ease-in-out infinite}.person .hand{top:76px;width:10px;height:10px;border-radius:50%;background:var(--skin)}.person .hand.left{left:23px}.person .hand.right{left:57px;animation:waveHand 2s ease-in-out infinite}.person .leg{z-index:1;top:82px;width:12px;height:26px;border-radius:3px 3px 6px 6px;background:var(--pants)}.person .leg.left{left:32px;transform:rotate(3deg)}.person .leg.right{left:47px;transform:rotate(-3deg)}.person .shoe{z-index:2;top:104px;width:18px;height:8px;border-radius:7px 4px 4px 4px;background:#f5e7db}.person .shoe.left{left:27px}.person .shoe.right{left:46px}.player .player-name{display:block;font-size:13px;line-height:1.3;overflow-wrap:anywhere;text-shadow:0 2px 5px #080314}@keyframes personBob{0%,100%{transform:translateY(1px)}50%{transform:translateY(-5px)}}@keyframes wave{0%,65%,100%{transform:rotate(-21deg)}78%,90%{transform:rotate(-58deg)}}@keyframes waveHand{0%,65%,100%{transform:translateY(0)}78%,90%{transform:translateY(-5px)}}@media(max-width:600px){.players{gap:7px}.player{width:calc(33.3% - 6px);min-width:88px;padding-left:2px;padding-right:2px}}
.start-game-button{display:inline-block;border:0;border-radius:999px;padding:14px 28px;background:linear-gradient(110deg,#f34d9a,#9b45dc);color:#fff;font-size:16px;font-weight:800;text-decoration:none;cursor:pointer;box-shadow:0 8px 24px #10051f66}.start-game-button:hover{filter:brightness(1.1);transform:translateY(-2px)}.enter-quiz-button{margin:12px auto}[hidden]{display:none!important}.orb{font-size:38px;font-weight:900;letter-spacing:1px}
</style></head>
<body><main class="lobby"><header class="top"><div class="brand">PROJECT 1001</div><div class="count">Kode: <strong><?= htmlspecialchars($roomCode, ENT_QUOTES, 'UTF-8') ?></strong> &nbsp;Â·&nbsp; <span id="player-count">ðŸ‘¥ Menghubungkan...</span></div></header>
<section class="center"><div class="orb">1001</div><h1>Waiting Room</h1><p><?php if ($isAdmin): ?>Pratinjau Admin · <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?><?php else: ?>Halo, <strong><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></strong>! Kamu sudah bergabung.<?php endif; ?></p><div class="waiting"><span class="pulse"></span><span id="room-status">Menunggu Admin memulai permainan...</span></div></section>
<section id="players" class="players" aria-live="polite"></section><footer class="foot"><?php if ($isAdmin): ?>
<?php if (!empty($_GET['error'])): ?><strong style="color:#ffd08a"><?= htmlspecialchars((string) $_GET['error'], ENT_QUOTES, 'UTF-8') ?></strong><br><?php endif; ?>
<?php if ($roomStatus === 'started'): ?>Permainan sudah dimulai. Peserta sedang masuk ke kuis.<?php else: ?><form action="admin/start-game.php?room=<?= $roomId ?>" method="post"><button class="start-game-button" type="submit">Mulai permainan</button></form><?php endif; ?>
<br><a href="admin/dashboard.php">Kembali ke Dashboard</a>
<?php else: ?><span id="waiting-instruction">Permainan akan dimulai ketika Admin menekan <strong>Mulai permainan</strong>.</span><a id="enter-quiz" class="start-game-button enter-quiz-button" href="quiz.php" hidden>MASUK</a><br><a href="logout.php">Keluar</a><?php endif; ?></footer></main>
<script>
window.isAdminLobby = <?= $isAdmin ? 'true' : 'false' ?>;
window.adminRoomId = <?= $isAdmin ? $roomId : 'null' ?>;
window.roomStatus = <?= json_encode($roomStatus) ?>;
const characterPalettes = [
    ['#f2bd91', '#39251f', '#ea597f', '#49306f'],
    ['#d99b70', '#20202b', '#54c8c0', '#343960'],
    ['#f4cfaa', '#5a3429', '#e3a840', '#374c6a'],
    ['#9b624d', '#191521', '#bd77dc', '#513a68'],
    ['#edc09a', '#3d2b26', '#4da6db', '#41406b']
];
let lastRoster = '';
async function refreshLobby() {
    try {
        const endpoint = window.isAdminLobby ? `api/admin-game-state.php?room=${window.adminRoomId}` : 'api/game-state.php';
        const response = await fetch(endpoint, {cache: 'no-store'});
        const state = await response.json();
        if (response.status === 401 && !window.isAdminLobby) { location.href = 'index.html'; return; }
        if (!response.ok || (!window.isAdminLobby && !state.success)) return;
        document.getElementById('player-count').textContent = '👥 ' + state.count + ' peserta';
        const hasStarted = state.status === 'started';
        document.getElementById('room-status').textContent = hasStarted
            ? (window.isAdminLobby ? 'Permainan dimulai. Peserta otomatis masuk ke kuis.' : 'Permainan dimulai! Membuka kuis...')
            : 'Menunggu Admin memulai permainan...';
        if (!window.isAdminLobby && hasStarted) {
            location.replace('quiz.php');
            return;
        }
        if (!window.isAdminLobby) {
            document.getElementById('enter-quiz').hidden = !hasStarted;
            document.getElementById('waiting-instruction').hidden = hasStarted;
        }
        const rosterKey = JSON.stringify(state.participants);
        if (rosterKey !== lastRoster) {
            lastRoster = rosterKey;
            const container = document.getElementById('players');
            container.replaceChildren();
            state.participants.forEach((name, index) => {
            const card = document.createElement('div'); card.className = 'player';
            const avatar = document.createElement('div'); avatar.className = 'avatar';
            const palette = characterPalettes[index % characterPalettes.length];
            avatar.style.setProperty('--skin', palette[0]); avatar.style.setProperty('--hair', palette[1]);
            avatar.style.setProperty('--shirt', palette[2]); avatar.style.setProperty('--pants', palette[3]);
            const person = document.createElement('div'); person.className = 'person'; person.setAttribute('aria-hidden', 'true');
            person.innerHTML = '<span class="hair"></span><span class="head"></span><span class="neck"></span><span class="body"></span><span class="arm left"></span><span class="arm right"></span><span class="hand left"></span><span class="hand right"></span><span class="leg left"></span><span class="leg right"></span><span class="shoe left"></span><span class="shoe right"></span>';
            const label = document.createElement('span'); label.className = 'player-name'; label.textContent = name;
                avatar.append(person); card.append(avatar, label); card.style.animationDelay = (Math.min(index, 20) * 35) + 'ms'; container.append(card);
            });
        }
    } catch (error) {}
}
refreshLobby(); setInterval(refreshLobby, 3000);
</script></body></html>


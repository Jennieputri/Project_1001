<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/game-data.php';
$roomId = (int) ($_GET['room'] ?? 0);
$room = roomById($pdo, $roomId);
if (!$room) { header('Location: dashboard.php'); exit; }
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hasil Room <?= htmlspecialchars($room['room_code'], ENT_QUOTES, 'UTF-8') ?></title>
<style>
*{box-sizing:border-box}body{margin:0;padding:28px;font-family:Arial,sans-serif;background:#f3f4f8;color:#1d2433}.wrap{width:min(100%,1500px);margin:auto}.top{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:22px}.top h1{margin:0;color:#a90020}.top p{margin:7px 0;color:#687184}.top a{color:#a90020}.panel{padding:22px;background:#fff;border-radius:18px;box-shadow:0 8px 28px #1e293b10}.panel h2{margin:0 0 16px;font-size:20px}.podium-panel{overflow:hidden;position:relative;margin-bottom:18px;background:radial-gradient(ellipse at 50% 0%,#fff8df,#fff 58%)}.podium-panel h2{text-align:center}.podium{display:flex;align-items:flex-end;justify-content:center;gap:18px;min-height:275px;padding:14px 10px 0}.podium-place{display:flex;flex-direction:column;align-items:center;width:min(30%,250px);opacity:0;animation:rise-in .75s cubic-bezier(.2,.8,.2,1) forwards}.podium-place.first{order:2}.podium-place.second{order:1;animation-delay:.16s}.podium-place.third{order:3;animation-delay:.32s}.winner-crown{font-size:30px;line-height:1;margin-bottom:5px;animation:crown-bob 1.8s ease-in-out infinite}.winner-medal{font-size:34px;line-height:1;margin-bottom:7px;filter:drop-shadow(0 3px 3px #0002)}.winner-name{max-width:100%;overflow-wrap:anywhere;text-align:center;font-weight:800;font-size:17px}.winner-score{margin:5px 0 10px;color:#667085;font-size:13px}.podium-step{display:grid;place-items:center;width:100%;border-radius:15px 15px 0 0;color:#fff;font-size:25px;font-weight:900;box-shadow:inset 0 1px #ffffff55}.first .podium-step{height:115px;background:linear-gradient(160deg,#f5c842,#d99012)}.second .podium-step{height:82px;background:linear-gradient(160deg,#aeb8c6,#778395)}.third .podium-step{height:62px;background:linear-gradient(160deg,#df9c68,#a95d37)}.podium-empty{min-height:180px;display:grid;place-items:center;text-align:center;color:#687184}.results-grid{display:grid;grid-template-columns:minmax(340px,.9fr) minmax(0,1.5fr);gap:18px;align-items:start}.rankings{display:grid;gap:10px}.rank{display:grid;grid-template-columns:42px minmax(0,1fr) auto;gap:11px;align-items:center;padding:12px;border:1px solid #eceef3;border-radius:13px}.number{width:34px;height:34px;border-radius:50%;display:grid;place-items:center;background:#fff0f2;color:#a90020;font-weight:800}.rank:nth-child(1) .number{background:#ffedb8;color:#795500}.rank strong{overflow-wrap:anywhere}.score{font-weight:800;color:#a90020;white-space:nowrap}.sub{display:block;margin-top:4px;color:#687184;font-size:12px}.questions{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:10px}.question{padding:13px;border:1px solid #eceef3;border-radius:13px}.question h3{margin:0 0 10px;font-size:14px;line-height:1.45}.bars{display:flex;gap:12px;font-size:13px}.good{color:#138347}.wrong{color:#c42640}.empty{color:#687184;padding:16px;border:1px dashed #ccd1dc;border-radius:12px}.insight{margin-bottom:14px;padding:13px;border-radius:12px;background:#fff6e8;color:#694c14}.error{margin:18px 0}.completed{color:#138347;font-size:12px;font-weight:700}@keyframes rise-in{from{opacity:0;transform:translateY(35px) scale(.94)}to{opacity:1;transform:translateY(0) scale(1)}}@keyframes crown-bob{0%,100%{transform:translateY(0) rotate(-4deg)}50%{transform:translateY(-6px) rotate(4deg)}}@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;scroll-behavior:auto!important}}@media(max-width:850px){body{padding:18px}.results-grid{grid-template-columns:1fr}.top{align-items:flex-start;flex-direction:column}}@media(max-width:520px){.podium{gap:8px;min-height:230px}.podium-place{width:33%}.winner-name{font-size:14px}.winner-score{font-size:11px}.first .podium-step{height:90px}.second .podium-step{height:65px}.third .podium-step{height:50px}.rank{grid-template-columns:38px minmax(0,1fr) auto}.score{font-size:13px}}
</style>
</head>
<body>
<main class="wrap">
    <header class="top">
        <div><h1>Hasil Room <?= htmlspecialchars($room['room_code'], ENT_QUOTES, 'UTF-8') ?></h1><p>Peringkat juara dan rekap jawaban peserta</p></div>
        <a href="dashboard.php">← Kembali ke dashboard</a>
    </header>
    <section class="panel podium-panel">
        <h2>🏆 Podium Juara</h2>
        <div class="podium" id="podium"><div class="podium-empty">Memuat hasil peserta...</div></div>
    </section>
    <div class="results-grid">
        <section class="panel"><h2>Hasil Peserta</h2><div class="rankings" id="rankings"><div class="empty">Memuat hasil...</div></div></section>
        <section class="panel"><h2>Analisis Soal</h2><div class="insight" id="insight">Menghitung ringkasan jawaban...</div><div class="questions" id="questions"></div></section>
    </div>
</main>
<script>
const roomId=<?= $roomId ?>;
const safe=(value)=>String(value??'');
function makePodiumPlace(player,place){
    const rankNames={1:'first',2:'second',3:'third'};
    const medals={1:'🥇',2:'🥈',3:'🥉'};
    const card=document.createElement('div');card.className='podium-place '+rankNames[place];
    if(place===1){const crown=document.createElement('div');crown.className='winner-crown';crown.textContent='👑';card.append(crown)}
    const medal=document.createElement('div');medal.className='winner-medal';medal.textContent=medals[place];
    const name=document.createElement('div');name.className='winner-name';name.textContent=safe(player.participant_name);
    const score=document.createElement('div');score.className='winner-score';score.textContent=`${player.correct_count} benar · ${player.wrong_count} salah`;
    const step=document.createElement('div');step.className='podium-step';step.textContent=place;
    card.append(medal,name,score,step);return card;
}
async function loadResults(){
    try{
        const response=await fetch('../api/room-monitor.php?room='+roomId,{cache:'no-store'});
        if(!response.ok)throw new Error('Gagal mengambil hasil room.');
        const data=await response.json();
        const podium=document.getElementById('podium');podium.replaceChildren();
        const players=data.players||[];
        if(players.length){players.slice(0,3).forEach((player,index)=>podium.append(makePodiumPlace(player,index+1)))}
        else{const empty=document.createElement('div');empty.className='podium-empty';empty.textContent='Belum ada peserta di room ini.';podium.append(empty)}

        const rankings=document.getElementById('rankings');rankings.replaceChildren();
        if(!players.length){const empty=document.createElement('div');empty.className='empty';empty.textContent='Belum ada data peserta untuk room ini.';rankings.append(empty)}
        players.forEach((player,index)=>{
            const row=document.createElement('div');row.className='rank';
            const number=document.createElement('span');number.className='number';number.textContent=index+1;
            const person=document.createElement('div');const name=document.createElement('strong');name.textContent=safe(player.participant_name);
            const detail=document.createElement('span');detail.className='sub';detail.textContent=`${player.correct_count} benar · ${player.wrong_count} salah · ${player.answered} dijawab`;
            if(player.finished){const done=document.createElement('span');done.className='completed';done.textContent='Selesai';detail.append(' · ',done)}
            person.append(name,detail);const score=document.createElement('span');score.className='score';score.textContent=`${player.score}/${data.question_count}`;
            row.append(number,person,score);rankings.append(row);
        });

        const stats=data.question_stats||[];const insight=document.getElementById('insight');
        if(stats.length){const mostCorrect=[...stats].sort((a,b)=>b.correct_count-a.correct_count)[0];const mostWrong=[...stats].sort((a,b)=>b.wrong_count-a.wrong_count)[0];insight.textContent=`Paling banyak benar: soal ${mostCorrect.number} (${mostCorrect.correct_count}). Paling banyak salah: soal ${mostWrong.number} (${mostWrong.wrong_count}).`}
        else insight.textContent='Belum ada data jawaban.';
        const questions=document.getElementById('questions');questions.replaceChildren();
        stats.forEach(question=>{const card=document.createElement('article');card.className='question';const title=document.createElement('h3');title.textContent=`Soal ${question.number}. ${question.question}`;const bars=document.createElement('div');bars.className='bars';const correct=document.createElement('span');correct.className='good';correct.textContent=`Benar: ${question.correct_count}`;const wrong=document.createElement('span');wrong.className='wrong';wrong.textContent=`Salah: ${question.wrong_count}`;bars.append(correct,wrong);card.append(title,bars);questions.append(card)});
    }catch(error){const rankings=document.getElementById('rankings');rankings.replaceChildren();const message=document.createElement('div');message.className='empty';message.textContent='Gagal memuat hasil room. Muat ulang halaman untuk mencoba lagi.';rankings.append(message)}
}
loadResults();
</script>
</body>
</html>

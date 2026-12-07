document.addEventListener('DOMContentLoaded', () => {
    const questions = window.quizQuestions || [];
    const options = ['A', 'B', 'C', 'D'];
    let current = 0;
    let score = 0;
    let locked = false;
    let timerInterval = null;
    let timeoutAdvance = null;
    const questionEl = document.getElementById('question');
    const answersEl = document.getElementById('answers');
    const feedback = document.getElementById('feedback');
    const next = document.getElementById('next');
    const timerEl = document.getElementById('timer');
    function stopTimer() {
        if (timerInterval !== null) clearInterval(timerInterval);
        timerInterval = null;
    }

    function advanceQuestion() {
        if (current < questions.length - 1) { current++; renderQuestion(); }
        else showResult();
    }

    function startTimer() {
        stopTimer();
        const deadline = Date.now() + 30_000;
        let remaining = 30;
        timerEl.textContent = `Waktu: ${remaining} detik`;
        timerEl.classList.remove('urgent');
        timerInterval = setInterval(() => {
            remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            timerEl.textContent = `Waktu: ${remaining} detik`;
            timerEl.classList.toggle('urgent', remaining <= 5);
            if (remaining <= 0) {
                stopTimer();
                if (locked) return;
                locked = true;
                answersEl.querySelectorAll('button').forEach(button => button.disabled = true);
                feedback.textContent = 'Waktu habis. Lanjut ke pertanyaan berikutnya…';
                timeoutAdvance = setTimeout(advanceQuestion, 800);
            }
        }, 100);
    }

    function renderQuestion() {
        locked = false;
        const q = questions[current];
        document.getElementById('counter').textContent = `PERTANYAAN ${current + 1} DARI ${questions.length}`;
        document.getElementById('progress-fill').style.width = `${(current / questions.length) * 100}%`;
        questionEl.textContent = q.question;
        answersEl.replaceChildren();
        feedback.textContent = '';
        next.style.display = 'none';
        if (timeoutAdvance !== null) clearTimeout(timeoutAdvance);
        timeoutAdvance = null;
        options.forEach(letter => {
            const button = document.createElement('button');
            button.className = 'answer';
            button.type = 'button';
            button.textContent = `${letter}. ${q[`option_${letter.toLowerCase()}`]}`;
            button.addEventListener('click', () => submitAnswer(letter, button));
            answersEl.append(button);
        });
        startTimer();
    }

    async function submitAnswer(letter, selected) {
        if (locked) return;
        locked = true;
        stopTimer();
        answersEl.querySelectorAll('button').forEach(button => button.disabled = true);
        selected.classList.add('selected');
        try {
            const response = await fetch('api/submit-answer.php', {
                method: 'POST', headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({question_id: questions[current].id, answer: letter})
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Jawaban tidak tersimpan.');
            if (result.correct) {
                score++;
                selected.classList.add('good');
                feedback.textContent = 'Benar! Jawabanmu tercatat.';
            } else {
                selected.classList.add('bad');
                const correctButton = [...answersEl.children].find(button => button.textContent.startsWith(result.correct_option + '.'));
                if (correctButton) correctButton.classList.add('good');
                feedback.textContent = `Belum tepat. Jawaban yang benar: ${result.correct_option}.`;
            }
            next.textContent = current === questions.length - 1 ? 'Lihat hasil →' : 'Pertanyaan berikutnya →';
            next.style.display = 'inline-block';
        } catch (error) {
            locked = false;
            answersEl.querySelectorAll('button').forEach(button => button.disabled = false);
            feedback.textContent = error.message;
            startTimer();
        }
    }

    async function showResult() {
        const musicFrame = document.getElementById('quiz-music');
        if (musicFrame) musicFrame.src = 'about:blank';
        document.getElementById('quiz-view').hidden = true;
        const resultBox = document.getElementById('result');
        resultBox.hidden = false;
        let finalScore = score;
        try {
            const response = await fetch('api/finish-quiz.php', {method: 'POST'});
            const result = await response.json();
            if (response.ok && result.success) finalScore = result.score;
        } catch (e) { /* tampilkan nilai sesi ini jika koneksi terputus */ }
        resultBox.innerHTML = `<div class="brand">KUIS SELESAI</div><h1>Terima kasih, ${escapeHtml(window.participantName)}!</h1><p>Nilai kamu</p><strong>${finalScore} / ${questions.length}</strong><p class="muted">Jawaban benar dari ${questions.length} pertanyaan Fiber Optik, Telkom Akses, dan FTTH.</p><a href="logout.php">Keluar dari permainan</a>`;
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
    }

    next.addEventListener('click', () => {
        stopTimer();
        advanceQuestion();
    });
    renderQuestion();
});

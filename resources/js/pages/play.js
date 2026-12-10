import '../lib/start';
import { celebrate, clearAnswerEffect, snapCable } from '../lib/answer-effects';
import { changeIcon, element, find, findAll, formatNumber } from '../lib/dom';
import { request } from '../lib/http';
import { countUp, prefersStillness } from '../lib/motion';
import { playEffect, playMusicWhenAllowed, quietMusic, restoreMusic, soundIsEnabled, stopMusic, toggleSound } from '../lib/sound';
import { toast } from '../lib/toast';

const URGENT_SECONDS = 5;
const NOTICE_SECONDS = 10;

const page = find('[data-play]');
const body = find('[data-play-body]');
const timer = find('[data-timer]');
const timerLight = find('[data-timer-light]');
const secondsNode = find('[data-seconds]');
const questionNode = find('[data-question]');
const optionsBox = find('[data-options]');
const optionButtons = findAll('.option', optionsBox);
const splices = find('[data-splices]');
const verdict = find('[data-verdict]');
const nextButton = find('[data-next]');
const soundButton = find('[data-sound-toggle]');

let current = null;
let isAcceptingAnswer = false;
let frameRequest = null;

function openResult()
{
    stopMusic();
    location.replace(page.dataset.resultUrl);
}

function renderSplices(history, total, position)
{
    splices.replaceChildren(
        ...Array.from({ length: total }, (_, index) =>
        {
            const node = element('li');

            if (index < history.length)
            {
                node.classList.add('is-done', history[index] ? 'is-correct' : 'is-wrong');
            }

            node.classList.toggle('is-current', index === position - 1);

            return node;
        }),
    );
}

function renderStreak(streak)
{
    find('[data-streak-box]').hidden = streak < 2;
    find('[data-streak]').textContent = streak;
}

function setUrgent(isUrgent)
{
    timer.classList.toggle('is-urgent', isUrgent);
    body.classList.toggle('is-urgent', isUrgent);
}

function startTimer(remainingMs, limitMs)
{
    const deadline = performance.now() + remainingMs;
    let shownSeconds = null;

    function step(now)
    {
        const left = Math.max(0, deadline - now);
        const seconds = Math.ceil(left / 1000);
        timerLight.style.transform = `scaleX(${left / limitMs})`;

        if (seconds !== shownSeconds)
        {
            shownSeconds = seconds;
            secondsNode.textContent = seconds;
            setUrgent(seconds <= URGENT_SECONDS);

            if (seconds <= URGENT_SECONDS && seconds > 0)
            {
                playEffect('tick');
            }

            find('[data-time-notice]').textContent = seconds === NOTICE_SECONDS ? `Sisa ${NOTICE_SECONDS} detik` : '';
        }

        if (left === 0)
        {
            submitAnswer(null);

            return;
        }

        frameRequest = requestAnimationFrame(step);
    }

    cancelAnimationFrame(frameRequest);
    frameRequest = requestAnimationFrame(step);
}

function renderQuestion(question)
{
    current = question;
    clearAnswerEffect();
    restoreMusic();
    playEffect('question');
    find('[data-loading]').hidden = true;
    find('[data-question-box]').hidden = false;
    optionsBox.hidden = false;
    optionsBox.classList.remove('is-locked');
    verdict.hidden = true;

    find('[data-position]').textContent = `Soal ${question.position} dari ${question.total}`;
    questionNode.textContent = question.question;
    optionButtons.forEach((button, index) =>
    {
        button.disabled = false;
        button.classList.remove('is-chosen', 'is-correct', 'is-wrong');
        button.style.setProperty('--entry-delay', `${120 + index * 60}ms`);
        find('[data-option-text]', button).textContent = question.options[button.dataset.core];
    });

    renderSplices(question.history, question.total, question.position);
    renderStreak(question.streak);
    find('[data-points]').textContent = formatNumber(question.points);
    find('[data-points]').dataset.shownValue = question.points;

    body.classList.remove('is-entering');
    void body.offsetWidth;
    body.classList.add('is-entering');
    scrollTo({ top: 0 });
    questionNode.focus({ preventScroll: true });
    isAcceptingAnswer = true;
    startTimer(question.remaining_ms, question.limit_ms);
}

async function loadQuestion()
{
    nextButton.setAttribute('aria-busy', 'true');

    try
    {
        const payload = await request('POST', page.dataset.questionUrl);

        if (payload.status === 'question')
        {
            renderQuestion(payload);
        }
        else if (payload.status === 'waiting')
        {
            location.replace(page.dataset.lobbyUrl);
        }
        else
        {
            openResult();
        }
    }
    catch (failure)
    {
        toast(failure.message ?? 'Soal gagal dimuat.', true);
        setTimeout(loadQuestion, 3000);
    }
    finally
    {
        nextButton.removeAttribute('aria-busy');
    }
}

function describeVerdict(result)
{
    if (result.timed_out)
    {
        return ['Waktu habis', `Jawaban yang benar: ${current.options[result.correct_option]}.`];
    }

    if (result.is_correct)
    {
        return [result.streak > 1 ? `Benar, ${result.streak} kali beruntun` : 'Benar', ''];
    }

    return ['Belum tepat', `Jawaban yang benar: ${current.options[result.correct_option]}.`];
}

function renderVerdict(result, chosenOption)
{
    optionsBox.classList.add('is-locked');
    optionButtons.forEach((button) =>
    {
        const isKey = button.dataset.core === result.correct_option;
        const isWrongChoice = button.dataset.core === chosenOption && !isKey;
        button.classList.toggle('is-correct', isKey);
        button.classList.toggle('is-wrong', isWrongChoice);
        changeIcon(button, isWrongChoice ? 'cross' : 'check');
    });

    const [title, detail] = describeVerdict(result);
    find('[data-verdict-title]').textContent = title;
    find('[data-verdict-detail]').textContent = [detail, result.explanation].filter(Boolean).join(' ');
    find('[data-verdict-points]').textContent = `+${formatNumber(result.points_awarded)}`;
    find('[data-verdict-rank]').textContent = `${result.standing.rank} dari ${result.standing.player_count}`;
    nextButton.textContent = result.is_last ? 'Lihat hasil' : 'Soal berikutnya';
    verdict.classList.toggle('verdict--correct', result.is_correct);
    verdict.hidden = false;

    renderSplices([...current.history, result.is_correct], current.total, null);
    renderStreak(result.streak);
    countUp(find('[data-points]'), result.points);
    nextButton.focus({ preventScroll: true });
    quietMusic();
    showAnswerEffect(result.is_correct, chosenOption);
}

function showAnswerEffect(isCorrect, chosenOption)
{
    const origin = optionButtons.find((button) => button.dataset.core === chosenOption) ?? optionsBox;

    if (isCorrect)
    {
        playEffect('correct');
        celebrate(origin);
    }
    else
    {
        playEffect('wrong');
        snapCable(origin, body);
    }
}

async function submitAnswer(option)
{
    if (!isAcceptingAnswer)
    {
        return;
    }

    isAcceptingAnswer = false;
    cancelAnimationFrame(frameRequest);

    if (option !== null)
    {
        playEffect('choose');
    }

    optionButtons.forEach((button) =>
    {
        button.disabled = true;
        button.classList.toggle('is-chosen', button.dataset.core === option);
    });

    try
    {
        renderVerdict(await request('POST', page.dataset.answerUrl, { position: current.position, option }), option);
    }
    catch (failure)
    {
        toast(failure.message ?? 'Jawaban gagal dikirim.', true);
        setTimeout(loadQuestion, 1200);
    }
}

function renderSoundButton()
{
    soundButton.setAttribute('aria-pressed', String(soundIsEnabled()));
    changeIcon(soundButton, soundIsEnabled() ? 'sound' : 'mute');
}

async function showCountdown()
{
    const shouldCount = sessionStorage.getItem('quiz-countdown') === 'pending' && !prefersStillness();
    sessionStorage.removeItem('quiz-countdown');

    if (!shouldCount)
    {
        return;
    }

    const overlay = element('div', { className: 'countdown', attributes: { 'aria-hidden': 'true' } });
    document.body.append(overlay);

    for (const number of ['3', '2', '1'])
    {
        playEffect('countdown');
        overlay.className = `countdown countdown--${number}`;
        overlay.replaceChildren(element('span', { className: 'countdown__number', text: number }));
        await new Promise((resolve) => setTimeout(resolve, 800));
    }

    overlay.remove();
}

optionButtons.forEach((button) => button.addEventListener('click', () => submitAnswer(button.dataset.core)));
nextButton.addEventListener('click', () =>
{
    if (nextButton.getAttribute('aria-busy') !== 'true')
    {
        loadQuestion();
    }
});
soundButton.addEventListener('click', () =>
{
    toggleSound();
    renderSoundButton();
});
document.addEventListener('keydown', (event) =>
{
    const option = event.key.toUpperCase();
    const hasModifier = event.ctrlKey || event.metaKey || event.altKey;

    if (!hasModifier && !event.repeat && ['A', 'B', 'C', 'D'].includes(option))
    {
        submitAnswer(option);
    }
});

renderSoundButton();
playMusicWhenAllowed();
showCountdown().then(loadQuestion);

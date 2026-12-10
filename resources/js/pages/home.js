import '../lib/start';
import { celebrate, snapCable } from '../lib/answer-effects';
import { find, findAll } from '../lib/dom';
import { handleSubmit } from '../lib/form';
import { request } from '../lib/http';
import { prefersStillness } from '../lib/motion';
import { showOpenRooms } from '../lib/open-rooms';
import { createQuizReel } from '../lib/quiz-reel';
import { playEffect } from '../lib/sound';

const joinForm = find('[data-join-form]');
const codeInput = joinForm.elements.code;
const reel = createQuizReel(find('[data-reel]'));

function chooseRoom(code)
{
    codeInput.value = code;
    codeInput.dispatchEvent(new Event('input', { bubbles: true }));
    joinForm.scrollIntoView({ block: 'center', behavior: prefersStillness() ? 'auto' : 'smooth' });
    joinForm.elements.name.focus({ preventScroll: true });
}

codeInput.addEventListener('input', () =>
{
    codeInput.value = codeInput.value.replace(/\D/g, '');
    reel.showCode(codeInput.value);
});

if (codeInput.value)
{
    reel.showCode(codeInput.value);
    joinForm.elements.name.focus();
}

showOpenRooms(find('[data-open-rooms]'), chooseRoom);

handleSubmit(joinForm, async (values) =>
{
    const result = await request('POST', joinForm.dataset.endpoint, values);
    location.assign(result.redirect);
});

const sample = find('[data-sample]');
const sampleOptions = findAll('.option', sample);

sampleOptions.forEach((button) =>
    button.addEventListener('click', () =>
    {
        const isCorrect = button.dataset.core === sample.dataset.answer;
        sampleOptions.forEach((option) =>
        {
            option.disabled = true;
            option.classList.toggle('is-chosen', option === button);
            option.classList.toggle('is-correct', option.dataset.core === sample.dataset.answer);
        });
        find('.options', sample).classList.add('is-locked');
        find('[data-sample-feedback]', sample).textContent = isCorrect
            ? 'Benar. GPON memakai 1490 nm untuk downstream dan 1310 nm untuk upstream.'
            : 'Belum tepat. Downstream GPON memakai 1490 nm, sedangkan 1310 nm dipakai untuk upstream.';

        if (isCorrect)
        {
            playEffect('correct');
            celebrate(button);
        }
        else
        {
            playEffect('wrong');
            snapCable(button, sample);
        }
    }),
);

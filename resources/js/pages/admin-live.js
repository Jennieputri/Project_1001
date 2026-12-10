import '../lib/start';
import { createAnalysisItem, hardestFirst } from '../lib/analysis';
import { confirmAction } from '../lib/dialog';
import { element, find, formatNumber } from '../lib/dom';
import { poll, request } from '../lib/http';
import { createStandings } from '../lib/standings';
import { toast } from '../lib/toast';

const HARDEST_SHOWN = 5;
const live = find('[data-live]');
const updateStandings = createStandings(find('[data-standings]'));

const stopPolling = poll(async () =>
{
    const state = await request('GET', live.dataset.monitorUrl);

    if (state.status === 'completed')
    {
        stopPolling();
        location.reload();

        return;
    }

    const hardest = hardestFirst(state.questions).slice(0, HARDEST_SHOWN);
    find('[data-finished]').textContent = `${state.summary.finished_count} dari ${state.summary.player_count}`;
    find('[data-answered]').textContent
        = `${formatNumber(state.summary.answered_count)} dari ${formatNumber(state.summary.player_count * state.question_count)}`;
    find('[data-accuracy]').textContent = `${state.summary.accuracy}%`;
    updateStandings(state.players, state.question_count);
    find('[data-hardest]').replaceChildren(
        ...(hardest.length > 0
            ? hardest.map((question) => createAnalysisItem(question, false))
            : [element('li', { className: 'ledger__meta', text: 'Muncul setelah jawaban pertama masuk.' })]),
    );
}, 2500);

find('[data-finish]').addEventListener('click', async () =>
{
    const isConfirmed = await confirmAction({
        title: 'Akhiri kuis sekarang?',
        text: 'Peserta yang belum selesai tidak bisa melanjutkan. Nilai yang sudah masuk tetap dihitung.',
        acceptLabel: 'Akhiri kuis',
    });

    if (!isConfirmed)
    {
        return;
    }

    try
    {
        const result = await request('POST', live.dataset.finishUrl);
        stopPolling();
        location.assign(result.redirect);
    }
    catch (failure)
    {
        toast(failure.message, true);
    }
});

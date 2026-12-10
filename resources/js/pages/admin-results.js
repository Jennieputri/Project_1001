import '../lib/start';
import { createAnalysisItem, hardestFirst } from '../lib/analysis';
import { element, find, formatNumber } from '../lib/dom';
import { request } from '../lib/http';
import { createStandings } from '../lib/standings';
import { toast } from '../lib/toast';

const results = find('[data-results]');

function createPodiumPlace(player, index)
{
    return element('li', { className: `podium__place podium__place--${index + 1}` }, [
        element('div', {}, [
            element('p', { className: 'podium__name', text: player.name }),
            element('p', { className: 'podium__points', text: `${formatNumber(player.points)} poin` }),
        ]),
        element('div', { className: 'podium__step', text: player.rank }),
    ]);
}

async function showResults()
{
    const state = await request('GET', results.dataset.monitorUrl);
    const analysis = hardestFirst(state.questions);

    find('[data-players]').textContent = state.summary.player_count;
    find('[data-answered]').textContent = formatNumber(state.summary.answered_count);
    find('[data-accuracy]').textContent = `${state.summary.accuracy}%`;
    find('[data-podium]').append(...state.players.slice(0, 3).map(createPodiumPlace));
    createStandings(find('[data-standings]'))(state.players, state.question_count);
    find('[data-analysis]').append(
        ...(analysis.length > 0
            ? analysis.map((question) => createAnalysisItem(question, true))
            : [element('li', { className: 'ledger__meta', text: 'Tidak ada jawaban yang tercatat di room ini.' })]),
    );
}

showResults().catch((failure) => toast(failure.message, true));

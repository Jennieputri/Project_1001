import '../lib/start';
import { find } from '../lib/dom';
import { poll, request } from '../lib/http';
import { createRoster } from '../lib/roster';

const lobby = find('[data-lobby]');
const updateRoster = createRoster(find('[data-roster]'), find('[data-roster-count]'), lobby.dataset.self);

const stopPolling = poll(async () =>
{
    const state = await request('GET', lobby.dataset.endpoint);

    if (state.status !== 'waiting')
    {
        stopPolling();
        sessionStorage.setItem('quiz-countdown', 'pending');
        location.replace(lobby.dataset.playUrl);

        return;
    }

    updateRoster(state.players);
}, 2000);

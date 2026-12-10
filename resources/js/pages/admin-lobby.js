import '../lib/start';
import { find } from '../lib/dom';
import { poll, request } from '../lib/http';
import { createRoster } from '../lib/roster';
import { toast } from '../lib/toast';

const host = find('[data-host]');
const startButton = find('[data-start]');
const updateRoster = createRoster(find('[data-roster]'), find('[data-roster-count]'));

const stopPolling = poll(async () =>
{
    const state = await request('GET', host.dataset.monitorUrl);

    if (state.status !== 'waiting')
    {
        stopPolling();
        location.reload();

        return;
    }

    updateRoster(state.players.map((player) => player.name));
    startButton.disabled = state.players.length === 0;
}, 2000);

startButton.addEventListener('click', async () =>
{
    startButton.disabled = true;

    try
    {
        const result = await request('POST', host.dataset.startUrl);
        stopPolling();
        location.assign(result.redirect);
    }
    catch (failure)
    {
        toast(failure.message, true);
        startButton.disabled = false;
    }
});

find('[data-copy]').addEventListener('click', async (event) =>
{
    const button = event.currentTarget;

    try
    {
        await navigator.clipboard.writeText(button.dataset.copy);
        toast('Tautan gabung disalin.');
    }
    catch
    {
        toast(`Salin manual: ${button.dataset.copy}`, true);
    }
});

find('[data-fullscreen]').addEventListener('click', () =>
{
    if (document.fullscreenElement)
    {
        document.exitFullscreen();
    }
    else
    {
        host.requestFullscreen();
    }
});

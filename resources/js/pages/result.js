import '../lib/start';
import { celebrate } from '../lib/answer-effects';
import { find } from '../lib/dom';
import { poll, request } from '../lib/http';
import { countUp } from '../lib/motion';
import { playEffect } from '../lib/sound';

const PODIUM_SIZE = 3;

const result = find('[data-result]');
const pointsNode = find('[data-count-up]');
countUp(pointsNode, Number(pointsNode.dataset.countUp), 1400);

function announceFinalRank(rank)
{
    if (rank <= PODIUM_SIZE)
    {
        playEffect('podium');
        celebrate(pointsNode);
    }
    else
    {
        playEffect('finish');
    }
}

if (result.dataset.roomStatus === 'completed')
{
    announceFinalRank(Number(find('[data-rank]').textContent));
}
else
{
    const stopPolling = poll(async () =>
    {
        const standing = await request('GET', result.dataset.endpoint);
        find('[data-rank]').textContent = standing.rank;
        find('[data-player-count]').textContent = standing.player_count;

        if (standing.room_status === 'completed')
        {
            find('[data-rank-label]').textContent = 'Peringkat akhir';
            stopPolling();
            announceFinalRank(standing.rank);
        }
    }, 4000);
}

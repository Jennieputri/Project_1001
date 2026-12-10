import { element, find, formatNumber } from './dom';
import { animateReorder, countUp } from './motion';

function createRow()
{
    return element('li', { className: 'standings__row' }, [
        element('span', { className: 'standings__rank' }),
        element('span', { className: 'standings__name' }),
        element('span', { className: 'standings__points' }),
        element('div', { className: 'standings__detail' }, [
            element('div', { className: 'attenuation', attributes: { 'aria-hidden': 'true' } }, [
                element('span', { className: 'attenuation__correct' }),
                element('span', { className: 'attenuation__wrong' }),
            ]),
            element('span', { className: 'standings__progress' }),
        ]),
    ]);
}

function fillRow(row, player, questionCount)
{
    const wrongCount = player.answered - player.correct;
    find('.standings__rank', row).textContent = player.rank;
    find('.standings__name', row).textContent = player.name;
    countUp(find('.standings__points', row), player.points, 600);
    find('.attenuation__correct', row).style.setProperty('--share', player.correct / questionCount);
    find('.attenuation__wrong', row).style.setProperty('--share', wrongCount / questionCount);
    find('.standings__progress', row).textContent = player.finished
        ? `${player.correct} benar, selesai`
        : `${player.correct} benar dari ${formatNumber(player.answered)} dijawab`;
}

export function createStandings(list)
{
    const rows = new Map();

    return function update(players, questionCount)
    {
        animateReorder(list, () =>
        {
            players.forEach((player, index) =>
            {
                const row = rows.get(player.key) ?? createRow();
                rows.set(player.key, row);
                fillRow(row, player, questionCount);

                if (list.children[index] !== row)
                {
                    list.insertBefore(row, list.children[index] ?? null);
                }
            });
        });
    };
}

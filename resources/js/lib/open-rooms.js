import { element, find, icon } from './dom';
import { poll, request } from './http';

const FIBER_COUNT = 6;
const REFRESH_MS = 5000;

function createRow(room, fiber, choose)
{
    const button = element('button', { className: 'board__row', attributes: { type: 'button' }, data: { fiber } }, [
        element('span', { className: 'board__light', attributes: { 'aria-hidden': 'true' } }),
        element('span', { className: 'board__code', text: room.code }),
        element('span', { className: 'board__session' }, [
            element('strong', { text: room.title }),
            element('span', { text: `${room.question_count} soal, ${room.seconds} detik per soal` }),
        ]),
        element('span', { className: 'board__players', data: { players: '' } }),
        element('span', { className: 'board__opened', data: { opened: '' } }),
        element('span', { className: 'board__choose', text: 'Pilih' }, [icon('next')]),
    ]);
    button.addEventListener('click', () => choose(room.code));

    return element('li', {}, [button]);
}

function setText(node, text)
{
    if (node.textContent !== text)
    {
        node.textContent = text;
    }
}

function describeTotal(total, shownCount)
{
    if (total === 0)
    {
        return '';
    }

    return total > shownCount ? `${total} room terbuka, ${shownCount} terbaru tampil di sini` : `${total} room terbuka`;
}

export function showOpenRooms(section, choose)
{
    const board = find('[data-board]', section);
    const shortcut = find('[data-open-link]');
    const rows = new Map();
    let createdCount = 0;

    function render({ total, rooms })
    {
        const openCodes = new Set(rooms.map((room) => room.code));
        rows.forEach((row, code) =>
        {
            if (!openCodes.has(code))
            {
                row.remove();
                rows.delete(code);
            }
        });

        rooms.forEach((room, index) =>
        {
            if (!rows.has(room.code))
            {
                rows.set(room.code, createRow(room, (createdCount % FIBER_COUNT) + 1, choose));
                rows.get(room.code).style.setProperty('--arrival-delay', `${index * 60}ms`);
                createdCount++;
            }

            const row = rows.get(room.code);
            setText(find('[data-players]', row), room.player_count === 0 ? 'Belum ada pemain' : `${room.player_count} pemain menunggu`);
            setText(find('[data-opened]', row), `Dibuka ${room.opened}`);

            if (board.children[index] !== row)
            {
                board.insertBefore(row, board.children[index] ?? null);
            }
        });

        setText(find('[data-open-total]', section), describeTotal(total, rooms.length));
        find('[data-open-empty]', section).hidden = total > 0;
        setText(shortcut, `Lihat ${total} room yang terbuka`);
        shortcut.hidden = total === 0;
    }

    poll(async () => render(await request('GET', section.dataset.endpoint)), REFRESH_MS);
}

import '../lib/start';
import { confirmAction } from '../lib/dialog';
import { element, find, findAll, icon } from '../lib/dom';
import { handleSubmit } from '../lib/form';
import { request } from '../lib/http';
import { onSearch, renderPager } from '../lib/pager';
import { setUpSelects } from '../lib/select';
import { toast } from '../lib/toast';

const page = find('[data-rooms]');
const ledger = find('[data-ledger]');
const filters = { status: '', search: '', page: 1 };

async function deleteRoom(room)
{
    const isConfirmed = await confirmAction({
        title: `Hapus room ${room.code}?`,
        text: `Sesi "${room.title}" beserta ${room.player_count} peserta dan seluruh nilainya dihapus permanen.`,
        acceptLabel: 'Hapus permanen',
    });

    if (!isConfirmed)
    {
        return;
    }

    try
    {
        await request('DELETE', `${page.dataset.endpoint}/${room.code}`);
        toast(`Room ${room.code} dihapus.`);
        await loadRooms();
    }
    catch (failure)
    {
        toast(failure.message, true);
    }
}

function createActions(room)
{
    if (room.status === 'started')
    {
        return [];
    }

    const deleteButton = element(
        'button',
        { className: 'icon-button icon-button--danger', attributes: { type: 'button', 'aria-label': `Hapus room ${room.code}` } },
        [icon('trash')],
    );
    deleteButton.addEventListener('click', () => deleteRoom(room));

    return [deleteButton];
}

function createRow(room)
{
    return element('tr', {}, [
        element('td', {}, [element('a', { className: 'ledger__code', text: room.code, attributes: { href: room.url } })]),
        element('td', {}, [
            element('p', { className: 'ledger__title', text: room.title }),
            element('p', { className: 'ledger__meta', text: `${room.template}, ${room.question_count} soal, ${room.seconds} detik` }),
        ]),
        element('td', {}, [element('span', { className: `status status--${room.status}`, text: room.status_label })]),
        element('td', { className: 'is-number', text: room.player_count, data: { label: 'Peserta' } }),
        element('td', { className: 'ledger__meta' }, [element('p', { text: room.created_at }), element('p', { text: room.creator })]),
        element('td', {}, [element('div', { className: 'ledger__actions' }, createActions(room))]),
    ]);
}

async function loadRooms()
{
    ledger.setAttribute('aria-busy', 'true');

    try
    {
        const result = await request('GET', page.dataset.endpoint, { ...filters, length: 10 });
        find('[data-rows]').replaceChildren(...result.rows.map(createRow));
        find('table', ledger).hidden = result.total === 0;
        find('[data-empty]').hidden = result.total > 0;
        renderPager(find('[data-pager]'), result, 'room', (pageNumber) =>
        {
            filters.page = pageNumber;
            loadRooms();
        });
    }
    catch (failure)
    {
        toast(failure.message, true);
    }
    finally
    {
        ledger.removeAttribute('aria-busy');
    }
}

findAll('[data-status]').forEach((button, _, buttons) =>
    button.addEventListener('click', () =>
    {
        buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        Object.assign(filters, { status: button.dataset.status, page: 1 });
        loadRooms();
    }),
);

onSearch(find('[data-search]'), (search) =>
{
    Object.assign(filters, { search, page: 1 });
    loadRooms();
});

const roomForm = find('[data-room-form]');
const roomDialog = find('#room-dialog');
const templateSelect = find('[data-template]');
const questionCount = find('[data-question-count]');
const largestRoom = Number(questionCount.max);

function useWholeTemplate()
{
    const available = Number(templateSelect.selectedOptions[0]?.dataset.count ?? 0);
    questionCount.max = available > 0 ? Math.min(largestRoom, available) : largestRoom;
    questionCount.value = available > 0 ? questionCount.max : '';
}

setUpSelects();
templateSelect.addEventListener('change', useWholeTemplate);
useWholeTemplate();

if (roomDialog.dataset.opensAtLoad === 'yes')
{
    roomDialog.showModal();
    history.replaceState(null, '', location.pathname);
}

handleSubmit(roomForm, async (values) =>
{
    const result = await request('POST', roomForm.dataset.endpoint, values);
    location.assign(result.redirect);
});

loadRooms();

import '../lib/start';
import { confirmAction } from '../lib/dialog';
import { element, find, icon } from '../lib/dom';
import { clearErrors, handleSubmit } from '../lib/form';
import { request } from '../lib/http';
import { onSearch, renderPager } from '../lib/pager';
import { toast } from '../lib/toast';

const FIBER_COUNT = 6;
const page = find('[data-templates]');
const dialog = find('#template-dialog');
const form = find('[data-template-form]');
const filters = { search: '', page: 1 };
let renamedId = null;

function openEditor(template = null)
{
    renamedId = template?.id ?? null;
    form.reset();
    clearErrors(form);
    form.elements.name.value = template?.name ?? '';
    find('[data-dialog-title]').textContent = template ? 'Ubah nama template' : 'Buat template';
    find('[data-save]').textContent = template ? 'Simpan nama' : 'Buat dan isi soal';
    dialog.showModal();
}

async function archiveTemplate(template)
{
    const isConfirmed = await confirmAction({
        title: 'Arsipkan template ini?',
        text: `"${template.name}" beserta ${template.question_count} soalnya tidak bisa dipakai di room baru. Hasil room lama tetap utuh.`,
        acceptLabel: 'Arsipkan template',
    });

    if (!isConfirmed)
    {
        return;
    }

    try
    {
        toast((await request('DELETE', `${page.dataset.endpoint}/${template.id}`)).message);
        await loadTemplates();
    }
    catch (failure)
    {
        toast(failure.message, true);
    }
}

function createFiberStrip(questionCount)
{
    const segments = Array.from({ length: questionCount }, (_, index) => element('span', { data: { fiber: (index % FIBER_COUNT) + 1 } }));

    return element('div', { className: 'fiber-strip', attributes: { 'aria-hidden': 'true' } }, segments);
}

function createActionButton(iconName, label, onClick, modifier = '')
{
    const button = element('button', { className: `icon-button ${modifier}`.trim(), attributes: { type: 'button', 'aria-label': label } }, [
        icon(iconName),
    ]);
    button.addEventListener('click', onClick);

    return button;
}

function createRow(template)
{
    return element('li', { className: 'template-row' }, [
        element('p', { className: 'template-row__count' }, [
            element('strong', { text: template.question_count }),
            element('span', { text: 'soal' }),
        ]),
        element('div', { className: 'template-row__body' }, [
            element('h2', {}, [element('a', { text: template.name, attributes: { href: template.url } })]),
            element('p', {
                className: 'ledger__meta',
                text: `${template.room_count > 0 ? `Sudah dipakai di ${template.room_count} room` : 'Belum dipakai di room'}. ${template.creator}`,
            }),
            createFiberStrip(template.question_count),
        ]),
        element('div', { className: 'ledger__actions' }, [
            element('a', { className: 'button button--quiet', text: 'Pakai di room', attributes: { href: template.use_url } }),
            createActionButton('pencil', `Ubah nama template ${template.name}`, () => openEditor(template)),
            createActionButton('archive', `Arsipkan template ${template.name}`, () => archiveTemplate(template), 'icon-button--danger'),
        ]),
    ]);
}

async function loadTemplates()
{
    try
    {
        const result = await request('GET', page.dataset.endpoint, { ...filters, length: 10 });
        find('[data-rows]').replaceChildren(...result.rows.map(createRow));
        find('[data-rows]').hidden = result.total === 0;
        find('[data-empty]').hidden = result.total > 0;
        find('[data-total]').textContent = `${result.total} template ${filters.search ? 'cocok dengan pencarian' : 'siap dipakai'}`;
        renderPager(find('[data-pager]'), result, 'template', (pageNumber) =>
        {
            filters.page = pageNumber;
            loadTemplates();
            scrollTo({ top: 0 });
        });
    }
    catch (failure)
    {
        toast(failure.message, true);
    }
}

handleSubmit(form, async (values) =>
{
    if (renamedId === null)
    {
        location.assign((await request('POST', page.dataset.endpoint, values)).redirect);

        return;
    }

    const result = await request('PUT', `${page.dataset.endpoint}/${renamedId}`, values);
    dialog.close();
    toast(result.message);
    await loadTemplates();
});

find('[data-create]').addEventListener('click', () => openEditor());
onSearch(find('[data-search]'), (search) =>
{
    Object.assign(filters, { search, page: 1 });
    loadTemplates();
});

loadTemplates();

import '../lib/start';
import { confirmAction } from '../lib/dialog';
import { element, find, icon } from '../lib/dom';
import { clearErrors, handleSubmit } from '../lib/form';
import { request } from '../lib/http';
import { onSearch, renderPager } from '../lib/pager';
import { toast } from '../lib/toast';

const LETTERS = ['A', 'B', 'C', 'D'];
const page = find('[data-questions]');
const dialog = find('#question-dialog');
const form = find('[data-question-form]');
const filters = { search: '', page: 1 };
let editedId = null;

const optionField = (letter) => `option_${letter.toLowerCase()}`;

function openEditor(question = null)
{
    editedId = question?.id ?? null;
    form.reset();
    clearErrors(form);
    find('[data-dialog-title]').textContent = question ? 'Ubah soal' : 'Tambah soal';

    if (question)
    {
        form.elements.question.value = question.question;
        LETTERS.forEach((letter) =>
        {
            form.elements[optionField(letter)].value = question[optionField(letter)];
        });
        form.elements.correct_option.value = question.correct_option;
        form.elements.explanation.value = question.explanation ?? '';
    }

    dialog.showModal();
}

async function archiveQuestion(question)
{
    const isConfirmed = await confirmAction({
        title: 'Arsipkan soal ini?',
        text: `"${question.question}" tidak akan muncul di room baru. Hasil room lama tetap utuh.`,
        acceptLabel: 'Arsipkan soal',
    });

    if (!isConfirmed)
    {
        return;
    }

    try
    {
        toast((await request('DELETE', `${page.dataset.questionUrl}/${question.id}`)).message);
        await loadQuestions();
    }
    catch (failure)
    {
        toast(failure.message, true);
    }
}

function createOption(question, letter)
{
    const isKey = question.correct_option === letter;

    return element('li', { className: isKey ? 'is-key' : '' }, [
        element('span', { className: 'port', text: letter, data: { core: letter } }),
        element('span', { text: question[optionField(letter)] }),
        ...(isKey ? [icon('check'), element('span', { className: 'visually-hidden', text: 'Kunci jawaban' })] : []),
    ]);
}

function createRow(question)
{
    const editButton = element(
        'button',
        { className: 'icon-button', attributes: { type: 'button', 'aria-label': `Ubah soal: ${question.question}` } },
        [icon('pencil')],
    );
    const archiveButton = element(
        'button',
        {
            className: 'icon-button icon-button--danger',
            attributes: { type: 'button', 'aria-label': `Arsipkan soal: ${question.question}` },
        },
        [icon('archive')],
    );
    editButton.addEventListener('click', () => openEditor(question));
    archiveButton.addEventListener('click', () => archiveQuestion(question));

    return element('li', { className: 'question-row' }, [
        element('div', {}, [
            element('h2', { text: question.question }),
            element(
                'ul',
                { className: 'question-row__options' },
                LETTERS.map((letter) => createOption(question, letter)),
            ),
            ...(question.explanation ? [element('p', { className: 'question-row__note', text: question.explanation })] : []),
            element('p', { className: 'question-row__creator', text: question.creator }),
        ]),
        element('div', { className: 'ledger__actions' }, [editButton, archiveButton]),
    ]);
}

async function loadQuestions()
{
    try
    {
        const result = await request('GET', page.dataset.endpoint, { ...filters, length: 10 });
        find('[data-rows]').replaceChildren(...result.rows.map(createRow));
        find('[data-rows]').hidden = result.total === 0;
        find('[data-empty]').hidden = result.total > 0;
        find('[data-total]').textContent = `${result.total} soal ${filters.search ? 'cocok dengan pencarian' : 'di template ini'}`;
        renderPager(find('[data-pager]'), result, 'soal', (pageNumber) =>
        {
            filters.page = pageNumber;
            loadQuestions();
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
    const result
        = editedId === null
            ? await request('POST', page.dataset.endpoint, values)
            : await request('PUT', `${page.dataset.questionUrl}/${editedId}`, values);

    dialog.close();
    toast(result.message);
    await loadQuestions();
});

find('[data-create]').addEventListener('click', () => openEditor());
onSearch(find('[data-search]'), (search) =>
{
    Object.assign(filters, { search, page: 1 });
    loadQuestions();
});

loadQuestions();

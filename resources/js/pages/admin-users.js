import '../lib/start';
import { confirmAction } from '../lib/dialog';
import { element, find, findAll, icon } from '../lib/dom';
import { clearErrors, handleSubmit } from '../lib/form';
import { request } from '../lib/http';
import { onSearch, renderPager } from '../lib/pager';
import { toast } from '../lib/toast';

const page = find('[data-users]');
const dialog = find('#user-dialog');
const form = find('[data-user-form]');
const passwordField = form.elements.password;
const revealButton = find('[data-reveal-password]');
const filters = { search: '', page: 1 };
let editedUser = null;

function initialsOf(name)
{
    return name.split(/\s+/).filter(Boolean).slice(0, 2).map((word) => word[0].toUpperCase()).join('');
}

function showPassword(isVisible)
{
    passwordField.type = isVisible ? 'text' : 'password';
    revealButton.textContent = isVisible ? 'Sembunyikan' : 'Lihat';
    revealButton.setAttribute('aria-pressed', String(isVisible));
}

function openEditor(user = null)
{
    const isEditing = user !== null;
    editedUser = user;
    form.reset();
    clearErrors(form);
    showPassword(false);

    form.elements.name.value = user?.name ?? '';
    form.elements.username.value = user?.username ?? '';
    form.elements.username.disabled = isEditing;
    form.elements.role.value = user?.role ?? 'editor';
    findAll('[name="role"]', form).forEach((option) =>
    {
        option.disabled = Boolean(user?.is_self);
    });
    passwordField.required = !isEditing;

    find('[data-dialog-title]').textContent = isEditing ? `Ubah ${user.name}` : 'Tambah user';
    find('[data-save]').textContent = isEditing ? 'Simpan perubahan' : 'Buat user';
    find('[data-password-label]').textContent = isEditing ? 'Password baru' : 'Password';
    find('[data-password-hint]').textContent = isEditing
        ? 'Kosongkan bila tidak diganti. Minimal 12 karakter.'
        : 'Minimal 12 karakter.';
    find('[data-username-hint]').hidden = isEditing;
    dialog.showModal();
}

async function deleteUser(user)
{
    const isConfirmed = await confirmAction({
        title: `Hapus akun ${user.username}?`,
        text: `${user.name} tidak bisa masuk lagi. Soal dan room yang pernah dibuatnya tetap ada.`,
        acceptLabel: 'Hapus akun',
    });

    if (!isConfirmed)
    {
        return;
    }

    try
    {
        toast((await request('DELETE', `${page.dataset.endpoint}/${encodeURIComponent(user.username)}`)).message);
        await loadUsers();
    }
    catch (failure)
    {
        toast(failure.message, true);
    }
}

function createActionButton(iconName, label, onClick, modifier = '')
{
    const button = element('button', { className: `icon-button ${modifier}`.trim(), attributes: { type: 'button', 'aria-label': label } }, [
        icon(iconName),
    ]);
    button.addEventListener('click', onClick);

    return button;
}

function createRow(user, index)
{
    const isAdmin = user.role === 'admin';
    const actions = [createActionButton('pencil', `Ubah akun ${user.username}`, () => openEditor(user))];

    if (!user.is_self)
    {
        actions.push(createActionButton('trash', `Hapus akun ${user.username}`, () => deleteUser(user), 'icon-button--danger'));
    }

    const row = element('li', { className: `user-row ${isAdmin ? 'user-row--admin' : ''}`.trim() }, [
        element('span', { className: 'user-row__mark', text: initialsOf(user.name), attributes: { 'aria-hidden': 'true' } }),
        element('div', { className: 'user-row__body' }, [
            element('h2', {}, [
                element('span', { text: user.name }),
                element('span', { className: `role-badge ${isAdmin ? 'role-badge--admin' : ''}`.trim(), text: user.role_label }),
                ...(user.is_self ? [element('span', { className: 'user-row__self', text: 'Akun kamu' })] : []),
            ]),
            element('p', { className: 'ledger__meta' }, [
                element('span', { className: 'user-row__username', text: user.username }),
                element('span', { text: user.joined ? ` · Dibuat ${user.joined}` : '' }),
            ]),
        ]),
        element('div', { className: 'ledger__actions' }, actions),
    ]);
    row.style.setProperty('--row-index', index);

    return row;
}

async function loadUsers()
{
    try
    {
        const result = await request('GET', page.dataset.endpoint, { ...filters, length: 10 });
        find('[data-rows]').replaceChildren(...result.rows.map(createRow));
        find('[data-rows]').hidden = result.total === 0;
        find('[data-empty]').hidden = result.total > 0;
        find('[data-total]').textContent = `${result.total} user ${filters.search ? 'cocok dengan pencarian' : 'terdaftar'}`;
        renderPager(find('[data-pager]'), result, 'user', (pageNumber) =>
        {
            filters.page = pageNumber;
            loadUsers();
            scrollTo({ top: 0 });
        });
    }
    catch (failure)
    {
        toast(failure.message, true);
    }
}

revealButton.addEventListener('click', () => showPassword(passwordField.type === 'password'));

handleSubmit(form, async (values) =>
{
    const result = editedUser
        ? await request('PUT', `${page.dataset.endpoint}/${encodeURIComponent(editedUser.username)}`, { ...values, role: values.role ?? editedUser.role })
        : await request('POST', page.dataset.endpoint, values);

    dialog.close();
    toast(result.message);
    await loadUsers();
});

find('[data-create]').addEventListener('click', () => openEditor());
onSearch(find('[data-search]'), (search) =>
{
    Object.assign(filters, { search, page: 1 });
    loadUsers();
});

loadUsers();

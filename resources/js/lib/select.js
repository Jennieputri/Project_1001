import $ from 'jquery';
import registerSelect2 from 'select2';
import { find, findAll } from './dom';

const LANGUAGE = {
    noResults: () => 'Tidak ditemukan',
    removeAllItems: () => 'Hapus pilihan',
};

registerSelect2(window, $);

function shareAccessibleState(field, selection)
{
    const label = find(`label[for="${field.id}"]`);
    label.id ||= `${field.id}-label`;
    selection.setAttribute('aria-labelledby', `${label.id} ${selection.getAttribute('aria-labelledby')}`);

    new MutationObserver(() =>
    {
        ['aria-invalid', 'aria-describedby'].forEach((name) =>
            field.hasAttribute(name) ? selection.setAttribute(name, field.getAttribute(name)) : selection.removeAttribute(name),
        );
    }).observe(field, { attributeFilter: ['aria-invalid', 'aria-describedby'] });
}

function setUpSelect(field)
{
    const fieldBox = field.closest('.field');
    const select = $(field).select2({
        theme: 'project',
        width: '100%',
        placeholder: field.dataset.placeholder,
        allowClear: true,
        dropdownParent: $(fieldBox),
        language: LANGUAGE,
    });

    const selection = find('.select2-selection', fieldBox);
    shareAccessibleState(field, selection);
    field.addEventListener('focus', () => selection.focus());

    select.on('select2:select select2:clear', () =>
    {
        field.dispatchEvent(new Event('input'));
        field.dispatchEvent(new Event('change'));
    });

    select.on('select2:open', () =>
    {
        const searchField = find('.select2-search__field', fieldBox);
        searchField.placeholder = 'Ketik untuk mencari';
        searchField.focus();
    });
}

export function setUpSelects()
{
    findAll('select').forEach(setUpSelect);
}

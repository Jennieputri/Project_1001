import { element, icon } from './dom';

function pageButton(iconName, label, isDisabled, onClick)
{
    const button = element('button', { className: 'icon-button', attributes: { type: 'button', 'aria-label': label } }, [icon(iconName)]);
    button.disabled = isDisabled;
    button.addEventListener('click', onClick);

    return button;
}

export function renderPager(container, { page, last_page: lastPage, total }, unit, openPage)
{
    container.hidden = total === 0;
    container.replaceChildren(
        element('span', { text: `Halaman ${page} dari ${lastPage}, total ${total} ${unit}` }),
        element('div', {}, [
            pageButton('previous', 'Halaman sebelumnya', page <= 1, () => openPage(page - 1)),
            pageButton('next', 'Halaman berikutnya', page >= lastPage, () => openPage(page + 1)),
        ]),
    );
}

export function onSearch(input, search)
{
    let timer = null;

    input.addEventListener('input', () =>
    {
        clearTimeout(timer);
        timer = setTimeout(() => search(input.value.trim()), 300);
    });
}

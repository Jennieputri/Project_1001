import { find, findAll } from './dom';

function closeOnOutsideClick(dialog)
{
    dialog.addEventListener('click', (event) =>
    {
        if (event.target !== dialog)
        {
            return;
        }

        const box = dialog.getBoundingClientRect();
        const isInside = box.top <= event.clientY && event.clientY <= box.bottom && box.left <= event.clientX && event.clientX <= box.right;

        if (!isInside)
        {
            dialog.close();
        }
    });
}

export function setUpDialogs()
{
    if (!('closedBy' in HTMLDialogElement.prototype))
    {
        findAll('dialog[closedby="any"]').forEach(closeOnOutsideClick);
    }

    findAll('[data-open-dialog]').forEach((button) =>
        button.addEventListener('click', () => document.getElementById(button.dataset.openDialog).showModal()),
    );
    findAll('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => button.closest('dialog').close()));
}

export function confirmAction({ title, text, acceptLabel })
{
    const dialog = find('#confirm-dialog');
    find('#confirm-title', dialog).textContent = title;
    find('[data-confirm-text]', dialog).textContent = text;
    find('[data-confirm-accept]', dialog).textContent = acceptLabel;
    dialog.returnValue = '';
    dialog.showModal();

    return new Promise((resolve) =>
    {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
    });
}

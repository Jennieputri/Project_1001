import { element, find } from './dom';

export function toast(message, isProblem = false)
{
    const node = element('p', { className: isProblem ? 'toast toast--problem' : 'toast', text: message });
    find('[data-toasts]').append(node);
    setTimeout(() => node.remove(), 5000);
}

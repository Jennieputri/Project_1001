import { formatNumber } from './dom';

export const prefersStillness = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

export function countUp(node, target, durationMs = 900)
{
    const start = Number(node.dataset.shownValue ?? 0);
    node.dataset.shownValue = target;

    if (prefersStillness() || start === target)
    {
        node.textContent = formatNumber(target);

        return;
    }

    const startedAt = performance.now();

    function step(now)
    {
        const progress = Math.min(1, (now - startedAt) / durationMs);
        const eased = 1 - (1 - progress) ** 3;
        node.textContent = formatNumber(Math.round(start + (target - start) * eased));

        if (progress < 1 && Number(node.dataset.shownValue) === target)
        {
            requestAnimationFrame(step);
        }
    }

    requestAnimationFrame(step);
}

export function animateReorder(container, updateOrder)
{
    const previousTops = new Map([...container.children].map((child) => [child, child.getBoundingClientRect().top]));
    updateOrder();

    if (prefersStillness())
    {
        return;
    }

    [...container.children].forEach((child) =>
    {
        const previousTop = previousTops.get(child);
        const distance = previousTop === undefined ? 0 : previousTop - child.getBoundingClientRect().top;

        if (distance !== 0)
        {
            child.animate([{ translate: `0 ${distance}px` }, { translate: '0 0' }], {
                duration: 520,
                easing: 'cubic-bezier(0.2, 0.8, 0.2, 1)',
            });
        }
    });
}

import { element } from './dom';

const CORES = ['A', 'B', 'C', 'D'];

export function createRoster(list, countNode, selfName = null)
{
    let shownNames = [];

    function createPlate(name, position, arrivalIndex)
    {
        const className = name === selfName ? 'plate plate--self' : 'plate';
        const plate = element('li', { className }, [
            element('span', {
                className: 'port',
                text: name.charAt(0).toUpperCase(),
                data: { core: CORES[position % CORES.length] },
                attributes: { 'aria-hidden': 'true' },
            }),
            element('span', { text: name }),
        ]);
        plate.style.setProperty('--arrival-delay', `${Math.min(arrivalIndex, 20) * 45}ms`);

        return plate;
    }

    return function update(names)
    {
        const isContinuation = shownNames.every((name, index) => name === names[index]);

        if (!isContinuation)
        {
            list.replaceChildren();
            shownNames = [];
        }

        const arrivals = names.slice(shownNames.length);
        list.append(...arrivals.map((name, index) => createPlate(name, shownNames.length + index, index)));
        shownNames = names;

        const countText = names.length === 0 ? 'Belum ada peserta' : `${names.length} peserta tersambung`;

        if (countNode.textContent !== countText)
        {
            countNode.textContent = countText;
        }
    };
}

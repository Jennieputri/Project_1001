import { element, formatNumber } from './dom';

const SVG_NAMESPACE = 'http://www.w3.org/2000/svg';
const HEIGHT = 264;
const MARGIN = { top: 30, right: 20, bottom: 32, left: 40 };
const COLUMN_WIDTH = 24;
const COLUMN_CORNER = 4;
const LABEL_WIDTH = 64;

function shape(tagName, attributes, text)
{
    const node = document.createElementNS(SVG_NAMESPACE, tagName);
    Object.entries(attributes).forEach(([name, value]) => node.setAttribute(name, value));

    if (text !== undefined)
    {
        node.textContent = text;
    }

    return node;
}

function chooseScale(largestValue)
{
    const roughStep = Math.max(1, largestValue / 4);
    const magnitude = 10 ** Math.floor(Math.log10(roughStep));
    const step = [1, 2, 5, 10].map((factor) => factor * magnitude).find((candidate) => candidate >= roughStep);
    const stepCount = Math.max(1, Math.ceil(largestValue / step));

    return { scaleTop: step * stepCount, stepCount };
}

function drawGrid(svg, { scaleTop, stepCount, yOf, width })
{
    for (let index = 0; index <= stepCount; index += 1)
    {
        const value = (scaleTop / stepCount) * index;
        svg.append(
            shape('line', {
                class: index === 0 ? 'chart__base' : 'chart__grid',
                x1: MARGIN.left,
                x2: width - MARGIN.right,
                y1: yOf(value),
                y2: yOf(value),
            }),
            shape(
                'text',
                { class: 'chart__tick', x: MARGIN.left - 10, y: yOf(value), dy: '0.35em', 'text-anchor': 'end' },
                formatNumber(value),
            ),
        );
    }
}

function drawPeriodLabels(svg, items, centerOf, bandWidth)
{
    const interval = Math.ceil(LABEL_WIDTH / bandWidth);
    const lastIndex = items.length - 1;

    items.forEach((item, index) =>
    {
        if ((lastIndex - index) % interval === 0)
        {
            svg.append(shape('text', { class: 'chart__tick', x: centerOf(index), y: HEIGHT - 10, 'text-anchor': 'middle' }, item.label));
        }
    });
}

function drawColumns(svg, { items, centerOf, yOf, bandWidth, labelsEveryColumn })
{
    const columnWidth = Math.min(COLUMN_WIDTH * (labelsEveryColumn ? 2 : 1), Math.max(2, bandWidth - 2));
    const largest = Math.max(...items.map(({ value }) => value));
    const largestIndex = items.findIndex(({ value }) => value === largest);

    return items.map(({ value }, index) =>
    {
        const left = centerOf(index) - columnWidth / 2;
        const top = yOf(value);
        const corner = Math.min(COLUMN_CORNER, columnWidth / 2, yOf(0) - top);
        const column = shape('path', {
            class: 'chart__column',
            d: `M${left} ${yOf(0)}V${top + corner}q0 ${-corner} ${corner} ${-corner}h${columnWidth - corner * 2}q${corner} 0 ${corner} ${corner}V${yOf(0)}z`,
        });
        column.style.setProperty('--order', index / items.length);
        svg.append(column);

        if (labelsEveryColumn || index === largestIndex)
        {
            svg.append(
                shape('text', { class: 'chart__value', x: centerOf(index), y: top - 9, 'text-anchor': 'middle' }, formatNumber(value)),
            );
        }

        return column;
    });
}

function drawLine(svg, { items, centerOf, yOf })
{
    const points = items.map(({ value }, index) => ({ value, x: centerOf(index), y: value === null ? null : yOf(value) }));
    const measured = points.filter(({ value }) => value !== null);

    if (measured.length === 0)
    {
        return points.map(() => null);
    }

    const route = measured.map(({ x, y }) => `${x} ${y}`).join('L');
    const last = measured.at(-1);
    svg.append(
        shape('path', { class: 'chart__area', d: `M${measured[0].x} ${yOf(0)}L${route}L${last.x} ${yOf(0)}z` }),
        shape('path', { class: 'chart__line', d: `M${route}`, pathLength: 1 }),
    );

    const dots = points.map(({ value, x, y }) =>
    {
        const dot = value === null ? null : shape('circle', { class: 'chart__dot', cx: x, cy: y, r: 5 });

        if (dot)
        {
            svg.append(dot);
        }

        return dot;
    });
    svg.append(shape('text', { class: 'chart__value', x: last.x, y: last.y - 13, 'text-anchor': 'middle' }, formatNumber(last.value)));

    return dots;
}

function attachReadout({ container, svg, items, marks, centerOf, yOf, bandWidth, crosshair })
{
    const readout = element('div', { className: 'chart__readout', attributes: { role: 'status' } });
    let activeIndex = -1;
    readout.hidden = true;
    container.append(readout);

    function show(index)
    {
        if (index === activeIndex)
        {
            return;
        }

        marks[activeIndex]?.classList.remove('is-active');
        activeIndex = index;
        marks[index]?.classList.add('is-active');
        crosshair.setAttribute('x1', centerOf(index));
        crosshair.setAttribute('x2', centerOf(index));
        crosshair.classList.add('is-visible');

        const { title, headline, detail, value } = items[index];
        readout.replaceChildren(element('span', { text: title }), element('strong', { text: headline }), element('span', { text: detail }));
        readout.hidden = false;
        const halfWidth = readout.offsetWidth / 2;
        readout.style.left = `${Math.min(svg.clientWidth - halfWidth, Math.max(halfWidth, centerOf(index)))}px`;
        readout.style.top = `${yOf(value ?? 0) - 12}px`;
        readout.classList.toggle('is-below', yOf(value ?? 0) - 12 < readout.offsetHeight);
    }

    function hide()
    {
        marks[activeIndex]?.classList.remove('is-active');
        crosshair.classList.remove('is-visible');
        readout.hidden = true;
        activeIndex = -1;
    }

    svg.addEventListener('pointermove', (event) =>
    {
        const position = event.clientX - svg.getBoundingClientRect().left - MARGIN.left;
        show(Math.min(items.length - 1, Math.max(0, Math.floor(position / bandWidth))));
    });
    svg.addEventListener('pointerleave', hide);
    svg.addEventListener('blur', hide);
    svg.addEventListener('keydown', (event) =>
    {
        const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];

        if (step)
        {
            event.preventDefault();
            const start = activeIndex === -1 && step === -1 ? items.length : activeIndex;
            show(Math.min(items.length - 1, Math.max(0, start + step)));
        }
        else if (event.key === 'Escape')
        {
            hide();
        }
    });
}

export function createChart(container, { kind, description, scale, labelsEveryColumn = false })
{
    let items = [];
    let drawnWidth = 0;

    function draw(isNewData)
    {
        const width = container.clientWidth;

        if (width === 0 || items.length === 0)
        {
            return;
        }

        drawnWidth = width;
        const { scaleTop, stepCount } = scale ?? chooseScale(Math.max(...items.map(({ value }) => value)));
        const bandWidth = (width - MARGIN.left - MARGIN.right) / items.length;
        const centerOf = (index) => MARGIN.left + bandWidth * (index + 0.5);
        const yOf = (value) => HEIGHT - MARGIN.bottom - (value / scaleTop) * (HEIGHT - MARGIN.top - MARGIN.bottom);
        const svg = shape('svg', {
            class: `chart__plot${isNewData ? ' is-arriving' : ''}`,
            width,
            height: HEIGHT,
            viewBox: `0 0 ${width} ${HEIGHT}`,
            role: 'img',
            tabindex: 0,
            'aria-label': description,
        });
        const crosshair = shape('line', { class: 'chart__crosshair', y1: MARGIN.top, y2: HEIGHT - MARGIN.bottom });

        drawGrid(svg, { scaleTop, stepCount, yOf, width });
        drawPeriodLabels(svg, items, centerOf, bandWidth);
        svg.append(crosshair);
        const marks = (kind === 'line' ? drawLine : drawColumns)(svg, { items, centerOf, yOf, bandWidth, labelsEveryColumn });
        container.replaceChildren(svg);
        attachReadout({ container, svg, items, marks, centerOf, yOf, bandWidth, crosshair });
    }

    new ResizeObserver(() =>
    {
        if (container.clientWidth !== drawnWidth)
        {
            draw(false);
        }
    }).observe(container);

    return {
        show(newItems)
        {
            items = newItems;
            draw(true);
        },
    };
}

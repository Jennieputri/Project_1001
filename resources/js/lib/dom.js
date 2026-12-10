const SVG_NAMESPACE = 'http://www.w3.org/2000/svg';

export const find = (selector, scope = document) => scope.querySelector(selector);
export const findAll = (selector, scope = document) => [...scope.querySelectorAll(selector)];

export function element(tagName, { className, text, data = {}, attributes = {} } = {}, children = [])
{
    const node = document.createElement(tagName);

    if (className)
    {
        node.className = className;
    }

    if (text !== undefined)
    {
        node.textContent = text;
    }

    Object.assign(node.dataset, data);
    Object.entries(attributes).forEach(([name, value]) => node.setAttribute(name, value));
    node.append(...children);

    return node;
}

export function icon(name)
{
    const svg = document.createElementNS(SVG_NAMESPACE, 'svg');
    const use = document.createElementNS(SVG_NAMESPACE, 'use');
    svg.setAttribute('class', 'icon');
    svg.setAttribute('aria-hidden', 'true');
    use.setAttribute('href', `#icon-${name}`);
    svg.append(use);

    return svg;
}

export function changeIcon(container, name)
{
    find('use', container).setAttribute('href', `#icon-${name}`);
}

export const formatNumber = (value) => value.toLocaleString('id-ID');
export const formatPercent = (part, whole) => `${whole > 0 ? Math.round((part / whole) * 100) : 0}%`;

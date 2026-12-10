import { element, formatPercent, icon } from './dom';

const LETTERS = ['A', 'B', 'C', 'D'];

export function hardestFirst(questions)
{
    return questions
        .filter((question) => question.answered > 0)
        .sort((first, second) => first.correct / first.answered - second.correct / second.answered);
}

function createChoiceBar(question, letter)
{
    const isKey = question.correct_option === letter;
    const chosen = question.choices[letter];
    const fill = element('div', { className: 'choice-bars__fill' });
    fill.style.setProperty('--share', chosen / question.answered);

    return element('li', { className: isKey ? 'is-key' : '', data: { core: letter } }, [
        element('span', { className: 'port', text: letter }),
        element('div', { className: 'choice-bars__track', attributes: { 'aria-hidden': 'true' } }, [fill]),
        element('span', { className: 'choice-bars__label' }, [
            ...(isKey ? [icon('check')] : []),
            element('span', { text: isKey ? `${chosen} (kunci)` : String(chosen) }),
        ]),
    ]);
}

export function createAnalysisItem(question, showsChoices)
{
    const timedOut = question.answered - LETTERS.reduce((total, letter) => total + question.choices[letter], 0);
    const timeoutText = timedOut > 0 ? `, ${timedOut} kehabisan waktu` : '';

    return element('li', { className: 'analysis__item' }, [
        element('div', { className: 'analysis__head' }, [
            element('h3', { text: question.question }),
            element('span', { className: 'analysis__rate', text: formatPercent(question.correct, question.answered) }),
        ]),
        element('p', {
            className: 'ledger__meta',
            text: `${question.correct} dari ${question.answered} benar, rata-rata ${(question.average_ms / 1000).toFixed(1).replace('.', ',')} detik${timeoutText}`,
        }),
        ...(showsChoices
            ? [
                element(
                    'ul',
                    { className: 'choice-bars' },
                    LETTERS.map((letter) => createChoiceBar(question, letter)),
                ),
            ]
            : []),
    ]);
}

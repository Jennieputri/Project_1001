import '../lib/start';
import { createChart } from '../lib/chart';
import { createDateRange, daysUntilToday, toIsoDate } from '../lib/date-range';
import { element, find, findAll, formatNumber } from '../lib/dom';
import { request } from '../lib/http';
import { countUp } from '../lib/motion';
import { setUpSelects } from '../lib/select';
import { toast } from '../lib/toast';

const UNIT_LABELS = { day: 'per hari', week: 'per minggu', month: 'per bulan' };
const DEFAULT_DAYS = 90;

const report = find('[data-report]');
const charts = find('[data-charts]');
const presets = findAll('[data-days]');
const templateSelect = find('[data-template]');
const initialPeriod = daysUntilToday(DEFAULT_DAYS);
const filters = { from: toIsoDate(initialPeriod[0]), until: toIsoDate(initialPeriod[1]), template_id: '' };
let latestRequest = 0;

const usageChart = createChart(find('[data-chart="usage"]'), {
    kind: 'columns',
    description: 'Grafik kolom jumlah peserta. Pakai panah kiri dan kanan untuk membaca tiap periode.',
});
const scoreChart = createChart(find('[data-chart="score"]'), {
    kind: 'line',
    description: 'Grafik garis nilai rata-rata. Pakai panah kiri dan kanan untuk membaca tiap periode.',
    scale: { scaleTop: 100, stepCount: 4 },
});
const rangeChart = createChart(find('[data-chart="ranges"]'), {
    kind: 'columns',
    description: 'Grafik kolom sebaran nilai. Pakai panah kiri dan kanan untuk membaca tiap rentang.',
    labelsEveryColumn: true,
});

function showSummary(summary)
{
    findAll('[data-total]').forEach((node) =>
    {
        const total = summary[node.dataset.total];

        if (total === null)
        {
            node.dataset.shownValue = 0;
            node.textContent = '–';
        }
        else
        {
            countUp(node, total);
        }
    });
}

function describeScoreChange(periods)
{
    const measured = periods.filter(({ average_score }) => average_score !== null);
    const [first, last] = [measured[0], measured.at(-1)];

    return measured.length < 2
        ? 'Skala 0 sampai 100. Perubahan terlihat setelah ada sesi di periode lain.'
        : `Skala 0 sampai 100. Nilai awal ${first.average_score} (${first.label}), nilai terakhir ${last.average_score} (${last.label}).`;
}

function showTrend({ unit, periods })
{
    findAll('[data-unit]').forEach((node) =>
    {
        node.textContent = UNIT_LABELS[unit];
    });
    find('[data-score-change]').textContent = describeScoreChange(periods);

    usageChart.show(
        periods.map((period) => ({
            label: period.label,
            value: period.participants,
            title: period.full_label,
            headline: `${formatNumber(period.participants)} peserta`,
            detail: `${formatNumber(period.sessions)} sesi selesai`,
        })),
    );
    scoreChart.show(
        periods.map((period) => ({
            label: period.label,
            value: period.average_score,
            title: period.full_label,
            headline: period.average_score === null ? 'Tidak ada sesi' : `Nilai ${period.average_score}`,
            detail: `${formatNumber(period.participants)} peserta`,
        })),
    );
    find('[data-trend-rows]').replaceChildren(
        ...periods.map((period) =>
            element('tr', {}, [
                element('th', { text: period.full_label, attributes: { scope: 'row' } }),
                element('td', { text: formatNumber(period.sessions) }),
                element('td', { text: formatNumber(period.participants) }),
                element('td', { text: period.average_score ?? '–' }),
            ]),
        ),
    );
}

function showScoreRanges(ranges, participantTotal)
{
    rangeChart.show(
        ranges.map(({ label, participants }) => ({
            label,
            value: participants,
            title: `Nilai ${label.replace('-', ' sampai ')}`,
            headline: `${formatNumber(participants)} peserta`,
            detail: `${Math.round((participants / participantTotal) * 100)}% dari semua peserta`,
        })),
    );
}

function createMeter({ question, answered, correct, correct_percent: percent })
{
    const fill = element('span', { className: 'meters__fill' });
    fill.style.setProperty('--share', percent / 100);

    return element('li', {}, [
        element('p', { className: 'meters__name', text: question }),
        element('span', { className: 'meters__track', attributes: { 'aria-hidden': 'true' } }, [fill]),
        element('strong', { text: `${percent}%` }),
        element('span', { className: 'meters__detail', text: `${formatNumber(correct)} dari ${formatNumber(answered)} jawaban benar` }),
    ]);
}

async function loadReport()
{
    latestRequest += 1;
    const thisRequest = latestRequest;
    report.setAttribute('aria-busy', 'true');

    try
    {
        const result = await request('GET', report.dataset.endpoint, filters);

        if (thisRequest !== latestRequest)
        {
            return;
        }

        const hasResults = result.summary.participants > 0;
        charts.hidden = !hasResults;
        find('[data-empty]').hidden = hasResults;
        showSummary(result.summary);

        if (hasResults)
        {
            showTrend(result.trend);
            showScoreRanges(result.score_ranges, result.summary.participants);
            find('[data-hardest]').replaceChildren(...result.hardest_questions.map(createMeter));
        }
    }
    catch (failure)
    {
        toast(Object.values(failure.errors ?? {})[0]?.[0] ?? failure.message, true);
    }
    finally
    {
        if (thisRequest === latestRequest)
        {
            report.removeAttribute('aria-busy');
        }
    }
}

function usePeriod([from, until], activePreset)
{
    Object.assign(filters, { from: toIsoDate(from), until: toIsoDate(until) });
    presets.forEach((button) => button.setAttribute('aria-pressed', String(button === activePreset)));
    loadReport();
}

const dateRange = createDateRange(find('[data-period]'), {
    initial: initialPeriod,
    onChange(from, until)
    {
        if (toIsoDate(from) !== filters.from || toIsoDate(until) !== filters.until)
        {
            usePeriod([from, until]);
        }
    },
});

presets.forEach((button) =>
    button.addEventListener('click', () =>
    {
        const period = daysUntilToday(Number(button.dataset.days));
        dateRange.select(period);
        usePeriod(period, button);
    }),
);

setUpSelects();
templateSelect.addEventListener('change', () =>
{
    filters.template_id = templateSelect.value;
    loadReport();
});

loadReport();

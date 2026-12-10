import { prefersStillness } from './motion';
import { createCodeScene, storyScenes } from './quiz-scenes';

const CELL = 100;
const WIPE_SECONDS = 1;
const CODE_LENGTH = 6;

function readTheme()
{
    const theme = getComputedStyle(document.documentElement);
    const token = (name) => theme.getPropertyValue(`--${name}`).trim();

    return {
        font: token('font-display'),
        colors: {
            brand: token('brand'),
            brandDeep: token('brand-deep'),
            ink: token('ink'),
            graphite: token('graphite'),
            paper: token('paper'),
            blue: token('fiber-1'),
            orange: token('fiber-2'),
            green: token('fiber-3'),
            yellow: token('fiber-4'),
            violet: token('fiber-5'),
            aqua: token('fiber-6'),
        },
    };
}

export function createQuizReel(canvas)
{
    const pen = canvas.getContext('2d');
    const theme = readTheme();
    const digits = Array.from({ length: CODE_LENGTH }, () => ({ value: '', since: 0 }));
    const codeScene = createCodeScene(() => digits);
    let board = {};
    let storyIndex = 0;
    let current = { scene: storyScenes[0], startedAt: performance.now() };
    let previous = null;
    let pendingFrame = 0;
    let isVisible = false;

    function drawScene({ scene, startedAt }, now)
    {
        const seconds = prefersStillness() ? scene.restAt : (now - startedAt) / 1000;
        pen.save();
        scene.draw(pen, board, seconds, { ...theme, now: prefersStillness() ? now + 60000 : now });
        pen.restore();
    }

    function clipToGrowingDots(seconds)
    {
        const columns = (board.right - board.left) / CELL;
        const rows = (board.bottom - board.top) / CELL;
        pen.beginPath();

        for (let column = 0; column < columns; column += 1)
        {
            for (let row = 0; row < rows; row += 1)
            {
                const delay = ((column + row) / (columns + rows)) * 0.55;
                const growth = Math.min(1, Math.max(0, (seconds / WIPE_SECONDS - delay) / 0.45));
                const x = board.left + (column + 0.5) * CELL;
                const y = board.top + (row + 0.5) * CELL;
                pen.moveTo(x, y);
                pen.arc(x, y, growth ** 2 * CELL * 0.75, 0, Math.PI * 2);
            }
        }

        pen.clip();
    }

    function drawFrame(now)
    {
        const wipeSeconds = (now - current.startedAt) / 1000;

        if (previous && wipeSeconds < WIPE_SECONDS && !prefersStillness())
        {
            drawScene(previous, now);
            pen.save();
            clipToGrowingDots(wipeSeconds);
            drawScene(current, now);
            pen.restore();

            return;
        }

        drawScene(current, now);
    }

    function show(scene)
    {
        previous = current;
        current = { scene, startedAt: performance.now() };
    }

    function play(now)
    {
        if (current.scene !== codeScene && (now - current.startedAt) / 1000 > current.scene.duration)
        {
            storyIndex = (storyIndex + 1) % storyScenes.length;
            show(storyScenes[storyIndex]);
        }

        drawFrame(now);
        pendingFrame = isVisible && !prefersStillness() ? requestAnimationFrame(play) : 0;
    }

    function refresh()
    {
        cancelAnimationFrame(pendingFrame);
        pendingFrame = requestAnimationFrame(play);
    }

    function fitCanvas()
    {
        const { clientWidth, clientHeight } = canvas;
        const density = Math.min(devicePixelRatio, 2);
        const scale = Math.min(clientWidth / 600, clientHeight / 400);
        const spareColumns = Math.ceil((clientWidth / scale - 600) / 2 / CELL);
        const spareRows = Math.ceil((clientHeight / scale - 400) / 2 / CELL);

        canvas.width = clientWidth * density;
        canvas.height = clientHeight * density;
        pen.setTransform(
            scale * density,
            0,
            0,
            scale * density,
            canvas.width / 2 - 300 * scale * density,
            canvas.height / 2 - 200 * scale * density,
        );
        board = {
            left: -spareColumns * CELL,
            right: 600 + spareColumns * CELL,
            top: -spareRows * CELL,
            bottom: 400 + spareRows * CELL,
            view: {
                left: 300 - clientWidth / scale / 2,
                right: 300 + clientWidth / scale / 2,
                top: 200 - clientHeight / scale / 2,
                bottom: 200 + clientHeight / scale / 2,
            },
        };
        refresh();
    }

    new ResizeObserver(fitCanvas).observe(canvas);
    new IntersectionObserver(([entry]) =>
    {
        isVisible = entry.isIntersecting;
        refresh();
    }).observe(canvas);
    matchMedia('(prefers-reduced-motion: reduce)').addEventListener('change', refresh);
    document.fonts.load(`900 100px ${theme.font}`).then(refresh);

    return {
        showCode(code)
        {
            const now = performance.now();

            digits.forEach((digit, index) =>
            {
                const value = code[index] ?? '';

                if (digit.value !== value)
                {
                    Object.assign(digit, { value, since: now });
                }
            });

            if (code && current.scene !== codeScene)
            {
                show(codeScene);
            }
            else if (!code && current.scene === codeScene)
            {
                show(storyScenes[storyIndex]);
            }

            refresh();
        },
    };
}

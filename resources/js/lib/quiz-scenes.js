const CELL = 100;
const STAGE = { width: 6 * CELL, height: 4 * CELL };
const FULL_TURN = Math.PI * 2;
const CABLE_CORNER = 100;

const clamp = (value) => Math.min(1, Math.max(0, value));
const progress = (seconds, start, length) => clamp((seconds - start) / length);
const easeOut = (amount) => 1 - (1 - amount) ** 3;
const easeInOut = (amount) => (amount < 0.5 ? 4 * amount ** 3 : 1 - (2 - 2 * amount) ** 3 / 2);
const spring = (amount) => 1 + 2.7 * (amount - 1) ** 3 + 1.7 * (amount - 1) ** 2;
const mix = (from, to, amount) => from + (to - from) * amount;

function fillBoard(pen, board, color)
{
    pen.fillStyle = color;
    pen.fillRect(board.left, board.top, board.right - board.left, board.bottom - board.top);
}

function fillBlock(pen, block, color)
{
    pen.fillStyle = color;
    pen.fillRect(block.left, block.top, block.right - block.left, block.bottom - block.top);
}

function fillCircle(pen, x, y, radius, color)
{
    pen.fillStyle = color;
    pen.beginPath();
    pen.arc(x, y, Math.max(0, radius), 0, FULL_TURN);
    pen.fill();
}

function drawFiberCore(pen, x, y, radius, jacket, center)
{
    fillCircle(pen, x, y, radius, jacket);
    fillCircle(pen, x, y, radius * 0.66, '#ffffff');
    fillCircle(pen, x, y, radius * 0.3, center);
}

function drawGlyph(pen, text, x, y, size, color, font)
{
    if (size <= 0)
    {
        return;
    }

    pen.font = `900 ${size}px ${font}`;
    pen.textAlign = 'center';
    pen.fillStyle = color;
    const { actualBoundingBoxAscent, actualBoundingBoxDescent } = pen.measureText(text);
    pen.fillText(text, x, y + (actualBoundingBoxAscent - actualBoundingBoxDescent) / 2);
}

function traceCable(pen, route)
{
    pen.beginPath();
    pen.moveTo(...route[0]);
    route.slice(1, -1).forEach((corner, index) => pen.arcTo(...corner, ...route[index + 2], CABLE_CORNER));
    pen.lineTo(...route.at(-1));
}

function measureCable(route)
{
    const straight = route
        .slice(1)
        .reduce((total, [x, y], index) => total + Math.abs(x - route[index][0]) + Math.abs(y - route[index][1]), 0);

    return straight - (route.length - 2) * CABLE_CORNER * (2 - Math.PI / 2);
}

function drawTurningTiles(pen, board, seconds, color)
{
    pen.fillStyle = color;

    for (let left = board.left; left < board.right; left += CELL)
    {
        for (let top = board.top; top < board.bottom; top += CELL)
        {
            const column = Math.round((left - board.left) / CELL);
            const row = Math.round((top - board.top) / CELL);
            const beat = Math.max(0, seconds - (column + row) * 0.07) / 1.5;
            const quarterTurns = column * 3 + row + Math.floor(beat) + easeInOut(clamp((beat % 1) * 2.2));

            pen.save();
            pen.translate(left + CELL / 2, top + CELL / 2);
            pen.rotate((quarterTurns * Math.PI) / 2);
            pen.beginPath();
            pen.moveTo(-CELL / 2, -CELL / 2);
            pen.arc(-CELL / 2, -CELL / 2, CELL, 0, Math.PI / 2);
            pen.fill();
            pen.restore();
        }
    }
}

const connectScene = {
    duration: 5.4,
    restAt: 3,
    draw(pen, board, seconds, { colors })
    {
        const route = [
            [board.left - 50, 350],
            [150, 350],
            [150, 50],
            [350, 50],
            [350, 350],
            [550, 350],
            [550, 150],
            [board.right + 250, 150],
        ];
        const length = measureCable(route);
        const laid = easeInOut(progress(seconds, 0.3, 2)) * length;

        fillBoard(pen, board, colors.brand);
        drawTurningTiles(pen, board, seconds, colors.brandDeep);

        drawFiberCore(pen, 250, 250, 62 * spring(progress(seconds, 1.1, 0.6)), colors.blue, colors.blue);
        drawFiberCore(pen, 450, 150, 62 * spring(progress(seconds, 1.6, 0.6)), colors.yellow, colors.ink);
        drawFiberCore(pen, 50, 150, 44 * spring(progress(seconds, 0.8, 0.6)), colors.aqua, colors.ink);

        pen.lineCap = 'butt';
        traceCable(pen, route);
        pen.setLineDash([laid, length]);
        [
            [78, colors.paper],
            [10, colors.ink],
        ].forEach(([width, color]) =>
        {
            pen.lineWidth = width;
            pen.strokeStyle = color;
            pen.stroke();
        });

        pen.lineCap = 'round';
        pen.lineWidth = 34;
        [colors.blue, colors.orange, colors.green, colors.violet, colors.blue, colors.orange, colors.green, colors.violet].forEach(
            (color, index) =>
            {
                const head = (seconds - 1) * 560 - index * 270;

                if (head > 0 && head < laid - 20)
                {
                    pen.strokeStyle = color;
                    pen.setLineDash([0, Math.max(0, head - 130), Math.min(head, 130), length]);
                    pen.stroke();
                }
            },
        );
        pen.setLineDash([]);
    },
};

const countdownScene = {
    duration: 3.7,
    restAt: 1.5,
    draw(pen, board, seconds, { colors, font })
    {
        const grounds = [colors.blue, colors.yellow, colors.green, colors.brand];
        const inks = [colors.paper, colors.ink, colors.ink];
        const elapsed = Math.max(0, seconds - 0.7);
        const step = Math.min(2, Math.floor(elapsed));
        const sweep = clamp(elapsed - step);
        const pop = spring(progress(seconds - 0.7 - step, step === 0 ? -0.5 : 0, 0.4));
        const centerX = STAGE.width / 2;
        const centerY = STAGE.height / 2;

        fillBoard(pen, board, grounds[step]);
        pen.fillStyle = grounds[step + 1];
        pen.beginPath();
        pen.moveTo(centerX, centerY);
        pen.arc(centerX, centerY, board.right - board.left + board.bottom - board.top, -Math.PI / 2, -Math.PI / 2 + sweep * FULL_TURN);
        pen.fill();

        fillCircle(pen, centerX, centerY, 188, inks[step]);
        fillCircle(pen, centerX, centerY, 172, grounds[step]);
        drawGlyph(pen, String(3 - step), centerX, centerY, 300 * pop, inks[step], font);
    },
};

const answerScene = {
    duration: 4.4,
    restAt: 1.5,
    draw(pen, board, seconds, { colors, font })
    {
        const middleX = STAGE.width / 2;
        const middleY = STAGE.height / 2;
        const { view } = board;
        const leftX = (view.left + middleX) / 2;
        const rightX = (view.right + middleX) / 2;
        const upperY = (view.top + middleY) / 2;
        const lowerY = (view.bottom + middleY) / 2;
        const options = [
            {
                letter: 'A',
                color: colors.blue,
                ink: colors.paper,
                left: board.left,
                right: middleX,
                top: board.top,
                bottom: middleY,
                x: leftX,
                y: upperY,
            },
            {
                letter: 'C',
                color: colors.green,
                ink: colors.ink,
                left: board.left,
                right: middleX,
                top: middleY,
                bottom: board.bottom,
                x: leftX,
                y: lowerY,
            },
            {
                letter: 'D',
                color: colors.yellow,
                ink: colors.ink,
                left: middleX,
                right: board.right,
                top: middleY,
                bottom: board.bottom,
                x: rightX,
                y: lowerY,
            },
            {
                letter: 'B',
                color: colors.orange,
                ink: colors.ink,
                left: middleX,
                right: board.right,
                top: board.top,
                bottom: middleY,
                x: rightX,
                y: upperY,
            },
        ];
        const reveal = easeInOut(progress(seconds, 2.3, 0.7));
        const press = Math.sin(progress(seconds, 1.95, 0.35) * Math.PI) * 0.16;

        fillBoard(pen, board, colors.ink);
        options.forEach((option, index) =>
        {
            const isCorrect = option.letter === 'B';
            const arrival = easeOut(progress(seconds, 0.35 + index * 0.14, 0.6));
            const growth = isCorrect ? reveal : 0;
            const slide = (1 - arrival) * (option.left === board.left ? board.left - middleX : board.right - middleX);
            const ringSize = spring(progress(seconds, 0.65 + index * 0.14, 0.5)) * (isCorrect ? (1 - press) * (1 - reveal) : 1);

            fillBlock(
                pen,
                {
                    left: mix(option.left, board.left, growth) + slide,
                    right: mix(option.right, board.right, growth) + slide,
                    top: mix(option.top, board.top, growth),
                    bottom: mix(option.bottom, board.bottom, growth),
                },
                option.color,
            );
            fillCircle(pen, option.x + slide, option.y, 78 * ringSize, option.ink);
            fillCircle(pen, option.x + slide, option.y, 69 * ringSize, option.color);
            drawGlyph(pen, option.letter, option.x + slide, option.y, 104 * ringSize, option.ink, font);
        });

        const checked = easeOut(progress(seconds, 2.8, 0.55));

        if (checked > 0)
        {
            fillCircle(pen, middleX, middleY, 178 * spring(progress(seconds, 2.6, 0.5)), colors.ink);
            pen.beginPath();
            pen.moveTo(215, 205);
            pen.lineTo(278, 268);
            pen.lineTo(392, 142);
            pen.lineCap = 'butt';
            pen.lineJoin = 'miter';
            pen.lineWidth = 42;
            pen.strokeStyle = colors.paper;
            pen.setLineDash([checked * 262, 300]);
            pen.stroke();
            pen.setLineDash([]);
        }
    },
};

const podiumScene = {
    duration: 4.6,
    restAt: 3,
    draw(pen, board, seconds, { colors, font })
    {
        const steps = [
            { place: '3', left: 400, height: 110, color: colors.aqua, ink: colors.ink, player: colors.violet, start: 0.4 },
            { place: '2', left: 0, height: 170, color: colors.blue, ink: colors.paper, player: colors.orange, start: 0.75 },
            { place: '1', left: 200, height: 250, color: colors.yellow, ink: colors.ink, player: colors.green, start: 1.1 },
        ];

        fillBoard(pen, board, colors.brand);
        drawTurningTiles(pen, board, seconds, colors.brandDeep);

        steps.forEach(({ place, left, height, color, ink, player, start }) =>
        {
            const top = mix(board.bottom, STAGE.height - height, spring(progress(seconds, start, 0.7)));
            const landing = progress(seconds, start + 0.55, 0.5);
            const hop = Math.abs(Math.sin(progress(seconds, start + 1.05, 0.5) * Math.PI)) * 26;

            fillBlock(pen, { left, right: left + 200, top, bottom: board.bottom }, color);
            drawGlyph(pen, place, left + 100, top + 62, 84, ink, font);

            if (landing > 0)
            {
                drawFiberCore(pen, left + 100, mix(board.top - 60, top - 46, landing ** 2) - hop, 46, player, player);
            }
        });

        const confetti = [colors.yellow, colors.paper, colors.aqua, colors.orange, colors.blue];
        const fall = Math.max(0, seconds - 2);

        for (let piece = 0; fall > 0 && piece < 34; piece += 1)
        {
            const x = mix(board.left, board.right, (piece * 0.618) % 1) + Math.sin(fall * 3 + piece) * 14;
            const y = board.top - 30 - (piece % 7) * 46 + fall * (190 + (piece % 5) * 46);

            pen.save();
            pen.translate(x, y);
            pen.rotate(fall * (2 + (piece % 3)) + piece);
            pen.fillStyle = confetti[piece % confetti.length];
            pen.fillRect(-11, -6, 22, 12);
            pen.restore();
        }
    },
};

export function createCodeScene(readDigits)
{
    return {
        restAt: 60,
        draw(pen, board, seconds, { colors, font, now })
        {
            const faces = [
                [colors.blue, colors.paper],
                [colors.orange, colors.ink],
                [colors.green, colors.ink],
                [colors.yellow, colors.ink],
                [colors.violet, colors.paper],
                [colors.aqua, colors.ink],
            ];
            const digits = readDigits();
            const isComplete = digits.every(({ value }) => value);
            const { view } = board;
            const completedAt = Math.max(...digits.map(({ since }) => since));

            faces.forEach(([face, ink], index) =>
            {
                const column = index % 3;
                const row = Math.floor(index / 3);
                const { value, since } = digits[index];
                const age = value ? (now - since) / 1000 : 0;
                const block = {
                    left: mix(view.left, view.right, column / 3),
                    right: mix(view.left, view.right, (column + 1) / 3),
                    top: mix(view.top, view.bottom, row / 2),
                    bottom: mix(view.top, view.bottom, (row + 1) / 2),
                };
                const x = (block.left + block.right) / 2;
                const y = (block.top + block.bottom) / 2;

                pen.save();
                pen.beginPath();
                pen.rect(block.left, block.top, block.right - block.left, block.bottom - block.top);
                pen.clip();
                fillBlock(pen, block, (column + row) % 2 ? colors.graphite : colors.ink);
                fillCircle(pen, x, y, 30, face);

                if (value)
                {
                    const reach = Math.hypot(block.right - block.left, block.bottom - block.top);
                    const wave = isComplete ? Math.sin(progress((now - completedAt) / 1000, 0.35 + index * 0.08, 0.5) * Math.PI) * 22 : 0;

                    fillCircle(pen, x, y, 30 + easeOut(progress(age, 0, 0.5)) * reach, face);
                    drawGlyph(pen, value, x, y - wave, 168 * spring(progress(age, 0.05, 0.45)), ink, font);
                }

                pen.restore();
            });
        },
    };
}

export const storyScenes = [connectScene, countdownScene, answerScene, podiumScene];

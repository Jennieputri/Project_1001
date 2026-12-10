import { element } from './dom';
import { prefersStillness } from './motion';

const CELEBRATION_SECONDS = 3;
const SNAP_SECONDS = 1.9;
const CUT_AT = 0.28;
const AIR_DRAG = 2.2;
const SMALL_SCREEN = 640;
const SHAKE = [
    { translate: '0 0' },
    { translate: '-0.75rem 0' },
    { translate: '0.6rem 0' },
    { translate: '-0.35rem 0' },
    { translate: '0 0' },
];

let clearCurrentEffect = null;

const between = (low, high) => low + Math.random() * (high - low);
const pickFrom = (choices) => choices[Math.floor(Math.random() * choices.length)];

function readColors(names)
{
    const theme = getComputedStyle(document.documentElement);

    return names.map((name) => theme.getPropertyValue(`--${name}`).trim());
}

export function clearAnswerEffect()
{
    clearCurrentEffect?.();
}

function runOverlay(durationSeconds, createDrawing)
{
    clearAnswerEffect();

    if (prefersStillness())
    {
        return;
    }

    const canvas = element('canvas', { className: 'answer-effect', attributes: { 'aria-hidden': 'true' } });
    const sharpness = Math.min(2, devicePixelRatio);
    const stage = { width: innerWidth, height: innerHeight };
    canvas.width = stage.width * sharpness;
    canvas.height = stage.height * sharpness;
    document.body.append(canvas);

    const pen = canvas.getContext('2d');
    const draw = createDrawing(stage);
    const startedAt = performance.now();
    let pendingFrame = 0;

    function drawFrame(now)
    {
        const seconds = Math.max(0, now - startedAt) / 1000;

        if (seconds >= durationSeconds)
        {
            clearAnswerEffect();

            return;
        }

        pen.setTransform(sharpness, 0, 0, sharpness, 0, 0);
        pen.clearRect(0, 0, stage.width, stage.height);
        pen.globalAlpha = Math.min(1, (durationSeconds - seconds) / 0.4);
        draw(pen, seconds);
        pendingFrame = requestAnimationFrame(drawFrame);
    }

    clearCurrentEffect = () =>
    {
        cancelAnimationFrame(pendingFrame);
        canvas.remove();
        clearCurrentEffect = null;
    };
    pendingFrame = requestAnimationFrame(drawFrame);
}

function positionInAir({ x, y, speedX, speedY, fallSpeed }, seconds)
{
    const glide = (1 - Math.exp(-AIR_DRAG * seconds)) / AIR_DRAG;

    return {
        x: x + speedX * glide,
        y: y + speedY * glide + fallSpeed * (seconds - glide),
    };
}

function launch(source, color)
{
    const direction = source.angle + between(-source.spread, source.spread);
    const speed = between(0.45, 1) * source.power;

    return {
        x: source.x,
        y: source.y,
        speedX: Math.cos(direction) * speed,
        speedY: Math.sin(direction) * speed,
        fallSpeed: between(260, 430),
        phase: between(0, Math.PI * 2),
        turnSpeed: between(5, 10),
        tilt: between(-0.7, 0.7),
        color,
    };
}

function drawRibbon(pen, ribbon, seconds)
{
    const { x, y } = positionInAir(ribbon, seconds);
    const segmentLength = 8;
    pen.save();
    pen.translate(x, y);
    pen.rotate(ribbon.tilt + Math.sin(seconds * 2 + ribbon.phase) * 0.25);
    pen.lineWidth = ribbon.thickness;

    for (let index = 0; index < ribbon.segments; index += 1)
    {
        const wave = (step) => Math.sin(ribbon.phase + seconds * ribbon.turnSpeed + step * 0.75) * 11;
        const [color, shade] = ribbon.color;
        pen.strokeStyle = wave(index + 1) > wave(index) ? color : shade;
        pen.beginPath();
        pen.moveTo(wave(index), -index * segmentLength);
        pen.lineTo(wave(index + 1), -(index + 1) * segmentLength - 1);
        pen.stroke();
    }

    pen.restore();
}

function drawPaper(pen, paper, seconds)
{
    const { x, y } = positionInAir(paper, seconds);
    const flip = Math.cos(paper.phase + seconds * paper.turnSpeed);
    pen.save();
    pen.translate(x, y);
    pen.rotate(paper.tilt + seconds * 1.5);
    pen.scale(1, flip);
    pen.fillStyle = paper.color[flip > 0 ? 0 : 1];
    pen.fillRect(-paper.size / 2, -paper.size / 3, paper.size, paper.size / 1.5);
    pen.restore();
}

export function celebrate(origin)
{
    runOverlay(CELEBRATION_SECONDS, ({ width, height }) =>
    {
        const box = origin.getBoundingClientRect();
        const bright = readColors(['fiber-1', 'fiber-2', 'fiber-3', 'fiber-4', 'fiber-6', 'brand']);
        const shades = ['#0750c0', '#c75f00', '#009a46', '#d6ae00', '#0fa99d', '#a80a12'];
        const colors = bright.map((color, index) => [color, shades[index]]);
        const reach = Math.max(900, height * 2.1);
        const sources = [
            { x: 0, y: height, angle: -Math.PI / 3, spread: 0.35, power: reach },
            { x: width, y: height, angle: (-Math.PI * 2) / 3, spread: 0.35, power: reach },
            { x: box.left + box.width / 2, y: box.top + box.height / 2, angle: -Math.PI / 2, spread: 1.3, power: reach * 0.6 },
        ];
        const amount = width < SMALL_SCREEN ? 1 : 2;
        const ribbons = Array.from({ length: 18 * amount }, (_, index) => ({
            ...launch(sources[index % 3], pickFrom(colors)),
            segments: Math.round(between(8, 15)),
            thickness: between(6, 9),
        }));
        const papers = Array.from({ length: 36 * amount }, (_, index) => ({
            ...launch(sources[index % 3], pickFrom(colors)),
            size: between(9, 16),
        }));

        return (pen, seconds) =>
        {
            papers.forEach((paper) => drawPaper(pen, paper, seconds));
            ribbons.forEach((ribbon) => drawRibbon(pen, ribbon, seconds));
        };
    });
}

function strokeCable(pen, trace, thickness, color)
{
    pen.beginPath();
    trace();
    pen.lineWidth = thickness;
    pen.strokeStyle = color;
    pen.stroke();
}

function drawCableHalf(pen, { anchorX, cutX, y, seconds, colors })
{
    const [ink, paper, light, ...cores] = colors;
    const direction = Math.sign(cutX - anchorX);
    const length = Math.abs(cutX - anchorX);
    const reach = length * Math.min(1, seconds / (CUT_AT * 0.6));
    const sinceCut = Math.max(0, seconds - CUT_AT);
    const swing = 1.4 * (1 - Math.cos(sinceCut * 3.4) * Math.exp(-sinceCut * 0.9));
    const middle = { x: anchorX + direction * reach * 0.5 * Math.cos(swing * 0.45), y: y + reach * 0.5 * Math.sin(swing * 0.45) };
    const end = { x: anchorX + direction * reach * Math.cos(swing), y: y + reach * Math.sin(swing) };
    const endAngle = Math.atan2(end.y - middle.y, end.x - middle.x);
    const trace = () =>
    {
        pen.moveTo(anchorX, y);
        pen.quadraticCurveTo(middle.x, middle.y, end.x, end.y);
    };

    if (sinceCut > 0)
    {
        cores.forEach((color, index) =>
            strokeCable(
                pen,
                () =>
                {
                    const spread = endAngle + (index - (cores.length - 1) / 2) * 0.32;
                    pen.moveTo(end.x - Math.cos(endAngle) * 4, end.y - Math.sin(endAngle) * 4);
                    pen.lineTo(end.x + Math.cos(spread) * 30, end.y + Math.sin(spread) * 30);
                },
                5,
                color,
            ),
        );
    }

    strokeCable(pen, trace, 26, ink);
    strokeCable(pen, trace, 20, paper);
    strokeCable(pen, trace, 6, sinceCut > 0 ? '#b9bfc5' : light);
}

function drawSpark(pen, spark, seconds)
{
    const { x, y } = positionInAir(spark, seconds);
    const before = positionInAir(spark, Math.max(0, seconds - 0.03));
    strokeCable(
        pen,
        () =>
        {
            pen.moveTo(before.x, before.y);
            pen.lineTo(x, y);
        },
        spark.thickness * Math.max(0, 1 - seconds),
        spark.color,
    );
}

export function snapCable(origin, shakenNode)
{
    runOverlay(SNAP_SECONDS, ({ width }) =>
    {
        const box = origin.getBoundingClientRect();
        const cut = { x: box.left + box.width / 2, y: box.top + box.height / 2 };
        const colors = readColors(['ink', 'paper', 'fiber-6', 'fiber-1', 'fiber-2', 'fiber-3', 'fiber-4']);
        const sparkColors = readColors(['fiber-2', 'fiber-4', 'brand']);
        const sparks = Array.from({ length: 30 }, () => ({
            ...launch({ ...cut, angle: -Math.PI / 2, spread: Math.PI, power: 900 }, pickFrom(sparkColors)),
            thickness: between(4, 8),
        }));
        shakenNode.animate(SHAKE, { duration: 420, delay: CUT_AT * 1000, easing: 'ease-out' });

        return (pen, seconds) =>
        {
            drawCableHalf(pen, { anchorX: -20, cutX: cut.x, y: cut.y, seconds, colors });
            drawCableHalf(pen, { anchorX: width + 20, cutX: cut.x, y: cut.y, seconds, colors });

            if (seconds > CUT_AT)
            {
                sparks.forEach((spark) => drawSpark(pen, spark, seconds - CUT_AT));
            }
        };
    });
}

const STORAGE_KEY = 'quiz-sound';
const MUSIC_VOLUME = 0.5;
const QUIET_MUSIC_VOLUME = 0.12;
const STEP_SECONDS = 60 / 118 / 4;
const STEPS_PER_BAR = 16;
const CHORDS = [
    { bass: 45, notes: [69, 72, 76] },
    { bass: 41, notes: [65, 69, 72] },
    { bass: 48, notes: [67, 72, 76] },
    { bass: 43, notes: [67, 71, 74] },
];
const BASS_STEPS = [0, 3, 6, 10, 12];
const CHORD_STEPS = [2, 7, 10, 15];
const MELODY = [
    { 0: 76, 4: 79, 6: 76, 8: 72, 12: 74 },
    { 0: 72, 4: 76, 6: 72, 8: 69, 14: 71 },
    { 0: 72, 4: 76, 6: 79, 8: 84, 12: 79 },
    { 0: 74, 4: 79, 6: 83, 10: 79, 12: 74 },
];

const EFFECTS = {
    question(at)
    {
        playTone({ note: 60, slideTo: 79, at, duration: 0.2, volume: 0.16, wave: 'sine' });
        playNoise({ at, duration: 0.18, volume: 0.07, brightness: 2500 });
    },
    choose(at)
    {
        playTone({ note: 72, slideTo: 84, at, duration: 0.09, volume: 0.2, wave: 'square' });
    },
    correct(at)
    {
        [72, 76, 79, 84].forEach((note, index) => playTone({ note, at: at + index * 0.075, duration: 0.3, volume: 0.22 }));
        [76, 79, 84, 88].forEach((note) => playTone({ note, at: at + 0.32, duration: 0.8, volume: 0.1 }));
        [96, 100, 103, 108].forEach((note, index) =>
            playTone({ note, at: at + 0.38 + index * 0.06, duration: 0.35, volume: 0.06, wave: 'sine' }),
        );
        playNoise({ at: at + 0.02, duration: 0.35, volume: 0.12, brightness: 5000 });
    },
    wrong(at)
    {
        playNoise({ at: at + 0.28, duration: 0.16, volume: 0.28, brightness: 1400 });
        playTone({ note: 55, slideTo: 40, at: at + 0.28, duration: 0.3, volume: 0.2, wave: 'sawtooth' });
        [58, 57, 56].forEach((note, index) => playTone({ note, at: at + 0.55 + index * 0.2, duration: 0.2, volume: 0.15, wave: 'square' }));
        playTone({ note: 55, slideTo: 49, at: at + 1.15, duration: 0.6, volume: 0.15, wave: 'square' });
    },
    tick(at)
    {
        playTone({ note: 88, at, duration: 0.07, volume: 0.2, wave: 'square' });
        playTone({ note: 81, at: at + 0.25, duration: 0.06, volume: 0.1, wave: 'square' });
    },
    countdown(at)
    {
        playTone({ note: 67, at, duration: 0.25, volume: 0.25, wave: 'square' });
    },
    finish(at)
    {
        [67, 72, 76].forEach((note, index) => playTone({ note, at: at + index * 0.13, duration: 0.2, volume: 0.2 }));
        [72, 76, 79, 84].forEach((note) => playTone({ note, at: at + 0.42, duration: 1.2, volume: 0.14 }));
    },
    podium(at)
    {
        [67, 67, 67, 72].forEach((note, index) => playTone({ note, at: at + index * 0.12, duration: 0.14, volume: 0.22, wave: 'square' }));
        [
            [69, 72, 77],
            [71, 74, 79],
            [72, 76, 79, 84],
        ].forEach((notes, index) =>
        {
            const isLast = index === 2;
            notes.forEach((note) => playTone({ note, at: at + 0.65 + index * 0.24, duration: isLast ? 1.6 : 0.25, volume: 0.13 }));
            playNoise({ at: at + 0.65 + index * 0.24, duration: isLast ? 0.9 : 0.15, volume: 0.1, brightness: 5000 });
        });
    },
};

let audio = null;
let speaker = null;
let musicSpeaker = null;
let noiseSamples = null;
let musicTimer = null;
let nextStepAt = 0;
let stepIndex = 0;
let isEnabled = localStorage.getItem(STORAGE_KEY) !== 'off';

const frequencyOf = (note) => 440 * 2 ** ((note - 69) / 12);

function openAudio()
{
    if (audio !== null)
    {
        return;
    }

    audio = new AudioContext();
    speaker = audio.createDynamicsCompressor();
    speaker.connect(audio.destination);
    musicSpeaker = audio.createGain();
    musicSpeaker.gain.value = MUSIC_VOLUME;
    musicSpeaker.connect(speaker);
    noiseSamples = audio.createBuffer(1, audio.sampleRate, audio.sampleRate);
    noiseSamples.getChannelData(0).forEach((_, index, samples) =>
    {
        samples[index] = Math.random() * 2 - 1;
    });
}

function createEnvelope({ at, duration, volume, output })
{
    const envelope = audio.createGain();
    envelope.gain.setValueAtTime(0.0001, at);
    envelope.gain.exponentialRampToValueAtTime(volume, at + 0.01);
    envelope.gain.exponentialRampToValueAtTime(0.0001, at + duration);
    envelope.connect(output);

    return envelope;
}

function playTone({ note, slideTo = note, at, duration, volume, wave = 'triangle', output = speaker })
{
    const oscillator = audio.createOscillator();
    oscillator.type = wave;
    oscillator.frequency.setValueAtTime(frequencyOf(note), at);
    oscillator.frequency.exponentialRampToValueAtTime(frequencyOf(slideTo), at + duration);
    oscillator.connect(createEnvelope({ at, duration, volume, output }));
    oscillator.start(at);
    oscillator.stop(at + duration);
}

function playNoise({ at, duration, volume, brightness, output = speaker })
{
    const source = audio.createBufferSource();
    const filter = audio.createBiquadFilter();
    source.buffer = noiseSamples;
    filter.type = 'highpass';
    filter.frequency.value = brightness;
    source.connect(filter).connect(createEnvelope({ at, duration, volume, output }));
    source.start(at);
    source.stop(at + duration);
}

function playMusicStep(at)
{
    const bar = Math.floor(stepIndex / STEPS_PER_BAR) % CHORDS.length;
    const step = stepIndex % STEPS_PER_BAR;
    const chord = CHORDS[bar];
    const melodyNote = MELODY[bar][step];
    const output = musicSpeaker;

    if (step % 8 === 0)
    {
        playTone({ note: 48, slideTo: 24, at, duration: 0.16, volume: 0.5, wave: 'sine', output });
    }

    if (step % 8 === 4)
    {
        playNoise({ at, duration: 0.12, volume: 0.14, brightness: 1800, output });
    }

    if (step % 2 === 0)
    {
        playNoise({ at, duration: 0.04, volume: 0.06, brightness: 7000, output });
    }

    if (BASS_STEPS.includes(step))
    {
        playTone({ note: chord.bass, at, duration: 0.24, volume: 0.3, output });
    }

    if (CHORD_STEPS.includes(step))
    {
        chord.notes.forEach((note) => playTone({ note, at, duration: 0.14, volume: 0.06, output }));
    }

    if (melodyNote)
    {
        playTone({ note: melodyNote, at, duration: 0.26, volume: 0.13, output });
    }
}

function scheduleMusic()
{
    nextStepAt = Math.max(nextStepAt, audio.currentTime);

    while (!document.hidden && nextStepAt < audio.currentTime + 0.5)
    {
        playMusicStep(nextStepAt);
        nextStepAt += STEP_SECONDS;
        stepIndex += 1;
    }
}

function startMusic()
{
    openAudio();
    audio.resume();

    if (musicTimer === null)
    {
        setMusicVolume(MUSIC_VOLUME);
        musicTimer = setInterval(scheduleMusic, 150);
    }
}

function setMusicVolume(volume)
{
    musicSpeaker?.gain.setTargetAtTime(volume, audio.currentTime, 0.06);
}

export function stopMusic()
{
    clearInterval(musicTimer);
    musicTimer = null;
    setMusicVolume(0);
}

export const quietMusic = () => setMusicVolume(QUIET_MUSIC_VOLUME);

export const restoreMusic = () => setMusicVolume(MUSIC_VOLUME);

export const soundIsEnabled = () => isEnabled;

export function toggleSound()
{
    isEnabled = !isEnabled;
    localStorage.setItem(STORAGE_KEY, isEnabled ? 'on' : 'off');

    if (isEnabled)
    {
        startMusic();
    }
    else
    {
        stopMusic();
    }

    return isEnabled;
}

export function playMusicWhenAllowed()
{
    const start = () => isEnabled && startMusic();
    start();
    document.addEventListener('pointerup', start, { once: true });
    document.addEventListener('keydown', start, { once: true });
}

async function waitUntilAudible()
{
    openAudio();

    if (audio.state !== 'running')
    {
        await Promise.race([audio.resume(), new Promise((resolve) => setTimeout(resolve, 300))]);
    }

    return audio.state === 'running';
}

export async function playEffect(name)
{
    if (isEnabled && (await waitUntilAudible()))
    {
        EFFECTS[name](audio.currentTime + 0.01);
    }
}

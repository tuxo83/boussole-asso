/* THE EXPLAINER OF THE HOME PAGE, MADE AGAIN IN ONE COMMAND (same method as Clavarium's tools/video).
 * 1. The voice: each line of explainer.mjs said by Kyutai's Pocket TTS (French model), quiet ends cut, kept in
 *    the work folder (a line already said is not asked again: change its text and it is said again).
 * 2. The picture: deck.html filmed by Playwright at 1920x1080; each line's cue shown when its voice starts.
 * 3. Assembled by ffmpeg: picture, voice, French subtitles. Out (docs/video by default): explainer-fr.mp4,
 *    explainer-fr.vtt, explainer-fr-poster.png.
 *
 * Usage:
 *   pocket-tts serve --host 127.0.0.1 --port 8765 --language french_24l     # the voice, for step 1
 *   PLAYWRIGHT=/path/to/playwright-core/index.mjs CHROMIUM=/path/to/chrome node tools/video/make.mjs [--voice-only]
 * --takes N: N takes of each line instead, then pick.py keeps the one a transcription understands best.
 * --voice-only: step 1 alone (then stop Pocket TTS before filming on a small machine: both need memory).
 * Env: POCKET_URL (default http://127.0.0.1:8765), VOICE (default: CML-TTS reader 12080), WPM (when given: faster lines slowed to it, by a fifth at most), TEMPO (one speed for all; default 1: this voice is calm enough, and slowing it made it sleepy), FFMPEG, WORK (default /tmp/boussole-video),
 *      OUT (default docs/video). */
import { mkdirSync, writeFileSync, readFileSync, existsSync, renameSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { spawnSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { lines, captions } from './explainer.mjs';

const HERE = dirname(fileURLToPath(import.meta.url));
const ROOT = join(HERE, '..', '..');
const POCKET = process.env.POCKET_URL || 'http://127.0.0.1:8765';
const VOICE = process.env.VOICE || 'hf://kyutai/tts-voices/cml-tts/fr/12080_11650_000047-0001_enhanced.wav';  // a native French reader of CML-TTS (needs HF_TOKEN, see voix.py)
const FFMPEG = process.env.FFMPEG || 'ffmpeg';
const WORK = process.env.WORK || '/tmp/boussole-video';
const OUT = process.env.OUT || join(ROOT, 'docs', 'video');
const W = 1920; const H = 1080;

function ffmpeg(argv) {
    const r = spawnSync(FFMPEG, ['-hide_banner', '-loglevel', 'error', '-y', ...argv], { encoding: 'utf8' });
    if (r.status !== 0) throw new Error(`ffmpeg: ${r.stderr || r.error}`);
}

/* A WAV of 16-bit mono PCM. */
function wav(pcm, rate) {
    const h = Buffer.alloc(44);
    h.write('RIFF', 0); h.writeUInt32LE(36 + pcm.length, 4); h.write('WAVE', 8); h.write('fmt ', 12);
    h.writeUInt32LE(16, 16); h.writeUInt16LE(1, 20); h.writeUInt16LE(1, 22); h.writeUInt32LE(rate, 24);
    h.writeUInt32LE(rate * 2, 28); h.writeUInt16LE(2, 32); h.writeUInt16LE(16, 34); h.write('data', 36);
    h.writeUInt32LE(pcm.length, 40);
    return Buffer.concat([h, pcm]);
}

/* Quiet at both ends cut (a little kept so no word is clipped), then 30 ms fades so nothing clicks. */
function trimmed(pcm, rate, floor = 300) {
    const n = pcm.length >> 1; let a = -1; let b = -1;
    for (let i = 0; i < n; i++) if (Math.abs(pcm.readInt16LE(i * 2)) > floor) { if (a < 0) a = i; b = i; }
    if (a < 0) return Buffer.alloc(0);
    const out = Buffer.from(pcm.subarray(Math.max(0, a - 400) * 2, Math.min(n, b + 1600) * 2));
    const m = out.length >> 1; const fade = Math.min(Math.floor(rate * 0.03), m >> 1);
    for (let i = 0; i < fade; i++) {
        const g = i / fade;
        out.writeInt16LE(Math.round(out.readInt16LE(i * 2) * g), i * 2);
        out.writeInt16LE(Math.round(out.readInt16LE((m - 1 - i) * 2) * g), (m - 1 - i) * 2);
    }
    return out;
}

/* 1. Every line said once; its file named after its text and voice, so a changed line is said again. Kept as
 *    Pocket TTS gave it (another take can be dropped in its place); trimmed, and slowed to WPM when said too fast. */
/* Pace (as Clavarium's films, 29-11): a line said faster than WPM words a minute is slowed to it, its pitch kept,
 * never by more than a fifth (it would blur). TEMPO, when given, forces one speed for every line instead. */
const WPM = Number(process.env.WPM || 145);
const TEMPO = process.env.TEMPO ? Number(process.env.TEMPO) : process.env.WPM ? null : 1;
const tempoFor = (text, seconds) => TEMPO ?? Math.min(1, Math.max(0.8, WPM / ((text.match(/[\p{L}\p{N}']+/gu) ?? []).length / seconds * 60)));
const textId = (text) => createHash('sha1').update(VOICE + '\n' + text).digest('hex').slice(0, 12);
async function voice() {
    mkdirSync(WORK, { recursive: true });
    const said = [];
    for (const l of lines) {
        const base = join(WORK, textId(l.text));
        if (!existsSync(`${base}.wav`)) {
            const form = new FormData(); form.append('text', l.text); form.append('voice_url', VOICE);
            const r = await fetch(`${POCKET}/tts`, { method: 'POST', body: form, signal: AbortSignal.timeout(600_000) });
            if (!r.ok) throw new Error(`Pocket TTS answered ${r.status} (is it serving? see the usage above)`);
            writeFileSync(`${base}.wav`, Buffer.from(await r.arrayBuffer()));
        }
        const raw = readFileSync(`${base}.wav`); const rate = raw.readUInt32LE(24);
        const cut = trimmed(raw.subarray(44, 44 + ((raw.length - 44) & ~1)), rate);
        writeFileSync(`${base}.cut.wav`, wav(cut, rate));
        const file = `${base}.say.wav`;
        ffmpeg(['-i', `${base}.cut.wav`, '-af', `atempo=${tempoFor(l.text, cut.length / 2 / rate).toFixed(3)}`, '-map_metadata', '-1', '-fflags', '+bitexact', '-flags:a', '+bitexact', file]);
        const b = readFileSync(file);
        said.push({ ...l, file, seconds: (b.length - 44) / 2 / b.readUInt32LE(24) });
    }
    return said;
}

/* When each line starts: after the one before it is done, and its own silence. */
function timeline(said) {
    let t = 0;
    return said.map((l) => { const start = t + l.gap; t = start + l.seconds; return { ...l, start }; });
}

const ts = (s, sep) => {
    const ms = Math.round(s * 1000); const h = Math.floor(ms / 3600000); const m = Math.floor(ms / 60000) % 60;
    const sec = Math.floor(ms / 1000) % 60;
    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(sec).padStart(2, '0')}${sep}${String(ms % 1000).padStart(3, '0')}`;
};

/* 2. The deck filmed, each cue at its line's time. Returns the webm and where the film really starts in it. */
async function film(timed, total) {
    const pw = await import(pathToFileURL(process.env.PLAYWRIGHT || 'playwright-core').href);
    const browser = await pw.chromium.launch({ executablePath: process.env.CHROMIUM || undefined });
    const dir = join(WORK, 'raw'); mkdirSync(dir, { recursive: true });
    const context = await browser.newContext({ viewport: { width: W, height: H }, recordVideo: { dir, size: { width: W, height: H } } });
    const born = Date.now();
    const page = await context.newPage();
    await page.goto(pathToFileURL(join(HERE, 'deck.html')).href);
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(800);
    const zero = Date.now();
    for (const l of timed) {
        const wait = zero + l.start * 1000 - Date.now();
        if (wait > 0) await page.waitForTimeout(wait);
        await page.evaluate((c) => window.cue(c), l.cue);
    }
    await page.waitForTimeout(Math.max(0, zero + total * 1000 - Date.now()));
    const video = page.video();
    await context.close(); await browser.close();
    const webm = join(WORK, 'deck.webm');
    renameSync(await video.path(), webm);
    return { webm, cut: (zero - born) / 1000 };
}

/* 3. Picture, voice and subtitles in one mp4; the subtitles also as a .vtt for the page's <track>. */
function assemble(timed, total, { webm, cut }) {
    mkdirSync(OUT, { recursive: true });
    const cues = timed.map((l, i) => ({ i: i + 1, a: l.start, b: l.start + l.seconds + 0.15, text: captions[l.text] || l.text }));
    const srt = join(WORK, 'subs.srt');
    writeFileSync(srt, cues.map((c) => `${c.i}\n${ts(c.a, ',')} --> ${ts(c.b, ',')}\n${c.text}\n`).join('\n'));
    writeFileSync(join(OUT, 'explainer-fr.vtt'), 'WEBVTT\n\n' + cues.map((c) => `${c.i}\n${ts(c.a, '.')} --> ${ts(c.b, '.')}\n${c.text}\n`).join('\n'));
    const ins = timed.flatMap((l) => ['-i', l.file]);
    const mix = timed.map((l, i) => `[${i + 1}:a]adelay=${Math.round(l.start * 1000)}:all=1[a${i}]`).join(';')
        + `;${timed.map((_, i) => `[a${i}]`).join('')}amix=inputs=${timed.length}:normalize=0,apad[a]`;
    const out = join(OUT, 'explainer-fr.mp4');
    ffmpeg(['-ss', cut.toFixed(3), '-i', webm, ...ins, '-i', srt, '-filter_complex', `${mix};[0:v]fps=30,format=yuv420p[v]`,
        '-map', '[v]', '-map', '[a]', '-map', `${timed.length + 1}:s`, '-c:s', 'mov_text', '-metadata:s:s:0', 'language=fre',
        '-disposition:s:0', 'default', '-t', total.toFixed(2), '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '20',
        '-c:a', 'aac', '-b:a', '128k', '-movflags', '+faststart', out]);
    /* The poster: the title slide, once its line is shown. */
    const title = timed.find((l) => l.cue === 'title/1') || timed[0];
    ffmpeg(['-ss', (title.start + 1.5).toFixed(2), '-i', out, '-frames:v', '1', join(OUT, 'explainer-fr-poster.png')]);
    return out;
}

/* --takes N: N takes of every line into WORK/takes/<text id>-<take>.wav (named after the text, like the lines: adding or
 * splitting a line records only what is new), for pick.py to keep the best of each. */
const ti = process.argv.indexOf('--takes');
if (ti > 0) {
    const n = Number(process.argv[ti + 1] || 3); mkdirSync(join(WORK, 'takes'), { recursive: true });
    for (const l of lines) for (let k = 1; k <= n; k++) {
        const f = join(WORK, 'takes', `${textId(l.text)}-${k}.wav`); if (existsSync(f)) continue;
        const form = new FormData(); form.append('text', l.text); form.append('voice_url', VOICE);
        const r = await fetch(`${POCKET}/tts`, { method: 'POST', body: form, signal: AbortSignal.timeout(600_000) });
        if (!r.ok) throw new Error(`Pocket TTS answered ${r.status}`);
        writeFileSync(f, Buffer.from(await r.arrayBuffer()));
    }
    console.log(`takes in ${join(WORK, 'takes')}: now stop Pocket TTS and run pick.py`);
    process.exit(0);
}

const said = await voice();
const timed = timeline(said);
const total = timed.at(-1).start + timed.at(-1).seconds + 2.0;
console.log(`${said.length} lines, ${total.toFixed(1)} s`);
if (!process.argv.includes('--voice-only')) {
    const raw = await film(timed, total);
    console.log(assemble(timed, total, raw));
}

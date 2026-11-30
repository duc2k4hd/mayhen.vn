#!/usr/bin/env node
/**
 * PoC / CLI:
 *   node src/cli.mjs --url "http://localhost:8000/thiep/<slug>/slide-trinh-chieu?render=1" --out out.mp4 \
 *        --quality 1080p|4k --fps 30|60 [--start 0] [--duration 6] [--audio file.mp3 --volume 75]
 *   node src/cli.mjs --frame --url ... --t 4500 --out frame.png
 */
import { captureFrame, renderVideo } from './render.mjs';

function arg(name, fallback = undefined) {
    const i = process.argv.indexOf(`--${name}`);
    return i > -1 ? process.argv[i + 1] : fallback;
}
const flag = (name) => process.argv.includes(`--${name}`);

const url = arg('url');
const out = arg('out', 'out.mp4');
if (!url) {
    console.error('Thiếu --url');
    process.exit(2);
}

if (flag('frame')) {
    await captureFrame({ url, tMs: Number(arg('t', 0)), outPath: out, quality: arg('quality', '1080p') });
    console.log(`frame -> ${out}`);
    process.exit(0);
}

const t0 = Date.now();
let peakRss = 0;
const mem = setInterval(() => { peakRss = Math.max(peakRss, process.memoryUsage().rss); }, 500);

const result = await renderVideo({
    url,
    outPath: out,
    quality: arg('quality', '1080p'),
    fps: Number(arg('fps', 30)),
    startSec: Number(arg('start', 0)),
    durationSec: arg('duration') ? Number(arg('duration')) : undefined,
    x264Preset: arg('preset', 'medium'),
    audio: arg('audio') ? { path: arg('audio'), volume: Number(arg('volume', 75)), loop: true } : null,
    onProgress: ({ frame, total, phase }) => {
        if (phase === 'render' && frame % 30 === 0) process.stdout.write(`\r${phase} ${frame}/${total}   `);
    },
});
clearInterval(mem);
const sec = (Date.now() - t0) / 1000;
console.log(`\nxong ${JSON.stringify(result)} trong ${sec.toFixed(1)}s (${(result.frames / sec).toFixed(1)} fps render), node RSS peak ${(peakRss / 1048576).toFixed(0)}MB`);

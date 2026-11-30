/**
 * Dựng video xác định theo frame: Chromium tua trình chiếu tới từng thời điểm (window.__mayhenRender.seek),
 * chụp frame và stream thẳng vào FFmpeg (không giữ frame trong RAM, không ghi frame ra đĩa).
 */
import { spawn } from 'node:child_process';
import { chromium } from 'playwright-core';

export const PRESETS = {
    '1080p': { width: 1920, height: 1080, scale: 1 },
    '4k': { width: 1920, height: 1080, scale: 2 }, // bố cục y hệt 1080p, độ phân giải thật 3840x2160
};

function buildFfmpegArgs({ fps, outPath, width, height, audio, durationSec, crf, preset, startSec }) {
    const args = [
        '-hide_banner', '-loglevel', 'error', '-y',
        '-f', 'image2pipe', '-framerate', String(fps), '-c:v', 'mjpeg', '-i', 'pipe:0',
    ];

    if (audio?.path) {
        if (audio.loop) args.push('-stream_loop', '-1');
        if (startSec > 0) args.push('-ss', String(startSec));
        args.push('-i', audio.path);
    }

    args.push('-map', '0:v:0');
    if (audio?.path) args.push('-map', '1:a:0');

    args.push(
        '-vf', `scale=${width}:${height}:flags=lanczos:in_range=full:out_range=limited:out_color_matrix=bt709,format=yuv420p`,
        '-colorspace', 'bt709', '-color_primaries', 'bt709', '-color_trc', 'bt709', '-color_range', 'tv',
        '-c:v', 'libx264', '-preset', preset, '-crf', String(crf),
        '-profile:v', 'high', '-r', String(fps), '-g', String(fps * 2),
        '-pix_fmt', 'yuv420p', '-movflags', '+faststart',
    );

    if (audio?.path) {
        const volume = Math.max(0, Math.min(1, (audio.volume ?? 75) / 100));
        const fadeOut = Math.min(2.5, durationSec / 4);
        const filters = [
            `volume=${volume}`,
            'afade=t=in:st=0:d=1.2',
            `afade=t=out:st=${Math.max(0, durationSec - fadeOut).toFixed(3)}:d=${fadeOut.toFixed(3)}`,
        ];
        args.push('-af', filters.join(','), '-c:a', 'aac', '-b:a', '192k', '-ar', '48000', '-ac', '2', '-t', durationSec.toFixed(3));
    } else {
        args.push('-t', durationSec.toFixed(3));
    }

    args.push(outPath);
    return args;
}

/**
 * @param {object} o
 * @param {string} o.url Trang trình chiếu đã gắn ?render=1
 * @param {string} o.outPath
 * @param {'1080p'|'4k'} o.quality
 * @param {number} o.fps
 * @param {{path:string,volume?:number,loop?:boolean}|null} o.audio
 * @param {number} [o.startSec] cắt đoạn (PoC / kiểm thử)
 * @param {number} [o.durationSec]
 * @param {(p:{frame:number,total:number,phase:string})=>void} [o.onProgress]
 * @param {AbortSignal} [o.signal]
 */
export async function renderVideo(o) {
    const preset = PRESETS[o.quality] ?? PRESETS['1080p'];
    const fps = o.fps === 60 ? 60 : 30;
    const crf = o.crf ?? (o.quality === '4k' ? 19 : 18);
    const startSec = o.startSec ?? 0;

    const browser = await chromium.launch({
        executablePath: process.env.CHROME_PATH || undefined,
        args: ['--hide-scrollbars', '--force-color-profile=srgb', '--disable-lcd-text', '--font-render-hinting=none', '--autoplay-policy=no-user-gesture-required'],
    });

    let ffmpeg = null;
    try {
        const context = await browser.newContext({
            viewport: { width: preset.width, height: preset.height },
            deviceScaleFactor: preset.scale,
            colorScheme: 'dark',
            reducedMotion: 'no-preference',
        });
        const page = await context.newPage();

        // Chống SSRF: Chromium chỉ được tải tài nguyên từ các host đã cho phép.
        if (o.allowHosts) {
            await page.route('**/*', (route) => {
                const { protocol, hostname } = new URL(route.request().url());
                const ok = protocol === 'data:' || protocol === 'blob:' || o.allowHosts.includes(hostname.toLowerCase());
                return ok ? route.continue() : route.abort('blockedbyclient');
            });
        }

        await page.goto(o.url, { waitUntil: 'networkidle', timeout: 90_000 });
        await page.waitForFunction(() => window.__mayhenRender, null, { timeout: 30_000 });
        await page.evaluate(() => window.__mayhenRender.ready);

        const totalMs = await page.evaluate(() => window.__mayhenRender.totalMs);
        const wantedSec = o.durationSec ?? (totalMs / 1000 - startSec);
        const durationSec = Math.max(0.1, Math.min(wantedSec, totalMs / 1000 - startSec));
        const totalFrames = Math.round(durationSec * fps);
        if (o.maxFrames && totalFrames > o.maxFrames) throw new Error('RENDER_TOO_LONG');
        o.onStart?.({ totalFrames, durationSec });

        const outW = preset.width * preset.scale;
        const outH = preset.height * preset.scale;
        ffmpeg = spawn(process.env.FFMPEG_PATH || 'ffmpeg', buildFfmpegArgs({
            fps, outPath: o.outPath, width: outW, height: outH, audio: o.audio, durationSec, crf,
            preset: o.x264Preset ?? 'medium', startSec: 0,
        }), { stdio: ['pipe', 'ignore', 'pipe'] });

        let ffmpegErr = '';
        ffmpeg.stderr.on('data', (d) => { ffmpegErr += d.toString(); });
        const ffmpegDone = new Promise((resolve, reject) => {
            ffmpeg.on('error', reject);
            ffmpeg.on('close', (code) => (code === 0 ? resolve() : reject(new Error(`ffmpeg exit ${code}: ${ffmpegErr.slice(-800)}`))));
        });
        ffmpeg.stdin.on('error', () => {});

        for (let frame = 0; frame < totalFrames; frame += 1) {
            if (o.signal?.aborted) throw new Error('RENDER_CANCELLED');
            const tMs = startSec * 1000 + (frame * 1000) / fps;
            await page.evaluate((t) => window.__mayhenRender.seek(t), tMs);
            const jpeg = await page.screenshot({ type: 'jpeg', quality: 95, animations: 'allow', caret: 'initial' });
            if (!ffmpeg.stdin.write(jpeg)) {
                await new Promise((resolve) => ffmpeg.stdin.once('drain', resolve));
            }
            if (frame % 10 === 0) o.onProgress?.({ frame, total: totalFrames, phase: 'render' });
        }

        o.onProgress?.({ frame: totalFrames, total: totalFrames, phase: 'encode' });
        ffmpeg.stdin.end();
        await ffmpegDone;
        o.onProgress?.({ frame: totalFrames, total: totalFrames, phase: 'done' });
        return { width: outW, height: outH, fps, durationSec, frames: totalFrames };
    } catch (error) {
        ffmpeg?.kill('SIGKILL');
        throw error;
    } finally {
        await browser.close().catch(() => {});
    }
}

/** Chụp một frame lẻ (dùng cho PoC & test so sánh hình ảnh). */
export async function captureFrame({ url, tMs, outPath, quality = '1080p' }) {
    const preset = PRESETS[quality] ?? PRESETS['1080p'];
    const browser = await chromium.launch({
        executablePath: process.env.CHROME_PATH || undefined,
        args: ['--hide-scrollbars', '--force-color-profile=srgb', '--disable-lcd-text', '--font-render-hinting=none'],
    });
    try {
        const context = await browser.newContext({
            viewport: { width: preset.width, height: preset.height }, deviceScaleFactor: preset.scale,
        });
        const page = await context.newPage();
        await page.goto(url, { waitUntil: 'networkidle', timeout: 90_000 });
        await page.waitForFunction(() => window.__mayhenRender, null, { timeout: 30_000 });
        await page.evaluate(() => window.__mayhenRender.ready);
        await page.evaluate((t) => window.__mayhenRender.seek(t), tMs);
        await page.screenshot({ path: outPath, type: 'png' });
    } finally {
        await browser.close().catch(() => {});
    }
}

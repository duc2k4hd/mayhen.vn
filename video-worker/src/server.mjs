#!/usr/bin/env node
/**
 * Video Render Worker — API nội bộ cho Laravel (chữ ký HMAC):
 *   POST   /jobs               nhận job dựng video (xếp hàng, giới hạn đồng thời)
 *   GET    /jobs/:id           trạng thái job
 *   DELETE /jobs/:id           hủy job / xóa file
 *   GET    /jobs/:id/file      tải MP4 (stream)
 *   GET    /healthz            kiểm tra sống
 * Báo tiến trình về Laravel qua callback có chữ ký. File MP4 chỉ nằm trên worker (TTL tự dọn).
 */
import { createReadStream } from 'node:fs';
import { mkdir, readdir, readFile, rm, stat, writeFile } from 'node:fs/promises';
import http from 'node:http';
import path from 'node:path';
import { postJson } from './http.mjs';
import { hasFaststart, downloadAudio, probeVideo, safeUnlink } from './media.mjs';
import { PRESETS, renderVideo } from './render.mjs';
import { config, hostAllowed, sign, verifyRequest } from './security.mjs';

const JOB_ID = /^r\d{1,12}-[a-z0-9]{8}$/;
const jobsDir = path.resolve(config.workDir, 'jobs');
const jobs = new Map(); // id -> state
const queue = [];
let running = 0;

const log = (...a) => console.log(new Date().toISOString(), ...a);

async function persist(job) {
    const { controller, ...serializable } = job;
    await writeFile(path.join(jobsDir, job.id, 'job.json'), JSON.stringify(serializable)).catch(() => {});
}

async function notify(job, payload) {
    const body = JSON.stringify({ jobId: job.id, ...payload });
    for (let attempt = 0; attempt < 4; attempt += 1) {
        try {
            const ts = String(Math.floor(Date.now() / 1000));
            const status = await postJson(job.callbackUrl, { 'x-worker-timestamp': ts, 'x-worker-signature': sign(body, ts, 'POST', 'callback') }, body);
            if ((status >= 200 && status < 300) || status === 401) return;
        } catch { /* thử lại */ }
        await new Promise((r) => setTimeout(r, 1000 * (attempt + 1)));
    }
}

function validate(body) {
    const errors = [];
    if (!JOB_ID.test(body.jobId || '')) errors.push('jobId');
    if (!PRESETS[body.quality]) errors.push('quality');
    if (![30, 60].includes(Number(body.fps))) errors.push('fps');
    try {
        const u = new URL(body.renderUrl);
        if (!hostAllowed(body.renderUrl) || !u.pathname.startsWith('/video-render/') || u.searchParams.get('render') !== '1' || !u.searchParams.get('signature')) errors.push('renderUrl');
    } catch { errors.push('renderUrl'); }
    if (!hostAllowed(body.callbackUrl || '')) errors.push('callbackUrl');
    if (body.audio && !hostAllowed(body.audio.url || '')) errors.push('audio.url');
    return errors;
}

async function runJob(job) {
    const dir = path.join(jobsDir, job.id);
    const outPath = path.join(dir, 'video.mp4');
    const audioPath = path.join(dir, 'audio.bin');
    job.controller = new AbortController();
    job.status = 'rendering';
    job.startedAt = Date.now();
    await persist(job);

    const timeout = setTimeout(() => job.controller.abort(), config.renderTimeoutMs);
    let lastNotify = 0;
    try {
        let audio = null;
        if (job.audio?.url) {
            try {
                await downloadAudio(job.audio.url, audioPath, job.controller.signal);
                audio = { path: audioPath, volume: job.audio.volume, loop: true };
            } catch (e) {
                log(job.id, 'bỏ qua nhạc nền:', e.message); // video vẫn dựng được, không có nhạc
            }
        }

        const result = await renderVideo({
            url: job.renderUrl,
            outPath,
            quality: job.quality,
            fps: job.fps,
            audio,
            allowHosts: [...config.allowedHosts, ...config.assetHosts],
            maxFrames: config.maxFramesHd * (job.fps / 30),
            signal: job.controller.signal,
            onStart: ({ totalFrames }) => { job.total = totalFrames; },
            onProgress: ({ frame, total, phase }) => {
                job.frame = frame;
                job.total = total;
                job.phase = phase;
                const now = Date.now();
                if (phase !== 'render' || now - lastNotify > 1500) {
                    lastNotify = now;
                    notify(job, { event: 'progress', frame, total, phase });
                }
            },
        });

        const probe = await probeVideo(outPath);
        probe.faststart = await hasFaststart(outPath);
        probe.audio_expected = Boolean(audio);
        const spec = PRESETS[job.quality];
        const ok = probe.video_codec === 'h264' && probe.pix_fmt === 'yuv420p'
            && probe.width === spec.width * spec.scale && probe.height === spec.height * spec.scale
            && Math.round(probe.fps) === job.fps && probe.faststart
            && (!audio || probe.audio_codec === 'aac')
            && Math.abs(probe.duration - result.durationSec) < 1.5;
        if (!ok) throw new Error(`PROBE_MISMATCH ${JSON.stringify(probe)}`);

        const { size } = await stat(outPath);
        job.status = 'completed';
        job.file = { name: 'video.mp4', size };
        job.probe = probe;
        job.finishedAt = Date.now();
        await persist(job);
        await notify(job, { event: 'completed', file: job.file, probe });
        log(job.id, 'hoàn tất', size, 'bytes');
    } catch (error) {
        const cancelled = job.status === 'cancelled' || (job.controller.signal.aborted && error.message === 'RENDER_CANCELLED');
        if (cancelled) {
            job.status = 'cancelled';
        } else {
            job.status = 'failed';
            job.error = String(error.message || error).slice(0, 400);
            job.finishedAt = Date.now();
            log(job.id, 'lỗi:', job.error);
            await notify(job, { event: 'failed', error: friendlyError(job.error) });
        }
        await safeUnlink(outPath);
        await persist(job);
    } finally {
        clearTimeout(timeout);
        await safeUnlink(audioPath);
    }
}

function friendlyError(raw) {
    if (raw.includes('PROBE_MISMATCH')) return 'Video tạo ra không đạt kiểm tra kỹ thuật. Vui lòng thử lại.';
    if (raw.includes('RENDER_TOO_LONG')) return 'Slide quá dài để xuất video. Vui lòng rút gọn số cảnh.';
    if (raw.includes('Timeout') || raw.includes('timeout')) return 'Máy chủ dựng video phản hồi quá lâu. Vui lòng thử lại.';
    return 'Dựng video thất bại. Vui lòng bấm thử lại.';
}

function pump() {
    while (running < config.maxConcurrent && queue.length > 0) {
        const job = queue.shift();
        if (job.status !== 'queued') continue;
        running += 1;
        runJob(job).finally(() => { running -= 1; pump(); });
    }
}

async function purge() {
    const entries = await readdir(jobsDir).catch(() => []);
    for (const id of entries) {
        if (!JOB_ID.test(id)) continue;
        const job = jobs.get(id);
        const meta = job ?? JSON.parse(await readFile(path.join(jobsDir, id, 'job.json'), 'utf8').catch(() => 'null'));
        const dirStat = await stat(path.join(jobsDir, id)).catch(() => null);
        if (!dirStat) continue;
        const base = meta?.finishedAt ?? dirStat.mtimeMs;
        const ttl = meta?.status === 'completed' ? (meta.ttlMs ?? 7 * 86_400_000) : config.failedRetentionMs;
        if (meta && ['queued', 'rendering'].includes(meta.status) && jobs.has(id)) continue;
        if (Date.now() - base > ttl) {
            await rm(path.join(jobsDir, id), { recursive: true, force: true });
            jobs.delete(id);
            log('đã dọn', id);
        }
    }
}

async function restore() {
    for (const id of await readdir(jobsDir).catch(() => [])) {
        if (!JOB_ID.test(id)) continue;
        try {
            const job = JSON.parse(await readFile(path.join(jobsDir, id, 'job.json'), 'utf8'));
            if (['queued', 'rendering'].includes(job.status)) {
                job.status = 'failed';
                job.error = 'WORKER_RESTARTED';
            }
            jobs.set(id, job);
        } catch { /* bỏ qua thư mục hỏng */ }
    }
}

const publicView = (j) => ({ jobId: j.id, status: j.status, frame: j.frame ?? 0, total: j.total ?? 0, phase: j.phase ?? null, file: j.file ?? null, probe: j.probe ?? null, error: j.error ?? null });

const readBody = (req, limit = 64 * 1024) => new Promise((resolve, reject) => {
    let data = '';
    req.on('data', (c) => { data += c; if (data.length > limit) { reject(new Error('TOO_LARGE')); req.destroy(); } });
    req.on('end', () => resolve(data));
    req.on('error', reject);
});

const send = (res, code, obj) => { res.writeHead(code, { 'content-type': 'application/json' }); res.end(JSON.stringify(obj)); };

const server = http.createServer(async (req, res) => {
    try {
        const { pathname } = new URL(req.url, 'http://x');
        if (pathname === '/healthz') return send(res, 200, { ok: true, running, queued: queue.length });

        const raw = req.method === 'POST' ? await readBody(req) : '';
        if (!verifyRequest(req, raw, pathname)) return send(res, 401, { error: 'unauthorized' });

        if (req.method === 'POST' && pathname === '/jobs') {
            const body = JSON.parse(raw || '{}');
            const errors = validate(body);
            if (errors.length) return send(res, 422, { error: 'invalid', fields: errors });
            if (jobs.has(body.jobId)) return send(res, 200, publicView(jobs.get(body.jobId)));
            if (queue.length >= config.maxQueue) return send(res, 503, { error: 'queue_full' });

            const job = { id: body.jobId, status: 'queued', quality: body.quality, fps: Number(body.fps), renderUrl: body.renderUrl, callbackUrl: body.callbackUrl, audio: body.audio ?? null, ttlMs: Math.min(30, Math.max(1, Number(body.ttlDays) || 7)) * 86_400_000, createdAt: Date.now() };
            await mkdir(path.join(jobsDir, job.id), { recursive: true });
            jobs.set(job.id, job);
            queue.push(job);
            await persist(job);
            pump();
            return send(res, 202, publicView(job));
        }

        const m = pathname.match(/^\/jobs\/([^/]+)(\/file)?$/);
        if (m && JOB_ID.test(m[1])) {
            const job = jobs.get(m[1]);
            if (!job) return send(res, 404, { error: 'not_found' });

            if (req.method === 'GET' && !m[2]) return send(res, 200, publicView(job));

            if (req.method === 'DELETE' && !m[2]) {
                if (['queued', 'rendering'].includes(job.status)) {
                    job.status = 'cancelled';
                    job.controller?.abort();
                } else {
                    await rm(path.join(jobsDir, job.id), { recursive: true, force: true });
                    jobs.delete(job.id);
                }
                return send(res, 200, { ok: true });
            }

            if (req.method === 'GET' && m[2]) {
                const file = path.join(jobsDir, job.id, 'video.mp4');
                const info = job.status === 'completed' ? await stat(file).catch(() => null) : null;
                if (!info) return send(res, 410, { error: 'file_gone' });
                res.writeHead(200, { 'content-type': 'video/mp4', 'content-length': info.size });
                return createReadStream(file).pipe(res);
            }
        }
        return send(res, 404, { error: 'not_found' });
    } catch (error) {
        log('lỗi request:', error.message);
        return send(res, error.message === 'TOO_LARGE' ? 413 : 400, { error: 'bad_request' });
    }
});

if (!config.secret) {
    console.error('Thiếu VIDEO_WORKER_SECRET — worker từ chối khởi động.');
    process.exit(1);
}
await mkdir(jobsDir, { recursive: true });
await restore();
await purge();
setInterval(() => purge().catch(() => {}), 15 * 60 * 1000).unref();
server.listen(config.port, config.host, () => log(`Video Render Worker :${config.port} (đồng thời tối đa ${config.maxConcurrent})`));

for (const sig of ['SIGINT', 'SIGTERM']) {
    process.on(sig, () => { for (const j of jobs.values()) j.controller?.abort(); server.close(() => process.exit(0)); });
}

process.on('unhandledRejection', (reason) => log('unhandledRejection:', reason?.message || reason));

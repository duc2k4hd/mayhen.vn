/**
 * Xuất Slide Trình Chiếu 16:9 thành MP4 hoàn toàn ở trình duyệt (không cần VPS/FFmpeg/Chromium):
 *   iframe Render Mode (cùng engine với trình chiếu) → tách layer, raster tĩnh 1 lần → PixiJS (GPU) ghép từng frame
 *   → Mediabunny + WebCodecs (H.264, ưu tiên phần cứng) → MP4 + nhạc nền AAC → tải thẳng xuống máy.
 */
import { AudioBufferSource, BufferTarget, CanvasSource, Mp4OutputFormat, Output, StreamTarget, canEncodeAudio, canEncodeVideo } from 'mediabunny';
import { createCompositor } from './compositor.js';
import { createLayerExtractor } from './layers.js';

export const STAGE = { width: 1920, height: 1080 };
export const QUALITIES = {
    '1080p': { width: 1920, height: 1080, scale: 1, bitrate: 4_000_000, label: 'Full HD 1920×1080', avc: 'avc1.640028' },
    '4k': { width: 3840, height: 2160, scale: 2, bitrate: 10_000_000, label: '4K 3840×2160', avc: 'avc1.640034' },
};

const sleep = (ms = 0) => new Promise((resolve) => setTimeout(resolve, ms));

export class ExportError extends Error {
    constructor(message, code = 'export_error') { super(message); this.code = code; }
}

/** Kiểm tra trình duyệt trước khi bắt đầu (codec, độ phân giải, WebGL, bộ nhớ). Không tự hạ chất lượng. */
export async function checkSupport(quality, { fps = 30, bitrate } = {}) {
    const q = QUALITIES[quality];
    const issues = [];
    const warnings = [];
    if (!q) return { ok: false, issues: ['Chất lượng không hợp lệ.'], warnings, hardware: false };
    const rate = bitrate ?? q.bitrate;

    if (typeof VideoEncoder === 'undefined' || typeof VideoFrame === 'undefined' || typeof AudioEncoder === 'undefined') {
        issues.push('Trình duyệt chưa hỗ trợ WebCodecs. Hãy dùng Chrome, Edge hoặc Safari bản mới trên máy tính.');
        return { ok: false, issues, warnings, hardware: false };
    }
    if (!window.isSecureContext) issues.push('Cần truy cập trang bằng HTTPS để xuất video.');

    const probe = document.createElement('canvas');
    if (!probe.getContext('webgl2') && !probe.getContext('webgl')) issues.push('Thiết bị không bật WebGL nên không thể dựng video bằng GPU.');

    let hardware = false;
    try {
        const cfg = { codec: q.avc, width: q.width, height: q.height, bitrate: rate, framerate: fps, avc: { format: 'avc' } };
        hardware = Boolean((await VideoEncoder.isConfigSupported({ ...cfg, hardwareAcceleration: 'prefer-hardware' })).supported);
    } catch { hardware = false; }
    if (!(await canEncodeVideo('avc', { width: q.width, height: q.height, bitrate: rate, frameRate: fps }))) {
        issues.push(`Trình duyệt không mã hóa được H.264 ở độ phân giải ${q.label}.`);
    } else if (!hardware) {
        warnings.push('Không phát hiện bộ mã hóa phần cứng, video sẽ được mã hóa bằng CPU nên có thể chậm hơn đáng kể.');
    }
    if (!(await canEncodeAudio('aac'))) issues.push('Trình duyệt không mã hóa được âm thanh AAC cho file MP4.');

    const mem = navigator.deviceMemory;
    if (mem && mem < (quality === '4k' ? 4 : 2)) warnings.push(`Thiết bị có khoảng ${mem} GB RAM, xuất ${q.label} có thể bị chậm hoặc thiếu bộ nhớ.`);
    return { ok: issues.length === 0, issues, warnings, hardware };
}

/** Trộn nhạc nền: âm lượng, lặp, cắt theo độ dài phim, fade in 1,2s / fade out cuối phim. */
async function buildAudio({ url, volume, durationSec }) {
    const sampleRate = 48000;
    const encoded = await (await fetch(url, { credentials: 'same-origin' })).arrayBuffer();
    const ctx = new AudioContext({ sampleRate });
    const decoded = await ctx.decodeAudioData(encoded);
    await ctx.close();
    const offline = new OfflineAudioContext(2, Math.ceil(durationSec * sampleRate), sampleRate);
    const source = offline.createBufferSource();
    source.buffer = decoded;
    source.loop = true;
    const gain = offline.createGain();
    const v = Math.max(0, Math.min(1, volume / 100));
    const fadeOut = Math.min(2.5, durationSec / 4);
    gain.gain.setValueAtTime(0, 0);
    gain.gain.linearRampToValueAtTime(v, 1.2);
    gain.gain.setValueAtTime(v, Math.max(1.2, durationSec - fadeOut));
    gain.gain.linearRampToValueAtTime(0, durationSec);
    source.connect(gain).connect(offline.destination);
    source.start(0);
    return offline.startRendering();
}

function createIframe(url) {
    const iframe = document.createElement('iframe');
    iframe.setAttribute('aria-hidden', 'true');
    iframe.tabIndex = -1;
    iframe.style.cssText = `position:fixed;left:-20000px;top:0;width:${STAGE.width}px;height:${STAGE.height}px;border:0;opacity:0;pointer-events:none`;
    document.body.appendChild(iframe);
    return new Promise((resolve, reject) => {
        iframe.addEventListener('load', () => resolve(iframe), { once: true });
        iframe.addEventListener('error', () => reject(new ExportError('Không mở được trang trình chiếu để xuất video.', 'iframe_failed')), { once: true });
        iframe.src = url;
    });
}

function wrapFileHandle(writable) {
    return new WritableStream({
        write: (chunk) => writable.write({ type: 'write', data: chunk.data, position: chunk.position }),
        close: () => writable.close(),
        abort: () => writable.abort?.(),
    });
}

/**
 * @param {object} o
 * @param {string} o.renderUrl URL trang trình chiếu (cùng origin) đã gắn ?render=1
 * @param {'1080p'|'4k'} o.quality
 * @param {number} [o.fps=30]
 * @param {number} [o.bitrate] mặc định theo gói: 1080p 4 Mbps, 4K 10 Mbps
 * @param {{url: string, volume: number}|null} [o.audio]
 * @param {FileSystemFileHandle|null} [o.fileHandle] có → ghi theo luồng ra đĩa (không giữ cả file trong RAM)
 * @param {(p: {phase: string, frame: number, total: number, percent: number}) => void} [o.onProgress]
 * @param {AbortSignal} [o.signal]
 * @returns {Promise<{blob: Blob|null, bytes: number, frames: number, durationSec: number, timings: object, hardware: boolean}>}
 */
export async function exportSlideshow(o) {
    const q = QUALITIES[o.quality];
    if (!q) throw new ExportError('Chất lượng không hợp lệ.', 'bad_quality');
    const fps = o.fps ?? 30;
    const bitrate = o.bitrate ?? q.bitrate;
    const report = (phase, frame, total) => o.onProgress?.({ phase, frame, total, percent: total ? Math.min(99, Math.round((frame / total) * 100)) : 0 });
    const aborted = () => { if (o.signal?.aborted) throw new DOMException('Đã hủy xuất video.', 'AbortError'); };

    const support = await checkSupport(o.quality, { fps, bitrate });
    if (!support.ok) throw new ExportError(support.issues.join(' '), 'unsupported');

    const t0 = performance.now();
    const timings = { prepareMs: 0, frameMs: 0, finalizeMs: 0 };
    let iframe = null; let compositor = null; let output = null; let extractor = null;
    const prepared = new Map();

    try {
        iframe = await createIframe(o.renderUrl);
        const win = iframe.contentWindow;
        await win.__mayhenRender?.ready;
        if (!win.__mayhenRender) throw new ExportError('Trang trình chiếu chưa ở chế độ xuất video.', 'no_render_mode');
        const render = win.__mayhenRender;
        const doc = iframe.contentDocument;
        const stage = doc.querySelector('[data-ms-public-player]');
        const host = stage.querySelector('[data-ms-slides]');
        const durationSec = render.totalMs / 1000;
        const totalFrames = Math.round(durationSec * fps);
        aborted();

        extractor = createLayerExtractor({ win, doc, stage, host, width: STAGE.width, height: STAGE.height, scale: q.scale, render });
        const canvas = document.createElement('canvas');
        compositor = await createCompositor({ width: STAGE.width, height: STAGE.height, scale: q.scale, canvas });
        compositor.setParticleCanvas(stage.querySelector('[data-ms-particles]'), STAGE.width, STAGE.height);
        compositor.setStageOverlay(await extractor.rasterStageOverlay(), STAGE.width, STAGE.height);

        const target = o.fileHandle ? new StreamTarget(wrapFileHandle(await o.fileHandle.createWritable()), { chunked: true }) : new BufferTarget();
        output = new Output({ format: new Mp4OutputFormat({ fastStart: o.fileHandle ? false : 'in-memory' }), target });
        const videoSource = new CanvasSource(compositor.canvas, {
            codec: 'avc',
            bitrate,
            keyFrameInterval: 2,
            hardwareAcceleration: 'prefer-hardware',
            latencyMode: 'quality',
            ...(o.encoderOverrides ?? {}),
        });
        output.addVideoTrack(videoSource, { frameRate: fps });
        let audioSource = null;
        let audioBuffer = null;
        if (o.audio?.url) {
            audioBuffer = await buildAudio({ url: o.audio.url, volume: o.audio.volume ?? 75, durationSec });
            audioSource = new AudioBufferSource({ codec: 'aac', bitrate: 160_000 });
            output.addAudioTrack(audioSource);
        }
        await output.start();
        if (audioSource && audioBuffer) { await audioSource.add(audioBuffer); audioSource.close(); }

        const timeline = render.timeline;
        const ensure = async (idx) => {
            if (prepared.has(idx)) return prepared.get(idx);
            const s0 = performance.now();
            const tree = await extractor.prepareScene(idx);
            const view = compositor.buildScene(tree);
            timings.prepareMs += performance.now() - s0;
            const entry = { tree, view };
            prepared.set(idx, entry);
            for (const [k, e] of prepared) if (k < idx - 1) { compositor.destroyScene(e.view); prepared.delete(k); }
            return entry;
        };

        const f0 = performance.now();
        for (let i = 0; i < totalFrames; i += 1) {
            aborted();
            const tMs = (i * 1000) / fps;
            let idx = timeline.findIndex((s) => tMs < s.start + s.dur);
            if (idx < 0) idx = timeline.length - 1;
            const local = tMs - timeline[idx].start;
            const need = idx > 0 && local < 1200 ? [idx - 1, idx] : [idx];
            const entries = [];
            for (const k of need) entries.push(await ensure(k));

            await render.seek(tMs, { sync: true });
            const samples = new Map();
            for (const e of entries) for (const node of e.tree.nodes) samples.set(node, extractor.sampleLayer(node));
            for (const e of entries) compositor.updateScene(e.view, samples);
            compositor.render(entries.map((e) => e.view));

            await videoSource.add(i / fps, 1 / fps); // mã hóa trực tiếp VideoFrame từ canvas GPU, có backpressure
            if (i % 6 === 0) { report('render', i, totalFrames); await sleep(0); }
        }
        timings.frameMs = performance.now() - f0;

        report('finalize', totalFrames, totalFrames);
        const z0 = performance.now();
        videoSource.close();
        await output.finalize();
        timings.finalizeMs = performance.now() - z0;
        output = null;

        const bytes = target instanceof BufferTarget ? target.buffer.byteLength : 0;
        const blob = target instanceof BufferTarget ? new Blob([target.buffer], { type: 'video/mp4' }) : null;
        o.onProgress?.({ phase: 'done', frame: totalFrames, total: totalFrames, percent: 100 });
        return { blob, bytes, frames: totalFrames, durationSec, hardware: support.hardware, timings: { ...timings, totalMs: performance.now() - t0, capture: { ...extractor.stats } } };
    } catch (error) {
        try { await output?.cancel?.(); } catch { /* bỏ qua */ }
        throw error;
    } finally {
        for (const e of prepared.values()) compositor?.destroyScene(e.view);
        prepared.clear();
        compositor?.destroy();
        iframe?.remove();
    }
}

export function downloadBlob(blob, fileName) {
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = fileName;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 60_000);
}

/**
 * Dựng MỘT frame (không mã hóa) ra PNG: dùng cho visual regression test so với engine DOM.
 * @param {{renderUrl: string, quality: '1080p'|'4k', times: number[]}} o thời điểm tính bằng ms
 * @returns {Promise<Blob[]>}
 */
export async function renderStills(o) {
    const q = QUALITIES[o.quality];
    const iframe = await createIframe(o.renderUrl);
    const win = iframe.contentWindow;
    await win.__mayhenRender?.ready;
    const render = win.__mayhenRender;
    const doc = iframe.contentDocument;
    const stage = doc.querySelector('[data-ms-public-player]');
    const host = stage.querySelector('[data-ms-slides]');
    const extractor = createLayerExtractor({ win, doc, stage, host, width: STAGE.width, height: STAGE.height, scale: q.scale, render });
    const compositor = await createCompositor({ width: STAGE.width, height: STAGE.height, scale: q.scale, canvas: document.createElement('canvas') });
    compositor.setParticleCanvas(stage.querySelector('[data-ms-particles]'), STAGE.width, STAGE.height);
    compositor.setStageOverlay(await extractor.rasterStageOverlay(), STAGE.width, STAGE.height);
    const out = [];
    const prepared = new Map();
    try {
        for (const tMs of o.times) {
            const tl = render.timeline;
            let idx = tl.findIndex((s) => tMs < s.start + s.dur);
            if (idx < 0) idx = tl.length - 1;
            const need = idx > 0 && tMs - tl[idx].start < 1200 ? [idx - 1, idx] : [idx];
            for (const k of need) {
                if (!prepared.has(k)) { const tree = await extractor.prepareScene(k); prepared.set(k, { tree, view: compositor.buildScene(tree) }); }
            }
            await render.seek(tMs, { sync: true });
            const samples = new Map();
            for (const k of need) for (const n of prepared.get(k).tree.nodes) { const smp = extractor.sampleLayer(n); if (o.hideClass && String(n.el.className).includes(o.hideClass)) smp.alpha = 0;
            if (o.onlyClass) { const cn = String(n.el.className); if (!cn.includes(o.onlyClass) && !cn.includes('mayhen_slideshow_scene') && !/mayhen_slideshow_fx(s|$)/.test(cn)) smp.alpha = 0; }
            if (o.noMaskClass && String(n.el.className).includes(o.noMaskClass)) smp.inset = null; samples.set(n, smp); }
            for (const k of need) compositor.updateScene(prepared.get(k).view, samples);
            compositor.render(need.map((k) => prepared.get(k).view));
            out.push(await new Promise((resolve) => compositor.canvas.toBlob(resolve, 'image/png')));
        }
    } finally {
        for (const e of prepared.values()) compositor.destroyScene(e.view);
        compositor.destroy();
        iframe.remove();
    }
    return out;
}

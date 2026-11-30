import { createHmac, timingSafeEqual } from 'node:crypto';

export const config = {
    port: Number(process.env.PORT || 8787),
    host: process.env.HOST || '0.0.0.0',
    secret: process.env.VIDEO_WORKER_SECRET || '',
    workDir: process.env.WORK_DIR || './data',
    maxConcurrent: Math.max(1, Number(process.env.MAX_CONCURRENT || 1)),
    maxQueue: Math.max(1, Number(process.env.MAX_QUEUE || 50)),
    // Chỉ được phép truy cập các host này (Laravel, kho nhạc/ảnh). Chặn SSRF tới mạng nội bộ khác.
    allowedHosts: (process.env.ALLOWED_HOSTS || 'localhost,127.0.0.1').split(',').map((h) => h.trim().toLowerCase()).filter(Boolean),
    // Font Google mà trang trình chiếu hiện đang dùng.
    assetHosts: (process.env.ASSET_HOSTS || 'fonts.googleapis.com,fonts.gstatic.com').split(',').map((h) => h.trim().toLowerCase()).filter(Boolean),
    maxAudioBytes: Number(process.env.MAX_AUDIO_BYTES || 60 * 1024 * 1024),
    maxFramesHd: Number(process.env.MAX_FRAMES_1080 || 30 * 60 * 10), // 10 phút @30fps
    renderTimeoutMs: Number(process.env.RENDER_TIMEOUT_MS || 90 * 60 * 1000),
    failedRetentionMs: 60 * 60 * 1000,
};

export function hostAllowed(urlString, extra = []) {
    try {
        const u = new URL(urlString);
        if (!['http:', 'https:'].includes(u.protocol)) return false;
        const host = u.hostname.toLowerCase();
        return config.allowedHosts.includes(host) || extra.includes(host);
    } catch {
        return false;
    }
}

export function sign(body, ts, method, path) {
    return `sha256=${createHmac('sha256', config.secret).update(`${ts}.${method}.${path}.${body}`).digest('hex')}`;
}

/** Xác thực chữ ký HMAC + timestamp (±5 phút) của Laravel. */
export function verifyRequest(req, rawBody, pathname) {
    if (!config.secret) return false;
    const ts = String(req.headers['x-worker-timestamp'] || '');
    const given = String(req.headers['x-worker-signature'] || '');
    if (!/^\d+$/.test(ts) || Math.abs(Date.now() / 1000 - Number(ts)) > 300) return false;
    const expected = sign(rawBody, ts, req.method, pathname);
    const a = Buffer.from(expected);
    const b = Buffer.from(given);
    return a.length === b.length && timingSafeEqual(a, b);
}

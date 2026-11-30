/**
 * HTTP client tối giản dựa trên node:http/https (không dùng fetch/undici để tránh lỗi socket trên một số bản Node).
 * Không theo redirect, có timeout và giới hạn dung lượng.
 */
import { createWriteStream } from 'node:fs';
import http from 'node:http';
import https from 'node:https';

const clientFor = (url) => (url.protocol === 'https:' ? https : http);

function open(urlString, { method = 'GET', headers = {}, timeoutMs = 15_000, signal }) {
    const url = new URL(urlString);
    return new Promise((resolve, reject) => {
        const req = clientFor(url).request(url, { method, headers, timeout: timeoutMs, signal }, resolve);
        req.on('timeout', () => req.destroy(new Error('HTTP_TIMEOUT')));
        req.on('error', reject);
        req.end();
    });
}

export async function postJson(urlString, headers, body, timeoutMs = 10_000) {
    const url = new URL(urlString);
    return new Promise((resolve, reject) => {
        const req = clientFor(url).request(url, {
            method: 'POST',
            headers: { ...headers, 'content-type': 'application/json', 'content-length': Buffer.byteLength(body) },
            timeout: timeoutMs,
        }, (res) => {
            res.resume(); // bỏ qua body, giải phóng socket
            res.on('end', () => resolve(res.statusCode));
            res.on('error', reject);
        });
        req.on('timeout', () => req.destroy(new Error('HTTP_TIMEOUT')));
        req.on('error', reject);
        req.end(body);
    });
}

/**
 * Tải về file. `validate(headers)` có thể ném lỗi để từ chối sớm (content-type, content-length...).
 */
export async function downloadToFile(urlString, destPath, { maxBytes, timeoutMs = 60_000, signal, validate } = {}) {
    const res = await open(urlString, { timeoutMs, signal });
    try {
        if (res.statusCode !== 200) throw new Error(`HTTP_${res.statusCode}`);
        validate?.(res.headers);

        await new Promise((resolve, reject) => {
            let received = 0;
            const out = createWriteStream(destPath);
            res.on('data', (chunk) => {
                received += chunk.length;
                if (maxBytes && received > maxBytes) {
                    res.destroy(new Error('DOWNLOAD_TOO_LARGE'));
                }
            });
            res.on('error', (e) => { out.destroy(); reject(e); });
            res.on('aborted', () => { out.destroy(); reject(new Error('HTTP_ABORTED')); });
            out.on('error', reject);
            out.on('finish', resolve);
            res.pipe(out);
        });
    } catch (error) {
        res.destroy();
        throw error;
    }
}

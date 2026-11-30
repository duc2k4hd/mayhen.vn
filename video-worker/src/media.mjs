import { spawn } from 'node:child_process';
import { unlink } from 'node:fs/promises';
import { downloadToFile } from './http.mjs';
import { config, hostAllowed } from './security.mjs';

/** Tải nhạc nền về file tạm (host phải nằm trong allowlist, giới hạn dung lượng & thời gian). */
export async function downloadAudio(url, destPath, signal) {
    if (!hostAllowed(url)) throw new Error('AUDIO_HOST_NOT_ALLOWED');

    await downloadToFile(url, destPath, {
        maxBytes: config.maxAudioBytes,
        timeoutMs: 60_000,
        signal,
        validate: (headers) => {
            if (!/^(audio\/|application\/octet-stream)/i.test(String(headers['content-type'] || ''))) throw new Error('AUDIO_BAD_CONTENT_TYPE');
            if (Number(headers['content-length'] || 0) > config.maxAudioBytes) throw new Error('AUDIO_TOO_LARGE');
        },
    });
    return destPath;
}

export async function safeUnlink(path) {
    await unlink(path).catch(() => {});
}

/** ffprobe: trả về thông tin cần kiểm tra trước khi đánh dấu hoàn thành. */
export function probeVideo(path) {
    return new Promise((resolve, reject) => {
        const p = spawn(process.env.FFPROBE_PATH || 'ffprobe', ['-v', 'error', '-print_format', 'json', '-show_streams', '-show_format', path]);
        let out = '';
        let err = '';
        p.stdout.on('data', (d) => { out += d; });
        p.stderr.on('data', (d) => { err += d; });
        p.on('error', reject);
        p.on('close', (code) => {
            if (code !== 0) return reject(new Error(`ffprobe exit ${code}: ${err.slice(-300)}`));
            try {
                const json = JSON.parse(out);
                const v = json.streams.find((s) => s.codec_type === 'video');
                const a = json.streams.find((s) => s.codec_type === 'audio');
                const [num, den] = String(v?.r_frame_rate || '0/1').split('/').map(Number);
                resolve({
                    video_codec: v?.codec_name ?? null,
                    width: v?.width ?? 0,
                    height: v?.height ?? 0,
                    fps: den ? num / den : 0,
                    pix_fmt: v?.pix_fmt ?? null,
                    audio_codec: a?.codec_name ?? null,
                    duration: Number(json.format?.duration || 0),
                    size: Number(json.format?.size || 0),
                    faststart: null,
                });
            } catch (e) {
                reject(e);
            }
        });
    });
}

/** Kiểm tra faststart: atom `moov` phải đứng trước `mdat` (đọc vài KB đầu file). */
export async function hasFaststart(path) {
    const { open } = await import('node:fs/promises');
    const fh = await open(path, 'r');
    try {
        let offset = 0;
        const header = Buffer.alloc(16);
        for (let i = 0; i < 8; i += 1) {
            const { bytesRead } = await fh.read(header, 0, 16, offset);
            if (bytesRead < 8) return false;
            let size = header.readUInt32BE(0);
            const type = header.toString('latin1', 4, 8);
            if (type === 'moov') return true;
            if (type === 'mdat') return false;
            if (size === 1) size = Number(header.readBigUInt64BE(8));
            if (size < 8) return false;
            offset += size;
        }
        return false;
    } finally {
        await fh.close();
    }
}

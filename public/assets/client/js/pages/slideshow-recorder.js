/**
 * Mây Hẹn — Ghi & tải slide trình chiếu thành video (100% trên trình duyệt).
 *
 * Video được ghi trực tiếp bằng MediaRecorder từ chính khung trình chiếu rồi tải thẳng về máy
 * người dùng bằng Blob URL: KHÔNG upload, KHÔNG lưu file nào trên hosting.
 */

const MIME_CANDIDATES = [
    'video/mp4;codecs=avc1.42E01E,mp4a.40.2',
    'video/mp4',
    'video/webm;codecs=vp9,opus',
    'video/webm;codecs=vp8,opus',
    'video/webm',
];

export function isRecordingSupported() {
    return Boolean(
        navigator.mediaDevices?.getDisplayMedia
        && typeof window.MediaRecorder === 'function'
        && !window.matchMedia('(pointer: coarse)').matches,
    );
}

function pickMimeType() {
    return MIME_CANDIDATES.find((type) => MediaRecorder.isTypeSupported(type)) || '';
}

function safeFileName(title) {
    const base = String(title || 'slide-trinh-chieu')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .replace(/đ/gi, 'd')
        .replace(/[^a-zA-Z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .toLowerCase()
        .slice(0, 60);
    return base || 'slide-trinh-chieu';
}

function formatDuration(ms) {
    const total = Math.round(ms / 1000);
    const m = Math.floor(total / 60);
    const s = total % 60;
    return m > 0 ? `${m} phút ${s} giây` : `${s} giây`;
}

function buildDialog() {
    const root = document.createElement('div');
    root.className = 'mayhen_slideshow_rec_overlay';
    root.setAttribute('role', 'dialog');
    root.setAttribute('aria-modal', 'true');
    root.setAttribute('aria-label', 'Tải slide thành video');
    root.innerHTML = `
        <div class="mayhen_slideshow_rec_card">
            <h2 class="mayhen_slideshow_rec_title">Tải slide thành video</h2>
            <p class="mayhen_slideshow_rec_text" data-rec-text></p>
            <ol class="mayhen_slideshow_rec_steps">
                <li>Bấm <strong>Bắt đầu ghi</strong>, trình duyệt sẽ hiện hộp chọn chia sẻ.</li>
                <li>Chọn thẻ <strong>“Thẻ này / This tab”</strong> rồi bấm Chia sẻ.</li>
                <li>Giữ nguyên thẻ này đến hết phim, video sẽ tự tải về máy.</li>
            </ol>
            <p class="mayhen_slideshow_rec_note">Video được ghi ngay trên máy của bạn và không tải lên máy chủ.</p>
            <p class="mayhen_slideshow_rec_status" data-rec-status hidden></p>
            <div class="mayhen_slideshow_rec_actions">
                <button type="button" class="mayhen_slideshow_rec_btn" data-rec-close>Đóng</button>
                <button type="button" class="mayhen_slideshow_rec_btn mayhen_slideshow_rec_btn--gold" data-rec-start>Bắt đầu ghi</button>
            </div>
        </div>`;
    return root;
}

/**
 * @param {object} options
 * @param {import('./slideshow-engine.js').WeddingSlideshowPlayer} options.player
 * @param {HTMLElement} options.stageEl Khung 16:9 cần ghi.
 * @param {HTMLAudioElement|null} options.audioEl
 * @param {string} options.title
 * @returns {{ open: () => void }}
 */
export function initSlideshowRecorder({ player, stageEl, audioEl, title }) {
    let dialog = null;
    let busy = false;

    const setStatus = (message) => {
        const el = dialog?.querySelector('[data-rec-status]');
        if (!el) return;
        el.hidden = !message;
        el.textContent = message || '';
    };

    const close = () => {
        if (busy) return;
        dialog?.remove();
        dialog = null;
    };

    async function record() {
        const startBtn = dialog.querySelector('[data-rec-start]');
        const closeBtn = dialog.querySelector('[data-rec-close]');
        const totalMs = player.getTotalDurationMs();
        const previousLoop = player.state.loopMode;

        busy = true;
        startBtn.disabled = true;
        closeBtn.disabled = true;

        let displayStream = null;
        let recorder = null;
        let finished = false;
        let guardTimer = null;
        let progressTimer = null;

        const cleanup = () => {
            clearTimeout(guardTimer);
            clearInterval(progressTimer);
            displayStream?.getTracks().forEach((t) => t.stop());
            player.onEnded = null;
            player.state.loopMode = previousLoop;
            stageEl.classList.remove('is-recording');
            player.pause();
            busy = false;
        };

        try {
            displayStream = await navigator.mediaDevices.getDisplayMedia({
                video: { frameRate: 30 },
                audio: false,
                preferCurrentTab: true,
                selfBrowserSurface: 'include',
                surfaceSwitching: 'exclude',
            });

            const videoTrack = displayStream.getVideoTracks()[0];
            const isCurrentTab = videoTrack.getSettings?.().displaySurface === 'browser';

            // Region Capture: chỉ ghi đúng khung trình chiếu, bỏ phần còn lại của trang.
            if (isCurrentTab && window.CropTarget?.fromElement && typeof videoTrack.cropTo === 'function') {
                try {
                    await videoTrack.cropTo(await window.CropTarget.fromElement(stageEl));
                } catch (cropError) {
                    console.warn('Không crop được khung trình chiếu:', cropError);
                }
            }

            const tracks = [...displayStream.getVideoTracks()];
            if (audioEl && player.state.musicUrl) {
                audioEl.muted = false;
                audioEl.currentTime = 0;
                await audioEl.play().catch(() => {});
                const audioStream = audioEl.captureStream?.() || audioEl.mozCaptureStream?.();
                audioStream?.getAudioTracks().forEach((t) => tracks.push(t));
            }

            const mimeType = pickMimeType();
            const chunks = [];
            recorder = new MediaRecorder(new MediaStream(tracks), {
                ...(mimeType ? { mimeType } : {}),
                videoBitsPerSecond: 8_000_000,
            });
            recorder.ondataavailable = (event) => {
                if (event.data?.size > 0) chunks.push(event.data);
            };

            const stopped = new Promise((resolve) => {
                recorder.onstop = resolve;
            });

            const finish = (save) => {
                if (finished) return;
                finished = true;
                if (recorder.state !== 'inactive') recorder.stop();
                stopped.then(() => {
                    cleanup();
                    if (save && chunks.length > 0) {
                        const type = recorder.mimeType || mimeType || 'video/webm';
                        const ext = type.includes('mp4') ? 'mp4' : 'webm';
                        const url = URL.createObjectURL(new Blob(chunks, { type }));
                        const link = document.createElement('a');
                        link.href = url;
                        link.download = `${safeFileName(title)}.${ext}`;
                        document.body.appendChild(link);
                        link.click();
                        link.remove();
                        setTimeout(() => URL.revokeObjectURL(url), 60000);
                        setStatus(`Hoàn tất! Video .${ext} đã được tải về máy của bạn.`);
                    } else {
                        setStatus('Đã dừng ghi, chưa có video nào được tải về.');
                    }
                    closeBtn.disabled = false;
                    startBtn.disabled = false;
                    startBtn.textContent = 'Ghi lại';
                });
            };

            videoTrack.addEventListener('ended', () => finish(false));

            // Ẩn thanh điều khiển và con trỏ khi ghi, phát một lượt từ đầu (không lặp).
            stageEl.classList.add('is-recording');
            dialog.hidden = true;
            player.state.loopMode = false;
            const startedAt = performance.now();
            recorder.start(1000);

            player.onEnded = () => {
                // Giữ thêm một nhịp để cảnh cuối khép màn trọn vẹn rồi mới dừng.
                setTimeout(() => finish(true), 1400);
            };
            player.restart();

            guardTimer = setTimeout(() => finish(true), totalMs + 8000);
            progressTimer = setInterval(() => {
                const pct = Math.min(99, Math.round(((performance.now() - startedAt) / totalMs) * 100));
                setStatus(`Đang ghi video… ${pct}%`);
            }, 500);

            await stopped;
            dialog.hidden = false;
        } catch (error) {
            cleanup();
            const denied = error?.name === 'NotAllowedError';
            setStatus(denied
                ? 'Bạn đã từ chối chia sẻ thẻ trình duyệt nên chưa thể ghi video.'
                : 'Không thể ghi video trên trình duyệt này. Hãy dùng Chrome hoặc Edge bản mới trên máy tính.');
            startBtn.disabled = false;
            closeBtn.disabled = false;
        }
    }

    function open() {
        if (busy || dialog) return;
        dialog = buildDialog();
        const text = dialog.querySelector('[data-rec-text]');
        text.textContent = `Video dài khoảng ${formatDuration(player.getTotalDurationMs())} và được ghi theo thời gian thực.`;
        dialog.querySelector('[data-rec-close]').addEventListener('click', close);
        dialog.querySelector('[data-rec-start]').addEventListener('click', record);
        dialog.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') close();
        });
        stageEl.appendChild(dialog);
        dialog.querySelector('[data-rec-start]').focus();
    }

    return { open };
}

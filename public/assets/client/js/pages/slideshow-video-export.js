/**
 * Mây Hẹn — Hộp thoại "Tải video" của Studio Slide 16:9.
 * Dựng MP4 hoàn toàn ở trình duyệt (PixiJS/WebGL + WebCodecs + Mediabunny). Bộ thư viện (~200 KB) chỉ được nạp
 * lười khi khách bấm "Tạo video". Laravel chỉ cấp quyền theo gói; không upload hay lưu video trên hosting.
 */

function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn, { once: true });
    else fn();
}

ready(() => {
    const modal = document.querySelector('[data-ms-video-modal]');
    if (!modal) return;

    const $ = (sel) => modal.querySelector(sel);
    const el = {
        quality: $('[data-ms-video-quality]'),
        hint: $('[data-ms-video-hint]'),
        warning: $('[data-ms-video-warning]'),
        progress: $('[data-ms-video-progress]'),
        bar: $('[data-ms-video-bar]'),
        status: $('[data-ms-video-status]'),
        error: $('[data-ms-video-error]'),
        upgrade: $('[data-ms-video-upgrade]'),
        start: $('[data-ms-video-start]'),
        cancel: $('[data-ms-video-cancel]'),
        close: $('[data-ms-video-close]'),
    };
    const state = { options: null, quality: null, running: false, controller: null };

    const show = (node, text) => { node.hidden = !text; node.textContent = text || ''; };
    const formatMb = (bytes) => `${(bytes / 1048576).toFixed(1)} MB`;

    function renderChoices() {
        const o = state.options;
        el.quality.innerHTML = '';
        o.qualities.forEach((q) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mayhen_slideshow_studio_video_choice';
            btn.textContent = q.allowed ? q.label : `${q.label} (gói ${q.min_tier === 'pro' ? 'Pro VIP' : 'Plus'})`;
            btn.disabled = !q.allowed || state.running;
            btn.setAttribute('aria-pressed', String(q.value === state.quality));
            if (q.value === state.quality) btn.classList.add('is-active');
            btn.addEventListener('click', () => { state.quality = q.value; renderChoices(); });
            el.quality.appendChild(btn);
        });
        const picked = o.qualities.find((q) => q.value === state.quality);
        el.hint.textContent = picked ? `${picked.label} · ${o.fps} FPS · bitrate mặc định ${picked.bitrate / 1e6} Mbps` : '';
        el.upgrade.hidden = !o.upgrade_url;
        if (o.upgrade_url) {
            el.upgrade.href = o.upgrade_url;
            el.upgrade.textContent = o.tier === 'plus' ? 'Nâng cấp gói Pro VIP để mở khóa video 4K' : 'Nâng cấp gói Plus để tải video';
        }
    }

    async function load() {
        show(el.error, '');
        show(el.warning, '');
        el.progress.hidden = true;
        try {
            const res = await fetch(modal.dataset.optionsUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error('Không tải được thông tin gói dịch vụ. Vui lòng thử lại.');
            state.options = await res.json();
        } catch (e) {
            show(el.error, e.message);
            el.start.disabled = true;
            return;
        }
        const o = state.options;
        state.quality = o.default_quality;
        renderChoices();
        const reasons = {
            plan_required: 'Tải video slide dành cho tài khoản gói Plus trở lên.',
            invitation_expired: 'Link thiệp cưới đã hết hạn nên không thể xuất video. Vui lòng gia hạn thiệp trước.',
            no_slideshow: 'Hãy mở và lưu Slide Trình Chiếu trước khi xuất video.',
        };
        show(el.error, o.can_export ? '' : (reasons[o.reason] || 'Không thể xuất video lúc này.'));
        el.start.disabled = !o.can_export;
    }

    function setRunning(running) {
        state.running = running;
        el.start.hidden = running;
        el.cancel.hidden = !running;
        el.close.disabled = false;
        if (state.options) renderChoices();
    }

    async function start() {
        const o = state.options;
        if (!o?.can_export || state.running) return;
        show(el.error, '');
        show(el.warning, '');

        // Phải mở hộp thoại lưu file NGAY trong thao tác bấm (cần user gesture) → ghi theo luồng ra đĩa, không giữ cả file trong RAM.
        let fileHandle = null;
        if (typeof window.showSaveFilePicker === 'function') {
            try {
                fileHandle = await window.showSaveFilePicker({
                    suggestedName: `${o.file_name}-${state.quality}.mp4`,
                    types: [{ description: 'Video MP4', accept: { 'video/mp4': ['.mp4'] } }],
                });
            } catch (e) {
                if (e?.name === 'AbortError') return; // khách đóng hộp thoại lưu file
                fileHandle = null; // không dùng được → ghi vào bộ nhớ rồi tải xuống
            }
        }

        setRunning(true);
        el.progress.hidden = false;
        el.bar.style.width = '0%';
        el.status.textContent = 'Đang tải bộ dựng video…';

        const controller = new AbortController();
        state.controller = controller;
        try {
            const api = await import(/* @vite-ignore */ modal.dataset.bundleUrl); // nạp lười PixiJS + Mediabunny
            const support = await api.checkSupport(state.quality, { fps: o.fps });
            if (!support.ok) throw new api.ExportError(support.issues.join(' '), 'unsupported');
            if (support.warnings.length) show(el.warning, support.warnings.join(' '));

            const quality = o.qualities.find((q) => q.value === state.quality);
            const result = await api.exportSlideshow({
                renderUrl: o.render_url,
                quality: state.quality,
                fps: o.fps,
                bitrate: quality.bitrate,
                audio: o.audio,
                fileHandle,
                signal: controller.signal,
                onProgress: ({ phase, frame, total, percent }) => {
                    el.bar.style.width = `${percent}%`;
                    el.status.textContent = phase === 'finalize'
                        ? 'Đang đóng gói file MP4…'
                        : `Đang dựng frame ${frame.toLocaleString('vi-VN')}/${total.toLocaleString('vi-VN')} (${percent}%)`;
                },
            });
            el.bar.style.width = '100%';
            if (result.blob) api.downloadBlob(result.blob, `${o.file_name}-${state.quality}.mp4`);
            el.status.textContent = result.blob
                ? `Hoàn tất! Video ${formatMb(result.bytes)} đã được tải xuống thiết bị của bạn.`
                : 'Hoàn tất! Video đã được lưu vào file bạn chọn.';
        } catch (e) {
            el.progress.hidden = true;
            if (e?.name === 'AbortError') show(el.error, 'Đã hủy xuất video.');
            else show(el.error, e?.message || 'Không thể xuất video trên thiết bị này.');
            try { await fileHandle?.remove?.(); } catch { /* file rỗng còn sót: không quan trọng */ }
        } finally {
            state.controller = null;
            setRunning(false);
        }
    }

    const open = () => { modal.hidden = false; load(); el.close.focus(); };
    const close = () => { if (state.running) return; modal.hidden = true; };

    document.querySelectorAll('[data-ms-video-open]').forEach((btn) => btn.addEventListener('click', open));
    el.close.addEventListener('click', close);
    modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) close(); });
    el.start.addEventListener('click', start);
    el.cancel.addEventListener('click', () => { el.status.textContent = 'Đang hủy…'; state.controller?.abort(); });
    window.addEventListener('beforeunload', (e) => { if (state.running) { e.preventDefault(); e.returnValue = ''; } });
});

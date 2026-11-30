/**
 * Mây Hẹn — Hộp thoại "Tải video" của Studio Slide 16:9.
 * Gọi API Laravel (hàng đợi + Video Render Worker), hiển thị tiến trình thật theo số frame đã dựng,
 * cho phép hủy, thử lại và tải lại video đã hoàn thành.
 */

const POLL_MS = 2500;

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
        fps: $('[data-ms-video-fps]'),
        progress: $('[data-ms-video-progress]'),
        bar: $('[data-ms-video-bar]'),
        status: $('[data-ms-video-status]'),
        error: $('[data-ms-video-error]'),
        upgrade: $('[data-ms-video-upgrade]'),
        start: $('[data-ms-video-start]'),
        cancel: $('[data-ms-video-cancel]'),
        retry: $('[data-ms-video-retry]'),
        download: $('[data-ms-video-download]'),
        close: $('[data-ms-video-close]'),
    };
    const baseUrl = modal.dataset.optionsUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const state = { options: null, quality: null, fps: 30, render: null, timer: null };

    const api = async (url, method = 'GET', body = null) => {
        const res = await fetch(url, {
            method,
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: body ? JSON.stringify(body) : undefined,
            credentials: 'same-origin',
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok) {
            const error = new Error(json.message || 'Có lỗi xảy ra, vui lòng thử lại.');
            error.status = res.status;
            throw error;
        }
        return json;
    };

    const showError = (message) => {
        el.error.hidden = !message;
        el.error.textContent = message || '';
    };

    const formatSize = (bytes) => {
        if (!bytes) return '';
        return bytes > 1048576 ? `${(bytes / 1048576).toFixed(1)} MB` : `${Math.round(bytes / 1024)} KB`;
    };

    function renderChoices(container, items, current, onPick) {
        container.innerHTML = '';
        items.forEach((item) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mayhen_slideshow_studio_video_choice';
            btn.textContent = item.label;
            btn.disabled = Boolean(item.disabled);
            btn.setAttribute('aria-pressed', String(item.value === current));
            if (item.value === current) btn.classList.add('is-active');
            btn.addEventListener('click', () => onPick(item.value));
            container.appendChild(btn);
        });
    }

    function renderOptions() {
        const o = state.options;
        const has4k = o.qualities.some((q) => q.value === '4k');
        const has60 = o.fps.includes(60);

        renderChoices(el.quality, [
            { value: '1080p', label: 'Full HD 1080p', disabled: !o.qualities.some((q) => q.value === '1080p') },
            { value: '4k', label: has4k ? '4K Ultra HD' : '4K (gói Pro VIP)', disabled: !has4k },
        ], state.quality, (v) => { state.quality = v; renderOptions(); });

        renderChoices(el.fps, [
            { value: 30, label: '30 FPS', disabled: !o.fps.includes(30) },
            { value: 60, label: has60 ? '60 FPS' : '60 FPS (gói Pro VIP)', disabled: !has60 },
        ], state.fps, (v) => { state.fps = v; renderOptions(); });

        el.upgrade.hidden = !o.upgrade_url;
        if (o.upgrade_url) {
            el.upgrade.href = o.upgrade_url;
            el.upgrade.textContent = o.qualities.length === 0 ? 'Nâng cấp gói Plus để tải video' : 'Nâng cấp gói Pro VIP để mở khóa 4K và 60 FPS';
        }
    }

    function renderRender(render) {
        state.render = render;
        const active = ['queued', 'rendering', 'encoding'].includes(render.status);
        const done = render.status === 'completed' && render.downloadable;

        el.progress.hidden = !(active || done);
        el.bar.style.width = `${render.progress}%`;
        const phaseText = {
            queued: 'Đang xếp hàng chờ dựng video…',
            rendering: `Đang dựng frame ${render.progress_frame.toLocaleString('vi-VN')}/${render.total_frames.toLocaleString('vi-VN')} (${render.progress}%)`,
            encoding: 'Đang nén video MP4 và kiểm tra chất lượng…',
        };
        el.status.textContent = done
            ? `Video ${render.quality_label} · ${render.fps} FPS đã sẵn sàng${render.file_size ? ` (${formatSize(render.file_size)})` : ''}.`
            : (phaseText[render.status] || '');

        const failed = render.status === 'failed';
        const cancelled = render.status === 'cancelled';
        showError(failed ? render.error : (cancelled ? 'Đã hủy dựng video.' : ''));

        el.start.hidden = active || done;
        el.start.textContent = 'Tạo video';
        el.cancel.hidden = !active;
        el.retry.hidden = !(failed || cancelled);
        el.download.hidden = !done;
        if (done) el.download.href = render.download_url;
        modal.querySelector('[data-ms-video-quality-wrap]').hidden = active;
        modal.querySelector('[data-ms-video-fps-wrap]').hidden = active;

        clearTimeout(state.timer);
        if (active) state.timer = setTimeout(poll, POLL_MS);
    }

    async function poll() {
        if (!state.render || modal.hidden) return;
        try {
            const { render } = await api(`${baseUrl}/${state.render.id}`);
            renderRender(render);
        } catch (e) {
            state.timer = setTimeout(poll, POLL_MS * 2);
        }
    }

    async function load() {
        showError('');
        try {
            state.options = await api(baseUrl);
        } catch (e) {
            showError(e.message);
            return;
        }
        const o = state.options;
        if (!o.enabled) {
            showError('Tính năng xuất video đang tạm bảo trì. Vui lòng thử lại sau.');
            el.start.disabled = true;
        } else {
            el.start.disabled = o.qualities.length === 0;
        }
        state.quality = o.qualities.some((q) => q.value === '1080p') ? '1080p' : (o.qualities[0]?.value ?? '1080p');
        state.fps = 30;
        renderOptions();

        // Nếu đang có video đang dựng / vừa xong thì hiển thị luôn.
        const latest = o.recent.find((r) => ['queued', 'rendering', 'encoding'].includes(r.status)) || o.recent.find((r) => r.downloadable);
        if (latest) renderRender(latest);
        else {
            el.progress.hidden = true;
            el.download.hidden = true;
            el.cancel.hidden = true;
            el.retry.hidden = true;
            el.start.hidden = false;
        }
    }

    async function create() {
        showError('');
        el.start.disabled = true;
        try {
            const { render, cached } = await api(baseUrl, 'POST', { quality: state.quality, fps: state.fps });
            renderRender(render);
            if (cached) el.status.textContent = `${el.status.textContent} (dùng lại video đã tạo, không cần dựng lại)`;
        } catch (e) {
            showError(e.message);
        } finally {
            el.start.disabled = false;
        }
    }

    const open = () => { modal.hidden = false; load(); el.close.focus(); };
    const close = () => { modal.hidden = true; clearTimeout(state.timer); };

    document.querySelectorAll('[data-ms-video-open]').forEach((btn) => btn.addEventListener('click', open));
    el.close.addEventListener('click', close);
    modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) close(); });
    el.start.addEventListener('click', create);
    el.cancel.addEventListener('click', async () => {
        try { renderRender((await api(`${baseUrl}/${state.render.id}/huy`, 'POST')).render); } catch (e) { showError(e.message); }
    });
    el.retry.addEventListener('click', async () => {
        showError('');
        try { renderRender((await api(`${baseUrl}/${state.render.id}/thu-lai`, 'POST')).render); } catch (e) { showError(e.message); }
    });
});

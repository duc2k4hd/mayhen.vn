(() => {
    const fileInput = document.querySelector('[data-mvmusic-files]');
    const previewBox = document.querySelector('[data-mvmusic-file-preview]');
    const durationsWrap = document.querySelector('[data-mvmusic-durations]');

    const fmtSec = (s) => {
        const sec = Math.max(0, Math.round(Number(s) || 0));
        const h = Math.floor(sec / 3600);
        const m = Math.floor((sec % 3600) / 60);
        const r = sec % 60;
        if (h > 0) return `${h}:${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`;
        return `${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`;
    };

    const probeFileDuration = (file) => new Promise((resolve) => {
        try {
            const url = URL.createObjectURL(file);
            // Dùng <video> để đọc chuẩn thời lượng cả MP3, M4A lẫn MP4 container
            const media = document.createElement('video');
            media.preload = 'metadata';
            const done = (val) => {
                URL.revokeObjectURL(url);
                resolve(Number.isFinite(val) && val > 2 ? Math.round(val) : 240);
            };
            media.addEventListener('loadedmetadata', () => done(media.duration), { once: true });
            media.addEventListener('error', () => done(240), { once: true });
            media.src = url;
        } catch {
            resolve(240);
        }
    });

    if (fileInput && previewBox && durationsWrap) {
        fileInput.addEventListener('change', async () => {
            const files = Array.from(fileInput.files || []);
            durationsWrap.innerHTML = '';
            previewBox.innerHTML = '';
            if (!files.length) {
                previewBox.hidden = true;
                return;
            }
            previewBox.hidden = false;
            previewBox.textContent = `Đang đọc thời lượng của ${files.length} tệp nhạc...`;

            const durs = await Promise.all(files.map(probeFileDuration));
            let totalSec = 0;
            previewBox.innerHTML = '';

            files.forEach((f, idx) => {
                const d = durs[idx] || 240;
                totalSec += d;
                const hid = document.createElement('input');
                hid.type = 'hidden';
                hid.name = `durations[${idx}]`;
                hid.value = String(d);
                durationsWrap.appendChild(hid);

                const line = document.createElement('div');
                const mb = (f.size / (1024 * 1024)).toFixed(1);
                line.textContent = `🎵 ${f.name} (${mb} MB • ${fmtSec(d)})`;
                previewBox.appendChild(line);
            });

            const summary = document.createElement('strong');
            summary.textContent = `Tổng ${files.length} bài • Thời lượng ước tính: ${fmtSec(totalSec)}`;
            previewBox.prepend(summary);
        });
    }

    // Inline Audio Preview Player in Admin Table
    const playerBar = document.querySelector('[data-mvmusic-player-bar]');
    const playerTitle = document.querySelector('[data-mvmusic-player-title]');
    const playerAudio = document.querySelector('[data-mvmusic-player-audio]');
    const playerClose = document.querySelector('[data-mvmusic-player-close]');

    document.querySelectorAll('[data-mvmusic-preview-url]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const url = btn.dataset.mvmusicPreviewUrl || '';
            const title = btn.dataset.mvmusicPreviewTitle || 'Nghe thử nhạc DJ';
            if (!url || !playerBar || !playerAudio) return;
            if (playerTitle) playerTitle.textContent = `🎧 Đang nghe thử: ${title}`;
            playerBar.hidden = false;
            playerAudio.src = url;
            playerAudio.play().catch(() => {});
        });
    });

    playerClose?.addEventListener('click', () => {
        if (playerAudio) {
            playerAudio.pause();
            playerAudio.removeAttribute('src');
        }
        if (playerBar) playerBar.hidden = true;
    });

    // Inline Edit Modal (hỗ trợ thay file .mp3 / .m4a / .mp4 lưu thẳng vào kho Private Storage)
    const modal = document.querySelector('[data-mvmusic-edit-modal]');
    const form = document.querySelector('[data-mvmusic-edit-form]');
    const closeBtn = document.querySelector('[data-mvmusic-edit-close]');
    const replaceInput = form?.querySelector('[data-mvmusic-replace-file]');
    const replacePreview = form?.querySelector('[data-mvmusic-replace-preview]');
    const replaceDurHidden = form?.querySelector('[data-mvmusic-replace-dur]');

    const closeModal = () => {
        if (modal) modal.hidden = true;
    };

    replaceInput?.addEventListener('change', async () => {
        const f = replaceInput.files?.[0] || null;
        if (!f) {
            if (replacePreview) {
                replacePreview.hidden = true;
                replacePreview.textContent = '';
            }
            if (replaceDurHidden) replaceDurHidden.value = '';
            return;
        }
        if (replacePreview) {
            replacePreview.hidden = false;
            replacePreview.textContent = `Đang đọc thời lượng tệp "${f.name}"...`;
        }
        const dur = await probeFileDuration(f);
        const mb = (f.size / (1024 * 1024)).toFixed(1);
        if (replaceDurHidden) replaceDurHidden.value = String(dur);
        const durInput = form?.querySelector('[name="duration_input"]');
        if (durInput) durInput.value = fmtSec(dur);
        if (replacePreview) {
            replacePreview.textContent = `🔒 File thay thế: ${f.name} (${mb} MB • ${fmtSec(dur)}) — sẽ thay thế file cũ trong kho Private Storage`;
        }
    });

    document.querySelectorAll('[data-mvmusic-edit-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!modal || !form) return;
            form.action = btn.dataset.updateUrl || '';
            const setVal = (sel, v) => {
                const el = form.querySelector(sel);
                if (el) el.value = v ?? '';
            };
            setVal('[name="title"]', btn.dataset.title || '');
            setVal('[name="artist"]', btn.dataset.artist || '');
            setVal('[name="category"]', btn.dataset.category || 'dj_party');
            setVal('[name="duration_input"]', btn.dataset.duration || '03:30');
            setVal('[name="bpm"]', btn.dataset.bpm || '124');
            setVal('[name="sort_order"]', btn.dataset.sortOrder || '1');
            if (replaceInput) replaceInput.value = '';
            if (replaceDurHidden) replaceDurHidden.value = '';
            if (replacePreview) {
                replacePreview.hidden = true;
                replacePreview.textContent = '';
            }

            const urlField = form.querySelector('[data-mvmusic-edit-url-wrap]');
            const isUpload = btn.dataset.sourceType === 'upload';
            if (urlField) urlField.hidden = isUpload;
            if (!isUpload) setVal('[name="external_url"]', btn.dataset.externalUrl || '');

            modal.hidden = false;
        });
    });

    closeBtn?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
})();

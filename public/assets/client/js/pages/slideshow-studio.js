/**
 * Mây Hẹn — Studio Biên Tập 15 Phân Cảnh "Định Mệnh Có Em" 16:9 (Pure Vanilla ES Module)
 * Kéo trực tiếp từng ảnh trong khung để căn khuôn mặt, chọn ảnh 1 chạm, sửa chữ từng phân cảnh, xem thử chuyển động phim.
 */

import { WeddingSlideshowPlayer } from './slideshow-engine.js';

const FALLBACK_PHOTO = '/assets/client/images/hero-default.webp';

function slotKeys(slot) {
    if (slot === 2) return { url: 'photo_url_2', fx: 'photo2_focus_x', fy: 'photo2_focus_y' };
    if (slot === 3) return { url: 'photo_url_3', fx: 'photo3_focus_x', fy: 'photo3_focus_y' };
    if (slot === 4) return { url: 'photo_url_4', fx: 'photo4_focus_x', fy: 'photo4_focus_y' };
    if (slot === 5) return { url: 'photo_url_5', fx: 'photo5_focus_x', fy: 'photo5_focus_y' };
    if (slot === 6) return { url: 'photo_url_6', fx: 'photo6_focus_x', fy: 'photo6_focus_y' };
    return { url: 'photo_url', fx: 'photo_focus_x', fy: 'photo_focus_y' };
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-ms-studio]');
    if (!root) return;

    const payloadEl = document.getElementById('mayhen_slideshow_studio_data');
    if (!payloadEl) return;

    const data = JSON.parse(payloadEl.textContent || '{}');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || data.csrf || '';

    const slidePosStorageKey = `mayhen_slideshow_studio_pos_${data.invitation_id || '0'}`;
    const initialTemplateKey = data.slideshow?.template_key || 'dinh-menh-co-em';
    const initialSlides = Array.isArray(data.slideshow?.slides_json) ? data.slideshow.slides_json : [];

    let restoredSlideIdx = 0;
    try {
        const rawPos = sessionStorage.getItem(slidePosStorageKey);
        if (rawPos) {
            const parsedPos = JSON.parse(rawPos);
            const idx = Number(parsedPos?.idx);
            if (parsedPos?.templateKey === initialTemplateKey && Number.isInteger(idx) && idx >= 0 && idx < initialSlides.length) {
                restoredSlideIdx = idx;
            }
        }
    } catch {
        restoredSlideIdx = 0;
    }

    function persistCurrentSlidePos() {
        try {
            sessionStorage.setItem(slidePosStorageKey, JSON.stringify({
                templateKey: state.templateKey,
                idx: state.selectedSlideIdx,
            }));
        } catch {
            // Ignore storage quota errors
        }
    }

    const state = {
        templateKey: initialTemplateKey,
        title: data.slideshow?.title || '',
        isPublished: data.slideshow?.is_published !== false,
        musicUrl: data.slideshow?.music_url || '',
        musicVolume: Number(data.slideshow?.music_volume ?? 75),
        loopMode: data.slideshow?.loop_mode !== false,
        slideDurationMs: Number(data.slideshow?.slide_duration_ms || 11000),
        themeConfig: Object.assign({ particle_style: 'subtle_dust' }, data.slideshow?.theme_config || {}),
        slides: initialSlides,
        selectedSlideIdx: restoredSlideIdx,
        activePhotoSlot: 1,
        selectedTarget: { type: 'photo', value: 1 },
        previewMode: false,
        photos: Array.isArray(data.invitation_photos) ? data.invitation_photos : [],
    };

    const FIELD_DEFAULT_LABELS = {
        eyebrow: 'Dòng chữ phụ phía trên',
        title: 'Tiêu đề chính / Tên',
        subtitle: 'Tiêu đề phụ',
        body: 'Nội dung lời nhắn',
        date_text: 'Ngày cưới / Nhãn thời gian',
    };

    const SCENE_FIELD_LABELS = {
        intro_split: { title: 'Tên Chú Rể', subtitle: 'Tên Cô Dâu' },
        dkbd_01_happy_wedding: { eyebrow: 'Dòng tiêu đề trên cùng', title: 'Tên bên trái', subtitle: 'Tên bên phải' },
        dkbd_05_wedding_date: { eyebrow: 'Tên Chú Rể', title: 'Ngày cưới nổi bật', subtitle: 'Tên Cô Dâu' },
        dkbd_16_three_digits: { eyebrow: 'Số cột 1 (Ngày)', title: 'Số cột 2 (Tháng)', subtitle: 'Số cột 3 (Năm)' },
        dkbd_20_story_grid: { eyebrow: 'Năm bắt đầu (trái)', title: 'Tiêu đề chính giữa', subtitle: 'Năm kết thúc (phải)' },
        sg_01_song_hy: { eyebrow: 'Nhãn nhỏ', title: 'Tên Cô Dâu', subtitle: 'Tên Chú Rể', date_text: 'Ngày cưới' },
        sg_06_album_date: { eyebrow: '3 số ngày cưới (VD: 14|02|26)', title: 'Tiêu đề giữa album' },
        sg_16_ending_gradient: { eyebrow: 'Nhãn nhỏ', title: 'Tên Cô Dâu', subtitle: 'Tên Chú Rể', date_text: 'Ngày cưới' },
        vinyl_record: { eyebrow: 'Chữ chạy vòng quanh đĩa than', title: 'Tiêu đề bên trái' },
    };

    function getFieldLabel(sceneType, field) {
        return SCENE_FIELD_LABELS[sceneType]?.[field] || FIELD_DEFAULT_LABELS[field] || field;
    }

    const stageBoxEl = root.querySelector('[data-ms-stage-box]');
    const stageEl = root.querySelector('[data-ms-preview-stage]');
    const slideListEl = root.querySelector('[data-ms-slide-list]');
    const slotButtonsEl = root.querySelector('[data-ms-slot-buttons]');
    const photoGridEl = root.querySelector('[data-ms-photo-grid]');
    const sceneBadgeEl = root.querySelector('[data-ms-scene-badge]');
    const previewToggleBtns = root.querySelectorAll('[data-ms-toggle-preview]');
    const saveBtn = root.querySelector('[data-ms-save]');
    const toastEl = document.querySelector('[data-ms-toast]');

    // =========================================================================
    // AUTO-SAVE + UNSAVED CHANGES GUARD
    // =========================================================================
    let hasUnsavedChanges = false;
    let isSaving = false;
    let pendingResave = false;
    let autoSaveTimer = null;
    let savedResetTimer = null;

    function updateSaveBtnUi(mode) {
        if (!saveBtn) return;
        clearTimeout(savedResetTimer);
        if (mode === 'saving') {
            saveBtn.textContent = 'Đang lưu...';
            saveBtn.dataset.saveState = 'saving';
        } else if (mode === 'saved') {
            saveBtn.textContent = '✓ Đã lưu';
            saveBtn.dataset.saveState = 'saved';
            savedResetTimer = setTimeout(() => {
                if (!hasUnsavedChanges && !isSaving) {
                    saveBtn.textContent = 'Lưu Slide';
                    saveBtn.dataset.saveState = 'idle';
                }
            }, 2200);
        } else if (mode === 'error') {
            saveBtn.textContent = '⚠ Lưu lại';
            saveBtn.dataset.saveState = 'error';
        } else if (mode === 'dirty') {
            saveBtn.textContent = '● Lưu Slide';
            saveBtn.dataset.saveState = 'dirty';
        } else {
            saveBtn.textContent = 'Lưu Slide';
            saveBtn.dataset.saveState = 'idle';
        }
    }

    async function saveSlideshow({ manual = false } = {}) {
        clearTimeout(autoSaveTimer);
        if (isSaving) {
            pendingResave = true;
            return;
        }
        isSaving = true;
        updateSaveBtnUi('saving');
        try {
            const res = await fetch(data.save_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                body: JSON.stringify({
                    template_key: state.templateKey,
                    title: state.title,
                    is_published: state.isPublished,
                    music_url: state.musicUrl,
                    music_volume: state.musicVolume,
                    loop_mode: state.loopMode,
                    slide_duration_ms: state.slideDurationMs,
                    transition_style: 'editorial',
                    theme_config: state.themeConfig,
                    slides: state.slides,
                }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                hasUnsavedChanges = true;
                updateSaveBtnUi('error');
                showToast(json.message || 'Chưa thể tự lưu — vui lòng bấm "Lưu Slide" để thử lại!');
                return;
            }
            if (pendingResave) {
                pendingResave = false;
                isSaving = false;
                saveSlideshow({ manual });
                return;
            }
            hasUnsavedChanges = false;
            updateSaveBtnUi('saved');
            if (manual) {
                showToast('Đã lưu Slide Trình Chiếu 16:9 thành công!');
            }
        } catch {
            hasUnsavedChanges = true;
            updateSaveBtnUi('error');
            showToast('Mất kết nối — thay đổi chưa được lưu, vui lòng bấm "Lưu Slide"!');
        } finally {
            isSaving = false;
        }
    }

    function markDirtyAndAutoSave(delayMs = 250) {
        hasUnsavedChanges = true;
        if (!isSaving) updateSaveBtnUi('dirty');
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(() => {
            saveSlideshow({ manual: false });
        }, delayMs);
    }

    window.addEventListener('beforeunload', (e) => {
        if (hasUnsavedChanges || isSaving) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    root.querySelector('.mayhen_slideshow_studio_back')?.addEventListener('click', (e) => {
        if (hasUnsavedChanges || isSaving) {
            const ok = confirm('Có thay đổi chưa được lưu xong lên hệ thống. Bạn vẫn muốn rời khỏi trang?');
            if (!ok) e.preventDefault();
        }
    });

    let toastTimer = null;
    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2500);
    }

    function currentSlide() {
        if (!state.slides[state.selectedSlideIdx]) state.selectedSlideIdx = 0;
        return state.slides[state.selectedSlideIdx];
    }

    const player = new WeddingSlideshowPlayer(stageEl, {
        controlsRoot: stageBoxEl || stageEl,
        embedded: true,
        interactive: true,
        autoplay: false,
        loopMode: state.loopMode,
        defaultDurationMs: state.slideDurationMs,
        musicUrl: state.musicUrl,
        musicVolume: state.musicVolume,
        themeConfig: state.themeConfig,
        slides: state.slides,
        onSlideChange: (activeIdx) => {
            const enabledSlides = state.slides.filter((s) => s.enabled !== false);
            const matched = enabledSlides[activeIdx];
            if (matched) {
                const realIdx = state.slides.findIndex((s) => s.id === matched.id);
                if (realIdx >= 0 && realIdx !== state.selectedSlideIdx) {
                    state.selectedSlideIdx = realIdx;
                    state.activePhotoSlot = 1;
                    state.selectedTarget = { type: 'photo', value: 1 };
                    persistCurrentSlidePos();
                    renderSlideList();
                    renderInspector();
                }
            }
            syncEditableFieldsAndHighlight();
        },
    });

    function syncPlayer(jumpToSelected = true) {
        player.updateConfig({
            loopMode: state.loopMode,
            defaultDurationMs: state.slideDurationMs,
            musicUrl: state.musicUrl,
            musicVolume: state.musicVolume,
            themeConfig: state.themeConfig,
            slides: state.slides,
        }, false);

        if (jumpToSelected) {
            const s = currentSlide();
            const enabledSlides = state.slides.filter((item) => item.enabled !== false);
            const activeIdx = s ? enabledSlides.findIndex((item) => item.id === s.id) : 0;
            player.goTo(Math.max(0, activeIdx), false);
        }

        if (!state.previewMode) {
            player.pause();
        }
        persistCurrentSlidePos();
        syncEditableFieldsAndHighlight();
    }

    let editBadgeEl = stageEl.querySelector('.mayhen_slideshow_edit_badge');
    if (!editBadgeEl) {
        editBadgeEl = document.createElement('div');
        editBadgeEl.className = 'mayhen_slideshow_edit_badge';
        stageEl.appendChild(editBadgeEl);
    }

    function positionEditBadge(targetEl, labelText) {
        if (!editBadgeEl || !targetEl || !labelText || state.previewMode) {
            editBadgeEl?.classList.remove('is-visible');
            return;
        }
        const stageRect = stageEl.getBoundingClientRect();
        const elRect = targetEl.getBoundingClientRect();
        if (!stageRect.width || !elRect.width) {
            editBadgeEl.classList.remove('is-visible');
            return;
        }
        editBadgeEl.textContent = labelText;
        editBadgeEl.classList.add('is-visible');
        const left = Math.max(6, Math.min(stageRect.width - 140, elRect.left - stageRect.left + 4));
        const topAbove = elRect.top - stageRect.top - 26;
        const top = topAbove >= 6 ? topAbove : Math.min(stageRect.height - 28, Math.max(6, elRect.top - stageRect.top + 6));
        editBadgeEl.style.left = `${Math.round(left)}px`;
        editBadgeEl.style.top = `${Math.round(top)}px`;
    }

    function applyStageHighlight() {
        stageEl.querySelectorAll('.is-edit-selected').forEach((el) => {
            el.classList.remove('is-edit-selected');
        });
        root.querySelectorAll('[data-scene-field-wrap]').forEach((w) => w.classList.remove('is-field-active'));
        editBadgeEl?.classList.remove('is-visible');

        if (state.previewMode) return;
        const activeSceneEl = stageEl.querySelector('.mayhen_slideshow_scene.is-active');
        if (!activeSceneEl) return;

        const s = currentSlide();
        const sceneType = s?.scene_type || '';
        const target = state.selectedTarget;
        if (!target) return;

        if (target.type === 'photo') {
            const photoEl = activeSceneEl.querySelector(`.mayhen_slideshow_photo_box[data-photo-slot="${target.value}"]`);
            if (photoEl) {
                photoEl.classList.add('is-edit-selected');
                positionEditBadge(photoEl, `Ảnh ${target.value}`);
            }
        } else if (target.type === 'field') {
            const fieldEls = activeSceneEl.querySelectorAll(`[data-edit-field="${target.value}"]`);
            const badgeText = getFieldLabel(sceneType, target.value);
            fieldEls.forEach((el) => {
                el.classList.add('is-edit-selected');
            });
            if (fieldEls[0]) {
                positionEditBadge(fieldEls[0], badgeText);
            }
            const wrap = root.querySelector(`[data-scene-field-wrap="${target.value}"]`);
            if (wrap && !wrap.hidden) {
                wrap.classList.add('is-field-active');
            }
        }
    }

    function syncEditableFieldsAndHighlight() {
        const activeSceneEl = stageEl.querySelector('.mayhen_slideshow_scene.is-active');
        const s = currentSlide();
        const sceneType = s?.scene_type || '';
        const presentFields = new Set();

        if (activeSceneEl) {
            activeSceneEl.querySelectorAll('[data-edit-field]').forEach((el) => {
                if (el.dataset.editField) presentFields.add(el.dataset.editField);
            });
        }

        ['eyebrow', 'title', 'subtitle', 'body', 'date_text'].forEach((field) => {
            const wrap = root.querySelector(`[data-scene-field-wrap="${field}"]`);
            const labelEl = root.querySelector(`[data-scene-field-label="${field}"]`);
            if (wrap) wrap.hidden = !presentFields.has(field);
            if (labelEl) labelEl.textContent = getFieldLabel(sceneType, field);
        });

        const emptyNote = root.querySelector('[data-ms-no-text-note]');
        if (emptyNote) emptyNote.hidden = presentFields.size > 0;

        applyStageHighlight();
    }

    function renderSlideList() {
        if (!slideListEl) return;
        slideListEl.innerHTML = state.slides.map((s, idx) => {
            const thumb = s.photo_url || FALLBACK_PHOTO;
            const selected = idx === state.selectedSlideIdx ? 'is-selected' : '';
            const disabled = s.enabled === false ? 'is-disabled' : '';
            const sec = ((Number(s.duration_ms) || 11000) / 1000).toFixed(0);
            const pCount = Number(s.photo_count || 1);
            return `
                <div class="mayhen_slideshow_studio_slide_item ${selected} ${disabled}" data-slide-idx="${idx}">
                    <div class="mayhen_slideshow_studio_slide_row">
                        <img class="mayhen_slideshow_studio_slide_thumb" src="${thumb}" alt="" onerror="this.src='${FALLBACK_PHOTO}'">
                        <div class="mayhen_slideshow_studio_slide_meta">
                            <span class="mayhen_slideshow_studio_slide_name">${(s.label || `Cảnh ${idx + 1}`).replace(/</g, '&lt;')}</span>
                            <span class="mayhen_slideshow_studio_slide_sub">${sec}s &bull; ${pCount} ảnh &bull; ${s.enabled === false ? 'Đang ẩn' : 'Hiện'}</span>
                        </div>
                    </div>
                    <div class="mayhen_slideshow_studio_slide_tools">
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="up" data-idx="${idx}" title="Lên">↑</button>
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="down" data-idx="${idx}" title="Xuống">↓</button>
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="toggle" data-idx="${idx}">${s.enabled === false ? 'Hiện cảnh' : 'Ẩn cảnh'}</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderInspector() {
        const s = currentSlide();
        if (!s) return;

        const photoCount = Math.max(1, Math.min(6, Number(s.photo_count || 1)));
        if (state.activePhotoSlot > photoCount) state.activePhotoSlot = 1;

        const countTitle = root.querySelector('[data-ms-scene-count-title]');
        if (countTitle) countTitle.textContent = `${state.slides.length} Phân Cảnh Phim`;

        root.querySelectorAll('[data-template-pick]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.templatePick === state.templateKey);
        });

        if (sceneBadgeEl) {
            sceneBadgeEl.textContent = s.label || `Cảnh ${state.selectedSlideIdx + 1} / ${state.slides.length}`;
        }

        if (slotButtonsEl) {
            slotButtonsEl.innerHTML = Array.from({ length: photoCount }, (_, i) => {
                const slot = i + 1;
                const active = slot === state.activePhotoSlot ? 'is-active' : '';
                return `<button type="button" class="mayhen_slideshow_studio_preset_btn ${active}" data-pick-slot="${slot}">Ảnh ${slot}</button>`;
            }).join('');
        }

        const keys = slotKeys(state.activePhotoSlot);
        const activePhotoUrl = s[keys.url] || '';
        if (photoGridEl) {
            photoGridEl.innerHTML = state.photos.map((url) => `
                <button type="button" class="mayhen_slideshow_studio_photo_pick ${url === activePhotoUrl ? 'is-selected' : ''}" data-pick-photo="${url}">
                    <img src="${url}" alt="" onerror="this.src='${FALLBACK_PHOTO}'">
                </button>
            `).join('');
        }

        ['eyebrow', 'title', 'subtitle', 'body', 'date_text'].forEach((field) => {
            const input = root.querySelector(`[data-scene-field="${field}"]`);
            if (input) input.value = s[field] ?? '';
        });

        root.querySelectorAll('[data-dur-preset]').forEach((btn) => {
            btn.classList.toggle('is-active', Number(btn.dataset.durPreset) === Number(s.duration_ms || 11000));
        });

        const setG = (sel, val) => {
            const el = root.querySelector(sel);
            if (!el) return;
            if (el.type === 'checkbox') el.checked = Boolean(val);
            else el.value = val ?? '';
        };
        setG('[data-global="title"]', state.title);
        setG('[data-global="music_url"]', state.musicUrl);
        setG('[data-global="loop_mode"]', state.loopMode);
        setG('[data-global="is_published"]', state.isPublished);
        setG('[data-theme="subtle_dust"]', state.themeConfig.particle_style !== 'none');
    }

    function renderAll() {
        renderSlideList();
        renderInspector();
        syncPlayer(true);
    }

    // =========================================================================
    // DIRECT PHOTO PANNING & 2-WAY ELEMENT SELECTION ON THE 16:9 STAGE
    // =========================================================================
    let panOp = null;

    // Click directly on any text element inside the 16:9 slide -> highlight & focus matching input!
    stageEl.addEventListener('click', (e) => {
        if (state.previewMode) return;
        const textEl = e.target.closest('[data-edit-field]');
        if (!textEl) return;
        const field = textEl.dataset.editField;
        if (!field) return;

        e.stopPropagation();
        state.selectedTarget = { type: 'field', value: field };
        setInspectorTab('scene');
        if (window.innerWidth <= 1024) {
            setMobilePanel('text');
        }
        syncEditableFieldsAndHighlight();

        const input = root.querySelector(`[data-scene-field="${field}"]`);
        if (input) {
            input.scrollIntoView({ behavior: 'smooth', block: 'center' });
            input.focus({ preventScroll: true });
        }
    });

    stageEl.addEventListener('pointerdown', (e) => {
        if (state.previewMode) return;
        if (e.target.closest('[data-edit-field]')) return;
        const box = e.target.closest('.mayhen_slideshow_photo_box[data-photo-slot]');
        if (!box) return;
        const slot = Number(box.dataset.photoSlot || 1);
        const s = currentSlide();
        const img = box.querySelector('.mayhen_slideshow_photo_img');
        if (!s || !img) return;

        state.activePhotoSlot = slot;
        state.selectedTarget = { type: 'photo', value: slot };
        setInspectorTab('scene');
        renderInspector();
        applyStageHighlight();

        const keys = slotKeys(slot);
        const rect = box.getBoundingClientRect();
        box.classList.add('is-panning');
        panOp = {
            box,
            img,
            slide: s,
            keys,
            rect,
            startX: e.clientX,
            startY: e.clientY,
            origX: Number(s[keys.fx] ?? 50),
            origY: Number(s[keys.fy] ?? 28),
        };
        box.setPointerCapture?.(e.pointerId);
        e.preventDefault();
    });

    window.addEventListener('pointermove', (e) => {
        if (!panOp) return;
        const dx = ((e.clientX - panOp.startX) / Math.max(80, panOp.rect.width)) * 100;
        const dy = ((e.clientY - panOp.startY) / Math.max(80, panOp.rect.height)) * 100;
        const nx = Math.max(0, Math.min(100, Math.round(panOp.origX - dx * 1.35)));
        const ny = Math.max(0, Math.min(100, Math.round(panOp.origY - dy * 1.35)));
        panOp.slide[panOp.keys.fx] = nx;
        panOp.slide[panOp.keys.fy] = ny;
        panOp.img.style.objectPosition = `${nx}% ${ny}%`;
    });

    window.addEventListener('pointerup', () => {
        if (!panOp) return;
        const moved = panOp.slide[panOp.keys.fx] !== panOp.origX || panOp.slide[panOp.keys.fy] !== panOp.origY;
        panOp.box.classList.remove('is-panning');
        panOp = null;
        if (moved) markDirtyAndAutoSave(350);
    });

    // Tabs (Desktop right panel)
    function setInspectorTab(target) {
        root.querySelectorAll('[data-studio-tab]').forEach((b) => b.classList.toggle('is-active', b.dataset.studioTab === target));
        root.querySelectorAll('[data-studio-pane]').forEach((p) => { p.hidden = p.dataset.studioPane !== target; });
    }

    root.querySelectorAll('[data-studio-tab]').forEach((tabBtn) => {
        tabBtn.addEventListener('click', () => {
            setInspectorTab(tabBtn.dataset.studioTab);
        });
    });

    // Mobile Bottom Tool Dock (CapCut / Canva Mobile Style)
    const mobileDockBtns = root.querySelectorAll('[data-mobile-dock]');
    function setMobilePanel(panelKey) {
        const next = panelKey || 'scenes';
        root.dataset.mobilePanel = next;
        mobileDockBtns.forEach((b) => b.classList.toggle('is-active', b.dataset.mobileDock === next));
        if (next === 'music') {
            setInspectorTab('settings');
        } else if (next === 'photos' || next === 'text') {
            setInspectorTab('scene');
        }
    }

    mobileDockBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.mobileDock;
            setMobilePanel(key);
        });
    });

    // Mobile Topbar "⋯" Overflow Actions Menu
    const mobileMenuToggle = root.querySelector('[data-ms-mobile-menu-toggle]');
    const mobileMenu = root.querySelector('[data-ms-mobile-menu]');
    function closeMobileMenu() {
        if (!mobileMenu || !mobileMenuToggle) return;
        mobileMenu.hidden = true;
        mobileMenuToggle.setAttribute('aria-expanded', 'false');
    }

    mobileMenuToggle?.addEventListener('click', (e) => {
        e.stopPropagation();
        if (!mobileMenu) return;
        const nextHidden = !mobileMenu.hidden;
        mobileMenu.hidden = nextHidden;
        mobileMenuToggle.setAttribute('aria-expanded', String(!nextHidden));
    });

    mobileMenu?.addEventListener('click', () => {
        closeMobileMenu();
    });

    document.addEventListener('click', (e) => {
        if (mobileMenu && !mobileMenu.hidden && !e.target.closest('.mayhen_slideshow_mobile_more_wrap')) {
            closeMobileMenu();
        }
    });

    // Preview animation mode toggle (synced across Desktop topbar & Mobile menu)
    function togglePreviewMode() {
        state.previewMode = !state.previewMode;
        player.setInteractive(!state.previewMode);
        if (state.previewMode) {
            syncPlayer(true);
            player.play();
        } else {
            player.pause();
            syncPlayer(true);
        }
        previewToggleBtns.forEach((btn) => {
            const labelEl = btn.querySelector('[data-ms-preview-label]');
            if (labelEl) {
                labelEl.textContent = state.previewMode ? 'Quay lại chỉnh ảnh & chữ' : 'Xem thử chuyển động';
            } else {
                btn.textContent = state.previewMode ? '✎ Sửa ảnh & chữ' : '▶ Xem thử';
            }
        });
    }

    previewToggleBtns.forEach((btn) => {
        btn.addEventListener('click', togglePreviewMode);
    });

    // Scene list clicks
    slideListEl?.addEventListener('click', (e) => {
        const actBtn = e.target.closest('[data-slide-act]');
        if (actBtn) {
            e.stopPropagation();
            const idx = Number(actBtn.dataset.idx);
            const act = actBtn.dataset.slideAct;
            if (act === 'up' && idx > 0) {
                [state.slides[idx - 1], state.slides[idx]] = [state.slides[idx], state.slides[idx - 1]];
                state.selectedSlideIdx = idx - 1;
            } else if (act === 'down' && idx < state.slides.length - 1) {
                [state.slides[idx + 1], state.slides[idx]] = [state.slides[idx], state.slides[idx + 1]];
                state.selectedSlideIdx = idx + 1;
            } else if (act === 'toggle') {
                state.slides[idx].enabled = state.slides[idx].enabled === false;
            }
            renderAll();
            markDirtyAndAutoSave(200);
            return;
        }
        const item = e.target.closest('[data-slide-idx]');
        if (item) {
            state.selectedSlideIdx = Number(item.dataset.slideIdx);
            state.activePhotoSlot = 1;
            state.selectedTarget = { type: 'photo', value: 1 };
            renderAll();
        }
    });

    // Photo slot switch & album pick
    slotButtonsEl?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-pick-slot]');
        if (!btn) return;
        state.activePhotoSlot = Number(btn.dataset.pickSlot);
        state.selectedTarget = { type: 'photo', value: state.activePhotoSlot };
        renderInspector();
        applyStageHighlight();
    });

    photoGridEl?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-pick-photo]');
        if (!btn) return;
        const s = currentSlide();
        if (!s) return;
        const keys = slotKeys(state.activePhotoSlot);
        s[keys.url] = btn.dataset.pickPhoto;
        state.selectedTarget = { type: 'photo', value: state.activePhotoSlot };
        renderAll();
        markDirtyAndAutoSave(200);
    });

    root.querySelector('[data-ms-reset-focus]')?.addEventListener('click', () => {
        const s = currentSlide();
        if (!s) return;
        const keys = slotKeys(state.activePhotoSlot);
        s[keys.fx] = 50;
        s[keys.fy] = 28;
        syncPlayer(true);
        markDirtyAndAutoSave(200);
        showToast('Đã căn giữa lại vị trí ảnh.');
    });

    // Nén ảnh tải lên trực tiếp trên trình duyệt thành data:image/webp nhẹ dung lượng (tối đa 1280px)
    function compressImageToDataUri(file, maxDim = 1280, quality = 0.78) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onerror = () => reject(new Error('Không thể đọc tệp ảnh.'));
            reader.onload = () => {
                const img = new Image();
                img.onerror = () => reject(new Error('Định dạng ảnh không hợp lệ.'));
                img.onload = () => {
                    const scale = Math.min(1, maxDim / Math.max(img.width || 1, img.height || 1));
                    const w = Math.max(1, Math.round(img.width * scale));
                    const h = Math.max(1, Math.round(img.height * scale));
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) return reject(new Error('Trình duyệt không hỗ trợ nén ảnh.'));
                    ctx.drawImage(img, 0, 0, w, h);

                    let dataUrl = canvas.toDataURL('image/webp', quality);
                    if (!dataUrl.startsWith('data:image/webp')) {
                        dataUrl = canvas.toDataURL('image/jpeg', quality);
                    }
                    // Nếu vẫn hơi lớn (> 380KB base64), nén nhẹ thêm một nhịp để đảm bảo mượt
                    if (dataUrl.length > 380000) {
                        dataUrl = canvas.toDataURL('image/webp', 0.62);
                        if (!dataUrl.startsWith('data:image/webp')) {
                            dataUrl = canvas.toDataURL('image/jpeg', 0.62);
                        }
                    }
                    resolve(dataUrl);
                };
                img.src = String(reader.result || '');
            };
            reader.readAsDataURL(file);
        });
    }

    // Upload photo -> chuyển trực tiếp sang data:image/webp;base64 siêu nhẹ (không tốn dung lượng ổ đĩa server)
    const uploadInput = root.querySelector('[data-ms-upload-photo]');
    uploadInput?.addEventListener('change', async () => {
        const file = uploadInput.files?.[0];
        if (!file) return;

        showToast('Đang nén ảnh sang data:image siêu nhẹ...');
        try {
            const dataUri = await compressImageToDataUri(file, 1280, 0.78);
            if (!state.photos.includes(dataUri)) state.photos.unshift(dataUri);
            const s = currentSlide();
            if (s) {
                const keys = slotKeys(state.activePhotoSlot);
                s[keys.url] = dataUri;
            }
            renderAll();
            markDirtyAndAutoSave(200);
            const kb = Math.round((dataUri.length * 3) / 4 / 1024);
            showToast(`Đã nén ảnh (~${kb} KB), áp dụng và đang tự lưu!`);
        } catch (err) {
            showToast(err?.message || 'Không thể xử lý tệp ảnh này.');
        } finally {
            uploadInput.value = '';
        }
    });

    // Scene text & duration fields (focus highlights element on slide!)
    root.querySelectorAll('[data-scene-field]').forEach((input) => {
        input.addEventListener('focus', () => {
            state.selectedTarget = { type: 'field', value: input.dataset.sceneField };
            applyStageHighlight();
        });
        input.addEventListener('input', () => {
            const s = currentSlide();
            if (!s) return;
            state.selectedTarget = { type: 'field', value: input.dataset.sceneField };
            s[input.dataset.sceneField] = input.value;
            syncPlayer(true);
            markDirtyAndAutoSave(850);
        });
    });

    root.querySelectorAll('[data-dur-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const s = currentSlide();
            if (!s) return;
            s.duration_ms = Number(btn.dataset.durPreset);
            renderAll();
            markDirtyAndAutoSave(200);
        });
    });

    // Global & theme fields
    root.querySelectorAll('[data-global]').forEach((el) => {
        const update = (evt) => {
            const key = el.dataset.global;
            if (key === 'title') state.title = el.value;
            if (key === 'music_url') state.musicUrl = el.value;
            if (key === 'loop_mode') state.loopMode = el.checked;
            if (key === 'is_published') state.isPublished = el.checked;
            syncPlayer(true);
            markDirtyAndAutoSave(evt.type === 'input' && key === 'title' ? 850 : 200);
        };
        el.addEventListener('input', update);
        el.addEventListener('change', update);
    });

    root.querySelector('[data-theme="subtle_dust"]')?.addEventListener('change', (e) => {
        state.themeConfig.particle_style = e.target.checked ? 'celebration' : 'none';
        state.themeConfig.user_disabled_particles = !e.target.checked;
        syncPlayer(true);
        markDirtyAndAutoSave(200);
    });

    // Switch between flagship cinematic templates (auto-loads all scenes from invitation & auto-saves)
    async function loadTemplateScenes(targetKey, askConfirm = false) {
        if (askConfirm && !confirm('Đổi mẫu phim sẽ nạp toàn bộ phân cảnh mới theo dữ liệu thiệp cưới của bạn. Tiếp tục?')) return;
        showToast('Đang biên đạo phân cảnh mẫu mới...');
        try {
            const res = await fetch(data.reset_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                body: JSON.stringify({ template_key: targetKey }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                showToast(json.message || 'Không thể tải mẫu này.');
                return;
            }
            state.templateKey = json.template_key || targetKey;
            state.slides = json.slides || [];
            state.themeConfig = Object.assign({}, json.theme_config || {});
            state.slideDurationMs = Number(json.slide_duration_ms || 10000);
            state.selectedSlideIdx = 0;
            state.activePhotoSlot = 1;
            renderAll();
            markDirtyAndAutoSave(120);
            showToast(`Đã nạp ${state.slides.length} phân cảnh mới và đang tự động lưu!`);
        } catch {
            showToast('Lỗi kết nối khi tải mẫu.');
        }
    }

    root.querySelectorAll('[data-template-pick]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.templatePick;
            if (!key || key === state.templateKey) return;
            loadTemplateScenes(key, true);
        });
    });

    // Reset all scenes from invitation
    root.querySelectorAll('[data-ms-reset-slides]').forEach((btn) => {
        btn.addEventListener('click', () => loadTemplateScenes(state.templateKey, true));
    });

    // Manual Save button (extra confirmation / retry if auto-save failed)
    saveBtn?.addEventListener('click', () => {
        saveSlideshow({ manual: true });
    });

    root.querySelectorAll('[data-ms-copy-link]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(data.public_url);
                showToast('Đã sao chép đường link trình chiếu 16:9!');
            } catch {
                showToast('Link: ' + data.public_url);
            }
        });
    });

    window.addEventListener('resize', () => applyStageHighlight());
    renderAll();
    // Cuộn danh sách cảnh bên trái tới đúng cảnh vừa khôi phục
    slideListEl?.querySelector('.mayhen_slideshow_studio_slide_item.is-selected')?.scrollIntoView({ block: 'nearest' });
});

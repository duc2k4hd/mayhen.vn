/**
 * Mây Hẹn — 16:9 Wedding Slideshow Visual Studio Editor (Pure Vanilla ES Module)
 */

import { WeddingSlideshowPlayer } from './slideshow-engine.js';

const FALLBACK_PHOTO = '/assets/client/images/hero-default.webp';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-ms-studio]');
    if (!root) return;

    const payloadEl = document.getElementById('mayhen_slideshow_studio_data');
    if (!payloadEl) return;

    const data = JSON.parse(payloadEl.textContent || '{}');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || data.csrf || '';

    const state = {
        templateKey: data.slideshow?.template_key || 'dinh-menh-co-em',
        title: data.slideshow?.title || '',
        isPublished: data.slideshow?.is_published !== false,
        musicUrl: data.slideshow?.music_url || '',
        musicVolume: Number(data.slideshow?.music_volume ?? 70),
        loopMode: data.slideshow?.loop_mode !== false,
        slideDurationMs: Number(data.slideshow?.slide_duration_ms || 6500),
        transitionStyle: data.slideshow?.transition_style || 'cinematic',
        themeConfig: Object.assign({}, data.slideshow?.theme_config || {}),
        slides: Array.isArray(data.slideshow?.slides_json) ? data.slideshow.slides_json : [],
        selectedIndex: 0,
        activePhotoSlot: 'photo_url',
        photos: Array.isArray(data.invitation_photos) ? data.invitation_photos : [],
        templates: data.templates || {},
    };

    const stageEl = root.querySelector('[data-ms-preview-stage]');
    const slideListEl = root.querySelector('[data-ms-slide-list]');
    const photoGridEl = root.querySelector('[data-ms-photo-grid]');
    const toastEl = document.querySelector('[data-ms-toast]');

    let toastTimer = null;
    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2800);
    }

    const player = new WeddingSlideshowPlayer(stageEl, {
        embedded: true,
        autoplay: false,
        templateKey: state.templateKey,
        transitionStyle: state.transitionStyle,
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
                if (realIdx >= 0 && realIdx !== state.selectedIndex) {
                    state.selectedIndex = realIdx;
                    renderSlideList();
                    populateInspector();
                }
            }
        },
    });

    function syncPlayer(jumpToSelected = true) {
        player.updateConfig({
            templateKey: state.templateKey,
            transitionStyle: state.transitionStyle,
            loopMode: state.loopMode,
            defaultDurationMs: state.slideDurationMs,
            musicUrl: state.musicUrl,
            musicVolume: state.musicVolume,
            themeConfig: state.themeConfig,
            slides: state.slides,
        }, false);

        if (jumpToSelected) {
            const current = state.slides[state.selectedIndex];
            const enabledSlides = state.slides.filter((s) => s.enabled !== false);
            const activeIdx = current ? enabledSlides.findIndex((s) => s.id === current.id) : 0;
            player.goTo(Math.max(0, activeIdx), false);
        }
    }

    function currentSlide() {
        if (!state.slides[state.selectedIndex]) {
            state.selectedIndex = 0;
        }
        return state.slides[state.selectedIndex];
    }

    function renderSlideList() {
        if (!slideListEl) return;
        slideListEl.innerHTML = state.slides.map((s, idx) => {
            const thumb = s.photo_url || FALLBACK_PHOTO;
            const selected = idx === state.selectedIndex ? 'is-selected' : '';
            const disabled = s.enabled === false ? 'is-disabled' : '';
            const sec = ((Number(s.duration_ms) || state.slideDurationMs) / 1000).toFixed(1);
            return `
                <div class="mayhen_slideshow_studio_slide_item ${selected} ${disabled}" data-slide-idx="${idx}">
                    <div class="mayhen_slideshow_studio_slide_row">
                        <img class="mayhen_slideshow_studio_slide_thumb" src="${thumb}" alt="" onerror="this.src='${FALLBACK_PHOTO}'">
                        <div class="mayhen_slideshow_studio_slide_meta">
                            <span class="mayhen_slideshow_studio_slide_name">${(s.label || s.title || `Slide ${idx + 1}`).replace(/</g, '&lt;')}</span>
                            <span class="mayhen_slideshow_studio_slide_sub">${sec}s &bull; ${s.enabled === false ? 'Đang ẩn' : 'Hiển thị'}</span>
                        </div>
                    </div>
                    <div class="mayhen_slideshow_studio_slide_tools">
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="up" data-idx="${idx}" title="Lên">↑</button>
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="down" data-idx="${idx}" title="Xuống">↓</button>
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="dup" data-idx="${idx}" title="Nhân bản">Nhân bản</button>
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="toggle" data-idx="${idx}">${s.enabled === false ? 'Hiện' : 'Ẩn'}</button>
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="del" data-idx="${idx}" title="Xóa">✕</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    function setVal(selector, value) {
        const el = root.querySelector(selector);
        if (!el) return;
        if (el.type === 'checkbox') {
            el.checked = Boolean(value);
        } else {
            el.value = value ?? '';
        }
    }

    function populateInspector() {
        const s = currentSlide();
        if (!s) return;

        setVal('[data-field="label"]', s.label);
        setVal('[data-field="layout"]', s.layout || 'hero_center');
        setVal('[data-field="eyebrow"]', s.eyebrow);
        setVal('[data-field="title"]', s.title);
        setVal('[data-field="subtitle"]', s.subtitle);
        setVal('[data-field="body"]', s.body);
        setVal('[data-field="date_text"]', s.date_text);
        setVal('[data-field="venue_text"]', s.venue_text);
        setVal('[data-field="duration_ms"]', s.duration_ms || state.slideDurationMs);
        setVal('[data-field="title_size"]', s.title_size ?? 100);
        setVal('[data-field="overlay_opacity"]', s.overlay_opacity ?? 45);
        setVal('[data-field="animation"]', s.animation || 'ken_burns_in');

        setVal('[data-field="photo_url"]', s.photo_url);
        setVal('[data-field="photo_url_2"]', s.photo_url_2);
        setVal('[data-field="photo_url_3"]', s.photo_url_3);
        setVal('[data-field="photo_focus_x"]', s.photo_focus_x ?? 50);
        setVal('[data-field="photo_focus_y"]', s.photo_focus_y ?? 35);
        setVal('[data-field="photo_zoom"]', s.photo_zoom ?? 108);

        updateRangeLabels();
        updateSegButtons('text_align', s.text_align || 'center');
        updateSegButtons('vertical_align', s.vertical_align || 'center');

        // Global theme & music controls
        setVal('[data-global="title"]', state.title);
        setVal('[data-global="music_url"]', state.musicUrl);
        setVal('[data-global="music_volume"]', state.musicVolume);
        setVal('[data-global="loop_mode"]', state.loopMode);
        setVal('[data-global="is_published"]', state.isPublished);
        setVal('[data-global="transition_style"]', state.transitionStyle);
        setVal('[data-theme="particle_style"]', state.themeConfig.particle_style || 'gold_dust');
        setVal('[data-theme="accent_color"]', state.themeConfig.accent_color || '#D8B98A');
        setVal('[data-theme="show_letterbox"]', Boolean(state.themeConfig.show_letterbox));
        setVal('[data-theme="film_grain"]', Boolean(state.themeConfig.film_grain));

        root.querySelectorAll('[data-template-pick]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.templatePick === state.templateKey);
        });

        renderPhotoPicker();
    }

    function updateRangeLabels() {
        const s = currentSlide();
        if (!s) return;
        const map = {
            duration_ms: `${((Number(s.duration_ms) || 6500) / 1000).toFixed(1)}s`,
            title_size: `${s.title_size ?? 100}%`,
            overlay_opacity: `${s.overlay_opacity ?? 45}%`,
            photo_focus_x: `${s.photo_focus_x ?? 50}%`,
            photo_focus_y: `${s.photo_focus_y ?? 35}%`,
            photo_zoom: `${s.photo_zoom ?? 108}%`,
        };
        Object.entries(map).forEach(([k, txt]) => {
            const labelEl = root.querySelector(`[data-val-label="${k}"]`);
            if (labelEl) labelEl.textContent = txt;
        });
    }

    function updateSegButtons(field, activeValue) {
        root.querySelectorAll(`[data-seg-field="${field}"]`).forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.segValue === activeValue);
        });
    }

    function renderPhotoPicker() {
        if (!photoGridEl) return;
        const s = currentSlide();
        const activeUrl = s ? s[state.activePhotoSlot] : '';
        photoGridEl.innerHTML = state.photos.map((url) => `
            <button type="button" class="mayhen_slideshow_studio_photo_pick ${url === activeUrl ? 'is-selected' : ''}" data-pick-photo="${url}">
                <img src="${url}" alt="" onerror="this.src='${FALLBACK_PHOTO}'">
            </button>
        `).join('');
    }

    // Tabs switching
    root.querySelectorAll('[data-studio-tab]').forEach((tabBtn) => {
        tabBtn.addEventListener('click', () => {
            const target = tabBtn.dataset.studioTab;
            root.querySelectorAll('[data-studio-tab]').forEach((b) => b.classList.toggle('is-active', b === tabBtn));
            root.querySelectorAll('[data-studio-pane]').forEach((pane) => {
                pane.hidden = pane.dataset.studioPane !== target;
            });
        });
    });

    // Slide List clicks & reorder/duplicate/delete
    slideListEl?.addEventListener('click', (e) => {
        const actBtn = e.target.closest('[data-slide-act]');
        if (actBtn) {
            e.stopPropagation();
            const idx = Number(actBtn.dataset.idx);
            const act = actBtn.dataset.slideAct;
            if (act === 'up' && idx > 0) {
                [state.slides[idx - 1], state.slides[idx]] = [state.slides[idx], state.slides[idx - 1]];
                state.selectedIndex = idx - 1;
            } else if (act === 'down' && idx < state.slides.length - 1) {
                [state.slides[idx + 1], state.slides[idx]] = [state.slides[idx], state.slides[idx + 1]];
                state.selectedIndex = idx + 1;
            } else if (act === 'dup' && state.slides.length < 20) {
                const clone = Object.assign({}, state.slides[idx], {
                    id: `slide-${Date.now()}`,
                    label: `${state.slides[idx].label || 'Slide'} (Bản sao)`,
                });
                state.slides.splice(idx + 1, 0, clone);
                state.selectedIndex = idx + 1;
            } else if (act === 'toggle') {
                state.slides[idx].enabled = state.slides[idx].enabled === false;
            } else if (act === 'del') {
                if (state.slides.length <= 1) {
                    showToast('Cần giữ lại ít nhất 1 slide.');
                    return;
                }
                state.slides.splice(idx, 1);
                state.selectedIndex = Math.max(0, Math.min(state.selectedIndex, state.slides.length - 1));
            }
            renderSlideList();
            populateInspector();
            syncPlayer(true);
            return;
        }

        const item = e.target.closest('[data-slide-idx]');
        if (item) {
            state.selectedIndex = Number(item.dataset.slideIdx);
            renderSlideList();
            populateInspector();
            syncPlayer(true);
        }
    });

    // Add new slide
    root.querySelector('[data-ms-add-slide]')?.addEventListener('click', () => {
        if (state.slides.length >= 20) {
            showToast('Tối đa 20 slide cho mỗi bản trình chiếu.');
            return;
        }
        const nextNum = state.slides.length + 1;
        state.slides.push({
            id: `slide-${Date.now()}`,
            type: 'custom',
            label: `${nextNum}. Khoảnh khắc mới`,
            enabled: true,
            duration_ms: state.slideDurationMs,
            layout: 'hero_center',
            text_align: 'center',
            vertical_align: 'center',
            eyebrow: 'OUR MEMORIES',
            title: 'Khoảnh khắc đáng nhớ',
            subtitle: '',
            body: 'Nhập lời nhắn hoặc kỷ niệm của hai bạn tại đây.',
            date_text: '',
            venue_text: '',
            photo_url: state.photos[nextNum % Math.max(1, state.photos.length)] || FALLBACK_PHOTO,
            photo_url_2: '',
            photo_url_3: '',
            photo_focus_x: 50,
            photo_focus_y: 35,
            photo_zoom: 108,
            title_size: 100,
            overlay_opacity: 45,
            animation: 'ken_burns_in',
        });
        state.selectedIndex = state.slides.length - 1;
        renderSlideList();
        populateInspector();
        syncPlayer(true);
        showToast('Đã thêm slide mới.');
    });

    // Bind per-slide text/select/range fields
    root.querySelectorAll('[data-field]').forEach((input) => {
        const handler = () => {
            const s = currentSlide();
            if (!s) return;
            const field = input.dataset.field;
            const numericFields = ['duration_ms', 'title_size', 'overlay_opacity', 'photo_focus_x', 'photo_focus_y', 'photo_zoom'];
            s[field] = numericFields.includes(field) ? Number(input.value) : input.value;
            updateRangeLabels();
            if (field === 'label' || field === 'photo_url') {
                renderSlideList();
            }
            syncPlayer(true);
        };
        input.addEventListener('input', handler);
        input.addEventListener('change', handler);
    });

    // Segmented alignment buttons
    root.querySelectorAll('[data-seg-field]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const s = currentSlide();
            if (!s) return;
            const field = btn.dataset.segField;
            s[field] = btn.dataset.segValue;
            updateSegButtons(field, s[field]);
            syncPlayer(true);
        });
    });

    // Active photo slot selector (Photo 1 / 2 / 3)
    root.querySelectorAll('[data-photo-slot]').forEach((btn) => {
        btn.addEventListener('click', () => {
            state.activePhotoSlot = btn.dataset.photoSlot;
            root.querySelectorAll('[data-photo-slot]').forEach((b) => b.classList.toggle('is-active', b === btn));
            renderPhotoPicker();
        });
    });

    // Quick-pick photo from invitation album
    photoGridEl?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-pick-photo]');
        if (!btn) return;
        const s = currentSlide();
        if (!s) return;
        s[state.activePhotoSlot] = btn.dataset.pickPhoto;
        setVal(`[data-field="${state.activePhotoSlot}"]`, btn.dataset.pickPhoto);
        renderSlideList();
        renderPhotoPicker();
        syncPlayer(true);
    });

    // Direct photo upload using existing InvitationEditorController::uploadAsset
    const uploadInput = root.querySelector('[data-ms-upload-photo]');
    uploadInput?.addEventListener('change', async () => {
        const file = uploadInput.files?.[0];
        if (!file) return;
        const formData = new FormData();
        formData.append('file', file);
        formData.append('invitation_id', String(data.invitation_id || ''));

        showToast('Đang tải ảnh lên...');
        try {
            const res = await fetch(data.upload_url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                body: formData,
            });
            const json = await res.json();
            const uploadedUrl = json.url || json.data?.url || json.path;
            if (!res.ok || !uploadedUrl) {
                showToast(json.message || 'Không thể tải ảnh lên.');
                return;
            }
            if (!state.photos.includes(uploadedUrl)) {
                state.photos.unshift(uploadedUrl);
            }
            const s = currentSlide();
            if (s) {
                s[state.activePhotoSlot] = uploadedUrl;
                setVal(`[data-field="${state.activePhotoSlot}"]`, uploadedUrl);
            }
            renderSlideList();
            renderPhotoPicker();
            syncPlayer(true);
            showToast('Đã tải ảnh và áp dụng vào slide!');
        } catch (err) {
            showToast('Lỗi kết nối khi tải ảnh.');
        } finally {
            uploadInput.value = '';
        }
    });

    // Switch among the 5 templates
    root.querySelectorAll('[data-template-pick]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.templatePick;
            const tpl = state.templates[key];
            if (!tpl) return;
            state.templateKey = key;
            state.transitionStyle = tpl.transition_style || 'cinematic';
            state.themeConfig = Object.assign({}, tpl.theme_config || {});
            populateInspector();
            syncPlayer(true);
            showToast(`Đã áp dụng mẫu "${tpl.name}" (giữ nguyên nội dung đã sửa).`);
        });
    });

    // Global & theme inputs
    root.querySelectorAll('[data-global]').forEach((el) => {
        const update = () => {
            const key = el.dataset.global;
            if (key === 'title') state.title = el.value;
            if (key === 'music_url') state.musicUrl = el.value;
            if (key === 'music_volume') state.musicVolume = Number(el.value);
            if (key === 'loop_mode') state.loopMode = el.checked;
            if (key === 'is_published') state.isPublished = el.checked;
            if (key === 'transition_style') state.transitionStyle = el.value;
            syncPlayer(true);
        };
        el.addEventListener('input', update);
        el.addEventListener('change', update);
    });

    root.querySelectorAll('[data-theme]').forEach((el) => {
        const update = () => {
            const key = el.dataset.theme;
            state.themeConfig[key] = el.type === 'checkbox' ? el.checked : el.value;
            syncPlayer(true);
        };
        el.addEventListener('input', update);
        el.addEventListener('change', update);
    });

    // Reset slides from invitation data
    root.querySelector('[data-ms-reset-slides]')?.addEventListener('click', async () => {
        if (!confirm('Đồng bộ lại 7 slide mặc định từ thông tin thiệp cưới hiện tại?')) return;
        try {
            const res = await fetch(data.reset_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: JSON.stringify({ template_key: state.templateKey }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                showToast(json.message || 'Không thể đồng bộ lại.');
                return;
            }
            state.slides = json.slides || [];
            state.selectedIndex = 0;
            renderSlideList();
            populateInspector();
            syncPlayer(true);
            showToast('Đã đồng bộ lại slide từ dữ liệu thiệp cưới.');
        } catch (err) {
            showToast('Lỗi kết nối khi đồng bộ lại.');
        }
    });

    // Save slideshow
    const saveBtn = root.querySelector('[data-ms-save]');
    saveBtn?.addEventListener('click', async () => {
        saveBtn.disabled = true;
        const oldText = saveBtn.textContent;
        saveBtn.textContent = 'Đang lưu...';
        try {
            const res = await fetch(data.save_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: JSON.stringify({
                    template_key: state.templateKey,
                    title: state.title,
                    is_published: state.isPublished,
                    music_url: state.musicUrl,
                    music_volume: state.musicVolume,
                    loop_mode: state.loopMode,
                    slide_duration_ms: state.slideDurationMs,
                    transition_style: state.transitionStyle,
                    theme_config: state.themeConfig,
                    slides: state.slides,
                }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                showToast(json.message || 'Không thể lưu slide trình chiếu.');
                return;
            }
            showToast('Đã lưu Slide Trình Chiếu 16:9 thành công!');
        } catch (err) {
            showToast('Lỗi kết nối khi lưu.');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = oldText;
        }
    });

    // Copy public link
    root.querySelector('[data-ms-copy-link]')?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(data.public_url);
            showToast('Đã sao chép đường link trình chiếu 16:9!');
        } catch {
            showToast('Link: ' + data.public_url);
        }
    });

    renderSlideList();
    populateInspector();
    syncPlayer(true);
});

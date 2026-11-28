/**
 * Mây Hẹn — Canva / PowerPoint-style 16:9 Wedding Slideshow Studio (Pure Vanilla ES Module)
 * Direct click-to-select, drag-to-move with magnetic center snap guides, 4-corner resize,
 * double-click inline text editing, contextual inspector panels, and 30-step Undo.
 */

import { WeddingSlideshowPlayer, ensureSlideElements } from './slideshow-engine.js';

const FALLBACK_PHOTO = '/assets/client/images/hero-default.webp';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-ms-studio]');
    if (!root) return;

    const payloadEl = document.getElementById('mayhen_slideshow_studio_data');
    if (!payloadEl) return;

    const data = JSON.parse(payloadEl.textContent || '{}');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || data.csrf || '';

    const initialSlides = Array.isArray(data.slideshow?.slides_json) ? data.slideshow.slides_json : [];
    initialSlides.forEach((s) => ensureSlideElements(s));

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
        slides: initialSlides,
        selectedSlideIdx: 0,
        selectedElId: null, // null => Background selected
        bgPanMode: false,
        previewMode: false,
        photos: Array.isArray(data.invitation_photos) ? data.invitation_photos : [],
        templates: data.templates || {},
        undoStack: [],
    };

    const stageBoxEl = root.querySelector('[data-ms-stage-box]');
    const stageEl = root.querySelector('[data-ms-preview-stage]');
    const slideListEl = root.querySelector('[data-ms-slide-list]');
    const guideV = stageEl.querySelector('[data-ms-guide-v]');
    const guideH = stageEl.querySelector('[data-ms-guide-h]');
    const selectionLabel = root.querySelector('[data-ms-selection-label]');
    const inspectorTabLabel = root.querySelector('[data-ms-inspector-tab-label]');
    const previewToggleBtn = root.querySelector('[data-ms-toggle-preview]');
    const bgPanToggleBtn = root.querySelector('[data-ms-toggle-bg-pan]');
    const toastEl = document.querySelector('[data-ms-toast]');

    let toastTimer = null;
    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2600);
    }

    function pushUndo() {
        state.undoStack.push(JSON.stringify(state.slides));
        if (state.undoStack.length > 30) state.undoStack.shift();
    }

    function undo() {
        if (state.undoStack.length === 0) {
            showToast('Chưa có thao tác nào để hoàn tác.');
            return;
        }
        state.slides = JSON.parse(state.undoStack.pop());
        state.selectedSlideIdx = Math.min(state.selectedSlideIdx, Math.max(0, state.slides.length - 1));
        state.selectedElId = null;
        renderAll();
        showToast('Đã hoàn tác.');
    }

    function currentSlide() {
        if (!state.slides[state.selectedSlideIdx]) state.selectedSlideIdx = 0;
        const s = state.slides[state.selectedSlideIdx];
        if (s) ensureSlideElements(s);
        return s;
    }

    function currentElement() {
        const s = currentSlide();
        if (!s || !state.selectedElId) return null;
        return (s.elements || []).find((el) => el.id === state.selectedElId) || null;
    }

    const player = new WeddingSlideshowPlayer(stageEl, {
        controlsRoot: stageBoxEl || stageEl,
        embedded: true,
        interactive: true,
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
                if (realIdx >= 0 && realIdx !== state.selectedSlideIdx) {
                    state.selectedSlideIdx = realIdx;
                    state.selectedElId = null;
                    renderSlideList();
                    renderContextualInspector();
                }
            }
        },
    });

    function syncPlayer(jumpToSelected = true) {
        player.selectedElementId = state.previewMode ? null : state.selectedElId;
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
            const s = currentSlide();
            const enabledSlides = state.slides.filter((item) => item.enabled !== false);
            const activeIdx = s ? enabledSlides.findIndex((item) => item.id === s.id) : 0;
            player.goTo(Math.max(0, activeIdx), false);
        }
    }

    function switchRightTab(tabName) {
        root.querySelectorAll('[data-studio-tab]').forEach((b) => {
            b.classList.toggle('is-active', b.dataset.studioTab === tabName);
        });
        root.querySelectorAll('[data-studio-pane]').forEach((p) => {
            p.hidden = p.dataset.studioPane !== tabName;
        });
    }

    function selectElement(elId, autoOpenTab = true) {
        state.selectedElId = elId;
        player.setSelectedElement(state.previewMode ? null : elId);
        renderContextualInspector();
        if (autoOpenTab) {
            switchRightTab('inspector');
        }
    }

    function renderSlideList() {
        if (!slideListEl) return;
        slideListEl.innerHTML = state.slides.map((s, idx) => {
            const thumb = s.photo_url || FALLBACK_PHOTO;
            const selected = idx === state.selectedSlideIdx ? 'is-selected' : '';
            const disabled = s.enabled === false ? 'is-disabled' : '';
            const sec = ((Number(s.duration_ms) || state.slideDurationMs) / 1000).toFixed(1);
            return `
                <div class="mayhen_slideshow_studio_slide_item ${selected} ${disabled}" data-slide-idx="${idx}">
                    <div class="mayhen_slideshow_studio_slide_row">
                        <img class="mayhen_slideshow_studio_slide_thumb" src="${thumb}" alt="" onerror="this.src='${FALLBACK_PHOTO}'">
                        <div class="mayhen_slideshow_studio_slide_meta">
                            <span class="mayhen_slideshow_studio_slide_name">${(s.label || `Slide ${idx + 1}`).replace(/</g, '&lt;')}</span>
                            <span class="mayhen_slideshow_studio_slide_sub">${sec}s &bull; ${s.enabled === false ? 'Đang ẩn' : 'Hiển thị'}</span>
                        </div>
                    </div>
                    <div class="mayhen_slideshow_studio_slide_tools">
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="up" data-idx="${idx}" title="Lên">↑</button>
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="down" data-idx="${idx}" title="Xuống">↓</button>
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="dup" data-idx="${idx}">Nhân bản</button>
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="toggle" data-idx="${idx}">${s.enabled === false ? 'Hiện' : 'Ẩn'}</button>
                        <button type="button" class="mayhen_slideshow_studio_icon_btn" data-slide-act="del" data-idx="${idx}" title="Xóa">✕</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderPhotoGrids() {
        const s = currentSlide();
        const el = currentElement();
        root.querySelectorAll('[data-ms-photo-grid]').forEach((grid) => {
            const mode = grid.dataset.msPhotoGrid;
            const activeSrc = mode === 'element' ? (el?.src || '') : (s?.photo_url || '');
            grid.innerHTML = state.photos.map((url) => `
                <button type="button" class="mayhen_slideshow_studio_photo_pick ${url === activeSrc ? 'is-selected' : ''}" data-pick-photo="${url}" data-pick-target="${mode}">
                    <img src="${url}" alt="" onerror="this.src='${FALLBACK_PHOTO}'">
                </button>
            `).join('');
        });
    }

    function renderContextualInspector() {
        const s = currentSlide();
        const el = currentElement();

        const textPane = root.querySelector('[data-ctx-panel="text"]');
        const imgPane = root.querySelector('[data-ctx-panel="image"]');
        const bgPane = root.querySelector('[data-ctx-panel="background"]');

        const mode = el ? (el.kind === 'image' ? 'image' : 'text') : 'background';

        if (textPane) textPane.hidden = mode !== 'text';
        if (imgPane) imgPane.hidden = mode !== 'image';
        if (bgPane) bgPane.hidden = mode !== 'background';

        if (selectionLabel) {
            selectionLabel.textContent = mode === 'text'
                ? 'Đang chọn: Chữ (kéo thả trực tiếp)'
                : mode === 'image'
                    ? 'Đang chọn: Ảnh (kéo thả & kéo góc)'
                    : 'Đang chọn: Nền Slide';
        }
        if (inspectorTabLabel) {
            inspectorTabLabel.textContent = mode === 'text' ? 'Chỉnh Chữ' : mode === 'image' ? 'Chỉnh Ảnh' : 'Nền Slide';
        }

        if (mode === 'text' && el) {
            const textInput = root.querySelector('[data-el-input="text"]');
            if (textInput) textInput.value = el.text ?? '';
            const sizeDisp = root.querySelector('[data-el-size-display]');
            if (sizeDisp) sizeDisp.textContent = Number(el.font_size || 2.4).toFixed(2);
            const picker = root.querySelector('[data-el-color-picker]');
            if (picker) picker.value = el.color || '#FFFFFF';

            ['font', 'align', 'bg_style'].forEach((prop) => {
                root.querySelectorAll(`[data-el-choice="${prop}"]`).forEach((btn) => {
                    btn.classList.toggle('is-active', btn.dataset.val === String(el[prop] || ''));
                });
            });
            ['bold', 'italic'].forEach((prop) => {
                root.querySelectorAll(`[data-el-toggle="${prop}"]`).forEach((btn) => {
                    btn.classList.toggle('is-active', Boolean(el[prop]));
                });
            });
            root.querySelectorAll('[data-el-color]').forEach((sw) => {
                sw.classList.toggle('is-active', (sw.dataset.elColor || '') === (el.color || ''));
            });
        } else if (mode === 'image' && el) {
            root.querySelectorAll('[data-el-choice="frame"]').forEach((btn) => {
                btn.classList.toggle('is-active', btn.dataset.val === String(el.frame || 'rounded'));
            });
            ['border', 'shadow'].forEach((prop) => {
                root.querySelectorAll(`[data-el-toggle="${prop}"]`).forEach((btn) => {
                    btn.classList.toggle('is-active', el[prop] !== false);
                });
            });
        } else if (s) {
            const labelInput = root.querySelector('[data-slide-field="label"]');
            if (labelInput) labelInput.value = s.label || '';

            root.querySelectorAll('[data-slide-preset]').forEach((btn) => {
                const key = btn.dataset.slidePreset;
                const val = btn.dataset.val;
                btn.classList.toggle('is-active', String(s[key] ?? '') === String(val));
            });
        }

        // Theme & music fields
        const setG = (sel, val) => {
            const node = root.querySelector(sel);
            if (!node) return;
            if (node.type === 'checkbox') node.checked = Boolean(val);
            else node.value = val ?? '';
        };
        setG('[data-global="title"]', state.title);
        setG('[data-global="music_url"]', state.musicUrl);
        setG('[data-global="loop_mode"]', state.loopMode);
        setG('[data-global="is_published"]', state.isPublished);
        setG('[data-global="transition_style"]', state.transitionStyle);
        setG('[data-theme="particle_style"]', state.themeConfig.particle_style || 'gold_dust');
        setG('[data-theme="show_letterbox"]', Boolean(state.themeConfig.show_letterbox));
        setG('[data-theme="film_grain"]', Boolean(state.themeConfig.film_grain));

        root.querySelectorAll('[data-template-pick]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.templatePick === state.templateKey);
        });

        renderPhotoGrids();
    }

    function renderAll() {
        renderSlideList();
        renderContextualInspector();
        syncPlayer(true);
    }

    // =========================================================================
    // DIRECT CANVAS INTERACTION: CLICK SELECT, DRAG MOVE + SNAP, 4-CORNER RESIZE, DOUBLE-CLICK EDIT
    // =========================================================================
    let dragOp = null;

    stageEl.addEventListener('pointerdown', (e) => {
        if (state.previewMode) return;
        if (e.target.closest('.mayhen_slideshow_hud')) return;

        const handleNode = e.target.closest('[data-ms-handle]');
        const elNode = state.bgPanMode ? null : e.target.closest('.mayhen_slideshow_el');

        // Clicked empty background (or in bgPanMode) -> select Background AND allow dragging to pan photo!
        if (!elNode) {
            selectElement(null, true);
            const s = currentSlide();
            const bgImg = stageEl.querySelector('.mayhen_slideshow_slide.is-active .mayhen_slideshow_bg_img');
            if (!s || !bgImg) return;
            const rect = stageEl.getBoundingClientRect();
            pushUndo();
            stageEl.classList.add('is-bg-panning');
            dragOp = {
                mode: 'bg_pan',
                slide: s,
                bgImg,
                stageRect: rect,
                startX: e.clientX,
                startY: e.clientY,
                origFocusX: Number(s.photo_focus_x ?? 50),
                origFocusY: Number(s.photo_focus_y ?? 35),
                moved: false,
            };
            stageEl.setPointerCapture?.(e.pointerId);
            e.preventDefault();
            return;
        }

        // If currently inline-editing this text element, let user place caret naturally
        if (elNode.classList.contains('is-editing')) {
            return;
        }

        const elId = elNode.dataset.elId;
        selectElement(elId, true);

        const el = currentElement();
        if (!el) return;

        const rect = stageEl.getBoundingClientRect();
        pushUndo();

        dragOp = {
            mode: handleNode ? 'resize' : 'move',
            handle: handleNode ? handleNode.dataset.msHandle : null,
            el,
            elNode,
            stageRect: rect,
            startX: e.clientX,
            startY: e.clientY,
            origX: Number(el.x),
            origY: Number(el.y),
            origW: Number(el.w),
            origH: Number(el.h),
            origFontSize: Number(el.font_size || 2.4),
            moved: false,
        };

        elNode.setPointerCapture?.(e.pointerId);
        e.preventDefault();
    });

    window.addEventListener('pointermove', (e) => {
        if (!dragOp) return;
        const dxPct = ((e.clientX - dragOp.startX) / dragOp.stageRect.width) * 100;
        const dyPct = ((e.clientY - dragOp.startY) / dragOp.stageRect.height) * 100;
        if (Math.abs(dxPct) > 0.2 || Math.abs(dyPct) > 0.2) {
            dragOp.moved = true;
        }

        if (dragOp.mode === 'bg_pan') {
            const nx = Math.max(0, Math.min(100, Math.round(dragOp.origFocusX - dxPct * 1.35)));
            const ny = Math.max(0, Math.min(100, Math.round(dragOp.origFocusY - dyPct * 1.35)));
            dragOp.slide.photo_focus_x = nx;
            dragOp.slide.photo_focus_y = ny;
            dragOp.bgImg.style.objectPosition = `${nx}% ${ny}%`;
            return;
        }

        const el = dragOp.el;
        let showV = false;
        let showH = false;

        if (dragOp.mode === 'move') {
            let nx = Math.max(-5, Math.min(95, dragOp.origX + dxPct));
            let ny = Math.max(-5, Math.min(95, dragOp.origY + dyPct));

            // Magnetic center snap (Canva-style)
            const centerX = nx + el.w / 2;
            const centerY = ny + el.h / 2;
            if (Math.abs(centerX - 50) < 1.6) {
                nx = 50 - el.w / 2;
                showV = true;
            }
            if (Math.abs(centerY - 50) < 1.8) {
                ny = 50 - el.h / 2;
                showH = true;
            }

            el.x = Number(nx.toFixed(2));
            el.y = Number(ny.toFixed(2));
            dragOp.elNode.style.left = `${el.x}%`;
            dragOp.elNode.style.top = `${el.y}%`;
        } else {
            // 4-corner resize
            const h = dragOp.handle;
            let nx = dragOp.origX;
            let ny = dragOp.origY;
            let nw = dragOp.origW;
            let nh = dragOp.origH;

            if (h.includes('e')) nw = Math.max(10, Math.min(100, dragOp.origW + dxPct));
            if (h.includes('s')) nh = Math.max(8, Math.min(100, dragOp.origH + dyPct));
            if (h.includes('w')) {
                const nextW = Math.max(10, Math.min(100, dragOp.origW - dxPct));
                nx = dragOp.origX + (dragOp.origW - nextW);
                nw = nextW;
            }
            if (h.includes('n')) {
                const nextH = Math.max(8, Math.min(100, dragOp.origH - dyPct));
                ny = dragOp.origY + (dragOp.origH - nextH);
                nh = nextH;
            }

            el.x = Number(nx.toFixed(2));
            el.y = Number(ny.toFixed(2));
            el.w = Number(nw.toFixed(2));
            el.h = Number(nh.toFixed(2));

            dragOp.elNode.style.left = `${el.x}%`;
            dragOp.elNode.style.top = `${el.y}%`;
            dragOp.elNode.style.width = `${el.w}%`;
            if (el.kind === 'image') {
                dragOp.elNode.style.height = `${el.h}%`;
            } else {
                dragOp.elNode.style.minHeight = `${el.h}%`;
                const ratio = nw / Math.max(10, dragOp.origW);
                el.font_size = Number(Math.max(0.9, Math.min(9.5, dragOp.origFontSize * ratio)).toFixed(2));
                const textNode = dragOp.elNode.querySelector('[data-el-text]');
                if (textNode) textNode.style.fontSize = `${el.font_size}cqw`;
                const sizeDisp = root.querySelector('[data-el-size-display]');
                if (sizeDisp) sizeDisp.textContent = el.font_size.toFixed(2);
            }
        }

        guideV?.classList.toggle('is-visible', showV);
        guideH?.classList.toggle('is-visible', showH);
    });

    window.addEventListener('pointerup', () => {
        if (!dragOp) return;
        if (!dragOp.moved && state.undoStack.length > 0) {
            state.undoStack.pop();
        }
        stageEl.classList.remove('is-bg-panning');
        dragOp = null;
        guideV?.classList.remove('is-visible');
        guideH?.classList.remove('is-visible');
    });

    // Double-click text element on canvas to edit inline!
    stageEl.addEventListener('dblclick', (e) => {
        if (state.previewMode) return;
        const elNode = e.target.closest('.mayhen_slideshow_el[data-el-kind="text"]');
        if (!elNode) return;
        const textNode = elNode.querySelector('[data-el-text]');
        const el = currentElement();
        if (!textNode || !el) return;

        elNode.classList.add('is-editing');
        textNode.contentEditable = 'true';
        textNode.focus();

        const onInput = () => {
            el.text = textNode.innerText;
            const sideInput = root.querySelector('[data-el-input="text"]');
            if (sideInput) sideInput.value = el.text;
        };
        const onBlur = () => {
            elNode.classList.remove('is-editing');
            textNode.contentEditable = 'false';
            textNode.removeEventListener('input', onInput);
            textNode.removeEventListener('blur', onBlur);
        };
        textNode.addEventListener('input', onInput);
        textNode.addEventListener('blur', onBlur);
    });

    // Keyboard shortcuts: Ctrl+Z undo, Delete element, Arrow nudge
    window.addEventListener('keydown', (e) => {
        const tag = e.target?.tagName;
        const isTyping = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || e.target?.isContentEditable;
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !isTyping) {
            e.preventDefault();
            undo();
            return;
        }
        if (isTyping || state.previewMode) return;

        const el = currentElement();
        if (!el) return;

        if (e.key === 'Delete' || e.key === 'Backspace') {
            e.preventDefault();
            deleteSelectedElement();
        } else if (['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(e.key)) {
            e.preventDefault();
            const step = e.shiftKey ? 3 : 1;
            if (e.key === 'ArrowLeft') el.x = Number((el.x - step).toFixed(2));
            if (e.key === 'ArrowRight') el.x = Number((el.x + step).toFixed(2));
            if (e.key === 'ArrowUp') el.y = Number((el.y - step).toFixed(2));
            if (e.key === 'ArrowDown') el.y = Number((el.y + step).toFixed(2));
            syncPlayer(true);
        }
    });

    // =========================================================================
    // ADD TEXT / ADD IMAGE / PREVIEW TOGGLE / UNDO
    // =========================================================================
    root.querySelector('[data-ms-undo]')?.addEventListener('click', undo);

    root.querySelectorAll('[data-ms-add-el]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const s = currentSlide();
            if (!s) return;
            pushUndo();
            const kind = btn.dataset.msAddEl;
            const id = `el-${Date.now()}`;
            if (kind === 'image') {
                s.elements.push({
                    id,
                    kind: 'image',
                    role: 'photo',
                    x: 34,
                    y: 22,
                    w: 32,
                    h: 54,
                    z: 20,
                    src: state.photos[0] || FALLBACK_PHOTO,
                    frame: 'rounded',
                    border: true,
                    shadow: true,
                });
            } else {
                s.elements.push({
                    id,
                    kind: 'text',
                    role: 'custom',
                    x: 22,
                    y: 42,
                    w: 56,
                    h: 14,
                    z: 22,
                    text: 'Nhấn đúp để nhập chữ',
                    font: 'serif',
                    font_size: 3.2,
                    color: '',
                    align: 'center',
                    bold: true,
                    italic: false,
                    bg_style: 'none',
                });
            }
            if (state.previewMode) togglePreviewMode(false);
            state.selectedElId = id;
            renderAll();
            switchRightTab('inspector');
            showToast(kind === 'image' ? 'Đã thêm khung ảnh mới — kéo thả để căn vị trí!' : 'Đã thêm chữ mới — bấm đúp để gõ nội dung!');
        });
    });

    function togglePreviewMode(nextVal) {
        state.previewMode = typeof nextVal === 'boolean' ? nextVal : !state.previewMode;
        player.setInteractive(!state.previewMode);
        if (state.previewMode) {
            player.setSelectedElement(null);
            syncPlayer(true);
            player.play();
            if (previewToggleBtn) previewToggleBtn.textContent = '✎ Quay lại chỉnh sửa';
        } else {
            player.pause();
            syncPlayer(true);
            if (previewToggleBtn) previewToggleBtn.textContent = '▶ Xem thử như video';
        }
    }
    previewToggleBtn?.addEventListener('click', () => togglePreviewMode());

    // =========================================================================
    // INSPECTOR CONTROLS (TEXT, IMAGE, BACKGROUND, THEME)
    // =========================================================================
    root.querySelectorAll('[data-studio-tab]').forEach((tabBtn) => {
        tabBtn.addEventListener('click', () => switchRightTab(tabBtn.dataset.studioTab));
    });

    root.querySelector('[data-el-input="text"]')?.addEventListener('input', (e) => {
        const el = currentElement();
        if (!el || el.kind !== 'text') return;
        el.text = e.target.value;
        syncPlayer(true);
    });

    root.querySelectorAll('[data-el-choice]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const el = currentElement();
            if (!el) return;
            pushUndo();
            el[btn.dataset.elChoice] = btn.dataset.val;
            renderContextualInspector();
            syncPlayer(true);
        });
    });

    root.querySelectorAll('[data-el-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const el = currentElement();
            if (!el) return;
            pushUndo();
            const prop = btn.dataset.elToggle;
            el[prop] = !el[prop];
            renderContextualInspector();
            syncPlayer(true);
        });
    });

    root.querySelectorAll('[data-el-size-delta]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const el = currentElement();
            if (!el || el.kind !== 'text') return;
            pushUndo();
            const delta = Number(btn.dataset.elSizeDelta);
            el.font_size = Number(Math.max(0.9, Math.min(9.5, Number(el.font_size || 2.4) + delta)).toFixed(2));
            renderContextualInspector();
            syncPlayer(true);
        });
    });

    root.querySelectorAll('[data-el-color]').forEach((sw) => {
        sw.addEventListener('click', () => {
            const el = currentElement();
            if (!el || el.kind !== 'text') return;
            pushUndo();
            el.color = sw.dataset.elColor || '';
            renderContextualInspector();
            syncPlayer(true);
        });
    });

    root.querySelector('[data-el-color-picker]')?.addEventListener('input', (e) => {
        const el = currentElement();
        if (!el || el.kind !== 'text') return;
        el.color = e.target.value;
        renderContextualInspector();
        syncPlayer(true);
    });

    function deleteSelectedElement() {
        const s = currentSlide();
        if (!s || !state.selectedElId) return;
        pushUndo();
        s.elements = s.elements.filter((item) => item.id !== state.selectedElId);
        state.selectedElId = null;
        renderAll();
        showToast('Đã xóa phần tử khỏi slide.');
    }

    root.querySelectorAll('[data-el-action]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const s = currentSlide();
            const el = currentElement();
            if (!s || !el) return;
            const act = btn.dataset.elAction;
            if (act === 'delete') {
                deleteSelectedElement();
                return;
            }
            pushUndo();
            if (act === 'center-x') el.x = Number((50 - el.w / 2).toFixed(2));
            if (act === 'center-y') el.y = Number((50 - el.h / 2).toFixed(2));
            if (act === 'front') el.z = Math.min(50, (Number(el.z) || 10) + 2);
            if (act === 'back') el.z = Math.max(1, (Number(el.z) || 10) - 2);
            if (act === 'dup') {
                const clone = Object.assign({}, el, {
                    id: `el-${Date.now()}`,
                    x: Math.min(85, Number(el.x) + 4),
                    y: Math.min(85, Number(el.y) + 4),
                    z: (Number(el.z) || 10) + 1,
                });
                s.elements.push(clone);
                state.selectedElId = clone.id;
            }
            renderAll();
        });
    });

    // Slide Background controls
    function setBgPanMode(active) {
        state.bgPanMode = Boolean(active);
        stageEl.classList.toggle('is-bg-pan-mode', state.bgPanMode);
        if (bgPanToggleBtn) {
            bgPanToggleBtn.classList.toggle('mayhen_slideshow_studio_btn--gold', state.bgPanMode);
            bgPanToggleBtn.textContent = state.bgPanMode
                ? '✓ Xong — Quay lại chỉnh chữ/ảnh'
                : '✋ Bật kéo di chuyển ảnh nền trực tiếp';
        }
        if (state.bgPanMode) {
            selectElement(null, false);
            showToast('Giữ chuột kéo ảnh nền lên/xuống/trái/phải ngay trên khung 16:9!');
        }
    }

    bgPanToggleBtn?.addEventListener('click', () => setBgPanMode(!state.bgPanMode));

    root.querySelectorAll('[data-bg-zoom-delta]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const s = currentSlide();
            if (!s) return;
            pushUndo();
            const delta = Number(btn.dataset.bgZoomDelta);
            s.photo_zoom = Math.max(100, Math.min(140, (Number(s.photo_zoom) || 108) + delta));
            syncPlayer(true);
            showToast(`Độ phóng ảnh nền: ${s.photo_zoom}%`);
        });
    });

    root.querySelector('[data-bg-reset-pos]')?.addEventListener('click', () => {
        const s = currentSlide();
        if (!s) return;
        pushUndo();
        s.photo_focus_x = 50;
        s.photo_focus_y = 35;
        s.photo_zoom = 108;
        syncPlayer(true);
        showToast('Đã căn giữa lại ảnh nền.');
    });

    root.querySelector('[data-slide-field="label"]')?.addEventListener('input', (e) => {
        const s = currentSlide();
        if (!s) return;
        s.label = e.target.value;
        renderSlideList();
    });

    root.querySelectorAll('[data-slide-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const s = currentSlide();
            if (!s) return;
            pushUndo();
            const key = btn.dataset.slidePreset;
            const val = btn.dataset.val;
            s[key] = ['overlay_opacity', 'duration_ms'].includes(key) ? Number(val) : val;
            renderSlideList();
            renderContextualInspector();
            syncPlayer(true);
        });
    });

    // Photo quick-pick (Element or Background)
    root.addEventListener('click', (e) => {
        const pick = e.target.closest('[data-pick-photo]');
        if (!pick) return;
        const url = pick.dataset.pickPhoto;
        const target = pick.dataset.pickTarget;
        pushUndo();
        if (target === 'element') {
            const el = currentElement();
            if (el && el.kind === 'image') {
                el.src = url;
            }
        } else {
            const s = currentSlide();
            if (s) s.photo_url = url;
        }
        renderAll();
    });

    // Direct photo upload (Element or Background)
    root.querySelectorAll('[data-ms-upload-target]').forEach((input) => {
        input.addEventListener('change', async () => {
            const file = input.files?.[0];
            if (!file) return;
            const target = input.dataset.msUploadTarget;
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
                pushUndo();
                if (target === 'element') {
                    const el = currentElement();
                    if (el && el.kind === 'image') el.src = uploadedUrl;
                } else {
                    const s = currentSlide();
                    if (s) s.photo_url = uploadedUrl;
                }
                renderAll();
                showToast('Đã cập nhật ảnh mới!');
            } catch {
                showToast('Lỗi kết nối khi tải ảnh.');
            } finally {
                input.value = '';
            }
        });
    });

    // Slide list actions
    slideListEl?.addEventListener('click', (e) => {
        const actBtn = e.target.closest('[data-slide-act]');
        if (actBtn) {
            e.stopPropagation();
            const idx = Number(actBtn.dataset.idx);
            const act = actBtn.dataset.slideAct;
            pushUndo();
            if (act === 'up' && idx > 0) {
                [state.slides[idx - 1], state.slides[idx]] = [state.slides[idx], state.slides[idx - 1]];
                state.selectedSlideIdx = idx - 1;
            } else if (act === 'down' && idx < state.slides.length - 1) {
                [state.slides[idx + 1], state.slides[idx]] = [state.slides[idx], state.slides[idx + 1]];
                state.selectedSlideIdx = idx + 1;
            } else if (act === 'dup' && state.slides.length < 20) {
                const clone = JSON.parse(JSON.stringify(state.slides[idx]));
                clone.id = `slide-${Date.now()}`;
                clone.label = `${clone.label || 'Slide'} (Bản sao)`;
                state.slides.splice(idx + 1, 0, clone);
                state.selectedSlideIdx = idx + 1;
            } else if (act === 'toggle') {
                state.slides[idx].enabled = state.slides[idx].enabled === false;
            } else if (act === 'del') {
                if (state.slides.length <= 1) {
                    showToast('Cần giữ lại ít nhất 1 slide.');
                    return;
                }
                state.slides.splice(idx, 1);
                state.selectedSlideIdx = Math.max(0, Math.min(state.selectedSlideIdx, state.slides.length - 1));
            }
            state.selectedElId = null;
            renderAll();
            return;
        }

        const item = e.target.closest('[data-slide-idx]');
        if (item) {
            state.selectedSlideIdx = Number(item.dataset.slideIdx);
            state.selectedElId = null;
            renderAll();
        }
    });

    root.querySelector('[data-ms-add-slide]')?.addEventListener('click', () => {
        if (state.slides.length >= 20) {
            showToast('Tối đa 20 slide cho mỗi bản trình chiếu.');
            return;
        }
        pushUndo();
        const nextNum = state.slides.length + 1;
        const newSlide = {
            id: `slide-${Date.now()}`,
            type: 'custom',
            label: `${nextNum}. Khoảnh khắc mới`,
            enabled: true,
            duration_ms: state.slideDurationMs,
            layout: 'hero_center',
            photo_url: state.photos[nextNum % Math.max(1, state.photos.length)] || FALLBACK_PHOTO,
            overlay_opacity: 45,
            animation: 'ken_burns_in',
            elements: [
                { id: `el-ey-${Date.now()}`, kind: 'text', role: 'eyebrow', x: 20, y: 24, w: 60, h: 10, z: 10, text: 'OUR MEMORIES', font: 'sans', font_size: 1.2, color: '', align: 'center', bold: true, italic: false, bg_style: 'none' },
                { id: `el-ti-${Date.now()}`, kind: 'text', role: 'title', x: 12, y: 36, w: 76, h: 16, z: 11, text: 'Khoảnh khắc đáng nhớ', font: 'serif', font_size: 4.8, color: '', align: 'center', bold: true, italic: false, bg_style: 'none' },
                { id: `el-bo-${Date.now()}`, kind: 'text', role: 'body', x: 20, y: 58, w: 60, h: 14, z: 12, text: 'Bấm đúp vào chữ để nhập lời nhắn của hai bạn.', font: 'sans', font_size: 1.45, color: '', align: 'center', bold: false, italic: false, bg_style: 'none' },
            ],
        };
        state.slides.push(newSlide);
        state.selectedSlideIdx = state.slides.length - 1;
        state.selectedElId = null;
        renderAll();
        showToast('Đã thêm slide mới.');
    });

    // Templates, Global & Theme
    root.querySelectorAll('[data-template-pick]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.templatePick;
            const tpl = state.templates[key];
            if (!tpl) return;
            state.templateKey = key;
            state.transitionStyle = tpl.transition_style || 'cinematic';
            state.themeConfig = Object.assign({}, tpl.theme_config || {});
            renderContextualInspector();
            syncPlayer(true);
            showToast(`Đã áp dụng mẫu "${tpl.name}" (giữ nguyên bố cục đã chỉnh).`);
        });
    });

    root.querySelectorAll('[data-global]').forEach((el) => {
        const update = () => {
            const key = el.dataset.global;
            if (key === 'title') state.title = el.value;
            if (key === 'music_url') state.musicUrl = el.value;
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

    root.querySelector('[data-ms-reset-slides]')?.addEventListener('click', async () => {
        if (!confirm('Đồng bộ lại 7 slide mặc định từ thông tin thiệp cưới hiện tại?')) return;
        try {
            const res = await fetch(data.reset_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                body: JSON.stringify({ template_key: state.templateKey }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                showToast(json.message || 'Không thể đồng bộ lại.');
                return;
            }
            pushUndo();
            state.slides = json.slides || [];
            state.slides.forEach((s) => ensureSlideElements(s));
            state.selectedSlideIdx = 0;
            state.selectedElId = null;
            renderAll();
            showToast('Đã đồng bộ lại slide từ thiệp cưới.');
        } catch {
            showToast('Lỗi kết nối khi đồng bộ lại.');
        }
    });

    // Save
    const saveBtn = root.querySelector('[data-ms-save]');
    saveBtn?.addEventListener('click', async () => {
        saveBtn.disabled = true;
        const oldText = saveBtn.textContent;
        saveBtn.textContent = 'Đang lưu...';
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
        } catch {
            showToast('Lỗi kết nối khi lưu.');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = oldText;
        }
    });

    root.querySelector('[data-ms-copy-link]')?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(data.public_url);
            showToast('Đã sao chép đường link trình chiếu 16:9!');
        } catch {
            showToast('Link: ' + data.public_url);
        }
    });

    renderAll();
});

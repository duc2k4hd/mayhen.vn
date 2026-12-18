/**
 * MAYHEN.VN — DEDICATED STANDALONE EVENT INVITATION STUDIO & 3D ENVELOPE JS
 * 100% Pure Vanilla JS • Zero External Libraries
 */

document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    /* =====================================================================
     * 1. SILKY 60FPS 4-LAYER REALISTIC PAPER ENVELOPE EXTRACTION ANIMATION
     *    (CHUẨN VIDEO MẪU: ĐÓNG KÍN -> MỞ NẮP -> RÚT NGANG -> XOAY ĐỨNG)
     * ===================================================================== */
    const stage3d = document.getElementById('mayhenEvent3dStage');
    const sheetElMetric = document.getElementById('mayhenEventStationerySheet');
    const pageRootEl = document.getElementById('mayhenEventPreviewRoot');
    const floatingToastEl = document.getElementById('mayhenEventFloatingToast');
    let envelopeAnimEndTimer = null;
    let envelopeClosePhaseTimer = null;
    let floatingToastTimer = null;
    let metricsRafId = null;

    function showFloatingToast(msg) {
        if (!floatingToastEl || !msg) return;
        floatingToastEl.textContent = msg;
        floatingToastEl.classList.add('is-visible');
        if (floatingToastTimer) window.clearTimeout(floatingToastTimer);
        floatingToastTimer = window.setTimeout(() => {
            floatingToastEl.classList.remove('is-visible');
            floatingToastTimer = null;
        }, 2400);
    }

    function syncEnvelopeStageMetricsNow() {
        metricsRafId = null;
        if (!stage3d || !sheetElMetric) return;

        const isMobile = window.innerWidth <= 580
            || stage3d.closest('.mayhen_event_studio_viewport_frame')?.getAttribute('data-viewport') === 'mobile';

        const stageWidth = stage3d.clientWidth || window.innerWidth;
        const envW = isMobile ? Math.min(stageWidth + 4, 382) : 500;
        const envH = isMobile ? Math.round(envW * 0.625) : 326;
        const envClosedY = isMobile ? 128 : 146;
        const envOpenY = isMobile ? 168 : 204;
        const envPullY = isMobile ? 202 : 254;
        const restScale = isMobile ? 1.02 : 1.04;
        const restCardY = isMobile ? 40 : 14;
        const bottomPeek = isMobile ? 16 : 24;
        const minStageH = isMobile ? 496 : 566;

        const cardW = sheetElMetric.offsetWidth || (isMobile ? Math.min(window.innerWidth - 20, 372) : 396);
        const cardH = sheetElMetric.offsetHeight || (isMobile ? 446 : 528);

        const targetStageH = Math.max(minStageH, cardH + restCardY + bottomPeek);
        const targetEnvRestY = Math.round(cardH + restCardY + 4);

        const insideScale = Math.min(isMobile ? 0.66 : 0.72, (envW - 40) / Math.max(1, cardH));
        const pullScale = Math.min(insideScale + 0.05, (envW - 24) / Math.max(1, cardH));

        const cardInsideY = (envClosedY + envH / 2) - (cardH / 2);
        const cardOpenY = (envOpenY + envH / 2) - (cardH / 2);
        const cardPullCenterY = envPullY + 24 - (cardW * pullScale) / 2;
        const cardPullY = cardPullCenterY - (cardH / 2);

        stage3d.style.setProperty('--mh-stage-h', `${targetStageH}px`);
        stage3d.style.setProperty('--mh-env-w', `${envW}px`);
        stage3d.style.setProperty('--mh-env-h', `${envH}px`);
        stage3d.style.setProperty('--mh-env-rest-scale', restScale.toFixed(2));
        stage3d.style.setProperty('--mh-env-y-rest', `${targetEnvRestY}px`);
        stage3d.style.setProperty('--mh-card-y-rest', `${restCardY}px`);
        stage3d.style.setProperty('--mh-card-inside-scale', insideScale.toFixed(3));
        stage3d.style.setProperty('--mh-card-pull-scale', pullScale.toFixed(3));
        stage3d.style.setProperty('--mh-card-y-inside', `${cardInsideY.toFixed(1)}px`);
        stage3d.style.setProperty('--mh-card-y-open', `${cardOpenY.toFixed(1)}px`);
        stage3d.style.setProperty('--mh-card-y-pull', `${cardPullY.toFixed(1)}px`);
    }

    function syncEnvelopeStageMetrics() {
        if (metricsRafId) return;
        metricsRafId = window.requestAnimationFrame(syncEnvelopeStageMetricsNow);
    }

    syncEnvelopeStageMetricsNow();
    window.addEventListener('resize', syncEnvelopeStageMetrics, { passive: true });

    if (typeof ResizeObserver !== 'undefined' && sheetElMetric) {
        const sheetObserver = new ResizeObserver(() => syncEnvelopeStageMetrics());
        sheetObserver.observe(sheetElMetric);
    }

    // Sinh hạt không khí (hoa mai/đào/sao vàng/bông tuyết) 100% GPU theo chủ đề sự kiện
    const ambientLayer = document.getElementById('mayhenEventAmbientLayer');
    if (ambientLayer && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const motif = (pageRootEl?.getAttribute('data-event-motif') || '').toLowerCase();
        const isFestive = motif.includes('tet') || motif.includes('lunar') || motif.includes('elder');
        const isWinter = motif.includes('christmas') || motif.includes('holly') || motif.includes('woodland');
        const isSpace = motif.includes('moon') || motif.includes('space') || motif.includes('graduation');

        const palette = isFestive
            ? ['#E57373', '#FFD54F', '#F48FB1', '#D84315']
            : isWinter
                ? ['#FFFFFF', '#E3F2FD', '#C8E6C9', '#FFE082']
                : isSpace
                    ? ['#FFE082', '#FFF8E1', '#90CAF9', '#CFA860']
                    : ['#CFA860', '#E8B4B8', '#F3D19C', '#D4A373'];

        const count = window.innerWidth <= 580 ? 10 : 14;
        for (let i = 0; i < count; i += 1) {
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('class', 'mayhen_event_ambient_particle');
            const sz = 10 + (i % 4) * 3;
            svg.setAttribute('width', String(sz));
            svg.setAttribute('height', String(sz));
            svg.style.left = `${(i * 9.1 + 3) % 94}%`;
            svg.style.setProperty('--mh-p-dur', `${12 + (i % 5) * 2.4}s`);
            svg.style.setProperty('--mh-p-delay', `${(i % 7) * -2.1}s`);
            svg.style.setProperty('--mh-p-sway', `${i % 2 === 0 ? 24 : -22}px`);
            svg.style.setProperty('--mh-p-opacity', isWinter ? '0.82' : '0.68');
            svg.style.color = palette[i % palette.length];

            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('fill', 'currentColor');
            if (isSpace || i % 3 === 0) {
                path.setAttribute('d', 'M12 2l2.2 6.8L21 11l-6.8 2.2L12 20l-2.2-6.8L3 11l6.8-2.2L12 2z');
            } else if (isWinter) {
                path.setAttribute('d', 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18z');
            } else {
                path.setAttribute('d', 'M12 3c2.4 3.4 4.5 6.4 4.5 9.6A4.5 4.5 0 0 1 12 17.5a4.5 4.5 0 0 1-4.5-4.9C7.5 9.4 9.6 6.4 12 3z');
            }
            svg.appendChild(path);
            ambientLayer.appendChild(svg);
        }
    }

    function clearEnvelopeTimers() {
        if (envelopeAnimEndTimer) {
            window.clearTimeout(envelopeAnimEndTimer);
            envelopeAnimEndTimer = null;
        }
        if (envelopeClosePhaseTimer) {
            window.clearTimeout(envelopeClosePhaseTimer);
            envelopeClosePhaseTimer = null;
        }
    }

    function startExtractionRun() {
        if (!stage3d) return;
        syncEnvelopeStageMetricsNow();
        stage3d.classList.remove('is-sealed', 'is-replay-resetting', 'is-extracted', 'is-playing-extract', 'is-envelope-hidden');
        window.requestAnimationFrame(() => {
            if (!stage3d) return;
            stage3d.classList.add('is-playing-extract');
            envelopeAnimEndTimer = window.setTimeout(() => {
                if (!stage3d) return;
                stage3d.classList.remove('is-playing-extract');
                stage3d.classList.add('is-extracted');
                envelopeAnimEndTimer = null;
            }, 2360);
        });
    }

    function playEnvelopeExtractionAnimation(needResetFade = true) {
        if (!stage3d) return;
        clearEnvelopeTimers();

        const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReducedMotion) {
            stage3d.classList.remove('is-sealed', 'is-replay-resetting', 'is-playing-extract', 'is-envelope-hidden');
            stage3d.classList.add('is-extracted');
            return;
        }

        if (needResetFade && stage3d.classList.contains('is-extracted')) {
            stage3d.classList.add('is-replay-resetting');

            envelopeClosePhaseTimer = window.setTimeout(() => {
                if (!stage3d) return;
                syncEnvelopeStageMetricsNow();
                stage3d.classList.remove('is-playing-extract', 'is-extracted', 'is-envelope-hidden');
                stage3d.classList.add('is-sealed');
                window.requestAnimationFrame(() => {
                    stage3d.classList.remove('is-replay-resetting');
                });

                envelopeClosePhaseTimer = window.setTimeout(() => {
                    envelopeClosePhaseTimer = null;
                    startExtractionRun();
                }, 220);
            }, 170);
            return;
        }

        startExtractionRun();
    }

    // Trang xem thiệp / link công khai: khởi đầu đóng kín (.is-sealed), tự động mở nắp & rút thiệp sau 160ms
    if (stage3d && !document.getElementById('mayhenEventStudioForm') && stage3d.dataset.initialState === 'is-sealed') {
        envelopeClosePhaseTimer = window.setTimeout(() => {
            envelopeClosePhaseTimer = null;
            playEnvelopeExtractionAnimation(false);
        }, 160);
    }

    document.querySelectorAll('[data-event-toggle-envelope]').forEach((btn) => {
        btn.addEventListener('click', () => {
            playEnvelopeExtractionAnimation(true);
        });
    });

    // Nút bật/tắt hiệu ứng hạt bay (Ambient Particles)
    document.querySelectorAll('[data-event-toggle-ambient]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!pageRootEl) return;
            const isOff = pageRootEl.classList.toggle('is-ambient-off');
            btn.classList.toggle('is-active', !isOff);
            btn.setAttribute('aria-pressed', String(!isOff));
            showFloatingToast(isOff ? 'Đã tạm tắt hiệu ứng hoa rơi' : '✦ Đã bật hiệu ứng hoa rơi mượt mà');
        });
    });

    // Nút bật/tắt chế độ Chữ Lớn (Aa) dễ đọc cho người lớn tuổi
    document.querySelectorAll('[data-event-toggle-large-text]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!pageRootEl) return;
            const isLarge = pageRootEl.classList.toggle('is-large-text');
            btn.classList.toggle('is-active', isLarge);
            btn.setAttribute('aria-pressed', String(isLarge));
            syncEnvelopeStageMetrics();
            showFloatingToast(isLarge ? 'Aa Đã bật cỡ chữ lớn dễ đọc' : 'Aa Đã về cỡ chữ tiêu chuẩn');
        });
    });

    // Nút Chia Sẻ / Sao Chép Link 1 chạm
    async function copyTextSafely(text) {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
                return true;
            }
        } catch (_e) {}
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        let ok = false;
        try { ok = document.execCommand('copy'); } catch (_e) {}
        document.body.removeChild(ta);
        return ok;
    }

    document.querySelectorAll('[data-event-share-card]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = pageRootEl?.getAttribute('data-event-share-url') || window.location.href;
            const title = pageRootEl?.getAttribute('data-event-share-title') || document.title;
            if (navigator.share) {
                try {
                    await navigator.share({ title, url });
                    return;
                } catch (_e) {}
            }
            const copied = await copyTextSafely(url);
            showFloatingToast(copied ? '✓ Đã sao chép đường dẫn thiệp để gửi Zalo!' : 'Không thể sao chép tự động, vui lòng chép từ thanh địa chỉ.');
        });
    });

    // Nút Sao Chép Số Tài Khoản trong Popup Lì Xì / VietQR
    document.querySelectorAll('[data-copy-event-bank]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const stkEl = document.querySelector('#mayhenEventGiftPopup [data-event-sync="bank_account_number"]');
            const stk = (stkEl?.textContent || '').trim();
            if (!stk) return;
            const ok = await copyTextSafely(stk);
            const orig = btn.textContent;
            btn.textContent = ok ? '✓ Đã Sao Chép STK!' : 'Vui lòng chép thủ công';
            showFloatingToast(ok ? `✓ Đã sao chép số tài khoản ${stk}` : 'Không thể sao chép số tài khoản.');
            window.setTimeout(() => {
                btn.textContent = orig || 'Sao Chép Số Tài Khoản';
            }, 2200);
        });
    });

    // Mở / đóng Popup RSVP, Popup Lì xì VietQR & Popup Đổi mẫu nhanh (hỗ trợ click nền + phím Esc)
    const rsvpPopup = document.getElementById('mayhenEventRsvpPopup');
    const giftPopup = document.getElementById('mayhenEventGiftPopup');
    const switcherModal = document.getElementById('mayhenEventTemplateSwitcherModal');
    const allPopups = [rsvpPopup, giftPopup, switcherModal].filter(Boolean);

    function closeAllEventPopups() {
        allPopups.forEach((m) => m.classList.remove('is-open'));
    }

    document.querySelectorAll('[data-open-event-popup]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const type = btn.getAttribute('data-open-event-popup');
            closeAllEventPopups();
            if (type === 'rsvp' && rsvpPopup) rsvpPopup.classList.add('is-open');
            if (type === 'gift' && giftPopup) giftPopup.classList.add('is-open');
        });
    });

    const btnOpenSwitcher = document.getElementById('btnOpenTemplateSwitcherModal');
    if (btnOpenSwitcher && switcherModal) {
        btnOpenSwitcher.addEventListener('click', () => {
            closeAllEventPopups();
            switcherModal.classList.add('is-open');
            const searchIn = document.getElementById('evtSwitcherSearchInput');
            if (searchIn) window.setTimeout(() => searchIn.focus(), 120);
        });
    }

    document.querySelectorAll('[data-close-event-popup]').forEach((btn) => {
        btn.addEventListener('click', closeAllEventPopups);
    });

    allPopups.forEach((overlay) => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closeAllEventPopups();
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllEventPopups();
    });

    // Tìm kiếm tức thì không dấu trong Modal Đổi Mẫu Studio
    const switcherSearch = document.getElementById('evtSwitcherSearchInput');
    if (switcherSearch) {
        const foldVn = (s) => String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/Đ/g, 'd').toLowerCase();
        switcherSearch.addEventListener('input', () => {
            const q = foldVn(switcherSearch.value.trim());
            document.querySelectorAll('#mayhenEventSwitcherGrid [data-switcher-search]').forEach((item) => {
                const hay = foldVn(item.getAttribute('data-switcher-search'));
                item.style.display = (!q || hay.includes(q)) ? '' : 'none';
            });
        });
    }

    /* =====================================================================
     * 2. DEDICATED STANDALONE 6-TAB STUDIO & REALTIME STATIONERY SYNC
     * ===================================================================== */
    const studioApp = document.getElementById('mayhenEventStudioApp');
    const studioForm = document.getElementById('mayhenEventStudioForm');
    const previewRoot = document.getElementById('mayhenEventPreviewRoot');
    if (!studioForm || !previewRoot) return;

    const saveStatusText = document.getElementById('mayhenEventStudioSaveText');
    function markDirtyStatus(label = 'Đang chỉnh sửa trực tiếp...') {
        if (saveStatusText) saveStatusText.textContent = label;
    }

    // Chuyển đổi 6 Tab trong Studio
    const tabBtns = document.querySelectorAll('[data-event-tab-btn]');
    const tabPanels = document.querySelectorAll('[data-event-tab-panel]');

    function activateStudioTab(targetTab) {
        tabBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-event-tab-btn') === targetTab));
        tabPanels.forEach((p) => p.classList.toggle('is-active', p.getAttribute('data-event-tab-panel') === targetTab));
    }

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetTab = btn.getAttribute('data-event-tab-btn');
            if (targetTab) activateStudioTab(targetTab);
            if (studioApp && window.innerWidth <= 980) {
                studioApp.setAttribute('data-mobile-mode', 'edit');
                document.querySelectorAll('[data-mobile-view-btn]').forEach((mb) => {
                    mb.classList.toggle('is-active', mb.getAttribute('data-mobile-view-btn') === 'edit');
                });
            }
        });
    });

    // Chuyển đổi chế độ trên Mobile & Tablet (Bảng Chỉnh Sửa vs Xem Thiệp 3D)
    document.querySelectorAll('[data-mobile-view-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const viewMode = btn.getAttribute('data-mobile-view-btn') || 'edit';
            if (studioApp) studioApp.setAttribute('data-mobile-mode', viewMode);
            document.querySelectorAll('[data-mobile-view-btn]').forEach((b) => b.classList.toggle('is-active', b === btn));
        });
    });

    // Công cụ Thanh Topbar: Chuyển khung Desktop / Mobile, Thu phóng (Zoom) & Ẩn/Hiện Phong Bì
    const viewportFrame = document.getElementById('mayhenEventStudioViewportFrame');
    document.querySelectorAll('[data-studio-viewport]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const vp = btn.getAttribute('data-studio-viewport') || 'desktop';
            if (viewportFrame) viewportFrame.setAttribute('data-viewport', vp);
            document.querySelectorAll('[data-studio-viewport]').forEach((b) => b.classList.toggle('is-active', b === btn));
            window.requestAnimationFrame(syncEnvelopeStageMetrics);
        });
    });

    document.querySelectorAll('[data-studio-zoom]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const scale = btn.getAttribute('data-studio-zoom') || '1';
            if (viewportFrame) viewportFrame.style.transform = `scale(${scale})`;
            document.querySelectorAll('[data-studio-zoom]').forEach((b) => b.classList.toggle('is-active', b === btn));
        });
    });

    const btnToggleEnvelopeVis = document.getElementById('btnStudioToggleEnvelopeVisibility');
    if (btnToggleEnvelopeVis && stage3d) {
        btnToggleEnvelopeVis.addEventListener('click', () => {
            stage3d.classList.toggle('is-envelope-hidden');
            btnToggleEnvelopeVis.classList.toggle('is-active', stage3d.classList.contains('is-envelope-hidden'));
        });
    }

    function formatVietnameseDateDots(isoDate) {
        const m = String(isoDate || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!m) return isoDate || '';
        return `${m[3]} . ${m[2]} . ${m[1]}`;
    }

    // Đồng bộ trực tiếp từng ô input sang khung thiệp bên phải
    function syncTextTarget(key, val) {
        document.querySelectorAll(`[data-event-sync="${key}"]`).forEach((target) => {
            if (key === 'event_date') {
                target.textContent = formatVietnameseDateDots(val);
            } else if (key === 'map_url') {
                if (target.tagName === 'A') {
                    target.setAttribute('href', val || '#');
                }
            } else {
                target.textContent = val;
            }
        });
        markDirtyStatus();
    }

    studioForm.querySelectorAll('[data-event-input]').forEach((inputEl) => {
        inputEl.addEventListener('input', () => {
            const key = inputEl.getAttribute('data-event-input');
            if (key) syncTextTarget(key, inputEl.value);
        });
    });

    // CHẠM TRỰC TIẾP VÀO CHỮ TRÊN MẶT THIỆP ĐỂ NHẢY ĐẾN ĐÚNG TAB & Ô NHẬP (CLICK-TO-EDIT)
    const venueFieldKeys = new Set(['event_date', 'party_time', 'lunar_note', 'venue_name', 'venue_address', 'map_url']);
    previewRoot.querySelectorAll('[data-studio-click-edit]').forEach((clickableEl) => {
        clickableEl.addEventListener('click', (ev) => {
            ev.stopPropagation();
            const fieldKey = clickableEl.getAttribute('data-studio-click-edit');
            if (!fieldKey) return;

            const targetTab = venueFieldKeys.has(fieldKey) ? 'venue' : 'content';
            activateStudioTab(targetTab);

            const targetInput = studioForm.querySelector(`[data-event-input="${fieldKey}"]`);
            if (targetInput) {
                targetInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                targetInput.focus();
                targetInput.classList.add('mayhen_event_input_flash');
                setTimeout(() => {
                    targetInput.classList.remove('mayhen_event_input_flash');
                }, 1200);
            }
        });
    });

    // Kho Gợi Ý Lời Mời & Lời Chúc Chuẩn Văn Hóa Việt 1 Chạm
    document.querySelectorAll('[data-wording-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const badge = btn.getAttribute('data-preset-badge') || '';
            const sub = btn.getAttribute('data-preset-sub') || '';
            const msg = btn.getAttribute('data-preset-msg') || '';

            const badgeIn = studioForm.querySelector('[name="event_badge"]');
            const subIn = studioForm.querySelector('[name="sub_host_name"]');
            const msgIn = studioForm.querySelector('[name="invitation_message"]');

            if (badgeIn && badge) { badgeIn.value = badge; syncTextTarget('event_badge', badge); }
            if (subIn && sub) { subIn.value = sub; syncTextTarget('sub_host_name', sub); }
            if (msgIn && msg) { msgIn.value = msg; syncTextTarget('invitation_message', msg); }
        });
    });

    function replacePrefixClass(el, prefix, newVal) {
        if (!el) return;
        const regex = new RegExp(`\\b${prefix}[a-z0-9-]+`, 'g');
        el.className = el.className.replace(regex, '').trim() + ` ${prefix}${newVal}`;
    }

    // 1. Đổi Bảng Màu Chủ Đạo
    const paletteInput = document.getElementById('evtColorPaletteInput');
    function applyPalette(val) {
        if (!val) return;
        if (paletteInput) paletteInput.value = val;
        document.querySelectorAll('[data-event-palette-btn]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-event-palette-btn') === val));
        replacePrefixClass(previewRoot, 'mayhen_event_palette_', val);
        markDirtyStatus();
    }
    document.querySelectorAll('[data-event-palette-btn]').forEach((btn) => {
        btn.addEventListener('click', () => applyPalette(btn.getAttribute('data-event-palette-btn')));
    });

    // 2. Đổi Màu Vỏ Phong Bì 3D (Envelope Color)
    const envColorInput = document.getElementById('evtEnvelopeColorInput');
    function applyEnvelopeColor(val) {
        if (!val) return;
        if (envColorInput) envColorInput.value = val;
        document.querySelectorAll('[data-event-env-color-btn]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-event-env-color-btn') === val));
        replacePrefixClass(previewRoot, 'mayhen_event_env_', val);
        markDirtyStatus();
    }
    document.querySelectorAll('[data-event-env-color-btn]').forEach((btn) => {
        btn.addEventListener('click', () => applyEnvelopeColor(btn.getAttribute('data-event-env-color-btn')));
    });

    // 3. Đổi Hoa Văn Lớp Lót Phong Bì (Envelope Liner)
    const envLinerInput = document.getElementById('evtEnvelopeLinerInput');
    function applyEnvelopeLiner(val) {
        if (!val) return;
        if (envLinerInput) envLinerInput.value = val;
        document.querySelectorAll('[data-event-liner-btn]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-event-liner-btn') === val));
        document.querySelectorAll('[data-liner-sync="true"]').forEach((targetEl) => {
            replacePrefixClass(targetEl, 'mayhen_event_liner_', val);
        });
        markDirtyStatus();
    }
    document.querySelectorAll('[data-event-liner-btn]').forEach((btn) => {
        btn.addEventListener('click', () => applyEnvelopeLiner(btn.getAttribute('data-event-liner-btn')));
    });

    // 4. Đổi Khuôn Cắt & Viền Mặt Thiệp (Card Border)
    const borderInput = document.getElementById('evtCardBorderInput');
    const sheetEl = document.getElementById('mayhenEventStationerySheet');
    function applyCardBorder(val) {
        if (!val) return;
        if (borderInput) borderInput.value = val;
        document.querySelectorAll('[data-event-border-btn]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-event-border-btn') === val));
        replacePrefixClass(sheetEl, 'mayhen_event_border_', val);
        markDirtyStatus();
    }
    document.querySelectorAll('[data-event-border-btn]').forEach((btn) => {
        btn.addEventListener('click', () => applyCardBorder(btn.getAttribute('data-event-border-btn')));
    });

    // 5. Đổi Khung Tranh Minh Họa Sự Kiện (Artwork Motif Scene)
    const motifInput = document.getElementById('evtArtworkMotifInput');
    const sceneLayer = document.getElementById('mayhenEventCardSceneLayer');
    function applyArtworkMotif(val) {
        if (!val) return;
        if (motifInput) motifInput.value = val;
        document.querySelectorAll('[data-event-motif-btn]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-event-motif-btn') === val));
        const tplNode = document.querySelector(`#mayhenEventSceneTemplatesBank template[data-scene-template="${val}"]`);
        if (tplNode && sceneLayer) {
            sceneLayer.innerHTML = tplNode.innerHTML;
        }
        markDirtyStatus();
    }
    document.querySelectorAll('[data-event-motif-btn]').forEach((btn) => {
        btn.addEventListener('click', () => applyArtworkMotif(btn.getAttribute('data-event-motif-btn')));
    });

    // 6. Đổi Phông Nền Sân Khấu (Backdrop)
    const backdropInput = document.getElementById('evtBackdropInput');
    function applyBackdrop(val) {
        if (!val) return;
        if (backdropInput) backdropInput.value = val;
        previewRoot.style.backgroundImage = '';
        document.querySelectorAll('[data-event-backdrop-btn]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-event-backdrop-btn') === val));
        replacePrefixClass(previewRoot, 'mayhen_event_backdrop_', val);
        markDirtyStatus();
    }
    document.querySelectorAll('[data-event-backdrop-btn]').forEach((btn) => {
        btn.addEventListener('click', () => applyBackdrop(btn.getAttribute('data-event-backdrop-btn')));
    });

    // 7. Đổi Phông Chữ Mặt Thiệp (Font Style)
    const fontInput = document.getElementById('evtFontStyleInput');
    document.querySelectorAll('[data-event-font-btn]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const val = btn.getAttribute('data-event-font-btn');
            if (!val) return;
            if (fontInput) fontInput.value = val;
            document.querySelectorAll('[data-event-font-btn]').forEach((b) => b.classList.toggle('is-active', b === btn));
            replacePrefixClass(previewRoot, 'mayhen_event_font_', val);
            markDirtyStatus();
        });
    });

    // 8. Nút Phối Màu Đẹp Ngẫu Nhiên (Magic Shuffle) trên Topbar
    const curatedCombos = [
        { palette: 'dusty-rose', env: 'blush-pink', liner: 'berry-dots', border: 'scalloped-wave', backdrop: 'silk-cream' },
        { palette: 'ruby', env: 'crimson-red', liner: 'lunar-clouds', border: 'lunar-brocade', backdrop: 'festive-velvet' },
        { palette: 'sage-green', env: 'forest-green', liner: 'gold-foil', border: 'pine-garland', backdrop: 'silk-cream' },
        { palette: 'royal-navy', env: 'midnight-navy', liner: 'starry-night', border: 'lantern-arch', backdrop: 'moonlight-navy' },
        { palette: 'warm-amber', env: 'imperial-gold', liner: 'gold-foil', border: 'gold-double', backdrop: 'warm-walnut' },
        { palette: 'ruby', env: 'crimson-red', liner: 'candy-stripe', border: 'candy-stripe', backdrop: 'silk-cream' },
    ];
    let comboIndex = 0;
    function triggerMagicShuffle() {
        const combo = curatedCombos[comboIndex % curatedCombos.length];
        comboIndex += 1;
        applyPalette(combo.palette);
        applyEnvelopeColor(combo.env);
        applyEnvelopeLiner(combo.liner);
        applyCardBorder(combo.border);
        applyBackdrop(combo.backdrop);
        showStudioMessage('✦ Đã phối bộ Phong bì & Mặt thiệp hài hòa mới!');
    }
    const btnMagicShuffle = document.getElementById('btnStudioMagicShuffle');
    if (btnMagicShuffle) {
        btnMagicShuffle.addEventListener('click', triggerMagicShuffle);
    }
    document.querySelectorAll('[data-trigger-magic-shuffle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            triggerMagicShuffle();
            if (studioApp && window.innerWidth <= 980) {
                studioApp.setAttribute('data-mobile-mode', 'stage');
                document.querySelectorAll('[data-mobile-view-btn]').forEach((mb) => {
                    mb.classList.toggle('is-active', mb.getAttribute('data-mobile-view-btn') === 'stage');
                });
                syncEnvelopeStageMetrics();
            }
        });
    });

    // 9. Tải ảnh riêng lên mặt thiệp (Custom Photo Upload)
    const photoFileInput = document.getElementById('evtCustomPhotoFile');
    const photoDataInput = document.getElementById('evtCustomPhotoDataInput');
    const photoPreviewWrap = document.getElementById('evtCustomPhotoPreviewWrap');
    const photoPreviewImg = document.getElementById('evtCustomPhotoPreviewImg');
    const btnClearPhoto = document.getElementById('btnClearEventCustomPhoto');

    if (photoFileInput) {
        photoFileInput.addEventListener('change', () => {
            const file = photoFileInput.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                const dataUrl = String(ev.target?.result || '');
                if (photoDataInput) photoDataInput.value = dataUrl;
                if (photoPreviewImg) photoPreviewImg.src = dataUrl;
                if (photoPreviewWrap) photoPreviewWrap.style.display = 'block';
                if (btnClearPhoto) btnClearPhoto.style.display = 'inline-flex';
                markDirtyStatus();
            };
            reader.readAsDataURL(file);
        });
    }

    if (btnClearPhoto) {
        btnClearPhoto.addEventListener('click', () => {
            if (photoDataInput) photoDataInput.value = '';
            if (photoFileInput) photoFileInput.value = '';
            if (photoPreviewWrap) photoPreviewWrap.style.display = 'none';
            btnClearPhoto.style.display = 'none';
            markDirtyStatus();
        });
    }

    // 10. Công tắc Bật/Tắt Thời gian & Địa điểm tiệc, RSVP & VietQR
    const showVenueCheckbox = document.getElementById('evtShowDatetimeVenue');
    const datetimeSection = document.getElementById('evtPreviewDatetimeSection');
    const venueSection = document.getElementById('evtPreviewVenueSection');
    if (showVenueCheckbox) {
        showVenueCheckbox.addEventListener('change', () => {
            const show = showVenueCheckbox.checked;
            if (datetimeSection) datetimeSection.style.display = show ? 'block' : 'none';
            if (venueSection) venueSection.style.display = show ? 'inline-flex' : 'none';
            markDirtyStatus();
        });
    }

    const qrCheckbox = document.getElementById('evtEnableGiftQr');
    const qrConfigFields = document.getElementById('evtGiftQrConfigFields');
    const qrPreviewBox = document.getElementById('evtPreviewGiftQrBox');
    if (qrCheckbox) {
        qrCheckbox.addEventListener('change', () => {
            const enabled = qrCheckbox.checked;
            if (qrConfigFields) qrConfigFields.style.display = enabled ? 'block' : 'none';
            if (qrPreviewBox) qrPreviewBox.style.display = enabled ? 'inline-flex' : 'none';
            markDirtyStatus();
        });
    }

    const rsvpCheckbox = document.getElementById('evtEnableRsvp');
    const rsvpPreviewBox = document.getElementById('evtPreviewRsvpBox');
    if (rsvpCheckbox) {
        rsvpCheckbox.addEventListener('change', () => {
            if (rsvpPreviewBox) rsvpPreviewBox.style.display = rsvpCheckbox.checked ? 'inline-flex' : 'none';
            markDirtyStatus();
        });
    }

    // 11. Tab 6: Tạo Danh Sách Link Cá Nhân Hóa Hàng Loạt Cho Khách Mời
    const batchGuestsTextarea = document.getElementById('evtBatchGuestNamesInput');
    const btnGenBatchGuests = document.getElementById('btnGenerateBatchGuestLinks');
    const batchGuestsContainer = document.getElementById('evtBatchGuestItemsContainer');

    function renderBatchGuestItems() {
        if (!batchGuestsTextarea || !batchGuestsContainer) return;
        const lines = batchGuestsTextarea.value
            .split(/\r?\n/)
            .map((s) => s.trim())
            .filter(Boolean);

        batchGuestsContainer.innerHTML = '';
        lines.forEach((guestName) => {
            const row = document.createElement('div');
            row.style.cssText = 'display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;border-radius:10px;background:#FFFFFF;border:1px solid #E5DDD0;';

            const nameSpan = document.createElement('strong');
            nameSpan.style.cssText = 'font-size:12px;color:#1F1D1A;';
            nameSpan.textContent = guestName;

            const actions = document.createElement('div');
            actions.style.cssText = 'display:flex;gap:6px;flex-shrink:0;';

            const btnPreviewGuest = document.createElement('button');
            btnPreviewGuest.type = 'button';
            btnPreviewGuest.className = 'mayhen_event_btn_outline';
            btnPreviewGuest.style.cssText = 'padding:4px 8px;font-size:11px;';
            btnPreviewGuest.textContent = 'Xem trên thiệp';
            btnPreviewGuest.addEventListener('click', () => {
                syncTextTarget('guest_preview', guestName);
                const guestIn = studioForm.querySelector('[data-event-input="guest_preview"]');
                if (guestIn) guestIn.value = guestName;
            });

            actions.appendChild(btnPreviewGuest);
            row.appendChild(nameSpan);
            row.appendChild(actions);
            batchGuestsContainer.appendChild(row);
        });
    }

    if (btnGenBatchGuests) {
        btnGenBatchGuests.addEventListener('click', () => {
            renderBatchGuestItems();
            showStudioMessage('✓ Đã tạo danh sách khách mời cá nhân hóa!');
        });
        renderBatchGuestItems();
    }

    /* =====================================================================
     * 3. SAVE DRAFT, AUTH RETURN SAFETY & TIER-QUOTA PUBLISH
     * ===================================================================== */
    const draftIdInput = document.getElementById('evtDraftIdInput');
    const statusToast = document.getElementById('mayhenEventStudioToast');
    const planChipEl = document.getElementById('mayhenEventPlanChip');

    const proGateModal = document.getElementById('mayhenEventProModal');
    const proGatePill = document.getElementById('mayhenEventProModalPill');
    const proGateTitle = document.getElementById('mayhenEventProModalTitle');
    const proGateMsg = document.getElementById('mayhenEventProModalMessage');
    const proGatePrimaryBtn = document.getElementById('mayhenEventProModalPrimaryBtn');
    const proGateSecondaryBtn = document.getElementById('mayhenEventProModalSecondaryBtn');

    const publishedModal = document.getElementById('mayhenEventPublishedModal');
    const publishedUrlInput = document.getElementById('mayhenEventPublishedUrl');
    const publishedGuestInput = document.getElementById('mayhenEventGuestNameInput');
    const publishedOpenLink = document.getElementById('mayhenEventOpenPublicLink');
    const btnCopyPublishedLink = document.getElementById('btnCopyEventPublishedUrl');

    let basePublicUrl = '';
    const templateSlugVal = studioForm.querySelector('input[name="template_slug"]')?.value || '';
    const backupStorageKey = templateSlugVal ? `mayhen_event_studio_backup_${templateSlugVal}` : '';

    function showStudioMessage(text) {
        if (!statusToast) return;
        statusToast.textContent = text;
        statusToast.style.display = 'block';
        setTimeout(() => {
            statusToast.style.display = 'none';
        }, 4200);
    }

    function updatePlanChip(quota) {
        if (!planChipEl || !quota || !quota.chip_label) return;
        planChipEl.textContent = quota.chip_label;
        planChipEl.classList.toggle('is-pro', Boolean(quota.can_publish));
    }

    function backupDraftPayloadToSession(payload) {
        if (!backupStorageKey) return;
        try {
            const safeClone = { ...payload };
            // Tránh tràn hạn mức sessionStorage nếu ảnh base64 quá lớn
            if (typeof safeClone.custom_photo_data === 'string' && safeClone.custom_photo_data.length > 250000) {
                safeClone.custom_photo_data = '';
            }
            window.sessionStorage.setItem(backupStorageKey, JSON.stringify(safeClone));
        } catch (_e) {}
    }

    function syncDraftIdIntoUrl(draftId) {
        if (!draftId || !window.history || !window.history.replaceState) return;
        try {
            const u = new URL(window.location.href);
            u.searchParams.set('draft', String(draftId));
            u.searchParams.delete('claim');
            u.searchParams.delete('intent');
            window.history.replaceState({}, '', u.toString());
        } catch (_e) {}
    }

    function openGateModal({ pill, title, message, primaryText, primaryHref, secondaryText, secondaryHref }) {
        if (proGatePill && pill) proGatePill.textContent = pill;
        if (proGateTitle && title) proGateTitle.textContent = title;
        if (proGateMsg && message) proGateMsg.textContent = message;

        if (proGatePrimaryBtn) {
            if (primaryHref && primaryText) {
                proGatePrimaryBtn.href = primaryHref;
                proGatePrimaryBtn.textContent = primaryText;
                proGatePrimaryBtn.style.display = '';
            } else {
                proGatePrimaryBtn.style.display = 'none';
            }
        }

        if (proGateSecondaryBtn) {
            if (secondaryHref && secondaryText) {
                proGateSecondaryBtn.href = secondaryHref;
                proGateSecondaryBtn.textContent = secondaryText;
                proGateSecondaryBtn.style.display = '';
            } else {
                proGateSecondaryBtn.style.display = 'none';
            }
        }

        if (proGateModal) proGateModal.classList.add('is-open');
    }

    // Nếu vừa đăng nhập quay lại đúng bản nháp đã lưu -> dọn URL gọn và thông báo rõ ràng
    if (studioApp) {
        const returnedIntent = studioApp.getAttribute('data-returned-intent') || '';
        const draftRestored = studioApp.getAttribute('data-draft-restored') === '1';
        if (draftRestored && returnedIntent) {
            if (backupStorageKey) {
                try { window.sessionStorage.removeItem(backupStorageKey); } catch (_e) {}
            }
            if (draftIdInput?.value) {
                syncDraftIdIntoUrl(draftIdInput.value);
            }
            markDirtyStatus('Đã khôi phục bản thiết kế an toàn');
            showStudioMessage(
                returnedIntent === 'publish'
                    ? '✓ Chào mừng bạn quay lại! Toàn bộ dữ liệu thiệp đã được giữ nguyên — hãy bấm «Xuất Bản & Lấy Link».'
                    : '✓ Chào mừng bạn quay lại! Toàn bộ bản nháp thiết kế của bạn đã được lưu vào tài khoản.'
            );
        }
    }

    function collectFormPayload() {
        const fd = new FormData(studioForm);
        return {
            draft_id: draftIdInput?.value ? Number(draftIdInput.value) : null,
            template_slug: fd.get('template_slug'),
            title: fd.get('title'),
            event_badge: fd.get('event_badge'),
            host_name: fd.get('host_name'),
            sub_host_name: fd.get('sub_host_name'),
            invitation_message: fd.get('invitation_message'),
            event_date: fd.get('event_date'),
            welcome_time: fd.get('welcome_time'),
            party_time: fd.get('party_time'),
            lunar_note: fd.get('lunar_note'),
            venue_name: fd.get('venue_name'),
            venue_address: fd.get('venue_address'),
            map_url: fd.get('map_url'),
            dresscode_note: fd.get('dresscode_note'),
            color_palette: fd.get('color_palette'),
            envelope_color: fd.get('envelope_color'),
            envelope_liner: fd.get('envelope_liner'),
            card_border: fd.get('card_border'),
            artwork_motif: fd.get('artwork_motif'),
            backdrop: fd.get('backdrop'),
            font_style: fd.get('font_style'),
            custom_photo_data: fd.get('custom_photo_data'),
            rsvp_question: fd.get('rsvp_question'),
            show_datetime_venue: showVenueCheckbox ? showVenueCheckbox.checked : true,
            enable_rsvp: rsvpCheckbox ? rsvpCheckbox.checked : true,
            enable_gift_qr: qrCheckbox ? qrCheckbox.checked : false,
            bank_name: fd.get('bank_name'),
            bank_account_number: fd.get('bank_account_number'),
            bank_account_holder: fd.get('bank_account_holder'),
            gift_note: fd.get('gift_note'),
        };
    }

    async function handleSaveDraft() {
        const saveBtns = document.querySelectorAll('[data-trigger-save-draft]');
        saveBtns.forEach((b) => { b.disabled = true; });
        markDirtyStatus('Đang lưu bản nháp...');
        const payload = collectFormPayload();
        try {
            const res = await fetch('/thiep-su-kien/luu-nhap', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                if (draftIdInput && data.draft_id) {
                    draftIdInput.value = String(data.draft_id);
                    syncDraftIdIntoUrl(data.draft_id);
                }
                if (data.quota) updatePlanChip(data.quota);

                if (data.requires_login && data.login_url) {
                    backupDraftPayloadToSession(payload);
                    markDirtyStatus('Đã lưu tạm • Đăng nhập để giữ vĩnh viễn');
                    openGateModal({
                        pill: '✦ LƯU THIỆP VÀO TÀI KHOẢN ✦',
                        title: 'Bản Thiết Kế Đã Lưu Tạm An Toàn!',
                        message: data.message,
                        primaryText: 'Đăng Nhập & Quay Lại Tiếp Tục →',
                        primaryHref: data.login_url,
                        secondaryText: data.register_url ? 'Chưa có tài khoản? Đăng Ký Miễn Phí (Tặng 1 Thiệp)' : '',
                        secondaryHref: data.register_url || '',
                    });
                    return;
                }

                markDirtyStatus('Đã lưu nháp vào tài khoản');
                showStudioMessage(data.message || '✓ Đã lưu bản nháp thiết kế thiệp của bạn!');
            } else {
                markDirtyStatus('Chưa lưu được');
                showStudioMessage(data.message || 'Vui lòng kiểm tra lại thông tin.');
            }
        } catch (_e) {
            markDirtyStatus('Lỗi kết nối');
            showStudioMessage('Không thể kết nối máy chủ, vui lòng thử lại.');
        } finally {
            saveBtns.forEach((b) => { b.disabled = false; });
        }
    }

    async function handlePublishPro() {
        const pubBtns = document.querySelectorAll('[data-trigger-publish-pro]');
        pubBtns.forEach((b) => { b.disabled = true; });
        markDirtyStatus('Đang kiểm tra hạn mức & xuất bản...');
        const payload = collectFormPayload();
        try {
            const res = await fetch('/thiep-su-kien/xuat-ban', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();

            if (data.draft_id && draftIdInput) {
                draftIdInput.value = String(data.draft_id);
                syncDraftIdIntoUrl(data.draft_id);
            }
            if (data.quota) updatePlanChip(data.quota);

            if (res.status === 401) {
                backupDraftPayloadToSession(payload);
                markDirtyStatus('Đã lưu tạm • Cần đăng nhập để xuất link');
                openGateModal({
                    pill: '✦ ĐĂNG NHẬP ĐỂ XUẤT BẢN LINK ✦',
                    title: 'Bản Thiết Kế Đã Được Giữ An Toàn!',
                    message: data.message,
                    primaryText: 'Đăng Nhập & Quay Lại Xuất Bản →',
                    primaryHref: data.login_url,
                    secondaryText: data.register_url ? 'Đăng Ký Tài Khoản Mới (Được Tạo 1 Thiệp Premium)' : '',
                    secondaryHref: data.register_url || '',
                });
                return;
            }

            if (res.status === 403) {
                if (data.code === 'EVENT_QUOTA_DAILY_EXCEEDED') {
                    markDirtyStatus('Đã dùng hết 5/5 thiệp hôm nay');
                    openGateModal({
                        pill: '✦ GIỚI HẠN TRONG NGÀY (GÓI PRO) ✦',
                        title: 'Bạn Đã Xuất Bản Đủ 5 Thiệp Hôm Nay',
                        message: data.message,
                        primaryText: '',
                        primaryHref: '',
                        secondaryText: '',
                        secondaryHref: '',
                    });
                    return;
                }

                markDirtyStatus('Đã lưu nháp • Đạt hạn mức gói');
                const upgradePlan = data.upgrade_plan || 'plus';
                const primaryLabel = upgradePlan === 'pro'
                    ? 'Nâng Cấp Gói Pro VIP (Không Giới Hạn Tổng) →'
                    : 'Nâng Cấp Gói Plus (Tối Đa 10 Thiệp) →';
                openGateModal({
                    pill: '✦ HẠN MỨC XUẤT BẢN THIỆP SỰ KIỆN ✦',
                    title: 'Bản Nháp Đã Được Lưu An Toàn!',
                    message: data.message,
                    primaryText: data.upgrade_url ? primaryLabel : '',
                    primaryHref: data.upgrade_url || '',
                    secondaryText: data.pricing_url ? 'So Sánh Chi Tiết Các Gói Dịch Vụ' : '',
                    secondaryHref: data.pricing_url || '',
                });
                return;
            }

            if (res.ok && data.success && data.public_url) {
                markDirtyStatus('Đã xuất bản chính thức!');
                basePublicUrl = data.public_url;
                if (publishedUrlInput) publishedUrlInput.value = basePublicUrl;
                if (publishedOpenLink) publishedOpenLink.href = basePublicUrl;
                if (publishedModal) publishedModal.classList.add('is-open');
            } else {
                showStudioMessage(data.message || 'Không thể xuất bản thiệp lúc này.');
            }
        } catch (_e) {
            showStudioMessage('Lỗi kết nối máy chủ.');
        } finally {
            pubBtns.forEach((b) => { b.disabled = false; });
        }
    }

    document.querySelectorAll('[data-trigger-save-draft]').forEach((btn) => {
        btn.addEventListener('click', handleSaveDraft);
    });

    document.querySelectorAll('[data-trigger-publish-pro]').forEach((btn) => {
        btn.addEventListener('click', handlePublishPro);
    });

    if (publishedGuestInput) {
        publishedGuestInput.addEventListener('input', () => {
            const g = publishedGuestInput.value.trim();
            const fullUrl = g ? `${basePublicUrl}?guest=${encodeURIComponent(g)}` : basePublicUrl;
            if (publishedUrlInput) publishedUrlInput.value = fullUrl;
            if (publishedOpenLink) publishedOpenLink.href = fullUrl;
        });
    }

    if (btnCopyPublishedLink && publishedUrlInput) {
        btnCopyPublishedLink.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(publishedUrlInput.value);
                btnCopyPublishedLink.textContent = 'Đã Sao Chép!';
                setTimeout(() => {
                    btnCopyPublishedLink.textContent = 'Sao Chép Link';
                }, 2000);
            } catch (_e) {}
        });
    }

    document.querySelectorAll('[data-close-event-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            proGateModal?.classList.remove('is-open');
            publishedModal?.classList.remove('is-open');
        });
    });
});

document.addEventListener('click', async (event) => {
    const copyBtn = event.target.closest('[data-copy-wording]');
    if (!copyBtn) {
        return;
    }
    const text = copyBtn.getAttribute('data-copy-wording') || '';
    if (!text) {
        return;
    }
    try {
        await navigator.clipboard.writeText(text);
        const original = copyBtn.textContent;
        copyBtn.textContent = '✓ Đã sao chép';
        copyBtn.classList.add('is-copied');
        const pageEl = document.querySelector('[data-event-category-slug]');
        const catSlug = pageEl?.getAttribute('data-event-category-slug') || '';
        try {
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push({
                event: catSlug === 'tan-gia-nha-moi' ? 'housewarming_wording_copied' : 'event_wording_copied',
                category_id: catSlug,
            });
        } catch (_e2) {}
        setTimeout(() => {
            copyBtn.textContent = original;
            copyBtn.classList.remove('is-copied');
        }, 1800);
    } catch (_e) {}
});

// Tự động lọc danh mục (Zero inline onchange) & GA4 dataLayer ẩn danh cho toàn bộ /thiep-su-kien/*
document.addEventListener('DOMContentLoaded', () => {
    const catPage = document.querySelector('[data-event-category-slug]');
    if (!catPage) return;

    const categorySlug = catPage.getAttribute('data-event-category-slug') || '';
    const prefix = categorySlug === 'tan-gia-nha-moi' ? 'housewarming' : 'event';

    const pushEvent = (eventName, params = {}) => {
        try {
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push(Object.assign({ event: eventName, category_id: categorySlug }, params));
        } catch (_e) {}
    };

    pushEvent(`${prefix}_category_view`);

    catPage.querySelectorAll('[data-auto-submit-filter]').forEach((selectEl) => {
        selectEl.addEventListener('change', () => {
            pushEvent(`${prefix}_filter_used`, { filter_name: selectEl.getAttribute('name') || '' });
            selectEl.form?.submit();
        });
    });

    catPage.addEventListener('click', (e) => {
        const previewBtn = e.target.closest?.('[data-event-track-preview]');
        if (previewBtn) {
            pushEvent(`${prefix}_template_previewed`, { template_id: previewBtn.getAttribute('data-event-track-preview') || '' });
        }
        const studioBtn = e.target.closest?.('[data-event-track-studio]');
        if (studioBtn) {
            pushEvent(`${prefix}_template_selected`, { template_id: studioBtn.getAttribute('data-event-track-studio') || '' });
        }
    });

    catPage.querySelectorAll('[data-event-faq]').forEach((faqEl) => {
        faqEl.addEventListener('toggle', () => {
            if (faqEl.open) {
                pushEvent(`${prefix}_faq_opened`, { faq_index: faqEl.getAttribute('data-event-faq') || '' });
            }
        });
    });

    // Quick Preview Modal (Xem nhanh mẫu thiệp không rời trang — hoạt động mượt cả desktop & cảm ứng)
    const qpModal = document.getElementById('mayhenEventQuickPreviewModal');
    const qpTitle = document.getElementById('mayhenEventQpTitle');
    const qpFrame = document.getElementById('mayhenEventQpFrame');
    const qpFullLink = document.getElementById('mayhenEventQpFullLink');
    const qpStudioLink = document.getElementById('mayhenEventQpStudioLink');
    let lastFocusedTrigger = null;

    const closeQuickPreview = () => {
        if (!qpModal || qpModal.hidden) return;
        qpModal.classList.remove('is-open');
        qpModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        window.setTimeout(() => {
            if (!qpModal.classList.contains('is-open')) {
                qpModal.hidden = true;
                if (qpFrame) qpFrame.src = 'about:blank';
            }
        }, 220);
        if (lastFocusedTrigger && typeof lastFocusedTrigger.focus === 'function') {
            lastFocusedTrigger.focus();
            lastFocusedTrigger = null;
        }
    };

    const openQuickPreview = (triggerBtn) => {
        if (!qpModal || !qpFrame) return;
        const previewUrl = triggerBtn.getAttribute('data-preview-url') || '';
        const studioUrl = triggerBtn.getAttribute('data-studio-url') || '';
        const tplName = triggerBtn.getAttribute('data-template-name') || 'Xem nhanh mẫu thiệp';
        const tplSlug = triggerBtn.getAttribute('data-template-slug') || '';
        if (!previewUrl) return;

        lastFocusedTrigger = triggerBtn;
        if (qpTitle) qpTitle.textContent = tplName;
        if (qpFullLink) qpFullLink.href = previewUrl;
        if (qpStudioLink) {
            qpStudioLink.href = studioUrl || previewUrl;
            qpStudioLink.setAttribute('data-event-track-studio', tplSlug);
        }
        qpFrame.src = previewUrl;
        qpModal.hidden = false;
        qpModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        window.requestAnimationFrame(() => {
            qpModal.classList.add('is-open');
        });
        pushEvent(`${prefix}_template_quick_previewed`, { template_id: tplSlug });
    };

    catPage.addEventListener('click', (e) => {
        const qpTrigger = e.target.closest?.('[data-event-quick-preview]');
        if (qpTrigger) {
            e.preventDefault();
            openQuickPreview(qpTrigger);
            return;
        }
        if (e.target.closest?.('[data-close-quick-preview]')) {
            closeQuickPreview();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && qpModal && !qpModal.hidden) {
            closeQuickPreview();
        }
    });

    // Subtle Scroll Reveal (IntersectionObserver + fallback an toàn cho prefers-reduced-motion)
    const revealEls = Array.from(catPage.querySelectorAll('[data-reveal]'));
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (revealEls.length > 0 && !prefersReduced && typeof IntersectionObserver !== 'undefined') {
        catPage.classList.add('is-reveal-ready');
        const revealObserver = new IntersectionObserver(
            (entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-revealed');
                        obs.unobserve(entry.target);
                    }
                });
            },
            { rootMargin: '0px 0px -40px 0px', threshold: 0.06 }
        );
        revealEls.forEach((el) => revealObserver.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-revealed'));
    }
});

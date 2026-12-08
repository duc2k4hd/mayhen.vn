/**
 * MAYHEN.VN — CLIENT SHOPFRONT INTERACTIONS (PURE VANILLA ES MODULE)
 * - Ngăn kéo Xem nhanh (Quick-View Bottom Sheet) 0 reload, 0 rò rỉ link ngoài.
 * - Bộ sưu tập nhiều ảnh trên trang chi tiết: nút chuyển, vuốt mượt, auto-scroll thumbnail.
 * - Trình xem ảnh phóng to Lightbox đa tính năng: Zoom (+/-, cuộn chuột, chạm đúp, chụm 2 ngón),
 *   Kéo di chuyển khi phóng to, Vuốt chuyển ảnh theo ngón tay, Xoay 90°, Trình chiếu tự động, Toàn màn hình & Phím tắt.
 * - Sao chép Mã ưu đãi & Chia sẻ nhanh qua Zalo / Web Share API 1 chạm.
 */

import { initShopBoard, syncBoardButtonForProduct } from './shop-board.js?v=20261208-2';

function showShopToast(message) {
    let toast = document.getElementById('mayhenShopToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'mayhenShopToast';
        toast.className = 'mayhen_shop_toast';
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.hidden = false;

    window.clearTimeout(toast._timer);
    toast._timer = window.setTimeout(() => {
        toast.hidden = true;
    }, 2600);
}

/* =========================================================================
 * 1. AUTO-SORT SELECTOR
 * ========================================================================= */
function initAutoSort() {
    document.querySelectorAll('[data-mayhen-shop-autosort]').forEach((select) => {
        select.addEventListener('change', () => {
            const url = new URL(window.location.href);
            if (select.value) {
                url.searchParams.set('sap-xep', select.value);
            } else {
                url.searchParams.delete('sap-xep');
            }
            url.searchParams.delete('page');
            window.location.assign(url.toString());
        });
    });
}

/* =========================================================================
 * 2. QUICK-VIEW BOTTOM SHEET / DIALOG
 * ========================================================================= */
function initQuickView() {
    const backdrop = document.getElementById('mayhenShopQuickView');
    if (!backdrop) return;

    const imgEl = document.getElementById('mayhenQvImg');
    const stageEl = document.getElementById('mayhenQvStage');
    const titleEl = document.getElementById('mayhenQvTitle');
    const priceEl = document.getElementById('mayhenQvPrice');
    const origEl = document.getElementById('mayhenQvOrig');
    const discountEl = document.getElementById('mayhenQvDiscount');
    const voucherWrap = document.getElementById('mayhenQvVoucher');
    const summaryEl = document.getElementById('mayhenQvSummary');
    const highlightsList = document.getElementById('mayhenQvHighlights');
    const detailLink = document.getElementById('mayhenQvDetailLink');
    const goForm = document.getElementById('mayhenQvGoForm');
    const qvBoardBtn = document.getElementById('mayhenQvBoardBtn');

    function closeQuickView() {
        backdrop.hidden = true;
        document.body.style.overflow = '';
    }

    function openQuickView(payload) {
        if (!payload || typeof payload !== 'object') return;

        if (imgEl) {
            imgEl.src = payload.cover || '';
            imgEl.alt = payload.alt || payload.name || '';
        }
        if (stageEl) {
            const parts = [];
            if (payload.stage_label) parts.push(payload.stage_label);
            if (payload.days_before) parts.push(`Đặt trước cưới ~${payload.days_before} ngày`);
            stageEl.textContent = parts.join(' · ');
            stageEl.hidden = parts.length === 0;
        }
        if (titleEl) titleEl.textContent = payload.name || '';
        if (priceEl) priceEl.textContent = payload.price || '';
        if (origEl) {
            origEl.textContent = payload.original_price || '';
            origEl.hidden = !payload.original_price;
        }
        if (discountEl) {
            discountEl.textContent = payload.discount_percent > 0 ? `-${payload.discount_percent}%` : '';
            discountEl.hidden = !(payload.discount_percent > 0);
        }
        if (voucherWrap) {
            const note = payload.voucher_code
                ? `Mã ưu đãi: ${payload.voucher_code}${payload.voucher_note ? ' — ' + payload.voucher_note : ''}`
                : (payload.voucher_note || '');
            voucherWrap.textContent = note;
            voucherWrap.hidden = !note;
        }
        if (summaryEl) {
            summaryEl.textContent = payload.summary || '';
            summaryEl.hidden = !payload.summary;
        }
        if (highlightsList) {
            highlightsList.replaceChildren();
            const items = Array.isArray(payload.highlights) ? payload.highlights : [];
            items.forEach((line) => {
                const li = document.createElement('li');
                li.textContent = String(line);
                highlightsList.appendChild(li);
            });
            highlightsList.hidden = items.length === 0;
        }
        if (detailLink) detailLink.href = payload.detail_url || '#';
        if (goForm) goForm.action = payload.go_url || '#';
        if (qvBoardBtn) {
            syncBoardButtonForProduct(qvBoardBtn, payload);
        }

        backdrop.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    document.addEventListener('click', (e) => {
        const trigger = e.target instanceof Element ? e.target.closest('[data-mayhen-shop-qv]') : null;
        if (trigger) {
            e.preventDefault();
            try {
                const raw = trigger.getAttribute('data-product-payload') || '';
                openQuickView(JSON.parse(raw));
            } catch {
                // Fallback an toàn
            }
            return;
        }

        if (e.target === backdrop || (e.target instanceof Element && e.target.closest('[data-mayhen-qv-close]'))) {
            closeQuickView();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !backdrop.hidden) {
            closeQuickView();
        }
    });
}

/* =========================================================================
 * 3. PRODUCT MULTI-IMAGE GALLERY + FULL-FEATURED LIGHTBOX MODAL
 * ========================================================================= */
function initProductGalleryAndLightbox() {
    const galleryRoot = document.querySelector('[data-mayhen-shop-gallery]');
    const mainStage = document.getElementById('mayhenShopMainStage');
    const mainImg = document.getElementById('mayhenShopMainImg');
    if (!galleryRoot || !mainImg) return;

    let items = [];
    try {
        const parsed = JSON.parse(galleryRoot.getAttribute('data-gallery-items') || '[]');
        if (Array.isArray(parsed)) {
            items = parsed.filter((it) => it && typeof it.cover === 'string' && it.cover !== '');
        }
    } catch {
        items = [];
    }

    if (items.length === 0) {
        items = [{
            cover: mainImg.src,
            thumb: mainImg.src,
            alt: mainImg.alt || '',
        }];
    }

    const total = items.length;
    let currentIndex = 0;

    const thumbBtns = Array.from(galleryRoot.querySelectorAll('[data-mayhen-shop-thumb]'));
    const dotEls = Array.from(galleryRoot.querySelectorAll('[data-mayhen-stage-dot]'));
    const stageCountEl = document.getElementById('mayhenShopStageCount');
    const preloadedSet = new Set();

    function preloadAdjacent(idx) {
        if (total <= 1) return;
        const candidates = [(idx + 1) % total, (idx - 1 + total) % total];
        candidates.forEach((cIdx) => {
            const url = items[cIdx]?.cover;
            if (url && !preloadedSet.has(url)) {
                preloadedSet.add(url);
                const preloadImg = new Image();
                preloadImg.src = url;
            }
        });
    }

    function setInlineSlide(index, scrollThumb = true) {
        const nextIdx = ((index % total) + total) % total;
        currentIndex = nextIdx;
        const entry = items[nextIdx];
        if (!entry) return;

        if (mainImg.src !== entry.cover) {
            mainImg.classList.add('is-fading');
            mainImg.src = entry.cover;
            mainImg.alt = entry.alt || '';
            window.setTimeout(() => mainImg.classList.remove('is-fading'), 140);
        }

        thumbBtns.forEach((btn, idx) => {
            const active = idx === nextIdx;
            btn.classList.toggle('is-active', active);
            if (active && scrollThumb) {
                btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        });

        dotEls.forEach((dot, idx) => dot.classList.toggle('is-active', idx === nextIdx));

        if (stageCountEl && total > 1) {
            stageCountEl.textContent = `${nextIdx + 1} / ${total}`;
        }

        preloadAdjacent(nextIdx);
    }

    // Inline gallery controls
    thumbBtns.forEach((btn, idx) => {
        btn.addEventListener('click', () => setInlineSlide(idx, true));
    });

    galleryRoot.querySelector('[data-mayhen-gallery-prev]')?.addEventListener('click', (e) => {
        e.stopPropagation();
        setInlineSlide(currentIndex - 1, true);
    });

    galleryRoot.querySelector('[data-mayhen-gallery-next]')?.addEventListener('click', (e) => {
        e.stopPropagation();
        setInlineSlide(currentIndex + 1, true);
    });

    // Inline stage swipe on Mobile
    let inlineTouchX = 0;
    let inlineTouchY = 0;
    let inlineSwiped = false;
    mainStage?.addEventListener('touchstart', (e) => {
        if (e.touches.length !== 1) return;
        inlineTouchX = e.touches[0].clientX;
        inlineTouchY = e.touches[0].clientY;
        inlineSwiped = false;
    }, { passive: true });

    mainStage?.addEventListener('touchend', (e) => {
        if (total <= 1 || e.changedTouches.length !== 1) return;
        const dx = e.changedTouches[0].clientX - inlineTouchX;
        const dy = e.changedTouches[0].clientY - inlineTouchY;
        if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.2) {
            inlineSwiped = true;
            setInlineSlide(dx < 0 ? currentIndex + 1 : currentIndex - 1, true);
        }
    }, { passive: true });

    // Lightbox Modal Engine
    const lbBackdrop = document.getElementById('mayhenShopLightbox');
    const lbShell = document.getElementById('mayhenShopLbShell');
    const lbStage = document.getElementById('mayhenLbStage');
    const lbCanvas = document.getElementById('mayhenLbCanvas');
    const lbImg = document.getElementById('mayhenLbImg');
    const lbCounter = document.getElementById('mayhenLbCounter');
    const lbZoomLabel = document.getElementById('mayhenLbZoomLabel');
    const lbCaption = document.getElementById('mayhenLbCaption');
    const lbSlideshowBtn = document.getElementById('mayhenLbSlideshowBtn');
    const lbThumbBtns = lbBackdrop ? Array.from(lbBackdrop.querySelectorAll('[data-lb-thumb-index]')) : [];

    if (!lbBackdrop || !lbImg || !lbCanvas || !lbStage) return;

    let isOpen = false;
    let scale = 1;
    let translateX = 0;
    let translateY = 0;
    let rotation = 0;
    let slideshowTimer = null;
    let lastTriggerEl = null;

    function clampPan(nx, ny, nextScale = scale) {
        if (nextScale <= 1.01) return { x: 0, y: 0 };
        const rect = lbStage.getBoundingClientRect();
        const maxX = (rect.width * (nextScale - 1)) * 0.55;
        const maxY = (rect.height * (nextScale - 1)) * 0.55;
        return {
            x: Math.max(-maxX, Math.min(maxX, nx)),
            y: Math.max(-maxY, Math.min(maxY, ny)),
        };
    }

    function applyTransform(instant = false) {
        lbImg.classList.toggle('is-interacting', instant);
        lbImg.style.transform = `translate3d(${translateX}px, ${translateY}px, 0) scale(${scale}) rotate(${rotation}deg)`;
        lbCanvas.classList.toggle('is-zoomed', scale > 1.02);
        if (lbZoomLabel) {
            lbZoomLabel.textContent = `${Math.round(scale * 100)}%`;
        }
    }

    function resetTransform() {
        scale = 1;
        translateX = 0;
        translateY = 0;
        rotation = 0;
        applyTransform(false);
    }

    function setZoom(targetScale, originX = 0, originY = 0, instant = false) {
        const clampedScale = Math.max(1, Math.min(3.5, Number(targetScale) || 1));
        if (clampedScale <= 1.02) {
            scale = 1;
            translateX = 0;
            translateY = 0;
        } else {
            const ratio = clampedScale / scale;
            const nextPan = clampPan(
                (translateX - originX) * ratio + originX,
                (translateY - originY) * ratio + originY,
                clampedScale
            );
            scale = clampedScale;
            translateX = nextPan.x;
            translateY = nextPan.y;
        }
        applyTransform(instant);
    }

    function stopSlideshow() {
        if (slideshowTimer !== null) {
            window.clearInterval(slideshowTimer);
            slideshowTimer = null;
        }
        if (lbSlideshowBtn) {
            lbSlideshowBtn.classList.remove('is-active');
            lbSlideshowBtn.setAttribute('aria-pressed', 'false');
            const playIcon = lbSlideshowBtn.querySelector('[data-icon-play]');
            const pauseIcon = lbSlideshowBtn.querySelector('[data-icon-pause]');
            if (playIcon) playIcon.hidden = false;
            if (pauseIcon) pauseIcon.hidden = true;
        }
    }

    function toggleSlideshow() {
        if (total <= 1) return;
        if (slideshowTimer !== null) {
            stopSlideshow();
            return;
        }
        resetTransform();
        if (lbSlideshowBtn) {
            lbSlideshowBtn.classList.add('is-active');
            lbSlideshowBtn.setAttribute('aria-pressed', 'true');
            const playIcon = lbSlideshowBtn.querySelector('[data-icon-play]');
            const pauseIcon = lbSlideshowBtn.querySelector('[data-icon-pause]');
            if (playIcon) playIcon.hidden = true;
            if (pauseIcon) pauseIcon.hidden = false;
        }
        slideshowTimer = window.setInterval(() => {
            showLightboxSlide(currentIndex + 1);
        }, 3200);
    }

    function showLightboxSlide(index) {
        const nextIdx = ((index % total) + total) % total;
        currentIndex = nextIdx;
        const entry = items[nextIdx];
        if (!entry) return;

        resetTransform();
        lbImg.classList.add('is-switching');
        lbImg.src = entry.cover;
        lbImg.alt = entry.alt || '';
        window.setTimeout(() => lbImg.classList.remove('is-switching'), 150);

        if (lbCounter) lbCounter.textContent = `${nextIdx + 1} / ${total}`;
        if (lbCaption) {
            lbCaption.textContent = entry.alt || '';
            lbCaption.hidden = !entry.alt;
        }

        lbThumbBtns.forEach((btn, idx) => {
            const active = idx === nextIdx;
            btn.classList.toggle('is-active', active);
            if (active) {
                btn.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        });

        setInlineSlide(nextIdx, false);
        preloadAdjacent(nextIdx);
    }

    function openLightbox(startIndex, triggerEl = null) {
        lastTriggerEl = triggerEl;
        isOpen = true;
        lbBackdrop.hidden = false;
        document.body.style.overflow = 'hidden';
        showLightboxSlide(startIndex);
    }

    function closeLightbox() {
        if (!isOpen) return;
        isOpen = false;
        stopSlideshow();
        if (document.fullscreenElement && document.exitFullscreen) {
            document.exitFullscreen().catch(() => {});
        }
        lbBackdrop.hidden = true;
        document.body.style.overflow = '';
        setInlineSlide(currentIndex, true);
        if (lastTriggerEl && typeof lastTriggerEl.focus === 'function') {
            lastTriggerEl.focus({ preventScroll: true });
        }
    }

    // Triggers to open Lightbox
    galleryRoot.querySelectorAll('[data-mayhen-shop-open-lb]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            if (inlineSwiped) {
                inlineSwiped = false;
                return;
            }
            e.preventDefault();
            openLightbox(currentIndex, btn);
        });
    });

    // Toolbar & nav clicks
    lbBackdrop.addEventListener('click', (e) => {
        const actionBtn = e.target instanceof Element ? e.target.closest('[data-lb-action]') : null;
        if (actionBtn) {
            const action = actionBtn.getAttribute('data-lb-action');
            switch (action) {
                case 'close':
                    closeLightbox();
                    break;
                case 'prev':
                    stopSlideshow();
                    showLightboxSlide(currentIndex - 1);
                    break;
                case 'next':
                    stopSlideshow();
                    showLightboxSlide(currentIndex + 1);
                    break;
                case 'zoom-in':
                    stopSlideshow();
                    setZoom(scale + 0.5);
                    break;
                case 'zoom-out':
                    setZoom(scale - 0.5);
                    break;
                case 'reset':
                    resetTransform();
                    break;
                case 'rotate':
                    stopSlideshow();
                    rotation = (rotation + 90) % 360;
                    applyTransform(false);
                    break;
                case 'slideshow':
                    toggleSlideshow();
                    break;
                case 'fullscreen':
                    if (!document.fullscreenElement) {
                        lbShell?.requestFullscreen?.().catch(() => {});
                    } else {
                        document.exitFullscreen?.().catch(() => {});
                    }
                    break;
            }
            return;
        }

        const thumbBtn = e.target instanceof Element ? e.target.closest('[data-lb-thumb-index]') : null;
        if (thumbBtn) {
            stopSlideshow();
            const idx = parseInt(thumbBtn.getAttribute('data-lb-thumb-index') || '0', 10);
            showLightboxSlide(idx);
            return;
        }

        // Bấm vùng nền tối quanh ảnh (khi không phóng to) để đóng nhẹ nhàng
        if (e.target === lbCanvas && scale <= 1.02) {
            closeLightbox();
        }
    });

    // Mouse Wheel Zoom
    lbStage.addEventListener('wheel', (e) => {
        if (!isOpen) return;
        e.preventDefault();
        stopSlideshow();
        const rect = lbStage.getBoundingClientRect();
        const ox = e.clientX - (rect.left + rect.width / 2);
        const oy = e.clientY - (rect.top + rect.height / 2);
        const delta = e.deltaY < 0 ? 0.35 : -0.35;
        setZoom(scale + delta, ox * 0.4, oy * 0.4, false);
    }, { passive: false });

    // Double-Click Zoom on Desktop
    lbImg.addEventListener('dblclick', (e) => {
        e.preventDefault();
        stopSlideshow();
        if (scale > 1.15) {
            setZoom(1);
        } else {
            const rect = lbStage.getBoundingClientRect();
            const ox = e.clientX - (rect.left + rect.width / 2);
            const oy = e.clientY - (rect.top + rect.height / 2);
            setZoom(2.2, ox * 0.45, oy * 0.45);
        }
    });

    // Mouse Drag Pan when zoomed in
    let mouseDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;
    let panOriginX = 0;
    let panOriginY = 0;

    lbImg.addEventListener('mousedown', (e) => {
        if (scale <= 1.02 || e.button !== 0) return;
        e.preventDefault();
        mouseDragging = true;
        dragStartX = e.clientX;
        dragStartY = e.clientY;
        panOriginX = translateX;
        panOriginY = translateY;
        lbCanvas.classList.add('is-dragging');
    });

    window.addEventListener('mousemove', (e) => {
        if (!mouseDragging) return;
        const clamped = clampPan(panOriginX + (e.clientX - dragStartX), panOriginY + (e.clientY - dragStartY));
        translateX = clamped.x;
        translateY = clamped.y;
        applyTransform(true);
    });

    window.addEventListener('mouseup', () => {
        if (!mouseDragging) return;
        mouseDragging = false;
        lbCanvas.classList.remove('is-dragging');
        lbImg.classList.remove('is-interacting');
    });

    // Mobile Touch Gestures: 1-Finger Swipe (at 1x), 1-Finger Pan (zoomed), Double-Tap Zoom, 2-Finger Pinch-to-Zoom
    let touchMode = 'none'; // 'swipe' | 'pan' | 'pinch'
    let tStartX = 0;
    let tStartY = 0;
    let tPanStartX = 0;
    let tPanStartY = 0;
    let pinchStartDist = 0;
    let pinchStartScale = 1;
    let lastTapTime = 0;

    function touchDistance(t1, t2) {
        return Math.hypot(t2.clientX - t1.clientX, t2.clientY - t1.clientY);
    }

    lbStage.addEventListener('touchstart', (e) => {
        if (!isOpen) return;
        stopSlideshow();

        if (e.touches.length === 2) {
            touchMode = 'pinch';
            pinchStartDist = touchDistance(e.touches[0], e.touches[1]);
            pinchStartScale = scale;
            return;
        }

        if (e.touches.length === 1) {
            const now = Date.now();
            if (now - lastTapTime < 280 && e.target === lbImg) {
                lastTapTime = 0;
                touchMode = 'none';
                setZoom(scale > 1.15 ? 1 : 2.2);
                return;
            }
            lastTapTime = now;

            tStartX = e.touches[0].clientX;
            tStartY = e.touches[0].clientY;
            tPanStartX = translateX;
            tPanStartY = translateY;
            touchMode = scale > 1.02 ? 'pan' : 'swipe';
        }
    }, { passive: true });

    lbStage.addEventListener('touchmove', (e) => {
        if (!isOpen || touchMode === 'none') return;

        if (touchMode === 'pinch' && e.touches.length === 2 && pinchStartDist > 10) {
            e.preventDefault();
            const currentDist = touchDistance(e.touches[0], e.touches[1]);
            setZoom(pinchStartScale * (currentDist / pinchStartDist), 0, 0, true);
            return;
        }

        if (e.touches.length !== 1) return;
        const dx = e.touches[0].clientX - tStartX;
        const dy = e.touches[0].clientY - tStartY;

        if (touchMode === 'pan') {
            e.preventDefault();
            const clamped = clampPan(tPanStartX + dx, tPanStartY + dy);
            translateX = clamped.x;
            translateY = clamped.y;
            applyTransform(true);
        } else if (touchMode === 'swipe' && total > 1) {
            if (Math.abs(dx) > Math.abs(dy)) {
                e.preventDefault();
                translateX = dx * 0.72;
                applyTransform(true);
            }
        }
    }, { passive: false });

    lbStage.addEventListener('touchend', (e) => {
        if (!isOpen) return;

        if (touchMode === 'swipe') {
            const finalDx = translateX;
            if (total > 1 && Math.abs(finalDx) > 48) {
                showLightboxSlide(finalDx < 0 ? currentIndex + 1 : currentIndex - 1);
            } else {
                translateX = 0;
                applyTransform(false);
            }
        } else if (touchMode === 'pinch' || touchMode === 'pan') {
            lbImg.classList.remove('is-interacting');
        }

        if (e.touches.length === 0) {
            touchMode = 'none';
        }
    }, { passive: true });

    // Keyboard shortcuts when Lightbox is open
    document.addEventListener('keydown', (e) => {
        if (!isOpen) return;
        switch (e.key) {
            case 'Escape':
                e.preventDefault();
                closeLightbox();
                break;
            case 'ArrowLeft':
                if (total > 1) {
                    e.preventDefault();
                    stopSlideshow();
                    showLightboxSlide(currentIndex - 1);
                }
                break;
            case 'ArrowRight':
                if (total > 1) {
                    e.preventDefault();
                    stopSlideshow();
                    showLightboxSlide(currentIndex + 1);
                }
                break;
            case '+':
            case '=':
                e.preventDefault();
                setZoom(scale + 0.5);
                break;
            case '-':
                e.preventDefault();
                setZoom(scale - 0.5);
                break;
            case '0':
                e.preventDefault();
                resetTransform();
                break;
            case 'r':
            case 'R':
                e.preventDefault();
                rotation = (rotation + 90) % 360;
                applyTransform(false);
                break;
        }
    });
}

/* =========================================================================
 * 4. COPY VOUCHER & 1-TAP SHARE FOR COUPLES
 * ========================================================================= */
function initVoucherAndShare() {
    document.addEventListener('click', async (e) => {
        const voucherBtn = e.target instanceof Element ? e.target.closest('[data-mayhen-shop-copy-voucher]') : null;
        if (voucherBtn) {
            const code = voucherBtn.getAttribute('data-voucher-code') || '';
            if (code) {
                try {
                    await navigator.clipboard.writeText(code);
                    showShopToast(`✓ Đã sao chép mã "${code}"!`);
                } catch {
                    showShopToast(`Mã ưu đãi của bạn: ${code}`);
                }
            }
            return;
        }

        const shareBtn = e.target instanceof Element ? e.target.closest('[data-mayhen-shop-share]') : null;
        if (shareBtn) {
            const url = shareBtn.getAttribute('data-share-url') || window.location.href;
            const title = shareBtn.getAttribute('data-share-title') || document.title;

            if (navigator.share) {
                try {
                    await navigator.share({ title, url });
                    return;
                } catch {
                    // Người dùng đóng hộp chia sẻ
                }
            }

            try {
                await navigator.clipboard.writeText(url);
                showShopToast('✓ Đã sao chép đường dẫn để gửi qua Zalo!');
            } catch {
                showShopToast('Hãy sao chép đường dẫn trên thanh địa chỉ.');
            }
        }
    });
}

initAutoSort();
initQuickView();
initProductGalleryAndLightbox();
initVoucherAndShare();
initShopBoard(showShopToast);

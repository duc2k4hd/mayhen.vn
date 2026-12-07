/**
 * MAYHEN.VN — CLIENT SHOPFRONT INTERACTIONS (PURE VANILLA ES MODULE)
 * - Ngăn kéo Xem nhanh (Quick-View Bottom Sheet) 0 reload, 0 rò rỉ link ngoài.
 * - Chuyển ảnh Gallery chạm/vuốt mượt trên trang chi tiết.
 * - Sao chép Mã ưu đãi & Chia sẻ nhanh qua Zalo / Web Share API 1 chạm.
 */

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
 * 3. PRODUCT DETAIL GALLERY & TOUCH SWIPE
 * ========================================================================= */
function initProductGallery() {
    const mainImg = document.getElementById('mayhenShopMainImg');
    const thumbBtns = Array.from(document.querySelectorAll('[data-mayhen-shop-thumb]'));
    if (!mainImg || thumbBtns.length <= 1) return;

    let currentIndex = 0;

    function activateSlide(index) {
        const nextIndex = (index + thumbBtns.length) % thumbBtns.length;
        const btn = thumbBtns[nextIndex];
        if (!btn) return;
        const coverSrc = btn.getAttribute('data-cover-src');
        const coverAlt = btn.getAttribute('data-cover-alt');
        if (coverSrc) mainImg.src = coverSrc;
        if (coverAlt) mainImg.alt = coverAlt;

        thumbBtns.forEach((b, idx) => b.classList.toggle('is-active', idx === nextIndex));
        currentIndex = nextIndex;
    }

    thumbBtns.forEach((btn, idx) => {
        btn.addEventListener('click', () => activateSlide(idx));
    });

    let touchStartX = 0;
    mainImg.addEventListener('touchstart', (e) => {
        touchStartX = e.changedTouches[0]?.clientX || 0;
    }, { passive: true });

    mainImg.addEventListener('touchend', (e) => {
        const deltaX = (e.changedTouches[0]?.clientX || 0) - touchStartX;
        if (Math.abs(deltaX) > 42) {
            activateSlide(deltaX < 0 ? currentIndex + 1 : currentIndex - 1);
        }
    }, { passive: true });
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
initProductGallery();
initVoucherAndShare();

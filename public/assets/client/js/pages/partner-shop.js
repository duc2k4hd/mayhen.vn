/**
 * Mây Hẹn — Gian Hàng Đối Tác (Pure Vanilla ES Module)
 * - Chuyển chế độ Lưới / Danh sách
 * - Chọn biến thể & Bottom Sheet trên trang sản phẩm (không tự chọn sai biến thể)
 * - Chống bấm lặp khi gửi biểu mẫu
 * - Xem trước slug tiếng Việt khi đăng ký gian hàng
 */
(() => {
    'use strict';

    // 1. Chuyển đổi chế độ lưới / danh sách
    const grid = document.getElementById('mayhenPshopGrid');
    document.querySelectorAll('[data-pshop-view]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!grid) return;
            const mode = btn.getAttribute('data-pshop-view');
            grid.classList.toggle('is-list', mode === 'list');
            document.querySelectorAll('[data-pshop-view]').forEach((b) => {
                b.classList.toggle('mayhen_pshop_btn_primary', b === btn);
            });
        });
    });

    // 2. Nút chia sẻ gian hàng (Web Share API + fallback copy URL)
    document.querySelectorAll('[data-pshop-share]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.getAttribute('data-pshop-share') || window.location.href;
            const title = btn.getAttribute('data-pshop-share-title') || document.title;
            if (navigator.share) {
                try {
                    await navigator.share({ title, url });
                    return;
                } catch (_) {}
            }
            try {
                await navigator.clipboard.writeText(url);
                const prev = btn.textContent;
                btn.textContent = 'Đã chép link';
                setTimeout(() => { btn.textContent = prev; }, 1800);
            } catch (_) {}
        });
    });

    // 3. Chọn biến thể & Bottom Sheet trên trang chi tiết sản phẩm
    const variantInputs = document.querySelectorAll('[data-pshop-variant-input]');
    const priceDisplay = document.getElementById('mayhenPshopPriceDisplay');
    const stockDisplay = document.getElementById('mayhenPshopStockDisplay');
    const variantError = document.getElementById('mayhenPshopVariantError');
    const sheetBackdrop = document.getElementById('mayhenPshopVariantSheet');

    const formatVnd = (n) => new Intl.NumberFormat('vi-VN').format(Number(n) || 0) + ' đ';

    const selectVariant = (chip) => {
        const label = chip.getAttribute('data-variant-label') || '';
        const price = chip.getAttribute('data-variant-price');
        const stock = Number(chip.getAttribute('data-variant-stock') || 0);

        document.querySelectorAll('.mayhen_pshop_variant_chip').forEach((c) => {
            c.classList.toggle('is-selected', c.getAttribute('data-variant-label') === label);
        });
        variantInputs.forEach((inp) => { inp.value = label; });

        if (priceDisplay && price !== null) {
            priceDisplay.textContent = formatVnd(price);
        }
        if (stockDisplay) {
            stockDisplay.textContent = stock > 0 ? `Còn ${stock} sản phẩm` : 'Tạm hết hàng';
            stockDisplay.classList.toggle('is-out', stock <= 0);
        }
        if (variantError) {
            variantError.textContent = '';
        }
    };

    document.querySelectorAll('.mayhen_pshop_variant_chip').forEach((chip) => {
        chip.addEventListener('click', () => selectVariant(chip));
    });

    const openVariantSheet = (isBuyNow) => {
        if (!sheetBackdrop) return;
        const buyNowInput = sheetBackdrop.querySelector('input[name="buy_now"]');
        if (buyNowInput) {
            buyNowInput.value = isBuyNow ? '1' : '0';
        }
        sheetBackdrop.classList.add('is-open');
    };

    const closeVariantSheet = () => {
        sheetBackdrop?.classList.remove('is-open');
    };

    document.querySelectorAll('[data-pshop-open-sheet]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            const hasVariants = btn.getAttribute('data-has-variants') === '1';
            const selected = document.querySelector('[data-pshop-variant-input]')?.value || '';
            if (hasVariants && !selected) {
                e.preventDefault();
                openVariantSheet(btn.getAttribute('data-pshop-open-sheet') === 'buy');
            }
        });
    });

    document.querySelectorAll('[data-pshop-close-sheet]').forEach((btn) => {
        btn.addEventListener('click', closeVariantSheet);
    });

    sheetBackdrop?.addEventListener('click', (e) => {
        if (e.target === sheetBackdrop) {
            closeVariantSheet();
        }
    });

    // 4. Tự gợi ý slug tiếng Việt trên trang đăng ký gian hàng
    const shopNameInput = document.getElementById('mayhenPshopRegisterName');
    const shopSlugInput = document.getElementById('mayhenPshopRegisterSlug');
    const slugPreview = document.getElementById('mayhenPshopSlugPreview');

    const toViSlug = (str) => str
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'd')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 80);

    let slugTouched = Boolean(shopSlugInput && shopSlugInput.value.trim() !== '');
    if (shopSlugInput) {
        shopSlugInput.addEventListener('input', () => {
            slugTouched = true;
            if (slugPreview) slugPreview.textContent = shopSlugInput.value.trim() || 'ten-gian-hang';
        });
    }
    if (shopNameInput && shopSlugInput) {
        shopNameInput.addEventListener('input', () => {
            if (!slugTouched) {
                const s = toViSlug(shopNameInput.value);
                shopSlugInput.value = s;
                if (slugPreview) slugPreview.textContent = s || 'ten-gian-hang';
            }
        });
    }

    // 5. Chống bấm lặp khi submit form
    document.querySelectorAll('form[data-pshop-single-submit]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.dataset.originalText = btn.textContent || '';
                btn.textContent = 'Đang xử lý...';
            }
        });
    });
})();

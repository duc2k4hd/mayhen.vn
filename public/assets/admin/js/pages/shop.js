/**
 * MAYHEN.VN — ADMIN SHOP AFFILIATE MANAGER (PURE VANILLA ES MODULE)
 * Tính năng tăng tốc nhập liệu:
 * 1. Sửa nhanh Giá / Link Shopee / Thứ tự & gạt Ẩn/Hiện/Hot ngay trên bảng (AJAX 0 reload).
 * 2. Dán ảnh trực tiếp bằng Ctrl+V từ bộ nhớ tạm, Kéo-thả nhiều ảnh hoặc Tải từ URL -> nén WebP cục bộ.
 * 3. Tự sinh Slug Tiếng Việt, tự tính % Giảm giá, tự điền Meta SEO & SERP Preview 1 chạm.
 */

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

function showAdminShopToast(message, isError = false) {
    let toast = document.getElementById('mayhenAdminShopToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'mayhenAdminShopToast';
        toast.className = 'mayhen_admin_shop_toast';
        document.body.appendChild(toast);
    }
    toast.textContent = message;
    toast.style.borderColor = isError ? '#E57373' : '#C5A880';
    toast.style.color = isError ? '#FFD7D7' : '#F6E7C8';
    toast.hidden = false;

    window.clearTimeout(toast._hideTimer);
    toast._hideTimer = window.setTimeout(() => {
        toast.hidden = true;
    }, 3200);
}

function toVietnameseSlug(str) {
    return String(str || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[đĐ]/g, 'd')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 180);
}

function parseVndInt(val) {
    const digits = String(val || '').replace(/[^0-9]/g, '');
    return digits ? parseInt(digits, 10) : 0;
}

function formatVnd(num) {
    const n = Math.max(0, Number(num) || 0);
    return n.toLocaleString('vi-VN') + 'đ';
}

/* =========================================================================
 * 1. DANH SÁCH SẢN PHẨM: CSV DRAWER + INLINE QUICK EDIT + 1-TAP TOGGLES
 * ========================================================================= */
function initProductTableActions() {
    const csvToggleBtn = document.querySelector('[data-mayhen-shop-action="toggle-csv-panel"]');
    const csvPanel = document.getElementById('mayhenAdminShopCsvPanel');
    if (csvToggleBtn && csvPanel) {
        csvToggleBtn.addEventListener('click', () => {
            csvPanel.hidden = !csvPanel.hidden;
        });
    }

    // Xác nhận xóa an toàn không dùng inline onclick
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const confirmMsg = form.getAttribute('data-confirm-message');
        if (confirmMsg && !window.confirm(confirmMsg)) {
            e.preventDefault();
        }
    });

    // Inline Quick-Edit AJAX
    document.querySelectorAll('[data-mayhen-shop-quick-form]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            const origText = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Đang lưu...';
            }

            try {
                const fd = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    showAdminShopToast(data.message || 'Không thể lưu nhanh sản phẩm.', true);
                } else {
                    const row = form.closest('tr');
                    const badgeEl = row?.querySelector('[data-shop-discount-badge]');
                    if (badgeEl) {
                        if (data.discount_percent > 0) {
                            badgeEl.textContent = `-${data.discount_percent}%`;
                            badgeEl.hidden = false;
                        } else {
                            badgeEl.hidden = true;
                        }
                    }
                    showAdminShopToast(data.message || 'Đã lưu nhanh thành công!');
                }
            } catch {
                showAdminShopToast('Lỗi kết nối mạng khi lưu nhanh.', true);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = origText;
                }
            }
        });
    });

    // 1-Tap Toggle Active / Featured
    document.querySelectorAll('[data-mayhen-shop-toggle-form]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;

            try {
                const fd = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: fd,
                });
                const data = await res.json();
                if (res.ok && data.success && btn) {
                    if (data.field === 'is_active') {
                        btn.classList.toggle('is-on', Boolean(data.value));
                        btn.textContent = data.value ? '● Đang bán' : '○ Đang ẩn';
                    } else if (data.field === 'is_featured') {
                        btn.classList.toggle('is-featured', Boolean(data.value));
                        btn.textContent = data.value ? '★ Nổi bật' : '☆ Thường';
                    }
                    showAdminShopToast(data.message || 'Đã cập nhật trạng thái!');
                }
            } catch {
                form.submit();
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    });
}

/* =========================================================================
 * 2. FORM THÊM / SỬA SẢN PHẨM & DANH MỤC: SLUG, GIÁ, SEO 1 CHẠM, CTRL+V ẢNH
 * ========================================================================= */
function initProductAndCategoryForm() {
    const nameInput = document.getElementById('shopFieldName');
    const slugInput = document.getElementById('shopFieldSlug');
    if (nameInput && slugInput) {
        let slugTouched = slugInput.value.trim() !== '';
        slugInput.addEventListener('input', () => {
            slugTouched = slugInput.value.trim() !== '';
        });
        nameInput.addEventListener('input', () => {
            if (!slugTouched) {
                slugInput.value = toVietnameseSlug(nameInput.value);
                updateSerpPreview();
            }
        });
    }

    // Dán nhanh Link Shopee từ Clipboard & Mở thử link
    const pasteAffBtn = document.querySelector('[data-mayhen-shop-action="paste-affiliate"]');
    const testAffBtn = document.querySelector('[data-mayhen-shop-action="test-affiliate"]');
    const affInput = document.getElementById('shopFieldAffiliateUrl');
    if (pasteAffBtn && affInput) {
        pasteAffBtn.addEventListener('click', async () => {
            try {
                const clipText = await navigator.clipboard.readText();
                if (clipText && clipText.trim()) {
                    affInput.value = clipText.trim();
                    showAdminShopToast('Đã dán link Affiliate từ bộ nhớ tạm!');
                }
            } catch {
                affInput.focus();
                showAdminShopToast('Hãy bấm Ctrl+V vào ô đường dẫn Affiliate.');
            }
        });
    }
    if (testAffBtn && affInput) {
        testAffBtn.addEventListener('click', () => {
            const url = affInput.value.trim();
            if (!/^https?:\/\//i.test(url)) {
                showAdminShopToast('Vui lòng nhập đường dẫn bắt đầu bằng https:// trước khi mở thử.', true);
                return;
            }
            window.open(url, '_blank', 'noopener,noreferrer');
        });
    }

    // Tính % giảm giá trực tiếp
    const priceInput = document.getElementById('shopFieldPrice');
    const origPriceInput = document.getElementById('shopFieldOriginalPrice');
    const discountBadge = document.getElementById('shopDiscountLivePreview');
    const recalcDiscount = () => {
        if (!priceInput || !discountBadge) return;
        const price = parseVndInt(priceInput.value);
        const orig = origPriceInput ? parseVndInt(origPriceInput.value) : 0;
        if (price > 0 && orig > price) {
            const pct = Math.min(95, Math.max(1, Math.round(((orig - price) / orig) * 100)));
            discountBadge.textContent = `Giảm ${pct}% (Tiết kiệm ${formatVnd(orig - price)})`;
            discountBadge.hidden = false;
        } else {
            discountBadge.hidden = true;
        }
        updateSerpPreview();
    };
    priceInput?.addEventListener('input', recalcDiscount);
    origPriceInput?.addEventListener('input', recalcDiscount);

    // Bảng thông số kỹ thuật động
    const specList = document.getElementById('shopSpecList');
    const addSpecBtn = document.querySelector('[data-mayhen-shop-action="add-spec-row"]');
    const seedSpecsBtn = document.querySelector('[data-mayhen-shop-action="seed-wedding-specs"]');

    const appendSpecRow = (label = '', value = '') => {
        if (!specList) return;
        const row = document.createElement('div');
        row.className = 'mayhen_admin_shop_spec_row';

        const lblInput = document.createElement('input');
        lblInput.type = 'text';
        lblInput.name = 'spec_labels[]';
        lblInput.className = 'mayhen_admin_shop_input';
        lblInput.placeholder = 'Tên thông số (VD: Chất liệu)';
        lblInput.value = label;

        const valInput = document.createElement('input');
        valInput.type = 'text';
        valInput.name = 'spec_values[]';
        valInput.className = 'mayhen_admin_shop_input';
        valInput.placeholder = 'Giá trị (VD: Nhung mịn cao cấp)';
        valInput.value = value;

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'mayhen_admin_shop_btn mayhen_admin_shop_btn--danger mayhen_admin_shop_btn--sm';
        delBtn.textContent = '✕';
        delBtn.addEventListener('click', () => row.remove());

        row.append(lblInput, valInput, delBtn);
        specList.appendChild(row);
    };

    specList?.querySelectorAll('[data-remove-spec-row]').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.mayhen_admin_shop_spec_row')?.remove());
    });

    addSpecBtn?.addEventListener('click', () => appendSpecRow('', ''));
    seedSpecsBtn?.addEventListener('click', () => {
        appendSpecRow('Chất liệu', '');
        appendSpecRow('Kích thước / Quy cách', '');
        appendSpecRow('Tông màu phù hợp', '');
        showAdminShopToast('Đã chèn 3 dòng thông số gợi ý!');
    });

    // SERP Live Preview & 1-Click Auto SEO Fill
    const metaTitleInput = document.getElementById('shopFieldMetaTitle');
    const metaDescInput = document.getElementById('shopFieldMetaDesc');
    const metaKeywordsInput = document.getElementById('shopFieldMetaKeywords');
    const altInput = document.getElementById('shopFieldImageAlt');
    const summaryInput = document.getElementById('shopFieldSummary');
    const stageSelect = document.getElementById('shopFieldStage');
    const autoSeoBtn = document.querySelector('[data-mayhen-shop-action="autofill-seo"]');

    function updateSerpPreview() {
        const serpTitle = document.getElementById('shopSerpTitle');
        const serpUrl = document.getElementById('shopSerpUrl');
        const serpDesc = document.getElementById('shopSerpDesc');
        const serpRich = document.getElementById('shopSerpRich');
        const titleCount = document.getElementById('shopMetaTitleCount');
        const descCount = document.getElementById('shopMetaDescCount');

        const rawName = nameInput?.value.trim() || 'Tên sản phẩm phụ kiện cưới';
        const priceVal = priceInput ? parseVndInt(priceInput.value) : 0;
        const computedTitle = metaTitleInput?.value.trim() || `${rawName} — Giá Ưu Đãi ${priceVal > 0 ? formatVnd(priceVal) : 'Tốt Nhất'}`;
        const computedDesc = metaDescInput?.value.trim()
            || summaryInput?.value.trim()
            || `Mua ${rawName} đẹp chuẩn đám cưới Việt, chọn lọc chất lượng cao, giao hàng tận nơi nhanh chóng.`;

        if (serpTitle) serpTitle.textContent = computedTitle.slice(0, 68);
        if (serpUrl && slugInput) {
            const prefix = serpUrl.getAttribute('data-url-prefix') || 'mayhen.vn › shop › ';
            serpUrl.textContent = prefix + (slugInput.value.trim() || 'san-pham');
        }
        if (serpDesc) serpDesc.textContent = computedDesc.slice(0, 162);
        if (serpRich && priceInput) {
            serpRich.textContent = priceVal > 0
                ? `${formatVnd(priceVal)} · Còn hàng · Đánh giá biên tập Mây Hẹn`
                : 'Còn hàng · Phụ kiện cưới tuyển chọn Mây Hẹn';
        }
        if (titleCount && metaTitleInput) {
            titleCount.textContent = `${metaTitleInput.value.length}/65`;
        }
        if (descCount && metaDescInput) {
            descCount.textContent = `${metaDescInput.value.length}/158`;
        }
    }

    [metaTitleInput, metaDescInput, summaryInput, slugInput].forEach((el) => {
        el?.addEventListener('input', updateSerpPreview);
    });
    updateSerpPreview();

    autoSeoBtn?.addEventListener('click', () => {
        const rawName = nameInput?.value.trim() || '';
        if (!rawName) {
            showAdminShopToast('Vui lòng nhập Tên sản phẩm/danh mục trước khi điền tự động SEO.', true);
            nameInput?.focus();
            return;
        }
        const priceVal = priceInput ? parseVndInt(priceInput.value) : 0;
        const stageText = stageSelect && stageSelect.selectedIndex > 0
            ? stageSelect.options[stageSelect.selectedIndex].text.trim()
            : 'Đám Cưới';
        const summary = summaryInput?.value.trim() || '';

        if (metaTitleInput) {
            const suffix = priceVal > 0 ? ` — Ưu Đãi ${formatVnd(priceVal)}` : ' — Chọn Lọc Giá Tốt';
            const maxBase = Math.max(20, 62 - suffix.length);
            metaTitleInput.value = rawName.slice(0, maxBase).trim() + suffix;
        }
        if (metaDescInput) {
            const baseDesc = summary !== ''
                ? `${summary} Giá ưu đãi ${priceVal > 0 ? formatVnd(priceVal) : 'hấp dẫn'}, phù hợp cho ${stageText}.`
                : `Sắm ngay ${rawName} tinh tế dành cho ${stageText}. Chọn lọc chất lượng đẹp, lên hình sang trọng, giá ưu đãi ${priceVal > 0 ? formatVnd(priceVal) : 'tốt nhất'}.`;
            metaDescInput.value = baseDesc.slice(0, 156);
        }
        if (metaKeywordsInput) {
            metaKeywordsInput.value = `${rawName.toLowerCase()}, phụ kiện ${stageText.toLowerCase()}, đồ cưới đẹp, shop cưới mây hẹn`.slice(0, 240);
        }
        if (altInput) {
            altInput.value = `${rawName} — Phụ kiện ${stageText} tuyển chọn Mây Hẹn`.slice(0, 210);
        }

        updateSerpPreview();
        showAdminShopToast('✦ Đã điền tự động Meta Title, Description, Keywords & Alt ảnh chuẩn SEO!');
    });

    initMediaBox(slugInput, nameInput);
}

/* =========================================================================
 * 3. HỘP UPLOAD ẢNH 3-TRONG-1: CTRL+V CLIPBOARD / DRAG-DROP / FETCH URL -> WEBP
 * ========================================================================= */
function initMediaBox(slugInput, nameInput) {
    const pasteZone = document.getElementById('shopMediaPasteZone');
    if (!pasteZone) return;

    const uploadEndpoint = pasteZone.getAttribute('data-upload-url') || '';
    const hiddenCover = document.getElementById('shopHiddenCoverUrl');
    const hiddenThumb = document.getElementById('shopHiddenThumbUrl');
    const hiddenGallery = document.getElementById('shopHiddenGalleryJson');
    const coverImg = document.getElementById('shopCoverPreviewImg');
    const galleryGrid = document.getElementById('shopGalleryGrid');
    const ajaxFileInput = document.getElementById('shopAjaxFileInput');
    const remoteUrlInput = document.getElementById('shopRemoteImageUrl');
    const fetchUrlBtn = document.querySelector('[data-mayhen-shop-action="fetch-image-url"]');

    let galleryItems = [];
    if (hiddenGallery && hiddenGallery.value.trim() !== '') {
        try {
            const parsed = JSON.parse(hiddenGallery.value);
            if (Array.isArray(parsed)) {
                galleryItems = parsed;
            }
        } catch {
            galleryItems = [];
        }
    }

    function syncGalleryState() {
        if (hiddenGallery) {
            hiddenGallery.value = JSON.stringify(galleryItems);
        }
        if (!galleryGrid) return;
        galleryGrid.replaceChildren();

        galleryItems.forEach((item, index) => {
            const card = document.createElement('div');
            card.className = 'mayhen_admin_shop_gallery_item';

            const img = document.createElement('img');
            img.src = item.thumb_full_url || item.thumb || item.cover;
            img.alt = item.alt || `Ảnh phụ ${index + 1}`;

            const actions = document.createElement('div');
            actions.className = 'mayhen_admin_shop_gallery_actions';

            const promoteBtn = document.createElement('button');
            promoteBtn.type = 'button';
            promoteBtn.className = 'mayhen_admin_shop_gallery_mini_btn';
            promoteBtn.textContent = 'Đặt chính';
            promoteBtn.addEventListener('click', () => {
                if (hiddenCover) hiddenCover.value = item.cover;
                if (hiddenThumb) hiddenThumb.value = item.thumb || item.cover;
                if (coverImg) coverImg.src = item.cover_full_url || item.cover;
                showAdminShopToast('Đã đặt làm ảnh đại diện chính!');
            });

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'mayhen_admin_shop_gallery_mini_btn';
            removeBtn.textContent = 'Xóa';
            removeBtn.addEventListener('click', () => {
                galleryItems.splice(index, 1);
                syncGalleryState();
            });

            actions.append(promoteBtn, removeBtn);
            card.append(img, actions);
            galleryGrid.appendChild(card);
        });
    }

    syncGalleryState();

    async function sendToWebpConverter(formData) {
        if (!uploadEndpoint) return;
        formData.append('slug_hint', slugInput?.value.trim() || nameInput?.value.trim() || 'phu-kien-cuoi');
        pasteZone.classList.add('is-dragover');

        try {
            const res = await fetch(uploadEndpoint, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: formData,
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showAdminShopToast(data.message || 'Không thể xử lý ảnh.', true);
                return;
            }

            const hasCoverAlready = hiddenCover && hiddenCover.value.trim() !== '' && !hiddenCover.value.includes('default-product');
            if (!hasCoverAlready) {
                if (hiddenCover) hiddenCover.value = data.cover;
                if (hiddenThumb) hiddenThumb.value = data.thumb;
                if (coverImg) coverImg.src = data.cover_full_url;
            } else {
                galleryItems.push({
                    cover: data.cover,
                    thumb: data.thumb,
                    cover_full_url: data.cover_full_url,
                    thumb_full_url: data.thumb_full_url,
                    alt: nameInput?.value.trim() || '',
                });
                syncGalleryState();
            }

            showAdminShopToast(data.message || 'Đã nén WebP cục bộ thành công!');
        } catch {
            showAdminShopToast('Lỗi kết nối khi tải ảnh lên máy chủ.', true);
        } finally {
            pasteZone.classList.remove('is-dragover');
        }
    }

    // Chọn hoặc kéo thả nhiều file ảnh
    pasteZone.addEventListener('click', (e) => {
        if (e.target === ajaxFileInput) return;
        ajaxFileInput?.click();
    });

    ajaxFileInput?.addEventListener('change', async () => {
        const files = Array.from(ajaxFileInput.files || []);
        for (const file of files) {
            const fd = new FormData();
            fd.append('image_file', file);
            await sendToWebpConverter(fd);
        }
        ajaxFileInput.value = '';
    });

    pasteZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        pasteZone.classList.add('is-dragover');
    });
    pasteZone.addEventListener('dragleave', () => pasteZone.classList.remove('is-dragover'));
    pasteZone.addEventListener('drop', async (e) => {
        e.preventDefault();
        pasteZone.classList.remove('is-dragover');
        const files = Array.from(e.dataTransfer?.files || []).filter((f) => f.type.startsWith('image/'));
        for (const file of files) {
            const fd = new FormData();
            fd.append('image_file', file);
            await sendToWebpConverter(fd);
        }
    });

    // Bắt sự kiện Ctrl+V dán ảnh chụp màn hình ở bất kỳ đâu trên trang form!
    document.addEventListener('paste', async (e) => {
        const items = Array.from(e.clipboardData?.items || []);
        const imageItem = items.find((it) => it.type.startsWith('image/'));
        if (!imageItem) return;

        const blob = imageItem.getAsFile();
        if (!blob) return;

        e.preventDefault();
        showAdminShopToast('Đang cắt & nén ảnh vừa dán sang WebP cục bộ...');
        const fd = new FormData();
        fd.append('image_file', blob, 'pasted-product.png');
        await sendToWebpConverter(fd);
    });

    // Tải ảnh từ URL ngoài về WebP cục bộ
    fetchUrlBtn?.addEventListener('click', async () => {
        const rawUrl = remoteUrlInput?.value.trim() || '';
        if (!/^https?:\/\//i.test(rawUrl)) {
            showAdminShopToast('Vui lòng dán URL ảnh hợp lệ (bắt đầu bằng https://).', true);
            return;
        }
        const fd = new FormData();
        fd.append('image_url', rawUrl);
        await sendToWebpConverter(fd);
        if (remoteUrlInput) remoteUrlInput.value = '';
    });
}

initProductTableActions();
initProductAndCategoryForm();

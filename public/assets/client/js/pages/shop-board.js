/**
 * MAYHEN.VN — GÓC PHỐI & DỰ TRÙ ĐỒ CƯỚI (WEDDING STYLING BOARD)
 * Pure Vanilla ES Module — 0 Dependencies, 0 Shopee URL Leakage, Mobile-First 60fps.
 * Tính năng:
 * 1. Lưu trực tiếp trên localStorage (0ms, không cần đăng nhập) + tự đồng bộ giá/ảnh mới nhất từ DB.
 * 2. Khay nổi thông minh + Ngăn kéo trượt nhanh trên mọi trang /shop*.
 * 3. Trang /shop/goc-phoi-cuoi: 2 chế độ (Bảng Phối Moodboard 4 phông nền + Kéo-thả tự do Pointer Events & Bảng Dự Trù / Checklist Đã Đặt).
 * 4. Chia sẻ link Zalo (?s=code:qty&bg=...&t=...) & Xuất Ảnh Bảng Phối PNG chất lượng cao bằng HTML5 Canvas 2D.
 */

const STORAGE_KEY = 'mayhen_shop_board_v1';
const MAX_BOARD_ITEMS = 40;
const DEFAULT_TITLE = 'Góc Phối Đồ Cưới Của Chúng Mình';
const ALLOWED_BGS = ['linen', 'gallery', 'walnut', 'crimson'];

const BG_PALETTES = {
    linen: {
        canvasBg: '#F4EFE6',
        border: '#DFD4C2',
        ink: '#1C1917',
        muted: '#6E675E',
        accent: '#8C6A3E',
        cardBg: '#FFFFFF',
    },
    gallery: {
        canvasBg: '#FAF9F7',
        border: '#E6E1D9',
        ink: '#1C1917',
        muted: '#6D6760',
        accent: '#8C6A3E',
        cardBg: '#FFFFFF',
    },
    walnut: {
        canvasBg: '#3A2D25',
        border: '#57453A',
        ink: '#FBF7F0',
        muted: '#D7C8B6',
        accent: '#D8B782',
        cardBg: '#FFFFFF',
    },
    crimson: {
        canvasBg: '#641E23',
        border: '#843037',
        ink: '#FFF8F2',
        muted: '#E8C9C3',
        accent: '#E3BE7E',
        cardBg: '#FFFFFF',
    },
};

let toastFn = () => {};
let highestZIndex = 10;
let viewModeShared = false;
let activeItemsOverride = null; // Dùng khi mở link chia sẻ ?s=... để không đè lên bảng cá nhân
let sharedBgOverride = 'linen';
let sharedTitleOverride = DEFAULT_TITLE;
let sharedLayoutOverride = 'grid';
let activeZoneFilter = '';
let suggestionsPool = [];
let hasHydratedOnce = false;
let savedBadgeTimer = null;
let boardState = loadLocalState();

function formatVnd(amount) {
    const n = Math.max(0, Math.round(Number(amount) || 0));
    return n.toLocaleString('vi-VN') + 'đ';
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function defaultCanvasCoords(index) {
    const col = index % 3;
    const row = Math.floor(index / 3);
    const jitterX = (index % 2 === 0 ? 1.2 : -0.8);
    const jitterY = (col === 1 ? 3.5 : 0);
    return {
        x: Math.min(72, Math.max(2, 4 + col * 31 + jitterX)),
        y: Math.min(74, Math.max(3, 5 + row * 34 + jitterY)),
        scale: 1,
        z: index + 2,
    };
}

function normalizeMeta(raw) {
    if (!raw || typeof raw !== 'object') return null;
    const code = String(raw.code || '').trim();
    if (!code) return null;

    const priceVnd = Math.max(0, parseInt(raw.price_vnd ?? 0, 10) || 0);
    const origVnd = raw.original_price_vnd !== null && raw.original_price_vnd !== undefined && Number(raw.original_price_vnd) > 0
        ? parseInt(raw.original_price_vnd, 10)
        : null;

    return {
        code,
        name: String(raw.name || 'Phụ kiện cưới'),
        slug: String(raw.slug || ''),
        sku: String(raw.sku || ''),
        thumb: String(raw.thumb || raw.cover || ''),
        cover: String(raw.cover || raw.thumb || ''),
        alt: String(raw.alt || raw.name || ''),
        price_vnd: priceVnd,
        original_price_vnd: origVnd,
        discount_percent: Math.max(0, parseInt(raw.discount_percent ?? 0, 10) || 0),
        price_formatted: String(raw.price_formatted || raw.price || formatVnd(priceVnd)),
        original_price_formatted: raw.original_price_formatted || raw.original_price || (origVnd ? formatVnd(origVnd) : null),
        stage_key: String(raw.stage_key || ''),
        stage_label: String(raw.stage_label || raw.category_name || 'Phụ kiện cưới'),
        category_name: String(raw.category_name || 'Phụ kiện cưới'),
        days_before: raw.days_before ? parseInt(raw.days_before, 10) : null,
        voucher_code: raw.voucher_code ? String(raw.voucher_code) : null,
        voucher_note: raw.voucher_note ? String(raw.voucher_note) : null,
        in_stock: raw.in_stock !== false,
        detail_url: String(raw.detail_url || '#'),
        go_url: String(raw.go_url || '#'),
    };
}

function loadLocalState() {
    const fallback = {
        title: DEFAULT_TITLE,
        bg: 'linen',
        view: 'moodboard',
        layout: 'grid',
        items: [],
    };
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) return fallback;
        const parsed = JSON.parse(raw);
        if (!parsed || typeof parsed !== 'object') return fallback;

        const cleanItems = [];
        const seen = new Set();
        let maxLoadedZ = 10;
        (Array.isArray(parsed.items) ? parsed.items : []).forEach((it, idx) => {
            if (!it || typeof it !== 'object') return;
            const code = String(it.code || '').trim();
            if (!code || seen.has(code)) return;
            seen.add(code);
            const def = defaultCanvasCoords(idx);
            const zVal = Math.max(1, parseInt(it.z ?? def.z, 10) || def.z);
            if (zVal > maxLoadedZ) maxLoadedZ = zVal;
            cleanItems.push({
                code,
                qty: Math.max(1, Math.min(999, parseInt(it.qty ?? 1, 10) || 1)),
                checked: Boolean(it.checked),
                x: Number.isFinite(Number(it.x)) ? Number(it.x) : def.x,
                y: Number.isFinite(Number(it.y)) ? Number(it.y) : def.y,
                scale: Number.isFinite(Number(it.scale)) ? Math.max(0.75, Math.min(1.45, Number(it.scale))) : 1,
                z: zVal,
                meta: normalizeMeta(it.meta) || { code, name: 'Sản phẩm cưới', price_vnd: 0, price_formatted: '0đ', stage_key: '', stage_label: 'Phụ kiện cưới', thumb: '', cover: '', detail_url: '#', go_url: '#' },
            });
        });
        highestZIndex = Math.max(highestZIndex, maxLoadedZ);

        return {
            title: String(parsed.title || DEFAULT_TITLE).trim().slice(0, 80) || DEFAULT_TITLE,
            bg: ALLOWED_BGS.includes(parsed.bg) ? parsed.bg : 'linen',
            view: parsed.view === 'checklist' ? 'checklist' : 'moodboard',
            layout: parsed.layout === 'canvas' ? 'canvas' : 'grid',
            items: cleanItems.slice(0, MAX_BOARD_ITEMS),
        };
    } catch {
        return fallback;
    }
}

function saveLocalState(showIndicator = true) {
    try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(boardState));
        if (showIndicator) {
            flashSavedBadge();
        }
    } catch {
        // Phòng trường hợp trình duyệt ẩn danh chặn storage quota
    }
}

function flashSavedBadge() {
    const badge = document.getElementById('mayhenBoardSavedBadge');
    if (!badge) return;
    badge.textContent = '✓ Đã tự động lưu';
    badge.hidden = false;
    badge.classList.add('is-pulse');
    window.clearTimeout(savedBadgeTimer);
    savedBadgeTimer = window.setTimeout(() => {
        badge.classList.remove('is-pulse');
    }, 1200);
}

function getWorkingItems() {
    return viewModeShared && Array.isArray(activeItemsOverride) ? activeItemsOverride : boardState.items;
}

function getWorkingBg() {
    return viewModeShared ? sharedBgOverride : boardState.bg;
}

function getWorkingTitle() {
    return viewModeShared ? sharedTitleOverride : boardState.title;
}

function getWorkingLayout() {
    return viewModeShared ? sharedLayoutOverride : boardState.layout;
}

function computeStats(items) {
    let totalUnits = 0;
    let totalVnd = 0;
    let remainingVnd = 0;
    let totalSavings = 0;
    let checkedCount = 0;
    let maxDaysBefore = 0;

    items.forEach((it) => {
        const qty = Math.max(1, Number(it.qty) || 1);
        const price = Math.max(0, Number(it.meta?.price_vnd) || 0);
        const orig = Number(it.meta?.original_price_vnd) || 0;
        const lineTotal = price * qty;

        totalUnits += qty;
        totalVnd += lineTotal;
        if (it.checked) {
            checkedCount++;
        } else {
            remainingVnd += lineTotal;
        }
        if (orig > price) {
            totalSavings += (orig - price) * qty;
        }
        const days = Number(it.meta?.days_before) || 0;
        if (days > maxDaysBefore) {
            maxDaysBefore = days;
        }
    });

    return {
        itemCount: items.length,
        totalUnits,
        totalVnd,
        remainingVnd,
        totalSavings,
        checkedCount,
        maxDaysBefore,
    };
}

function isInPersonalBoard(code) {
    return boardState.items.some((it) => it.code === code);
}

function addOrToggleItem(metaRaw, forceAdd = false) {
    const meta = normalizeMeta(metaRaw);
    if (!meta) return false;

    const existingIdx = boardState.items.findIndex((it) => it.code === meta.code);
    if (existingIdx >= 0) {
        if (forceAdd) {
            boardState.items[existingIdx].meta = { ...boardState.items[existingIdx].meta, ...meta };
            saveLocalState();
            return true;
        }
        boardState.items.splice(existingIdx, 1);
        saveLocalState();
        toastFn(`Đã bỏ "${meta.name}" khỏi Góc Phối.`);
        refreshAllUI();
        return false;
    }

    if (boardState.items.length >= MAX_BOARD_ITEMS) {
        toastFn(`Góc Phối hỗ trợ tối đa ${MAX_BOARD_ITEMS} món cùng lúc.`);
        return false;
    }

    const pos = defaultCanvasCoords(boardState.items.length);
    highestZIndex++;
    boardState.items.push({
        code: meta.code,
        qty: 1,
        checked: false,
        x: pos.x,
        y: pos.y,
        scale: 1,
        z: highestZIndex,
        meta,
    });
    saveLocalState();
    toastFn(`✓ Đã thêm "${meta.name}" vào Góc Phối Cưới!`);
    refreshAllUI();
    return true;
}

function updateItemQty(code, delta) {
    const list = getWorkingItems();
    const target = list.find((it) => it.code === code);
    if (!target) return;
    target.qty = Math.max(1, Math.min(999, (Number(target.qty) || 1) + delta));
    if (!viewModeShared) saveLocalState();
    refreshAllUI();
}

function toggleItemChecked(code) {
    const list = getWorkingItems();
    const target = list.find((it) => it.code === code);
    if (!target) return;
    target.checked = !target.checked;
    if (!viewModeShared) saveLocalState();
    refreshAllUI();
}

function removeItemByCode(code) {
    const list = getWorkingItems();
    const idx = list.findIndex((it) => it.code === code);
    if (idx < 0) return;
    const removedName = list[idx].meta?.name || 'sản phẩm';
    list.splice(idx, 1);
    if (!viewModeShared) saveLocalState();
    toastFn(`Đã bỏ "${removedName}" khỏi Góc Phối.`);
    refreshAllUI();
}

function moveItemOrder(code, direction) {
    const list = getWorkingItems();
    const idx = list.findIndex((it) => it.code === code);
    const swapIdx = idx + direction;
    if (idx < 0 || swapIdx < 0 || swapIdx >= list.length) return;
    const tmp = list[idx];
    list[idx] = list[swapIdx];
    list[swapIdx] = tmp;
    if (!viewModeShared) saveLocalState();
    refreshAllUI();
}

function adjustCanvasScale(code, delta) {
    const list = getWorkingItems();
    const target = list.find((it) => it.code === code);
    if (!target) return;
    target.scale = Math.round(Math.max(0.75, Math.min(1.45, (Number(target.scale) || 1) + delta)) * 100) / 100;
    if (!viewModeShared) saveLocalState();
    refreshAllUI();
}

function buildShareUrl(baseUrl) {
    const items = getWorkingItems();
    const url = new URL(baseUrl, window.location.origin);
    if (items.length === 0) return url.toString();

    const encoded = items.map((it) => (it.qty > 1 ? `${it.code}:${it.qty}` : it.code)).join(',');
    url.searchParams.set('s', encoded);
    const bg = getWorkingBg();
    if (bg && bg !== 'linen') {
        url.searchParams.set('bg', bg);
    }
    const layout = getWorkingLayout();
    if (layout === 'canvas') {
        url.searchParams.set('l', 'canvas');
        const posEncoded = items
            .map((it) => `${Math.round((Number(it.x) || 0) * 10) / 10}_${Math.round((Number(it.y) || 0) * 10) / 10}_${Math.round((Number(it.scale) || 1) * 100) / 100}`)
            .join(',');
        url.searchParams.set('p', posEncoded);
    }
    const title = getWorkingTitle();
    if (title && title !== DEFAULT_TITLE) {
        url.searchParams.set('t', title);
    }
    return url.toString();
}

async function shareCurrentBoard(baseUrl) {
    const items = getWorkingItems();
    if (items.length === 0) {
        toastFn('Hãy thêm ít nhất 1 sản phẩm vào Góc Phối trước khi gửi chia sẻ.');
        return;
    }

    const shareUrl = buildShareUrl(baseUrl);
    const stats = computeStats(items);
    const title = `${getWorkingTitle()} (${stats.itemCount} món · ${formatVnd(stats.totalVnd)})`;

    if (navigator.share) {
        try {
            await navigator.share({ title, url: shareUrl });
            return;
        } catch {
            // Người dùng đóng hộp chia sẻ hệ thống -> fallback copy
        }
    }

    try {
        await navigator.clipboard.writeText(shareUrl);
        toastFn('✓ Đã sao chép link Góc Phối Cưới — dán vào Zalo để xem chung ngay!');
    } catch {
        toastFn('Hãy sao chép đường dẫn trên thanh địa chỉ để gửi qua Zalo.');
    }
}

/* =========================================================================
 * HYDRATE TỪ SERVER (CẬP NHẬT GIÁ, ẢNH MỚI NHẤT & GỢI Ý CÙNG GÓC CƯỚI)
 * ========================================================================= */
async function hydrateFromServer(hydrateUrl) {
    if (!hydrateUrl) return;
    const requestedCodes = getWorkingItems().map((it) => it.code);
    const requestedSet = new Set(requestedCodes);

    try {
        const res = await fetch(hydrateUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json',
            },
            body: JSON.stringify({ codes: requestedCodes }),
        });
        if (!res.ok) return;
        const data = await res.json();
        if (!data || !data.success) return;

        hasHydratedOnce = true;

        if (Array.isArray(data.items) && requestedCodes.length > 0) {
            const freshByCode = new Map();
            data.items.forEach((p) => {
                const norm = normalizeMeta(p);
                if (norm) freshByCode.set(norm.code, norm);
            });

            // Đọc lại danh sách LIVE sau await để tuyệt đối không làm mất tọa độ kéo thả / món mới thêm trong lúc chờ API
            const liveList = getWorkingItems();
            const updatedList = [];
            liveList.forEach((it) => {
                const fresh = freshByCode.get(it.code);
                if (fresh) {
                    updatedList.push({ ...it, meta: fresh });
                } else if (!requestedSet.has(it.code)) {
                    // Sản phẩm khách vừa thêm mới trong khi request đang chạy -> giữ nguyên!
                    updatedList.push(it);
                }
            });

            if (viewModeShared && Array.isArray(activeItemsOverride)) {
                activeItemsOverride = updatedList;
            } else {
                boardState.items = updatedList;
                saveLocalState(false);
            }
        }

        if (Array.isArray(data.suggestions)) {
            suggestionsPool = data.suggestions.map(normalizeMeta).filter(Boolean);
        }

        refreshAllUI();
    } catch {
        // Vẫn hoạt động mượt hoàn toàn từ snapshot localStorage nếu mất mạng tạm thời
    }
}

/* =========================================================================
 * ĐỒNG BỘ TẤT CẢ NÚT "+ GÓC PHỐI" & HUY HIỆU ĐẾM TRÊN TRANG
 * ========================================================================= */
export function syncBoardButtonForProduct(btn, payloadObj = null) {
    if (!btn) return;
    if (payloadObj && typeof payloadObj === 'object') {
        const norm = normalizeMeta(payloadObj);
        if (norm) {
            btn.setAttribute('data-board-code', norm.code);
            btn.setAttribute('data-board-payload', JSON.stringify(norm));
        }
    }

    const code = btn.getAttribute('data-board-code') || '';
    const active = code !== '' && isInPersonalBoard(code);

    btn.classList.toggle('is-in-board', active);
    btn.setAttribute('aria-pressed', active ? 'true' : 'false');

    const plusIcon = btn.querySelector('[data-board-icon-plus]');
    const checkIcon = btn.querySelector('[data-board-icon-check]');
    if (plusIcon && checkIcon) {
        plusIcon.hidden = active;
        checkIcon.hidden = !active;
        btn.title = active ? 'Đã có trong Góc Phối (bấm để bỏ ra)' : 'Thêm vào Góc Phối Cưới';
        return;
    }

    const addLabel = btn.getAttribute('data-board-label-add');
    const addedLabel = btn.getAttribute('data-board-label-added');
    if (addLabel && addedLabel) {
        btn.textContent = active ? addedLabel : addLabel;
    }
}

function syncAllToggleButtons() {
    document.querySelectorAll('[data-mayhen-board-toggle]').forEach((btn) => {
        syncBoardButtonForProduct(btn);
    });

    const count = boardState.items.length;
    document.querySelectorAll('[data-mayhen-board-count-badge]').forEach((badge) => {
        badge.textContent = String(count);
        badge.hidden = count === 0;
    });
}

/* =========================================================================
 * KHAY NỔI THÔNG MINH & NGĂN KÉO TRƯỢT NHANH (TRÊN /shop, DANH MỤC, CHI TIẾT)
 * ========================================================================= */
function createOutboundBuyForm(meta, placement, btnText, btnClass = 'mayhen_shop_buy_btn') {
    const form = document.createElement('form');
    form.action = meta.go_url || '#';
    form.method = 'POST';
    form.target = '_blank';
    form.rel = 'nofollow noopener';
    form.className = 'mayhen_shop_go_form';

    const hiddenPlacement = document.createElement('input');
    hiddenPlacement.type = 'hidden';
    hiddenPlacement.name = 'placement';
    hiddenPlacement.value = placement;

    const btn = document.createElement('button');
    btn.type = 'submit';
    btn.className = btnClass;
    btn.textContent = btnText;

    form.addEventListener('submit', () => {
        const list = getWorkingItems();
        const found = list.find((it) => it.code === meta.code);
        if (found && !found.checked) {
            toastFn('Đang mở gian hàng ưu đãi — đặt xong nhớ tick ✓ Đã đặt nhé!');
        }
    });

    form.append(hiddenPlacement, btn);
    return form;
}

function renderFloatingDockAndDrawer() {
    const root = document.getElementById('mayhenShopBoardRoot');
    if (!root) return;

    const dock = document.getElementById('mayhenShopBoardDock');
    const dockThumbs = document.getElementById('mayhenShopBoardDockThumbs');
    const dockMeta = document.getElementById('mayhenShopBoardDockMeta');
    const drawerMosaicWrap = document.getElementById('mayhenShopDrawerMosaicWrap');
    const drawerMosaic = document.getElementById('mayhenShopDrawerMosaic');
    const drawerList = document.getElementById('mayhenShopDrawerList');
    const drawerEmpty = document.getElementById('mayhenShopDrawerEmpty');
    const drawerTotal = document.getElementById('mayhenShopDrawerTotalPrice');
    const drawerSavings = document.getElementById('mayhenShopDrawerSavings');

    const items = boardState.items;
    const stats = computeStats(items);

    if (dock) {
        dock.hidden = items.length === 0;
    }

    if (dockThumbs) {
        dockThumbs.replaceChildren();
        items.slice(0, 3).forEach((it) => {
            const img = document.createElement('img');
            img.src = it.meta.thumb || it.meta.cover;
            img.alt = '';
            img.width = 28;
            img.height = 28;
            img.className = 'mayhen_shop_board_dock_thumb';
            dockThumbs.appendChild(img);
        });
    }

    if (dockMeta) {
        dockMeta.textContent = `${stats.itemCount} món · ${formatVnd(stats.totalVnd)}`;
    }

    if (drawerTotal) drawerTotal.textContent = formatVnd(stats.totalVnd);
    if (drawerSavings) {
        drawerSavings.textContent = stats.totalSavings > 0 ? `Tiết kiệm ${formatVnd(stats.totalSavings)}` : '';
        drawerSavings.hidden = stats.totalSavings <= 0;
    }

    if (drawerEmpty) drawerEmpty.hidden = items.length > 0;

    if (drawerMosaicWrap && drawerMosaic) {
        drawerMosaic.replaceChildren();
        drawerMosaicWrap.hidden = items.length === 0;
        items.slice(0, 8).forEach((it) => {
            const tile = document.createElement('a');
            tile.href = it.meta.detail_url || '#';
            tile.className = 'mayhen_shop_board_drawer_mosaic_tile';
            tile.title = it.meta.name;

            const img = document.createElement('img');
            img.src = it.meta.thumb || it.meta.cover;
            img.alt = it.meta.name;
            img.loading = 'lazy';
            tile.appendChild(img);
            drawerMosaic.appendChild(tile);
        });
    }

    if (drawerList) {
        drawerList.replaceChildren();
        items.forEach((it) => {
            const row = document.createElement('div');
            row.className = `mayhen_shop_board_drawer_item ${it.checked ? 'is-checked' : ''}`;

            const imgLink = document.createElement('a');
            imgLink.href = it.meta.detail_url || '#';
            imgLink.className = 'mayhen_shop_board_drawer_thumb_link';
            const img = document.createElement('img');
            img.src = it.meta.thumb || it.meta.cover;
            img.alt = it.meta.name;
            img.width = 56;
            img.height = 56;
            img.className = 'mayhen_shop_board_drawer_thumb';
            imgLink.appendChild(img);

            const info = document.createElement('div');
            info.className = 'mayhen_shop_board_drawer_info';

            const nameLink = document.createElement('a');
            nameLink.href = it.meta.detail_url || '#';
            nameLink.className = 'mayhen_shop_board_drawer_name';
            nameLink.textContent = it.meta.name;

            const priceLine = document.createElement('div');
            priceLine.className = 'mayhen_shop_board_drawer_price_line';
            priceLine.textContent = `${formatVnd(it.meta.price_vnd)} · ${it.meta.stage_label}`;

            const controls = document.createElement('div');
            controls.className = 'mayhen_shop_board_drawer_ctrl_row';

            // Stepper số lượng
            const stepper = document.createElement('div');
            stepper.className = 'mayhen_shop_board_qty_stepper';
            const minusBtn = document.createElement('button');
            minusBtn.type = 'button';
            minusBtn.textContent = '−';
            minusBtn.setAttribute('aria-label', 'Giảm số lượng');
            minusBtn.addEventListener('click', () => updateItemQty(it.code, -1));
            const qtySpan = document.createElement('span');
            qtySpan.textContent = String(it.qty);
            const plusBtn = document.createElement('button');
            plusBtn.type = 'button';
            plusBtn.textContent = '+';
            plusBtn.setAttribute('aria-label', 'Tăng số lượng');
            plusBtn.addEventListener('click', () => updateItemQty(it.code, 1));
            stepper.append(minusBtn, qtySpan, plusBtn);

            // Tick Đã đặt
            const checkBtn = document.createElement('button');
            checkBtn.type = 'button';
            checkBtn.className = `mayhen_shop_board_check_pill ${it.checked ? 'is-checked' : ''}`;
            checkBtn.textContent = it.checked ? '✓ Đã đặt' : 'Chưa đặt';
            checkBtn.addEventListener('click', () => toggleItemChecked(it.code));

            const buyForm = createOutboundBuyForm(it.meta, 'board_drawer', 'Mua ↗', 'mayhen_shop_buy_btn mayhen_shop_board_buy_xs');

            controls.append(stepper, checkBtn, buyForm);
            info.append(nameLink, priceLine, controls);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'mayhen_shop_board_remove_btn';
            removeBtn.textContent = '×';
            removeBtn.title = 'Bỏ khỏi Góc Phối';
            removeBtn.setAttribute('aria-label', `Bỏ ${it.meta.name}`);
            removeBtn.addEventListener('click', () => removeItemByCode(it.code));

            row.append(imgLink, info, removeBtn);
            drawerList.appendChild(row);
        });
    }
}

/* =========================================================================
 * TRANG CHUYÊN BIỆT /shop/goc-phoi-cuoi (MOODBOARD + CHECKLIST + XUẤT PNG)
 * ========================================================================= */
function renderBoardFullPage() {
    const pageEl = document.getElementById('mayhenShopBoardPage');
    if (!pageEl) return;

    const items = getWorkingItems();
    const bg = getWorkingBg();
    const title = getWorkingTitle();
    const stats = computeStats(items);

    const headingEl = document.getElementById('mayhenBoardHeadingDisplay');
    const titleInput = document.getElementById('mayhenBoardTitleInput');
    if (headingEl) headingEl.textContent = title;
    if (titleInput && document.activeElement !== titleInput) titleInput.value = title;

    const summaryGrid = document.getElementById('mayhenBoardSummaryGrid');
    const toolbar = document.getElementById('mayhenBoardToolbar');
    const moodboardPanel = document.getElementById('mayhenBoardMoodboardPanel');
    const checklistPanel = document.getElementById('mayhenBoardChecklistPanel');
    const emptyState = document.getElementById('mayhenBoardEmptyState');

    const hasItems = items.length > 0;
    if (summaryGrid) summaryGrid.hidden = !hasItems;
    if (toolbar) toolbar.hidden = !hasItems;
    if (emptyState) emptyState.hidden = hasItems;

    // 1. Cập nhật 4 chỉ số tổng quan
    const statCount = document.getElementById('mayhenBoardStatCount');
    const statUnits = document.getElementById('mayhenBoardStatUnits');
    const statTotal = document.getElementById('mayhenBoardStatTotal');
    const statRemaining = document.getElementById('mayhenBoardStatRemaining');
    const statSavings = document.getElementById('mayhenBoardStatSavings');
    const statDays = document.getElementById('mayhenBoardStatDays');
    const statProgress = document.getElementById('mayhenBoardStatProgress');
    const progressBar = document.getElementById('mayhenBoardProgressBar');

    if (statCount) statCount.textContent = `${stats.itemCount} món`;
    if (statUnits) statUnits.textContent = `Tổng ${stats.totalUnits} sản phẩm`;
    if (statTotal) statTotal.textContent = formatVnd(stats.totalVnd);
    if (statRemaining) {
        statRemaining.textContent = stats.checkedCount > 0
            ? `Còn cần mua: ${formatVnd(stats.remainingVnd)}`
            : 'Chưa tick món nào đã đặt';
    }
    if (statSavings) statSavings.textContent = stats.totalSavings > 0 ? `-${formatVnd(stats.totalSavings)}` : 'Giá ưu đãi';
    if (statDays) {
        statDays.textContent = stats.maxDaysBefore > 0
            ? `Nên đặt sớm nhất trước lễ ~${stats.maxDaysBefore} ngày`
            : 'Nên đặt trước lễ tối thiểu 10–14 ngày';
    }
    if (statProgress) statProgress.textContent = `${stats.checkedCount} / ${stats.itemCount} món`;
    if (progressBar) {
        const pct = stats.itemCount > 0 ? Math.round((stats.checkedCount / stats.itemCount) * 100) : 0;
        progressBar.style.width = `${pct}%`;
    }

    // 2. Xây dựng bộ lọc theo không gian cưới đang có trong bảng
    const zoneWrap = document.getElementById('mayhenBoardZoneFilters');
    if (zoneWrap) {
        const zoneCounts = new Map();
        items.forEach((it) => {
            const key = it.meta.stage_label || 'Phụ kiện cưới';
            zoneCounts.set(key, (zoneCounts.get(key) || 0) + 1);
        });

        if (activeZoneFilter && !zoneCounts.has(activeZoneFilter)) {
            activeZoneFilter = '';
        }

        zoneWrap.replaceChildren();
        const allBtn = document.createElement('button');
        allBtn.type = 'button';
        allBtn.className = `mayhen_shop_quick_chip ${activeZoneFilter === '' ? 'is-active' : ''}`;
        allBtn.textContent = `Tất cả (${items.length})`;
        allBtn.addEventListener('click', () => {
            activeZoneFilter = '';
            renderBoardFullPage();
        });
        zoneWrap.appendChild(allBtn);

        zoneCounts.forEach((cnt, label) => {
            const zBtn = document.createElement('button');
            zBtn.type = 'button';
            zBtn.className = `mayhen_shop_quick_chip ${activeZoneFilter === label ? 'is-active' : ''}`;
            zBtn.textContent = `${label} (${cnt})`;
            zBtn.addEventListener('click', () => {
                activeZoneFilter = label;
                renderBoardFullPage();
            });
            zoneWrap.appendChild(zBtn);
        });
    }

    const visibleItems = activeZoneFilter
        ? items.filter((it) => (it.meta.stage_label || 'Phụ kiện cưới') === activeZoneFilter)
        : items;

    // 3. Chuyển tab Moodboard vs Checklist
    const viewMode = boardState.view;
    document.querySelectorAll('[data-board-view]').forEach((tab) => {
        const active = tab.getAttribute('data-board-view') === viewMode;
        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    if (moodboardPanel) moodboardPanel.hidden = !hasItems || viewMode !== 'moodboard';
    if (checklistPanel) checklistPanel.hidden = !hasItems || viewMode !== 'checklist';

    // 4. Đồng bộ nút phông nền & kiểu bố cục
    const workingLayout = getWorkingLayout();
    document.querySelectorAll('[data-board-bg]').forEach((sw) => {
        sw.classList.toggle('is-active', sw.getAttribute('data-board-bg') === bg);
    });
    document.querySelectorAll('[data-board-layout]').forEach((btn) => {
        btn.classList.toggle('is-active', btn.getAttribute('data-board-layout') === workingLayout);
    });

    const resetCanvasBtn = document.getElementById('mayhenBoardResetCanvasBtn');
    const canvasHint = document.getElementById('mayhenBoardCanvasHint');
    if (resetCanvasBtn) resetCanvasBtn.hidden = workingLayout !== 'canvas';
    if (canvasHint) canvasHint.hidden = workingLayout !== 'canvas';

    if (hasItems && viewMode === 'moodboard') {
        renderMoodboardStage(visibleItems, bg, workingLayout);
    }
    if (hasItems && viewMode === 'checklist') {
        renderChecklistByZone(visibleItems);
    }

    renderSuggestionsGrid();
}

function renderMoodboardStage(visibleItems, bg, layoutMode) {
    const stage = document.getElementById('mayhenBoardStage');
    if (!stage) return;

    stage.className = `mayhen_shop_board_stage mayhen_shop_board_stage--${bg} mayhen_shop_board_stage--${layoutMode}`;
    stage.setAttribute('data-bg-theme', bg);
    stage.setAttribute('data-layout-mode', layoutMode);
    stage.replaceChildren();

    // Điều chỉnh chiều cao sân khấu tự do đủ rộng khi có nhiều món
    if (layoutMode === 'canvas') {
        const rowsNeeded = Math.max(2, Math.ceil(visibleItems.length / 3));
        stage.style.minHeight = `${Math.max(540, rowsNeeded * 260)}px`;
    } else {
        stage.style.minHeight = '';
    }

    visibleItems.forEach((it, idx) => {
        const tile = document.createElement('article');
        tile.className = `mayhen_shop_board_tile ${it.checked ? 'is-checked' : ''}`;
        tile.setAttribute('data-tile-code', it.code);

        if (layoutMode === 'canvas') {
            tile.style.left = `${it.x}%`;
            tile.style.top = `${it.y}%`;
            tile.style.zIndex = String(it.z || idx + 1);
            tile.style.transform = `scale(${it.scale || 1})`;
        }

        // Thanh thao tác góc trên thẻ phối
        const topTools = document.createElement('div');
        topTools.className = 'mayhen_shop_board_tile_tools';

        const stageBadge = document.createElement('span');
        stageBadge.className = 'mayhen_shop_board_tile_tag';
        stageBadge.textContent = it.checked ? '✓ Đã đặt' : (it.meta.stage_label || 'Đồ cưới');

        const rightBtns = document.createElement('div');
        rightBtns.className = 'mayhen_shop_board_tile_btn_group';

        if (layoutMode === 'canvas') {
            const smBtn = document.createElement('button');
            smBtn.type = 'button';
            smBtn.className = 'mayhen_shop_board_tile_mini_btn';
            smBtn.textContent = '−';
            smBtn.title = 'Thu nhỏ ảnh trên khung phối';
            smBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                adjustCanvasScale(it.code, -0.15);
            });

            const lgBtn = document.createElement('button');
            lgBtn.type = 'button';
            lgBtn.className = 'mayhen_shop_board_tile_mini_btn';
            lgBtn.textContent = '+';
            lgBtn.title = 'Phóng to ảnh trên khung phối';
            lgBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                adjustCanvasScale(it.code, 0.15);
            });
            rightBtns.append(smBtn, lgBtn);
        } else if (visibleItems.length > 1) {
            const leftBtn = document.createElement('button');
            leftBtn.type = 'button';
            leftBtn.className = 'mayhen_shop_board_tile_mini_btn';
            leftBtn.textContent = '←';
            leftBtn.title = 'Đưa lên trước';
            leftBtn.addEventListener('click', () => moveItemOrder(it.code, -1));

            const rightBtn = document.createElement('button');
            rightBtn.type = 'button';
            rightBtn.className = 'mayhen_shop_board_tile_mini_btn';
            rightBtn.textContent = '→';
            rightBtn.title = 'Đưa ra sau';
            rightBtn.addEventListener('click', () => moveItemOrder(it.code, 1));
            rightBtns.append(leftBtn, rightBtn);
        }

        const rmBtn = document.createElement('button');
        rmBtn.type = 'button';
        rmBtn.className = 'mayhen_shop_board_tile_mini_btn mayhen_shop_board_tile_mini_btn--rm';
        rmBtn.textContent = '×';
        rmBtn.title = 'Bỏ khỏi bảng phối';
        rmBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            removeItemByCode(it.code);
        });
        rightBtns.appendChild(rmBtn);

        topTools.append(stageBadge, rightBtns);

        // Khung ảnh vuông sạch sẽ (trong chế độ Canvas dùng để kéo thả trực tiếp)
        const mediaWrap = document.createElement('div');
        mediaWrap.className = 'mayhen_shop_board_tile_media';
        const img = document.createElement('img');
        img.src = it.meta.cover || it.meta.thumb;
        img.alt = it.meta.alt || it.meta.name;
        img.loading = 'lazy';
        img.draggable = false;
        mediaWrap.appendChild(img);

        if (layoutMode === 'canvas') {
            attachFreeCanvasDrag(tile, mediaWrap, stage, it);
        }

        // Chân thẻ polaroid: Tên + Giá × SL + nút Mua ↗
        const foot = document.createElement('div');
        foot.className = 'mayhen_shop_board_tile_foot';

        const nameLink = document.createElement('a');
        nameLink.href = it.meta.detail_url || '#';
        nameLink.className = 'mayhen_shop_board_tile_name';
        nameLink.textContent = it.meta.name;
        nameLink.title = it.meta.name;

        const bottomRow = document.createElement('div');
        bottomRow.className = 'mayhen_shop_board_tile_bottom';

        const priceSpan = document.createElement('span');
        priceSpan.className = 'mayhen_shop_board_tile_price';
        priceSpan.textContent = it.qty > 1
            ? `${formatVnd(it.meta.price_vnd)} ×${it.qty}`
            : formatVnd(it.meta.price_vnd);

        const buyForm = createOutboundBuyForm(it.meta, 'board_moodboard', 'Mua ↗', 'mayhen_shop_buy_btn mayhen_shop_board_buy_xs');
        bottomRow.append(priceSpan, buyForm);

        foot.append(nameLink, bottomRow);
        tile.append(topTools, mediaWrap, foot);
        stage.appendChild(tile);
    });
}

function attachFreeCanvasDrag(tileEl, handleEl, stageEl, itemObj) {
    let dragging = false;
    let startClientX = 0;
    let startClientY = 0;
    let origPctX = itemObj.x;
    let origPctY = itemObj.y;
    let lastSaveTs = 0;

    handleEl.addEventListener('pointerdown', (e) => {
        if (e.button !== 0 && e.pointerType === 'mouse') return;
        e.preventDefault();
        dragging = true;
        startClientX = e.clientX;
        startClientY = e.clientY;
        origPctX = itemObj.x;
        origPctY = itemObj.y;
        highestZIndex++;
        itemObj.z = highestZIndex;
        tileEl.style.zIndex = String(highestZIndex);
        tileEl.classList.add('is-dragging');
        handleEl.setPointerCapture?.(e.pointerId);
        if (!viewModeShared) saveLocalState(false);
    });

    handleEl.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        const rect = stageEl.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) return;

        const dxPct = ((e.clientX - startClientX) / rect.width) * 100;
        const dyPct = ((e.clientY - startClientY) / rect.height) * 100;
        const tileW = (tileEl.offsetWidth / rect.width) * 100;
        const tileH = (tileEl.offsetHeight / rect.height) * 100;

        itemObj.x = Math.round(Math.max(0, Math.min(Math.max(4, 100 - tileW), origPctX + dxPct)) * 10) / 10;
        itemObj.y = Math.round(Math.max(0, Math.min(Math.max(4, 100 - tileH), origPctY + dyPct)) * 10) / 10;

        tileEl.style.left = `${itemObj.x}%`;
        tileEl.style.top = `${itemObj.y}%`;

        // Lưu tự động ngay cả khi đang kéo để không bao giờ mất tọa độ nếu F5 đột ngột
        const now = Date.now();
        if (!viewModeShared && now - lastSaveTs > 200) {
            lastSaveTs = now;
            saveLocalState(false);
        }
    });

    const endDrag = () => {
        if (!dragging) return;
        dragging = false;
        tileEl.classList.remove('is-dragging');
        if (!viewModeShared) saveLocalState(true);
    };

    handleEl.addEventListener('pointerup', endDrag);
    handleEl.addEventListener('pointercancel', endDrag);
    handleEl.addEventListener('lostpointercapture', endDrag);
}

function renderChecklistByZone(visibleItems) {
    const wrap = document.getElementById('mayhenBoardChecklistPanel');
    if (!wrap) return;
    wrap.replaceChildren();

    // Nhóm tự động theo góc không gian cưới
    const groups = new Map();
    visibleItems.forEach((it) => {
        const label = it.meta.stage_label || 'Phụ kiện cưới';
        if (!groups.has(label)) groups.set(label, []);
        groups.get(label).push(it);
    });

    groups.forEach((groupItems, groupLabel) => {
        const groupSubtotal = groupItems.reduce((sum, it) => sum + (it.meta.price_vnd * it.qty), 0);
        const groupChecked = groupItems.filter((it) => it.checked).length;

        const card = document.createElement('section');
        card.className = 'mayhen_shop_board_group_card';

        const head = document.createElement('div');
        head.className = 'mayhen_shop_board_group_head';

        const titleWrap = document.createElement('div');
        const h3 = document.createElement('h3');
        h3.className = 'mayhen_shop_board_group_title';
        h3.textContent = groupLabel;
        const sub = document.createElement('span');
        sub.className = 'mayhen_shop_board_group_meta';
        sub.textContent = `${groupItems.length} món · Đã đặt ${groupChecked}/${groupItems.length}`;
        titleWrap.append(h3, sub);

        const subTotalEl = document.createElement('div');
        subTotalEl.className = 'mayhen_shop_board_group_subtotal';
        subTotalEl.textContent = formatVnd(groupSubtotal);

        head.append(titleWrap, subTotalEl);

        const listEl = document.createElement('div');
        listEl.className = 'mayhen_shop_board_checklist_rows';

        groupItems.forEach((it) => {
            const row = document.createElement('div');
            row.className = `mayhen_shop_board_check_row ${it.checked ? 'is-checked' : ''}`;

            const tickLabel = document.createElement('label');
            tickLabel.className = 'mayhen_shop_board_checkbox_wrap';
            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.checked = it.checked;
            cb.setAttribute('aria-label', `Đánh dấu đã đặt ${it.meta.name}`);
            cb.addEventListener('change', () => toggleItemChecked(it.code));
            tickLabel.appendChild(cb);

            const thumbLink = document.createElement('a');
            thumbLink.href = it.meta.detail_url || '#';
            thumbLink.className = 'mayhen_shop_board_row_thumb_link';
            const img = document.createElement('img');
            img.src = it.meta.thumb || it.meta.cover;
            img.alt = it.meta.name;
            img.width = 64;
            img.height = 64;
            img.loading = 'lazy';
            thumbLink.appendChild(img);

            const infoCol = document.createElement('div');
            infoCol.className = 'mayhen_shop_board_row_info';

            const nameA = document.createElement('a');
            nameA.href = it.meta.detail_url || '#';
            nameA.className = 'mayhen_shop_board_row_name';
            nameA.textContent = it.meta.name;

            const metaLine = document.createElement('div');
            metaLine.className = 'mayhen_shop_board_row_meta';
            const metaParts = [formatVnd(it.meta.price_vnd) + '/món'];
            if (it.meta.days_before) metaParts.push(`Nên đặt trước lễ ~${it.meta.days_before} ngày`);
            metaLine.textContent = metaParts.join(' · ');

            infoCol.append(nameA, metaLine);

            if (it.meta.voucher_code) {
                const vBtn = document.createElement('button');
                vBtn.type = 'button';
                vBtn.className = 'mayhen_shop_board_voucher_pill';
                vBtn.setAttribute('data-mayhen-shop-copy-voucher', '');
                vBtn.setAttribute('data-voucher-code', it.meta.voucher_code);
                vBtn.textContent = `Mã ${it.meta.voucher_code} (Copy)`;
                infoCol.appendChild(vBtn);
            }

            const rightCol = document.createElement('div');
            rightCol.className = 'mayhen_shop_board_row_actions';

            const stepper = document.createElement('div');
            stepper.className = 'mayhen_shop_board_qty_stepper';
            const dec = document.createElement('button');
            dec.type = 'button';
            dec.textContent = '−';
            dec.addEventListener('click', () => updateItemQty(it.code, -1));
            const qtyVal = document.createElement('span');
            qtyVal.textContent = String(it.qty);
            const inc = document.createElement('button');
            inc.type = 'button';
            inc.textContent = '+';
            inc.addEventListener('click', () => updateItemQty(it.code, 1));
            stepper.append(dec, qtyVal, inc);

            const lineTotal = document.createElement('div');
            lineTotal.className = 'mayhen_shop_board_row_subtotal';
            lineTotal.textContent = formatVnd(it.meta.price_vnd * it.qty);

            const buyForm = createOutboundBuyForm(it.meta, 'board_list', 'Mua Ưu Đãi ↗', 'mayhen_shop_buy_btn mayhen_shop_board_buy_sm');

            const rmBtn = document.createElement('button');
            rmBtn.type = 'button';
            rmBtn.className = 'mayhen_shop_board_remove_btn';
            rmBtn.textContent = '×';
            rmBtn.title = 'Bỏ khỏi Góc Phối';
            rmBtn.addEventListener('click', () => removeItemByCode(it.code));

            rightCol.append(stepper, lineTotal, buyForm, rmBtn);
            row.append(tickLabel, thumbLink, infoCol, rightCol);
            listEl.appendChild(row);
        });

        card.append(head, listEl);
        wrap.appendChild(card);
    });
}

function renderSuggestionsGrid() {
    const grid = document.getElementById('mayhenBoardSuggestGrid');
    const sec = document.getElementById('mayhenBoardSuggestSection');
    if (!grid || !sec) return;

    const existingCodes = new Set(getWorkingItems().map((it) => it.code));
    const list = suggestionsPool.filter((p) => !existingCodes.has(p.code)).slice(0, 6);

    sec.hidden = list.length === 0;
    grid.replaceChildren();

    list.forEach((p) => {
        const card = document.createElement('article');
        card.className = 'mayhen_shop_board_suggest_card';

        const link = document.createElement('a');
        link.href = p.detail_url || '#';
        link.className = 'mayhen_shop_board_suggest_media';
        const img = document.createElement('img');
        img.src = p.thumb || p.cover;
        img.alt = p.name;
        img.loading = 'lazy';
        link.appendChild(img);

        const body = document.createElement('div');
        body.className = 'mayhen_shop_board_suggest_body';

        const title = document.createElement('a');
        title.href = p.detail_url || '#';
        title.className = 'mayhen_shop_board_suggest_title';
        title.textContent = p.name;

        const price = document.createElement('div');
        price.className = 'mayhen_shop_board_suggest_price';
        price.textContent = `${formatVnd(p.price_vnd)} · ${p.stage_label}`;

        const actions = document.createElement('div');
        actions.className = 'mayhen_shop_board_suggest_actions';

        const addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.className = 'mayhen_shop_card_qv_btn';
        addBtn.textContent = '+ Phối ngay';
        addBtn.addEventListener('click', () => {
            if (viewModeShared && Array.isArray(activeItemsOverride)) {
                viewModeShared = false;
                activeItemsOverride = null;
                const sharedBanner = document.getElementById('mayhenBoardSharedBanner');
                if (sharedBanner) sharedBanner.hidden = true;
            }
            addOrToggleItem(p, true);
        });

        const buyForm = createOutboundBuyForm(p, 'board_suggest', 'Mua ↗', 'mayhen_shop_buy_btn mayhen_shop_board_buy_xs');
        actions.append(addBtn, buyForm);

        body.append(title, price, actions);
        card.append(link, body);
        grid.appendChild(card);
    });
}

/* =========================================================================
 * XUẤT ẢNH BẢNG PHỐI ĐỒ CƯỚI (PNG) BẰNG HTML5 CANVAS 2D THUẦN (0 TẢI SERVER)
 * ========================================================================= */
function loadImageForCanvas(src) {
    return new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = src;
    });
}

function drawRoundedRectPath(ctx, x, y, w, h, r) {
    const rad = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + rad, y);
    ctx.arcTo(x + w, y, x + w, y + h, rad);
    ctx.arcTo(x + w, y + h, x, y + h, rad);
    ctx.arcTo(x, y + h, x, y, rad);
    ctx.arcTo(x, y, x + w, y, rad);
    ctx.closePath();
}

function drawCoverImage(ctx, img, x, y, w, h) {
    if (!img || !img.naturalWidth || !img.naturalHeight) return;
    const imgRatio = img.naturalWidth / img.naturalHeight;
    const boxRatio = w / h;
    let sx = 0;
    let sy = 0;
    let sw = img.naturalWidth;
    let sh = img.naturalHeight;

    if (imgRatio > boxRatio) {
        sw = img.naturalHeight * boxRatio;
        sx = (img.naturalWidth - sw) / 2;
    } else {
        sh = img.naturalWidth / boxRatio;
        sy = (img.naturalHeight - sh) / 2;
    }
    ctx.drawImage(img, sx, sy, sw, sh, x, y, w, h);
}

function truncateText(ctx, text, maxWidth) {
    if (ctx.measureText(text).width <= maxWidth) return text;
    let cut = text;
    while (cut.length > 3 && ctx.measureText(cut + '…').width > maxWidth) {
        cut = cut.slice(0, -1);
    }
    return cut + '…';
}

async function exportMoodboardPng() {
    const items = getWorkingItems();
    if (items.length === 0) {
        toastFn('Hãy thêm ít nhất 1 sản phẩm để xuất ảnh Bảng Phối.');
        return;
    }

    toastFn('Đang vẽ ảnh Bảng Phối Đồ Cưới chất lượng cao...');

    const theme = BG_PALETTES[getWorkingBg()] || BG_PALETTES.linen;
    const stats = computeStats(items);
    const title = getWorkingTitle();
    const isCanvasLayout = getWorkingLayout() === 'canvas';
    const displayItems = isCanvasLayout
        ? [...items].slice(0, 16).sort((a, b) => (Number(a.z) || 0) - (Number(b.z) || 0))
        : items.slice(0, 12);

    const W = 1200;
    const padX = 56;
    const headerH = 148;
    const footerH = 112;
    const gap = 26;

    let stageH = 0;
    let cols = 3;
    let cardW = 320;
    let imgSize = 296;
    let cardH = 388;

    if (isCanvasLayout) {
        const rowsNeeded = Math.max(2, Math.ceil(displayItems.length / 3));
        stageH = Math.max(680, rowsNeeded * 320);
    } else {
        cols = displayItems.length <= 2 ? displayItems.length : (displayItems.length <= 4 ? 2 : 3);
        const rows = Math.ceil(displayItems.length / cols);
        cardW = Math.floor((W - padX * 2 - gap * (cols - 1)) / cols);
        imgSize = cardW - 24;
        cardH = imgSize + 92;
        stageH = rows * cardH + Math.max(0, rows - 1) * gap;
    }

    const H = headerH + stageH + footerH;

    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        toastFn('Trình duyệt không hỗ trợ xuất ảnh Canvas.');
        return;
    }

    // 1. Nền không gian cưới
    ctx.fillStyle = theme.canvasBg;
    ctx.fillRect(0, 0, W, H);

    // Viền khung tạp chí mảnh sang trọng
    ctx.strokeStyle = theme.border;
    ctx.lineWidth = 2;
    ctx.strokeRect(20, 20, W - 40, H - 40);

    // 2. Tiêu đề bảng phối
    ctx.fillStyle = theme.accent;
    ctx.font = '700 16px system-ui, -apple-system, sans-serif';
    ctx.fillText('MÂY HẸN · GÓC PHỐI & DỰ TRÙ ĐỒ CƯỚI', padX, 66);

    ctx.fillStyle = theme.ink;
    ctx.font = '600 34px "MayhenV3EditorialSerif", "Times New Roman", serif';
    ctx.fillText(truncateText(ctx, title, W - padX * 2), padX, 110);

    ctx.fillStyle = theme.muted;
    ctx.font = '500 18px system-ui, -apple-system, sans-serif';
    const subSummary = `${stats.itemCount} món decor & phụ kiện · Tổng dự trù: ${formatVnd(stats.totalVnd)}${stats.totalSavings > 0 ? ' (Tiết kiệm ' + formatVnd(stats.totalSavings) + ')' : ''}`;
    ctx.fillText(subSummary, padX, 138);

    // 3. Tải song song ảnh sản phẩm và vẽ từng ô Polaroid sắc nét (tôn trọng đúng vị trí Kéo Thả nếu đang ở chế độ Tự Do)
    const loadedImgs = await Promise.all(
        displayItems.map((it) => loadImageForCanvas(it.meta.cover || it.meta.thumb))
    );

    const innerW = W - padX * 2;
    displayItems.forEach((it, idx) => {
        let x;
        let y;
        let drawCardW = cardW;
        let drawImgSize = imgSize;
        let drawCardH = cardH;

        if (isCanvasLayout) {
            const tileScale = Math.max(0.75, Math.min(1.45, Number(it.scale) || 1));
            drawCardW = Math.round(256 * tileScale);
            drawImgSize = drawCardW - 20;
            drawCardH = drawImgSize + 78;
            x = Math.round(padX + ((Number(it.x) || 0) / 100) * innerW);
            y = Math.round(headerH + ((Number(it.y) || 0) / 100) * stageH);
            x = Math.max(padX, Math.min(W - padX - drawCardW, x));
            y = Math.max(headerH, Math.min(headerH + stageH - drawCardH, y));
        } else {
            const col = idx % cols;
            const row = Math.floor(idx / cols);
            x = padX + col * (cardW + gap);
            y = headerH + row * (cardH + gap);
        }

        // Bóng đổ nhẹ dưới thẻ trắng
        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.14)';
        ctx.shadowBlur = 18;
        ctx.shadowOffsetY = 6;
        ctx.fillStyle = theme.cardBg;
        drawRoundedRectPath(ctx, x, y, drawCardW, drawCardH, 14);
        ctx.fill();
        ctx.restore();

        // Ảnh sản phẩm bo góc
        const padCard = isCanvasLayout ? 10 : 12;
        const imgX = x + padCard;
        const imgY = y + padCard;
        ctx.save();
        drawRoundedRectPath(ctx, imgX, imgY, drawImgSize, drawImgSize, 10);
        ctx.clip();
        ctx.fillStyle = '#F5F2EC';
        ctx.fillRect(imgX, imgY, drawImgSize, drawImgSize);
        drawCoverImage(ctx, loadedImgs[idx], imgX, imgY, drawImgSize, drawImgSize);
        ctx.restore();

        // Tên + giá sản phẩm
        ctx.fillStyle = '#1C1917';
        ctx.font = isCanvasLayout ? '600 15px system-ui, -apple-system, sans-serif' : '600 17px system-ui, -apple-system, sans-serif';
        ctx.fillText(truncateText(ctx, it.meta.name, drawCardW - 24), x + 12, imgY + drawImgSize + (isCanvasLayout ? 26 : 32));

        ctx.fillStyle = '#8C6A3E';
        ctx.font = isCanvasLayout ? '700 16px system-ui, -apple-system, sans-serif' : '700 18px system-ui, -apple-system, sans-serif';
        const priceTxt = it.qty > 1 ? `${formatVnd(it.meta.price_vnd)} ×${it.qty}` : formatVnd(it.meta.price_vnd);
        ctx.fillText(priceTxt, x + 12, imgY + drawImgSize + (isCanvasLayout ? 50 : 60));

        if (!isCanvasLayout) {
            ctx.fillStyle = '#7D766D';
            ctx.font = '500 14px system-ui, -apple-system, sans-serif';
            const tagTxt = it.meta.stage_label || '';
            const tagW = ctx.measureText(tagTxt).width;
            ctx.fillText(tagTxt, x + drawCardW - 14 - Math.min(tagW, drawCardW * 0.55), imgY + drawImgSize + 60);
        }
    });

    // 4. Chân trang thương hiệu
    const footY = H - 48;
    ctx.fillStyle = theme.muted;
    ctx.font = '500 16px system-ui, -apple-system, sans-serif';
    const extraNote = items.length > 12 ? ` (+${items.length - 12} món khác trong danh sách)` : '';
    ctx.fillText(`Xem chi tiết & mua giá ưu đãi tại mayhen.vn/shop${extraNote}`, padX, footY);

    ctx.fillStyle = theme.accent;
    ctx.font = '700 17px "MayhenV3EditorialSerif", "Times New Roman", serif';
    const brandSign = 'MAYHEN.VN';
    ctx.fillText(brandSign, W - padX - ctx.measureText(brandSign).width, footY);

    try {
        const dataUrl = canvas.toDataURL('image/png');
        const link = document.createElement('a');
        link.href = dataUrl;
        link.download = 'goc-phoi-do-cuoi-mayhen.png';
        document.body.appendChild(link);
        link.click();
        link.remove();
        toastFn('✓ Đã tải ảnh Bảng Phối Đồ Cưới (PNG) — gửi Zalo ngay nhé!');
    } catch {
        toastFn('Không thể xuất ảnh do giới hạn bảo mật trình duyệt.', true);
    }
}

/* =========================================================================
 * KHỞI TẠO TOÀN BỘ SỰ KIỆN CHO GÓC PHỐI CƯỚI
 * ========================================================================= */
function refreshAllUI() {
    syncAllToggleButtons();
    renderFloatingDockAndDrawer();
    renderBoardFullPage();
}

export function initShopBoard(showToastCallback) {
    if (typeof showToastCallback === 'function') {
        toastFn = showToastCallback;
    }

    const pageEl = document.getElementById('mayhenShopBoardPage');
    const rootDock = document.getElementById('mayhenShopBoardRoot');
    const boardUrl = pageEl?.getAttribute('data-board-url') || rootDock?.getAttribute('data-board-url') || '/shop/goc-phoi-cuoi';
    const hydrateUrl = pageEl?.getAttribute('data-hydrate-url') || rootDock?.getAttribute('data-hydrate-url') || '';

    // 1. Nạp dữ liệu khởi tạo cho trang /shop/goc-phoi-cuoi
    if (pageEl) {
        try {
            const rawSug = JSON.parse(pageEl.getAttribute('data-initial-suggestions') || '[]');
            if (Array.isArray(rawSug)) {
                suggestionsPool = rawSug.map(normalizeMeta).filter(Boolean);
            }
        } catch {
            suggestionsPool = [];
        }

        if (pageEl.getAttribute('data-shared-mode') === '1') {
            viewModeShared = true;
            sharedBgOverride = pageEl.getAttribute('data-shared-bg') || 'linen';
            sharedTitleOverride = pageEl.getAttribute('data-shared-title') || DEFAULT_TITLE;
            sharedLayoutOverride = pageEl.getAttribute('data-shared-layout') === 'canvas' ? 'canvas' : 'grid';
            try {
                const rawShared = JSON.parse(pageEl.getAttribute('data-shared-items') || '[]');
                activeItemsOverride = (Array.isArray(rawShared) ? rawShared : []).map((it, idx) => {
                    const pos = defaultCanvasCoords(idx);
                    return {
                        code: String(it.code || ''),
                        qty: Math.max(1, parseInt(it.qty ?? 1, 10) || 1),
                        checked: false,
                        x: Number.isFinite(Number(it.x)) ? Number(it.x) : pos.x,
                        y: Number.isFinite(Number(it.y)) ? Number(it.y) : pos.y,
                        scale: Number.isFinite(Number(it.scale)) ? Math.max(0.75, Math.min(1.45, Number(it.scale))) : 1,
                        z: pos.z,
                        meta: normalizeMeta(it),
                    };
                }).filter((x) => x.code && x.meta);
            } catch {
                activeItemsOverride = [];
            }
        }

        // Gắn sự kiện tương tác trang /shop/goc-phoi-cuoi
        document.querySelectorAll('[data-board-view]').forEach((tab) => {
            tab.addEventListener('click', () => {
                boardState.view = tab.getAttribute('data-board-view') === 'checklist' ? 'checklist' : 'moodboard';
                saveLocalState();
                renderBoardFullPage();
            });
        });

        document.querySelectorAll('[data-board-bg]').forEach((swatch) => {
            swatch.addEventListener('click', () => {
                const nextBg = swatch.getAttribute('data-board-bg') || 'linen';
                if (!ALLOWED_BGS.includes(nextBg)) return;
                if (viewModeShared) {
                    sharedBgOverride = nextBg;
                } else {
                    boardState.bg = nextBg;
                    saveLocalState();
                }
                renderBoardFullPage();
            });
        });

        document.querySelectorAll('[data-board-layout]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextLayout = btn.getAttribute('data-board-layout') === 'canvas' ? 'canvas' : 'grid';
                if (viewModeShared) {
                    sharedLayoutOverride = nextLayout;
                } else {
                    boardState.layout = nextLayout;
                    saveLocalState();
                }
                renderBoardFullPage();
            });
        });

        document.getElementById('mayhenBoardResetCanvasBtn')?.addEventListener('click', () => {
            getWorkingItems().forEach((it, idx) => {
                const pos = defaultCanvasCoords(idx);
                it.x = pos.x;
                it.y = pos.y;
                it.scale = 1;
                it.z = pos.z;
            });
            if (!viewModeShared) saveLocalState();
            renderBoardFullPage();
            toastFn('Đã sắp gọn lại vị trí các ảnh trên khung phối!');
        });

        document.getElementById('mayhenBoardClearAllBtn')?.addEventListener('click', () => {
            if (!window.confirm('Xóa toàn bộ sản phẩm trong Góc Phối Cưới này?')) return;
            if (viewModeShared) {
                activeItemsOverride = [];
            } else {
                boardState.items = [];
                saveLocalState();
            }
            refreshAllUI();
            toastFn('Đã dọn sạch Góc Phối Cưới.');
        });

        document.getElementById('mayhenBoardShareBtn')?.addEventListener('click', () => shareCurrentBoard(boardUrl));
        document.getElementById('mayhenBoardExportPngBtn')?.addEventListener('click', exportMoodboardPng);

        // Nút Lưu bản chia sẻ về máy làm Góc Phối cá nhân (giữ nguyên toàn bộ bố cục & vị trí kéo thả)
        document.getElementById('mayhenBoardAdoptSharedBtn')?.addEventListener('click', () => {
            if (!Array.isArray(activeItemsOverride) || activeItemsOverride.length === 0) return;
            boardState.items = activeItemsOverride.map((it, idx) => {
                const def = defaultCanvasCoords(idx);
                return {
                    ...it,
                    x: Number.isFinite(Number(it.x)) ? Number(it.x) : def.x,
                    y: Number.isFinite(Number(it.y)) ? Number(it.y) : def.y,
                    scale: Number.isFinite(Number(it.scale)) ? Number(it.scale) : 1,
                    z: Number.isFinite(Number(it.z)) ? Number(it.z) : def.z,
                };
            });
            boardState.bg = sharedBgOverride;
            boardState.layout = sharedLayoutOverride;
            if (sharedTitleOverride && sharedTitleOverride !== DEFAULT_TITLE) {
                boardState.title = sharedTitleOverride;
            }
            saveLocalState();
            viewModeShared = false;
            activeItemsOverride = null;
            const sharedBanner = document.getElementById('mayhenBoardSharedBanner');
            if (sharedBanner) sharedBanner.hidden = true;
            window.history.replaceState({}, '', boardUrl);
            refreshAllUI();
            toastFn('✓ Đã lưu nguyên bố cục thành Góc Phối Cưới của bạn!');
        });

        // Đổi tên Góc Phối trực tiếp
        const editBtn = document.getElementById('mayhenBoardEditTitleBtn');
        const headingEl = document.getElementById('mayhenBoardHeadingDisplay');
        const titleInput = document.getElementById('mayhenBoardTitleInput');
        if (editBtn && headingEl && titleInput) {
            const commitTitle = () => {
                const nextTitle = titleInput.value.trim().slice(0, 80) || DEFAULT_TITLE;
                if (viewModeShared) {
                    sharedTitleOverride = nextTitle;
                } else {
                    boardState.title = nextTitle;
                    saveLocalState();
                }
                headingEl.textContent = nextTitle;
                titleInput.hidden = true;
                headingEl.hidden = false;
                editBtn.textContent = 'Đổi tên';
            };
            editBtn.addEventListener('click', () => {
                if (titleInput.hidden) {
                    titleInput.value = getWorkingTitle();
                    headingEl.hidden = true;
                    titleInput.hidden = false;
                    titleInput.focus();
                    titleInput.select();
                    editBtn.textContent = 'Lưu tên';
                } else {
                    commitTitle();
                }
            });
            titleInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    commitTitle();
                } else if (e.key === 'Escape') {
                    titleInput.hidden = true;
                    headingEl.hidden = false;
                    editBtn.textContent = 'Đổi tên';
                }
            });
        }

        // Luôn đồng bộ giá/ảnh mới nhất + gợi ý thông minh khi mở trang /shop/goc-phoi-cuoi
        if (!viewModeShared) {
            hydrateFromServer(hydrateUrl);
        }
    }

    // 2. Sự kiện toàn cục cho mọi nút [data-mayhen-board-toggle] (Thẻ SP, Trang chi tiết, Xem nhanh, Lightbox, Mua kèm)
    document.addEventListener('click', (e) => {
        const toggleBtn = e.target instanceof Element ? e.target.closest('[data-mayhen-board-toggle]') : null;
        if (toggleBtn) {
            e.preventDefault();
            e.stopPropagation();
            const rawPayload = toggleBtn.getAttribute('data-board-payload') || '';
            try {
                const parsed = JSON.parse(rawPayload);
                addOrToggleItem(parsed, false);
            } catch {
                // Bỏ qua nếu payload chưa nạp
            }
            return;
        }

        const shareTrigger = e.target instanceof Element ? e.target.closest('[data-mayhen-board-share]') : null;
        if (shareTrigger) {
            e.preventDefault();
            shareCurrentBoard(boardUrl);
        }
    });

    // 3. Sự kiện mở / đóng Ngăn Kéo Nhanh trên thanh Khay Nổi
    const dock = document.getElementById('mayhenShopBoardDock');
    const drawer = document.getElementById('mayhenShopBoardDrawer');
    if (dock && drawer) {
        const closeDrawer = () => {
            drawer.hidden = true;
            document.body.style.overflow = '';
        };
        dock.addEventListener('click', () => {
            drawer.hidden = false;
            document.body.style.overflow = 'hidden';
            if (!hasHydratedOnce && boardState.items.length > 0) {
                hydrateFromServer(hydrateUrl);
            }
        });
        drawer.addEventListener('click', (e) => {
            if (e.target === drawer || (e.target instanceof Element && e.target.closest('[data-mayhen-board-drawer-close]'))) {
                closeDrawer();
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !drawer.hidden) {
                closeDrawer();
            }
        });
    }

    // 4. Đồng bộ tức thì nếu người dùng mở nhiều tab /shop song song & flush an toàn trước khi rời trang
    window.addEventListener('storage', (e) => {
        if (e.key === STORAGE_KEY) {
            boardState = loadLocalState();
            refreshAllUI();
        }
    });

    window.addEventListener('pagehide', () => {
        if (!viewModeShared) {
            saveLocalState(false);
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden' && !viewModeShared) {
            saveLocalState(false);
        }
    });

    refreshAllUI();
}

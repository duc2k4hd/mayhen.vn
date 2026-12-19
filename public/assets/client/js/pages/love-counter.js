/* ==========================================================================
   ĐẾM NGÀY YÊU ONLINE — MÂY HẸN (/dem-ngay-yeu)
   Pure Vanilla JavaScript ES Module — Không thư viện ngoài
   ========================================================================== */

const DEMO_STORAGE_KEY = 'mayhen_love_counter_demo_v1';

const VIEW_TITLES_MOBILE = {
    home: 'Đếm Ngày Yêu',
    memories: 'Nhật ký',
    milestones: 'Cột mốc',
    wishes: 'Sổ ước nguyện',
    stats: 'Thống kê',
    settings: 'Cài đặt',
};

const SVG_ICONS = {
    heart: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/></svg>',
    heartFilled: '<svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/></svg>',
    comment: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/></svg>',
    check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    camera: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2Z"/><circle cx="12" cy="13" r="4"/></svg>',
    trash: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>',
    chevron: '<svg class="mayhen_love_chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>',
    calendar: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="3"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
    plane: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2 11 13"/><path d="M22 2 15 22 11 13 2 9 22 2Z"/></svg>',
    image: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>',
};

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function getInitialLetter(name, fallback = 'Y') {
    const words = String(name || '').trim().split(/\s+/).filter(Boolean);
    const target = words.length ? words[words.length - 1] : fallback;
    return target.charAt(0).toUpperCase();
}

function buildAvatarInnerHtml(url, name, toneClass = 'is-p1') {
    if (url) {
        return `<img src="${escapeHtml(url)}" alt="${escapeHtml(name || 'Ảnh đại diện')}" loading="lazy">`;
    }
    return `<span class="mayhen_love_avatar_monogram ${toneClass}" aria-hidden="true">${escapeHtml(getInitialLetter(name))}</span>`;
}

function setFormPreviewImage(imgId, emptyId, url) {
    const img = document.getElementById(imgId);
    const empty = document.getElementById(emptyId);
    if (!img || !empty) return;
    if (url) {
        img.src = url;
        img.hidden = false;
        empty.hidden = true;
    } else {
        img.removeAttribute('src');
        img.hidden = true;
        empty.hidden = false;
    }
}

function formatViNumber(num) {
    return new Intl.NumberFormat('vi-VN').format(Number(num) || 0);
}

function formatDayComma(num) {
    return new Intl.NumberFormat('en-US').format(Number(num) || 0);
}

function parseIsoDate(iso) {
    if (!iso || typeof iso !== 'string') return new Date();
    const parts = iso.split('-').map((n) => parseInt(n, 10));
    if (parts.length !== 3 || parts.some(Number.isNaN)) return new Date();
    return new Date(parts[0], parts[1] - 1, parts[2]);
}

function formatDateDots(iso) {
    const d = parseIsoDate(iso);
    const dd = String(d.getDate()).padStart(2, '0');
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    return `${dd}.${mm}.${d.getFullYear()}`;
}

function formatDateShort(iso) {
    const d = parseIsoDate(iso);
    const dd = String(d.getDate()).padStart(2, '0');
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    return `${dd}/${mm}`;
}

function computeDateBreakdown(startIso, nowDate = new Date()) {
    const start = parseIsoDate(startIso);
    const today = new Date(nowDate.getFullYear(), nowDate.getMonth(), nowDate.getDate());
    const diffMs = Math.max(0, today.getTime() - start.getTime());
    const daysTogether = Math.floor(diffMs / 86400000);

    let years = today.getFullYear() - start.getFullYear();
    let months = today.getMonth() - start.getMonth();
    let days = today.getDate() - start.getDate();

    if (days < 0) {
        const prevMonthDays = new Date(today.getFullYear(), today.getMonth(), 0).getDate();
        days += prevMonthDays;
        months -= 1;
    }
    if (months < 0) {
        months += 12;
        years -= 1;
    }
    if (years < 0) {
        years = 0;
        months = 0;
        days = 0;
    }

    return { daysTogether, years, months, days };
}

function recomputeDemoDerived(state) {
    const couple = state.couple;
    const calc = computeDateBreakdown(couple.start_date);
    couple.days_together = calc.daysTogether;
    couple.start_date_display = formatDateDots(couple.start_date);
    couple.breakdown = { years: calc.years, months: calc.months, days: calc.days };

    const tripMemories = state.memories.filter((m) => m.category === 'trip').length;
    const dateMemories = state.memories.filter((m) => m.category === 'date').length;
    const photoCount = state.memories.filter((m) => m.photo_url).length + state.wishes.filter((w) => w.photo_url).length;
    state.stats = {
        days_together: calc.daysTogether,
        trips_count: (Number(couple.base_trips_count) || 0) + tripMemories,
        photos_count: (Number(couple.base_photos_count) || 0) + photoCount,
        dates_count: (Number(couple.base_dates_count) || 0) + dateMemories,
    };

    const start = parseIsoDate(couple.start_date);
    const today = new Date();
    const todayMid = new Date(today.getFullYear(), today.getMonth(), today.getDate());

    state.events = state.events.map((ev) => {
        const d = parseIsoDate(ev.event_date);
        let target = new Date(d.getFullYear(), d.getMonth(), d.getDate());
        if (ev.is_recurring && target < todayMid) {
            target = new Date(todayMid.getFullYear(), d.getMonth(), d.getDate());
            if (target < todayMid) {
                target = new Date(todayMid.getFullYear() + 1, d.getMonth(), d.getDate());
            }
        }
        const daysLeft = Math.max(0, Math.round((target.getTime() - todayMid.getTime()) / 86400000));
        const progress = daysLeft <= 0 ? 100 : Math.min(96, Math.max(12, Math.round((1 - Math.min(daysLeft, 180) / 180) * 100)));
        return {
            ...ev,
            event_date_display: formatDateDots(`${target.getFullYear()}-${String(target.getMonth() + 1).padStart(2, '0')}-${String(target.getDate()).padStart(2, '0')}`),
            days_left: daysLeft,
            days_left_label: daysLeft <= 0 ? 'Hôm nay' : `Còn ${daysLeft} ngày`,
            progress_percent: progress,
        };
    }).sort((a, b) => a.days_left - b.days_left);

    const milestonesMap = {};
    (state.milestones?.past || []).forEach((m) => { milestonesMap[m.key] = m.photo_url; });
    (state.milestones?.upcoming_list || []).forEach((m) => { milestonesMap[m.key] = m.photo_url; });

    const presets = [
        { key: '1', days: 1, title: 'Ngày đầu bên nhau', note: 'Chương đầu tiên trong cuốn nhật ký yêu thương của hai bạn.', fallback: '/assets/client/images/love-counter/memory-cafe.webp' },
        { key: '100', days: 100, title: 'Kỷ niệm 100 ngày', note: 'Trăm ngày đầu tiên ngọt ngào và bẽn lẽn.', fallback: '/assets/client/images/love-counter/memory-cafe.webp' },
        { key: '200', days: 200, title: 'Kỷ niệm 200 ngày', note: 'Hai trăm ngày quen dần nhịp sống có nhau.', fallback: '/assets/client/images/love-counter/couple-icecream.webp' },
        { key: '365', days: 365, title: 'Kỷ niệm 1 năm', note: 'Trọn bốn mùa xuân hạ thu đông tay trong tay.', fallback: '/assets/client/images/love-counter/couple-flowers.webp' },
        { key: '500', days: 500, title: 'Kỷ niệm 500 ngày', note: 'Một buổi tối ấm áp đáng nhớ bên ánh nến.', fallback: '/assets/client/images/love-counter/memory-dinner.webp' },
        { key: '730', days: 730, title: 'Kỷ niệm 2 năm', note: 'Thêm thấu hiểu, thêm bình yên mỗi ngày.', fallback: '/assets/client/images/love-counter/memory-phuquoc.webp' },
        { key: '1000', days: 1000, title: 'Kỷ niệm 1.000 ngày', note: 'Cột mốc nghìn ngày đáng tự hào của hai đứa.', fallback: '/assets/client/images/love-counter/memory-dalat.webp' },
        { key: '1095', days: 1095, title: 'Kỷ niệm 3 năm', note: 'Ba năm đồng hành qua những chuyến đi thật đẹp.', fallback: '/assets/client/images/love-counter/couple-hero.webp' },
        { key: '1300', days: 1300, title: 'Kỷ niệm 1.300 ngày', note: 'Cột mốc tròn đầy sắp gõ cửa yêu thương.', fallback: '/assets/client/images/love-counter/couple-flowers.webp' },
        { key: '1461', days: 1461, title: 'Kỷ niệm 4 năm', note: 'Bốn năm bên nhau bền bỉ và dịu dàng.', fallback: '/assets/client/images/love-counter/couple-hero.webp' },
        { key: '1500', days: 1500, title: 'Kỷ niệm 1.500 ngày', note: 'Hành trình một nghìn rưỡi ngày yêu thương.', fallback: '/assets/client/images/love-counter/memory-dalat.webp' },
        { key: '2000', days: 2000, title: 'Kỷ niệm 2.000 ngày', note: 'Hai nghìn ngày viết tiếp câu chuyện trọn đời.', fallback: '/assets/client/images/love-counter/memory-phuquoc.webp' },
    ];

    const past = [];
    const upcoming = [];
    presets.forEach((p) => {
        const dt = new Date(start.getTime() + p.days * 86400000);
        const iso = `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
        const entry = {
            key: p.key,
            days: p.days,
            title: p.title,
            note: p.note,
            date_iso: iso,
            date_display: formatDateDots(iso),
            date_short: formatDateShort(iso),
            photo_url: milestonesMap[p.key] || p.fallback,
        };
        if (calc.daysTogether >= p.days) {
            past.push(entry);
        } else {
            entry.days_left = Math.max(1, p.days - calc.daysTogether);
            entry.progress_percent = Math.min(99, Math.max(6, Math.round((calc.daysTogether / Math.max(p.days, 100)) * 100)));
            upcoming.push(entry);
        }
    });

    const next = upcoming[0] || {
        key: '2500',
        days: 2500,
        title: 'Kỷ niệm 2.500 ngày',
        note: 'Cột mốc kế tiếp.',
        date_short: formatDateShort(couple.start_date),
        days_left: 30,
        progress_percent: 88,
    };
    const scaleTarget = next.days <= 500 ? 500 : (next.days <= 1000 ? 1000 : (next.days <= 1500 ? 1500 : Math.ceil(next.days / 500) * 500));
    next.scale_end_label = `${formatViNumber(scaleTarget)} ngày`;
    next.progress_percent = Math.min(98, Math.max(8, Math.round((calc.daysTogether / Math.max(1, scaleTarget)) * 100)));

    state.milestones = {
        next,
        past: past.reverse(),
        upcoming_list: upcoming.slice(0, 4),
    };
}

function buildSmoothPath(points) {
    if (!points.length) return '';
    if (points.length === 1) return `M ${points[0].x} ${points[0].y}`;
    let d = `M ${points[0].x.toFixed(2)} ${points[0].y.toFixed(2)}`;
    for (let i = 0; i < points.length - 1; i += 1) {
        const p0 = points[i === 0 ? i : i - 1];
        const p1 = points[i];
        const p2 = points[i + 1];
        const p3 = points[i + 2 < points.length ? i + 2 : i + 1];
        const cp1x = p1.x + (p2.x - p0.x) / 6;
        const cp1y = p1.y + (p2.y - p0.y) / 6;
        const cp2x = p2.x - (p3.x - p1.x) / 6;
        const cp2y = p2.y - (p3.y - p1.y) / 6;
        d += ` C ${cp1x.toFixed(2)} ${cp1y.toFixed(2)}, ${cp2x.toFixed(2)} ${cp2y.toFixed(2)}, ${p2.x.toFixed(2)} ${p2.y.toFixed(2)}`;
    }
    return d;
}

class LoveCounterApp {
    constructor(root, bootstrap) {
        this.root = root;
        this.endpoints = bootstrap.endpoints || {};
        this.defaultDemoSnapshot = structuredClone(bootstrap.state);
        this.state = bootstrap.state;
        this.csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (this.state.is_demo) {
            this.loadDemoFromStorage();
        }

        this.currentView = 'home';
        this.memoryCategory = 'all';
        this.memoryQuery = '';
        this.memoryTag = '';
        this.mobileSingleCol = false;
        this.liveCounterMode = false;
        this.liveTimerId = null;
        this.activeUploadTarget = null;
        this.activeLightboxReplace = null;
        this.selectedMoodScore = 5;
        this.selectedMoodLabel = 'Rất hạnh phúc';

        this.bindGlobalEvents();
        this.renderAll();

        if (bootstrap.flashNotice) {
            this.toast(bootstrap.flashNotice, false, true);
        }
        if (bootstrap.flashError) {
            this.toast(bootstrap.flashError, true);
        }
    }

    loadDemoFromStorage() {
        try {
            const raw = window.localStorage.getItem(DEMO_STORAGE_KEY);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (parsed && parsed.couple && Array.isArray(parsed.memories)) {
                this.state = {
                    ...this.state,
                    ...parsed,
                    is_authenticated: false,
                    is_demo: true,
                };
                recomputeDemoDerived(this.state);
            }
        } catch {
            // Bỏ qua nếu localStorage bị chặn
        }
    }

    saveDemoToStorage() {
        if (!this.state.is_demo) return;
        try {
            recomputeDemoDerived(this.state);
            window.localStorage.setItem(DEMO_STORAGE_KEY, JSON.stringify({
                couple: this.state.couple,
                memories: this.state.memories,
                events: this.state.events,
                wishes: this.state.wishes,
                moods: this.state.moods,
                notifications: this.state.notifications,
                unread_notifications_count: this.state.unread_notifications_count,
                milestones: this.state.milestones,
            }));
        } catch {
            // Bỏ qua nếu hết dung lượng bộ nhớ cục bộ
        }
    }

    resolveBusyMessage(url, method, payload) {
        const cleanUrl = String(url || '');
        const upper = String(method || 'POST').toUpperCase();

        if (cleanUrl.includes('/tai-anh')) return 'Đang tải ảnh lên...';
        if (cleanUrl.includes('/khoi-tao')) return 'Đang khởi tạo không gian của hai bạn...';
        if (cleanUrl.includes('/ky-niem')) {
            if (upper === 'DELETE') return 'Đang xóa kỷ niệm...';
            if (cleanUrl.includes('/binh-luan')) return 'Đang gửi bình luận...';
            return 'Đang lưu kỷ niệm...';
        }
        if (cleanUrl.includes('/su-kien')) {
            return upper === 'DELETE' ? 'Đang xóa sự kiện...' : 'Đang lưu sự kiện...';
        }
        if (cleanUrl.includes('/uoc-nguyen')) {
            return upper === 'DELETE' ? 'Đang xóa ước nguyện...' : 'Đang cập nhật sổ ước nguyện...';
        }
        if (cleanUrl.includes('/tam-trang')) return 'Đang lưu cảm xúc hôm nay...';
        if (cleanUrl.includes('/loi-nhan')) return 'Đang gửi lời yêu thương...';
        if (cleanUrl.includes('/trang-thai')) return 'Đang cập nhật trạng thái...';
        if (cleanUrl.includes('/moi-nguoi-yeu')) return 'Đang gửi lời mời kết nối...';
        if (cleanUrl.includes('/chap-nhan-loi-moi')) return 'Đang kết nối hai tài khoản...';
        if (cleanUrl.includes('/huy-loi-moi') || cleanUrl.includes('/huy-ghep-doi')) return 'Đang xử lý yêu cầu...';
        if (cleanUrl.includes('/cai-dat')) {
            if (payload && typeof payload === 'object' && !(payload instanceof FormData)) {
                if ('accent_theme' in payload) return 'Đang đổi bộ màu giao diện...';
                if ('milestone_photo_url' in payload) return 'Đang lưu ảnh cột mốc...';
            }
            return 'Đang lưu thông tin của hai bạn...';
        }
        return 'Đang lưu thay đổi...';
    }

    isSilentRequest(url, method, payload) {
        const cleanUrl = String(url || '');
        if (String(method || 'POST').toUpperCase() === 'GET') return true;
        if (cleanUrl.includes('/thong-bao/da-doc')) return true;
        if (cleanUrl.includes('/thich')) return true;
        if (cleanUrl.includes('/cai-dat') && payload && typeof payload === 'object' && !(payload instanceof FormData)) {
            if (Object.keys(payload).length === 1 && 'onboarding_dismissed' in payload) return true;
        }
        return false;
    }

    beginBusy(message) {
        this._busyCount = (this._busyCount || 0) + 1;
        const overlay = document.getElementById('mayhenLoveBusyOverlay');
        const titleEl = document.getElementById('mayhenLoveBusyTitle');
        if (titleEl && message) titleEl.textContent = message;
        if (overlay) overlay.hidden = false;
    }

    endBusy() {
        this._busyCount = Math.max(0, (this._busyCount || 0) - 1);
        if (this._busyCount === 0) {
            const overlay = document.getElementById('mayhenLoveBusyOverlay');
            if (overlay) overlay.hidden = true;
        }
    }

    async apiRequest(url, method = 'POST', payload = null, config = {}) {
        const silent = config.silent === true || this.isSilentRequest(url, method, payload);
        const busyMessage = config.busyMessage || this.resolveBusyMessage(url, method, payload);

        if (!silent) {
            this.beginBusy(busyMessage);
        }

        try {
            const headers = {
                Accept: 'application/json',
                'X-CSRF-TOKEN': this.csrfToken,
            };
            const options = { method, headers, credentials: 'same-origin' };

            if (payload instanceof FormData) {
                options.body = payload;
            } else if (payload !== null && method !== 'GET') {
                headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(payload);
            }

            const res = await fetch(url, options);
            const json = await res.json().catch(() => ({}));

            if (!res.ok) {
                const errMsg = json.message
                    || (json.errors ? Object.values(json.errors).flat()[0] : null)
                    || 'Đã có lỗi xảy ra. Vui lòng thử lại.';
                throw new Error(errMsg);
            }

            if (json.state) {
                this.state = json.state;
            }
            return json;
        } finally {
            if (!silent) {
                this.endBusy();
            }
        }
    }

    async uploadImageFile(file) {
        if (!file) return null;
        if (!/^image\/(jpeg|png|webp)$/i.test(file.type)) {
            this.toast('Chỉ hỗ trợ ảnh định dạng JPG, PNG hoặc WebP.', true);
            return null;
        }
        if (file.size > 5 * 1024 * 1024) {
            this.toast('Dung lượng ảnh tối đa là 5MB.', true);
            return null;
        }

        if (this.state.is_authenticated) {
            const fd = new FormData();
            fd.append('photo', file);
            const data = await this.apiRequest(this.endpoints.upload, 'POST', fd);
            return data.url;
        }

        // Chế độ xem thử: nén gọn nhẹ trên client để xem trước và lưu tạm mượt mà
        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.onload = () => {
                const img = new Image();
                img.onload = () => {
                    const maxSide = 680;
                    let { width, height } = img;
                    if (width > maxSide || height > maxSide) {
                        const scale = maxSide / Math.max(width, height);
                        width = Math.round(width * scale);
                        height = Math.round(height * scale);
                    }
                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);
                    resolve(canvas.toDataURL('image/jpeg', 0.8));
                };
                img.onerror = () => resolve(null);
                img.src = reader.result;
            };
            reader.onerror = () => resolve(null);
            reader.readAsDataURL(file);
        });
    }

    /* ----------------------------------------------------------------------
       BIND EVENTS
    ---------------------------------------------------------------------- */
    bindGlobalEvents() {
        // Nút mở nhanh khu vực kết nối email từ Hero SEO
        document.querySelectorAll('[data-hero-open-pairing="true"]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.switchView('settings');
                document.getElementById('mayhenLovePairingSection')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });

        // Điều hướng View
        this.root.addEventListener('click', (ev) => {
            const navTrigger = ev.target.closest('[data-nav-view]');
            if (navTrigger) {
                const target = navTrigger.getAttribute('data-nav-view');
                this.switchView(target);
                return;
            }

            const pairTrigger = ev.target.closest('[data-open-pairing="true"]');
            if (pairTrigger) {
                this.switchView('settings');
                document.getElementById('mayhenLovePairingSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }

            const modalTrigger = ev.target.closest('[data-open-modal]');
            if (modalTrigger) {
                const modalName = modalTrigger.getAttribute('data-open-modal');
                this.openModal(modalName);
                return;
            }

            if (ev.target.closest('[data-close-modal="true"]') || ev.target.id === 'mayhenLoveModalBackdrop') {
                this.closeAllModals();
                return;
            }

            if (ev.target.closest('[data-close-sheet="true"]') || ev.target.id === 'mayhenLoveSheetBackdrop') {
                this.closeAllSheets();
                return;
            }

            const notifBtn = ev.target.closest('[data-open-notifications="true"]');
            if (notifBtn) {
                this.toggleNotificationsDropdown();
                return;
            }

            const uploadTrigger = ev.target.closest('[data-quick-upload]');
            if (uploadTrigger) {
                const field = uploadTrigger.getAttribute('data-quick-upload');
                this.triggerHiddenUpload({ type: 'couple_field', field });
                return;
            }

            const polaroidTrigger = ev.target.closest('[data-polaroid-slot]');
            if (polaroidTrigger) {
                if (!this.state.couple) return;
                const slot = polaroidTrigger.getAttribute('data-polaroid-slot');
                const imgUrl = this.state.couple[slot];
                if (imgUrl) {
                    this.openLightbox(imgUrl, 'Khoảnh khắc đáng nhớ trên Trang chủ', { type: 'couple_field', field: slot });
                } else {
                    this.triggerHiddenUpload({ type: 'couple_field', field: slot });
                }
                return;
            }

            if (ev.target.closest('[data-open-lightbox-today="true"]')) {
                if (!this.state.couple) return;
                if (this.state.couple.today_moment_photo_url) {
                    this.openLightbox(
                        this.state.couple.today_moment_photo_url,
                        this.state.couple.today_moment_caption,
                        { type: 'open_today_modal' }
                    );
                } else {
                    this.openModal('today-moment');
                }
                return;
            }

            const journeyTab = ev.target.closest('[data-journey-tab]');
            if (journeyTab) {
                const tab = journeyTab.getAttribute('data-journey-tab');
                document.querySelectorAll('[data-journey-tab]').forEach((b) => b.classList.toggle('is-active', b === journeyTab));
                if (tab === 'stats' && window.innerWidth <= 1080) {
                    this.switchView('stats');
                }
                return;
            }

            const themeBtn = ev.target.closest('[data-select-theme]');
            if (themeBtn) {
                this.handleThemeChange(themeBtn.getAttribute('data-select-theme'));
                return;
            }
        });

        // Keyboard ESC đóng modal/sheet/lightbox
        document.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape') {
                this.closeAllModals();
                this.closeAllSheets();
                this.closeLightbox();
                this.closePopoverAndDropdown();
            }
        });

        // Tablet sidebar drawer (chỉ kích hoạt ở <= 1080px khi sidebar chuyển sang dạng ngăn kéo)
        const closeTabletDrawer = () => {
            document.getElementById('mayhenLoveSidebar')?.classList.remove('is-open');
            const bd = document.getElementById('mayhenLoveDrawerBackdrop');
            if (bd) bd.hidden = true;
        };

        document.getElementById('mayhenLoveSidebarToggle')?.addEventListener('click', () => {
            if (!window.matchMedia('(max-width: 1080px)').matches) {
                closeTabletDrawer();
                return;
            }
            const sb = document.getElementById('mayhenLoveSidebar');
            const bd = document.getElementById('mayhenLoveDrawerBackdrop');
            if (!sb || !bd) return;
            const open = !sb.classList.contains('is-open');
            sb.classList.toggle('is-open', open);
            bd.hidden = !open;
        });

        document.getElementById('mayhenLoveDrawerBackdrop')?.addEventListener('click', closeTabletDrawer);

        window.matchMedia('(max-width: 1080px)').addEventListener('change', (ev) => {
            if (!ev.matches) closeTabletDrawer();
        });

        // Desktop sidebar collapse (thu gọn giữ icon + tooltip tức thì khi hover)
        const collapseBtn = document.getElementById('mayhenLoveSidebarCollapseBtn');
        const applySidebarCollapsed = (collapsed) => {
            this.root.classList.toggle('is-sidebar-collapsed', collapsed);
            if (collapseBtn) {
                collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                collapseBtn.setAttribute('data-tooltip', collapsed ? 'Mở rộng menu' : 'Thu gọn menu');
            }
        };
        try {
            if (window.localStorage.getItem('mayhen_love_sidebar_collapsed') === '1') {
                applySidebarCollapsed(true);
            }
        } catch {}
        collapseBtn?.addEventListener('click', () => {
            const next = !this.root.classList.contains('is-sidebar-collapsed');
            applySidebarCollapsed(next);
            try {
                window.localStorage.setItem('mayhen_love_sidebar_collapsed', next ? '1' : '0');
            } catch {}
        });

        // Bell dropdown
        document.getElementById('mayhenLoveBellBtn')?.addEventListener('click', (ev) => {
            ev.stopPropagation();
            this.toggleNotificationsDropdown();
        });

        document.getElementById('mayhenLoveMarkReadBtn')?.addEventListener('click', () => {
            this.handleMarkNotificationsRead();
        });

        // Đếm ngày yêu -> chuyển đổi sang live timer
        document.getElementById('mayhenLoveCounterToggleBtn')?.addEventListener('click', () => {
            this.toggleLiveCounter();
        });

        // Trạng thái cảm xúc popover
        const statusTrigger = document.getElementById('mayhenLoveStatusTrigger');
        const statusPopover = document.getElementById('mayhenLoveStatusPopover');
        statusTrigger?.addEventListener('click', (ev) => {
            ev.stopPropagation();
            const willOpen = statusPopover.hidden;
            statusPopover.hidden = !willOpen;
            statusTrigger.setAttribute('aria-expanded', String(willOpen));
            if (willOpen) {
                const input = document.getElementById('mayhenLoveStatusInput');
                if (input) {
                    input.value = this.getActiveStatusText();
                    input.focus();
                }
            }
        });

        statusPopover?.addEventListener('click', (ev) => {
            ev.stopPropagation();
            const presetBtn = ev.target.closest('[data-status-preset]');
            if (presetBtn) {
                this.handleUpdateStatus(presetBtn.getAttribute('data-status-preset'));
                statusPopover.hidden = true;
            }
        });

        document.getElementById('mayhenLoveStatusForm')?.addEventListener('submit', (ev) => {
            ev.preventDefault();
            const val = document.getElementById('mayhenLoveStatusInput')?.value.trim();
            if (val) {
                this.handleUpdateStatus(val);
                statusPopover.hidden = true;
            }
        });

        document.addEventListener('click', (ev) => {
            if (!ev.target.closest('.mayhen_love_status_wrap') && statusPopover && !statusPopover.hidden) {
                statusPopover.hidden = true;
            }
            if (!ev.target.closest('.mayhen_love_notif_wrap')) {
                const dd = document.getElementById('mayhenLoveNotifDropdown');
                if (dd && !dd.hidden) dd.hidden = true;
            }
        });

        // Mobile Bottom Sheets
        document.getElementById('mayhenLoveOpenMilestoneSheetBtn')?.addEventListener('click', () => {
            this.openSheet('milestones');
        });
        document.getElementById('mayhenLoveOpenWidgetSheetBtn')?.addEventListener('click', () => {
            this.openSheet('widgets');
        });

        // Mobile search toggle
        document.getElementById('mayhenLoveMobileSearchToggle')?.addEventListener('click', () => {
            if (this.currentView !== 'memories') {
                this.switchView('memories');
            }
            const wrap = document.getElementById('mayhenLoveMemorySearchWrap');
            wrap?.classList.toggle('is-mobile-open');
            if (wrap?.classList.contains('is-mobile-open')) {
                document.getElementById('mayhenLoveMemorySearch')?.focus();
            }
        });

        // Lọc & tìm kiếm Kỷ niệm
        document.getElementById('mayhenLoveMemorySearch')?.addEventListener('input', (ev) => {
            this.memoryQuery = ev.target.value.trim().toLowerCase();
            this.renderMemories();
        });

        document.getElementById('mayhenLoveMemoryFilters')?.addEventListener('click', (ev) => {
            const btn = ev.target.closest('[data-memory-cat]');
            if (!btn) return;
            this.memoryCategory = btn.getAttribute('data-memory-cat');
            document.querySelectorAll('#mayhenLoveMemoryFilters .mayhen_love_pill').forEach((p) => p.classList.toggle('is-active', p === btn));
            this.renderMemories();
        });

        document.getElementById('mayhenLoveClearTagBtn')?.addEventListener('click', () => {
            this.memoryTag = '';
            this.renderMemories();
        });

        document.getElementById('mayhenLoveToggleMemColsBtn')?.addEventListener('click', (ev) => {
            this.mobileSingleCol = !this.mobileSingleCol;
            const grid = document.getElementById('mayhenLoveMemoriesGrid');
            grid?.classList.toggle('is-single-col', this.mobileSingleCol);
            const span = ev.currentTarget.querySelector('span');
            if (span) span.textContent = this.mobileSingleCol ? '1 cột' : '2 cột';
        });

        // Khởi tạo cặp đôi mới (màn hình Onboarding kiểu App xem trước trực tiếp)
        const setupDateInput = document.getElementById('mayhenLoveSetupDate');
        setupDateInput?.addEventListener('input', () => this.updateSetupDatePreview());
        setupDateInput?.addEventListener('change', () => this.updateSetupDatePreview());
        document.getElementById('mayhenLoveSetupP1')?.addEventListener('input', () => this.updateSetupNamePreview());
        document.getElementById('mayhenLoveSetupP2')?.addEventListener('input', () => this.updateSetupNamePreview());
        document.getElementById('mayhenLoveSetupForm')?.addEventListener('submit', (ev) => this.handleSubmitSetup(ev));
        document.getElementById('mayhenLoveSetupAcceptBtn')?.addEventListener('click', () => this.handleAcceptIncomingInvite());
        document.getElementById('mayhenLoveDismissChecklistBtn')?.addEventListener('click', () => this.handleDismissChecklist());

        // Chấp nhận lời mời đến từ banner
        document.getElementById('mayhenLoveAcceptIncomingBtn')?.addEventListener('click', () => {
            this.handleAcceptIncomingInvite();
        });

        // Lightbox
        document.getElementById('mayhenLoveLightboxClose')?.addEventListener('click', () => this.closeLightbox());
        document.getElementById('mayhenLoveLightbox')?.addEventListener('click', (ev) => {
            if (ev.target.id === 'mayhenLoveLightbox') this.closeLightbox();
        });
        document.getElementById('mayhenLoveLightboxReplaceBtn')?.addEventListener('click', () => {
            const target = this.activeLightboxReplace;
            this.closeLightbox();
            if (!target) return;
            if (target.type === 'open_today_modal') {
                this.openModal('today-moment');
            } else {
                this.triggerHiddenUpload(target);
            }
        });

        // Hidden file input dùng chung
        document.getElementById('mayhenLoveHiddenFileInput')?.addEventListener('change', async (ev) => {
            const file = ev.target.files?.[0];
            ev.target.value = '';
            if (!file || !this.activeUploadTarget) return;
            const target = this.activeUploadTarget;
            this.activeUploadTarget = null;
            await this.handleQuickUploadCompleted(target, file);
        });

        // Form Kỷ niệm + xem trước Polaroid
        document.getElementById('mayhenLoveMemFileInput')?.addEventListener('change', async (ev) => {
            const file = ev.target.files?.[0];
            ev.target.value = '';
            if (!file) return;
            try {
                const url = await this.uploadImageFile(file);
                if (url) {
                    const form = document.getElementById('mayhenLoveMemoryForm');
                    form.elements.photo_url.value = url;
                    setFormPreviewImage('mayhenLoveMemPreviewImg', 'mayhenLoveMemPreviewEmpty', url);
                    this.toast('Đã tải ảnh xem trước Polaroid!');
                }
            } catch (err) {
                this.toast(err.message, true);
            }
        });

        document.getElementById('mayhenLoveMemoryForm')?.addEventListener('submit', (ev) => this.handleSubmitMemory(ev));

        // Form Sự kiện đếm ngược
        document.getElementById('mayhenLoveEventForm')?.addEventListener('submit', (ev) => this.handleSubmitEvent(ev));
        document.getElementById('mayhenLoveDeleteEventBtn')?.addEventListener('click', () => this.handleDeleteActiveEvent());

        // Form Điều ước
        document.getElementById('mayhenLoveWishForm')?.addEventListener('submit', (ev) => this.handleSubmitWish(ev));

        // Form Gửi yêu thương / Lời nhắn
        document.querySelectorAll('[data-note-preset]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const form = document.getElementById('mayhenLoveNoteForm');
                if (form) form.elements.message.value = btn.getAttribute('data-note-preset');
            });
        });
        document.getElementById('mayhenLoveNoteForm')?.addEventListener('submit', (ev) => this.handleSubmitLoveNote(ev));

        // Form Khoảnh khắc hôm nay
        document.getElementById('mayhenLoveTodayFileInput')?.addEventListener('change', async (ev) => {
            const file = ev.target.files?.[0];
            ev.target.value = '';
            if (!file) return;
            try {
                const url = await this.uploadImageFile(file);
                if (url) {
                    document.getElementById('mayhenLoveTodayForm').elements.today_moment_photo_url.value = url;
                    setFormPreviewImage('mayhenLoveTodayPreviewImg', 'mayhenLoveTodayPreviewEmpty', url);
                    this.toast('Đã tải ảnh Khoảnh khắc hôm nay!');
                }
            } catch (err) {
                this.toast(err.message, true);
            }
        });
        document.getElementById('mayhenLoveTodayForm')?.addEventListener('submit', (ev) => this.handleSubmitTodayMoment(ev));

        // Form Ghi tâm trạng
        document.getElementById('mayhenLoveMoodPicker')?.addEventListener('click', (ev) => {
            const btn = ev.target.closest('.mayhen_love_mood_choice');
            if (!btn) return;
            this.selectedMoodScore = parseInt(btn.getAttribute('data-score'), 10) || 4;
            this.selectedMoodLabel = btn.getAttribute('data-label') || 'Bình yên';
            document.querySelectorAll('#mayhenLoveMoodPicker .mayhen_love_mood_choice').forEach((c) => c.classList.toggle('is-selected', c === btn));
        });
        document.getElementById('mayhenLoveMoodForm')?.addEventListener('submit', (ev) => this.handleSubmitMood(ev));

        // Cài đặt hồ sơ, nội dung trang chủ, công tắc trái tim, khôi phục dữ liệu mẫu
        document.getElementById('mayhenLoveProfileForm')?.addEventListener('submit', (ev) => this.handleSaveProfileForm(ev));
        document.getElementById('mayhenLoveHomeContentForm')?.addEventListener('submit', (ev) => this.handleSaveHomeContentForm(ev));
        document.getElementById('mayhenLoveHeartsSwitch')?.addEventListener('change', (ev) => this.handleToggleFloatingHearts(ev.target.checked));
        document.querySelectorAll('[data-email-pref]').forEach((input) => {
            input.addEventListener('change', () => this.handleSaveEmailPrefs());
        });
        document.getElementById('mayhenLoveResetSampleBtn')?.addEventListener('click', () => this.handleResetSample());
    }

    /* ----------------------------------------------------------------------
       NAVIGATION & RENDERING
    ---------------------------------------------------------------------- */
    switchView(viewName) {
        if (!VIEW_TITLES_MOBILE[viewName]) return;
        this.currentView = viewName;
        this.root.setAttribute('data-view', viewName);

        document.querySelectorAll('[data-view-panel]').forEach((panel) => {
            const active = panel.getAttribute('data-view-panel') === viewName;
            panel.hidden = !active;
            panel.classList.toggle('is-active', active);
        });

        document.querySelectorAll('.mayhen_love_nav_item').forEach((btn) => {
            btn.classList.toggle('is-active', btn.getAttribute('data-nav-view') === viewName);
        });

        document.querySelectorAll('.mayhen_love_bnav_item').forEach((btn) => {
            const navTarget = btn.getAttribute('data-nav-view');
            const isActive = navTarget === viewName || (viewName === 'settings' && navTarget === 'stats');
            btn.classList.toggle('is-active', isActive);
        });

        const titleEl = document.getElementById('mayhenLoveMobilePageTitle');
        if (titleEl) titleEl.textContent = VIEW_TITLES_MOBILE[viewName];

        // Đóng drawer tablet nếu đang mở
        document.getElementById('mayhenLoveSidebar')?.classList.remove('is-open');
        const bd = document.getElementById('mayhenLoveDrawerBackdrop');
        if (bd) bd.hidden = true;

        if (viewName === 'wishes' || viewName === 'stats') {
            this.renderMoodCharts();
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    getActiveStatusText() {
        const c = this.state.couple;
        if (!c) return '';
        return c.current_slot === 2 ? (c.partner_two.status || '') : (c.partner_one.status || '');
    }

    updateSetupNamePreview() {
        const p1 = (document.getElementById('mayhenLoveSetupP1')?.value || '').trim() || (this.state.current_user?.name || 'Bạn');
        const p2 = (document.getElementById('mayhenLoveSetupP2')?.value || '').trim() || 'Người thương';
        const a1 = document.getElementById('mayhenLoveSetupPreviewA1');
        const a2 = document.getElementById('mayhenLoveSetupPreviewA2');
        const namesEl = document.getElementById('mayhenLoveSetupPreviewNames');
        if (a1) a1.textContent = getInitialLetter(p1, 'B');
        if (a2) a2.textContent = getInitialLetter(p2, 'N');
        if (namesEl) {
            namesEl.innerHTML = `${escapeHtml(p1)} <span class="mayhen_love_heart_sep">&#10084;</span> ${escapeHtml(p2)}`;
        }
    }

    updateSetupDatePreview() {
        const input = document.getElementById('mayhenLoveSetupDate');
        const box = document.getElementById('mayhenLoveSetupDatePreview');
        const badgeEl = document.getElementById('mayhenLoveSetupDatePreviewText');
        const daysEl = document.getElementById('mayhenLoveSetupPreviewDays');
        const subEl = document.getElementById('mayhenLoveSetupPreviewSub');
        if (!input || !daysEl || !subEl) return;

        const iso = input.value;
        if (!iso) {
            if (box) box.hidden = true;
            daysEl.textContent = '0 ngày';
            subEl.textContent = 'Chọn ngày bắt đầu yêu để xem số ngày bên nhau';
            return;
        }
        const calc = computeDateBreakdown(iso);
        const daysLabel = `${formatViNumber(calc.daysTogether)} ngày`;
        const fullSub = `Từ ${formatDateDots(iso)} • ${calc.years} năm ${calc.months} tháng ${calc.days} ngày`;
        daysEl.textContent = daysLabel;
        subEl.textContent = fullSub;
        if (badgeEl) badgeEl.textContent = `Đã bên nhau ${daysLabel} (${calc.years} năm ${calc.months} tháng ${calc.days} ngày)`;
        if (box) box.hidden = false;
    }

    renderSetupScreen() {
        const incomingCard = document.getElementById('mayhenLoveSetupIncomingCard');
        const inv = this.state.incoming_invite;
        if (incomingCard) {
            if (inv) {
                incomingCard.hidden = false;
                const avHost = document.getElementById('mayhenLoveSetupIncomingAvatar');
                if (avHost) avHost.innerHTML = buildAvatarInnerHtml(inv.inviter_avatar, inv.inviter_name, 'is-p1');
                const titleEl = document.getElementById('mayhenLoveSetupIncomingTitle');
                if (titleEl) titleEl.textContent = `${inv.inviter_name} mời bạn cùng Đếm Ngày Yêu!`;
                const metaEl = document.getElementById('mayhenLoveSetupIncomingMeta');
                if (metaEl) metaEl.textContent = `Từ email ${inv.inviter_email} • Ngày bắt đầu yêu: ${inv.start_date_display}`;
            } else {
                incomingCard.hidden = true;
            }
        }

        const p1Input = document.getElementById('mayhenLoveSetupP1');
        if (p1Input && !p1Input.value && this.state.current_user?.name) {
            p1Input.value = this.state.current_user.name;
        }
        this.updateSetupNamePreview();
        this.updateSetupDatePreview();
    }

    renderAll() {
        const needsSetup = Boolean(this.state.needs_setup || !this.state.couple);
        this.root.setAttribute('data-needs-setup', needsSetup ? '1' : '0');

        const setupScreen = document.getElementById('mayhenLoveSetupScreen');
        const mainShell = document.getElementById('mayhenLoveMainShell');
        const bottomNav = document.getElementById('mayhenLoveBottomNav');
        const sidebarToggle = document.getElementById('mayhenLoveSidebarToggle');
        const topProfile = document.getElementById('mayhenLoveTopProfileBtn');
        const notifWrap = document.getElementById('mayhenLoveNotifWrap');
        const topSettings = document.getElementById('mayhenLoveTopSettingsBtn');

        if (setupScreen) setupScreen.hidden = !needsSetup;
        if (mainShell) mainShell.hidden = needsSetup;
        if (bottomNav) bottomNav.hidden = needsSetup;
        if (sidebarToggle) sidebarToggle.hidden = needsSetup;
        if (topProfile) topProfile.hidden = needsSetup;
        if (notifWrap) notifWrap.hidden = needsSetup;
        if (topSettings) topSettings.hidden = needsSetup;

        if (needsSetup) {
            this.renderSetupScreen();
            return;
        }

        const c = this.state.couple;
        this.root.setAttribute('data-theme', c.accent_theme || 'terracotta');

        const counterCard = document.getElementById('mayhenLoveCounterCard');
        if (counterCard) {
            counterCard.classList.toggle('is-hearts-off', !c.floating_hearts_enabled);
        }

        const activeStatus = this.getActiveStatusText();
        const todayCaption = c.today_moment_caption || '';
        const noteContent = c.love_note_content || '';
        const noteAuthor = c.love_note_author || '';

        // Bind texts
        const textMap = {
            couple_amp_names: `${c.partner_one.name} & ${c.partner_two.name}`,
            'partner_one.name': c.partner_one.name,
            'partner_two.name': c.partner_two.name,
            active_status: activeStatus || 'Thêm dòng cảm xúc...',
            days_formatted: formatDayComma(c.days_together),
            start_date_display: c.start_date_display,
            start_date_full_line: `Kể từ ngày ${c.start_date_display} • ${c.breakdown.years} năm ${c.breakdown.months} tháng ${c.breakdown.days} ngày`,
            next_milestone_left: `Còn ${this.state.milestones.next.days_left} ngày tới`,
            next_milestone_desc: `${this.state.milestones.next.title} (${this.state.milestones.next.date_short})`,
            next_milestone_scale: this.state.milestones.next.scale_end_label,
            today_moment_caption: todayCaption || 'Bấm để thêm ảnh và dòng chú thích khoảnh khắc hôm nay...',
            love_note_content: noteContent || 'Chưa có lời nhắn nào. Bấm cây bút góc phải để viết đôi lời ấm áp cho người thương.',
            love_note_author: noteAuthor,
            weather_temp: this.state.weather_hint?.temp || '22°C',
            weather_summary: this.state.weather_hint?.summary || 'Trời se lạnh, nhớ mặc ấm nhé',
        };

        Object.entries(textMap).forEach(([key, val]) => {
            this.root.querySelectorAll(`[data-bind-text="${key}"]`).forEach((el) => {
                el.textContent = val;
                if (key === 'today_moment_caption') {
                    el.classList.toggle('is-placeholder', !todayCaption);
                }
                if (key === 'love_note_content') {
                    el.classList.toggle('is-placeholder', !noteContent);
                }
            });
        });

        // Render avatar slots (ảnh thật của người dùng hoặc chữ cái đầu tối giản — tuyệt đối không chèn ảnh người lạ)
        const p1AvatarHtml = buildAvatarInnerHtml(c.partner_one.avatar, c.partner_one.name, 'is-p1');
        const p2AvatarHtml = buildAvatarInnerHtml(c.partner_two.avatar, c.partner_two.name, 'is-p2');
        this.root.querySelectorAll('[data-avatar-slot="partner_one"]').forEach((el) => { el.innerHTML = p1AvatarHtml; });
        this.root.querySelectorAll('[data-avatar-slot="partner_two"]').forEach((el) => { el.innerHTML = p2AvatarHtml; });

        // Render 2 khung Polaroid nhỏ trên thẻ đếm ngày & 5 ô ảnh trong Cài đặt
        const slotUrlMap = {
            'partner_one.avatar': c.partner_one.avatar,
            'partner_two.avatar': c.partner_two.avatar,
            cover_photo_url: c.cover_photo_url,
            polaroid_one_url: c.polaroid_one_url,
            polaroid_two_url: c.polaroid_two_url,
        };
        this.root.querySelectorAll('[data-photo-slot]').forEach((el) => {
            const key = el.getAttribute('data-photo-slot');
            const url = slotUrlMap[key] || null;
            if (el.classList.contains('mayhen_love_polaroid_img_wrap')) {
                el.innerHTML = url
                    ? `<img src="${escapeHtml(url)}" alt="Ảnh kỷ niệm của hai bạn" loading="lazy">`
                    : `<span class="mayhen_love_polaroid_empty">${SVG_ICONS.camera}<span>Thêm ảnh</span></span>`;
            } else {
                el.classList.toggle('has-photo', Boolean(url));
                el.innerHTML = url
                    ? `<img src="${escapeHtml(url)}" alt="Ảnh đã tải lên" loading="lazy">`
                    : SVG_ICONS.camera;
            }
        });

        // Render khung Khoảnh khắc hôm nay
        const todayHost = document.getElementById('mayhenLoveTodayPhotoHost');
        if (todayHost) {
            todayHost.innerHTML = c.today_moment_photo_url
                ? `<img src="${escapeHtml(c.today_moment_photo_url)}" alt="Khoảnh khắc hôm nay của hai bạn" loading="lazy">`
                : `<div class="mayhen_love_today_empty">${SVG_ICONS.camera}<strong>Thêm ảnh hôm nay</strong><span>Bấm vào đây để lưu khoảnh khắc thật của hai bạn</span></div>`;
        }

        // Render ảnh bìa Mobile Hero (nền chuyển sắc ấm nếu chưa tải ảnh bìa)
        const mobileHeroMedia = document.getElementById('mayhenLoveMobileHeroMedia');
        if (mobileHeroMedia) {
            mobileHeroMedia.innerHTML = c.cover_photo_url
                ? `<img src="${escapeHtml(c.cover_photo_url)}" alt="Ảnh bìa cặp đôi" class="mayhen_love_mobile_hero_img">`
                : `<div class="mayhen_love_mobile_hero_empty_bg"><button type="button" class="mayhen_love_mobile_add_cover_btn" data-quick-upload="cover_photo_url">${SVG_ICONS.camera}<span>Thêm ảnh bìa</span></button></div>`;
        }

        const homeProgress = document.getElementById('mayhenLoveHomeProgressFill');
        if (homeProgress) {
            homeProgress.style.width = `${this.state.milestones.next.progress_percent}%`;
        }

        // Banner lời mời đến
        const incomingBanner = document.getElementById('mayhenLoveIncomingInviteBanner');
        if (incomingBanner) {
            const inv = this.state.incoming_invite;
            if (inv) {
                incomingBanner.hidden = false;
                const invAv = document.getElementById('mayhenLoveIncomingAvatar');
                if (invAv) invAv.innerHTML = buildAvatarInnerHtml(inv.inviter_avatar, inv.inviter_name, 'is-p1');
                document.getElementById('mayhenLoveIncomingTitle').textContent = `${inv.inviter_name} mời bạn cùng Đếm Ngày Yêu!`;
                document.getElementById('mayhenLoveIncomingMeta').textContent = `Từ email ${inv.inviter_email} • Ngày bắt đầu yêu: ${inv.start_date_display}`;
            } else {
                incomingBanner.hidden = true;
            }
        }

        // Sidebar pairing pill & Mobile sync badge
        const pairPill = document.getElementById('mayhenLoveSidebarPairPill');
        const pairDot = document.getElementById('mayhenLoveSidebarPairDot');
        const pairText = document.getElementById('mayhenLoveSidebarPairText');
        const mobileSync = document.getElementById('mayhenLoveMobileSyncBadge');
        if (c.invite_status === 'paired') {
            pairDot?.classList.add('is-paired');
            if (pairText) pairText.textContent = 'Đã kết nối hai người';
            pairPill?.setAttribute('data-tooltip', 'Đã kết nối hai người');
            if (mobileSync) mobileSync.textContent = '✓ Đã kết nối hai người';
        } else if (c.invite_status === 'pending') {
            pairDot?.classList.remove('is-paired');
            if (pairText) pairText.textContent = 'Đang chờ người yêu đồng ý';
            pairPill?.setAttribute('data-tooltip', 'Đang chờ người yêu đồng ý');
            if (mobileSync) mobileSync.textContent = '⏳ Chờ người thương đồng ý';
        } else {
            pairDot?.classList.remove('is-paired');
            if (pairText) pairText.textContent = 'Kết nối hai người';
            pairPill?.setAttribute('data-tooltip', 'Kết nối hai người');
            if (pairText) pairText.textContent = 'Mời người yêu qua Email';
            if (mobileSync) mobileSync.textContent = '○ Chưa kết nối người thương';
        }

        this.renderChecklist();
        this.renderNotifications();
        this.renderHomeCountdowns();
        this.renderMemories();
        this.renderMilestonesPage();
        this.renderWishes();
        this.renderKpis();
        this.renderMoodCharts();
        this.renderSettingsForms();
        this.renderPairingSection();

        if (this.liveCounterMode) {
            this.updateLiveCounterDisplay();
        }
    }

    renderChecklist() {
        const card = document.getElementById('mayhenLoveChecklistCard');
        const listHost = document.getElementById('mayhenLoveChecklistItems');
        const progEl = document.getElementById('mayhenLoveChecklistProgress');
        if (!card || !listHost || !progEl) return;

        const c = this.state.couple;
        const steps = [
            {
                id: 'pair',
                label: c.invite_status === 'paired' ? 'Đã kết nối 2 email' : 'Mời email người thương',
                done: c.invite_status === 'paired' || c.invite_status === 'pending',
                action: 'pairing',
            },
            {
                id: 'today',
                label: 'Thêm ảnh Khoảnh khắc hôm nay',
                done: Boolean(c.today_moment_photo_url),
                action: 'today-moment',
            },
            {
                id: 'memory',
                label: 'Lưu kỷ niệm đầu tiên',
                done: (this.state.memories || []).length > 0,
                action: 'memory-form',
            },
            {
                id: 'wish',
                label: 'Viết điều ước chung đầu tiên',
                done: (this.state.wishes || []).length > 0,
                action: 'wish-form',
            },
        ];

        const doneCount = steps.filter((s) => s.done).length;
        if (this.state.onboarding_dismissed || doneCount === steps.length) {
            card.hidden = true;
            return;
        }

        card.hidden = false;
        progEl.textContent = `${doneCount}/${steps.length} hoàn thành`;
        listHost.innerHTML = steps.map((step) => `
            <button type="button" class="mayhen_love_checklist_step ${step.done ? 'is-done' : ''}" data-checklist-action="${step.action}">
                <span class="mayhen_love_checklist_dot" aria-hidden="true">${step.done ? '&#10003;' : ''}</span>
                <span>${escapeHtml(step.label)}</span>
            </button>
        `).join('');

        listHost.querySelectorAll('[data-checklist-action]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const act = btn.getAttribute('data-checklist-action');
                if (act === 'pairing') {
                    this.switchView('settings');
                    document.getElementById('mayhenLovePairingSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } else {
                    this.openModal(act);
                }
            });
        });
    }

    renderNotifications() {
        const dot = document.getElementById('mayhenLoveBellDot');
        const list = document.getElementById('mayhenLoveNotifList');
        const unread = Number(this.state.unread_notifications_count) || 0;
        if (dot) dot.hidden = unread <= 0;

        if (!list) return;
        const items = this.state.notifications || [];
        if (!items.length) {
            list.innerHTML = '<div class="mayhen_love_notif_item">Chưa có nhắc nhở nào mới.</div>';
            return;
        }
        list.innerHTML = items.map((n) => `
            <div class="mayhen_love_notif_item ${n.is_read ? '' : 'is-unread'}">
                <div class="mayhen_love_notif_item_top">
                    <strong>${escapeHtml(n.sender_name)}</strong>
                    <span>${escapeHtml(n.created_at_human)}</span>
                </div>
                <div>${escapeHtml(n.message)}</div>
            </div>
        `).join('');
    }

    renderHomeCountdowns() {
        const host = document.getElementById('mayhenLoveHomeCountdownList');
        if (!host) return;
        const list = (this.state.events || []).slice(0, 2);
        if (!list.length) {
            host.innerHTML = '<p class="mayhen_love_muted_note">Chưa có sự kiện sắp tới. Bấm dấu + để thêm nhé!</p>';
            return;
        }
        host.innerHTML = list.map((ev) => `
            <button type="button" class="mayhen_love_countdown_pill is-${ev.theme_tone === 'sage' ? 'sage' : 'blush'}" data-edit-event-id="${ev.id}">
                <span class="mayhen_love_countdown_name">${escapeHtml(ev.title)}</span>
                <span class="mayhen_love_countdown_days">${escapeHtml(ev.days_left_label)}</span>
            </button>
        `).join('');

        host.querySelectorAll('[data-edit-event-id]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const id = Number(btn.getAttribute('data-edit-event-id'));
                const ev = this.state.events.find((item) => Number(item.id) === id);
                if (ev) this.openEventModal(ev);
            });
        });
    }

    renderMemories() {
        const grid = document.getElementById('mayhenLoveMemoriesGrid');
        const tagBar = document.getElementById('mayhenLoveActiveTagBar');
        const tagText = document.getElementById('mayhenLoveActiveTagText');
        if (!grid) return;

        if (tagBar && tagText) {
            tagBar.hidden = !this.memoryTag;
            tagText.textContent = this.memoryTag;
        }

        const filtered = (this.state.memories || []).filter((m) => {
            if (this.memoryCategory !== 'all' && m.category !== this.memoryCategory) return false;
            if (this.memoryTag && !(m.hashtags || []).some((t) => t.toLowerCase() === this.memoryTag.toLowerCase())) return false;
            if (this.memoryQuery) {
                const hay = `${m.title} ${m.content} ${(m.hashtags || []).join(' ')}`.toLowerCase();
                if (!hay.includes(this.memoryQuery)) return false;
            }
            return true;
        });

        if (!filtered.length) {
            const hasAny = (this.state.memories || []).length > 0;
            grid.innerHTML = hasAny
                ? '<div class="mayhen_love_empty_state"><p>Chưa tìm thấy kỷ niệm nào khớp với bộ lọc hiện tại.</p></div>'
                : '<div class="mayhen_love_empty_state"><p>Nhật ký của hai bạn đang chờ trang kỷ niệm đầu tiên.</p><button type="button" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--sm" data-open-modal="memory-form" style="margin-top:12px;">+ Thêm kỷ niệm đầu tiên</button></div>';
            return;
        }

        grid.innerHTML = filtered.map((m, idx) => {
            const isPolaroid = Boolean(m.polaroid) || idx === 0;
            let mediaHtml = '';
            if (m.photo_url) {
                mediaHtml = isPolaroid
                    ? `<div class="mayhen_love_memory_media is-polaroid"><div class="mayhen_love_memory_polaroid_frame"><img src="${escapeHtml(m.photo_url)}" alt="${escapeHtml(m.title)}" loading="lazy"></div></div>`
                    : `<div class="mayhen_love_memory_media"><img src="${escapeHtml(m.photo_url)}" alt="${escapeHtml(m.title)}" loading="lazy"></div>`;
            } else {
                mediaHtml = `<div class="mayhen_love_memory_media mayhen_love_memory_media--empty">${SVG_ICONS.heart}</div>`;
            }

            const tagsHtml = (m.hashtags || []).map((tag) => `
                <button type="button" class="mayhen_love_hashtag" data-filter-tag="${escapeHtml(tag)}">${escapeHtml(tag)}</button>
            `).join('');

            return `
                <article class="mayhen_love_memory_card" data-open-memory-id="${m.id}">
                    ${mediaHtml}
                    <div class="mayhen_love_memory_body">
                        <h3 class="mayhen_love_memory_title">${escapeHtml(m.title)}</h3>
                        <span class="mayhen_love_memory_date">${escapeHtml(m.memory_date_display)}</span>
                        <p class="mayhen_love_memory_excerpt">${escapeHtml(m.content)}</p>
                        <div class="mayhen_love_memory_tags">${tagsHtml}</div>
                        <div class="mayhen_love_memory_mobile_foot">
                            <span class="mayhen_love_mem_m_icons">
                                <button type="button" class="mayhen_love_mem_m_like ${m.liked_by_me ? 'is-liked' : ''}" data-like-memory-id="${m.id}" aria-label="Thả tim">
                                    ${m.liked_by_me ? SVG_ICONS.heartFilled : SVG_ICONS.heart}
                                    <span>${m.likes_count || 0}</span>
                                </button>
                                <span class="mayhen_love_mem_m_like">${SVG_ICONS.comment}<span>${(m.comments || []).length}</span></span>
                            </span>
                            <span>${escapeHtml(m.memory_date_display)}</span>
                        </div>
                    </div>
                </article>
            `;
        }).join('');

        grid.querySelectorAll('[data-filter-tag]').forEach((btn) => {
            btn.addEventListener('click', (ev) => {
                ev.stopPropagation();
                this.memoryTag = btn.getAttribute('data-filter-tag');
                this.renderMemories();
            });
        });

        grid.querySelectorAll('[data-like-memory-id]').forEach((btn) => {
            btn.addEventListener('click', (ev) => {
                ev.stopPropagation();
                this.handleToggleMemoryLike(Number(btn.getAttribute('data-like-memory-id')));
            });
        });

        grid.querySelectorAll('[data-open-memory-id]').forEach((card) => {
            card.addEventListener('click', () => {
                const id = Number(card.getAttribute('data-open-memory-id'));
                this.openMemoryDetailModal(id);
            });
        });
    }

    renderMilestonesPage() {
        const upHost = document.getElementById('mayhenLoveUpcomingStack');
        const pastHost = document.getElementById('mayhenLovePastTimeline');

        if (upHost) {
            const combined = [];
            const nextMs = this.state.milestones?.next;
            if (nextMs) {
                combined.push({
                    isMilestone: true,
                    title: nextMs.title,
                    sub: `Còn ${nextMs.days_left} ngày • ${nextMs.date_display || nextMs.date_short}`,
                    progress: nextMs.progress_percent,
                    tone: 'blush',
                    badge: 'Cột mốc',
                });
            }
            (this.state.events || []).forEach((ev) => {
                combined.push({
                    isMilestone: false,
                    eventObj: ev,
                    title: ev.title,
                    sub: `${ev.days_left_label} • ${ev.event_date_display}`,
                    progress: ev.progress_percent,
                    tone: ev.theme_tone,
                    badge: ev.is_recurring ? 'Hằng năm' : 'Sự kiện',
                });
            });

            upHost.innerHTML = combined.map((item, idx) => `
                <button type="button" class="mayhen_love_event_card" data-upcoming-idx="${idx}">
                    <div class="mayhen_love_event_card_top">
                        <div>
                            <h3 class="mayhen_love_event_title">
                                ${escapeHtml(item.title)}
                                <span class="mayhen_love_event_badge is-${item.tone === 'sage' ? 'sage' : 'blush'}">${escapeHtml(item.badge)}</span>
                            </h3>
                            <p class="mayhen_love_event_sub">${escapeHtml(item.sub)}</p>
                        </div>
                        ${SVG_ICONS.chevron}
                    </div>
                    <div class="mayhen_love_progress_track">
                        <div class="mayhen_love_progress_fill" style="width:${item.progress}%"></div>
                    </div>
                </button>
            `).join('');

            upHost.querySelectorAll('[data-upcoming-idx]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const item = combined[Number(btn.getAttribute('data-upcoming-idx'))];
                    if (item && !item.isMilestone && item.eventObj) {
                        this.openEventModal(item.eventObj);
                    } else {
                        this.toast('Cột mốc tự động tính chuẩn theo ngày bắt đầu yêu của hai bạn.');
                    }
                });
            });
        }

        if (pastHost) {
            const past = this.state.milestones?.past || [];
            pastHost.innerHTML = this.buildTimelineHtml(past);
            this.bindTimelinePhotoClicks(pastHost, past);
        }
    }

    buildTimelineHtml(items) {
        if (!items.length) {
            return '<p class="mayhen_love_muted_note">Hành trình yêu thương của hai bạn vừa mới khởi đầu!</p>';
        }
        return items.map((m) => `
            <div class="mayhen_love_timeline_item">
                <span class="mayhen_love_timeline_dot" aria-hidden="true">&#10003;</span>
                <div class="mayhen_love_timeline_copy">
                    <h3>${escapeHtml(m.title)}</h3>
                    <p class="mayhen_love_timeline_date">Đạt mốc ngày ${escapeHtml(m.date_display)}</p>
                    <p class="mayhen_love_timeline_note">${escapeHtml(m.note)}</p>
                </div>
                <button type="button" class="mayhen_love_mini_polaroid" data-milestone-photo-key="${escapeHtml(m.key)}" title="${m.photo_url ? 'Xem hoặc đổi ảnh cho cột mốc này' : 'Bấm để gắn ảnh kỷ niệm cho cột mốc này'}">
                    ${m.photo_url
                        ? `<img src="${escapeHtml(m.photo_url)}" alt="${escapeHtml(m.title)}" loading="lazy">`
                        : `<span class="mayhen_love_mini_polaroid_empty">${SVG_ICONS.camera}<span>Ảnh</span></span>`}
                </button>
            </div>
        `).join('');
    }

    bindTimelinePhotoClicks(container, items) {
        container.querySelectorAll('[data-milestone-photo-key]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-milestone-photo-key');
                const found = items.find((i) => String(i.key) === String(key));
                if (!found) return;
                if (found.photo_url) {
                    this.openLightbox(found.photo_url, `${found.title} (${found.date_display})`, { type: 'milestone_photo', key });
                } else {
                    this.triggerHiddenUpload({ type: 'milestone_photo', key });
                }
            });
        });
    }

    renderWishes() {
        const listEl = document.getElementById('mayhenLoveWishList');
        const counterText = document.getElementById('mayhenLoveWishCounterText');
        const pctText = document.getElementById('mayhenLoveWishPercentText');
        const pctFill = document.getElementById('mayhenLoveWishProgressFill');
        if (!listEl) return;

        const wishes = this.state.wishes || [];
        const completedCount = wishes.filter((w) => w.is_completed).length;
        const total = wishes.length;
        const pct = total > 0 ? Math.round((completedCount / total) * 100) : 0;

        if (counterText) counterText.textContent = `Đã hoàn thành ${completedCount}/${total}`;
        if (pctText) pctText.textContent = `${pct}% Hoàn thành`;
        if (pctFill) pctFill.style.width = `${pct}%`;

        if (!wishes.length) {
            listEl.innerHTML = '<p class="mayhen_love_muted_note">Chưa có điều ước nào. Hãy viết ước nguyện đầu tiên của hai bạn!</p>';
            return;
        }

        listEl.innerHTML = wishes.map((w) => `
            <div class="mayhen_love_wish_item ${w.is_completed ? 'is-completed' : ''}">
                <button type="button" class="mayhen_love_wish_check" data-toggle-wish-id="${w.id}" aria-label="${w.is_completed ? 'Bỏ đánh dấu hoàn thành' : 'Đánh dấu hoàn thành'}">
                    ${SVG_ICONS.check}
                </button>
                <div class="mayhen_love_wish_copy">
                    <p class="mayhen_love_wish_title">${escapeHtml(w.title)}</p>
                    <p class="mayhen_love_wish_sub">
                        ${w.is_completed
                            ? `Đã hoàn thành${w.completed_at_display ? ` • ${escapeHtml(w.completed_at_display)}` : ''}`
                            : escapeHtml(w.plan_note || 'Đang lên kế hoạch')}
                    </p>
                </div>
                <div class="mayhen_love_wish_actions">
                    ${w.photo_url
                        ? `<button type="button" class="mayhen_love_wish_thumb" data-view-wish-photo="${w.id}" title="Xem ảnh kỷ niệm điều ước"><img src="${escapeHtml(w.photo_url)}" alt="${escapeHtml(w.title)}" loading="lazy"></button>`
                        : (w.is_completed
                            ? `<button type="button" class="mayhen_love_mini_icon_btn" data-attach-wish-photo="${w.id}" title="Gắn ảnh kỷ niệm hoàn thành">${SVG_ICONS.camera}</button>`
                            : '')}
                    <button type="button" class="mayhen_love_mini_icon_btn" data-delete-wish-id="${w.id}" title="Xóa điều ước" aria-label="Xóa điều ước">${SVG_ICONS.trash}</button>
                </div>
            </div>
        `).join('');

        listEl.querySelectorAll('[data-toggle-wish-id]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.handleToggleWish(Number(btn.getAttribute('data-toggle-wish-id')));
            });
        });

        listEl.querySelectorAll('[data-attach-wish-photo]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.triggerHiddenUpload({ type: 'wish_photo', wishId: Number(btn.getAttribute('data-attach-wish-photo')) });
            });
        });

        listEl.querySelectorAll('[data-view-wish-photo]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const wish = wishes.find((item) => Number(item.id) === Number(btn.getAttribute('data-view-wish-photo')));
                if (wish && wish.photo_url) {
                    this.openLightbox(wish.photo_url, wish.title, { type: 'wish_photo', wishId: wish.id });
                }
            });
        });

        listEl.querySelectorAll('[data-delete-wish-id]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.handleDeleteWish(Number(btn.getAttribute('data-delete-wish-id')));
            });
        });
    }

    renderKpis() {
        const s = this.state.stats || { days_together: 0, trips_count: 0, photos_count: 0, dates_count: 0 };
        const items = [
            { num: formatViNumber(s.days_together), label: 'Ngày yêu', icon: SVG_ICONS.calendar },
            { num: formatViNumber(s.trips_count), label: 'Chuyến đi cùng nhau', icon: SVG_ICONS.plane },
            { num: formatViNumber(s.photos_count), label: 'Bức ảnh đã lưu', icon: SVG_ICONS.image },
            { num: formatViNumber(s.dates_count), label: 'Buổi hẹn hò', icon: SVG_ICONS.heart },
        ];

        const html = items.map((k) => `
            <div class="mayhen_love_kpi_box">
                <span class="mayhen_love_kpi_icon" aria-hidden="true">${k.icon}</span>
                <span class="mayhen_love_kpi_num">${escapeHtml(k.num)}</span>
                <span class="mayhen_love_kpi_label">${escapeHtml(k.label)}</span>
            </div>
        `).join('');

        const jGrid = document.getElementById('mayhenLoveJourneyKpiGrid');
        const sGrid = document.getElementById('mayhenLoveStandaloneKpiGrid');
        if (jGrid) jGrid.innerHTML = html;
        if (sGrid) sGrid.innerHTML = html;
    }

    renderMoodCharts() {
        const c = this.state.couple;
        const legendHtml = `
            <span class="mayhen_love_legend_item"><span class="mayhen_love_legend_dot is-p1"></span>${escapeHtml(c.partner_one.name)}</span>
            <span class="mayhen_love_legend_item"><span class="mayhen_love_legend_dot is-p2"></span>${escapeHtml(c.partner_two.name)}</span>
        `;

        const leg1 = document.getElementById('mayhenLoveJourneyMoodLegend');
        const leg2 = document.getElementById('mayhenLoveStandaloneMoodLegend');
        if (leg1) leg1.innerHTML = legendHtml;
        if (leg2) leg2.innerHTML = legendHtml;

        this.renderSingleMoodSvg(document.getElementById('mayhenLoveJourneyMoodChart'), 'j');
        this.renderSingleMoodSvg(document.getElementById('mayhenLoveStandaloneMoodChart'), 's');
    }

    renderSingleMoodSvg(host, uid) {
        if (!host) return;
        const moods = this.state.moods || [];
        if (!moods.length) {
            host.innerHTML = `
                <div class="mayhen_love_mood_empty">
                    <p>Chưa có bản ghi tâm trạng nào. Chọn cảm xúc hôm nay để bắt đầu vẽ biểu đồ gắn kết của hai bạn.</p>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--soft mayhen_love_btn--xs" data-open-modal="mood-form">+ Ghi tâm trạng hôm nay</button>
                </div>
            `;
            return;
        }

        const W = 440;
        const H = 180;
        const padX = 20;
        const padTop = 18;
        const padBottom = 28;
        const usableW = W - padX * 2;
        const usableH = H - padTop - padBottom;
        const stepX = moods.length > 1 ? usableW / (moods.length - 1) : 0;
        const baseY = padTop + usableH;

        const yOf = (score) => padTop + usableH - ((Math.max(1, Math.min(5, score)) - 1) / 4) * usableH;

        const p1Pts = [];
        const p2Pts = [];
        moods.forEach((m, i) => {
            const x = padX + i * stepX;
            if (m.p1_score !== null && m.p1_score !== undefined) {
                p1Pts.push({ x, y: yOf(m.p1_score), idx: i });
            }
            if (m.p2_score !== null && m.p2_score !== undefined) {
                p2Pts.push({ x, y: yOf(m.p2_score), idx: i });
            }
        });

        const path1 = p1Pts.length > 1 ? buildSmoothPath(p1Pts) : '';
        const path2 = p2Pts.length > 1 ? buildSmoothPath(p2Pts) : '';
        const area1 = path1 ? `${path1} L ${p1Pts[p1Pts.length - 1].x.toFixed(2)} ${baseY} L ${p1Pts[0].x.toFixed(2)} ${baseY} Z` : '';
        const area2 = path2 ? `${path2} L ${p2Pts[p2Pts.length - 1].x.toFixed(2)} ${baseY} L ${p2Pts[0].x.toFixed(2)} ${baseY} Z` : '';

        const gridLines = [1, 2, 3, 4, 5].map((lvl) => {
            const y = yOf(lvl).toFixed(1);
            return `<line x1="${padX}" y1="${y}" x2="${W - padX}" y2="${y}" stroke="#ECE3DA" stroke-width="0.9" stroke-dasharray="3 4"/>`;
        }).join('');

        const xLabels = moods.map((m, i) => {
            const x = (padX + i * stepX).toFixed(1);
            return `<text x="${x}" y="${H - 6}" text-anchor="middle" fill="#A39790" font-size="10.5">${escapeHtml(m.date_short)}</text>`;
        }).join('');

        const hitCircles = moods.map((m, i) => {
            const x = (padX + i * stepX).toFixed(1);
            const c1 = (m.p1_score !== null && m.p1_score !== undefined)
                ? `<circle cx="${x}" cy="${yOf(m.p1_score).toFixed(1)}" r="4.5" fill="#FFFFFF" stroke="var(--ml-accent)" stroke-width="2.2"/>`
                : '';
            const c2 = (m.p2_score !== null && m.p2_score !== undefined)
                ? `<circle cx="${x}" cy="${yOf(m.p2_score).toFixed(1)}" r="4.5" fill="#FFFFFF" stroke="var(--ml-sage)" stroke-width="2.2"/>`
                : '';
            return `
                <g class="mayhen_love_chart_col" data-mood-idx="${i}" style="cursor:pointer;">
                    <rect x="${(padX + i * stepX - Math.max(18, stepX / 2)).toFixed(1)}" y="0" width="${Math.max(36, stepX).toFixed(1)}" height="${H}" fill="transparent"/>
                    ${c1}
                    ${c2}
                </g>
            `;
        }).join('');

        host.innerHTML = `
            <svg class="mayhen_love_chart_svg" viewBox="0 0 ${W} ${H}" preserveAspectRatio="none" aria-label="Biểu đồ gắn kết tâm trạng chung">
                <defs>
                    <linearGradient id="mlArea1_${uid}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="var(--ml-accent)" stop-opacity="0.22"/>
                        <stop offset="100%" stop-color="var(--ml-accent)" stop-opacity="0"/>
                    </linearGradient>
                    <linearGradient id="mlArea2_${uid}" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="var(--ml-sage)" stop-opacity="0.22"/>
                        <stop offset="100%" stop-color="var(--ml-sage)" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                ${gridLines}
                ${area2 ? `<path d="${area2}" fill="url(#mlArea2_${uid})"/>` : ''}
                ${area1 ? `<path d="${area1}" fill="url(#mlArea1_${uid})"/>` : ''}
                ${path2 ? `<path d="${path2}" fill="none" stroke="var(--ml-sage)" stroke-width="2.3" stroke-linecap="round"/>` : ''}
                ${path1 ? `<path d="${path1}" fill="none" stroke="var(--ml-accent)" stroke-width="2.4" stroke-linecap="round"/>` : ''}
                ${hitCircles}
                ${xLabels}
            </svg>
            <div class="mayhen_love_chart_tooltip" hidden></div>
        `;

        const tooltip = host.querySelector('.mayhen_love_chart_tooltip');
        const c = this.state.couple;

        const showTip = (idx) => {
            const m = moods[idx];
            if (!m || !tooltip) return;
            const leftPct = moods.length > 1 ? ((padX + idx * stepX) / W) * 100 : 50;
            const clampedLeft = Math.max(18, Math.min(82, leftPct));
            tooltip.style.left = `${clampedLeft}%`;
            tooltip.style.top = '34%';
            tooltip.innerHTML = `
                <strong>Ngày ${escapeHtml(m.date_short)}</strong>
                <div><span style="color:var(--ml-accent);">&#9679;</span> ${escapeHtml(c.partner_one.name)}: ${escapeHtml(m.p1_label)}</div>
                <div><span style="color:var(--ml-sage);">&#9679;</span> ${escapeHtml(c.partner_two.name)}: ${escapeHtml(m.p2_label)}</div>
            `;
            tooltip.hidden = false;
        };

        host.querySelectorAll('[data-mood-idx]').forEach((g) => {
            const idx = Number(g.getAttribute('data-mood-idx'));
            g.addEventListener('mouseenter', () => showTip(idx));
            g.addEventListener('click', () => showTip(idx));
        });

        host.addEventListener('mouseleave', () => {
            if (tooltip) tooltip.hidden = true;
        });
    }

    renderSettingsForms() {
        const c = this.state.couple;
        const pForm = document.getElementById('mayhenLoveProfileForm');
        if (pForm) {
            pForm.elements.partner_one_name.value = c.partner_one.name || '';
            pForm.elements.partner_one_nickname.value = c.partner_one.nickname || '';
            pForm.elements.partner_one_birthday.value = c.partner_one.birthday || '';
            pForm.elements.partner_two_name.value = c.partner_two.name || '';
            pForm.elements.partner_two_nickname.value = c.partner_two.nickname || '';
            pForm.elements.partner_two_birthday.value = c.partner_two.birthday || '';
            pForm.elements.start_date.value = c.start_date || '';
        }

        const hForm = document.getElementById('mayhenLoveHomeContentForm');
        if (hForm) {
            hForm.elements.love_note_content.value = c.love_note_content || '';
            hForm.elements.love_note_author.value = c.love_note_author || '';
            hForm.elements.active_status_field.value = this.getActiveStatusText();
            hForm.elements.base_trips_count.value = c.base_trips_count ?? 0;
            hForm.elements.base_photos_count.value = c.base_photos_count ?? 0;
            hForm.elements.base_dates_count.value = c.base_dates_count ?? 0;
        }

        const heartsSw = document.getElementById('mayhenLoveHeartsSwitch');
        if (heartsSw) heartsSw.checked = Boolean(c.floating_hearts_enabled);

        const emailPrefs = c.email_notifications || {
            enabled: true,
            direct_messages: true,
            events_and_milestones: true,
            warm_checkins: true,
        };
        document.querySelectorAll('[data-email-pref]').forEach((input) => {
            const key = input.getAttribute('data-email-pref');
            input.checked = emailPrefs[key] !== false;
            if (key !== 'enabled') {
                input.disabled = emailPrefs.enabled === false;
            }
        });

        document.querySelectorAll('[data-select-theme]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.getAttribute('data-select-theme') === (c.accent_theme || 'terracotta'));
        });
    }

    renderPairingSection() {
        const badge = document.getElementById('mayhenLovePairingBadge');
        const body = document.getElementById('mayhenLovePairingBody');
        if (!badge || !body) return;

        const c = this.state.couple;

        if (!this.state.is_authenticated) {
            badge.textContent = 'Cần đăng nhập';
            badge.classList.remove('is-paired');
            body.innerHTML = `
                <div class="mayhen_love_pair_box">
                    <p class="mayhen_love_muted_note">Đăng nhập miễn phí để lưu ảnh kỷ niệm lâu dài và gửi lời mời kết nối tới email của người thương.</p>
                    <div>
                        <a href="${escapeHtml(this.endpoints.login)}" class="mayhen_love_btn mayhen_love_btn--primary">Đăng nhập để mời người yêu qua Email</a>
                    </div>
                </div>
            `;
            return;
        }

        if (c.invite_status === 'paired') {
            badge.textContent = '✓ Đã kết nối hai người';
            badge.classList.add('is-paired');
            body.innerHTML = `
                <div class="mayhen_love_pair_box">
                    <div class="mayhen_love_pair_emails">
                        <div class="mayhen_love_email_card">
                            <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--md">${buildAvatarInnerHtml(c.partner_one.avatar, c.partner_one.name, 'is-p1')}</span>
                            <div>
                                <strong>${escapeHtml(c.partner_one.name)}</strong>
                                <span>${escapeHtml(c.partner_one.email || '')}</span>
                            </div>
                        </div>
                        <div class="mayhen_love_email_card">
                            <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--md">${buildAvatarInnerHtml(c.partner_two.avatar, c.partner_two.name, 'is-p2')}</span>
                            <div>
                                <strong>${escapeHtml(c.partner_two.name)}</strong>
                                <span>${escapeHtml(c.partner_two.email || '')}</span>
                            </div>
                        </div>
                    </div>
                    <div class="mayhen_love_form_actions">
                        <button type="button" class="mayhen_love_btn mayhen_love_btn--danger-text" id="mayhenLoveUnpairBtn">Hủy kết nối hai người</button>
                    </div>
                </div>
            `;
            document.getElementById('mayhenLoveUnpairBtn')?.addEventListener('click', () => this.handleUnpair());
            return;
        }

        if (c.invite_status === 'pending') {
            badge.textContent = 'Đang chờ người thương đồng ý';
            badge.classList.remove('is-paired');
            body.innerHTML = `
                <div class="mayhen_love_pair_box">
                    <p class="mayhen_love_muted_note">
                        Đã gửi lời mời kết nối tới <strong>${escapeHtml(c.partner_two.email || '')}</strong>. Người yêu chỉ cần mở email hoặc bấm đường link bên dưới và đăng nhập đúng email đó.
                    </p>
                    <div class="mayhen_love_invite_link_row">
                        <input type="text" class="mayhen_love_invite_link_input" id="mayhenLoveInviteUrlInput" readonly value="${escapeHtml(c.invite_url || '')}">
                        <button type="button" class="mayhen_love_btn mayhen_love_btn--soft mayhen_love_btn--sm" id="mayhenLoveCopyInviteBtn">Sao chép link gửi Zalo</button>
                        <button type="button" class="mayhen_love_btn mayhen_love_btn--danger-text mayhen_love_btn--sm" id="mayhenLoveCancelInviteBtn">Thu hồi lời mời</button>
                    </div>
                </div>
            `;
            document.getElementById('mayhenLoveCopyInviteBtn')?.addEventListener('click', async () => {
                const url = document.getElementById('mayhenLoveInviteUrlInput')?.value;
                if (!url) return;
                try {
                    await navigator.clipboard.writeText(url);
                    this.toast('Đã sao chép đường link lời mời!');
                } catch {
                    this.toast('Vui lòng bôi đen ô đường link để sao chép.');
                }
            });
            document.getElementById('mayhenLoveCancelInviteBtn')?.addEventListener('click', () => this.handleCancelInvite());
            return;
        }

        badge.textContent = 'Chưa mời người thương';
        badge.classList.remove('is-paired');
        body.innerHTML = `
            <form id="mayhenLoveInviteForm" class="mayhen_love_pair_box">
                <div class="mayhen_love_invite_form_row">
                    <label class="mayhen_love_field">
                        <span>Email của người thương (bắt buộc)</span>
                        <input type="email" name="email" required maxlength="190" placeholder="nguoiyeu@gmail.com">
                    </label>
                    <label class="mayhen_love_field">
                        <span>Tên gọi của người thương</span>
                        <input type="text" name="partner_name" maxlength="80" value="${escapeHtml(c.partner_two.name === 'Người thương' ? '' : c.partner_two.name)}" placeholder="Ví dụ: Khánh Linh">
                    </label>
                    <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Gửi lời mời qua Email</button>
                </div>
                <p class="mayhen_love_muted_note">Email của bạn: <strong>${escapeHtml(c.partner_one.email || '')}</strong>. Mỗi cặp đôi chỉ kết nối duy nhất 2 địa chỉ email để giữ trọn sự riêng tư.</p>
            </form>
        `;
        document.getElementById('mayhenLoveInviteForm')?.addEventListener('submit', (ev) => this.handleInvitePartner(ev));
    }

    /* ----------------------------------------------------------------------
       LIVE TIMER & MODALS & SHEETS
    ---------------------------------------------------------------------- */
    toggleLiveCounter() {
        this.liveCounterMode = !this.liveCounterMode;
        const primary = document.getElementById('mayhenLoveCounterPrimary');
        const live = document.getElementById('mayhenLoveCounterLive');
        if (!primary || !live) return;

        primary.hidden = this.liveCounterMode;
        live.hidden = !this.liveCounterMode;

        if (this.liveTimerId) {
            clearInterval(this.liveTimerId);
            this.liveTimerId = null;
        }

        if (this.liveCounterMode) {
            this.updateLiveCounterDisplay();
            this.liveTimerId = window.setInterval(() => this.updateLiveCounterDisplay(), 1000);
        }
    }

    updateLiveCounterDisplay() {
        const live = document.getElementById('mayhenLoveCounterLive');
        if (!live) return;
        const now = new Date();
        const calc = computeDateBreakdown(this.state.couple.start_date, now);
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        const ss = String(now.getSeconds()).padStart(2, '0');
        live.textContent = `${calc.years} năm • ${calc.months} tháng • ${calc.days} ngày • ${hh}:${mm}:${ss}`;
    }

    openSheet(kind) {
        this.closeAllSheets();
        const bd = document.getElementById('mayhenLoveSheetBackdrop');
        if (bd) bd.hidden = false;

        if (kind === 'milestones') {
            const sheet = document.getElementById('mayhenLoveMilestoneSheet');
            const body = document.getElementById('mayhenLoveMilestoneSheetBody');
            const past = this.state.milestones?.past || [];
            const next = this.state.milestones?.next;
            body.innerHTML = `
                <div class="mayhen_love_card" style="margin-bottom:16px;padding:15px 16px;">
                    <p style="margin:0 0 4px;font-size:13px;color:var(--ml-ink-muted);">Cột mốc sắp tới</p>
                    <strong style="font-size:17px;">${escapeHtml(next?.title || '')} — Còn ${next?.days_left || 0} ngày</strong>
                    <div class="mayhen_love_progress_track" style="margin-top:10px;">
                        <div class="mayhen_love_progress_fill" style="width:${next?.progress_percent || 50}%"></div>
                    </div>
                </div>
                <div class="mayhen_love_timeline">${this.buildTimelineHtml(past)}</div>
            `;
            this.bindTimelinePhotoClicks(body, past);
            sheet.hidden = false;
            return;
        }

        const sheet = document.getElementById('mayhenLoveWidgetSheet');
        const body = document.getElementById('mayhenLoveWidgetSheetBody');
        const c = this.state.couple;
        const next = this.state.milestones?.next;
        const firstEvent = this.state.events?.[0];
        body.innerHTML = `
            <div class="mayhen_love_widget_sheet_group">
                <h4>Tiện ích Trang chủ</h4>
                <div class="mayhen_love_widget_sheet_grid">
                    <button type="button" class="mayhen_love_widget_tile" data-sheet-action="milestones">
                        <strong>${formatDayComma(c.days_together)} ngày</strong>
                        <span>Hai bạn đã bên nhau từ ${escapeHtml(c.start_date_display)}</span>
                    </button>
                    <button type="button" class="mayhen_love_widget_tile" data-sheet-action="milestones">
                        <strong>Còn ${next?.days_left || 0} ngày</strong>
                        <span>${escapeHtml(next?.title || 'Cột mốc kế tiếp')}</span>
                    </button>
                </div>
            </div>
            <div class="mayhen_love_widget_sheet_group">
                <h4>Thao tác nhanh</h4>
                <div class="mayhen_love_widget_sheet_grid">
                    <button type="button" class="mayhen_love_widget_tile" data-sheet-action="event">
                        <strong>Đếm ngược đặc biệt</strong>
                        <span>${firstEvent ? `${escapeHtml(firstEvent.title)} • ${escapeHtml(firstEvent.days_left_label)}` : 'Thêm sự kiện mới'}</span>
                    </button>
                    <button type="button" class="mayhen_love_widget_tile" data-sheet-action="note">
                        <strong>Lời nhắn yêu thương</strong>
                        <span>${escapeHtml(c.love_note_content || 'Viết lời nhắn yêu thương cho nửa kia')}</span>
                    </button>
                </div>
            </div>
        `;
        body.querySelectorAll('[data-sheet-action]').forEach((tile) => {
            tile.addEventListener('click', () => {
                const act = tile.getAttribute('data-sheet-action');
                this.closeAllSheets();
                if (act === 'milestones') this.switchView('milestones');
                if (act === 'event') this.openModal('event-form');
                if (act === 'note') this.openModal('love-note');
            });
        });
        sheet.hidden = false;
    }

    closeAllSheets() {
        document.getElementById('mayhenLoveSheetBackdrop').hidden = true;
        document.getElementById('mayhenLoveMilestoneSheet').hidden = true;
        document.getElementById('mayhenLoveWidgetSheet').hidden = true;
    }

    openModal(name) {
        this.closeAllModals();
        document.getElementById('mayhenLoveModalBackdrop').hidden = false;

        if (name === 'guide') {
            document.getElementById('mayhenLoveModalGuide').hidden = false;
            return;
        }
        if (name === 'memory-form') {
            const form = document.getElementById('mayhenLoveMemoryForm');
            form.reset();
            form.elements.memory_id.value = '';
            form.elements.photo_url.value = '';
            form.elements.memory_date.value = new Date().toISOString().slice(0, 10);
            setFormPreviewImage('mayhenLoveMemPreviewImg', 'mayhenLoveMemPreviewEmpty', '');
            document.getElementById('mayhenLoveMemoryFormTitle').textContent = 'Thêm kỷ niệm mới';
            document.getElementById('mayhenLoveModalMemoryForm').hidden = false;
            return;
        }
        if (name === 'event-form') {
            this.openEventModal(null);
            return;
        }
        if (name === 'wish-form') {
            document.getElementById('mayhenLoveWishForm').reset();
            document.getElementById('mayhenLoveModalWishForm').hidden = false;
            return;
        }
        if (name === 'love-note') {
            const form = document.getElementById('mayhenLoveNoteForm');
            form.elements.message.value = this.state.couple?.love_note_content || '';
            form.elements.author.value = this.state.couple?.love_note_author || '';
            document.getElementById('mayhenLoveModalLoveNote').hidden = false;
            return;
        }
        if (name === 'today-moment') {
            const form = document.getElementById('mayhenLoveTodayForm');
            const photoUrl = this.state.couple?.today_moment_photo_url || '';
            form.elements.today_moment_photo_url.value = photoUrl;
            form.elements.today_moment_caption.value = this.state.couple?.today_moment_caption || '';
            setFormPreviewImage('mayhenLoveTodayPreviewImg', 'mayhenLoveTodayPreviewEmpty', photoUrl);
            document.getElementById('mayhenLoveModalTodayMoment').hidden = false;
            return;
        }
        if (name === 'mood-form') {
            document.getElementById('mayhenLoveMoodForm').reset();
            document.getElementById('mayhenLoveModalMoodForm').hidden = false;
        }
    }

    openEventModal(evObj) {
        this.closeAllModals();
        document.getElementById('mayhenLoveModalBackdrop').hidden = false;
        const form = document.getElementById('mayhenLoveEventForm');
        const delBtn = document.getElementById('mayhenLoveDeleteEventBtn');
        const titleEl = document.getElementById('mayhenLoveEventFormTitle');

        form.reset();
        if (evObj) {
            form.elements.event_id.value = evObj.id;
            form.elements.title.value = evObj.title || '';
            form.elements.event_date.value = evObj.event_date || '';
            form.elements.theme_tone.value = evObj.theme_tone || 'blush';
            form.elements.is_recurring.checked = Boolean(evObj.is_recurring);
            form.elements.note.value = evObj.note || '';
            delBtn.hidden = false;
            titleEl.textContent = 'Chỉnh sửa sự kiện đếm ngược';
        } else {
            form.elements.event_id.value = '';
            form.elements.event_date.value = new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10);
            delBtn.hidden = true;
            titleEl.textContent = 'Thêm sự kiện đếm ngược';
        }
        document.getElementById('mayhenLoveModalEventForm').hidden = false;
    }

    openMemoryDetailModal(memoryId) {
        const m = (this.state.memories || []).find((item) => Number(item.id) === Number(memoryId));
        if (!m) return;

        this.closeAllModals();
        document.getElementById('mayhenLoveModalBackdrop').hidden = false;
        const modal = document.getElementById('mayhenLoveModalMemoryDetail');
        const body = document.getElementById('mayhenLoveMemDetailBody');

        const commentsHtml = (m.comments || []).map((cm) => `
            <div class="mayhen_love_comment_item">
                <div class="mayhen_love_comment_item_head">
                    <strong>${escapeHtml(cm.author)}</strong>
                    <span>${escapeHtml(cm.created_at || '')}</span>
                </div>
                <div>${escapeHtml(cm.text)}</div>
            </div>
        `).join('');

        body.innerHTML = `
            ${m.photo_url ? `<img src="${escapeHtml(m.photo_url)}" alt="${escapeHtml(m.title)}" class="mayhen_love_mem_detail_img">` : ''}
            <div class="mayhen_love_mem_detail_meta">
                <span>${escapeHtml(m.memory_date_display)}</span>
                <span>&bull;</span>
                <span>${escapeHtml(m.category_label)}</span>
                ${(m.hashtags || []).map((t) => `<span class="mayhen_love_hashtag">${escapeHtml(t)}</span>`).join('')}
            </div>
            <h2 class="mayhen_love_mem_detail_title">${escapeHtml(m.title)}</h2>
            <p class="mayhen_love_mem_detail_content">${escapeHtml(m.content)}</p>
            <div class="mayhen_love_mem_detail_bar">
                <button type="button" class="mayhen_love_like_btn ${m.liked_by_me ? 'is-liked' : ''}" id="mayhenLoveDetailLikeBtn">
                    ${m.liked_by_me ? SVG_ICONS.heartFilled : SVG_ICONS.heart}
                    <span>${m.likes_count || 0} yêu thích</span>
                </button>
                <div class="mayhen_love_form_actions_group">
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost mayhen_love_btn--sm" id="mayhenLoveDetailEditBtn">Chỉnh sửa</button>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--danger-text mayhen_love_btn--sm" id="mayhenLoveDetailDeleteBtn">Xóa</button>
                </div>
            </div>
            <div class="mayhen_love_comments_box">
                ${commentsHtml || '<p class="mayhen_love_muted_note">Chưa có ghi chú nào. Viết vài lời nhắn nhỏ dưới kỷ niệm này nhé!</p>'}
                <form class="mayhen_love_comment_form" id="mayhenLoveDetailCommentForm">
                    <input type="text" name="text" maxlength="300" required placeholder="Viết ghi chú nhỏ cho nhau...">
                    <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--sm">Gửi</button>
                </form>
            </div>
        `;

        document.getElementById('mayhenLoveDetailLikeBtn')?.addEventListener('click', async () => {
            await this.handleToggleMemoryLike(m.id);
            this.openMemoryDetailModal(m.id);
        });

        document.getElementById('mayhenLoveDetailEditBtn')?.addEventListener('click', () => {
            this.openModal('memory-form');
            const form = document.getElementById('mayhenLoveMemoryForm');
            form.elements.memory_id.value = m.id;
            form.elements.title.value = m.title;
            form.elements.memory_date.value = m.memory_date;
            form.elements.category.value = m.category;
            form.elements.hashtags.value = (m.hashtags || []).join(' ');
            form.elements.content.value = m.content;
            form.elements.photo_url.value = m.photo_url || '';
            setFormPreviewImage('mayhenLoveMemPreviewImg', 'mayhenLoveMemPreviewEmpty', m.photo_url || '');
            document.getElementById('mayhenLoveMemoryFormTitle').textContent = 'Chỉnh sửa kỷ niệm';
        });

        document.getElementById('mayhenLoveDetailDeleteBtn')?.addEventListener('click', () => {
            this.handleDeleteMemory(m.id);
        });

        document.getElementById('mayhenLoveDetailCommentForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const text = ev.target.elements.text.value.trim();
            if (!text) return;
            await this.handleAddMemoryComment(m.id, text);
            this.openMemoryDetailModal(m.id);
        });

        modal.hidden = false;
    }

    closeAllModals() {
        document.getElementById('mayhenLoveModalBackdrop').hidden = true;
        document.querySelectorAll('.mayhen_love_modal').forEach((m) => { m.hidden = true; });
    }

    openLightbox(src, caption, replaceTarget = null) {
        if (!src) return;
        this.activeLightboxReplace = replaceTarget;
        document.getElementById('mayhenLoveLightboxImg').src = src;
        document.getElementById('mayhenLoveLightboxCaption').textContent = caption || '';
        document.getElementById('mayhenLoveLightboxReplaceBtn').hidden = !replaceTarget;
        document.getElementById('mayhenLoveLightbox').hidden = false;
    }

    closeLightbox() {
        document.getElementById('mayhenLoveLightbox').hidden = true;
        this.activeLightboxReplace = null;
    }

    closePopoverAndDropdown() {
        const p = document.getElementById('mayhenLoveStatusPopover');
        if (p) p.hidden = true;
        const d = document.getElementById('mayhenLoveNotifDropdown');
        if (d) d.hidden = true;
    }

    toggleNotificationsDropdown() {
        const dd = document.getElementById('mayhenLoveNotifDropdown');
        if (!dd) return;
        dd.hidden = !dd.hidden;
    }

    triggerHiddenUpload(target) {
        this.activeUploadTarget = target;
        document.getElementById('mayhenLoveHiddenFileInput')?.click();
    }

    /* ----------------------------------------------------------------------
       ACTION HANDLERS (REAL DB API + SETUP)
    ---------------------------------------------------------------------- */
    async handleSubmitSetup(ev) {
        ev.preventDefault();
        const form = ev.target;
        const submitBtn = document.getElementById('mayhenLoveSetupSubmitBtn');
        const payload = {
            partner_one_name: form.elements.partner_one_name.value.trim(),
            partner_two_name: form.elements.partner_two_name.value.trim(),
            start_date: form.elements.start_date.value,
            partner_email: form.elements.partner_email.value.trim() || null,
        };

        if (!payload.partner_one_name || !payload.partner_two_name || !payload.start_date) {
            this.toast('Vui lòng điền tên hai bạn và ngày bắt đầu yêu.', true);
            return;
        }

        if (submitBtn) submitBtn.disabled = true;
        try {
            const data = await this.apiRequest(this.endpoints.setup, 'POST', payload);
            this.renderAll();
            this.toast(data.mail_warning || data.message || 'Đã khởi tạo trang Đếm Ngày Yêu của hai bạn!', false, true);
            if (data.invite_url && data.mail_warning) {
                this.switchView('settings');
                document.getElementById('mayhenLovePairingSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } catch (err) {
            this.toast(err.message, true);
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    }

    async handleDismissChecklist() {
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.settings, 'POST', { onboarding_dismissed: true });
            } else {
                this.state.onboarding_dismissed = true;
            }
            this.renderChecklist();
        } catch {
            const card = document.getElementById('mayhenLoveChecklistCard');
            if (card) card.hidden = true;
        }
    }

    async handleQuickUploadCompleted(target, file) {
        try {
            const url = await this.uploadImageFile(file);
            if (!url) return;

            if (target.type === 'couple_field') {
                if (this.state.is_authenticated) {
                    await this.apiRequest(this.endpoints.settings, 'POST', { [target.field]: url });
                } else {
                    if (target.field === 'partner_one_avatar') this.state.couple.partner_one.avatar = url;
                    else if (target.field === 'partner_two_avatar') this.state.couple.partner_two.avatar = url;
                    else this.state.couple[target.field] = url;
                    this.saveDemoToStorage();
                }
                this.renderAll();
                this.toast('Đã cập nhật ảnh mới!');
                return;
            }

            if (target.type === 'milestone_photo') {
                if (this.state.is_authenticated) {
                    await this.apiRequest(this.endpoints.settings, 'POST', { milestone_key: target.key, milestone_photo_url: url });
                } else {
                    (this.state.milestones.past || []).forEach((m) => { if (m.key === target.key) m.photo_url = url; });
                    this.saveDemoToStorage();
                }
                this.renderAll();
                this.toast('Đã gắn ảnh kỷ niệm cho cột mốc!');
                return;
            }

            if (target.type === 'wish_photo') {
                if (this.state.is_authenticated) {
                    await this.apiRequest(`${this.endpoints.wishes_base}/${target.wishId}`, 'POST', { photo_url: url });
                } else {
                    const w = this.state.wishes.find((item) => Number(item.id) === Number(target.wishId));
                    if (w) w.photo_url = url;
                    this.saveDemoToStorage();
                }
                this.renderAll();
                this.toast('Đã gắn ảnh hoàn thành điều ước!');
            }
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleInvitePartner(ev) {
        ev.preventDefault();
        const form = ev.target;
        const email = form.elements.email.value.trim();
        const partnerName = form.elements.partner_name.value.trim();
        if (!email) return;

        try {
            const data = await this.apiRequest(this.endpoints.invite, 'POST', { email, partner_name: partnerName });
            this.renderAll();
            this.toast(data.mail_warning || data.message || 'Đã gửi lời mời ghép đôi!', false, true);
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleAcceptIncomingInvite() {
        const token = this.state.incoming_invite?.token;
        if (!token) return;
        try {
            const data = await this.apiRequest(this.endpoints.accept, 'POST', { token });
            this.renderAll();
            this.toast(data.message || 'Ghép đôi thành công!', false, true);
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleCancelInvite() {
        if (!window.confirm('Thu hồi lời mời ghép đôi đang chờ này?')) return;
        try {
            const data = await this.apiRequest(this.endpoints.cancel_invite, 'POST', {});
            this.renderAll();
            this.toast(data.message || 'Đã thu hồi lời mời.');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleUnpair() {
        if (!window.confirm('Bạn có chắc muốn hủy liên kết ghép đôi không? Sau khi hủy, cả hai email sẽ được giải phóng và không còn đồng bộ chung.')) return;
        try {
            const data = await this.apiRequest(this.endpoints.unpair, 'POST', {});
            this.renderAll();
            this.toast(data.message || 'Đã hủy ghép đôi.');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleUpdateStatus(statusText) {
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.status, 'POST', { status: statusText });
            } else {
                this.state.couple.partner_one.status = statusText;
                this.saveDemoToStorage();
            }
            this.renderAll();
            this.toast('Đã cập nhật trạng thái cảm xúc.');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleSubmitLoveNote(ev) {
        ev.preventDefault();
        const form = ev.target;
        const message = form.elements.message.value.trim();
        const author = form.elements.author.value.trim();
        if (!message) return;

        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.note, 'POST', { message, author, type: 'note' });
            } else {
                this.state.couple.love_note_content = message;
                this.state.couple.love_note_author = author || `Thương nhiều - ${this.state.couple.partner_one.name}`;
                this.state.notifications.unshift({
                    id: Date.now(),
                    sender_name: this.state.couple.partner_one.name,
                    type: 'note',
                    message,
                    is_read: false,
                    created_at_human: 'Vừa xong',
                });
                this.state.unread_notifications_count = (this.state.unread_notifications_count || 0) + 1;
                this.saveDemoToStorage();
            }
            this.closeAllModals();
            this.renderAll();
            this.toast('Đã gửi yêu thương tới nửa kia!', false, true);
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleSubmitTodayMoment(ev) {
        ev.preventDefault();
        const form = ev.target;
        const caption = form.elements.today_moment_caption.value.trim();
        const photoUrl = form.elements.today_moment_photo_url.value.trim();
        if (!caption) return;

        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.settings, 'POST', {
                    today_moment_caption: caption,
                    today_moment_photo_url: photoUrl,
                });
            } else {
                this.state.couple.today_moment_caption = caption;
                if (photoUrl) this.state.couple.today_moment_photo_url = photoUrl;
                this.saveDemoToStorage();
            }
            this.closeAllModals();
            this.renderAll();
            this.toast('Đã cập nhật Khoảnh khắc hôm nay!');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleSubmitMemory(ev) {
        ev.preventDefault();
        const form = ev.target;
        const id = form.elements.memory_id.value.trim();
        const payload = {
            title: form.elements.title.value.trim(),
            memory_date: form.elements.memory_date.value,
            category: form.elements.category.value,
            hashtags: form.elements.hashtags.value.trim(),
            content: form.elements.content.value.trim(),
            photo_url: form.elements.photo_url.value.trim() || null,
        };

        try {
            if (this.state.is_authenticated) {
                if (id) {
                    await this.apiRequest(`${this.endpoints.memories_base}/${id}`, 'PUT', payload);
                } else {
                    await this.apiRequest(this.endpoints.memories_store, 'POST', payload);
                }
            } else {
                const tags = payload.hashtags
                    .split(/[\s,;]+/)
                    .map((t) => t.replace(/^#+/, '').trim())
                    .filter(Boolean)
                    .slice(0, 5)
                    .map((t) => `#${t}`);
                const catMap = { trip: 'Chuyến đi', date: 'Hẹn hò', milestone: 'Cột mốc' };

                if (id) {
                    const idx = this.state.memories.findIndex((m) => String(m.id) === String(id));
                    if (idx !== -1) {
                        this.state.memories[idx] = {
                            ...this.state.memories[idx],
                            ...payload,
                            memory_date_display: formatDateDots(payload.memory_date),
                            category_label: catMap[payload.category] || 'Hẹn hò',
                            hashtags: tags,
                        };
                    }
                } else {
                    this.state.memories.unshift({
                        id: Date.now(),
                        ...payload,
                        memory_date_display: formatDateDots(payload.memory_date),
                        category_label: catMap[payload.category] || 'Hẹn hò',
                        hashtags: tags,
                        likes_count: 1,
                        liked_by_me: true,
                        comments: [],
                        polaroid: true,
                    });
                }
                this.saveDemoToStorage();
            }

            this.closeAllModals();
            this.renderAll();
            this.toast(id ? 'Đã cập nhật kỷ niệm!' : 'Đã lưu kỷ niệm mới vào Nhật ký yêu thương!', false, !id);
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleDeleteMemory(memoryId) {
        if (!window.confirm('Bạn có chắc muốn xóa kỷ niệm này khỏi Nhật ký không?')) return;
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(`${this.endpoints.memories_base}/${memoryId}`, 'DELETE');
            } else {
                this.state.memories = this.state.memories.filter((m) => Number(m.id) !== Number(memoryId));
                this.saveDemoToStorage();
            }
            this.closeAllModals();
            this.renderAll();
            this.toast('Đã xóa kỷ niệm.');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleToggleMemoryLike(memoryId) {
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(`${this.endpoints.memories_base}/${memoryId}/thich`, 'POST');
            } else {
                const m = this.state.memories.find((item) => Number(item.id) === Number(memoryId));
                if (m) {
                    m.liked_by_me = !m.liked_by_me;
                    m.likes_count = Math.max(0, (m.likes_count || 0) + (m.liked_by_me ? 1 : -1));
                }
                this.saveDemoToStorage();
            }
            this.renderMemories();
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleAddMemoryComment(memoryId, text) {
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(`${this.endpoints.memories_base}/${memoryId}/binh-luan`, 'POST', { text });
            } else {
                const m = this.state.memories.find((item) => Number(item.id) === Number(memoryId));
                if (m) {
                    m.comments = m.comments || [];
                    m.comments.push({
                        id: String(Date.now()),
                        author: this.state.couple.partner_one.name,
                        text,
                        created_at: formatDateDots(new Date().toISOString().slice(0, 10)),
                    });
                }
                this.saveDemoToStorage();
            }
            this.renderMemories();
            this.toast('Đã thêm ghi chú!');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleSubmitEvent(ev) {
        ev.preventDefault();
        const form = ev.target;
        const id = form.elements.event_id.value.trim();
        const payload = {
            title: form.elements.title.value.trim(),
            event_date: form.elements.event_date.value,
            theme_tone: form.elements.theme_tone.value,
            is_recurring: form.elements.is_recurring.checked,
            note: form.elements.note.value.trim(),
        };

        try {
            if (this.state.is_authenticated) {
                if (id) {
                    await this.apiRequest(`${this.endpoints.events_base}/${id}`, 'PUT', payload);
                } else {
                    await this.apiRequest(this.endpoints.events_store, 'POST', payload);
                }
            } else {
                if (id) {
                    const idx = this.state.events.findIndex((item) => String(item.id) === String(id));
                    if (idx !== -1) this.state.events[idx] = { ...this.state.events[idx], ...payload };
                } else {
                    this.state.events.push({ id: Date.now(), ...payload });
                }
                this.saveDemoToStorage();
            }

            this.closeAllModals();
            this.renderAll();
            this.toast(id ? 'Đã cập nhật sự kiện.' : 'Đã thêm sự kiện đếm ngược mới!');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleDeleteActiveEvent() {
        const id = document.getElementById('mayhenLoveEventForm')?.elements.event_id.value.trim();
        if (!id || !window.confirm('Xóa sự kiện đếm ngược này?')) return;
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(`${this.endpoints.events_base}/${id}`, 'DELETE');
            } else {
                this.state.events = this.state.events.filter((item) => String(item.id) !== String(id));
                this.saveDemoToStorage();
            }
            this.closeAllModals();
            this.renderAll();
            this.toast('Đã xóa sự kiện.');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleSubmitWish(ev) {
        ev.preventDefault();
        const form = ev.target;
        const payload = {
            title: form.elements.title.value.trim(),
            plan_note: form.elements.plan_note.value.trim() || 'Đang lên kế hoạch',
        };
        if (!payload.title) return;

        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.wishes_store, 'POST', payload);
            } else {
                this.state.wishes.push({
                    id: Date.now(),
                    ...payload,
                    is_completed: false,
                    completed_at: null,
                    completed_at_display: null,
                    photo_url: null,
                    sort_order: this.state.wishes.length + 1,
                });
                this.saveDemoToStorage();
            }
            this.closeAllModals();
            this.renderAll();
            this.toast('Đã thêm điều ước vào Sổ ước nguyện!');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleToggleWish(wishId) {
        const wish = this.state.wishes.find((w) => Number(w.id) === Number(wishId));
        if (!wish) return;
        const nextVal = !wish.is_completed;

        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(`${this.endpoints.wishes_base}/${wishId}`, 'POST', { is_completed: nextVal });
            } else {
                wish.is_completed = nextVal;
                const todayIso = new Date().toISOString().slice(0, 10);
                wish.completed_at = nextVal ? todayIso : null;
                wish.completed_at_display = nextVal ? formatDateDots(todayIso) : null;
                this.saveDemoToStorage();
            }
            this.renderAll();
            if (nextVal) {
                this.toast('Chúc mừng hai bạn đã hoàn thành một điều ước! Bấm biểu tượng máy ảnh để gắn ảnh kỷ niệm nhé.', false, true);
            }
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleDeleteWish(wishId) {
        if (!window.confirm('Xóa điều ước này khỏi Sổ ước nguyện?')) return;
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(`${this.endpoints.wishes_base}/${wishId}`, 'DELETE');
            } else {
                this.state.wishes = this.state.wishes.filter((w) => Number(w.id) !== Number(wishId));
                this.saveDemoToStorage();
            }
            this.renderAll();
            this.toast('Đã xóa điều ước.');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleSubmitMood(ev) {
        ev.preventDefault();
        const note = ev.target.elements.note.value.trim();
        const payload = {
            score: this.selectedMoodScore,
            mood_label: this.selectedMoodLabel,
            note,
        };

        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.moods_store, 'POST', payload);
            } else {
                const last = this.state.moods[this.state.moods.length - 1];
                if (last) {
                    last.p1_score = payload.score;
                    last.p1_label = payload.mood_label;
                }
                this.saveDemoToStorage();
            }
            this.closeAllModals();
            this.renderMoodCharts();
            this.toast(`Đã ghi tâm trạng hôm nay: ${payload.mood_label}`, false, true);
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleSaveProfileForm(ev) {
        ev.preventDefault();
        const f = ev.target.elements;
        const payload = {
            partner_one_name: f.partner_one_name.value.trim(),
            partner_one_nickname: f.partner_one_nickname.value.trim(),
            partner_one_birthday: f.partner_one_birthday.value || null,
            partner_two_name: f.partner_two_name.value.trim(),
            partner_two_nickname: f.partner_two_nickname.value.trim(),
            partner_two_birthday: f.partner_two_birthday.value || null,
            start_date: f.start_date.value,
        };

        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.settings, 'POST', payload);
            } else {
                this.state.couple.partner_one.name = payload.partner_one_name;
                this.state.couple.partner_one.nickname = payload.partner_one_nickname;
                this.state.couple.partner_one.birthday = payload.partner_one_birthday || '';
                this.state.couple.partner_two.name = payload.partner_two_name;
                this.state.couple.partner_two.nickname = payload.partner_two_nickname;
                this.state.couple.partner_two.birthday = payload.partner_two_birthday || '';
                this.state.couple.start_date = payload.start_date;
                this.saveDemoToStorage();
            }
            this.renderAll();
            this.toast('Đã lưu hồ sơ cặp đôi và tự tính lại toàn bộ cột mốc!');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleSaveHomeContentForm(ev) {
        ev.preventDefault();
        const f = ev.target.elements;
        const statusKey = this.state.couple.current_slot === 2 ? 'partner_two_status' : 'partner_one_status';
        const payload = {
            love_note_content: f.love_note_content.value.trim(),
            love_note_author: f.love_note_author.value.trim(),
            [statusKey]: f.active_status_field.value.trim(),
            base_trips_count: parseInt(f.base_trips_count.value, 10) || 0,
            base_photos_count: parseInt(f.base_photos_count.value, 10) || 0,
            base_dates_count: parseInt(f.base_dates_count.value, 10) || 0,
        };

        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.settings, 'POST', payload);
            } else {
                this.state.couple.love_note_content = payload.love_note_content;
                this.state.couple.love_note_author = payload.love_note_author;
                this.state.couple.partner_one.status = f.active_status_field.value.trim();
                this.state.couple.base_trips_count = payload.base_trips_count;
                this.state.couple.base_photos_count = payload.base_photos_count;
                this.state.couple.base_dates_count = payload.base_dates_count;
                this.saveDemoToStorage();
            }
            this.renderAll();
            this.toast('Đã lưu tùy chỉnh nội dung Trang chủ!');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleThemeChange(theme) {
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.settings, 'POST', { accent_theme: theme });
            } else {
                this.state.couple.accent_theme = theme;
                this.saveDemoToStorage();
            }
            this.renderAll();
            this.toast('Đã đổi bảng màu nhấn dịu nhẹ.');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleToggleFloatingHearts(enabled) {
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.settings, 'POST', { floating_hearts_enabled: enabled });
            } else {
                this.state.couple.floating_hearts_enabled = enabled;
                this.saveDemoToStorage();
            }
            this.renderAll();
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleSaveEmailPrefs() {
        const prefs = {};
        document.querySelectorAll('[data-email-pref]').forEach((input) => {
            prefs[input.getAttribute('data-email-pref')] = Boolean(input.checked);
        });
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.settings, 'POST', { email_notifications: prefs });
            } else if (this.state.couple) {
                this.state.couple.email_notifications = prefs;
            }
            this.renderSettingsForms();
            this.toast('Đã lưu tùy chọn thông báo qua Email.');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleResetSample() {
        if (!window.confirm('Xóa toàn bộ kỷ niệm, sự kiện, điều ước, tâm trạng và ảnh đã tải để bắt đầu lại từ trang trắng? (Tên hai bạn, ngày yêu và kết nối 2 email vẫn được giữ nguyên)')) return;
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.reset, 'POST', {});
            } else {
                window.localStorage.removeItem(DEMO_STORAGE_KEY);
                this.state = structuredClone(this.defaultDemoSnapshot);
            }
            this.renderAll();
            this.toast('Đã xóa dữ liệu cũ và làm mới trang Đếm Ngày Yêu sạch sẽ!');
        } catch (err) {
            this.toast(err.message, true);
        }
    }

    async handleMarkNotificationsRead() {
        try {
            if (this.state.is_authenticated) {
                await this.apiRequest(this.endpoints.notifications_read, 'POST', {});
            } else {
                (this.state.notifications || []).forEach((n) => { n.is_read = true; });
                this.state.unread_notifications_count = 0;
                this.saveDemoToStorage();
            }
            this.renderNotifications();
        } catch {
            // Bỏ qua lỗi phụ
        }
    }

    /* ----------------------------------------------------------------------
       MICRO-INTERACTIONS: TOAST & HEART BURST
    ---------------------------------------------------------------------- */
    toast(message, isError = false, withHearts = false) {
        const host = document.getElementById('mayhenLoveToastHost');
        if (!host) return;
        const el = document.createElement('div');
        el.className = `mayhen_love_toast ${isError ? 'is-error' : ''}`;
        el.innerHTML = `<span class="mayhen_love_toast_heart" aria-hidden="true">${isError ? '!' : '&#10084;'}</span><span>${escapeHtml(message)}</span>`;
        host.appendChild(el);

        if (withHearts && !isError) {
            this.spawnHeartBurst();
        }

        window.setTimeout(() => {
            el.style.opacity = '0';
            el.style.transition = 'opacity 0.3s ease';
            window.setTimeout(() => el.remove(), 320);
        }, 3600);
    }

    spawnHeartBurst() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const host = document.getElementById('mayhenLoveBurstHost');
        if (!host) return;
        const baseX = window.innerWidth * 0.5;
        const baseY = window.innerHeight * 0.72;

        for (let i = 0; i < 6; i += 1) {
            const h = document.createElement('span');
            h.className = 'mayhen_love_burst_heart';
            h.innerHTML = '&#10084;';
            h.style.left = `${baseX + (Math.random() - 0.5) * 140}px`;
            h.style.top = `${baseY + (Math.random() - 0.5) * 30}px`;
            h.style.setProperty('--dx', `${Math.round((Math.random() - 0.5) * 90)}px`);
            h.style.setProperty('--dy', `${-Math.round(80 + Math.random() * 80)}px`);
            h.style.animationDelay = `${i * 75}ms`;
            host.appendChild(h);
            window.setTimeout(() => h.remove(), 1600);
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('mayhenLoveApp');
    const bootEl = document.getElementById('mayhenLoveBootstrap');
    if (!root || !bootEl) return;

    try {
        const bootstrap = JSON.parse(bootEl.textContent || '{}');
        if (bootstrap && bootstrap.state) {
            new LoveCounterApp(root, bootstrap);
        }
    } catch (err) {
        console.error('Không thể khởi tạo Đếm Ngày Yêu:', err);
    }
});

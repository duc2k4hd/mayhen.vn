/**
 * Mây Hẹn — "Kết Duyên Giữa Miền Thiên Thạch" (ket-duyen-giua-mien-thien-thach)
 * Vanilla JS ES Module: cổng cửa 2 cánh, scroll reveal, đếm ngược, lịch tháng, album 3D + lightbox,
 * hộp quà lì xì, RSVP, sổ lưu bút, sổ ký tên canvas, dock nhạc và đồng bộ Studio (MAYHEN_SYNC_INPUT).
 * Không phụ thuộc thư viện ngoài. Không ghi đè window.__mayhenSyncInput / __mayhenScrollToSection.
 */

const root = document.getElementById('mayhenInvitationRoot');

if (root) {
    init(root);
}

function init(rootEl) {
    const $ = (sel, scope = document) => scope.querySelector(sel);
    const $$ = (sel, scope = document) => Array.from(scope.querySelectorAll(sel));
    const cls = (name) => `mayhen_invitation_${name}`;

    const isEmbed = rootEl.dataset.isEmbed === 'true';
    const autoOpened = rootEl.dataset.autoOpened === 'true';
    const isPreview = rootEl.dataset.isPreview === 'true';
    const assetBase = rootEl.dataset.assetBase || '';
    const csrfToken = rootEl.dataset.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const pad2 = (n) => String(Math.max(0, Math.floor(n))).padStart(2, '0');
    const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    const audio = $('.mayhen_invitation_audio', rootEl);
    const root_html = document.documentElement;

    /* ------------------------------------------------------------------ *
     * Khóa cuộn khi cổng đang đóng — luôn gỡ ở mọi nhánh                  *
     * ------------------------------------------------------------------ */
    const lockScroll = () => { if (!isEmbed) root_html.classList.add('mayhen_invitation_locked'); };
    const unlockScroll = () => root_html.classList.remove('mayhen_invitation_locked');
    window.addEventListener('error', unlockScroll);
    window.addEventListener('pagehide', unlockScroll);

    /* ------------------------------------------------------------------ *
     * Tên rút gọn (hiển thị ở cổng, bìa, cột trái, lời cảm ơn)            *
     * ------------------------------------------------------------------ */
    const lastWords = (full, n) => {
        const parts = String(full || '').trim().split(/\s+/).filter(Boolean);
        return parts.slice(-n).join(' ') || String(full || '').trim();
    };
    const fullNameEl = (role) => $(`[data-sync-target="${role}_name"]`, rootEl);
    const refreshShortNames = () => {
        ['groom', 'bride'].forEach((role) => {
            const src = fullNameEl(role);
            if (!src) return;
            const full = src.textContent.trim();
            $$(`[data-short-of="${role}"]`, rootEl).forEach((el) => {
                const words = parseInt(el.dataset.shortWords || '1', 10);
                el.textContent = lastWords(full, words);
            });
        });
    };
    ['groom', 'bride'].forEach((role) => {
        const src = fullNameEl(role);
        if (src && 'MutationObserver' in window) {
            new MutationObserver(refreshShortNames).observe(src, { childList: true, characterData: true, subtree: true });
        }
    });

    /* ------------------------------------------------------------------ *
     * Tên cha mẹ: nhãn "Ông Bà" đứng riêng nên bỏ tiền tố Ông/Bà khi Studio đổi tên *
     * ------------------------------------------------------------------ */
    const TITLE_RE = /^(Ông|Bà)\s+/iu;
    const stripParentTitle = (el) => {
        const text = el.textContent;
        if (TITLE_RE.test(text)) el.textContent = text.replace(TITLE_RE, '').trim();
    };
    ['groom_father', 'groom_mother', 'bride_father', 'bride_mother'].forEach((key) => {
        $$(`[data-sync-target="${key}"]`, rootEl).forEach((el) => {
            if ('MutationObserver' in window) new MutationObserver(() => stripParentTitle(el)).observe(el, { childList: true, characterData: true, subtree: true });
        });
    });

    /* ------------------------------------------------------------------ *
     * Scroll reveal                                                       *
     * ------------------------------------------------------------------ */
    const revealEls = $$('.mayhen_invitation_rv', rootEl);
    const revealAll = () => revealEls.forEach((el) => el.classList.add('is-on'));
    if (isEmbed || prefersReduced || !('IntersectionObserver' in window)) {
        revealAll();
    } else {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-on');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });
        revealEls.forEach((el) => io.observe(el));
        // Phần tử đã nằm trong khung nhìn lúc tải trang hiện ngay
        requestAnimationFrame(() => {
            revealEls.forEach((el) => {
                const r = el.getBoundingClientRect();
                if (r.top < window.innerHeight && r.bottom > 0) el.classList.add('is-on');
            });
        });
    }

    /* ------------------------------------------------------------------ *
     * Nhạc nền + dock                                                     *
     * ------------------------------------------------------------------ */
    const musicBtn = $('#mayhenMusicBtn');
    const syncMusicUi = () => {
        const playing = !!audio && !audio.paused;
        if (musicBtn) {
            musicBtn.classList.toggle('is-on', playing);
            musicBtn.setAttribute('aria-pressed', String(playing));
            musicBtn.setAttribute('aria-label', playing ? 'Tắt nhạc nền' : 'Bật nhạc nền');
        }
    };
    const playMusic = () => {
        if (!audio || isEmbed) return;
        const p = audio.play();
        if (p && typeof p.catch === 'function') p.catch(() => { /* trình duyệt chặn autoplay: người dùng bấm nút nhạc sau */ });
    };
    if (audio) {
        ['play', 'pause', 'ended'].forEach((ev) => audio.addEventListener(ev, syncMusicUi));
    }
    musicBtn?.addEventListener('click', () => {
        if (!audio) return;
        if (audio.paused) {
            const p = audio.play();
            if (p && typeof p.catch === 'function') p.catch(() => {});
        } else {
            audio.pause();
        }
        syncMusicUi();
    });

    const topBtn = $('#mayhenTopBtn');
    const topRing = $('#mayhenTopRing');
    const RING_LEN = 163.36;
    let scrollTicking = false;
    const onScroll = () => {
        if (scrollTicking) return;
        scrollTicking = true;
        requestAnimationFrame(() => {
            scrollTicking = false;
            const doc = document.documentElement;
            const max = Math.max(1, doc.scrollHeight - window.innerHeight);
            const ratio = Math.min(1, Math.max(0, window.scrollY / max));
            if (topRing) topRing.style.strokeDashoffset = String(RING_LEN * (1 - ratio));
            const show = window.scrollY > 480;
            topBtn?.classList.toggle('show', show);
            topBtn?.setAttribute('tabindex', show ? '0' : '-1');
        });
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    topBtn?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: prefersReduced ? 'auto' : 'smooth' }));

    /* ------------------------------------------------------------------ *
     * Màn mở thiệp: cửa nhung 2 cánh + sáp vàng (timeline đo từ bản gốc)  *
     * ------------------------------------------------------------------ */
    const gate = $('#mayhenOpeningGate');
    const cover = $('#mayhenCover');
    let gateOpening = false;

    const finishGate = () => {
        if (gate) {
            gate.classList.add('is-done');
            gate.setAttribute('hidden', '');
        }
        unlockScroll();
    };

    const anim = (el, keyframes, opts) => {
        if (!el || typeof el.animate !== 'function') return null;
        return el.animate(keyframes, { fill: 'forwards', ...opts });
    };

    async function openGate() {
        if (!gate || gateOpening) return;
        gateOpening = true;
        const btn = $('#mayhenOpenEnvelopeBtn');
        if (btn) btn.disabled = true;
        gate.classList.add('is-leaving');
        cover?.classList.add('mayhen_invitation_go');
        playMusic();

        const safety = setTimeout(finishGate, 4200);
        try {
            if (prefersReduced) {
                finishGate();
                return;
            }
            const q = (sel) => $$(sel, gate);
            const one = (sel) => $(sel, gate);
            const ease3 = 'cubic-bezier(.65,0,.35,1)';

            anim(one('.mayhen_invitation_seal_breath'), [{ scale: 1 }, { scale: 0.92 }], { duration: 150, easing: 'ease-in' });
            anim(one('.mayhen_invitation_seal_glow'), [{ scale: 0.9, opacity: 0.9 }, { scale: 1.6, opacity: 0 }], { duration: 450 });
            q('.mayhen_invitation_gate_hint, .mayhen_invitation_gate_guest').forEach((el) => anim(el, [{ opacity: 1 }, { opacity: 0 }], { duration: 250 }));
            q('.mayhen_invitation_seal_half').forEach((el, i) => anim(el, [{ transform: 'translateX(0)' }, { transform: `translateX(${i ? 2 : -2}px)` }], { duration: 200, delay: 300 }));

            const slit = one('.mayhen_invitation_slit');
            slit && (slit.style.visibility = 'visible');
            anim(slit, [{ opacity: 0 }, { opacity: 1 }], { duration: 150, delay: 400 });
            anim(slit, [{ boxShadow: '0 0 0 0 rgba(255,214,120,0)' }, { boxShadow: '0 0 40px 14px rgba(255,214,120,.85)' }], { duration: 400, delay: 500 });

            anim(one('.mayhen_invitation_door_l'), [{ transform: 'rotateY(0deg)' }, { transform: 'rotateY(-108deg)' }], { duration: 1800, delay: 500, easing: ease3 });
            anim(one('.mayhen_invitation_door_r'), [{ transform: 'rotateY(0deg)' }, { transform: 'rotateY(108deg)' }], { duration: 1800, delay: 500, easing: ease3 });
            q('.mayhen_invitation_shade').forEach((el) => anim(el, [{ opacity: 0 }, { opacity: 0.55 }], { duration: 1600, delay: 500, easing: 'ease-in' }));
            anim(slit, [{ opacity: 1 }, { opacity: 0 }], { duration: 400, delay: 1000 });

            const bloom = one('.mayhen_invitation_bloom_light');
            bloom && (bloom.style.visibility = 'visible');
            anim(bloom, [{ opacity: 0, scale: 0.4 }, { opacity: 0.8, scale: 1 }], { duration: 250, delay: 900 });
            anim(bloom, [{ opacity: 0.8, scale: 1 }, { opacity: 0, scale: 1.5 }], { duration: 600, delay: 1150 });

            anim(cover, [{ scale: 1.12, filter: 'blur(6px)' }, { scale: 1, filter: 'blur(0px)' }], { duration: 1800, delay: 500, easing: 'cubic-bezier(.215,.61,.355,1)' });

            q('.mayhen_invitation_door').forEach((el) => anim(el, [{ opacity: 1 }, { opacity: 0 }], { duration: 450, delay: 2300 }));

            await wait(2800);
            finishGate();
            cover?.getAnimations?.().forEach((a) => { try { a.cancel(); } catch (e) { /* bỏ qua */ } });
        } catch (e) {
            finishGate();
        } finally {
            clearTimeout(safety);
            unlockScroll();
        }
    }

    if (gate && !autoOpened) {
        lockScroll();
        $('#mayhenOpenEnvelopeBtn')?.addEventListener('click', openGate);
    } else {
        unlockScroll();
    }

    /* ------------------------------------------------------------------ *
     * Đếm ngược (Asia/Ho_Chi_Minh)                                        *
     * ------------------------------------------------------------------ */
    const VN_OFFSET_H = 7;
    let countdownTimer = null;
    const parseTarget = (input) => {
        const defaultTime = rootEl.dataset.targetTime || '18:00';
        if (input instanceof Date) {
            if (Number.isNaN(input.getTime())) return null;
            // Studio dựng Date theo giờ máy từ ngày/giờ nhập tay: coi các thành phần đó là giờ Việt Nam.
            return Date.UTC(input.getFullYear(), input.getMonth(), input.getDate(), input.getHours() - VN_OFFSET_H, input.getMinutes());
        }
        const s = String(input || '').trim();
        if (!s) return null;
        let m;
        if ((m = s.match(/^(\d{4})-(\d{2})-(\d{2})$/))) {
            const [h, mi] = defaultTime.split(':').map((v) => parseInt(v, 10) || 0);
            return Date.UTC(+m[1], +m[2] - 1, +m[3], h - VN_OFFSET_H, mi);
        }
        if ((m = s.match(/^(\d{1,2})[./](\d{1,2})[./](\d{4})$/))) {
            const [h, mi] = defaultTime.split(':').map((v) => parseInt(v, 10) || 0);
            return Date.UTC(+m[3], +m[2] - 1, +m[1], h - VN_OFFSET_H, mi);
        }
        const t = Date.parse(s);
        return Number.isNaN(t) ? null : t;
    };
    window.updateMayhenCountdown = function (targetDate) {
        const target = parseTarget(targetDate);
        if (countdownTimer) { clearInterval(countdownTimer); countdownTimer = null; }
        if (target === null) return;
        const tick = () => {
            const diff = Math.max(0, Math.floor((target - Date.now()) / 1000));
            const values = { day: Math.floor(diff / 86400), hour: Math.floor((diff % 86400) / 3600), min: Math.floor((diff % 3600) / 60), sec: diff % 60 };
            Object.entries(values).forEach(([key, val]) => {
                $$(`.mayhen_invitation_cd_${key}, [data-sync-target="countdown_${key}"]`, rootEl).forEach((el) => { el.textContent = pad2(val); });
            });
        };
        tick();
        countdownTimer = setInterval(tick, 1000);
    };
    const cdBox = $('[data-countdown]', rootEl);
    if (cdBox) window.updateMayhenCountdown(cdBox.getAttribute('data-countdown'));

    /* ------------------------------------------------------------------ *
     * Lịch tháng (thứ Hai đầu tuần, xử lý năm nhuận)                      *
     * ------------------------------------------------------------------ */
    const isLeap = (y) => (y % 4 === 0 && y % 100 !== 0) || y % 400 === 0;
    const daysIn = (y, m) => [31, isLeap(y) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][m - 1];
    const parseDateParts = (input) => {
        if (input instanceof Date && !Number.isNaN(input.getTime())) {
            return { y: input.getFullYear(), m: input.getMonth() + 1, d: input.getDate() };
        }
        const s = String(input || '').trim();
        let m;
        if ((m = s.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/))) return { y: +m[1], m: +m[2], d: +m[3] };
        if ((m = s.match(/^(\d{1,2})[./](\d{1,2})[./](\d{4})$/))) return { y: +m[3], m: +m[2], d: +m[1] };
        const t = new Date(s);
        return Number.isNaN(t.getTime()) ? null : { y: t.getFullYear(), m: t.getMonth() + 1, d: t.getDate() };
    };
    window.renderMayhenWeddingCalendar = function (targetDate) {
        const grid = $('.mayhen_invitation_cal_grid', rootEl);
        const parts = parseDateParts(targetDate);
        if (!grid || !parts) return;
        const { y, m, d } = parts;
        const total = daysIn(y, m);
        const lead = (new Date(y, m - 1, 1).getDay() + 6) % 7;
        grid.textContent = '';
        ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'].forEach((label) => {
            const span = document.createElement('span');
            span.className = cls('cal_wd');
            span.textContent = label;
            grid.appendChild(span);
        });
        const blank = () => {
            const span = document.createElement('span');
            span.appendChild(document.createElement('b'));
            grid.appendChild(span);
        };
        for (let i = 0; i < lead; i++) blank();
        for (let day = 1; day <= total; day++) {
            const span = document.createElement('span');
            span.className = cls('calendar_day');
            if (day === d) {
                span.className += ` ${cls('cal_on')} ${cls('selected')} ${cls('calendar_selected_day')}`;
                const heart = document.createElement('img');
                heart.src = `${assetBase}/images/hy-tim.webp`;
                heart.alt = '';
                heart.width = 240;
                heart.height = 239;
                heart.setAttribute('aria-hidden', 'true');
                heart.className = cls('cal_heart');
                span.appendChild(heart);
            }
            const b = document.createElement('b');
            b.textContent = String(day);
            span.appendChild(b);
            grid.appendChild(span);
        }
        const tail = (7 - ((lead + total) % 7)) % 7;
        for (let i = 0; i < tail; i++) blank();
        grid.setAttribute('aria-label', `Lịch tháng ${m} năm ${y}, ngày cưới ${d}`);
        grid.dataset.date = `${y}-${pad2(m)}-${pad2(d)}`;

        const head = $('.mayhen_invitation_cal_head', rootEl);
        if (head) {
            head.textContent = '';
            head.append('Tháng ');
            const sm = document.createElement('span');
            sm.setAttribute('data-sync-target', 'wedding_month');
            sm.textContent = pad2(m);
            const sy = document.createElement('span');
            sy.setAttribute('data-sync-target', 'wedding_year');
            sy.textContent = String(y);
            head.append(sm, ' / ', sy);
        }
    };

    /* Liên kết Google Calendar luôn theo dữ liệu hiện tại */
    const calState = {
        date: rootEl.dataset.weddingDate || '',
        time: ($('[data-sync-target="party_time"]', rootEl)?.textContent || '18:00').trim(),
        venue: ($('[data-sync-target="party_venue"]', rootEl)?.textContent || '').trim(),
        address: ($('[data-sync-target="event_party_address"]', rootEl)?.textContent || '').trim(),
    };
    const refreshCalendarLink = () => {
        const link = $('#mayhenGoogleCalendarLink', rootEl);
        const parts = parseDateParts(calState.date);
        if (!link || !parts) return;
        const [h, mi] = String(calState.time).split(':').map((v) => parseInt(v, 10));
        const startH = Number.isFinite(h) ? h : 18;
        const startM = Number.isFinite(mi) ? mi : 0;
        const fmt = (y, mo, da, hh, mm) => `${y}${pad2(mo)}${pad2(da)}T${pad2(hh)}${pad2(mm)}00`;
        const start = new Date(Date.UTC(parts.y, parts.m - 1, parts.d, startH, startM));
        const end = new Date(start.getTime() + 3 * 3600 * 1000);
        const f = (dt) => fmt(dt.getUTCFullYear(), dt.getUTCMonth() + 1, dt.getUTCDate(), dt.getUTCHours(), dt.getUTCMinutes());
        const names = $$('[data-short-of]', rootEl);
        const groom = names.find((el) => el.dataset.shortOf === 'groom')?.textContent.trim() || '';
        const bride = names.find((el) => el.dataset.shortOf === 'bride')?.textContent.trim() || '';
        const params = new URLSearchParams({
            action: 'TEMPLATE',
            text: `Đám cưới ${groom} & ${bride}`.trim(),
            dates: `${f(start)}/${f(end)}`,
            ctz: 'Asia/Ho_Chi_Minh',
            location: [calState.venue, calState.address].filter(Boolean).join(', '),
        });
        link.href = `https://calendar.google.com/calendar/render?${params.toString()}`;
    };
    refreshCalendarLink();

    /* ------------------------------------------------------------------ *
     * Album 3D + lightbox                                                 *
     * ------------------------------------------------------------------ */
    const album = $('#mayhenAlbum');
    const lightbox = $('#mayhenLightbox');
    const lbImg = $('#mayhenLightboxImg');
    const lbCount = $('#mayhenLightboxCount');
    let albumItems = [];
    let albumActive = 0;
    let lastAlbumTouch = 0;
    let lightboxIndex = null;
    let lightboxOpener = null;

    const placeAlbum = () => {
        const total = albumItems.length;
        if (!total) return;
        albumItems.forEach((item, i) => {
            let d = i - albumActive;
            if (d > total / 2) d -= total;
            else if (d < -total / 2) d += total;
            const abs = Math.abs(d);
            const hidden = abs > 2;
            item.style.setProperty('--x', `${d * 118}px`);
            item.style.setProperty('--z', `${-110 * abs}px`);
            item.style.setProperty('--ry', `${d > 0 ? -35 : d < 0 ? 35 : 0}deg`);
            item.style.zIndex = String(10 - abs);
            item.style.opacity = String(abs <= 1 ? 1 : abs === 2 ? 0.45 : 0);
            item.style.pointerEvents = hidden ? 'none' : '';
            item.setAttribute('aria-hidden', hidden ? 'true' : 'false');
            item.tabIndex = hidden ? -1 : 0;
            item.setAttribute('aria-label', abs === 0 ? `Mở ảnh ${i + 1}` : `Chuyển tới ảnh ${i + 1}`);
        });
        const count = $('#mayhenAlbumCount');
        if (count) count.textContent = `${albumActive + 1} / ${total}`;
    };
    const albumGo = (delta, fromUser = true) => {
        const total = albumItems.length;
        if (!total) return;
        albumActive = (albumActive + delta + total) % total;
        if (fromUser) lastAlbumTouch = Date.now();
        placeAlbum();
    };
    const itemSrc = (item) => item.dataset.lightboxSrc || item.querySelector('img')?.currentSrc || item.querySelector('img')?.src || '';

    const showLightbox = (index) => {
        if (!lightbox || !lbImg || !albumItems.length) return;
        const total = albumItems.length;
        lightboxIndex = (index + total) % total;
        lbImg.src = itemSrc(albumItems[lightboxIndex]);
        lbImg.alt = `Ảnh cưới ${lightboxIndex + 1}`;
        if (lbCount) lbCount.textContent = `${lightboxIndex + 1} / ${total}`;
    };
    const openLightbox = (index, opener) => {
        if (!lightbox) return;
        lightboxOpener = opener || document.activeElement;
        showLightbox(index);
        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        $('[data-lightbox-close]', lightbox)?.focus();
    };
    const closeLightbox = () => {
        if (!lightbox || lightboxIndex === null) return;
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        albumActive = lightboxIndex;
        placeAlbum();
        lightboxIndex = null;
        lightboxOpener?.focus?.();
    };

    if (album) {
        albumItems = $$('.mayhen_invitation_car_item', album);
        albumItems.forEach((item, i) => {
            item.addEventListener('click', () => {
                lastAlbumTouch = Date.now();
                if (i === albumActive) openLightbox(i, item);
                else { albumActive = i; placeAlbum(); }
            });
        });
        $('.mayhen_invitation_car_prev', album)?.addEventListener('click', () => albumGo(-1));
        $('.mayhen_invitation_car_next', album)?.addEventListener('click', () => albumGo(1));
        album.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') { e.preventDefault(); albumGo(-1); }
            if (e.key === 'ArrowRight') { e.preventDefault(); albumGo(1); }
        });
        // Vuốt ngang trên điện thoại
        let swipeX = null;
        album.addEventListener('pointerdown', (e) => { swipeX = e.clientX; });
        album.addEventListener('pointerup', (e) => {
            if (swipeX === null) return;
            const dx = e.clientX - swipeX;
            swipeX = null;
            if (Math.abs(dx) > 48) albumGo(dx < 0 ? 1 : -1);
        });
        album.addEventListener('pointercancel', () => { swipeX = null; });

        // Tự chuyển ảnh khi album nằm trong khung nhìn và khách không thao tác
        if (!prefersReduced && 'IntersectionObserver' in window) {
            let visible = false;
            new IntersectionObserver((entries) => { visible = entries[0]?.isIntersecting ?? false; }, { threshold: 0.3 }).observe(album);
            setInterval(() => {
                if (visible && !document.hidden && lightboxIndex === null && Date.now() - lastAlbumTouch > 6000) albumGo(1, false);
            }, 3000);
        }
        placeAlbum();
    }
    lightbox?.addEventListener('click', (e) => { if (e.target === lightbox) closeLightbox(); });
    $('[data-lightbox-close]', lightbox || document)?.addEventListener('click', closeLightbox);
    $('[data-lightbox-prev]', lightbox || document)?.addEventListener('click', () => showLightbox(lightboxIndex - 1));
    $('[data-lightbox-next]', lightbox || document)?.addEventListener('click', () => showLightbox(lightboxIndex + 1));

    /* ------------------------------------------------------------------ *
     * Bottom sheet viết lời chúc                                          *
     * ------------------------------------------------------------------ */
    const sheet = $('#mayhenWishSheet');
    let sheetOpener = null;
    const openSheet = () => {
        if (!sheet) return;
        sheetOpener = document.activeElement;
        sheet.classList.add('is-open');
        sheet.setAttribute('aria-hidden', 'false');
        setTimeout(() => ($('#mayhenWishName')?.value ? $('#mayhenWishMessage') : $('#mayhenWishName'))?.focus(), 150);
    };
    const closeSheet = () => {
        if (!sheet) return;
        sheet.classList.remove('is-open');
        sheet.setAttribute('aria-hidden', 'true');
        sheetOpener?.focus?.();
    };
    $('#mayhenWishOpen')?.addEventListener('click', openSheet);
    $$('[data-sheet-close]', sheet || document).forEach((el) => el.addEventListener('click', closeSheet));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (lightboxIndex !== null) closeLightbox();
            else if (sheet?.classList.contains('is-open')) closeSheet();
        } else if (lightboxIndex !== null) {
            if (e.key === 'ArrowLeft') showLightbox(lightboxIndex - 1);
            if (e.key === 'ArrowRight') showLightbox(lightboxIndex + 1);
        }
    });

    /* ------------------------------------------------------------------ *
     * Hộp quà lì xì + sao chép số tài khoản                               *
     * ------------------------------------------------------------------ */
    const giftStage = $('#mayhenGiftStage');
    const giftBtn = $('#mayhenGiftToggle');
    const setGift = (open) => {
        if (!giftStage || !giftBtn) return;
        giftStage.classList.toggle('mayhen_invitation_gift_on', open);
        giftBtn.setAttribute('aria-expanded', String(open));
        $$('.mayhen_invitation_env', giftStage).forEach((fig) => fig.setAttribute('aria-hidden', String(!open)));
        const note = $('.mayhen_invitation_gold_note', rootEl);
        if (note) note.textContent = open ? 'Nhấn để đóng' : 'Nhấn để mở';
    };
    giftBtn?.addEventListener('click', () => setGift(!giftStage.classList.contains('mayhen_invitation_gift_on')));
    if (giftStage) setGift(giftStage.classList.contains('mayhen_invitation_gift_on'));

    const copyText = async (value) => {
        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(value);
                return true;
            }
        } catch (e) { /* thử phương án dự phòng */ }
        try {
            const ta = document.createElement('textarea');
            ta.value = value;
            ta.setAttribute('readonly', '');
            ta.style.cssText = 'position:fixed;left:-9999px;top:0;opacity:0';
            document.body.appendChild(ta);
            ta.select();
            const ok = document.execCommand('copy');
            ta.remove();
            return ok;
        } catch (e) {
            return false;
        }
    };
    $$('[data-copy-account]', rootEl).forEach((btn) => {
        const label = btn.textContent;
        btn.addEventListener('click', async () => {
            const fig = btn.closest('figure');
            const acc = fig?.querySelector('.mayhen_invitation_env_acc')?.textContent.trim() || '';
            if (!acc) return;
            const ok = await copyText(acc);
            btn.textContent = ok ? 'Đã sao chép!' : 'Không sao chép được';
            setTimeout(() => { btn.textContent = label; }, 2000);
        });
    });

    /* ------------------------------------------------------------------ *
     * Gửi biểu mẫu (RSVP / lưu bút / ký tên)                              *
     * ------------------------------------------------------------------ */
    const postJson = async (url, payload) => {
        const res = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });
        let data = {};
        try { data = await res.json(); } catch (e) { data = {}; }
        return { res, data };
    };
    const resultMessage = (data, fallback) => {
        if (data && typeof data.message === 'string' && data.message.trim()) return data.message;
        const first = data?.errors ? Object.values(data.errors).flat()[0] : null;
        return typeof first === 'string' ? first : fallback;
    };
    const setStatus = (el, message, isError = false) => {
        if (!el) return;
        el.textContent = message;
        el.classList.toggle('is-error', isError);
    };

    /* RSVP */
    const rsvpForm = $('#mayhenRsvpForm');
    if (rsvpForm) {
        const status = $('#mayhenRsvpStatus');
        const endpoint = rootEl.dataset.rsvpEndpoint || '';
        const adults = $('#mayhenRsvpAdults');
        const children = $('#mayhenRsvpChildren');
        const counts = $('#mayhenRsvpCounts');
        const radios = $$('input[name="attending_status"]', rsvpForm);
        let isSubmitting = false;
        const currentStatus = () => radios.find((r) => r.checked)?.value || 'attending';
        const syncRadios = () => {
            radios.forEach((r) => r.closest('label')?.classList.toggle('is-on', r.checked));
            const attending = currentStatus() === 'attending';
            if (adults) adults.disabled = !attending;
            if (children) children.disabled = !attending;
            counts?.classList.toggle('is-off', !attending);
        };
        radios.forEach((r) => r.addEventListener('change', syncRadios));
        syncRadios();

        rsvpForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (isSubmitting) return;
            const guestName = ($('#mayhenRsvpName')?.value || '').trim();
            const attendingStatus = currentStatus();
            const adultsCount = attendingStatus === 'attending' ? Math.min(10, Math.max(0, parseInt(adults?.value || '0', 10) || 0)) : 0;
            const childrenCount = attendingStatus === 'attending' ? Math.min(10, Math.max(0, parseInt(children?.value || '0', 10) || 0)) : 0;
            if (!guestName) { setStatus(status, 'Vui lòng nhập họ và tên của bạn.', true); $('#mayhenRsvpName')?.focus(); return; }
            if (attendingStatus === 'attending' && adultsCount + childrenCount < 1) { setStatus(status, 'Vui lòng chọn ít nhất 1 người tham dự.', true); return; }
            if (!endpoint) { setStatus(status, 'Biểu mẫu chưa sẵn sàng nhận phản hồi lúc này.', true); return; }

            const payload = {
                guest_name: guestName,
                attending_status: attendingStatus,
                adults_count: adultsCount,
                children_count: childrenCount,
                wishes: ($('#mayhenRsvpWishes')?.value || '').trim(),
            };
            isSubmitting = true;
            const submit = $('#mayhenRsvpSubmit');
            if (submit) submit.disabled = true;
            setStatus(status, 'Đang gửi xác nhận…');
            try {
                const { res, data } = await postJson(endpoint, payload);
                if (res.ok && data.success === true) {
                    setStatus(status, resultMessage(data, 'Cảm ơn bạn đã xác nhận!'));
                    const wishes = $('#mayhenRsvpWishes');
                    if (wishes) wishes.value = '';
                } else {
                    setStatus(status, resultMessage(data, 'Không gửi được xác nhận. Vui lòng thử lại.'), true);
                }
            } catch (err) {
                setStatus(status, 'Không thể kết nối máy chủ. Vui lòng kiểm tra mạng và thử lại.', true);
            } finally {
                isSubmitting = false;
                if (submit) submit.disabled = false;
            }
        });
    }

    /* Lưu bút */
    const wishForm = $('#mayhenWishForm');
    if (wishForm) {
        const status = $('#mayhenWishStatus');
        const endpoint = rootEl.dataset.wishesEndpoint || '';
        let isSubmitting = false;
        const prependWish = (name, message) => {
            const list = $('#mayhenWishList');
            if (!list) return;
            $$('.mayhen_invitation_wish_empty', list).forEach((el) => el.remove());
            const li = document.createElement('li');
            const p = document.createElement('p');
            p.textContent = message;
            const b = document.createElement('b');
            b.textContent = name;
            li.append(p, b);
            list.prepend(li);
        };
        wishForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (isSubmitting) return;
            const name = ($('#mayhenWishName')?.value || '').trim();
            const message = ($('#mayhenWishMessage')?.value || '').trim();
            if (!name || !message) { setStatus(status, 'Vui lòng nhập tên và lời chúc của bạn.', true); return; }
            if (!endpoint) { setStatus(status, 'Sổ lưu bút chưa sẵn sàng nhận lời chúc lúc này.', true); return; }
            isSubmitting = true;
            const submit = $('#mayhenWishSubmit');
            if (submit) submit.disabled = true;
            setStatus(status, 'Đang gửi lời chúc…');
            try {
                const { res, data } = await postJson(endpoint, { name, message });
                if (res.ok && data.success === true) {
                    setStatus(status, resultMessage(data, 'Cảm ơn lời chúc của bạn!'));
                    prependWish(name, message);
                    const msgEl = $('#mayhenWishMessage');
                    if (msgEl) msgEl.value = '';
                    setTimeout(() => { closeSheet(); setStatus(status, ''); }, 1400);
                } else {
                    setStatus(status, resultMessage(data, 'Không gửi được lời chúc. Vui lòng thử lại.'), true);
                }
            } catch (err) {
                setStatus(status, 'Không thể kết nối máy chủ. Vui lòng kiểm tra mạng và thử lại.', true);
            } finally {
                isSubmitting = false;
                if (submit) submit.disabled = false;
            }
        });
    }

    /* Sổ ký tên canvas */
    const canvas = $('#mayhenSignatureCanvas');
    if (canvas) {
        const box = $('#mayhenSignatureBox');
        const ctx = canvas.getContext('2d');
        const status = $('#mayhenSignatureStatus');
        const endpoint = rootEl.dataset.signatureEndpoint || '';
        const previewBox = $('#mayhenSignaturePreviewBox');
        const previewImg = $('#mayhenSignaturePreviewImg');
        const download = $('#mayhenSignatureDownload');
        const INK = '#3a0a10';
        let strokes = []; // mỗi nét: mảng điểm {x,y,w} theo tọa độ tương đối (0..1)
        let current = null;
        let hasDrawn = false;
        let drawing = false;
        let last = null;
        let isSaving = false;

        const cssSize = () => ({ w: canvas.clientWidth || 300, h: canvas.clientHeight || 170 });
        const redraw = () => {
            const { w, h } = cssSize();
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            const dpr = canvas.width / w;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = INK;
            ctx.fillStyle = INK;
            strokes.forEach((stroke) => {
                if (stroke.length === 1) {
                    ctx.beginPath();
                    ctx.arc(stroke[0].x * w, stroke[0].y * h, stroke[0].w / 2, 0, Math.PI * 2);
                    ctx.fill();
                    return;
                }
                for (let i = 1; i < stroke.length; i++) {
                    ctx.beginPath();
                    ctx.lineWidth = stroke[i].w;
                    ctx.moveTo(stroke[i - 1].x * w, stroke[i - 1].y * h);
                    const mx = ((stroke[i - 1].x + stroke[i].x) / 2) * w;
                    const my = ((stroke[i - 1].y + stroke[i].y) / 2) * h;
                    ctx.quadraticCurveTo(stroke[i - 1].x * w, stroke[i - 1].y * h, mx, my);
                    ctx.lineTo(stroke[i].x * w, stroke[i].y * h);
                    ctx.stroke();
                }
            });
        };
        const resizeCanvas = () => {
            const { w, h } = cssSize();
            const dpr = Math.min(window.devicePixelRatio || 1, 3);
            const nw = Math.round(w * dpr);
            const nh = Math.round(h * dpr);
            if (canvas.width !== nw || canvas.height !== nh) {
                canvas.width = nw;
                canvas.height = nh;
            }
            redraw(); // nét lưu theo tọa độ tương đối nên không mất khi đổi kích thước/xoay màn hình
        };
        resizeCanvas();
        if ('ResizeObserver' in window) new ResizeObserver(resizeCanvas).observe(canvas);
        else window.addEventListener('resize', resizeCanvas);

        const point = (e) => {
            const r = canvas.getBoundingClientRect();
            return { x: (e.clientX - r.left) / r.width, y: (e.clientY - r.top) / r.height, t: performance.now() };
        };
        const widthFor = (a, b) => {
            const r = canvas.getBoundingClientRect();
            const dist = Math.hypot((b.x - a.x) * r.width, (b.y - a.y) * r.height);
            const dt = Math.max(1, b.t - a.t);
            const speed = dist / dt; // px/ms
            return Math.min(3.4, Math.max(1.3, 3.2 - speed * 1.4));
        };
        canvas.addEventListener('pointerdown', (e) => {
            e.preventDefault();
            try { canvas.setPointerCapture?.(e.pointerId); } catch (err) { /* con trỏ không hỗ trợ capture */ }
            drawing = true;
            const p = point(e);
            last = p;
            current = [{ x: p.x, y: p.y, w: 2.4 }];
            strokes.push(current);
            hasDrawn = true;
            box?.classList.add('is-drawn');
            redraw();
        });
        canvas.addEventListener('pointermove', (e) => {
            if (!drawing || !current) return;
            e.preventDefault();
            const p = point(e);
            current.push({ x: p.x, y: p.y, w: widthFor(last, p) });
            last = p;
            redraw();
        });
        const endStroke = (e) => {
            if (!drawing) return;
            drawing = false;
            current = null;
            try { canvas.releasePointerCapture?.(e.pointerId); } catch (err) { /* bỏ qua */ }
        };
        canvas.addEventListener('pointerup', endStroke);
        canvas.addEventListener('pointercancel', endStroke);
        canvas.addEventListener('pointerleave', endStroke);

        const exportPng = () => {
            const off = document.createElement('canvas');
            off.width = canvas.width;
            off.height = canvas.height;
            off.getContext('2d').drawImage(canvas, 0, 0);
            return off.toDataURL('image/png');
        };
        const showPreview = () => {
            const dataUrl = exportPng();
            if (previewImg) previewImg.src = dataUrl;
            if (download) download.href = dataUrl;
            if (previewBox) previewBox.hidden = false;
            return dataUrl;
        };

        $('#mayhenSignatureClear')?.addEventListener('click', () => {
            strokes = [];
            current = null;
            hasDrawn = false;
            box?.classList.remove('is-drawn');
            if (previewBox) previewBox.hidden = true;
            setStatus(status, '');
            redraw();
        });
        $('#mayhenSignaturePreview')?.addEventListener('click', () => {
            if (!hasDrawn) { setStatus(status, 'Hãy ký tên vào khung trước khi xem trước.', true); return; }
            showPreview();
            setStatus(status, '');
        });
        $('#mayhenSignatureSave')?.addEventListener('click', async () => {
            if (isSaving) return;
            const signerName = ($('#mayhenSignatureName')?.value || $('#mayhenRsvpName')?.value || '').trim();
            if (!hasDrawn) { setStatus(status, 'Hãy ký tên vào khung trước khi lưu.', true); return; }
            if (!signerName) { setStatus(status, 'Vui lòng nhập tên người ký.', true); $('#mayhenSignatureName')?.focus(); return; }
            const dataUrl = showPreview();
            if (!endpoint) {
                setStatus(status, 'Chế độ xem thử: Chữ ký đã sẵn sàng tải PNG. Khi bạn tạo và xuất bản thiệp, chữ ký khách mời sẽ được lưu trực tiếp vào Sổ Ký Tên!');
                return;
            }
            isSaving = true;
            const saveBtn = $('#mayhenSignatureSave');
            if (saveBtn) saveBtn.disabled = true;
            setStatus(status, 'Đang lưu chữ ký…');
            try {
                const { res, data } = await postJson(endpoint, { guest_name: signerName, signature_data: dataUrl });
                if (res.ok && (data.success === true || data.success === undefined)) {
                    setStatus(status, resultMessage(data, 'Đã lưu chữ ký của bạn vào Sổ Ký Tên!'));
                } else {
                    setStatus(status, resultMessage(data, 'Không lưu được chữ ký. Vui lòng thử lại.'), true);
                }
            } catch (err) {
                setStatus(status, 'Không thể kết nối máy chủ. Vui lòng kiểm tra mạng và thử lại.', true);
            } finally {
                isSaving = false;
                if (saveBtn) saveBtn.disabled = false;
            }
        });
    }

    /* ------------------------------------------------------------------ *
     * Đồng bộ Studio Editor: MAYHEN_SYNC_INPUT (không ghi đè bridge)      *
     * ------------------------------------------------------------------ */
    const DRESS_NAMES = { '#A3121F': 'Đỏ son', '#D9AD55': 'Vàng kim', '#FBF1E0': 'Kem', '#1E1A1A': 'Đen' };
    const renderDresscode = (value) => {
        const holder = $('.mayhen_invitation_dresscode_swatches', rootEl);
        if (!holder) return;
        const list = (Array.isArray(value) ? value : String(value || '').split(','))
            .map((c) => String(c).trim())
            .filter((c) => /^#[0-9a-fA-F]{3,8}$/.test(c));
        holder.textContent = '';
        list.forEach((hex) => {
            const span = document.createElement('span');
            const label = DRESS_NAMES[hex.toUpperCase()] || hex.toUpperCase();
            span.title = label;
            const dot = document.createElement('i');
            dot.style.background = hex;
            const small = document.createElement('small');
            small.textContent = label;
            span.append(dot, small);
            holder.appendChild(span);
        });
    };
    const toggleBrideCeremony = () => {
        const block = $('#mayhenBrideCeremony');
        if (!block) return;
        const t = ($('[data-sync-target="ceremony_time"]', block)?.textContent || '').trim();
        const a = ($('[data-sync-target="ceremony_address"]', block)?.textContent || '').trim();
        block.hidden = !t && !a;
    };

    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        const msg = event.data;
        if (!msg || typeof msg !== 'object' || msg.type !== 'MAYHEN_SYNC_INPUT') return;
        const key = String(msg.key || '').replace(/^wedding\./, '').replace(/^extra_data\./, '');
        const value = msg.value;

        setTimeout(() => {
            if (key === 'dresscode_colors') renderDresscode(value);
            else if (/^gallery(\.|_|$)/.test(key) || /^album/.test(key)) {
                albumItems.forEach((item) => {
                    const img = item.querySelector('img');
                    if (img?.src) item.dataset.lightboxSrc = img.src;
                });
            } else if (key === 'wedding_date' || key === 'event_party_date') {
                calState.date = String(value || '');
                refreshCalendarLink();
            } else if (key === 'party_time' || key === 'event_party_time') {
                calState.time = String(value || '18:00');
                refreshCalendarLink();
            } else if (key === 'party_venue' || key === 'event_party_venue') {
                calState.venue = String(value || '');
                refreshCalendarLink();
            } else if (key === 'event_party_address' || key === 'party_address') {
                calState.address = String(value || '');
                refreshCalendarLink();
            } else if (key === 'groom_name' || key === 'bride_name') {
                refreshShortNames();
                refreshCalendarLink();
            } else if (key === 'ceremony_time' || key === 'ceremony_address') {
                toggleBrideCeremony();
            }
        }, 0);
    });

    refreshShortNames();
}

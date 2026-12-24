/**
 * Mây Hẹn — Vườn Nhà Nở Đúng Mùa Cưới (Minimalism Nâu)
 * Pure Vanilla ES Module · Zero External Libraries
 */

const root = document.querySelector('.mayhen_invitation_root');
if (root) {
    const isEmbed = root.dataset.isEmbed === 'true' || Boolean(window.__MAYHEN_IS_EMBED);
    const isPreview = root.dataset.isPreview === 'true' || Boolean(window.__MAYHEN_IS_PREVIEW);
    const csrfToken = root.dataset.csrfToken || window.__MAYHEN_CSRF_TOKEN || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let currentDateStr = root.dataset.weddingDate || '2026-12-20';
    let currentTimeStr = root.dataset.targetTime || '18:00';
    let countdownTimer = null;

    /* ----------------------------------------------------------------------
       1. GLOBAL COUNTDOWN & CALENDAR API (Compatible with editor-bridge.blade.php)
       ---------------------------------------------------------------------- */
    function parseWeddingDate(input) {
        if (input instanceof Date && !Number.isNaN(input.getTime())) {
            return { y: input.getFullYear(), m: input.getMonth() + 1, d: input.getDate() };
        }
        const raw = String(input || '').trim();
        const isoMatch = raw.match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
        if (isoMatch) {
            return { y: Number(isoMatch[1]), m: Number(isoMatch[2]), d: Number(isoMatch[3]) };
        }
        const vnMatch = raw.match(/^(\d{1,2})[./-](\d{1,2})[./-](\d{4})$/);
        if (vnMatch) {
            return { y: Number(vnMatch[3]), m: Number(vnMatch[2]), d: Number(vnMatch[1]) };
        }
        return { y: 2026, m: 12, d: 20 };
    }

    function updateGoogleCalendarLink() {
        const calLink = root.querySelector('.mayhen_invitation_add_calendar_btn');
        if (!calLink) return;
        const { y, m, d } = parseWeddingDate(currentDateStr);
        const [hh, mm] = (currentTimeStr.match(/^\d{2}:\d{2}$/) ? currentTimeStr : '18:00').split(':').map(Number);
        const startLocal = new Date(Date.UTC(y, m - 1, d, hh - 7, mm, 0));
        const endLocal = new Date(startLocal.getTime() + 3 * 3600 * 1000);
        const fmt = (dt) => dt.toISOString().replace(/[-:]/g, '').replace(/\.\d{3}Z$/, 'Z');

        const groom = root.querySelector('[data-sync-target="groom_name"]')?.textContent?.trim() || 'Minh Tuấn';
        const bride = root.querySelector('[data-sync-target="bride_name"]')?.textContent?.trim() || 'Thu Hà';
        const ceremony = root.querySelector('[data-sync-target="ceremony_type"]')?.textContent?.trim() || 'Lễ Thành Hôn';
        const venue = root.querySelector('[data-sync-target="party_venue"]')?.textContent?.trim() || '';
        const addr = root.querySelector('[data-sync-target="event_party_address"]')?.textContent?.trim() || '';

        const params = new URLSearchParams({
            action: 'TEMPLATE',
            text: `${ceremony}: ${groom} & ${bride}`,
            dates: `${fmt(startLocal)}/${fmt(endLocal)}`,
            location: `${venue}, ${addr}`.trim(),
        });
        calLink.href = `https://calendar.google.com/calendar/render?${params.toString()}`;
    }

    window.updateMayhenCountdown = function updateMayhenCountdown(targetDate) {
        if (targetDate) {
            const parsed = parseWeddingDate(targetDate);
            currentDateStr = `${parsed.y}-${String(parsed.m).padStart(2, '0')}-${String(parsed.d).padStart(2, '0')}`;
        }
        if (countdownTimer) {
            window.clearInterval(countdownTimer);
        }

        const { y, m, d } = parseWeddingDate(currentDateStr);
        const safeTime = /^\d{2}:\d{2}$/.test(currentTimeStr) ? currentTimeStr : '18:00';
        const targetMs = new Date(`${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}T${safeTime}:00+07:00`).getTime();

        const dayEl = root.querySelector('[data-sync-target="countdown_day"]');
        const hourEl = root.querySelector('[data-sync-target="countdown_hour"]');
        const minEl = root.querySelector('[data-sync-target="countdown_min"]');
        const secEl = root.querySelector('[data-sync-target="countdown_sec"]');

        const tick = () => {
            const diff = Math.max(0, Math.floor((targetMs - Date.now()) / 1000));
            const days = Math.floor(diff / 86400);
            const hours = Math.floor((diff % 86400) / 3600);
            const mins = Math.floor((diff % 3600) / 60);
            const secs = diff % 60;

            if (dayEl) dayEl.textContent = String(days).padStart(2, '0');
            if (hourEl) hourEl.textContent = String(hours).padStart(2, '0');
            if (minEl) minEl.textContent = String(mins).padStart(2, '0');
            if (secEl) secEl.textContent = String(secs).padStart(2, '0');
        };

        tick();
        countdownTimer = window.setInterval(tick, 1000);
        updateGoogleCalendarLink();
    };

    window.renderMayhenWeddingCalendar = function renderMayhenWeddingCalendar(targetDate) {
        const { y, m, d } = parseWeddingDate(targetDate || currentDateStr);
        const titleEl = root.querySelector('[data-sync-target="calendar_month_year"]');
        const bodyEl = root.querySelector('[data-sync-target="wedding_calendar"]');
        if (titleEl) {
            titleEl.textContent = `Tháng ${m} / ${y}`;
        }
        if (!bodyEl) return;

        while (bodyEl.firstChild) bodyEl.removeChild(bodyEl.firstChild);

        const firstDayJs = new Date(y, m - 1, 1).getDay(); // 0=Sun..6=Sat
        const offsetMonday = (firstDayJs + 6) % 7; // Mon=0..Sun=6
        const isLeap = (y % 4 === 0 && y % 100 !== 0) || y % 400 === 0;
        const daysInMonth = [31, isLeap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][m - 1] || 30;

        for (let i = 0; i < offsetMonday; i += 1) {
            const emptyCell = document.createElement('div');
            emptyCell.className = 'mayhen_invitation_calendar_day is-empty';
            bodyEl.appendChild(emptyCell);
        }

        for (let dayNum = 1; dayNum <= daysInMonth; dayNum += 1) {
            const cell = document.createElement('div');
            cell.className = 'mayhen_invitation_calendar_day';
            if (dayNum === d) {
                cell.classList.add('mayhen_invitation_selected', 'mayhen_invitation_calendar_selected_day');
            }
            cell.textContent = String(dayNum);
            bodyEl.appendChild(cell);
        }
    };

    window.updateMayhenCountdown(currentDateStr);
    window.renderMayhenWeddingCalendar(currentDateStr);

    /* ----------------------------------------------------------------------
       2. OPENING SCREEN + AMBIENT LEAVES + AUDIO CONTROL
       ---------------------------------------------------------------------- */
    const openingEl = root.querySelector('.mayhen_invitation_opening');
    const openBtn = root.querySelector('.mayhen_invitation_open_btn');
    const audioEl = root.querySelector('.mayhen_invitation_audio');
    const musicBtn = root.querySelector('.mayhen_invitation_music_btn');

    function updateMusicUi(playing) {
        if (!musicBtn) return;
        musicBtn.classList.toggle('is-playing', playing);
        musicBtn.setAttribute('aria-label', playing ? 'Tạm dừng nhạc' : 'Phát nhạc');
        musicBtn.setAttribute('title', playing ? 'Tạm dừng nhạc' : 'Phát nhạc');
    }

    function playAudioSafely() {
        if (!audioEl || !audioEl.getAttribute('src') || isEmbed) return;
        const p = audioEl.play();
        if (p && typeof p.then === 'function') {
            p.then(() => updateMusicUi(true)).catch(() => updateMusicUi(false));
        }
    }

    musicBtn?.addEventListener('click', () => {
        if (!audioEl) return;
        if (audioEl.paused) {
            playAudioSafely();
        } else {
            audioEl.pause();
            updateMusicUi(false);
        }
    });

    if (openingEl && !isEmbed) {
        document.body.classList.add('mayhen_invitation_body_locked');

        // Spawn gentle falling SVG leaves matching reference palette
        const leavesHost = openingEl.querySelector('.mayhen_invitation_opening_leaves');
        if (leavesHost) {
            const colors = ['#c9a97e', '#b89b78', '#918077', '#d8c2a8'];
            for (let i = 0; i < 12; i += 1) {
                const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('class', 'mayhen_invitation_leaf');
                svg.style.left = `${(i * 8.5 + 3) % 96}%`;
                svg.style.setProperty('--mh-fall-dur', `${20 + (i % 5) * 1.5}s`);
                svg.style.setProperty('--mh-fall-delay', `${(i % 6) * -3.1}s`);
                svg.style.setProperty('--mh-sway', `${i % 2 === 0 ? 34 : -30}px`);
                svg.style.color = colors[i % colors.length];

                const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                path.setAttribute('fill', 'currentColor');
                path.setAttribute('d', 'M17 8C8 10 5.9 16.17 3.82 21.34l1.89.66.95-2.3c.48.17.98.3 1.34.3C19 20 22 3 22 3c-1 2-8 2.25-13 3.25S2 11.5 2 13.5s1.75 3.75 1.75 3.75C7 8 17 8 17 8z');
                svg.appendChild(path);
                leavesHost.appendChild(svg);
            }
        }

        const finishOpening = () => {
            openingEl.classList.add('mayhen_invitation_opening--hidden');
            document.body.classList.remove('mayhen_invitation_body_locked');
        };

        openBtn?.addEventListener('click', () => {
            openingEl.classList.add('mayhen_invitation_opening--opening');
            document.body.classList.remove('mayhen_invitation_body_locked');
            playAudioSafely();
            window.setTimeout(finishOpening, 920);
        });
    } else {
        document.body.classList.remove('mayhen_invitation_body_locked');
    }

    /* ----------------------------------------------------------------------
       3. SCROLL REVEAL (Immediately visible in embed mode or viewport)
       ---------------------------------------------------------------------- */
    const revealEls = Array.from(root.querySelectorAll('.mayhen_invitation_reveal'));
    if (isEmbed || !('IntersectionObserver' in window)) {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    } else {
        const io = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        io.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.08, rootMargin: '0px 0px -24px 0px' }
        );
        revealEls.forEach((el) => io.observe(el));
    }

    /* ----------------------------------------------------------------------
       4. GALLERY LIGHTBOX & EXPAND
       ---------------------------------------------------------------------- */
    const galleryGrid = root.querySelector('.mayhen_invitation_gallery_grid');
    const galleryItems = Array.from(root.querySelectorAll('.mayhen_invitation_gallery_item'));
    const lightbox = document.querySelector('.mayhen_invitation_lightbox');
    const lbImg = lightbox?.querySelector('.mayhen_invitation_lightbox_img');
    const lbClose = lightbox?.querySelector('.mayhen_invitation_lightbox_close');
    const lbPrev = lightbox?.querySelector('.mayhen_invitation_lightbox_prev');
    const lbNext = lightbox?.querySelector('.mayhen_invitation_lightbox_next');
    let lbIndex = 0;

    function openLightbox(idx) {
        if (!lightbox || !lbImg || galleryItems.length === 0) return;
        lbIndex = (idx + galleryItems.length) % galleryItems.length;
        const src = galleryItems[lbIndex].querySelector('img')?.getAttribute('src') || galleryItems[lbIndex].dataset.lightboxSrc || '';
        lbImg.src = src;
        lightbox.classList.add('is-open');
    }

    galleryItems.forEach((item, idx) => {
        const handleOpen = () => {
            if (idx === 3 && galleryGrid && !galleryGrid.classList.contains('is-expanded')) {
                galleryGrid.classList.add('is-expanded');
                return;
            }
            openLightbox(idx);
        };
        item.addEventListener('click', handleOpen);
        item.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handleOpen();
            }
        });
    });

    lbClose?.addEventListener('click', () => lightbox?.classList.remove('is-open'));
    lbPrev?.addEventListener('click', () => openLightbox(lbIndex - 1));
    lbNext?.addEventListener('click', () => openLightbox(lbIndex + 1));
    lightbox?.addEventListener('click', (e) => {
        if (e.target === lightbox) lightbox.classList.remove('is-open');
    });

    /* ----------------------------------------------------------------------
       5. GIFT BOX TOGGLE & COPY STK (Zero alert())
       ---------------------------------------------------------------------- */
    const giftTrigger = root.querySelector('.mayhen_invitation_gift_trigger');
    const giftCards = root.querySelector('.mayhen_invitation_gift_cards');
    giftTrigger?.addEventListener('click', () => {
        const opened = giftCards?.classList.toggle('is-open');
        giftTrigger.setAttribute('aria-expanded', opened ? 'true' : 'false');
    });

    root.querySelectorAll('[data-copy-target]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const key = btn.dataset.copyTarget;
            const stkText = root.querySelector(`[data-sync-target="${key}"]`)?.textContent?.trim() || '';
            if (!stkText) return;

            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(stkText);
                } else {
                    const ta = document.createElement('textarea');
                    ta.value = stkText;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                }
                const oldLabel = btn.textContent;
                btn.textContent = 'Đã sao chép!';
                btn.classList.add('is-copied');
                window.setTimeout(() => {
                    btn.textContent = oldLabel;
                    btn.classList.remove('is-copied');
                }, 2000);
            } catch {
                // Silent clipboard fallback failure
            }
        });
    });

    /* ----------------------------------------------------------------------
       6. ELECTRONIC SIGNATURE CANVAS (Pointer Events + DPR + Resize Buffer)
       ---------------------------------------------------------------------- */
    const canvas = root.querySelector('.mayhen_invitation_signature_canvas');
    const sigNameInput = root.querySelector('#mayhenVnSignerName');
    const sigPreviewWrap = root.querySelector('.mayhen_invitation_signature_preview');
    const sigPreviewImg = sigPreviewWrap?.querySelector('img');
    const sigDownloadLink = sigPreviewWrap?.querySelector('a');
    const sigFeedback = root.querySelector('[data-feedback-for="signature"]');
    let hasDrawn = false;

    function showFeedback(el, msg, isOk) {
        if (!el) return;
        el.textContent = msg;
        el.classList.remove('mayhen_invitation_feedback--ok', 'mayhen_invitation_feedback--err');
        el.classList.add('is-visible', isOk ? 'mayhen_invitation_feedback--ok' : 'mayhen_invitation_feedback--err');
    }

    if (canvas) {
        const ctx = canvas.getContext('2d');
        let drawing = false;
        let lastX = 0;
        let lastY = 0;

        const resizeCanvas = () => {
            const rect = canvas.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return;

            let snapshot = null;
            if (hasDrawn && canvas.width > 0 && canvas.height > 0) {
                snapshot = canvas.toDataURL('image/png');
            }

            const dpr = Math.max(1, window.devicePixelRatio || 1);
            canvas.width = Math.round(rect.width * dpr);
            canvas.height = Math.round(rect.height * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.strokeStyle = '#5e4f47';
            ctx.lineWidth = 2.4;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';

            if (snapshot) {
                const img = new Image();
                img.onload = () => ctx.drawImage(img, 0, 0, rect.width, rect.height);
                img.src = snapshot;
            }
        };

        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);

        const getPos = (e) => {
            const rect = canvas.getBoundingClientRect();
            return { x: e.clientX - rect.left, y: e.clientY - rect.top };
        };

        canvas.addEventListener('pointerdown', (e) => {
            drawing = true;
            hasDrawn = true;
            canvas.setPointerCapture?.(e.pointerId);
            const p = getPos(e);
            lastX = p.x;
            lastY = p.y;
        });

        canvas.addEventListener('pointermove', (e) => {
            if (!drawing) return;
            const p = getPos(e);
            ctx.beginPath();
            ctx.moveTo(lastX, lastY);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            lastX = p.x;
            lastY = p.y;
        });

        const stopDraw = () => {
            drawing = false;
        };
        canvas.addEventListener('pointerup', stopDraw);
        canvas.addEventListener('pointercancel', stopDraw);

        root.querySelector('[data-sig-action="clear"]')?.addEventListener('click', () => {
            const rect = canvas.getBoundingClientRect();
            ctx.clearRect(0, 0, rect.width, rect.height);
            hasDrawn = false;
            sigPreviewWrap?.classList.remove('is-visible');
            if (sigFeedback) sigFeedback.classList.remove('is-visible');
        });

        root.querySelector('[data-sig-action="preview"]')?.addEventListener('click', () => {
            if (!hasDrawn) {
                showFeedback(sigFeedback, 'Vui lòng ký tên vào khung trắng trước khi xem trước.', false);
                return;
            }
            const url = canvas.toDataURL('image/png');
            if (sigPreviewImg) sigPreviewImg.src = url;
            if (sigDownloadLink) sigDownloadLink.href = url;
            sigPreviewWrap?.classList.add('is-visible');
        });

        root.querySelector('[data-sig-action="save"]')?.addEventListener('click', async () => {
            if (!hasDrawn) {
                showFeedback(sigFeedback, 'Vui lòng ký tên của bạn vào khung trước khi lưu.', false);
                return;
            }
            const signerName = (sigNameInput?.value || root.querySelector('.mayhen_invitation_rsvp_name_input')?.value || '').trim();
            if (!signerName) {
                showFeedback(sigFeedback, 'Vui lòng nhập tên của bạn trước khi lưu chữ ký.', false);
                sigNameInput?.focus();
                return;
            }

            const dataUrl = canvas.toDataURL('image/png');
            if (sigPreviewImg) sigPreviewImg.src = dataUrl;
            if (sigDownloadLink) sigDownloadLink.href = dataUrl;
            sigPreviewWrap?.classList.add('is-visible');

            const endpoint = root.dataset.signatureEndpoint || '';
            if (!endpoint) {
                showFeedback(sigFeedback, 'Chế độ xem thử: Chữ ký đã sẵn sàng tải PNG. Khi bạn tạo và xuất bản thiệp, chữ ký khách mời sẽ được lưu trực tiếp vào Sổ Ký Tên!', true);
                return;
            }

            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        guest_name: signerName,
                        signature_data: dataUrl,
                    }),
                });
                const json = await res.json();
                if (res.ok && json?.success) {
                    showFeedback(sigFeedback, json.message || 'Đã lưu chữ ký của bạn vào Sổ Ký Tên!', true);
                } else {
                    showFeedback(sigFeedback, json?.message || 'Chưa thể lưu chữ ký lúc này.', false);
                }
            } catch {
                showFeedback(sigFeedback, 'Mất kết nối tạm thời khi lưu chữ ký. Vui lòng thử lại.', false);
            }
        });
    }

    /* ----------------------------------------------------------------------
       7. RSVP & WISHES FORMS (Strict Laravel Backend Contracts)
       ---------------------------------------------------------------------- */
    const rsvpForm = root.querySelector('.mayhen_invitation_rsvp_form');
    const rsvpFeedback = root.querySelector('[data-feedback-for="rsvp"]');
    let rsvpStatus = 'attending';
    let rsvpSubmitting = false;

    root.querySelectorAll('[data-rsvp-status]').forEach((btn) => {
        btn.addEventListener('click', () => {
            rsvpStatus = btn.dataset.rsvpStatus || 'attending';
            root.querySelectorAll('[data-rsvp-status]').forEach((b) => b.classList.toggle('is-selected', b === btn));
        });
    });

    rsvpForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (rsvpSubmitting) return;
        const guestName = (root.querySelector('#mayhenVnRsvpName')?.value || '').trim();
        if (!guestName) {
            showFeedback(rsvpFeedback, 'Vui lòng nhập họ và tên khách mời.', false);
            return;
        }
        const endpoint = root.dataset.rsvpEndpoint || '';
        if (!endpoint) {
            showFeedback(rsvpFeedback, 'Chế độ xem thử: Khi bạn tạo thiệp thật, xác nhận tham dự sẽ được gửi trực tiếp về Sổ Khách Mời.', true);
            return;
        }

        const adultsCount = rsvpStatus === 'attending' ? Number(root.querySelector('#mayhenVnRsvpAdults')?.value || 1) : 0;
        const childrenCount = rsvpStatus === 'attending' ? Number(root.querySelector('#mayhenVnRsvpChildren')?.value || 0) : 0;
        const wishes = (root.querySelector('#mayhenVnRsvpWishes')?.value || '').trim();

        rsvpSubmitting = true;
        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    guest_name: guestName,
                    attending_status: rsvpStatus,
                    adults_count: adultsCount,
                    children_count: childrenCount,
                    wishes,
                }),
            });
            const json = await res.json();
            if (res.ok && json?.success) {
                showFeedback(rsvpFeedback, json.message || 'Cảm ơn bạn đã xác nhận tham dự!', true);
            } else {
                showFeedback(rsvpFeedback, json?.message || 'Không thể gửi xác nhận lúc này.', false);
            }
        } catch {
            showFeedback(rsvpFeedback, 'Lỗi kết nối mạng. Vui lòng thử lại.', false);
        } finally {
            rsvpSubmitting = false;
        }
    });

    const wishForm = root.querySelector('.mayhen_invitation_wish_form');
    const wishList = root.querySelector('.mayhen_invitation_wish_list');
    const wishFeedback = root.querySelector('[data-feedback-for="wish"]');
    let wishSubmitting = false;

    wishForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (wishSubmitting) return;
        const name = (root.querySelector('#mayhenVnWishName')?.value || '').trim();
        const message = (root.querySelector('#mayhenVnWishMsg')?.value || '').trim();
        if (!name || !message) {
            showFeedback(wishFeedback, 'Vui lòng nhập đầy đủ tên và lời chúc.', false);
            return;
        }

        const endpoint = root.dataset.wishesEndpoint || '';
        if (!endpoint) {
            showFeedback(wishFeedback, 'Chế độ xem thử: Lời chúc của khách mời sẽ được lưu vào Sổ Lưu Bút khi thiệp được xuất bản.', true);
            return;
        }

        wishSubmitting = true;
        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ name, message }),
            });
            const json = await res.json();
            if (res.ok && json?.success) {
                showFeedback(wishFeedback, json.message || 'Đã gửi lời chúc thành công!', true);
                if (wishList) {
                    const card = document.createElement('article');
                    card.className = 'mayhen_invitation_wish_item';
                    const head = document.createElement('div');
                    head.className = 'mayhen_invitation_wish_head';
                    const strong = document.createElement('strong');
                    strong.className = 'mayhen_invitation_wish_name';
                    strong.textContent = name;
                    const time = document.createElement('span');
                    time.className = 'mayhen_invitation_wish_time';
                    time.textContent = 'Vừa xong';
                    head.appendChild(strong);
                    head.appendChild(time);
                    const p = document.createElement('p');
                    p.className = 'mayhen_invitation_wish_msg';
                    p.textContent = message;
                    card.appendChild(head);
                    card.appendChild(p);
                    wishList.prepend(card);
                }
                const msgBox = root.querySelector('#mayhenVnWishMsg');
                if (msgBox) msgBox.value = '';
            } else {
                showFeedback(wishFeedback, json?.message || 'Chưa thể gửi lời chúc lúc này.', false);
            }
        } catch {
            showFeedback(wishFeedback, 'Lỗi kết nối mạng. Vui lòng thử lại.', false);
        } finally {
            wishSubmitting = false;
        }
    });

    /* ----------------------------------------------------------------------
       8. STUDIO LIVE SYNC LISTENER (MAYHEN_SYNC_INPUT without overriding bridge)
       ---------------------------------------------------------------------- */
    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        const data = event.data;
        if (!data || data.type !== 'MAYHEN_SYNC_INPUT') return;

        const key = String(data.key || data.field || '');
        const val = data.value;

        if (key === 'wedding_date' || key === 'wedding.wedding_date') {
            currentDateStr = String(val || currentDateStr);
            window.updateMayhenCountdown(currentDateStr);
            window.renderMayhenWeddingCalendar(currentDateStr);
        } else if (key === 'party_time' || key === 'event_target_time') {
            currentTimeStr = String(val || currentTimeStr);
            window.updateMayhenCountdown(currentDateStr);
        } else if (/(groom_name|bride_name|party_venue|event_party_address|ceremony_type)$/.test(key)) {
            // Chờ bridge cập nhật chữ trên thiệp rồi dựng lại link Google Calendar
            setTimeout(() => window.updateMayhenCountdown(), 40);
        } else if (key === 'dresscode_colors') {
            const swatchWrap = root.querySelector('[data-sync-target="dresscode_colors"]');
            if (swatchWrap && typeof val === 'string') {
                const colors = val
                    .split(',')
                    .map((s) => s.trim())
                    .filter((s) => /^#[0-9a-fA-F]{3,8}$/.test(s));
                if (colors.length > 0) {
                    while (swatchWrap.firstChild) swatchWrap.removeChild(swatchWrap.firstChild);
                    colors.forEach((hex) => {
                        const dot = document.createElement('span');
                        dot.className = 'mayhen_invitation_dresscode_circle';
                        dot.style.backgroundColor = hex;
                        dot.title = hex;
                        swatchWrap.appendChild(dot);
                    });
                }
            }
        } else if (key === 'event_party_map_link' && typeof val === 'string' && val.startsWith('https://')) {
            const linkEl = root.querySelector('[data-sync-target="event_party_map_link"]');
            if (linkEl) linkEl.href = val;
        }
    });
}

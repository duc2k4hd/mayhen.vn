/**
 * Mây Hẹn — Hoa Linh Lan Chờ Ngày Cưới (hoa-linh-lan-cho-ngay-cuoi)
 * Pure Vanilla ES Module · Zero External Libraries
 */

const root = document.querySelector('.mayhen_invitation_root');

if (root) {
    const isEmbed = root.dataset.isEmbed === 'true' || Boolean(window.__MAYHEN_IS_EMBED);
    const csrfToken = root.dataset.csrfToken
        || window.__MAYHEN_CSRF_TOKEN
        || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || '';

    let currentDateStr = root.dataset.weddingDate || '2026-12-20';
    let currentTimeStr = root.dataset.targetTime || '10:00';
    let countdownTimer = null;

    const MONTH_SHORT = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
    const WEEKDAYS_VN = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];

    /* ----------------------------------------------------------------------
       1. DATE PARSING, COUNTDOWN & WEDDING CALENDAR (EDITOR BRIDGE API)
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
        const safeTime = /^\d{2}:\d{2}$/.test(currentTimeStr) ? currentTimeStr : '10:00';
        const [hh, mm] = safeTime.split(':').map(Number);
        const startUtc = new Date(Date.UTC(y, m - 1, d, hh - 7, mm, 0));
        const endUtc = new Date(startUtc.getTime() + 3 * 3600 * 1000);
        const fmt = (dt) => dt.toISOString().replace(/[-:]/g, '').replace(/\.\d{3}Z$/, 'Z');

        const groom = root.querySelector('[data-sync-target="groom_name"]')?.textContent?.trim() || 'Minh Tuấn';
        const bride = root.querySelector('[data-sync-target="bride_name"]')?.textContent?.trim() || 'Thu Hà';
        const ceremony = root.querySelector('[data-sync-target="ceremony_type"]')?.textContent?.trim() || 'Lễ Thành Hôn';
        const venue = root.querySelector('[data-sync-target="party_venue"]')?.textContent?.trim() || '';
        const addr = root.querySelector('[data-sync-target="event_party_address"]')?.textContent?.trim() || '';

        const params = new URLSearchParams({
            action: 'TEMPLATE',
            text: `${ceremony}: ${groom} & ${bride}`,
            dates: `${fmt(startUtc)}/${fmt(endUtc)}`,
            location: `${venue}, ${addr}`.trim(),
        });
        calLink.href = `https://calendar.google.com/calendar/render?${params.toString()}`;
    }

    function syncFormattedDates(y, m, d) {
        const dd = String(d).padStart(2, '0');
        const mm = String(m).padStart(2, '0');
        const digits = `${dd} . ${mm} . ${y}`;
        const heroTop = `${MONTH_SHORT[m - 1] || 'DEC'} ${dd} ${y}`;
        const weekday = WEEKDAYS_VN[new Date(y, m - 1, d).getDay()] || 'Chủ Nhật';

        root.querySelectorAll('[data-sync-target="wedding_date_digits"]').forEach((el) => {
            el.textContent = digits;
        });
        root.querySelectorAll('[data-sync-target="hero_date_top"]').forEach((el) => {
            el.textContent = heroTop;
        });
        root.querySelectorAll('[data-sync-target="wedding_weekday"]').forEach((el) => {
            el.textContent = weekday;
        });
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
        syncFormattedDates(y, m, d);

        const safeTime = /^\d{2}:\d{2}$/.test(currentTimeStr) ? currentTimeStr : '10:00';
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

        const firstDayJs = new Date(y, m - 1, 1).getDay();
        const offsetMonday = (firstDayJs + 6) % 7;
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

    // Hydrate initial dresscode swatch backgrounds safely without inline style in Blade
    function applyDresscodeColors(swatchContainer) {
        if (!swatchContainer) return;
        swatchContainer.querySelectorAll('.mayhen_invitation_dresscode_circle').forEach((dot) => {
            const hex = (dot.dataset.color || '').trim();
            if (/^#[0-9a-fA-F]{3,8}$/.test(hex)) {
                dot.style.backgroundColor = hex;
            }
        });
    }

    applyDresscodeColors(root.querySelector('[data-sync-target="dresscode_colors"]'));
    window.updateMayhenCountdown(currentDateStr);
    window.renderMayhenWeddingCalendar(currentDateStr);

    /* ----------------------------------------------------------------------
       2. OPENING SCREEN, AUDIO CONTROL & FLOATING HEARTS/BLOSSOMS
       ---------------------------------------------------------------------- */
    const openingEl = root.querySelector('.mayhen_invitation_opening');
    const openBtn = root.querySelector('.mayhen_invitation_open_btn');
    const audioEl = root.querySelector('.mayhen_invitation_audio');
    const musicBtn = root.querySelector('.mayhen_invitation_music_btn');
    const petalsLayer = root.querySelector('.mayhen_invitation_petals_layer');

    function updateMusicUi(playing) {
        if (!musicBtn) return;
        musicBtn.classList.toggle('is-playing', playing);
        musicBtn.setAttribute('aria-label', playing ? 'Tạm dừng nhạc cưới' : 'Phát nhạc cưới');
        musicBtn.setAttribute('title', playing ? 'Tạm dừng nhạc cưới' : 'Phát nhạc cưới');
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

        const finishOpening = () => {
            openingEl.classList.add('mayhen_invitation_opening--hidden');
            document.body.classList.remove('mayhen_invitation_body_locked');
        };

        openBtn?.addEventListener('click', () => {
            openingEl.classList.add('mayhen_invitation_opening--opening');
            document.body.classList.remove('mayhen_invitation_body_locked');
            playAudioSafely();
            window.setTimeout(finishOpening, 760);
        });
    } else {
        document.body.classList.remove('mayhen_invitation_body_locked');
    }

    // Spawn lightweight ambient falling hearts & cherry blossoms
    if (petalsLayer && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const count = isEmbed ? 6 : 11;
        const colors = ['#FF4D79', '#FF7A9A', '#E06C7A', '#F3A6B8'];
        for (let i = 0; i < count; i += 1) {
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('viewBox', '0 0 24 24');
            svg.setAttribute('class', 'mayhen_invitation_petal');
            const size = 12 + (i % 4) * 3;
            svg.setAttribute('width', String(size));
            svg.setAttribute('height', String(size));
            svg.style.left = `${(i * 9.3 + 4) % 94}%`;
            svg.style.setProperty('--mh-dur', `${13 + (i % 5) * 2.2}s`);
            svg.style.setProperty('--mh-delay', `${(i % 7) * -2.3}s`);
            svg.style.setProperty('--mh-sway', `${i % 2 === 0 ? 28 : -24}px`);
            svg.style.color = colors[i % colors.length];

            const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('fill', 'currentColor');
            if (i % 3 === 0) {
                // Soft blossom petal
                path.setAttribute('d', 'M12 2c2.2 3.2 4.5 6 4.5 9.2A4.5 4.5 0 0 1 12 16a4.5 4.5 0 0 1-4.5-4.8C7.5 8 9.8 5.2 12 2z');
            } else {
                // Tiny Pasiona heart
                path.setAttribute('d', 'M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z');
            }
            svg.appendChild(path);
            petalsLayer.appendChild(svg);
        }
    }

    /* ----------------------------------------------------------------------
       3. SCROLL REVEAL & SMOOTH SCROLL BUTTONS
       ---------------------------------------------------------------------- */
    const revealEls = root.querySelectorAll('.mayhen_invitation_reveal');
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
            { threshold: 0.08, rootMargin: '0px 0px -30px 0px' },
        );
        revealEls.forEach((el) => io.observe(el));
    }

    root.querySelectorAll('[data-scroll-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const sel = btn.getAttribute('data-scroll-target');
            if (!sel) return;
            const target = document.querySelector(sel);
            target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    /* ----------------------------------------------------------------------
       4. ALBUM LIGHTBOX MODAL
       ---------------------------------------------------------------------- */
    const lightbox = document.querySelector('.mayhen_invitation_lightbox');
    const lightboxImg = lightbox?.querySelector('.mayhen_invitation_lightbox_img');
    const lightboxClose = lightbox?.querySelector('.mayhen_invitation_lightbox_close');
    const lightboxPrev = lightbox?.querySelector('.mayhen_invitation_lightbox_prev');
    const lightboxNext = lightbox?.querySelector('.mayhen_invitation_lightbox_next');
    let activeGalleryIndex = 0;

    function getGallerySources() {
        return Array.from(root.querySelectorAll('[data-sync-target^="gallery."]'))
            .map((img) => img.getAttribute('src') || '')
            .filter(Boolean);
    }

    function openLightbox(index) {
        const sources = getGallerySources();
        if (!lightbox || !lightboxImg || sources.length === 0) return;
        activeGalleryIndex = ((index % sources.length) + sources.length) % sources.length;
        lightboxImg.src = sources[activeGalleryIndex];
        lightbox.classList.add('is-open');
    }

    function closeLightbox() {
        lightbox?.classList.remove('is-open');
    }

    root.querySelectorAll('[data-lightbox-index]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            openLightbox(Number(trigger.getAttribute('data-lightbox-index') || 0));
        });
    });

    lightboxClose?.addEventListener('click', closeLightbox);
    lightboxPrev?.addEventListener('click', () => openLightbox(activeGalleryIndex - 1));
    lightboxNext?.addEventListener('click', () => openLightbox(activeGalleryIndex + 1));
    lightbox?.addEventListener('click', (e) => {
        if (e.target === lightbox) closeLightbox();
    });
    document.addEventListener('keydown', (e) => {
        if (!lightbox?.classList.contains('is-open')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft') openLightbox(activeGalleryIndex - 1);
        if (e.key === 'ArrowRight') openLightbox(activeGalleryIndex + 1);
    });

    /* ----------------------------------------------------------------------
       5. FEEDBACK HELPER + GIFT QR DRAWER + COPY STK
       ---------------------------------------------------------------------- */
    function showFeedback(el, msg, isOk) {
        if (!el) return;
        el.textContent = msg;
        el.classList.add('is-visible');
        el.classList.toggle('mayhen_invitation_feedback--ok', Boolean(isOk));
        el.classList.toggle('mayhen_invitation_feedback--err', !isOk);
    }

    const giftDrawer = root.querySelector('.mayhen_invitation_gift_qr_drawer');
    const giftFeedback = root.querySelector('[data-feedback-for="gift"]');
    const giftBtns = root.querySelectorAll('[data-gift-toggle]');
    const giftPanels = root.querySelectorAll('[data-gift-panel]');
    let openGiftRole = null;

    giftBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const role = btn.getAttribute('data-gift-toggle');
            if (!giftDrawer || !role) return;

            if (openGiftRole === role && giftDrawer.classList.contains('is-open')) {
                giftDrawer.classList.remove('is-open');
                openGiftRole = null;
                giftBtns.forEach((b) => b.setAttribute('aria-expanded', 'false'));
                return;
            }

            openGiftRole = role;
            giftDrawer.classList.add('is-open');
            giftPanels.forEach((panel) => {
                panel.classList.toggle('is-active', panel.getAttribute('data-gift-panel') === role);
            });
            giftBtns.forEach((b) => {
                b.setAttribute('aria-expanded', b.getAttribute('data-gift-toggle') === role ? 'true' : 'false');
            });
            giftDrawer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });

    root.querySelectorAll('[data-copy-target]').forEach((copyBtn) => {
        copyBtn.addEventListener('click', async () => {
            const targetKey = copyBtn.getAttribute('data-copy-target');
            const valEl = targetKey ? root.querySelector(`[data-sync-target="${targetKey}"]`) : null;
            const text = (valEl?.textContent || '').trim();
            if (!text) return;

            let copied = false;
            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                    copied = true;
                }
            } catch {
                copied = false;
            }

            if (!copied) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    copied = document.execCommand('copy');
                } catch {
                    copied = false;
                }
                document.body.removeChild(ta);
            }

            const origLabel = copyBtn.textContent;
            copyBtn.textContent = copied ? 'Đã sao chép!' : 'Không thể sao chép';
            showFeedback(giftFeedback, copied ? `Đã sao chép số tài khoản ${text}` : 'Vui lòng giữ để sao chép thủ công.', copied);
            window.setTimeout(() => {
                copyBtn.textContent = origLabel || 'Sao chép STK';
            }, 2200);
        });
    });

    /* ----------------------------------------------------------------------
       6. ELECTRONIC SIGNATURE CANVAS (DPR-AWARE, POINTER EVENTS)
       ---------------------------------------------------------------------- */
    const sigCanvas = root.querySelector('.mayhen_invitation_signature_canvas');
    const sigNameInput = root.querySelector('#mayhenHllSignerName');
    const sigPreviewWrap = root.querySelector('.mayhen_invitation_signature_preview');
    const sigPreviewImg = sigPreviewWrap?.querySelector('img');
    const sigDownloadLink = sigPreviewWrap?.querySelector('a');
    const sigFeedback = root.querySelector('[data-feedback-for="signature"]');

    if (sigCanvas) {
        const ctx = sigCanvas.getContext('2d');
        let isDrawing = false;
        let hasInk = false;
        let sigSubmitting = false;

        const setupCanvasSize = () => {
            const rect = sigCanvas.getBoundingClientRect();
            const w = Math.max(240, Math.floor(rect.width || 320));
            const h = Math.max(150, Math.floor(rect.height || 185));
            const dpr = Math.min(window.devicePixelRatio || 1, 2);

            let snapshot = null;
            if (hasInk && sigCanvas.width > 0 && sigCanvas.height > 0) {
                snapshot = sigCanvas.toDataURL('image/png');
            }

            sigCanvas.width = Math.floor(w * dpr);
            sigCanvas.height = Math.floor(h * dpr);
            if (ctx) {
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                ctx.lineCap = 'round';
                ctx.lineJoin = 'round';
                ctx.lineWidth = 2.4;
                ctx.strokeStyle = '#7D2929';
            }

            if (snapshot && ctx) {
                const img = new Image();
                img.onload = () => ctx.drawImage(img, 0, 0, w, h);
                img.src = snapshot;
            }
        };

        setupCanvasSize();
        window.addEventListener('resize', setupCanvasSize);

        const getCoords = (evt) => {
            const rect = sigCanvas.getBoundingClientRect();
            return { x: evt.clientX - rect.left, y: evt.clientY - rect.top };
        };

        sigCanvas.addEventListener('pointerdown', (e) => {
            if (!ctx) return;
            isDrawing = true;
            hasInk = true;
            sigCanvas.setPointerCapture?.(e.pointerId);
            const pt = getCoords(e);
            ctx.beginPath();
            ctx.moveTo(pt.x, pt.y);
        });

        sigCanvas.addEventListener('pointermove', (e) => {
            if (!isDrawing || !ctx) return;
            const pt = getCoords(e);
            ctx.lineTo(pt.x, pt.y);
            ctx.stroke();
        });

        const stopStroke = () => {
            if (!isDrawing || !ctx) return;
            isDrawing = false;
            ctx.closePath();
        };

        sigCanvas.addEventListener('pointerup', stopStroke);
        sigCanvas.addEventListener('pointercancel', stopStroke);

        root.querySelector('[data-sig-action="clear"]')?.addEventListener('click', () => {
            if (ctx) {
                ctx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
            }
            hasInk = false;
            sigPreviewWrap?.classList.remove('is-visible');
            if (sigFeedback) sigFeedback.classList.remove('is-visible');
        });

        root.querySelector('[data-sig-action="preview"]')?.addEventListener('click', () => {
            if (!hasInk) {
                showFeedback(sigFeedback, 'Bạn hãy ký nét chữ vào khung giấy trước khi xem trước nhé.', false);
                return;
            }
            const dataUrl = sigCanvas.toDataURL('image/png');
            if (sigPreviewImg) sigPreviewImg.src = dataUrl;
            if (sigDownloadLink) sigDownloadLink.href = dataUrl;
            sigPreviewWrap?.classList.add('is-visible');
            showFeedback(sigFeedback, 'Đã tạo bản xem trước chữ ký sắc nét!', true);
        });

        root.querySelector('[data-sig-action="save"]')?.addEventListener('click', async () => {
            if (sigSubmitting) return;
            const signerName = (sigNameInput?.value || '').trim();
            if (!signerName) {
                showFeedback(sigFeedback, 'Vui lòng nhập họ tên của bạn trước khi lưu chữ ký.', false);
                sigNameInput?.focus();
                return;
            }
            if (!hasInk) {
                showFeedback(sigFeedback, 'Bạn hãy ký tên vào khung giấy trước khi lưu nhé.', false);
                return;
            }

            const dataUrl = sigCanvas.toDataURL('image/png');
            if (sigPreviewImg) sigPreviewImg.src = dataUrl;
            if (sigDownloadLink) sigDownloadLink.href = dataUrl;
            sigPreviewWrap?.classList.add('is-visible');

            const endpoint = root.dataset.signatureEndpoint || '';
            if (!endpoint) {
                showFeedback(sigFeedback, 'Chế độ xem thử: Chữ ký sẽ được lưu vào Sổ Ký Tên khi thiệp được xuất bản.', true);
                return;
            }

            sigSubmitting = true;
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
                    showFeedback(sigFeedback, json.message || 'Đã lưu chữ ký lưu niệm thành công!', true);
                } else {
                    showFeedback(sigFeedback, json?.message || 'Chưa thể lưu chữ ký lúc này.', false);
                }
            } catch {
                showFeedback(sigFeedback, 'Lỗi kết nối mạng. Vui lòng thử lại.', false);
            } finally {
                sigSubmitting = false;
            }
        });
    }

    /* ----------------------------------------------------------------------
       7. AJAX RSVP & WISHES GUESTBOOK (SAFE DOM — ZERO innerHTML)
       ---------------------------------------------------------------------- */
    const rsvpForm = root.querySelector('.mayhen_invitation_rsvp_form');
    const rsvpFeedback = root.querySelector('[data-feedback-for="rsvp"]');
    const rsvpChoices = root.querySelectorAll('[data-rsvp-status]');
    let rsvpStatus = 'attending';
    let rsvpSubmitting = false;

    rsvpChoices.forEach((choiceBtn) => {
        choiceBtn.addEventListener('click', () => {
            rsvpStatus = choiceBtn.getAttribute('data-rsvp-status') || 'attending';
            rsvpChoices.forEach((b) => b.classList.toggle('is-selected', b === choiceBtn));
        });
    });

    rsvpForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (rsvpSubmitting) return;

        const guestName = (root.querySelector('#mayhenHllRsvpName')?.value || '').trim();
        if (!guestName) {
            showFeedback(rsvpFeedback, 'Vui lòng nhập họ tên của bạn.', false);
            return;
        }

        const side = (root.querySelector('#mayhenHllRsvpSide')?.value || '').trim();
        const note = (root.querySelector('#mayhenHllRsvpNote')?.value || '').trim();
        const adultsCount = Number(root.querySelector('#mayhenHllRsvpAdults')?.value || 1);
        const childrenCount = Number(root.querySelector('#mayhenHllRsvpChildren')?.value || 0);
        const wishes = [side ? `Khách mời: ${side}` : '', note].filter(Boolean).join(' · ');

        const endpoint = root.dataset.rsvpEndpoint || '';
        if (!endpoint) {
            showFeedback(rsvpFeedback, 'Chế độ xem thử: Phản hồi tham dự sẽ được lưu tự động khi thiệp được xuất bản.', true);
            return;
        }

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
    const wishPreset = root.querySelector('#mayhenHllWishPreset');
    const wishMsgInput = root.querySelector('#mayhenHllWishMsg');
    const wishList = root.querySelector('.mayhen_invitation_wish_list');
    const wishFeedback = root.querySelector('[data-feedback-for="wish"]');
    let wishSubmitting = false;

    wishPreset?.addEventListener('change', () => {
        if (wishPreset.value && wishMsgInput) {
            wishMsgInput.value = wishPreset.value;
        }
    });

    wishForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (wishSubmitting) return;

        const rawName = (root.querySelector('#mayhenHllWishName')?.value || '').trim();
        const relation = (root.querySelector('#mayhenHllWishRelation')?.value || '').trim();
        const message = (wishMsgInput?.value || '').trim();

        if (!rawName || !message) {
            showFeedback(wishFeedback, 'Vui lòng nhập đầy đủ họ tên và lời chúc.', false);
            return;
        }

        const displayName = relation ? `${rawName} (${relation})` : rawName;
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
                body: JSON.stringify({ name: displayName, message }),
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
                    strong.textContent = displayName;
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
                if (wishMsgInput) wishMsgInput.value = '';
                if (wishPreset) wishPreset.value = '';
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
       8. STUDIO LIVE SYNC LISTENER (MAYHEN_SYNC_INPUT)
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
                        dot.dataset.color = hex;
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

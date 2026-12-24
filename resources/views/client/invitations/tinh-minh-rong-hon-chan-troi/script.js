/**
 * TÌNH MÌNH RỘNG HƠN CHÂN TRỜI — LOTUS EMERALD VIP ENGINE
 * 100% Pure Vanilla JavaScript (ES Module) · ZERO External Libraries
 */

const root = document.querySelector('.mayhen_invitation_root');

if (root) {
    const isEmbed = root.dataset.isEmbed === '1' || window.__MAYHEN_IS_EMBED === true;
    const isAutoOpened = root.dataset.autoOpened === '1' || isEmbed;
    const assetBase = root.dataset.assetBase || '/mau-thiep/tinh-minh-rong-hon-chan-troi/assets';
    const csrfToken = root.dataset.csrfToken
        || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        || window.__MAYHEN_CSRF_TOKEN
        || '';

    const audioEl = root.querySelector('.mayhen_invitation_audio');
    const musicBtn = root.querySelector('.mayhen_invitation_music_btn');
    const musicHint = root.querySelector('.mayhen_invitation_music_hint');
    const openingEl = root.querySelector('.mayhen_invitation_opening');
    const openBtn = root.querySelector('.mayhen_invitation_open_btn');

    let countdownTimerId = null;

    /* =====================================================================
       1. MUSIC CONTROLLER (YIELDS AUTOMATICALLY TO music-dock.blade.php)
       ===================================================================== */
    function setMusicPlayingState(playing) {
        if (!musicBtn) return;
        musicBtn.classList.toggle('is-playing', playing);
        musicBtn.setAttribute('aria-pressed', playing ? 'true' : 'false');
        if (playing && musicHint) {
            musicHint.classList.add('is-hidden');
        }
    }

    function playWeddingMusic() {
        if (!audioEl || !audioEl.getAttribute('src') || isEmbed) return;
        const playPromise = audioEl.play();
        if (playPromise && typeof playPromise.then === 'function') {
            playPromise
                .then(() => setMusicPlayingState(true))
                .catch(() => setMusicPlayingState(false));
        }
    }

    function pauseWeddingMusic() {
        if (!audioEl) return;
        audioEl.pause();
        setMusicPlayingState(false);
    }

    if (musicBtn && audioEl) {
        musicBtn.addEventListener('click', () => {
            if (audioEl.paused) {
                playWeddingMusic();
            } else {
                pauseWeddingMusic();
            }
        });
    }

    window.updateMayhenMusic = function (newUrl) {
        if (!audioEl || !newUrl) return;
        const wasPlaying = !audioEl.paused;
        audioEl.src = newUrl;
        try {
            audioEl.load();
        } catch {
            // ignore reload errors on unsupported stream
        }
        if (wasPlaying && !isEmbed) {
            playWeddingMusic();
        }
    };

    /* =====================================================================
       2. TWO-WING LOTUS WAX-SEAL DOOR OPENING & SAFE SCROLL UNLOCK
       ===================================================================== */
    function unlockScroll() {
        document.documentElement.classList.remove('mayhen_invitation_scroll_locked');
        document.body.classList.remove('mayhen_invitation_scroll_locked');
    }

    if (openingEl && !isAutoOpened) {
        document.body.classList.add('mayhen_invitation_scroll_locked');
        let hasOpened = false;

        const finishOpening = () => {
            openingEl.classList.add('is-hidden');
            openingEl.setAttribute('hidden', 'hidden');
            root.classList.add('mayhen_invitation_root--opened');
            unlockScroll();
        };

        const triggerOpenDoors = () => {
            if (hasOpened) return;
            hasOpened = true;
            openingEl.classList.add('is-opening');
            openingEl.style.pointerEvents = 'none';
            unlockScroll();
            playWeddingMusic();

            const leftDoor = openingEl.querySelector('.mayhen_invitation_door--left');
            let finalized = false;
            const safeFinish = () => {
                if (finalized) return;
                finalized = true;
                finishOpening();
            };

            if (leftDoor) {
                leftDoor.addEventListener('transitionend', safeFinish, { once: true });
            }
            window.setTimeout(safeFinish, 1850);
        };

        openingEl.addEventListener('click', triggerOpenDoors);
        if (openBtn) {
            openBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                triggerOpenDoors();
            });
        }
    } else {
        unlockScroll();
    }

    /* =====================================================================
       3. GENTLE FALLING LOTUS PETALS & SONG HY PARTICLES (GPU-FRIENDLY)
       ===================================================================== */
    const particlesLayer = root.querySelector('.mayhen_invitation_particles');
    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (particlesLayer && !prefersReducedMotion && !isEmbed) {
        const iconSources = [
            `${assetBase}/images/particle-petal.webp`,
            `${assetBase}/images/particle-songhy.webp`,
        ];
        const MAX_PARTICLES = 12;

        const spawnParticle = (initialDelayMax = 6) => {
            if (particlesLayer.childElementCount >= MAX_PARTICLES) return;
            const img = document.createElement('img');
            const isSongHy = Math.random() < 0.35;
            img.src = isSongHy ? iconSources[1] : iconSources[0];
            img.alt = '';
            img.className = 'mayhen_invitation_particle';
            const size = isSongHy ? (14 + Math.random() * 14) : (16 + Math.random() * 18);
            const leftPct = Math.random() * 94;
            const fallDuration = 11 + Math.random() * 6;
            const swayDuration = 3 + Math.random() * 2.5;
            const delay = Math.random() * initialDelayMax;

            img.style.width = `${Math.round(size)}px`;
            img.style.left = `${leftPct.toFixed(1)}%`;
            img.style.animationDuration = `${fallDuration.toFixed(2)}s, ${swayDuration.toFixed(2)}s`;
            img.style.animationDelay = `${delay.toFixed(2)}s, ${(delay / 2).toFixed(2)}s`;
            particlesLayer.appendChild(img);
        };

        for (let i = 0; i < MAX_PARTICLES; i++) {
            spawnParticle(8);
        }
    }

    /* =====================================================================
       4. SCROLL REVEAL (IMMEDIATE ON EMBED & VIEWPORT ELEMENTS)
       ===================================================================== */
    const revealEls = Array.from(root.querySelectorAll('.mayhen_invitation_reveal'));
    const revealAllNow = () => {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    };

    if (isEmbed || prefersReducedMotion || !('IntersectionObserver' in window)) {
        revealAllNow();
    } else {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.08, rootMargin: '0px 0px -24px 0px' }
        );

        revealEls.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.95) {
                el.classList.add('is-visible');
            } else {
                observer.observe(el);
            }
        });
    }

    /* =====================================================================
       5. COUNTDOWN, MONTHLY CALENDAR & DYNAMIC GOOGLE CALENDAR (ASIA/HCM)
       ===================================================================== */
    function parseTargetDate(input) {
        if (input instanceof Date && !Number.isNaN(input.getTime())) {
            return input;
        }
        const raw = String(input || '').trim();
        if (!raw) return null;

        if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) {
            const timeStr = root.dataset.targetTime || '11:00';
            const [hh, mm] = timeStr.split(':');
            const iso = `${raw}T${String(hh || '11').padStart(2, '0')}:${String(mm || '00').padStart(2, '0')}:00+07:00`;
            const parsed = new Date(iso);
            return Number.isNaN(parsed.getTime()) ? null : parsed;
        }

        const dmyMatch = raw.match(/^(\d{1,2})[./-](\d{1,2})[./-](\d{4})$/);
        if (dmyMatch) {
            const [, dd, mm, yyyy] = dmyMatch;
            const timeStr = root.dataset.targetTime || '11:00';
            const [hh, min] = timeStr.split(':');
            const iso = `${yyyy}-${mm.padStart(2, '0')}-${dd.padStart(2, '0')}T${String(hh || '11').padStart(2, '0')}:${String(min || '00').padStart(2, '0')}:00+07:00`;
            const parsed = new Date(iso);
            return Number.isNaN(parsed.getTime()) ? null : parsed;
        }

        const direct = new Date(raw);
        return Number.isNaN(direct.getTime()) ? null : direct;
    }

    function updateGoogleCalendarLink(dateObj) {
        const gcalLink = root.querySelector('[data-gcal-link="1"]');
        if (!gcalLink || !dateObj || Number.isNaN(dateObj.getTime())) return;

        const fmtUtc = (d) => {
            const pad = (n) => String(n).padStart(2, '0');
            return (
                d.getUTCFullYear()
                + pad(d.getUTCMonth() + 1)
                + pad(d.getUTCDate())
                + 'T'
                + pad(d.getUTCHours())
                + pad(d.getUTCMinutes())
                + pad(d.getUTCSeconds())
                + 'Z'
            );
        };

        const endDate = new Date(dateObj.getTime() + 3 * 3600 * 1000);
        const title = `${root.dataset.ceremonyType || 'Lễ Thành Hôn'} ${root.dataset.groomName || ''} & ${root.dataset.brideName || ''}`.trim();
        const location = `${root.dataset.partyVenue || ''}, ${root.dataset.partyAddress || ''}`.replace(/^,\s*|,\s*$/g, '');
        gcalLink.href = `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(title)}&dates=${fmtUtc(dateObj)}/${fmtUtc(endDate)}&location=${encodeURIComponent(location)}`;
    }

    window.updateMayhenCountdown = function (targetDateInput) {
        const target = parseTargetDate(targetDateInput);
        if (!target) return;

        if (countdownTimerId !== null) {
            window.clearInterval(countdownTimerId);
            countdownTimerId = null;
        }

        const dayEl = root.querySelector('[data-sync-target="countdown_day"]');
        const hourEl = root.querySelector('[data-sync-target="countdown_hour"]');
        const minEl = root.querySelector('[data-sync-target="countdown_min"]');
        const secEl = root.querySelector('[data-sync-target="countdown_sec"]');

        const renderTick = () => {
            const diffSec = Math.max(0, Math.floor((target.getTime() - Date.now()) / 1000));
            const days = Math.floor(diffSec / 86400);
            const hours = Math.floor((diffSec % 86400) / 3600);
            const mins = Math.floor((diffSec % 3600) / 60);
            const secs = diffSec % 60;

            if (dayEl) dayEl.textContent = String(days).padStart(2, '0');
            if (hourEl) hourEl.textContent = String(hours).padStart(2, '0');
            if (minEl) minEl.textContent = String(mins).padStart(2, '0');
            if (secEl) secEl.textContent = String(secs).padStart(2, '0');
        };

        renderTick();
        countdownTimerId = window.setInterval(renderTick, 1000);
        updateGoogleCalendarLink(target);
    };

    window.renderMayhenWeddingCalendar = function (targetDateInput) {
        const target = parseTargetDate(targetDateInput);
        if (!target) return;

        const year = target.getFullYear();
        const month = target.getMonth(); // 0..11
        const selectedDay = target.getDate();

        const isLeap = (year % 4 === 0 && year % 100 !== 0) || (year % 400 === 0);
        const daysInMonthArr = [31, isLeap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        const totalDays = daysInMonthArr[month] || 30;
        const firstDayOfMonth = new Date(year, month, 1).getDay(); // Sun = 0 .. Sat = 6
        const leadingBlanks = (firstDayOfMonth + 6) % 7; // Mon = 0 .. Sun = 6

        const titleEl = root.querySelector('[data-sync-target="calendar_month_year"]');
        if (titleEl) {
            titleEl.textContent = `Tháng ${month + 1} · ${year}`;
        }

        const bodyEl = root.querySelector('[data-sync-target="wedding_calendar"]');
        if (!bodyEl) return;

        bodyEl.textContent = '';
        for (let i = 0; i < leadingBlanks; i++) {
            const blank = document.createElement('span');
            blank.className = 'mayhen_invitation_calendar_day';
            blank.setAttribute('aria-hidden', 'true');
            bodyEl.appendChild(blank);
        }

        for (let d = 1; d <= totalDays; d++) {
            const cell = document.createElement('span');
            cell.className = 'mayhen_invitation_calendar_day';
            if (d === selectedDay) {
                cell.classList.add('mayhen_invitation_selected', 'mayhen_invitation_calendar_selected_day');
            }
            cell.textContent = String(d);
            bodyEl.appendChild(cell);
        }
    };

    const initialIso = root.dataset.targetIso || root.dataset.weddingDate;
    if (initialIso) {
        window.updateMayhenCountdown(initialIso);
        window.renderMayhenWeddingCalendar(initialIso);
    }

    /* =====================================================================
       6. ALBUM LIGHTBOX (PURE VANILLA JS)
       ===================================================================== */
    const lightbox = document.querySelector('.mayhen_invitation_lightbox');
    const lbImg = lightbox?.querySelector('.mayhen_invitation_lb_img');
    const lbCounter = lightbox?.querySelector('.mayhen_invitation_lb_counter');
    const lbClose = lightbox?.querySelector('.mayhen_invitation_lb_close');
    const lbPrev = lightbox?.querySelector('.mayhen_invitation_lb_nav--prev');
    const lbNext = lightbox?.querySelector('.mayhen_invitation_lb_nav--next');
    const galleryBtns = Array.from(root.querySelectorAll('.mayhen_invitation_gallery_item'));
    let currentLbIndex = 0;

    function getGallerySources() {
        return galleryBtns.map((btn) => btn.querySelector('img')?.currentSrc || btn.querySelector('img')?.src || '');
    }

    function openLightbox(idx) {
        if (!lightbox || !lbImg || galleryBtns.length === 0) return;
        const sources = getGallerySources();
        currentLbIndex = (idx + sources.length) % sources.length;
        lbImg.src = sources[currentLbIndex];
        if (lbCounter) {
            lbCounter.textContent = `${currentLbIndex + 1} / ${sources.length}`;
        }
        lightbox.removeAttribute('hidden');
        lightbox.classList.add('is-open');
    }

    function closeLightbox() {
        if (!lightbox) return;
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('hidden', 'hidden');
    }

    galleryBtns.forEach((btn, idx) => {
        btn.addEventListener('click', () => openLightbox(idx));
    });
    lbClose?.addEventListener('click', closeLightbox);
    lbPrev?.addEventListener('click', () => openLightbox(currentLbIndex - 1));
    lbNext?.addEventListener('click', () => openLightbox(currentLbIndex + 1));
    lightbox?.addEventListener('click', (e) => {
        if (e.target === lightbox) closeLightbox();
    });
    document.addEventListener('keydown', (e) => {
        if (!lightbox?.classList.contains('is-open')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft') openLightbox(currentLbIndex - 1);
        if (e.key === 'ArrowRight') openLightbox(currentLbIndex + 1);
    });

    /* =====================================================================
       7. WEDDING GIFT BOX TOGGLE & ONE-TAP ACCOUNT COPY (ZERO alert())
       ===================================================================== */
    const giftBtn = root.querySelector('.mayhen_invitation_gift_box');
    const giftPanel = root.querySelector('.mayhen_invitation_gift_panel');

    if (giftBtn && giftPanel) {
        giftBtn.addEventListener('click', () => {
            const isOpen = giftPanel.classList.toggle('is-open');
            giftBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    function copyTextSilently(text) {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            return navigator.clipboard.writeText(text);
        }
        return new Promise((resolve, reject) => {
            try {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', 'readonly');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                resolve();
            } catch (err) {
                reject(err);
            }
        });
    }

    root.querySelectorAll('.mayhen_invitation_copy_btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const side = btn.dataset.copyTarget;
            const accSelector = side === 'bride'
                ? '[data-sync-target="bride_bank_account"]'
                : '[data-sync-target="groom_bank_account"]';
            const accText = (root.querySelector(accSelector)?.textContent || '').trim();
            if (!accText) return;

            copyTextSilently(accText).then(() => {
                const original = btn.textContent;
                btn.textContent = 'Đã sao chép!';
                btn.classList.add('is-copied');
                window.setTimeout(() => {
                    btn.textContent = original || 'Sao chép STK';
                    btn.classList.remove('is-copied');
                }, 2000);
            }).catch(() => {});
        });
    });

    /* =====================================================================
       8. RSVP FORM AJAX (SubmitRsvpRequest CONTRACT)
       ===================================================================== */
    const rsvpForm = root.querySelector('.mayhen_invitation_rsvp_form');
    const rsvpStatusEl = root.querySelector('[data-rsvp-status]');

    if (rsvpForm) {
        let isSubmittingRsvp = false;
        rsvpForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (isSubmittingRsvp) return;

            const endpoint = root.dataset.rsvpEndpoint || '';
            const guestName = (rsvpForm.querySelector('[name="guest_name"]')?.value || '').trim();
            const status = rsvpForm.querySelector('[name="attending_status"]:checked')?.value || 'attending';
            const adultsCount = Number(rsvpForm.querySelector('[name="adults_count"]')?.value || 1);
            const childrenCount = Number(rsvpForm.querySelector('[name="children_count"]')?.value || 0);
            const wishesText = (rsvpForm.querySelector('[name="wishes"]')?.value || '').trim();
            const submitBtn = rsvpForm.querySelector('.mayhen_invitation_rsvp_submit_btn');

            const setStatus = (msg, isError = false) => {
                if (!rsvpStatusEl) return;
                rsvpStatusEl.textContent = msg;
                rsvpStatusEl.classList.toggle('mayhen_invitation_status_msg--error', isError);
            };

            if (!guestName) {
                setStatus('Vui lòng nhập họ và tên của bạn.', true);
                return;
            }

            if (!endpoint) {
                setStatus('Chế độ xem thử: Phản hồi tham dự sẽ được lưu trực tiếp sau khi bạn xuất bản thiệp.');
                return;
            }

            isSubmittingRsvp = true;
            if (submitBtn) submitBtn.disabled = true;
            setStatus('Đang gửi xác nhận tham dự...');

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
                        attending_status: status,
                        adults_count: status === 'attending' ? adultsCount : 0,
                        children_count: status === 'attending' ? childrenCount : 0,
                        wishes: wishesText,
                    }),
                });

                const result = await res.json().catch(() => ({}));
                if (res.ok && result.success === true) {
                    setStatus(result.message || 'Cảm ơn bạn đã xác nhận tham dự!');
                    rsvpForm.reset();
                } else {
                    setStatus(result.message || 'Không thể gửi xác nhận lúc này. Vui lòng thử lại.', true);
                }
            } catch {
                setStatus('Kết nối gián đoạn. Vui lòng kiểm tra mạng và thử lại.', true);
            } finally {
                isSubmittingRsvp = false;
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    /* =====================================================================
       9. WISHES FORM AJAX + QUICK PRESET + SAFE DOM INSERT (ZERO innerHTML)
       ===================================================================== */
    const wishForm = root.querySelector('.mayhen_invitation_wish_form');
    const wishStatusEl = root.querySelector('[data-wish-status]');
    const wishListEl = root.querySelector('[data-wish-list]');
    const wishPresetSelect = root.querySelector('[data-wish-preset]');

    if (wishPresetSelect && wishForm) {
        wishPresetSelect.addEventListener('change', () => {
            const msgField = wishForm.querySelector('[name="message"]');
            if (msgField && wishPresetSelect.value) {
                msgField.value = wishPresetSelect.value;
            }
        });
    }

    if (wishForm) {
        let isSubmittingWish = false;
        wishForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (isSubmittingWish) return;

            const endpoint = root.dataset.wishesEndpoint || '';
            const nameVal = (wishForm.querySelector('[name="name"]')?.value || '').trim();
            const messageVal = (wishForm.querySelector('[name="message"]')?.value || '').trim();
            const submitBtn = wishForm.querySelector('.mayhen_invitation_wish_submit_btn');

            const setStatus = (msg, isError = false) => {
                if (!wishStatusEl) return;
                wishStatusEl.textContent = msg;
                wishStatusEl.classList.toggle('mayhen_invitation_status_msg--error', isError);
            };

            if (!nameVal || !messageVal) {
                setStatus('Vui lòng nhập đầy đủ họ tên và lời chúc của bạn.', true);
                return;
            }

            const prependSafeWish = (author, text) => {
                if (!wishListEl) return;
                const item = document.createElement('article');
                item.className = 'mayhen_invitation_wish_item';
                const strong = document.createElement('strong');
                strong.className = 'mayhen_invitation_wish_author';
                strong.textContent = author;
                const p = document.createElement('p');
                p.className = 'mayhen_invitation_wish_msg';
                p.textContent = text;
                item.appendChild(strong);
                item.appendChild(p);
                wishListEl.prepend(item);
            };

            if (!endpoint) {
                prependSafeWish(nameVal, messageVal);
                setStatus('Chế độ xem thử: Lời chúc đã hiển thị tạm thời. Khi xuất bản thiệp, lời chúc sẽ được lưu vĩnh viễn.');
                wishForm.reset();
                return;
            }

            isSubmittingWish = true;
            if (submitBtn) submitBtn.disabled = true;
            setStatus('Đang gửi lời chúc...');

            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        name: nameVal,
                        message: messageVal,
                    }),
                });

                const result = await res.json().catch(() => ({}));
                if (res.ok && result.success === true) {
                    prependSafeWish(nameVal, messageVal);
                    setStatus(result.message || 'Cảm ơn bạn đã gửi lời chúc tốt đẹp!');
                    wishForm.reset();
                } else {
                    setStatus(result.message || 'Không thể gửi lời chúc lúc này. Vui lòng thử lại.', true);
                }
            } catch {
                setStatus('Kết nối gián đoạn. Vui lòng thử lại sau.', true);
            } finally {
                isSubmittingWish = false;
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    /* =====================================================================
       10. SIGNATURE CANVAS (DPR-AWARE, STROKE BUFFERED, POINTER EVENTS)
       ===================================================================== */
    const sigCanvas = root.querySelector('.mayhen_invitation_signature_canvas');
    const sigPlaceholder = root.querySelector('.mayhen_invitation_sig_placeholder');
    const sigNameInput = root.querySelector('.mayhen_invitation_sig_name_input');
    const sigStatusEl = root.querySelector('[data-sig-status]');
    const sigPreviewBox = root.querySelector('[data-sig-preview-box]');
    const sigPreviewImg = sigPreviewBox?.querySelector('.mayhen_invitation_sig_preview_img');
    const sigDownloadLink = sigPreviewBox?.querySelector('[data-sig-download]');

    if (sigCanvas) {
        const ctx = sigCanvas.getContext('2d');
        const strokes = [];
        let currentStroke = null;
        let currentInk = '#2b4922';
        let drawing = false;

        const setSigStatus = (msg, isError = false) => {
            if (!sigStatusEl) return;
            sigStatusEl.textContent = msg;
            sigStatusEl.classList.toggle('mayhen_invitation_status_msg--error', isError);
        };

        const redrawAllStrokes = () => {
            if (!ctx) return;
            const dpr = Math.max(1, window.devicePixelRatio || 1);
            const w = sigCanvas.width / dpr;
            const h = sigCanvas.height / dpr;
            ctx.clearRect(0, 0, w, h);
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';

            strokes.forEach((stroke) => {
                if (stroke.points.length < 2) return;
                ctx.beginPath();
                ctx.strokeStyle = stroke.color;
                ctx.lineWidth = stroke.width;
                ctx.moveTo(stroke.points[0].x * w, stroke.points[0].y * h);
                for (let i = 1; i < stroke.points.length; i++) {
                    ctx.lineTo(stroke.points[i].x * w, stroke.points[i].y * h);
                }
                ctx.stroke();
            });
        };

        const resizeCanvas = () => {
            if (!ctx) return;
            const rect = sigCanvas.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return;
            const dpr = Math.max(1, window.devicePixelRatio || 1);
            sigCanvas.width = Math.round(rect.width * dpr);
            sigCanvas.height = Math.round(rect.height * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            redrawAllStrokes();
        };

        resizeCanvas();
        window.addEventListener('resize', resizeCanvas);

        const getNormPoint = (evt) => {
            const rect = sigCanvas.getBoundingClientRect();
            return {
                x: Math.max(0, Math.min(1, (evt.clientX - rect.left) / Math.max(1, rect.width))),
                y: Math.max(0, Math.min(1, (evt.clientY - rect.top) / Math.max(1, rect.height))),
            };
        };

        sigCanvas.addEventListener('pointerdown', (e) => {
            if (!ctx) return;
            resizeCanvas();
            drawing = true;
            sigCanvas.setPointerCapture?.(e.pointerId);
            const pt = getNormPoint(e);
            currentStroke = { color: currentInk, width: 2.6, points: [pt] };
            strokes.push(currentStroke);
            if (sigPlaceholder) sigPlaceholder.style.display = 'none';
        });

        sigCanvas.addEventListener('pointermove', (e) => {
            if (!drawing || !currentStroke || !ctx) return;
            const pt = getNormPoint(e);
            const prev = currentStroke.points[currentStroke.points.length - 1];
            currentStroke.points.push(pt);

            const dpr = Math.max(1, window.devicePixelRatio || 1);
            const w = sigCanvas.width / dpr;
            const h = sigCanvas.height / dpr;
            ctx.beginPath();
            ctx.strokeStyle = currentStroke.color;
            ctx.lineWidth = currentStroke.width;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.moveTo(prev.x * w, prev.y * h);
            ctx.lineTo(pt.x * w, pt.y * h);
            ctx.stroke();
        });

        const stopDrawing = () => {
            drawing = false;
            currentStroke = null;
        };

        sigCanvas.addEventListener('pointerup', stopDrawing);
        sigCanvas.addEventListener('pointercancel', stopDrawing);
        sigCanvas.addEventListener('pointerleave', stopDrawing);

        root.querySelectorAll('.mayhen_invitation_sig_dot').forEach((dot) => {
            dot.addEventListener('click', () => {
                root.querySelectorAll('.mayhen_invitation_sig_dot').forEach((d) => d.classList.remove('is-active'));
                dot.classList.add('is-active');
                currentInk = dot.dataset.ink || '#2b4922';
            });
        });

        const showPreviewPng = () => {
            const dataUrl = sigCanvas.toDataURL('image/png');
            if (sigPreviewImg) sigPreviewImg.src = dataUrl;
            if (sigDownloadLink) sigDownloadLink.href = dataUrl;
            sigPreviewBox?.classList.add('is-open');
            return dataUrl;
        };

        root.querySelector('[data-sig-action="clear"]')?.addEventListener('click', () => {
            strokes.length = 0;
            redrawAllStrokes();
            if (sigPlaceholder) sigPlaceholder.style.display = '';
            sigPreviewBox?.classList.remove('is-open');
            setSigStatus('');
        });

        root.querySelector('[data-sig-action="preview"]')?.addEventListener('click', () => {
            if (strokes.length === 0) {
                setSigStatus('Vui lòng ký tên vào khung trước khi xem trước.', true);
                return;
            }
            showPreviewPng();
            setSigStatus('Đã tạo bản xem trước chữ ký.');
        });

        let isSavingSig = false;
        root.querySelector('[data-sig-action="save"]')?.addEventListener('click', async () => {
            if (isSavingSig) return;
            if (strokes.length === 0) {
                setSigStatus('Vui lòng vẽ chữ ký của bạn trước khi lưu.', true);
                return;
            }

            const signerName = (
                sigNameInput?.value
                || root.querySelector('.mayhen_invitation_rsvp_input')?.value
                || root.dataset.guestName
                || ''
            ).trim();

            if (!signerName) {
                setSigStatus('Vui lòng nhập tên của bạn trước khi lưu chữ ký.', true);
                sigNameInput?.focus();
                return;
            }

            const dataUrl = showPreviewPng();
            const endpoint = root.dataset.signatureEndpoint || '';

            if (!endpoint) {
                setSigStatus('Chế độ xem thử: Chữ ký đã sẵn sàng tải PNG. Khi bạn tạo và xuất bản thiệp, chữ ký khách mời sẽ được lưu trực tiếp vào Sổ Ký Tên!');
                return;
            }

            isSavingSig = true;
            setSigStatus('Đang lưu chữ ký...');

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
                const result = await res.json().catch(() => ({}));
                if (res.ok && result.success === true) {
                    setSigStatus(result.message || 'Đã lưu chữ ký chúc phúc của bạn thành công!');
                } else {
                    setStatusFallback(result.message || 'Không thể lưu chữ ký lúc này.', true);
                }
            } catch {
                setSigStatus('Kết nối gián đoạn. Bạn vẫn có thể tải ảnh PNG chữ ký.', true);
            } finally {
                isSavingSig = false;
            }

            function setStatusFallback(msg, isErr) {
                setSigStatus(msg, isErr);
            }
        });
    }

    /* =====================================================================
       11. LIVE SYNC LISTENER FOR TEMPLATE-SPECIFIC DYNAMIC UPDATES
       ===================================================================== */
    function renderDresscodeSwatches(rawVal) {
        const container = root.querySelector('.mayhen_invitation_dresscode_swatches');
        if (!container) return;
        const colors = Array.isArray(rawVal)
            ? rawVal
            : String(rawVal || '').split(',').map((s) => s.trim()).filter((s) => /^#[0-9a-fA-F]{3,8}$/.test(s));
        if (colors.length === 0) return;

        container.textContent = '';
        colors.forEach((hex) => {
            const span = document.createElement('span');
            span.className = 'mayhen_invitation_dresscode_circle';
            span.title = hex;
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('viewBox', '0 0 58 58');
            svg.setAttribute('width', '100%');
            svg.setAttribute('height', '100%');
            svg.setAttribute('aria-hidden', 'true');
            const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            circle.setAttribute('cx', '29');
            circle.setAttribute('cy', '29');
            circle.setAttribute('r', '29');
            circle.setAttribute('fill', hex);
            svg.appendChild(circle);
            span.appendChild(svg);
            container.appendChild(span);
        });
    }

    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        const data = event.data;
        if (!data || typeof data !== 'object' || data.type !== 'MAYHEN_SYNC_INPUT') return;

        const cleanKey = String(data.key || '').replace(/^wedding\./, '').replace(/^extra_data\./, '');
        const val = data.value;

        if (cleanKey === 'dresscode_colors') {
            renderDresscodeSwatches(val);
        } else if (cleanKey === 'wedding_date' && typeof val === 'string' && val.trim()) {
            root.dataset.weddingDate = val.trim();
            window.updateMayhenCountdown(val.trim());
            window.renderMayhenWeddingCalendar(val.trim());
        } else if ((cleanKey === 'event_target_time' || cleanKey === 'party_time') && typeof val === 'string' && /^\d{1,2}:\d{2}$/.test(val.trim())) {
            root.dataset.targetTime = val.trim();
            if (root.dataset.weddingDate) {
                window.updateMayhenCountdown(root.dataset.weddingDate);
            }
        } else if (cleanKey === 'groom_name' && typeof val === 'string') {
            root.dataset.groomName = val.trim();
        } else if (cleanKey === 'bride_name' && typeof val === 'string') {
            root.dataset.brideName = val.trim();
        } else if (cleanKey === 'party_venue' && typeof val === 'string') {
            root.dataset.partyVenue = val.trim();
        } else if (cleanKey === 'event_party_address' && typeof val === 'string') {
            root.dataset.partyAddress = val.trim();
        }

        // Tên/địa điểm đổi: dựng lại link Google Calendar theo dữ liệu vừa cập nhật
        if (['groom_name', 'bride_name', 'party_venue', 'event_party_address'].includes(cleanKey) && root.dataset.weddingDate) {
            window.updateMayhenCountdown(root.dataset.weddingDate);
        }
    });
}

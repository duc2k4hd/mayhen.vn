/**
 * Thiên Thanh Ôm Vầng Mây — Mây Hẹn (mayhen.vn)
 * Pure Vanilla ES Module Interactive Controller
 * Zero external libraries, XSS-safe DOM rendering, Studio Live Sync compatible.
 */

const WEEKDAYS_VI = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];

function createToast(root) {
    const toastEl = root.querySelector('#mayhenToast');
    let timerId = null;

    return {
        show(message) {
            if (!toastEl) return;
            toastEl.textContent = String(message || '');
            toastEl.classList.add('is-shown');
            clearTimeout(timerId);
            timerId = setTimeout(() => {
                toastEl.classList.remove('is-shown');
            }, 2600);
        },
    };
}

function initAudio(root) {
    const audio = root.querySelector('[data-mayhen-audio]');
    const btn = root.querySelector('#mayhenMusicToggleBtn');

    const syncUi = (isPlaying) => {
        if (!btn) return;
        btn.classList.toggle('is-playing', Boolean(isPlaying));
        btn.setAttribute('aria-pressed', isPlaying ? 'true' : 'false');
    };

    if (!audio) {
        return { play: () => {}, pause: () => {} };
    }

    audio.addEventListener('play', () => syncUi(true));
    audio.addEventListener('pause', () => syncUi(false));
    audio.addEventListener('ended', () => syncUi(false));

    const play = () => {
        try {
            const p = audio.play();
            if (p && typeof p.catch === 'function') {
                p.catch(() => syncUi(false));
            }
        } catch {
            syncUi(false);
        }
    };

    const pause = () => {
        try {
            audio.pause();
        } catch {
            /* ignore */
        }
    };

    if (btn) {
        btn.addEventListener('click', () => {
            if (audio.paused) {
                play();
            } else {
                pause();
            }
        });
    }

    return { play, pause };
}

function initEnvelopeGate(root, isEmbed, autoOpened, audioCtrl) {
    const gate = root.querySelector('#mayhenOpeningGate');
    const openBtn = root.querySelector('#mayhenOpenEnvelopeBtn');

    if (isEmbed || autoOpened || !gate) {
        document.documentElement.classList.remove('mayhen_invitation_no_scroll');
        document.body.classList.remove('mayhen_invitation_no_scroll');
        if (gate) {
            gate.classList.add('is-opened');
        }
        root.classList.add('is-opened');
        return;
    }

    document.documentElement.classList.add('mayhen_invitation_no_scroll');
    document.body.classList.add('mayhen_invitation_no_scroll');

    const openEnvelope = () => {
        gate.classList.add('is-opened');
        root.classList.add('is-opened');
        document.documentElement.classList.remove('mayhen_invitation_no_scroll');
        document.body.classList.remove('mayhen_invitation_no_scroll');
        audioCtrl.play();
    };

    if (openBtn) {
        openBtn.addEventListener('click', openEnvelope);
    }
}

function initScrollReveal(root, isEmbed) {
    const items = Array.from(root.querySelectorAll('.mayhen_invitation_reveal'));
    if (
        isEmbed ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
        !('IntersectionObserver' in window)
    ) {
        items.forEach((el) => el.classList.add('mayhen_invitation_visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('mayhen_invitation_visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -24px 0px' }
    );

    items.forEach((el) => observer.observe(el));
}

function parseDateParts(dateStr) {
    // Studio truyền đối tượng Date (thành phần là ngày người dùng chọn)
    if (dateStr instanceof Date && !Number.isNaN(dateStr.getTime())) {
        return { year: dateStr.getFullYear(), month: dateStr.getMonth() + 1, day: dateStr.getDate() };
    }
    const match = String(dateStr || '').trim().match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
    if (match) {
        return {
            year: parseInt(match[1], 10),
            month: parseInt(match[2], 10),
            day: parseInt(match[3], 10),
        };
    }
    return { year: 2026, month: 12, day: 12 };
}

function initCountdownAndCalendar(root) {
    let countdownTimer = null;
    let currentDateStr = root.dataset.weddingDate || '2026-12-12';
    let currentTimeStr = root.dataset.weddingTime || '18:00';

    const daysEl = root.querySelector('#mayhenCdDays');
    const hoursEl = root.querySelector('#mayhenCdHours');
    const minsEl = root.querySelector('#mayhenCdMinutes');
    const secsEl = root.querySelector('#mayhenCdSeconds');

    const pad2 = (n) => String(Math.max(0, Math.floor(n))).padStart(2, '0');

    const updateDateTriplets = (dateStr) => {
        const { year, month, day } = parseDateParts(dateStr);
        const dt = new Date(year, month - 1, day);
        const weekday = WEEKDAYS_VI[dt.getDay()] || 'Thứ Bảy';
        const dayStr = pad2(day);
        const monthStr = `Tháng ${pad2(month)}`;
        const yearStr = String(year);

        const mapping = [
            ['#mayhenCeremonyWeekday', weekday],
            ['#mayhenReceptionWeekday', weekday],
            ['#mayhenCeremonyDay', dayStr],
            ['#mayhenReceptionDay', dayStr],
            ['#mayhenCeremonyMonth', monthStr],
            ['#mayhenReceptionMonth', monthStr],
            ['#mayhenCeremonyYear', yearStr],
            ['#mayhenReceptionYear', yearStr],
            ['#mayhenCalendarMonth', monthStr],
            ['#mayhenCalendarYear', yearStr],
        ];
        mapping.forEach(([sel, val]) => {
            const node = root.querySelector(sel);
            if (node) node.textContent = val;
        });
    };

    const renderCalendar = (dateStr) => {
        const grid = root.querySelector('#mayhenCalendarGrid');
        if (!grid) return;

        const { year, month, day } = parseDateParts(dateStr);
        updateDateTriplets(dateStr);

        while (grid.firstChild) {
            grid.removeChild(grid.firstChild);
        }

        const firstDay = new Date(year, month - 1, 1);
        const totalDays = new Date(year, month, 0).getDate();
        // Monday-first offset: Monday=0 .. Sunday=6
        const startOffset = (firstDay.getDay() + 6) % 7;

        for (let i = 0; i < startOffset; i += 1) {
            const empty = document.createElement('span');
            empty.className = 'mayhen_invitation_calendar_day';
            empty.setAttribute('aria-hidden', 'true');
            grid.appendChild(empty);
        }

        for (let d = 1; d <= totalDays; d += 1) {
            const cell = document.createElement('span');
            cell.className = 'mayhen_invitation_calendar_day';
            if (d === day) {
                cell.classList.add('mayhen_invitation_calendar_day--active');
                cell.setAttribute('aria-current', 'date');
            }
            cell.textContent = String(d);
            grid.appendChild(cell);
        }
    };

    const startCountdown = (dateStr, timeStr) => {
        currentDateStr = dateStr || currentDateStr;
        currentTimeStr = timeStr || currentTimeStr;
        const { year, month, day } = parseDateParts(currentDateStr);
        const timeMatch = String(currentTimeStr).match(/(\d{1,2}):(\d{2})/);
        const hh = timeMatch ? pad2(parseInt(timeMatch[1], 10)) : '18';
        const mm = timeMatch ? pad2(parseInt(timeMatch[2], 10)) : '00';
        const targetMs = new Date(`${year}-${pad2(month)}-${pad2(day)}T${hh}:${mm}:00+07:00`).getTime();

        const tick = () => {
            const diff = Math.max(0, targetMs - Date.now());
            const totalSec = Math.floor(diff / 1000);
            const days = Math.floor(totalSec / 86400);
            const hours = Math.floor((totalSec % 86400) / 3600);
            const mins = Math.floor((totalSec % 3600) / 60);
            const secs = totalSec % 60;

            if (daysEl) daysEl.textContent = pad2(days);
            if (hoursEl) hoursEl.textContent = pad2(hours);
            if (minsEl) minsEl.textContent = pad2(mins);
            if (secsEl) secsEl.textContent = pad2(secs);
        };

        clearInterval(countdownTimer);
        tick();
        countdownTimer = setInterval(tick, 1000);
    };

    window.renderMayhenWeddingCalendar = (dateStr) => {
        renderCalendar(dateStr || currentDateStr);
    };

    window.updateMayhenCountdown = (dateStr, timeStr) => {
        startCountdown(dateStr || currentDateStr, timeStr || currentTimeStr);
        renderCalendar(dateStr || currentDateStr);
    };

    renderCalendar(currentDateStr);
    startCountdown(currentDateStr, currentTimeStr);
}

function initAlbum(root) {
    const featuredImg = root.querySelector('#mayhenAlbumFeatured');
    const counterEl = root.querySelector('#mayhenAlbumCounter');
    const prevBtn = root.querySelector('#mayhenAlbumPrev');
    const nextBtn = root.querySelector('#mayhenAlbumNext');
    const stageBtn = root.querySelector('#mayhenAlbumStage');
    const thumbs = Array.from(root.querySelectorAll('.mayhen_invitation_album_thumb'));

    const lightbox = root.querySelector('#mayhenLightbox');
    const lightboxImg = root.querySelector('#mayhenLightboxImg');
    const lightboxClose = root.querySelector('#mayhenLightboxClose');

    if (!featuredImg || thumbs.length === 0) {
        return { refreshCurrent: () => {} };
    }

    let currentIdx = 0;

    const getThumbSrc = (idx) => {
        const img = thumbs[idx]?.querySelector('img');
        return img ? img.currentSrc || img.getAttribute('src') || '' : '';
    };

    const showIndex = (nextIdx) => {
        const total = thumbs.length;
        currentIdx = ((nextIdx % total) + total) % total;
        const src = getThumbSrc(currentIdx);
        if (src) {
            featuredImg.src = src;
            featuredImg.alt = `Ảnh album cưới ${currentIdx + 1}`;
        }
        if (counterEl) {
            counterEl.textContent = `${currentIdx + 1} / ${total}`;
        }
        thumbs.forEach((btn, idx) => {
            btn.classList.toggle('is-active', idx === currentIdx);
        });
    };

    if (prevBtn) prevBtn.addEventListener('click', () => showIndex(currentIdx - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => showIndex(currentIdx + 1));

    thumbs.forEach((btn, idx) => {
        btn.addEventListener('click', () => showIndex(idx));
    });

    const openLightbox = () => {
        if (!lightbox || !lightboxImg) return;
        lightboxImg.src = featuredImg.currentSrc || featuredImg.src;
        lightbox.classList.add('is-open');
    };

    const closeLightbox = () => {
        if (!lightbox) return;
        lightbox.classList.remove('is-open');
    };

    if (stageBtn) {
        stageBtn.addEventListener('click', openLightbox);
        stageBtn.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openLightbox();
            }
        });
    }

    if (lightboxClose) lightboxClose.addEventListener('click', closeLightbox);
    if (lightbox) {
        lightbox.addEventListener('click', (e) => {
            if (e.target === lightbox) closeLightbox();
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && lightbox?.classList.contains('is-open')) {
            closeLightbox();
        }
    });

    return {
        refreshCurrent: () => showIndex(currentIdx),
    };
}

function initGiftAndCopy(root, toast) {
    const toggleBtn = root.querySelector('#mayhenGiftToggleBtn');
    const panel = root.querySelector('#mayhenGiftPanel');

    if (toggleBtn && panel) {
        toggleBtn.addEventListener('click', () => {
            const isOpen = panel.classList.toggle('is-open');
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    const copyButtons = Array.from(root.querySelectorAll('[data-copy-target]'));
    copyButtons.forEach((btn) => {
        btn.addEventListener('click', async () => {
            const targetId = btn.getAttribute('data-copy-target');
            const targetEl = targetId ? root.querySelector(`#${targetId}`) : null;
            const text = (targetEl?.textContent || '').trim();
            if (!text) return;

            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const tmp = document.createElement('textarea');
                    tmp.value = text;
                    tmp.setAttribute('readonly', '');
                    tmp.style.position = 'fixed';
                    tmp.style.opacity = '0';
                    document.body.appendChild(tmp);
                    tmp.select();
                    document.execCommand('copy');
                    document.body.removeChild(tmp);
                }
                toast.show(`Đã sao chép số tài khoản: ${text}`);
            } catch {
                toast.show('Không thể sao chép tự động, bạn vui lòng chọn và sao chép thủ công.');
            }
        });
    });
}

function initRsvpForm(root, toast) {
    const form = root.querySelector('#mayhenRsvpForm');
    if (!form) return;

    const statusEl = root.querySelector('#mayhenRsvpStatus');
    const submitBtn = root.querySelector('#mayhenRsvpSubmitBtn');
    const pills = Array.from(form.querySelectorAll('.mayhen_invitation_radio_pill'));

    pills.forEach((pill) => {
        const radio = pill.querySelector('input[type="radio"]');
        if (!radio) return;
        radio.addEventListener('change', () => {
            pills.forEach((p) => {
                const r = p.querySelector('input[type="radio"]');
                p.classList.toggle('is-selected', Boolean(r && r.checked));
            });
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(form);
        const guestName = String(formData.get('guest_name') || '').trim();
        if (!guestName) {
            if (statusEl) statusEl.textContent = 'Vui lòng nhập họ và tên của bạn.';
            return;
        }

        const payload = {
            guest_name: guestName,
            attending_status: String(formData.get('attending_status') || 'attending'),
            adults_count: Math.max(1, parseInt(String(formData.get('adults_count') || '1'), 10) || 1),
            children_count: Math.max(0, parseInt(String(formData.get('children_count') || '0'), 10) || 0),
            wishes: String(formData.get('wishes') || '').trim(),
        };

        const endpoint = root.dataset.rsvpEndpoint || '';
        const isPreview = root.dataset.isPreview === '1';

        if (isPreview || !endpoint) {
            if (statusEl) statusEl.textContent = 'Cảm ơn bạn đã xác nhận tham dự (Chế độ xem thử).';
            toast.show('Đã ghi nhận xác nhận tham dự!');
            return;
        }

        if (submitBtn) submitBtn.disabled = true;
        if (statusEl) statusEl.textContent = 'Đang gửi xác nhận...';

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': root.dataset.csrfToken || '',
                },
                body: JSON.stringify(payload),
            });

            if (!res.ok) {
                throw new Error('Request failed');
            }
            if (statusEl) statusEl.textContent = 'Cảm ơn bạn! Xác nhận tham dự đã được gửi thành công.';
            toast.show('Gửi xác nhận tham dự thành công!');
        } catch {
            if (statusEl) statusEl.textContent = 'Có lỗi xảy ra khi gửi xác nhận, vui lòng thử lại.';
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
}

function initSignaturePad(root, toast) {
    const canvas = root.querySelector('#mayhenSignatureCanvas');
    const clearBtn = root.querySelector('#mayhenSigClearBtn');
    const previewBtn = root.querySelector('#mayhenSigPreviewBtn');
    const saveBtn = root.querySelector('#mayhenSigSaveBtn');
    const nameInput = root.querySelector('#mayhenSignatureName');
    const previewWrap = root.querySelector('#mayhenSigPreviewWrap');
    const previewImg = root.querySelector('#mayhenSigPreviewImg');
    const statusEl = root.querySelector('#mayhenSigStatus');

    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    let strokes = [];
    let currentStroke = null;
    let isDrawing = false;

    const redraw = () => {
        const rect = canvas.getBoundingClientRect();
        const width = Math.max(240, Math.round(rect.width));
        const height = Math.max(160, Math.round(rect.height));
        const dpr = Math.min(window.devicePixelRatio || 1, 2);

        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        ctx.clearRect(0, 0, width, height);
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.lineWidth = 2.4;
        ctx.strokeStyle = '#4a3a31';

        strokes.forEach((stroke) => {
            if (stroke.length === 0) return;
            ctx.beginPath();
            ctx.moveTo(stroke[0].x * width, stroke[0].y * height);
            for (let i = 1; i < stroke.length; i += 1) {
                ctx.lineTo(stroke[i].x * width, stroke[i].y * height);
            }
            ctx.stroke();
        });
    };

    const getPoint = (e) => {
        const rect = canvas.getBoundingClientRect();
        const width = Math.max(1, rect.width);
        const height = Math.max(1, rect.height);
        return {
            x: (e.clientX - rect.left) / width,
            y: (e.clientY - rect.top) / height,
            px: e.clientX - rect.left,
            py: e.clientY - rect.top,
        };
    };

    canvas.addEventListener('pointerdown', (e) => {
        isDrawing = true;
        canvas.setPointerCapture(e.pointerId);
        const pt = getPoint(e);
        currentStroke = [{ x: pt.x, y: pt.y }];
        strokes.push(currentStroke);
        ctx.beginPath();
        ctx.moveTo(pt.px, pt.py);
    });

    canvas.addEventListener('pointermove', (e) => {
        if (!isDrawing || !currentStroke) return;
        const pt = getPoint(e);
        currentStroke.push({ x: pt.x, y: pt.y });
        ctx.lineTo(pt.px, pt.py);
        ctx.stroke();
    });

    const endStroke = () => {
        isDrawing = false;
        currentStroke = null;
    };

    canvas.addEventListener('pointerup', endStroke);
    canvas.addEventListener('pointercancel', endStroke);
    window.addEventListener('resize', redraw);

    redraw();

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            strokes = [];
            redraw();
            if (previewWrap) previewWrap.classList.remove('is-visible');
            if (statusEl) statusEl.textContent = '';
        });
    }

    if (previewBtn) {
        previewBtn.addEventListener('click', () => {
            if (strokes.length === 0) {
                if (statusEl) statusEl.textContent = 'Hãy ký một nét bút trên khung giấy trước nhé.';
                return;
            }
            const dataUrl = canvas.toDataURL('image/png');
            if (previewImg) previewImg.src = dataUrl;
            if (previewWrap) previewWrap.classList.add('is-visible');
            if (statusEl) statusEl.textContent = 'Đã tạo ảnh xem trước chữ ký.';
        });
    }

    if (saveBtn) {
        saveBtn.addEventListener('click', async () => {
            if (strokes.length === 0) {
                if (statusEl) statusEl.textContent = 'Vui lòng ký tên lên khung giấy trước khi lưu.';
                return;
            }

            const guestName = (nameInput?.value || '').trim() || 'Khách mời';
            const signatureData = canvas.toDataURL('image/png');
            const endpoint = root.dataset.signatureEndpoint || '';
            const isPreview = root.dataset.isPreview === '1';

            if (isPreview || !endpoint) {
                if (statusEl) statusEl.textContent = 'Đã lưu chữ ký kỷ niệm của bạn (Chế độ xem thử).';
                toast.show('Đã lưu chữ ký kỷ niệm!');
                return;
            }

            saveBtn.disabled = true;
            if (statusEl) statusEl.textContent = 'Đang lưu chữ ký...';

            try {
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': root.dataset.csrfToken || '',
                    },
                    body: JSON.stringify({
                        guest_name: guestName,
                        signature_data: signatureData,
                    }),
                });

                if (!res.ok) throw new Error('Save signature failed');
                if (statusEl) statusEl.textContent = 'Cảm ơn bạn! Chữ ký đã được lưu vào sổ kỷ niệm.';
                toast.show('Lưu chữ ký thành công!');
            } catch {
                if (statusEl) statusEl.textContent = 'Không thể lưu chữ ký lúc này, vui lòng thử lại.';
            } finally {
                saveBtn.disabled = false;
            }
        });
    }
}

function initWishForm(root, toast) {
    const form = root.querySelector('#mayhenWishForm');
    const list = root.querySelector('#mayhenWishesList');
    if (!form || !list) return;

    const statusEl = root.querySelector('#mayhenWishStatus');
    const submitBtn = root.querySelector('#mayhenWishSubmitBtn');
    const assetBase = root.dataset.assetBase || '';

    const prependWishCard = (name, message) => {
        const article = document.createElement('article');
        article.className = 'mayhen_invitation_wish_note';

        const tape = document.createElement('img');
        tape.className = 'mayhen_invitation_wish_tape';
        tape.src = `${assetBase}/images/bang-keo-1.webp`;
        tape.alt = '';
        tape.setAttribute('aria-hidden', 'true');

        const textEl = document.createElement('p');
        textEl.className = 'mayhen_invitation_wish_text';
        textEl.textContent = message;

        const authorEl = document.createElement('p');
        authorEl.className = 'mayhen_invitation_wish_author';
        authorEl.textContent = name;

        article.appendChild(tape);
        article.appendChild(textEl);
        article.appendChild(authorEl);
        list.prepend(article);
    };

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const formData = new FormData(form);
        const name = String(formData.get('name') || '').trim();
        const message = String(formData.get('message') || '').trim();

        if (!name || !message) {
            if (statusEl) statusEl.textContent = 'Vui lòng nhập tên và lời chúc của bạn.';
            return;
        }

        const endpoint = root.dataset.wishEndpoint || '';
        const isPreview = root.dataset.isPreview === '1';

        if (isPreview || !endpoint) {
            prependWishCard(name, message);
            form.reset();
            if (statusEl) statusEl.textContent = 'Cảm ơn lời chúc ngọt ngào của bạn!';
            toast.show('Đã thêm lời chúc vào sổ lưu bút!');
            return;
        }

        if (submitBtn) submitBtn.disabled = true;
        if (statusEl) statusEl.textContent = 'Đang gửi lời chúc...';

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': root.dataset.csrfToken || '',
                },
                body: JSON.stringify({ name, message }),
            });

            if (!res.ok) throw new Error('Wish request failed');
            prependWishCard(name, message);
            form.reset();
            if (statusEl) statusEl.textContent = 'Cảm ơn bạn đã gửi lời chúc phúc!';
            toast.show('Gửi lời chúc thành công!');
        } catch {
            if (statusEl) statusEl.textContent = 'Có lỗi xảy ra khi gửi lời chúc, vui lòng thử lại.';
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });
}

function initLiveSyncListener(root, albumCtrl) {
    const getLastInitial = (name) => {
        const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
        const last = parts[parts.length - 1] || '';
        return last ? last.charAt(0).toUpperCase() : '';
    };

    const updateMonogram = () => {
        const waxInitials = root.querySelector('#mayhenWaxInitials');
        if (!waxInitials) return;
        const groomEl = root.querySelector('[data-sync-target="groom_name"]');
        const brideEl = root.querySelector('[data-sync-target="bride_name"]');
        const gInit = getLastInitial(groomEl?.textContent || 'H') || 'H';
        const bInit = getLastInitial(brideEl?.textContent || 'L') || 'L';
        waxInitials.textContent = `${gInit}&${bInit}`;
    };

    const renderDresscodeColors = (rawValue) => {
        const wrap = root.querySelector('#mayhenDresscodeSwatches');
        if (!wrap) return;
        let list = rawValue;
        if (typeof list === 'string') {
            try {
                list = JSON.parse(list);
            } catch {
                list = [];
            }
        }
        if (!Array.isArray(list) || list.length === 0) return;

        while (wrap.firstChild) {
            wrap.removeChild(wrap.firstChild);
        }

        list.forEach((item) => {
            const hex = typeof item === 'object' && item !== null ? item.hex || '#163324' : String(item);
            const label = typeof item === 'object' && item !== null ? item.name || '' : '';

            const box = document.createElement('div');
            box.className = 'mayhen_invitation_dresscode_item';

            const dot = document.createElement('span');
            dot.className = 'mayhen_invitation_dresscode_dot';
            dot.style.backgroundColor = hex;
            box.appendChild(dot);

            if (label) {
                const txt = document.createElement('span');
                txt.className = 'mayhen_invitation_dresscode_name';
                txt.textContent = label;
                box.appendChild(txt);
            }
            wrap.appendChild(box);
        });
    };

    window.addEventListener('message', (event) => {
        const data = event.data;
        if (!data || data.type !== 'MAYHEN_SYNC_INPUT') return;

        // Studio gửi tên trường trong `key`
        const field = String(data.key || data.field || '').replace(/^wedding\./, '').replace(/^extra_data\./, '');
        const { value } = data;
        if (field === 'wedding_date' && typeof value === 'string') {
            if (typeof window.updateMayhenCountdown === 'function') {
                window.updateMayhenCountdown(value);
            }
        } else if (field === 'wedding_time' && typeof value === 'string') {
            if (typeof window.updateMayhenCountdown === 'function') {
                window.updateMayhenCountdown(root.dataset.weddingDate, value);
            }
        } else if (field === 'groom_name' || field === 'bride_name') {
            setTimeout(updateMonogram, 20);
        } else if (field === 'dresscode_colors') {
            renderDresscodeColors(value);
        } else if (typeof field === 'string' && field.startsWith('album_photo_')) {
            setTimeout(() => albumCtrl.refreshCurrent(), 30);
        } else if (field === 'reception_map_url' && typeof value === 'string') {
            const link = root.querySelector('#mayhenReceptionMapLink');
            if (link && value.trim()) link.href = value.trim();
        } else if (field === 'ceremony_map_url' && typeof value === 'string') {
            const link = root.querySelector('#mayhenCeremonyMapLink');
            if (link && value.trim()) link.href = value.trim();
        }
    });
}

function initScrollTop(root) {
    const btn = root.querySelector('#mayhenScrollTopBtn');
    if (!btn) return;
    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('mayhenInvitationRoot');
    if (!root) return;

    const isEmbed = root.dataset.isEmbed === '1';
    const autoOpened = root.dataset.autoOpened === '1';
    const toast = createToast(root);
    const audioCtrl = initAudio(root);

    initEnvelopeGate(root, isEmbed, autoOpened, audioCtrl);
    initScrollReveal(root, isEmbed);
    initCountdownAndCalendar(root);
    const albumCtrl = initAlbum(root);
    initGiftAndCopy(root, toast);
    initRsvpForm(root, toast);
    initSignaturePad(root, toast);
    initWishForm(root, toast);
    initLiveSyncListener(root, albumCtrl);
    initScrollTop(root);
});

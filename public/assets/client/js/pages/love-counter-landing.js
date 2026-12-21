/* ==========================================================================
   TRANG LANDING ĐẾM NGÀY YÊU ONLINE (/dem-ngay-yeu)
   Thuật toán lịch Gregorian chuẩn múi giờ Asia/Ho_Chi_Minh (UTC+7)
   100% Pure Vanilla JS ES Module — Không gửi dữ liệu cá nhân lên server
   ========================================================================== */

const VN_TIMEZONE = 'Asia/Ho_Chi_Minh';
const MS_PER_UTC_DAY = 86400000;

function formatVi(num) {
    return new Intl.NumberFormat('vi-VN').format(num);
}

function pad2(n) {
    return String(n).padStart(2, '0');
}

function isLeapYear(year) {
    return (year % 4 === 0 && year % 100 !== 0) || year % 400 === 0;
}

function daysInMonth(year, month) {
    return new Date(Date.UTC(year, month, 0)).getUTCDate();
}

/**
 * Phân tích nghiêm ngặt chuỗi YYYY-MM-DD (chặn ngày ảo như 2025-02-29).
 * Trả về { year, month, day, utcMs } hoặc null.
 */
function parseStrictIsoDate(iso) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || '').trim());
    if (!m) return null;
    const year = Number(m[1]);
    const month = Number(m[2]);
    const day = Number(m[3]);
    if (year < 1900 || year > 2100 || month < 1 || month > 12) return null;
    if (day < 1 || day > daysInMonth(year, month)) return null;
    return { year, month, day, utcMs: Date.UTC(year, month - 1, day) };
}

function formatUtcDateVn(utcMs) {
    const d = new Date(utcMs);
    return `${pad2(d.getUTCDate())}/${pad2(d.getUTCMonth() + 1)}/${d.getUTCFullYear()}`;
}

function addDaysUtc(utcMs, days) {
    return utcMs + days * MS_PER_UTC_DAY;
}

/**
 * Kỷ niệm theo năm lịch (quy ước nhất quán: 29/02 trong năm không nhuận -> 28/02).
 */
function addCalendarYearsUtc(startParts, years) {
    const targetYear = startParts.year + years;
    const month = startParts.month;
    let day = startParts.day;
    if (month === 2 && day === 29 && !isLeapYear(targetYear)) {
        day = 28;
    }
    return Date.UTC(targetYear, month - 1, day);
}

function getTodayVnParts(fallbackIso) {
    try {
        const parts = new Intl.DateTimeFormat('en-CA', {
            timeZone: VN_TIMEZONE,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
        }).formatToParts(new Date());
        const map = {};
        parts.forEach((p) => { map[p.type] = p.value; });
        const parsed = parseStrictIsoDate(`${map.year}-${map.month}-${map.day}`);
        if (parsed) return parsed;
    } catch (_e) {}
    return parseStrictIsoDate(fallbackIso) || parseStrictIsoDate(new Date().toISOString().slice(0, 10));
}

function getCurrentVnTimeString() {
    try {
        return new Intl.DateTimeFormat('vi-VN', {
            timeZone: VN_TIMEZONE,
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false,
        }).format(new Date());
    } catch (_e) {
        const now = new Date();
        return `${pad2(now.getHours())}:${pad2(now.getMinutes())}:${pad2(now.getSeconds())}`;
    }
}

/**
 * Tính hiệu năm - tháng - ngày theo lịch Gregorian thực tế.
 */
function diffCalendarYmd(start, ref) {
    let years = ref.year - start.year;
    let months = ref.month - start.month;
    let days = ref.day - start.day;

    if (days < 0) {
        const prevMonth = ref.month === 1 ? 12 : ref.month - 1;
        const prevYear = ref.month === 1 ? ref.year - 1 : ref.year;
        days += daysInMonth(prevYear, prevMonth);
        months -= 1;
    }
    if (months < 0) {
        months += 12;
        years -= 1;
    }
    return { years: Math.max(0, years), months: Math.max(0, months), days: Math.max(0, days) };
}

/**
 * Bắn sự kiện GA4 / GTM ẩn danh (KHÔNG bao giờ gửi ngày bắt đầu yêu hay dữ liệu cá nhân).
 */
function trackLoveEvent(eventName, extraParams = {}) {
    try {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({
            event: eventName,
            tool_name: 'love_counter',
            ...extraParams,
        });
    } catch (_e) {}
}

async function copyTextSafely(text) {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
            return true;
        }
    } catch (_e) {}
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    let ok = false;
    try { ok = document.execCommand('copy'); } catch (_e) {}
    document.body.removeChild(ta);
    return ok;
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('mayhenLoveLandingRoot');
    if (!root) return;

    const fallbackTodayIso = root.getAttribute('data-today-vn') || '';
    const coupleStartDateIso = root.getAttribute('data-couple-start-date') || '';
    const filterBtns = document.querySelectorAll('[data-milestone-filter]');
    const milestoneRows = Array.from(document.querySelectorAll('#mayhenLoveMilestonesTable tbody tr'));
    let milestoneTracked = false;

    // 1. Lightbox phóng to 10 ảnh giao diện Máy tính & Điện thoại
    const lightbox = document.getElementById('mayhenLoveSeoLightbox');
    const lightboxImg = document.getElementById('mayhenLoveSeoLightboxImg');
    const lightboxCaption = document.getElementById('mayhenLoveSeoLightboxCaption');

    function closeSeoLightbox() {
        if (!lightbox || lightbox.hidden) return;
        lightbox.hidden = true;
        document.body.classList.remove('mayhen_love_modal_open');
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-love-lightbox-src]');
        if (trigger && lightbox && lightboxImg) {
            event.preventDefault();
            lightboxImg.src = trigger.getAttribute('data-love-lightbox-src') || '';
            lightboxImg.alt = trigger.getAttribute('data-love-lightbox-caption') || 'Ảnh giao diện Đếm Ngày Yêu';
            if (lightboxCaption) {
                lightboxCaption.textContent = trigger.getAttribute('data-love-lightbox-caption') || '';
            }
            lightbox.hidden = false;
            document.body.classList.add('mayhen_love_modal_open');
            return;
        }
        if (event.target.closest('[data-love-lightbox-close]') || event.target === lightbox) {
            event.preventDefault();
            closeSeoLightbox();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSeoLightbox();
        }
    });

    // 2. Lọc bảng 16 cột mốc (hoạt động cho cả khách lẫn cặp đôi đã ghép nối)
    filterBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const filter = btn.getAttribute('data-milestone-filter') || 'all';
            filterBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-pressed', String(active));
            });
            milestoneRows.forEach((row) => {
                const type = row.getAttribute('data-milestone-type');
                row.hidden = filter !== 'all' && type !== filter;
            });
            if (!milestoneTracked) {
                milestoneTracked = true;
                trackLoveEvent('love_milestone_viewed', { filter });
            }
        });
    });

    // Theo dõi mở FAQ & nhấn CTA (ẩn danh)
    document.querySelectorAll('#mayhenLoveFaqList details').forEach((item) => {
        item.addEventListener('toggle', () => {
            if (item.open) {
                trackLoveEvent('love_counter_faq_opened', {
                    faq_index: Number(item.getAttribute('data-faq-index') || 0),
                });
            }
        });
    });

    document.querySelectorAll('[data-love-signup-cta]').forEach((link) => {
        link.addEventListener('click', () => {
            trackLoveEvent('love_counter_signup_clicked', {
                placement: link.getAttribute('data-love-signup-cta') || 'unknown',
            });
        });
    });

    // 3. Nếu tài khoản đã có cặp đôi (không hiển thị form nhập ngày), tự điền sẵn 16 cột mốc thật của hai bạn
    const dateInput = document.getElementById('mayhenLoveCalcDate');
    if (!dateInput) {
        if (coupleStartDateIso) {
            const startParts = parseStrictIsoDate(coupleStartDateIso);
            const todayParts = getTodayVnParts(fallbackTodayIso);
            if (startParts && todayParts && startParts.utcMs <= todayParts.utcMs) {
                milestoneRows.forEach((row) => {
                    const type = row.getAttribute('data-milestone-type');
                    const value = Number(row.getAttribute('data-milestone-value') || 0);
                    const targetUtc = type === 'calendar_years'
                        ? addCalendarYearsUtc(startParts, value)
                        : addDaysUtc(startParts.utcMs, value);
                    const diffDays = Math.round((targetUtc - todayParts.utcMs) / MS_PER_UTC_DAY);
                    const dateCell = row.querySelector('[data-milestone-date]');
                    const statusCell = row.querySelector('[data-milestone-status]');
                    if (dateCell) dateCell.textContent = formatUtcDateVn(targetUtc);
                    if (statusCell) {
                        if (diffDays < 0) {
                            statusCell.innerHTML = '<span class="mayhen_love_status_pill is-reached">Đã đạt</span>';
                        } else if (diffDays === 0) {
                            statusCell.innerHTML = '<span class="mayhen_love_status_pill is-today">Hôm nay</span>';
                        } else {
                            statusCell.innerHTML = `<span class="mayhen_love_status_pill is-upcoming">Sắp tới · còn ${formatVi(diffDays)} ngày</span>`;
                        }
                    }
                });
            }
        }
        trackLoveEvent('love_counter_view');
        return;
    }

    const sampleBtn = document.getElementById('mayhenLoveSampleBtn');
    const resetBtn = document.getElementById('mayhenLoveResetBtn');
    const customInput = document.getElementById('mayhenLoveCustomMilestone');
    const errorEl = document.getElementById('mayhenLoveCalcError');
    const emptyStateEl = document.getElementById('mayhenLoveEmptyState');
    const resultAreaEl = document.getElementById('mayhenLoveResultArea');
    const daysEl = document.getElementById('mayhenLoveCalcDays');
    const daysUnitEl = document.getElementById('mayhenLoveCalcDaysUnit');
    const breakdownEl = document.getElementById('mayhenLoveCalcBreakdown');
    const weeksEl = document.getElementById('mayhenLoveCalcWeeks');
    const nextEl = document.getElementById('mayhenLoveCalcNext');
    const nextMetaEl = document.getElementById('mayhenLoveCalcNextMeta');
    const liveClockEl = document.getElementById('mayhenLoveLiveClock');
    const customResultEl = document.getElementById('mayhenLoveCustomResult');
    const copyBtn = document.getElementById('mayhenLoveCopyBtn');
    const shareBtn = document.getElementById('mayhenLoveShareBtn');
    const copyFeedbackEl = document.getElementById('mayhenLoveCopyFeedback');
    const modeBtns = document.querySelectorAll('[data-count-mode]');

    let inclusiveDayOne = false;
    let lastSummary = null;
    let clockTimerId = null;
    let feedbackTimerId = null;

    trackLoveEvent('love_counter_view');

    function showError(message) {
        if (!errorEl) return;
        errorEl.textContent = message;
        errorEl.hidden = false;
    }

    function clearError() {
        if (!errorEl) return;
        errorEl.textContent = '';
        errorEl.hidden = true;
    }

    function showFeedback(message) {
        if (!copyFeedbackEl) return;
        copyFeedbackEl.textContent = message;
        if (feedbackTimerId) window.clearTimeout(feedbackTimerId);
        feedbackTimerId = window.setTimeout(() => {
            copyFeedbackEl.textContent = '';
            feedbackTimerId = null;
        }, 3200);
    }

    function stopClock() {
        if (clockTimerId !== null) {
            window.clearInterval(clockTimerId);
            clockTimerId = null;
        }
    }

    function startClock() {
        if (!liveClockEl) return;
        const tick = () => {
            liveClockEl.textContent = getCurrentVnTimeString();
        };
        tick();
        if (clockTimerId === null) {
            clockTimerId = window.setInterval(tick, 1000);
        }
    }

    function resetMilestonesTable() {
        milestoneRows.forEach((row) => {
            const dateCell = row.querySelector('[data-milestone-date]');
            const statusCell = row.querySelector('[data-milestone-status]');
            if (dateCell) dateCell.textContent = 'Chọn ngày để xem';
            if (statusCell) {
                statusCell.innerHTML = '<span class="mayhen_love_status_pill is-idle">Chờ chọn ngày</span>';
            }
        });
    }

    function updateCustomMilestone(startParts, todayParts) {
        if (!customInput || !customResultEl) return;
        const raw = customInput.value.trim();
        if (!raw) {
            customResultEl.hidden = true;
            customResultEl.textContent = '';
            return;
        }
        const targetDays = parseInt(raw, 10);
        if (Number.isNaN(targetDays) || targetDays < 1 || targetDays > 36500) {
            customResultEl.hidden = false;
            customResultEl.textContent = 'Vui lòng nhập số ngày cột mốc hợp lệ từ 1 đến 36.500.';
            return;
        }
        const offset = inclusiveDayOne ? Math.max(0, targetDays - 1) : targetDays;
        const targetUtc = addDaysUtc(startParts.utcMs, offset);
        const diffDays = Math.round((targetUtc - todayParts.utcMs) / MS_PER_UTC_DAY);
        const dateStr = formatUtcDateVn(targetUtc);

        let statusText = '';
        if (diffDays < 0) {
            statusText = `Đã đạt (cách đây ${formatVi(Math.abs(diffDays))} ngày)`;
        } else if (diffDays === 0) {
            statusText = 'Chính là hôm nay!';
        } else {
            statusText = `Còn ${formatVi(diffDays)} ngày nữa`;
        }
        customResultEl.hidden = false;
        customResultEl.textContent = `Cột mốc ${formatVi(targetDays)} ngày: ${dateStr} — ${statusText}.`;
    }

    function calculateAndRender(source = 'input') {
        const val = dateInput.value.trim();
        if (!val) {
            clearError();
            stopClock();
            lastSummary = null;
            if (emptyStateEl) emptyStateEl.hidden = false;
            if (resultAreaEl) resultAreaEl.hidden = true;
            if (resetBtn) resetBtn.disabled = true;
            resetMilestonesTable();
            return;
        }

        const startParts = parseStrictIsoDate(val);
        const todayParts = getTodayVnParts(fallbackTodayIso);

        if (!startParts || !todayParts) {
            showError('Ngày không hợp lệ. Vui lòng chọn đúng định dạng ngày/tháng/năm (từ 1900 trở đi).');
            return;
        }

        if (startParts.utcMs > todayParts.utcMs) {
            showError(`Ngày bắt đầu yêu không thể lớn hơn hôm nay (${formatUtcDateVn(todayParts.utcMs)}).`);
            return;
        }

        clearError();

        const elapsedDays = Math.round((todayParts.utcMs - startParts.utcMs) / MS_PER_UTC_DAY);
        const displayDays = inclusiveDayOne ? elapsedDays + 1 : elapsedDays;
        const totalWeeks = Math.floor(elapsedDays / 7);
        const remDays = elapsedDays % 7;
        const ymd = diffCalendarYmd(startParts, todayParts);

        // Cập nhật bảng 16 cột mốc động & tìm mốc kế tiếp gần nhất
        let nextMilestone = null;

        milestoneRows.forEach((row) => {
            const type = row.getAttribute('data-milestone-type') || 'fixed_days';
            const value = parseInt(row.getAttribute('data-milestone-value') || '0', 10);
            const label = row.querySelector('td strong')?.textContent?.trim() || '';
            const targetUtc = type === 'calendar_years'
                ? addCalendarYearsUtc(startParts, value)
                : addDaysUtc(startParts.utcMs, inclusiveDayOne ? Math.max(0, value - 1) : value);

            const diffDays = Math.round((targetUtc - todayParts.utcMs) / MS_PER_UTC_DAY);
            const dateStr = formatUtcDateVn(targetUtc);

            const dateCell = row.querySelector('[data-milestone-date]');
            const statusCell = row.querySelector('[data-milestone-status]');
            if (dateCell) dateCell.textContent = dateStr;
            if (statusCell) {
                if (diffDays < 0) {
                    statusCell.innerHTML = '<span class="mayhen_love_status_pill is-reached">Đã đạt</span>';
                } else if (diffDays === 0) {
                    statusCell.innerHTML = '<span class="mayhen_love_status_pill is-today">Hôm nay</span>';
                } else {
                    statusCell.innerHTML = `<span class="mayhen_love_status_pill is-upcoming">Sắp tới · còn ${formatVi(diffDays)} ngày</span>`;
                }
            }

            if (diffDays >= 0 && (!nextMilestone || diffDays < nextMilestone.diffDays)) {
                nextMilestone = { label, dateStr, diffDays };
            }
        });

        if (!nextMilestone) {
            const nextRound = (Math.floor(displayDays / 500) + 1) * 500;
            const offset = inclusiveDayOne ? Math.max(0, nextRound - 1) : nextRound;
            const targetUtc = addDaysUtc(startParts.utcMs, offset);
            nextMilestone = {
                label: `${formatVi(nextRound)} ngày`,
                dateStr: formatUtcDateVn(targetUtc),
                diffDays: Math.max(0, Math.round((targetUtc - todayParts.utcMs) / MS_PER_UTC_DAY)),
            };
        }

        if (daysEl) daysEl.textContent = formatVi(displayDays);
        if (daysUnitEl) {
            daysUnitEl.textContent = inclusiveDayOne ? 'ngày bên nhau (tính từ ngày 1)' : 'ngày đã trôi qua (tính từ ngày 0)';
        }
        if (breakdownEl) {
            breakdownEl.textContent = `${ymd.years} năm · ${ymd.months} tháng · ${ymd.days} ngày`;
        }
        if (weeksEl) {
            weeksEl.textContent = remDays > 0 ? `${formatVi(totalWeeks)} tuần ${remDays} ngày` : `${formatVi(totalWeeks)} tuần`;
        }
        if (nextEl) nextEl.textContent = `Kỷ niệm ${nextMilestone.label}`;
        if (nextMetaEl) {
            nextMetaEl.textContent = nextMilestone.diffDays === 0
                ? `Hôm nay (${nextMilestone.dateStr})`
                : `Còn ${formatVi(nextMilestone.diffDays)} ngày · ${nextMilestone.dateStr}`;
        }

        updateCustomMilestone(startParts, todayParts);

        if (emptyStateEl) emptyStateEl.hidden = true;
        if (resultAreaEl) resultAreaEl.hidden = false;
        if (resetBtn) resetBtn.disabled = false;

        startClock();

        lastSummary = {
            displayDays,
            modeLabel: inclusiveDayOne ? 'Ngày 1' : 'Ngày 0',
            ymd,
            totalWeeks,
            nextMilestone,
        };

        if (source === 'date_change' || source === 'sample') {
            trackLoveEvent('love_counter_date_selected', { count_mode: inclusiveDayOne ? 'day_1' : 'day_0' });
        }
        trackLoveEvent('love_counter_calculated', { count_mode: inclusiveDayOne ? 'day_1' : 'day_0' });
    }

    function buildShareText() {
        if (!lastSummary) return '';
        const { displayDays, ymd, totalWeeks, nextMilestone } = lastSummary;
        const nextLine = nextMilestone.diffDays === 0
            ? `Cột mốc hôm nay: Kỷ niệm ${nextMilestone.label}`
            : `Cột mốc sắp tới: Kỷ niệm ${nextMilestone.label} (còn ${formatVi(nextMilestone.diffDays)} ngày)`;
        return `Chúng mình đã bên nhau ${formatVi(displayDays)} ngày (${ymd.years} năm, ${ymd.months} tháng, ${ymd.days} ngày · ${formatVi(totalWeeks)} tuần). ${nextLine}. Tính miễn phí tại mayhen.vn/dem-ngay-yeu`;
    }

    // Event bindings
    dateInput.addEventListener('change', () => calculateAndRender('date_change'));
    dateInput.addEventListener('input', () => {
        if (/^\d{4}-\d{2}-\d{2}$/.test(dateInput.value.trim())) {
            calculateAndRender('date_change');
        }
    });

    if (customInput) {
        customInput.addEventListener('input', () => {
            if (dateInput.value.trim()) calculateAndRender('custom_milestone');
        });
    }

    modeBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const mode = btn.getAttribute('data-count-mode');
            inclusiveDayOne = mode === 'one';
            modeBtns.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-pressed', String(active));
            });
            if (dateInput.value.trim()) {
                calculateAndRender('mode_switch');
            }
        });
    });

    if (sampleBtn) {
        sampleBtn.addEventListener('click', () => {
            dateInput.value = '2024-02-14';
            calculateAndRender('sample');
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            dateInput.value = '';
            if (customInput) customInput.value = '';
            if (customResultEl) {
                customResultEl.hidden = true;
                customResultEl.textContent = '';
            }
            calculateAndRender('reset');
            trackLoveEvent('love_counter_reset');
            dateInput.focus();
        });
    }

    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            const text = buildShareText();
            if (!text) return;
            const ok = await copyTextSafely(text);
            showFeedback(ok ? 'Đã sao chép kết quả vào bộ nhớ tạm.' : 'Không thể sao chép tự động trên trình duyệt này.');
            if (ok) trackLoveEvent('love_counter_result_copied');
        });
    }

    if (shareBtn) {
        shareBtn.addEventListener('click', async () => {
            const text = buildShareText();
            if (!text) return;
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: 'Kết quả Đếm Ngày Yêu',
                        text,
                        url: 'https://mayhen.vn/dem-ngay-yeu',
                    });
                    trackLoveEvent('love_counter_shared', { share_method: 'web_share' });
                    return;
                } catch (_e) {}
            }
            const ok = await copyTextSafely(text);
            showFeedback(ok ? 'Đã sao chép nội dung để bạn dán gửi Zalo hoặc Messenger.' : 'Không thể chia sẻ tự động.');
            if (ok) trackLoveEvent('love_counter_shared', { share_method: 'clipboard_fallback' });
        });
    }

    // Video Demo Showcase 1080p 60fps: tự phát khi cuộn vào khung hình (tắt tiếng), hỗ trợ bật tiếng & toàn màn hình
    const demoVideo = document.getElementById('mayhenLoveDemoVideo');
    const videoFrame = demoVideo?.closest('.mayhen_love_video_frame');
    const centerPlayBtn = document.getElementById('mayhenLoveVideoCenterBtn');
    const playBtn = document.getElementById('mayhenLoveVideoPlayBtn');
    const playLabel = document.getElementById('mayhenLoveVideoPlayLabel');
    const muteBtn = document.getElementById('mayhenLoveVideoMuteBtn');
    const muteLabel = document.getElementById('mayhenLoveVideoMuteLabel');
    const fsBtn = document.getElementById('mayhenLoveVideoFsBtn');
    const timeEl = document.getElementById('mayhenLoveVideoTime');
    const progressEl = document.getElementById('mayhenLoveVideoProgress');

    if (demoVideo && videoFrame) {
        let userPaused = false;
        const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        const fmtTime = (sec) => {
            const s = Math.max(0, Math.floor(Number(sec) || 0));
            const m = Math.floor(s / 60);
            const r = s % 60;
            return `${m}:${r < 10 ? '0' : ''}${r}`;
        };

        const syncVideoUi = () => {
            const playing = !demoVideo.paused && !demoVideo.ended;
            videoFrame.classList.toggle('is-playing', playing);
            videoFrame.classList.toggle('is-unmuted', !demoVideo.muted);
            if (playLabel) playLabel.textContent = playing ? 'Tạm dừng' : 'Phát';
            if (muteLabel) muteLabel.textContent = demoVideo.muted ? 'Bật tiếng' : 'Tắt tiếng';
        };

        const togglePlay = () => {
            if (demoVideo.paused || demoVideo.ended) {
                userPaused = false;
                demoVideo.play().catch(() => {});
            } else {
                userPaused = true;
                demoVideo.pause();
            }
        };

        videoFrame.addEventListener('click', (ev) => {
            if (ev.target.closest('.mayhen_love_video_controls')) return;
            togglePlay();
        });
        centerPlayBtn?.addEventListener('click', (ev) => {
            ev.stopPropagation();
            togglePlay();
        });
        playBtn?.addEventListener('click', (ev) => {
            ev.stopPropagation();
            togglePlay();
        });
        muteBtn?.addEventListener('click', (ev) => {
            ev.stopPropagation();
            demoVideo.muted = !demoVideo.muted;
            if (!demoVideo.muted && demoVideo.paused) {
                userPaused = false;
                demoVideo.play().catch(() => {});
            }
            syncVideoUi();
        });
        fsBtn?.addEventListener('click', (ev) => {
            ev.stopPropagation();
            if (document.fullscreenElement) {
                document.exitFullscreen?.().catch(() => {});
            } else if (videoFrame.requestFullscreen) {
                videoFrame.requestFullscreen().catch(() => {});
            } else if (demoVideo.webkitEnterFullscreen) {
                demoVideo.webkitEnterFullscreen();
            }
        });

        demoVideo.addEventListener('play', syncVideoUi);
        demoVideo.addEventListener('pause', syncVideoUi);
        demoVideo.addEventListener('volumechange', syncVideoUi);
        demoVideo.addEventListener('timeupdate', () => {
            const dur = demoVideo.duration || 27;
            if (progressEl) {
                progressEl.style.width = `${Math.min(100, (demoVideo.currentTime / dur) * 100).toFixed(2)}%`;
            }
            if (timeEl) {
                timeEl.textContent = `${fmtTime(demoVideo.currentTime)} / ${fmtTime(dur)}`;
            }
        });

        if (!prefersReduced && 'IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting && !userPaused) {
                        demoVideo.play().catch(() => {});
                    } else if (!entry.isIntersecting && !demoVideo.paused) {
                        demoVideo.pause();
                    }
                });
            }, { threshold: 0.45 });
            io.observe(videoFrame);
        }

        syncVideoUi();
    }

    // Dọn dẹp interval tránh rò rỉ bộ nhớ
    window.addEventListener('pagehide', stopClock);
});

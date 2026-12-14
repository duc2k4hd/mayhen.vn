/**
 * MAYHEN.VN — AI CURATED INVITATION WIZARD JAVASCRIPT (V2)
 * Live Mini-Card Preview + Smart Validation (Zero alert())
 */

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('curatedWizardForm');
    const submitBtn = document.getElementById('submitCuratedBtn');
    const inlineError = document.getElementById('wizardInlineError');

    if (!form || !submitBtn) return;

    const groomInput = document.getElementById('groom_name');
    const brideInput = document.getElementById('bride_name');
    const dateInput = document.getElementById('wedding_date');
    const timeInput = document.getElementById('party_time');
    const venueInput = document.getElementById('venue_name');

    const summaryCouple = document.getElementById('summaryCoupleText');
    const summaryStyle = document.getElementById('summaryStyleText');
    const summaryPalette = document.getElementById('summaryPaletteText');
    const summaryLayout = document.getElementById('summaryLayoutText');

    const miniCard = document.getElementById('wizardMiniCard');
    const miniGroom = document.getElementById('miniCardGroom');
    const miniBride = document.getElementById('miniCardBride');
    const miniCeremony = document.getElementById('miniCardCeremony');
    const miniDate = document.getElementById('miniCardDate');
    const miniVenue = document.getElementById('miniCardVenue');

    const styleNames = {
        romantic: 'Lãng Mạn & Bay Bổng',
        minimal: 'Tối Giản & Hiện Đại',
        editorial: 'Tạp Chí & Thời Thượng',
        traditional: 'Truyền Thống & Chuẩn Mực',
    };

    function formatDisplayDate(iso) {
        const m = String(iso || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!m) return '20 · 12 · 2026';
        return `${m[3]} · ${m[2]} · ${m[1]}`;
    }

    function showInlineError(msg) {
        if (!inlineError) return;
        inlineError.textContent = msg;
        inlineError.style.display = 'block';
        inlineError.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function clearInlineError() {
        if (inlineError) inlineError.style.display = 'none';
    }

    function updateLivePreview() {
        const groom = (groomInput?.value || '').trim() || 'Minh Tuấn';
        const bride = (brideInput?.value || '').trim() || 'Thu Hà';
        const venue = (venueInput?.value || '').trim() || 'Trung Tâm Tiệc Cưới Ngân Hà';

        if (summaryCouple) summaryCouple.textContent = `${groom} & ${bride}`;
        if (miniGroom) miniGroom.textContent = groom;
        if (miniBride) miniBride.textContent = bride;
        if (miniVenue) miniVenue.textContent = venue;

        const selectedCeremony = form.querySelector('input[name="ceremony_type"]:checked');
        if (miniCeremony && selectedCeremony) {
            miniCeremony.textContent = selectedCeremony.value;
        }

        if (miniDate && dateInput) {
            miniDate.textContent = formatDisplayDate(dateInput.value);
        }

        const selectedStyle = form.querySelector('input[name="style"]:checked');
        if (summaryStyle && selectedStyle && styleNames[selectedStyle.value]) {
            summaryStyle.textContent = styleNames[selectedStyle.value];
        }

        const selectedPalette = form.querySelector('input[name="palette"]:checked');
        if (selectedPalette) {
            if (summaryPalette) {
                summaryPalette.textContent = selectedPalette.dataset.name || selectedPalette.value;
            }
            if (miniCard) {
                miniCard.style.setProperty('--mc-primary', selectedPalette.dataset.primary || '#85182A');
                miniCard.style.setProperty('--mc-accent', selectedPalette.dataset.accent || '#CFA860');
                miniCard.style.setProperty('--mc-bg', selectedPalette.dataset.bg || '#FAF7F2');
            }
        }

        const selectedMode = form.querySelector('input[name="layout_mode"]:checked');
        if (summaryLayout && selectedMode) {
            summaryLayout.textContent = selectedMode.value === 'full_10'
                ? '10 Mục Đầy Đủ (Có Xác Nhận & QR)'
                : '7 Mục Tinh Gọn (Có Album 10 Ảnh)';
        }
    }

    // Event bindings
    [groomInput, brideInput, dateInput, venueInput].forEach((el) => {
        if (el) el.addEventListener('input', () => { clearInlineError(); updateLivePreview(); });
    });

    form.querySelectorAll('input[type="radio"]').forEach((r) => {
        r.addEventListener('change', () => { clearInlineError(); updateLivePreview(); });
    });

    // Quick time buttons
    document.querySelectorAll('[data-set-time]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (timeInput) timeInput.value = btn.getAttribute('data-set-time') || '18:00';
        });
    });

    // Step pill active state on click
    const stepPills = document.querySelectorAll('.step_pill');
    stepPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            stepPills.forEach((p) => p.classList.remove('is-active'));
            pill.classList.add('is-active');
        });
    });

    updateLivePreview();

    // Form submit guard + Staged AI Crafting Preparation Overlay
    let isSubmitting = false;
    form.addEventListener('submit', (e) => {
        if (isSubmitting) {
            e.preventDefault();
            return;
        }

        const groomName = (groomInput?.value || '').trim();
        const brideName = (brideInput?.value || '').trim();

        if (!groomName || !brideName) {
            e.preventDefault();
            showInlineError('Vui lòng nhập đầy đủ tên Chú rể và Cô dâu để khởi tạo thiệp cưới.');
            if (!groomName && groomInput) groomInput.focus();
            else if (brideInput) brideInput.focus();
            return;
        }

        if (form.dataset.isGuest === 'true' && form.dataset.loginUrl) {
            e.preventDefault();
            window.location.href = form.dataset.loginUrl;
            return;
        }

        e.preventDefault();
        isSubmitting = true;
        submitBtn.disabled = true;

        const brandName = document.querySelector('meta[name="application-name"]')?.content?.trim() || 'Mây Hẹn';
        const selectedStyleEl = form.querySelector('input[name="style"]:checked');
        const selectedPaletteEl = form.querySelector('input[name="palette"]:checked');
        const styleLabel = (selectedStyleEl && styleNames[selectedStyleEl.value]) ? styleNames[selectedStyleEl.value] : 'Sang Trọng & Tinh Tế';
        const paletteLabel = selectedPaletteEl?.dataset?.name || 'Bảng màu cao cấp';

        const overlay = document.createElement('div');
        overlay.className = 'mayhen_curated_ai_stage_overlay';
        overlay.innerHTML = `
            <div class="ai_stage_dialog" role="status" aria-live="polite">
                <div class="ai_stage_crest">✦ ${brandName.toUpperCase()} &bull; TẠO THIỆP BẰNG AI ✦</div>
                <h2 class="ai_stage_title">Đang Khởi Tạo Thiệp Cưới Dành Riêng Cho Hai Bạn</h2>
                <p class="ai_stage_couple">${groomName} <span>&amp;</span> ${brideName}</p>
                <div class="ai_stage_progress_track">
                    <div class="ai_stage_progress_fill" id="aiStageProgressFill" style="width: 12%;"></div>
                </div>
                <ul class="ai_stage_checklist" id="aiStageChecklist">
                    <li class="is-active" data-stage-idx="0"><span class="stage_icon">✦</span><span>Phân tích phong cách <strong>${styleLabel}</strong> &amp; tông màu <strong>${paletteLabel}</strong>...</span></li>
                    <li data-stage-idx="1"><span class="stage_icon">○</span><span>Phối hợp nền thiệp và bố cục khung hình cân đối...</span></li>
                    <li data-stage-idx="2"><span class="stage_icon">○</span><span>AI viết lời ngỏ, câu trích dẫn tình yêu và sắp xếp nội dung...</span></li>
                    <li data-stage-idx="3"><span class="stage_icon">○</span><span>Chuẩn bị màn hình xem trước trực tiếp cho hai bạn...</span></li>
                </ul>
            </div>
        `;
        document.body.appendChild(overlay);

        const fillEl = document.getElementById('aiStageProgressFill');
        const items = overlay.querySelectorAll('#aiStageChecklist li');
        const setStage = (idx, pct) => {
            if (fillEl) fillEl.style.width = `${pct}%`;
            items.forEach((li, i) => {
                const icon = li.querySelector('.stage_icon');
                if (i < idx) {
                    li.classList.remove('is-active');
                    li.classList.add('is-done');
                    if (icon) icon.textContent = '✓';
                } else if (i === idx) {
                    li.classList.add('is-active');
                    if (icon) icon.textContent = '✦';
                }
            });
        };

        setTimeout(() => setStage(1, 38), 750);
        setTimeout(() => setStage(2, 68), 1600);
        setTimeout(() => setStage(3, 92), 2450);
        setTimeout(() => {
            if (fillEl) fillEl.style.width = '100%';
            HTMLFormElement.prototype.submit.call(form);
        }, 3150);
    });

    // Sao chép ví dụ lời mời 1 chạm & GA4 dataLayer ẩn danh (không gửi tên/ngày cưới/địa chỉ)
    const pushAiEvent = (eventName, params = {}) => {
        try {
            window.dataLayer = window.dataLayer || [];
            window.dataLayer.push(Object.assign({ event: eventName }, params));
        } catch (_e) {}
    };

    pushAiEvent('ai_invitation_page_view');

    let formStarted = false;
    form?.addEventListener('input', () => {
        if (formStarted) return;
        formStarted = true;
        pushAiEvent('ai_invitation_form_started');
    }, { once: true });

    document.querySelectorAll('input[name="style"]').forEach((el) => {
        el.addEventListener('change', () => {
            if (el.checked) pushAiEvent('ai_invitation_style_selected', { style_id: el.value });
        });
    });

    document.querySelectorAll('input[name="palette"]').forEach((el) => {
        el.addEventListener('change', () => {
            if (el.checked) pushAiEvent('ai_invitation_palette_selected', { palette_id: el.value });
        });
    });

    document.querySelectorAll('[data-curated-copy-wording]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-curated-copy-wording') || '';
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                const oldLabel = btn.textContent;
                btn.textContent = '✓ Đã sao chép';
                btn.classList.add('is-copied');
                pushAiEvent('ai_invitation_wording_copied', { tone: btn.getAttribute('data-wording-tone') || '' });
                setTimeout(() => {
                    btn.textContent = oldLabel;
                    btn.classList.remove('is-copied');
                }, 1800);
            } catch (_e) {}
        });
    });

    document.querySelectorAll('[data-curated-track-pricing]').forEach((link) => {
        link.addEventListener('click', () => {
            pushAiEvent('ai_invitation_pricing_viewed', { placement: link.getAttribute('data-curated-track-pricing') || '' });
        });
    });

    document.querySelectorAll('[data-curated-faq]').forEach((faqEl) => {
        faqEl.addEventListener('toggle', () => {
            if (faqEl.open) {
                pushAiEvent('ai_invitation_faq_opened', { faq_index: faqEl.getAttribute('data-curated-faq') || '' });
            }
        });
    });
});

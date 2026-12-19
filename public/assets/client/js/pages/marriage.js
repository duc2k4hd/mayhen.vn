/* ==========================================================================
   MÂY HẸN – DUYÊN HỢP (/cao-ly-dau-hinh & /xem-tuoi-vo-chong) — Pure Vanilla JS
   1. Vòng Thiên Văn Đồng Ngọc 10 Can × 12 Chi SVG
   2. Hai Vòng Kết Duyên SVG
   3. Sáu Huy Chương Lục Cảnh
   4. Ma Trận 120 Tổ Hợp Tương Tác
   5. Vòng Bát Quái Bát Trạch Du Niên 8 Quẻ SVG
   6. Form Phân Tích, Loading Overlay, Chuyển Trang Sổ Nhân Duyên & Xuất PNG
   ========================================================================== */
import { formatSafeAiMarkdown } from '../common/markdown-safe.js';
import { bindFormDraft, showDraftRestoredBanner } from '../common/tool-draft.js';

(function () {
    'use strict';

    function csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function postJson(url, payload, signal = undefined) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify(payload),
            signal,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const err = new Error(data.message || 'Không thể xử lý yêu cầu.');
            err.status = res.status;
            err.data = data;
            throw err;
        }
        return data;
    }

    function polarToCartesian(cx, cy, r, deg) {
        const rad = (deg - 90) * Math.PI / 180;
        return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
    }

    function ringSectorPath(cx, cy, rInner, rOuter, startDeg, endDeg) {
        const p1 = polarToCartesian(cx, cy, rOuter, startDeg);
        const p2 = polarToCartesian(cx, cy, rOuter, endDeg);
        const p3 = polarToCartesian(cx, cy, rInner, endDeg);
        const p4 = polarToCartesian(cx, cy, rInner, startDeg);
        const large = endDeg - startDeg > 180 ? 1 : 0;
        return `M ${p1.x} ${p1.y} A ${rOuter} ${rOuter} 0 ${large} 1 ${p2.x} ${p2.y} L ${p3.x} ${p3.y} A ${rInner} ${rInner} 0 ${large} 0 ${p4.x} ${p4.y} Z`;
    }

    // =========================================================================
    // 1. VÒNG THIÊN VĂN ĐỒNG & NGỌC 10 THIÊN CAN × 12 ĐỊA CHI (ẢNH 1)
    // =========================================================================
    function initCaoLyWheel() {
        const svgWrap = document.getElementById('mayhenCaoLyWheelSvgWrap');
        const dataEl = document.getElementById('mayhenCaoLyDataset');
        if (!svgWrap || !dataEl) return;

        const dataset = JSON.parse(dataEl.textContent || '{}');
        const stems = dataset.stems || [];
        const branches = dataset.branches || [];
        const records = dataset.records || [];
        const recordByKey = {};
        records.forEach((r) => {
            recordByKey[`${r.husband_stem_index}_${r.wife_branch_index}`] = r;
        });

        let activeStem = 0;   // Giáp (2004)
        let activeBranch = 6; // Ngọ (2002)

        const stemSelect = document.getElementById('mayhenCaoLyStemSelect');
        const branchSelect = document.getElementById('mayhenCaoLyBranchSelect');
        const husbandYearInput = document.getElementById('mayhenCaoLyHusbandYear');
        const wifeYearInput = document.getElementById('mayhenCaoLyWifeYear');
        const swapBtn = document.getElementById('mayhenCaoLySwapBtn');
        const resetBtn = document.getElementById('mayhenCaoLyResetBtn');
        const yearReadout = document.getElementById('mayhenCaoLyYearReadout');

        function trackCaoLyEvent(eventName, extra = {}) {
            try {
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push({ event: eventName, tool_name: 'cao_ly_dau_hinh', ...extra });
            } catch (_) {}
        }

        trackCaoLyEvent('caoly_page_view');
        const presetBtns = Array.from(document.querySelectorAll('[data-cl-pair]'));
        const heroPreview = document.getElementById('mayhenCaoLyHeroPreview');
        const goAiBtn = document.getElementById('mayhenCaoLyGoAiBtn');
        const resultBox = document.getElementById('mayhenCaoLyResultBox');
        const matrixBox = document.getElementById('mayhenCaoLyMatrixDetail');

        const HANDOFF_STORAGE_KEY = 'mayhen_caoly_handoff_v1';

        function saveCaoLyHandoff(hYear, wYear) {
            try {
                sessionStorage.setItem(HANDOFF_STORAGE_KEY, JSON.stringify({
                    husband_year: hYear,
                    wife_year: wYear,
                    husband_calendar_type: 'solar',
                    wife_calendar_type: 'solar',
                    prefill_only: true,
                    use_ai: true,
                    ts: Date.now(),
                }));
            } catch (_) {}
        }

        if (goAiBtn) {
            goAiBtn.addEventListener('click', () => {
                const hVal = parseInt(husbandYearInput?.value || '2004', 10);
                const wVal = parseInt(wifeYearInput?.value || '2002', 10);
                if (hVal >= 1900 && hVal <= 2100 && wVal >= 1900 && wVal <= 2100) {
                    saveCaoLyHandoff(hVal, wVal);
                }
            });
        }

        function yearToStemIndex(year) {
            return (((year - 4) % 10) + 10) % 10;
        }

        function yearToBranchIndex(year) {
            return (((year - 4) % 12) + 12) % 12;
        }

        function formatYearCanChi(year) {
            const s = stems[yearToStemIndex(year)];
            const b = branches[yearToBranchIndex(year)];
            return s && b ? `${s.name} ${b.name}` : String(year);
        }

        function syncPresetButtons(hYear, wYear) {
            const pairKey = `${hYear},${wYear}`;
            presetBtns.forEach((btn) => {
                btn.classList.toggle('is-active', btn.getAttribute('data-cl-pair') === pairKey);
            });
        }

        function applyBirthYears(hYear, wYear) {
            if (!Number.isInteger(hYear) || !Number.isInteger(wYear)) return;
            if (hYear < 1900 || hYear > 2100 || wYear < 1900 || wYear > 2100) return;
            activeStem = yearToStemIndex(hYear);
            activeBranch = yearToBranchIndex(wYear);
            if (yearReadout) {
                yearReadout.textContent = `${formatYearCanChi(hYear)} × ${formatYearCanChi(wYear)}`;
            }
            syncPresetButtons(hYear, wYear);
            paintAll();
        }

        function paintAll() {
            const cx = 220, cy = 220;
            // Vòng ngoài: 12 Địa Chi (30° mỗi cung)
            let branchPaths = '';
            branches.forEach((b, i) => {
                const start = i * 30 - 15;
                const end = start + 30;
                const isSel = i === activeBranch;
                const d = ringSectorPath(cx, cy, 134, 196, start, end);
                const mid = polarToCartesian(cx, cy, 165, i * 30);
                branchPaths += `
                    <g class="mayhen_cao_ly_wheel_sector" data-branch="${i}" role="button" tabindex="0" aria-label="Địa Chi vợ ${esc(b.name)} (${esc(b.zodiac)})" aria-pressed="${isSel ? 'true' : 'false'}">
                        <path d="${d}" fill="${isSel ? '#85182A' : '#FAF5EB'}" stroke="#C5A975" stroke-width="1.2" />
                        <text x="${mid.x}" y="${mid.y - 4}" text-anchor="middle" fill="${isSel ? '#FAF5EB' : '#85182A'}" font-size="20" font-weight="700" font-family="serif">${esc(b.hanzi)}</text>
                        <text x="${mid.x}" y="${mid.y + 14}" text-anchor="middle" fill="${isSel ? '#F4DCAA' : '#6E6259'}" font-size="11" font-weight="600">${esc(b.name)}</text>
                    </g>
                `;
            });

            // Vòng trong: 10 Thiên Can (36° mỗi cung)
            let stemPaths = '';
            stems.forEach((s, i) => {
                const start = i * 36 - 18;
                const end = start + 36;
                const isSel = i === activeStem;
                const d = ringSectorPath(cx, cy, 70, 126, start, end);
                const mid = polarToCartesian(cx, cy, 98, i * 36);
                stemPaths += `
                    <g class="mayhen_cao_ly_wheel_sector" data-stem="${i}" role="button" tabindex="0" aria-label="Thiên Can chồng ${esc(s.name)}" aria-pressed="${isSel ? 'true' : 'false'}">
                        <path d="${d}" fill="${isSel ? '#1E4D3B' : '#FFFDF8'}" stroke="#C5A975" stroke-width="1.2" />
                        <text x="${mid.x}" y="${mid.y + 7}" text-anchor="middle" fill="${isSel ? '#FAF5EB' : '#1E4D3B'}" font-size="20" font-weight="700" font-family="serif">${esc(s.hanzi)}</text>
                    </g>
                `;
            });

            svgWrap.innerHTML = `
                <svg class="mayhen_cao_ly_wheel_svg" viewBox="0 0 440 440" role="img" aria-label="Vòng Thiên Văn Đồng Ngọc 10 Thiên Can và 12 Địa Chi">
                    <circle cx="${cx}" cy="${cy}" r="212" fill="#E8DABF" stroke="#B79A63" stroke-width="2" />
                    <circle cx="${cx}" cy="${cy}" r="202" fill="#F4ECDD" stroke="#C5A975" stroke-width="1.2" />
                    ${branchPaths}
                    <circle cx="${cx}" cy="${cy}" r="131" fill="none" stroke="#B79A63" stroke-width="3" />
                    ${stemPaths}
                    <circle cx="${cx}" cy="${cy}" r="64" fill="#FFFDF8" stroke="#CFA860" stroke-width="3" />
                    <text x="${cx}" y="${cy + 4}" text-anchor="middle" fill="#85182A" font-size="40" font-weight="700" font-family="serif">囍</text>
                    <text x="${cx}" y="${cy + 28}" text-anchor="middle" fill="#6E6259" font-size="10.5" letter-spacing="1.6" font-weight="600">DUYÊN HỢP</text>
                </svg>
            `;

            svgWrap.querySelectorAll('[data-stem]').forEach((el) => {
                const pickStem = () => {
                    activeStem = Number(el.getAttribute('data-stem'));
                    trackCaoLyEvent('caoly_stem_selected');
                    paintAll();
                };
                el.addEventListener('click', pickStem);
                el.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pickStem(); }
                });
            });
            svgWrap.querySelectorAll('[data-branch]').forEach((el) => {
                const pickBranch = () => {
                    activeBranch = Number(el.getAttribute('data-branch'));
                    trackCaoLyEvent('caoly_branch_selected');
                    paintAll();
                };
                el.addEventListener('click', pickBranch);
                el.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pickBranch(); }
                });
            });

            if (stemSelect) stemSelect.value = String(activeStem);
            if (branchSelect) branchSelect.value = String(activeBranch);

            const rec = recordByKey[`${activeStem}_${activeBranch}`];
            if (rec && heroPreview) {
                heroPreview.innerHTML = `
                    <div class="mayhen_cao_ly_hp_top">
                        <div>
                            <span class="mayhen_cao_ly_hp_code">${esc(rec.id)} &bull; Quẻ #${rec.order}/120</span>
                            <strong class="mayhen_cao_ly_hp_name">${esc(rec.combination_name)}</strong>
                        </div>
                        <span class="mayhen_cao_ly_hp_seal" aria-hidden="true">${esc(rec.hanzi)}</span>
                    </div>
                    <div class="mayhen_cao_ly_hp_badges">
                        <span class="mayhen_marriage_badge" style="background:${rec.scene.color}18;color:${rec.scene.color};border-color:${rec.scene.color}48;">${esc(rec.scene.name)} &bull; ${esc(rec.scene.keyword)}</span>
                        <span class="mayhen_marriage_badge mayhen_marriage_badge--crimson">${esc(rec.element_relation)}</span>
                    </div>
                    <p class="mayhen_cao_ly_hp_desc">${esc(rec.modern_guidance)}</p>
                `;
            }

            if (rec && resultBox) {
                const coupleTip = rec.scene && rec.scene.couple_tip ? rec.scene.couple_tip : '';
                resultBox.innerHTML = `
                    <div class="mayhen_cao_ly_res_head">
                        <div class="mayhen_cao_ly_res_head_main">
                            <div class="mayhen_cao_ly_res_kicker">TỔ HỢP ĐANG TRA CỨU · ${esc(rec.id)} · #${rec.order}/120</div>
                            <div class="mayhen_cao_ly_res_title">${esc(rec.combination_name)}</div>
                        </div>
                        <div class="mayhen_cao_ly_res_seal" aria-hidden="true">${esc(rec.hanzi)}</div>
                    </div>
                    <div class="mayhen_cao_ly_res_badges">
                        <span class="mayhen_marriage_badge" style="background:${rec.scene.color}18;color:${rec.scene.color};border-color:${rec.scene.color}48;">${esc(rec.scene.name)} · ${esc(rec.scene.keyword)}</span>
                        <span class="mayhen_marriage_badge mayhen_marriage_badge--crimson">${esc(rec.element_relation)}</span>
                    </div>
                    <div class="mayhen_cao_ly_res_panels">
                        <div class="mayhen_cao_ly_res_panel">
                            <div class="mayhen_cao_ly_res_panel_label">Ngữ cảnh cổ truyền</div>
                            <p>${esc(rec.tradition_summary)}</p>
                        </div>
                        <div class="mayhen_cao_ly_res_panel mayhen_cao_ly_res_panel--modern">
                            <div class="mayhen_cao_ly_res_panel_label">Góc nhìn hiện đại Mây Hẹn</div>
                            <p>${esc(rec.modern_guidance)}</p>
                        </div>
                        ${coupleTip ? `
                        <div class="mayhen_cao_ly_res_panel mayhen_cao_ly_res_panel--tip">
                            <div class="mayhen_cao_ly_res_panel_label">Gợi ý vun đắp thực tế</div>
                            <p>${esc(coupleTip)}</p>
                        </div>
                        ` : ''}
                    </div>
                    <div class="mayhen_cao_ly_res_detail_wrap">
                        <a href="/cao-ly-dau-hinh/${esc(rec.slug)}" class="mayhen_marriage_btn mayhen_marriage_btn--outline mayhen_marriage_btn--sm">Xem trang chi tiết tổ hợp ${esc(rec.combination_name)} &rarr;</a>
                    </div>
                `;
            }

            // Sync 120 Matrix active cell (giữ nguyên nhãn Lục Cảnh SSR có nghĩa, không ghi đè thành dấu chấm)
            document.querySelectorAll('.mayhen_cao_ly_matrix_cell').forEach((btn) => {
                const isCur = Number(btn.getAttribute('data-s')) === activeStem && Number(btn.getAttribute('data-b')) === activeBranch;
                btn.classList.toggle('is-selected', isCur);
                btn.setAttribute('aria-pressed', String(isCur));
            });

            if (rec && matrixBox) {
                matrixBox.innerHTML = `
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;">
                        <div>
                            <div style="font-size:12px;color:#6E6259;">Tổ hợp đã chọn · Bản ghi số ${rec.order}/120 (${esc(rec.id)})</div>
                            <div style="font-family:var(--mayhen-marriage-serif);font-size:26px;font-weight:700;color:#292524;">${esc(rec.combination_name)} — <span style="color:${rec.scene.color}">${esc(rec.scene.name)}</span></div>
                            <p style="font-size:13px;color:#4E342E;margin:4px 0 0;">${esc(rec.modern_guidance)} · <em>${esc(rec.source_label)}</em></p>
                        </div>
                        <div style="padding:10px 16px;background:#FAF5EB;border:1px solid rgba(178,146,94,0.35);border-radius:12px;font-family:serif;font-size:28px;font-weight:700;color:#85182A;">${esc(rec.hanzi)}</div>
                    </div>
                `;
            }
        }

        if (stemSelect) {
            stemSelect.addEventListener('change', () => {
                activeStem = Number(stemSelect.value);
                if (yearReadout) yearReadout.textContent = `Can ${stems[activeStem]?.name || ''} × Chi ${branches[activeBranch]?.name || ''}`;
                syncPresetButtons(0, 0);
                paintAll();
            });
        }
        if (branchSelect) {
            branchSelect.addEventListener('change', () => {
                activeBranch = Number(branchSelect.value);
                if (yearReadout) yearReadout.textContent = `Can ${stems[activeStem]?.name || ''} × Chi ${branches[activeBranch]?.name || ''}`;
                syncPresetButtons(0, 0);
                paintAll();
            });
        }

        const handleYearInput = () => {
            const hVal = parseInt(husbandYearInput?.value || '', 10);
            const wVal = parseInt(wifeYearInput?.value || '', 10);
            if (hVal >= 1920 && hVal <= 2030 && wVal >= 1920 && wVal <= 2030) {
                applyBirthYears(hVal, wVal);
            }
        };
        husbandYearInput?.addEventListener('input', handleYearInput);
        wifeYearInput?.addEventListener('input', handleYearInput);

        swapBtn?.addEventListener('click', () => {
            if (!husbandYearInput || !wifeYearInput) return;
            const prevH = husbandYearInput.value;
            husbandYearInput.value = wifeYearInput.value;
            wifeYearInput.value = prevH;
            trackCaoLyEvent('caoly_year_input_used', { action: 'swap' });
            handleYearInput();
        });

        resetBtn?.addEventListener('click', () => {
            if (husbandYearInput) husbandYearInput.value = '2004';
            if (wifeYearInput) wifeYearInput.value = '2002';
            applyBirthYears(2004, 2002);
        });

        document.querySelectorAll('#mayhenCaoLyFaqList details').forEach((item) => {
            item.addEventListener('toggle', () => {
                if (item.open) {
                    trackCaoLyEvent('caoly_faq_opened', { faq_index: Number(item.getAttribute('data-caoly-faq') || 0) });
                }
            });
        });

        document.querySelectorAll('[data-caoly-related]').forEach((link) => {
            link.addEventListener('click', () => {
                trackCaoLyEvent('caoly_related_tool_clicked', { target: link.getAttribute('data-caoly-related') || '' });
            });
        });

        presetBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const [hStr, wStr] = (btn.getAttribute('data-cl-pair') || '').split(',');
                const hYear = parseInt(hStr, 10);
                const wYear = parseInt(wStr, 10);
                if (husbandYearInput) husbandYearInput.value = String(hYear);
                if (wifeYearInput) wifeYearInput.value = String(wYear);
                applyBirthYears(hYear, wYear);
            });
        });

        document.querySelectorAll('.mayhen_cao_ly_matrix_cell').forEach((btn) => {
            btn.addEventListener('click', () => {
                activeStem = Number(btn.getAttribute('data-s'));
                activeBranch = Number(btn.getAttribute('data-b'));
                if (yearReadout) yearReadout.textContent = `Can ${stems[activeStem]?.name || ''} × Chi ${branches[activeBranch]?.name || ''}`;
                syncPresetButtons(0, 0);
                paintAll();
            });
        });

        paintAll();
    }

    // =========================================================================
    // 2. HAI VÒNG KẾT DUYÊN SVG (ẢNH 2)
    // =========================================================================
    function renderTwoRings(wrap, analysis) {
        if (!wrap || !analysis) return;
        const h = analysis.husband;
        const w = analysis.wife;
        wrap.innerHTML = `
            <svg class="mayhen_marriage_rings_svg" viewBox="0 0 460 220" role="img" aria-label="Hai vòng kết duyên vợ chồng">
                <circle cx="152" cy="110" r="94" fill="#1E4D3B" stroke="#CFA860" stroke-width="5" />
                <circle cx="152" cy="110" r="85" fill="none" stroke="rgba(250,245,235,0.28)" stroke-width="1.2" />
                <text x="142" y="64" text-anchor="middle" fill="#F4DCAA" font-size="11.5" letter-spacing="1.4" font-weight="600">NGƯỜI CHỒNG</text>
                <text x="142" y="118" text-anchor="middle" fill="#FAF5EB" font-size="44" font-weight="700" font-family="serif">${esc(h.hanzi)}</text>
                <text x="142" y="152" text-anchor="middle" fill="#F4DCAA" font-size="16" font-weight="600">${esc(h.can_chi)}</text>

                <circle cx="308" cy="110" r="94" fill="#85182A" stroke="#CFA860" stroke-width="5" />
                <circle cx="308" cy="110" r="85" fill="none" stroke="rgba(250,245,235,0.28)" stroke-width="1.2" />
                <text x="318" y="64" text-anchor="middle" fill="#F4DCAA" font-size="11.5" letter-spacing="1.4" font-weight="600">NGƯỜI VỢ</text>
                <text x="318" y="118" text-anchor="middle" fill="#FAF5EB" font-size="44" font-weight="700" font-family="serif">${esc(w.hanzi)}</text>
                <text x="318" y="152" text-anchor="middle" fill="#F4DCAA" font-size="16" font-weight="600">${esc(w.can_chi)}</text>

                <circle cx="230" cy="110" r="28" fill="#FAF5EB" stroke="#CFA860" stroke-width="3" />
                <text x="230" y="121" text-anchor="middle" fill="#85182A" font-size="28" font-weight="700" font-family="serif">囍</text>
            </svg>
            <div style="font-size:12px;letter-spacing:0.18em;color:#9A7228;margin:4px 0 10px;font-weight:600;">TỪ NHÂN DUYÊN ĐẾN TRĂM NĂM</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;width:100%;font-size:13px;margin-bottom:8px;">
                <div><span style="color:#6E6259;">${h.lunar_year} · ${esc(h.zodiac)}</span><br><strong>${esc(h.nap_am.name)}</strong> · Cung ${esc(h.kua.name)}</div>
                <div><span style="color:#6E6259;">${w.lunar_year} · ${esc(w.zodiac)}</span><br><strong>${esc(w.nap_am.name)}</strong> · Cung ${esc(w.kua.name)}</div>
            </div>
            <div class="mayhen_marriage_quick_rows">
                <div class="mayhen_marriage_quick_row"><span>Tổ hợp Cao Ly</span><strong style="color:#85182A;">${esc(analysis.cao_ly.combination_name)} (${esc(analysis.cao_ly.scene.name)})</strong></div>
                <div class="mayhen_marriage_quick_row"><span>Thiên Can</span><strong style="color:#1E4D3B;">${esc(analysis.stem_relation.label)}</strong></div>
                <div class="mayhen_marriage_quick_row"><span>Quan hệ Địa Chi</span><strong style="color:#1E4D3B;">${esc(analysis.branch_relation.primary_label)}</strong></div>
                <div class="mayhen_marriage_quick_row"><span>Ngũ Hành Nạp Âm</span><strong style="color:#1E4D3B;">${esc(analysis.nap_am_relation.label)}</strong></div>
                <div class="mayhen_marriage_quick_row"><span>Cung Phi Bát Trạch</span><strong style="color:#85182A;">${esc(analysis.du_nien.name)}</strong></div>
            </div>
        `;
    }

    // =========================================================================
    // 5. VÒNG BÁT QUÁI BÁT TRẠCH DU NIÊN 8 QUẺ 3 HÀO (ẢNH 5)
    // =========================================================================
    function initBaguaWheel(initialA, initialB) {
        const wrap = document.getElementById('mayhenBaguaSvgWrap');
        const metaEl = document.getElementById('mayhenBaguaDataset');
        if (!wrap || !metaEl) return null;

        const data = JSON.parse(metaEl.textContent || '{}');
        const trigrams = data.trigrams || {};
        const matrix = data.matrix || {};
        const duNienMeta = data.du_nien_meta || {};

        // Thứ tự 8 quẻ theo vòng tròn đồng hồ giống ảnh mẫu: Khảm (0°), Cấn (45°), Chấn (90°), Tốn (135°), Ly (180°), Khôn (225°), Đoài (270°), Càn (315°)
        const order = [1, 8, 3, 4, 9, 2, 7, 6];
        let kuaA = initialA || 1;
        let kuaB = initialB || 4;

        const selA = document.getElementById('mayhenBaguaSelectA');
        const selB = document.getElementById('mayhenBaguaSelectB');
        const infoBox = document.getElementById('mayhenBaguaInfo');

        function drawTrigramLines(cx, cy, lines, strokeColor) {
            // lines: [hào dưới, hào giữa, hào trên] -> vẽ từ trên xuống: index 2 (trên), 1 (giữa), 0 (dưới)
            let out = '';
            const ys = [cy - 10, cy, cy + 10];
            [2, 1, 0].forEach((idx, row) => {
                const y = ys[row];
                if (lines[idx] === 1) {
                    out += `<line x1="${cx - 14}" y1="${y}" x2="${cx + 14}" y2="${y}" stroke="${strokeColor}" stroke-width="3.2" stroke-linecap="round" />`;
                } else {
                    out += `<line x1="${cx - 14}" y1="${y}" x2="${cx - 3}" y2="${y}" stroke="${strokeColor}" stroke-width="3.2" stroke-linecap="round" />`;
                    out += `<line x1="${cx + 3}" y1="${y}" x2="${cx + 14}" y2="${y}" stroke="${strokeColor}" stroke-width="3.2" stroke-linecap="round" />`;
                }
            });
            return out;
        }

        function paintBagua() {
            const cx = 210, cy = 210;
            let sectors = '';
            order.forEach((num, idx) => {
                const t = trigrams[num];
                const start = idx * 45 - 22.5;
                const end = start + 45;
                const isA = num === kuaA;
                const isB = num === kuaB;
                const fill = isA ? '#1E4D3B' : (isB ? '#85182A' : '#FAF5EB');
                const strokeCol = (isA || isB) ? '#FAF5EB' : '#6E5B45';
                const textCol = (isA || isB) ? '#F4DCAA' : '#4E342E';
                const d = ringSectorPath(cx, cy, 98, 186, start, end);
                const mid = polarToCartesian(cx, cy, 144, idx * 45);
                sectors += `
                    <g class="mayhen_cao_ly_wheel_sector" data-kua="${num}">
                        <path d="${d}" fill="${fill}" stroke="#C5A975" stroke-width="1.4" />
                        ${drawTrigramLines(mid.x, mid.y - 8, t.lines, strokeCol)}
                        <text x="${mid.x}" y="${mid.y + 20}" text-anchor="middle" fill="${textCol}" font-size="13" font-weight="600">${esc(t.name)}</text>
                    </g>
                `;
            });

            const dnCode = matrix[kuaA]?.[kuaB] || 'phuc_vi';
            const dn = duNienMeta[dnCode] || { name: 'Phục Vị', group: 'Cát', modern_note: '' };
            const tA = trigrams[kuaA];
            const tB = trigrams[kuaB];

            wrap.innerHTML = `
                <svg class="mayhen_cao_ly_wheel_svg" viewBox="0 0 420 420" role="img" aria-label="Vòng Bát Quái Bát Trạch Du Niên">
                    <circle cx="${cx}" cy="${cy}" r="202" fill="#E8DABF" stroke="#B79A63" stroke-width="2" />
                    <circle cx="${cx}" cy="${cy}" r="192" fill="#F4ECDD" stroke="#C5A975" stroke-width="1.2" />
                    ${sectors}
                    <circle cx="${cx}" cy="${cy}" r="90" fill="#FFFDF8" stroke="#CFA860" stroke-width="3" />
                    <text x="${cx}" y="${cy - 22}" text-anchor="middle" fill="#6E6259" font-size="11.5" letter-spacing="1.4">DU NIÊN</text>
                    <text x="${cx}" y="${cy + 10}" text-anchor="middle" fill="#85182A" font-size="25" font-weight="700" font-family="serif">${esc(dn.name.split(' ')[0] + ' ' + (dn.name.split(' ')[1] || ''))}</text>
                    <text x="${cx}" y="${cy + 36}" text-anchor="middle" fill="#6E6259" font-size="13">${esc(tA.name)} · ${esc(tB.name)}</text>
                </svg>
            `;

            if (selA) selA.value = String(kuaA);
            if (selB) selB.value = String(kuaB);
            if (infoBox) {
                infoBox.innerHTML = `
                    <strong style="color:#1E4D3B;font-size:16px;">${esc(dn.name)}</strong>
                    <span class="mayhen_marriage_badge" style="margin-left:6px;">${esc(dn.group)}</span>
                    <p style="margin:6px 0 0;font-size:13.2px;color:#4E342E;line-height:1.55;">${esc(dn.modern_note)}</p>
                `;
            }

            wrap.querySelectorAll('[data-kua]').forEach((g) => {
                g.addEventListener('click', () => {
                    kuaB = Number(g.getAttribute('data-kua'));
                    paintBagua();
                });
            });
        }

        if (selA) selA.addEventListener('change', () => { kuaA = Number(selA.value); paintBagua(); });
        if (selB) selB.addEventListener('change', () => { kuaB = Number(selB.value); paintBagua(); });

        paintBagua();
        return { setPair: (a, b) => { kuaA = a; kuaB = b; paintBagua(); } };
    }

    // =========================================================================
    // 3. RENDER COMPATIBILITY REPORT & INIT
    // =========================================================================
    function renderCompatibilityWorkspace(analysis, aiReport, baguaCtrl, options = {}) {
        window.__MAYHEN_ACTIVE_MARRIAGE__ = { analysis, aiReport };
        renderTwoRings(document.getElementById('mayhenMarriageRingsWrap'), analysis);
        if (baguaCtrl && analysis?.husband?.kua && analysis?.wife?.kua) {
            baguaCtrl.setPair(analysis.husband.kua.number, analysis.wife.kua.number);
        }

        const warnEl = document.getElementById('mayhenMarriageWarnings');
        if (warnEl) {
            if (analysis.warnings?.length) {
                warnEl.style.display = 'block';
                warnEl.innerHTML = '<strong>Lưu ý minh bạch về năm sinh &amp; Tết Nguyên Đán:</strong><ul style="margin:6px 0 0 18px;padding:0;">' +
                    analysis.warnings.map((w) => `<li>${esc(w)}</li>`).join('') + '</ul>';
            } else {
                warnEl.style.display = 'none';
            }
        }

        const wyBox = document.getElementById('mayhenMarriageWeddingYearBox');
        if (wyBox && analysis.wedding_year) {
            const wy = analysis.wedding_year;
            wyBox.innerHTML = `
                <div style="margin-bottom:8px;">
                    <span class="mayhen_marriage_badge">Năm dự kiến ${wy.year} (${esc(wy.year_can_chi)})</span>
                    <span class="mayhen_marriage_badge ${wy.is_kim_lau ? 'mayhen_marriage_badge--crimson' : ''}" style="margin-left:6px;">${esc(wy.kim_lau_label)}</span>
                </div>
                <p style="font-size:13.5px;color:#4E342E;line-height:1.6;margin:0 0 12px;">${esc(wy.note)}</p>
                <div style="display:flex;flex-wrap:wrap;gap:10px;">
                    <a href="/lich-am" class="mayhen_marriage_btn mayhen_marriage_btn--jade mayhen_marriage_btn--sm">Xem Ngày Cưới Tốt Trong Lịch Vạn Niên &rarr;</a>
                    <a href="/mau-thiep" class="mayhen_marriage_btn mayhen_marriage_btn--outline mayhen_marriage_btn--sm">Khám Phá Mẫu Thiệp Cưới Online &rarr;</a>
                </div>
            `;
        }

        const evBox = document.getElementById('mayhenMarriageEvidenceBox');
        if (evBox && analysis.evidence) {
            evBox.innerHTML = analysis.evidence.map((e) => `
                <div style="padding:12px 14px;background:#FAF5EB;border:1px solid rgba(178,146,94,0.3);border-left:3px solid #1E4D3B;border-radius:10px;font-size:13px;">
                    <div style="display:flex;justify-content:space-between;font-size:11.5px;color:#6E6259;margin-bottom:3px;">
                        <strong>${esc(e.layer)}</strong>
                        <span>${esc(e.rule_id)} · ${esc(e.source)}</span>
                    </div>
                    <div>${esc(e.result)}</div>
                </div>
            `).join('');
        }

        const modeBar = document.getElementById('mayhenMarriageModeBar');
        if (modeBar && aiReport) {
            const isAi = Boolean(aiReport.ai_powered);
            const modeLabel = aiReport.mode_label || (isAi
                ? 'Luận Giải AI Chuyên Sâu (Diễn Giải Từ Nền Cổ Học)'
                : 'Phân Tích Dân Gian Chuẩn Cổ Truyền (6 Lớp)');
            const noteHtml = options.statusNote
                ? `<span class="mayhen_marriage_mode_note">${options.statusNote}</span>`
                : (isAi
                    ? '<span class="mayhen_marriage_mode_note">AI diễn giải trực tiếp từ dữ liệu 6 lớp đã tính chuẩn xác, không tự bịa số liệu hay chấm % hợp tuổi.</span>'
                    : '<span class="mayhen_marriage_mode_note">Luận giải trực tiếp theo chuẩn cổ học &amp; dân gian Việt Nam (Cao Ly, Can Chi, Nạp Âm, Bát Trạch, Kim Lâu).</span>');
            const savedLinkHtml = options.savedUrl
                ? `<a href="${esc(options.savedUrl)}" class="mayhen_marriage_mode_link">Mở trong Sổ Nhân Duyên &rarr;</a>`
                : '';

            modeBar.innerHTML = `
                <div class="mayhen_marriage_mode_row">
                    <span class="mayhen_marriage_mode_pill ${isAi ? 'mayhen_marriage_mode_pill--ai' : 'mayhen_marriage_mode_pill--folk'}">
                        ${isAi ? '&#10022;' : '&#9670;'} ${esc(modeLabel)}
                    </span>
                    ${savedLinkHtml}
                </div>
                ${noteHtml}
            `;
        }

        const aiBox = document.getElementById('mayhenMarriageAiBox');
        if (aiBox && aiReport) {
            const blocks = [
                ['1. Tổng Quan Nhân Duyên Đa Phương Pháp', aiReport.summary],
                ['2. Lớp Cao Ly Đầu Hình (Can Chồng – Chi Vợ)', aiReport.caoly_layer],
                ['3. Lớp Thiên Can & Địa Chi', aiReport.canchi_layer],
                ['4. Lớp Ngũ Hành Nạp Âm & Cung Phi Bát Trạch', aiReport.napam_and_kua],
                ['5. Tổng Hợp Điểm Khác Biệt & Năm Cưới Kim Lâu', aiReport.conflict_synthesis],
                ['6. Gợi Ý Trao Đổi Tôn Trọng Với Gia Đình Hai Bên', aiReport.family_dialogue_guide],
            ];
            aiBox.innerHTML = blocks.map(([t, b]) => `
                <div class="mayhen_marriage_ai_block">
                    <h4 class="mayhen_marriage_ai_block_title">${esc(t)}</h4>
                    <div class="mayhen_md_prose mayhen_marriage_ai_block_body">${formatSafeAiMarkdown(b)}</div>
                </div>
            `).join('');
        }

        const actionsBox = document.getElementById('mayhenMarriageActionsBox');
        if (actionsBox) {
            const actions = Array.isArray(aiReport?.practical_actions) ? aiReport.practical_actions.filter(Boolean) : [];
            if (actions.length > 0) {
                actionsBox.style.display = 'block';
                actionsBox.innerHTML = `
                    <div class="mayhen_marriage_actions_card">
                        <h4 class="mayhen_marriage_actions_title">7. 5 Điều Nên Làm Thực Tế Dành Riêng Cho Hai Bạn</h4>
                        <ol class="mayhen_marriage_actions_list">
                            ${actions.map((item) => `<li>${formatSafeAiMarkdown(item)}</li>`).join('')}
                        </ol>
                    </div>
                `;
            } else {
                actionsBox.style.display = 'none';
                actionsBox.innerHTML = '';
            }
        }

        const themesBox = document.getElementById('mayhenMarriageThemesBox');
        if (themesBox && analysis.themes) {
            themesBox.innerHTML = analysis.themes.map((t) => `
                <div style="padding:12px 14px;background:#FAF5EB;border:1px solid rgba(178,146,94,0.25);border-radius:10px;font-size:13px;">
                    <strong style="color:#1E4D3B;">${t.id}. ${esc(t.title)}</strong>
                    <p style="margin:5px 0 0;line-height:1.55;">${esc(t.insight)}</p>
                </div>
            `).join('');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        initCaoLyWheel();

        // Lục Cảnh medals click highlight
        document.querySelectorAll('.mayhen_cao_ly_medal_card').forEach((card) => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.mayhen_cao_ly_medal_card').forEach((c) => c.classList.remove('is-active'));
                card.classList.add('is-active');
                const detail = document.getElementById('mayhenLucCanhActiveDetail');
                if (detail) {
                    detail.innerHTML = `
                        <strong style="color:#85182A;font-size:17px;">${esc(card.getAttribute('data-name'))} (${esc(card.getAttribute('data-hanzi'))})</strong>
                        <p style="margin:6px 0;"><strong>Ngữ cảnh cổ truyền:</strong> ${esc(card.getAttribute('data-hist'))}</p>
                        <p style="margin:6px 0;color:#1E4D3B;"><strong>Diễn giải hiện đại Mây Hẹn:</strong> ${esc(card.getAttribute('data-modern'))}</p>
                        <p style="margin:6px 0 0;"><strong>Gợi ý cặp đôi:</strong> ${esc(card.getAttribute('data-tip'))}</p>
                    `;
                }
            });
        });

        // Init compatibility page or show page
        const initCompat = document.getElementById('mayhenMarriageInitialData');
        let baguaCtrl = null;
        let initialPayload = {};
        if (initCompat) {
            try {
                initialPayload = JSON.parse(initCompat.textContent || '{}');
                baguaCtrl = initBaguaWheel(initialPayload.analysis?.husband?.kua?.number || 1, initialPayload.analysis?.wife?.kua?.number || 4);
                if (initialPayload.analysis) {
                    renderCompatibilityWorkspace(initialPayload.analysis, initialPayload.aiReport || null, baguaCtrl);
                }
            } catch (_) {}
        } else {
            baguaCtrl = initBaguaWheel(1, 4);
        }

        // Loading overlay (Hiệu ứng nghi lễ luận giải êm dịu & minh bạch từng bước)
        const overlay = document.getElementById('mayhenMarriageLoadingOverlay');
        const loadingPairEl = document.getElementById('mayhenMarriageLoadingPair');
        const loadingBarEl = document.getElementById('mayhenMarriageLoadingBar');
        const loadingStageEl = document.getElementById('mayhenMarriageLoadingStage');
        const loadingTimeEl = document.getElementById('mayhenMarriageLoadingTime');
        const loadingQuoteEl = document.getElementById('mayhenMarriageLoadingQuote');
        const loadingFinalStepEl = document.getElementById('mayhenMarriageLoadingFinalStep');
        const loadingStepsEls = Array.from(document.querySelectorAll('#mayhenMarriageLoadingSteps li'));
        const loadingCancelBtn = document.getElementById('mayhenMarriageLoadingCancelBtn');

        const SOOTHING_QUOTES = [
            '“Thuận vợ thuận chồng, tát biển Đông cũng cạn — hiểu nhau sớm là khởi đầu của một mái ấm bền lâu.”',
            '“Cổ học giúp soi rõ điểm đồng điệu và khác biệt, còn sự lắng nghe và thương nhau mỗi ngày mới làm nên trăm năm.”',
            '“Các cụ xưa xem tuổi không phải để ngăn cản, mà để hai nhà biết trước điểm cần nhường nhịn và nâng đỡ nhau.”',
            '“Mỗi lớp Can Chi, Nạp Âm, Bát Trạch đều là một góc nhìn; ghép đủ 6 lớp mới thấy trọn bức tranh nhân duyên.”',
            '“Một cuộc hôn nhân đẹp bắt đầu từ sự tôn trọng hai bên gia đình và sự chân thành giữa hai người.”',
        ];

        const STAGE_LABELS_AI = [
            'Đang quy đổi Can Chi & mốc Tết Nguyên Đán...',
            'Đang tra cứu 120 tổ hợp Cao Ly Đầu Hình...',
            'Đang đối chiếu Ngũ Hành Nạp Âm 60 Hoa Giáp...',
            'Đang phối Cung Phi & Bát Trạch Du Niên 8×8...',
            'Đang kiểm tra Kim Lâu & tổng hợp nền dân gian...',
            'AI đang diễn giải sâu từng lớp & lưu Sổ Nhân Duyên...',
        ];

        const STAGE_LABELS_FOLK = [
            'Đang quy đổi Can Chi & mốc Tết Nguyên Đán...',
            'Đang tra cứu 120 tổ hợp Cao Ly Đầu Hình...',
            'Đang đối chiếu Ngũ Hành Nạp Âm 60 Hoa Giáp...',
            'Đang phối Cung Phi & Bát Trạch Du Niên 8×8...',
            'Đang kiểm tra Kim Lâu năm cưới...',
            'Đang hoàn thiện bản Phân Tích Dân Gian 6 lớp...',
        ];

        let overlayTickTimer = null;
        let overlayQuoteTimer = null;
        let activeAbortController = null;

        function setLoadingVisualState(stepIndex, percent, stageText) {
            if (loadingBarEl) loadingBarEl.style.width = `${Math.min(100, Math.max(4, percent))}%`;
            if (loadingStageEl && stageText) loadingStageEl.textContent = stageText;
            loadingStepsEls.forEach((li, idx) => {
                li.classList.toggle('is-done', idx < stepIndex);
                li.classList.toggle('is-active', idx === stepIndex);
            });
        }

        function showLoading(options = {}) {
            if (!overlay) return;
            const wantsAi = Boolean(options.useAi);
            const hLabel = options.husbandLabel || `Chồng ${options.husbandYear || ''}`.trim();
            const wLabel = options.wifeLabel || `Vợ ${options.wifeYear || ''}`.trim();
            if (loadingPairEl) {
                loadingPairEl.textContent = `${hLabel} × ${wLabel}`;
            }
            if (loadingFinalStepEl) {
                loadingFinalStepEl.textContent = wantsAi
                    ? 'AI diễn giải chuyên sâu & lưu Sổ Nhân Duyên'
                    : 'Hoàn thiện Phân Tích Dân Gian & lưu Sổ Nhân Duyên';
            }

            const labels = wantsAi ? STAGE_LABELS_AI : STAGE_LABELS_FOLK;
            let elapsed = 0;
            let quoteIdx = 0;
            if (loadingTimeEl) loadingTimeEl.textContent = '0s';
            if (loadingQuoteEl) {
                loadingQuoteEl.textContent = SOOTHING_QUOTES[0];
                loadingQuoteEl.classList.remove('is-fading');
            }
            setLoadingVisualState(0, 8, labels[0]);

            clearInterval(overlayTickTimer);
            clearInterval(overlayQuoteTimer);

            overlayTickTimer = setInterval(() => {
                elapsed += 1;
                if (loadingTimeEl) loadingTimeEl.textContent = `${elapsed}s`;

                let stepIdx = 0;
                let pct = 12;
                if (wantsAi) {
                    if (elapsed < 2) { stepIdx = 0; pct = 14; }
                    else if (elapsed < 4) { stepIdx = 1; pct = 28; }
                    else if (elapsed < 6) { stepIdx = 2; pct = 42; }
                    else if (elapsed < 8) { stepIdx = 3; pct = 56; }
                    else if (elapsed < 10) { stepIdx = 4; pct = 70; }
                    else {
                        stepIdx = 5;
                        // Tiến chậm dần đều từ 72% đến 95% trong lúc chờ AI suy luận sâu
                        pct = Math.min(95, 72 + Math.round((elapsed - 10) * 0.7));
                    }
                } else {
                    stepIdx = Math.min(5, elapsed);
                    pct = Math.min(92, 18 + elapsed * 16);
                }
                setLoadingVisualState(stepIdx, pct, labels[stepIdx]);
            }, 1000);

            overlayQuoteTimer = setInterval(() => {
                if (!loadingQuoteEl) return;
                quoteIdx = (quoteIdx + 1) % SOOTHING_QUOTES.length;
                loadingQuoteEl.classList.add('is-fading');
                setTimeout(() => {
                    loadingQuoteEl.textContent = SOOTHING_QUOTES[quoteIdx];
                    loadingQuoteEl.classList.remove('is-fading');
                }, 260);
            }, 5200);

            overlay.classList.add('is-visible');
            overlay.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        }

        function finishLoadingAnimation(message = 'Hoàn tất bài luận nhân duyên!') {
            clearInterval(overlayTickTimer);
            clearInterval(overlayQuoteTimer);
            overlayTickTimer = null;
            overlayQuoteTimer = null;
            loadingStepsEls.forEach((li) => {
                li.classList.add('is-done');
                li.classList.remove('is-active');
            });
            if (loadingBarEl) loadingBarEl.style.width = '100%';
            if (loadingStageEl) loadingStageEl.textContent = message;
        }

        function hideLoading() {
            clearInterval(overlayTickTimer);
            clearInterval(overlayQuoteTimer);
            overlayTickTimer = null;
            overlayQuoteTimer = null;
            if (!overlay) return;
            overlay.classList.remove('is-visible');
            overlay.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        loadingCancelBtn?.addEventListener('click', () => {
            if (activeAbortController) {
                activeAbortController.abort();
                activeAbortController = null;
            }
            hideLoading();
        });

        // Main compatibility form
        const form = document.getElementById('mayhenMarriageForm');
        if (form) {
            const HANDOFF_STORAGE_KEY = 'mayhen_caoly_handoff_v1';
            let sessionHandoff = null;
            try {
                const rawHandoff = sessionStorage.getItem(HANDOFF_STORAGE_KEY);
                if (rawHandoff) {
                    sessionStorage.removeItem(HANDOFF_STORAGE_KEY);
                    const parsedHandoff = JSON.parse(rawHandoff);
                    if (parsedHandoff && (!parsedHandoff.ts || (Date.now() - Number(parsedHandoff.ts)) < 300000)) {
                        sessionHandoff = parsedHandoff;
                    }
                }
            } catch (_) {}

            // Xóa sạch query params thừa nếu người dùng mở từ link cũ
            if (window.location.search && window.history?.replaceState) {
                window.history.replaceState({}, '', window.location.pathname);
            }

            const prefill = sessionHandoff
                ? {
                    husband_year: Number(sessionHandoff.husband_year) || 2004,
                    wife_year: Number(sessionHandoff.wife_year) || 2002,
                    husband_calendar_type: sessionHandoff.husband_calendar_type === 'lunar' ? 'lunar' : 'solar',
                    wife_calendar_type: sessionHandoff.wife_calendar_type === 'lunar' ? 'lunar' : 'solar',
                    wedding_year: Number(form.querySelector('[name="wedding_year"]')?.value || (new Date().getFullYear() + 1)),
                    from_caoly: true,
                    use_ai: Boolean(sessionHandoff.use_ai),
                }
                : (initialPayload.prefill || null);

            const fromCaoLy = Boolean(prefill?.from_caoly);

            const formDraft = fromCaoLy
                ? { saveNow: () => {}, clear: () => {} }
                : bindFormDraft(form, 'marriage_compatibility', {
                    onRestored: () => {
                        showDraftRestoredBanner(form, {
                            message: '✦ Đã tự động khôi phục năm sinh và tùy chọn xem tuổi vợ chồng bạn đã nhập trước đó.',
                            onReset: () => {
                                formDraft.clear();
                                window.location.reload();
                            },
                        });
                    },
                });

            // Khi đi từ /cao-ly-dau-hinh sang: CHỈ điền sẵn năm sinh + cập nhật nhanh Hai Vòng Kết Duyên, đợi người dùng nhập đủ thông tin rồi mới bấm luận
            if (fromCaoLy) {
                const hYearEl = form.querySelector('[name="husband_year"]');
                const wYearEl = form.querySelector('[name="wife_year"]');
                const hCalEl = form.querySelector('[name="husband_calendar_type"]');
                const wCalEl = form.querySelector('[name="wife_calendar_type"]');
                const useAiEl = form.querySelector('[name="use_ai"]');
                const saveEl = form.querySelector('[name="save_report"]');
                if (hYearEl) hYearEl.value = String(prefill.husband_year);
                if (wYearEl) wYearEl.value = String(prefill.wife_year);
                if (hCalEl) hCalEl.value = prefill.husband_calendar_type;
                if (wCalEl) wCalEl.value = prefill.wife_calendar_type;
                if (useAiEl && prefill.use_ai) useAiEl.checked = true;
                if (saveEl) saveEl.checked = true;

                const banner = document.getElementById('mayhenMarriageHandoffBanner');
                if (banner) {
                    banner.style.display = 'block';
                    banner.innerHTML = `✦ Đã chuyển sẵn năm sinh <strong>Chồng ${esc(prefill.husband_year)}</strong> &times; <strong>Vợ ${esc(prefill.wife_year)}</strong> từ Cao Ly Đầu Hình. Mời bạn bổ sung thêm họ tên, ngày/tháng sinh (nếu có) rồi bấm <strong>Xem Tuổi Vợ Chồng &amp; Cao Ly Ngay</strong> để luận chi tiết.`;
                }

                // Cập nhật nhanh khung xem trước bên phải (không bật AI, không bật overlay)
                if (sessionHandoff) {
                    postJson(form.getAttribute('data-endpoint'), {
                        husband_name: '',
                        husband_calendar_type: prefill.husband_calendar_type,
                        husband_year: Number(prefill.husband_year),
                        wife_name: '',
                        wife_calendar_type: prefill.wife_calendar_type,
                        wife_year: Number(prefill.wife_year),
                        wedding_year: Number(prefill.wedding_year),
                        save_report: false,
                        use_ai: false,
                    }).then((previewRes) => {
                        if (previewRes?.analysis) {
                            renderCompatibilityWorkspace(previewRes.analysis, previewRes.ai_report, baguaCtrl);
                        }
                    }).catch(() => {});
                }

                setTimeout(() => {
                    form.querySelector('[name="husband_name"]')?.focus();
                }, 150);
            }

            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                formDraft.saveNow();
                const errEl = document.getElementById('mayhenMarriageFormError');
                if (errEl) errEl.innerHTML = '';

                const fd = new FormData(form);
                const payload = {
                    husband_name: String(fd.get('husband_name') || '').trim(),
                    husband_calendar_type: fd.get('husband_calendar_type') || 'solar',
                    husband_year: Number(fd.get('husband_year')),
                    husband_month: fd.get('husband_month') ? Number(fd.get('husband_month')) : null,
                    husband_day: fd.get('husband_day') ? Number(fd.get('husband_day')) : null,
                    wife_name: String(fd.get('wife_name') || '').trim(),
                    wife_calendar_type: fd.get('wife_calendar_type') || 'solar',
                    wife_year: Number(fd.get('wife_year')),
                    wife_month: fd.get('wife_month') ? Number(fd.get('wife_month')) : null,
                    wife_day: fd.get('wife_day') ? Number(fd.get('wife_day')) : null,
                    wedding_year: fd.get('wedding_year') ? Number(fd.get('wedding_year')) : null,
                    save_report: fd.get('save_report') === '1',
                    use_ai: fd.get('use_ai') === '1',
                };

                const husbandLabel = payload.husband_name
                    ? `${payload.husband_name} (${payload.husband_year})`
                    : `Chồng (${payload.husband_year})`;
                const wifeLabel = payload.wife_name
                    ? `${payload.wife_name} (${payload.wife_year})`
                    : `Vợ (${payload.wife_year})`;

                if (activeAbortController) activeAbortController.abort();
                activeAbortController = new AbortController();

                showLoading({
                    useAi: payload.use_ai,
                    husbandLabel,
                    wifeLabel,
                    husbandYear: payload.husband_year,
                    wifeYear: payload.wife_year,
                });

                const endpoint = form.getAttribute('data-endpoint');
                const handleSuccess = async (res, fallbackStatusNote = '') => {
                    finishLoadingAnimation(
                        res.saved_url
                            ? 'Đã hoàn tất bài luận — đang mở trang hồ sơ...'
                            : 'Đã hoàn tất bài luận nhân duyên!'
                    );
                    await new Promise((r) => setTimeout(r, 380));
                    if (res.saved_url) {
                        formDraft.clear();
                        window.location.href = res.saved_url;
                        return;
                    }
                    const note = fallbackStatusNote || (res.ai_fallback_used
                        ? 'Hệ thống AI hiện tạm bận nên đã tự động trình bày bản <strong>Phân Tích Dân Gian Chuẩn Cổ Truyền (6 Lớp)</strong> đầy đủ và rõ ràng nhất cho hai bạn (không trừ lượt AI).'
                        : '');
                    renderCompatibilityWorkspace(res.analysis, res.ai_report, baguaCtrl, {
                        statusNote: note,
                    });
                    hideLoading();
                    document.getElementById('mayhenMarriageAnalysisSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                };

                try {
                    const [res] = await Promise.all([
                        postJson(endpoint, payload, activeAbortController.signal),
                        new Promise((r) => setTimeout(r, 900)),
                    ]);
                    activeAbortController = null;
                    await handleSuccess(res);
                } catch (err) {
                    if (err?.name === 'AbortError') return;

                    // Nếu bật AI mà máy chủ AI phản hồi chậm/lỗi 5xx, tự động chuyển sang bản Phân Tích Dân Gian 6 lớp (vẫn lưu & chuyển sang trang kết quả)
                    if (payload.use_ai && (!err.status || err.status >= 500)) {
                        try {
                            if (loadingStageEl) {
                                loadingStageEl.textContent = 'AI phản hồi chậm — đang hoàn thiện bản Phân Tích Dân Gian 6 lớp...';
                            }
                            const folkRes = await postJson(endpoint, {
                                ...payload,
                                use_ai: false,
                            }, activeAbortController?.signal);
                            activeAbortController = null;
                            await handleSuccess(
                                folkRes,
                                'Hệ thống AI hiện tạm bận nên Mây Hẹn đã tự động hoàn thiện bản <strong>Phân Tích Dân Gian Chuẩn Cổ Truyền (6 Lớp)</strong> đầy đủ cho hai bạn (không trừ lượt AI).'
                            );
                            return;
                        } catch (_) {}
                    }

                    activeAbortController = null;
                    hideLoading();
                    if (errEl) {
                        if (err.status === 401) {
                            formDraft.saveNow();
                            const loginUrl = err.data?.login_url || `/dang-nhap?redirect=${encodeURIComponent(window.location.pathname)}`;
                            errEl.innerHTML = `${esc(err.message)} <a href="${esc(loginUrl)}" style="color:#85182A;font-weight:700;margin-left:6px;text-decoration:underline;">Đăng nhập ngay &rarr;</a>`;
                        } else {
                            errEl.innerHTML = `${esc(err.message)} <a href="/bang-gia" style="color:#1E4D3B;font-weight:600;margin-left:4px;">Xem Bảng Giá &rarr;</a>`;
                        }
                    }
                }
            });
        }

        // Toggle Share on Sổ Nhân Duyên
        const shareBtn = document.getElementById('mayhenMarriageToggleShareBtn');
        if (shareBtn) {
            shareBtn.addEventListener('click', async () => {
                shareBtn.disabled = true;
                try {
                    const res = await postJson(shareBtn.getAttribute('data-endpoint'), {});
                    const box = document.getElementById('mayhenMarriageShareBox');
                    if (res.is_shared && res.share_url) {
                        shareBtn.textContent = 'Tắt Link Chia Sẻ Ẩn Danh';
                        if (box) {
                            box.style.display = 'block';
                            box.innerHTML = `Link chia sẻ ẩn danh: <a href="${esc(res.share_url)}" target="_blank" style="font-weight:600;color:#1E4D3B;">${esc(res.share_url)}</a>`;
                        }
                    } else {
                        shareBtn.textContent = 'Tạo Link Chia Sẻ Ẩn Danh';
                        if (box) { box.style.display = 'none'; box.innerHTML = ''; }
                    }
                } catch (_) {} finally { shareBtn.disabled = false; }
            });
        }

        // Followup AI Form on Sổ Nhân Duyên
        const fuForm = document.getElementById('mayhenMarriageFollowupForm');
        if (fuForm) {
            fuForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const inp = fuForm.querySelector('input[name="question"]');
                const list = document.getElementById('mayhenMarriageFollowupList');
                const errEl = document.getElementById('mayhenMarriageFollowupError');
                if (errEl) errEl.textContent = '';
                try {
                    const res = await postJson(fuForm.getAttribute('data-endpoint'), { question: inp.value });
                    if (list) {
                        const div = document.createElement('div');
                        div.style.cssText = 'padding:12px 14px;background:#FAF5EB;border:1px solid rgba(178,146,94,0.3);border-radius:10px;margin-bottom:10px;font-size:13.5px;';
                        div.innerHTML = `<div style="font-weight:600;color:#85182A;margin-bottom:4px;">Hỏi: ${esc(res.followup.question)}</div><div class="mayhen_md_prose">${formatSafeAiMarkdown(res.followup.answer)}</div>`;
                        list.prepend(div);
                    }
                    inp.value = '';
                } catch (err) {
                    if (errEl) errEl.textContent = err.message;
                }
            });
        }

        // Lightbox phóng to 5 ảnh demo trên trang /cao-ly-dau-hinh
        const clLightbox = document.getElementById('mayhenCaoLyLightbox');
        const clLightboxImg = document.getElementById('mayhenCaoLyLightboxImg');
        const clLightboxCap = document.getElementById('mayhenCaoLyLightboxCaption');
        if (clLightbox && clLightboxImg) {
            const closeClLightbox = () => {
                clLightbox.hidden = true;
                clLightboxImg.src = '';
                document.body.style.overflow = '';
            };

            document.addEventListener('click', (e) => {
                const trigger = e.target.closest?.('[data-cl-lightbox-src]');
                if (trigger) {
                    const src = trigger.getAttribute('data-cl-lightbox-src') || '';
                    const cap = trigger.getAttribute('data-cl-lightbox-caption') || '';
                    if (!src) return;
                    clLightboxImg.src = src;
                    clLightboxImg.alt = cap || 'Ảnh demo Cao Ly Đầu Hình';
                    if (clLightboxCap) clLightboxCap.textContent = cap;
                    clLightbox.hidden = false;
                    document.body.style.overflow = 'hidden';
                    return;
                }
                if (e.target.closest?.('[data-cl-lightbox-close]')) {
                    closeClLightbox();
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !clLightbox.hidden) {
                    closeClLightbox();
                }
            });
        }
    });
})();

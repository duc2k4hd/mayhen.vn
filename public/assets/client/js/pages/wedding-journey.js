/**
 * Mây Hẹn – The Wedding Journey & 3D Couple Co-Planning Studio (Pure Vanilla ES Module)
 * - Date Finder (/xem-ngay-cuoi)
 * - Planner Landing (/to-chuc-dam-cuoi) & Interactive 6-Step Tutorial (/to-chuc-dam-cuoi/huong-dan)
 * - Public Day-of Run-Sheet & 3D Table Finder (/to-chuc-dam-cuoi/chia-se/{token})
 * - Couple Co-Planning 3D Workspace (/to-chuc-dam-cuoi/du-an/{slug})
 */
import { bindFormDraft, showDraftRestoredBanner } from '../common/tool-draft.js';
import { MayhenHall3DEngine, TABLE_GROUP_COLORS, countTableSeats } from './wedding-hall-3d.js';

(function () {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatVnd(n) {
        const val = Math.round(Number(n) || 0);
        return val.toLocaleString('vi-VN') + ' ₫';
    }

    let toastTimer = null;
    function showToast(message) {
        let toast = document.getElementById('mayhenWeddingToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'mayhenWeddingToast';
            toast.className = 'mayhen_wedding_toast';
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.hidden = false;
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => {
            toast.hidden = true;
        }, 3200);
    }

    function showOverlay(title, desc) {
        const overlay = document.getElementById('mayhenWeddingOverlay');
        if (!overlay) return;
        const t = overlay.querySelector('[data-overlay-title]');
        const d = overlay.querySelector('[data-overlay-desc]');
        if (t && title) t.textContent = title;
        if (d && desc) d.textContent = desc;
        overlay.classList.add('is-open');
    }

    function hideOverlay() {
        const overlay = document.getElementById('mayhenWeddingOverlay');
        if (overlay) overlay.classList.remove('is-open');
    }

    async function apiJson(url, method, body) {
        const res = await fetch(url, {
            method: method || 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: body ? JSON.stringify(body) : undefined,
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const err = new Error(data.message || 'Có lỗi xảy ra, vui lòng thử lại.');
            err.status = res.status;
            err.data = data;
            throw err;
        }
        return data;
    }

    function buildDemoHallPlan(guestCount = 120, theme = 'royal_champagne') {
        let tableCount = Math.min(16, Math.max(8, Math.ceil(guestCount / 10)));
        if (tableCount % 2 !== 0) tableCount += 1;

        const leftCols = [155, 315];
        const rightCols = [645, 805];
        const rows = [170, 290, 410, 510];
        const slots = [];
        rows.forEach((y, rIdx) => {
            slots.push({ x: leftCols[1], y, side: 'groom', row: rIdx });
            slots.push({ x: rightCols[0], y, side: 'bride', row: rIdx });
            slots.push({ x: leftCols[0], y, side: 'groom', row: rIdx });
            slots.push({ x: rightCols[1], y, side: 'bride', row: rIdx });
        });

        const tables = slots.slice(0, tableCount).map((slot, idx) => {
            const isVip = idx < 2;
            const group = isVip
                ? 'vip'
                : (slot.row <= 1 ? (slot.side === 'groom' ? 'groom_family' : 'bride_family') : (slot.row === 2 ? 'friends' : 'colleagues'));
            const seats = Math.min(10, Math.max(7, Math.round(guestCount / tableCount)));
            return {
                id: 'DEMO_' + (idx + 1),
                label: isVip ? (slot.side === 'groom' ? 'VIP Nhà Trai' : 'VIP Nhà Gái') : ('Bàn ' + (idx + 1)),
                x: slot.x,
                y: slot.y,
                radius: 38,
                capacity: 10,
                group,
                guests: [group === 'vip' ? `Gia đình Hai Họ (${seats} khách)` : `Nhóm khách mời (${seats} khách)`],
            };
        });

        return {
            room_width: 960,
            room_height: 620,
            theme,
            stage: { x: 300, y: 20, width: 360, height: 72, label: 'Sân Khấu Lễ Thành Hôn' },
            aisle: { x: 444, y: 94, width: 72, height: 436, label: 'Lối Đi Lễ Đường' },
            arch: { x: 425, y: 544, width: 110, height: 44, label: 'Cổng Hoa Đón Khách', visible: true },
            reception: { x: 88, y: 544, width: 195, height: 44, label: 'Bàn Lễ Tân & Tiền Mừng', visible: true },
            photobooth: { x: 677, y: 544, width: 195, height: 44, label: 'Backdrop Chụp Ảnh', visible: true },
            tables,
        };
    }

    /* =========================================================================
     * 1. DATE FINDER PAGE (/xem-ngay-cuoi)
     * ========================================================================= */
    function initDateFinder() {
        const root = document.querySelector('[data-wedding-page="date-finder"]');
        if (!root) return;

        const form = document.getElementById('weddingDateFilterForm');
        const calendarEl = document.getElementById('weddingDateCalendar');
        const recommendedEl = document.getElementById('weddingDateRecommended');
        const detailEl = document.getElementById('weddingDateDetail');
        const compareBox = document.getElementById('weddingDateCompareBox');
        const coupleMetaEl = document.getElementById('weddingCoupleMeta');
        const findUrl = root.getAttribute('data-find-url');
        const compareUrl = root.getAttribute('data-compare-url');

        let currentData = null;
        try {
            currentData = JSON.parse(root.getAttribute('data-initial') || 'null');
        } catch {
            currentData = null;
        }
        const selectedCompare = new Set();

        function renderCalendar(data) {
            if (!data || !calendarEl) return;
            currentData = data;

            if (coupleMetaEl) {
                const parts = [];
                if (data.couple?.kim_lau) {
                    const kl = data.couple.kim_lau;
                    parts.push(
                        '<div class="mayhen_wedding_budget_alert ' + (kl.is_kim_lau ? 'mayhen_wedding_budget_alert--warn' : 'mayhen_wedding_budget_alert--info') + '">' +
                        '<strong>Kim Lâu năm ' + escapeHtml(kl.wedding_year) + ':</strong> ' + escapeHtml(kl.label) +
                        '<div class="mayhen_wedding_table_sub">' + escapeHtml(kl.note) + '</div></div>'
                    );
                }
                if (data.couple?.dai_loi && data.couple.dai_loi.enabled) {
                    const dl = data.couple.dai_loi;
                    parts.push(
                        '<div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--info">' +
                        '<strong>Hành Giá Đại Lợi Nguyệt (Tuổi ' + escapeHtml(dl.bride_branch) + '):</strong> Đại Lợi tháng ' +
                        escapeHtml((dl.dai_loi || []).join(', ')) + ' ÂL · Tiểu Lợi tháng ' + escapeHtml((dl.tieu_loi || []).join(', ')) + ' ÂL.' +
                        '<div class="mayhen_wedding_table_sub">' + escapeHtml(dl.source) + '</div></div>'
                    );
                }
                coupleMetaEl.innerHTML = parts.join('');
            }

            const days = data.calendar_days || [];
            if (days.length === 0) {
                calendarEl.innerHTML = '<p>Không có dữ liệu ngày trong tháng này.</p>';
                return;
            }
            const firstParts = days[0].iso_date.split('-').map(Number);
            const firstDow = new Date(firstParts[0], firstParts[1] - 1, firstParts[2]).getDay();
            const pad = (firstDow + 6) % 7;

            let html = '';
            for (let i = 0; i < pad; i++) {
                html += '<div></div>';
            }

            days.forEach((d) => {
                const blocked = !d.passes_hard_constraints;
                const isSel = selectedCompare.has(d.iso_date);
                const cls = [
                    'mayhen_wedding_date_cell',
                    blocked ? 'is-blocked' : ('is-' + d.tier),
                    isSel ? 'is-selected' : '',
                ].join(' ');
                const badgeCls = 'mayhen_wedding_date_badge mayhen_wedding_date_badge--' + d.tier;
                const solarDay = d.solar?.day ?? d.iso_date.slice(-2);
                const lunarShort = (d.lunar?.day ?? '') + '/' + (d.lunar?.month ?? '') + (d.lunar?.is_leap ? 'N' : '');

                html +=
                    '<button type="button" class="' + cls + '" data-iso="' + escapeHtml(d.iso_date) + '">' +
                    '<div>' +
                    '<div class="mayhen_wedding_date_cell_solar">' + escapeHtml(solarDay) + (d.is_weekend ? ' <span class="mayhen_wedding_text_crimson">CT</span>' : '') + '</div>' +
                    '<div class="mayhen_wedding_date_cell_lunar">' + escapeHtml(lunarShort) + ' ÂL · ' + escapeHtml(d.truc?.name || '') + '</div>' +
                    '</div>' +
                    '<span class="' + badgeCls + '">' + (blocked ? 'Lọc ẩn' : escapeHtml(d.tier === 'favorable' ? 'Thuận lợi' : (d.tier === 'balanced' ? 'Cân nhắc' : 'Lưu ý'))) + '</span>' +
                    '</button>';
            });

            calendarEl.innerHTML = html;

            if (recommendedEl) {
                const rec = data.recommended || [];
                if (rec.length === 0) {
                    recommendedEl.innerHTML = '<div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--warn">Không có ngày nào thỏa mãn đồng thời các ràng buộc thực tế bạn chọn trong tháng này.</div>';
                } else {
                    recommendedEl.innerHTML = rec.map((d) => {
                        const checked = selectedCompare.has(d.iso_date);
                        return (
                            '<div class="mayhen_wedding_timeline_item">' +
                            '<div class="mayhen_wedding_timeline_time">' + escapeHtml(d.solar?.label || d.iso_date) +
                            '<div class="mayhen_wedding_table_sub">' + escapeHtml(d.weekday || '') + ' · ' + escapeHtml(d.lunar?.day + '/' + d.lunar?.month + ' ÂL') + '</div></div>' +
                            '<div><strong>' + escapeHtml(d.day_quality?.label + ' (' + d.day_quality?.god_name + ')') + ' · Trực ' + escapeHtml(d.truc?.name) + '</strong>' +
                            '<div class="mayhen_wedding_table_sub">Can Chi: ' + escapeHtml(d.can_chi_day) + ' · ' + escapeHtml(d.tier_label) + '</div></div>' +
                            '<div class="mayhen_wedding_btn_row">' +
                            '<button type="button" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm" data-inspect-iso="' + escapeHtml(d.iso_date) + '">Chi tiết</button>' +
                            '<button type="button" class="mayhen_wedding_planner_btn ' + (checked ? 'mayhen_wedding_planner_btn--crimson' : 'mayhen_wedding_planner_btn--primary') + ' mayhen_wedding_planner_btn--sm" data-compare-toggle="' + escapeHtml(d.iso_date) + '">' + (checked ? '✓ Đã chọn' : '+ So sánh') + '</button>' +
                            '</div></div>'
                        );
                    }).join('');
                }
            }

            if (days.length > 0) {
                renderDayDetail((data.recommended && data.recommended[0]) || days[0]);
            }
        }

        function renderDayDetail(d) {
            if (!d || !detailEl) return;
            const favHtml = (d.favorable_rules || []).map((r) => '<li>' + escapeHtml(r) + '</li>').join('') || '<li>Chưa có yếu tố nổi bật riêng.</li>';
            const cauHtml = (d.caution_rules || []).map((r) => '<li>' + escapeHtml(r) + '</li>').join('') || '<li>Không ghi nhận kiêng kỵ trọng yếu.</li>';
            const winHtml = (d.ceremony_windows || []).map((w) =>
                '<li><strong>' + escapeHtml(w.slot) + ' (' + escapeHtml(w.range) + ')</strong> — Khởi hành dự kiến ' + escapeHtml(w.suggested_departure) + '. ' + escapeHtml(w.note) + '</li>'
            ).join('') || '<li>Tham khảo 6 khung giờ Hoàng Đạo trong ngày.</li>';

            detailEl.innerHTML =
                '<div class="mayhen_wedding_section_head">' +
                '<div><h3>' + escapeHtml(d.weekday + ', ' + (d.solar?.label || d.iso_date)) + '</h3>' +
                '<div class="mayhen_wedding_table_sub">Âm lịch: ' + escapeHtml(d.lunar?.label_full || '') + ' · Ngày ' + escapeHtml(d.can_chi_day) + ' · Hỷ Thần: ' + escapeHtml(d.directions?.hy_than || '') + '</div></div>' +
                '<button type="button" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson mayhen_wedding_planner_btn--sm" data-compare-toggle="' + escapeHtml(d.iso_date) + '">' + (selectedCompare.has(d.iso_date) ? '✓ Đang so sánh' : '+ Đưa vào bảng so sánh') + '</button>' +
                '</div>' +
                '<div class="mayhen_wedding_planner_grid_equal">' +
                '<div class="mayhen_wedding_side_card mayhen_wedding_side_card--surplus"><strong>Yếu tố thuận lợi</strong><ul class="mayhen_wedding_clean_list">' + favHtml + '</ul></div>' +
                '<div class="mayhen_wedding_side_card mayhen_wedding_side_card--deficit"><strong>Điểm cần lưu tâm</strong><ul class="mayhen_wedding_clean_list">' + cauHtml + '</ul></div>' +
                '</div>' +
                '<div class="mayhen_wedding_cta_box"><strong>Khung giờ Hoàng Đạo ban ngày &amp; Đệm di chuyển</strong><ul class="mayhen_wedding_clean_list">' + winHtml + '</ul></div>';

            updateAlmanac3DScene(d);
        }

        async function runCompare() {
            if (!compareBox) return;
            const list = Array.from(selectedCompare);
            if (list.length === 0) {
                compareBox.innerHTML = '<p class="mayhen_wedding_helper_note">Chọn từ 2 đến 5 ngày trên lịch để so sánh song song.</p>';
                return;
            }
            try {
                const payload = collectFilterPayload();
                const res = await apiJson(compareUrl, 'POST', {
                    dates: list,
                    activity: payload.activity,
                    groom_year: payload.groom_year,
                    bride_year: payload.bride_year,
                    check_dai_loi: payload.check_dai_loi,
                });
                const cands = res.data?.candidates || [];
                compareBox.innerHTML =
                    '<div class="mayhen_wedding_date_compare_table_wrap"><table class="mayhen_wedding_date_compare_table"><thead><tr>' +
                    '<th>Ngày Dương / Âm</th><th>Thứ</th><th>Hoàng Đạo &amp; Trực</th><th>Lưu ý</th><th>Giờ đẹp ban ngày</th><th>Phân bậc</th>' +
                    '</tr></thead><tbody>' +
                    cands.map((c) =>
                        '<tr>' +
                        '<td><strong>' + escapeHtml(c.solar?.label || c.iso_date) + '</strong><div class="mayhen_wedding_table_sub">' + escapeHtml(c.lunar?.day + '/' + c.lunar?.month + ' ÂL · ' + c.can_chi_day) + '</div></td>' +
                        '<td>' + escapeHtml(c.weekday) + '</td>' +
                        '<td>' + escapeHtml(c.day_quality?.label + ' (' + c.day_quality?.god_name + ')') + '<br>Trực ' + escapeHtml(c.truc?.name) + '</td>' +
                        '<td>' + escapeHtml((c.caution_rules || []).slice(0, 2).join('; ') || 'Không có lưu ý lớn') + '</td>' +
                        '<td>' + escapeHtml((c.daylight_hoang_dao_hours || []).map((h) => h.branch_name).join(', ') || 'Ít giờ ban ngày') + '</td>' +
                        '<td><span class="mayhen_wedding_date_badge mayhen_wedding_date_badge--' + escapeHtml(c.tier) + '">' + escapeHtml(c.tier_label) + '</span></td>' +
                        '</tr>'
                    ).join('') +
                    '</tbody></table></div>';
            } catch (e) {
                compareBox.innerHTML = '<div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--warn">' + escapeHtml(e.message) + '</div>';
            }
        }

        function collectFilterPayload() {
            const fd = new FormData(form);
            const excludedRaw = String(fd.get('excluded_dates_text') || '').split(/[\s,;]+/).filter((s) => /^\d{4}-\d{2}-\d{2}$/.test(s));
            return {
                year: Number(fd.get('year')) || new Date().getFullYear(),
                month: Number(fd.get('month')) || (new Date().getMonth() + 1),
                activity: String(fd.get('activity') || 'le_thanh_hon'),
                weekends_only: fd.get('weekends_only') === '1',
                min_prep_days: Number(fd.get('min_prep_days')) || 0,
                excluded_dates: excludedRaw,
                groom_year: fd.get('groom_year') ? Number(fd.get('groom_year')) : null,
                bride_year: fd.get('bride_year') ? Number(fd.get('bride_year')) : null,
                check_kim_lau: fd.get('check_kim_lau') === '1',
                check_dai_loi: fd.get('check_dai_loi') === '1',
                avoid_clash_couple: fd.get('avoid_clash_couple') === '1',
                prefer_daylight_hours: true,
            };
        }

        form?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            showOverlay('Đang tra cứu Lịch Vạn Niên & lọc ngày cưới...', 'Kết hợp ràng buộc thực tế và quy tắc truyền thống UTC+7.');
            try {
                const res = await apiJson(findUrl, 'POST', collectFilterPayload());
                renderCalendar(res.data);
            } catch (e) {
                showToast(e.message);
            } finally {
                hideOverlay();
            }
        });

        root.addEventListener('click', (ev) => {
            const cell = ev.target.closest('.mayhen_wedding_date_cell');
            if (cell && currentData) {
                const iso = cell.getAttribute('data-iso');
                const found = (currentData.calendar_days || []).find((x) => x.iso_date === iso);
                if (found) renderDayDetail(found);
                return;
            }
            const inspectBtn = ev.target.closest('[data-inspect-iso]');
            if (inspectBtn && currentData) {
                const iso = inspectBtn.getAttribute('data-inspect-iso');
                const found = (currentData.calendar_days || []).find((x) => x.iso_date === iso);
                if (found) {
                    renderDayDetail(found);
                    detailEl?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                return;
            }
            const cmpBtn = ev.target.closest('[data-compare-toggle]');
            if (cmpBtn) {
                const iso = cmpBtn.getAttribute('data-compare-toggle');
                if (selectedCompare.has(iso)) {
                    selectedCompare.delete(iso);
                } else if (selectedCompare.size < 5) {
                    selectedCompare.add(iso);
                } else {
                    showToast('Chỉ so sánh tối đa 5 ngày ứng viên cùng lúc.');
                    return;
                }
                if (currentData) renderCalendar(currentData);
                runCompare();
            }
        });

        if (currentData) {
            renderCalendar(currentData);
            runCompare();
        }
    }

    /* =========================================================================
     * 2. PLANNER LANDING (/to-chuc-dam-cuoi) & TUTORIAL (/huong-dan)
     * ========================================================================= */
    function initPlannerLanding() {
        const root = document.querySelector('[data-wedding-page="planner-landing"]');
        if (!root) return;

        const canvas = document.getElementById('publicLandingHall3DCanvas');
        if (canvas) {
            let demoPlan = null;
            try {
                demoPlan = JSON.parse(root.getAttribute('data-demo-floorplan') || 'null');
            } catch {
                demoPlan = null;
            }
            if (!demoPlan) demoPlan = buildDemoHallPlan(120);

            const engine = new MayhenHall3DEngine(canvas, {
                plan: demoPlan,
                coupleTitle: 'Minh Quân ♥ Thảo Vy',
            });

            root.querySelectorAll('[data-demo-hall-guests]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    root.querySelectorAll('[data-demo-hall-guests]').forEach((b) => b.classList.remove('is-active'));
                    btn.classList.add('is-active');
                    const count = Number(btn.getAttribute('data-demo-hall-guests')) || 120;
                    const theme = document.getElementById('landingHallThemeSelect')?.value || 'royal_champagne';
                    engine.setPlan(buildDemoHallPlan(count, theme));
                });
            });

            root.querySelectorAll('[data-hall3d-cam]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    root.querySelectorAll('[data-hall3d-cam]').forEach((b) => b.classList.remove('is-active'));
                    btn.classList.add('is-active');
                    engine.setCameraPreset(btn.getAttribute('data-hall3d-cam'));
                });
            });

            document.getElementById('landingHallThemeSelect')?.addEventListener('change', (ev) => {
                engine.setTheme(ev.target.value);
            });
        }

        const budgetForm = document.getElementById('quickBudgetForm');
        const budgetOut = document.getElementById('quickBudgetResult');
        const budgetUrl = root.getAttribute('data-quick-budget-url');

        budgetForm?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const fd = new FormData(budgetForm);
            try {
                const res = await apiJson(budgetUrl, 'POST', {
                    total_budget_vnd: Number(fd.get('total_budget_vnd')) || 150000000,
                    guest_count: Number(fd.get('guest_count')) || 150,
                    seats_per_table: Number(fd.get('seats_per_table')) || 10,
                });
                const d = res.data;
                if (budgetOut) {
                    budgetOut.innerHTML =
                        '<div class="mayhen_wedding_planner_grid_3">' +
                        '<div class="mayhen_wedding_budget_kpi"><div class="mayhen_wedding_budget_kpi_label">Số bàn chính + dự phòng</div><div class="mayhen_wedding_budget_kpi_value">' + escapeHtml(d.estimated_tables) + ' + ' + escapeHtml(d.reserve_tables) + ' bàn</div></div>' +
                        '<div class="mayhen_wedding_budget_kpi"><div class="mayhen_wedding_budget_kpi_label">Chi phí bình quân / khách</div><div class="mayhen_wedding_budget_kpi_value mayhen_wedding_budget_kpi_value--jade">' + escapeHtml(formatVnd(d.cost_per_guest_vnd)) + '</div></div>' +
                        '<div class="mayhen_wedding_budget_kpi"><div class="mayhen_wedding_budget_kpi_label">Tổng ngân sách (VND nguyên)</div><div class="mayhen_wedding_budget_kpi_value mayhen_wedding_budget_kpi_value--crimson">' + escapeHtml(formatVnd(d.total_budget_vnd)) + '</div></div>' +
                        '</div>' +
                        '<div class="mayhen_wedding_date_compare_table_wrap"><table class="mayhen_wedding_date_compare_table"><thead><tr><th>Hạng mục</th><th>Tỷ trọng</th><th>Phân bổ đề xuất (VND)</th></tr></thead><tbody>' +
                        (d.allocations || []).map((a) =>
                            '<tr><td>' + escapeHtml(a.label) + '</td><td>' + escapeHtml(a.ratio) + '%</td><td><strong>' + escapeHtml(formatVnd(a.budgeted_vnd)) + '</strong></td></tr>'
                        ).join('') +
                        '</tbody></table></div>';
                }
            } catch (e) {
                if (budgetOut) {
                    budgetOut.innerHTML = '<div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--warn">' + escapeHtml(e.message) + '</div>';
                }
            }
        });

        initScriptGenerator(root);
        initCreateProjectForm();
    }

    function initTutorialPage() {
        const root = document.querySelector('[data-wedding-page="tutorial"]');
        if (!root) return;

        const canvas = document.getElementById('tutorialHall3DCanvas');
        if (!canvas) return;

        let demoPlan = null;
        try {
            demoPlan = JSON.parse(root.getAttribute('data-demo-floorplan') || 'null');
        } catch {
            demoPlan = buildDemoHallPlan(120);
        }

        const engine = new MayhenHall3DEngine(canvas, {
            plan: demoPlan || buildDemoHallPlan(120),
            coupleTitle: 'Minh Quân ♥ Thảo Vy',
            onSelectTable: (_idx, t) => {
                showToast(`${t.label}: ${(t.guests || []).join(', ') || 'Bàn trống'}`);
            },
        });

        root.querySelectorAll('[data-hall3d-cam]').forEach((btn) => {
            btn.addEventListener('click', () => {
                root.querySelectorAll('[data-hall3d-cam]').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                engine.setCameraPreset(btn.getAttribute('data-hall3d-cam'));
            });
        });

        document.getElementById('tutorialHallThemeSelect')?.addEventListener('change', (ev) => {
            engine.setTheme(ev.target.value);
        });

        document.getElementById('tutorialHallSearch')?.addEventListener('input', (ev) => {
            const matches = engine.setSearchQuery(ev.target.value);
            if (ev.target.value.trim() && matches.length > 0) {
                const names = matches.map((i) => demoPlan.tables[i]?.label).join(', ');
                showToast(`Tìm thấy tại: ${names}`);
            }
        });
    }

    /* =========================================================================
     * 3. PUBLIC DAY-OF RUN-SHEET & 3D TABLE FINDER (/chia-se/{token})
     * ========================================================================= */
    function initPublicSharePage() {
        const root = document.querySelector('[data-wedding-page="public-share"]');
        if (!root) return;

        let floorplan = null;
        try {
            floorplan = JSON.parse(root.getAttribute('data-floorplan') || 'null');
        } catch {
            floorplan = buildDemoHallPlan(100);
        }

        const canvas = document.getElementById('publicShareHall3DCanvas');
        const cards = root.querySelectorAll('[data-share-table-card]');
        const resultBanner = document.getElementById('shareGuestFinderResult');

        const highlightDirectoryCard = (idx) => {
            cards.forEach((c) => {
                const matched = Number(c.getAttribute('data-share-table-card')) === idx;
                c.classList.toggle('is-highlighted', matched);
                if (matched) {
                    c.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });
        };

        const engine = canvas
            ? new MayhenHall3DEngine(canvas, {
                plan: floorplan,
                coupleTitle: root.getAttribute('data-couple-title') || 'Lễ Thành Hôn',
                onSelectTable: (idx, table) => {
                    highlightDirectoryCard(idx);
                    if (resultBanner) {
                        resultBanner.hidden = false;
                        resultBanner.textContent = `${table.label}: ${(table.guests || []).join(' · ') || 'Đang để trống'}`;
                    }
                },
            })
            : null;

        cards.forEach((card) => {
            card.addEventListener('click', () => {
                const idx = Number(card.getAttribute('data-share-table-card'));
                highlightDirectoryCard(idx);
                engine?.setSelectedTable(idx);
            });
        });

        root.querySelectorAll('[data-hall3d-cam]').forEach((btn) => {
            btn.addEventListener('click', () => {
                root.querySelectorAll('[data-hall3d-cam]').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                engine?.setCameraPreset(btn.getAttribute('data-hall3d-cam'));
            });
        });

        document.getElementById('shareGuestFinderInput')?.addEventListener('input', (ev) => {
            const q = ev.target.value.trim();
            const matchedIndices = engine ? engine.setSearchQuery(q) : [];
            cards.forEach((c) => {
                const idx = Number(c.getAttribute('data-share-table-card'));
                c.classList.toggle('is-highlighted', matchedIndices.includes(idx));
            });

            if (!resultBanner) return;
            if (!q) {
                resultBanner.hidden = true;
                return;
            }
            resultBanner.hidden = false;
            if (matchedIndices.length === 0) {
                resultBanner.textContent = `Chưa tìm thấy khách khớp với "${q}". Vui lòng kiểm tra lại dấu tiếng Việt hoặc liên hệ lễ tân.`;
            } else {
                const labels = matchedIndices.map((i) => floorplan.tables?.[i]?.label || ('Bàn ' + (i + 1)));
                resultBanner.textContent = `Khách "${q}" được xếp tại: ${labels.join(', ')} (đã tô sáng màu xanh ngọc trên Sảnh 3D).`;
            }
        });

        document.getElementById('printRunsheetBtn')?.addEventListener('click', () => window.print());
        document.getElementById('exportShareHall3DBtn')?.addEventListener('click', () => engine?.exportPng());
    }

    /* =========================================================================
     * 4. SCRIPT GENERATOR & PROJECT CREATOR HELPERS
     * ========================================================================= */
    function initScriptGenerator(root) {
        const scriptForm = document.getElementById('weddingScriptForm');
        const scriptOut = document.getElementById('weddingScriptOutput');
        const scriptUrl = root.getAttribute('data-script-url');
        if (!scriptForm || !scriptOut || !scriptUrl) return;

        const projectSlug = root.getAttribute('data-project-slug') || '';
        const draftKey = projectSlug ? `wedding_script_${projectSlug}` : 'wedding_script';
        const scriptDraft = bindFormDraft(scriptForm, draftKey, {
            onRestored: () => {
                showDraftRestoredBanner(scriptForm, {
                    message: '✦ Đã tự động khôi phục thông tin kịch bản đám cưới bạn đã nhập trước đó.',
                    onReset: () => {
                        scriptDraft.clear();
                        window.location.reload();
                    },
                });
            },
        });

        scriptForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            scriptDraft.saveNow();
            const fd = new FormData(scriptForm);
            const useAi = fd.get('use_ai') === '1';
            showOverlay(
                useAi ? 'AI Wedding Concierge đang biên soạn nội dung...' : 'Đang tạo bản mẫu chuẩn biên tập...',
                'Hệ thống đang cá nhân hóa theo đúng tên cặp đôi, vùng miền và ngày cưới.'
            );
            try {
                const res = await apiJson(scriptUrl, 'POST', {
                    script_type: String(fd.get('script_type') || 'mc_ceremony'),
                    groom_name: String(fd.get('groom_name') || ''),
                    bride_name: String(fd.get('bride_name') || ''),
                    wedding_date: String(fd.get('wedding_date') || ''),
                    region: String(fd.get('region') || 'bac'),
                    tone: String(fd.get('tone') || 'Trang trọng, ấm áp'),
                    custom_notes: String(fd.get('custom_notes') || ''),
                    use_ai: useAi,
                    project_slug: projectSlug || null,
                });
                scriptDraft.clear();
                const d = res.data;
                scriptOut.innerHTML =
                    '<div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--info"><strong>' + escapeHtml(d.title) + '</strong> (' + (d.source === 'ai' ? 'AI Wedding Concierge' : 'Mẫu biên tập chuẩn') + ')</div>' +
                    '<pre class="mayhen_wedding_script_pre">' + escapeHtml(d.content) + '</pre>' +
                    '<p class="mayhen_wedding_helper_note">' + escapeHtml(d.disclaimer) + '</p>';
            } catch (e) {
                if (e.status === 401 && e.data?.login_url) {
                    scriptDraft.saveNow();
                    scriptOut.innerHTML = '<div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--warn">' + escapeHtml(e.message) + ' <a href="' + escapeHtml(e.data.login_url) + '">Đăng nhập ngay →</a></div>';
                } else {
                    scriptOut.innerHTML = '<div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--warn">' + escapeHtml(e.message) + '</div>';
                }
            } finally {
                hideOverlay();
            }
        });
    }

    function initCreateProjectForm() {
        const createForm = document.getElementById('createWeddingProjectForm');
        if (!createForm) return;
        const createDraft = bindFormDraft(createForm, 'wedding_project_create', {
            onRestored: () => {
                showDraftRestoredBanner(createForm, {
                    message: '✦ Đã tự động khôi phục thông tin kế hoạch đám cưới bạn đã nhập trước đó.',
                    onReset: () => {
                        createDraft.clear();
                        window.location.reload();
                    },
                });
            },
        });
        createForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            createDraft.saveNow();
            showOverlay('Đang khởi tạo Studio Kế Hoạch Cưới 3D...', 'Tự động tạo 35+ đầu việc 6 giai đoạn, Ngân sách hai họ, Kịch bản 3 buổi và Sảnh Tiệc 3D.');
            const fd = new FormData(createForm);
            try {
                const res = await apiJson(createForm.getAttribute('action'), 'POST', {
                    groom_name: String(fd.get('groom_name') || ''),
                    bride_name: String(fd.get('bride_name') || ''),
                    wedding_date: String(fd.get('wedding_date') || '') || null,
                    region_style: String(fd.get('region_style') || 'bac'),
                    wedding_style: String(fd.get('wedding_style') || 'nha_hang'),
                    budget_total_vnd: Number(fd.get('budget_total_vnd')) || 150000000,
                    guest_target: Number(fd.get('guest_target')) || 150,
                });
                createDraft.clear();
                if (res.redirect_url) {
                    window.location.href = res.redirect_url;
                }
            } catch (e) {
                hideOverlay();
                if (e.status === 401) {
                    createDraft.saveNow();
                    window.location.href = e.data?.login_url || `/dang-nhap?redirect=${encodeURIComponent(window.location.pathname)}`;
                    return;
                }
                showToast(e.message);
            }
        });
    }

    /* =========================================================================
     * 5. COUPLE CO-PLANNING 3D WORKSPACE (/to-chuc-dam-cuoi/du-an/{slug})
     * ========================================================================= */
    function initWorkspace() {
        const root = document.querySelector('[data-wedding-page="workspace"]');
        if (!root) return;

        let hall3DEngine = null;
        let currentRevision = Number(root.getAttribute('data-revision')) || 0;

        // Initialize progress bar width
        const kpiBar = document.getElementById('kpiTaskBar');
        if (kpiBar) {
            kpiBar.style.width = (Number(kpiBar.getAttribute('data-progress-width')) || 0) + '%';
        }

        // Main Workspace Tabs
        const tabBtns = root.querySelectorAll('[data-tab-target]');
        const tabPanels = root.querySelectorAll('[data-tab-panel]');
        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-tab-target');
                tabBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
                tabPanels.forEach((p) => p.classList.toggle('is-active', p.getAttribute('data-tab-panel') === target));
                if (target === 'hall3d' && hall3DEngine) {
                    window.requestAnimationFrame(() => hall3DEngine.resize());
                }
            });
        });

        // Sidebar Sub-tabs inside 3D Hall
        const sideTabBtns = root.querySelectorAll('[data-side-tab]');
        const sidePanels = root.querySelectorAll('[data-side-panel]');
        sideTabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-side-tab');
                sideTabBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
                sidePanels.forEach((p) => p.classList.toggle('is-active', p.getAttribute('data-side-panel') === target));
            });
        });

        // Modals & Clipboard Copy
        document.querySelectorAll('[data-open-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const modal = document.getElementById(btn.getAttribute('data-open-modal'));
                if (modal) modal.hidden = false;
            });
        });
        document.querySelectorAll('[data-close-modal]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const modal = document.getElementById(btn.getAttribute('data-close-modal'));
                if (modal) modal.hidden = true;
            });
        });
        document.querySelectorAll('[data-copy-input]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const inp = document.getElementById(btn.getAttribute('data-copy-input'));
                if (!inp) return;
                try {
                    await navigator.clipboard.writeText(inp.value);
                    showToast('Đã sao chép đường dẫn! Bạn có thể dán gửi qua Zalo ngay.');
                } catch {
                    inp.select();
                    document.execCommand('copy');
                    showToast('Đã sao chép đường dẫn!');
                }
            });
        });

        // Sharing Controls (Regenerate, Disconnect Partner, Toggle Public Share)
        const sharingUrl = root.getAttribute('data-sharing-url');
        document.getElementById('wsRegenInviteBtn')?.addEventListener('click', async () => {
            if (!confirm('Đổi mã mời mới sẽ vô hiệu hóa đường link mời cũ. Tiếp tục?')) return;
            try {
                const res = await apiJson(sharingUrl, 'POST', { action: 'regenerate_invite' });
                const inp = document.getElementById('wsInviteUrlInput');
                if (inp && res.invite_url) inp.value = res.invite_url;
                showToast('Đã tạo đường dẫn ghép đôi bảo mật mới.');
            } catch (e) {
                showToast(e.message);
            }
        });

        document.getElementById('wsDisconnectPartnerBtn')?.addEventListener('click', async () => {
            if (!confirm('Ngắt kết nối tài khoản đồng lập kế hoạch hiện tại?')) return;
            try {
                await apiJson(sharingUrl, 'POST', { action: 'disconnect_partner' });
                window.location.reload();
            } catch (e) {
                showToast(e.message);
            }
        });

        document.getElementById('wsTogglePublicShare')?.addEventListener('change', async (ev) => {
            try {
                const res = await apiJson(sharingUrl, 'POST', {
                    action: 'toggle_public_share',
                    enabled: ev.target.checked,
                });
                showToast(res.public_share_enabled ? 'Đã bật Link chia sẻ Điều phối & Sảnh 3D.' : 'Đã tạm khóa Link chia sẻ công khai.');
            } catch (e) {
                showToast(e.message);
            }
        });

        // Update Project Core Settings Modal
        document.getElementById('wsUpdateProjectForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const fd = new FormData(ev.target);
            try {
                await apiJson(root.getAttribute('data-update-project-url'), 'PATCH', {
                    title: String(fd.get('title') || ''),
                    groom_name: String(fd.get('groom_name') || ''),
                    bride_name: String(fd.get('bride_name') || ''),
                    wedding_date: String(fd.get('wedding_date') || '') || null,
                    region_style: String(fd.get('region_style') || 'bac'),
                    budget_total_vnd: Number(fd.get('budget_total_vnd')) || 150000000,
                    guest_target: Number(fd.get('guest_target')) || 150,
                    venue_name: String(fd.get('venue_name') || '') || null,
                });
                window.location.reload();
            } catch (e) {
                showToast(e.message);
            }
        });

        // 1-Click Sync from Mây Hẹn Wedding Invitation
        document.getElementById('wsSyncInvitationBtn')?.addEventListener('click', async () => {
            const invId = Number(document.getElementById('wsSyncInvitationSelect')?.value || 0);
            if (!invId) return;
            showOverlay('Đang đồng bộ từ Thiệp Cưới Online Mây Hẹn...', 'Kéo danh sách khách xác nhận RSVP, tự xếp bàn lên Sảnh 3D và đồng bộ tiền mừng QR.');
            try {
                const res = await apiJson(root.getAttribute('data-sync-invitation-url'), 'POST', {
                    invitation_id: invId,
                    auto_seat: true,
                });
                showToast(res.message || 'Đồng bộ thành công!');
                window.setTimeout(() => window.location.reload(), 900);
            } catch (e) {
                showToast(e.message);
            } finally {
                hideOverlay();
            }
        });

        // Checklist Zero-Reload Toggle, Filter & Enrichment
        function applyTaskStats(stats) {
            if (!stats) return;
            const countEl = document.getElementById('kpiTaskCount');
            const tabCountEl = document.getElementById('tabChecklistCount');
            const hintEl = document.getElementById('kpiOverdueHint');
            if (countEl) countEl.textContent = `${stats.done}/${stats.total} việc (${stats.percent}%)`;
            if (tabCountEl) tabCountEl.textContent = String(stats.total);
            if (kpiBar) kpiBar.style.width = `${stats.percent}%`;
            if (hintEl) {
                hintEl.textContent = stats.overdue > 0 ? `${stats.overdue} việc quá hạn cần ưu tiên` : 'Đúng tiến độ, không có việc trễ hạn';
                hintEl.classList.toggle('mayhen_wedding_kpi_sub--danger', stats.overdue > 0);
            }
            currentRevision = Math.floor(Date.now() / 1000);
        }

        function filterTasks() {
            const q = (document.getElementById('taskSearchInput')?.value || '').trim().toLowerCase();
            const phase = document.getElementById('taskPhaseFilter')?.value || 'all';
            const status = document.getElementById('taskStatusFilter')?.value || 'all';

            root.querySelectorAll('[data-task-row]').forEach((row) => {
                const rowPhase = row.getAttribute('data-phase') || '';
                const rowStatus = row.getAttribute('data-status') || 'todo';
                const rowOverdue = row.getAttribute('data-overdue') === '1';
                const rowSearch = row.getAttribute('data-search') || '';

                let visible = true;
                if (q && !rowSearch.includes(q)) visible = false;
                if (phase !== 'all' && rowPhase !== phase) visible = false;
                if (status === 'pending_only' && rowStatus === 'done') visible = false;
                if (status === 'overdue' && !rowOverdue) visible = false;
                if (status === 'done' && rowStatus !== 'done') visible = false;

                row.hidden = !visible;
            });
        }

        ['taskSearchInput', 'taskPhaseFilter', 'taskStatusFilter'].forEach((id) => {
            document.getElementById(id)?.addEventListener('input', filterTasks);
            document.getElementById(id)?.addEventListener('change', filterTasks);
        });

        document.getElementById('enrichStandardTasksBtn')?.addEventListener('click', async () => {
            showOverlay('Đang nạp đủ 35+ đầu việc thực chiến Việt Nam...', 'Tự động tính hạn theo ngày cưới của hai bạn.');
            try {
                const res = await apiJson(root.getAttribute('data-enrich-tasks-url'), 'POST');
                showToast(res.message || 'Đã bổ sung checklist chuẩn!');
                window.setTimeout(() => window.location.reload(), 700);
            } catch (e) {
                hideOverlay();
                showToast(e.message);
            }
        });

        document.getElementById('addTaskForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const fd = new FormData(ev.target);
            try {
                await apiJson(ev.target.getAttribute('action'), 'POST', {
                    phase: String(fd.get('phase') || ''),
                    title: String(fd.get('title') || ''),
                    assignee: String(fd.get('assignee') || 'Cô dâu & Chú rể'),
                    due_date: String(fd.get('due_date') || '') || null,
                });
                window.location.reload();
            } catch (e) {
                showToast(e.message);
            }
        });

        // Delegated Change Listeners (Tasks, Inline Budget, Gift Thanked, Vendor Status)
        root.addEventListener('change', async (ev) => {
            const checkbox = ev.target.closest('[data-task-toggle-url]');
            if (checkbox) {
                const newStatus = checkbox.checked ? 'done' : 'todo';
                const row = checkbox.closest('[data-task-row]');
                try {
                    const res = await apiJson(checkbox.getAttribute('data-task-toggle-url'), 'PATCH', { status: newStatus });
                    if (row) {
                        row.classList.toggle('is-done', newStatus === 'done');
                        if (newStatus === 'done') row.classList.remove('is-overdue');
                        row.setAttribute('data-status', newStatus);
                        const sel = row.querySelector('[data-task-status-url]');
                        if (sel) sel.value = newStatus;
                    }
                    applyTaskStats(res.stats);
                    showToast(newStatus === 'done' ? '✓ Đã hoàn thành đầu việc!' : 'Đã mở lại đầu việc.');
                } catch (e) {
                    checkbox.checked = !checkbox.checked;
                    showToast(e.message);
                }
                return;
            }

            const statusSelect = ev.target.closest('[data-task-status-url]');
            if (statusSelect) {
                const row = statusSelect.closest('[data-task-row]');
                try {
                    const res = await apiJson(statusSelect.getAttribute('data-task-status-url'), 'PATCH', { status: statusSelect.value });
                    if (row) {
                        const done = statusSelect.value === 'done';
                        row.classList.toggle('is-done', done);
                        row.setAttribute('data-status', statusSelect.value);
                        const cb = row.querySelector('[data-task-toggle-url]');
                        if (cb) cb.checked = done;
                    }
                    applyTaskStats(res.stats);
                    showToast('Đã cập nhật trạng thái công việc.');
                } catch (e) {
                    showToast(e.message);
                }
                return;
            }

            const expInput = ev.target.closest('[data-expense-update-url]');
            if (expInput) {
                const field = expInput.getAttribute('data-expense-field');
                const payload = {};
                payload[field] = expInput.tagName === 'SELECT' ? expInput.value : Math.max(0, Number(expInput.value) || 0);
                try {
                    const res = await apiJson(expInput.getAttribute('data-expense-update-url'), 'PATCH', payload);
                    const tr = expInput.closest('[data-expense-row]');
                    const updatedItem = (res.summary?.items || []).find((i) => Number(i.id) === Number(res.expense?.id));
                    if (tr && updatedItem) {
                        const outCell = tr.querySelector('[data-expense-outstanding]');
                        if (outCell) outCell.textContent = formatVnd(updatedItem.outstanding_vnd);
                    }
                    applyBudgetAndGiftSummaries(res.summary, res.gift_summary);
                    showToast('Đã cập nhật số liệu ngân sách.');
                } catch (e) {
                    showToast(e.message);
                }
                return;
            }

            const giftThank = ev.target.closest('[data-gift-thank-url]');
            if (giftThank) {
                try {
                    await apiJson(giftThank.getAttribute('data-gift-thank-url'), 'PATCH', { thanked: giftThank.checked });
                    showToast(giftThank.checked ? 'Đã đánh dấu gửi lời cảm ơn khách.' : 'Đã bỏ đánh dấu cảm ơn.');
                } catch (e) {
                    giftThank.checked = !giftThank.checked;
                    showToast(e.message);
                }
                return;
            }

            const vendorStatus = ev.target.closest('[data-vendor-status-url]');
            if (vendorStatus) {
                try {
                    await apiJson(vendorStatus.getAttribute('data-vendor-status-url'), 'PATCH', { status: vendorStatus.value });
                    showToast('Đã cập nhật trạng thái nhà cung cấp.');
                } catch (e) {
                    showToast(e.message);
                }
            }
        });

        function applyBudgetAndGiftSummaries(summary, giftSummary) {
            if (summary) {
                const elC = document.getElementById('kpiCommittedVnd');
                const elP = document.getElementById('kpiPaidVnd');
                const elO = document.getElementById('kpiOutstandingVnd');
                if (elC) elC.textContent = formatVnd(summary.total_committed_vnd);
                if (elP) elP.textContent = formatVnd(summary.total_paid_vnd);
                if (elO) elO.textContent = formatVnd(summary.total_outstanding_vnd);

                const pCouple = document.getElementById('payerCoupleVnd');
                const pGroom = document.getElementById('payerGroomVnd');
                const pBride = document.getElementById('payerBrideVnd');
                if (pCouple) pCouple.textContent = formatVnd(summary.by_payer_vnd?.couple || 0);
                if (pGroom) pGroom.textContent = formatVnd(summary.by_payer_vnd?.groom_family || 0);
                if (pBride) pBride.textContent = formatVnd(summary.by_payer_vnd?.bride_family || 0);
            }
            if (giftSummary) {
                const gTot = document.getElementById('kpiGiftTotalVnd');
                const gSub = document.getElementById('kpiGiftSub');
                const gGr = document.getElementById('giftGroomVnd');
                const gBr = document.getElementById('giftBrideVnd');
                const gGold = document.getElementById('giftGoldChi');
                const gNet = document.getElementById('giftNetBalanceVnd');
                if (gTot) gTot.textContent = formatVnd(giftSummary.total_vnd);
                if (gSub) gSub.textContent = `${giftSummary.count} khách mừng · ${Number(giftSummary.total_gold_chi || 0).toFixed(1).replace('.', ',')} chỉ vàng`;
                if (gGr) gGr.textContent = formatVnd(giftSummary.groom_vnd);
                if (gBr) gBr.textContent = formatVnd(giftSummary.bride_vnd);
                if (gGold) gGold.textContent = `${Number(giftSummary.total_gold_chi || 0).toFixed(1).replace('.', ',')} chỉ vàng`;
                if (gNet) gNet.textContent = (giftSummary.net_balance_vnd >= 0 ? '+' : '') + formatVnd(giftSummary.net_balance_vnd);
            }
            currentRevision = Math.floor(Date.now() / 1000);
        }

        // Delegated Delete Actions
        root.addEventListener('click', async (ev) => {
            const delTaskBtn = ev.target.closest('[data-delete-task-url]');
            if (delTaskBtn) {
                if (!confirm('Xóa đầu việc này khỏi kế hoạch?')) return;
                try {
                    const res = await apiJson(delTaskBtn.getAttribute('data-delete-task-url'), 'DELETE');
                    delTaskBtn.closest('[data-task-row]')?.remove();
                    applyTaskStats(res.stats);
                    showToast('Đã xóa đầu việc.');
                } catch (e) {
                    showToast(e.message);
                }
                return;
            }

            const delBtn = ev.target.closest('[data-delete-url]');
            if (delBtn) {
                if (!confirm('Bạn có chắc muốn xóa mục này?')) return;
                try {
                    const res = await apiJson(delBtn.getAttribute('data-delete-url'), 'DELETE');
                    const row = delBtn.closest('tr') || delBtn.closest('.mayhen_wedding_timeline_item');
                    if (row) {
                        row.remove();
                        if (res.summary || res.gift_summary) {
                            applyBudgetAndGiftSummaries(res.summary, res.gift_summary);
                        }
                        showToast('Đã xóa mục thành công.');
                    } else {
                        window.location.reload();
                    }
                } catch (e) {
                    showToast(e.message);
                }
            }
        });

        // Add Expense, Add Gift, Gift Search, Add Timeline, Seed 3 Sessions, Save Crew, Add Vendor
        document.getElementById('addExpenseForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const fd = new FormData(ev.target);
            try {
                await apiJson(ev.target.getAttribute('action'), 'POST', {
                    category: String(fd.get('category') || 'venue_catering'),
                    title: String(fd.get('title') || ''),
                    payer_side: String(fd.get('payer_side') || 'couple'),
                    status: Number(fd.get('committed_vnd')) > 0 ? 'committed' : 'planned',
                    committed_vnd: Number(fd.get('committed_vnd')) || 0,
                    paid_vnd: Number(fd.get('paid_vnd')) || 0,
                });
                window.location.reload();
            } catch (e) {
                showToast(e.message);
            }
        });

        document.getElementById('addGiftForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const fd = new FormData(ev.target);
            try {
                await apiJson(ev.target.getAttribute('action'), 'POST', {
                    guest_name: String(fd.get('guest_name') || ''),
                    side: String(fd.get('side') || 'joint'),
                    gift_type: String(fd.get('gift_type') || 'cash'),
                    amount_vnd: Number(fd.get('amount_vnd')) || 0,
                    gold_chi: Number(fd.get('gold_chi')) || 0,
                    reciprocation_note: String(fd.get('reciprocation_note') || ''),
                });
                window.location.reload();
            } catch (e) {
                showToast(e.message);
            }
        });

        document.getElementById('giftSearchInput')?.addEventListener('input', (ev) => {
            const q = ev.target.value.trim().toLowerCase();
            root.querySelectorAll('[data-gift-row]').forEach((tr) => {
                const s = tr.getAttribute('data-search') || '';
                tr.hidden = Boolean(q && !s.includes(q));
            });
        });

        document.getElementById('addTimelineForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const fd = new FormData(ev.target);
            try {
                await apiJson(ev.target.getAttribute('action'), 'POST', {
                    event_group: String(fd.get('event_group') || ''),
                    title: String(fd.get('title') || ''),
                    start_time: String(fd.get('start_time') || '17:30'),
                    end_time: String(fd.get('end_time') || '18:15'),
                    location: String(fd.get('location') || ''),
                    assignee: String(fd.get('assignee') || ''),
                });
                window.location.reload();
            } catch (e) {
                showToast(e.message);
            }
        });

        document.getElementById('seed3SessionTimelineBtn')?.addEventListener('click', async () => {
            try {
                await apiJson(root.getAttribute('data-seed-timeline-url'), 'POST');
                window.location.reload();
            } catch (e) {
                showToast(e.message);
            }
        });

        document.getElementById('saveCrewRolesBtn')?.addEventListener('click', async () => {
            const roles = [];
            root.querySelectorAll('[data-crew-card]').forEach((card) => {
                roles.push({
                    role_key: card.getAttribute('data-role-key') || '',
                    role_label: card.querySelector('[data-crew-label]')?.value || '',
                    assignee_name: card.querySelector('[data-crew-name]')?.value || '',
                    phone: card.querySelector('[data-crew-phone]')?.value || '',
                    note: card.querySelector('[data-crew-note]')?.value || '',
                });
            });
            try {
                await apiJson(root.getAttribute('data-crew-url'), 'POST', { crew_roles: roles });
                currentRevision = Math.floor(Date.now() / 1000);
                showToast('Đã lưu Bảng phân công 7 đầu mối ngày cưới!');
            } catch (e) {
                showToast(e.message);
            }
        });

        document.getElementById('addVendorForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const fd = new FormData(ev.target);
            try {
                await apiJson(ev.target.getAttribute('action'), 'POST', {
                    category: String(fd.get('category') || 'venue_catering'),
                    name: String(fd.get('name') || ''),
                    phone: String(fd.get('phone') || ''),
                    quote_vnd: Number(fd.get('quote_vnd')) || 0,
                    deposit_vnd: Number(fd.get('deposit_vnd')) || 0,
                    status: Number(fd.get('deposit_vnd')) > 0 ? 'booked' : 'quoted',
                });
                window.location.reload();
            } catch (e) {
                showToast(e.message);
            }
        });

        initScriptGenerator(root);
        hall3DEngine = initHall3DAndSeatingStudio(root, () => {
            currentRevision = Math.floor(Date.now() / 1000);
        });

        // Gentle 20-second Couple Live Sync Heartbeat (only when tab is visible)
        const pollUrl = root.getAttribute('data-poll-url');
        if (pollUrl) {
            window.setInterval(async () => {
                if (document.hidden) return;
                try {
                    const res = await apiJson(pollUrl, 'GET');
                    if (res.revision && currentRevision > 0 && res.revision > currentRevision + 2) {
                        const banner = document.getElementById('wsPartnerLiveNotice');
                        const txt = document.getElementById('wsPartnerLiveText');
                        if (banner && txt) {
                            txt.textContent = `${res.last_updated_by_name || 'Người thương'} vừa cập nhật kế hoạch cưới (${res.updated_at_human || 'vừa xong'}).`;
                            banner.hidden = false;
                        }
                    }
                } catch {
                    // Ignore transient network errors
                }
            }, 20000);

            document.getElementById('wsPartnerReloadBtn')?.addEventListener('click', () => window.location.reload());
        }
    }

    /* =========================================================================
     * 6. 3D BANQUET HALL + 2D FLOORPLAN + GUEST POOL + AUTO-SEAT STUDIO
     * ========================================================================= */
    function initHall3DAndSeatingStudio(root, onLocalSaved) {
        const canvas = document.getElementById('workspaceHall3DCanvas');
        const svg = document.getElementById('weddingFloorPlanSvg');
        const issuesBox = document.getElementById('floorPlanIssues');
        const saveBtn = document.getElementById('saveFloorPlanBtn');
        const addTableBtn = document.getElementById('addFloorTableBtn');
        const autoSeatBtn = document.getElementById('autoSeatSmartBtn');
        const export3DBtn = document.getElementById('exportHall3DPngBtn');
        const export2DBtn = document.getElementById('exportFloorPngBtn');
        const selectedTablePanel = document.getElementById('selectedTableEditor');
        const poolListEl = document.getElementById('guestsPoolList');
        const poolCountEl = document.getElementById('poolGuestCount');
        const saveUrl = root.getAttribute('data-floorplan-url');
        const autoSeatUrl = root.getAttribute('data-autoseat-url');
        const saveGuestsUrl = root.getAttribute('data-guests-url');

        if (!canvas || !saveUrl) return null;

        let plan = null;
        let guestsPool = [];
        try {
            plan = JSON.parse(root.getAttribute('data-floorplan') || 'null');
        } catch {
            plan = null;
        }
        try {
            guestsPool = JSON.parse(root.getAttribute('data-guests-pool') || '[]') || [];
        } catch {
            guestsPool = [];
        }

        if (!plan || !Array.isArray(plan.tables)) {
            plan = buildDemoHallPlan(120);
        }

        let activeTableIdx = plan.tables.length > 0 ? 0 : -1;
        let draggingIdx = -1;

        const engine = new MayhenHall3DEngine(canvas, {
            plan,
            coupleTitle: root.getAttribute('data-couple-title') || 'Lễ Thành Hôn',
            selectedTableIndex: activeTableIdx,
            onSelectTable: (idx) => {
                activeTableIdx = idx;
                syncAllViews();
                // Switch sidebar to selected table editor automatically
                root.querySelector('[data-side-tab="table"]')?.click();
            },
        });

        function updateSeatingKpis() {
            const totalTables = plan.tables.length;
            const totalCap = plan.tables.reduce((s, t) => s + (Number(t.capacity) || 10), 0);
            const totalUsed = plan.tables.reduce((s, t) => s + countTableSeats(t.guests), 0);
            const ratioEl = document.getElementById('kpiSeatingRatio');
            const subEl = document.getElementById('kpiTablesSub');
            if (ratioEl) ratioEl.textContent = `${totalUsed}/${totalCap} ghế`;
            if (subEl) subEl.textContent = `${totalTables} bàn tiệc trên Sảnh 3D`;
        }

        function render2DSvg() {
            if (!svg) return;
            const w = plan.room_width || 960;
            const h = plan.room_height || 620;
            svg.setAttribute('viewBox', `0 0 ${w} ${h}`);

            const st = plan.stage || { x: 300, y: 20, width: 360, height: 72, label: 'Sân khấu chính' };
            let inner =
                `<rect x="${st.x}" y="${st.y}" width="${st.width}" height="${st.height}" rx="12" fill="#85182A" />` +
                `<text x="${st.x + st.width / 2}" y="${st.y + st.height / 2 + 5}" text-anchor="middle" fill="#FAF5EB" font-size="15" font-weight="700">${escapeHtml(st.label || 'Sân khấu')}</text>`;

            plan.tables.forEach((t, idx) => {
                const isActive = idx === activeTableIdx;
                const used = countTableSeats(t.guests);
                const cap = Number(t.capacity) || 10;
                const isOver = used > cap;
                const grp = TABLE_GROUP_COLORS[t.group] || TABLE_GROUP_COLORS.friends;
                const fill = isOver ? '#FDE2E4' : grp.cloth;
                const stroke = isOver ? '#85182A' : (isActive ? '#1E4D3B' : grp.side);

                inner +=
                    `<g class="mayhen_wedding_seating_table_group" data-table-idx="${idx}">` +
                    `<circle cx="${t.x}" cy="${t.y}" r="${t.radius || 38}" fill="${fill}" stroke="${stroke}" stroke-width="${isActive ? 4 : 2}" />` +
                    `<text x="${t.x}" y="${t.y - 4}" text-anchor="middle" fill="#1F1B18" font-size="12" font-weight="700">${escapeHtml(t.label)}</text>` +
                    `<text x="${t.x}" y="${t.y + 14}" text-anchor="middle" fill="#5F5750" font-size="11">${used}/${cap}</text>` +
                    `</g>`;
            });

            svg.innerHTML = inner;
        }

        function renderSelectedTableEditor() {
            if (!selectedTablePanel) return;
            const t = plan.tables[activeTableIdx];
            if (!t) {
                selectedTablePanel.innerHTML = '<p class="mayhen_wedding_helper_note">Chạm vào một bàn trên Mô hình 3D để đổi tên, nhóm màu hoặc gán danh sách khách ngồi.</p>';
                return;
            }

            const groupOptions = Object.entries(TABLE_GROUP_COLORS)
                .map(([gk, gm]) => `<option value="${gk}" ${(t.group || 'friends') === gk ? 'selected' : ''}>${escapeHtml(gm.label)}</option>`)
                .join('');

            selectedTablePanel.innerHTML =
                '<div class="mayhen_wedding_planner_row_2">' +
                '<div class="mayhen_wedding_planner_field"><label class="mayhen_wedding_planner_label">Tên bàn</label><input type="text" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact" id="editTableLabel" value="' + escapeHtml(t.label) + '"></div>' +
                '<div class="mayhen_wedding_planner_field"><label class="mayhen_wedding_planner_label">Số ghế</label><input type="number" min="2" max="20" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact" id="editTableCap" value="' + escapeHtml(t.capacity || 10) + '"></div>' +
                '</div>' +
                '<div class="mayhen_wedding_planner_field"><label class="mayhen_wedding_planner_label">Nhóm màu bàn trên 3D</label><select id="editTableGroup" class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact">' + groupOptions + '</select></div>' +
                '<div class="mayhen_wedding_planner_field"><label class="mayhen_wedding_planner_label">Khách ngồi bàn này (mỗi dòng 1 khách/hộ, VD: Anh Minh (2 khách))</label>' +
                '<textarea rows="5" class="mayhen_wedding_planner_textarea" id="editTableGuests">' + escapeHtml((t.guests || []).join('\n')) + '</textarea></div>' +
                '<div class="mayhen_wedding_btn_row">' +
                '<button type="button" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary mayhen_wedding_planner_btn--sm" id="applyTableEditBtn">Cập Nhật Lên 3D</button>' +
                '<button type="button" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm" id="removeTableBtn">Xóa Bàn</button>' +
                '</div>';

            document.getElementById('applyTableEditBtn')?.addEventListener('click', () => {
                t.label = document.getElementById('editTableLabel').value.trim() || t.label;
                t.capacity = Math.max(2, Number(document.getElementById('editTableCap').value) || 10);
                t.group = document.getElementById('editTableGroup').value || 'friends';
                t.guests = document.getElementById('editTableGuests').value
                    .split('\n')
                    .map((s) => s.trim())
                    .filter(Boolean);
                syncAllViews();
                showToast(`Đã cập nhật ${t.label} trên Sảnh 3D (nhớ bấm Lưu Sơ Đồ 3D).`);
            });

            document.getElementById('removeTableBtn')?.addEventListener('click', () => {
                plan.tables.splice(activeTableIdx, 1);
                activeTableIdx = plan.tables.length > 0 ? 0 : -1;
                syncAllViews();
            });
        }

        function renderPoolList() {
            if (poolCountEl) poolCountEl.textContent = String(guestsPool.length);
            if (!poolListEl) return;

            if (guestsPool.length === 0) {
                poolListEl.innerHTML = '<p class="mayhen_wedding_helper_note">Chưa có khách trong danh sách chờ. Hãy thêm nhanh ở trên hoặc bấm Đồng bộ RSVP từ Thiệp cưới Mây Hẹn.</p>';
                return;
            }

            poolListEl.innerHTML = guestsPool.map((g, i) => {
                const label = Number(g.attendees) > 1 ? `${g.name} (${g.attendees} khách)` : g.name;
                const sideText = g.side === 'groom' ? 'Nhà trai' : (g.side === 'bride' ? 'Nhà gái' : 'Chung');
                return (
                    `<div class="mayhen_wedding_pool_item">` +
                    `<div><strong>${escapeHtml(label)}</strong><div class="mayhen_wedding_table_sub">${escapeHtml(sideText)}</div></div>` +
                    `<div class="mayhen_wedding_pool_item_actions">` +
                    `<button type="button" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm" data-seat-pool-idx="${i}">→ Bàn chọn</button>` +
                    `<button type="button" class="mayhen_wedding_icon_del_btn" data-remove-pool-idx="${i}">×</button>` +
                    `</div></div>`
                );
            }).join('');
        }

        function syncAllViews() {
            engine.setSelectedTable(activeTableIdx);
            engine.setPlan(plan);
            render2DSvg();
            renderSelectedTableEditor();
            renderPoolList();
            updateSeatingKpis();
        }

        // Pool Add / Assign / Remove
        document.getElementById('quickAddPoolGuestForm')?.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const nameInp = document.getElementById('poolGuestName');
            const name = nameInp?.value.trim() || '';
            if (!name) return;

            guestsPool.unshift({
                id: 'gp_' + Date.now(),
                name,
                side: document.getElementById('poolGuestSide')?.value || 'groom',
                group: document.getElementById('poolGuestGroup')?.value || 'friends',
                attendees: Math.max(1, Number(document.getElementById('poolGuestSeats')?.value) || 1),
            });
            nameInp.value = '';
            renderPoolList();

            if (saveGuestsUrl) {
                apiJson(saveGuestsUrl, 'POST', { guests_pool: guestsPool }).catch(() => {});
            }
            showToast('Đã thêm khách vào danh sách chờ xếp bàn.');
        });

        poolListEl?.addEventListener('click', (ev) => {
            const seatBtn = ev.target.closest('[data-seat-pool-idx]');
            if (seatBtn) {
                const idx = Number(seatBtn.getAttribute('data-seat-pool-idx'));
                const g = guestsPool[idx];
                const t = plan.tables[activeTableIdx];
                if (!t || !g) {
                    showToast('Hãy chọn một bàn trên Sảnh 3D trước.');
                    return;
                }
                const entry = Number(g.attendees) > 1 ? `${g.name} (${g.attendees} khách)` : g.name;
                t.guests = t.guests || [];
                t.guests.push(entry);
                syncAllViews();
                showToast(`Đã xếp ${g.name} vào ${t.label}.`);
                return;
            }

            const remBtn = ev.target.closest('[data-remove-pool-idx]');
            if (remBtn) {
                const idx = Number(remBtn.getAttribute('data-remove-pool-idx'));
                guestsPool.splice(idx, 1);
                renderPoolList();
                if (saveGuestsUrl) {
                    apiJson(saveGuestsUrl, 'POST', { guests_pool: guestsPool }).catch(() => {});
                }
            }
        });

        // 2D SVG Dragging synced live to 3D Canvas
        if (svg) {
            const getSvgCoords = (ev) => {
                const rect = svg.getBoundingClientRect();
                const scaleX = (plan.room_width || 960) / rect.width;
                const scaleY = (plan.room_height || 620) / rect.height;
                return {
                    x: Math.round((ev.clientX - rect.left) * scaleX),
                    y: Math.round((ev.clientY - rect.top) * scaleY),
                };
            };

            svg.addEventListener('pointerdown', (ev) => {
                const grp = ev.target.closest('[data-table-idx]');
                if (!grp) return;
                draggingIdx = Number(grp.getAttribute('data-table-idx'));
                activeTableIdx = draggingIdx;
                svg.setPointerCapture?.(ev.pointerId);
                syncAllViews();
            });

            svg.addEventListener('pointermove', (ev) => {
                if (draggingIdx < 0 || !plan.tables[draggingIdx]) return;
                const pt = getSvgCoords(ev);
                const r = plan.tables[draggingIdx].radius || 38;
                plan.tables[draggingIdx].x = Math.max(r, Math.min((plan.room_width || 960) - r, Math.round(pt.x / 10) * 10));
                plan.tables[draggingIdx].y = Math.max(r + 95, Math.min((plan.room_height || 620) - r, Math.round(pt.y / 10) * 10));
                render2DSvg();
                engine.setPlan(plan);
            });

            svg.addEventListener('pointerup', () => {
                draggingIdx = -1;
            });
        }

        // Camera Presets, Theme Select & Guest Search on 3D Canvas
        root.querySelectorAll('[data-hall3d-cam]').forEach((btn) => {
            btn.addEventListener('click', () => {
                root.querySelectorAll('[data-hall3d-cam]').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                engine.setCameraPreset(btn.getAttribute('data-hall3d-cam'));
            });
        });

        document.getElementById('hall3DThemeSelect')?.addEventListener('change', (ev) => {
            plan.theme = ev.target.value;
            engine.setTheme(ev.target.value);
        });

        document.getElementById('hall3DGuestSearch')?.addEventListener('input', (ev) => {
            const matches = engine.setSearchQuery(ev.target.value);
            if (matches.length > 0) {
                activeTableIdx = matches[0];
                renderSelectedTableEditor();
                render2DSvg();
            }
        });

        addTableBtn?.addEventListener('click', () => {
            const idx = plan.tables.length + 1;
            const isLeft = idx % 2 === 1;
            plan.tables.push({
                id: 'T' + Date.now(),
                label: 'Bàn ' + idx,
                x: isLeft ? 230 : 730,
                y: Math.min((plan.room_height || 620) - 90, 170 + Math.floor((idx - 1) / 4) * 115),
                radius: 38,
                capacity: 10,
                group: isLeft ? 'groom_family' : 'bride_family',
                guests: [],
            });
            activeTableIdx = plan.tables.length - 1;
            syncAllViews();
            showToast(`Đã thêm Bàn ${idx} lên Sảnh 3D.`);
        });

        autoSeatBtn?.addEventListener('click', async () => {
            if (!autoSeatUrl) return;
            if (guestsPool.length === 0) {
                showToast('Hãy thêm khách vào "Danh sách khách chờ" hoặc bấm "Đồng bộ RSVP từ Thiệp cưới" trước khi tự xếp bàn.');
                root.querySelector('[data-side-tab="pool"]')?.click();
                return;
            }
            showOverlay('Mây đang tự động xếp bàn thông minh...', 'Phân cánh Nhà Trai – Nhà Gái – VIP Hai Họ và giữ nguyên hộ gia đình ngồi cùng bàn.');
            try {
                const res = await apiJson(autoSeatUrl, 'POST', {
                    guests_pool: guestsPool,
                    seats_per_table: 10,
                    reset_existing: false,
                });
                plan = res.floorplan;
                activeTableIdx = 0;
                syncAllViews();
                renderIssues(res.validation);
                onLocalSaved?.();
                showToast(`Đã tự động xếp ${res.seated_guests} nhóm khách (${res.seated_seats} ghế) lên Sảnh Tiệc 3D!`);
            } catch (e) {
                showToast(e.message);
            } finally {
                hideOverlay();
            }
        });

        function renderIssues(v) {
            if (!issuesBox || !v) return;
            if (v.issues && v.issues.length > 0) {
                issuesBox.innerHTML = v.issues.map((it) =>
                    '<div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--warn">' + escapeHtml(it.message) + '</div>'
                ).join('');
            } else {
                issuesBox.innerHTML = `<div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--info">Đã lưu Sơ đồ Sảnh 3D hợp lệ! ${v.total_tables} bàn · ${v.total_assigned}/${v.total_capacity} ghế — Không phát hiện chồng lấn hay trùng khách.</div>`;
            }
        }

        saveBtn?.addEventListener('click', async () => {
            try {
                const res = await apiJson(saveUrl, 'POST', { floorplan: plan });
                renderIssues(res.validation);
                onLocalSaved?.();
                showToast('Đã lưu Sơ đồ Sảnh Tiệc 3D thành công!');
            } catch (e) {
                showToast(e.message);
            }
        });

        export3DBtn?.addEventListener('click', () => {
            engine.exportPng(`sanh-cuoi-3d-${root.getAttribute('data-project-slug') || 'mayhen'}.png`);
        });

        export2DBtn?.addEventListener('click', () => {
            if (!svg) return;
            const serializer = new XMLSerializer();
            const svgStr = serializer.serializeToString(svg);
            const blob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const img = new Image();
            img.onload = () => {
                const c = document.createElement('canvas');
                c.width = plan.room_width || 960;
                c.height = plan.room_height || 620;
                const cctx = c.getContext('2d');
                cctx.fillStyle = '#FAF5EB';
                cctx.fillRect(0, 0, c.width, c.height);
                cctx.drawImage(img, 0, 0);
                URL.revokeObjectURL(url);
                const a = document.createElement('a');
                a.download = 'so-do-phang-2d-mayhen.png';
                a.href = c.toDataURL('image/png');
                a.click();
            };
            img.src = url;
        });

        syncAllViews();
        return engine;
    }

    /* =========================================================================
     * 7. LEGACY 3D WIDGETS FOR /xem-ngay-cuoi & /to-chuc-dam-cuoi/nghi-le
     * ========================================================================= */
    function updateAlmanac3DScene(d) {
        const cardEl = document.getElementById('almanac3DCardFace');
        const compassEl = document.getElementById('almanac3DCompassPanel');
        if (!d || !cardEl || !compassEl) return;

        cardEl.innerHTML =
            '<span class="mayhen_wedding_3d_card_ribbon">' + escapeHtml(d.day_quality?.label || 'Lịch Hỷ Sự') + ' · ' + escapeHtml(d.day_quality?.god_name || '') + '</span>' +
            '<div class="mayhen_wedding_table_sub">' + escapeHtml(d.weekday || '') + ' · Tháng ' + escapeHtml(d.solar?.month || '') + '/' + escapeHtml(d.solar?.year || '') + '</div>' +
            '<div class="mayhen_wedding_3d_card_bigday">' + escapeHtml(d.solar?.day || '') + '</div>' +
            '<div class="mayhen_wedding_text_jade"><strong>Âm lịch: ' + escapeHtml(d.lunar?.label_full || '') + '</strong></div>' +
            '<div class="mayhen_wedding_table_sub">' +
            'Ngày <strong>' + escapeHtml(d.can_chi_day || '') + '</strong> · Trực <strong>' + escapeHtml(d.truc?.name || '') + '</strong><br>' +
            'Hỷ Thần: <strong>' + escapeHtml(d.directions?.hy_than || '') + '</strong> · Tài Thần: <strong>' + escapeHtml(d.directions?.tai_than || '') + '</strong>' +
            '</div>';

        const hours = (d.hoang_dao_hours || []).slice(0, 6);
        compassEl.innerHTML =
            '<strong>La Bàn 6 Giờ Hoàng Đạo 3D</strong>' +
            '<div class="mayhen_wedding_3d_hours_grid">' +
            hours.map((h) =>
                '<div class="mayhen_wedding_3d_hour_chip"><strong>' + escapeHtml(h.branch_name || '') + '</strong><span>' + escapeHtml(h.time_range || h.god_name || '') + '</span></div>'
            ).join('') +
            '</div>';
    }

    function bind3DControls(containerId, sceneId, defaultRotX, defaultRotY) {
        const stage = document.getElementById(containerId);
        const scene = document.getElementById(sceneId);
        if (!stage || !scene) return;

        const rxInput = document.querySelector('[data-3d-rx="' + sceneId + '"]');
        const ryInput = document.querySelector('[data-3d-ry="' + sceneId + '"]');
        const presets = document.querySelectorAll('[data-3d-preset-target="' + sceneId + '"]');

        let rx = defaultRotX;
        let ry = defaultRotY;
        let autoTimer = null;

        function apply() {
            scene.style.transform = `rotateX(${rx}deg) rotateY(${ry}deg)`;
            if (rxInput) rxInput.value = String(Math.round(rx));
            if (ryInput) ryInput.value = String(Math.round(ry));
        }

        function stopAuto() {
            if (autoTimer) {
                clearInterval(autoTimer);
                autoTimer = null;
            }
        }

        rxInput?.addEventListener('input', () => {
            stopAuto();
            rx = Number(rxInput.value);
            apply();
        });

        ryInput?.addEventListener('input', () => {
            stopAuto();
            ry = Number(ryInput.value);
            apply();
        });

        presets.forEach((btn) => {
            btn.addEventListener('click', () => {
                presets.forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                stopAuto();
                if (btn.getAttribute('data-3d-preset') === 'auto') {
                    autoTimer = setInterval(() => {
                        ry = Math.sin(Date.now() / 1200) * 24;
                        apply();
                    }, 40);
                } else {
                    rx = Number(btn.getAttribute('data-rx') ?? defaultRotX);
                    ry = Number(btn.getAttribute('data-ry') ?? defaultRotY);
                    apply();
                }
            });
        });

        apply();
    }

    function initCeremonyTrays3D() {
        const floorEl = document.getElementById('ceremonyTrays3DFloor');
        if (!floorEl) return;

        const regions = {
            bac: [
                { name: 'Tráp Trầu Cau', sub: 'Khởi đầu giao duyên' },
                { name: 'Tráp Rượu Thuốc', sub: 'Kính dâng gia tiên' },
                { name: 'Tráp Chè & Mứt Sen', sub: 'Thanh tao, gắn kết' },
                { name: 'Tráp Bánh Cốm', sub: 'Âm dương hòa hợp' },
                { name: 'Tráp Bánh Phu Thê', sub: 'Sắt son chung thủy' },
                { name: 'Tráp Hoa Quả Rồng Phượng', sub: 'Sung túc viên mãn' },
                { name: 'Tráp Xôi Gấc / Lợn Quay', sub: 'Đỏ thắm hỷ sự' },
            ],
            trung: [
                { name: 'Mâm Trầu Cau', sub: 'Lễ mở đầu truyền thống' },
                { name: 'Mâm Trà Rượu & Nến Tơ Hồng', sub: 'Thắp bàn thờ gia tiên' },
                { name: 'Mâm Bánh Phu Thê', sub: 'Đặc sản cố đô' },
                { name: 'Mâm Nem Chả / Bánh Kem', sub: 'Ấm cúng họ hàng' },
                { name: 'Mâm Ngũ Quả Tươi', sub: 'Phúc lộc đủ đầy' },
            ],
            nam: [
                { name: 'Mâm Trầu Cau (Chẵn)', sub: '105 quả tròn đầy' },
                { name: 'Mâm Trà Rượu & Đèn Cầy', sub: 'Đèn cầy Long Phụng' },
                { name: 'Mâm Bánh Pía / Bánh Kem', sub: 'Ngọt ngào song hỷ' },
                { name: 'Mâm Xôi Gấc & Gà Luộc', sub: 'Ấm no thịnh vượng' },
                { name: 'Mâm Ngũ Quả Kết Phụng', sub: 'Tài lộc dồi dào' },
                { name: 'Mâm Heo Quay Nguyên Con', sub: 'Đủ đầy phú quý' },
            ],
        };

        const renderRegion = (key) => {
            floorEl.innerHTML = (regions[key] || regions.bac)
                .map((it) => '<div class="mayhen_wedding_3d_tray_disc">' + escapeHtml(it.name) + '<span>' + escapeHtml(it.sub) + '</span></div>')
                .join('');
        };

        renderRegion('bac');
        bind3DControls('ceremonyTrays3DStage', 'ceremonyTrays3DFloor', 24, -14);

        document.querySelectorAll('[data-tray-region]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-tray-region]').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                renderRegion(btn.getAttribute('data-tray-region'));
            });
        });
    }

    function initConfirmDeleteForms() {
        document.querySelectorAll('form[data-confirm-delete]').forEach((form) => {
            form.addEventListener('submit', (ev) => {
                const msg = form.getAttribute('data-confirm-delete') || 'Bạn có chắc muốn xóa?';
                if (!window.confirm(msg)) {
                    ev.preventDefault();
                }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initDateFinder();
        bind3DControls('almanac3DStage', 'almanac3DScene', 10, -14);
        initPlannerLanding();
        initTutorialPage();
        initPublicSharePage();
        initCeremonyTrays3D();
        initWorkspace();
        initConfirmDeleteForms();
    });
})();

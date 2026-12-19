/**
 * MAYHEN.VN — FAMILY TREE STUDIO & INTERACTIVE VIEWER V2 PRO
 * 100% Pure Vanilla ES Module • Không phụ thuộc thư viện ngoài
 *
 * Kết nối:
 * - genealogy-core.js: Bố cục đa thê, xưng hô 9 đời, kiểm toán lỗi, GEDCOM/CSV/ICS.
 * - genealogy-export.js: Xuất Poster Vector SVG, PNG 2x/3x/4K, Quạt Tròn SVG, In A0–A4 & Sách A4.
 * - tool-draft.js: Thông báo khôi phục bản nháp tự động sau khi đăng nhập.
 */

import { showDraftRestoredBanner } from '../common/tool-draft.js?v=20261218';
import {
    TITLE_ROLE_LABELS,
    LINEAGE_TYPE_LABELS,
    SPOUSE_TYPE_LABELS,
    CHILD_RELATION_LABELS,
    SCROLL_MOTTO_PRESETS,
    COUPLET_PRESETS,
    escapeHtml,
    normalizeViSearch,
    computeAgeAndLongevity,
    getClassicalGenLabel,
    getMemberDisplayRole,
    getSpouseRelationType,
    ensureMemberShape,
    parseLunarDayMonth,
    computeFamilyLayout,
    calculateVietnameseKinship,
    computeLineagePathFromRoots,
    auditFamilyTree,
    auditSingleMember,
    exportToGedcom,
    parseGedcomToMembers,
    exportToCsv,
    parseCsvToMembers,
    exportMemorialsToIcs,
    createQuickPresetMembers,
    VIETNAMESE_KINSHIP_3_REGIONS_GLOSSARY,
    mapKinshipToThreeRegions,
    checkAncestralTabooName,
    buildFamilyTimeline,
    collectBranchMemberIds,
} from './family-tree/genealogy-core.js?v=20261219';
import {
    HERITAGE_ASSET_URLS,
    preloadHeritageAssets,
    getLoadedHeritageAssets,
    getThemePalette,
    slugifyFilename,
    downloadTextFile,
    buildPosterSvg,
    buildFanChartSvg,
    exportSvgToPng,
    openPrintPosterWindow,
    openPrintBookWindow,
} from './family-tree/genealogy-export.js?v=20261219';

const DRAFT_STORAGE_KEY = 'mayhen_family_tree_draft_v2';
const LEGACY_DRAFT_KEY = 'mayhen_family_tree_draft_v1';
const AUTO_SAVE_INTERVAL_MS = 5000;
const MAX_HISTORY_STEPS = 40;
const MAX_MEMBERS = 500;

/**
 * Hộp thoại dùng chung để Chủ gia phả quản lý tài khoản con cháu (Thêm / Đổi quyền Xem ↔ Sửa / Thu hồi).
 * Hoạt động đồng nhất ở cả Studio, Link Chia Sẻ và trang Gia Phả Của Tôi (/gia-pha/cua-toi).
 */
function openSharedCollaboratorsModal({ apiUrl, treeTitle, toolModalEl, toolModalBoxEl, toolModalTitleEl, toolModalBodyEl, notify, onListChanged }) {
    if (!apiUrl || !toolModalEl || !toolModalTitleEl || !toolModalBodyEl) return;

    toolModalTitleEl.textContent = `👥 Phân Quyền Con Cháu — ${treeTitle || 'Gia Phả'}`;
    toolModalBoxEl?.classList.add('is-wide');
    toolModalBodyEl.innerHTML = `
        <p style="font-size:12.8px; color:#5C5349; margin:0 0 10px; line-height:1.55;">
            Nhập <strong>Email tài khoản Mây Hẹn</strong> của con cháu (bắt buộc đã đăng ký tài khoản trên hệ thống) để cấp quyền <strong>Chỉ Xem</strong> hoặc <strong>Xem &amp; Sửa</strong>. Số điện thoại chỉ là thông tin phụ, không bắt buộc nhập.
        </p>

        <form id="mayhenFtCollabAddForm" class="mayhen_family_tree_collab_form" novalidate>
            <div class="mayhen_family_tree_collab_row_grid">
                <div class="mayhen_family_tree_field" style="margin:0;">
                    <label for="mayhenFtCollabEmail">Email tài khoản con cháu *</label>
                    <input type="email" id="mayhenFtCollabEmail" name="email" class="mayhen_family_tree_input" placeholder="VD: con.trai@gmail.com" autocomplete="off" required>
                    <div id="mayhenFtCollabEmailStatus" class="mayhen_family_tree_collab_email_status" hidden></div>
                </div>
                <div class="mayhen_family_tree_field" style="margin:0;">
                    <label for="mayhenFtCollabPhone">Số điện thoại <span style="font-weight:400; color:#7A7065;">(không bắt buộc)</span></label>
                    <input type="tel" id="mayhenFtCollabPhone" name="phone" class="mayhen_family_tree_input" placeholder="VD: 0912 345 678 (phụ)">
                </div>
            </div>

            <div class="mayhen_family_tree_collab_row_grid is-bottom">
                <div class="mayhen_family_tree_field" style="margin:0;">
                    <label for="mayhenFtCollabNote">Vai vế / Ghi chú</label>
                    <input type="text" id="mayhenFtCollabNote" name="relation_note" class="mayhen_family_tree_input" placeholder="VD: Con trưởng, Cháu đích tôn...">
                </div>
                <div class="mayhen_family_tree_field" style="margin:0;">
                    <label for="mayhenFtCollabPerm">Mức quyền</label>
                    <select id="mayhenFtCollabPerm" name="permission" class="mayhen_family_tree_select">
                        <option value="view">👁 Chỉ Xem</option>
                        <option value="edit">✎ Xem &amp; Sửa</option>
                    </select>
                </div>
                <button type="submit" class="mayhen_family_tree_btn_primary" id="mayhenFtCollabSubmitBtn" style="padding:9px 16px; font-size:12.5px; white-space:nowrap;" disabled>
                    + Thêm
                </button>
            </div>
        </form>

        <div id="mayhenFtCollabListBox" class="mayhen_family_tree_collab_list">
            <div class="mayhen_family_tree_collab_empty">Đang tải danh sách tài khoản con cháu...</div>
        </div>
    `;
    toolModalEl.classList.add('is-open');

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const listBox = toolModalBodyEl.querySelector('#mayhenFtCollabListBox');
    const formEl = toolModalBodyEl.querySelector('#mayhenFtCollabAddForm');
    const emailEl = toolModalBodyEl.querySelector('#mayhenFtCollabEmail');
    const phoneEl = toolModalBodyEl.querySelector('#mayhenFtCollabPhone');
    const noteEl = toolModalBodyEl.querySelector('#mayhenFtCollabNote');
    const permEl = toolModalBodyEl.querySelector('#mayhenFtCollabPerm');
    const emailStatusEl = toolModalBodyEl.querySelector('#mayhenFtCollabEmailStatus');
    const submitBtn = toolModalBodyEl.querySelector('#mayhenFtCollabSubmitBtn');

    let currentItems = [];
    let ownerEmail = '';
    let verifiedEmail = '';
    let isEmailValidInSystem = false;
    let verifySeq = 0;
    let verifyTimer = null;

    const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    const setEmailStatus = (stateKind, text) => {
        if (!emailStatusEl) return;
        if (!text) {
            emailStatusEl.hidden = true;
            emailStatusEl.textContent = '';
            emailStatusEl.className = 'mayhen_family_tree_collab_email_status';
            return;
        }
        emailStatusEl.hidden = false;
        emailStatusEl.textContent = text;
        emailStatusEl.className = `mayhen_family_tree_collab_email_status is-${stateKind}`;
    };

    const verifyEmailNow = async () => {
        const raw = (emailEl?.value || '').trim().toLowerCase();
        if (!raw) {
            verifiedEmail = '';
            isEmailValidInSystem = false;
            submitBtn.disabled = true;
            setEmailStatus('', '');
            return false;
        }
        if (!EMAIL_REGEX.test(raw)) {
            verifiedEmail = '';
            isEmailValidInSystem = false;
            submitBtn.disabled = true;
            setEmailStatus('invalid', '✕ Định dạng email chưa hợp lệ (VD: ten@gmail.com).');
            return false;
        }
        if (ownerEmail && raw === ownerEmail) {
            verifiedEmail = '';
            isEmailValidInSystem = false;
            submitBtn.disabled = true;
            setEmailStatus('checking', '👑 Email này đã là Chủ gia phả (có sẵn toàn quyền Xem & Sửa), không cần thêm.');
            return false;
        }
        if (raw === verifiedEmail && isEmailValidInSystem) {
            submitBtn.disabled = false;
            return true;
        }

        const seq = ++verifySeq;
        isEmailValidInSystem = false;
        submitBtn.disabled = true;
        setEmailStatus('checking', '⏳ Đang xác nhận email trên hệ thống Mây Hẹn...');

        try {
            const res = await fetch(`${apiUrl}/kiem-tra-email`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ email: raw }),
            });
            const data = await res.json();
            if (seq !== verifySeq) return false;

            if (!res.ok || !data.success || !data.can_add) {
                verifiedEmail = '';
                isEmailValidInSystem = false;
                submitBtn.disabled = true;
                if (data.is_owner) {
                    ownerEmail = raw;
                    setEmailStatus('checking', `👑 ${data.message || 'Email này đã là Chủ gia phả, không cần thêm.'}`);
                } else {
                    setEmailStatus('invalid', `✕ ${data.message || 'Email chưa tồn tại trên hệ thống — không thể thêm.'}`);
                }
                return false;
            }

            verifiedEmail = raw;
            isEmailValidInSystem = true;
            submitBtn.disabled = false;
            setEmailStatus('valid', data.message || `✓ Tài khoản hợp lệ: ${data.user?.name || raw}`);
            return true;
        } catch {
            if (seq !== verifySeq) return false;
            verifiedEmail = '';
            isEmailValidInSystem = false;
            submitBtn.disabled = true;
            setEmailStatus('invalid', '✕ Lỗi kết nối khi kiểm tra email. Vui lòng thử lại.');
            return false;
        }
    };

    emailEl?.addEventListener('input', () => {
        const raw = (emailEl.value || '').trim().toLowerCase();
        if (raw !== verifiedEmail) {
            isEmailValidInSystem = false;
            submitBtn.disabled = true;
        }
        clearTimeout(verifyTimer);
        if (!raw) {
            setEmailStatus('', '');
            return;
        }
        if (EMAIL_REGEX.test(raw)) {
            verifyTimer = setTimeout(() => { verifyEmailNow(); }, 450);
        } else {
            setEmailStatus('', '');
        }
    });
    emailEl?.addEventListener('blur', () => {
        clearTimeout(verifyTimer);
        if ((emailEl.value || '').trim()) {
            verifyEmailNow();
        }
    });
    emailEl?.addEventListener('change', () => {
        clearTimeout(verifyTimer);
        if ((emailEl.value || '').trim()) {
            verifyEmailNow();
        }
    });

    const renderList = () => {
        if (!listBox) return;
        if (typeof onListChanged === 'function') {
            onListChanged(currentItems);
        }
        if (currentItems.length === 0) {
            listBox.innerHTML = `
                <div class="mayhen_family_tree_collab_empty">
                    Chưa có tài khoản con cháu nào được phân quyền riêng.<br>
                    Hãy nhập Email tài khoản Mây Hẹn của con cháu ở khung phía trên để thêm!
                </div>
            `;
            return;
        }

        listBox.innerHTML = currentItems.map((c) => {
            const displayName = c.name ? `${c.name} (${c.email})` : c.email;
            const statusBadge = c.is_registered
                ? '<span class="mayhen_family_tree_collab_status is-linked">✓ Đã xác thực</span>'
                : '<span class="mayhen_family_tree_collab_status is-pending">⏳ Chờ liên kết</span>';
            const metaParts = [
                c.relation_note ? `Vai vế: ${c.relation_note}` : '',
                c.phone ? `SĐT: ${c.phone}` : '',
                c.created_at_label ? `Thêm ngày ${c.created_at_label}` : '',
            ].filter(Boolean).join(' • ');

            return `
                <div class="mayhen_family_tree_collab_row" data-collab-row="${c.id}">
                    <div class="mayhen_family_tree_collab_info">
                        <strong>${escapeHtml(displayName)} ${statusBadge}</strong>
                        <small>${escapeHtml(metaParts || 'Thành viên dòng họ được chia sẻ')}</small>
                    </div>
                    <div class="mayhen_family_tree_collab_controls">
                        <select class="mayhen_family_tree_mini_select" data-collab-perm-select="${c.id}" aria-label="Đổi quyền thành viên">
                            <option value="view" ${c.permission === 'view' ? 'selected' : ''}>👁 Chỉ Xem</option>
                            <option value="edit" ${c.permission === 'edit' ? 'selected' : ''}>✎ Xem &amp; Sửa</option>
                        </select>
                        <button type="button" class="mayhen_family_tree_pill_btn" data-collab-remove="${c.id}" style="color:#B91C1C; border-color:#E5B8B8;" title="Thu hồi quyền">
                            ✕ Gỡ
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        listBox.querySelectorAll('[data-collab-perm-select]').forEach((sel) => {
            sel.addEventListener('change', async () => {
                const cid = sel.dataset.collabPermSelect;
                const nextPerm = sel.value === 'edit' ? 'edit' : 'view';
                sel.disabled = true;
                try {
                    const res = await fetch(`${apiUrl}/${encodeURIComponent(cid)}`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({ permission: nextPerm }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        notify(data.message || 'Không thể đổi quyền lúc này.');
                    } else {
                        currentItems = currentItems.map((item) => (String(item.id) === String(cid) ? data.collaborator : item));
                        notify(nextPerm === 'edit' ? 'Đã nâng lên quyền Xem & Sửa.' : 'Đã chuyển về quyền Chỉ Xem.');
                    }
                } catch {
                    notify('Lỗi kết nối khi cập nhật quyền.');
                } finally {
                    renderList();
                }
            });
        });

        listBox.querySelectorAll('[data-collab-remove]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const cid = btn.dataset.collabRemove;
                if (!window.confirm('Thu hồi quyền truy cập của tài khoản này khỏi gia phả?')) return;
                btn.disabled = true;
                try {
                    const res = await fetch(`${apiUrl}/${encodeURIComponent(cid)}`, {
                        method: 'DELETE',
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        notify(data.message || 'Không thể thu hồi quyền.');
                    } else {
                        currentItems = currentItems.filter((item) => String(item.id) !== String(cid));
                        notify('Đã thu hồi quyền truy cập khỏi gia phả.');
                    }
                } catch {
                    notify('Lỗi kết nối khi thu hồi quyền.');
                } finally {
                    renderList();
                }
            });
        });
    };

    const loadList = async () => {
        try {
            const res = await fetch(apiUrl, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!res.ok || !data.success) {
                if (listBox) listBox.innerHTML = `<div class="mayhen_family_tree_collab_empty">${escapeHtml(data.message || 'Không thể tải danh sách phân quyền.')}</div>`;
                return;
            }
            ownerEmail = String(data.owner_email || '').trim().toLowerCase();
            currentItems = Array.isArray(data.collaborators) ? data.collaborators : [];
            renderList();
        } catch {
            if (listBox) listBox.innerHTML = '<div class="mayhen_family_tree_collab_empty">Lỗi kết nối khi tải danh sách phân quyền.</div>';
        }
    };

    formEl?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const emailVal = (emailEl?.value || '').trim().toLowerCase();
        if (!emailVal) {
            setEmailStatus('invalid', '✕ Vui lòng nhập Email tài khoản con cháu.');
            emailEl?.focus();
            return;
        }
        if (!isEmailValidInSystem || emailVal !== verifiedEmail) {
            const ok = await verifyEmailNow();
            if (!ok) return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Đang thêm...';
        try {
            const res = await fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    email: emailVal,
                    phone: (phoneEl?.value || '').trim(),
                    relation_note: (noteEl?.value || '').trim(),
                    permission: permEl?.value === 'edit' ? 'edit' : 'view',
                }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                const errMsg = data.message || 'Không thể thêm tài khoản.';
                setEmailStatus('invalid', `✕ ${errMsg}`);
                notify(errMsg);
            } else if (data.skipped_owner || data.is_owner || !data.collaborator) {
                ownerEmail = emailVal;
                verifiedEmail = '';
                isEmailValidInSystem = false;
                setEmailStatus('checking', `👑 ${data.message || 'Email này đã là Chủ gia phả, không cần thêm.'}`);
                notify(data.message || 'Email này đã là Chủ gia phả, không cần thêm.');
            } else {
                const saved = data.collaborator;
                currentItems = [saved, ...currentItems.filter((x) => String(x.id) !== String(saved.id))];
                if (emailEl) emailEl.value = '';
                if (phoneEl) phoneEl.value = '';
                if (noteEl) noteEl.value = '';
                verifiedEmail = '';
                isEmailValidInSystem = false;
                setEmailStatus('', '');
                notify(data.message || 'Đã thêm quyền thành viên dòng họ!');
                renderList();
            }
        } catch {
            notify('Lỗi kết nối mạng khi thêm tài khoản con cháu.');
        } finally {
            submitBtn.textContent = '+ Thêm';
            submitBtn.disabled = !isEmailValidInSystem;
        }
    });

    loadList();
}

const DEFAULT_SETTINGS = {
    scroll_motto: 'ẨM THỦY TƯ NGUYÊN',
    scroll_sub: 'Uống nước nhớ nguồn • Đức lưu quang',
    couplet_left: 'Tổ tông công đức thiên niên thịnh',
    couplet_right: 'Tử hiếu tôn hiền vạn đại vinh',
    ancestral_hall_map: '',
    founded_year: String(new Date().getFullYear()),
    compiler_name: '',
    line_style: 'orthogonal',
    node_density: 'standard',
    show_avatars: true,
    show_dates: true,
    show_anniversary: true,
    show_titles: true,
    show_branches: true,
    show_gen_ruler: true,
    show_scroll_banner: true,
    show_couplets: true,
    branches: [
        { name: 'Chi Trưởng', color: '#85182A' },
        { name: 'Chi Nhì', color: '#1E4D3B' },
        { name: 'Chi Ba', color: '#1B3B5A' },
        { name: 'Chi Ngoại', color: '#7C5A2B' },
    ],
};

function mergeSettings(raw) {
    const src = raw && typeof raw === 'object' ? raw : {};
    const branches = Array.isArray(src.branches) && src.branches.length > 0
        ? src.branches.map((b) => ({ name: String(b?.name || 'Chi'), color: String(b?.color || '#85182A') }))
        : DEFAULT_SETTINGS.branches.map((b) => ({ ...b }));
    return {
        ...DEFAULT_SETTINGS,
        ...src,
        branches,
    };
}

function initFamilyTreeApp() {
    const appEl = document.getElementById('mayhenFamilyTreeApp');
    const bootstrapEl = document.getElementById('mayhenFamilyTreeBootstrap');
    if (!appEl || !bootstrapEl) return;

    const mode = appEl.dataset.mode || 'studio';
    const isStudio = mode === 'studio';
    const bootstrap = JSON.parse(bootstrapEl.textContent || '{}');

    const originalBootstrapSnapshot = {
        title: bootstrap.title || 'Gia Phả Dòng Họ Nguyễn Văn',
        family_surname: bootstrap.family_surname || 'Nguyễn Văn',
        ancestral_hall: bootstrap.ancestral_hall || '',
        intro_chronicle: bootstrap.intro_chronicle || '',
        clan_rules: bootstrap.clan_rules || '',
        template_style: bootstrap.template_style || 'hoang-kim-tu-duong',
        settings: mergeSettings(bootstrap.settings),
        members: (bootstrap.members || []).map((m) => ensureMemberShape(m)),
    };

    const state = {
        id: bootstrap.id || null,
        slug: bootstrap.slug || null,
        title: originalBootstrapSnapshot.title,
        family_surname: originalBootstrapSnapshot.family_surname,
        ancestral_hall: originalBootstrapSnapshot.ancestral_hall,
        intro_chronicle: originalBootstrapSnapshot.intro_chronicle,
        clan_rules: originalBootstrapSnapshot.clan_rules,
        template_style: originalBootstrapSnapshot.template_style,
        layout_mode: bootstrap.layout_mode || 'vertical',
        visibility: bootstrap.visibility || 'public',
        can_create_real_link: Boolean(bootstrap.can_create_real_link),
        access_role: bootstrap.access_role || (isStudio ? 'new' : 'none'),
        can_manage_collaborators: Boolean(bootstrap.can_manage_collaborators),
        collaborators_url: bootstrap.collaborators_url || '',
        settings: mergeSettings(bootstrap.settings),
        members: originalBootstrapSnapshot.members.map((m) => ({ ...m, parent_ids: [...m.parent_ids], spouse_ids: [...m.spouse_ids], spouse_relations: m.spouse_relations.map((r) => ({ ...r })) })),
        selectedId: null,
        focusRootId: null,
        branchFilter: '',
        collapsedIds: new Set(),
        kinshipHighlightIds: new Set(),
        fanRootId: null,
        fanDepth: 5,
        fanSpan: 180,
        fanHeritage: true,
        viewerHeritageCards: true,
        viewerPosterZoom: 1,
        viewerPosterNaturalW: 1400,
        chronicleStyle: 'imperial',
        zoom: 0.9,
        panX: 80,
        panY: 84,
        layoutData: null,
        auditData: null,
    };

    function getDraftStorageKey() {
        return state.id ? `${DRAFT_STORAGE_KEY}:tree:${state.id}` : DRAFT_STORAGE_KEY;
    }

    function computeStateFingerprint() {
        return JSON.stringify({
            title: state.title,
            family_surname: state.family_surname,
            ancestral_hall: state.ancestral_hall,
            intro_chronicle: state.intro_chronicle,
            clan_rules: state.clan_rules,
            template_style: state.template_style,
            layout_mode: state.layout_mode,
            visibility: state.visibility,
            settings: state.settings,
            members: state.members,
        });
    }

    const serverBaselineFingerprint = computeStateFingerprint();
    let restoredFromLocalDraft = false;
    const urlParams = new URLSearchParams(window.location.search);
    const requestedMauParam = (urlParams.get('mau') || '').trim();
    const hasExplicitTemplateParam = requestedMauParam !== '';

    if (isStudio) {
        try {
            const storageKey = getDraftStorageKey();
            const rawDraft = localStorage.getItem(storageKey)
                || (!state.id ? localStorage.getItem(LEGACY_DRAFT_KEY) : null);
            if (rawDraft) {
                const parsed = JSON.parse(rawDraft);
                const matchesCurrentEntry = !hasExplicitTemplateParam
                    || Boolean(state.id)
                    || parsed?.template_style === requestedMauParam
                    || parsed?.source_mau === requestedMauParam;

                if (parsed && matchesCurrentEntry && Array.isArray(parsed.members) && parsed.members.length > 0) {
                    const candidateTitle = parsed.title || state.title;
                    const candidateSurname = parsed.family_surname || state.family_surname;
                    const candidateHall = parsed.ancestral_hall ?? state.ancestral_hall;
                    const candidateIntro = parsed.intro_chronicle ?? state.intro_chronicle;
                    const candidateRules = parsed.clan_rules ?? state.clan_rules;
                    const candidateStyle = parsed.template_style || state.template_style;
                    const candidateSettings = parsed.settings ? mergeSettings(parsed.settings) : state.settings;
                    const candidateMembers = parsed.members.map((m) => ensureMemberShape(m));

                    state.title = candidateTitle;
                    state.family_surname = candidateSurname;
                    state.ancestral_hall = candidateHall;
                    state.intro_chronicle = candidateIntro;
                    state.clan_rules = candidateRules;
                    state.template_style = candidateStyle;
                    state.settings = candidateSettings;
                    state.members = candidateMembers;
                    if (computeStateFingerprint() !== serverBaselineFingerprint) {
                        restoredFromLocalDraft = true;
                    }
                }
            }
        } catch {
            // Bỏ qua nếu localStorage bị giới hạn
        }
    }

    if (state.members.length > 0) {
        state.selectedId = state.members[0].id;
    }

    // DOM References
    const viewportEl = document.getElementById('mayhenFtViewport');
    const worldEl = document.getElementById('mayhenFtWorld');
    const svgEl = document.getElementById('mayhenFtSvgLines');
    const nodesEl = document.getElementById('mayhenFtNodes');
    const rulerEl = document.getElementById('mayhenFtGenRuler');
    const nodeQuickBarEl = document.getElementById('mayhenFtNodeQuickBar');
    const minimapEl = document.getElementById('mayhenFtMinimap');
    const minimapCanvas = document.getElementById('mayhenFtMinimapCanvas');
    const fanViewEl = document.getElementById('mayhenFtFanView');
    const fanStageEl = document.getElementById('mayhenFtFanStage');
    const fanRootSelectEl = document.getElementById('mayhenFtFanRootSelect');
    const fanDepthSelectEl = document.getElementById('mayhenFtFanDepthSelect');
    const fanSpanSelectEl = document.getElementById('mayhenFtFanSpanSelect');
    const chronicleEl = document.getElementById('mayhenFtChronicleView');
    const sidebarEl = document.getElementById('mayhenFtSidebar');
    const drawerEl = document.getElementById('mayhenFtDrawer');
    const drawerTitleEl = document.getElementById('mayhenFtDrawerTitle');
    const drawerBodyEl = document.getElementById('mayhenFtDrawerBody');
    const toolModalEl = document.getElementById('mayhenFtToolModal');
    const toolModalBoxEl = document.getElementById('mayhenFtToolModalBox');
    const toolModalTitleEl = document.getElementById('mayhenFtToolModalTitle');
    const toolModalBodyEl = document.getElementById('mayhenFtToolModalBody');
    const premiumModalEl = document.getElementById('mayhenFtPremiumModal');
    const leaveModalEl = document.getElementById('mayhenFtLeaveModal');
    const leaveModalTitleEl = document.getElementById('mayhenFtLeaveModalTitle');
    const leaveModalDescEl = document.getElementById('mayhenFtLeaveModalDesc');
    const leaveLastSavedEl = document.getElementById('mayhenFtLeaveLastSaved');
    const leaveSaveStayBtn = document.getElementById('mayhenFtLeaveSaveStayBtn');
    const leaveStayBtn = document.getElementById('mayhenFtLeaveStayBtn');
    const leaveProceedBtn = document.getElementById('mayhenFtLeaveProceedBtn');
    const autosaveStatusEl = document.getElementById('mayhenFtAutosaveStatus');
    const autosaveLabelEl = document.getElementById('mayhenFtAutosaveLabel');
    const toastEl = document.getElementById('mayhenFtToast');
    const zoomLabelEl = document.getElementById('mayhenFtZoomLabel');
    const canvasHeaderEl = document.getElementById('mayhenFtCanvasHeader');
    const canvasMottoEl = document.getElementById('mayhenFtCanvasMotto');
    const canvasTitleEl = document.getElementById('mayhenFtCanvasTitle');
    const canvasSubEl = document.getElementById('mayhenFtCanvasSub');
    const heritageCrownEl = document.getElementById('mayhenFtHeritageCrown');
    const viewerCoupletLeftEl = document.getElementById('mayhenFtViewerCoupletLeft');
    const viewerCoupletRightEl = document.getElementById('mayhenFtViewerCoupletRight');
    const toggleHeritageViewBtn = document.getElementById('mayhenFtToggleHeritageViewBtn');
    const mobileHeritageToggleBtn = document.getElementById('mayhenFtMobileHeritageToggle');
    const viewerPosterViewEl = document.getElementById('mayhenFtViewerPosterView');
    const viewerPosterStageEl = document.getElementById('mayhenFtViewerPosterStage');
    const viewerZoomGroupEl = document.getElementById('mayhenFtViewerZoomGroup');
    const viewerZoomPctEl = document.getElementById('mayhenFtViewerZoomPct');
    const viewerToggleCardsBtn = document.getElementById('mayhenFtViewerToggleCardsBtn');
    const isReadonlyPosterViewer = !isStudio && Boolean(viewerPosterStageEl);
    const previewModalEl = document.getElementById('mayhenFtPreviewModal');
    const previewViewportEl = document.getElementById('mayhenFtPreviewViewport');
    const previewStageEl = document.getElementById('mayhenFtPreviewStage');
    const previewZoomPctEl = document.getElementById('mayhenFtPreviewZoomPct');
    const previewToggleCardsBtn = document.getElementById('mayhenFtPreviewToggleCardsBtn');
    const topTreeNameEl = document.getElementById('mayhenFtTopTreeName');
    const topStatsEl = document.getElementById('mayhenFtTopStats');
    const auditBadgeEl = document.getElementById('mayhenFtAuditBadge');
    const stageBranchFilterEl = document.getElementById('mayhenFtStageBranchFilter');
    const resetFocusBtn = document.getElementById('mayhenFtResetFocusBtn');
    const clearKinshipBtn = document.getElementById('mayhenFtClearKinshipHighlightBtn');
    const sidebarListEl = document.getElementById('mayhenFtSidebarMemberList');
    const sidebarSearchEl = document.getElementById('mayhenFtSidebarMemberSearch');
    const sidebarStatsEl = document.getElementById('mayhenFtSidebarMemberStats');
    const selectedMemberNameEl = document.getElementById('mayhenFtSelectedMemberName');
    const undoBtnEl = document.getElementById('mayhenFtUndoBtn');
    const redoBtnEl = document.getElementById('mayhenFtRedoBtn');

    // Undo / Redo History
    const undoStack = [];
    const redoStack = [];
    let isRestoringHistory = false;
    let sidebarSearchQuery = '';
    let dragSidebarMemberId = null;

    function cloneStateSnapshot() {
        return JSON.stringify({
            title: state.title,
            family_surname: state.family_surname,
            ancestral_hall: state.ancestral_hall,
            intro_chronicle: state.intro_chronicle,
            clan_rules: state.clan_rules,
            template_style: state.template_style,
            settings: state.settings,
            selectedId: state.selectedId,
            members: state.members,
        });
    }

    function updateHistoryButtons() {
        if (undoBtnEl) undoBtnEl.disabled = undoStack.length === 0;
        if (redoBtnEl) redoBtnEl.disabled = redoStack.length === 0;
    }

    function pushHistory() {
        if (!isStudio || isRestoringHistory) return;
        const snap = cloneStateSnapshot();
        if (undoStack.length > 0 && undoStack[undoStack.length - 1] === snap) return;
        undoStack.push(snap);
        if (undoStack.length > MAX_HISTORY_STEPS) undoStack.shift();
        redoStack.length = 0;
        updateHistoryButtons();
    }

    function applySnapshot(rawJson) {
        const snap = JSON.parse(rawJson);
        isRestoringHistory = true;
        state.title = snap.title || state.title;
        state.family_surname = snap.family_surname || '';
        state.ancestral_hall = snap.ancestral_hall || '';
        state.intro_chronicle = snap.intro_chronicle || '';
        state.clan_rules = snap.clan_rules || '';
        state.template_style = snap.template_style || state.template_style;
        state.settings = mergeSettings(snap.settings);
        state.members = (snap.members || []).map((m) => ensureMemberShape(m));
        state.selectedId = snap.selectedId && getMember(snap.selectedId) ? snap.selectedId : (state.members[0]?.id || null);
        isRestoringHistory = false;
        syncSidebarInputsFromState();
        applyThemeClass();
        saveDraft();
        renderAll();
        if (drawerEl?.classList.contains('is-open') && state.selectedId) {
            openMemberDrawer(state.selectedId);
        }
    }

    function performUndo() {
        if (!isStudio || undoStack.length === 0) return;
        redoStack.push(cloneStateSnapshot());
        const prev = undoStack.pop();
        applySnapshot(prev);
        updateHistoryButtons();
        showToast('↶ Đã hoàn tác thao tác trước.');
    }

    function performRedo() {
        if (!isStudio || redoStack.length === 0) return;
        undoStack.push(cloneStateSnapshot());
        const next = redoStack.pop();
        applySnapshot(next);
        updateHistoryButtons();
        showToast('↷ Đã làm lại thao tác.');
    }

    let toastTimer = null;
    function showToast(msg) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2900);
    }

    // =========================================================================
    // HỆ THỐNG AUTO-SAVE MỖI 5 GIÂY & POPUP TỰ CODE CHỐNG RỜI TRANG / F5 NHẦM
    // =========================================================================
    let sessionBaselineFingerprint = computeStateFingerprint();
    let lastPersistedFingerprint = sessionBaselineFingerprint;
    let hasPendingAutosave = false;
    let hasOpenDrawerUnsavedEdits = false;
    let activeDrawerMemberId = null;
    let lastSavedTimeLabel = '';
    let allowDirectUnload = false;
    let pendingLeaveAction = null; // { type: 'link' | 'reload', url?: string, label?: string }

    function formatClockNow() {
        const d = new Date();
        const pad = (n) => String(n).padStart(2, '0');
        return `${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
    }

    function updateAutosaveBadge(statusMode, text) {
        if (!autosaveStatusEl || !autosaveLabelEl) return;
        autosaveStatusEl.classList.remove('is-idle', 'is-dirty', 'is-saved', 'is-cloud');
        autosaveStatusEl.classList.add(`is-${statusMode}`);
        autosaveLabelEl.textContent = text;
    }

    function hasUnsavedSessionChanges() {
        if (!isStudio) return false;
        if (hasOpenDrawerUnsavedEdits) return true;
        return computeStateFingerprint() !== sessionBaselineFingerprint;
    }

    function syncOpenDrawerFormToState() {
        if (!isStudio || !hasOpenDrawerUnsavedEdits || !activeDrawerMemberId) return false;
        const form = drawerBodyEl?.querySelector('#mayhenFtEditForm');
        const m = getMember(activeDrawerMemberId);
        if (!form || !m) {
            hasOpenDrawerUnsavedEdits = false;
            return false;
        }
        const fd = new FormData(form);
        const nextName = String(fd.get('name') || '').trim();
        if (nextName) m.name = nextName;
        m.gender = fd.get('gender') === 'F' ? 'F' : 'M';
        m.title_role = String(fd.get('title_role') || '');
        m.generation = Math.max(1, Math.min(30, Number(fd.get('generation') || 1)));
        m.birth_order = Math.max(1, Number(fd.get('birth_order') || 1));
        m.clan_branch = String(fd.get('clan_branch') || '').trim();
        m.lineage_type = String(fd.get('lineage_type') || 'noi_toc');
        m.child_relation = String(fd.get('child_relation') || 'ruot');
        m.courtesy_name = String(fd.get('courtesy_name') || '').trim();
        m.pseudonym = String(fd.get('pseudonym') || '').trim();
        m.posthumous_name = String(fd.get('posthumous_name') || '').trim();
        m.other_name = String(fd.get('other_name') || '').trim();
        m.is_alive = fd.get('is_alive') === '1';
        m.birth_solar = String(fd.get('birth_solar') || '').trim();
        m.birth_lunar = String(fd.get('birth_lunar') || '').trim();
        m.death_solar = String(fd.get('death_solar') || '').trim();
        m.death_anniversary = String(fd.get('death_anniversary') || '').trim();
        m.hometown = String(fd.get('hometown') || '').trim();
        m.residence = String(fd.get('residence') || '').trim();
        m.education = String(fd.get('education') || '').trim();
        m.occupation = String(fd.get('occupation') || '').trim();
        m.burial_place = String(fd.get('burial_place') || '').trim();
        m.burial_maps_url = String(fd.get('burial_maps_url') || '').trim();
        m.phone = String(fd.get('phone') || '').trim();
        m.achievements = String(fd.get('achievements') || '').trim();
        m.bio = String(fd.get('bio') || '').trim();

        const nextParents = [];
        const fId = String(fd.get('father_id') || '');
        const mId = String(fd.get('mother_id') || '');
        if (fId && fId !== m.id && !isDescendant(m.id, fId)) nextParents.push(fId);
        if (mId && mId !== m.id && mId !== fId && !isDescendant(m.id, mId)) nextParents.push(mId);
        m.parent_ids = nextParents;

        hasOpenDrawerUnsavedEdits = false;
        return true;
    }

    function persistDraftNow(reason = 'auto') {
        if (!isStudio) return false;
        const flushedDrawer = syncOpenDrawerFormToState();
        const currentFp = computeStateFingerprint();
        if (reason === 'auto' && !hasPendingAutosave && !flushedDrawer && currentFp === lastPersistedFingerprint) {
            return false;
        }
        try {
            localStorage.setItem(getDraftStorageKey(), JSON.stringify({
                tree_id: state.id || null,
                slug: state.slug || null,
                source_mau: requestedMauParam || state.template_style,
                saved_at: Date.now(),
                title: state.title,
                family_surname: state.family_surname,
                ancestral_hall: state.ancestral_hall,
                intro_chronicle: state.intro_chronicle,
                clan_rules: state.clan_rules,
                template_style: state.template_style,
                layout_mode: state.layout_mode,
                visibility: state.visibility,
                settings: state.settings,
                members: state.members,
            }));
            lastPersistedFingerprint = currentFp;
            hasPendingAutosave = false;
            lastSavedTimeLabel = formatClockNow();
            updateAutosaveBadge('saved', `Tự lưu ${lastSavedTimeLabel}`);
            if (flushedDrawer) {
                renderAll();
            }
            return true;
        } catch {
            return false;
        }
    }

    function saveDraft(immediate = false) {
        if (!isStudio) return;
        hasPendingAutosave = true;
        if (immediate) {
            persistDraftNow('instant');
        } else {
            updateAutosaveBadge('dirty', 'Đang sửa...');
        }
    }

    function closeLeaveGuardModal() {
        pendingLeaveAction = null;
        leaveModalEl?.classList.remove('is-open');
    }

    function openLeaveGuardModal(action) {
        if (!leaveModalEl) return;
        pendingLeaveAction = action;
        const isReload = action?.type === 'reload';
        const targetLabel = action?.label ? ` "${action.label}"` : '';

        if (leaveModalTitleEl) {
            leaveModalTitleEl.textContent = isReload
                ? 'Bạn sắp tải lại trang Studio Gia Phả'
                : 'Bạn đang rời khỏi Studio Gia Phả';
        }
        if (leaveModalDescEl) {
            leaveModalDescEl.textContent = isReload
                ? 'Bạn đang có thay đổi mới chưa xuất bản. Hãy xác nhận xem bạn muốn ở lại tiếp tục hay lưu bản nháp rồi mới tải lại trang.'
                : `Bạn vừa bấm sang liên kết${targetLabel} khi đang có thay đổi mới. Hệ thống hỏi lại để tránh bấm nhầm mất công dựng gia phả.`;
        }
        if (leaveLastSavedEl) {
            if (hasPendingAutosave || hasOpenDrawerUnsavedEdits) {
                leaveLastSavedEl.textContent = lastSavedTimeLabel
                    ? `Có thay đổi mới sau ${lastSavedTimeLabel}`
                    : 'Có thay đổi mới (chờ nhịp tự lưu 5s)';
            } else {
                leaveLastSavedEl.textContent = lastSavedTimeLabel
                    ? `Đã tự lưu nháp lúc ${lastSavedTimeLabel}`
                    : 'Bản nháp đã sẵn sàng lưu';
            }
        }
        if (leaveSaveStayBtn) {
            leaveSaveStayBtn.textContent = state.can_create_real_link
                ? '☁️ Lưu Lên Đám Mây & Ở Lại'
                : '💾 Lưu Nháp Ngay & Ở Lại';
        }
        if (leaveProceedBtn) {
            leaveProceedBtn.textContent = isReload
                ? '↻ Lưu Nháp & Tải Lại Trang'
                : '↗ Lưu Nháp & Rời Trang';
        }
        leaveModalEl.classList.add('is-open');
    }

    if (isStudio) {
        window.setInterval(() => {
            if (hasPendingAutosave || hasOpenDrawerUnsavedEdits || computeStateFingerprint() !== lastPersistedFingerprint) {
                persistDraftNow('auto');
            }
        }, AUTO_SAVE_INTERVAL_MS);
    }

    function getMember(id) {
        return state.members.find((m) => m.id === id) || null;
    }

    function getInitial(name) {
        const parts = String(name || 'M').trim().split(/\s+/);
        return (parts[parts.length - 1] || 'M').charAt(0).toUpperCase();
    }

    function getBranchColor(branchName) {
        if (!branchName) return '';
        const list = state.settings?.branches || [];
        const found = list.find((b) => b.name && b.name.toLowerCase() === String(branchName).toLowerCase());
        return found?.color || '';
    }

    function getNextBirthOrderForParents(parentIds, gen) {
        const pKey = [...(parentIds || [])].sort().join('|');
        const peers = pKey
            ? state.members.filter((m) => [...(m.parent_ids || [])].sort().join('|') === pKey)
            : state.members.filter((m) => Number(m.generation || 1) === Number(gen || 1));
        return peers.reduce((mx, m) => Math.max(mx, Number(m.birth_order || 0)), 0) + 1;
    }

    function isDescendant(possibleAncestorId, nodeId) {
        if (possibleAncestorId === nodeId) return true;
        const visited = new Set([possibleAncestorId]);
        const q = [possibleAncestorId];
        while (q.length > 0) {
            const curr = q.shift();
            for (const m of state.members) {
                if ((m.parent_ids || []).includes(curr) && !visited.has(m.id)) {
                    if (m.id === nodeId) return true;
                    visited.add(m.id);
                    q.push(m.id);
                }
            }
        }
        return false;
    }

    function syncDescendantsGeneration(rootId, visited = new Set()) {
        if (visited.has(rootId)) return;
        visited.add(rootId);
        const root = getMember(rootId);
        if (!root) return;
        const rootGen = Math.max(1, Math.min(30, Number(root.generation || 1)));

        (root.spouse_ids || []).forEach((sid) => {
            const sp = getMember(sid);
            if (sp && (!sp.parent_ids || sp.parent_ids.length === 0)) {
                sp.generation = rootGen;
            }
        });

        state.members.forEach((child) => {
            if ((child.parent_ids || []).includes(rootId) && !visited.has(child.id)) {
                child.generation = Math.min(30, rootGen + 1);
                syncDescendantsGeneration(child.id, visited);
            }
        });
    }

    // =========================================================================
    // CÁC THAO TÁC QUAN HỆ PHẢ HỌC CHUẨN (THÊM / NỐI ĐA THÊ / KÉO THẢ / XÓA)
    // =========================================================================
    function addRelative(refId, relation) {
        if (!isStudio) return;
        if (state.members.length >= MAX_MEMBERS) {
            showToast(`Gia phả đạt tối đa ${MAX_MEMBERS} thành viên.`);
            return;
        }
        const ref = getMember(refId) || state.members[0];
        pushHistory();

        const newId = 'm_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 5);
        const surname = (state.family_surname || 'Nguyễn').split(/\s+/)[0] || 'Nguyễn';
        const baseGen = ref ? Number(ref.generation || 1) : 1;
        const baseBranch = ref?.clan_branch || (state.settings?.branches?.[0]?.name || 'Chi Trưởng');

        let newMember = ensureMemberShape({
            id: newId,
            name: `${surname} Thành Viên Mới`,
            clan_branch: baseBranch,
            gender: 'M',
            generation: baseGen,
            birth_order: 1,
            is_alive: true,
        });

        if (!ref || relation === 'founder') {
            newMember.name = `${surname} Thủy Tổ`;
            newMember.title_role = 'thuy_to';
            newMember.generation = 1;
            newMember.is_alive = false;
        } else if (relation === 'child') {
            const childParents = [ref.id];
            if (Array.isArray(ref.spouse_ids) && ref.spouse_ids.length > 0) {
                childParents.push(ref.spouse_ids[0]);
            }
            newMember.generation = Math.min(30, baseGen + 1);
            newMember.parent_ids = childParents;
            newMember.birth_order = getNextBirthOrderForParents(childParents, newMember.generation);
            newMember.name = `${surname} (Con của ${ref.name.split(/\s+/).pop()})`;
        } else if (relation === 'spouse') {
            const spCount = (ref.spouse_ids || []).length;
            const isRefMale = ref.gender !== 'F';
            const relType = isRefMale ? (spCount === 0 ? 'chinh_that' : (spCount === 1 ? 'ke_that' : 'thu_that')) : 'chong';
            newMember.gender = isRefMale ? 'F' : 'M';
            newMember.name = isRefMale ? (spCount === 0 ? 'Trần Thị Chính Thất' : 'Lê Thị Kế Thất') : 'Trần Văn Phu Quân';
            newMember.title_role = isRefMale ? (spCount === 0 ? 'chinh_that' : (spCount === 1 ? 'ke_that' : 'thu_that')) : 'phu_quan';
            newMember.lineage_type = 'dau_re';
            newMember.generation = baseGen;
            newMember.spouse_ids = [ref.id];
            newMember.spouse_relations = [{ id: ref.id, type: isRefMale ? 'chong' : 'chinh_that', year: '', note: '' }];
            if (!ref.spouse_ids.includes(newId)) ref.spouse_ids.push(newId);
            ref.spouse_relations = (ref.spouse_relations || []).filter((r) => r.id !== newId);
            ref.spouse_relations.push({ id: newId, type: relType, year: '', note: '' });
        } else if (relation === 'parent') {
            if ((ref.parent_ids || []).length >= 2) {
                showToast(`${ref.name} đã có đủ 2 thân sinh (Cha & Mẹ).`);
                return;
            }
            const existingParent = ref.parent_ids[0] ? getMember(ref.parent_ids[0]) : null;
            newMember.gender = existingParent ? (existingParent.gender === 'M' ? 'F' : 'M') : 'M';
            newMember.name = newMember.gender === 'F' ? `Cụ Bà (Mẹ ${ref.name.split(/\s+/).pop()})` : `${surname} (Cha ${ref.name.split(/\s+/).pop()})`;
            if (baseGen <= 1) {
                state.members.forEach((m) => { m.generation = Math.min(30, Number(m.generation || 1) + 1); });
                newMember.generation = 1;
                newMember.title_role = newMember.gender === 'M' ? 'thuy_to' : 'chinh_that';
            } else {
                newMember.generation = baseGen - 1;
            }
            if (existingParent) {
                newMember.spouse_ids = [existingParent.id];
                newMember.spouse_relations = [{ id: existingParent.id, type: newMember.gender === 'M' ? 'chinh_that' : 'chong', year: '', note: '' }];
                if (!existingParent.spouse_ids.includes(newId)) existingParent.spouse_ids.push(newId);
                existingParent.spouse_relations = (existingParent.spouse_relations || []).filter((r) => r.id !== newId);
                existingParent.spouse_relations.push({ id: newId, type: existingParent.gender === 'M' ? 'chinh_that' : 'chong', year: '', note: '' });
            }
            ref.parent_ids.push(newId);
        } else if (relation === 'sibling') {
            newMember.generation = baseGen;
            newMember.parent_ids = [...(ref.parent_ids || [])];
            newMember.birth_order = getNextBirthOrderForParents(newMember.parent_ids, baseGen);
            newMember.name = `${surname} (Anh/Em của ${ref.name.split(/\s+/).pop()})`;
        }

        state.members.push(newMember);
        state.selectedId = newMember.id;
        state.collapsedIds.delete(ref?.id);
        saveDraft();
        renderAll();
        focusMemberOnCanvas(newMember.id);
        openMemberDrawer(newMember.id);
        showToast(`Đã thêm "${newMember.name}".`);
    }

    function linkMembersAsSpouses(idA, idB, relTypeOverride = null) {
        if (!isStudio || !idA || !idB || idA === idB) return false;
        const a = getMember(idA);
        const b = getMember(idB);
        if (!a || !b) return false;
        if (isDescendant(a.id, b.id) || isDescendant(b.id, a.id)) {
            showToast('Không thể gán hôn phối giữa bậc trên và hậu duệ trực hệ.');
            return false;
        }
        if ((a.spouse_ids || []).includes(b.id)) {
            showToast(`${a.name} và ${b.name} đã là hôn phối của nhau.`);
            return false;
        }
        if ((a.spouse_ids || []).length >= 5 || (b.spouse_ids || []).length >= 5) {
            showToast('Mỗi thành viên tối đa 5 liên kết hôn phối.');
            return false;
        }
        pushHistory();

        a.spouse_ids = [...new Set([...(a.spouse_ids || []), b.id])];
        b.spouse_ids = [...new Set([...(b.spouse_ids || []), a.id])];

        const aType = relTypeOverride || (a.gender !== 'F' ? ((a.spouse_ids.length === 1) ? 'chinh_that' : (a.spouse_ids.length === 2 ? 'ke_that' : 'thu_that')) : 'chong');
        const bType = b.gender !== 'F' ? 'chinh_that' : 'chong';
        a.spouse_relations = (a.spouse_relations || []).filter((r) => r.id !== b.id);
        a.spouse_relations.push({ id: b.id, type: aType, year: '', note: '' });
        b.spouse_relations = (b.spouse_relations || []).filter((r) => r.id !== a.id);
        b.spouse_relations.push({ id: a.id, type: bType, year: '', note: '' });

        // Đồng bộ cùng Đời theo người có dây cha mẹ trong cây
        const aHasP = (a.parent_ids || []).length > 0;
        const bHasP = (b.parent_ids || []).length > 0;
        if (bHasP && !aHasP) a.generation = b.generation;
        else b.generation = a.generation;

        saveDraft();
        renderAll();
        showToast(`Đã nối hôn phối: ${a.name} ⚭ ${b.name}.`);
        return true;
    }

    function unlinkSpouse(idA, idB) {
        if (!isStudio) return;
        const a = getMember(idA);
        const b = getMember(idB);
        if (!a) return;
        pushHistory();
        a.spouse_ids = (a.spouse_ids || []).filter((id) => id !== idB);
        a.spouse_relations = (a.spouse_relations || []).filter((r) => r.id !== idB);
        if (b) {
            b.spouse_ids = (b.spouse_ids || []).filter((id) => id !== idA);
            b.spouse_relations = (b.spouse_relations || []).filter((r) => r.id !== idA);
        }
        saveDraft();
        renderAll();
        openMemberDrawer(idA);
        showToast('Đã gỡ liên kết hôn phối.');
    }

    function assignMemberAsChildOf(childId, parentId) {
        if (!isStudio || !childId || !parentId || childId === parentId) return false;
        const child = getMember(childId);
        const parent = getMember(parentId);
        if (!child || !parent) return false;

        if (isDescendant(childId, parentId)) {
            showToast(`Không thể đặt "${child.name}" làm con của hậu duệ "${parent.name}".`);
            return false;
        }
        if ((child.spouse_ids || []).includes(parentId)) {
            showToast('Không thể đặt vợ/chồng làm con của nhau.');
            return false;
        }

        pushHistory();

        // Nếu parent có đúng 1 hôn phối -> nối cả Cha lẫn Mẹ; nếu parent là một trong các bà vợ của 1 ông chồng -> nối chính ông chồng + bà vợ này!
        const newParents = [parent.id];
        const parentSpouses = (parent.spouse_ids || []).map((sid) => getMember(sid)).filter(Boolean);
        if (parentSpouses.length === 1) {
            newParents.push(parentSpouses[0].id);
        } else if (parentSpouses.length > 1) {
            // Ưu tiên gắn kèm vợ/chồng chính thất đầu tiên (người dùng có thể đổi ngay trong Drawer)
            newParents.push(parentSpouses[0].id);
        }

        child.parent_ids = [...new Set(newParents)].slice(0, 2);
        child.generation = Math.min(30, Number(parent.generation || 1) + 1);
        child.birth_order = getNextBirthOrderForParents(child.parent_ids, child.generation);
        if (!child.clan_branch && parent.clan_branch) child.clan_branch = parent.clan_branch;
        syncDescendantsGeneration(child.id);
        state.collapsedIds.delete(parent.id);

        state.selectedId = child.id;
        saveDraft();
        renderAll();
        showToast(`Đã gán "${child.name}" là con của "${parent.name}" (Đời ${child.generation}).`);
        return true;
    }

    /**
     * Đổi thứ tự anh chị em chuẩn xác: CHỈ đánh lại birth_order trong cùng nhóm anh/chị/em
     * (cùng cha mẹ hoặc cùng nhóm gốc) — tuyệt đối không làm xáo trộn thứ tự các nhánh khác!
     */
    function reorderMemberRelativeTo(draggedId, targetId, position = 'before') {
        if (!isStudio || !draggedId || !targetId || draggedId === targetId) return false;
        const dragged = getMember(draggedId);
        const target = getMember(targetId);
        if (!dragged || !target) return false;

        pushHistory();

        const targetParentsKey = [...(target.parent_ids || [])].sort().join('|');
        const draggedParentsKey = [...(dragged.parent_ids || [])].sort().join('|');

        // Nếu đang khác cha mẹ nhưng cùng đời, giữ nguyên cha mẹ nếu cả hai đều không có cha mẹ;
        // nếu target có cha mẹ và dragged khác cha mẹ -> không ép đổi cha mẹ mà chỉ chuyển thứ tự khi cùng cha mẹ,
        // hoặc thông báo rõ nếu muốn chuyển sang làm con nhánh khác.
        let peerGroup;
        if (targetParentsKey && draggedParentsKey === targetParentsKey) {
            peerGroup = state.members.filter((m) => [...(m.parent_ids || [])].sort().join('|') === targetParentsKey);
        } else {
            dragged.generation = Number(target.generation || 1);
            syncDescendantsGeneration(dragged.id);
            if (targetParentsKey) {
                peerGroup = state.members.filter((m) => [...(m.parent_ids || [])].sort().join('|') === targetParentsKey || m.id === dragged.id);
            } else {
                peerGroup = state.members.filter((m) => Number(m.generation || 1) === Number(target.generation || 1) && (m.parent_ids || []).length === 0);
            }
        }

        const ordered = peerGroup
            .filter((m) => m.id !== dragged.id)
            .sort((a, b) => Number(a.birth_order || 1) - Number(b.birth_order || 1));

        const targetIdx = ordered.findIndex((m) => m.id === target.id);
        const insertIdx = targetIdx === -1 ? ordered.length : (position === 'after' ? targetIdx + 1 : targetIdx);
        ordered.splice(insertIdx, 0, dragged);
        ordered.forEach((m, i) => { m.birth_order = i + 1; });

        state.selectedId = dragged.id;
        saveDraft();
        renderAll();
        showToast(`Đã chuyển "${dragged.name}" đứng ${position === 'after' ? 'sau' : 'trước'} "${target.name}".`);
        return true;
    }

    function moveMemberToGeneration(memberId, targetGen) {
        if (!isStudio) return false;
        const m = getMember(memberId);
        if (!m) return false;
        const nextGen = Math.max(1, Math.min(30, Number(targetGen || 1)));
        if (Number(m.generation || 1) === nextGen) return false;

        pushHistory();
        m.generation = nextGen;
        m.parent_ids = (m.parent_ids || []).filter((pid) => {
            const p = getMember(pid);
            return p && Number(p.generation || 1) < nextGen;
        });
        syncDescendantsGeneration(m.id);
        state.selectedId = m.id;
        saveDraft();
        renderAll();
        showToast(`Đã chuyển "${m.name}" sang Đời ${nextGen}.`);
        return true;
    }

    function deleteMember(memberId) {
        if (!isStudio) return;
        if (state.members.length <= 1) {
            showToast('Gia phả cần có ít nhất 1 thành viên.');
            return;
        }
        const m = getMember(memberId);
        if (!m) return;
        if (!window.confirm(`Bạn chắc chắn muốn xóa "${m.name}" khỏi cây gia phả?`)) return;

        pushHistory();
        state.members = state.members.filter((x) => x.id !== memberId);
        state.members.forEach((x) => {
            x.parent_ids = (x.parent_ids || []).filter((id) => id !== memberId);
            x.spouse_ids = (x.spouse_ids || []).filter((id) => id !== memberId);
            x.spouse_relations = (x.spouse_relations || []).filter((r) => r.id !== memberId);
        });
        state.collapsedIds.delete(memberId);
        state.kinshipHighlightIds.delete(memberId);
        if (state.focusRootId === memberId) state.focusRootId = null;
        state.selectedId = state.members[0]?.id || null;
        closeDrawer();
        saveDraft();
        renderAll();
        showToast(`Đã xóa "${m.name}".`);
    }

    // =========================================================================
    // RENDER: HEADER, STATS, TREE CANVAS, RULER, MINIMAP, QUICK BAR, FAN, CHRONICLE
    // =========================================================================
    function applyThemeClass() {
        Array.from(appEl.classList).forEach((c) => {
            if (c.startsWith('mayhen_family_tree_theme_')) appEl.classList.remove(c);
        });
        appEl.classList.add(`mayhen_family_tree_theme_${state.template_style}`);
        document.querySelectorAll('[data-theme-slug]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.themeSlug === state.template_style);
        });
    }

    function updateTransform() {
        if (worldEl) {
            worldEl.style.transform = `translate(${state.panX}px, ${state.panY}px) scale(${state.zoom})`;
        }
        if (zoomLabelEl) {
            zoomLabelEl.textContent = `${Math.round(state.zoom * 100)}%`;
        }
        drawMinimap();
    }

    function updateBranchFilterOptions() {
        if (!stageBranchFilterEl) return;
        const names = new Set();
        (state.settings?.branches || []).forEach((b) => { if (b?.name) names.add(b.name); });
        state.members.forEach((m) => { if (m.clan_branch) names.add(m.clan_branch); });
        const curr = state.branchFilter;
        stageBranchFilterEl.innerHTML = `<option value="">Tất cả Chi / Phái</option>`
            + Array.from(names).map((n) => `<option value="${escapeHtml(n)}" ${n === curr ? 'selected' : ''}>🌿 ${escapeHtml(n)}</option>`).join('');
    }

    function updateHeaderAndAudit() {
        const audit = auditFamilyTree(state.members);
        state.auditData = audit;
        const { stats, issues } = audit;

        if (topTreeNameEl) topTreeNameEl.textContent = state.title || 'Gia Phả Online';
        if (topStatsEl) {
            topStatsEl.textContent = `${stats.total} thành viên • ${stats.generations} đời • ${stats.memorialCount} giỗ ÂL`;
        }
        if (auditBadgeEl) {
            if (issues.length > 0) {
                auditBadgeEl.hidden = false;
                auditBadgeEl.textContent = String(issues.length);
            } else {
                auditBadgeEl.hidden = true;
            }
        }
        if (canvasHeaderEl) {
            const hideForHeritageCrown = appEl.classList.contains('is-heritage-view')
                && state.layout_mode === 'vertical'
                && Boolean(heritageCrownEl);
            const showHeader = state.settings.show_scroll_banner !== false && !hideForHeritageCrown;
            canvasHeaderEl.style.display = showHeader ? '' : 'none';
            if (canvasMottoEl) {
                const motto = (state.settings.scroll_motto || '').trim();
                canvasMottoEl.textContent = motto;
                canvasMottoEl.hidden = !motto;
            }
            if (canvasTitleEl) canvasTitleEl.textContent = state.title || 'Gia Phả Dòng Họ';
            if (canvasSubEl) {
                canvasSubEl.textContent = [
                    `${stats.total} thành viên • ${stats.generations} đời`,
                    state.ancestral_hall || '',
                ].filter(Boolean).join(' • ');
            }
        }
        if (resetFocusBtn) resetFocusBtn.hidden = !state.focusRootId;
        if (clearKinshipBtn) clearKinshipBtn.hidden = state.kinshipHighlightIds.size === 0;
    }

    function updateNodeQuickBar() {
        if (!nodeQuickBarEl) return;
        if (!isStudio || !state.selectedId || !state.layoutData?.positions?.[state.selectedId]) {
            nodeQuickBarEl.hidden = true;
            return;
        }
        const pos = state.layoutData.positions[state.selectedId];
        nodeQuickBarEl.hidden = false;
        nodeQuickBarEl.style.left = `${pos.x + pos.w / 2}px`;
        nodeQuickBarEl.style.top = `${pos.y - 8}px`;
    }

    function applyViewerPosterZoom() {
        if (!viewerPosterStageEl || !viewerPosterViewEl) return;
        const availW = Math.max(300, viewerPosterViewEl.clientWidth - 44);
        const baseW = Math.min(availW, state.viewerPosterNaturalW || 1400);
        viewerPosterStageEl.style.width = `${Math.round(baseW * state.viewerPosterZoom)}px`;
        if (viewerZoomPctEl) {
            viewerZoomPctEl.textContent = `${Math.round(state.viewerPosterZoom * 100)}%`;
        }
    }

    function applyViewerPosterHighlights() {
        if (!viewerPosterStageEl) return;
        const hasKinship = state.kinshipHighlightIds.size > 0;
        const selectedLineage = (!hasKinship && state.selectedId)
            ? computeLineagePathFromRoots(state.members, state.selectedId)
            : { nodeIds: new Set(), edgeKeys: new Set() };
        const hasAutoLineage = !hasKinship && selectedLineage.edgeKeys.size > 0;

        viewerPosterStageEl.querySelectorAll('[data-preview-member-id]').forEach((g) => {
            const mid = g.getAttribute('data-preview-member-id');
            g.classList.toggle('is-viewer-selected', Boolean(mid && mid === state.selectedId));
            g.classList.toggle('is-viewer-highlight', Boolean(hasKinship && mid && state.kinshipHighlightIds.has(mid)));
            g.classList.toggle('is-viewer-ancestor', Boolean(hasAutoLineage && mid && mid !== state.selectedId && selectedLineage.nodeIds.has(mid)));
            g.classList.toggle('is-viewer-dim', Boolean(hasKinship && mid && !state.kinshipHighlightIds.has(mid)));
        });

        viewerPosterStageEl.querySelectorAll('[data-conn-from][data-conn-to]').forEach((el) => {
            const fromId = el.getAttribute('data-conn-from') || '';
            const toId = el.getAttribute('data-conn-to') || '';
            const onKinship = hasKinship && state.kinshipHighlightIds.has(fromId) && state.kinshipHighlightIds.has(toId);
            const onAuto = hasAutoLineage && selectedLineage.edgeKeys.has(`${fromId}->${toId}`);
            const isActiveEdge = onKinship || onAuto;
            const isDimEdge = (hasKinship || hasAutoLineage) && !isActiveEdge;
            el.classList.toggle('is-viewer-conn-active', isActiveEdge);
            el.classList.toggle('is-viewer-conn-dim', isDimEdge);
            if (isActiveEdge && el.parentNode) {
                el.parentNode.appendChild(el);
            }
        });
    }

    function toggleViewerHeritageCards() {
        state.viewerHeritageCards = !state.viewerHeritageCards;
        if (viewerToggleCardsBtn) {
            viewerToggleCardsBtn.classList.toggle('is-active', state.viewerHeritageCards);
            viewerToggleCardsBtn.textContent = state.viewerHeritageCards ? '🎨 Phân Màu Đời' : '⬜ Thẻ Trắng Cổ Điển';
        }
        renderAll();
    }

    function renderTreeCanvas() {
        const isHorizontal = state.layout_mode === 'horizontal';
        const isCompact = state.settings.node_density === 'compact';
        const layout = computeFamilyLayout(state.members, {
            layoutMode: isHorizontal ? 'horizontal' : 'vertical',
            focusRootId: state.focusRootId,
            branchFilter: state.branchFilter,
            collapsedIds: state.collapsedIds,
            compact: isCompact,
        });
        state.layoutData = layout;

        // CHẾ ĐỘ LINK CHIA SẺ CHỈ XEM (TRANH VECTOR HOÀNG GIA — KHÓA KÉO CHUỘT, BẤM TỪNG NGƯỜI XEM CHI TIẾT)
        if (isReadonlyPosterViewer && viewerPosterStageEl) {
            const svgStr = buildPosterSvg(state, layout, {
                layoutMode: isHorizontal ? 'horizontal' : 'vertical',
                heritageArt: true,
                heritageCards: state.viewerHeritageCards,
                showScroll: state.settings.show_scroll_banner !== false,
                showCouplets: state.settings.show_couplets !== false,
                showRuler: state.settings.show_gen_ruler !== false,
                showAvatars: state.settings.show_avatars !== false,
                showSeal: true,
                showLegend: true,
                assets: getLoadedHeritageAssets(),
            });
            const wMatch = svgStr.match(/width="(\d+)"/);
            state.viewerPosterNaturalW = wMatch ? Number(wMatch[1]) : 1400;
            viewerPosterStageEl.innerHTML = svgStr;
            applyViewerPosterZoom();
            applyViewerPosterHighlights();

            viewerPosterStageEl.querySelectorAll('[data-preview-member-id]').forEach((g) => {
                g.addEventListener('click', () => {
                    const mid = g.getAttribute('data-preview-member-id');
                    if (mid && getMember(mid)) {
                        state.selectedId = mid;
                        applyViewerPosterHighlights();
                        openMemberDrawer(mid);
                    }
                });
            });
            return;
        }

        if (!svgEl || !nodesEl) return;

        const { positions, connectors, genBands } = layout;
        const palette = getThemePalette(state.template_style);
        const lineStyle = state.settings.line_style === 'curved' ? 'curved' : 'orthogonal';
        const hasKinship = state.kinshipHighlightIds.size > 0;
        const selectedLineage = (!hasKinship && state.selectedId)
            ? computeLineagePathFromRoots(state.members, state.selectedId)
            : { nodeIds: new Set(), edgeKeys: new Set() };
        const hasAutoLineage = !hasKinship && selectedLineage.edgeKeys.size > 0;

        let minX = Infinity;
        let minY = Infinity;
        let realMaxX = -Infinity;
        let maxX = 1200;
        let maxY = 800;
        Object.values(positions).forEach((p) => {
            minX = Math.min(minX, p.x);
            minY = Math.min(minY, p.y);
            realMaxX = Math.max(realMaxX, p.x + p.w);
            maxX = Math.max(maxX, p.x + p.w + 260);
            maxY = Math.max(maxY, p.y + p.h + 260);
        });

        // 0. Vẽ Đỉnh Cuốn Thư + Song Long Chầu & Liễn Câu Đối Đỏ trên Link Chia Sẻ (Bản Hoàng Gia)
        const isHeritageVertical = appEl.classList.contains('is-heritage-view') && !isHorizontal;
        if (heritageCrownEl) {
            if (isHeritageVertical && isFinite(minX) && isFinite(minY) && isFinite(realMaxX)) {
                const centerX = (minX + realMaxX) / 2;
                const s = state.settings || {};
                const motto = String(s.scroll_motto || 'ẨM THỦY TƯ NGUYÊN').normalize('NFC').trim();
                const titleText = String(state.title || 'Gia Phả Dòng Họ').normalize('NFC').trim();
                const hallText = String(state.ancestral_hall || '').normalize('NFC').trim();
                heritageCrownEl.hidden = false;
                heritageCrownEl.style.left = `${Math.round(centerX - 430)}px`;
                heritageCrownEl.style.top = `${Math.round(minY - 246)}px`;
                heritageCrownEl.innerHTML = `
                    <img class="mayhen_family_tree_crown_dragon is-left" src="${escapeHtml(HERITAGE_ASSET_URLS.dragon)}" alt="" aria-hidden="true">
                    <div class="mayhen_family_tree_crown_scroll">
                        <img class="mayhen_family_tree_crown_scroll_img" src="${escapeHtml(HERITAGE_ASSET_URLS.cuonThu)}" alt="" aria-hidden="true">
                        <div class="mayhen_family_tree_crown_scroll_text">
                            ${motto ? `<span class="mayhen_family_tree_crown_motto">${escapeHtml(motto)}</span>` : ''}
                            <strong class="mayhen_family_tree_crown_title">${escapeHtml(titleText)}</strong>
                            ${hallText ? `<span class="mayhen_family_tree_crown_sub">${escapeHtml(hallText)}</span>` : ''}
                        </div>
                    </div>
                    <img class="mayhen_family_tree_crown_dragon is-right" src="${escapeHtml(HERITAGE_ASSET_URLS.dragon)}" alt="" aria-hidden="true">
                `;
            } else {
                heritageCrownEl.hidden = true;
            }
        }

        if (viewerCoupletLeftEl && viewerCoupletRightEl) {
            const showHeritageCouplets = appEl.classList.contains('is-heritage-view')
                && state.settings.show_couplets !== false;
            const renderVerticalWords = (txt) => String(txt || '')
                .normalize('NFC')
                .trim()
                .split(/\s+/)
                .filter(Boolean)
                .map((w) => `<span>${escapeHtml(w)}</span>`)
                .join('');
            viewerCoupletLeftEl.innerHTML = showHeritageCouplets ? renderVerticalWords(state.settings.couplet_left) : '';
            viewerCoupletRightEl.innerHTML = showHeritageCouplets ? renderVerticalWords(state.settings.couplet_right) : '';
        }

        // 1. Vẽ Thước đo Đời (Generation Ruler)
        if (rulerEl) {
            if (state.settings.show_gen_ruler !== false && genBands.length > 0) {
                const leftAnchor = (isFinite(minX) ? minX : 0) - 148;
                const topAnchor = (isFinite(minY) ? minY : 0) - 56;
                rulerEl.innerHTML = genBands.map((b) => {
                    const stylePos = isHorizontal
                        ? `left:${b.coord}px; top:${topAnchor}px; width:${b.size}px; text-align:center;`
                        : `left:${leftAnchor}px; top:${b.coord + Math.max(0, (b.size - 44) / 2)}px; width:132px;`;
                    const shortName = b.label.replace(/\s*\(Đời \d+\)/, '');
                    return `<div class="mayhen_family_tree_gen_band_tag" style="${stylePos}">
                        <span class="mayhen_family_tree_gen_band_num">${b.gen}</span>
                        <div>
                            <strong>Đời ${b.gen}</strong>
                            <small>${escapeHtml(shortName)} (${b.count})</small>
                        </div>
                    </div>`;
                }).join('');
            } else {
                rulerEl.innerHTML = '';
            }
        }

        // 2. Vẽ dây nối SVG
        svgEl.setAttribute('width', String(Math.max(2400, Math.ceil(maxX + 400))));
        svgEl.setAttribute('height', String(Math.max(1600, Math.ceil(maxY + 400))));

        const svgBaseParts = [];
        const svgActiveParts = [];
        connectors.forEach((c) => {
            let d = '';
            if (c.type === 'spouse') {
                d = `M ${c.x1} ${c.y1} L ${c.x2} ${c.y2}`;
            } else if (lineStyle === 'curved') {
                if (isHorizontal) {
                    const mx = (c.x1 + c.x2) / 2;
                    d = `M ${c.x1} ${c.y1} C ${mx} ${c.y1}, ${mx} ${c.y2}, ${c.x2} ${c.y2}`;
                } else {
                    const my = (c.y1 + c.y2) / 2;
                    d = `M ${c.x1} ${c.y1} C ${c.x1} ${my}, ${c.x2} ${my}, ${c.x2} ${c.y2}`;
                }
            } else if (isHorizontal) {
                const mx = Math.round(c.x1 + (c.x2 - c.x1) * 0.5);
                d = `M ${c.x1} ${c.y1} L ${mx} ${c.y1} L ${mx} ${c.y2} L ${c.x2} ${c.y2}`;
            } else {
                const my = Math.round(c.y1 + (c.y2 - c.y1) * 0.52);
                d = `M ${c.x1} ${c.y1} L ${c.x1} ${my} L ${c.x2} ${my} L ${c.x2} ${c.y2}`;
            }

            const onKinshipEdge = hasKinship
                && state.kinshipHighlightIds.has(c.fromId)
                && state.kinshipHighlightIds.has(c.toId);
            const onSelectedLineageEdge = hasAutoLineage
                && selectedLineage.edgeKeys.has(`${c.fromId}->${c.toId}`);
            const isHighlightedEdge = onKinshipEdge || onSelectedLineageEdge;
            const isDimmedEdge = (hasKinship || hasAutoLineage) && !isHighlightedEdge;
            const targetBucket = isHighlightedEdge ? svgActiveParts : svgBaseParts;

            if (c.type === 'spouse') {
                const isDivorced = c.spouseType === 'ly_hon';
                const isSecondary = c.spouseType === 'ke_that' || c.spouseType === 'thu_that';
                const stroke = onKinshipEdge
                    ? palette.accent
                    : (onSelectedLineageEdge ? palette.primary : (isDivorced ? '#B91C1C' : (isSecondary ? palette.accent : palette.line)));
                const dash = isDivorced ? '4 4' : (isSecondary ? '5 3' : '');
                const opacity = isDimmedEdge ? '0.35' : '1';
                if (onSelectedLineageEdge && !isDivorced) {
                    targetBucket.push(`<path d="${d}" fill="none" stroke="${stroke}" stroke-width="2.6" stroke-opacity="0.28" stroke-linecap="round"/>`);
                    targetBucket.push(`<path class="mayhen_ft_lineage_flow" d="${d}" fill="none" stroke="${stroke}" stroke-width="2.8" stroke-dasharray="8 8" stroke-linecap="round"/>`);
                } else {
                    targetBucket.push(`<path d="${d}" fill="none" stroke="${stroke}" stroke-width="${isHighlightedEdge ? 3.2 : 2}" ${dash ? `stroke-dasharray="${dash}"` : ''} stroke-opacity="${opacity}" stroke-linecap="round"/>`);
                }
                const mx = (c.x1 + c.x2) / 2;
                const my = (c.y1 + c.y2) / 2;
                if (isDivorced) {
                    targetBucket.push(`<line x1="${mx - 5}" y1="${my - 6}" x2="${mx + 5}" y2="${my + 6}" stroke="#B91C1C" stroke-width="2" stroke-opacity="${opacity}"/>`);
                } else {
                    targetBucket.push(`<circle cx="${mx}" cy="${my}" r="${isHighlightedEdge ? 3.6 : 2.8}" fill="${stroke}" fill-opacity="${opacity}"/>`);
                }
            } else {
                const isAdopted = c.childRelation === 'nuoi';
                const stroke = onKinshipEdge
                    ? palette.accent
                    : (onSelectedLineageEdge ? palette.primary : (isAdopted ? palette.accent : palette.line));
                const opacity = isDimmedEdge ? '0.32' : '1';
                if (onSelectedLineageEdge) {
                    targetBucket.push(`<path d="${d}" fill="none" stroke="${stroke}" stroke-width="2.6" stroke-opacity="0.24" stroke-linecap="round" stroke-linejoin="round"/>`);
                    targetBucket.push(`<path class="mayhen_ft_lineage_flow" d="${d}" fill="none" stroke="${stroke}" stroke-width="2.8" stroke-dasharray="9 9" stroke-linecap="round" stroke-linejoin="round"/>`);
                    targetBucket.push(`<circle class="mayhen_ft_lineage_pulse" r="3.4" fill="${stroke}"><animateMotion dur="1.7s" repeatCount="indefinite" path="${d}"/></circle>`);
                } else {
                    targetBucket.push(`<path d="${d}" fill="none" stroke="${stroke}" stroke-width="${isHighlightedEdge ? 3.2 : 1.8}" ${isAdopted ? 'stroke-dasharray="6 4"' : ''} stroke-opacity="${opacity}" stroke-linecap="round" stroke-linejoin="round"/>`);
                }
            }
        });
        svgEl.innerHTML = svgBaseParts.concat(svgActiveParts).join('');

        // 3. Vẽ thẻ Thành viên
        const frag = document.createDocumentFragment();
        const showAvatars = state.settings.show_avatars !== false;
        const showDates = state.settings.show_dates !== false;
        const showAnniv = state.settings.show_anniversary !== false;
        const showTitles = state.settings.show_titles !== false;
        const showBranches = state.settings.show_branches !== false;

        Object.values(positions).forEach((pos) => {
            const m = pos.member;
            const card = document.createElement('div');
            const classes = ['mayhen_family_tree_node'];
            if (isCompact) classes.push('is-compact');
            if (m.id === state.selectedId) classes.push('is-selected');
            if (m.is_alive === false) classes.push('is-deceased');
            if (m.child_relation === 'nuoi' || m.lineage_type === 'con_nuoi') classes.push('is-adopted');
            if (hasKinship) {
                classes.push(state.kinshipHighlightIds.has(m.id) ? 'is-kinship-highlight' : 'is-kinship-dim');
            } else if (hasAutoLineage && selectedLineage.nodeIds.has(m.id) && m.id !== state.selectedId) {
                classes.push('is-lineage-ancestor');
            }
            card.className = classes.join(' ');
            card.dataset.memberId = m.id;
            card.dataset.gen = String(Math.min(6, Math.max(1, Number(m.generation || 1))));
            card.style.left = `${pos.x}px`;
            card.style.top = `${pos.y}px`;
            card.style.width = `${pos.w}px`;

            const branchColor = getBranchColor(m.clan_branch);
            const branchBarHtml = showBranches && m.clan_branch
                ? `<span class="mayhen_family_tree_node_branch_bar" style="background:${escapeHtml(branchColor || palette.primary)};" title="${escapeHtml(m.clan_branch)}"></span>`
                : '';

            let spouseTagHtml = '';
            if (!pos.isPrimary && pos.spouseRoleType) {
                const shortSpouseMap = {
                    chinh_that: 'Chính thất',
                    ke_that: 'Kế thất',
                    thu_that: 'Thứ thất',
                    chong: 'Phu quân',
                    tai_hon: 'Tái hôn',
                    ly_hon: 'Ly hôn',
                };
                const label = shortSpouseMap[pos.spouseRoleType] || '';
                if (label) {
                    spouseTagHtml = `<span class="mayhen_family_tree_spouse_tag ${pos.spouseRoleType === 'ly_hon' ? 'is-divorced' : ''}">${escapeHtml(label)}</span>`;
                }
            }

            const avatarHtml = showAvatars
                ? `<div class="mayhen_family_tree_avatar ${m.gender === 'F' ? 'is-female' : ''}">
                        ${m.avatar_url ? `<img src="${escapeHtml(m.avatar_url)}" alt="${escapeHtml(m.name)}" loading="lazy">` : escapeHtml(getInitial(m.name))}
                   </div>`
                : '';

            const roleText = showTitles ? getMemberDisplayRole(m) : '';
            const ageObj = computeAgeAndLongevity(m);
            let dateStr = '';
            if (showDates) {
                const b = m.birth_solar || '?';
                const d = m.is_alive === false ? (m.death_solar || '?') : 'Nay';
                if (m.is_alive === false && showAnniv && m.death_anniversary) {
                    dateStr = `Giỗ ${m.death_anniversary}`;
                } else if (m.is_alive === false && ageObj.age) {
                    dateStr = `${b}–${d} (${ageObj.age}t)`;
                } else {
                    dateStr = `${b} – ${d}`;
                }
            }

            const collapseBtnHtml = pos.isPrimary && pos.hasChildren
                ? `<button type="button" class="mayhen_family_tree_collapse_btn ${pos.isCollapsed ? 'is-collapsed' : ''}" data-collapse-id="${escapeHtml(m.id)}" title="${pos.isCollapsed ? 'Mở rộng nhánh con' : 'Thu gọn nhánh con'}">${pos.isCollapsed ? `+${pos.hiddenDescendantsCount}` : '−'}</button>`
                : '';

            card.innerHTML = `
                ${branchBarHtml}
                ${spouseTagHtml}
                <div class="mayhen_family_tree_node_top">
                    ${avatarHtml}
                    <div class="mayhen_family_tree_node_meta">
                        <div class="mayhen_family_tree_node_name" title="${escapeHtml(m.name)}">${escapeHtml(m.name)}</div>
                        ${roleText ? `<div class="mayhen_family_tree_node_other" title="${escapeHtml(roleText)}">${escapeHtml(roleText)}</div>` : ''}
                    </div>
                </div>
                <div class="mayhen_family_tree_node_badges">
                    <span class="mayhen_family_tree_gen_pill">Đời ${m.generation || 1}</span>
                    <span>${escapeHtml(dateStr)}</span>
                </div>
                ${collapseBtnHtml}
            `;

            frag.appendChild(card);
        });

        nodesEl.innerHTML = '';
        nodesEl.appendChild(frag);
        updateNodeQuickBar();
        updateTransform();
    }

    function drawMinimap() {
        if (!minimapCanvas || !state.layoutData?.positions) return;
        const ctx = minimapCanvas.getContext('2d');
        const cw = minimapCanvas.width;
        const ch = minimapCanvas.height;
        ctx.clearRect(0, 0, cw, ch);

        const items = Object.values(state.layoutData.positions);
        if (items.length === 0) return;

        let minX = Infinity;
        let minY = Infinity;
        let maxX = -Infinity;
        let maxY = -Infinity;
        items.forEach((p) => {
            minX = Math.min(minX, p.x);
            minY = Math.min(minY, p.y);
            maxX = Math.max(maxX, p.x + p.w);
            maxY = Math.max(maxY, p.y + p.h);
        });
        const pad = 40;
        const bw = Math.max(100, (maxX - minX) + pad * 2);
        const bh = Math.max(100, (maxY - minY) + pad * 2);
        const scale = Math.min((cw - 8) / bw, (ch - 8) / bh);
        const ox = (cw - bw * scale) / 2 - (minX - pad) * scale;
        const oy = (ch - bh * scale) / 2 - (minY - pad) * scale;

        minimapCanvas._mapTransform = { scale, ox, oy };

        const palette = getThemePalette(state.template_style);
        ctx.fillStyle = palette.bg;
        ctx.fillRect(0, 0, cw, ch);

        items.forEach((p) => {
            const x = p.x * scale + ox;
            const y = p.y * scale + oy;
            const w = Math.max(3, p.w * scale);
            const h = Math.max(2, p.h * scale);
            ctx.fillStyle = p.member.id === state.selectedId ? palette.primary : palette.accent;
            ctx.fillRect(x, y, w, h);
        });

        // Vẽ khung viewport hiện tại
        if (viewportEl) {
            const vw = viewportEl.clientWidth;
            const vh = viewportEl.clientHeight;
            const vx = (-state.panX / state.zoom) * scale + ox;
            const vy = (-state.panY / state.zoom) * scale + oy;
            const vrw = (vw / state.zoom) * scale;
            const vrh = (vh / state.zoom) * scale;
            ctx.strokeStyle = palette.primary;
            ctx.lineWidth = 1.4;
            ctx.strokeRect(vx, vy, vrw, vrh);
        }
    }

    function renderFanChartView() {
        if (!fanStageEl) return;
        if (fanRootSelectEl) {
            const currentRoot = state.fanRootId && getMember(state.fanRootId)
                ? state.fanRootId
                : (state.members.find((m) => Number(m.generation || 1) === 1)?.id || state.members[0]?.id || '');
            state.fanRootId = currentRoot;
            fanRootSelectEl.innerHTML = state.members
                .slice()
                .sort((a, b) => Number(a.generation || 1) - Number(b.generation || 1))
                .map((m) => `<option value="${escapeHtml(m.id)}" ${m.id === currentRoot ? 'selected' : ''}>Đời ${m.generation || 1} — ${escapeHtml(m.name)}</option>`)
                .join('');
        }
        const svgStr = buildFanChartSvg(state, state.fanRootId, {
            maxDepth: state.fanDepth,
            spanDeg: state.fanSpan,
            heritageArt: isReadonlyPosterViewer ? true : state.fanHeritage,
            heritageCards: isReadonlyPosterViewer ? state.viewerHeritageCards : state.fanHeritage,
            showScroll: state.settings.show_scroll_banner !== false,
            showCouplets: state.settings.show_couplets !== false,
            showSeal: true,
        });
        fanStageEl.innerHTML = svgStr;
        fanStageEl.querySelectorAll('[data-fan-member-id]').forEach((g) => {
            g.addEventListener('click', () => {
                const mid = g.getAttribute('data-fan-member-id');
                if (mid && getMember(mid)) {
                    state.selectedId = mid;
                    openMemberDrawer(mid);
                }
            });
        });
    }

    function renderChronicleView() {
        if (!chronicleEl) return;
        const map = new Map(state.members.map((m) => [m.id, m]));
        const byGen = new Map();
        state.members.forEach((m) => {
            const g = Math.max(1, Number(m.generation || 1));
            if (!byGen.has(g)) byGen.set(g, []);
            byGen.get(g).push(m);
        });
        const sortedGens = Array.from(byGen.keys()).sort((a, b) => a - b);
        const s = state.settings || {};
        const isParchment = state.chronicleStyle === 'parchment';

        chronicleEl.classList.toggle('is-parchment-bg', isParchment);

        const cornerSvg = '<svg class="mayhen_family_tree_book_corner %POS%" viewBox="0 0 56 56" fill="none" stroke="#E0BC64" stroke-width="1.8" aria-hidden="true"><path d="M4 52V4H52M12 42V12H42M20 32V20H32M4 26H20M26 4V20"/></svg>';

        const gensHtml = sortedGens.map((g) => {
            const list = byGen.get(g).slice().sort((a, b) => Number(a.birth_order || 1) - Number(b.birth_order || 1));
            return `
                <section class="mayhen_family_tree_book_section">
                    <h3>${escapeHtml(getClassicalGenLabel(g))} <span>(${list.length} thành viên)</span></h3>
                    <div class="mayhen_family_tree_book_members_grid">
                        ${list.map((m) => {
                            const ageObj = computeAgeAndLongevity(m);
                            const spouses = (m.spouse_ids || []).map((sid) => {
                                const sp = map.get(sid);
                                if (!sp) return '';
                                return `${sp.name} (${SPOUSE_TYPE_LABELS[getSpouseRelationType(m, sid)] || 'Hôn phối'})`;
                            }).filter(Boolean).join('; ');
                            const parents = (m.parent_ids || []).map((pid) => map.get(pid)?.name).filter(Boolean).join(' & ');
                            const classicalNames = [
                                m.courtesy_name ? `Tự: ${m.courtesy_name}` : '',
                                m.pseudonym ? `Hiệu: ${m.pseudonym}` : '',
                                m.posthumous_name ? `Thụy: ${m.posthumous_name}` : '',
                            ].filter(Boolean).join(' • ');

                            return `
                                <div class="mayhen_family_tree_book_member_card" data-chronicle-member-id="${escapeHtml(m.id)}">
                                    <div class="mayhen_family_tree_avatar ${m.gender === 'F' ? 'is-female' : ''}" style="width:40px; height:40px; font-size:14px;">
                                        ${m.avatar_url ? `<img src="${escapeHtml(m.avatar_url)}" alt="${escapeHtml(m.name)}" loading="lazy">` : escapeHtml(getInitial(m.name))}
                                    </div>
                                    <div class="mayhen_family_tree_book_member_body">
                                        <div class="mayhen_family_tree_book_member_top">
                                            <div>
                                                <span class="mayhen_family_tree_book_member_name">${escapeHtml(m.name)}</span>
                                                ${m.title_role && TITLE_ROLE_LABELS[m.title_role] ? `<span class="mayhen_family_tree_book_pill">${escapeHtml(TITLE_ROLE_LABELS[m.title_role])}</span>` : ''}
                                                ${m.clan_branch ? `<span class="mayhen_family_tree_book_pill">${escapeHtml(m.clan_branch)}</span>` : ''}
                                            </div>
                                            <span class="mayhen_family_tree_book_life">
                                                ${escapeHtml(m.birth_solar || '?')} – ${m.is_alive === false ? escapeHtml(m.death_solar || '?') : 'Nay'}
                                                ${ageObj.label ? ` • ${escapeHtml(ageObj.label)}` : ''}
                                            </span>
                                        </div>
                                        ${classicalNames ? `<div class="mayhen_family_tree_book_classical">${escapeHtml(classicalNames)}</div>` : ''}
                                        <div class="mayhen_family_tree_book_meta">
                                            ${parents ? `<span><strong>Cha/Mẹ:</strong> ${escapeHtml(parents)} • </span>` : ''}
                                            ${spouses ? `<span><strong>Hôn phối:</strong> ${escapeHtml(spouses)} • </span>` : ''}
                                            ${m.death_anniversary ? `<span><strong>Giỗ ÂL:</strong> ${escapeHtml(m.death_anniversary)} • </span>` : ''}
                                            ${m.burial_place ? `<span><strong>An táng:</strong> ${escapeHtml(m.burial_place)} • </span>` : ''}
                                            ${m.occupation ? `<span><strong>Nghề nghiệp:</strong> ${escapeHtml(m.occupation)}</span>` : ''}
                                        </div>
                                        ${m.bio ? `<p class="mayhen_family_tree_book_bio">${escapeHtml(m.bio)}</p>` : ''}
                                    </div>
                                </div>`;
                        }).join('')}
                    </div>
                </section>`;
        }).join('');

        chronicleEl.innerHTML = `
            <article class="mayhen_family_tree_book_sheet ${isParchment ? 'is-parchment' : ''}">
                <div class="mayhen_family_tree_book_frame"></div>
                ${cornerSvg.replace('%POS%', 'is-tl')}
                ${cornerSvg.replace('%POS%', 'is-tr')}
                ${cornerSvg.replace('%POS%', 'is-bl')}
                ${cornerSvg.replace('%POS%', 'is-br')}

                <div class="mayhen_family_tree_book_inner">
                    <header class="mayhen_family_tree_book_hero">
                        ${s.scroll_motto ? `<div class="mayhen_family_tree_book_plaque">${escapeHtml(s.scroll_motto)}</div>` : ''}
                        <div class="mayhen_family_tree_book_callig">Phả Ký Dòng Họ</div>
                        <h2>${escapeHtml(state.title)}</h2>
                        <p class="mayhen_family_tree_book_hall">
                            ${escapeHtml(state.ancestral_hall || 'Từ đường dòng họ')}
                            ${s.ancestral_hall_map ? ` • <a href="${escapeHtml(s.ancestral_hall_map)}" target="_blank" rel="noopener noreferrer">📍 Chỉ đường Google Maps</a>` : ''}
                        </p>

                        <div class="mayhen_family_tree_book_actions">
                            <button type="button" class="mayhen_family_tree_book_btn is-gold" id="mayhenFtChroniclePrintBook">🖨 In Cuốn Gia Phả A4 Cổ Điển</button>
                            <button type="button" class="mayhen_family_tree_book_btn" id="mayhenFtChronicleOpenMemorial">🕯️ Lịch Giỗ 12 Tháng</button>
                            <button type="button" class="mayhen_family_tree_book_btn" id="mayhenFtChronicleToggleTheme">
                                ${isParchment ? '🏮 Nền Sơn Son Rồng Vàng' : '📜 Chuyển Nền Giấy Dó Sáng'}
                            </button>
                        </div>

                        ${(s.couplet_left || s.couplet_right) ? `
                            <div class="mayhen_family_tree_book_couplets">
                                <div class="mayhen_family_tree_book_couplet">${escapeHtml(s.couplet_left || '')}</div>
                                <div class="mayhen_family_tree_book_couplet">${escapeHtml(s.couplet_right || '')}</div>
                            </div>` : ''}

                        <div class="mayhen_family_tree_book_seal">GIA<br>PHẢ</div>
                    </header>

                    <section class="mayhen_family_tree_book_section">
                        <h3>Lời Nói Đầu &amp; Phả Ký</h3>
                        <p class="mayhen_family_tree_book_prose">${escapeHtml(state.intro_chronicle || 'Chưa cập nhật phả ký.')}</p>
                    </section>

                    <section class="mayhen_family_tree_book_section">
                        <h3>Tộc Ước &amp; Gia Huấn</h3>
                        <p class="mayhen_family_tree_book_prose">${escapeHtml(state.clan_rules || 'Chưa cập nhật tộc ước.')}</p>
                    </section>

                    ${gensHtml}
                </div>
            </article>
        `;

        chronicleEl.querySelector('#mayhenFtChroniclePrintBook')?.addEventListener('click', () => {
            if (!openPrintBookWindow(state)) showToast('Vui lòng cho phép mở cửa sổ bật lên (pop-up) để in Sách A4.');
        });
        chronicleEl.querySelector('#mayhenFtChronicleOpenMemorial')?.addEventListener('click', openAnniversaryModal);
        chronicleEl.querySelector('#mayhenFtChronicleToggleTheme')?.addEventListener('click', () => {
            state.chronicleStyle = state.chronicleStyle === 'parchment' ? 'imperial' : 'parchment';
            renderChronicleView();
        });
        chronicleEl.querySelectorAll('[data-chronicle-member-id]').forEach((el) => {
            el.addEventListener('click', () => {
                const mid = el.getAttribute('data-chronicle-member-id');
                if (mid) {
                    state.selectedId = mid;
                    openMemberDrawer(mid);
                }
            });
        });
    }

    function renderSidebarMemberList() {
        if (!sidebarListEl) return;
        const selected = getMember(state.selectedId) || state.members[0] || null;
        if (selectedMemberNameEl) {
            selectedMemberNameEl.textContent = selected ? `${selected.name} (Đời ${selected.generation || 1})` : 'Chưa chọn';
        }

        const qNorm = normalizeViSearch(sidebarSearchQuery);
        const filtered = state.members.filter((m) => {
            if (!qNorm) return true;
            const hay = normalizeViSearch(`${m.name} ${m.courtesy_name} ${m.pseudonym} ${m.clan_branch} ${m.occupation}`);
            return hay.includes(qNorm);
        });

        const byGen = new Map();
        filtered.forEach((m) => {
            const g = Math.max(1, Number(m.generation || 1));
            if (!byGen.has(g)) byGen.set(g, []);
            byGen.get(g).push(m);
        });
        const sortedGens = Array.from(byGen.keys()).sort((a, b) => a - b);

        if (sidebarStatsEl) {
            sidebarStatsEl.textContent = `${state.members.length} người • ${Math.max(1, sortedGens.length)} đời`;
        }

        if (sortedGens.length === 0) {
            sidebarListEl.innerHTML = `<div class="mayhen_family_tree_member_empty">Không tìm thấy thành viên nào khớp từ khóa.</div>`;
            return;
        }

        const map = new Map(state.members.map((m) => [m.id, m]));
        sidebarListEl.innerHTML = sortedGens.map((g) => {
            const items = byGen.get(g).slice().sort((a, b) => Number(a.birth_order || 1) - Number(b.birth_order || 1));
            const rows = items.map((m) => {
                const pNames = (m.parent_ids || []).map((pid) => map.get(pid)?.name).filter(Boolean);
                const spCount = (m.spouse_ids || []).length;
                const relLine = [
                    m.clan_branch || '',
                    pNames.length ? `Con: ${pNames[0]}` : '',
                    spCount > 0 ? `${spCount} hôn phối` : '',
                ].filter(Boolean).join(' • ') || getMemberDisplayRole(m);

                return `
                    <div class="mayhen_family_tree_member_card ${m.id === state.selectedId ? 'is-selected' : ''}"
                         draggable="true"
                         data-sidebar-member-id="${escapeHtml(m.id)}">
                        <span class="mayhen_family_tree_member_drag_handle" title="Kéo để sắp xếp hoặc gán làm Con">⠿</span>
                        <span class="mayhen_family_tree_member_dot ${m.gender === 'F' ? 'is-female' : ''} ${m.is_alive === false ? 'is-deceased' : ''}">${escapeHtml(getInitial(m.name))}</span>
                        <div class="mayhen_family_tree_member_info">
                            <div class="mayhen_family_tree_member_name_row">
                                <span class="mayhen_family_tree_member_name">${escapeHtml(m.name)}</span>
                                <span class="mayhen_family_tree_member_order">#${m.birth_order || 1}</span>
                            </div>
                            <div class="mayhen_family_tree_member_rel">${escapeHtml(relLine)}</div>
                        </div>
                        <div class="mayhen_family_tree_member_actions">
                            <button type="button" class="mayhen_family_tree_member_icon_btn" data-quick-child="${escapeHtml(m.id)}" title="Thêm con">+</button>
                            <button type="button" class="mayhen_family_tree_member_icon_btn" data-quick-edit="${escapeHtml(m.id)}" title="Sửa hồ sơ">✎</button>
                        </div>
                    </div>`;
            }).join('');

            return `
                <div class="mayhen_family_tree_gen_group" data-gen-drop="${g}">
                    <div class="mayhen_family_tree_gen_group_head">
                        <span class="mayhen_family_tree_gen_group_title">Đời ${g}</span>
                        <span class="mayhen_family_tree_gen_group_count">${items.length} người</span>
                    </div>
                    <div class="mayhen_family_tree_gen_group_list">${rows}</div>
                </div>`;
        }).join('') + `<div class="mayhen_family_tree_new_gen_dropzone" data-gen-drop="${(sortedGens[sortedGens.length - 1] || 1) + 1}">+ Thả thành viên vào đây để chuyển sang Đời ${(sortedGens[sortedGens.length - 1] || 1) + 1}</div>`;

        bindSidebarListInteractions();
    }

    function bindSidebarListInteractions() {
        if (!sidebarListEl) return;

        sidebarListEl.querySelectorAll('[data-sidebar-member-id]').forEach((card) => {
            const mid = card.dataset.sidebarMemberId;
            card.addEventListener('click', (e) => {
                if (e.target.closest('button')) return;
                state.selectedId = mid;
                renderTreeCanvas();
                renderSidebarMemberList();
                focusMemberOnCanvas(mid);
                if (window.innerWidth <= 991) closeMobileSidebar();
            });

            card.addEventListener('dragstart', (e) => {
                dragSidebarMemberId = mid;
                card.classList.add('is-dragging');
                e.dataTransfer?.setData('text/plain', mid);
            });
            card.addEventListener('dragend', () => {
                dragSidebarMemberId = null;
                sidebarListEl.querySelectorAll('.is-dragging,.is-drop-before,.is-drop-after,.is-drop-as-child,.is-drag-over').forEach((el) => {
                    el.classList.remove('is-dragging', 'is-drop-before', 'is-drop-after', 'is-drop-as-child', 'is-drag-over');
                });
            });
            card.addEventListener('dragover', (e) => {
                if (!dragSidebarMemberId || dragSidebarMemberId === mid) return;
                e.preventDefault();
                const rect = card.getBoundingClientRect();
                const ratio = (e.clientY - rect.top) / Math.max(1, rect.height);
                card.classList.remove('is-drop-before', 'is-drop-after', 'is-drop-as-child');
                if (ratio < 0.28) card.classList.add('is-drop-before');
                else if (ratio > 0.72) card.classList.add('is-drop-after');
                else card.classList.add('is-drop-as-child');
            });
            card.addEventListener('dragleave', () => {
                card.classList.remove('is-drop-before', 'is-drop-after', 'is-drop-as-child');
            });
            card.addEventListener('drop', (e) => {
                if (!dragSidebarMemberId || dragSidebarMemberId === mid) return;
                e.preventDefault();
                e.stopPropagation();
                const rect = card.getBoundingClientRect();
                const ratio = (e.clientY - rect.top) / Math.max(1, rect.height);
                const sourceId = dragSidebarMemberId;
                dragSidebarMemberId = null;
                if (ratio < 0.28) reorderMemberRelativeTo(sourceId, mid, 'before');
                else if (ratio > 0.72) reorderMemberRelativeTo(sourceId, mid, 'after');
                else assignMemberAsChildOf(sourceId, mid);
            });
        });

        sidebarListEl.querySelectorAll('[data-gen-drop]').forEach((zone) => {
            const targetGen = Number(zone.dataset.genDrop || 1);
            zone.addEventListener('dragover', (e) => {
                if (!dragSidebarMemberId) return;
                e.preventDefault();
                zone.classList.add('is-drag-over');
            });
            zone.addEventListener('dragleave', () => zone.classList.remove('is-drag-over'));
            zone.addEventListener('drop', (e) => {
                if (!dragSidebarMemberId) return;
                e.preventDefault();
                const sourceId = dragSidebarMemberId;
                dragSidebarMemberId = null;
                zone.classList.remove('is-drag-over');
                moveMemberToGeneration(sourceId, targetGen);
            });
        });

        sidebarListEl.querySelectorAll('[data-quick-child]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                addRelative(btn.dataset.quickChild, 'child');
            });
        });
        sidebarListEl.querySelectorAll('[data-quick-edit]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                state.selectedId = btn.dataset.quickEdit;
                openMemberDrawer(btn.dataset.quickEdit);
                if (window.innerWidth <= 991) closeMobileSidebar();
            });
        });
    }

    function renderBranchesEditor() {
        const box = document.getElementById('mayhenFtBranchesEditor');
        if (!box) return;
        const list = state.settings?.branches || [];
        box.innerHTML = list.map((b, idx) => `
            <div class="mayhen_family_tree_branch_row">
                <input type="color" class="mayhen_family_tree_branch_color" data-br-color="${idx}" value="${escapeHtml(b.color || '#85182A')}">
                <input type="text" class="mayhen_family_tree_input" data-br-name="${idx}" value="${escapeHtml(b.name || '')}">
                <button type="button" class="mayhen_family_tree_member_icon_btn" data-br-del="${idx}" title="Xóa chi">✕</button>
            </div>`).join('');

        box.querySelectorAll('[data-br-color]').forEach((inp) => {
            inp.addEventListener('input', () => {
                const i = Number(inp.dataset.brColor);
                if (state.settings.branches[i]) {
                    state.settings.branches[i].color = inp.value;
                    saveDraft();
                    renderTreeCanvas();
                }
            });
        });
        box.querySelectorAll('[data-br-name]').forEach((inp) => {
            inp.addEventListener('change', () => {
                const i = Number(inp.dataset.brName);
                const val = inp.value.trim();
                if (state.settings.branches[i] && val) {
                    pushHistory();
                    state.settings.branches[i].name = val;
                    saveDraft();
                    updateBranchFilterOptions();
                    renderTreeCanvas();
                }
            });
        });
        box.querySelectorAll('[data-br-del]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const i = Number(btn.dataset.brDel);
                if (state.settings.branches.length <= 1) {
                    showToast('Cần giữ ít nhất 1 Chi / Phái.');
                    return;
                }
                pushHistory();
                state.settings.branches.splice(i, 1);
                saveDraft();
                renderBranchesEditor();
                updateBranchFilterOptions();
                renderTreeCanvas();
            });
        });
    }

    function setLayoutMode(nextMode) {
        state.layout_mode = ['vertical', 'horizontal', 'fan', 'chronicle'].includes(nextMode) ? nextMode : 'vertical';
        const isTree = state.layout_mode === 'vertical' || state.layout_mode === 'horizontal';
        document.querySelectorAll('[data-layout-btn]').forEach((b) => {
            const match = isReadonlyPosterViewer && b.dataset.layoutBtn === 'vertical'
                ? isTree
                : b.dataset.layoutBtn === state.layout_mode;
            b.classList.toggle('is-active', match);
        });

        if (viewportEl) viewportEl.style.display = isTree ? '' : 'none';
        if (viewerPosterViewEl) viewerPosterViewEl.style.display = isTree ? '' : 'none';
        if (viewerZoomGroupEl) viewerZoomGroupEl.style.display = isTree ? '' : 'none';
        if (viewerToggleCardsBtn) viewerToggleCardsBtn.style.display = state.layout_mode === 'chronicle' ? 'none' : '';
        if (fanViewEl) fanViewEl.classList.toggle('is-active', state.layout_mode === 'fan');
        if (chronicleEl) chronicleEl.classList.toggle('is-active', state.layout_mode === 'chronicle');

        renderAll();
        if (isTree) fitTreeToViewport();
    }

    function fitTreeToViewport() {
        if (isReadonlyPosterViewer) {
            state.viewerPosterZoom = 1;
            applyViewerPosterZoom();
            return;
        }
        if (!viewportEl || !state.layoutData?.positions) return;
        const items = Object.values(state.layoutData.positions);
        if (items.length === 0) return;

        let minX = Infinity;
        let minY = Infinity;
        let maxX = -Infinity;
        let maxY = -Infinity;
        items.forEach((p) => {
            minX = Math.min(minX, p.x);
            minY = Math.min(minY, p.y);
            maxX = Math.max(maxX, p.x + p.w);
            maxY = Math.max(maxY, p.y + p.h);
        });

        const includeCrown = appEl.classList.contains('is-heritage-view')
            && state.layout_mode === 'vertical'
            && heritageCrownEl
            && !heritageCrownEl.hidden;

        if (includeCrown) {
            const cx = (minX + maxX) / 2;
            minY -= 252;
            minX = Math.min(minX, cx - 440);
            maxX = Math.max(maxX, cx + 440);
        }

        const rulerOffset = (state.settings.show_gen_ruler !== false && state.layout_mode === 'vertical') ? 136 : 20;
        const coupletPad = (appEl.classList.contains('is-heritage-view') && window.innerWidth > 1080) ? 140 : 44;
        const treeW = Math.max(260, (maxX - minX) + rulerOffset + 80);
        const treeH = Math.max(220, (maxY - minY) + (includeCrown ? 84 : 140));
        const vw = viewportEl.clientWidth || 960;
        const vh = viewportEl.clientHeight || 620;

        const scaleX = (vw - coupletPad) / treeW;
        const scaleY = (vh - (includeCrown ? 62 : 108)) / treeH;
        state.zoom = Math.max(0.24, Math.min(1.06, Math.min(scaleX, scaleY)));
        state.panX = Math.round((vw - (maxX - minX) * state.zoom) / 2 - minX * state.zoom + (rulerOffset > 40 ? 34 * state.zoom : 0));
        state.panY = Math.round(Math.max(includeCrown ? 28 : 76, (vh - (maxY - minY) * state.zoom) / 2) - minY * state.zoom);
        updateTransform();
    }

    function focusMemberOnCanvas(memberId) {
        if (isReadonlyPosterViewer) {
            if (state.layout_mode !== 'vertical' && state.layout_mode !== 'horizontal') {
                setLayoutMode('vertical');
            }
            applyViewerPosterHighlights();
            const targetNode = viewerPosterStageEl?.querySelector(`[data-preview-member-id="${CSS.escape(String(memberId))}"]`);
            if (targetNode && typeof targetNode.scrollIntoView === 'function') {
                targetNode.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
            }
            return;
        }
        if (!viewportEl || !state.layoutData?.positions?.[memberId]) return;
        if (state.layout_mode !== 'vertical' && state.layout_mode !== 'horizontal') {
            setLayoutMode('vertical');
        }
        const pos = state.layoutData.positions[memberId];
        const vw = viewportEl.clientWidth || 900;
        const vh = viewportEl.clientHeight || 600;
        state.zoom = Math.max(0.75, Math.min(1.05, state.zoom));
        state.panX = Math.round(vw / 2 - (pos.x + pos.w / 2) * state.zoom);
        state.panY = Math.round(vh / 2 - (pos.y + pos.h / 2) * state.zoom);
        updateTransform();
    }

    function renderAll() {
        updateHeaderAndAudit();
        updateBranchFilterOptions();
        renderSidebarMemberList();
        renderBranchesEditor();
        if (state.layout_mode === 'fan') {
            renderFanChartView();
        } else if (state.layout_mode === 'chronicle') {
            renderChronicleView();
        } else {
            renderTreeCanvas();
        }
    }

    // =========================================================================
    // PAN, WHEEL ZOOM, 2-FINGER PINCH-ZOOM & CANVAS NODE DRAG-AND-DROP (4 VÙNG)
    // =========================================================================
    function bindCanvasPointerInteractions() {
        if (!viewportEl) return;

        const activePointers = new Map();
        let isPanning = false;
        let panStartX = 0;
        let panStartY = 0;
        let panOriginX = 0;
        let panOriginY = 0;
        let pinchStartDist = 0;
        let pinchStartZoom = 1;
        let pinchMidX = 0;
        let pinchMidY = 0;

        // Trạng thái kéo thả thẻ trực tiếp trên sân khấu
        let dragState = null;
        let dragBadgeEl = null;

        function ensureDragBadge() {
            if (!dragBadgeEl) {
                dragBadgeEl = document.createElement('div');
                dragBadgeEl.className = 'mayhen_family_tree_canvas_drag_badge';
                document.body.appendChild(dragBadgeEl);
            }
            return dragBadgeEl;
        }

        function clearDragVisuals() {
            nodesEl.querySelectorAll('.is-canvas-dragging,.is-canvas-drop-child,.is-canvas-drop-spouse,.is-canvas-drop-before,.is-canvas-drop-after')
                .forEach((el) => el.classList.remove('is-canvas-dragging', 'is-canvas-drop-child', 'is-canvas-drop-spouse', 'is-canvas-drop-before', 'is-canvas-drop-after'));
            if (dragBadgeEl) {
                dragBadgeEl.remove();
                dragBadgeEl = null;
            }
        }

        function computeCanvasDropIntent(clientX, clientY, draggedId, shiftKey) {
            const nodeEls = Array.from(nodesEl.querySelectorAll('.mayhen_family_tree_node'));
            const isHorizontal = state.layout_mode === 'horizontal';
            const draggedM = getMember(draggedId);

            for (const el of nodeEls) {
                const tid = el.dataset.memberId;
                if (!tid || tid === draggedId) continue;
                const rect = el.getBoundingClientRect();
                if (clientX >= rect.left - 8 && clientX <= rect.right + 8 && clientY >= rect.top - 8 && clientY <= rect.bottom + 8) {
                    const relX = (clientX - rect.left) / Math.max(1, rect.width);
                    const relY = (clientY - rect.top) / Math.max(1, rect.height);
                    const targetM = getMember(tid);

                    // Góc trên-phải hoặc giữ Shift -> Gán Hôn Phối
                    if (shiftKey || (relX > 0.68 && relY < 0.42)) {
                        const alreadySpouse = (draggedM?.spouse_ids || []).includes(tid);
                        const isDirectBlood = (draggedM?.parent_ids || []).includes(tid) || (targetM?.parent_ids || []).includes(draggedId);
                        if (alreadySpouse) {
                            return { kind: 'invalid', targetEl: el, label: `↩ Đã là hôn phối với ${targetM?.name || ''} — thả để về chỗ cũ` };
                        }
                        if (isDirectBlood) {
                            return { kind: 'invalid', targetEl: el, label: '⛔ Không thể nối hôn phối cha/mẹ – con ruột' };
                        }
                        return { kind: 'spouse', targetId: tid, targetEl: el, label: `⚭ Nối hôn phối với ${targetM?.name || ''}` };
                    }
                    // Mép trái/phải (đứng) hoặc mép trên/dưới (ngang) -> Đổi thứ tự anh/chị/em
                    const edgeRatio = isHorizontal ? relY : relX;
                    if (edgeRatio < 0.2) {
                        return { kind: 'before', targetId: tid, targetEl: el, label: `◀ Xếp trước ${targetM?.name || ''}` };
                    }
                    if (edgeRatio > 0.8) {
                        return { kind: 'after', targetId: tid, targetEl: el, label: `▶ Xếp sau ${targetM?.name || ''}` };
                    }
                    // Vùng trung tâm -> Gán làm Con
                    if (isDescendant(draggedId, tid)) {
                        return { kind: 'invalid', targetEl: el, label: '⛔ Không thể gán làm con của chính hậu duệ' };
                    }
                    return { kind: 'child', targetId: tid, targetEl: el, label: `↳ Gán làm Con của ${targetM?.name || ''}` };
                }
            }

            // Vùng trống -> Chỉ cho chuyển Đời nếu khác Đời hiện tại và hợp lệ với đời Cha/Mẹ
            const vpRect = viewportEl.getBoundingClientRect();
            const worldCoord = isHorizontal
                ? (clientX - vpRect.left - state.panX) / state.zoom
                : (clientY - vpRect.top - state.panY) / state.zoom;
            const gap = state.layoutData?.levelGap || 170;
            const minG = state.layoutData?.minGen || 1;
            const estGen = Math.max(1, Math.min(30, minG + Math.round(worldCoord / gap)));
            const currentGen = Number(draggedM?.generation || 1);

            if (estGen === currentGen) {
                return { kind: 'invalid', label: '↩ Vị trí hiện tại — thả để quay về chỗ cũ' };
            }

            const parentMaxGen = (draggedM?.parent_ids || []).reduce((maxG, pid) => {
                const p = getMember(pid);
                return p ? Math.max(maxG, Number(p.generation || 1)) : maxG;
            }, 0);
            if (parentMaxGen > 0 && estGen <= parentMaxGen) {
                return { kind: 'invalid', label: `⛔ Không thể chuyển lên ngang/trên đời thân sinh (Đời ${parentMaxGen})` };
            }

            return { kind: 'gen', targetGen: estGen, label: `↕ Chuyển sang Đời ${estGen}` };
        }

        // Click trên các nút đặc biệt (thu gọn nhánh, thanh thao tác nhanh)
        viewportEl.addEventListener('click', (e) => {
            const colBtn = e.target.closest('[data-collapse-id]');
            if (colBtn) {
                e.stopPropagation();
                const cid = colBtn.dataset.collapseId;
                if (state.collapsedIds.has(cid)) state.collapsedIds.delete(cid);
                else state.collapsedIds.add(cid);
                renderTreeCanvas();
                return;
            }
            const quickBtn = e.target.closest('[data-node-quick]');
            if (quickBtn) {
                e.stopPropagation();
                const act = quickBtn.dataset.nodeQuick;
                if (!state.selectedId) return;
                if (act === 'edit') openMemberDrawer(state.selectedId);
                else if (act === 'focus') {
                    state.focusRootId = state.focusRootId === state.selectedId ? null : state.selectedId;
                    renderAll();
                    fitTreeToViewport();
                    showToast(state.focusRootId ? 'Đang xem riêng nhánh đã chọn.' : 'Đã hiển thị lại toàn bộ gia phả.');
                } else {
                    addRelative(state.selectedId, act);
                }
            }
        });

        viewportEl.addEventListener('pointerdown', (e) => {
            if (e.target.closest('.mayhen_family_tree_zoom_dock')
                || e.target.closest('.mayhen_family_tree_minimap')
                || e.target.closest('.mayhen_family_tree_node_quick_bar')
                || e.target.closest('[data-collapse-id]')) {
                return;
            }

            activePointers.set(e.pointerId, { x: e.clientX, y: e.clientY });

            // 2 ngón tay -> Pinch-to-Zoom trên Mobile/Touchpad
            if (activePointers.size === 2) {
                if (dragState?.longPressTimer) clearTimeout(dragState.longPressTimer);
                dragState = null;
                clearDragVisuals();
                isPanning = false;
                const pts = Array.from(activePointers.values());
                pinchStartDist = Math.hypot(pts[1].x - pts[0].x, pts[1].y - pts[0].y);
                pinchStartZoom = state.zoom;
                const rect = viewportEl.getBoundingClientRect();
                pinchMidX = (pts[0].x + pts[1].x) / 2 - rect.left;
                pinchMidY = (pts[0].y + pts[1].y) / 2 - rect.top;
                return;
            }

            const nodeEl = e.target.closest('.mayhen_family_tree_node');
            if (nodeEl) {
                const mid = nodeEl.dataset.memberId;
                const isTouch = e.pointerType === 'touch';
                dragState = {
                    pointerId: e.pointerId,
                    memberId: mid,
                    nodeEl,
                    startX: e.clientX,
                    startY: e.clientY,
                    origLeft: parseFloat(nodeEl.style.left) || 0,
                    origTop: parseFloat(nodeEl.style.top) || 0,
                    active: false,
                    canDrag: isStudio && !isTouch,
                    intent: null,
                    longPressTimer: null,
                };

                // Trên mobile: giữ yên 340ms sẽ kích hoạt kéo thả thẻ trực quan
                if (isStudio && isTouch) {
                    dragState.longPressTimer = setTimeout(() => {
                        if (!dragState || dragState.pointerId !== e.pointerId) return;
                        dragState.canDrag = true;
                        dragState.active = true;
                        nodeEl.classList.add('is-canvas-dragging');
                        if (nodeQuickBarEl) nodeQuickBarEl.hidden = true;
                        if (navigator.vibrate) navigator.vibrate(18);
                        const badge = ensureDragBadge();
                        badge.textContent = 'Đang kéo thẻ — thả vào người khác hoặc vùng trống';
                        badge.style.left = `${dragState.startX}px`;
                        badge.style.top = `${dragState.startY}px`;
                    }, 340);
                }
                viewportEl.setPointerCapture?.(e.pointerId);
                return;
            }

            // Kéo khoảng trống -> Pan sân khấu
            isPanning = true;
            panStartX = e.clientX;
            panStartY = e.clientY;
            panOriginX = state.panX;
            panOriginY = state.panY;
            viewportEl.setPointerCapture?.(e.pointerId);
        });

        viewportEl.addEventListener('pointermove', (e) => {
            if (activePointers.has(e.pointerId)) {
                activePointers.set(e.pointerId, { x: e.clientX, y: e.clientY });
            }

            // Xử lý 2-finger Pinch Zoom mượt
            if (activePointers.size === 2 && pinchStartDist > 10) {
                const pts = Array.from(activePointers.values());
                const dist = Math.hypot(pts[1].x - pts[0].x, pts[1].y - pts[0].y);
                const nextZoom = Math.max(0.25, Math.min(2.2, pinchStartZoom * (dist / pinchStartDist)));
                const ratio = nextZoom / state.zoom;
                state.panX = pinchMidX - (pinchMidX - state.panX) * ratio;
                state.panY = pinchMidY - (pinchMidY - state.panY) * ratio;
                state.zoom = nextZoom;
                updateTransform();
                return;
            }

            if (dragState && dragState.pointerId === e.pointerId) {
                const dx = e.clientX - dragState.startX;
                const dy = e.clientY - dragState.startY;
                const movedDist = Math.hypot(dx, dy);

                // Trên touch nếu chưa giữ đủ lâu mà đã vuốt -> hủy long-press và chuyển thành Pan mượt!
                if (!dragState.canDrag && movedDist > 9) {
                    clearTimeout(dragState.longPressTimer);
                    dragState = null;
                    isPanning = true;
                    panStartX = e.clientX;
                    panStartY = e.clientY;
                    panOriginX = state.panX;
                    panOriginY = state.panY;
                    return;
                }

                if (dragState.canDrag && !dragState.active && movedDist > 6) {
                    dragState.active = true;
                    dragState.nodeEl.classList.add('is-canvas-dragging');
                    if (nodeQuickBarEl) nodeQuickBarEl.hidden = true;
                }

                if (dragState.active) {
                    dragState.nodeEl.style.left = `${dragState.origLeft + dx / state.zoom}px`;
                    dragState.nodeEl.style.top = `${dragState.origTop + dy / state.zoom}px`;

                    nodesEl.querySelectorAll('.is-canvas-drop-child,.is-canvas-drop-spouse,.is-canvas-drop-before,.is-canvas-drop-after')
                        .forEach((el) => el.classList.remove('is-canvas-drop-child', 'is-canvas-drop-spouse', 'is-canvas-drop-before', 'is-canvas-drop-after'));

                    const intent = computeCanvasDropIntent(e.clientX, e.clientY, dragState.memberId, e.shiftKey);
                    dragState.intent = intent;

                    const badge = ensureDragBadge();
                    badge.textContent = intent.label;
                    badge.className = 'mayhen_family_tree_canvas_drag_badge'
                        + (intent.kind === 'spouse' ? ' is-spouse' : '')
                        + (intent.kind === 'before' || intent.kind === 'after' ? ' is-reorder' : '')
                        + (intent.kind === 'gen' ? ' is-gen' : '')
                        + (intent.kind === 'invalid' ? ' is-invalid' : '');
                    badge.style.left = `${e.clientX}px`;
                    badge.style.top = `${e.clientY}px`;

                    if (intent.targetEl) {
                        if (intent.kind === 'child') intent.targetEl.classList.add('is-canvas-drop-child');
                        else if (intent.kind === 'spouse') intent.targetEl.classList.add('is-canvas-drop-spouse');
                        else if (intent.kind === 'before') intent.targetEl.classList.add('is-canvas-drop-before');
                        else if (intent.kind === 'after') intent.targetEl.classList.add('is-canvas-drop-after');
                    }
                }
                return;
            }

            if (isPanning) {
                state.panX = panOriginX + (e.clientX - panStartX);
                state.panY = panOriginY + (e.clientY - panStartY);
                updateTransform();
            }
        });

        function finishPointer(e) {
            activePointers.delete(e.pointerId);
            if (activePointers.size < 2) pinchStartDist = 0;

            if (dragState && dragState.pointerId === e.pointerId) {
                clearTimeout(dragState.longPressTimer);
                const finished = dragState;
                dragState = null;

                if (finished.active) {
                    clearDragVisuals();
                    const intent = finished.intent;
                    let applied = false;
                    if (intent?.kind === 'child') applied = Boolean(assignMemberAsChildOf(finished.memberId, intent.targetId));
                    else if (intent?.kind === 'spouse') applied = Boolean(linkMembersAsSpouses(finished.memberId, intent.targetId));
                    else if (intent?.kind === 'before' || intent?.kind === 'after') applied = Boolean(reorderMemberRelativeTo(finished.memberId, intent.targetId, intent.kind));
                    else if (intent?.kind === 'gen') applied = Boolean(moveMemberToGeneration(finished.memberId, intent.targetGen));

                    if (!applied) {
                        if (finished.nodeEl) {
                            finished.nodeEl.style.left = `${finished.origLeft}px`;
                            finished.nodeEl.style.top = `${finished.origTop}px`;
                        }
                        renderTreeCanvas();
                    }
                } else {
                    // Click chọn thành viên (Desktop: chọn + hiện Quick Bar, double-click hoặc click lại khi đã chọn -> mở Drawer)
                    const wasSelected = state.selectedId === finished.memberId;
                    state.selectedId = finished.memberId;
                    renderTreeCanvas();
                    renderSidebarMemberList();
                    if (!isStudio || wasSelected || window.innerWidth > 991) {
                        openMemberDrawer(finished.memberId);
                    }
                }
            }
            isPanning = false;
        }

        viewportEl.addEventListener('pointerup', finishPointer);
        viewportEl.addEventListener('pointercancel', finishPointer);
        window.addEventListener('pointerup', finishPointer);
        window.addEventListener('blur', () => {
            if (dragState) {
                clearTimeout(dragState.longPressTimer);
                const cancelled = dragState;
                dragState = null;
                clearDragVisuals();
                if (cancelled.active) {
                    if (cancelled.nodeEl) {
                        cancelled.nodeEl.style.left = `${cancelled.origLeft}px`;
                        cancelled.nodeEl.style.top = `${cancelled.origTop}px`;
                    }
                    renderTreeCanvas();
                }
            }
            isPanning = false;
            activePointers.clear();
        });

        // Zoom quanh vị trí con trỏ chuột
        viewportEl.addEventListener('wheel', (e) => {
            e.preventDefault();
            const rect = viewportEl.getBoundingClientRect();
            const mx = e.clientX - rect.left;
            const my = e.clientY - rect.top;
            const delta = e.deltaY < 0 ? 1.12 : 0.89;
            const nextZoom = Math.max(0.25, Math.min(2.2, state.zoom * delta));
            const ratio = nextZoom / state.zoom;
            state.panX = mx - (mx - state.panX) * ratio;
            state.panY = my - (my - state.panY) * ratio;
            state.zoom = nextZoom;
            updateTransform();
        }, { passive: false });

        // Click trên Minimap để nhảy nhanh tới vị trí trên cây
        minimapEl?.addEventListener('click', (e) => {
            const tf = minimapCanvas?._mapTransform;
            if (!tf) return;
            const rect = minimapCanvas.getBoundingClientRect();
            const wx = (e.clientX - rect.left - tf.ox) / tf.scale;
            const wy = (e.clientY - rect.top - tf.oy) / tf.scale;
            state.panX = Math.round(viewportEl.clientWidth / 2 - wx * state.zoom);
            state.panY = Math.round(viewportEl.clientHeight / 2 - wy * state.zoom);
            updateTransform();
        });
    }

    // =========================================================================
    // DRAWER CHI TIẾT & CHỈNH SỬA THÀNH VIÊN (CHUẨN PHẢ HỌC VIỆT NAM)
    // =========================================================================
    function closeDrawer() {
        if (hasOpenDrawerUnsavedEdits) {
            syncOpenDrawerFormToState();
            saveDraft();
            renderAll();
        }
        activeDrawerMemberId = null;
        drawerEl?.classList.remove('is-open');
    }

    function openMemberDrawer(memberId) {
        if (hasOpenDrawerUnsavedEdits && activeDrawerMemberId && activeDrawerMemberId !== memberId) {
            syncOpenDrawerFormToState();
            saveDraft();
        }
        const m = getMember(memberId);
        if (!m || !drawerEl || !drawerBodyEl) return;

        state.selectedId = m.id;
        activeDrawerMemberId = m.id;
        hasOpenDrawerUnsavedEdits = false;
        drawerTitleEl.textContent = isStudio ? `Chỉnh sửa: ${m.name}` : `Hồ sơ: ${m.name}`;

        if (!isStudio) {
            renderViewerDrawer(m);
            drawerEl.classList.add('is-open');
            return;
        }

        const ageObj = computeAgeAndLongevity(m);
        const otherMembers = state.members.filter((x) => x.id !== m.id);
        const branchNames = Array.from(new Set([
            ...(state.settings?.branches || []).map((b) => b.name),
            ...state.members.map((x) => x.clan_branch).filter(Boolean),
        ]));

        const currentSpousesHtml = (m.spouse_ids || []).map((sid) => {
            const sp = getMember(sid);
            if (!sp) return '';
            const relType = getSpouseRelationType(m, sid);
            const opts = Object.entries(SPOUSE_TYPE_LABELS)
                .map(([k, v]) => `<option value="${k}" ${relType === k ? 'selected' : ''}>${escapeHtml(v)}</option>`)
                .join('');
            return `
                <div class="mayhen_family_tree_spouse_row">
                    <strong style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${escapeHtml(sp.name)}</strong>
                    <select class="mayhen_family_tree_select" data-spouse-type-id="${escapeHtml(sid)}" style="padding:4px 6px; font-size:11px;">${opts}</select>
                    <button type="button" class="mayhen_family_tree_member_icon_btn" data-unlink-spouse="${escapeHtml(sid)}" title="Gỡ hôn phối">✕</button>
                </div>`;
        }).join('') || '<p style="font-size:11.5px; color:#6A635B; margin:0 0 6px;">Chưa nối vợ/chồng nào.</p>';

        const eligibleSpouses = otherMembers.filter((x) => !(m.spouse_ids || []).includes(x.id) && !isDescendant(m.id, x.id) && !isDescendant(x.id, m.id));
        const fatherId = (m.parent_ids || []).find((pid) => getMember(pid)?.gender !== 'F') || (m.parent_ids?.[0] || '');
        const motherId = (m.parent_ids || []).find((pid) => pid !== fatherId && getMember(pid)?.gender === 'F')
            || (m.parent_ids?.find((pid) => pid !== fatherId) || '');
        const eligibleParents = otherMembers.filter((x) => !isDescendant(m.id, x.id));

        const titleOpts = Object.entries(TITLE_ROLE_LABELS)
            .map(([k, v]) => `<option value="${k}" ${(m.title_role || '') === k ? 'selected' : ''}>${escapeHtml(v)}</option>`)
            .join('');
        const lineageOpts = Object.entries(LINEAGE_TYPE_LABELS)
            .map(([k, v]) => `<option value="${k}" ${(m.lineage_type || 'noi_toc') === k ? 'selected' : ''}>${escapeHtml(v)}</option>`)
            .join('');
        const childRelOpts = Object.entries(CHILD_RELATION_LABELS)
            .map(([k, v]) => `<option value="${k}" ${(m.child_relation || 'ruot') === k ? 'selected' : ''}>${escapeHtml(v)}</option>`)
            .join('');

        drawerBodyEl.innerHTML = `
            <div class="mayhen_family_tree_quick_actions">
                <button type="button" class="mayhen_family_tree_quick_add_btn is-primary" data-drawer-add="child">+ Thêm Con</button>
                <button type="button" class="mayhen_family_tree_quick_add_btn" data-drawer-add="spouse">+ Vợ / Chồng</button>
                <button type="button" class="mayhen_family_tree_quick_add_btn" data-drawer-add="parent">+ Cha / Mẹ</button>
                <button type="button" class="mayhen_family_tree_quick_add_btn" data-drawer-add="sibling">+ Anh / Chị / Em</button>
            </div>

            <div style="display:flex; align-items:center; gap:10px; padding:10px; border:1px solid #E5DAC9; border-radius:10px; background:#FAF6EE; margin-bottom:11px;">
                <div class="mayhen_family_tree_avatar ${m.gender === 'F' ? 'is-female' : ''}" id="mayhenFtEditAvatarPreview" style="width:46px; height:46px; font-size:16px;">
                    ${m.avatar_url ? `<img src="${escapeHtml(m.avatar_url)}" alt="${escapeHtml(m.name)}">` : escapeHtml(getInitial(m.name))}
                </div>
                <div style="flex:1; min-width:0;">
                    <label class="mayhen_family_tree_pill_btn" style="cursor:pointer;">
                        📷 Chọn ảnh chân dung
                        <input type="file" id="mayhenFtEditAvatarFile" accept="image/jpeg,image/png,image/webp" hidden>
                    </label>
                    ${m.avatar_url ? `<button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtEditAvatarClear" style="margin-left:4px;">Xóa ảnh</button>` : ''}
                    <small style="display:block; font-size:10.5px; color:#6A635B; margin-top:3px;">Tự nén sắc nét 160×160 WebP • Hiện cả khi xuất PNG/SVG</small>
                </div>
            </div>

            <div id="mayhenFtDrawerAuditAlerts" class="mayhen_family_tree_drawer_alerts" hidden></div>

            <form id="mayhenFtEditForm">
                <details class="mayhen_family_tree_accordion" open>
                    <summary>👤 Thông Tin Chính &amp; Vai Vế</summary>
                    <div class="mayhen_family_tree_accordion_body">
                        <div class="mayhen_family_tree_field">
                            <label>Họ và Tên (Tên Húy) *</label>
                            <input type="text" name="name" class="mayhen_family_tree_input" value="${escapeHtml(m.name)}" required>
                        </div>
                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Giới tính</label>
                                <select name="gender" class="mayhen_family_tree_select">
                                    <option value="M" ${m.gender !== 'F' ? 'selected' : ''}>Nam</option>
                                    <option value="F" ${m.gender === 'F' ? 'selected' : ''}>Nữ</option>
                                </select>
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Danh xưng truyền thống</label>
                                <select name="title_role" class="mayhen_family_tree_select">${titleOpts}</select>
                            </div>
                        </div>
                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Đời thứ (1–30)</label>
                                <input type="number" name="generation" min="1" max="30" class="mayhen_family_tree_input" value="${m.generation || 1}">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Thứ tự sinh (Con thứ mấy)</label>
                                <input type="number" name="birth_order" min="1" max="99" class="mayhen_family_tree_input" value="${m.birth_order || 1}">
                            </div>
                        </div>
                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Chi / Phái</label>
                                <input type="text" name="clan_branch" list="mayhenFtBranchDatalist" class="mayhen_family_tree_input" value="${escapeHtml(m.clan_branch || '')}" placeholder="VD: Chi Trưởng">
                                <datalist id="mayhenFtBranchDatalist">
                                    ${branchNames.map((bn) => `<option value="${escapeHtml(bn)}"></option>`).join('')}
                                </datalist>
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Huyết thống</label>
                                <select name="lineage_type" class="mayhen_family_tree_select">${lineageOpts}</select>
                            </div>
                        </div>
                        <div class="mayhen_family_tree_field">
                            <label>Quan hệ con cái</label>
                            <select name="child_relation" class="mayhen_family_tree_select">${childRelOpts}</select>
                        </div>
                    </div>
                </details>

                <details class="mayhen_family_tree_accordion">
                    <summary>📜 Tên Tự, Tên Hiệu &amp; Tên Thụy (Cổ Truyền)</summary>
                    <div class="mayhen_family_tree_accordion_body">
                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Tên Tự</label>
                                <input type="text" name="courtesy_name" class="mayhen_family_tree_input" value="${escapeHtml(m.courtesy_name || '')}" placeholder="VD: Phúc Thiện">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Tên Hiệu</label>
                                <input type="text" name="pseudonym" class="mayhen_family_tree_input" value="${escapeHtml(m.pseudonym || '')}" placeholder="VD: Từ Tâm">
                            </div>
                        </div>
                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Tên Thụy (Khi khuất)</label>
                                <input type="text" name="posthumous_name" class="mayhen_family_tree_input" value="${escapeHtml(m.posthumous_name || '')}" placeholder="VD: Trung Đạo Phủ Quân">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Tên gọi khác / Biệt danh</label>
                                <input type="text" name="other_name" class="mayhen_family_tree_input" value="${escapeHtml(m.other_name || '')}">
                            </div>
                        </div>
                    </div>
                </details>

                <details class="mayhen_family_tree_accordion" open>
                    <summary>⚭ Hôn Phối Đa Thê &amp; Chọn Đúng Cha / Mẹ</summary>
                    <div class="mayhen_family_tree_accordion_body">
                        <div class="mayhen_family_tree_field">
                            <label>Danh sách Vợ / Chồng (${(m.spouse_ids || []).length})</label>
                            <div class="mayhen_family_tree_spouse_list">${currentSpousesHtml}</div>
                            <div style="display:flex; gap:6px;">
                                <select id="mayhenFtLinkExistingSpouse" class="mayhen_family_tree_select" style="font-size:11.5px;">
                                    <option value="">+ Nối với người đã có trên cây...</option>
                                    ${eligibleSpouses.map((x) => `<option value="${escapeHtml(x.id)}">Đời ${x.generation || 1} — ${escapeHtml(x.name)}</option>`).join('')}
                                </select>
                                <button type="button" class="mayhen_family_tree_pill_btn is-active" id="mayhenFtLinkSpouseBtn">Nối</button>
                            </div>
                        </div>

                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Thân phụ (Cha)</label>
                                <select name="father_id" class="mayhen_family_tree_select">
                                    <option value="">— Không chọn —</option>
                                    ${eligibleParents.map((x) => `<option value="${escapeHtml(x.id)}" ${fatherId === x.id ? 'selected' : ''}>Đời ${x.generation || 1} • ${escapeHtml(x.name)}</option>`).join('')}
                                </select>
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Thân mẫu (Mẹ — Chính/Kế thất)</label>
                                <select name="mother_id" class="mayhen_family_tree_select">
                                    <option value="">— Không chọn —</option>
                                    ${eligibleParents.map((x) => `<option value="${escapeHtml(x.id)}" ${motherId === x.id ? 'selected' : ''}>Đời ${x.generation || 1} • ${escapeHtml(x.name)}</option>`).join('')}
                                </select>
                            </div>
                        </div>
                    </div>
                </details>

                <details class="mayhen_family_tree_accordion" open>
                    <summary>🕯️ Sinh, Mất &amp; Ngày Giỗ Âm Lịch ${ageObj.label ? `(${escapeHtml(ageObj.label)})` : ''}</summary>
                    <div class="mayhen_family_tree_accordion_body">
                        <div class="mayhen_family_tree_field">
                            <label>Tình trạng hiện tại</label>
                            <select name="is_alive" class="mayhen_family_tree_select">
                                <option value="1" ${m.is_alive !== false ? 'selected' : ''}>● Hiện còn sống</option>
                                <option value="0" ${m.is_alive === false ? 'selected' : ''}>✝ Đã khuất (Tổ tiên)</option>
                            </select>
                        </div>
                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Ngày / Năm sinh (DL)</label>
                                <input type="text" name="birth_solar" class="mayhen_family_tree_input" value="${escapeHtml(m.birth_solar || '')}" placeholder="1950 hoặc 1950-05-12">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Ngày sinh (ÂL)</label>
                                <input type="text" name="birth_lunar" class="mayhen_family_tree_input" value="${escapeHtml(m.birth_lunar || '')}" placeholder="Canh Dần">
                            </div>
                        </div>
                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Ngày / Năm mất (DL)</label>
                                <input type="text" name="death_solar" class="mayhen_family_tree_input" value="${escapeHtml(m.death_solar || '')}" placeholder="2019">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Ngày Giỗ Âm Lịch (DD/MM)</label>
                                <input type="text" name="death_anniversary" class="mayhen_family_tree_input" value="${escapeHtml(m.death_anniversary || '')}" placeholder="15/08">
                            </div>
                        </div>
                    </div>
                </details>

                <details class="mayhen_family_tree_accordion">
                    <summary>📍 Quê Quán, Mộ Phần, Học Vị &amp; Tiểu Sử</summary>
                    <div class="mayhen_family_tree_accordion_body">
                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Quê quán</label>
                                <input type="text" name="hometown" class="mayhen_family_tree_input" value="${escapeHtml(m.hometown || '')}">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Nơi ở hiện tại</label>
                                <input type="text" name="residence" class="mayhen_family_tree_input" value="${escapeHtml(m.residence || '')}">
                            </div>
                        </div>
                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Học vị / Học hàm</label>
                                <input type="text" name="education" class="mayhen_family_tree_input" value="${escapeHtml(m.education || '')}" placeholder="Tiến sĩ / Kỹ sư...">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Nghề nghiệp / Chức vụ</label>
                                <input type="text" name="occupation" class="mayhen_family_tree_input" value="${escapeHtml(m.occupation || '')}">
                            </div>
                        </div>
                        <div class="mayhen_family_tree_grid_2">
                            <div class="mayhen_family_tree_field">
                                <label>Mộ phần / Nơi an táng</label>
                                <input type="text" name="burial_place" class="mayhen_family_tree_input" value="${escapeHtml(m.burial_place || '')}">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label>Google Maps mộ phần</label>
                                <input type="url" name="burial_maps_url" class="mayhen_family_tree_input" value="${escapeHtml(m.burial_maps_url || '')}" placeholder="https://maps.google.com/...">
                            </div>
                        </div>
                        <div class="mayhen_family_tree_field">
                            <label>Số điện thoại liên hệ</label>
                            <input type="text" name="phone" class="mayhen_family_tree_input" value="${escapeHtml(m.phone || '')}">
                        </div>
                        <div class="mayhen_family_tree_field">
                            <label>Công đức đóng góp dòng họ</label>
                            <textarea name="achievements" class="mayhen_family_tree_textarea" rows="2">${escapeHtml(m.achievements || '')}</textarea>
                        </div>
                        <div class="mayhen_family_tree_field">
                            <label>Tiểu sử / Hành trạng</label>
                            <textarea name="bio" class="mayhen_family_tree_textarea" rows="3">${escapeHtml(m.bio || '')}</textarea>
                        </div>
                    </div>
                </details>

                <div style="display:flex; gap:8px; margin-top:12px;">
                    <button type="submit" class="mayhen_family_tree_btn_primary" style="flex:1; justify-content:center;">💾 Lưu Hồ Sơ</button>
                    <button type="button" class="mayhen_family_tree_btn_outline" id="mayhenFtDeleteMemberBtn" style="color:#B91C1C; border-color:#E5B8B8;">🗑 Xóa</button>
                </div>
            </form>
        `;

        drawerBodyEl.querySelectorAll('[data-drawer-add]').forEach((btn) => {
            btn.addEventListener('click', () => addRelative(m.id, btn.dataset.drawerAdd));
        });

        drawerBodyEl.querySelectorAll('[data-spouse-type-id]').forEach((sel) => {
            sel.addEventListener('change', () => {
                pushHistory();
                const sid = sel.dataset.spouseTypeId;
                m.spouse_relations = (m.spouse_relations || []).filter((r) => r.id !== sid);
                m.spouse_relations.push({ id: sid, type: sel.value, year: '', note: '' });
                saveDraft();
                renderTreeCanvas();
                showToast('Đã cập nhật vai vế hôn phối.');
            });
        });

        drawerBodyEl.querySelectorAll('[data-unlink-spouse]').forEach((btn) => {
            btn.addEventListener('click', () => unlinkSpouse(m.id, btn.dataset.unlinkSpouse));
        });

        drawerBodyEl.querySelector('#mayhenFtLinkSpouseBtn')?.addEventListener('click', () => {
            const targetSid = drawerBodyEl.querySelector('#mayhenFtLinkExistingSpouse')?.value;
            if (targetSid && linkMembersAsSpouses(m.id, targetSid)) {
                openMemberDrawer(m.id);
            }
        });

        // Xử lý tải & nén ảnh đại diện 160x160 WebP
        drawerBodyEl.querySelector('#mayhenFtEditAvatarFile')?.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => {
                const img = new Image();
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    canvas.width = 160;
                    canvas.height = 160;
                    const ctx = canvas.getContext('2d');
                    const side = Math.min(img.width, img.height);
                    const sx = (img.width - side) / 2;
                    const sy = (img.height - side) / 2;
                    ctx.drawImage(img, sx, sy, side, side, 0, 0, 160, 160);
                    let dataUrl = canvas.toDataURL('image/webp', 0.82);
                    if (!dataUrl.startsWith('data:image/webp')) {
                        dataUrl = canvas.toDataURL('image/jpeg', 0.82);
                    }
                    pushHistory();
                    m.avatar_url = dataUrl;
                    saveDraft();
                    renderAll();
                    openMemberDrawer(m.id);
                    showToast('Đã cập nhật ảnh chân dung sắc nét.');
                };
                img.src = String(reader.result || '');
            };
            reader.readAsDataURL(file);
        });

        drawerBodyEl.querySelector('#mayhenFtEditAvatarClear')?.addEventListener('click', () => {
            pushHistory();
            m.avatar_url = '';
            saveDraft();
            renderAll();
            openMemberDrawer(m.id);
        });

        const editFormEl = drawerBodyEl.querySelector('#mayhenFtEditForm');
        const drawerAlertsEl = drawerBodyEl.querySelector('#mayhenFtDrawerAuditAlerts');

        const renderLiveDrawerAudit = () => {
            if (!drawerAlertsEl || !editFormEl) return;
            const fd = new FormData(editFormEl);
            const fatherVal = String(fd.get('father_id') || '');
            const motherVal = String(fd.get('mother_id') || '');
            const candidateParents = [];
            if (fatherVal) candidateParents.push(fatherVal);
            if (motherVal && !candidateParents.includes(motherVal)) candidateParents.push(motherVal);

            const candidate = {
                ...m,
                name: String(fd.get('name') || '').trim() || m.name,
                gender: fd.get('gender') === 'F' ? 'F' : 'M',
                generation: Math.max(1, Math.min(30, Number(fd.get('generation') || 1))),
                lineage_type: String(fd.get('lineage_type') || 'noi_toc'),
                child_relation: String(fd.get('child_relation') || 'ruot'),
                is_alive: fd.get('is_alive') === '1',
                birth_solar: String(fd.get('birth_solar') || '').trim(),
                death_solar: String(fd.get('death_solar') || '').trim(),
                death_anniversary: String(fd.get('death_anniversary') || '').trim(),
                parent_ids: candidateParents,
            };

            const memberIssues = auditSingleMember(candidate, state.members);
            if (memberIssues.length === 0) {
                drawerAlertsEl.hidden = true;
                drawerAlertsEl.innerHTML = '';
                return;
            }

            drawerAlertsEl.hidden = false;
            drawerAlertsEl.innerHTML = `
                <div class="mayhen_family_tree_drawer_alerts_head">⚠ Phát hiện ${memberIssues.length} cảnh báo dữ liệu cần kiểm tra:</div>
                <ul class="mayhen_family_tree_drawer_alerts_list">
                    ${memberIssues.map((iss) => `
                        <li class="is-${iss.severity === 'error' ? 'error' : 'warning'}">
                            <span>${iss.severity === 'error' ? '⛔' : '⚠'}</span>
                            <span>${escapeHtml(iss.message)}</span>
                        </li>
                    `).join('')}
                </ul>
            `;
        };

        renderLiveDrawerAudit();

        const markDrawerFormDirty = () => {
            hasOpenDrawerUnsavedEdits = true;
            hasPendingAutosave = true;
            updateAutosaveBadge('dirty', 'Đang sửa hồ sơ...');
            renderLiveDrawerAudit();
        };
        editFormEl?.addEventListener('input', markDrawerFormDirty);
        editFormEl?.addEventListener('change', markDrawerFormDirty);

        editFormEl?.addEventListener('submit', (e) => {
            e.preventDefault();
            const fd = new FormData(e.target);
            pushHistory();
            m.name = String(fd.get('name') || '').trim() || m.name;
            m.gender = fd.get('gender') === 'F' ? 'F' : 'M';
            m.title_role = String(fd.get('title_role') || '');
            m.generation = Math.max(1, Math.min(30, Number(fd.get('generation') || 1)));
            m.birth_order = Math.max(1, Number(fd.get('birth_order') || 1));
            m.clan_branch = String(fd.get('clan_branch') || '').trim();
            m.lineage_type = String(fd.get('lineage_type') || 'noi_toc');
            m.child_relation = String(fd.get('child_relation') || 'ruot');
            m.courtesy_name = String(fd.get('courtesy_name') || '').trim();
            m.pseudonym = String(fd.get('pseudonym') || '').trim();
            m.posthumous_name = String(fd.get('posthumous_name') || '').trim();
            m.other_name = String(fd.get('other_name') || '').trim();
            m.is_alive = fd.get('is_alive') === '1';
            m.birth_solar = String(fd.get('birth_solar') || '').trim();
            m.birth_lunar = String(fd.get('birth_lunar') || '').trim();
            m.death_solar = String(fd.get('death_solar') || '').trim();
            m.death_anniversary = String(fd.get('death_anniversary') || '').trim();
            m.hometown = String(fd.get('hometown') || '').trim();
            m.residence = String(fd.get('residence') || '').trim();
            m.education = String(fd.get('education') || '').trim();
            m.occupation = String(fd.get('occupation') || '').trim();
            m.burial_place = String(fd.get('burial_place') || '').trim();
            m.burial_maps_url = String(fd.get('burial_maps_url') || '').trim();
            m.phone = String(fd.get('phone') || '').trim();
            m.achievements = String(fd.get('achievements') || '').trim();
            m.bio = String(fd.get('bio') || '').trim();

            const nextParents = [];
            const fId = String(fd.get('father_id') || '');
            const mId = String(fd.get('mother_id') || '');
            if (fId && fId !== m.id && !isDescendant(m.id, fId)) nextParents.push(fId);
            if (mId && mId !== m.id && mId !== fId && !isDescendant(m.id, mId)) nextParents.push(mId);
            m.parent_ids = nextParents;

            hasOpenDrawerUnsavedEdits = false;
            drawerTitleEl.textContent = `Chỉnh sửa: ${m.name}`;
            saveDraft(true);
            renderAll();
            showToast(`Đã lưu hồ sơ "${m.name}".`);
        });

        drawerBodyEl.querySelector('#mayhenFtDeleteMemberBtn')?.addEventListener('click', () => deleteMember(m.id));
        drawerEl.classList.add('is-open');
    }

    function renderViewerDrawer(m) {
        const map = new Map(state.members.map((x) => [x.id, x]));
        const ageObj = computeAgeAndLongevity(m);
        const parents = (m.parent_ids || []).map((id) => map.get(id)).filter(Boolean);
        const spouses = (m.spouse_ids || []).map((id) => ({ member: map.get(id), type: getSpouseRelationType(m, id) })).filter((x) => x.member);
        const children = state.members.filter((c) => (c.parent_ids || []).includes(m.id));

        const linkPill = (person, suffix = '') => `<button type="button" class="mayhen_family_tree_pill_btn" data-jump-member="${escapeHtml(person.id)}" style="margin:2px;">${escapeHtml(person.name)}${suffix ? ` (${escapeHtml(suffix)})` : ''}</button>`;

        drawerBodyEl.innerHTML = `
            <div style="display:flex; align-items:center; gap:12px; padding:12px; border-radius:12px; background:#FAF5EB; border:1px solid #E5D4B3; margin-bottom:14px;">
                <div class="mayhen_family_tree_avatar ${m.gender === 'F' ? 'is-female' : ''}" style="width:54px; height:54px; font-size:20px;">
                    ${m.avatar_url ? `<img src="${escapeHtml(m.avatar_url)}" alt="${escapeHtml(m.name)}">` : escapeHtml(getInitial(m.name))}
                </div>
                <div>
                    <strong style="font-size:16px; color:var(--mh-ft-primary); display:block;">${escapeHtml(m.name)}</strong>
                    <div style="font-size:12px; color:#5C5349; margin-top:2px;">
                        ${escapeHtml(getClassicalGenLabel(m.generation || 1))}
                        ${m.clan_branch ? ` • ${escapeHtml(m.clan_branch)}` : ''}
                    </div>
                    <div style="font-size:11.5px; color:#7A5B24; font-weight:700; margin-top:2px;">
                        ${escapeHtml(getMemberDisplayRole(m))} ${ageObj.label ? `• ${escapeHtml(ageObj.label)}` : ''}
                    </div>
                </div>
            </div>

            <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:14px;">
                <button type="button" class="mayhen_family_tree_pill_btn is-active" id="mayhenFtViewerFocusBranch">🔍 Xem riêng nhánh này</button>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtViewerKinship">🧭 Tra xưng hô với người này</button>
            </div>

            <div style="display:grid; gap:7px; font-size:13px; color:#2C2620;">
                ${m.courtesy_name ? `<div><strong>Tên Tự:</strong> ${escapeHtml(m.courtesy_name)}</div>` : ''}
                ${m.pseudonym ? `<div><strong>Tên Hiệu:</strong> ${escapeHtml(m.pseudonym)}</div>` : ''}
                ${m.posthumous_name ? `<div><strong>Tên Thụy:</strong> ${escapeHtml(m.posthumous_name)}</div>` : ''}
                <div><strong>Trạng thái:</strong> ${m.is_alive === false ? '✝ Đã khuất' : '● Hiện còn sống'} (${escapeHtml(LINEAGE_TYPE_LABELS[m.lineage_type] || 'Nội tộc')})</div>
                <div><strong>Ngày sinh:</strong> ${escapeHtml(m.birth_solar || 'Chưa rõ')} ${m.birth_lunar ? `(ÂL: ${escapeHtml(m.birth_lunar)})` : ''}</div>
                ${m.is_alive === false ? `<div><strong>Ngày mất / Giỗ ÂL:</strong> ${escapeHtml(m.death_solar || 'Chưa rõ')} ${m.death_anniversary ? `• <strong style="color:#85182A;">Giỗ ${escapeHtml(m.death_anniversary)} ÂL</strong>` : ''}</div>` : ''}
                ${m.hometown ? `<div><strong>Quê quán:</strong> ${escapeHtml(m.hometown)}</div>` : ''}
                ${m.residence ? `<div><strong>Nơi ở:</strong> ${escapeHtml(m.residence)}</div>` : ''}
                ${m.education || m.occupation ? `<div><strong>Học vị / Nghề nghiệp:</strong> ${escapeHtml([m.education, m.occupation].filter(Boolean).join(' — '))}</div>` : ''}
                ${m.burial_place ? `<div><strong>An táng / Mộ phần:</strong> ${escapeHtml(m.burial_place)} ${m.burial_maps_url ? `<a href="${escapeHtml(m.burial_maps_url)}" target="_blank" rel="noopener noreferrer" style="color:var(--mh-ft-primary); font-weight:700;">📍 Bản đồ</a>` : ''}</div>` : ''}
                ${m.achievements ? `<div style="padding:9px; background:#FAF5EB; border-radius:8px;"><strong>Công đức:</strong> ${escapeHtml(m.achievements)}</div>` : ''}
                ${m.bio ? `<div style="padding:9px; background:#FCFBF8; border:1px solid #EAE0D0; border-radius:8px; line-height:1.6;"><strong>Tiểu sử:</strong><br>${escapeHtml(m.bio)}</div>` : ''}
            </div>

            ${parents.length ? `<div style="margin-top:12px;"><strong style="font-size:12px; color:#5C5349; display:block; margin-bottom:4px;">Thân phụ / Thân mẫu:</strong>${parents.map((p) => linkPill(p)).join('')}</div>` : ''}
            ${spouses.length ? `<div style="margin-top:10px;"><strong style="font-size:12px; color:#5C5349; display:block; margin-bottom:4px;">Hôn phối:</strong>${spouses.map((s) => linkPill(s.member, SPOUSE_TYPE_LABELS[s.type] || '')).join('')}</div>` : ''}
            ${children.length ? `<div style="margin-top:10px;"><strong style="font-size:12px; color:#5C5349; display:block; margin-bottom:4px;">Con cái (${children.length}):</strong>${children.map((c) => linkPill(c)).join('')}</div>` : ''}
        `;

        drawerBodyEl.querySelectorAll('[data-jump-member]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const jid = btn.dataset.jumpMember;
                state.selectedId = jid;
                renderTreeCanvas();
                focusMemberOnCanvas(jid);
                openMemberDrawer(jid);
            });
        });
        drawerBodyEl.querySelector('#mayhenFtViewerFocusBranch')?.addEventListener('click', () => {
            state.focusRootId = state.focusRootId === m.id ? null : m.id;
            renderAll();
            fitTreeToViewport();
            closeDrawer();
        });
        drawerBodyEl.querySelector('#mayhenFtViewerKinship')?.addEventListener('click', () => {
            closeDrawer();
            openKinshipModal(m.id);
        });
    }

    // =========================================================================
    // 6 BỘ CÔNG CỤ NÂNG CAO (XUẤT/IN, NHẬP, THỐNG KÊ, DANH BẠ, LỊCH GIỖ, XƯNG HÔ)
    // =========================================================================
    function openToolModal(title, htmlContent, wide = false) {
        if (!toolModalEl || !toolModalTitleEl || !toolModalBodyEl) return;
        toolModalTitleEl.textContent = title;
        toolModalBodyEl.innerHTML = htmlContent;
        toolModalBoxEl?.classList.toggle('is-wide', Boolean(wide));
        toolModalEl.classList.add('is-open');
    }

    function closeToolModal() {
        toolModalEl?.classList.remove('is-open');
    }

    function getCurrentTreeLayoutForExport() {
        const lm = state.layout_mode === 'horizontal' ? 'horizontal' : 'vertical';
        return computeFamilyLayout(state.members, {
            layoutMode: lm,
            focusRootId: state.focusRootId,
            branchFilter: state.branchFilter,
            collapsedIds: state.collapsedIds,
            compact: state.settings.node_density === 'compact',
        });
    }

    /** 1. TRUNG TÂM XUẤT & IN KHỔ LỚN A0–A4 / SÁCH GIA PHẢ / VECTOR SVG / PNG 4K / GEDCOM / EXCEL */
    function openExportStudioModal() {
        const s = state.settings || {};
        openToolModal('📦 Trung Tâm Xuất File & In Gia Phả Chuyên Nghiệp', `
            <div class="mayhen_family_tree_export_preview_box">
                <div class="mayhen_family_tree_export_preview_head">
                    <strong>🏮 Xem Trước Bản Phả Đồ Hoàng Gia (Cập nhật trực tiếp theo tùy chọn)</strong>
                    ${previewModalEl ? `<button type="button" class="mayhen_family_tree_preview_act_btn is-cta" id="expBtnOpenFullPreview">🔍 Phóng To Toàn Màn Hình</button>` : ''}
                </div>
                <div class="mayhen_family_tree_export_preview_stage" id="expLivePreviewStage" title="Bấm để xem phóng to toàn màn hình">
                    <div class="mayhen_family_tree_preview_loading">Đang nạp họa tiết Cuốn Thư, Song Long &amp; Trống Đồng...</div>
                </div>
            </div>

            <div style="padding:10px 12px; border-radius:10px; background:#FAF5EB; border:1px solid #E5D4B3; margin-bottom:10px;">
                <strong style="font-size:12px; color:var(--mh-ft-primary); display:block; margin-bottom:6px;">Tùy chọn trang trí khi xuất Poster / In khổ lớn:</strong>
                <div class="mayhen_family_tree_check_grid">
                    <label class="mayhen_family_tree_check_item"><input type="checkbox" id="expOptHeritageArt" checked> 🐉 Cuốn Thư, Song Long &amp; Trống Đồng</label>
                    <label class="mayhen_family_tree_check_item"><input type="checkbox" id="expOptHeritageCards" checked> 🎨 Thẻ phân màu theo từng Đời</label>
                    <label class="mayhen_family_tree_check_item"><input type="checkbox" id="expOptScroll" ${s.show_scroll_banner !== false ? 'checked' : ''}> Hoành Phi &amp; Tiêu đề</label>
                    <label class="mayhen_family_tree_check_item"><input type="checkbox" id="expOptCouplets" ${s.show_couplets !== false ? 'checked' : ''}> Cặp Câu Đối Lụa Đỏ 2 bên</label>
                    <label class="mayhen_family_tree_check_item"><input type="checkbox" id="expOptRuler" ${s.show_gen_ruler !== false ? 'checked' : ''}> Thước đo từng Đời</label>
                    <label class="mayhen_family_tree_check_item"><input type="checkbox" id="expOptAvatars" ${s.show_avatars !== false ? 'checked' : ''}> Nhúng ảnh chân dung thật</label>
                    <label class="mayhen_family_tree_check_item"><input type="checkbox" id="expOptSeal" checked> Dấu triện đỏ "GIA PHẢ"</label>
                    <label class="mayhen_family_tree_check_item"><input type="checkbox" id="expOptLegend" checked> Thanh chú giải &amp; Thống kê</label>
                </div>
            </div>

            <div class="mayhen_family_tree_export_grid">
                <div class="mayhen_family_tree_export_card is-featured">
                    <h4>🖼 Ảnh PNG Siêu Nét (HiDPI 2x / 3x / 4K)</h4>
                    <p>Xuất ảnh Bản Hoàng Gia đầy đủ Cuốn Thư, Song Long, Trống Đồng, Hoa Sen gửi Zalo hoặc in khung treo phòng khách.</p>
                    <div class="mayhen_family_tree_export_actions">
                        <button type="button" class="mayhen_family_tree_pill_btn" data-exp-png="2">⬇ PNG 2x</button>
                        <button type="button" class="mayhen_family_tree_pill_btn is-active" data-exp-png="3">⬇ PNG 3x Nét</button>
                        <button type="button" class="mayhen_family_tree_pill_btn" data-exp-png="4">⬇ PNG 4K</button>
                    </div>
                </div>

                <div class="mayhen_family_tree_export_card is-featured">
                    <h4>📐 Vector SVG (In Bạt / Khổ A0 Không Vỡ Nét)</h4>
                    <p>Định dạng đồ họa Vector nhúng sẵn toàn bộ họa tiết di sản — phóng to 10 mét vẫn sắc nét tuyệt đối cho tiệm in / Corel.</p>
                    <div class="mayhen_family_tree_export_actions">
                        <button type="button" class="mayhen_family_tree_pill_btn is-active" id="expBtnSvgPoster">📐 Tải Poster SVG</button>
                        <button type="button" class="mayhen_family_tree_pill_btn" id="expBtnSvgFan">🌀 Quạt Tròn SVG</button>
                    </div>
                </div>

                <div class="mayhen_family_tree_export_card">
                    <h4>🖨 In Phả Đồ / Lưu PDF Theo Khổ Giấy</h4>
                    <p>Tự động căn vừa khổ giấy chuẩn từ A4 đến A0 (treo Từ đường) và lưu trực tiếp thành file PDF sắc nét.</p>
                    <div style="display:flex; gap:6px; margin-bottom:6px;">
                        <select id="expPaperSize" class="mayhen_family_tree_select" style="padding:5px 8px; font-size:12px;">
                            <option value="A4">Khổ A4 (210×297mm)</option>
                            <option value="A3" selected>Khổ A3 (297×420mm)</option>
                            <option value="A2">Khổ A2 (420×594mm)</option>
                            <option value="A1">Khổ A1 (594×841mm)</option>
                            <option value="A0">Khổ A0 Lớn (841×1189mm)</option>
                        </select>
                        <select id="expPaperOrient" class="mayhen_family_tree_select" style="padding:5px 8px; font-size:12px;">
                            <option value="landscape" selected>Ngang</option>
                            <option value="portrait">Dọc</option>
                        </select>
                    </div>
                    <div class="mayhen_family_tree_export_actions">
                        <button type="button" class="mayhen_family_tree_pill_btn is-accent" id="expBtnPrintPoster">🖨 Mở Bản In / PDF</button>
                    </div>
                </div>

                <div class="mayhen_family_tree_export_card">
                    <h4>📖 In Cuốn Gia Phả A4 Cổ Điển (Dạng Sách)</h4>
                    <p>Đóng cuốn hoàn chỉnh: Trang bìa Hoành phi + Câu đối + Dấu triện, Phả ký, Tộc ước, Phả hệ theo đời &amp; Lịch giỗ 12 tháng.</p>
                    <div class="mayhen_family_tree_export_actions">
                        <button type="button" class="mayhen_family_tree_pill_btn is-active" id="expBtnPrintBook">📖 Mở &amp; In Sách A4</button>
                    </div>
                </div>

                <div class="mayhen_family_tree_export_card" style="grid-column: 1 / -1;">
                    <h4>💾 Xuất Dữ Liệu Chuẩn Quốc Tế &amp; Sao Lưu Vĩnh Viễn</h4>
                    <p>Mở bằng Excel, nạp sang các phần mềm gia phả thế giới (MyHeritage, Ancestry, FamilyEcho) hoặc lưu Lịch Giỗ vào điện thoại.</p>
                    <div class="mayhen_family_tree_export_actions">
                        <button type="button" class="mayhen_family_tree_pill_btn" id="expBtnCsv">📊 Excel CSV (UTF-8)</button>
                        <button type="button" class="mayhen_family_tree_pill_btn" id="expBtnGedcom">🌐 Chuẩn GEDCOM (.ged)</button>
                        <button type="button" class="mayhen_family_tree_pill_btn" id="expBtnJson">💾 Sao lưu JSON</button>
                        <button type="button" class="mayhen_family_tree_pill_btn" id="expBtnIcs">📅 Lịch Giỗ (.ics)</button>
                    </div>
                </div>
            </div>
        `, true);

        const readExportOpts = (assets = getLoadedHeritageAssets()) => ({
            layoutMode: state.layout_mode === 'horizontal' ? 'horizontal' : 'vertical',
            heritageArt: Boolean(toolModalBodyEl.querySelector('#expOptHeritageArt')?.checked),
            heritageCards: Boolean(toolModalBodyEl.querySelector('#expOptHeritageCards')?.checked),
            showScroll: Boolean(toolModalBodyEl.querySelector('#expOptScroll')?.checked),
            showCouplets: Boolean(toolModalBodyEl.querySelector('#expOptCouplets')?.checked),
            showRuler: Boolean(toolModalBodyEl.querySelector('#expOptRuler')?.checked),
            showAvatars: Boolean(toolModalBodyEl.querySelector('#expOptAvatars')?.checked),
            showSeal: Boolean(toolModalBodyEl.querySelector('#expOptSeal')?.checked),
            showLegend: Boolean(toolModalBodyEl.querySelector('#expOptLegend')?.checked),
            assets,
        });

        const livePreviewStage = toolModalBodyEl.querySelector('#expLivePreviewStage');
        const buildFanExportOpts = (assets) => {
            const opts = readExportOpts(assets);
            return {
                maxDepth: state.fanDepth,
                spanDeg: state.fanSpan,
                heritageArt: opts.heritageArt,
                heritageCards: opts.heritageCards,
                showScroll: opts.showScroll,
                showCouplets: opts.showCouplets,
                showSeal: opts.showSeal,
                assets,
            };
        };

        const refreshExportLivePreview = async () => {
            if (!livePreviewStage) return;
            const assets = await preloadHeritageAssets();
            if (!toolModalEl?.classList.contains('is-open')) return;
            const svg = state.layout_mode === 'fan'
                ? buildFanChartSvg(state, state.fanRootId, buildFanExportOpts(assets))
                : buildPosterSvg(state, getCurrentTreeLayoutForExport(), readExportOpts(assets));
            livePreviewStage.innerHTML = svg;
        };
        refreshExportLivePreview();

        toolModalBodyEl.querySelectorAll('.mayhen_family_tree_check_grid input[type="checkbox"]').forEach((chk) => {
            chk.addEventListener('change', refreshExportLivePreview);
        });

        const openFullPreviewFromExport = () => {
            if (!previewModalEl) return;
            const opts = readExportOpts();
            closeToolModal();
            openHeritagePreviewModal({
                mode: state.layout_mode === 'fan' ? 'fan' : 'poster',
                heritageCards: opts.heritageCards,
            });
        };
        toolModalBodyEl.querySelector('#expBtnOpenFullPreview')?.addEventListener('click', openFullPreviewFromExport);
        livePreviewStage?.addEventListener('click', openFullPreviewFromExport);

        const baseName = slugifyFilename(state.title);

        toolModalBodyEl.querySelectorAll('[data-exp-png]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const scale = Number(btn.dataset.expPng || 2);
                showToast(`Đang kết xuất ảnh PNG ${scale}x Bản Hoàng Gia...`);
                try {
                    const assets = await preloadHeritageAssets();
                    const svg = state.layout_mode === 'fan'
                        ? buildFanChartSvg(state, state.fanRootId, buildFanExportOpts(assets))
                        : buildPosterSvg(state, getCurrentTreeLayoutForExport(), readExportOpts(assets));
                    const res = await exportSvgToPng(svg, `${baseName}-${scale}x.png`, scale);
                    showToast(`Đã tải ảnh PNG (${res.width}×${res.height}px)!`);
                } catch {
                    showToast('Không thể xuất PNG. Vui lòng thử xuất Vector SVG hoặc giảm hệ số nhân.');
                }
            });
        });

        toolModalBodyEl.querySelector('#expBtnSvgPoster')?.addEventListener('click', async () => {
            const assets = await preloadHeritageAssets();
            const svg = buildPosterSvg(state, getCurrentTreeLayoutForExport(), readExportOpts(assets));
            downloadTextFile(svg, `${baseName}-vector-A0.svg`, 'image/svg+xml;charset=utf-8');
            showToast('Đã tải file Vector SVG Bản Hoàng Gia siêu nét (in khổ lớn A0 không vỡ nét)!');
        });

        toolModalBodyEl.querySelector('#expBtnSvgFan')?.addEventListener('click', async () => {
            const assets = await preloadHeritageAssets();
            const svg = buildFanChartSvg(state, state.fanRootId, buildFanExportOpts(assets));
            downloadTextFile(svg, `${baseName}-quat-tron-hoang-gia.svg`, 'image/svg+xml;charset=utf-8');
            showToast('Đã tải file Phả Đồ Quạt Tròn Hoàng Gia Vector SVG!');
        });

        toolModalBodyEl.querySelector('#expBtnPrintPoster')?.addEventListener('click', async () => {
            const paper = toolModalBodyEl.querySelector('#expPaperSize')?.value || 'A3';
            const orient = toolModalBodyEl.querySelector('#expPaperOrient')?.value || 'landscape';
            const assets = await preloadHeritageAssets();
            const svg = state.layout_mode === 'fan'
                ? buildFanChartSvg(state, state.fanRootId, buildFanExportOpts(assets))
                : buildPosterSvg(state, getCurrentTreeLayoutForExport(), readExportOpts(assets));
            if (!openPrintPosterWindow(svg, state.title, paper, orient)) {
                showToast('Trình duyệt đang chặn cửa sổ bật lên (pop-up). Hãy cho phép để mở bản in.');
            }
        });

        toolModalBodyEl.querySelector('#expBtnPrintBook')?.addEventListener('click', () => {
            if (!openPrintBookWindow(state)) {
                showToast('Trình duyệt đang chặn cửa sổ bật lên (pop-up). Hãy cho phép để mở sách in A4.');
            }
        });

        toolModalBodyEl.querySelector('#expBtnCsv')?.addEventListener('click', () => {
            downloadTextFile(exportToCsv(state), `${baseName}-danh-ba.csv`, 'text/csv;charset=utf-8');
            showToast('Đã xuất file Excel CSV (UTF-8 chuẩn tiếng Việt).');
        });

        toolModalBodyEl.querySelector('#expBtnGedcom')?.addEventListener('click', () => {
            downloadTextFile(exportToGedcom(state), `${baseName}.ged`, 'text/plain;charset=utf-8');
            showToast('Đã xuất file chuẩn quốc tế GEDCOM 5.5.1 (.ged).');
        });

        toolModalBodyEl.querySelector('#expBtnJson')?.addEventListener('click', () => {
            const payload = JSON.stringify({
                version: 2,
                exported_at: new Date().toISOString(),
                title: state.title,
                family_surname: state.family_surname,
                ancestral_hall: state.ancestral_hall,
                intro_chronicle: state.intro_chronicle,
                clan_rules: state.clan_rules,
                template_style: state.template_style,
                settings: state.settings,
                members: state.members,
            }, null, 2);
            downloadTextFile(payload, `${baseName}-backup.json`, 'application/json;charset=utf-8');
            showToast('Đã tải tệp sao lưu toàn bộ gia phả (.json).');
        });

        toolModalBodyEl.querySelector('#expBtnIcs')?.addEventListener('click', () => {
            downloadTextFile(exportMemorialsToIcs(state), `${baseName}-lich-gio.ics`, 'text/calendar;charset=utf-8');
            showToast('Đã tải file Lịch Giỗ (.ics) nạp Google / Apple Calendar.');
        });
    }

    // =========================================================================
    // XEM TRƯỚC BẢN HOÀNG GIA TOÀN MÀN HÌNH TRONG STUDIO (LIVE INTERACTIVE PREVIEW)
    // =========================================================================
    const previewState = {
        mode: 'poster',
        heritageCards: true,
        zoom: 1,
        naturalWidth: 1400,
    };

    function applyPreviewZoom() {
        if (!previewStageEl || !previewViewportEl) return;
        const availW = Math.max(320, previewViewportEl.clientWidth - 48);
        const baseW = Math.min(availW, previewState.naturalWidth);
        const targetW = Math.round(baseW * previewState.zoom);
        previewStageEl.style.width = `${targetW}px`;
        if (previewZoomPctEl) {
            previewZoomPctEl.textContent = `${Math.round(previewState.zoom * 100)}%`;
        }
    }

    async function renderHeritagePreviewContent() {
        if (!previewStageEl) return;
        previewStageEl.innerHTML = '<div class="mayhen_family_tree_preview_loading">Đang kết xuất bản Phả Đồ Hoàng Gia sắc nét...</div>';
        const assets = await preloadHeritageAssets();
        if (!previewModalEl?.classList.contains('is-open')) return;

        const svgStr = previewState.mode === 'fan'
            ? buildFanChartSvg(state, state.fanRootId, {
                maxDepth: state.fanDepth,
                spanDeg: state.fanSpan,
                heritageArt: true,
                heritageCards: previewState.heritageCards,
                showScroll: state.settings.show_scroll_banner !== false,
                showCouplets: state.settings.show_couplets !== false,
                showSeal: true,
                assets,
            })
            : buildPosterSvg(state, getCurrentTreeLayoutForExport(), {
                layoutMode: state.layout_mode === 'horizontal' ? 'horizontal' : 'vertical',
                heritageArt: true,
                heritageCards: previewState.heritageCards,
                showScroll: state.settings.show_scroll_banner !== false,
                showCouplets: state.settings.show_couplets !== false,
                showRuler: state.settings.show_gen_ruler !== false,
                showAvatars: state.settings.show_avatars !== false,
                showSeal: true,
                showLegend: true,
                assets,
            });

        const wMatch = svgStr.match(/width="(\d+)"/);
        previewState.naturalWidth = wMatch ? Number(wMatch[1]) : 1400;
        previewStageEl.innerHTML = svgStr;
        applyPreviewZoom();

        previewStageEl.querySelectorAll('[data-preview-member-id], [data-fan-member-id]').forEach((g) => {
            g.addEventListener('click', () => {
                const mid = g.getAttribute('data-preview-member-id') || g.getAttribute('data-fan-member-id');
                const person = mid ? getMember(mid) : null;
                if (!person) return;
                const role = getMemberDisplayRole(person);
                const dates = `${person.birth_solar || '?'} – ${person.is_alive === false ? (person.death_solar || '?') : 'Nay'}`;
                showToast(`👤 ${person.name} (Đời ${person.generation || 1})${role ? ` • ${role}` : ''} • ${dates}`);
            });
        });
    }

    function openHeritagePreviewModal(opts = {}) {
        if (!previewModalEl) return;
        syncOpenDrawerFormToState();
        if (opts.mode) previewState.mode = opts.mode;
        else previewState.mode = state.layout_mode === 'fan' ? 'fan' : 'poster';
        if (typeof opts.heritageCards === 'boolean') previewState.heritageCards = opts.heritageCards;
        previewState.zoom = 1;

        previewModalEl.querySelectorAll('[data-preview-mode]').forEach((b) => {
            b.classList.toggle('is-active', b.dataset.previewMode === previewState.mode);
        });
        if (previewToggleCardsBtn) {
            previewToggleCardsBtn.classList.toggle('is-active', previewState.heritageCards);
            previewToggleCardsBtn.textContent = previewState.heritageCards ? '🎨 Phân Màu Đời' : '⬜ Thẻ Trắng Cổ Điển';
            previewToggleCardsBtn.hidden = false;
        }
        previewModalEl.classList.add('is-open');
        renderHeritagePreviewContent();
    }

    function closeHeritagePreviewModal() {
        previewModalEl?.classList.remove('is-open');
    }

    function toggleViewerHeritageMode() {
        const isNextHeritage = !appEl.classList.contains('is-heritage-view');
        appEl.classList.toggle('is-heritage-view', isNextHeritage);
        if (toggleHeritageViewBtn) {
            toggleHeritageViewBtn.classList.toggle('is-active', isNextHeritage);
            toggleHeritageViewBtn.textContent = isNextHeritage ? '🏮 Bản Hoàng Gia' : '🌿 Bản Tối Giản';
        }
        if (mobileHeritageToggleBtn) {
            mobileHeritageToggleBtn.classList.toggle('is-gold', isNextHeritage);
            mobileHeritageToggleBtn.textContent = isNextHeritage ? '🏮 Hoàng Gia' : '🌿 Tối Giản';
        }
        renderAll();
        fitTreeToViewport();
        showToast(isNextHeritage ? '🏮 Đã bật giao diện Phả Đồ Hoàng Gia.' : '🌿 Đã chuyển sang giao diện Tối Giản.');
    }

    /** 2. NHẬP HÀNG LOẠT TỪ EXCEL CSV / GEDCOM (.ged) / JSON */
    function openImportModal() {
        if (!isStudio) return;
        let parsedMembers = null;
        let parsedMeta = null;

        openToolModal('📥 Nhập Hàng Loạt Từ Excel CSV / GEDCOM / JSON', `
            <p style="font-size:13px; color:#5C5349; margin:0 0 12px; line-height:1.55;">
                Hỗ trợ nạp nhanh danh sách hàng trăm thành viên từ <strong>Excel (.csv)</strong>, tệp chuẩn quốc tế <strong>GEDCOM 5.5.1 (.ged)</strong> (MyHeritage, Ancestry, FamilyEcho) hoặc bản sao lưu <strong>Mây Hẹn (.json)</strong>.
            </p>
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
                <label class="mayhen_family_tree_btn_primary" style="cursor:pointer;">
                    📂 Chọn Tệp (.csv, .ged, .json)
                    <input type="file" id="mayhenFtImportFile" accept=".csv,.ged,.gedcom,.json,text/csv,application/json" hidden>
                </label>
                <button type="button" class="mayhen_family_tree_btn_outline" id="mayhenFtDownloadSampleCsv">
                    ⬇ Tải File Excel CSV Mẫu
                </button>
            </div>
            <div id="mayhenFtImportPreview" style="padding:12px; border:1px dashed #D8CBB8; border-radius:10px; background:#FCFBF8; font-size:12.5px; color:#5C5349;">
                Chưa chọn tệp nào. Sau khi chọn, hệ thống sẽ hiển thị bản xem trước số lượng thành viên trước khi áp dụng.
            </div>
            <div id="mayhenFtImportConfirmRow" style="display:none; gap:8px; margin-top:12px; flex-wrap:wrap;">
                <button type="button" class="mayhen_family_tree_btn_primary" id="mayhenFtImportReplaceBtn">✓ Thay thế toàn bộ cây hiện tại</button>
                <button type="button" class="mayhen_family_tree_btn_outline" id="mayhenFtImportAppendBtn">＋ Gộp thêm vào cây hiện tại</button>
            </div>
        `);

        toolModalBodyEl.querySelector('#mayhenFtDownloadSampleCsv')?.addEventListener('click', () => {
            downloadTextFile(exportToCsv(state), 'mau-nhap-gia-pha-mayhen.csv', 'text/csv;charset=utf-8');
            showToast('Đã tải file Excel CSV mẫu! Bạn có thể sửa bằng Excel rồi nạp lại.');
        });

        toolModalBodyEl.querySelector('#mayhenFtImportFile')?.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = () => {
                const text = String(reader.result || '');
                const nameLower = file.name.toLowerCase();
                const previewEl = toolModalBodyEl.querySelector('#mayhenFtImportPreview');
                const confirmRow = toolModalBodyEl.querySelector('#mayhenFtImportConfirmRow');
                parsedMembers = null;
                parsedMeta = null;

                try {
                    if (nameLower.endsWith('.json')) {
                        const obj = JSON.parse(text);
                        if (Array.isArray(obj.members)) {
                            parsedMembers = obj.members.slice(0, MAX_MEMBERS).map((m) => ensureMemberShape(m));
                            parsedMeta = obj;
                        }
                    } else if (nameLower.endsWith('.ged') || nameLower.endsWith('.gedcom')) {
                        parsedMembers = parseGedcomToMembers(text).slice(0, MAX_MEMBERS);
                    } else {
                        parsedMembers = parseCsvToMembers(text).slice(0, MAX_MEMBERS);
                    }
                } catch {
                    parsedMembers = null;
                }

                if (!parsedMembers || parsedMembers.length === 0) {
                    previewEl.innerHTML = `<span style="color:#B91C1C; font-weight:700;">Không đọc được thành viên hợp lệ từ tệp "${escapeHtml(file.name)}". Vui lòng kiểm tra lại định dạng UTF-8.</span>`;
                    confirmRow.style.display = 'none';
                    return;
                }

                const maxGen = Math.max(1, ...parsedMembers.map((m) => Number(m.generation || 1)));
                previewEl.innerHTML = `
                    <strong style="color:#1E4D3B;">✓ Đã đọc thành công ${parsedMembers.length} thành viên (${maxGen} thế hệ) từ "${escapeHtml(file.name)}"!</strong>
                    <div style="margin-top:6px; font-size:12px;">
                        Ví dụ: ${parsedMembers.slice(0, 5).map((m) => `<strong>${escapeHtml(m.name)}</strong> (Đời ${m.generation})`).join(', ')}${parsedMembers.length > 5 ? '…' : ''}
                    </div>`;
                confirmRow.style.display = 'flex';
            };
            reader.readAsText(file, 'utf-8');
        });

        toolModalBodyEl.querySelector('#mayhenFtImportReplaceBtn')?.addEventListener('click', () => {
            if (!parsedMembers?.length) return;
            pushHistory();
            if (parsedMeta) {
                if (parsedMeta.title) state.title = parsedMeta.title;
                if (parsedMeta.family_surname) state.family_surname = parsedMeta.family_surname;
                if (parsedMeta.ancestral_hall !== undefined) state.ancestral_hall = parsedMeta.ancestral_hall;
                if (parsedMeta.intro_chronicle !== undefined) state.intro_chronicle = parsedMeta.intro_chronicle;
                if (parsedMeta.clan_rules !== undefined) state.clan_rules = parsedMeta.clan_rules;
                if (parsedMeta.settings) state.settings = mergeSettings(parsedMeta.settings);
                syncSidebarInputsFromState();
            }
            state.members = parsedMembers;
            state.selectedId = state.members[0]?.id || null;
            state.focusRootId = null;
            state.collapsedIds.clear();
            saveDraft();
            renderAll();
            fitTreeToViewport();
            closeToolModal();
            showToast(`Đã nhập ${parsedMembers.length} thành viên vào cây gia phả!`);
        });

        toolModalBodyEl.querySelector('#mayhenFtImportAppendBtn')?.addEventListener('click', () => {
            if (!parsedMembers?.length) return;
            pushHistory();
            const existingIds = new Set(state.members.map((m) => m.id));
            const idRemap = new Map();
            const cloned = parsedMembers.map((m, idx) => {
                const nid = existingIds.has(m.id) ? `imp_${idx}_${Date.now().toString(36)}` : m.id;
                idRemap.set(m.id, nid);
                return { ...m, id: nid };
            });
            cloned.forEach((m) => {
                m.parent_ids = (m.parent_ids || []).map((pid) => idRemap.get(pid) || pid);
                m.spouse_ids = (m.spouse_ids || []).map((sid) => idRemap.get(sid) || sid);
            });
            state.members = [...state.members, ...cloned].slice(0, MAX_MEMBERS);
            saveDraft();
            renderAll();
            fitTreeToViewport();
            closeToolModal();
            showToast(`Đã gộp thêm ${cloned.length} thành viên!`);
        });
    }

    /** 3. THỐNG KÊ NHÂN KHẨU DÒNG HỌ & KIỂM TOÁN LỖI LOGIC PHẢ HỆ */
    function openAnalyticsModal() {
        const { stats, issues } = auditFamilyTree(state.members);
        const maxGenCount = Math.max(1, ...stats.byGen.map(([, c]) => c));
        const maxBrCount = Math.max(1, ...stats.byBranch.map(([, c]) => c));

        const genBars = stats.byGen.map(([g, c]) => `
            <div class="mayhen_family_tree_bar_row">
                <strong>Đời ${g}</strong>
                <div class="mayhen_family_tree_bar_track"><div class="mayhen_family_tree_bar_fill" style="width:${Math.round((c / maxGenCount) * 100)}%;"></div></div>
                <span style="text-align:right; font-weight:700;">${c}</span>
            </div>`).join('');

        const brBars = stats.byBranch.map(([br, c]) => `
            <div class="mayhen_family_tree_bar_row">
                <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${escapeHtml(br)}</span>
                <div class="mayhen_family_tree_bar_track"><div class="mayhen_family_tree_bar_fill" style="width:${Math.round((c / maxBrCount) * 100)}%;"></div></div>
                <span style="text-align:right; font-weight:700;">${c}</span>
            </div>`).join('');

        const issuesHtml = issues.length === 0
            ? `<div style="padding:14px; border-radius:10px; background:#F0F7F2; border:1px solid #96C4A4; color:#1E4D3B; font-size:13px; font-weight:700;">✓ Tuyệt vời! Không phát hiện lỗi logic thế hệ, năm sinh/mất hay thiếu ngày giỗ nào.</div>`
            : issues.map((iss) => `
                <div class="mayhen_family_tree_issue_card ${iss.severity === 'error' ? 'is-error' : ''}">
                    <div>
                        <strong style="color:${iss.severity === 'error' ? '#B91C1C' : '#92400E'};">${iss.severity === 'error' ? '⛔ Lỗi' : '⚠ Lưu ý'} • ${escapeHtml(iss.memberName)}</strong>
                        <div style="color:#4A423A; margin-top:2px;">${escapeHtml(iss.message)}</div>
                    </div>
                    <button type="button" class="mayhen_family_tree_pill_btn" data-fix-member="${escapeHtml(iss.memberId)}">Đi tới &rarr;</button>
                </div>`).join('');

        openToolModal('📊 Thống Kê Nhân Khẩu & Kiểm Toán Phả Hệ', `
            <div class="mayhen_family_tree_stat_kpis">
                <div class="mayhen_family_tree_stat_kpi"><strong>${stats.total}</strong><span>Tổng thành viên</span></div>
                <div class="mayhen_family_tree_stat_kpi"><strong>${stats.generations}</strong><span>Thế hệ (Đời)</span></div>
                <div class="mayhen_family_tree_stat_kpi"><strong>${stats.maleCount} / ${stats.femaleCount}</strong><span>Nam / Nữ</span></div>
                <div class="mayhen_family_tree_stat_kpi"><strong>${stats.aliveCount} / ${stats.deceasedCount}</strong><span>Còn sống / Đã khuất</span></div>
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap; font-size:12px; color:#5C5349; background:#FCFBF8; border:1px solid #E5DAC9; border-radius:10px; padding:9px 12px; margin-bottom:14px;">
                <span>🕯️ <strong>${stats.memorialCount}</strong> ngày giỗ ÂL</span>
                ${stats.avgLongevity ? `<span>• ⏳ Thọ trung bình: <strong>${stats.avgLongevity} tuổi</strong></span>` : ''}
                ${stats.eldestLiving ? `<span>• 👑 Cao niên nhất hiện còn: <strong>${escapeHtml(stats.eldestLiving.name)}</strong> (${stats.eldestLiving.age} tuổi)</span>` : ''}
                ${stats.multiSpouseCount ? `<span>• ⚭ Đa hôn phối: <strong>${stats.multiSpouseCount}</strong></span>` : ''}
            </div>

            <div class="mayhen_family_tree_grid_2" style="margin-bottom:16px;">
                <div style="padding:11px; border:1px solid #E5DAC9; border-radius:10px;">
                    <strong style="font-size:12.5px; color:var(--mh-ft-primary); display:block; margin-bottom:8px;">Phân bố theo Thế hệ</strong>
                    ${genBars}
                </div>
                <div style="padding:11px; border:1px solid #E5DAC9; border-radius:10px;">
                    <strong style="font-size:12.5px; color:var(--mh-ft-primary); display:block; margin-bottom:8px;">Phân bố theo Chi / Phái</strong>
                    ${brBars}
                </div>
            </div>

            <strong style="font-size:13px; color:var(--mh-ft-primary); display:block; margin-bottom:8px;">🔍 Kiểm toán logic gia phả (${issues.length} mục cần chú ý)</strong>
            ${issuesHtml}
        `, true);

        toolModalBodyEl.querySelectorAll('[data-fix-member]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const mid = btn.dataset.fixMember;
                closeToolModal();
                state.selectedId = mid;
                renderTreeCanvas();
                focusMemberOnCanvas(mid);
                openMemberDrawer(mid);
            });
        });
    }

    /** 4. BẢNG DANH BẠ TOÀN DÒNG HỌ (LỌC ĐA TIÊU CHÍ) */
    function openDirectoryModal() {
        const gens = Array.from(new Set(state.members.map((m) => Number(m.generation || 1)))).sort((a, b) => a - b);
        const branches = Array.from(new Set(state.members.map((m) => m.clan_branch).filter(Boolean)));

        openToolModal(`📋 Bảng Danh Bạ Dòng Họ (${state.members.length} thành viên)`, `
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px;">
                <input type="search" id="dirSearch" class="mayhen_family_tree_input" style="flex:1; min-width:160px;" placeholder="Tìm họ tên, tên tự, quê quán, nghề nghiệp...">
                <select id="dirGen" class="mayhen_family_tree_select" style="width:auto;">
                    <option value="">Mọi Đời</option>
                    ${gens.map((g) => `<option value="${g}">Đời ${g}</option>`).join('')}
                </select>
                <select id="dirBranch" class="mayhen_family_tree_select" style="width:auto;">
                    <option value="">Mọi Chi</option>
                    ${branches.map((b) => `<option value="${escapeHtml(b)}">${escapeHtml(b)}</option>`).join('')}
                </select>
                <select id="dirStatus" class="mayhen_family_tree_select" style="width:auto;">
                    <option value="">Tất cả</option>
                    <option value="alive">Còn sống</option>
                    <option value="deceased">Đã khuất</option>
                </select>
            </div>
            <div class="mayhen_family_tree_table_wrap">
                <table class="mayhen_family_tree_table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Họ Tên &amp; Tự / Hiệu</th>
                            <th>Đời</th>
                            <th>Chi / Phái</th>
                            <th>Danh xưng</th>
                            <th>Sinh – Mất / Thọ</th>
                            <th>Giỗ ÂL</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody id="dirTbody"></tbody>
                </table>
            </div>
        `, true);

        const renderRows = () => {
            const q = normalizeViSearch(toolModalBodyEl.querySelector('#dirSearch')?.value || '');
            const gVal = toolModalBodyEl.querySelector('#dirGen')?.value || '';
            const bVal = toolModalBodyEl.querySelector('#dirBranch')?.value || '';
            const stVal = toolModalBodyEl.querySelector('#dirStatus')?.value || '';

            const rows = state.members.filter((m) => {
                if (gVal && String(m.generation || 1) !== gVal) return false;
                if (bVal && m.clan_branch !== bVal) return false;
                if (stVal === 'alive' && m.is_alive === false) return false;
                if (stVal === 'deceased' && m.is_alive !== false) return false;
                if (q) {
                    const hay = normalizeViSearch(`${m.name} ${m.courtesy_name} ${m.pseudonym} ${m.hometown} ${m.occupation} ${m.clan_branch}`);
                    if (!hay.includes(q)) return false;
                }
                return true;
            }).sort((a, b) => (Number(a.generation || 1) - Number(b.generation || 1)) || (Number(a.birth_order || 1) - Number(b.birth_order || 1)));

            const tbody = toolModalBodyEl.querySelector('#dirTbody');
            tbody.innerHTML = rows.length === 0
                ? '<tr><td colspan="8" style="text-align:center; color:#6A635B;">Không tìm thấy thành viên phù hợp.</td></tr>'
                : rows.map((m, idx) => {
                    const ageObj = computeAgeAndLongevity(m);
                    return `
                        <tr>
                            <td>${idx + 1}</td>
                            <td>
                                <strong>${escapeHtml(m.name)}</strong>
                                ${m.courtesy_name ? `<br><small style="color:#6A635B;">Tự ${escapeHtml(m.courtesy_name)}</small>` : ''}
                            </td>
                            <td>Đời ${m.generation || 1}</td>
                            <td>${escapeHtml(m.clan_branch || '—')}</td>
                            <td>${escapeHtml(getMemberDisplayRole(m))}</td>
                            <td>${escapeHtml(m.birth_solar || '?')} – ${m.is_alive === false ? escapeHtml(m.death_solar || '?') : 'Nay'}${ageObj.age ? ` (${ageObj.age}t)` : ''}</td>
                            <td style="color:#85182A; font-weight:700;">${escapeHtml(m.death_anniversary || '—')}</td>
                            <td>
                                <button type="button" class="mayhen_family_tree_pill_btn" data-dir-jump="${escapeHtml(m.id)}">Đi tới</button>
                            </td>
                        </tr>`;
                }).join('');

            tbody.querySelectorAll('[data-dir-jump]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const mid = btn.dataset.dirJump;
                    closeToolModal();
                    state.selectedId = mid;
                    renderTreeCanvas();
                    focusMemberOnCanvas(mid);
                    openMemberDrawer(mid);
                });
            });
        };

        ['#dirSearch', '#dirGen', '#dirBranch', '#dirStatus'].forEach((sel) => {
            toolModalBodyEl.querySelector(sel)?.addEventListener('input', renderRows);
            toolModalBodyEl.querySelector(sel)?.addEventListener('change', renderRows);
        });
        renderRows();
    }

    /** 5. LỊCH GIỖ 12 THÁNG ÂM LỊCH + XUẤT .ICS GOOGLE/APPLE CALENDAR */
    function openAnniversaryModal() {
        const deceased = state.members.filter((m) => m.is_alive === false);
        const sorted = deceased.slice().sort((a, b) =>
            parseLunarDayMonth(a.death_anniversary || a.death_lunar).sortKey
            - parseLunarDayMonth(b.death_anniversary || b.death_lunar).sortKey
        );

        const byMonth = new Map();
        sorted.forEach((m) => {
            const p = parseLunarDayMonth(m.death_anniversary || m.death_lunar);
            const key = p.month <= 12 ? `Tháng ${p.month} Âm lịch` : 'Chưa ghi ngày giỗ Âm lịch';
            if (!byMonth.has(key)) byMonth.set(key, []);
            byMonth.get(key).push(m);
        });

        const groupsHtml = sorted.length === 0
            ? `<p style="color:#6A635B; font-size:13.5px;">Chưa có thành viên nào ở trạng thái "Đã khuất". Hãy mở hồ sơ tổ tiên và ghi Ngày giỗ Âm lịch (VD: 15/08).</p>`
            : Array.from(byMonth.entries()).map(([monthLabel, list]) => `
                <div style="margin-bottom:12px;">
                    <div style="font-size:12px; font-weight:800; text-transform:uppercase; color:var(--mh-ft-primary); background:#FAF5EB; padding:5px 10px; border-radius:8px; border:1px solid #E5D4B3; margin-bottom:6px;">
                        🕯️ ${escapeHtml(monthLabel)} (${list.length})
                    </div>
                    <div style="display:grid; gap:6px;">
                        ${list.map((m) => `
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:9px 11px; border:1px solid #EAE0D0; border-radius:9px; background:#FFFFFF;">
                                <div>
                                    <strong style="font-size:13.5px;">${escapeHtml(m.name)}</strong>
                                    <span class="mayhen_family_tree_gen_pill" style="margin-left:5px;">Đời ${m.generation || 1}</span>
                                    <div style="font-size:11.5px; color:#5C5349; margin-top:2px;">
                                        ${m.death_anniversary ? `<strong style="color:#85182A;">Giỗ ${escapeHtml(m.death_anniversary)} ÂL</strong>` : 'Chưa rõ ngày giỗ ÂL'}
                                        ${m.burial_place ? ` • An táng: ${escapeHtml(m.burial_place)}` : ''}
                                        ${m.burial_maps_url ? ` • <a href="${escapeHtml(m.burial_maps_url)}" target="_blank" rel="noopener noreferrer" style="color:var(--mh-ft-primary); font-weight:700;">📍 Bản đồ</a>` : ''}
                                    </div>
                                </div>
                                <button type="button" class="mayhen_family_tree_pill_btn" data-mem-jump="${escapeHtml(m.id)}">Hồ sơ</button>
                            </div>`).join('')}
                    </div>
                </div>`).join('');

        openToolModal('🕯️ Lịch Giỗ 12 Tháng Âm Lịch Dòng Họ', `
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
                <button type="button" class="mayhen_family_tree_pill_btn is-active" id="mayhenFtMemExportIcs">📅 Tải Lịch Nhắc Giỗ (.ics)</button>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtMemPrintBook">🖨 In Cuốn Gia Phả Kèm Bảng Giỗ</button>
            </div>
            ${groupsHtml}
        `);

        toolModalBodyEl.querySelector('#mayhenFtMemExportIcs')?.addEventListener('click', () => {
            downloadTextFile(exportMemorialsToIcs(state), `${slugifyFilename(state.title)}-lich-gio.ics`, 'text/calendar;charset=utf-8');
            showToast('Đã tải tệp Lịch Giỗ (.ics) nạp Google / Apple Calendar!');
        });
        toolModalBodyEl.querySelector('#mayhenFtMemPrintBook')?.addEventListener('click', () => {
            openPrintBookWindow(state);
        });
        toolModalBodyEl.querySelectorAll('[data-mem-jump]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const mid = btn.dataset.memJump;
                closeToolModal();
                state.selectedId = mid;
                focusMemberOnCanvas(mid);
                openMemberDrawer(mid);
            });
        });
    }

    /** 6. TRA CỨU XƯNG HÔ 9 ĐỜI & ĐỐI CHIẾU 3 MIỀN (BẮC – TRUNG – NAM) + TỪ ĐIỂN TRA TÊN 3 MIỀN */
    function openKinshipModal(defaultAId = null, initialTab = 'tree') {
        const sorted = state.members.slice().sort((a, b) => Number(a.generation || 1) - Number(b.generation || 1));
        const initA = defaultAId || state.selectedId || sorted[0]?.id || '';
        const initB = (sorted.find((x) => x.id !== initA) || sorted[0])?.id || '';

        const makeOptions = (selId) => sorted
            .map((m) => `<option value="${escapeHtml(m.id)}" ${m.id === selId ? 'selected' : ''}>Đời ${m.generation || 1} — ${escapeHtml(m.name)}</option>`)
            .join('');

        openToolModal('🧭 Tra Xưng Hô 3 Miền (Bắc – Trung – Nam)', `
            <div class="mayhen_ft_reg3_tabs" role="tablist">
                <button type="button" class="mayhen_ft_reg3_tab ${initialTab === 'tree' ? 'is-active' : ''}" data-kin-tab="tree">
                    Tra trên cây gia phả
                </button>
                <button type="button" class="mayhen_ft_reg3_tab ${initialTab === 'glossary' ? 'is-active' : ''}" data-kin-tab="glossary">
                    Từ điển tra tên 3 miền (${VIETNAMESE_KINSHIP_3_REGIONS_GLOSSARY.length})
                </button>
            </div>

            <div id="kinPanelTree" ${initialTab === 'tree' ? '' : 'hidden'}>
                <p class="mayhen_ft_reg3_lead">
                    Tự động tính quan hệ Cửu Tộc (Nội/Ngoại, Dâu/Rể, thứ bậc sinh) và đối chiếu cách gọi chuẩn cả 3 miền <strong>Bắc – Trung – Nam</strong>.
                </p>
                <div class="mayhen_ft_reg3_picker">
                    <div class="mayhen_family_tree_field" style="margin:0;">
                        <label>Người thứ nhất (A)</label>
                        <select id="kinSelA" class="mayhen_family_tree_select">${makeOptions(initA)}</select>
                    </div>
                    <button type="button" class="mayhen_family_tree_pill_btn" id="kinSwapBtn" title="Đảo chiều A ↔ B" style="margin-bottom:2px;">⇄</button>
                    <div class="mayhen_family_tree_field" style="margin:0;">
                        <label>Người thứ hai (B)</label>
                        <select id="kinSelB" class="mayhen_family_tree_select">${makeOptions(initB)}</select>
                    </div>
                </div>
                <div id="kinResultBox"></div>
            </div>

            <div id="kinPanelGlossary" ${initialTab === 'glossary' ? '' : 'hidden'}>
                <div class="mayhen_ft_reg3_search_wrap">
                    <input type="search" id="kinGlossarySearch" class="mayhen_family_tree_input" placeholder="Tìm nhanh danh xưng 3 miền (VD: O, Mạ, Tía, Anh Hai, Thím, Mợ, Dượng, Cố, Sơ...)" autocomplete="off">
                </div>
                <div id="kinGlossaryList" class="mayhen_ft_reg3_glossary_list"></div>
            </div>
        `);

        const selA = toolModalBodyEl.querySelector('#kinSelA');
        const selB = toolModalBodyEl.querySelector('#kinSelB');
        const resBox = toolModalBodyEl.querySelector('#kinResultBox');
        const panelTree = toolModalBodyEl.querySelector('#kinPanelTree');
        const panelGlossary = toolModalBodyEl.querySelector('#kinPanelGlossary');
        const glossarySearch = toolModalBodyEl.querySelector('#kinGlossarySearch');
        const glossaryList = toolModalBodyEl.querySelector('#kinGlossaryList');

        toolModalBodyEl.querySelectorAll('[data-kin-tab]').forEach((tabBtn) => {
            tabBtn.addEventListener('click', () => {
                const target = tabBtn.getAttribute('data-kin-tab');
                toolModalBodyEl.querySelectorAll('[data-kin-tab]').forEach((b) => b.classList.toggle('is-active', b === tabBtn));
                if (panelTree) panelTree.hidden = target !== 'tree';
                if (panelGlossary) panelGlossary.hidden = target !== 'glossary';
            });
        });

        const renderGlossary = (keyword = '') => {
            if (!glossaryList) return;
            const q = normalizeViSearch(keyword);
            const filtered = VIETNAMESE_KINSHIP_3_REGIONS_GLOSSARY.filter((row) => {
                if (!q) return true;
                return normalizeViSearch(`${row.relation} ${row.bac} ${row.trung} ${row.nam} ${row.note}`).includes(q);
            });

            if (filtered.length === 0) {
                glossaryList.innerHTML = '<div class="mayhen_ft_empty_note">Không tìm thấy danh xưng phù hợp với từ khóa vừa nhập.</div>';
                return;
            }

            glossaryList.innerHTML = filtered.map((row) => `
                <div class="mayhen_ft_reg3_gloss_row">
                    <div class="mayhen_ft_reg3_gloss_rel">${escapeHtml(row.relation)}</div>
                    <div class="mayhen_ft_reg3_gloss_cols">
                        <div><span>Miền Bắc</span><strong>${escapeHtml(row.bac)}</strong></div>
                        <div><span>Miền Trung</span><strong>${escapeHtml(row.trung)}</strong></div>
                        <div><span>Miền Nam</span><strong>${escapeHtml(row.nam)}</strong></div>
                    </div>
                    ${row.note ? `<p class="mayhen_ft_reg3_gloss_note">${escapeHtml(row.note)}</p>` : ''}
                </div>
            `).join('');
        };

        glossarySearch?.addEventListener('input', () => renderGlossary(glossarySearch.value));
        renderGlossary('');

        const updateKinshipResult = () => {
            const res = calculateVietnameseKinship(state.members, selA.value, selB.value);
            const reg = mapKinshipToThreeRegions(res);
            const mA = getMember(selA.value);
            const mB = getMember(selB.value);
            const nameA = escapeHtml(mA?.name || 'A');
            const nameB = escapeHtml(mB?.name || 'B');
            const summaryHtml = escapeHtml(res.summary).replace(/\*\*(.+?)\*\*/g, '<strong style="color:#85182A;">$1</strong>');

            resBox.innerHTML = `
                <div class="mayhen_ft_reg3_summary_box">
                    <span class="mayhen_family_tree_gen_pill" style="margin-bottom:8px; display:inline-block;">${escapeHtml(res.category)}</span>
                    <p class="mayhen_ft_reg3_summary_text">${summaryHtml}</p>

                    <div class="mayhen_ft_reg3_grid">
                        <div class="mayhen_ft_reg3_col">
                            <div class="mayhen_ft_reg3_col_head">Miền Bắc</div>
                            <div class="mayhen_ft_reg3_pair">
                                <small>${nameA} gọi ${nameB}:</small>
                                <strong>${escapeHtml(reg.bac.aCallsB)}</strong>
                            </div>
                            <div class="mayhen_ft_reg3_pair">
                                <small>${nameB} gọi ${nameA}:</small>
                                <strong>${escapeHtml(reg.bac.bCallsA)}</strong>
                            </div>
                        </div>
                        <div class="mayhen_ft_reg3_col">
                            <div class="mayhen_ft_reg3_col_head">Miền Trung</div>
                            <div class="mayhen_ft_reg3_pair">
                                <small>${nameA} gọi ${nameB}:</small>
                                <strong>${escapeHtml(reg.trung.aCallsB)}</strong>
                            </div>
                            <div class="mayhen_ft_reg3_pair">
                                <small>${nameB} gọi ${nameA}:</small>
                                <strong>${escapeHtml(reg.trung.bCallsA)}</strong>
                            </div>
                        </div>
                        <div class="mayhen_ft_reg3_col">
                            <div class="mayhen_ft_reg3_col_head">Miền Nam</div>
                            <div class="mayhen_ft_reg3_pair">
                                <small>${nameA} gọi ${nameB}:</small>
                                <strong>${escapeHtml(reg.nam.aCallsB)}</strong>
                            </div>
                            <div class="mayhen_ft_reg3_pair">
                                <small>${nameB} gọi ${nameA}:</small>
                                <strong>${escapeHtml(reg.nam.bCallsA)}</strong>
                            </div>
                        </div>
                    </div>

                    <p class="mayhen_ft_reg3_note">${escapeHtml(reg.note)}</p>

                    ${res.pathIds.length > 0 ? `
                        <button type="button" class="mayhen_family_tree_btn_primary mayhen_family_tree_full_btn" id="kinHighlightOnTreeBtn">
                            ✨ Chiếu Sáng Đường Quan Hệ Trên Cây (${res.pathIds.length} người)
                        </button>` : ''}
                </div>
            `;

            resBox.querySelector('#kinHighlightOnTreeBtn')?.addEventListener('click', () => {
                state.kinshipHighlightIds = new Set(res.pathIds);
                closeToolModal();
                if (state.layout_mode !== 'vertical' && state.layout_mode !== 'horizontal') {
                    setLayoutMode('vertical');
                } else {
                    renderAll();
                }
                fitTreeToViewport();
                showToast(`Đang chiếu sáng đường quan hệ giữa ${mA?.name} và ${mB?.name}.`);
            });
        };

        selA.addEventListener('change', updateKinshipResult);
        selB.addEventListener('change', updateKinshipResult);
        toolModalBodyEl.querySelector('#kinSwapBtn')?.addEventListener('click', () => {
            const tmp = selA.value;
            selA.value = selB.value;
            selB.value = tmp;
            updateKinshipResult();
        });
        updateKinshipResult();
    }

    /** 6B. KIỂM TRA PHẠM HÚY & GỢI Ý ĐẶT TÊN CON CHÁU THEO CHỮ LÓT DÒNG HỌ */
    function openTabooNamingModal() {
        const defaultSurname = (state.family_surname || '').trim() || 'Nguyễn';
        openToolModal('📜 Kiểm Tra Phạm Húy & Đặt Tên Con Cháu', `
            <p class="mayhen_ft_reg3_lead">
                Nhập tên dự kiến đặt cho con cháu để đối chiếu tự động với tên thật, tên húy / tên tự của toàn bộ tổ tiên trong gia phả (tránh phạm húy theo phong tục Việt Nam).
            </p>
            <div class="mayhen_ft_reg3_search_wrap">
                <input type="text" id="tabooNameInput" class="mayhen_family_tree_input" placeholder="Nhập họ tên dự kiến (VD: ${escapeHtml(defaultSurname)} Minh Khang)..." autocomplete="off">
            </div>
            <div id="tabooResultBox"></div>
        `);

        const inputEl = toolModalBodyEl.querySelector('#tabooNameInput');
        const outEl = toolModalBodyEl.querySelector('#tabooResultBox');

        const renderTaboo = () => {
            const r = checkAncestralTabooName(state.members, inputEl?.value || '');
            const middleHtml = r.popularMiddleNames.length > 0
                ? `<div class="mayhen_ft_taboo_middles">
                        <span>Chữ lót (tên đệm) phổ biến trong dòng họ:</span>
                        <div class="mayhen_ft_taboo_chips">
                            ${r.popularMiddleNames.map((item) => `<button type="button" class="mayhen_ft_taboo_chip" data-mid="${escapeHtml(item.middle)}">${escapeHtml(item.middle)} (${item.count})</button>`).join('')}
                        </div>
                   </div>`
                : '';

            if (!r.candidateName) {
                outEl.innerHTML = `
                    <div class="mayhen_ft_taboo_status is-neutral">
                        <strong>Sẵn sàng tra cứu trên ${state.members.length} thành viên</strong>
                        <p>Gõ họ tên hoặc tên gọi dự kiến để kiểm tra ngay có trùng tên các cụ đời trên hay không.</p>
                    </div>
                    ${middleHtml}
                `;
            } else {
                const statusMap = {
                    safe: { cls: 'is-safe', title: '✓ An toàn — Không phạm húy tổ tiên', desc: `Tên "${r.candidateName}" không trùng tên thật hay tên tự/húy của bất kỳ thành viên nào trong gia phả.` },
                    low: { cls: 'is-warn', title: 'Lưu ý nhẹ — Trùng tên gọi với người cùng/dưới đời', desc: `Tên "${r.candidateGiven}" trùng tên gọi với thành viên đang còn sống trong cây.` },
                    medium: { cls: 'is-warn', title: 'Cần cân nhắc — Trùng tên gọi bậc tiền bối', desc: `Tên gọi "${r.candidateGiven}" trùng với bậc tiền bối / người đã khuất trong gia phả.` },
                    high: { cls: 'is-danger', title: 'Cảnh báo phạm húy — Trùng họ tên hoặc tên tự/húy', desc: `Phát hiện trùng khớp trực tiếp với tên thật hoặc tên húy/tự trong gia phả.` },
                };
                const st = statusMap[r.severity] || statusMap.safe;
                const renderList = (title, arr) => arr.length === 0 ? '' : `
                    <div class="mayhen_ft_taboo_group">
                        <h5>${title} (${arr.length})</h5>
                        ${arr.map((m) => `
                            <div class="mayhen_ft_taboo_row">
                                <div>
                                    <strong>${escapeHtml(m.name)}</strong>
                                    <small>Đời ${m.generation || 1}${m.courtesy_name ? ` • Tên tự/húy: ${escapeHtml(m.courtesy_name)}` : ''} • ${m.is_alive ? 'Còn sống' : 'Đã mất'}</small>
                                </div>
                                <button type="button" class="mayhen_family_tree_pill_btn" data-jump-member="${escapeHtml(m.id)}">Xem</button>
                            </div>
                        `).join('')}
                    </div>
                `;

                outEl.innerHTML = `
                    <div class="mayhen_ft_taboo_status ${st.cls}">
                        <strong>${st.title}</strong>
                        <p>${escapeHtml(st.desc)}</p>
                    </div>
                    ${renderList('Trùng khớp toàn bộ họ tên', r.exactMatches)}
                    ${renderList('Trùng tên húy / tên tự / pháp danh', r.courtesyMatches)}
                    ${renderList('Trùng tên gọi chính', r.givenMatches)}
                    ${middleHtml}
                `;
            }

            outEl.querySelectorAll('[data-mid]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!inputEl) return;
                    const mid = btn.getAttribute('data-mid') || '';
                    inputEl.value = `${defaultSurname} ${mid} `;
                    inputEl.focus();
                    renderTaboo();
                });
            });
            outEl.querySelectorAll('[data-jump-member]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const mid = btn.getAttribute('data-jump-member');
                    closeToolModal();
                    if (mid) openMemberDrawer(mid);
                });
            });
        };

        inputEl?.addEventListener('input', renderTaboo);
        renderTaboo();
    }

    /** 6C. DÒNG THỜI GIAN LỊCH SỬ DÒNG HỌ (FAMILY TIMELINE) */
    function openTimelineModal() {
        const allItems = buildFamilyTimeline(state.members, state.chronicle?.events || []);
        openToolModal('⏳ Dòng Thời Gian Lịch Sử Dòng Họ', `
            <p class="mayhen_ft_reg3_lead">
                Tự động xâu chuỗi toàn bộ mốc sinh, mốc giỗ và sự kiện phả ký của dòng họ theo dòng chảy thời gian (${allItems.length} sự kiện).
            </p>
            <div class="mayhen_ft_reg3_tabs" id="timelineFilterTabs">
                <button type="button" class="mayhen_ft_reg3_tab is-active" data-tl-filter="all">Tất cả (${allItems.length})</button>
                <button type="button" class="mayhen_ft_reg3_tab" data-tl-filter="birth">Ngày sinh</button>
                <button type="button" class="mayhen_ft_reg3_tab" data-tl-filter="death">Ngày mất / Giỗ</button>
                <button type="button" class="mayhen_ft_reg3_tab" data-tl-filter="chronicle">Sự kiện phả ký</button>
            </div>
            <div id="timelineListBox" class="mayhen_ft_timeline_list"></div>
        `);

        const listBox = toolModalBodyEl.querySelector('#timelineListBox');
        const renderTl = (filterType = 'all') => {
            const rows = filterType === 'all' ? allItems : allItems.filter((it) => it.type === filterType);
            if (rows.length === 0) {
                listBox.innerHTML = '<div class="mayhen_ft_empty_note">Chưa có mốc năm dương lịch nào cho nhóm này. Hãy bổ sung năm sinh/năm mất cho thành viên.</div>';
                return;
            }
            listBox.innerHTML = rows.map((it) => `
                <div class="mayhen_ft_timeline_item">
                    <div class="mayhen_ft_timeline_year">${it.year ? escapeHtml(String(it.year)) : '—'}</div>
                    <div class="mayhen_ft_timeline_body">
                        <span class="mayhen_ft_timeline_tag">${escapeHtml(it.typeLabel)}</span>
                        <strong>${escapeHtml(it.title)}</strong>
                        ${it.subtitle ? `<p>${escapeHtml(it.subtitle)}</p>` : ''}
                    </div>
                    ${it.memberId ? `<button type="button" class="mayhen_family_tree_pill_btn" data-tl-member="${escapeHtml(it.memberId)}">Hồ sơ</button>` : ''}
                </div>
            `).join('');

            listBox.querySelectorAll('[data-tl-member]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = btn.getAttribute('data-tl-member');
                    closeToolModal();
                    if (id) openMemberDrawer(id);
                });
            });
        };

        toolModalBodyEl.querySelectorAll('[data-tl-filter]').forEach((btn) => {
            btn.addEventListener('click', () => {
                toolModalBodyEl.querySelectorAll('[data-tl-filter]').forEach((b) => b.classList.toggle('is-active', b === btn));
                renderTl(btn.getAttribute('data-tl-filter') || 'all');
            });
        });
        renderTl('all');
    }

    /** 6D. TẬP TRUNG CHI / NHÁNH (FOCUS SUBTREE) */
    function openBranchFocusModal() {
        const sorted = state.members.slice().sort((a, b) => Number(a.generation || 1) - Number(b.generation || 1));
        const initId = state.selectedId || sorted[0]?.id || '';
        const options = sorted
            .map((m) => `<option value="${escapeHtml(m.id)}" ${m.id === initId ? 'selected' : ''}>Đời ${m.generation || 1} — ${escapeHtml(m.name)}${m.clan_branch ? ` (${escapeHtml(m.clan_branch)})` : ''}</option>`)
            .join('');

        openToolModal('🌿 Tập Trung Chi / Nhánh Trên Phả Đồ', `
            <p class="mayhen_ft_reg3_lead">
                Chọn 1 thành viên làm gốc để chiếu sáng toàn bộ <strong>hậu duệ nhánh này</strong> hoặc <strong>tổ tiên trực hệ</strong> (rất hữu ích khi dòng họ có đông người).
            </p>
            <div class="mayhen_family_tree_field">
                <label>Chọn thành viên làm gốc</label>
                <select id="branchFocusSelect" class="mayhen_family_tree_select">${options}</select>
            </div>
            <div class="mayhen_ft_branch_actions">
                <button type="button" class="mayhen_family_tree_btn_primary" id="branchFocusDescBtn">🌿 Chiếu Sáng Toàn Bộ Hậu Duệ Nhánh</button>
                <button type="button" class="mayhen_family_tree_btn_gold" id="branchFocusAncBtn">🏛️ Chiếu Sáng Tổ Tiên Trực Hệ</button>
                <button type="button" class="mayhen_family_tree_btn_outline" id="branchFocusClearBtn">↺ Bỏ Chiếu Sáng (Xem Toàn Cây)</button>
            </div>
        `);

        const sel = toolModalBodyEl.querySelector('#branchFocusSelect');
        const applyFocus = (mode) => {
            const rootId = sel?.value;
            const ids = collectBranchMemberIds(state.members, rootId, mode);
            const rootMember = getMember(rootId);
            state.kinshipHighlightIds = new Set(ids);
            closeToolModal();
            if (state.layout_mode !== 'vertical' && state.layout_mode !== 'horizontal') {
                setLayoutMode('vertical');
            } else {
                renderAll();
            }
            fitTreeToViewport();
            showToast(mode === 'ancestors'
                ? `Đang chiếu sáng ${ids.length} bậc tổ tiên trực hệ của ${rootMember?.name || ''}.`
                : `Đang chiếu sáng nhánh ${rootMember?.name || ''} (${ids.length} thành viên).`);
        };

        toolModalBodyEl.querySelector('#branchFocusDescBtn')?.addEventListener('click', () => applyFocus('descendants'));
        toolModalBodyEl.querySelector('#branchFocusAncBtn')?.addEventListener('click', () => applyFocus('ancestors'));
        toolModalBodyEl.querySelector('#branchFocusClearBtn')?.addEventListener('click', () => {
            state.kinshipHighlightIds = new Set();
            closeToolModal();
            renderAll();
            showToast('Đã hiển thị lại toàn bộ phả đồ.');
        });
    }

    // =========================================================================
    // MOBILE APP-SHELL: SIDEBAR SHEET, QUICK-ADD SHEET & DANH MỤC 1-CHẠM
    // =========================================================================
    function openMobileSidebar(tabName = 'members') {
        if (!sidebarEl) return;
        sidebarEl.classList.add('is-mobile-open');
        switchSidebarTab(tabName);
    }

    function closeMobileSidebar() {
        sidebarEl?.classList.remove('is-mobile-open');
    }

    function switchSidebarTab(tabName) {
        document.querySelectorAll('.mayhen_family_tree_tab_btn').forEach((b) => {
            b.classList.toggle('is-active', b.dataset.tab === tabName);
        });
        document.querySelectorAll('.mayhen_family_tree_tab_panel').forEach((p) => {
            p.classList.toggle('is-active', p.dataset.panel === tabName);
        });
    }

    function openMobileQuickAddModal() {
        const sel = getMember(state.selectedId) || state.members[0];
        openToolModal(`➕ Thêm Nhanh Cho ${sel ? sel.name : 'Gia Phả'}`, `
            <p style="font-size:12.5px; color:#5C5349; margin:0 0 12px;">
                Đang chọn: <strong style="color:var(--mh-ft-primary);">${escapeHtml(sel?.name || 'Chưa chọn')}</strong> (Đời ${sel?.generation || 1})
            </p>
            <div class="mayhen_family_tree_mmenu_grid">
                <button type="button" class="mayhen_family_tree_mmenu_tile is-primary" data-mqa="child"><span>👶</span>Thêm Con</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mqa="spouse"><span>⚭</span>Vợ / Chồng</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mqa="parent"><span>👴</span>Cha / Mẹ</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mqa="sibling"><span>🧑‍🤝‍🧑</span>Anh / Chị / Em</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mqa="founder"><span>🌱</span>Thủy Tổ mới</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mqa="import"><span>📥</span>Nhập Excel</button>
            </div>
        `);

        toolModalBodyEl.querySelectorAll('[data-mqa]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const act = btn.dataset.mqa;
                closeToolModal();
                if (act === 'import') openImportModal();
                else addRelative(sel?.id, act);
            });
        });
    }

    function openCurrentTreeCollaboratorsModal() {
        if (!state.can_manage_collaborators || !state.collaborators_url) {
            showToast('Hãy xuất bản link gia phả thật trước khi thêm tài khoản con cháu.');
            return;
        }
        openSharedCollaboratorsModal({
            apiUrl: state.collaborators_url,
            treeTitle: state.title,
            toolModalEl,
            toolModalBoxEl,
            toolModalTitleEl,
            toolModalBodyEl,
            notify: showToast,
            onListChanged: (items) => {
                const cntEl = document.getElementById('mayhenFtSidebarCollabCount');
                if (cntEl) cntEl.textContent = `${items.length} người`;
            },
        });
    }

    function openMobileCategoryMenu() {
        const tiles = isStudio
            ? `
                <button type="button" class="mayhen_family_tree_mmenu_tile is-primary" data-mm="preview"><span>👁</span>Xem Bản Đẹp</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile is-primary" data-mm="export"><span>📦</span>Xuất &amp; In A0</button>
                ${state.can_manage_collaborators ? '<button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="collaborators"><span>👥</span>Phân Quyền</button>' : ''}
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="tab:info"><span>🎨</span>Họ &amp; 6 Mẫu</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="tab:chronicle"><span>📜</span>Phả Ký</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="anniversary"><span>🕯️</span>Lịch Giỗ</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="kinship"><span>🧭</span>Xưng Hô 9 Đời</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="analytics"><span>📊</span>Thống Kê &amp; Lỗi</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="directory"><span>📋</span>Bảng Danh Bạ</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="import"><span>📥</span>Nhập CSV/GED</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile is-primary" data-mm="tab:publish"><span>✦</span>Link Thật</button>
            `
            : `
                <button type="button" class="mayhen_family_tree_mmenu_tile is-primary" data-mm="export"><span>📦</span>Xuất &amp; In A0</button>
                ${state.can_manage_collaborators ? '<button type="button" class="mayhen_family_tree_mmenu_tile is-primary" data-mm="collaborators"><span>👥</span>Phân Quyền</button>' : ''}
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="toggle-cards"><span>🎨</span>Phân Màu Đời</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="layout:vertical"><span>🏮</span>Tranh Phả Đồ</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="layout:fan"><span>🌀</span>Quạt Tròn</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="layout:chronicle"><span>📖</span>Cuốn Phả Ký</button>
                <button type="button" class="mayhen_family_tree_mmenu_tile" data-mm="analytics"><span>📊</span>Thống Kê</button>
            `;

        openToolModal('📂 Danh Mục Tính Năng Gia Phả', `
            <div class="mayhen_family_tree_mmenu_grid">${tiles}</div>
        `);

        toolModalBodyEl.querySelectorAll('[data-mm]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const cmd = btn.dataset.mm;
                closeToolModal();
                if (cmd.startsWith('tab:')) openMobileSidebar(cmd.slice(4));
                else if (cmd.startsWith('layout:')) setLayoutMode(cmd.slice(7));
                else if (cmd === 'preview') openHeritagePreviewModal();
                else if (cmd === 'collaborators') openCurrentTreeCollaboratorsModal();
                else if (cmd === 'toggle-cards') toggleViewerHeritageCards();
                else if (cmd === 'toggle-heritage') toggleViewerHeritageMode();
                else if (cmd === 'export') openExportStudioModal();
                else if (cmd === 'import') openImportModal();
                else if (cmd === 'anniversary') openAnniversaryModal();
                else if (cmd === 'kinship') openKinshipModal();
                else if (cmd === 'analytics') openAnalyticsModal();
                else if (cmd === 'directory') openDirectoryModal();
            });
        });
    }

    // =========================================================================
    // ĐỒNG BỘ INPUT SIDEBAR & XUẤT BẢN LINK THẬT
    // =========================================================================
    function syncSidebarInputsFromState() {
        const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val ?? ''; };
        const setChk = (id, val) => { const el = document.getElementById(id); if (el) el.checked = Boolean(val); };

        setVal('mayhenFtTitleInput', state.title);
        setVal('mayhenFtSurnameInput', state.family_surname);
        setVal('mayhenFtHallInput', state.ancestral_hall);
        setVal('mayhenFtIntroInput', state.intro_chronicle);
        setVal('mayhenFtRulesInput', state.clan_rules);

        const s = state.settings || {};
        setVal('mayhenFtFoundedYearInput', s.founded_year);
        setVal('mayhenFtCompilerInput', s.compiler_name);
        setVal('mayhenFtHallMapInput', s.ancestral_hall_map);
        setVal('mayhenFtMottoInput', s.scroll_motto);
        setVal('mayhenFtMottoSubInput', s.scroll_sub);
        setVal('mayhenFtCoupletLeftInput', s.couplet_left);
        setVal('mayhenFtCoupletRightInput', s.couplet_right);
        setVal('mayhenFtLineStyleSelect', s.line_style);
        setVal('mayhenFtDensitySelect', s.node_density);
        setChk('mayhenFtToggleAvatars', s.show_avatars);
        setChk('mayhenFtToggleDates', s.show_dates);
        setChk('mayhenFtToggleAnniversary', s.show_anniversary);
        setChk('mayhenFtToggleTitles', s.show_titles);
        setChk('mayhenFtToggleBranches', s.show_branches);
        setChk('mayhenFtToggleRuler', s.show_gen_ruler);
        setChk('mayhenFtToggleScroll', s.show_scroll_banner);
        setChk('mayhenFtToggleCouplets', s.show_couplets);
    }

    async function handlePublish() {
        syncOpenDrawerFormToState();
        if (!state.can_create_real_link) {
            saveDraft(true);
            premiumModalEl?.classList.add('is-open');
            return;
        }
        const btn = document.getElementById('mayhenFtPublishBtn');
        const resultEl = document.getElementById('mayhenFtPublishResult');
        const url = btn?.dataset.publishUrl;
        if (!url) return;

        const vis = document.getElementById('mayhenFtVisibilitySelect')?.value || 'public';
        const pwd = document.getElementById('mayhenFtPasswordInput')?.value || '';
        if (vis === 'password' && pwd.length < 4 && !state.id) {
            showToast('Mật khẩu bảo vệ gia phả cần tối thiểu 4 ký tự.');
            return;
        }

        btn.disabled = true;
        btn.textContent = '⏳ Đang lưu & tạo link thật...';

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    tree_id: state.id,
                    title: state.title,
                    family_surname: state.family_surname,
                    ancestral_hall: state.ancestral_hall,
                    intro_chronicle: state.intro_chronicle,
                    clan_rules: state.clan_rules,
                    template_style: state.template_style,
                    layout_mode: state.layout_mode,
                    visibility: vis,
                    access_password: pwd || null,
                    settings: state.settings,
                    members: state.members,
                }),
            });

            const data = await res.json();
            if (res.status === 401 || data.code === 'PREMIUM_PLAN_REQUIRED') {
                saveDraft();
                premiumModalEl?.classList.add('is-open');
                return;
            }
            if (!res.ok || !data.success) {
                showToast(data.message || 'Không thể lưu gia phả. Vui lòng thử lại.');
                return;
            }

            const prevStorageKey = getDraftStorageKey();
            state.id = data.tree_id || state.id;
            state.slug = data.slug || state.slug;
            if (data.can_manage_collaborators && data.collaborators_url) {
                state.can_manage_collaborators = true;
                state.collaborators_url = data.collaborators_url;
                const openCollabBtn = document.getElementById('mayhenFtOpenCollabFromSidebar');
                if (openCollabBtn) openCollabBtn.disabled = false;
                const hintEl = document.getElementById('mayhenFtSidebarCollabHint');
                if (hintEl) {
                    hintEl.innerHTML = 'Nhập <strong>Email tài khoản Mây Hẹn</strong> của con cháu (bắt buộc đã đăng ký) để cấp quyền <strong>Chỉ Xem</strong> hoặc <strong>Xem &amp; Sửa</strong>. Số điện thoại chỉ là phụ, không bắt buộc.';
                }
            }
            const shareUrl = data.public_url || '';
            try {
                localStorage.removeItem(prevStorageKey);
                localStorage.removeItem(getDraftStorageKey());
                localStorage.removeItem(DRAFT_STORAGE_KEY);
                localStorage.removeItem(LEGACY_DRAFT_KEY);
            } catch {
                // Bỏ qua
            }
            hasOpenDrawerUnsavedEdits = false;
            hasPendingAutosave = false;
            sessionBaselineFingerprint = computeStateFingerprint();
            lastPersistedFingerprint = sessionBaselineFingerprint;
            lastSavedTimeLabel = formatClockNow();
            updateAutosaveBadge('cloud', `Đã lưu ${lastSavedTimeLabel}`);

            if (resultEl && shareUrl) {
                resultEl.hidden = false;
                resultEl.innerHTML = `
                    <strong style="color:#1E4D3B; display:block; margin-bottom:6px;">✓ ${escapeHtml(data.message || 'Xuất bản gia phả thành công!')}</strong>
                    <div style="word-break:break-all; font-size:12px; margin-bottom:8px;">
                        <a href="${escapeHtml(shareUrl)}" target="_blank" rel="noopener noreferrer" style="color:var(--mh-ft-primary); font-weight:700;">${escapeHtml(shareUrl)}</a>
                    </div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <button type="button" class="mayhen_family_tree_pill_btn is-active" id="mayhenFtCopyShareUrl">📋 Sao chép Link</button>
                        <a href="${escapeHtml(shareUrl)}" target="_blank" rel="noopener noreferrer" class="mayhen_family_tree_pill_btn">↗ Mở Xem Ngay</a>
                        ${state.can_manage_collaborators ? '<button type="button" class="mayhen_family_tree_pill_btn is-heritage-preview" id="mayhenFtResultOpenCollab">👥 Phân Quyền Con Cháu</button>' : ''}
                    </div>
                `;
                resultEl.querySelector('#mayhenFtCopyShareUrl')?.addEventListener('click', () => {
                    navigator.clipboard?.writeText(shareUrl);
                    showToast('Đã sao chép đường dẫn gia phả vào bộ nhớ tạm!');
                });
                resultEl.querySelector('#mayhenFtResultOpenCollab')?.addEventListener('click', openCurrentTreeCollaboratorsModal);
            }
            showToast(data.message || '✦ Đã xuất bản link gia phả thật thành công!');
        } catch {
            showToast('Lỗi kết nối mạng khi lưu gia phả. Dữ liệu nháp vẫn được giữ an toàn.');
        } finally {
            btn.disabled = false;
            btn.textContent = state.id ? '💾 Cập Nhật Link Gia Phả Thật' : '✦ Xuất Bản & Tạo Link Thật';
        }
    }

    // =========================================================================
    // BIND EVENTS TOÀN CỤC (DESKTOP + MOBILE + KEYBOARD SHORTCUTS)
    // =========================================================================
    function bindGlobalEvents() {
        // Thu gọn / mở rộng Sidebar Desktop hoặc mở Sheet Mobile
        document.getElementById('mayhenFtToggleSidebarBtn')?.addEventListener('click', () => {
            if (window.innerWidth <= 991) {
                if (sidebarEl?.classList.contains('is-mobile-open')) closeMobileSidebar();
                else openMobileSidebar('info');
            } else {
                appEl.classList.toggle('is-sidebar-collapsed');
                setTimeout(drawMinimap, 260);
            }
        });
        document.getElementById('mayhenFtSidebarMobileClose')?.addEventListener('click', closeMobileSidebar);

        // Tabs Sidebar
        document.querySelectorAll('.mayhen_family_tree_tab_btn').forEach((btn) => {
            btn.addEventListener('click', () => switchSidebarTab(btn.dataset.tab));
        });

        // 4 Chế độ xem (Đứng / Ngang / Quạt Tròn / Phả Ký) — đồng bộ cả Desktop & Mobile Strip
        document.querySelectorAll('[data-layout-btn]').forEach((btn) => {
            btn.addEventListener('click', () => setLayoutMode(btn.dataset.layoutBtn));
        });

        // Menu nhanh Tiện ích trên Toolbar (1 hàng gọn sạch)
        const toolsMenuBtn = document.getElementById('mayhenFtToolsMenuBtn');
        const toolsPopover = document.getElementById('mayhenFtToolsPopover');
        const toolsDropdown = document.getElementById('mayhenFtToolsDropdown');
        if (toolsMenuBtn && toolsPopover) {
            const setToolsMenuOpen = (open) => {
                toolsPopover.hidden = !open;
                toolsMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            };
            toolsMenuBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                setToolsMenuOpen(toolsPopover.hidden);
            });
            toolsPopover.addEventListener('click', (e) => {
                if (e.target.closest('button')) {
                    setToolsMenuOpen(false);
                }
            });
            document.addEventListener('click', (e) => {
                if (!toolsPopover.hidden && toolsDropdown && !toolsDropdown.contains(e.target)) {
                    setToolsMenuOpen(false);
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !toolsPopover.hidden) {
                    setToolsMenuOpen(false);
                    toolsMenuBtn.focus();
                }
            });
        }

        // 6 Theme Phả Đồ
        document.querySelectorAll('[data-theme-slug]').forEach((btn) => {
            btn.addEventListener('click', () => {
                pushHistory();
                state.template_style = btn.dataset.themeSlug;
                applyThemeClass();
                if (!state.id && window.history?.replaceState) {
                    try {
                        const nextUrl = new URL(window.location.href);
                        if (nextUrl.searchParams.has('mau')) {
                            nextUrl.searchParams.set('mau', state.template_style);
                            window.history.replaceState({}, '', nextUrl.toString());
                        }
                    } catch {
                        // Bỏ qua nếu trình duyệt hạn chế history API
                    }
                }
                saveDraft(true);
                renderAll();
                showToast(`Đã đổi phong cách: ${btn.querySelector('strong')?.textContent || ''}`);
            });
        });

        // Inputs thông tin chính & Hoành phi, Câu đối
        const bindInput = (id, setter) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('input', () => {
                setter(el.value);
                saveDraft();
                renderAll();
            });
        };
        bindInput('mayhenFtTitleInput', (v) => { state.title = v; });
        bindInput('mayhenFtSurnameInput', (v) => { state.family_surname = v; });
        bindInput('mayhenFtHallInput', (v) => { state.ancestral_hall = v; });
        bindInput('mayhenFtIntroInput', (v) => { state.intro_chronicle = v; });
        bindInput('mayhenFtRulesInput', (v) => { state.clan_rules = v; });
        bindInput('mayhenFtFoundedYearInput', (v) => { state.settings.founded_year = v; });
        bindInput('mayhenFtCompilerInput', (v) => { state.settings.compiler_name = v; });
        bindInput('mayhenFtHallMapInput', (v) => { state.settings.ancestral_hall_map = v; });
        bindInput('mayhenFtMottoInput', (v) => { state.settings.scroll_motto = v; });
        bindInput('mayhenFtMottoSubInput', (v) => { state.settings.scroll_sub = v; });
        bindInput('mayhenFtCoupletLeftInput', (v) => { state.settings.couplet_left = v; });
        bindInput('mayhenFtCoupletRightInput', (v) => { state.settings.couplet_right = v; });

        // Chọn nhanh Hoành phi / Câu đối preset
        document.getElementById('mayhenFtMottoPresetSelect')?.addEventListener('change', (e) => {
            const p = SCROLL_MOTTO_PRESETS[Number(e.target.value)];
            if (!p) return;
            pushHistory();
            state.settings.scroll_motto = p.motto;
            state.settings.scroll_sub = p.sub;
            syncSidebarInputsFromState();
            saveDraft();
            renderAll();
        });
        document.getElementById('mayhenFtCoupletPresetSelect')?.addEventListener('change', (e) => {
            const p = COUPLET_PRESETS[Number(e.target.value)];
            if (!p) return;
            pushHistory();
            state.settings.couplet_left = p.left;
            state.settings.couplet_right = p.right;
            syncSidebarInputsFromState();
            saveDraft();
            renderAll();
        });

        // Tùy chỉnh hiển thị (select & checkboxes)
        document.getElementById('mayhenFtLineStyleSelect')?.addEventListener('change', (e) => {
            state.settings.line_style = e.target.value;
            saveDraft();
            renderTreeCanvas();
        });
        document.getElementById('mayhenFtDensitySelect')?.addEventListener('change', (e) => {
            state.settings.node_density = e.target.value;
            saveDraft();
            renderTreeCanvas();
        });

        const toggleMap = [
            ['mayhenFtToggleAvatars', 'show_avatars'],
            ['mayhenFtToggleDates', 'show_dates'],
            ['mayhenFtToggleAnniversary', 'show_anniversary'],
            ['mayhenFtToggleTitles', 'show_titles'],
            ['mayhenFtToggleBranches', 'show_branches'],
            ['mayhenFtToggleRuler', 'show_gen_ruler'],
            ['mayhenFtToggleScroll', 'show_scroll_banner'],
            ['mayhenFtToggleCouplets', 'show_couplets'],
        ];
        toggleMap.forEach(([id, key]) => {
            document.getElementById(id)?.addEventListener('change', (e) => {
                state.settings[key] = Boolean(e.target.checked);
                saveDraft();
                renderAll();
            });
        });

        // Thêm Chi / Phái mới
        document.getElementById('mayhenFtAddBranchBtn')?.addEventListener('click', () => {
            const inp = document.getElementById('mayhenFtNewBranchName');
            const val = inp?.value.trim();
            if (!val) return;
            pushHistory();
            const paletteColors = ['#85182A', '#1E4D3B', '#1B3B5A', '#7C5A2B', '#6B21A8', '#0F766E'];
            const color = paletteColors[state.settings.branches.length % paletteColors.length];
            state.settings.branches.push({ name: val, color });
            inp.value = '';
            saveDraft();
            renderAll();
            showToast(`Đã thêm "${val}".`);
        });

        // Khởi tạo mẫu nhanh & Reset mẫu gốc
        document.getElementById('mayhenFtResetDraftBtn')?.addEventListener('click', () => {
            if (!window.confirm('Nạp lại mẫu chuẩn 4 đời đa thê (16 thành viên) và xóa thay đổi hiện tại?')) return;
            pushHistory();
            state.title = originalBootstrapSnapshot.title;
            state.family_surname = originalBootstrapSnapshot.family_surname;
            state.ancestral_hall = originalBootstrapSnapshot.ancestral_hall;
            state.intro_chronicle = originalBootstrapSnapshot.intro_chronicle;
            state.clan_rules = originalBootstrapSnapshot.clan_rules;
            state.settings = mergeSettings(originalBootstrapSnapshot.settings);
            state.members = originalBootstrapSnapshot.members.map((m) => ensureMemberShape(m));
            state.selectedId = state.members[0]?.id || null;
            state.focusRootId = null;
            state.branchFilter = '';
            state.collapsedIds.clear();
            state.kinshipHighlightIds.clear();
            localStorage.removeItem(getDraftStorageKey());
            localStorage.removeItem(DRAFT_STORAGE_KEY);
            localStorage.removeItem(LEGACY_DRAFT_KEY);
            sessionBaselineFingerprint = computeStateFingerprint();
            lastPersistedFingerprint = sessionBaselineFingerprint;
            hasPendingAutosave = false;
            hasOpenDrawerUnsavedEdits = false;
            updateAutosaveBadge('idle', 'Tự lưu 5s');
            syncSidebarInputsFromState();
            renderAll();
            fitTreeToViewport();
            showToast('↺ Đã nạp lại mẫu chuẩn 4 đời gốc.');
        });

        document.querySelectorAll('[data-quick-preset]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.dataset.quickPreset;
                const presetMembers = createQuickPresetMembers(key, state.family_surname);
                if (!presetMembers) return;
                if (!window.confirm('Áp dụng mẫu khởi tạo nhanh này sẽ thay thế danh sách thành viên hiện tại (có thể bấm Hoàn tác). Tiếp tục?')) return;
                pushHistory();
                state.members = presetMembers;
                state.selectedId = state.members[0]?.id || null;
                state.focusRootId = null;
                state.collapsedIds.clear();
                saveDraft();
                renderAll();
                fitTreeToViewport();
                showToast('Đã áp dụng bộ mẫu khởi tạo nhanh!');
            });
        });

        // Sidebar Tab 2 quick-add buttons
        document.querySelectorAll('[data-toolbar-add]').forEach((btn) => {
            btn.addEventListener('click', () => {
                addRelative(state.selectedId || state.members[0]?.id, btn.dataset.toolbarAdd);
                if (window.innerWidth <= 991) closeMobileSidebar();
            });
        });
        sidebarSearchEl?.addEventListener('input', () => {
            sidebarSearchQuery = sidebarSearchEl.value || '';
            renderSidebarMemberList();
        });
        document.getElementById('mayhenFtOpenDirectoryFromSidebar')?.addEventListener('click', () => {
            if (window.innerWidth <= 991) closeMobileSidebar();
            openDirectoryModal();
        });
        document.getElementById('mayhenFtQuickPrintBookBtn')?.addEventListener('click', () => {
            if (!openPrintBookWindow(state)) showToast('Hãy cho phép mở cửa sổ bật lên để in Sách A4.');
        });

        // Lọc Chi / Phái, Thoát Focus, Tắt Chiếu sáng Xưng hô
        stageBranchFilterEl?.addEventListener('change', () => {
            state.branchFilter = stageBranchFilterEl.value || '';
            renderAll();
            fitTreeToViewport();
        });
        resetFocusBtn?.addEventListener('click', () => {
            state.focusRootId = null;
            renderAll();
            fitTreeToViewport();
        });
        clearKinshipBtn?.addEventListener('click', () => {
            state.kinshipHighlightIds.clear();
            renderAll();
        });

        // Tìm kiếm nhanh trên Toolbar Desktop
        const searchInput = document.getElementById('mayhenFtSearchInput');
        const searchResults = document.getElementById('mayhenFtSearchResults');
        searchInput?.addEventListener('input', () => {
            const q = normalizeViSearch(searchInput.value);
            if (!q) {
                searchResults?.classList.remove('is-open');
                return;
            }
            const matches = state.members.filter((m) =>
                normalizeViSearch(`${m.name} ${m.courtesy_name} ${m.pseudonym} ${m.clan_branch}`).includes(q)
            ).slice(0, 10);
            if (!searchResults) return;
            searchResults.innerHTML = matches.length === 0
                ? '<div class="mayhen_family_tree_search_item">Không tìm thấy thành viên.</div>'
                : matches.map((m) => `<button type="button" class="mayhen_family_tree_search_item" data-search-hit="${escapeHtml(m.id)}"><strong>${escapeHtml(m.name)}</strong> <small>(Đời ${m.generation || 1}${m.clan_branch ? ` • ${escapeHtml(m.clan_branch)}` : ''})</small></button>`).join('');
            searchResults.classList.add('is-open');
            searchResults.querySelectorAll('[data-search-hit]').forEach((b) => {
                b.addEventListener('click', () => {
                    const hitId = b.dataset.searchHit;
                    searchResults.classList.remove('is-open');
                    searchInput.value = '';
                    state.selectedId = hitId;
                    renderTreeCanvas();
                    focusMemberOnCanvas(hitId);
                    openMemberDrawer(hitId);
                });
            });
        });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.mayhen_family_tree_search_box')) {
                searchResults?.classList.remove('is-open');
            }
        });

        // Nút công cụ (Desktop + Mobile Chip Strip)
        document.getElementById('mayhenFtBtnAnniversary')?.addEventListener('click', openAnniversaryModal);
        document.getElementById('mayhenFtBtnKinship')?.addEventListener('click', () => openKinshipModal());
        document.getElementById('mayhenFtBtnTaboo')?.addEventListener('click', openTabooNamingModal);
        document.getElementById('mayhenFtBtnTimeline')?.addEventListener('click', openTimelineModal);
        document.getElementById('mayhenFtBtnBranch')?.addEventListener('click', openBranchFocusModal);
        document.getElementById('mayhenFtBtnDirectory')?.addEventListener('click', openDirectoryModal);
        document.getElementById('mayhenFtBtnAnalytics')?.addEventListener('click', openAnalyticsModal);
        document.getElementById('mayhenFtBtnImport')?.addEventListener('click', openImportModal);
        document.getElementById('mayhenFtBtnExportStudio')?.addEventListener('click', openExportStudioModal);
        document.getElementById('mayhenFtExportPng')?.addEventListener('click', openExportStudioModal);
        document.getElementById('mayhenFtBtnPreviewHeritage')?.addEventListener('click', () => openHeritagePreviewModal());
        document.getElementById('mayhenFtStagePreviewBtn')?.addEventListener('click', () => openHeritagePreviewModal());
        document.getElementById('mayhenFtBtnCollaborators')?.addEventListener('click', openCurrentTreeCollaboratorsModal);
        document.getElementById('mayhenFtOpenCollabFromSidebar')?.addEventListener('click', openCurrentTreeCollaboratorsModal);
        toggleHeritageViewBtn?.addEventListener('click', toggleViewerHeritageMode);

        // Điều khiển Trình Chiếu Tranh Phả Đồ Hoàng Gia Chỉ Xem (KHÔNG kéo chuột — thu phóng bằng nút)
        viewerToggleCardsBtn?.addEventListener('click', toggleViewerHeritageCards);
        document.getElementById('mayhenFtViewerZoomIn')?.addEventListener('click', () => {
            state.viewerPosterZoom = Math.min(2.6, Number((state.viewerPosterZoom + 0.2).toFixed(2)));
            applyViewerPosterZoom();
        });
        document.getElementById('mayhenFtViewerZoomOut')?.addEventListener('click', () => {
            state.viewerPosterZoom = Math.max(0.5, Number((state.viewerPosterZoom - 0.2).toFixed(2)));
            applyViewerPosterZoom();
        });
        document.getElementById('mayhenFtViewerZoomFit')?.addEventListener('click', () => {
            state.viewerPosterZoom = 1;
            applyViewerPosterZoom();
        });
        if (isReadonlyPosterViewer) {
            window.addEventListener('resize', applyViewerPosterZoom);
        }

        // Điều khiển Overlay Xem Trước Bản Hoàng Gia trong Studio
        if (previewModalEl) {
            document.getElementById('mayhenFtPreviewClose')?.addEventListener('click', closeHeritagePreviewModal);
            previewModalEl.querySelectorAll('[data-preview-mode]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    previewState.mode = btn.dataset.previewMode === 'fan' ? 'fan' : 'poster';
                    previewState.zoom = 1;
                    previewModalEl.querySelectorAll('[data-preview-mode]').forEach((b) => {
                        b.classList.toggle('is-active', b.dataset.previewMode === previewState.mode);
                    });
                    if (previewToggleCardsBtn) previewToggleCardsBtn.hidden = false;
                    renderHeritagePreviewContent();
                });
            });
            previewToggleCardsBtn?.addEventListener('click', () => {
                previewState.heritageCards = !previewState.heritageCards;
                previewToggleCardsBtn.classList.toggle('is-active', previewState.heritageCards);
                previewToggleCardsBtn.textContent = previewState.heritageCards ? '🎨 Phân Màu Đời' : '⬜ Thẻ Trắng Cổ Điển';
                renderHeritagePreviewContent();
            });
            document.getElementById('mayhenFtPreviewZoomIn')?.addEventListener('click', () => {
                previewState.zoom = Math.min(2.6, Number((previewState.zoom + 0.2).toFixed(2)));
                applyPreviewZoom();
            });
            document.getElementById('mayhenFtPreviewZoomOut')?.addEventListener('click', () => {
                previewState.zoom = Math.max(0.5, Number((previewState.zoom - 0.2).toFixed(2)));
                applyPreviewZoom();
            });
            document.getElementById('mayhenFtPreviewZoomFit')?.addEventListener('click', () => {
                previewState.zoom = 1;
                applyPreviewZoom();
            });
            document.getElementById('mayhenFtPreviewDlPng')?.addEventListener('click', async () => {
                showToast('Đang kết xuất ảnh PNG 3x Bản Hoàng Gia...');
                try {
                    const assets = await preloadHeritageAssets();
                    const svg = previewState.mode === 'fan'
                        ? buildFanChartSvg(state, state.fanRootId, {
                            maxDepth: state.fanDepth,
                            spanDeg: state.fanSpan,
                            heritageArt: true,
                            heritageCards: previewState.heritageCards,
                            showScroll: state.settings.show_scroll_banner !== false,
                            showCouplets: state.settings.show_couplets !== false,
                            showSeal: true,
                            assets,
                        })
                        : buildPosterSvg(state, getCurrentTreeLayoutForExport(), {
                            layoutMode: state.layout_mode === 'horizontal' ? 'horizontal' : 'vertical',
                            heritageArt: true,
                            heritageCards: previewState.heritageCards,
                            assets,
                        });
                    const res = await exportSvgToPng(svg, `${slugifyFilename(state.title)}-hoang-gia-3x.png`, 3);
                    showToast(`Đã tải ảnh PNG Hoàng Gia (${res.width}×${res.height}px)!`);
                } catch {
                    showToast('Không thể xuất PNG. Vui lòng thử tải Vector SVG.');
                }
            });
            document.getElementById('mayhenFtPreviewDlSvg')?.addEventListener('click', async () => {
                const assets = await preloadHeritageAssets();
                const svg = previewState.mode === 'fan'
                    ? buildFanChartSvg(state, state.fanRootId, {
                        maxDepth: state.fanDepth,
                        spanDeg: state.fanSpan,
                        heritageArt: true,
                        heritageCards: previewState.heritageCards,
                        showScroll: state.settings.show_scroll_banner !== false,
                        showCouplets: state.settings.show_couplets !== false,
                        showSeal: true,
                        assets,
                    })
                    : buildPosterSvg(state, getCurrentTreeLayoutForExport(), {
                        layoutMode: state.layout_mode === 'horizontal' ? 'horizontal' : 'vertical',
                        heritageArt: true,
                        heritageCards: previewState.heritageCards,
                        assets,
                    });
                downloadTextFile(svg, `${slugifyFilename(state.title)}-hoang-gia-A0.svg`, 'image/svg+xml;charset=utf-8');
                showToast('Đã tải file Vector SVG Hoàng Gia (in khổ lớn A0 không vỡ nét)!');
            });
            document.getElementById('mayhenFtPreviewPrint')?.addEventListener('click', async () => {
                const assets = await preloadHeritageAssets();
                const svg = previewState.mode === 'fan'
                    ? buildFanChartSvg(state, state.fanRootId, {
                        maxDepth: state.fanDepth,
                        spanDeg: state.fanSpan,
                        heritageArt: true,
                        heritageCards: previewState.heritageCards,
                        showScroll: state.settings.show_scroll_banner !== false,
                        showCouplets: state.settings.show_couplets !== false,
                        showSeal: true,
                        assets,
                    })
                    : buildPosterSvg(state, getCurrentTreeLayoutForExport(), {
                        layoutMode: state.layout_mode === 'horizontal' ? 'horizontal' : 'vertical',
                        heritageArt: true,
                        heritageCards: previewState.heritageCards,
                        assets,
                    });
                if (!openPrintPosterWindow(svg, state.title, 'A3', 'landscape')) {
                    showToast('Vui lòng cho phép cửa sổ bật lên (pop-up) để mở bản in.');
                }
            });
            document.getElementById('mayhenFtPreviewPublish')?.addEventListener('click', () => {
                closeHeritagePreviewModal();
                document.getElementById('mayhenFtTopPublishBtn')?.click();
            });

            // Kéo chuột để cuộn mượt trong Viewport Xem Trước
            if (previewViewportEl) {
                let isDraggingPreview = false;
                let dragStartX = 0;
                let dragStartY = 0;
                let startScrollLeft = 0;
                let startScrollTop = 0;
                previewViewportEl.addEventListener('pointerdown', (e) => {
                    if (e.button !== 0 || e.target.closest('[data-preview-member-id], [data-fan-member-id]')) return;
                    isDraggingPreview = true;
                    dragStartX = e.clientX;
                    dragStartY = e.clientY;
                    startScrollLeft = previewViewportEl.scrollLeft;
                    startScrollTop = previewViewportEl.scrollTop;
                });
                window.addEventListener('pointermove', (e) => {
                    if (!isDraggingPreview) return;
                    previewViewportEl.scrollLeft = startScrollLeft - (e.clientX - dragStartX);
                    previewViewportEl.scrollTop = startScrollTop - (e.clientY - dragStartY);
                });
                window.addEventListener('pointerup', () => {
                    isDraggingPreview = false;
                });
            }
        }

        document.querySelectorAll('[data-mobile-tool]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const t = btn.dataset.mobileTool;
                if (t === 'preview') openHeritagePreviewModal();
                else if (t === 'collaborators') openCurrentTreeCollaboratorsModal();
                else if (t === 'toggle-cards') toggleViewerHeritageCards();
                else if (t === 'toggle-heritage') toggleViewerHeritageMode();
                else if (t === 'anniversary') openAnniversaryModal();
                else if (t === 'kinship') openKinshipModal();
                else if (t === 'taboo') openTabooNamingModal();
                else if (t === 'timeline') openTimelineModal();
                else if (t === 'branch') openBranchFocusModal();
                else if (t === 'analytics') openAnalyticsModal();
                else if (t === 'directory') openDirectoryModal();
                else if (t === 'import') openImportModal();
                else if (t === 'export') openExportStudioModal();
            });
        });

        // Mobile Bottom Nav (5 nút cố định)
        document.querySelectorAll('[data-mobile-nav]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const dest = btn.dataset.mobileNav;
                document.querySelectorAll('.mayhen_family_tree_mnav_btn').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                if (dest === 'canvas') {
                    closeMobileSidebar();
                    closeDrawer();
                    closeToolModal();
                } else if (dest === 'members') {
                    closeDrawer();
                    openMobileSidebar('members');
                } else if (dest === 'quickadd') {
                    closeMobileSidebar();
                    openMobileQuickAddModal();
                } else if (dest === 'menu') {
                    closeMobileSidebar();
                    openMobileCategoryMenu();
                } else if (dest === 'edit') {
                    closeMobileSidebar();
                    const sid = state.selectedId || state.members[0]?.id;
                    if (sid) openMemberDrawer(sid);
                }
            });
        });

        // Fan Chart controls
        const fanToggleHeritageBtn = document.getElementById('mayhenFtFanToggleHeritageBtn');
        fanToggleHeritageBtn?.addEventListener('click', () => {
            state.fanHeritage = !state.fanHeritage;
            fanToggleHeritageBtn.classList.toggle('is-active', state.fanHeritage);
            fanToggleHeritageBtn.textContent = state.fanHeritage ? '🏮 Quạt Hoàng Gia' : '🌿 Quạt Tối Giản';
            renderFanChartView();
        });
        fanRootSelectEl?.addEventListener('change', () => {
            state.fanRootId = fanRootSelectEl.value;
            renderFanChartView();
        });
        fanSpanSelectEl?.addEventListener('change', () => {
            state.fanSpan = Number(fanSpanSelectEl.value || 180);
            renderFanChartView();
        });
        fanDepthSelectEl?.addEventListener('change', () => {
            state.fanDepth = Number(fanDepthSelectEl.value || 5);
            renderFanChartView();
        });
        const buildCurrentFanExportSvg = async () => {
            const assets = await preloadHeritageAssets();
            return buildFanChartSvg(state, state.fanRootId, {
                maxDepth: state.fanDepth,
                spanDeg: state.fanSpan,
                heritageArt: state.fanHeritage,
                heritageCards: state.fanHeritage,
                showScroll: state.settings.show_scroll_banner !== false,
                showCouplets: state.settings.show_couplets !== false,
                showSeal: true,
                assets,
            });
        };
        document.getElementById('mayhenFtFanDownloadSvg')?.addEventListener('click', async () => {
            const svg = await buildCurrentFanExportSvg();
            downloadTextFile(svg, `${slugifyFilename(state.title)}-quat-tron-hoang-gia.svg`, 'image/svg+xml;charset=utf-8');
            showToast('Đã tải Phả Đồ Quạt Tròn Hoàng Gia Vector SVG!');
        });
        document.getElementById('mayhenFtFanDownloadPng')?.addEventListener('click', async () => {
            showToast('Đang kết xuất ảnh PNG Quạt Tròn Hoàng Gia 3x...');
            try {
                const svg = await buildCurrentFanExportSvg();
                const res = await exportSvgToPng(svg, `${slugifyFilename(state.title)}-quat-tron-hoang-gia-3x.png`, 3);
                showToast(`Đã tải ảnh PNG Quạt Tròn (${res.width}×${res.height}px)!`);
            } catch {
                showToast('Không thể xuất PNG Quạt. Vui lòng thử tải Vector SVG.');
            }
        });
        document.getElementById('mayhenFtFanPrintBtn')?.addEventListener('click', async () => {
            const svg = await buildCurrentFanExportSvg();
            if (!openPrintPosterWindow(svg, `${state.title} — Quạt Tròn`, 'A3', 'landscape')) {
                showToast('Vui lòng cho phép mở cửa sổ bật lên (pop-up) để in Quạt A3/A2.');
            }
        });

        // Zoom & View Dock
        document.getElementById('mayhenFtZoomIn')?.addEventListener('click', () => {
            state.zoom = Math.min(2.2, Number((state.zoom * 1.15).toFixed(2)));
            updateTransform();
        });
        document.getElementById('mayhenFtZoomOut')?.addEventListener('click', () => {
            state.zoom = Math.max(0.25, Number((state.zoom * 0.87).toFixed(2)));
            updateTransform();
        });
        document.getElementById('mayhenFtZoomFit')?.addEventListener('click', fitTreeToViewport);
        document.getElementById('mayhenFtQuickDensityBtn')?.addEventListener('click', () => {
            state.settings.node_density = state.settings.node_density === 'compact' ? 'standard' : 'compact';
            syncSidebarInputsFromState();
            saveDraft();
            renderTreeCanvas();
            showToast(state.settings.node_density === 'compact' ? 'Chế độ thẻ Gọn nhẹ (tối ưu cây lớn).' : 'Chế độ thẻ Tiêu chuẩn.');
        });
        document.getElementById('mayhenFtToggleAllCollapseBtn')?.addEventListener('click', () => {
            if (state.collapsedIds.size > 0) {
                state.collapsedIds.clear();
                showToast('Đã mở rộng toàn bộ các nhánh.');
            } else {
                state.members.forEach((m) => {
                    if (Number(m.generation || 1) >= 2 && state.members.some((c) => (c.parent_ids || []).includes(m.id))) {
                        state.collapsedIds.add(m.id);
                    }
                });
                showToast('Đã thu gọn các nhánh từ Đời 2 trở đi.');
            }
            renderTreeCanvas();
            fitTreeToViewport();
        });

        // Undo / Redo
        undoBtnEl?.addEventListener('click', performUndo);
        redoBtnEl?.addEventListener('click', performRedo);

        // Publish & Bảo mật
        document.getElementById('mayhenFtVisibilitySelect')?.addEventListener('change', (e) => {
            state.visibility = e.target.value;
            const pwdWrap = document.getElementById('mayhenFtPasswordWrap');
            if (pwdWrap) pwdWrap.hidden = state.visibility !== 'password';
        });
        document.getElementById('mayhenFtPublishBtn')?.addEventListener('click', handlePublish);
        document.getElementById('mayhenFtTopPublishBtn')?.addEventListener('click', () => {
            if (!state.can_create_real_link) {
                saveDraft();
                premiumModalEl?.classList.add('is-open');
                return;
            }
            if (window.innerWidth <= 991) openMobileSidebar('publish');
            else {
                appEl.classList.remove('is-sidebar-collapsed');
                switchSidebarTab('publish');
            }
        });

        // Bấm huy hiệu Auto-save trên Topbar -> lưu nháp ngay lập tức
        autosaveStatusEl?.addEventListener('click', () => {
            if (persistDraftNow('manual')) {
                showToast(`💾 Đã lưu bản nháp lúc ${lastSavedTimeLabel}.`);
            } else {
                showToast('✓ Dữ liệu hiện tại đã được lưu an toàn.');
            }
        });

        // Cho phép luồng đăng nhập / đăng ký từ Modal Premium tự lưu nháp & đi thẳng không bị hỏi lại
        ['mayhenFtModalLoginLink', 'mayhenFtModalRegisterLink'].forEach((id) => {
            document.getElementById(id)?.addEventListener('click', () => {
                persistDraftNow('auth');
                allowDirectUnload = true;
            });
        });

        // Popup tự code xác nhận khi rời trang / tải lại trang lúc có thay đổi mới
        leaveStayBtn?.addEventListener('click', closeLeaveGuardModal);
        leaveModalEl?.addEventListener('click', (e) => {
            if (e.target === leaveModalEl) closeLeaveGuardModal();
        });
        leaveSaveStayBtn?.addEventListener('click', async () => {
            const canCloud = state.can_create_real_link;
            closeLeaveGuardModal();
            persistDraftNow('manual');
            if (canCloud) {
                await handlePublish();
            } else {
                showToast(`💾 Đã lưu bản nháp lúc ${lastSavedTimeLabel}. Bạn có thể tiếp tục dựng gia phả!`);
            }
        });
        leaveProceedBtn?.addEventListener('click', () => {
            const act = pendingLeaveAction;
            persistDraftNow('leave');
            allowDirectUnload = true;
            closeLeaveGuardModal();
            if (act?.type === 'reload') {
                window.location.reload();
            } else if (act?.type === 'link' && act.url) {
                window.location.href = act.url;
            }
        });

        // Chặn bấm nhầm thẻ <a> trong trang khi có thay đổi mới -> hiện Popup tự code
        if (isStudio) {
            document.addEventListener('click', (e) => {
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                const link = e.target.closest('a[href]');
                if (!link) return;
                if (link.id === 'mayhenFtModalLoginLink' || link.id === 'mayhenFtModalRegisterLink') return;
                if (link.target === '_blank' || link.hasAttribute('download')) return;
                const rawHref = (link.getAttribute('href') || '').trim();
                if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) {
                    return;
                }
                if (!hasUnsavedSessionChanges()) return;

                e.preventDefault();
                e.stopPropagation();
                openLeaveGuardModal({
                    type: 'link',
                    url: link.href,
                    label: (link.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 48),
                });
            }, true);

            // Tự động lưu ngay khi ẩn tab / đóng trang & phòng vệ mức trình duyệt khi bấm nút Reload/Đóng tab trình duyệt
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden' && (hasPendingAutosave || hasOpenDrawerUnsavedEdits)) {
                    persistDraftNow('visibility');
                }
            });
            window.addEventListener('pagehide', () => {
                if (hasPendingAutosave || hasOpenDrawerUnsavedEdits) {
                    persistDraftNow('pagehide');
                }
            });
            window.addEventListener('beforeunload', (e) => {
                if (hasPendingAutosave || hasOpenDrawerUnsavedEdits) {
                    persistDraftNow('beforeunload');
                }
                if (!allowDirectUnload && hasUnsavedSessionChanges()) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
        }

        // Đóng Drawer / Modals
        document.getElementById('mayhenFtDrawerClose')?.addEventListener('click', closeDrawer);
        document.getElementById('mayhenFtToolModalClose')?.addEventListener('click', closeToolModal);
        toolModalEl?.addEventListener('click', (e) => { if (e.target === toolModalEl) closeToolModal(); });
        document.getElementById('mayhenFtPremiumModalClose')?.addEventListener('click', () => premiumModalEl?.classList.remove('is-open'));
        premiumModalEl?.addEventListener('click', (e) => { if (e.target === premiumModalEl) premiumModalEl.classList.remove('is-open'); });

        // Phím tắt bàn phím (F5 / Ctrl+R, Ctrl+S, Ctrl+Z, Ctrl+Y, /, Escape)
        document.addEventListener('keydown', (e) => {
            const tag = (e.target?.tagName || '').toUpperCase();
            const isTyping = tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';

            // Chặn bấm nhầm F5 hoặc Ctrl+R / Cmd+R khi có thay đổi mới -> hiện Popup tự code
            const isReloadShortcut = e.key === 'F5' || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'r');
            if (isStudio && isReloadShortcut && hasUnsavedSessionChanges()) {
                e.preventDefault();
                openLeaveGuardModal({ type: 'reload', label: 'Tải lại trang' });
                return;
            }

            // Ctrl+S / Cmd+S -> lưu nháp tức thì
            if (isStudio && (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                e.preventDefault();
                persistDraftNow('manual');
                showToast(`💾 Đã lưu bản nháp lúc ${lastSavedTimeLabel || formatClockNow()}.`);
                return;
            }

            if ((e.ctrlKey || e.metaKey) && !isTyping) {
                if (e.key.toLowerCase() === 'z' && !e.shiftKey) {
                    e.preventDefault();
                    performUndo();
                } else if (e.key.toLowerCase() === 'y' || (e.key.toLowerCase() === 'z' && e.shiftKey)) {
                    e.preventDefault();
                    performRedo();
                }
            } else if (e.key === '/' && !isTyping && searchInput) {
                e.preventDefault();
                searchInput.focus();
            } else if (e.key === 'Escape') {
                closeHeritagePreviewModal();
                closeLeaveGuardModal();
                closeToolModal();
                closeDrawer();
                premiumModalEl?.classList.remove('is-open');
            }
        });
    }

    // Khởi chạy toàn bộ ứng dụng
    applyThemeClass();
    syncSidebarInputsFromState();
    bindGlobalEvents();
    // CHỈ kích hoạt pan/kéo-thả trên Studio chỉnh sửa; trang Link Chia Sẻ khóa hoàn toàn thao tác kéo chuột!
    if (isStudio) {
        bindCanvasPointerInteractions();
    }
    setLayoutMode(state.layout_mode);
    updateHistoryButtons();

    // Tải trước âm thầm 4 họa tiết Di Sản dạng Data-URL để bấm Xem Trước & Xuất PNG/SVG tức thì
    window.setTimeout(() => {
        preloadHeritageAssets();
    }, 1200);

    if (restoredFromLocalDraft) {
        const anchor = document.querySelector('.mayhen_family_tree_tab_panel[data-panel="info"] .mayhen_family_tree_field');
        if (anchor) {
            showDraftRestoredBanner(anchor, {
                message: '✦ Đã tự động khôi phục toàn bộ cây gia phả bạn đang dựng trước đó.',
                onReset: () => document.getElementById('mayhenFtResetDraftBtn')?.click(),
            });
        }
    }
}

/**
 * Kích hoạt nút "👥 Phân Quyền" trên trang danh sách /gia-pha/cua-toi (my-trees.blade.php)
 */
function initMyTreesCollaboratorButtons() {
    const triggers = document.querySelectorAll('[data-open-collaborators-url]');
    if (triggers.length === 0) return;

    const toolModalEl = document.getElementById('mayhenFtToolModal');
    const toolModalBoxEl = document.getElementById('mayhenFtToolModalBox');
    const toolModalTitleEl = document.getElementById('mayhenFtToolModalTitle');
    const toolModalBodyEl = document.getElementById('mayhenFtToolModalBody');
    const toastEl = document.getElementById('mayhenFtToast');
    let toastTimer = null;

    const notify = (msg) => {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.classList.add('is-show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('is-show'), 3200);
    };

    const closeModal = () => toolModalEl?.classList.remove('is-open');
    document.getElementById('mayhenFtToolModalClose')?.addEventListener('click', closeModal);
    toolModalEl?.addEventListener('click', (e) => {
        if (e.target === toolModalEl) closeModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeModal();
    });

    triggers.forEach((btn) => {
        btn.addEventListener('click', () => {
            openSharedCollaboratorsModal({
                apiUrl: btn.dataset.openCollaboratorsUrl,
                treeTitle: btn.dataset.openCollaboratorsTitle || 'Gia Phả',
                toolModalEl,
                toolModalBoxEl,
                toolModalTitleEl,
                toolModalBodyEl,
                notify,
            });
        });
    });
}

function bootFamilyTreeModule() {
    initFamilyTreeApp();
    initMyTreesCollaboratorButtons();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootFamilyTreeModule);
} else {
    bootFamilyTreeModule();
}

/**
 * MAYHEN.VN — VIETNAMESE GENEALOGY CORE ENGINE
 * 100% Pure Vanilla ES Module • Chuẩn Phả Học Truyền Thống Việt Nam
 *
 * Bao gồm:
 * - Bố cục Phả Đồ đa hôn phối (Chính thất / Kế thất / Thứ thất / Tái hôn / Ly hôn),
 *   nối dây con cái chính xác từ đúng cặp Cha–Mẹ, hỗ trợ thu gọn nhánh & thước đo Đời.
 * - Thuật toán Xưng Hô 9 Đời (Cửu Tộc) phân biệt Nội/Ngoại, Bác/Chú/Cô/Cậu/Dì, Dâu/Rể + đường dẫn sáng.
 * - Kiểm toán lỗi logic gia phả & thống kê nhân khẩu dòng họ.
 * - Xuất / Nhập chuẩn quốc tế GEDCOM 5.5.1 (.ged), Excel CSV UTF-8 BOM (.csv) và Lịch Giỗ (.ics).
 */

export const TITLE_ROLE_LABELS = {
    '': 'Tự động theo thứ tự',
    thuy_to: 'Thủy Tổ',
    toc_truong: 'Trưởng Tộc',
    truong_chi: 'Trưởng Chi',
    dich_ton: 'Đích Tôn',
    truong_nam: 'Trưởng Nam',
    thu_nam: 'Thứ Nam',
    ut_nam: 'Út Nam',
    truong_nu: 'Trưởng Nữ',
    thu_nu: 'Thứ Nữ',
    ut_nu: 'Út Nữ',
    chinh_that: 'Chính Thất',
    ke_that: 'Kế Thất',
    thu_that: 'Thứ Thất',
    phu_quan: 'Phu Quân',
};

export const LINEAGE_TYPE_LABELS = {
    noi_toc: 'Nội tộc (Chính huyết)',
    dau_re: 'Dâu / Rể (Hôn phối)',
    ngoai_toc: 'Chi Ngoại (Bên ngoại)',
    con_nuoi: 'Con nuôi (Dưỡng tử)',
    con_rieng: 'Con riêng',
};

export const SPOUSE_TYPE_LABELS = {
    chinh_that: 'Chính thất (Bà Cả)',
    ke_that: 'Kế thất (Bà Kế)',
    thu_that: 'Thứ thất (Bà Hai/Ba)',
    chong: 'Phu quân (Chồng)',
    tai_hon: 'Tái hôn',
    ly_hon: 'Đã ly hôn',
};

export const CHILD_RELATION_LABELS = {
    ruot: 'Con ruột',
    nuoi: 'Con nuôi (Dưỡng tử)',
    rieng: 'Con riêng',
};

export const GEN_CLASSICAL_NAMES = [
    '',
    'Thủy Tổ (Đời 1)',
    'Nhị Thế (Đời 2)',
    'Tam Thế (Đời 3)',
    'Tứ Thế (Đời 4)',
    'Ngũ Thế (Đời 5)',
    'Lục Thế (Đời 6)',
    'Thất Thế (Đời 7)',
    'Bát Thế (Đời 8)',
    'Cửu Thế (Đời 9)',
    'Thập Thế (Đời 10)',
];

export const SCROLL_MOTTO_PRESETS = [
    { motto: 'ẨM THỦY TƯ NGUYÊN', sub: 'Uống nước nhớ nguồn • Đức lưu quang' },
    { motto: 'ĐỨC LƯU QUANG', sub: 'Công đức tổ tiên tỏa sáng muôn đời' },
    { motto: 'MỘC BẢN THỦY NGUYÊN', sub: 'Cây có cội, nước có nguồn' },
    { motto: 'VẠN CỔ LƯU PHƯƠNG', sub: 'Tiếng thơm dòng tộc lưu truyền muôn thuở' },
    { motto: 'PHÚC LỘC THỌ KHANG', sub: 'Phúc đức tổ tông • Hậu duệ hưng thịnh' },
    { motto: 'CỘI NGUỒN YÊU THƯƠNG', sub: 'Gắn kết đại gia đình đa thế hệ' },
];

export const COUPLET_PRESETS = [
    {
        label: 'Tổ tông công đức – Tử hiếu tôn hiền',
        left: 'Tổ tông công đức thiên niên thịnh',
        right: 'Tử hiếu tôn hiền vạn đại vinh',
    },
    {
        label: 'Cây có gốc – Nước có nguồn',
        left: 'Cây có gốc mới nở cành xanh ngọn',
        right: 'Nước có nguồn mới bủa khắp sông sâu',
    },
    {
        label: 'Đức tổ lưu phương – Tôn hiền kế nghiệp',
        left: 'Đức tổ lưu phương thiên cổ tại',
        right: 'Tôn hiền kế nghiệp vạn niên xương',
    },
    {
        label: 'Bách thế bản chi – Thiên thu hương hỏa',
        left: 'Bách thế bản chi thừa tổ ấm',
        right: 'Thiên thu hương hỏa tiếp gia thanh',
    },
];

export function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function normalizeViSearch(str) {
    return String(str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .trim();
}

export function extractYear(dateStr) {
    const m = String(dateStr || '').match(/\b(1[0-9]{3}|20[0-9]{2})\b/);
    return m ? Number(m[1]) : null;
}

export function computeAgeAndLongevity(member) {
    const birthY = extractYear(member?.birth_solar);
    if (!birthY) return { age: null, label: '' };

    if (member?.is_alive !== false) {
        const currentY = new Date().getFullYear();
        const age = currentY - birthY;
        if (age < 0 || age > 130) return { age: null, label: '' };
        return { age, label: `${age} tuổi` };
    }

    const deathY = extractYear(member?.death_solar);
    if (!deathY || deathY < birthY) return { age: null, label: '' };
    const age = deathY - birthY;
    if (age > 130) return { age: null, label: '' };
    if (age < 50) return { age, label: `Hưởng dương ${age} tuổi` };
    if (age >= 80) return { age, label: `Thượng thọ ${age} tuổi` };
    return { age, label: `Hưởng thọ ${age} tuổi` };
}

export function getClassicalGenLabel(gen) {
    const n = Math.max(1, Number(gen || 1));
    return GEN_CLASSICAL_NAMES[n] || `Đời thứ ${n}`;
}

export function getMemberDisplayRole(member) {
    if (!member) return '';
    if (member.title_role && TITLE_ROLE_LABELS[member.title_role]) {
        return TITLE_ROLE_LABELS[member.title_role];
    }
    if (member.courtesy_name) return `Tự ${member.courtesy_name}`;
    if (member.pseudonym) return `Hiệu ${member.pseudonym}`;
    if (member.other_name) return member.other_name;
    if (member.occupation) return member.occupation;
    return member.gender === 'F' ? 'Nữ' : 'Nam';
}

export function getSpouseRelationType(member, spouseId) {
    if (!member || !spouseId) return 'chinh_that';
    const rel = Array.isArray(member.spouse_relations)
        ? member.spouse_relations.find((r) => r && r.id === spouseId)
        : null;
    if (rel && rel.type) return rel.type;
    const idx = Array.isArray(member.spouse_ids) ? member.spouse_ids.indexOf(spouseId) : 0;
    if (idx === 1) return 'ke_that';
    if (idx >= 2) return 'thu_that';
    return 'chinh_that';
}

export function ensureMemberShape(raw) {
    return {
        id: String(raw.id || ('m_' + Date.now().toString(36))),
        name: String(raw.name || 'Thành Viên Mới'),
        other_name: String(raw.other_name || ''),
        courtesy_name: String(raw.courtesy_name || ''),
        pseudonym: String(raw.pseudonym || ''),
        posthumous_name: String(raw.posthumous_name || ''),
        title_role: String(raw.title_role || ''),
        lineage_type: String(raw.lineage_type || 'noi_toc'),
        child_relation: String(raw.child_relation || 'ruot'),
        clan_branch: String(raw.clan_branch || ''),
        gender: raw.gender === 'F' ? 'F' : 'M',
        generation: Math.max(1, Math.min(30, Number(raw.generation || 1))),
        birth_order: Math.max(1, Number(raw.birth_order || 1)),
        is_alive: raw.is_alive !== false,
        birth_solar: String(raw.birth_solar || ''),
        birth_lunar: String(raw.birth_lunar || ''),
        death_solar: String(raw.death_solar || ''),
        death_lunar: String(raw.death_lunar || ''),
        death_anniversary: String(raw.death_anniversary || ''),
        hometown: String(raw.hometown || ''),
        residence: String(raw.residence || ''),
        burial_place: String(raw.burial_place || ''),
        burial_maps_url: String(raw.burial_maps_url || ''),
        phone: String(raw.phone || ''),
        education: String(raw.education || ''),
        occupation: String(raw.occupation || ''),
        achievements: String(raw.achievements || ''),
        bio: String(raw.bio || ''),
        avatar_url: String(raw.avatar_url || ''),
        parent_ids: Array.isArray(raw.parent_ids) ? [...new Set(raw.parent_ids.map(String))] : [],
        spouse_ids: Array.isArray(raw.spouse_ids) ? [...new Set(raw.spouse_ids.map(String))] : [],
        spouse_relations: Array.isArray(raw.spouse_relations) ? raw.spouse_relations.map((r) => ({ ...r })) : [],
    };
}

export function parseLunarDayMonth(str) {
    const m = String(str || '').match(/(\d{1,2})\s*[\/\-]\s*(\d{1,2})/);
    if (!m) return { day: 99, month: 99, sortKey: 9999 };
    const day = Math.min(31, Math.max(1, Number(m[1])));
    const month = Math.min(12, Math.max(1, Number(m[2])));
    return { day, month, sortKey: month * 100 + day };
}

/**
 * Thuật toán bố cục Phả Đồ Chuẩn Phả Học Việt Nam (Hỗ trợ đa thê / nhiều hôn phối,
 * gắn dây con đúng cặp Cha–Mẹ, nét đứt con nuôi, thu gọn nhánh & thước đo Đời).
 */
export function computeFamilyLayout(members, options = {}) {
    const {
        layoutMode = 'vertical',
        focusRootId = null,
        branchFilter = '',
        collapsedIds = new Set(),
        compact = false,
    } = options;

    const allMap = new Map((members || []).map((m) => [m.id, m]));
    const isHorizontal = layoutMode === 'horizontal';

    const nodeW = compact ? 176 : 206;
    const nodeH = compact ? 84 : 102;
    const spouseGap = compact ? 16 : 22;
    const siblingGap = isHorizontal ? (compact ? 22 : 28) : (compact ? 26 : 36);
    const levelGap = isHorizontal ? (compact ? 245 : 275) : (compact ? 148 : 172);

    // 1. Lọc tập thành viên hiển thị theo focusRootId hoặc branchFilter
    let activeMembers = members || [];
    if (focusRootId && allMap.has(focusRootId)) {
        const included = new Set();
        const queue = [focusRootId];
        while (queue.length > 0) {
            const curr = queue.shift();
            if (included.has(curr)) continue;
            included.add(curr);
            const m = allMap.get(curr);
            if (m && Array.isArray(m.spouse_ids)) {
                m.spouse_ids.forEach((sid) => {
                    if (allMap.has(sid)) included.add(sid);
                });
            }
            (members || []).forEach((cand) => {
                if (Array.isArray(cand.parent_ids) && cand.parent_ids.includes(curr) && !included.has(cand.id)) {
                    queue.push(cand.id);
                }
            });
        }
        activeMembers = (members || []).filter((m) => included.has(m.id));
    } else if (branchFilter) {
        const normBr = normalizeViSearch(branchFilter);
        const included = new Set();
        (members || []).forEach((m) => {
            if (normalizeViSearch(m.clan_branch) === normBr || Number(m.generation || 1) === 1) {
                included.add(m.id);
                (m.spouse_ids || []).forEach((sid) => {
                    if (allMap.has(sid)) included.add(sid);
                });
                // Giữ chuỗi tổ tiên để cây không đứt đoạn
                let pQueue = [...(m.parent_ids || [])];
                while (pQueue.length > 0) {
                    const pid = pQueue.shift();
                    if (!pid || included.has(pid) || !allMap.has(pid)) continue;
                    included.add(pid);
                    const pm = allMap.get(pid);
                    (pm.spouse_ids || []).forEach((sid) => {
                        if (allMap.has(sid)) included.add(sid);
                    });
                    (pm.parent_ids || []).forEach((gp) => pQueue.push(gp));
                }
            }
        });
        const filtered = (members || []).filter((m) => included.has(m.id));
        if (filtered.length > 0) activeMembers = filtered;
    }

    const memberMap = new Map(activeMembers.map((m) => [m.id, m]));

    function getActiveSpouses(m) {
        if (!Array.isArray(m.spouse_ids)) return [];
        return m.spouse_ids.map((sid) => memberMap.get(sid)).filter(Boolean);
    }

    function hasParentsInSet(m) {
        return Array.isArray(m.parent_ids) && m.parent_ids.some((pid) => memberMap.has(pid));
    }

    // Xác định thành viên đại diện (chính tộc / có cha mẹ trong cây / ưu tiên nam giới nội tộc) của cụm hôn nhân
    function getUnitPrimary(m) {
        const spouses = getActiveSpouses(m);
        if (spouses.length === 0) return m;
        // Nếu m có nhiều hơn 1 vợ/chồng -> m chắc chắn là trụ cột trung tâm
        if (spouses.length > 1) return m;
        const sp = spouses[0];
        if (getActiveSpouses(sp).length > 1) return sp;

        const aHasP = hasParentsInSet(m);
        const bHasP = hasParentsInSet(sp);
        if (aHasP && !bHasP) return m;
        if (bHasP && !aHasP) return sp;

        if (m.lineage_type !== 'dau_re' && sp.lineage_type === 'dau_re') return m;
        if (sp.lineage_type !== 'dau_re' && m.lineage_type === 'dau_re') return sp;

        if (m.gender !== sp.gender) return m.gender === 'M' ? m : sp;
        return m.id < sp.id ? m : sp;
    }

    // Đếm tổng hậu duệ (dùng cho huy hiệu +N khi thu gọn nhánh)
    function countDescendants(primaryId) {
        const seen = new Set([primaryId]);
        const primary = memberMap.get(primaryId);
        const spouseIds = primary ? getActiveSpouses(primary).map((s) => s.id) : [];
        spouseIds.forEach((sid) => seen.add(sid));

        const q = [primaryId, ...spouseIds];
        let count = 0;
        while (q.length > 0) {
            const cid = q.shift();
            activeMembers.forEach((cand) => {
                if (!seen.has(cand.id) && Array.isArray(cand.parent_ids) && cand.parent_ids.includes(cid)) {
                    seen.add(cand.id);
                    count++;
                    q.push(cand.id);
                    getActiveSpouses(cand).forEach((sp) => {
                        if (!seen.has(sp.id)) {
                            seen.add(sp.id);
                            count++;
                            q.push(sp.id);
                        }
                    });
                }
            });
        }
        return count;
    }

    const roots = activeMembers.filter((m) => {
        if (getUnitPrimary(m).id !== m.id) return false;
        if (hasParentsInSet(m)) return false;
        const spouses = getActiveSpouses(m);
        if (spouses.some((sp) => hasParentsInSet(sp))) return false;
        return true;
    }).sort((a, b) => {
        const gDiff = Number(a.generation || 1) - Number(b.generation || 1);
        if (gDiff !== 0) return gDiff;
        return Number(a.birth_order || 1) - Number(b.birth_order || 1);
    });

    const unitRoots = roots.length > 0 ? roots : (activeMembers[0] ? [getUnitPrimary(activeMembers[0])] : []);
    const visitedUnit = new Set();

    function buildUnitTree(primaryMember) {
        if (!primaryMember || visitedUnit.has(primaryMember.id)) return null;
        visitedUnit.add(primaryMember.id);

        const spouses = getActiveSpouses(primaryMember).filter((sp) => !visitedUnit.has(sp.id));
        spouses.forEach((sp) => visitedUnit.add(sp.id));

        const isCollapsed = collapsedIds.has(primaryMember.id);
        const hiddenDescendantsCount = isCollapsed ? countDescendants(primaryMember.id) : 0;

        // Gom con cái theo từng cặp (primary + spouseIndex) để vẽ dây nối chính xác với đúng bà vợ/chồng
        const spouseIdOrder = new Map(spouses.map((sp, idx) => [sp.id, idx]));
        const childCandidates = [];

        if (!isCollapsed) {
            const seenChildKeys = new Set();
            activeMembers.forEach((cand) => {
                if (!Array.isArray(cand.parent_ids) || cand.parent_ids.length === 0) return;
                const matchedPrimary = cand.parent_ids.includes(primaryMember.id);
                const matchedSpouse = spouses.find((sp) => cand.parent_ids.includes(sp.id)) || null;
                if (!matchedPrimary && !matchedSpouse) return;

                const childPrimary = getUnitPrimary(cand);
                if (visitedUnit.has(childPrimary.id) || seenChildKeys.has(childPrimary.id)) return;
                seenChildKeys.add(childPrimary.id);

                const viaSpouseId = matchedSpouse ? matchedSpouse.id : (spouses.length === 1 ? spouses[0].id : null);
                const spouseRank = viaSpouseId && spouseIdOrder.has(viaSpouseId) ? spouseIdOrder.get(viaSpouseId) : 99;
                childCandidates.push({
                    member: childPrimary,
                    actualChild: cand,
                    viaSpouseId,
                    spouseRank,
                });
            });
        }

        // Sắp xếp con theo: thứ tự hôn phối (Chính thất -> Kế thất -> Thứ thất), rồi birth_order
        childCandidates.sort((a, b) => {
            if (a.spouseRank !== b.spouseRank) return a.spouseRank - b.spouseRank;
            return Number(a.actualChild.birth_order || 1) - Number(b.actualChild.birth_order || 1);
        });

        const childUnits = childCandidates.map((item) => {
            const u = buildUnitTree(item.member);
            if (!u) return null;
            u.viaSpouseId = item.viaSpouseId;
            u.childRelation = item.actualChild.child_relation || (item.actualChild.lineage_type === 'con_nuoi' ? 'nuoi' : 'ruot');
            u.anchorChildId = item.actualChild.id;
            return u;
        }).filter(Boolean);

        const groupCount = 1 + spouses.length;
        const unitWidth = isHorizontal ? nodeW : (nodeW * groupCount + spouseGap * (groupCount - 1));
        const unitHeight = isHorizontal ? (nodeH * groupCount + spouseGap * (groupCount - 1)) : nodeH;

        return {
            primary: primaryMember,
            spouses,
            children: childUnits,
            isCollapsed,
            hiddenDescendantsCount,
            viaSpouseId: null,
            childRelation: 'ruot',
            anchorChildId: primaryMember.id,
            width: unitWidth,
            height: unitHeight,
            span: 0,
            x: 0,
            y: 0,
        };
    }

    const trees = unitRoots.map((r) => buildUnitTree(r)).filter(Boolean);

    // Bao gồm các thành viên độc lập chưa nối (để không bao giờ bị ẩn mất người)
    activeMembers.forEach((m) => {
        if (!visitedUnit.has(m.id)) {
            const extra = buildUnitTree(getUnitPrimary(m));
            if (extra) trees.push(extra);
        }
    });

    function measureSpan(unit) {
        const ownBreadth = isHorizontal ? unit.height : unit.width;
        if (unit.children.length === 0) {
            unit.span = ownBreadth;
            return unit.span;
        }
        let sum = 0;
        unit.children.forEach((c, idx) => {
            sum += measureSpan(c);
            if (idx > 0) sum += siblingGap;
        });
        unit.span = Math.max(ownBreadth, sum);
        return unit.span;
    }

    function assignCoords(unit, depth, offset) {
        const ownBreadth = isHorizontal ? unit.height : unit.width;
        const center = offset + unit.span / 2;

        if (isHorizontal) {
            unit.x = depth * levelGap;
            unit.y = center - ownBreadth / 2;
        } else {
            unit.x = center - ownBreadth / 2;
            unit.y = depth * levelGap;
        }

        const totalChildrenSpan = unit.children.reduce((acc, c, i) => acc + c.span + (i > 0 ? siblingGap : 0), 0);
        let childCursor = offset + Math.max(0, (unit.span - totalChildrenSpan) / 2);
        unit.children.forEach((c) => {
            assignCoords(c, depth + 1, childCursor);
            childCursor += c.span + siblingGap;
        });
    }

    const minGen = activeMembers.length > 0
        ? Math.min(...activeMembers.map((m) => Math.max(1, Number(m.generation || 1))))
        : 1;

    let totalCursor = 0;
    trees.forEach((t) => {
        measureSpan(t);
        const rootDepth = Math.max(0, Number(t.primary?.generation || 1) - minGen);
        assignCoords(t, rootDepth, totalCursor);
        totalCursor += t.span + siblingGap * 1.8;
    });

    const positions = {};
    const connectors = [];
    const genBandsMap = new Map();

    function recordGenBand(gen, x, y) {
        if (!genBandsMap.has(gen)) {
            genBandsMap.set(gen, {
                gen,
                label: getClassicalGenLabel(gen),
                coord: isHorizontal ? x : y,
                size: isHorizontal ? nodeW : nodeH,
                count: 0,
            });
        }
        genBandsMap.get(gen).count++;
    }

    function collectRenderables(unit) {
        // Primary member position
        positions[unit.primary.id] = {
            x: unit.x,
            y: unit.y,
            w: nodeW,
            h: nodeH,
            member: unit.primary,
            isPrimary: true,
            hasChildren: unit.children.length > 0 || unit.hiddenDescendantsCount > 0,
            isCollapsed: unit.isCollapsed,
            hiddenDescendantsCount: unit.hiddenDescendantsCount,
        };
        recordGenBand(Number(unit.primary.generation || 1), unit.x, unit.y);

        // Anchor map cho từng hôn phối để con của bà nào nối chính xác từ mối nối của bà đó!
        const bondAnchorBySpouseId = new Map();

        unit.spouses.forEach((sp, idx) => {
            const sx = isHorizontal ? unit.x : unit.x + (idx + 1) * (nodeW + spouseGap);
            const sy = isHorizontal ? unit.y + (idx + 1) * (nodeH + spouseGap) : unit.y;
            const relType = getSpouseRelationType(unit.primary, sp.id);

            positions[sp.id] = {
                x: sx,
                y: sy,
                w: nodeW,
                h: nodeH,
                member: sp,
                isPrimary: false,
                spouseRoleType: relType,
                spouseOfId: unit.primary.id,
                hasChildren: false,
                isCollapsed: false,
                hiddenDescendantsCount: 0,
            };
            recordGenBand(Number(sp.generation || unit.primary.generation || 1), sx, sy);

            if (isHorizontal) {
                const prevBottom = unit.y + idx * (nodeH + spouseGap) + nodeH;
                connectors.push({
                    type: 'spouse',
                    spouseType: relType,
                    fromId: unit.primary.id,
                    toId: sp.id,
                    x1: unit.x + nodeW / 2,
                    y1: prevBottom,
                    x2: unit.x + nodeW / 2,
                    y2: sy,
                });
                bondAnchorBySpouseId.set(sp.id, {
                    x: unit.x + nodeW,
                    y: prevBottom + spouseGap / 2,
                });
            } else {
                const prevRight = unit.x + idx * (nodeW + spouseGap) + nodeW;
                connectors.push({
                    type: 'spouse',
                    spouseType: relType,
                    fromId: unit.primary.id,
                    toId: sp.id,
                    x1: prevRight,
                    y1: unit.y + nodeH / 2,
                    x2: sx,
                    y2: unit.y + nodeH / 2,
                });
                // Nếu chỉ 1 vợ -> xuất phát ngay giữa mối nối; nếu nhiều vợ -> xuất phát chính giữa thẻ vợ đó / mối nối kế cận để phân tách rõ con bà Cả & con bà Hai
                bondAnchorBySpouseId.set(sp.id, {
                    x: unit.spouses.length === 1 ? prevRight + spouseGap / 2 : sx + nodeW / 2,
                    y: unit.spouses.length === 1 ? unit.y + nodeH / 2 : unit.y + nodeH,
                });
            }
        });

        // Kết nối cha mẹ -> con cái
        const defaultAnchor = isHorizontal
            ? { x: unit.x + nodeW, y: unit.y + nodeH / 2 }
            : { x: unit.x + nodeW / 2, y: unit.y + nodeH };

        unit.children.forEach((c) => {
            const parentAnchor = (c.viaSpouseId && bondAnchorBySpouseId.has(c.viaSpouseId))
                ? bondAnchorBySpouseId.get(c.viaSpouseId)
                : defaultAnchor;

            const cx = isHorizontal ? c.x : c.x + nodeW / 2;
            const cy = isHorizontal ? c.y + nodeH / 2 : c.y;

            connectors.push({
                type: 'child',
                childRelation: c.childRelation || 'ruot',
                fromId: unit.primary.id,
                viaSpouseId: c.viaSpouseId,
                toId: c.primary.id,
                x1: parentAnchor.x,
                y1: parentAnchor.y,
                x2: cx,
                y2: cy,
            });
            collectRenderables(c);
        });
    }

    trees.forEach((t) => collectRenderables(t));

    const genBands = Array.from(genBandsMap.values()).sort((a, b) => a.gen - b.gen);

    return {
        positions,
        connectors,
        genBands,
        nodeW,
        nodeH,
        levelGap,
        minGen,
    };
}

/**
 * Thuật toán Xưng Hô 9 Đời (Cửu Tộc) Chuẩn Văn Hóa Việt Nam:
 * Phân biệt Nội/Ngoại, Bác trai/Chú/Cô/Cậu/Dì, Anh/Chị/Em theo thứ tự sinh, Cụ/Kỵ/Chắt/Chút, Dâu/Rể.
 */
export function calculateVietnameseKinship(members, idA, idB) {
    const map = new Map((members || []).map((m) => [m.id, m]));
    const a = map.get(idA);
    const b = map.get(idB);

    if (!a || !b) {
        return {
            summary: 'Vui lòng chọn đủ 2 thành viên hợp lệ.',
            aCallsB: '—',
            bCallsA: '—',
            category: 'Chưa xác định',
            pathIds: [],
        };
    }

    if (a.id === b.id) {
        return {
            summary: `${a.name} là cùng một thành viên.`,
            aCallsB: 'Bản thân',
            bCallsA: 'Bản thân',
            category: 'Trùng nhau',
            pathIds: [a.id],
        };
    }

    // 1. Vợ / Chồng trực tiếp
    if (Array.isArray(a.spouse_ids) && a.spouse_ids.includes(b.id)) {
        const relType = getSpouseRelationType(a, b.id);
        const relLabel = SPOUSE_TYPE_LABELS[relType] || 'Vợ / Chồng';
        return {
            summary: `${a.name} và ${b.name} là **Vợ / Chồng** (${relLabel}).`,
            aCallsB: b.gender === 'F' ? 'Vợ (Phu nhân)' : 'Chồng (Phu quân)',
            bCallsA: a.gender === 'F' ? 'Vợ (Phu nhân)' : 'Chồng (Phu quân)',
            category: 'Hôn phối trực tiếp',
            pathIds: [a.id, b.id],
        };
    }

    const isOlder = (x, y) => {
        const yx = extractYear(x.birth_solar);
        const yy = extractYear(y.birth_solar);
        if (yx && yy && yx !== yy) return yx < yy;
        return Number(x.birth_order || 1) <= Number(y.birth_order || 1);
    };

    // BFS tìm đường tổ tiên đầy đủ (lưu đường đi để xác định bên Nội hay bên Ngoại)
    function buildAncestorPaths(startId) {
        const paths = new Map([[startId, [startId]]]);
        const q = [startId];
        while (q.length > 0) {
            const curr = q.shift();
            const m = map.get(curr);
            if (!m || !Array.isArray(m.parent_ids)) continue;
            const currPath = paths.get(curr);
            m.parent_ids.forEach((pid) => {
                if (map.has(pid) && !paths.has(pid)) {
                    paths.set(pid, [...currPath, pid]);
                    q.push(pid);
                }
            });
        }
        return paths;
    }

    const ancA = buildAncestorPaths(a.id);
    const ancB = buildAncestorPaths(b.id);

    let best = null;
    ancA.forEach((pathA, aid) => {
        if (!ancB.has(aid)) return;
        const pathB = ancB.get(aid);
        const da = pathA.length - 1;
        const db = pathB.length - 1;
        const sum = da + db;
        if (!best || sum < best.sum) {
            best = { lcaId: aid, da, db, pathA, pathB, sum };
        }
    });

    const verticalSeniorLabel = (genGap, senior, juniorPathToSenior) => {
        const viaParent = juniorPathToSenior.length >= 2 ? map.get(juniorPathToSenior[1]) : null;
        const side = viaParent ? (viaParent.gender === 'F' ? 'Ngoại' : 'Nội') : '';
        const isF = senior.gender === 'F';
        if (genGap === 1) return isF ? 'Mẹ' : 'Cha';
        if (genGap === 2) return `${isF ? 'Bà' : 'Ông'}${side ? ` ${side}` : ''}`;
        if (genGap === 3) return `${isF ? 'Cụ Bà' : 'Cụ Ông'}${side ? ` ${side}` : ''} (Cố)`;
        if (genGap === 4) return `${isF ? 'Kỵ Bà' : 'Kỵ Ông'}${side ? ` ${side}` : ''} (Sơ)`;
        return `Tổ tiên bậc ${genGap} (${isF ? 'Bà Tổ' : 'Ông Tổ'})`;
    };

    const verticalJuniorLabel = (genGap, juniorPathToSenior) => {
        const viaParent = juniorPathToSenior.length >= 2 ? map.get(juniorPathToSenior[1]) : null;
        const side = viaParent ? (viaParent.gender === 'F' ? 'ngoại' : 'nội') : '';
        if (genGap === 1) return 'Con';
        if (genGap === 2) return `Cháu${side ? ` ${side}` : ''}`;
        if (genGap === 3) return 'Chắt';
        if (genGap === 4) return 'Chút (Chít)';
        return `Hậu duệ đời thứ ${genGap}`;
    };

    if (best) {
        const { da, db, pathA, pathB } = best;
        const mergedPath = [...pathA, ...pathB.slice(0, -1).reverse()];

        // Trực hệ: A là tổ tiên của B
        if (da === 0) {
            const bCallsA = verticalSeniorLabel(db, a, pathB);
            const aCallsB = verticalJuniorLabel(db, pathB);
            return {
                summary: `${a.name} là **${bCallsA}** của ${b.name} (cách ${db} đời trực hệ).`,
                aCallsB,
                bCallsA,
                category: `Trực hệ (${db} đời)`,
                pathIds: mergedPath,
            };
        }

        // Trực hệ: B là tổ tiên của A
        if (db === 0) {
            const aCallsB = verticalSeniorLabel(da, b, pathA);
            const bCallsA = verticalJuniorLabel(da, pathA);
            return {
                summary: `${a.name} là **${bCallsA}** của ${b.name} (${a.name} gọi ${b.name} là **${aCallsB}**).`,
                aCallsB,
                bCallsA,
                category: `Trực hệ (${da} đời)`,
                pathIds: mergedPath,
            };
        }

        // Anh / Chị / Em ruột (da = 1, db = 1)
        if (da === 1 && db === 1) {
            const aOlder = isOlder(a, b);
            const aCallsB = aOlder ? 'Em' : (b.gender === 'F' ? 'Chị gái' : 'Anh trai');
            const bCallsA = aOlder ? (a.gender === 'F' ? 'Chị gái' : 'Anh trai') : 'Em';
            return {
                summary: `${a.name} và ${b.name} là **Anh / Chị / Em ruột** (${a.name} gọi ${b.name} là **${aCallsB}**).`,
                aCallsB,
                bCallsA,
                category: 'Huynh đệ đồng bào',
                pathIds: mergedPath,
            };
        }

        // Bậc Bác / Chú / Cô / Cậu / Dì (da = 1, db = 2)
        if (da === 1 && db === 2) {
            const bParent = map.get(pathB[1]);
            const isMaternal = bParent?.gender === 'F';
            let bCallsA;
            if (isMaternal) {
                if (a.gender === 'F') bCallsA = isOlder(a, bParent) ? 'Bác gái (hoặc Dì)' : 'Dì';
                else bCallsA = isOlder(a, bParent) ? 'Bác (Cậu cả)' : 'Cậu';
            } else {
                if (a.gender === 'F') bCallsA = 'Cô';
                else bCallsA = isOlder(a, bParent) ? 'Bác trai' : 'Chú';
            }
            return {
                summary: `${a.name} là **${bCallsA}** (${isMaternal ? 'bên Ngoại' : 'bên Nội'}) của ${b.name}.`,
                aCallsB: 'Cháu',
                bCallsA,
                category: isMaternal ? 'Bàng hệ bên Ngoại' : 'Bàng hệ bên Nội',
                pathIds: mergedPath,
            };
        }

        // Ngược lại: da = 2, db = 1
        if (da === 2 && db === 1) {
            const aParent = map.get(pathA[1]);
            const isMaternal = aParent?.gender === 'F';
            let aCallsB;
            if (isMaternal) {
                if (b.gender === 'F') aCallsB = isOlder(b, aParent) ? 'Bác gái (hoặc Dì)' : 'Dì';
                else aCallsB = isOlder(b, aParent) ? 'Bác (Cậu cả)' : 'Cậu';
            } else {
                if (b.gender === 'F') aCallsB = 'Cô';
                else aCallsB = isOlder(b, aParent) ? 'Bác trai' : 'Chú';
            }
            return {
                summary: `${a.name} là **Cháu** của ${b.name} (${a.name} gọi ${b.name} là **${aCallsB}** ${isMaternal ? 'bên Ngoại' : 'bên Nội'}).`,
                aCallsB,
                bCallsA: 'Cháu',
                category: isMaternal ? 'Bàng hệ bên Ngoại' : 'Bàng hệ bên Nội',
                pathIds: mergedPath,
            };
        }

        // Bậc Ông/Bà Bác, Ông/Bà Chú, Bà Cô, Ông Cậu (da = 1, db = 3 hoặc ngược lại)
        if (da === 1 && db === 3) {
            const bCallsA = a.gender === 'F' ? 'Bà Cô / Bà Dì' : 'Ông Bác / Ông Chú / Ông Cậu';
            return {
                summary: `${a.name} bậc trên 2 đời so với ${b.name} (${b.name} gọi là **${bCallsA}**).`,
                aCallsB: 'Cháu (bậc chắt)',
                bCallsA,
                category: 'Bàng hệ cách 2 đời',
                pathIds: mergedPath,
            };
        }
        if (da === 3 && db === 1) {
            const aCallsB = b.gender === 'F' ? 'Bà Cô / Bà Dì' : 'Ông Bác / Ông Chú / Ông Cậu';
            return {
                summary: `${a.name} gọi ${b.name} là **${aCallsB}** (bậc trên 2 đời).`,
                aCallsB,
                bCallsA: 'Cháu (bậc chắt)',
                category: 'Bàng hệ cách 2 đời',
                pathIds: mergedPath,
            };
        }

        // Anh / Chị / Em họ (cùng đời: da === db >= 2)
        if (da === db) {
            const branchA = map.get(pathA[pathA.length - 2]);
            const branchB = map.get(pathB[pathB.length - 2]);
            const aHigherBranch = branchA && branchB ? isOlder(branchA, branchB) : isOlder(a, b);
            const aCallsB = aHigherBranch ? 'Em họ' : (b.gender === 'F' ? 'Chị họ' : 'Anh họ');
            const bCallsA = aHigherBranch ? (a.gender === 'F' ? 'Chị họ' : 'Anh họ') : 'Em họ';
            return {
                summary: `${a.name} và ${b.name} là **Anh / Chị / Em họ** (cùng Đời ${a.generation || 1} — theo vai chi nhánh: ${a.name} gọi ${b.name} là **${aCallsB}**).`,
                aCallsB,
                bCallsA,
                category: `Họ hàng đồng thế hệ (Đời ${a.generation || 1})`,
                pathIds: mergedPath,
            };
        }

        // Khác đời bàng hệ (VD: Chú/Cô họ - Cháu họ)
        const diff = db - da;
        if (diff > 0) {
            const senior = diff === 1 ? (a.gender === 'F' ? 'Cô / Dì họ' : 'Bác / Chú họ') : `Ông / Bà họ (trên ${diff} đời)`;
            return {
                summary: `${a.name} ở vai trên (${diff} đời) so với ${b.name}: ${b.name} gọi ${a.name} là **${senior}**.`,
                aCallsB: diff === 1 ? 'Cháu họ' : 'Cháu chắt họ',
                bCallsA: senior,
                category: `Bàng hệ lệch ${diff} đời`,
                pathIds: mergedPath,
            };
        }
        const absDiff = Math.abs(diff);
        const seniorB = absDiff === 1 ? (b.gender === 'F' ? 'Cô / Dì họ' : 'Bác / Chú họ') : `Ông / Bà họ (trên ${absDiff} đời)`;
        return {
            summary: `${b.name} ở vai trên (${absDiff} đời) so với ${a.name}: ${a.name} gọi ${b.name} là **${seniorB}**.`,
            aCallsB: seniorB,
            bCallsA: absDiff === 1 ? 'Cháu họ' : 'Cháu chắt họ',
            category: `Bàng hệ lệch ${absDiff} đời`,
            pathIds: mergedPath,
        };
    }

    // 2. Không có tổ chung trực tiếp -> Kiểm tra quan hệ Dâu / Rể (qua hôn phối của A hoặc B)
    for (const spBId of (b.spouse_ids || [])) {
        if (spBId === a.id) continue;
        const inner = calculateVietnameseKinship(members, a.id, spBId);
        if (inner.pathIds.length > 0 && inner.category !== 'Đồng thế hệ / Liên kết gián tiếp') {
            let aCallsB = b.gender === 'F' ? 'Dâu' : 'Rể';
            let bCallsA = inner.bCallsA;
            if (inner.aCallsB === 'Con') {
                aCallsB = b.gender === 'F' ? 'Con dâu' : 'Con rể';
                bCallsA = a.gender === 'F' ? 'Mẹ chồng / Mẹ vợ' : 'Bố chồng / Bố vợ';
            } else if (inner.aCallsB === 'Anh trai') {
                aCallsB = 'Chị dâu';
                bCallsA = a.gender === 'F' ? 'Em chồng' : 'Em chồng / Em rể';
            } else if (inner.aCallsB === 'Chị gái') {
                aCallsB = 'Anh rể';
                bCallsA = 'Em vợ';
            } else if (inner.aCallsB === 'Em') {
                aCallsB = b.gender === 'F' ? 'Em dâu' : 'Em rể';
                bCallsA = a.gender === 'F' ? 'Chị chồng / Chị vợ' : 'Anh chồng / Anh vợ';
            } else if (inner.aCallsB === 'Bác trai') {
                aCallsB = 'Bác gái (Bác dâu)';
                bCallsA = 'Cháu';
            } else if (inner.aCallsB === 'Chú') {
                aCallsB = 'Thím';
                bCallsA = 'Cháu';
            } else if (inner.aCallsB === 'Cậu' || inner.aCallsB === 'Bác (Cậu cả)') {
                aCallsB = 'Mợ';
                bCallsA = 'Cháu';
            } else if (inner.aCallsB === 'Cô' || inner.aCallsB === 'Dì') {
                aCallsB = 'Dượng (Chú rể)';
                bCallsA = 'Cháu';
            }
            return {
                summary: `Qua quan hệ hôn nhân với ${map.get(spBId)?.name}: ${a.name} gọi ${b.name} là **${aCallsB}** (${b.name} gọi ${a.name} là **${bCallsA}**).`,
                aCallsB,
                bCallsA,
                category: 'Quan hệ Dâu / Rể (Hôn phối)',
                pathIds: [...inner.pathIds, b.id],
            };
        }
    }

    for (const spAId of (a.spouse_ids || [])) {
        if (spAId === b.id) continue;
        const inner = calculateVietnameseKinship(members, b.id, spAId);
        if (inner.pathIds.length > 0 && inner.category !== 'Đồng thế hệ / Liên kết gián tiếp') {
            return {
                summary: `Qua quan hệ hôn nhân của ${a.name} với ${map.get(spAId)?.name}: ${a.name} là **${inner.aCallsB === 'Con' ? (a.gender === 'F' ? 'Con dâu' : 'Con rể') : 'Dâu/Rể'}** trong gia tộc.`,
                aCallsB: inner.bCallsA,
                bCallsA: inner.aCallsB === 'Con' ? (a.gender === 'F' ? 'Con dâu' : 'Con rể') : 'Dâu / Rể',
                category: 'Quan hệ Dâu / Rể (Hôn phối)',
                pathIds: [a.id, ...inner.pathIds.slice().reverse()],
            };
        }
    }

    const genDiff = Number(a.generation || 1) - Number(b.generation || 1);
    return {
        summary: genDiff === 0
            ? `${a.name} và ${b.name} cùng **Đời thứ ${a.generation || 1}** (chưa có dây nối trực tiếp).`
            : `${a.name} (Đời ${a.generation || 1}) và ${b.name} (Đời ${b.generation || 1}) cách nhau ${Math.abs(genDiff)} đời.`,
        aCallsB: genDiff === 0 ? 'Đồng thế hệ' : (genDiff > 0 ? `Bậc trên (${genDiff} đời)` : `Bậc dưới (${Math.abs(genDiff)} đời)`),
        bCallsA: genDiff === 0 ? 'Đồng thế hệ' : (genDiff < 0 ? `Bậc trên (${Math.abs(genDiff)} đời)` : `Bậc dưới (${genDiff} đời)`),
        category: 'Đồng thế hệ / Liên kết gián tiếp',
        pathIds: [a.id, b.id],
    };
}

/**
 * Kiểm toán logic gia phả & thống kê nhân khẩu chi tiết.
 */
/**
 * Truy ngược toàn bộ đường huyết thống từ Thủy tổ / người lớn nhất về đúng thành viên được chọn.
 * Nếu thành viên là dâu/rể chưa có cha mẹ trên cây, tự nối qua hôn phối để đường line đi liền mạch từ gốc.
 */
export function computeLineagePathFromRoots(members, targetId) {
    const nodeIds = new Set();
    const edgeKeys = new Set();
    const rootIds = [];
    if (!targetId || !Array.isArray(members) || members.length === 0) {
        return { nodeIds, edgeKeys, rootIds };
    }

    const map = new Map(members.map((m) => [m.id, m]));
    const target = map.get(targetId);
    if (!target) {
        return { nodeIds, edgeKeys, rootIds };
    }

    const visited = new Set([target.id]);
    nodeIds.add(target.id);
    const queue = [target.id];

    // Nếu người được chọn là dâu/rể (không có cha mẹ trên cây nhưng có vợ/chồng thuộc dòng họ)
    const targetParents = (target.parent_ids || []).filter((pid) => map.has(pid));
    if (targetParents.length === 0) {
        const linkedSpouse = (target.spouse_ids || [])
            .map((sid) => map.get(sid))
            .find((sp) => sp && ((sp.parent_ids || []).some((pid) => map.has(pid)) || sp.lineage_type === 'noi_toc'));
        if (linkedSpouse && !visited.has(linkedSpouse.id)) {
            visited.add(linkedSpouse.id);
            nodeIds.add(linkedSpouse.id);
            edgeKeys.add(`${linkedSpouse.id}->${target.id}`);
            edgeKeys.add(`${target.id}->${linkedSpouse.id}`);
            queue.push(linkedSpouse.id);
        }
    }

    while (queue.length > 0) {
        const currId = queue.shift();
        const curr = map.get(currId);
        if (!curr) continue;

        const validParents = (curr.parent_ids || []).filter((pid) => map.has(pid));
        if (validParents.length === 0) {
            if (!rootIds.includes(currId)) rootIds.push(currId);
            continue;
        }

        // Nếu cha mẹ là 1 cặp hôn phối, đánh dấu cả cạnh nối giữa 2 cha mẹ để đường phả hệ liền mạch
        if (validParents.length === 2) {
            edgeKeys.add(`${validParents[0]}->${validParents[1]}`);
            edgeKeys.add(`${validParents[1]}->${validParents[0]}`);
        }

        validParents.forEach((pid) => {
            edgeKeys.add(`${pid}->${currId}`);
            edgeKeys.add(`${currId}->${pid}`);
            nodeIds.add(pid);
            if (!visited.has(pid)) {
                visited.add(pid);
                queue.push(pid);
            }
        });
    }

    return { nodeIds, edgeKeys, rootIds };
}

function normalizeNameKey(rawName) {
    return String(rawName || '')
        .trim()
        .toLowerCase()
        .replace(/\s+/g, ' ');
}

export function auditFamilyTree(members) {
    const list = members || [];
    const map = new Map(list.map((m) => [m.id, m]));
    const issues = [];
    const currentYear = new Date().getFullYear();

    // 1. Phát hiện trùng lặp thành viên (cùng họ tên + năm sinh, hoặc cùng họ tên + cùng đời / cha mẹ)
    const nameGroups = new Map();
    list.forEach((m) => {
        const key = normalizeNameKey(m.name);
        if (!key) return;
        if (!nameGroups.has(key)) nameGroups.set(key, []);
        nameGroups.get(key).push(m);
    });

    nameGroups.forEach((group) => {
        if (group.length < 2) return;
        for (let i = 0; i < group.length; i += 1) {
            for (let j = i + 1; j < group.length; j += 1) {
                const a = group[i];
                const b = group[j];
                const bYa = extractYear(a.birth_solar);
                const bYb = extractYear(b.birth_solar);
                const sameBirthYear = Boolean(bYa && bYb && bYa === bYb);
                const sameGen = Number(a.generation || 1) === Number(b.generation || 1);
                const parentsA = a.parent_ids || [];
                const parentsB = b.parent_ids || [];
                const shareParent = parentsA.length > 0 && parentsA.some((pid) => parentsB.includes(pid));

                if (sameBirthYear || shareParent) {
                    const reason = sameBirthYear
                        ? `trùng Họ tên và Năm sinh (${bYa})`
                        : 'trùng Họ tên và có chung Cha/Mẹ';
                    issues.push({
                        severity: 'error',
                        category: 'duplicate',
                        memberId: b.id,
                        memberName: b.name,
                        relatedMemberId: a.id,
                        message: `Nghi ngờ nhập trùng với "${a.name}" (Đời ${a.generation || 1}) — ${reason}.`,
                    });
                } else if (sameGen) {
                    issues.push({
                        severity: 'warning',
                        category: 'duplicate',
                        memberId: b.id,
                        memberName: b.name,
                        relatedMemberId: a.id,
                        message: `Trùng Họ tên "${a.name}" trong cùng Đời ${b.generation || 1} — hãy kiểm tra xem có bị nhập lặp hay không.`,
                    });
                }
            }
        }
    });

    // 2. Kiểm tra dữ liệu vô lý về năm sinh/mất, tuổi thọ, quan hệ cha-con & hôn phối
    const seenSpousePairs = new Set();

    list.forEach((m) => {
        const bY = extractYear(m.birth_solar);
        const dY = extractYear(m.death_solar);
        const isAdopted = m.child_relation === 'nuoi' || m.lineage_type === 'con_nuoi';

        if (bY && bY > currentYear) {
            issues.push({
                severity: 'error',
                category: 'logic',
                memberId: m.id,
                memberName: m.name,
                message: `Năm sinh (${bY}) đang lớn hơn năm hiện tại (${currentYear}).`,
            });
        }

        if (dY && dY > currentYear) {
            issues.push({
                severity: 'error',
                category: 'logic',
                memberId: m.id,
                memberName: m.name,
                message: `Năm mất (${dY}) đang lớn hơn năm hiện tại (${currentYear}).`,
            });
        }

        if (bY && dY && dY < bY) {
            issues.push({
                severity: 'error',
                category: 'logic',
                memberId: m.id,
                memberName: m.name,
                message: `Năm mất (${dY}) nhỏ hơn năm sinh (${bY}).`,
            });
        }

        if (m.is_alive !== false && dY) {
            issues.push({
                severity: 'warning',
                category: 'logic',
                memberId: m.id,
                memberName: m.name,
                message: `Đang chọn "Hiện còn sống" nhưng lại có Năm mất (${dY}).`,
            });
        }

        if (m.is_alive !== false && bY && (currentYear - bY) > 120) {
            issues.push({
                severity: 'warning',
                category: 'logic',
                memberId: m.id,
                memberName: m.name,
                message: `Năm sinh (${bY}) tính đến nay đã ${currentYear - bY} tuổi nhưng vẫn để trạng thái "Hiện còn sống".`,
            });
        }

        if (bY && dY && (dY - bY) > 125) {
            issues.push({
                severity: 'warning',
                category: 'logic',
                memberId: m.id,
                memberName: m.name,
                message: `Khoảng cách Năm sinh (${bY}) – Năm mất (${dY}) là ${dY - bY} năm, cần kiểm tra lại.`,
            });
        }

        if (!m.is_alive && !m.death_anniversary && !m.death_lunar) {
            issues.push({
                severity: 'warning',
                category: 'memorial',
                memberId: m.id,
                memberName: m.name,
                message: 'Đã khuất nhưng chưa ghi Ngày giỗ Âm lịch (để hiển thị trên Lịch Giỗ).',
            });
        }

        (m.parent_ids || []).forEach((pid) => {
            const p = map.get(pid);
            if (!p) return;
            if (Number(m.generation || 1) <= Number(p.generation || 1)) {
                issues.push({
                    severity: 'error',
                    category: 'logic',
                    memberId: m.id,
                    memberName: m.name,
                    message: `Đời (${m.generation}) phải lớn hơn đời của ${p.name} (Đời ${p.generation}).`,
                });
            }
            const pbY = extractYear(p.birth_solar);
            const pdY = extractYear(p.death_solar);
            if (bY && pbY && !isAdopted) {
                const diff = bY - pbY;
                if (diff < 13) {
                    issues.push({
                        severity: diff <= 0 ? 'error' : 'warning',
                        category: 'logic',
                        memberId: m.id,
                        memberName: m.name,
                        message: diff <= 0
                            ? `Năm sinh (${bY}) bằng hoặc sớm hơn thân sinh ${p.name} (${pbY}).`
                            : `Năm sinh (${bY}) cách thân sinh ${p.name} (${pbY}) dưới 13 năm.`,
                    });
                } else if (diff > 75) {
                    issues.push({
                        severity: 'warning',
                        category: 'logic',
                        memberId: m.id,
                        memberName: m.name,
                        message: `Năm sinh (${bY}) cách thân sinh ${p.name} (${pbY}) tới ${diff} năm, cần kiểm tra lại.`,
                    });
                }
            }
            if (bY && pdY && !isAdopted) {
                const maxAllowedYear = p.gender === 'F' ? pdY : pdY + 1;
                if (bY > maxAllowedYear) {
                    issues.push({
                        severity: 'error',
                        category: 'logic',
                        memberId: m.id,
                        memberName: m.name,
                        message: `Năm sinh (${bY}) diễn ra sau khi ${p.gender === 'F' ? 'thân mẫu' : 'thân phụ'} ${p.name} đã mất (${pdY}).`,
                    });
                }
            }
        });

        // Kiểm tra hôn phối bất thường (cận huyết trực hệ / lệch đời quá lớn)
        (m.spouse_ids || []).forEach((sid) => {
            const sp = map.get(sid);
            if (!sp) return;
            const pairKey = [m.id, sp.id].sort().join('|');
            if (seenSpousePairs.has(pairKey)) return;
            seenSpousePairs.add(pairKey);

            const isDirectParentChild = (m.parent_ids || []).includes(sp.id) || (sp.parent_ids || []).includes(m.id);
            const shareBothParents = (m.parent_ids || []).length > 0
                && (m.parent_ids || []).some((pid) => (sp.parent_ids || []).includes(pid));

            if (isDirectParentChild || shareBothParents) {
                issues.push({
                    severity: 'error',
                    category: 'logic',
                    memberId: m.id,
                    memberName: m.name,
                    message: `Quan hệ hôn phối bất hợp lý giữa "${m.name}" và "${sp.name}" (đang cùng huyết thống trực hệ / cùng cha mẹ).`,
                });
            } else if (Math.abs(Number(m.generation || 1) - Number(sp.generation || 1)) >= 2) {
                issues.push({
                    severity: 'warning',
                    category: 'logic',
                    memberId: m.id,
                    memberName: m.name,
                    message: `Hôn phối giữa "${m.name}" (Đời ${m.generation || 1}) và "${sp.name}" (Đời ${sp.generation || 1}) lệch từ 2 đời trở lên.`,
                });
            }
        });

        const hasAnyLink = (m.parent_ids || []).some((pid) => map.has(pid))
            || (m.spouse_ids || []).some((sid) => map.has(sid))
            || list.some((other) => (other.parent_ids || []).includes(m.id));
        if (list.length > 1 && !hasAnyLink) {
            issues.push({
                severity: 'warning',
                category: 'orphan',
                memberId: m.id,
                memberName: m.name,
                message: 'Thành viên đang rời rạc, chưa nối vào cha/mẹ, vợ/chồng hoặc con nào.',
            });
        }
    });

    // Thống kê chi tiết
    const byGen = new Map();
    const byBranch = new Map();
    let maleCount = 0;
    let femaleCount = 0;
    let aliveCount = 0;
    let deceasedCount = 0;
    let memorialCount = 0;
    let multiSpouseCount = 0;
    let longevitySum = 0;
    let longevitySamples = 0;
    let eldestLiving = null;

    list.forEach((m) => {
        const g = Math.max(1, Number(m.generation || 1));
        byGen.set(g, (byGen.get(g) || 0) + 1);
        const br = (m.clan_branch || '').trim() || 'Chưa phân chi';
        byBranch.set(br, (byBranch.get(br) || 0) + 1);

        if (m.gender === 'F') femaleCount++;
        else maleCount++;

        if (m.is_alive !== false) {
            aliveCount++;
            const ageObj = computeAgeAndLongevity(m);
            if (ageObj.age !== null && (!eldestLiving || ageObj.age > eldestLiving.age)) {
                eldestLiving = { id: m.id, name: m.name, age: ageObj.age, gen: g };
            }
        } else {
            deceasedCount++;
            if (m.death_anniversary || m.death_lunar) memorialCount++;
            const lon = computeAgeAndLongevity(m);
            if (lon.age !== null) {
                longevitySum += lon.age;
                longevitySamples++;
            }
        }

        if ((m.spouse_ids || []).length > 1) multiSpouseCount++;
    });

    return {
        issues,
        stats: {
            total: list.length,
            generations: byGen.size,
            maxGen: byGen.size > 0 ? Math.max(...byGen.keys()) : 0,
            maleCount,
            femaleCount,
            aliveCount,
            deceasedCount,
            memorialCount,
            multiSpouseCount,
            avgLongevity: longevitySamples > 0 ? Math.round(longevitySum / longevitySamples) : null,
            eldestLiving,
            byGen: Array.from(byGen.entries()).sort((a, b) => a[0] - b[0]),
            byBranch: Array.from(byBranch.entries()).sort((a, b) => b[1] - a[1]),
        },
    };
}

/**
 * Kiểm tra trực tiếp dữ liệu trùng / vô lý cho 1 thành viên đang sửa trong Drawer theo thời gian thực.
 */
export function auditSingleMember(candidateMember, allMembers) {
    if (!candidateMember || !candidateMember.id) return [];
    const merged = (allMembers || []).map((item) => (item.id === candidateMember.id ? candidateMember : item));
    if (!merged.some((item) => item.id === candidateMember.id)) {
        merged.push(candidateMember);
    }
    const { issues } = auditFamilyTree(merged);
    return issues.filter(
        (iss) => iss.memberId === candidateMember.id || iss.relatedMemberId === candidateMember.id
    );
}

/**
 * Xuất dữ liệu sang chuẩn quốc tế GEDCOM 5.5.1 (.ged).
 */
export function exportToGedcom(state) {
    const members = state.members || [];
    const idToXref = new Map(members.map((m, idx) => [m.id, `@I${idx + 1}@`]));
    const lines = [
        '0 HEAD',
        '1 SOUR MAYHEN_VN',
        '2 NAME May Hen Gia Pha Studio',
        '2 VERS 2.0',
        '1 GEDC',
        '2 VERS 5.5.1',
        '2 FORM LINEAGE-LINKED',
        '1 CHAR UTF-8',
        `1 NOTE ${String(state.title || 'Gia Pha').replace(/[\r\n]+/g, ' ')}`,
    ];

    // Tạo bảng gia đình (FAM) theo từng cặp hôn phối hoặc cha/mẹ đơn thân
    const families = new Map();
    const getFamKey = (p1, p2) => [p1 || '', p2 || ''].sort().join('|');

    members.forEach((m) => {
        (m.spouse_ids || []).forEach((sid) => {
            const key = getFamKey(m.id, sid);
            if (!families.has(key)) {
                const sp = members.find((x) => x.id === sid);
                const husb = m.gender === 'M' ? m.id : (sp?.gender === 'M' ? sp.id : m.id);
                const wife = husb === m.id ? sid : m.id;
                families.set(key, { id: `@F${families.size + 1}@`, husb, wife, children: [] });
            }
        });
    });

    members.forEach((m) => {
        if (!Array.isArray(m.parent_ids) || m.parent_ids.length === 0) return;
        const p1 = m.parent_ids[0];
        const p2 = m.parent_ids[1] || '';
        const key = getFamKey(p1, p2);
        if (!families.has(key)) {
            const pm1 = members.find((x) => x.id === p1);
            families.set(key, {
                id: `@F${families.size + 1}@`,
                husb: pm1?.gender !== 'F' ? p1 : (p2 || null),
                wife: pm1?.gender === 'F' ? p1 : (p2 || null),
                children: [],
            });
        }
        const fam = families.get(key);
        if (!fam.children.includes(m.id)) fam.children.push(m.id);
    });

    const famsByMember = new Map();
    const famcByMember = new Map();
    families.forEach((fam) => {
        if (fam.husb) {
            if (!famsByMember.has(fam.husb)) famsByMember.set(fam.husb, []);
            famsByMember.get(fam.husb).push(fam.id);
        }
        if (fam.wife) {
            if (!famsByMember.has(fam.wife)) famsByMember.set(fam.wife, []);
            famsByMember.get(fam.wife).push(fam.id);
        }
        fam.children.forEach((cid) => famcByMember.set(cid, fam.id));
    });

    members.forEach((m) => {
        const xref = idToXref.get(m.id);
        const parts = String(m.name || '').trim().split(/\s+/);
        const surname = parts.length > 1 ? parts[0] : '';
        const given = parts.length > 1 ? parts.slice(1).join(' ') : (parts[0] || 'Unknown');
        lines.push(`0 ${xref} INDI`);
        lines.push(`1 NAME ${given} /${surname}/`);
        lines.push(`1 SEX ${m.gender === 'F' ? 'F' : 'M'}`);
        if (m.birth_solar || m.hometown) {
            lines.push('1 BIRT');
            if (m.birth_solar) lines.push(`2 DATE ${m.birth_solar}`);
            if (m.hometown) lines.push(`2 PLAC ${m.hometown}`);
        }
        if (!m.is_alive) {
            lines.push('1 DEAT Y');
            if (m.death_solar) lines.push(`2 DATE ${m.death_solar}`);
            if (m.burial_place) lines.push(`2 PLAC ${m.burial_place}`);
        }
        if (m.occupation) lines.push(`1 OCCU ${m.occupation}`);
        const notes = [
            `Đời ${m.generation || 1}`,
            m.clan_branch ? `Chi: ${m.clan_branch}` : '',
            m.courtesy_name ? `Tự: ${m.courtesy_name}` : '',
            m.death_anniversary ? `Giỗ ÂL: ${m.death_anniversary}` : '',
            m.bio ? m.bio.replace(/[\r\n]+/g, ' ') : '',
        ].filter(Boolean).join(' | ');
        if (notes) lines.push(`1 NOTE ${notes}`);
        if (famcByMember.has(m.id)) lines.push(`1 FAMC ${famcByMember.get(m.id)}`);
        (famsByMember.get(m.id) || []).forEach((fid) => lines.push(`1 FAMS ${fid}`));
    });

    families.forEach((fam) => {
        lines.push(`0 ${fam.id} FAM`);
        if (fam.husb && idToXref.has(fam.husb)) lines.push(`1 HUSB ${idToXref.get(fam.husb)}`);
        if (fam.wife && idToXref.has(fam.wife)) lines.push(`1 WIFE ${idToXref.get(fam.wife)}`);
        fam.children.forEach((cid) => {
            if (idToXref.has(cid)) lines.push(`1 CHIL ${idToXref.get(cid)}`);
        });
    });

    lines.push('0 TRLR');
    return lines.join('\r\n');
}

/**
 * Nhập dữ liệu từ tệp GEDCOM 5.5.1 (.ged) sang mảng thành viên Mây Hẹn.
 */
export function parseGedcomToMembers(gedText) {
    const lines = String(gedText || '').replace(/\r\n/g, '\n').split('\n');
    const indis = new Map();
    const fams = new Map();
    let curr = null;
    let currType = null;
    let subTag = '';

    lines.forEach((raw) => {
        const line = raw.trim();
        if (!line) return;
        const m = line.match(/^(\d+)\s+(?:(@[^@]+@)\s+)?([A-Z0-9_]+)(?:\s+(.*))?$/);
        if (!m) return;
        const level = Number(m[1]);
        const xref = m[2] || '';
        const tag = m[3];
        const val = (m[4] || '').trim();

        if (level === 0) {
            subTag = '';
            if (tag === 'INDI' && xref) {
                currType = 'INDI';
                curr = {
                    id: 'g_' + xref.replace(/[^a-zA-Z0-9]/g, ''),
                    xref,
                    name: 'Chưa rõ tên',
                    gender: 'M',
                    is_alive: true,
                    birth_solar: '',
                    death_solar: '',
                    hometown: '',
                    burial_place: '',
                    occupation: '',
                    bio: '',
                    parent_ids: [],
                    spouse_ids: [],
                };
                indis.set(xref, curr);
            } else if (tag === 'FAM' && xref) {
                currType = 'FAM';
                curr = { xref, husb: null, wife: null, children: [] };
                fams.set(xref, curr);
            } else {
                curr = null;
                currType = null;
            }
            return;
        }

        if (!curr) return;

        if (currType === 'INDI') {
            if (level === 1) {
                subTag = tag;
                if (tag === 'NAME') {
                    const clean = val.replace(/\//g, '').replace(/\s+/g, ' ').trim();
                    if (clean) curr.name = clean;
                } else if (tag === 'SEX') {
                    curr.gender = val.toUpperCase() === 'F' ? 'F' : 'M';
                } else if (tag === 'DEAT') {
                    curr.is_alive = false;
                } else if (tag === 'OCCU') {
                    curr.occupation = val;
                } else if (tag === 'NOTE') {
                    curr.bio = curr.bio ? `${curr.bio}\n${val}` : val;
                }
            } else if (level === 2) {
                if (subTag === 'BIRT' && tag === 'DATE') curr.birth_solar = val;
                if (subTag === 'BIRT' && tag === 'PLAC') curr.hometown = val;
                if (subTag === 'DEAT' && tag === 'DATE') { curr.death_solar = val; curr.is_alive = false; }
                if (subTag === 'DEAT' && tag === 'PLAC') curr.burial_place = val;
            }
        } else if (currType === 'FAM' && level === 1) {
            if (tag === 'HUSB') curr.husb = val;
            if (tag === 'WIFE') curr.wife = val;
            if (tag === 'CHIL') curr.children.push(val);
        }
    });

    fams.forEach((fam) => {
        const h = fam.husb ? indis.get(fam.husb) : null;
        const w = fam.wife ? indis.get(fam.wife) : null;
        if (h && w) {
            if (!h.spouse_ids.includes(w.id)) h.spouse_ids.push(w.id);
            if (!w.spouse_ids.includes(h.id)) w.spouse_ids.push(h.id);
        }
        fam.children.forEach((cRef, idx) => {
            const c = indis.get(cRef);
            if (!c) return;
            if (h && !c.parent_ids.includes(h.id)) c.parent_ids.push(h.id);
            if (w && !c.parent_ids.includes(w.id)) c.parent_ids.push(w.id);
            c.birth_order = idx + 1;
        });
    });

    const list = Array.from(indis.values()).map((x) => ensureMemberShape(x));
    assignGenerationsFromGraph(list);
    return list;
}

export function assignGenerationsFromGraph(members) {
    const map = new Map(members.map((m) => [m.id, m]));
    const roots = members.filter((m) => !m.parent_ids.some((pid) => map.has(pid)));
    const visited = new Set();
    const q = roots.map((r) => ({ id: r.id, gen: 1 }));
    while (q.length > 0) {
        const { id, gen } = q.shift();
        if (visited.has(id)) continue;
        visited.add(id);
        const m = map.get(id);
        if (!m) continue;
        m.generation = Math.max(1, Math.min(30, gen));
        m.spouse_ids.forEach((sid) => {
            if (!visited.has(sid) && map.has(sid)) {
                map.get(sid).generation = m.generation;
                visited.add(sid);
            }
        });
        members.forEach((cand) => {
            if (!visited.has(cand.id) && cand.parent_ids.includes(id)) {
                q.push({ id: cand.id, gen: gen + 1 });
            }
        });
    }
}

/**
 * Xuất bảng danh bạ dòng họ ra Excel CSV (UTF-8 BOM — mở không lỗi font tiếng Việt).
 */
export function exportToCsv(state) {
    const headers = [
        'id', 'name', 'gender', 'generation', 'birth_order', 'title_role', 'clan_branch',
        'lineage_type', 'child_relation', 'courtesy_name', 'pseudonym', 'posthumous_name',
        'is_alive', 'birth_solar', 'birth_lunar', 'death_solar', 'death_lunar', 'death_anniversary',
        'hometown', 'residence', 'burial_place', 'occupation', 'education', 'achievements',
        'parent_ids', 'spouse_ids', 'bio',
    ];
    const esc = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
    const rows = [headers.join(',')];
    (state.members || []).forEach((m) => {
        rows.push([
            m.id, m.name, m.gender, m.generation, m.birth_order, m.title_role || '', m.clan_branch || '',
            m.lineage_type || 'noi_toc', m.child_relation || 'ruot', m.courtesy_name || '', m.pseudonym || '', m.posthumous_name || '',
            m.is_alive ? '1' : '0', m.birth_solar || '', m.birth_lunar || '', m.death_solar || '', m.death_lunar || '', m.death_anniversary || '',
            m.hometown || '', m.residence || '', m.burial_place || '', m.occupation || '', m.education || '', m.achievements || '',
            (m.parent_ids || []).join('|'), (m.spouse_ids || []).join('|'), m.bio || '',
        ].map(esc).join(','));
    });
    return '\uFEFF' + rows.join('\r\n');
}

/**
 * Phân tích tệp CSV (RFC-4180) thành danh sách thành viên.
 */
export function parseCsvToMembers(csvText) {
    const clean = String(csvText || '').replace(/^\uFEFF/, '');
    const rows = [];
    let row = [];
    let field = '';
    let inQuotes = false;

    for (let i = 0; i < clean.length; i++) {
        const ch = clean[i];
        const next = clean[i + 1];
        if (inQuotes) {
            if (ch === '"' && next === '"') {
                field += '"';
                i++;
            } else if (ch === '"') {
                inQuotes = false;
            } else {
                field += ch;
            }
        } else if (ch === '"') {
            inQuotes = true;
        } else if (ch === ',') {
            row.push(field);
            field = '';
        } else if (ch === '\r' && next === '\n') {
            row.push(field);
            rows.push(row);
            row = [];
            field = '';
            i++;
        } else if (ch === '\n' || ch === '\r') {
            row.push(field);
            rows.push(row);
            row = [];
            field = '';
        } else {
            field += ch;
        }
    }
    if (field !== '' || row.length > 0) {
        row.push(field);
        rows.push(row);
    }

    if (rows.length < 2) return [];
    const headers = rows[0].map((h) => h.trim().toLowerCase());
    const idxOf = (name) => headers.indexOf(name);
    const out = [];

    for (let r = 1; r < rows.length; r++) {
        const cols = rows[r];
        const get = (k) => {
            const idx = idxOf(k);
            return idx >= 0 && cols[idx] !== undefined ? cols[idx].trim() : '';
        };
        const name = get('name') || get('ho_ten') || get('họ và tên');
        if (!name) continue;
        const rawAlive = get('is_alive').toLowerCase();
        const isAlive = rawAlive === '' ? true : !['0', 'false', 'no', 'mất', 'đã mất'].includes(rawAlive);
        const rawGender = get('gender').toLowerCase();
        const gender = ['f', 'nữ', 'nu', 'female'].includes(rawGender) ? 'F' : 'M';

        out.push(ensureMemberShape({
            id: get('id') || `csv_${r}_${Date.now().toString(36)}`,
            name,
            gender,
            generation: Number(get('generation') || 1) || 1,
            birth_order: Number(get('birth_order') || 1) || 1,
            title_role: get('title_role'),
            clan_branch: get('clan_branch'),
            lineage_type: get('lineage_type') || 'noi_toc',
            child_relation: get('child_relation') || 'ruot',
            courtesy_name: get('courtesy_name'),
            pseudonym: get('pseudonym'),
            posthumous_name: get('posthumous_name'),
            is_alive: isAlive,
            birth_solar: get('birth_solar'),
            birth_lunar: get('birth_lunar'),
            death_solar: get('death_solar'),
            death_lunar: get('death_lunar'),
            death_anniversary: get('death_anniversary'),
            hometown: get('hometown'),
            residence: get('residence'),
            burial_place: get('burial_place'),
            occupation: get('occupation'),
            education: get('education'),
            achievements: get('achievements'),
            parent_ids: get('parent_ids') ? get('parent_ids').split(/[|;]/).map((s) => s.trim()).filter(Boolean) : [],
            spouse_ids: get('spouse_ids') ? get('spouse_ids').split(/[|;]/).map((s) => s.trim()).filter(Boolean) : [],
            bio: get('bio'),
        }));
    }

    return out;
}

/**
 * Xuất toàn bộ Lịch Giỗ Dòng Họ ra tệp .ics nạp Google Calendar / Apple Calendar.
 */
export function exportMemorialsToIcs(state) {
    const year = new Date().getFullYear();
    const memorials = (state.members || []).filter((m) => !m.is_alive && (m.death_anniversary || m.death_solar));
    const lines = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//MayHen.vn//Gia Pha Online//VI',
        'CALSCALE:GREGORIAN',
        `X-WR-CALNAME:Lich Gio ${String(state.title || 'Dong Ho').replace(/[\r\n]+/g, ' ')}`,
    ];

    memorials.forEach((m, i) => {
        // Ưu tiên ngày dương nếu có, fallback lấy ngày/tháng ghi chú kèm nhắc Âm lịch
        const dMatch = String(m.death_solar || '').match(/(\d{4})-(\d{2})-(\d{2})/);
        const lMatch = parseLunarDayMonth(m.death_anniversary || m.death_lunar);
        const mm = dMatch ? dMatch[2] : (lMatch.month <= 12 ? String(lMatch.month).padStart(2, '0') : '01');
        const dd = dMatch ? dMatch[3] : (lMatch.day <= 31 ? String(lMatch.day).padStart(2, '0') : '01');
        const dt = `${year}${mm}${dd}`;

        lines.push('BEGIN:VEVENT');
        lines.push(`UID:mayhen-gio-${m.id}-${i}@mayhen.vn`);
        lines.push(`DTSTART;VALUE=DATE:${dt}`);
        lines.push('RRULE:FREQ=YEARLY');
        lines.push(`SUMMARY:Ngày giỗ ${m.name} (Đời ${m.generation || 1})`);
        lines.push(`DESCRIPTION:Ngày giỗ Âm lịch: ${m.death_anniversary || m.death_lunar || 'Chưa rõ'}\\nAn táng: ${m.burial_place || 'Chưa rõ'}\\nGia phả: ${state.title || ''}`);
        lines.push('END:VEVENT');
    });

    lines.push('END:VCALENDAR');
    return lines.join('\r\n');
}

/**
 * 3 Bộ Khởi Tạo Nhanh: Dòng họ 4 đời đa thê, Gia đình 3 đời, hoặc Cụ Thủy Tổ trống.
 */
export function createQuickPresetMembers(presetKey, surname = 'Nguyễn') {
    const ho = (String(surname || 'Nguyễn').trim().split(/\s+/)[0]) || 'Nguyễn';
    if (presetKey === 'blank_founder') {
        return [
            ensureMemberShape({
                id: 'm_founder',
                name: `${ho} Thủy Tổ`,
                title_role: 'thuy_to',
                clan_branch: 'Chi Trưởng',
                gender: 'M',
                generation: 1,
                birth_order: 1,
                is_alive: false,
            }),
        ];
    }
    if (presetKey === 'nuclear_3gen') {
        return [
            ensureMemberShape({ id: 'g1_a', name: `${ho} Văn An`, title_role: 'thuy_to', clan_branch: 'Chi Trưởng', gender: 'M', generation: 1, birth_order: 1, is_alive: true, birth_solar: '1950', spouse_ids: ['g1_b'], spouse_relations: [{ id: 'g1_b', type: 'chinh_that', year: '1974', note: '' }] }),
            ensureMemberShape({ id: 'g1_b', name: 'Trần Thị Bình', title_role: 'chinh_that', lineage_type: 'dau_re', clan_branch: 'Chi Trưởng', gender: 'F', generation: 1, birth_order: 1, is_alive: true, birth_solar: '1953', spouse_ids: ['g1_a'], spouse_relations: [{ id: 'g1_a', type: 'chong', year: '1974', note: '' }] }),
            ensureMemberShape({ id: 'g2_a', name: `${ho} Minh Tuấn`, title_role: 'truong_nam', clan_branch: 'Chi Trưởng', gender: 'M', generation: 2, birth_order: 1, is_alive: true, birth_solar: '1976', parent_ids: ['g1_a', 'g1_b'], spouse_ids: ['g2_b'], spouse_relations: [{ id: 'g2_b', type: 'chinh_that', year: '2002', note: '' }] }),
            ensureMemberShape({ id: 'g2_b', name: 'Lê Thu Trang', title_role: 'chinh_that', lineage_type: 'dau_re', clan_branch: 'Chi Trưởng', gender: 'F', generation: 2, birth_order: 1, is_alive: true, birth_solar: '1979', spouse_ids: ['g2_a'], spouse_relations: [{ id: 'g2_a', type: 'chong', year: '2002', note: '' }] }),
            ensureMemberShape({ id: 'g2_c', name: `${ho} Phương Thảo`, title_role: 'ut_nu', clan_branch: 'Chi Ngoại', gender: 'F', generation: 2, birth_order: 2, is_alive: true, birth_solar: '1982', parent_ids: ['g1_a', 'g1_b'] }),
            ensureMemberShape({ id: 'g3_a', name: `${ho} Gia Bảo`, title_role: 'dich_ton', clan_branch: 'Chi Trưởng', gender: 'M', generation: 3, birth_order: 1, is_alive: true, birth_solar: '2005', parent_ids: ['g2_a', 'g2_b'] }),
            ensureMemberShape({ id: 'g3_b', name: `${ho} Khánh Linh`, title_role: 'ut_nu', clan_branch: 'Chi Trưởng', gender: 'F', generation: 3, birth_order: 2, is_alive: true, birth_solar: '2009', parent_ids: ['g2_a', 'g2_b'] }),
        ];
    }
    return null;
}

/**
 * TỪ ĐIỂN XƯNG HÔ HỌ HÀNG 3 MIỀN VIỆT NAM (BẮC — TRUNG — NAM)
 * Dùng cho cả tính năng Tra Tên 3 Miền trực tiếp và đối chiếu kết quả Cửu Tộc.
 */
export const VIETNAMESE_KINSHIP_3_REGIONS_GLOSSARY = [
    { relation: 'Người sinh ra mình (Nam)', bac: 'Bố / Thầy / Cha', trung: 'Ba / Cha / Tía / Bọ', nam: 'Ba / Tía', note: 'Miền Trung (Huế/Quảng Bình/Nghệ An) thường gọi Cha, Ba hoặc Bọ; miền Nam phổ biến Ba hoặc Tía.' },
    { relation: 'Người sinh ra mình (Nữ)', bac: 'Mẹ / U / Bu', trung: 'Mạ / Mệ / Mẹ / O', nam: 'Má / Mẹ', note: 'Người Huế gọi là Mạ; miền Nam phổ biến Má.' },
    { relation: 'Ông / Bà (Bậc trên 2 đời)', bac: 'Ông Nội / Bà Nội • Ông Ngoại / Bà Ngoại', trung: 'Ông Nội / Mệ Nội (Bà Nội) • Ông Ngoại / Mệ Ngoại', nam: 'Ông Nội / Bà Nội • Ông Ngoại / Bà Ngoại', note: 'Ở Huế hay gọi thân mật là Ôn / Mệ.' },
    { relation: 'Bậc trên 3 đời (Cha/Mẹ của Ông Bà)', bac: 'Cụ Ông / Cụ Bà', trung: 'Ông Cố / Bà Cố', nam: 'Ông Cố / Bà Cố', note: 'Miền Bắc gọi Cụ, miền Trung và miền Nam gọi Ông Cố / Bà Cố.' },
    { relation: 'Bậc trên 4 đời (Cha/Mẹ của Cụ/Cố)', bac: 'Kỵ Ông / Kỵ Bà', trung: 'Ông Sơ / Bà Sơ', nam: 'Ông Sơ / Bà Sơ', note: 'Miền Bắc gọi Kỵ; miền Trung và miền Nam gọi Ông Sơ / Bà Sơ.' },
    { relation: 'Anh ruột lớn nhất trong nhà', bac: 'Anh Cả', trung: 'Anh Cả / Anh Hai', nam: 'Anh Hai', note: 'Miền Nam không gọi "Anh Cả/Chị Cả" mà đếm thứ bậc bắt đầu từ Hai (Anh Hai, Chị Hai, Ba, Tư...).' },
    { relation: 'Chị ruột lớn nhất trong nhà', bac: 'Chị Cả', trung: 'Chị Cả / Chị Hai', nam: 'Chị Hai', note: 'Miền Nam bắt đầu từ Chị Hai; miền Bắc gọi Chị Cả.' },
    { relation: 'Anh trai của Bố (Bên Nội)', bac: 'Bác trai', trung: 'Bác trai', nam: 'Bác trai', note: 'Cả 3 miền đều gọi là Bác.' },
    { relation: 'Vợ của anh trai Bố', bac: 'Bác gái', trung: 'Bác gái', nam: 'Bác gái', note: 'Đồng nhất cả 3 miền.' },
    { relation: 'Em trai của Bố (Bên Nội)', bac: 'Chú', trung: 'Chú', nam: 'Chú', note: 'Đồng nhất cả 3 miền.' },
    { relation: 'Vợ của em trai Bố', bac: 'Thím', trung: 'Thím', nam: 'Thím', note: 'Đồng nhất cả 3 miền.' },
    { relation: 'Chị gái của Bố (Bên Nội)', bac: 'Bác gái', trung: 'O / Cô', nam: 'Cô (Cô Hai/Ba...)', note: 'Miền Bắc gọi chị của bố là Bác gái; miền Trung gọi O; miền Nam gọi Cô (không phân biệt chị hay em của ba).' },
    { relation: 'Em gái của Bố (Bên Nội)', bac: 'Cô', trung: 'O / Cô', nam: 'Cô', note: 'Miền Trung (Huế, Nghệ Tĩnh, Quảng Trị...) đặc trưng gọi là O.' },
    { relation: 'Chồng của chị/em gái Bố', bac: 'Bác trai (chồng chị) / Chú (chồng em)', trung: 'Dượng', nam: 'Dượng', note: 'Miền Bắc gọi Bác/Chú; miền Trung & miền Nam đều gọi là Dượng.' },
    { relation: 'Anh trai của Mẹ (Bên Ngoại)', bac: 'Bác trai', trung: 'Cậu', nam: 'Cậu', note: 'Miền Bắc gọi anh của mẹ là Bác; miền Trung & miền Nam đều gọi Cậu.' },
    { relation: 'Em trai của Mẹ (Bên Ngoại)', bac: 'Cậu', trung: 'Cậu', nam: 'Cậu', note: 'Đồng nhất cả 3 miền.' },
    { relation: 'Vợ của anh/em trai Mẹ', bac: 'Bác gái (vợ anh) / Mợ (vợ em)', trung: 'Mợ', nam: 'Mợ', note: 'Miền Trung & miền Nam đều gọi vợ của Cậu là Mợ.' },
    { relation: 'Chị gái của Mẹ (Bên Ngoại)', bac: 'Bác gái', trung: 'Dì', nam: 'Dì', note: 'Miền Bắc gọi chị của mẹ là Bác gái; miền Trung & miền Nam gọi Dì.' },
    { relation: 'Em gái của Mẹ (Bên Ngoại)', bac: 'Dì', trung: 'Dì', nam: 'Dì', note: 'Đồng nhất cả 3 miền.' },
    { relation: 'Chồng của chị/em gái Mẹ', bac: 'Bác trai (chồng chị) / Chú (chồng em)', trung: 'Dượng', nam: 'Dượng', note: 'Miền Trung & miền Nam đều gọi là Dượng.' },
    { relation: 'Con của Cháu (Bậc dưới 3 đời)', bac: 'Chắt', trung: 'Chắt', nam: 'Cháu cố', note: 'Miền Nam gọi Cháu cố (tương ứng Ông/Bà Cố).' },
    { relation: 'Con của Chắt (Bậc dưới 4 đời)', bac: 'Chút / Chít', trung: 'Chít', nam: 'Cháu sơ', note: 'Miền Nam gọi Cháu sơ (tương ứng Ông/Bà Sơ).' },
    { relation: 'Cách tự xưng với Cô/Chú/Bác/Cậu/Dì', bac: 'Cháu', trung: 'Con / Cháu', nam: 'Con', note: 'Người miền Nam & nhiều vùng miền Trung xưng "Con" với Cô, Chú, Bác, Cậu, Dì để thể hiện sự gần gũi.' },
];

/**
 * Quy đổi 1 danh xưng đơn từ kết quả Cửu Tộc sang sắc thái 3 miền (Bắc / Trung / Nam).
 */
function adaptSingleTermByRegion(term, region) {
    const t = String(term || '—').trim();
    if (!t || t === '—' || t === 'Bản thân') return t;

    const rules = {
        trung: [
            [/^Cha$/i, 'Ba / Cha'],
            [/^Mẹ$/i, 'Mạ / Mẹ'],
            [/^Cụ Ông(.*)$/i, 'Ông Cố$1'],
            [/^Cụ Bà(.*)$/i, 'Bà Cố$1'],
            [/\(Cố\)/gi, ''],
            [/^Kỵ Ông(.*)$/i, 'Ông Sơ$1'],
            [/^Kỵ Bà(.*)$/i, 'Bà Sơ$1'],
            [/\(Sơ\)/gi, ''],
            [/^Chút \(Chít\)$/i, 'Chít'],
            [/^Cô$/i, 'O / Cô'],
            [/^Bác gái \(Cô cả\)$/i, 'O / Bác gái'],
            [/^Bác \(Cậu cả\)$/i, 'Cậu'],
            [/^Bác gái \(Dì cả\)$/i, 'Dì'],
            [/^Dượng \(Chú rể\)$/i, 'Dượng'],
            [/^Cháu$/i, 'Con / Cháu'],
            [/^Cháu (nội|ngoại)$/i, 'Cháu $1'],
            [/^Anh \(Cả\)$/i, 'Anh Cả / Anh Hai'],
            [/^Chị \(Cả\)$/i, 'Chị Cả / Chị Hai'],
        ],
        nam: [
            [/^Cha$/i, 'Ba / Tía'],
            [/^Mẹ$/i, 'Má / Mẹ'],
            [/^Cụ Ông(.*)$/i, 'Ông Cố$1'],
            [/^Cụ Bà(.*)$/i, 'Bà Cố$1'],
            [/\(Cố\)/gi, ''],
            [/^Kỵ Ông(.*)$/i, 'Ông Sơ$1'],
            [/^Kỵ Bà(.*)$/i, 'Bà Sơ$1'],
            [/\(Sơ\)/gi, ''],
            [/^Chắt$/i, 'Cháu cố'],
            [/^Chút \(Chít\)$/i, 'Cháu sơ'],
            [/^Bác gái \(Cô cả\)$/i, 'Cô'],
            [/^Bác \(Cậu cả\)$/i, 'Cậu'],
            [/^Bác gái \(Dì cả\)$/i, 'Dì'],
            [/^Dượng \(Chú rể\)$/i, 'Dượng'],
            [/^Cháu$/i, 'Con (Cháu)'],
            [/^Anh \(Cả\)$/i, 'Anh Hai'],
            [/^Chị \(Cả\)$/i, 'Chị Hai'],
        ],
        bac: [
            [/^Cha$/i, 'Bố / Cha'],
            [/\(Cố\)/gi, ''],
            [/\(Sơ\)/gi, ''],
            [/^Dượng \(Chú rể\)$/i, 'Chú (Dượng)'],
        ],
    };

    let out = t;
    (rules[region] || []).forEach(([regex, repl]) => {
        out = out.replace(regex, repl);
    });
    return out.replace(/\s{2,}/g, ' ').trim();
}

/**
 * Chuyển đổi kết quả calculateVietnameseKinship sang đầy đủ 3 miền Bắc – Trung – Nam.
 */
export function mapKinshipToThreeRegions(baseResult) {
    const aCallsB = baseResult?.aCallsB || '—';
    const bCallsA = baseResult?.bCallsA || '—';

    const bac = {
        aCallsB: adaptSingleTermByRegion(aCallsB, 'bac'),
        bCallsA: adaptSingleTermByRegion(bCallsA, 'bac'),
    };
    const trung = {
        aCallsB: adaptSingleTermByRegion(aCallsB, 'trung'),
        bCallsA: adaptSingleTermByRegion(bCallsA, 'trung'),
    };
    const nam = {
        aCallsB: adaptSingleTermByRegion(aCallsB, 'nam'),
        bCallsA: adaptSingleTermByRegion(bCallsA, 'nam'),
    };

    const hasRegionalDiff = bac.aCallsB !== trung.aCallsB
        || bac.aCallsB !== nam.aCallsB
        || bac.bCallsA !== trung.bCallsA
        || bac.bCallsA !== nam.bCallsA;

    const note = hasRegionalDiff
        ? 'Cách gọi có sự khác biệt thú vị theo phong tục 3 miền Bắc – Trung – Nam. Khi giao tiếp thực tế, nên ưu tiên cách xưng hô theo quê gốc của gia đình.'
        : 'Danh xưng này được sử dụng thống nhất trên cả 3 miền Bắc – Trung – Nam.';

    return { bac, trung, nam, hasRegionalDiff, note };
}

/**
 * KIỂM TRA PHẠM HÚY & GỢI Ý CHỮ LÓT DÒNG HỌ
 * So khớp tên dự kiến đặt cho con cháu với toàn bộ tổ tiên & thành viên trong cây gia phả.
 */
export function checkAncestralTabooName(members, candidateName) {
    const raw = String(candidateName || '').trim();
    const normFull = normalizeViSearch(raw);
    const tokens = normFull ? normFull.split(/\s+/).filter(Boolean) : [];
    const candidateGiven = tokens.length > 0 ? tokens[tokens.length - 1] : '';

    const exactMatches = [];
    const givenMatches = [];
    const courtesyMatches = [];
    const middleCounts = new Map();

    (members || []).forEach((m) => {
        const mNorm = normalizeViSearch(m.name || '');
        const mTokens = mNorm ? mNorm.split(/\s+/).filter(Boolean) : [];
        const mGiven = mTokens.length > 0 ? mTokens[mTokens.length - 1] : '';

        // Thu thập chữ lót (tên đệm) phổ biến của dòng họ
        if (mTokens.length >= 3) {
            const rawWords = String(m.name || '').trim().split(/\s+/);
            const mid = rawWords.slice(1, -1).join(' ');
            if (mid) {
                middleCounts.set(mid, (middleCounts.get(mid) || 0) + 1);
            }
        }

        if (!normFull) return;

        if (mNorm && mNorm === normFull) {
            exactMatches.push(m);
        } else if (candidateGiven && mGiven && mGiven === candidateGiven) {
            givenMatches.push(m);
        }

        const cNorm = normalizeViSearch(m.courtesy_name || '');
        if (cNorm && candidateGiven) {
            const cTokens = cNorm.split(/[\s,;/•-]+/).filter(Boolean);
            if (cNorm === normFull || cTokens.includes(candidateGiven)) {
                courtesyMatches.push(m);
            }
        }
    });

    const popularMiddleNames = Array.from(middleCounts.entries())
        .sort((a, b) => b[1] - a[1])
        .slice(0, 6)
        .map(([middle, count]) => ({ middle, count }));

    let severity = 'safe';
    if (exactMatches.length > 0 || courtesyMatches.length > 0) {
        severity = 'high';
    } else if (givenMatches.some((m) => !m.is_alive || Number(m.generation || 1) <= 3)) {
        severity = 'medium';
    } else if (givenMatches.length > 0) {
        severity = 'low';
    }

    return {
        candidateName: raw,
        candidateGiven,
        severity,
        exactMatches,
        givenMatches,
        courtesyMatches,
        popularMiddleNames,
    };
}

/**
 * DÒNG THỜI GIAN LỊCH SỬ DÒNG HỌ (FAMILY TIMELINE)
 * Tổng hợp tự động các mốc Sinh, Mất và Sự kiện Phả Ký theo trình tự thời gian.
 */
export function buildFamilyTimeline(members, chronicleEvents = []) {
    const items = [];

    (members || []).forEach((m) => {
        const by = extractYear(m.birth_solar);
        if (by) {
            items.push({
                year: by,
                type: 'birth',
                typeLabel: 'Ngày sinh',
                title: `${m.name} chào đời`,
                subtitle: `Đời ${m.generation || 1}${m.clan_branch ? ` • ${m.clan_branch}` : ''}${m.birth_solar ? ` • ${m.birth_solar}` : ''}`,
                memberId: m.id,
                generation: Number(m.generation || 1),
            });
        }
        const dy = extractYear(m.death_solar);
        if (dy || !m.is_alive) {
            if (dy) {
                items.push({
                    year: dy,
                    type: 'death',
                    typeLabel: 'Ngày mất / Giỗ',
                    title: `${m.name} từ trần`,
                    subtitle: `Đời ${m.generation || 1}${m.death_lunar ? ` • Giỗ Âm: ${m.death_lunar}` : ''}${m.burial_place ? ` • An táng: ${m.burial_place}` : ''}`,
                    memberId: m.id,
                    generation: Number(m.generation || 1),
                });
            }
        }
    });

    (chronicleEvents || []).forEach((ev, idx) => {
        const y = extractYear(ev?.year || ev?.date || ev?.title);
        if (y || ev?.title) {
            items.push({
                year: y || 0,
                type: 'chronicle',
                typeLabel: 'Sự kiện dòng họ',
                title: String(ev.title || ev.heading || `Sự kiện #${idx + 1}`),
                subtitle: String(ev.description || ev.content || '').slice(0, 140),
                memberId: null,
                generation: null,
            });
        }
    });

    return items.sort((a, b) => (a.year || 9999) - (b.year || 9999));
}

/**
 * TẬP TRUNG CHI / NHÁNH (FOCUS SUBTREE)
 * Thu thập tập ID hậu duệ (kèm vợ/chồng) hoặc tổ tiên trực hệ của 1 thành viên để chiếu sáng/lọc trên phả đồ.
 */
export function collectBranchMemberIds(members, rootId, mode = 'descendants') {
    const list = members || [];
    const map = new Map(list.map((m) => [m.id, m]));
    if (!map.has(rootId)) return [];

    const visited = new Set([rootId]);
    const queue = [rootId];

    if (mode === 'ancestors') {
        while (queue.length > 0) {
            const currId = queue.shift();
            const curr = map.get(currId);
            if (!curr) continue;
            (curr.parent_ids || []).forEach((pid) => {
                if (map.has(pid) && !visited.has(pid)) {
                    visited.add(pid);
                    queue.push(pid);
                }
            });
        }
        return Array.from(visited);
    }

    // Descendants + spouses
    const childrenByParent = new Map();
    list.forEach((m) => {
        (m.parent_ids || []).forEach((pid) => {
            if (!childrenByParent.has(pid)) childrenByParent.set(pid, []);
            childrenByParent.get(pid).push(m.id);
        });
    });

    while (queue.length > 0) {
        const currId = queue.shift();
        const curr = map.get(currId);
        if (!curr) continue;

        (curr.spouse_ids || []).forEach((sid) => {
            if (map.has(sid) && !visited.has(sid)) {
                visited.add(sid);
            }
        });

        (childrenByParent.get(currId) || []).forEach((cid) => {
            if (map.has(cid) && !visited.has(cid)) {
                visited.add(cid);
                queue.push(cid);
            }
        });
    }

    return Array.from(visited);
}

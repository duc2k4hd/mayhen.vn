/**
 * MAYHEN.VN — GENEALOGY EXPORT, FAN CHART & PRINT STUDIO ENGINE
 * 100% Pure Vanilla ES Module • Không dùng thư viện ngoài
 *
 * Hỗ trợ:
 * - Xuất Poster Vector SVG vô hạn độ nét (In khổ lớn A0 / A1 / A2 / A3 / A4) kèm Hoành phi, Câu đối, Dấu triện đỏ, Ảnh chân dung thật.
 * - Xuất Ảnh PNG siêu nét (2x / 3x / 4K HiDPI) an toàn bộ nhớ trình duyệt.
 * - Phả Đồ Quạt Tròn (Fan Chart SVG tương tác & xuất ảnh/in).
 * - In Cuốn Gia Phả A4 Cổ Điển (Trang bìa, Phả ký, Tộc ước, Phả hệ theo đời, Bảng Lịch Giỗ 12 tháng Âm lịch).
 */

import {
    TITLE_ROLE_LABELS,
    LINEAGE_TYPE_LABELS,
    SPOUSE_TYPE_LABELS,
    CHILD_RELATION_LABELS,
    escapeHtml,
    extractYear,
    computeAgeAndLongevity,
    getClassicalGenLabel,
    getMemberDisplayRole,
    getSpouseRelationType,
    parseLunarDayMonth,
} from './genealogy-core.js';

export const IMPERIAL_DRAGON_BG_URL = '/assets/client/images/family-tree/imperial-dragon-wave-bg.webp';

export const THEME_PALETTES = {
    'hoang-kim-tu-duong': {
        primary: '#85182A',
        accent: '#CFA860',
        bg: '#FAF5EB',
        paper: '#FFFDF8',
        cardBg: '#FFFFFF',
        deceasedBg: '#FCF7EA',
        line: '#B89254',
        ink: '#1F1D1A',
        muted: '#665C52',
        seal: '#A61C24',
        plaqueBg: '#7A1424',
        plaqueText: '#F6DF9C',
    },
    'sac-phong-hoang-trieu': {
        primary: '#9B1B20',
        accent: '#C9962B',
        bg: '#FBF1D6',
        paper: '#FFF9E8',
        cardBg: '#FFFDF7',
        deceasedBg: '#FAF0D1',
        line: '#B68222',
        ink: '#241812',
        muted: '#6E5538',
        seal: '#B2181E',
        plaqueBg: '#8E161B',
        plaqueText: '#FFE79E',
    },
    'thanh-ngoc-gia-phong': {
        primary: '#1E4D3B',
        accent: '#C5A059',
        bg: '#F4F7F4',
        paper: '#FBFDFB',
        cardBg: '#FFFFFF',
        deceasedBg: '#F2F6F1',
        line: '#6E917F',
        ink: '#1A2420',
        muted: '#576860',
        seal: '#9E2A2B',
        plaqueBg: '#194232',
        plaqueText: '#F3DC9B',
    },
    'tram-mac-co-dien': {
        primary: '#4E342E',
        accent: '#B8860B',
        bg: '#F5EFE2',
        paper: '#FAF5EA',
        cardBg: '#FFFDF9',
        deceasedBg: '#F3EBDC',
        line: '#8D6E63',
        ink: '#261C18',
        muted: '#6D5B52',
        seal: '#9C2521',
        plaqueBg: '#462D27',
        plaqueText: '#F4DCA0',
    },
    'thuy-mac-truc-lam': {
        primary: '#1B3B5A',
        accent: '#B78C4A',
        bg: '#F4F6F9',
        paper: '#FAFCFF',
        cardBg: '#FFFFFF',
        deceasedBg: '#EFF3F8',
        line: '#6E859E',
        ink: '#172330',
        muted: '#556576',
        seal: '#A1222A',
        plaqueBg: '#17324D',
        plaqueText: '#F1DB9E',
    },
    'toi-gian-hien-dai': {
        primary: '#1C1917',
        accent: '#C5A880',
        bg: '#FCFBF9',
        paper: '#FFFFFF',
        cardBg: '#FFFFFF',
        deceasedBg: '#F7F5F0',
        line: '#8F8880',
        ink: '#1C1917',
        muted: '#67615A',
        seal: '#85182A',
        plaqueBg: '#24201D',
        plaqueText: '#EED6A5',
    },
};

export function getThemePalette(slug) {
    return THEME_PALETTES[slug] || THEME_PALETTES['hoang-kim-tu-duong'];
}

export function slugifyFilename(str) {
    const clean = String(str || 'gia-pha')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
    return clean || 'gia-pha-mayhen';
}

export function downloadTextFile(content, filename, mimeType = 'text/plain;charset=utf-8') {
    const blob = new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(() => URL.revokeObjectURL(url), 1500);
}

function svgEsc(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&apos;');
}

function truncateText(str, maxLen) {
    const s = String(str || '').trim();
    if (s.length <= maxLen) return s;
    return `${s.slice(0, Math.max(1, maxLen - 1)).trim()}…`;
}

function getInitialChar(name) {
    const parts = String(name || 'M').trim().split(/\s+/);
    const last = parts[parts.length - 1] || 'M';
    return last.charAt(0).toUpperCase();
}

function getBranchColor(settings, branchName, fallback) {
    if (!branchName) return fallback;
    const list = Array.isArray(settings?.branches) ? settings.branches : [];
    const found = list.find((b) => b && b.name && b.name.toLowerCase() === String(branchName).toLowerCase());
    return found?.color || fallback;
}

function buildConnectorPathD(conn, lineStyle, isHorizontal, ox, oy) {
    const x1 = conn.x1 + ox;
    const y1 = conn.y1 + oy;
    const x2 = conn.x2 + ox;
    const y2 = conn.y2 + oy;

    if (conn.type === 'spouse') {
        return `M ${x1} ${y1} L ${x2} ${y2}`;
    }

    if (lineStyle === 'curved') {
        if (isHorizontal) {
            const mx = (x1 + x2) / 2;
            return `M ${x1} ${y1} C ${mx} ${y1}, ${mx} ${y2}, ${x2} ${y2}`;
        }
        const my = (y1 + y2) / 2;
        return `M ${x1} ${y1} C ${x1} ${my}, ${x2} ${my}, ${x2} ${y2}`;
    }

    // Orthogonal chuẩn phả đồ truyền thống (vuông góc rõ ràng, dễ in khổ lớn)
    if (isHorizontal) {
        const mx = Math.round(x1 + (x2 - x1) * 0.5);
        return `M ${x1} ${y1} L ${mx} ${y1} L ${mx} ${y2} L ${x2} ${y2}`;
    }
    const my = Math.round(y1 + (y2 - y1) * 0.52);
    return `M ${x1} ${y1} L ${x1} ${my} L ${x2} ${my} L ${x2} ${y2}`;
}

/**
 * Tạo Poster Vector SVG chất lượng in ấn khổ lớn A0/A1/A2/A3/A4.
 * Bao gồm: Viền cổ điển 2 lớp, Hồi văn 4 góc, Hoành phi, Câu đối, Thước đo đời,
 * Dấu triện đỏ, Ảnh chân dung bo tròn nhúng trực tiếp, Chú giải & Thống kê.
 */
export function buildPosterSvg(state, layoutData, exportOpts = {}) {
    const settings = state.settings || {};
    const palette = getThemePalette(state.template_style);
    const isHorizontal = (exportOpts.layoutMode || state.layout_mode) === 'horizontal';
    const showScroll = exportOpts.showScroll !== undefined ? exportOpts.showScroll : settings.show_scroll_banner !== false;
    const showCouplets = exportOpts.showCouplets !== undefined ? exportOpts.showCouplets : settings.show_couplets !== false;
    const showRuler = exportOpts.showRuler !== undefined ? exportOpts.showRuler : settings.show_gen_ruler !== false;
    const showAvatars = exportOpts.showAvatars !== undefined ? exportOpts.showAvatars : settings.show_avatars !== false;
    const showDates = exportOpts.showDates !== undefined ? exportOpts.showDates : settings.show_dates !== false;
    const showAnniversary = exportOpts.showAnniversary !== undefined ? exportOpts.showAnniversary : settings.show_anniversary !== false;
    const showTitles = exportOpts.showTitles !== undefined ? exportOpts.showTitles : settings.show_titles !== false;
    const showBranches = exportOpts.showBranches !== undefined ? exportOpts.showBranches : settings.show_branches !== false;
    const showLegend = exportOpts.showLegend !== false;
    const showSeal = exportOpts.showSeal !== false;
    const lineStyle = settings.line_style === 'curved' ? 'curved' : 'orthogonal';

    const items = Object.values(layoutData?.positions || {});
    if (items.length === 0) {
        return `<svg xmlns="http://www.w3.org/2000/svg" width="900" height="420" viewBox="0 0 900 420">
            <rect width="900" height="420" fill="${palette.bg}"/>
            <text x="450" y="215" text-anchor="middle" font-family="Georgia, serif" font-size="22" fill="${palette.primary}">Chưa có thành viên để xuất phả đồ</text>
        </svg>`;
    }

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

    const treeW = Math.max(640, maxX - minX);
    const treeH = Math.max(260, maxY - minY);

    const rulerW = showRuler && !isHorizontal ? 132 : 0;
    const coupletSideW = showCouplets && (settings.couplet_left || settings.couplet_right) ? 74 : 0;
    const padSide = 56;
    const headerH = showScroll ? 210 : 126;
    const footerH = showLegend ? 96 : 44;

    const totalW = Math.max(1080, Math.round(treeW + rulerW + coupletSideW * 2 + padSide * 2));
    const totalH = Math.max(760, Math.round(headerH + treeH + footerH + 64));

    const contentAreaX = padSide + coupletSideW + rulerW;
    const contentAreaW = totalW - contentAreaX - padSide - coupletSideW;
    const ox = Math.round(contentAreaX + Math.max(0, (contentAreaW - treeW) / 2) - minX);
    const oy = Math.round(headerH + 28 - minY);

    const defs = [];
    const layers = [];

    // 1. Defs: gradient nền, khung thẻ, clipPath ảnh chân dung
    defs.push(`
        <linearGradient id="mhBgGrad" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="${palette.paper}"/>
            <stop offset="100%" stop-color="${palette.bg}"/>
        </linearGradient>
        <linearGradient id="mhPlaqueGrad" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="${palette.plaqueBg}"/>
            <stop offset="50%" stop-color="${palette.primary}"/>
            <stop offset="100%" stop-color="${palette.plaqueBg}"/>
        </linearGradient>
        <filter id="mhCardShadow" x="-8%" y="-8%" width="116%" height="122%">
            <feDropShadow dx="0" dy="3" stdDeviation="3.5" flood-color="#1C1917" flood-opacity="0.1"/>
        </filter>
    `);

    // 2. Nền & Khung viền cổ điển 2 lớp + 4 hồi văn góc
    layers.push(`<rect x="0" y="0" width="${totalW}" height="${totalH}" fill="url(#mhBgGrad)"/>`);
    layers.push(`<rect x="16" y="16" width="${totalW - 32}" height="${totalH - 32}" rx="8" fill="none" stroke="${palette.accent}" stroke-width="3"/>`);
    layers.push(`<rect x="25" y="25" width="${totalW - 50}" height="${totalH - 50}" rx="5" fill="none" stroke="${palette.primary}" stroke-width="1.2" stroke-opacity="0.55"/>`);

    // 4 họa tiết hồi văn góc
    const corners = [
        [25, 25, 1, 1],
        [totalW - 25, 25, -1, 1],
        [25, totalH - 25, 1, -1],
        [totalW - 25, totalH - 25, -1, -1],
    ];
    corners.forEach(([cx, cy, sx, sy]) => {
        layers.push(`
            <g transform="translate(${cx},${cy}) scale(${sx},${sy})" fill="none" stroke="${palette.accent}" stroke-width="2">
                <path d="M 4 28 L 4 4 L 28 4"/>
                <path d="M 10 22 L 10 10 L 22 10" stroke="${palette.primary}" stroke-width="1.3"/>
                <circle cx="16" cy="16" r="2.2" fill="${palette.accent}" stroke="none"/>
            </g>
        `);
    });

    // 3. Hoành Phi / Cuốn Thư & Tiêu đề Dòng Họ
    const centerX = Math.round(totalW / 2);
    const titleText = state.title || 'Gia Phả Dòng Họ';
    const hallText = state.ancestral_hall || '';
    const motto = settings.scroll_motto || 'ẨM THỦY TƯ NGUYÊN';
    const mottoSub = settings.scroll_sub || '';

    if (showScroll) {
        const plaqueW = Math.min(540, totalW - 220);
        const plaqueX = Math.round(centerX - plaqueW / 2);
        layers.push(`
            <g>
                <rect x="${plaqueX}" y="42" width="${plaqueW}" height="56" rx="10" fill="url(#mhPlaqueGrad)" stroke="${palette.accent}" stroke-width="2.4"/>
                <rect x="${plaqueX + 6}" y="48" width="${plaqueW - 12}" height="44" rx="6" fill="none" stroke="${palette.accent}" stroke-width="0.9" stroke-opacity="0.7"/>
                <text x="${centerX}" y="77" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-weight="700" font-size="22" letter-spacing="3.5" fill="${palette.plaqueText}">${svgEsc(motto)}</text>
            </g>
        `);
        if (mottoSub) {
            layers.push(`<text x="${centerX}" y="116" text-anchor="middle" font-family="Georgia, serif" font-style="italic" font-size="12.5" fill="${palette.muted}">${svgEsc(mottoSub)}</text>`);
        }
        layers.push(`<text x="${centerX}" y="152" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-weight="700" font-size="30" fill="${palette.primary}">${svgEsc(titleText)}</text>`);
        const subMeta = [hallText, settings.founded_year ? `Lập phả năm ${settings.founded_year}` : ''].filter(Boolean).join('  •  ');
        if (subMeta) {
            layers.push(`<text x="${centerX}" y="177" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-size="13" fill="${palette.muted}">${svgEsc(subMeta)}</text>`);
        }
        layers.push(`<line x1="${centerX - 180}" y1="194" x2="${centerX + 180}" y2="194" stroke="${palette.accent}" stroke-width="1.3"/>`);
        layers.push(`<circle cx="${centerX}" cy="194" r="3.5" fill="${palette.primary}"/>`);
    } else {
        layers.push(`<text x="${centerX}" y="78" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-weight="700" font-size="30" fill="${palette.primary}">${svgEsc(titleText)}</text>`);
        if (hallText) {
            layers.push(`<text x="${centerX}" y="103" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-size="13" fill="${palette.muted}">${svgEsc(hallText)}</text>`);
        }
    }

    // 4. Dấu triện đỏ truyền thống (góc phải trên)
    if (showSeal) {
        const sealX = totalW - 110;
        const sealY = 46;
        layers.push(`
            <g transform="translate(${sealX}, ${sealY})">
                <rect x="0" y="0" width="58" height="58" rx="6" fill="none" stroke="${palette.seal}" stroke-width="2.5" stroke-opacity="0.88"/>
                <rect x="4" y="4" width="50" height="50" rx="3" fill="${palette.seal}" fill-opacity="0.06" stroke="${palette.seal}" stroke-width="1" stroke-opacity="0.7"/>
                <text x="29" y="25" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="13" fill="${palette.seal}" fill-opacity="0.9">GIA</text>
                <text x="29" y="44" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="13" fill="${palette.seal}" fill-opacity="0.9">PHẢ</text>
            </g>
        `);
    }

    // 5. Câu đối hai bên lề (căn dọc gọn gàng)
    if (showCouplets && (settings.couplet_left || settings.couplet_right)) {
        const renderCoupletRibbon = (xPos, text) => {
            if (!text) return;
            const words = String(text).trim().split(/\s+/);
            const bandTop = headerH + 18;
            const bandH = Math.min(totalH - headerH - footerH - 40, Math.max(240, words.length * 30 + 36));
            const step = (bandH - 32) / Math.max(1, words.length);
            let inner = `<rect x="${xPos}" y="${bandTop}" width="46" height="${bandH}" rx="8" fill="${palette.plaqueBg}" fill-opacity="0.92" stroke="${palette.accent}" stroke-width="1.6"/>`;
            inner += `<rect x="${xPos + 4}" y="${bandTop + 4}" width="38" height="${bandH - 8}" rx="5" fill="none" stroke="${palette.accent}" stroke-width="0.7" stroke-opacity="0.65"/>`;
            words.forEach((w, idx) => {
                const ty = Math.round(bandTop + 26 + idx * step);
                inner += `<text x="${xPos + 23}" y="${ty}" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="11.5" fill="${palette.plaqueText}">${svgEsc(w)}</text>`;
            });
            layers.push(`<g>${inner}</g>`);
        };
        renderCoupletRibbon(42, settings.couplet_left);
        renderCoupletRibbon(totalW - 88, settings.couplet_right);
    }

    // 6. Thước đo Đời bên trái (khi xuất Phả Đồ Đứng)
    if (showRuler && !isHorizontal && Array.isArray(layoutData.genBands)) {
        const rulerX = padSide + coupletSideW;
        layoutData.genBands.forEach((band) => {
            const by = Math.round(band.coord + oy);
            const bh = band.size;
            layers.push(`<line x1="${rulerX + 114}" y1="${by + bh / 2}" x2="${totalW - padSide - coupletSideW}" y2="${by + bh / 2}" stroke="${palette.accent}" stroke-width="0.8" stroke-dasharray="4 6" stroke-opacity="0.4"/>`);
            layers.push(`
                <g transform="translate(${rulerX}, ${by + Math.round((bh - 42) / 2)})">
                    <rect x="0" y="0" width="112" height="42" rx="8" fill="${palette.cardBg}" stroke="${palette.accent}" stroke-width="1.2"/>
                    <text x="56" y="18" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="11.5" fill="${palette.primary}">Đời ${band.gen}</text>
                    <text x="56" y="33" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-size="9.5" fill="${palette.muted}">${svgEsc(truncateText(band.label.replace(/\s*\(Đời \d+\)/, ''), 16))}</text>
                </g>
            `);
        });
    }

    // 7. Đường nối phả hệ (Hôn phối đa thê + Cha mẹ -> Con ruột / Con nuôi)
    const connGroup = [];
    (layoutData.connectors || []).forEach((c) => {
        const d = buildConnectorPathD(c, lineStyle, isHorizontal, ox, oy);
        if (c.type === 'spouse') {
            const isDivorced = c.spouseType === 'ly_hon';
            const isSecondary = c.spouseType === 'ke_that' || c.spouseType === 'thu_that';
            const stroke = isDivorced ? '#B91C1C' : (isSecondary ? '#C28A2B' : palette.primary);
            const dash = isDivorced ? '4 4' : (isSecondary ? '6 3' : '');
            connGroup.push(`<path d="${d}" fill="none" stroke="${stroke}" stroke-width="${isDivorced ? 2 : 2.6}" ${dash ? `stroke-dasharray="${dash}"` : ''} stroke-linecap="round"/>`);
            const mx = (c.x1 + c.x2) / 2 + ox;
            const my = (c.y1 + c.y2) / 2 + oy;
            if (isDivorced) {
                connGroup.push(`<line x1="${mx - 5}" y1="${my - 6}" x2="${mx + 5}" y2="${my + 6}" stroke="#B91C1C" stroke-width="2"/>`);
            } else {
                connGroup.push(`<circle cx="${mx}" cy="${my}" r="3.2" fill="${stroke}"/>`);
            }
        } else {
            const isAdopted = c.childRelation === 'nuoi';
            connGroup.push(`<path d="${d}" fill="none" stroke="${isAdopted ? '#7C5A2B' : palette.line}" stroke-width="2" ${isAdopted ? 'stroke-dasharray="6 4"' : ''} stroke-linecap="round" stroke-linejoin="round"/>`);
        }
    });
    layers.push(`<g>${connGroup.join('')}</g>`);

    // 8. Thẻ Thành Viên (có nhúng ảnh chân dung thật bằng clipPath)
    const cardsGroup = [];
    items.forEach((p, idx) => {
        const m = p.member;
        const x = Math.round(p.x + ox);
        const y = Math.round(p.y + oy);
        const w = p.w;
        const h = p.h;
        const isDeceased = m.is_alive === false;
        const branchColor = getBranchColor(settings, m.clan_branch, palette.primary);
        const cardFill = isDeceased ? palette.deceasedBg : palette.cardBg;
        const borderStroke = isDeceased ? palette.primary : palette.accent;

        let cardSvg = `<g filter="url(#mhCardShadow)">`;
        cardSvg += `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="12" fill="${cardFill}" stroke="${borderStroke}" stroke-width="${isDeceased ? 2.2 : 1.6}"/>`;
        if (isDeceased) {
            cardSvg += `<rect x="${x + 3.5}" y="${y + 3.5}" width="${w - 7}" height="${h - 7}" rx="9" fill="none" stroke="${palette.accent}" stroke-width="0.8"/>`;
        }
        // Thanh màu nhận diện Chi / Phái ở cạnh trái
        if (showBranches && m.clan_branch) {
            cardSvg += `<rect x="${x + 1}" y="${y + 10}" width="4" height="${h - 20}" rx="2" fill="${branchColor}"/>`;
        }

        // Ảnh đại diện bo tròn hoặc chữ cái đầu
        let textLeft = x + 13;
        if (showAvatars) {
            const avR = 18;
            const avCx = x + 28;
            const avCy = y + 32;
            const avBg = m.gender === 'F' ? '#9E5B68' : palette.primary;
            const safeAvatar = m.avatar_url && (m.avatar_url.startsWith('data:image/') || m.avatar_url.startsWith('http://') || m.avatar_url.startsWith('https://') || m.avatar_url.startsWith('/'));
            if (safeAvatar) {
                const clipId = `mhAvClip_${idx}`;
                defs.push(`<clipPath id="${clipId}"><circle cx="${avCx}" cy="${avCy}" r="${avR}"/></clipPath>`);
                cardSvg += `<circle cx="${avCx}" cy="${avCy}" r="${avR + 1.5}" fill="none" stroke="${palette.accent}" stroke-width="1.3"/>`;
                cardSvg += `<image href="${svgEsc(m.avatar_url)}" x="${avCx - avR}" y="${avCy - avR}" width="${avR * 2}" height="${avR * 2}" preserveAspectRatio="xMidYMid slice" clip-path="url(#${clipId})"/>`;
            } else {
                cardSvg += `<circle cx="${avCx}" cy="${avCy}" r="${avR}" fill="${avBg}" stroke="${palette.accent}" stroke-width="1.2"/>`;
                cardSvg += `<text x="${avCx}" y="${avCy + 5}" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-weight="700" font-size="14" fill="#FFFFFF">${svgEsc(getInitialChar(m.name))}</text>`;
            }
            textLeft = x + 54;
        }

        const maxChars = showAvatars ? 19 : 25;
        cardSvg += `<text x="${textLeft}" y="${y + 27}" font-family="'Inter', Arial, sans-serif" font-weight="700" font-size="12.5" fill="${palette.ink}">${svgEsc(truncateText(m.name, maxChars))}</text>`;

        if (showTitles) {
            const roleStr = getMemberDisplayRole(m);
            cardSvg += `<text x="${textLeft}" y="${y + 43}" font-family="'Inter', Arial, sans-serif" font-size="10.2" fill="${palette.primary}">${svgEsc(truncateText(roleStr, maxChars + 4))}</text>`;
        }

        // Dòng dưới: Đời + Chi + Năm sinh/mất / Giỗ Âm
        const dividerY = y + h - 30;
        cardSvg += `<line x1="${x + 11}" y1="${dividerY}" x2="${x + w - 11}" y2="${dividerY}" stroke="${palette.accent}" stroke-width="0.7" stroke-dasharray="2 2" stroke-opacity="0.65"/>`;

        const pillText = `Đời ${m.generation || 1}`;
        cardSvg += `<rect x="${x + 11}" y="${dividerY + 6}" width="42" height="17" rx="8.5" fill="${palette.accent}" fill-opacity="0.22"/>`;
        cardSvg += `<text x="${x + 32}" y="${dividerY + 18}" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-weight="700" font-size="9.2" fill="${palette.primary}">${pillText}</text>`;

        if (showDates) {
            const b = m.birth_solar || '?';
            const d = isDeceased ? (m.death_solar || '?') : 'Nay';
            let rightInfo = `${b}–${d}`;
            if (isDeceased && showAnniversary && m.death_anniversary) {
                rightInfo = `Giỗ ${m.death_anniversary}`;
            } else {
                const ageObj = computeAgeAndLongevity(m);
                if (isDeceased && ageObj.age) rightInfo = `${b}–${d} (${ageObj.age}t)`;
            }
            cardSvg += `<text x="${x + w - 11}" y="${dividerY + 18}" text-anchor="end" font-family="'Inter', Arial, sans-serif" font-size="9.5" fill="${palette.muted}">${svgEsc(truncateText(rightInfo, 22))}</text>`;
        }

        cardSvg += `</g>`;
        cardsGroup.push(cardSvg);
    });
    layers.push(`<g>${cardsGroup.join('')}</g>`);

    // 9. Thanh chú giải & Thông tin biên soạn phía dưới
    if (showLegend) {
        const fy = totalH - footerH + 14;
        layers.push(`<line x1="48" y1="${fy}" x2="${totalW - 48}" y2="${fy}" stroke="${palette.accent}" stroke-width="1" stroke-opacity="0.7"/>`);

        const totalMembers = (state.members || []).length;
        const maxGen = Math.max(1, ...(state.members || []).map((m) => Number(m.generation || 1)));
        const leftLegend = `Chú giải: ━━ Huyết thống ruột   ┅┅ Con nuôi   ● Hôn phối   ║ Khung đôi: Đã khuất`;
        const rightMeta = [
            `${totalMembers} thành viên • ${maxGen} thế hệ`,
            settings.compiler_name ? `Biên soạn: ${settings.compiler_name}` : '',
            'Gia Phả Mây Hẹn (mayhen.vn)',
        ].filter(Boolean).join('  •  ');

        layers.push(`<text x="52" y="${fy + 28}" font-family="'Inter', Arial, sans-serif" font-size="11.5" fill="${palette.muted}">${svgEsc(leftLegend)}</text>`);
        layers.push(`<text x="${totalW - 52}" y="${fy + 28}" text-anchor="end" font-family="'Inter', Arial, sans-serif" font-weight="600" font-size="11.5" fill="${palette.primary}">${svgEsc(rightMeta)}</text>`);
        layers.push(`<text x="${centerX}" y="${fy + 52}" text-anchor="middle" font-family="Georgia, serif" font-style="italic" font-size="11" fill="${palette.muted}">“Cây có gốc mới nở cành xanh ngọn — Nước có nguồn mới bủa khắp sông sâu”</text>`);
    }

    return `<svg xmlns="http://www.w3.org/2000/svg" width="${totalW}" height="${totalH}" viewBox="0 0 ${totalW} ${totalH}">
        <defs>${defs.join('')}</defs>
        ${layers.join('\n')}
    </svg>`;
}

function formatCompactYears(member) {
    const bY = extractYear(member?.birth_solar);
    const dY = extractYear(member?.death_solar);
    if (member?.is_alive === false) {
        if (bY && dY) return `${bY} – ${dY}`;
        if (bY) return `${bY} – ?`;
        if (dY) return `? – ${dY}`;
        if (member.death_anniversary) return `Giỗ ${member.death_anniversary}`;
        return 'Đã khuất';
    }
    if (bY) return `${bY} – Nay`;
    return '';
}

function buildCornerFretworkSvg(width, height, color, inset = 18) {
    const corners = [
        [inset, inset, 1, 1],
        [width - inset, inset, -1, 1],
        [inset, height - inset, 1, -1],
        [width - inset, height - inset, -1, -1],
    ];
    return corners.map(([x, y, sx, sy]) => `
        <g transform="translate(${x},${y}) scale(${sx},${sy})" fill="none" stroke="${color}" stroke-width="1.6" stroke-linecap="square">
            <path d="M 0 38 L 0 0 L 38 0"/>
            <path d="M 7 30 L 7 7 L 30 7"/>
            <path d="M 14 22 L 14 14 L 22 14"/>
            <path d="M 0 18 L 14 18 M 18 0 L 18 14"/>
            <path d="M 7 24 L 24 24 L 24 7" stroke-opacity="0.72"/>
        </g>
    `).join('');
}

/**
 * Xây dựng Phả Đồ Quạt Tròn Hoàng Gia (Fan Chart SVG — 180° Bán Nguyệt / 220° Xòe Rộng / 360° Đại Tộc).
 * - Đầy đủ nan quạt & vòng cung nền cân đối 100% (không bị khuyết lệch khi các nhánh khác độ sâu).
 * - Chữ cong mềm mại bám theo cung tròn (SVG textPath) với nan rộng và chữ hướng tâm thẳng đọc xuôi với nan hẹp.
 * - Hiển thị năm sinh–mất 4 chữ số gọn đẹp, tên Hôn phối, viền màu Chi/Phái, Hoành phi & Dấu triện đỏ.
 */
export function buildFanChartSvg(state, rootMemberId = null, options = {}) {
    const members = state.members || [];
    const settings = state.settings || {};
    const palette = getThemePalette(state.template_style);
    const spanMode = [180, 220, 360].includes(Number(options.spanDeg)) ? Number(options.spanDeg) : 180;
    const maxDepth = Math.min(6, Math.max(2, Number(options.maxDepth || 5)));

    const isFull = spanMode === 360;
    const isWide = spanMode === 220;
    const width = options.width || (isFull ? 1160 : 1240);
    const height = options.height || (isFull ? 1160 : (isWide ? 840 : 780));

    if (members.length === 0) {
        return `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}">
            <rect width="${width}" height="${height}" fill="${palette.bg}"/>
            <text x="${width / 2}" y="${height / 2}" text-anchor="middle" font-family="Georgia, serif" font-size="20" fill="${palette.primary}">Chưa có thành viên để vẽ Phả Đồ Quạt Tròn</text>
        </svg>`;
    }

    const map = new Map(members.map((m) => [m.id, m]));
    const root = (rootMemberId && map.get(rootMemberId))
        || members.find((m) => Number(m.generation || 1) === 1 && m.gender === 'M')
        || members.find((m) => Number(m.generation || 1) === 1)
        || members[0];

    // Xây cây hậu duệ từ root tối đa maxDepth tầng + đo chiều sâu thực tế để tự giãn đầy khung quạt
    const visited = new Set();
    let maxReachedDepth = 0;
    let includedCount = 0;

    function buildTree(member, depth) {
        if (!member || visited.has(member.id) || depth >= maxDepth) return null;
        visited.add(member.id);
        includedCount++;
        if (depth > maxReachedDepth) maxReachedDepth = depth;

        const spouses = (member.spouse_ids || []).map((sid) => map.get(sid)).filter(Boolean);
        const spouseIds = spouses.map((s) => s.id);
        const childList = members
            .filter((cand) => !visited.has(cand.id) && Array.isArray(cand.parent_ids)
                && (cand.parent_ids.includes(member.id) || spouseIds.some((sid) => cand.parent_ids.includes(sid))))
            .sort((a, b) => Number(a.birth_order || 1) - Number(b.birth_order || 1));

        const children = childList.map((c) => buildTree(c, depth + 1)).filter(Boolean);
        const rawSum = children.reduce((sum, ch) => sum + ch.weight, 0);
        // Cân bằng độ mở góc: nhánh ít con vẫn giữ độ rộng dễ đọc, không bị ép dẹt
        const weight = children.length > 0 ? Math.max(1.25, rawSum) : 1;
        return { member, spouses, depth, children, weight };
    }

    const tree = buildTree(root, 0);
    const totalRings = Math.max(1, maxReachedDepth); // số vòng ngoài xung quanh tâm
    const cx = Math.round(width / 2);
    const cy = isFull ? 635 : (isWide ? 625 : 686);
    const innerR = isFull ? 94 : 102;
    const maxRadiusY = isFull ? 448 : (cy - 178);
    const maxRadiusX = (width / 2) - 74;
    const outerR = Math.min(maxRadiusX, maxRadiusY);
    const ringThickness = Math.max(58, Math.floor((outerR - innerR) / totalRings));
    const effectiveOuterR = innerR + ringThickness * totalRings;

    const startDeg = isFull ? -90 : (isWide ? -200 : -180);
    const totalDeg = spanMode;
    const degToRad = (deg) => (deg * Math.PI) / 180;

    function polar(r, deg) {
        const rad = degToRad(deg);
        return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
    }

    function arcWedgePath(r1, r2, a1Deg, a2Deg) {
        const span = Math.max(0.5, a2Deg - a1Deg);
        const largeArc = span > 180 ? 1 : 0;
        const p1 = polar(r2, a1Deg);
        const p2 = polar(r2, a2Deg);
        const p3 = polar(r1, a2Deg);
        const p4 = polar(r1, a1Deg);
        return `M ${p1.x.toFixed(1)} ${p1.y.toFixed(1)} A ${r2} ${r2} 0 ${largeArc} 1 ${p2.x.toFixed(1)} ${p2.y.toFixed(1)} L ${p3.x.toFixed(1)} ${p3.y.toFixed(1)} A ${r1} ${r1} 0 ${largeArc} 0 ${p4.x.toFixed(1)} ${p4.y.toFixed(1)} Z`;
    }

    function textArcPath(r, a1Deg, a2Deg, reverse = false) {
        const pStart = polar(r, reverse ? a2Deg : a1Deg);
        const pEnd = polar(r, reverse ? a1Deg : a2Deg);
        const largeArc = Math.abs(a2Deg - a1Deg) > 180 ? 1 : 0;
        const sweep = reverse ? 0 : 1;
        return `M ${pStart.x.toFixed(1)} ${pStart.y.toFixed(1)} A ${r.toFixed(1)} ${r.toFixed(1)} 0 ${largeArc} ${sweep} ${pEnd.x.toFixed(1)} ${pEnd.y.toFixed(1)}`;
    }

    function outerTrimArc(r, a1Deg, a2Deg) {
        const p1 = polar(r, a1Deg);
        const p2 = polar(r, a2Deg);
        const largeArc = (a2Deg - a1Deg) > 180 ? 1 : 0;
        return `M ${p1.x.toFixed(1)} ${p1.y.toFixed(1)} A ${r.toFixed(1)} ${r.toFixed(1)} 0 ${largeArc} 1 ${p2.x.toFixed(1)} ${p2.y.toFixed(1)}`;
    }

    const defs = [];
    defs.push(`
        <linearGradient id="mhFanBgGrad" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="${palette.paper}"/>
            <stop offset="100%" stop-color="${palette.bg}"/>
        </linearGradient>
        <radialGradient id="mhFanCenterGrad" cx="50%" cy="38%" r="68%">
            <stop offset="0%" stop-color="${palette.primary}"/>
            <stop offset="100%" stop-color="${palette.plaqueBg}"/>
        </radialGradient>
        <linearGradient id="mhFanPlaqueGrad" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="${palette.plaqueBg}"/>
            <stop offset="50%" stop-color="${palette.primary}"/>
            <stop offset="100%" stop-color="${palette.plaqueBg}"/>
        </linearGradient>
        <filter id="mhFanShadow" x="-6%" y="-6%" width="112%" height="116%">
            <feDropShadow dx="0" dy="4" stdDeviation="6" flood-color="#2B1A12" flood-opacity="0.14"/>
        </filter>
    `);

    // 1. Nền các vòng cung & nan quạt đầy đủ phía sau (giữ dáng quạt tròn trịa, uy nghi dù các nhánh dài ngắn khác nhau)
    const backdropParts = [];
    if (isFull) {
        backdropParts.push(`<circle cx="${cx}" cy="${cy}" r="${effectiveOuterR + 8}" fill="none" stroke="${palette.accent}" stroke-width="2.2"/>`);
        backdropParts.push(`<circle cx="${cx}" cy="${cy}" r="${effectiveOuterR + 3}" fill="${palette.paper}" fill-opacity="0.65" stroke="${palette.primary}" stroke-width="0.9" stroke-opacity="0.4"/>`);
        for (let ring = 1; ring <= totalRings; ring++) {
            const rr = innerR + ring * ringThickness;
            backdropParts.push(`<circle cx="${cx}" cy="${cy}" r="${rr}" fill="none" stroke="${palette.accent}" stroke-width="0.9" stroke-dasharray="4 5" stroke-opacity="0.5"/>`);
        }
    } else {
        backdropParts.push(`<path d="${arcWedgePath(innerR - 2, effectiveOuterR + 8, startDeg - 1.2, startDeg + totalDeg + 1.2)}" fill="${palette.paper}" fill-opacity="0.72" stroke="${palette.accent}" stroke-width="2.4"/>`);
        backdropParts.push(`<path d="${outerTrimArc(effectiveOuterR + 3, startDeg - 0.6, startDeg + totalDeg + 0.6)}" fill="none" stroke="${palette.primary}" stroke-width="0.9" stroke-opacity="0.45"/>`);
        for (let ring = 1; ring <= totalRings; ring++) {
            const rr = innerR + ring * ringThickness;
            backdropParts.push(`<path d="${outerTrimArc(rr, startDeg, startDeg + totalDeg)}" fill="none" stroke="${palette.accent}" stroke-width="0.9" stroke-dasharray="4 5" stroke-opacity="0.52"/>`);
        }
        // Nan tia nhẹ chia đều 12 khung quạt cổ điển
        const ribStep = totalDeg / 12;
        for (let deg = startDeg; deg <= startDeg + totalDeg + 0.1; deg += ribStep) {
            const pIn = polar(innerR, deg);
            const pOut = polar(effectiveOuterR, deg);
            backdropParts.push(`<line x1="${pIn.x.toFixed(1)}" y1="${pIn.y.toFixed(1)}" x2="${pOut.x.toFixed(1)}" y2="${pOut.y.toFixed(1)}" stroke="${palette.accent}" stroke-width="0.7" stroke-opacity="0.32"/>`);
        }
        // Chấm hoa văn vàng dọc vành ngoài quạt
        for (let deg = startDeg + ribStep / 2; deg < startDeg + totalDeg; deg += ribStep) {
            const dotP = polar(effectiveOuterR + 4.5, deg);
            backdropParts.push(`<circle cx="${dotP.x.toFixed(1)}" cy="${dotP.y.toFixed(1)}" r="2" fill="${palette.accent}"/>`);
        }
    }

    // 2. Vẽ từng nan quạt thành viên
    const ringTints = [palette.primary, '#FFFDF7', '#FAF0DC', '#F4E4C8', '#ECD8B6', '#E4CBA4'];
    const slices = [];
    let pathSeq = 0;

    function renderNodeArc(node, aStart, aEnd) {
        if (node.depth > 0) {
            const gapDeg = isFull && totalDeg >= 360 && aEnd - aStart >= 359 ? 0.6 : Math.min(0.9, (aEnd - aStart) * 0.03);
            const sDeg = aStart + gapDeg;
            const eDeg = aEnd - gapDeg;
            const spanDeg = Math.max(1, eDeg - sDeg);
            const r1 = innerR + (node.depth - 1) * ringThickness + 2;
            const r2 = innerR + node.depth * ringThickness - 3;
            const rMid = (r1 + r2) / 2;
            const midDeg = (sDeg + eDeg) / 2;
            const isDeceased = node.member.is_alive === false;
            const fill = isDeceased ? palette.deceasedBg : (ringTints[node.depth] || '#FFFDF8');
            const branchColor = getBranchColor(settings, node.member.clan_branch, palette.primary);

            const arcLen = rMid * degToRad(spanDeg);
            const useCurvedText = arcLen >= Math.min(92, ringThickness * 0.88);
            const years = formatCompactYears(node.member);
            const spouseStr = node.spouses.length > 0
                ? `& ${node.spouses[0].name}`
                : (node.member.title_role && TITLE_ROLE_LABELS[node.member.title_role] ? TITLE_ROLE_LABELS[node.member.title_role] : '');

            let textMarkup = '';

            if (useCurvedText) {
                // Nếu nan ở nửa dưới vòng 360° (0° < midDeg < 180°) -> vẽ cung ngược để chữ luôn thuận mắt đọc từ trái sang phải!
                const normMid = ((midDeg % 360) + 360) % 360;
                const reverseCurve = normMid > 10 && normMid < 170;

                const hasThreeLines = ringThickness >= 92 && spouseStr && years;
                const hasTwoLines = ringThickness >= 64 && (years || spouseStr);
                const nameChars = Math.max(10, Math.floor(arcLen / 7.8));
                const subChars = Math.max(10, Math.floor(arcLen / 6.6));
                const nameFontSize = ringThickness >= 105 && arcLen >= 160 ? 13.5 : (arcLen >= 115 ? 12 : 10.8);

                const id1 = `mhFanP_${++pathSeq}`;
                const rName = hasThreeLines ? (rMid + 17) : (hasTwoLines ? (rMid + 9) : rMid);
                defs.push(`<path id="${id1}" d="${textArcPath(rName, sDeg + 1, eDeg - 1, reverseCurve)}"/>`);
                textMarkup += `<text font-family="'Inter', Arial, sans-serif" font-weight="700" font-size="${nameFontSize}" fill="${palette.ink}"><textPath href="#${id1}" startOffset="50%" text-anchor="middle">${svgEsc(truncateText(node.member.name, nameChars))}</textPath></text>`;

                if (hasThreeLines) {
                    const id2 = `mhFanP_${++pathSeq}`;
                    const id3 = `mhFanP_${++pathSeq}`;
                    defs.push(`<path id="${id2}" d="${textArcPath(rMid - 1, sDeg + 1, eDeg - 1, reverseCurve)}"/>`);
                    defs.push(`<path id="${id3}" d="${textArcPath(rMid - 18, sDeg + 1, eDeg - 1, reverseCurve)}"/>`);
                    textMarkup += `<text font-family="'Inter', Arial, sans-serif" font-weight="600" font-size="10.2" fill="${palette.primary}"><textPath href="#${id2}" startOffset="50%" text-anchor="middle">${svgEsc(truncateText(spouseStr, subChars))}</textPath></text>`;
                    textMarkup += `<text font-family="'Inter', Arial, sans-serif" font-size="9.6" fill="${palette.muted}"><textPath href="#${id3}" startOffset="50%" text-anchor="middle">${svgEsc(years)}</textPath></text>`;
                } else if (hasTwoLines) {
                    const id2 = `mhFanP_${++pathSeq}`;
                    const subLine = years || spouseStr;
                    defs.push(`<path id="${id2}" d="${textArcPath(rMid - 10, sDeg + 1, eDeg - 1, reverseCurve)}"/>`);
                    textMarkup += `<text font-family="'Inter', Arial, sans-serif" font-size="9.8" fill="${palette.muted}"><textPath href="#${id2}" startOffset="50%" text-anchor="middle">${svgEsc(truncateText(subLine, subChars))}</textPath></text>`;
                }
            } else {
                // Nan hẹp: chữ hướng tâm luôn lật thuận mắt đọc từ trái sang phải (không bao giờ lộn ngược!)
                const pt = polar(rMid, midDeg);
                let rot = midDeg;
                const norm = ((midDeg % 360) + 360) % 360;
                if (norm > 90 && norm < 270) {
                    rot += 180;
                }
                const maxChars = Math.max(9, Math.floor((r2 - r1 - 14) / 6.2));
                const showYears = arcLen >= 26 && years;
                const fSize = arcLen < 22 ? 9.2 : 10.6;
                textMarkup = `
                    <g transform="translate(${pt.x.toFixed(1)}, ${pt.y.toFixed(1)}) rotate(${rot.toFixed(1)})">
                        <text x="0" y="${showYears ? -2 : 3.5}" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-weight="700" font-size="${fSize}" fill="${palette.ink}">${svgEsc(truncateText(node.member.name, maxChars))}</text>
                        ${showYears ? `<text x="0" y="10.5" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-size="8.8" fill="${palette.muted}">${svgEsc(years)}</text>` : ''}
                    </g>
                `;
            }

            slices.push(`
                <g class="mayhen_ft_fan_slice" data-fan-member-id="${svgEsc(node.member.id)}" style="cursor:pointer;">
                    <path d="${arcWedgePath(r1, r2, sDeg, eDeg)}" fill="${fill}" stroke="${isDeceased ? palette.primary : palette.accent}" stroke-width="${isDeceased ? 1.8 : 1.4}"/>
                    <path d="${outerTrimArc(r2 - 1.5, sDeg + 0.4, eDeg - 0.4)}" fill="none" stroke="${branchColor}" stroke-width="3.2" stroke-opacity="0.82"/>
                    ${isDeceased ? `<path d="${arcWedgePath(r1 + 3.5, r2 - 4, sDeg + 0.5, eDeg - 0.5)}" fill="none" stroke="${palette.accent}" stroke-width="0.7" stroke-opacity="0.7"/>` : ''}
                    ${textMarkup}
                </g>
            `);
        }

        let cursor = aStart;
        node.children.forEach((ch) => {
            const share = ((aEnd - aStart) * ch.weight) / Math.max(0.01, node.weight);
            renderNodeArc(ch, cursor, cursor + share);
            cursor += share;
        });
    }

    if (tree) {
        renderNodeArc(tree, startDeg, startDeg + totalDeg);
    }

    // 3. Nhãn số Đời dọc chân quạt 180° (nhìn phát hiểu ngay từng vòng đời)
    const genRimLabels = [];
    if (spanMode === 180) {
        const baseY = cy + 16;
        genRimLabels.push(`<line x1="${cx - effectiveOuterR - 8}" y1="${cy}" x2="${cx + effectiveOuterR + 8}" y2="${cy}" stroke="${palette.accent}" stroke-width="2.2"/>`);
        for (let ring = 1; ring <= totalRings; ring++) {
            const rMid = innerR + (ring - 0.5) * ringThickness;
            const genNum = Number(root.generation || 1) + ring;
            genRimLabels.push(`<text x="${(cx - rMid).toFixed(1)}" y="${baseY}" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="10.5" fill="${palette.primary}">Đời ${genNum}</text>`);
            genRimLabels.push(`<text x="${(cx + rMid).toFixed(1)}" y="${baseY}" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="10.5" fill="${palette.primary}">Đời ${genNum}</text>`);
        }
    }

    // 4. Tâm Quạt (Thủy Tổ / Gốc Quạt)
    const rootYears = formatCompactYears(root);
    const spousesLine = (tree?.spouses || []).map((s) => s.name).join(' • ');
    const centerMedallion = isFull
        ? `
            <circle cx="${cx}" cy="${cy}" r="${innerR - 3}" fill="url(#mhFanCenterGrad)" stroke="${palette.accent}" stroke-width="3.2"/>
            <circle cx="${cx}" cy="${cy}" r="${innerR - 9}" fill="none" stroke="${palette.accent}" stroke-width="0.9" stroke-opacity="0.72"/>
            <text x="${cx}" y="${cy - 18}" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="14" fill="#FFFDF8">${svgEsc(truncateText(root.name, 18))}</text>
            <text x="${cx}" y="${cy + 1}" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-weight="700" font-size="10.5" fill="${palette.plaqueText}">${svgEsc(getClassicalGenLabel(root.generation || 1))}</text>
            ${rootYears ? `<text x="${cx}" y="${cy + 17}" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-size="9.5" fill="#F6E8CC">${svgEsc(rootYears)}</text>` : ''}
            ${spousesLine ? `<text x="${cx}" y="${cy + 33}" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-size="9.5" fill="#F0D9AD">&amp; ${svgEsc(truncateText(spousesLine, 22))}</text>` : ''}
        `
        : `
            <path d="M ${cx - innerR + 2} ${cy} A ${innerR - 2} ${innerR - 2} 0 0 1 ${cx + innerR - 2} ${cy} Z" fill="url(#mhFanCenterGrad)" stroke="${palette.accent}" stroke-width="3"/>
            <path d="M ${cx - innerR + 9} ${cy - 3} A ${innerR - 9} ${innerR - 9} 0 0 1 ${cx + innerR - 9} ${cy - 3}" fill="none" stroke="${palette.accent}" stroke-width="0.9" stroke-opacity="0.7"/>
            <text x="${cx}" y="${cy - 54}" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="14.5" fill="#FFFDF8">${svgEsc(truncateText(root.name, 20))}</text>
            <text x="${cx}" y="${cy - 35}" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-weight="700" font-size="10.5" fill="${palette.plaqueText}">${svgEsc(getClassicalGenLabel(root.generation || 1))}</text>
            ${rootYears ? `<text x="${cx}" y="${cy - 20}" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-size="9.5" fill="#F6E8CC">${svgEsc(rootYears)}</text>` : ''}
            ${spousesLine ? `<text x="${cx}" y="${cy - 6}" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-size="9.5" fill="#F0D9AD">&amp; ${svgEsc(truncateText(spousesLine, 24))}</text>` : ''}
        `;

    // 5. Hoành Phi + Tiêu Đề + Dấu Triện Đỏ
    const motto = (settings.scroll_motto || 'ẨM THỦY TƯ NGUYÊN').trim();
    const plaqueW = Math.min(360, width - 300);
    const plaqueX = Math.round(cx - plaqueW / 2);

    return `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}">
        <defs>${defs.join('')}</defs>
        <rect width="${width}" height="${height}" fill="url(#mhFanBgGrad)"/>
        <rect x="14" y="14" width="${width - 28}" height="${height - 28}" rx="10" fill="none" stroke="${palette.accent}" stroke-width="2.4"/>
        <rect x="21" y="21" width="${width - 42}" height="${height - 42}" rx="6" fill="none" stroke="${palette.primary}" stroke-width="1" stroke-opacity="0.45"/>
        ${buildCornerFretworkSvg(width, height, palette.accent, 21)}

        <g>
            <rect x="${plaqueX}" y="32" width="${plaqueW}" height="34" rx="17" fill="url(#mhFanPlaqueGrad)" stroke="${palette.accent}" stroke-width="1.6"/>
            <text x="${cx}" y="54" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-weight="700" font-size="14" letter-spacing="2.8" fill="${palette.plaqueText}">${svgEsc(motto)}</text>
        </g>

        <text x="${cx}" y="102" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-weight="700" font-size="30" fill="${palette.primary}">${svgEsc(state.title || 'Phả Đồ Quạt Tròn')}</text>
        <text x="${cx}" y="125" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-size="12.5" fill="${palette.muted}">Phả Đồ Quạt Tròn • Gốc: ${svgEsc(root.name)} (Đời ${root.generation || 1}) • ${includedCount} thành viên • ${totalRings + 1} thế hệ</text>
        <line x1="${cx - 160}" y1="139" x2="${cx + 160}" y2="139" stroke="${palette.accent}" stroke-width="1.2"/>
        <circle cx="${cx}" cy="139" r="3" fill="${palette.primary}"/>

        <g transform="translate(${width - 96}, 38)">
            <rect x="0" y="0" width="52" height="52" rx="6" fill="none" stroke="${palette.seal}" stroke-width="2.2" stroke-opacity="0.88"/>
            <rect x="4" y="4" width="44" height="44" rx="3" fill="${palette.seal}" fill-opacity="0.06" stroke="${palette.seal}" stroke-width="0.9" stroke-opacity="0.7"/>
            <text x="26" y="23" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="11.5" fill="${palette.seal}">GIA</text>
            <text x="26" y="40" text-anchor="middle" font-family="Georgia, serif" font-weight="700" font-size="11.5" fill="${palette.seal}">PHẢ</text>
        </g>

        <g filter="url(#mhFanShadow)">
            ${backdropParts.join('\n')}
            ${slices.join('\n')}
            ${genRimLabels.join('\n')}
            <g class="mayhen_ft_fan_slice" data-fan-member-id="${svgEsc(root.id)}" style="cursor:pointer;">
                ${centerMedallion}
            </g>
        </g>

        <text x="${cx}" y="${height - 32}" text-anchor="middle" font-family="'Inter', Arial, sans-serif" font-size="11.5" fill="${palette.muted}">Bấm trực tiếp vào từng nan quạt để xem hoặc sửa hồ sơ • Gia Phả Mây Hẹn (mayhen.vn)</text>
    </svg>`;
}

/**
 * Chuyển Vector SVG sang ảnh PNG HiDPI (2x / 3x / 4K) an toàn bộ nhớ trình duyệt.
 */
export function exportSvgToPng(svgString, filename, desiredScale = 2) {
    return new Promise((resolve, reject) => {
        const wMatch = svgString.match(/width="(\d+)"/);
        const hMatch = svgString.match(/height="(\d+)"/);
        const rawW = wMatch ? Number(wMatch[1]) : 1400;
        const rawH = hMatch ? Number(hMatch[1]) : 900;

        // Tự động hạ hệ số nhân an toàn nếu kích thước quá lớn (tránh lỗi Canvas 0px trên Chrome/Safari)
        const maxSide = 12000;
        const maxPixels = 64_000_000;
        let scale = Number(desiredScale || 2);
        if (rawW * scale > maxSide) scale = maxSide / rawW;
        if (rawH * scale > maxSide) scale = Math.min(scale, maxSide / rawH);
        if (rawW * rawH * scale * scale > maxPixels) {
            scale = Math.min(scale, Math.sqrt(maxPixels / (rawW * rawH)));
        }
        scale = Math.max(1, Number(scale.toFixed(2)));

        const blob = new Blob([svgString], { type: 'image/svg+xml;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const img = new Image();
        img.onload = () => {
            try {
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(rawW * scale);
                canvas.height = Math.round(rawH * scale);
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FAF5EB';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.scale(scale, scale);
                ctx.drawImage(img, 0, 0, rawW, rawH);
                URL.revokeObjectURL(url);

                const dataUrl = canvas.toDataURL('image/png');
                const a = document.createElement('a');
                a.href = dataUrl;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                resolve({ width: canvas.width, height: canvas.height, scale });
            } catch (err) {
                URL.revokeObjectURL(url);
                reject(err);
            }
        };
        img.onerror = (err) => {
            URL.revokeObjectURL(url);
            reject(err || new Error('Không thể kết xuất ảnh PNG từ Vector SVG.'));
        };
        img.src = url;
    });
}

/**
 * Mở cửa sổ In / Lưu PDF theo đúng khổ giấy tiêu chuẩn (A4 / A3 / A2 / A1 / A0).
 */
export function openPrintPosterWindow(svgString, title, paperSize = 'A3', orientation = 'landscape') {
    const win = window.open('', '_blank', 'width=1180,height=820');
    if (!win) {
        return false;
    }
    const safePaper = ['A4', 'A3', 'A2', 'A1', 'A0'].includes(paperSize) ? paperSize : 'A3';
    const safeOrient = orientation === 'portrait' ? 'portrait' : 'landscape';

    win.document.open();
    win.document.write(`<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<title>In Phả Đồ (${safePaper} ${safeOrient === 'landscape' ? 'Ngang' : 'Dọc'}) — ${escapeHtml(title)}</title>
<style>
    @page { size: ${safePaper} ${safeOrient}; margin: 8mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    body { margin: 0; background: #26221F; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #FAF5EB; }
    .print_bar { position: sticky; top: 0; z-index: 10; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 18px; background: #1C1917; border-bottom: 1px solid #CFA860; }
    .print_bar strong { font-size: 14px; color: #F5DFAC; }
    .print_bar small { display: block; font-size: 11.5px; color: #C9BFB2; }
    .print_bar_btns { display: flex; gap: 8px; }
    .print_btn { padding: 8px 16px; border-radius: 8px; border: 1px solid #CFA860; background: #85182A; color: #FFF; font-weight: 700; font-size: 13px; cursor: pointer; }
    .print_btn_sub { background: transparent; color: #FAF5EB; }
    .sheet_wrap { padding: 20px; display: flex; justify-content: center; }
    .sheet_canvas { background: #FFF; box-shadow: 0 20px 60px rgba(0,0,0,0.45); max-width: 100%; }
    .sheet_canvas svg { display: block; width: 100%; height: auto; max-height: 90vh; }
    @media print {
        body { background: #FFF; }
        .print_bar { display: none !important; }
        .sheet_wrap { padding: 0; display: block; }
        .sheet_canvas { box-shadow: none; width: 100%; }
        .sheet_canvas svg { width: 100% !important; height: auto !important; max-height: none !important; }
    }
</style>
</head>
<body>
    <div class="print_bar">
        <div>
            <strong>Bản In Phả Đồ Vector • Khổ ${safePaper} (${safeOrient === 'landscape' ? 'Ngang' : 'Dọc'})</strong>
            <small>Chọn "Save as PDF" (Lưu thành PDF) để mang ra tiệm in khổ lớn không vỡ nét</small>
        </div>
        <div class="print_bar_btns">
            <button type="button" class="print_btn" onclick="window.print()">🖨 In / Lưu PDF Ngay</button>
            <button type="button" class="print_btn print_btn_sub" onclick="window.close()">Đóng</button>
        </div>
    </div>
    <div class="sheet_wrap">
        <div class="sheet_canvas">${svgString}</div>
    </div>
</body>
</html>`);
    win.document.close();
    return true;
}

/**
 * Xuất & In "Cuốn Gia Phả A4 Cổ Điển" trọn bộ:
 * Trang Bìa (Hoành phi, Câu đối, Dấu triện đỏ) -> Phả Ký & Tộc Ước -> Phả Hệ theo từng Đời -> Lịch Giỗ 12 tháng Âm lịch.
 */
export function openPrintBookWindow(state) {
    const win = window.open('', '_blank', 'width=1020,height=840');
    if (!win) return false;

    const palette = getThemePalette(state.template_style);
    const settings = state.settings || {};
    const members = state.members || [];
    const map = new Map(members.map((m) => [m.id, m]));

    const byGen = new Map();
    members.forEach((m) => {
        const g = Math.max(1, Number(m.generation || 1));
        if (!byGen.has(g)) byGen.set(g, []);
        byGen.get(g).push(m);
    });
    const sortedGens = Array.from(byGen.keys()).sort((a, b) => a - b);

    const memorials = members
        .filter((m) => !m.is_alive && (m.death_anniversary || m.death_lunar || m.death_solar))
        .sort((a, b) => parseLunarDayMonth(a.death_anniversary || a.death_lunar).sortKey - parseLunarDayMonth(b.death_anniversary || b.death_lunar).sortKey);

    const generationsHtml = sortedGens.map((g) => {
        const list = byGen.get(g).slice().sort((a, b) => Number(a.birth_order || 1) - Number(b.birth_order || 1));
        const cards = list.map((m) => {
            const parents = (m.parent_ids || []).map((id) => map.get(id)?.name).filter(Boolean);
            const spouses = (m.spouse_ids || []).map((sid) => {
                const sp = map.get(sid);
                if (!sp) return '';
                const rType = getSpouseRelationType(m, sid);
                return `${sp.name} (${SPOUSE_TYPE_LABELS[rType] || 'Vợ/Chồng'})`;
            }).filter(Boolean);
            const children = members.filter((c) => (c.parent_ids || []).includes(m.id)).map((c) => c.name);
            const ageObj = computeAgeAndLongevity(m);
            const namesLine = [
                m.courtesy_name ? `Tự: ${m.courtesy_name}` : '',
                m.pseudonym ? `Hiệu: ${m.pseudonym}` : '',
                m.posthumous_name ? `Thụy: ${m.posthumous_name}` : '',
            ].filter(Boolean).join(' • ');

            return `
            <div class="book_member_card">
                <div class="book_member_top">
                    <div class="book_member_title">
                        <strong>${escapeHtml(m.name)}</strong>
                        ${m.title_role && TITLE_ROLE_LABELS[m.title_role] ? `<span class="badge">${escapeHtml(TITLE_ROLE_LABELS[m.title_role])}</span>` : ''}
                        ${m.clan_branch ? `<span class="badge_branch">${escapeHtml(m.clan_branch)}</span>` : ''}
                        ${m.child_relation === 'nuoi' ? `<span class="badge_soft">Con nuôi</span>` : ''}
                    </div>
                    <div class="book_member_life">
                        ${m.is_alive === false ? '✝ Đã khuất' : '● Hiện còn sống'}
                        ${ageObj.label ? ` • ${escapeHtml(ageObj.label)}` : ''}
                    </div>
                </div>
                ${namesLine ? `<div class="book_meta_line"><em>${escapeHtml(namesLine)}</em></div>` : ''}
                <div class="book_meta_grid">
                    <div><strong>Sinh:</strong> ${escapeHtml(m.birth_solar || '—')} ${m.birth_lunar ? `(ÂL: ${escapeHtml(m.birth_lunar)})` : ''}</div>
                    ${m.is_alive === false
                        ? `<div><strong>Mất:</strong> ${escapeHtml(m.death_solar || '—')} ${m.death_anniversary ? `• <strong>Giỗ ÂL:</strong> ${escapeHtml(m.death_anniversary)}` : ''}</div>`
                        : `<div><strong>Nơi ở:</strong> ${escapeHtml(m.residence || m.hometown || '—')}</div>`}
                    ${parents.length ? `<div><strong>Thân phụ / mẫu:</strong> ${escapeHtml(parents.join(' & '))}</div>` : ''}
                    ${spouses.length ? `<div><strong>Hôn phối:</strong> ${escapeHtml(spouses.join('; '))}</div>` : ''}
                    ${children.length ? `<div><strong>Hậu duệ (${children.length}):</strong> ${escapeHtml(children.join(', '))}</div>` : ''}
                    ${m.occupation || m.education ? `<div><strong>Học vị / Nghề nghiệp:</strong> ${escapeHtml([m.education, m.occupation].filter(Boolean).join(' — '))}</div>` : ''}
                    ${m.burial_place ? `<div><strong>An táng / Mộ phần:</strong> ${escapeHtml(m.burial_place)}</div>` : ''}
                </div>
                ${m.achievements ? `<p class="book_note"><strong>Công đức:</strong> ${escapeHtml(m.achievements)}</p>` : ''}
                ${m.bio ? `<p class="book_note">${escapeHtml(m.bio)}</p>` : ''}
            </div>`;
        }).join('');

        return `
        <section class="book_gen_block">
            <h3>${escapeHtml(getClassicalGenLabel(g))} <span>(${list.length} thành viên)</span></h3>
            ${cards}
        </section>`;
    }).join('');

    const memorialsRows = memorials.length > 0
        ? memorials.map((m, idx) => `
            <tr>
                <td>${idx + 1}</td>
                <td><strong>${escapeHtml(m.death_anniversary || m.death_lunar || 'Chưa rõ ÂL')}</strong></td>
                <td><strong>${escapeHtml(m.name)}</strong>${m.posthumous_name ? `<br><small>Thụy: ${escapeHtml(m.posthumous_name)}</small>` : ''}</td>
                <td>Đời ${m.generation || 1}${m.clan_branch ? ` • ${escapeHtml(m.clan_branch)}` : ''}</td>
                <td>${escapeHtml(m.burial_place || '—')}</td>
            </tr>`).join('')
        : '<tr><td colspan="5" style="text-align:center;">Chưa có thành viên nào được ghi ngày giỗ Âm lịch.</td></tr>';

    const origin = window.location.origin || '';
    const dragonBgFull = `${origin}${IMPERIAL_DRAGON_BG_URL}`;
    const fontCssUrl = `${origin}/assets/client/css/common/invitation-fonts-v3.css`;

    win.document.open();
    win.document.write(`<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<title>Cuốn Gia Phả A4 — ${escapeHtml(state.title || 'Gia Phả')}</title>
<link rel="stylesheet" href="${escapeHtml(fontCssUrl)}">
<style>
    @page { size: A4 portrait; margin: 14mm 12mm; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    body { margin: 0; background: #2D090B; font-family: 'MayhenV3EditorialSerif', Georgia, 'Times New Roman', serif; color: #1F1D1A; line-height: 1.55; }
    .print_bar { position: sticky; top: 0; z-index: 20; display: flex; align-items: center; justify-content: space-between; padding: 10px 18px; background: #1C1917; color: #FAF5EB; font-family: -apple-system, sans-serif; border-bottom: 1px solid #CFA860; }
    .print_btn { padding: 8px 16px; border-radius: 8px; border: 1px solid #CFA860; background: #85182A; color: #FFF; font-weight: 700; cursor: pointer; }
    .book_wrap { max-width: 820px; margin: 22px auto 48px; }
    .cover_page {
        position: relative;
        background-color: #4A0A0C;
        background-image: linear-gradient(180deg, rgba(48,6,8,0.58) 0%, rgba(74,10,12,0.44) 50%, rgba(40,5,7,0.72) 100%), url('${escapeHtml(dragonBgFull)}');
        background-size: cover;
        background-position: center;
        padding: 58px 46px;
        text-align: center;
        min-height: 990px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        page-break-after: always;
        box-shadow: 0 22px 54px rgba(0,0,0,0.45);
        color: #F7E7C4;
        overflow: hidden;
    }
    .cover_frame { position: absolute; inset: 18px; border: 1.5px solid #D9B35C; pointer-events: none; }
    .cover_frame::after { content: ''; position: absolute; inset: 6px; border: 0.8px solid rgba(217,179,92,0.55); }
    .cover_corner { position: absolute; width: 52px; height: 52px; pointer-events: none; }
    .cover_corner.tl { top: 12px; left: 12px; }
    .cover_corner.tr { top: 12px; right: 12px; transform: scaleX(-1); }
    .cover_corner.bl { bottom: 12px; left: 12px; transform: scaleY(-1); }
    .cover_corner.br { bottom: 12px; right: 12px; transform: scale(-1); }
    .plaque { display: inline-block; padding: 10px 30px; background: rgba(54,7,9,0.82); color: #F0CE74; border: 1.5px solid #D9B35C; border-radius: 6px; font-size: 18px; font-weight: 700; letter-spacing: 3.5px; }
    .cover_kicker_callig { font-family: 'MayhenV3Calligraphy', 'MayhenV3Pattaya', Georgia, serif; font-size: 46px; color: #E8C56B; margin: 16px 0 4px; font-weight: 400; text-shadow: 0 3px 16px rgba(0,0,0,0.55); line-height: 1.25; }
    .cover_title { font-family: 'MayhenV3EditorialSerif', Georgia, serif; font-size: 36px; color: #FCEBC3; margin: 6px 0 12px; line-height: 1.25; letter-spacing: 0.04em; text-shadow: 0 2px 12px rgba(0,0,0,0.45); }
    .cover_couplets { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 26px auto; max-width: 620px; }
    .cover_couplet_box { padding: 14px 16px; border: 1.2px solid rgba(217,179,92,0.85); background: rgba(45,6,8,0.72); color: #F4DA92; font-weight: 700; font-size: 15px; border-radius: 6px; }
    .cover_seal { width: 68px; height: 68px; margin: 18px auto 0; border: 2.5px solid #E5B95B; background: rgba(145,20,28,0.85); border-radius: 6px; display: flex; align-items: center; justify-content: center; color: #FBE4A4; font-weight: 700; font-size: 14px; line-height: 1.2; box-shadow: 0 4px 14px rgba(0,0,0,0.35); }
    .book_page { background: #FDF9F0; padding: 34px 36px; margin-top: 18px; border: 2px solid #D9B35C; }
    .book_h2 { font-family: 'MayhenV3Calligraphy', 'MayhenV3Pattaya', Georgia, serif; font-size: 30px; font-weight: 400; color: #6E1018; border-bottom: 1.5px solid #CFA860; padding-bottom: 6px; margin: 0 0 14px; }
    .book_gen_block { margin-top: 20px; }
    .book_gen_block h3 { font-size: 17px; color: #FCEBC3; background: linear-gradient(90deg, #5A0D12 0%, #7C1520 100%); border-left: 4px solid #D9B35C; padding: 7px 14px; margin: 0 0 10px; border-radius: 4px; }
    .book_gen_block h3 span { font-size: 12.5px; color: #EBD29D; font-weight: 400; }
    .book_member_card { border: 1px solid #DFCCA8; border-radius: 8px; background: #FFFDF8; padding: 11px 14px; margin-bottom: 9px; page-break-inside: avoid; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; font-size: 12.5px; }
    .book_member_top { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; flex-wrap: wrap; border-bottom: 1px dashed #E5D4B3; padding-bottom: 5px; margin-bottom: 6px; }
    .book_member_title strong { font-size: 14.5px; color: #1F1D1A; }
    .badge, .badge_branch, .badge_soft { display: inline-block; padding: 1px 7px; border-radius: 999px; font-size: 10.5px; font-weight: 700; margin-left: 5px; }
    .badge { background: #7A1420; color: #FCEBC3; }
    .badge_branch { background: #FAF1DF; color: #6E4E1B; border: 1px solid #DECBA9; }
    .badge_soft { background: #F0EFEA; color: #5C5349; }
    .book_member_life { font-size: 11.5px; color: #6A635B; font-weight: 600; }
    .book_meta_line { font-size: 12px; color: #7A1420; margin-bottom: 5px; }
    .book_meta_grid { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 14px; }
    .book_note { margin: 6px 0 0; font-size: 12px; color: #4A423A; }
    table { width: 100%; border-collapse: collapse; font-family: -apple-system, sans-serif; font-size: 12.5px; }
    th, td { border: 1px solid #DFCCA8; padding: 8px 10px; text-align: left; }
    th { background: #5A0D12; color: #F7E1A4; }
    @media print {
        body { background: #FFF; }
        .print_bar { display: none !important; }
        .book_wrap { margin: 0; max-width: none; }
        .cover_page { box-shadow: none; min-height: 262mm; }
        .book_page { border: 1.5px solid #CFA860; padding: 18px 20px; margin-top: 0; page-break-before: always; }
    }
</style>
</head>
<body>
    <div class="print_bar">
        <strong>Cuốn Gia Phả A4 Cổ Điển (Sơn Son Thếp Vàng) — ${escapeHtml(state.title || '')} (${members.length} thành viên)</strong>
        <button type="button" class="print_btn" onclick="window.print()">🖨 In Sách / Lưu PDF A4</button>
    </div>
    <div class="book_wrap">
        <div class="cover_page">
            <div class="cover_frame"></div>
            <svg class="cover_corner tl" viewBox="0 0 56 56" fill="none" stroke="#E0BC64" stroke-width="1.8"><path d="M4 52V4H52M12 42V12H42M20 32V20H32M4 26H20M26 4V20"/></svg>
            <svg class="cover_corner tr" viewBox="0 0 56 56" fill="none" stroke="#E0BC64" stroke-width="1.8"><path d="M4 52V4H52M12 42V12H42M20 32V20H32M4 26H20M26 4V20"/></svg>
            <svg class="cover_corner bl" viewBox="0 0 56 56" fill="none" stroke="#E0BC64" stroke-width="1.8"><path d="M4 52V4H52M12 42V12H42M20 32V20H32M4 26H20M26 4V20"/></svg>
            <svg class="cover_corner br" viewBox="0 0 56 56" fill="none" stroke="#E0BC64" stroke-width="1.8"><path d="M4 52V4H52M12 42V12H42M20 32V20H32M4 26H20M26 4V20"/></svg>

            <div style="position:relative; z-index:2;">
                <div class="plaque">${escapeHtml(settings.scroll_motto || 'ẨM THỦY TƯ NGUYÊN')}</div>
                <p style="font-style:italic; color:#E7CF9B; margin-top:10px; font-size:14px;">${escapeHtml(settings.scroll_sub || '')}</p>
            </div>
            <div style="position:relative; z-index:2;">
                <div class="cover_kicker_callig">Phả Ký Dòng Họ</div>
                <h1 class="cover_title">${escapeHtml(state.title || 'GIA PHẢ DÒNG HỌ')}</h1>
                <p style="font-size:15.5px; color:#EBD6AA; margin:0;">${escapeHtml(state.ancestral_hall || '')}</p>
                ${(settings.couplet_left || settings.couplet_right) ? `
                <div class="cover_couplets">
                    <div class="cover_couplet_box">${escapeHtml(settings.couplet_left || '')}</div>
                    <div class="cover_couplet_box">${escapeHtml(settings.couplet_right || '')}</div>
                </div>` : ''}
                <div class="cover_seal">GIA<br>PHẢ</div>
            </div>
            <div style="position:relative; z-index:2; font-size:13.5px; color:#EBD6AA;">
                <p style="margin:4px 0;">Tổng số: <strong style="color:#FBE6AF;">${members.length} thành viên</strong> • <strong style="color:#FBE6AF;">${sortedGens.length} thế hệ</strong> • <strong style="color:#FBE6AF;">${memorials.length} ngày giỗ Âm lịch</strong></p>
                ${settings.compiler_name ? `<p style="margin:4px 0;">Người biên soạn: <strong style="color:#FBE6AF;">${escapeHtml(settings.compiler_name)}</strong></p>` : ''}
                <p style="margin:4px 0;">Lập phả năm ${escapeHtml(settings.founded_year || new Date().getFullYear())} • Lưu trữ số hóa tại MayHen.vn</p>
            </div>
        </div>

        <div class="book_page">
            <h2 class="book_h2">I. Phả Ký &amp; Lời Nói Đầu</h2>
            <p style="white-space:pre-line;">${escapeHtml(state.intro_chronicle || 'Chưa cập nhật phả ký dòng họ.')}</p>
            <h2 class="book_h2" style="margin-top:26px;">II. Tộc Ước &amp; Gia Huấn</h2>
            <p style="white-space:pre-line;">${escapeHtml(state.clan_rules || 'Chưa cập nhật tộc ước.')}</p>
        </div>

        <div class="book_page">
            <h2 class="book_h2">III. Phả Hệ Chi Tiết Theo Từng Đời</h2>
            ${generationsHtml}
        </div>

        <div class="book_page">
            <h2 class="book_h2">IV. Bảng Lịch Giỗ 12 Tháng Âm Lịch</h2>
            <table>
                <thead>
                    <tr>
                        <th style="width:42px;">STT</th>
                        <th style="width:125px;">Ngày Giỗ (ÂL)</th>
                        <th>Họ Tên &amp; Thụy Hiệu</th>
                        <th style="width:155px;">Đời / Chi</th>
                        <th>Nơi An Táng / Mộ Phần</th>
                    </tr>
                </thead>
                <tbody>${memorialsRows}</tbody>
            </table>
        </div>
    </div>
</body>
</html>`);
    win.document.close();
    return true;
}

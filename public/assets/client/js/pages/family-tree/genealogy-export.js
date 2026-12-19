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

export const HERITAGE_ASSET_URLS = {
    cuonThu: '/assets/client/images/family-tree/heritage-cuon-thu.webp',
    dragon: '/assets/client/images/family-tree/heritage-dragon.webp',
    trongDong: '/assets/client/images/family-tree/heritage-trong-dong.webp',
    lotus: '/assets/client/images/family-tree/heritage-lotus.webp',
};

// Bộ màu thẻ phân tầng theo Đời chuẩn Phả Đồ Truyền Thống Việt Nam (Đời 1 Đỏ Son -> Đời 2 Vàng -> Đời 3 Ngọc -> Đời 4 Hồng Sen -> Đời 5 Lam Cổ)
export const GEN_HERITAGE_THEMES = [
    { bg: '#991522', bgEnd: '#750D17', border: '#E4BC62', innerBorder: '#F6DE9B', ink: '#FFFDF7', sub: '#FFE496', muted: '#F4D8A8', pillBg: 'rgba(255,228,150,0.22)', pillInk: '#FFE9A8', isDark: true },
    { bg: '#FFF1C9', bgEnd: '#F6D98B', border: '#C98A1C', innerBorder: '#9A1A26', ink: '#3B180B', sub: '#8F1521', muted: '#6E4A16', pillBg: 'rgba(154,26,38,0.14)', pillInk: '#85182A', isDark: false },
    { bg: '#EDF6EF', bgEnd: '#D6EBDD', border: '#2D6B4F', innerBorder: '#C5A059', ink: '#163024', sub: '#1E543D', muted: '#466556', pillBg: 'rgba(30,84,61,0.14)', pillInk: '#1A4B36', isDark: false },
    { bg: '#FDF1F3', bgEnd: '#F6DCE1', border: '#A83850', innerBorder: '#CFA860', ink: '#3B151E', sub: '#8F2138', muted: '#744853', pillBg: 'rgba(143,33,56,0.13)', pillInk: '#85182A', isDark: false },
    { bg: '#EDF4FA', bgEnd: '#D7E7F5', border: '#2A557D', innerBorder: '#B78C4A', ink: '#152A40', sub: '#1B4369', muted: '#4B637A', pillBg: 'rgba(27,67,105,0.14)', pillInk: '#1B3B5A', isDark: false },
    { bg: '#FFFDF6', bgEnd: '#F4EAD4', border: '#B6893B', innerBorder: '#8D6E63', ink: '#261C15', sub: '#6E4B18', muted: '#695948', pillBg: 'rgba(182,137,59,0.18)', pillInk: '#6E4B18', isDark: false },
];

export function getGenHeritageStyle(gen) {
    const idx = Math.max(0, Math.min(GEN_HERITAGE_THEMES.length - 1, Number(gen || 1) - 1));
    return GEN_HERITAGE_THEMES[idx];
}

let cachedHeritageDataUrls = null;
let heritageLoadPromise = null;

async function fetchUrlAsDataUrl(url) {
    try {
        const res = await fetch(url, { credentials: 'same-origin' });
        if (!res.ok) return url;
        const blob = await res.blob();
        return await new Promise((resolve) => {
            const reader = new FileReader();
            reader.onloadend = () => resolve(typeof reader.result === 'string' ? reader.result : url);
            reader.onerror = () => resolve(url);
            reader.readAsDataURL(blob);
        });
    } catch {
        return url;
    }
}

/**
 * Tải trước & lưu đệm 4 họa tiết Di Sản dạng Data-URL để nhúng nội tuyến 100%
 * vào file Vector SVG và ảnh PNG HiDPI 2x/3x/4K (không bao giờ lỗi mất ảnh khi xuất).
 */
export async function preloadHeritageAssets() {
    if (cachedHeritageDataUrls) return cachedHeritageDataUrls;
    if (heritageLoadPromise) return heritageLoadPromise;
    if (typeof window === 'undefined' || typeof fetch !== 'function') {
        return { ...HERITAGE_ASSET_URLS };
    }
    heritageLoadPromise = Promise.all([
        fetchUrlAsDataUrl(HERITAGE_ASSET_URLS.cuonThu),
        fetchUrlAsDataUrl(HERITAGE_ASSET_URLS.dragon),
        fetchUrlAsDataUrl(HERITAGE_ASSET_URLS.trongDong),
        fetchUrlAsDataUrl(HERITAGE_ASSET_URLS.lotus),
    ]).then(([cuonThu, dragon, trongDong, lotus]) => {
        cachedHeritageDataUrls = { cuonThu, dragon, trongDong, lotus };
        return cachedHeritageDataUrls;
    }).catch(() => ({ ...HERITAGE_ASSET_URLS }));
    return heritageLoadPromise;
}

export function getLoadedHeritageAssets() {
    return cachedHeritageDataUrls || HERITAGE_ASSET_URLS;
}

// Tuyệt đối KHÔNG dùng Georgia trong SVG/PNG vì Georgia trên Windows thiếu nhóm dấu kép Tiếng Việt (ế, ề, ố, ắ...) gây tách dấu chiếm chỗ.
const SVG_SERIF = "'Times New Roman', 'Noto Serif', 'Liberation Serif', serif";
const SVG_SANS = "'Segoe UI', Arial, Helvetica, sans-serif";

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
        .normalize('NFC')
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
 * Tạo Poster Vector SVG Phả Đồ Di Sản Hoàng Gia chất lượng in ấn khổ lớn A0/A1/A2/A3/A4.
 * Học trọn tinh hoa Phả Đồ Truyền Thống Việt Nam:
 * - Viền gấm vàng 2 lớp + 4 góc Hồi Văn cổ điển.
 * - Mặt Trống Đồng Đông Sơn chìm sang trọng giữa nền giấy.
 * - Cuốn Thư Hoàng Kim Đỏ Son + Cặp Song Long Chầu đối xứng đỉnh phả đồ.
 * - Liễn Câu Đối Lụa Đỏ Trục Gỗ Vàng 2 bên trái/phải + Đầm Hoa Sen Hồng 2 góc đáy.
 * - Thẻ phân màu uy nghiêm theo từng Đời (Đời 1 Đỏ Son -> Đời 2 Vàng -> Đời 3 Ngọc -> Đời 4 Hồng Sen -> Đời 5 Lam Cổ).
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
    const heritageArt = exportOpts.heritageArt !== false;
    const heritageCards = exportOpts.heritageCards !== false;
    const assets = exportOpts.assets || getLoadedHeritageAssets();
    const lineStyle = settings.line_style === 'curved' ? 'curved' : 'orthogonal';

    const items = Object.values(layoutData?.positions || {});
    if (items.length === 0) {
        return `<svg xmlns="http://www.w3.org/2000/svg" width="900" height="420" viewBox="0 0 900 420">
            <rect width="900" height="420" fill="${palette.bg}"/>
            <text x="450" y="215" text-anchor="middle" font-family="${SVG_SERIF}" font-size="22" fill="${palette.primary}">Chưa có thành viên để xuất phả đồ</text>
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

    const treeW = Math.max(760, maxX - minX);
    const treeH = Math.max(300, maxY - minY);

    const rulerW = showRuler && !isHorizontal ? 130 : 0;
    const coupletSideW = showCouplets && (settings.couplet_left || settings.couplet_right) ? 92 : 0;
    const padSide = 54;
    const headerH = showScroll ? (heritageArt ? 310 : 210) : 130;
    const footerH = showLegend ? 108 : 54;

    const totalW = Math.max(1280, Math.round(treeW + rulerW + coupletSideW * 2 + padSide * 2));
    const totalH = Math.max(880, Math.round(headerH + treeH + footerH + 76));

    const contentAreaX = padSide + coupletSideW + rulerW;
    const contentAreaW = totalW - contentAreaX - padSide - coupletSideW;
    const ox = Math.round(contentAreaX + Math.max(0, (contentAreaW - treeW) / 2) - minX);
    const oy = Math.round(headerH + 22 - minY);

    const defs = [];
    const layers = [];

    // 1. Defs: Nền giấy lụa cổ, viền gấm hoa văn vàng, gradient thẻ theo Đời, bóng đổ mềm
    const genGrads = GEN_HERITAGE_THEMES.map((g, i) => `
        <linearGradient id="mhGenGrad_${i}" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="${g.bg}"/>
            <stop offset="100%" stop-color="${g.bgEnd}"/>
        </linearGradient>
    `).join('');

    defs.push(`
        <linearGradient id="mhBgGrad" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="${palette.paper}"/>
            <stop offset="55%" stop-color="${palette.bg}"/>
            <stop offset="100%" stop-color="${palette.paper}"/>
        </linearGradient>
        <linearGradient id="mhPlaqueGrad" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="${palette.plaqueBg}"/>
            <stop offset="50%" stop-color="${palette.primary}"/>
            <stop offset="100%" stop-color="${palette.plaqueBg}"/>
        </linearGradient>
        <linearGradient id="mhCoupletSilk" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#6F0E18"/>
            <stop offset="50%" stop-color="#9B1623"/>
            <stop offset="100%" stop-color="#6F0E18"/>
        </linearGradient>
        <linearGradient id="mhGoldRoller" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="#F6DC8C"/>
            <stop offset="50%" stop-color="#C6912E"/>
            <stop offset="100%" stop-color="#875C16"/>
        </linearGradient>
        <pattern id="mhBrocadeTile" width="24" height="24" patternUnits="userSpaceOnUse">
            <rect width="24" height="24" fill="${palette.accent}" fill-opacity="0.16"/>
            <path d="M 0 12 L 12 0 L 24 12 L 12 24 Z" fill="none" stroke="${palette.accent}" stroke-width="1.2" stroke-opacity="0.72"/>
            <circle cx="12" cy="12" r="2.6" fill="none" stroke="${palette.primary}" stroke-width="0.9" stroke-opacity="0.55"/>
        </pattern>
        <filter id="mhCardShadow" x="-8%" y="-8%" width="116%" height="124%">
            <feDropShadow dx="0" dy="3" stdDeviation="3.5" flood-color="#24150E" flood-opacity="0.13"/>
        </filter>
        <filter id="mhTitleGlow" x="-8%" y="-8%" width="116%" height="124%">
            <feDropShadow dx="0" dy="1.5" stdDeviation="1.5" flood-color="#3E050A" flood-opacity="0.75"/>
        </filter>
        ${genGrads}
    `);

    // 2. Nền giấy cổ + Viền gấm hoàng kim 3 lớp + Hồi văn 4 góc
    layers.push(`<rect x="0" y="0" width="${totalW}" height="${totalH}" fill="url(#mhBgGrad)"/>`);
    // Dải khung gấm vàng xung quanh viền
    layers.push(`<rect x="10" y="10" width="${totalW - 20}" height="${totalH - 20}" rx="8" fill="none" stroke="url(#mhBrocadeTile)" stroke-width="14"/>`);
    layers.push(`<rect x="10" y="10" width="${totalW - 20}" height="${totalH - 20}" rx="8" fill="none" stroke="${palette.accent}" stroke-width="2.6"/>`);
    layers.push(`<rect x="20" y="20" width="${totalW - 40}" height="${totalH - 40}" rx="5" fill="none" stroke="${palette.primary}" stroke-width="1.5" stroke-opacity="0.78"/>`);
    layers.push(`<rect x="25" y="25" width="${totalW - 50}" height="${totalH - 50}" rx="4" fill="none" stroke="${palette.accent}" stroke-width="0.9" stroke-opacity="0.7"/>`);
    layers.push(buildCornerFretworkSvg(totalW, totalH, palette.primary, 25));

    // 3. Mặt Trống Đồng Đông Sơn chìm sang trọng chính giữa phả đồ
    const centerX = Math.round(totalW / 2);
    if (heritageArt && assets.trongDong) {
        const drumSize = Math.round(Math.min(totalW * 0.56, totalH * 0.72, 740));
        const drumX = Math.round(centerX - drumSize / 2);
        const drumY = Math.round(headerH + Math.max(10, (treeH - drumSize * 0.72) / 2) - 40);
        layers.push(`<image href="${svgEsc(assets.trongDong)}" x="${drumX}" y="${drumY}" width="${drumSize}" height="${drumSize}" opacity="0.16" preserveAspectRatio="xMidYMid meet"/>`);
    }

    // 4. Đầm Hoa Sen Hồng 2 góc đáy (đối xứng trái & phải)
    if (heritageArt && assets.lotus) {
        const lotusS = Math.round(Math.min(185, Math.max(130, totalW * 0.13)));
        const lotusY = totalH - footerH - lotusS + 16;
        layers.push(`<image href="${svgEsc(assets.lotus)}" x="30" y="${lotusY}" width="${lotusS}" height="${lotusS}" opacity="0.92" preserveAspectRatio="xMidYMax meet"/>`);
        layers.push(`<g transform="translate(${totalW - 30}, ${lotusY}) scale(-1, 1)"><image href="${svgEsc(assets.lotus)}" x="0" y="0" width="${lotusS}" height="${lotusS}" opacity="0.92" preserveAspectRatio="xMidYMax meet"/></g>`);
    }

    // 5. Đỉnh Phả Đồ: CUỐN THƯ HOÀNG KIM ĐỎ SON + SONG LONG CHẦU ĐỐI XỨNG + TÊN DÒNG HỌ
    const titleText = (state.title || 'Gia Phả Dòng Họ').trim();
    const hallText = (state.ancestral_hall || '').trim();
    const motto = (settings.scroll_motto || 'ẨM THỦY TƯ NGUYÊN').trim();
    const mottoSub = (settings.scroll_sub || '').trim();

    if (showScroll && heritageArt && assets.cuonThu) {
        const scrollW = Math.min(540, Math.round(totalW * 0.44));
        const scrollH = Math.round(scrollW * (415 / 782));
        const scrollX = Math.round(centerX - scrollW / 2);
        const scrollY = 26;

        // Cặp Song Long Chầu 2 bên Cuốn Thư (chầu vào tâm)
        if (assets.dragon) {
            const drW = Math.min(255, Math.round((totalW - scrollW - 180) / 2));
            if (drW >= 135) {
                const drH = Math.round(drW * (286 / 525));
                const drY = Math.round(scrollY + scrollH * 0.24);
                const leftDrX = scrollX - drW + 10;
                const rightDrAnchorX = scrollX + scrollW - 10 + drW;
                layers.push(`<image href="${svgEsc(assets.dragon)}" x="${leftDrX}" y="${drY}" width="${drW}" height="${drH}" preserveAspectRatio="xMidYMid meet"/>`);
                layers.push(`<g transform="translate(${rightDrAnchorX}, ${drY}) scale(-1, 1)"><image href="${svgEsc(assets.dragon)}" x="0" y="0" width="${drW}" height="${drH}" preserveAspectRatio="xMidYMid meet"/></g>`);
            }
        }

        // Ảnh Cuốn Thư trống chữ ở giữa
        layers.push(`<image href="${svgEsc(assets.cuonThu)}" x="${scrollX}" y="${scrollY}" width="${scrollW}" height="${scrollH}" preserveAspectRatio="xMidYMid meet"/>`);

        // Ghép chữ Hoành Phi + Tên Dòng Họ uy nghiêm vào đúng khung đỏ giữa Cuốn Thư
        const innerCenterY = scrollY + Math.round(scrollH * 0.52);
        const titleUpper = titleText.toUpperCase();
        const titleFontSize = titleUpper.length > 26 ? 19 : (titleUpper.length > 20 ? 22 : 25);
        layers.push(`
            <g filter="url(#mhTitleGlow)">
                <text x="${centerX}" y="${innerCenterY - 24}" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="12.5" letter-spacing="2.4" fill="#FCE7A4">${svgEsc(motto)}</text>
                <text x="${centerX}" y="${innerCenterY + 6}" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="${titleFontSize}" fill="#FFE89C">${svgEsc(truncateText(titleUpper, 34))}</text>
                ${hallText ? `<text x="${centerX}" y="${innerCenterY + 29}" text-anchor="middle" font-family="${SVG_SANS}" font-weight="600" font-size="10.5" fill="#F9E5BA">${svgEsc(truncateText(hallText, 44))}</text>` : ''}
            </g>
        `);

        const subRibbon = [
            mottoSub,
            settings.founded_year ? `Lập phả năm ${settings.founded_year}` : '',
        ].filter(Boolean).join('  •  ');
        if (subRibbon) {
            layers.push(`<text x="${centerX}" y="${scrollY + scrollH + 14}" text-anchor="middle" font-family="${SVG_SERIF}" font-style="italic" font-size="13" fill="${palette.muted}">${svgEsc(subRibbon)}</text>`);
        }
    } else if (showScroll) {
        const plaqueW = Math.min(540, totalW - 220);
        const plaqueX = Math.round(centerX - plaqueW / 2);
        layers.push(`
            <g>
                <rect x="${plaqueX}" y="42" width="${plaqueW}" height="56" rx="10" fill="url(#mhPlaqueGrad)" stroke="${palette.accent}" stroke-width="2.4"/>
                <rect x="${plaqueX + 6}" y="48" width="${plaqueW - 12}" height="44" rx="6" fill="none" stroke="${palette.accent}" stroke-width="0.9" stroke-opacity="0.7"/>
                <text x="${centerX}" y="77" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="22" letter-spacing="3.5" fill="${palette.plaqueText}">${svgEsc(motto)}</text>
            </g>
        `);
        if (mottoSub) {
            layers.push(`<text x="${centerX}" y="116" text-anchor="middle" font-family="${SVG_SERIF}" font-style="italic" font-size="13.5" fill="${palette.muted}">${svgEsc(mottoSub)}</text>`);
        }
        layers.push(`<text x="${centerX}" y="152" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="31" fill="${palette.primary}">${svgEsc(titleText)}</text>`);
        const subMeta = [hallText, settings.founded_year ? `Lập phả năm ${settings.founded_year}` : ''].filter(Boolean).join('  •  ');
        if (subMeta) {
            layers.push(`<text x="${centerX}" y="177" text-anchor="middle" font-family="${SVG_SANS}" font-size="13" fill="${palette.muted}">${svgEsc(subMeta)}</text>`);
        }
        layers.push(`<line x1="${centerX - 180}" y1="194" x2="${centerX + 180}" y2="194" stroke="${palette.accent}" stroke-width="1.3"/>`);
        layers.push(`<circle cx="${centerX}" cy="194" r="3.5" fill="${palette.primary}"/>`);
    } else {
        layers.push(`<text x="${centerX}" y="78" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="31" fill="${palette.primary}">${svgEsc(titleText)}</text>`);
        if (hallText) {
            layers.push(`<text x="${centerX}" y="103" text-anchor="middle" font-family="${SVG_SANS}" font-size="13" fill="${palette.muted}">${svgEsc(hallText)}</text>`);
        }
    }

    // 6. Dấu Triện Son Đỏ truyền thống (góc phải trên)
    if (showSeal) {
        const sealX = totalW - 102;
        const sealY = 40;
        layers.push(`
            <g transform="translate(${sealX}, ${sealY})">
                <rect x="0" y="0" width="56" height="56" rx="6" fill="#FFFDF8" fill-opacity="0.88" stroke="${palette.seal}" stroke-width="2.5"/>
                <rect x="4" y="4" width="48" height="48" rx="3" fill="${palette.seal}" fill-opacity="0.08" stroke="${palette.seal}" stroke-width="1"/>
                <text x="28" y="24" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="13" fill="${palette.seal}">GIA</text>
                <text x="28" y="43" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="13" fill="${palette.seal}">PHẢ</text>
            </g>
        `);
    }

    // 7. Liễn Câu Đối Lụa Đỏ Trục Gỗ Vàng treo đối xứng 2 bên lề
    if (showCouplets && (settings.couplet_left || settings.couplet_right)) {
        const renderCoupletScroll = (xPos, text) => {
            if (!text) return;
            const words = String(text).trim().split(/\s+/);
            const bandTop = Math.max(150, headerH - 70);
            const maxBandH = totalH - bandTop - footerH - 125;
            const bandH = Math.min(Math.max(250, maxBandH), Math.max(250, words.length * 36 + 52));
            const step = (bandH - 46) / Math.max(1, words.length);
            const rw = 52;
            let inner = '';
            // Trục cuốn vàng trên & dưới
            inner += `<rect x="${xPos - 7}" y="${bandTop - 8}" width="${rw + 14}" height="11" rx="5.5" fill="url(#mhGoldRoller)" stroke="#6B440D" stroke-width="1"/>`;
            inner += `<rect x="${xPos - 7}" y="${bandTop + bandH - 3}" width="${rw + 14}" height="11" rx="5.5" fill="url(#mhGoldRoller)" stroke="#6B440D" stroke-width="1"/>`;
            // Thân liễn lụa đỏ viền vàng 2 lớp
            inner += `<rect x="${xPos}" y="${bandTop}" width="${rw}" height="${bandH}" rx="3" fill="url(#mhCoupletSilk)" stroke="#E4BC62" stroke-width="1.8"/>`;
            inner += `<rect x="${xPos + 4}" y="${bandTop + 5}" width="${rw - 8}" height="${bandH - 10}" rx="2" fill="none" stroke="#F4D582" stroke-width="0.8" stroke-opacity="0.72"/>`;
            words.forEach((w, idx) => {
                const ty = Math.round(bandTop + 34 + idx * step);
                inner += `<text x="${xPos + rw / 2}" y="${ty}" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="14" fill="#FFE699">${svgEsc(w)}</text>`;
            });
            layers.push(`<g filter="url(#mhCardShadow)">${inner}</g>`);
        };
        renderCoupletScroll(42, settings.couplet_left);
        renderCoupletScroll(totalW - 94, settings.couplet_right);
    }

    // 8. Huy hiệu Thước Đo Đời cổ điển (vòng tròn đỏ số Đời + nhãn Thủy Tổ / Nhị Thế...)
    if (showRuler && !isHorizontal && Array.isArray(layoutData.genBands)) {
        const rulerX = padSide + coupletSideW;
        layoutData.genBands.forEach((band) => {
            const by = Math.round(band.coord + oy);
            const bh = band.size;
            const cyBand = by + Math.round(bh / 2);
            const genStyle = getGenHeritageStyle(band.gen);
            layers.push(`<line x1="${rulerX + 114}" y1="${cyBand}" x2="${totalW - padSide - coupletSideW}" y2="${cyBand}" stroke="${palette.accent}" stroke-width="0.8" stroke-dasharray="4 6" stroke-opacity="0.42"/>`);
            layers.push(`
                <g transform="translate(${rulerX}, ${cyBand - 22})">
                    <rect x="0" y="0" width="114" height="44" rx="22" fill="${palette.cardBg}" fill-opacity="0.94" stroke="${genStyle.border}" stroke-width="1.5"/>
                    <circle cx="22" cy="22" r="15" fill="${genStyle.isDark ? genStyle.bg : genStyle.border}"/>
                    <text x="22" y="27" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="13.5" fill="#FFFDF8">${band.gen}</text>
                    <text x="44" y="19" font-family="${SVG_SERIF}" font-weight="700" font-size="12" fill="${palette.primary}">Đời ${band.gen}</text>
                    <text x="44" y="33" font-family="${SVG_SANS}" font-size="9.2" fill="${palette.muted}">${svgEsc(truncateText(band.label.replace(/\s*\(Đời \d+\)/, ''), 12))}</text>
                </g>
            `);
        });
    }

    // 9. Đường nối phả hệ (Hôn phối đa thê + Cha mẹ -> Con ruột / Con nuôi)
    const connGroup = [];
    (layoutData.connectors || []).forEach((c) => {
        const d = buildConnectorPathD(c, lineStyle, isHorizontal, ox, oy);
        const connAttrs = `data-conn-from="${svgEsc(c.fromId || '')}" data-conn-to="${svgEsc(c.toId || '')}"`;
        if (c.type === 'spouse') {
            const isDivorced = c.spouseType === 'ly_hon';
            const isSecondary = c.spouseType === 'ke_that' || c.spouseType === 'thu_that';
            const stroke = isDivorced ? '#B91C1C' : (isSecondary ? '#C28A2B' : '#9B1623');
            const dash = isDivorced ? '4 4' : (isSecondary ? '6 3' : '');
            connGroup.push(`<path ${connAttrs} d="${d}" fill="none" stroke="${stroke}" stroke-width="${isDivorced ? 2 : 2.8}" ${dash ? `stroke-dasharray="${dash}"` : ''} stroke-linecap="round"/>`);
            const mx = (c.x1 + c.x2) / 2 + ox;
            const my = (c.y1 + c.y2) / 2 + oy;
            if (isDivorced) {
                connGroup.push(`<line ${connAttrs} x1="${mx - 5}" y1="${my - 6}" x2="${mx + 5}" y2="${my + 6}" stroke="#B91C1C" stroke-width="2"/>`);
            } else {
                connGroup.push(`<circle ${connAttrs} cx="${mx}" cy="${my}" r="3.6" fill="${stroke}" stroke="#FFE89C" stroke-width="1"/>`);
            }
        } else {
            const isAdopted = c.childRelation === 'nuoi';
            connGroup.push(`<path ${connAttrs} d="${d}" fill="none" stroke="${isAdopted ? '#7C5A2B' : palette.line}" stroke-width="2.1" ${isAdopted ? 'stroke-dasharray="6 4"' : ''} stroke-linecap="round" stroke-linejoin="round"/>`);
        }
    });
    layers.push(`<g>${connGroup.join('')}</g>`);

    // 10. Thẻ Thành Viên (Phân màu truyền thống theo từng Đời hoặc Trắng cổ điển)
    const cardsGroup = [];
    items.forEach((p, idx) => {
        const m = p.member;
        const x = Math.round(p.x + ox);
        const y = Math.round(p.y + oy);
        const w = p.w;
        const h = p.h;
        const isDeceased = m.is_alive === false;
        const genNum = Math.max(1, Number(m.generation || 1));
        const genIdx = Math.min(GEN_HERITAGE_THEMES.length - 1, genNum - 1);
        const gTheme = GEN_HERITAGE_THEMES[genIdx];
        const branchColor = getBranchColor(settings, m.clan_branch, palette.primary);

        const cardFill = heritageCards ? `url(#mhGenGrad_${genIdx})` : (isDeceased ? palette.deceasedBg : palette.cardBg);
        const borderStroke = heritageCards ? gTheme.border : (isDeceased ? palette.primary : palette.accent);
        const innerStroke = heritageCards ? gTheme.innerBorder : palette.accent;
        const inkCol = heritageCards ? gTheme.ink : palette.ink;
        const subCol = heritageCards ? gTheme.sub : palette.primary;
        const mutedCol = heritageCards ? gTheme.muted : palette.muted;
        const pillBg = heritageCards ? gTheme.pillBg : `${palette.accent}38`;
        const pillInk = heritageCards ? gTheme.pillInk : palette.primary;

        let cardSvg = `<g class="mayhen_ft_poster_node" data-preview-member-id="${svgEsc(m.id)}" filter="url(#mhCardShadow)" style="cursor:pointer;">`;
        cardSvg += `<rect x="${x}" y="${y}" width="${w}" height="${h}" rx="11" fill="${cardFill}" stroke="${borderStroke}" stroke-width="${isDeceased || (heritageCards && genNum === 1) ? 2.3 : 1.7}"/>`;
        if (isDeceased || (heritageCards && genNum === 1)) {
            cardSvg += `<rect x="${x + 3.5}" y="${y + 3.5}" width="${w - 7}" height="${h - 7}" rx="8" fill="none" stroke="${innerStroke}" stroke-width="0.85" stroke-opacity="0.8"/>`;
        }
        if (showBranches && m.clan_branch && !(heritageCards && genNum === 1)) {
            cardSvg += `<rect x="${x + 1}" y="${y + 10}" width="4" height="${h - 20}" rx="2" fill="${branchColor}"/>`;
        }

        // Ảnh chân dung bo tròn hoặc chữ cái đầu
        let textLeft = x + 13;
        if (showAvatars) {
            const avR = 18;
            const avCx = x + 28;
            const avCy = y + 32;
            const avBg = (heritageCards && gTheme.isDark)
                ? '#680A14'
                : (m.gender === 'F' ? '#9E5B68' : palette.primary);
            const safeAvatar = m.avatar_url && (m.avatar_url.startsWith('data:image/') || m.avatar_url.startsWith('http://') || m.avatar_url.startsWith('https://') || m.avatar_url.startsWith('/'));
            if (safeAvatar) {
                const clipId = `mhAvClip_${idx}`;
                defs.push(`<clipPath id="${clipId}"><circle cx="${avCx}" cy="${avCy}" r="${avR}"/></clipPath>`);
                cardSvg += `<circle cx="${avCx}" cy="${avCy}" r="${avR + 1.5}" fill="none" stroke="${innerStroke}" stroke-width="1.4"/>`;
                cardSvg += `<image href="${svgEsc(m.avatar_url)}" x="${avCx - avR}" y="${avCy - avR}" width="${avR * 2}" height="${avR * 2}" preserveAspectRatio="xMidYMid slice" clip-path="url(#${clipId})"/>`;
            } else {
                cardSvg += `<circle cx="${avCx}" cy="${avCy}" r="${avR}" fill="${avBg}" stroke="${innerStroke}" stroke-width="1.3"/>`;
                cardSvg += `<text x="${avCx}" y="${avCy + 5}" text-anchor="middle" font-family="${SVG_SANS}" font-weight="700" font-size="14" fill="#FFFDF8">${svgEsc(getInitialChar(m.name))}</text>`;
            }
            textLeft = x + 54;
        }

        const maxChars = showAvatars ? 19 : 25;
        cardSvg += `<text x="${textLeft}" y="${y + 27}" font-family="${SVG_SANS}" font-weight="700" font-size="12.5" fill="${inkCol}">${svgEsc(truncateText(m.name, maxChars))}</text>`;

        if (showTitles) {
            const roleStr = getMemberDisplayRole(m);
            cardSvg += `<text x="${textLeft}" y="${y + 43}" font-family="${SVG_SANS}" font-size="10.2" fill="${subCol}">${svgEsc(truncateText(roleStr, maxChars + 4))}</text>`;
        }

        // Dòng dưới: Đời + Năm sinh/mất 4 chữ số / Giỗ Âm
        const dividerY = y + h - 30;
        cardSvg += `<line x1="${x + 11}" y1="${dividerY}" x2="${x + w - 11}" y2="${dividerY}" stroke="${innerStroke}" stroke-width="0.7" stroke-dasharray="2 2" stroke-opacity="0.65"/>`;

        const pillText = `Đời ${genNum}`;
        cardSvg += `<rect x="${x + 11}" y="${dividerY + 6}" width="42" height="17" rx="8.5" fill="${pillBg}"/>`;
        cardSvg += `<text x="${x + 32}" y="${dividerY + 18}" text-anchor="middle" font-family="${SVG_SANS}" font-weight="700" font-size="9.2" fill="${pillInk}">${pillText}</text>`;

        if (showDates) {
            let rightInfo = formatCompactYears(m);
            if (isDeceased && showAnniversary && m.death_anniversary) {
                rightInfo = `Giỗ ${m.death_anniversary}`;
            } else {
                const ageObj = computeAgeAndLongevity(m);
                if (isDeceased && ageObj.age && rightInfo) rightInfo = `${rightInfo} (${ageObj.age}t)`;
            }
            cardSvg += `<text x="${x + w - 11}" y="${dividerY + 18}" text-anchor="end" font-family="${SVG_SANS}" font-size="9.5" fill="${mutedCol}">${svgEsc(truncateText(rightInfo, 22))}</text>`;
        }

        cardSvg += `</g>`;
        cardsGroup.push(cardSvg);
    });
    layers.push(`<g>${cardsGroup.join('')}</g>`);

    // 11. Thanh chú giải & Thông tin biên soạn phía dưới
    if (showLegend) {
        const fy = totalH - footerH + 18;
        layers.push(`<line x1="160" y1="${fy}" x2="${totalW - 160}" y2="${fy}" stroke="${palette.accent}" stroke-width="1.1" stroke-opacity="0.75"/>`);

        const totalMembers = (state.members || []).length;
        const maxGen = Math.max(1, ...(state.members || []).map((m) => Number(m.generation || 1)));
        const leftLegend = `Chú giải: ━━ Huyết thống ruột   ┅┅ Con nuôi   ● Hôn phối   ║ Khung đôi: Đã khuất`;
        const rightMeta = [
            `${totalMembers} thành viên • ${maxGen} thế hệ`,
            settings.compiler_name ? `Biên soạn: ${settings.compiler_name}` : '',
            'Gia Phả Mây Hẹn (mayhen.vn)',
        ].filter(Boolean).join('  •  ');

        layers.push(`<text x="${centerX}" y="${fy + 25}" text-anchor="middle" font-family="${SVG_SANS}" font-weight="600" font-size="11.5" fill="${palette.primary}">${svgEsc(rightMeta)}</text>`);
        layers.push(`<text x="${centerX}" y="${fy + 45}" text-anchor="middle" font-family="${SVG_SANS}" font-size="10.8" fill="${palette.muted}">${svgEsc(leftLegend)}</text>`);
        layers.push(`<text x="${centerX}" y="${fy + 66}" text-anchor="middle" font-family="${SVG_SERIF}" font-style="italic" font-size="12" fill="${palette.muted}">“Cây có gốc mới nở cành xanh ngọn — Nước có nguồn mới bủa khắp sông sâu”</text>`);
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
 * Xây dựng Phả Đồ Quạt Tròn Di Sản Hoàng Gia (Fan Chart SVG — 180° Bán Nguyệt / 220° Xòe Rộng / 360° Đại Tộc).
 * - Phong cách Hoàng Gia đồng bộ 100% với Poster Phả Đồ: Viền gấm vàng 3 lớp + 4 góc Hồi Văn, Trống Đồng Đông Sơn
 *   đồng tâm chìm sau quạt, Cuốn Thư Đỏ Son + Song Long Chầu đỉnh quạt, Liễn Câu Đối Lụa Đỏ 2 bên, Đầm Hoa Sen 2 góc đáy.
 * - Nan quạt phân màu theo từng Đời (Tâm Đỏ Son -> Vòng 1 Vàng Hoàng Kim -> Vòng 2 Ngọc Bích -> Vòng 3 Hồng Sen -> Vòng 4 Lam Cổ).
 * - Chữ cong mềm mại bám cung tròn (<textPath>) thuận mắt đọc, 100% font Tiếng Việt chuẩn NFC (0 Georgia).
 */
export function buildFanChartSvg(state, rootMemberId = null, options = {}) {
    const members = state.members || [];
    const settings = state.settings || {};
    const palette = getThemePalette(state.template_style);
    const spanMode = [180, 220, 360].includes(Number(options.spanDeg)) ? Number(options.spanDeg) : 180;
    const maxDepth = Math.min(6, Math.max(2, Number(options.maxDepth || 5)));
    const heritageArt = options.heritageArt !== false;
    const heritageCards = options.heritageCards !== false;
    const showScroll = options.showScroll !== undefined ? options.showScroll : settings.show_scroll_banner !== false;
    const showCouplets = options.showCouplets !== undefined ? options.showCouplets : settings.show_couplets !== false;
    const showSeal = options.showSeal !== false;
    const assets = options.assets || getLoadedHeritageAssets();

    const isFull = spanMode === 360;
    const isWide = spanMode === 220;
    const width = options.width || (heritageArt ? (isFull ? 1340 : 1400) : (isFull ? 1160 : 1240));
    const height = options.height || (heritageArt ? (isFull ? 1320 : (isWide ? 1020 : 930)) : (isFull ? 1160 : (isWide ? 840 : 780)));

    if (members.length === 0) {
        return `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}">
            <rect width="${width}" height="${height}" fill="${palette.bg}"/>
            <text x="${width / 2}" y="${height / 2}" text-anchor="middle" font-family="${SVG_SERIF}" font-size="20" fill="${palette.primary}">Chưa có thành viên để vẽ Phả Đồ Quạt Tròn</text>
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
    const hasTopCrown = heritageArt && showScroll && Boolean(assets.cuonThu);
    const crownBottomY = hasTopCrown ? 314 : 172;
    const coupletSidePad = (heritageArt && showCouplets && (settings.couplet_left || settings.couplet_right)) ? 132 : 76;

    const cy = heritageArt
        ? (isFull ? 786 : (isWide ? 775 : 835))
        : (isFull ? 635 : (isWide ? 625 : 686));
    const innerR = isFull ? 96 : 104;
    const maxRadiusTop = cy - crownBottomY;
    const maxRadiusBottom = isFull
        ? (height - cy - 66)
        : (isWide ? Math.floor((height - cy - 58) / Math.sin((20 * Math.PI) / 180)) : 9999);
    const maxRadiusX = (width / 2) - coupletSidePad;
    const outerR = Math.max(innerR + 90, Math.min(maxRadiusX, maxRadiusTop, maxRadiusBottom));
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

    const genGrads = GEN_HERITAGE_THEMES.map((g, i) => `
        <linearGradient id="mhFanGenGrad_${i}" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="${g.bg}"/>
            <stop offset="100%" stop-color="${g.bgEnd}"/>
        </linearGradient>
    `).join('');

    const defs = [];
    defs.push(`
        <linearGradient id="mhFanBgGrad" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="${heritageArt ? '#FFFBF0' : palette.paper}"/>
            <stop offset="52%" stop-color="${heritageArt ? '#FDF4DE' : palette.bg}"/>
            <stop offset="100%" stop-color="${heritageArt ? '#F7E7C2' : palette.bg}"/>
        </linearGradient>
        <radialGradient id="mhFanCenterGrad" cx="50%" cy="35%" r="70%">
            <stop offset="0%" stop-color="${heritageCards ? '#B51D2B' : palette.primary}"/>
            <stop offset="65%" stop-color="${heritageCards ? '#8E121E' : palette.primary}"/>
            <stop offset="100%" stop-color="${heritageCards ? '#660A13' : palette.plaqueBg}"/>
        </radialGradient>
        <linearGradient id="mhFanPlaqueGrad" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="${palette.plaqueBg}"/>
            <stop offset="50%" stop-color="${palette.primary}"/>
            <stop offset="100%" stop-color="${palette.plaqueBg}"/>
        </linearGradient>
        <linearGradient id="mhFanCoupletSilk" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#6F0E18"/>
            <stop offset="50%" stop-color="#9B1623"/>
            <stop offset="100%" stop-color="#6F0E18"/>
        </linearGradient>
        <linearGradient id="mhFanGoldRoller" x1="0%" y1="0%" x2="0%" y2="100%">
            <stop offset="0%" stop-color="#F6DC8C"/>
            <stop offset="50%" stop-color="#C6912E"/>
            <stop offset="100%" stop-color="#875C16"/>
        </linearGradient>
        <pattern id="mhFanBrocadeTile" width="24" height="24" patternUnits="userSpaceOnUse">
            <rect width="24" height="24" fill="${palette.accent}" fill-opacity="0.16"/>
            <path d="M 0 12 L 12 0 L 24 12 L 12 24 Z" fill="none" stroke="${palette.accent}" stroke-width="1.2" stroke-opacity="0.72"/>
            <circle cx="12" cy="12" r="2.6" fill="none" stroke="${palette.primary}" stroke-width="0.9" stroke-opacity="0.55"/>
        </pattern>
        <clipPath id="mhFanInnerClip">
            <rect x="26" y="26" width="${width - 52}" height="${height - 52}" rx="4"/>
        </clipPath>
        <filter id="mhFanShadow" x="-6%" y="-6%" width="112%" height="116%">
            <feDropShadow dx="0" dy="4" stdDeviation="6" flood-color="#2B1A12" flood-opacity="0.16"/>
        </filter>
        <filter id="mhFanTitleGlow" x="-8%" y="-8%" width="116%" height="124%">
            <feDropShadow dx="0" dy="1.5" stdDeviation="1.5" flood-color="#3E050A" flood-opacity="0.78"/>
        </filter>
        ${genGrads}
    `);

    // 1. Nền các vòng cung & nan quạt đầy đủ phía sau (giữ dáng quạt tròn trịa, uy nghi dù các nhánh dài ngắn khác nhau)
    const backdropParts = [];
    if (isFull) {
        backdropParts.push(`<circle cx="${cx}" cy="${cy}" r="${effectiveOuterR + 10}" fill="none" stroke="#C9962B" stroke-width="2.6"/>`);
        backdropParts.push(`<circle cx="${cx}" cy="${cy}" r="${effectiveOuterR + 4}" fill="${heritageArt ? '#FFFBF0' : palette.paper}" fill-opacity="0.72" stroke="${palette.primary}" stroke-width="1.1" stroke-opacity="0.5"/>`);
        for (let ring = 1; ring <= totalRings; ring++) {
            const rr = innerR + ring * ringThickness;
            backdropParts.push(`<circle cx="${cx}" cy="${cy}" r="${rr}" fill="none" stroke="${palette.accent}" stroke-width="1" stroke-dasharray="4 5" stroke-opacity="0.55"/>`);
        }
        // Chấm vàng trang trí 24 điểm đều quanh vành tròn 360°
        for (let deg = 0; deg < 360; deg += 15) {
            const dotP = polar(effectiveOuterR + 7, deg);
            backdropParts.push(`<circle cx="${dotP.x.toFixed(1)}" cy="${dotP.y.toFixed(1)}" r="2.2" fill="#D4A441"/>`);
        }
    } else {
        backdropParts.push(`<path d="${arcWedgePath(innerR - 2, effectiveOuterR + 10, startDeg - 1.2, startDeg + totalDeg + 1.2)}" fill="${heritageArt ? '#FFFBF0' : palette.paper}" fill-opacity="0.78" stroke="#C9962B" stroke-width="2.8"/>`);
        backdropParts.push(`<path d="${outerTrimArc(effectiveOuterR + 4, startDeg - 0.6, startDeg + totalDeg + 0.6)}" fill="none" stroke="${palette.primary}" stroke-width="1.1" stroke-opacity="0.5"/>`);
        for (let ring = 1; ring <= totalRings; ring++) {
            const rr = innerR + ring * ringThickness;
            backdropParts.push(`<path d="${outerTrimArc(rr, startDeg, startDeg + totalDeg)}" fill="none" stroke="${palette.accent}" stroke-width="0.95" stroke-dasharray="4 5" stroke-opacity="0.54"/>`);
        }
        // Nan tia nhẹ chia đều 12 khung quạt cổ điển
        const ribStep = totalDeg / 12;
        for (let deg = startDeg; deg <= startDeg + totalDeg + 0.1; deg += ribStep) {
            const pIn = polar(innerR, deg);
            const pOut = polar(effectiveOuterR, deg);
            backdropParts.push(`<line x1="${pIn.x.toFixed(1)}" y1="${pIn.y.toFixed(1)}" x2="${pOut.x.toFixed(1)}" y2="${pOut.y.toFixed(1)}" stroke="${palette.accent}" stroke-width="0.75" stroke-opacity="0.34"/>`);
        }
        // Chấm hoa văn vàng dọc vành ngoài quạt
        for (let deg = startDeg + ribStep / 2; deg < startDeg + totalDeg; deg += ribStep) {
            const dotP = polar(effectiveOuterR + 6.5, deg);
            backdropParts.push(`<circle cx="${dotP.x.toFixed(1)}" cy="${dotP.y.toFixed(1)}" r="2.2" fill="#D4A441"/>`);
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
            const genIdx = Math.max(1, Math.min(GEN_HERITAGE_THEMES.length - 1, node.depth));
            const gStyle = GEN_HERITAGE_THEMES[genIdx];

            const fill = heritageCards
                ? `url(#mhFanGenGrad_${genIdx})`
                : (isDeceased ? palette.deceasedBg : (ringTints[node.depth] || '#FFFDF8'));
            const sliceStroke = heritageCards ? gStyle.border : (isDeceased ? palette.primary : palette.accent);
            const inkColor = heritageCards ? gStyle.ink : palette.ink;
            const subColor = heritageCards ? gStyle.sub : palette.primary;
            const mutedColor = heritageCards ? gStyle.muted : palette.muted;
            const branchColor = getBranchColor(settings, node.member.clan_branch, heritageCards ? gStyle.border : palette.primary);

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
                const nameFontSize = ringThickness >= 105 && arcLen >= 160 ? 13.8 : (arcLen >= 115 ? 12.2 : 11);

                const id1 = `mhFanP_${++pathSeq}`;
                const rName = hasThreeLines ? (rMid + 17) : (hasTwoLines ? (rMid + 9) : rMid);
                defs.push(`<path id="${id1}" d="${textArcPath(rName, sDeg + 1, eDeg - 1, reverseCurve)}"/>`);
                textMarkup += `<text font-family="${SVG_SANS}" font-weight="700" font-size="${nameFontSize}" fill="${inkColor}"><textPath href="#${id1}" startOffset="50%" text-anchor="middle">${svgEsc(truncateText(node.member.name, nameChars))}</textPath></text>`;

                if (hasThreeLines) {
                    const id2 = `mhFanP_${++pathSeq}`;
                    const id3 = `mhFanP_${++pathSeq}`;
                    defs.push(`<path id="${id2}" d="${textArcPath(rMid - 1, sDeg + 1, eDeg - 1, reverseCurve)}"/>`);
                    defs.push(`<path id="${id3}" d="${textArcPath(rMid - 18, sDeg + 1, eDeg - 1, reverseCurve)}"/>`);
                    textMarkup += `<text font-family="${SVG_SANS}" font-weight="600" font-size="10.2" fill="${subColor}"><textPath href="#${id2}" startOffset="50%" text-anchor="middle">${svgEsc(truncateText(spouseStr, subChars))}</textPath></text>`;
                    textMarkup += `<text font-family="${SVG_SANS}" font-size="9.6" fill="${mutedColor}"><textPath href="#${id3}" startOffset="50%" text-anchor="middle">${svgEsc(years)}</textPath></text>`;
                } else if (hasTwoLines) {
                    const id2 = `mhFanP_${++pathSeq}`;
                    const subLine = years || spouseStr;
                    defs.push(`<path id="${id2}" d="${textArcPath(rMid - 10, sDeg + 1, eDeg - 1, reverseCurve)}"/>`);
                    textMarkup += `<text font-family="${SVG_SANS}" font-size="9.8" fill="${mutedColor}"><textPath href="#${id2}" startOffset="50%" text-anchor="middle">${svgEsc(truncateText(subLine, subChars))}</textPath></text>`;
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
                        <text x="0" y="${showYears ? -2 : 3.5}" text-anchor="middle" font-family="${SVG_SANS}" font-weight="700" font-size="${fSize}" fill="${inkColor}">${svgEsc(truncateText(node.member.name, maxChars))}</text>
                        ${showYears ? `<text x="0" y="10.5" text-anchor="middle" font-family="${SVG_SANS}" font-size="8.8" fill="${mutedColor}">${svgEsc(years)}</text>` : ''}
                    </g>
                `;
            }

            slices.push(`
                <g class="mayhen_ft_fan_slice" data-fan-member-id="${svgEsc(node.member.id)}" style="cursor:pointer;">
                    <path d="${arcWedgePath(r1, r2, sDeg, eDeg)}" fill="${fill}" stroke="${sliceStroke}" stroke-width="${isDeceased ? 1.9 : 1.5}"/>
                    <path d="${outerTrimArc(r2 - 1.5, sDeg + 0.4, eDeg - 0.4)}" fill="none" stroke="${branchColor}" stroke-width="3.2" stroke-opacity="0.82"/>
                    ${isDeceased ? `<path d="${arcWedgePath(r1 + 3.5, r2 - 4, sDeg + 0.5, eDeg - 0.5)}" fill="none" stroke="${heritageCards ? gStyle.innerBorder : palette.accent}" stroke-width="0.8" stroke-opacity="0.72"/>` : ''}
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

    // 3. Nhãn số Đời dọc chân quạt 180° (huy hiệu tròn đỏ son - vàng kim trong Bản Hoàng Gia)
    const genRimLabels = [];
    if (spanMode === 180) {
        const baseY = cy + 20;
        genRimLabels.push(`<line x1="${cx - effectiveOuterR - 10}" y1="${cy}" x2="${cx + effectiveOuterR + 10}" y2="${cy}" stroke="#C9962B" stroke-width="2.6"/>`);
        genRimLabels.push(`<line x1="${cx - effectiveOuterR - 10}" y1="${cy + 3}" x2="${cx + effectiveOuterR + 10}" y2="${cy + 3}" stroke="${palette.primary}" stroke-width="0.9" stroke-opacity="0.5"/>`);
        for (let ring = 1; ring <= totalRings; ring++) {
            const rMid = innerR + (ring - 0.5) * ringThickness;
            const genNum = Number(root.generation || 1) + ring;
            if (heritageArt) {
                const lx = cx - rMid;
                const rx = cx + rMid;
                [lx, rx].forEach((tx) => {
                    genRimLabels.push(`
                        <g transform="translate(${tx.toFixed(1)}, ${baseY - 4})">
                            <rect x="-26" y="-10" width="52" height="20" rx="10" fill="#FFFDF6" stroke="#C9962B" stroke-width="1.2"/>
                            <circle cx="-16" cy="0" r="7.5" fill="#8E121E" stroke="#E8C468" stroke-width="1"/>
                            <text x="-16" y="3.3" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="9" fill="#FFF3C4">${genNum}</text>
                            <text x="6" y="3.5" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="10.2" fill="#7A1420">Đời ${genNum}</text>
                        </g>
                    `);
                });
            } else {
                genRimLabels.push(`<text x="${(cx - rMid).toFixed(1)}" y="${baseY}" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="11" fill="${palette.primary}">Đời ${genNum}</text>`);
                genRimLabels.push(`<text x="${(cx + rMid).toFixed(1)}" y="${baseY}" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="11" fill="${palette.primary}">Đời ${genNum}</text>`);
            }
        }
    }

    // 4. Tâm Quạt (Thủy Tổ / Gốc Quạt — Đỏ Son Viền Vàng Hoàng Kim)
    const rootYears = formatCompactYears(root);
    const spousesLine = (tree?.spouses || []).map((s) => s.name).join(' • ');
    const centerMedallion = isFull
        ? `
            <circle cx="${cx}" cy="${cy}" r="${innerR - 3}" fill="url(#mhFanCenterGrad)" stroke="#E4BC62" stroke-width="3.4"/>
            <circle cx="${cx}" cy="${cy}" r="${innerR - 9}" fill="none" stroke="#F6DE9B" stroke-width="1" stroke-opacity="0.78"/>
            <text x="${cx}" y="${cy - 18}" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="15" fill="#FFFDF8">${svgEsc(truncateText(root.name, 18))}</text>
            <text x="${cx}" y="${cy + 1}" text-anchor="middle" font-family="${SVG_SANS}" font-weight="700" font-size="10.5" fill="#FFE69B">${svgEsc(getClassicalGenLabel(root.generation || 1))}</text>
            ${rootYears ? `<text x="${cx}" y="${cy + 17}" text-anchor="middle" font-family="${SVG_SANS}" font-size="9.6" fill="#F8E7C8">${svgEsc(rootYears)}</text>` : ''}
            ${spousesLine ? `<text x="${cx}" y="${cy + 33}" text-anchor="middle" font-family="${SVG_SANS}" font-size="9.6" fill="#F2D7A4">&amp; ${svgEsc(truncateText(spousesLine, 22))}</text>` : ''}
        `
        : `
            <path d="M ${cx - innerR + 2} ${cy} A ${innerR - 2} ${innerR - 2} 0 0 1 ${cx + innerR - 2} ${cy} Z" fill="url(#mhFanCenterGrad)" stroke="#E4BC62" stroke-width="3.4"/>
            <path d="M ${cx - innerR + 9} ${cy - 3} A ${innerR - 9} ${innerR - 9} 0 0 1 ${cx + innerR - 9} ${cy - 3}" fill="none" stroke="#F6DE9B" stroke-width="1" stroke-opacity="0.76"/>
            <text x="${cx}" y="${cy - 56}" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="15.5" fill="#FFFDF8">${svgEsc(truncateText(root.name, 20))}</text>
            <text x="${cx}" y="${cy - 36}" text-anchor="middle" font-family="${SVG_SANS}" font-weight="700" font-size="10.5" fill="#FFE69B">${svgEsc(getClassicalGenLabel(root.generation || 1))}</text>
            ${rootYears ? `<text x="${cx}" y="${cy - 20}" text-anchor="middle" font-family="${SVG_SANS}" font-size="9.6" fill="#F8E7C8">${svgEsc(rootYears)}</text>` : ''}
            ${spousesLine ? `<text x="${cx}" y="${cy - 6}" text-anchor="middle" font-family="${SVG_SANS}" font-size="9.6" fill="#F2D7A4">&amp; ${svgEsc(truncateText(spousesLine, 24))}</text>` : ''}
        `;

    // 5. Các lớp Mỹ Thuật Di Sản Hoàng Gia (Khung gấm vàng, Trống Đồng đồng tâm, Hoa Sen 2 góc đáy, Cuốn Thư + Song Long Chầu, Liễn Câu Đối Đỏ)
    const decorLayers = [];

    // 5a. Viền gấm vàng 3 lớp (Bản Hoàng Gia) hoặc viền cổ điển gọn (Bản Tối Giản)
    if (heritageArt) {
        decorLayers.push(`<rect x="10" y="10" width="${width - 20}" height="${height - 20}" rx="8" fill="none" stroke="url(#mhFanBrocadeTile)" stroke-width="14"/>`);
        decorLayers.push(`<rect x="10" y="10" width="${width - 20}" height="${height - 20}" rx="8" fill="none" stroke="${palette.accent}" stroke-width="2.6"/>`);
        decorLayers.push(`<rect x="20" y="20" width="${width - 40}" height="${height - 40}" rx="5" fill="none" stroke="${palette.primary}" stroke-width="1.5" stroke-opacity="0.78"/>`);
        decorLayers.push(`<rect x="25" y="25" width="${width - 50}" height="${height - 50}" rx="4" fill="none" stroke="${palette.accent}" stroke-width="0.9" stroke-opacity="0.72"/>`);
        decorLayers.push(buildCornerFretworkSvg(width, height, palette.primary, 25));
    } else {
        decorLayers.push(`<rect x="14" y="14" width="${width - 28}" height="${height - 28}" rx="10" fill="none" stroke="${palette.accent}" stroke-width="2.4"/>`);
        decorLayers.push(`<rect x="21" y="21" width="${width - 42}" height="${height - 42}" rx="6" fill="none" stroke="${palette.primary}" stroke-width="1" stroke-opacity="0.45"/>`);
        decorLayers.push(buildCornerFretworkSvg(width, height, palette.accent, 21));
    }

    // 5b. Mặt Trống Đồng Đông Sơn chìm ĐỒNG TÂM với Quạt (cắt gọn trong khung viền trong)
    if (heritageArt && assets.trongDong) {
        const drumSize = Math.round(Math.min(width * 0.72, Math.max(effectiveOuterR * 1.9, 640)));
        const drumX = Math.round(cx - drumSize / 2);
        const drumY = Math.round((isFull ? cy : (cy - effectiveOuterR * 0.28)) - drumSize / 2);
        decorLayers.push(`<g clip-path="url(#mhFanInnerClip)"><image href="${svgEsc(assets.trongDong)}" x="${drumX}" y="${drumY}" width="${drumSize}" height="${drumSize}" opacity="0.15" preserveAspectRatio="xMidYMid meet"/></g>`);
    }

    // 5c. Đầm Hoa Sen Hồng 2 góc đáy đối xứng
    if (heritageArt && assets.lotus) {
        const lotusS = isFull ? 176 : (isWide ? 168 : 156);
        const lotusY = height - 34 - lotusS;
        decorLayers.push(`<image href="${svgEsc(assets.lotus)}" x="30" y="${lotusY}" width="${lotusS}" height="${lotusS}" opacity="0.9" preserveAspectRatio="xMidYMax meet"/>`);
        decorLayers.push(`<g transform="translate(${width - 30}, ${lotusY}) scale(-1, 1)"><image href="${svgEsc(assets.lotus)}" x="0" y="0" width="${lotusS}" height="${lotusS}" opacity="0.9" preserveAspectRatio="xMidYMax meet"/></g>`);
    }

    // 5d. Đỉnh Phả Đồ: Cuốn Thư Đỏ Son + Song Long Chầu (Bản Hoàng Gia) hoặc Hoành Phi cổ điển
    const motto = (settings.scroll_motto || 'ẨM THỦY TƯ NGUYÊN').trim();
    const titleText = (state.title || 'Phả Đồ Quạt Tròn').trim();
    const hallText = (state.ancestral_hall || '').trim();
    const fanSubtitle = `Phả Đồ Quạt ${spanMode}° • Gốc: ${root.name} (Đời ${root.generation || 1}) • ${includedCount} thành viên • ${totalRings + 1} thế hệ`;

    if (hasTopCrown) {
        const scrollW = Math.min(480, Math.round(width * 0.36));
        const scrollH = Math.round(scrollW * (415 / 782));
        const scrollX = Math.round(cx - scrollW / 2);
        const scrollY = 24;

        if (assets.dragon) {
            const drW = Math.min(232, Math.round((width - scrollW - 190) / 2));
            if (drW >= 130) {
                const drH = Math.round(drW * (286 / 525));
                const drY = Math.round(scrollY + scrollH * 0.24);
                const leftDrX = scrollX - drW + 10;
                const rightDrAnchorX = scrollX + scrollW - 10 + drW;
                decorLayers.push(`<image href="${svgEsc(assets.dragon)}" x="${leftDrX}" y="${drY}" width="${drW}" height="${drH}" preserveAspectRatio="xMidYMid meet"/>`);
                decorLayers.push(`<g transform="translate(${rightDrAnchorX}, ${drY}) scale(-1, 1)"><image href="${svgEsc(assets.dragon)}" x="0" y="0" width="${drW}" height="${drH}" preserveAspectRatio="xMidYMid meet"/></g>`);
            }
        }

        decorLayers.push(`<image href="${svgEsc(assets.cuonThu)}" x="${scrollX}" y="${scrollY}" width="${scrollW}" height="${scrollH}" preserveAspectRatio="xMidYMid meet"/>`);

        const innerCenterY = scrollY + Math.round(scrollH * 0.52);
        const titleUpper = titleText.toUpperCase();
        const titleFontSize = titleUpper.length > 26 ? 17.5 : (titleUpper.length > 20 ? 20 : 22.5);
        decorLayers.push(`
            <g filter="url(#mhFanTitleGlow)">
                <text x="${cx}" y="${innerCenterY - 22}" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="11.5" letter-spacing="2.2" fill="#FCE7A4">${svgEsc(motto)}</text>
                <text x="${cx}" y="${innerCenterY + 5}" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="${titleFontSize}" fill="#FFE89C">${svgEsc(truncateText(titleUpper, 34))}</text>
                ${hallText ? `<text x="${cx}" y="${innerCenterY + 26}" text-anchor="middle" font-family="${SVG_SANS}" font-weight="600" font-size="9.8" fill="#F9E5BA">${svgEsc(truncateText(hallText, 42))}</text>` : ''}
            </g>
        `);
        decorLayers.push(`<text x="${cx}" y="${scrollY + scrollH + 14}" text-anchor="middle" font-family="${SVG_SERIF}" font-style="italic" font-size="12.5" fill="${palette.muted}">${svgEsc(fanSubtitle)}</text>`);
    } else {
        const plaqueW = Math.min(360, width - 300);
        const plaqueX = Math.round(cx - plaqueW / 2);
        if (showScroll) {
            decorLayers.push(`
                <g>
                    <rect x="${plaqueX}" y="32" width="${plaqueW}" height="34" rx="17" fill="url(#mhFanPlaqueGrad)" stroke="${palette.accent}" stroke-width="1.6"/>
                    <text x="${cx}" y="54" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="14.5" letter-spacing="2.8" fill="${palette.plaqueText}">${svgEsc(motto)}</text>
                </g>
            `);
        }
        decorLayers.push(`<text x="${cx}" y="102" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="31" fill="${palette.primary}">${svgEsc(titleText)}</text>`);
        decorLayers.push(`<text x="${cx}" y="125" text-anchor="middle" font-family="${SVG_SANS}" font-size="12.5" fill="${palette.muted}">${svgEsc(fanSubtitle)}</text>`);
        decorLayers.push(`<line x1="${cx - 160}" y1="139" x2="${cx + 160}" y2="139" stroke="${palette.accent}" stroke-width="1.2"/>`);
        decorLayers.push(`<circle cx="${cx}" cy="139" r="3" fill="${palette.primary}"/>`);
    }

    // 5e. Liễn Câu Đối Lụa Đỏ Trục Gỗ Vàng 2 bên cánh quạt
    if (heritageArt && showCouplets && (settings.couplet_left || settings.couplet_right)) {
        const renderFanCouplet = (xPos, text) => {
            if (!text) return;
            const words = String(text).trim().split(/\s+/);
            const bandTop = isFull ? 320 : 256;
            const maxBandH = (height - 210) - bandTop;
            const bandH = Math.min(Math.max(250, maxBandH), Math.max(250, words.length * 36 + 52));
            const step = (bandH - 46) / Math.max(1, words.length);
            const rw = 50;
            let inner = '';
            inner += `<rect x="${xPos - 7}" y="${bandTop - 8}" width="${rw + 14}" height="11" rx="5.5" fill="url(#mhFanGoldRoller)" stroke="#6B440D" stroke-width="1"/>`;
            inner += `<rect x="${xPos - 7}" y="${bandTop + bandH - 3}" width="${rw + 14}" height="11" rx="5.5" fill="url(#mhFanGoldRoller)" stroke="#6B440D" stroke-width="1"/>`;
            inner += `<rect x="${xPos}" y="${bandTop}" width="${rw}" height="${bandH}" rx="3" fill="url(#mhFanCoupletSilk)" stroke="#E4BC62" stroke-width="1.8"/>`;
            inner += `<rect x="${xPos + 4}" y="${bandTop + 5}" width="${rw - 8}" height="${bandH - 10}" rx="2" fill="none" stroke="#F4D582" stroke-width="0.8" stroke-opacity="0.72"/>`;
            words.forEach((w, idx) => {
                const ty = Math.round(bandTop + 34 + idx * step);
                inner += `<text x="${xPos + rw / 2}" y="${ty}" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="13.8" fill="#FFE699">${svgEsc(w)}</text>`;
            });
            decorLayers.push(`<g filter="url(#mhFanShadow)">${inner}</g>`);
        };
        renderFanCouplet(44, settings.couplet_left);
        renderFanCouplet(width - 94, settings.couplet_right);
    }

    // 5f. Dấu Triện Son Đỏ truyền thống
    if (showSeal) {
        decorLayers.push(`
            <g transform="translate(${width - 98}, 38)">
                <rect x="0" y="0" width="54" height="54" rx="6" fill="#FFFDF8" fill-opacity="0.88" stroke="${palette.seal}" stroke-width="2.4"/>
                <rect x="4" y="4" width="46" height="46" rx="3" fill="${palette.seal}" fill-opacity="0.08" stroke="${palette.seal}" stroke-width="0.95"/>
                <text x="27" y="23" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="12.5" fill="${palette.seal}">GIA</text>
                <text x="27" y="41" text-anchor="middle" font-family="${SVG_SERIF}" font-weight="700" font-size="12.5" fill="${palette.seal}">PHẢ</text>
            </g>
        `);
    }

    return `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}">
        <defs>${defs.join('')}</defs>
        <rect width="${width}" height="${height}" fill="url(#mhFanBgGrad)"/>
        ${decorLayers.join('\n')}

        <g filter="url(#mhFanShadow)">
            ${backdropParts.join('\n')}
            ${slices.join('\n')}
            ${genRimLabels.join('\n')}
            <g class="mayhen_ft_fan_slice" data-fan-member-id="${svgEsc(root.id)}" style="cursor:pointer;">
                ${centerMedallion}
            </g>
        </g>

        <text x="${cx}" y="${height - 34}" text-anchor="middle" font-family="${SVG_SANS}" font-size="11.5" fill="${palette.muted}">Bấm trực tiếp vào từng nan quạt để xem hoặc sửa hồ sơ • Gia Phả Mây Hẹn (mayhen.vn)</text>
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
        img.onload = async () => {
            try {
                if (typeof img.decode === 'function') {
                    await img.decode().catch(() => {});
                }
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(rawW * scale);
                canvas.height = Math.round(rawH * scale);
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FDF7E8';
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

            const avatarHtml = m.avatar_url
                ? `<img class="book_member_avatar" src="${escapeHtml(m.avatar_url)}" alt="${escapeHtml(m.name)}">`
                : '';

            return `
            <div class="book_member_card">
                <div class="book_member_top">
                    <div class="book_member_title">
                        ${avatarHtml}
                        <strong>${escapeHtml(m.name)}</strong>
                        ${m.title_role && TITLE_ROLE_LABELS[m.title_role] ? `<span class="badge">${escapeHtml(TITLE_ROLE_LABELS[m.title_role])}</span>` : ''}
                        ${m.clan_branch ? `<span class="badge_branch">${escapeHtml(m.clan_branch)}</span>` : ''}
                        ${m.child_relation === 'nuoi' ? `<span class="badge_soft">Con nuôi</span>` : ''}
                        ${m.child_relation === 'rieng' ? `<span class="badge_soft">Con riêng</span>` : ''}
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
        <section id="book-gen-${g}" class="book_gen_block">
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

    const tocRowsHtml = sortedGens.map((g) => `
        <li>
            <a href="#book-gen-${g}">${escapeHtml(getClassicalGenLabel(g))}</a>
            <span>${byGen.get(g).length} thành viên</span>
        </li>
    `).join('');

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
    body { margin: 0; background: #2D090B; font-family: 'MayhenV3EditorialSerif', 'Times New Roman', 'Noto Serif', serif; color: #1F1D1A; line-height: 1.55; }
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
    .cover_kicker_callig { font-family: 'MayhenV3Calligraphy', 'MayhenV3Pattaya', 'Times New Roman', serif; font-size: 46px; color: #E8C56B; margin: 16px 0 4px; font-weight: 400; text-shadow: 0 3px 16px rgba(0,0,0,0.55); line-height: 1.25; }
    .cover_title { font-family: 'MayhenV3EditorialSerif', 'Times New Roman', 'Noto Serif', serif; font-size: 36px; color: #FCEBC3; margin: 6px 0 12px; line-height: 1.25; letter-spacing: 0.04em; text-shadow: 0 2px 12px rgba(0,0,0,0.45); }
    .cover_couplets { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 26px auto; max-width: 620px; }
    .cover_couplet_box { padding: 14px 16px; border: 1.2px solid rgba(217,179,92,0.85); background: rgba(45,6,8,0.72); color: #F4DA92; font-weight: 700; font-size: 15px; border-radius: 6px; }
    .cover_seal { width: 68px; height: 68px; margin: 18px auto 0; border: 2.5px solid #E5B95B; background: rgba(145,20,28,0.85); border-radius: 6px; display: flex; align-items: center; justify-content: center; color: #FBE4A4; font-weight: 700; font-size: 14px; line-height: 1.2; box-shadow: 0 4px 14px rgba(0,0,0,0.35); }
    .book_page { background: #FDF9F0; padding: 34px 36px; margin-top: 18px; border: 2px solid #D9B35C; }
    .book_h2 { font-family: 'MayhenV3Calligraphy', 'MayhenV3Pattaya', 'Times New Roman', serif; font-size: 30px; font-weight: 400; color: #6E1018; border-bottom: 1.5px solid #CFA860; padding-bottom: 6px; margin: 0 0 14px; }
    .book_gen_block { margin-top: 20px; }
    .book_gen_block h3 { font-size: 17px; color: #FCEBC3; background: linear-gradient(90deg, #5A0D12 0%, #7C1520 100%); border-left: 4px solid #D9B35C; padding: 7px 14px; margin: 0 0 10px; border-radius: 4px; }
    .book_gen_block h3 span { font-size: 12.5px; color: #EBD29D; font-weight: 400; }
    .book_member_card { border: 1px solid #DFCCA8; border-radius: 8px; background: #FFFDF8; padding: 11px 14px; margin-bottom: 9px; page-break-inside: avoid; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; font-size: 12.5px; }
    .book_member_top { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; flex-wrap: wrap; border-bottom: 1px dashed #E5D4B3; padding-bottom: 5px; margin-bottom: 6px; }
    .book_member_title { display: flex; align-items: center; flex-wrap: wrap; gap: 4px; }
    .book_member_avatar { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 1.5px solid #CFA860; margin-right: 4px; flex-shrink: 0; }
    .book_member_title strong { font-size: 14.5px; color: #1F1D1A; }
    .book_toc_list { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; font-size: 13px; }
    .book_toc_list li { display: flex; justify-content: space-between; border-bottom: 1px dotted #D5C19B; padding: 5px 0; }
    .book_toc_list a { color: #5A0D12; font-weight: 700; text-decoration: none; }
    .print_controls { display: flex; align-items: center; gap: 14px; }
    .print_toggle { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; color: #F5E6C8; cursor: pointer; }
    body.is-break-per-gen .book_gen_block:not(:first-of-type) { page-break-before: always; break-before: page; }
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
        <div class="print_controls">
            <label class="print_toggle">
                <input type="checkbox" id="bookBreakPerGenToggle" checked onchange="document.body.classList.toggle('is-break-per-gen', this.checked)">
                Ngắt trang riêng cho từng đời
            </label>
            <button type="button" class="print_btn" onclick="window.print()">🖨 In Sách / Lưu PDF A4</button>
        </div>
    </div>
    <script>document.body.classList.add('is-break-per-gen');</script>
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
            <h2 class="book_h2" style="margin-top:26px;">Mục Lục Phả Hệ Theo Từng Đời</h2>
            <ul class="book_toc_list">${tocRowsHtml}</ul>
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

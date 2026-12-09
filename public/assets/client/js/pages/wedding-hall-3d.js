/**
 * Mây Hẹn — Interactive 3D Banquet Hall & Spatial Seating Engine
 * Pure Vanilla ES Module (Zero external libraries, Event-driven rendering = 0% idle CPU, DPR <= 2).
 */

export const HALL_THEME_PALETTES = {
    royal_champagne: {
        name: 'Hoàng Gia Champagne & Ivory',
        bgTop: '#1E1916',
        bgBottom: '#2F2620',
        floorFill: '#FBF7EF',
        floorBorder: '#D5B88B',
        floorGrid: 'rgba(197, 168, 128, 0.17)',
        stageTop: '#EFE3CE',
        stageSide: '#C7AB7E',
        backdrop: '#2C221C',
        backdropFrame: '#D8B989',
        backdropText: '#F8EAD0',
        aisleFill: '#F2E5CE',
        aisleBorder: '#C5A880',
        archColor: '#E8D5B5',
        floralAccent: '#F5DFC2',
    },
    crimson_tradition: {
        name: 'Đỏ Son Hỷ Sự Truyền Thống',
        bgTop: '#231114',
        bgBottom: '#381A1F',
        floorFill: '#FCF5EC',
        floorBorder: '#C89B5E',
        floorGrid: 'rgba(165, 42, 56, 0.11)',
        stageTop: '#962234',
        stageSide: '#6D1523',
        backdrop: '#781626',
        backdropFrame: '#E3BE7A',
        backdropText: '#FCE9C5',
        aisleFill: '#A52438',
        aisleBorder: '#E2BC76',
        archColor: '#B8293F',
        floralAccent: '#FAD8D6',
    },
    garden_sage: {
        name: 'Sân Vườn Sage Green & Gỗ Ấm',
        bgTop: '#18221D',
        bgBottom: '#25352D',
        floorFill: '#F6F7F2',
        floorBorder: '#9BB09D',
        floorGrid: 'rgba(96, 128, 104, 0.14)',
        stageTop: '#E5ECE4',
        stageSide: '#98AD9A',
        backdrop: '#273B30',
        backdropFrame: '#C8B287',
        backdropText: '#F4F7F0',
        aisleFill: '#DCE6DC',
        aisleBorder: '#8CA48E',
        archColor: '#88A68B',
        floralAccent: '#FFFFFF',
    },
    minimal_pearl: {
        name: 'Tối Giản Ngọc Trai Hiện Đại',
        bgTop: '#1A1C20',
        bgBottom: '#2A2E35',
        floorFill: '#FAFAFA',
        floorBorder: '#CFCFD6',
        floorGrid: 'rgba(130, 136, 148, 0.13)',
        stageTop: '#ECEEF2',
        stageSide: '#BFC4CE',
        backdrop: '#23272F',
        backdropFrame: '#D6C3A5',
        backdropText: '#FFFFFF',
        aisleFill: '#EFEFF3',
        aisleBorder: '#C5B49A',
        archColor: '#DCDFE6',
        floralAccent: '#F7F3EB',
    },
};

export const TABLE_GROUP_COLORS = {
    vip: { label: 'VIP Hai Họ', cloth: '#F4E5CA', side: '#C5A880', badge: '#7C5B2B' },
    groom_family: { label: 'Nhà Trai', cloth: '#E2ECF7', side: '#4A6FA5', badge: '#264773' },
    bride_family: { label: 'Nhà Gái', cloth: '#F9E4E6', side: '#C97A7E', badge: '#8C3843' },
    friends: { label: 'Bạn Bè', cloth: '#E2F1EA', side: '#4E8A6E', badge: '#225941' },
    colleagues: { label: 'Đồng Nghiệp', cloth: '#F7ECDC', side: '#C08A4B', badge: '#7D4E1D' },
    reserve: { label: 'Bàn Dự Phòng', cloth: '#ECEAE6', side: '#9A938B', badge: '#5A534C' },
};

function extractSeatCount(entry) {
    const m = String(entry || '').trim().match(/\((\d+)\s*(?:khách|ghế|người)\)\s*$/i);
    return m ? Math.max(1, Number(m[1])) : 1;
}

export function countTableSeats(guests) {
    if (!Array.isArray(guests)) return 0;
    return guests.reduce((acc, g) => acc + extractSeatCount(g), 0);
}

export class MayhenHall3DEngine {
    constructor(canvas, options = {}) {
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this.plan = options.plan || { room_width: 960, room_height: 620, tables: [] };
        this.coupleTitle = options.coupleTitle || 'Lễ Thành Hôn';
        this.onSelectTable = typeof options.onSelectTable === 'function' ? options.onSelectTable : null;

        this.yaw = options.yaw ?? -0.42; // radians (~ -24 deg)
        this.pitch = options.pitch ?? 0.76; // radians (~ 43.5 deg)
        this.zoom = options.zoom ?? 1.0;
        this.panX = 0;
        this.panY = 0;

        this.selectedTableIndex = options.selectedTableIndex ?? -1;
        this.hoveredTableIndex = -1;
        this.searchQuery = '';
        this.matchedTableIndices = new Set();

        this.autoRotate = false;
        this.rafId = null;
        this.projectedTables = [];
        this.isVisible = true;

        this._bindEvents();
        this.resize();
    }

    setPlan(plan, coupleTitle) {
        if (plan && typeof plan === 'object') {
            this.plan = plan;
        }
        if (coupleTitle) {
            this.coupleTitle = coupleTitle;
        }
        this._recomputeSearchMatches();
        this.requestRender();
    }

    setTheme(themeKey) {
        if (!HALL_THEME_PALETTES[themeKey]) return;
        this.plan.theme = themeKey;
        this.requestRender();
    }

    setSelectedTable(idx) {
        this.selectedTableIndex = idx;
        this.requestRender();
    }

    setSearchQuery(query) {
        this.searchQuery = String(query || '').trim().toLowerCase();
        const firstMatch = this._recomputeSearchMatches();
        if (firstMatch >= 0) {
            this.selectedTableIndex = firstMatch;
        }
        this.requestRender();
        return Array.from(this.matchedTableIndices);
    }

    setCameraPreset(preset) {
        this.stopAutoRotate();
        this.panX = 0;
        this.panY = 0;

        if (preset === 'top') {
            this.yaw = 0;
            this.pitch = 1.42;
            this.zoom = 0.98;
        } else if (preset === 'aisle') {
            this.yaw = 0;
            this.pitch = 0.42;
            this.zoom = 1.14;
        } else if (preset === 'stage') {
            this.yaw = Math.PI;
            this.pitch = 0.56;
            this.zoom = 1.04;
        } else if (preset === 'auto') {
            this.pitch = 0.72;
            this.zoom = 0.98;
            this.startAutoRotate();
            return;
        } else {
            this.yaw = -0.42;
            this.pitch = 0.76;
            this.zoom = 1.0;
        }
        this.requestRender();
    }

    startAutoRotate() {
        if (this.autoRotate) return;
        this.autoRotate = true;
        const tick = () => {
            if (!this.autoRotate) return;
            if (this.isVisible && !document.hidden) {
                this.yaw += 0.0065;
                this.render();
            }
            this.rafId = window.requestAnimationFrame(tick);
        };
        this.rafId = window.requestAnimationFrame(tick);
    }

    stopAutoRotate() {
        this.autoRotate = false;
        if (this.rafId) {
            window.cancelAnimationFrame(this.rafId);
            this.rafId = null;
        }
    }

    resize() {
        if (!this.canvas) return;
        const rect = this.canvas.parentElement?.getBoundingClientRect() || this.canvas.getBoundingClientRect();
        const width = Math.max(300, Math.floor(rect.width || 800));
        const height = Math.max(310, Math.min(470, Math.floor(width * 0.47)));
        const dpr = Math.min(2, window.devicePixelRatio || 1);

        this.displayWidth = width;
        this.displayHeight = height;
        this.dpr = dpr;

        this.canvas.width = Math.floor(width * dpr);
        this.canvas.height = Math.floor(height * dpr);
        this.canvas.style.width = width + 'px';
        this.canvas.style.height = height + 'px';

        this.requestRender();
    }

    requestRender() {
        if (this.autoRotate) return;
        if (this._pendingFrame) return;
        this._pendingFrame = true;
        window.requestAnimationFrame(() => {
            this._pendingFrame = false;
            this.render();
        });
    }

    exportPng(filename = 'phoi-canh-sanh-cuoi-3d-mayhen.png') {
        this.render(true);
        const link = document.createElement('a');
        link.download = filename;
        link.href = this.canvas.toDataURL('image/png');
        link.click();
        this.requestRender();
    }

    _recomputeSearchMatches() {
        this.matchedTableIndices.clear();
        let first = -1;
        if (!this.searchQuery) return -1;

        const tables = Array.isArray(this.plan.tables) ? this.plan.tables : [];
        tables.forEach((t, idx) => {
            const labelMatch = String(t.label || '').toLowerCase().includes(this.searchQuery);
            const guestMatch = Array.isArray(t.guests) && t.guests.some((g) => String(g || '').toLowerCase().includes(this.searchQuery));
            if (labelMatch || guestMatch) {
                this.matchedTableIndices.add(idx);
                if (first < 0) first = idx;
            }
        });
        return first;
    }

    _project(wx, wy, wz = 0) {
        const roomW = Number(this.plan.room_width) || 960;
        const roomH = Number(this.plan.room_height) || 620;
        const cx = wx - roomW / 2;
        const cy = wy - roomH / 2;

        const cosY = Math.cos(this.yaw);
        const sinY = Math.sin(this.yaw);
        const rx = cx * cosY - cy * sinY;
        const ry = cx * sinY + cy * cosY;

        const sinP = Math.sin(this.pitch);
        const cosP = Math.cos(this.pitch);

        const camDepth = -ry * cosP - wz * sinP;
        const fov = 1200;
        const baseScale = (Math.min(this.displayWidth, this.displayHeight * 1.62) / Math.max(roomW, roomH * 1.15)) * 1.02 * this.zoom;
        const perspective = fov / Math.max(360, fov + camDepth * 0.46);
        const s = baseScale * perspective;

        const screenX = this.displayWidth / 2 + this.panX + rx * s;
        const screenY = this.displayHeight * 0.55 + this.panY + (ry * sinP - wz * cosP) * s;

        return { x: screenX, y: screenY, depth: camDepth, scale: s };
    }

    _drawPoly(pts, fill, stroke, lineWidth = 1) {
        const ctx = this.ctx;
        if (pts.length < 3) return;
        ctx.beginPath();
        ctx.moveTo(pts[0].x, pts[0].y);
        for (let i = 1; i < pts.length; i++) {
            ctx.lineTo(pts[i].x, pts[i].y);
        }
        ctx.closePath();
        if (fill) {
            ctx.fillStyle = fill;
            ctx.fill();
        }
        if (stroke) {
            ctx.strokeStyle = stroke;
            ctx.lineWidth = lineWidth;
            ctx.stroke();
        }
    }

    _drawExtrudedBox(x, y, w, h, zBottom, zTop, topColor, sideColor, borderColor) {
        const b = [
            this._project(x, y, zBottom),
            this._project(x + w, y, zBottom),
            this._project(x + w, y + h, zBottom),
            this._project(x, y + h, zBottom),
        ];
        const t = [
            this._project(x, y, zTop),
            this._project(x + w, y, zTop),
            this._project(x + w, y + h, zTop),
            this._project(x, y + h, zTop),
        ];

        const faces = [
            { idx: [0, 1], depth: (b[0].depth + b[1].depth) / 2 },
            { idx: [1, 2], depth: (b[1].depth + b[2].depth) / 2 },
            { idx: [2, 3], depth: (b[2].depth + b[3].depth) / 2 },
            { idx: [3, 0], depth: (b[3].depth + b[0].depth) / 2 },
        ].sort((a, c) => c.depth - a.depth);

        faces.forEach((f) => {
            const [i, j] = f.idx;
            this._drawPoly([b[i], b[j], t[j], t[i]], sideColor, borderColor, 0.8);
        });

        this._drawPoly(t, topColor, borderColor, 1.1);
        return t;
    }

    _drawCylinder(cx, cy, radius, zBottom, zTop, topFill, sideFill, strokeColor, segments = 22) {
        const topPts = [];
        const botPts = [];
        for (let i = 0; i < segments; i++) {
            const ang = (i / segments) * Math.PI * 2;
            const px = cx + Math.cos(ang) * radius;
            const py = cy + Math.sin(ang) * radius;
            topPts.push(this._project(px, py, zTop));
            botPts.push(this._project(px, py, zBottom));
        }

        const quads = [];
        for (let i = 0; i < segments; i++) {
            const next = (i + 1) % segments;
            quads.push({
                pts: [botPts[i], botPts[next], topPts[next], topPts[i]],
                depth: (botPts[i].depth + botPts[next].depth) / 2,
            });
        }
        quads.sort((a, b) => b.depth - a.depth);
        quads.forEach((q) => this._drawPoly(q.pts, sideFill, null));

        this._drawPoly(topPts, topFill, strokeColor, 1.2);
        return this._project(cx, cy, zTop);
    }

    render(forExport = false) {
        const ctx = this.ctx;
        if (!ctx) return;

        const themeKey = this.plan.theme && HALL_THEME_PALETTES[this.plan.theme] ? this.plan.theme : 'royal_champagne';
        const palette = HALL_THEME_PALETTES[themeKey];
        const roomW = Number(this.plan.room_width) || 960;
        const roomH = Number(this.plan.room_height) || 620;

        ctx.save();
        ctx.scale(this.dpr, this.dpr);

        // 1. Ambient Luxury Backdrop
        const bgGrad = ctx.createLinearGradient(0, 0, 0, this.displayHeight);
        bgGrad.addColorStop(0, palette.bgTop);
        bgGrad.addColorStop(1, palette.bgBottom);
        ctx.fillStyle = bgGrad;
        ctx.fillRect(0, 0, this.displayWidth, this.displayHeight);

        // Soft warm chandelier glow
        const glow = ctx.createRadialGradient(
            this.displayWidth * 0.5,
            this.displayHeight * 0.25,
            20,
            this.displayWidth * 0.5,
            this.displayHeight * 0.4,
            this.displayWidth * 0.6
        );
        glow.addColorStop(0, 'rgba(235, 208, 162, 0.16)');
        glow.addColorStop(1, 'rgba(0, 0, 0, 0)');
        ctx.fillStyle = glow;
        ctx.fillRect(0, 0, this.displayWidth, this.displayHeight);

        // 2. Banquet Hall Floor Slab + Marble Tiles
        this._drawExtrudedBox(0, 0, roomW, roomH, -10, 0, palette.floorFill, palette.floorBorder, palette.floorBorder);

        ctx.strokeStyle = palette.floorGrid;
        ctx.lineWidth = 0.8;
        for (let gx = 80; gx < roomW; gx += 80) {
            const p1 = this._project(gx, 0, 0.2);
            const p2 = this._project(gx, roomH, 0.2);
            ctx.beginPath();
            ctx.moveTo(p1.x, p1.y);
            ctx.lineTo(p2.x, p2.y);
            ctx.stroke();
        }
        for (let gy = 80; gy < roomH; gy += 80) {
            const p1 = this._project(0, gy, 0.2);
            const p2 = this._project(roomW, gy, 0.2);
            ctx.beginPath();
            ctx.moveTo(p1.x, p1.y);
            ctx.lineTo(p2.x, p2.y);
            ctx.stroke();
        }

        // 3. Center Wedding Aisle Carpet
        const aisle = this.plan.aisle || { x: roomW / 2 - 36, y: 94, width: 72, height: roomH - 170 };
        this._drawExtrudedBox(aisle.x, aisle.y, aisle.width, aisle.height, 0, 2, palette.aisleFill, palette.aisleBorder, palette.aisleBorder);

        // 4. Collect All 3D Volumetric Drawables & Depth-Sort (Painter's Algorithm)
        const drawables = [];

        // 4a. Stage + Backdrop LED Wall + Cake Tower
        const stage = this.plan.stage || { x: (roomW - 360) / 2, y: 20, width: 360, height: 72, label: 'Sân Khấu Lễ Thành Hôn' };
        const stageCenter = this._project(stage.x + stage.width / 2, stage.y + stage.height / 2, 12);
        drawables.push({
            depth: stageCenter.depth,
            draw: () => {
                this._drawExtrudedBox(stage.x, stage.y, stage.width, stage.height, 0, 18, palette.stageTop, palette.stageSide, palette.backdropFrame);
                // Front steps
                this._drawExtrudedBox(stage.x + stage.width * 0.34, stage.y + stage.height, stage.width * 0.32, 12, 0, 9, palette.stageTop, palette.stageSide, palette.backdropFrame);
                // LED Backdrop screen
                this._drawExtrudedBox(stage.x + 26, stage.y + 4, stage.width - 52, 10, 18, 92, palette.backdropFrame, palette.backdrop, palette.backdropFrame);

                // Couple Monogram Label on LED Backdrop
                const ledCenter = this._project(stage.x + stage.width / 2, stage.y + 10, 56);
                ctx.save();
                ctx.font = '600 ' + Math.max(10, Math.round(13 * ledCenter.scale)) + 'px "Playfair Display", "Times New Roman", serif';
                ctx.fillStyle = palette.backdropText;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(stage.label || 'LỄ THÀNH HÔN', ledCenter.x, ledCenter.y - 6 * ledCenter.scale);
                ctx.font = '500 ' + Math.max(8, Math.round(10 * ledCenter.scale)) + 'px Inter, sans-serif';
                ctx.fillText(this.coupleTitle, ledCenter.x, ledCenter.y + 9 * ledCenter.scale);
                ctx.restore();

                // 3-Tier Wedding Cake & Champagne Tower on Stage
                this._drawCylinder(stage.x + 68, stage.y + 44, 12, 18, 30, '#FFFDF9', '#E6D5B8', '#C5A880', 14);
                this._drawCylinder(stage.x + 68, stage.y + 44, 8, 30, 40, '#FFFDF9', '#E6D5B8', '#C5A880', 12);
                this._drawCylinder(stage.x + stage.width - 68, stage.y + 44, 11, 18, 32, '#FAF3E3', '#D4B483', '#C5A880', 14);
            },
        });

        // 4b. 6 Glowing Floral Aisle Pedestals
        [155, 295, 435].forEach((py) => {
            if (py > roomH - 100) return;
            [aisle.x - 12, aisle.x + aisle.width + 12].forEach((px) => {
                const p = this._project(px, py, 16);
                drawables.push({
                    depth: p.depth,
                    draw: () => {
                        this._drawExtrudedBox(px - 5, py - 5, 10, 10, 0, 26, '#FFFDF9', '#D9C3A3', '#C5A880');
                        const top = this._project(px, py, 31);
                        ctx.beginPath();
                        ctx.arc(top.x, top.y, Math.max(3.5, 7 * top.scale), 0, Math.PI * 2);
                        ctx.fillStyle = palette.floralAccent;
                        ctx.fill();
                        ctx.strokeStyle = '#C5A880';
                        ctx.lineWidth = 1;
                        ctx.stroke();
                    },
                });
            });
        });

        // 4c. Entrance Floral Arch
        const arch = this.plan.arch || { x: roomW / 2 - 55, y: roomH - 76, width: 110, height: 36, label: 'Cổng Hoa', visible: true };
        if (arch.visible !== false) {
            const archAnchor = this._project(arch.x + arch.width / 2, arch.y + 16, 40);
            drawables.push({
                depth: archAnchor.depth,
                draw: () => {
                    this._drawExtrudedBox(arch.x, arch.y, 14, 16, 0, 74, palette.archColor, palette.stageSide, palette.backdropFrame);
                    this._drawExtrudedBox(arch.x + arch.width - 14, arch.y, 14, 16, 0, 74, palette.archColor, palette.stageSide, palette.backdropFrame);
                    this._drawExtrudedBox(arch.x - 4, arch.y - 2, arch.width + 8, 20, 68, 82, palette.floralAccent, palette.archColor, palette.backdropFrame);
                    this._drawZoneTag(arch.x + arch.width / 2, arch.y + 10, 90, arch.label || 'Cổng Hoa');
                },
            });
        }

        // 4d. Reception & Gift Money Desk
        const rec = this.plan.reception || { x: 88, y: roomH - 76, width: 185, height: 40, label: 'Bàn Lễ Tân & Tiền Mừng', visible: true };
        if (rec.visible !== false) {
            const recAnchor = this._project(rec.x + rec.width / 2, rec.y + rec.height / 2, 14);
            drawables.push({
                depth: recAnchor.depth,
                draw: () => {
                    this._drawExtrudedBox(rec.x, rec.y, rec.width, rec.height, 0, 22, '#FFFDF8', '#D6BE98', '#B89768');
                    // Golden Wedding Gift Money Box
                    this._drawExtrudedBox(rec.x + 24, rec.y + 10, 26, 20, 22, 36, '#E5C17B', '#B88D3D', '#7C5B2B');
                    this._drawZoneTag(rec.x + rec.width / 2, rec.y + rec.height / 2, 46, rec.label || 'Bàn Lễ Tân');
                },
            });
        }

        // 4e. Photobooth Backdrop
        const booth = this.plan.photobooth || { x: roomW - 273, y: roomH - 76, width: 185, height: 40, label: 'Backdrop Chụp Ảnh', visible: true };
        if (booth.visible !== false) {
            const boothAnchor = this._project(booth.x + booth.width / 2, booth.y + booth.height / 2, 30);
            drawables.push({
                depth: boothAnchor.depth,
                draw: () => {
                    this._drawExtrudedBox(booth.x, booth.y, booth.width, booth.height, 0, 3, palette.aisleFill, palette.aisleBorder, palette.aisleBorder);
                    this._drawExtrudedBox(booth.x + 12, booth.y + booth.height - 10, booth.width - 24, 10, 3, 68, palette.floralAccent, palette.stageSide, palette.backdropFrame);
                    this._drawZoneTag(booth.x + booth.width / 2, booth.y + booth.height - 5, 76, booth.label || 'Photobooth');
                },
            });
        }

        // 4f. Banquet Tables + Individual 3D Chairs
        const tables = Array.isArray(this.plan.tables) ? this.plan.tables : [];
        this.projectedTables = [];

        tables.forEach((t, idx) => {
            const tx = Number(t.x) || 200;
            const ty = Number(t.y) || 200;
            const radius = Math.max(26, Number(t.radius) || 38);
            const cap = Math.max(2, Number(t.capacity) || 10);
            const usedSeats = countTableSeats(t.guests);
            const groupKey = TABLE_GROUP_COLORS[t.group] ? t.group : (idx < 2 ? 'vip' : 'friends');
            const gPalette = TABLE_GROUP_COLORS[groupKey];

            const isSelected = idx === this.selectedTableIndex;
            const isHovered = idx === this.hoveredTableIndex;
            const isMatched = this.matchedTableIndices.has(idx);
            const isOver = usedSeats > cap;

            const centerProj = this._project(tx, ty, 12);
            this.projectedTables.push({
                idx,
                x: centerProj.x,
                y: centerProj.y,
                hitRadius: Math.max(20, radius * centerProj.scale * 1.15),
                depth: centerProj.depth,
            });

            drawables.push({
                depth: centerProj.depth,
                draw: () => {
                    // Selection / Search Halo Ring on Floor
                    if (isSelected || isMatched || isHovered) {
                        const ringColor = isMatched ? '#2D8A61' : (isSelected ? '#D4A857' : 'rgba(197, 168, 128, 0.7)');
                        this._drawCylinder(tx, ty, radius + 16, 0, 1.5, 'rgba(212, 168, 87, 0.18)', ringColor, ringColor, 24);
                    }

                    // Individual 3D Chairs around the table
                    const chairOrbit = radius + 11;
                    for (let c = 0; c < cap; c++) {
                        const ang = (c / cap) * Math.PI * 2 - Math.PI / 2;
                        const cx = tx + Math.cos(ang) * chairOrbit;
                        const cy = ty + Math.sin(ang) * chairOrbit;
                        const occupied = c < usedSeats;
                        this._drawCylinder(
                            cx,
                            cy,
                            5.2,
                            0,
                            occupied ? 12 : 8,
                            occupied ? gPalette.side : 'rgba(255,255,255,0.55)',
                            occupied ? gPalette.badge : 'rgba(180,170,158,0.45)',
                            occupied ? '#FFFDF9' : 'rgba(160,150,140,0.5)',
                            8
                        );
                    }

                    // Draped Table Cylinder
                    const topCloth = isOver ? '#FDE2E4' : gPalette.cloth;
                    const sideCloth = isOver ? '#A62639' : gPalette.side;
                    this._drawCylinder(tx, ty, radius, 0, 21, topCloth, sideCloth, '#FFFDF9', 22);

                    // Floral Centerpiece Vase
                    this._drawCylinder(tx, ty, 6.5, 21, 31, palette.floralAccent, '#C5A880', '#9C7A4A', 10);

                    // Floating Table Pill Label
                    const badgeAnchor = this._project(tx, ty, 40);
                    this._drawTableBillboard(
                        badgeAnchor.x,
                        badgeAnchor.y,
                        String(t.label || ('Bàn ' + (idx + 1))),
                        usedSeats + '/' + cap,
                        isOver ? '#9E1F32' : (isMatched ? '#1D6B48' : gPalette.badge),
                        isSelected || isMatched
                    );
                },
            });
        });

        // Sort back-to-front by camera depth
        drawables.sort((a, b) => b.depth - a.depth);
        drawables.forEach((d) => d.draw());

        // 5. Watermark / Legend Header when exporting PNG
        if (forExport) {
            this._drawExportHeader(palette);
        }

        ctx.restore();
    }

    _drawZoneTag(wx, wy, wz, text) {
        const p = this._project(wx, wy, wz);
        const ctx = this.ctx;
        ctx.save();
        ctx.font = '600 10.5px Inter, sans-serif';
        const padX = 8;
        const w = ctx.measureText(text).width + padX * 2;
        const h = 20;
        ctx.fillStyle = 'rgba(28, 24, 21, 0.82)';
        this._roundRect(p.x - w / 2, p.y - h / 2, w, h, 10);
        ctx.fill();
        ctx.strokeStyle = 'rgba(214, 185, 138, 0.65)';
        ctx.lineWidth = 1;
        ctx.stroke();
        ctx.fillStyle = '#FAF4E8';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(text, p.x, p.y);
        ctx.restore();
    }

    _drawTableBillboard(sx, sy, title, countText, accentColor, emphasized) {
        const ctx = this.ctx;
        ctx.save();
        ctx.font = (emphasized ? '700 ' : '600 ') + '11px Inter, sans-serif';
        const label = title + ' · ' + countText;
        const w = Math.max(64, ctx.measureText(label).width + 16);
        const h = 22;

        ctx.fillStyle = emphasized ? accentColor : 'rgba(255, 253, 249, 0.94)';
        this._roundRect(sx - w / 2, sy - h / 2, w, h, 11);
        ctx.fill();
        ctx.strokeStyle = accentColor;
        ctx.lineWidth = emphasized ? 2 : 1.25;
        ctx.stroke();

        ctx.fillStyle = emphasized ? '#FFFFFF' : '#1E1A17';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(label, sx, sy + 0.5);
        ctx.restore();
    }

    _drawExportHeader(palette) {
        const ctx = this.ctx;
        ctx.save();
        ctx.fillStyle = 'rgba(24, 20, 17, 0.88)';
        ctx.fillRect(0, 0, this.displayWidth, 44);
        ctx.fillStyle = '#F6E7CA';
        ctx.font = '600 14px "Playfair Display", "Times New Roman", serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText('SƠ ĐỒ PHỐI CẢNH SẢNH TIỆC 3D — ' + this.coupleTitle.toUpperCase(), 16, 22);
        ctx.font = '500 11.5px Inter, sans-serif';
        ctx.textAlign = 'right';
        ctx.fillStyle = '#D5B88B';
        ctx.fillText(palette.name + ' · mayhen.vn', this.displayWidth - 16, 22);
        ctx.restore();
    }

    _roundRect(x, y, w, h, r) {
        const ctx = this.ctx;
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
    }

    _pickTableAt(clientX, clientY) {
        const rect = this.canvas.getBoundingClientRect();
        const x = clientX - rect.left;
        const y = clientY - rect.top;

        // Check front-most tables first (smallest depth)
        const frontFirst = [...this.projectedTables].sort((a, b) => a.depth - b.depth);
        for (const item of frontFirst) {
            if (Math.hypot(x - item.x, y - item.y) <= item.hitRadius) {
                return item.idx;
            }
        }
        return -1;
    }

    _bindEvents() {
        let isDragging = false;
        let startX = 0;
        let startY = 0;
        let lastX = 0;
        let lastY = 0;
        let moved = false;
        let pinchDist = 0;

        this.canvas.addEventListener('pointerdown', (ev) => {
            isDragging = true;
            moved = false;
            startX = lastX = ev.clientX;
            startY = lastY = ev.clientY;
            this.stopAutoRotate();
            this.canvas.setPointerCapture?.(ev.pointerId);
        });

        this.canvas.addEventListener('pointermove', (ev) => {
            if (!isDragging) {
                const hit = this._pickTableAt(ev.clientX, ev.clientY);
                if (hit !== this.hoveredTableIndex) {
                    this.hoveredTableIndex = hit;
                    this.canvas.style.cursor = hit >= 0 ? 'pointer' : 'grab';
                    this.requestRender();
                }
                return;
            }

            const dx = ev.clientX - lastX;
            const dy = ev.clientY - lastY;
            if (Math.hypot(ev.clientX - startX, ev.clientY - startY) > 5) {
                moved = true;
            }
            lastX = ev.clientX;
            lastY = ev.clientY;

            this.yaw += dx * 0.0075;
            this.pitch = Math.max(0.24, Math.min(1.45, this.pitch + dy * 0.006));
            this.requestRender();
        });

        const finishPointer = (ev) => {
            if (!isDragging) return;
            isDragging = false;
            if (!moved) {
                const hit = this._pickTableAt(ev.clientX, ev.clientY);
                if (hit >= 0) {
                    this.selectedTableIndex = hit;
                    this.requestRender();
                    if (this.onSelectTable && this.plan.tables?.[hit]) {
                        this.onSelectTable(hit, this.plan.tables[hit]);
                    }
                }
            }
        };

        this.canvas.addEventListener('pointerup', finishPointer);
        this.canvas.addEventListener('pointercancel', () => {
            isDragging = false;
        });

        this.canvas.addEventListener('wheel', (ev) => {
            ev.preventDefault();
            const factor = ev.deltaY < 0 ? 1.08 : 0.92;
            this.zoom = Math.max(0.58, Math.min(2.15, this.zoom * factor));
            this.requestRender();
        }, { passive: false });

        this.canvas.addEventListener('touchstart', (ev) => {
            if (ev.touches.length === 2) {
                isDragging = false;
                pinchDist = Math.hypot(
                    ev.touches[0].clientX - ev.touches[1].clientX,
                    ev.touches[0].clientY - ev.touches[1].clientY
                );
            }
        }, { passive: true });

        this.canvas.addEventListener('touchmove', (ev) => {
            if (ev.touches.length === 2 && pinchDist > 0) {
                ev.preventDefault();
                const d = Math.hypot(
                    ev.touches[0].clientX - ev.touches[1].clientX,
                    ev.touches[0].clientY - ev.touches[1].clientY
                );
                this.zoom = Math.max(0.58, Math.min(2.15, this.zoom * (d / pinchDist)));
                pinchDist = d;
                this.requestRender();
            }
        }, { passive: false });

        let resizeTimer = null;
        window.addEventListener('resize', () => {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(() => this.resize(), 120);
        });

        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    this.isVisible = entry.isIntersecting;
                });
            }, { threshold: 0.05 });
            io.observe(this.canvas);
        }
    }
}

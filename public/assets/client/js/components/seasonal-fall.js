/**
 * Mây Hẹn — Hệ thống Hiệu ứng Rơi 4 Mùa Việt Nam Toàn Website (Vanilla ES Module)
 *
 * Đặc tính kỹ thuật & thẩm mỹ:
 * - Tự động phát hiện chính xác 4 mùa Việt Nam theo múi giờ Asia/Ho_Chi_Minh (UTC+7)
 *   và 24 Tiết khí truyền thống (Lập Xuân 04/02, Lập Hạ 05/05, Lập Thu 07/08, Lập Đông 07/11):
 *     + Xuân (04/02 – 04/05): Cánh hoa anh đào hồng phấn
 *     + Hè   (05/05 – 06/08): Lá bàng xanh nắng hạ
 *     + Thu  (07/08 – 06/11): Lá phong màu vàng thu
 *     + Đông (07/11 – 03/02): Hoa tuyết tinh thể 6 cánh
 * - Quỹ đạo rơi chéo sang phải, chậm rãi, thưa nhẹ (Quiet Luxury), không lặp tuyến tính
 *   nhờ kết hợp gió chéo, dao động đa tần số và lật 3D tự nhiên như lá rụng thật.
 * - Tối ưu tốc độ tuyệt đối: khởi chạy sau first paint (requestIdleCallback),
 *   vẽ sẵn sprite vector 2x Retina 1 lần vào Offscreen Canvas, tái sử dụng đối tượng (0 GC),
 *   tự động tạm dừng khi ẩn tab và tôn trọng prefers-reduced-motion.
 */

const VALID_SEASONS = ['spring', 'summer', 'autumn', 'winter'];
const SPRITE_BASE_SIZE = 44;

/**
 * Lấy tháng & ngày hiện tại theo đúng múi giờ Việt Nam (Asia/Ho_Chi_Minh, UTC+7).
 *
 * @param {Date} [date]
 * @returns {{ month: number, day: number }}
 */
export function getVietnamMonthDay(date = new Date()) {
    try {
        const parts = new Intl.DateTimeFormat('en-US', {
            timeZone: 'Asia/Ho_Chi_Minh',
            month: 'numeric',
            day: 'numeric',
        }).formatToParts(date);

        let month = 0;
        let day = 0;
        for (const part of parts) {
            if (part.type === 'month') month = Number.parseInt(part.value, 10);
            if (part.type === 'day') day = Number.parseInt(part.value, 10);
        }
        if (month >= 1 && month <= 12 && day >= 1 && day <= 31) {
            return { month, day };
        }
    } catch {
        // Fallback thuần toán học sang UTC+7 nếu môi trường thiếu dữ liệu ICU timeZone
    }

    const vnMs = date.getTime() + 7 * 60 * 60 * 1000;
    const vnDate = new Date(vnMs);
    return {
        month: vnDate.getUTCMonth() + 1,
        day: vnDate.getUTCDate(),
    };
}

/**
 * Phát hiện chính xác mùa hiện tại ở Việt Nam (theo Tiết Lập Xuân / Lập Hạ / Lập Thu / Lập Đông):
 * - Xuân (spring): 04/02 – 04/05 (tháng 2, 3, 4 & đầu tháng 5)
 * - Hè   (summer): 05/05 – 06/08 (tháng 5, 6, 7 & đầu tháng 8)
 * - Thu  (autumn): 07/08 – 06/11 (tháng 8, 9, 10 & đầu tháng 11)
 * - Đông (winter): 07/11 – 03/02 (tháng 11, 12, 1 & đầu tháng 2)
 *
 * @param {Date} [date]
 * @returns {'spring' | 'summer' | 'autumn' | 'winter'}
 */
export function detectVietnamSeason(date = new Date()) {
    const { month, day } = getVietnamMonthDay(date);
    const mmdd = month * 100 + day;

    if (mmdd >= 204 && mmdd <= 504) return 'spring';
    if (mmdd >= 505 && mmdd <= 806) return 'summer';
    if (mmdd >= 807 && mmdd <= 1106) return 'autumn';
    return 'winter';
}

/**
 * Đọc cấu hình xem thử mùa từ query `?season=...` (nếu có); mặc định 100% tự phát hiện theo lịch Việt Nam.
 *
 * @returns {'spring' | 'summer' | 'autumn' | 'winter'}
 */
function resolveActiveSeason() {
    try {
        const params = new URLSearchParams(window.location.search);
        const override = (params.get('season') || '').trim().toLowerCase();
        if (VALID_SEASONS.includes(override)) {
            return override;
        }
    } catch {
        // Bỏ qua nếu URLSearchParams không khả dụng
    }

    return detectVietnamSeason(new Date());
}

/**
 * Cấu hình vật lý & mật độ tinh tế cho từng mùa (thưa nhẹ, chậm rãi, rơi chéo sang phải).
 */
const SEASON_PROFILES = {
    spring: {
        label: 'Mùa Xuân — Hoa Anh Đào',
        desktopCount: 14,
        tabletCount: 10,
        mobileCount: 8,
        sizeMin: 13,
        sizeMax: 21,
        vyMin: 17,
        vyMax: 30,
        vxMin: 14,
        vxMax: 27,
        swayAmpMin: 8,
        swayAmpMax: 20,
        liftAmp: 6.5,
        spinRange: 0.55,
        tiltSpeedMin: 0.45,
        tiltSpeedMax: 1.05,
        opacityMin: 0.56,
        opacityMax: 0.86,
        tumble3D: true,
    },
    summer: {
        label: 'Mùa Hè — Lá Bàng',
        desktopCount: 11,
        tabletCount: 8,
        mobileCount: 6,
        sizeMin: 19,
        sizeMax: 28,
        vyMin: 18,
        vyMax: 31,
        vxMin: 13,
        vxMax: 25,
        swayAmpMin: 10,
        swayAmpMax: 24,
        liftAmp: 8.5,
        spinRange: 0.42,
        tiltSpeedMin: 0.4,
        tiltSpeedMax: 0.9,
        opacityMin: 0.54,
        opacityMax: 0.84,
        tumble3D: true,
    },
    autumn: {
        label: 'Mùa Thu — Lá Phong Vàng',
        desktopCount: 13,
        tabletCount: 9,
        mobileCount: 7,
        sizeMin: 18,
        sizeMax: 28,
        vyMin: 18,
        vyMax: 32,
        vxMin: 15,
        vxMax: 28,
        swayAmpMin: 11,
        swayAmpMax: 26,
        liftAmp: 9.0,
        spinRange: 0.5,
        tiltSpeedMin: 0.48,
        tiltSpeedMax: 1.0,
        opacityMin: 0.58,
        opacityMax: 0.88,
        tumble3D: true,
    },
    winter: {
        label: 'Mùa Đông — Hoa Tuyết',
        desktopCount: 16,
        tabletCount: 11,
        mobileCount: 8,
        sizeMin: 13,
        sizeMax: 22,
        vyMin: 15,
        vyMax: 27,
        vxMin: 11,
        vxMax: 22,
        swayAmpMin: 7,
        swayAmpMax: 16,
        liftAmp: 4.0,
        spinRange: 0.35,
        tiltSpeedMin: 0.25,
        tiltSpeedMax: 0.55,
        opacityMin: 0.52,
        opacityMax: 0.86,
        tumble3D: false,
    },
};

function rand(min, max) {
    return min + Math.random() * (max - min);
}

/**
 * Tạo một sprite canvas Offscreen sắc nét 2x để tái sử dụng siêu nhanh trên GPU.
 *
 * @param {(ctx: CanvasRenderingContext2D, c: number) => void} drawer
 * @returns {HTMLCanvasElement}
 */
function createSprite(drawer) {
    const canvas = document.createElement('canvas');
    canvas.width = SPRITE_BASE_SIZE;
    canvas.height = SPRITE_BASE_SIZE;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        drawer(ctx, SPRITE_BASE_SIZE / 2);
    }
    return canvas;
}

/**
 * Vẽ cánh hoa anh đào đơn (có khía chữ V mềm mại đặc trưng ở đỉnh cánh + gân mảnh).
 */
function drawSakuraPetal(ctx, c, baseColor, midColor, tipColor, strokeColor, widthRatio) {
    ctx.save();
    ctx.translate(c, c);

    const w = 15 * widthRatio;
    const h = 23;
    const grad = ctx.createRadialGradient(0, h * 0.45, 2, 0, -2, h * 1.15);
    grad.addColorStop(0, baseColor);
    grad.addColorStop(0.55, midColor);
    grad.addColorStop(1, tipColor);

    ctx.beginPath();
    ctx.moveTo(0, h * 0.88);
    ctx.bezierCurveTo(-w * 1.15, h * 0.45, -w * 1.25, -h * 0.45, -w * 0.42, -h * 0.92);
    ctx.quadraticCurveTo(-w * 0.14, -h * 0.98, 0, -h * 0.68);
    ctx.quadraticCurveTo(w * 0.14, -h * 0.98, w * 0.42, -h * 0.92);
    ctx.bezierCurveTo(w * 1.25, -h * 0.45, w * 1.15, h * 0.45, 0, h * 0.88);
    ctx.closePath();

    ctx.fillStyle = grad;
    ctx.fill();

    ctx.strokeStyle = strokeColor;
    ctx.lineWidth = 0.9;
    ctx.stroke();

    // Gân cánh hoa siêu mảnh tạo chiều sâu mềm mại
    ctx.beginPath();
    ctx.moveTo(0, h * 0.72);
    ctx.quadraticCurveTo(-w * 0.18, 0, -w * 0.22, -h * 0.56);
    ctx.moveTo(0, h * 0.72);
    ctx.quadraticCurveTo(w * 0.18, 0, w * 0.22, -h * 0.56);
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.42)';
    ctx.lineWidth = 0.75;
    ctx.stroke();

    ctx.restore();
}

/**
 * Vẽ bông hoa anh đào 5 cánh nhỏ tinh xảo rơi xen kẽ nhẹ.
 */
function drawSakuraBlossom(ctx, c) {
    ctx.save();
    ctx.translate(c, c);

    for (let i = 0; i < 5; i++) {
        ctx.save();
        ctx.rotate((i * Math.PI * 2) / 5);
        const grad = ctx.createLinearGradient(0, 0, 0, -22);
        grad.addColorStop(0, '#ED99AE');
        grad.addColorStop(0.55, '#FAD2DE');
        grad.addColorStop(1, '#FFF5F8');

        ctx.beginPath();
        ctx.moveTo(0, -2);
        ctx.bezierCurveTo(-8.5, -7, -9.5, -18, -3.2, -22);
        ctx.quadraticCurveTo(-1, -22.5, 0, -18.5);
        ctx.quadraticCurveTo(1, -22.5, 3.2, -22);
        ctx.bezierCurveTo(9.5, -18, 8.5, -7, 0, -2);
        ctx.closePath();
        ctx.fillStyle = grad;
        ctx.fill();
        ctx.strokeStyle = 'rgba(214, 126, 152, 0.35)';
        ctx.lineWidth = 0.7;
        ctx.stroke();
        ctx.restore();
    }

    // Nhụy hoa vàng hồng nhẹ
    ctx.beginPath();
    ctx.arc(0, 0, 2.8, 0, Math.PI * 2);
    ctx.fillStyle = '#E6A87C';
    ctx.fill();
    ctx.restore();
}

/**
 * Vẽ lá bàng Việt Nam (Terminalia catappa) — dáng hình trứng ngược đầu rộng tròn, gốc thuôn về cuống, có gân xương cá.
 */
function drawBangLeaf(ctx, c, topColor, bottomColor, veinColor, strokeColor) {
    ctx.save();
    ctx.translate(c, c);

    // Cuống lá ngắn
    ctx.beginPath();
    ctx.moveTo(0, 20);
    ctx.quadraticCurveTo(1.2, 24.5, 2.5, 27.5);
    ctx.strokeStyle = strokeColor;
    ctx.lineWidth = 1.6;
    ctx.lineCap = 'round';
    ctx.stroke();

    // Thân lá bàng hình trứng ngược đặc trưng (phần trên bầu tròn rộng, phần dưới thuôn dần)
    const grad = ctx.createLinearGradient(-10, -24, 12, 20);
    grad.addColorStop(0, topColor);
    grad.addColorStop(1, bottomColor);

    ctx.beginPath();
    ctx.moveTo(0, 21);
    ctx.bezierCurveTo(-9, 13, -18.5, 1, -18, -11);
    ctx.bezierCurveTo(-17.5, -21, -8, -26.5, 0, -26.5);
    ctx.bezierCurveTo(8, -26.5, 17.5, -21, 18, -11);
    ctx.bezierCurveTo(18.5, 1, 9, 13, 0, 21);
    ctx.closePath();

    ctx.fillStyle = grad;
    ctx.fill();
    ctx.strokeStyle = strokeColor;
    ctx.lineWidth = 0.9;
    ctx.stroke();

    // Gân chính giữa lá
    ctx.beginPath();
    ctx.moveTo(0, 20.5);
    ctx.quadraticCurveTo(0.4, -2, 0, -23.5);
    ctx.strokeStyle = veinColor;
    ctx.lineWidth = 1.2;
    ctx.stroke();

    // 4 cặp gân xương cá cong tự nhiên
    const veins = [
        { y0: 11, x1: 8.5, y1: 5 },
        { y0: 3, x1: 13.5, y1: -4 },
        { y0: -5, x1: 14, y1: -12.5 },
        { y0: -13.5, x1: 9.5, y1: -19.5 },
    ];
    ctx.lineWidth = 0.85;
    for (const v of veins) {
        ctx.beginPath();
        ctx.moveTo(0, v.y0);
        ctx.quadraticCurveTo(-v.x1 * 0.55, (v.y0 + v.y1) * 0.5, -v.x1, v.y1);
        ctx.moveTo(0, v.y0);
        ctx.quadraticCurveTo(v.x1 * 0.55, (v.y0 + v.y1) * 0.5, v.x1, v.y1);
        ctx.stroke();
    }

    ctx.restore();
}

/**
 * Vẽ lá phong 5 thùy màu vàng mùa thu có răng cưa mềm mại và 5 gân hình chân vịt.
 */
function drawYellowMapleLeaf(ctx, c, lightColor, midColor, deepColor, veinColor) {
    ctx.save();
    ctx.translate(c, c + 1);

    // Cuống lá mảnh uốn nhẹ
    ctx.beginPath();
    ctx.moveTo(0, 13);
    ctx.quadraticCurveTo(2.2, 20, 4.5, 25.5);
    ctx.strokeStyle = deepColor;
    ctx.lineWidth = 1.4;
    ctx.lineCap = 'round';
    ctx.stroke();

    const grad = ctx.createRadialGradient(0, 4, 2, 0, -4, 27);
    grad.addColorStop(0, deepColor);
    grad.addColorStop(0.55, midColor);
    grad.addColorStop(1, lightColor);

    // Đường bao lá phong 5 thùy cân đối, sắc sảo
    ctx.beginPath();
    ctx.moveTo(0, 14);
    // Thùy gốc trái
    ctx.lineTo(-5.5, 11.5);
    ctx.lineTo(-14.5, 13.5);
    ctx.lineTo(-12.5, 8.2);
    ctx.lineTo(-17.5, 6.2);
    ctx.lineTo(-9.5, 3.8);
    // Thùy vai trái
    ctx.lineTo(-23.5, -1.8);
    ctx.lineTo(-17.5, -4.2);
    ctx.lineTo(-22.5, -10.5);
    ctx.lineTo(-14.2, -9.8);
    ctx.lineTo(-14.5, -14.2);
    ctx.lineTo(-6.8, -7.2);
    // Thùy đỉnh giữa
    ctx.lineTo(-9.8, -19.5);
    ctx.lineTo(-4.8, -18.2);
    ctx.lineTo(0, -27.5);
    ctx.lineTo(4.8, -18.2);
    ctx.lineTo(9.8, -19.5);
    ctx.lineTo(6.8, -7.2);
    // Thùy vai phải
    ctx.lineTo(14.5, -14.2);
    ctx.lineTo(14.2, -9.8);
    ctx.lineTo(22.5, -10.5);
    ctx.lineTo(17.5, -4.2);
    ctx.lineTo(23.5, -1.8);
    ctx.lineTo(9.5, 3.8);
    // Thùy gốc phải
    ctx.lineTo(17.5, 6.2);
    ctx.lineTo(12.5, 8.2);
    ctx.lineTo(14.5, 13.5);
    ctx.lineTo(5.5, 11.5);
    ctx.closePath();

    ctx.fillStyle = grad;
    ctx.fill();
    ctx.strokeStyle = deepColor;
    ctx.lineWidth = 0.85;
    ctx.lineJoin = 'round';
    ctx.stroke();

    // 5 đường gân chân vịt tỏa từ cuống
    const tips = [
        [0, -22],
        [-17, -7.5],
        [17, -7.5],
        [-11.5, 9.5],
        [11.5, 9.5],
    ];
    ctx.beginPath();
    for (const [tx, ty] of tips) {
        ctx.moveTo(0, 12.5);
        ctx.lineTo(tx, ty);
    }
    ctx.strokeStyle = veinColor;
    ctx.lineWidth = 0.85;
    ctx.stroke();

    ctx.restore();
}

/**
 * Vẽ hoa tuyết tinh thể 6 cánh đối xứng rõ nét trên cả nền kem sáng (#FFFDFB) lẫn nền tối.
 */
function drawSnowflake(ctx, c, variant) {
    ctx.save();
    ctx.translate(c, c);

    // Ánh halo băng lam nhẹ giúp hoa tuyết hiện rõ thanh thoát trên nền sáng
    const glow = ctx.createRadialGradient(0, 0, 2, 0, 0, 26);
    glow.addColorStop(0, 'rgba(255, 255, 255, 0.72)');
    glow.addColorStop(0.55, 'rgba(195, 220, 244, 0.28)');
    glow.addColorStop(1, 'rgba(195, 220, 244, 0)');
    ctx.fillStyle = glow;
    ctx.beginPath();
    ctx.arc(0, 0, 26, 0, Math.PI * 2);
    ctx.fill();

    const radius = variant === 2 ? 19 : 23;
    const drawCrystal = (color, width) => {
        ctx.strokeStyle = color;
        ctx.lineWidth = width;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        for (let i = 0; i < 6; i++) {
            ctx.save();
            ctx.rotate((i * Math.PI) / 3);

            // Trục cánh chính
            ctx.beginPath();
            ctx.moveTo(0, 0);
            ctx.lineTo(0, -radius);

            // Nhánh chữ V thứ nhất (gần tâm)
            const b1 = radius * 0.44;
            const s1 = variant === 1 ? 6.2 : 5.2;
            ctx.moveTo(0, -b1);
            ctx.lineTo(-s1, -(b1 + s1 * 0.72));
            ctx.moveTo(0, -b1);
            ctx.lineTo(s1, -(b1 + s1 * 0.72));

            // Nhánh chữ V thứ hai (gần đầu cánh)
            const b2 = radius * 0.73;
            const s2 = variant === 2 ? 3.8 : 4.8;
            ctx.moveTo(0, -b2);
            ctx.lineTo(-s2, -(b2 + s2 * 0.72));
            ctx.moveTo(0, -b2);
            ctx.lineTo(s2, -(b2 + s2 * 0.72));
            ctx.stroke();

            // Đính giọt tinh thể đầu cánh cho biến thể cầu kỳ
            if (variant === 0) {
                ctx.beginPath();
                ctx.arc(0, -radius, 1.35, 0, Math.PI * 2);
                ctx.fillStyle = color;
                ctx.fill();
            }

            ctx.restore();
        }

        // Vòng lục giác tâm hoa tuyết
        if (variant !== 2) {
            ctx.beginPath();
            for (let i = 0; i < 6; i++) {
                const a = (i * Math.PI) / 3;
                const rx = Math.sin(a) * 5.2;
                const ry = -Math.cos(a) * 5.2;
                if (i === 0) ctx.moveTo(rx, ry);
                else ctx.lineTo(rx, ry);
            }
            ctx.closePath();
            ctx.stroke();
        }
    };

    // Lớp viền băng xanh lam dịu làm nền tương phản, sau đó phủ lõi trắng tinh khiết
    drawCrystal('rgba(128, 166, 204, 0.68)', 2.4);
    drawCrystal('#F6FBFF', 1.25);

    ctx.restore();
}

/**
 * Khởi tạo bộ 4 sprite Offscreen cho đúng mùa hiện tại (vẽ 1 lần duy nhất < 1ms).
 *
 * @param {'spring' | 'summer' | 'autumn' | 'winter'} season
 * @returns {HTMLCanvasElement[]}
 */
function buildSeasonSprites(season) {
    if (season === 'spring') {
        return [
            createSprite((ctx, c) => drawSakuraPetal(ctx, c, '#E88DA4', '#F8C7D4', '#FFF2F6', 'rgba(216,125,149,0.42)', 1.0)),
            createSprite((ctx, c) => drawSakuraPetal(ctx, c, '#EF9FB3', '#FBD6E0', '#FFF7F9', 'rgba(220,136,160,0.38)', 0.86)),
            createSprite((ctx, c) => drawSakuraPetal(ctx, c, '#DF7F98', '#F4B6C7', '#FCE6ED', 'rgba(202,110,136,0.42)', 1.08)),
            createSprite((ctx, c) => drawSakuraBlossom(ctx, c)),
        ];
    }

    if (season === 'summer') {
        return [
            createSprite((ctx, c) => drawBangLeaf(ctx, c, '#84BA74', '#5F9657', 'rgba(232,246,216,0.55)', 'rgba(67,112,62,0.48)')),
            createSprite((ctx, c) => drawBangLeaf(ctx, c, '#99C77B', '#6FA45C', 'rgba(241,250,224,0.52)', 'rgba(84,126,68,0.45)')),
            createSprite((ctx, c) => drawBangLeaf(ctx, c, '#72AC73', '#4E8759', 'rgba(222,244,225,0.50)', 'rgba(56,102,65,0.48)')),
            createSprite((ctx, c) => drawBangLeaf(ctx, c, '#C7BA72', '#9EA65B', 'rgba(248,244,218,0.52)', 'rgba(130,122,68,0.45)')),
        ];
    }

    if (season === 'autumn') {
        return [
            createSprite((ctx, c) => drawYellowMapleLeaf(ctx, c, '#FCE186', '#EBB946', '#C98A28', 'rgba(154,96,24,0.45)')),
            createSprite((ctx, c) => drawYellowMapleLeaf(ctx, c, '#F8D46B', '#E2A335', '#BC7422', 'rgba(142,82,20,0.45)')),
            createSprite((ctx, c) => drawYellowMapleLeaf(ctx, c, '#FDE9A2', '#F1C655', '#CE9230', 'rgba(164,108,32,0.42)')),
            createSprite((ctx, c) => drawYellowMapleLeaf(ctx, c, '#F3C566', '#D98E2E', '#B0631E', 'rgba(132,70,18,0.48)')),
        ];
    }

    return [
        createSprite((ctx, c) => drawSnowflake(ctx, c, 0)),
        createSprite((ctx, c) => drawSnowflake(ctx, c, 1)),
        createSprite((ctx, c) => drawSnowflake(ctx, c, 2)),
        createSprite((ctx, c) => drawSnowflake(ctx, c, 1)),
    ];
}

class SeasonalFallEngine {
    constructor(initialSeason) {
        this.season = initialSeason;
        this.profile = SEASON_PROFILES[initialSeason] || SEASON_PROFILES.winter;
        this.sprites = [];
        this.particles = [];
        this.canvas = null;
        this.ctx = null;
        this.width = 0;
        this.height = 0;
        this.dpr = 1;
        this.rafId = 0;
        this.lastTime = 0;
        this.elapsed = 0;
        this.running = false;
        this.resizeTimer = 0;

        this.boundFrame = this.frame.bind(this);
        this.boundResize = this.scheduleResize.bind(this);
        this.boundVisibility = this.handleVisibility.bind(this);
    }

    getTargetCount() {
        const w = window.innerWidth || 1280;
        if (w < 768) return this.profile.mobileCount;
        if (w < 1024) return this.profile.tabletCount;
        return this.profile.desktopCount;
    }

    mount() {
        if (this.canvas || !document.body) return;

        const canvas = document.createElement('canvas');
        canvas.className = 'mayhen_client_seasonal_canvas';
        canvas.setAttribute('aria-hidden', 'true');
        canvas.dataset.mayhenSeason = this.season;
        document.body.appendChild(canvas);

        const ctx = canvas.getContext('2d', { alpha: true });
        if (!ctx) {
            canvas.remove();
            return;
        }

        this.canvas = canvas;
        this.ctx = ctx;
        this.sprites = buildSeasonSprites(this.season);
        this.resize();
        this.seedParticles(true);

        window.addEventListener('resize', this.boundResize, { passive: true });
        document.addEventListener('visibilitychange', this.boundVisibility);

        this.start();
        requestAnimationFrame(() => {
            if (this.canvas) {
                this.canvas.classList.add('mayhen_client_seasonal_canvas_ready');
            }
        });
    }

    resize() {
        if (!this.canvas || !this.ctx) return;
        this.width = Math.max(1, window.innerWidth || document.documentElement.clientWidth || 1280);
        this.height = Math.max(1, window.innerHeight || document.documentElement.clientHeight || 720);
        this.dpr = Math.min(window.devicePixelRatio || 1, 1.5);

        this.canvas.width = Math.round(this.width * this.dpr);
        this.canvas.height = Math.round(this.height * this.dpr);
        this.ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);

        const desired = this.getTargetCount();
        if (this.particles.length < desired) {
            while (this.particles.length < desired) {
                this.particles.push(this.createParticle(true));
            }
        } else if (this.particles.length > desired) {
            this.particles.length = desired;
        }
    }

    scheduleResize() {
        if (this.resizeTimer) clearTimeout(this.resizeTimer);
        this.resizeTimer = window.setTimeout(() => {
            this.resizeTimer = 0;
            this.resize();
        }, 160);
    }

    handleVisibility() {
        if (document.hidden) {
            this.pause();
        } else {
            this.lastTime = 0;
            this.start();
        }
    }

    seedParticles(scatterAcrossViewport) {
        const count = this.getTargetCount();
        this.particles = [];
        for (let i = 0; i < count; i++) {
            this.particles.push(this.createParticle(scatterAcrossViewport));
        }
    }

    /**
     * Khởi tạo hoặc tái sử dụng (Object Pooling) một hạt lá/hoa với thông số hữu cơ độc lập.
     */
    createParticle(scatterAcrossViewport, reuse = null) {
        const p = reuse || {};
        const cfg = this.profile;

        // 3 lớp độ sâu tinh tế giúp hiệu ứng có chiều sâu thị giác
        const depth = rand(0.68, 1.18);
        p.depth = depth;
        p.size = rand(cfg.sizeMin, cfg.sizeMax) * (0.72 + depth * 0.28);

        // Phân bố sprite (Xuân ưu tiên 82% cánh đơn, 18% bông nhỏ)
        if (this.season === 'spring') {
            p.spriteIdx = Math.random() < 0.82 ? Math.floor(Math.random() * 3) : 3;
        } else {
            p.spriteIdx = Math.floor(Math.random() * this.sprites.length);
        }

        if (scatterAcrossViewport) {
            // Rải đều khắp khung hình ngay lúc đầu để rơi liên tục từ đầu đến cuối
            p.x = rand(-this.width * 0.08, this.width * 1.02);
            p.y = rand(-40, this.height * 0.96);
        } else if (Math.random() < 0.66) {
            // 66% sinh dọc mép trên (ưu tiên phần giữa-trái để khi rơi chéo phải sẽ phủ trọn màn hình)
            p.x = rand(-this.width * 0.14, this.width * 0.9);
            p.y = rand(-42, -16);
        } else {
            // 34% sinh dọc mép trái để vùng dưới-trái không bị trống khi gió thổi chéo phải
            p.x = rand(-42, -16);
            p.y = rand(-10, this.height * 0.72);
        }

        // Vận tốc rơi chéo xuống bên phải chậm rãi
        p.vxBase = rand(cfg.vxMin, cfg.vxMax) * depth;
        p.vyBase = rand(cfg.vyMin, cfg.vyMax) * depth;

        // Hai sóng dao động lệch tần số + bước nhiễu gió ngẫu nhiên -> không bao giờ đi theo quỹ đạo thẳng đều
        p.swayAmp = rand(cfg.swayAmpMin, cfg.swayAmpMax);
        p.swayFreq1 = rand(0.35, 0.82);
        p.swayFreq2 = rand(0.85, 1.55);
        p.phase1 = rand(0, Math.PI * 2);
        p.phase2 = rand(0, Math.PI * 2);
        p.wander = 0;
        p.wanderTarget = rand(-8, 10);
        p.wanderTimer = rand(1.4, 3.8);

        // Xoay & lật 3D tự nhiên như lá rơi thật
        p.rotation = rand(0, Math.PI * 2);
        p.spin = rand(-cfg.spinRange, cfg.spinRange);
        p.tilt = rand(0, Math.PI * 2);
        p.tiltSpeed = rand(cfg.tiltSpeedMin, cfg.tiltSpeedMax) * (Math.random() < 0.5 ? 1 : -1);

        p.baseOpacity = rand(cfg.opacityMin, cfg.opacityMax) * Math.min(1, 0.55 + depth * 0.42);
        p.twinklePhase = rand(0, Math.PI * 2);

        return p;
    }

    start() {
        if (this.running || !this.ctx || document.hidden) return;
        this.running = true;
        this.lastTime = 0;
        this.rafId = requestAnimationFrame(this.boundFrame);
    }

    pause() {
        this.running = false;
        if (this.rafId) {
            cancelAnimationFrame(this.rafId);
            this.rafId = 0;
        }
    }

    setSeason(nextSeason) {
        const normalized = String(nextSeason || '').trim().toLowerCase();
        if (!VALID_SEASONS.includes(normalized)) return false;

        this.season = normalized;
        this.profile = SEASON_PROFILES[normalized];
        this.sprites = buildSeasonSprites(normalized);
        if (this.canvas) {
            this.canvas.dataset.mayhenSeason = normalized;
        }
        this.seedParticles(true);
        return true;
    }

    destroy() {
        this.pause();
        window.removeEventListener('resize', this.boundResize);
        document.removeEventListener('visibilitychange', this.boundVisibility);
        if (this.resizeTimer) {
            clearTimeout(this.resizeTimer);
            this.resizeTimer = 0;
        }
        if (this.canvas) {
            this.canvas.remove();
            this.canvas = null;
        }
        this.ctx = null;
        this.particles = [];
        this.sprites = [];
    }

    frame(timestamp) {
        if (!this.running || !this.ctx) return;

        if (!this.lastTime) this.lastTime = timestamp;
        // Chặn bước thời gian tối đa 50ms để hạt không bao giờ bị nhảy cóc sau khi đổi tab
        const dt = Math.min(0.05, Math.max(0.001, (timestamp - this.lastTime) / 1000));
        this.lastTime = timestamp;
        this.elapsed += dt;

        const ctx = this.ctx;
        const w = this.width;
        const h = this.height;
        const t = this.elapsed;
        const cfg = this.profile;

        ctx.clearRect(0, 0, w, h);

        // Cơn gió nhẹ thổi chéo sang phải thay đổi mềm mại theo thời gian (luôn giữ xu hướng sang phải)
        const globalWindGust = 4.5 + Math.sin(t * 0.27) * 5.2 + Math.cos(t * 0.13) * 3.1;

        for (let i = 0; i < this.particles.length; i++) {
            const p = this.particles[i];

            // Cập nhật nhiễu gió ngẫu nhiên cục bộ cho từng chiếc lá
            p.wanderTimer -= dt;
            if (p.wanderTimer <= 0) {
                p.wanderTarget = rand(-9, 13);
                p.wanderTimer = rand(1.6, 4.2);
            }
            p.wander += (p.wanderTarget - p.wander) * Math.min(1, dt * 0.9);

            const swayWave =
                Math.sin(t * p.swayFreq1 + p.phase1) * p.swayAmp +
                Math.cos(t * p.swayFreq2 + p.phase2) * (p.swayAmp * 0.42);

            // Chuyển động chéo xuống bên phải, uốn lượn tự do không theo đường thẳng cố định
            const vx = Math.max(3.5, p.vxBase + globalWindGust * p.depth + p.wander + swayWave * 0.45);
            const lift = Math.sin(t * p.swayFreq2 + p.phase1) * cfg.liftAmp;
            const vy = Math.max(9, p.vyBase + lift);

            p.x += vx * dt;
            p.y += vy * dt;

            // Lá nghiêng nhẹ theo vận tốc ngang kết hợp tự xoay & lật 3D
            p.rotation += (p.spin + swayWave * 0.012) * dt;
            p.tilt += p.tiltSpeed * dt;

            // Tái sử dụng hạt khi ra khỏi mép phải hoặc mép dưới
            if (p.x > w + 48 || p.y > h + 48) {
                this.createParticle(false, p);
                continue;
            }

            // Mờ dần êm ái ở biên màn hình để không lộ điểm xuất hiện / biến mất
            let edgeAlpha = 1;
            if (p.y < 36) edgeAlpha = Math.min(edgeAlpha, Math.max(0, (p.y + 32) / 68));
            if (p.x < 32) edgeAlpha = Math.min(edgeAlpha, Math.max(0, (p.x + 32) / 64));
            if (p.y > h - 64) edgeAlpha = Math.min(edgeAlpha, Math.max(0, (h + 24 - p.y) / 88));
            if (p.x > w - 64) edgeAlpha = Math.min(edgeAlpha, Math.max(0, (w + 24 - p.x) / 88));

            let alpha = p.baseOpacity * edgeAlpha;
            if (!cfg.tumble3D) {
                // Hoa tuyết lấp lánh dịu nhẹ
                alpha *= 0.84 + 0.16 * Math.sin(t * 1.4 + p.twinklePhase);
            }
            if (alpha <= 0.02) continue;

            const sprite = this.sprites[p.spriteIdx];
            if (!sprite) continue;

            ctx.save();
            ctx.globalAlpha = alpha;
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rotation);

            if (cfg.tumble3D) {
                const flipScale = 0.34 + 0.66 * Math.abs(Math.cos(p.tilt));
                ctx.scale(1, flipScale);
            }

            const half = p.size * 0.5;
            ctx.drawImage(sprite, -half, -half, p.size, p.size);
            ctx.restore();
        }

        this.rafId = requestAnimationFrame(this.boundFrame);
    }
}

function initSeasonalFall() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;
    if (window.__mayhenSeasonalFallEngine) return;

    const motionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    if (motionQuery && motionQuery.matches) return;

    const season = resolveActiveSeason();
    const engine = new SeasonalFallEngine(season);
    window.__mayhenSeasonalFallEngine = engine;

    // API gọn nhẹ hỗ trợ xem thử cả 4 mùa hoặc bật/tắt tức thì khi cần
    window.MayHenSeasonalFall = {
        getSeason: () => engine.season,
        getLabel: () => engine.profile.label,
        detectVietnamSeason,
        setSeason: (next) => engine.setSeason(next),
        pause: () => engine.pause(),
        resume: () => engine.start(),
    };

    let booted = false;
    const boot = () => {
        if (booted) return;
        booted = true;
        if (motionQuery && motionQuery.matches) return;
        engine.mount();
    };

    // Khởi tạo sau tương tác đầu tiên của người dùng hoặc 4 giây sau window.load
    // để đảm bảo 0ms CPU / TBT trong giai đoạn mở trang đầu tiên (FCP/LCP)
    const scheduleBoot = () => {
        ['pointerdown', 'scroll', 'touchstart', 'keydown'].forEach((evt) => {
            window.addEventListener(evt, boot, { once: true, passive: true });
        });

        const startFallbackTimer = () => {
            window.setTimeout(() => {
                if (typeof window.requestIdleCallback === 'function') {
                    window.requestIdleCallback(boot, { timeout: 1000 });
                } else {
                    boot();
                }
            }, 4000);
        };

        if (document.readyState === 'complete') {
            startFallbackTimer();
        } else {
            window.addEventListener('load', startFallbackTimer, { once: true });
        }
    };

    if (document.readyState !== 'loading') {
        scheduleBoot();
    } else {
        document.addEventListener('DOMContentLoaded', scheduleBoot, { once: true });
    }

    if (motionQuery && typeof motionQuery.addEventListener === 'function') {
        motionQuery.addEventListener('change', (ev) => {
            if (ev.matches) {
                engine.destroy();
            } else {
                engine.mount();
            }
        });
    }
}

initSeasonalFall();

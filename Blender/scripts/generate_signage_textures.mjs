/**
 * MÂY HẸN — VIRTUAL WEDDING WORLD 3D (V2 PHOTOREALISTIC CITY-CENTER EDITION)
 * High-Resolution 2K Vietnamese Editorial Signage & Graphics Renderer
 *
 * Uses local Playwright Chromium + local Vietnamese luxury serif/sans fonts
 * to render crisp, diacritic-perfect PNG textures (zero 5x7 pixel bitmap text!).
 */

import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright-core');

const PROJECT_ROOT = 'd:/Project/Laravel/mayhen.vn';
const TEX_DIR = path.join(PROJECT_ROOT, 'Blender/venues/royal-crimson-marquee/v1/textures');
fs.mkdirSync(TEX_DIR, { recursive: true });

function findChromeExecutable() {
    const candidates = [
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
        path.join(process.env.LOCALAPPDATA || '', 'ms-playwright/chromium-1248/chrome-win64/chrome.exe'),
    ];
    for (const c of candidates) {
        if (c && fs.existsSync(c)) return c;
    }
    return undefined;
}

// Deterministic clean 29x29 QR SVG matrix matching May Hen branding
function buildQrSvg(sizePx = 440) {
    const n = 29;
    const grid = Array.from({ length: n }, () => new Uint8Array(n));
    let seed = 20260929;
    const nextRand = () => {
        seed = (seed * 1664525 + 1013904223) >>> 0;
        return (seed >>> 24) & 1;
    };
    for (let r = 0; r < n; r++) {
        for (let c = 0; c < n; c++) {
            grid[r][c] = nextRand();
        }
    }
    const clearRect = (r0, c0, h, w) => {
        for (let r = r0; r < r0 + h; r++) {
            for (let c = c0; c < c0 + w; c++) {
                if (r >= 0 && r < n && c >= 0 && c < n) grid[r][c] = 0;
            }
        }
    };
    const drawFinder = (r0, c0) => {
        clearRect(r0 - 1, c0 - 1, 9, 9);
        for (let r = 0; r < 7; r++) {
            for (let c = 0; c < 7; c++) {
                const border = r === 0 || r === 6 || c === 0 || c === 6;
                const inner = r >= 2 && r <= 4 && c >= 2 && c <= 4;
                grid[r0 + r][c0 + c] = border || inner ? 1 : 0;
            }
        }
    };
    drawFinder(0, 0);
    drawFinder(0, n - 7);
    drawFinder(n - 7, 0);
    // Alignment pattern
    for (let r = 20; r < 25; r++) {
        for (let c = 20; c < 25; c++) {
            const b = r === 20 || r === 24 || c === 20 || c === 24 || (r === 22 && c === 22);
            grid[r][c] = b ? 1 : 0;
        }
    }
    // Timing patterns
    for (let i = 8; i < n - 8; i++) {
        grid[6][i] = (i + 1) % 2;
        grid[i][6] = (i + 1) % 2;
    }
    // Clear center badge area
    clearRect(11, 11, 7, 7);

    const cell = sizePx / n;
    let rects = '';
    for (let r = 0; r < n; r++) {
        for (let c = 0; c < n; c++) {
            if (grid[r][c]) {
                rects += `<rect x="${(c * cell).toFixed(2)}" y="${(r * cell).toFixed(2)}" width="${(cell + 0.3).toFixed(2)}" height="${(cell + 0.3).toFixed(2)}" rx="1.6" fill="#2A070D"/>`;
            }
        }
    }
    const cx = sizePx / 2;
    return `
    <svg width="${sizePx}" height="${sizePx}" viewBox="0 0 ${sizePx} ${sizePx}" xmlns="http://www.w3.org/2000/svg">
        <rect width="${sizePx}" height="${sizePx}" fill="#FFFDF9"/>
        ${rects}
        <rect x="${cx - 44}" y="${cx - 44}" width="88" height="88" rx="14" fill="#6E0D1D" stroke="#D4AF37" stroke-width="4"/>
        <text x="${cx}" y="${cx + 12}" text-anchor="middle" font-family="'Times New Roman', serif" font-size="38" font-weight="700" fill="#FBF5EA" letter-spacing="2">NT</text>
    </svg>`;
}

const SIGNAGE_SPECS = [
    {
        filename: 'tex_led_idle_slate.png',
        width: 1920,
        height: 1080,
        html: `
        <div style="width:1920px;height:1080px;position:relative;overflow:hidden;background:radial-gradient(ellipse at 50% 42%, #5A0D1C 0%, #2B060D 56%, #130307 100%);display:flex;flex-direction:column;align-items:center;justify-content:center;font-family:'Times New Roman',serif;color:#FAF3E6;">
            <svg style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none;" viewBox="0 0 1920 1080">
                <defs>
                    <linearGradient id="goldGrad" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#F3DFAA"/>
                        <stop offset="50%" stop-color="#CFA24B"/>
                        <stop offset="100%" stop-color="#F7E7BD"/>
                    </linearGradient>
                </defs>
                <rect x="44" y="44" width="1832" height="992" fill="none" stroke="url(#goldGrad)" stroke-width="5"/>
                <rect x="64" y="64" width="1792" height="952" fill="none" stroke="rgba(232,198,128,0.45)" stroke-width="2"/>
                <path d="M44,124 L124,44 M1796,44 L1876,124 M44,956 L124,1036 M1796,1036 L1876,956" stroke="url(#goldGrad)" stroke-width="4"/>
                <circle cx="960" cy="540" r="410" fill="none" stroke="rgba(212,175,55,0.12)" stroke-width="2"/>
            </svg>
            <div style="font-family:'Segoe UI',sans-serif;font-size:28px;letter-spacing:10px;text-transform:uppercase;color:#E7C882;margin-bottom:20px;font-weight:600;">MÂY HẸN • KHÔNG GIAN TIỆC CƯỚI 3D</div>
            <div style="font-size:84px;font-weight:700;letter-spacing:4px;color:#FFF8EC;text-shadow:0 6px 28px rgba(0,0,0,0.55);">LỄ TÂN HÔN</div>
            <div style="font-size:66px;font-style:italic;color:#F2D593;margin-top:10px;letter-spacing:2px;">Cao Nhân &amp; Trần Thảo</div>
            <div style="width:520px;height:2px;background:linear-gradient(90deg,transparent,#E5C16C,transparent);margin:38px 0;"></div>
            <div style="padding:18px 54px;border:2px solid rgba(235,198,118,0.65);border-radius:999px;background:rgba(15,4,7,0.55);font-family:'Segoe UI',sans-serif;font-size:36px;font-weight:600;letter-spacing:4px;color:#FFF4E0;">
                CHƯƠNG TRÌNH TRỰC TIẾP CHƯA BẮT ĐẦU
            </div>
            <div style="margin-top:34px;font-family:'Segoe UI',sans-serif;font-size:28px;color:#DFC492;letter-spacing:3px;">
                Sẵn sàng kết nối tín hiệu Livestream 16:9 • Thứ Ba, 29.09.2026 (19.08 Bính Ngọ)
            </div>
        </div>`,
    },
    {
        filename: 'tex_qr_checkin_standee.png',
        width: 1024,
        height: 1536,
        html: `
        <div style="width:1024px;height:1536px;position:relative;overflow:hidden;background:linear-gradient(170deg,#5C0B1B 0%,#34060F 55%,#1E0409 100%);display:flex;flex-direction:column;align-items:center;padding:64px 56px;box-sizing:border-box;font-family:'Times New Roman',serif;color:#FAF3E6;">
            <div style="position:absolute;inset:24px;border:5px solid #D9B15E;pointer-events:none;"></div>
            <div style="position:absolute;inset:40px;border:2px solid rgba(242,216,158,0.45);pointer-events:none;"></div>
            <div style="font-family:'Segoe UI',sans-serif;font-size:24px;letter-spacing:7px;color:#E7C882;text-transform:uppercase;margin-top:16px;font-weight:600;">MÂY HẸN • CỔNG ĐÓN KHÁCH</div>
            <div style="font-size:56px;font-weight:700;color:#FFF9EE;margin-top:18px;text-align:center;line-height:1.2;">QUÉT MÃ QR CHECK-IN</div>
            <div style="font-size:32px;font-style:italic;color:#F0D391;margin-top:8px;">&amp; Gửi Lời Chúc Mừng Cưới Trực Tuyến</div>
            <div style="width:420px;height:2px;background:linear-gradient(90deg,transparent,#E5C16C,transparent);margin:32px 0;"></div>
            <div style="background:#FFFDF9;padding:34px;border-radius:26px;border:6px solid #D4AF37;box-shadow:0 18px 48px rgba(0,0,0,0.45);">
                ${buildQrSvg(520)}
            </div>
            <div style="margin-top:40px;font-size:50px;font-style:italic;font-weight:700;color:#FFF6E5;">Cao Nhân &amp; Trần Thảo</div>
            <div style="font-family:'Segoe UI',sans-serif;font-size:26px;letter-spacing:5px;color:#E7C882;margin-top:10px;">29.09.2026 • QUẢNG TRƯỜNG HOÀNG GIA</div>
            <div style="width:760px;height:1px;background:rgba(229,193,108,0.45);margin:32px 0 26px;"></div>
            <div style="width:100%;display:flex;flex-direction:column;gap:14px;font-family:'Segoe UI',sans-serif;font-size:28px;color:#F9EFE0;text-align:center;">
                <div>✦ &nbsp;<strong>Bước 1:</strong> Quét mã để xem sơ đồ &amp; số bàn tiệc của Quý khách</div>
                <div>✦ &nbsp;<strong>Bước 2:</strong> Ký sổ lưu bút &amp; gửi phong bì mừng cưới VietQR</div>
            </div>
        </div>`,
    },
    {
        filename: 'tex_welcome_left.png',
        width: 1024,
        height: 1792,
        html: `
        <div style="width:1024px;height:1792px;position:relative;overflow:hidden;background:linear-gradient(175deg,#B84A3E 0%,#8C2926 52%,#5C1418 100%);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:80px;box-sizing:border-box;font-family:'Times New Roman',serif;color:#FFF8EE;">
            <div style="position:absolute;inset:34px;border:4px solid rgba(250,235,205,0.85);"></div>
            <div style="position:absolute;inset:52px;border:1.5px solid rgba(250,235,205,0.45);"></div>
            <div style="font-family:'Segoe UI',sans-serif;font-size:32px;letter-spacing:9px;color:#F8E1B4;text-transform:uppercase;">TRÂN TRỌNG KÍNH MỜI</div>
            <div style="font-size:90px;font-weight:700;letter-spacing:6px;margin-top:46px;text-align:center;">LỄ TÂN HÔN</div>
            <div style="width:320px;height:2px;background:#F3D9A4;margin:48px 0;"></div>
            <div style="font-size:112px;font-style:italic;font-weight:700;line-height:1.18;text-align:center;color:#FFFDF8;">Cao Nhân</div>
            <div style="font-size:74px;font-style:italic;color:#F4D695;margin:14px 0;">&amp;</div>
            <div style="font-size:112px;font-style:italic;font-weight:700;line-height:1.18;text-align:center;color:#FFFDF8;">Trần Thảo</div>
            <div style="width:460px;height:2px;background:linear-gradient(90deg,transparent,#F3D9A4,transparent);margin:68px 0 54px;"></div>
            <div style="font-size:64px;font-weight:700;letter-spacing:6px;color:#FFF5E2;">29 . 09 . 2026</div>
            <div style="font-family:'Segoe UI',sans-serif;font-size:34px;letter-spacing:4px;color:#F7DFB3;margin-top:20px;">Nhằm ngày 19 tháng 08 năm Bính Ngọ</div>
            <div style="font-family:'Segoe UI',sans-serif;font-size:28px;letter-spacing:3px;color:rgba(255,244,225,0.85);margin-top:70px;">QUẢNG TRƯỜNG TRUNG TÂM • MÂY HẸN</div>
        </div>`,
    },
    {
        filename: 'tex_welcome_right.png',
        width: 1024,
        height: 2048,
        html: `
        <div style="width:1024px;height:2048px;position:relative;overflow:hidden;background:linear-gradient(175deg,#BD4E41 0%,#8E2B27 55%,#5A1317 100%);display:flex;flex-direction:column;align-items:center;padding:86px 72px;box-sizing:border-box;font-family:'Times New Roman',serif;color:#FFF8EE;">
            <div style="position:absolute;inset:34px;border:4px solid rgba(250,235,205,0.85);"></div>
            <div style="position:absolute;inset:52px;border:1.5px solid rgba(250,235,205,0.45);"></div>
            <div style="font-size:132px;font-weight:700;letter-spacing:14px;line-height:1.25;text-align:center;margin-top:90px;">NHÀ<br/>CÓ<br/>HỶ</div>
            <svg width="460" height="720" viewBox="0 0 460 720" style="margin-top:50px;">
                <line x1="230" y1="0" x2="230" y2="120" stroke="#FFF6E6" stroke-width="10"/>
                <g transform="translate(230,270) rotate(45)" fill="none" stroke="#FFF6E6" stroke-width="14" stroke-linejoin="round">
                    <rect x="-105" y="-105" width="210" height="210" rx="22"/>
                    <rect x="-65" y="-65" width="130" height="130" rx="14"/>
                    <line x1="-105" y1="-35" x2="105" y2="-35"/>
                    <line x1="-105" y1="35" x2="105" y2="35"/>
                    <line x1="-35" y1="-105" x2="-35" y2="105"/>
                    <line x1="35" y1="-105" x2="35" y2="105"/>
                </g>
                <circle cx="230" cy="435" r="18" fill="#F2D186"/>
                <line x1="230" y1="450" x2="230" y2="520" stroke="#FFF6E6" stroke-width="10"/>
                <path d="M202,520 Q230,505 258,520 L268,690 Q230,705 192,690 Z" fill="#F5DEAE" opacity="0.92"/>
            </svg>
            <div style="font-family:'Segoe UI',sans-serif;font-size:32px;letter-spacing:8px;color:#F8E2B4;margin-top:40px;">CHÀO MỪNG QUÝ KHÁCH</div>
        </div>`,
    },
    {
        filename: 'tex_gate_monogram_plaque.png',
        width: 1400,
        height: 460,
        html: `
        <div style="width:1400px;height:460px;position:relative;overflow:hidden;background:radial-gradient(ellipse at center,#640D1D 0%,#36060F 75%,#1F0308 100%);display:flex;flex-direction:column;align-items:center;justify-content:center;font-family:'Times New Roman',serif;color:#FFF7E8;">
            <div style="position:absolute;inset:16px;border:5px solid #DFB864;border-radius:14px;"></div>
            <div style="position:absolute;inset:28px;border:2px solid rgba(245,222,168,0.5);border-radius:10px;"></div>
            <div style="font-family:'Segoe UI',sans-serif;font-size:30px;letter-spacing:10px;color:#ECCE8A;text-transform:uppercase;">LỄ TÂN HÔN • 29.09.2026</div>
            <div style="font-size:98px;font-style:italic;font-weight:700;color:#FFFDF8;margin-top:10px;letter-spacing:3px;text-shadow:0 4px 18px rgba(0,0,0,0.45);">Cao Nhân &amp; Trần Thảo</div>
            <div style="font-family:'Segoe UI',sans-serif;font-size:26px;letter-spacing:8px;color:#E5C277;margin-top:12px;">TRÂN TRỌNG ĐÓN TIẾP QUÝ KHÁCH</div>
        </div>`,
    },
    {
        filename: 'tex_table_menu.png',
        width: 768,
        height: 1152,
        html: `
        <div style="width:768px;height:1152px;position:relative;background:#FBF7F0;display:flex;flex-direction:column;align-items:center;padding:56px 52px;box-sizing:border-box;font-family:'Times New Roman',serif;color:#3A1219;">
            <div style="position:absolute;inset:22px;border:4px solid #C89F49;"></div>
            <div style="position:absolute;inset:34px;border:1.5px solid rgba(160,118,48,0.45);"></div>
            <div style="font-size:36px;font-weight:700;letter-spacing:8px;color:#7C1022;margin-top:14px;">THỰC ĐƠN TIỆC CƯỚI</div>
            <div style="font-size:30px;font-style:italic;color:#9B6E2A;margin-top:8px;">Cao Nhân &amp; Trần Thảo • 29.09.2026</div>
            <div style="width:300px;height:2px;background:#C89F49;margin:26px 0 34px;"></div>
            <div style="display:flex;flex-direction:column;gap:28px;text-align:center;font-size:28px;line-height:1.45;color:#2E1619;">
                <div><strong>01. Khai Vị Hoàng Gia</strong><br/><span style="font-size:22px;color:#6A4B4E;">Gỏi ngó sen tôm thịt • Chả giò hải sản</span></div>
                <div><strong>02. Súp Bào Ngư Vi Cá</strong><br/><span style="font-size:22px;color:#6A4B4E;">Nấm đông cô &amp; thịt cua tươi</span></div>
                <div><strong>03. Tôm Hùm Nướng Phô Mai</strong><br/><span style="font-size:22px;color:#6A4B4E;">Dùng kèm salad dầu giấm Pháp</span></div>
                <div><strong>04. Bò Wagyu Hầm Rượu Vang Đỏ</strong><br/><span style="font-size:22px;color:#6A4B4E;">Bánh mì bơ tỏi nướng giòn</span></div>
                <div><strong>05. Cá Tầm Hấp Xì Dầu Hồng Kông</strong><br/><span style="font-size:22px;color:#6A4B4E;">Cơm chiên dương châu lá sen</span></div>
                <div><strong>06. Tráng Miệng Chè Yến Hạt Sen</strong><br/><span style="font-size:22px;color:#6A4B4E;">Rượu vang Pháp &amp; Nước giải khát</span></div>
            </div>
            <div style="margin-top:auto;font-size:24px;letter-spacing:5px;color:#8D172B;font-weight:700;">CHÚC QUÝ KHÁCH NGON MIỆNG</div>
        </div>`,
    },
    {
        filename: 'tex_table_number.png',
        width: 512,
        height: 680,
        html: `
        <div style="width:512px;height:680px;position:relative;background:linear-gradient(160deg,#5E0B1B,#2E050D);display:flex;flex-direction:column;align-items:center;justify-content:center;font-family:'Times New Roman',serif;color:#FAF3E6;">
            <div style="position:absolute;inset:18px;border:4px solid #D8B058;"></div>
            <div style="font-family:'Segoe UI',sans-serif;font-size:32px;letter-spacing:8px;color:#E6C57D;">BÀN TIỆC</div>
            <div style="font-size:170px;font-weight:700;color:#FFF9EE;line-height:1.05;margin:16px 0;">VIP</div>
            <div style="width:200px;height:2px;background:#D8B058;margin:12px 0 22px;"></div>
            <div style="font-size:34px;font-style:italic;color:#F2D593;">Cao Nhân &amp; Trần Thảo</div>
        </div>`,
    },
    {
        filename: 'tex_city_billboard_01.png',
        width: 1024,
        height: 512,
        html: `
        <div style="width:1024px;height:512px;position:relative;background:linear-gradient(135deg,#121828 0%,#241522 50%,#3B101B 100%);display:flex;flex-direction:column;align-items:center;justify-content:center;font-family:'Times New Roman',serif;color:#FFF8EC;border:6px solid #D4AF37;box-sizing:border-box;">
            <div style="font-family:'Segoe UI',sans-serif;font-size:24px;letter-spacing:8px;color:#E4C275;">TRUNG TÂM THÀNH PHỐ • MAYHEN PLAZA</div>
            <div style="font-size:66px;font-weight:700;margin-top:14px;letter-spacing:3px;">MÂY HẸN LUXURY</div>
            <div style="font-size:34px;font-style:italic;color:#F0D391;margin-top:10px;">Nghệ Thuật Tiệc Cưới &amp; Thiệp Cưới Cao Cấp</div>
        </div>`,
    },
    {
        filename: 'tex_marquee_front_fascia.png',
        width: 2048,
        height: 440,
        html: `
        <div style="width:2048px;height:440px;position:relative;overflow:hidden;background:radial-gradient(ellipse at 50% 45%,#6B0F21 0%,#3E0611 65%,#220308 100%);display:flex;flex-direction:column;align-items:center;justify-content:center;font-family:'Times New Roman',serif;color:#FFF8EC;">
            <svg style="position:absolute;inset:0;width:100%;height:100%;" viewBox="0 0 2048 440">
                <defs>
                    <linearGradient id="fgold" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#F7E5B4"/>
                        <stop offset="50%" stop-color="#D4A64A"/>
                        <stop offset="100%" stop-color="#FAEAC0"/>
                    </linearGradient>
                </defs>
                <rect x="20" y="20" width="2008" height="400" fill="none" stroke="url(#fgold)" stroke-width="6"/>
                <rect x="36" y="36" width="1976" height="368" fill="none" stroke="rgba(244,218,154,0.52)" stroke-width="2"/>
                <path d="M90,220 C160,120 260,120 330,220 C260,320 160,320 90,220 Z" fill="none" stroke="rgba(236,198,116,0.35)" stroke-width="3"/>
                <path d="M1958,220 C1888,120 1788,120 1718,220 C1788,320 1888,320 1958,220 Z" fill="none" stroke="rgba(236,198,116,0.35)" stroke-width="3"/>
                <circle cx="210" cy="220" r="64" fill="rgba(120,18,36,0.65)" stroke="url(#fgold)" stroke-width="4"/>
                <text x="210" y="238" text-anchor="middle" font-family="'Times New Roman',serif" font-size="56" font-weight="700" fill="#F8E3B0">NT</text>
                <circle cx="1838" cy="220" r="64" fill="rgba(120,18,36,0.65)" stroke="url(#fgold)" stroke-width="4"/>
                <text x="1838" y="238" text-anchor="middle" font-family="'Times New Roman',serif" font-size="56" font-weight="700" fill="#F8E3B0">NT</text>
            </svg>
            <div style="font-family:'Segoe UI',sans-serif;font-size:28px;letter-spacing:14px;color:#EED18B;text-transform:uppercase;font-weight:600;">LỄ TÂN HÔN • QUẢNG TRƯỜNG HOÀNG GIA</div>
            <div style="font-size:112px;font-style:italic;font-weight:700;letter-spacing:4px;color:#FFFDF8;text-shadow:0 8px 26px rgba(0,0,0,0.55);margin-top:6px;">Cao Nhân &amp; Trần Thảo</div>
            <div style="display:flex;align-items:center;gap:28px;margin-top:12px;">
                <div style="width:160px;height:2px;background:linear-gradient(90deg,transparent,#E6C374);"></div>
                <div style="font-family:'Segoe UI',sans-serif;font-size:32px;letter-spacing:9px;color:#F5DDA2;font-weight:600;">29 . 09 . 2026</div>
                <div style="width:160px;height:2px;background:linear-gradient(90deg,#E6C374,transparent);"></div>
            </div>
        </div>`,
    },
    {
        filename: 'tex_city_boutique_signs.png',
        width: 2048,
        height: 256,
        html: `
        <div style="width:2048px;height:256px;display:grid;grid-template-columns:repeat(4,1fr);font-family:'Times New Roman',serif;">
            <div style="background:linear-gradient(135deg,#181216,#35101A);border:4px solid #D8B15A;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#FBF2DF;">
                <div style="font-size:44px;font-weight:700;letter-spacing:6px;">LA MAISON</div>
                <div style="font-family:'Segoe UI',sans-serif;font-size:20px;letter-spacing:8px;color:#E5C272;margin-top:8px;">HAUTE COUTURE</div>
            </div>
            <div style="background:linear-gradient(135deg,#0D1A26,#183044);border:4px solid #D8B15A;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#FBF2DF;">
                <div style="font-size:44px;font-weight:700;letter-spacing:6px;">AURORA</div>
                <div style="font-family:'Segoe UI',sans-serif;font-size:20px;letter-spacing:8px;color:#E5C272;margin-top:8px;">FINE JEWELRY</div>
            </div>
            <div style="background:linear-gradient(135deg,#24150E,#472818);border:4px solid #D8B15A;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#FBF2DF;">
                <div style="font-size:44px;font-style:italic;font-weight:700;letter-spacing:4px;">Café de Paris</div>
                <div style="font-family:'Segoe UI',sans-serif;font-size:20px;letter-spacing:7px;color:#E5C272;margin-top:8px;">PATISSERIE &amp; LOUNGE</div>
            </div>
            <div style="background:linear-gradient(135deg,#111E19,#1D3B2F);border:4px solid #D8B15A;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#FBF2DF;">
                <div style="font-size:44px;font-weight:700;letter-spacing:6px;">LE JARDIN</div>
                <div style="font-family:'Segoe UI',sans-serif;font-size:20px;letter-spacing:8px;color:#E5C272;margin-top:8px;">LUXURY FLORIST</div>
            </div>
        </div>`,
    },
];

async function main() {
    const executablePath = findChromeExecutable();
    const browser = await chromium.launch({
        headless: true,
        executablePath,
        args: ['--no-sandbox', '--disable-gpu-sandbox'],
    });
    try {
        const page = await browser.newPage();
        for (const spec of SIGNAGE_SPECS) {
            await page.setViewportSize({ width: spec.width, height: spec.height });
            await page.setContent(
                `<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><style>html,body{margin:0;padding:0;overflow:hidden;background:transparent;}</style></head><body>${spec.html}</body></html>`,
                { waitUntil: 'load' }
            );
            const outPath = path.join(TEX_DIR, spec.filename);
            await page.screenshot({ path: outPath, type: 'png' });
            console.log(`RENDERED_SIGNAGE_2K: ${spec.filename} (${spec.width}x${spec.height})`);
        }
    } finally {
        await browser.close();
    }
}

main().catch((err) => {
    console.error('SIGNAGE_RENDER_ERROR:', err);
    process.exit(1);
});

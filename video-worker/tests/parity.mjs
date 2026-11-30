/**
 * So sánh hình ảnh giữa trình chiếu CHẠY TRỰC TIẾP (thời gian thực) và frame của Render Mode tại cùng thời điểm.
 *
 * Bản live chạy tự nhiên từ đầu; khi tới cảnh k và đủ `tOffset` ms, chụp màn hình và đo thời gian đã trôi của cảnh
 * (từ startTime của animation sớm nhất). Render Mode tua tới (đầu cảnh k + thời gian đo được) rồi chụp.
 * Canvas hạt (dùng random) và HUD bị ẩn ở cả hai bên.
 *
 * Chạy: node tests/parity.mjs <urlKhôngCóQuery> [tOffsetMs=1700] [scenes=all|0,3,5]
 */
import fs from 'node:fs';
import { chromium } from 'playwright-core';

const base = process.argv[2];
const tOffset = Number(process.argv[3] || 1700);
const SCENES = process.argv[4] || 'all';
const MAX_DIFF_RATIO = Number(process.env.MAX_DIFF_RATIO || 0.03); // tỉ lệ điểm ảnh lệch quá ngưỡng cho phép
const PIXEL_THRESHOLD = 24; // tổng lệch 3 kênh (trên 765)

const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || undefined, args: ['--hide-scrollbars', '--force-color-profile=srgb', '--disable-lcd-text', '--font-render-hinting=none'] });

async function openPage(url) {
    const ctx = await browser.newContext({ viewport: { width: 1920, height: 1080 } });
    const page = await ctx.newPage();
    // Ép mỗi cảnh 3 giây để bài test không phải chờ lâu; không đụng dữ liệu thật.
    await page.route('**/slide-trinh-chieu*', async (route) => {
        const res = await route.fetch();
        const html = (await res.text()).replace(/"duration_ms":\d+/g, '"duration_ms":3000').replace(/"slide_duration_ms":\d+/, '"slide_duration_ms":3000');
        await route.fulfill({ response: res, body: html });
    });
    await page.goto(url, { waitUntil: 'networkidle' });
    await page.addStyleTag({ content: '.mayhen_slideshow_particles,.mayhen_slideshow_hud,.mayhen_slideshow_audio_prompt{display:none!important}' });
    return { ctx, page };
}

const render = await openPage(`${base}?render=1`);
await render.page.waitForFunction(() => window.__mayhenRender);
await render.page.evaluate(() => window.__mayhenRender.ready);

const live = await openPage(base);
await live.page.evaluate(() => {
    window.__localNow = () => {
        const node = document.querySelector('.mayhen_slideshow_scene.is-active');
        if (!node) return null;
        const starts = node.getAnimations({ subtree: true }).map((a) => a.startTime).filter((s) => typeof s === 'number');
        return starts.length ? document.timeline.currentTime - Math.min(...starts) : null;
    };
    window.__activeIdx = () => Number(document.querySelector('.mayhen_slideshow_scene.is-active')?.dataset.slideIndex ?? -1);
});

const total = await live.page.evaluate(() => document.querySelectorAll('.mayhen_slideshow_scene').length);
const wanted = SCENES === 'all' ? Array.from({ length: total }, (_, i) => i) : SCENES.split(',').map(Number);

const cmpPage = await (await browser.newContext()).newPage();
const compare = (a, b) => cmpPage.evaluate(async ([x, y, th]) => {
    const load = (s) => new Promise((res) => { const i = new Image(); i.onload = () => res(i); i.src = `data:image/png;base64,${s}`; });
    const px = (im) => { const c = document.createElement('canvas'); c.width = im.width; c.height = im.height; const g = c.getContext('2d'); g.drawImage(im, 0, 0); return g.getImageData(0, 0, c.width, c.height).data; };
    const [ia, ib] = await Promise.all([load(x), load(y)]);
    const da = px(ia); const db = px(ib);
    let diff = 0;
    for (let i = 0; i < da.length; i += 4) {
        if (Math.abs(da[i] - db[i]) + Math.abs(da[i + 1] - db[i + 1]) + Math.abs(da[i + 2] - db[i + 2]) > th) diff += 1;
    }
    return diff / (da.length / 4);
}, [a, b, PIXEL_THRESHOLD]);

let failed = 0;
for (const k of wanted) {
    // chờ live chạy tự nhiên tới cảnh k và qua `tOffset` ms
    await live.page.waitForFunction(([idx, off]) => window.__activeIdx() === idx && (window.__localNow() ?? 0) >= off, [k, tOffset], { timeout: 120_000, polling: 20 });
    const before = await live.page.evaluate(() => window.__localNow());
    const liveShot = (await live.page.screenshot({ type: 'png' })).toString('base64');
    const after = await live.page.evaluate(() => window.__localNow());
    const elapsed = before + 20; // ảnh được lấy ngay đầu lệnh chụp, không phải giữa chừng
    void after;

    await render.page.evaluate((t) => window.__mayhenRender.seek(t), k * 3000 + elapsed);
    const renderShot = (await render.page.screenshot({ type: 'png' })).toString('base64');
    const ratio = await compare(liveShot, renderShot);
    const pass = ratio <= MAX_DIFF_RATIO;
    if (!pass) failed += 1;
    console.log(`cảnh ${String(k + 1).padStart(2)}/${total} t=+${Math.round(elapsed)}ms  lệch ${(ratio * 100).toFixed(2)}%  ${pass ? 'OK' : 'KHÁC'}`);
    if (process.env.SAVE_DIFF && (!pass || process.env.SAVE_ALL)) {
        fs.writeFileSync(`${process.env.SAVE_DIFF}/scene${k + 1}_live.png`, Buffer.from(liveShot, 'base64'));
        fs.writeFileSync(`${process.env.SAVE_DIFF}/scene${k + 1}_render.png`, Buffer.from(renderShot, 'base64'));
    }
}
await browser.close();
console.log(failed === 0 ? 'PARITY OK' : `${failed} cảnh lệch quá ngưỡng`);
process.exit(failed === 0 ? 0 : 1);

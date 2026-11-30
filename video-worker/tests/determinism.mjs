/**
 * Kiểm tra tính xác định: cùng một thời điểm phải cho ra frame gần như giống hệt dù tua theo thứ tự nào.
 * (Chromium có thể lệch tối đa vài mức sáng trên vài chục điểm ảnh SVG do raster; ngưỡng bên dưới bắt mọi sai lệch thật.)
 * Chạy: node tests/determinism.mjs "<url có ?render=1>" [t1,t2,...ms]
 */
import { chromium } from 'playwright-core';

const url = process.argv[2];
const times = (process.argv[3] || '500,2500,9800,11300,12000,20000').split(',').map(Number);
const MAX_CHANNEL_DIFF = 16; // tổng lệch 3 kênh tối đa trên 1 điểm ảnh (~2%, mắt thường không thấy)
const MAX_DIFF_RATIO = 0.005; // tối đa 0,5% điểm ảnh lệch (do raster scale của layer ảnh động)

const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || undefined, args: ['--hide-scrollbars', '--force-color-profile=srgb', '--disable-lcd-text', '--font-render-hinting=none'] });
const ctx = await browser.newContext({ viewport: { width: 1920, height: 1080 } });
const page = await ctx.newPage();
await page.goto(url, { waitUntil: 'networkidle' });
await page.waitForFunction(() => window.__mayhenRender);
await page.evaluate(() => window.__mayhenRender.ready);
if (process.env.HIDE_CANVAS) await page.addStyleTag({ content: '.mayhen_slideshow_particles{display:none!important}' });

const shot = async (t) => {
    await page.evaluate((x) => window.__mayhenRender.seek(x), t);
    return (await page.screenshot({ type: 'png' })).toString('base64');
};

const forward = [];
for (const t of times) forward.push(await shot(t));
const backward = [];
for (const t of [...times].reverse()) backward.push(await shot(t));
backward.reverse();

const cmp = await ctx.newPage();
const compare = (a, b) => cmp.evaluate(async ([x, y]) => {
    const load = (s) => new Promise((res) => { const i = new Image(); i.onload = () => res(i); i.src = `data:image/png;base64,${s}`; });
    const px = (im) => { const c = document.createElement('canvas'); c.width = im.width; c.height = im.height; const g = c.getContext('2d'); g.drawImage(im, 0, 0); return g.getImageData(0, 0, c.width, c.height).data; };
    const [ia, ib] = await Promise.all([load(x), load(y)]);
    const da = px(ia); const db = px(ib);
    let diff = 0; let max = 0;
    for (let i = 0; i < da.length; i += 4) {
        const d = Math.abs(da[i] - db[i]) + Math.abs(da[i + 1] - db[i + 1]) + Math.abs(da[i + 2] - db[i + 2]);
        if (d > 0) { diff += 1; if (d > max) max = d; }
    }
    return { ratio: diff / (da.length / 4), max };
}, [a, b]);

let ok = true;
for (let i = 0; i < times.length; i += 1) {
    const r = await compare(forward[i], backward[i]);
    const pass = r.max <= MAX_CHANNEL_DIFF && r.ratio <= MAX_DIFF_RATIO;
    ok &&= pass;
    console.log(`${String(times[i]).padStart(6)}ms lệch ${(r.ratio * 100).toFixed(4)}% điểm ảnh, max ${r.max}  ${pass ? 'OK' : 'KHÁC'}`);
}
await browser.close();
process.exit(ok ? 0 : 1);

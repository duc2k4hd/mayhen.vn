/**
 * Tách một cảnh của trình chiếu (DOM đang ở Render Mode) thành cây layer:
 *   - Layer = phần tử có animation (transform/scale/opacity/clip-path/filter) hoặc phần tử overflow cắt con.
 *   - Nội dung tĩnh của mỗi layer được raster MỘT LẦN thành bitmap (SVG foreignObject, font nhúng sẵn).
 *     Ảnh <img> dùng thẳng bitmap đã giải mã (object-fit: cover xử lý bằng vùng cắt texture).
 *   - Mỗi frame chỉ ĐỌC computed style (không raster DOM): xem sampleLayer().
 * Toàn bộ animation của slide chỉ dùng: transform, scale, opacity, clip-path: inset(), filter: blur()/brightness().
 */

const PAD = 40;
const XHTML = 'http://www.w3.org/1999/xhtml';
const TRANSPARENT_GIF = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
const FACE = /@font-face\s*\{[^}]*\}/g;

/**
 * @param {{win: Window, doc: Document, stage: HTMLElement, host: HTMLElement, width: number, height: number, scale: number, render: any}} env
 */
export function createLayerExtractor(env) {
    const { win, doc, stage, host, width: W, height: H, scale: SS, render } = env;
    const stats = { captureMs: 0, captures: 0, bitmapBytes: 0 };
    let cssPromise = null;

    /* ---------- CSS + font nhúng (một lần) ---------- */
    const toDataUri = async (url) => {
        const blob = await (await win.fetch(url)).blob();
        return new Promise((resolve) => { const r = new win.FileReader(); r.onload = () => resolve(r.result); r.readAsDataURL(blob); });
    };
    const inlineFontUrls = async (css) => {
        const urls = [...new Set([...css.matchAll(/url\((['"]?)(https?:[^)'"]+)\1\)/g)].map((m) => m[2]))];
        const map = new Map(await Promise.all(urls.map(async (u) => [u, await toDataUri(u)])));
        return css.replace(/url\((['"]?)(https?:[^)'"]+)\1\)/g, (_, _q, u) => `url(${map.get(u)})`);
    };
    const collectCss = () => {
        cssPromise ??= (async () => {
            let out = '';
            for (const sheet of doc.styleSheets) {
                try { out += [...sheet.cssRules].map((r) => r.cssText).join('\n'); } catch {
                    if (sheet.href) out += await (await win.fetch(sheet.href)).text();
                }
            }
            return inlineFontUrls(out);
        })();
        return cssPromise;
    };
    /** Chỉ nhúng @font-face của họ font thực sự dùng trong layer (giảm kích thước SVG). */
    const cssFor = (full, node) => {
        const families = new Set();
        const visit = (el) => { families.add(win.getComputedStyle(el).fontFamily.split(',')[0].replace(/["']/g, '').trim()); for (const c of el.children) visit(c); };
        visit(node.el);
        const faces = full.match(FACE) ?? [];
        const used = faces.filter((f) => { const m = /font-family:\s*["']?([^;"']+)/.exec(f); return m && families.has(m[1].trim()); });
        return full.replace(FACE, '') + used.join('\n');
    };

    /* ---------- Cây layer ---------- */
    const layoutRect = (el) => {
        let x = 0; let y = 0; let e = el;
        while (e && e !== stage) {
            x += e.offsetLeft; y += e.offsetTop;
            const op = e.offsetParent;
            // offsetLeft đo từ mép PADDING của offsetParent → cộng thêm độ dày viền của nó
            if (op && op !== stage) { x += op.clientLeft; y += op.clientTop; }
            e = op;
        }
        return { x, y, w: el.offsetWidth, h: el.offsetHeight, padding: { x: el.clientLeft, y: el.clientTop, w: el.clientWidth, h: el.clientHeight } };
    };

    const collectTargets = (sceneEl, into, threeD) => {
        for (const a of sceneEl.getAnimations({ subtree: true })) {
            const t = a.effect.target;
            if (a.effect.pseudoElement || !(t instanceof win.HTMLElement)) continue; // ::after của cảnh xử lý riêng (pseudo layer)
            into.add(t);
            if (win.getComputedStyle(t).transform.startsWith('matrix3d')) threeD?.add(t);
        }
        return into;
    };

    const buildTree = (sceneEl, targets) => {
        const set = new Set([sceneEl, ...targets]);
        for (const t of targets) {
            for (let e = t.parentElement; e && e !== sceneEl; e = e.parentElement) {
                const o = win.getComputedStyle(e).overflow;
                if (o === 'hidden' || o === 'clip') set.add(e);
            }
        }
        // Thứ tự vẽ: phần tử TĨNH nằm sau một layer động (cùng phạm vi) phải được vẽ SAU layer đó (scrim/overlay phủ lên ảnh),
        // nên thăng cấp chúng thành layer riêng thay vì gộp vào nội dung nền của cha.
        const groups = [...set];
        const containsGroup = (el) => groups.some((g) => g !== el && el.contains(g));
        const promote = new Set();
        const walk = (el) => {
            let seen = false;
            for (const c of el.children) {
                if (set.has(c)) { seen = true; walk(c); } else if (containsGroup(c)) { walk(c); seen = seen || false; } else if (seen && c.tagName !== 'path' && !(c instanceof win.SVGElement)) promote.add(c);
            }
        };
        walk(sceneEl);
        for (const p of promote) set.add(p);
        const list = [sceneEl, ...sceneEl.querySelectorAll('*')].filter((e) => set.has(e));
        const info = new Map();
        for (const el of list) {
            let p = el.parentElement;
            while (p && !set.has(p)) p = p.parentElement;
            info.set(el, { el, parent: el === sceneEl ? null : (p ? info.get(p) : null), children: [], rect: layoutRect(el), bitmap: null, afterBitmap: null, frame: null, box: null });
        }
        for (const n of info.values()) if (n.parent) n.parent.children.push(n);
        return { sceneEl, root: info.get(sceneEl), nodes: [...info.values()] };
    };

    /* ---------- Raster 1 lần / layer ---------- */
    const rasterNode = async (tree, node, css, mode) => {
        const t0 = performance.now();
        const { sceneEl } = tree;
        const shell = stage.cloneNode(false);
        const hostClone = host.cloneNode(false);
        const sceneClone = sceneEl.cloneNode(true);
        hostClone.append(sceneClone);
        shell.append(hostClone);
        shell.removeAttribute('data-ms-public-player');
        // vw/vh trong ảnh SVG theo viewport của ảnh nên phải ép kích thước sân khấu
        shell.style.cssText += `;position:relative!important;overflow:visible!important;box-shadow:none!important;background:transparent!important;width:${W}px!important;height:${H}px!important;aspect-ratio:auto!important;flex:none!important`;

        const orig = [sceneEl, ...sceneEl.querySelectorAll('*')];
        const copy = [sceneClone, ...sceneClone.querySelectorAll('*')];
        const groupSet = new Set(tree.nodes.map((n) => n.el));
        const keep = new Set();
        const mark = (el) => { keep.add(el); for (const c of el.children) if (!groupSet.has(c)) mark(c); };
        if (mode !== 'content') keep.add(node.el); else mark(node.el);
        const ancestors = new Set();
        for (let e = node.el.parentElement; e; e = e.parentElement) { ancestors.add(e); if (e === sceneEl) break; }
        const keepsFilter = win.getComputedStyle(node.el).filter.includes('drop-shadow');

        copy.forEach((c, i) => {
            const o = orig[i];
            if (!keep.has(o)) {
                c.style.setProperty('visibility', 'hidden', 'important');
                if (c.tagName === 'IMG') c.setAttribute('src', TRANSPARENT_GIF);
            } else {
                c.style.setProperty('visibility', 'visible', 'important');
                c.setAttribute('data-hy-keep', '');
                if (o === node.el) c.setAttribute('data-hy-self', '');
                if (mode === 'mask' && o === node.el) {
                    for (const [p, v] of [['background', '#000'], ['box-shadow', 'none'], ['border-color', 'transparent'], ['color', 'transparent'], ['text-shadow', 'none']]) c.style.setProperty(p, v, 'important');
                } else if (mode !== 'content' && o === node.el) {
                    for (const [p, v] of [['background', 'none'], ['box-shadow', 'none'], ['border-color', 'transparent'], ['color', 'transparent'], ['text-shadow', 'none']]) c.style.setProperty(p, v, 'important');
                }
            }
            c.style.setProperty('animation', 'none', 'important');
            c.style.setProperty('transition', 'none', 'important');
            if (o === node.el || ancestors.has(o)) {
                for (const p of ['transform', 'translate', 'rotate', 'scale', 'clip-path']) c.style.setProperty(p, 'none', 'important');
                c.style.setProperty('opacity', '1', 'important');
                c.style.setProperty('overflow', o === node.el ? win.getComputedStyle(o).overflow : 'visible', 'important');
                if (!(o === node.el && keepsFilter)) c.style.setProperty('filter', 'none', 'important');
            }
        });
        const pseudoCss = '*{backdrop-filter:none!important;-webkit-backdrop-filter:none!important}' // backdrop-filter phụ thuộc nền phía sau nên không thể bake vào texture tĩnh
            + '*:not([data-hy-keep])::before,*:not([data-hy-keep])::after{content:none!important;display:none!important}'
            + ((mode === 'content' && node.isolate && node.maskImage) ? '[data-hy-self]{-webkit-mask-image:none!important;mask-image:none!important}' : '')
            + ((mode === 'content' || mode === 'mask') ? '[data-hy-self]::before,[data-hy-self]::after{display:none!important}' : (mode === 'before' ? '[data-hy-self]::after{display:none!important}' : '[data-hy-self]::before{display:none!important}'))
            + ((node.el === sceneEl && mode === 'after') ? '' : '.mayhen_slideshow_scene::after{display:none!important}');

        const r = node.rect;
        // ::after của cảnh (light-leak): hộp inset -10% so với cảnh; còn lại: hộp phần tử + PAD cho bóng đổ
        const region = (node.el === sceneEl && mode === 'after') ? { x: r.x - W * 0.1, y: r.y - H * 0.1, w: W * 1.2, h: H * 1.2 } : { x: r.x - PAD, y: r.y - PAD, w: r.w + PAD * 2, h: r.h + PAD * 2 };
        const bx = region.x; const by = region.y; const bw = region.w; const bh = region.h;
        const box = { x: bx - r.x, y: by - r.y, w: bw, h: bh };
        const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${Math.ceil(bw * SS)}" height="${Math.ceil(bh * SS)}" viewBox="${bx} ${by} ${bw} ${bh}">`
            + `<foreignObject x="0" y="0" width="${W}" height="${H}"><div xmlns="${XHTML}" style="width:${W}px;height:${H}px;position:relative"><style>${css}${pseudoCss}</style>`
            + new win.XMLSerializer().serializeToString(shell) + '</div></foreignObject></svg>';

        const img = new win.Image();
        img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg); // blob: URL làm canvas bị tainted trên Chrome
        await img.decode();
        const cv = new OffscreenCanvas(Math.ceil(bw * SS), Math.ceil(bh * SS));
        cv.getContext('2d').drawImage(img, 0, 0);
        const bitmap = await createImageBitmap(cv);
        stats.captureMs += performance.now() - t0;
        stats.captures += 1;
        stats.bitmapBytes += bitmap.width * bitmap.height * 4;
        return { bitmap, box };
    };

    /** Lớp phủ tĩnh của sân khấu (stage::before, z-index 5: ánh sáng dịu phủ lên mọi cảnh). */
    async function rasterStageOverlay() {
        const css = await collectCss();
        const shell = stage.cloneNode(false);
        shell.removeAttribute('data-ms-public-player');
        shell.style.cssText += `;position:relative!important;overflow:visible!important;box-shadow:none!important;background:transparent!important;width:${W}px!important;height:${H}px!important;aspect-ratio:auto!important;flex:none!important`;
        const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${Math.ceil(W * SS)}" height="${Math.ceil(H * SS)}" viewBox="0 0 ${W} ${H}"><foreignObject x="0" y="0" width="${W}" height="${H}"><div xmlns="${XHTML}" style="width:${W}px;height:${H}px;position:relative"><style>${css.replace(FACE, '')}.mayhen_slideshow_stage::after{display:none!important}</style>` + new win.XMLSerializer().serializeToString(shell) + '</div></foreignObject></svg>';
        const img = new win.Image();
        img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
        await img.decode();
        const cv = new OffscreenCanvas(Math.ceil(W * SS), Math.ceil(H * SS));
        cv.getContext('2d').drawImage(img, 0, 0);
        const color = win.getComputedStyle(stage).backgroundColor;
        return { bitmap: await createImageBitmap(cv), color };
    }

    /** Vùng cắt (pixel ảnh gốc) tương ứng object-fit: cover + object-position. */
    const coverFrame = (img) => {
        const bw = img.offsetWidth; const bh = img.offsetHeight; const iw = img.naturalWidth; const ih = img.naturalHeight;
        const k = Math.max(bw / iw, bh / ih);
        const [ox = '50%', oy = '50%'] = win.getComputedStyle(img).objectPosition.split(' ');
        const offX = (bw - iw * k) * (parseFloat(ox) / 100); const offY = (bh - ih * k) * (parseFloat(oy) / 100);
        return { x: -offX / k, y: -offY / k, w: bw / k, h: bh / k };
    };

    const timeline = () => render.timeline;

    /** Chuẩn bị layer của cảnh idx (gọi lười, trong lúc đang xuất để giữ RAM thấp). */
    async function prepareScene(idx) {
        const { start, dur } = timeline()[idx];
        const sceneEl = host.children[idx];
        // Liệt kê phần tử có animation ở CẢ giai đoạn vào cảnh và giai đoạn cuối cảnh (màn khép `is-outro` mới sinh animation của veil/frame)
        const targets = new Set();
        const threeD = new Set();
        await render.seek(start + 900);
        collectTargets(sceneEl, targets, threeD);
        await render.seek(start + Math.max(1000, dur - 250));
        collectTargets(sceneEl, targets, threeD);
        const tree = buildTree(sceneEl, targets);
        // Nhóm cô lập (render-to-texture): phần tử có mask-image hoặc transform 3D/perspective — hiệu ứng áp lên CẢ nhóm (nội dung + layer con)
        for (const node of tree.nodes) {
            const cs = win.getComputedStyle(node.el);
            node.maskImage = cs.maskImage && cs.maskImage !== 'none';
            node.is3d = threeD.has(node.el);
            node.isolate = node.el !== sceneEl && (node.maskImage || node.is3d);
        }
        const fullCss = await collectCss();
        for (const node of tree.nodes) {
            if (node.el.tagName === 'IMG') {
                await node.el.decode().catch(() => {});
                node.bitmap = await createImageBitmap(node.el);
                node.box = { x: 0, y: 0, w: node.rect.w, h: node.rect.h };
                node.frame = coverFrame(node.el);
                stats.bitmapBytes += node.bitmap.width * node.bitmap.height * 4;
                continue;
            }
            const css = cssFor(fullCss, node);
            if (node.isolate && node.maskImage) {
                // Mặt nạ: raster phần tử nền đen có mask-image → kênh alpha chính là mặt nạ; đảo alpha để dùng làm "tẩy" (erase) trong nhóm
                const m = await rasterNode(tree, node, css, 'mask');
                const inv = new OffscreenCanvas(m.bitmap.width, m.bitmap.height);
                const g = inv.getContext('2d');
                g.fillStyle = '#fff'; g.fillRect(0, 0, inv.width, inv.height);
                g.globalCompositeOperation = 'destination-out'; g.drawImage(m.bitmap, 0, 0);
                node.maskInv = { bitmap: await createImageBitmap(inv), box: m.box };
                m.bitmap.close();
            }
            const content = await rasterNode(tree, node, css, 'content');
            node.bitmap = content.bitmap;
            node.box = content.box;
            // ::before / ::after thành layer riêng (có thể có animation riêng: sgWashOut, light-leak...), vẽ trước/sau layer con
            node.pseudos = {};
            for (const which of ['before', 'after']) {
                const ps = win.getComputedStyle(node.el, `::${which}`);
                if (ps.content === 'none' || ps.display === 'none') continue;
                const made = await rasterNode(tree, node, css, which);
                node.pseudos[which] = { bitmap: made.bitmap, box: made.box };
            }
        }
        return tree;
    }

    /* ---------- Lấy mẫu style mỗi frame ---------- */
    const px = (v, base) => (String(v).endsWith('%') ? (parseFloat(v) / 100) * base : parseFloat(v) || 0);
    const parseInset = (cp, w, h) => {
        const m = /inset\(([^)]*)\)/.exec(cp);
        if (!m) return null;
        const parts = m[1].replace(/round.*/, '').trim().split(/\s+/);
        const [t, r, b, l] = [parts[0], parts[1] ?? parts[0], parts[2] ?? parts[0], parts[3] ?? parts[1] ?? parts[0]];
        return { t: px(t, h), r: px(r, w), b: px(b, h), l: px(l, w) };
    };

    /** Ma trận cục bộ của layer so với layer cha: T(layout) · T(o) · translate · rotate · scale · transform · T(-o). */
    function sampleLayer(node) {
        const cs = win.getComputedStyle(node.el);
        const { w, h } = node.rect;
        const o = cs.transformOrigin.split(' ').map(parseFloat);
        let m = new win.DOMMatrix();
        if (node.parent) m = m.translate(node.rect.x - node.parent.rect.x, node.rect.y - node.parent.rect.y);
        else m = m.translate(node.rect.x, node.rect.y);
        m = m.translate(o[0], o[1]);
        if (cs.translate && cs.translate !== 'none') { const [tx, ty = '0'] = cs.translate.split(' '); m = m.translate(px(tx, w), px(ty, h)); }
        if (cs.rotate && cs.rotate !== 'none') m = m.rotate(parseFloat(cs.rotate));
        if (cs.scale && cs.scale !== 'none') { const [sx, sy = sx] = cs.scale.split(' ').map(parseFloat); m = m.scale(sx, sy); }
        if (cs.transform && cs.transform !== 'none') m = m.multiply(new win.DOMMatrix(cs.transform));
        m = m.translate(-o[0], -o[1]);

        // filter theo thứ tự CSS: brightness/contrast/saturate/sepia/grayscale → ma trận màu; blur → bán kính.
        // (drop-shadow tĩnh đã nằm sẵn trong texture)
        const colorOps = [];
        let blur = 0;
        for (const f of cs.filter.matchAll(/(brightness|contrast|saturate|sepia|grayscale|blur)\(([^)]+)\)/g)) {
            const v = parseFloat(f[2]);
            const partial = f[1] === 'sepia' || f[1] === 'grayscale';
            if (f[1] === 'blur') blur = Math.max(blur, v);
            else if (Math.abs(v - (partial ? 0 : 1)) > 0.003) colorOps.push([f[1], partial ? Math.min(1, v) : v]);
        }
        const overflowHidden = cs.overflow === 'hidden' || cs.overflow === 'clip';
        return {
            corners: node.is3d ? projectCorners(node, cs, o) : null,
            pseudos: samplePseudos(node),
            matrix: [m.a, m.b, m.c, m.d, m.e, m.f],
            alpha: parseFloat(cs.opacity),
            colorOps,
            blur,
            inset: parseInset(cs.clipPath, w, h),
            // overflow: hidden cắt theo vùng PADDING (bỏ viền), bo góc trong = bán kính ngoài - độ dày viền
            clipChildren: overflowHidden ? { rect: node.rect.padding, radius: Math.max(0, (parseFloat(cs.borderTopLeftRadius) || 0) - node.rect.padding.x) } : null,
            screen: cs.mixBlendMode === 'screen',
        };
    }

    /**
     * Layer 3D: ma trận đầy đủ = Tp · T(layout) · T(o) · transform(4×4) · T(-o) với Tp là phối cảnh của phần tử cha có `perspective`.
     * Trả 4 góc (TL, TR, BR, BL) của hộp nội dung đã chiếu, trong toạ độ của layer cha → PerspectiveMesh vẽ trực tiếp.
     */
    function projectCorners(node, cs, o) {
        let persp = null;
        for (let e = node.el.parentElement; e && e !== host; e = e.parentElement) {
            const pcs = win.getComputedStyle(e);
            if (pcs.perspective !== 'none') {
                const r = layoutRect(e);
                const po = pcs.perspectiveOrigin.split(' ').map(parseFloat);
                const base = node.parent?.rect ?? { x: 0, y: 0 };
                persp = { d: parseFloat(pcs.perspective), ox: r.x - base.x + po[0], oy: r.y - base.y + po[1] };
                break;
            }
        }
        let tp = new win.DOMMatrix();
        if (persp) {
            const pm = new win.DOMMatrix();
            pm.m34 = -1 / persp.d; // perspective(d); phải NHÂN (T(o)·P·T(-o)) chứ không gán m34 lên ma trận đã có tịnh tiến
            tp = new win.DOMMatrix().translate(persp.ox, persp.oy).multiply(pm).translate(-persp.ox, -persp.oy);
        }
        let l = new win.DOMMatrix();
        if (node.parent) l = l.translate(node.rect.x - node.parent.rect.x, node.rect.y - node.parent.rect.y);
        else l = l.translate(node.rect.x, node.rect.y);
        l = l.translate(o[0], o[1]);
        const { w: bw0, h: bh0 } = node.rect;
        if (cs.translate && cs.translate !== 'none') { const [tx, ty = '0'] = cs.translate.split(' '); l = l.translate(px(tx, bw0), px(ty, bh0)); }
        if (cs.rotate && cs.rotate !== 'none') l = l.rotate(parseFloat(cs.rotate));
        if (cs.scale && cs.scale !== 'none') { const [sx, sy = sx] = cs.scale.split(' ').map(parseFloat); l = l.scale(sx, sy); }
        if (cs.transform && cs.transform !== 'none') l = l.multiply(new win.DOMMatrix(cs.transform));
        l = l.translate(-o[0], -o[1]);
        const total = tp.multiply(l);
        const { x, y, w, h } = node.box;
        return [[x, y], [x + w, y], [x + w, y + h], [x, y + h]].flatMap(([px0, py0]) => {
            const p = total.transformPoint(new win.DOMPoint(px0, py0, 0, 1));
            return [p.x / p.w, p.y / p.w];
        });
    }

    /** Mẫu ::before/::after của layer: transform quanh gốc của chính pseudo-element (toạ độ cục bộ của layer) + opacity. */
    function samplePseudos(node) {
        const out = {};
        for (const which of ['before', 'after']) {
            if (!node.pseudos?.[which]) continue;
            const ps = win.getComputedStyle(node.el, `::${which}`);
            const o = ps.transformOrigin.split(' ').map(parseFloat);
            const px0 = (parseFloat(ps.left) || 0) + o[0];
            const py0 = (parseFloat(ps.top) || 0) + o[1];
            let m = new win.DOMMatrix().translate(px0, py0);
            if (ps.translate && ps.translate !== 'none') { const [tx, ty = '0'] = ps.translate.split(' '); m = m.translate(parseFloat(tx) || 0, parseFloat(ty) || 0); }
            if (ps.rotate && ps.rotate !== 'none') m = m.rotate(parseFloat(ps.rotate));
            if (ps.scale && ps.scale !== 'none') { const [sx, sy = sx] = ps.scale.split(' ').map(parseFloat); m = m.scale(sx, sy); }
            if (ps.transform && ps.transform !== 'none') m = m.multiply(new win.DOMMatrix(ps.transform));
            m = m.translate(-px0, -py0);
            out[which] = { matrix: [m.a, m.b, m.c, m.d, m.e, m.f], alpha: parseFloat(ps.opacity) };
        }
        return out;
    }

    return { prepareScene, sampleLayer, rasterStageOverlay, stats };
}

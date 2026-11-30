/**
 * Bộ ghép layer bằng PixiJS (WebGL): mỗi layer của cảnh là một Container (transform/opacity/mask/filter) chứa
 * Sprite nội dung tĩnh (texture cache 1 lần), container con và Sprite ::after. Mỗi frame chỉ cập nhật thuộc tính
 * từ mẫu style của DOM rồi render; frame GPU được Mediabunny/WebCodecs lấy thẳng từ canvas (không đọc về CPU).
 */
import { Application, BlurFilter, CanvasSource, ColorMatrixFilter, Container, Graphics, Matrix, PerspectiveMesh, Rectangle, RenderTexture, Sprite, Texture } from 'pixi.js';

/** Ma trận 4×5 (Pixi: offset trong khoảng 0..1) cho chuỗi filter màu CSS theo đúng công thức của đặc tả Filter Effects. */
function cssColorMatrix(ops) {
    const rows = (m3, off = 0) => [m3[0], m3[1], m3[2], 0, off, m3[3], m3[4], m3[5], 0, off, m3[6], m3[7], m3[8], 0, off, 0, 0, 0, 1, 0];
    const compose = (a, b) => { // áp b trước rồi a
        const out = new Array(20).fill(0);
        for (let r = 0; r < 4; r += 1) {
            for (let col = 0; col < 5; col += 1) {
                let sum = col === 4 ? a[r * 5 + 4] : 0;
                for (let k = 0; k < 4; k += 1) sum += a[r * 5 + k] * b[k * 5 + col];
                out[r * 5 + col] = sum;
            }
        }
        return out;
    };
    let m = rows([1, 0, 0, 0, 1, 0, 0, 0, 1]);
    for (const [op, v] of ops) {
        let f;
        if (op === 'brightness') f = rows([v, 0, 0, 0, v, 0, 0, 0, v]);
        else if (op === 'contrast') f = rows([v, 0, 0, 0, v, 0, 0, 0, v], 0.5 - 0.5 * v);
        else if (op === 'saturate') f = rows([0.213 + 0.787 * v, 0.715 - 0.715 * v, 0.072 - 0.072 * v, 0.213 - 0.213 * v, 0.715 + 0.285 * v, 0.072 - 0.072 * v, 0.213 - 0.213 * v, 0.715 - 0.715 * v, 0.072 + 0.928 * v]);
        else if (op === 'sepia') { const i = 1 - v; f = rows([0.393 + 0.607 * i, 0.769 - 0.769 * i, 0.189 - 0.189 * i, 0.349 - 0.349 * i, 0.686 + 0.314 * i, 0.168 - 0.168 * i, 0.272 - 0.272 * i, 0.534 - 0.534 * i, 0.131 + 0.869 * i]); }
        else if (op === 'grayscale') { const i = 1 - v; f = rows([0.2126 + 0.7874 * i, 0.7152 - 0.7152 * i, 0.0722 - 0.0722 * i, 0.2126 - 0.2126 * i, 0.7152 + 0.2848 * i, 0.0722 - 0.0722 * i, 0.2126 - 0.2126 * i, 0.7152 - 0.7152 * i, 0.0722 + 0.9278 * i]); }
        else continue;
        m = compose(f, m);
    }
    return m;
}

export async function createCompositor({ width, height, scale, canvas }) {
    const app = new Application();
    await app.init({
        canvas,
        width,
        height,
        resolution: scale,
        autoDensity: false,
        antialias: false,
        backgroundColor: 0x000000,
        backgroundAlpha: 1,
        preference: 'webgl',
        autoStart: false,
        preserveDrawingBuffer: true,
        powerPreference: 'high-performance',
    });

    const sceneViews = new Set();
    const isolatedViews = [];
    let particleSprite = null;
    let overlaySprite = null;
    let overlayTexture = null;
    let particleTexture = null;

    const makeSprite = (bitmap, box, frame) => {
        const base = Texture.from(bitmap);
        const texture = frame ? new Texture({ source: base.source, frame: new Rectangle(frame.x, frame.y, frame.w, frame.h) }) : base;
        const sprite = new Sprite(texture);
        sprite.position.set(box.x, box.y);
        sprite.width = box.w;
        sprite.height = box.h;
        return { sprite, texture, base };
    };

    /** Dựng cây Container cho một cảnh đã tách layer. */
    function buildScene(tree) {
        const views = new Map();
        const textures = [];

        const make = (node) => {
            // wrap: container chứa [container layer, mask inset]. Mask KHÔNG được là con của chính container nó cắt (PixiJS rò rỉ mask sang layer sau).
            const wrap = new Container();
            const body = new Container(); // nội dung + ::before + layer con + ::after của layer
            let container = body; // container nhận transform/opacity/mask/filter của layer
            const kids = new Container();
            const view = { node, wrap, container, body, kids, filters: null, insetMask: null, content: null, after: null, colorMatrix: null, blurFilter: null };
            if (node.isolate) {
                // Nhóm cô lập: vẽ body vào RenderTexture (có thể kèm mặt nạ tẩy), rồi hiển thị bằng Sprite/PerspectiveMesh mang transform của layer
                const { x, y, w, h } = node.box;
                const rt = RenderTexture.create({ width: Math.ceil(w), height: Math.ceil(h), resolution: scale });
                body.position.set(-x, -y);
                container = new Container();
                const proxy = node.is3d
                    ? new PerspectiveMesh({ texture: rt, verticesX: 12, verticesY: 12, x0: x, y0: y, x1: x + w, y1: y, x2: x + w, y2: y + h, x3: x, y3: y + h })
                    : new Sprite(rt);
                if (!node.is3d) proxy.position.set(x, y);
                container.addChild(proxy);
                Object.assign(view, { container, rt, proxy });
                isolatedViews.push(view);
            }
            wrap.addChild(container);

            if (node.bitmap) {
                const made = makeSprite(node.bitmap, node.box, node.frame);
                view.content = made.sprite;
                textures.push(made.texture, made.base);
                body.addChild(made.sprite);
            }
            // thứ tự vẽ CSS: nội dung → ::before → layer con → ::after (mỗi pseudo có container riêng để áp transform/opacity riêng)
            const addPseudo = (which) => {
                const p = node.pseudos?.[which];
                if (!p) return;
                const made = makeSprite(p.bitmap, p.box);
                const pw = new Container();
                pw.addChild(made.sprite);
                view[which + 'Wrap'] = pw;
                textures.push(made.texture, made.base);
                body.addChild(pw);
            };
            addPseudo('before');
            body.addChild(kids);
            addPseudo('after');
            if (node.maskInv) {
                const made = makeSprite(node.maskInv.bitmap, node.maskInv.box);
                made.sprite.blendMode = 'erase'; // đảo alpha mặt nạ → tẩy phần ngoài vùng hiển thị của mask-image
                textures.push(made.texture, made.base);
                body.addChild(made.sprite);
            }
            views.set(node, view);
            for (const child of node.children) kids.addChild(make(child).wrap);
            return view;
        };
        const rootView = make(tree.root);
        const view = { tree, views, root: rootView, textures };
        sceneViews.add(view);
        return view;
    }

    /** Áp mẫu style của frame hiện tại lên cây Container. */
    function updateScene(sceneView, samples) {
        for (const [node, v] of sceneView.views) {
            const s = samples.get(node);
            if (!s) continue;
            const [a, b, c, d, e, f] = s.matrix;
            if (v.node.is3d && s.corners) {
                // 3D: các góc đã gồm toàn bộ phép chiếu (trong toạ độ layer cha) nên container giữ ma trận đơn vị
                v.container.setFromMatrix(new Matrix(1, 0, 0, 1, 0, 0));
                const k = s.corners;
                v.proxy.setCorners(k[0], k[1], k[2], k[3], k[4], k[5], k[6], k[7]);
            } else {
                v.container.setFromMatrix(new Matrix(a, b, c, d, e, f));
            }
            v.wrap.visible = s.alpha > 0.002;
            v.container.alpha = s.alpha;
            v.container.visible = s.alpha > 0.002;

            if (v.content) v.content.blendMode = s.screen ? 'screen' : 'normal';
            for (const which of ['before', 'after']) {
                const pw = v[which + 'Wrap'];
                const ps = s.pseudos?.[which];
                if (!pw || !ps) continue;
                const [pa, pb, pc, pd, pe, pf] = ps.matrix;
                pw.setFromMatrix(new Matrix(pa, pb, pc, pd, pe, pf));
                pw.alpha = ps.alpha;
            }

            // overflow: hidden → cắt các layer con (bo góc theo border-radius)
            if (s.clipChildren && !v.childMask) {
                const pr = s.clipChildren.rect;
                const g = new Graphics().roundRect(pr.x, pr.y, pr.w, pr.h, s.clipChildren.radius).fill(0xffffff);
                v.body.addChild(g);
                v.kids.mask = g;
                v.childMask = g;
            }

            // clip-path: inset() động → mask hình chữ nhật đơn vị, chỉ đổi position/scale mỗi frame
            if (s.inset) {
                if (!v.insetMask) {
                    v.insetMask = new Graphics().rect(0, 0, 1, 1).fill(0xffffff);
                    v.insetMask.alpha = 0; // mask nằm trong display list (để có transform) nhưng alpha 0 nên không bị vẽ ra như nội dung; stencil không phụ thuộc alpha
                    v.wrap.addChild(v.insetMask);
                }
                const { t, r, b: bt, l } = s.inset;
                const sw = Math.max(0, node.rect.w - l - r); const sh = Math.max(0, node.rect.h - t - bt);
                // mask là anh em của container (không phải con) nên ở không gian của cha: M · [sw 0 0 sh l t]
                v.insetMask.setFromMatrix(new Matrix(a * sw, b * sw, c * sh, d * sh, a * l + c * t + e, b * l + d * t + f));
                v.container.mask = v.insetMask;
            } else if (v.container.mask === v.insetMask && v.insetMask) {
                v.container.mask = null;
            }

            // filter: màu (brightness/contrast/saturate/sepia/grayscale) + blur, chỉ bật khi khác mặc định
            const filters = [];
            if (s.colorOps.length) {
                v.colorMatrix ??= new ColorMatrixFilter();
                v.colorMatrix.matrix = cssColorMatrix(s.colorOps);
                filters.push(v.colorMatrix);
            }
            if (s.blur > 0.05) {
                v.blurFilter ??= new BlurFilter({ strength: s.blur, quality: 3, resolution: scale });
                v.blurFilter.strength = s.blur;
                filters.push(v.blurFilter);
            }
            v.container.filters = filters.length ? filters : null;
        }
    }

    /** Giải phóng GPU hoãn tới SAU lần render kế tiếp: huỷ texture đang còn bind trong frame vừa vẽ gây cảnh báo/lỗi. */
    const pendingDispose = [];

    function destroyScene(sceneView) {
        sceneViews.delete(sceneView);
        app.stage.removeChild(sceneView.root.wrap);
        const isolated = [];
        for (const v of sceneView.views.values()) {
            if (!v.rt) continue;
            isolatedViews.splice(isolatedViews.indexOf(v), 1);
            isolated.push(v);
        }
        const textures = [...sceneView.textures];
        const nodes = sceneView.tree.nodes;
        const root = sceneView.root.wrap;
        pendingDispose.push(() => {
            for (const v of isolated) { v.rt.destroy(true); v.body.destroy({ children: true }); }
            root.destroy({ children: true });
            for (const t of textures) t.destroy(false);
            for (const base of new Set(textures.map((t) => t.source))) base?.destroy?.();
            for (const node of nodes) {
                node.bitmap?.close?.(); node.pseudos?.before?.bitmap?.close?.(); node.pseudos?.after?.bitmap?.close?.(); node.maskInv?.bitmap?.close?.();
                node.bitmap = null; node.pseudos = null; node.maskInv = null;
            }
        });
    }

    function flushDispose() {
        while (pendingDispose.length) pendingDispose.shift()();
    }

    function setParticleCanvas(particleCanvas, w, h) {
        if (!particleCanvas?.width) return;
        // canvas thuộc window của iframe nên Texture.from (kiểm tra instanceof) không nhận ra → tạo CanvasSource tường minh
        particleTexture = new Texture({ source: new CanvasSource({ resource: particleCanvas, width: particleCanvas.width, height: particleCanvas.height }) });
        particleSprite = new Sprite(particleTexture);
        particleSprite.width = w;
        particleSprite.height = h;
    }

    /** Lớp phủ tĩnh của sân khấu (stage::before) + màu nền sân khấu. */
    function setStageOverlay({ bitmap, color }, w, h) {
        const m = /rgba?\((\d+),\s*(\d+),\s*(\d+)/.exec(color);
        if (m) app.renderer.background.color = (Number(m[1]) << 16) | (Number(m[2]) << 8) | Number(m[3]);
        overlayTexture = Texture.from(bitmap);
        overlaySprite = new Sprite(overlayTexture);
        overlaySprite.width = w;
        overlaySprite.height = h;
    }

    /** Vẽ frame: các cảnh (cũ→mới) + lớp phủ sân khấu + lớp hạt trên cùng. */
    function render(visible) {
        app.stage.removeChildren();
        for (const v of visible) app.stage.addChild(v.root.wrap);
        if (overlaySprite) app.stage.addChild(overlaySprite);
        if (particleSprite) {
            particleTexture.source.update(); // engine đã vẽ hạt frame này vào canvas 2D
            app.stage.addChild(particleSprite);
        }
        // vẽ các nhóm cô lập (mask-image / 3D) vào RenderTexture của chúng, con trước cha
        for (let i = isolatedViews.length - 1; i >= 0; i -= 1) {
            const iv = isolatedViews[i];
            app.renderer.render({ container: iv.body, target: iv.rt, clear: true, clearColor: [0, 0, 0, 0] });
        }
        app.renderer.render({ container: app.stage });
        flushDispose(); // frame đã vẽ xong → an toàn để giải phóng texture của cảnh cũ
    }

    function destroy() {
        for (const v of [...sceneViews]) destroyScene(v);
        app.stage.removeChildren();
        app.renderer.render({ container: app.stage }); // vẽ khung trống để nhả mọi texture đang bind trước khi huỷ
        flushDispose();
        particleTexture?.destroy(true);
        overlayTexture?.destroy(true);
        app.destroy(false, { children: true, texture: true });
    }

    return { app, canvas: app.canvas, buildScene, updateScene, destroyScene, setParticleCanvas, setStageOverlay, render, destroy };
}

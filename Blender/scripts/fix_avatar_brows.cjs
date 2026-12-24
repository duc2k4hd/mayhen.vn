/**
 * Sửa lông mày của nhân vật đám cưới 3D ngay trong GLB (không cần Blender).
 *
 * Ảnh da gốc có lông mày màu nhạt/kẻ sọc, script dựng nhân vật lại vẽ thêm một đôi
 * mày đen cao hơn, thành hai lớp. Công cụ này tô lại nền da rồi vẽ một đôi mày đúng chỗ.
 * Toạ độ tính theo ảnh 600x600 (UV của Ready Player Me giống nhau giữa các nhân vật).
 *
 *   node Blender/scripts/fix_avatar_brows.cjs        (cần Chrome đã cài trên máy)
 *   python Blender/scripts/compress_venue_glb.py public/assets/virtual-venues/avatars/*.glb
 */
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '../..');
const { chromium } = require(path.join(root, 'node_modules/playwright-core'));
const directory = path.join(root, 'public/assets/virtual-venues/avatars');

const SHAPES = {
    female: { erase: [200, 138, 284, 179], brow: [[270, 174], [240, 156], [211, 169]], width: 7.5 },
    male: { erase: [208, 138, 294, 188], brow: [[283, 182], [252, 168], [219, 176]], width: 10 },
};

function paint({ source, mime, shape }) {
    return (async () => {
        const bitmap = await createImageBitmap(await (await fetch(`data:${mime};base64,${source}`)).blob());
        const canvas = document.createElement('canvas');
        canvas.width = bitmap.width;
        canvas.height = bitmap.height;
        const context = canvas.getContext('2d');
        context.drawImage(bitmap, 0, 0);
        const k = bitmap.width / 600;
        const [x0, y0, x1, y1] = shape.erase;
        const mirrored = [[x0, x1], [600 - x1, 600 - x0]];

        // Tô nền da: chỉ thay điểm ảnh lệch màu so với da phía trên (hai lớp mày cũ).
        // Không lấy mẫu phía dưới vì đó là mí mắt.
        for (const [left, right] of mirrored) {
            const px = Math.round(left * k);
            const py = Math.round(y0 * k);
            const width = Math.round((right - left) * k);
            const height = Math.round((y1 - y0) * k);
            const region = context.getImageData(px, py, width, height);
            const data = region.data;
            const feather = Math.max(2, Math.round(6 * k));
            const spread = Math.max(2, Math.round(10 * k));
            const skin = [];
            for (let x = 0; x < width; x++) {
                const sum = [0, 0, 0];
                let count = 0;
                for (let dx = Math.max(0, x - spread); dx <= Math.min(width - 1, x + spread); dx++, count++) {
                    for (let c = 0; c < 3; c++) sum[c] += data[dx * 4 + c];
                }
                skin.push(sum.map((value) => value / count));
            }
            for (let x = 0; x < width; x++) {
                const edge = Math.min(1, Math.min(x, width - 1 - x) / feather);
                for (let y = 1; y < height; y++) {
                    const i = (y * width + x) * 4;
                    const difference = Math.max(...skin[x].map((value, c) => Math.abs(data[i + c] - value)));
                    const amount = edge * Math.min(1, (height - y) / feather) * Math.min(1, Math.max(0, difference - 6) / 10);
                    for (let c = 0; c < 3; c++) data[i + c] += (skin[x][c] - data[i + c]) * amount;
                }
            }
            context.putImageData(region, px, py);
        }

        // Vẽ mày: đầu mày đậm, đuôi thon dần.
        context.filter = `blur(${0.7 * k}px)`;
        context.lineCap = 'round';
        const [start, control, end] = shape.brow;
        for (const mirror of [false, true]) {
            const X = (v) => (mirror ? 600 - v : v) * k;
            const point = (t, axis) => (1 - t) ** 2 * start[axis] + 2 * (1 - t) * t * control[axis] + t * t * end[axis];
            for (let step = 0; step < 24; step++) {
                const a = step / 24;
                const b = (step + 1) / 24;
                context.beginPath();
                context.moveTo(X(point(a, 0)), point(a, 1) * k);
                context.lineTo(X(point(b, 0)), point(b, 1) * k);
                context.lineWidth = shape.width * (1 - 0.65 * a) * k;
                context.strokeStyle = 'rgba(52, 35, 27, 0.55)';
                context.stroke();
            }
        }
        return canvas.toDataURL('image/webp', 0.95).split(',')[1];
    })();
}

function rebuild(gltf, binary, replacedView, replacement) {
    const chunks = [];
    let offset = 0;
    gltf.bufferViews.forEach((view, index) => {
        const start = view.byteOffset || 0;
        const bytes = index === replacedView ? replacement : binary.subarray(start, start + view.byteLength);
        const padding = (4 - (bytes.length % 4)) % 4;
        view.byteOffset = offset;
        view.byteLength = bytes.length;
        chunks.push(bytes, Buffer.alloc(padding));
        offset += bytes.length + padding;
    });
    gltf.buffers[0].byteLength = offset;

    const text = Buffer.from(JSON.stringify(gltf), 'utf8');
    const json = Buffer.concat([text, Buffer.alloc((4 - (text.length % 4)) % 4, 0x20)]);
    const header = Buffer.alloc(20);
    header.write('glTF', 0);
    header.writeUInt32LE(2, 4);
    header.writeUInt32LE(28 + json.length + offset, 8);
    header.writeUInt32LE(json.length, 12);
    header.write('JSON', 16);
    const binaryHeader = Buffer.alloc(8);
    binaryHeader.writeUInt32LE(offset, 0);
    binaryHeader.write('BIN\0', 4);
    return Buffer.concat([header, json, binaryHeader, ...chunks]);
}

(async () => {
    const browser = await chromium.launch({ channel: 'chrome' });
    const page = await browser.newPage();
    for (const name of fs.readdirSync(directory).filter((file) => file.endsWith('.glb'))) {
        const file = path.join(directory, name);
        const data = fs.readFileSync(file);
        const jsonLength = data.readUInt32LE(12);
        const gltf = JSON.parse(data.subarray(20, 20 + jsonLength));
        const binary = data.subarray(28 + jsonLength);
        const material = gltf.materials.find((m) => /skin/i.test(m.name) && m.pbrMetallicRoughness?.baseColorTexture);
        if (!material || gltf.asset.extras?.browsFixed) {
            console.log('bỏ qua', name);
            continue;
        }
        const texture = gltf.textures[material.pbrMetallicRoughness.baseColorTexture.index];
        const image = gltf.images[texture.source ?? texture.extensions.EXT_texture_webp.source];
        const view = gltf.bufferViews[image.bufferView];
        const start = view.byteOffset || 0;
        const female = /^(lady_|role_bride|role_receptionist|role_usher|staff_waiter_female|parent_\w+_mother)/.test(name);
        const painted = await page.evaluate(paint, {
            source: binary.subarray(start, start + view.byteLength).toString('base64'),
            mime: image.mimeType,
            shape: female ? SHAPES.female : SHAPES.male,
        });
        image.mimeType = 'image/webp';
        gltf.asset.extras = { ...gltf.asset.extras, browsFixed: true };
        fs.writeFileSync(file, rebuild(gltf, binary, image.bufferView, Buffer.from(painted, 'base64')));
        console.log('đã sửa', name);
    }
    await browser.close();
})();

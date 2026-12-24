/**
 * Ghép dữ liệu há miệng (mouthOpen) vào GLB nhân vật đám cưới (không cần Blender).
 *
 * Script dựng nhân vật gộp nụ cười vào mặt rồi bỏ toàn bộ shape key. Lưới đầu và răng
 * vẫn giữ nguyên thứ tự đỉnh của Ready Player Me, nên chỉ cần chép độ dời mouthOpen
 * từ file gốc. Thứ tự đỉnh được kiểm bằng toạ độ UV, lệch thì dừng.
 *
 *   node Blender/scripts/add_mouth_morph.cjs
 *   py Blender/scripts/compress_venue_glb.py <các file .glb vừa đổi>
 */
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '../..');
const sourceDir = path.join(root, 'Blender/characters/rpm');
const avatarDir = path.join(root, 'public/assets/virtual-venues/avatars');
const PARTS = [/^Wolf3D_Head/, /^Wolf3D_Teeth/];
const WIDTH = { VEC2: 2, VEC3: 3 };

function load(file) {
    const data = fs.readFileSync(file);
    const jsonLength = data.readUInt32LE(12);
    const gltf = JSON.parse(data.subarray(20, 20 + jsonLength));
    const binStart = 20 + jsonLength + 8;
    return { gltf, bin: data.subarray(binStart, binStart + data.readUInt32LE(20 + jsonLength)) };
}

function primitive({ gltf }, pattern) {
    const node = gltf.nodes.find((n) => n.mesh !== undefined && pattern.test(n.name));
    return node && gltf.meshes[node.mesh].primitives[0];
}

function floats({ gltf, bin }, index) {
    const accessor = gltf.accessors[index];
    const view = gltf.bufferViews[accessor.bufferView];
    const width = WIDTH[accessor.type];
    const start = (view.byteOffset || 0) + (accessor.byteOffset || 0);
    const stride = view.byteStride || width * 4;
    const out = new Float32Array(accessor.count * width);
    for (let i = 0; i < out.length; i++) {
        out[i] = bin.readFloatLE(start + Math.floor(i / width) * stride + (i % width) * 4);
    }
    return out;
}

/** Độ lệch UV trung bình; vô cực nếu khác số đỉnh. */
function uvError(avatar, a, source, b) {
    const x = floats(avatar, a.attributes.TEXCOORD_0);
    const y = floats(source, b.attributes.TEXCOORD_0);
    if (x.length !== y.length) return Infinity;
    return x.reduce((sum, value, i) => sum + Math.abs(value - y[i]), 0) / x.length;
}

const source = load(path.join(sourceDir, 'rpm_avatar_c.glb'));
const targetIndex = source.gltf.meshes[0].extras.targetNames.indexOf('mouthOpen');

for (const name of fs.readdirSync(avatarDir).filter((f) => f.endsWith('.glb'))) {
    const file = path.join(avatarDir, name);
    const avatar = load(file);
    const { gltf } = avatar;
    const chunks = [avatar.bin];
    let length = avatar.bin.length;
    let added = 0;

    for (const pattern of PARTS) {
        const target = primitive(avatar, pattern);
        const origin = primitive(source, pattern);
        if (!target || target.targets) continue;
        const error = uvError(avatar, target, source, origin);
        if (error > 0.001) throw new Error(`${name} ${pattern}: thứ tự đỉnh không khớp (${error})`);

        const delta = floats(source, origin.targets[targetIndex].POSITION);
        const min = [Infinity, Infinity, Infinity];
        const max = [-Infinity, -Infinity, -Infinity];
        delta.forEach((value, i) => {
            min[i % 3] = Math.min(min[i % 3], value);
            max[i % 3] = Math.max(max[i % 3], value);
        });
        const bytes = Buffer.from(delta.buffer, delta.byteOffset, delta.byteLength);
        gltf.bufferViews.push({ buffer: 0, byteOffset: length, byteLength: bytes.length });
        gltf.accessors.push({ bufferView: gltf.bufferViews.length - 1, componentType: 5126, count: delta.length / 3, type: 'VEC3', min, max });
        target.targets = [{ POSITION: gltf.accessors.length - 1 }];
        const mesh = gltf.meshes.find((m) => m.primitives.includes(target));
        mesh.extras = { ...mesh.extras, targetNames: ['mouthOpen'] };
        chunks.push(bytes);
        length += bytes.length;
        added++;
    }
    if (!added) continue;

    gltf.buffers[0].byteLength = length;
    let json = Buffer.from(JSON.stringify(gltf));
    json = Buffer.concat([json, Buffer.alloc((4 - (json.length % 4)) % 4, 0x20)]);
    const header = Buffer.alloc(20);
    header.write('glTF', 0);
    header.writeUInt32LE(2, 4);
    header.writeUInt32LE(28 + json.length + length, 8);
    header.writeUInt32LE(json.length, 12);
    header.write('JSON', 16);
    const binHeader = Buffer.alloc(8);
    binHeader.writeUInt32LE(length, 0);
    binHeader.write('BIN\0', 4);
    fs.writeFileSync(file, Buffer.concat([header, json, binHeader, ...chunks]));
    console.log(`${name}: thêm mouthOpen cho ${added} lưới`);
}

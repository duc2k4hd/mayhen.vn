/**
 * Tạo tệp mức chi tiết (.lod.bin.gz) cho GLB sảnh cưới và nhân vật.
 *
 * Tệp chỉ chứa danh sách chỉ số tam giác, dùng lại đỉnh của GLB. Mỗi mức kèm sai lệch hình khối
 * (mét) so với lưới gốc; trình xem chỉ dùng một mức khi sai lệch đó nhỏ hơn một phần tư điểm ảnh.
 *
 *   npm i --no-save meshoptimizer
 *   node Blender/scripts/build_venue_lod.mjs <tệp.glb> ...
 *
 * Phải chạy lại mỗi khi thay GLB (xem thứ tự ở prepare_venue_glb.cjs). Trình xem tự bỏ qua lưới có số đỉnh hoặc số chỉ số không khớp.
 *
 * Định dạng sau khi giải nén: uint32 độ dài JSON | JSON | các mảng uint16 nối tiếp.
 */
import fs from 'node:fs';
import zlib from 'node:zlib';
import { MeshoptSimplifier } from 'meshoptimizer';

const VENUE_LEVELS = [0.004, 0.008, 0.016]; // mét
const AVATAR_LEVELS = [0.005, 0.015];
const NORMAL_WEIGHT = 0.02; // lệch hướng sáng cũng bị tính là sai lệch
const MIN_TRIANGLES = 60;
const MIN_INSTANCES = 4; // chỉ làm cho món lặp lại (ghế, bàn, hoa...), món đơn lẻ không bù nổi dung lượng tải
const MAX_RATIO = 0.85; // giảm ít hơn 15% thì không đáng thêm một mức
const TYPES = { 5126: Float32Array, 5123: Uint16Array, 5125: Uint32Array };
const SIZES = { SCALAR: 1, VEC2: 2, VEC3: 3 };

await MeshoptSimplifier.ready;
if (process.argv.length < 3) throw new Error('Thiếu đường dẫn tệp GLB.');
process.argv.slice(2).forEach(build);

function build(file) {
    const data = fs.readFileSync(file);
    const jsonLength = data.readUInt32LE(12);
    const gltf = JSON.parse(data.subarray(20, 20 + jsonLength));
    const binary = data.buffer.slice(data.byteOffset + 28 + jsonLength, data.byteOffset + data.length);
    const isAvatar = Boolean(gltf.skins?.length);
    const LEVELS = isAvatar ? AVATAR_LEVELS : VENUE_LEVELS;
    const read = (index) => {
        const accessor = gltf.accessors[index];
        const view = gltf.bufferViews[accessor.bufferView];
        const start = (view.byteOffset || 0) + (accessor.byteOffset || 0);
        return new TYPES[accessor.componentType](binary, start, accessor.count * SIZES[accessor.type]);
    };

    const instances = gltf.meshes.map(() => 0);
    gltf.nodes.forEach((node) => { if (node.mesh !== undefined) instances[node.mesh]++; });

    const primitives = {};
    const chunks = [];
    let offset = 0;
    let before = 0;
    const after = LEVELS.map(() => 0);

    gltf.meshes.forEach((mesh, meshIndex) => mesh.primitives.forEach((primitive, primitiveIndex) => {
        if (primitive.indices === undefined || (!isAvatar && instances[meshIndex] < MIN_INSTANCES)) return;
        const source = Uint32Array.from(read(primitive.indices));
        const positions = read(primitive.attributes.POSITION);
        const vertices = positions.length / 3;
        if (source.length / 3 < MIN_TRIANGLES || vertices > 65535) return;

        const normals = read(primitive.attributes.NORMAL);
        const uvs = primitive.attributes.TEXCOORD_0 === undefined ? null : read(primitive.attributes.TEXCOORD_0);
        const attributes = new Float32Array(vertices * 5);
        for (let i = 0; i < vertices; i++) {
            attributes.set(normals.subarray(i * 3, i * 3 + 3), i * 5);
            if (uvs) attributes.set(uvs.subarray(i * 2, i * 2 + 2), i * 5 + 3);
        }

        let previous = source.length;
        const levels = LEVELS.map((error, level) => {
            const [indices] = MeshoptSimplifier.simplifyWithAttributes(
                source, positions, 3, attributes, 5, Array(5).fill(NORMAL_WEIGHT), null, 0, error, ['ErrorAbsolute', 'Prune'],
            );
            const useful = indices.length > 0 && indices.length <= previous * MAX_RATIO;
            after[level] += (useful ? indices.length : previous) / 3 * instances[meshIndex];
            if (!useful) return null;
            previous = indices.length;
            const chunk = Uint16Array.from(indices);
            const entry = [offset, chunk.length];
            chunks.push(Buffer.from(chunk.buffer));
            offset += chunk.length;
            return entry;
        });
        before += source.length / 3 * instances[meshIndex];
        if (levels.some(Boolean)) primitives[`${meshIndex}:${primitiveIndex}`] = { vertices, indices: source.length, levels };
    }));

    let json = Buffer.from(JSON.stringify({ errors: LEVELS, primitives }));
    json = Buffer.concat([json, Buffer.alloc(-json.length & 3, ' ')]);
    const header = Buffer.alloc(4);
    header.writeUInt32LE(json.length, 0);
    const target = file.replace(/\.glb$/, '.lod.bin.gz');
    const packed = zlib.gzipSync(Buffer.concat([header, json, ...chunks]), { level: 9 });
    fs.writeFileSync(target, packed);
    console.log(`${target}: ${(packed.length / 1024).toFixed(0)} KB`);
    console.log('Tam giác theo mức:', [before, ...after].map(Math.round).join(' -> '));
}

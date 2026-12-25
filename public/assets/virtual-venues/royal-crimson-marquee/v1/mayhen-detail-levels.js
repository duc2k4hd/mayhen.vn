/**
 * Mức chi tiết cho bàn, ghế, hoa và nhân vật ở xa. Hình ảnh không đổi: một mức chỉ được dùng khi sai lệch
 * hình khối của nó, nhìn từ khoảng cách hiện tại, nhỏ hơn một phần tư điểm ảnh.
 *
 * Dữ liệu do Blender/scripts/build_venue_lod.mjs tạo ra. Thiếu tệp thì mọi thứ vẽ đủ như bình thường.
 */

const MAX_PIXEL_ERROR = 0.25;

export async function fetchDetailLevels(glbUrl) {
    if (typeof DecompressionStream !== 'function') return null;
    try {
        const resp = await fetch(glbUrl.replace(/\.glb(?=\?|$)/, '.lod.bin.gz'));
        if (!resp.ok) return null;
        let data = await resp.arrayBuffer();
        const head = new Uint8Array(data, 0, 2);
        if (head[0] === 0x1f && head[1] === 0x8b) {
            data = await new Response(new Blob([data]).stream().pipeThrough(new DecompressionStream('gzip'))).arrayBuffer();
        }
        const jsonLength = new DataView(data).getUint32(0, true);
        const { errors, primitives } = JSON.parse(new TextDecoder().decode(new Uint8Array(data, 4, jsonLength)));
        const indices = new Uint16Array(data, 4 + jsonLength);

        return {
            errors,
            /** Danh sách chỉ số theo mức của một lưới; mức nào không có thì là null. */
            find(meshIndex, primitiveIndex, vertexCount, indexCount) {
                const found = primitives[`${meshIndex}:${primitiveIndex}`];
                if (!found || found.vertices !== vertexCount || found.indices !== indexCount) return null;
                return found.levels.map((entry) => entry && indices.subarray(entry[0], entry[0] + entry[1]));
            },
        };
    } catch {
        return null;
    }
}

/**
 * Ghép chỉ số của các lưới trong một lô thành một mảng: trọn mức gốc trước, rồi tới các mức gọn hơn.
 *
 * @param {{idx: ArrayLike<number>|null, levels: Array|null, vertCount: number, scale: number, box: object}[]} parts
 * @returns {{array: Uint16Array|Uint32Array, count: number, levels: object[], parts: object[]}}
 *          `levels`: các mức của cả lô; `parts`: từng món trong lô với hộp bao và các mức của riêng nó.
 */
export function mergeIndices(parts, errors) {
    const wide = parts.reduce((sum, part) => sum + part.vertCount, 0) > 65535;
    const pick = (part, level) => {
        for (let i = level; i >= 0; i--) {
            if (part.levels?.[i]) return { list: part.levels[i], error: errors[i] * part.scale };
        }
        return { list: part.idx, error: 0 };
    };
    const lists = [parts.map((part) => ({ list: part.idx, error: 0 }))];
    (errors || []).forEach((_, level) => {
        if (parts.some((part) => part.levels?.[level])) lists.push(parts.map((part) => pick(part, level)));
    });

    const sizeOf = (list, part) => (list ? list.length : part.vertCount);
    const total = lists.reduce((sum, picks) => sum + picks.reduce((size, { list }, i) => size + sizeOf(list, parts[i]), 0), 0);
    const array = new (wide ? Uint32Array : Uint16Array)(total);
    const partRanges = parts.map((part) => ({ box: part.box, levels: [] }));
    let cursor = 0;
    const ranges = lists.map((picks) => {
        const start = cursor;
        let base = 0;
        picks.forEach(({ list, error }, i) => {
            const count = sizeOf(list, parts[i]);
            partRanges[i].levels.push({ count, offset: cursor * array.BYTES_PER_ELEMENT, error });
            for (let k = 0; k < count; k++) array[cursor++] = (list ? list[k] : k) + base;
            base += parts[i].vertCount;
        });
        return { count: cursor - start, offset: start * array.BYTES_PER_ELEMENT, error: Math.max(...picks.map(({ error }) => error)) };
    });

    return { array, count: ranges[0].count, levels: ranges, parts: partRanges };
}

/** Sai lệch lớn nhất (mét) mà mắt chưa phân biệt được khi nhìn hộp này từ `eye`. */
export function visibleError({ min, max }, eye, pixelAngle) {
    const dx = Math.max(min[0] - eye[0], 0, eye[0] - max[0]);
    const dy = Math.max(min[1] - eye[1], 0, eye[1] - max[1]);
    const dz = Math.max(min[2] - eye[2], 0, eye[2] - max[2]);
    return Math.hypot(dx, dy, dz) * pixelAngle * MAX_PIXEL_ERROR;
}

/** Mức gọn nhất có sai lệch không quá `allowed`. Mức đầu tiên luôn là lưới gốc. */
export function levelWithin(levels, allowed) {
    let i = levels.length - 1;
    while (i > 0 && levels[i].error > allowed) i--;
    return levels[i];
}

export function pickLevel(levels, box, eye, pixelAngle) {
    return levelWithin(levels, visibleError(box, eye, pixelAngle));
}

/**
 * Vẽ một lô bằng một lệnh, nhưng từng món trong lô tự chọn mức chi tiết và tự bị bỏ nếu ngoài khung hình.
 * Cần WEBGL_multi_draw; trình duyệt không có thì cả lô dùng chung một mức.
 */
export class BatchDrawer {
    constructor(gl) {
        this.gl = gl;
        this.multiDraw = gl.getExtension('WEBGL_multi_draw');
        this.counts = new Int32Array(64);
        this.offsets = new Int32Array(64);
    }

    draw(prim, eye, pixelAngle, touchesView) {
        const gl = this.gl;
        if (!this.multiDraw || prim.parts.length < 2) {
            const level = pickLevel(prim.levels, prim.box, eye, pixelAngle);
            gl.drawElements(gl.TRIANGLES, level.count, prim.indexType, level.offset);
            return;
        }

        const indexSize = prim.indexType === gl.UNSIGNED_INT ? 4 : 2;
        if (this.counts.length < prim.parts.length) {
            this.counts = new Int32Array(prim.parts.length * 2);
            this.offsets = new Int32Array(prim.parts.length * 2);
        }
        let n = 0;
        let end = -1;
        for (const part of prim.parts) {
            if (!touchesView(part.box.min, part.box.max)) continue;
            const { count, offset } = pickLevel(part.levels, part.box, eye, pixelAngle);
            // Các món liền nhau trong bộ đệm được nối thành một đoạn.
            if (offset === end) {
                this.counts[n - 1] += count;
            } else {
                this.counts[n] = count;
                this.offsets[n++] = offset;
            }
            end = offset + count * indexSize;
        }
        if (n === 1) gl.drawElements(gl.TRIANGLES, this.counts[0], prim.indexType, this.offsets[0]);
        else if (n > 1) this.multiDraw.multiDrawElementsWEBGL(gl.TRIANGLES, this.counts, 0, prim.indexType, this.offsets, 0, n);
    }
}

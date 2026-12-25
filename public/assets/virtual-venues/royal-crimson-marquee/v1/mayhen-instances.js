/**
 * Vật giống hệt nhau (160 ghế, 169 cụm hoa, 16 bàn...) dùng chung một lưới trên GPU;
 * mỗi bản chỉ tốn 48 byte vị trí thay vì chép lại toàn bộ đỉnh.
 *
 * Mỗi khung hình, từng bản tự bị bỏ nếu ngoài tầm nhìn hoặc bị che, và tự chọn mức chi tiết.
 */
import { mergeIndices, pickLevel } from './mayhen-detail-levels.js?v=20261225c';

/** Vị trí thuộc tính trong shader: 3 hàng của ma trận 3x4. */
export const INSTANCE_ATTRIBUTE = 6;
const FLOATS = 12;

export class InstancedMesh {
    /**
     * @param {{matrix: ArrayLike<number>, box: object, group: object|null, castsShadow: boolean, scale: number}[]} placements
     */
    constructor(gl, placements) {
        this.gl = gl;
        this.placements = placements;
        this.data = new Float32Array(placements.length * FLOATS);
        this.buffer = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, this.buffer);
        gl.bufferData(gl.ARRAY_BUFFER, this.data.byteLength, gl.DYNAMIC_DRAW);
        this.counts = [];
        this.visible = 0;
    }

    /** Tạo phần vẽ của một chất liệu trong lưới. `createVao` nhận mảng chỉ số đã ghép các mức. */
    addPrimitive(raw, errors, createVao) {
        const gl = this.gl;
        const merged = mergeIndices([{ ...raw, scale: 1, box: null }], errors);
        // Mức k của cả lưới ứng với mức gọn nhất mà riêng chất liệu này có, không vượt quá sai lệch của k.
        const byLevel = [0, ...(errors || [])].map((error) => merged.levels.findLast((level) => level.error <= error));
        const vao = createVao(merged.array);
        gl.bindVertexArray(vao);
        for (let row = 0; row < 3; row++) {
            gl.enableVertexAttribArray(INSTANCE_ATTRIBUTE + row);
            gl.vertexAttribDivisor(INSTANCE_ATTRIBUTE + row, 1);
        }
        gl.bindVertexArray(null);
        this.errors = [0, ...(errors || [])];
        return { vao, byLevel, indexType: merged.array instanceof Uint32Array ? gl.UNSIGNED_INT : gl.UNSIGNED_SHORT, start: -1 };
    }

    /** Chọn các bản cần vẽ, xếp theo mức chi tiết rồi gửi vị trí lên GPU một lần. */
    update({ eye, pixelAngle, touchesView, useOcclusion }) {
        const buckets = this.errors.map(() => []);
        for (const placement of this.placements) {
            if (useOcclusion && placement.group && !placement.group.visible) continue;
            if (!touchesView(placement.box.min, placement.box.max)) continue;
            // Bản được phóng to thì sai lệch cũng to theo, nên thu nhỏ góc nhìn cho phép.
            const level = pickLevel(this.levels, placement.box, eye, pixelAngle / placement.scale);
            buckets[level.index].push(placement);
        }
        this._upload(buckets);
    }

    /** Vẽ đủ mọi bản đổ bóng ở lưới gốc (ảnh bóng của phần đứng yên chỉ dựng một lần). */
    selectShadowCasters() {
        this._upload(this.errors.map((_, level) => (level === 0 ? this.placements.filter((placement) => placement.castsShadow) : [])));
    }

    draw(primitive) {
        const gl = this.gl;
        gl.bindVertexArray(primitive.vao);
        let start = 0;
        for (let level = 0; level < this.counts.length; level++) {
            let count = this.counts[level];
            const range = primitive.byLevel[level];
            // Chất liệu không có mức riêng thì vẽ chung với mức liền trước.
            while (level + 1 < this.counts.length && primitive.byLevel[level + 1] === range) count += this.counts[++level];
            if (!count) continue;
            if (primitive.start !== start) {
                primitive.start = start;
                gl.bindBuffer(gl.ARRAY_BUFFER, this.buffer);
                for (let row = 0; row < 3; row++) {
                    gl.vertexAttribPointer(INSTANCE_ATTRIBUTE + row, 4, gl.FLOAT, false, FLOATS * 4, (start * FLOATS + row * 4) * 4);
                }
            }
            gl.drawElementsInstanced(gl.TRIANGLES, range.count, primitive.indexType, range.offset, count);
            start += count;
        }
    }

    get levels() {
        this._levels ??= this.errors.map((error, index) => ({ error, index }));
        return this._levels;
    }

    _upload(buckets) {
        let n = 0;
        for (const bucket of buckets) {
            for (const { matrix: m } of bucket) {
                for (let row = 0; row < 3; row++) {
                    this.data[n++] = m[row];
                    this.data[n++] = m[row + 4];
                    this.data[n++] = m[row + 8];
                    this.data[n++] = m[row + 12];
                }
            }
        }
        this.counts = buckets.map((bucket) => bucket.length);
        this.visible = n / FLOATS;
        if (!n) return;
        const gl = this.gl;
        gl.bindBuffer(gl.ARRAY_BUFFER, this.buffer);
        gl.bufferSubData(gl.ARRAY_BUFFER, 0, this.data, 0, n);
    }
}

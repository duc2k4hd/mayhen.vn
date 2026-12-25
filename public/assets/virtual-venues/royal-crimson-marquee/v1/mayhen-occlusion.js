/**
 * Bỏ qua các cụm đồ vật bị tường, mái che kín (không đổi hình ảnh, chỉ không vẽ thứ không thấy).
 *
 * Mỗi cụm có một hộp bao. Sau khi vẽ phần sảnh, GPU được hỏi hộp đó (đã nới rộng) có điểm ảnh nào
 * lộ ra không. Câu trả lời về trễ vài khung, nên "bị che" chỉ còn giá trị khi camera chưa dịch quá
 * phần đã nới: đứng ngắm thì bỏ được nhiều nhất, chạy hoặc xoay gấp thì vẽ đủ để đồ không nháy.
 */

const BOX_VERT = `#version 300 es
precision highp float;
uniform mat4 u_viewProj;
uniform vec3 u_min;
uniform vec3 u_max;
void main() {
    int i = gl_VertexID;
    // 14 đỉnh của dải tam giác tạo thành hộp kín.
    vec3 t = vec3(float((0x287a >> i) & 1), float((0x02af >> i) & 1), float((0x31e3 >> i) & 1));
    gl_Position = u_viewProj * vec4(mix(u_min, u_max, t), 1.0);
}
`;

const BOX_FRAG = `#version 300 es
precision mediump float;
out vec4 color;
void main() { color = vec4(0.0); }
`;

const BASE_MARGIN = 0.4; // mét
const LATENCY_FRAMES = 4; // số khung dự phòng cho câu trả lời về trễ
const NEAREST_OCCLUDER = 0.6; // cột, vách có thể đứng gần camera tới mức này (mét)
const SAME_DIRECTION = 0.002; // lệch hướng nhìn nhỏ hơn mức này coi như đứng yên
const VISIBLE_RECHECK = 10; // cụm đang hiện chỉ cần hỏi lại thưa hơn

const distance = (a, b) => Math.hypot(a[0] - b[0], a[1] - b[1], a[2] - b[2]);

export class OcclusionCuller {
    constructor(gl, compileProgram) {
        this.gl = gl;
        this.groups = [];
        this.program = compileProgram(BOX_VERT, BOX_FRAG);
        this.uniforms = {
            viewProj: gl.getUniformLocation(this.program, 'u_viewProj'),
            min: gl.getUniformLocation(this.program, 'u_min'),
            max: gl.getUniformLocation(this.program, 'u_max'),
        };
        this.vao = gl.createVertexArray();
        this.frame = 0;
        this.lastEye = null;
        this.moved = 0;
        this.probes = new Map();
    }

    /** @param {Map<string, {min: number[], max: number[]}>} boxes hộp bao theo tên cụm */
    setGroups(boxes) {
        for (const group of this.groups) this.gl.deleteQuery(group.query);
        this.groups = [...boxes.values()].map((box, index) => Object.assign(box, {
            index,
            visible: true,
            inView: false,
            pending: false,
            covered: false, // câu trả lời gần nhất của GPU
            testedEye: null,
            testedMargin: 0,
            query: this.gl.createQuery(),
        }));
    }

    /** Gọi đầu lượt vẽ chính: nhận kết quả đã về và quyết định cụm nào được vẽ. */
    begin({ eye, direction, touchesView, insideView }) {
        const gl = this.gl;
        this.frame++;
        this.moved = this.lastEye ? distance(eye, this.lastEye) : Infinity;
        this.lastEye = [eye[0], eye[1], eye[2]];
        this.direction = direction;

        for (const probe of this.probes.values()) {
            if (!probe.pending || !gl.getQueryParameter(probe.query, gl.QUERY_RESULT_AVAILABLE)) continue;
            probe.pending = false;
            probe.seen = Boolean(gl.getQueryParameter(probe.query, gl.QUERY_RESULT));
            if (probe.seen) gl.deleteQuery(probe.query);
        }
        for (const group of this.groups) {
            if (group.pending && gl.getQueryParameter(group.query, gl.QUERY_RESULT_AVAILABLE)) {
                group.pending = false;
                group.covered = !gl.getQueryParameter(group.query, gl.QUERY_RESULT);
                group.testedEye = group.askedEye;
                group.testedMargin = group.askedMargin;
                group.testedDirection = group.askedDirection;
            }
            group.inView = touchesView(group.min, group.max, BASE_MARGIN);
            group.whole = insideView(group.min, group.max);
            // Ra khỏi khung hình thì kết quả cũ hết giá trị: hộp nằm ngoài ảnh luôn bị báo là "không lộ".
            if (!group.inView) group.testedEye = null;
            group.visible = !group.covered || !group.testedEye || this._contains(group, eye, BASE_MARGIN)
                // Mới hỏi được phần nằm trong ảnh; xoay camera là phần còn lại có thể lộ ra.
                || (group.testedDirection && distance(direction, group.testedDirection) > SAME_DIRECTION)
                || distance(eye, group.testedEye) * this._parallax(group, eye) > group.testedMargin;
        }
    }

    /** Gọi ngay sau khi vẽ xong phần đặc của sảnh, khi bộ đệm độ sâu đã đủ tường và mái. */
    test(viewProjMat, eye) {
        const gl = this.gl;
        const due = this.groups.filter((group) => group.inView && !group.pending && !this._contains(group, eye, BASE_MARGIN)
            && (group.covered || !group.testedEye || (this.frame + group.index) % VISIBLE_RECHECK === 0));
        const probes = [...this.probes.values()].filter((probe) => probe.asked && !probe.pending && !probe.seen);
        if (!due.length && !probes.length) return 0;

        gl.useProgram(this.program);
        gl.uniformMatrix4fv(this.uniforms.viewProj, false, viewProjMat);
        gl.bindVertexArray(this.vao);
        gl.colorMask(false, false, false, false);
        gl.depthMask(false);
        for (const group of due) {
            const m = BASE_MARGIN + (Number.isFinite(this.moved) ? this.moved * LATENCY_FRAMES * this._parallax(group, eye) : 0);
            // Camera lọt vào hộp đã nới thì mặt trước bị cắt mất, câu trả lời sẽ sai: cứ vẽ cụm này.
            if (this._contains(group, eye, m)) {
                group.testedEye = null;
                continue;
            }
            group.askedMargin = m;
            group.askedDirection = group.whole ? null : this.direction;
            group.askedEye = [eye[0], eye[1], eye[2]];
            gl.uniform3f(this.uniforms.min, group.min[0] - m, group.min[1] - m, group.min[2] - m);
            gl.uniform3f(this.uniforms.max, group.max[0] + m, group.max[1] + m, group.max[2] + m);
            gl.beginQuery(gl.ANY_SAMPLES_PASSED_CONSERVATIVE, group.query);
            gl.drawArrays(gl.TRIANGLE_STRIP, 0, 14);
            gl.endQuery(gl.ANY_SAMPLES_PASSED_CONSERVATIVE);
            group.pending = true;
        }
        for (const probe of probes) {
            probe.asked = false;
            probe.pending = true;
            probe.query ??= gl.createQuery();
            gl.uniform3fv(this.uniforms.min, probe.min);
            gl.uniform3fv(this.uniforms.max, probe.max);
            gl.beginQuery(gl.ANY_SAMPLES_PASSED_CONSERVATIVE, probe.query);
            gl.drawArrays(gl.TRIANGLE_STRIP, 0, 14);
            gl.endQuery(gl.ANY_SAMPLES_PASSED_CONSERVATIVE);
        }
        gl.colorMask(true, true, true, true);
        gl.depthMask(true);
        gl.bindVertexArray(null);
        return due.length + probes.length;
    }

    /** Đã có lúc nào thấy được người này chưa? Dùng để quyết định có cần tải nhân vật đó không. */
    hasSeen(key, { x, y, z }) {
        const probe = this.probes.get(key) || { seen: false, pending: false };
        this.probes.set(key, probe);
        if (this.lastEye && Math.hypot(x - this.lastEye[0], z - this.lastEye[2]) < 2.5) probe.seen = true;
        probe.asked = true;
        probe.min = [x - 0.5, y, z - 0.5];
        probe.max = [x + 0.5, y + 1.9, z + 0.5];
        return probe.seen;
    }

    /** Người đứng tại (x, y, z) nằm gọn trong một cụm đang bị che kín thì cũng không thể thấy. */
    hides({ x, y, z }) {
        const side = 0.9 - BASE_MARGIN; // nửa bề rộng váy cưới, trừ phần hộp đã nới khi hỏi
        const height = 2.2 - BASE_MARGIN;
        return this.groups.some((group) => group.inView && !group.visible
            && x - side > group.min[0] && x + side < group.max[0]
            && z - side > group.min[2] && z + side < group.max[2]
            && y + BASE_MARGIN > group.min[1] && y + height < group.max[1]);
    }

    /** Camera dịch 1 m thì mép vật che quét qua cụm này nhiều nhất bao nhiêu mét. */
    _parallax(group, eye) {
        let reach = 0;
        for (let axis = 0; axis < 3; axis++) {
            reach += Math.max(eye[axis] - group.min[axis], group.max[axis] - eye[axis]) ** 2;
        }
        return Math.max(1, Math.sqrt(reach) / NEAREST_OCCLUDER);
    }

    _contains(group, eye, margin) {
        const m = margin + 0.3; // cộng khoảng cắt gần của camera
        return eye[0] > group.min[0] - m && eye[0] < group.max[0] + m
            && eye[1] > group.min[1] - m && eye[1] < group.max[1] + m
            && eye[2] > group.min[2] - m && eye[2] < group.max[2] + m;
    }
}

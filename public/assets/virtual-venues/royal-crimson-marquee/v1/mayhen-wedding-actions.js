/**
 * Nghi thức cưới: đưa bàn tay tới đúng vị trí (IK hai xương) và đạo cụ dựng bằng mã
 * (nhẫn, chai champagne, dòng rượu) nên không phải tải thêm tệp nào.
 */

const smooth = (t) => {
    const x = Math.min(1, Math.max(0, t));
    return x * x * (3 - 2 * x);
};
const sub = (a, b) => [a[0] - b[0], a[1] - b[1], a[2] - b[2]];
const add = (a, b) => [a[0] + b[0], a[1] + b[1], a[2] + b[2]];
const scale = (a, s) => [a[0] * s, a[1] * s, a[2] * s];
const dot = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2];
const cross = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
const length = (a) => Math.hypot(a[0], a[1], a[2]);
const normalize = (a) => scale(a, 1 / (length(a) || 1));
const mix = (a, b, t) => add(a, scale(sub(b, a), t));
export const position = (m) => [m[12], m[13], m[14]];

const quatMul = (a, b) => [
    a[3] * b[0] + a[0] * b[3] + a[1] * b[2] - a[2] * b[1],
    a[3] * b[1] - a[0] * b[2] + a[1] * b[3] + a[2] * b[0],
    a[3] * b[2] + a[0] * b[1] - a[1] * b[0] + a[2] * b[3],
    a[3] * b[3] - a[0] * b[0] - a[1] * b[1] - a[2] * b[2],
];
const conjugate = (q) => [-q[0], -q[1], -q[2], q[3]];
const axisAngle = (axis, angle) => {
    const s = Math.sin(angle / 2);
    return [axis[0] * s, axis[1] * s, axis[2] * s, Math.cos(angle / 2)];
};

/** Quaternion xoay của ma trận thế giới (bỏ tỉ lệ). */
function rotationOf(m) {
    const x = normalize([m[0], m[1], m[2]]);
    const y = normalize([m[4], m[5], m[6]]);
    const z = normalize([m[8], m[9], m[10]]);
    const trace = x[0] + y[1] + z[2];
    if (trace > 0) {
        const s = Math.sqrt(trace + 1) * 2;
        return [(y[2] - z[1]) / s, (z[0] - x[2]) / s, (x[1] - y[0]) / s, s / 4];
    }
    if (x[0] > y[1] && x[0] > z[2]) {
        const s = Math.sqrt(1 + x[0] - y[1] - z[2]) * 2;
        return [s / 4, (y[0] + x[1]) / s, (z[0] + x[2]) / s, (y[2] - z[1]) / s];
    }
    if (y[1] > z[2]) {
        const s = Math.sqrt(1 + y[1] - x[0] - z[2]) * 2;
        return [(y[0] + x[1]) / s, s / 4, (z[1] + y[2]) / s, (z[0] - x[2]) / s];
    }
    const s = Math.sqrt(1 + z[2] - x[0] - y[1]) * 2;
    return [(z[0] + x[2]) / s, (z[1] + y[2]) / s, s / 4, (x[1] - y[0]) / s];
}

function parentOfNode(asset, node) {
    if (!asset.parentOf) {
        asset.parentOf = new Map();
        asset.nodes.forEach((parent) => parent.children.forEach((child) => asset.parentOf.set(asset.nodes[child], parent)));
    }
    return asset.parentOf.get(node);
}

/**
 * Sau khi đã tính tư thế, kéo tay trái/phải tới điểm yêu cầu.
 * reach = { Left: { at: [x, y, z], weight }, Right: ... }
 */
export function reachHands(asset, reach, update) {
    for (const side of ['Left', 'Right']) {
        const goal = reach[side];
        const upper = asset.nodeByName.get(`${side}Arm`);
        const fore = asset.nodeByName.get(`${side}ForeArm`);
        const hand = asset.nodeByName.get(`${side}Hand`);
        if (!goal || goal.weight <= 0.001 || !upper || !fore || !hand) continue;

        const rotate = (node, worldRotation) => {
            const parent = parentOfNode(asset, node);
            const frame = rotationOf(parent.worldMat);
            const local = quatMul(quatMul(quatMul(conjugate(frame), worldRotation), frame), Array.from(node.rotation));
            node.rotation.set(local);
            update(node, parent.worldMat);
        };

        const shoulder = position(upper.worldMat);
        let elbow = position(fore.worldMat);
        const wrist = position(hand.worldMat);
        const target = mix(wrist, goal.at, smooth(goal.weight));
        const a = length(sub(elbow, shoulder));
        const b = length(sub(wrist, elbow));
        const distance = Math.min(a + b - 0.005, Math.max(Math.abs(a - b) + 0.01, length(sub(target, shoulder))));

        // Gập khuỷu cho khoảng cách vai - cổ tay đúng bằng khoảng cách tới đích.
        const toShoulder = normalize(sub(shoulder, elbow));
        const toWrist = normalize(sub(wrist, elbow));
        let bendAxis = cross(toShoulder, toWrist);
        bendAxis = length(bendAxis) < 1e-4 ? [1, 0, 0] : normalize(bendAxis);
        const current = Math.acos(Math.min(1, Math.max(-1, dot(toShoulder, toWrist))));
        const wanted = Math.acos(Math.min(1, Math.max(-1, (a * a + b * b - distance * distance) / (2 * a * b))));
        rotate(fore, axisAngle(bendAxis, wanted - current));

        // Xoay cả cánh tay hướng cổ tay về đích.
        const from = normalize(sub(position(hand.worldMat), shoulder));
        const to = normalize(sub(target, shoulder));
        const axis = cross(from, to);
        if (length(axis) > 1e-5) {
            rotate(upper, axisAngle(normalize(axis), Math.acos(Math.min(1, Math.max(-1, dot(from, to))))));
        }
        elbow = position(fore.worldMat);
    }
}

/** Độ co ngón tay theo việc đang làm: [tay trái, tay phải]. */
const GRIP_BY_ACTION = {
    cheers: [0.2, 0.75],
    toast: [0.2, 0.75],
    mc_host: [0.25, 0.9],
    camera_shoot: [0.6, 0.6],
    wipe_table: [0.3, 0.55],
    cake_cut: [0.5, 0.7],
    handshake: [0.25, 0.65],
    clap: [0.05, 0.05],
    wave: [0.2, 0],
};

/**
 * Ngón tay không duỗi thẳng đơ: hơi cong khi nghỉ, nắm lại khi cầm đồ hoặc bắt tay.
 * Chỉ đổi góc xoay cục bộ nên phải gọi trước khi tính ma trận xương.
 */
export function curlFingers(asset, st) {
    const base = GRIP_BY_ACTION[st.actionWeight > 0.5 ? st.activeAction : null] || [0.22, 0.22];
    ['Left', 'Right'].forEach((side, index) => {
        const amount = st.reach?.[side]?.grip ?? base[index];
        if (amount <= 0) return;
        for (const { node, joint } of fingersOf(asset)[side]) {
            // Nhân với phép xoay quanh trục x, viết thẳng ra để không tạo mảng tạm ở mỗi khung hình.
            const half = (amount * (joint === 1 ? 0.75 : 0.95)) / 2;
            const s = Math.sin(half);
            const c = Math.cos(half);
            const q = node.rotation;
            const [x, y, z, w] = q;
            q[0] = x * c + w * s;
            q[1] = y * c + z * s;
            q[2] = z * c - y * s;
            q[3] = w * c - x * s;
        }
    });
}

function fingersOf(asset) {
    asset.fingers ??= Object.fromEntries(['Left', 'Right'].map((side) => [
        side,
        ['Index', 'Middle', 'Ring', 'Pinky'].flatMap((finger) => [1, 2, 3].map((joint) => ({
            joint,
            node: asset.nodeByName.get(`${side}Hand${finger}${joint}`),
        }))).filter(({ node }) => node),
    ]));
    return asset.fingers;
}

/** Chớp mắt 0,13 giây, khoảng cách ngẫu nhiên theo từng người, thỉnh thoảng chớp đôi. */
export function isBlinking(seed, time) {
    const slot = 3.6;
    const clock = time + seed * 1.37;
    const index = Math.floor(clock / slot);
    const noise = Math.abs(Math.sin(index * 12.9898 + seed * 78.233) * 43758.5453) % 1;
    const since = clock - index * slot - noise * (slot - 0.6);
    return (since >= 0 && since < 0.13) || (noise > 0.82 && since >= 0.3 && since < 0.42);
}

/**
 * Độ há miệng khi nói: âm tiết khoảng 4 nhịp mỗi giây, thỉnh thoảng ngừng lấy hơi.
 */
export function mouthOpening(seed, time) {
    const clock = time + seed * 0.73;
    const syllable = Math.abs(Math.sin(clock * 12.6));
    const stress = 0.6 + 0.4 * Math.sin(clock * 4.3 + seed);
    const phrase = Math.min(1, Math.max(0, Math.sin(clock * 1.9 + seed * 2.1) * 2.5 + 1.4));
    return 0.6 * syllable * stress * phrase;
}

/**
 * Ảnh "mắt nhắm" 64x64: màu da cạnh mắt của chính nhân vật và một đường mi cong.
 * Con ngươi nằm giữa ảnh mắt nên đường mi đặt ở giữa.
 */
export function closedEyeTexture(gl, gltf, bitmaps) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 64;
    const context = canvas.getContext('2d', { willReadFrequently: true });
    context.fillStyle = 'rgb(178, 128, 104)';
    context.fillRect(0, 0, 64, 64);
    const skin = (gltf.materials || []).find((m) => /skin/i.test(m.name || '') && m.pbrMetallicRoughness?.baseColorTexture);
    if (skin) {
        const texture = gltf.textures[skin.pbrMetallicRoughness.baseColorTexture.index];
        const bitmap = bitmaps[texture.source ?? texture.extensions?.EXT_texture_webp?.source];
        if (bitmap) {
            // Lấy ở sống mũi giữa hai mắt (toạ độ trên ảnh 600x600 là 300, 195).
            context.drawImage(bitmap, bitmap.width * 0.495, bitmap.height * 0.32, bitmap.width * 0.01, bitmap.height * 0.01, 0, 0, 64, 64);
        }
    }
    context.strokeStyle = 'rgba(48, 26, 18, 0.9)';
    context.lineWidth = 3.5;
    context.lineCap = 'round';
    context.beginPath();
    context.moveTo(10, 31);
    context.quadraticCurveTo(32, 44, 54, 31);
    context.stroke();

    const closed = gl.createTexture();
    gl.bindTexture(gl.TEXTURE_2D, closed);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, canvas);
    gl.generateMipmap(gl.TEXTURE_2D);
    return closed;
}

/** Trục "phải" của nhân vật đang quay theo yaw của trình xem (yaw 0 nhìn về -Z). */
const rightOf = (yaw) => [Math.cos(yaw), 0, -Math.sin(yaw)];
const forwardOf = (yaw) => [-Math.sin(yaw), 0, -Math.cos(yaw)];
const innerSide = (actor, other) => (dot(sub([other.x, 0, other.z], [actor.x, 0, actor.z]), rightOf(actor.yaw)) > 0 ? 'Right' : 'Left');

/** Dắt tay: hai bàn tay phía trong gặp nhau ở giữa, ngang hông. */
export function holdHands(bride, groom) {
    const centre = [(bride.x + groom.x) / 2, (bride.y + groom.y) / 2 + 0.84, (bride.z + groom.z) / 2];
    for (const [actor, other] of [[bride, groom], [groom, bride]]) {
        const towardOwn = scale(sub([actor.x, 0, actor.z], [other.x, 0, other.z]), 0.07);
        actor.reach = { [innerSide(actor, other)]: { at: add(centre, towardOwn), weight: 1, grip: 0.5 } };
    }
}

/**
 * Trao nhẫn: chú rể đeo cho cô dâu (0,3-2,4s) rồi cô dâu đeo cho chú rể (2,6-4,8s).
 * Trả về trạng thái hai chiếc nhẫn để vẽ.
 */
export function exchangeRings(bride, groom, seconds) {
    const centre = [(bride.x + groom.x) / 2, bride.y + 1.08, (bride.z + groom.z) / 2];
    const goals = new Map([[bride, {}], [groom, {}]]);
    const rings = [];
    [[groom, bride, 0.3, 2.4], [bride, groom, 2.6, 4.8]].forEach(([giver, receiver, start, end]) => {
        const progress = (seconds - start) / (end - start);
        if (progress <= 0) return;
        rings.push({ giver, receiver, slide: smooth((progress - 0.3) / 0.45) });
        if (progress > 1) return;
        const weight = Math.min(smooth(progress / 0.25), smooth((1 - progress) / 0.15));
        const nearGiver = scale(normalize(sub([giver.x, 0, giver.z], [receiver.x, 0, receiver.z])), 1);
        // Đích là cổ tay nên lùi về phía chủ nhân một đoạn bằng bàn tay.
        goals.get(receiver).Left = { at: add(add(centre, scale(nearGiver, -0.075)), [0, 0, 0.02]), weight };
        const approach = 0.17 - 0.08 * smooth((progress - 0.3) / 0.45);
        goals.get(giver).Right = { at: add(add(centre, scale(nearGiver, approach)), [0, 0.035, 0]), weight };
        goals.get(giver).Left = { at: add(add(centre, scale(nearGiver, 0.05)), [0, -0.055, 0]), weight };
    });
    bride.reach = goals.get(bride);
    groom.reach = goals.get(groom);
    return rings;
}

/** Miệng chai và đáy ly trên cùng của tháp champagne sân khấu. */
const POUR_MOUTH = [5.15, 2.27, -9.57];
const POUR_GLASS = [5.15, 2.06, -9.55];
const BOTTLE_AXIS = normalize([0, -0.45, 0.9]);
const BOTTLE_BASE = sub(POUR_MOUTH, scale(BOTTLE_AXIS, 0.31));

/** Hai người cùng cầm một chai: cô dâu đỡ cổ, chú rể giữ đáy. */
export function holdBottle(bride, groom, seconds) {
    const weight = Math.min(smooth(seconds / 0.6), smooth((4.6 - seconds) / 0.5));
    for (const [actor, other, along] of [[bride, groom, 0.2], [groom, bride, 0.05]]) {
        const grip = add(BOTTLE_BASE, scale(BOTTLE_AXIS, along));
        const wrist = add(grip, scale(forwardOf(actor.yaw), -0.055));
        actor.reach = { [innerSide(actor, other)]: { at: add(wrist, [0, -0.02, 0]), weight, grip: 0.8 } };
    }
    return { visible: weight > 0.35, pouring: seconds > 1.0 && seconds < 4.0 };
}

function buildMesh(gl, positions, normals, indices) {
    const vao = gl.createVertexArray();
    gl.bindVertexArray(vao);
    [positions, normals].forEach((data, location) => {
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(data), gl.STATIC_DRAW);
        gl.enableVertexAttribArray(location);
        gl.vertexAttribPointer(location, 3, gl.FLOAT, false, 0, 0);
    });
    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(indices), gl.STATIC_DRAW);
    gl.bindVertexArray(null);
    return { vao, count: indices.length };
}

/** Khối tròn xoay quanh trục Y từ danh sách [bán kính, cao]. */
function lathe(gl, profile, segments = 16) {
    const positions = [];
    const normals = [];
    const indices = [];
    profile.forEach(([radius, height], row) => {
        const previous = profile[Math.max(0, row - 1)];
        const next = profile[Math.min(profile.length - 1, row + 1)];
        const slope = [next[1] - previous[1], previous[0] - next[0]];
        const size = Math.hypot(...slope) || 1;
        for (let s = 0; s <= segments; s++) {
            const angle = (s / segments) * Math.PI * 2;
            positions.push(radius * Math.cos(angle), height, radius * Math.sin(angle));
            normals.push((slope[0] / size) * Math.cos(angle), slope[1] / size, (slope[0] / size) * Math.sin(angle));
            if (row < profile.length - 1 && s < segments) {
                const a = row * (segments + 1) + s;
                const b = a + segments + 1;
                indices.push(a, b, a + 1, a + 1, b, b + 1);
            }
        }
    });
    return buildMesh(gl, positions, normals, indices);
}

function torus(gl, radius, tube, around = 24, side = 8) {
    const positions = [];
    const normals = [];
    const indices = [];
    for (let i = 0; i <= around; i++) {
        const u = (i / around) * Math.PI * 2;
        for (let j = 0; j <= side; j++) {
            const v = (j / side) * Math.PI * 2;
            const normal = [Math.cos(v) * Math.cos(u), Math.sin(v), Math.cos(v) * Math.sin(u)];
            positions.push(radius * Math.cos(u) + tube * normal[0], tube * normal[1], radius * Math.sin(u) + tube * normal[2]);
            normals.push(...normal);
            if (i < around && j < side) {
                const a = i * (side + 1) + j;
                const b = a + side + 1;
                indices.push(a, a + 1, b, a + 1, b + 1, b);
            }
        }
    }
    return buildMesh(gl, positions, normals, indices);
}

/** Ma trận đặt đạo cụ: trục Y của mô hình chạy theo hướng axis. */
function place(origin, axis, width = 1, height = 1) {
    const y = normalize(axis);
    const x = normalize(cross(Math.abs(y[0]) > 0.9 ? [0, 0, 1] : [1, 0, 0], y));
    const z = cross(x, y);
    return new Float32Array([
        x[0] * width, x[1] * width, x[2] * width, 0,
        y[0] * height, y[1] * height, y[2] * height, 0,
        z[0] * width, z[1] * width, z[2] * width, 0,
        origin[0], origin[1], origin[2], 1,
    ]);
}

/**
 * Vẽ nhẫn và chai bằng chương trình PBR sẵn có của trình xem.
 */
export function drawCeremonyProps(viewer) {
    const scene = viewer.ceremonyProps;
    if (!scene || (!scene.rings.length && !scene.bottle)) return 0;
    const gl = viewer.gl;
    const uniforms = viewer.uniforms;
    if (!viewer.ceremonyMeshes) {
        viewer.ceremonyMeshes = {
            ring: torus(gl, 0.0125, 0.0032),
            glass: lathe(gl, [[0, 0], [0.04, 0.004], [0.043, 0.02], [0.043, 0.17], [0.03, 0.21], [0.015, 0.24], [0.0135, 0.29]]),
            foil: lathe(gl, [[0.0145, 0.235], [0.0145, 0.3], [0.017, 0.305], [0.017, 0.315], [0, 0.316]]),
            label: lathe(gl, [[0.0442, 0.06], [0.0442, 0.135]]),
            stream: lathe(gl, [[1, 0], [1, 1]], 8),
        };
    }
    const meshes = viewer.ceremonyMeshes;
    let draws = 0;

    const draw = (mesh, model, color, metallic, roughness, glow = [0, 0, 0]) => {
        gl.uniformMatrix4fv(uniforms.u_model, false, model);
        gl.uniformMatrix3fv(uniforms.u_normalMat, false, new Float32Array([
            model[0], model[1], model[2], model[4], model[5], model[6], model[8], model[9], model[10],
        ]));
        gl.uniform4fv(uniforms.u_baseColorFactor, color);
        gl.uniform3fv(uniforms.u_emissiveFactor, glow);
        gl.uniform1f(uniforms.u_metallic, metallic);
        gl.uniform1f(uniforms.u_roughness, roughness);
        gl.bindVertexArray(mesh.vao);
        gl.drawElements(gl.TRIANGLES, mesh.count, gl.UNSIGNED_SHORT, 0);
        draws++;
    };

    for (const name of ['u_isSkinned', 'u_hasBaseTex', 'u_hasEmissiveTex', 'u_hasNormalTex', 'u_hasMrTex', 'u_isMirrorFloor', 'u_alphaMode']) {
        gl.uniform1i(uniforms[name], 0);
    }
    gl.uniform1f(uniforms.u_emissiveScale, 1.0);

    for (const ring of scene.rings) {
        const finger = ring.receiver.animState.ringFinger;
        const pinch = ring.giver.animState.pinch;
        if (!finger || !pinch) continue;
        const onFinger = mix(finger[0], finger[1], 0.45);
        draw(meshes.ring, place(mix(pinch, onFinger, ring.slide), sub(finger[1], finger[0])), [1.0, 0.76, 0.33, 1], 1, 0.22, [0.22, 0.15, 0.04]);
    }

    if (scene.bottle) {
        const model = place(BOTTLE_BASE, BOTTLE_AXIS);
        draw(meshes.glass, model, [0.02, 0.09, 0.05, 1], 0.35, 0.18);
        draw(meshes.label, model, [0.86, 0.82, 0.7, 1], 0, 0.6);
        draw(meshes.foil, model, [1.0, 0.76, 0.33, 1], 1, 0.3);
        if (scene.bottle.pouring) {
            // Dòng rượu rơi theo đường cong từ miệng chai xuống ly trên cùng.
            const time = viewer.getWorldElapsedSec();
            const control = add(POUR_MOUTH, [0, 0.0, 0.035]);
            const along = (t) => mix(mix(POUR_MOUTH, control, t), mix(control, POUR_GLASS, t), t);
            for (let i = 0; i < 6; i++) {
                const from = along(i / 6);
                const segment = sub(along((i + 1) / 6), from);
                const width = 0.0052 + 0.0012 * Math.sin(time * 23 - i * 1.7);
                draw(meshes.stream, place(from, segment, width, length(segment)), [1.0, 0.84, 0.45, 1], 0.1, 0.15, [0.5, 0.36, 0.12]);
            }
        }
    }
    gl.bindVertexArray(null);
    return draws;
}

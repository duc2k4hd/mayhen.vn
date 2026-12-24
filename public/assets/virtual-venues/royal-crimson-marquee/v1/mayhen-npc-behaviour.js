/**
 * Hành vi nhân vật phụ: ngẫu nhiên trong đúng phạm vi công việc nhưng tất định theo
 * đồng hồ chung, nên mọi khách mời nhìn thấy giống nhau mà không phải đồng bộ thêm.
 */

const smooth = (t) => {
    const x = Math.min(1, Math.max(0, t));
    return x * x * (3 - 2 * x);
};
const hash = (...values) => {
    let h = 2166136261;
    for (const value of values) {
        h = Math.imul(h ^ (value | 0), 16777619);
        h ^= h >>> 13;
    }
    h = Math.imul(h, 0x5bd1e995);
    return (h ^ (h >>> 15)) >>> 0;
};
const random = (...values) => hash(...values) / 4294967296;
const turn = (from, to, amount) => from + Math.atan2(Math.sin(to - from), Math.cos(to - from)) * amount;
const yawTowards = (from, to) => Math.atan2(-(to.x - from.x), -(to.z - from.z));

/** Ánh mắt đảo nhẹ: cứ vài giây chọn một hướng nhìn mới rồi quay đầu từ từ. */
export function gaze(seed, time, range = 0.32) {
    const step = 4.5;
    const index = Math.floor(time / step);
    const look = (i) => (random(seed, i, 11) < 0.4 ? 0 : (random(seed, i, 23) - 0.5) * 2 * range);
    return look(index - 1) + (look(index) - look(index - 1)) * smooth((time / step - index) * 3.5);
}

/**
 * Chọn một việc trong mỗi khung thời gian, bắt đầu ở thời điểm ngẫu nhiên.
 * options: [tên động tác | null, trọng số, thời lượng, lặp]
 */
export function activity(seed, time, slotLength, options) {
    const index = Math.floor(time / slotLength);
    const total = options.reduce((sum, option) => sum + option[1], 0);
    let pick = random(seed, index, 3) * total;
    const [action, , duration, loop] = options.find((option) => (pick -= option[1]) < 0) || options[0];
    const elapsed = time - index * slotLength - random(seed, index, 7) * Math.max(0, slotLength - duration);
    const active = action !== null && elapsed >= 0 && elapsed < duration;
    return {
        action: active ? action : null,
        actionTime: active ? elapsed : 0,
        actionDur: duration,
        noFadeOut: false,
        loop: Boolean(loop),
    };
}

/** Đường đi giữa hai điểm phục vụ: đổi hàng bàn thì đi qua lối giữa, không xuyên bàn. */
function route(from, to, aisleX) {
    const corners = Math.abs(from.z - to.z) < 0.1
        ? [from, to]
        : [from, { x: aisleX, z: from.z }, { x: aisleX, z: to.z }, to];
    // Bỏ đoạn dài bằng 0 để hướng đi luôn xác định.
    const points = corners.filter((p, i) => i === 0 || Math.hypot(p.x - corners[i - 1].x, p.z - corners[i - 1].z) > 0.01);
    const lengths = points.slice(1).map((p, i) => Math.hypot(p.x - points[i].x, p.z - points[i].z));
    return { points, lengths, total: lengths.reduce((sum, l) => sum + l, 0) };
}

function along(path, distance) {
    let rest = distance;
    for (let i = 0; i < path.lengths.length; i++) {
        const length = path.lengths[i];
        if (length > 0.01 && (rest <= length || i === path.lengths.length - 1)) {
            const a = path.points[i];
            const b = path.points[i + 1];
            const u = Math.min(1, rest / length);
            return { x: a.x + (b.x - a.x) * u, z: a.z + (b.z - a.z) * u, yaw: yawTowards(a, b) };
        }
        rest -= length;
    }
    return { ...path.points[path.points.length - 1], yaw: 0 };
}

const SLOT = 26;
const WALK_SPEED = 0.72;
const EASE = 0.9;

/**
 * Phục vụ: ở mỗi bàn khoảng nửa phút, làm việc đúng ca rồi thong thả sang bàn kế.
 * Trả về vị trí, hướng và cấu hình hoạt ảnh.
 */
export function waiterRoutine(waiter, index, time, mode) {
    const clock = time + index * 6.5;
    const slot = Math.floor(clock / SLOT);
    const elapsed = clock - slot * SLOT;
    const [first] = waiter.stops;
    const stations = waiter.stops.slice(0, -1);
    const rows = [...new Set(stations.map((stop) => stop.z))];
    // Giữ một hàng bàn trong 4 lượt để không đi ngang dọc liên tục.
    const stationAt = (s) => {
        const row = rows[hash(index, Math.floor(s / 4), 5) % rows.length];
        const inRow = stations.filter((stop) => stop.z === row);
        return inRow[hash(index, s, 9) % inRow.length];
    };

    const from = stationAt(slot - 1);
    const to = stationAt(slot);
    const path = route(from, to, first.x);
    const walkTime = path.total > 0.05 ? path.total / WALK_SPEED + EASE : 0;
    const faceFrom = yawTowards(from, { x: from.faceX, z: from.faceZ });
    const faceTo = yawTowards(to, { x: to.faceX, z: to.faceZ });
    const serving = mode === 'serving_dishes' || mode === 'serving_drinks';

    if (elapsed < walkTime) {
        // Tăng tốc và giảm tốc mềm ở hai đầu.
        const cruise = walkTime - EASE;
        const rising = elapsed < EASE;
        const falling = elapsed > walkTime - EASE;
        const left = walkTime - elapsed;
        const speed = WALK_SPEED * (rising ? elapsed / EASE : falling ? left / EASE : 1);
        const distance = rising
            ? (WALK_SPEED * elapsed * elapsed) / (2 * EASE)
            : falling
                ? WALK_SPEED * cruise - (WALK_SPEED * left * left) / (2 * EASE)
                : WALK_SPEED * (elapsed - EASE / 2);
        const here = along(path, distance);
        // Hướng mặt theo dây cung quanh vị trí hiện tại nên góc rẽ được lượn tròn.
        const behind = along(path, Math.max(0, distance - 0.4));
        const ahead = along(path, Math.min(path.total, distance + 0.4));
        let yaw = yawTowards(behind, ahead);
        yaw = turn(faceFrom, yaw, smooth(elapsed / EASE));
        yaw = turn(yaw, faceTo, smooth(1 - left / EASE));
        return { x: here.x, z: here.z, yaw, tray: serving, cfg: { speed, strideMeters: distance, headYaw: gaze(index, time, 0.18) } };
    }

    const options = serving
        ? [[null, 5, 6], ['bow', 2, 3.2], ['talk', 2, 4]]
        : mode === 'standby'
            ? [[null, 8, 6], ['talk', 1, 4], ['bow', 1, 3.2]]
            : [[null, 2, 5], ['wipe_table', 6, 7, true]];
    const work = activity(index * 31 + 1, clock - walkTime, 8, options);
    // Không bắt đầu việc dở khi sắp đến lượt đi.
    if (elapsed > SLOT - 1.2) work.action = null;
    const stay = path.total > 0.05 ? faceTo : faceFrom;
    return {
        x: to.x,
        z: to.z,
        yaw: stay,
        tray: serving,
        cfg: { ...work, speed: 0, headYaw: work.action === 'wipe_table' ? 0 : gaze(index, time) },
    };
}

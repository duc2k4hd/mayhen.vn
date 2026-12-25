/**
 * Mức "Tự động": chỉ khi đo thấy GPU thật sự không kịp thì mới hạ độ phân giải của khung 3D,
 * từng nấc nhỏ, và tăng lại khi máy đã nhẹ. Chữ và nút là HTML nên luôn sắc nét.
 *
 * Nghẽn ở CPU, hoặc máy tự khóa 30 khung/giây để tiết kiệm pin, thì hạ độ phân giải không giúp gì:
 * thử hết các nấc mà không nhanh hơn thì trả lại độ nét đầy đủ và thôi không thử nữa.
 */
const STEP = 0.1;
const MIN_SCALE = 0.7;
const WINDOW = 90; // số khung mỗi lần kết luận, khoảng 1,5–3 giây
const SLOW_MS = 26; // màn 60 Hz lỡ nhịp thì nhảy lên 33 ms; màn 90 Hz chạy nửa nhịp là 22 ms, vẫn ổn
const FAST_MS = 23;
const MIN_GAIN = 0.9; // phải nhanh hơn ít nhất 10% mới đáng giữ độ phân giải thấp
const RAISE_COOLDOWN_MS = 12000;

const percentile = (values, ratio) => [...values].sort((a, b) => a - b)[Math.floor((values.length - 1) * ratio)];

export class AdaptiveResolution {
    constructor() {
        this.scale = 1;
        this.ceiling = 1;
        this.changedAt = 0;
        this.lastStep = 0;
        this.slowBefore = 0; // nhịp khung hình lúc bắt đầu hạ
        this.gaveUp = false;
        this.reset();
    }

    reset() {
        this.intervals = [];
        this.cpuTimes = [];
    }

    /**
     * @param {number} interval thời gian từ khung trước (ms)
     * @param {number} cpuMs thời gian JavaScript dùng cho khung trước
     * @returns {boolean} true nếu `scale` vừa đổi
     */
    sample(now, interval, cpuMs) {
        if (this.gaveUp) return false;
        // Vừa quay lại tab hoặc đang nạp cảnh: không phản ánh sức máy.
        if (interval > 250) {
            this.reset();
            return false;
        }
        this.intervals.push(interval);
        this.cpuTimes.push(cpuMs);
        if (this.intervals.length < WINDOW) return false;

        const typical = percentile(this.intervals, 0.5);
        const spikes = percentile(this.intervals, 0.9);
        const cpu = percentile(this.cpuTimes, 0.5);
        this.reset();

        if (typical > SLOW_MS) {
            if (this.scale <= MIN_SCALE) {
                if (typical <= this.slowBefore * MIN_GAIN) return false;
                this.gaveUp = true;
                return this._change(now, 1 - this.scale);
            }
            if (cpu > typical * 0.6) return false;
            // Vừa tăng lên mà đã chậm lại: nhớ trần này để không nhấp nháy qua lại.
            if (this.lastStep > 0 && now - this.changedAt < RAISE_COOLDOWN_MS * 2) this.ceiling = this.scale - STEP;
            if (this.scale === 1) this.slowBefore = typical;
            return this._change(now, -STEP);
        }
        if (spikes < FAST_MS && this.scale + STEP <= this.ceiling + 0.001 && now - this.changedAt > RAISE_COOLDOWN_MS) {
            return this._change(now, STEP);
        }
        return false;
    }

    _change(now, step) {
        this.scale = Math.min(1, Math.max(MIN_SCALE, Math.round((this.scale + step) * 100) / 100));
        this.lastStep = step;
        this.changedAt = now;
        return true;
    }
}

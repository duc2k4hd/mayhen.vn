/**
 * Hàng đợi tải nhân vật và hoạt ảnh: tải vài tệp một lúc, thứ đang cần hiện được chen lên trước,
 * và chia việc đưa dữ liệu lên GPU ra nhiều khung hình để không bị khựng.
 */
export class LoadQueue {
    constructor(limit = 3) {
        this.limit = limit;
        this.active = 0;
        this.waiting = [];
        this.slotChain = Promise.resolve();
    }

    /** @returns {Promise<any>} kết quả của `task` */
    add(key, task, urgent = false) {
        return new Promise((resolve, reject) => {
            const job = { key, task, resolve, reject };
            if (urgent) this.waiting.unshift(job);
            else this.waiting.push(job);
            this._next();
        });
    }

    /** Thứ vừa cần hiện trên màn hình thì chuyển lên đầu hàng. */
    promote(key) {
        const index = this.waiting.findIndex((job) => job.key === key);
        if (index > 0) this.waiting.unshift(...this.waiting.splice(index, 1));
    }

    /** Chờ tới lượt đưa một phần dữ liệu lên GPU: mỗi khung hình chỉ cho qua một lượt. */
    uploadSlot() {
        this.slotChain = this.slotChain.then(() => new Promise((resolve) => {
            // Tab ẩn thì requestAnimationFrame không chạy, nên có hẹn giờ dự phòng.
            const timer = setTimeout(resolve, 120);
            requestAnimationFrame(() => {
                clearTimeout(timer);
                resolve();
            });
        }));
        return this.slotChain;
    }

    _next() {
        while (this.active < this.limit && this.waiting.length) {
            const job = this.waiting.shift();
            this.active++;
            Promise.resolve()
                .then(job.task)
                .then(job.resolve, job.reject)
                .finally(() => {
                    this.active--;
                    this._next();
                });
        }
    }
}

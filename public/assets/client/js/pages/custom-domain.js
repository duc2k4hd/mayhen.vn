/**
 * MAYHEN.VN — Tự động kiểm tra DNS liên tục kiểu Cloudflare trên trang quản lý Tên Miền Riêng
 * 100% Pure Vanilla ES Module
 */
document.addEventListener('DOMContentLoaded', () => {
    const box = document.getElementById('mayhenDomainAutoCheck');
    if (!box) {
        return;
    }

    const statusUrl = box.getAttribute('data-status-url') || '';
    const initialStatus = box.getAttribute('data-status') || 'pending';
    if (!statusUrl || initialStatus === 'active') {
        return;
    }

    const badgeEl = box.querySelector('[data-domain-live-badge]');
    const msgEl = box.querySelector('[data-domain-live-msg]');
    const metaEl = box.querySelector('[data-domain-live-meta]');
    const countdownEl = box.querySelector('[data-domain-countdown]');
    const checkNowBtn = box.querySelector('[data-domain-check-now]');

    const INTERVAL_SEC = 20;
    const MAX_POLLS = 30;
    let remaining = INTERVAL_SEC;
    let pollCount = 0;
    let isChecking = false;
    let timerId = 0;

    async function runCheck() {
        if (isChecking) {
            return;
        }
        isChecking = true;
        if (checkNowBtn) {
            checkNowBtn.disabled = true;
            checkNowBtn.textContent = 'Đang kiểm tra DNS...';
        }

        try {
            const res = await fetch(statusUrl, {
                method: 'GET',
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const data = await res.json();

            if (msgEl && data.message) {
                msgEl.textContent = data.message;
            }
            if (metaEl && data.checked_at) {
                metaEl.textContent = `Kiểm tra gần nhất lúc ${data.checked_at}`;
            }

            if (res.ok && data.verified) {
                window.clearInterval(timerId);
                box.style.background = '#F2F8F5';
                box.style.borderColor = '#B7DFC9';
                if (badgeEl) {
                    badgeEl.textContent = '✓ Đã kết nối DNS & Hoạt động';
                    badgeEl.style.background = '#E8F5E9';
                    badgeEl.style.color = '#1B5E3C';
                }
                if (countdownEl) {
                    countdownEl.textContent = 'Tên miền đã kích hoạt thành công! Đang làm mới trang...';
                }
                window.setTimeout(() => window.location.reload(), 1500);
                return;
            }
        } catch {
            if (msgEl) {
                msgEl.textContent = 'Tạm thời không thể kết nối máy chủ kiểm tra DNS. Hệ thống sẽ tự thử lại.';
            }
        } finally {
            isChecking = false;
            remaining = INTERVAL_SEC;
            if (checkNowBtn) {
                checkNowBtn.disabled = false;
                checkNowBtn.textContent = 'Kiểm Tra Ngay';
            }
        }
    }

    if (checkNowBtn) {
        checkNowBtn.addEventListener('click', () => {
            remaining = INTERVAL_SEC;
            runCheck();
        });
    }

    timerId = window.setInterval(() => {
        if (document.hidden || isChecking) {
            return;
        }
        remaining -= 1;
        if (countdownEl) {
            countdownEl.textContent = `Tự động kiểm tra lại sau ${Math.max(1, remaining)} giây (hệ thống nền vẫn tự quét mỗi 5 phút kể cả khi bạn đóng trang).`;
        }
        if (remaining <= 0) {
            pollCount += 1;
            if (pollCount > MAX_POLLS) {
                window.clearInterval(timerId);
                if (countdownEl) {
                    countdownEl.textContent = 'Đã tạm dừng tự động kiểm tra trên trình duyệt. Máy chủ vẫn tiếp tục quét DNS mỗi 5 phút.';
                }
                return;
            }
            runCheck();
        }
    }, 1000);
});

/**
 * MAYHEN.VN — CLOUDFLARE TURNSTILE STRICT FORM GUARD
 * Pure Vanilla ES Module — Chỉ nạp tại /dang-nhap, /dang-ky, /admin/login, /staff/login
 *
 * Nguyên tắc Fail-Closed:
 * - Khóa cứng nút Submit ngay khi tải trang (chặn cả click lẫn phím Enter).
 * - Chỉ MỞ KHÓA khi Cloudflare Turnstile kết nối và xác minh thành công (callback trả token hợp lệ).
 * - Khi lỗi kết nối, sai tên miền, hết hạn token hoặc chưa tải được script -> giữ KHÓA nút Submit và báo lỗi rõ ràng.
 */
(() => {
    const initTurnstileGuards = () => {
        const wraps = Array.from(document.querySelectorAll('[data-mayhen-turnstile-wrap="1"]'));
        if (wraps.length === 0) {
            return;
        }

        wraps.forEach((wrap) => {
            const form = wrap.closest('form');
            const widgetEl = wrap.querySelector('[data-mayhen-turnstile="1"]');
            const statusEl = wrap.querySelector('[data-turnstile-status]');
            const retryBtn = wrap.querySelector('[data-turnstile-retry]');
            if (!form || !widgetEl) {
                return;
            }

            const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
            const isConfigured = widgetEl.dataset.configured === '1';
            let widgetId = null;
            let pollTimer = null;
            let loadElapsedMs = 0;

            const setStatus = (state, text, showRetry = false) => {
                if (statusEl) {
                    statusEl.dataset.state = state;
                    statusEl.textContent = text;
                }
                if (retryBtn) {
                    retryBtn.hidden = !showRetry;
                }
            };

            const getToken = () => {
                const input = form.querySelector('input[name="cf-turnstile-response"]');
                return input && typeof input.value === 'string' ? input.value.trim() : '';
            };

            const lockSubmit = () => {
                form.dataset.turnstileVerified = '0';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.dataset.turnstileLocked = 'true';
                }
            };

            const unlockSubmit = () => {
                form.dataset.turnstileVerified = '1';
                if (submitBtn) {
                    submitBtn.disabled = false;
                    delete submitBtn.dataset.turnstileLocked;
                }
            };

            // Khóa ngay lập tức trước khi người dùng có thể bấm nút hoặc nhấn Enter
            lockSubmit();

            // Chặn cứng ở pha capture (chạy trước cả AJAX handler của /admin/login lẫn native submit)
            form.addEventListener('submit', (event) => {
                if (form.dataset.turnstileVerified !== '1' || getToken() === '') {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    lockSubmit();
                    setStatus(
                        'error',
                        '⚠ Chưa hoàn tất xác minh bảo mật Cloudflare Turnstile (tick xanh). Chưa thể đăng nhập lúc này.',
                        isConfigured
                    );
                }
            }, true);

            if (!isConfigured) {
                setStatus(
                    'error',
                    '⚠ Xác minh Cloudflare Turnstile đang bật nhưng chưa cấu hình đủ Site Key / Secret Key. Vui lòng kiểm tra .env hoặc tắt tạm trong Quản trị.',
                    false
                );
                return;
            }

            const mountWidget = () => {
                if (!window.turnstile || typeof window.turnstile.render !== 'function') {
                    return false;
                }

                if (widgetId !== null) {
                    try {
                        window.turnstile.reset(widgetId);
                        lockSubmit();
                        setStatus('pending', '⏳ Đang kết nối lại xác minh bảo mật Cloudflare...', false);
                        return true;
                    } catch {
                        widgetId = null;
                        widgetEl.innerHTML = '';
                    }
                }

                try {
                    widgetId = window.turnstile.render(widgetEl, {
                        sitekey: widgetEl.dataset.sitekey || '',
                        theme: widgetEl.dataset.theme || 'light',
                        language: widgetEl.dataset.language || 'vi',
                        size: widgetEl.dataset.size || 'flexible',
                        'response-field': true,
                        'response-field-name': 'cf-turnstile-response',
                        callback: (token) => {
                            if (typeof token === 'string' && token.trim() !== '') {
                                unlockSubmit();
                                setStatus('ok', '✓ Đã kết nối & xác minh bảo mật Cloudflare thành công.', false);
                            } else {
                                lockSubmit();
                                setStatus('error', '⚠ Không nhận được mã xác minh từ Cloudflare. Vui lòng thử lại.', true);
                            }
                        },
                        'error-callback': (errorCode) => {
                            lockSubmit();
                            const codeSuffix = errorCode ? ` (Mã lỗi: ${errorCode})` : '';
                            setStatus(
                                'error',
                                `⚠ Kết nối bảo mật Cloudflare thất bại${codeSuffix}. Không thể đăng nhập khi chưa xác minh thành công.`,
                                true
                            );
                            return true;
                        },
                        'expired-callback': () => {
                            lockSubmit();
                            setStatus(
                                'warning',
                                '⚠ Phiên xác minh Cloudflare đã hết hạn. Vui lòng tích xác minh lại để đăng nhập.',
                                true
                            );
                        },
                        'timeout-callback': () => {
                            lockSubmit();
                            setStatus(
                                'error',
                                '⚠ Quá thời gian chờ xác minh Cloudflare. Vui lòng bấm thử lại.',
                                true
                            );
                        },
                    });
                    return true;
                } catch {
                    lockSubmit();
                    setStatus(
                        'error',
                        '⚠ Không thể khởi tạo khung xác minh Cloudflare Turnstile. Vui lòng tải lại trang.',
                        true
                    );
                    return false;
                }
            };

            const startWaitForApi = () => {
                if (pollTimer) {
                    clearInterval(pollTimer);
                    pollTimer = null;
                }
                loadElapsedMs = 0;
                lockSubmit();
                setStatus('pending', '⏳ Đang kết nối bảo mật Cloudflare Turnstile...', false);

                if (mountWidget()) {
                    return;
                }

                pollTimer = setInterval(() => {
                    loadElapsedMs += 150;
                    if (mountWidget()) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                        return;
                    }
                    if (loadElapsedMs >= 10000) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                        lockSubmit();
                        setStatus(
                            'error',
                            '⚠ Không thể kết nối máy chủ Cloudflare Turnstile (kiểm tra mạng hoặc trình chặn quảng cáo). Không thể đăng nhập khi chưa xác minh thành công.',
                            true
                        );
                    }
                }, 150);
            };

            if (retryBtn) {
                retryBtn.addEventListener('click', () => {
                    startWaitForApi();
                });
            }

            form.addEventListener('mayhen:turnstile-reset', () => {
                lockSubmit();
                if (widgetId !== null && window.turnstile && typeof window.turnstile.reset === 'function') {
                    try {
                        window.turnstile.reset(widgetId);
                        setStatus('warning', '⏳ Vui lòng xác minh lại bảo mật Cloudflare trước khi thử tiếp.', false);
                        return;
                    } catch {
                        // fallback re-init
                    }
                }
                startWaitForApi();
            });

            startWaitForApi();
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTurnstileGuards);
    } else {
        initTurnstileGuards();
    }
})();

/**
 * MAYHEN.VN — CLOUDFLARE TURNSTILE SMART FORM GUARD
 * Pure Vanilla ES Module — Chỉ nạp tại /dang-nhap, /dang-ky, /admin/login, /staff/login
 *
 * Nguyên tắc "Chặt Khi Khỏe — Tự Bỏ Qua Khi Lỗi Khóa/Kết Nối":
 * - Khi Cloudflare hoạt động bình thường: khóa cứng nút Submit cho đến khi tick xanh (callback trả token hợp lệ).
 * - Khi phát hiện lỗi Site Key (110100/110110), tên miền chưa cấp phép (110200), cấu hình (110420/110430),
 *   trình duyệt không hỗ trợ (110500/110510), lỗi nội bộ iframe Cloudflare (200xxx/300xxx/400xxx) hoặc không tải được api.js:
 *   tự động ẩn widget, mở khóa nút Đăng nhập và đính kèm chữ ký fallback theo phiên để KHÔNG ảnh hưởng khách hàng.
 * - Khi Cloudflare chủ động chặn bot (600010) hoặc token hết hạn/quá thời gian chờ -> giữ khóa nút và yêu cầu xác minh lại.
 */
(() => {
    const AUTO_BYPASS_CODES = new Set([
        '110100',
        '110110',
        '110200',
        '110420',
        '110430',
        '110500',
        '110510',
        'script_load_failed',
        'render_exception',
    ]);

    const isKeyOrConnectionErrorCode = (errorCode) => {
        const normalized = String(errorCode ?? '').trim();
        if (normalized === '') {
            return false;
        }
        if (AUTO_BYPASS_CODES.has(normalized)) {
            return true;
        }
        return /^[234]00\d{3}$/.test(normalized);
    };

    const setHiddenField = (form, name, value) => {
        let input = form.querySelector(`input[name="${name}"]`);
        if (value === '') {
            if (input) {
                input.remove();
            }
            return;
        }
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            form.appendChild(input);
        }
        input.value = value;
    };

    const initTurnstileGuards = () => {
        const wraps = Array.from(document.querySelectorAll('[data-mayhen-turnstile-wrap="1"]'));
        if (wraps.length === 0) {
            return;
        }

        const apiScript = document.querySelector('script[data-mayhen-turnstile-api="1"]');
        let scriptLoadFailed = false;
        const scriptErrorListeners = [];

        if (apiScript) {
            apiScript.addEventListener('error', () => {
                scriptLoadFailed = true;
                scriptErrorListeners.forEach((fn) => fn());
            }, { once: true });
        }

        wraps.forEach((wrap) => {
            const form = wrap.closest('form');
            const widgetEl = wrap.querySelector('[data-mayhen-turnstile="1"]');
            const statusRow = wrap.querySelector('[data-turnstile-status-row]');
            const statusEl = wrap.querySelector('[data-turnstile-status]');
            const retryBtn = wrap.querySelector('[data-turnstile-retry]');
            if (!form || !widgetEl) {
                return;
            }

            const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
            const authPanel = form.closest('.mayhen_auth_form_panel') || form.parentElement;
            const googleBtns = authPanel
                ? Array.from(authPanel.querySelectorAll('[data-turnstile-google-btn="1"]'))
                : [];
            const fallbackTs = widgetEl.dataset.fallbackTs || '';
            const fallbackSig = widgetEl.dataset.fallbackSig || '';
            let widgetId = null;
            let pollTimer = null;
            let loadElapsedMs = 0;

            const setStatus = (state, text, showRetry = false) => {
                const visible = Boolean(text) || showRetry;
                if (statusRow) {
                    statusRow.hidden = !visible;
                }
                if (statusEl) {
                    statusEl.dataset.state = state;
                    statusEl.textContent = text || '';
                }
                if (retryBtn) {
                    retryBtn.hidden = !showRetry;
                }
            };

            const clearStatus = () => {
                setStatus('idle', '', false);
            };

            const clearFallbackFields = () => {
                delete form.dataset.turnstileBypassed;
                setHiddenField(form, 'cf-turnstile-fallback-code', '');
                setHiddenField(form, 'cf-turnstile-fallback-ts', '');
                setHiddenField(form, 'cf-turnstile-fallback-sig', '');
            };

            const getToken = () => {
                const input = form.querySelector('input[name="cf-turnstile-response"]');
                return input && typeof input.value === 'string' ? input.value.trim() : '';
            };

            const lockSubmit = () => {
                if (form.dataset.turnstileBypassed === '1') {
                    return;
                }
                form.dataset.turnstileVerified = '0';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.dataset.turnstileLocked = 'true';
                }
                googleBtns.forEach((btn) => {
                    btn.dataset.turnstileLocked = 'true';
                    btn.setAttribute('aria-disabled', 'true');
                });
            };

            const unlockSubmit = () => {
                form.dataset.turnstileVerified = '1';
                if (submitBtn) {
                    submitBtn.disabled = false;
                    delete submitBtn.dataset.turnstileLocked;
                }
                googleBtns.forEach((btn) => {
                    delete btn.dataset.turnstileLocked;
                    btn.removeAttribute('aria-disabled');
                });
            };

            const activateAutoBypass = (reasonCode) => {
                if (pollTimer) {
                    clearInterval(pollTimer);
                    pollTimer = null;
                }

                form.dataset.turnstileBypassed = '1';
                form.dataset.turnstileVerified = '1';
                form.dataset.turnstileBypassCode = String(reasonCode);
                setHiddenField(form, 'cf-turnstile-fallback-code', String(reasonCode));
                setHiddenField(form, 'cf-turnstile-fallback-ts', fallbackTs);
                setHiddenField(form, 'cf-turnstile-fallback-sig', fallbackSig);

                // Gỡ sạch iframe lỗi + ẩn tuyệt đối khung Turnstile (tránh bị display:flex ghi đè [hidden])
                clearStatus();
                widgetEl.innerHTML = '';
                wrap.hidden = true;
                wrap.style.setProperty('display', 'none', 'important');
                unlockSubmit();

                if (typeof console !== 'undefined' && typeof console.warn === 'function') {
                    console.warn('[MayHen Turnstile] Tự động bỏ qua do lỗi khóa hoặc kết nối Cloudflare:', reasonCode);
                }
            };

            // Khóa nút đăng nhập & nút Google trong lúc chờ Cloudflare xác minh
            lockSubmit();

            // Chặn gửi form ở pha capture khi Cloudflare đang khỏe nhưng chưa tick xanh
            form.addEventListener('submit', (event) => {
                if (form.dataset.turnstileBypassed === '1') {
                    return;
                }
                if (form.dataset.turnstileVerified !== '1' || getToken() === '') {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                    lockSubmit();
                    setStatus(
                        'error',
                        'Vui lòng đợi xác minh bảo mật Cloudflare hoàn tất (tick xanh) trước khi đăng nhập.',
                        true
                    );
                }
            }, true);

            // Chặn bấm "Tiếp tục bằng Google" trước khi Cloudflare tick xanh và tự đính kèm mã xác minh/fallback hợp lệ
            googleBtns.forEach((btn) => {
                const baseHref = btn.getAttribute('href') || '';
                btn.addEventListener('click', (event) => {
                    if (form.dataset.turnstileBypassed === '1') {
                        if (baseHref) {
                            try {
                                const url = new URL(baseHref, window.location.origin);
                                url.searchParams.set('cf-turnstile-fallback-code', form.dataset.turnstileBypassCode || 'script_load_failed');
                                url.searchParams.set('cf-turnstile-fallback-ts', fallbackTs);
                                url.searchParams.set('cf-turnstile-fallback-sig', fallbackSig);
                                btn.setAttribute('href', url.toString());
                            } catch {
                                // giữ nguyên href gốc
                            }
                        }
                        return;
                    }

                    const token = getToken();
                    if (form.dataset.turnstileVerified !== '1' || token === '') {
                        event.preventDefault();
                        event.stopImmediatePropagation();
                        lockSubmit();
                        setStatus(
                            'error',
                            'Vui lòng hoàn tất xác minh bảo mật Cloudflare (tick xanh) trước khi tiếp tục bằng Google.',
                            true
                        );
                        return;
                    }

                    if (baseHref) {
                        try {
                            const url = new URL(baseHref, window.location.origin);
                            url.searchParams.set('cf-turnstile-response', token);
                            btn.setAttribute('href', url.toString());
                        } catch {
                            // giữ nguyên href gốc
                        }
                    }
                }, true);
            });

            const mountWidget = () => {
                if (form.dataset.turnstileBypassed === '1') {
                    return true;
                }
                if (!window.turnstile || typeof window.turnstile.render !== 'function') {
                    return false;
                }

                if (widgetId !== null) {
                    try {
                        window.turnstile.reset(widgetId);
                        lockSubmit();
                        clearStatus();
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
                        retry: 'never',
                        'response-field': true,
                        'response-field-name': 'cf-turnstile-response',
                        callback: (token) => {
                            if (typeof token === 'string' && token.trim() !== '') {
                                clearFallbackFields();
                                clearStatus();
                                unlockSubmit();
                            } else {
                                lockSubmit();
                                setStatus('error', 'Không nhận được mã xác minh từ Cloudflare. Vui lòng thử lại.', true);
                            }
                        },
                        'error-callback': (errorCode) => {
                            if (isKeyOrConnectionErrorCode(errorCode)) {
                                activateAutoBypass(String(errorCode));
                                return true;
                            }

                            lockSubmit();
                            const codeSuffix = errorCode ? ` (Mã lỗi: ${errorCode})` : '';
                            setStatus(
                                'error',
                                `Xác minh bảo mật Cloudflare chưa thành công${codeSuffix}. Vui lòng bấm thử lại.`,
                                true
                            );
                            return true;
                        },
                        'expired-callback': () => {
                            if (form.dataset.turnstileBypassed === '1') {
                                return;
                            }
                            lockSubmit();
                            setStatus(
                                'warning',
                                'Phiên xác minh Cloudflare đã hết hạn. Vui lòng tích xác minh lại để đăng nhập.',
                                true
                            );
                        },
                        'timeout-callback': () => {
                            if (form.dataset.turnstileBypassed === '1') {
                                return;
                            }
                            lockSubmit();
                            setStatus(
                                'error',
                                'Quá thời gian chờ xác minh Cloudflare. Vui lòng bấm thử lại.',
                                true
                            );
                        },
                    });
                    return true;
                } catch {
                    activateAutoBypass('render_exception');
                    return true;
                }
            };

            const startWaitForApi = () => {
                if (form.dataset.turnstileBypassed === '1') {
                    return;
                }
                if (pollTimer) {
                    clearInterval(pollTimer);
                    pollTimer = null;
                }
                if (scriptLoadFailed) {
                    activateAutoBypass('script_load_failed');
                    return;
                }

                loadElapsedMs = 0;
                lockSubmit();
                clearStatus();

                if (mountWidget()) {
                    return;
                }

                pollTimer = setInterval(() => {
                    loadElapsedMs += 150;
                    if (scriptLoadFailed) {
                        activateAutoBypass('script_load_failed');
                        return;
                    }
                    if (mountWidget()) {
                        clearInterval(pollTimer);
                        pollTimer = null;
                        return;
                    }
                    if (loadElapsedMs >= 7000) {
                        activateAutoBypass('script_load_failed');
                    }
                }, 150);
            };

            scriptErrorListeners.push(() => {
                if (form.dataset.turnstileBypassed !== '1' && form.dataset.turnstileVerified !== '1') {
                    activateAutoBypass('script_load_failed');
                }
            });

            if (retryBtn) {
                retryBtn.addEventListener('click', () => {
                    startWaitForApi();
                });
            }

            form.addEventListener('mayhen:turnstile-reset', () => {
                if (form.dataset.turnstileBypassed === '1') {
                    return;
                }
                lockSubmit();
                if (widgetId !== null && window.turnstile && typeof window.turnstile.reset === 'function') {
                    try {
                        window.turnstile.reset(widgetId);
                        clearStatus();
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

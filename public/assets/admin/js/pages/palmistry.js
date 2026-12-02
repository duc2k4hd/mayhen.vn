/**
 * MAYHEN.VN — ADMIN PALMISTRY CONTROL PANEL JS
 * Pure Vanilla ES Module · Zero inline scripts, zero external libraries.
 */

function initAdminPalmistry() {
    const root = document.getElementById('mayhenAdminPalmistryRoot');
    if (!root) {
        return;
    }

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const probeBox = document.getElementById('palmAdminProbeResult');

    const showProbeResult = (title, payload) => {
        if (!probeBox) return;
        probeBox.classList.add('is-visible');
        probeBox.textContent = `${title}\n${JSON.stringify(payload, null, 2)}`;
    };

    const runPostProbe = async (btn, label) => {
        const url = btn.dataset.endpoint;
        if (!url) return;

        const originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Đang kiểm tra...';

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
            });
            const data = await res.json();
            showProbeResult(`[${res.status}] ${label}`, data);
        } catch (err) {
            showProbeResult(`[ERROR] ${label}`, { message: err?.message || 'Lỗi kết nối.' });
        } finally {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    };

    const testConnBtn = document.getElementById('palmTestConnectionBtn');
    testConnBtn?.addEventListener('click', () => runPostProbe(testConnBtn, 'Kiểm tra kết nối 9router & Model Alias'));

    const validateSchemasBtn = document.getElementById('palmValidateSchemasBtn');
    validateSchemasBtn?.addEventListener('click', () => runPostProbe(validateSchemasBtn, 'Kiểm định JSON Schema (Vision & Interpretation)'));

    // Event delegation for blurred abuse image reveal & prompt text expand
    root.addEventListener('click', (event) => {
        const revealBtn = event.target.closest('[data-palm-toggle-blur]');
        if (revealBtn) {
            const wrap = revealBtn.closest('.mayhen_admin_palmistry_abuse_thumb_wrap');
            const img = wrap?.querySelector('.mayhen_admin_palmistry_abuse_thumb');
            if (img) {
                const revealed = img.classList.toggle('is-revealed');
                revealBtn.textContent = revealed ? 'Làm mờ lại' : 'Hiện ảnh kiểm duyệt';
            }
            return;
        }

        const expandBtn = event.target.closest('[data-palm-toggle-prompt]');
        if (expandBtn) {
            const cell = expandBtn.closest('td');
            const pre = cell?.querySelector('.mayhen_admin_palmistry_prompt_preview');
            if (pre) {
                const expanded = pre.classList.toggle('is-expanded');
                expandBtn.textContent = expanded ? 'Thu gọn' : 'Xem đầy đủ';
            }
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdminPalmistry);
} else {
    initAdminPalmistry();
}

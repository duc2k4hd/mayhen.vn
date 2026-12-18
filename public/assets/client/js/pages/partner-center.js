/**
 * Partner Center Vanilla ES Module
 * - Thu gọn Sidebar Desktop (lưu localStorage)
 * - Mở/Đóng Drawer "Thêm" trên Mobile
 * - Sao chép liên kết gian hàng
 * - Chống bấm đúp khi gửi biểu mẫu
 */
document.addEventListener('DOMContentLoaded', () => {
    const shell = document.getElementById('mayhenPcShell');
    const toggleBtn = document.querySelector('[data-pc-sidebar-toggle]');
    if (shell && toggleBtn) {
        if (window.localStorage.getItem('mayhen_pc_collapsed') === '1') {
            shell.classList.add('is-collapsed');
        }
        toggleBtn.addEventListener('click', () => {
            shell.classList.toggle('is-collapsed');
            window.localStorage.setItem('mayhen_pc_collapsed', shell.classList.contains('is-collapsed') ? '1' : '0');
        });
    }

    const drawer = document.getElementById('mayhenPcDrawer');
    document.querySelectorAll('[data-pc-drawer-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (drawer) {
                drawer.classList.add('is-open');
            }
        });
    });
    document.querySelectorAll('[data-pc-drawer-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (drawer) {
                drawer.classList.remove('is-open');
            }
        });
    });
    if (drawer) {
        drawer.addEventListener('click', (e) => {
            if (e.target === drawer) {
                drawer.classList.remove('is-open');
            }
        });
    }

    document.querySelectorAll('[data-pc-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.getAttribute('data-pc-copy') || '';
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                const old = btn.textContent;
                btn.textContent = 'Đã sao chép';
                window.setTimeout(() => { btn.textContent = old; }, 1600);
            } catch {
                window.prompt('Sao chép đường dẫn:', text);
            }
        });
    });

    document.querySelectorAll('form[data-pc-single-submit]').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('button[type="submit"]').forEach((b) => {
                b.setAttribute('data-original-text', b.textContent || '');
                b.disabled = true;
            });
        });
    });
});

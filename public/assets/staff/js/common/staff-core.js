/**
 * MAYHEN.VN — STAFF PORTAL CORE JAVASCRIPT
 * Pure Native ES Module (Zero Frameworks, Zero Dependencies)
 * Prefix: mayhen_staff_*
 */

document.addEventListener('DOMContentLoaded', () => {
    initStaffSidebar();
    initStaffUserDropdown();
    initStaffCommandPalette();
    initStaffMobileSheets();
    initStaffSidebarFilter();
    initStaffActionCollapse();
    initStaffFilterCollapse();
    initStaffTabAutoCenter();
    initStaffKeyboardGuard();
    initStaffMacroInsert();
    initStaffCopyButtons();
});

function normalizeVi(str) {
    return String(str || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .toLowerCase();
}

function scrollStaffSidebarToCenter(targetLink = null, behavior = 'auto') {
    const sidebar = document.querySelector('.mayhen_staff_sidebar');
    if (!sidebar) return;

    const item = targetLink || sidebar.querySelector('.mayhen_staff_nav_link.is-active');
    if (!item || item.classList.contains('is-filter-hidden')) return;

    const sRect = sidebar.getBoundingClientRect();
    const iRect = item.getBoundingClientRect();
    if (sRect.height <= 0 || iRect.height <= 0) return;

    const stickySearch = sidebar.querySelector('.mayhen_staff_sidebar_search');
    const stickyH =
        stickySearch && window.getComputedStyle(stickySearch).display !== 'none'
            ? stickySearch.getBoundingClientRect().height
            : 0;

    const usableH = Math.max(80, sRect.height - stickyH);
    const topInSidebar = sidebar.scrollTop + (iRect.top - sRect.top);
    const desired = topInSidebar - stickyH - usableH / 2 + iRect.height / 2;
    const clamped = Math.min(Math.max(0, sidebar.scrollHeight - sidebar.clientHeight), Math.max(0, desired));

    if (typeof sidebar.scrollTo === 'function') {
        sidebar.scrollTo({ top: clamped, behavior });
    } else {
        sidebar.scrollTop = clamped;
    }
}

function syncStaffScrollLock() {
    const layout = document.querySelector('.mayhen_staff_layout');
    const quickSheet = document.getElementById('mayhen_staff_quick_sheet');
    const moreSheet = document.getElementById('mayhen_staff_more_sheet');
    const locked =
        Boolean(layout?.classList.contains('sidebar-mobile-open')) ||
        Boolean(quickSheet && !quickSheet.hidden) ||
        Boolean(moreSheet && !moreSheet.hidden);
    document.body.classList.toggle('mayhen_staff_scroll_lock', locked);
}

function initStaffSidebar() {
    const layout = document.querySelector('.mayhen_staff_layout');
    const sidebar = document.querySelector('.mayhen_staff_sidebar');
    const toggleBtn = document.querySelector('.mayhen_staff_sidebar_toggle');
    const backdrop = document.querySelector('.mayhen_staff_backdrop');

    if (!layout || !toggleBtn) return;

    if (window.innerWidth >= 992 && localStorage.getItem('mayhen_staff_sidebar_collapsed') === 'true') {
        layout.classList.add('sidebar-collapsed');
    }

    requestAnimationFrame(() => scrollStaffSidebarToCenter(null, 'auto'));
    window.addEventListener('load', () => scrollStaffSidebarToCenter(null, 'auto'), { once: true });

    const toggleMobileDrawer = () => {
        const willOpen = !layout.classList.contains('sidebar-mobile-open');
        const quickSheet = document.getElementById('mayhen_staff_quick_sheet');
        const moreSheet = document.getElementById('mayhen_staff_more_sheet');
        if (quickSheet) quickSheet.hidden = true;
        if (moreSheet) moreSheet.hidden = true;
        layout.classList.toggle('sidebar-mobile-open', willOpen);
        syncStaffScrollLock();
        if (willOpen) {
            requestAnimationFrame(() => scrollStaffSidebarToCenter(null, 'auto'));
            setTimeout(() => scrollStaffSidebarToCenter(null, 'smooth'), 120);
        }
    };

    toggleBtn.addEventListener('click', (e) => {
        e.preventDefault();
        if (window.innerWidth >= 992) {
            layout.classList.toggle('sidebar-collapsed');
            localStorage.setItem(
                'mayhen_staff_sidebar_collapsed',
                layout.classList.contains('sidebar-collapsed') ? 'true' : 'false'
            );
            requestAnimationFrame(() => scrollStaffSidebarToCenter(null, 'smooth'));
            setTimeout(() => scrollStaffSidebarToCenter(null, 'smooth'), 180);
        } else {
            toggleMobileDrawer();
        }
    });

    document.querySelectorAll('[data-staff-menu-trigger]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            toggleMobileDrawer();
        });
    });

    backdrop?.addEventListener('click', () => {
        layout.classList.remove('sidebar-mobile-open');
        syncStaffScrollLock();
    });

    sidebar?.addEventListener('click', (e) => {
        const link = e.target.closest('.mayhen_staff_nav_link');
        if (!link) return;
        scrollStaffSidebarToCenter(link, 'smooth');
        if (window.innerWidth < 992) {
            layout.classList.remove('sidebar-mobile-open');
            syncStaffScrollLock();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            layout.classList.remove('sidebar-mobile-open');
            syncStaffScrollLock();
            requestAnimationFrame(() => scrollStaffSidebarToCenter(null, 'auto'));
        }
    });
}

function initStaffUserDropdown() {
    const pill = document.querySelector('.mayhen_staff_user_pill');
    const menu = document.querySelector('.mayhen_staff_user_dropdown');
    if (!pill || !menu) return;

    pill.addEventListener('click', (e) => {
        e.stopPropagation();
        menu.classList.toggle('is-open');
    });

    document.addEventListener('click', (e) => {
        if (!menu.contains(e.target) && !pill.contains(e.target)) {
            menu.classList.remove('is-open');
        }
    });
}

function initStaffCommandPalette() {
    const trigger = document.getElementById('mayhen_staff_cmd_trigger');
    const palette = document.getElementById('mayhen_staff_cmd_palette');
    const input = document.getElementById('mayhen_staff_cmd_input');
    const list = document.getElementById('mayhen_staff_cmd_list');
    if (!palette || !input || !list) return;

    const filter = (q) => {
        const needle = normalizeVi(q.trim());
        const items = Array.from(list.querySelectorAll('.mayhen_staff_cmd_item'));
        let firstVisible = null;
        items.forEach((item) => {
            const hay = normalizeVi(item.dataset.search || item.textContent);
            const show = !needle || hay.includes(needle);
            item.style.display = show ? 'flex' : 'none';
            item.classList.remove('is-selected');
            if (show && !firstVisible) firstVisible = item;
        });
        firstVisible?.classList.add('is-selected');
    };

    const open = () => {
        palette.classList.add('is-open');
        input.value = '';
        filter('');
        setTimeout(() => input.focus(), 40);
    };

    const close = () => palette.classList.remove('is-open');

    trigger?.addEventListener('click', (e) => {
        e.preventDefault();
        open();
    });

    document.querySelectorAll('[data-staff-open-cmd]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const qs = document.getElementById('mayhen_staff_quick_sheet');
            if (qs) qs.hidden = true;
            syncStaffScrollLock();
            open();
        });
    });

    palette.addEventListener('click', (e) => {
        if (e.target === palette) close();
    });

    input.addEventListener('input', () => filter(input.value));

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            const selected = list.querySelector('.mayhen_staff_cmd_item.is-selected');
            if (selected) window.location.href = selected.href;
        }
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            palette.classList.contains('is-open') ? close() : open();
        }
        if (e.key === 'Escape') {
            close();
            const layout = document.querySelector('.mayhen_staff_layout');
            const qs = document.getElementById('mayhen_staff_quick_sheet');
            const ms = document.getElementById('mayhen_staff_more_sheet');
            if (layout) layout.classList.remove('sidebar-mobile-open');
            if (qs) qs.hidden = true;
            if (ms) ms.hidden = true;
            syncStaffScrollLock();
        }
    });
}

function initStaffMobileSheets() {
    const quickSheet = document.getElementById('mayhen_staff_quick_sheet');
    const moreSheet = document.getElementById('mayhen_staff_more_sheet');
    const layout = document.querySelector('.mayhen_staff_layout');

    document.querySelectorAll('[data-staff-quick-trigger]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            if (!quickSheet) return;
            layout?.classList.remove('sidebar-mobile-open');
            if (moreSheet) moreSheet.hidden = true;
            quickSheet.hidden = !quickSheet.hidden;
            syncStaffScrollLock();
        });
    });

    document.querySelectorAll('[data-staff-close-sheet]').forEach((el) => {
        el.addEventListener('click', () => {
            if (quickSheet) quickSheet.hidden = true;
            if (moreSheet) moreSheet.hidden = true;
            syncStaffScrollLock();
        });
    });
}

function initStaffSidebarFilter() {
    const input = document.getElementById('mayhen_staff_sidebar_filter');
    const nav = document.querySelector('.mayhen_staff_nav_menu');
    if (!input || !nav) return;

    input.addEventListener('input', () => {
        const q = normalizeVi(input.value.trim());
        const children = Array.from(nav.children);
        if (!q) {
            children.forEach((el) => el.classList.remove('is-filter-hidden'));
            return;
        }
        let sectionEl = null;
        let visibleCount = 0;
        const flush = () => {
            if (sectionEl) sectionEl.classList.toggle('is-filter-hidden', visibleCount === 0);
        };
        children.forEach((el) => {
            if (el.classList.contains('mayhen_staff_menu_section')) {
                flush();
                sectionEl = el;
                visibleCount = 0;
            } else if (el.classList.contains('mayhen_staff_nav_link')) {
                const match = normalizeVi(el.textContent).includes(q);
                el.classList.toggle('is-filter-hidden', !match);
                if (match) visibleCount += 1;
            }
        });
        flush();
    });
}

function initStaffActionCollapse() {
    const moreSheet = document.getElementById('mayhen_staff_more_sheet');
    const moreList = document.getElementById('mayhen_staff_more_list');

    document.querySelectorAll('.mayhen_staff_page_actions').forEach((bar) => {
        const items = Array.from(bar.children).filter((el) => ['A', 'BUTTON', 'FORM'].includes(el.tagName));
        if (items.length <= 2) return;

        const primary =
            items.find((el) => el.classList.contains('mayhen_staff_btn--primary')) ||
            items[items.length - 1];
        const extras = items.filter((el) => el !== primary);
        extras.forEach((el) => el.classList.add('mayhen_staff_overflow_item'));
        bar.classList.add('has-mobile-collapse');

        const moreBtn = document.createElement('button');
        moreBtn.type = 'button';
        moreBtn.className = 'mayhen_staff_mobile_more_btn';
        moreBtn.textContent = `⋯ Thêm (${extras.length})`;
        moreBtn.addEventListener('click', () => {
            if (!moreSheet || !moreList) return;
            moreList.innerHTML = '';
            extras.forEach((src) => {
                const row = document.createElement('button');
                row.type = 'button';
                row.className = 'mayhen_staff_more_item';
                row.textContent = (src.textContent || 'Thao tác').replace(/\s+/g, ' ').trim();
                row.addEventListener('click', () => {
                    moreSheet.hidden = true;
                    syncStaffScrollLock();
                    if (src.tagName === 'FORM') {
                        src.requestSubmit ? src.requestSubmit() : src.submit();
                    } else {
                        src.click();
                    }
                });
                moreList.appendChild(row);
            });
            moreSheet.hidden = false;
            syncStaffScrollLock();
        });

        bar.appendChild(moreBtn);
    });
}

function initStaffFilterCollapse() {
    document.querySelectorAll('.mayhen_staff_filter_bar').forEach((bar) => {
        const extras = Array.from(bar.querySelectorAll('.mayhen_staff_filter_select'));
        if (extras.length < 2) return;

        extras.forEach((el) => el.classList.add('mayhen_staff_extra_filter'));

        let active = 0;
        extras.forEach((el) => {
            if (el.tagName === 'SELECT' && el.value !== '' && el.selectedIndex > 0) active += 1;
        });

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'mayhen_staff_mobile_filter_btn' + (active > 0 ? ' has-active' : '');
        btn.textContent = active > 0 ? `Lọc (${active})` : 'Bộ lọc';
        btn.addEventListener('click', () => {
            const open = bar.classList.toggle('is-filters-open');
            btn.classList.toggle('is-open', open);
        });

        const submitBtn = bar.querySelector('button[type="submit"]');
        if (submitBtn && submitBtn.parentElement === bar) {
            bar.insertBefore(btn, submitBtn);
        } else {
            bar.appendChild(btn);
        }
    });
}

function initStaffTabAutoCenter() {
    if (window.innerWidth > 767) return;
    document.querySelectorAll('.mayhen_staff_tabs').forEach((strip) => {
        const active = strip.querySelector('.is-active');
        if (active && strip.scrollWidth > strip.clientWidth + 4) {
            strip.scrollLeft = Math.max(0, active.offsetLeft - strip.clientWidth / 2 + active.offsetWidth / 2);
        }
    });
}

function initStaffKeyboardGuard() {
    let timer = null;
    const isInput = (el) => {
        if (!el || el.nodeType !== 1) return false;
        if (el.tagName === 'TEXTAREA' || el.isContentEditable) return true;
        if (el.tagName === 'INPUT') {
            return !['checkbox', 'radio', 'button', 'submit', 'file', 'hidden'].includes((el.type || 'text').toLowerCase());
        }
        return false;
    };
    document.addEventListener('focusin', (e) => {
        if (window.innerWidth <= 991 && isInput(e.target)) {
            clearTimeout(timer);
            document.body.classList.add('mayhen_staff_kb_open');
        }
    });
    document.addEventListener('focusout', () => {
        if (window.innerWidth <= 991) {
            clearTimeout(timer);
            timer = setTimeout(() => {
                if (!isInput(document.activeElement)) {
                    document.body.classList.remove('mayhen_staff_kb_open');
                }
            }, 130);
        }
    });
}

function initStaffMacroInsert() {
    document.querySelectorAll('[data-staff-macro-text]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-staff-macro-target') || 'staff_reply_body';
            const textarea = document.getElementById(targetId);
            if (!textarea) return;
            const snippet = btn.getAttribute('data-staff-macro-text') || '';
            textarea.value = textarea.value.trim() ? `${textarea.value.trim()}\n\n${snippet}` : snippet;
            textarea.focus();
        });
    });
}

function initStaffCopyButtons() {
    document.querySelectorAll('[data-staff-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const val = btn.getAttribute('data-staff-copy') || '';
            if (!val) return;
            try {
                await navigator.clipboard.writeText(val);
            } catch {
                const tmp = document.createElement('input');
                tmp.value = val;
                document.body.appendChild(tmp);
                tmp.select();
                document.execCommand('copy');
                document.body.removeChild(tmp);
            }
            const old = btn.textContent;
            btn.textContent = '✓ Đã chép';
            setTimeout(() => {
                btn.textContent = old;
            }, 1400);
        });
    });
}

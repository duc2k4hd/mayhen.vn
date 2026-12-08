/**
 * MAYHEN.VN — ADMIN PANEL CORE JAVASCRIPT
 * Native Vanilla ES Modules (Zero Frameworks, Zero Dependencies)
 * Prefix: mayhen_admin_*
 */

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initUserDropdown();
    initCopyHelpers();
    initCommandPalette();
    initSearchableSelects();
    initUnsavedChangesGuard();
    initMobileAdminExperience();
});

/**
 * Cuộn đúng mục menu đang chọn (hoặc mục vừa bấm) ra chính giữa chiều dọc của thanh Sidebar.
 * Tính trực tiếp trên container .mayhen_admin_sidebar để tuyệt đối không làm nhảy cuộn trang chính.
 */
function scrollSidebarItemToCenter(targetLink = null, behavior = 'auto') {
    const sidebar = document.querySelector('.mayhen_admin_sidebar');
    if (!sidebar) return;

    const item = targetLink || sidebar.querySelector('.mayhen_admin_nav_link_active');
    if (!item || item.classList.contains('is-mobile-filter-hidden')) return;

    const sidebarRect = sidebar.getBoundingClientRect();
    const itemRect = item.getBoundingClientRect();
    if (sidebarRect.height <= 0 || itemRect.height <= 0) return;

    const stickySearch = sidebar.querySelector('.mayhen_admin_sidebar_mobile_search');
    const stickyOffset =
        stickySearch && window.getComputedStyle(stickySearch).display !== 'none'
            ? stickySearch.getBoundingClientRect().height
            : 0;

    const usableHeight = Math.max(80, sidebarRect.height - stickyOffset);
    const itemTopInsideSidebar = sidebar.scrollTop + (itemRect.top - sidebarRect.top);
    const desiredTop = itemTopInsideSidebar - stickyOffset - usableHeight / 2 + itemRect.height / 2;
    const maxScroll = Math.max(0, sidebar.scrollHeight - sidebar.clientHeight);
    const clampedTop = Math.min(maxScroll, Math.max(0, desiredTop));

    if (typeof sidebar.scrollTo === 'function') {
        sidebar.scrollTo({ top: clampedTop, behavior });
    } else {
        sidebar.scrollTop = clampedTop;
    }
}

/**
 * 1. Sidebar Collapse (Mini Icon-Only Mode) & Mobile Drawer
 */
function initSidebar() {
    const layout = document.querySelector('.mayhen_admin_layout');
    const sidebar = document.querySelector('.mayhen_admin_sidebar');
    const toggleBtn = document.querySelector('.mayhen_admin_sidebar_toggle');
    const backdrop = document.querySelector('.mayhen_admin_backdrop');

    if (!layout || !toggleBtn) return;

    function updateToggleTitle() {
        const isCollapsed = layout.classList.contains('sidebar-collapsed');
        if (isCollapsed) {
            toggleBtn.setAttribute('title', 'Mở rộng menu đầy đủ');
            toggleBtn.setAttribute('aria-label', 'Mở rộng menu đầy đủ');
            toggleBtn.classList.add('is-collapsed');
        } else {
            toggleBtn.setAttribute('title', 'Thu gọn menu (chỉ hiển thị icon)');
            toggleBtn.setAttribute('aria-label', 'Thu gọn menu (chỉ hiển thị icon)');
            toggleBtn.classList.remove('is-collapsed');
        }
    }

    // Restore desktop collapsed state
    const isDesktop = window.innerWidth >= 992;
    if (isDesktop && localStorage.getItem('mayhen_admin_sidebar_collapsed') === 'true') {
        layout.classList.add('sidebar-collapsed');
    }
    updateToggleTitle();

    // Tự động cuộn mục menu đang active ra chính giữa Sidebar ngay khi tải trang (Desktop & Mobile)
    requestAnimationFrame(() => scrollSidebarItemToCenter(null, 'auto'));
    window.addEventListener('load', () => scrollSidebarItemToCenter(null, 'auto'), { once: true });

    toggleBtn.addEventListener('click', (e) => {
        e.preventDefault();
        if (window.innerWidth >= 992) {
            layout.classList.toggle('sidebar-collapsed');
            const isCollapsed = layout.classList.contains('sidebar-collapsed');
            localStorage.setItem('mayhen_admin_sidebar_collapsed', isCollapsed ? 'true' : 'false');
            updateToggleTitle();
            requestAnimationFrame(() => scrollSidebarItemToCenter(null, 'smooth'));
            setTimeout(() => scrollSidebarItemToCenter(null, 'smooth'), 200);
        } else {
            const willOpen = !layout.classList.contains('sidebar-mobile-open');
            layout.classList.toggle('sidebar-mobile-open', willOpen);
            if (willOpen) {
                requestAnimationFrame(() => scrollSidebarItemToCenter(null, 'auto'));
                setTimeout(() => scrollSidebarItemToCenter(null, 'smooth'), 120);
            }
        }
    });

    // Khi bấm chọn bất kỳ mục menu nào trên Desktop hay Mobile -> tự cuộn mượt mục đó ra giữa Sidebar
    if (sidebar) {
        sidebar.addEventListener('click', (e) => {
            const navLink = e.target.closest('.mayhen_admin_nav_link');
            if (!navLink) return;
            scrollSidebarItemToCenter(navLink, 'smooth');
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', () => {
            layout.classList.remove('sidebar-mobile-open');
        });
    }

    // Auto close drawer when resizing to desktop
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            layout.classList.remove('sidebar-mobile-open');
            requestAnimationFrame(() => scrollSidebarItemToCenter(null, 'auto'));
        }
        updateToggleTitle();
    });

    initSidebarTooltip();
}

/**
 * Global Floating Tooltip for Collapsed Sidebar Items (Zero Clipping)
 */
function initSidebarTooltip() {
    let tooltip = document.getElementById('mayhen_admin_sidebar_floating_tooltip');
    if (!tooltip) {
        tooltip = document.createElement('div');
        tooltip.id = 'mayhen_admin_sidebar_floating_tooltip';
        tooltip.className = 'mayhen_admin_sidebar_tooltip';
        tooltip.style.cssText = `
            position: fixed;
            z-index: 10050;
            background: #0F172A;
            color: #FFFFFF;
            font-family: var(--mh-admin-font, 'Open Sans', sans-serif);
            font-size: 0.8125rem;
            font-weight: 500;
            padding: 7px 14px;
            border-radius: 6px;
            white-space: nowrap;
            pointer-events: none;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
            opacity: 0;
            transform: translateX(-4px);
            transition: opacity 0.15s ease, transform 0.15s ease;
            display: none;
            line-height: 1.4;
        `;
        document.body.appendChild(tooltip);
    }

    const links = document.querySelectorAll('.mayhen_admin_nav_link, .mayhen_admin_btn_view_site');
    links.forEach(link => {
        // Tự động gán data-tooltip nếu chưa có
        if (!link.getAttribute('data-tooltip')) {
            const textSpan = link.querySelector('span:not(.mayhen_admin_nav_icon)');
            if (textSpan) {
                link.setAttribute('data-tooltip', textSpan.textContent.trim());
            }
        }

        link.addEventListener('mouseenter', () => {
            const layout = document.querySelector('.mayhen_admin_layout');
            // Chỉ hiển thị tooltip khi sidebar đang thu gọn trên desktop
            if (!layout || !layout.classList.contains('sidebar-collapsed') || window.innerWidth < 992) {
                return;
            }

            const title = link.getAttribute('data-tooltip');
            if (!title) return;

            tooltip.textContent = title;
            tooltip.style.display = 'block';

            const rect = link.getBoundingClientRect();
            const tooltipHeight = tooltip.offsetHeight || 30;
            const top = rect.top + (rect.height / 2) - (tooltipHeight / 2);
            const left = rect.right + 12;

            tooltip.style.top = `${Math.max(10, top)}px`;
            tooltip.style.left = `${left}px`;

            requestAnimationFrame(() => {
                tooltip.style.opacity = '1';
                tooltip.style.transform = 'translateX(0)';
            });
        });

        link.addEventListener('mouseleave', () => {
            tooltip.style.opacity = '0';
            tooltip.style.transform = 'translateX(-4px)';
            setTimeout(() => {
                if (tooltip.style.opacity === '0') {
                    tooltip.style.display = 'none';
                }
            }, 150);
        });
    });
}

/**
 * 2. User Profile Dropdown
 */
function initUserDropdown() {
    const userPill = document.querySelector('.mayhen_admin_user_pill');
    const userDropdown = document.querySelector('.mayhen_admin_user_dropdown');

    if (!userPill || !userDropdown) return;

    userPill.addEventListener('click', (e) => {
        e.stopPropagation();
        userDropdown.classList.toggle('show');
    });

    document.addEventListener('click', (e) => {
        if (!userDropdown.contains(e.target) && !userPill.contains(e.target)) {
            userDropdown.classList.remove('show');
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            userDropdown.classList.remove('show');
        }
    });
}

/**
 * 3. Quick Copy to Clipboard Helpers
 */
function initCopyHelpers() {
    document.querySelectorAll('[data-copy-target]').forEach((btn) => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const textToCopy = btn.getAttribute('data-copy-target') || btn.innerText;
            if (!textToCopy) return;

            try {
                await navigator.clipboard.writeText(textToCopy);
                showToast('Đã sao chép vào bộ nhớ tạm: ' + textToCopy);
            } catch (err) {
                // Fallback
                const tempInput = document.createElement('input');
                tempInput.value = textToCopy;
                document.body.appendChild(tempInput);
                tempInput.select();
                document.execCommand('copy');
                document.body.removeChild(tempInput);
                showToast('Đã sao chép: ' + textToCopy);
            }
        });
    });
}

/**
 * 4. Command Palette (Ctrl+K / Quick Navigation)
 */
function initCommandPalette() {
    const trigger = document.getElementById('mayhen_admin_command_trigger');
    const palette = document.getElementById('mayhen_admin_command_palette');
    const input = document.getElementById('mayhen_admin_command_input');
    const list = document.getElementById('mayhen_admin_command_list');

    if (!palette || !input || !list) return;

    const openPalette = () => {
        palette.classList.add('is-open');
        input.value = '';
        filterItems('');
        setTimeout(() => input.focus(), 50);
    };

    const closePalette = () => {
        palette.classList.remove('is-open');
    };

    if (trigger) {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            openPalette();
        });
    }

    palette.addEventListener('click', (e) => {
        if (e.target === palette) {
            closePalette();
        }
    });

    document.addEventListener('keydown', (e) => {
        // Ctrl+K or Cmd+K
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (palette.classList.contains('is-open')) {
                closePalette();
            } else {
                openPalette();
            }
        }

        // Press / when not inside input or textarea
        if (e.key === '/' && !['INPUT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
            e.preventDefault();
            openPalette();
        }

        // Escape closes palette
        if (e.key === 'Escape' && palette.classList.contains('is-open')) {
            e.preventDefault();
            closePalette();
        }
    });

    function filterItems(query) {
        const q = query.trim().toLowerCase();
        const items = list.querySelectorAll('.mayhen_admin_cmd_item');
        let hasVisible = false;

        items.forEach((item, index) => {
            const text = (item.getAttribute('data-search') || item.innerText).toLowerCase();
            if (!q || text.includes(q)) {
                item.style.display = 'flex';
                hasVisible = true;
                if (!list.querySelector('.mayhen_admin_cmd_item.is-selected')) {
                    item.classList.add('is-selected');
                }
            } else {
                item.style.display = 'none';
                item.classList.remove('is-selected');
            }
        });

        // Ensure first visible item is selected
        const visibleItems = Array.from(items).filter((it) => it.style.display !== 'none');
        visibleItems.forEach((it, idx) => {
            it.classList.toggle('is-selected', idx === 0);
        });
    }

    input.addEventListener('input', () => {
        filterItems(input.value);
    });

    input.addEventListener('keydown', (e) => {
        const visibleItems = Array.from(list.querySelectorAll('.mayhen_admin_cmd_item')).filter(
            (it) => it.style.display !== 'none'
        );

        if (!visibleItems.length) return;

        let currentIndex = visibleItems.findIndex((it) => it.classList.contains('is-selected'));

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (currentIndex < visibleItems.length - 1) {
                visibleItems[currentIndex]?.classList.remove('is-selected');
                visibleItems[currentIndex + 1]?.classList.add('is-selected');
                visibleItems[currentIndex + 1]?.scrollIntoView({ block: 'nearest' });
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (currentIndex > 0) {
                visibleItems[currentIndex]?.classList.remove('is-selected');
                visibleItems[currentIndex - 1]?.classList.add('is-selected');
                visibleItems[currentIndex - 1]?.scrollIntoView({ block: 'nearest' });
            }
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const selected = visibleItems[currentIndex] || visibleItems[0];
            if (selected) {
                if (window.mayhenAdminUnsaved && window.mayhenAdminUnsaved.isDirty()) {
                    closePalette();
                    window.mayhenAdminUnsaved.confirmLeave(
                        () => { window.location.href = selected.href; },
                        selected.textContent.trim()
                    );
                } else {
                    window.location.href = selected.href;
                }
            }
        }
    });
}

/**
 * Global Admin Toast Notification
 */
export function showToast(message, type = 'info') {
    let toastContainer = document.getElementById('mayhen_admin_toast_container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'mayhen_admin_toast_container';
        toastContainer.style.cssText = `
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 8px;
            pointer-events: none;
        `;
        document.body.appendChild(toastContainer);
    }

    const toast = document.createElement('div');
    toast.style.cssText = `
        background: #0F172A;
        color: #FFFFFF;
        padding: 10px 18px;
        border-radius: 8px;
        border-left: 3px solid #2563EB;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
        font-size: 0.8125rem;
        font-family: var(--mh-admin-font, 'Open Sans', sans-serif);
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
        opacity: 0;
        transform: translateY(10px);
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        pointer-events: auto;
    `;
    toast.textContent = message;
    toastContainer.appendChild(toast);

    requestAnimationFrame(() => {
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
    });

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(10px)';
        setTimeout(() => toast.remove(), 250);
    }, 2500);
}

// Make accessible globally
window.mayhenAdminToast = showToast;

/**
 * 5. Chuẩn Hóa Chuỗi Tìm Kiếm Tiếng Việt (Bỏ dấu, lower case)
 */
export function removeVietnameseAccents(str) {
    if (!str) return '';
    return str
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D');
}
window.removeVietnameseAccents = removeVietnameseAccents;

/**
 * 6. Tích Hợp SlimSelect Toàn Cục Cho Mọi Thẻ <select> Trong /admin
 * Hỗ trợ tìm kiếm tiếng Việt không dấu mượt mà + MutationObserver cho DOM động.
 */
const adminSlimInstances = new WeakMap();

function shouldSkipSlimSelect(select) {
    if (!select || select.tagName !== 'SELECT') return true;
    if (select.dataset.slimInitialized === '1' || adminSlimInstances.has(select)) return true;
    if (select.hasAttribute('data-no-slimselect') || select.hasAttribute('data-no-search')) return true;
    if (select.hidden || select.classList.contains('mayhen_admin_blog_hidden') || select.classList.contains('mayhen_admin_news_hidden')) return true;
    if (select.closest('.tox, .tox-tinymce, .tox-tinymce-aux, .ss-main, .ss-content')) return true;
    const inlineDisplay = select.style && select.style.display;
    if (inlineDisplay === 'none') return true;
    return false;
}

const SLIM_CONFLICTING_CLASSES = [
    'mayhen_admin_select',
    'mayhen_admin_form_select',
    'mayhen_admin_input',
    'mayhen_admin_form_input',
    'mayhen_admin_shop_select',
    'mayhen_admin_shop_input--compact',
    'mayhen_admin_blog_select',
    'mayhen_admin_blog_media_select',
    'mayhen_admin_news_select',
    'mayhen_admin_tmusic_select',
    'mayhen_admin_mvmusic_select',
    'mayhen_admin_aiquota_input',
    'mayhen_admin_ai_sim_select_sm',
    'mayhen_admin_select_cat',
];

function sanitizeSlimSelectElements(instance) {
    const mainEl = instance?.render?.main?.main;
    const contentEl = instance?.render?.content?.main;

    if (mainEl) {
        SLIM_CONFLICTING_CLASSES.forEach((cls) => mainEl.classList.remove(cls));
        mainEl.style.removeProperty('height');
        mainEl.style.removeProperty('padding');
        mainEl.style.removeProperty('background-image');
        mainEl.style.removeProperty('display');
        if (window.innerWidth <= 767) {
            mainEl.style.removeProperty('min-width');
            mainEl.style.removeProperty('max-width');
        }
    }

    if (contentEl) {
        SLIM_CONFLICTING_CLASSES.forEach((cls) => contentEl.classList.remove(cls));
        contentEl.style.removeProperty('height');
        contentEl.style.removeProperty('min-height');
        contentEl.style.removeProperty('padding');
        contentEl.style.removeProperty('background-image');
        contentEl.style.removeProperty('display');
        contentEl.style.removeProperty('min-width');
    }
}

function mountSlimSelectOnElement(select) {
    if (typeof window.SlimSelect === 'undefined' || shouldSkipSlimSelect(select)) {
        return null;
    }

    // Xác định select dạng inline (trong thanh bộ lọc / toolbar flex) hay full-width
    const isInlineToolbar = Boolean(select.closest('.mayhen_admin_filter_bar, .mayhen_admin_blog_media_toolbar, .mayhen_admin_toolbar_filters, .mayhen_admin_inline_actions'));
    const mainCssClass = isInlineToolbar ? 'mayhen_admin_ss_main mayhen_admin_ss_inline' : 'mayhen_admin_ss_main';
    const isCompactViewport = window.innerWidth <= 767;

    try {
        const instance = new window.SlimSelect({
            select,
            settings: {
                showSearch: true,
                focusSearch: !isCompactViewport,
                searchPlaceholder: 'Tìm kiếm nhanh...',
                searchText: 'Không tìm thấy kết quả phù hợp',
                searchHighlight: true,
                closeOnSelect: !select.multiple,
                allowDeselect: select.multiple || Boolean(select.querySelector('option[value=""]')),
                openPosition: 'auto',
                hideSelected: false,
            },
            cssClasses: {
                main: mainCssClass,
                content: 'mayhen_admin_ss_content',
            },
            events: {
                searchFilter: (option, search) => {
                    const needle = removeVietnameseAccents(String(search || '').trim().toLowerCase());
                    if (!needle) return true;
                    const hay = removeVietnameseAccents(String(option.text || '').toLowerCase());
                    return hay.includes(needle);
                },
            },
        });

        sanitizeSlimSelectElements(instance);
        select.dataset.slimInitialized = '1';
        adminSlimInstances.set(select, instance);
        return instance;
    } catch (err) {
        console.warn('SlimSelect init skipped:', err);
        return null;
    }
}

export function refreshAdminSlimSelect(select) {
    if (!select || select.tagName !== 'SELECT') return;
    const instance = adminSlimInstances.get(select);
    if (!instance) {
        mountSlimSelectOnElement(select);
        return;
    }
    // SlimSelect.setData() phát sự kiện change đồng bộ bên trong updateOptions();
    // chặn sự kiện giả này để tránh vòng lặp fetch/reload hoặc báo bẩn form ngoài ý muốn.
    const swallowSyntheticChange = (ev) => {
        ev.stopImmediatePropagation();
    };
    select.dataset.slimRefreshing = '1';
    select.addEventListener('change', swallowSyntheticChange, true);
    try {
        const data = [];
        Array.from(select.children).forEach((child) => {
            if (child.tagName === 'OPTGROUP') {
                data.push({
                    label: child.label || '',
                    options: Array.from(child.options).map((opt) => ({
                        text: opt.text,
                        value: opt.value,
                        selected: opt.selected,
                        disabled: opt.disabled,
                    })),
                });
            } else if (child.tagName === 'OPTION') {
                data.push({
                    text: child.text,
                    value: child.value,
                    selected: child.selected,
                    disabled: child.disabled,
                });
            }
        });
        instance.setData(data);
    } catch {
        // Fallback giữ nguyên instance hiện có
    } finally {
        select.removeEventListener('change', swallowSyntheticChange, true);
        delete select.dataset.slimRefreshing;
    }
}
window.refreshAdminSlimSelect = refreshAdminSlimSelect;

let slimObserverStarted = false;

export function initSearchableSelects(root = document) {
    if (typeof window.SlimSelect === 'undefined') {
        return;
    }

    const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
    scope.querySelectorAll('select').forEach((select) => {
        mountSlimSelectOnElement(select);
    });

    if (!slimObserverStarted && document.body) {
        slimObserverStarted = true;
        let pendingTimer = null;
        const observer = new MutationObserver((mutations) => {
            let hasNewSelect = false;
            for (const m of mutations) {
                for (const node of m.addedNodes) {
                    if (node.nodeType !== 1) continue;
                    if (node.tagName === 'SELECT' || (node.querySelector && node.querySelector('select'))) {
                        hasNewSelect = true;
                        break;
                    }
                }
                if (hasNewSelect) break;
            }
            if (!hasNewSelect) return;
            clearTimeout(pendingTimer);
            pendingTimer = setTimeout(() => {
                document.querySelectorAll('select').forEach((sel) => mountSlimSelectOnElement(sel));
            }, 90);
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }
}
window.initSearchableSelects = initSearchableSelects;

/**
 * 7. Hệ Thống Cảnh Báo Chưa Lưu Toàn Cục Trong /admin (Custom Styled Popup + BeforeUnload)
 * Tự động theo dõi tất cả input, textarea, select (kể cả SlimSelect) và TinyMCE trên các form ghi dữ liệu.
 */
function initUnsavedChangesGuard() {
    const modal = document.getElementById('mayhen_admin_unsaved_modal');
    const stayBtn = document.getElementById('mayhen_admin_unsaved_stay_btn');
    const saveBtn = document.getElementById('mayhen_admin_unsaved_save_btn');
    const leaveBtn = document.getElementById('mayhen_admin_unsaved_leave_btn');
    const targetBox = document.getElementById('mayhen_admin_unsaved_target_box');
    const targetText = document.getElementById('mayhen_admin_unsaved_target_text');
    const badgeBtn = document.getElementById('mayhen_admin_unsaved_badge');

    const trackedForms = new Map(); // form => { baseline: string, manualDirty: boolean }
    let isSubmitting = false;
    let bypassOnceFlag = false;
    let hasUserInteracted = false;
    let pendingLeaveAction = null;
    let lastDirtyForm = null;

    const isTrackableForm = (form) => {
        if (!form || form.tagName !== 'FORM') return false;
        if (form.hasAttribute('data-ignore-unsaved')) return false;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET') return false;
        const action = (form.getAttribute('action') || '').toLowerCase();
        if (action.includes('logout') || action.includes('dang-xuat') || action.includes('delete') || action.includes('destroy')) {
            return false;
        }
        const methodOverride = (form.querySelector('input[name="_method"]')?.value || '').toUpperCase();
        if (methodOverride === 'DELETE') return false;

        // Phải có ít nhất 1 ô nhập liệu thực sự (input text/email/number/date/checkbox/radio/file, textarea, select)
        const editableControls = form.querySelectorAll(
            'input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="reset"]), textarea, select, input[type="hidden"][data-track-unsaved="true"]'
        );
        return editableControls.length > 0;
    };

    const normalizeRichHtmlForCompare = (raw) => {
        const cleaned = String(raw || '').trim();
        if (cleaned === '' || /^<p>(\s|&nbsp;|<br\s*\/?>)*<\/p>$/i.test(cleaned)) {
            return '';
        }
        return cleaned;
    };

    const serializeFormState = (form) => {
        const parts = [];
        const fields = form.querySelectorAll(
            'input:not([type="submit"]):not([type="button"]):not([type="reset"]), textarea, select'
        );

        fields.forEach((el, idx) => {
            if (el.disabled || el.hasAttribute('data-ignore-unsaved')) return;
            if (el.closest('.ss-search, .mayhen_admin_blog_modal, .mayhen_admin_cmd_overlay')) return;
            if (el.type === 'hidden' && el.getAttribute('data-track-unsaved') !== 'true') return;
            if (el.name === '_token' || el.name === '_method' || el.name === 'save_action') return;

            const key = el.name || el.id || `field_${idx}`;
            if (el.type === 'checkbox' || el.type === 'radio') {
                parts.push(`${key}=${el.checked ? '1' : '0'}`);
            } else if (el.type === 'file') {
                parts.push(`${key}=${el.files ? el.files.length : 0}`);
            } else if (el.tagName === 'SELECT' && el.multiple) {
                const vals = Array.from(el.selectedOptions).map((o) => o.value).join(',');
                parts.push(`${key}=${vals}`);
            } else if (el.tagName === 'TEXTAREA' && el.id && typeof window.tinymce !== 'undefined' && window.tinymce.get(el.id)) {
                const ed = window.tinymce.get(el.id);
                parts.push(`${key}=${normalizeRichHtmlForCompare(ed.getContent())}`);
            } else if (el.tagName === 'TEXTAREA' && el.id === 'mayhenBlogContent') {
                parts.push(`${key}=${normalizeRichHtmlForCompare(el.value)}`);
            } else {
                parts.push(`${key}=${el.value}`);
            }
        });

        return parts.join('\u001F');
    };

    const registerForm = (form) => {
        if (!isTrackableForm(form) || trackedForms.has(form)) return;
        trackedForms.set(form, {
            baseline: serializeFormState(form),
            manualDirty: false,
        });
    };

    const computeDirtyForm = () => {
        if (isSubmitting || bypassOnceFlag) return null;
        for (const [form, state] of trackedForms.entries()) {
            if (!document.body.contains(form)) continue;
            if (state.manualDirty) {
                return form;
            }
            if (serializeFormState(form) !== state.baseline) {
                return form;
            }
        }
        return null;
    };

    const syncDirtyBadge = () => {
        lastDirtyForm = computeDirtyForm();
        const dirty = lastDirtyForm !== null;
        if (badgeBtn) {
            badgeBtn.hidden = !dirty;
        }
        return dirty;
    };

    const refreshSnapshot = (targetForm = null) => {
        if (targetForm && trackedForms.has(targetForm)) {
            trackedForms.set(targetForm, {
                baseline: serializeFormState(targetForm),
                manualDirty: false,
            });
        } else {
            trackedForms.forEach((_state, form) => {
                trackedForms.set(form, {
                    baseline: serializeFormState(form),
                    manualDirty: false,
                });
            });
        }
        syncDirtyBadge();
    };

    const markDirty = (targetForm = null) => {
        if (isSubmitting) return;
        const form = targetForm || Array.from(trackedForms.keys())[0];
        if (form) {
            if (!trackedForms.has(form)) {
                registerForm(form);
            }
            const entry = trackedForms.get(form);
            if (entry) {
                entry.manualDirty = true;
            }
        }
        syncDirtyBadge();
    };

    const closeModal = () => {
        if (modal) modal.hidden = true;
        pendingLeaveAction = null;
    };

    const openUnsavedModal = (onConfirmLeave, targetLabel = '') => {
        pendingLeaveAction = onConfirmLeave;
        const activeForm = computeDirtyForm();
        if (saveBtn) {
            saveBtn.hidden = !activeForm;
        }
        if (targetBox && targetText) {
            if (targetLabel) {
                targetText.textContent = targetLabel;
                targetBox.hidden = false;
            } else {
                targetBox.hidden = true;
            }
        }
        if (modal) {
            modal.hidden = false;
            stayBtn?.focus();
        }
    };

    // Đăng ký tất cả form chỉnh sửa hiện có trên trang
    document.querySelectorAll('form').forEach((form) => registerForm(form));

    // Chụp lại baseline sau 1 nhịp để các trình soạn thảo WYSIWYG (TinyMCE) chuẩn hóa HTML xong
    const attachTinyMceListeners = () => {
        if (typeof window.tinymce === 'undefined') return;
        (window.tinymce.editors || []).forEach((ed) => {
            if (ed._mayhenUnsavedBound) return;
            ed._mayhenUnsavedBound = true;
            const form = ed.getElement()?.closest('form');
            if (!form || !trackedForms.has(form)) return;
            ed.on('init', () => {
                setTimeout(() => {
                    if (!hasUserInteracted) {
                        refreshSnapshot(form);
                    }
                }, 150);
            });
            ed.on('input change keyup undo redo SetContent', () => {
                hasUserInteracted = true;
                syncDirtyBadge();
            });
        });
    };

    setTimeout(() => {
        attachTinyMceListeners();
        if (!hasUserInteracted) {
            refreshSnapshot();
        }
    }, 350);

    setTimeout(() => {
        attachTinyMceListeners();
        if (!hasUserInteracted && !syncDirtyBadge()) {
            refreshSnapshot();
        }
    }, 1200);

    // Lắng nghe mọi thay đổi trên input / textarea / select (kể cả SlimSelect)
    const onControlMutate = (e) => {
        const el = e.target;
        if (!el || el.dataset?.slimRefreshing === '1' || el.closest('.ss-search, .mayhen_admin_blog_modal, .mayhen_admin_cmd_overlay')) return;
        const form = el.closest('form');
        if (!form) return;
        hasUserInteracted = true;
        if (!trackedForms.has(form)) {
            registerForm(form);
        }
        if (trackedForms.has(form)) {
            syncDirtyBadge();
        }
    };

    document.addEventListener('input', onControlMutate, true);
    document.addEventListener('change', onControlMutate, true);

    // Khi bấm nút lưu/submit form thì bỏ cảnh báo
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (trackedForms.has(form)) {
            isSubmitting = true;
            if (badgeBtn) badgeBtn.hidden = true;
        }
    }, true);

    // Chặn click điều hướng sang link khác khi đang có thay đổi chưa lưu
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        if (link.hasAttribute('download') || link.hasAttribute('data-bypass-unsaved')) return;

        const targetAttr = (link.getAttribute('target') || '').toLowerCase();
        if (targetAttr === '_blank') return;

        const rawHref = (link.getAttribute('href') || '').trim();
        if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) {
            return;
        }

        if (!syncDirtyBadge()) return;

        e.preventDefault();
        e.stopPropagation();
        const label = (link.textContent || '').replace(/\s+/g, ' ').trim() || rawHref;
        openUnsavedModal(() => {
            bypassOnceFlag = true;
            window.location.href = link.href;
        }, `Chuyển tới: ${label}`);
    }, true);

    // Chặn phím tắt F5 / Ctrl+R / Cmd+R để hiện popup tự CSS đẹp thay vì reload mất dữ liệu
    document.addEventListener('keydown', (e) => {
        if (modal && !modal.hidden && e.key === 'Escape') {
            e.preventDefault();
            closeModal();
            return;
        }

        const isReloadKey = e.key === 'F5' || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'r');
        if (!isReloadKey) return;
        if (!syncDirtyBadge()) return;

        e.preventDefault();
        openUnsavedModal(() => {
            bypassOnceFlag = true;
            window.location.reload();
        }, 'Tải lại trang hiện tại (Reload)');
    }, true);

    // Lớp bảo vệ chuẩn trình duyệt khi bấm nút Reload trên thanh địa chỉ hoặc đóng tab
    window.addEventListener('beforeunload', (e) => {
        if (isSubmitting || bypassOnceFlag) return;
        if (!syncDirtyBadge()) return;
        e.preventDefault();
        e.returnValue = '';
    });

    // Nút điều khiển trên Popup Modal
    modal?.querySelectorAll('[data-unsaved-stay]').forEach((el) => {
        el.addEventListener('click', closeModal);
    });

    saveBtn?.addEventListener('click', () => {
        const activeForm = lastDirtyForm || computeDirtyForm();
        closeModal();
        if (!activeForm) return;
        if (typeof window.tinymce !== 'undefined') {
            window.tinymce.triggerSave();
        }
        if (typeof activeForm.requestSubmit === 'function') {
            activeForm.requestSubmit();
        } else {
            isSubmitting = true;
            activeForm.submit();
        }
    });

    leaveBtn?.addEventListener('click', () => {
        const action = pendingLeaveAction;
        closeModal();
        bypassOnceFlag = true;
        if (typeof action === 'function') {
            action();
        }
    });

    badgeBtn?.addEventListener('click', () => {
        const activeForm = lastDirtyForm || computeDirtyForm();
        if (activeForm) {
            const submitEl = activeForm.querySelector('button[type="submit"], input[type="submit"]');
            if (submitEl) {
                submitEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            showToast('Bạn có thay đổi chưa lưu. Nhấn Ctrl + S hoặc bấm nút Lưu để ghi lại.');
        }
    });

    window.mayhenAdminUnsaved = {
        markDirty,
        refreshSnapshot,
        isDirty: () => syncDirtyBadge(),
        confirmLeave: (callback, label = '') => {
            if (!syncDirtyBadge()) {
                callback();
                return;
            }
            openUnsavedModal(() => {
                bypassOnceFlag = true;
                callback();
            }, label);
        },
        bypassOnce: () => {
            bypassOnceFlag = true;
        },
        registerTinyEditor: (editor) => {
            if (!editor || editor._mayhenUnsavedBound) return;
            editor._mayhenUnsavedBound = true;
            const form = editor.getElement()?.closest('form');
            if (!form) return;
            if (!trackedForms.has(form)) {
                registerForm(form);
            }
            // Refresh baseline ngay khi TinyMCE hoàn tất init (chỉ khi người dùng chưa kịp sửa tay)
            setTimeout(() => {
                if (!hasUserInteracted) {
                    refreshSnapshot(form);
                }
            }, 120);
            editor.on('input change keyup undo redo SetContent', () => {
                hasUserInteracted = true;
                syncDirtyBadge();
            });
        },
    };
}

/**
 * 8. Trải Nghiệm Quản Trị Di Động (<= 991px / <= 767px)
 * - Thanh đáy 5 nút + Quick Hub Sheet ("⚡ Nhanh") + lọc nhanh Sidebar 50+ phân hệ
 * - Tự động gom cụm nút tiêu đề phụ vào "⋯ Thêm" (giữ 1 CTA chính nổi bật)
 * - Tự động thu gọn thanh bộ lọc nhiều dropdown thành nút "Bộ lọc (N)"
 * - Tuyệt đối không ảnh hưởng bố cục Desktop (>= 992px)
 */
function initMobileAdminExperience() {
    initMobileBottomNavAndSheets();
    initMobileSidebarFilter();
    initMobileActionCollapse();
    initMobileFilterCollapse();
    normalizeMobileTabStrips();
    ensureMobileTablesScrollable();
    initMobileKeyboardGuard();
}

/**
 * Tự động chuẩn hóa các thanh tab/pill viết bằng inline style thành dải 1 hàng lướt ngang
 * và tự cuộn tab đang chọn (active) vào đúng tầm nhìn trên điện thoại.
 */
function normalizeMobileTabStrips() {
    const contentRoot = document.querySelector('.mayhen_admin_content');
    if (!contentRoot) return;

    // 1. Nhận diện các thanh tab inline (vd: orders, wishes, rsvps, domains, notifications, jobs, keepsakes)
    contentRoot.querySelectorAll('div[style*="display: flex"]').forEach((el) => {
        if (el.closest('table, .mayhen_admin_card_header, .mayhen_admin_filter_bar, .mayhen_admin_filter_form')) {
            return;
        }
        const styleAttr = el.getAttribute('style') || '';
        const hasBorderBottom = /border-bottom\s*:/i.test(styleAttr);
        const directLinks = Array.from(el.children).filter((child) =>
            ['A', 'BUTTON'].includes(child.tagName)
        );
        const isPureTabBar = directLinks.length >= 2 && directLinks.length === el.children.length;

        if ((hasBorderBottom && isPureTabBar) || (isPureTabBar && directLinks.length >= 4)) {
            el.classList.add('mayhen_admin_mobile_hscroll_strip');
        }
    });

    // 2. Cuộn tab đang active vào giữa thanh lướt ngang trên Mobile
    if (window.innerWidth <= 767) {
        const stripSelector = [
            '.mayhen_admin_tabs',
            '.mayhen_admin_tabs_nav',
            '.mayhen_admin_filter_tabs',
            '.mayhen_admin_user_tabs',
            '.mayhen_admin_ai_tabs',
            '.mayhen_admin_palmistry_tabs',
            '.mayhen_admin_tmusic_tabs',
            '.mayhen_admin_tools_tabs',
            '.mayhen_admin_webmail_tabs',
            '.mayhen_admin_settings_nav',
            '.mayhen_admin_mobile_hscroll_strip',
        ].join(', ');

        contentRoot.querySelectorAll(stripSelector).forEach((strip) => {
            const activeItem = strip.querySelector(
                '.active, .is-active, .mayhen_admin_ai_tab_active, [aria-selected="true"]'
            );
            if (activeItem && strip.scrollWidth > strip.clientWidth + 4) {
                const targetLeft =
                    activeItem.offsetLeft - strip.clientWidth / 2 + activeItem.offsetWidth / 2;
                strip.scrollLeft = Math.max(0, targetLeft);
            }
        });
    }
}

/**
 * Tự động bọc mọi thẻ <table> chưa có vùng cuộn ngang để không bao giờ làm tràn rộng khung điện thoại
 */
function ensureMobileTablesScrollable() {
    const contentRoot = document.querySelector('.mayhen_admin_content');
    if (!contentRoot) return;

    const existingWrappers = [
        'mayhen_admin_table_wrap',
        'mayhen_admin_table_responsive',
        'mayhen_admin_shop_table_wrap',
        'mayhen_admin_mvmusic_table_wrap',
        'mayhen_admin_tools_table_wrap',
        'mayhen_admin_palmistry_table_wrap',
        'mayhen_admin_mobile_table_scroller',
    ];

    contentRoot.querySelectorAll('table').forEach((table) => {
        if (table.classList.contains('mayhen_admin_shop_table')) return;
        if (table.closest('.tox, .tox-tinymce')) return;

        const parent = table.parentElement;
        if (!parent) return;

        const hasWrapperClass = existingWrappers.some((cls) => parent.classList.contains(cls));
        if (hasWrapperClass) return;

        const parentOverflowX = window.getComputedStyle(parent).overflowX;
        if (parentOverflowX === 'auto' || parentOverflowX === 'scroll') return;

        const scroller = document.createElement('div');
        scroller.className = 'mayhen_admin_mobile_table_scroller';
        parent.insertBefore(scroller, table);
        scroller.appendChild(table);
    });
}

/**
 * Tự động ẩn thanh điều hướng đáy khi bàn phím ảo Mobile bật lên để không che ô đang nhập liệu
 */
function initMobileKeyboardGuard() {
    let blurTimer = null;

    const isTextEntry = (el) => {
        if (!el || el.nodeType !== 1) return false;
        if (el.isContentEditable) return true;
        if (el.tagName === 'TEXTAREA') return true;
        if (el.tagName === 'INPUT') {
            const nonKbTypes = ['checkbox', 'radio', 'button', 'submit', 'reset', 'file', 'color', 'range', 'hidden'];
            return !nonKbTypes.includes((el.type || 'text').toLowerCase());
        }
        return false;
    };

    document.addEventListener('focusin', (e) => {
        if (window.innerWidth > 991) return;
        if (isTextEntry(e.target)) {
            clearTimeout(blurTimer);
            document.body.classList.add('mayhen_admin_mobile_kb_open');
        }
    });

    document.addEventListener('focusout', () => {
        if (window.innerWidth > 991) return;
        clearTimeout(blurTimer);
        blurTimer = setTimeout(() => {
            if (!isTextEntry(document.activeElement)) {
                document.body.classList.remove('mayhen_admin_mobile_kb_open');
            }
        }, 140);
    });
}

function setMobileBodyScrollLock(locked) {
    document.body.classList.toggle('mayhen_admin_mobile_scroll_lock', Boolean(locked));
}

function initMobileBottomNavAndSheets() {
    const layout = document.querySelector('.mayhen_admin_layout');
    const sidebar = document.querySelector('.mayhen_admin_sidebar');
    const backdrop = document.querySelector('.mayhen_admin_backdrop');
    const quickTrigger = document.getElementById('mayhen_admin_mobile_quick_trigger');
    const quickSheet = document.getElementById('mayhen_admin_quick_sheet');
    const moreSheet = document.getElementById('mayhen_admin_more_sheet');

    const closeQuickSheet = () => {
        if (!quickSheet || quickSheet.hidden) return;
        quickSheet.hidden = true;
        quickTrigger?.setAttribute('aria-expanded', 'false');
        syncLockState();
    };

    const closeMoreSheet = () => {
        if (!moreSheet || moreSheet.hidden) return;
        moreSheet.hidden = true;
        syncLockState();
    };

    const syncLockState = () => {
        const anyOpen =
            (layout && layout.classList.contains('sidebar-mobile-open')) ||
            (quickSheet && !quickSheet.hidden) ||
            (moreSheet && !moreSheet.hidden);
        setMobileBodyScrollLock(anyOpen);
    };

    const openQuickSheet = () => {
        if (!quickSheet) return;
        layout?.classList.remove('sidebar-mobile-open');
        closeMoreSheet();
        quickSheet.hidden = false;
        quickTrigger?.setAttribute('aria-expanded', 'true');
        syncLockState();
    };

    // Nút Menu ở thanh đáy mở/đóng Sidebar Drawer + cuộn tới mục đang mở
    document.querySelectorAll('[data-mayhen-mobile-menu-trigger]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            if (!layout) return;
            closeQuickSheet();
            closeMoreSheet();
            const willOpen = !layout.classList.contains('sidebar-mobile-open');
            layout.classList.toggle('sidebar-mobile-open', willOpen);
            syncLockState();
            if (willOpen) {
                requestAnimationFrame(() => scrollSidebarItemToCenter(null, 'auto'));
                setTimeout(() => scrollSidebarItemToCenter(null, 'smooth'), 120);
            }
        });
    });

    // Đồng bộ khóa cuộn & đóng các sheet khác khi mở/đóng drawer từ nút topbar hoặc backdrop
    document.querySelector('.mayhen_admin_sidebar_toggle')?.addEventListener('click', () => {
        if (window.innerWidth < 992) {
            closeQuickSheet();
            closeMoreSheet();
        }
        setTimeout(syncLockState, 10);
    });
    backdrop?.addEventListener('click', () => {
        setTimeout(syncLockState, 10);
    });

    // Tự đóng drawer mobile khi bấm vào link menu
    if (sidebar && layout) {
        sidebar.addEventListener('click', (e) => {
            if (window.innerWidth >= 992) return;
            const navLink = e.target.closest('.mayhen_admin_nav_link');
            if (navLink) {
                layout.classList.remove('sidebar-mobile-open');
                syncLockState();
            }
        });
    }

    // Trigger Quick Hub Sheet ("⚡ Nhanh")
    quickTrigger?.addEventListener('click', (e) => {
        e.preventDefault();
        if (quickSheet && !quickSheet.hidden) {
            closeQuickSheet();
        } else {
            openQuickSheet();
        }
    });

    // Nút đóng Quick Sheet & More Sheet
    document.querySelectorAll('[data-close-mobile-sheet]').forEach((el) => {
        el.addEventListener('click', closeQuickSheet);
    });
    document.querySelectorAll('[data-close-more-sheet]').forEach((el) => {
        el.addEventListener('click', closeMoreSheet);
    });

    // Chuyển từ Quick Sheet sang Command Palette
    document.querySelectorAll('[data-open-command-palette]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            closeQuickSheet();
            const cmdTrigger = document.getElementById('mayhen_admin_command_trigger');
            cmdTrigger?.click();
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeQuickSheet();
            closeMoreSheet();
            if (layout?.classList.contains('sidebar-mobile-open')) {
                layout.classList.remove('sidebar-mobile-open');
                syncLockState();
            }
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            closeQuickSheet();
            closeMoreSheet();
            setMobileBodyScrollLock(false);
        }
    });

    // Helper nội bộ để Action Collapse mở More Sheet
    window._mayhenAdminOpenMoreSheet = (title, items) => {
        const listEl = document.getElementById('mayhen_admin_more_sheet_list');
        const titleEl = document.getElementById('mayhen_admin_more_sheet_title');
        if (!moreSheet || !listEl) return;

        layout?.classList.remove('sidebar-mobile-open');
        closeQuickSheet();
        if (titleEl) {
            titleEl.textContent = title || 'Tác Vụ Khác';
        }
        listEl.innerHTML = '';

        items.forEach((sourceEl) => {
            const actionEl =
                sourceEl.tagName === 'FORM'
                    ? sourceEl.querySelector('button[type="submit"], button:not([type="button"])') || sourceEl
                    : sourceEl;

            const rawLabel = (actionEl.textContent || actionEl.getAttribute('title') || 'Thao tác')
                .replace(/\s+/g, ' ')
                .trim();

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mayhen_admin_more_sheet_action';

            const cls = (actionEl.className || '') + ' ' + (sourceEl.className || '');
            if (/danger|delete|remove/i.test(cls) || /^xóa\b/i.test(rawLabel)) {
                btn.classList.add('is-danger');
            }

            const labelSpan = document.createElement('span');
            labelSpan.textContent = rawLabel;

            const arrowSpan = document.createElement('span');
            arrowSpan.className = 'mayhen_admin_more_sheet_arrow';
            arrowSpan.setAttribute('aria-hidden', 'true');
            arrowSpan.textContent = sourceEl.tagName === 'A' && sourceEl.target === '_blank' ? '↗' : '›';

            btn.appendChild(labelSpan);
            btn.appendChild(arrowSpan);

            btn.addEventListener('click', () => {
                closeMoreSheet();
                if (sourceEl.tagName === 'FORM') {
                    const submitBtn = sourceEl.querySelector('button[type="submit"], input[type="submit"]');
                    if (submitBtn) {
                        submitBtn.click();
                    } else if (typeof sourceEl.requestSubmit === 'function') {
                        sourceEl.requestSubmit();
                    } else {
                        sourceEl.submit();
                    }
                } else {
                    sourceEl.click();
                }
            });

            listEl.appendChild(btn);
        });

        moreSheet.hidden = false;
        syncLockState();
    };
}

/**
 * Lọc tức thì 50+ phân hệ ngay trong Mobile Sidebar Drawer (không dấu Tiếng Việt)
 */
function initMobileSidebarFilter() {
    const input = document.getElementById('mayhen_admin_sidebar_filter');
    const nav = document.querySelector('.mayhen_admin_nav_menu');
    if (!input || !nav) return;

    const applyFilter = () => {
        const query = removeVietnameseAccents(input.value.trim()).toLowerCase();
        const children = Array.from(nav.children);

        // Nếu trống -> hiện toàn bộ
        if (!query) {
            children.forEach((el) => el.classList.remove('is-mobile-filter-hidden'));
            return;
        }

        let currentSection = null;
        let currentSectionVisibleCount = 0;

        const finalizeSection = () => {
            if (currentSection) {
                currentSection.classList.toggle('is-mobile-filter-hidden', currentSectionVisibleCount === 0);
            }
        };

        children.forEach((el) => {
            if (el.classList.contains('mayhen_admin_menu_section')) {
                finalizeSection();
                currentSection = el;
                currentSectionVisibleCount = 0;
            } else if (el.classList.contains('mayhen_admin_nav_link')) {
                const text = removeVietnameseAccents(el.textContent || '').toLowerCase();
                const matched = text.includes(query);
                el.classList.toggle('is-mobile-filter-hidden', !matched);
                if (matched) {
                    currentSectionVisibleCount += 1;
                }
            }
        });

        finalizeSection();
    };

    input.addEventListener('input', applyFilter);
}

/**
 * Tự động thu gọn cụm nút tiêu đề trang có > 2 nút trên Mobile (<= 767px)
 * Giữ lại 1 nút quan trọng nhất nổi bật, gom các nút phụ vào nút "⋯ Thêm (N)"
 */
function initMobileActionCollapse() {
    const selector = [
        '.mayhen_admin_page_actions',
        '.mayhen_admin_page_header_actions',
        '.mayhen_admin_page_header_right',
        '.mayhen_admin_shop_header > .mayhen_admin_shop_header_actions',
        '.mayhen_admin_blog_topbar_actions',
        '.mayhen_admin_news_topbar_actions',
        '.mayhen_admin_ai_header_cta',
        '.mayhen_admin_aiquota_header_actions',
        '.mayhen_admin_palmistry_header_actions',
        '.mayhen_admin_tmusic_toolbar_actions',
        '.mayhen_admin_webmail_actions_bar',
    ].join(', ');

    const containers = document.querySelectorAll(selector);

    containers.forEach((container) => {
        if (container.dataset.mobileCollapseInit === '1') return;
        if (container.hasAttribute('data-no-mobile-collapse')) return;
        if (container.closest('.mayhen_admin_filter_bar, .mayhen_admin_filter_form, .mayhen_admin_shop_filter_grid, .mayhen_admin_shop_filter_bar')) {
            return;
        }

        const directItems = Array.from(container.children).filter((el) => {
            if (el.hidden || el.classList.contains('mayhen_admin_mobile_more_btn')) return false;
            return ['A', 'BUTTON', 'FORM'].includes(el.tagName);
        });

        if (directItems.length <= 2) return;

        container.dataset.mobileCollapseInit = '1';

        // Chọn 1 nút chính quan trọng nhất để giữ hiển thị nổi bật
        let primaryEl = directItems.find((el) => el.hasAttribute('data-mobile-primary'));

        if (!primaryEl) {
            primaryEl = directItems.find((el) => {
                const target = el.tagName === 'FORM' ? el.querySelector('button[type="submit"], button') || el : el;
                const cls = String(target.className || '');
                return /btn--primary|btn_primary|btn--gold|btn_gold|btn_save|primary/i.test(cls);
            });
        }

        if (!primaryEl) {
            primaryEl = directItems.find((el) => {
                const label = (el.textContent || '').trim();
                return /^(?:\+\s*)?(?:thêm|tạo mới|lưu|xuất bản|đăng bài|khởi tạo)/i.test(label);
            });
        }

        if (!primaryEl) {
            primaryEl = directItems[directItems.length - 1];
        }

        const overflowItems = directItems.filter((el) => el !== primaryEl);
        if (!overflowItems.length) return;

        overflowItems.forEach((el) => el.classList.add('mayhen_admin_mobile_overflow_item'));
        container.classList.add('has-mobile-action-collapse');

        const moreBtn = document.createElement('button');
        moreBtn.type = 'button';
        moreBtn.className = 'mayhen_admin_mobile_more_btn';
        moreBtn.setAttribute('aria-haspopup', 'dialog');
        moreBtn.innerHTML = `<span>⋯ Thêm</span><span class="mayhen_admin_mobile_more_count">${overflowItems.length}</span>`;

        moreBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const pageTitle = document.querySelector('.mayhen_admin_mobile_page_title')?.textContent?.trim();
            if (typeof window._mayhenAdminOpenMoreSheet === 'function') {
                window._mayhenAdminOpenMoreSheet(pageTitle ? `Tác vụ · ${pageTitle}` : 'Tác Vụ Khác', overflowItems);
            }
        });

        container.appendChild(moreBtn);
    });
}

/**
 * Tự động thu gọn thanh bộ lọc nhiều dropdown trên Mobile (<= 767px)
 * Chỉ giữ ô tìm kiếm + nút "Bộ lọc (N)" + nút Lọc trên 1 hàng gọn
 */
function initMobileFilterCollapse() {
    const filterForms = document.querySelectorAll(
        '.mayhen_admin_filter_bar, .mayhen_admin_filter_form, .mayhen_admin_shop_filter_grid'
    );

    filterForms.forEach((form) => {
        if (form.dataset.mobileFilterInit === '1') return;
        if (form.hasAttribute('data-no-mobile-filter-collapse')) return;

        const secondaryTargets = [];
        const secondaryControls = [];

        const primarySearchEl =
            form.querySelector('.mayhen_admin_search_box') ||
            form.querySelector('input[type="search"], input[name="q"], input[name="search"], input[type="text"]');

        Array.from(form.children).forEach((child) => {
            if (child === primarySearchEl) return;
            if (child.tagName === 'INPUT' && child.type === 'hidden') return;

            if (child.tagName === 'SELECT') {
                secondaryControls.push(child);
                // Nếu SlimSelect đã thay thế giao diện bằng .ss-main ngay liền sau -> chỉ ẩn/hiện .ss-main,
                // tuyệt đối không ép hiện lại thẻ <select> gốc đã bị SlimSelect ẩn.
                if (child.nextElementSibling && child.nextElementSibling.classList.contains('ss-main')) {
                    secondaryTargets.push(child.nextElementSibling);
                } else {
                    secondaryTargets.push(child);
                }
            } else if (
                child.tagName === 'INPUT' &&
                ['date', 'month', 'datetime-local', 'number'].includes(child.type)
            ) {
                secondaryControls.push(child);
                secondaryTargets.push(child);
            }
        });

        // Chỉ thu gọn khi có từ 2 bộ lọc phụ trở lên để tránh thừa thao tác ở trang đơn giản
        if (secondaryControls.length < 2) return;

        form.dataset.mobileFilterInit = '1';

        secondaryTargets.forEach((el) => el.classList.add('mayhen_admin_mobile_extra_filter'));

        // Đếm số bộ lọc đang được chọn giá trị khác mặc định
        let activeCount = 0;
        secondaryControls.forEach((ctrl) => {
            if (ctrl.tagName === 'SELECT') {
                if (ctrl.value !== '' && ctrl.selectedIndex > 0) {
                    activeCount += 1;
                }
            } else if (ctrl.value && ctrl.value.trim() !== '') {
                activeCount += 1;
            }
        });

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'mayhen_admin_mobile_filter_btn';
        toggleBtn.setAttribute('aria-expanded', 'false');
        if (activeCount > 0) {
            toggleBtn.classList.add('has-active-filters');
            toggleBtn.textContent = `Lọc (${activeCount})`;
        } else {
            toggleBtn.textContent = 'Bộ lọc';
        }

        toggleBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const isOpen = form.classList.toggle('is-mobile-filters-open');
            toggleBtn.classList.toggle('is-open', isOpen);
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        // Đặt nút Bộ lọc ngay trước nút Submit (hoặc cuối thanh tìm kiếm)
        const submitTarget =
            form.querySelector('.mayhen_admin_shop_header_actions') ||
            form.querySelector('button[type="submit"]');

        if (submitTarget && submitTarget.parentElement === form) {
            form.insertBefore(toggleBtn, submitTarget);
        } else {
            form.appendChild(toggleBtn);
        }
    });
}



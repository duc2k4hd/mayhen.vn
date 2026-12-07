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
});

/**
 * 1. Sidebar Collapse (Mini Icon-Only Mode) & Mobile Drawer
 */
function initSidebar() {
    const layout = document.querySelector('.mayhen_admin_layout');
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

    toggleBtn.addEventListener('click', (e) => {
        e.preventDefault();
        if (window.innerWidth >= 992) {
            layout.classList.toggle('sidebar-collapsed');
            const isCollapsed = layout.classList.contains('sidebar-collapsed');
            localStorage.setItem('mayhen_admin_sidebar_collapsed', isCollapsed ? 'true' : 'false');
            updateToggleTitle();
        } else {
            layout.classList.toggle('sidebar-mobile-open');
        }
    });

    if (backdrop) {
        backdrop.addEventListener('click', () => {
            layout.classList.remove('sidebar-mobile-open');
        });
    }

    // Auto close drawer when resizing to desktop
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) {
            layout.classList.remove('sidebar-mobile-open');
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

function mountSlimSelectOnElement(select) {
    if (typeof window.SlimSelect === 'undefined' || shouldSkipSlimSelect(select)) {
        return null;
    }

    // Xác định select dạng inline (trong thanh bộ lọc / toolbar flex) hay full-width
    const isInlineToolbar = Boolean(select.closest('.mayhen_admin_filter_bar, .mayhen_admin_blog_media_toolbar, .mayhen_admin_toolbar_filters, .mayhen_admin_inline_actions'));
    const mainCssClass = isInlineToolbar ? 'mayhen_admin_ss_main mayhen_admin_ss_inline' : 'mayhen_admin_ss_main';

    try {
        const instance = new window.SlimSelect({
            select,
            settings: {
                showSearch: true,
                focusSearch: true,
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



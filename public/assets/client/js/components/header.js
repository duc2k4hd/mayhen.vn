/**
 * MAYHEN.VN — HEADER COMPONENT CONTROLLER
 * Mobile drawer toggle, scroll lock & scroll elevation
 */
import { $, $$, on, toggleClass } from '../common/dom.js';

document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = $('[data-mayhen-action="toggle-mobile-menu"]');
    const drawer = $('[data-mayhen-component="mobile-drawer"]');
    const header = $('.mayhen_client_header_wrapper');

    if (toggleBtn && drawer && header) {
        const closeMenu = () => {
            drawer.classList.remove('mayhen_client_header_drawer_open');
            header.classList.remove('mayhen_client_header_open');
            toggleBtn.classList.remove('mayhen_client_header_toggle_active');
            toggleBtn.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('mayhen_no_scroll');
        };

        const openMenu = () => {
            drawer.classList.add('mayhen_client_header_drawer_open');
            header.classList.add('mayhen_client_header_open');
            toggleBtn.classList.add('mayhen_client_header_toggle_active');
            toggleBtn.setAttribute('aria-expanded', 'true');
            document.body.classList.add('mayhen_no_scroll');
        };

        on(toggleBtn, 'click', (e) => {
            e.stopPropagation();
            const isOpen = drawer.classList.contains('mayhen_client_header_drawer_open');
            if (isOpen) {
                closeMenu();
            } else {
                openMenu();
            }
        });

        // Đóng menu khi click vào bất kỳ link điều hướng nào trong drawer
        const drawerLinks = $$('.mayhen_client_header_drawer_link, .mayhen_client_header_drawer a', drawer);
        drawerLinks.forEach(link => {
            on(link, 'click', () => {
                closeMenu();
            });
        });

        // Đóng menu khi bấm phím Escape
        on(document, 'keydown', (e) => {
            if (e.key === 'Escape' && drawer.classList.contains('mayhen_client_header_drawer_open')) {
                closeMenu();
            }
        });

        // Đóng menu khi resize lên desktop (>= 960px)
        on(window, 'resize', () => {
            if (window.innerWidth >= 960 && drawer.classList.contains('mayhen_client_header_drawer_open')) {
                closeMenu();
            }
        });
    }

    // Desktop "Công Cụ" Mega-Menu Controller (Click + Hover grace delay chống tắt nhầm khi lia chuột)
    const toolsMenu = $('[data-mayhen-component="tools-menu"]');
    const toolsTrigger = $('[data-mayhen-action="toggle-tools-menu"]');

    if (toolsMenu && toolsTrigger) {
        let hoverCloseTimer = null;

        const openToolsMenu = () => {
            clearTimeout(hoverCloseTimer);
            toolsMenu.classList.add('mayhen_client_header_nav_dropdown_open');
            toolsTrigger.setAttribute('aria-expanded', 'true');
        };

        const closeToolsMenu = () => {
            clearTimeout(hoverCloseTimer);
            toolsMenu.classList.remove('mayhen_client_header_nav_dropdown_open');
            toolsTrigger.setAttribute('aria-expanded', 'false');
        };

        on(toolsMenu, 'mouseenter', () => {
            if (window.innerWidth >= 960) {
                openToolsMenu();
            }
        });

        on(toolsMenu, 'mouseleave', () => {
            if (window.innerWidth >= 960) {
                clearTimeout(hoverCloseTimer);
                hoverCloseTimer = setTimeout(closeToolsMenu, 170);
            }
        });

        on(toolsTrigger, 'click', (e) => {
            e.stopPropagation();
            const isOpen = toolsMenu.classList.contains('mayhen_client_header_nav_dropdown_open');
            if (isOpen) {
                closeToolsMenu();
            } else {
                openToolsMenu();
            }
        });

        on(document, 'click', (e) => {
            if (!toolsMenu.contains(e.target)) {
                closeToolsMenu();
            }
        });

        on(document, 'keydown', (e) => {
            if (e.key === 'Escape' && toolsMenu.classList.contains('mayhen_client_header_nav_dropdown_open')) {
                closeToolsMenu();
            }
        });
    }

    // Mobile Drawer "Công Cụ" Category Filter Tabs (Tất cả / Bản mệnh / Cưới hỏi)
    const mobileToolsPanel = $('[data-mayhen-component="mobile-tools-panel"]');
    if (mobileToolsPanel) {
        const toolTabs = $$('[data-mayhen-tool-tab]', mobileToolsPanel);
        const toolCards = $$('[data-tool-group]', mobileToolsPanel);

        toolTabs.forEach((tabBtn) => {
            on(tabBtn, 'click', () => {
                const selected = tabBtn.getAttribute('data-mayhen-tool-tab') || 'all';
                toolTabs.forEach((t) => {
                    const active = t === tabBtn;
                    t.classList.toggle('is-active', active);
                    t.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                toolCards.forEach((card) => {
                    const group = card.getAttribute('data-tool-group') || '';
                    card.hidden = selected !== 'all' && group !== selected;
                });
            });
        });
    }

    // User Dropdown Menu Controller
    const userMenu = $('[data-mayhen-component="user-menu"]');
    const userTrigger = $('[data-mayhen-action="toggle-user-menu"]');

    if (userMenu && userTrigger) {
        const closeUserMenu = () => {
            userMenu.classList.remove('mayhen_client_header_user_menu_open');
            userTrigger.setAttribute('aria-expanded', 'false');
        };

        const toggleUserMenu = () => {
            const isOpen = userMenu.classList.contains('mayhen_client_header_user_menu_open');
            if (isOpen) {
                closeUserMenu();
            } else {
                if (drawer && drawer.classList.contains('mayhen_client_header_drawer_open')) {
                    drawer.classList.remove('mayhen_client_header_drawer_open');
                    header?.classList.remove('mayhen_client_header_open');
                    toggleBtn?.classList.remove('mayhen_client_header_toggle_active');
                    toggleBtn?.setAttribute('aria-expanded', 'false');
                    document.body.classList.remove('mayhen_no_scroll');
                }
                userMenu.classList.add('mayhen_client_header_user_menu_open');
                userTrigger.setAttribute('aria-expanded', 'true');
            }
        };

        on(userTrigger, 'click', (e) => {
            e.stopPropagation();
            toggleUserMenu();
        });

        // Đóng khi click bên ngoài menu
        on(document, 'click', (e) => {
            if (!userMenu.contains(e.target)) {
                closeUserMenu();
            }
        });

        // Đóng khi nhấn Escape
        on(document, 'keydown', (e) => {
            if (e.key === 'Escape' && userMenu.classList.contains('mayhen_client_header_user_menu_open')) {
                closeUserMenu();
            }
        });
    }

    // Hiệu ứng bóng đổ khi cuộn trang
    on(window, 'scroll', () => {
        if (!header) return;
        if (window.scrollY > 20) {
            header.style.boxShadow = '0 4px 20px -2px rgba(28, 25, 23, 0.06)';
        } else {
            header.style.boxShadow = 'none';
        }
    }, { passive: true });

    // Chặn tuyệt đối phóng to màn hình trên Mobile (pinch-to-zoom, gesture zoom, double-tap zoom trên iOS Safari/Android)
    const preventPinchZoom = (event) => {
        event.preventDefault();
    };
    document.addEventListener('gesturestart', preventPinchZoom, { passive: false });
    document.addEventListener('gesturechange', preventPinchZoom, { passive: false });
    document.addEventListener('gestureend', preventPinchZoom, { passive: false });

    document.addEventListener('touchstart', (event) => {
        if (event.touches && event.touches.length > 1) {
            event.preventDefault();
        }
    }, { passive: false });

    document.addEventListener('touchmove', (event) => {
        if ((event.touches && event.touches.length > 1) || (typeof event.scale === 'number' && event.scale !== 1)) {
            event.preventDefault();
        }
    }, { passive: false });

    let lastTouchEndTime = 0;
    document.addEventListener('touchend', (event) => {
        const now = Date.now();
        const target = event.target instanceof Element ? event.target : null;
        const isInteractive = Boolean(target && target.closest('a, button, input, textarea, select, label, summary, [role="button"], [tabindex]'));
        if (!isInteractive && now - lastTouchEndTime <= 320) {
            event.preventDefault();
        }
        lastTouchEndTime = now;
    }, { passive: false });
});

/**
 * Ứng dụng Đếm Ngày Yêu — Mây Hẹn (PWA Native Install Helper)
 * Thuần ES Module, hỗ trợ cài đặt trên Windows/macOS (Chrome, Edge, Safari) và iOS/Android.
 */

let deferredInstallPrompt = null;

function isStandaloneMode() {
    if (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) {
        return true;
    }
    return window.navigator.standalone === true;
}

function detectPlatform() {
    const ua = navigator.userAgent || '';
    const isIos = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isAndroid = /Android/i.test(ua);
    if (isIos) return 'ios';
    if (isAndroid) return 'android';
    return 'desktop';
}

function setInstallButtonsState(state) {
    const buttons = document.querySelectorAll('[data-love-pwa-install]');
    const badges = document.querySelectorAll('[data-love-pwa-installed-badge]');

    if (state === 'installed') {
        buttons.forEach((btn) => {
            btn.hidden = true;
        });
        badges.forEach((badge) => {
            badge.hidden = false;
        });
        return;
    }

    buttons.forEach((btn) => {
        btn.hidden = false;
        if (state === 'ready') {
            btn.dataset.pwaReady = '1';
        }
    });
}

function openPwaGuideModal(platform) {
    const modal = document.getElementById('mayhenLovePwaModal');
    if (!modal) return;

    const tabs = modal.querySelectorAll('[data-pwa-guide-tab]');
    const panels = modal.querySelectorAll('[data-pwa-guide-panel]');
    const activePlatform = ['ios', 'android', 'desktop'].includes(platform) ? platform : 'desktop';

    tabs.forEach((tab) => {
        const active = tab.dataset.pwaGuideTab === activePlatform;
        tab.classList.toggle('is-active', active);
        tab.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    panels.forEach((panel) => {
        panel.hidden = panel.dataset.pwaGuidePanel !== activePlatform;
    });

    modal.hidden = false;
    document.body.classList.add('mayhen_love_modal_open');
}

function closePwaGuideModal() {
    const modal = document.getElementById('mayhenLovePwaModal');
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('mayhen_love_modal_open');
}

async function handleInstallClick() {
    if (deferredInstallPrompt) {
        try {
            deferredInstallPrompt.prompt();
            const choice = await deferredInstallPrompt.userChoice;
            deferredInstallPrompt = null;
            if (choice && choice.outcome === 'accepted') {
                setInstallButtonsState('installed');
            }
            return;
        } catch {
            deferredInstallPrompt = null;
        }
    }

    openPwaGuideModal(detectPlatform());
}

export function initLoveCounterPwa() {
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker
                .register('/dem-ngay-yeu/sw.js', { scope: '/dem-ngay-yeu' })
                .catch(() => {});
        });
    }

    if (isStandaloneMode()) {
        setInstallButtonsState('installed');
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredInstallPrompt = event;
        setInstallButtonsState('ready');
    });

    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        setInstallButtonsState('installed');
        closePwaGuideModal();
    });

    document.addEventListener('click', (event) => {
        const installBtn = event.target.closest('[data-love-pwa-install]');
        if (installBtn) {
            event.preventDefault();
            handleInstallClick();
            return;
        }

        const tabBtn = event.target.closest('[data-pwa-guide-tab]');
        if (tabBtn) {
            event.preventDefault();
            openPwaGuideModal(tabBtn.dataset.pwaGuideTab);
            return;
        }

        if (event.target.closest('[data-pwa-modal-close]') || event.target.id === 'mayhenLovePwaModal') {
            event.preventDefault();
            closePwaGuideModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closePwaGuideModal();
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initLoveCounterPwa, { once: true });
} else {
    initLoveCounterPwa();
}

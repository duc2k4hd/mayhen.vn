/**
 * Mây Hẹn Admin — AI Quota Central Control ES Module
 * Pure Vanilla JS: manages Global vs Custom per-module mode & live preview sync.
 */

function formatTierPreview(tier, limitVal, minutesVal) {
    const limit = Math.max(0, Number.parseInt(limitVal, 10) || 0);
    const mins = Math.max(0, Number.parseInt(minutesVal, 10) || 0);
    if (limit <= 0) {
        return 'Chỉ xem cơ bản';
    }
    if (tier === 'premium' && limit === 1) {
        return '1 lượt luận AI';
    }
    if (mins > 0) {
        return `${limit} lượt AI/ngày (${mins} phút/lần)`;
    }
    return `${limit} lượt AI/ngày`;
}

function initAiQuotaAdmin() {
    const root = document.getElementById('mayhenAdminAiQuotaRoot');
    if (!root) return;

    const tierKeys = ['free', 'premium', 'plus', 'pro'];

    const syncGlobalPreviews = () => {
        const globalSummary = {};
        tierKeys.forEach((tier) => {
            const limInput = root.querySelector(`[data-global-limit="${tier}"]`);
            const minInput = root.querySelector(`[data-global-minutes="${tier}"]`);
            const previewEl = root.querySelector(`[data-global-preview="${tier}"]`);
            const text = formatTierPreview(tier, limInput?.value, minInput?.value);
            globalSummary[tier] = text;
            if (previewEl) {
                previewEl.textContent = `Hiển thị khách: ${text}`;
            }
        });

        root.querySelectorAll('[data-inherited-tier]').forEach((chip) => {
            const tier = chip.dataset.inheritedTier;
            const label = chip.dataset.tierLabel || tier;
            if (tier && globalSummary[tier]) {
                chip.textContent = `${label}: ${globalSummary[tier]}`;
            }
        });
    };

    root.querySelectorAll('[data-global-limit], [data-global-minutes]').forEach((input) => {
        input.addEventListener('input', syncGlobalPreviews);
    });

    root.querySelectorAll('[data-module-card]').forEach((card) => {
        const modKey = card.dataset.moduleCard;
        const hiddenMode = card.querySelector(`[data-module-mode-input="${modKey}"]`);
        const buttons = card.querySelectorAll('[data-set-mode]');

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.dataset.setMode === 'custom' ? 'custom' : 'global';
                if (hiddenMode) hiddenMode.value = mode;
                card.classList.toggle('is-custom', mode === 'custom');
                buttons.forEach((b) => b.classList.toggle('is-active', b.dataset.setMode === mode));
            });
        });
    });

    const copyBtn = root.querySelector('#mayhenCopyGlobalToCustomBtn');
    copyBtn?.addEventListener('click', () => {
        const globalVals = {};
        tierKeys.forEach((tier) => {
            globalVals[tier] = {
                limit: root.querySelector(`[data-global-limit="${tier}"]`)?.value ?? '0',
                minutes: root.querySelector(`[data-global-minutes="${tier}"]`)?.value ?? '0',
            };
        });

        root.querySelectorAll('[data-module-card]').forEach((card) => {
            tierKeys.forEach((tier) => {
                const lim = card.querySelector(`[data-mod-limit="${tier}"]`);
                const min = card.querySelector(`[data-mod-minutes="${tier}"]`);
                if (lim) lim.value = globalVals[tier].limit;
                if (min) min.value = globalVals[tier].minutes;
            });
        });
    });

    syncGlobalPreviews();
}

document.addEventListener('DOMContentLoaded', initAiQuotaAdmin);

/**
 * MAYHEN.VN — GIA PHẢ ONLINE HERO INTERACTIVE PREVIEW
 * Pure Native ES Module (Zero Dependencies)
 * Prefix: mayhen_family_tree_*
 */

document.addEventListener('DOMContentLoaded', () => {
    const visual = document.getElementById('mayhen_ft_hero_visual');
    if (!visual) {
        return;
    }

    const swatches = Array.from(visual.querySelectorAll('[data-ft-hero-theme]'));
    const nodes = Array.from(visual.querySelectorAll('[data-ft-hero-node]'));
    const inspectorName = document.getElementById('mayhen_ft_hero_ins_name');
    const inspectorDetail = document.getElementById('mayhen_ft_hero_ins_detail');
    const tryLink = document.getElementById('mayhen_ft_hero_try_link');

    const themeClasses = ['is-theme-crimson', 'is-theme-jade', 'is-theme-ink'];

    swatches.forEach((btn) => {
        btn.addEventListener('click', () => {
            const themeKey = btn.getAttribute('data-ft-hero-theme') || 'crimson';
            const studioUrl = btn.getAttribute('data-ft-hero-url');

            themeClasses.forEach((cls) => visual.classList.remove(cls));
            visual.classList.add(`is-theme-${themeKey}`);

            swatches.forEach((item) => {
                const active = item === btn;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            if (tryLink && studioUrl) {
                tryLink.setAttribute('href', studioUrl);
            }
        });
    });

    nodes.forEach((node) => {
        node.addEventListener('click', () => {
            nodes.forEach((n) => n.classList.remove('is-selected'));
            node.classList.add('is-selected');

            if (inspectorName) {
                inspectorName.textContent = node.getAttribute('data-name') || '';
            }
            if (inspectorDetail) {
                inspectorDetail.textContent = node.getAttribute('data-detail') || '';
            }
        });
    });
});

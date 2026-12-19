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

    // Lightbox phóng to ảnh thực tế trên trang SEO /gia-pha
    const lightbox = document.getElementById('mayhenFtSeoLightbox');
    const lightboxImg = document.getElementById('mayhenFtSeoLightboxImg');
    const lightboxCaption = document.getElementById('mayhenFtSeoLightboxCaption');
    if (lightbox && lightboxImg) {
        const closeLightbox = () => {
            lightbox.hidden = true;
            lightboxImg.src = '';
            document.body.style.overflow = '';
        };

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest?.('[data-ft-lightbox-src]');
            if (trigger) {
                const src = trigger.getAttribute('data-ft-lightbox-src') || '';
                const cap = trigger.getAttribute('data-ft-lightbox-caption') || '';
                if (!src) return;
                lightboxImg.src = src;
                lightboxImg.alt = cap || 'Ảnh mẫu gia phả Mây Hẹn';
                if (lightboxCaption) lightboxCaption.textContent = cap;
                lightbox.hidden = false;
                document.body.style.overflow = 'hidden';
                return;
            }
            if (e.target.closest?.('[data-ft-lightbox-close]')) {
                closeLightbox();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !lightbox.hidden) {
                closeLightbox();
            }
        });
    }
});

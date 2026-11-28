/**
 * Mây Hẹn — 16:9 Cinematic Wedding Slideshow Engine (Pure Vanilla ES Module)
 * Drives both the fullscreen looping public player and the live Studio Editor preview.
 */

const FALLBACK_PHOTO = '/assets/client/images/hero-default.webp';

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function safeImg(url) {
    const clean = String(url ?? '').trim();
    if (!clean) return FALLBACK_PHOTO;
    if (clean.startsWith('/') || clean.startsWith('http://') || clean.startsWith('https://')) {
        return clean;
    }
    return FALLBACK_PHOTO;
}

export class WeddingSlideshowPlayer {
    constructor(stageEl, options = {}) {
        this.stageEl = stageEl;
        this.slidesHost = stageEl.querySelector('[data-ms-slides]');
        this.canvas = stageEl.querySelector('[data-ms-particles]');
        this.progressFill = stageEl.querySelector('[data-ms-progress]');
        this.counterEl = stageEl.querySelector('[data-ms-counter]');
        this.playBtn = stageEl.querySelector('[data-ms-action="toggle-play"]');
        this.muteBtn = stageEl.querySelector('[data-ms-action="toggle-mute"]');
        this.audioPrompt = stageEl.querySelector('[data-ms-audio-prompt]');
        this.audioEl = options.audioEl || document.querySelector('[data-ms-audio]');

        this.embedded = Boolean(options.embedded);
        this.onSlideChange = typeof options.onSlideChange === 'function' ? options.onSlideChange : null;

        this.state = {
            templateKey: options.templateKey || 'dinh-menh-co-em',
            transitionStyle: options.transitionStyle || 'cinematic',
            loopMode: options.loopMode !== false,
            defaultDurationMs: Number(options.defaultDurationMs) || 6500,
            musicUrl: options.musicUrl || '',
            musicVolume: Number.isFinite(Number(options.musicVolume)) ? Number(options.musicVolume) : 70,
            themeConfig: options.themeConfig || {},
            slides: Array.isArray(options.slides) ? options.slides : [],
        };

        this.currentIndex = 0;
        this.isPlaying = options.autoplay !== false;
        this.slideStartTs = performance.now();
        this.elapsedBeforePause = 0;
        this.rafId = null;
        this.particleRafId = null;
        this.particles = [];
        this.hudTimer = null;

        this.bindControls();
        this.applyTheme();
        this.renderSlides();
        this.goTo(0, false);
        this.initParticles();

        if (!this.embedded) {
            this.initAudio();
            this.initHudAutoHide();
            this.bindKeyboard();
        }

        this.startLoop();
    }

    getActiveSlides() {
        const enabled = this.state.slides.filter((s) => s && s.enabled !== false);
        return enabled.length > 0 ? enabled : this.state.slides;
    }

    updateConfig(nextConfig = {}, preserveIndex = true) {
        Object.assign(this.state, nextConfig);
        this.applyTheme();
        this.renderSlides();
        const active = this.getActiveSlides();
        const targetIdx = preserveIndex ? Math.min(this.currentIndex, Math.max(0, active.length - 1)) : 0;
        this.goTo(targetIdx, false);
        this.initParticles();
    }

    applyTheme() {
        const tc = this.state.themeConfig || {};
        this.stageEl.setAttribute('data-template', this.state.templateKey || 'dinh-menh-co-em');
        this.stageEl.setAttribute('data-transition', this.state.transitionStyle || 'cinematic');
        this.stageEl.setAttribute('data-letterbox', tc.show_letterbox ? '1' : '0');
        this.stageEl.setAttribute('data-grain', tc.film_grain ? '1' : '0');
        if (tc.accent_color && /^#[0-9A-Fa-f]{6}$/.test(tc.accent_color)) {
            this.stageEl.style.setProperty('--ms-accent', tc.accent_color);
        }
    }

    renderSlides() {
        if (!this.slidesHost) return;
        const slides = this.getActiveSlides();
        this.slidesHost.innerHTML = slides.map((slide, idx) => this.buildSlideMarkup(slide, idx)).join('');
    }

    buildSlideMarkup(slide, idx) {
        const durSec = `${Math.max(3, (Number(slide.duration_ms) || this.state.defaultDurationMs) / 1000)}s`;
        const titleScale = (Number(slide.title_size) || 100) / 100;
        const overlayOpacity = (Number(slide.overlay_opacity ?? 45)) / 100;
        const focusX = Number(slide.photo_focus_x ?? 50);
        const focusY = Number(slide.photo_focus_y ?? 35);
        const zoomEnd = Math.max(1.02, (Number(slide.photo_zoom) || 108) / 100);
        const anim = escapeHtml(slide.animation || 'ken_burns_in');
        const align = escapeHtml(slide.text_align || 'center');
        const valign = escapeHtml(slide.vertical_align || 'center');
        const layout = slide.layout || 'hero_center';

        const p1 = escapeHtml(safeImg(slide.photo_url));
        const p2 = escapeHtml(safeImg(slide.photo_url_2 || slide.photo_url));
        const p3 = escapeHtml(safeImg(slide.photo_url_3 || slide.photo_url_2 || slide.photo_url));

        const eyebrow = slide.eyebrow ? `<p class="mayhen_slideshow_eyebrow mayhen_slideshow_anim_item">${escapeHtml(slide.eyebrow)}</p>` : '';
        const divider = `<div class="mayhen_slideshow_divider mayhen_slideshow_anim_item"></div>`;
        const title = slide.title ? `<h2 class="mayhen_slideshow_title mayhen_slideshow_anim_item">${escapeHtml(slide.title)}</h2>` : '';
        const subtitle = slide.subtitle ? `<p class="mayhen_slideshow_subtitle mayhen_slideshow_anim_item">${escapeHtml(slide.subtitle)}</p>` : '';
        const body = slide.body ? `<p class="mayhen_slideshow_body mayhen_slideshow_anim_item">${escapeHtml(slide.body)}</p>` : '';

        const metaParts = [slide.date_text, slide.venue_text].filter(Boolean).map(escapeHtml);
        const metaPill = metaParts.length > 0
            ? `<div class="mayhen_slideshow_meta_pill mayhen_slideshow_anim_item">${metaParts.join(' &nbsp;&bull;&nbsp; ')}</div>`
            : '';

        let innerHtml = '';
        let showFullBg = true;

        if (layout === 'split_editorial') {
            innerHtml = `
                <div class="mayhen_slideshow_split">
                    <div class="mayhen_slideshow_split_photos">
                        <div class="mayhen_slideshow_portrait_card">
                            <img src="${p1}" alt="" style="object-position:${focusX}% ${focusY}%;" onerror="this.src='${FALLBACK_PHOTO}'">
                        </div>
                        ${slide.photo_url_2 ? `
                        <div class="mayhen_slideshow_portrait_card mayhen_slideshow_portrait_card--secondary">
                            <img src="${p2}" alt="" style="object-position:50% 30%;" onerror="this.src='${FALLBACK_PHOTO}'">
                        </div>` : ''}
                    </div>
                    <div class="mayhen_slideshow_split_text">
                        ${eyebrow}${divider}${title}${subtitle}${body}${metaPill}
                    </div>
                </div>
            `;
        } else if (layout === 'story_quote') {
            innerHtml = `
                <div class="mayhen_slideshow_story_box">
                    ${eyebrow}${divider}${title}${subtitle}${body}${metaPill}
                </div>
            `;
        } else if (layout === 'gallery_duo') {
            innerHtml = `
                <div class="mayhen_slideshow_duo_grid">
                    <div class="mayhen_slideshow_duo_frame"><img src="${p1}" alt="" style="object-position:${focusX}% ${focusY}%;" onerror="this.src='${FALLBACK_PHOTO}'"></div>
                    <div class="mayhen_slideshow_duo_frame"><img src="${p2}" alt="" style="object-position:50% 32%;" onerror="this.src='${FALLBACK_PHOTO}'"></div>
                </div>
                ${eyebrow}${title}${subtitle}${body}
            `;
        } else if (layout === 'gallery_triptych') {
            innerHtml = `
                ${eyebrow}${title}${subtitle}
                <div class="mayhen_slideshow_triptych_grid">
                    <div class="mayhen_slideshow_triptych_frame"><img src="${p1}" alt="" style="object-position:${focusX}% ${focusY}%;" onerror="this.src='${FALLBACK_PHOTO}'"></div>
                    <div class="mayhen_slideshow_triptych_frame"><img src="${p2}" alt="" style="object-position:50% 30%;" onerror="this.src='${FALLBACK_PHOTO}'"></div>
                    <div class="mayhen_slideshow_triptych_frame"><img src="${p3}" alt="" style="object-position:50% 30%;" onerror="this.src='${FALLBACK_PHOTO}'"></div>
                </div>
            `;
        } else if (layout === 'ceremony_card') {
            innerHtml = `
                <div class="mayhen_slideshow_ceremony_card">
                    ${eyebrow}${divider}${title}${subtitle}${body}${metaPill}
                </div>
            `;
        } else {
            innerHtml = `${eyebrow}${divider}${title}${subtitle}${body}${metaPill}`;
        }

        const bgBlock = showFullBg ? `
            <div class="mayhen_slideshow_bg_wrap">
                <img class="mayhen_slideshow_bg_img" src="${p1}" alt="" data-anim="${anim}"
                     style="object-position:${focusX}% ${focusY}%; --ms-zoom-end:${zoomEnd}; --ms-dur:${durSec};"
                     onerror="this.src='${FALLBACK_PHOTO}'">
                <div class="mayhen_slideshow_overlay"></div>
            </div>
        ` : '';

        return `
            <section class="mayhen_slideshow_slide" data-slide-index="${idx}"
                     style="--ms-title-scale:${titleScale}; --ms-overlay:${overlayOpacity}; --ms-dur:${durSec};">
                ${bgBlock}
                <div class="mayhen_slideshow_content" data-align="${align}" data-valign="${valign}">
                    ${innerHtml}
                </div>
            </section>
        `;
    }

    goTo(index, notify = true) {
        const slides = this.getActiveSlides();
        if (slides.length === 0 || !this.slidesHost) return;

        const safeIdx = ((index % slides.length) + slides.length) % slides.length;
        const nodes = this.slidesHost.querySelectorAll('.mayhen_slideshow_slide');
        nodes.forEach((node, i) => {
            if (i === this.currentIndex && i !== safeIdx) {
                node.classList.remove('is-active');
                node.classList.add('is-leaving');
                setTimeout(() => node.classList.remove('is-leaving'), 1200);
            } else if (i !== safeIdx) {
                node.classList.remove('is-active', 'is-leaving');
            }
        });

        const nextNode = nodes[safeIdx];
        if (nextNode) {
            // Restart Ken Burns animation cleanly on re-entry
            const img = nextNode.querySelector('.mayhen_slideshow_bg_img');
            if (img) {
                img.style.animation = 'none';
                void img.offsetWidth;
                img.style.animation = '';
            }
            nextNode.classList.remove('is-leaving');
            nextNode.classList.add('is-active');
        }

        this.currentIndex = safeIdx;
        this.slideStartTs = performance.now();
        this.elapsedBeforePause = 0;

        if (this.counterEl) {
            this.counterEl.textContent = `${safeIdx + 1} / ${slides.length}`;
        }
        if (notify && this.onSlideChange) {
            this.onSlideChange(safeIdx);
        }
    }

    next() {
        const slides = this.getActiveSlides();
        if (slides.length === 0) return;
        if (!this.state.loopMode && this.currentIndex >= slides.length - 1) {
            this.pause();
            return;
        }
        this.goTo(this.currentIndex + 1);
    }

    prev() {
        this.goTo(this.currentIndex - 1);
    }

    play() {
        this.isPlaying = true;
        this.slideStartTs = performance.now() - this.elapsedBeforePause;
        this.updatePlayButton();
    }

    pause() {
        this.isPlaying = false;
        this.elapsedBeforePause = performance.now() - this.slideStartTs;
        this.updatePlayButton();
    }

    togglePlay() {
        if (this.isPlaying) {
            this.pause();
        } else {
            this.play();
        }
    }

    updatePlayButton() {
        if (!this.playBtn) return;
        this.playBtn.setAttribute('aria-label', this.isPlaying ? 'Tạm dừng' : 'Phát tiếp');
        this.playBtn.innerHTML = this.isPlaying
            ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>'
            : '<svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>';
    }

    startLoop() {
        if (this.rafId) cancelAnimationFrame(this.rafId);
        const tick = (now) => {
            const slides = this.getActiveSlides();
            const current = slides[this.currentIndex];
            const duration = Math.max(3000, Number(current?.duration_ms) || this.state.defaultDurationMs);

            if (this.isPlaying && slides.length > 0) {
                const elapsed = now - this.slideStartTs;
                const pct = Math.min(100, (elapsed / duration) * 100);
                if (this.progressFill) {
                    this.progressFill.style.width = `${pct}%`;
                }
                if (elapsed >= duration) {
                    this.next();
                }
            }
            this.rafId = requestAnimationFrame(tick);
        };
        this.rafId = requestAnimationFrame(tick);
    }

    bindControls() {
        this.updatePlayButton();
        this.playBtn?.addEventListener('click', () => this.togglePlay());
        this.stageEl.querySelector('[data-ms-action="prev"]')?.addEventListener('click', () => this.prev());
        this.stageEl.querySelector('[data-ms-action="next"]')?.addEventListener('click', () => this.next());
        this.stageEl.querySelector('[data-ms-action="fullscreen"]')?.addEventListener('click', () => this.toggleFullscreen());
        this.muteBtn?.addEventListener('click', () => this.toggleMute());
        this.audioPrompt?.addEventListener('click', () => this.tryStartAudio(true));
    }

    toggleFullscreen() {
        const target = this.embedded ? this.stageEl : document.documentElement;
        if (!document.fullscreenElement) {
            target.requestFullscreen?.().catch(() => {});
        } else {
            document.exitFullscreen?.().catch(() => {});
        }
    }

    initAudio() {
        if (!this.audioEl || !this.state.musicUrl) {
            this.audioPrompt?.classList.add('is-hidden');
            return;
        }
        this.audioEl.src = this.state.musicUrl;
        this.audioEl.loop = true;
        this.audioEl.volume = Math.max(0, Math.min(1, (this.state.musicVolume ?? 70) / 100));
        this.tryStartAudio(false);
    }

    tryStartAudio(userInitiated) {
        if (!this.audioEl || !this.state.musicUrl) return;
        this.audioEl.play().then(() => {
            this.audioPrompt?.classList.add('is-hidden');
            this.updateMuteButton();
        }).catch(() => {
            if (!userInitiated) {
                this.audioPrompt?.classList.remove('is-hidden');
            }
        });
    }

    toggleMute() {
        if (!this.audioEl || !this.state.musicUrl) return;
        if (this.audioEl.paused) {
            this.tryStartAudio(true);
            return;
        }
        this.audioEl.muted = !this.audioEl.muted;
        this.updateMuteButton();
    }

    updateMuteButton() {
        if (!this.muteBtn || !this.audioEl) return;
        const muted = this.audioEl.muted || this.audioEl.paused;
        this.muteBtn.innerHTML = muted
            ? '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>'
            : '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>';
    }

    initHudAutoHide() {
        const showHud = () => {
            this.stageEl.classList.remove('is-hud-hidden');
            clearTimeout(this.hudTimer);
            this.hudTimer = setTimeout(() => {
                if (this.isPlaying) {
                    this.stageEl.classList.add('is-hud-hidden');
                }
            }, 3200);
        };
        ['mousemove', 'touchstart', 'keydown'].forEach((evt) => {
            window.addEventListener(evt, showHud, { passive: true });
        });
        showHud();
    }

    bindKeyboard() {
        window.addEventListener('keydown', (e) => {
            if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
            if (e.code === 'Space') {
                e.preventDefault();
                this.togglePlay();
            } else if (e.code === 'ArrowRight') {
                this.next();
            } else if (e.code === 'ArrowLeft') {
                this.prev();
            } else if (e.key === 'f' || e.key === 'F') {
                this.toggleFullscreen();
            } else if (e.key === 'm' || e.key === 'M') {
                this.toggleMute();
            }
        });
    }

    initParticles() {
        if (!this.canvas) return;
        if (this.particleRafId) cancelAnimationFrame(this.particleRafId);

        const style = this.state.themeConfig?.particle_style || 'gold_dust';
        const ctx = this.canvas.getContext('2d');
        if (!ctx) return;

        const resize = () => {
            const rect = this.stageEl.getBoundingClientRect();
            this.canvas.width = Math.max(320, Math.round(rect.width));
            this.canvas.height = Math.max(180, Math.round(rect.height));
        };
        resize();

        if (style === 'none') {
            ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
            return;
        }

        const count = style === 'bokeh' ? 22 : style === 'petals' ? 28 : 42;
        this.particles = Array.from({ length: count }, () => ({
            x: Math.random() * this.canvas.width,
            y: Math.random() * this.canvas.height,
            r: style === 'bokeh' ? 10 + Math.random() * 26 : style === 'petals' ? 4 + Math.random() * 6 : 1.2 + Math.random() * 2.8,
            vx: (Math.random() - 0.5) * (style === 'petals' ? 0.65 : 0.35),
            vy: style === 'petals' || style === 'gold_leaf' ? 0.35 + Math.random() * 0.65 : -(0.18 + Math.random() * 0.45),
            alpha: 0.18 + Math.random() * 0.55,
            phase: Math.random() * Math.PI * 2,
        }));

        const draw = () => {
            const w = this.canvas.width;
            const h = this.canvas.height;
            ctx.clearRect(0, 0, w, h);

            for (const p of this.particles) {
                p.phase += 0.018;
                p.x += p.vx + Math.sin(p.phase) * 0.25;
                p.y += p.vy;

                if (p.y < -30) p.y = h + 20;
                if (p.y > h + 30) p.y = -20;
                if (p.x < -30) p.x = w + 20;
                if (p.x > w + 30) p.x = -20;

                const twinkle = 0.65 + 0.35 * Math.sin(p.phase * 1.4);
                ctx.save();
                if (style === 'petals') {
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.phase * 0.6);
                    ctx.fillStyle = `rgba(255, 250, 244, ${p.alpha * twinkle})`;
                    ctx.beginPath();
                    ctx.ellipse(0, 0, p.r * 1.4, p.r * 0.72, 0, 0, Math.PI * 2);
                    ctx.fill();
                } else if (style === 'gold_leaf') {
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.phase);
                    ctx.fillStyle = `rgba(235, 198, 122, ${p.alpha * twinkle})`;
                    ctx.fillRect(-p.r, -p.r * 0.5, p.r * 2, p.r);
                } else if (style === 'bokeh') {
                    const grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r);
                    grad.addColorStop(0, `rgba(232, 206, 158, ${p.alpha * 0.45 * twinkle})`);
                    grad.addColorStop(1, 'rgba(232, 206, 158, 0)');
                    ctx.fillStyle = grad;
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                    ctx.fill();
                } else if (style === 'starlight') {
                    ctx.fillStyle = `rgba(255, 240, 200, ${p.alpha * twinkle})`;
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                    ctx.fill();
                } else {
                    ctx.fillStyle = `rgba(226, 195, 138, ${p.alpha * twinkle})`;
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                    ctx.fill();
                }
                ctx.restore();
            }

            this.particleRafId = requestAnimationFrame(draw);
        };
        this.particleRafId = requestAnimationFrame(draw);
    }

    destroy() {
        if (this.rafId) cancelAnimationFrame(this.rafId);
        if (this.particleRafId) cancelAnimationFrame(this.particleRafId);
        clearTimeout(this.hudTimer);
    }
}

// Auto-boot on standalone public player page
document.addEventListener('DOMContentLoaded', () => {
    const bootEl = document.querySelector('[data-ms-public-player]');
    if (!bootEl) return;
    const dataEl = document.getElementById('mayhen_slideshow_payload');
    if (!dataEl) return;
    try {
        const payload = JSON.parse(dataEl.textContent || '{}');
        new WeddingSlideshowPlayer(bootEl, {
            embedded: false,
            autoplay: true,
            templateKey: payload.template_key,
            transitionStyle: payload.transition_style,
            loopMode: payload.loop_mode,
            defaultDurationMs: payload.slide_duration_ms,
            musicUrl: payload.music_url,
            musicVolume: payload.music_volume,
            themeConfig: payload.theme_config || {},
            slides: payload.slides || [],
        });
    } catch (err) {
        console.error('Slideshow init error:', err);
    }
});

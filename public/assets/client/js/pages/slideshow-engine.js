/**
 * Mây Hẹn — 16:9 Cinematic Wedding Slideshow Engine (Pure Vanilla ES Module)
 * Drives both the fullscreen looping public player and the interactive Canva-like Studio canvas.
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

function fontStack(fontKey) {
    if (fontKey === 'sans') return 'var(--ms-font-sans)';
    if (fontKey === 'script') return 'var(--ms-font-script)';
    return 'var(--ms-font-serif)';
}

/**
 * Hydrate legacy slides (without `elements`) into free-positioned Canva elements on the fly.
 */
export function ensureSlideElements(slide) {
    if (Array.isArray(slide.elements) && slide.elements.length > 0) {
        return slide.elements;
    }

    const els = [];
    const layout = slide.layout || 'hero_center';
    const meta = [slide.date_text, slide.venue_text].filter(Boolean).join('  •  ');
    const mkText = (id, role, text, x, y, w, fontSize, font = 'serif', align = 'center', bold = false, italic = false, bgStyle = 'none', z = 10) => ({
        id, kind: 'text', role, x, y, w, h: 14, z, text, font, font_size: fontSize, color: '', align, bold, italic, bg_style: bgStyle,
    });
    const mkImg = (id, src, x, y, w, h, frame = 'rounded', z = 5) => ({
        id, kind: 'image', role: 'photo', x, y, w, h, z, src, frame, border: true, shadow: true,
    });

    if (layout === 'gallery_duo') {
        if (slide.photo_url) els.push(mkImg('el-img-1', slide.photo_url, 8, 12, 40, 54, 'rounded', 5));
        if (slide.photo_url_2) els.push(mkImg('el-img-2', slide.photo_url_2, 52, 12, 40, 54, 'rounded', 5));
        if (slide.title) els.push(mkText('el-title', 'title', slide.title, 15, 70, 70, 3.6, 'serif', 'center', true, false, 'none', 11));
        if (slide.body) els.push(mkText('el-body', 'body', slide.body, 18, 82, 64, 1.35, 'sans', 'center', false, false, 'none', 12));
    } else if (layout === 'gallery_triptych') {
        if (slide.eyebrow) els.push(mkText('el-eyebrow', 'eyebrow', slide.eyebrow, 20, 8, 60, 1.15, 'sans', 'center', true, false, 'none', 10));
        if (slide.title) els.push(mkText('el-title', 'title', slide.title, 16, 14, 68, 3.8, 'serif', 'center', true, false, 'none', 11));
        if (slide.photo_url) els.push(mkImg('el-img-1', slide.photo_url, 8, 30, 25, 58, 'rounded', 5));
        if (slide.photo_url_2) els.push(mkImg('el-img-2', slide.photo_url_2, 35.5, 26, 29, 64, 'arch', 6));
        if (slide.photo_url_3) els.push(mkImg('el-img-3', slide.photo_url_3, 67, 30, 25, 58, 'rounded', 5));
    } else if (layout === 'split_editorial') {
        if (slide.photo_url) els.push(mkImg('el-img-1', slide.photo_url, 7, 13, 30, 74, 'arch', 4));
        if (slide.photo_url_2) els.push(mkImg('el-img-2', slide.photo_url_2, 27, 46, 20, 42, 'rounded', 6));
        if (slide.eyebrow) els.push(mkText('el-eyebrow', 'eyebrow', slide.eyebrow, 52, 18, 42, 1.25, 'sans', 'left', true, false, 'none', 10));
        if (slide.title) els.push(mkText('el-title', 'title', slide.title, 52, 26, 42, 4.6, 'serif', 'left', true, false, 'none', 11));
        if (slide.subtitle) els.push(mkText('el-subtitle', 'subtitle', slide.subtitle, 52, 54, 42, 2.0, 'serif', 'left', false, true, 'none', 12));
        if (slide.body) els.push(mkText('el-body', 'body', slide.body, 52, 65, 41, 1.45, 'sans', 'left', false, false, 'none', 13));
    } else {
        if (slide.eyebrow) els.push(mkText('el-eyebrow', 'eyebrow', slide.eyebrow, 15, 20, 70, 1.2, 'sans', 'center', true, false, 'none', 10));
        if (slide.title) els.push(mkText('el-title', 'title', slide.title, 10, 30, 80, 5.2, 'serif', 'center', true, false, 'none', 11));
        if (slide.subtitle) els.push(mkText('el-subtitle', 'subtitle', slide.subtitle, 18, 52, 64, 2.2, 'serif', 'center', false, true, 'none', 12));
        if (slide.body) els.push(mkText('el-body', 'body', slide.body, 18, 63, 64, 1.45, 'sans', 'center', false, false, layout === 'story_quote' || layout === 'ceremony_card' ? 'glass' : 'none', 13));
        if (meta) els.push(mkText('el-meta', 'meta', meta, 20, 78, 60, 1.25, 'sans', 'center', false, false, 'pill', 14));
    }

    slide.elements = els;
    return els;
}

export class WeddingSlideshowPlayer {
    constructor(stageEl, options = {}) {
        this.stageEl = stageEl;
        this.controlsRoot = options.controlsRoot || stageEl;
        this.slidesHost = stageEl.querySelector('[data-ms-slides]');
        this.canvas = stageEl.querySelector('[data-ms-particles]');
        this.progressFill = this.controlsRoot.querySelector('[data-ms-progress]');
        this.counterEl = this.controlsRoot.querySelector('[data-ms-counter]');
        this.playBtn = this.controlsRoot.querySelector('[data-ms-action="toggle-play"]');
        this.muteBtn = this.controlsRoot.querySelector('[data-ms-action="toggle-mute"]');
        this.audioPrompt = this.controlsRoot.querySelector('[data-ms-audio-prompt]');
        this.audioEl = options.audioEl || document.querySelector('[data-ms-audio]');

        this.embedded = Boolean(options.embedded);
        this.interactive = Boolean(options.interactive);
        this.selectedElementId = null;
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

        if (this.interactive) {
            this.stageEl.classList.add('is-interactive');
        }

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

    setInteractive(flag) {
        this.interactive = Boolean(flag);
        this.stageEl.classList.toggle('is-interactive', this.interactive);
    }

    setSelectedElement(elementId) {
        this.selectedElementId = elementId;
        this.stageEl.querySelectorAll('.mayhen_slideshow_el').forEach((node) => {
            node.classList.toggle('is-selected', Boolean(elementId) && node.dataset.elId === elementId);
        });
    }

    updateConfig(nextConfig = {}, preserveIndex = true) {
        Object.assign(this.state, nextConfig);
        this.applyTheme();
        this.renderSlides();
        const active = this.getActiveSlides();
        const targetIdx = preserveIndex ? Math.min(this.currentIndex, Math.max(0, active.length - 1)) : 0;
        this.goTo(targetIdx, false);
        this.initParticles();
        if (this.selectedElementId) {
            this.setSelectedElement(this.selectedElementId);
        }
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

    buildElementMarkup(el, orderIdx) {
        const id = escapeHtml(el.id || `el-${orderIdx}`);
        const x = Number(el.x ?? 10);
        const y = Number(el.y ?? 10);
        const w = Number(el.w ?? 40);
        const h = Number(el.h ?? 20);
        const z = Number(el.z ?? 10);
        const delay = `${Math.min(1.4, 0.18 + orderIdx * 0.16).toFixed(2)}s`;
        const selectedCls = this.selectedElementId && this.selectedElementId === el.id ? 'is-selected' : '';
        const handles = this.interactive
            ? '<span class="mayhen_slideshow_handle mayhen_slideshow_handle--nw" data-ms-handle="nw"></span>'
              + '<span class="mayhen_slideshow_handle mayhen_slideshow_handle--ne" data-ms-handle="ne"></span>'
              + '<span class="mayhen_slideshow_handle mayhen_slideshow_handle--sw" data-ms-handle="sw"></span>'
              + '<span class="mayhen_slideshow_handle mayhen_slideshow_handle--se" data-ms-handle="se"></span>'
            : '';

        if (el.kind === 'image') {
            const src = escapeHtml(safeImg(el.src));
            const frame = escapeHtml(el.frame || 'rounded');
            const border = el.border === false ? '0' : '1';
            const shadow = el.shadow === false ? '0' : '1';
            return `
                <div class="mayhen_slideshow_el ${selectedCls}" data-el-id="${id}" data-el-kind="image"
                     style="left:${x}%; top:${y}%; width:${w}%; height:${h}%; z-index:${z}; transition-delay:${delay};">
                    <div class="mayhen_slideshow_el_img_wrap" data-frame="${frame}" data-border="${border}" data-shadow="${shadow}">
                        <img class="mayhen_slideshow_el_img" src="${src}" alt="" draggable="false" onerror="this.src='${FALLBACK_PHOTO}'">
                    </div>
                    ${handles}
                </div>
            `;
        }

        const fontSize = Number(el.font_size || 2.4);
        const fontFamily = fontStack(el.font || 'serif');
        const colorStyle = el.color ? `color:${escapeHtml(el.color)};` : '';
        const align = escapeHtml(el.align || 'center');
        const weight = el.bold ? '700' : '500';
        const style = el.italic ? 'italic' : 'normal';
        const bgStyle = escapeHtml(el.bg_style || 'none');
        const role = escapeHtml(el.role || 'text');

        return `
            <div class="mayhen_slideshow_el ${selectedCls}" data-el-id="${id}" data-el-kind="text"
                 style="left:${x}%; top:${y}%; width:${w}%; min-height:${h}%; z-index:${z}; transition-delay:${delay};">
                <div class="mayhen_slideshow_el_text" data-el-text data-role="${role}" data-bg-style="${bgStyle}"
                     style="font-family:${fontFamily}; font-size:${fontSize}cqw; text-align:${align}; font-weight:${weight}; font-style:${style}; ${colorStyle}">${escapeHtml(el.text ?? '')}</div>
                ${handles}
            </div>
        `;
    }

    buildSlideMarkup(slide, idx) {
        const durSec = `${Math.max(3, (Number(slide.duration_ms) || this.state.defaultDurationMs) / 1000)}s`;
        const overlayOpacity = (Number(slide.overlay_opacity ?? 45)) / 100;
        const focusX = Number(slide.photo_focus_x ?? 50);
        const focusY = Number(slide.photo_focus_y ?? 35);
        const zoomEnd = Math.max(1.02, (Number(slide.photo_zoom) || 108) / 100);
        const anim = this.interactive ? 'static' : escapeHtml(slide.animation || 'ken_burns_in');
        const p1 = escapeHtml(safeImg(slide.photo_url));

        const elements = ensureSlideElements(slide);
        const elementsHtml = elements.map((el, i) => this.buildElementMarkup(el, i)).join('');

        const bgScale = this.interactive ? Math.max(1, (Number(slide.photo_zoom) || 100) / 100) : 1;

        return `
            <section class="mayhen_slideshow_slide" data-slide-index="${idx}"
                     style="--ms-overlay:${overlayOpacity}; --ms-dur:${durSec};">
                <div class="mayhen_slideshow_bg_wrap" data-ms-bg-surface>
                    <img class="mayhen_slideshow_bg_img" src="${p1}" alt="" data-anim="${anim}" draggable="false"
                         style="object-position:${focusX}% ${focusY}%; --ms-zoom-end:${zoomEnd}; --ms-bg-scale:${bgScale}; --ms-dur:${durSec};"
                         onerror="this.src='${FALLBACK_PHOTO}'">
                    <div class="mayhen_slideshow_overlay"></div>
                </div>
                <div class="mayhen_slideshow_canvas_layer" data-ms-canvas-layer>
                    ${elementsHtml}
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
            if (!this.interactive) {
                const img = nextNode.querySelector('.mayhen_slideshow_bg_img');
                if (img) {
                    img.style.animation = 'none';
                    void img.offsetWidth;
                    img.style.animation = '';
                }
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
        this.controlsRoot.querySelector('[data-ms-action="prev"]')?.addEventListener('click', () => this.prev());
        this.controlsRoot.querySelector('[data-ms-action="next"]')?.addEventListener('click', () => this.next());
        this.controlsRoot.querySelector('[data-ms-action="fullscreen"]')?.addEventListener('click', () => this.toggleFullscreen());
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

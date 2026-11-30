/**
 * Mây Hẹn — 16:9 Cinema Slideshow Engine
 * Supports: "Định Mệnh Có Em" (15 scenes) & "Đến Khi Bạc Đầu" (24 scenes)
 * 100% Pure Vanilla ES Module • Image Preloader • 60fps
 */

import { buildDkbdSceneInner } from './slideshow-dkbd-scenes.js';
import { buildSageSceneInner } from './slideshow-sage-scenes.js';
import { initSlideshowRecorder, isRecordingSupported } from './slideshow-recorder.js';

const FALLBACK_PHOTO = '/assets/client/images/hero-default.webp';

/** Mỗi màn ảnh mặc định 3 giây; tối thiểu 2 giây khi chỉnh tay. */
const DEFAULT_SLIDE_MS = 3000;
const MIN_SLIDE_MS = 2000;
/** Khoảng cuối màn ảnh dành cho hiệu ứng tạm biệt (khép màn ánh kim). */
const OUTRO_MS = 850;

/** Lớp hiệu ứng mở/đóng dùng chung cho mọi màn ảnh: khung vàng, 4 góc, tia sáng, đom đóm, màn khép. */
const SCENE_FX_HTML = `
<div class="mayhen_slideshow_fx" aria-hidden="true">
    <span class="mayhen_slideshow_fx_flare"></span>
    <span class="mayhen_slideshow_fx_frame"></span>
    <span class="mayhen_slideshow_fx_corner mayhen_slideshow_fx_corner--tl"></span>
    <span class="mayhen_slideshow_fx_corner mayhen_slideshow_fx_corner--tr"></span>
    <span class="mayhen_slideshow_fx_corner mayhen_slideshow_fx_corner--bl"></span>
    <span class="mayhen_slideshow_fx_corner mayhen_slideshow_fx_corner--br"></span>
    <span class="mayhen_slideshow_fx_spark" style="--sx:14%;--sy:22%;--sd:0.15s"></span>
    <span class="mayhen_slideshow_fx_spark" style="--sx:82%;--sy:18%;--sd:0.35s"></span>
    <span class="mayhen_slideshow_fx_spark" style="--sx:66%;--sy:74%;--sd:0.55s"></span>
    <span class="mayhen_slideshow_fx_spark" style="--sx:24%;--sy:70%;--sd:0.25s"></span>
    <span class="mayhen_slideshow_fx_spark" style="--sx:48%;--sy:12%;--sd:0.7s"></span>
    <span class="mayhen_slideshow_fx_spark" style="--sx:90%;--sy:52%;--sd:0.45s"></span>
    <span class="mayhen_slideshow_fx_veil"></span>
</div>`;

function esc(value) {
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
    if (/^data:image\/(webp|jpeg|jpg|png);base64,[A-Za-z0-9+/=]+$/.test(clean)) {
        return clean;
    }
    if (clean.startsWith('/') || clean.startsWith('http://') || clean.startsWith('https://')) {
        return clean;
    }
    return FALLBACK_PHOTO;
}

const SVG_ROSE = `
<svg viewBox="0 0 180 180" fill="none" stroke="currentColor" stroke-width="0.95" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M76 74c2-8 12-10 17-3 5 7 0 17-9 17-10 0-16-10-12-20 4-11 18-15 28-8 11 8 12 24 3 34-10 11-28 11-38 0-10-11-10-29 2-40 12-11 32-10 43 3 10 12 10 31-2 43"/>
    <path d="M68 58c-9-4-18 2-20 11 8 4 15 1 20-5"/>
    <path d="M104 60c9-5 19-1 22 9-9 4-16 2-21-4"/>
    <path d="M58 92c-10 4-16 14-13 24 10-2 17-8 20-16"/>
    <path d="M98 106c10 12 24 24 44 36"/>
    <path d="M114 118c10-9 24-11 34-4-6 10-18 14-34 4Z"/>
    <path d="M114 118c12-1 22-3 31-4" stroke-width="0.6"/>
    <path d="M104 124c-8 11-10 24-4 35 11-5 16-17 4-35Z"/>
    <path d="M104 124c-1 11-2 21-3 30" stroke-width="0.6"/>
    <path d="M36 98c-12 2-22 10-26 21 12 2 22-3 28-13"/>
    <path d="M46 42c-6-10-16-17-28-18 2 11 9 20 20 24"/>
</svg>`;

const SVG_SONG_HY = `
<svg viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <circle cx="50" cy="50" r="46" stroke-width="2"/>
    <circle cx="50" cy="50" r="41" stroke-width="0.9" opacity="0.55"/>
    <path d="M25 30h19M56 30h19M34.5 22v26M65.5 22v26M28 39h13M59 39h13M22 48h56M28 58h13v11H28zM59 58h13v11H59zM22 76h56M34.5 69v10M65.5 69v10"/>
</svg>`;

const SVG_RINGS = `
<svg viewBox="0 0 90 54" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
    <circle cx="33" cy="30" r="16"/>
    <circle cx="57" cy="30" r="16"/>
    <polygon points="33,8 38,14 33,19 28,14" stroke-width="1.8"/>
</svg>`;

const SVG_HEART_BADGE = `
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
    <circle cx="12" cy="12" r="10"/>
    <path d="M12 16.5s-4.5-2.8-4.5-5.8A2.5 2.5 0 0 1 12 9.2a2.5 2.5 0 0 1 4.5 1.5c0 3-4.5 5.8-4.5 5.8Z" fill="currentColor" stroke="none"/>
</svg>`;

function photoBox(src, slot, fx, fy, extraClass = '', delay = '0.2s', altMotion = false) {
    const imgCls = altMotion ? 'mayhen_slideshow_photo_img mayhen_slideshow_photo_img--alt' : 'mayhen_slideshow_photo_img';
    return `
        <div class="mayhen_slideshow_photo_box ${extraClass}" data-photo-slot="${slot}" style="--ms-delay:${delay};">
            <img class="${imgCls}" src="${esc(safeImg(src))}" alt="" draggable="false"
                 style="object-position:${fx ?? 50}% ${fy ?? 28}%;"
                 onerror="this.src='${FALLBACK_PHOTO}'">
        </div>
    `;
}

function buildSceneInner(s) {
    const type = s.scene_type || 'intro_split';
    if (String(type).startsWith('dkbd_')) {
        return buildDkbdSceneInner(s);
    }
    if (String(type).startsWith('sg_')) {
        return buildSageSceneInner(s);
    }
    const p1 = s.photo_url;
    const p2 = s.photo_url_2 || s.photo_url;
    const p3 = s.photo_url_3 || s.photo_url_2 || s.photo_url;
    const p4 = s.photo_url_4 || s.photo_url_3 || s.photo_url;

    const fx1 = s.photo_focus_x ?? 50;
    const fy1 = s.photo_focus_y ?? 28;
    const fx2 = s.photo2_focus_x ?? 50;
    const fy2 = s.photo2_focus_y ?? 28;
    const fx3 = s.photo3_focus_x ?? 50;
    const fy3 = s.photo3_focus_y ?? 28;
    const fx4 = s.photo4_focus_x ?? 50;
    const fy4 = s.photo4_focus_y ?? 28;

    if (type === 'intro_split') {
        return `
            <div class="ms_s01">
                <div class="ms_s01_left">
                    <div class="mayhen_slideshow_rose mayhen_slideshow_rose--tl">${SVG_ROSE}</div>
                    <div class="mayhen_slideshow_rose mayhen_slideshow_rose--br">${SVG_ROSE}</div>
                    <p class="ms_s01_eyebrow mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="--ms-delay:0.8s;">${esc(s.eyebrow)}</p>
                    <div class="ms_s01_songhy mayhen_slideshow_fade_up" style="--ms-delay:1.0s;">${SVG_SONG_HY}</div>
                    <h1 class="ms_s01_names mayhen_slideshow_fade_up" style="--ms-delay:1.25s;"><span data-edit-field="title">${esc(s.title)}</span><br><span data-edit-field="subtitle">${esc(s.subtitle)}</span></h1>
                    <div class="ms_s01_date_pill mayhen_slideshow_fade_up" data-edit-field="date_text" style="--ms-delay:1.6s;">${esc(s.date_text)}</div>
                </div>
                <div class="ms_s01_right">
                    ${photoBox(p1, 1, fx1, fy1, '', '0.3s')}
                </div>
            </div>
        `;
    }

    if (type === 'greeting_left_photo' || type === 'home_left_photo' || type === 'gratitude_left_framed') {
        const wide = type === 'home_left_photo' ? 'ms_split_lr--wide_left' : '';
        const framed = type === 'gratitude_left_framed' ? '<div class="ms_framed_inset"></div>' : '';
        return `
            <div class="ms_split_lr ${wide}">
                <div class="ms_split_photo">
                    ${photoBox(p1, 1, fx1, fy1, 'mayhen_slideshow_photo_reveal', '0.15s', type === 'home_left_photo')}
                    ${framed}
                </div>
                <div class="ms_split_panel">
                    <div class="mayhen_slideshow_rose mayhen_slideshow_rose--tr">${SVG_ROSE}</div>
                    <div class="mayhen_slideshow_rose mayhen_slideshow_rose--bl">${SVG_ROSE}</div>
                    <h2 class="mayhen_slideshow_script mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:0.65s;">${esc(s.title)}</h2>
                    <p class="mayhen_slideshow_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.4s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    if (type === 'story_right_framed') {
        return `
            <div class="ms_split_rl">
                <div class="ms_split_panel">
                    <div class="mayhen_slideshow_rose mayhen_slideshow_rose--tl">${SVG_ROSE}</div>
                    <div class="mayhen_slideshow_rose mayhen_slideshow_rose--br">${SVG_ROSE}</div>
                    <h2 class="mayhen_slideshow_script mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:0.6s;">${esc(s.title)}</h2>
                    <p class="mayhen_slideshow_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.35s;">${esc(s.body)}</p>
                </div>
                <div class="ms_split_photo">
                    ${photoBox(p1, 1, fx1, fy1, 'mayhen_slideshow_photo_reveal', '0.2s', true)}
                    <div class="ms_framed_inset"></div>
                </div>
            </div>
        `;
    }

    if (type === 'promise_fullbleed') {
        return `
            <div class="ms_s05">
                ${photoBox(p1, 1, fx1, fy1, 'mayhen_slideshow_photo_reveal', '0.15s')}
                <div class="ms_s05_card mayhen_slideshow_fade_up" style="--ms-delay:0.65s;">
                    <h2 class="mayhen_slideshow_script mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:1.0s;">${esc(s.title)}</h2>
                    <p class="mayhen_slideshow_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.65s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    if (type === 'memories_duo_box') {
        return `
            <div class="ms_s06">
                <div class="ms_s06_left">
                    <div class="mayhen_slideshow_rose mayhen_slideshow_rose--tl">${SVG_ROSE}</div>
                    <div class="mayhen_slideshow_rose mayhen_slideshow_rose--br">${SVG_ROSE}</div>
                    <div class="ms_s06_top_box">
                        ${photoBox(p2, 2, fx2, fy2, 'mayhen_slideshow_photo_reveal', '0.75s', true)}
                    </div>
                    <div class="ms_s06_bottom_box">
                        <h2 class="mayhen_slideshow_script mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:1.25s;">${esc(s.title)}</h2>
                    </div>
                </div>
                <div class="ms_split_photo">
                    ${photoBox(p1, 1, fx1, fy1, 'mayhen_slideshow_photo_reveal', '0.2s')}
                </div>
            </div>
        `;
    }

    if (type === 'vinyl_record') {
        const waveBars = [45, 85, 62, 100, 48, 76, 92, 54, 88, 66, 96, 50, 74, 84, 58, 90, 46, 72]
            .map((h, i) => `<span style="height:${(h / 100) * 2.4}cqw; animation-delay:${(i * 0.08).toFixed(2)}s;"></span>`)
            .join('');
        const vinylText = esc(s.eyebrow || 'NGÀY CHUNG ĐÔI • THƯƠNG NHAU TRỌN ĐỜI');
        return `
            <div class="ms_s07">
                <div class="mayhen_slideshow_rose mayhen_slideshow_rose--tl">${SVG_ROSE}</div>
                <div class="mayhen_slideshow_rose mayhen_slideshow_rose--bl">${SVG_ROSE}</div>
                <div class="ms_s07_left">
                    <h2 class="mayhen_slideshow_script mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:0.65s;">${esc(s.title)}</h2>
                    <div class="ms_s07_wave mayhen_slideshow_fade_up" style="--ms-delay:1.1s;" aria-hidden="true">${waveBars}</div>
                </div>
                <div class="ms_s07_stage">
                    <div class="ms_s07_vinyl" data-edit-field="eyebrow" aria-hidden="true">
                        <svg class="ms_s07_vinyl_svg" viewBox="0 0 200 200">
                            <defs>
                                <path id="msVinylArc" d="M 100,100 m -66,0 a 66,66 0 1,1 132,0 a 66,66 0 1,1 -132,0"/>
                            </defs>
                            <circle cx="100" cy="100" r="88" fill="none" stroke="rgba(215,194,141,0.16)" stroke-width="0.8"/>
                            <circle cx="100" cy="100" r="52" fill="none" stroke="rgba(215,194,141,0.14)" stroke-width="0.8"/>
                            <text fill="#D7C28D" font-size="8.5" letter-spacing="4.2" opacity="0.82">
                                <textPath href="#msVinylArc" startOffset="6%">${vinylText}</textPath>
                            </text>
                        </svg>
                    </div>
                    ${photoBox(p1, 1, fx1, fy1, 'ms_s07_cover mayhen_slideshow_photo_reveal', '0.2s')}
                </div>
            </div>
        `;
    }

    if (type === 'duo_rings_asymmetric') {
        return `
            <div class="ms_s09">
                <div class="ms_s09_left">
                    ${photoBox(p1, 1, fx1, fy1, 'ms_s09_top_photo mayhen_slideshow_photo_reveal', '0.25s')}
                    <div class="ms_s09_caption">
                        <h2 class="mayhen_slideshow_script mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:1.1s;">${esc(s.title)}</h2>
                        <div class="ms_s09_rings mayhen_slideshow_fade_up" style="--ms-delay:1.6s;">${SVG_RINGS}</div>
                    </div>
                </div>
                ${photoBox(p2, 2, fx2, fy2, 'ms_s09_right_photo mayhen_slideshow_photo_reveal', '0.55s', true)}
            </div>
        `;
    }

    if (type === 'triptych_row') {
        return `
            <div class="ms_s10">
                <h2 class="mayhen_slideshow_script mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:0.85s;">${esc(s.title)}</h2>
                <div class="ms_s10_grid">
                    ${photoBox(p1, 1, fx1, fy1, 'mayhen_slideshow_photo_reveal', '0.75s')}
                    ${photoBox(p2, 2, fx2, fy2, 'mayhen_slideshow_photo_reveal', '0.2s', true)}
                    ${photoBox(p3, 3, fx3, fy3, 'mayhen_slideshow_photo_reveal', '1.25s')}
                </div>
            </div>
        `;
    }

    if (type === 'staggered_triptych') {
        return `
            <div class="ms_s11">
                <div class="ms_s11_col ms_s11_col--left">
                    ${photoBox(p1, 1, fx1, fy1, 'mayhen_slideshow_photo_reveal', '0.7s')}
                    <div class="ms_s11_label">
                        <h2 class="mayhen_slideshow_script mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:1.35s;">${esc(s.title)}</h2>
                    </div>
                </div>
                <div class="ms_s11_col ms_s11_col--center">
                    ${photoBox(p2, 2, fx2, fy2, 'mayhen_slideshow_photo_reveal', '0.2s', true)}
                </div>
                <div class="ms_s11_col ms_s11_col--right">
                    <div class="ms_s11_label">
                        <h2 class="mayhen_slideshow_script mayhen_slideshow_ink" data-edit-field="subtitle" style="--ms-delay:1.75s;">${esc(s.subtitle)}</h2>
                    </div>
                    ${photoBox(p3, 3, fx3, fy3, 'mayhen_slideshow_photo_reveal', '1.15s')}
                </div>
            </div>
        `;
    }

    if (type === 'editorial_duotone') {
        return `
            <div class="ms_s12">
                ${photoBox(p1, 1, fx1, fy1, 'mayhen_slideshow_photo_reveal', '0.2s')}
                <div class="ms_s12_right">
                    <div class="ms_s12_white_top" style="color:#466248;">${SVG_HEART_BADGE}</div>
                    ${photoBox(p2, 2, fx2, fy2, 'ms_s12_float_photo mayhen_slideshow_photo_reveal', '0.55s', true)}
                    <div class="ms_s12_sage_bottom">
                        <p class="mayhen_slideshow_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.35s;">${esc(s.body)}</p>
                    </div>
                </div>
            </div>
        `;
    }

    if (type === 'magazine_white_card') {
        return `
            <div class="ms_s13">
                <div class="ms_s13_header">
                    <span>${SVG_HEART_BADGE}</span>
                    <span><span data-edit-field="eyebrow">${esc(s.eyebrow || 'Wedding')}</span>${s.date_text ? ' &nbsp;&nbsp;&bull;&nbsp;&nbsp; ' : ''}<span data-edit-field="date_text">${esc(s.date_text)}</span></span>
                </div>
                <div class="ms_s13_card mayhen_slideshow_fade_up" style="--ms-delay:0.25s;">
                    <div class="ms_s13_photos">
                        ${photoBox(p1, 1, fx1, fy1, 'mayhen_slideshow_photo_reveal', '0.45s')}
                        ${photoBox(p2, 2, fx2, fy2, 'mayhen_slideshow_photo_reveal', '0.8s', true)}
                        ${photoBox(p3, 3, fx3, fy3, 'mayhen_slideshow_photo_reveal', '1.15s')}
                    </div>
                    <p class="ms_s13_caption mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.55s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    if (type === 'thanks_collage_4') {
        return `
            <div class="ms_s14">
                <div class="mayhen_slideshow_rose mayhen_slideshow_rose--tl">${SVG_ROSE}</div>
                <div class="mayhen_slideshow_rose mayhen_slideshow_rose--bl">${SVG_ROSE}</div>
                <div class="ms_s14_left">
                    <h2 class="mayhen_slideshow_script mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:0.65s;">${esc(s.title)}</h2>
                    <p class="mayhen_slideshow_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.35s;">${esc(s.body)}</p>
                </div>
                <div class="ms_s14_mosaic">
                    ${photoBox(p1, 1, fx1, fy1, 'mayhen_slideshow_photo_reveal', '0.25s')}
                    ${photoBox(p2, 2, fx2, fy2, 'mayhen_slideshow_photo_reveal', '0.55s', true)}
                    ${photoBox(p3, 3, fx3, fy3, 'mayhen_slideshow_photo_reveal', '0.85s', true)}
                    ${photoBox(p4, 4, fx4, fy4, 'mayhen_slideshow_photo_reveal', '1.15s')}
                </div>
            </div>
        `;
    }

    // finale_crest (Scene 15)
    return `
        <div class="ms_s15">
            <div class="mayhen_slideshow_rose mayhen_slideshow_rose--tl">${SVG_ROSE}</div>
            <div class="mayhen_slideshow_rose mayhen_slideshow_rose--bl">${SVG_ROSE}</div>
            <div class="ms_s15_frame"></div>
            <div class="ms_s15_watermark">${SVG_SONG_HY}</div>
            <div class="ms_s15_left">
                <h2 class="mayhen_slideshow_script ms_s15_line1 mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:0.6s;">${esc(s.title)}</h2>
                <h2 class="mayhen_slideshow_script ms_s15_line2 mayhen_slideshow_ink" data-edit-field="subtitle" style="--ms-delay:1.35s;">${esc(s.subtitle)}</h2>
                <p class="ms_s15_couple mayhen_slideshow_fade_up" style="--ms-delay:2.0s;"><span data-edit-field="body">${esc(s.body)}</span>${s.date_text ? ' &nbsp;&bull;&nbsp; ' : ''}<span data-edit-field="date_text">${esc(s.date_text)}</span></p>
            </div>
            ${photoBox(p1, 1, fx1, fy1, 'ms_s15_portrait mayhen_slideshow_photo_reveal', '0.3s')}
        </div>
    `;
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
        this.onSlideChange = typeof options.onSlideChange === 'function' ? options.onSlideChange : null;

        this.state = {
            loopMode: options.loopMode !== false,
            defaultDurationMs: Number(options.defaultDurationMs) || DEFAULT_SLIDE_MS,
            musicUrl: options.musicUrl || '',
            musicVolume: Number.isFinite(Number(options.musicVolume)) ? Number(options.musicVolume) : 75,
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

        this.stageEl.classList.toggle('is-interactive', this.interactive);
        this.preloadAllImages();
        this.bindControls();
        this.renderSlides();
        this.goTo(0, false);
        this.initSubtleDust();

        if (!this.embedded) {
            this.initAudio();
            this.initHudAutoHide();
            this.bindKeyboard();
        }

        this.startLoop();
    }

    preloadAllImages() {
        const seen = new Set();
        for (const s of this.state.slides) {
            [s?.photo_url, s?.photo_url_2, s?.photo_url_3, s?.photo_url_4, s?.photo_url_5, s?.photo_url_6].forEach((u) => {
                const clean = safeImg(u);
                if (!seen.has(clean)) {
                    seen.add(clean);
                    const img = new Image();
                    img.src = clean;
                }
            });
        }
    }

    /** Tổng thời lượng một lượt chiếu (ms) của các cảnh đang bật. */
    getTotalDurationMs() {
        return this.getActiveSlides().reduce(
            (sum, s) => sum + Math.max(MIN_SLIDE_MS, Number(s?.duration_ms) || this.state.defaultDurationMs),
            0,
        );
    }

    getActiveSlides() {
        const enabled = this.state.slides.filter((s) => s && s.enabled !== false);
        return enabled.length > 0 ? enabled : this.state.slides;
    }

    setInteractive(flag) {
        this.interactive = Boolean(flag);
        this.stageEl.classList.toggle('is-interactive', this.interactive);
    }

    updateConfig(nextConfig = {}, preserveIndex = true) {
        Object.assign(this.state, nextConfig);
        this.preloadAllImages();
        this.renderSlides();
        const active = this.getActiveSlides();
        const targetIdx = preserveIndex ? Math.min(this.currentIndex, Math.max(0, active.length - 1)) : 0;
        this.goTo(targetIdx, false);
        this.initSubtleDust();
    }

    renderSlides() {
        if (!this.slidesHost) return;
        const slides = this.getActiveSlides();
        const staticCls = this.interactive ? 'is-static' : '';
        const transitions = ['bloom', 'wipe', 'zoom', 'curtain', 'pan'];
        this.slidesHost.innerHTML = slides.map((s, idx) => {
            const durSec = `${Math.max(MIN_SLIDE_MS, Number(s.duration_ms) || this.state.defaultDurationMs) / 1000}s`;
            const trans = idx === 0 ? 'bloom' : transitions[idx % transitions.length];
            return `
                <section class="mayhen_slideshow_scene ${staticCls}"
                         data-slide-index="${idx}"
                         data-scene-type="${esc(s.scene_type || 'intro_split')}"
                         data-transition="${trans}"
                         style="--ms-dur:${durSec};">
                    ${buildSceneInner(s)}
                    ${SCENE_FX_HTML}
                </section>
            `;
        }).join('');
    }

    goTo(index, notify = true) {
        const slides = this.getActiveSlides();
        if (slides.length === 0 || !this.slidesHost) return;

        const safeIdx = ((index % slides.length) + slides.length) % slides.length;
        const nodes = this.slidesHost.querySelectorAll('.mayhen_slideshow_scene');

        nodes.forEach((node, i) => {
            if (i === this.currentIndex && i !== safeIdx) {
                node.classList.remove('is-active');
                node.classList.add('is-leaving');
                setTimeout(() => node.classList.remove('is-leaving', 'is-outro'), 1200);
            } else if (i !== safeIdx) {
                node.classList.remove('is-active', 'is-leaving', 'is-outro');
            }
        });

        const nextNode = nodes[safeIdx];
        if (nextNode) {
            if (!this.interactive) {
                // Force clean animation replay on every loop
                nextNode.classList.remove('is-active', 'is-leaving', 'is-outro');
                void nextNode.offsetWidth;
            }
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
            this.onEnded?.();
            return;
        }
        this.goTo(this.currentIndex + 1);
    }

    prev() {
        this.goTo(this.currentIndex - 1);
    }

    restart() {
        this.goTo(0);
        if (this.audioEl && this.state.musicUrl) {
            this.audioEl.currentTime = 0;
        }
        if (!this.interactive) {
            this.play();
        }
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
        if (this.isPlaying) this.pause();
        else this.play();
    }

    updatePlayButton() {
        if (!this.playBtn) return;
        this.playBtn.setAttribute('aria-label', this.isPlaying ? 'Tạm dừng' : 'Phát tiếp');
        this.playBtn.innerHTML = this.isPlaying
            ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>'
            : '<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>';
    }

    startLoop() {
        if (this.rafId) cancelAnimationFrame(this.rafId);
        const tick = (now) => {
            const slides = this.getActiveSlides();
            const current = slides[this.currentIndex];
            const duration = Math.max(MIN_SLIDE_MS, Number(current?.duration_ms) || this.state.defaultDurationMs);

            if (this.isPlaying && slides.length > 0) {
                const elapsed = now - this.slideStartTs;
                const pct = Math.min(100, (elapsed / duration) * 100);
                if (this.progressFill) this.progressFill.style.width = `${pct}%`;
                if (!this.interactive && elapsed >= duration - OUTRO_MS) {
                    this.slidesHost?.children[this.currentIndex]?.classList.add('is-outro');
                }
                if (elapsed >= duration) this.next();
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
        this.controlsRoot.querySelector('[data-ms-action="restart"]')?.addEventListener('click', () => this.restart());
        this.controlsRoot.querySelector('[data-ms-action="fullscreen"]')?.addEventListener('click', () => this.toggleFullscreen());
        this.controlsRoot.querySelector('[data-ms-action="exit-theater"]')?.addEventListener('click', () => this.exitFullscreen());
        this.muteBtn?.addEventListener('click', () => this.toggleMute());
        this.audioPrompt?.addEventListener('click', () => this.tryStartAudio(true));

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isTheaterOpen) {
                this.exitFullscreen();
            }
        });
        document.addEventListener('fullscreenchange', () => {
            if (!document.fullscreenElement && this.isTheaterOpen && window.innerWidth > 1024) {
                this.exitFullscreen();
            }
            this.initSubtleDust();
        });
    }

    toggleFullscreen() {
        const frame = this.controlsRoot.querySelector('[data-ms-stage-frame]') || this.stageEl.closest('[data-ms-stage-frame]');
        const isMobile = window.innerWidth <= 1024 || window.matchMedia('(pointer: coarse)').matches;

        if (this.embedded && frame) {
            if (this.isTheaterOpen || document.fullscreenElement) {
                this.exitFullscreen();
            } else {
                this.isTheaterOpen = true;
                frame.classList.add('is-theater-open');
                // Trên mobile: giữ khung 16:9 chuẩn + nút "✕ Thoát" dễ bấm, KHÔNG ép fullscreen dọc làm méo tỷ lệ
                if (!isMobile && frame.requestFullscreen) {
                    frame.requestFullscreen().catch(() => {});
                }
                requestAnimationFrame(() => this.initSubtleDust());
            }
            return;
        }

        if (isMobile) {
            return;
        }
        if (!document.fullscreenElement) document.documentElement.requestFullscreen?.().catch(() => {});
        else document.exitFullscreen?.().catch(() => {});
    }

    exitFullscreen() {
        const frame = this.controlsRoot.querySelector('[data-ms-stage-frame]') || this.stageEl.closest('[data-ms-stage-frame]');
        this.isTheaterOpen = false;
        frame?.classList.remove('is-theater-open');
        if (document.fullscreenElement) {
            document.exitFullscreen?.().catch(() => {});
        }
        requestAnimationFrame(() => this.initSubtleDust());
    }

    initAudio() {
        if (!this.audioEl || !this.state.musicUrl) {
            this.audioPrompt?.classList.add('is-hidden');
            return;
        }
        this.audioEl.src = this.state.musicUrl;
        this.audioEl.loop = true;
        this.audioEl.volume = Math.max(0, Math.min(1, (this.state.musicVolume ?? 75) / 100));
        this.tryStartAudio(false);
    }

    tryStartAudio(userInitiated) {
        if (!this.audioEl || !this.state.musicUrl) return;
        this.audioEl.play().then(() => {
            this.audioPrompt?.classList.add('is-hidden');
            this.updateMuteButton();
        }).catch(() => {
            if (!userInitiated) this.audioPrompt?.classList.remove('is-hidden');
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
            ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>'
            : '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>';
    }

    initHudAutoHide() {
        const showHud = () => {
            this.stageEl.classList.remove('is-hud-hidden');
            clearTimeout(this.hudTimer);
            this.hudTimer = setTimeout(() => {
                if (this.isPlaying) this.stageEl.classList.add('is-hud-hidden');
            }, 3000);
        };
        ['mousemove', 'touchstart', 'keydown'].forEach((evt) => {
            window.addEventListener(evt, showHud, { passive: true });
        });
        showHud();
    }

    bindKeyboard() {
        window.addEventListener('keydown', (e) => {
            if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
            if (e.code === 'Space') { e.preventDefault(); this.togglePlay(); }
            else if (e.code === 'ArrowRight') this.next();
            else if (e.code === 'ArrowLeft') this.prev();
            else if (e.key === 'r' || e.key === 'R') this.restart();
            else if (e.key === 'f' || e.key === 'F') this.toggleFullscreen();
            else if (e.key === 'm' || e.key === 'M') this.toggleMute();
        });
    }

    initSubtleDust() {
        if (!this.canvas) return;
        if (this.particleRafId) cancelAnimationFrame(this.particleRafId);

        const ctx = this.canvas.getContext('2d');
        if (!ctx) return;

        const rect = this.stageEl.getBoundingClientRect();
        this.canvas.width = Math.max(480, Math.round(rect.width));
        this.canvas.height = Math.max(270, Math.round(rect.height));

        if (this.state.themeConfig?.particle_style === 'none') {
            ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
            return;
        }

        // Detect active template atmosphere from first slide's scene_type
        const firstType = String(this.state.slides?.[0]?.scene_type || '');
        const mode = firstType.startsWith('dkbd_')
            ? 'petals_burgundy'
            : (firstType.startsWith('sg_') ? 'blossoms_sage' : 'gold_celebration');

        const w0 = this.canvas.width;
        const h0 = this.canvas.height;

        // 1) Soft Cinematic Bokeh Orbs (warm depth)
        const bokehOrbs = Array.from({ length: 14 }, () => ({
            kind: 'bokeh',
            x: Math.random() * w0,
            y: Math.random() * h0,
            r: (w0 / 90) * (0.7 + Math.random() * 1.45),
            vx: (Math.random() - 0.5) * 0.28,
            vy: -(0.12 + Math.random() * 0.25),
            alpha: 0.06 + Math.random() * 0.11,
            phase: Math.random() * Math.PI * 2,
            color: mode === 'petals_burgundy'
                ? (Math.random() > 0.5 ? '255, 220, 175' : '250, 200, 195')
                : (mode === 'blossoms_sage' ? '250, 245, 228' : '236, 208, 138'),
        }));

        // 2) Twinkling 4-Point Starlight Sparkles (lively celebration glints)
        const sparkles = Array.from({ length: 22 }, () => ({
            kind: 'sparkle',
            x: Math.random() * w0,
            y: Math.random() * h0,
            r: 2.2 + Math.random() * 4.2,
            vx: (Math.random() - 0.5) * 0.22,
            vy: -(0.18 + Math.random() * 0.35),
            alpha: 0.3 + Math.random() * 0.5,
            phase: Math.random() * Math.PI * 2,
            speed: 0.03 + Math.random() * 0.045,
            color: mode === 'blossoms_sage' ? '255, 252, 232' : '255, 238, 180',
        }));

        // 3) Gently Tumbling Wedding Petals (Rose / Ivory Blossom / Gold Leaf)
        const petalColors = mode === 'petals_burgundy'
            ? ['rgba(244, 192, 186, 0.72)', 'rgba(218, 118, 122, 0.62)', 'rgba(255, 232, 186, 0.66)']
            : (mode === 'blossoms_sage'
                ? ['rgba(255, 252, 242, 0.74)', 'rgba(225, 234, 218, 0.68)', 'rgba(246, 234, 204, 0.65)']
                : ['rgba(235, 210, 148, 0.68)', 'rgba(255, 244, 214, 0.64)', 'rgba(215, 194, 141, 0.58)']);

        const petals = Array.from({ length: 18 }, () => ({
            kind: 'petal',
            x: Math.random() * w0,
            y: Math.random() * h0,
            rx: 3.4 + Math.random() * 4.2,
            ry: 1.8 + Math.random() * 2.4,
            vx: 0.25 + Math.random() * 0.45,
            vy: 0.38 + Math.random() * 0.62,
            rot: Math.random() * Math.PI * 2,
            vrot: (Math.random() - 0.5) * 0.035,
            sway: Math.random() * Math.PI * 2,
            fill: petalColors[Math.floor(Math.random() * petalColors.length)],
        }));

        this.particles = [...bokehOrbs, ...sparkles, ...petals];

        const draw = () => {
            const w = this.canvas.width;
            const h = this.canvas.height;
            ctx.clearRect(0, 0, w, h);

            for (const p of this.particles) {
                if (p.kind === 'bokeh') {
                    p.phase += 0.014;
                    p.x += p.vx + Math.sin(p.phase) * 0.18;
                    p.y += p.vy;
                    if (p.y < -p.r * 2) p.y = h + p.r * 2;
                    if (p.x < -p.r * 2) p.x = w + p.r * 2;
                    if (p.x > w + p.r * 2) p.x = -p.r * 2;
                    const a = p.alpha * (0.65 + 0.35 * Math.sin(p.phase));
                    const grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r);
                    grad.addColorStop(0, `rgba(${p.color}, ${a})`);
                    grad.addColorStop(0.55, `rgba(${p.color}, ${a * 0.45})`);
                    grad.addColorStop(1, `rgba(${p.color}, 0)`);
                    ctx.fillStyle = grad;
                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                    ctx.fill();
                } else if (p.kind === 'sparkle') {
                    p.phase += p.speed;
                    p.x += p.vx + Math.sin(p.phase * 0.6) * 0.22;
                    p.y += p.vy;
                    if (p.y < -12) p.y = h + 12;
                    if (p.x < -12) p.x = w + 12;
                    if (p.x > w + 12) p.x = -12;
                    const twinkle = Math.pow(0.5 + 0.5 * Math.sin(p.phase), 2);
                    const a = p.alpha * (0.2 + 0.8 * twinkle);
                    const arm = p.r * (0.65 + 0.55 * twinkle);
                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.fillStyle = `rgba(${p.color}, ${a})`;
                    ctx.beginPath();
                    ctx.moveTo(0, -arm);
                    ctx.quadraticCurveTo(0, 0, arm, 0);
                    ctx.quadraticCurveTo(0, 0, 0, arm);
                    ctx.quadraticCurveTo(0, 0, -arm, 0);
                    ctx.quadraticCurveTo(0, 0, 0, -arm);
                    ctx.fill();
                    ctx.restore();
                } else {
                    p.sway += 0.025;
                    p.rot += p.vrot;
                    p.x += p.vx + Math.sin(p.sway) * 0.55;
                    p.y += p.vy;
                    if (p.y > h + 16) {
                        p.y = -14;
                        p.x = Math.random() * w;
                    }
                    if (p.x > w + 16) p.x = -14;
                    ctx.save();
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.rot);
                    ctx.scale(1, 0.55 + 0.45 * Math.abs(Math.cos(p.sway)));
                    ctx.fillStyle = p.fill;
                    ctx.beginPath();
                    ctx.ellipse(0, 0, p.rx, p.ry, 0, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.restore();
                }
            }
            this.particleRafId = requestAnimationFrame(draw);
        };
        this.particleRafId = requestAnimationFrame(draw);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const bootEl = document.querySelector('[data-ms-public-player]');
    if (!bootEl) return;
    const dataEl = document.getElementById('mayhen_slideshow_payload');
    if (!dataEl) return;
    try {
        const payload = JSON.parse(dataEl.textContent || '{}');
        const player = new WeddingSlideshowPlayer(bootEl, {
            embedded: false,
            interactive: false,
            autoplay: true,
            loopMode: payload.loop_mode,
            defaultDurationMs: payload.slide_duration_ms,
            musicUrl: payload.music_url,
            musicVolume: payload.music_volume,
            themeConfig: payload.theme_config || {},
            slides: payload.slides || [],
        });

        const recordBtn = document.querySelector('[data-ms-action="record"]');
        if (recordBtn) {
            if (!isRecordingSupported()) {
                recordBtn.hidden = true;
            } else {
                const recorder = initSlideshowRecorder({
                    player,
                    stageEl: bootEl,
                    audioEl: player.audioEl,
                    title: document.title.split('|')[0],
                });
                recordBtn.addEventListener('click', () => recorder.open());
                if (new URLSearchParams(window.location.search).get('record') === '1') {
                    player.pause();
                    recorder.open();
                }
            }
        }
    } catch (err) {
        console.error('Slideshow init error:', err);
    }
});

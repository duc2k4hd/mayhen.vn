/**
 * Mây Hẹn — "Đến Khi Bạc Đầu" 24-Scene Cinema Renderer (aXjH6s-9eno)
 * Pure Vanilla ES Module
 */

const FALLBACK_PHOTO = '/assets/client/images/hero-default.webp';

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
    if (/^data:image\/(webp|jpeg|jpg|png);base64,[A-Za-z0-9+/=]+$/.test(clean)) return clean;
    if (clean.startsWith('/') || clean.startsWith('http://') || clean.startsWith('https://')) return clean;
    return FALLBACK_PHOTO;
}

function splitChars(text, baseDelay = 0.4, step = 0.055) {
    return Array.from(String(text ?? '')).map((ch, i) => {
        if (ch === ' ') return '&nbsp;';
        const d = (baseDelay + i * step).toFixed(2);
        return `<span class="dk_char" style="--c-delay:${d}s;">${esc(ch)}</span>`;
    }).join('');
}

const SVG_CORNER = `
<svg viewBox="0 0 80 80" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true">
    <path d="M2 78V12C2 6 6 2 12 2h66"/>
    <path d="M10 64V18c0-4.5 3.5-8 8-8h46" opacity="0.65"/>
    <path d="M10 26c8 0 16-8 16-16M18 18c5 5 11 5 16 0" stroke-width="1.1"/>
</svg>`;

const SVG_SONG_HY_BIG = `
<svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="4.5" stroke-linecap="square" aria-hidden="true">
    <path d="M24 22h28M68 22h28M38 12v34M82 12v34M28 34h20M72 34h20M18 48h84M28 60h20v16H28zM72 60h20v16H72zM18 86h84M38 76v28M82 76v28M28 96h20v12H28zM72 96h20v12H72z"/>
</svg>`;

const SVG_BRANCH = `
<svg viewBox="0 0 160 80" fill="none" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" aria-hidden="true">
    <path d="M8 62c36-18 86-26 144-42"/>
    <path d="M46 46c-4-12 6-22 18-20-2 12-10 20-18 20Z"/>
    <path d="M78 36c6-12 18-16 28-10-8 10-18 14-28 10Z"/>
    <path d="M98 36c10 8 18 18 16 28-12-4-20-14-16-28Z"/>
    <path d="M126 24c6-10 16-12 24-8-6 9-14 12-24 8Z"/>
</svg>`;

const SVG_COUPLE_LINEART = `
<svg viewBox="0 0 140 120" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <circle cx="52" cy="28" r="10"/>
    <path d="M36 106V54c0-9 7-15 16-15s16 6 16 15v52"/>
    <path d="M48 40l4 7 4-7"/>
    <circle cx="88" cy="31" r="9"/>
    <path d="M78 44c4-3 16-3 20 0l14 62H64l14-62Z"/>
    <path d="M84 22c6-4 14-2 17 4"/>
    <path d="M68 62c4 3 10 3 14 0"/>
</svg>`;

const SVG_LEAF_SHADOW = `
<svg viewBox="0 0 240 180" fill="currentColor" aria-hidden="true">
    <path d="M240 0c-40 28-76 58-120 96 28-14 62-22 92-18-34 16-66 36-96 62 32-12 64-16 94-10-42 20-84 36-132 42 40-36 74-78 106-126-34 22-68 48-100 80 18-46 56-94 114-126h42Z"/>
</svg>`;

function pBox(s, slot, extraClass = '', delay = '0.2s', wash = '') {
    const map = {
        1: [s.photo_url, s.photo_focus_x ?? 50, s.photo_focus_y ?? 45],
        2: [s.photo_url_2 || s.photo_url, s.photo2_focus_x ?? 50, s.photo2_focus_y ?? 45],
        3: [s.photo_url_3 || s.photo_url_2 || s.photo_url, s.photo3_focus_x ?? 50, s.photo3_focus_y ?? 45],
        4: [s.photo_url_4 || s.photo_url_3 || s.photo_url, s.photo4_focus_x ?? 50, s.photo4_focus_y ?? 45],
        5: [s.photo_url_5 || s.photo_url_4 || s.photo_url, s.photo5_focus_x ?? 50, s.photo5_focus_y ?? 45],
        6: [s.photo_url_6 || s.photo_url_5 || s.photo_url, s.photo6_focus_x ?? 50, s.photo6_focus_y ?? 45],
    };
    const [src, fx, fy] = map[slot] || map[1];
    const washCls = wash ? `dk_wash_${wash}` : '';
    return `
        <div class="mayhen_slideshow_photo_box ${extraClass} ${washCls}" data-photo-slot="${slot}" style="--ms-delay:${delay};">
            <img class="mayhen_slideshow_photo_img" src="${esc(safeImg(src))}" alt="" draggable="false"
                 style="object-position:${fx}% ${fy}%;" onerror="this.src='${FALLBACK_PHOTO}'">
        </div>
    `;
}

export function buildDkbdSceneInner(s) {
    const t = s.scene_type;

    if (t === 'dkbd_01_happy_wedding') {
        return `
            <div class="dk_scene dk_bg_burgundy dk_s01">
                <div class="dk_corner dk_corner--tl">${SVG_CORNER}</div>
                <div class="dk_corner dk_corner--tr">${SVG_CORNER}</div>
                <div class="dk_corner dk_corner--bl">${SVG_CORNER}</div>
                <div class="dk_corner dk_corner--br">${SVG_CORNER}</div>
                <div class="dk_s01_songhy">${SVG_SONG_HY_BIG}</div>
                <p class="dk_serif dk_s01_heading" data-edit-field="eyebrow">${splitChars(s.eyebrow || 'HAPPY WEDDING', 0.45, 0.06)}</p>
                ${pBox(s, 1, 'dk_s01_portrait mayhen_slideshow_photo_reveal', '0.35s')}
                <h2 class="dk_script dk_s01_name dk_s01_name--left mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:1.1s;">${esc(s.title)}</h2>
                <h2 class="dk_script dk_s01_name dk_s01_name--right mayhen_slideshow_ink" data-edit-field="subtitle" style="--ms-delay:1.35s;">${esc(s.subtitle)}</h2>
            </div>
        `;
    }

    if (t === 'dkbd_02_groom' || t === 'dkbd_03_bride') {
        const isGroom = t === 'dkbd_02_groom';
        const card = `
            <div class="dk_card_zone">
                <div class="dk_notched_card dk_card_inner ${isGroom ? 'dk_card_inner--burgundy' : 'dk_card_inner--blush'} mayhen_slideshow_fade_up" style="--ms-delay:0.3s;">
                    <div class="dk_card_songhy">${SVG_SONG_HY_BIG}</div>
                    <span class="dk_serif dk_card_role" data-edit-field="eyebrow">${esc(s.eyebrow)}</span>
                    <h2 class="dk_script dk_card_name mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:0.85s;">${esc(s.title)}</h2>
                    <p class="dk_serif dk_card_sub mayhen_slideshow_fade_up" data-edit-field="subtitle" style="--ms-delay:1.2s;">${esc(s.subtitle)}</p>
                    <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.5s;">${esc(s.body)}</p>
                    <span class="dk_script dk_card_pill mayhen_slideshow_fade_up" data-edit-field="date_text" style="--ms-delay:1.9s;">${esc(s.date_text)}</span>
                </div>
            </div>
        `;
        const photo = pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.2s', isGroom ? 'blush' : 'burgundy');
        return `
            <div class="dk_scene ${isGroom ? 'dk_bg_blush dk_s02' : 'dk_bg_burgundy dk_s03'}">
                ${isGroom ? photo + card : card + photo}
            </div>
        `;
    }

    if (t === 'dkbd_04_time_stamp') {
        return `
            <div class="dk_scene dk_bg_burgundy dk_s04">
                <div class="dk_s04_left">
                    <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.4cqw; color:var(--dk-gold); --ms-delay:0.65s;">${esc(s.title || 'Thời gian')}</h2>
                    <p class="dk_serif mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="font-size:1.35cqw; letter-spacing:0.2em; text-transform:uppercase; --ms-delay:1.1s;">${esc(s.eyebrow)}</p>
                    <p class="dk_serif mayhen_slideshow_fade_up" data-edit-field="subtitle" style="font-size:2.4cqw; color:var(--dk-gold); letter-spacing:0.1em; --ms-delay:1.35s;">${esc(s.subtitle)}</p>
                    <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.65s;">${esc(s.body)}</p>
                </div>
                <div class="dk_s04_right">
                    <div class="dk_stamp_bg mayhen_slideshow_fade_up" style="--ms-delay:0.2s;"></div>
                    ${pBox(s, 1, 'dk_stamp_photo mayhen_slideshow_photo_reveal', '0.5s')}
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_05_wedding_date') {
        return `
            <div class="dk_scene dk_bg_blush dk_s05">
                ${pBox(s, 1, 'dk_s05_photo mayhen_slideshow_photo_reveal', '0.15s', 'blush')}
                <div class="dk_s05_bottom">
                    <p class="dk_s05_date" data-edit-field="title">${splitChars(s.title || s.date_text, 0.55, 0.06)}</p>
                    <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="max-width:56cqw; --ms-delay:1.2s;">${esc(s.body)}</p>
                    <div class="dk_s05_names mayhen_slideshow_fade_up" style="--ms-delay:1.6s;">
                        <span class="dk_script" data-edit-field="eyebrow">${esc(s.eyebrow)}</span>
                        <span class="dk_script" data-edit-field="subtitle">${esc(s.subtitle)}</span>
                    </div>
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_06_meeting') {
        return `
            <div class="dk_scene dk_bg_burgundy dk_s06">
                <div class="dk_s06_col">
                    <div class="dk_s06_text">
                        <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.2cqw; color:var(--dk-gold); margin-bottom:1.2cqw; --ms-delay:0.75s;">${esc(s.title || 'Gặp gỡ')}</h2>
                        <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.35s;">${esc(s.body)}</p>
                    </div>
                    ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.55s', 'burgundy')}
                </div>
                <div class="dk_s06_vert" data-edit-field="eyebrow">${esc(s.eyebrow || 'Written With Care')}</div>
                <div class="dk_s06_col">
                    ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.2s', 'burgundy')}
                    <div class="dk_s06_pair">
                        ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '0.9s', 'burgundy')}
                        ${pBox(s, 4, 'mayhen_slideshow_photo_reveal', '1.25s', 'burgundy')}
                    </div>
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_07_love_story') {
        return `
            <div class="dk_scene dk_bg_blush dk_s07">
                <div class="dk_s07_photos">
                    ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.2s', 'blush')}
                    <div class="dk_s07_stack">
                        ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.6s', 'blush')}
                        ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '0.95s', 'blush')}
                    </div>
                </div>
                <div class="dk_s07_right">
                    <div style="width:12cqw; color:var(--dk-burgundy); opacity:0.55;">${SVG_BRANCH}</div>
                    <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.2cqw; --ms-delay:0.85s;">${esc(s.title || 'Chuyện tình')}</h2>
                    <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="color:var(--dk-brown); --ms-delay:1.35s;">${esc(s.body)}</p>
                    <div class="dk_s07_rule"></div>
                    <p class="dk_script mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="font-size:1.8cqw; opacity:0.8; --ms-delay:1.7s;">${esc(s.eyebrow || 'A Story Worth Telling')}</p>
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_08_youth') {
        return `
            <div class="dk_scene dk_bg_burgundy dk_s08">
                <div class="dk_s08_left">
                    <div>
                        <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.2cqw; color:var(--dk-gold); margin-bottom:1.4cqw; --ms-delay:0.75s;">${esc(s.title || 'Thanh xuân')}</h2>
                        <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.25s;">${esc(s.body)}</p>
                    </div>
                    <div class="mayhen_slideshow_fade_up" style="width:11cqw; color:var(--dk-gold); opacity:0.65; --ms-delay:1.6s;">${SVG_COUPLE_LINEART}</div>
                </div>
                <div class="dk_s08_right">
                    <div class="dk_s08_mid">
                        ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.65s', 'burgundy')}
                        ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '1.0s', 'burgundy')}
                    </div>
                    <div class="dk_s08_tall">
                        ${pBox(s, 1, 'dk_s08_tall_photo mayhen_slideshow_photo_reveal', '0.25s', 'burgundy')}
                        <p class="dk_script mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="font-size:1.75cqw; color:var(--dk-gold); text-align:right; --ms-delay:1.75s;">${esc(s.eyebrow)}</p>
                    </div>
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_09_family') {
        return `
            <div class="dk_scene dk_bg_blush dk_s09">
                ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.2s', 'blush')}
                <div class="dk_s06_vert" data-edit-field="eyebrow" style="color:var(--dk-burgundy);">${esc(s.eyebrow || 'Filled With Happiness')}</div>
                <div class="dk_s09_right">
                    <div>
                        <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:3.8cqw; color:var(--dk-burgundy); margin-bottom:0.6cqw; --ms-delay:0.75s;">${esc(s.title || 'Gia đình')}</h2>
                        <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.15s;">${esc(s.body)}</p>
                    </div>
                    <div class="dk_notched_card dk_s09_card mayhen_slideshow_fade_up" style="--ms-delay:0.45s;">
                        ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.7s')}
                        ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '0.95s')}
                        ${pBox(s, 4, 'mayhen_slideshow_photo_reveal', '1.2s')}
                        ${pBox(s, 5, 'mayhen_slideshow_photo_reveal', '1.45s')}
                    </div>
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_10_journey') {
        return `
            <div class="dk_scene dk_bg_burgundy dk_s10">
                <div class="dk_s10_top">
                    <div class="mayhen_slideshow_fade_up" style="width:7cqw; color:var(--dk-blush); flex-shrink:0; --ms-delay:0.25s;">${SVG_SONG_HY_BIG}</div>
                    <div style="max-width:48cqw;">
                        <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4cqw; color:var(--dk-gold); margin-bottom:0.7cqw; --ms-delay:0.55s;">${esc(s.title || 'Hành trình')}</h2>
                        <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.0s;">${esc(s.body)}</p>
                    </div>
                    <div class="mayhen_slideshow_fade_up" style="width:16cqw; color:var(--dk-gold); opacity:0.55; margin-left:auto; --ms-delay:0.8s;">${SVG_BRANCH}</div>
                </div>
                <div class="dk_s10_photos">
                    ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.6s', 'burgundy')}
                    ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.95s', 'burgundy')}
                </div>
                <div class="dk_s10_line"></div>
            </div>
        `;
    }

    if (t === 'dkbd_11_beginning') {
        return `
            <div class="dk_scene dk_bg_burgundy dk_s11">
                ${pBox(s, 1, 'dk_s11_bg mayhen_slideshow_photo_reveal', '0.15s')}
                <p class="dk_serif dk_s11_eyebrow mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="--ms-delay:0.45s;">${esc(s.eyebrow)}</p>
                <h2 class="dk_condensed dk_s11_giant dk_slide_down" data-edit-field="title" style="--ms-delay:0.65s;">${esc(s.title || 'KHỞI ĐẦU')}</h2>
                ${pBox(s, 1, 'dk_s11_fg_couple mayhen_slideshow_photo_reveal', '0.35s')}
                <span class="dk_s11_date mayhen_slideshow_fade_up" data-edit-field="date_text" style="--ms-delay:1.3s;">${esc(s.date_text)}</span>
            </div>
        `;
    }

    if (t === 'dkbd_12_together_day') {
        return `
            <div class="dk_scene dk_bg_burgundy dk_s12">
                <div class="dk_s12_left">
                    ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.2s', 'burgundy')}
                    <div style="display:flex; align-items:center;">
                        <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.45s;">${esc(s.body)}</p>
                    </div>
                </div>
                <div class="dk_s12_right">
                    <div style="display:flex; align-items:center;">
                        <h2 class="dk_condensed dk_slide_down" data-edit-field="title" style="font-size:6.8cqw; --ms-delay:0.55s;">${esc(s.title || "NGÀY MÌNH\nCÓ NHAU")}</h2>
                    </div>
                    <div class="dk_s12_pair">
                        ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.85s', 'burgundy')}
                        ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '1.15s', 'burgundy')}
                    </div>
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_13_promise') {
        return `
            <div class="dk_scene dk_bg_paper dk_s13">
                <div class="dk_s13_left">
                    <div style="display:flex; flex-direction:column; justify-content:center; gap:0.8cqw;">
                        <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.2cqw; color:var(--dk-olive); --ms-delay:0.45s;">${esc(s.title || 'Hẹn ước')}</h2>
                        <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.05s;">${esc(s.body)}</p>
                    </div>
                    ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.45s', 'blush')}
                </div>
                <div class="dk_s13_right">
                    ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.8s', 'blush')}
                    ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '1.15s', 'blush')}
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_14_curved_wall') {
        return `
            <div class="dk_scene dk_bg_blush dk_s14">
                <div style="display:flex; align-items:center; justify-content:center;">
                    <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="max-width:68cqw; color:var(--dk-burgundy); --ms-delay:0.35s;">${esc(s.eyebrow)}</p>
                </div>
                <div class="dk_s14_wall">
                    ${pBox(s, 1, 'dk_s14_wall_l mayhen_slideshow_photo_reveal', '0.55s', 'blush')}
                    ${pBox(s, 2, 'dk_s14_wall_c mayhen_slideshow_photo_reveal', '0.3s', 'blush')}
                    ${pBox(s, 3, 'dk_s14_wall_r mayhen_slideshow_photo_reveal', '0.8s', 'blush')}
                </div>
                <div style="display:flex; align-items:center; justify-content:center;">
                    <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="max-width:64cqw; color:var(--dk-brown); --ms-delay:1.35s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_15_couple_day') {
        return `
            <div class="dk_scene dk_bg_burgundy dk_s15">
                ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.15s')}
                <div class="dk_s15_overlay"></div>
                <div class="dk_s15_frame mayhen_slideshow_fade_up" style="--ms-delay:0.45s;"></div>
                <div class="dk_s15_center">
                    <p class="dk_serif mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="font-size:1.3cqw; letter-spacing:0.28em; margin-bottom:1.6cqw; --ms-delay:0.8s;">${esc(s.eyebrow)}</p>
                    <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:7.2cqw; color:var(--dk-white); --ms-delay:1.15s;">${esc(s.title || 'Ngày chung đôi')}</h2>
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_16_three_digits') {
        return `
            <div class="dk_scene dk_bg_white dk_s16">
                <div class="dk_s16_col">
                    ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.35s')}
                    <span class="dk_s16_digit mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="--ms-delay:0.2s;">${esc(s.eyebrow || '29')}</span>
                </div>
                <div class="dk_s16_col">
                    ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.75s')}
                    <span class="dk_s16_digit mayhen_slideshow_fade_up" data-edit-field="title" style="--ms-delay:0.45s;">${esc(s.title || '12')}</span>
                </div>
                <div class="dk_s16_col">
                    ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '1.15s')}
                    <span class="dk_s16_digit mayhen_slideshow_fade_up" data-edit-field="subtitle" style="--ms-delay:0.7s;">${esc(s.subtitle || '26')}</span>
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_17_peace') {
        return `
            <div class="dk_scene dk_bg_paper dk_s17">
                <div class="dk_leaf_shadow">${SVG_LEAF_SHADOW}</div>
                <div class="dk_s17_side">
                    <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.2cqw; color:var(--dk-olive); padding-top:2cqw; --ms-delay:0.6s;">${esc(s.title || 'Bình yên')}</h2>
                    ${pBox(s, 2, 'dk_s17_side_photo mayhen_slideshow_photo_reveal', '0.9s', 'blush')}
                </div>
                ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.25s', 'blush')}
                <div class="dk_s17_side">
                    <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="padding-top:2cqw; color:var(--dk-olive); --ms-delay:1.25s;">${esc(s.body)}</p>
                    ${pBox(s, 3, 'dk_s17_side_photo mayhen_slideshow_photo_reveal', '1.1s', 'blush')}
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_18_sincerity') {
        return `
            <div class="dk_scene dk_bg_paper dk_s18">
                <div class="dk_window_shadow"></div>
                <div class="dk_s18_left">
                    <div style="display:flex; flex-direction:column; justify-content:center; gap:1cqw;">
                        <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.2cqw; color:var(--dk-olive); --ms-delay:0.4s;">${esc(s.title || 'Chân Thành')}</h2>
                        <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.1s;">${esc(s.body)}</p>
                    </div>
                    <div class="dk_s18_pair">
                        ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '1.0s', 'blush')}
                        ${pBox(s, 4, 'mayhen_slideshow_photo_reveal', '1.3s', 'blush')}
                    </div>
                </div>
                <div class="dk_s18_right">
                    ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.35s', 'blush')}
                    ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.7s', 'blush')}
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_19_bond') {
        return `
            <div class="dk_scene dk_bg_paper dk_s19">
                ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.2s', 'blush')}
                <div class="dk_s19_mid">
                    ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.75s', 'blush')}
                    ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '1.1s', 'blush')}
                </div>
                <div class="dk_s19_right">
                    <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.4cqw; color:var(--dk-olive); --ms-delay:0.55s;">${esc(s.title || 'Gắn Kết')}</h2>
                    <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.25s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_20_story_grid') {
        return `
            <div class="dk_scene dk_bg_white dk_s20">
                <div class="dk_s20_row">
                    ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.2s')}
                    ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.45s')}
                    ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '0.7s')}
                </div>
                <div class="dk_s20_band">
                    <span class="dk_s20_year mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="--ms-delay:0.9s;">${esc(s.eyebrow || '2022')}</span>
                    <span class="dk_s20_line"></span>
                    <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4cqw; color:var(--dk-olive); --ms-delay:1.1s;">${esc(s.title || 'Câu chuyện tình yêu')}</h2>
                    <span class="dk_s20_line"></span>
                    <span class="dk_s20_year mayhen_slideshow_fade_up" data-edit-field="subtitle" style="--ms-delay:0.9s;">${esc(s.subtitle || '2026')}</span>
                </div>
                <div class="dk_s20_row">
                    ${pBox(s, 4, 'mayhen_slideshow_photo_reveal', '0.55s')}
                    ${pBox(s, 5, 'mayhen_slideshow_photo_reveal', '0.85s')}
                    ${pBox(s, 6, 'mayhen_slideshow_photo_reveal', '1.15s')}
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_21_forever_begins') {
        return `
            <div class="dk_scene dk_bg_burgundy dk_s21">
                ${pBox(s, 1, 'dk_s21_bg mayhen_slideshow_photo_reveal', '0.15s')}
                ${pBox(s, 2, 'dk_s21_f1 mayhen_slideshow_photo_reveal', '0.55s')}
                ${pBox(s, 3, 'dk_s21_f2 mayhen_slideshow_photo_reveal', '0.95s')}
                <h2 class="dk_script dk_s21_title mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:1.35s;">${esc(s.title || 'And So, Our Forever Begins')}</h2>
            </div>
        `;
    }

    if (t === 'dkbd_22_love_laughter') {
        return `
            <div class="dk_scene dk_bg_white dk_s22">
                <div class="dk_s22_main">
                    ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.2s')}
                    <h2 class="dk_script dk_s22_caption mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:1.1s;">${esc(s.title || 'Love, laughter, happily ever after')}</h2>
                </div>
                <div class="dk_s22_col">
                    ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.55s')}
                    ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '0.85s')}
                    ${pBox(s, 4, 'mayhen_slideshow_photo_reveal', '1.15s')}
                </div>
            </div>
        `;
    }

    if (t === 'dkbd_23_filmstrip') {
        return `
            <div class="dk_scene dk_bg_blush dk_s23">
                <div style="display:flex; align-items:center; justify-content:center;">
                    <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.2cqw; color:var(--dk-burgundy); --ms-delay:0.45s;">${esc(s.title || 'Những Ngày Có Nhau')}</h2>
                </div>
                <div class="dk_s23_strip mayhen_slideshow_fade_up" style="--ms-delay:0.25s;">
                    ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.45s')}
                    ${pBox(s, 2, 'mayhen_slideshow_photo_reveal', '0.65s')}
                    ${pBox(s, 3, 'mayhen_slideshow_photo_reveal', '0.85s')}
                    ${pBox(s, 4, 'mayhen_slideshow_photo_reveal', '1.05s')}
                    ${pBox(s, 5, 'mayhen_slideshow_photo_reveal', '1.25s')}
                </div>
                <div style="display:flex; align-items:center; justify-content:center;">
                    <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="color:var(--dk-burgundy); --ms-delay:1.35s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    // dkbd_24_thank_you
    return `
        <div class="dk_scene dk_bg_burgundy dk_s24">
            ${pBox(s, 1, 'mayhen_slideshow_photo_reveal', '0.15s')}
            <div class="dk_s24_grad"></div>
            <div class="dk_s24_content">
                <h2 class="dk_script mayhen_slideshow_ink" data-edit-field="title" style="font-size:5.2cqw; color:var(--dk-white); margin-bottom:1.2cqw; --ms-delay:0.8s;">${esc(s.title || 'Xin Cảm Ơn')}</h2>
                <p class="dk_copy mayhen_slideshow_fade_up" data-edit-field="body" style="color:var(--dk-blush); --ms-delay:1.4s;">${esc(s.body)}</p>
            </div>
        </div>
    `;
}

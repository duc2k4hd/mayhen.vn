/**
 * Mây Hẹn — "Xanh Rừng • Định Mệnh" 16-Scene Sage Green Wedding Editorial Renderer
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

const SVG_SONG_HY_ROUND = `
<svg viewBox="0 0 180 180" fill="none" stroke="currentColor" stroke-width="5.5" stroke-linecap="square" aria-hidden="true">
    <circle cx="90" cy="90" r="82" stroke-width="5"/>
    <path d="M44 50h36M100 50h36M62 34v50M118 34v50M50 67h24M106 67h24M36 86h108M50 102h24v20H50zM106 102h24v20h-24zM36 135h108M62 122v24M118 122v24"/>
</svg>`;

const SVG_PEONY_BG = `
<svg viewBox="0 0 1200 600" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
    <path d="M880 120c32-44 96-36 112 16 14 48-28 96-80 86-56-10-86-72-56-124 34-58 118-68 170-20"/>
    <path d="M980 220c44 24 88 64 128 120M1020 260c30-26 74-30 106-12-18 30-56 44-106 12Z"/>
    <path d="M620 460c28-36 82-28 96 14 12 40-24 82-68 74-48-8-72-62-46-106"/>
    <path d="M520 110c-28 24-48 56-56 94 34-8 66-28 84-58"/>
</svg>`;

const SVG_DOVES = `
<svg viewBox="0 0 180 100" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="M74 58c-12-18-32-28-54-22 10 14 16 24 12 38 14-2 26-8 34-16 8 6 16 8 22 4-2-6-6-10-14-4Z"/>
    <path d="M36 38c-8-14-4-26 8-30 8 10 16 20 22 30"/>
    <path d="M106 58c12-18 32-28 54-22-10 14-16 24-12 38-14-2-26-8-34-16-8 6-16 8-22 4 2-6 6-10 14-4Z"/>
    <path d="M144 38c8-14 4-26-8-30-8 10-16 20-22 30"/>
    <path d="M90 36c-3-5-10-4-10 2 0 5 10 11 10 11s10-6 10-11c0-6-7-7-10-2Z" fill="currentColor" stroke="none"/>
</svg>`;

const SVG_PAPERCLIP = `
<svg viewBox="0 0 36 72" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true">
    <path d="M12 22v34c0 6.6 5.4 12 12 12s12-5.4 12-12V16C36 8.3 29.7 2 22 2S8 8.3 8 16v36c0 4.4 3.6 8 8 8s8-3.6 8-8V20"/>
</svg>`;

function sgPhoto(s, slot, extraClass = '', delay = '0.25s', wash = '') {
    const map = {
        1: [s.photo_url, s.photo_focus_x ?? 50, s.photo_focus_y ?? 45],
        2: [s.photo_url_2 || s.photo_url, s.photo2_focus_x ?? 50, s.photo2_focus_y ?? 45],
        3: [s.photo_url_3 || s.photo_url_2 || s.photo_url, s.photo3_focus_x ?? 50, s.photo3_focus_y ?? 45],
        4: [s.photo_url_4 || s.photo_url_3 || s.photo_url, s.photo4_focus_x ?? 50, s.photo4_focus_y ?? 45],
    };
    const [src, fx, fy] = map[slot] || map[1];
    const washCls = wash ? `sg_wash_${wash}` : '';
    return `
        <div class="mayhen_slideshow_photo_box ${extraClass} ${washCls}" data-photo-slot="${slot}" style="--ms-delay:${delay};">
            <img class="mayhen_slideshow_photo_img" src="${esc(safeImg(src))}" alt="" draggable="false"
                 style="object-position:${fx}% ${fy}%;" onerror="this.src='${FALLBACK_PHOTO}'">
        </div>
    `;
}

export function buildSageSceneInner(s) {
    const t = s.scene_type;

    if (t === 'sg_01_song_hy') {
        return `
            <div class="sg_scene sg_bg_ivory">
                <div class="sg_curtain_top"></div>
                <div class="sg_curtain_bot"></div>
                <div class="sg_s01_bar_top"></div>
                <div class="sg_s01_bar_bot"></div>
                <div class="sg_s01_peony">${SVG_PEONY_BG}</div>
                <div class="sg_s01_songhy mayhen_slideshow_fade_up" style="--ms-delay:0.35s;">${SVG_SONG_HY_ROUND}</div>
                ${sgPhoto(s, 1, 'sg_s01_portrait mayhen_slideshow_photo_reveal', '0.35s')}
                <h2 class="sg_hand sg_s01_bride mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:0.65s;">${esc(s.title)}</h2>
                <span class="sg_s01_amp mayhen_slideshow_fade_up" style="--ms-delay:0.9s;">&amp;</span>
                <h2 class="sg_hand sg_s01_groom mayhen_slideshow_ink" data-edit-field="subtitle" style="--ms-delay:1.05s;">${esc(s.subtitle)}</h2>
                <div class="sg_s01_meta mayhen_slideshow_fade_up" style="--ms-delay:1.25s;">
                    <span data-edit-field="eyebrow">${esc(s.eyebrow || 'Ngày chung đôi')}</span>
                    <span data-edit-field="date_text">${esc(s.date_text)}</span>
                </div>
            </div>
        `;
    }

    if (t === 'sg_02_polaroid') {
        return `
            <div class="sg_scene sg_bg_ivory">
                <div class="sg_s02_frame_top"></div>
                <div class="sg_s02_frame_bot"></div>
                ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.2s', 'ivory')}
                <div class="sg_s02_polaroid mayhen_slideshow_photo_reveal" style="--ms-delay:0.95s;">
                    ${sgPhoto(s, 2, 'sg_s02_polaroid_img', '1.2s', 'white')}
                    <div class="sg_s02_polaroid_cap sg_hand mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:1.85s;">${esc(s.title || 'Chúng ta cùng nhau già đi')}</div>
                </div>
            </div>
        `;
    }

    if (t === 'sg_03_full_walk') {
        return `
            <div class="sg_scene sg_bg_ivory">
                ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.15s', 'ivory')}
                <div class="sg_s03_scrim"></div>
                <div class="sg_s03_top">
                    <div class="sg_s03_left_words mayhen_slideshow_fade_up" style="--ms-delay:0.65s;">
                        <span data-edit-field="eyebrow">${esc(s.eyebrow || 'THƯƠNG NHAU')}</span>
                        <span data-edit-field="title">${esc(s.title || 'TRỌN MỘT ĐỜI')}</span>
                    </div>
                    <span class="sg_callig sg_s03_wedding mayhen_slideshow_ink" data-edit-field="subtitle" style="--ms-delay:1.25s;">${esc(s.subtitle || 'Wedding')}</span>
                </div>
            </div>
        `;
    }

    if (t === 'sg_04_split_triptych') {
        return `
            <div class="sg_scene">
                <div class="sg_s04_bg_top"></div>
                <div class="sg_s04_bg_bot"></div>
                <div class="sg_s04_photos">
                    ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.35s', 'green')}
                    ${sgPhoto(s, 2, 'mayhen_slideshow_photo_reveal', '0.95s', 'green')}
                    ${sgPhoto(s, 3, 'mayhen_slideshow_photo_reveal', '1.55s', 'green')}
                </div>
                <h2 class="sg_callig sg_s04_title mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:2.1s;">${esc(s.title || 'Khoảnh khắc của chúng ta')}</h2>
            </div>
        `;
    }

    if (t === 'sg_05_grid_4') {
        return `
            <div class="sg_scene sg_bg_olive_tex sg_s05">
                <div class="sg_s05_grid">
                    ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.35s', 'green')}
                    ${sgPhoto(s, 2, 'mayhen_slideshow_photo_reveal', '0.8s', 'green')}
                    ${sgPhoto(s, 3, 'mayhen_slideshow_photo_reveal', '1.25s', 'green')}
                    ${sgPhoto(s, 4, 'mayhen_slideshow_photo_reveal', '1.7s', 'green')}
                </div>
                <div class="sg_s05_right">
                    <h2 class="sg_callig mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.1cqw; --ms-delay:1.4s;">${esc(s.title || "Những ngày\ncó nhau")}</h2>
                    <p class="sg_sans mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:2.1s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    if (t === 'sg_06_album_date') {
        const parts = String(s.eyebrow || '14|02|26').split('|');
        const d = parts[0] || '14';
        const m = parts[1] || '02';
        const y = parts[2] || '26';
        return `
            <div class="sg_scene sg_bg_olive_tex sg_s06">
                <div class="sg_s06_album mayhen_slideshow_fade_up" style="--ms-delay:0.2s;">
                    <div class="sg_s06_col">
                        ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.55s', 'white')}
                        <span class="sg_s06_digit mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="--ms-delay:1.1s;">${esc(d)}</span>
                    </div>
                    <div class="sg_s06_col">
                        <div class="sg_s06_center_title sg_callig mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:1.45s;">${esc(s.title || "Ngày mình\nthành đôi")}</div>
                        <div style="flex:1; min-height:0; position:relative;">
                            ${sgPhoto(s, 2, 'mayhen_slideshow_photo_reveal', '1.15s', 'white')}
                            <span class="sg_s06_digit mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="--ms-delay:1.5s;">${esc(m)}</span>
                        </div>
                    </div>
                    <div class="sg_s06_col">
                        ${sgPhoto(s, 3, 'mayhen_slideshow_photo_reveal', '0.85s', 'white')}
                        <span class="sg_s06_digit mayhen_slideshow_fade_up" data-edit-field="eyebrow" style="--ms-delay:1.85s;">${esc(y)}</span>
                    </div>
                </div>
            </div>
        `;
    }

    if (t === 'sg_07_destiny') {
        return `
            <div class="sg_scene sg_bg_forest">
                ${sgPhoto(s, 1, 'sg_s07_portrait mayhen_slideshow_photo_reveal', '0.35s', 'green')}
                <div class="sg_s07_right">
                    <h2 class="sg_callig mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.6cqw; --ms-delay:1.1s;">${esc(s.title || "Định mệnh\ncó em")}</h2>
                    <p class="sg_sans mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.85s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    if (t === 'sg_08_future') {
        return `
            <div class="sg_scene sg_s08">
                ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.35s', 'white')}
                <div class="sg_s08_right">
                    <div class="sg_s08_top_w"></div>
                    ${sgPhoto(s, 2, 'sg_s08_square mayhen_slideshow_photo_reveal', '0.95s', 'green')}
                    <div class="sg_s08_bot_g">
                        <p class="sg_serif mayhen_slideshow_fade_up" data-edit-field="body" style="color:var(--sg-soft-white); --ms-delay:1.65s;">${esc(s.body)}</p>
                    </div>
                </div>
            </div>
        `;
    }

    if (t === 'sg_09_bloom_album') {
        return `
            <div class="sg_scene sg_bg_olive_tex sg_s09">
                <div class="sg_s09_card mayhen_slideshow_fade_up" style="--ms-delay:0.2s;">
                    <div class="sg_s09_photos">
                        ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.55s', 'white')}
                        ${sgPhoto(s, 2, 'mayhen_slideshow_photo_reveal', '1.05s', 'white')}
                        ${sgPhoto(s, 3, 'mayhen_slideshow_photo_reveal', '1.55s', 'white')}
                    </div>
                    <p class="sg_s09_cap sg_sans mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:2.1s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    if (t === 'sg_10_our_day') {
        return `
            <div class="sg_scene sg_bg_forest sg_s10">
                <div class="sg_s10_left">
                    <h2 class="sg_callig mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.6cqw; --ms-delay:0.85s;">${esc(s.title || 'Ngày chúng mình')}</h2>
                    <p class="sg_serif mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.6s;">${esc(s.body)}</p>
                </div>
                ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.3s', 'green')}
            </div>
        `;
    }

    if (t === 'sg_11_today_gradient') {
        return `
            <div class="sg_scene sg_s11">
                ${sgPhoto(s, 1, 'sg_s11_couple mayhen_slideshow_photo_reveal', '0.45s', 'ivory')}
                <div class="sg_s11_right">
                    <h2 class="sg_callig mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.4cqw; --ms-delay:1.15s;">${esc(s.title || 'Ngày hôm nay')}</h2>
                    <p class="sg_sans mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.85s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    if (t === 'sg_12_lifetime') {
        return `
            <div class="sg_scene sg_bg_forest sg_s12">
                <div class="sg_s12_top">
                    <h2 class="sg_callig mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.6cqw; --ms-delay:1.05s;">${esc(s.title || 'Một đời bên nhau')}</h2>
                    <p class="sg_sans mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:0.55s;">${esc(s.body)}</p>
                </div>
                <div class="sg_s12_photos">
                    ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.45s', 'green')}
                    ${sgPhoto(s, 2, 'mayhen_slideshow_photo_reveal', '0.95s', 'green')}
                </div>
            </div>
        `;
    }

    if (t === 'sg_13_happy_day') {
        return `
            <div class="sg_scene sg_bg_olive_tex sg_s13">
                <div class="sg_s13_left">
                    <h2 class="sg_callig mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.5cqw; --ms-delay:0.95s;">${esc(s.title || 'Ngày hạnh phúc')}</h2>
                    <p class="sg_sans mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.65s;">${esc(s.body)}</p>
                </div>
                <div class="sg_s13_right">
                    ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.35s', 'green')}
                    ${sgPhoto(s, 2, 'mayhen_slideshow_photo_reveal', '0.8s', 'green')}
                </div>
            </div>
        `;
    }

    if (t === 'sg_14_parents_polaroid') {
        return `
            <div class="sg_scene sg_bg_forest sg_s14">
                <div class="sg_s14_left">
                    <h2 class="sg_callig mayhen_slideshow_ink" data-edit-field="title" style="font-size:4.1cqw; --ms-delay:0.85s;">${esc(s.title || 'Lời cảm ơn ba mẹ')}</h2>
                    <div class="sg_s14_polaroid_stack mayhen_slideshow_photo_reveal" style="--ms-delay:0.55s;">
                        <div class="sg_s14_card_back"></div>
                        <div class="sg_s14_card_front">
                            ${sgPhoto(s, 2, '', '0.7s')}
                        </div>
                        <div class="sg_s14_clip">${SVG_PAPERCLIP}</div>
                    </div>
                    <p class="sg_sans mayhen_slideshow_fade_up" data-edit-field="body" style="font-size:1.12cqw; --ms-delay:1.55s;">${esc(s.body)}</p>
                </div>
                ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.3s', 'green')}
            </div>
        `;
    }

    if (t === 'sg_15_guests_doves') {
        return `
            <div class="sg_scene sg_bg_white sg_s15">
                <div class="sg_s15_doves_box mayhen_slideshow_fade_up" style="--ms-delay:0.25s;">
                    <div class="mayhen_slideshow_fade_up" style="width:12cqw; --ms-delay:0.55s;">${SVG_DOVES}</div>
                </div>
                ${sgPhoto(s, 1, 'sg_s15_left_photo mayhen_slideshow_photo_reveal', '0.75s', 'white')}
                ${sgPhoto(s, 2, 'sg_s15_right_photo mayhen_slideshow_photo_reveal', '0.45s', 'white')}
                <div class="sg_s15_thanks_box mayhen_slideshow_fade_up" style="--ms-delay:1.05s;">
                    <p class="sg_sans mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.55s;">${esc(s.body)}</p>
                </div>
            </div>
        `;
    }

    // sg_16_ending_gradient
    return `
        <div class="sg_scene sg_bg_forest">
            ${sgPhoto(s, 1, 'mayhen_slideshow_photo_reveal', '0.2s', 'white')}
            <div class="sg_s16_grad"></div>
            <div class="sg_s16_right">
                <div class="sg_s16_meta mayhen_slideshow_fade_up" style="--ms-delay:0.35s;">
                    <span data-edit-field="eyebrow">${esc(s.eyebrow || 'Ngày chung đôi')}</span>
                    <span data-edit-field="date_text">${esc(s.date_text)}</span>
                </div>
                <div class="sg_s16_names">
                    <h2 class="sg_hand sg_s16_bride mayhen_slideshow_ink" data-edit-field="title" style="--ms-delay:0.65s;">${esc(s.title)}</h2>
                    <span class="sg_s16_amp mayhen_slideshow_fade_up" style="--ms-delay:0.9s;">&amp;</span>
                    <h2 class="sg_hand sg_s16_groom mayhen_slideshow_ink" data-edit-field="subtitle" style="--ms-delay:1.05s;">${esc(s.subtitle)}</h2>
                </div>
                <p class="sg_s16_thanks mayhen_slideshow_fade_up" data-edit-field="body" style="--ms-delay:1.3s;">${esc(s.body || "Cảm ơn vì đã đến\nbên nhau")}</p>
            </div>
        </div>
    `;
}

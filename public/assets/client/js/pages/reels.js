/**
 * MAYHEN.VN — REELS KHOẢNH KHẮC CƯỚI (/reels)
 * 100% Pure Vanilla ES Module — Zero external JS libraries.
 * Covers: Topbar dropdown & favicon fallback, Vertical Snap-Scroll video autoplay,
 * Photo Carousel swipe/nav, 2s trailing debounce Like/Save + pagehide flush,
 * Dwell View & Share cooldown, Comments drawer, Upload Reel Modal (<60s client+server guard).
 */

const SVG_NS = 'http://www.w3.org/2000/svg';

function csrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function createSvg(width, height, children, extra = {}) {
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('width', String(width));
    svg.setAttribute('height', String(height));
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', extra.fill || 'none');
    svg.setAttribute('stroke', extra.stroke || 'currentColor');
    svg.setAttribute('stroke-width', String(extra.strokeWidth || 2));
    svg.setAttribute('aria-hidden', 'true');
    if (extra.attrs) {
        Object.entries(extra.attrs).forEach(([k, v]) => svg.setAttribute(k, String(v)));
    }
    children.forEach(([tag, attrs]) => {
        const el = document.createElementNS(SVG_NS, tag);
        Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, String(v)));
        svg.appendChild(el);
    });
    return svg;
}

function createEl(tag, className, text) {
    const el = document.createElement(tag);
    if (className) {
        el.className = className;
    }
    if (text !== undefined && text !== null) {
        el.textContent = String(text);
    }
    return el;
}

function formatDuration(sec) {
    const s = Math.max(0, Math.round(Number(sec) || 0));
    const m = Math.floor(s / 60);
    const r = s % 60;
    return `${String(m).padStart(2, '0')}:${String(r).padStart(2, '0')}`;
}

/* ============================================================
   SHARED TOPBAR SHELL (Works on /reels, /reels/cua-toi, /reels/da-luu)
   ============================================================ */
function initSharedTopbar() {
    const favicon = document.querySelector('[data-brand-favicon]');
    if (favicon) {
        favicon.addEventListener('error', () => {
            const mark = favicon.closest('[data-brand-mark]');
            if (!mark) {
                return;
            }
            mark.classList.remove('mayhen_community_brand_mark_img');
            mark.textContent = 'M';
        }, { once: true });
    }

    const userMenu = document.querySelector('[data-user-menu]');
    const userBtn = document.querySelector('[data-action="toggle-user-menu"]');

    function closeUserMenu() {
        if (userMenu) {
            userMenu.hidden = true;
        }
        if (userBtn) {
            userBtn.setAttribute('aria-expanded', 'false');
        }
    }

    document.addEventListener('click', (e) => {
        const toggleBtn = e.target.closest('[data-action="toggle-user-menu"]');
        if (toggleBtn && userMenu) {
            e.preventDefault();
            const willOpen = userMenu.hidden;
            userMenu.hidden = !willOpen;
            toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            return;
        }
        if (userMenu && !userMenu.hidden && !e.target.closest('.mayhen_community_user_menu_wrap')) {
            closeUserMenu();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeUserMenu();
        }
    });
}

/* ============================================================
   REELS FEED APPLICATION
   ============================================================ */
function initReelsApp() {
    const root = document.getElementById('mayhenReelsRoot');
    const cfgEl = document.getElementById('mayhenReelsConfig');
    if (!root || !cfgEl) {
        return;
    }

    let cfg;
    try {
        cfg = JSON.parse(cfgEl.textContent || '{}');
    } catch {
        return;
    }

    const scroller = root.querySelector('[data-reels-scroller]');
    const commentsDrawer = root.querySelector('[data-comments-drawer]');
    const drawerTitle = root.querySelector('[data-drawer-title]');
    const drawerList = root.querySelector('[data-drawer-list]');
    const commentForm = root.querySelector('[data-reel-comment-form]');
    const backdrop = root.querySelector('[data-reel-backdrop]');
    const composer = root.querySelector('[data-reel-composer]');
    const uploadForm = root.querySelector('[data-reel-upload-form]');
    const toastEl = root.querySelector('[data-toast]');

    const state = {
        muted: true,
        activeSlide: null,
        dwellTimer: null,
        viewedUuids: new Set(),
        shareCooldowns: new Map(),
        loadedIds: new Set((cfg.initialIds || []).map((n) => Number(n))),
        hasMore: Boolean(cfg.hasMore),
        loadingMore: false,
        filters: Object.assign({ media_type: '', category: '', province: '', q: '' }, cfg.filters || {}),
        quota: Object.assign({}, cfg.quota || {}),
        openCommentUuid: null,
        pendingLikes: new Map(),
        pendingSaves: new Map(),
        previewObjectUrl: null,
        toastTimer: null,
    };

    const debounceMs = Math.max(500, Number(cfg.debounceMs || 2000));

    /* ---------- Toast Helper ---------- */
    function showToast(msg) {
        if (!toastEl || !msg) {
            return;
        }
        toastEl.textContent = String(msg);
        toastEl.hidden = false;
        clearTimeout(state.toastTimer);
        state.toastTimer = setTimeout(() => {
            toastEl.hidden = true;
        }, 3200);
    }

    /* ---------- HTTP JSON Helper ---------- */
    async function apiJson(url, options = {}) {
        const headers = Object.assign({
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
        }, options.headers || {});

        if (options.json !== undefined) {
            headers['Content-Type'] = 'application/json';
        }

        const res = await fetch(url, {
            method: options.method || 'GET',
            headers,
            body: options.json !== undefined ? JSON.stringify(options.json) : options.body,
            credentials: 'same-origin',
            keepalive: Boolean(options.keepalive),
        });

        let data = {};
        try {
            data = await res.json();
        } catch {
            data = {};
        }

        return { ok: res.ok, status: res.status, data };
    }

    /* ---------- Mute Icon Sync ---------- */
    function renderMuteIcon(btn, muted) {
        if (!btn) {
            return;
        }
        btn.textContent = '';
        if (muted) {
            btn.appendChild(createSvg(17, 17, [
                ['polygon', { points: '11 5 6 9 2 9 2 15 6 15 11 19 11 5' }],
                ['line', { x1: 23, y1: 9, x2: 17, y2: 15 }],
                ['line', { x1: 17, y1: 9, x2: 23, y2: 15 }],
            ]));
        } else {
            btn.appendChild(createSvg(17, 17, [
                ['polygon', { points: '11 5 6 9 2 9 2 15 6 15 11 19 11 5' }],
                ['path', { d: 'M15.54 8.46a5 5 0 0 1 0 7.07' }],
                ['path', { d: 'M19.07 4.93a10 10 0 0 1 0 14.14' }],
            ]));
        }
    }

    function syncMuteAcrossSlides() {
        root.querySelectorAll('[data-reel-video]').forEach((vid) => {
            vid.muted = state.muted;
        });
        root.querySelectorAll('[data-action="toggle-mute"]').forEach((btn) => {
            renderMuteIcon(btn, state.muted);
        });
    }

    /* ---------- Video Binding & Playback ---------- */
    function bindVideoEvents(slide) {
        const video = slide.querySelector('[data-reel-video]');
        const frame = slide.querySelector('[data-reel-frame]');
        const progress = slide.querySelector('[data-reel-progress]');
        if (!video || video.dataset.bound === '1') {
            return;
        }
        video.dataset.bound = '1';
        video.muted = state.muted;

        video.addEventListener('timeupdate', () => {
            if (!progress || !video.duration || !Number.isFinite(video.duration)) {
                return;
            }
            const pct = Math.min(100, Math.max(0, (video.currentTime / video.duration) * 100));
            progress.style.width = `${pct.toFixed(2)}%`;
        });

        video.addEventListener('play', () => {
            if (frame) {
                frame.classList.remove('is-paused');
            }
        });

        video.addEventListener('pause', () => {
            if (frame) {
                frame.classList.add('is-paused');
            }
        });

        video.addEventListener('click', () => {
            if (video.paused) {
                video.play().catch(() => {});
            } else {
                video.pause();
            }
        });
    }

    /* ---------- Photo Carousel Touch Swipe & Step ---------- */
    function stepCarousel(carousel, delta) {
        if (!carousel) {
            return;
        }
        const total = Number(carousel.dataset.slideTotal || 1);
        if (total <= 1) {
            return;
        }
        const cur = Number(carousel.dataset.slideIndex || 0);
        const next = (cur + delta + total) % total;
        carousel.dataset.slideIndex = String(next);

        const track = carousel.querySelector('[data-carousel-track]');
        if (track) {
            track.style.transform = `translateX(-${next * 100}%)`;
        }
        carousel.querySelectorAll('.mayhen_reels_cdot').forEach((dot, idx) => {
            dot.classList.toggle('is-active', idx === next);
        });
        const frame = carousel.closest('[data-reel-frame]');
        const badge = frame ? frame.querySelector('[data-carousel-badge]') : null;
        if (badge) {
            badge.textContent = `${next + 1} / ${total}`;
        }
    }

    function bindCarouselTouch(slide) {
        const carousel = slide.querySelector('[data-reel-carousel]');
        if (!carousel || carousel.dataset.touchBound === '1') {
            return;
        }
        carousel.dataset.touchBound = '1';
        let startX = 0;
        let startY = 0;

        carousel.addEventListener('touchstart', (e) => {
            if (!e.touches || e.touches.length !== 1) {
                return;
            }
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
        }, { passive: true });

        carousel.addEventListener('touchend', (e) => {
            if (!e.changedTouches || e.changedTouches.length !== 1) {
                return;
            }
            const dx = e.changedTouches[0].clientX - startX;
            const dy = e.changedTouches[0].clientY - startY;
            if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.2) {
                stepCarousel(carousel, dx < 0 ? 1 : -1);
            }
        }, { passive: true });
    }

    /* ---------- Active Slide Activation & Dwell View Tracking ---------- */
    function activateSlide(slide) {
        if (!slide || state.activeSlide === slide) {
            return;
        }

        if (state.activeSlide) {
            const prevVideo = state.activeSlide.querySelector('[data-reel-video]');
            if (prevVideo && !prevVideo.paused) {
                prevVideo.pause();
            }
        }

        state.activeSlide = slide;
        clearTimeout(state.dwellTimer);

        const video = slide.querySelector('[data-reel-video]');
        if (video) {
            video.muted = state.muted;
            video.play().catch(() => {
                const frame = slide.querySelector('[data-reel-frame]');
                if (frame) {
                    frame.classList.add('is-paused');
                }
            });
        }

        // Dwell 1.5s before recording 1 view per UUID per session
        const uuid = slide.dataset.reelUuid;
        if (uuid && !state.viewedUuids.has(uuid)) {
            state.dwellTimer = setTimeout(() => {
                if (state.activeSlide !== slide || state.viewedUuids.has(uuid)) {
                    return;
                }
                state.viewedUuids.add(uuid);
                apiJson(`${cfg.baseReelUrl}/${encodeURIComponent(uuid)}/view`, {
                    method: 'POST',
                    keepalive: true,
                }).catch(() => {});
            }, 1500);
        }

        // Trigger infinite scroll when approaching the end
        const slides = Array.from(scroller ? scroller.querySelectorAll('[data-reel-slide]') : []);
        const idx = slides.indexOf(slide);
        if (idx >= 0 && slides.length - idx <= 2 && state.hasMore && !state.loadingMore) {
            loadMoreReels();
        }
    }

    const slideObserver = new IntersectionObserver((entries) => {
        let best = null;
        let bestRatio = 0;
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                const vid = entry.target.querySelector('[data-reel-video]');
                if (vid && !vid.paused) {
                    vid.pause();
                }
                return;
            }
            if (entry.intersectionRatio >= 0.6 && entry.intersectionRatio > bestRatio) {
                bestRatio = entry.intersectionRatio;
                best = entry.target;
            }
        });
        if (best) {
            activateSlide(best);
        }
    }, {
        root: scroller,
        threshold: [0.25, 0.65, 0.9],
    });

    function registerSlide(slide) {
        bindVideoEvents(slide);
        bindCarouselTouch(slide);
        slideObserver.observe(slide);
    }

    if (scroller) {
        const initialSlides = Array.from(scroller.querySelectorAll('[data-reel-slide]'));
        initialSlides.forEach(registerSlide);
        if (initialSlides[0]) {
            activateSlide(initialSlides[0]);
        }
    }

    /* ---------- Safe DOM Builder for Dynamically Loaded / Newly Created Reel Slide ---------- */
    function buildSlideElement(reel) {
        const author = reel.author || {};
        const stats = reel.stats || {};
        const viewer = reel.viewer || {};
        const photos = Array.isArray(reel.photos) ? reel.photos : [];
        const isVideo = reel.media_type === 'video' && Boolean(reel.video_url);

        const article = createEl('article', 'mayhen_reels_slide');
        article.setAttribute('data-reel-slide', '');
        article.dataset.reelId = String(reel.id || '');
        article.dataset.reelUuid = String(reel.uuid || '');
        article.dataset.reelSlug = String(reel.slug || '');
        article.dataset.reelUrl = String(reel.url || '');
        article.dataset.reelTitle = String(reel.title || '');
        article.dataset.mediaType = isVideo ? 'video' : 'photo';
        article.dataset.syncedLiked = viewer.liked ? '1' : '0';
        article.dataset.syncedSaved = viewer.saved ? '1' : '0';
        article.dataset.baseLikes = String(Number(stats.likes || 0));

        const playerWrap = createEl('div', 'mayhen_reels_player_wrap');
        const frame = createEl('div', 'mayhen_reels_frame');
        frame.setAttribute('data-reel-frame', '');

        if (isVideo) {
            const video = createEl('video', 'mayhen_reels_video');
            video.src = reel.video_url;
            if (reel.poster_url) {
                video.poster = reel.poster_url;
            }
            video.playsInline = true;
            video.loop = true;
            video.muted = state.muted;
            video.preload = 'metadata';
            video.setAttribute('data-reel-video', '');
            frame.appendChild(video);

            const flash = createEl('div', 'mayhen_reels_play_flash');
            flash.setAttribute('data-reel-play-flash', '');
            flash.setAttribute('aria-hidden', 'true');
            flash.appendChild(createSvg(42, 42, [['polygon', { points: '6 4 20 12 6 20 6 4' }]], { fill: 'currentColor', stroke: 'none' }));
            frame.appendChild(flash);

            const progTrack = createEl('div', 'mayhen_reels_progress_track');
            progTrack.setAttribute('aria-hidden', 'true');
            const progFill = createEl('div', 'mayhen_reels_progress_fill');
            progFill.setAttribute('data-reel-progress', '');
            progTrack.appendChild(progFill);
            frame.appendChild(progTrack);
        } else {
            const carousel = createEl('div', 'mayhen_reels_carousel');
            carousel.setAttribute('data-reel-carousel', '');
            carousel.dataset.slideIndex = '0';
            carousel.dataset.slideTotal = String(photos.length);

            const track = createEl('div', 'mayhen_reels_carousel_track');
            track.setAttribute('data-carousel-track', '');

            photos.forEach((pUrl, pIdx) => {
                const item = createEl('div', 'mayhen_reels_carousel_item');
                const img = document.createElement('img');
                img.src = pUrl;
                img.alt = `${reel.title || 'Khoảnh khắc cưới'} - ảnh ${pIdx + 1}`;
                img.loading = pIdx === 0 ? 'eager' : 'lazy';
                item.appendChild(img);
                track.appendChild(item);
            });
            carousel.appendChild(track);

            if (photos.length > 1) {
                const prevBtn = createEl('button', 'mayhen_reels_cnav mayhen_reels_cnav_prev');
                prevBtn.type = 'button';
                prevBtn.dataset.action = 'carousel-step';
                prevBtn.dataset.dir = '-1';
                prevBtn.setAttribute('aria-label', 'Ảnh trước');
                prevBtn.appendChild(createSvg(18, 18, [['polyline', { points: '15 18 9 12 15 6' }]], { strokeWidth: 2.4 }));

                const nextBtn = createEl('button', 'mayhen_reels_cnav mayhen_reels_cnav_next');
                nextBtn.type = 'button';
                nextBtn.dataset.action = 'carousel-step';
                nextBtn.dataset.dir = '1';
                nextBtn.setAttribute('aria-label', 'Ảnh tiếp theo');
                nextBtn.appendChild(createSvg(18, 18, [['polyline', { points: '9 18 15 12 9 6' }]], { strokeWidth: 2.4 }));

                const dots = createEl('div', 'mayhen_reels_cdots');
                dots.setAttribute('data-carousel-dots', '');
                photos.forEach((_, pIdx) => {
                    dots.appendChild(createEl('span', `mayhen_reels_cdot${pIdx === 0 ? ' is-active' : ''}`));
                });

                carousel.appendChild(prevBtn);
                carousel.appendChild(nextBtn);
                carousel.appendChild(dots);
            }
            frame.appendChild(carousel);
        }

        // Top Badges
        const topBadges = createEl('div', 'mayhen_reels_top_badges');
        topBadges.appendChild(createEl('span', 'mayhen_reels_cat_badge', reel.category_short || 'Khoảnh khắc'));
        if (isVideo && reel.duration_label) {
            topBadges.appendChild(createEl('span', 'mayhen_reels_dur_badge', reel.duration_label));
        } else if (!isVideo && photos.length > 1) {
            const countBadge = createEl('span', 'mayhen_reels_dur_badge', `1 / ${photos.length}`);
            countBadge.setAttribute('data-carousel-badge', '');
            topBadges.appendChild(countBadge);
        }
        frame.appendChild(topBadges);

        // Mute Button for Video
        if (isVideo) {
            const muteBtn = createEl('button', 'mayhen_reels_mute_btn');
            muteBtn.type = 'button';
            muteBtn.dataset.action = 'toggle-mute';
            muteBtn.setAttribute('aria-label', 'Bật hoặc tắt tiếng');
            renderMuteIcon(muteBtn, state.muted);
            frame.appendChild(muteBtn);
        }

        // Bottom Overlay
        const overlay = createEl('div', 'mayhen_reels_overlay');
        const authorRow = createEl('div', 'mayhen_reels_author_row');
        const avatar = createEl('span', 'mayhen_reels_avatar');
        if (author.avatar) {
            const aImg = document.createElement('img');
            aImg.src = author.avatar;
            aImg.alt = author.name || '';
            aImg.width = 36;
            aImg.height = 36;
            aImg.loading = 'lazy';
            avatar.appendChild(aImg);
        } else {
            avatar.appendChild(createEl('span', '', author.initial || 'M'));
        }
        authorRow.appendChild(avatar);

        const authorMeta = createEl('div', 'mayhen_reels_author_meta');
        const authorLine = createEl('div', 'mayhen_reels_author_line');
        if (author.profile_url) {
            const aLink = createEl('a', 'mayhen_reels_author_name', author.name || 'Thành viên');
            aLink.href = author.profile_url;
            authorLine.appendChild(aLink);
        } else {
            authorLine.appendChild(createEl('span', 'mayhen_reels_author_name', author.name || 'Thành viên'));
        }
        if (author.verified) {
            const ver = createEl('span', 'mayhen_reels_verified', '✓');
            ver.title = 'Đối tác xác thực';
            authorLine.appendChild(ver);
        }
        authorMeta.appendChild(authorLine);

        const subParts = [reel.published_human || 'Mới đăng'];
        if (reel.province_name) {
            subParts.push(reel.province_name);
        }
        authorMeta.appendChild(createEl('span', 'mayhen_reels_submeta', subParts.join(' · ')));
        authorRow.appendChild(authorMeta);
        overlay.appendChild(authorRow);

        overlay.appendChild(createEl('h2', 'mayhen_reels_title', reel.title || ''));
        if (reel.caption) {
            const cap = createEl('p', 'mayhen_reels_caption', reel.caption);
            cap.setAttribute('data-reel-caption', '');
            overlay.appendChild(cap);
        }
        frame.appendChild(overlay);
        playerWrap.appendChild(frame);

        // Right Floating Action Rail
        const actions = createEl('div', 'mayhen_reels_actions');

        // Like
        const likeBtn = createEl('button', `mayhen_reels_act_btn${viewer.liked ? ' is-liked' : ''}`);
        likeBtn.type = 'button';
        likeBtn.dataset.action = 'toggle-like';
        likeBtn.dataset.currentLiked = viewer.liked ? '1' : '0';
        likeBtn.setAttribute('aria-label', 'Thích');
        const likeCircle = createEl('span', 'mayhen_reels_act_circle');
        likeCircle.appendChild(createSvg(21, 21, [['path', { d: 'M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z' }]], { fill: viewer.liked ? 'currentColor' : 'none' }));
        const likeCount = createEl('span', 'mayhen_reels_act_count', String(Number(stats.likes || 0)));
        likeCount.setAttribute('data-stat-likes', '');
        likeBtn.appendChild(likeCircle);
        likeBtn.appendChild(likeCount);
        actions.appendChild(likeBtn);

        // Comment
        const cmtBtn = createEl('button', 'mayhen_reels_act_btn');
        cmtBtn.type = 'button';
        cmtBtn.dataset.action = 'open-comments';
        cmtBtn.setAttribute('aria-label', 'Bình luận');
        const cmtCircle = createEl('span', 'mayhen_reels_act_circle');
        cmtCircle.appendChild(createSvg(21, 21, [['path', { d: 'M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z' }]]));
        const cmtCount = createEl('span', 'mayhen_reels_act_count', String(Number(stats.comments || 0)));
        cmtCount.setAttribute('data-stat-comments', '');
        cmtBtn.appendChild(cmtCircle);
        cmtBtn.appendChild(cmtCount);
        actions.appendChild(cmtBtn);

        // Share
        const shareBtn = createEl('button', 'mayhen_reels_act_btn');
        shareBtn.type = 'button';
        shareBtn.dataset.action = 'share-reel';
        shareBtn.setAttribute('aria-label', 'Chia sẻ');
        const shareCircle = createEl('span', 'mayhen_reels_act_circle');
        shareCircle.appendChild(createSvg(20, 20, [
            ['circle', { cx: 18, cy: 5, r: 3 }],
            ['circle', { cx: 6, cy: 12, r: 3 }],
            ['circle', { cx: 18, cy: 19, r: 3 }],
            ['line', { x1: 8.59, y1: 13.51, x2: 15.42, y2: 17.49 }],
            ['line', { x1: 15.41, y1: 6.51, x2: 8.59, y2: 10.49 }],
        ]));
        const shareCount = createEl('span', 'mayhen_reels_act_count', String(Number(stats.shares || 0)));
        shareCount.setAttribute('data-stat-shares', '');
        shareBtn.appendChild(shareCircle);
        shareBtn.appendChild(shareCount);
        actions.appendChild(shareBtn);

        // Save
        const saveBtn = createEl('button', `mayhen_reels_act_btn${viewer.saved ? ' is-saved' : ''}`);
        saveBtn.type = 'button';
        saveBtn.dataset.action = 'toggle-save';
        saveBtn.dataset.currentSaved = viewer.saved ? '1' : '0';
        saveBtn.setAttribute('aria-label', 'Lưu');
        const saveCircle = createEl('span', 'mayhen_reels_act_circle');
        saveCircle.appendChild(createSvg(20, 20, [['path', { d: 'M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z' }]], { fill: viewer.saved ? 'currentColor' : 'none' }));
        const saveText = createEl('span', 'mayhen_reels_act_count', viewer.saved ? 'Đã lưu' : 'Lưu');
        saveText.setAttribute('data-save-text', '');
        saveBtn.appendChild(saveCircle);
        saveBtn.appendChild(saveText);
        actions.appendChild(saveBtn);

        // Delete (Owner / Admin)
        if (viewer.can_delete) {
            const delBtn = createEl('button', 'mayhen_reels_act_btn mayhen_reels_act_danger');
            delBtn.type = 'button';
            delBtn.dataset.action = 'delete-reel';
            delBtn.setAttribute('aria-label', 'Xóa Reel');
            delBtn.title = 'Xóa Reel';
            const delCircle = createEl('span', 'mayhen_reels_act_circle');
            delCircle.appendChild(createSvg(18, 18, [
                ['polyline', { points: '3 6 5 6 21 6' }],
                ['path', { d: 'M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6' }],
            ]));
            delBtn.appendChild(delCircle);
            actions.appendChild(delBtn);
        }

        playerWrap.appendChild(actions);
        article.appendChild(playerWrap);
        return article;
    }

    /* ---------- Infinite Feed Loading ---------- */
    async function loadMoreReels() {
        if (state.loadingMore || !state.hasMore || !scroller) {
            return;
        }
        state.loadingMore = true;
        try {
            const params = new URLSearchParams();
            if (state.loadedIds.size > 0) {
                params.set('exclude', Array.from(state.loadedIds).slice(0, 150).join(','));
            }
            if (state.filters.media_type) {
                params.set('media_type', state.filters.media_type);
            }
            if (state.filters.category) {
                params.set('category', state.filters.category);
            }
            if (state.filters.province) {
                params.set('province', state.filters.province);
            }
            if (state.filters.q) {
                params.set('q', state.filters.q);
            }

            const { ok, data } = await apiJson(`${cfg.feedUrl}?${params.toString()}`);
            if (!ok || !Array.isArray(data.reels)) {
                state.hasMore = false;
                return;
            }

            state.hasMore = Boolean(data.has_more);
            data.reels.forEach((reel) => {
                const rid = Number(reel.id || 0);
                if (rid > 0 && state.loadedIds.has(rid)) {
                    return;
                }
                if (rid > 0) {
                    state.loadedIds.add(rid);
                }
                const slide = buildSlideElement(reel);
                scroller.appendChild(slide);
                registerSlide(slide);
            });
        } catch {
            state.hasMore = false;
        } finally {
            state.loadingMore = false;
        }
    }

    /* ---------- 2-Second Trailing Debounce Like & Save (Zero DB Spam) ---------- */
    function flushLike(uuid, keepalive = false) {
        const entry = state.pendingLikes.get(uuid);
        if (!entry) {
            return;
        }
        clearTimeout(entry.timer);
        state.pendingLikes.delete(uuid);

        const slide = entry.slide;
        const synced = slide.dataset.syncedLiked === '1';
        if (entry.desired === synced) {
            return;
        }

        apiJson(`${cfg.baseReelUrl}/${encodeURIComponent(uuid)}/like`, {
            method: 'POST',
            json: { desired_liked: entry.desired },
            keepalive,
        }).then(({ ok, data }) => {
            if (!ok || !data.success) {
                return;
            }
            slide.dataset.syncedLiked = data.liked ? '1' : '0';
            if (typeof data.likes_count === 'number') {
                slide.dataset.baseLikes = String(data.likes_count);
                if (!state.pendingLikes.has(uuid)) {
                    const statEl = slide.querySelector('[data-stat-likes]');
                    if (statEl) {
                        statEl.textContent = String(data.likes_count);
                    }
                }
            }
        }).catch(() => {});
    }

    function handleToggleLike(btn) {
        if (!cfg.isAuth) {
            window.location.assign(cfg.loginUrl);
            return;
        }
        const slide = btn.closest('[data-reel-slide]');
        if (!slide) {
            return;
        }
        const uuid = slide.dataset.reelUuid;
        const currentlyLiked = btn.dataset.currentLiked === '1';
        const desired = !currentlyLiked;

        btn.dataset.currentLiked = desired ? '1' : '0';
        btn.classList.toggle('is-liked', desired);
        const svg = btn.querySelector('svg');
        if (svg) {
            svg.setAttribute('fill', desired ? 'currentColor' : 'none');
        }

        const synced = slide.dataset.syncedLiked === '1';
        const baseLikes = Number(slide.dataset.baseLikes || 0);
        const optimisticCount = Math.max(0, baseLikes + (desired ? 1 : 0) - (synced ? 1 : 0));
        const statEl = slide.querySelector('[data-stat-likes]');
        if (statEl) {
            statEl.textContent = String(optimisticCount);
        }

        const existing = state.pendingLikes.get(uuid);
        if (existing) {
            clearTimeout(existing.timer);
        }
        const timer = setTimeout(() => flushLike(uuid, false), debounceMs);
        state.pendingLikes.set(uuid, { slide, desired, timer });
    }

    function flushSave(uuid, keepalive = false) {
        const entry = state.pendingSaves.get(uuid);
        if (!entry) {
            return;
        }
        clearTimeout(entry.timer);
        state.pendingSaves.delete(uuid);

        const slide = entry.slide;
        const synced = slide.dataset.syncedSaved === '1';
        if (entry.desired === synced) {
            return;
        }

        apiJson(`${cfg.baseReelUrl}/${encodeURIComponent(uuid)}/save`, {
            method: 'POST',
            json: { desired_saved: entry.desired },
            keepalive,
        }).then(({ ok, data }) => {
            if (ok && data.success) {
                slide.dataset.syncedSaved = data.saved ? '1' : '0';
            }
        }).catch(() => {});
    }

    function handleToggleSave(btn) {
        if (!cfg.isAuth) {
            window.location.assign(cfg.loginUrl);
            return;
        }
        const slide = btn.closest('[data-reel-slide]');
        if (!slide) {
            return;
        }
        const uuid = slide.dataset.reelUuid;
        const currentlySaved = btn.dataset.currentSaved === '1';
        const desired = !currentlySaved;

        btn.dataset.currentSaved = desired ? '1' : '0';
        btn.classList.toggle('is-saved', desired);
        const svg = btn.querySelector('svg');
        if (svg) {
            svg.setAttribute('fill', desired ? 'currentColor' : 'none');
        }
        const textEl = btn.querySelector('[data-save-text]');
        if (textEl) {
            textEl.textContent = desired ? 'Đã lưu' : 'Lưu';
        }

        const existing = state.pendingSaves.get(uuid);
        if (existing) {
            clearTimeout(existing.timer);
        }
        const timer = setTimeout(() => flushSave(uuid, false), debounceMs);
        state.pendingSaves.set(uuid, { slide, desired, timer });
    }

    window.addEventListener('pagehide', () => {
        Array.from(state.pendingLikes.keys()).forEach((uuid) => flushLike(uuid, true));
        Array.from(state.pendingSaves.keys()).forEach((uuid) => flushSave(uuid, true));
    });

    /* ---------- Share Action (60s Client Cooldown) ---------- */
    async function handleShare(btn) {
        const slide = btn.closest('[data-reel-slide]');
        if (!slide) {
            return;
        }
        const uuid = slide.dataset.reelUuid;
        const url = slide.dataset.reelUrl || window.location.href;
        const title = slide.dataset.reelTitle || 'Khoảnh khắc cưới trên Mây Hẹn';

        let shared = false;
        if (navigator.share) {
            try {
                await navigator.share({ title, url });
                shared = true;
            } catch {
                // User cancelled share sheet
            }
        }
        if (!shared && navigator.clipboard && navigator.clipboard.writeText) {
            try {
                await navigator.clipboard.writeText(url);
                showToast('Đã sao chép liên kết khoảnh khắc cưới!');
            } catch {
                showToast(url);
            }
        } else if (!shared) {
            showToast('Hãy sao chép đường dẫn trên thanh địa chỉ để chia sẻ.');
        }

        const now = Date.now();
        const lastShare = state.shareCooldowns.get(uuid) || 0;
        if (now - lastShare < 60000) {
            return;
        }
        state.shareCooldowns.set(uuid, now);

        const { ok, data } = await apiJson(`${cfg.baseReelUrl}/${encodeURIComponent(uuid)}/share`, {
            method: 'POST',
        });
        if (ok && typeof data.shares_count === 'number') {
            const stat = slide.querySelector('[data-stat-shares]');
            if (stat) {
                stat.textContent = String(data.shares_count);
            }
        }
    }

    /* ---------- Comments Drawer ---------- */
    function buildCommentItem(comment) {
        const item = createEl('div', 'mayhen_reels_cmt_item');
        item.dataset.commentId = String(comment.id);

        const ava = createEl('span', 'mayhen_reels_cmt_ava');
        if (comment.author_avatar) {
            const img = document.createElement('img');
            img.src = comment.author_avatar;
            img.alt = comment.author_name || '';
            ava.appendChild(img);
        } else {
            ava.textContent = comment.author_initial || 'M';
        }
        item.appendChild(ava);

        const col = createEl('div', 'mayhen_reels_cmt_body_col');
        const bubble = createEl('div', 'mayhen_reels_cmt_bubble');
        const top = createEl('div', 'mayhen_reels_cmt_top');
        top.appendChild(createEl('span', 'mayhen_reels_cmt_name', comment.author_name || 'Thành viên'));
        if (comment.is_author) {
            top.appendChild(createEl('span', 'mayhen_reels_cmt_tag', 'Tác giả'));
        } else if (comment.is_partner) {
            top.appendChild(createEl('span', 'mayhen_reels_cmt_tag', 'Đối tác'));
        }
        bubble.appendChild(top);
        bubble.appendChild(createEl('p', 'mayhen_reels_cmt_text', comment.body || ''));
        col.appendChild(bubble);

        const meta = createEl('div', 'mayhen_reels_cmt_meta');
        meta.appendChild(createEl('span', '', comment.created_human || 'Vừa xong'));
        if (comment.can_delete) {
            const del = createEl('button', 'mayhen_reels_cmt_del', 'Xóa');
            del.type = 'button';
            del.dataset.action = 'delete-comment';
            del.dataset.commentId = String(comment.id);
            meta.appendChild(del);
        }
        col.appendChild(meta);
        item.appendChild(col);
        return item;
    }

    function updateSlideCommentCount(uuid, count) {
        const slide = scroller ? scroller.querySelector(`[data-reel-uuid="${CSS.escape(uuid)}"]`) : null;
        const stat = slide ? slide.querySelector('[data-stat-comments]') : null;
        if (stat && typeof count === 'number') {
            stat.textContent = String(count);
        }
    }

    async function openComments(slide) {
        if (!commentsDrawer || !drawerList || !slide) {
            return;
        }
        const uuid = slide.dataset.reelUuid;
        state.openCommentUuid = uuid;
        if (drawerTitle) {
            drawerTitle.textContent = slide.dataset.reelTitle || '';
        }
        commentsDrawer.hidden = false;
        drawerList.textContent = '';
        drawerList.appendChild(createEl('div', 'mayhen_reels_cmt_empty', 'Đang tải bình luận...'));

        const { ok, data } = await apiJson(`${cfg.baseReelUrl}/${encodeURIComponent(uuid)}/comments`);
        if (state.openCommentUuid !== uuid) {
            return;
        }
        drawerList.textContent = '';
        if (!ok || !Array.isArray(data.comments) || data.comments.length === 0) {
            drawerList.appendChild(createEl('div', 'mayhen_reels_cmt_empty', 'Chưa có bình luận nào. Hãy là người đầu tiên gửi lời chúc!'));
            return;
        }

        data.comments.forEach((c) => {
            drawerList.appendChild(buildCommentItem(c));
            if (Array.isArray(c.replies)) {
                c.replies.forEach((r) => drawerList.appendChild(buildCommentItem(r)));
            }
        });
        updateSlideCommentCount(uuid, data.comments_count);
    }

    function closeComments() {
        if (commentsDrawer) {
            commentsDrawer.hidden = true;
        }
        state.openCommentUuid = null;
    }

    if (commentForm) {
        commentForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!state.openCommentUuid) {
                return;
            }
            const input = commentForm.querySelector('input[name="body"]');
            const submitBtn = commentForm.querySelector('button[type="submit"]');
            const body = input ? input.value.trim() : '';
            if (body.length < 2) {
                showToast('Bình luận cần ít nhất 2 ký tự.');
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
            }
            try {
                const uuid = state.openCommentUuid;
                const { ok, data } = await apiJson(`${cfg.baseReelUrl}/${encodeURIComponent(uuid)}/comments`, {
                    method: 'POST',
                    json: { body },
                });
                if (!ok || !data.success) {
                    showToast(data.message || 'Không thể gửi bình luận lúc này.');
                    return;
                }
                if (input) {
                    input.value = '';
                }
                if (drawerList) {
                    const empty = drawerList.querySelector('.mayhen_reels_cmt_empty');
                    if (empty) {
                        empty.remove();
                    }
                    drawerList.prepend(buildCommentItem(data.comment));
                }
                updateSlideCommentCount(uuid, data.comments_count);
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                }
            }
        });
    }

    async function handleDeleteComment(btn) {
        const cid = btn.dataset.commentId;
        if (!cid) {
            return;
        }
        const { ok, data } = await apiJson(`${cfg.baseCommentUrl}/${encodeURIComponent(cid)}`, {
            method: 'DELETE',
        });
        if (!ok || !data.success) {
            showToast(data.message || 'Không thể xóa bình luận.');
            return;
        }
        const item = btn.closest('.mayhen_reels_cmt_item');
        if (item) {
            item.remove();
        }
        if (state.openCommentUuid) {
            updateSlideCommentCount(state.openCommentUuid, data.comments_count);
        }
        if (drawerList && drawerList.children.length === 0) {
            drawerList.appendChild(createEl('div', 'mayhen_reels_cmt_empty', 'Chưa có bình luận nào. Hãy là người đầu tiên gửi lời chúc!'));
        }
    }

    /* ---------- Delete Own Reel ---------- */
    async function handleDeleteReel(btn) {
        const slide = btn.closest('[data-reel-slide]');
        if (!slide) {
            return;
        }
        if (!window.confirm('Bạn có chắc muốn xóa khoảnh khắc này khỏi Reels không?')) {
            return;
        }
        const uuid = slide.dataset.reelUuid;
        const { ok, data } = await apiJson(`${cfg.baseReelUrl}/${encodeURIComponent(uuid)}`, {
            method: 'DELETE',
        });
        if (!ok || !data.success) {
            showToast(data.message || 'Không thể xóa khoảnh khắc.');
            return;
        }
        slideObserver.unobserve(slide);
        if (state.openCommentUuid === uuid) {
            closeComments();
        }
        const nextSlide = slide.nextElementSibling || slide.previousElementSibling;
        slide.remove();
        if (nextSlide && nextSlide.matches('[data-reel-slide]')) {
            activateSlide(nextSlide);
        }
        showToast(data.message || 'Đã xóa khoảnh khắc khỏi Reels.');
    }

    /* ---------- Upload Reel Composer Modal ---------- */
    const typeInput = uploadForm ? uploadForm.querySelector('[data-reel-type-input]') : null;
    const durationInput = uploadForm ? uploadForm.querySelector('[data-reel-duration-input]') : null;
    const videoLockEl = uploadForm ? uploadForm.querySelector('[data-reel-video-lock]') : null;
    const videoField = uploadForm ? uploadForm.querySelector('[data-reel-video-field]') : null;
    const posterField = uploadForm ? uploadForm.querySelector('[data-reel-poster-field]') : null;
    const photoField = uploadForm ? uploadForm.querySelector('[data-reel-photo-field]') : null;
    const videoInput = uploadForm ? uploadForm.querySelector('[data-reel-video-input]') : null;
    const photosInput = uploadForm ? uploadForm.querySelector('[data-reel-photos-input]') : null;
    const previewVideo = uploadForm ? uploadForm.querySelector('[data-reel-preview-video]') : null;
    const previewImg = uploadForm ? uploadForm.querySelector('[data-reel-preview-img]') : null;
    const previewEmpty = uploadForm ? uploadForm.querySelector('[data-reel-preview-empty]') : null;
    const previewBadge = uploadForm ? uploadForm.querySelector('[data-reel-preview-badge]') : null;
    const errorBox = uploadForm ? uploadForm.querySelector('[data-reel-error]') : null;
    const submitBtn = uploadForm ? uploadForm.querySelector('[data-reel-submit]') : null;
    const quotaLabel = composer ? composer.querySelector('[data-reel-quota-label]') : null;

    function clearComposerError() {
        if (errorBox) {
            errorBox.textContent = '';
            errorBox.hidden = true;
        }
    }

    function showComposerError(msg) {
        if (errorBox) {
            errorBox.textContent = String(msg);
            errorBox.hidden = false;
        }
    }

    function resetPreview() {
        if (state.previewObjectUrl) {
            URL.revokeObjectURL(state.previewObjectUrl);
            state.previewObjectUrl = null;
        }
        if (previewVideo) {
            previewVideo.pause();
            previewVideo.removeAttribute('src');
            previewVideo.load();
            previewVideo.hidden = true;
        }
        if (previewImg) {
            previewImg.removeAttribute('src');
            previewImg.hidden = true;
        }
        if (previewEmpty) {
            previewEmpty.hidden = false;
        }
        if (previewBadge) {
            previewBadge.textContent = '';
            previewBadge.hidden = true;
        }
        if (durationInput) {
            durationInput.value = '';
        }
    }

    function applyComposerMode(mode) {
        if (!uploadForm) {
            return;
        }
        const safeMode = mode === 'video' ? 'video' : 'photo';
        if (typeInput) {
            typeInput.value = safeMode;
        }
        uploadForm.querySelectorAll('[data-action="switch-reel-mode"]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.mode === safeMode);
        });

        clearComposerError();
        resetPreview();

        const canVideo = Boolean(state.quota && state.quota.can_upload_video);
        const canPhoto = state.quota ? state.quota.can_upload_photo !== false : true;

        if (safeMode === 'video') {
            if (photoField) {
                photoField.hidden = true;
            }
            if (videoLockEl) {
                videoLockEl.hidden = canVideo;
            }
            if (videoField) {
                videoField.hidden = !canVideo;
            }
            if (posterField) {
                posterField.hidden = !canVideo;
            }
            if (submitBtn) {
                submitBtn.disabled = !canVideo;
            }
        } else {
            if (videoLockEl) {
                videoLockEl.hidden = true;
            }
            if (videoField) {
                videoField.hidden = true;
            }
            if (posterField) {
                posterField.hidden = true;
            }
            if (photoField) {
                photoField.hidden = false;
            }
            if (submitBtn) {
                submitBtn.disabled = !canPhoto;
            }
        }
    }

    function openComposer() {
        if (!cfg.isAuth) {
            window.location.assign(cfg.loginUrl);
            return;
        }
        if (!composer || !backdrop) {
            return;
        }
        if (quotaLabel && state.quota && state.quota.video_quota_label) {
            quotaLabel.textContent = state.quota.video_quota_label;
        }
        backdrop.hidden = false;
        composer.hidden = false;
        applyComposerMode(state.quota && state.quota.can_upload_video ? 'video' : 'photo');
    }

    function closeComposer() {
        if (backdrop) {
            backdrop.hidden = true;
        }
        if (composer) {
            composer.hidden = true;
        }
        resetPreview();
    }

    if (videoInput) {
        videoInput.addEventListener('change', () => {
            clearComposerError();
            resetPreview();
            const file = videoInput.files && videoInput.files[0];
            if (!file) {
                return;
            }
            if (file.size > 50 * 1024 * 1024) {
                videoInput.value = '';
                showComposerError('Dung lượng video vượt quá 50MB. Vui lòng nén nhẹ hơn.');
                return;
            }

            const objUrl = URL.createObjectURL(file);
            state.previewObjectUrl = objUrl;
            if (!previewVideo) {
                return;
            }

            const maxSec = Number(cfg.maxVideoSeconds || 60);
            previewVideo.src = objUrl;
            previewVideo.onloadedmetadata = () => {
                const dur = Math.ceil(previewVideo.duration || 0);
                if (dur > maxSec) {
                    videoInput.value = '';
                    resetPreview();
                    showComposerError(`Video dài ${dur} giây vượt quá giới hạn tối đa ${maxSec} giây (dưới 1 phút). Vui lòng cắt ngắn hơn.`);
                    return;
                }
                if (durationInput && dur > 0) {
                    durationInput.value = String(dur);
                }
                if (previewEmpty) {
                    previewEmpty.hidden = true;
                }
                previewVideo.hidden = false;
                previewVideo.play().catch(() => {});
                if (previewBadge && dur > 0) {
                    previewBadge.textContent = formatDuration(dur);
                    previewBadge.hidden = false;
                }
            };
            previewVideo.onerror = () => {
                videoInput.value = '';
                resetPreview();
                showComposerError('Không thể đọc tệp video này. Vui lòng chọn MP4, MOV hoặc WebM hợp lệ.');
            };
        });
    }

    if (photosInput) {
        photosInput.addEventListener('change', () => {
            clearComposerError();
            resetPreview();
            const files = Array.from(photosInput.files || []);
            if (files.length === 0) {
                return;
            }
            const maxPhotos = Number(cfg.maxPhotos || 6);
            if (files.length > maxPhotos) {
                photosInput.value = '';
                showComposerError(`Mỗi Reel ảnh cưới tối đa ${maxPhotos} tấm ảnh.`);
                return;
            }
            const tooLarge = files.find((f) => f.size > 6 * 1024 * 1024);
            if (tooLarge) {
                photosInput.value = '';
                showComposerError('Mỗi ảnh cưới tải lên tối đa 6MB.');
                return;
            }

            const objUrl = URL.createObjectURL(files[0]);
            state.previewObjectUrl = objUrl;
            if (previewImg) {
                previewImg.src = objUrl;
                previewImg.hidden = false;
            }
            if (previewEmpty) {
                previewEmpty.hidden = true;
            }
            if (previewBadge) {
                previewBadge.textContent = `${files.length} ảnh`;
                previewBadge.hidden = false;
            }
        });
    }

    if (uploadForm) {
        uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearComposerError();

            const mode = typeInput ? typeInput.value : 'photo';
            if (mode === 'video') {
                if (!videoInput || !videoInput.files || videoInput.files.length === 0) {
                    showComposerError('Vui lòng chọn video cưới ngắn dưới 1 phút.');
                    return;
                }
            } else if (!photosInput || !photosInput.files || photosInput.files.length === 0) {
                showComposerError('Vui lòng chọn ít nhất 1 tấm ảnh cưới đẹp.');
                return;
            }

            const origLabel = submitBtn ? submitBtn.textContent : 'Đăng lên Reels';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Đang tải lên...';
            }

            try {
                const fd = new FormData(uploadForm);
                const { ok, data } = await apiJson(cfg.storeUrl, {
                    method: 'POST',
                    body: fd,
                });

                if (!ok || !data.success) {
                    const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
                    showComposerError(firstErr || data.message || 'Không thể đăng khoảnh khắc lúc này.');
                    return;
                }

                if (data.reel_quota) {
                    state.quota = data.reel_quota;
                    if (quotaLabel && state.quota.video_quota_label) {
                        quotaLabel.textContent = state.quota.video_quota_label;
                    }
                }

                if (data.reel && scroller) {
                    const emptyEl = scroller.querySelector('.mayhen_reels_empty');
                    if (emptyEl) {
                        emptyEl.remove();
                    }
                    const rid = Number(data.reel.id || 0);
                    if (rid > 0) {
                        state.loadedIds.add(rid);
                    }
                    const newSlide = buildSlideElement(data.reel);
                    scroller.prepend(newSlide);
                    registerSlide(newSlide);
                    newSlide.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    activateSlide(newSlide);
                }

                uploadForm.reset();
                closeComposer();
                showToast(data.message || 'Đã đăng khoảnh khắc cưới thành công!');
            } catch {
                showComposerError('Lỗi kết nối mạng khi tải tệp lên. Vui lòng thử lại.');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = origLabel;
                }
            }
        });
    }

    /* ---------- Filter Navigation (Clean SEO Root URL) ---------- */
    function navigateWithFilter(nextFilters) {
        const merged = Object.assign({}, state.filters, nextFilters);
        const params = new URLSearchParams();
        if (merged.media_type) {
            params.set('media_type', merged.media_type);
        }
        if (merged.category) {
            params.set('category', merged.category);
        }
        if (merged.province) {
            params.set('province', merged.province);
        }
        if (merged.q) {
            params.set('q', merged.q);
        }
        const qs = params.toString();
        window.location.assign(qs ? `/reels?${qs}` : '/reels');
    }

    /* ---------- Step Up / Down Helper ---------- */
    function stepSlide(dir) {
        if (!scroller) {
            return;
        }
        const slides = Array.from(scroller.querySelectorAll('[data-reel-slide]'));
        if (slides.length === 0) {
            return;
        }
        const curIdx = state.activeSlide ? slides.indexOf(state.activeSlide) : 0;
        const targetIdx = Math.min(slides.length - 1, Math.max(0, curIdx + dir));
        if (slides[targetIdx]) {
            slides[targetIdx].scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    /* ---------- Delegated Click Events ---------- */
    document.addEventListener('click', (e) => {
        const cap = e.target.closest('[data-reel-caption]');
        if (cap) {
            cap.classList.toggle('is-expanded');
            return;
        }

        const btn = e.target.closest('[data-action]');
        if (!btn) {
            if (backdrop && e.target === backdrop) {
                closeComposer();
            }
            return;
        }

        const action = btn.dataset.action;
        if (action === 'open-reel-composer') {
            e.preventDefault();
            openComposer();
        } else if (action === 'close-reel-composer') {
            e.preventDefault();
            closeComposer();
        } else if (action === 'switch-reel-mode') {
            e.preventDefault();
            applyComposerMode(btn.dataset.mode || 'photo');
        } else if (action === 'filter-media') {
            e.preventDefault();
            const val = btn.dataset.media || '';
            navigateWithFilter({ media_type: val, category: val === '' && btn.classList.contains('mayhen_reels_mpill') ? '' : state.filters.category });
        } else if (action === 'filter-cat') {
            e.preventDefault();
            navigateWithFilter({ category: btn.dataset.category || '' });
        } else if (action === 'toggle-mute') {
            e.preventDefault();
            state.muted = !state.muted;
            syncMuteAcrossSlides();
        } else if (action === 'carousel-step') {
            e.preventDefault();
            stepCarousel(btn.closest('[data-reel-carousel]'), Number(btn.dataset.dir || 1));
        } else if (action === 'step-reel') {
            e.preventDefault();
            stepSlide(Number(btn.dataset.dir || 1));
        } else if (action === 'toggle-like') {
            e.preventDefault();
            handleToggleLike(btn);
        } else if (action === 'toggle-save') {
            e.preventDefault();
            handleToggleSave(btn);
        } else if (action === 'share-reel') {
            e.preventDefault();
            handleShare(btn);
        } else if (action === 'open-comments') {
            e.preventDefault();
            openComments(btn.closest('[data-reel-slide]'));
        } else if (action === 'close-comments') {
            e.preventDefault();
            closeComments();
        } else if (action === 'delete-comment') {
            e.preventDefault();
            handleDeleteComment(btn);
        } else if (action === 'delete-reel') {
            e.preventDefault();
            handleDeleteReel(btn);
        }
    });

    /* ---------- Keyboard Navigation ---------- */
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (composer && !composer.hidden) {
                closeComposer();
                return;
            }
            if (commentsDrawer && !commentsDrawer.hidden) {
                closeComments();
                return;
            }
        }

        const tag = (document.activeElement && document.activeElement.tagName || '').toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || (composer && !composer.hidden)) {
            return;
        }

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            stepSlide(1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            stepSlide(-1);
        } else if (e.code === 'Space') {
            const vid = state.activeSlide ? state.activeSlide.querySelector('[data-reel-video]') : null;
            if (vid) {
                e.preventDefault();
                if (vid.paused) {
                    vid.play().catch(() => {});
                } else {
                    vid.pause();
                }
            }
        } else if (e.key === 'm' || e.key === 'M') {
            state.muted = !state.muted;
            syncMuteAcrossSlides();
        }
    });
}

initSharedTopbar();
initReelsApp();

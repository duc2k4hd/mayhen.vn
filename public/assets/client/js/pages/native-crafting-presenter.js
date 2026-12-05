/**
 * MAYHEN.VN — NATIVE AI GENERATIVE STUDIO PRESENTER V11
 * Trải nghiệm kiến tạo thiệp cưới AI chân thực từ trang trắng:
 * 1. ZERO HOLLOW FRAMES: Ẩn toàn bộ section chưa tạo và mọi khối cấu trúc con bên trong — tuyệt đối không lộ khung rỗng/viền/đường kẻ.
 * 2. AI BLUEPRINT WIREFRAME + 6 HIỆU ỨNG 60FPS ĐA DẠNG:
 *    - Token Streaming Typewriter kèm con trỏ AI vàng kim cho tiêu đề/lời ngỏ
 *    - AI Image Diffusion Unblur + ánh lướt lăng kính cho ảnh cưới/bản đồ
 *    - 3D Spatial Blueprint Elevation cho thẻ sự kiện/lịch/form
 *    - Center-Out Laser Line Draw cho đường kẻ/vạch chia
 *    - Elastic Micro-Spring Bloom cho huy hiệu/đếm ngược/bảng màu
 *    - Editorial Silk Curtain Unfold cho đầu mục/masthead
 * 3. CUỘN TỰ DO 100% TRONG LÚC AI ĐANG TẠO: Không bao giờ khóa cuộn hay giành cuộn của người dùng; tự hiện nút "↓ Theo dõi AI".
 * 4. CHUYỂN ĐỔI THÔNG MINH 7 ↔ 10 MỤC:
 *    - 7 → 10 (crafting_mode=expand_10): Giữ nguyên 7 mục đã có, AI tự phác thảo & dựng thêm đúng 3 mục mở rộng.
 *    - 10 → 7 (postMessage MAYHEN_AI_PRUNE_TO_SEVEN): AI cuộn tới từng mục thừa, quét tia thu gọn và làm tan biến mượt mà.
 * 5. LIVE AI POLISH: Chạy chữ trực tiếp khi bấm AI Viết Lại (MAYHEN_AI_STREAM_COPY) & gợn sóng đổi bảng màu (color_wave).
 * 100% Pure Native Vanilla JS, Zero External Libraries.
 */
(() => {
    if (window.__MAYHEN_CRAFTING_BOOTED) {
        return;
    }
    window.__MAYHEN_CRAFTING_BOOTED = true;

    const urlParams = new URLSearchParams(window.location.search);
    const isFullCrafting = urlParams.has('crafting') && urlParams.get('crafting') !== '0';
    const craftingMode = (urlParams.get('crafting_mode') || '').trim();
    const recraftSectionKey = (urlParams.get('recraft_section') || '').trim();
    const prevSectionsParam = (urlParams.get('prev_sections') || '')
        .split(',')
        .map((s) => s.trim().toLowerCase())
        .filter(Boolean);

    const isReducedMotion = Boolean(
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );

    const CORE_SEVEN_KEYS = new Set(['hero', 'story', 'parents', 'countdown', 'events', 'timeline', 'album']);
    const EXTRA_TEN_KEYS = new Set(['dresscode', 'gift', 'ending']);
    const SCROLL_LOCK_CLASSES = [
        'no-scroll',
        'mayhen_no_scroll',
        'mayhen_invitation_no_scroll',
        'mayhen_invitation_scroll_locked',
        'mayhen_invitation_body_locked',
        'mayhen_invitation_locked',
        'sg-khoa',
        'w21-khoa',
        'is-locked',
        'lock-scroll',
        'overflow-hidden',
        'modal-open',
    ];
    const VOID_TAGS = new Set(['IMG', 'INPUT', 'HR', 'BR', 'SOURCE', 'TRACK', 'WBR', 'AREA', 'EMBED', 'IFRAME', 'SVG']);

    const SECTION_RULES = [
        {
            key: 'hero',
            title: 'Trang Bìa Chính',
            theme: 'editorial',
            ghostType: 'media',
            sketchLabel: '✦ AI đang phác thảo bố cục Trang Bìa Chính...',
            container: '[data-curated-section="hero"], [data-mayhen-section*="hero"], .mayhen_invitation_hero, section.mayhen_invitation_sr_dau',
        },
        {
            key: 'story',
            title: 'Lời Ngỏ & Chuyện Tình',
            theme: 'calligraphy',
            ghostType: 'text',
            sketchLabel: '✦ AI đang biên soạn Lời Ngỏ & Chuyện Tình Yêu...',
            container: '[data-curated-section="story"], [data-mayhen-section*="story"], .mayhen_invitation_story',
        },
        {
            key: 'parents',
            title: 'Song Thân & Đôi Uyên Ương',
            theme: 'symmetric',
            ghostType: 'grid',
            sketchLabel: '✦ AI đang cân đối khung Trân Trọng Báo Tin Hai Họ...',
            container: '[data-curated-section="parents"], [data-mayhen-section*="parents"], [data-mayhen-section*="family"], .mayhen_invitation_parents, .mayhen_invitation_family',
        },
        {
            key: 'countdown',
            title: 'Đếm Ngược & Lịch Tháng',
            theme: 'dial',
            ghostType: 'grid',
            sketchLabel: '✦ AI đang khắc họa Lịch Tháng & Đồng Hồ Đếm Ngược...',
            container: '[data-curated-section="countdown"], [data-mayhen-section*="countdown"], [data-mayhen-section*="calendar"], .mayhen_invitation_countdown_calendar, .mayhen_invitation_calendar',
        },
        {
            key: 'events',
            title: 'Thông Tin Sự Kiện & Bản Đồ',
            theme: 'spatial',
            ghostType: 'card',
            sketchLabel: '✦ AI đang dựng thẻ Sự Kiện & Bản Đồ Chỉ Đường...',
            container: '[data-curated-section="events"], [data-mayhen-section*="events"], [data-mayhen-section*="wedding_event"], .mayhen_invitation_events',
        },
        {
            key: 'timeline',
            title: 'Lịch Trình Hôn Lễ',
            theme: 'timeline',
            ghostType: 'text',
            sketchLabel: '✦ AI đang sắp xếp trục thời gian Kịch Bản Ngày Cưới...',
            container: '[data-curated-section="timeline"], [data-mayhen-section*="timeline"], .mayhen_invitation_timeline',
        },
        {
            key: 'dresscode',
            title: 'Quy Định Trang Phục',
            theme: 'atelier',
            ghostType: 'grid',
            sketchLabel: '✦ AI đang phối bảng màu Dresscode Khách Mời...',
            container: '[data-curated-section="dresscode"], [data-mayhen-section*="dresscode"], .mayhen_invitation_dresscode',
        },
        {
            key: 'album',
            title: 'Khoảnh Khắc Hạnh Phúc',
            theme: 'diffusion',
            ghostType: 'media',
            sketchLabel: '✦ AI đang tráng rửa & sắp đặt Album Ảnh Cưới...',
            container: '[data-curated-section="album"], [data-mayhen-section*="album"], [data-mayhen-section*="gallery"], .mayhen_invitation_gallery',
        },
        {
            key: 'gift',
            title: 'Hộp Mừng Cưới VietQR',
            theme: 'atelier',
            ghostType: 'card',
            sketchLabel: '✦ AI đang kiến tạo Hộp Mừng Cưới & Mã VietQR...',
            container: '[data-curated-section="gift"], [data-mayhen-section*="gift"], .mayhen_invitation_gift',
        },
        {
            key: 'ending',
            title: 'Xác Nhận RSVP, Sổ Lưu Bút & Cảm Ơn',
            theme: 'atelier',
            ghostType: 'card',
            sketchLabel: '✦ AI đang hoàn thiện Sổ Ký Tên, RSVP & Lời Cảm Ơn...',
            container: '[data-curated-section="ending"], [data-mayhen-section*="ending"], [data-mayhen-section*="rsvp"], [data-mayhen-section*="signature"], .mayhen_invitation_ending, .mayhen_invitation_rsvp',
        },
    ];

    const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    const postToParent = (payload) => {
        try {
            if (window.parent && window.parent !== window) {
                window.parent.postMessage(payload, window.location.origin);
            }
        } catch (_e) {
            try {
                window.parent?.postMessage(payload, '*');
            } catch (_e2) {}
        }
    };

    /* =========================================================================
     * 1. GIẢI PHÓNG KHÓA CUỘN TUYỆT ĐỐI (100% FREE SCROLL AT ALL TIMES)
     * ========================================================================= */
    const forceUnlockDocumentScroll = () => {
        SCROLL_LOCK_CLASSES.forEach((cls) => {
            document.documentElement.classList.remove(cls);
            document.body?.classList.remove(cls);
        });
        if (document.documentElement.style.overflow === 'hidden' || document.documentElement.style.overflowY === 'hidden') {
            document.documentElement.style.setProperty('overflow-y', 'auto', 'important');
        }
        if (document.body && (document.body.style.overflow === 'hidden' || document.body.style.overflowY === 'hidden' || document.body.style.overflowY === 'auto')) {
            document.body.style.setProperty('overflow-y', 'visible', 'important');
        }
    };

    const markVisibleRecursively = (rootEl) => {
        if (!rootEl || rootEl.nodeType !== 1) return;
        rootEl.classList.add('mayhen_invitation_visible', 'is-visible', 'da-hien');
        rootEl.querySelectorAll('.sg-hien, .mayhen_invitation_reveal, [data-reveal]').forEach((child) => {
            child.classList.add('mayhen_invitation_visible', 'is-visible', 'da-hien');
        });
    };

    let scrollUnlockInterval = null;
    const startScrollUnlockGuard = () => {
        forceUnlockDocumentScroll();
        if (scrollUnlockInterval) return;
        scrollUnlockInterval = window.setInterval(forceUnlockDocumentScroll, 320);
    };
    const stopScrollUnlockGuard = () => {
        if (scrollUnlockInterval) {
            window.clearInterval(scrollUnlockInterval);
            scrollUnlockInterval = null;
        }
    };

    // Quản lý chế độ tự động theo dõi vs người dùng tự cuộn
    let autoFollow = true;
    let lastProgrammaticScrollAt = 0;
    let activeAiAnchorEl = null;

    const setAutoFollowState = (enabled) => {
        autoFollow = enabled;
        const btn = document.getElementById('mayhenHudFollowBtn');
        if (btn) {
            btn.classList.toggle('is-visible', !enabled);
        }
    };

    const markUserScrolledManually = () => {
        if (autoFollow) {
            setAutoFollowState(false);
        }
    };

    const bindUserScrollDetection = () => {
        if (window.__MAYHEN_SCROLL_DETECTION_BOUND) return;
        window.__MAYHEN_SCROLL_DETECTION_BOUND = true;

        window.addEventListener('wheel', markUserScrolledManually, { passive: true });
        window.addEventListener('touchmove', markUserScrolledManually, { passive: true });
        window.addEventListener('pointerdown', (e) => {
            // Phát hiện kéo thanh cuộn cạnh phải bằng chuột
            if (e.clientX >= (window.innerWidth || 390) - 18) {
                markUserScrolledManually();
            }
        }, { passive: true });
        window.addEventListener('keydown', (e) => {
            if (['ArrowDown', 'ArrowUp', 'PageDown', 'PageUp', 'Space', 'Home', 'End'].includes(e.code)) {
                markUserScrolledManually();
            }
        }, { passive: true });
    };

    const smoothScrollToTarget = async (targetEl, offsetRatio = 0.28) => {
        activeAiAnchorEl = targetEl || activeAiAnchorEl;
        if (!autoFollow || !targetEl) {
            return;
        }
        const rect = targetEl.getBoundingClientRect();
        const vh = window.innerHeight || 667;
        // Chỉ cuộn khi khối nằm ngoài vùng nhìn dễ chịu
        if (rect.top >= vh * 0.1 && rect.bottom <= vh * 0.86) {
            return;
        }
        const currentY = window.pageYOffset || document.documentElement.scrollTop || 0;
        const nextY = Math.max(0, currentY + rect.top - vh * offsetRatio);
        const dist = Math.abs(nextY - currentY);
        if (dist < 18) {
            return;
        }
        // Nếu mục mới nằm rất xa (> 1800px, ví dụ chuyển 7↔10 khi đang ở đầu trang), đưa camera lại gần trước rồi lướt êm vào tâm điểm
        if (dist > 1800) {
            const stagingY = nextY > currentY ? Math.max(0, nextY - 520) : nextY + 520;
            lastProgrammaticScrollAt = Date.now();
            window.scrollTo({ top: stagingY, behavior: 'instant' });
        }
        lastProgrammaticScrollAt = Date.now();
        window.scrollTo({ top: nextY, behavior: 'smooth' });
        const glideDist = Math.min(dist, 520);
        const waitMs = Math.min(440, Math.max(140, Math.round(glideDist * 0.42)));
        await sleep(waitMs);
    };

    /* =========================================================================
     * 2. BỘ STYLESHEET ĐỘNG CƠ AI V11 (GPU-COMPOSITED 60FPS, PURE VANILLA CSS)
     * ========================================================================= */
    const ensureV11Styles = () => {
        if (document.getElementById('mayhen-ai-presenter-styles-v11')) {
            return;
        }
        const styleEl = document.createElement('style');
        styleEl.id = 'mayhen-ai-presenter-styles-v11';
        styleEl.textContent = `
            /* 1. Bảo đảm cuộn tự do 100% khi AI hoạt động (không tạo scrollbar lồng nhau trên body) */
            html.mayhen_is_crafting,
            html.mayhen_is_crafting.no-scroll,
            html.mayhen_is_crafting.is-locked,
            html.mayhen_is_crafting.sg-khoa,
            html.mayhen_is_crafting.w21-khoa {
                overflow-y: auto !important;
                overflow-x: hidden !important;
                height: auto !important;
                min-height: 100% !important;
                position: static !important;
                touch-action: pan-y !important;
                overscroll-behavior-y: contain;
            }
            body.mayhen_is_crafting,
            body.mayhen_is_crafting.no-scroll,
            body.mayhen_is_crafting.is-locked,
            body.mayhen_is_crafting.sg-khoa,
            body.mayhen_is_crafting.w21-khoa {
                overflow-y: visible !important;
                overflow-x: clip !important;
                height: auto !important;
                min-height: 100% !important;
                position: static !important;
                touch-action: pan-y !important;
            }
            /* Tạm ẩn nút nhạc nổi khi thanh HUD AI đang hiển thị để tránh chồng chéo */
            body.mayhen_ai_hud_active .mayhen_invitation_music_btn,
            body.mayhen_ai_hud_active .mayhen_invitation_audio_btn,
            body.mayhen_ai_hud_active [class*="music_btn"],
            body.mayhen_ai_hud_active [class*="music-btn"],
            body.mayhen_ai_hud_active [id*="musicBtn"],
            body.mayhen_ai_hud_active [id*="musicToggle"],
            body.mayhen_ai_hud_active [id*="audioToggle"] {
                opacity: 0 !important;
                pointer-events: none !important;
                visibility: hidden !important;
            }
            /* Nền lưới chấm giấy mỹ thuật AI khi trang đang trắng dần hình thành */
            body.mayhen_ai_canvas_grid {
                background-image: radial-gradient(rgba(166, 134, 87, 0.13) 1px, transparent 1px) !important;
                background-size: 22px 22px !important;
            }

            /* 2. Ẩn tuyệt đối section chờ & các khối con chờ tạo (ZERO HOLLOW FRAMES) */
            html.mayhen_is_crafting .mayhen_crafting_section_waiting,
            body.mayhen_is_crafting .mayhen_crafting_section_waiting,
            .mayhen_ai_block_pending {
                display: none !important;
                opacity: 0 !important;
                visibility: hidden !important;
                pointer-events: none !important;
            }
            .mayhen_ai_cell_pending {
                opacity: 0 !important;
                visibility: hidden !important;
                pointer-events: none !important;
                transform: translateY(14px) scale(0.95);
            }

            /* 3. Thẻ AI Thinking Prelude đầu trang trống */
            #mayhenAiPreludeCard {
                width: min(92%, 440px);
                margin: 28px auto 18px;
                padding: 18px 20px;
                border-radius: 18px;
                background: linear-gradient(145deg, rgba(255, 253, 249, 0.96), rgba(248, 241, 231, 0.94));
                border: 1px solid rgba(197, 168, 128, 0.55);
                box-shadow: 0 18px 42px rgba(28, 25, 23, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.85);
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
                color: #1F1D1A;
                overflow: hidden;
                transition: opacity 0.42s ease, transform 0.42s ease, max-height 0.46s ease, margin 0.46s ease, padding 0.46s ease;
                max-height: 280px;
            }
            #mayhenAiPreludeCard.is-collapsing {
                opacity: 0;
                transform: translateY(-10px) scale(0.98);
                max-height: 0;
                margin-top: 0;
                margin-bottom: 0;
                padding-top: 0;
                padding-bottom: 0;
                border-width: 0;
            }
            .mayhen_prelude_head {
                display: flex;
                align-items: center;
                gap: 9px;
                font-size: 11px;
                font-weight: 700;
                letter-spacing: 1.4px;
                text-transform: uppercase;
                color: #8C6D3F;
                margin-bottom: 12px;
            }
            .mayhen_prelude_pulse {
                width: 8px;
                height: 8px;
                border-radius: 50%;
                background: #B89352;
                box-shadow: 0 0 0 4px rgba(184, 147, 82, 0.22);
                animation: mayhenAiDotPulse 1.1s infinite ease-in-out;
            }
            .mayhen_prelude_steps {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }
            .mayhen_prelude_line {
                display: flex;
                align-items: center;
                gap: 8px;
                font-size: 12.5px;
                line-height: 1.4;
                color: #4A433B;
                opacity: 0;
                transform: translateY(6px);
                transition: opacity 0.28s ease, transform 0.28s ease;
            }
            .mayhen_prelude_line.is-shown {
                opacity: 1;
                transform: translateY(0);
            }
            .mayhen_prelude_line .chk {
                width: 16px;
                height: 16px;
                border-radius: 50%;
                background: rgba(166, 134, 87, 0.16);
                color: #8C6D3F;
                font-size: 10px;
                font-weight: 700;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            /* 4. Khung phác thảo AI (AI Blueprint Wireframe Shimmer Ghost) ngay vị trí sắp sinh khối */
            #mayhenAiWireframeGhost {
                position: relative;
                width: min(92%, 440px);
                margin: 14px auto;
                padding: 16px 18px;
                border-radius: 14px;
                background: linear-gradient(145deg, rgba(255, 253, 249, 0.92), rgba(246, 239, 229, 0.88));
                border: 1.5px dashed rgba(184, 147, 82, 0.62);
                box-shadow: 0 10px 26px rgba(140, 109, 63, 0.1);
                overflow: hidden;
                pointer-events: none;
                animation: mayhenGhostPop 0.26s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            }
            #mayhenAiWireframeGhost::after {
                content: '';
                position: absolute;
                inset: 0;
                background: linear-gradient(
                    105deg,
                    transparent 20%,
                    rgba(255, 244, 214, 0.72) 48%,
                    rgba(255, 255, 255, 0.92) 52%,
                    rgba(255, 244, 214, 0.52) 60%,
                    transparent 82%
                );
                transform: translateX(-110%);
                animation: mayhenGhostSweep 1.05s cubic-bezier(0.4, 0, 0.2, 1) infinite;
            }
            .mayhen_ghost_badge {
                position: relative;
                z-index: 2;
                display: inline-flex;
                align-items: center;
                gap: 6px;
                font-family: 'Inter', -apple-system, sans-serif;
                font-size: 11px;
                font-weight: 600;
                color: #8C6D3F;
                margin-bottom: 11px;
            }
            .mayhen_ghost_badge::before {
                content: '✦';
                display: inline-block;
                animation: mayhenAiSpinSlow 2.4s linear infinite;
            }
            .mayhen_ghost_skel {
                position: relative;
                z-index: 2;
                display: flex;
                flex-direction: column;
                gap: 8px;
            }
            .mayhen_ghost_bar {
                height: 9px;
                border-radius: 999px;
                background: rgba(166, 134, 87, 0.2);
            }
            .mayhen_ghost_bar.is-title { height: 15px; width: 64%; margin: 0 auto; }
            .mayhen_ghost_bar.is-mid { width: 84%; margin: 0 auto; }
            .mayhen_ghost_bar.is-short { width: 46%; margin: 0 auto; }
            .mayhen_ghost_media_box {
                position: relative;
                z-index: 2;
                height: 116px;
                border-radius: 10px;
                border: 1px dashed rgba(184, 147, 82, 0.48);
                background:
                    linear-gradient(135deg, rgba(197, 168, 128, 0.14), rgba(255, 253, 249, 0.55)),
                    repeating-linear-gradient(45deg, transparent, transparent 10px, rgba(166, 134, 87, 0.05) 10px, rgba(166, 134, 87, 0.05) 11px);
                display: flex;
                align-items: center;
                justify-content: center;
                color: #9A7A4B;
                font-family: 'Inter', -apple-system, sans-serif;
                font-size: 11px;
                letter-spacing: 0.4px;
            }
            .mayhen_ghost_grid_pair {
                position: relative;
                z-index: 2;
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }
            .mayhen_ghost_grid_cell {
                height: 62px;
                border-radius: 9px;
                border: 1px dashed rgba(184, 147, 82, 0.42);
                background: rgba(197, 168, 128, 0.12);
            }
            @keyframes mayhenGhostPop {
                from { opacity: 0; transform: translateY(10px) scale(0.97); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }
            @keyframes mayhenGhostSweep {
                to { transform: translateX(120%); }
            }
            @keyframes mayhenAiSpinSlow {
                to { transform: rotate(360deg); }
            }

            /* 5. Nhãn tiêu đề Section nhỏ thoáng qua khi AI vừa tạo Section mới */
            .mayhen_ai_section_ribbon {
                position: relative;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                width: fit-content;
                max-width: 92%;
                margin: 10px auto 6px;
                padding: 4px 12px;
                border-radius: 999px;
                background: rgba(28, 25, 23, 0.88);
                color: #F4E2B8;
                border: 1px solid rgba(207, 168, 96, 0.65);
                font-family: 'Inter', -apple-system, sans-serif;
                font-size: 10.5px;
                font-weight: 600;
                letter-spacing: 0.5px;
                box-shadow: 0 6px 18px rgba(28, 25, 23, 0.16);
                pointer-events: none;
                z-index: 50;
                animation: mayhenGhostPop 0.25s ease forwards;
            }

            /* 6. 6 CHỦNG HIỆU ỨNG KIẾN TẠO 60FPS ĐA DẠNG (KHÔNG LẶP ĐƠN ĐIỆU) */

            /* A) Token Streaming Caret cho chữ AI đang gõ */
            .mayhen_ai_streaming_host {
                position: relative;
                box-shadow: 0 0 0 2px rgba(207, 168, 96, 0.26);
                border-radius: 6px;
                background-color: rgba(245, 239, 230, 0.22);
                transition: box-shadow 0.38s ease, background-color 0.38s ease;
            }
            .mayhen_ai_caret {
                display: inline-block;
                width: 2.5px;
                height: 0.96em;
                margin-left: 3px;
                vertical-align: -0.1em;
                border-radius: 2px;
                background: linear-gradient(180deg, #D9B46A, #8C6D3F);
                box-shadow: 0 0 8px rgba(207, 168, 96, 0.85);
                animation: mayhenCaretBlink 0.55s steps(2) infinite;
            }
            @keyframes mayhenCaretBlink {
                0%, 100% { opacity: 1; }
                50% { opacity: 0.15; }
            }

            /* B) AI Diffusion Unblur + Scale Settle cho Ảnh & Bản đồ */
            .mayhen_ai_anim_diffusion {
                will-change: filter, transform, opacity;
                animation: mayhenAiDiffusionReveal 0.64s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            }
            @keyframes mayhenAiDiffusionReveal {
                0% {
                    opacity: 0.12;
                    filter: blur(18px) saturate(0.25) brightness(1.14);
                    transform: scale(1.06);
                }
                48% {
                    opacity: 0.92;
                    filter: blur(5px) saturate(0.75) brightness(1.05);
                    transform: scale(1.015);
                }
                100% {
                    opacity: 1;
                    filter: blur(0) saturate(1) brightness(1);
                    transform: scale(1);
                }
            }

            /* C) 3D Spatial Blueprint Card Elevation */
            .mayhen_ai_anim_blueprint {
                will-change: transform, opacity, box-shadow;
                animation: mayhenAiBlueprintElevate 0.56s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            }
            @keyframes mayhenAiBlueprintElevate {
                0% {
                    opacity: 0;
                    transform: translateY(22px) scale(0.955);
                    box-shadow: 0 0 0 2px rgba(207, 168, 96, 0.62), 0 14px 32px rgba(140, 109, 63, 0.22);
                }
                65% {
                    opacity: 1;
                    transform: translateY(-2px) scale(1.006);
                    box-shadow: 0 0 0 1.5px rgba(207, 168, 96, 0.42), 0 10px 24px rgba(140, 109, 63, 0.14);
                }
                100% {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                    box-shadow: 0 0 0 0 rgba(207, 168, 96, 0);
                }
            }

            /* D) Center-Out Laser Ink Line Draw */
            .mayhen_ai_anim_line {
                will-change: transform, opacity;
                transform-origin: center center;
                animation: mayhenAiLineDraw 0.42s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            }
            @keyframes mayhenAiLineDraw {
                0% { opacity: 0; transform: scaleX(0.04); }
                30% { opacity: 1; }
                100% { opacity: 1; transform: scaleX(1); }
            }

            /* E) Elastic Micro-Spring Bloom cho Huy hiệu / Đếm ngược / Chấm màu / Nút */
            .mayhen_ai_anim_bloom {
                will-change: transform, opacity;
                animation: mayhenAiMicroBloom 0.48s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
            }
            @keyframes mayhenAiMicroBloom {
                0% { opacity: 0; transform: scale(0.68) translateY(10px); }
                100% { opacity: 1; transform: scale(1) translateY(0); }
            }

            /* F) Editorial Silk Curtain Unfold cho Tiêu đề mục / Masthead / Khối chữ phức hợp */
            .mayhen_ai_anim_curtain {
                will-change: clip-path, transform, opacity, filter;
                animation: mayhenAiEditorialCurtain 0.54s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            }
            @keyframes mayhenAiEditorialCurtain {
                0% {
                    opacity: 0;
                    clip-path: inset(0 0 94% 0);
                    transform: translateY(14px);
                    filter: blur(2px);
                }
                35% { opacity: 1; }
                100% {
                    opacity: 1;
                    clip-path: inset(0 0 0% 0);
                    transform: translateY(0);
                    filter: blur(0);
                }
            }

            /* G) Ánh lăng kính quét qua ảnh / thẻ đang kết tinh */
            .mayhen_ai_prism_sweep {
                position: absolute;
                inset: 0;
                overflow: hidden;
                pointer-events: none;
                z-index: 90;
                border-radius: inherit;
            }
            .mayhen_ai_prism_sweep::before {
                content: '';
                position: absolute;
                top: -12%;
                left: -45%;
                width: 48%;
                height: 124%;
                background: linear-gradient(
                    90deg,
                    transparent 0%,
                    rgba(218, 184, 118, 0.2) 22%,
                    rgba(255, 245, 214, 0.88) 50%,
                    rgba(255, 255, 255, 0.94) 55%,
                    rgba(218, 184, 118, 0.24) 82%,
                    transparent 100%
                );
                transform: skewX(-18deg);
                animation: mayhenPrismSlide 0.62s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            }
            @keyframes mayhenPrismSlide {
                0% { left: -45%; opacity: 0; }
                18% { opacity: 0.95; }
                85% { opacity: 0.95; }
                100% { left: 118%; opacity: 0; }
            }

            /* 7. CHẾ ĐỘ AI THU GỌN (10 → 7 MỤC SURGICAL PRUNE / DISSOLVE) */
            .mayhen_ai_prune_target {
                position: relative !important;
                overflow: hidden !important;
                transition:
                    max-height 0.44s cubic-bezier(0.4, 0, 0.2, 1),
                    opacity 0.36s ease,
                    transform 0.38s cubic-bezier(0.4, 0, 0.2, 1),
                    filter 0.36s ease,
                    padding-top 0.44s ease,
                    padding-bottom 0.44s ease,
                    margin-top 0.44s ease,
                    margin-bottom 0.44s ease;
                outline: 1.5px dashed rgba(185, 58, 72, 0.62);
                outline-offset: -4px;
            }
            .mayhen_ai_prune_overlay {
                position: absolute;
                inset: 0;
                z-index: 120;
                pointer-events: none;
                background: linear-gradient(180deg, rgba(133, 24, 42, 0.08), rgba(28, 25, 23, 0.14));
                display: flex;
                align-items: flex-start;
                justify-content: center;
                padding-top: 16px;
            }
            .mayhen_ai_prune_laser {
                position: absolute;
                left: 0;
                right: 0;
                top: 0;
                height: 3px;
                background: linear-gradient(90deg, transparent, #D9536F, #F4D5A6, #D9536F, transparent);
                box-shadow: 0 0 16px rgba(217, 83, 111, 0.85);
                animation: mayhenPruneLaserScan 0.68s cubic-bezier(0.4, 0, 0.2, 1) forwards;
            }
            @keyframes mayhenPruneLaserScan {
                0% { top: 0%; opacity: 0.4; }
                20% { opacity: 1; }
                100% { top: 96%; opacity: 0.9; }
            }
            .mayhen_ai_prune_tag {
                position: relative;
                z-index: 2;
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 6px 13px;
                border-radius: 999px;
                background: rgba(28, 25, 23, 0.92);
                color: #FDE7E9;
                border: 1px solid rgba(224, 114, 134, 0.72);
                font-family: 'Inter', -apple-system, sans-serif;
                font-size: 11px;
                font-weight: 600;
                box-shadow: 0 8px 22px rgba(28, 25, 23, 0.24);
                animation: mayhenGhostPop 0.22s ease forwards;
            }
            .mayhen_ai_prune_dissolving {
                opacity: 0 !important;
                filter: blur(8px) grayscale(0.55) !important;
                transform: scale(0.95) translateY(-8px) !important;
            }

            /* 8. Gợn sóng ánh sáng khi đổi Bảng màu (AI Color Wave) */
            .mayhen_ai_color_wave {
                position: fixed;
                inset: 0;
                z-index: 99990;
                pointer-events: none;
                background: linear-gradient(
                    125deg,
                    transparent 18%,
                    rgba(214, 178, 116, 0.24) 44%,
                    rgba(255, 253, 249, 0.65) 50%,
                    rgba(214, 178, 116, 0.22) 56%,
                    transparent 82%
                );
                transform: translateX(-115%);
                animation: mayhenColorWaveSweep 0.72s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            }
            @keyframes mayhenColorWaveSweep {
                to { transform: translateX(115%); }
            }

            /* 9. Thanh HUD AI nổi dưới đáy khung xem trước (Cho phép bấm "↓ Theo dõi AI") */
            #mayhenCraftingFloatingHud {
                position: fixed;
                left: 50%;
                bottom: 16px;
                transform: translateX(-50%);
                z-index: 99999;
                display: flex;
                align-items: center;
                gap: 8px;
                padding: 8px 13px;
                border-radius: 999px;
                background: rgba(24, 21, 19, 0.92);
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
                border: 1px solid rgba(207, 168, 96, 0.62);
                box-shadow: 0 12px 32px rgba(20, 17, 14, 0.28);
                color: #FAF7F2;
                font-family: 'Inter', -apple-system, sans-serif;
                font-size: 11.5px;
                max-width: calc(100vw - 24px);
                pointer-events: none;
                transition: opacity 0.28s ease, transform 0.28s ease;
            }
            #mayhenCraftingFloatingHud .hud_dot {
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background: #D4B06A;
                box-shadow: 0 0 10px #D4B06A;
                flex-shrink: 0;
                animation: mayhenAiDotPulse 1s infinite ease-in-out;
            }
            #mayhenCraftingFloatingHud.is-prune .hud_dot {
                background: #E27D8C;
                box-shadow: 0 0 10px #E27D8C;
            }
            @keyframes mayhenAiDotPulse {
                0%, 100% { transform: scale(0.82); opacity: 0.55; }
                50% { transform: scale(1.26); opacity: 1; }
            }
            #mayhenCraftingFloatingHud .hud_text {
                font-weight: 500;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                color: #F5E6C4;
                max-width: 210px;
            }
            #mayhenCraftingFloatingHud .hud_step {
                font-size: 10px;
                font-weight: 700;
                padding: 2px 7px;
                border-radius: 999px;
                background: rgba(207, 168, 96, 0.22);
                color: #FFFDF9;
                flex-shrink: 0;
            }
            #mayhenHudFollowBtn {
                display: none;
                pointer-events: auto;
                cursor: pointer;
                border: 1px solid rgba(244, 226, 184, 0.65);
                background: linear-gradient(135deg, #B89252, #8C6D3F);
                color: #FFFDF9;
                font-family: inherit;
                font-size: 10.5px;
                font-weight: 700;
                padding: 4px 10px;
                border-radius: 999px;
                white-space: nowrap;
                flex-shrink: 0;
                transition: transform 0.16s ease, filter 0.16s ease;
            }
            #mayhenHudFollowBtn.is-visible {
                display: inline-flex;
                align-items: center;
                gap: 4px;
            }
            #mayhenHudFollowBtn:hover {
                filter: brightness(1.1);
                transform: translateY(-1px);
            }
        `;
        document.head.appendChild(styleEl);
    };

    const ensureFloatingHud = (mode = 'craft') => {
        ensureV11Styles();
        document.body?.classList.add('mayhen_ai_hud_active');
        let hud = document.getElementById('mayhenCraftingFloatingHud');
        if (!hud) {
            hud = document.createElement('div');
            hud.id = 'mayhenCraftingFloatingHud';
            hud.innerHTML = `
                <span class="hud_dot"></span>
                <span class="hud_text" id="mayhenHudLabel">✦ AI đang khởi tạo thiệp cưới...</span>
                <span class="hud_step" id="mayhenHudStep">0%</span>
                <button type="button" id="mayhenHudFollowBtn" title="Cuộn về vị trí AI đang tạo">↓ Theo dõi AI</button>
            `;
            document.body.appendChild(hud);
            const followBtn = document.getElementById('mayhenHudFollowBtn');
            if (followBtn) {
                followBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    setAutoFollowState(true);
                    if (activeAiAnchorEl) {
                        smoothScrollToTarget(activeAiAnchorEl, 0.3);
                    }
                });
            }
        }
        hud.classList.toggle('is-prune', mode === 'prune');
        return hud;
    };

    const updateFloatingHud = (label, badgeText, mode = 'craft') => {
        ensureFloatingHud(mode);
        const textEl = document.getElementById('mayhenHudLabel');
        const stepEl = document.getElementById('mayhenHudStep');
        if (textEl) textEl.textContent = label;
        if (stepEl && badgeText !== undefined) stepEl.textContent = badgeText;
    };

    const removeFloatingHud = () => {
        document.body?.classList.remove('mayhen_ai_hud_active');
        const hud = document.getElementById('mayhenCraftingFloatingHud');
        if (hud && hud.parentNode) {
            hud.style.opacity = '0';
            hud.style.transform = 'translateX(-50%) translateY(10px)';
            setTimeout(() => {
                if (hud.parentNode) hud.remove();
            }, 260);
        }
    };

    const liftCurtain = () => {
        const curtain = document.getElementById('mayhenCraftingCurtain');
        if (curtain) {
            curtain.classList.add('is-hidden');
            setTimeout(() => {
                if (curtain.parentNode) curtain.remove();
            }, 380);
        }
    };

    const attachPrismSafely = (targetEl) => {
        if (!targetEl) return null;
        let host = targetEl;
        if (VOID_TAGS.has(targetEl.tagName.toUpperCase())) {
            host = targetEl.parentElement;
        }
        if (!host || VOID_TAGS.has(host.tagName.toUpperCase())) return null;

        const computed = window.getComputedStyle(host);
        if (computed.position === 'static') {
            host.dataset.mayhenPrevPos = 'static';
            host.style.position = 'relative';
        }
        const prism = document.createElement('div');
        prism.className = 'mayhen_ai_prism_sweep';
        host.appendChild(prism);
        return { host, prism };
    };

    const cleanupPrism = (handle) => {
        if (!handle) return;
        if (handle.prism && handle.prism.parentNode) {
            handle.prism.remove();
        }
        if (handle.host && handle.host.dataset.mayhenPrevPos === 'static') {
            handle.host.style.removeProperty('position');
            delete handle.host.dataset.mayhenPrevPos;
        }
    };

    /* =========================================================================
     * 3. THU THẬP SECTION & PHÂN RÃ KHỐI ĐỆ QUY (ZERO HOLLOW FRAMES!)
     * ========================================================================= */
    const normalizeSectionKey = (el, fallbackIdx = 0) => {
        const raw = (
            el.getAttribute('data-curated-section') ||
            el.getAttribute('data-mayhen-section') ||
            el.className ||
            el.id ||
            ''
        ).toLowerCase();

        if (/hero|cover|dau\b|trangnhat/.test(raw)) return 'hero';
        if (/story|chuyen|love_story/.test(raw)) return 'story';
        if (/parent|family|haiho|couple_card/.test(raw)) return 'parents';
        if (/countdown|calendar|lich/.test(raw)) return 'countdown';
        if (/event|party|venue|bando|map/.test(raw)) return 'events';
        if (/timeline|schedule|trinh/.test(raw)) return 'timeline';
        if (/dresscode|dress|trang_phuc/.test(raw)) return 'dresscode';
        if (/album|gallery|photo|khoanhkhac/.test(raw)) return 'album';
        if (/gift|qr|mung|bank/.test(raw)) return 'gift';
        if (/ending|rsvp|signature|wish|guestbook|thank/.test(raw)) return 'ending';
        return `extra_${fallbackIdx}`;
    };

    const isDecorativeBackgroundOnly = (el) => {
        if (!el || el.nodeType !== 1) return true;
        const tag = el.tagName.toUpperCase();
        if (['SCRIPT', 'STYLE', 'LINK', 'META', 'TEMPLATE', 'NOSCRIPT', 'AUDIO', 'DEFS'].includes(tag)) return true;
        const cls = (typeof el.className === 'string' ? el.className : '').toLowerCase();
        if (
            cls.includes('section-background') ||
            cls.includes('section_bg') ||
            cls.includes('petals') ||
            cls.includes('stardust') ||
            cls.includes('particle') ||
            cls.includes('canvas_bg')
        ) {
            return true;
        }
        return false;
    };

    const isOpeningOrHiddenControl = (el) => {
        if (!el || el.nodeType !== 1) return true;
        const cls = (typeof el.className === 'string' ? el.className : '').toLowerCase();
        return (
            cls.includes('mayhen_invitation_opening') ||
            cls.includes('mayhen_invitation_sr_cua') ||
            cls.includes('mayhen_invitation_music_dock') ||
            cls.includes('mayhen_client_bottom_nav') ||
            cls.includes('lightbox') ||
            cls.includes('modal') ||
            el.id === 'mayhenCraftingCurtain' ||
            el.id === 'mayhenCraftingFloatingHud'
        );
    };

    const discoverAllInvitationSections = () => {
        const found = [];
        const matchedSet = new Set();

        const tryAddSection = (el, key, title, theme, ghostType, sketchLabel) => {
            if (!el || matchedSet.has(el) || isOpeningOrHiddenControl(el)) return;
            for (const existing of matchedSet) {
                if (existing.contains(el) || el.contains(existing)) return;
            }
            matchedSet.add(el);
            // Tìm vạch chia trang trí đứng ngay trước hoặc sau section (ví dụ: .sg-vach)
            let trailingDivider = null;
            const nextSib = el.nextElementSibling;
            if (nextSib && (nextSib.classList.contains('sg-vach') || nextSib.tagName === 'HR' || /divider|separator/.test(String(nextSib.className || '')))) {
                trailingDivider = nextSib;
            }
            found.push({ el, key, title, theme, ghostType, sketchLabel, trailingDivider });
        };

        SECTION_RULES.forEach((rule) => {
            const el = document.querySelector(rule.container);
            if (el) {
                tryAddSection(el, rule.key, rule.title, rule.theme, rule.ghostType, rule.sketchLabel);
            }
        });

        document.querySelectorAll('section, [data-mayhen-section], .mayhen_invitation_section').forEach((sec, idx) => {
            if (matchedSet.has(sec) || isOpeningOrHiddenControl(sec)) return;
            const k = normalizeSectionKey(sec, idx);
            const rule = SECTION_RULES.find((r) => r.key === k);
            tryAddSection(
                sec,
                k,
                rule ? rule.title : 'Chi Tiết Thiệp Cưới',
                rule ? rule.theme : 'editorial',
                rule ? rule.ghostType : 'card',
                rule ? rule.sketchLabel : '✦ AI đang hoàn thiện phần tiếp theo...'
            );
        });

        // Sắp xếp chuẩn theo đúng thứ tự DOM từ trên xuống dưới
        found.sort((a, b) => {
            if (a.el === b.el) return 0;
            const pos = a.el.compareDocumentPosition(b.el);
            return (pos & Node.DOCUMENT_POSITION_FOLLOWING) ? -1 : 1;
        });

        return found;
    };

    /**
     * Phân rã toàn bộ các khối trực quan bên trong một section (100% bao phủ mọi direct visual block
     * để KHÔNG MỘT viền, hộp đỏ, dấu &, vạch chia hay khung trống nào lọt ra trước khi AI sinh).
     */
    const collectAiBlocksForSection = (sectionEl, ruleInfo) => {
        const blocks = [];

        const getVisualChildren = (parent) =>
            Array.from(parent.children).filter((child) => {
                if (isDecorativeBackgroundOnly(child) || isOpeningOrHiddenControl(child)) return false;
                const comp = window.getComputedStyle(child);
                if (comp.display === 'none' && !child.classList.contains('mayhen_ai_block_pending')) return false;
                return true;
            });

        const isPureContainerWrapper = (el) => {
            const cls = (typeof el.className === 'string' ? el.className : '').toLowerCase();
            if (
                cls.includes('container') ||
                cls.includes('inner') ||
                cls.includes('wrapper') ||
                cls.includes('sheet') ||
                cls.includes('page_body')
            ) {
                return true;
            }
            const children = getVisualChildren(el);
            if (children.length === 1 && !['FIGURE', 'BUTTON', 'A', 'FORM', 'TABLE'].includes(el.tagName)) {
                return true;
            }
            return false;
        };

        const isMultiColumnContainer = (el) => {
            const children = getVisualChildren(el);
            if (children.length < 2 || children.length > 16) return false;
            const comp = window.getComputedStyle(el);
            if (comp.display.includes('grid')) {
                const cols = (comp.gridTemplateColumns || '').trim().split(/\s+/).filter(Boolean);
                if (cols.length >= 2) return true;
            }
            if (comp.display.includes('flex') && !comp.flexDirection.startsWith('column')) {
                return true;
            }
            const cls = (typeof el.className === 'string' ? el.className : '').toLowerCase();
            return /gallery_grid|album_grid|countdown_grid|countdown_row|family_grid|dresscode_swatches|filmstrip|mosaic|swatches/.test(cls);
        };

        const walkContainer = (container, depth = 0) => {
            const children = getVisualChildren(container);
            if (children.length === 0) return;

            for (const child of children) {
                const subChildren = getVisualChildren(child);
                // Mở lớp vỏ container thuần (depth <= 2) để từng khối con hiện dần tự nhiên
                if (depth < 2 && subChildren.length >= 2 && isPureContainerWrapper(child) && !isMultiColumnContainer(child)) {
                    walkContainer(child, depth + 1);
                    continue;
                }
                if (depth < 2 && subChildren.length === 1 && isPureContainerWrapper(child)) {
                    walkContainer(child, depth + 1);
                    continue;
                }

                // Nếu là lưới/hàng ngang nhiều cột (ví dụ: 2 cột Hai Họ, 4 ô Đếm Ngược, lưới 10 ảnh Album, chấm màu Dresscode)
                if (isMultiColumnContainer(child)) {
                    const cells = getVisualChildren(child);
                    blocks.push({
                        el: child,
                        cells: cells.length >= 2 ? cells : null,
                        kind: classifyAiBlock(child, ruleInfo.key),
                        label: buildAiActionLabel(child, ruleInfo),
                    });
                    continue;
                }

                blocks.push({
                    el: child,
                    cells: null,
                    kind: classifyAiBlock(child, ruleInfo.key),
                    label: buildAiActionLabel(child, ruleInfo),
                });
            }
        };

        walkContainer(sectionEl, 0);

        // Nếu section có cấu trúc phẳng đặc biệt
        if (blocks.length === 0) {
            blocks.push({
                el: sectionEl,
                cells: null,
                kind: 'blueprint',
                label: `✦ AI hoàn thiện ${ruleInfo.title}`,
            });
        }

        // Gộp nhẹ nếu một section có quá nhiều khối li ti (> 12 khối) để nhịp mượt mà, không rườm rà
        return blocks;
    };

    const canSafelyTokenStream = (el) => {
        if (!el || VOID_TAGS.has(el.tagName)) return false;
        if (el.querySelector('img, svg, picture, video, iframe, input, textarea, select, button, canvas, table, form')) {
            return false;
        }
        const text = (el.textContent || '').trim();
        if (text.length < 4 || text.length > 320) return false;
        // Chỉ stream trực tiếp nếu phần tử là lá chữ hoặc chỉ chứa các thẻ chữ đơn giản (h1-h4, p, span, br, strong, em, blockquote)
        const descendants = el.querySelectorAll('*');
        if (descendants.length > 5) return false;
        for (const d of descendants) {
            if (!['H1', 'H2', 'H3', 'H4', 'P', 'SPAN', 'STRONG', 'EM', 'I', 'B', 'BR', 'BLOCKQUOTE', 'SMALL', 'DIV'].includes(d.tagName)) {
                return false;
            }
        }
        return true;
    };

    const classifyAiBlock = (el, sectionKey) => {
        if (!el) return 'curtain';
        const tag = el.tagName.toUpperCase();
        const cls = (typeof el.className === 'string' ? el.className : '').toLowerCase();

        // 1. Đường kẻ / vạch chia
        if (tag === 'HR' || /\b(vach|gach|divider|separator|line|rule)\b/.test(cls)) {
            return 'line';
        }
        // 2. Ảnh / Khung ảnh / Bản đồ / Gallery
        if (
            tag === 'IMG' ||
            tag === 'FIGURE' ||
            tag === 'PICTURE' ||
            el.querySelector('img, picture, iframe') ||
            /photo|portrait|frame|gallery|album|anh|map|qr/.test(cls)
        ) {
            return 'diffusion';
        }
        // 3. Huy hiệu / Tem sáp / Chấm màu / Đếm ngược / Dấu & / Nút
        if (
            tag === 'BUTTON' ||
            tag === 'A' ||
            /badge|kicker|pill|seal|wax|swatch|countdown|amp|nhan|tag|btn|crest|date_pill/.test(cls)
        ) {
            return 'bloom';
        }
        // 4. Chữ thuần / Tiêu đề / Trích dẫn / Chuyện tình -> Token Streaming AI!
        if (
            ['H1', 'H2', 'H3', 'H4', 'P', 'BLOCKQUOTE'].includes(tag) ||
            el.hasAttribute('data-sync-target') ||
            el.querySelector('[data-sync-target="story_title"], [data-sync-target="couple_quote"], [data-sync-target="story_content"], [data-sync-target="groom_name"], [data-sync-target="bride_name"]') ||
            /headline|title|quote|story|loi_ngo|tieu-de|khau-hieu|ten-bao|ten-cap/.test(cls)
        ) {
            return canSafelyTokenStream(el) ? 'stream' : 'curtain';
        }
        // 5. Card / Form / Table / Hộp thông tin
        if (
            tag === 'FORM' ||
            tag === 'TABLE' ||
            /card|box|ticket|calendar|lich|event|party|family|side|rsvp|gift|signature|guestbook|timeline_item|hop/.test(cls)
        ) {
            return 'blueprint';
        }
        if (sectionKey === 'hero' || sectionKey === 'story') {
            return 'curtain';
        }
        return 'blueprint';
    };

    const buildAiActionLabel = (el, ruleInfo) => {
        const cls = (typeof el.className === 'string' ? el.className : '').toLowerCase();
        const sync = (el.getAttribute('data-sync-target') || el.querySelector('[data-sync-target]')?.getAttribute('data-sync-target') || '').toLowerCase();

        if (sync.includes('groom') || sync.includes('bride') || /ten-cap|couple/.test(cls)) {
            return '✦ AI khắc họa tên Đôi Uyên Ương';
        }
        if (sync.includes('quote') || /quote|khau-hieu/.test(cls)) {
            return '✦ AI đang viết trích dẫn tình yêu...';
        }
        if (sync.includes('story') || /story|chuyen/.test(cls)) {
            return '✦ AI đang chắp bút dòng tự sự kỷ niệm...';
        }
        if (el.querySelector('img, picture') || /photo|anh|album|gallery/.test(cls)) {
            return `✦ AI đang khuếch tán ảnh — ${ruleInfo.title}`;
        }
        if (/calendar|lich/.test(cls)) {
            return '✦ AI đánh dấu ngày cưới lên tờ lịch tháng';
        }
        if (/countdown|radio/.test(cls)) {
            return '✦ AI khởi động bộ đếm ngược ngày chung đôi';
        }
        if (/map|bando/.test(cls)) {
            return '✦ AI ghim tọa độ & bản đồ chỉ đường';
        }
        if (/rsvp|form/.test(cls) || el.tagName === 'FORM') {
            return '✦ AI tạo biểu mẫu xác nhận tham dự (RSVP)';
        }
        if (/qr|gift|mung/.test(cls)) {
            return '✦ AI thiết kế Hộp Mừng Cưới VietQR';
        }
        if (/dress|swatch|tem/.test(cls)) {
            return '✦ AI phối bảng màu Dresscode khách mời';
        }
        if (/signature|wish|guestbook/.test(cls)) {
            return '✦ AI khởi tạo Sổ Ký Tên & Lưu Bút';
        }
        return `✦ AI kiến tạo: ${ruleInfo.title}`;
    };

    /* =========================================================================
     * 4. CÁC HÀM TRÌNH DIỄN HIỆU ỨNG AI (BLUEPRINT GHOST, STREAMING, DIFFUSION...)
     * ========================================================================= */
    const createBlueprintGhost = (ghostType, label) => {
        const ghost = document.createElement('div');
        ghost.id = 'mayhenAiWireframeGhost';
        ghost.setAttribute('aria-hidden', 'true');

        let innerBody = '';
        if (ghostType === 'media') {
            innerBody = `<div class="mayhen_ghost_media_box"><span>✦ AI Diffusion Canvas</span></div>`;
        } else if (ghostType === 'grid' || ghostType === 'card') {
            innerBody = `
                <div class="mayhen_ghost_grid_pair">
                    <div class="mayhen_ghost_grid_cell"></div>
                    <div class="mayhen_ghost_grid_cell"></div>
                </div>
            `;
        } else {
            innerBody = `
                <div class="mayhen_ghost_skel">
                    <div class="mayhen_ghost_bar is-title"></div>
                    <div class="mayhen_ghost_bar is-mid"></div>
                    <div class="mayhen_ghost_bar is-short"></div>
                </div>
            `;
        }

        ghost.innerHTML = `
            <div class="mayhen_ghost_badge">${label}</div>
            ${innerBody}
        `;
        return ghost;
    };

    const playTokenStreamAnimation = async (el, durationMs) => {
        const targetNode = (el.children.length === 1 && canSafelyTokenStream(el.children[0])) ? el.children[0] : el;
        const originalHtml = targetNode.innerHTML;
        const fullText = (targetNode.textContent || '').replace(/\s+/g, ' ').trim();
        if (!fullText) return;

        el.classList.add('mayhen_ai_streaming_host');
        const words = fullText.split(' ');
        const totalChunks = words.length <= 6 ? Math.min(fullText.length, 24) : words.length;
        const stepDelay = Math.max(16, Math.min(44, Math.round(durationMs / Math.max(1, totalChunks))));

        const textSpan = document.createElement('span');
        const caret = document.createElement('span');
        caret.className = 'mayhen_ai_caret';
        targetNode.textContent = '';
        targetNode.appendChild(textSpan);
        targetNode.appendChild(caret);

        if (words.length <= 6) {
            const stride = Math.max(1, Math.ceil(fullText.length / totalChunks));
            for (let i = stride; i <= fullText.length; i += stride) {
                textSpan.textContent = fullText.slice(0, i);
                await sleep(stepDelay);
            }
            textSpan.textContent = fullText;
        } else {
            let built = '';
            for (let i = 0; i < words.length; i++) {
                built += (i === 0 ? '' : ' ') + words[i];
                textSpan.textContent = built;
                await sleep(stepDelay);
            }
        }

        await sleep(90);
        // Khôi phục nguyên vẹn DOM gốc (giữ đúng thẻ con, <br>, data-sync-target, font)
        targetNode.innerHTML = originalHtml;
        el.classList.remove('mayhen_ai_streaming_host');
    };

    const animateSingleBlock = async (block, timing) => {
        const el = block.el;
        if (!el || !el.isConnected) return;

        // Hiện khối (gỡ display: none) và chạy đúng chủng hiệu ứng AI
        el.classList.remove('mayhen_ai_block_pending', 'mayhen_ai_cell_pending');
        markVisibleRecursively(el);

        await smoothScrollToTarget(el, 0.36);

        // Trường hợp là lưới / hàng ngang nhiều cột: giữ bố cục ổn định rồi nở tuần tự từng ô con!
        if (block.cells && block.cells.length >= 2) {
            const cellAnimClass =
                block.kind === 'diffusion'
                    ? 'mayhen_ai_anim_diffusion'
                    : block.kind === 'bloom'
                        ? 'mayhen_ai_anim_bloom'
                        : 'mayhen_ai_anim_blueprint';

            const staggerGap = Math.max(65, Math.min(130, Math.round(timing.blockMs / Math.min(block.cells.length, 6))));
            const prisms = [];

            for (let i = 0; i < block.cells.length; i++) {
                const cell = block.cells[i];
                cell.classList.remove('mayhen_ai_cell_pending', 'mayhen_ai_block_pending');
                cell.classList.add(cellAnimClass);
                markVisibleRecursively(cell);
                if (block.kind === 'diffusion' && i < 6) {
                    const p = attachPrismSafely(cell);
                    if (p) prisms.push(p);
                }
                if (i < block.cells.length - 1) {
                    await sleep(staggerGap);
                }
            }
            await sleep(Math.max(260, Math.round(timing.blockMs * 0.65)));
            prisms.forEach(cleanupPrism);
            block.cells.forEach((cell) => {
                cell.classList.remove('mayhen_ai_anim_diffusion', 'mayhen_ai_anim_bloom', 'mayhen_ai_anim_blueprint');
            });
            return;
        }

        // Trường hợp 1 khối đơn lẻ
        if (block.kind === 'stream') {
            await playTokenStreamAnimation(el, Math.max(300, Math.min(540, timing.blockMs)));
            return;
        }

        const classMap = {
            diffusion: 'mayhen_ai_anim_diffusion',
            blueprint: 'mayhen_ai_anim_blueprint',
            line: 'mayhen_ai_anim_line',
            bloom: 'mayhen_ai_anim_bloom',
            curtain: 'mayhen_ai_anim_curtain',
        };
        const animClass = classMap[block.kind] || 'mayhen_ai_anim_curtain';
        el.classList.add(animClass);

        const prismHandle = (block.kind === 'diffusion' || block.kind === 'blueprint')
            ? attachPrismSafely(el)
            : null;

        await sleep(Math.max(260, timing.blockMs));

        cleanupPrism(prismHandle);
        el.classList.remove(animClass);
    };

    /* =========================================================================
     * 5. PHÂN TÍCH PHÁC THẢO ĐẦU TRANG TRỐNG (AI THINKING PRELUDE)
     * ========================================================================= */
    const runAiThinkingPrelude = async (sectionCount) => {
        const card = document.createElement('div');
        card.id = 'mayhenAiPreludeCard';
        card.innerHTML = `
            <div class="mayhen_prelude_head">
                <span class="mayhen_prelude_pulse"></span>
                <span>Mây Hẹn AI Atelier • Đang khởi tạo từ bản trống</span>
            </div>
            <div class="mayhen_prelude_steps">
                <div class="mayhen_prelude_line" data-p="1"><span class="chk">✓</span><span>Phân tích tên đôi uyên ương, ngày cưới &amp; sắc thái chủ đạo</span></div>
                <div class="mayhen_prelude_line" data-p="2"><span class="chk">✓</span><span>Thiết lập hệ lưới tỷ lệ vàng cho ${sectionCount} phân mục chuẩn mực</span></div>
                <div class="mayhen_prelude_line" data-p="3"><span class="chk">✦</span><span>Bắt đầu vẽ khung, khuếch tán ảnh &amp; viết từng nét chữ...</span></div>
            </div>
        `;
        document.body.insertBefore(card, document.body.firstChild);
        activeAiAnchorEl = card;

        const lines = card.querySelectorAll('.mayhen_prelude_line');
        for (let i = 0; i < lines.length; i++) {
            await sleep(240);
            lines[i].classList.add('is-shown');
        }
        await sleep(420);
        card.classList.add('is-collapsing');
        await sleep(440);
        if (card.parentNode) card.remove();
    };

    /* =========================================================================
     * 6. DỌN DẸP SẠCH SẼ 100% DOM SAU KHI HOÀN TẤT
     * ========================================================================= */
    const cleanupAllCraftingArtifacts = (keepPrunedHidden = false) => {
        stopScrollUnlockGuard();
        document.documentElement.classList.remove(
            'mayhen_is_crafting',
            'mayhen_crafting_preparing',
            'mayhen_crafting_expand_preparing'
        );
        document.body?.classList.remove('mayhen_is_crafting', 'mayhen_ai_canvas_grid');

        const initialStyle = document.getElementById('mayhenCraftingInitialCurtainStyles');
        if (initialStyle && initialStyle.parentNode) {
            initialStyle.remove();
        }

        document.querySelectorAll('.mayhen_crafting_section_waiting').forEach((sec) => {
            if (keepPrunedHidden && sec.dataset.mayhenPruned === '1') return;
            sec.classList.remove('mayhen_crafting_section_waiting');
        });
        document.querySelectorAll('.mayhen_ai_block_pending, .mayhen_ai_cell_pending').forEach((el) => {
            el.classList.remove('mayhen_ai_block_pending', 'mayhen_ai_cell_pending');
            markVisibleRecursively(el);
        });
        document.querySelectorAll('.sg-hien, .mayhen_invitation_reveal').forEach((el) => {
            el.classList.add('mayhen_invitation_visible', 'is-visible', 'da-hien');
        });
        document.querySelectorAll(
            '#mayhenAiPreludeCard, #mayhenAiWireframeGhost, .mayhen_ai_section_ribbon, .mayhen_ai_prism_sweep'
        ).forEach((n) => n.remove());

        removeFloatingHud();
    };

    /* =========================================================================
     * 7. ĐỘNG CƠ CHÍNH: CHẠY TUẦN TỰ CÁC SECTION (FULL CRAFTING & EXPAND 7→10)
     * ========================================================================= */
    const runCraftingSequence = async (targetSections, options = {}) => {
        const mode = options.mode || 'full'; // 'full' | 'expand_10'
        const totalTargetMs = mode === 'expand_10' ? 4800 : 19500;
        let isCompleted = false;

        if (isReducedMotion) {
            liftCurtain();
            cleanupAllCraftingArtifacts();
            postToParent({
                type: mode === 'expand_10' ? 'MAYHEN_AI_TRANSITION_COMPLETE' : 'MAYHEN_CRAFTING_COMPLETE',
                mode,
            });
            return;
        }

        ensureV11Styles();
        bindUserScrollDetection();
        startScrollUnlockGuard();

        document.documentElement.classList.add('mayhen_is_crafting');
        document.body.classList.add('mayhen_is_crafting');
        if (mode === 'full') {
            document.body.classList.add('mayhen_ai_canvas_grid');
        }

        // BƯỚC 1: Chuẩn bị toàn bộ section & khối con, ẩn 100% trước khi mở rèm
        const preparedPlan = [];
        let totalBlocksCount = 0;

        targetSections.forEach((secInfo) => {
            // Tạm hiện section để đo layout multi-column chính xác? Không cần nếu không display:none;
            // ở full crafting, html.mayhen_crafting_preparing đang giữ opacity:0 nên computedStyle vẫn chính xác 100%!
            // Ở expand_10, ta gỡ mayhen_crafting_expand_preparing ngay sau khi ẩn xong khối con.
            const blocks = collectAiBlocksForSection(secInfo.el, secInfo);
            blocks.forEach((b) => {
                b.el.classList.add('mayhen_ai_block_pending');
                if (b.cells) {
                    b.cells.forEach((c) => c.classList.add('mayhen_ai_cell_pending'));
                }
            });
            secInfo.el.classList.add('mayhen_crafting_section_waiting');
            if (secInfo.trailingDivider) {
                secInfo.trailingDivider.classList.add('mayhen_crafting_section_waiting');
            }
            totalBlocksCount += blocks.length;
            preparedPlan.push({ secInfo, blocks });
        });

        // Gỡ lớp preparing đầu trang sau khi mọi section & khối con đã bị khóa ẩn tuyệt đối
        document.documentElement.classList.remove('mayhen_crafting_preparing', 'mayhen_crafting_expand_preparing');
        ensureFloatingHud('craft');

        if (mode === 'full') {
            liftCurtain();
            postToParent({
                type: 'MAYHEN_CRAFTING_STEP',
                section: 'prelude',
                sectionTitle: 'Khởi tạo bản thiết kế AI',
                detailTitle: '✦ AI đang phân tích phong cách & bố cục...',
                step: 1,
                total: Math.max(1, totalBlocksCount + preparedPlan.length),
                percent: 4,
                mode,
            });
            updateFloatingHud('✦ AI đang khởi tạo từ bản trống...', '4%', 'craft');
            await runAiThinkingPrelude(preparedPlan.length);
        }

        if (preparedPlan.length === 0) {
            cleanupAllCraftingArtifacts();
            postToParent({
                type: mode === 'expand_10' ? 'MAYHEN_AI_TRANSITION_COMPLETE' : 'MAYHEN_CRAFTING_COMPLETE',
                mode,
            });
            return;
        }

        // Tính nhịp động chuẩn hóa theo tổng số khối để đạt đúng tổng thời lượng mượt (~19.5s full / ~4.8s expand)
        const totalSteps = totalBlocksCount + preparedPlan.length;
        const avgPerStepMs = Math.round(totalTargetMs / Math.max(1, totalSteps));
        const timing = {
            ghostMs: Math.max(200, Math.min(340, Math.round(avgPerStepMs * 0.72))),
            blockMs: Math.max(260, Math.min(540, Math.round(avgPerStepMs * 0.85))),
            pauseMs: Math.max(55, Math.min(150, Math.round(avgPerStepMs * 0.22))),
        };

        // Watchdog an toàn chống kẹt tuyệt đối
        const watchdogTimer = window.setTimeout(() => {
            if (!isCompleted) {
                isCompleted = true;
                cleanupAllCraftingArtifacts();
                postToParent({
                    type: mode === 'expand_10' ? 'MAYHEN_AI_TRANSITION_COMPLETE' : 'MAYHEN_CRAFTING_COMPLETE',
                    mode,
                });
            }
        }, mode === 'expand_10' ? 22000 : 65000);

        let completedSteps = 0;

        try {
            for (let sIdx = 0; sIdx < preparedPlan.length; sIdx++) {
                if (isCompleted) break;
                const { secInfo, blocks } = preparedPlan[sIdx];
                const secEl = secInfo.el;

                // Hiện khung phác thảo AI (Blueprint Wireframe Ghost) ngay vị trí section sắp sinh ra
                const ghost = createBlueprintGhost(secInfo.ghostType, secInfo.sketchLabel);
                secEl.parentNode?.insertBefore(ghost, secEl);
                activeAiAnchorEl = ghost;

                completedSteps++;
                const secPct = Math.min(98, Math.max(5, Math.round((completedSteps / totalSteps) * 100)));
                const secStatusText = mode === 'expand_10'
                    ? `✦ AI mở rộng mục ${sIdx + 1}/${preparedPlan.length}: ${secInfo.title}`
                    : secInfo.sketchLabel;

                updateFloatingHud(secStatusText, `${secPct}%`, 'craft');
                postToParent({
                    type: 'MAYHEN_CRAFTING_STEP',
                    section: secInfo.key,
                    sectionTitle: secInfo.title,
                    detailTitle: secStatusText,
                    step: completedSteps,
                    total: totalSteps,
                    percent: secPct,
                    mode,
                });

                await smoothScrollToTarget(ghost, 0.34);
                await sleep(timing.ghostMs);

                // Gỡ ghost và mở Section (lúc này toàn bộ khối con bên trong VẪN đang display: none -> 0 khung rỗng!)
                if (ghost.parentNode) ghost.remove();
                secEl.classList.remove('mayhen_crafting_section_waiting');

                // Gắn dải nhãn AI ngắn phía trên section đang dựng
                const ribbon = document.createElement('div');
                ribbon.className = 'mayhen_ai_section_ribbon';
                ribbon.textContent = mode === 'expand_10'
                    ? `✦ AI đang bổ sung: ${secInfo.title}`
                    : `✦ Đang kiến tạo: ${secInfo.title}`;
                secEl.insertBefore(ribbon, secEl.firstChild);

                // Sinh từng khối con lần lượt bằng 6 loại hiệu ứng AI đa dạng
                for (let bIdx = 0; bIdx < blocks.length; bIdx++) {
                    if (isCompleted) break;
                    const block = blocks[bIdx];
                    completedSteps++;
                    const pct = Math.min(99, Math.max(6, Math.round((completedSteps / totalSteps) * 100)));

                    updateFloatingHud(block.label, `${pct}%`, 'craft');
                    postToParent({
                        type: 'MAYHEN_CRAFTING_STEP',
                        section: secInfo.key,
                        sectionTitle: secInfo.title,
                        detailTitle: block.label,
                        step: completedSteps,
                        total: totalSteps,
                        percent: pct,
                        mode,
                    });

                    await animateSingleBlock(block, timing);
                    if (timing.pauseMs > 0 && bIdx < blocks.length - 1) {
                        await sleep(timing.pauseMs);
                    }
                }

                // Hiện vạch chia ngăn cách sau khi section hoàn tất
                if (secInfo.trailingDivider) {
                    secInfo.trailingDivider.classList.remove('mayhen_crafting_section_waiting');
                    secInfo.trailingDivider.classList.add('mayhen_ai_anim_line');
                    setTimeout(() => secInfo.trailingDivider?.classList.remove('mayhen_ai_anim_line'), 460);
                }

                if (ribbon.parentNode) ribbon.remove();
                await sleep(110);
            }
        } catch (err) {
            console.warn('[MayHen AI Presenter V11] Fallback:', err);
        }

        window.clearTimeout(watchdogTimer);
        if (isCompleted) return;
        isCompleted = true;

        updateFloatingHud(
            mode === 'expand_10' ? '✦ Đã mở rộng trọn bộ 10 mục!' : '✦ Thiệp cưới độc bản đã hoàn tất!',
            '100%',
            'craft'
        );

        await sleep(340);
        cleanupAllCraftingArtifacts();

        postToParent({
            type: mode === 'expand_10' ? 'MAYHEN_AI_TRANSITION_COMPLETE' : 'MAYHEN_CRAFTING_COMPLETE',
            mode,
            total: totalSteps,
        });

        // Sau khi tạo mới từ đầu xong, nếu người dùng không tự cuộn nơi khác thì lướt êm về đầu trang bìa
        if (mode === 'full' && autoFollow) {
            setTimeout(() => {
                if (autoFollow) {
                    lastProgrammaticScrollAt = Date.now();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }
            }, 320);
        }
    };

    /* =========================================================================
     * 8. CHẾ ĐỘ AI THU GỌN (10 → 7 MỤC SURGICAL PRUNE / DISSOLVE TRỰC TIẾP)
     * ========================================================================= */
    let isPruningActive = false;

    const runAiPruneToSeven = async () => {
        if (isPruningActive) return;
        isPruningActive = true;

        ensureV11Styles();
        bindUserScrollDetection();
        startScrollUnlockGuard();
        setAutoFollowState(true);

        const allSections = discoverAllInvitationSections();
        const extraTargets = allSections.filter((s) => {
            if (EXTRA_TEN_KEYS.has(s.key)) return true;
            if (!CORE_SEVEN_KEYS.has(s.key)) {
                const raw = (s.el.getAttribute('data-mayhen-section') || s.el.className || '').toLowerCase();
                return /dress|gift|qr|ending|rsvp|signature|wish|guestbook|thank/.test(raw);
            }
            return false;
        });

        if (extraTargets.length === 0) {
            stopScrollUnlockGuard();
            isPruningActive = false;
            postToParent({ type: 'MAYHEN_AI_PRUNE_COMPLETE', removedCount: 0, fallbackReload: true });
            return;
        }

        if (isReducedMotion) {
            extraTargets.forEach((item) => {
                item.el.style.display = 'none';
                item.el.dataset.mayhenPruned = '1';
                if (item.trailingDivider) item.trailingDivider.style.display = 'none';
            });
            stopScrollUnlockGuard();
            isPruningActive = false;
            postToParent({ type: 'MAYHEN_AI_PRUNE_COMPLETE', removedCount: extraTargets.length });
            return;
        }

        ensureFloatingHud('prune');

        for (let i = 0; i < extraTargets.length; i++) {
            const target = extraTargets[i];
            const el = target.el;
            const pct = Math.round(((i + 0.35) / extraTargets.length) * 100);
            const label = `✦ AI đang thu gọn (${i + 1}/${extraTargets.length}): ${target.title}`;

            updateFloatingHud(label, `${pct}%`, 'prune');
            postToParent({
                type: 'MAYHEN_AI_PRUNE_STEP',
                section: target.key,
                sectionTitle: target.title,
                detailTitle: label,
                percent: pct,
            });

            await smoothScrollToTarget(el, 0.25);

            // Chụp chiều cao thực để thu gọn mượt mà về 0px
            const startHeight = Math.max(el.scrollHeight, el.getBoundingClientRect().height, 120);
            el.style.maxHeight = `${startHeight}px`;
            el.classList.add('mayhen_ai_prune_target');

            // Chèn lớp quét laser thu gọn
            const overlay = document.createElement('div');
            overlay.className = 'mayhen_ai_prune_overlay';
            overlay.innerHTML = `
                <div class="mayhen_ai_prune_laser"></div>
                <span class="mayhen_ai_prune_tag">✦ Đang thu gọn: ${target.title}</span>
            `;
            el.appendChild(overlay);

            await sleep(660);

            // Tan biến & thu gọn chiều cao mượt mà
            el.classList.add('mayhen_ai_prune_dissolving');
            el.style.maxHeight = '0px';
            el.style.paddingTop = '0px';
            el.style.paddingBottom = '0px';
            el.style.marginTop = '0px';
            el.style.marginBottom = '0px';

            if (target.trailingDivider) {
                target.trailingDivider.style.transition = 'opacity 0.28s ease';
                target.trailingDivider.style.opacity = '0';
            }

            await sleep(460);

            if (overlay.parentNode) overlay.remove();
            el.style.display = 'none';
            el.dataset.mayhenPruned = '1';
            if (target.trailingDivider) {
                target.trailingDivider.style.display = 'none';
            }

            const donePct = Math.round(((i + 1) / extraTargets.length) * 100);
            postToParent({
                type: 'MAYHEN_AI_PRUNE_STEP',
                section: target.key,
                sectionTitle: target.title,
                detailTitle: `✓ Đã tinh gọn: ${target.title}`,
                percent: donePct,
            });
            await sleep(130);
        }

        updateFloatingHud('✦ Đã tinh gọn hoàn tất — 7 mục trọng tâm!', '100%', 'craft');
        await sleep(520);
        removeFloatingHud();
        stopScrollUnlockGuard();
        isPruningActive = false;

        postToParent({
            type: 'MAYHEN_AI_PRUNE_COMPLETE',
            removedCount: extraTargets.length,
        });
    };

    /* =========================================================================
     * 9. LIVE AI COPY STREAMING (KHI BẤM "✦ AI VIẾT LẠI") & COLOR WAVE
     * ========================================================================= */
    const runLiveAiCopyStream = async (copy) => {
        if (!copy || typeof copy !== 'object') return;
        ensureV11Styles();
        bindUserScrollDetection();
        setAutoFollowState(true);

        const fieldPairs = [
            { target: 'story_title', value: copy.story_title },
            { target: 'couple_quote', value: copy.couple_quote },
            { target: 'story_content', value: copy.story_content },
        ].filter((f) => typeof f.value === 'string' && f.value.trim() !== '');

        const storySec = document.querySelector('[data-mayhen-section*="story"], .mayhen_invitation_story');
        if (storySec) {
            await smoothScrollToTarget(storySec, 0.22);
        }

        ensureFloatingHud('craft');
        updateFloatingHud('✦ AI đang chắp bút lời ngỏ mới...', 'AI', 'craft');

        let updatedAny = false;
        for (const pair of fieldPairs) {
            const nodes = document.querySelectorAll(`[data-sync-target="${pair.target}"]`);
            for (const node of nodes) {
                updatedAny = true;
                await smoothScrollToTarget(node, 0.34);
                if (isReducedMotion) {
                    node.textContent = pair.value;
                    continue;
                }
                node.classList.add('mayhen_ai_streaming_host');
                const words = pair.value.trim().split(/\s+/);
                const textSpan = document.createElement('span');
                const caret = document.createElement('span');
                caret.className = 'mayhen_ai_caret';
                node.textContent = '';
                node.appendChild(textSpan);
                node.appendChild(caret);

                let built = '';
                const stepMs = Math.max(18, Math.min(48, Math.round(620 / Math.max(1, words.length))));
                for (let i = 0; i < words.length; i++) {
                    built += (i === 0 ? '' : ' ') + words[i];
                    textSpan.textContent = built;
                    await sleep(stepMs);
                }
                await sleep(100);
                node.textContent = pair.value.trim();
                node.classList.remove('mayhen_ai_streaming_host');
            }
        }

        updateFloatingHud('✦ AI đã hoàn tất lời ngỏ mới!', '✓', 'craft');
        await sleep(550);
        removeFloatingHud();
        postToParent({ type: 'MAYHEN_AI_COPY_STREAM_DONE', updatedAny });
    };

    const runColorWaveEffect = async () => {
        if (isReducedMotion) {
            cleanupAllCraftingArtifacts();
            return;
        }
        ensureV11Styles();
        const wave = document.createElement('div');
        wave.className = 'mayhen_ai_color_wave';
        document.body.appendChild(wave);
        await sleep(740);
        if (wave.parentNode) wave.remove();
        cleanupAllCraftingArtifacts();
    };

    const runSectionRecraft = async (sectionKey) => {
        ensureV11Styles();
        bindUserScrollDetection();
        startScrollUnlockGuard();
        liftCurtain();
        document.documentElement.classList.remove('mayhen_crafting_preparing');

        const all = discoverAllInvitationSections();
        const found = all.find((s) => s.key === sectionKey);
        if (!found) {
            cleanupAllCraftingArtifacts();
            postToParent({ type: 'MAYHEN_SECTION_CRAFT_COMPLETE', section: sectionKey });
            return;
        }

        await runCraftingSequence([found], { mode: 'expand_10' });
        postToParent({ type: 'MAYHEN_SECTION_CRAFT_COMPLETE', section: sectionKey });
    };

    /* =========================================================================
     * 10. LẮNG NGHE LỆNH TỪ WORKBENCH CHA (POSTMESSAGE BRIDGE)
     * ========================================================================= */
    window.addEventListener('message', (e) => {
        if (!e.data || typeof e.data !== 'object') return;
        if (e.origin && e.origin !== window.location.origin) return;

        if (e.data.type === 'MAYHEN_SCROLL_TO_SECTION') {
            const sec = String(e.data.section || '').toLowerCase();
            const rule = SECTION_RULES.find((r) => r.key === sec);
            const targetEl = document.querySelector(`[data-curated-section="${sec}"]`)
                || document.querySelector(`[data-mayhen-section*="${sec}"]`)
                || (rule ? document.querySelector(rule.container) : null);
            if (targetEl) {
                forceUnlockDocumentScroll();
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            return;
        }

        if (e.data.type === 'MAYHEN_GET_VISIBLE_SECTIONS') {
            const sections = discoverAllInvitationSections()
                .filter((s) => window.getComputedStyle(s.el).display !== 'none')
                .map((s) => s.key);
            postToParent({ type: 'MAYHEN_VISIBLE_SECTIONS', sections });
            return;
        }

        if (e.data.type === 'MAYHEN_AI_PRUNE_TO_SEVEN') {
            runAiPruneToSeven();
            return;
        }

        if (e.data.type === 'MAYHEN_AI_STREAM_COPY') {
            runLiveAiCopyStream(e.data.copy);
            return;
        }

        if (e.data.type === 'MAYHEN_AI_COLOR_WAVE') {
            runColorWaveEffect();
        }
    });

    /* =========================================================================
     * 11. KHỞI CHẠY THEO CHẾ ĐỘ URL
     * ========================================================================= */
    const bootPresenter = () => {
        // Mở khóa cuộn cơ bản trong môi trường xem thử nhúng
        forceUnlockDocumentScroll();

        if (recraftSectionKey) {
            runSectionRecraft(recraftSectionKey);
            return;
        }

        if (craftingMode === 'color_wave') {
            runColorWaveEffect();
            return;
        }

        if (craftingMode === 'expand_10') {
            const allSections = discoverAllInvitationSections();
            const prevSet = new Set(prevSectionsParam.length > 0 ? prevSectionsParam : Array.from(CORE_SEVEN_KEYS));
            const newSections = allSections.filter((s) => !prevSet.has(s.key));
            // Bảo đảm nếu không khớp prev_sections thì fallback lấy đúng 3 mục mở rộng
            const targets = newSections.length > 0
                ? newSections
                : allSections.filter((s) => EXTRA_TEN_KEYS.has(s.key));

            if (targets.length > 0) {
                runCraftingSequence(targets, { mode: 'expand_10' });
            } else {
                cleanupAllCraftingArtifacts();
                postToParent({ type: 'MAYHEN_AI_TRANSITION_COMPLETE', mode: 'expand_10' });
            }
            return;
        }

        if (isFullCrafting) {
            postToParent({ type: 'MAYHEN_CRAFTING_READY_HANDSHAKE' });
            const allSections = discoverAllInvitationSections();
            runCraftingSequence(allSections, { mode: 'full' });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootPresenter, { once: true });
    } else {
        bootPresenter();
    }
})();

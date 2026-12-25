@php
    $isPublicGuest = !empty($isPublicInvitationRoute) && empty($isOwner);
    $isEmbed = ($isEmbed ?? false)
        || request()->boolean('embed')
        || request()->boolean('in_modal')
        || in_array(request()->query('mode'), ['editor', 'showcase', 'home', 'preview_card', 'iframe']);
    // Khóa bảo mật Studio V3: Khách xem link công khai (/thiep/{slug}) không bao giờ kích hoạt chế độ Studio Editor hay đọc draft_config
    $isStudioEditorMode = !$isPublicGuest && (!empty($isStudioEditor) || request()->query('mode') === 'editor');

    $publishedInvConfig = (isset($invitation) && is_array($invitation->custom_config))
        ? $invitation->custom_config
        : (isset($invitation) ? (json_decode((string) ($invitation->custom_config ?? '{}'), true) ?: []) : []);
    $draftInvConfig = ($isStudioEditorMode && isset($invitation) && ($invitation->isOwner() || (auth()->check() && auth()->user()->isAdmin())))
        ? (is_array($invitation->draft_config) ? $invitation->draft_config : (json_decode((string) ($invitation->draft_config ?? '{}'), true) ?: []))
        : [];

    $invConfig = !empty($draftInvConfig) ? array_merge($publishedInvConfig, $draftInvConfig) : $publishedInvConfig;
    if (!empty($draftInvConfig['visual_editor']) && is_array($draftInvConfig['visual_editor'])) {
        $invConfig['visual_editor'] = \App\Services\VisualEditorSanitizerService::sanitizeAndMerge(
            is_array($publishedInvConfig['visual_editor'] ?? null) ? $publishedInvConfig['visual_editor'] : [],
            $draftInvConfig['visual_editor']
        );
    } elseif (!empty($invConfig['visual_editor']) && is_array($invConfig['visual_editor'])) {
        $invConfig['visual_editor'] = \App\Services\VisualEditorSanitizerService::sanitize($invConfig['visual_editor']);
    }

    // Trang công khai: chỉ xuất đúng các khóa giao diện mà invitation-config.js đọc.
    // custom_config còn chứa mật khẩu thiệp, PIN điểm danh… tuyệt đối không in ra HTML.
    $clientConfig = array_intersect_key($invConfig, array_flip(['theme', 'wax_seal', 'sections_hidden', 'sections_order', 'visual_editor']));
    $brandName = \App\Models\PlatformSetting::getBrandName();
    // INV-39: xem thử mẫu (chưa gắn thiệp thật) phải ghi rõ là xem thử, không mang tên cô dâu chú rể giả.
    $showcaseTitle = request()->routeIs('templates.preview') && empty($invitation) && isset($template)
        ? 'Xem thử: "'.$template->name.'" | '.$brandName
        : null;
    $colorTheme = $invConfig['color_theme'] ?? ($invConfig['curated_layout']['palette'] ?? request()->query('palette', ''));
    $isFullCrafting = request()->boolean('crafting');
    $craftingMode = (string) request()->query('crafting_mode', '');
    $isAnyCrafting = $isFullCrafting || $craftingMode !== '' || request()->filled('recraft_section');
    $currentLocale = \App\Services\MultilingualInvitationService::resolveLocale(
        request()->query('lang', request()->cookie('mayhen_locale')),
        $invitation ?? null
    );
@endphp
<!DOCTYPE html>
<html lang="{{ $currentLocale }}" class="@yield('html_class') {{ $isEmbed ? 'mayhen_embed_mode mayhen_template_auto_opened' : '' }} {{ $isAnyCrafting ? 'mayhen_is_crafting' : '' }} {{ $isFullCrafting ? 'mayhen_crafting_preparing' : '' }} {{ $craftingMode === 'expand_10' ? 'mayhen_crafting_expand_preparing' : '' }} {{ !empty($colorTheme) ? 'mayhen_palette_' . $colorTheme : '' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="application-name" content="{{ $brandName }}">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    @if($showcaseTitle)
        <title>{{ $showcaseTitle }}</title>
    @else
        <title>@yield('title', $pageTitle ?? $brandName)</title>
    @endif
    <meta name="robots" content="noindex, nofollow">
    @hasSection('meta_description')
        <meta name="description" content="@yield('meta_description')">
    @elseif(!empty($metaDescription))
        <meta name="description" content="{{ $metaDescription }}">
    @endif

    {{-- Dynamic Open Graph & Rich Social Link Preview (Section 27 Master PRD V3) --}}
    @php
        $resolvedOgImage = $ogImage ?? (isset($invitation) && $invitation->slug ? route('invitation.share_card', $invitation->slug) : null);
    @endphp
    <meta property="og:site_name" content="{{ $brandName }} (mayhen.vn)">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $showcaseTitle ?? $ogTitle ?? $pageTitle ?? $brandName }}">
    <meta property="og:description" content="{{ $ogDescription ?? ($metaDescription ?? 'Thiệp cưới online tinh tế và trang trọng từ ' . $brandName . '.') }}">
    @if(!empty($resolvedOgImage))
        <meta property="og:image" content="{{ $resolvedOgImage }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:type" content="image/svg+xml">
    @endif
    <meta property="og:url" content="{{ $ogUrl ?? url()->current() }}">

    {{-- Twitter Cards --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $showcaseTitle ?? $ogTitle ?? $pageTitle ?? $brandName }}">
    <meta name="twitter:description" content="{{ $ogDescription ?? ($metaDescription ?? 'Thiệp cưới online tinh tế và trang trọng từ ' . $brandName . '.') }}">
    @if(!empty($resolvedOgImage))
        <meta name="twitter:image" content="{{ $resolvedOgImage }}">
    @endif

    {{-- Favicon chuẩn Mây Hẹn --}}
    @include('client.components.favicon')

    {{-- Google Tag Manager (GTM — bỏ qua trong iframe xem thử/embed vì trang cha đã nạp GTM) --}}
    @unless($isEmbed)
        @include('client.components.gtm')
    @endunless

    {{-- CSS Reset Cốt Lõi: Full viền tuyệt đối, triệt tiêu 100% margin mặc định của trình duyệt --}}
    <style id="mayhen_invitation_base_reset">
        *, *::before, *::after {
            box-sizing: border-box;
        }
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100%;
            -webkit-text-size-adjust: 100%;
            box-sizing: border-box;
        }
        @if($isEmbed)
            html, body {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                overflow-x: hidden !important;
            }
            .mayhen_invitation_root,
            .mayhen_invitation_root--embed,
            [class*="mayhen_invitation_root"] {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                margin-left: 0 !important;
                margin-right: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
        @endif
    </style>

    {{-- Studio V3 Self-Hosted Vietnamese Font Registry & Overlay/Motion Runtime (100% Local, Zero CDN) --}}
    @if($isEmbed && ! $isStudioEditorMode)
        <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-fonts-v3.css') }}" media="print" onload="this.media='all'">
        <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-v3-runtime.css') }}" media="print" onload="this.media='all'">
    @else
        <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-fonts-v3.css') }}">
        <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-v3-runtime.css') }}">
    @endif
    @if($isEmbed)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                try {
                    document.querySelectorAll('audio').forEach(function (a) {
                        a.preload = 'none';
                    });
                    var imgs = document.querySelectorAll('img');
                    for (var i = 3; i < imgs.length; i++) {
                        if (!imgs[i].getAttribute('loading')) imgs[i].setAttribute('loading', 'lazy');
                        if (!imgs[i].getAttribute('decoding')) imgs[i].setAttribute('decoding', 'async');
                    }
                    if (window.parent && window.parent !== window) {
                        window.parent.postMessage({ type: 'MAYHEN_PREVIEW_DOM_READY' }, window.location.origin);
                    }
                } catch (e) {}
            }, { once: true });
        </script>
    @endif

    {{-- Typography Fonts của từng mẫu thiệp --}}
    @stack('fonts')

    {{-- Stylesheets của từng mẫu thiệp --}}
    @stack('styles')

    {{-- Typography tùy biến toàn thiệp đã lọc qua Allowlist (đặt SAU @stack('styles') để áp dụng cho mọi mẫu thiệp) --}}
    @php
        $tmplDefaultCfg = isset($template) && is_array($template->default_config) ? $template->default_config : [];
        $invExtra = isset($wedding) && is_array($wedding->extra_data) ? $wedding->extra_data : [];
        $v3GlobalStyle = is_array($invConfig['visual_editor']['global_style'] ?? null)
            ? $invConfig['visual_editor']['global_style']
            : [];

        $effectiveGlobalStyle = [
            'heading_font_id' => $v3GlobalStyle['heading_font_id']
                ?? ($invExtra['heading_font'] ?? ($tmplDefaultCfg['heading_font'] ?? null)),
            'body_font_id' => $v3GlobalStyle['body_font_id']
                ?? ($invExtra['body_font'] ?? ($tmplDefaultCfg['body_font'] ?? null)),
            'accent_font_id' => $v3GlobalStyle['accent_font_id']
                ?? ($invExtra['script_font'] ?? ($tmplDefaultCfg['script_font'] ?? null)),
        ];
        $globalTypographyCss = \App\Services\InvitationFontRegistryService::buildGlobalOverrideCss($effectiveGlobalStyle);
    @endphp
    @if($globalTypographyCss !== '')
        <style id="mayhenDynamicTemplateTypography">
            {!! $globalTypographyCss !!}
        </style>
    @endif

    {{-- PHÒNG VỆ HIỂN THỊ CHẾ ĐỘ KIẾN TẠO THIỆP AI V11 (ZERO HOLLOW FRAMES & FREE SCROLL - CRITICAL HEAD CSS) --}}
    @if($isAnyCrafting)
        <style id="mayhenCraftingInitialCurtainStyles">
            /* 1. Mở sẵn cánh cửa thiệp 3D & ẩn các dock/nút nhạc nổi không cần thiết khi AI kiến tạo */
            .mayhen_invitation_opening,
            .mayhen_invitation_sr_cua,
            .mayhen_invitation_music_dock,
            .mayhen_client_bottom_nav_wrapper,
            html.mayhen_is_crafting .mayhen_invitation_music_btn,
            html.mayhen_is_crafting .mayhen_invitation_audio_btn,
            html.mayhen_is_crafting [class*="music_btn"],
            html.mayhen_is_crafting [class*="music-btn"],
            html.mayhen_is_crafting [id*="musicBtn"],
            html.mayhen_is_crafting [id*="musicToggle"],
            html.mayhen_is_crafting [id*="audioToggle"] {
                display: none !important;
            }
            /* Mở khóa cuộn 100% khi AI đang tạo thiệp — chỉ đặt scroll container trên html, body để visible tránh lồng scrollbar */
            html.mayhen_is_crafting,
            html.mayhen_is_crafting.no-scroll,
            html.mayhen_is_crafting.is-locked,
            html.mayhen_is_crafting.mayhen_no_scroll,
            html.mayhen_is_crafting.sg-khoa,
            html.mayhen_is_crafting.w21-khoa {
                overflow-y: auto !important;
                overflow-x: hidden !important;
                height: auto !important;
                min-height: 100% !important;
                position: static !important;
                touch-action: pan-y !important;
                overscroll-behavior-y: contain;
                background-color: #FAF8F5 !important;
            }
            body.mayhen_is_crafting,
            body.mayhen_is_crafting.no-scroll,
            body.mayhen_is_crafting.is-locked,
            body.mayhen_is_crafting.mayhen_no_scroll,
            body.mayhen_is_crafting.sg-khoa,
            body.mayhen_is_crafting.w21-khoa {
                overflow-y: visible !important;
                overflow-x: clip !important;
                height: auto !important;
                min-height: 100% !important;
                position: static !important;
                touch-action: pan-y !important;
                background-color: #FAF8F5 !important;
            }
            /* Chống FOUC & chống lộ khung rỗng tuyệt đối trong chế độ tạo mới từ đầu */
            html.mayhen_crafting_preparing body > *:not(#mayhenCraftingCurtain),
            html.mayhen_crafting_preparing body .mayhen_invitation_root,
            html.mayhen_crafting_preparing body [class*="mayhen_invitation_root"],
            html.mayhen_crafting_preparing body .mayhen_invitation_section,
            html.mayhen_crafting_preparing body .mayhen_invitation_hero_card,
            html.mayhen_crafting_preparing body [data-mayhen-section],
            html.mayhen_crafting_preparing body .mayhen_invitation_reveal,
            html.mayhen_crafting_preparing body section {
                opacity: 0 !important;
                visibility: hidden !important;
            }
            /* Chống nhấp nháy 3 mục mở rộng khi chuyển từ 7 → 10 mục */
            html.mayhen_crafting_expand_preparing [data-mayhen-section*="dresscode"],
            html.mayhen_crafting_expand_preparing [data-mayhen-section*="gift"],
            html.mayhen_crafting_expand_preparing [data-mayhen-section*="ending"],
            html.mayhen_crafting_expand_preparing [data-mayhen-section*="rsvp"],
            html.mayhen_crafting_expand_preparing [data-mayhen-section*="signature"],
            html.mayhen_crafting_expand_preparing .mayhen_invitation_dresscode,
            html.mayhen_crafting_expand_preparing .mayhen_invitation_gift,
            html.mayhen_crafting_expand_preparing .mayhen_invitation_ending,
            html.mayhen_crafting_expand_preparing .mayhen_invitation_rsvp {
                display: none !important;
            }
            /* Khóa triệt để các section chưa tạo: TUYỆT ĐỐI KHÔNG HIỂN THỊ TRƯỚC */
            html.mayhen_is_crafting .mayhen_crafting_section_waiting,
            body.mayhen_is_crafting .mayhen_crafting_section_waiting {
                display: none !important;
                opacity: 0 !important;
                visibility: hidden !important;
                pointer-events: none !important;
                max-height: 0 !important;
                overflow: hidden !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            /* Khóa tuyệt đối mọi khối con chưa được AI sinh ra (không lộ viền/khung rỗng) */
            html.mayhen_is_crafting .mayhen_ai_block_pending,
            body.mayhen_is_crafting .mayhen_ai_block_pending {
                display: none !important;
            }
            html.mayhen_is_crafting .mayhen_ai_cell_pending,
            body.mayhen_is_crafting .mayhen_ai_cell_pending,
            html.mayhen_is_crafting .mayhen_crafting_unit.mayhen_is_hidden,
            body.mayhen_is_crafting .mayhen_crafting_unit.mayhen_is_hidden {
                opacity: 0 !important;
                visibility: hidden !important;
                pointer-events: none !important;
            }
            /* 2. MÀN KHỞI ĐỘNG AI NEURAL ATELIER (ZERO-FLASH INITIAL CURTAIN) */
            #mayhenCraftingCurtain {
                position: fixed;
                inset: 0;
                width: 100vw;
                height: 100vh;
                background:
                    radial-gradient(rgba(166, 134, 87, 0.14) 1px, transparent 1px),
                    radial-gradient(circle at 50% 38%, #FFFDF9 0%, #F4EDE4 100%);
                background-size: 20px 20px, 100% 100%;
                z-index: 999999;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 14px;
                transition: opacity 0.36s cubic-bezier(0.22, 1, 0.36, 1), visibility 0.36s ease;
                pointer-events: none;
            }
            #mayhenCraftingCurtain.is-hidden {
                opacity: 0 !important;
                visibility: hidden !important;
            }
            .mayhen_curtain_orb {
                position: relative;
                width: 58px;
                height: 58px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .mayhen_curtain_ring {
                position: absolute;
                inset: 0;
                border-radius: 50%;
                border: 1.5px solid rgba(197, 168, 128, 0.28);
                border-top-color: #A68657;
                border-right-color: #D4AF6A;
                animation: mayhenOrbSpin 1.3s linear infinite;
            }
            .mayhen_curtain_crest {
                font-size: 22px;
                color: #9C7A4A;
                line-height: 1;
                animation: mayhenCrestPulse 1.8s infinite ease-in-out;
            }
            .mayhen_curtain_brand {
                font-family: 'Cormorant Garamond', 'Playfair Display', Georgia, serif;
                font-size: 19px;
                font-weight: 600;
                letter-spacing: 3.6px;
                color: #1F1D1A;
                text-transform: uppercase;
            }
            .mayhen_curtain_line {
                width: 52px;
                height: 1px;
                background: linear-gradient(90deg, transparent, #C5A880, transparent);
            }
            .mayhen_curtain_status {
                font-family: 'Inter', -apple-system, sans-serif;
                font-size: 11.5px;
                font-weight: 500;
                letter-spacing: 0.6px;
                color: #6B6258;
                animation: mayhenTextBreathe 1.6s infinite ease-in-out;
            }
            @keyframes mayhenOrbSpin {
                to { transform: rotate(360deg); }
            }
            @keyframes mayhenCrestPulse {
                0%, 100% { transform: scale(0.9); opacity: 0.65; }
                50% { transform: scale(1.18); opacity: 1; filter: drop-shadow(0 0 10px rgba(197, 168, 128, 0.75)); }
            }
            @keyframes mayhenTextBreathe {
                0%, 100% { opacity: 0.55; }
                50% { opacity: 1; }
            }
        </style>
    @endif

    @php
        $isPreviewPage = ($isPreview ?? false) || request()->routeIs('templates.preview');
        $hideBottomNav = ($isEmbed ?? false) || request()->boolean('embed') || request()->has('hide_nav') || request()->has('in_modal') || request()->has('popup');
    @endphp

    {{-- Thanh điều hướng chân trang CSS (tự động nạp khi xem thử ở tab độc lập /xem-thu/{slug}) --}}
    @if ($isPreviewPage && !$hideBottomNav)
        <link rel="stylesheet" href="{{ asset_v('assets/client/css/components/bottom-nav.css') }}">
        <link rel="stylesheet" href="{{ asset_v('assets/client/css/components/chatbot.css') }}">
        <style id="mayhen_preview_bottom_nav_offset">
            body {
                padding-bottom: calc(74px + env(safe-area-inset-bottom, 0px)) !important;
            }
            @media (min-width: 860px) {
                body {
                    padding-bottom: 92px !important;
                }
            }
        </style>
    @endif

    {{-- Extra Styles / Code nhúng trong thẻ head --}}
    @yield('head_extra')

    @if(isset($noNavBottom) && $noNavBottom == true) 
        <style>
            .mayhen_client_bottom_nav_wrapper {
                display: none !important;
            }
        </style>
    @endif

    {{-- BỘ CHUYỂN ĐỔI BẢNG MÀU CHUẨN QUIET LUXURY (PALETTE THEME OVERRIDE - NẰM CUỐI THẺ HEAD ĐẢM BẢO ƯU TIÊN TUYỆT ĐỐI) --}}
    @if(!empty($colorTheme))
        <style id="mayhenPaletteThemeStyles">
            @if($colorTheme === 'ruby')
                /* BẢNG MÀU ĐỎ RƯỢU VANG & VÀNG ANTIQUE (ROYAL VELVET RUBY) */
                :root {
                    --mayhen-primary: #85182A !important;
                    --mayhen-bg-cream: #FAF7F2 !important;
                    --mayhen-bg-ivory: #FFFDF9 !important;
                    --mayhen-bg-sage-soft: #F9ECEE !important;
                    --mayhen-sage-light: #C97A88 !important;
                    --mayhen-sage-main: #85182A !important;
                    --mayhen-sage-dark: #5E0E1C !important;
                    --mayhen-forest-deep: #5E0E1C !important;
                    --mayhen-forest-ink: #3D0812 !important;
                    --mayhen-gold-antique: #CFA860 !important;
                    --mayhen-gold-light: #F4E2B8 !important;
                    --mayhen-gold-deep: #967332 !important;
                    --mayhen-text-main: #1F1D1A !important;
                    --mayhen-border-gold: rgba(207, 168, 96, 0.45) !important;
                    --mayhen-border-sage: rgba(133, 24, 42, 0.28) !important;
                    --mayhen-invitation-accent: #85182A !important;
                    --mayhen-invitation-accent-bright: #9E1F34 !important;
                    --mayhen-invitation-accent-deep: #5E0E1C !important;
                    --mayhen-invitation-door-wine: #5E0E1C !important;
                    --mayhen-invitation-bg-crimson: #85182A !important;
                    --mayhen-invitation-bg-crimson-deep: #5E0E1C !important;
                }
                body.mayhen_invitation_body,
                html body {
                    background-color: #FAF7F2 !important;
                }
                .mayhen_invitation_hero_frame {
                    background: linear-gradient(145deg, #CFA860, #85182A) !important;
                }
                .mayhen_invitation_section--sage {
                    background: linear-gradient(180deg, #F9ECEE 0%, #FAF7F2 100%) !important;
                }
                .mayhen_invitation_hero_card {
                    background: rgba(255, 253, 249, 0.96) !important;
                    border-color: rgba(207, 168, 96, 0.55) !important;
                }
                .mayhen_invitation_hero_badge, .mayhen_invitation_eyebrow {
                    color: #85182A !important;
                }
                .mayhen_invitation_hero_date_pill {
                    background: #5E0E1C !important;
                    color: #F4E2B8 !important;
                    border-color: #CFA860 !important;
                }
                .mayhen_invitation_script_title, .mayhen_invitation_title {
                    color: #5E0E1C !important;
                }
                .mayhen_invitation_family_side {
                    color: #85182A !important;
                }
                .mayhen_invitation_calendar_day--active {
                    background: #85182A !important;
                    color: #FFFFFF !important;
                }
                .mayhen_invitation_calendar_day--active svg {
                    fill: #CFA860 !important;
                }
                .mayhen_invitation_countdown_item, .mayhen_invitation_countdown_box {
                    background: #5E0E1C !important;
                    color: #F4E2B8 !important;
                    border-color: rgba(207, 168, 96, 0.4) !important;
                }
                .mayhen_invitation_party_card {
                    border-color: rgba(207, 168, 96, 0.4) !important;
                }
                .mayhen_invitation_map_btn, .mayhen_invitation_submit_btn {
                    background: #85182A !important;
                    color: #FFFFFF !important;
                }
                .mayhen_invitation_door {
                    background: linear-gradient(165deg, #741525 0%, #4f0b17 55%, #3d0812 100%) !important;
                }
            @elseif($colorTheme === 'dusty-rose')
                /* BẢNG MÀU HỒNG TRO & CHAMPAGNE LỤA (DUSTY ROSE) */
                :root {
                    --mayhen-primary: #A26B6B !important;
                    --mayhen-bg-cream: #FFFDF9 !important;
                    --mayhen-bg-sage-soft: #FCF4F4 !important;
                    --mayhen-sage-light: #E0BCBC !important;
                    --mayhen-sage-main: #A26B6B !important;
                    --mayhen-sage-dark: #7D4E4E !important;
                    --mayhen-forest-deep: #7D4E4E !important;
                    --mayhen-forest-ink: #4E2E2E !important;
                    --mayhen-gold-antique: #C5A880 !important;
                    --mayhen-gold-light: #F0DFC8 !important;
                    --mayhen-border-sage: rgba(162, 107, 107, 0.28) !important;
                    --mayhen-invitation-accent: #A26B6B !important;
                    --mayhen-invitation-accent-deep: #7D4E4E !important;
                }
                body.mayhen_invitation_body,
                html body {
                    background-color: #FFFDF9 !important;
                }
                .mayhen_invitation_hero_frame {
                    background: linear-gradient(145deg, #C5A880, #A26B6B) !important;
                }
                .mayhen_invitation_hero_badge, .mayhen_invitation_eyebrow { color: #A26B6B !important; }
                .mayhen_invitation_hero_date_pill { background: #7D4E4E !important; color: #F0DFC8 !important; border-color: #C5A880 !important; }
                .mayhen_invitation_script_title, .mayhen_invitation_title { color: #7D4E4E !important; }
                .mayhen_invitation_calendar_day--active { background: #A26B6B !important; color: #FFFFFF !important; }
                .mayhen_invitation_countdown_item, .mayhen_invitation_countdown_box { background: #7D4E4E !important; color: #F0DFC8 !important; }
                .mayhen_invitation_door { background: linear-gradient(165deg, #A26B6B 0%, #7D4E4E 100%) !important; }
            @elseif($colorTheme === 'royal-navy')
                /* BẢNG MÀU XANH HOÀNG GIA & ÁNH BẠC (ROYAL NAVY) */
                :root {
                    --mayhen-primary: #1B2A4A !important;
                    --mayhen-bg-cream: #F8FAFC !important;
                    --mayhen-bg-sage-soft: #EFF4FA !important;
                    --mayhen-sage-light: #7E96BF !important;
                    --mayhen-sage-main: #2A406C !important;
                    --mayhen-sage-dark: #1B2A4A !important;
                    --mayhen-forest-deep: #0F1A30 !important;
                    --mayhen-forest-ink: #0A1222 !important;
                    --mayhen-gold-antique: #9FAEC2 !important;
                    --mayhen-gold-light: #E2E8F0 !important;
                    --mayhen-border-sage: rgba(27, 42, 74, 0.25) !important;
                    --mayhen-invitation-accent: #1B2A4A !important;
                    --mayhen-invitation-accent-deep: #0F1A30 !important;
                }
                body.mayhen_invitation_body,
                html body {
                    background-color: #F8FAFC !important;
                }
                .mayhen_invitation_hero_frame {
                    background: linear-gradient(145deg, #9FAEC2, #1B2A4A) !important;
                }
                .mayhen_invitation_hero_badge, .mayhen_invitation_eyebrow { color: #1B2A4A !important; }
                .mayhen_invitation_hero_date_pill { background: #0F1A30 !important; color: #E2E8F0 !important; border-color: #9FAEC2 !important; }
                .mayhen_invitation_script_title, .mayhen_invitation_title { color: #0F1A30 !important; }
                .mayhen_invitation_calendar_day--active { background: #1B2A4A !important; color: #FFFFFF !important; }
                .mayhen_invitation_countdown_item, .mayhen_invitation_countdown_box { background: #0F1A30 !important; color: #E2E8F0 !important; }
                .mayhen_invitation_door { background: linear-gradient(165deg, #2A406C 0%, #1B2A4A 100%) !important; }
            @elseif($colorTheme === 'warm-amber')
                /* BẢNG MÀU NÂU HỔ PHÁCH & HOÀNG HÔN ẤM (WARM AMBER) */
                :root {
                    --mayhen-primary: #8C4724 !important;
                    --mayhen-bg-cream: #FFFBF5 !important;
                    --mayhen-bg-sage-soft: #FDF4ED !important;
                    --mayhen-sage-light: #DCA180 !important;
                    --mayhen-sage-main: #8C4724 !important;
                    --mayhen-sage-dark: #6E3416 !important;
                    --mayhen-forest-deep: #5C2D15 !important;
                    --mayhen-forest-ink: #3B1B0A !important;
                    --mayhen-gold-antique: #D4A373 !important;
                    --mayhen-gold-light: #F7E5D2 !important;
                    --mayhen-border-sage: rgba(140, 71, 36, 0.28) !important;
                    --mayhen-invitation-accent: #8C4724 !important;
                    --mayhen-invitation-accent-deep: #5C2D15 !important;
                }
                body.mayhen_invitation_body,
                html body {
                    background-color: #FFFBF5 !important;
                }
                .mayhen_invitation_hero_frame {
                    background: linear-gradient(145deg, #D4A373, #8C4724) !important;
                }
                .mayhen_invitation_hero_badge, .mayhen_invitation_eyebrow { color: #8C4724 !important; }
                .mayhen_invitation_hero_date_pill { background: #5C2D15 !important; color: #F7E5D2 !important; border-color: #D4A373 !important; }
                .mayhen_invitation_script_title, .mayhen_invitation_title { color: #5C2D15 !important; }
                .mayhen_invitation_calendar_day--active { background: #8C4724 !important; color: #FFFFFF !important; }
                .mayhen_invitation_countdown_item, .mayhen_invitation_countdown_box { background: #5C2D15 !important; color: #F7E5D2 !important; }
                .mayhen_invitation_door { background: linear-gradient(165deg, #8C4724 0%, #5C2D15 100%) !important; }
            @endif
        </style>
    @endif

    {{-- Smart Focal Point CSS Overrides (IDEA-F06: Căn Chỉnh Điểm Tiêu Cự Ảnh Cưới Trực Quan) --}}
    @if(isset($invitation))
        @php
            $focalCss = app(\App\Services\SmartFocalPointService::class)->generateCssOverrides($invitation);
        @endphp
        @if(!empty($focalCss))
            <style id="mayhenFocalPointOverrides">
                {!! $focalCss !!}
            </style>
        @endif
    @endif

    {{-- Favicon --}}
    @include('client.components.favicon')
</head>
<body class="@yield('body_class') {{ $isEmbed ? 'mayhen_embed_mode mayhen_template_auto_opened' : '' }} {{ $isStudioEditorMode ? 'mayhen_studio_v3_editor' : '' }} {{ $isAnyCrafting ? 'mayhen_is_crafting' : '' }} {{ !empty($colorTheme) ? 'mayhen_palette_' . $colorTheme : '' }}" data-mayhen-invitation-config="{{ json_encode($clientConfig ?: new stdClass(), JSON_UNESCAPED_UNICODE) }}" data-palette="{{ $colorTheme }}" @yield('body_attributes')>
    @if($isFullCrafting && !request()->filled('recraft_section'))
        {{-- MÀN KHỞI ĐỘNG AI NEURAL ATELIER (ZERO-FLASH INITIAL CURTAIN) --}}
        <div id="mayhenCraftingCurtain" aria-hidden="true">
            <div class="mayhen_curtain_orb">
                <span class="mayhen_curtain_ring"></span>
                <span class="mayhen_curtain_crest">✦</span>
            </div>
            <div class="mayhen_curtain_brand">{{ $brandName }}</div>
            <div class="mayhen_curtain_line"></div>
            <div class="mayhen_curtain_status">AI đang phân tích phong cách &amp; khởi tạo bản thiết kế...</div>
        </div>
    @endif

    {{-- Banner Hỗ Trợ Kỹ Thuật An Toàn (Safe Support Impersonation - Mục 17.2 PRD V3) --}}
    @include('client.components.impersonation-banner')

    {{-- Thanh Điều Khiển Chế Độ Tổng Duyệt Trước Xuất Bản (Pre-Publish Rehearsal - TASK-VAL-08) --}}
    @include('client.components.rehearsal-bar')

    {{-- Banner Kỷ Niệm Hậu Sự Kiện & Lời Cảm Ơn (Post-Wedding Keepsake & Memorial Mode - Mục 2.8 DOCX) --}}
    @include('client.components.memorial-keepsake-banner')

    {{-- Nội dung nghệ thuật chính của mẫu thiệp cưới --}}
    @yield('content')

    {{-- Modals / Lightbox / Popups nếu có --}}
    @yield('modals')

    @if(!($isEmbed ?? false))
        {{-- Thẻ Tham Dự & Vị Trí Bàn Tiệc Khách Mời (Guest Table Finder & QR Pass) --}}
        @include('client.components.guest-table-badge')

        {{-- Chế Độ Tiếp Cận Dành Riêng Cho Người Lớn Tuổi (Senior-Friendly Guest Mode - TASK-VAL-01) --}}
        @include('client.components.senior-mode-widget')

        {{-- Chỉ Dẫn Bãi Đỗ Xe & Lối Vào Sảnh Tiệc (Interactive Parking Concierge - TASK-VAL-05) --}}
        @include('client.components.parking-concierge-modal')
    @endif

    {{-- Huy hiệu Co-branding của Studio Đối Tác (TASK-V3-01) --}}
    @if(isset($wedding) && $wedding && $wedding->partner && $wedding->partner->isActive())
        @php
            $pConfig = is_array($wedding->partner->custom_config) && isset($wedding->partner->custom_config['branding'])
                ? $wedding->partner->custom_config['branding']
                : [];
            $showBadge = $pConfig['show_badge'] ?? true;
            $footerText = $pConfig['footer_text'] ?? ('Đồng hành cùng ' . $wedding->partner->business_name);
        @endphp
        @if($showBadge && !($isEmbed ?? false))
            <div class="mayhen_invitation_partner_badge" style="text-align: center; padding: 1.5rem 1rem 3rem; font-size: 0.78rem; letter-spacing: 0.08em; color: rgba(31, 29, 26, 0.5); text-transform: uppercase;">
                @if($wedding->partner->logo_url)
                    <img src="{{ $wedding->partner->logo_url }}" alt="{{ $wedding->partner->business_name }}" style="max-height: 24px; width: auto; opacity: 0.6; display: block; margin: 0 auto 0.4rem;" loading="lazy">
                @endif
                <span>{{ $footerText }}</span>
            </div>
        @endif
    @elseif(!empty($isPublicInvitationRoute) && !$isEmbed && isset($invitation) && $invitation)
        {{-- Thiệp gói miễn phí mang logo và lời giới thiệu Mây Hẹn. Thiệp do Studio đối tác làm thì chỉ mang tên Studio. --}}
        @include('client.components.brand-credit', [
            'creditOwner' => $invitation->wedding?->user,
            'creditInvitation' => $invitation,
            'creditCreateUrl' => route('invitation.create', array_filter(['template' => $template->slug ?? null]), false),
            'creditSource' => 'thiep_cuoi',
            'creditTemplate' => $template->slug ?? null,
            'creditForOwner' => !empty($isOwner),
        ])
    @endif

    {{-- Thanh điều hướng chân trang (chỉ nạp khi xem thử ở tab độc lập /xem-thu/{slug}) --}}
    @if ($isPreviewPage && !$hideBottomNav)
        @include('client.components.bottom-nav')
        @include('client.components.chatbot')
        <script type="module" src="{{ asset('assets/client/js/components/chatbot.js') }}?v={{ file_exists(public_path('assets/client/js/components/chatbot.js')) ? filemtime(public_path('assets/client/js/components/chatbot.js')) : time() }}"></script>
    @endif

    @if(!($isEmbed ?? false))
        {{-- Bộ Chuyển Đổi Ngôn Ngữ Thời Gian Thực (Multilingual Language Switcher - Mục 2.10 DOCX & Đề Án 126) --}}
        @include('client.components.language-switcher')
    @endif

    {{-- Hệ Thống Âm Thanh Hôn Lễ Quiet Luxury & Nút Nhạc Đĩa Than Nổi (Đề Án 129 - Mục 4.4 DOCX & Section 23 PRD V3) --}}
    @include('client.components.music-dock')

    @if(!($isEmbed ?? false))
        {{-- Hệ Thống Băng Tin Thông Báo Khẩn Cấp Ngày Cưới (Đề Án 130 - IDEA-A07, Mục 4.3 DOCX & Section 27 PRD V3) --}}
        @include('client.components.broadcast-banner')
    @endif

    {{-- Bộ kết nối chuẩn hóa giữa Live Studio Editor và Template (không nạp trên link công khai của khách khi không ở chế độ nhúng hợp lệ) --}}
    @if($isEmbed && !$isPublicGuest)
        @include('client.invitations.partials.editor-bridge')
    @endif

    {{-- Cấu hình JavaScript toàn cục chuẩn hóa --}}
    @php
        $hasV3Overlays = !empty($invConfig['visual_editor']['overlays']) && is_array($invConfig['visual_editor']['overlays']);
    @endphp
    <script>
        window.__MAYHEN_IS_EMBED = {{ $isEmbed ? 'true' : 'false' }};
        window.__MAYHEN_IS_STUDIO_EDITOR = {{ $isStudioEditorMode ? 'true' : 'false' }};
        window.__MAYHEN_IS_PREVIEW = {{ $isPreviewPage ? 'true' : 'false' }};
        window.__MAYHEN_IS_OWNER = {{ !empty($isOwner) ? 'true' : 'false' }};
        @php
            $mainAppUrl = rtrim((string) config('app.url', 'https://mayhen.vn'), '/');
            $createPath = isset($template) && !empty($template->slug)
                ? route('invitation.create', ['template' => $template->slug], false)
                : route('invitation.create', [], false);
        @endphp
        window.__MAYHEN_CREATE_URL = @json($mainAppUrl.$createPath);
        window.__MAYHEN_CSRF_TOKEN = "{{ csrf_token() }}";
        @if($isStudioEditorMode || $hasV3Overlays || !empty($invConfig['visual_editor']['instance_styles']))
        window.__MAYHEN_V3_CATALOG = {!! json_encode(\App\Services\StudioDecorationLibraryService::frontendCatalog(), JSON_UNESCAPED_UNICODE) !!};
        @endif
    </script>
    @stack('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/common/invitation-config.js') }}"></script>
    @if($isAnyCrafting || $isEmbed)
        <script src="{{ asset_v('assets/client/js/pages/native-crafting-presenter.js') }}"></script>
    @endif
</body>
</html>

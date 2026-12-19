@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $needsSetup = (bool) ($initialState['needs_setup'] ?? false);
    $coupleData = $initialState['couple'] ?? [];
    $currentUser = $initialState['current_user'] ?? [];
    $accentTheme = $coupleData['accent_theme'] ?? 'terracotta';

    $apiEndpoints = [
        'setup' => route('love_counter.api.setup'),
        'state' => route('love_counter.api.state'),
        'invite' => route('love_counter.api.invite'),
        'accept' => route('love_counter.api.accept'),
        'cancel_invite' => route('love_counter.api.cancel_invite'),
        'unpair' => route('love_counter.api.unpair'),
        'settings' => route('love_counter.api.settings'),
        'status' => route('love_counter.api.status'),
        'note' => route('love_counter.api.note'),
        'notifications_read' => route('love_counter.api.notifications_read'),
        'memories_store' => route('love_counter.api.memories.store'),
        'memories_base' => url('/dem-ngay-yeu/api/ky-niem'),
        'events_store' => route('love_counter.api.events.store'),
        'events_base' => url('/dem-ngay-yeu/api/su-kien'),
        'wishes_store' => route('love_counter.api.wishes.store'),
        'wishes_base' => url('/dem-ngay-yeu/api/uoc-nguyen'),
        'moods_store' => route('love_counter.api.moods.store'),
        'upload' => route('love_counter.api.upload'),
        'reset' => route('love_counter.api.reset'),
        'login' => route('login', ['redirect' => route('love_counter.workspace', [], false)]),
    ];

    $bootstrapPayload = [
        'state' => $initialState,
        'endpoints' => $apiEndpoints,
        'flashNotice' => $flashNotice,
        'flashError' => $flashError,
    ];
@endphp

@section('title', 'Quản Lý Đếm Ngày Yêu Riêng Tư')
@section('robots', 'noindex, nofollow')
@section('hide_chrome', '1')
@section('body_class', 'mayhen_love_body')
@section('main_class', 'mayhen_love_main_host')

@section('custom_favicon')
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/client/images/love-counter/pwa/apple-touch-icon-180x180.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/client/images/love-counter/pwa/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/client/images/love-counter/pwa/icon-192x192.png') }}">
    <meta name="theme-color" content="#5A0239">
@endsection

@push('meta')
    <link rel="manifest" href="{{ route('love_counter.manifest') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Đếm Ngày Yêu">
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/love-counter.css') }}">
@endpush

@section('content')
<div class="mayhen_love_app" id="mayhenLoveApp" data-theme="{{ $accentTheme }}" data-view="home" data-needs-setup="{{ $needsSetup ? '1' : '0' }}">
    <script type="application/json" id="mayhenLoveBootstrap">{!! json_encode($bootstrapPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>

    {{-- Thanh đầu trang Desktop & Tablet --}}
    <header class="mayhen_love_topbar" aria-label="Thanh đầu trang Đếm Ngày Yêu">
        <div class="mayhen_love_topbar_left">
            <button type="button" class="mayhen_love_icon_btn mayhen_love_tablet_menu_btn" id="mayhenLoveSidebarToggle" aria-label="Mở danh mục" @if($needsSetup) hidden @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
            </button>
            <button type="button" class="mayhen_love_brand" data-nav-view="home" aria-label="Về Trang chủ Đếm Ngày Yêu">
                <span class="mayhen_love_brand_mark mayhen_love_brand_mark--logo" aria-hidden="true">
                    <img src="{{ asset('assets/client/images/love-counter/pwa/logo-app.webp') }}" alt="" width="30" height="30" decoding="async">
                </span>
                <span class="mayhen_love_brand_name">Đếm Ngày Yêu</span>
            </button>
            <a href="{{ route('love_counter.index') }}" class="mayhen_love_back_home" title="Quay về trang giới thiệu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                <span>{{ $brandName }}</span>
            </a>
        </div>

        <div class="mayhen_love_topbar_right">
            <button type="button" class="mayhen_love_guide_pill mayhen_love_pwa_pill" data-love-pwa-install aria-label="Cài ứng dụng Đếm Ngày Yêu lên máy">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Cài ứng dụng</span>
            </button>

            <button type="button" class="mayhen_love_guide_pill" id="mayhenLoveGuideBtn" data-open-modal="guide" aria-label="Xem hướng dẫn sử dụng">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                <span>Hướng dẫn</span>
            </button>

            <button type="button" class="mayhen_love_top_profile" id="mayhenLoveTopProfileBtn" data-nav-view="settings" aria-label="Mở nhanh hồ sơ cặp đôi" @if($needsSetup) hidden @endif>
                <span class="mayhen_love_avatar_pair_sm">
                    <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--sm" data-avatar-slot="partner_one"></span>
                    <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--sm" data-avatar-slot="partner_two"></span>
                </span>
                <span class="mayhen_love_top_names" data-bind-text="couple_amp_names">
                    {{ ($coupleData['partner_one']['name'] ?? ($currentUser['name'] ?? 'Bạn')) . ' & ' . ($coupleData['partner_two']['name'] ?? 'Người thương') }}
                </span>
            </button>

            <div class="mayhen_love_notif_wrap" id="mayhenLoveNotifWrap" @if($needsSetup) hidden @endif>
                <button type="button" class="mayhen_love_icon_btn" id="mayhenLoveBellBtn" aria-label="Nhắc ngày kỷ niệm và lời nhắn" aria-expanded="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                    <span class="mayhen_love_bell_dot" id="mayhenLoveBellDot" hidden></span>
                </button>
                <div class="mayhen_love_notif_dropdown" id="mayhenLoveNotifDropdown" hidden role="region" aria-label="Danh sách nhắc hẹn">
                    <div class="mayhen_love_notif_head">
                        <span>Nhắc hẹn &amp; Lời nhắn</span>
                        <button type="button" class="mayhen_love_text_btn" id="mayhenLoveMarkReadBtn">Đã đọc hết</button>
                    </div>
                    <div class="mayhen_love_notif_list" id="mayhenLoveNotifList"></div>
                </div>
            </div>

            <button type="button" class="mayhen_love_icon_btn" id="mayhenLoveTopSettingsBtn" data-nav-view="settings" aria-label="Mở Cài đặt" @if($needsSetup) hidden @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="3"/>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08A1.65 1.65 0 0 0 10 3.09V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>
                </svg>
            </button>
        </div>
    </header>

    {{-- Màn hình khởi tạo kiểu App nền mở (ít card, xem trước trực tiếp 2 người + kết nối SVG 60fps) --}}
    <section class="mayhen_love_setup_screen" id="mayhenLoveSetupScreen" aria-label="Thiết lập trang Đếm Ngày Yêu" @if(! $needsSetup) hidden @endif>
        <div class="mayhen_love_setup_split">
            {{-- Cột Trái: Sân khấu Xem Trước Sống kiểu App + Đường nối 2 trái tim SVG + Hướng dẫn gọn hairline --}}
            <aside class="mayhen_love_setup_stage" aria-label="Xem trước trang Đếm Ngày Yêu">
                <div class="mayhen_love_setup_kicker">
                    <span class="mayhen_love_live_dot" aria-hidden="true"></span>
                    <span>Không gian riêng tư &middot; Chỉ 2 email</span>
                </div>

                <div class="mayhen_love_setup_live_stage">
                    <div class="mayhen_love_setup_pair_visual">
                        <span class="mayhen_love_setup_avatar_node is-p1" id="mayhenLoveSetupPreviewA1" aria-hidden="true">B</span>

                        <svg class="mayhen_love_setup_conn_svg" viewBox="0 0 180 48" fill="none" aria-hidden="true">
                            <path id="mlSetupPathA" d="M 8 24 C 46 6, 134 42, 172 24" stroke="rgba(184, 139, 66, 0.34)" stroke-width="1.2" stroke-linecap="round"/>
                            <path d="M 8 24 C 46 6, 134 42, 172 24" stroke="rgba(200, 122, 109, 0.58)" stroke-width="1.35" stroke-dasharray="4 7" stroke-linecap="round" class="mayhen_love_setup_dash_flow"/>
                            <path id="mlSetupPathB" d="M 172 24 C 134 6, 46 42, 8 24" stroke="rgba(143, 168, 149, 0.32)" stroke-width="1" stroke-dasharray="3 8" stroke-linecap="round"/>
                            <circle r="3" fill="#C87A6D">
                                <animateMotion dur="3.4s" repeatCount="indefinite" rotate="auto">
                                    <mpath href="#mlSetupPathA"/>
                                </animateMotion>
                            </circle>
                            <circle r="2.4" fill="#8FA895">
                                <animateMotion dur="4.2s" begin="1.1s" repeatCount="indefinite" rotate="auto">
                                    <mpath href="#mlSetupPathB"/>
                                </animateMotion>
                            </circle>
                            <circle cx="90" cy="24" r="11" fill="#FFFDFB" stroke="rgba(200, 122, 109, 0.32)" stroke-width="1.1"/>
                            <path d="M90 29.2s-5.1-3.3-5.1-6.9a2.85 2.85 0 0 1 5.1-1.7 2.85 2.85 0 0 1 5.1 1.7c0 3.6-5.1 6.9-5.1 6.9Z" fill="#C87A6D"/>
                        </svg>

                        <span class="mayhen_love_setup_avatar_node is-p2" id="mayhenLoveSetupPreviewA2" aria-hidden="true">N</span>
                    </div>

                    <p class="mayhen_love_setup_live_names" id="mayhenLoveSetupPreviewNames">
                        {{ ($currentUser['name'] ?? 'Bạn') }} <span class="mayhen_love_heart_sep">&#10084;</span> Người thương
                    </p>

                    <div class="mayhen_love_setup_live_counter">
                        <span class="mayhen_love_setup_preview_days" id="mayhenLoveSetupPreviewDays">0 ngày</span>
                        <span class="mayhen_love_setup_preview_sub" id="mayhenLoveSetupPreviewSub">Chọn ngày bắt đầu yêu để xem số ngày bên nhau</span>
                    </div>
                </div>

                <div class="mayhen_love_setup_metrics">
                    <div class="mayhen_love_setup_metric">
                        <strong>2 Email</strong>
                        <span>Khóa riêng tư tuyệt đối</span>
                    </div>
                    <div class="mayhen_love_setup_metric">
                        <strong>00:00</strong>
                        <span>Tự nhắc sự kiện &amp; cột mốc</span>
                    </div>
                    <div class="mayhen_love_setup_metric">
                        <strong>0 Ảnh giả</strong>
                        <span>100% kỷ niệm thật của bạn</span>
                    </div>
                </div>

                <ol class="mayhen_love_setup_steps">
                    <li>
                        <span class="mayhen_love_setup_step_num">01</span>
                        <div>
                            <strong>Chọn ngày yêu &amp; mời 1 email người thương</strong>
                            <span>Tự tính số ngày, cột mốc và đồng bộ giữa 2 tài khoản.</span>
                        </div>
                    </li>
                    <li>
                        <span class="mayhen_love_setup_step_num">02</span>
                        <div>
                            <strong>Tải ảnh đại diện &amp; ảnh Polaroid của hai bạn</strong>
                            <span>Chạm trực tiếp vào từng khung ảnh để lưu khoảnh khắc thật.</span>
                        </div>
                    </li>
                    <li>
                        <span class="mayhen_love_setup_step_num">03</span>
                        <div>
                            <strong>Lưu nhật ký, sổ ước nguyện &amp; lời nhắn mỗi ngày</strong>
                            <span>Nhận thư chúc mừng 00:00 vào ngày sự kiện, cột mốc &amp; sinh nhật.</span>
                        </div>
                    </li>
                </ol>
            </aside>

            {{-- Cột Phải: Bề mặt thiết lập phẳng kiểu App --}}
            <div class="mayhen_love_setup_panel">
                <div class="mayhen_love_setup_incoming" id="mayhenLoveSetupIncomingCard" hidden>
                    <div class="mayhen_love_setup_incoming_info">
                        <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--md" id="mayhenLoveSetupIncomingAvatar"></span>
                        <div>
                            <span class="mayhen_love_setup_incoming_tag">Lời mời kết nối đang chờ</span>
                            <strong id="mayhenLoveSetupIncomingTitle">Bạn nhận được lời mời kết nối!</strong>
                            <p id="mayhenLoveSetupIncomingMeta">Bấm đồng ý để dùng chung trang Đếm Ngày Yêu cùng người thương.</p>
                        </div>
                    </div>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--sm" id="mayhenLoveSetupAcceptBtn">Đồng ý kết nối</button>
                </div>

                <div class="mayhen_love_setup_panel_head">
                    <h1 class="mayhen_love_setup_title">Thiết lập Đếm Ngày Yêu</h1>
                    <p class="mayhen_love_setup_lead">
                        Nhập tên và ngày bắt đầu yêu thật của hai bạn để mở không gian kỷ niệm riêng tư.
                    </p>
                </div>

                <form id="mayhenLoveSetupForm" class="mayhen_love_form mayhen_love_setup_form">
                    <div class="mayhen_love_form_row2">
                        <label class="mayhen_love_field">
                            <span>Tên của bạn</span>
                            <input type="text" name="partner_one_name" id="mayhenLoveSetupP1" maxlength="80" required value="{{ $currentUser['name'] ?? '' }}" placeholder="Ví dụ: Duy Anh">
                        </label>
                        <label class="mayhen_love_field">
                            <span>Tên người thương</span>
                            <input type="text" name="partner_two_name" id="mayhenLoveSetupP2" maxlength="80" required placeholder="Ví dụ: Khánh Linh">
                        </label>
                    </div>

                    <label class="mayhen_love_field">
                        <span>Ngày hai bạn bắt đầu yêu nhau</span>
                        <input type="date" name="start_date" id="mayhenLoveSetupDate" max="{{ now()->format('Y-m-d') }}" required>
                    </label>

                    <div class="mayhen_love_setup_preview" id="mayhenLoveSetupDatePreview" hidden>
                        <span class="mayhen_love_setup_preview_badge" id="mayhenLoveSetupDatePreviewText"></span>
                    </div>

                    <label class="mayhen_love_field">
                        <span>Email người thương <small>(không bắt buộc ngay)</small></span>
                        <input type="email" name="partner_email" id="mayhenLoveSetupEmail" maxlength="190" placeholder="nguoiyeu@gmail.com">
                        <span class="mayhen_love_field_help">Mỗi cặp đôi chỉ gắn kết duy nhất 2 email. Có thể để trống và mời sau trong Cài đặt.</span>
                    </label>

                    <div class="mayhen_love_setup_actions">
                        <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--lg" id="mayhenLoveSetupSubmitBtn">
                            Bắt đầu Đếm Ngày Yêu &rarr;
                        </button>
                    </div>
                </form>

                <div class="mayhen_love_setup_panel_foot">
                    <span>Miễn phí &middot; Tự động lưu trên tài khoản</span>
                    <button type="button" class="mayhen_love_text_btn" data-open-modal="guide">Xem hướng dẫn 6 bước</button>
                </div>
            </div>
        </div>
    </section>

    <div class="mayhen_love_drawer_backdrop" id="mayhenLoveDrawerBackdrop" hidden></div>

    {{-- Thân quản lý: Sidebar trái + Vùng nội dung phải --}}
    <div class="mayhen_love_shell" id="mayhenLoveMainShell" @if($needsSetup) hidden @endif>
        <aside class="mayhen_love_sidebar" id="mayhenLoveSidebar" aria-label="Điều hướng chính">
            <nav class="mayhen_love_nav">
                <button type="button" class="mayhen_love_nav_item is-active" data-nav-view="home" data-tooltip="Trang chủ" aria-label="Trang chủ">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9.5 21v-6a2.5 2.5 0 0 1 5 0v6"/></svg>
                    <span>Trang chủ</span>
                </button>
                <button type="button" class="mayhen_love_nav_item" data-nav-view="memories" data-tooltip="Kỷ niệm" aria-label="Kỷ niệm">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/></svg>
                    <span>Kỷ niệm</span>
                </button>
                <button type="button" class="mayhen_love_nav_item" data-nav-view="milestones" data-tooltip="Sự kiện & Cột mốc" aria-label="Sự kiện & Cột mốc">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="3"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Sự kiện &amp; Cột mốc</span>
                </button>
                <button type="button" class="mayhen_love_nav_item" data-nav-view="wishes" data-tooltip="Sổ ước nguyện" aria-label="Sổ ước nguyện">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M2 5.5A2.5 2.5 0 0 1 4.5 3H12v17H4.5A2.5 2.5 0 0 0 2 22.5V5.5Z"/><path d="M22 5.5A2.5 2.5 0 0 0 19.5 3H12v17h7.5a2.5 2.5 0 0 1 2.5 2.5V5.5Z"/></svg>
                    <span>Sổ ước nguyện</span>
                </button>
                <button type="button" class="mayhen_love_nav_item" data-nav-view="stats" data-tooltip="Thống kê" aria-label="Thống kê">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><line x1="6" y1="20" x2="6" y2="14"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="18" y1="20" x2="18" y2="10"/></svg>
                    <span>Thống kê</span>
                </button>
                <button type="button" class="mayhen_love_nav_item" data-nav-view="settings" data-tooltip="Cài đặt" aria-label="Cài đặt">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08A1.65 1.65 0 0 0 10 3.09V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                    <span>Cài đặt</span>
                </button>
            </nav>

            <div class="mayhen_love_sidebar_footer">
                <button type="button" class="mayhen_love_pair_pill" id="mayhenLoveSidebarPairPill" data-open-pairing="true" data-tooltip="Kết nối hai người" aria-label="Trạng thái kết nối hai người">
                    <span class="mayhen_love_pair_dot" id="mayhenLoveSidebarPairDot"></span>
                    <span class="mayhen_love_pair_pill_text" id="mayhenLoveSidebarPairText">Kết nối hai người</span>
                </button>
                <button type="button" class="mayhen_love_collapse_btn" id="mayhenLoveSidebarCollapseBtn" data-tooltip="Mở rộng menu" aria-expanded="true" aria-label="Thu gọn hoặc mở rộng thanh danh mục">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                    <span class="mayhen_love_collapse_label">Thu gọn menu</span>
                </button>
            </div>
        </aside>

        <div class="mayhen_love_workspace">
            {{-- Thanh đầu trang con Mobile --}}
            <div class="mayhen_love_mobile_pagebar" id="mayhenLoveMobilePagebar">
                <h1 class="mayhen_love_mobile_pagetitle" id="mayhenLoveMobilePageTitle">Nhật ký</h1>
                <div class="mayhen_love_mobile_pageactions">
                    <button type="button" class="mayhen_love_icon_btn" data-open-modal="guide" aria-label="Hướng dẫn sử dụng">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </button>
                    <button type="button" class="mayhen_love_icon_btn" id="mayhenLoveMobileSearchToggle" aria-label="Tìm kiếm kỷ niệm">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </button>
                    <button type="button" class="mayhen_love_icon_btn" data-open-notifications="true" aria-label="Nhắc hẹn">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    </button>
                </div>
            </div>

            {{-- Banner lời mời kết nối từ người yêu (chỉ hiện khi có lời mời chờ) --}}
            <div class="mayhen_love_banner_stack" id="mayhenLoveBannerStack">
                <div class="mayhen_love_invite_banner" id="mayhenLoveIncomingInviteBanner" hidden>
                    <div class="mayhen_love_invite_banner_left">
                        <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--sm" id="mayhenLoveIncomingAvatar"></span>
                        <div>
                            <strong id="mayhenLoveIncomingTitle">Bạn nhận được lời mời kết nối!</strong>
                            <span id="mayhenLoveIncomingMeta">Đồng ý để cùng đếm ngày yêu và lưu giữ nhật ký chung.</span>
                        </div>
                    </div>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--sm" id="mayhenLoveAcceptIncomingBtn">Đồng ý kết nối</button>
                </div>
            </div>

            {{-- ============================================================
                 TRANG 1: TRANG CHỦ (DESKTOP BENTO + MOBILE NATIVE HERO)
            ============================================================ --}}
            <section class="mayhen_love_view is-active" data-view-panel="home" aria-label="Trang chủ đếm ngày yêu">
                {{-- Thanh gợi ý 4 bước khởi đầu cho cặp đôi mới (tự ẩn khi hoàn thành hoặc bấm ẩn) --}}
                <div class="mayhen_love_checklist" id="mayhenLoveChecklistCard" hidden>
                    <div class="mayhen_love_checklist_head">
                        <div>
                            <strong class="mayhen_love_checklist_title">Gợi ý bắt đầu cho hai bạn</strong>
                            <span class="mayhen_love_checklist_progress" id="mayhenLoveChecklistProgress">0/4 hoàn thành</span>
                        </div>
                        <div class="mayhen_love_checklist_head_actions">
                            <button type="button" class="mayhen_love_text_btn" data-open-modal="guide">Xem hướng dẫn chi tiết</button>
                            <button type="button" class="mayhen_love_text_btn mayhen_love_text_btn--muted" id="mayhenLoveDismissChecklistBtn">Ẩn gợi ý</button>
                        </div>
                    </div>
                    <div class="mayhen_love_checklist_grid" id="mayhenLoveChecklistItems"></div>
                </div>

                {{-- Mobile Hero Photo Header (<= 768px) --}}
                <div class="mayhen_love_mobile_home">
                    <div class="mayhen_love_mobile_hero" id="mayhenLoveMobileHero">
                        <div class="mayhen_love_mobile_hero_media" id="mayhenLoveMobileHeroMedia"></div>
                        <div class="mayhen_love_mobile_hero_fade" aria-hidden="true"></div>

                        <div class="mayhen_love_mobile_hero_bar">
                            <a href="{{ route('love_counter.index') }}" class="mayhen_love_mobile_brand" aria-label="Đếm Ngày Yêu">
                                <svg viewBox="0 0 28 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M11.2 19.6S3.5 14.5 3.5 8.8a4.3 4.3 0 0 1 7.7-2.6 4.3 4.3 0 0 1 7.7 2.6c0 1.4-.4 2.7-1.1 3.9"/><path d="M17.4 20.8s6.6-4.3 6.6-9.1a3.7 3.7 0 0 0-6.6-2.2 3.7 3.7 0 0 0-6.6 2.2c0 4.8 6.6 9.1 6.6 9.1Z"/></svg>
                                <span>Đếm Ngày Yêu</span>
                            </a>
                            <div class="mayhen_love_mobile_hero_actions">
                                <button type="button" class="mayhen_love_hero_icon_btn" data-open-modal="guide" aria-label="Hướng dẫn sử dụng">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                </button>
                                <button type="button" class="mayhen_love_hero_icon_btn" id="mayhenLoveOpenWidgetSheetBtn" aria-label="Mở Tiện ích nhanh">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.8"/><rect x="14" y="3" width="7" height="7" rx="1.8"/><rect x="3" y="14" width="7" height="7" rx="1.8"/><rect x="14" y="14" width="7" height="7" rx="1.8"/></svg>
                                </button>
                                <button type="button" class="mayhen_love_hero_icon_btn" data-open-notifications="true" aria-label="Nhắc hẹn">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="mayhen_love_mobile_hero_counter">
                            <button type="button" class="mayhen_love_mobile_days_btn" id="mayhenLoveOpenMilestoneSheetBtn" aria-label="Xem Cột mốc và Kỷ niệm">
                                <span class="mayhen_love_mobile_days_num" data-bind-text="days_formatted">{{ number_format((int) ($coupleData['days_together'] ?? 0), 0, '.', ',') }}</span>
                                <span class="mayhen_love_mobile_days_sub">ngày bên nhau</span>
                            </button>
                            <div class="mayhen_love_mobile_avatars">
                                <button type="button" class="mayhen_love_avatar_ring_sm" data-quick-upload="partner_one_avatar" aria-label="Đổi ảnh người thứ nhất">
                                    <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--md" data-avatar-slot="partner_one"></span>
                                </button>
                                <button type="button" class="mayhen_love_avatar_ring_sm" data-quick-upload="partner_two_avatar" aria-label="Đổi ảnh người thứ hai">
                                    <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--md" data-avatar-slot="partner_two"></span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mayhen_love_mobile_quick_row">
                        <button type="button" class="mayhen_love_mobile_quick_tile" data-open-modal="love-note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            <span>Gửi yêu<br>thương</span>
                        </button>
                        <button type="button" class="mayhen_love_mobile_quick_tile" data-open-modal="memory-form">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/></svg>
                            <span>Thêm kỷ<br>niệm</span>
                        </button>
                        <button type="button" class="mayhen_love_mobile_quick_tile" data-nav-view="wishes">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M2 5.5A2.5 2.5 0 0 1 4.5 3H12v17H4.5A2.5 2.5 0 0 0 2 22.5V5.5Z"/><path d="M22 5.5A2.5 2.5 0 0 0 19.5 3H12v17h7.5a2.5 2.5 0 0 1 2.5 2.5V5.5Z"/></svg>
                            <span>Sổ ước<br>nguyện</span>
                        </button>
                    </div>

                    <div class="mayhen_love_mobile_util_grid">
                        <button type="button" class="mayhen_love_mobile_util_card" data-open-lightbox-today="true">
                            <div class="mayhen_love_mobile_util_head">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="3"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <span>Hôm nay</span>
                            </div>
                            <p class="mayhen_love_mobile_util_text" data-bind-text="today_moment_caption">{{ $coupleData['today_moment_caption'] ?? '' }}</p>
                        </button>

                        <div class="mayhen_love_mobile_util_card">
                            <div class="mayhen_love_mobile_util_head is-warm">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><line x1="12" y1="2" x2="12" y2="4"/><line x1="12" y1="20" x2="12" y2="22"/><line x1="4.93" y1="4.93" x2="6.34" y2="6.34"/><line x1="17.66" y1="17.66" x2="19.07" y2="19.07"/><line x1="2" y1="12" x2="4" y2="12"/><line x1="20" y1="12" x2="22" y2="12"/><line x1="4.93" y1="19.07" x2="6.34" y2="17.66"/><line x1="17.66" y1="6.34" x2="19.07" y2="4.93"/></svg>
                                <span>Thời tiết</span>
                            </div>
                            <p class="mayhen_love_mobile_util_text">
                                <strong data-bind-text="weather_temp">{{ $initialState['weather_hint']['temp'] ?? '22°C' }}</strong> &bull;
                                <span data-bind-text="weather_summary">{{ $initialState['weather_hint']['summary'] ?? 'Trời se lạnh, nhớ mặc ấm nhé' }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="mayhen_love_mobile_note_preview">
                        <div class="mayhen_love_card_head">
                            <h3>Lời nhắn cho bạn</h3>
                            <button type="button" class="mayhen_love_mini_icon_btn" data-open-modal="love-note" aria-label="Viết lời nhắn mới">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg>
                            </button>
                        </div>
                        <div class="mayhen_love_letter_box">
                            <p class="mayhen_love_letter_body" data-bind-text="love_note_content">{{ $coupleData['love_note_content'] ?? '' }}</p>
                            <p class="mayhen_love_letter_sign" data-bind-text="love_note_author">{{ $coupleData['love_note_author'] ?? '' }}</p>
                        </div>
                    </div>
                </div>

                {{-- Desktop & Tablet Bento Dashboard --}}
                <div class="mayhen_love_bento_desktop">
                    <div class="mayhen_love_bento_top">
                        <article class="mayhen_love_card mayhen_love_counter_card" id="mayhenLoveCounterCard">
                            <div class="mayhen_love_counter_hearts" id="mayhenLoveCounterHearts" aria-hidden="true">
                                <span class="mayhen_love_bg_heart h1"></span>
                                <span class="mayhen_love_bg_heart h2"></span>
                                <span class="mayhen_love_bg_heart h3"></span>
                                <span class="mayhen_love_bg_heart h4"></span>
                                <span class="mayhen_love_bg_heart h5"></span>
                                <span class="mayhen_love_bg_heart h6"></span>
                            </div>

                            <button type="button" class="mayhen_love_polaroid mayhen_love_polaroid--tl" data-polaroid-slot="polaroid_one_url" aria-label="Thêm hoặc xem khung ảnh kỷ niệm bên trái">
                                <span class="mayhen_love_polaroid_img_wrap" data-photo-slot="polaroid_one_url"></span>
                            </button>

                            <div class="mayhen_love_counter_center">
                                <p class="mayhen_love_counter_lead">Hai đứa mình đã bên nhau</p>
                                <button type="button" class="mayhen_love_counter_trigger" id="mayhenLoveCounterToggleBtn" title="Bấm để chuyển chế độ đếm trực tiếp từng giây">
                                    <span class="mayhen_love_counter_big" id="mayhenLoveCounterPrimary">
                                        <span class="mayhen_love_counter_num" data-bind-text="days_formatted">{{ number_format((int) ($coupleData['days_together'] ?? 0), 0, '.', ',') }}</span>
                                        <span class="mayhen_love_counter_unit">ngày</span>
                                    </span>
                                    <span class="mayhen_love_counter_live" id="mayhenLoveCounterLive" hidden></span>
                                </button>
                                <p class="mayhen_love_counter_sub" data-bind-text="start_date_full_line">
                                    Kể từ ngày {{ $coupleData['start_date_display'] ?? '' }}
                                </p>
                            </div>

                            <button type="button" class="mayhen_love_polaroid mayhen_love_polaroid--br" data-polaroid-slot="polaroid_two_url" aria-label="Thêm hoặc xem khung ảnh kỷ niệm bên phải">
                                <span class="mayhen_love_polaroid_img_wrap" data-photo-slot="polaroid_two_url"></span>
                            </button>
                        </article>

                        <article class="mayhen_love_card mayhen_love_profile_card">
                            <div class="mayhen_love_couple_avatars">
                                <button type="button" class="mayhen_love_avatar_ring" data-quick-upload="partner_one_avatar" title="Bấm để tải ảnh đại diện">
                                    <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--lg" data-avatar-slot="partner_one"></span>
                                </button>
                                <svg class="mayhen_love_avatar_connector" viewBox="0 0 64 26" fill="none" aria-hidden="true">
                                    <path d="M4 18 C 18 4, 46 22, 60 8" stroke="currentColor" stroke-width="1.35" stroke-linecap="round"/>
                                </svg>
                                <button type="button" class="mayhen_love_avatar_ring" data-quick-upload="partner_two_avatar" title="Bấm để tải ảnh đại diện">
                                    <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--lg" data-avatar-slot="partner_two"></span>
                                </button>
                            </div>

                            <h2 class="mayhen_love_couple_names">
                                <span data-bind-text="partner_one.name">{{ $coupleData['partner_one']['name'] ?? 'Bạn' }}</span>
                                <span class="mayhen_love_heart_sep" aria-hidden="true">&#10084;</span>
                                <span data-bind-text="partner_two.name">{{ $coupleData['partner_two']['name'] ?? 'Người thương' }}</span>
                            </h2>

                            <div class="mayhen_love_status_wrap">
                                <button type="button" class="mayhen_love_status_pill" id="mayhenLoveStatusTrigger" aria-expanded="false">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/></svg>
                                    <span data-bind-text="active_status">{{ $coupleData['partner_one']['status'] ?? 'Đang nhớ bạn...' }}</span>
                                </button>

                                <div class="mayhen_love_status_popover" id="mayhenLoveStatusPopover" hidden>
                                    <div class="mayhen_love_status_presets">
                                        <button type="button" data-status-preset="Đang nhớ bạn...">Đang nhớ bạn...</button>
                                        <button type="button" data-status-preset="Hôm nay thật vui">Hôm nay thật vui</button>
                                        <button type="button" data-status-preset="Đang bận làm việc">Đang bận làm việc</button>
                                        <button type="button" data-status-preset="Muốn đi ăn cùng bạn">Muốn đi ăn cùng bạn</button>
                                        <button type="button" data-status-preset="Chỉ muốn ôm bạn thật lâu">Chỉ muốn ôm bạn thật lâu</button>
                                    </div>
                                    <form class="mayhen_love_status_custom" id="mayhenLoveStatusForm">
                                        <input type="text" id="mayhenLoveStatusInput" maxlength="140" placeholder="Nhập dòng cảm xúc...">
                                        <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--xs">Lưu</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div class="mayhen_love_bento_bottom">
                        <div class="mayhen_love_bento_col">
                            <article class="mayhen_love_card mayhen_love_milestone_card" data-nav-view="milestones" tabindex="0" role="button" aria-label="Xem chi tiết Sự kiện và Cột mốc">
                                <h3 class="mayhen_love_card_title">Cột mốc sắp tới</h3>
                                <p class="mayhen_love_milestone_big" data-bind-text="next_milestone_left">Còn 6 ngày tới</p>
                                <p class="mayhen_love_milestone_desc" data-bind-text="next_milestone_desc">Kỷ niệm 500 ngày</p>
                                <div class="mayhen_love_progress_track">
                                    <div class="mayhen_love_progress_fill" id="mayhenLoveHomeProgressFill"></div>
                                </div>
                                <div class="mayhen_love_progress_scale">
                                    <span>0</span>
                                    <span data-bind-text="next_milestone_scale">500 ngày</span>
                                </div>
                            </article>

                            <article class="mayhen_love_card mayhen_love_widget_card">
                                <h3 class="mayhen_love_card_title">Tiện ích nhanh</h3>
                                <div class="mayhen_love_quick_rows">
                                    <button type="button" class="mayhen_love_quick_row" data-open-modal="love-note">
                                        <span class="mayhen_love_quick_icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                                        </span>
                                        <span class="mayhen_love_quick_label">Gửi yêu thương</span>
                                        <svg class="mayhen_love_chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                                    </button>

                                    <button type="button" class="mayhen_love_quick_row" data-nav-view="settings">
                                        <span class="mayhen_love_avatar_pair_xs">
                                            <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--xs" data-avatar-slot="partner_one"></span>
                                            <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--xs" data-avatar-slot="partner_two"></span>
                                        </span>
                                        <span class="mayhen_love_quick_label" data-bind-text="couple_amp_names">
                                            {{ ($coupleData['partner_one']['name'] ?? 'Bạn') . ' & ' . ($coupleData['partner_two']['name'] ?? 'Người thương') }}
                                        </span>
                                        <svg class="mayhen_love_chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                                    </button>
                                </div>
                            </article>
                        </div>

                        <article class="mayhen_love_card mayhen_love_today_card">
                            <div class="mayhen_love_card_head">
                                <h3 class="mayhen_love_card_title">Khoảnh khắc hôm nay</h3>
                                <button type="button" class="mayhen_love_mini_icon_btn mayhen_love_today_edit_btn" data-open-modal="today-moment" aria-label="Cập nhật khoảnh khắc hôm nay" title="Cập nhật khoảnh khắc hôm nay">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg>
                                </button>
                            </div>

                            <figure class="mayhen_love_today_polaroid" data-open-lightbox-today="true" tabindex="0" role="button" aria-label="Thêm hoặc xem ảnh Khoảnh khắc hôm nay">
                                <div class="mayhen_love_today_img_box" id="mayhenLoveTodayPhotoHost"></div>
                                <figcaption class="mayhen_love_today_caption" data-bind-text="today_moment_caption">
                                    {{ $coupleData['today_moment_caption'] ?? '' }}
                                </figcaption>
                            </figure>
                        </article>

                        <div class="mayhen_love_bento_col">
                            <article class="mayhen_love_card mayhen_love_countdown_card">
                                <div class="mayhen_love_card_head">
                                    <h3 class="mayhen_love_card_title">Đếm ngược đặc biệt</h3>
                                    <button type="button" class="mayhen_love_mini_icon_btn" data-open-modal="event-form" aria-label="Thêm sự kiện đếm ngược" title="Thêm sự kiện đếm ngược">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                    </button>
                                </div>
                                <div class="mayhen_love_countdown_list" id="mayhenLoveHomeCountdownList"></div>
                            </article>

                            <article class="mayhen_love_card mayhen_love_note_card">
                                <div class="mayhen_love_card_head">
                                    <h3 class="mayhen_love_card_title">Lời nhắn cho bạn</h3>
                                    <button type="button" class="mayhen_love_mini_icon_btn" data-open-modal="love-note" aria-label="Viết lời nhắn mới" title="Viết lời nhắn mới">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg>
                                    </button>
                                </div>
                                <div class="mayhen_love_letter_box">
                                    <p class="mayhen_love_letter_body" data-bind-text="love_note_content">{{ $coupleData['love_note_content'] ?? '' }}</p>
                                    <p class="mayhen_love_letter_sign" data-bind-text="love_note_author">{{ $coupleData['love_note_author'] ?? '' }}</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            {{-- TRANG 2: KỶ NIỆM & NHẬT KÝ YÊU THƯƠNG --}}
            <section class="mayhen_love_view" data-view-panel="memories" aria-label="Nhật ký yêu thương" hidden>
                <div class="mayhen_love_page_header">
                    <h2 class="mayhen_love_page_title">Nhật ký yêu thương</h2>
                    <div class="mayhen_love_search_pill" id="mayhenLoveMemorySearchWrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="search" id="mayhenLoveMemorySearch" placeholder="Tìm kiếm kỷ niệm...">
                    </div>
                </div>

                <div class="mayhen_love_toolbar">
                    <div class="mayhen_love_filter_pills" id="mayhenLoveMemoryFilters" role="tablist">
                        <button type="button" class="mayhen_love_pill is-active" data-memory-cat="all">Tất cả</button>
                        <button type="button" class="mayhen_love_pill" data-memory-cat="trip">Chuyến đi</button>
                        <button type="button" class="mayhen_love_pill" data-memory-cat="date">Hẹn hò</button>
                        <button type="button" class="mayhen_love_pill" data-memory-cat="milestone">Cột mốc</button>
                    </div>

                    <div class="mayhen_love_toolbar_right">
                        <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost mayhen_love_btn--sm mayhen_love_mobile_cols_btn" id="mayhenLoveToggleMemColsBtn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round"><rect x="3" y="4" width="7" height="16" rx="1.5"/><rect x="14" y="4" width="7" height="16" rx="1.5"/></svg>
                            <span>2 cột</span>
                        </button>
                        <button type="button" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_desktop_add_btn" data-open-modal="memory-form">
                            + Thêm kỷ niệm
                        </button>
                    </div>
                </div>

                <div class="mayhen_love_active_tag_bar" id="mayhenLoveActiveTagBar" hidden>
                    <span>Đang lọc theo thẻ: <strong id="mayhenLoveActiveTagText"></strong></span>
                    <button type="button" class="mayhen_love_text_btn" id="mayhenLoveClearTagBtn">Bỏ lọc</button>
                </div>

                <div class="mayhen_love_memories_grid" id="mayhenLoveMemoriesGrid"></div>

                <button type="button" class="mayhen_love_fab" data-open-modal="memory-form" aria-label="Thêm kỷ niệm mới">+ Thêm</button>
            </section>

            {{-- TRANG 3: SỰ KIỆN & CỘT MỐC --}}
            <section class="mayhen_love_view" data-view-panel="milestones" aria-label="Sự kiện và Cột mốc" hidden>
                <div class="mayhen_love_page_header">
                    <h2 class="mayhen_love_page_title">Sự kiện &amp; Cột mốc</h2>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--primary" data-open-modal="event-form">+ Thêm sự kiện</button>
                </div>

                <div class="mayhen_love_section_block">
                    <h3 class="mayhen_love_section_heading">Sắp diễn ra</h3>
                    <div class="mayhen_love_upcoming_stack" id="mayhenLoveUpcomingStack"></div>
                </div>

                <div class="mayhen_love_section_block">
                    <div class="mayhen_love_section_head_row">
                        <h3 class="mayhen_love_section_heading">Dòng thời gian cột mốc đã đi qua</h3>
                        <span class="mayhen_love_muted_note">Bấm vào khung ảnh từng mốc để gắn ảnh kỷ niệm riêng</span>
                    </div>
                    <div class="mayhen_love_timeline" id="mayhenLovePastTimeline"></div>
                </div>
            </section>

            {{-- TRANG 4: SỔ ƯỚC NGUYỆN & HÀNH TRÌNH CÙNG NHAU --}}
            <section class="mayhen_love_view" data-view-panel="wishes" aria-label="Hành trình cùng nhau" hidden>
                <div class="mayhen_love_page_header mayhen_love_page_header--stack">
                    <h2 class="mayhen_love_page_title">Hành trình cùng nhau</h2>
                    <div class="mayhen_love_underline_tabs" role="tablist">
                        <button type="button" class="mayhen_love_utab is-active" data-journey-tab="wishes">Sổ ước nguyện</button>
                        <button type="button" class="mayhen_love_utab" data-journey-tab="stats">Thống kê tình yêu</button>
                    </div>
                </div>

                <div class="mayhen_love_journey_split" id="mayhenLoveJourneySplit">
                    <article class="mayhen_love_card mayhen_love_wishes_panel">
                        <div class="mayhen_love_card_head">
                            <h3 class="mayhen_love_card_title">Sổ ước nguyện</h3>
                            <span class="mayhen_love_muted_counter" id="mayhenLoveWishCounterText">Đã hoàn thành 0/0</span>
                        </div>

                        <div class="mayhen_love_wish_mobile_progress">
                            <div class="mayhen_love_wish_mobile_progress_row">
                                <span id="mayhenLoveWishPercentText">0% Hoàn thành</span>
                            </div>
                            <div class="mayhen_love_progress_track">
                                <div class="mayhen_love_progress_fill" id="mayhenLoveWishProgressFill"></div>
                            </div>
                        </div>

                        <div class="mayhen_love_wish_list" id="mayhenLoveWishList"></div>

                        <button type="button" class="mayhen_love_wish_add_btn" data-open-modal="wish-form">+ Thêm điều ước</button>
                    </article>

                    <article class="mayhen_love_card mayhen_love_stats_inline_panel">
                        <h3 class="mayhen_love_card_title">Thống kê tình yêu</h3>
                        <div class="mayhen_love_kpi_grid" id="mayhenLoveJourneyKpiGrid"></div>

                        <div class="mayhen_love_mood_card_inner">
                            <div class="mayhen_love_mood_head">
                                <div>
                                    <h4>Biểu đồ gắn kết</h4>
                                    <p>Tâm trạng chung</p>
                                </div>
                                <div class="mayhen_love_mood_controls">
                                    <div class="mayhen_love_mood_legend" id="mayhenLoveJourneyMoodLegend"></div>
                                    <button type="button" class="mayhen_love_btn mayhen_love_btn--soft mayhen_love_btn--xs" data-open-modal="mood-form">+ Ghi tâm trạng</button>
                                </div>
                            </div>
                            <div class="mayhen_love_chart_host" id="mayhenLoveJourneyMoodChart"></div>
                        </div>
                    </article>
                </div>
            </section>

            {{-- TRANG 5: THỐNG KÊ TÌNH YÊU --}}
            <section class="mayhen_love_view" data-view-panel="stats" aria-label="Thống kê tình yêu" hidden>
                <div class="mayhen_love_page_header">
                    <h2 class="mayhen_love_page_title">Thống kê tình yêu</h2>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--soft" data-open-modal="mood-form">+ Ghi tâm trạng hôm nay</button>
                </div>

                <div class="mayhen_love_card mayhen_love_mobile_sync_card">
                    <div class="mayhen_love_mobile_sync_left">
                        <span class="mayhen_love_avatar_pair_md">
                            <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--sm" data-avatar-slot="partner_one"></span>
                            <span class="mayhen_love_avatar_slot mayhen_love_avatar_slot--sm" data-avatar-slot="partner_two"></span>
                        </span>
                        <div>
                            <strong class="mayhen_love_mobile_sync_names">
                                <span data-bind-text="partner_one.name">{{ $coupleData['partner_one']['name'] ?? 'Bạn' }}</span>
                                <span class="mayhen_love_heart_sep">&#10084;</span>
                                <span data-bind-text="partner_two.name">{{ $coupleData['partner_two']['name'] ?? 'Người thương' }}</span>
                            </strong>
                            <p class="mayhen_love_mobile_sync_date">Ngày kỷ niệm: <span data-bind-text="start_date_display">{{ $coupleData['start_date_display'] ?? '' }}</span></p>
                            <p class="mayhen_love_mobile_sync_badge" id="mayhenLoveMobileSyncBadge">&#10003; Đã lưu</p>
                        </div>
                    </div>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost mayhen_love_btn--sm" data-nav-view="settings">Cài đặt</button>
                </div>

                <div class="mayhen_love_kpi_grid mayhen_love_kpi_grid--standalone" id="mayhenLoveStandaloneKpiGrid"></div>

                <article class="mayhen_love_card mayhen_love_mood_standalone_card">
                    <div class="mayhen_love_mood_head">
                        <div>
                            <h3 class="mayhen_love_card_title">Biểu đồ gắn kết</h3>
                            <p class="mayhen_love_muted_note">Tâm trạng chung 7 ngày gần nhất — chạm hoặc rê chuột vào đường sóng để xem chi tiết</p>
                        </div>
                        <div class="mayhen_love_mood_controls">
                            <div class="mayhen_love_mood_legend" id="mayhenLoveStandaloneMoodLegend"></div>
                            <button type="button" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--sm" data-open-modal="mood-form">+ Ghi tâm trạng</button>
                        </div>
                    </div>
                    <div class="mayhen_love_chart_host mayhen_love_chart_host--tall" id="mayhenLoveStandaloneMoodChart"></div>
                </article>
            </section>

            {{-- TRANG 6: CÀI ĐẶT & KẾT NỐI 2 EMAIL --}}
            <section class="mayhen_love_view" data-view-panel="settings" aria-label="Cài đặt và kết nối hai người" hidden>
                <div class="mayhen_love_page_header">
                    <h2 class="mayhen_love_page_title">Cài đặt &amp; Cá nhân hóa</h2>
                </div>

                <div class="mayhen_love_settings_grid">
                    <article class="mayhen_love_card mayhen_love_settings_card mayhen_love_settings_card--full" id="mayhenLovePairingSection">
                        <div class="mayhen_love_card_head">
                            <div>
                                <h3 class="mayhen_love_card_title">Kết nối hai người qua Email</h3>
                                <p class="mayhen_love_muted_note">Mỗi cặp đôi chỉ gắn kết duy nhất 2 địa chỉ email để cùng xem và lưu giữ nhật ký yêu thương riêng tư.</p>
                            </div>
                            <span class="mayhen_love_status_badge" id="mayhenLovePairingBadge">Chưa kết nối</span>
                        </div>
                        <div id="mayhenLovePairingBody"></div>
                    </article>

                    <article class="mayhen_love_card mayhen_love_settings_card">
                        <h3 class="mayhen_love_card_title">Thông tin cặp đôi &amp; Ngày yêu</h3>
                        <form id="mayhenLoveProfileForm" class="mayhen_love_form">
                            <div class="mayhen_love_form_row2">
                                <label class="mayhen_love_field">
                                    <span>Tên người thứ nhất</span>
                                    <input type="text" name="partner_one_name" maxlength="80" required>
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Tên gọi thân mật</span>
                                    <input type="text" name="partner_one_nickname" maxlength="80">
                                </label>
                            </div>
                            <div class="mayhen_love_form_row2">
                                <label class="mayhen_love_field">
                                    <span>Tên người thứ hai</span>
                                    <input type="text" name="partner_two_name" maxlength="80" required>
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Tên gọi thân mật</span>
                                    <input type="text" name="partner_two_nickname" maxlength="80">
                                </label>
                            </div>
                            <div class="mayhen_love_form_row3">
                                <label class="mayhen_love_field">
                                    <span>Ngày bắt đầu yêu</span>
                                    <input type="date" name="start_date" required>
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Sinh nhật người 1</span>
                                    <input type="date" name="partner_one_birthday">
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Sinh nhật người 2</span>
                                    <input type="date" name="partner_two_birthday">
                                </label>
                            </div>

                            <div class="mayhen_love_photo_slots">
                                <p class="mayhen_love_field_label">Ảnh cá nhân hóa trên Trang chủ (bấm từng ô để tải ảnh thật của hai bạn)</p>
                                <div class="mayhen_love_photo_slot_grid">
                                    <button type="button" class="mayhen_love_photo_slot" data-quick-upload="partner_one_avatar">
                                        <span class="mayhen_love_photo_slot_thumb" data-photo-slot="partner_one.avatar"></span>
                                        <span>Ảnh đại diện 1</span>
                                    </button>
                                    <button type="button" class="mayhen_love_photo_slot" data-quick-upload="partner_two_avatar">
                                        <span class="mayhen_love_photo_slot_thumb" data-photo-slot="partner_two.avatar"></span>
                                        <span>Ảnh đại diện 2</span>
                                    </button>
                                    <button type="button" class="mayhen_love_photo_slot" data-quick-upload="cover_photo_url">
                                        <span class="mayhen_love_photo_slot_thumb" data-photo-slot="cover_photo_url"></span>
                                        <span>Ảnh bìa Mobile</span>
                                    </button>
                                    <button type="button" class="mayhen_love_photo_slot" data-quick-upload="polaroid_one_url">
                                        <span class="mayhen_love_photo_slot_thumb" data-photo-slot="polaroid_one_url"></span>
                                        <span>Ảnh góc trái</span>
                                    </button>
                                    <button type="button" class="mayhen_love_photo_slot" data-quick-upload="polaroid_two_url">
                                        <span class="mayhen_love_photo_slot_thumb" data-photo-slot="polaroid_two_url"></span>
                                        <span>Ảnh góc phải</span>
                                    </button>
                                </div>
                            </div>

                            <div class="mayhen_love_form_actions">
                                <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Lưu hồ sơ cặp đôi</button>
                            </div>
                        </form>
                    </article>

                    <article class="mayhen_love_card mayhen_love_settings_card">
                        <h3 class="mayhen_love_card_title">Tùy chỉnh lời nhắn &amp; Con số kỷ niệm</h3>
                        <form id="mayhenLoveHomeContentForm" class="mayhen_love_form">
                            <label class="mayhen_love_field">
                                <span>Lời nhắn hiển thị trong hộp "Lời nhắn cho bạn"</span>
                                <textarea name="love_note_content" rows="2" maxlength="500"></textarea>
                            </label>
                            <div class="mayhen_love_form_row2">
                                <label class="mayhen_love_field">
                                    <span>Chữ ký người gửi</span>
                                    <input type="text" name="love_note_author" maxlength="80">
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Dòng cảm xúc dưới tên cặp đôi</span>
                                    <input type="text" name="active_status_field" maxlength="140">
                                </label>
                            </div>
                            <div class="mayhen_love_form_row3">
                                <label class="mayhen_love_field">
                                    <span>Chuyến đi trước đó</span>
                                    <input type="number" name="base_trips_count" min="0" max="9999">
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Số ảnh trước đó</span>
                                    <input type="number" name="base_photos_count" min="0" max="999999">
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Buổi hẹn hò trước đó</span>
                                    <input type="number" name="base_dates_count" min="0" max="9999">
                                </label>
                            </div>
                            <div class="mayhen_love_form_actions">
                                <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Lưu nội dung</button>
                            </div>
                        </form>
                    </article>

                    <article class="mayhen_love_card mayhen_love_settings_card">
                        <h3 class="mayhen_love_card_title">Màu sắc &amp; Hiệu ứng nhẹ nhàng</h3>
                        <div class="mayhen_love_pref_block">
                            <div class="mayhen_love_pref_row">
                                <div>
                                    <strong>Hiệu ứng trái tim mờ trên thẻ đếm ngày</strong>
                                    <p class="mayhen_love_muted_note">Điểm xuyết vài trái tim nhỏ nhẹ nhàng trên nền thẻ đếm ngày.</p>
                                </div>
                                <label class="mayhen_love_switch">
                                    <input type="checkbox" id="mayhenLoveHeartsSwitch" checked>
                                    <span class="mayhen_love_switch_slider"></span>
                                </label>
                            </div>

                            <div class="mayhen_love_theme_picker">
                                <p class="mayhen_love_field_label">Chọn bộ màu yêu thích (9 bảng màu dịu mắt)</p>
                                <div class="mayhen_love_theme_options">
                                    <button type="button" class="mayhen_love_theme_opt is-active" data-select-theme="terracotta">
                                        <span class="mayhen_love_swatch" data-swatch="terracotta"></span>
                                        <span>Đỏ đất ấm</span>
                                    </button>
                                    <button type="button" class="mayhen_love_theme_opt" data-select-theme="dusty_rose">
                                        <span class="mayhen_love_swatch" data-swatch="dusty_rose"></span>
                                        <span>Hồng đất khô</span>
                                    </button>
                                    <button type="button" class="mayhen_love_theme_opt" data-select-theme="sage">
                                        <span class="mayhen_love_swatch" data-swatch="sage"></span>
                                        <span>Xanh xô thơm</span>
                                    </button>
                                    <button type="button" class="mayhen_love_theme_opt" data-select-theme="burgundy">
                                        <span class="mayhen_love_swatch" data-swatch="burgundy"></span>
                                        <span>Rượu vang mận</span>
                                    </button>
                                    <button type="button" class="mayhen_love_theme_opt" data-select-theme="lavender">
                                        <span class="mayhen_love_swatch" data-swatch="lavender"></span>
                                        <span>Tím oải hương</span>
                                    </button>
                                    <button type="button" class="mayhen_love_theme_opt" data-select-theme="ocean_mist">
                                        <span class="mayhen_love_swatch" data-swatch="ocean_mist"></span>
                                        <span>Xanh biển sương</span>
                                    </button>
                                    <button type="button" class="mayhen_love_theme_opt" data-select-theme="champagne_gold">
                                        <span class="mayhen_love_swatch" data-swatch="champagne_gold"></span>
                                        <span>Vàng sâm panh</span>
                                    </button>
                                    <button type="button" class="mayhen_love_theme_opt" data-select-theme="peony_blush">
                                        <span class="mayhen_love_swatch" data-swatch="peony_blush"></span>
                                        <span>Hồng mẫu đơn</span>
                                    </button>
                                    <button type="button" class="mayhen_love_theme_opt" data-select-theme="espresso">
                                        <span class="mayhen_love_swatch" data-swatch="espresso"></span>
                                        <span>Nâu cà phê ấm</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>

                    <article class="mayhen_love_card mayhen_love_settings_card">
                        <h3 class="mayhen_love_card_title">Thông báo qua Email</h3>
                        <p class="mayhen_love_muted_note">Chỉ gửi những khoảnh khắc thực sự quan trọng từ <strong>{{ \App\Models\PlatformSetting::getNoreplyEmail() }}</strong>, tuyệt đối không gửi thư rác.</p>
                        <div class="mayhen_love_pref_block">
                            <div class="mayhen_love_pref_row">
                                <div>
                                    <strong>Nhận thông báo qua Email</strong>
                                    <p class="mayhen_love_muted_note">Bật hoặc tắt toàn bộ thư thông báo cho cặp đôi.</p>
                                </div>
                                <label class="mayhen_love_switch">
                                    <input type="checkbox" data-email-pref="enabled" checked>
                                    <span class="mayhen_love_switch_slider"></span>
                                </label>
                            </div>
                            <div class="mayhen_love_pref_row">
                                <div>
                                    <strong>Lời nhắn cho nhau &amp; Điều ước hoàn thành</strong>
                                    <p class="mayhen_love_muted_note">Báo qua email cho nửa kia khi có lời nhắn mới hoặc hoàn thành điều ước (có giãn cách chống gửi dồn).</p>
                                </div>
                                <label class="mayhen_love_switch">
                                    <input type="checkbox" data-email-pref="direct_messages" checked>
                                    <span class="mayhen_love_switch_slider"></span>
                                </label>
                            </div>
                            <div class="mayhen_love_pref_row">
                                <div>
                                    <strong>Sự kiện, Sinh nhật &amp; Cột mốc (00:00)</strong>
                                    <p class="mayhen_love_muted_note">Tự động gửi lời chúc mừng lúc 00:00 đúng ngày sự kiện đếm ngược, sinh nhật hoặc mốc 100 ngày, 1 năm, 500 ngày...</p>
                                </div>
                                <label class="mayhen_love_switch">
                                    <input type="checkbox" data-email-pref="events_and_milestones" checked>
                                    <span class="mayhen_love_switch_slider"></span>
                                </label>
                            </div>
                            <div class="mayhen_love_pref_row">
                                <div>
                                    <strong>Thư hỏi thăm dịu dàng định kỳ</strong>
                                    <p class="mayhen_love_muted_note">Thi thoảng gửi 1 lời hỏi thăm nhẹ nhàng (tối đa 1 lần mỗi 14 ngày, không gửi trùng ngày có sự kiện).</p>
                                </div>
                                <label class="mayhen_love_switch">
                                    <input type="checkbox" data-email-pref="warm_checkins" checked>
                                    <span class="mayhen_love_switch_slider"></span>
                                </label>
                            </div>
                        </div>
                    </article>

                    <article class="mayhen_love_card mayhen_love_settings_card">
                        <h3 class="mayhen_love_card_title">Làm mới dữ liệu</h3>
                        <p class="mayhen_love_muted_note">Mọi kỷ niệm và ảnh của hai bạn đều được lưu riêng trên tài khoản. Nếu muốn bắt đầu lại từ trang trắng, bạn có thể xóa toàn bộ kỷ niệm, sự kiện, điều ước và ảnh đã tải (vẫn giữ tên, ngày yêu và kết nối 2 email).</p>
                        <div class="mayhen_love_data_actions">
                            <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost" id="mayhenLoveResetSampleBtn">Xóa dữ liệu &amp; làm mới từ đầu</button>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </div>

    {{-- Mobile Bottom Navigation Bar (5 nút chuẩn ảnh thiết kế mẫu) --}}
    <nav class="mayhen_love_bottom_nav" id="mayhenLoveBottomNav" aria-label="Điều hướng đáy trên điện thoại" @if($needsSetup) hidden @endif>
        <button type="button" class="mayhen_love_bnav_item is-active" data-nav-view="home" aria-label="Trang chủ">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/></svg>
            <span>Trang chủ</span>
        </button>
        <button type="button" class="mayhen_love_bnav_item" data-nav-view="memories" aria-label="Nhật ký">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/></svg>
            <span>Nhật ký</span>
        </button>
        <button type="button" class="mayhen_love_bnav_item" data-nav-view="milestones" aria-label="Cột mốc">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>
            <span>Cột mốc</span>
        </button>
        <button type="button" class="mayhen_love_bnav_item" data-nav-view="wishes" aria-label="Ước nguyện">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2 5.5A2.5 2.5 0 0 1 4.5 3H12v17H4.5A2.5 2.5 0 0 0 2 22.5V5.5Z"/><path d="M22 5.5A2.5 2.5 0 0 0 19.5 3H12v17h7.5a2.5 2.5 0 0 1 2.5 2.5V5.5Z"/></svg>
            <span>Ước nguyện</span>
        </button>
        <button type="button" class="mayhen_love_bnav_item" data-nav-view="stats" aria-label="Cá nhân">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Cá nhân</span>
        </button>
    </nav>

    {{-- 2 Bottom Sheets cho Mobile (mặc định ẩn hoàn toàn) --}}
    <div class="mayhen_love_sheet_backdrop" id="mayhenLoveSheetBackdrop" hidden></div>

    <div class="mayhen_love_sheet" id="mayhenLoveMilestoneSheet" hidden role="dialog" aria-modal="true" aria-label="Cột mốc và Kỷ niệm">
        <div class="mayhen_love_sheet_handle"></div>
        <div class="mayhen_love_sheet_head">
            <div>
                <h3>Cột mốc &amp; Kỷ niệm</h3>
                <p>Cột mốc sắp tới &amp; hành trình đã qua</p>
            </div>
            <button type="button" class="mayhen_love_sheet_close" data-close-sheet="true" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_love_sheet_body" id="mayhenLoveMilestoneSheetBody"></div>
    </div>

    <div class="mayhen_love_sheet" id="mayhenLoveWidgetSheet" hidden role="dialog" aria-modal="true" aria-label="Tiện ích và Thao tác nhanh">
        <div class="mayhen_love_sheet_handle"></div>
        <div class="mayhen_love_sheet_head">
            <div>
                <h3>Tiện ích &amp; Thao tác nhanh</h3>
                <p>Xem nhanh nhịp đập yêu thương</p>
            </div>
            <button type="button" class="mayhen_love_sheet_close" data-close-sheet="true" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_love_sheet_body" id="mayhenLoveWidgetSheetBody"></div>
    </div>

    {{-- Các Modal & Lightbox (mặc định ẩn hoàn toàn) --}}
    <div class="mayhen_love_modal_backdrop" id="mayhenLoveModalBackdrop" hidden></div>

    <div class="mayhen_love_modal mayhen_love_modal--wide" id="mayhenLoveModalMemoryDetail" hidden role="dialog" aria-modal="true" aria-label="Chi tiết kỷ niệm">
        <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        <div class="mayhen_love_mem_detail" id="mayhenLoveMemDetailBody"></div>
    </div>

    <div class="mayhen_love_modal" id="mayhenLoveModalMemoryForm" hidden role="dialog" aria-modal="true" aria-label="Thêm kỷ niệm">
        <div class="mayhen_love_modal_head">
            <h3 id="mayhenLoveMemoryFormTitle">Thêm kỷ niệm mới</h3>
            <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        </div>
        <form id="mayhenLoveMemoryForm" class="mayhen_love_form">
            <input type="hidden" name="memory_id" value="">
            <input type="hidden" name="photo_url" value="">
            <div class="mayhen_love_polaroid_picker">
                <div class="mayhen_love_polaroid_preview" id="mayhenLoveMemPreviewBox">
                    <img alt="Xem trước ảnh kỷ niệm" id="mayhenLoveMemPreviewImg" hidden>
                    <span class="mayhen_love_picker_empty" id="mayhenLoveMemPreviewEmpty">Chưa chọn ảnh</span>
                </div>
                <div class="mayhen_love_polaroid_picker_meta">
                    <label class="mayhen_love_btn mayhen_love_btn--soft mayhen_love_btn--sm mayhen_love_file_label">
                        <input type="file" accept="image/jpeg,image/png,image/webp" id="mayhenLoveMemFileInput" hidden>
                        Chọn ảnh từ máy
                    </label>
                    <p class="mayhen_love_muted_note">Hỗ trợ ảnh JPG, PNG, WebP (tối đa 5MB).</p>
                </div>
            </div>
            <label class="mayhen_love_field">
                <span>Tiêu đề kỷ niệm</span>
                <input type="text" name="title" maxlength="160" required placeholder="Ví dụ: Chuyến đi Đà Lạt đầu tiên">
            </label>
            <div class="mayhen_love_form_row2">
                <label class="mayhen_love_field">
                    <span>Ngày diễn ra</span>
                    <input type="date" name="memory_date" required>
                </label>
                <label class="mayhen_love_field">
                    <span>Danh mục</span>
                    <select name="category" required>
                        <option value="trip">Chuyến đi</option>
                        <option value="date">Hẹn hò</option>
                        <option value="milestone">Cột mốc</option>
                    </select>
                </label>
            </div>
            <label class="mayhen_love_field">
                <span>Thẻ gợi nhớ (cách nhau bằng dấu cách)</span>
                <input type="text" name="hashtags" placeholder="#DuLịch #ĐàLạt #KỷNiệm">
            </label>
            <label class="mayhen_love_field">
                <span>Nhật ký kỷ niệm</span>
                <textarea name="content" rows="4" maxlength="4000" required placeholder="Ghi lại cảm xúc dịu dàng của hai bạn hôm ấy..."></textarea>
            </label>
            <div class="mayhen_love_form_actions">
                <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost" data-close-modal="true">Hủy</button>
                <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Lưu kỷ niệm</button>
            </div>
        </form>
    </div>

    <div class="mayhen_love_modal" id="mayhenLoveModalEventForm" hidden role="dialog" aria-modal="true" aria-label="Thêm sự kiện đếm ngược">
        <div class="mayhen_love_modal_head">
            <h3 id="mayhenLoveEventFormTitle">Thêm sự kiện đếm ngược</h3>
            <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        </div>
        <form id="mayhenLoveEventForm" class="mayhen_love_form">
            <input type="hidden" name="event_id" value="">
            <label class="mayhen_love_field">
                <span>Tên sự kiện</span>
                <input type="text" name="title" maxlength="140" required placeholder="Ví dụ: Sinh nhật người yêu, Chuyến đi Đà Lạt...">
            </label>
            <div class="mayhen_love_form_row2">
                <label class="mayhen_love_field">
                    <span>Ngày diễn ra</span>
                    <input type="date" name="event_date" required>
                </label>
                <label class="mayhen_love_field">
                    <span>Màu thẻ hiển thị</span>
                    <select name="theme_tone">
                        <option value="blush">Hồng phấn kem dịu</option>
                        <option value="sage">Xanh xô thơm dịu</option>
                    </select>
                </label>
            </div>
            <label class="mayhen_love_checkbox_row">
                <input type="checkbox" name="is_recurring">
                <span>Lặp lại hằng năm (phù hợp sinh nhật, kỷ niệm ngày yêu)</span>
            </label>
            <label class="mayhen_love_field">
                <span>Ghi chú ngắn (tùy chọn)</span>
                <input type="text" name="note" maxlength="255" placeholder="Lời nhắc nhỏ cho ngày đặc biệt này...">
            </label>
            <div class="mayhen_love_form_actions mayhen_love_form_actions--spread">
                <button type="button" class="mayhen_love_btn mayhen_love_btn--danger-text" id="mayhenLoveDeleteEventBtn" hidden>Xóa sự kiện</button>
                <div class="mayhen_love_form_actions_group">
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost" data-close-modal="true">Hủy</button>
                    <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Lưu sự kiện</button>
                </div>
            </div>
        </form>
    </div>

    <div class="mayhen_love_modal" id="mayhenLoveModalWishForm" hidden role="dialog" aria-modal="true" aria-label="Thêm điều ước">
        <div class="mayhen_love_modal_head">
            <h3>Thêm điều ước mới</h3>
            <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        </div>
        <form id="mayhenLoveWishForm" class="mayhen_love_form">
            <label class="mayhen_love_field">
                <span>Điều hai mình muốn làm cùng nhau</span>
                <input type="text" name="title" maxlength="160" required placeholder="Ví dụ: Cùng nhau ngắm bình minh biển...">
            </label>
            <label class="mayhen_love_field">
                <span>Kế hoạch dự kiến</span>
                <input type="text" name="plan_note" maxlength="120" placeholder="Đang lên kế hoạch / Mùa hè này / Dự định năm tới">
            </label>
            <div class="mayhen_love_form_actions">
                <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost" data-close-modal="true">Hủy</button>
                <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Thêm vào Sổ ước nguyện</button>
            </div>
        </form>
    </div>

    <div class="mayhen_love_modal" id="mayhenLoveModalLoveNote" hidden role="dialog" aria-modal="true" aria-label="Gửi yêu thương">
        <div class="mayhen_love_modal_head">
            <h3>Gửi lời nhắn yêu thương</h3>
            <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        </div>
        <form id="mayhenLoveNoteForm" class="mayhen_love_form">
            <div class="mayhen_love_quick_chips">
                <button type="button" data-note-preset="Hôm nay đi làm nhớ giữ ấm nhé!">Nhớ giữ ấm nhé!</button>
                <button type="button" data-note-preset="Cảm ơn vì luôn ở bên cạnh và dịu dàng với mình.">Cảm ơn đã ở bên</button>
                <button type="button" data-note-preset="Tối nay đi ăn món bạn thích cùng nhau nhé!">Hẹn ăn tối nay</button>
                <button type="button" data-note-preset="Chỉ muốn nhắn một câu là đang rất nhớ bạn.">Đang rất nhớ bạn</button>
            </div>
            <label class="mayhen_love_field">
                <span>Lời nhắn gửi nửa kia</span>
                <textarea name="message" rows="3" maxlength="500" required placeholder="Viết vài dòng ấm áp cho hôm nay..."></textarea>
            </label>
            <label class="mayhen_love_field">
                <span>Chữ ký nhỏ</span>
                <input type="text" name="author" maxlength="80" placeholder="Ví dụ: Thương nhiều - Linh">
            </label>
            <div class="mayhen_love_form_actions">
                <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost" data-close-modal="true">Đóng</button>
                <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Gửi yêu thương</button>
            </div>
        </form>
    </div>

    <div class="mayhen_love_modal" id="mayhenLoveModalTodayMoment" hidden role="dialog" aria-modal="true" aria-label="Cập nhật khoảnh khắc hôm nay">
        <div class="mayhen_love_modal_head">
            <h3>Khoảnh khắc hôm nay</h3>
            <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        </div>
        <form id="mayhenLoveTodayForm" class="mayhen_love_form">
            <input type="hidden" name="today_moment_photo_url" value="">
            <div class="mayhen_love_polaroid_picker">
                <div class="mayhen_love_polaroid_preview" id="mayhenLoveTodayPreviewBox">
                    <img alt="Xem trước ảnh hôm nay" id="mayhenLoveTodayPreviewImg" hidden>
                    <span class="mayhen_love_picker_empty" id="mayhenLoveTodayPreviewEmpty">Chưa chọn ảnh</span>
                </div>
                <div class="mayhen_love_polaroid_picker_meta">
                    <label class="mayhen_love_btn mayhen_love_btn--soft mayhen_love_btn--sm mayhen_love_file_label">
                        <input type="file" accept="image/jpeg,image/png,image/webp" id="mayhenLoveTodayFileInput" hidden>
                        Đổi ảnh hôm nay
                    </label>
                    <p class="mayhen_love_muted_note">Hiển thị ngay trên khung ảnh ở giữa Trang chủ.</p>
                </div>
            </div>
            <label class="mayhen_love_field">
                <span>Dòng chú thích ngắn</span>
                <textarea name="today_moment_caption" rows="2" maxlength="255" required placeholder="Hôm nay hai đứa đã làm gì cùng nhau..."></textarea>
            </label>
            <div class="mayhen_love_form_actions">
                <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost" data-close-modal="true">Hủy</button>
                <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Cập nhật khoảnh khắc</button>
            </div>
        </form>
    </div>

    <div class="mayhen_love_modal" id="mayhenLoveModalMoodForm" hidden role="dialog" aria-modal="true" aria-label="Ghi tâm trạng hôm nay">
        <div class="mayhen_love_modal_head">
            <h3>Ghi tâm trạng hôm nay</h3>
            <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        </div>
        <form id="mayhenLoveMoodForm" class="mayhen_love_form">
            <div class="mayhen_love_mood_picker" id="mayhenLoveMoodPicker">
                <button type="button" class="mayhen_love_mood_choice is-selected" data-score="5" data-label="Rất hạnh phúc">
                    <span class="mayhen_love_mood_dot is-5"></span>
                    <strong>Rất hạnh phúc</strong>
                </button>
                <button type="button" class="mayhen_love_mood_choice" data-score="4" data-label="Bình yên">
                    <span class="mayhen_love_mood_dot is-4"></span>
                    <strong>Bình yên</strong>
                </button>
                <button type="button" class="mayhen_love_mood_choice" data-score="3" data-label="Đang nhớ nhau">
                    <span class="mayhen_love_mood_dot is-3"></span>
                    <strong>Đang nhớ nhau</strong>
                </button>
                <button type="button" class="mayhen_love_mood_choice" data-score="2" data-label="Hơi bận rộn">
                    <span class="mayhen_love_mood_dot is-2"></span>
                    <strong>Hơi bận rộn</strong>
                </button>
                <button type="button" class="mayhen_love_mood_choice" data-score="1" data-label="Hơi mệt mỏi">
                    <span class="mayhen_love_mood_dot is-1"></span>
                    <strong>Hơi mệt mỏi</strong>
                </button>
            </div>
            <label class="mayhen_love_field">
                <span>Đôi lời ngắn về hôm nay (tùy chọn)</span>
                <input type="text" name="note" maxlength="200" placeholder="Ví dụ: Vừa tan làm, nhớ bạn nhiều...">
            </label>
            <div class="mayhen_love_form_actions">
                <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost" data-close-modal="true">Đóng</button>
                <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Lưu tâm trạng</button>
            </div>
        </form>
    </div>

    <div class="mayhen_love_modal mayhen_love_modal--wide" id="mayhenLoveModalGuide" hidden role="dialog" aria-modal="true" aria-label="Hướng dẫn sử dụng Đếm Ngày Yêu">
        <div class="mayhen_love_modal_head">
            <h3>Hướng dẫn sử dụng Đếm Ngày Yêu</h3>
            <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_love_guide_body">
            <p class="mayhen_love_muted_note">Không gian này hoàn toàn riêng tư và chỉ lưu dữ liệu thật của hai bạn. Dưới đây là 6 thao tác chính để sử dụng trọn vẹn:</p>
            <ol class="mayhen_love_guide_list">
                <li>
                    <strong>1. Kết nối đúng 2 email riêng tư</strong>
                    <p>Mở mục <em>Cài đặt</em> &rarr; nhập email của người thương rồi bấm gửi lời mời, hoặc sao chép đường link gửi qua Zalo. Khi nửa kia bấm đồng ý, cả hai cùng dùng chung dữ liệu và không ai khác có thể ghép thêm.</p>
                </li>
                <li>
                    <strong>2. Đếm ngày yêu &amp; chuyển chế độ đếm từng giây</strong>
                    <p>Chạm trực tiếp vào con số ngày ở giữa Trang chủ để chuyển đổi qua lại giữa hiển thị tổng số ngày và đồng hồ đếm từng năm, tháng, ngày, giờ, phút, giây.</p>
                </li>
                <li>
                    <strong>3. Tải ảnh đại diện &amp; khung ảnh của hai bạn</strong>
                    <p>Bấm vào hai vòng tròn ảnh đại diện, hai khung ảnh Polaroid hai bên số ngày, hoặc thẻ <em>Khoảnh khắc hôm nay</em> để chọn ảnh thật từ điện thoại hay máy tính.</p>
                </li>
                <li>
                    <strong>4. Lưu Nhật ký yêu thương</strong>
                    <p>Vào mục <em>Kỷ niệm</em> &rarr; bấm <em>+ Thêm kỷ niệm</em> để lưu ảnh, ngày diễn ra, thẻ gợi nhớ (#ĐàLạt, #HẹnHò...), thả tim và viết bình luận qua lại giữa hai người.</p>
                </li>
                <li>
                    <strong>5. Sự kiện đếm ngược &amp; Cột mốc tự động</strong>
                    <p>Các cột mốc 100 ngày, 1 năm, 500 ngày, 1.000 ngày... được tự tính từ ngày bắt đầu yêu. Bấm <em>+ Thêm sự kiện</em> để tạo đếm ngược sinh nhật hay chuyến đi sắp tới, và bấm vào từng mốc đã qua để gắn ảnh kỷ niệm.</p>
                </li>
                <li>
                    <strong>6. Sổ ước nguyện &amp; Biểu đồ tâm trạng chung</strong>
                    <p>Ghi lại những điều cả hai muốn làm cùng nhau, đánh dấu hoàn thành kèm ảnh chứng nhận; mỗi ngày chọn cảm xúc của bạn ở mục <em>Thống kê</em> để vẽ đường sóng gắn kết của hai người.</p>
                </li>
            </ol>
            <div class="mayhen_love_form_actions">
                <button type="button" class="mayhen_love_btn mayhen_love_btn--primary" data-close-modal="true">Đã hiểu, bắt đầu ngay</button>
            </div>
        </div>
    </div>

    <div class="mayhen_love_lightbox" id="mayhenLoveLightbox" hidden role="dialog" aria-modal="true" aria-label="Xem ảnh lớn">
        <button type="button" class="mayhen_love_lightbox_close" id="mayhenLoveLightboxClose" aria-label="Đóng xem ảnh">&times;</button>
        <div class="mayhen_love_lightbox_frame">
            <img alt="Ảnh kỷ niệm phóng to" id="mayhenLoveLightboxImg">
            <div class="mayhen_love_lightbox_bar">
                <p id="mayhenLoveLightboxCaption"></p>
                <button type="button" class="mayhen_love_btn mayhen_love_btn--soft mayhen_love_btn--sm" id="mayhenLoveLightboxReplaceBtn" hidden>Thay ảnh này</button>
            </div>
        </div>
    </div>

    <input type="file" id="mayhenLoveHiddenFileInput" accept="image/jpeg,image/png,image/webp" hidden>
    <div class="mayhen_love_toast_host" id="mayhenLoveToastHost" aria-live="polite"></div>
    <div class="mayhen_love_burst_host" id="mayhenLoveBurstHost" aria-hidden="true"></div>

    {{-- Lớp phủ tải đồng bộ theo bộ màu đang chọn (ngăn bấm trùng nhiều lần khi lưu / tải ảnh) --}}
    <div class="mayhen_love_busy_overlay" id="mayhenLoveBusyOverlay" role="status" aria-live="polite" aria-busy="true" hidden>
        <div class="mayhen_love_busy_card">
            <div class="mayhen_love_busy_spinner" aria-hidden="true">
                <span class="mayhen_love_busy_ring"></span>
                <svg class="mayhen_love_busy_heart" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                </svg>
            </div>
            <p class="mayhen_love_busy_title" id="mayhenLoveBusyTitle">Đang lưu thay đổi...</p>
            <span class="mayhen_love_busy_sub">Vui lòng đợi trong giây lát</span>
        </div>
    </div>

    @include('client.pages.love-counter.partials.pwa-install-modal')
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/love-counter.js') }}"></script>
    <script type="module" src="{{ asset_v('assets/client/js/pages/love-counter-pwa.js') }}"></script>
@endpush

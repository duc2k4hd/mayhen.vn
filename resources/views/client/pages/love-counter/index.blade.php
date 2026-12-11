@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $canonicalUrl = route('love_counter.index');
    $ogImage = asset('assets/client/images/love-counter/couple-hero.webp');
    $coupleData = $initialState['couple'] ?? [];
    $accentTheme = $coupleData['accent_theme'] ?? 'terracotta';

    $apiEndpoints = [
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
        'login' => route('login', ['redirect' => '/dem-ngay-yeu']),
        'register' => route('register', ['redirect' => '/dem-ngay-yeu']),
    ];

    $schemaApp = [
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => 'Chúng Mình — Ứng Dụng Đếm Ngày Yêu & Nhật Ký Cặp Đôi',
        'url' => $canonicalUrl,
        'applicationCategory' => 'LifestyleApplication',
        'operatingSystem' => 'Web, iOS, Android',
        'inLanguage' => 'vi',
        'offers' => [
            '@type' => 'Offer',
            'price' => '0',
            'priceCurrency' => 'VND',
        ],
        'description' => 'Ứng dụng đếm ngày yêu tối giản, lãng mạn và riêng tư dành riêng cho 2 người: ghép đôi qua email, nhật ký kỷ niệm Polaroid, đếm ngược sự kiện, sổ ước nguyện và biểu đồ tâm trạng chung.',
    ];

    $schemaBreadcrumb = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Trang chủ',
                'item' => route('home'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Chúng Mình — Đếm Ngày Yêu',
                'item' => $canonicalUrl,
            ],
        ],
    ];
    $bootstrapPayload = [
        'state' => $initialState,
        'endpoints' => $apiEndpoints,
        'flashNotice' => $flashNotice,
        'flashError' => $flashError,
    ];
@endphp

@section('title', 'Chúng Mình — Đếm Ngày Yêu & Nhật Ký Cặp Đôi Riêng Tư')
@section('meta_description', 'Ứng dụng web đếm ngày yêu Chúng Mình dành riêng cho cặp đôi (1 cặp đôi gắn kết duy nhất 2 email): đếm ngày yêu theo giây, nhật ký ảnh Polaroid, cột mốc kỷ niệm, sổ ước nguyện và biểu đồ tâm trạng chung miễn phí.')
@section('meta_keywords', 'đếm ngày yêu, ứng dụng đếm ngày yêu, chúng mình, nhật ký tình yêu, kỷ niệm cặp đôi, sổ ước nguyện cặp đôi, mayhen')
@section('canonical', $canonicalUrl)
@section('og_title', 'Chúng Mình — Đếm Ngày Yêu & Nhật Ký Cặp Đôi Riêng Tư | ' . $brandName)
@section('og_description', 'Đếm từng ngày bên nhau, lưu giữ nhật ký ảnh Polaroid, sổ ước nguyện và đồng bộ riêng tư giữa đúng 2 email của hai bạn.')
@section('og_image', $ogImage)
@section('hide_chrome', '1')
@section('body_class', 'mayhen_love_body')
@section('main_class', 'mayhen_love_main_host')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/love-counter.css') }}">
@endpush

@push('head_scripts')
    <script type="application/ld+json">{!! json_encode($schemaApp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    <script type="application/ld+json">{!! json_encode($schemaBreadcrumb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="mayhen_love_app" id="mayhenLoveApp" data-theme="{{ $accentTheme }}" data-view="home">
    {{-- Nạp dữ liệu khởi tạo an toàn bằng JSON thuần (không inline script thực thi) --}}
    <script type="application/json" id="mayhenLoveBootstrap">{!! json_encode($bootstrapPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>

    {{-- Khung Desktop & Tablet Top Bar --}}
    <header class="mayhen_love_topbar" aria-label="Thanh đầu trang Chúng Mình">
        <div class="mayhen_love_topbar_left">
            <button type="button" class="mayhen_love_icon_btn mayhen_love_tablet_menu_btn" id="mayhenLoveSidebarToggle" aria-label="Mở danh mục">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
            </button>
            <button type="button" class="mayhen_love_brand" data-nav-view="home" aria-label="Về Trang chủ Chúng Mình">
                <span class="mayhen_love_brand_mark" aria-hidden="true">
                    <svg viewBox="0 0 28 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11.2 19.6S3.5 14.5 3.5 8.8a4.3 4.3 0 0 1 7.7-2.6 4.3 4.3 0 0 1 7.7 2.6c0 1.4-.4 2.7-1.1 3.9"/>
                        <path d="M17.4 20.8s6.6-4.3 6.6-9.1a3.7 3.7 0 0 0-6.6-2.2 3.7 3.7 0 0 0-6.6 2.2c0 4.8 6.6 9.1 6.6 9.1Z"/>
                    </svg>
                </span>
                <span class="mayhen_love_brand_name">Chúng Mình</span>
            </button>
            <a href="{{ route('home') }}" class="mayhen_love_back_home" title="Quay về trang chủ Mây Hẹn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                <span>Mây Hẹn</span>
            </a>
        </div>

        <div class="mayhen_love_topbar_right">
            <button type="button" class="mayhen_love_top_profile" data-nav-view="settings" aria-label="Mở nhanh hồ sơ cặp đôi">
                <span class="mayhen_love_avatar_pair_sm">
                    <img src="{{ $coupleData['partner_one']['avatar'] ?? asset('assets/client/images/love-counter/avatar-him.webp') }}" alt="Ảnh đại diện người thứ nhất" data-bind-src="partner_one.avatar">
                    <img src="{{ $coupleData['partner_two']['avatar'] ?? asset('assets/client/images/love-counter/avatar-her.webp') }}" alt="Ảnh đại diện người thứ hai" data-bind-src="partner_two.avatar">
                </span>
                <span class="mayhen_love_top_names" data-bind-text="couple_amp_names">
                    {{ ($coupleData['partner_one']['name'] ?? 'Duy Anh') . ' & ' . ($coupleData['partner_two']['name'] ?? 'Khánh Linh') }}
                </span>
            </button>

            <div class="mayhen_love_notif_wrap">
                <button type="button" class="mayhen_love_icon_btn" id="mayhenLoveBellBtn" aria-label="Thông báo kỷ niệm và lời nhắn" aria-expanded="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                    <span class="mayhen_love_bell_dot" id="mayhenLoveBellDot" hidden></span>
                </button>
                <div class="mayhen_love_notif_dropdown" id="mayhenLoveNotifDropdown" hidden role="region" aria-label="Danh sách thông báo">
                    <div class="mayhen_love_notif_head">
                        <span>Nhắc hẹn &amp; Lời nhắn</span>
                        <button type="button" class="mayhen_love_text_btn" id="mayhenLoveMarkReadBtn">Đã đọc hết</button>
                    </div>
                    <div class="mayhen_love_notif_list" id="mayhenLoveNotifList"></div>
                </div>
            </div>

            <button type="button" class="mayhen_love_icon_btn" data-nav-view="settings" aria-label="Mở Cài đặt">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="3"/>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08A1.65 1.65 0 0 0 10 3.09V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>
                </svg>
            </button>
        </div>
    </header>

    {{-- Lớp mờ phủ khi mở drawer trên Tablet --}}
    <div class="mayhen_love_drawer_backdrop" id="mayhenLoveDrawerBackdrop" hidden></div>

    {{-- Thân ứng dụng: Sidebar trái + Nội dung chính phải --}}
    <div class="mayhen_love_shell">
        <aside class="mayhen_love_sidebar" id="mayhenLoveSidebar" aria-label="Điều hướng chính">
            <nav class="mayhen_love_nav">
                <button type="button" class="mayhen_love_nav_item is-active" data-nav-view="home">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9.5 21v-6a2.5 2.5 0 0 1 5 0v6"/></svg>
                    <span>Trang chủ</span>
                </button>
                <button type="button" class="mayhen_love_nav_item" data-nav-view="memories">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/></svg>
                    <span>Kỷ niệm</span>
                </button>
                <button type="button" class="mayhen_love_nav_item" data-nav-view="milestones">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="3"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Sự kiện &amp; Cột mốc</span>
                </button>
                <button type="button" class="mayhen_love_nav_item" data-nav-view="wishes">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M2 5.5A2.5 2.5 0 0 1 4.5 3H12v17H4.5A2.5 2.5 0 0 0 2 22.5V5.5Z"/><path d="M22 5.5A2.5 2.5 0 0 0 19.5 3H12v17h7.5a2.5 2.5 0 0 1 2.5 2.5V5.5Z"/></svg>
                    <span>Sổ ước nguyện</span>
                </button>
                <button type="button" class="mayhen_love_nav_item" data-nav-view="stats">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><line x1="6" y1="20" x2="6" y2="14"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="18" y1="20" x2="18" y2="10"/></svg>
                    <span>Thống kê</span>
                </button>
                <button type="button" class="mayhen_love_nav_item" data-nav-view="settings">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08A1.65 1.65 0 0 0 10 3.09V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                    <span>Cài đặt</span>
                </button>
            </nav>

            <div class="mayhen_love_sidebar_footer">
                <button type="button" class="mayhen_love_pair_pill" id="mayhenLoveSidebarPairPill" data-open-pairing="true">
                    <span class="mayhen_love_pair_dot" id="mayhenLoveSidebarPairDot"></span>
                    <span class="mayhen_love_pair_pill_text" id="mayhenLoveSidebarPairText">Không gian 2 email</span>
                </button>
            </div>
        </aside>

        <div class="mayhen_love_workspace">
            {{-- Thanh đầu trang riêng cho Mobile ở các trang chức năng (ẩn trên Trang chủ Mobile vì có Hero Photo Header) --}}
            <div class="mayhen_love_mobile_pagebar" id="mayhenLoveMobilePagebar">
                <h1 class="mayhen_love_mobile_pagetitle" id="mayhenLoveMobilePageTitle">Nhật ký</h1>
                <div class="mayhen_love_mobile_pageactions">
                    <button type="button" class="mayhen_love_icon_btn" id="mayhenLoveMobileSearchToggle" aria-label="Tìm kiếm kỷ niệm">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </button>
                    <button type="button" class="mayhen_love_icon_btn" data-open-notifications="true" aria-label="Thông báo">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    </button>
                </div>
            </div>

            {{-- Banner mềm cho khách xem bản mẫu hoặc người dùng có lời mời ghép đôi chờ duyệt --}}
            <div class="mayhen_love_banner_stack" id="mayhenLoveBannerStack">
                <div class="mayhen_love_guest_banner" id="mayhenLoveGuestBanner" @if(!empty($initialState['is_authenticated'])) hidden @endif>
                    <div class="mayhen_love_guest_banner_copy">
                        <strong>Bản xem thử Chúng Mình</strong>
                        <span>Đăng nhập miễn phí để tạo không gian riêng cho 2 email của hai bạn và đồng bộ ảnh thật.</span>
                    </div>
                    <div class="mayhen_love_guest_banner_actions">
                        <a href="{{ route('login', ['redirect' => '/dem-ngay-yeu']) }}" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--sm">Đăng nhập mở không gian riêng</a>
                    </div>
                </div>

                <div class="mayhen_love_invite_banner" id="mayhenLoveIncomingInviteBanner" hidden>
                    <div class="mayhen_love_invite_banner_left">
                        <img src="{{ asset('assets/client/images/love-counter/avatar-him.webp') }}" alt="Người mời" id="mayhenLoveIncomingAvatar">
                        <div>
                            <strong id="mayhenLoveIncomingTitle">Bạn nhận được lời mời ghép đôi!</strong>
                            <span id="mayhenLoveIncomingMeta">Chấp nhận để cùng chia sẻ nhật ký, kỷ niệm và đếm ngày yêu.</span>
                        </div>
                    </div>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--sm" id="mayhenLoveAcceptIncomingBtn">Chấp nhận ghép đôi</button>
                </div>
            </div>

            {{-- ============================================================
                 TRANG 1: TRANG CHỦ (DASHBOARD — DESKTOP BENTO + MOBILE APP)
            ============================================================ --}}
            <section class="mayhen_love_view is-active" data-view-panel="home" aria-label="Trang chủ đếm ngày yêu">
                {{-- A. MOBILE NATIVE HERO LAYOUT (Chỉ hiện trên <= 768px) --}}
                <div class="mayhen_love_mobile_home">
                    <div class="mayhen_love_mobile_hero">
                        <img src="{{ $coupleData['cover_photo_url'] ?? asset('assets/client/images/love-counter/couple-hero.webp') }}" alt="Ảnh bìa cặp đôi Chúng Mình" class="mayhen_love_mobile_hero_img" data-bind-src="cover_photo_url">
                        <div class="mayhen_love_mobile_hero_fade" aria-hidden="true"></div>

                        <div class="mayhen_love_mobile_hero_bar">
                            <a href="{{ route('home') }}" class="mayhen_love_mobile_brand" aria-label="Chúng Mình — Mây Hẹn">
                                <svg viewBox="0 0 28 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M11.2 19.6S3.5 14.5 3.5 8.8a4.3 4.3 0 0 1 7.7-2.6 4.3 4.3 0 0 1 7.7 2.6c0 1.4-.4 2.7-1.1 3.9"/><path d="M17.4 20.8s6.6-4.3 6.6-9.1a3.7 3.7 0 0 0-6.6-2.2 3.7 3.7 0 0 0-6.6 2.2c0 4.8 6.6 9.1 6.6 9.1Z"/></svg>
                                <span>Chúng Mình</span>
                            </a>
                            <div class="mayhen_love_mobile_hero_actions">
                                <button type="button" class="mayhen_love_hero_icon_btn" id="mayhenLoveOpenWidgetSheetBtn" aria-label="Mở Tiện ích nhanh">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.8"/><rect x="14" y="3" width="7" height="7" rx="1.8"/><rect x="3" y="14" width="7" height="7" rx="1.8"/><rect x="14" y="14" width="7" height="7" rx="1.8"/></svg>
                                </button>
                                <button type="button" class="mayhen_love_hero_icon_btn" data-open-notifications="true" aria-label="Mở thông báo">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="mayhen_love_mobile_hero_counter">
                            <button type="button" class="mayhen_love_mobile_days_btn" id="mayhenLoveOpenMilestoneSheetBtn" aria-label="Xem Cột mốc và Kỷ niệm">
                                <span class="mayhen_love_mobile_days_num" data-bind-text="days_formatted">{{ number_format((int) ($coupleData['days_together'] ?? 1234), 0, '.', ',') }}</span>
                                <span class="mayhen_love_mobile_days_sub">ngày bên nhau</span>
                            </button>
                            <div class="mayhen_love_mobile_avatars">
                                <button type="button" class="mayhen_love_avatar_ring_sm" data-quick-upload="partner_one_avatar" aria-label="Đổi ảnh người thứ nhất">
                                    <img src="{{ $coupleData['partner_one']['avatar'] ?? asset('assets/client/images/love-counter/avatar-him.webp') }}" alt="Ảnh đại diện 1" data-bind-src="partner_one.avatar">
                                </button>
                                <button type="button" class="mayhen_love_avatar_ring_sm" data-quick-upload="partner_two_avatar" aria-label="Đổi ảnh người thứ hai">
                                    <img src="{{ $coupleData['partner_two']['avatar'] ?? asset('assets/client/images/love-counter/avatar-her.webp') }}" alt="Ảnh đại diện 2" data-bind-src="partner_two.avatar">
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
                            <p class="mayhen_love_mobile_util_text" data-bind-text="today_moment_caption">{{ $coupleData['today_moment_caption'] ?? 'Hôm nay đi ăn kem hồ Tây, trời se lạnh...' }}</p>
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
                            <p class="mayhen_love_letter_body" data-bind-text="love_note_content">{{ $coupleData['love_note_content'] ?? 'Hôm nay đi làm nhớ giữ ấm nhé!' }}</p>
                            <p class="mayhen_love_letter_sign" data-bind-text="love_note_author">{{ $coupleData['love_note_author'] ?? 'Thương nhiều - Linh' }}</p>
                        </div>
                    </div>
                </div>

                {{-- B. DESKTOP & TABLET BENTO DASHBOARD --}}
                <div class="mayhen_love_bento_desktop">
                    {{-- Hàng trên: tỷ lệ 2 : 1 --}}
                    <div class="mayhen_love_bento_top">
                        {{-- 1.1 Thẻ Đếm Ngày Yêu Trung Tâm --}}
                        <article class="mayhen_love_card mayhen_love_counter_card" id="mayhenLoveCounterCard">
                            <div class="mayhen_love_counter_hearts" id="mayhenLoveCounterHearts" aria-hidden="true">
                                <span class="mayhen_love_bg_heart h1"></span>
                                <span class="mayhen_love_bg_heart h2"></span>
                                <span class="mayhen_love_bg_heart h3"></span>
                                <span class="mayhen_love_bg_heart h4"></span>
                                <span class="mayhen_love_bg_heart h5"></span>
                                <span class="mayhen_love_bg_heart h6"></span>
                            </div>

                            <button type="button" class="mayhen_love_polaroid mayhen_love_polaroid--tl" data-polaroid-slot="polaroid_one_url" aria-label="Xem hoặc thay ảnh Polaroid góc trên trái">
                                <span class="mayhen_love_polaroid_img_wrap">
                                    <img src="{{ $coupleData['polaroid_one_url'] ?? asset('assets/client/images/love-counter/couple-hero.webp') }}" alt="Khoảnh khắc cặp đôi" data-bind-src="polaroid_one_url">
                                </span>
                            </button>

                            <div class="mayhen_love_counter_center">
                                <p class="mayhen_love_counter_lead">Chúng mình đã bên nhau</p>
                                <button type="button" class="mayhen_love_counter_trigger" id="mayhenLoveCounterToggleBtn" title="Bấm để chuyển đổi chế độ đếm trực tiếp từng giây">
                                    <span class="mayhen_love_counter_big" id="mayhenLoveCounterPrimary">
                                        <span class="mayhen_love_counter_num" data-bind-text="days_formatted">{{ number_format((int) ($coupleData['days_together'] ?? 1234), 0, '.', ',') }}</span>
                                        <span class="mayhen_love_counter_unit">ngày</span>
                                    </span>
                                    <span class="mayhen_love_counter_live" id="mayhenLoveCounterLive" hidden></span>
                                </button>
                                <p class="mayhen_love_counter_sub" data-bind-text="start_date_full_line">
                                    Kể từ ngày {{ $coupleData['start_date_display'] ?? '14.02.2023' }} &bull;
                                    {{ ($coupleData['breakdown']['years'] ?? 3) }} năm {{ ($coupleData['breakdown']['months'] ?? 4) }} tháng {{ ($coupleData['breakdown']['days'] ?? 18) }} ngày
                                </p>
                            </div>

                            <button type="button" class="mayhen_love_polaroid mayhen_love_polaroid--br" data-polaroid-slot="polaroid_two_url" aria-label="Xem hoặc thay ảnh Polaroid góc dưới phải">
                                <span class="mayhen_love_polaroid_img_wrap">
                                    <img src="{{ $coupleData['polaroid_two_url'] ?? asset('assets/client/images/love-counter/couple-flowers.webp') }}" alt="Khoảnh khắc bên hoa" data-bind-src="polaroid_two_url">
                                </span>
                            </button>
                        </article>

                        {{-- 1.2 Thẻ Hồ Sơ Cặp Đôi --}}
                        <article class="mayhen_love_card mayhen_love_profile_card">
                            <div class="mayhen_love_couple_avatars">
                                <button type="button" class="mayhen_love_avatar_ring" data-quick-upload="partner_one_avatar" title="Bấm để đổi ảnh đại diện">
                                    <img src="{{ $coupleData['partner_one']['avatar'] ?? asset('assets/client/images/love-counter/avatar-him.webp') }}" alt="Ảnh đại diện người thứ nhất" data-bind-src="partner_one.avatar">
                                </button>
                                <svg class="mayhen_love_avatar_connector" viewBox="0 0 64 26" fill="none" aria-hidden="true">
                                    <path d="M4 18 C 18 4, 46 22, 60 8" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-dasharray="1 0"/>
                                </svg>
                                <button type="button" class="mayhen_love_avatar_ring" data-quick-upload="partner_two_avatar" title="Bấm để đổi ảnh đại diện">
                                    <img src="{{ $coupleData['partner_two']['avatar'] ?? asset('assets/client/images/love-counter/avatar-her.webp') }}" alt="Ảnh đại diện người thứ hai" data-bind-src="partner_two.avatar">
                                </button>
                            </div>

                            <h2 class="mayhen_love_couple_names">
                                <span data-bind-text="partner_one.name">{{ $coupleData['partner_one']['name'] ?? 'Duy Anh' }}</span>
                                <span class="mayhen_love_heart_sep" aria-hidden="true">&#10084;</span>
                                <span data-bind-text="partner_two.name">{{ $coupleData['partner_two']['name'] ?? 'Khánh Linh' }}</span>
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
                                        <input type="text" id="mayhenLoveStatusInput" maxlength="140" placeholder="Nhập trạng thái cảm xúc...">
                                        <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--xs">Lưu</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    </div>

                    {{-- Hàng dưới: 3 cột bằng nhau --}}
                    <div class="mayhen_love_bento_bottom">
                        {{-- Cột 1: Cột mốc sắp tới + Tiện ích nhanh --}}
                        <div class="mayhen_love_bento_col">
                            <article class="mayhen_love_card mayhen_love_milestone_card" data-nav-view="milestones" tabindex="0" role="button" aria-label="Xem chi tiết Sự kiện và Cột mốc">
                                <h3 class="mayhen_love_card_title">Cột mốc sắp tới</h3>
                                <p class="mayhen_love_milestone_big" data-bind-text="next_milestone_left">Còn 6 ngày tới</p>
                                <p class="mayhen_love_milestone_desc" data-bind-text="next_milestone_desc">Kỷ niệm 1.300 ngày</p>
                                <div class="mayhen_love_progress_track">
                                    <div class="mayhen_love_progress_fill" id="mayhenLoveHomeProgressFill"></div>
                                </div>
                                <div class="mayhen_love_progress_scale">
                                    <span>0</span>
                                    <span data-bind-text="next_milestone_scale">1.500 ngày</span>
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
                                            <img src="{{ $coupleData['partner_one']['avatar'] ?? asset('assets/client/images/love-counter/avatar-him.webp') }}" alt="Avatar 1" data-bind-src="partner_one.avatar">
                                            <img src="{{ $coupleData['partner_two']['avatar'] ?? asset('assets/client/images/love-counter/avatar-her.webp') }}" alt="Avatar 2" data-bind-src="partner_two.avatar">
                                        </span>
                                        <span class="mayhen_love_quick_label" data-bind-text="couple_amp_names">
                                            {{ ($coupleData['partner_one']['name'] ?? 'Duy Anh') . ' & ' . ($coupleData['partner_two']['name'] ?? 'Khánh Linh') }}
                                        </span>
                                        <svg class="mayhen_love_chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                                    </button>
                                </div>
                            </article>
                        </div>

                        {{-- Cột 2: Khoảnh khắc hôm nay (Polaroid dọc lớn) --}}
                        <article class="mayhen_love_card mayhen_love_today_card">
                            <div class="mayhen_love_card_head">
                                <h3 class="mayhen_love_card_title">Khoảnh khắc hôm nay</h3>
                                <button type="button" class="mayhen_love_mini_icon_btn mayhen_love_today_edit_btn" data-open-modal="today-moment" aria-label="Cập nhật khoảnh khắc hôm nay" title="Cập nhật khoảnh khắc hôm nay">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4 12.5-12.5Z"/></svg>
                                </button>
                            </div>

                            <figure class="mayhen_love_today_polaroid" data-open-lightbox-today="true" tabindex="0" role="button" aria-label="Phóng to ảnh Khoảnh khắc hôm nay">
                                <div class="mayhen_love_today_img_box">
                                    <img src="{{ $coupleData['today_moment_photo_url'] ?? asset('assets/client/images/love-counter/couple-icecream.webp') }}" alt="Khoảnh khắc hôm nay của hai bạn" data-bind-src="today_moment_photo_url">
                                </div>
                                <figcaption class="mayhen_love_today_caption" data-bind-text="today_moment_caption">
                                    {{ $coupleData['today_moment_caption'] ?? 'Hôm nay đi ăn kem hồ Tây, trời se lạnh...' }}
                                </figcaption>
                            </figure>
                        </article>

                        {{-- Cột 3: Đếm ngược đặc biệt + Lời nhắn cho bạn --}}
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
                                    <p class="mayhen_love_letter_body" data-bind-text="love_note_content">{{ $coupleData['love_note_content'] ?? 'Hôm nay đi làm nhớ giữ ấm nhé!' }}</p>
                                    <p class="mayhen_love_letter_sign" data-bind-text="love_note_author">{{ $coupleData['love_note_author'] ?? 'Thương nhiều - Linh' }}</p>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ============================================================
                 TRANG 2: KỶ NIỆM & NHẬT KÝ YÊU THƯƠNG
            ============================================================ --}}
            <section class="mayhen_love_view" data-view-panel="memories" aria-label="Nhật ký yêu thương" hidden>
                <div class="mayhen_love_page_header">
                    <h1 class="mayhen_love_page_title">Nhật ký yêu thương</h1>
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
                        <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost mayhen_love_btn--sm mayhen_love_mobile_cols_btn" id="mayhenLoveToggleMemColsBtn" title="Đổi kiểu hiển thị 1 cột / 2 cột">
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

                <button type="button" class="mayhen_love_fab" data-open-modal="memory-form" aria-label="Thêm kỷ niệm mới">
                    + Thêm
                </button>
            </section>

            {{-- ============================================================
                 TRANG 3: SỰ KIỆN & CỘT MỐC
            ============================================================ --}}
            <section class="mayhen_love_view" data-view-panel="milestones" aria-label="Sự kiện và Cột mốc" hidden>
                <div class="mayhen_love_page_header">
                    <h1 class="mayhen_love_page_title">Sự kiện &amp; Cột mốc</h1>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--primary" data-open-modal="event-form">
                        + Thêm sự kiện
                    </button>
                </div>

                <div class="mayhen_love_section_block">
                    <h2 class="mayhen_love_section_heading">Sắp diễn ra</h2>
                    <div class="mayhen_love_upcoming_stack" id="mayhenLoveUpcomingStack"></div>
                </div>

                <div class="mayhen_love_section_block">
                    <div class="mayhen_love_section_head_row">
                        <h2 class="mayhen_love_section_heading">Dòng thời gian cột mốc đã đi qua</h2>
                        <span class="mayhen_love_muted_note">Bấm vào ảnh Polaroid từng mốc để gắn ảnh kỷ niệm riêng</span>
                    </div>
                    <div class="mayhen_love_timeline" id="mayhenLovePastTimeline"></div>
                </div>
            </section>

            {{-- ============================================================
                 TRANG 4: SỔ ƯỚC NGUYỆN & HÀNH TRÌNH CÙNG NHAU
            ============================================================ --}}
            <section class="mayhen_love_view" data-view-panel="wishes" aria-label="Hành trình cùng nhau và Sổ ước nguyện" hidden>
                <div class="mayhen_love_page_header mayhen_love_page_header--stack">
                    <h1 class="mayhen_love_page_title">Hành trình cùng nhau</h1>
                    <div class="mayhen_love_underline_tabs" role="tablist">
                        <button type="button" class="mayhen_love_utab is-active" data-journey-tab="wishes">Sổ ước nguyện</button>
                        <button type="button" class="mayhen_love_utab" data-journey-tab="stats">Thống kê tình yêu</button>
                    </div>
                </div>

                <div class="mayhen_love_journey_split" id="mayhenLoveJourneySplit">
                    {{-- Khối trái: Sổ ước nguyện --}}
                    <article class="mayhen_love_card mayhen_love_wishes_panel">
                        <div class="mayhen_love_card_head">
                            <h2 class="mayhen_love_card_title">Sổ ước nguyện</h2>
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

                        <button type="button" class="mayhen_love_wish_add_btn" data-open-modal="wish-form">
                            + Thêm điều ước
                        </button>
                    </article>

                    {{-- Khối phải (Desktop song song với Sổ ước nguyện giống Ảnh 2): Thống kê tình yêu --}}
                    <article class="mayhen_love_card mayhen_love_stats_inline_panel">
                        <h2 class="mayhen_love_card_title">Thống kê tình yêu</h2>
                        <div class="mayhen_love_kpi_grid" id="mayhenLoveJourneyKpiGrid"></div>

                        <div class="mayhen_love_mood_card_inner">
                            <div class="mayhen_love_mood_head">
                                <div>
                                    <h3>Biểu đồ gắn kết</h3>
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

            {{-- ============================================================
                 TRANG 5: THỐNG KÊ TÌNH YÊU (VÀ THỐNG KÊ & CÀI ĐẶT TRÊN MOBILE)
            ============================================================ --}}
            <section class="mayhen_love_view" data-view-panel="stats" aria-label="Thống kê tình yêu" hidden>
                <div class="mayhen_love_page_header">
                    <h1 class="mayhen_love_page_title">Thống kê tình yêu</h1>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--soft" data-open-modal="mood-form">
                        + Ghi tâm trạng hôm nay
                    </button>
                </div>

                {{-- Thẻ hồ sơ cặp đôi + Đã đồng bộ hiển thị nổi bật trên Mobile trong màn Thống kê & Cài đặt --}}
                <div class="mayhen_love_card mayhen_love_mobile_sync_card">
                    <div class="mayhen_love_mobile_sync_left">
                        <span class="mayhen_love_avatar_pair_md">
                            <img src="{{ $coupleData['partner_one']['avatar'] ?? asset('assets/client/images/love-counter/avatar-him.webp') }}" alt="Avatar 1" data-bind-src="partner_one.avatar">
                            <img src="{{ $coupleData['partner_two']['avatar'] ?? asset('assets/client/images/love-counter/avatar-her.webp') }}" alt="Avatar 2" data-bind-src="partner_two.avatar">
                        </span>
                        <div>
                            <strong class="mayhen_love_mobile_sync_names">
                                <span data-bind-text="partner_one.name">{{ $coupleData['partner_one']['name'] ?? 'Duy Anh' }}</span>
                                <span class="mayhen_love_heart_sep">&#10084;</span>
                                <span data-bind-text="partner_two.name">{{ $coupleData['partner_two']['name'] ?? 'Khánh Linh' }}</span>
                            </strong>
                            <p class="mayhen_love_mobile_sync_date">Ngày kỷ niệm: <span data-bind-text="start_date_display">{{ $coupleData['start_date_display'] ?? '14.02.2023' }}</span></p>
                            <p class="mayhen_love_mobile_sync_badge" id="mayhenLoveMobileSyncBadge">&#10003; Đã đồng bộ</p>
                        </div>
                    </div>
                    <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost mayhen_love_btn--sm" data-nav-view="settings">Cài đặt</button>
                </div>

                <div class="mayhen_love_kpi_grid mayhen_love_kpi_grid--standalone" id="mayhenLoveStandaloneKpiGrid"></div>

                <article class="mayhen_love_card mayhen_love_mood_standalone_card">
                    <div class="mayhen_love_mood_head">
                        <div>
                            <h2 class="mayhen_love_card_title">Biểu đồ gắn kết</h2>
                            <p class="mayhen_love_muted_note">Tâm trạng chung 7 ngày gần nhất — di chuột hoặc chạm vào đường sóng để xem chi tiết</p>
                        </div>
                        <div class="mayhen_love_mood_controls">
                            <div class="mayhen_love_mood_legend" id="mayhenLoveStandaloneMoodLegend"></div>
                            <button type="button" class="mayhen_love_btn mayhen_love_btn--primary mayhen_love_btn--sm" data-open-modal="mood-form">+ Ghi tâm trạng</button>
                        </div>
                    </div>
                    <div class="mayhen_love_chart_host mayhen_love_chart_host--tall" id="mayhenLoveStandaloneMoodChart"></div>
                </article>
            </section>

            {{-- ============================================================
                 TRANG 6: CÀI ĐẶT & CÁ NHÂN HÓA + GHÉP ĐÔI 2 EMAIL
            ============================================================ --}}
            <section class="mayhen_love_view" data-view-panel="settings" aria-label="Cài đặt và Cá nhân hóa" hidden>
                <div class="mayhen_love_page_header">
                    <h1 class="mayhen_love_page_title">Cài đặt &amp; Cá nhân hóa</h1>
                </div>

                <div class="mayhen_love_settings_grid">
                    {{-- Nhóm 0: Ghép đôi qua Email (Quy tắc 1 cặp = 2 email duy nhất) --}}
                    <article class="mayhen_love_card mayhen_love_settings_card mayhen_love_settings_card--full" id="mayhenLovePairingSection">
                        <div class="mayhen_love_card_head">
                            <div>
                                <h2 class="mayhen_love_card_title">Kết nối hai người (1 cặp đôi = 2 email duy nhất)</h2>
                                <p class="mayhen_love_muted_note">Mời người yêu qua email để cùng xem và chỉnh sửa chung nhật ký, cột mốc, ảnh kỷ niệm và tâm trạng theo thời gian thực.</p>
                            </div>
                            <span class="mayhen_love_status_badge" id="mayhenLovePairingBadge">Đang chờ ghép đôi</span>
                        </div>

                        <div id="mayhenLovePairingBody"></div>
                    </article>

                    {{-- Nhóm 1: Thông tin cặp đôi & Ảnh --}}
                    <article class="mayhen_love_card mayhen_love_settings_card">
                        <h2 class="mayhen_love_card_title">Thông tin cặp đôi &amp; Ngày yêu</h2>
                        <form id="mayhenLoveProfileForm" class="mayhen_love_form">
                            <div class="mayhen_love_form_row2">
                                <label class="mayhen_love_field">
                                    <span>Tên người thứ nhất</span>
                                    <input type="text" name="partner_one_name" maxlength="80" required>
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Biệt danh</span>
                                    <input type="text" name="partner_one_nickname" maxlength="80">
                                </label>
                            </div>
                            <div class="mayhen_love_form_row2">
                                <label class="mayhen_love_field">
                                    <span>Tên người thứ hai</span>
                                    <input type="text" name="partner_two_name" maxlength="80" required>
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Biệt danh</span>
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
                                <p class="mayhen_love_field_label">Ảnh cá nhân hóa trên Trang chủ</p>
                                <div class="mayhen_love_photo_slot_grid">
                                    <button type="button" class="mayhen_love_photo_slot" data-quick-upload="partner_one_avatar">
                                        <img src="{{ asset('assets/client/images/love-counter/avatar-him.webp') }}" alt="Avatar 1" data-bind-src="partner_one.avatar">
                                        <span>Ảnh đại diện 1</span>
                                    </button>
                                    <button type="button" class="mayhen_love_photo_slot" data-quick-upload="partner_two_avatar">
                                        <img src="{{ asset('assets/client/images/love-counter/avatar-her.webp') }}" alt="Avatar 2" data-bind-src="partner_two.avatar">
                                        <span>Ảnh đại diện 2</span>
                                    </button>
                                    <button type="button" class="mayhen_love_photo_slot" data-quick-upload="cover_photo_url">
                                        <img src="{{ asset('assets/client/images/love-counter/couple-hero.webp') }}" alt="Ảnh bìa Mobile" data-bind-src="cover_photo_url">
                                        <span>Ảnh bìa Mobile</span>
                                    </button>
                                    <button type="button" class="mayhen_love_photo_slot" data-quick-upload="polaroid_one_url">
                                        <img src="{{ asset('assets/client/images/love-counter/couple-hero.webp') }}" alt="Polaroid 1" data-bind-src="polaroid_one_url">
                                        <span>Polaroid trái</span>
                                    </button>
                                    <button type="button" class="mayhen_love_photo_slot" data-quick-upload="polaroid_two_url">
                                        <img src="{{ asset('assets/client/images/love-counter/couple-flowers.webp') }}" alt="Polaroid 2" data-bind-src="polaroid_two_url">
                                        <span>Polaroid phải</span>
                                    </button>
                                </div>
                            </div>

                            <div class="mayhen_love_form_actions">
                                <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Lưu hồ sơ cặp đôi</button>
                            </div>
                        </form>
                    </article>

                    {{-- Nhóm 2: Nội dung Trang chủ & Chỉ số nền --}}
                    <article class="mayhen_love_card mayhen_love_settings_card">
                        <h2 class="mayhen_love_card_title">Tùy chỉnh Trang chủ &amp; Chỉ số nền</h2>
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
                                    <span>Câu trạng thái dưới tên cặp đôi</span>
                                    <input type="text" name="active_status_field" maxlength="140">
                                </label>
                            </div>
                            <div class="mayhen_love_form_row3">
                                <label class="mayhen_love_field">
                                    <span>Chuyến đi nền</span>
                                    <input type="number" name="base_trips_count" min="0" max="9999">
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Số ảnh nền</span>
                                    <input type="number" name="base_photos_count" min="0" max="999999">
                                </label>
                                <label class="mayhen_love_field">
                                    <span>Buổi hẹn hò nền</span>
                                    <input type="number" name="base_dates_count" min="0" max="9999">
                                </label>
                            </div>
                            <div class="mayhen_love_form_actions">
                                <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Lưu nội dung Trang chủ</button>
                            </div>
                        </form>
                    </article>

                    {{-- Nhóm 3: Tùy biến thẩm mỹ tinh tế --}}
                    <article class="mayhen_love_card mayhen_love_settings_card">
                        <h2 class="mayhen_love_card_title">Tùy biến thẩm mỹ tinh tế</h2>
                        <div class="mayhen_love_pref_block">
                            <div class="mayhen_love_pref_row">
                                <div>
                                    <strong>Hiệu ứng trái tim mờ trên thẻ đếm ngày</strong>
                                    <p class="mayhen_love_muted_note">Điểm xuyết vài trái tim nhỏ bay nhẹ thanh thoát trên nền thẻ đếm ngày.</p>
                                </div>
                                <label class="mayhen_love_switch">
                                    <input type="checkbox" id="mayhenLoveHeartsSwitch" checked>
                                    <span class="mayhen_love_switch_slider"></span>
                                </label>
                            </div>

                            <div class="mayhen_love_theme_picker">
                                <p class="mayhen_love_field_label">Bảng màu nhấn dịu nhẹ</p>
                                <div class="mayhen_love_theme_options">
                                    <button type="button" class="mayhen_love_theme_opt is-active" data-select-theme="terracotta">
                                        <span class="mayhen_love_swatch" data-swatch="terracotta"></span>
                                        <span>Đỏ đất mặc định</span>
                                    </button>
                                    <button type="button" class="mayhen_love_theme_opt" data-select-theme="dusty_rose">
                                        <span class="mayhen_love_swatch" data-swatch="dusty_rose"></span>
                                        <span>Hồng đất khô</span>
                                    </button>
                                    <button type="button" class="mayhen_love_theme_opt" data-select-theme="sage">
                                        <span class="mayhen_love_swatch" data-swatch="sage"></span>
                                        <span>Xanh xô thơm</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>

                    {{-- Nhóm 4: Quản lý dữ liệu --}}
                    <article class="mayhen_love_card mayhen_love_settings_card">
                        <h2 class="mayhen_love_card_title">Quản lý dữ liệu không gian</h2>
                        <p class="mayhen_love_muted_note">
                            Mọi thay đổi của hai bạn đều được tự động lưu trữ an toàn. Bạn có thể khôi phục bộ dữ liệu mẫu ban đầu bất cứ lúc nào (vẫn giữ nguyên liên kết 2 email đã ghép đôi).
                        </p>
                        <div class="mayhen_love_data_actions">
                            <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost" id="mayhenLoveResetSampleBtn">
                                Khôi phục dữ liệu mẫu ban đầu
                            </button>
                        </div>
                    </article>
                </div>
            </section>
        </div>
    </div>

    {{-- ============================================================
         MOBILE BOTTOM NAVIGATION BAR (5 NÚT CỐ ĐỊNH)
    ============================================================ --}}
    <nav class="mayhen_love_bottom_nav" aria-label="Điều hướng đáy trên điện thoại">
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
        <button type="button" class="mayhen_love_bnav_item" data-nav-view="stats" aria-label="Thống kê và Cài đặt">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Cá nhân</span>
        </button>
    </nav>

    {{-- ============================================================
         2 BOTTOM SHEETS CHO MOBILE (CỘT MỐC & TIỆN ÍCH NHANH)
    ============================================================ --}}
    <div class="mayhen_love_sheet_backdrop" id="mayhenLoveSheetBackdrop" hidden></div>

    <div class="mayhen_love_sheet" id="mayhenLoveMilestoneSheet" hidden role="dialog" aria-modal="true" aria-label="Cột mốc và Kỷ niệm">
        <div class="mayhen_love_sheet_handle"></div>
        <div class="mayhen_love_sheet_head">
            <div>
                <h2>Cột mốc &amp; Kỷ niệm</h2>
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
                <h2>Tiện ích &amp; Thao tác nhanh</h2>
                <p>Xem nhanh nhịp đập yêu thương</p>
            </div>
            <button type="button" class="mayhen_love_sheet_close" data-close-sheet="true" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_love_sheet_body" id="mayhenLoveWidgetSheetBody"></div>
    </div>

    {{-- ============================================================
         HỆ THỐNG MODAL TƯƠNG TÁC THỰC TẾ (KHÔNG NÚT GIẢ)
    ============================================================ --}}
    <div class="mayhen_love_modal_backdrop" id="mayhenLoveModalBackdrop" hidden></div>

    {{-- Modal: Xem chi tiết kỷ niệm --}}
    <div class="mayhen_love_modal mayhen_love_modal--wide" id="mayhenLoveModalMemoryDetail" hidden role="dialog" aria-modal="true" aria-label="Chi tiết kỷ niệm">
        <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        <div class="mayhen_love_mem_detail" id="mayhenLoveMemDetailBody"></div>
    </div>

    {{-- Modal: Thêm / Sửa kỷ niệm --}}
    <div class="mayhen_love_modal" id="mayhenLoveModalMemoryForm" hidden role="dialog" aria-modal="true" aria-label="Thêm kỷ niệm">
        <div class="mayhen_love_modal_head">
            <h2 id="mayhenLoveMemoryFormTitle">Thêm kỷ niệm mới</h2>
            <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        </div>
        <form id="mayhenLoveMemoryForm" class="mayhen_love_form">
            <input type="hidden" name="memory_id" value="">
            <input type="hidden" name="photo_url" value="">

            <div class="mayhen_love_polaroid_picker">
                <div class="mayhen_love_polaroid_preview">
                    <img src="{{ asset('assets/client/images/love-counter/memory-cafe.webp') }}" alt="Xem trước ảnh kỷ niệm" id="mayhenLoveMemPreviewImg">
                </div>
                <div class="mayhen_love_polaroid_picker_meta">
                    <label class="mayhen_love_btn mayhen_love_btn--soft mayhen_love_btn--sm mayhen_love_file_label">
                        <input type="file" accept="image/jpeg,image/png,image/webp" id="mayhenLoveMemFileInput" hidden>
                        Chọn ảnh từ máy
                    </label>
                    <p class="mayhen_love_muted_note">Hỗ trợ JPG, PNG, WebP (tối đa 5MB). Ảnh xem trước ngay dạng Polaroid.</p>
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
                <span>Thẻ hashtag (cách nhau bằng dấu cách hoặc dấu phẩy)</span>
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

    {{-- Modal: Thêm / Sửa sự kiện đếm ngược --}}
    <div class="mayhen_love_modal" id="mayhenLoveModalEventForm" hidden role="dialog" aria-modal="true" aria-label="Thêm sự kiện đếm ngược">
        <div class="mayhen_love_modal_head">
            <h2 id="mayhenLoveEventFormTitle">Thêm sự kiện đếm ngược</h2>
            <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        </div>
        <form id="mayhenLoveEventForm" class="mayhen_love_form">
            <input type="hidden" name="event_id" value="">
            <label class="mayhen_love_field">
                <span>Tên sự kiện</span>
                <input type="text" name="title" maxlength="140" required placeholder="Ví dụ: Sinh nhật Linh, Chuyến đi Đà Lạt...">
            </label>
            <div class="mayhen_love_form_row2">
                <label class="mayhen_love_field">
                    <span>Ngày diễn ra</span>
                    <input type="date" name="event_date" required>
                </label>
                <label class="mayhen_love_field">
                    <span>Sắc độ thẻ pastel</span>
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

    {{-- Modal: Thêm điều ước --}}
    <div class="mayhen_love_modal" id="mayhenLoveModalWishForm" hidden role="dialog" aria-modal="true" aria-label="Thêm điều ước">
        <div class="mayhen_love_modal_head">
            <h2>Thêm điều ước mới</h2>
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

    {{-- Modal: Gửi yêu thương / Viết lời nhắn --}}
    <div class="mayhen_love_modal" id="mayhenLoveModalLoveNote" hidden role="dialog" aria-modal="true" aria-label="Gửi yêu thương">
        <div class="mayhen_love_modal_head">
            <h2>Gửi lời nhắn yêu thương</h2>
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

    {{-- Modal: Cập nhật Khoảnh khắc hôm nay --}}
    <div class="mayhen_love_modal" id="mayhenLoveModalTodayMoment" hidden role="dialog" aria-modal="true" aria-label="Cập nhật khoảnh khắc hôm nay">
        <div class="mayhen_love_modal_head">
            <h2>Khoảnh khắc hôm nay</h2>
            <button type="button" class="mayhen_love_modal_close" data-close-modal="true" aria-label="Đóng">&times;</button>
        </div>
        <form id="mayhenLoveTodayForm" class="mayhen_love_form">
            <input type="hidden" name="today_moment_photo_url" value="">
            <div class="mayhen_love_polaroid_picker">
                <div class="mayhen_love_polaroid_preview">
                    <img src="{{ asset('assets/client/images/love-counter/couple-icecream.webp') }}" alt="Xem trước ảnh hôm nay" id="mayhenLoveTodayPreviewImg">
                </div>
                <div class="mayhen_love_polaroid_picker_meta">
                    <label class="mayhen_love_btn mayhen_love_btn--soft mayhen_love_btn--sm mayhen_love_file_label">
                        <input type="file" accept="image/jpeg,image/png,image/webp" id="mayhenLoveTodayFileInput" hidden>
                        Đổi ảnh hôm nay
                    </label>
                    <p class="mayhen_love_muted_note">Hiển thị ngay trên khung ảnh Polaroid ở giữa Trang chủ.</p>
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

    {{-- Modal: Ghi tâm trạng hôm nay --}}
    <div class="mayhen_love_modal" id="mayhenLoveModalMoodForm" hidden role="dialog" aria-modal="true" aria-label="Ghi nhận tâm trạng hôm nay">
        <div class="mayhen_love_modal_head">
            <h2>Ghi tâm trạng hôm nay</h2>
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
                <input type="text" name="note" maxlength="200" placeholder="Ví dụ: Vừa kết thúc buổi làm việc, nhớ bạn nhiều...">
            </label>
            <div class="mayhen_love_form_actions">
                <button type="button" class="mayhen_love_btn mayhen_love_btn--ghost" data-close-modal="true">Đóng</button>
                <button type="submit" class="mayhen_love_btn mayhen_love_btn--primary">Lưu tâm trạng</button>
            </div>
        </form>
    </div>

    {{-- Lightbox xem ảnh lớn (có nút thay ảnh nếu bấm từ Polaroid hoặc Cột mốc) --}}
    <div class="mayhen_love_lightbox" id="mayhenLoveLightbox" hidden role="dialog" aria-modal="true" aria-label="Xem ảnh lớn">
        <button type="button" class="mayhen_love_lightbox_close" id="mayhenLoveLightboxClose" aria-label="Đóng xem ảnh">&times;</button>
        <div class="mayhen_love_lightbox_frame">
            <img src="" alt="Ảnh phóng to" id="mayhenLoveLightboxImg">
            <div class="mayhen_love_lightbox_bar">
                <p id="mayhenLoveLightboxCaption"></p>
                <button type="button" class="mayhen_love_btn mayhen_love_btn--soft mayhen_love_btn--sm" id="mayhenLoveLightboxReplaceBtn" hidden>Thay ảnh này</button>
            </div>
        </div>
    </div>

    {{-- Input tệp ẩn dùng chung cho đổi nhanh Avatar / Polaroid / Cột mốc / Ảnh Điều ước --}}
    <input type="file" id="mayhenLoveHiddenFileInput" accept="image/jpeg,image/png,image/webp" hidden>

    {{-- Toast Notification & Vùng hiệu ứng trái tim bay dịu nhẹ --}}
    <div class="mayhen_love_toast_host" id="mayhenLoveToastHost" aria-live="polite"></div>
    <div class="mayhen_love_burst_host" id="mayhenLoveBurstHost" aria-hidden="true"></div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/love-counter.js') }}"></script>
@endpush

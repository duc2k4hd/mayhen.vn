<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="@yield('robots', 'noindex, follow')">
    <meta name="description" content="@yield('meta_description', isset($shop) ? ($shop->description ?: $shop->name) : 'Gian hàng đối tác')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', isset($shop) ? $shop->name : 'Gian hàng')</title>
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop-themes.css') }}">
</head>
@php
    $sfShop = $shop ?? null;
    $sfCartCount = $cartCount ?? 0;
    $sfSocials = ($sfShop && is_array($sfShop->social_links_json)) ? $sfShop->social_links_json : [];
    $requestedPreview = request()->query('preview_theme');
    $themeKey = is_string($requestedPreview) && in_array($requestedPreview, \App\Services\PartnerShop\PartnerShopThemeRegistry::keys(), true)
        ? $requestedPreview
        : ($sfShop?->theme_key ?? \App\Services\PartnerShop\PartnerShopThemeRegistry::DEFAULT_THEME);
    $activeTheme = \App\Services\PartnerShop\PartnerShopThemeRegistry::get($themeKey);
    $sfCategories = $categories ?? ($sfShop ? $sfShop->categories()->where('is_active', true)->orderBy('sort_order')->limit(10)->get() : collect());
@endphp
<body class="mayhen_sf_body" data-theme="{{ $activeTheme['key'] }}">

@if($sfShop)
<div class="mayhen_tm_topbar">
    <div class="mayhen_sf_wrap mayhen_tm_topbar_inner">
        <span>Chào mừng đến với <strong>{{ $sfShop->name }}</strong> @if($sfShop->working_hours) · Mở cửa: {{ $sfShop->working_hours }} @endif</span>
        <div style="display:flex;gap:14px;align-items:center;">
            @if($sfShop->public_phone)<span>Hotline: <strong>{{ $sfShop->public_phone }}</strong></span>@endif
            @if($sfShop->public_address)<span style="display:none;" class="mayhen_tm_hide_sm">{{ $sfShop->public_address }}</span>@endif
        </div>
    </div>
</div>
@endif

<header class="mayhen_tm_header">
    <div class="mayhen_sf_wrap mayhen_tm_header_inner">
        @if($sfShop)
            <a href="{{ route('partner_shops.show', $sfShop->slug) }}" class="mayhen_tm_logo_wrap">
                @if($sfShop->logo_url)
                    <img src="{{ $sfShop->logo_url }}" alt="{{ $sfShop->name }}" class="mayhen_tm_logo_img" width="42" height="42">
                @else
                    <span class="mayhen_tm_logo_monogram">{{ mb_strtoupper(mb_substr($sfShop->name, 0, 1)) }}</span>
                @endif
                <div>
                    <div class="mayhen_tm_brand_name">{{ $sfShop->name }}</div>
                    @if($sfShop->public_phone)<div class="mayhen_tm_brand_sub">Tư vấn: {{ $sfShop->public_phone }}</div>@endif
                </div>
            </a>

            <form action="{{ route('partner_shops.search', $sfShop->slug) }}" method="GET" class="mayhen_tm_search" role="search">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Tìm kiếm sản phẩm tại {{ $sfShop->name }}...">
                <button type="submit">
                    <svg viewBox="0 0 24 24" width="15" height="15" stroke="currentColor" stroke-width="2.2" fill="none"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <span>Tìm</span>
                </button>
            </form>
        @else
            <a href="{{ route('partner_shops.cart.index') }}" class="mayhen_tm_logo_wrap">
                <span class="mayhen_tm_brand_name">Giỏ hàng</span>
            </a>
        @endif

        <div class="mayhen_tm_header_actions">
            @if($sfShop && $sfShop->public_phone)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $sfShop->public_phone) }}" class="mayhen_tm_action_btn" title="Gọi {{ $sfShop->public_phone }}">
                    <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="1.8" fill="none"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92Z"/></svg>
                    <span class="mayhen_sf_btn_label">Hotline</span>
                </a>
            @endif
            <a href="{{ $sfShop ? route('partner_shops.shop_cart', $sfShop->slug) : route('partner_shops.cart.index') }}" class="mayhen_tm_action_btn">
                <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="1.8" fill="none"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span class="mayhen_sf_btn_label">Giỏ hàng</span>
                @if($sfCartCount > 0)<span class="mayhen_tm_cart_pill">{{ $sfCartCount }}</span>@endif
            </a>
        </div>
    </div>
</header>

@if($sfShop)
<nav class="mayhen_tm_navbar" aria-label="Điều hướng gian hàng">
    <div class="mayhen_sf_wrap mayhen_tm_navbar_inner">
        <span class="mayhen_tm_cat_trigger">☰ Danh mục sản phẩm</span>
        <a href="{{ route('partner_shops.show', $sfShop->slug) }}" class="mayhen_tm_nav_link {{ empty($activeCategory) ? 'is-active' : '' }}">Trang chủ</a>
        @foreach($sfCategories->take(6) as $navCat)
            <a href="{{ route('partner_shops.category', [$sfShop->slug, $navCat->slug]) }}" class="mayhen_tm_nav_link {{ isset($activeCategory) && $activeCategory && $activeCategory->id === $navCat->id ? 'is-active' : '' }}">{{ $navCat->name }}</a>
        @endforeach
        <a href="{{ route('partner_shops.products', $sfShop->slug) }}" class="mayhen_tm_nav_link">Tất cả sản phẩm</a>
    </div>
</nav>
@endif

<main class="mayhen_sf_main">
    @yield('content')
</main>

<footer class="mayhen_sf_footer">
    <div class="mayhen_sf_wrap">
        @if($sfShop)
            <div class="mayhen_sf_footer_grid">
                <div>
                    <div class="mayhen_sf_footer_brand">{{ $sfShop->name }}</div>
                    @if($sfShop->description)<p class="mayhen_sf_footer_desc">{{ $sfShop->description }}</p>@endif
                </div>
                <div>
                    <div class="mayhen_sf_footer_heading">Liên hệ gian hàng</div>
                    <ul class="mayhen_sf_footer_list">
                        @if($sfShop->public_phone)<li>Hotline: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $sfShop->public_phone) }}">{{ $sfShop->public_phone }}</a></li>@endif
                        @if($sfShop->public_email)<li>Email: <a href="mailto:{{ $sfShop->public_email }}">{{ $sfShop->public_email }}</a></li>@endif
                        @if($sfShop->public_address)<li>Địa chỉ: {{ $sfShop->public_address }}</li>@endif
                        @if($sfShop->working_hours)<li>Giờ làm việc: {{ $sfShop->working_hours }}</li>@endif
                    </ul>
                </div>
                <div>
                    <div class="mayhen_sf_footer_heading">Chính sách & Kết nối</div>
                    <ul class="mayhen_sf_footer_list">
                        @if(!empty($sfSocials['facebook']))<li><a href="{{ $sfSocials['facebook'] }}" target="_blank" rel="noopener">Facebook</a></li>@endif
                        @if(!empty($sfSocials['instagram']))<li><a href="{{ $sfSocials['instagram'] }}" target="_blank" rel="noopener">Instagram</a></li>@endif
                        @if(!empty($sfSocials['zalo']))<li>Zalo: {{ $sfSocials['zalo'] }}</li>@endif
                        @if($sfShop->warranty_policy)<li>Bảo hành chính hãng theo chính sách gian hàng</li>@endif
                    </ul>
                </div>
            </div>
        @endif
        <div class="mayhen_sf_footer_bottom">
            <span>© {{ date('Y') }} {{ $sfShop ? $sfShop->name : 'Gian hàng đối tác' }}</span>
            <span>Nền tảng gian hàng độc lập Mây Hẹn</span>
        </div>
    </div>
</footer>

<script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
</body>
</html>

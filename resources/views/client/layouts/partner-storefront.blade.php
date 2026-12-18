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
</head>
<body class="mayhen_sf_body">
@php
    $sfShop = $shop ?? null;
    $sfCartCount = $cartCount ?? 0;
    $sfSocials = ($sfShop && is_array($sfShop->social_links_json)) ? $sfShop->social_links_json : [];
@endphp

<header class="mayhen_sf_header">
    <div class="mayhen_sf_wrap mayhen_sf_header_inner">
        <div class="mayhen_sf_brand">
            @if($sfShop)
                <a href="{{ route('partner_shops.show', $sfShop->slug) }}" class="mayhen_sf_brand_link">
                    @if($sfShop->logo_url)
                        <img src="{{ $sfShop->logo_url }}" alt="{{ $sfShop->name }}" class="mayhen_sf_logo" width="40" height="40">
                    @else
                        <span class="mayhen_sf_logo_fallback">{{ mb_strtoupper(mb_substr($sfShop->name, 0, 1)) }}</span>
                    @endif
                    <div class="mayhen_sf_brand_text">
                        <span class="mayhen_sf_brand_name">{{ $sfShop->name }}</span>
                        @if($sfShop->working_hours || $sfShop->public_phone)
                            <span class="mayhen_sf_brand_sub">{{ $sfShop->working_hours ?: $sfShop->public_phone }}</span>
                        @endif
                    </div>
                </a>
            @else
                <a href="{{ route('partner_shops.cart.index') }}" class="mayhen_sf_brand_link">
                    <span class="mayhen_sf_brand_name">Giỏ hàng gian hàng</span>
                </a>
            @endif
        </div>

        @if($sfShop)
        <form action="{{ route('partner_shops.search', $sfShop->slug) }}" method="GET" class="mayhen_sf_search" role="search">
            <svg viewBox="0 0 24 24" class="mayhen_sf_search_icon" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Tìm sản phẩm trong {{ $sfShop->name }}..." class="mayhen_sf_search_input">
        </form>
        @endif

        <div class="mayhen_sf_header_actions">
            @if($sfShop && $sfShop->public_phone)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $sfShop->public_phone) }}" class="mayhen_sf_icon_btn" title="Gọi {{ $sfShop->public_phone }}" aria-label="Gọi điện">
                    <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92Z"/></svg>
                    <span class="mayhen_sf_btn_label">Liên hệ</span>
                </a>
            @endif
            @if($sfShop)
                <button type="button" class="mayhen_sf_icon_btn" data-pshop-share="{{ url()->current() }}" data-pshop-share-title="{{ $sfShop->name }}" aria-label="Chia sẻ gian hàng">
                    <svg viewBox="0 0 24 24"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98"/></svg>
                </button>
            @endif
            <a href="{{ route('partner_shops.cart.index') }}" class="mayhen_sf_icon_btn mayhen_sf_cart_btn" aria-label="Giỏ hàng">
                <svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                <span class="mayhen_sf_btn_label">Giỏ hàng</span>
                @if($sfCartCount > 0)
                    <span class="mayhen_sf_cart_count">{{ $sfCartCount }}</span>
                @endif
            </a>
        </div>
    </div>
</header>

<main class="mayhen_sf_main">
    @yield('content')
</main>

<footer class="mayhen_sf_footer">
    <div class="mayhen_sf_wrap">
        @if($sfShop)
            <div class="mayhen_sf_footer_grid">
                <div>
                    <div class="mayhen_sf_footer_brand">{{ $sfShop->name }}</div>
                    @if($sfShop->description)
                        <p class="mayhen_sf_footer_desc">{{ $sfShop->description }}</p>
                    @endif
                </div>
                <div>
                    <div class="mayhen_sf_footer_heading">Thông tin liên hệ</div>
                    <ul class="mayhen_sf_footer_list">
                        @if($sfShop->public_phone)<li>Điện thoại: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $sfShop->public_phone) }}">{{ $sfShop->public_phone }}</a></li>@endif
                        @if($sfShop->public_email)<li>Email: <a href="mailto:{{ $sfShop->public_email }}">{{ $sfShop->public_email }}</a></li>@endif
                        @if($sfShop->public_address)<li>Địa chỉ: {{ $sfShop->public_address }}</li>@endif
                        @if($sfShop->working_hours)<li>Giờ mở cửa: {{ $sfShop->working_hours }}</li>@endif
                    </ul>
                </div>
                @if($sfSocials !== [] || $sfShop->sales_policy || $sfShop->return_policy)
                <div>
                    <div class="mayhen_sf_footer_heading">Kết nối & Hỗ trợ</div>
                    <ul class="mayhen_sf_footer_list">
                        @if(!empty($sfSocials['facebook']))<li><a href="{{ $sfSocials['facebook'] }}" target="_blank" rel="noopener">Facebook</a></li>@endif
                        @if(!empty($sfSocials['instagram']))<li><a href="{{ $sfSocials['instagram'] }}" target="_blank" rel="noopener">Instagram</a></li>@endif
                        @if(!empty($sfSocials['tiktok']))<li><a href="{{ $sfSocials['tiktok'] }}" target="_blank" rel="noopener">TikTok</a></li>@endif
                        @if(!empty($sfSocials['zalo']))<li>Zalo: {{ $sfSocials['zalo'] }}</li>@endif
                    </ul>
                </div>
                @endif
            </div>
        @endif
        <div class="mayhen_sf_footer_bottom">
            <span>© {{ date('Y') }} {{ $sfShop ? $sfShop->name : 'Gian hàng đối tác' }}</span>
            <span>Gian hàng độc lập vận hành trên nền tảng Mây Hẹn</span>
        </div>
    </div>
</footer>

<script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
</body>
</html>

@extends('client.layouts.partner-storefront')

@section('title', 'Danh mục — '.$shop->name)
@section('robots', 'noindex, follow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <div class="mayhen_pshop_brand">
                <a href="{{ route('partner_shops.show', $shop->slug) }}" class="mayhen_pshop_icon_btn">←</a>
                <div class="mayhen_pshop_shop_meta">
                    <h1 class="mayhen_pshop_shop_name">Danh mục của {{ $shop->name }}</h1>
                </div>
            </div>
            <a href="{{ route('partner_shops.cart.index') }}" class="mayhen_pshop_icon_btn">Giỏ ({{ $cartCount }})</a>
        </header>

        <div class="mayhen_pshop_row_list">
            @forelse($categories as $cat)
                <a href="{{ route('partner_shops.category', [$shop->slug, $cat->slug]) }}" class="mayhen_pshop_row" style="text-decoration: none; color: inherit; align-items: center;">
                    <span style="font-size: 15px; font-weight: 600;">{{ $cat->name }}</span>
                    <span style="font-size: 13px; color: var(--pshop-muted);">{{ $cat->active_products_count }} sản phẩm →</span>
                </a>
            @empty
                <div style="padding: 36px 0; text-align: center; color: var(--pshop-muted);">Gian hàng chưa tạo danh mục.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

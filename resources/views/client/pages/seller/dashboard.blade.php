@extends('client.layouts.master')

@section('title', 'Kênh người bán — '.$shop->name)
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <div class="mayhen_pshop_brand">
                @if($shop->logo_url)
                    <img src="{{ $shop->logo_url }}" alt="{{ $shop->name }}" class="mayhen_pshop_logo" width="36" height="36">
                @endif
                <div class="mayhen_pshop_shop_meta">
                    <h1 class="mayhen_pshop_shop_name">{{ $shop->name }}</h1>
                    <p class="mayhen_pshop_shop_sub">Kênh người bán · /shops/{{ $shop->slug }}</p>
                </div>
            </div>
            <a href="{{ route('seller.billing') }}" class="mayhen_pshop_btn mayhen_pshop_btn_primary mayhen_pshop_btn_sm">Gia hạn</a>
        </header>

        @if(session('success'))
            <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
        @endif

        {{-- Dòng trạng thái rõ hạn đến ngày giờ nào + nút Gia hạn luôn dễ tìm --}}
        <div class="mayhen_pshop_status_strip">
            <div>
                <span class="mayhen_pshop_status_tag {{ $status['is_public'] ? 'is-ok' : ($status['code'] === 'hidden' ? 'is-warn' : 'is-err') }}">
                    ● {{ $status['label'] }}
                </span>
                <div style="font-size: 13px; color: var(--pshop-muted); margin-top: 2px;">
                    @if($status['expires_at'])
                        Hạn quyền bán đến: <strong>{{ $status['expires_at_vn'] }}</strong> (giờ Việt Nam)
                    @else
                        Chưa có kỳ quyền bán hiệu lực
                    @endif
                </div>
                @if($status['reason'])
                    <div style="font-size: 12.5px; color: var(--pshop-danger); margin-top: 4px;">{{ $status['reason'] }}</div>
                @endif
            </div>
            <a href="{{ route('seller.billing') }}" class="mayhen_pshop_btn mayhen_pshop_btn_primary">Thanh toán / Gia hạn ngay</a>
        </div>

        {{-- Thanh thao tác nhanh: Thêm sản phẩm, Đơn mới, Danh mục, Xem shop / Xem trước --}}
        <nav class="mayhen_pshop_action_bar" aria-label="Thao tác nhanh kênh người bán">
            <a href="{{ route('seller.products.create') }}" class="mayhen_pshop_btn mayhen_pshop_btn_primary">+ Thêm sản phẩm</a>
            <a href="{{ route('seller.orders') }}" class="mayhen_pshop_btn">Đơn mới ({{ $counts['orders_pending'] }})</a>
            <a href="{{ route('seller.categories') }}" class="mayhen_pshop_btn">Danh mục ({{ $counts['categories_total'] }})</a>
            <a href="{{ route('seller.products') }}" class="mayhen_pshop_btn">Sản phẩm ({{ $counts['products_total'] }})</a>
            <a href="{{ route('seller.profile') }}" class="mayhen_pshop_btn">Hồ sơ shop</a>
            @if($status['is_public'])
                <a href="{{ route('partner_shops.show', $shop->slug) }}" target="_blank" class="mayhen_pshop_btn">Xem shop ↗</a>
            @else
                <a href="{{ route('seller.preview') }}" class="mayhen_pshop_btn">Xem trước (riêng tư)</a>
            @endif
        </nav>

        {{-- Tóm tắt dạng dòng mảnh (không dùng cụm ô thống kê card) --}}
        <section class="mayhen_pshop_section">
            <h2 class="mayhen_pshop_section_title">Tình hình gian hàng</h2>
            <div class="mayhen_pshop_row_list">
                <div class="mayhen_pshop_row">
                    <span>Sản phẩm đang mở bán / Tổng số</span>
                    <strong>{{ $counts['products_active'] }} / {{ $counts['products_total'] }}</strong>
                </div>
                <div class="mayhen_pshop_row">
                    <span>Danh mục riêng của gian hàng</span>
                    <strong>{{ $counts['categories_total'] }}</strong>
                </div>
                <div class="mayhen_pshop_row">
                    <span>Đơn hàng chờ xác nhận / Tổng số đơn</span>
                    <strong>{{ $counts['orders_pending'] }} / {{ $counts['orders_total'] }}</strong>
                </div>
            </div>
        </section>

        {{-- Đơn hàng gần nhất --}}
        <section class="mayhen_pshop_section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                <h2 class="mayhen_pshop_section_title" style="margin: 0;">Đơn hàng gần đây</h2>
                <a href="{{ route('seller.orders') }}" style="font-size: 13px; color: var(--pshop-accent); text-decoration: none;">Xem tất cả →</a>
            </div>
            <div class="mayhen_pshop_row_list">
                @forelse($recentOrders as $ord)
                    <div class="mayhen_pshop_row">
                        <div>
                            <strong>#{{ $ord->order_code }}</strong> · {{ $ord->buyer_name }} ({{ $ord->buyer_phone }})
                            <div style="font-size: 12px; color: var(--pshop-muted);">{{ $ord->created_at?->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} · {{ $ord->statusLabel() }}</div>
                        </div>
                        <strong style="color: var(--pshop-accent);">{{ number_format($ord->total_vnd, 0, ',', '.') }} đ</strong>
                    </div>
                @empty
                    <div style="padding: 20px 0; color: var(--pshop-muted); font-size: 13.5px;">Chưa có đơn hàng nào.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

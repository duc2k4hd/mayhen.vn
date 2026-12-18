@extends('client.layouts.partner-storefront')

@section('title', 'Xác nhận đơn hàng #'.$order->order_code)
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <h1 class="mayhen_pshop_shop_name">Đơn hàng #{{ $order->order_code }}</h1>
            <a href="{{ route('partner_shops.cart.index') }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Giỏ hàng ({{ $cartCount }})</a>
        </header>

        <div class="mayhen_pshop_notice is-success">
            Đã gửi đơn hàng <strong>#{{ $order->order_code }}</strong> tới gian hàng <strong>{{ $order->shop_name_snapshot }}</strong> (Trạng thái: {{ $order->statusLabel() }}).
        </div>

        <section class="mayhen_pshop_section">
            <h2 class="mayhen_pshop_section_title">Chi tiết sản phẩm</h2>
            <div class="mayhen_pshop_row_list">
                @foreach($order->items as $it)
                    <div class="mayhen_pshop_row">
                        <div>
                            <strong>{{ $it->product_name_snapshot }}</strong>
                            @if($it->variant_label_snapshot)
                                <div style="font-size: 12px; color: var(--pshop-muted);">Phân loại: {{ $it->variant_label_snapshot }}</div>
                            @endif
                            <div style="font-size: 12.5px; color: var(--pshop-muted);">{{ number_format($it->unit_price_vnd, 0, ',', '.') }} đ × {{ $it->quantity }}</div>
                        </div>
                        <strong>{{ number_format($it->line_total_vnd, 0, ',', '.') }} đ</strong>
                    </div>
                @endforeach
            </div>
            <div style="padding-top: 12px; font-size: 16px; font-weight: 700;">
                Tổng tiền: <span style="color: var(--pshop-accent);">{{ number_format($order->total_vnd, 0, ',', '.') }} đ</span>
            </div>
        </section>

        <section class="mayhen_pshop_section">
            <h2 class="mayhen_pshop_section_title">Thông tin giao hàng</h2>
            <div style="font-size: 13.5px; line-height: 1.7;">
                <div>Người nhận: <strong>{{ $order->buyer_name }}</strong> · {{ $order->buyer_phone }}</div>
                <div>Địa chỉ: {{ $order->shipping_address }}</div>
                @if($order->buyer_note)<div>Ghi chú: {{ $order->buyer_note }}</div>@endif
            </div>
        </section>
    </div>
</div>
@endsection

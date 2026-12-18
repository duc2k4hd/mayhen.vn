@extends('client.layouts.master')

@section('title', 'Đơn hàng đã đặt tại gian hàng đối tác')
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <h1 class="mayhen_pshop_shop_name">Lịch sử đơn hàng gian hàng đối tác</h1>
            <a href="{{ route('partner_shops.cart.index') }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Giỏ hàng</a>
        </header>

        <div class="mayhen_pshop_row_list">
            @forelse($orders as $order)
                <div class="mayhen_pshop_row">
                    <div>
                        <a href="{{ route('partner_shops.cart.order_confirmation', $order->order_code) }}" style="font-weight: 700; color: var(--pshop-ink); text-decoration: none;">
                            #{{ $order->order_code }} — {{ $order->shop_name_snapshot }}
                        </a>
                        <div style="font-size: 12.5px; color: var(--pshop-muted); margin-top: 2px;">
                            {{ $order->created_at?->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} · {{ $order->items->count() }} sản phẩm · {{ $order->statusLabel() }}
                        </div>
                    </div>
                    <strong style="color: var(--pshop-accent);">{{ number_format($order->total_vnd, 0, ',', '.') }} đ</strong>
                </div>
            @empty
                <div style="padding: 40px 0; text-align: center; color: var(--pshop-muted);">Bạn chưa đặt đơn hàng nào từ gian hàng đối tác.</div>
            @endforelse
        </div>

        @if($orders->hasPages())
            <div style="padding: 16px 0;">{{ $orders->links() }}</div>
        @endif
    </div>
</div>
@endsection

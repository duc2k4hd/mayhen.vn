@extends('client.layouts.master')

@section('title', 'Đơn hàng gian hàng — '.$shop->name)
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <div class="mayhen_pshop_brand">
                <a href="{{ route('seller.dashboard') }}" class="mayhen_pshop_icon_btn">←</a>
                <h1 class="mayhen_pshop_shop_name">Đơn hàng ({{ $orders->total() }})</h1>
            </div>
        </header>

        @if(session('success'))
            <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
        @endif

        <div class="mayhen_pshop_row_list">
            @forelse($orders as $order)
                <div class="mayhen_pshop_row">
                    <div style="flex: 1; min-width: 240px;">
                        <div style="font-weight: 700; font-size: 14.5px;">
                            #{{ $order->order_code }} · <span style="color: var(--pshop-accent);">{{ number_format($order->total_vnd, 0, ',', '.') }} đ</span>
                        </div>
                        <div style="font-size: 13px; margin-top: 3px;">
                            Khách: <strong>{{ $order->buyer_name }}</strong> · {{ $order->buyer_phone }}
                        </div>
                        <div style="font-size: 12.5px; color: var(--pshop-muted);">
                            Giao tới: {{ $order->shipping_address }}
                        </div>
                        <div style="font-size: 12.5px; margin-top: 6px;">
                            @foreach($order->items as $it)
                                <div>• {{ $it->product_name_snapshot }}@if($it->variant_label_snapshot) ({{ $it->variant_label_snapshot }})@endif × {{ $it->quantity }}</div>
                            @endforeach
                        </div>
                    </div>

                    <form action="{{ route('seller.orders.status', $order->id) }}" method="POST" style="display: flex; flex-direction: column; gap: 6px; min-width: 200px;">
                        @csrf
                        <select name="status" class="mayhen_pshop_select" style="min-height: 36px; padding: 4px 8px;">
                            @foreach(['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao hàng', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy', 'refunded' => 'Đã hoàn tiền'] as $code => $lbl)
                                <option value="{{ $code }}" {{ $order->status === $code ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="seller_note" value="{{ $order->seller_note }}" placeholder="Ghi chú vận chuyển..." class="mayhen_pshop_input" style="min-height: 36px; padding: 4px 8px;">
                        <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm mayhen_pshop_btn_primary">Cập nhật đơn</button>
                    </form>
                </div>
            @empty
                <div style="padding: 36px 0; text-align: center; color: var(--pshop-muted);">Chưa có đơn hàng nào.</div>
            @endforelse
        </div>

        @if($orders->hasPages())
            <div style="padding: 16px 0;">{{ $orders->links() }}</div>
        @endif
    </div>
</div>
@endsection

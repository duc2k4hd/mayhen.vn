@extends('client.layouts.partner-storefront')

@section('title', 'Xác nhận đơn #'.$order->order_code)
@section('robots', 'noindex, nofollow')

@section('content')
<div class="mayhen_sf_wrap" style="padding-top:20px;padding-bottom:32px;max-width:820px;">
    <section class="mayhen_tm_block">
        <div class="mayhen_tm_block_head">
            <h1 class="mayhen_tm_block_title">✓ Đặt hàng thành công · #{{ $order->order_code }}</h1>
            <span style="font-size:13px;font-weight:700;color:#067647;">{{ $order->statusLabel() }}</span>
        </div>

        <p style="margin:0 0 14px;font-size:14px;">
            Cảm ơn <strong>{{ $order->buyer_name }}</strong>! Đơn hàng của bạn đã được gửi trực tiếp tới gian hàng <strong>{{ $order->shop_name_snapshot }}</strong>.
        </p>

        <div style="background:var(--tm-surface);border:1px solid var(--tm-line);border-radius:6px;padding:12px 14px;margin-bottom:16px;font-size:13.5px;display:grid;gap:4px;">
            <div><strong>Người nhận:</strong> {{ $order->buyer_name }} · {{ $order->buyer_phone }}</div>
            <div><strong>Địa chỉ giao hàng:</strong> {{ $order->shipping_address }}</div>
            @if($order->buyer_note)<div><strong>Ghi chú:</strong> {{ $order->buyer_note }}</div>@endif
        </div>

        <table style="width:100%;border-collapse:collapse;font-size:13.5px;margin-bottom:14px;">
            <thead>
                <tr style="border-bottom:1px solid var(--tm-line);text-align:left;color:var(--tm-muted);">
                    <th style="padding:8px 0;">Sản phẩm</th>
                    <th style="padding:8px 0;">SL</th>
                    <th style="padding:8px 0;text-align:right;">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr style="border-bottom:1px solid var(--tm-line);">
                        <td style="padding:8px 0;">
                            <strong>{{ $item->product_name_snapshot }}</strong>
                            @if($item->variant_label)<div style="font-size:12px;color:var(--tm-muted);">{{ $item->variant_label }}</div>@endif
                        </td>
                        <td style="padding:8px 0;">{{ $item->quantity }}</td>
                        <td style="padding:8px 0;text-align:right;font-weight:700;">{{ number_format($item->line_total_vnd, 0, ',', '.') }}đ</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="display:flex;justify-content:space-between;align-items:center;padding-top:10px;border-top:2px solid var(--tm-line);margin-bottom:18px;">
            <strong>Tổng cộng</strong>
            <span class="mayhen_tm_price" style="font-size:20px;">{{ number_format($order->total_vnd, 0, ',', '.') }}đ</span>
        </div>

        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            @if(isset($shop) && $shop)
                <a href="{{ route('partner_shops.show', $shop->slug) }}" class="mayhen_tm_buy_btn" style="width:auto;padding:0 20px;height:40px;">Tiếp tục mua sắm tại {{ $shop->name }}</a>
            @endif
            @auth
                <a href="{{ route('account.partner_shop_orders') }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm" style="height:40px;">Xem lịch sử đơn hàng</a>
            @endauth
        </div>
    </section>
</div>
@endsection

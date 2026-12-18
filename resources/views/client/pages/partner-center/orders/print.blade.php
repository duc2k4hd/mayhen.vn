<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="robots" content="noindex, nofollow">
    <title>Phiếu đóng gói {{ $order->order_code }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111; background: #fff; margin: 20px; font-size: 13px; }
        .box { max-width: 680px; margin: 0 auto; border: 1px solid #222; padding: 18px; }
        h1 { margin: 0 0 6px; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ccc; padding: 7px; text-align: left; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="box">
    <div class="no-print" style="margin-bottom:12px;">
        <button onclick="window.print()" style="padding:6px 14px;cursor:pointer;">In phiếu ngay</button>
    </div>
    <h1>PHIẾU ĐÓNG GÓI & GIAO HÀNG — {{ $order->order_code }}</h1>
    <div><strong>Người gửi:</strong> {{ $shop->name }} ({{ $shop->shipping_phone ?: $shop->public_phone }}) — {{ $shop->shipping_address ?: $shop->public_address }}</div>
    <div style="margin-top:6px;"><strong>Người nhận:</strong> {{ $order->buyer_name }} ({{ $order->buyer_phone }}) — {{ $order->shipping_address }}</div>
    @if($order->tracking_code)<div><strong>Vận đơn:</strong> {{ $order->shipping_carrier }} · {{ $order->tracking_code }}</div>@endif
    <table>
        <thead><tr><th>Sản phẩm</th><th>Phân loại</th><th>SL</th><th>Thành tiền</th></tr></thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->product_name_snapshot }}</td>
                    <td>{{ $item->variant_label ?: '—' }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format($item->line_total_vnd, 0, ',', '.') }}đ</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div style="text-align:right;margin-top:12px;font-size:15px;"><strong>Tổng thu: {{ number_format($order->total_vnd, 0, ',', '.') }}đ</strong></div>
</div>
</body>
</html>

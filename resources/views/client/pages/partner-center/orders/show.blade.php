@extends('client.layouts.partner-center')
@section('title', 'Chi tiết đơn '.$order->order_code)
@section('breadcrumb', 'Đơn '.$order->order_code)

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Đơn hàng {{ $order->order_code }}</h1>
        <p class="mayhen_pc_sub">Trạng thái: <strong>{{ $order->statusLabel() }}</strong> · Đặt lúc: {{ $order->created_at?->format('d/m/Y H:i') }}</p>
    </div>
    <div class="mayhen_pc_actions">
        <a href="{{ route('partner_center.orders.print', $order->id) }}" target="_blank" class="mayhen_pc_btn">In phiếu đóng gói</a>
        <a href="{{ route('partner_center.orders') }}" class="mayhen_pc_btn">← Danh sách đơn</a>
    </div>
</div>

<div class="mayhen_pc_section">
    <h2 class="mayhen_pc_section_title">Thông tin giao nhận</h2>
    <div><strong>{{ $order->buyer_name }}</strong> · {{ $order->buyer_phone }} @if($order->buyer_email) · {{ $order->buyer_email }} @endif</div>
    <div style="color:var(--pc-muted);margin-top:4px;">Địa chỉ: {{ $order->shipping_address }}</div>
    @if($order->buyer_note)<div style="margin-top:4px;">Ghi chú khách: {{ $order->buyer_note }}</div>@endif
</div>

<div class="mayhen_pc_section">
    <h2 class="mayhen_pc_section_title">Sản phẩm trong đơn</h2>
    <div class="mayhen_pc_table_wrap">
        <table class="mayhen_pc_table">
            <thead><tr><th>Sản phẩm</th><th>Phân loại</th><th>Đơn giá</th><th>SL</th><th>Thành tiền</th></tr></thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name_snapshot }}</td>
                        <td>{{ $item->variant_label ?: '—' }}</td>
                        <td>{{ number_format($item->unit_price_vnd, 0, ',', '.') }}đ</td>
                        <td>{{ $item->quantity }}</td>
                        <td><strong>{{ number_format($item->line_total_vnd, 0, ',', '.') }}đ</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="text-align:right;margin-top:10px;font-size:15px;">
        Tổng cộng: <strong style="color:var(--pc-accent);">{{ number_format($order->total_vnd, 0, ',', '.') }}đ</strong>
    </div>
</div>

<form action="{{ route('partner_center.orders.update', $order->id) }}" method="POST" class="mayhen_pc_section mayhen_pc_form_grid" data-pc-single-submit>
    @csrf
    <h2 class="mayhen_pc_section_title">Cập nhật xử lý & vận chuyển</h2>
    <div class="mayhen_pc_form_grid mayhen_pc_form_grid_2">
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Chuyển trạng thái</label>
            <select name="status" class="mayhen_pc_select">
                <option value="{{ $order->status }}">Giữ nguyên ({{ $order->statusLabel() }})</option>
                @foreach($allowedTransitions as $st)
                    <option value="{{ $st }}">{{ (new \App\Models\PartnerShopOrder(['status' => $st]))->statusLabel() }}</option>
                @endforeach
            </select>
        </div>
        <div class="mayhen_pc_field"><label class="mayhen_pc_label">Đơn vị vận chuyển</label><input type="text" name="shipping_carrier" value="{{ old('shipping_carrier', $order->shipping_carrier) }}" class="mayhen_pc_input" placeholder="GHTK, GHN, ViettelPost..."></div>
        <div class="mayhen_pc_field"><label class="mayhen_pc_label">Mã vận đơn</label><input type="text" name="tracking_code" value="{{ old('tracking_code', $order->tracking_code) }}" class="mayhen_pc_input"></div>
        <div class="mayhen_pc_field"><label class="mayhen_pc_label">Lý do hủy (nếu hủy đơn)</label><input type="text" name="cancel_reason" value="{{ old('cancel_reason', $order->cancel_reason) }}" class="mayhen_pc_input"></div>
    </div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Ghi chú gửi khách</label><input type="text" name="seller_note" value="{{ old('seller_note', $order->seller_note) }}" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Ghi chú nội bộ (khách không thấy)</label><textarea name="internal_note" class="mayhen_pc_textarea">{{ old('internal_note', $order->internal_note) }}</textarea></div>
    <div class="mayhen_pc_actions"><button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">Lưu cập nhật đơn hàng</button></div>
</form>

@if(is_array($order->status_history_json) && count($order->status_history_json) > 0)
<section class="mayhen_pc_section">
    <h2 class="mayhen_pc_section_title">Lịch sử trạng thái</h2>
    @foreach($order->status_history_json as $h)
        <div style="font-size:13px;padding:6px 0;border-bottom:1px solid var(--pc-line);">
            <strong>{{ $h['from'] ?? '' }} → {{ $h['to'] ?? '' }}</strong> · {{ $h['actor'] ?? '' }} · {{ $h['at'] ?? '' }}
            @if(!empty($h['note'])) — {{ $h['note'] }} @endif
        </div>
    @endforeach
</section>
@endif
@endsection

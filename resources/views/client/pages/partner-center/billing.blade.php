@extends('client.layouts.partner-center')
@section('title', 'Thanh toán & Gia hạn — '.$shop->name)
@section('breadcrumb', 'Thanh toán & Gia hạn')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Thanh toán & Gia hạn gian hàng</h1>
        <p class="mayhen_pc_sub">Phí duy trì 299.000 VNĐ/tháng dương lịch (tính từ lúc thanh toán thành công tới cùng ngày, cùng giờ tháng kế tiếp).</p>
    </div>
    <a href="{{ route('partner_center.billing.history') }}" class="mayhen_pc_btn">Lịch sử thanh toán</a>
</div>

<div class="mayhen_pc_metrics">
    <div class="mayhen_pc_metric"><div class="mayhen_pc_metric_label">Trạng thái dịch vụ</div><div class="mayhen_pc_metric_val">{{ $status['label'] }}</div></div>
    <div class="mayhen_pc_metric"><div class="mayhen_pc_metric_label">Ngày giờ hết hạn</div><div class="mayhen_pc_metric_val" style="font-size:15px;">{{ $status['expires_at_vn'] ?? 'Chưa kích hoạt' }}</div></div>
    <div class="mayhen_pc_metric"><div class="mayhen_pc_metric_label">Thời gian còn lại</div><div class="mayhen_pc_metric_val" style="font-size:15px;">{{ $status['remaining_human'] }}</div></div>
    <div class="mayhen_pc_metric"><div class="mayhen_pc_metric_label">Phí 1 tháng dương lịch</div><div class="mayhen_pc_metric_val">299.000đ</div></div>
</div>

@if($pendingPayment)
<section class="mayhen_pc_section">
    <h2 class="mayhen_pc_section_title">Yêu cầu thanh toán đang chờ ({{ $pendingPayment->request_code }})</h2>
    <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start;">
        @if($qrUrl)
            <img src="{{ $qrUrl }}" alt="Mã VietQR {{ $pendingPayment->request_code }}" style="width:200px;height:200px;border:1px solid var(--pc-line);border-radius:6px;">
        @endif
        <div style="flex:1;min-width:220px;">
            <div><strong>Số tiền chính xác:</strong> 299.000 VNĐ</div>
            <div><strong>Nội dung chuyển khoản:</strong> <code>{{ $pendingPayment->request_code }}</code></div>
            @if($bankConfig['configured'])
                <div><strong>Ngân hàng:</strong> {{ $bankConfig['bank_name'] }}</div>
                <div><strong>Số tài khoản:</strong> {{ $bankConfig['account_number'] }} ({{ $bankConfig['account_name'] }})</div>
            @else
                <div style="color:var(--pc-warn);margin-top:6px;">Cổng ngân hàng chưa cấu hình đầy đủ. Hãy liên hệ quản trị viên để đối soát thủ công.</div>
            @endif
            <div class="mayhen_pc_actions" style="margin-top:12px;">
                <button type="button" class="mayhen_pc_btn mayhen_pc_btn_sm" data-pc-copy="{{ $pendingPayment->request_code }}">Sao chép mã</button>
                <form action="{{ route('partner_center.billing.cancel', $pendingPayment->id) }}" method="POST">@csrf<button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_danger">Hủy yêu cầu</button></form>
            </div>
        </div>
    </div>
</section>
@else
<section class="mayhen_pc_section">
    <form action="{{ route('partner_center.billing.checkout') }}" method="POST" class="mayhen_pc_form_grid" data-pc-single-submit>
        @csrf
        @if($needsEarlyRenewalConfirm)
            <label style="display:flex;align-items:flex-start;gap:8px;font-size:13.5px;color:var(--pc-warn);">
                <input type="checkbox" name="early_renewal_confirmed" value="1" required>
                <span>Tôi hiểu gian hàng vẫn còn hạn và thời gian còn lại sẽ <strong>không được cộng dồn</strong>; kỳ mới sẽ tính 1 tháng dương lịch từ lúc thanh toán thành công.</span>
            </label>
        @endif
        <div class="mayhen_pc_actions">
            <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">Tạo mã thanh toán gia hạn 299.000đ</button>
        </div>
    </form>
</section>
@endif
@endsection

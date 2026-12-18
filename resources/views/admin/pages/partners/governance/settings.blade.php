@extends('admin.layouts.master')
@section('title', 'Cấu hình dịch vụ Gian hàng Đối tác')

@section('content')
<div style="padding:18px 20px;background:#fff;max-width:720px;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;border-bottom:1px solid #e5e7eb;margin-bottom:16px;">
        <h1 style="margin:0;font-size:20px;font-weight:700;">Cấu hình dịch vụ Gian hàng Đối tác</h1>
        <a href="{{ route('admin.partners.index') }}" class="mayhen_admin_btn">← Danh sách đối tác</a>
    </div>

    <div style="padding:12px 0;border-bottom:1px solid #e5e7eb;font-size:13.5px;">
        <div><strong>Mức phí chuẩn:</strong> {{ number_format($monthlyFeeVnd,0,',','.') }} VNĐ / tháng dương lịch (cố định ở backend)</div>
        <div><strong>Quyền bán 7 ngày đầu:</strong> {{ $trialHours }} giờ (chỉ cấp 1 lần duy nhất mỗi tài khoản)</div>
        <div><strong>Cổng thanh toán VietQR đang dùng:</strong> {{ $bankConfig['configured'] ? strtoupper($bankConfig['gateway']).' · '.$bankConfig['bank_name'].' · '.$bankConfig['account_number'] : 'Chưa cấu hình (cấu hình tại /admin/settings/banking)' }}</div>
    </div>

    <form action="{{ route('admin.partners.settings.update') }}" method="POST" style="display:grid;gap:14px;margin-top:16px;">
        @csrf
        <label style="display:flex;align-items:center;gap:8px;font-weight:600;">
            <input type="checkbox" name="auto_approve" value="1" {{ $autoApprove ? 'checked' : '' }}>
            Tự động duyệt gian hàng mới khi đối tác đăng ký
        </label>

        <div style="padding-top:12px;border-top:1px solid #e5e7eb;">
            <h2 style="margin:0 0 8px;font-size:15px;">Gửi thông báo hàng loạt tới toàn bộ đối tác (tùy chọn)</h2>
            <div style="display:grid;gap:8px;">
                <input type="text" name="broadcast_title" placeholder="Tiêu đề thông báo..." style="padding:8px;border:1px solid #d1d5db;border-radius:6px;">
                <textarea name="broadcast_body" rows="3" placeholder="Nội dung thông báo..." style="padding:8px;border:1px solid #d1d5db;border-radius:6px;"></textarea>
            </div>
        </div>

        <div><button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Lưu cấu hình</button></div>
    </form>
</div>
@endsection

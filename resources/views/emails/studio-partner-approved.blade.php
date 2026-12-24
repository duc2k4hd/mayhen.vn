@php($brandName = \App\Models\PlatformSetting::getBrandName())
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ đối tác đã được duyệt</title>
</head>
<body style="margin: 0; padding: 32px 15px; background-color: #FAF7F3; font-family: -apple-system, 'Segoe UI', Roboto, Arial, sans-serif; color: #453738; line-height: 1.7;">
    <div style="max-width: 580px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E8DDD5; border-radius: 16px; padding: 32px;">
        <h1 style="font-size: 21px; color: #684143; margin: 0 0 16px;">Chào mừng {{ $partner->business_name }}</h1>
        <p style="margin: 0 0 14px;">{{ $brandName }} đã duyệt hồ sơ đối tác của bạn. Từ bây giờ bạn có thể:</p>
        <ul style="margin: 0 0 18px; padding-left: 20px;">
            <li>Tạo thiệp cho khách không giới hạn số lượng, mỗi thiệp lưu {{ \App\Models\Partner::CLIENT_INVITATION_MONTHS }} tháng.</li>
            <li>Gửi khách mã <strong>{{ $partner->partner_code }}</strong> để nhập khi thanh toán. Bạn được ghi nhận {{ (float) $partner->commission_rate }}% trên số tiền khách thực trả, chi sau khi đối soát.</li>
        </ul>
        <p style="margin: 0 0 22px;">Khi bàn giao thiệp, cặp đôi sẽ là chủ thiệp và có thể cho phép bạn tiếp tục hỗ trợ quản lý.</p>
        <a href="{{ route('partner.dashboard') }}" style="display: inline-block; background: #805052; color: #FFFFFF; font-weight: 600; text-decoration: none; padding: 12px 28px; border-radius: 10px;">Mở Cổng Đối Tác</a>
    </div>
</body>
</html>

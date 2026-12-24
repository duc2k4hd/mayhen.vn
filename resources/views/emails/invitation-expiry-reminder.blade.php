@php($brandName = \App\Models\PlatformSetting::getBrandName())
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thiệp cưới sắp hết hạn</title>
</head>
<body style="margin: 0; padding: 32px 15px; background-color: #FAF7F3; font-family: -apple-system, 'Segoe UI', Roboto, Arial, sans-serif; color: #453738; line-height: 1.7;">
    <div style="max-width: 580px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E8DDD5; border-radius: 16px; padding: 32px;">
        <h1 style="font-size: 21px; color: #684143; margin: 0 0 16px;">
            Thiệp của {{ $wedding?->groom_name ?? 'Chú Rể' }} &amp; {{ $wedding?->bride_name ?? 'Cô Dâu' }}
        </h1>
        @if ($isExpired)
            <p style="margin: 0 0 14px;">Thiệp đã hết hạn ngày <strong>{{ $invitation->expires_at->format('d/m/Y') }}</strong> nên khách mời không xem được nữa. Ảnh, nhạc và nội dung vẫn được giữ đến hết ngày <strong>{{ $deleteOn->format('d/m/Y') }}</strong>, sau đó sẽ bị xóa vĩnh viễn.</p>
        @else
            <p style="margin: 0 0 14px;">Thiệp sẽ hết hạn ngày <strong>{{ $invitation->expires_at->format('d/m/Y') }}</strong>. Sau ngày đó khách mời không xem được thiệp, và ảnh, nhạc sẽ bị xóa vĩnh viễn sau ngày {{ $deleteOn->format('d/m/Y') }}.</p>
        @endif
        <p style="margin: 0 0 22px;">Bạn có thể gia hạn, hoặc tải trọn gói dữ liệu thiệp về máy, trong trang Thiệp của tôi. Nếu đang có gói Plus hoặc Pro, bạn gia hạn bằng 1 lượt trong gói mà không phải trả thêm.</p>
        <a href="{{ route('account.invitations') }}" style="display: inline-block; background: #805052; color: #FFFFFF; font-weight: 600; text-decoration: none; padding: 12px 28px; border-radius: 10px;">Mở Thiệp của tôi</a>
        <p style="margin: 22px 0 0; font-size: 13px; color: #8A7A76;">Nếu không cần thiệp này nữa, bạn không phải làm gì thêm.</p>
    </div>
</body>
</html>

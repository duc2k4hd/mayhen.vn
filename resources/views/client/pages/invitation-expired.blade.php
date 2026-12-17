@php
    $statusBrandName = \App\Models\PlatformSetting::getBrandName();
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Thiệp Cưới Đã Hết Hạn — {{ $statusBrandName }}</title>
    @include('client.components.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --mh-bg: #FAF8F5;
            --mh-card-bg: #FFFFFF;
            --mh-border: #E8E2D8;
            --mh-charcoal: #1F1D1A;
            --mh-muted: #7A756E;
            --mh-gold: #C5A880;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background-color: var(--mh-bg);
            color: var(--mh-charcoal);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .mayhen_status_container {
            max-width: 520px;
            width: 100%;
            background-color: var(--mh-card-bg);
            border: 1px solid var(--mh-border);
            border-radius: 16px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(31, 29, 26, 0.05);
        }
        .mayhen_status_icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 20px auto;
            border-radius: 50%;
            background-color: #FAF6F0;
            border: 1px solid #EFE4CA;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--mh-gold);
        }
        .mayhen_status_title {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--mh-charcoal);
            margin-bottom: 12px;
        }
        .mayhen_status_desc {
            font-size: 0.875rem;
            color: var(--mh-muted);
            line-height: 1.6;
            margin-bottom: 28px;
        }
        .mayhen_status_btn {
            display: inline-block;
            background-color: var(--mh-charcoal);
            color: #FFFFFF;
            text-decoration: none;
            padding: 12px 28px;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .mayhen_status_btn:hover {
            background-color: var(--mh-gold);
            color: #FFFFFF;
        }
    </style>
</head>
<body>
    <div class="mayhen_status_container">
        <div class="mayhen_status_icon">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
        </div>
        <h1 class="mayhen_status_title">Thiệp Cưới Đã Hết Hạn Lưu Trữ</h1>
        <p class="mayhen_status_desc">
            Thời hạn hiển thị của thiệp cưới này đã kết thúc. Nếu bạn là chủ nhân của thiệp cưới, bạn có thể gia hạn lưu trữ để tiếp tục lưu giữ kỷ niệm đẹp cho ngày chung đôi.
        </p>
        
        @php
            $mainBaseUrl = rtrim((string) config('app.url', 'https://mayhen.vn'), '/');
        @endphp
        <div style="display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: 10px;">
            @if(auth()->check() && isset($invitation) && $invitation->wedding && auth()->id() === $invitation->wedding->user_id)
                <a href="{{ $mainBaseUrl.route('account.invitations', [], false) }}" class="mayhen_status_btn" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%);">
                    ⚡ Gia Hạn Thiệp Ngay
                </a>
                <a href="{{ $mainBaseUrl.route('invitation.download_archive', $invitation->slug, false) }}" class="mayhen_status_btn" style="background: #F4EFEB; color: #5C554D; border: 1px solid #D8CEBD;">
                    📦 Tải Dữ Liệu (.ZIP)
                </a>
            @else
                <a href="{{ $mainBaseUrl.route('login', ['redirect' => $mainBaseUrl.route('account.invitations', [], false)], false) }}" class="mayhen_status_btn" style="background: #1F1D1A;">
                    Đăng Nhập Gia Hạn
                </a>
            @endif
            <a href="{{ $mainBaseUrl.'/' }}" class="mayhen_status_btn" style="background: #FAF8F5; color: #1F1D1A; border: 1px solid #D8CEBD;">
                Về Trang Chủ {{ $statusBrandName }}
            </a>
        </div>
    </div>
</body>
</html>


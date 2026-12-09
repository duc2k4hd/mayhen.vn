@php
    $staffBrandName = \App\Models\PlatformSetting::getBrandName();
    $staffBrandUpper = \App\Models\PlatformSetting::getBrandNameUpper();
    $staffMonogram = mb_strtoupper(mb_substr(trim($staffBrandName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'M';
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>Đăng Nhập Cổng Nhân Viên | {{ $staffBrandName }}</title>
    @include('client.components.favicon')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset_v('assets/staff/css/common/base.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/staff/css/common/layout.css') }}">
    <x-turnstile-script />
</head>
<body class="mayhen_staff_login_page">
    <main class="mayhen_staff_login_card">
        <div class="mayhen_staff_login_brand">
            <div class="mayhen_staff_logo_mark">{{ $staffMonogram }}</div>
            <div class="mayhen_staff_brand_text">
                <span class="mayhen_staff_brand_title">{{ $staffBrandUpper }}</span>
                <span class="mayhen_staff_brand_sub">Staff Operations Portal</span>
            </div>
        </div>

        <span class="mayhen_staff_login_badge">● Cổng Vận Hành Nhân Viên (/staff)</span>
        <h1 class="mayhen_staff_login_title">Đăng nhập làm việc</h1>
        <p class="mayhen_staff_login_sub">Không gian tách biệt &amp; phân quyền đúng chức vụ cho Lễ tân, CSKH, Kế toán, Thiết kế và Biên tập viên.</p>

        @if (session('success'))
            <div class="mayhen_staff_alert mayhen_staff_alert--success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="mayhen_staff_alert mayhen_staff_alert--danger">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('staff.login.submit') }}" method="POST" class="mayhen_staff_form_stack">
            @csrf
            <div class="mayhen_staff_field">
                <label for="staff_email">Email nhân sự</label>
                <input type="email" id="staff_email" name="email" value="{{ old('email') }}" placeholder="nhanvien@mayhen.vn" required autofocus autocomplete="username">
            </div>

            <div class="mayhen_staff_field">
                <label for="staff_password">Mật khẩu</label>
                <input type="password" id="staff_password" name="password" placeholder="Nhập mật khẩu..." required autocomplete="current-password">
            </div>

            <label class="mayhen_staff_login_remember">
                <input type="checkbox" name="remember" value="1" checked>
                <span>Ghi nhớ phiên đăng nhập trên thiết bị này</span>
            </label>

            <x-turnstile-widget
                wrapper-class="mayhen_staff_turnstile_wrap"
                error-class="mayhen_staff_turnstile_error"
            />

            <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary" style="width: 100%; min-height: 42px;">
                Vào Cổng Nhân Viên &rarr;
            </button>
        </form>

        <div class="mayhen_staff_login_foot">
            <a href="{{ route('home') }}">&larr; Về trang khách</a>
            <a href="{{ route('admin.login') }}">Phòng Quản trị</a>
        </div>
    </main>
</body>
</html>

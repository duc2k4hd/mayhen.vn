@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $rawPageTitle = trim((string) (
        $__env->yieldContent('title')
        ?: ($__env->yieldContent('page_title')
        ?: $__env->yieldContent('account_title'))
    ));
    $decodedRawTitle = html_entity_decode($rawPageTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $shortBrandName = 'Mây Hẹn';
    if ($decodedRawTitle === '') {
        $resolvedSeoTitle = 'Thiệp Cưới Online | ' . ($brandName ?: $shortBrandName);
    } else {
        $hasBrandMention = ($brandName !== '' && mb_stripos($decodedRawTitle, $brandName, 0, 'UTF-8') !== false)
            || mb_stripos($decodedRawTitle, $shortBrandName, 0, 'UTF-8') !== false;

        if ($hasBrandMention) {
            $resolvedSeoTitle = $decodedRawTitle;
        } elseif (mb_strlen($decodedRawTitle, 'UTF-8') >= 56) {
            $resolvedSeoTitle = $decodedRawTitle;
        } elseif (mb_strlen($decodedRawTitle . ' | ' . $brandName, 'UTF-8') <= 65) {
            $resolvedSeoTitle = $decodedRawTitle . ' | ' . $brandName;
        } else {
            $resolvedSeoTitle = $decodedRawTitle . ' | ' . $shortBrandName;
        }
    }
@endphp
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
<meta http-equiv="X-UA-Compatible" content="ie=edge">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="application-name" content="{{ $brandName }}">
<meta name="referrer" content="strict-origin-when-cross-origin">

<!-- SEO Basic -->
<title>{{ $resolvedSeoTitle }}</title>
<meta name="description" content="@yield('meta_description', $brandName . ' — Nền tảng tạo thiệp cưới online cao cấp, phong cách Quiet Luxury, hiệu ứng mở phong bì hoàng gia, tối ưu điện thoại và quản lý khách mời chu đáo.')">
@hasSection('meta_keywords')
    <meta name="keywords" content="@yield('meta_keywords')">
@endif
@hasSection('meta_author')
    <meta name="author" content="@yield('meta_author')">
@endif

{{-- Favicon --}}
@include('client.components.favicon')

{{-- Google Tag Manager (GTM) --}}
@include('client.components.gtm')

@if ($pinterestSiteVerify = \App\Models\PlatformSetting::getPinterestSiteVerify())
<meta name="p:domain_verify" content="{{ $pinterestSiteVerify }}" />
@endif

@php
    // Chỉ xem là query lọc/tìm kiếm nội bộ khi có tham số NGOÀI nhóm tracking quảng cáo/mạng xã hội
    // (Tránh gắn nhầm noindex cho link chia sẻ từ Facebook/Zalo/Google Ads và tránh đầu độc Full-Page Cache)
    $trackingQueryKeys = [
        'fbclid', 'gclid', 'dclid', 'msclkid', 'ttclid', 'yclid',
        'zarsource', 'ref', 'mc_cid', 'mc_eid', '_ga', '_gl', 'perf',
        'fb_action_ids', 'fb_action_types', 'fb_source', 's',
    ];
    $hasFunctionalQueryParams = false;
    foreach (array_keys(request()->query()) as $qKey) {
        $lowerKey = strtolower((string) $qKey);
        if (in_array($lowerKey, $trackingQueryKeys, true) || str_starts_with($lowerKey, 'utm_')) {
            continue;
        }
        $hasFunctionalQueryParams = true;
        break;
    }

    // Ưu tiên directive tường minh từ từng Blade view (hỗ trợ cả @section('robots') lẫn @section('meta_robots'))
    $explicitRobots = trim((string) ($__env->yieldContent('robots') ?: $__env->yieldContent('meta_robots')));

    // Nhóm 1 (noindex, nofollow): Trang riêng tư, cá nhân, xác thực, thanh toán, studio soạn thiệp, xem thử, admin, API
    $isNoFollowRoute = request()->is(
        'xem-thu*',
        'admin*',
        'shop/di*',
        'tao-thiep',
        'tao-thiep/*',
        'tao-thiep-tu-dong/*',
        'thiep/*',
        'loi-moi/*',
        'gia-pha/*',
        'dem-ngay-yeu/*',
        'gieo-que/so-que*',
        'gieo-que/ket-qua*',
        'gieo-que/chia-se*',
        'dam-cuoi-online/*',
        'to-chuc-dam-cuoi/ho-so*',
        'to-chuc-dam-cuoi/du-an*',
        'to-chuc-dam-cuoi/ket-noi*',
        'to-chuc-dam-cuoi/chia-se*',
        'xem-chi-tay/ket-qua*',
        'than-so-hoc/ho-so*',
        'than-so-hoc/ket-qua*',
        'than-so-hoc/chia-se*',
        'than-so-hoc/tinh-duyen/*',
        'tarot/ket-qua*',
        'tarot/chia-se*',
        'tarot/nhat-ky*',
        'mbti/bat-dau*',
        'thiep-su-kien/xem-thu*',
        'thiep-su-kien/tao-thu*',
        'dang-nhap*',
        'dang-ky*',
        'quen-mat-khau*',
        'doi-mat-khau*',
        'doi-tac*',
        'trinh-chieu*',
        'checkin*',
        'diem-danh*',
        'dieu-phoi-ban-tiec*',
        'khach-moi*',
        'cong-gia-dinh*',
        'thanh-toan*',
        'tai-khoan*',
        'community/cua-toi*',
        'community/da-luu*',
        'community/cai-dat*',
        'community/stories*',
        'community/goi-doi-tac*',
        'community/thanh-toan*',
        'community/feed*',
        'community/posts*',
        'community/comments*',
        'community/viewer-location*',
        'community/payment*',
        'reels/cua-toi*',
        'reels/da-luu*',
        'reels/feed*',
        'reels/items*',
        'reels/comments*',
        'seller*',
        'partner*',
        'shops-cart*',
        'api*'
    );

    // Nhóm 2 (noindex, follow): Trang con ngày/năm lịch âm, trang con /cao-ly-dau-hinh/*, sub-tab trùng khung /bat-tu/* & /xem-ngay-cuoi/*, /community/*, /reels/*
    $isNoIndexFollowRoute = (request()->is('lich-am/*') && ! request()->is('lich-am/lich-cua-toi*'))
        || request()->is('cao-ly-dau-hinh/*')
        || request()->is(
            'bat-tu/dung-than',
            'bat-tu/nhat-chu',
            'bat-tu/thap-than',
            'bat-tu/ngu-hanh',
            'bat-tu/dai-van',
            'bat-tu/gio-mat-troi',
            'xem-ngay-cuoi/ngay-an-hoi',
            'xem-ngay-cuoi/ngay-dam-ngo',
            'xem-ngay-cuoi/gio-don-dau',
            'xem-ngay-cuoi/thang-dai-loi',
            'xem-ngay-cuoi/kim-lau'
        )
        || request()->is('community/*')
        || request()->is('reels/*')
        || request()->is('shops/*');
@endphp
@if ($explicitRobots !== '')
    <meta name="robots" content="{{ $explicitRobots }}">
@elseif ($isNoFollowRoute)
    <meta name="robots" content="noindex, nofollow">
@elseif ($hasFunctionalQueryParams || $isNoIndexFollowRoute)
    <meta name="robots" content="noindex, follow">
@else
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
@endif
<link rel="canonical" href="@yield('canonical', url()->current())">

<!-- Open Graph / Facebook / Zalo -->
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:url" content="@yield('canonical', url()->current())">
<meta property="og:site_name" content="{{ $brandName }}">
<meta property="og:locale" content="vi_VN">
<meta property="og:title" content="{{ $resolvedSeoTitle }}">
<meta property="og:description" content="@yield('meta_description', $brandName . ' — Nền tảng tạo thiệp cưới online cao cấp, phong cách Quiet Luxury.')">
@php
    $toolSocialBanner = \App\Services\SocialBannerService::resolveForPath(request()->path());
    $resolvedOgImage = View::hasSection('og_image')
        ? trim(View::yieldContent('og_image'))
        : ($toolSocialBanner['url'] ?? asset('storage/images/client/banners/banner-home.webp'));
    $resolvedOgImageWidth = View::hasSection('og_image_width')
        ? trim(View::yieldContent('og_image_width'))
        : ($toolSocialBanner ? (string) $toolSocialBanner['width'] : '1200');
    $resolvedOgImageHeight = View::hasSection('og_image_height')
        ? trim(View::yieldContent('og_image_height'))
        : ($toolSocialBanner ? (string) $toolSocialBanner['height'] : '600');
    $resolvedOgImageAlt = View::hasSection('og_image_alt')
        ? trim(View::yieldContent('og_image_alt'))
        : ($toolSocialBanner['alt'] ?? null);
@endphp
<meta property="og:image" content="{{ $resolvedOgImage }}">
@if ($resolvedOgImageAlt)
    <meta property="og:image:alt" content="{{ $resolvedOgImageAlt }}">
@endif
@if ($resolvedOgImageWidth)
    <meta property="og:image:width" content="{{ $resolvedOgImageWidth }}">
@endif
@if ($resolvedOgImageHeight)
    <meta property="og:image:height" content="{{ $resolvedOgImageHeight }}">
@endif

<!-- Twitter Cards -->
<meta name="twitter:card" content="@yield('twitter_card', 'summary_large_image')">
<meta name="twitter:title" content="{{ $resolvedSeoTitle }}">
<meta name="twitter:description" content="@yield('meta_description', $brandName . ' — Nền tảng tạo thiệp cưới online cao cấp.')">
<meta name="twitter:image" content="{{ $resolvedOgImage }}">
@if ($resolvedOgImageAlt)
    <meta name="twitter:image:alt" content="{{ $resolvedOgImageAlt }}">
@endif

<!-- Additional Page-Level Meta Tags -->
@stack('meta')

<!-- Google Fonts: Playfair Display & Inter (Non-blocking để không tranh băng thông LCP & chống CLS nhờ fallback metrics) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet"></noscript>

<!-- May Hen Core Vanilla Styles (Inline Critical Core + Fixed Chrome CSS — 0 render-blocking, 0.000 CLS) -->
<style id="mayhen-core-css">{!! inline_core_css([
    'assets/client/css/common/tokens.css',
    'assets/client/css/common/base.css',
    'assets/client/css/common/layout.css',
    'assets/client/css/components/buttons.css',
    'assets/client/css/components/header.css',
    'assets/client/css/components/bottom-nav.css',
    'assets/client/css/components/cookie-consent.css',
]) !!}</style>
<link rel="stylesheet" href="{{ asset_v('assets/client/css/components/forms.css') }}" media="print" onload="this.media='all'">
<link rel="stylesheet" href="{{ asset_v('assets/client/css/components/footer.css') }}" media="print" onload="this.media='all'">
<link rel="stylesheet" href="{{ asset_v('assets/client/css/components/atelier-loader.css') }}" media="print" onload="this.media='all'">
<link rel="stylesheet" href="{{ asset_v('assets/client/css/components/chatbot.css') }}" media="print" onload="this.media='all'">
<noscript>
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/components/forms.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/components/footer.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/components/atelier-loader.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/components/chatbot.css') }}">
</noscript>
@unless(View::hasSection('hide_chrome') || request()->is('diem-danh*') || request()->is('dieu-phoi-ban-tiec*') || request()->is('trinh-chieu*') || request()->is('shop*'))
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/components/seasonal-fall.css') }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ asset_v('assets/client/css/components/seasonal-fall.css') }}"></noscript>
@endunless

<!-- Page Specific Styles & Schema -->
@stack('styles')
@stack('structured_data')
@stack('schema')

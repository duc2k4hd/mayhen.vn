@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $siteUrl = rtrim(route('home'), '/');
    $canonicalUrl = route('love_counter.index');
    $workspaceUrl = $isAuthenticated
        ? route('love_counter.workspace')
        : route('login', ['redirect' => route('love_counter.workspace', [], false)]);
    $ogImage = asset('assets/client/images/love-counter/couple-hero.webp');
    $demoVideoUrl = asset_v('assets/client/videos/love-counter-demo.mp4');
    $demoVideoPosterUrl = asset_v('assets/client/images/love-counter/demo-video-poster.webp');
    $todayVn = \Carbon\CarbonImmutable::now(\App\Services\LoveDateCalculatorService::DEFAULT_TIMEZONE)->format('Y-m-d');
    $milestonesList = \App\Services\LoveDateCalculatorService::MILESTONES;
    $hasCouple = is_array($coupleState ?? null) && ! empty($coupleState['couple']['id']);
    $couple = $hasCouple ? $coupleState['couple'] : null;
    $coupleStats = $hasCouple ? ($coupleState['stats'] ?? []) : [];
    $coupleEvents = $hasCouple ? ($coupleState['events'] ?? []) : [];
    $coupleWishes = $hasCouple ? ($coupleState['wishes'] ?? []) : [];
    $nextCoupleEvent = $coupleEvents[0] ?? null;
    $completedWishesCount = collect($coupleWishes)->where('is_completed', true)->count();
    $totalWishesCount = count($coupleWishes);
    $coupleHighlightPhoto = $hasCouple
        ? ($couple['today_moment_photo_url'] ?: ($couple['cover_photo_url'] ?: ($couple['polaroid_one_url'] ?: asset('assets/client/images/love-counter/couple-hero.webp'))))
        : null;

    $showcaseScreens = [
        [
            'num' => '01',
            'badge' => 'Màn hình chính',
            'title' => 'Góc nhỏ đếm từng ngày hai đứa bên nhau',
            'desc' => 'Ngay khi mở ra, tổng số ngày yêu cùng năm – tháng – ngày hiển thị rõ ràng bên cạnh hai bức ảnh Polaroid nhỏ xinh, lời nhắn mới nhất từ người ấy và cột mốc sắp chạm tới — gọn gàng, ấm áp và không có quảng cáo làm phiền.',
            'desktop_img' => asset('assets/client/images/love-counter/showcase/desktop-01-tong-quan.webp'),
            'desktop_alt' => 'Màn hình chính đếm ngày yêu hiển thị số ngày bên nhau, ảnh đôi và lời nhắn yêu thương trên máy tính',
            'mobile_img' => asset('assets/client/images/love-counter/showcase/mobile-01-tong-quan.webp'),
            'mobile_alt' => 'Giao diện đếm ngày yêu với ảnh cặp đôi và tiện ích nhanh trên điện thoại',
            'mobile_label' => 'Đếm ngày & Lời nhắn',
        ],
        [
            'num' => '02',
            'badge' => 'Nhật ký yêu thương',
            'title' => 'Cuốn nhật ký lưu giữ từng khoảnh khắc đáng nhớ',
            'desc' => 'Mỗi chuyến đi xa, buổi hẹn hò cuối tuần hay một chiều ăn kem bình dị đều được xếp gọn theo dòng thời gian. Hai bạn có thể tải ảnh thật, phân loại theo Chuyến đi, Hẹn hò, Cột mốc, gắn thẻ gợi nhớ và thả tim trò chuyện ngay dưới từng bức ảnh.',
            'desktop_img' => asset('assets/client/images/love-counter/showcase/desktop-02-ky-niem.webp'),
            'desktop_alt' => 'Nhật ký yêu thương lưu giữ ảnh chuyến đi, buổi hẹn hò và thẻ kỷ niệm của cặp đôi trên máy tính',
            'mobile_img' => asset('assets/client/images/love-counter/showcase/mobile-02-ky-niem.webp'),
            'mobile_alt' => 'Nhật ký lưu ảnh kỷ niệm có bộ lọc chuyến đi, hẹn hò và cột mốc trên điện thoại',
            'mobile_label' => 'Nhật ký kỷ niệm',
        ],
        [
            'num' => '03',
            'badge' => 'Sự kiện & Cột mốc',
            'title' => 'Đếm ngược ngày đặc biệt và không bao giờ quên kỷ niệm',
            'desc' => 'Sinh nhật của nhau, kỷ niệm 1 năm, 4 năm hay chuyến du lịch sắp tới đều tự động đếm ngược kèm thanh tiến độ dịu mắt. Những cột mốc lớn đã đi qua như 100 ngày, 500 ngày hay 1.000 ngày luôn có sẵn khung để hai bạn gắn thêm ảnh kỷ niệm riêng.',
            'desktop_img' => asset('assets/client/images/love-counter/showcase/desktop-03-su-kien.webp'),
            'desktop_alt' => 'Danh sách sự kiện đếm ngược sinh nhật, kỷ niệm ngày yêu và dòng thời gian cột mốc trên máy tính',
            'mobile_img' => asset('assets/client/images/love-counter/showcase/mobile-03-su-kien.webp'),
            'mobile_alt' => 'Màn hình đếm ngược sự kiện sắp tới và cột mốc tình yêu trên điện thoại',
            'mobile_label' => 'Sự kiện & Cột mốc',
        ],
        [
            'num' => '04',
            'badge' => 'Sổ ước nguyện chung',
            'title' => 'Cùng nhau viết xuống những điều muốn làm trong đời',
            'desc' => 'Từ một chiều đón hoàng hôn trên biển, tự tay nấu bữa tối dưới ánh nến cho đến buổi học làm gốm cuối tuần — hai người cùng ghi lại những dự định chung, đánh dấu mỗi khi hoàn thành và lưu lại bức ảnh chứng nhận của cả hai.',
            'desktop_img' => asset('assets/client/images/love-counter/showcase/desktop-04-uoc-nguyen.webp'),
            'desktop_alt' => 'Sổ ước nguyện cặp đôi ghi lại danh sách điều muốn làm cùng nhau và ảnh đã hoàn thành trên máy tính',
            'mobile_img' => asset('assets/client/images/love-counter/showcase/mobile-04-uoc-nguyen.webp'),
            'mobile_alt' => 'Sổ ước nguyện chung đánh dấu tiến độ và ảnh kỷ niệm trên điện thoại',
            'mobile_label' => 'Sổ ước nguyện',
        ],
        [
            'num' => '05',
            'badge' => 'Thống kê & Gắn kết',
            'title' => 'Nhìn lại hành trình yêu và nhịp cảm xúc mỗi ngày',
            'desc' => 'Những con số biết nói của hai bạn — số ngày đồng hành, số chuyến đi, bức ảnh đã lưu và buổi hẹn hò — được tổng hợp nhẹ nhàng cùng biểu đồ cảm xúc 7 ngày gần nhất để hai người luôn thấu hiểu và quan tâm nhau đúng lúc.',
            'desktop_img' => asset('assets/client/images/love-counter/showcase/desktop-05-thong-ke.webp'),
            'desktop_alt' => 'Thống kê hành trình tình yêu và biểu đồ gắn kết cảm xúc 7 ngày của hai người trên máy tính',
            'mobile_img' => asset('assets/client/images/love-counter/showcase/mobile-05-thong-ke.webp'),
            'mobile_alt' => 'Thống kê số ngày yêu, chuyến đi và biểu đồ tâm trạng của cặp đôi trên điện thoại',
            'mobile_label' => 'Thống kê & Cảm xúc',
        ],
    ];

    $faqItems = [
        [
            'q' => 'Đếm ngày yêu là gì?',
            'a' => 'Đếm ngày yêu là cách tính khoảng thời gian từ ngày bắt đầu mối quan hệ tình cảm đến ngày hiện tại, thường thể hiện bằng tổng số ngày, số tuần, số năm – tháng – ngày và danh sách các cột mốc kỷ niệm như 100 ngày, 1 năm hay 1.000 ngày.',
        ],
        [
            'q' => 'Làm thế nào để tính số ngày yêu nhau chính xác?',
            'a' => 'Để tính số ngày yêu nhau chính xác, lấy ngày hiện tại trừ đi ngày bắt đầu yêu theo lịch Gregorian (có tính đủ các tháng 28, 29, 30, 31 ngày và năm nhuận). Nếu tính ngày bắt đầu là ngày 1, cộng thêm 1 ngày vào hiệu số vừa tính.',
        ],
        [
            'q' => 'Đếm ngày yêu online có miễn phí không?',
            'a' => 'Có. Công cụ tính số ngày yêu, xem bảng 16 cột mốc kỷ niệm ngay trên trang này và trang quản lý nhật ký riêng tư 2 email đều được cung cấp miễn phí trên trình duyệt.',
        ],
        [
            'q' => 'Có cần đăng ký tài khoản để tính ngày yêu không?',
            'a' => 'Không. Bạn có thể chọn ngày bắt đầu yêu, chuyển đổi quy ước ngày 0 hoặc ngày 1, xem toàn bộ cột mốc và sao chép kết quả ngay mà không cần đăng nhập hay để lại email.',
        ],
        [
            'q' => 'Ngày bắt đầu yêu nên tính là ngày 0 hay ngày 1?',
            'a' => 'Cả hai quy ước đều phổ biến: quy ước ngày 0 đo số ngày trọn vẹn đã trôi qua (tròn 1 ngày sau 24 giờ), còn quy ước ngày 1 đếm ngày bắt đầu là ngày thứ nhất bên nhau (tương tự nhiều ứng dụng đếm ngày yêu tại Việt Nam). Công cụ cho phép bạn chuyển đổi giữa hai quy ước chỉ với một chạm.',
        ],
        [
            'q' => 'Làm thế nào để tính ngày kỷ niệm 100 ngày yêu?',
            'a' => 'Theo quy ước ngày 0, ngày kỷ niệm 100 ngày là ngày bắt đầu cộng thêm 100 ngày lịch; theo quy ước ngày 1, ngày kỷ niệm 100 ngày là ngày bắt đầu cộng thêm 99 ngày lịch. Ví dụ bắt đầu từ 14/02/2024: mốc 100 ngày rơi vào 24/05/2024 (ngày 0) hoặc 23/05/2024 (ngày 1).',
        ],
        [
            'q' => '365 ngày yêu có luôn bằng 1 năm không?',
            'a' => 'Không. Trong năm nhuận có ngày 29/02, khoảng thời gian từ cùng một ngày năm trước đến đúng ngày đó năm sau là 366 ngày, nên mốc 365 ngày sẽ đến sớm hơn kỷ niệm 1 năm lịch đúng 1 ngày.',
        ],
        [
            'q' => 'Công cụ có tính năm nhuận và ngày 29/02 không?',
            'a' => 'Có. Thuật toán tính trực tiếp theo lịch Gregorian nên tự động nhận diện năm nhuận (như 2020, 2024, 2028). Nếu ngày bắt đầu yêu là 29/02, kỷ niệm năm lịch trong các năm không nhuận được quy ước nhất quán vào ngày 28/02.',
        ],
        [
            'q' => 'Có thể đếm ngày yêu trên iPhone và Android không cần tải ứng dụng không?',
            'a' => 'Có. Trang web hoạt động trực tiếp trên Safari (iOS), Chrome (Android) và máy tính để bàn mà không cần tải ứng dụng từ kho ứng dụng hay chiếm bộ nhớ thiết bị.',
        ],
        [
            'q' => 'Có thể thay đổi ngày bắt đầu yêu và tự tính lại cột mốc không?',
            'a' => 'Có. Ngay trên trang này bạn có thể đổi ngày hoặc bấm Đặt lại bất cứ lúc nào; trong trang quản lý riêng tư sau khi đăng nhập, khi chỉnh sửa ngày bắt đầu yêu thì mọi cột mốc và thống kê cũng tự động cập nhật theo.',
        ],
        [
            'q' => 'Dữ liệu tính thử và nhật ký riêng tư được lưu trữ như thế nào?',
            'a' => 'Khi bạn tính thử trên trang này mà chưa đăng nhập, ngày bắt đầu yêu được xử lý trực tiếp trên trình duyệt và không gửi về máy chủ. Khi bạn đăng nhập và mở trang quản lý riêng tư, dữ liệu nhật ký, ảnh và cột mốc được lưu gắn với tài khoản để đồng bộ giữa hai thiết bị.',
        ],
        [
            'q' => 'Hai tài khoản có thể sử dụng chung một trang quản lý không?',
            'a' => 'Có. Sau khi đăng nhập vào trang quản lý Đếm Ngày Yêu, bạn có thể gửi lời mời qua email hoặc liên kết cho người thương. Mỗi không gian quản lý chỉ gắn kết tối đa 2 địa chỉ email đã xác nhận.',
        ],
    ];

    $schemaGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $siteUrl . '/#organization',
                'name' => 'Thiệp cưới ' . $brandName,
                'alternateName' => $brandName,
                'url' => $siteUrl,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('assets/client/images/logo.webp'),
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $siteUrl . '/#website',
                'name' => $brandName,
                'url' => $siteUrl,
                'inLanguage' => 'vi-VN',
                'publisher' => ['@id' => $siteUrl . '/#organization'],
            ],
            [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl . '#webpage',
                'url' => $canonicalUrl,
                'name' => 'Đếm Ngày Yêu Online Miễn Phí - Tính Ngày Yêu | ' . $brandName,
                'description' => 'Đếm ngày yêu online miễn phí cùng ' . $brandName . '. Tính số ngày bên nhau, năm tháng ngày, theo dõi 16 cột mốc 100 ngày, 1 năm, 1.000 ngày chuẩn lịch Gregorian không cần tải ứng dụng.',
                'inLanguage' => 'vi-VN',
                'isPartOf' => ['@id' => $siteUrl . '/#website'],
                'publisher' => ['@id' => $siteUrl . '/#organization'],
                'mainEntity' => ['@id' => $canonicalUrl . '#app'],
            ],
            [
                '@type' => 'WebApplication',
                '@id' => $canonicalUrl . '#app',
                'name' => 'Công cụ Đếm Ngày Yêu Online — ' . $brandName,
                'description' => 'Công cụ đếm ngày yêu trực tuyến miễn phí giúp tính tổng số ngày bên nhau, năm tháng ngày, số tuần, quy ước ngày 0 hoặc ngày 1 và tự động tính 16 cột mốc kỷ niệm theo lịch Việt Nam (Asia/Ho_Chi_Minh).',
                'url' => $canonicalUrl,
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'All',
                'browserRequirements' => 'Requires JavaScript',
                'inLanguage' => 'vi-VN',
                'isAccessibleForFree' => true,
                'publisher' => ['@id' => $siteUrl . '/#organization'],
                'featureList' => [
                    'Tính số ngày yêu theo lịch Gregorian (có tính năm nhuận)',
                    'Tùy chọn quy ước ngày bắt đầu là ngày 0 hoặc ngày 1',
                    'Hiển thị năm, tháng, ngày, tổng số tuần và đồng hồ giờ phút giây',
                    'Tính tự động 16 cột mốc kỷ niệm (mốc ngày cố định và mốc năm lịch)',
                    'Sao chép và chia sẻ kết quả dạng văn bản không gắn dữ liệu vào URL',
                    'Trang quản lý nhật ký ảnh, sổ ước nguyện và kết nối 2 email khi đăng nhập',
                ],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'VND',
                ],
            ],
            [
                '@type' => 'VideoObject',
                '@id' => $canonicalUrl . '#demo-video',
                'name' => 'Video Demo Công Cụ Đếm Ngày Yêu Online — ' . $brandName,
                'description' => 'Trải nghiệm trực quan 27 giây không gian Đếm Ngày Yêu Online miễn phí trên ' . $brandName . ': đếm số ngày bên nhau, nhật ký ảnh kỷ niệm, 16 cột mốc đếm ngược, sổ ước nguyện chung và cài ứng dụng gọn nhẹ trên điện thoại.',
                'thumbnailUrl' => [asset('assets/client/images/love-counter/demo-video-poster.webp')],
                'uploadDate' => '2026-12-21T00:00:00+07:00',
                'duration' => 'PT27S',
                'contentUrl' => asset('assets/client/videos/love-counter-demo.mp4'),
                'embedUrl' => $canonicalUrl . '#mlVideoDemoHeading',
                'inLanguage' => 'vi-VN',
                'publisher' => ['@id' => $siteUrl . '/#organization'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Công cụ miễn phí', 'item' => route('tools.hub')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => 'Đếm Ngày Yêu Online', 'item' => $canonicalUrl],
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(static fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => $item['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $item['a'],
                    ],
                ], $faqItems),
            ],
        ],
    ];
@endphp

@section('title', 'Đếm Ngày Yêu Online, Kết Nối Yêu Thương Miễn Phí')
@section('meta_description', 'Đếm ngày yêu online miễn phí cùng ' . $brandName . '. Tính số ngày bên nhau, theo dõi cột mốc 100 ngày, 1 năm, 1.000 ngày chuẩn năm nhuận. Không cần tải ứng dụng.')
@section('canonical', $canonicalUrl)
@section('og_title', 'Đếm Ngày Yêu Online Miễn Phí - Tính Ngày Yêu | ' . $brandName)
@section('og_description', 'Tính chính xác số ngày yêu nhau, năm tháng ngày và tự động lập bảng 16 cột mốc kỷ niệm ngay trên trình duyệt — không cần tải ứng dụng.')
@section('og_image', $ogImage)
@section('og_image_alt', 'Công cụ Đếm Ngày Yêu Online miễn phí trên ' . $brandName)

@section('custom_favicon')
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/client/images/love-counter/pwa/apple-touch-icon-180x180.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/client/images/love-counter/pwa/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('assets/client/images/love-counter/pwa/icon-192x192.png') }}">
    <meta name="theme-color" content="#5A0239">
@endsection

@push('meta')
    <link rel="manifest" href="{{ route('love_counter.manifest') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Đếm Ngày Yêu">
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/love-counter-landing.css') }}">
@endpush

@push('schema')
    <script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="mayhen_love_seo_page" id="mayhenLoveLandingRoot" data-today-vn="{{ $todayVn }}" @if ($hasCouple && ! empty($couple['start_date'])) data-couple-start-date="{{ $couple['start_date'] }}" @endif>

    {{-- ====================================================================
         SECTION 02 & 03: HERO — GÓC KỶ NIỆM RIÊNG NẾU ĐÃ CÓ CẶP ĐÔI / CÔNG CỤ TÍNH NGAY NẾU CHƯA
    ==================================================================== --}}
    <section class="mayhen_love_hero {{ $hasCouple ? 'mayhen_love_hero--paired' : '' }}" id="mayhenLoveToolSection" aria-labelledby="mlHeroH1">
        <div class="mayhen_love_hero_container">
            @if ($hasCouple)
                {{-- Giao diện cá nhân hóa cực đẹp & ý nghĩa dành riêng cho tài khoản đã có người yêu --}}
                <div class="mayhen_love_hero_grid mayhen_love_hero_grid--paired">
                    <div class="mayhen_love_hero_copy">
                        <span class="mayhen_love_kicker">
                            <span class="mayhen_love_kicker_dot" aria-hidden="true"></span>
                            KHÔNG GIAN YÊU THƯƠNG CỦA {{ mb_strtoupper($couple['partner_one']['name'] . ' & ' . $couple['partner_two']['name'], 'UTF-8') }}
                        </span>

                        <h1 class="mayhen_love_hero_h1" id="mlHeroH1">
                            {{ number_format((int) ($couple['days_together'] ?? 0), 0, ',', '.') }} ngày <em>bên nhau</em>
                        </h1>

                        <p class="mayhen_love_hero_lead">
                            Kể từ <strong>{{ $couple['start_date_display'] ?? '' }}</strong> — hai bạn đã cùng đi qua
                            <strong>{{ (int) ($couple['breakdown']['years'] ?? 0) }} năm, {{ (int) ($couple['breakdown']['months'] ?? 0) }} tháng, {{ (int) ($couple['breakdown']['days'] ?? 0) }} ngày</strong>.
                            @if (! empty($couple['love_note_content']))
                                “{{ $couple['love_note_content'] }}”
                            @else
                                Mọi bức ảnh kỷ niệm, sự kiện đếm ngược và sổ ước nguyện của hai bạn luôn sẵn sàng trong không gian riêng tư.
                            @endif
                        </p>

                        <div class="mayhen_love_paired_actions">
                            <a href="{{ route('love_counter.workspace') }}" class="mayhen_love_cta mayhen_love_cta--primary">
                                Mở không gian của hai đứa &rarr;
                            </a>
                            <button type="button" class="mayhen_love_cta mayhen_love_cta--pwa" data-love-pwa-install>
                                <img src="{{ asset('assets/client/images/love-counter/pwa/logo-app.webp') }}" alt="" width="20" height="20" aria-hidden="true">
                                <span>Cài ứng dụng về máy</span>
                            </button>
                            <span class="mayhen_love_pwa_installed_chip" data-love-pwa-installed-badge hidden>
                                Đã cài trên thiết bị này
                            </span>
                        </div>

                        <div class="mayhen_love_hero_metrics">
                            <div class="mayhen_love_hero_metric">
                                <strong>{{ number_format((int) ($coupleStats['trips_count'] ?? 0), 0, ',', '.') }} chuyến đi</strong>
                                <span>{{ number_format((int) ($coupleStats['dates_count'] ?? 0), 0, ',', '.') }} buổi hẹn hò đáng nhớ</span>
                            </div>
                            <div class="mayhen_love_hero_metric">
                                <strong>{{ number_format((int) ($coupleStats['photos_count'] ?? 0), 0, ',', '.') }} bức ảnh</strong>
                                <span>Lưu giữ trọn vẹn khoảnh khắc của hai bạn</span>
                            </div>
                            <div class="mayhen_love_hero_metric">
                                <strong>{{ $completedWishesCount }}/{{ $totalWishesCount }} ước nguyện</strong>
                                <span>{{ $nextCoupleEvent ? ('Sắp tới: ' . $nextCoupleEvent['title'] . ' (còn ' . $nextCoupleEvent['days_left'] . ' ngày)') : 'Đang cùng nhau viết tiếp hành trình' }}</span>
                            </div>
                        </div>

                        <nav class="mayhen_love_quick_nav" aria-label="Điều hướng nhanh trên trang">
                            <a href="#mlVideoDemoHeading">Video demo (27s)</a>
                            <a href="#mlShowcaseHeading">Trải nghiệm máy tính &amp; điện thoại</a>
                            <a href="#mlMilestonesHeading">16 cột mốc của hai bạn</a>
                            <a href="#mlPwaHeading">Cài ứng dụng</a>
                            <a href="#mlFaqHeading">Hỏi đáp (12)</a>
                        </nav>
                    </div>

                    {{-- Cột Phải: Khung Kỷ Niệm Đẹp Nhất Của Hai Người (Không còn form nhập/tạo mới) --}}
                    <div class="mayhen_love_couple_showcase" aria-label="Khoảnh khắc đẹp nhất của hai bạn">
                        <div class="mayhen_love_couple_banner">
                            <div class="mayhen_love_couple_avatars">
                                <span class="mayhen_love_couple_avatar">
                                    @if (! empty($couple['partner_one']['avatar']))
                                        <img src="{{ $couple['partner_one']['avatar'] }}" alt="{{ $couple['partner_one']['name'] }}" width="56" height="56">
                                    @else
                                        <span>{{ mb_substr((string) ($couple['partner_one']['name'] ?? 'A'), 0, 1, 'UTF-8') }}</span>
                                    @endif
                                </span>
                                <span class="mayhen_love_couple_heart" aria-hidden="true">&hearts;</span>
                                <span class="mayhen_love_couple_avatar">
                                    @if (! empty($couple['partner_two']['avatar']))
                                        <img src="{{ $couple['partner_two']['avatar'] }}" alt="{{ $couple['partner_two']['name'] }}" width="56" height="56">
                                    @else
                                        <span>{{ mb_substr((string) ($couple['partner_two']['name'] ?? 'E'), 0, 1, 'UTF-8') }}</span>
                                    @endif
                                </span>
                            </div>
                            <div class="mayhen_love_couple_names_wrap">
                                <strong>{{ $couple['partner_one']['name'] }} &amp; {{ $couple['partner_two']['name'] }}</strong>
                                <span>
                                    {{ ($couple['invite_status'] ?? '') === 'paired' ? 'Đã kết nối hai tài khoản' : 'Không gian riêng tư của bạn' }}
                                    &bull; Từ {{ $couple['start_date_display'] ?? '' }}
                                </span>
                            </div>
                        </div>

                        <figure class="mayhen_love_couple_photo_frame">
                            <img
                                src="{{ $coupleHighlightPhoto }}"
                                alt="Khoảnh khắc kỷ niệm của {{ $couple['partner_one']['name'] }} và {{ $couple['partner_two']['name'] }}"
                                width="560"
                                height="360"
                                decoding="async"
                            >
                            @if (! empty($couple['today_moment_caption']))
                                <figcaption>{{ $couple['today_moment_caption'] }}</figcaption>
                            @endif
                        </figure>

                        <div class="mayhen_love_couple_footer_bar">
                            @if ($nextCoupleEvent)
                                <div class="mayhen_love_couple_next_event">
                                    <span class="mayhen_love_couple_next_label">Đếm ngược gần nhất</span>
                                    <strong>{{ $nextCoupleEvent['title'] ?? '' }}</strong>
                                    <small>{{ $nextCoupleEvent['days_left_label'] ?? ('Còn ' . ($nextCoupleEvent['days_left'] ?? 0) . ' ngày') }}@if (! empty($nextCoupleEvent['event_date_display'])) &bull; {{ $nextCoupleEvent['event_date_display'] }}@endif</small>
                                </div>
                            @elseif (! empty($couple['love_note_author']))
                                <div class="mayhen_love_couple_next_event">
                                    <span class="mayhen_love_couple_next_label">Lời nhắn yêu thương</span>
                                    <strong>{{ $couple['love_note_author'] }}</strong>
                                </div>
                            @endif

                            <div class="mayhen_love_couple_quick_links">
                                <a href="{{ route('love_counter.workspace') }}#memories">Nhật ký</a>
                                <a href="{{ route('love_counter.workspace') }}#milestones">Sự kiện</a>
                                <a href="{{ route('love_counter.workspace') }}#wishes">Ước nguyện</a>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="mayhen_love_hero_grid">
                    {{-- Cột Trái: H1 + Direct Answer (GEO/AEO) + Tín hiệu tin cậy --}}
                    <div class="mayhen_love_hero_copy">
                        <span class="mayhen_love_kicker">
                            <span class="mayhen_love_kicker_dot" aria-hidden="true"></span>
                            {{ mb_strtoupper($brandName, 'UTF-8') }} &bull; CÔNG CỤ TÍNH NGÀY YÊU CHUẨN VIỆT NAM
                        </span>

                        <h1 class="mayhen_love_hero_h1" id="mlHeroH1">
                            Đếm Ngày Yêu Online <em>Miễn Phí</em>
                        </h1>

                        <p class="mayhen_love_hero_lead">
                            Đếm ngày yêu là cách tính khoảng thời gian từ ngày bắt đầu yêu nhau đến thời điểm hiện tại. Công cụ đếm ngày yêu online miễn phí của {{ $brandName }} giúp bạn tính số ngày bên nhau, xem chi tiết năm – tháng – ngày và xác định chính xác 16 cột mốc kỷ niệm ngay trên trình duyệt — hoặc cài thành ứng dụng nhỏ gọn lên điện thoại và máy tính.
                        </p>

                        <div class="mayhen_love_hero_metrics">
                            <div class="mayhen_love_hero_metric">
                                <strong>Không cần đăng nhập</strong>
                                <span>Tính thử trực tiếp trên trình duyệt, không gửi ngày lên máy chủ</span>
                            </div>
                            <div class="mayhen_love_hero_metric">
                                <strong>Chuẩn năm nhuận</strong>
                                <span>Tách bạch mốc số ngày cố định và mốc năm lịch (UTC+7)</span>
                            </div>
                            <div class="mayhen_love_hero_metric">
                                <strong>Cài app gọn nhẹ</strong>
                                <span>Mở toàn màn hình trên iPhone, Android và máy tính không quảng cáo</span>
                            </div>
                        </div>

                        <nav class="mayhen_love_quick_nav" aria-label="Điều hướng nhanh trên trang">
                            <a href="#mlVideoDemoHeading">Video demo (27s)</a>
                            <a href="#mlShowcaseHeading">Xem giao diện thực tế</a>
                            <a href="#mlFormulaHeading">Công thức tính</a>
                            <a href="#mlMilestonesHeading">Bảng 16 cột mốc</a>
                            <a href="#mlPwaHeading">Cài ứng dụng</a>
                            <a href="#mlFaqHeading">Hỏi đáp (12)</a>
                        </nav>
                    </div>

                    {{-- Cột Phải: Công cụ Đếm Ngày Yêu Tương Tác Đầy Đủ (Nằm ngay Above-the-Fold) --}}
                    <div class="mayhen_love_tool_panel" aria-label="Công cụ tính số ngày yêu nhau">
                    <div class="mayhen_love_tool_head">
                        <div>
                            <span class="mayhen_love_tool_kicker">CÔNG CỤ TÍNH NHANH · MÚI GIỜ VIỆT NAM (UTC+7)</span>
                            <h2 class="mayhen_love_tool_title">Chọn ngày bắt đầu yêu của hai bạn</h2>
                        </div>
                        <button type="button" class="mayhen_love_text_btn" id="mayhenLoveSampleBtn">
                            Thử ví dụ 14/02/2024
                        </button>
                    </div>

                    <div class="mayhen_love_tool_controls">
                        <div class="mayhen_love_field">
                            <label for="mayhenLoveCalcDate">Ngày bắt đầu yêu</label>
                            <input
                                type="date"
                                id="mayhenLoveCalcDate"
                                name="start_date"
                                min="1900-01-01"
                                max="{{ $todayVn }}"
                                autocomplete="off"
                                aria-describedby="mayhenLoveCalcHint mayhenLoveCalcError"
                            >
                            <span class="mayhen_love_field_hint" id="mayhenLoveCalcHint">Hỗ trợ mọi mốc từ 1900 đến hôm nay ({{ \Carbon\CarbonImmutable::parse($todayVn)->format('d/m/Y') }}).</span>
                        </div>

                        <div class="mayhen_love_mode_row" role="group" aria-label="Quy ước đếm ngày bắt đầu">
                            <span class="mayhen_love_mode_label">Quy ước ngày đầu:</span>
                            <div class="mayhen_love_segmented">
                                <button type="button" class="mayhen_love_seg_btn is-active" id="mlModeZeroBtn" data-count-mode="zero" aria-pressed="true">
                                    Ngày 0 <small>(đã trôi qua)</small>
                                </button>
                                <button type="button" class="mayhen_love_seg_btn" id="mlModeOneBtn" data-count-mode="one" aria-pressed="false">
                                    Ngày 1 <small>(ngày thứ nhất)</small>
                                </button>
                            </div>
                        </div>

                        <div class="mayhen_love_custom_row">
                            <div class="mayhen_love_field mayhen_love_field--inline">
                                <label for="mayhenLoveCustomMilestone">Kiểm tra mốc ngày tùy chỉnh (tùy chọn)</label>
                                <input
                                    type="number"
                                    id="mayhenLoveCustomMilestone"
                                    min="1"
                                    max="36500"
                                    inputmode="numeric"
                                    placeholder="Ví dụ: 100, 365, 999..."
                                >
                            </div>
                            <button type="button" class="mayhen_love_btn_reset" id="mayhenLoveResetBtn" disabled>
                                Đặt lại
                            </button>
                        </div>

                        <p class="mayhen_love_error_msg" id="mayhenLoveCalcError" role="alert" hidden></p>
                    </div>

                    {{-- Trạng thái trống ban đầu (KHÔNG hiển thị số demo gây hiểu nhầm) --}}
                    <div class="mayhen_love_empty_state" id="mayhenLoveEmptyState">
                        <p><strong>Chưa chọn ngày bắt đầu yêu.</strong> Chọn ngày ở ô phía trên để xem tổng số ngày, năm – tháng – ngày, số tuần và lịch 16 cột mốc kỷ niệm ngay lập tức.</p>
                    </div>

                    {{-- Kết quả tính toán thực tế (hiện ngay khi người dùng chọn ngày) --}}
                    <div class="mayhen_love_result_area" id="mayhenLoveResultArea" hidden>
                        <div class="mayhen_love_result_primary" aria-live="polite" aria-atomic="true">
                            <div class="mayhen_love_result_big">
                                <strong id="mayhenLoveCalcDays">0</strong>
                                <span id="mayhenLoveCalcDaysUnit">ngày đã trôi qua</span>
                            </div>
                            <p class="mayhen_love_result_breakdown" id="mayhenLoveCalcBreakdown">0 năm · 0 tháng · 0 ngày</p>
                        </div>

                        <div class="mayhen_love_result_grid">
                            <div class="mayhen_love_stat_cell">
                                <span class="mayhen_love_stat_label">Tổng số tuần</span>
                                <strong id="mayhenLoveCalcWeeks">0 tuần</strong>
                            </div>
                            <div class="mayhen_love_stat_cell">
                                <span class="mayhen_love_stat_label">Cột mốc sắp tới</span>
                                <strong id="mayhenLoveCalcNext">—</strong>
                                <small id="mayhenLoveCalcNextMeta"></small>
                            </div>
                            <div class="mayhen_love_stat_cell">
                                <span class="mayhen_love_stat_label">Giờ : Phút : Giây</span>
                                {{-- Không đặt aria-live để tránh screen reader đọc lặp lại mỗi giây --}}
                                <strong id="mayhenLoveLiveClock" aria-live="off">00:00:00</strong>
                                <small>Tính từ 00:00 giờ VN</small>
                            </div>
                        </div>

                        <div class="mayhen_love_custom_result" id="mayhenLoveCustomResult" hidden></div>

                        <div class="mayhen_love_result_actions">
                            <button type="button" class="mayhen_love_action_btn" id="mayhenLoveCopyBtn">
                                Sao chép kết quả
                            </button>
                            <button type="button" class="mayhen_love_action_btn" id="mayhenLoveShareBtn">
                                Chia sẻ văn bản
                            </button>
                            <a href="{{ $workspaceUrl }}" class="mayhen_love_action_btn mayhen_love_action_btn--primary" data-love-signup-cta="tool_result">
                                {{ $isAuthenticated ? 'Mở trang quản lý riêng' : 'Lưu vào trang riêng tư' }} &rarr;
                            </a>
                        </div>
                        <p class="mayhen_love_copy_feedback" id="mayhenLoveCopyFeedback" role="status" aria-live="polite"></p>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </section>

    <div class="mayhen_love_container">
        {{-- ====================================================================
             SECTION VIDEO DEMO FULL-HD 60FPS — ĐIỂM NHẤN TRUNG TÂM TRƯỚC SHOWCASE
        ==================================================================== --}}
        <section class="mayhen_love_section mayhen_love_video_section" aria-labelledby="mlVideoDemoHeading">
            <div class="mayhen_love_sec_head">
                <div>
                    <span class="mayhen_love_eyebrow">VIDEO DEMO TRỰC QUAN &bull; FULL HD 60FPS</span>
                    <h2 id="mlVideoDemoHeading">27 giây khám phá trọn vẹn không gian Đếm Ngày Yêu</h2>
                </div>
                <p class="mayhen_love_sec_lead">
                    Xem nhanh cách hai bạn đếm từng ngày bên nhau, lưu nhật ký ảnh kỷ niệm, đếm ngược sự kiện đặc biệt và viết sổ ước nguyện chung mượt mà trên cả máy tính lẫn điện thoại.
                </p>
            </div>

            <div class="mayhen_love_video_stage" id="mayhenLoveVideoStage">
                <div class="mayhen_love_video_frame">
                    <video
                        id="mayhenLoveDemoVideo"
                        class="mayhen_love_video_el"
                        poster="{{ $demoVideoPosterUrl }}"
                        preload="metadata"
                        playsinline
                        muted
                        loop
                        width="1920"
                        height="1080"
                        aria-label="Video demo công cụ Đếm Ngày Yêu Online trên {{ $brandName }}"
                    >
                        <source src="{{ $demoVideoUrl }}" type="video/mp4">
                    </video>

                    <button
                        type="button"
                        class="mayhen_love_video_center_play"
                        id="mayhenLoveVideoCenterBtn"
                        aria-label="Phát hoặc tạm dừng video demo"
                    >
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <polygon points="6 4 20 12 6 20 6 4"></polygon>
                        </svg>
                    </button>

                    <div class="mayhen_love_video_controls" role="group" aria-label="Điều khiển video demo">
                        <button type="button" class="mayhen_love_video_ctrl_btn" id="mayhenLoveVideoPlayBtn" aria-label="Tạm dừng hoặc phát video">
                            <svg class="is-ico-play" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>
                            <svg class="is-ico-pause" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4" width="4" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect></svg>
                            <span id="mayhenLoveVideoPlayLabel">Phát</span>
                        </button>

                        <button type="button" class="mayhen_love_video_ctrl_btn" id="mayhenLoveVideoMuteBtn" aria-label="Bật hoặc tắt âm thanh">
                            <svg class="is-ico-muted" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><line x1="23" y1="9" x2="17" y2="15"></line><line x1="17" y1="9" x2="23" y2="15"></line></svg>
                            <svg class="is-ico-sound" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon><path d="M15.54 8.46a5 5 0 0 1 0 7.07"></path><path d="M19.07 4.93a10 10 0 0 1 0 14.14"></path></svg>
                            <span id="mayhenLoveVideoMuteLabel">Bật tiếng</span>
                        </button>

                        <span class="mayhen_love_video_time" id="mayhenLoveVideoTime" aria-live="off">0:00 / 0:27</span>

                        <button type="button" class="mayhen_love_video_ctrl_btn mayhen_love_video_ctrl_btn--icon" id="mayhenLoveVideoFsBtn" aria-label="Xem toàn màn hình" title="Xem toàn màn hình">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="15 3 21 3 21 9"></polyline>
                                <polyline points="9 21 3 21 3 15"></polyline>
                                <line x1="21" y1="3" x2="14" y2="10"></line>
                                <line x1="3" y1="21" x2="10" y2="14"></line>
                            </svg>
                        </button>
                    </div>

                    <div class="mayhen_love_video_progress_track" aria-hidden="true">
                        <div class="mayhen_love_video_progress_fill" id="mayhenLoveVideoProgress"></div>
                    </div>
                </div>

                <div class="mayhen_love_video_highlights">
                    <div class="mayhen_love_video_hl_item">
                        <strong>01 &middot; Đếm ngày &amp; Ảnh Polaroid</strong>
                        <span>Hiển thị ngày bên nhau, lời nhắn mới và đồng hồ thời gian thực.</span>
                    </div>
                    <div class="mayhen_love_video_hl_item">
                        <strong>02 &middot; Nhật ký &amp; Thả tim</strong>
                        <span>Lưu giữ chuyến đi, buổi hẹn hò và trò chuyện riêng tư dưới từng ảnh.</span>
                    </div>
                    <div class="mayhen_love_video_hl_item">
                        <strong>03 &middot; 16 Cột mốc &amp; Đếm ngược</strong>
                        <span>Nhắc trọn vẹn 100 ngày, 1 năm, sinh nhật và ngày kỷ niệm sắp tới.</span>
                    </div>
                    <div class="mayhen_love_video_hl_item">
                        <strong>04 &middot; Sổ ước nguyện &amp; Cài App</strong>
                        <span>Đồng bộ 2 tài khoản, mở toàn màn hình trên iPhone và Android.</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- ====================================================================
             SECTION MỚI: TRẢI NGHIỆM THỰC TẾ 10 MÀN HÌNH (5 MÁY TÍNH + 5 ĐIỆN THOẠI)
        ==================================================================== --}}
        <section class="mayhen_love_section mayhen_love_showcase_section" aria-labelledby="mlShowcaseHeading">
            <div class="mayhen_love_sec_head">
                <div>
                    <span class="mayhen_love_eyebrow">TRẢI NGHIỆM THỰC TẾ TRÊN MỌI THIẾT BỊ</span>
                    <h2 id="mlShowcaseHeading">Bên trong không gian Đếm Ngày Yêu dành riêng cho hai người</h2>
                </div>
                <p class="mayhen_love_sec_lead">
                    Mọi khoảnh khắc của hai bạn đều đồng bộ mượt mà giữa máy tính và điện thoại. Chạm vào bất kỳ hình ảnh nào bên dưới để xem phóng to rõ nét từng chi tiết.
                </p>
            </div>

            {{-- 5 màn hình Máy tính bố cục tạp chí xen kẽ trái/phải --}}
            <div class="mayhen_love_desktop_story">
                @foreach ($showcaseScreens as $idx => $screen)
                    <article class="mayhen_love_story_row {{ $idx % 2 === 1 ? 'is-reversed' : '' }}">
                        <figure class="mayhen_love_story_media">
                            <button
                                type="button"
                                class="mayhen_love_zoom_trigger"
                                data-love-lightbox-src="{{ $screen['desktop_img'] }}"
                                data-love-lightbox-caption="{{ $screen['title'] }} (Giao diện máy tính)"
                                aria-label="Phóng to ảnh: {{ $screen['title'] }}"
                            >
                                <img
                                    src="{{ $screen['desktop_img'] }}"
                                    alt="{{ $screen['desktop_alt'] }}"
                                    width="1440"
                                    height="780"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <span class="mayhen_love_zoom_hint" aria-hidden="true">Xem ảnh lớn</span>
                            </button>
                        </figure>

                        <div class="mayhen_love_story_copy">
                            <span class="mayhen_love_story_num">{{ $screen['num'] }} &middot; {{ $screen['badge'] }}</span>
                            <h3>{{ $screen['title'] }}</h3>
                            <p>{{ $screen['desc'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- 5 màn hình Điện thoại theo đúng cùng thứ tự 1 → 5 --}}
            <div class="mayhen_love_mobile_showcase">
                <div class="mayhen_love_mobile_showcase_head">
                    <div>
                        <span class="mayhen_love_eyebrow">PHIÊN BẢN ĐIỆN THOẠI</span>
                        <h3>Gọn nhẹ trong lòng bàn tay, mở mượt như ứng dụng riêng</h3>
                    </div>
                    <p>Cả 5 không gian — từ màn hình đếm ngày, nhật ký kỷ niệm, lịch đếm ngược, sổ ước nguyện đến biểu đồ cảm xúc — đều được thiết kế riêng cho thao tác một tay trên iPhone và Android.</p>
                </div>

                <div class="mayhen_love_phone_strip">
                    @foreach ($showcaseScreens as $screen)
                        <figure class="mayhen_love_phone_item">
                            <button
                                type="button"
                                class="mayhen_love_phone_frame"
                                data-love-lightbox-src="{{ $screen['mobile_img'] }}"
                                data-love-lightbox-caption="{{ $screen['title'] }} (Giao diện điện thoại)"
                                aria-label="Phóng to giao diện điện thoại: {{ $screen['mobile_label'] }}"
                            >
                                <img
                                    src="{{ $screen['mobile_img'] }}"
                                    alt="{{ $screen['mobile_alt'] }}"
                                    width="300"
                                    height="649"
                                    decoding="async"
                                >
                            </button>
                            <figcaption>
                                <span class="mayhen_love_phone_num">{{ $screen['num'] }}</span>
                                <strong>{{ $screen['mobile_label'] }}</strong>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>

            {{-- Khối Cài Ứng Dụng Native (PWA) với Logo mayhen-love --}}
            <div class="mayhen_love_pwa_banner" id="mlPwaHeading">
                <div class="mayhen_love_pwa_banner_brand">
                    <img
                        src="{{ asset('assets/client/images/love-counter/pwa/logo-app.webp') }}"
                        alt="Logo ứng dụng Đếm Ngày Yêu Mây Hẹn"
                        width="76"
                        height="76"
                        class="mayhen_love_pwa_banner_logo"
                        loading="lazy"
                        decoding="async"
                    >
                    <div>
                        <span class="mayhen_love_eyebrow">ỨNG DỤNG CÀI TRỰC TIẾP LÊN MÁY</span>
                        <h3>Cài Đếm Ngày Yêu lên điện thoại và máy tính</h3>
                        <p>Chạm một lần từ màn hình chính để mở toàn màn hình, giữ biểu tượng riêng của Mây Hẹn, không chiếm bộ nhớ và không chứa quảng cáo.</p>
                    </div>
                </div>
                <div class="mayhen_love_pwa_banner_actions">
                    <button type="button" class="mayhen_love_cta mayhen_love_cta--pwa-solid" data-love-pwa-install>
                        Cài ứng dụng miễn phí
                    </button>
                    <span class="mayhen_love_pwa_installed_chip" data-love-pwa-installed-badge hidden>
                        Đã cài trên thiết bị này
                    </span>
                    <a href="{{ $workspaceUrl }}" class="mayhen_love_cta mayhen_love_cta--secondary" data-love-signup-cta="pwa_banner">
                        {{ $hasCouple ? 'Mở không gian của hai đứa' : ($isAuthenticated ? 'Mở trang Đếm Ngày Yêu' : 'Bắt đầu miễn phí') }} &rarr;
                    </a>
                </div>
            </div>
        </section>

        {{-- ====================================================================
             SECTION 04: CÔNG THỨC TÍNH NGÀY YÊU (DIRECT ANSWER + VÍ DỤ KIỂM CHỨNG)
        ==================================================================== --}}
        <section class="mayhen_love_section mayhen_love_section--hairline" aria-labelledby="mlFormulaHeading">
            <div class="mayhen_love_sec_head">
                <div>
                    <span class="mayhen_love_eyebrow">01 · THUẬT TOÁN LỊCH GREGORIAN</span>
                    <h2 id="mlFormulaHeading">Cách tính số ngày yêu nhau chính xác</h2>
                </div>
                <p class="mayhen_love_sec_lead">
                    <strong>Số ngày yêu = Ngày hiện tại &minus; Ngày bắt đầu yêu</strong> (theo ngày lịch thực tế tại múi giờ Việt Nam <code>Asia/Ho_Chi_Minh</code>, không ước lượng 1 tháng = 30 ngày hay 1 năm = 365 ngày).
                </p>
            </div>

            <div class="mayhen_love_formula_grid">
                <article class="mayhen_love_formula_col">
                    <h3>Phân biệt quy ước Ngày 0 và Ngày 1</h3>
                    <ul class="mayhen_love_clean_list">
                        <li><strong>Quy ước Ngày 0 (Số ngày đã trôi qua):</strong> Ngày bắt đầu yêu được tính là <code>0</code>. Sau trọn 24 giờ sang ngày kế tiếp là <code>1 ngày</code>. Phù hợp với phép trừ lịch tiêu chuẩn.</li>
                        <li><strong>Quy ước Ngày 1 (Ngày thứ bao nhiêu):</strong> Ngày bắt đầu yêu được tính là <code>ngày thứ 1</code> (tức <code>Số ngày đã trôi qua + 1</code>). Phổ biến khi cặp đôi muốn biết hôm nay là ngày thứ mấy bên nhau.</li>
                        <li><strong>Giờ, phút, giây khi chỉ nhập ngày:</strong> Vì bạn chỉ cung cấp ngày (không có giờ tỏ tình thực tế), đồng hồ quy ước mốc khởi đầu lúc <code>00:00:00</code> theo giờ Việt Nam để hiển thị thời gian trôi qua trong ngày hiện tại.</li>
                    </ul>
                </article>

                <article class="mayhen_love_formula_col">
                    <h3>Năm nhuận, ngày 29/02 &amp; sự khác nhau giữa 365 ngày với 1 năm</h3>
                    <ul class="mayhen_love_clean_list">
                        <li><strong>365 ngày không luôn bằng 1 năm lịch:</strong> Nếu khoảng thời gian yêu đi qua ngày 29/02 của năm nhuận (như 2024 hoặc 2028), 1 năm lịch trọn vẹn có <strong>366 ngày</strong>.</li>
                        <li><strong>Quy ước ngày 29/02:</strong> Khi ngày bắt đầu yêu là 29/02, cột mốc kỷ niệm theo năm lịch trong các năm không nhuận được tính nhất quán vào ngày <strong>28/02</strong>.</li>
                        <li><strong>Ví dụ kiểm chứng cố định:</strong> Với ngày bắt đầu <strong>14/02/2024</strong> đến ngày <strong>14/02/2025</strong>, kết quả là đúng <strong>1 năm lịch</strong> nhưng tổng số ngày đã trôi qua là <strong>366 ngày</strong> (do tháng 2/2024 có 29 ngày). Mốc <strong>100 ngày</strong> từ 14/02/2024 rơi vào <strong>24/05/2024</strong> (Ngày 0) hoặc <strong>23/05/2024</strong> (Ngày 1).</li>
                    </ul>
                </article>
            </div>
        </section>

        {{-- ====================================================================
             SECTION 05: BẢNG 16 CỘT MỐC KỶ NIỆM NGÀY YÊU (ĐỘNG THEO NGÀY NGƯỜI DÙNG CHỌN)
        ==================================================================== --}}
        <section class="mayhen_love_section mayhen_love_section--hairline" aria-labelledby="mlMilestonesHeading">
            <div class="mayhen_love_sec_head mayhen_love_sec_head--row">
                <div>
                    <span class="mayhen_love_eyebrow">02 · TRA CỨU 16 CỘT MỐC TỰ ĐỘNG</span>
                    <h2 id="mlMilestonesHeading">Các cột mốc kỷ niệm ngày yêu</h2>
                    <p class="mayhen_love_sec_lead">
                        Phân biệt rõ <strong>mốc theo số ngày cố định</strong> (30, 50, 100, ..., 2.000 ngày) và <strong>mốc theo năm lịch</strong> (1, 2, 3, 5, 10 năm). Chọn ngày ở công cụ phía trên để xem chính xác ngày đạt từng mốc và trạng thái hiện tại.
                    </p>
                </div>
                <div class="mayhen_love_filter_tabs" role="group" aria-label="Lọc loại cột mốc kỷ niệm">
                    <button type="button" class="mayhen_love_filter_btn is-active" data-milestone-filter="all" aria-pressed="true">Tất cả (16)</button>
                    <button type="button" class="mayhen_love_filter_btn" data-milestone-filter="fixed_days" aria-pressed="false">Mốc số ngày (11)</button>
                    <button type="button" class="mayhen_love_filter_btn" data-milestone-filter="calendar_years" aria-pressed="false">Mốc năm lịch (5)</button>
                </div>
            </div>

            <div class="mayhen_love_table_scroll">
                <table class="mayhen_love_guide_table" id="mayhenLoveMilestonesTable">
                    <thead>
                        <tr>
                            <th>Cột mốc</th>
                            <th>Loại mốc</th>
                            <th>Ý nghĩa</th>
                            <th>Ngày đạt mốc</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($milestonesList as $m)
                            <tr data-milestone-key="{{ $m['key'] }}" data-milestone-type="{{ $m['type'] }}" data-milestone-value="{{ $m['value'] }}">
                                <td><strong>{{ $m['label'] }}</strong></td>
                                <td>
                                    <span class="mayhen_love_type_tag {{ $m['type'] === 'calendar_years' ? 'is-year' : '' }}">
                                        {{ $m['type'] === 'calendar_years' ? 'Theo năm lịch' : 'Số ngày cố định' }}
                                    </span>
                                </td>
                                <td>{{ $m['meaning'] }}</td>
                                <td class="mayhen_love_col_date" data-milestone-date>Chọn ngày để xem</td>
                                <td class="mayhen_love_col_status" data-milestone-status>
                                    <span class="mayhen_love_status_pill is-idle">Chờ chọn ngày</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- ====================================================================
             SECTION 06: HƯỚNG DẪN SỬ DỤNG 3 BƯỚC (TÁCH RÕ DÙNG NGAY VS ĐĂNG NHẬP)
        ==================================================================== --}}
        <section class="mayhen_love_section mayhen_love_section--hairline" aria-labelledby="mlStepsHeading">
            <div class="mayhen_love_sec_head">
                <div>
                    <span class="mayhen_love_eyebrow">03 · HƯỚNG DẪN NHANH</span>
                    <h2 id="mlStepsHeading">Cách sử dụng công cụ đếm ngày yêu {{ $brandName }}</h2>
                </div>
                <p class="mayhen_love_sec_lead">
                    Mọi thao tác tính ngày yêu và tra cứu 16 cột mốc đều chạy miễn phí không cần tài khoản; chỉ cần đăng nhập khi bạn muốn lưu trữ lâu dài hoặc kết nối cùng người thương.
                </p>
            </div>

            <ol class="mayhen_love_steps_strip">
                <li>
                    <span class="mayhen_love_step_num">01</span>
                    <h3>Chọn ngày bắt đầu yêu</h3>
                    <p>Chọn ngày hai bạn bắt đầu bên nhau trong ô lịch ở đầu trang và chọn quy ước <strong>Ngày 0</strong> hoặc <strong>Ngày 1</strong> theo thói quen của hai bạn.</p>
                    <span class="mayhen_love_step_note">Không cần đăng nhập</span>
                </li>
                <li>
                    <span class="mayhen_love_step_num">02</span>
                    <h3>Xem số ngày &amp; bảng 16 cột mốc</h3>
                    <p>Kết quả tổng số ngày, năm – tháng – ngày, số tuần và lịch 16 cột mốc kỷ niệm hiện ngay lập tức. Bạn có thể sao chép hoặc chia sẻ kết quả dạng văn bản.</p>
                    <span class="mayhen_love_step_note">Miễn phí trên mọi thiết bị</span>
                </li>
                <li>
                    <span class="mayhen_love_step_num">03</span>
                    <h3>Lưu kết quả &amp; mở trang riêng tư (tùy chọn)</h3>
                    <p>Nếu muốn lưu ảnh kỷ niệm, sổ ước nguyện, lời nhắn và dùng chung 2 email, đăng nhập tài khoản {{ $brandName }} để mở không gian quản lý riêng.</p>
                    <span class="mayhen_love_step_note">Chỉ khi bạn muốn lưu trữ</span>
                </li>
            </ol>
        </section>

        {{-- ====================================================================
             SECTION 07: TÍNH NĂNG THỰC TẾ ĐÃ XÁC MINH TRONG SOURCE CODE
        ==================================================================== --}}
        <section class="mayhen_love_section mayhen_love_section--hairline" aria-labelledby="mlFeaturesHeading">
            <div class="mayhen_love_sec_head">
                <div>
                    <span class="mayhen_love_eyebrow">04 · KHÔNG GIAN QUẢN LÝ RIÊNG TƯ</span>
                    <h2 id="mlFeaturesHeading">Không chỉ là công cụ đếm ngày yêu</h2>
                </div>
                <p class="mayhen_love_sec_lead">
                    Khi đăng nhập vào trang quản lý <code>/dem-ngay-yeu/nhat-ky</code>, hai bạn có thêm đầy đủ công cụ lưu giữ hành trình tình yêu trong cùng một tài khoản {{ $brandName }}.
                </p>
            </div>

            <div class="mayhen_love_feature_index">
                <article class="mayhen_love_feature_row">
                    <span class="mayhen_love_feature_num">01</span>
                    <div>
                        <h3>Kết nối riêng tư tối đa 2 email</h3>
                        <p>Gửi lời mời qua email hoặc sao chép liên kết Zalo cho nửa kia. Sau khi xác nhận, chỉ hai địa chỉ email đã kết nối mới truy cập được không gian chung.</p>
                    </div>
                </article>
                <article class="mayhen_love_feature_row">
                    <span class="mayhen_love_feature_num">02</span>
                    <div>
                        <h3>Nhật ký ảnh kỷ niệm &amp; Khoảnh khắc hôm nay</h3>
                        <p>Tải ảnh chụp từ điện thoại vào khung Polaroid, phân loại theo Chuyến đi, Hẹn hò, Cột mốc kèm thẻ gợi nhớ, thả tim và bình luận riêng giữa hai người.</p>
                    </div>
                </article>
                <article class="mayhen_love_feature_row">
                    <span class="mayhen_love_feature_num">03</span>
                    <div>
                        <h3>Sổ ước nguyện chung (Bucket List)</h3>
                        <p>Ghi lại các dự định muốn làm cùng nhau, đánh dấu hoàn thành theo thanh tiến độ phần trăm và đính kèm ảnh chứng nhận từng kỷ niệm.</p>
                    </div>
                </article>
                <article class="mayhen_love_feature_row">
                    <span class="mayhen_love_feature_num">04</span>
                    <div>
                        <h3>Lời nhắn, Biểu đồ tâm trạng &amp; Đếm ngược</h3>
                        <p>Gửi lời nhắn ấm áp, ghi cảm xúc hằng ngày để vẽ biểu đồ gắn kết 7 ngày, tạo đếm ngược sinh nhật và chọn 1 trong 3 bảng màu dịu mắt.</p>
                    </div>
                </article>
            </div>
        </section>

        {{-- ====================================================================
             SECTION 08: BẢNG SO SÁNH KHÁCH QUAN WEB VS APP DI ĐỘNG
        ==================================================================== --}}
        <section class="mayhen_love_section mayhen_love_section--hairline" aria-labelledby="mlCompareHeading">
            <div class="mayhen_love_sec_head">
                <div>
                    <span class="mayhen_love_eyebrow">05 · SO SÁNH KHÁCH QUAN</span>
                    <h2 id="mlCompareHeading">Nên sử dụng web đếm ngày yêu hay ứng dụng di động?</h2>
                </div>
                <p class="mayhen_love_sec_lead">
                    Mỗi hình thức có ưu điểm riêng tùy vào thói quen sử dụng của hai bạn. Bảng dưới đây tổng hợp các điểm khác biệt thực tế để bạn dễ lựa chọn.
                </p>
            </div>

            <div class="mayhen_love_table_scroll">
                <table class="mayhen_love_guide_table">
                    <thead>
                        <tr>
                            <th>Tiêu chí</th>
                            <th>Web đếm ngày yêu (như {{ $brandName }})</th>
                            <th>Ứng dụng di động (như Been Love Memory, Inlove...)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Cách sử dụng</strong></td>
                            <td>Mở trực tiếp bằng trình duyệt web trên điện thoại hoặc máy tính.</td>
                            <td>Tải và mở trực tiếp từ màn hình chính điện thoại iOS/Android.</td>
                        </tr>
                        <tr>
                            <td><strong>Yêu cầu cài đặt</strong></td>
                            <td>Không cần cài đặt, không chiếm dung lượng lưu trữ máy.</td>
                            <td>Cần tải từ App Store hoặc Google Play và cập nhật định kỳ.</td>
                        </tr>
                        <tr>
                            <td><strong>Truy cập nhiều thiết bị</strong></td>
                            <td>Dễ mở trên cả điện thoại, máy tính bảng và laptop qua cùng một địa chỉ web.</td>
                            <td>Thường tối ưu cho điện thoại; một số ứng dụng hỗ trợ đồng bộ tài khoản đám mây.</td>
                        </tr>
                        <tr>
                            <td><strong>Chi phí</strong></td>
                            <td>Miễn phí cho công cụ tính ngày và trang quản lý cơ bản của {{ $brandName }}.</td>
                            <td>Đa phần miễn phí kèm quảng cáo hoặc gói trả phí mở rộng giao diện/sao lưu.</td>
                        </tr>
                        <tr>
                            <td><strong>Khả năng lưu dữ liệu</strong></td>
                            <td>Tính thử không lưu lên máy chủ; khi đăng nhập thì lưu đồng bộ theo tài khoản 2 email.</td>
                            <td>Lưu cục bộ trên máy hoặc đồng bộ iCloud/Google Drive tùy ứng dụng.</td>
                        </tr>
                        <tr>
                            <td><strong>Sử dụng ngoại tuyến</strong></td>
                            <td>Cần kết nối mạng để tải trang; sau khi tải có thể tính ngày ngay trên trình duyệt.</td>
                            <td>Hoạt động tốt ngay cả khi không có kết nối Internet.</td>
                        </tr>
                        <tr>
                            <td><strong>Tính năng đi kèm</strong></td>
                            <td>Bảng 16 cột mốc động, nhật ký ảnh, sổ ước nguyện, biểu đồ tâm trạng và liên kết tiện ích cưới hỏi.</td>
                            <td>Thường mạnh về widget màn hình khóa/màn hình chính và thông báo đẩy hằng ngày.</td>
                        </tr>
                        <tr>
                            <td><strong>Quyền riêng tư</strong></td>
                            <td>Không yêu cầu quyền truy cập danh bạ hay vị trí; chỉ cần đăng nhập khi muốn lưu dữ liệu.</td>
                            <td>Phụ thuộc chính sách quyền truy cập và quảng cáo của từng nhà phát hành ứng dụng.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        {{-- ====================================================================
             SECTION 09: QUYỀN RIÊNG TƯ & BẢO MẬT TRUNG THỰC
        ==================================================================== --}}
        <section class="mayhen_love_section mayhen_love_section--hairline" aria-labelledby="mlPrivacyHeading">
            <div class="mayhen_love_sec_head">
                <div>
                    <span class="mayhen_love_eyebrow">06 · MINH BẠCH DỮ LIỆU</span>
                    <h2 id="mlPrivacyHeading">Quyền riêng tư khi sử dụng công cụ đếm ngày yêu</h2>
                </div>
                <p class="mayhen_love_sec_lead">
                    {{ $brandName }} thiết kế tách biệt rõ giữa công cụ tính thử công khai và không gian nhật ký cá nhân để hạn chế tối đa việc thu thập dữ liệu không cần thiết.
                </p>
            </div>

            <div class="mayhen_love_privacy_grid">
                <div class="mayhen_love_privacy_item">
                    <h3>Khi tính thử trên trang này</h3>
                    <p>Ngày bắt đầu yêu bạn chọn được tính toán trực tiếp trên trình duyệt, <strong>không gửi về máy chủ</strong> và <strong>không gắn vào đường dẫn URL chia sẻ</strong>. Khi bạn bấm Đặt lại hoặc đóng trang, thông tin không lưu lại trên máy chủ.</p>
                </div>
                <div class="mayhen_love_privacy_item">
                    <h3>Khi đăng nhập trang quản lý riêng</h3>
                    <p>Trang <code>/dem-ngay-yeu/nhat-ky</code> yêu cầu xác thực tài khoản và kiểm tra quyền sở hữu trên máy chủ. Mỗi cặp đôi chỉ kết nối tối đa 2 địa chỉ email; toàn bộ trang quản lý đều gắn thẻ <code>noindex, nofollow</code> và chặn trong <code>robots.txt</code>.</p>
                </div>
                <div class="mayhen_love_privacy_item">
                    <h3>Quyền kiểm soát &amp; chính sách</h3>
                    <p>Bạn có thể chỉnh sửa thông tin, tắt từng loại email nhắc nhở trong mục Cài đặt hoặc xóa kỷ niệm bất cứ lúc nào. Xem chi tiết tại <a href="{{ route('privacy') }}">Chính sách bảo mật</a> và <a href="{{ route('terms') }}">Điều khoản sử dụng</a>.</p>
                </div>
            </div>
        </section>

        {{-- ====================================================================
             SECTION 10: 12 CÂU HỎI THƯỜNG GẶP (2 CỘT STICKY TẠP CHÍ — KHỚP 100% SCHEMA)
        ==================================================================== --}}
        <section class="mayhen_love_section mayhen_love_section--hairline" aria-labelledby="mlFaqHeading">
            <div class="mayhen_love_faq_layout">
                <div class="mayhen_love_faq_aside">
                    <span class="mayhen_love_eyebrow">07 · GIẢI ĐÁP TRỰC TIẾP</span>
                    <h2 id="mlFaqHeading">Câu hỏi thường gặp về đếm ngày yêu</h2>
                    <p class="mayhen_love_sec_lead">
                        Giải đáp ngắn gọn các thắc mắc phổ biến về công thức tính ngày, quy ước ngày 0/ngày 1, năm nhuận và cách lưu trữ dữ liệu cặp đôi.
                    </p>
                </div>

                <div class="mayhen_love_faq_list" id="mayhenLoveFaqList">
                    @foreach ($faqItems as $idx => $faq)
                        <details class="mayhen_love_faq_item" data-faq-index="{{ $idx + 1 }}" @if ($idx === 0) open @endif>
                            <summary class="mayhen_love_faq_q">
                                <span class="mayhen_love_faq_num">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="mayhen_love_faq_text">{{ $faq['q'] }}</span>
                            </summary>
                            <p class="mayhen_love_faq_a">{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ====================================================================
             SECTION 11 & 12: LIÊN KẾT NỘI BỘ XÁC MINH + FINAL CTA NHẸ NHÀNG
        ==================================================================== --}}
        <section class="mayhen_love_section mayhen_love_section--hairline" aria-labelledby="mlRelatedHeading">
            <div class="mayhen_love_sec_head">
                <div>
                    <span class="mayhen_love_eyebrow">08 · HỆ SINH THÁI TIỆN ÍCH</span>
                    <h2 id="mlRelatedHeading">Khám phá các công cụ hữu ích khác</h2>
                </div>
                <p class="mayhen_love_sec_lead">
                    Các công cụ miễn phí khác trên {{ $brandName }} hỗ trợ tra cứu lịch âm dương, chuẩn bị ngày cưới và tạo thiệp online.
                </p>
            </div>

            <div class="mayhen_love_related_directory">
                <a href="{{ route('calendar.converter') }}" class="mayhen_love_dir_link">
                    <span><strong>Đổi Ngày Âm Dương</strong><small>Quy đổi ngày kỷ niệm giữa Dương lịch và Âm lịch (1900–2100)</small></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="{{ route('calendar.index') }}" class="mayhen_love_dir_link">
                    <span><strong>Lịch Âm &amp; Lịch Vạn Niên</strong><small>Xem ngày Hoàng Đạo, Giờ Hoàng Đạo và 24 Tiết Khí UTC+7</small></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="{{ route('wedding.dates.index') }}" class="mayhen_love_dir_link">
                    <span><strong>Xem Ngày Cưới Đẹp</strong><small>So sánh 2–5 ngày lành và lập lịch cưới theo âm lịch</small></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_love_dir_link">
                    <span><strong>Xem Tuổi Vợ Chồng</strong><small>Đối chiếu 6 lớp cổ học minh bạch cho các cặp đôi</small></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="{{ route('templates.index') }}" class="mayhen_love_dir_link">
                    <span><strong>Thiệp Cưới Online</strong><small>Kho mẫu thiệp Quiet Luxury kèm bản đồ, RSVP và VietQR</small></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="{{ route('tools.hub') }}" class="mayhen_love_dir_link">
                    <span><strong>Tất Cả 13+ Công Cụ Miễn Phí</strong><small>Khám phá trọn bộ tiện ích văn hóa và cưới hỏi trên {{ $brandName }}</small></span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div class="mayhen_love_bottom_cta">
                <div>
                    <span class="mayhen_love_eyebrow">SẴN SÀNG GHI DẤU KỶ NIỆM</span>
                    <h3>Lưu giữ từng cột mốc yêu thương của riêng hai bạn</h3>
                    <p>
                        @if ($hasCouple)
                            Mở ngay không gian riêng của {{ $couple['partner_one']['name'] }} &amp; {{ $couple['partner_two']['name'] }} hoặc cài biểu tượng Đếm Ngày Yêu lên màn hình chính để xem mỗi ngày.
                        @else
                            Tính thử ngay trên trang này, cài ứng dụng lên màn hình chính hoặc mở không gian riêng tư miễn phí để lưu ảnh kỷ niệm và kết nối 2 email.
                        @endif
                    </p>
                </div>
                <div class="mayhen_love_bottom_actions">
                    @if ($hasCouple)
                        <button type="button" class="mayhen_love_cta mayhen_love_cta--pwa-solid" data-love-pwa-install>
                            Cài ứng dụng về máy
                        </button>
                    @else
                        <a href="#mayhenLoveToolSection" class="mayhen_love_cta mayhen_love_cta--secondary">Tính ngày yêu ngay</a>
                    @endif
                    <a href="{{ $workspaceUrl }}" class="mayhen_love_cta mayhen_love_cta--primary" data-love-signup-cta="final_cta">
                        {{ $hasCouple ? 'Mở không gian của hai đứa' : ($isAuthenticated ? 'Mở trang Đếm Ngày Yêu' : 'Lưu lại kỷ niệm miễn phí') }} &rarr;
                    </a>
                </div>
            </div>
        </section>
    </div>

    {{-- Hộp thoại phóng to ảnh thực tế (Lightbox) --}}
    <div class="mayhen_love_seo_lightbox" id="mayhenLoveSeoLightbox" role="dialog" aria-modal="true" aria-label="Xem ảnh lớn" hidden>
        <button type="button" class="mayhen_love_seo_lightbox_close" data-love-lightbox-close aria-label="Đóng ảnh phóng to">&times;</button>
        <figure class="mayhen_love_seo_lightbox_figure">
            <img id="mayhenLoveSeoLightboxImg" alt="Ảnh phóng to giao diện Đếm Ngày Yêu">
            <figcaption id="mayhenLoveSeoLightboxCaption"></figcaption>
        </figure>
    </div>

    @include('client.pages.love-counter.partials.pwa-install-modal')
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/love-counter-landing.js') }}"></script>
    <script type="module" src="{{ asset_v('assets/client/js/pages/love-counter-pwa.js') }}"></script>
@endpush

@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $siteUrl = rtrim(route('home'), '/');
    $canonicalUrl = route('love_counter.index');
    $workspaceUrl = $isAuthenticated
        ? route('love_counter.workspace')
        : route('login', ['redirect' => route('love_counter.workspace', [], false)]);
    $ogImage = asset('assets/client/images/love-counter/couple-hero.webp');
    $todayVn = \Carbon\CarbonImmutable::now(\App\Services\LoveDateCalculatorService::DEFAULT_TIMEZONE)->format('Y-m-d');
    $milestonesList = \App\Services\LoveDateCalculatorService::MILESTONES;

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

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/love-counter-landing.css') }}">
@endpush

@push('schema')
    <script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="mayhen_love_seo_page" id="mayhenLoveLandingRoot" data-today-vn="{{ $todayVn }}">

    {{-- ====================================================================
         SECTION 02 & 03: TOOL-FIRST HERO + CÔNG CỤ ĐẾM NGÀY YÊU NGAY MÀN HÌNH ĐẦU
    ==================================================================== --}}
    <section class="mayhen_love_hero" id="mayhenLoveToolSection" aria-labelledby="mlHeroH1">
        <div class="mayhen_love_hero_container">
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
                        Đếm ngày yêu là cách tính khoảng thời gian từ ngày bắt đầu yêu nhau đến thời điểm hiện tại. Công cụ đếm ngày yêu online miễn phí của {{ $brandName }} giúp bạn tính số ngày bên nhau, xem chi tiết năm – tháng – ngày và xác định chính xác 16 cột mốc kỷ niệm ngay trên trình duyệt mà không cần tải ứng dụng.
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
                            <strong>Lưu riêng 2 email</strong>
                            <span>Tùy chọn mở nhật ký ảnh &amp; sổ ước nguyện khi có nhu cầu</span>
                        </div>
                    </div>

                    <nav class="mayhen_love_quick_nav" aria-label="Điều hướng nhanh trên trang">
                        <a href="#mlFormulaHeading">Công thức tính</a>
                        <a href="#mlMilestonesHeading">Bảng 16 cột mốc</a>
                        <a href="#mlFeaturesHeading">Tính năng quản lý</a>
                        <a href="#mlCompareHeading">Web vs App</a>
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
        </div>
    </section>

    <div class="mayhen_love_container">
        {{-- ====================================================================
             SECTION 04: CÔNG THỨC TÍNH NGÀY YÊU (DIRECT ANSWER + VÍ DỤ KIỂM CHỨNG)
        ==================================================================== --}}
        <section class="mayhen_love_section" aria-labelledby="mlFormulaHeading">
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

            <div class="mayhen_love_gallery_strip">
                <figure class="mayhen_love_gallery_item">
                    <img src="{{ asset('assets/client/images/love-counter/couple-hero.webp') }}" width="420" height="280" loading="lazy" decoding="async" alt="Minh họa khoảnh khắc cặp đôi trên nhật ký đếm ngày yêu">
                    <figcaption>Khung đếm ngày &amp; ảnh kỷ niệm</figcaption>
                </figure>
                <figure class="mayhen_love_gallery_item">
                    <img src="{{ asset('assets/client/images/love-counter/memory-dalat.webp') }}" width="420" height="280" loading="lazy" decoding="async" alt="Minh họa lưu giữ nhật ký chuyến đi du lịch của cặp đôi">
                    <figcaption>Nhật ký theo từng chuyến đi</figcaption>
                </figure>
                <figure class="mayhen_love_gallery_item">
                    <img src="{{ asset('assets/client/images/love-counter/memory-phuquoc.webp') }}" width="420" height="280" loading="lazy" decoding="async" alt="Minh họa ảnh kỷ niệm hoàn thành điều ước trong sổ ước nguyện">
                    <figcaption>Ảnh chứng nhận sổ ước nguyện</figcaption>
                </figure>
                <figure class="mayhen_love_gallery_item">
                    <img src="{{ asset('assets/client/images/love-counter/memory-dinner.webp') }}" width="420" height="280" loading="lazy" decoding="async" alt="Minh họa kỷ niệm cột mốc ngày yêu lãng mạn">
                    <figcaption>Cột mốc &amp; đếm ngược đặc biệt</figcaption>
                </figure>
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
                    <p>Tính thử ngay trên trang này hoặc mở trang quản lý riêng tư miễn phí để lưu ảnh kỷ niệm, sổ ước nguyện và kết nối 2 email.</p>
                </div>
                <div class="mayhen_love_bottom_actions">
                    <a href="#mayhenLoveToolSection" class="mayhen_love_cta mayhen_love_cta--secondary">Tính ngày yêu ngay</a>
                    <a href="{{ $workspaceUrl }}" class="mayhen_love_cta mayhen_love_cta--primary" data-love-signup-cta="final_cta">
                        {{ $isAuthenticated ? 'Mở trang Đếm Ngày Yêu' : 'Lưu lại kỷ niệm miễn phí' }} &rarr;
                    </a>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/love-counter-landing.js') }}"></script>
@endpush

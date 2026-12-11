@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $canonicalUrl = route('love_counter.index');
    $workspaceUrl = $isAuthenticated
        ? route('love_counter.workspace')
        : route('login', ['redirect' => route('love_counter.workspace', [], false)]);
    $ogImage = asset('assets/client/images/love-counter/couple-hero.webp');

    $faqItems = [
        [
            'q' => 'Đếm Ngày Yêu Online trên ' . $brandName . ' có mất phí không?',
            'a' => 'Hoàn toàn miễn phí. Bạn có thể tính nhanh số ngày yêu ngay trên trang này hoặc đăng nhập miễn phí để mở trang quản lý Đếm Ngày Yêu riêng tư, lưu nhật ký ảnh kỷ niệm, đếm ngược sinh nhật, lập sổ ước nguyện và kết nối cùng người thương qua email.',
        ],
        [
            'q' => 'Một cặp đôi kết nối được tối đa bao nhiêu email?',
            'a' => 'Mỗi trang quản lý Đếm Ngày Yêu chỉ gắn kết duy nhất 2 địa chỉ email của hai bạn. Khi hai người đã kết nối với nhau, không ai thứ ba có thể tham gia và email của hai bạn cũng không thể kết nối trùng với người khác để bảo vệ sự riêng tư tuyệt đối.',
        ],
        [
            'q' => 'Khi đổi ngày bắt đầu yêu, các cột mốc 100 ngày, 1 năm hay 1.000 ngày có tự tính lại không?',
            'a' => 'Có. Ngay khi bạn nhập hoặc chỉnh sửa ngày bắt đầu yêu, toàn bộ số ngày bên nhau, số năm – tháng – ngày và dòng thời gian các cột mốc 100 ngày, 200 ngày, 1 năm, 500 ngày, 2 năm, 1.000 ngày, 3 năm... sẽ tự động tính lại chính xác.',
        ],
        [
            'q' => 'Người yêu chưa có tài khoản thì có gửi lời mời qua email được không?',
            'a' => 'Được. Bạn chỉ cần nhập đúng email của người thương rồi gửi lời mời hoặc sao chép đường link gửi qua Zalo. Khi người thương đăng ký và đăng nhập bằng đúng email đó rồi bấm vào đường link, hai bạn sẽ tự động dùng chung một trang Đếm Ngày Yêu.',
        ],
        [
            'q' => 'Những kỷ niệm, ảnh chụp và lời nhắn của hai đứa có bị người lạ thấy trên Google không?',
            'a' => 'Không. Trang quản lý Đếm Ngày Yêu của hai bạn hoàn toàn riêng tư, bắt buộc đăng nhập đúng 2 email đã kết nối mới xem được và luôn gắn thẻ chặn công cụ tìm kiếm để ảnh cá nhân không bao giờ bị lộ.',
        ],
        [
            'q' => 'Có dùng mượt trên điện thoại iPhone và Android không cần tải app không?',
            'a' => 'Có. Cả trang tính ngày yêu lẫn trang quản lý kỷ niệm đều thiết kế gọn nhẹ cho điện thoại iOS, Android và máy tính, mở trực tiếp trên trình duyệt mà không cần cài đặt nặng máy.',
        ],
    ];

    $milestonesGuide = [
        ['days' => '100 ngày', 'meaning' => 'Trăm ngày đầu ngọt ngào', 'idea' => 'Cột mốc tình yêu đầu tiên đánh dấu sự gắn bó sau giai đoạn tìm hiểu. Phù hợp cho một bữa tối ấm cúng và lưu bức ảnh kỷ niệm đầu tiên.'],
        ['days' => '200 ngày', 'meaning' => 'Hơn nửa năm đồng hành', 'idea' => 'Hai người đã hiểu rõ thói quen, sở thích của nhau hơn. Thích hợp cho một chuyến đi ngắn cuối tuần hoặc cùng nhau nấu ăn tại nhà.'],
        ['days' => '365 ngày (1 năm)', 'meaning' => 'Trọn vẹn bốn mùa bên nhau', 'idea' => 'Một năm xuân – hạ – thu – đông cùng đi qua mọi niềm vui nỗi buồn. Hãy viết một lá thư tay lưu lại trong nhật ký yêu thương của hai đứa.'],
        ['days' => '500 ngày', 'meaning' => 'Nửa chặng đường nghìn ngày', 'idea' => 'Tình yêu trở nên bình yên, chín chắn và tin tưởng nhau sâu sắc hơn. Cùng nhau nhìn lại những điều đã hoàn thành trong Sổ ước nguyện.'],
        ['days' => '730 ngày (2 năm)', 'meaning' => 'Hai năm bền chặt', 'idea' => 'Nhiều cặp đôi bắt đầu chia sẻ kế hoạch tương lai, công việc, gia đình và những chuyến du lịch xa đáng nhớ cùng nhau.'],
        ['days' => '1.000 ngày', 'meaning' => 'Cột mốc nghìn ngày đáng nhớ', 'idea' => 'Hành trình gần 3 năm đồng hành đầy tự hào — dấu mốc rất nhiều cặp đôi chọn để chụp bộ ảnh kỷ niệm hoặc cầu hôn lãng mạn.'],
        ['days' => '3 năm – 5 năm', 'meaning' => 'Sẵn sàng về chung một nhà', 'idea' => 'Khi tình yêu đã đủ độ chín, hai bạn có thể cùng xem tuổi vợ chồng, chọn ngày cưới đẹp và thiết kế thiệp cưới ngay trên ' . $brandName . '.'],
    ];

    $schemaGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl . '#webpage',
                'url' => $canonicalUrl,
                'name' => 'Đếm Ngày Yêu Online, Kết Nối Yêu Thương Miễn Phí | ' . $brandName,
                'description' => 'Đếm ngày yêu online miễn phí trên ' . $brandName . ': tính nhanh số ngày bên nhau, tự tính cột mốc 100 ngày, 1 năm, 1.000 ngày, lưu nhật ký ảnh kỷ niệm, sổ ước nguyện và kết nối riêng tư 2 email.',
                'inLanguage' => 'vi',
                'isPartOf' => [
                    '@type' => 'WebSite',
                    'name' => $brandName,
                    'url' => route('home'),
                ],
            ],
            [
                '@type' => 'SoftwareApplication',
                'name' => 'Đếm Ngày Yêu Online — ' . $brandName,
                'url' => $canonicalUrl,
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'All',
                'inLanguage' => 'vi',
                'image' => $ogImage,
                'description' => 'Công cụ đếm ngày yêu trực tuyến miễn phí cho các cặp đôi Việt Nam: tính số ngày bên nhau, tự tính cột mốc kỷ niệm 100 ngày, 1 năm, 1.000 ngày, nhật ký ảnh riêng tư và kết nối đúng 2 email.',
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'VND',
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Trang chủ',
                        'item' => route('home'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => 'Công cụ miễn phí',
                        'item' => route('tools.hub'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => 'Đếm Ngày Yêu Online',
                        'item' => $canonicalUrl,
                    ],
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
@section('meta_description', 'Đếm ngày yêu online miễn phí trên ' . $brandName . ': tính chính xác số ngày yêu nhau, tự tính cột mốc 100 ngày, 1 năm, 1.000 ngày, lưu nhật ký ảnh kỷ niệm, sổ ước nguyện và kết nối riêng tư duy nhất 2 email.')
@section('meta_keywords', 'đếm ngày yêu, đếm ngày yêu online, tính ngày yêu, đếm ngày yêu nhau, kỷ niệm ngày yêu, nhật ký tình yêu, sổ ước nguyện cặp đôi')
@section('canonical', $canonicalUrl)
@section('og_title', 'Đếm Ngày Yêu Online, Kết Nối Yêu Thương Miễn Phí | ' . $brandName)
@section('og_description', 'Tính nhanh số ngày bên nhau, tự tính cột mốc 100 ngày, 1 năm, 1.000 ngày và mở trang Đếm Ngày Yêu riêng tư kết nối duy nhất 2 email của hai bạn.')
@section('og_image', $ogImage)
@section('og_image_alt', 'Đếm Ngày Yêu Online — Kết nối yêu thương miễn phí trên ' . $brandName)

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/love-counter-landing.css') }}">
@endpush

@push('schema')
    <script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="mayhen_love_seo_page">
    {{-- ====================================================================
         1. HERO SEO NỀN MỞ (MAX-WIDTH 1400PX RIÊNG HERO — CHUẨN QUIET LUXURY)
    ==================================================================== --}}
    <section class="mayhen_love_hero" aria-label="Đếm Ngày Yêu Online">
        <div class="mayhen_love_hero_container">
            <nav class="mayhen_love_breadcrumb" aria-label="Đường dẫn trang">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('tools.hub') }}">Công cụ miễn phí</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Đếm Ngày Yêu Online</span>
            </nav>

            <div class="mayhen_love_hero_grid">
                <div class="mayhen_love_hero_copy">
                    <span class="mayhen_love_kicker">
                        <span class="mayhen_love_kicker_dot" aria-hidden="true"></span>
                        {{ mb_strtoupper($brandName, 'UTF-8') }} &bull; ĐẾM NGÀY YÊU ONLINE MIỄN PHÍ
                    </span>

                    <h1 class="mayhen_love_hero_h1">
                        Đếm Ngày Yêu Online, <em>Kết Nối Yêu Thương</em> Miễn Phí
                    </h1>

                    <p class="mayhen_love_hero_lead">
                        Ghi nhớ từng ngày bên nhau chuẩn từng giây, tự tính mọi cột mốc 100 ngày, 1 năm, 1.000 ngày và mở cuốn nhật ký tình yêu riêng tư — kết nối duy nhất 2 địa chỉ email của hai bạn trên {{ $brandName }}.
                    </p>

                    <div class="mayhen_love_hero_actions">
                        <a href="{{ $workspaceUrl }}" class="mayhen_love_cta mayhen_love_cta--primary">
                            {{ $isAuthenticated ? 'Vào trang Đếm Ngày Yêu của bạn' : 'Bắt đầu Đếm Ngày Yêu miễn phí' }}
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        </a>
                        <a href="#mayhenLoveQuickCalc" class="mayhen_love_cta mayhen_love_cta--secondary">
                            Tính thử số ngày yêu ngay
                        </a>
                    </div>

                    <div class="mayhen_love_hero_metrics">
                        <div class="mayhen_love_hero_metric">
                            <strong>Miễn phí 100%</strong>
                            <span>Mở trực tiếp trên web, không cần tải app</span>
                        </div>
                        <div class="mayhen_love_hero_metric">
                            <strong>Riêng tư 2 email</strong>
                            <span>1 cặp đôi chỉ gắn kết đúng 2 người</span>
                        </div>
                        <div class="mayhen_love_hero_metric">
                            <strong>Tự tính cột mốc</strong>
                            <span>100 ngày, 1 năm, 500 ngày, 1.000 ngày</span>
                        </div>
                    </div>
                </div>

                {{-- Sân khấu kết nối 2 trái tim & nhịp đếm ngày (SVG + Pure CSS 60fps) --}}
                <div class="mayhen_love_hero_stage" aria-hidden="true">
                    <svg class="mayhen_love_hero_svg" viewBox="0 0 500 320" fill="none">
                        <defs>
                            <path id="mlLandingArcTop" d="M 116 146 C 178 64, 322 64, 384 146" />
                            <path id="mlLandingArcBot" d="M 384 174 C 322 256, 178 256, 116 174" />
                            <path id="mlLandingAxis" d="M 122 160 L 378 160" />
                        </defs>

                        <g class="mayhen_love_orbit_cw">
                            <circle cx="250" cy="160" r="118" stroke="rgba(184,139,66,0.28)" stroke-width="1" stroke-dasharray="3 7" />
                        </g>
                        <g class="mayhen_love_orbit_ccw">
                            <circle cx="250" cy="160" r="88" stroke="rgba(200,122,109,0.26)" stroke-width="1" stroke-dasharray="2 6" />
                        </g>

                        <use href="#mlLandingArcTop" stroke="rgba(184,139,66,0.34)" stroke-width="1.15" />
                        <use href="#mlLandingArcTop" class="mayhen_love_flow_line" stroke="rgba(133,24,42,0.45)" stroke-width="1.25" stroke-dasharray="5 9" />

                        <use href="#mlLandingArcBot" stroke="rgba(184,139,66,0.34)" stroke-width="1.15" />
                        <use href="#mlLandingArcBot" class="mayhen_love_flow_line mayhen_love_flow_line--rev" stroke="rgba(143,168,149,0.65)" stroke-width="1.25" stroke-dasharray="5 9" />

                        <use href="#mlLandingAxis" stroke="rgba(184,139,66,0.32)" stroke-width="1" stroke-dasharray="4 6" />

                        <circle r="3.4" fill="#85182A">
                            <animateMotion dur="4.2s" repeatCount="indefinite"><mpath href="#mlLandingArcTop" /></animateMotion>
                        </circle>
                        <circle r="2.8" fill="#B88B42">
                            <animateMotion dur="4.2s" begin="2.1s" repeatCount="indefinite"><mpath href="#mlLandingArcTop" /></animateMotion>
                        </circle>
                        <circle r="3.2" fill="#8FA895">
                            <animateMotion dur="4.6s" begin="0.7s" repeatCount="indefinite"><mpath href="#mlLandingArcBot" /></animateMotion>
                        </circle>
                        <circle r="2.8" fill="#C87A6D">
                            <animateMotion dur="3.4s" begin="1.1s" repeatCount="indefinite"><mpath href="#mlLandingAxis" /></animateMotion>
                        </circle>

                        <g>
                            <circle cx="250" cy="42" r="3" fill="#FAF6EE" stroke="#B88B42" stroke-width="1.4" />
                            <text x="250" y="28" text-anchor="middle" fill="#6B6156" font-size="11">100 NGÀY</text>

                            <circle cx="250" cy="278" r="3" fill="#FAF6EE" stroke="#B88B42" stroke-width="1.4" />
                            <text x="250" y="298" text-anchor="middle" fill="#6B6156" font-size="11">1.000 NGÀY</text>
                        </g>
                    </svg>

                    <div class="mayhen_love_stage_node mayhen_love_stage_node--left">
                        <img src="{{ asset('assets/client/images/love-counter/avatar-him.webp') }}" width="58" height="58" loading="eager" fetchpriority="high" alt="Chân dung bạn nam">
                        <span>Email 1</span>
                    </div>

                    <div class="mayhen_love_stage_core">
                        <span class="mayhen_love_stage_pulse"></span>
                        <span class="mayhen_love_stage_pulse mayhen_love_stage_pulse--2"></span>
                        <span class="mayhen_love_stage_days" id="mayhenLoveHeroDaysPreview">1,234</span>
                        <span class="mayhen_love_stage_unit">ngày bên nhau</span>
                    </div>

                    <div class="mayhen_love_stage_node mayhen_love_stage_node--right">
                        <img src="{{ asset('assets/client/images/love-counter/avatar-her.webp') }}" width="58" height="58" loading="eager" alt="Chân dung bạn nữ">
                        <span>Email 2</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ====================================================================
         2. CÔNG CỤ TÍNH NHANH SỐ NGÀY YÊU NGAY TRÊN TRANG SEO (KHÔNG CẦN ĐĂNG NHẬP)
    ==================================================================== --}}
    <section class="mayhen_love_section" id="mayhenLoveQuickCalc" aria-labelledby="mlCalcHeading">
        <div class="mayhen_love_container">
            <div class="mayhen_love_calc_shell">
                <div class="mayhen_love_calc_left">
                    <span class="mayhen_love_eyebrow">TÍNH NHANH SỐ NGÀY YÊU</span>
                    <h2 id="mlCalcHeading">Hai bạn đã bên nhau bao nhiêu ngày rồi?</h2>
                    <p>Chọn ngày hai bạn bắt đầu yêu để xem ngay số ngày, số tuần, số tháng cùng cột mốc kỷ niệm tiếp theo — sau đó lưu lại vào trang riêng tư của hai người.</p>

                    <div class="mayhen_love_calc_inputs">
                        <label class="mayhen_love_calc_field">
                            <span>Ngày bắt đầu yêu</span>
                            <input type="date" id="mayhenLoveCalcDate" value="2023-02-14" max="{{ now()->format('Y-m-d') }}">
                        </label>
                        <a href="{{ $workspaceUrl }}" class="mayhen_love_cta mayhen_love_cta--primary mayhen_love_calc_go" id="mayhenLoveCalcGoBtn">
                            Lưu &amp; kết nối hai người
                        </a>
                    </div>
                </div>

                <div class="mayhen_love_calc_result" aria-live="polite">
                    <div class="mayhen_love_calc_big">
                        <strong id="mayhenLoveCalcDays">1.396</strong>
                        <span>ngày yêu nhau</span>
                    </div>
                    <p class="mayhen_love_calc_breakdown" id="mayhenLoveCalcBreakdown">3 năm • 9 tháng • 27 ngày</p>
                    <div class="mayhen_love_calc_mini_grid">
                        <div>
                            <strong id="mayhenLoveCalcWeeks">199 tuần</strong>
                            <span>Tổng số tuần</span>
                        </div>
                        <div>
                            <strong id="mayhenLoveCalcNext">Kỷ niệm 1.500 ngày</strong>
                            <span id="mayhenLoveCalcNextMeta">Còn 104 ngày tới</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ====================================================================
         3. XEM TRƯỚC 4 TRẢI NGHIỆM TRÊN TRANG QUẢN LÝ ĐẾM NGÀY YÊU
    ==================================================================== --}}
    <section class="mayhen_love_section mayhen_love_section--tinted" aria-labelledby="mlShowcaseHeading">
        <div class="mayhen_love_container">
            <div class="mayhen_love_section_head">
                <span class="mayhen_love_eyebrow">KHÁM PHÁ TRANG QUẢN LÝ YÊU THƯƠNG</span>
                <h2 id="mlShowcaseHeading">Mọi kỷ niệm của hai người trong một góc riêng tinh tế</h2>
                <p>Trang quản lý riêng tư được thiết kế tối giản, dịu mắt theo tông kem ấm và đỏ đất — đồng bộ mượt mà trên cả điện thoại và máy tính.</p>
            </div>

            <div class="mayhen_love_showcase_grid">
                <article class="mayhen_love_showcase_item">
                    <div class="mayhen_love_showcase_media">
                        <img src="{{ asset('assets/client/images/love-counter/couple-hero.webp') }}" width="420" height="280" loading="lazy" alt="Màn hình đếm ngày yêu và khung ảnh kỷ niệm">
                    </div>
                    <h3>Đếm ngày yêu &amp; Khoảnh khắc hôm nay</h3>
                    <p>Hiển thị số ngày yêu nổi bật, chuyển mượt sang đồng hồ đếm từng giây kèm khung ảnh kỷ niệm và hộp lời nhắn ấm áp cho nửa kia.</p>
                </article>

                <article class="mayhen_love_showcase_item">
                    <div class="mayhen_love_showcase_media">
                        <img src="{{ asset('assets/client/images/love-counter/memory-dalat.webp') }}" width="420" height="280" loading="lazy" alt="Nhật ký yêu thương lưu giữ chuyến đi và hẹn hò">
                    </div>
                    <h3>Nhật ký yêu thương theo từng chuyến đi</h3>
                    <p>Lưu giữ ảnh chụp, dòng cảm xúc, lọc theo Chuyến đi, Hẹn hò, Cột mốc hoặc thẻ gợi nhớ — hai người có thể thả tim và bình luận ngay dưới mỗi kỷ niệm.</p>
                </article>

                <article class="mayhen_love_showcase_item">
                    <div class="mayhen_love_showcase_media">
                        <img src="{{ asset('assets/client/images/love-counter/memory-phuquoc.webp') }}" width="420" height="280" loading="lazy" alt="Sổ ước nguyện chung của cặp đôi">
                    </div>
                    <h3>Sổ ước nguyện chung của hai đứa</h3>
                    <p>Lên danh sách những điều muốn làm cùng nhau, đánh dấu hoàn thành theo tiến độ phần trăm và đính kèm ảnh chụp làm kỷ niệm cho từng ước nguyện.</p>
                </article>

                <article class="mayhen_love_showcase_item">
                    <div class="mayhen_love_showcase_media">
                        <img src="{{ asset('assets/client/images/love-counter/memory-dinner.webp') }}" width="420" height="280" loading="lazy" alt="Cột mốc kỷ niệm, đếm ngược và biểu đồ tâm trạng">
                    </div>
                    <h3>Cột mốc, đếm ngược &amp; Biểu đồ tâm trạng</h3>
                    <p>Tự động tính mọi dấu mốc tròn ngày, nhắc đếm ngược sinh nhật hay chuyến du lịch sắp tới và theo dõi nhịp cảm xúc chung của hai người trong 7 ngày.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- ====================================================================
         4. 6 ĐIỂM NỔI BẬT & 3 BƯỚC KẾT NỐI 2 EMAIL
    ==================================================================== --}}
    <section class="mayhen_love_section" aria-labelledby="mlFeaturesHeading">
        <div class="mayhen_love_container">
            <div class="mayhen_love_section_head">
                <span class="mayhen_love_eyebrow">TÍNH NĂNG NỔI BẬT</span>
                <h2 id="mlFeaturesHeading">Vì sao các cặp đôi chọn Đếm Ngày Yêu Online trên {{ $brandName }}?</h2>
            </div>

            <div class="mayhen_love_feature_grid">
                <article class="mayhen_love_feature_item">
                    <span class="mayhen_love_feature_num">01</span>
                    <h3>Kết nối riêng tư duy nhất 2 email</h3>
                    <p>Mỗi trang Đếm Ngày Yêu chỉ gắn kết đúng 2 địa chỉ email của hai bạn. Không ai thứ ba có thể truy cập và mọi bức ảnh cá nhân đều được bảo vệ kín đáo.</p>
                </article>
                <article class="mayhen_love_feature_item">
                    <span class="mayhen_love_feature_num">02</span>
                    <h3>Đếm ngày chính xác đến từng giây</h3>
                    <p>Tự động quy đổi ngày yêu thành năm, tháng, ngày và cho phép bật chế độ đếm trực tiếp từng giờ, phút, giây đang trôi qua.</p>
                </article>
                <article class="mayhen_love_feature_item">
                    <span class="mayhen_love_feature_num">03</span>
                    <h3>Tự động tính toàn bộ cột mốc quan trọng</h3>
                    <p>Không cần tự tính tay — danh sách mốc 100 ngày, 200 ngày, 1 năm, 500 ngày, 2 năm, 1.000 ngày luôn sẵn sàng và tự cập nhật mỗi khi bạn đổi ngày bắt đầu yêu.</p>
                </article>
                <article class="mayhen_love_feature_item">
                    <span class="mayhen_love_feature_num">04</span>
                    <h3>Nhật ký ảnh gọn đẹp, tìm lại trong tích tắc</h3>
                    <p>Sắp xếp toàn bộ kỷ niệm theo ngày tháng, chủ đề và thẻ gợi nhớ để hai bạn dễ dàng ôn lại bất kỳ chuyến đi hay buổi hẹn hò nào.</p>
                </article>
                <article class="mayhen_love_feature_item">
                    <span class="mayhen_love_feature_num">05</span>
                    <h3>Gửi lời nhắn và theo dõi tâm trạng hằng ngày</h3>
                    <p>Cập nhật dòng trạng thái cảm xúc ngắn, gửi lời nhắn nhắc nhau giữ ấm và ghi lại biểu đồ tâm trạng 2 người đầy dịu dàng.</p>
                </article>
                <article class="mayhen_love_feature_item">
                    <span class="mayhen_love_feature_num">06</span>
                    <h3>Tùy biến tông màu ấm áp, miễn phí trọn đời</h3>
                    <p>Chọn giữa 3 tông màu nhẹ mắt (Đỏ đất ấm, Hồng đất khô, Xanh xô thơm), dùng mượt trên iPhone, Android và máy tính hoàn toàn miễn phí.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="mayhen_love_section mayhen_love_section--tinted" aria-labelledby="mlStepsHeading">
        <div class="mayhen_love_container">
            <div class="mayhen_love_section_head">
                <span class="mayhen_love_eyebrow">CÁCH BẮT ĐẦU TRONG 1 PHÚT</span>
                <h2 id="mlStepsHeading">3 bước kết nối Đếm Ngày Yêu cùng người thương</h2>
            </div>

            <ol class="mayhen_love_steps_grid">
                <li>
                    <span class="mayhen_love_step_badge">Bước 1</span>
                    <h3>Đăng nhập tài khoản miễn phí</h3>
                    <p>Bấm nút <strong>Bắt đầu Đếm Ngày Yêu</strong> và đăng nhập nhanh bằng email hoặc Google để mở trang quản lý riêng tư của hai bạn.</p>
                </li>
                <li>
                    <span class="mayhen_love_step_badge">Bước 2</span>
                    <h3>Chọn ngày bắt đầu yêu &amp; mời người thương</h3>
                    <p>Nhập ngày hai bạn chính thức bên nhau, tải ảnh đại diện rồi nhập email của người yêu để gửi lời mời hoặc sao chép đường link gửi qua Zalo.</p>
                </li>
                <li>
                    <span class="mayhen_love_step_badge">Bước 3</span>
                    <h3>Cùng nhau viết tiếp hành trình yêu thương</h3>
                    <p>Ngay khi nửa kia đồng ý kết nối, cả hai cùng đăng ảnh kỷ niệm, tích hoàn thành sổ ước nguyện, ghi tâm trạng và đếm ngược những ngày đặc biệt.</p>
                </li>
            </ol>
        </div>
    </section>

    {{-- ====================================================================
         5. CẨM NANG Ý NGHĨA CÁC CỘT MỐC YÊU NHAU (CHUẨN E-E-A-T TOP 1 GOOGLE)
    ==================================================================== --}}
    <section class="mayhen_love_section" aria-labelledby="mlMilestonesHeading">
        <div class="mayhen_love_container">
            <div class="mayhen_love_section_head">
                <span class="mayhen_love_eyebrow">CẨM NANG CỘT MỐC TÌNH YÊU</span>
                <h2 id="mlMilestonesHeading">Ý nghĩa các cột mốc đếm ngày yêu đáng nhớ</h2>
                <p>Mỗi cột mốc ngày yêu đều ghi dấu một giai đoạn trưởng thành mới của tình cảm hai người. Bảng tra cứu dưới đây gợi ý ý nghĩa và cách kỷ niệm tinh tế cho từng dấu mốc.</p>
            </div>

            <div class="mayhen_love_table_scroll">
                <table class="mayhen_love_guide_table">
                    <thead>
                        <tr>
                            <th>Cột mốc ngày yêu</th>
                            <th>Ý nghĩa</th>
                            <th>Gợi ý kỷ niệm tinh tế</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($milestonesGuide as $row)
                            <tr>
                                <td><strong>{{ $row['days'] }}</strong></td>
                                <td>{{ $row['meaning'] }}</td>
                                <td>{{ $row['idea'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ====================================================================
         6. CÂU HỎI THƯỜNG GẶP (FAQ) & LIÊN KẾT NỘI BỘ + CTA CUỐI TRANG
    ==================================================================== --}}
    <section class="mayhen_love_section mayhen_love_section--tinted" aria-labelledby="mlFaqHeading">
        <div class="mayhen_love_container">
            <div class="mayhen_love_section_head">
                <span class="mayhen_love_eyebrow">GIẢI ĐÁP THẮC MẮC</span>
                <h2 id="mlFaqHeading">Câu hỏi thường gặp về Đếm Ngày Yêu Online</h2>
            </div>

            <div class="mayhen_love_faq_list">
                @foreach ($faqItems as $idx => $faq)
                    <details class="mayhen_love_faq_item" @if($idx === 0) open @endif>
                        <summary>{{ $faq['q'] }}</summary>
                        <p>{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>

            <div class="mayhen_love_bottom_cta">
                <div>
                    <h3>Sẵn sàng lưu giữ từng ngày yêu thương cùng nửa kia?</h3>
                    <p>Mở ngay trang Đếm Ngày Yêu riêng tư, kết nối duy nhất 2 email của hai bạn hoàn toàn miễn phí.</p>
                </div>
                <a href="{{ $workspaceUrl }}" class="mayhen_love_cta mayhen_love_cta--primary">
                    {{ $isAuthenticated ? 'Mở trang Đếm Ngày Yêu ngay' : 'Đăng nhập & bắt đầu miễn phí' }}
                </a>
            </div>

            <div class="mayhen_love_related_bar">
                <div class="mayhen_love_related_copy">
                    <h3>Khám phá thêm tiện ích cho cặp đôi trên {{ $brandName }}</h3>
                    <p>Đồng hành cùng hai bạn từ những ngày đầu hẹn hò đến ngày chung đôi hạnh phúc.</p>
                </div>
                <div class="mayhen_love_related_links">
                    <a href="{{ route('marriage.compatibility.index') }}">Xem tuổi vợ chồng</a>
                    <a href="{{ route('numerology.index') }}">Thần số học tình duyên</a>
                    <a href="{{ route('tarot.index') }}">Xem Tarot tình yêu</a>
                    <a href="{{ route('wedding.dates.index') }}">Xem ngày cưới đẹp</a>
                    <a href="{{ route('templates.index') }}">Mẫu thiệp cưới online</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/love-counter-landing.js') }}"></script>
@endpush

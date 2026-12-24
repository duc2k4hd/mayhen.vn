@extends('client.layouts.master')

@php
    $wizardBrandName = \App\Models\PlatformSetting::getBrandName();
    $wizardBrandNameUpper = \App\Models\PlatformSetting::getBrandNameUpper();
    $homeUrl = rtrim(route('home'), '/');
    $defaultDate = old('wedding_date', now()->addMonths(2)->format('Y-m-d'));
    $selectedStyle = old('style', 'romantic');
    $selectedPalette = old('palette', 'ruby');
    $selectedCeremony = old('ceremony_type', 'Lễ Thành Hôn');
    $selectedPartyTime = old('party_time', '18:00');
    $selectedLayoutMode = old('layout_mode', 'curated_7');
    $curatedCanonicalUrl = route('curated.create');
    $seoTitle = 'Tạo Thiệp Cưới Bằng AI – Thiết Kế Thiệp Online | ' . $wizardBrandName;
    $seoDesc = 'Tạo thiệp cưới bằng AI cùng ' . $wizardBrandName . ': chọn 4 phong cách, 5 bảng màu, AI viết lời mời tự nhiên, xem trước trực tiếp và chỉnh sửa thiệp cưới online trong Studio.';

    $sampleWordings = [
        [
            'tone' => 'Trang trọng & Chuẩn mực',
            'badge' => 'Lễ Thành Hôn • Hai bên gia đình',
            'text' => 'Trân trọng kính mời Quý vị cùng gia đình tới dự buổi tiệc chung vui Lễ Thành Hôn của hai con Minh Tuấn và Thu Hà. Sự hiện diện của Quý vị là niềm vinh hạnh lớn và là lời chúc phúc ý nghĩa nhất cho hành trình mới của đôi trẻ.',
        ],
        [
            'tone' => 'Lãng mạn & Bay bổng',
            'badge' => 'Giàu cảm xúc • Đôi uyên ương',
            'text' => 'Giữa muôn ngàn khoảnh khắc đẹp của thanh xuân, thật hạnh phúc khi Minh Tuấn và Thu Hà đã tìm thấy nhau để cùng bước sang chương mới. Rất mong có sự hiện diện của bạn trong ngày chung đôi để cùng lưu giữ những kỷ niệm ấm áp nhất.',
        ],
        [
            'tone' => 'Tối giản & Tinh gọn',
            'badge' => 'Hiện đại • Dễ đọc trên di động',
            'text' => 'Minh Tuấn & Thu Hà trân trọng mời bạn tới chung vui trong ngày Lễ Thành Hôn của chúng mình. Hẹn gặp bạn tại buổi tiệc ấm cúng để cùng nâng ly chúc mừng khởi đầu mới.',
        ],
        [
            'tone' => 'Gần gũi & Ấm áp',
            'badge' => 'Bạn bè thân thiết • Đồng nghiệp',
            'text' => 'Sau chặng đường dài đồng hành, tụi mình chính thức về chung một nhà! Minh Tuấn và Thu Hà rất mong được đón tiếp bạn tới dự tiệc cưới, chia sẻ niềm vui và chụp cùng nhau thật nhiều bức ảnh kỷ niệm.',
        ],
    ];

    $seoFaqs = [
        [
            'question' => 'Tạo thiệp cưới bằng AI trên ' . $wizardBrandName . ' hoạt động như thế nào?',
            'answer' => 'Hệ thống kết hợp giữa AI tạo sinh nội dung (tự viết lời ngỏ, lời mời theo đúng loại nghi lễ và phong cách bạn chọn) với bộ máy tự phối mẫu có sẵn (4 phong cách, 5 bảng màu, cấu trúc 7 hoặc 10 mục). AI không tự thay đổi tên, ngày giờ hay địa chỉ bạn đã nhập và không tự tạo ảnh đồ họa thay cho ảnh cưới thật của hai bạn.',
        ],
        [
            'question' => 'Tạo thiệp cưới bằng AI có miễn phí không? Cần dùng gói nào?',
            'answer' => 'Bạn luôn có thể tự chọn mẫu và tạo thiệp cưới online miễn phí 0đ từ kho mẫu có sẵn của ' . $wizardBrandName . ' (Gói Free & Premium). Riêng công cụ Tạo Thiệp Cưới Bằng AI (AI viết lời ngỏ, tự động phối mẫu và đổi nhanh 1 chạm) thuộc quyền lợi Gói Plus (99.000đ) và Gói Pro (199.000đ).',
        ],
        [
            'question' => 'Có cần đăng nhập trước khi tạo thiệp bằng AI không?',
            'answer' => 'Bạn có thể tự do nhập thử thông tin, chọn phong cách, đổi 5 bảng màu và xem trước bìa thiệp cục bộ ngay trên trang mà chưa cần đăng nhập. Khi bấm nút khởi tạo bằng AI để lưu bản nháp và mở bản xem trước đầy đủ, hệ thống yêu cầu đăng nhập tài khoản có Gói Plus hoặc Pro.',
        ],
        [
            'question' => 'Tạo thiệp cưới bằng AI mất bao lâu và có cần biết thiết kế không?',
            'answer' => 'Bạn hoàn toàn không cần biết thiết kế đồ họa. Phần xem trước bìa cập nhật tức thì khi bạn nhập thông tin; bước AI viết lời ngỏ và ghép bố cục bản nháp thường hoàn tất trong thời gian ngắn tùy tải hệ thống, sau đó bạn chủ động dành thêm vài phút tải ảnh cưới thật và kiểm tra kỹ trước khi xuất bản.',
        ],
        [
            'question' => 'Sau khi AI tạo xong, tôi có thể sửa chữ, đổi mẫu hay thay ảnh cưới của mình không?',
            'answer' => 'Có. Ngay tại màn hình xem trước và trong Studio chỉnh sửa, bạn có thể bấm đổi sang mẫu khác cùng phong cách, đổi bảng màu, yêu cầu AI viết lại lời mời hoặc tự chỉnh từng dòng chữ, tải album ảnh cưới và chọn nhạc nền mà không bị mất dữ liệu ngày giờ đã nhập.',
        ],
        [
            'question' => 'Thiệp cưới online tạo xong gửi qua Zalo có dễ xem trên điện thoại không?',
            'answer' => 'Có. Toàn bộ mẫu thiệp được thiết kế ưu tiên màn hình điện thoại; khách mời chỉ cần chạm vào đường dẫn gửi qua Zalo, Messenger hoặc SMS để mở xem trực tiếp trên trình duyệt mà không cần cài ứng dụng.',
        ],
        [
            'question' => 'Thiệp tạo bằng AI có hỗ trợ Google Maps, RSVP và hộp mừng cưới VietQR không?',
            'answer' => 'Có. Bạn có thể bật cấu trúc 10 mục đầy đủ để tích hợp sẵn bản đồ chỉ đường Google Maps, lịch tháng, đồng hồ đếm ngược, xác nhận tham dự (RSVP), sổ lời chúc, sổ ký tên và hộp mừng cưới mã QR chuyển thẳng vào tài khoản cá nhân của cô dâu hoặc chú rể (0% phí trung gian).',
        ],
        [
            'question' => 'Nhà trai và nhà gái tổ chức hai ngày hoặc hai địa điểm khác nhau thì xử lý thế nào?',
            'answer' => 'Bạn có thể chọn đúng loại nghi lễ (Lễ Thành Hôn, Lễ Vu Quy, Lễ Tân Hôn hoặc Tiệc Báo Hỷ) ngay từ Bước 1. Với Gói Pro (199.000đ), bạn được hỗ trợ tách riêng 2 đường dẫn thiệp độc lập cho Nhà Trai và Nhà Gái để khách mỗi bên xem đúng ngày giờ và địa chỉ sảnh tiệc.',
        ],
        [
            'question' => 'Thông tin cá nhân đám cưới của tôi được AI xử lý và bảo vệ như thế nào?',
            'answer' => 'AI chỉ nhận thông tin tối thiểu cần thiết để soạn lời mời (tên hiển thị cô dâu chú rể, loại nghi lễ, phong cách); hệ thống không gửi email, số điện thoại, số tài khoản ngân hàng hay danh sách khách mời sang nhà cung cấp AI. Bản nháp mới tạo không tự công khai khi bạn chưa xác nhận xuất bản.',
        ],
        [
            'question' => 'Tạo thiệp cưới bằng AI khác gì với tự chọn mẫu có sẵn?',
            'answer' => 'Tự chọn mẫu có sẵn phù hợp khi bạn muốn tự duyệt từng mẫu miễn phí và tự gõ toàn bộ lời mời từ đầu. Tạo thiệp bằng AI giúp rút gọn thao tác chọn bố cục và viết sẵn lời ngỏ theo đúng giọng văn phong cách, sau đó vẫn cho phép bạn tinh chỉnh thủ công đầy đủ trong Studio.',
        ],
    ];

    $schemaGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $homeUrl . '#organization',
                'name' => $wizardBrandName,
                'url' => $homeUrl,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $homeUrl . '#website',
                'name' => $wizardBrandName,
                'url' => $homeUrl,
                'inLanguage' => 'vi-VN',
                'publisher' => ['@id' => $homeUrl . '#organization'],
            ],
            [
                '@type' => 'WebPage',
                '@id' => $curatedCanonicalUrl . '#webpage',
                'url' => $curatedCanonicalUrl,
                'name' => $seoTitle,
                'description' => $seoDesc,
                'inLanguage' => 'vi-VN',
                'isPartOf' => ['@id' => $homeUrl . '#website'],
                'publisher' => ['@id' => $homeUrl . '#organization'],
                'mainEntity' => ['@id' => $curatedCanonicalUrl . '#webapp'],
            ],
            [
                '@type' => 'WebApplication',
                '@id' => $curatedCanonicalUrl . '#webapp',
                'name' => 'Công Cụ Tạo Thiệp Cưới Bằng AI — ' . $wizardBrandName,
                'url' => $curatedCanonicalUrl,
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'Web',
                'browserRequirements' => 'Requires JavaScript. Modern HTML5 browser.',
                'inLanguage' => 'vi-VN',
                'isAccessibleForFree' => false,
                'description' => $seoDesc,
                'publisher' => ['@id' => $homeUrl . '#organization'],
                'offers' => [
                    '@type' => 'AggregateOffer',
                    'priceCurrency' => 'VND',
                    'lowPrice' => '0',
                    'highPrice' => '199000',
                    'offerCount' => '4',
                ],
                'featureList' => [
                    'AI viết lời ngỏ và lời mời cưới tiếng Việt theo phong cách và loại nghi lễ đã chọn',
                    'Tự động chọn bố cục từ hệ thống mẫu chuẩn theo 4 phong cách và 5 bảng màu',
                    'Xem trước bìa thiệp cục bộ tức thì khi nhập thông tin',
                    'Tùy chọn cấu trúc 7 mục tinh gọn hoặc 10 mục đầy đủ có RSVP, Google Maps và mã QR mừng cưới',
                    'Chỉnh sửa toàn diện trong Studio, đổi mẫu không mất dữ liệu và chia sẻ qua Zalo',
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $curatedCanonicalUrl . '#breadcrumb',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Trang chủ',
                        'item' => $homeUrl,
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => 'Tạo Thiệp Cưới Bằng AI',
                        'item' => $curatedCanonicalUrl,
                    ],
                ],
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $curatedCanonicalUrl . '#faq',
                'mainEntity' => array_map(
                    static fn (array $item): array => [
                        '@type' => 'Question',
                        'name' => $item['question'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $item['answer'],
                        ],
                    ],
                    $seoFaqs
                ),
            ],
        ],
    ];
@endphp

@section('title', 'Tạo Thiệp Cưới Bằng AI, Tạo Thiệp Mời Cưới Nhanh Miễn Phí')
@section('meta_description', $seoDesc)
@section('canonical', $curatedCanonicalUrl)

@push('schema')
<script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/curated-wizard.css') }}">
@endpush

@section('content')
<div class="mayhen_curated_wizard_page">
    <div class="mayhen_curated_wizard_container">

        {{-- Header Tiêu Đề 2 Cột Tối Giản Đơn Sắc + Mạng Kết Nối AI --}}
        <header class="mayhen_curated_wizard_header mayhen_curated_wizard_header--split">
            <div class="mayhen_curated_hero_grid">
                {{-- CỘT TRÁI: NỘI DUNG CHỮ, CHỈ SỐ & BƯỚC NHANH --}}
                <div class="mayhen_curated_hero_content">
                    <div class="mayhen_curated_kicker">
                        <span class="mayhen_curated_live_dot" aria-hidden="true"></span>
                        <span>TẠO THIỆP CƯỚI BẰNG AI &bull; NHANH CHÓNG &amp; TINH TẾ</span>
                    </div>

                    <h1 class="mayhen_curated_title">
                        Tạo Thiệp Cưới Bằng AI &ndash; Thiết Kế Thiệp Online Cá Nhân Hóa
                    </h1>

                    <p class="mayhen_curated_subtitle">
                        <strong>Tạo thiệp cưới bằng AI</strong> là cách kết hợp trí tuệ nhân tạo soạn lời mời tiếng Việt với hệ thống tự phối mẫu và bảng màu chuẩn thiết kế. Nhập thông tin hôn lễ, xem trước bìa thiệp ngay lập tức rồi tiếp tục chỉnh sửa trọn vẹn trong Studio {{ $wizardBrandName }} (tính năng khởi tạo AI dành cho Gói Plus 99.000đ trở lên; luôn có kho mẫu tự tạo miễn phí 0đ).
                    </p>

                    <div class="mayhen_curated_hero_metrics" aria-label="Thông số nổi bật">
                        <div class="mayhen_curated_hero_metric">
                            <strong>4 &times; 5</strong>
                            <span>Phong cách &amp; Bảng màu</span>
                        </div>
                        <div class="mayhen_curated_hero_metric">
                            <strong>7 / 10 Mục</strong>
                            <span>Tinh gọn hoặc Tương tác</span>
                        </div>
                        <div class="mayhen_curated_hero_metric">
                            <strong>Tự Do Sửa</strong>
                            <span>Đổi mẫu không mất dữ liệu</span>
                        </div>
                    </div>

                    {{-- Thanh bước nhanh (Quick Step Pills) --}}
                    <nav class="mayhen_curated_step_pills" aria-label="Các bước tạo thiệp">
                        <a href="#step-couple" class="step_pill is-active"><span class="step_pill_dot">1</span> Đôi uyên ương</a>
                        <a href="#step-style" class="step_pill"><span class="step_pill_dot">2</span> Phong cách</a>
                        <a href="#step-palette" class="step_pill"><span class="step_pill_dot">3</span> Bảng màu</a>
                        <a href="#step-event" class="step_pill"><span class="step_pill_dot">4</span> Thời gian &amp; Sảnh</a>
                        <a href="#so-sanh-mien-phi-va-ai" class="step_pill"><span class="step_pill_dot">₫</span> Bảng giá &amp; Gói</a>
                    </nav>
                </div>

                {{-- CỘT PHẢI: SÂN KHẤU MẠNG KẾT NỐI AI (INPUT -> LÕI AI -> THIỆP ĐỘC BẢN) --}}
                <div class="mayhen_curated_ai_stage" aria-hidden="true">
                    <div class="mayhen_curated_stage_grid_bg"></div>
                    <div class="mayhen_curated_stage_scanline"></div>
                    <div class="mayhen_curated_stage_orbit mayhen_curated_stage_orbit--outer"></div>
                    <div class="mayhen_curated_stage_orbit mayhen_curated_stage_orbit--inner"></div>

                    <svg class="mayhen_curated_stage_svg" viewBox="0 0 520 330" preserveAspectRatio="xMidYMid meet">
                        <defs>
                            {{-- 3 luồng dữ liệu đầu vào -> Lõi AI --}}
                            <path id="mhAiIn1" d="M 96 66 C 165 66, 195 156, 260 156" />
                            <path id="mhAiIn2" d="M 86 156 C 150 156, 192 156, 260 156" />
                            <path id="mhAiIn3" d="M 96 246 C 165 246, 195 156, 260 156" />
                            {{-- 3 luồng kiến tạo từ Lõi AI -> Đầu ra thiệp --}}
                            <path id="mhAiOut1" d="M 260 156 C 325 156, 355 66, 424 66" />
                            <path id="mhAiOut2" d="M 260 156 C 328 156, 370 156, 434 156" />
                            <path id="mhAiOut3" d="M 260 156 C 325 156, 355 246, 424 246" />
                        </defs>

                        {{-- Đường dẫn nền siêu mảnh --}}
                        <g class="mayhen_curated_svg_base">
                            <use href="#mhAiIn1" />
                            <use href="#mhAiIn2" />
                            <use href="#mhAiIn3" />
                            <use href="#mhAiOut1" />
                            <use href="#mhAiOut2" />
                            <use href="#mhAiOut3" />
                        </g>

                        {{-- Đường dẫn nét đứt chuyển động theo chiều luồng AI --}}
                        <g class="mayhen_curated_svg_flow">
                            <use href="#mhAiIn1" class="is-flow-1" />
                            <use href="#mhAiIn2" class="is-flow-2" />
                            <use href="#mhAiIn3" class="is-flow-3" />
                            <use href="#mhAiOut1" class="is-flow-1" />
                            <use href="#mhAiOut2" class="is-flow-2" />
                            <use href="#mhAiOut3" class="is-flow-3" />
                        </g>

                        {{-- 6 hạt tín hiệu truyền liên tục Trái -> Tâm AI -> Phải --}}
                        <g class="mayhen_curated_svg_pulses">
                            <circle r="3.1" class="mayhen_curated_pulse_dot">
                                <animateMotion dur="3.0s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhAiIn1" />
                                </animateMotion>
                            </circle>
                            <circle r="2.8" class="mayhen_curated_pulse_dot">
                                <animateMotion dur="2.7s" begin="0.8s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhAiIn2" />
                                </animateMotion>
                            </circle>
                            <circle r="3.1" class="mayhen_curated_pulse_dot">
                                <animateMotion dur="3.3s" begin="0.4s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhAiIn3" />
                                </animateMotion>
                            </circle>
                            <circle r="3.1" class="mayhen_curated_pulse_dot">
                                <animateMotion dur="3.0s" begin="1.5s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhAiOut1" />
                                </animateMotion>
                            </circle>
                            <circle r="2.8" class="mayhen_curated_pulse_dot">
                                <animateMotion dur="2.7s" begin="2.1s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhAiOut2" />
                                </animateMotion>
                            </circle>
                            <circle r="3.1" class="mayhen_curated_pulse_dot">
                                <animateMotion dur="3.3s" begin="1.8s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhAiOut3" />
                                </animateMotion>
                            </circle>
                        </g>

                        {{-- Điểm neo đầu nối --}}
                        <g class="mayhen_curated_svg_anchors">
                            <circle cx="96" cy="66" r="2.5" />
                            <circle cx="86" cy="156" r="2.5" />
                            <circle cx="96" cy="246" r="2.5" />
                            <circle cx="424" cy="66" r="2.5" />
                            <circle cx="434" cy="156" r="2.5" />
                            <circle cx="424" cy="246" r="2.5" />
                        </g>
                    </svg>

                    {{-- Trạm Trung Tâm: Lõi AI Atelier + 3 Vòng Sóng Radar --}}
                    <div class="mayhen_curated_ai_core">
                        <span class="mayhen_curated_core_ripple mayhen_curated_core_ripple--1"></span>
                        <span class="mayhen_curated_core_ripple mayhen_curated_core_ripple--2"></span>
                        <span class="mayhen_curated_core_ripple mayhen_curated_core_ripple--3"></span>

                        <div class="mayhen_curated_core_card">
                            <div class="mayhen_curated_core_emblem">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 2.5L14.4 9.6L21.5 12L14.4 14.4L12 21.5L9.6 14.4L2.5 12L9.6 9.6L12 2.5Z" />
                                </svg>
                            </div>
                            <span class="mayhen_curated_core_label">AI ATELIER</span>
                            <span class="mayhen_curated_core_sub">Phối Mẫu &amp; Lời Mời</span>
                        </div>
                    </div>

                    {{-- 3 Nút Đầu Vào (Trái) --}}
                    <div class="mayhen_curated_node mayhen_curated_node--in1">
                        <span class="mayhen_curated_node_dot"></span>
                        <span>Tên Đôi Uyên Ương</span>
                    </div>
                    <div class="mayhen_curated_node mayhen_curated_node--in2">
                        <span class="mayhen_curated_node_dot"></span>
                        <span>Phong Cách • Màu</span>
                    </div>
                    <div class="mayhen_curated_node mayhen_curated_node--in3">
                        <span class="mayhen_curated_node_dot"></span>
                        <span>Ngày Cưới • Sảnh</span>
                    </div>

                    {{-- 3 Nút Đầu Ra (Phải) --}}
                    <div class="mayhen_curated_node mayhen_curated_node--out1">
                        <span class="mayhen_curated_node_dot"></span>
                        <span>AI Viết Lời Mời</span>
                    </div>
                    <div class="mayhen_curated_node mayhen_curated_node--out2">
                        <span class="mayhen_curated_node_dot"></span>
                        <span>Phối 7 / 10 Mục</span>
                    </div>
                    <div class="mayhen_curated_node mayhen_curated_node--out3">
                        <span class="mayhen_curated_node_dot"></span>
                        <span>Zalo • RSVP • QR</span>
                    </div>

                    {{-- Thanh trạng thái đáy sân khấu --}}
                    <div class="mayhen_curated_stage_statusbar">
                        <span class="mayhen_curated_status_live">
                            <i></i>
                            Đang kết nối AI kiến tạo
                        </span>
                        <span class="mayhen_curated_status_sep">&bull;</span>
                        <span>Xem trước trực tiếp 100%</span>
                    </div>
                </div>
            </div>
        </header>

        @guest
            <div class="mayhen_curated_upgrade_gate" role="region" aria-label="Bắt đầu tạo thiệp cưới bằng AI">
                <div class="mayhen_curated_upgrade_gate_copy">
                    <span class="mayhen_curated_upgrade_gate_badge">✦ Trải Nghiệm Ngay Hôm Nay</span>
                    <h2 class="mayhen_curated_upgrade_gate_title">Đăng nhập để lưu và khởi tạo thiệp cưới bằng AI</h2>
                    <p class="mayhen_curated_upgrade_gate_desc">
                        Bạn có thể điền thử thông tin bên dưới để xem trước bìa thiệp ngay lập tức. Khi bấm khởi tạo, hãy đăng nhập tài khoản (áp dụng cho <strong>Gói Plus 99.000đ</strong> &amp; <strong>Gói Pro 199.000đ</strong>), hoặc <a href="{{ route('templates.index') }}" class="mayhen_curated_inline_link">tự tạo thiệp cưới miễn phí 0đ từ kho mẫu có sẵn</a>.
                    </p>
                </div>
                <div class="mayhen_curated_upgrade_gate_actions">
                    <a href="{{ route('login', ['redirect' => route('curated.create')]) }}" class="mayhen_curated_upgrade_btn_primary">Đăng Nhập Để Tạo Thiệp →</a>
                    <a href="{{ route('templates.index') }}" class="mayhen_curated_upgrade_btn_secondary">Xem Mẫu Miễn Phí</a>
                </div>
            </div>
        @elseif(!($hasPlusAccess ?? true))
            <div class="mayhen_curated_upgrade_gate" role="region" aria-label="Yêu cầu nâng cấp Gói Plus">
                <div class="mayhen_curated_upgrade_gate_copy">
                    @php
                        $aiPlanName = app(\App\Services\FeatureAccess::class)->planName('ai_studio');
                        $aiCheckout = app(\App\Services\FeatureAccess::class)->checkoutSlug('ai_studio');
                    @endphp
                    <span class="mayhen_curated_upgrade_gate_badge">✦ Quyền Lợi Từ Gói {{ $aiPlanName }}</span>
                    <h2 class="mayhen_curated_upgrade_gate_title">Nâng cấp Gói {{ $aiPlanName }} để mở khóa Tạo Thiệp Tự Động AI</h2>
                    <p class="mayhen_curated_upgrade_gate_desc">
                        Tài khoản hiện tại của bạn đang ở hạng <strong>{{ $currentPlanLabel ?? 'Thành viên' }}</strong>. Bạn có thể <a href="{{ route('templates.index') }}" class="mayhen_curated_inline_link">tạo thiệp cưới miễn phí từ kho mẫu có sẵn</a>, hoặc mở khóa công cụ làm thiệp bằng AI tự phối bố cục và viết lời ngỏ thông minh từ <strong>Gói {{ $aiPlanName }}</strong> — chỉ thanh toán 1 lần duy nhất.
                    </p>
                </div>
                <div class="mayhen_curated_upgrade_gate_actions">
                    <a href="{{ route('checkout.show', $aiCheckout) }}" class="mayhen_curated_upgrade_btn_primary">Nâng Cấp Gói {{ $aiPlanName }} →</a>
                    <a href="{{ route('templates.index') }}" class="mayhen_curated_upgrade_btn_secondary">Xem Mẫu Miễn Phí</a>
                </div>
            </div>
        @endguest

        @if($errors->any())
            <div class="mayhen_curated_alert_error" role="alert">
                <strong>Vui lòng kiểm tra lại thông tin:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div id="wizardInlineError" class="mayhen_curated_alert_error" style="display: none;" role="alert"></div>

        {{-- Form Nhập Liệu 2 Cột (Trái: Form 4 Bước, Phải: Live Mini-Card Preview & Tóm tắt Sticky) --}}
        <form action="{{ route('curated.generate') }}" method="POST" id="curatedWizardForm" class="mayhen_curated_form_layout" data-is-guest="{{ auth()->check() ? 'false' : 'true' }}" data-login-url="{{ route('login', ['redirect' => route('curated.create')]) }}">
            @csrf

            <div class="mayhen_curated_form_main">

                {{-- BƯỚC 1: HAI BẠN LÀ AI & LOẠI HÔN LỄ --}}
                <section class="mayhen_curated_step_card" id="step-couple">
                    <div class="mayhen_curated_step_head">
                        <span class="mayhen_curated_step_num">1</span>
                        <div>
                            <h2 class="mayhen_curated_step_heading">Hai Bạn Là Ai?</h2>
                            <p class="mayhen_curated_step_desc">Nhập tên uyên ương và loại nghi lễ để AI cá nhân hóa lời ngỏ riêng cho hai bạn.</p>
                        </div>
                    </div>

                    <div class="mayhen_curated_inputs_grid">
                        <div class="mayhen_curated_field">
                            <label for="groom_name">Tên Chú Rể <span class="req">*</span></label>
                            <input type="text" name="groom_name" id="groom_name" value="{{ old('groom_name', 'Minh Tuấn') }}" placeholder="Ví dụ: Minh Tuấn" required maxlength="50" autocomplete="off">
                        </div>
                        <div class="mayhen_curated_field">
                            <label for="bride_name">Tên Cô Dâu <span class="req">*</span></label>
                            <input type="text" name="bride_name" id="bride_name" value="{{ old('bride_name', 'Thu Hà') }}" placeholder="Ví dụ: Thu Hà" required maxlength="50" autocomplete="off">
                        </div>
                    </div>

                    {{-- Chọn nhanh loại hình hôn lễ --}}
                    <div class="mayhen_curated_subfield">
                        <span class="mayhen_curated_sublabel">Loại hình hôn lễ</span>
                        <div class="mayhen_curated_chip_group" role="radiogroup" aria-label="Loại hình hôn lễ">
                            @foreach(['Lễ Thành Hôn', 'Lễ Vu Quy', 'Lễ Tân Hôn', 'Tiệc Báo Hỷ'] as $cType)
                                <label class="mayhen_curated_chip">
                                    <input type="radio" name="ceremony_type" value="{{ $cType }}" {{ $selectedCeremony === $cType ? 'checked' : '' }}>
                                    <span>{{ $cType }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Song thân hai họ (Thu gọn mặc định cho gọn sạch trên điện thoại) --}}
                    <details class="mayhen_curated_accordion" id="parentsAccordion">
                        <summary class="mayhen_curated_accordion_trigger">
                            <span>
                                <strong>Hai Bên Gia Đình (Song thân)</strong>
                                <small>Tùy chọn &bull; Có sẵn thông tin mẫu, bạn có thể sửa ngay hoặc để sau</small>
                            </span>
                            <svg class="accordion_chevron" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                        </summary>
                        <div class="mayhen_curated_accordion_body">
                            <div class="mayhen_curated_inputs_grid_4">
                                <div class="mayhen_curated_field">
                                    <label for="groom_father">Thân phụ Chú rể</label>
                                    <input type="text" name="groom_father" id="groom_father" value="{{ old('groom_father', 'Ông Nguyễn Văn Hùng') }}" placeholder="Ông Nguyễn Văn Hùng" maxlength="50">
                                </div>
                                <div class="mayhen_curated_field">
                                    <label for="groom_mother">Thân mẫu Chú rể</label>
                                    <input type="text" name="groom_mother" id="groom_mother" value="{{ old('groom_mother', 'Bà Lê Thị Thu') }}" placeholder="Bà Lê Thị Thu" maxlength="50">
                                </div>
                                <div class="mayhen_curated_field">
                                    <label for="bride_father">Thân phụ Cô dâu</label>
                                    <input type="text" name="bride_father" id="bride_father" value="{{ old('bride_father', 'Ông Trần Quốc Bảo') }}" placeholder="Ông Trần Quốc Bảo" maxlength="50">
                                </div>
                                <div class="mayhen_curated_field">
                                    <label for="bride_mother">Thân mẫu Cô dâu</label>
                                    <input type="text" name="bride_mother" id="bride_mother" value="{{ old('bride_mother', 'Bà Phạm Thị Mai') }}" placeholder="Bà Phạm Thị Mai" maxlength="50">
                                </div>
                            </div>
                        </div>
                    </details>
                </section>

                {{-- BƯỚC 2: PHONG CÁCH THẨM MỸ --}}
                <section class="mayhen_curated_step_card" id="step-style">
                    <div class="mayhen_curated_step_head">
                        <span class="mayhen_curated_step_num">2</span>
                        <div>
                            <h2 class="mayhen_curated_step_heading">Chọn Phong Cách Thiệp Cưới</h2>
                            <p class="mayhen_curated_step_desc">Chọn tinh thần chủ đạo để hệ thống chọn mẫu thiệp phù hợp và gợi ý giọng văn lời mời tự nhiên nhất.</p>
                        </div>
                    </div>

                    <div class="mayhen_curated_styles_grid">
                        @foreach($styles as $sKey => $sVal)
                            <label class="mayhen_curated_style_label">
                                <input type="radio" name="style" value="{{ $sKey }}" {{ $selectedStyle === $sKey ? 'checked' : '' }} data-recommended-palette="{{ $sVal['recommended_palette'] ?? 'ruby' }}">
                                <div class="mayhen_curated_style_box">
                                    <div class="style_box_top">
                                        <span class="mayhen_curated_style_badge">{{ $sVal['badge'] }}</span>
                                        <span class="style_check_mark" aria-hidden="true">✓</span>
                                    </div>
                                    <h3 class="mayhen_curated_style_name">{{ $sVal['name'] }}</h3>
                                    <span class="mayhen_curated_style_en">{{ $sVal['english_name'] }}</span>
                                    <p class="mayhen_curated_style_desc">{{ $sVal['description'] }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- BƯỚC 3: BẢNG MÀU & CẤU TRÚC THIỆP --}}
                <section class="mayhen_curated_step_card" id="step-palette">
                    <div class="mayhen_curated_step_head">
                        <span class="mayhen_curated_step_num">3</span>
                        <div>
                            <h2 class="mayhen_curated_step_heading">Bảng Màu &amp; Cấu Trúc Thiệp</h2>
                            <p class="mayhen_curated_step_desc">Bảng màu được đồng bộ xuyên suốt toàn thiệp và có thể đổi lại bất kỳ lúc nào ở màn hình xem trước.</p>
                        </div>
                    </div>

                    <div class="mayhen_curated_palettes_grid">
                        @foreach($palettes as $pKey => $pVal)
                            <label class="mayhen_curated_palette_label">
                                <input type="radio" name="palette" value="{{ $pKey }}" {{ $selectedPalette === $pKey ? 'checked' : '' }}
                                       data-primary="{{ $pVal['primary'] }}"
                                       data-accent="{{ $pVal['accent'] }}"
                                       data-bg="{{ $pVal['background'] }}"
                                       data-name="{{ $pVal['name'] }}">
                                <div class="mayhen_curated_palette_box">
                                    <div class="mayhen_curated_palette_swatches">
                                        <span style="background-color: {{ $pVal['primary'] }};"></span>
                                        <span style="background-color: {{ $pVal['accent'] }};"></span>
                                        <span style="background-color: {{ $pVal['background'] }}; border: 1px solid #ddd;"></span>
                                    </div>
                                    <div class="mayhen_curated_palette_info">
                                        <strong class="mayhen_curated_palette_name">{{ $pVal['name'] }}</strong>
                                        <span class="mayhen_curated_palette_tag">{{ $pVal['tag'] }}</span>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    {{-- Chọn chế độ 7 mục tinh gọn hay Đầy đủ 10 mục --}}
                    <div class="mayhen_curated_subfield">
                        <span class="mayhen_curated_sublabel">Quy mô nội dung thiệp</span>
                        <div class="mayhen_curated_mode_grid">
                            <label class="mayhen_curated_mode_card">
                                <input type="radio" name="layout_mode" value="curated_7" {{ $selectedLayoutMode !== 'full_10' ? 'checked' : '' }}>
                                <div class="mode_card_inner">
                                    <strong>✦ 7 Mục Tinh Gọn (Khuyên dùng)</strong>
                                    <span>Trang bìa, Chuyện tình, Song thân, Đếm ngược, Sự kiện &amp; Bản đồ, Lịch trình, Album 10 ảnh.</span>
                                </div>
                            </label>
                            <label class="mayhen_curated_mode_card">
                                <input type="radio" name="layout_mode" value="full_10" {{ $selectedLayoutMode === 'full_10' ? 'checked' : '' }}>
                                <div class="mode_card_inner">
                                    <strong>✦ Đầy Đủ 10 Mục Tương Tác</strong>
                                    <span>Mở khóa thêm Quy định trang phục, Hộp mừng cưới VietQR, Ký tên, Xác nhận RSVP &amp; Sổ lời chúc.</span>
                                </div>
                            </label>
                        </div>
                    </div>
                </section>

                {{-- BƯỚC 4: THỜI KHẮC TRỌNG ĐẠI & SẢNH TIỆC --}}
                <section class="mayhen_curated_step_card" id="step-event">
                    <div class="mayhen_curated_step_head">
                        <span class="mayhen_curated_step_num">4</span>
                        <div>
                            <h2 class="mayhen_curated_step_heading">Thời Khắc Trọng Đại &amp; Sảnh Tiệc</h2>
                            <p class="mayhen_curated_step_desc">Thông tin ngày giờ và địa điểm giúp tự động tạo lịch tháng, đồng hồ đếm ngược và bản đồ Google Maps.</p>
                        </div>
                    </div>

                    <div class="mayhen_curated_inputs_grid">
                        <div class="mayhen_curated_field">
                            <label for="wedding_date">Ngày Cưới Dương Lịch</label>
                            <input type="date" name="wedding_date" id="wedding_date" value="{{ $defaultDate }}">
                        </div>
                        <div class="mayhen_curated_field">
                            <label for="party_time">Giờ Khai Tiệc</label>
                            <div class="time_input_row">
                                <input type="time" name="party_time" id="party_time" value="{{ $selectedPartyTime }}">
                                <div class="time_quick_btns">
                                    <button type="button" class="time_quick_btn" data-set-time="11:00">11:00 Trưa</button>
                                    <button type="button" class="time_quick_btn" data-set-time="18:00">18:00 Tối</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mayhen_curated_inputs_grid" style="margin-top: 14px;">
                        <div class="mayhen_curated_field">
                            <label for="venue_name">Tên Trung Tâm / Sảnh Tiệc</label>
                            <input type="text" name="venue_name" id="venue_name" value="{{ old('venue_name', 'Trung Tâm Tiệc Cưới Ngân Hà') }}" placeholder="Ví dụ: GEM Center - Sảnh Sol" maxlength="100">
                        </div>
                        <div class="mayhen_curated_field">
                            <label for="venue_address">Địa Chỉ Sảnh Tiệc</label>
                            <input type="text" name="venue_address" id="venue_address" value="{{ old('venue_address', 'Số 88 Trần Duy Hưng, Cầu Giấy, Hà Nội') }}" placeholder="Số nhà, tên đường, quận, thành phố" maxlength="255">
                        </div>
                    </div>
                </section>

            </div>

            {{-- CỘT PHẢI: LIVE MINI-CARD PREVIEW + TÓM TẮT + NÚT KHỞI TẠO --}}
            <aside class="mayhen_curated_form_aside">
                <div class="mayhen_curated_sticky_panel">

                    {{-- MÔ PHỎNG BÌA THIỆP TRỰC QUAN REALTIME --}}
                    <div class="mayhen_curated_mini_card" id="wizardMiniCard">
                        <div class="mini_card_frame">
                            <span class="mini_card_ceremony" id="miniCardCeremony">{{ $selectedCeremony }}</span>
                            <div class="mini_card_names">
                                <span id="miniCardGroom">{{ old('groom_name', 'Minh Tuấn') }}</span>
                                <em class="mini_card_amp">&amp;</em>
                                <span id="miniCardBride">{{ old('bride_name', 'Thu Hà') }}</span>
                            </div>
                            <div class="mini_card_divider"><span></span><i>✦</i><span></span></div>
                            <div class="mini_card_date" id="miniCardDate">{{ \Illuminate\Support\Carbon::parse($defaultDate)->format('d · m · Y') }}</div>
                            <div class="mini_card_venue" id="miniCardVenue">{{ old('venue_name', 'Trung Tâm Tiệc Cưới Ngân Hà') }}</div>
                        </div>
                    </div>

                    {{-- KHỐI TÓM TẮT THIẾT KẾ (DESIGN SUMMARY) --}}
                    <div class="mayhen_curated_summary_card" id="curatedSummaryCard">
                        <div class="summary_crest">✦ {{ $wizardBrandNameUpper }} &bull; THIỆP CƯỚI ONLINE ✦</div>
                        <h3 class="summary_title">Tóm Tắt Bản Thiết Kế Dành Riêng Cho Hai Bạn</h3>
                        <div class="summary_grid">
                            <div class="summary_item">
                                <span class="summary_label">Đôi Uyên Ương</span>
                                <strong class="summary_val" id="summaryCoupleText">Minh Tuấn &amp; Thu Hà</strong>
                            </div>
                            <div class="summary_item">
                                <span class="summary_label">Phong Cách</span>
                                <strong class="summary_val" id="summaryStyleText">Lãng Mạn &amp; Bay Bổng</strong>
                            </div>
                            <div class="summary_item">
                                <span class="summary_label">Tông Màu Chủ Đạo</span>
                                <strong class="summary_val" id="summaryPaletteText">Đỏ Rượu Vang &amp; Vàng Antique</strong>
                            </div>
                            <div class="summary_item">
                                <span class="summary_label">Quy Mô Nội Dung</span>
                                <strong class="summary_val" id="summaryLayoutText">7 Mục Tinh Gọn</strong>
                            </div>
                        </div>
                        <p class="summary_note">
                            Sau khi tạo xong, bạn có thể đổi mẫu thiệp, đổi màu, nhờ AI viết lại lời ngỏ hoặc chỉnh trực tiếp từng chi tiết ngay lập tức.
                        </p>

                        <div class="mayhen_curated_submit_bar">
                            <button type="submit" class="mayhen_curated_btn_generate" id="submitCuratedBtn">
                                <span class="btn_text">✦ Tạo Thiệp Của Chúng Mình ✦</span>
                                <span class="btn_sub">AI viết lời ngỏ &bull; {{ $wizardBrandName }} tự phối bố cục</span>
                            </button>
                        </div>
                    </div>

                </div>
            </aside>

        </form>

        {{-- =================================================================
             NỘI DUNG LANDING PAGE OPEN EDITORIAL — ÍT CARD, NHIỀU BOX ĐẸP DỄ DÙNG
             ================================================================= --}}
        <article class="mayhen_curated_seo_article mayhen_curated_seo_article--editorial" id="gioi-thieu-tao-thiep-ai" aria-label="Giới thiệu và hướng dẫn tạo thiệp cưới bằng AI">

            {{-- Mục lục đọc nhanh --}}
            <nav class="mayhen_curated_seo_toc" aria-label="Mục lục nội dung">
                <span class="mayhen_curated_seo_toc_label">Xem nhanh:</span>
                <a href="#tao-thiep-bang-ai-la-gi" class="mayhen_curated_seo_toc_link">Cơ chế hoạt động</a>
                <a href="#tinh-nang-noi-bat-ai" class="mayhen_curated_seo_toc_link">Tính năng nổi bật</a>
                <a href="#huong-dan-tao-thiep-ai" class="mayhen_curated_seo_toc_link">Hướng dẫn 4 bước</a>
                <a href="#vi-du-loi-moi-ai" class="mayhen_curated_seo_toc_link">Ví dụ lời mời</a>
                <a href="#so-sanh-cach-tao-thiep" class="mayhen_curated_seo_toc_link">So sánh cách làm</a>
                <a href="#so-sanh-mien-phi-va-ai" class="mayhen_curated_seo_toc_link">Bảng giá &amp; Quyền lợi</a>
                <a href="#quyen-rieng-tu-ai" class="mayhen_curated_seo_toc_link">Quyền riêng tư</a>
                <a href="#cau-hoi-thuong-gap-ai" class="mayhen_curated_seo_toc_link">Câu hỏi thường gặp</a>
            </nav>

            {{-- BOX 1: ĐỊNH NGHĨA & PHÂN TÁCH RÕ AI VS HỆ THỐNG MẪU (1 BOX LỚN 2 CỘT, KHÔNG ĐÓNG 4 CARD RỜI) --}}
            <section class="mayhen_curated_seo_section" id="tao-thiep-bang-ai-la-gi">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Minh bạch cơ chế sản phẩm</span>
                    <h2 class="mayhen_curated_seo_h2">Tạo Thiệp Cưới Bằng AI Là Gì Và Hoạt Động Như Thế Nào?</h2>
                    <p class="mayhen_curated_seo_lead">
                        <strong>Tạo thiệp cưới bằng AI</strong> trên {{ $wizardBrandName }} là mô hình kết hợp giữa <strong>trí tuệ nhân tạo soạn lời mời tiếng Việt</strong> và <strong>hệ thống chọn bố cục từ kho mẫu chuẩn</strong> — giúp bạn nhận ngay một tấm thiệp cưới điện tử tương tác (không chỉ là ảnh tĩnh) rồi tiếp tục chỉnh sửa trọn vẹn trong Studio.
                    </p>
                </div>

                <div class="mayhen_curated_box mayhen_curated_box--split">
                    <div class="mayhen_curated_box_col">
                        <span class="mayhen_curated_box_tag">01 &bull; Phần AI Đảm Nhiệm</span>
                        <h3 class="mayhen_curated_seo_h3">Soạn lời ngỏ &amp; lời mời theo đúng ngữ cảnh</h3>
                        <ul class="mayhen_curated_clean_list">
                            <li>Tự động viết lời ngỏ, lời mời và gợi ý tiêu đề tiếng Việt tự nhiên dựa trên tên cô dâu chú rể, loại nghi lễ (Lễ Thành Hôn, Lễ Vu Quy, Lễ Tân Hôn, Tiệc Báo Hỷ) và phong cách bạn chọn.</li>
                            <li>Hỗ trợ yêu cầu AI viết lại lời mời theo sắc thái khác mà không làm mất ngày cưới, địa điểm hay ảnh đã tải.</li>
                            <li><strong>Nguyên tắc kiểm soát:</strong> AI không tự thay đổi tên, ngày giờ, địa chỉ bạn nhập và không tự bịa câu chuyện cá nhân hay vẽ ảnh cưới thay thế ảnh thật của hai bạn.</li>
                        </ul>
                    </div>
                    <div class="mayhen_curated_box_col">
                        <span class="mayhen_curated_box_tag">02 &bull; Phần Hệ Thống Mẫu &amp; Studio Đảm Nhiệm</span>
                        <h3 class="mayhen_curated_seo_h3">Tự phối bố cục chuẩn &amp; mở rộng chỉnh sửa tự do</h3>
                        <ul class="mayhen_curated_clean_list">
                            <li>Tự động lựa chọn mẫu thiết kế tương thích từ hệ thống mẫu chuẩn theo <strong>4 phong cách</strong> và <strong>5 bảng màu</strong> đã kiểm duyệt hiển thị trên điện thoại.</li>
                            <li>Cập nhật khung xem trước bìa thiệp cục bộ tức thì ngay khi bạn gõ tên hoặc đổi màu (không gọi AI thừa cho từng ký tự).</li>
                            <li>Chuyển sang Studio chỉnh sửa để đổi mẫu khác không mất dữ liệu, tải album ảnh cưới, chọn nhạc nền, ghim Google Maps, bật RSVP và hộp mừng cưới mã QR.</li>
                        </ul>
                    </div>
                </div>
            </section>

            {{-- PHẦN 2: DẢI MỞ 2 CỘT HAIRLINE — KHÔNG ĐÓNG 6 CARD RỜI --}}
            <section class="mayhen_curated_seo_section" id="tinh-nang-noi-bat-ai">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Năng lực thực tế đã xác minh</span>
                    <h2 class="mayhen_curated_seo_h2">AI Tạo Thiệp Cưới {{ $wizardBrandName }} Có Những Tính Năng Gì?</h2>
                    <p class="mayhen_curated_seo_lead">
                        Toàn bộ tiện ích được thiết kế xoay quanh nhu cầu thực tế của đám cưới Việt Nam — gọn gàng, minh bạch và dễ tinh chỉnh trên cả điện thoại lẫn máy tính.
                    </p>
                </div>

                <div class="mayhen_curated_open_strip">
                    <div class="mayhen_curated_open_item">
                        <span class="mayhen_curated_open_num">01</span>
                        <div>
                            <h3 class="mayhen_curated_seo_h3">4 Phong cách thiết kế &amp; 5 Bảng màu cưới</h3>
                            <p class="mayhen_curated_seo_text">Lựa chọn giữa Lãng Mạn &amp; Bay Bổng, Tối Giản &amp; Hiện Đại, Tạp Chí &amp; Thời Thượng hoặc Truyền Thống &amp; Chuẩn Mực; phối đồng bộ 5 bảng màu (Đỏ Rượu Vang, Hồng Tro &amp; Champagne, Xanh Xô Thơm, Xanh Hoàng Gia, Nâu Hổ Phách).</p>
                        </div>
                    </div>
                    <div class="mayhen_curated_open_item">
                        <span class="mayhen_curated_open_num">02</span>
                        <div>
                            <h3 class="mayhen_curated_seo_h3">Cấu trúc linh hoạt 7 mục tinh gọn hoặc 10 mục tương tác</h3>
                            <p class="mayhen_curated_seo_text">Bản 7 mục gồm Trang bìa, Lời ngỏ, Gia đình hai bên, Đếm ngược &amp; Lịch tháng, Địa điểm &amp; Bản đồ, Lịch trình lễ cưới và Album 10 ảnh; bản 10 mục bổ sung Quy định trang phục, Hộp mừng cưới QR, Sổ ký tên, Xác nhận tham dự (RSVP) và Sổ lời chúc.</p>
                        </div>
                    </div>
                    <div class="mayhen_curated_open_item">
                        <span class="mayhen_curated_open_num">03</span>
                        <div>
                            <h3 class="mayhen_curated_seo_h3">Đổi mẫu 1 chạm &amp; chỉnh sửa không mất dữ liệu</h3>
                            <p class="mayhen_curated_seo_text">Sau khi khởi tạo, bạn có thể đổi sang mẫu khác cùng phong cách, đổi tông màu hoặc yêu cầu AI viết lại lời ngỏ mà vẫn giữ nguyên tên tuổi, ngày giờ, địa chỉ và ảnh cưới đã nhập.</p>
                        </div>
                    </div>
                    <div class="mayhen_curated_open_item">
                        <span class="mayhen_curated_open_num">04</span>
                        <div>
                            <h3 class="mayhen_curated_seo_h3">Hỗ trợ đủ 4 nghi lễ cưới Việt &amp; tách thiệp 2 nhà</h3>
                            <p class="mayhen_curated_seo_text">Phân biệt rõ Lễ Thành Hôn, Lễ Vu Quy, Lễ Tân Hôn và Tiệc Báo Hỷ, kèm mục điền thông tin song thân tùy chọn; Gói Pro hỗ trợ tách riêng 2 đường dẫn độc lập cho Nhà Trai và Nhà Gái.</p>
                        </div>
                    </div>
                    <div class="mayhen_curated_open_item">
                        <span class="mayhen_curated_open_num">05</span>
                        <div>
                            <h3 class="mayhen_curated_seo_h3">Thiệp tương tác đầy đủ — không chỉ là một tấm ảnh</h3>
                            <p class="mayhen_curated_seo_text">Khách mời mở trực tiếp trên trình duyệt Zalo không cần tải ứng dụng, xem lịch trình, bấm mở chỉ đường Google Maps, gửi xác nhận tham dự (RSVP), viết lời chúc và quét mã QR mừng cưới (0% phí trung gian).</p>
                        </div>
                    </div>
                    <div class="mayhen_curated_open_item">
                        <span class="mayhen_curated_open_num">06</span>
                        <div>
                            <h3 class="mayhen_curated_seo_h3">Chủ động kiểm tra &amp; xuất bản trong Studio</h3>
                            <p class="mayhen_curated_seo_text">Thiệp tạo xong luôn ở trạng thái bản nháp riêng tư để bạn thay ảnh cưới, chọn nhạc nền, rà soát chính tả và chỉ chia sẻ công khai khi bạn sẵn sàng.</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- BOX 3: HƯỚNG DẪN 4 BƯỚC & THỜI GIAN TẠO THIỆP THỰC TẾ --}}
            <section class="mayhen_curated_seo_section" id="huong-dan-tao-thiep-ai">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Quy trình thực tế trên biểu mẫu</span>
                    <h2 class="mayhen_curated_seo_h2">Hướng Dẫn 4 Bước Tạo Thiệp Cưới Bằng AI Nhanh Gọn Trên Điện Thoại &amp; Máy Tính</h2>
                    <p class="mayhen_curated_seo_lead">
                        Toàn bộ thao tác <strong>tạo thiệp cưới nhanh</strong> diễn ra ngay tại khung khởi tạo phía trên, kết nối liền mạch sang bản xem trước và Studio chỉnh sửa:
                    </p>
                </div>

                <div class="mayhen_curated_box">
                    <ol class="mayhen_curated_steps_clean">
                        <li>
                            <strong>Bước 1 — Nhập tên cô dâu, chú rể và chọn loại hôn lễ:</strong>
                            Điền tên Chú rể, Cô dâu và chọn đúng nghi lễ (Lễ Thành Hôn, Lễ Vu Quy, Lễ Tân Hôn hoặc Tiệc Báo Hỷ). Mục <em>Hai Bên Gia Đình (Song thân)</em> là tùy chọn, có thể điền ngay hoặc bổ sung sau trong Studio.
                        </li>
                        <li>
                            <strong>Bước 2 — Chọn 1 trong 4 phong cách thiết kế:</strong>
                            Chọn phong cách phù hợp với bộ ảnh cưới của hai bạn (Lãng Mạn, Tối Giản, Tạp Chí hoặc Truyền Thống) để hệ thống gợi ý đúng mẫu tương thích và giọng văn lời mời.
                        </li>
                        <li>
                            <strong>Bước 3 — Chọn bảng màu và quy mô 7 hoặc 10 mục:</strong>
                            Chọn 1 trong 5 tông màu chủ đạo và quyết định dùng bản 7 mục tinh gọn hay 10 mục đầy đủ tương tác; khung bìa thu nhỏ bên cạnh cập nhật cục bộ ngay lập tức.
                        </li>
                        <li>
                            <strong>Bước 4 — Điền thời gian, sảnh tiệc, khởi tạo và hoàn thiện trong Studio:</strong>
                            Nhập ngày cưới, giờ tiệc, tên sảnh và địa chỉ rồi bấm <em>Tạo Thiệp Của Chúng Mình</em> (yêu cầu đăng nhập tài khoản Gói Plus/Pro). Sau khi AI tạo bản nháp, bạn kiểm tra lại toàn bộ thông tin, tải ảnh cưới thật, chọn nhạc nền rồi mới xuất bản link gửi Zalo.
                        </li>
                    </ol>

                    <div class="mayhen_curated_box_note">
                        <strong>Tạo thiệp cưới bằng AI mất bao lâu?</strong> Phần xem trước bìa cập nhật tức thì khi bạn nhập liệu; bước AI soạn lời ngỏ và dựng bản nháp thường hoàn tất trong thời gian ngắn tùy tải hệ thống; phần thời gian còn lại phụ thuộc vào việc bạn chọn ảnh cưới, bổ sung bản đồ và rà soát kỹ tên hai họ trước khi gửi khách mời.
                    </div>
                </div>
            </section>

            {{-- BOX 4: VÍ DỤ LỜI MỜI CƯỚI 4 GIỌNG VĂN (CÓ NÚT SAO CHÉP 1 CHẠM) --}}
            <section class="mayhen_curated_seo_section" id="vi-du-loi-moi-ai">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Ví dụ minh họa biên tập &bull; Cùng 1 dữ liệu đầu vào</span>
                    <h2 class="mayhen_curated_seo_h2">Lời Mời Cưới Cá Nhân Hóa Theo Từng Giọng Văn Khác Nhau</h2>
                    <p class="mayhen_curated_seo_lead">
                        Từ cùng một bộ dữ liệu minh họa (<em>Minh Tuấn &amp; Thu Hà — Lễ Thành Hôn</em>), lời mời có thể được thể hiện theo nhiều sắc thái khác nhau tùy phong cách buổi tiệc. Bạn có thể bấm sao chép để tham khảo ngay:
                    </p>
                </div>

                <div class="mayhen_curated_box mayhen_curated_box--wordings">
                    @foreach($sampleWordings as $wIdx => $wItem)
                        <div class="mayhen_curated_wording_row">
                            <div class="mayhen_curated_wording_meta">
                                <strong>{{ $wItem['tone'] }}</strong>
                                <span>{{ $wItem['badge'] }}</span>
                            </div>
                            <blockquote class="mayhen_curated_wording_quote">“{{ $wItem['text'] }}”</blockquote>
                            <button type="button" class="mayhen_curated_copy_btn" data-curated-copy-wording="{{ $wItem['text'] }}" data-wording-tone="{{ $wItem['tone'] }}">Sao chép</button>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- BOX 5: BẢNG SO SÁNH KHÁCH QUAN 4 CÁCH TẠO THIỆP --}}
            <section class="mayhen_curated_seo_section" id="so-sanh-cach-tao-thiep">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Góc nhìn khách quan</span>
                    <h2 class="mayhen_curated_seo_h2">Nên Tạo Thiệp Cưới Bằng AI Hay Tự Thiết Kế?</h2>
                    <p class="mayhen_curated_seo_lead">
                        Mỗi phương pháp làm thiệp phù hợp với một mục đích khác nhau — bảng dưới đây giúp bạn so sánh rõ sự khác biệt giữa thiệp ảnh tĩnh và thiệp điện tử tương tác:
                    </p>
                </div>

                <div class="mayhen_curated_box mayhen_curated_box--table">
                    <div class="mayhen_curated_table_wrap">
                        <table class="mayhen_curated_table">
                            <caption>So sánh 4 hình thức tạo thiệp cưới phổ biến hiện nay</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Tiêu chí</th>
                                    <th scope="col">AI tạo ảnh tĩnh</th>
                                    <th scope="col">Tự chỉnh mẫu có sẵn (0đ)</th>
                                    <th scope="col">AI + Studio tương tác ({{ $wizardBrandName }})</th>
                                    <th scope="col">Thuê thiết kế riêng</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <th scope="row">Định dạng đầu ra</th>
                                    <td>File ảnh tĩnh (PNG/JPG)</td>
                                    <td>Link thiệp điện tử tương tác</td>
                                    <td>Link thiệp điện tử tương tác</td>
                                    <td>File in ấn hoặc web riêng</td>
                                </tr>
                                <tr>
                                    <th scope="row">AI viết lời mời tiếng Việt</th>
                                    <td>Không hoặc cần tự viết prompt</td>
                                    <td>Tự nhập hoặc dùng mẫu sẵn</td>
                                    <td>Tự soạn theo phong cách &amp; nghi lễ</td>
                                    <td>Chỉnh theo trao đổi với designer</td>
                                </tr>
                                <tr>
                                    <th scope="row">Bản đồ, RSVP, nhạc nền, QR</th>
                                    <td>Không hỗ trợ</td>
                                    <td>Có sẵn theo quyền lợi gói</td>
                                    <td>Đầy đủ trong bản 10 mục</td>
                                    <td>Phụ thuộc gói thuê web</td>
                                </tr>
                                <tr>
                                    <th scope="row">Chỉnh sửa sau khi tạo</th>
                                    <td>Khó sửa chữ tiếng Việt trên ảnh</td>
                                    <td>Sửa trực tiếp trong Studio</td>
                                    <td>Đổi mẫu, viết lại AI &amp; sửa trong Studio</td>
                                    <td>Phụ thuộc lượt chỉnh với designer</td>
                                </tr>
                                <tr>
                                    <th scope="row">Mức độ phù hợp</th>
                                    <td>Tìm ý tưởng hình ảnh minh họa</td>
                                    <td>Cặp đôi muốn tự tạo miễn phí 0đ</td>
                                    <td>Cặp đôi bận rộn muốn làm nhanh &amp; đẹp</td>
                                    <td>Cần bản thiết kế độc quyền riêng biệt</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            {{-- BOX 6: BẢNG GIÁ & QUYỀN LỢI 4 GÓI ĐỒNG BỘ TRỰC TIẾP TỪ HỆ THỐNG --}}
            <section class="mayhen_curated_seo_section" id="so-sanh-mien-phi-va-ai">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Minh bạch giá &amp; quyền lợi thực tế</span>
                    <h2 class="mayhen_curated_seo_h2">Tạo Thiệp Cưới Bằng AI Tại {{ $wizardBrandName }} Giá Bao Nhiêu?</h2>
                    <p class="mayhen_curated_seo_lead">
                        Bạn luôn có thể tự tạo thiệp cưới miễn phí 0đ từ kho mẫu có sẵn (Gói Free &amp; Premium). Công cụ <strong>Tạo Thiệp Cưới Bằng AI</strong> được mở khóa từ <strong>Gói Plus (99.000đ)</strong> và <strong>Gói Pro (199.000đ)</strong> — đồng bộ hoàn toàn với <a href="{{ route('pricing') }}" class="mayhen_curated_inline_link" data-curated-track-pricing="intro">Bảng giá chính thức</a>:
                    </p>
                </div>

                <div class="mayhen_curated_box mayhen_curated_box--table">
                    <div class="mayhen_curated_table_wrap">
                        <table class="mayhen_curated_table">
                            <caption>So sánh quyền lợi 4 gói thiệp cưới online trên {{ $wizardBrandName }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Gói dịch vụ</th>
                                    <th scope="col">Chi phí</th>
                                    <th scope="col">Số thiệp &amp; Thời hạn</th>
                                    <th scope="col">Tạo Thiệp Bằng AI</th>
                                    <th scope="col">Tiện ích nổi bật</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <th scope="row">Free (Khách)</th>
                                    <td><strong>0đ</strong></td>
                                    <td>{{ $planRules['free']['max_invitations'] ?? 1 }} thiệp &bull; {{ $planRules['free']['duration_months'] ?? 3 }} tháng</td>
                                    <td>Xem trước bìa cục bộ</td>
                                    <td>Tự chọn mẫu miễn phí, chia sẻ link Zalo</td>
                                </tr>
                                <tr>
                                    <th scope="row">Premium (Đăng nhập)</th>
                                    <td><strong>0đ</strong></td>
                                    <td>{{ $planRules['premium']['max_invitations'] ?? 3 }} thiệp &bull; {{ $planRules['premium']['duration_months'] ?? 3 }} tháng</td>
                                    <td>Xem trước bìa cục bộ</td>
                                    <td>Lưu thiệp vào tài khoản, quản lý bản nháp</td>
                                </tr>
                                <tr class="is-highlight-row">
                                    <th scope="row">Plus</th>
                                    <td><strong>99.000đ</strong></td>
                                    <td>{{ $planRules['plus']['max_invitations'] ?? 10 }} thiệp &bull; {{ $planRules['plus']['duration_months'] ?? 6 }} tháng</td>
                                    <td><strong>Mở khóa đầy đủ</strong></td>
                                    <td>AI viết lời mời, phối mẫu, 10 mục tương tác, RSVP, QR 0% phí</td>
                                </tr>
                                <tr class="is-highlight-row">
                                    <th scope="row">Pro</th>
                                    <td><strong>199.000đ</strong></td>
                                    <td>{{ $planRules['pro']['max_invitations'] ?? 30 }} thiệp &bull; {{ $planRules['pro']['duration_months'] ?? 12 }} tháng</td>
                                    <td><strong>Mở khóa đầy đủ</strong></td>
                                    <td>Trọn kho mẫu cao cấp, tách 2 link Nhà Trai &amp; Nhà Gái, ưu tiên hỗ trợ</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mayhen_curated_box_actions">
                        <a href="{{ route('templates.index') }}" class="mayhen_curated_seo_btn_outline">Tự chọn mẫu miễn phí 0đ &rarr;</a>
                        <a href="{{ route('pricing') }}" class="mayhen_curated_seo_btn_primary" data-curated-track-pricing="table">Xem chi tiết bảng giá &rarr;</a>
                    </div>
                </div>
            </section>

            {{-- BOX 7: QUYỀN RIÊNG TƯ & XỬ LÝ DỮ LIỆU AI --}}
            <section class="mayhen_curated_seo_section" id="quyen-rieng-tu-ai">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">An toàn dữ liệu ngày cưới</span>
                    <h2 class="mayhen_curated_seo_h2">Thông Tin Đám Cưới Được AI Xử Lý Như Thế Nào?</h2>
                </div>

                <div class="mayhen_curated_box mayhen_curated_box--split">
                    <div class="mayhen_curated_box_col">
                        <span class="mayhen_curated_box_tag">Dữ liệu tối thiểu gửi tới AI</span>
                        <ul class="mayhen_curated_clean_list">
                            <li>Chỉ gửi các thông tin hiển thị cần thiết để soạn lời mời (tên cô dâu chú rể, loại nghi lễ, phong cách, tông màu).</li>
                            <li><strong>Không gửi sang AI:</strong> email tài khoản, số điện thoại cá nhân, số tài khoản ngân hàng, mã QR mừng cưới hay danh sách khách mời của bạn.</li>
                        </ul>
                    </div>
                    <div class="mayhen_curated_box_col">
                        <span class="mayhen_curated_box_tag">Kiểm soát bản nháp &amp; xuất bản</span>
                        <ul class="mayhen_curated_clean_list">
                            <li>Bản nháp tạo từ AI thuộc quyền quản lý riêng của tài khoản bạn, không tự động công khai hay gắn vào danh mục tìm kiếm khi bạn chưa xác nhận xuất bản.</li>
                            <li>Bạn có thể chỉnh sửa toàn bộ nội dung hoặc xóa thiệp bất cứ lúc nào. Chi tiết tại <a href="{{ route('privacy') }}" class="mayhen_curated_inline_link">Chính sách bảo mật</a>.</li>
                        </ul>
                    </div>
                </div>
            </section>

            {{-- PHẦN 8: 10 CÂU HỎI THƯỜNG GẶP (ĐỒNG BỘ 100% JSON-LD FAQPage) --}}
            <section class="mayhen_curated_seo_section" id="cau-hoi-thuong-gap-ai">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Giải đáp trực tiếp</span>
                    <h2 class="mayhen_curated_seo_h2">Câu Hỏi Thường Gặp Khi Tạo Thiệp Cưới Bằng AI</h2>
                    <p class="mayhen_curated_seo_lead">
                        Những thắc mắc thực tế nhất về cơ chế AI, chi phí, chỉnh sửa sau khi tạo và bảo mật dữ liệu trên {{ $wizardBrandName }}.
                    </p>
                </div>

                <div class="mayhen_curated_seo_faq_list">
                    @foreach($seoFaqs as $faqIndex => $faqItem)
                        <details class="mayhen_curated_seo_faq_item" data-curated-faq="{{ $faqIndex + 1 }}" @if($faqIndex === 0) open @endif>
                            <summary class="mayhen_curated_seo_faq_q">
                                <span>{{ $faqItem['question'] }}</span>
                                <span class="mayhen_curated_seo_faq_icon" aria-hidden="true">+</span>
                            </summary>
                            <div class="mayhen_curated_seo_faq_a">
                                <p>{{ $faqItem['answer'] }}</p>
                            </div>
                        </details>
                    @endforeach
                </div>
            </section>

            {{-- DẢI LIÊN KẾT HỆ SINH THÁI GỌN GÀNG (KHÔNG ĐÓNG CARD DÀY) --}}
            <section class="mayhen_curated_seo_section" id="he-sinh-thai-may-hen">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Công cụ liên quan trên {{ $wizardBrandName }}</span>
                    <h2 class="mayhen_curated_seo_h2">Khám Phá Thêm Tiện Ích Chuẩn Bị Ngày Cưới</h2>
                </div>
                <div class="mayhen_curated_eco_links_strip">
                    <a href="{{ route('templates.index') }}" class="mayhen_curated_eco_pill">Kho mẫu thiệp cưới online &rarr;</a>
                    <a href="{{ route('event_invitations.index') }}" class="mayhen_curated_eco_pill">Thiệp mời sự kiện &amp; lễ hội &rarr;</a>
                    <a href="{{ route('services') }}" class="mayhen_curated_eco_pill">Dịch vụ in thiệp cưới giấy &rarr;</a>
                    <a href="{{ route('wedding.dates.index') }}" class="mayhen_curated_eco_pill">Xem ngày cưới đẹp &rarr;</a>
                    <a href="{{ route('wedding.planner.index') }}" class="mayhen_curated_eco_pill">Lập kế hoạch đám cưới 3D &rarr;</a>
                    <a href="{{ route('blog.index') }}" class="mayhen_curated_eco_pill">Cẩm nang cưới hỏi &rarr;</a>
                </div>
            </section>

            {{-- BOX CTA CUỐI TRANG --}}
            <section class="mayhen_curated_seo_cta_box" aria-label="Bắt đầu tạo thiệp cưới ngay">
                <div class="mayhen_curated_seo_cta_copy">
                    <h2 class="mayhen_curated_seo_cta_title">Bắt Đầu Tạo Thiệp Cưới Bằng AI Cùng {{ $wizardBrandName }}</h2>
                    <p class="mayhen_curated_seo_cta_desc">
                        Quay lên khung khởi tạo ở đầu trang để thử phối phong cách, bảng màu và xem trước bìa thiệp ngay lập tức, hoặc khám phá kho mẫu tự tạo miễn phí 0đ.
                    </p>
                </div>
                <div class="mayhen_curated_seo_cta_actions">
                    <a href="#step-couple" class="mayhen_curated_seo_cta_primary">✦ Tạo Thiệp Bằng AI</a>
                    <a href="{{ route('templates.index') }}" class="mayhen_curated_seo_cta_secondary">Tự Chọn Mẫu Miễn Phí</a>
                    <a href="{{ route('pricing') }}" class="mayhen_curated_seo_cta_secondary" data-curated-track-pricing="footer_cta">Xem Bảng Giá</a>
                </div>
            </section>

        </article>

    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset_v('assets/client/js/pages/curated-wizard.js') }}"></script>
@endpush

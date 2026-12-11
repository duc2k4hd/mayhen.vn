@extends('client.layouts.master')

@php
    $wizardBrandName = \App\Models\PlatformSetting::getBrandName();
    $wizardBrandNameUpper = \App\Models\PlatformSetting::getBrandNameUpper();
    $defaultDate = old('wedding_date', now()->addMonths(2)->format('Y-m-d'));
    $selectedStyle = old('style', 'romantic');
    $selectedPalette = old('palette', 'ruby');
    $selectedCeremony = old('ceremony_type', 'Lễ Thành Hôn');
    $selectedPartyTime = old('party_time', '18:00');
    $selectedLayoutMode = old('layout_mode', 'curated_7');
    $curatedCanonicalUrl = route('curated.create');
    $seoFaqs = [
        [
            'question' => 'Tạo thiệp cưới bằng AI trên ' . $wizardBrandName . ' mất bao lâu và có cần biết thiết kế không?',
            'answer' => 'Bạn không cần biết thiết kế hay phần mềm đồ họa. Chỉ cần điền tên cô dâu chú rể, ngày giờ tổ chức, địa điểm tiệc cưới, rồi chọn phong cách và bảng màu yêu thích — hệ thống sẽ tự viết lời mời và hoàn thiện bố cục thiệp trong khoảng 30 giây.',
        ],
        [
            'question' => 'Tôi có thể tạo thiệp mời cưới nhanh miễn phí không? Tính năng AI dùng với gói nào?',
            'answer' => 'Bạn hoàn toàn có thể tự tạo thiệp cưới online miễn phí 0đ từ kho mẫu có sẵn của ' . $wizardBrandName . ', xem thử và gửi link cho khách mời mà không bị chèn quảng cáo. Riêng công cụ Tạo Thiệp Cưới Bằng AI (AI viết lời ngỏ riêng, tự động phối mẫu và đổi nhanh chỉ với 1 chạm) thuộc quyền lợi Gói Plus (99.000đ) và Gói Pro (199.000đ), thanh toán một lần duy nhất cho cả lễ cưới.',
        ],
        [
            'question' => 'Sau khi làm thiệp bằng AI xong, tôi có thể đổi mẫu, sửa chữ hay thay ảnh cưới của mình không?',
            'answer' => 'Có. Ngay sau khi AI dựng xong thiệp mẫu, bạn có thể bấm đổi sang mẫu thiệp khác cùng phong cách, thử đổi sang bảng màu khác, nhờ AI viết lại lời mời theo giọng văn mới, hoặc chuyển sang trình chỉnh sửa để tải ảnh cưới, đổi nhạc nền và chỉnh từng câu chữ theo ý mình.',
        ],
        [
            'question' => 'Thiệp cưới online tạo xong gửi qua Zalo, Facebook hay tin nhắn có dễ xem trên điện thoại không?',
            'answer' => 'Mọi tấm thiệp trên ' . $wizardBrandName . ' đều được thiết kế ưu tiên màn hình điện thoại. Khi bạn gửi đường dẫn qua Zalo, Messenger hoặc tin nhắn SMS, khách mời chỉ cần chạm vào link là mở xem mượt mà, xem được hình ảnh, bản đồ chỉ đường tới sảnh tiệc và bấm xác nhận tham dự ngay.',
        ],
        [
            'question' => 'Tiền mừng cưới qua mã QR trên thiệp có mất phí trung gian không?',
            'answer' => 'Hoàn toàn không. Khi bạn bật mục hộp mừng cưới, mã QR ngân hàng sẽ chuyển thẳng 100% vào số tài khoản chính chủ của cô dâu hoặc chú rể. ' . $wizardBrandName . ' không giữ hộ tiền và không thu bất kỳ khoản phí giao dịch nào.',
        ],
        [
            'question' => 'Nhà trai và nhà gái tổ chức hai ngày hoặc hai địa điểm khác nhau thì xử lý thế nào?',
            'answer' => 'Khi điền thông tin ban đầu, bạn có thể chọn đúng loại lễ như Lễ Thành Hôn, Lễ Vu Quy, Lễ Tân Hôn hoặc Tiệc Báo Hỷ. Với Gói Pro, bạn còn có thể tách riêng 2 đường dẫn thiệp độc lập cho nhà trai và nhà gái để khách mỗi bên xem đúng ngày giờ và địa chỉ sảnh tiệc của mình.',
        ],
    ];
@endphp

@section('title', 'Tạo Thiệp Cưới Bằng AI, Tạo Thiệp Mời Cưới Nhanh Miễn Phí')
@section('meta_description', 'Tạo thiệp cưới bằng AI và làm thiệp mời cưới nhanh trên ' . $wizardBrandName . ' trong 30 giây. Tự viết lời mời tinh tế, phối màu đẹp, sẵn bản đồ và gửi Zalo dễ dàng.')
@section('meta_keywords', 'tạo thiệp cưới bằng AI, tạo thiệp bằng AI, tạo thiệp cưới nhanh, làm thiệp bằng AI, tạo thiệp mời cưới nhanh miễn phí, tạo thiệp cưới tự động, thiệp cưới online, ' . mb_strtolower($wizardBrandName, 'UTF-8'))
@section('canonical', $curatedCanonicalUrl)

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            '@id' => $curatedCanonicalUrl . '#breadcrumb',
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
                    'name' => 'Tạo Thiệp Cưới Bằng AI',
                    'item' => $curatedCanonicalUrl,
                ],
            ],
        ],
        [
            '@type' => 'WebApplication',
            '@id' => $curatedCanonicalUrl . '#webapp',
            'name' => 'Tạo Thiệp Cưới Bằng AI, Tạo Thiệp Mời Cưới Nhanh Miễn Phí — ' . $wizardBrandName,
            'url' => $curatedCanonicalUrl,
            'applicationCategory' => 'LifestyleApplication',
            'operatingSystem' => 'iOS, Android, Windows, macOS',
            'inLanguage' => 'vi-VN',
            'description' => 'Công cụ tạo thiệp cưới bằng AI và làm thiệp mời cưới nhanh trực tuyến trên ' . $wizardBrandName . '. Tự động viết lời mời, gợi ý bố cục theo 4 phong cách và 5 bảng màu, tích hợp lịch đếm ngược, bản đồ chỉ đường, xác nhận tham dự và mã QR mừng cưới.',
            'provider' => [
                '@type' => 'Organization',
                'name' => $wizardBrandName,
                'url' => route('home'),
            ],
            'offers' => [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'VND',
                'lowPrice' => '0',
                'highPrice' => '199000',
                'offerCount' => '4',
            ],
            'featureList' => [
                'Tự động viết lời mời và câu chuyện tình yêu bằng AI theo phong cách đã chọn',
                '4 phong cách thiết kế và 5 bảng màu cưới hài hòa',
                'Xem trước bìa thiệp trực tiếp ngay khi nhập tên và ngày cưới',
                'Lựa chọn 7 mục tinh gọn hoặc 10 mục đầy đủ có xác nhận tham dự và mã QR mừng cưới',
                'Tích hợp lịch tháng, đồng hồ đếm ngược, chỉ đường Google Maps và chia sẻ nhanh qua Zalo',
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
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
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
                        Tạo Thiệp Cưới Bằng AI — Tạo Thiệp Mời Cưới Nhanh &amp; Độc Bản
                    </h1>

                    <p class="mayhen_curated_subtitle">
                        Chỉ cần nhập tên đôi uyên ương, chọn phong cách và tông màu — trợ lý AI viết lời mời chân thành, {{ $wizardBrandName }} tự phối bố cục tinh tế trong <strong>30 giây</strong>.
                    </p>

                    <div class="mayhen_curated_hero_metrics" aria-label="Thông số nổi bật">
                        <div class="mayhen_curated_hero_metric">
                            <strong>30 Giây</strong>
                            <span>Hoàn thiện bố cục</span>
                        </div>
                        <div class="mayhen_curated_hero_metric">
                            <strong>4 &times; 5</strong>
                            <span>Phong cách &amp; Màu</span>
                        </div>
                        <div class="mayhen_curated_hero_metric">
                            <strong>Độc Bản</strong>
                            <span>AI viết lời mời</span>
                        </div>
                    </div>

                    {{-- Thanh bước nhanh (Quick Step Pills) --}}
                    <nav class="mayhen_curated_step_pills" aria-label="Các bước tạo thiệp">
                        <a href="#step-couple" class="step_pill is-active"><span class="step_pill_dot">1</span> Đôi uyên ương</a>
                        <a href="#step-style" class="step_pill"><span class="step_pill_dot">2</span> Phong cách</a>
                        <a href="#step-palette" class="step_pill"><span class="step_pill_dot">3</span> Bảng màu</a>
                        <a href="#step-event" class="step_pill"><span class="step_pill_dot">4</span> Thời gian &amp; Sảnh</a>
                        <a href="#huong-dan-tao-thiep-ai" class="step_pill"><span class="step_pill_dot">?</span> Hướng dẫn chi tiết</a>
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
                            <span class="mayhen_curated_core_sub">Tự Phối 30s</span>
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
                    <span class="mayhen_curated_upgrade_gate_badge">✦ Quyền Lợi Gói Plus &amp; Pro</span>
                    <h2 class="mayhen_curated_upgrade_gate_title">Nâng cấp Gói Plus để mở khóa Tạo Thiệp Tự Động AI</h2>
                    <p class="mayhen_curated_upgrade_gate_desc">
                        Tài khoản hiện tại của bạn đang ở hạng <strong>{{ $currentPlanLabel ?? 'Thành viên' }}</strong>. Bạn có thể <a href="{{ route('templates.index') }}" class="mayhen_curated_inline_link">tạo thiệp cưới miễn phí từ kho mẫu có sẵn</a>, hoặc mở khóa công cụ làm thiệp bằng AI tự phối bố cục và viết lời ngỏ thông minh với <strong>Gói Plus (99.000đ)</strong> và <strong>Gói Pro (199.000đ)</strong> — chỉ thanh toán 1 lần duy nhất.
                    </p>
                </div>
                <div class="mayhen_curated_upgrade_gate_actions">
                    <a href="{{ route('checkout.show', 'plus') }}" class="mayhen_curated_upgrade_btn_primary">Nâng Cấp Gói Plus (99k) →</a>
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
             NỘI DUNG BÀI VIẾT LANDING PAGE CHUẨN SEO — THÂN THIỆN & DỄ ĐỌC
             ================================================================= --}}
        <article class="mayhen_curated_seo_article" id="gioi-thieu-tao-thiep-ai" aria-label="Giới thiệu và hướng dẫn tạo thiệp cưới bằng AI">

            {{-- Mục lục đọc nhanh --}}
            <nav class="mayhen_curated_seo_toc" aria-label="Mục lục nội dung">
                <span class="mayhen_curated_seo_toc_label">Xem nhanh:</span>
                <a href="#tao-thiep-bang-ai-la-gi" class="mayhen_curated_seo_toc_link">Tạo thiệp bằng AI là gì?</a>
                <a href="#tinh-nang-noi-bat-ai" class="mayhen_curated_seo_toc_link">Tính năng nổi bật</a>
                <a href="#huong-dan-tao-thiep-ai" class="mayhen_curated_seo_toc_link">Hướng dẫn 4 bước</a>
                <a href="#so-sanh-mien-phi-va-ai" class="mayhen_curated_seo_toc_link">Miễn phí &amp; Gói AI</a>
                <a href="#he-sinh-thai-may-hen" class="mayhen_curated_seo_toc_link">{{ $wizardBrandName }} có những gì?</a>
                <a href="#cau-hoi-thuong-gap-ai" class="mayhen_curated_seo_toc_link">Câu hỏi thường gặp</a>
            </nav>

            {{-- PHẦN 1: GIỚI THIỆU DỄ HIỂU --}}
            <section class="mayhen_curated_seo_section" id="tao-thiep-bang-ai-la-gi">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Giải pháp chuẩn bị lễ cưới hiện đại</span>
                    <h2 class="mayhen_curated_seo_h2">Tạo Thiệp Cưới Bằng AI Là Gì? Vì Sao Nhiều Cặp Đôi Chọn Làm Thiệp Cưới Nhanh Online?</h2>
                    <p class="mayhen_curated_seo_lead">
                        Chuẩn bị đám cưới có rất nhiều đầu việc cần lo toan — từ chọn ngày lành, đặt tiệc, chụp ảnh cho tới lên danh sách mời khách. Thay vì phải tự căn chỉnh từng dòng chữ hay loay hoay chọn màu sắc cả buổi tối, công cụ <strong>tạo thiệp cưới bằng AI</strong> trên {{ $wizardBrandName }} giúp bạn hoàn thiện một tấm thiệp cưới online trang nhã chỉ sau vài bước điền thông tin cơ bản.
                    </p>
                </div>

                <div class="mayhen_curated_seo_benefits_grid">
                    <div class="mayhen_curated_seo_benefit_card">
                        <div class="mayhen_curated_seo_icon_badge" aria-hidden="true">⚡</div>
                        <h3 class="mayhen_curated_seo_h3">Tạo thiệp cưới nhanh trong 30 giây</h3>
                        <p class="mayhen_curated_seo_text">
                            Chỉ cần nhập tên chú rể, cô dâu, ngày cưới và địa điểm đãi tiệc, hệ thống tự động sắp xếp bố cục hoàn chỉnh — không cần biết thiết kế đồ họa hay cài đặt ứng dụng phức tạp.
                        </p>
                    </div>
                    <div class="mayhen_curated_seo_benefit_card">
                        <div class="mayhen_curated_seo_icon_badge" aria-hidden="true">✍️</div>
                        <h3 class="mayhen_curated_seo_h3">AI viết lời mời tự nhiên, giàu cảm xúc</h3>
                        <p class="mayhen_curated_seo_text">
                            Không còn ngại viết lời mở đầu hay câu chuyện tình yêu bị khô khan. Trợ lý AI tự soạn lời ngỏ phù hợp với đúng phong cách lễ cưới của bạn và có thể viết lại mới bất cứ lúc nào.
                        </p>
                    </div>
                    <div class="mayhen_curated_seo_benefit_card">
                        <div class="mayhen_curated_seo_icon_badge" aria-hidden="true">🎨</div>
                        <h3 class="mayhen_curated_seo_h3">Hài hòa màu sắc, đọc mượt trên điện thoại</h3>
                        <p class="mayhen_curated_seo_text">
                            Bố cục chữ, kích thước hình ảnh và tông màu được phối sẵn cân đối để người lớn tuổi lẫn bạn bè trẻ đều xem rõ ràng khi mở link thiệp từ Zalo, Facebook hay tin nhắn.
                        </p>
                    </div>
                    <div class="mayhen_curated_seo_benefit_card">
                        <div class="mayhen_curated_seo_icon_badge" aria-hidden="true">📍</div>
                        <h3 class="mayhen_curated_seo_h3">Tiện lợi trọn vẹn cho cả khách mời</h3>
                        <p class="mayhen_curated_seo_text">
                            Tấm thiệp không chỉ có thông tin giờ giấc mà còn đi kèm đồng hồ đếm ngược, bản đồ chỉ đường Google Maps, nút xác nhận tham dự, sổ lời chúc và hộp mừng cưới mã QR an toàn.
                        </p>
                    </div>
                </div>
            </section>

            {{-- PHẦN 2: MÔ TẢ CHÍNH XÁC CHỨC NĂNG --}}
            <section class="mayhen_curated_seo_section" id="tinh-nang-noi-bat-ai">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Mô tả chính xác chức năng</span>
                    <h2 class="mayhen_curated_seo_h2">Làm Thiệp Bằng AI Trên {{ $wizardBrandName }} Có Những Tiện Ích Nào?</h2>
                    <p class="mayhen_curated_seo_lead">
                        Công cụ tạo thiệp tự động phía trên được xây dựng xoay quanh đúng những điều cô dâu chú rể Việt Nam cần nhất — dễ thao tác, minh bạch và tùy chỉnh lại thoải mái sau khi khởi tạo.
                    </p>
                </div>

                <div class="mayhen_curated_seo_features_grid">
                    <div class="mayhen_curated_seo_feature_item">
                        <span class="mayhen_curated_seo_feature_tag">01 &bull; 4 Phong Cách</span>
                        <h3 class="mayhen_curated_seo_h3">Chọn đúng tinh thần lễ cưới của hai bạn</h3>
                        <p class="mayhen_curated_seo_text">
                            Bạn có thể chọn giữa 4 phong cách rõ nét: <strong>Lãng Mạn &amp; Bay Bổng</strong> (nhẹ nhàng, mềm mại), <strong>Tối Giản &amp; Hiện Đại</strong> (thoáng đãng, tinh gọn), <strong>Tạp Chí &amp; Thời Thượng</strong> (cá tính, nổi bật ảnh cưới) và <strong>Truyền Thống &amp; Chuẩn Mực</strong> (trang trọng, gần gũi với gia đình hai họ).
                        </p>
                    </div>

                    <div class="mayhen_curated_seo_feature_item">
                        <span class="mayhen_curated_seo_feature_tag">02 &bull; 5 Bảng Màu</span>
                        <h3 class="mayhen_curated_seo_h3">Phối màu sang trọng và xem trước tức thì</h3>
                        <p class="mayhen_curated_seo_text">
                            5 tông màu cưới được lựa chọn kỹ gồm Đỏ Rượu Vang, Hồng Tro &amp; Champagne, Xanh Xô Thơm, Xanh Hoàng Gia và Nâu Hổ Phách. Ngay khi bạn gõ tên hoặc đổi màu, khung bìa thu nhỏ bên cạnh cập nhật ngay để bạn dễ hình dung.
                        </p>
                    </div>

                    <div class="mayhen_curated_seo_feature_item">
                        <span class="mayhen_curated_seo_feature_tag">03 &bull; 7 hoặc 10 Mục</span>
                        <h3 class="mayhen_curated_seo_h3">Tùy chọn thiệp gọn nhẹ hoặc đầy đủ tương tác</h3>
                        <p class="mayhen_curated_seo_text">
                            Chọn bản <strong>7 mục tinh gọn</strong> (Trang bìa, Lời ngỏ, Gia đình hai bên, Đếm ngược &amp; Lịch tháng, Địa điểm &amp; Bản đồ, Lịch trình lễ cưới, Album 10 ảnh) nếu thích sự gọn gàng; hoặc bật bản <strong>10 mục đầy đủ</strong> để thêm Quy định trang phục, Hộp mừng cưới mã QR, Sổ ký tên, Xác nhận tham dự và Sổ lời chúc.
                        </p>
                    </div>

                    <div class="mayhen_curated_seo_feature_item">
                        <span class="mayhen_curated_seo_feature_tag">04 &bull; Đổi Nhanh 1 Chạm</span>
                        <h3 class="mayhen_curated_seo_h3">Đổi mẫu khác hoặc viết lại lời ngỏ không mất dữ liệu</h3>
                        <p class="mayhen_curated_seo_text">
                            Sau khi AI dựng xong thiệp, nếu muốn thử một diện mạo khác, bạn chỉ cần bấm đổi mẫu cùng phong cách, đổi bảng màu hoặc yêu cầu AI viết lại lời mời mới — toàn bộ tên tuổi, ngày giờ và địa chỉ đã nhập vẫn được giữ nguyên.
                        </p>
                    </div>

                    <div class="mayhen_curated_seo_feature_item">
                        <span class="mayhen_curated_seo_feature_tag">05 &bull; Chuẩn Lễ Nghi Việt</span>
                        <h3 class="mayhen_curated_seo_h3">Hỗ trợ đủ 4 loại hôn lễ &amp; thông tin song thân</h3>
                        <p class="mayhen_curated_seo_text">
                            Lựa chọn nhanh <strong>Lễ Thành Hôn</strong>, <strong>Lễ Vu Quy</strong>, <strong>Lễ Tân Hôn</strong> hay <strong>Tiệc Báo Hỷ</strong>, kèm mục điền họ tên phụ mẫu hai bên nhà trai — nhà gái gọn gàng (có thể điền ngay hoặc bổ sung sau).
                        </p>
                    </div>

                    <div class="mayhen_curated_seo_feature_item">
                        <span class="mayhen_curated_seo_feature_tag">06 &bull; Tự Do Chỉnh Sửa</span>
                        <h3 class="mayhen_curated_seo_h3">Thay ảnh cưới, chọn nhạc nền và cá nhân hóa tên khách</h3>
                        <p class="mayhen_curated_seo_text">
                            Khi đã ưng bố cục do AI gợi ý, bạn mở tiếp màn hình chỉnh sửa trực quan để tải album ảnh cưới của riêng mình, chọn bản nhạc nền yêu thích và tạo link mời có ghi sẵn tên từng vị khách khi gửi Zalo.
                        </p>
                    </div>
                </div>
            </section>

            {{-- PHẦN 3: HƯỚNG DẪN CHI TIẾT 4 BƯỚC --}}
            <section class="mayhen_curated_seo_section" id="huong-dan-tao-thiep-ai">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Hướng dẫn chi tiết cho người mới</span>
                    <h2 class="mayhen_curated_seo_h2">Hướng Dẫn 4 Bước Tạo Thiệp Cưới Bằng AI Nhanh Gọn Trên Điện Thoại &amp; Máy Tính</h2>
                    <p class="mayhen_curated_seo_lead">
                        Toàn bộ quy trình <strong>tạo thiệp cưới nhanh</strong> được thiết kế trực quan ngay ở biểu mẫu phía trên. Bạn chỉ cần làm theo 4 bước đơn giản sau:
                    </p>
                </div>

                <ol class="mayhen_curated_seo_steps">
                    <li class="mayhen_curated_seo_step_item">
                        <div class="mayhen_curated_seo_step_num">Bước 1</div>
                        <div class="mayhen_curated_seo_step_body">
                            <h3 class="mayhen_curated_seo_h3">Nhập tên cô dâu, chú rể và chọn loại hôn lễ</h3>
                            <p class="mayhen_curated_seo_text">
                                Điền tên Chú rể và Cô dâu ở ô đầu tiên, sau đó chạm chọn đúng nghi lễ (Lễ Thành Hôn, Lễ Vu Quy, Lễ Tân Hôn hoặc Tiệc Báo Hỷ). Nếu muốn hiển thị tên bố mẹ hai bên ngay từ đầu, bạn bấm mở mục <em>Hai Bên Gia Đình (Song thân)</em> để điền thêm.
                            </p>
                        </div>
                    </li>
                    <li class="mayhen_curated_seo_step_item">
                        <div class="mayhen_curated_seo_step_num">Bước 2</div>
                        <div class="mayhen_curated_seo_step_body">
                            <h3 class="mayhen_curated_seo_h3">Chọn phong cách thiệp cưới và bảng màu chủ đạo</h3>
                            <p class="mayhen_curated_seo_text">
                                Chọn 1 trong 4 phong cách phù hợp với bộ ảnh cưới của hai bạn (Lãng Mạn, Tối Giản, Tạp Chí hoặc Truyền Thống) và 1 trong 5 tông màu yêu thích. Đừng quên chọn quy mô nội dung <strong>7 mục tinh gọn</strong> hoặc <strong>10 mục đầy đủ</strong> (có thêm xác nhận tham dự, sổ ký tên và mã QR mừng cưới).
                            </p>
                        </div>
                    </li>
                    <li class="mayhen_curated_seo_step_item">
                        <div class="mayhen_curated_seo_step_num">Bước 3</div>
                        <div class="mayhen_curated_seo_step_body">
                            <h3 class="mayhen_curated_seo_h3">Điền ngày cưới, giờ khai tiệc và địa chỉ sảnh tiệc</h3>
                            <p class="mayhen_curated_seo_text">
                                Chọn ngày cưới dương lịch, giờ đón khách (có nút chọn nhanh 11:00 Trưa hoặc 18:00 Tối) và nhập tên trung tâm tiệc cưới cùng địa chỉ cụ thể. Thông tin này giúp thiệp tự động hiển thị lịch tháng, đồng hồ đếm ngược và bản đồ chỉ đường chính xác.
                            </p>
                        </div>
                    </li>
                    <li class="mayhen_curated_seo_step_item">
                        <div class="mayhen_curated_seo_step_num">Bước 4</div>
                        <div class="mayhen_curated_seo_step_body">
                            <h3 class="mayhen_curated_seo_h3">Bấm "Tạo Thiệp Của Chúng Mình", xem trước và gửi mời</h3>
                            <p class="mayhen_curated_seo_text">
                                Nhấn nút khởi tạo để AI tự viết lời ngỏ và dựng bố cục thiệp trực tiếp trước mắt bạn. Sau đó, bạn có thể đổi mẫu, sửa lại chữ, tải ảnh cưới thật của hai bạn lên, thêm nhạc nền rồi sao chép đường dẫn gửi qua Zalo, Messenger cho bạn bè và người thân.
                            </p>
                        </div>
                    </li>
                </ol>

                <div class="mayhen_curated_seo_tip_box">
                    <div class="mayhen_curated_seo_tip_title">💡 Mẹo nhỏ để tấm thiệp cưới online trông thật chỉn chu</div>
                    <ul class="mayhen_curated_seo_tip_list">
                        <li>Nên chọn trước 6 đến 10 bức ảnh cưới rõ nét, ưu tiên ảnh dọc cho trang bìa để hiển thị thật đẹp trên màn hình điện thoại.</li>
                        <li>Ghi rõ tên sảnh tiệc và tầng (nếu đãi tại nhà hàng/khách sạn) để khách mời ở xa tìm đường nhanh chóng.</li>
                        <li>Gửi thử link thiệp cho chính mình hoặc người thân kiểm tra lại ngày giờ, họ tên hai họ trước khi gửi rộng rãi qua Zalo.</li>
                    </ul>
                </div>
            </section>

            {{-- PHẦN 4: SO SÁNH MINH BẠCH GIỮA TẠO THIỆP MIỄN PHÍ & TẠO THIỆP BẰNG AI --}}
            <section class="mayhen_curated_seo_section" id="so-sanh-mien-phi-va-ai">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Minh bạch &amp; dễ lựa chọn</span>
                    <h2 class="mayhen_curated_seo_h2">Nên Tự Tạo Thiệp Miễn Phí Hay Dùng Tạo Thiệp Cưới Bằng AI?</h2>
                    <p class="mayhen_curated_seo_lead">
                        Trên {{ $wizardBrandName }}, bạn luôn có hai cách làm thiệp cưới online thuận tiện tùy theo thời gian và nhu cầu của mình — hoàn toàn không có chi phí ẩn hay quảng cáo làm phiền khách mời.
                    </p>
                </div>

                <div class="mayhen_curated_seo_compare_grid">
                    <div class="mayhen_curated_seo_compare_card">
                        <span class="mayhen_curated_seo_compare_badge">Miễn Phí 0đ</span>
                        <h3 class="mayhen_curated_seo_h3">Tự Tạo Thiệp Mời Cưới Nhanh Từ Kho Mẫu</h3>
                        <p class="mayhen_curated_seo_text">
                            Phù hợp khi bạn muốn tự tay chọn mẫu yêu thích và trải nghiệm tạo thiệp ngay mà chưa cần trả phí.
                        </p>
                        <ul class="mayhen_curated_seo_check_list">
                            <li>Tạo thử nhanh 0đ, không cần đăng nhập hoặc đăng nhập miễn phí để lưu thiệp.</li>
                            <li>Nhiều mẫu thiệp cưới đẹp từ tối giản, hoa lá đến truyền thống để tự chỉnh sửa.</li>
                            <li>Chia sẻ link qua Zalo mượt mà, không giới hạn lượt khách mở xem.</li>
                        </ul>
                        <a href="{{ route('templates.index') }}" class="mayhen_curated_seo_btn_outline">Khám Phá Kho Mẫu Miễn Phí →</a>
                    </div>

                    <div class="mayhen_curated_seo_compare_card is-featured">
                        <span class="mayhen_curated_seo_compare_badge is-accent">Gói Plus 99.000đ &amp; Pro 199.000đ</span>
                        <h3 class="mayhen_curated_seo_h3">Tạo Thiệp Cưới Bằng AI &amp; Mở Khóa Trọn Tính Năng</h3>
                        <p class="mayhen_curated_seo_text">
                            Phù hợp cho các cặp đôi bận rộn muốn làm thiệp đẹp thật nhanh, có AI gợi ý lời văn và đầy đủ tiện ích ngày cưới.
                        </p>
                        <ul class="mayhen_curated_seo_check_list">
                            <li>AI tự viết lời ngỏ, tự phối bố cục theo 4 phong cách &amp; 5 bảng màu trong 30 giây.</li>
                            <li>Đổi mẫu cùng phong cách, viết lại lời mời 1 chạm và mở đầy đủ 10 mục tương tác.</li>
                            <li>Thanh toán 1 lần duy nhất cho cả lễ cưới — thêm quản lý khách mời, xác nhận tham dự, mừng cưới QR 0% phí trung gian (Gói Pro hỗ trợ tách riêng 2 link Nhà Trai &amp; Nhà Gái).</li>
                        </ul>
                        <a href="{{ route('pricing') }}" class="mayhen_curated_seo_btn_primary">Xem Chi Tiết Bảng Giá →</a>
                    </div>
                </div>
            </section>

            {{-- PHẦN 5: MÔ TẢ DỰ ÁN MÂY HẸN CÓ NHỮNG GÌ (CHỈ TÍNH NĂNG DÀNH CHO NGƯỜI DÙNG) --}}
            <section class="mayhen_curated_seo_section" id="he-sinh-thai-may-hen">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Đồng hành trọn vẹn cùng ngày vui</span>
                    <h2 class="mayhen_curated_seo_h2">Ngoài Tạo Thiệp Cưới Bằng AI, {{ $wizardBrandName }} Còn Có Những Gì?</h2>
                    <p class="mayhen_curated_seo_lead">
                        {{ $wizardBrandName }} được xây dựng như một người bạn đồng hành tin cậy cho các cặp đôi và gia đình Việt Nam — gom gọn những công cụ thiết thực nhất từ lúc lên ý tưởng đến ngày tổ chức tiệc cưới.
                    </p>
                </div>

                <div class="mayhen_curated_seo_ecosystem_grid">
                    <article class="mayhen_curated_seo_eco_card">
                        <h3 class="mayhen_curated_seo_h3">1. Kho Mẫu Thiệp Cưới Online &amp; Quản Lý Khách Mời</h3>
                        <p class="mayhen_curated_seo_text">
                            Bộ sưu tập đa dạng mẫu thiệp cưới điện tử từ tối giản, hoa lá đến phong thư tem sáp sang trọng. Đi kèm danh sách khách mời theo từng hộ gia đình, link mời có sẵn tên từng vị khách, theo dõi xác nhận tham dự để dự trù bàn tiệc chuẩn xác và lưu giữ sổ lời chúc kỷ niệm.
                        </p>
                        <a href="{{ route('templates.index') }}" class="mayhen_curated_seo_eco_link">Xem bộ sưu tập mẫu thiệp cưới →</a>
                    </article>

                    <article class="mayhen_curated_seo_eco_card">
                        <h3 class="mayhen_curated_seo_h3">2. Thiệp Sự Kiện &amp; Dịch Vụ In Thiệp Cưới Giấy Đồng Bộ</h3>
                        <p class="mayhen_curated_seo_text">
                            Không chỉ dành cho ngày cưới, {{ $wizardBrandName }} còn hỗ trợ tạo thiệp mời online cho Tết, Trung thu, đầy tháng, thôi nôi, sinh nhật, tân gia, khai trương và lễ tốt nghiệp. Nếu gia đình cần phát thiệp giấy cho bậc trưởng bối, bạn có thể đặt dịch vụ in thiệp giấy mỹ thuật ép kim đồng bộ phong cách.
                        </p>
                        <div class="mayhen_curated_seo_eco_links">
                            <a href="{{ route('event_invitations.index') }}" class="mayhen_curated_seo_eco_link">Xem thiệp sự kiện →</a>
                            <a href="{{ route('services') }}" class="mayhen_curated_seo_eco_link">Dịch vụ in thiệp cưới →</a>
                        </div>
                    </article>

                    <article class="mayhen_curated_seo_eco_card">
                        <h3 class="mayhen_curated_seo_h3">3. Tiện Ích Xem Ngày Cưới &amp; Lập Kế Hoạch Đám Cưới</h3>
                        <p class="mayhen_curated_seo_text">
                            Hỗ trợ tra cứu ngày lành tháng tốt, giờ đẹp đón dâu, xem tuổi vợ chồng, tham khảo nghi lễ cưới hỏi ba miền, danh sách đầu việc cần chuẩn bị theo mốc thời gian và bảng dự toán ngân sách cưới rõ ràng để hai bạn chủ động sắp xếp mà không bị sót việc.
                        </p>
                        <div class="mayhen_curated_seo_eco_links">
                            <a href="{{ route('wedding.dates.index') }}" class="mayhen_curated_seo_eco_link">Xem ngày cưới đẹp →</a>
                            <a href="{{ route('wedding.planner.index') }}" class="mayhen_curated_seo_eco_link">Lập kế hoạch cưới →</a>
                        </div>
                    </article>

                    <article class="mayhen_curated_seo_eco_card">
                        <h3 class="mayhen_curated_seo_h3">4. Cẩm Nang Cưới &amp; Bộ Tiện Ích Gia Đình Việt</h3>
                        <p class="mayhen_curated_seo_text">
                            Kho bài viết chia sẻ kinh nghiệm chọn lễ vật, soạn lời mời, chuẩn bị đám hỏi thiết thực; đi cùng các tiện ích miễn phí hữu ích cho gia đình như xem Lịch Âm vạn niên, dựng Cây Gia Phả dòng họ trực quan và trung tâm hướng dẫn sử dụng chi tiết từng bước.
                        </p>
                        <div class="mayhen_curated_seo_eco_links">
                            <a href="{{ route('blog.index') }}" class="mayhen_curated_seo_eco_link">Đọc cẩm nang cưới →</a>
                            <a href="{{ route('family_tree.index') }}" class="mayhen_curated_seo_eco_link">Dựng gia phả miễn phí →</a>
                            <a href="{{ route('docs.index') }}" class="mayhen_curated_seo_eco_link">Hướng dẫn sử dụng →</a>
                        </div>
                    </article>
                </div>
            </section>

            {{-- PHẦN 6: CÂU HỎI THƯỜNG GẶP (ĐỒNG BỘ 100% VỚI JSON-LD FAQPage) --}}
            <section class="mayhen_curated_seo_section" id="cau-hoi-thuong-gap-ai">
                <div class="mayhen_curated_seo_section_head">
                    <span class="mayhen_curated_seo_kicker">Giải đáp nhanh</span>
                    <h2 class="mayhen_curated_seo_h2">Câu Hỏi Thường Gặp Khi Tạo Thiệp Cưới Bằng AI</h2>
                    <p class="mayhen_curated_seo_lead">
                        Những thắc mắc phổ biến nhất của các cặp đôi trước khi bắt đầu tạo thiệp mời cưới online trên {{ $wizardBrandName }}.
                    </p>
                </div>

                <div class="mayhen_curated_seo_faq_list">
                    @foreach($seoFaqs as $faqIndex => $faqItem)
                        <details class="mayhen_curated_seo_faq_item" @if($faqIndex === 0) open @endif>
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

            {{-- PHẦN 7: CTA CUỐI TRANG --}}
            <section class="mayhen_curated_seo_cta_box" aria-label="Bắt đầu tạo thiệp cưới ngay">
                <div class="mayhen_curated_seo_cta_copy">
                    <h2 class="mayhen_curated_seo_cta_title">Sẵn Sàng Tạo Tấm Thiệp Cưới Đẹp Cho Ngày Trọng Đại?</h2>
                    <p class="mayhen_curated_seo_cta_desc">
                        Quay lên khung khởi tạo ở đầu trang để thử <strong>tạo thiệp cưới bằng AI</strong> chỉ trong 30 giây, hoặc chọn ngay một mẫu yêu thích để tự tạo miễn phí.
                    </p>
                </div>
                <div class="mayhen_curated_seo_cta_actions">
                    <a href="#step-couple" class="mayhen_curated_seo_cta_primary">✦ Bắt Đầu Tạo Thiệp Bằng AI</a>
                    <a href="{{ route('templates.index') }}" class="mayhen_curated_seo_cta_secondary">Xem Kho Mẫu Miễn Phí</a>
                </div>
            </section>

        </article>

    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset_v('assets/client/js/pages/curated-wizard.js') }}"></script>
@endpush

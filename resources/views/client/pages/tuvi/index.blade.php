@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $homeUrl = rtrim(route('home'), '/');
    $canonicalUrl = route('tuvi.index');
    $currentYear = now('Asia/Ho_Chi_Minh')->year;
    $ruleVersion = $manifest['default_school']['version'] ?? '1.0.0';
    $ruleCode = \App\Services\TuVi\TuViCalculationEngine::RULE_VERSION;
    $kbUpdatedAt = $manifest['updated_at'] ?? '2026-12-14';
    $demoSum = $demoChart['summary'] ?? [];
    $demoBirth = $demoChart['birth'] ?? [];

    $tuviFaqs = [
        [
            'q' => 'Tử Vi Đẩu Số là gì?',
            'a' => 'Tử Vi Đẩu Số là một hệ thống luận đoán truyền thống phương Đông sử dụng năm, tháng, ngày, giờ sinh Âm lịch cùng tham số Âm Dương để an hơn 100 chính tinh và phụ tinh vào 12 cung trên Thiên Bàn. Phương pháp này mang giá trị tham khảo văn hóa và chiêm nghiệm, chưa được khoa học xác nhận là công cụ dự đoán chính xác tương lai.',
        ],
        [
            'q' => 'Xem tử vi online tại Mây Hẹn có miễn phí không?',
            'a' => 'Bạn có thể xem trước lá số minh họa 12 cung, trải nghiệm Thập Nhị Thiên Mệnh Bài 3D và tra cứu toàn bộ Bách Khoa Tử Vi hoàn toàn miễn phí không cần đăng nhập. Khi đăng nhập tài khoản Mây Hẹn (tự động kích hoạt gói Thành Viên Premium 0đ), bạn được lập lá số cá nhân, lưu Hồ Sơ Thiên Mệnh riêng tư và sử dụng lượt luận giải AI 6 tầng theo hạn mức của gói.',
        ],
        [
            'q' => 'Có cần đăng nhập để lập lá số tử vi cá nhân không?',
            'a' => 'Có. Việc đăng nhập tài khoản miễn phí giúp hệ thống gắn quyền sở hữu riêng tư cho từng lá số (trả lỗi 403 với người lạ, không lập chỉ mục Google), lưu lịch sử phiên bản khi bạn chỉnh sửa giờ sinh và chống lạm dụng tài nguyên AI.',
        ],
        [
            'q' => 'Xem tử vi cần ngày sinh Âm lịch hay Dương lịch?',
            'a' => 'Bạn có thể nhập trực tiếp ngày sinh Dương lịch hoặc Âm lịch đều được. Bộ máy lịch pháp Việt Nam của Mây Hẹn tự động quy đổi hai chiều Dương lịch – Âm lịch trong khoảng năm 1900–2100 theo múi giờ nơi sinh và hiển thị rõ ngày Âm lịch tương ứng ngay tại Bước 2 trước khi lập lá số.',
        ],
        [
            'q' => 'Không biết giờ sinh có lập được lá số tử vi không?',
            'a' => 'Giờ sinh là dữ liệu quan trọng để xác định vị trí cung Mệnh, cung Thân và nhiều sao trong Tử Vi Đẩu Số. Nếu bạn không biết giờ sinh, Mây Hẹn tuyệt đối không tự gán giờ giả 12:00 mà chỉ phân tích trung thực Bản Mệnh Nạp Âm, Can Chi năm – tháng – ngày và Địa Chi con giáp; nếu nhớ khoảng giờ (như buổi sáng, buổi trưa), hệ thống hỗ trợ đối chiếu các khung giờ ứng viên.',
        ],
        [
            'q' => 'Sinh vào giờ Tý (23:00–00:59) lấy lá số như thế nào?',
            'a' => 'Hệ thống tách bạch rõ Giờ Tý muộn (23:00–23:59) và Giờ Tý sớm (00:00–00:59). Theo quy ước mặc định của bộ quy tắc Nam Phái tại Mây Hẹn, 23:00–23:59 được tính sang ngày Âm lịch kế tiếp với Giờ Tý; tuy nhiên bạn có thể chủ động chuyển sang quy ước giữ nguyên ngày cũ ở mục Tùy chọn lịch pháp chuyên sâu để tự đối chiếu.',
        ],
        [
            'q' => 'Sinh vào tháng nhuận Âm lịch lập lá số theo quy tắc nào?',
            'a' => 'Mặc định hệ thống áp dụng quy ước tách mốc ngày 15 (split_15) tham chiếu theo Tử Vi Đẩu Số Tân Biên: sinh từ mùng 1 đến ngày 15 tháng nhuận tính theo tháng hiện tại, từ ngày 16 trở đi chuyển sang tháng kế tiếp. Người dùng vẫn có thể chọn quy ước giữ nguyên tháng nhuận (keep_month) ở phần Tùy chọn lịch pháp chuyên sâu.',
        ],
        [
            'q' => 'Cung Mệnh và Cung Thân khác nhau như thế nào?',
            'a' => 'Lá số Tử Vi chỉ có đúng 12 cung chức năng cố định. Cung Mệnh là trụ gốc đại diện cho tư chất tiên thiên và nền tảng chung, còn Cung Thân không phải cung thứ 13 độc lập mà luôn đồng cung tại 1 trong 6 cung thực tế (Mệnh, Phúc Đức, Quan Lộc, Thiên Di, Tài Bạch hoặc Phu Thê), thường được xem để tham khảo xu hướng giai đoạn trưởng thành.',
        ],
        [
            'q' => 'Cung Vô Chính Diệu có phải là cung xấu không?',
            'a' => 'Không. Cung Vô Chính Diệu chỉ đơn giản là cung không có 1 trong 14 Chính Tinh tọa thủ trực tiếp. Trong Tử Vi Đẩu Số truyền thống, khi đọc cung Vô Chính Diệu cần kết hợp xem chính tinh của cung xung chiếu, hai cung tam hợp, bộ phụ tinh tại cung và vị trí Tuần – Triệt thay vì kết luận tốt hay xấu đơn lẻ.',
        ],
        [
            'q' => 'Thập Nhị Thiên Mệnh Bài 3D có phải là rút bài Tarot ngẫu nhiên không?',
            'a' => 'Không. 12 lá Thiên Mệnh Bài hoàn toàn không phải bói bài ngẫu nhiên. Mỗi lá bài đồng bộ trực tiếp với 1 trong 12 cung đã được an sao tất định từ bộ máy tính toán; dù bạn lật mở bao nhiêu lần thì chính tinh, phụ tinh, Tứ Hóa và Đại Hạn của từng cung vẫn giữ nguyên tuyệt đối.',
        ],
        [
            'q' => 'Xem tử vi online có chính xác không?',
            'a' => 'Cần phân biệt 4 lớp rõ ràng: (1) phép chuyển đổi lịch Âm – Dương và múi giờ có thể kiểm chứng bằng thuật toán thiên văn; (2) quá trình an sao tại Mây Hẹn hoàn toàn tất định và nhất quán theo bộ quy tắc công bố; (3) giữa các trường phái Nam Phái, Bắc Phái hay Trung Châu vẫn có dị bản ở Tứ Hóa, giờ Tý và tháng nhuận; (4) khả năng dự đoán tính cách hay tương lai ngoài đời thực của Tử Vi chưa được khoa học xác nhận.',
        ],
        [
            'q' => 'AI có tự lập lá số tử vi không và thông tin ngày giờ sinh có được bảo mật không?',
            'a' => 'AI không bao giờ tự tính lịch hay tự an sao. Bộ máy PHP tất định lập trọn bộ dữ liệu lá số trước, sau đó AI chỉ nhận bản tóm tắt ẩn danh (không kèm họ tên, email, số điện thoại hay mã tài khoản) để giải thích ý nghĩa biểu tượng. Mọi lá số cá nhân mặc định ở chế độ riêng tư (trả 403 với người lạ và gắn noindex), đồng thời hỗ trợ ẩn thông tin cá nhân khi xuất ảnh PNG.',
        ],
    ];

    $schemaGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $homeUrl . '#organization',
                'name' => $brandName,
                'url' => $homeUrl,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $homeUrl . '#website',
                'name' => $brandName,
                'url' => $homeUrl,
                'inLanguage' => 'vi-VN',
                'publisher' => ['@id' => $homeUrl . '#organization'],
            ],
            [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl . '#webpage',
                'url' => $canonicalUrl,
                'name' => 'Xem Tử Vi Online – Lập Và Luận Giải Lá Số Tử Vi | ' . $brandName,
                'description' => 'Lập lá số Tử Vi Đẩu Số online theo ngày giờ sinh. Tra cứu 12 cung, 14 chính tinh, Tứ Hóa, Đại Hạn, 12 Thiên Mệnh Bài 3D và khám phá luận giải AI cùng ' . $brandName . '.',
                'inLanguage' => 'vi-VN',
                'isPartOf' => ['@id' => $homeUrl . '#website'],
                'publisher' => ['@id' => $homeUrl . '#organization'],
                'mainEntity' => ['@id' => $canonicalUrl . '#app'],
            ],
            [
                '@type' => 'WebApplication',
                '@id' => $canonicalUrl . '#app',
                'name' => 'Mây Hẹn – Thiên Mệnh: Công Cụ Lập & Luận Giải Lá Số Tử Vi Đẩu Số',
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'Web',
                'browserRequirements' => 'Requires JavaScript. Modern HTML5 browser.',
                'url' => $canonicalUrl,
                'inLanguage' => 'vi-VN',
                'isAccessibleForFree' => true,
                'description' => 'Bộ máy lập lá số Tử Vi Đẩu Số tất định tham chiếu quy tắc Nam Phái Việt Nam (' . $ruleCode . '), hỗ trợ chuyển đổi lịch 1900–2100, xử lý minh bạch 4 chế độ giờ sinh, Thiên Bàn 4x4, Thập Nhị Thiên Mệnh Bài 3D và luận giải AI 6 tầng bám sát dữ liệu.',
                'featureList' => [
                    'Chuyển đổi lịch Âm – Dương Việt Nam (1900–2100) theo múi giờ nơi sinh',
                    'An 12 cung, 14 chính tinh, phụ tinh, Tứ Hóa, Tuần – Triệt, 3 vòng sao và Đại/Tiểu Hạn tất định',
                    'Xử lý minh bạch 4 mức giờ sinh (không tự gán giờ giả 12:00 khi thiếu giờ sinh)',
                    'Thiên Bàn 4x4 tương tác Tam Phương Tứ Chính và xuất ảnh PNG có tùy chọn ẩn thông tin cá nhân',
                    'Thập Nhị Thiên Mệnh Bài 3D đồng bộ dữ liệu thật 12 cung',
                    'Luận giải AI 6 tầng ẩn danh dữ liệu cá nhân và kiểm định an toàn nội dung',
                ],
                'publisher' => ['@id' => $homeUrl . '#organization'],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'VND',
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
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
                        'name' => 'Xem Tử Vi Online – Lập Lá Số Tử Vi',
                        'item' => $canonicalUrl,
                    ],
                ],
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $canonicalUrl . '#faq',
                'mainEntity' => array_map(
                    static fn (array $faq): array => [
                        '@type' => 'Question',
                        'name' => $faq['q'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $faq['a'],
                        ],
                    ],
                    $tuviFaqs
                ),
            ],
        ],
    ];
@endphp

@section('title', 'Xem Tử Vi Online – Lập Và Luận Giải Lá Số Tử Vi | ' . $brandName)
@section('meta_description', 'Lập lá số Tử Vi Đẩu Số online theo ngày giờ sinh. Tra cứu 12 cung, 14 chính tinh, Tứ Hóa, Đại Hạn, 12 Thiên Mệnh Bài 3D và khám phá luận giải AI cùng ' . $brandName . '.')
@section('canonical', $canonicalUrl)
@section('og_type', 'website')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-fonts-v3.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/tuvi.css') }}">
@endpush

@push('schema')
    <script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="mayhen_tuvi_page"
     id="mayhenTuViApp"
     data-generate-url="{{ route('tuvi.generate') }}"
     data-preview-url="{{ route('tuvi.preview_calendar') }}"
     data-can-use="{{ $canUseFree ? '1' : '0' }}">

    {{-- 1. HERO OPEN-CANVAS FULL-WIDTH (MAX 1400PX, CHỈ RIÊNG HERO) + TINH BÀN 12 CUNG TỬ VI ĐỘNG --}}
    <section class="mayhen_tuvi_celestial_hero mayhen_tuvi_celestial_hero--editorial">
        <canvas class="mayhen_tuvi_starfield_canvas" aria-hidden="true"></canvas>
        <div class="mayhen_tuvi_hero_bg_dots" aria-hidden="true"></div>
        <div class="mayhen_tuvi_hero_container">
            <div class="mayhen_tuvi_hero_grid">
                {{-- KHỐI TRÁI: OPEN TYPOGRAPHY (KHÔNG ĐÓNG HỘP CARD) --}}
                <div class="mayhen_tuvi_hero_head">
                    <span class="mayhen_tuvi_kicker">
                        <span class="mayhen_tuvi_kicker_dot" aria-hidden="true"></span>
                        <span>Mây Hẹn – Thiên Mệnh &bull; Quy tắc Nam Phái ({{ $ruleCode }})</span>
                    </span>
                    <h1 class="mayhen_tuvi_hero_h1">
                        Xem Tử Vi Online &ndash; <span>Lập Và Luận Giải Lá Số Tử Vi</span>
                    </h1>
                    <p class="mayhen_tuvi_tagline">Hiểu mình, hiểu người, vun đắp nhân duyên.</p>
                    <p class="mayhen_tuvi_hero_lead">
                        <strong>Tử Vi Đẩu Số</strong> là hệ thống luận đoán truyền thống sử dụng ngày, tháng, năm, giờ sinh và tham số Âm Dương để lập lá số gồm 12 cung. Công cụ xem tử vi online của Mây Hẹn hỗ trợ chuyển đổi lịch 1900–2100, an sao tất định theo bộ quy tắc công bố, hiển thị Thiên Bàn 4&times;4 cùng 12 Thiên Mệnh Bài 3D và diễn giải ý nghĩa biểu tượng bằng AI 6 tầng bám sát dữ liệu.
                    </p>
                    <p class="mayhen_tuvi_disclaimer">
                        Kết quả mang tính tham khảo văn hóa và suy ngẫm, không phải dự đoán khoa học về tương lai.
                    </p>

                    <div class="mayhen_tuvi_hero_metrics" aria-label="Điểm nổi bật Tử Vi Mây Hẹn">
                        <div class="mayhen_tuvi_hero_metric">
                            <strong>12 Cung &amp; 14 Chính Tinh</strong>
                            <span>Thiên Bàn 4&times;4 &amp; Tam Phương</span>
                        </div>
                        <div class="mayhen_tuvi_hero_metric">
                            <strong>An Sao Tất Định</strong>
                            <span>Độc lập AI &bull; {{ $ruleCode }}</span>
                        </div>
                        <div class="mayhen_tuvi_hero_metric">
                            <strong>Mặc Định Riêng Tư</strong>
                            <span>Chặn 403 + noindex, ẩn danh AI</span>
                        </div>
                    </div>

                    <div class="mayhen_tuvi_status_bar">
                        @if($canUseFree)
                            <span class="mayhen_tuvi_status_ok">&#10003; Gói: <strong>{{ $currentPlanLabel }}</strong></span>
                            <span>&bull;</span>
                            <span>Còn <strong>{{ $castQuota['daily_remaining'] }}/{{ $castQuota['daily_limit'] }}</strong> lượt AI hôm nay ({{ $castQuota['cooldown_label'] }})</span>
                            <span>&bull;</span>
                            <a href="{{ route('tuvi.profiles') }}" class="mayhen_tuvi_status_link">Hồ Sơ Thiên Mệnh &rarr;</a>
                        @else
                            <span>Đăng nhập miễn phí (gói <strong>Thành Viên Premium 0đ</strong>) để lập lá số cá nhân &amp; luận giải AI 6 tầng</span>
                            <a href="{{ route('login', ['redirect' => route('tuvi.index')]) }}" class="mayhen_tuvi_status_link" data-tuvi-track-signup="hero">Đăng nhập miễn phí &rarr;</a>
                        @endif
                    </div>
                </div>

                {{-- KHỐI GIỮA: TINH BÀN 12 CUNG TỬ VI & TAM PHƯƠNG TỨ CHÍNH ĐỘNG (NỀN MỞ, KHÔNG CARD) --}}
                <div class="mayhen_tuvi_palace_stage" aria-hidden="true">
                    <svg class="mayhen_tuvi_palace_svg" viewBox="0 0 240 280" preserveAspectRatio="xMidYMid meet">
                        <defs>
                            {{-- Tam Hợp Mệnh - Tài Bạch - Quan Lộc & Xung Chiếu Mệnh - Thiên Di & Trục nối sang Form --}}
                            <path id="mhTuViTri" d="M 42 204 L 198 150 L 146 42 Z" />
                            <path id="mhTuViAxis" d="M 42 204 L 198 42" />
                            <path id="mhTuViBridge" d="M 8 123 L 42 123 L 198 123 L 232 123" />
                            <path id="mhTuViDipper" d="M 84 108 L 99 102 L 114 110 L 128 118 L 144 114 L 154 128 L 136 135" />
                        </defs>

                        {{-- Khung Tinh Bàn 12 Cung (4x4 ngoài, Thiên Bàn giữa) --}}
                        <g class="mayhen_tuvi_grid_hairlines">
                            <rect x="16" y="16" width="208" height="214" rx="8" fill="none" />
                            <rect x="68" y="69" width="104" height="108" rx="4" fill="none" />
                            {{-- Đường chia 4 cột dọc (phần trên & dưới) --}}
                            <line x1="68" y1="16" x2="68" y2="230" />
                            <line x1="120" y1="16" x2="120" y2="69" />
                            <line x1="120" y1="177" x2="120" y2="230" />
                            <line x1="172" y1="16" x2="172" y2="230" />
                            {{-- Đường chia 4 hàng ngang (phần trái & phải) --}}
                            <line x1="16" y1="69" x2="224" y2="69" />
                            <line x1="16" y1="123" x2="68" y2="123" />
                            <line x1="172" y1="123" x2="224" y2="123" />
                            <line x1="16" y1="177" x2="224" y2="177" />
                        </g>

                        {{-- Tia Tam Phương Tứ Chính & Chòm Sao Bắc Đẩu --}}
                        <g class="mayhen_tuvi_flow_lines">
                            <use href="#mhTuViTri" class="is-tri-flow" />
                            <use href="#mhTuViAxis" class="is-axis-flow" />
                            <use href="#mhTuViBridge" class="is-bridge-flow" />
                            <use href="#mhTuViDipper" class="is-dipper-line" />
                        </g>

                        {{-- 7 Ngôi sao Bắc Đẩu trong Thiên Bàn giữa --}}
                        <g class="mayhen_tuvi_dipper_stars">
                            <circle cx="84" cy="108" r="2.1" />
                            <circle cx="99" cy="102" r="2.1" />
                            <circle cx="114" cy="110" r="2.3" />
                            <circle cx="128" cy="118" r="2.4" />
                            <circle cx="144" cy="114" r="2.1" />
                            <circle cx="154" cy="128" r="2.1" />
                            <circle cx="136" cy="135" r="2.1" />
                        </g>

                        {{-- Nhãn 12 Cung Cổ Học --}}
                        <g class="mayhen_tuvi_palace_names" text-anchor="middle" dominant-baseline="central">
                            <text x="42" y="42">PHỤ</text>
                            <text x="94" y="42">PHÚC</text>
                            <text x="146" y="42" class="is-key-palace">QUAN</text>
                            <text x="198" y="42" class="is-key-palace">DI</text>

                            <text x="42" y="96">HUYNH</text>
                            <text x="198" y="96">NÔ</text>

                            <text x="42" y="150">PHU</text>
                            <text x="198" y="150" class="is-key-palace">TÀI</text>

                            <text x="42" y="204" class="is-key-palace">MỆNH</text>
                            <text x="94" y="204">TỬ</text>
                            <text x="146" y="204">ĐIỀN</text>
                            <text x="198" y="204">TẬT</text>

                            <text x="120" y="158" class="is-center-tag">THIÊN BÀN</text>
                            <text x="120" y="254" class="is-bottom-tag">TAM PHƯƠNG TỨ CHÍNH &bull; 12 CUNG</text>
                        </g>

                        {{-- 5 Hạt Xung Tín Hiệu Kết Nối Liên Tục --}}
                        <g class="mayhen_tuvi_pulses">
                            <circle r="3" class="mayhen_tuvi_pulse_dot">
                                <animateMotion dur="4.2s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhTuViTri" />
                                </animateMotion>
                            </circle>
                            <circle r="2.8" class="mayhen_tuvi_pulse_dot">
                                <animateMotion dur="3.1s" begin="0.5s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhTuViAxis" />
                                </animateMotion>
                            </circle>
                            <circle r="2.8" class="mayhen_tuvi_pulse_dot">
                                <animateMotion dur="3.1s" begin="2.0s" repeatCount="indefinite" keyPoints="1;0" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhTuViAxis" />
                                </animateMotion>
                            </circle>
                            <circle r="3" class="mayhen_tuvi_pulse_dot">
                                <animateMotion dur="2.9s" begin="0.3s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhTuViBridge" />
                                </animateMotion>
                            </circle>
                            <circle r="2.3" class="mayhen_tuvi_pulse_dot">
                                <animateMotion dur="3.6s" begin="1.1s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhTuViDipper" />
                                </animateMotion>
                            </circle>
                        </g>

                        {{-- Điểm neo kết nối 2 bên --}}
                        <g class="mayhen_tuvi_anchors">
                            <circle cx="8" cy="123" r="2.5" />
                            <circle cx="232" cy="123" r="2.5" />
                        </g>
                    </svg>

                    {{-- Thanh dải gọn riêng cho Mobile --}}
                    <div class="mayhen_tuvi_palace_mobile_meta">
                        <span class="mayhen_tuvi_palace_live"><i></i> Kết nối Tinh Bàn 12 Cung</span>
                        <small>Tam Phương Tứ Chính &bull; An sao Nam Phái &bull; 108+ Tinh Đẩu</small>
                    </div>
                </div>

                {{-- KHỐI PHẢI: FORM LẬP LÁ SỐ 3 TAB TUẦN TỰ PHẲNG HAIRLINE --}}
                <div class="mayhen_tuvi_wizard_card">
                <div class="mayhen_tuvi_stepper_bar" role="tablist" aria-label="3 bước lập lá số Tử Vi">
                    <button type="button" class="mayhen_tuvi_step_tab is-active" data-tuvi-tab="1" aria-selected="true">
                        <span class="mayhen_tuvi_step_num" data-tab-num="1">1</span>
                        <span>Bản Mệnh &amp; Ngày Sinh</span>
                    </button>
                    <button type="button" class="mayhen_tuvi_step_tab is-locked" data-tuvi-tab="2" aria-selected="false" aria-disabled="true">
                        <span class="mayhen_tuvi_step_num" data-tab-num="2">2</span>
                        <span>Giờ Sinh &amp; Đối Chiếu Lịch</span>
                    </button>
                    <button type="button" class="mayhen_tuvi_step_tab is-locked" data-tuvi-tab="3" aria-selected="false" aria-disabled="true">
                        <span class="mayhen_tuvi_step_num" data-tab-num="3">3</span>
                        <span>Chủ Đề &amp; Khai Mở Lá Số</span>
                    </button>
                </div>

                <div class="mayhen_tuvi_wizard_body">
                    {{-- TAB 1: THÔNG TIN BẢN MỆNH & NGÀY SINH --}}
                    <div class="mayhen_tuvi_step_panel is-active" data-tuvi-panel="1">
                        <div class="mayhen_tuvi_form_section_label">Bước 1/3 • Nhập thông tin bản mệnh &amp; ngày tháng năm sinh</div>

                        <div class="mayhen_tuvi_form_grid_3">
                            <div class="mayhen_tuvi_field">
                                <label for="tuviNickname">Tên hiển thị / Biệt danh (tùy chọn)</label>
                                <input id="tuviNickname" type="text" class="mayhen_tuvi_input" maxlength="80" placeholder="Ví dụ: Minh Anh">
                            </div>
                            <div class="mayhen_tuvi_field">
                                <label for="tuviGender">Giới tính Âm Dương *</label>
                                <select id="tuviGender" class="mayhen_tuvi_select">
                                    <option value="female" selected>Nữ mệnh</option>
                                    <option value="male">Nam mệnh</option>
                                </select>
                            </div>
                            <div class="mayhen_tuvi_field">
                                <label for="tuviCalendarType">Lịch ngày sinh *</label>
                                <select id="tuviCalendarType" class="mayhen_tuvi_select">
                                    <option value="solar" selected>Dương lịch (tự đổi sang Âm)</option>
                                    <option value="lunar">Âm lịch (tự đổi sang Dương)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mayhen_tuvi_form_grid_3">
                            <div class="mayhen_tuvi_field">
                                <label for="tuviBirthDay">Ngày sinh (1–31) *</label>
                                <input id="tuviBirthDay" type="number" class="mayhen_tuvi_input" min="1" max="31" placeholder="VD: 15" required>
                            </div>
                            <div class="mayhen_tuvi_field">
                                <label for="tuviBirthMonth">Tháng sinh (1–12) *</label>
                                <input id="tuviBirthMonth" type="number" class="mayhen_tuvi_input" min="1" max="12" placeholder="VD: 8" required>
                            </div>
                            <div class="mayhen_tuvi_field">
                                <label for="tuviBirthYear">Năm sinh (1900–2100) *</label>
                                <input id="tuviBirthYear" type="number" class="mayhen_tuvi_input" min="1900" max="2100" placeholder="VD: 1995" required>
                            </div>
                        </div>

                        <div id="tuviLeapMonthWrap" class="mayhen_tuvi_field mayhen_tuvi_is_hidden">
                            <label class="mayhen_tuvi_inline_check">
                                <input id="tuviIsLeapMonth" type="checkbox" value="1"> Sinh vào tháng nhuận Âm lịch
                            </label>
                        </div>

                        <div id="tuviStep1Err" class="mayhen_tuvi_alert_error" role="alert"></div>

                        <div class="mayhen_tuvi_step_footer">
                            <span class="mayhen_tuvi_privacy_hint">Thông tin ngày sinh lưu riêng tư mặc định</span>
                            <button type="button" class="mayhen_tuvi_btn_primary" data-tuvi-go-next="2">
                                Tiếp tục: Chọn Giờ Sinh &rarr;
                            </button>
                        </div>
                    </div>

                    {{-- TAB 2: GIỜ SINH & ĐỐI CHIẾU LỊCH ÂM – DƯƠNG --}}
                    <div class="mayhen_tuvi_step_panel" data-tuvi-panel="2">
                        <div class="mayhen_tuvi_step_summary_strip">
                            <span id="tuviStep2Summary">Đang tổng hợp thông tin Bước 1...</span>
                            <button type="button" class="mayhen_tuvi_btn_outline mayhen_tuvi_btn_sm" data-tuvi-go-prev="1">Sửa ngày sinh</button>
                        </div>

                        <div class="mayhen_tuvi_form_section_label">Bước 2/3 • Chọn giờ sinh theo đúng mức bạn nhớ</div>
                        <input type="hidden" id="tuviBirthTimeMode" value="exact_time">
                        <div class="mayhen_tuvi_segmented" role="group" aria-label="Mức độ chắc chắn về giờ sinh">
                            <button type="button" class="mayhen_tuvi_seg_btn is-active" data-time-mode-btn="exact_time">Biết rõ giờ &amp; phút</button>
                            <button type="button" class="mayhen_tuvi_seg_btn" data-time-mode-btn="earthly_branch">Biết khung 2 tiếng</button>
                            <button type="button" class="mayhen_tuvi_seg_btn" data-time-mode-btn="time_window">Nhớ khoảng giờ</button>
                            <button type="button" class="mayhen_tuvi_seg_btn" data-time-mode-btn="unknown">Không biết giờ</button>
                        </div>

                        <div class="mayhen_tuvi_field" data-time-field="exact_time">
                            <div class="mayhen_tuvi_form_grid">
                                <div>
                                    <label for="tuviBirthHour">Giờ sinh (0 – 23h) *</label>
                                    <input id="tuviBirthHour" type="number" class="mayhen_tuvi_input" min="0" max="23" placeholder="VD: 6">
                                </div>
                                <div>
                                    <label for="tuviBirthMinute">Phút sinh (0 – 59p)</label>
                                    <input id="tuviBirthMinute" type="number" class="mayhen_tuvi_input" min="0" max="59" value="0" placeholder="VD: 30">
                                </div>
                            </div>
                        </div>

                        <div class="mayhen_tuvi_field mayhen_tuvi_is_hidden" data-time-field="earthly_branch">
                            <label for="tuviBirthBranch">Chọn Giờ Địa Chi *</label>
                            <select id="tuviBirthBranch" class="mayhen_tuvi_select">
                                @foreach($hourBranches as $idx => $hb)
                                    <option value="{{ $idx }}" @selected($idx === 3)>Giờ {{ $hb['name'] }} ({{ $hb['range'] }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mayhen_tuvi_field mayhen_tuvi_is_hidden" data-time-field="time_window">
                            <label for="tuviBirthWindow">Chọn khoảng giờ nhớ mang máng (hệ thống lập các giờ ứng viên để đối chiếu)</label>
                            <select id="tuviBirthWindow" class="mayhen_tuvi_select">
                                @foreach($timeWindows as $wKey => $wMeta)
                                    <option value="{{ $wKey }}">{{ $wMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mayhen_tuvi_field mayhen_tuvi_is_hidden" data-time-field="unknown">
                            <div class="mayhen_tuvi_alert_info">
                                <strong>Minh bạch dữ liệu:</strong> Mây Hẹn tuyệt đối không gán giờ giả 12:00 — hệ thống chỉ phân tích trung thực Bản Mệnh Ngũ Hành &amp; Năm Sinh.
                            </div>
                        </div>

                        {{-- ĐỐI CHIẾU LỊCH ÂM – DƯƠNG TỨC THỜI --}}
                        <div id="tuviCalendarPreviewBox" class="mayhen_tuvi_preview_banner">
                            Nhập giờ sinh để xem quy đổi lịch Âm – Dương Việt Nam &amp; Bản Mệnh Ngũ Hành.
                        </div>

                        <details class="mayhen_tuvi_advanced_box">
                            <summary>⚙ Tùy chọn lịch pháp chuyên sâu (mặc định chuẩn Nam Phái VN • Năm xem {{ $currentYear }})</summary>
                            <div class="mayhen_tuvi_form_grid">
                                <div class="mayhen_tuvi_field">
                                    <label for="tuviTimezone">Múi giờ nơi sinh</label>
                                    <select id="tuviTimezone" class="mayhen_tuvi_select">
                                        <option value="Asia/Ho_Chi_Minh" selected>Việt Nam (UTC+7)</option>
                                        <option value="Asia/Tokyo">Nhật Bản / Hàn Quốc (UTC+9)</option>
                                        <option value="Australia/Sydney">Úc — Sydney</option>
                                        <option value="Europe/Paris">Châu Âu — Paris</option>
                                        <option value="America/Los_Angeles">Hoa Kỳ — California</option>
                                        <option value="America/New_York">Hoa Kỳ — New York</option>
                                    </select>
                                </div>
                                <div class="mayhen_tuvi_field">
                                    <label for="tuviViewedYear">Năm xem Lưu Niên / Tiểu Hạn</label>
                                    <input id="tuviViewedYear" type="number" class="mayhen_tuvi_input" min="1900" max="2100" value="{{ $currentYear }}">
                                </div>
                                <div class="mayhen_tuvi_field">
                                    <label for="tuviLeapRule">Quy ước tháng nhuận</label>
                                    <select id="tuviLeapRule" class="mayhen_tuvi_select">
                                        <option value="split_15" selected>Nam Phái chuẩn (Tách mốc ngày 15)</option>
                                        <option value="keep_month">Giữ nguyên tháng nhuận</option>
                                    </select>
                                </div>
                                <div class="mayhen_tuvi_field">
                                    <label for="tuviLateRatRule">Quy ước giờ Tý muộn (23:00–23:59)</label>
                                    <select id="tuviLateRatRule" class="mayhen_tuvi_select">
                                        <option value="next_lunar_day" selected>Tính sang ngày Âm lịch hôm sau</option>
                                        <option value="keep_day">Giữ nguyên ngày Âm lịch hiện tại</option>
                                    </select>
                                </div>
                            </div>
                        </details>

                        <div id="tuviStep2Err" class="mayhen_tuvi_alert_error" role="alert"></div>

                        <div class="mayhen_tuvi_step_footer">
                            <button type="button" class="mayhen_tuvi_btn_outline" data-tuvi-go-prev="1">&larr; Quay lại Bước 1</button>
                            <button type="button" class="mayhen_tuvi_btn_primary" data-tuvi-go-next="3">
                                Tiếp tục: Chọn Chủ Đề &rarr;
                            </button>
                        </div>
                    </div>

                    {{-- TAB 3: CHỦ ĐỀ & KHAI MỞ LÁ SỐ --}}
                    <div class="mayhen_tuvi_step_panel" data-tuvi-panel="3">
                        <div class="mayhen_tuvi_step_summary_strip">
                            <span id="tuviStep3Summary">Thông tin sinh đã sẵn sàng</span>
                            <button type="button" class="mayhen_tuvi_btn_outline mayhen_tuvi_btn_sm" data-tuvi-go-prev="2">Chỉnh giờ sinh</button>
                        </div>

                        <div class="mayhen_tuvi_form_section_label">Bước 3/3 • Chọn chủ đề bạn muốn luận giải sâu nhất</div>
                        <div class="mayhen_tuvi_pill_group mayhen_tuvi_pill_group--spaced">
                            @foreach($focusTopics as $tKey => $tLabel)
                                <button type="button"
                                        class="mayhen_tuvi_choice_pill {{ $tKey === 'toan_bo' ? 'is-active' : '' }}"
                                        data-tuvi-topic="{{ $tKey }}">
                                    {{ $tLabel }}
                                </button>
                            @endforeach
                        </div>

                        <div class="mayhen_tuvi_alert_info">
                            Hệ thống sẽ lập trọn vẹn <strong>12 Thiên Mệnh Bài xòe quạt</strong>, <strong>Thiên Bàn 4&times;4</strong> và <strong>Luận Giải AI 6 Tầng</strong> theo bộ quy tắc công bố (họ tên, email &amp; SĐT không gửi sang nhà cung cấp AI).<br>
                            <strong>Lưu ý thời gian xử lý:</strong> Quá trình tổng hợp luận giải AI chi tiết thường mất khoảng <strong>2–5 phút</strong>; vui lòng giữ màn hình trong lúc hoàn thiện.
                        </div>

                        <div id="tuviWizardErrorBox" class="mayhen_tuvi_alert_error" role="alert"></div>

                        <div class="mayhen_tuvi_step_footer">
                            <button type="button" class="mayhen_tuvi_btn_outline" data-tuvi-go-prev="2">&larr; Quay lại Bước 2</button>
                            <button type="button" id="tuviSubmitGenerateBtn" class="mayhen_tuvi_btn_primary">
                                ✦ Lập Lá Số &amp; Khai Mở 12 Thiên Mệnh Bài (Miễn Phí)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </section>

    {{-- 2. XEM TRƯỚC THẬP NHỊ THIÊN MỆNH BÀI 3D — SÂN KHẤU VÒM CUNG THIÊN VĂN KẾT NỐI ĐỘNG --}}
    <section class="mayhen_tuvi_deck_section mayhen_tuvi_deck_section--editorial">
        <canvas class="mayhen_tuvi_starfield_canvas" aria-hidden="true"></canvas>
        <div class="mayhen_tuvi_deck_bg_dots" aria-hidden="true"></div>
        <div class="mayhen_tuvi_hero_container">
            <div class="mayhen_tuvi_deck_head">
                <div class="mayhen_tuvi_deck_copy">
                    <span class="mayhen_tuvi_kicker">
                        <span class="mayhen_tuvi_kicker_dot" aria-hidden="true"></span>
                        <span>Lá Số Minh Họa &bull; Không Phải Tarot Ngẫu Nhiên &bull; 12 Cung Thật Đồng Bộ Thiên Bàn</span>
                    </span>
                    <h2>Xem Trước <span>Thập Nhị Thiên Mệnh Bài 3D</span> (Lá Số Minh Họa)</h2>
                    <p>
                        Đây là <strong>lá số minh họa</strong> (15/08/1995 Dương lịch, giờ Mão, Nữ mệnh) giúp bạn trải nghiệm cách 12 lá bài đồng bộ trực tiếp với Thiên Bàn 4&times;4 — lật bao nhiêu lần dữ liệu sao vẫn giữ nguyên.
                        Đã mở thử: <strong data-tuvi-explored-count>0/12</strong> lá.
                    </p>
                </div>
                <div class="mayhen_tuvi_btn_row mayhen_tuvi_deck_controls">
                    <div class="mayhen_tuvi_quality_bar" role="group" aria-label="Chất lượng hiệu ứng">
                        <button type="button" class="mayhen_tuvi_quality_btn" data-tuvi-quality="high">Đầy đủ 3D</button>
                        <button type="button" class="mayhen_tuvi_quality_btn" data-tuvi-quality="balanced">Cân bằng</button>
                        <button type="button" class="mayhen_tuvi_quality_btn" data-tuvi-quality="lightweight">Nhẹ máy</button>
                    </div>
                    <button type="button" class="mayhen_tuvi_btn_gold mayhen_tuvi_btn_sm" data-tuvi-deck-reveal-all>Lật mở 12 lá</button>
                    <button type="button" class="mayhen_tuvi_btn_outline mayhen_tuvi_btn_sm" data-tuvi-deck-reset>Úp gọn quạt</button>
                </div>
            </div>

            <div class="mayhen_tuvi_fan_stage" data-tuvi-fan-stage>
                {{-- Vòm cung thiên văn 12 cung kết nối động phía sau quạt 3D --}}
                <svg class="mayhen_tuvi_fan_arc_svg" viewBox="0 0 1120 370" preserveAspectRatio="xMidYMax meet" aria-hidden="true">
                    <defs>
                        <path id="mhFanArcOuter" d="M 90 345 A 470 470 0 0 1 1030 345" />
                        <path id="mhFanArcMid" d="M 165 345 A 395 395 0 0 1 955 345" />
                        <path id="mhFanArcInner" d="M 265 345 A 295 295 0 0 1 855 345" />
                    </defs>

                    {{-- 3 Vòm cung đồng tâm hairline Vàng Champagne --}}
                    <g class="mayhen_tuvi_arc_base">
                        <use href="#mhFanArcOuter" />
                        <use href="#mhFanArcInner" />
                    </g>

                    {{-- Vòm cung nét đứt kết nối 12 cung chuyển động --}}
                    <g class="mayhen_tuvi_arc_flow">
                        <use href="#mhFanArcMid" class="is-arc-dash-a" />
                        <use href="#mhFanArcOuter" class="is-arc-dash-b" />
                    </g>

                    {{-- Các tia hướng tâm chia nhịp thiên văn --}}
                    <g class="mayhen_tuvi_arc_rays">
                        <line x1="560" y1="345" x2="180" y2="128" />
                        <line x1="560" y1="345" x2="325" y2="32" />
                        <line x1="560" y1="345" x2="560" y2="8" />
                        <line x1="560" y1="345" x2="795" y2="32" />
                        <line x1="560" y1="345" x2="940" y2="128" />
                    </g>

                    {{-- 5 Hạt xung tín hiệu chạy 2 chiều dọc vòm cung quạt --}}
                    <g class="mayhen_tuvi_arc_pulses">
                        <circle r="3.4" class="is-pulse-crimson">
                            <animateMotion dur="5.2s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                <mpath href="#mhFanArcOuter" />
                            </animateMotion>
                        </circle>
                        <circle r="3" class="is-pulse-gold">
                            <animateMotion dur="5.2s" begin="2.6s" repeatCount="indefinite" keyPoints="1;0" keyTimes="0;1" calcMode="linear">
                                <mpath href="#mhFanArcOuter" />
                            </animateMotion>
                        </circle>
                        <circle r="3.2" class="is-pulse-crimson">
                            <animateMotion dur="4.4s" begin="0.8s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                <mpath href="#mhFanArcMid" />
                            </animateMotion>
                        </circle>
                        <circle r="2.8" class="is-pulse-gold">
                            <animateMotion dur="4.4s" begin="2.9s" repeatCount="indefinite" keyPoints="1;0" keyTimes="0;1" calcMode="linear">
                                <mpath href="#mhFanArcMid" />
                            </animateMotion>
                        </circle>
                        <circle r="2.6" class="is-pulse-crimson">
                            <animateMotion dur="3.8s" begin="1.4s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                <mpath href="#mhFanArcInner" />
                            </animateMotion>
                        </circle>
                    </g>

                    {{-- Điểm neo 2 đầu vòm cung --}}
                    <g class="mayhen_tuvi_arc_anchors">
                        <circle cx="90" cy="345" r="3" />
                        <circle cx="1030" cy="345" r="3" />
                        <circle cx="165" cy="345" r="2.6" />
                        <circle cx="955" cy="345" r="2.6" />
                    </g>
                </svg>

                <div class="mayhen_tuvi_fan_hand" data-tuvi-deck-carousel></div>
            </div>
            <p class="mayhen_tuvi_fan_hint">
                <span class="mayhen_tuvi_fan_hint_dot" aria-hidden="true"></span>
                <span>Rê chuột để tách nhẹ từng lá bài trên quạt &bull; Bấm vào bất kỳ lá nào để lật 3D mở giải mã cung</span>
            </p>
            <div class="mayhen_tuvi_card_drawer" data-tuvi-card-drawer aria-live="polite"></div>
        </div>
    </section>

    {{-- 2B. BẢNG LÁ SỐ TỬ VI 4x4 TRUYỀN THỐNG CHUẨN NAM PHÁI (XEM TRƯỚC TƯƠNG TÁC) --}}
    @if(! empty($demoChart['palaces_by_branch']))
        <section class="mayhen_tuvi_section_light mayhen_tuvi_laso_preview_section" id="mayhenTuViDemoBoardSection">
            <div class="mayhen_tuvi_container">
                <div class="mayhen_tuvi_section_head">
                    <span class="mayhen_tuvi_badge">Lá Số Minh Họa • Thiên Bàn 4×4 ({{ $ruleCode }})</span>
                    <h2>Bảng Lá Số Tử Vi 12 Cung Trực Quan (Lá Số Minh Họa)</h2>
                    <p>
                        Cấu trúc 12 cung cố định theo 12 Địa Chi với đầy đủ 14 Chính Tinh (màu Ngũ Hành &amp; Miếu/Vượng/Đắc/Bình/Hãm), Phụ tinh, Tứ Hóa, 3 vòng sao Thái Tuế – Bác Sĩ – Tràng Sinh, Tuần/Triệt và tia nối Tam Phương Tứ Chính. Nhấn vào từng cung hoặc sao để đối chiếu chi tiết.
                    </p>
                </div>

                @include('client.pages.tuvi.partials.laso-board', [
                    'chart' => $demoChart,
                    'nickname' => $demoChart['nickname'] ?? 'Lá Số Mẫu Mây Hẹn',
                    'showExportControls' => true,
                    'isDemo' => true,
                ])
            </div>
        </section>
    @endif

    {{-- 3. LÁ SỐ GẦN ĐÂY CỦA THÀNH VIÊN (NẾU ĐÃ ĐĂNG NHẬP) --}}
    @if($recentCharts->isNotEmpty())
        <section class="mayhen_tuvi_section_ivory">
            <div class="mayhen_tuvi_container">
                <div class="mayhen_tuvi_section_head">
                    <h2>Hồ Sơ Thiên Mệnh Gần Đây Của Bạn</h2>
                    <p>Toàn bộ lá số được lưu ở chế độ riêng tư mặc định (chặn truy cập 403 &amp; noindex), kèm lịch sử phiên bản khi bạn cập nhật giờ sinh.</p>
                </div>
                <div class="mayhen_tuvi_wiki_grid">
                    @foreach($recentCharts as $rc)
                        <div class="mayhen_tuvi_card">
                            <span class="mayhen_tuvi_badge">v{{ $rc->version_number }} • Lưu niên {{ $rc->viewed_year }}</span>
                            <h3>{{ $rc->profile?->nickname ?: 'Hồ Sơ Thiên Mệnh' }}</h3>
                            <p class="mayhen_tuvi_card_excerpt">
                                {{ $rc->interpretation_json['headline'] ?? 'Lá số Tử Vi theo bộ quy tắc Nam Phái Việt Nam.' }}
                            </p>
                            <a href="{{ route('tuvi.show', $rc->slug) }}" class="mayhen_tuvi_btn_outline mayhen_tuvi_btn_sm">Mở Lá Số &amp; 12 Thẻ 3D &rarr;</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 4. NHÂN DUYÊN SONG MỆNH & BÁCH KHOA TỬ VI CÔNG KHAI --}}
    <section class="mayhen_tuvi_section_light">
        <div class="mayhen_tuvi_container">
            <div class="mayhen_tuvi_synastry_stage">
                <span class="mayhen_tuvi_kicker">✦ Dành Riêng Cho Cặp Đôi &amp; Hôn Nhân Việt Nam</span>
                <h2 class="mayhen_tuvi_synastry_h2">
                    Nhân Duyên Song Mệnh — Nhật · Nguyệt · Duyên
                </h2>
                <p class="mayhen_tuvi_synastry_p">
                    Đối chiếu hai lá số độc lập trên 10 chủ đề thực tế của tình yêu, giao tiếp, tài chính chung và hòa hợp hai bên gia đình.
                    <strong>Tuyệt đối không chấm điểm % hợp tuổi hay phán định chia ly.</strong>
                </p>

                <div class="mayhen_tuvi_synastry_duet">
                    <div class="mayhen_tuvi_duet_card mayhen_tuvi_duet_card--sun">
                        <span class="mayhen_tuvi_duet_label">NHẬT MỆNH</span>
                        <div class="mayhen_tuvi_duet_hanzi">日</div>
                        <div class="mayhen_tuvi_duet_sub">Lá số người thứ nhất</div>
                    </div>
                    <div class="mayhen_tuvi_duet_medallion" aria-hidden="true">緣</div>
                    <div class="mayhen_tuvi_duet_card mayhen_tuvi_duet_card--moon">
                        <span class="mayhen_tuvi_duet_label">NGUYỆT MỆNH</span>
                        <div class="mayhen_tuvi_duet_hanzi">月</div>
                        <div class="mayhen_tuvi_duet_sub">Lá số người đồng hành</div>
                    </div>
                </div>

                <a href="{{ route('tuvi.synastry.index') }}" class="mayhen_tuvi_btn_gold">
                    ✦ Mở Không Gian Nhân Duyên Song Mệnh &rarr;
                </a>
            </div>

            {{-- BÁCH KHOA TỬ VI --}}
            <div class="mayhen_tuvi_section_head">
                <h2>Bách Khoa Tử Vi Đẩu Số Công Khai</h2>
                <p>Kho tri thức phân tách rõ hệ thống quy tắc truyền thống với góc nhìn ứng dụng hiện đại để bạn tự tra cứu và kiểm chứng.</p>
            </div>

            <div class="mayhen_tuvi_wiki_grid">
                <a href="{{ route('tuvi.palaces') }}" class="mayhen_tuvi_card mayhen_tuvi_card_link">
                    <span class="mayhen_tuvi_badge">12 Cung Chức Năng</span>
                    <h3>Ý Nghĩa 12 Cung Tử Vi</h3>
                    <p>Từ Mệnh, Phu Thê, Quan Lộc, Tài Bạch tới Điền Trạch, Phúc Đức — kèm cách đọc Vô Chính Diệu và đính chính ngộ nhận.</p>
                </a>
                <a href="{{ route('tuvi.stars') }}" class="mayhen_tuvi_card mayhen_tuvi_card_link">
                    <span class="mayhen_tuvi_badge">14 Chính Tinh &amp; Phụ Tinh</span>
                    <h3>Từ Điển Tinh Diệu &amp; Tứ Hóa</h3>
                    <p>Tra cứu Tử Vi, Thiên Phủ, Thái Dương, Thái Âm, Thiên Lương... cùng quy ước Tứ Hóa Nam Phái minh bạch.</p>
                </a>
                <a href="{{ route('tuvi.patterns') }}" class="mayhen_tuvi_card mayhen_tuvi_card_link">
                    <span class="mayhen_tuvi_badge">Cách Cục Kiểm Chứng</span>
                    <h3>Hệ Thống Cách Cục Tử Vi</h3>
                    <p>Tử Phủ Vũ Tướng, Sát Phá Tham, Cơ Nguyệt Đồng Lương, Nhật Nguyệt Tịnh Minh... kèm điều kiện định lượng rõ ràng.</p>
                </a>
                <a href="{{ route('tuvi.zodiacs') }}" class="mayhen_tuvi_card mayhen_tuvi_card_link">
                    <span class="mayhen_tuvi_badge">12 Con Giáp</span>
                    <h3>Tổng Quan 12 Địa Chi</h3>
                    <p>Phân biệt rõ Tử Vi 12 Con Giáp theo năm sinh với Tử Vi Đẩu Số 12 cung đầy đủ theo ngày giờ sinh.</p>
                </a>
                <a href="{{ route('tuvi.yearly') }}" class="mayhen_tuvi_card mayhen_tuvi_card_link">
                    <span class="mayhen_tuvi_badge">Đại Hạn • Tiểu Hạn • Lưu Niên</span>
                    <h3>Cách Đọc Vận Trình Theo Năm</h3>
                    <p>Hiểu đúng sự phối hợp giữa Đại Hạn 10 năm, Tiểu Hạn và Lưu Niên năm {{ $currentYear }} mà không lo sợ hạn năm.</p>
                </a>
                <a href="{{ route('iching.index') }}" class="mayhen_tuvi_card mayhen_tuvi_card_link">
                    <span class="mayhen_tuvi_badge">Hệ Sinh Thái Mây Hẹn</span>
                    <h3>Mây Hẹn Dịch Tâm (Kinh Dịch)</h3>
                    <p>Tử Vi soi chiều dài bản mệnh; Kinh Dịch giúp quán chiếu một tình huống cụ thể ngay lúc bạn cần cân nhắc.</p>
                </a>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         5. PILLAR KNOWLEDGE HUB SSR — CHUẨN SEO, GEO, AEO & E-E-A-T
         ===================================================================== --}}
    <section class="mayhen_tuvi_section_ivory mayhen_tuvi_edu_section" id="kien-thuc-tu-vi">
        <div class="mayhen_tuvi_container">
            {{-- 5.1 TỬ VI ĐẨU SỐ LÀ GÌ & PHÂN BIỆT VỚI CÁC HỆ THỐNG KHÁC --}}
            <article class="mayhen_tuvi_edu_block">
                <div class="mayhen_tuvi_section_head">
                    <span class="mayhen_tuvi_badge">Tổng Quan Văn Hóa &amp; Học Thuật</span>
                    <h2>Tử Vi Là Gì? Tìm Hiểu Tử Vi Đẩu Số</h2>
                    <p>
                        <strong>Tử Vi Đẩu Số</strong> là hệ thống luận đoán cổ truyền phương Đông dựa trên 4 dữ liệu đầu vào (năm, tháng, ngày, giờ sinh Âm lịch và tham số Âm Dương) để lập thành Thiên Bàn 12 cung với 14 Chính Tinh và hơn 90 Phụ Tinh. Đây là di sản văn hóa dùng để suy ngẫm bản thân, không phải phương pháp khoa học dự đoán chắc chắn tương lai.
                    </p>
                </div>

                <div class="mayhen_tuvi_table_wrap">
                    <table class="mayhen_tuvi_edu_table">
                        <caption>So sánh Tử Vi Đẩu Số với các hệ thống luận đoán phổ biến khác</caption>
                        <thead>
                            <tr>
                                <th scope="col">Hệ thống</th>
                                <th scope="col">Dữ liệu đầu vào chính</th>
                                <th scope="col">Cấu trúc cốt lõi</th>
                                <th scope="col">Điểm khác biệt với Tử Vi Đẩu Số</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Tử Vi Đẩu Số</strong></td>
                                <td>Năm, tháng, ngày, giờ Âm lịch &amp; Âm Dương</td>
                                <td>12 cung cố định, 14 Chính Tinh, Phụ Tinh, Tứ Hóa, Đại/Tiểu Hạn</td>
                                <td>Đọc mạng lưới liên kết 12 lĩnh vực đời sống theo Tam Phương Tứ Chính.</td>
                            </tr>
                            <tr>
                                <td><strong>Tử Vi 12 Con Giáp</strong></td>
                                <td>Chỉ dùng năm sinh (12 Địa Chi)</td>
                                <td>Phân loại chung theo 12 con giáp (Tý – Hợi)</td>
                                <td>Không có giờ sinh, không lập Thiên Bàn 12 cung cá nhân hóa.</td>
                            </tr>
                            <tr>
                                <td><strong>Bát Tự (Tứ Trụ)</strong></td>
                                <td>Năm, tháng, ngày, giờ theo 24 Tiết Khí</td>
                                <td>4 trụ Can Chi (8 chữ), Nhật Chủ, Thập Thần, Dụng Thần</td>
                                <td>Đổi năm theo Lập Xuân và cân bằng Ngũ Hành trực tiếp thay vì an hệ sao Tử Vi.</td>
                            </tr>
                            <tr>
                                <td><strong>Cao Ly Đầu Hình</strong></td>
                                <td>Thiên Can chồng &times; Địa Chi vợ</td>
                                <td>120 tổ hợp có hướng quy chiếu về 6 Lục Cảnh</td>
                                <td>Chuyên dùng đối chiếu tuổi vợ chồng dân gian, không lập lá số cá nhân 12 cung.</td>
                            </tr>
                            <tr>
                                <td><strong>Thần Số Học</strong></td>
                                <td>Ngày sinh Dương lịch &amp; họ tên</td>
                                <td>Các con số chủ đạo (1–9, 11, 22, 33) theo hệ Pythagoras</td>
                                <td>Không dùng lịch Âm – Dương hay hệ thống sao phương Đông.</td>
                            </tr>
                            <tr>
                                <td><strong>Chiêm Tinh Phương Tây</strong></td>
                                <td>Ngày, giờ, tọa độ địa lý nơi sinh</td>
                                <td>12 Cung Hoàng Đạo, hành tinh thiên văn &amp; góc chiếu</td>
                                <td>Dựa trên hoàng đạo thực của Mặt Trời/hành tinh, khác hệ sao biểu tượng của Tử Vi.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>

            {{-- 5.2 CÁCH LẬP LÁ SỐ TỬ VI 10 BƯỚC & VÍ DỤ KIỂM CHỨNG --}}
            <article class="mayhen_tuvi_edu_block">
                <div class="mayhen_tuvi_section_head">
                    <span class="mayhen_tuvi_badge">Quy Trình Tất Định 10 Bước</span>
                    <h2>Cách Lập Lá Số Tử Vi Theo Ngày Giờ Sinh</h2>
                    <p>
                        Mọi lá số trên Mây Hẹn được lập hoàn toàn bằng thuật toán xác định (<strong>{{ $ruleCode }}</strong>) qua 10 bước tuần tự trước khi hiển thị ra Thiên Bàn, 12 Thiên Mệnh Bài 3D và chuyển sang AI diễn giải:
                    </p>
                </div>

                <ol class="mayhen_tuvi_steps_list">
                    <li><strong>Xác định dữ liệu sinh:</strong> Ngày, tháng, năm, giờ sinh, loại lịch, múi giờ nơi sinh và tham số Âm Dương.</li>
                    <li><strong>Chuyển đổi lịch Âm – Dương:</strong> Quy đổi hai chiều chuẩn Việt Nam (UTC+7 hoặc múi giờ nơi sinh), xử lý ranh giới Giờ Tý muộn (23:00–23:59) và tháng nhuận.</li>
                    <li><strong>Xác định Tứ Trụ Can Chi:</strong> Tính Can Chi Năm (Nạp Âm Bản Mệnh), Tháng (Ngũ Hổ Độn), Ngày (Julian Day Number) và Giờ (Ngũ Thử Độn).</li>
                    <li><strong>An Cung Mệnh &amp; Cung Thân:</strong> Từ cung Dần đếm thuận đến tháng sinh, rồi đếm nghịch đến giờ sinh để an Cung Mệnh; đếm thuận đến giờ sinh để an Cung Thân.</li>
                    <li><strong>Xác định Ngũ Hành Cục:</strong> Tra Can cung Mệnh kết hợp Địa Chi cung Mệnh để định Thủy Nhị, Mộc Tam, Kim Tứ, Thổ Ngũ hay Hỏa Lục Cục (khác với Bản Mệnh Nạp Âm năm sinh).</li>
                    <li><strong>An 14 Chính Tinh:</strong> Dựa trên Ngũ Hành Cục và ngày sinh Âm lịch để định vị trí sao Tử Vi, từ đó an trọn vòng Tử Vi (6 sao) và vòng Thiên Phủ (8 sao).</li>
                    <li><strong>An Phụ Tinh:</strong> An các nhóm sao theo Thiên Can năm, Địa Chi năm, tháng sinh, ngày sinh và giờ sinh (Lục Cát, Lục Sát, Đào Hồng, Khôi Việt...).</li>
                    <li><strong>An Tứ Hóa, Tuần – Triệt &amp; 3 Vòng Sao:</strong> An Hóa Lộc – Quyền – Khoa – Kỵ theo Thiên Can năm sinh, định vị Tuần Không – Triệt Lộ, vòng Thái Tuế, vòng Bác Sĩ và vòng Tràng Sinh.</li>
                    <li><strong>Xác định Đại Hạn, Tiểu Hạn &amp; Lưu Niên:</strong> Khởi tuổi Đại Hạn bằng số Cục theo chiều thuận (Dương Nam / Âm Nữ) hoặc nghịch (Âm Nam / Dương Nữ), kết hợp Tiểu Hạn và sao lưu theo năm xem.</li>
                    <li><strong>Kiểm định dữ liệu lá số:</strong> Xác nhận đủ 12 cung, đủ 14 chính tinh và cấu trúc Tam Phương Tứ Chính trước khi render hoặc gửi bản tóm tắt ẩn danh cho AI.</li>
                </ol>

                @if(! empty($demoSum))
                    <div class="mayhen_tuvi_example_box">
                        <h3>Ví dụ cố định đã kiểm chứng trực tiếp bằng Engine ({{ $ruleCode }})</h3>
                        <p>
                            Đầu vào mẫu: <strong>Nữ mệnh</strong>, sinh ngày Dương lịch <strong>{{ $demoBirth['solar']['label'] ?? '15/08/1995' }}</strong>, <strong>Giờ Mão (05:00–06:59)</strong>, múi giờ <code>Asia/Ho_Chi_Minh</code>.
                            Kết quả quy đổi Âm lịch: <strong>{{ $demoBirth['lunar']['label'] ?? '' }}</strong> &bull;
                            Bản Mệnh Nạp Âm: <strong>{{ $demoSum['nap_am']['name'] ?? '' }} ({{ $demoSum['nap_am']['element'] ?? '' }})</strong> &bull;
                            Ngũ Hành Cục: <strong>{{ $demoSum['cuc']['name'] ?? '' }}</strong> &bull;
                            Cung Mệnh tại <strong>{{ $demoSum['menh_branch_name'] ?? '' }}</strong> &bull;
                            Cung Thân cư <strong>{{ $demoSum['than_palace_name'] ?? '' }}</strong>.
                            Bạn có thể đối chiếu trực tiếp toàn bộ 12 cung và 14 chính tinh của ví dụ này ngay trên <em>Lá Số Minh Họa</em> ở phía trên.
                        </p>
                    </div>
                @endif
            </article>

            {{-- 5.3 BẢNG Ý NGHĨA 12 CUNG (SSR TỪ SINGLE SOURCE OF TRUTH $palacesMeta) --}}
            <article class="mayhen_tuvi_edu_block">
                <div class="mayhen_tuvi_section_head">
                    <span class="mayhen_tuvi_badge">Single Source of Truth • 12 Cung Chức Năng</span>
                    <h2>Ý Nghĩa 12 Cung Trong Lá Số Tử Vi</h2>
                    <p>
                        Thiên Bàn Tử Vi Đẩu Số gồm đúng <strong>12 cung chức năng</strong> đại diện cho các khía cạnh đời sống. <strong>Cung Thân</strong> không phải cung thứ 13 độc lập mà luôn đồng cung tại một trong 6 cung thực tế (Mệnh, Phúc Đức, Quan Lộc, Thiên Di, Tài Bạch hoặc Phu Thê). Các cung như Tật Ách, Tử Tức hay Phu Thê mang ý nghĩa biểu tượng văn hóa, tuyệt đối không dùng để chẩn đoán bệnh y khoa, dự đoán sinh sản hay phán định ly hôn.
                    </p>
                </div>

                <div class="mayhen_tuvi_table_wrap">
                    <table class="mayhen_tuvi_edu_table">
                        <caption>Bảng tra cứu ý nghĩa 12 cung chức năng trong Tử Vi Đẩu Số</caption>
                        <thead>
                            <tr>
                                <th scope="col">Cung (Hán tự)</th>
                                <th scope="col">Chủ đề biểu tượng</th>
                                <th scope="col">Ý nghĩa truyền thống &amp; góc nhìn hiện đại</th>
                                <th scope="col">Lưu ý &amp; giới hạn diễn giải</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($palacesMeta as $pMeta)
                                <tr>
                                    <td><strong>{{ $pMeta['name'] }}</strong> <span class="mayhen_tuvi_hanzi_muted">({{ $pMeta['hanzi'] ?? '' }})</span></td>
                                    <td>{{ $pMeta['card_subtitle'] ?? '' }}</td>
                                    <td>{{ $pMeta['classical_meaning'] ?? '' }} {{ $pMeta['modern_meaning'] ?? '' }}</td>
                                    <td>{{ $pMeta['common_misconception'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>

            {{-- 5.4 BẢNG 14 CHÍNH TINH (SSR TỪ SINGLE SOURCE OF TRUTH $majorStarsMeta) --}}
            <article class="mayhen_tuvi_edu_block">
                <div class="mayhen_tuvi_section_head">
                    <span class="mayhen_tuvi_badge">Single Source of Truth • 14 Chính Tinh</span>
                    <h2>14 Chính Tinh Trong Tử Vi Đẩu Số</h2>
                    <p>
                        14 Chính Tinh được chia thành 2 vòng sao: <strong>Vòng Tử Vi (6 sao)</strong> và <strong>Vòng Thiên Phủ (8 sao)</strong>. Trong phương pháp truyền thống, không đọc đơn lẻ một sao để gán tính cách cố định mà luôn xem đồng thời độ sáng (Miếu – Vượng – Đắc – Bình – Hãm), phụ tinh hội chiếu, Tứ Hóa và Tam Phương Tứ Chính.
                    </p>
                </div>

                <div class="mayhen_tuvi_table_wrap">
                    <table class="mayhen_tuvi_edu_table">
                        <caption>Bảng tổng hợp 14 Chính Tinh Tử Vi Đẩu Số (Nguồn: dữ liệu chuẩn hóa {{ $ruleCode }})</caption>
                        <thead>
                            <tr>
                                <th scope="col">Chính Tinh</th>
                                <th scope="col">Vòng &amp; Ngũ Hành</th>
                                <th scope="col">Hình tượng biểu trưng</th>
                                <th scope="col">Ý nghĩa cốt lõi &amp; Lưu ý khi đọc sao</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($majorStarsMeta as $sMeta)
                                <tr>
                                    <td><strong>{{ $sMeta['name'] }}</strong> <span class="mayhen_tuvi_hanzi_muted">({{ $sMeta['hanzi'] ?? '' }})</span></td>
                                    <td>{{ ($sMeta['ring'] ?? '') === 'tu_vi' ? 'Vòng Tử Vi' : 'Vòng Thiên Phủ' }} &bull; {{ $sMeta['yin_yang'] ?? '' }} {{ $sMeta['element'] ?? '' }}</td>
                                    <td>{{ $sMeta['archetype'] ?? '' }}</td>
                                    <td>{{ $sMeta['core_meaning'] ?? '' }} <em>Lưu ý:</em> {{ $sMeta['watch_outs'] ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </article>

            {{-- 5.5 HƯỚNG DẪN ĐỌC LÁ SỐ & ĐẠI HẠN / TIỂU HẠN / LƯU NIÊN --}}
            <article class="mayhen_tuvi_edu_block">
                <div class="mayhen_tuvi_edu_split">
                    <div class="mayhen_tuvi_edu_col">
                        <span class="mayhen_tuvi_badge">Cho Người Mới Bắt Đầu</span>
                        <h2>Hướng Dẫn Đọc Lá Số Tử Vi Cho Người Mới</h2>
                        <ul class="mayhen_tuvi_bullet_list">
                            <li><strong>Độ sáng sao (M, V, Đ, B, H):</strong> Ký hiệu <em>Miếu (M)</em>, <em>Vượng (V)</em>, <em>Đắc (Đ)</em>, <em>Bình (B)</em>, <em>Hãm (H)</em> mô tả trạng thái biểu tượng của sao tại từng Địa Chi, không phải điểm số tốt xấu tuyệt đối.</li>
                            <li><strong>Cung Vô Chính Diệu (VCD):</strong> Cung không có 1 trong 14 Chính Tinh tọa thủ; cần xem chính tinh tại cung xung chiếu, hai cung tam hợp và vai trò của Tuần – Triệt.</li>
                            <li><strong>Tứ Hóa (Lộc – Quyền – Khoa – Kỵ):</strong> Bốn trạng thái chuyển hóa an theo Thiên Can năm sinh, làm nổi bật điểm thuận lợi, năng lực chủ động, sự hỗ trợ tri thức hoặc điểm cần thận trọng.</li>
                            <li><strong>Tuần Không &amp; Triệt Lộ:</strong> Hai yếu tố tạo độ chặn/điều tiết lực sao tại 2 cung liền kề, thường được xem cùng trạng thái Miếu/Hãm của chính tinh.</li>
                            <li><strong>Tam Phương Tứ Chính:</strong> Mỗi cung luôn liên kết trực tiếp với 2 cung Tam Hợp và 1 cung Xung Chiếu (nhấn vào bất kỳ ô cung nào trên Thiên Bàn 4&times;4 để xem tia nối trực tiếp).</li>
                        </ul>
                    </div>

                    <div class="mayhen_tuvi_edu_col">
                        <span class="mayhen_tuvi_badge">Các Lớp Thời Gian</span>
                        <h2>Đại Hạn, Tiểu Hạn Và Lưu Niên Là Gì?</h2>
                        <ul class="mayhen_tuvi_bullet_list">
                            <li><strong>Đại Hạn (chu kỳ 10 năm):</strong> Khởi từ Cung Mệnh với số tuổi bắt đầu bằng số Ngũ Hành Cục (2, 3, 4, 5 hoặc 6 tuổi), đi thuận hoặc nghịch tùy Âm Dương Nam Nữ, phản ánh chủ đề trọng tâm của từng chặng 10 năm.</li>
                            <li><strong>Tiểu Hạn (chu kỳ 1 năm):</strong> Xác định một cung đại diện cho từng năm tuổi âm lịch, dùng để đối chiếu phối hợp với Đại Hạn hiện hành.</li>
                            <li><strong>Lưu Niên &amp; Sao Lưu:</strong> An theo Can Chi của năm đang xem (ví dụ năm {{ $currentYear }}), gồm Lưu Thái Tuế, Lưu Lộc Tồn, Lưu Thiên Mã... được đánh dấu tách biệt với sao bản mệnh trên Thiên Bàn.</li>
                            <li><strong>Giới hạn diễn giải:</strong> Dữ liệu an hạn chỉ mang tính gợi mở nhịp độ chiêm nghiệm theo từng giai đoạn, không phải lịch dự báo tai nạn, bệnh tật hay biến cố chắc chắn xảy ra.</li>
                        </ul>
                    </div>
                </div>
            </article>

            {{-- 5.6 KHÔNG BIẾT GIỜ SINH CÓ LẬP ĐƯỢC LÁ SỐ KHÔNG? --}}
            <article class="mayhen_tuvi_edu_block">
                <div class="mayhen_tuvi_section_head">
                    <span class="mayhen_tuvi_badge">Minh Bạch Dữ Liệu Đầu Vào</span>
                    <h2>Không Biết Giờ Sinh Có Lập Được Lá Số Tử Vi Không?</h2>
                    <p>
                        <strong>Giờ sinh là dữ liệu quan trọng để xác định vị trí Cung Mệnh, Cung Thân và nhiều sao trong Tử Vi Đẩu Số.</strong> Nếu không biết giờ sinh, không thể mặc định rằng một lá số đầy đủ được lập ra là chính xác theo quy tắc đang sử dụng.
                    </p>
                </div>

                <div class="mayhen_tuvi_table_wrap">
                    <table class="mayhen_tuvi_edu_table">
                        <caption>Cách Mây Hẹn xử lý 4 mức độ chính xác của giờ sinh</caption>
                        <thead>
                            <tr>
                                <th scope="col">Mức độ nhớ giờ sinh</th>
                                <th scope="col">Cách công cụ Mây Hẹn xử lý</th>
                                <th scope="col">Phạm vi dữ liệu xác định được</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>1. Biết rõ giờ &amp; phút</strong></td>
                                <td>Chuyển sang giờ Địa Chi theo múi giờ nơi sinh và quy ước giờ Tý công bố.</td>
                                <td>Đầy đủ Thiên Bàn 12 cung, 14 chính tinh, phụ tinh, Tứ Hóa và Đại/Tiểu Hạn.</td>
                            </tr>
                            <tr>
                                <td><strong>2. Biết khung 2 tiếng</strong></td>
                                <td>Chọn trực tiếp 1 trong 12 giờ Địa Chi (Tý, Sửu, Dần... Hợi).</td>
                                <td>Đầy đủ Thiên Bàn 12 cung theo khung giờ Địa Chi đã chọn.</td>
                            </tr>
                            <tr>
                                <td><strong>3. Chỉ nhớ khoảng giờ</strong></td>
                                <td>Lập danh sách các khung giờ ứng viên trong buổi (ví dụ Buổi sáng: Mão, Thìn, Tỵ) để bạn đối chiếu điểm thay đổi.</td>
                                <td>So sánh trực tiếp các cấu trúc thay đổi theo giờ; không gán % tin cậy giả.</td>
                            </tr>
                            <tr>
                                <td><strong>4. Không biết giờ sinh</strong></td>
                                <td><strong>Tuyệt đối không gán giờ giả 12:00.</strong> Kích hoạt chế độ <code>partial_no_birth_hour</code>.</td>
                                <td>Chỉ trình bày Bản Mệnh Nạp Âm, Can Chi Năm/Tháng/Ngày và Địa Chi con giáp; AI không tự bịa 12 cung.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>

            {{-- 5.7 TÍNH NĂNG THEO GÓI, PHƯƠNG PHÁP LUẬN & QUYỀN RIÊNG TƯ --}}
            <article class="mayhen_tuvi_edu_block">
                <div class="mayhen_tuvi_section_head">
                    <span class="mayhen_tuvi_badge">Minh Bạch Quyền Lợi &amp; Quy Tắc</span>
                    <h2>Công Cụ Xem Tử Vi Mây Hẹn Có Những Tính Năng Gì?</h2>
                    <p>Toàn bộ quyền lợi theo từng hạng tài khoản được đồng bộ trực tiếp từ cấu hình hệ thống (không tạo gói giả hay khóa thông tin bằng cảnh báo gây sợ hãi):</p>
                </div>

                <div class="mayhen_tuvi_table_wrap">
                    <table class="mayhen_tuvi_edu_table">
                        <caption>So sánh quyền lợi thực tế các gói tài khoản Tử Vi Mây Hẹn</caption>
                        <thead>
                            <tr>
                                <th scope="col">Hạng tài khoản</th>
                                <th scope="col">Trải nghiệm mẫu &amp; Bách khoa</th>
                                <th scope="col">Lập lá số cá nhân &amp; Luận giải AI 6 tầng</th>
                                <th scope="col">Lưu Hồ Sơ &amp; Xuất PNG</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Free (Khách chưa đăng nhập)</strong></td>
                                <td>Xem trước Thiên Bàn mẫu, 12 Thiên Mệnh Bài 3D &amp; Bách khoa công khai</td>
                                <td>{{ $tierSummaries['free'] ?? 'Chỉ xem cơ bản' }}</td>
                                <td>Xem trước lá số minh họa</td>
                            </tr>
                            <tr>
                                <td><strong>Premium 0đ (Đăng nhập miễn phí)</strong></td>
                                <td>Đầy đủ</td>
                                <td>{{ $tierSummaries['premium'] ?? '1 lượt/ngày' }}</td>
                                <td>Lưu riêng tư 403/noindex &amp; xuất PNG</td>
                            </tr>
                            <tr>
                                <td><strong>Plus</strong></td>
                                <td>Đầy đủ</td>
                                <td>{{ $tierSummaries['plus'] ?? '3 lượt/ngày' }}</td>
                                <td>Lưu nhiều phiên bản &amp; xuất PNG</td>
                            </tr>
                            <tr>
                                <td><strong>Pro</strong></td>
                                <td>Đầy đủ</td>
                                <td>{{ $tierSummaries['pro'] ?? '10 lượt/ngày' }}</td>
                                <td>Lưu không giới hạn &amp; xuất PNG</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="mayhen_tuvi_edu_split mayhen_tuvi_edu_split--spaced">
                    <div class="mayhen_tuvi_edu_col">
                        <span class="mayhen_tuvi_badge">Methodology &bull; {{ $ruleCode }}</span>
                        <h2>Phương Pháp Lập Lá Số Của Mây Hẹn</h2>
                        <ul class="mayhen_tuvi_bullet_list">
                            <li><strong>Bộ quy tắc mặc định:</strong> <code>{{ $ruleCode }}</code> — tham chiếu quy ước Nam Phái Việt Nam (<em>Tử Vi Đẩu Số Tân Biên</em> — Vân Đằng Thái Thứ Lang) và đối chiếu thuật ngữ từ <em>Tử Vi Đẩu Số Toàn Thư</em> (Public Domain).</li>
                            <li><strong>Lịch pháp &amp; phạm vi năm:</strong> Thuật toán Âm lịch Việt Nam (Hồ Ngọc Đức / Jean Meeus), hỗ trợ năm <strong>1900–2100</strong>, hỗ trợ múi giờ IANA nơi sinh và cảnh báo riêng cho giai đoạn trước năm 1975 tại miền Nam.</li>
                            <li><strong>Quy ước mặc định công khai:</strong> Giờ Tý muộn 23:00–23:59 tính sang ngày Âm lịch kế tiếp (<code>next_lunar_day</code>); tháng nhuận tách mốc ngày 15 (<code>split_15</code>). Cả hai đều cho phép tùy chỉnh ở Bước 2.</li>
                            <li><strong>Vai trò của AI:</strong> AI chỉ đóng vai trò <em>Interpretation Engine</em> giải thích dữ liệu JSON đã kiểm định từ <code>TuViCalculationEngine</code>, qua lớp hậu kiểm an toàn <code>TuViSafetyGuardService</code>, tuyệt đối không tự an sao hay thay đổi cấu trúc lá số.</li>
                            <li><strong>Ngày rà soát dữ liệu gần nhất:</strong> {{ $kbUpdatedAt }}.</li>
                        </ul>
                    </div>

                    <div class="mayhen_tuvi_edu_col">
                        <span class="mayhen_tuvi_badge">Quyền Riêng Tư &amp; An Toàn Dữ Liệu</span>
                        <h2>Thông Tin Ngày Giờ Sinh Được Bảo Vệ Như Thế Nào?</h2>
                        <ul class="mayhen_tuvi_bullet_list">
                            <li><strong>Tối thiểu hóa dữ liệu:</strong> Biệt danh là tùy chọn; không yêu cầu họ tên đầy đủ hay số điện thoại khi lập lá số và không gắn ngày giờ sinh vào URL trang.</li>
                            <li><strong>Quyền truy cập riêng tư mặc định:</strong> Mỗi lá số cá nhân gắn với tài khoản sở hữu (trả lỗi 403 với tài khoản khác), gắn thẻ <code>noindex, nofollow</code> và chặn lập chỉ mục trong <code>robots.txt</code>.</li>
                            <li><strong>Ẩn danh khi gọi AI &amp; Analytics:</strong> Payload gửi sang AI provider chỉ gồm dữ kiện lá số ẩn danh (không chứa họ tên, email, SĐT hay user ID); các sự kiện đo lường hoàn toàn không gửi ngày giờ sinh.</li>
                            <li><strong>Xuất ảnh PNG &amp; thu hồi:</strong> Hỗ trợ bật chế độ <em>Ẩn thông tin cá nhân</em> khi xuất ảnh PNG; người dùng có thể tắt liên kết chia sẻ hoặc xóa lá số bất cứ lúc nào. Chi tiết tại <a href="{{ route('page.show', 'chinh-sach-bao-mat') }}" class="mayhen_tuvi_inline_link">Chính sách bảo mật Mây Hẹn</a>.</li>
                        </ul>
                    </div>
                </div>
            </article>
        </div>
    </section>

    {{-- 6. CÂU HỎI THƯỜNG GẶP (12 FAQ SSR KHỚP 100% JSON-LD FAQPage) --}}
    <section class="mayhen_tuvi_section_light" id="cau-hoi-thuong-gap-tu-vi">
        <div class="mayhen_tuvi_container mayhen_tuvi_faq_container">
            <div class="mayhen_tuvi_section_head">
                <span class="mayhen_tuvi_badge">Giải Đáp Minh Bạch</span>
                <h2>Câu Hỏi Thường Gặp Khi Xem Tử Vi Online</h2>
                <p>Trả lời trực tiếp về quy tắc lịch pháp, giờ sinh, trường phái Nam Phái, vai trò của AI và quyền riêng tư dữ liệu.</p>
            </div>

            @foreach($tuviFaqs as $idx => $faq)
                <details class="mayhen_tuvi_faq_item" data-tuvi-faq="{{ $idx + 1 }}" @if($idx === 0) open @endif>
                    <summary>{{ $faq['q'] }}</summary>
                    <p>{{ $faq['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>

    {{-- 7. KHÁM PHÁ CÁC CÔNG CỤ KHÁC CỦA MÂY HẸN (INTERNAL LINKS ĐÃ XÁC MINH) --}}
    <section class="mayhen_tuvi_section_ivory">
        <div class="mayhen_tuvi_container">
            <div class="mayhen_tuvi_section_head">
                <span class="mayhen_tuvi_badge">Hệ Sinh Thái Công Cụ Văn Hóa &amp; Ngày Cưới</span>
                <h2>Khám Phá Các Công Cụ Khác Của Mây Hẹn</h2>
                <p>Tiếp tục tìm hiểu thêm các công cụ lịch pháp, văn hóa truyền thống và tiện ích miễn phí khác trên Mây Hẹn.</p>
            </div>

            <div class="mayhen_tuvi_related_grid">
                @foreach($relatedTools as $tool)
                    <a href="{{ $tool['url'] }}" class="mayhen_tuvi_card mayhen_tuvi_card_link" data-tuvi-related-tool="{{ $tool['title'] }}">
                        <span class="mayhen_tuvi_badge">{{ $tool['badge'] }}</span>
                        <h3>{{ $tool['title'] }}</h3>
                        <p>{{ $tool['desc'] }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- MÀN CHUYỂN CẢNH NGHI THỨC KHAI MỞ THIÊN BÀN (1 LUỒNG LIỀN MẠCH) --}}
    <div id="mayhenTuViRitualOverlay" class="mayhen_tuvi_ritual_overlay" role="status" aria-live="polite">
        <div class="mayhen_tuvi_ritual_inner">
            <div class="mayhen_tuvi_ritual_ring" aria-hidden="true">
                <div class="mayhen_tuvi_ritual_fan_mini">
                    @for($ci = 0; $ci < 12; $ci++)
                        <span class="mayhen_tuvi_ritual_mini_card mayhen_tuvi_ritual_mini_card--{{ $ci }}"></span>
                    @endfor
                </div>
            </div>
            <span class="mayhen_tuvi_kicker">✦ Mây Hẹn – Thiên Mệnh Đang Khai Mở Lá Số</span>
            <h2 class="mayhen_tuvi_ritual_h2">
                Đang An 14 Chính Tinh &amp; Luận Giải AI Chuyên Sâu 12 Cung
            </h2>
            <div class="mayhen_tuvi_ritual_eta_badge">
                Hệ thống đang đối chiếu dữ liệu lá số và tổng hợp luận giải AI chi tiết (thường mất khoảng <strong>2–5 phút</strong>) • Vui lòng giữ màn hình này • <span class="mayhen_tuvi_ritual_timer" id="mayhenTuViRitualTimer">00:00</span>
            </div>
            <div class="mayhen_tuvi_ritual_steps">
                <div class="mayhen_tuvi_ritual_step is-active" data-ritual-step="1">1. Quy đổi lịch Âm – Dương Việt Nam &amp; Ngũ Hành Cục</div>
                <div class="mayhen_tuvi_ritual_step" data-ritual-step="2">2. An 12 Cung, 14 Chính Tinh, Phụ Tinh &amp; Tứ Hóa Nam Phái</div>
                <div class="mayhen_tuvi_ritual_step" data-ritual-step="3">3. Kiểm chứng Tam Phương Tứ Chính, Cách Cục &amp; Đại Hạn 120 năm</div>
                <div class="mayhen_tuvi_ritual_step" data-ritual-step="4">4. Tổng hợp luận giải AI 6 tầng &amp; trọn bộ 12 cung (2–5 phút)...</div>
            </div>
        </div>
    </div>

    {{-- MODAL YÊU CẦU ĐĂNG NHẬP MIỄN PHÍ PREMIUM 0Đ --}}
    <div id="mayhenTuViLoginModal" class="mayhen_tuvi_modal_backdrop" role="dialog" aria-modal="true" aria-labelledby="mayhenTuViLoginTitle">
        <div class="mayhen_tuvi_modal_card">
            <span class="mayhen_tuvi_badge">Miễn Phí Thành Viên Mây Hẹn</span>
            <h3 id="mayhenTuViLoginTitle" class="mayhen_tuvi_modal_h3">
                Đăng nhập để lưu Hồ Sơ Thiên Mệnh riêng tư
            </h3>
            <p class="mayhen_tuvi_modal_p">
                Tính năng Lập Lá Số Tử Vi &amp; Luận Giải AI 6 Tầng hoàn toàn <strong>miễn phí</strong> cho thành viên Mây Hẹn (tự động kích hoạt gói Thành Viên Premium 0đ) để bảo vệ riêng tư ngày giờ sinh và lưu lịch sử phiên bản lá số của riêng bạn.
            </p>
            <div class="mayhen_tuvi_btn_row">
                <a href="{{ route('login', ['redirect' => route('tuvi.index')]) }}" class="mayhen_tuvi_btn_primary" data-tuvi-track-signup="modal_login">Đăng nhập ngay</a>
                <a href="{{ route('register') }}" class="mayhen_tuvi_btn_outline" data-tuvi-track-signup="modal_register">Tạo tài khoản 0đ</a>
                <button type="button" id="mayhenTuViLoginClose" class="mayhen_tuvi_btn_outline">Để sau</button>
            </div>
        </div>
    </div>

    {{-- JSON DATA ISLANDS CHO BỘ THẺ DEMO 3D --}}
    <script id="mayhenTuViDemoChartJson" type="application/json">@json($demoChart, JSON_UNESCAPED_UNICODE)</script>
    <script id="mayhenTuViDemoRuleJson" type="application/json">@json($demoRuleAnalysis, JSON_UNESCAPED_UNICODE)</script>
    <script id="mayhenTuViPalacesJson" type="application/json">@json($palacesMeta, JSON_UNESCAPED_UNICODE)</script>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/tuvi.js') }}"></script>
@endpush

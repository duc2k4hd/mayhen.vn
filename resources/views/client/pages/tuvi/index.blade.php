@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $canonicalUrl = route('tuvi.index');
    $currentYear = now('Asia/Ho_Chi_Minh')->year;

    $schemaGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebApplication',
                'name' => 'Xem Tử Vi Online, Lập Và Luận Lá Số Tử Vi Miễn Phí — ' . $brandName,
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'Web',
                'url' => $canonicalUrl,
                'description' => 'Lập lá số Tử Vi Đẩu Số chuẩn Nam Phái Việt Nam, tương tác Thập Nhị Thiên Mệnh Bài 3D mở đúng dữ liệu 12 cung thật, Nhân Duyên Song Mệnh cho cặp đôi và luận giải AI 6 tầng minh bạch căn cứ.',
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
                        'name' => 'Xem Tử Vi Trọn Đời & Lập Lá Số Tử Vi',
                        'item' => $canonicalUrl,
                    ],
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'Lập lá số Tử Vi trên Mây Hẹn – Thiên Mệnh có miễn phí không?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Hoàn toàn miễn phí. Bạn có thể trải nghiệm Thập Nhị Thiên Mệnh Bài 3D mẫu và tra cứu Bách Khoa Tử Vi công khai, hoặc đăng nhập tài khoản Mây Hẹn (tự động nhận gói Thành Viên Premium 0đ) để lập lá số cá nhân, nhận luận giải AI 6 tầng và lưu Hồ Sơ Thiên Mệnh riêng tư.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Thập Nhị Thiên Mệnh Bài 3D có phải là rút bài Tarot ngẫu nhiên không?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Không. Mây Hẹn phân biệt tuyệt đối Tử Vi Đẩu Số với rút bài ngẫu nhiên. Mỗi lá Thiên Mệnh Bài đại diện cho 1 trong 12 Cung đã được an sao tất định từ ngày tháng năm giờ sinh thật của bạn. Lật thẻ là một cách khám phá lá số sống động, không bao giờ thay đổi sao hay sinh kết quả ngẫu nhiên.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Không nhớ rõ giờ sinh thì có xem được Tử Vi không?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Có, và hệ thống xử lý hoàn toàn minh bạch: nếu bạn nhớ khoảng giờ (như Sáng sớm, Trưa, Chiều), hệ thống lập các lá số ứng viên để bạn đối chiếu; nếu hoàn toàn không biết giờ sinh, hệ thống chỉ phân tích Bản Mệnh Ngũ Hành & Năm Sinh và không bao giờ tự gán giờ giả 12:00.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Thông tin ngày giờ sinh và lá số Tử Vi của tôi có được bảo mật không?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Mọi lá số cá nhân và báo cáo Nhân Duyên Song Mệnh mặc định ở chế độ Riêng tư (trả lỗi 403 với người lạ và chặn công cụ tìm kiếm noindex). Dữ liệu gửi sang AI luôn được ẩn danh, không kèm tên thật, email hay số điện thoại.',
                        ],
                    ],
                ],
            ],
        ],
    ];
@endphp

@section('title', 'Xem Tử Vi Online, Lập Và Luận Lá Số Tử Vi Miễn Phí')
@section('meta_description', 'Lập lá số Tử Vi Đẩu Số chuẩn Nam Phái Việt Nam miễn phí tại Mây Hẹn – Thiên Mệnh. Khám phá 12 Thiên Mệnh Bài 3D, Thiên Bàn tương tác 4x4, Nhân Duyên Song Mệnh cho cặp đôi và luận giải AI 6 tầng sâu sắc, nhân văn.')
@section('meta_keywords', 'xem tử vi trọn đời, lập lá số tử vi miễn phí, tử vi đẩu số nam phái, xem tử vi nhân duyên, 12 cung tử vi, cách cục tử vi')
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
                        <span>Mây Hẹn – Thiên Mệnh &bull; Chuẩn Nam Phái Việt Nam ({{ $manifest['rule_version'] ?? 'vn_nam_phai_v1.0.0' }})</span>
                    </span>
                    <h1 class="mayhen_tuvi_hero_h1">
                        <span>Hiểu mình, hiểu người</span>,<br>vun đắp nhân duyên
                    </h1>
                    <p class="mayhen_tuvi_hero_lead">
                        Lập lá số Tử Vi Đẩu Số tất định chuẩn quy tắc Nam Phái, khám phá 12 Thiên Mệnh Bài 3D gắn chặt dữ liệu thật từng cung và nhận bản luận giải AI 6 tầng nhân văn, minh bạch căn cứ.
                    </p>

                    <div class="mayhen_tuvi_hero_metrics" aria-label="Điểm nổi bật Tử Vi Nam Phái">
                        <div class="mayhen_tuvi_hero_metric">
                            <strong>12 Cung Chuẩn</strong>
                            <span>Thiên Bàn 4&times;4 &amp; Tam Phương</span>
                        </div>
                        <div class="mayhen_tuvi_hero_metric">
                            <strong>108+ Chính Phụ Tinh</strong>
                            <span>An sao Nam Phái &amp; Tứ Hóa</span>
                        </div>
                        <div class="mayhen_tuvi_hero_metric">
                            <strong>100% Riêng Tư</strong>
                            <span>Ẩn danh AI, 0 hù dọa</span>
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
                            <span>Miễn phí lập lá số &amp; luận giải AI 6 tầng với gói <strong>Thành Viên Premium 0đ</strong></span>
                            <a href="{{ route('login', ['redirect' => route('tuvi.index')]) }}" class="mayhen_tuvi_status_link">Đăng nhập miễn phí &rarr;</a>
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
                            <label style="display: inline-flex; align-items: center; gap: 7px; cursor: pointer;">
                                <input id="tuviIsLeapMonth" type="checkbox" value="1"> Sinh vào tháng nhuận Âm lịch
                            </label>
                        </div>

                        <div id="tuviStep1Err" class="mayhen_tuvi_alert_error" role="alert"></div>

                        <div class="mayhen_tuvi_step_footer">
                            <span style="font-size: 12.5px; color: #6B5F52;">🔒 Thông tin ngày sinh lưu riêng tư mặc định</span>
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
                        <div class="mayhen_tuvi_pill_group" style="margin-bottom: 14px;">
                            @foreach($focusTopics as $tKey => $tLabel)
                                <button type="button"
                                        class="mayhen_tuvi_choice_pill {{ $tKey === 'toan_bo' ? 'is-active' : '' }}"
                                        data-tuvi-topic="{{ $tKey }}">
                                    {{ $tLabel }}
                                </button>
                            @endforeach
                        </div>

                        <div class="mayhen_tuvi_alert_info">
                            Hệ thống sẽ lập trọn vẹn <strong>12 Thiên Mệnh Bài xòe quạt</strong>, <strong>Thiên Bàn 4×4</strong> và <strong>Luận Giải AI Chuyên Sâu Đủ 12 Cung</strong> chuẩn Nam Phái Việt Nam (tên &amp; SĐT tuyệt đối không gửi sang AI).<br>
                            <strong>⏱ Lưu ý thời gian xử lý:</strong> Quá trình đối chiếu cổ pháp &amp; tổng hợp luận giải siêu chi tiết thường mất khoảng <strong>2–5 phút</strong> để tăng độ chính xác — vui lòng giữ màn hình trong lúc hệ thống hoàn thiện lá số của bạn.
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
                        <span>Không phải Tarot ngẫu nhiên &bull; 12 Cung Thật Xòe Quạt Trên Tay</span>
                    </span>
                    <h2>Xem Trước <span>Thập Nhị Thiên Mệnh Bài 3D</span></h2>
                    <p>
                        Toàn bộ 12 lá bài xòe trọn trên một khung hình — chạm vào bất kỳ lá nào để xem cách Chính tinh, Tứ Hóa và Đại Hạn của bạn hiện ra.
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
                    <span class="mayhen_tuvi_badge">Thiên Bàn 4×4 Chuẩn Nam Phái • Tử Vi Đẩu Số Tân Biên</span>
                    <h2>Bảng Lá Số Tử Vi 12 Cung Trực Quan</h2>
                    <p>
                        Cấu trúc 12 Địa Chi cố định chuẩn truyền thống với đầy đủ 14 Chính Tinh (màu Ngũ Hành &amp; Miếu/Vượng/Đắc/Bình/Hãm), Cát/Sát phụ tinh, Tứ Hóa, 3 vòng sao Thái Tuế – Bác Sĩ – Tràng Sinh, Tuần/Triệt và tia nối Tam Phương Tứ Chính.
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
                    <p>Toàn bộ lá số được lưu ở chế độ riêng tư tuyệt đối, kèm lịch sử phiên bản khi bạn cập nhật giờ sinh.</p>
                </div>
                <div class="mayhen_tuvi_wiki_grid">
                    @foreach($recentCharts as $rc)
                        <div class="mayhen_tuvi_card">
                            <span class="mayhen_tuvi_badge">v{{ $rc->version_number }} • Lưu niên {{ $rc->viewed_year }}</span>
                            <h3>{{ $rc->profile?->nickname ?: 'Hồ Sơ Thiên Mệnh' }}</h3>
                            <p style="margin-bottom: 12px;">
                                {{ $rc->interpretation_json['headline'] ?? 'Lá số Tử Vi chuẩn Nam Phái Việt Nam.' }}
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
                <h2 style="font-family: 'MayhenV3EditorialSerif', Georgia, serif; font-size: clamp(24px, 3.2vw, 34px); margin: 4px 0 8px; color: #FFF8EC;">
                    Nhân Duyên Song Mệnh — Nhật · Nguyệt · Duyên
                </h2>
                <p style="max-width: 680px; margin: 0 auto 18px; font-size: 14.5px; color: rgba(250, 245, 235, 0.82); line-height: 1.65;">
                    Đối chiếu hai lá số độc lập trên 10 chủ đề thực tế của tình yêu, giao tiếp, tài chính chung và hòa hợp hai bên gia đình.
                    <strong>Tuyệt đối không chấm điểm % hợp tuổi hay phán định chia ly.</strong>
                </p>

                <div class="mayhen_tuvi_synastry_duet">
                    <div class="mayhen_tuvi_duet_card mayhen_tuvi_duet_card--sun">
                        <span style="font-size: 11px; letter-spacing: 0.2em; color: #EBC984;">NHẬT MỆNH</span>
                        <div style="font-family: 'MayhenV3EditorialSerif', Georgia, serif; font-size: 54px; color: #F4DEAE; line-height: 1;">日</div>
                        <div style="font-size: 13px; color: #EADBC0;">Lá số người thứ nhất</div>
                    </div>
                    <div class="mayhen_tuvi_duet_medallion" aria-hidden="true">緣</div>
                    <div class="mayhen_tuvi_duet_card mayhen_tuvi_duet_card--moon">
                        <span style="font-size: 11px; letter-spacing: 0.2em; color: #EBC984;">NGUYỆT MỆNH</span>
                        <div style="font-family: 'MayhenV3EditorialSerif', Georgia, serif; font-size: 54px; color: #F4DEAE; line-height: 1;">月</div>
                        <div style="font-size: 13px; color: #EADBC0;">Lá số người đồng hành</div>
                    </div>
                </div>

                <a href="{{ route('tuvi.synastry.index') }}" class="mayhen_tuvi_btn_gold">
                    ✦ Mở Không Gian Nhân Duyên Song Mệnh &rarr;
                </a>
            </div>

            {{-- BÁCH KHOA TỬ VI --}}
            <div class="mayhen_tuvi_section_head">
                <h2>Bách Khoa Tử Vi Đẩu Số Chuẩn Nam Phái</h2>
                <p>Kho tri thức công khai, phân tách rõ cổ học nguyên bản với góc nhìn ứng dụng hiện đại để bạn tự tra cứu và kiểm chứng.</p>
            </div>

            <div class="mayhen_tuvi_wiki_grid">
                <a href="{{ route('tuvi.palaces') }}" class="mayhen_tuvi_card" style="text-decoration: none;">
                    <span class="mayhen_tuvi_badge">12 Cung Chức Năng</span>
                    <h3>Ý Nghĩa 12 Cung Tử Vi</h3>
                    <p>Từ Mệnh, Phu Thê, Quan Lộc, Tài Bạch tới Điền Trạch, Phúc Đức — kèm cách đọc Vô Chính Diệu và đính chính ngộ nhận.</p>
                </a>
                <a href="{{ route('tuvi.stars') }}" class="mayhen_tuvi_card" style="text-decoration: none;">
                    <span class="mayhen_tuvi_badge">14 Chính Tinh &amp; Phụ Tinh</span>
                    <h3>Từ Điển Tinh Diệu &amp; Tứ Hóa</h3>
                    <p>Tra cứu Tử Vi, Thiên Phủ, Thái Dương, Thái Âm, Thiên Lương... cùng quy ước Tứ Hóa Nam Phái minh bạch.</p>
                </a>
                <a href="{{ route('tuvi.patterns') }}" class="mayhen_tuvi_card" style="text-decoration: none;">
                    <span class="mayhen_tuvi_badge">Cách Cục Kiểm Chứng</span>
                    <h3>Hệ Thống Cách Cục Tử Vi</h3>
                    <p>Tử Phủ Vũ Tướng, Sát Phá Tham, Cơ Nguyệt Đồng Lương, Nhật Nguyệt Tịnh Minh... kèm điều kiện định lượng rõ ràng.</p>
                </a>
                <a href="{{ route('tuvi.zodiacs') }}" class="mayhen_tuvi_card" style="text-decoration: none;">
                    <span class="mayhen_tuvi_badge">12 Con Giáp</span>
                    <h3>Tổng Quan 12 Địa Chi</h3>
                    <p>Phân biệt rõ Tử Vi 12 Con Giáp theo năm sinh với Tử Vi Đẩu Số 12 cung đầy đủ theo ngày giờ sinh.</p>
                </a>
                <a href="{{ route('tuvi.yearly') }}" class="mayhen_tuvi_card" style="text-decoration: none;">
                    <span class="mayhen_tuvi_badge">Đại Hạn • Tiểu Hạn • Lưu Niên</span>
                    <h3>Cách Đọc Vận Trình Theo Năm</h3>
                    <p>Hiểu đúng sự phối hợp giữa Đại Hạn 10 năm, Tiểu Hạn và Lưu Niên năm {{ $currentYear }} mà không lo sợ hạn năm.</p>
                </a>
                <a href="{{ route('iching.index') }}" class="mayhen_tuvi_card" style="text-decoration: none;">
                    <span class="mayhen_tuvi_badge">Hệ Sinh Thái Mây Hẹn</span>
                    <h3>Mây Hẹn Dịch Tâm (Kinh Dịch)</h3>
                    <p>Tử Vi soi chiều dài bản mệnh; Kinh Dịch giúp quán chiếu một tình huống cụ thể ngay lúc bạn cần cân nhắc.</p>
                </a>
            </div>
        </div>
    </section>

    {{-- 5. CÂU HỎI THƯỜNG GẶP (SEO FAQ) --}}
    <section class="mayhen_tuvi_section_ivory">
        <div class="mayhen_tuvi_container" style="max-width: 860px;">
            <div class="mayhen_tuvi_section_head">
                <h2>Câu Hỏi Thường Gặp Về Mây Hẹn – Thiên Mệnh</h2>
                <p>Minh bạch trường phái, tách bạch Tử Vi với bói toán mê tín và bảo vệ tuyệt đối dữ liệu cá nhân.</p>
            </div>

            <details class="mayhen_tuvi_faq_item" open>
                <summary>Thập Nhị Thiên Mệnh Bài 3D khác gì với rút bài Tarot?</summary>
                <p>Tử Vi Đẩu Số lập lá số hoàn toàn tất định dựa trên ngày tháng năm giờ sinh và giới tính Âm Dương theo Nam Phái Việt Nam. 12 lá Thiên Mệnh Bài chỉ là hình thức trình bày trực quan giúp bạn lần lượt mở từng cung thật trên lá số của mình, tuyệt đối không xáo trộn ngẫu nhiên.</p>
            </details>
            <details class="mayhen_tuvi_faq_item">
                <summary>Mây Hẹn áp dụng trường phái an sao Tử Vi nào?</summary>
                <p>Mặc định hệ thống áp dụng <strong>Nam Phái Việt Nam ({{ $manifest['rule_version'] ?? 'vn_nam_phai_v1.0.0' }})</strong> tham chiếu <em>Tử Vi Đẩu Số Tân Biên</em>: quy ước Tứ Hóa can Canh (Thái Dương Lộc, Vũ Khúc Quyền, Thái Âm Khoa, Thiên Đồng Kỵ), can Nhâm (Thiên Lương Lộc, Tử Vi Quyền, Tả Phù Khoa, Vũ Khúc Kỵ), tách tháng nhuận theo mốc ngày 15 và tính giờ Tý muộn 23:00–23:59 sang ngày Âm lịch tiếp theo (có thể tùy chọn quy ước khác ở Bước 2).</p>
            </details>
            <details class="mayhen_tuvi_faq_item">
                <summary>Lập lá số và luận giải AI có giới hạn lượt không?</summary>
                @php($tuviQuotaCfg = app(\App\Services\AiQuotaConfigService::class))
                <p>Khách dùng gói <strong>Free</strong>: {{ $tuviQuotaCfg->formatTierSummary('free', 'tuvi') }}; thành viên gói <strong>Premium 0đ</strong>: {{ $tuviQuotaCfg->formatTierSummary('premium', 'tuvi') }}; gói <strong>Plus</strong>: {{ $tuviQuotaCfg->formatTierSummary('plus', 'tuvi') }}; gói <strong>Pro</strong>: {{ $tuviQuotaCfg->formatTierSummary('pro', 'tuvi') }}. Mọi lá số đã lưu đều có thể mở xem lại không giới hạn trong Hồ Sơ Thiên Mệnh.</p>
            </details>
        </div>
    </section>

    {{-- MÀN CHUYỂN CẢNH NGHI THỨC KHAI MỞ THIÊN BÀN (1 LUỒNG LIỀN MẠCH) --}}
    <div id="mayhenTuViRitualOverlay" class="mayhen_tuvi_ritual_overlay" role="status" aria-live="polite">
        <div class="mayhen_tuvi_ritual_inner">
            <div class="mayhen_tuvi_ritual_ring" aria-hidden="true">
                <div class="mayhen_tuvi_ritual_fan_mini">
                    @for($ci = 0; $ci < 12; $ci++)
                        <span class="mayhen_tuvi_ritual_mini_card" style="--i: {{ $ci }};"></span>
                    @endfor
                </div>
            </div>
            <span class="mayhen_tuvi_kicker">✦ Mây Hẹn – Thiên Mệnh Đang Khai Mở Lá Số</span>
            <h2 style="font-family: 'MayhenV3EditorialSerif', Georgia, serif; font-size: clamp(22px, 3vw, 30px); margin: 4px 0 8px; color: #FFF8EC;">
                Đang An 14 Chính Tinh &amp; Luận Giải AI Chuyên Sâu 12 Cung
            </h2>
            <div class="mayhen_tuvi_ritual_eta_badge">
                ⏱ Hệ thống sẽ luận giải trong khoảng <strong>2–5 phút</strong> để tăng độ chính xác và chiều sâu cho đủ 12 cung • Vui lòng giữ màn hình này • <span class="mayhen_tuvi_ritual_timer" id="mayhenTuViRitualTimer">00:00</span>
            </div>
            <div class="mayhen_tuvi_ritual_steps">
                <div class="mayhen_tuvi_ritual_step is-active" data-ritual-step="1">1. Quy đổi lịch Âm – Dương Việt Nam &amp; Ngũ Hành Cục</div>
                <div class="mayhen_tuvi_ritual_step" data-ritual-step="2">2. An 12 Cung, 14 Chính Tinh, Phụ Tinh &amp; Tứ Hóa Nam Phái</div>
                <div class="mayhen_tuvi_ritual_step" data-ritual-step="3">3. Kiểm chứng Tam Phương Tứ Chính, Cách Cục &amp; Đại Hạn 120 năm</div>
                <div class="mayhen_tuvi_ritual_step" data-ritual-step="4">4. Tổng hợp luận giải AI 6 tầng &amp; trọn bộ 12 cung siêu chi tiết (2–5 phút)...</div>
            </div>
        </div>
    </div>

    {{-- MODAL YÊU CẦU ĐĂNG NHẬP MIỄN PHÍ PREMIUM 0Đ --}}
    <div id="mayhenTuViLoginModal" class="mayhen_tuvi_modal_backdrop" role="dialog" aria-modal="true" aria-labelledby="mayhenTuViLoginTitle">
        <div class="mayhen_tuvi_modal_card">
            <span class="mayhen_tuvi_badge">Miễn Phí Thành Viên Mây Hẹn</span>
            <h3 id="mayhenTuViLoginTitle" style="font-family: 'MayhenV3EditorialSerif', Georgia, serif; font-size: 24px; margin: 0 0 10px; color: #85182A;">
                Đăng nhập để lưu Hồ Sơ Thiên Mệnh riêng tư
            </h3>
            <p style="font-size: 14px; line-height: 1.65; color: #4A4038; margin: 0 0 18px;">
                Tính năng Lập Lá Số Tử Vi &amp; Luận Giải AI 6 Tầng hoàn toàn <strong>miễn phí</strong> cho thành viên Mây Hẹn (tự động kích hoạt gói Thành Viên Premium 0đ) để bảo vệ riêng tư ngày giờ sinh và lưu lịch sử phiên bản lá số của riêng bạn.
            </p>
            <div class="mayhen_tuvi_btn_row">
                <a href="{{ route('login', ['redirect' => route('tuvi.index')]) }}" class="mayhen_tuvi_btn_primary">Đăng nhập ngay</a>
                <a href="{{ route('register') }}" class="mayhen_tuvi_btn_outline">Tạo tài khoản 0đ</a>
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

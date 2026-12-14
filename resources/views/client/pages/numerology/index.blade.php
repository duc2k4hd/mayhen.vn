@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $homeUrl = route('home');
    $canonicalUrl = route('numerology.index');
    $currentYear = now('Asia/Ho_Chi_Minh')->year;
    $formulaVersion = (string) ($manifest['methods']['pythagorean_decoz_v1']['formula_version'] ?? '1.0.0');
    $kbVersion = (string) ($manifest['kb_version'] ?? '1.0.0');

    $faqEntities = [];
    foreach ($seoFaqs as $faqItem) {
        $faqEntities[] = [
            '@type' => 'Question',
            'name' => $faqItem['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $faqItem['answer'],
            ],
        ];
    }

    $schemaGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $homeUrl.'#organization',
                'name' => $brandName,
                'url' => $homeUrl,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $homeUrl.'#website',
                'url' => $homeUrl,
                'name' => $brandName,
                'inLanguage' => 'vi-VN',
                'publisher' => ['@id' => $homeUrl.'#organization'],
            ],
            [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl.'#webpage',
                'url' => $canonicalUrl,
                'name' => 'Tra Cứu Thần Số Học Online Miễn Phí – Số Chủ Đạo & Biểu Đồ Ngày Sinh',
                'description' => 'Tra cứu thần số học Pitago online miễn phí tại Mây Hẹn. Tính chính xác Con Số Chủ Đạo, Biểu đồ ngày sinh 3×3, 4 Đỉnh Cao, Năm Cá Nhân và minh bạch từng bước quy đổi họ tên tiếng Việt.',
                'inLanguage' => 'vi-VN',
                'isPartOf' => ['@id' => $homeUrl.'#website'],
                'about' => ['@id' => $canonicalUrl.'#webapp'],
                'breadcrumb' => ['@id' => $canonicalUrl.'#breadcrumb'],
            ],
            [
                '@type' => 'WebApplication',
                '@id' => $canonicalUrl.'#webapp',
                'name' => 'Công Cụ Tra Cứu Thần Số Học Online Mây Hẹn',
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'Web',
                'inLanguage' => 'vi-VN',
                'url' => $canonicalUrl,
                'isAccessibleForFree' => true,
                'publisher' => ['@id' => $homeUrl.'#organization'],
                'description' => 'Công cụ tính toán Thần Số Học Pythagorean (Hans Decoz) & David A. Phillips hoàn toàn xác định: Con Số Chủ Đạo, Sứ Mệnh, Linh Hồn, Nhân Cách, Biểu đồ ngày sinh 3×3, 4 Đỉnh Cao, 4 Thử Thách và Chu kỳ năm cá nhân.',
                'featureList' => [
                    'Tính Con Số Chủ Đạo (Đường Đời) theo Hans Decoz & David A. Phillips',
                    'Chuẩn hóa họ tên tiếng Việt NFC/NFD, ánh xạ Đ thành D và tùy chỉnh quy ước chữ Y',
                    'Tra cứu chỉ bằng ngày sinh dương lịch không bắt buộc nhập họ tên',
                    'Biểu đồ ngày sinh 3×3 và 8 đường mũi tên theo David A. Phillips',
                    '4 Đỉnh Cao, 4 Thử Thách và Chu kỳ Năm/Tháng/Ngày cá nhân',
                    'Thần Số Học Tình Duyên 10 chủ đề không chấm % hợp tuổi',
                ],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'VND',
                ],
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl.'#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => $homeUrl],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tra Cứu Thần Số Học Online', 'item' => $canonicalUrl],
                ],
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $canonicalUrl.'#faq',
                'mainEntity' => $faqEntities,
            ],
        ],
    ];
@endphp

@section('title', 'Tra Cứu Thần Số Học Online Miễn Phí – Số Chủ Đạo & Biểu Đồ Ngày Sinh')
@section('meta_description', 'Tra cứu thần số học Pitago online miễn phí tại Mây Hẹn. Tính Con Số Chủ Đạo, Biểu đồ ngày sinh 3×3, 4 Đỉnh Cao, Năm Cá Nhân và minh bạch từng bước quy đổi họ tên tiếng Việt.')
@section('canonical', $canonicalUrl)
@section('og_type', 'website')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-fonts-v3.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/numerology.css') }}">
@endpush

@push('schema')
    <script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="mayhen_numerology_page"
     id="mayhenNumerologyApp"
     data-preview-url="{{ route('numerology.calculate_preview') }}"
     data-store-url="{{ route('numerology.store') }}"
     data-can-ai="{{ $canUseAi ? '1' : '0' }}">

    {{-- 1. HERO OPEN-CANVAS FULL-WIDTH (MAX 1400PX) + MA TRẬN PYTHAGOREAN + CÔNG CỤ TRA CỨU --}}
    <section class="mayhen_numerology_hero mayhen_numerology_hero--editorial">
        <div class="mayhen_numerology_hero_bg_dots" aria-hidden="true"></div>
        <div class="mayhen_numerology_hero_container">
            <div class="mayhen_numerology_hero_grid">
                {{-- KHỐI TRÁI: DIRECT ANSWER & TYPOGRAPHY MỞ --}}
                <div class="mayhen_numerology_hero_copy">
                    <span class="mayhen_numerology_eyebrow">
                        <span class="mayhen_numerology_eyebrow_dot" aria-hidden="true"></span>
                        Mây Hẹn &middot; Thần Số Học Pythagorean (Pitago) &amp; Biểu Đồ Ngày Sinh
                    </span>
                    <h1 class="mayhen_numerology_h1">
                        Tra Cứu <em>Thần Số Học Online</em> Miễn Phí
                    </h1>
                    <p class="mayhen_numerology_lead">
                        <strong>Thần số học</strong> là hệ thống diễn giải biểu tượng từ ngày sinh dương lịch và họ tên theo bảng quy đổi Pitago. Công cụ tại Mây Hẹn tính tức thời <strong>Con Số Chủ Đạo</strong>, Biểu đồ ngày sinh 3&times;3, 4 Đỉnh Cao và Chu kỳ năm cá nhân {{ $currentYear }} — minh bạch từng phép cộng, hỗ trợ tra chỉ bằng ngày sinh mà không cần tải ứng dụng.
                    </p>

                    <div class="mayhen_numerology_hero_actions" role="navigation" aria-label="Điều hướng chế độ tra cứu Thần Số Học">
                        <a href="#numBirthDay" class="mayhen_numerology_hero_btn_primary">
                            <span>Tra Cứu Ngay</span>
                            <span class="mayhen_numerology_hero_btn_pill">Miễn phí</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ route('numerology.love.index') }}" class="mayhen_numerology_hero_btn_outline">
                            Tình Duyên (2 Người)
                        </a>
                        @if($canUseAi)
                            <a href="{{ route('numerology.profiles') }}" class="mayhen_numerology_hero_btn_gold">
                                Hồ Sơ Đã Lưu
                            </a>
                        @else
                            <a href="{{ route('login', ['redirect' => route('numerology.index')]) }}" class="mayhen_numerology_hero_btn_gold">
                                Đăng Nhập (0đ)
                            </a>
                        @endif
                    </div>

                    <div class="mayhen_numerology_hero_metrics" aria-label="Thông số bộ máy tính toán">
                        <div class="mayhen_numerology_hero_metric">
                            <strong>12 Con Số</strong>
                            <span>1–9 &amp; Master 11/2, 22/4, 33/6</span>
                        </div>
                        <div class="mayhen_numerology_hero_metric">
                            <strong>Chuẩn Tiếng Việt</strong>
                            <span>NFC/NFD, Đ &rarr; D &amp; quy ước chữ Y</span>
                        </div>
                        <div class="mayhen_numerology_hero_metric">
                            <strong>Tất Định 100%</strong>
                            <span>Độc lập AI, kiểm chứng từng bước</span>
                        </div>
                    </div>

                    <p class="mayhen_numerology_disclaimer_inline">
                        * Lưu ý minh bạch: Thần số học là truyền thống chiêm nghiệm biểu tượng, chưa phải phương pháp khoa học dự đoán tương lai hay thay thế quyết định cá nhân.
                    </p>

                    <div class="mayhen_numerology_status_line">
                        @if($canUseAi)
                            <span>&#10003; Gói: <strong>{{ $currentPlanLabel }}</strong></span>
                            <span>Còn <strong>{{ $quota['daily_remaining'] }}/{{ $quota['daily_limit'] }}</strong> lượt luận AI hôm nay ({{ $quota['cooldown_label'] }})</span>
                        @else
                            <span>Khách tra cứu miễn phí tức thời toàn bộ chỉ số &amp; bảng cách tính.</span>
                            <a href="{{ route('login', ['redirect' => route('numerology.index')]) }}">Đăng nhập 0đ lưu hồ sơ &amp; mở AI &rarr;</a>
                        @endif
                    </div>
                </div>

                {{-- KHỐI GIỮA: MA TRẬN PYTHAGOREAN 3×3 & KIM TỰ THÁP 4 ĐỈNH CAO --}}
                <div class="mayhen_numerology_matrix_stage" aria-hidden="true">
                    <svg class="mayhen_numerology_matrix_svg" viewBox="0 0 230 330" preserveAspectRatio="xMidYMid meet">
                        <defs>
                            <path id="mhNumDiag" d="M 48 188 L 115 121 L 182 54" />
                            <path id="mhNumRowTop" d="M 48 54 L 182 54" />
                            <path id="mhNumBridge" d="M 12 121 L 48 121 L 182 121 L 218 121" />
                            <path id="mhNumPyramidL" d="M 42 288 L 115 224 L 188 288" />
                            <path id="mhNumPyramidInner" d="M 76 288 L 115 252 L 154 288" />
                        </defs>

                        <g class="mayhen_num_grid_lines">
                            <line x1="82" y1="24" x2="82" y2="216" />
                            <line x1="148" y1="24" x2="148" y2="216" />
                            <line x1="18" y1="88" x2="212" y2="88" />
                            <line x1="18" y1="154" x2="212" y2="154" />
                            <rect x="18" y="24" width="194" height="192" rx="8" fill="none" />
                        </g>

                        <g class="mayhen_num_flow_paths">
                            <use href="#mhNumDiag" class="is-dash-fast" />
                            <use href="#mhNumRowTop" class="is-dash-slow" />
                            <use href="#mhNumBridge" class="is-dash-mid" />
                            <use href="#mhNumPyramidL" class="is-dash-slow" />
                            <use href="#mhNumPyramidInner" class="is-pyramid-base" />
                        </g>

                        <g class="mayhen_num_matrix_digits" text-anchor="middle" dominant-baseline="central">
                            <text x="48" y="54">3</text>
                            <text x="115" y="54">6</text>
                            <text x="182" y="54" class="is-key-digit">9</text>

                            <text x="48" y="121">2</text>
                            <text x="115" y="121" class="is-key-digit">5</text>
                            <text x="182" y="121">8</text>

                            <text x="48" y="188" class="is-key-digit">1</text>
                            <text x="115" y="188">4</text>
                            <text x="182" y="188">7</text>
                        </g>

                        <g class="mayhen_num_pyramid_labels" text-anchor="middle">
                            <text x="115" y="213" class="is-mini-tag">PYTHAGOREAN 3×3</text>
                            <text x="115" y="308" class="is-master-tag">MASTER 11 &middot; 22 &middot; 33 &bull; 4 ĐỈNH CAO</text>
                        </g>

                        <g class="mayhen_num_pulses">
                            <circle r="3" class="mayhen_num_pulse_dot">
                                <animateMotion dur="3.1s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhNumDiag" />
                                </animateMotion>
                            </circle>
                            <circle r="2.6" class="mayhen_num_pulse_dot">
                                <animateMotion dur="3.6s" begin="0.7s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhNumRowTop" />
                                </animateMotion>
                            </circle>
                            <circle r="3" class="mayhen_num_pulse_dot">
                                <animateMotion dur="2.9s" begin="0.3s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhNumBridge" />
                                </animateMotion>
                            </circle>
                            <circle r="2.6" class="mayhen_num_pulse_dot">
                                <animateMotion dur="4.0s" begin="1.1s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhNumPyramidL" />
                                </animateMotion>
                            </circle>
                            <circle r="2.4" class="mayhen_num_pulse_dot">
                                <animateMotion dur="3.4s" begin="1.6s" repeatCount="indefinite" keyPoints="1;0" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhNumPyramidInner" />
                                </animateMotion>
                            </circle>
                        </g>

                        <g class="mayhen_num_anchors">
                            <circle cx="12" cy="121" r="2.5" />
                            <circle cx="218" cy="121" r="2.5" />
                            <circle cx="115" cy="224" r="2.8" />
                        </g>
                    </svg>

                    <div class="mayhen_numerology_matrix_mobile_meta">
                        <span class="mayhen_numerology_matrix_live"><i></i> Kết nối Ma Trận 3&times;3</span>
                        <small>12 Chỉ Số &bull; Master 11, 22, 33 &bull; 4 Đỉnh Cao</small>
                    </div>
                </div>

                {{-- KHỐI PHẢI: KHUNG TRA CỨU 3 TAB TUẦN TỰ TỐI GIẢN (HAIRLINE BOX) --}}
                <div class="mayhen_numerology_sheet" id="cong-cu-tra-cuu">
                    <div class="mayhen_numerology_stepper" role="tablist" aria-label="3 bước tra cứu Thần Số Học">
                        <button type="button" class="mayhen_numerology_step_btn is-active" data-num-tab="1">
                            <span class="mayhen_numerology_step_num" data-num-tab-badge>1</span>
                            <span>Ngày Sinh</span>
                        </button>
                        <button type="button" class="mayhen_numerology_step_btn is-locked" data-num-tab="2">
                            <span class="mayhen_numerology_step_num" data-num-tab-badge>2</span>
                            <span>Họ Tên &amp; Chữ Y</span>
                        </button>
                        <button type="button" class="mayhen_numerology_step_btn is-locked" data-num-tab="3">
                            <span class="mayhen_numerology_step_num" data-num-tab-badge>3</span>
                            <span>Chủ Đề &amp; Kết Quả</span>
                        </button>
                    </div>

                    <div class="mayhen_numerology_sheet_body">
                        {{-- BƯỚC 1: NGÀY SINH & PHƯƠNG PHÁP --}}
                        <div class="mayhen_numerology_step_panel is-active" data-num-panel="1">
                            <div class="mayhen_numerology_grid_3">
                                <div class="mayhen_numerology_field">
                                    <label for="numBirthDay">Ngày sinh (1–31) *</label>
                                    <input id="numBirthDay" type="number" class="mayhen_numerology_input" min="1" max="31" placeholder="VD: 15" inputmode="numeric" required>
                                </div>
                                <div class="mayhen_numerology_field">
                                    <label for="numBirthMonth">Tháng sinh (1–12) *</label>
                                    <input id="numBirthMonth" type="number" class="mayhen_numerology_input" min="1" max="12" placeholder="VD: 8" inputmode="numeric" required>
                                </div>
                                <div class="mayhen_numerology_field">
                                    <label for="numBirthYear">Năm sinh dương lịch *</label>
                                    <input id="numBirthYear" type="number" class="mayhen_numerology_input" min="1900" max="2100" placeholder="VD: 1995" inputmode="numeric" required>
                                </div>
                            </div>

                            <div class="mayhen_numerology_grid_2">
                                <div class="mayhen_numerology_field">
                                    <label for="numMethodId">Phương pháp tính</label>
                                    <select id="numMethodId" class="mayhen_numerology_select">
                                        <option value="pythagorean_decoz_v1" selected>Pythagorean Hiện Đại — Hans Decoz (Mặc định)</option>
                                        <option value="phillips_vn_v1">Nhân Số Học — David A. Phillips (Giữ 10, 11, 22/4)</option>
                                    </select>
                                </div>
                                <div class="mayhen_numerology_field">
                                    <label for="numViewedYear">Năm xem chu kỳ cá nhân</label>
                                    <input id="numViewedYear" type="number" class="mayhen_numerology_input" min="1900" max="2100" value="{{ $currentYear }}" inputmode="numeric">
                                </div>
                            </div>

                            <div id="numStep1Err" class="mayhen_numerology_alert_error" role="alert"></div>

                            <div class="mayhen_numerology_actions">
                                <span class="mayhen_numerology_hint_caption">Xử lý thuần ngày lịch dd/mm/yyyy · không lệch múi giờ</span>
                                <button type="button" class="mayhen_numerology_btn_primary" data-num-next="2">Tiếp tục: Nhập Họ Tên &rarr;</button>
                            </div>
                        </div>

                        {{-- BƯỚC 2: HỌ TÊN TIẾNG VIỆT & QUY ƯỚC CHỮ Y --}}
                        <div class="mayhen_numerology_step_panel" data-num-panel="2">
                            <div class="mayhen_numerology_field">
                                <label for="numFullBirthName">Họ tên khai sinh đầy đủ (tùy chọn — bỏ trống nếu chỉ tra theo ngày sinh)</label>
                                <input id="numFullBirthName" type="text" class="mayhen_numerology_input" maxlength="160" placeholder="Ví dụ: Nguyễn Thị Minh Anh hoặc Đỗ An">
                            </div>

                            <div class="mayhen_numerology_grid_2">
                                <div class="mayhen_numerology_field">
                                    <label for="numEverydayName">Tên thường gọi hiện tại (tách riêng, tùy chọn)</label>
                                    <input id="numEverydayName" type="text" class="mayhen_numerology_input" maxlength="100" placeholder="Ví dụ: Minh An">
                                </div>
                                <div class="mayhen_numerology_field">
                                    <label for="numYMode">Quy ước ngữ âm chữ Y</label>
                                    <select id="numYMode" class="mayhen_numerology_select">
                                        <option value="vn_phonetic_y_v1" selected>Tiếng Việt (Y là nguyên âm: Yến, Vy, Mỹ, Duy, Nguyễn)</option>
                                        <option value="en_phonetic_y_v1">Tiếng Anh / Quốc tế (Y đầu âm tiết trước NA là phụ âm)</option>
                                    </select>
                                </div>
                            </div>

                            <details class="mayhen_numerology_note_box mayhen_numerology_details_compact">
                                <summary class="mayhen_numerology_details_summary">Tùy chỉnh phân nhóm Họ ghép / Tên ghép (không bắt buộc)</summary>
                                <div class="mayhen_numerology_grid_3 mayhen_numerology_details_grid">
                                    <input id="numGroupLast" type="text" class="mayhen_numerology_input" placeholder="Họ (VD: Nguyễn Trần)" aria-label="Họ">
                                    <input id="numGroupMiddle" type="text" class="mayhen_numerology_input" placeholder="Tên đệm" aria-label="Tên đệm">
                                    <input id="numGroupFirst" type="text" class="mayhen_numerology_input" placeholder="Tên chính (VD: Minh Anh)" aria-label="Tên chính">
                                </div>
                            </details>

                            <div id="numStep2Err" class="mayhen_numerology_alert_error" role="alert"></div>

                            <div class="mayhen_numerology_actions">
                                <button type="button" class="mayhen_numerology_btn_outline" data-num-prev="1">&larr; Quay lại</button>
                                <button type="button" class="mayhen_numerology_btn_primary" data-num-next="3">Tiếp tục: Chọn Chủ Đề &rarr;</button>
                            </div>
                        </div>

                        {{-- BƯỚC 3: CHỦ ĐỀ & XEM KẾT QUẢ --}}
                        <div class="mayhen_numerology_step_panel" data-num-panel="3">
                            <div class="mayhen_numerology_field">
                                <label>Chủ đề bạn muốn ưu tiên chiêm nghiệm</label>
                                <div class="mayhen_numerology_topic_grid">
                                    @foreach($focusTopics as $tKey => $tLabel)
                                        <button type="button"
                                                class="mayhen_numerology_topic_btn {{ $tKey === 'toan_bo' ? 'is-active' : '' }}"
                                                data-num-topic="{{ $tKey }}">
                                            {{ $tLabel }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div class="mayhen_numerology_field">
                                <label for="numContextNote">Hoàn cảnh hoặc câu hỏi thực tế (tùy chọn — giúp AI luận sát việc hơn)</label>
                                <textarea id="numContextNote" rows="2" class="mayhen_numerology_textarea" maxlength="500" placeholder="Ví dụ: Mình đang chuẩn bị chuyển công việc và lập kế hoạch cưới vào cuối năm..."></textarea>
                            </div>

                            <div class="mayhen_numerology_note_box mayhen_numerology_eta_box">
                                Bấm <strong>“Tra Cứu Miễn Phí Ngay”</strong> để xem kết quả tức thời không cần đăng nhập. Khi chọn <strong>“Lưu Hồ Sơ &amp; Luận Giải AI 6 Tầng (0đ)”</strong>, hệ thống chạy <strong>AI 2 pha siêu chi tiết mất khoảng 2–5 phút để tăng độ chính xác</strong> (họ tên thật &amp; thông tin định danh tuyệt đối không gửi sang AI).
                            </div>

                            <div id="numSubmitErr" class="mayhen_numerology_alert_error" role="alert"></div>

                            <div class="mayhen_numerology_actions">
                                <button type="button" class="mayhen_numerology_btn_outline" data-num-prev="2">&larr; Quay lại</button>
                                <div class="mayhen_numerology_action_group">
                                    <button type="button" id="numFreePreviewBtn" class="mayhen_numerology_btn_primary">Tra Cứu Miễn Phí Ngay</button>
                                    <button type="button" id="numSaveAiBtn" class="mayhen_numerology_btn_crimson">Lưu Hồ Sơ &amp; Luận Giải AI 6 Tầng (0đ)</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KHU VỰC HIỂN THỊ KẾT QUẢ TRA CỨU NHANH MIỄN PHÍ NGAY TRÊN TRANG --}}
            <div id="mayhenNumInstantResult" class="mayhen_numerology_instant_host"></div>
        </div>
    </section>

    {{-- 2. BỘ 12 THẺ NGHỆ THUẬT CON SỐ (1..9, 11, 22, 33 — XÒE QUẠT TRỌN 1 MÀN) --}}
    <section class="mayhen_numerology_section mayhen_numerology_section--paper">
        <div class="mayhen_numerology_container">
            <div class="mayhen_numerology_section_head">
                <div>
                    <span class="mayhen_numerology_eyebrow">Nghệ Thuật Hình Học &amp; Con Số</span>
                    <h2>Bộ 12 Thẻ Con Số Cơ Bản &amp; Master Number</h2>
                    <p>Chạm thẻ bất kỳ hoặc chọn số bên dưới để lật đọc nhanh ý nghĩa biểu tượng của 9 con số cơ bản (1–9) và 3 Master Number (11/2, 22/4, 33/6).</p>
                </div>
                <div class="mayhen_numerology_fan_controls">
                    <button type="button" class="mayhen_numerology_btn_outline mayhen_numerology_btn_sm" data-num-fan-random>Rút ngẫu nhiên 1 thẻ</button>
                    <button type="button" class="mayhen_numerology_btn_outline mayhen_numerology_btn_sm" data-num-fan-reset>Úp gọn bộ thẻ</button>
                </div>
            </div>

            <div class="mayhen_numerology_fan_shell">
                <div class="mayhen_numerology_fan_stage" data-num-fan-stage>
                    <div class="mayhen_numerology_fan_hand" data-num-fan-hand></div>
                </div>
                <div class="mayhen_numerology_fan_pills" data-num-fan-pills role="tablist" aria-label="Chọn nhanh con số"></div>
            </div>
            <div class="mayhen_numerology_drawer" data-num-card-drawer aria-live="polite"></div>
        </div>
    </section>

    {{-- 3. BẢNG QUY ĐỔI PYTHAGOREAN & HƯỚNG DẪN TỰ TÍNH TỪNG BƯỚC (SSR KNOWLEDGE HUB) --}}
    <section class="mayhen_numerology_section mayhen_numerology_section--ivory" id="cach-tinh-than-so-hoc">
        <div class="mayhen_numerology_container">
            <div class="mayhen_numerology_section_head">
                <div>
                    <span class="mayhen_numerology_eyebrow">Minh Bạch Công Thức &amp; Ví Dụ Kiểm Chứng</span>
                    <h2>Bảng Quy Đổi Chữ Cái Pitago &amp; Cách Tính Thần Số Học Từng Bước</h2>
                    <p>Toàn bộ phép tính tại Mây Hẹn chạy bằng bộ máy toán học xác định (phiên bản <code>v{{ $formulaVersion }}</code>), tách biệt hoàn toàn với AI để bạn có thể tự cộng tay và đối chiếu từng con số.</p>
                </div>
                <a href="{{ route('numerology.library.index') }}" class="mayhen_numerology_btn_outline mayhen_numerology_btn_sm">Xem Bách Khoa Thần Số Học &rarr;</a>
            </div>

            {{-- Bảng 26 chữ cái Pythagorean từ Single Source of Truth --}}
            <div class="mayhen_numerology_table_wrap">
                <table class="mayhen_numerology_table">
                    <thead>
                        <tr>
                            @foreach($pythagoreanGroups as $digit => $letters)
                                <th scope="col">{{ $digit }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            @foreach($pythagoreanGroups as $digit => $letters)
                                <td>{{ implode(' · ', $letters) }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- 2 Box hướng dẫn mở (Open Editorial — Ít card, nhiều box thoáng mắt) --}}
            <div class="mayhen_numerology_editorial_boxes">
                <article class="mayhen_numerology_clean_box">
                    <span class="mayhen_numerology_box_kicker">Ví Dụ Kiểm Chứng 01 · Ngày Sinh &amp; Họ Tên</span>
                    <h3>Cách tính Chỉ Số Đường Đời &amp; Sứ Mệnh cho 15/08/1995</h3>
                    <ol class="mayhen_numerology_step_list">
                        @foreach($exampleCalc['core_numbers']['life_path']['formula_steps'] ?? [] as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ol>
                    <p class="mayhen_numerology_box_meta">
                        Kết quả hệ máy cho <strong>15/08/1995</strong>: Đường Đời <strong>{{ $exampleCalc['core_numbers']['life_path']['display'] }}</strong> · Ngày Sinh <strong>{{ $exampleCalc['core_numbers']['birthday']['display'] }}</strong> · Thái Độ <strong>{{ $exampleCalc['extended_numbers']['attitude']['display'] }}</strong>.
                        Với tên ngắn <strong>AN</strong>: <code>A(1) + N(5) = 6</code> (Sứ Mệnh 6; Nguyên âm A = 1; Phụ âm N = 5).
                    </p>
                </article>

                <article class="mayhen_numerology_clean_box">
                    <span class="mayhen_numerology_box_kicker">Ví Dụ Kiểm Chứng 02 · Đối Chiếu 2 Cách Tính Master</span>
                    <h3>Vì sao ngày 11/11/2009 có thể ra 33/6 hoặc 6?</h3>
                    <p>
                        <strong>Cách A — Hans Decoz (mặc định tại Mây Hẹn):</strong> rút gọn riêng từng thành phần Ngày, Tháng, Năm trước khi cộng và giữ Master 11, 22, 33 &rarr; kết quả <strong>{{ $masterCompareCalc['core_numbers']['life_path_comparison']['decoz_display'] }}</strong>.
                    </p>
                    <p>
                        <strong>Cách B — Cộng thẳng toàn bộ chữ số (David A. Phillips):</strong> <code>1+1+1+1+2+0+0+9 = {{ $masterCompareCalc['core_numbers']['life_path_comparison']['direct_digit_sum'] }}</code> &rarr; rút gọn về số nền <strong>{{ $masterCompareCalc['core_numbers']['life_path_comparison']['phillips_display'] }}</strong>.
                    </p>
                    <p class="mayhen_numerology_box_meta">
                        Cả hai phương pháp đều hội tụ ở số nền <strong>{{ $masterCompareCalc['core_numbers']['life_path']['base_root'] }}</strong> và chỉ khác quy ước giữ Master Number. Công cụ luôn hiển thị rõ đối chiếu khi hai cách tính khác nhau.
                    </p>
                </article>
            </div>

            {{-- 3 Liên kết sâu sang Thư Viện Tri Thức --}}
            <div class="mayhen_numerology_library_strip">
                <a href="{{ route('numerology.library.life_path') }}" class="mayhen_numerology_strip_link">
                    <strong>Số Chủ Đạo &amp; Đường Đời (1–9, 11, 22, 33)</strong>
                    <span>So sánh chi tiết công thức Hans Decoz vs David A. Phillips</span>
                </a>
                <a href="{{ route('numerology.library.indicators') }}" class="mayhen_numerology_strip_link">
                    <strong>Hệ Thống Chỉ Số Cốt Lõi &amp; Mở Rộng</strong>
                    <span>Sứ Mệnh, Linh Hồn, Nhân Cách, Trưởng Thành, Cân Bằng, Đỉnh Cao</span>
                </a>
                <a href="{{ route('numerology.library.birth_chart') }}" class="mayhen_numerology_strip_link">
                    <strong>Biểu Đồ Ngày Sinh 3&times;3 &amp; Năm Cá Nhân {{ $currentYear }}</strong>
                    <span>Lưới 3 trục David A. Phillips, 8 mũi tên &amp; chu kỳ 9 năm</span>
                </a>
            </div>
        </div>
    </section>

    {{-- 4. BẢNG Ý NGHĨA 12 CON SỐ CHỦ ĐẠO (SSR SEMANTIC TABLE — BOT & AI ĐỌC TRỰC TIẾP) --}}
    <section class="mayhen_numerology_section mayhen_numerology_section--paper" id="y-nghia-con-so-chu-dao">
        <div class="mayhen_numerology_container">
            <div class="mayhen_numerology_section_head">
                <div>
                    <span class="mayhen_numerology_eyebrow">Tổng Hợp 12 Biểu Tượng Cốt Lõi</span>
                    <h2>Ý Nghĩa Con Số Chủ Đạo (1–9) &amp; Master Number (11/2, 22/4, 33/6)</h2>
                    <p>Mỗi con số đại diện cho một nhóm chủ đề biểu tượng với cả điểm mạnh tự nhiên lẫn khía cạnh cần cân bằng. Các Master Number (11/2, 22/4, 33/6) <strong>không mang giá trị cao hơn hay ưu việt hơn</strong> các con số từ 1 đến 9.</p>
                </div>
            </div>

            <div class="mayhen_numerology_table_wrap">
                <table class="mayhen_numerology_table mayhen_numerology_table--left">
                    <thead>
                        <tr>
                            <th scope="col">Con số</th>
                            <th scope="col">Hình mẫu biểu tượng</th>
                            <th scope="col">Điểm mạnh gợi mở</th>
                            <th scope="col">Điều cần cân bằng</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(['1','2','3','4','5','6','7','8','9','11','22','33'] as $numKey)
                            @if(isset($archetypes[$numKey]))
                                @php
                                    $arch = $archetypes[$numKey];
                                    $displayNum = match ($numKey) {
                                        '11' => '11/2',
                                        '22' => '22/4',
                                        '33' => '33/6',
                                        default => $numKey,
                                    };
                                @endphp
                                <tr>
                                    <td class="mayhen_numerology_td_num">{{ $displayNum }}</td>
                                    <td><strong>{{ $arch['title'] ?? '' }}</strong></td>
                                    <td>{{ $arch['strengths'] ?? '' }}</td>
                                    <td>{{ $arch['watch_outs'] ?? '' }}</td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- 5. THẦN SỐ HỌC TÌNH DUYÊN — ĐIỂM KHÁC BIỆT CỦA MÂY HẸN --}}
    <section class="mayhen_numerology_section mayhen_numerology_section--ivory">
        <div class="mayhen_numerology_container">
            <div class="mayhen_numerology_love_banner">
                <span class="mayhen_numerology_eyebrow">Thần Số Học Tình Duyên &amp; Câu Chuyện Hai Chúng Ta</span>
                <h2 class="mayhen_numerology_love_title">
                    Đối Chiếu Hai Hồ Sơ Độc Lập — Không Chấm % Hợp Tuổi
                </h2>
                <p class="mayhen_numerology_love_desc">
                    Thay vì đưa ra con số phần trăm hợp nhau thiếu căn cứ, Mây Hẹn đối chiếu đa tầng Đường đời (ma trận 45 cặp đối xứng), Sứ mệnh, Linh hồn, Nhân cách và Chu kỳ năm trên 10 chủ đề thực tế của tình yêu, hôn nhân, gia đình hai bên — kèm không gian tương tác <strong>Lời hẹn 30 ngày</strong> dành riêng cho cặp đôi.
                </p>

                <div class="mayhen_numerology_love_duet">
                    <div class="mayhen_numerology_love_emblem">
                        <div class="mayhen_numerology_love_emblem_kicker">HỒ SƠ NGƯỜI THỨ NHẤT</div>
                        <div class="mayhen_numerology_love_emblem_num is-crimson">6</div>
                        <div class="mayhen_numerology_love_emblem_sub">Chăm Sóc &amp; Trách Nhiệm</div>
                    </div>
                    <div class="mayhen_numerology_love_bridge" aria-hidden="true"></div>
                    <div class="mayhen_numerology_love_emblem">
                        <div class="mayhen_numerology_love_emblem_kicker">HỒ SƠ NGƯỜI ĐỒNG HÀNH</div>
                        <div class="mayhen_numerology_love_emblem_num is-emerald">4</div>
                        <div class="mayhen_numerology_love_emblem_sub">Nền Tảng &amp; Kỷ Luật</div>
                    </div>
                </div>

                <a href="{{ route('numerology.love.index') }}" class="mayhen_numerology_btn_crimson">
                    Mở Không Gian Thần Số Học Tình Duyên &rarr;
                </a>
            </div>
        </div>
    </section>

    {{-- 6. SO SÁNH PITAGO VS CHALDEAN · GÓC NHÌN KHOA HỌC · PHƯƠNG PHÁP & QUYỀN RIÊNG TƯ --}}
    <section class="mayhen_numerology_section mayhen_numerology_section--paper" id="phuong-phap-va-minh-bach">
        <div class="mayhen_numerology_container">
            <div class="mayhen_numerology_section_head">
                <div>
                    <span class="mayhen_numerology_eyebrow">E-E-A-T · Đối Chiếu Trường Phái &amp; Minh Bạch Dữ Liệu</span>
                    <h2>So Sánh Thần Số Học Pitago Với Chaldean &amp; Giới Hạn Phương Pháp</h2>
                    <p>Phân biệt rạch ròi giữa phép tính số học xác định, truyền thống biểu tượng dân gian và giới hạn khoa học để bạn sử dụng công cụ tỉnh táo, nhân văn.</p>
                </div>
            </div>

            <div class="mayhen_numerology_table_wrap">
                <table class="mayhen_numerology_table mayhen_numerology_table--left">
                    <thead>
                        <tr>
                            <th scope="col">Tiêu chí</th>
                            <th scope="col">Thần Số Học Pitago (Pythagorean)</th>
                            <th scope="col">Thần Số Học Chaldean</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Hệ số gán chữ cái</strong></td>
                            <td>Dùng đủ dải số <strong>1 đến 9</strong> theo thứ tự bảng chữ cái Latin (A=1 … I=9 rồi lặp lại).</td>
                            <td>Chỉ gán chữ cái vào các số <strong>1 đến 8</strong> theo quy ước âm vị cổ; không gán chữ cái cho số 9.</td>
                        </tr>
                        <tr>
                            <td><strong>Trọng tâm phân tích</strong></td>
                            <td>Kết hợp Ngày sinh dương lịch (Đường Đời, Biểu đồ 3&times;3, Đỉnh Cao) và Họ tên khai sinh.</td>
                            <td>Chú trọng tên thường gọi hiện tại và ý nghĩa các số kép hai chữ số trước khi rút gọn.</td>
                        </tr>
                        <tr>
                            <td><strong>Ứng dụng tại Mây Hẹn</strong></td>
                            <td><strong>Đang hỗ trợ mặc định</strong> (Hans Decoz <code>pythagorean_decoz_v1</code> &amp; David A. Phillips <code>phillips_vn_v1</code>).</td>
                            <td>Chỉ trình bày để đối chiếu kiến thức; không trộn lẫn công thức sang hệ Pitago.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mayhen_numerology_editorial_boxes">
                <article class="mayhen_numerology_clean_box">
                    <span class="mayhen_numerology_box_kicker">Góc Nhìn Trung Thực · Không Mê Tín</span>
                    <h3>Thần số học có chính xác và có cơ sở khoa học không?</h3>
                    <p>
                        <strong>Về phép tính:</strong> quy trình cộng rút gọn ngày sinh và bảng quy đổi chữ cái là toán học xác định, nên khi giữ cùng một bộ quy tắc, kết quả luôn nhất quán 100%.
                    </p>
                    <p>
                        <strong>Về ý nghĩa biểu tượng:</strong> thần số học là một hệ thống niềm tin và văn hóa chiêm nghiệm, <em>chưa có bằng chứng khoa học thực nghiệm</em> khẳng định các con số có thể định đoạt tính cách, nghề nghiệp, sức khỏe hay tương lai hôn nhân. Hiện tượng tâm lý như hiệu ứng Barnum có thể khiến mô tả chung nghe rất trùng khớp. Hãy xem kết quả như câu hỏi gợi mở để tự hiểu mình rõ hơn — không dùng thay cho quyết định y tế, tài chính, pháp lý hay tình cảm.
                    </p>
                </article>

                <article class="mayhen_numerology_clean_box">
                    <span class="mayhen_numerology_box_kicker">Hồ Sơ Quy Tắc &amp; Bảo Vệ Quyền Riêng Tư</span>
                    <h3>Minh bạch công thức v{{ $formulaVersion }} &amp; Chính sách dữ liệu</h3>
                    <ul class="mayhen_numerology_bullet_list">
                        <li><strong>Tài liệu tham chiếu:</strong> Hans Decoz (<em>Numerology: Key to Your Inner Self</em>) cho hệ chỉ số cốt lõi &amp; Dr. David A. Phillips (<em>The Complete Book of Numerology</em>) cho Biểu đồ ngày sinh 3&times;3 và phương pháp cộng thẳng.</li>
                        <li><strong>Quy ước tiếng Việt:</strong> chuẩn hóa Unicode NFC/NFD đồng nhất, ánh xạ <code>Đ/đ &rarr; D</code>, chặn ký tự ngoài hệ Latin và cho phép đảo vai trò từng chữ <code>Y</code>.</li>
                        <li><strong>Bảo mật &amp; AI:</strong> tra cứu nhanh không lưu hồ sơ công khai; hồ sơ đã lưu luôn ở chế độ riêng tư (<code>403</code> cho người lạ, gắn thẻ <code>noindex</code>) và họ tên thật không được gửi sang mô hình AI. Xem thêm <a href="{{ route('page.show', 'chinh-sach-bao-mat') }}">Chính sách bảo mật</a>.</li>
                    </ul>
                </article>
            </div>
        </div>
    </section>

    {{-- 7. CÂU HỎI THƯỜNG GẶP (10 FAQ SSR KHỚP 100% JSON-LD FAQPage) --}}
    <section class="mayhen_numerology_section mayhen_numerology_section--ivory" id="cau-hoi-thuong-gap">
        <div class="mayhen_numerology_container">
            <div class="mayhen_numerology_section_head">
                <div>
                    <span class="mayhen_numerology_eyebrow">Giải Đáp Nhanh · Chuẩn AEO</span>
                    <h2>Câu Hỏi Thường Gặp Về Thần Số Học Online</h2>
                    <p>Những thắc mắc phổ biến nhất về cách tính, sự khác nhau giữa các trường phái, quy ước họ tên tiếng Việt và quyền riêng tư dữ liệu.</p>
                </div>
            </div>

            <div class="mayhen_numerology_faq_list" data-num-faq-list>
                @foreach($seoFaqs as $idx => $faq)
                    <details class="mayhen_numerology_faq_item" @if($idx === 0) open @endif data-num-faq-item="{{ $idx + 1 }}">
                        <summary class="mayhen_numerology_faq_q">{{ $faq['question'] }}</summary>
                        <div class="mayhen_numerology_faq_a">
                            <p>{{ $faq['answer'] }}</p>
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 8. HỆ SINH THÁI CÔNG CỤ VĂN HÓA & CHUẨN BỊ CƯỚI LIÊN QUAN --}}
    <section class="mayhen_numerology_section mayhen_numerology_section--paper">
        <div class="mayhen_numerology_container">
            <div class="mayhen_numerology_section_head">
                <div>
                    <span class="mayhen_numerology_eyebrow">Hệ Sinh Thái Mây Hẹn</span>
                    <h2>Khám Phá Thêm Các Công Cụ Văn Hóa &amp; Cưới Hỏi</h2>
                    <p>Kết hợp tra cứu văn hóa truyền thống với bộ công cụ chuẩn bị ngày chung đôi tinh tế, miễn phí trên Mây Hẹn.</p>
                </div>
            </div>

            <div class="mayhen_numerology_related_grid">
                @foreach($relatedTools as $tool)
                    <a href="{{ $tool['url'] }}" class="mayhen_numerology_related_item">
                        <strong>{{ $tool['label'] }}</strong>
                        <span>{{ $tool['desc'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 9. HỒ SƠ GẦN ĐÂY (NẾU ĐÃ ĐĂNG NHẬP) --}}
    @if($recentReadings->isNotEmpty())
        <section class="mayhen_numerology_section mayhen_numerology_section--ivory">
            <div class="mayhen_numerology_container">
                <div class="mayhen_numerology_section_head">
                    <div>
                        <span class="mayhen_numerology_eyebrow">Hồ Sơ Riêng Tư Của Bạn</span>
                        <h2>Các Hồ Sơ Thần Số Học Gần Đây</h2>
                    </div>
                    <a href="{{ route('numerology.profiles') }}" class="mayhen_numerology_btn_outline mayhen_numerology_btn_sm">Xem Tất Cả &rarr;</a>
                </div>
                <div class="mayhen_numerology_grid_2">
                    @foreach($recentReadings as $rr)
                        <div class="mayhen_numerology_recent_row">
                            <div>
                                <div class="mayhen_numerology_recent_meta">v{{ $rr->version_number }} &bull; Đường đời {{ $rr->calculation_payload_json['core_numbers']['life_path']['display'] ?? '—' }}</div>
                                <strong>{{ $rr->profile?->display_name ?: 'Hồ Sơ Con Số' }}</strong>
                            </div>
                            <a href="{{ route('numerology.show', $rr->slug) }}" class="mayhen_numerology_btn_outline mayhen_numerology_btn_sm">Mở Hồ Sơ &rarr;</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- MÀN CHUYỂN CẢNH TÍNH TOÁN ÊM ÁI (ZERO LAYOUT SHIFT, CÓ NÚT BỎ QUA) --}}
    <div id="mayhenNumCalcOverlay" class="mayhen_numerology_calc_overlay" role="status" aria-live="polite" aria-hidden="true">
        <div class="mayhen_numerology_calc_box">
            <span class="mayhen_numerology_eyebrow">Mây Hẹn &middot; Dấu Ấn Con Số</span>

            <div class="mayhen_numerology_calc_orbit" aria-hidden="true">
                <svg viewBox="0 0 100 100" width="84" height="84">
                    <circle class="mayhen_numerology_orbit_outer" cx="50" cy="50" r="44" fill="none" stroke="#CFA860" stroke-width="1.2" stroke-dasharray="3 4"/>
                    <g class="mayhen_numerology_orbit_inner">
                        <rect x="27" y="27" width="46" height="46" fill="none" stroke="#85182A" stroke-width="1.1" opacity="0.55"/>
                        <polygon points="50,18 82,50 50,82 18,50" fill="none" stroke="#1E4D3B" stroke-width="1.1" opacity="0.6"/>
                    </g>
                    <circle class="mayhen_numerology_orbit_core" cx="50" cy="50" r="5" fill="#85182A"/>
                </svg>
            </div>

            <div class="mayhen_numerology_calc_stage">
                <div id="mayhenNumCalcDigits" class="mayhen_numerology_calc_digits">15 · 08 · 1995</div>
                <p id="mayhenNumCalcLabel" class="mayhen_numerology_calc_label">Chuẩn hóa ngày sinh dương lịch &amp; quy ước hệ tính</p>
                <div id="mayhenNumEtaBadge" class="mayhen_numerology_eta_badge" hidden>
                    ⏱ Đang luận giải AI 2 pha siêu chi tiết (mất <strong>2–5 phút</strong> để tăng độ chính xác) &bull; <span id="mayhenNumRitualTimer">00:00</span>
                </div>
            </div>

            <div class="mayhen_numerology_calc_progress" aria-hidden="true">
                <div id="mayhenNumCalcBar" class="mayhen_numerology_calc_bar"></div>
            </div>

            <div class="mayhen_numerology_calc_dots" id="mayhenNumCalcDots" aria-hidden="true">
                <span class="mayhen_numerology_calc_dot is-active"></span>
                <span class="mayhen_numerology_calc_dot"></span>
                <span class="mayhen_numerology_calc_dot"></span>
                <span class="mayhen_numerology_calc_dot"></span>
            </div>

            <button type="button" id="mayhenNumSkipAnim" class="mayhen_numerology_btn_outline mayhen_numerology_btn_sm">Bỏ qua hiệu ứng</button>
        </div>
    </div>

    {{-- MODAL ĐĂNG NHẬP MIỄN PHÍ 0Đ --}}
    <div id="mayhenNumLoginModal" class="mayhen_numerology_modal" role="dialog" aria-modal="true" aria-labelledby="mayhenNumLoginTitle">
        <div class="mayhen_numerology_modal_card">
            <span class="mayhen_numerology_eyebrow">Miễn Phí Thành Viên Mây Hẹn (0đ)</span>
            <h3 id="mayhenNumLoginTitle" class="mayhen_numerology_modal_title">
                Đăng nhập để lưu hồ sơ &amp; mở Luận Giải AI 6 Tầng
            </h3>
            <p class="mayhen_numerology_modal_desc">
                Bạn vẫn có thể bấm <strong>“Tra Cứu Miễn Phí Ngay”</strong> mà không cần đăng nhập. Khi đăng nhập (tự động kích hoạt gói Thành Viên Premium 0đ), bạn được lưu hồ sơ riêng tư, nhận Luận giải AI 6 tầng, Hỏi Sâu AI, Nhật ký và Xuất thẻ nghệ thuật PNG.
            </p>
            <div class="mayhen_numerology_action_group">
                <a href="{{ route('login', ['redirect' => route('numerology.index')]) }}" class="mayhen_numerology_btn_primary">Đăng nhập ngay</a>
                <a href="{{ route('register') }}" class="mayhen_numerology_btn_outline">Tạo tài khoản 0đ</a>
                <button type="button" id="mayhenNumLoginClose" class="mayhen_numerology_btn_outline">Đóng</button>
            </div>
        </div>
    </div>

    <script id="mayhenNumArchetypesJson" type="application/json">@json($archetypes, JSON_UNESCAPED_UNICODE)</script>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/numerology.js') }}"></script>
@endpush

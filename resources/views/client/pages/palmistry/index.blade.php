@extends('client.layouts.master')

@section('title', $pageMeta['title'])
@section('meta_description', $pageMeta['meta_description'])
@section('canonical', $pageMeta['canonical'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/palmistry.css') }}?v={{ file_exists(public_path('assets/client/css/pages/palmistry.css')) ? filemtime(public_path('assets/client/css/pages/palmistry.css')) : 1 }}">
@endpush

@push('structured_data')
    @php
        $palmistrySchemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => 'Xem Chỉ Tay Online & Bói Chỉ Tay Qua Ảnh Bằng AI — Mây Hẹn Dấu Ấn Bàn Tay',
                'url' => route('palmistry.index'),
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'All',
                'description' => $pageMeta['meta_description'],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Xem Chỉ Tay Online', 'item' => route('palmistry.index')],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'Có thể xem chỉ tay bằng ảnh chụp điện thoại không?',
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Có. Ảnh chỉ cần chụp đủ sáng đều, sắc nét và thể hiện trọn vẹn một lòng bàn tay (cạnh ngắn từ 720px trở lên).'],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Xem chỉ tay có miễn phí không?',
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Thư viện kiến thức và bản mẫu tương tác được mở miễn phí. Phân tích ảnh cá nhân áp dụng theo quyền sử dụng của các gói Premium, Plus và Pro.'],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Tại sao tôi gửi lại ảnh cũ và nhận được kết quả giống trước?',
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Mây Hẹn lưu hồ sơ đã hoàn thành theo dấu vân tay ảnh để bảo đảm tính nhất quán và không trừ thêm lượt khi mở lại kết quả cũ.'],
                    ],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($palmistrySchemas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div
    class="mayhen_palmistry_page"
    id="mayhenPalmistryApp"
    data-mode="landing"
    data-entitlement-url="{{ route('api.palmistry.entitlement') }}"
    data-store-url="{{ route('api.palmistry.store') }}"
    data-history-url="{{ route('api.palmistry.history') }}"
    data-login-url="{{ route('login') }}"
>
    {{-- 1. HERO DEEP JADE BOTANICAL PALMISTRY ATELIER (ĐỘC BẢN, KHÔNG ĐÓNG KHUNG CARD) --}}
    <section class="mayhen_palmistry_hero mayhen_palmistry_hero--atelier">
        <div class="mayhen_palmistry_hero_container">
            <div class="mayhen_palmistry_hero_grid mayhen_palmistry_hero_grid--atelier">
                <div class="mayhen_palmistry_hero_copy">
                    <div class="mayhen_palmistry_kicker mayhen_palmistry_kicker--atelier">
                        <span class="mayhen_palmistry_live_dot" aria-hidden="true"></span>
                        <span>MÂY HẸN – THE ART OF PALMISTRY · AI THỊ GIÁC 2D</span>
                    </div>

                    <h1 class="mayhen_palmistry_h1 mayhen_palmistry_h1--atelier">
                        Xem Chỉ Tay Online &amp; <em>Bói Chỉ Tay Qua Ảnh</em> Bằng AI Miễn Phí
                    </h1>

                    <p class="mayhen_palmistry_lead mayhen_palmistry_lead--atelier">
                        Khám phá những đường nét mang dấu ấn riêng trên lòng bàn tay của bạn qua bản đồ 2D bám sát từng nếp tay thật và bài luận giải chi tiết, dễ hiểu bằng tiếng Việt tự nhiên.
                    </p>

                    <div class="mayhen_palmistry_hero_actions">
                        <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--gold" id="palmHeroUploadBtn">
                            Tải ảnh bàn tay phân tích
                        </button>
                        <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--gold-outline" id="palmHeroCameraBtn">
                            Chụp ảnh trực tiếp
                        </button>
                        <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--ghost-light" id="palmHeroDemoBtn">
                            Xem bản mẫu minh họa
                        </button>
                    </div>

                    <div class="mayhen_palmistry_entitlement_bar mayhen_palmistry_entitlement_bar--inline" id="palmEntitlementBar" aria-live="polite">
                        <span class="mayhen_palmistry_plan_badge">Đang kiểm tra quyền gói...</span>
                        <span>Thư viện kiến thức và bản mẫu mở miễn phí. Phân tích ảnh cá nhân áp dụng cho gói Premium, Plus và Pro.</span>
                    </div>
                </div>

                {{-- Trạm Quét Sinh Trắc Bàn Tay 2D Mở (0 hộp card, 4 góc thước ngắm + tia quét laser + 4 hạt xung đường chỉ tay 60fps) --}}
                <aside class="mayhen_palmistry_scanner_stage" aria-label="Minh họa quét 4 đường chỉ tay chính">
                    <span class="mayhen_palmistry_vf mayhen_palmistry_vf--tl" aria-hidden="true"></span>
                    <span class="mayhen_palmistry_vf mayhen_palmistry_vf--tr" aria-hidden="true"></span>
                    <span class="mayhen_palmistry_vf mayhen_palmistry_vf--bl" aria-hidden="true"></span>
                    <span class="mayhen_palmistry_vf mayhen_palmistry_vf--br" aria-hidden="true"></span>
                    <span class="mayhen_palmistry_scanline" aria-hidden="true"></span>

                    <svg class="mayhen_palmistry_scanner_svg" viewBox="0 0 420 330" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Bản đồ sinh trắc 4 đường chỉ tay chính">
                        {{-- Vòng đo tọa độ sinh trắc quay cực chậm --}}
                        <g class="mayhen_palmistry_reticle">
                            <circle cx="210" cy="176" r="126" stroke="#E5CD96" stroke-opacity="0.22" stroke-width="1" stroke-dasharray="3 7"/>
                            <circle cx="210" cy="176" r="98" stroke="#E5CD96" stroke-opacity="0.14" stroke-width="1"/>
                        </g>

                        {{-- Đường nét giải phẫu bàn tay mảnh sang trọng --}}
                        <g transform="translate(70, 4)">
                            <path d="M96 306 C92 272 85 246 70 218 C54 191 45 166 46 146 C47 130 60 122 72 131 C82 139 90 158 96 172 L96 78 C96 64 112 63 114 76 L119 134 L128 48 C130 35 146 35 148 48 L151 130 L164 56 C167 44 182 46 181 59 L178 136 L198 82 C203 70 217 76 213 89 L199 156 C212 174 218 208 212 242 C206 274 195 292 190 306 Z" fill="rgba(229, 205, 150, 0.04)" stroke="#E5CD96" stroke-opacity="0.78" stroke-width="1.45"/>

                            {{-- 4 Đường chỉ tay chính có đường dẫn ID cho hạt xung 60fps --}}
                            <path id="mhPalmLife" d="M98 144 Q126 182 123 250" stroke="#E3C27F" stroke-width="2.4" stroke-linecap="round"/>
                            <path id="mhPalmHead" d="M98 144 Q146 154 194 176" stroke="#7DE0BE" stroke-width="2.3" stroke-linecap="round"/>
                            <path id="mhPalmHeart" d="M198 130 Q154 127 116 114" stroke="#F0949E" stroke-width="2.4" stroke-linecap="round"/>
                            <path id="mhPalmFate" d="M150 246 Q154 192 153 128" stroke="#FAF6EE" stroke-opacity="0.86" stroke-width="1.9" stroke-dasharray="4 4" stroke-linecap="round"/>

                            {{-- 4 Hạt xung ánh sáng lướt dọc từng đường chỉ tay --}}
                            <circle r="3.2" fill="#E3C27F">
                                <animateMotion dur="3.6s" repeatCount="indefinite"><mpath href="#mhPalmLife"/></animateMotion>
                            </circle>
                            <circle r="3" fill="#7DE0BE">
                                <animateMotion dur="3.2s" begin="0.5s" repeatCount="indefinite"><mpath href="#mhPalmHead"/></animateMotion>
                            </circle>
                            <circle r="3.2" fill="#F0949E">
                                <animateMotion dur="3.0s" begin="1.1s" repeatCount="indefinite"><mpath href="#mhPalmHeart"/></animateMotion>
                            </circle>
                            <circle r="2.6" fill="#FAF6EE">
                                <animateMotion dur="3.8s" begin="1.6s" repeatCount="indefinite"><mpath href="#mhPalmFate"/></animateMotion>
                            </circle>

                            {{-- Điểm neo sinh trắc --}}
                            <circle cx="98" cy="144" r="3.5" fill="#0F2D22" stroke="#E5CD96" stroke-width="1.5"/>
                            <circle cx="198" cy="130" r="3.5" fill="#0F2D22" stroke="#F0949E" stroke-width="1.5"/>
                            <circle cx="150" cy="246" r="3.5" fill="#0F2D22" stroke="#FAF6EE" stroke-width="1.5"/>
                        </g>

                        {{-- 4 Đường dẫn chú thích giải phẫu (Leader lines) chỉ thẳng vào từng đường chỉ tay --}}
                        <path d="M 268 134 L 312 104 L 392 104" stroke="rgba(240, 148, 158, 0.55)" stroke-width="1"/>
                        <text x="392" y="98" text-anchor="end" fill="#F6BCC3" font-size="11" font-weight="600">Tâm Đạo</text>

                        <path d="M 264 180 L 314 180 L 392 180" stroke="rgba(125, 224, 190, 0.55)" stroke-width="1"/>
                        <text x="392" y="174" text-anchor="end" fill="#A6EBD4" font-size="11" font-weight="600">Trí Đạo</text>

                        <path d="M 188 214 L 112 246 L 26 246" stroke="rgba(227, 194, 127, 0.55)" stroke-width="1"/>
                        <text x="26" y="240" text-anchor="start" fill="#EBD39E" font-size="11" font-weight="600">Sinh Đạo</text>

                        <path d="M 222 250 L 306 266 L 392 266" stroke="rgba(250, 246, 238, 0.45)" stroke-width="1"/>
                        <text x="392" y="260" text-anchor="end" fill="#FAF6EE" font-size="11" font-weight="600">Vận Mệnh</text>
                    </svg>

                    <div class="mayhen_palmistry_scanner_meta">
                        <span>EXIF/GPS: Đã xóa 100%</span>
                        <span>·</span>
                        <span>Khớp 4 đường chỉ chính &amp; 7 gò bàn tay</span>
                    </div>
                </aside>
            </div>

            <div class="mayhen_palmistry_pillars_strip mayhen_palmistry_pillars_strip--atelier">
                <div class="mayhen_palmistry_pillar_item">
                    <span class="mayhen_palmistry_pillar_num">01</span>
                    <div>
                        <strong>Khớp Đúng Đường Chỉ Thật</strong>
                        <p>Xóa 100% thông tin định vị EXIF/GPS, kiểm tra độ nét và đánh dấu đường vẽ sát theo rãnh tay thật của bạn.</p>
                    </div>
                </div>
                <div class="mayhen_palmistry_pillar_item">
                    <span class="mayhen_palmistry_pillar_num">02</span>
                    <div>
                        <strong>Bài Luận Chuyên Sâu, Dễ Hiểu</strong>
                        <p>Mở trang hồ sơ riêng với 10–13 chương phân tích cặn kẽ bằng tiếng Việt tự nhiên, gần gũi và dễ áp dụng.</p>
                    </div>
                </div>
                <div class="mayhen_palmistry_pillar_item">
                    <span class="mayhen_palmistry_pillar_num">03</span>
                    <div>
                        <strong>Minh Bạch &amp; Không Mê Tín</strong>
                        <p>Đối chiếu thư tịch Đông – Tây đáng tin cậy, tuyệt đối không phán đoán gây lo lắng về sức khỏe hay hôn nhân.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. WORKSPACE STUDIO (Upload / Demo / History) --}}
    <section class="mayhen_palmistry_workspace" id="palmWorkspace">
        <div class="mayhen_palmistry_container">
            <div class="mayhen_palmistry_tabs" role="tablist">
                <button type="button" class="mayhen_palmistry_tab is-active" data-palm-tab="analyze" role="tab">Phân tích ảnh bàn tay</button>
                <button type="button" class="mayhen_palmistry_tab" data-palm-tab="report" role="tab">Bản mẫu minh họa</button>
                <button type="button" class="mayhen_palmistry_tab" data-palm-tab="history" role="tab">Hồ sơ lịch sử của tôi</button>
            </div>

            {{-- TAB 1: UPLOAD & CAMERA --}}
            <div class="mayhen_palmistry_panel is-active" data-palm-panel="analyze">
                <div class="mayhen_palmistry_upload_grid">
                    <div class="mayhen_palmistry_upload_guide">
                        <p class="mayhen_palmistry_kicker">Quy chuẩn chụp ảnh</p>
                        <h2>Chuẩn bị ảnh lòng bàn tay đạt chuẩn</h2>
                        <ul class="mayhen_palmistry_checklist">
                            <li><strong>Mở thẳng lòng bàn tay:</strong> Hướng thẳng vào camera, giữ khoảng cách 20–30 cm để trọn vẹn cổ tay và cả 5 ngón nằm gọn trong khung.</li>
                            <li><strong>Ánh sáng tự nhiên tán đều:</strong> Chụp gần cửa sổ hoặc dưới đèn phòng trắng; tắt đèn flash trực tiếp để không làm cháy sáng nếp chỉ mảnh.</li>
                            <li><strong>Một bàn tay duy nhất:</strong> Đặt trên nền trơn, không bật bộ lọc làm mịn da và không để lọt khuôn mặt trong ảnh. Ưu tiên dùng camera sau (hoặc tắt chế độ lật gương nếu chụp camera trước) để AI nhận diện chuẩn tay trái/phải.</li>
                            <li><strong>Chuẩn tệp an toàn:</strong> Chỉ nhận 1 ảnh tĩnh JPEG, PNG hoặc WebP tối đa 10 MB, cạnh ngắn từ 720px trở lên.</li>
                        </ul>
                        <div class="mayhen_palmistry_privacy_note">
                            <strong>Minh bạch dữ liệu cá nhân (Luật 91/2025/QH15):</strong> Ảnh tải lên được tách toàn bộ metadata EXIF/GPS, lưu trữ riêng tư (không xuất hiện trên Google) và chỉ hiển thị cho chính tài khoản của bạn.
                        </div>
                    </div>

                    <div class="mayhen_palmistry_upload_box">
                        {{-- Mandatory User Palmistry Profile Selector (Gender + Dominant Hand; Captured Hand auto-detected by AI 1) --}}
                        <div class="mayhen_palmistry_profile_card" id="palmProfileSelector">
                            <p class="mayhen_palmistry_kicker">Bước 1 · Thông tin bắt buộc để luận đúng quy chuẩn</p>

                            <div class="mayhen_palmistry_profile_grid">
                                <div class="mayhen_palmistry_profile_row">
                                    <span class="mayhen_palmistry_profile_label">Giới tính của bạn <span aria-hidden="true">*</span></span>
                                    <div class="mayhen_palmistry_pill_group" role="radiogroup" aria-label="Chọn giới tính">
                                        <button type="button" class="mayhen_palmistry_pill_btn" data-palm-field="gender" data-palm-value="male" aria-pressed="false">Nam</button>
                                        <button type="button" class="mayhen_palmistry_pill_btn" data-palm-field="gender" data-palm-value="female" aria-pressed="false">Nữ</button>
                                    </div>
                                </div>

                                <div class="mayhen_palmistry_profile_row">
                                    <span class="mayhen_palmistry_profile_label">Bạn thuận tay nào? <span aria-hidden="true">*</span></span>
                                    <div class="mayhen_palmistry_pill_group" role="radiogroup" aria-label="Chọn tay thuận">
                                        <button type="button" class="mayhen_palmistry_pill_btn" data-palm-field="dominant_hand" data-palm-value="right" aria-pressed="false">Thuận tay phải</button>
                                        <button type="button" class="mayhen_palmistry_pill_btn" data-palm-field="dominant_hand" data-palm-value="left" aria-pressed="false">Thuận tay trái</button>
                                    </div>
                                </div>
                            </div>

                            <p class="mayhen_palmistry_profile_hint" id="palmProfileHint" aria-live="polite">
                                Vui lòng chọn Giới tính và Tay thuận. Hệ thống AI sẽ tự động nhận diện bàn tay trái hay phải từ ảnh chụp để đối chiếu chuẩn Nam tả nữ hữu và Tay chủ động / Tay nền tảng.
                            </p>
                        </div>

                        <p class="mayhen_palmistry_kicker mayhen_palmistry_step2_kicker">Bước 2 · Tải lên hoặc chụp ảnh lòng bàn tay</p>
                        <div class="mayhen_palmistry_dropzone" id="palmDropzone" role="button" tabindex="0">
                            <div class="mayhen_palmistry_dropzone_icon" aria-hidden="true">✦</div>
                            <p class="mayhen_palmistry_dropzone_title">Chọn hoặc kéo thả 1 ảnh lòng bàn tay vào đây</p>
                            <p class="mayhen_palmistry_dropzone_sub">Hỗ trợ ảnh tĩnh JPEG · PNG · WebP · tối đa 10 MB</p>
                            <div class="mayhen_palmistry_hero_actions mayhen_palmistry_hero_actions--centered">
                                <span class="mayhen_palmistry_btn mayhen_palmistry_btn--secondary">Chọn ảnh từ thiết bị</span>
                                <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--ghost" id="palmOpenCameraBtn">
                                    Mở camera chụp trực tiếp
                                </button>
                            </div>
                        </div>
                        <input class="mayhen_palmistry_file_input" id="palmFileInput" type="file" accept="image/jpeg,image/png,image/webp">

                        {{-- Camera Live Capture --}}
                        <div class="mayhen_palmistry_camera_box" id="palmCameraBox">
                            <div class="mayhen_palmistry_camera_stage">
                                <video class="mayhen_palmistry_camera_video" id="palmCameraVideo" playsinline muted></video>
                                <svg class="mayhen_palmistry_camera_guide_svg" viewBox="0 0 300 400" fill="none" aria-hidden="true">
                                    <rect x="24" y="24" width="252" height="352" rx="18" stroke="#CFA860" stroke-width="2" stroke-dasharray="10 8"/>
                                </svg>
                            </div>
                            <div class="mayhen_palmistry_camera_meter" id="palmCameraMeter">Đưa lòng bàn tay vào khung viền vàng...</div>
                            <div class="mayhen_palmistry_camera_actions">
                                <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--primary" id="palmCapturePhotoBtn">Chụp ảnh</button>
                                <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--secondary" id="palmCloseCameraBtn">Đóng camera</button>
                            </div>
                        </div>

                        {{-- Selected Image Preview & Client Precheck --}}
                        <div class="mayhen_palmistry_preview_wrap" id="palmPreviewWrap">
                            <img class="mayhen_palmistry_preview_img" id="palmPreviewImg" alt="Xem trước ảnh lòng bàn tay đã chọn">
                            <div class="mayhen_palmistry_precheck_badges" id="palmPrecheckBadges"></div>
                            <div class="mayhen_palmistry_hero_actions mayhen_palmistry_hero_actions--centered">
                                @guest
                                    <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--primary" id="palmAnalyzeSubmitBtn" data-action="login">
                                        Đăng nhập để phân tích
                                    </button>
                                @else
                                    <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--primary" id="palmAnalyzeSubmitBtn" data-action="analyze" disabled>
                                        Bắt đầu phân tích chuyên sâu
                                    </button>
                                @endguest
                                <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--ghost" id="palmClearFileBtn">
                                    Chọn ảnh khác
                                </button>
                            </div>
                        </div>

                        <div class="mayhen_palmistry_alert" id="palmErrorAlert" role="alert"></div>
                    </div>
                </div>
            </div>

            {{-- TAB 2: INTERACTIVE 2D DEMO --}}
            <div class="mayhen_palmistry_panel" data-palm-panel="report">
                <div class="mayhen_palmistry_report_header">
                    <div>
                        <h2 class="mayhen_palmistry_report_title" id="palmReportTitle">Sổ Luận Giải Bàn Tay (Bản Mẫu Minh Họa)</h2>
                        <div class="mayhen_palmistry_report_meta" id="palmReportMeta"></div>
                    </div>
                </div>

                <div class="mayhen_palmistry_viewer_grid">
                    <div class="mayhen_palmistry_atlas_card">
                        <div class="mayhen_palmistry_toolbar">
                            <span class="mayhen_palmistry_atlas_title">Bản Đồ Đường Chỉ Mẫu</span>
                            <div class="mayhen_palmistry_mini_controls">
                                <button type="button" class="mayhen_palmistry_mini_btn" id="palmZoomInBtn" aria-label="Phóng to">+</button>
                                <button type="button" class="mayhen_palmistry_mini_btn" id="palmZoomOutBtn" aria-label="Thu nhỏ">−</button>
                                <button type="button" class="mayhen_palmistry_mini_btn" id="palmResetViewBtn">Đặt lại</button>
                                <button type="button" class="mayhen_palmistry_mini_btn" id="palmCompareOverlayBtn">Ẩn nét vẽ</button>
                            </div>
                        </div>

                        <div class="mayhen_palmistry_atlas_viewport" id="palmAtlasViewport">
                            <div class="mayhen_palmistry_atlas_stage" id="palmAtlasStage">
                                <img class="mayhen_palmistry_atlas_img" id="palmAtlasImg" alt="Ảnh bàn tay minh họa">
                                <svg class="mayhen_palmistry_atlas_svg" id="palmAtlasSvg" aria-label="Bản đồ các đường chỉ tay"></svg>
                            </div>
                        </div>

                        <div class="mayhen_palmistry_callout" id="palmAtlasCallout"></div>
                        <div class="mayhen_palmistry_legend" id="palmAtlasLegend"></div>
                    </div>

                    <div class="mayhen_palmistry_report_summary">
                        <div class="mayhen_palmistry_summary_badge">Bản Mẫu Minh Họa</div>
                        <h3 class="mayhen_palmistry_summary_heading">Bức Tranh Tổng Thể</h3>
                        <p class="mayhen_palmistry_summary_lead" id="palmReportSummary"></p>
                        <div class="mayhen_palmistry_summary_block">
                            <h3>Điểm nổi bật trên tay mẫu</h3>
                            <ul class="mayhen_palmistry_facts_list" id="palmFixedFactsList"></ul>
                        </div>
                        <div class="mayhen_palmistry_summary_block">
                            <h3>Gợi ý suy ngẫm hiện đại</h3>
                            <ul class="mayhen_palmistry_reflection_list" id="palmReflectionTopics"></ul>
                        </div>
                    </div>
                </div>

                <div class="mayhen_palmistry_report_body">
                    <aside class="mayhen_palmistry_toc">
                        <p class="mayhen_palmistry_toc_title">Mục lục bản mẫu</p>
                        <ul class="mayhen_palmistry_toc_list" id="palmReportToc"></ul>
                    </aside>
                    <div class="mayhen_palmistry_sections_col" id="palmReportChapters"></div>
                </div>
            </div>

            {{-- TAB 3: HISTORY --}}
            <div class="mayhen_palmistry_panel" data-palm-panel="history">
                <div class="mayhen_palmistry_history_grid" id="palmHistoryGrid"></div>
            </div>
        </div>
    </section>

    {{-- 3. RICH SERVER-RENDERED SEO EDITORIAL CONTENT --}}
    <article class="mayhen_palmistry_editorial">
        <div class="mayhen_palmistry_container">
            <section class="mayhen_palmistry_editorial_block">
                <p class="mayhen_palmistry_kicker">Tổng Quan Thuật Xem Chỉ Tay</p>
                <h2 class="mayhen_palmistry_h2">Xem chỉ tay online là gì và cách Mây Hẹn luận giải bàn tay của bạn</h2>
                <p>Xem chỉ tay là di sản văn hóa biểu tượng có lịch sử hàng nghìn năm tại cả phương Đông (Thủ Tướng Học, Tam Tài Văn) lẫn phương Tây (Chiromancy &amp; Chirognomy). Thay vì để người đọc tự đối chiếu rời rạc với những hình vẽ sơ sài hoặc nội dung suy diễn thiếu căn cứ, <strong>Mây Hẹn – Dấu Ấn Bàn Tay</strong> xây dựng quy trình đọc bàn tay rõ ràng, dễ hiểu qua 3 bước:</p>
                <div class="mayhen_palmistry_cards_3">
                    <div class="mayhen_palmistry_info_card">
                        <span class="mayhen_palmistry_card_tag">Bước 1 · Quan sát thực tế</span>
                        <h3>Đọc đúng nét trên tay thật</h3>
                        <p>Ghi nhận đúng những đường nếp gấp hiện rõ trên ảnh chụp của bạn, vẽ bản đồ bám sát nếp tay và nói rõ vùng nào chưa nhìn thấy trên ảnh.</p>
                    </div>
                    <div class="mayhen_palmistry_info_card">
                        <span class="mayhen_palmistry_card_tag">Bước 2 · Truyền thống Đông – Tây</span>
                        <h3>Đối chiếu thư tịch tin cậy</h3>
                        <p>Tổng hợp góc nhìn từ sách chỉ tay kinh điển phương Tây (Cheiro, Benham) và cổ thư Á Đông (Cổ Kim Đồ Thư, Ma Y Tướng Pháp) bằng ngôn từ giản dị.</p>
                    </div>
                    <div class="mayhen_palmistry_info_card">
                        <span class="mayhen_palmistry_card_tag">Bước 3 · Ứng dụng đời sống</span>
                        <h3>Gợi ý thiết thực &amp; tích cực</h3>
                        <p>Chuyển hóa biểu tượng cổ điển thành những gợi ý gần gũi về nhịp sống, cách tư duy, định hướng công việc và giao tiếp trong gia đình, tình yêu.</p>
                    </div>
                </div>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <p class="mayhen_palmistry_kicker">Hệ Thống Bốn Trục Cốt Lõi</p>
                <h2 class="mayhen_palmistry_h2">Bảng tra nhanh 4 đường chỉ tay chính &amp; thuật ngữ giải phẫu</h2>
                <div class="mayhen_palmistry_table_wrap">
                    <table class="mayhen_palmistry_table">
                        <thead>
                            <tr>
                                <th>Tên đường</th>
                                <th>Á Đông · Giải phẫu học</th>
                                <th>Vị trí trên lòng bàn tay</th>
                                <th>Chủ đề diễn giải &amp; giới hạn</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Đường Sinh Đạo</strong></td>
                                <td>Địa Văn · Thenar crease</td>
                                <td>Uốn cong quanh vùng gốc ngón cái (gò Kim Tinh) hướng về cổ tay</td>
                                <td>Nhịp sống, sức bền thói quen và sự thích nghi (tuyệt đối không đoán tuổi thọ hay bệnh lý)</td>
                            </tr>
                            <tr>
                                <td><strong>Đường Trí Đạo</strong></td>
                                <td>Nhân Văn · Proximal transverse</td>
                                <td>Chạy ngang vùng trung tâm lòng bàn tay giữa Tâm đạo và Sinh đạo</td>
                                <td>Phong cách tiếp cận vấn đề, cân bằng giữa thực tế và sáng tạo (không đo chỉ số IQ)</td>
                            </tr>
                            <tr>
                                <td><strong>Đường Tâm Đạo</strong></td>
                                <td>Thiên Văn · Distal transverse</td>
                                <td>Phần trên lòng bàn tay, ngay dưới gốc các ngón tay từ cạnh ngoài vào trong</td>
                                <td>Sắc thái cảm xúc, ngôn ngữ yêu thương và kỳ vọng gắn kết (không phán ngoại tình hay ly hôn)</td>
                            </tr>
                            <tr>
                                <td><strong>Đường Vận Mệnh</strong></td>
                                <td>Ngọc Trụ Văn · Vertical axis</td>
                                <td>Trục dọc giữa lòng bàn tay hướng lên gốc ngón giữa</td>
                                <td>Định hướng nghề nghiệp và mục tiêu dài hạn (nhiều người không có đường này rõ — hoàn toàn bình thường)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <div class="mayhen_palmistry_cards_2">
                    <div class="mayhen_palmistry_info_card">
                        <p class="mayhen_palmistry_kicker">Nam tả nữ hữu hay tay thuận?</p>
                        <h3>Xem chỉ tay nam và nữ nên chụp tay nào?</h3>
                        <p>Các trường phái có quy ước khác nhau về tay trái và tay phải. Cổ thư Á Đông thường nhắc tới "nam tả nữ hữu", trong khi nhiều nhà nghiên cứu hiện đại chú trọng phân biệt giữa <strong>tay không thuận</strong> (nền tảng ban đầu) và <strong>tay thuận</strong> (quá trình rèn luyện và hiện tại).</p>
                        <p>Mây Hẹn hỗ trợ phân tích ảnh của cả tay trái lẫn tay phải và tự động ghi nhận phía tay khi có đủ căn cứ hình ảnh thay vì đoán ngẫu nhiên.</p>
                    </div>
                    <div class="mayhen_palmistry_info_card">
                        <p class="mayhen_palmistry_kicker">Chữ M · Chữ X · Hôn Nhân</p>
                        <h3>Chỉ tay chữ M, chữ X và đường hôn nhân</h3>
                        <p>Cấu hình chữ M hay chữ X chỉ được ghi nhận khi các đường thành phần đều rõ nét và thỏa điều kiện hình học. Riêng đường hôn nhân nằm vòng sang cạnh ngoài bàn tay dưới gốc ngón út nên ảnh chụp thẳng chính diện thường không thể hiện trọn vẹn.</p>
                        <p>Mây Hẹn cam kết không đếm nếp da để phán số lần kết hôn hay gây lo lắng cho các cặp đôi chuẩn bị bước vào hôn nhân.</p>
                    </div>
                </div>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <p class="mayhen_palmistry_kicker">Thư Viện Chuyên Sâu</p>
                <h2 class="mayhen_palmistry_h2">Khám phá chi tiết từng đường chỉ tay &amp; cẩm nang chuẩn</h2>
                <div class="mayhen_palmistry_links_grid">
                    @foreach ($topics as $tSlug => $topicItem)
                        <a class="mayhen_palmistry_topic_card" href="{{ route('palmistry.topic', ['slug' => $tSlug]) }}">
                            <span class="mayhen_palmistry_topic_card_kicker">{{ $topicItem['kicker'] ?? 'Kiến thức chỉ tay' }}</span>
                            <strong class="mayhen_palmistry_topic_card_title">{{ $topicItem['h1'] }}</strong>
                            <p class="mayhen_palmistry_topic_card_desc">{{ \Illuminate\Support\Str::limit($topicItem['intro'] ?? '', 120) }}</p>
                            <span class="mayhen_palmistry_topic_card_cta">Đọc bài chuyên sâu →</span>
                        </a>
                    @endforeach
                </div>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <p class="mayhen_palmistry_kicker">Giải Đáp Thắc Mắc</p>
                <h2 class="mayhen_palmistry_h2">Câu hỏi thường gặp về Xem Chỉ Tay AI</h2>
                <div class="mayhen_palmistry_faq_list">
                    <details class="mayhen_palmistry_faq_item" open>
                        <summary>Có thể xem chỉ tay bằng ảnh chụp điện thoại không?</summary>
                        <p>Có. Ảnh chỉ cần chụp rõ một lòng bàn tay dưới ánh sáng đều, không dùng filter làm mịn da và có cạnh ngắn từ 720 pixel trở lên.</p>
                    </details>
                    <details class="mayhen_palmistry_faq_item">
                        <summary>Ảnh mờ hoặc không phải bàn tay có bị trừ lượt không?</summary>
                        <p>Không. Mọi ảnh bị từ chối ở bước kiểm định định dạng, chất lượng ảnh hoặc xác thực bàn tay đều được tự động hoàn lại lượt giữ chỗ.</p>
                    </details>
                    <details class="mayhen_palmistry_faq_item">
                        <summary>Chính sách lượt phân tích của gói Free, Premium, Plus và Pro như thế nào?</summary>
                        <p>Tài khoản Free mở miễn phí thư viện kiến thức và bản mẫu. Gói Premium có 1 lượt phân tích trong toàn kỳ gói. Gói Plus có 3 lượt/ngày (cách nhau 15 phút). Gói Pro có 10 lượt/ngày (cách nhau 5 phút) theo múi giờ Việt Nam.</p>
                    </details>
                    <details class="mayhen_palmistry_faq_item">
                        <summary>Dữ liệu ảnh bàn tay của tôi có bị công khai hay lưu vĩnh viễn không?</summary>
                        <p>Tuyệt đối không. Ảnh được xóa EXIF/GPS ngay lập tức, lưu trên phân vùng riêng tư không lập chỉ mục Google, tự động xóa khi hết hạn và bạn có thể xóa thủ công toàn bộ ảnh cùng hồ sơ bất kỳ lúc nào.</p>
                    </details>
                </div>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <p class="mayhen_palmistry_kicker">Minh Bạch Học Thuật</p>
                <h2 class="mayhen_palmistry_h2">Tài liệu &amp; thư tịch tham khảo</h2>
                <div class="mayhen_palmistry_table_wrap">
                    <table class="mayhen_palmistry_table">
                        <thead>
                            <tr>
                                <th>Tác phẩm &amp; Tác giả</th>
                                <th>Giấy phép</th>
                                <th>Lưu ý học thuật</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sources as $src)
                                <tr>
                                    <td><strong>{{ $src->title }}</strong> — {{ $src->author }} ({{ $src->edition }})</td>
                                    <td>{{ $src->license }}</td>
                                    <td>{{ $src->limitations }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </article>

    {{-- 4. FULL-SCREEN LOCKED RITUAL LOADING CHAMBER (Ultra-lightweight CSS 3D Astrolabe + Engraved Scanning Palm SVG) --}}
    <div class="mayhen_palmistry_ritual_overlay" id="palmFullRitualOverlay" role="dialog" aria-modal="true" aria-labelledby="palmRitualTitle" aria-hidden="true">
        <div class="mayhen_palmistry_ritual_stardust" aria-hidden="true"></div>
        <div class="mayhen_palmistry_ritual_inner">
            <div class="mayhen_palmistry_ritual_stage_wrap">
                <div class="mayhen_palmistry_astrolabe_ring mayhen_palmistry_astrolabe_ring--outer" aria-hidden="true"></div>
                <div class="mayhen_palmistry_astrolabe_ring mayhen_palmistry_astrolabe_ring--mid" aria-hidden="true"></div>
                <div class="mayhen_palmistry_astrolabe_ring mayhen_palmistry_astrolabe_ring--inner" aria-hidden="true"></div>
                <div class="mayhen_palmistry_ritual_emblem" aria-hidden="true">
                    <div class="mayhen_palmistry_ritual_beam"></div>
                    <svg class="mayhen_palmistry_ritual_svg" viewBox="0 0 280 340" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M96 312 C92 276 85 250 70 222 C54 195 45 170 46 150 C47 134 60 126 72 135 C82 143 90 162 96 176 L96 82 C96 68 112 67 114 80 L119 138 L128 52 C130 39 146 39 148 52 L151 134 L164 60 C167 48 182 50 181 63 L178 140 L198 86 C203 74 217 80 213 93 L199 160 C212 178 218 212 212 246 C206 278 195 296 190 312 Z" fill="rgba(27,75,57,0.45)" stroke="#E5CD96" stroke-width="2.2"/>
                        <path class="mayhen_palmistry_ritual_line" d="M98 148 Q126 184 123 252" stroke="#7AE0B2" stroke-width="3" stroke-linecap="round"/>
                        <path class="mayhen_palmistry_ritual_line" d="M98 148 Q144 157 192 178" stroke="#8BC4EA" stroke-width="3" stroke-linecap="round"/>
                        <path class="mayhen_palmistry_ritual_line" d="M198 134 Q155 131 116 118" stroke="#F08A9B" stroke-width="3" stroke-linecap="round"/>
                        <path class="mayhen_palmistry_ritual_line" d="M150 242 Q154 192 153 132" stroke="#E8C67A" stroke-width="2.6" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>

            <div class="mayhen_palmistry_ritual_copy">
                <p class="mayhen_palmistry_kicker mayhen_palmistry_kicker--gold">Mây Hẹn · Dấu Ấn Bàn Tay</p>
                <h2 class="mayhen_palmistry_ritual_title" id="palmRitualTitle">Đang Luận Giải Hồ Sơ Bàn Tay Của Bạn</h2>
                <p class="mayhen_palmistry_ritual_status" id="palmRitualStatus">Đang chuẩn hóa ảnh và xác định vùng lòng bàn tay...</p>

                <ol class="mayhen_palmistry_ritual_steps" id="palmRitualSteps">
                    <li class="is-active" data-step="0"><span>1</span> Làm sạch ảnh và kiểm tra độ rõ nét</li>
                    <li data-step="1"><span>2</span> Nhận diện bàn tay và các đường chỉ chính</li>
                    <li data-step="2"><span>3</span> Bám rãnh nếp tay thật để vẽ bản đồ chính xác</li>
                    <li data-step="3"><span>4</span> Viết bài luận giải chi tiết, dễ hiểu từng chương</li>
                    <li data-step="4"><span>5</span> Kiểm tra chất lượng nội dung và mở trang kết quả</li>
                </ol>

                <blockquote class="mayhen_palmistry_ritual_quote" id="palmRitualQuote">
                    “Lòng bàn tay không định đoạt sẵn số phận — đó là tấm gương phản chiếu nhịp sống, thói quen và cách bạn chọn bước đi mỗi ngày.”
                </blockquote>

                <p class="mayhen_palmistry_ritual_lock_note">
                    Vui lòng giữ nguyên màn hình trong khoảng 45–75 giây. Hệ thống sẽ tự động chuyển sang trang kết quả chi tiết ngay khi hoàn tất.
                </p>
            </div>
        </div>
    </div>

    <script type="application/json" id="mayhenPalmistryDemoJson">{!! json_encode($demoPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('assets/client/js/pages/palmistry.js') }}?v={{ file_exists(public_path('assets/client/js/pages/palmistry.js')) ? filemtime(public_path('assets/client/js/pages/palmistry.js')) : 1 }}"></script>
@endpush

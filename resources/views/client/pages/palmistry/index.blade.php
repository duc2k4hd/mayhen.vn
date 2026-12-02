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
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Có. Ảnh cần đủ sáng, đủ nét và thể hiện rõ lòng bàn tay.'],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Xem chỉ tay có miễn phí không?',
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Kiến thức và bản demo 2D, 3D được xem miễn phí. Phân tích ảnh cá nhân áp dụng theo quyền sử dụng của các gói Premium, Plus và Pro.'],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Tại sao tôi gửi lại ảnh cũ và nhận được kết quả giống trước?',
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Mây Hẹn lưu báo cáo đã hoàn thành theo dấu vân tay ảnh để bảo đảm tính nhất quán và không trừ thêm lượt khi mở lại kết quả cũ.'],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Mô hình 3D có phải bàn tay thật của tôi không?',
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Đó là mô hình 3D mô phỏng từ dữ liệu hình học của một bức ảnh đơn lẻ, không phải bản quét 3D hoàn chỉnh của bàn tay thật.'],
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
    data-entitlement-url="{{ route('api.palmistry.entitlement') }}"
    data-store-url="{{ route('api.palmistry.store') }}"
    data-history-url="{{ route('api.palmistry.history') }}"
    data-module3d-url="{{ asset('assets/client/js/pages/palmistry-3d.js') }}?v={{ file_exists(public_path('assets/client/js/pages/palmistry-3d.js')) ? filemtime(public_path('assets/client/js/pages/palmistry-3d.js')) : 1 }}"
>
    {{-- 1 & 2. H1 + Mô tả ngắn + Hero Fine Art --}}
    <section class="mayhen_palmistry_hero">
        <div class="mayhen_palmistry_container">
            <nav class="mayhen_palmistry_breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <span>Dấu Ấn Bàn Tay — Xem Chỉ Tay Online</span>
            </nav>

            <div class="mayhen_palmistry_hero_grid">
                <div>
                    <p class="mayhen_palmistry_kicker">Mây Hẹn – The Art of Palmistry · Dấu Ấn Bàn Tay</p>
                    <h1 class="mayhen_palmistry_h1">Xem Chỉ Tay Online &amp; Bói Chỉ Tay Qua Ảnh Bằng AI Miễn Phí</h1>
                    <p class="mayhen_palmistry_lead">
                        Khám phá những đường nét mang dấu ấn riêng trên lòng bàn tay với bản đồ tương tác 2D, mô hình 3D mô phỏng và báo cáo AI có căn cứ từng đường.
                        Kiến thức và bản demo mở miễn phí; phân tích ảnh cá nhân áp dụng theo quyền gói Premium, Plus và Pro.
                    </p>

                    <div class="mayhen_palmistry_hero_actions">
                        <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--primary" id="palmHeroCameraBtn">
                            Chụp ảnh bàn tay
                        </button>
                        <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--secondary" id="palmHeroUploadBtn">
                            Tải ảnh lên
                        </button>
                        <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--ghost" id="palmHeroDemoBtn">
                            Xem bản demo 2D &amp; 3D
                        </button>
                    </div>

                    <div class="mayhen_palmistry_entitlement_bar" id="palmEntitlementBar" aria-live="polite">
                        <span class="mayhen_palmistry_plan_badge">Đang kiểm tra quyền gói...</span>
                        <span>Bạn có thể xem kiến thức và bản demo miễn phí. Phân tích ảnh cá nhân dành cho các gói đủ điều kiện.</span>
                    </div>
                </div>

                <aside class="mayhen_palmistry_hero_sculpture" aria-label="Minh họa cấu trúc bốn đường chỉ tay">
                    <svg class="mayhen_palmistry_hero_svg" viewBox="0 0 260 320" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Bản đồ giải phẫu 4 đường chỉ tay chính">
                        <path d="M90 295 C86 260 80 238 66 212 C52 188 44 166 44 148 C44 134 55 126 66 134 C75 142 82 158 88 170 L88 80 C88 68 102 67 104 79 L109 132 L117 54 C119 42 133 42 135 54 L138 128 L150 62 C153 50 166 52 166 64 L163 135 L181 84 C185 73 198 78 195 90 L182 152 C194 168 200 198 195 230 C190 260 180 278 175 295 Z" fill="#FAF5EB" stroke="#CFA860" stroke-width="2"/>
                        <path d="M90 140 Q116 172 114 238" stroke="#1E4D3B" stroke-width="3" stroke-linecap="round"/>
                        <path d="M90 140 Q132 148 176 168" stroke="#2E5A78" stroke-width="3" stroke-linecap="round"/>
                        <path d="M182 126 Q142 124 106 112" stroke="#85182A" stroke-width="3" stroke-linecap="round"/>
                        <path d="M138 225 Q142 178 141 124" stroke="#B68934" stroke-width="2.5" stroke-dasharray="5 4" stroke-linecap="round"/>
                    </svg>
                    <p class="mayhen_palmistry_hero_caption">Khám phá những đường nét mang dấu ấn riêng — Sinh đạo · Trí đạo · Tâm đạo · Vận mệnh</p>
                </aside>
            </div>
        </div>
    </section>

    {{-- 3. Công cụ Xem Chỉ Tay (Upload / Camera / Bản đồ 2D-3D & Báo cáo / Lịch sử) --}}
    <section class="mayhen_palmistry_workspace" id="palmWorkspace">
        <div class="mayhen_palmistry_container">
            <div class="mayhen_palmistry_tabs" role="tablist">
                <button type="button" class="mayhen_palmistry_tab is-active" data-palm-tab="analyze" role="tab">Phân tích ảnh bàn tay</button>
                <button type="button" class="mayhen_palmistry_tab" data-palm-tab="report" role="tab">Bản đồ 2D, 3D &amp; Báo cáo (Demo / Kết quả)</button>
                <button type="button" class="mayhen_palmistry_tab" data-palm-tab="history" role="tab">Lịch sử phân tích</button>
            </div>

            {{-- TAB 1: UPLOAD & CAMERA --}}
            <div class="mayhen_palmistry_panel is-active" data-palm-panel="analyze">
                <div class="mayhen_palmistry_upload_grid">
                    <div class="mayhen_palmistry_upload_guide">
                        <h2>Chuẩn bị ảnh lòng bàn tay đạt chuẩn</h2>
                        <ul class="mayhen_palmistry_checklist">
                            <li>Mở lòng bàn tay hướng thẳng về camera, các ngón duỗi tự nhiên và nằm gọn trong khung.</li>
                            <li>Sử dụng ánh sáng đều, tránh đèn flash trực tiếp làm cháy sáng các nếp chỉ mảnh.</li>
                            <li>Chỉ chụp một bàn tay mỗi ảnh, không dùng bộ lọc làm mịn da, không kèm khuôn mặt.</li>
                            <li>Định dạng JPEG, PNG hoặc WebP tĩnh, dung lượng tối đa 10 MB, cạnh ngắn từ 720px trở lên.</li>
                        </ul>
                        <div class="mayhen_palmistry_privacy_note">
                            <strong>Minh bạch dữ liệu cá nhân (Luật 91/2025/QH15):</strong> Ảnh tải lên được tách metadata EXIF/GPS, lưu trên vùng lưu trữ riêng tư (không công khai) và gửi tới dịch vụ AI đã kiểm định để trích xuất đường nét. Bạn có thể xóa toàn bộ báo cáo và ảnh bất cứ lúc nào trong mục Lịch sử.
                        </div>
                    </div>

                    <div class="mayhen_palmistry_upload_box">
                        <div class="mayhen_palmistry_dropzone" id="palmDropzone" role="button" tabindex="0">
                            <p class="mayhen_palmistry_dropzone_title">Chọn hoặc kéo thả 1 ảnh lòng bàn tay vào đây</p>
                            <p class="mayhen_palmistry_dropzone_sub">Chỉ nhận 1 ảnh tĩnh (JPEG / PNG / WebP · tối đa 10 MB)</p>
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
                                <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--primary" id="palmAnalyzeSubmitBtn" disabled>
                                    Bắt đầu phân tích
                                </button>
                                <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--ghost" id="palmClearFileBtn">
                                    Chọn ảnh khác
                                </button>
                            </div>
                        </div>

                        <div class="mayhen_palmistry_alert" id="palmErrorAlert" role="alert"></div>

                        {{-- The Palm Engraving Ritual (Status-synced waiting state, no fake progress %) --}}
                        <div class="mayhen_palmistry_ritual" id="palmRitualBox" aria-live="polite">
                            <div class="mayhen_palmistry_ritual_frame">
                                <div class="mayhen_palmistry_ritual_scanline" aria-hidden="true"></div>
                                <svg width="110" height="140" viewBox="0 0 260 320" fill="none" aria-hidden="true">
                                    <path d="M90 295 C86 260 80 238 66 212 C52 188 44 166 44 148 C44 134 55 126 66 134 C75 142 82 158 88 170 L88 80 C88 68 102 67 104 79 L109 132 L117 54 C119 42 133 42 135 54 L138 128 L150 62 C153 50 166 52 166 64 L163 135 L181 84 C185 73 198 78 195 90 L182 152 C194 168 200 198 195 230 C190 260 180 278 175 295 Z" stroke="#CFA860" stroke-width="3"/>
                                </svg>
                            </div>
                            <p class="mayhen_palmistry_ritual_status" id="palmRitualStatus">Đang kiểm tra ảnh...</p>
                            <p class="mayhen_palmistry_ritual_note">Đường nét minh họa chỉ là trạng thái chờ. Bạn có thể xem lại báo cáo trong mục Lịch sử ngay cả khi đóng trang.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 2: INTERACTIVE 2D ATLAS + 3D SCULPTURE + REPORT --}}
            <div class="mayhen_palmistry_panel" data-palm-panel="report">
                <div class="mayhen_palmistry_report_header">
                    <div>
                        <h2 class="mayhen_palmistry_report_title" id="palmReportTitle">Sổ Dấu Ấn Bàn Tay (Bản Mẫu Minh Họa)</h2>
                        <div class="mayhen_palmistry_report_meta" id="palmReportMeta"></div>
                    </div>
                    <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--secondary mayhen_palmistry_export_btn" id="palmExportBtn">
                        Xuất báo cáo (JSON)
                    </button>
                </div>

                <div class="mayhen_palmistry_viewer_grid">
                    <div class="mayhen_palmistry_atlas_card">
                        <div class="mayhen_palmistry_toolbar">
                            <div class="mayhen_palmistry_mode_switch" role="group" aria-label="Chuyển chế độ 2D hoặc 3D">
                                <button type="button" class="mayhen_palmistry_mode_btn is-active" id="palmMode2DBtn">Bản đồ 2D</button>
                                <button type="button" class="mayhen_palmistry_mode_btn" id="palmMode3DBtn">Tượng 3D</button>
                            </div>
                            <div class="mayhen_palmistry_mini_controls">
                                <button type="button" class="mayhen_palmistry_mini_btn" id="palmZoomInBtn" aria-label="Phóng to">+</button>
                                <button type="button" class="mayhen_palmistry_mini_btn" id="palmZoomOutBtn" aria-label="Thu nhỏ">−</button>
                                <button type="button" class="mayhen_palmistry_mini_btn" id="palmResetViewBtn">Đặt lại</button>
                                <button type="button" class="mayhen_palmistry_mini_btn" id="palmCompareOverlayBtn">Ẩn nét vẽ</button>
                            </div>
                        </div>

                        <div class="mayhen_palmistry_atlas_viewport" id="palmAtlasViewport">
                            <div class="mayhen_palmistry_atlas_stage" id="palmAtlasStage">
                                <img class="mayhen_palmistry_atlas_img" id="palmAtlasImg" alt="Ảnh bàn tay đã chuẩn hóa">
                                <svg class="mayhen_palmistry_atlas_svg" id="palmAtlasSvg" aria-label="Lớp đường chỉ tay tương tác 2D"></svg>
                            </div>
                        </div>

                        <div class="mayhen_palmistry_3d_viewport" id="palm3DViewport">
                            <canvas class="mayhen_palmistry_3d_canvas" id="palm3DCanvas" aria-label="Mô hình bàn tay 3D mô phỏng"></canvas>
                        </div>

                        <div class="mayhen_palmistry_3d_bar" id="palm3DBar">
                            <div class="mayhen_palmistry_mini_controls">
                                <button type="button" class="mayhen_palmistry_mini_btn is-active" data-palm-material="ivory">Ngà (Ivory)</button>
                                <button type="button" class="mayhen_palmistry_mini_btn" data-palm-material="jade">Ngọc (Jade)</button>
                                <button type="button" class="mayhen_palmistry_mini_btn" data-palm-material="natural">Tự nhiên</button>
                            </div>
                            <div class="mayhen_palmistry_mini_controls">
                                <button type="button" class="mayhen_palmistry_mini_btn" id="palm3DFaceBtn">Mặt lòng tay</button>
                                <button type="button" class="mayhen_palmistry_mini_btn" id="palm3DResetBtn">Xoay lại</button>
                            </div>
                        </div>
                        <p class="mayhen_palmistry_3d_disclaimer" id="palm3DDisclaimer"></p>

                        <div class="mayhen_palmistry_callout" id="palmAtlasCallout"></div>
                        <div class="mayhen_palmistry_legend" id="palmAtlasLegend"></div>
                    </div>

                    <div class="mayhen_palmistry_report_summary">
                        <h3>Tóm tắt Dấu Ấn &amp; Dữ liệu cố định</h3>
                        <p id="palmReportSummary"></p>
                        <ul class="mayhen_palmistry_facts_list" id="palmFixedFactsList"></ul>
                        <h3 class="mayhen_palmistry_summary_subhead">Gợi ý chiêm nghiệm hiện đại</h3>
                        <ul class="mayhen_palmistry_facts_list" id="palmReflectionTopics"></ul>
                    </div>
                </div>

                <div class="mayhen_palmistry_report_body">
                    <aside class="mayhen_palmistry_toc">
                        <p class="mayhen_palmistry_toc_title">Mục lục báo cáo</p>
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

    {{-- 4–17. Server-Rendered Structured SEO Content --}}
    <article class="mayhen_palmistry_editorial">
        <div class="mayhen_palmistry_container">
            <section class="mayhen_palmistry_editorial_block">
                <h2 class="mayhen_palmistry_h2">Xem chỉ tay online là gì?</h2>
                <p>Xem chỉ tay là một phương pháp truyền thống tìm hiểu ý nghĩa biểu trưng của các đường nét và hình dáng bàn tay. Những đường được nhắc đến nhiều nhất là đường sinh đạo, trí đạo, tâm đạo và vận mệnh.</p>
                <p>Với công cụ online của Mây Hẹn, bạn có thể quan sát vị trí các đường trên bản đồ tương tác 2D và tượng mô phỏng 3D thay vì phải tự tìm kiếm và so sánh nhiều hình minh họa rời rạc. Đối với ảnh cá nhân, hệ thống chỉ ghi nhận những đặc điểm thực sự quan sát được và luôn nêu rõ các vùng chưa đủ dữ liệu.</p>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <h2 class="mayhen_palmistry_h2">Cách xem chỉ tay qua ảnh bằng AI tại Mây Hẹn</h2>
                <p>Mỗi ảnh gửi lên đều đi qua quy trình kiểm duyệt kỹ thuật chặt chẽ trước khi xuất báo cáo: xác thực định dạng an toàn và xóa metadata EXIF/GPS, kiểm tra độ mờ và ánh sáng trên vùng lòng bàn tay, đối chiếu bằng mô hình AI Vision chuyên biệt, khóa dữ liệu chuẩn hóa (Canonical Palm Data), áp dụng bảng quy tắc truyền thống có nguồn và kiểm duyệt nội dung đầu ra.</p>
                <p>Nếu bạn gửi lại đúng bức ảnh cũ đã hoàn thành báo cáo, hệ thống tự động mở lại bản lưu bất biến mà không gọi lại AI và không trừ thêm lượt sử dụng.</p>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <h2 class="mayhen_palmistry_h2">Bảng tra nhanh các đường chỉ tay chính</h2>
                <div class="mayhen_palmistry_table_wrap">
                    <table class="mayhen_palmistry_table">
                        <thead>
                            <tr>
                                <th>Tên đường</th>
                                <th>Thuật ngữ Á Đông / Giải phẫu</th>
                                <th>Vị trí trên lòng bàn tay</th>
                                <th>Chủ đề diễn giải truyền thống</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Đường Sinh Đạo</strong></td>
                                <td>Địa Văn · Thenar crease</td>
                                <td>Uốn cong quanh vùng gốc ngón cái hướng về cổ tay</td>
                                <td>Nhịp sống, sức bền thói quen, sự thích nghi (không dùng đoán tuổi thọ)</td>
                            </tr>
                            <tr>
                                <td><strong>Đường Trí Đạo</strong></td>
                                <td>Nhân Văn · Proximal transverse</td>
                                <td>Chạy ngang vùng trung tâm lòng bàn tay</td>
                                <td>Cách tiếp cận vấn đề, cân bằng giữa thực tế và sáng tạo (không đo IQ)</td>
                            </tr>
                            <tr>
                                <td><strong>Đường Tâm Đạo</strong></td>
                                <td>Thiên Văn · Distal transverse</td>
                                <td>Phần trên lòng bàn tay, ngay dưới gốc các ngón tay</td>
                                <td>Sắc thái cảm xúc, kỳ vọng và giao tiếp trong tình cảm</td>
                            </tr>
                            <tr>
                                <td><strong>Đường Vận Mệnh</strong></td>
                                <td>Ngọc Trụ Văn · Vertical axis</td>
                                <td>Trục dọc giữa lòng bàn tay hướng lên ngón giữa</td>
                                <td>Định hướng nghề nghiệp và mục tiêu dài hạn (không phải ai cũng có rõ)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <h2 class="mayhen_palmistry_h2">Xem chỉ tay nam và nữ nên xem tay nào?</h2>
                <p>Các trường phái xem chỉ tay có những quy ước khác nhau về tay trái, tay phải và tay thuận. Một số quan niệm dân gian phân biệt theo giới tính ("nam tả nữ hữu"), trong khi nhiều trường phái hiện đại quan tâm nhiều hơn tới tay thuận (thể hiện quá trình rèn luyện hiện tại) và tay không thuận (nền tảng ban đầu).</p>
                <p>Mây Hẹn cho phép phân tích ảnh của một trong hai bàn tay và ghi nhận phía tay khi có đủ căn cứ hình ảnh. Nếu góc chụp chưa đủ để phân biệt chắc chắn, hệ thống sẽ ghi rõ trạng thái chưa xác định thay vì đoán ngẫu nhiên.</p>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <h2 class="mayhen_palmistry_h2">Chỉ tay chữ M, chữ X và đường hôn nhân tình duyên</h2>
                <p>Chỉ tay chữ M hay chữ X chỉ được ghi nhận khi các đường thành phần đều rõ nét và thỏa mãn cấu trúc hình học, không gán tự động chỉ vì ảnh có nhiều nếp da. Riêng đường hôn nhân nằm ở cạnh bàn tay dưới gốc ngón út, nên một bức ảnh chụp thẳng chính diện có thể không thể hiện trọn vẹn vùng này.</p>
                <p>Mây Hẹn tuyệt đối không dự đoán số lần kết hôn, nguy cơ chia tay hay thời điểm ly hôn. Phần chiêm nghiệm tình duyên tập trung vào những chủ đề thực tế giúp bạn và người thương thấu hiểu nhau hơn.</p>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <h2 class="mayhen_palmistry_h2">Tính chính xác, giới hạn &amp; Bảo mật dữ liệu bàn tay</h2>
                <p>Thuật xem chỉ tay là di sản văn hóa biểu tượng, không phải khoa học dự đoán tương lai, tuổi thọ hay chẩn đoán sức khỏe. Mô hình 3D trong báo cáo là mô phỏng từ dữ liệu hình học của một bức ảnh 2D duy nhất, không phải bản quét 3D vật lý.</p>
                <p>Toàn bộ ảnh cá nhân được xóa EXIF/GPS, lưu trữ riêng tư (không index công cụ tìm kiếm, không công khai URL), có thời hạn lưu trữ rõ ràng và cho phép người dùng tự xóa hoàn toàn ảnh cùng báo cáo bất cứ lúc nào.</p>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <h2 class="mayhen_palmistry_h2">Câu hỏi thường gặp</h2>
                <div class="mayhen_palmistry_faq_list">
                    <details class="mayhen_palmistry_faq_item">
                        <summary>Có thể xem chỉ tay bằng ảnh chụp điện thoại không?</summary>
                        <p>Có. Ảnh chỉ cần chụp rõ lòng bàn tay, đủ sáng đều và có cạnh ngắn từ 720 pixel trở lên.</p>
                    </details>
                    <details class="mayhen_palmistry_faq_item">
                        <summary>Mỗi lần được tải lên bao nhiêu ảnh?</summary>
                        <p>Mỗi lượt phân tích chỉ tiếp nhận đúng một ảnh tĩnh (JPEG, PNG hoặc WebP). Hệ thống không hỗ trợ nhiều ảnh, video hay đường dẫn ảnh từ bên ngoài.</p>
                    </details>
                    <details class="mayhen_palmistry_faq_item">
                        <summary>Ảnh mờ hoặc không phải bàn tay có bị trừ lượt không?</summary>
                        <p>Không. Ảnh bị từ chối ở bước kiểm tra định dạng, chất lượng ảnh hoặc kiểm duyệt ảnh bàn tay sẽ được hoàn lại lượt giữ chỗ theo chính sách hệ thống.</p>
                    </details>
                    <details class="mayhen_palmistry_faq_item">
                        <summary>Chính sách lượt phân tích của các gói Free, Premium, Plus và Pro ra sao?</summary>
                        <p>Tài khoản Free xem miễn phí thư viện kiến thức và bản demo 2D/3D. Gói Premium có 1 lượt phân tích trong toàn kỳ gói. Gói Plus có 3 lượt/ngày (cách nhau 15 phút). Gói Pro có 10 lượt/ngày (cách nhau 5 phút) theo múi giờ Việt Nam.</p>
                    </details>
                </div>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <h2 class="mayhen_palmistry_h2">Nguồn tham khảo đã kiểm duyệt (Source Registry)</h2>
                <div class="mayhen_palmistry_table_wrap">
                    <table class="mayhen_palmistry_table">
                        <thead>
                            <tr>
                                <th>Mã nguồn</th>
                                <th>Tác phẩm &amp; Tác giả</th>
                                <th>Giấy phép</th>
                                <th>Giới hạn học thuật</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sources as $src)
                                <tr>
                                    <td><code>{{ $src->source_key }}</code></td>
                                    <td><strong>{{ $src->title }}</strong> — {{ $src->author }} ({{ $src->edition }})</td>
                                    <td>{{ $src->license }}</td>
                                    <td>{{ $src->limitations }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="mayhen_palmistry_editorial_block">
                <h2 class="mayhen_palmistry_h2">Khám phá sâu từng đường chỉ tay &amp; hướng dẫn</h2>
                <div class="mayhen_palmistry_links_grid">
                    @foreach ($topics as $tSlug => $topicItem)
                        <a class="mayhen_palmistry_topic_link" href="{{ route('palmistry.topic', ['slug' => $tSlug]) }}">
                            {{ $topicItem['h1'] }} →
                        </a>
                    @endforeach
                </div>
            </section>
        </div>
    </article>

    <script type="application/json" id="mayhenPalmistryDemoJson">{!! json_encode($demoPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('assets/client/js/pages/palmistry.js') }}?v={{ file_exists(public_path('assets/client/js/pages/palmistry.js')) ? filemtime(public_path('assets/client/js/pages/palmistry.js')) : 1 }}"></script>
@endpush

@extends('client.layouts.master')

@php
    $canonicalUrl = route('wedding.tutorial');
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tổ Chức Đám Cưới', 'item' => route('wedding.planner.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => 'Hướng Dẫn Lập Kế Hoạch Cưới 3D', 'item' => $canonicalUrl],
                ],
            ],
            [
                '@type' => 'HowTo',
                'name' => 'Hướng dẫn lập kế hoạch đám cưới 3D trực tuyến cho Cô Dâu & Chú Rể từ A đến Z',
                'description' => 'Quy trình 6 bước chuẩn bị đám cưới Việt Nam: ghép đôi tài khoản cô dâu chú rể, checklist 3 miền tự tính hạn, phân chia ngân sách hai họ, dựng sảnh tiệc 3D tự xếp bàn, kịch bản 3 buổi và sổ tiền mừng.',
                'step' => [
                    ['@type' => 'HowToStep', 'position' => 1, 'name' => 'Bước 1: Chốt khung ngày Âm/Dương & Khởi tạo Hồ sơ', 'text' => 'Chọn ngày cưới theo Lịch Vạn Niên, chọn phong tục Bắc/Trung/Nam và khởi tạo không gian kế hoạch cưới trực tuyến.'],
                    ['@type' => 'HowToStep', 'position' => 2, 'name' => 'Bước 2: Ghép đôi tài khoản Cô Dâu ♥ Chú Rể cùng chỉnh sửa', 'text' => 'Gửi link ghép đôi qua Zalo để hai vợ chồng dùng chung một bảng tiến độ, một nguồn ngân sách và sơ đồ sảnh 3D trên mọi thiết bị.'],
                    ['@type' => 'HowToStep', 'position' => 3, 'name' => 'Bước 3: Theo dõi Checklist 35+ đầu việc tự tính hạn', 'text' => 'Làm theo 6 giai đoạn từ Dạm ngõ, Ăn hỏi, Nhà hàng, Váy cưới đến Lễ lại mặt; lưu file .ICS vào lịch điện thoại để không trễ việc.'],
                    ['@type' => 'HowToStep', 'position' => 4, 'name' => 'Bước 4: Phân định Ngân sách Nhà Trai – Nhà Gái – Cặp Đôi', 'text' => 'Ghi rõ dự trù, hợp đồng chốt và tiền đặt cọc bằng số nguyên VND chống tính trùng tiền cọc.'],
                    ['@type' => 'HowToStep', 'position' => 5, 'name' => 'Bước 5: Đồng bộ khách RSVP từ Thiệp Cưới & Tự xếp bàn trên Sảnh 3D', 'text' => 'Kéo khách xác nhận tham dự từ Thiệp Cưới Online Mây Hẹn, bấm Mây Tự Xếp Bàn theo hai cánh Nhà Trai/Nhà Gái, xoay kiểm tra 3D và xuất ảnh gửi nhà hàng.'],
                    ['@type' => 'HowToStep', 'position' => 6, 'name' => 'Bước 6: Gửi Link Điều Phối 3 Buổi cho Ekip & Đối soát Sổ Tiền Mừng', 'text' => 'Phân công 7 đầu mối ngày cưới, chia sẻ link Run-sheet cho MC/lễ tân (ẩn ngân sách) và ghi sổ tiền mừng/vàng cưới riêng tư sau tiệc.'],
                ],
            ],
        ],
    ];
@endphp

@section('title', 'Hướng Dẫn Lập Kế Hoạch Đám Cưới 3D Từ A–Z Cho Cô Dâu & Chú Rể')
@section('meta_description', 'Cẩm nang thực hành từng bước lập kế hoạch đám cưới trực tuyến trên Mây Hẹn: ghép đôi tài khoản cô dâu chú rể, checklist 3 miền, ngân sách hai họ, sơ đồ sảnh tiệc 3D tự xếp bàn và sổ tiền mừng riêng tư.')
@section('canonical', $canonicalUrl)

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/wedding-journey.css') }}">
@endpush

@push('structured_data')
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="mayhen_wedding_planner_page"
     data-wedding-page="tutorial"
     data-demo-floorplan="{{ json_encode($demoFloorplan, JSON_UNESCAPED_UNICODE) }}">
    <div class="mayhen_wedding_planner_container">
        <nav class="mayhen_wedding_seo_breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span>/</span>
            <a href="{{ route('wedding.planner.index') }}">Tổ Chức Đám Cưới</a>
            <span>/</span>
            <span>Hướng Dẫn Lập Kế Hoạch 3D</span>
        </nav>

        <header class="mayhen_wedding_planner_hero">
            <span class="mayhen_wedding_planner_eyebrow">Cẩm Nang Thực Hành Chuẩn Cưới Việt Nam · Dễ Dùng Trên Mọi Thiết Bị</span>
            <h1 class="mayhen_wedding_planner_h1">Hướng Dẫn Cùng Người Thương Lập Kế Hoạch Cưới &amp; Dựng Sảnh Tiệc 3D Từ A–Z</h1>
            <p class="mayhen_wedding_planner_lead">
                Tạm biệt cảnh khách mời nằm một file Excel, tiền đặt cọc trôi trong tin nhắn Zalo và ngày giờ ăn hỏi ghi rời rạc trên giấy.
                Chỉ với 6 bước dưới đây, hai bạn và gia đình hai bên sẽ kiểm soát trọn vẹn toàn bộ hôn lễ nhẹ nhàng, chỉn chu.
            </p>
            <nav class="mayhen_wedding_planner_subnav">
                <a href="{{ route('wedding.planner.index') }}" class="mayhen_wedding_planner_pill">← Mở Trang Lập Kế Hoạch</a>
                <a href="{{ route('wedding.tutorial') }}" class="mayhen_wedding_planner_pill is-active">Hướng Dẫn 6 Bước</a>
                <a href="{{ route('wedding.ceremonies') }}" class="mayhen_wedding_planner_pill">Nghi Lễ 3 Miền</a>
                <a href="{{ route('wedding.dates.index') }}" class="mayhen_wedding_planner_pill">Xem Ngày Cưới Âm Lịch</a>
                @auth
                    <a href="{{ route('wedding.workspace.index') }}" class="mayhen_wedding_planner_pill mayhen_wedding_planner_pill--crimson">Vào Workspace Của Tôi →</a>
                @else
                    <a href="{{ route('login', ['redirect' => route('wedding.planner.index')]) }}" class="mayhen_wedding_planner_pill mayhen_wedding_planner_pill--crimson">Bắt Đầu Miễn Phí →</a>
                @endauth
            </nav>
        </header>

        {{-- 6 STEP CARDS --}}
        <section class="mayhen_wedding_tutorial_steps">
            <article class="mayhen_wedding_tutorial_card">
                <span class="mayhen_wedding_tutorial_num">Bước 01</span>
                <h2>Chốt Khung Hôn Lễ (6–12 Tháng Trước Ngày Cưới)</h2>
                <p>Nhập tên Cô dâu – Chú rể, ngày cưới dự kiến (hệ thống tự động đối chiếu sang <strong>Âm lịch Việt Nam, ngày Hoàng Đạo &amp; Can Chi</strong>), chọn phong tục <strong>Miền Bắc / Miền Trung / Miền Nam</strong>, ngân sách tổng và số lượng khách mời dự kiến của từng bên.</p>
                <ul class="mayhen_wedding_clean_list">
                    <li>Chưa chốt được ngày? Mở ngay <a href="{{ route('wedding.dates.index') }}">Công cụ Xem Ngày Cưới</a> để so sánh song song 3–5 ngày cuối tuần thuận lợi.</li>
                    <li>Hệ thống lập tức dựng sẵn khung công việc, phân bổ ngân sách 8 nhóm và mặt bằng sảnh 3D tương ứng quy mô khách.</li>
                </ul>
            </article>

            <article class="mayhen_wedding_tutorial_card">
                <span class="mayhen_wedding_tutorial_num">Bước 02</span>
                <h2>Ghép Đôi Tài Khoản Cô Dâu ♥ Chú Rể Cùng Lập Kế Hoạch Online</h2>
                <p>Trong Workspace, bấm nút <strong>"♥ Mời Người Thương &amp; Chia Sẻ 3D"</strong> và gửi đường link ghép đôi qua Zalo cho nửa kia.</p>
                <ul class="mayhen_wedding_clean_list">
                    <li>Hai vợ chồng dùng chung <strong>cùng một hồ sơ sống động</strong> trên cả điện thoại lẫn máy tính — ai tick xong việc gì hay cập nhật tiền cọc, bên kia nhận thông báo đồng bộ ngay.</li>
                    <li>Khi cần gửi cho Bố mẹ, MC, Phù dâu hoặc Nhà hàng: dùng <strong>Link Điều Phối Ngày Cưới</strong> (xem được lịch trình &amp; tra bàn 3D nhưng <strong>ẩn 100% Ngân sách &amp; Sổ tiền mừng</strong>).</li>
                </ul>
            </article>

            <article class="mayhen_wedding_tutorial_card">
                <span class="mayhen_wedding_tutorial_num">Bước 03</span>
                <h2>Quản Trị Checklist 35+ Đầu Việc Tự Tính Hạn &amp; Nhắc Lịch Điện Thoại</h2>
                <p>Không còn sợ quên những việc nhỏ nhưng tối quan trọng như đăng ký kết hôn trực tuyến, thử giày cưới, chuẩn bị phong bì lì xì trao duyên bê tráp hay lễ lại mặt.</p>
                <ul class="mayhen_wedding_clean_list">
                    <li>Thời hạn từng việc tự động co giãn ngược từ ngày cưới chính thức; việc trễ hạn nổi huy hiệu <strong>Quá hạn màu đỏ</strong> để ưu tiên xử lý.</li>
                    <li>Bấm <strong>"Lưu Lịch Điện Thoại (.ICS)"</strong> để đưa toàn bộ mốc chuẩn bị cưới vào Lịch iPhone hoặc Google Calendar có chuông nhắc trước 1 ngày.</li>
                </ul>
            </article>

            <article class="mayhen_wedding_tutorial_card">
                <span class="mayhen_wedding_tutorial_num">Bước 04</span>
                <h2>Phân Quyền Ngân Sách Hai Họ &amp; Chống Tính Trùng Tiền Cọc</h2>
                <p>Rõ ràng tài chính ngay từ đầu giúp hai bên gia đình thoải mái, vui vẻ suốt hành trình chuẩn bị.</p>
                <ul class="mayhen_wedding_clean_list">
                    <li>Gắn nhãn rạch ròi từng khoản thuộc <strong>Hai vợ chồng</strong>, <strong>Nhà Trai</strong> hay <strong>Nhà Gái</strong>.</li>
                    <li>Toán học số nguyên VND chuẩn kế toán: tách bạch <em>Dự trù → Hợp đồng đã chốt → Đã thanh toán (gồm cọc) → Còn phải trả</em>, tuyệt đối không bao giờ cộng đúp tiền cọc.</li>
                </ul>
            </article>

            <article class="mayhen_wedding_tutorial_card">
                <span class="mayhen_wedding_tutorial_num">Bước 05</span>
                <h2>Đồng Bộ Khách Từ Thiệp Cưới Online &amp; Tự Xếp Bàn Trên Sảnh 3D</h2>
                <p>Điểm vượt trội chỉ có tại Mây Hẹn: bạn không phải gõ lại danh sách khách mời từ đầu!</p>
                <ul class="mayhen_wedding_clean_list">
                    <li>Bấm <strong>"Đồng Bộ RSVP &amp; Xếp Bàn 3D"</strong> để kéo thẳng toàn bộ khách đã xác nhận tham dự từ Thiệp Cưới Online Mây Hẹn (tự động loại khách báo bận và giữ nguyên số người đi cùng của từng hộ gia đình).</li>
                    <li>Thuật toán <strong>"Mây Tự Xếp Bàn Thông Minh"</strong> tự chia cánh trái Nhà Trai, cánh phải Nhà Gái, hàng đầu Bàn VIP Hai Họ và gom nhóm Bạn bè – Đồng nghiệp ngồi cạnh nhau.</li>
                    <li>Xoay kiểm tra phối cảnh 3D 360°, đổi 4 concept màu sảnh và bấm <strong>Xuất Ảnh 3D PNG</strong> gửi thẳng cho quản lý nhà hàng.</li>
                </ul>
            </article>

            <article class="mayhen_wedding_tutorial_card">
                <span class="mayhen_wedding_tutorial_num">Bước 06</span>
                <h2>Kịch Bản 3 Buổi, 7 Đầu Mối Ngày Cưới &amp; Sổ Tiền Mừng Đáp Lễ</h2>
                <p>Ngày cưới cô dâu chú rể chỉ việc rạng rỡ — mọi khâu vận hành đã có bảng phân công rõ ràng đảm nhiệm.</p>
                <ul class="mayhen_wedding_clean_list">
                    <li>Kịch bản chia sẵn 3 buổi (<em>Sáng Lễ Vu Quy → Trưa Rước Dâu &amp; Tân Hôn → Tối Tiệc Nhà Hàng</em>) kèm bộ phát hiện xung đột nếu thời gian di chuyển giữa 2 điểm dưới 15 phút.</li>
                    <li>Sau tiệc: mở tab <strong>Sổ Tiền Mừng &amp; Vàng Cưới</strong> (tự động đồng bộ tiền mừng QR từ thiệp + nhập thêm phong bì/số chỉ vàng), xem ngay bảng <strong>Cân đối Thu – Chi</strong> và lưu ghi chú để đáp lễ chuẩn xác về sau.</li>
                </ul>
            </article>
        </section>

        {{-- LIVE INTERACTIVE 3D SANDBOX IN TUTORIAL --}}
        <section class="mayhen_wedding_planner_card">
            <div class="mayhen_wedding_section_head">
                <div>
                    <h2 class="mayhen_wedding_planner_card_title">Trải Nghiệm Thử Mô Hình Sảnh Tiệc 3D Ngay Tại Đây</h2>
                    <p class="mayhen_wedding_planner_card_sub">Kéo chuột hoặc vuốt ngón tay để xoay sảnh 360°, đổi thử 4 Concept màu cưới hoặc gõ tìm tên khách mẫu (VD: <em>"Bách Khoa"</em>, <em>"Bố mẹ"</em>).</p>
                </div>
            </div>

            <div class="mayhen_wedding_hall3d_bar">
                <div class="mayhen_wedding_hall3d_presets">
                    <button type="button" class="mayhen_wedding_3d_preset_btn is-active" data-hall3d-cam="iso">Phối Cảnh 3D</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="aisle">Góc Bước Vào Cổng Hoa</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="stage">Nhìn Từ Sân Khấu</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="top">Mặt Bằng Trên Cao</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="auto">Tự Xoay 360°</button>
                </div>
                <div class="mayhen_wedding_hall3d_filters">
                    <select id="tutorialHallThemeSelect" class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact" aria-label="Đổi concept màu sảnh 3D">
                        @foreach ($hallThemes as $tk => $tl)
                            <option value="{{ $tk }}">{{ $tl }}</option>
                        @endforeach
                    </select>
                    <input type="search" id="tutorialHallSearch" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact" placeholder="Thử gõ: Bách Khoa, Ngoại Thương...">
                </div>
            </div>

            <div class="mayhen_wedding_hall3d_canvas_box">
                <canvas id="tutorialHall3DCanvas" class="mayhen_wedding_hall3d_canvas" aria-label="Mô hình sảnh tiệc cưới 3D dùng thử"></canvas>
            </div>
        </section>

        {{-- PRACTICAL CHECKLIST: 7 ROLES & BRIDE EMERGENCY KIT --}}
        <section class="mayhen_wedding_planner_grid_equal">
            <div class="mayhen_wedding_planner_card">
                <h2 class="mayhen_wedding_planner_card_title">7 Vai Trò Bắt Buộc Phải Phân Công Trước Ngày Cưới</h2>
                <p class="mayhen_wedding_planner_card_sub">Đã được tích hợp sẵn trong mọi Hồ sơ Kế hoạch Cưới Mây Hẹn:</p>
                <ul class="mayhen_wedding_clean_list">
                    @foreach ($defaultCrew as $cr)
                        <li><strong>{{ $cr['role_label'] }}:</strong> {{ $cr['note'] }}</li>
                    @endforeach
                </ul>
            </div>

            <div class="mayhen_wedding_planner_card">
                <h2 class="mayhen_wedding_planner_card_title">Túi Đồ Khẩn Cấp Ngày Cưới (Giao Phù Dâu Giữ)</h2>
                <p class="mayhen_wedding_planner_card_sub">Những món nhỏ cứu nguy tức thì giúp cô dâu chú rể tự tin suốt 14 tiếng làm lễ:</p>
                <ul class="mayhen_wedding_clean_list">
                    <li><strong>Trang phục:</strong> Kim băng nhiều cỡ, bộ kim chỉ trắng/đen, băng dính thời trang 2 mặt chống hở cổ váy, khăn ướt tẩy vết bẩn nhanh.</li>
                    <li><strong>Đôi chân &amp; Sức khỏe:</strong> 1 đôi giày bệt/sandal êm để thay khi đi chào bàn, băng keo cá nhân dán gót chân, kẹo sâm/socola chống tụt đường huyết, thuốc đau đầu/dạ dày.</li>
                    <li><strong>Trang điểm:</strong> Giấy thấm dầu, thỏi son trùng màu MUA đánh, bông tăm, keo dán mi giả, xịt thơm miệng, ống hút uống nước không trôi son.</li>
                    <li><strong>Tài chính &amp; Liên lạc:</strong> Sạc dự phòng kèm dây ngắn, 15–20 phong bì lì xì dự phòng đã bỏ sẵn tiền mới và danh bạ in giấy 7 đầu mối.</li>
                </ul>
                <div class="mayhen_wedding_cta_box">
                    <a href="{{ route('wedding.planner.index') }}" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson mayhen_wedding_w_full">
                        Khởi Tạo Kế Hoạch Cưới 3D Của Hai Bạn Ngay →
                    </a>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/wedding-journey.js') }}"></script>
@endpush

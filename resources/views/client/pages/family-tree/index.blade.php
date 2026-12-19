@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $canonicalUrl = route('family_tree.index');
    $schemaGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'SoftwareApplication',
                'name' => 'Công Cụ Tạo Gia Phả Online — ' . $brandName,
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'Web',
                'url' => $canonicalUrl,
                'description' => 'Nền tảng tạo gia phả online miễn phí, vẽ cây phả hệ nhiều đời chuẩn văn hóa Việt Nam, tra cứu xưng hô họ hàng, lịch giỗ âm lịch và xuất ảnh PNG/in khổ lớn.',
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
                        'name' => 'Gia Phả Online',
                        'item' => $canonicalUrl,
                    ],
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'Tạo gia phả online trên Mây Hẹn có mất phí không?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Bạn có thể tạo gia phả, dùng thử mọi mẫu gia phả, tra cứu xưng hô, xem lịch giỗ âm lịch và xuất file ảnh PNG/in ấn hoàn toàn miễn phí không cần đăng nhập. Khi muốn xuất bản link gia phả thật để chia sẻ cho dòng họ, bạn chỉ cần đăng nhập tài khoản Mây Hẹn (tự động kích hoạt gói Thành Viên Premium 0đ).',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Mẫu gia phả hỗ trợ bao nhiêu đời và có in treo nhà thờ họ được không?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Hệ thống hỗ trợ vẽ cây gia phả không giới hạn thế hệ, tự động sắp xếp cặp vợ chồng và các chi nhánh, cho phép xuất ảnh PNG độ phân giải cao (2x HiDPI) hoặc in khổ lớn treo tại phòng khách, nhà thờ họ.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'Làm sao bảo mật thông tin người thân khi gửi link gia phả online?',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'Mọi link chia sẻ gia phả thật trên Mây Hẹn đều gắn thẻ noindex (không lộ trên Google tìm kiếm) và cho phép chủ gia phả đặt mật khẩu riêng chỉ con cháu trong họ mới xem được.',
                        ],
                    ],
                ],
            ],
        ],
    ];
@endphp

@section('title', 'Tạo Gia Phả Online & Xem Mẫu Gia Phả Online Đẹp')
@section('meta_description', 'Tạo gia phả online đẹp và dễ nhìn chỉ trong 5 phút. Kho mẫu gia phả truyền thống Việt Nam, tự động vẽ cây phả hệ nhiều đời, lịch giỗ âm lịch, tra cứu xưng hô họ hàng và xuất ảnh in khổ lớn miễn phí.')
@section('meta_keywords', 'gia phả online, tạo gia phả, mẫu gia phả, vẽ cây gia phả, gia phả dòng họ, phần mềm gia phả miễn phí')
@section('canonical', $canonicalUrl)
@section('og_type', 'website')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-fonts-v3.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/family-tree.css') }}">
@endpush

@push('schema')
    <script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="mayhen_family_tree_seo_page">
    {{-- 1. HERO SECTION CHUẨN SEO — CÂN ĐỐI & TƯƠNG TÁC TRỰC QUAN --}}
    <section class="mayhen_family_tree_hero">
        <div class="mayhen_family_tree_container mayhen_family_tree_container--hero">
            <div class="mayhen_family_tree_hero_grid">
                <div class="mayhen_family_tree_hero_copy">
                    <span class="mayhen_family_tree_kicker">
                        <span class="mayhen_family_tree_kicker_dot" aria-hidden="true"></span>
                        Dịch vụ cộng đồng miễn phí &bull; Chuẩn văn hóa Việt
                    </span>

                    <h1 class="mayhen_family_tree_hero_h1">
                        <span>Gia Phả Online</span> Tinh Tế<br>Lưu Giữ Cội Nguồn Dòng Họ
                    </h1>

                    <p class="mayhen_family_tree_hero_lead">
                        Công cụ <strong>tạo gia phả</strong> trực quan và dễ nhìn nhất cho gia đình Việt.
                        Tự động vẽ cây phả hệ đứng &amp; ngang nhiều đời, nhắc ngày giỗ Âm lịch, tra cứu xưng hô nội ngoại
                        và xuất ảnh PNG sắc nét để in treo từ đường hoàn toàn miễn phí.
                    </p>

                    <div class="mayhen_family_tree_hero_actions">
                        <a href="{{ route('family_tree.studio') }}" class="mayhen_family_tree_btn_primary">
                            <span>Tạo Gia Phả Ngay</span>
                            <span class="mayhen_family_tree_btn_pill">Miễn phí</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="#mau-gia-pha" class="mayhen_family_tree_btn_outline">
                            Xem 6 Mẫu Đẹp
                        </a>
                        @auth
                            <a href="{{ route('family_tree.my_trees') }}" class="mayhen_family_tree_btn_gold">
                                Gia Phả Của Tôi
                            </a>
                        @endauth
                    </div>

                    <div class="mayhen_family_tree_hero_metrics" aria-label="Điểm nổi bật">
                        <div class="mayhen_family_tree_hero_metric">
                            <strong>100% Miễn Phí</strong>
                            <span>Tạo &amp; xuất ảnh PNG nét căng</span>
                        </div>
                        <div class="mayhen_family_tree_hero_metric">
                            <strong>6 Mẫu Phả Đồ</strong>
                            <span>Tự vẽ cây đứng &amp; ngang nhiều đời</span>
                        </div>
                        <div class="mayhen_family_tree_hero_metric">
                            <strong>Riêng Tư Tuyệt Đối</strong>
                            <span>Chặn Google (Noindex) &amp; mật khẩu</span>
                        </div>
                    </div>
                </div>

                {{-- Khung xem trước Studio Phả Đồ Tương Tác 3 Thế Hệ --}}
                <div class="mayhen_family_tree_hero_visual is-theme-crimson" id="mayhen_ft_hero_visual" aria-label="Bản xem trước tương tác sơ đồ cây gia phả online">
                    <div class="mayhen_family_tree_hero_toolbar">
                        <div class="mayhen_family_tree_hero_swatches" role="group" aria-label="Đổi phong cách màu phả đồ">
                            <span class="mayhen_family_tree_hero_swatch_label">Màu phả đồ:</span>
                            <button type="button"
                                    class="mayhen_family_tree_hero_swatch is-active"
                                    data-ft-hero-theme="crimson"
                                    data-ft-hero-url="{{ route('family_tree.studio', ['mau' => 'hoang-kim-tu-duong']) }}"
                                    aria-label="Hoàng Kim Từ Đường"
                                    aria-pressed="true"
                                    title="Hoàng Kim Từ Đường"></button>
                            <button type="button"
                                    class="mayhen_family_tree_hero_swatch"
                                    data-ft-hero-theme="jade"
                                    data-ft-hero-url="{{ route('family_tree.studio', ['mau' => 'thanh-ngoc-gia-phong']) }}"
                                    aria-label="Thanh Ngọc Gia Phong"
                                    aria-pressed="false"
                                    title="Thanh Ngọc Gia Phong"></button>
                            <button type="button"
                                    class="mayhen_family_tree_hero_swatch"
                                    data-ft-hero-theme="ink"
                                    data-ft-hero-url="{{ route('family_tree.studio', ['mau' => 'tram-mac-co-dien']) }}"
                                    aria-label="Trầm Mặc Cổ Điển"
                                    aria-pressed="false"
                                    title="Trầm Mặc Cổ Điển"></button>
                        </div>
                        <a href="{{ route('family_tree.studio', ['mau' => 'hoang-kim-tu-duong']) }}"
                           id="mayhen_ft_hero_try_link"
                           class="mayhen_family_tree_hero_try_btn">
                            Dùng mẫu này &rarr;
                        </a>
                    </div>

                    <div class="mayhen_family_tree_mini_diagram">
                        <div class="mayhen_family_tree_mini_head">
                            <p class="mayhen_family_tree_mini_title">Phả Đồ Dòng Họ Nguyễn Văn</p>
                            <span class="mayhen_family_tree_mini_meta">3 Thế Hệ &bull; 7 Thành Viên</span>
                        </div>

                        {{-- Đời 1: Thủy Tổ --}}
                        <div class="mayhen_family_tree_mini_row mayhen_family_tree_mini_row--couple">
                            <button type="button"
                                    class="mayhen_family_tree_mini_node is-root is-selected"
                                    data-ft-hero-node
                                    data-name="Cụ Nguyễn Văn Khang"
                                    data-detail="Thủy Tổ (Đời 1) • Ngày giỗ: 15/08 Âm lịch • An táng tại quê nội">
                                <span class="mayhen_family_tree_mini_avatar">K</span>
                                <span class="mayhen_family_tree_mini_text">
                                    <strong>Cụ Nguyễn Văn Khang</strong>
                                    <small>Thủy Tổ &bull; Giỗ 15/08 ÂL</small>
                                </span>
                            </button>
                            <span class="mayhen_family_tree_mini_spouse_dash" aria-hidden="true"></span>
                            <button type="button"
                                    class="mayhen_family_tree_mini_node is-root"
                                    data-ft-hero-node
                                    data-name="Cụ Bà Đặng Thị Hạnh"
                                    data-detail="Chính thất Đời 1 • Ngày giỗ: 23/02 Âm lịch • Kém Cụ Ông 3 tuổi">
                                <span class="mayhen_family_tree_mini_avatar is-female">H</span>
                                <span class="mayhen_family_tree_mini_text">
                                    <strong>Cụ Bà Đặng Thị Hạnh</strong>
                                    <small>Đời 1 &bull; Giỗ 23/02 ÂL</small>
                                </span>
                            </button>
                        </div>

                        {{-- Đường nối Bezier Đời 1 -> Đời 2 --}}
                        <svg class="mayhen_family_tree_mini_svg" viewBox="0 0 420 26" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M 210 0 C 210 13, 72 11, 72 26" fill="none" stroke="currentColor" stroke-width="1.6" />
                            <path d="M 210 0 L 210 26" fill="none" stroke="currentColor" stroke-width="1.6" />
                            <path d="M 210 0 C 210 13, 348 11, 348 26" fill="none" stroke="currentColor" stroke-width="1.6" />
                        </svg>

                        {{-- Đời 2: 3 Người Con --}}
                        <div class="mayhen_family_tree_mini_row mayhen_family_tree_mini_row--three">
                            <button type="button"
                                    class="mayhen_family_tree_mini_node"
                                    data-ft-hero-node
                                    data-name="Nguyễn Văn Minh"
                                    data-detail="Trưởng Nam (Đời 2) • Gọi Cụ Khang là Cha • Chi trưởng dòng họ">
                                <span class="mayhen_family_tree_mini_avatar">M</span>
                                <span class="mayhen_family_tree_mini_text">
                                    <strong>Nguyễn Văn Minh</strong>
                                    <small>Trưởng Nam (Đời 2)</small>
                                </span>
                            </button>
                            <button type="button"
                                    class="mayhen_family_tree_mini_node"
                                    data-ft-hero-node
                                    data-name="Nguyễn Thị Mai"
                                    data-detail="Trưởng Nữ (Đời 2) • Gọi Nguyễn Văn Minh là Anh Trai • Ngoại tộc">
                                <span class="mayhen_family_tree_mini_avatar is-female">M</span>
                                <span class="mayhen_family_tree_mini_text">
                                    <strong>Nguyễn Thị Mai</strong>
                                    <small>Trưởng Nữ (Đời 2)</small>
                                </span>
                            </button>
                            <button type="button"
                                    class="mayhen_family_tree_mini_node"
                                    data-ft-hero-node
                                    data-name="Nguyễn Văn Hùng"
                                    data-detail="Thứ Nam (Đời 2) • Gọi Nguyễn Hoàng Nam là Cháu Gọi Bác/Chú">
                                <span class="mayhen_family_tree_mini_avatar">H</span>
                                <span class="mayhen_family_tree_mini_text">
                                    <strong>Nguyễn Văn Hùng</strong>
                                    <small>Thứ Nam (Đời 2)</small>
                                </span>
                            </button>
                        </div>

                        {{-- Đường nối nhánh phụ Đời 2 (Trưởng Nam) -> Đời 3 --}}
                        <svg class="mayhen_family_tree_mini_svg mayhen_family_tree_mini_svg--sub" viewBox="0 0 420 22" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M 72 0 C 72 11, 56 10, 56 22" fill="none" stroke="currentColor" stroke-width="1.5" />
                            <path d="M 72 0 C 72 11, 186 10, 186 22" fill="none" stroke="currentColor" stroke-width="1.5" />
                        </svg>

                        {{-- Đời 3: 2 Cháu Nội --}}
                        <div class="mayhen_family_tree_mini_row mayhen_family_tree_mini_row--gen3">
                            <button type="button"
                                    class="mayhen_family_tree_mini_node is-compact"
                                    data-ft-hero-node
                                    data-name="Nguyễn Hoàng Nam"
                                    data-detail="Cháu Đích Tôn (Đời 3) • Gọi Cụ Khang là Ông Nội • Gọi Nguyễn Văn Hùng là Chú Ruột">
                                <span class="mayhen_family_tree_mini_avatar">N</span>
                                <span class="mayhen_family_tree_mini_text">
                                    <strong>Nguyễn Hoàng Nam</strong>
                                    <small>Cháu Đích Tôn (Đời 3)</small>
                                </span>
                            </button>
                            <button type="button"
                                    class="mayhen_family_tree_mini_node is-compact"
                                    data-ft-hero-node
                                    data-name="Nguyễn Minh Anh"
                                    data-detail="Cháu Gái (Đời 3) • Gọi Nguyễn Thị Mai là Cô Ruột • Gọi Hoàng Nam là Anh Trai">
                                <span class="mayhen_family_tree_mini_avatar is-female">A</span>
                                <span class="mayhen_family_tree_mini_text">
                                    <strong>Nguyễn Minh Anh</strong>
                                    <small>Cháu Gái (Đời 3)</small>
                                </span>
                            </button>
                        </div>
                    </div>

                    {{-- Thanh Tra Cứu Tương Tác Nhanh Ngay Dưới Cây --}}
                    <div class="mayhen_family_tree_hero_inspector">
                        <div class="mayhen_family_tree_hero_ins_info">
                            <span class="mayhen_family_tree_hero_ins_badge">Chạm xem thử</span>
                            <strong id="mayhen_ft_hero_ins_name">Cụ Nguyễn Văn Khang</strong>
                            <span id="mayhen_ft_hero_ins_detail">Thủy Tổ (Đời 1) • Ngày giỗ: 15/08 Âm lịch • An táng tại quê nội</span>
                        </div>
                    </div>

                    <div class="mayhen_family_tree_hero_caps">
                        <span>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            Lịch giỗ Âm lịch
                        </span>
                        <span>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            Tra cứu xưng hô
                        </span>
                        <span>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                            Xuất ảnh PNG in A0
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 1B. SHOWCASE TOÀN TRANG: STUDIO TẠO GIA PHẢ V1 --}}
    <section class="mayhen_family_tree_section mayhen_ft_showcase_band" id="studio-gia-pha-v1" aria-labelledby="mayhenFtStudioV1Heading">
        <div class="mayhen_family_tree_container">
            <div class="mayhen_ft_showcase_head">
                <span class="mayhen_ft_showcase_kicker">Giao Diện Trực Quan &bull; Bản Chuẩn 2026</span>
                <h2 id="mayhenFtStudioV1Heading">Studio Tạo Gia Phả V1 — Vẽ Cây Đa Thế Hệ Dễ Như Ghi Chép</h2>
                <p>Không cần cài phần mềm phức tạp. Toàn bộ bảng thông tin dòng họ, cây phả hệ tương tác và hồ sơ từng thành viên nằm gọn trên một màn hình thống nhất, tự động căn chỉnh bố cục khi bạn thêm hàng trăm thành viên.</p>
            </div>

            <figure class="mayhen_ft_showcase_frame mayhen_ft_showcase_frame--wide">
                <button type="button"
                        class="mayhen_ft_showcase_zoom_btn"
                        data-ft-lightbox-src="{{ asset_v('assets/client/images/family-tree/showcase/studio-gia-pha-v1.webp') }}"
                        data-ft-lightbox-caption="Studio Tạo Gia Phả V1 — Giao diện vẽ cây trực quan, đường huyết thống tự động chạy từ Thủy Tổ về thành viên đang chọn"
                        aria-label="Phóng to ảnh Studio Tạo Gia Phả V1">
                    <img src="{{ asset_v('assets/client/images/family-tree/showcase/studio-gia-pha-v1.webp') }}"
                         alt="Giao diện Studio Tạo Gia Phả V1 trực tuyến trên Mây Hẹn hỗ trợ vẽ cây nhiều đời, đa thê, con nuôi và đường huyết thống từ Thủy Tổ"
                         width="1480"
                         height="798"
                         loading="lazy"
                         decoding="async">
                    <span class="mayhen_ft_showcase_zoom_pill">Phóng to ảnh</span>
                </button>
                <figcaption class="mayhen_ft_showcase_caption">
                    Giao diện thực tế Studio Tạo Gia Phả V1: bấm vào thành viên bất kỳ để tự động chiếu sáng đường huyết thống từ Thủy Tổ và mở hồ sơ chỉnh sửa tức thì.
                </figcaption>
            </figure>

            <div class="mayhen_ft_showcase_points">
                <div class="mayhen_ft_showcase_point">
                    <span class="mayhen_ft_showcase_num">01</span>
                    <h3>Tự động chiếu sáng đường huyết thống</h3>
                    <p>Bấm vào bất kỳ con cháu đời thứ 4, 5 hay 6, đường nối tự động chạy mượt từ bậc Thủy Tổ về đúng người đang chọn để đối chiếu vai vế nhanh chóng.</p>
                </div>
                <div class="mayhen_ft_showcase_point">
                    <span class="mayhen_ft_showcase_num">02</span>
                    <h3>Chuẩn đa thê, đa phu, con nuôi &amp; cảnh báo lỗi</h3>
                    <p>Phân biệt rõ Chính thất, Kế thất, Thứ thất, Con nuôi và tự động cảnh báo ngay khi nhập trùng thành viên hoặc dữ liệu năm sinh/mất vô lý.</p>
                </div>
                <div class="mayhen_ft_showcase_point">
                    <span class="mayhen_ft_showcase_num">03</span>
                    <h3>Tự lưu nháp 5 giây &amp; phân quyền dòng họ</h3>
                    <p>Mọi chỉnh sửa đều được tự lưu an toàn. Chủ gia phả có thể cấp quyền Chỉ Xem hoặc Xem &amp; Sửa cho từng tài khoản con cháu cùng cập nhật.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. KHO 6 MẪU GIA PHẢ ĐẸP TƯƠNG TÁC --}}
    <section class="mayhen_family_tree_section" id="mau-gia-pha">
        <div class="mayhen_family_tree_container">
            <div class="mayhen_family_tree_section_head">
                <h2>Kho Mẫu Gia Phả Online Chuẩn Truyền Thống &amp; Hiện Đại</h2>
                <p>Mỗi mẫu gia phả đều có sẵn dữ liệu minh họa 4 thế hệ để bạn bấm xem thử, xoay phả đồ đứng/ngang, tra cứu xưng hô và tùy biến ngay thành cây gia đình của riêng mình.</p>
            </div>

            <div class="mayhen_family_tree_templates_grid">
                @foreach($templates as $tpl)
                    @php
                        $sampleMembers = collect($tpl['sample_members'] ?? []);
                        $gen1 = $sampleMembers->where('generation', 1)->take(2)->values();
                        $gen2 = $sampleMembers->where('generation', 2)->filter(fn ($m) => ! empty($m['parent_ids']))->take(3)->values();
                        if ($gen2->count() < 3) {
                            $gen2 = $sampleMembers->where('generation', 2)->take(3)->values();
                        }
                        $gen3 = $sampleMembers->where('generation', 3)->filter(fn ($m) => ! empty($m['parent_ids']))->take(2)->values();
                        if ($gen3->count() < 2) {
                            $gen3 = $sampleMembers->where('generation', 3)->take(2)->values();
                        }
                        $initialOf = static function (string $name): string {
                            $parts = preg_split('/\s+/u', trim($name)) ?: [];
                            $last = (string) end($parts);

                            return mb_strtoupper(mb_substr($last !== '' ? $last : '?', 0, 1, 'UTF-8'), 'UTF-8');
                        };
                    @endphp
                    <article class="mayhen_family_tree_tpl_card">
                        <a href="{{ route('family_tree.template_preview', $tpl['slug']) }}"
                           class="mayhen_family_tree_tpl_stage"
                           aria-label="Xem thử mẫu {{ $tpl['name'] }}"
                           style="--tpl-bg: {{ $tpl['bg_color'] }}; --tpl-primary: {{ $tpl['primary_color'] }}; --tpl-accent: {{ $tpl['accent_color'] }};">
                            <div class="mayhen_family_tree_tpl_stage_top">
                                <span class="mayhen_family_tree_tpl_badge">{{ $tpl['badge'] }}</span>
                                <span class="mayhen_family_tree_tpl_stage_plaque">{{ $tpl['sample_title'] }}</span>
                            </div>

                            <div class="mayhen_family_tree_tpl_canvas_mock">
                                {{-- Đời 1: Cụ Tổ & Cụ Bà --}}
                                <div class="mayhen_family_tree_tpl_row mayhen_family_tree_tpl_row--couple">
                                    @foreach($gen1 as $idx => $m1)
                                        @if($idx === 1)
                                            <span class="mayhen_family_tree_tpl_spouse_link" aria-hidden="true"></span>
                                        @endif
                                        <div class="mayhen_family_tree_tpl_mini_card is-root">
                                            <span class="mayhen_family_tree_tpl_mini_avatar {{ ($m1['gender'] ?? 'M') === 'F' ? 'is-female' : '' }}">
                                                {{ $initialOf($m1['name'] ?? '?') }}
                                            </span>
                                            <div class="mayhen_family_tree_tpl_mini_text">
                                                <strong>{{ $m1['name'] ?? '' }}</strong>
                                                <small>Đời 1 • {{ $m1['other_name'] ?? 'Thủy Tổ' }}</small>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Đường nối Bezier Đời 1 -> Đời 2 --}}
                                <svg class="mayhen_family_tree_tpl_svg_branch" viewBox="0 0 360 28" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M 180 0 C 180 14, 62 12, 62 28" fill="none" stroke="var(--tpl-accent)" stroke-width="1.8" />
                                    <path d="M 180 0 L 180 28" fill="none" stroke="var(--tpl-accent)" stroke-width="1.8" />
                                    <path d="M 180 0 C 180 14, 298 12, 298 28" fill="none" stroke="var(--tpl-accent)" stroke-width="1.8" />
                                </svg>

                                {{-- Đời 2: 3 Người Con --}}
                                <div class="mayhen_family_tree_tpl_row mayhen_family_tree_tpl_row--three">
                                    @foreach($gen2 as $m2)
                                        <div class="mayhen_family_tree_tpl_mini_card">
                                            <span class="mayhen_family_tree_tpl_mini_avatar {{ ($m2['gender'] ?? 'M') === 'F' ? 'is-female' : '' }}">
                                                {{ $initialOf($m2['name'] ?? '?') }}
                                            </span>
                                            <div class="mayhen_family_tree_tpl_mini_text">
                                                <strong>{{ $m2['name'] ?? '' }}</strong>
                                                <small>Đời 2</small>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- Đường nối Bezier Đời 2 -> Đời 3 --}}
                                <svg class="mayhen_family_tree_tpl_svg_branch mayhen_family_tree_tpl_svg_branch--sub" viewBox="0 0 360 22" preserveAspectRatio="none" aria-hidden="true">
                                    <path d="M 62 0 C 62 12, 34 10, 34 22" fill="none" stroke="var(--tpl-accent)" stroke-width="1.5" stroke-opacity="0.85" />
                                    <path d="M 62 0 C 62 12, 132 10, 132 22" fill="none" stroke="var(--tpl-accent)" stroke-width="1.5" stroke-opacity="0.85" />
                                </svg>

                                {{-- Đời 3: 2 Người Cháu --}}
                                <div class="mayhen_family_tree_tpl_row mayhen_family_tree_tpl_row--sub">
                                    @foreach($gen3 as $m3)
                                        <div class="mayhen_family_tree_tpl_mini_card is-compact">
                                            <span class="mayhen_family_tree_tpl_mini_avatar {{ ($m3['gender'] ?? 'M') === 'F' ? 'is-female' : '' }}">
                                                {{ $initialOf($m3['name'] ?? '?') }}
                                            </span>
                                            <div class="mayhen_family_tree_tpl_mini_text">
                                                <strong>{{ $m3['name'] ?? '' }}</strong>
                                                <small>Đời 3</small>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <span class="mayhen_family_tree_tpl_hover_pill">Xem phả đồ tương tác đầy đủ &rarr;</span>
                        </a>

                        <div class="mayhen_family_tree_tpl_meta">
                            <div class="mayhen_family_tree_tpl_meta_head">
                                <h3 style="color: {{ $tpl['primary_color'] }};">{{ $tpl['name'] }}</h3>
                                <div class="mayhen_family_tree_tpl_swatches" aria-label="Bảng màu mẫu">
                                    <span style="background: {{ $tpl['primary_color'] }};" title="Màu chủ đạo"></span>
                                    <span style="background: {{ $tpl['accent_color'] }};" title="Màu điểm nhấn"></span>
                                    <span style="background: {{ $tpl['bg_color'] }};" title="Màu nền"></span>
                                </div>
                            </div>
                            <div class="mayhen_family_tree_tpl_subtitle">{{ $tpl['subtitle'] }}</div>
                            <p class="mayhen_family_tree_tpl_desc">{{ $tpl['description'] }}</p>
                        </div>

                        <div class="mayhen_family_tree_tpl_actions">
                            <a href="{{ route('family_tree.template_preview', $tpl['slug']) }}" class="mayhen_family_tree_btn_outline">
                                Xem Thử Mẫu
                            </a>
                            <a href="{{ route('family_tree.studio', ['mau' => $tpl['slug']]) }}" class="mayhen_family_tree_btn_primary">
                                Dùng Mẫu Này &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 2B. SHOWCASE PHẢ ĐỒ THẬT IN KHỔ LỚN A0–A4 --}}
    <section class="mayhen_family_tree_section mayhen_ft_showcase_split_section" id="pha-do-hoang-gia" aria-labelledby="mayhenFtPosterHeading">
        <div class="mayhen_family_tree_container">
            <div class="mayhen_ft_showcase_split">
                <div class="mayhen_ft_showcase_split_copy">
                    <span class="mayhen_ft_showcase_kicker">Bản Xuất Thực Tế Từ Studio</span>
                    <h2 id="mayhenFtPosterHeading">Ảnh Phả Đồ Hoàng Gia Sắc Nét — Sẵn Sàng In Khổ Lớn Treo Từ Đường</h2>
                    <p>Khác với các công cụ vẽ sơ đồ đơn điệu, phả đồ xuất từ {{ $brandName }} tái hiện trọn vẹn mỹ thuật gia phả Việt Nam với cuốn thư song long chầu nguyệt, họa tiết trống đồng ẩn nền, hoa sen bốn góc và thước đo từng đời rõ ràng.</p>
                    <ul class="mayhen_ft_showcase_checklist">
                        <li>Phân màu dịu mắt theo từng đời (Nhất Thế đến Lục Thế và sâu hơn) giúp người lớn tuổi nhìn rõ ngay từ xa.</li>
                        <li>Thể hiện đầy đủ tên húy, danh xưng truyền thống (Thủy Tổ, Chính Thất, Kế Thất, Trưởng Nam, Đích Tôn, Dưỡng Tử) và ngày giỗ Âm lịch.</li>
                        <li>Xuất trực tiếp file Vector SVG &amp; PNG 4K (2x/3x HiDPI) không vỡ nét khi in bạt, in lụa hoặc đóng khung kính khổ A0, A1, A2.</li>
                    </ul>
                    <div class="mayhen_ft_showcase_actions">
                        <a href="{{ route('family_tree.studio', ['mau' => 'sac-phong-hoang-trieu']) }}" class="mayhen_family_tree_btn_primary">
                            Tạo Bản Phả Đồ Này &rarr;
                        </a>
                        <button type="button"
                                class="mayhen_family_tree_btn_outline"
                                data-ft-lightbox-src="{{ asset_v('assets/client/images/family-tree/showcase/pha-do-hoang-gia-that.webp') }}"
                                data-ft-lightbox-caption="Ảnh Phả Đồ Hoàng Gia xuất trực tiếp từ Mây Hẹn — sắc nét chuẩn in khổ lớn A0–A4">
                            Xem ảnh lớn đầy đủ
                        </button>
                    </div>
                </div>

                <figure class="mayhen_ft_showcase_frame mayhen_ft_showcase_frame--poster">
                    <button type="button"
                            class="mayhen_ft_showcase_zoom_btn"
                            data-ft-lightbox-src="{{ asset_v('assets/client/images/family-tree/showcase/pha-do-hoang-gia-that.webp') }}"
                            data-ft-lightbox-caption="Ảnh Phả Đồ Hoàng Gia xuất trực tiếp từ Mây Hẹn — sắc nét chuẩn in khổ lớn A0–A4"
                            aria-label="Phóng to ảnh Phả Đồ Hoàng Gia thật">
                        <img src="{{ asset_v('assets/client/images/family-tree/showcase/pha-do-hoang-gia-that.webp') }}"
                             alt="Mẫu ảnh phả đồ thật của gia phả dòng họ 6 thế hệ với cuốn thư song long, nền trống đồng và phân màu từng đời trên Mây Hẹn"
                             width="1480"
                             height="1542"
                             loading="lazy"
                             decoding="async">
                        <span class="mayhen_ft_showcase_zoom_pill">Chạm phóng to</span>
                    </button>
                </figure>
            </div>
        </div>
    </section>

    {{-- 3. TÍNH NĂNG VƯỢT TRỘI --}}
    <section class="mayhen_family_tree_section mayhen_family_tree_section_soft">
        <div class="mayhen_family_tree_container">
            <div class="mayhen_family_tree_section_head">
                <h2>Vì Sao Tạo Gia Phả Tại {{ $brandName }} Giá Trị Hơn Hẳn?</h2>
                <p>Kết hợp độ trực quan của phần mềm phả hệ hiện đại với chiều sâu văn hóa dòng họ Việt Nam, không quảng cáo rối mắt.</p>
            </div>

            <div class="mayhen_family_tree_features_grid">
                <div class="mayhen_family_tree_feature_card">
                    <div class="mayhen_family_tree_feature_icon" aria-hidden="true">🌳</div>
                    <h3>3 Chế Độ Phả Đồ &amp; Phả Ký</h3>
                    <p>Chuyển đổi tức thì giữa Phả đồ đứng truyền thống, Phả đồ ngang dễ nhìn trên màn hình rộng và Cuốn Phả Ký – Tộc Ước trang trọng.</p>
                </div>
                <div class="mayhen_family_tree_feature_card">
                    <div class="mayhen_family_tree_feature_icon" aria-hidden="true">🕯️</div>
                    <h3>Lịch Giỗ Âm Lịch Tự Động</h3>
                    <p>Tổng hợp toàn bộ ngày giỗ Âm lịch của các bậc tiền nhân theo thứ tự trong năm để con cháu ở xa luôn kịp nhớ và thu xếp về sum họp.</p>
                </div>
                <div class="mayhen_family_tree_feature_card">
                    <div class="mayhen_family_tree_feature_icon" aria-hidden="true">🧭</div>
                    <h3>Tra Cứu Xưng Hô Họ Hàng</h3>
                    <p>Chọn 2 thành viên bất kỳ trên cây gia phả, hệ thống tự động phân tích bậc thế hệ để gợi ý đúng vai vế (Bác, Chú, Cô, Dì, Cháu, Anh em họ).</p>
                </div>
                <div class="mayhen_family_tree_feature_card">
                    <div class="mayhen_family_tree_feature_icon" aria-hidden="true">🖼️</div>
                    <h3>Xuất Ảnh PNG Nét Căng &amp; In A0</h3>
                    <p>Tải xuống file PNG độ phân giải cao (2x HiDPI) kèm khung viền truyền thống để in treo nhà thờ họ hoặc lưu trữ vĩnh viễn.</p>
                </div>
                <div class="mayhen_family_tree_feature_card">
                    <div class="mayhen_family_tree_feature_icon" aria-hidden="true">🔒</div>
                    <h3>Bảo Mật Mật Khẩu &amp; Riêng Tư</h3>
                    <p>Link chia sẻ gia phả được ẩn khỏi công cụ tìm kiếm (noindex) và hỗ trợ khóa mật khẩu riêng cho nội bộ con cháu trong dòng họ.</p>
                </div>
                <div class="mayhen_family_tree_feature_card">
                    <div class="mayhen_family_tree_feature_icon" aria-hidden="true">🎁</div>
                    <h3>Miễn Phí Hoàn Toàn Với Gói Premium</h3>
                    <p>Vẽ và xuất ảnh ngay không cần tài khoản. Khi đăng nhập Mây Hẹn (tự động nhận gói Thành Viên Premium 0đ), bạn tạo ngay link thật chia sẻ cho cả họ.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 3B. SHOWCASE PHẢ ĐỒ QUẠT TRÒN 180 ĐỘ --}}
    <section class="mayhen_family_tree_section mayhen_ft_showcase_split_section" id="pha-do-quat-tron" aria-labelledby="mayhenFtFanHeading">
        <div class="mayhen_family_tree_container">
            <div class="mayhen_ft_showcase_split mayhen_ft_showcase_split--reverse">
                <figure class="mayhen_ft_showcase_frame mayhen_ft_showcase_frame--fan">
                    <button type="button"
                            class="mayhen_ft_showcase_zoom_btn"
                            data-ft-lightbox-src="{{ asset_v('assets/client/images/family-tree/showcase/pha-do-quat-tron-180.webp') }}"
                            data-ft-lightbox-caption="Phả Đồ Dạng Quạt Tròn 180° — thu gọn nhiều thế hệ tỏa tròn quanh bậc Thủy Tổ"
                            aria-label="Phóng to ảnh Phả Đồ Quạt Tròn 180 độ">
                        <img src="{{ asset_v('assets/client/images/family-tree/showcase/pha-do-quat-tron-180.webp') }}"
                             alt="Mẫu gia phả dạng quạt tròn 180 độ cổ điển tỏa nhánh 5 thế hệ quanh Thủy Tổ trên Mây Hẹn"
                             width="1480"
                             height="983"
                             loading="lazy"
                             decoding="async">
                        <span class="mayhen_ft_showcase_zoom_pill">Chạm phóng to</span>
                    </button>
                </figure>

                <div class="mayhen_ft_showcase_split_copy">
                    <span class="mayhen_ft_showcase_kicker">Bố Cục Cổ Điển Độc Bản</span>
                    <h2 id="mayhenFtFanHeading">Gia Phả Dạng Quạt Tròn 180° — Nhìn Trọn Cội Nguồn Trong Một Khung Hình</h2>
                    <p>Chế độ <strong>Phả Đồ Quạt Tròn (Fan Chart)</strong> đặt bậc Thủy Tổ ở tâm quạt và tỏa đều các thế hệ con cháu theo từng vòng cung đồng tâm, cực kỳ cân đối khi trình bày các dòng họ có nhánh phát triển rộng.</p>
                    <ul class="mayhen_ft_showcase_checklist">
                        <li>Chuyển đổi 1 chạm giữa Phả đồ đứng, Phả đồ ngang và Phả đồ quạt tròn từ cùng một dữ liệu duy nhất.</li>
                        <li>Bấm trực tiếp vào từng nan quạt để xem hoặc cập nhật ngay hồ sơ thành viên mà không cần tìm kiếm lại.</li>
                        <li>Tối ưu tỷ lệ ngang 3:2 sang trọng, phù hợp đóng khung tranh ngang trưng bày tại phòng khách gia đình hoặc nhà thờ chi.</li>
                    </ul>
                    <div class="mayhen_ft_showcase_actions">
                        <a href="{{ route('family_tree.studio') }}" class="mayhen_family_tree_btn_primary">
                            Thử Chế Độ Quạt Tròn &rarr;
                        </a>
                        <button type="button"
                                class="mayhen_family_tree_btn_outline"
                                data-ft-lightbox-src="{{ asset_v('assets/client/images/family-tree/showcase/pha-do-quat-tron-180.webp') }}"
                                data-ft-lightbox-caption="Phả Đồ Dạng Quạt Tròn 180° — thu gọn nhiều thế hệ tỏa tròn quanh bậc Thủy Tổ">
                            Xem ảnh lớn
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. QUY TRÌNH 4 BƯỚC --}}
    <section class="mayhen_family_tree_section">
        <div class="mayhen_family_tree_container">
            <div class="mayhen_family_tree_section_head">
                <h2>4 Bước Tạo Gia Phả Online Chỉ Trong Vài Phút</h2>
                <p>Giao diện kéo thả trực quan, bấm trực tiếp vào từng ô thành viên để thêm cha mẹ, vợ chồng, con cháu.</p>
            </div>
            <div class="mayhen_family_tree_steps_grid">
                <div class="mayhen_family_tree_step_card">
                    <span class="mayhen_family_tree_step_num">01</span>
                    <h3>Chọn Mẫu Gia Phả</h3>
                    <p>Chọn 1 trong 4 mẫu phả đồ phù hợp với truyền thống dòng họ hoặc gia đình hiện đại.</p>
                </div>
                <div class="mayhen_family_tree_step_card">
                    <span class="mayhen_family_tree_step_num">02</span>
                    <h3>Thêm Thành Viên</h3>
                    <p>Chạm vào từng thành viên để thêm Con, Vợ/Chồng, Cha/Mẹ, ngày giỗ Âm lịch và ảnh chân dung.</p>
                </div>
                <div class="mayhen_family_tree_step_card">
                    <span class="mayhen_family_tree_step_num">03</span>
                    <h3>Viết Phả Ký &amp; Tộc Ước</h3>
                    <p>Ghi lại lời nói đầu, nguồn gốc dòng họ và gia huấn để lưu truyền cho các thế hệ sau.</p>
                </div>
                <div class="mayhen_family_tree_step_card">
                    <span class="mayhen_family_tree_step_num">04</span>
                    <h3>Xuất Ảnh Hoặc Tạo Link Thật</h3>
                    <p>Tải ảnh PNG miễn phí hoặc đăng nhập gói Premium (0đ) để nhận đường dẫn online gửi cho người thân.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 4B. SHOWCASE CUỐN PHẢ KÝ & SÁCH GIA PHẢ A4 (PDF THỰC TẾ) --}}
    <section class="mayhen_family_tree_section mayhen_ft_book_section" id="cuon-pha-ky-a4" aria-labelledby="mayhenFtBookHeading">
        <div class="mayhen_family_tree_container">
            <div class="mayhen_ft_showcase_head">
                <span class="mayhen_ft_showcase_kicker">Xuất Sách Gia Phả A4 &bull; Lưu PDF Thực Tế</span>
                <h2 id="mayhenFtBookHeading">In Cuốn Phả Ký &amp; Gia Phả Thành Sách A4 Theo Từng Đời</h2>
                <p>Chỉ với 1 nút bấm trong Studio, toàn bộ dữ liệu cây gia phả tự động biên tập thành cuốn sách A4 hoàn chỉnh gồm trang bìa sơn son thếp vàng, Phả Ký – Tộc Ước, Mục lục từng đời, hồ sơ chi tiết từng thành viên và Bảng Lịch Giỗ 12 tháng Âm lịch.</p>
            </div>

            <div class="mayhen_ft_book_spread" aria-label="Xem trước 3 trang thực tế của Cuốn Gia Phả A4">
                <figure class="mayhen_ft_book_page_item is-cover">
                    <button type="button"
                            class="mayhen_ft_showcase_zoom_btn"
                            data-ft-lightbox-src="{{ asset_v('assets/client/images/family-tree/showcase/pha-ky-a4-bia.webp') }}"
                            data-ft-lightbox-caption="Trang 1 — Bìa Cuốn Gia Phả A4 Sơn Son Thếp Vàng (Hoành phi, câu đối, ấn triện & thống kê dòng họ)"
                            aria-label="Phóng to trang bìa Cuốn Gia Phả A4">
                        <img src="{{ asset_v('assets/client/images/family-tree/showcase/pha-ky-a4-bia.webp') }}"
                             alt="Trang bìa Cuốn Gia Phả A4 Phả Ký Dòng Họ sơn son thếp vàng xuất PDF từ Mây Hẹn"
                             width="920"
                             height="1302"
                             loading="lazy"
                             decoding="async">
                    </button>
                    <figcaption>
                        <strong>Trang Bìa Phả Ký</strong>
                        <span>Hoành phi, câu đối, ấn triện &amp; tổng kết thế hệ</span>
                    </figcaption>
                </figure>

                <figure class="mayhen_ft_book_page_item">
                    <button type="button"
                            class="mayhen_ft_showcase_zoom_btn"
                            data-ft-lightbox-src="{{ asset_v('assets/client/images/family-tree/showcase/pha-ky-a4-muc-luc.webp') }}"
                            data-ft-lightbox-caption="Trang 2 — Phả Ký, Lời Nói Đầu, Tộc Ước Gia Huấn & Mục Lục Phả Hệ Theo Từng Đời"
                            aria-label="Phóng to trang Phả Ký và Tộc Ước A4">
                        <img src="{{ asset_v('assets/client/images/family-tree/showcase/pha-ky-a4-muc-luc.webp') }}"
                             alt="Trang Phả Ký, Tộc Ước và Mục Lục Phả Hệ Theo Từng Đời trong Cuốn Gia Phả A4 Mây Hẹn"
                             width="920"
                             height="1302"
                             loading="lazy"
                             decoding="async">
                    </button>
                    <figcaption>
                        <strong>Phả Ký &amp; Tộc Ước</strong>
                        <span>Lời nói đầu, gia huấn &amp; mục lục tra cứu theo đời</span>
                    </figcaption>
                </figure>

                <figure class="mayhen_ft_book_page_item">
                    <button type="button"
                            class="mayhen_ft_showcase_zoom_btn"
                            data-ft-lightbox-src="{{ asset_v('assets/client/images/family-tree/showcase/pha-ky-a4-tung-doi.webp') }}"
                            data-ft-lightbox-caption="Trang 3 — Phả Hệ Chi Tiết Theo Từng Đời (Thân phụ/mẫu, hôn phối đa thê, hậu duệ, mộ phần & công đức)"
                            aria-label="Phóng to trang Phả Hệ Chi Tiết Theo Từng Đời A4">
                        <img src="{{ asset_v('assets/client/images/family-tree/showcase/pha-ky-a4-tung-doi.webp') }}"
                             alt="Trang Phả Hệ Chi Tiết Theo Từng Đời với đầy đủ thông tin sinh mất, hôn phối và hậu duệ trên cuốn Gia Phả A4"
                             width="920"
                             height="1302"
                             loading="lazy"
                             decoding="async">
                    </button>
                    <figcaption>
                        <strong>Phả Hệ Theo Từng Đời</strong>
                        <span>Tự động ngắt trang từng đời &amp; Bảng Lịch Giỗ cuối sách</span>
                    </figcaption>
                </figure>
            </div>

            <div class="mayhen_ft_book_cta_bar">
                <a href="{{ asset('assets/client/docs/cuon-gia-pha-a4-mau.pdf') }}"
                   target="_blank"
                   rel="noopener"
                   class="mayhen_family_tree_btn_primary">
                    Xem Cuốn Phả Ký PDF Mẫu (10 trang A4) &rarr;
                </a>
                <a href="{{ asset('assets/client/docs/cuon-gia-pha-a4-mau.pdf') }}"
                   download="Cuon-Gia-Pha-A4-Mau-MayHen.pdf"
                   class="mayhen_family_tree_btn_outline">
                    Tải File PDF Mẫu
                </a>
                <a href="{{ route('family_tree.studio') }}" class="mayhen_family_tree_btn_gold">
                    Tự Tạo &amp; In Sách Của Dòng Họ
                </a>
            </div>
        </div>
    </section>

    {{-- 5. CÂU HỎI THƯỜNG GẶP (FAQ) --}}
    <section class="mayhen_family_tree_section mayhen_family_tree_section_soft">
        <div class="mayhen_family_tree_container">
            <div class="mayhen_family_tree_section_head">
                <h2>Câu Hỏi Thường Gặp Về Tạo Gia Phả Online</h2>
            </div>
            <div class="mayhen_family_tree_faq_list">
                <div class="mayhen_family_tree_faq_item">
                    <h3>Tôi chưa đăng nhập có vẽ và tải ảnh gia phả được không?</h3>
                    <p>Có. Bạn có thể vào Studio Tạo Gia Phả dùng thử đầy đủ tính năng, lưu nháp tự động trên trình duyệt và tải xuống ảnh PNG độ nét cao hoàn toàn miễn phí mà không cần đăng nhập.</p>
                </div>
                <div class="mayhen_family_tree_faq_item">
                    <h3>Làm sao để có đường link gia phả thật gửi cho họ hàng qua Zalo?</h3>
                    <p>Bạn chỉ cần đăng nhập hoặc đăng ký tài khoản Mây Hẹn (hệ thống tự động cấp miễn phí gói Thành Viên Premium). Sau đó bấm nút “Tạo Link Thật” trong Studio để nhận đường dẫn riêng tư gửi cho cả dòng họ cùng xem.</p>
                </div>
                <div class="mayhen_family_tree_faq_item">
                    <h3>Gói Premium lưu được bao nhiêu gia phả và tồn tại bao lâu?</h3>
                    <p>Theo chính sách chung của Mây Hẹn, gói Thành Viên (Premium 0đ) cho phép lưu tối đa 3 gia phả link thật với thời hạn 3 tháng (90 ngày), và bạn có thể nâng cấp gói Plus (6 tháng) hoặc Pro (1 năm) bất kỳ lúc nào.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- LIGHTBOX PHÓNG TO ẢNH MẪU GIA PHẢ --}}
    <div id="mayhenFtSeoLightbox"
         class="mayhen_ft_seo_lightbox"
         role="dialog"
         aria-modal="true"
         aria-label="Xem ảnh phóng to"
         hidden>
        <div class="mayhen_ft_seo_lightbox_backdrop" data-ft-lightbox-close></div>
        <div class="mayhen_ft_seo_lightbox_panel">
            <button type="button" class="mayhen_ft_seo_lightbox_close" data-ft-lightbox-close aria-label="Đóng ảnh phóng to">&times;</button>
            <img id="mayhenFtSeoLightboxImg" src="" alt="">
            <p id="mayhenFtSeoLightboxCaption" class="mayhen_ft_seo_lightbox_caption"></p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/family-tree/hero-preview.js') }}"></script>
@endpush

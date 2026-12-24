@extends('client.layouts.master')

@section('title', 'Quản Lý Khách Mời Đám Cưới, RSVP, Sơ Đồ Bàn Tiệc & Check-in QR | ' . $brandName)
@section('meta_description', 'Giải pháp quản lý khách mời đám cưới toàn diện trên ' . $brandName . ': nhập Excel 500+ khách, gửi thiệp cá nhân hóa Zalo, theo dõi RSVP hộ gia đình, xếp sơ đồ bàn tiệc 2D và điểm danh QR 1 giây tại sảnh.')
@section('canonical', route('rsvp_seating.landing'))

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/seo-hub.css') }}">
@endpush

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Quản Lý Khách Mời & RSVP', 'item' => route('rsvp_seating.landing')],
            ],
        ],
        [
            '@type' => 'SoftwareApplication',
            'name' => 'Hệ Thống Quản Lý Khách Mời, RSVP & Sơ Đồ Bàn Tiệc ' . $brandName,
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web Browser',
            'url' => route('rsvp_seating.landing'),
            'description' => 'Công cụ quản lý danh sách khách mời đám cưới, xác nhận tham dự RSVP, xếp bàn tiệc 2D và điểm danh bằng mã QR cho cô dâu chú rể Việt Nam.',
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush

@section('content')
<div class="mayhen_seo_page">
    <section class="mayhen_seo_hero">
        <div class="mayhen_seo_container">
            <nav class="mayhen_seo_breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <span>Quản lý khách mời &amp; RSVP</span>
            </nav>

            <div class="mayhen_seo_hero_grid">
                <div>
                    <p class="mayhen_seo_kicker">✦ Vận Hành Ngày Cưới Thảnh Thơi</p>
                    <h1 class="mayhen_seo_h1">Quản Lý Khách Mời Đám Cưới, RSVP Trực Tuyến, Sơ Đồ Bàn Tiệc &amp; Check-in QR</h1>
                    <p class="mayhen_seo_lead">
                        Thay thế hàng chục bảng Excel rời rạc bằng một hệ thống đồng bộ duy nhất: cá nhân hóa tên từng vị khách, chốt chuẩn sĩ số bàn tiệc theo hộ gia đình, kéo thả sơ đồ mâm cỗ và đón khách tại sảnh chỉ trong 1 giây quét mã QR.
                    </p>
                    <div class="mayhen_seo_actions">
                        <a href="{{ route('invitation.create') }}" class="mayhen_seo_btn mayhen_seo_btn--primary">Bắt Đầu Miễn Phí</a>
                        <a href="{{ route('docs.show', ['category' => 'guest-rsvp', 'slug' => 'CLI-GUEST-001']) }}" class="mayhen_seo_btn mayhen_seo_btn--outline">Xem Hướng Dẫn Khách Mời</a>
                    </div>
                </div>
                <div class="mayhen_seo_hero_media">
                    <img
                        src="{{ asset('storage/images/client/banners/banner-home.webp') }}"
                        alt="Quản lý khách mời đám cưới, RSVP và sơ đồ bàn tiệc trên {{ $brandName }}"
                        width="1200"
                        height="750"
                        loading="eager"
                        fetchpriority="high"
                    >
                </div>
            </div>
        </div>
    </section>

    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <div class="mayhen_seo_section_head">
                <h2 class="mayhen_seo_h2">4 Bước Khép Kín Từ Danh Sách Khách Đến Đón Tiếp Tại Sảnh</h2>
                <p class="mayhen_seo_section_desc">
                    Mọi thay đổi về số lượng khách hay khẩu phần ăn đều cập nhật tự động giữa Thiệp cưới, Sơ đồ bàn và Cổng lễ tân.
                </p>
            </div>
            <div class="mayhen_seo_grid_2">
                @foreach ($pillars as $pillar)
                    <article class="mayhen_seo_card">
                        <div class="mayhen_seo_step_num">{{ $pillar['step'] }}</div>
                        <h3 class="mayhen_seo_card_title">{{ $pillar['title'] }}</h3>
                        <p class="mayhen_seo_card_desc">{{ $pillar['desc'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <div class="mayhen_seo_section_head">
                <h2 class="mayhen_seo_h2">Tài Liệu Hướng Dẫn Liên Quan</h2>
                <p class="mayhen_seo_section_desc">Đọc nhanh quy trình thực tế từng bước có ảnh minh họa cho cô dâu chú rể và đội ngũ lễ tân.</p>
            </div>
            <div class="mayhen_seo_grid_3">
                <article class="mayhen_seo_card">
                    <h3 class="mayhen_seo_card_title">Nhập Hàng Loạt 500+ Khách Từ Excel</h3>
                    <p class="mayhen_seo_card_desc">Tải file mẫu UTF-8 chuẩn tiếng Việt, phân nhóm hai nhà và lọc trùng danh sách thông minh.</p>
                    <div class="mayhen_seo_card_links">
                        <a href="{{ route('docs.show', ['category' => 'guest-rsvp', 'slug' => 'CLI-GUEST-002']) }}" class="mayhen_seo_link_primary">Đọc hướng dẫn &rarr;</a>
                    </div>
                </article>
                <article class="mayhen_seo_card">
                    <h3 class="mayhen_seo_card_title">Xếp Sơ Đồ Bàn Tiệc Kéo Thả</h3>
                    <p class="mayhen_seo_card_desc">Tạo bàn riêng cho Lễ Vu Quy &amp; Lễ Thành Hôn, cảnh báo quá tải ghế và in sơ đồ cho nhà hàng.</p>
                    <div class="mayhen_seo_card_links">
                        <a href="{{ route('docs.show', ['category' => 'seating-planner', 'slug' => 'CLI-SEAT-001']) }}" class="mayhen_seo_link_primary">Đọc hướng dẫn &rarr;</a>
                    </div>
                </article>
                <article class="mayhen_seo_card">
                    <h3 class="mayhen_seo_card_title">Vận Hành Cổng Điểm Danh QR Sảnh Cưới</h3>
                    <p class="mayhen_seo_card_desc">Quét QR 1 giây, xử lý khách phát sinh Walk-in và điểm danh ngoại tuyến khi hội trường mất sóng.</p>
                    <div class="mayhen_seo_card_links">
                        <a href="{{ route('docs.show', ['category' => 'checkin-livewall', 'slug' => 'CLI-CKIN-001']) }}" class="mayhen_seo_link_primary">Đọc hướng dẫn &rarr;</a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <div class="mayhen_seo_section_head">
                <h2 class="mayhen_seo_h2">Câu Hỏi Thường Gặp</h2>
            </div>
            <div class="mayhen_seo_faq_list">
                @foreach ($faqs as $faq)
                    <details class="mayhen_seo_faq_item">
                        <summary>{{ $faq['q'] }}</summary>
                        <p class="mayhen_seo_faq_answer">{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>

            <div class="mayhen_seo_cta_box">
                <div>
                    <h2 class="mayhen_seo_cta_title">Tiết Kiệm Hàng Chục Giờ Chốt Bàn Tiệc Trước Ngày Cưới</h2>
                    <p class="mayhen_seo_cta_desc">
                        Khởi tạo thiệp cưới {{ \App\Models\PlatformSetting::getBrandShortName() }} miễn phí ngay hôm nay và dùng thử trọn bộ công cụ quản lý khách mời hiện đại.
                    </p>
                </div>
                <div class="mayhen_seo_actions">
                    <a href="{{ route('templates.index') }}" class="mayhen_seo_btn mayhen_seo_btn--gold">Chọn Mẫu Thiệp Đẹp</a>
                    <a href="{{ route('pricing.advisor') }}" class="mayhen_seo_btn mayhen_seo_btn--ghost-light">Tư Vấn Gói 30 Giây</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

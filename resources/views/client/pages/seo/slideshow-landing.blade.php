@extends('client.layouts.master')

@section('title', 'Slide Trình Chiếu Đám Cưới 16:9 Màn LED & Xuất Video MP4 | ' . $brandName)
@section('meta_description', 'Tự thiết kế Slide trình chiếu đám cưới tỉ lệ 16:9 chuẩn màn hình LED nhà hàng trên ' . $brandName . ': biên tập trực quan kiểu Canva, đồng bộ ảnh từ thiệp cưới, nhạc nền lãng mạn và xuất file video MP4.')
@section('canonical', route('slideshow.landing'))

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
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Slide Trình Chiếu Đám Cưới 16:9', 'item' => route('slideshow.landing')],
            ],
        ],
        [
            '@type' => 'SoftwareApplication',
            'name' => 'Studio Slide Trình Chiếu Đám Cưới 16:9 ' . $brandName,
            'applicationCategory' => 'MultimediaApplication',
            'operatingSystem' => 'Web Browser',
            'url' => route('slideshow.landing'),
            'description' => 'Công cụ tạo Slide ảnh cưới tỉ lệ 16:9 chiếu màn hình LED nhà hàng và xuất file video MP4 trực tiếp trên trình duyệt.',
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
                <span>Slide trình chiếu đám cưới 16:9</span>
            </nav>

            <div class="mayhen_seo_hero_grid">
                <div>
                    <p class="mayhen_seo_kicker">✦ Màn Hình LED Nhà Hàng · Tỉ Lệ Chuẩn 16:9</p>
                    <h1 class="mayhen_seo_h1">Tạo Slide Trình Chiếu Đám Cưới 16:9 Màn LED &amp; Xuất Video MP4</h1>
                    <p class="mayhen_seo_lead">
                        Biến bộ ảnh cưới của hai bạn thành thước phim trình chiếu sân khấu trang nhã ngay trên trình duyệt — không cần phần mềm dựng phim nặng nề. Đồng bộ tự động từ thiệp cưới {{ $brandName }} và xuất file MP4 sẵn sàng chép USB mang tới nhà hàng.
                    </p>
                    <div class="mayhen_seo_actions">
                        <a href="{{ route('invitation.create') }}" class="mayhen_seo_btn mayhen_seo_btn--primary">Tạo Thiệp &amp; Slide Ngay</a>
                        <a href="{{ route('docs.show', ['category' => 'checkin-livewall', 'slug' => 'CLI-CKIN-007']) }}" class="mayhen_seo_btn mayhen_seo_btn--outline">Xem Hướng Dẫn Chi Tiết</a>
                    </div>
                </div>
                <div class="mayhen_seo_hero_media">
                    <img
                        src="{{ asset('assets/client/images/home/hero-wedding-card.webp') }}"
                        alt="Studio biên tập Slide trình chiếu đám cưới 16:9 trên {{ $brandName }}"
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
                <h2 class="mayhen_seo_h2">6 Điểm Nổi Bật Của Studio Slide Trình Chiếu {{ $brandName }}</h2>
                <p class="mayhen_seo_section_desc">
                    Thiết kế riêng cho tiêu chuẩn trình chiếu tiệc cưới tại Việt Nam — sắc nét trên màn LED cỡ lớn và vận hành an toàn kể cả khi hội trường mất mạng.
                </p>
            </div>
            <div class="mayhen_seo_grid_3">
                @foreach ($highlights as $item)
                    <article class="mayhen_seo_card">
                        <h3 class="mayhen_seo_card_title">{{ $item['title'] }}</h3>
                        <p class="mayhen_seo_card_desc">{{ $item['desc'] }}</p>
                    </article>
                @endforeach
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
                    <h2 class="mayhen_seo_cta_title">Đồng Bộ Trọn Bộ Thiệp Cưới, Slide LED &amp; Live Wall</h2>
                    <p class="mayhen_seo_cta_desc">
                        Khám phá thêm công cụ Quản Lý Khách Mời RSVP và Sơ Đồ Bàn Tiệc để ngày cưới diễn ra thật thảnh thơi.
                    </p>
                </div>
                <div class="mayhen_seo_actions">
                    <a href="{{ route('rsvp_seating.landing') }}" class="mayhen_seo_btn mayhen_seo_btn--gold">Quản Lý Khách Mời &amp; RSVP</a>
                    <a href="{{ route('pricing') }}" class="mayhen_seo_btn mayhen_seo_btn--ghost-light">Xem Bảng Giá</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

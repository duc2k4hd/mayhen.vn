@extends('client.layouts.master')

@section('title', 'Đám Cưới Online 3D, Sảnh Tiệc Cưới Trực Tuyến & Livestream LED | ' . $brandName)
@section('meta_description', 'Tổ chức Đám Cưới Online 3D (Wedding Metaverse) cùng ' . $brandName . ': 3 sảnh tiệc 3D Hoàng Gia, Biển, Vườn, Livestream từ điện thoại lên màn LED, xếp bàn 3D và lưu giữ sổ kỷ niệm cho khách ở xa.')
@section('canonical', route('metaverse.landing'))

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
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Đám Cưới Online 3D', 'item' => route('metaverse.landing')],
            ],
        ],
        [
            '@type' => 'SoftwareApplication',
            'name' => 'Đám Cưới Online 3D ' . $brandName . ' (Wedding Metaverse)',
            'applicationCategory' => 'LifestyleApplication',
            'operatingSystem' => 'Web Browser (iOS, Android, Desktop)',
            'url' => route('metaverse.landing'),
            'description' => 'Không gian tổ chức đám cưới trực tuyến 3D trên trình duyệt web dành cho cô dâu chú rể có người thân và bạn bè ở xa.',
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush

@section('content')
<div class="mayhen_seo_page">
    <section class="mayhen_seo_hero mayhen_seo_hero--emerald">
        <div class="mayhen_seo_container">
            <nav class="mayhen_seo_breadcrumb mayhen_seo_breadcrumb--light" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <span>Đám cưới online 3D</span>
            </nav>

            <div class="mayhen_seo_hero_grid">
                <div>
                    <p class="mayhen_seo_kicker">✦ Wedding Metaverse · Đặc Quyền Gói Pro VIP</p>
                    <h1 class="mayhen_seo_h1">Đám Cưới Online 3D &amp; Sảnh Tiệc Cưới Trực Tuyến Cho Khách Phương Xa</h1>
                    <p class="mayhen_seo_lead">
                        Xóa nhòa khoảng cách địa lý để bạn bè, kiều bào và người thân phương xa vẫn có thể bước vào sảnh tiệc 3D sang trọng, xem Livestream làm lễ trực tiếp trên màn hình LED, ngồi đúng bàn tiệc và gửi lời chúc chân thành ngay trên trình duyệt điện thoại.
                    </p>
                    <div class="mayhen_seo_actions">
                        <a href="{{ route('pricing') }}" class="mayhen_seo_btn mayhen_seo_btn--gold">Xem Đặc Quyền Gói Pro VIP</a>
                        <a href="{{ route('docs.show', ['category' => 'services-and-ai', 'slug' => 'CLI-SVC-019']) }}" class="mayhen_seo_btn mayhen_seo_btn--ghost-light">Xem Hướng Dẫn Thiết Lập</a>
                    </div>
                </div>
                <div class="mayhen_seo_hero_media">
                    <img
                        src="{{ asset('assets/virtual-venues/royal-crimson-marquee/v1/media/hero-couple.webp') }}"
                        alt="Không gian sảnh tiệc Đám Cưới Online 3D trên {{ $brandName }}"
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
                <h2 class="mayhen_seo_h2">3 Không Gian Sảnh Cưới 3D Tinh Tế</h2>
                <p class="mayhen_seo_section_desc">
                    Tự do lựa chọn bối cảnh phù hợp với chủ đề hôn lễ của hai bạn, đồng bộ ảnh cưới, tên cô dâu chú rể và lịch trình nghi lễ từ thiệp online.
                </p>
            </div>
            <div class="mayhen_seo_grid_3">
                @foreach ($venues as $venue)
                    <article class="mayhen_seo_card">
                        <img
                            src="{{ asset(ltrim($venue['image'], '/')) }}"
                            alt="{{ $venue['name'] }}"
                            class="mayhen_seo_venue_img"
                            width="600"
                            height="375"
                            loading="lazy"
                            decoding="async"
                        >
                        <span class="mayhen_seo_card_badge">{{ $venue['tag'] }}</span>
                        <h3 class="mayhen_seo_card_title">{{ $venue['name'] }}</h3>
                        <p class="mayhen_seo_card_desc">{{ $venue['desc'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <div class="mayhen_seo_section_head">
                <h2 class="mayhen_seo_h2">Trải Nghiệm Tiệc Cưới Trực Tuyến Trọn Vẹn</h2>
                <p class="mayhen_seo_section_desc">
                    Được thiết kế tối ưu cho điện thoại di động và kết nối ổn định, giúp mọi vị khách đều dễ dàng hòa mình vào không khí ngày vui.
                </p>
            </div>
            <div class="mayhen_seo_grid_3">
                @foreach ($features as $feature)
                    <article class="mayhen_seo_card">
                        <h3 class="mayhen_seo_card_title">{{ $feature['title'] }}</h3>
                        <p class="mayhen_seo_card_desc">{{ $feature['desc'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <div class="mayhen_seo_section_head">
                <h2 class="mayhen_seo_h2">Câu Hỏi Thường Gặp Về Đám Cưới Online 3D</h2>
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
                    <h2 class="mayhen_seo_cta_title">Kết Nối Trọn Vẹn Người Thân Bốn Phương Trong Ngày Trọng Đại</h2>
                    <p class="mayhen_seo_cta_desc">
                        Khởi tạo thiệp cưới trực tuyến và nâng cấp Gói Pro VIP để mở khóa Sảnh Cưới 3D, Thiệp Sự Kiện và toàn bộ công cụ vận hành tiệc.
                    </p>
                </div>
                <div class="mayhen_seo_actions">
                    <a href="{{ route('invitation.create') }}" class="mayhen_seo_btn mayhen_seo_btn--gold">Tạo Thiệp Cưới Ngay</a>
                    <a href="{{ route('pricing') }}" class="mayhen_seo_btn mayhen_seo_btn--ghost-light">Xem Bảng Giá</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

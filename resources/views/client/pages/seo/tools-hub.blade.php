@extends('client.layouts.master')

@section('title', 'Hệ Sinh Thái 13 Công Cụ Cưới Hỏi, Văn Hóa & Bản Mệnh Miễn Phí | ' . $brandName)
@section('meta_description', 'Tổng hợp 13 công cụ miễn phí trên ' . $brandName . ': Gieo Quẻ Kinh Dịch, Lập Lá Số Tử Vi, Thần Số Học, Tarot 78 lá, Xem Chỉ Tay AI, Bát Tự, Lịch Âm, Xem Ngày Cưới, Tổ Chức Đám Cưới và Dựng Gia Phả.')
@section('canonical', route('tools.hub'))

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/seo-hub.css') }}">
@endpush

@push('schema')
@php
    $allToolsForSchema = array_merge($destinyTools, $weddingTools);
    $itemListElements = [];
    foreach ($allToolsForSchema as $idx => $toolItem) {
        $itemListElements[] = [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'name' => $toolItem['title'],
            'url' => $toolItem['url'],
        ];
    }
@endphp
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Hệ Sinh Thái 13 Công Cụ', 'item' => route('tools.hub')],
            ],
        ],
        [
            '@type' => 'CollectionPage',
            'name' => 'Hệ Sinh Thái 13 Công Cụ Cưới Hỏi & Văn Hóa Miễn Phí',
            'url' => route('tools.hub'),
            'inLanguage' => 'vi-VN',
            'description' => 'Bộ 13 công cụ tra cứu văn hóa phương Đông, khám phá bản mệnh và chuẩn bị ngày cưới miễn phí trên ' . $brandName . '.',
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => count($itemListElements),
                'itemListElement' => $itemListElements,
            ],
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
                <span>Hệ sinh thái 13 công cụ</span>
            </nav>

            <div class="mayhen_seo_hero_grid">
                <div>
                    <p class="mayhen_seo_kicker">✦ Hệ Sinh Thái 13 Công Cụ Miễn Phí</p>
                    <h1 class="mayhen_seo_h1">13 Công Cụ Văn Hóa, Bản Mệnh &amp; Chuẩn Bị Đám Cưới Trực Tuyến</h1>
                    <p class="mayhen_seo_lead">
                        Từ Gieo Quẻ Kinh Dịch, Lập Lá Số Tử Vi, Xem Chỉ Tay AI, Tarot 78 lá cho tới Xem Ngày Cưới Tốt, Lập Kế Hoạch Ngân Sách và Dựng Gia Phả — mọi công cụ trên {{ $brandName }} đều chuẩn lịch Việt Nam UTC+7, dễ sử dụng trên điện thoại và miễn phí tra cứu.
                    </p>
                    <div class="mayhen_seo_actions">
                        <a href="{{ route('iching.index') }}" class="mayhen_seo_btn mayhen_seo_btn--primary">Gieo Quẻ Kinh Dịch Ngay</a>
                        <a href="{{ route('wedding.dates.index') }}" class="mayhen_seo_btn mayhen_seo_btn--outline">Xem Ngày Cưới Đẹp</a>
                        <a href="{{ route('templates.index') }}" class="mayhen_seo_btn mayhen_seo_btn--outline">Khám Phá Mẫu Thiệp</a>
                    </div>
                </div>
                <div class="mayhen_seo_hero_media">
                    <img
                        src="{{ asset('storage/images/client/banners/banner-home.webp') }}"
                        alt="Hệ sinh thái 13 công cụ văn hóa và chuẩn bị cưới trực tuyến {{ $brandName }}"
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
                <h2 class="mayhen_seo_h2">1. Khám Phá Bản Mệnh, Văn Hóa &amp; Tâm Linh (8 Công Cụ)</h2>
                <p class="mayhen_seo_section_desc">
                    Thuật toán tính toán minh bạch theo cổ thư và khoa học tâm lý, trình bày tinh tế bằng Tiếng Việt hiện đại — không mê tín hù dọa.
                </p>
            </div>
            <div class="mayhen_seo_grid_2">
                @foreach ($destinyTools as $tool)
                    <article class="mayhen_seo_card">
                        <span class="mayhen_seo_card_badge">{{ $tool['badge'] }}</span>
                        <h3 class="mayhen_seo_card_title">{{ $tool['title'] }}</h3>
                        <p class="mayhen_seo_card_desc">{{ $tool['desc'] }}</p>
                        <div class="mayhen_seo_card_links">
                            <a href="{{ $tool['url'] }}" class="mayhen_seo_link_primary">Mở công cụ &rarr;</a>
                            <a href="{{ $tool['secondary_url'] }}" class="mayhen_seo_link_muted">{{ $tool['secondary_label'] }}</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <div class="mayhen_seo_section_head">
                <h2 class="mayhen_seo_h2">2. Chuẩn Bị Ngày Cưới &amp; Gia Đình Việt (5 Công Cụ)</h2>
                <p class="mayhen_seo_section_desc">
                    Đồng hành cùng cô dâu chú rể và hai bên gia đình từ lúc xem ngày lành, cân đối tuổi vợ chồng, lập bảng dự toán đến lưu giữ cội nguồn dòng họ.
                </p>
            </div>
            <div class="mayhen_seo_grid_3">
                @foreach ($weddingTools as $tool)
                    <article class="mayhen_seo_card">
                        <span class="mayhen_seo_card_badge mayhen_seo_card_badge--green">{{ $tool['badge'] }}</span>
                        <h3 class="mayhen_seo_card_title">{{ $tool['title'] }}</h3>
                        <p class="mayhen_seo_card_desc">{{ $tool['desc'] }}</p>
                        <div class="mayhen_seo_card_links">
                            <a href="{{ $tool['url'] }}" class="mayhen_seo_link_primary">Trải nghiệm ngay &rarr;</a>
                            <a href="{{ $tool['secondary_url'] }}" class="mayhen_seo_link_muted">{{ $tool['secondary_label'] }}</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <div class="mayhen_seo_section_head">
                <h2 class="mayhen_seo_h2">3. Tiện Ích Cưới Nâng Cao &amp; Cộng Đồng {{ $brandName }}</h2>
                <p class="mayhen_seo_section_desc">
                    Kết nối liền mạch từ kế hoạch cưới sang thiết kế thiệp, quản lý khách mời, trình chiếu sân khấu và cộng đồng nhà cung cấp uy tín.
                </p>
            </div>
            <div class="mayhen_seo_grid_4">
                <article class="mayhen_seo_card">
                    <span class="mayhen_seo_card_badge mayhen_seo_card_badge--crimson">Kết nối</span>
                    <h3 class="mayhen_seo_card_title">Cộng Đồng Cưới Hỏi</h3>
                    <p class="mayhen_seo_card_desc">Tìm người bê tráp, thuê rạp cưới, bát đũa, nhiếp ảnh và trang điểm theo tỉnh thành gần bạn.</p>
                    <div class="mayhen_seo_card_links">
                        <a href="{{ route('community.index') }}" class="mayhen_seo_link_primary">Vào Cộng Đồng &rarr;</a>
                    </div>
                </article>
                <article class="mayhen_seo_card">
                    <span class="mayhen_seo_card_badge mayhen_seo_card_badge--crimson">Video &amp; Ảnh</span>
                    <h3 class="mayhen_seo_card_title">Reels Khoảnh Khắc Cưới</h3>
                    <p class="mayhen_seo_card_desc">Khám phá video cưới ngắn dưới 1 phút và bộ ảnh cưới đẹp từ các cặp đôi và studio khắp Việt Nam.</p>
                    <div class="mayhen_seo_card_links">
                        <a href="{{ route('reels.index') }}" class="mayhen_seo_link_primary">Xem Reels Cưới &rarr;</a>
                    </div>
                </article>
                <article class="mayhen_seo_card">
                    <span class="mayhen_seo_card_badge">Pro VIP</span>
                    <h3 class="mayhen_seo_card_title">Đám Cưới Online 3D</h3>
                    <p class="mayhen_seo_card_desc">Sảnh tiệc cưới 3D trực tuyến, phát Livestream lên màn LED cho người thân ở xa tham dự cùng lúc.</p>
                    <div class="mayhen_seo_card_links">
                        <a href="{{ route('metaverse.landing') }}" class="mayhen_seo_link_primary">Tìm hiểu 3D &rarr;</a>
                    </div>
                </article>
                <article class="mayhen_seo_card">
                    <span class="mayhen_seo_card_badge">Sân khấu LED</span>
                    <h3 class="mayhen_seo_card_title">Slide Tiệc Cưới 16:9 &amp; RSVP</h3>
                    <p class="mayhen_seo_card_desc">Biên tập Slide màn LED xuất MP4, xếp sơ đồ bàn tiệc 2D và điểm danh QR 1 giây tại sảnh cưới.</p>
                    <div class="mayhen_seo_card_links">
                        <a href="{{ route('slideshow.landing') }}" class="mayhen_seo_link_primary">Slide LED</a>
                        <a href="{{ route('rsvp_seating.landing') }}" class="mayhen_seo_link_muted">Quản lý RSVP</a>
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
                    <h2 class="mayhen_seo_cta_title">Sẵn Sàng Khởi Tạo Tấm Thiệp Cưới Đẹp Trong 5 Phút?</h2>
                    <p class="mayhen_seo_cta_desc">
                        Trải nghiệm Studio {{ $brandName }} miễn phí 0đ với 99+ mẫu thiệp Quiet Luxury, bản đồ Google Maps, RSVP và hộp mừng cưới VietQR.
                    </p>
                </div>
                <div class="mayhen_seo_actions">
                    <a href="{{ route('templates.index') }}" class="mayhen_seo_btn mayhen_seo_btn--gold">Xem Kho Mẫu Thiệp</a>
                    <a href="{{ route('docs.index') }}" class="mayhen_seo_btn mayhen_seo_btn--ghost-light">Đọc Hướng Dẫn</a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

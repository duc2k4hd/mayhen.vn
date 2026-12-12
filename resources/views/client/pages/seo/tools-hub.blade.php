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
    $faqEntities = array_map(static fn (array $faq): array => [
        '@type' => 'Question',
        'name' => $faq['q'],
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => $faq['a'],
        ],
    ], $faqs);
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
        [
            '@type' => 'FAQPage',
            'mainEntity' => $faqEntities,
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush

@section('content')
@php
    $featuredWeddingTool = $weddingTools[0] ?? null;
    $remainingWeddingTools = array_slice($weddingTools, 1);
@endphp

<div class="mayhen_seo_page mayhen_seo_hub_page">
    <!-- 1. HERO OPEN EDITORIAL 1400PX + SÂN KHẤU KẾT NỐI 13 CÔNG CỤ (SVG 60FPS) -->
    <section class="mayhen_seo_hub_hero">
        <div class="mayhen_seo_hub_container">
            <div class="mayhen_seo_hub_hero_grid">
                <div class="mayhen_seo_hub_hero_copy">
                    <div class="mayhen_seo_hub_eyebrow">
                        <span class="mayhen_seo_hub_live_dot" aria-hidden="true"></span>
                        <span>{{ mb_strtoupper($brandName, 'UTF-8') }} · HỆ SINH THÁI 13 CÔNG CỤ MIỄN PHÍ</span>
                    </div>

                    <h1 class="mayhen_seo_hub_h1">
                        13 Công Cụ Văn Hóa, Bản Mệnh &amp; <em>Chuẩn Bị Đám Cưới</em> Trực Tuyến
                    </h1>

                    <p class="mayhen_seo_hub_lead">
                        Từ Gieo Quẻ Kinh Dịch, Lập Lá Số Tử Vi, Xem Chỉ Tay AI, Tarot 78 lá đến Xem Ngày Cưới Tốt, Lập Kế Hoạch 3D và Dựng Gia Phả — mọi công cụ trên {{ $brandName }} đều chuẩn lịch Việt Nam UTC+7, trình bày tinh gọn trên điện thoại và miễn phí tra cứu.
                    </p>

                    <div class="mayhen_seo_hub_metrics">
                        <div class="mayhen_seo_hub_metric">
                            <strong>13+</strong>
                            <span>Công cụ chuyên sâu</span>
                        </div>
                        <div class="mayhen_seo_hub_metric">
                            <strong>UTC+7</strong>
                            <span>Chuẩn lịch Việt Nam</span>
                        </div>
                        <div class="mayhen_seo_hub_metric">
                            <strong>Miễn phí</strong>
                            <span>Tra cứu tức thì</span>
                        </div>
                    </div>

                    <div class="mayhen_seo_hub_actions">
                        <a href="{{ route('iching.index') }}" class="mayhen_seo_hub_btn mayhen_seo_hub_btn--primary">Gieo Quẻ Kinh Dịch Ngay</a>
                        <a href="{{ route('wedding.dates.index') }}" class="mayhen_seo_hub_btn mayhen_seo_hub_btn--outline">Xem Ngày Cưới Đẹp</a>
                        <a href="{{ route('templates.index') }}" class="mayhen_seo_hub_btn mayhen_seo_hub_btn--outline">Kho Mẫu Thiệp</a>
                    </div>
                </div>

                <!-- Sân khấu Đồ họa Kết nối Hệ sinh thái 13 Công cụ (Pure SVG + CSS 60fps, không đóng card) -->
                <div class="mayhen_seo_hub_stage" aria-hidden="true">
                    <svg class="mayhen_seo_hub_svg" viewBox="0 0 540 330" fill="none">
                        <!-- 2 Vòng quỹ đạo đồng tâm quay ngược chiều -->
                        <g class="mayhen_seo_hub_orbit_outer">
                            <circle cx="270" cy="165" r="126" stroke="rgba(184, 139, 66, 0.34)" stroke-width="1" stroke-dasharray="4 6"/>
                            <circle cx="270" cy="39" r="3" fill="#B88B42"/>
                            <circle cx="270" cy="291" r="3" fill="#85182A"/>
                        </g>
                        <g class="mayhen_seo_hub_orbit_inner">
                            <circle cx="270" cy="165" r="84" stroke="rgba(133, 24, 42, 0.24)" stroke-width="1" stroke-dasharray="2 5"/>
                            <circle cx="354" cy="165" r="2.8" fill="#1E4D3B"/>
                            <circle cx="186" cy="165" r="2.8" fill="#B88B42"/>
                        </g>

                        <!-- 6 Đường nối Bézier từ tâm đến 6 vệ tinh công cụ -->
                        <path id="mhHubPath1" d="M 270 165 C 210 118, 155 82, 92 66" stroke="rgba(184, 139, 66, 0.42)" stroke-width="1.15" stroke-dasharray="4 5" class="mayhen_seo_hub_flow"/>
                        <path id="mhHubPath2" d="M 270 165 C 204 165, 146 165, 76 165" stroke="rgba(133, 24, 42, 0.36)" stroke-width="1.15" stroke-dasharray="4 5" class="mayhen_seo_hub_flow"/>
                        <path id="mhHubPath3" d="M 270 165 C 210 212, 155 248, 92 264" stroke="rgba(184, 139, 66, 0.42)" stroke-width="1.15" stroke-dasharray="4 5" class="mayhen_seo_hub_flow"/>
                        <path id="mhHubPath4" d="M 270 165 C 330 118, 385 82, 448 66" stroke="rgba(30, 77, 59, 0.38)" stroke-width="1.15" stroke-dasharray="4 5" class="mayhen_seo_hub_flow"/>
                        <path id="mhHubPath5" d="M 270 165 C 336 165, 394 165, 464 165" stroke="rgba(133, 24, 42, 0.36)" stroke-width="1.15" stroke-dasharray="4 5" class="mayhen_seo_hub_flow"/>
                        <path id="mhHubPath6" d="M 270 165 C 330 212, 385 248, 448 264" stroke="rgba(30, 77, 59, 0.38)" stroke-width="1.15" stroke-dasharray="4 5" class="mayhen_seo_hub_flow"/>

                        <!-- 6 Hạt xung tín hiệu chạy 60fps -->
                        <circle r="3.2" fill="#85182A"><animateMotion dur="4.6s" repeatCount="indefinite"><mpath href="#mhHubPath1"/></animateMotion></circle>
                        <circle r="3.2" fill="#B88B42"><animateMotion dur="5.2s" repeatCount="indefinite" begin="0.8s"><mpath href="#mhHubPath2"/></animateMotion></circle>
                        <circle r="3.2" fill="#85182A"><animateMotion dur="4.8s" repeatCount="indefinite" begin="1.4s"><mpath href="#mhHubPath3"/></animateMotion></circle>
                        <circle r="3.2" fill="#1E4D3B"><animateMotion dur="5s" repeatCount="indefinite" begin="0.4s"><mpath href="#mhHubPath4"/></animateMotion></circle>
                        <circle r="3.2" fill="#85182A"><animateMotion dur="4.4s" repeatCount="indefinite" begin="1.1s"><mpath href="#mhHubPath5"/></animateMotion></circle>
                        <circle r="3.2" fill="#1E4D3B"><animateMotion dur="5.4s" repeatCount="indefinite" begin="1.8s"><mpath href="#mhHubPath6"/></animateMotion></circle>

                        <!-- Vòng radar tâm -->
                        <circle cx="270" cy="165" r="54" stroke="rgba(133, 24, 42, 0.22)" stroke-width="1" class="mayhen_seo_hub_radar"/>
                        <circle cx="270" cy="165" r="46" fill="#FFFDF9" stroke="#C9A66B" stroke-width="1.4"/>
                        <circle cx="270" cy="165" r="40" stroke="rgba(133, 24, 42, 0.18)" stroke-width="1"/>
                        <text x="270" y="160" text-anchor="middle" fill="#85182A" font-size="22" font-weight="600" font-family="Playfair Display, Times New Roman, serif">13+</text>
                        <text x="270" y="177" text-anchor="middle" fill="#6B6156" font-size="8.5" font-weight="700" letter-spacing="1.4">CÔNG CỤ</text>

                        <!-- 3 Nút vệ tinh trái: Bản Mệnh & Cổ Học -->
                        <g>
                            <rect x="20" y="48" width="108" height="36" rx="18" fill="#FFFDF9" stroke="#DEC9A4" stroke-width="1"/>
                            <circle cx="38" cy="66" r="3" fill="#85182A"/>
                            <text x="48" y="70" fill="#1F1915" font-size="11" font-weight="600">Kinh Dịch</text>
                        </g>
                        <g>
                            <rect x="8" y="147" width="114" height="36" rx="18" fill="#FFFDF9" stroke="#DEC9A4" stroke-width="1"/>
                            <circle cx="26" cy="165" r="3" fill="#B88B42"/>
                            <text x="36" y="169" fill="#1F1915" font-size="11" font-weight="600">Tử Vi · Bát Tự</text>
                        </g>
                        <g>
                            <rect x="20" y="246" width="112" height="36" rx="18" fill="#FFFDF9" stroke="#DEC9A4" stroke-width="1"/>
                            <circle cx="38" cy="264" r="3" fill="#85182A"/>
                            <text x="48" y="268" fill="#1F1915" font-size="11" font-weight="600">Tarot · Chỉ Tay</text>
                        </g>

                        <!-- 3 Nút vệ tinh phải: Cưới Hỏi & Gia Đình -->
                        <g>
                            <rect x="408" y="48" width="118" height="36" rx="18" fill="#FFFDF9" stroke="#C7DFD4" stroke-width="1"/>
                            <circle cx="426" cy="66" r="3" fill="#1E4D3B"/>
                            <text x="436" y="70" fill="#1F1915" font-size="11" font-weight="600">Xem Ngày Cưới</text>
                        </g>
                        <g>
                            <rect x="416" y="147" width="116" height="36" rx="18" fill="#FFFDF9" stroke="#DEC9A4" stroke-width="1"/>
                            <circle cx="434" cy="165" r="3" fill="#85182A"/>
                            <text x="444" y="169" fill="#1F1915" font-size="11" font-weight="600">Lịch Âm UTC+7</text>
                        </g>
                        <g>
                            <rect x="408" y="246" width="118" height="36" rx="18" fill="#FFFDF9" stroke="#C7DFD4" stroke-width="1"/>
                            <circle cx="426" cy="264" r="3" fill="#1E4D3B"/>
                            <text x="436" y="268" fill="#1F1915" font-size="11" font-weight="600">Gia Phả · Cưới 3D</text>
                        </g>
                    </svg>
                    <div class="mayhen_seo_hub_stage_caption">
                        <span>Bản Mệnh &amp; Cổ Học</span>
                        <span>·</span>
                        <span>Chuẩn Bị Ngày Cưới</span>
                        <span>·</span>
                        <span>Thiệp &amp; Không Gian 3D</span>
                    </div>
                </div>
            </div>

            <!-- Thanh nhảy nhanh theo chương (cuộn ngang mượt trên Mobile) -->
            <nav class="mayhen_seo_hub_jumpbar" aria-label="Điều hướng nhanh các nhóm công cụ">
                <a href="#nhom-ban-menh" class="mayhen_seo_hub_jump_link"><span>01</span> Bản Mệnh &amp; Văn Hóa (8)</a>
                <a href="#nhom-ngay-cuoi" class="mayhen_seo_hub_jump_link"><span>02</span> Ngày Cưới &amp; Gia Đình (5)</a>
                <a href="#nhom-tien-ich" class="mayhen_seo_hub_jump_link"><span>03</span> Tiện Ích 3D &amp; Cộng Đồng (4)</a>
                <a href="#nhom-hoi-dap" class="mayhen_seo_hub_jump_link"><span>04</span> Câu Hỏi Thường Gặp</a>
            </nav>
        </div>
    </section>

    <div class="mayhen_seo_hub_container">
        <!-- 2. CHƯƠNG 01: KHÁM PHÁ BẢN MỆNH, VĂN HÓA & TÂM LINH (8 CÔNG CỤ — DANH MỤC MỞ HAIRLINE, 0 CARD) -->
        <section class="mayhen_seo_hub_section" id="nhom-ban-menh">
            <div class="mayhen_seo_hub_sec_head">
                <div class="mayhen_seo_hub_sec_title_wrap">
                    <span class="mayhen_seo_hub_sec_num">01</span>
                    <div>
                        <div class="mayhen_seo_hub_sec_kicker">CỔ HỌC &amp; TÂM LÝ HỌC HIỆN ĐẠI</div>
                        <h2 class="mayhen_seo_hub_h2">Khám Phá Bản Mệnh, Văn Hóa &amp; Tâm Linh</h2>
                    </div>
                </div>
                <p class="mayhen_seo_hub_sec_desc">
                    Thuật toán tính toán minh bạch theo cổ thư và khoa học tâm lý, trình bày tinh tế bằng Tiếng Việt hiện đại — không mê tín hù dọa.
                </p>
            </div>

            <div class="mayhen_seo_hub_index_grid">
                @foreach ($destinyTools as $idx => $tool)
                    <article class="mayhen_seo_hub_row">
                        <div class="mayhen_seo_hub_row_top">
                            <span class="mayhen_seo_hub_row_num">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="mayhen_seo_hub_row_tag">{{ $tool['badge'] }}</span>
                        </div>
                        <h3 class="mayhen_seo_hub_row_title">
                            <a href="{{ $tool['url'] }}">{{ $tool['title'] }}</a>
                        </h3>
                        <p class="mayhen_seo_hub_row_desc">{{ $tool['desc'] }}</p>
                        <div class="mayhen_seo_hub_row_actions">
                            <a href="{{ $tool['url'] }}" class="mayhen_seo_hub_action_main">Mở công cụ <span aria-hidden="true">&rarr;</span></a>
                            <a href="{{ $tool['secondary_url'] }}" class="mayhen_seo_hub_action_sub">{{ $tool['secondary_label'] }}</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <!-- 3. CHƯƠNG 02: CHUẨN BỊ NGÀY CƯỚI & GIA ĐÌNH VIỆT (5 CÔNG CỤ — BỐ CỤC 1 NỔI BẬT + LƯỚI 2x2 CÂN ĐỐI) -->
        <section class="mayhen_seo_hub_section mayhen_seo_hub_section--hairline" id="nhom-ngay-cuoi">
            <div class="mayhen_seo_hub_sec_head">
                <div class="mayhen_seo_hub_sec_title_wrap">
                    <span class="mayhen_seo_hub_sec_num">02</span>
                    <div>
                        <div class="mayhen_seo_hub_sec_kicker">HỶ SỰ &amp; CỘI NGUỒN GIA ĐÌNH VIỆT</div>
                        <h2 class="mayhen_seo_hub_h2">Chuẩn Bị Ngày Cưới &amp; Gia Đình Việt</h2>
                    </div>
                </div>
                <p class="mayhen_seo_hub_sec_desc">
                    Đồng hành cùng cô dâu chú rể và hai bên gia đình từ lúc xem ngày lành, cân đối tuổi vợ chồng, lập bảng dự toán đến lưu giữ cội nguồn dòng họ.
                </p>
            </div>

            <div class="mayhen_seo_hub_wedding_split">
                @if ($featuredWeddingTool)
                    <article class="mayhen_seo_hub_featured">
                        <div class="mayhen_seo_hub_featured_top">
                            <span class="mayhen_seo_hub_row_tag mayhen_seo_hub_row_tag--jade">{{ $featuredWeddingTool['badge'] }}</span>
                            <span class="mayhen_seo_hub_featured_mark">01 / 05</span>
                        </div>
                        <h3 class="mayhen_seo_hub_featured_title">
                            <a href="{{ $featuredWeddingTool['url'] }}">{{ $featuredWeddingTool['title'] }}</a>
                        </h3>
                        <p class="mayhen_seo_hub_featured_desc">{{ $featuredWeddingTool['desc'] }}</p>

                        <div class="mayhen_seo_hub_featured_points">
                            <span>Đối chiếu 12 Giờ Hoàng Đạo &amp; Kiến Trừ</span>
                            <span>So sánh trực quan 2–5 ngày cưới cùng lúc</span>
                            <span>Đồng bộ thẳng sang Kế hoạch cưới 3D</span>
                        </div>

                        <div class="mayhen_seo_hub_row_actions" style="margin-top: auto; padding-top: 18px;">
                            <a href="{{ $featuredWeddingTool['url'] }}" class="mayhen_seo_hub_btn mayhen_seo_hub_btn--primary">Trải Nghiệm Ngay &rarr;</a>
                            <a href="{{ $featuredWeddingTool['secondary_url'] }}" class="mayhen_seo_hub_action_sub">{{ $featuredWeddingTool['secondary_label'] }}</a>
                        </div>
                    </article>
                @endif

                <div class="mayhen_seo_hub_wedding_grid">
                    @foreach ($remainingWeddingTools as $idx => $tool)
                        <article class="mayhen_seo_hub_row">
                            <div class="mayhen_seo_hub_row_top">
                                <span class="mayhen_seo_hub_row_num">{{ str_pad((string) ($idx + 2), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="mayhen_seo_hub_row_tag mayhen_seo_hub_row_tag--jade">{{ $tool['badge'] }}</span>
                            </div>
                            <h3 class="mayhen_seo_hub_row_title">
                                <a href="{{ $tool['url'] }}">{{ $tool['title'] }}</a>
                            </h3>
                            <p class="mayhen_seo_hub_row_desc">{{ $tool['desc'] }}</p>
                            <div class="mayhen_seo_hub_row_actions">
                                <a href="{{ $tool['url'] }}" class="mayhen_seo_hub_action_main">Trải nghiệm ngay <span aria-hidden="true">&rarr;</span></a>
                                <a href="{{ $tool['secondary_url'] }}" class="mayhen_seo_hub_action_sub">{{ $tool['secondary_label'] }}</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- 4. CHƯƠNG 03: TIỆN ÍCH CƯỚI NÂNG CAO & CỘNG ĐỒNG (DẢI 4 CỘT MỞ HAIRLINE DỌC) -->
        <section class="mayhen_seo_hub_section mayhen_seo_hub_section--hairline" id="nhom-tien-ich">
            <div class="mayhen_seo_hub_sec_head">
                <div class="mayhen_seo_hub_sec_title_wrap">
                    <span class="mayhen_seo_hub_sec_num">03</span>
                    <div>
                        <div class="mayhen_seo_hub_sec_kicker">HỆ SINH THÁI KẾT NỐI TRỌN VẸN</div>
                        <h2 class="mayhen_seo_hub_h2">Tiện Ích Cưới Nâng Cao &amp; Cộng Đồng {{ $brandName }}</h2>
                    </div>
                </div>
                <p class="mayhen_seo_hub_sec_desc">
                    Kết nối liền mạch từ kế hoạch cưới sang thiết kế thiệp, quản lý khách mời, trình chiếu sân khấu và cộng đồng nhà cung cấp uy tín.
                </p>
            </div>

            <div class="mayhen_seo_hub_quad_strip">
                <article class="mayhen_seo_hub_quad_col mayhen_seo_hub_quad_col--crimson">
                    <div class="mayhen_seo_hub_quad_kicker">01 · KẾT NỐI ĐỊA PHƯƠNG</div>
                    <h3><a href="{{ route('community.index') }}">Cộng Đồng Cưới Hỏi</a></h3>
                    <p>Tìm người bê tráp, thuê rạp cưới, bát đũa, nhiếp ảnh và trang điểm theo tỉnh thành gần bạn.</p>
                    <a href="{{ route('community.index') }}" class="mayhen_seo_hub_action_main">Vào Cộng Đồng &rarr;</a>
                </article>

                <article class="mayhen_seo_hub_quad_col mayhen_seo_hub_quad_col--gold">
                    <div class="mayhen_seo_hub_quad_kicker">02 · VIDEO &amp; ẢNH NGẮN</div>
                    <h3><a href="{{ route('reels.index') }}">Reels Khoảnh Khắc Cưới</a></h3>
                    <p>Khám phá video cưới ngắn dưới 1 phút và bộ ảnh cưới đẹp từ các cặp đôi và studio khắp Việt Nam.</p>
                    <a href="{{ route('reels.index') }}" class="mayhen_seo_hub_action_main">Xem Reels Cưới &rarr;</a>
                </article>

                <article class="mayhen_seo_hub_quad_col mayhen_seo_hub_quad_col--jade">
                    <div class="mayhen_seo_hub_quad_kicker">03 · PRO VIP 3D</div>
                    <h3><a href="{{ route('metaverse.landing') }}">Đám Cưới Online 3D</a></h3>
                    <p>Sảnh tiệc cưới 3D trực tuyến, phát Livestream lên màn LED cho người thân ở xa tham dự cùng lúc.</p>
                    <a href="{{ route('metaverse.landing') }}" class="mayhen_seo_hub_action_main">Tìm hiểu 3D &rarr;</a>
                </article>

                <article class="mayhen_seo_hub_quad_col mayhen_seo_hub_quad_col--crimson">
                    <div class="mayhen_seo_hub_quad_kicker">04 · SÂN KHẤU LED &amp; RSVP</div>
                    <h3><a href="{{ route('slideshow.landing') }}">Slide Tiệc Cưới 16:9 &amp; RSVP</a></h3>
                    <p>Biên tập Slide màn LED xuất MP4, xếp sơ đồ bàn tiệc 2D và điểm danh QR 1 giây tại sảnh cưới.</p>
                    <div class="mayhen_seo_hub_row_actions">
                        <a href="{{ route('slideshow.landing') }}" class="mayhen_seo_hub_action_main">Slide LED &rarr;</a>
                        <a href="{{ route('rsvp_seating.landing') }}" class="mayhen_seo_hub_action_sub">Quản lý RSVP</a>
                    </div>
                </article>
            </div>
        </section>

        <!-- 5. CHƯƠNG 04: CÂU HỎI THƯỜNG GẶP (2 CỘT STICKY TẠP CHÍ) + DẢI CTA CUỐI TRANG -->
        <section class="mayhen_seo_hub_section mayhen_seo_hub_section--hairline" id="nhom-hoi-dap">
            <div class="mayhen_seo_hub_faq_layout">
                <div class="mayhen_seo_hub_faq_aside">
                    <div class="mayhen_seo_hub_sec_kicker">04 · GIẢI ĐÁP NHANH</div>
                    <h2 class="mayhen_seo_hub_h2">Câu Hỏi Thường Gặp</h2>
                    <p class="mayhen_seo_hub_sec_desc" style="margin-top: 8px;">
                        Minh bạch về chi phí, chuẩn thuật toán lịch Việt Nam UTC+7 và chính sách bảo mật dữ liệu cá nhân.
                    </p>
                    <div class="mayhen_seo_hub_faq_trust">
                        <div><strong>0đ</strong><span>Tra cứu cốt lõi</span></div>
                        <div><strong>UTC+7</strong><span>Thuật toán Việt</span></div>
                        <div><strong>91/2025</strong><span>Bảo vệ dữ liệu</span></div>
                    </div>
                </div>

                <div class="mayhen_seo_hub_faq_list">
                    @foreach ($faqs as $idx => $faq)
                        <details class="mayhen_seo_hub_faq_item" @if ($idx === 0) open @endif>
                            <summary class="mayhen_seo_hub_faq_q">
                                <span class="mayhen_seo_hub_faq_num">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="mayhen_seo_hub_faq_text">{{ $faq['q'] }}</span>
                            </summary>
                            <p class="mayhen_seo_hub_faq_a">{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>

            <div class="mayhen_seo_hub_cta">
                <div class="mayhen_seo_hub_cta_copy">
                    <div class="mayhen_seo_hub_cta_kicker">✦ {{ mb_strtoupper($brandName, 'UTF-8') }} STUDIO</div>
                    <h2 class="mayhen_seo_hub_cta_title">Sẵn Sàng Khởi Tạo Tấm Thiệp Cưới Đẹp Trong 5 Phút?</h2>
                    <p class="mayhen_seo_hub_cta_desc">
                        Trải nghiệm Studio {{ $brandName }} miễn phí 0đ với 99+ mẫu thiệp Quiet Luxury, bản đồ Google Maps, RSVP và hộp mừng cưới VietQR.
                    </p>
                </div>
                <div class="mayhen_seo_hub_cta_actions">
                    <a href="{{ route('templates.index') }}" class="mayhen_seo_btn mayhen_seo_btn--gold">Xem Kho Mẫu Thiệp &rarr;</a>
                    <a href="{{ route('docs.index') }}" class="mayhen_seo_btn mayhen_seo_btn--ghost-light">Đọc Hướng Dẫn</a>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection

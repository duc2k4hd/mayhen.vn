@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $siteUrl = rtrim(route('home'), '/');
    $canonicalUrl = $pageMeta['canonical'] ?? route('marriage.caoly.index');

    $caoLyFaqs = [
        [
            'q' => 'Cao Ly Đầu Hình là gì?',
            'a' => 'Cao Ly Đầu Hình là phương pháp xem tuổi vợ chồng theo quan niệm dân gian, kết hợp Thiên Can năm sinh của người chồng với Địa Chi năm sinh của người vợ (Nam dụng Can – Nữ dụng Chi) tạo thành 120 tổ hợp tra cứu tham khảo.',
        ],
        [
            'q' => 'Cao Ly Đầu Hình có nguồn gốc từ đâu?',
            'a' => 'Nguồn gốc lịch sử chính xác của Cao Ly Đầu Hình chưa được xác định rõ. Phương pháp này thường được biết đến tại Việt Nam qua các bản biên soạn và ấn bản dân gian về xem tuổi vợ chồng (như các bản gắn tên Viên Tài – Hà Tấn Phát hoặc Đoàn Văn Đẩu).',
        ],
        [
            'q' => 'Nam dụng Can – Nữ dụng Chi nghĩa là gì?',
            'a' => 'Nam dụng Can – Nữ dụng Chi là quy tắc lấy Thiên Can trong năm sinh Âm lịch của người chồng ghép với Địa Chi trong năm sinh Âm lịch của người vợ. Vì là phép tra có hướng, việc đảo vai trò chồng – vợ sẽ tạo ra một tổ hợp khác.',
        ],
        [
            'q' => 'Vì sao có đúng 120 tổ hợp Cao Ly Đầu Hình?',
            'a' => 'Hệ Can Chi gồm 10 Thiên Can (Giáp đến Quý) và 12 Địa Chi (Tý đến Hợi). Khi ghép 10 Thiên Can của nam với 12 Địa Chi của nữ, ta có đúng 10 × 12 = 120 tổ hợp tra cứu có hướng.',
        ],
        [
            'q' => 'Cao Ly Đầu Hình tính theo năm âm hay năm dương? Sinh trước Tết tra năm nào?',
            'a' => 'Cao Ly Đầu Hình tính theo năm Âm lịch. Người sinh vào tháng 1 hoặc đầu tháng 2 Dương lịch trước ngày Mùng 1 Tết Nguyên Đán vẫn thuộc Can Chi của năm Âm lịch trước đó; bạn có thể kiểm tra nhanh bằng công cụ Đổi Ngày Âm Dương trên Mây Hẹn.',
        ],
        [
            'q' => 'Cao Ly Đầu Hình khác Cung Phi Bát Trạch như thế nào?',
            'a' => 'Cao Ly Đầu Hình chỉ dùng Thiên Can chồng ghép với Địa Chi vợ (120 tổ hợp dân gian), trong khi Cung Phi Bát Trạch tính quẻ Cung Phi (Bát Quái) của cả hai người để đối chiếu 8 hướng Du Niên (Sinh Khí, Thiên Y, Diên Niên, Phục Vị...). Hai hệ thống hoàn toàn độc lập.',
        ],
        [
            'q' => 'Vì sao kết quả Cao Ly Đầu Hình giữa các website khác nhau?',
            'a' => 'Do Cao Ly Đầu Hình lưu truyền qua nhiều bản in, bản sao chép và cách biên soạn dân gian khác nhau nên tồn tại dị bản ở một số tổ hợp. Mây Hẹn công khai mã tổ hợp, phiên bản dữ liệu và ghi chú dị bản thay vì khẳng định một bản duy nhất.',
        ],
        [
            'q' => 'Gặp Ngũ Biệt Ly hoặc Lục Tuyệt Mạng có phải chắc chắn chia tay hay xấu về tuổi thọ không?',
            'a' => 'Không. Đây là tên gọi ước lệ trong tài liệu dân gian, hoàn toàn không phải chẩn đoán về tuổi thọ, bệnh tật hay kết cục ly hôn. Hôn nhân bền vững được quyết định bởi giao tiếp, sự tôn trọng và trách nhiệm thực tế của hai người.',
        ],
        [
            'q' => 'Cao Ly Đầu Hình có dự đoán chính xác hôn nhân không?',
            'a' => 'Không. Công cụ có thể đảm bảo tính đúng quy tắc chuyển đổi Can Chi và đối chiếu nhất quán 120 tổ hợp, nhưng Cao Ly Đầu Hình là quan niệm dân gian mang tính tham khảo văn hóa, không phải phương pháp khoa học dự đoán tương lai hôn nhân.',
        ],
        [
            'q' => 'Tra cứu Cao Ly Đầu Hình trên Mây Hẹn có miễn phí và cần đăng nhập không?',
            'a' => 'Hoàn toàn miễn phí và không cần đăng nhập. Bạn có thể nhập năm sinh Âm lịch, xoay Vòng Thiên Văn Đồng Ngọc và tra cứu toàn bộ bảng 120 tổ hợp ngay trên trình duyệt mà không gửi thông tin cá nhân lên máy chủ.',
        ],
    ];

    $caoLySchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $siteUrl . '/#organization',
                'name' => 'Thiệp cưới ' . \App\Models\PlatformSetting::getBrandShortName(),
                'alternateName' => $brandName,
                'url' => $siteUrl,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => asset('assets/client/images/logo.webp'),
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $siteUrl . '/#website',
                'name' => $brandName,
                'url' => $siteUrl,
                'inLanguage' => 'vi-VN',
                'publisher' => ['@id' => $siteUrl . '/#organization'],
            ],
            [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl . '#webpage',
                'url' => $canonicalUrl,
                'name' => ($pageMeta['title'] ?? 'Cao Ly Đầu Hình – Tra Cứu 120 Tổ Hợp Can Chi') . ' | ' . $brandName,
                'description' => $pageMeta['meta_description'],
                'inLanguage' => 'vi-VN',
                'isPartOf' => ['@id' => $siteUrl . '/#website'],
                'publisher' => ['@id' => $siteUrl . '/#organization'],
                'mainEntity' => ['@id' => $canonicalUrl . '#app'],
            ],
            [
                '@type' => 'WebApplication',
                '@id' => $canonicalUrl . '#app',
                'name' => 'Công cụ tra cứu Cao Ly Đầu Hình 120 Tổ Hợp — ' . $brandName,
                'description' => 'Công cụ tra cứu 120 tổ hợp Thiên Can – Địa Chi theo phương pháp Cao Ly Đầu Hình (Nam dụng Can – Nữ dụng Chi) trong văn hóa dân gian Việt Nam.',
                'url' => $canonicalUrl,
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'All',
                'inLanguage' => 'vi-VN',
                'isAccessibleForFree' => true,
                'publisher' => ['@id' => $siteUrl . '/#organization'],
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'VND'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Công cụ miễn phí', 'item' => route('tools.hub')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => 'Cao Ly Đầu Hình', 'item' => route('marriage.caoly.index')],
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(static fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => $item['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $item['a'],
                    ],
                ], $caoLyFaqs),
            ],
        ],
    ];
@endphp

@section('title', $pageMeta['title'])
@section('meta_description', $pageMeta['meta_description'])
@section('canonical', $canonicalUrl)

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/marriage.css') }}?v={{ filemtime(public_path('assets/client/css/pages/marriage.css')) }}">
@endpush

@push('schema')
    <script type="application/ld+json">{!! json_encode($caoLySchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="mayhen_marriage_page mayhen_cao_ly_landing">
    {{-- =====================================================================
         BAND 1: HERO 2 CỘT CHUẨN LANDING PAGE (TƯƠNG TỰ /gia-pha)
         ===================================================================== --}}
    <section class="mayhen_marriage_hero mayhen_cao_ly_hero">
        <div class="mayhen_marriage_container mayhen_marriage_container--wide">
            <div class="mayhen_cao_ly_hero_grid">
                {{-- Cột Trái: Editorial Copy + CTA đồng tông + Dải 3 điểm nhấn --}}
                <div class="mayhen_cao_ly_hero_copy">
                    <span class="mayhen_cao_ly_kicker">
                        <span class="mayhen_cao_ly_eyebrow_dot" aria-hidden="true"></span>
                        Duyên Hợp Mây Hẹn &bull; 120 Tổ Hợp Can Chồng &times; Chi Vợ
                    </span>

                    @if ($subView === null)
                        <h1 class="mayhen_cao_ly_hero_h1">
                            <span>Cao Ly Đầu Hình</span> –<br><span>Tra Cứu 120 Tổ Hợp Can Chi</span>
                        </h1>
                    @else
                        <h1 class="mayhen_cao_ly_hero_h1">{{ $pageMeta['h1'] }}</h1>
                    @endif

                    <p class="mayhen_cao_ly_hero_lead">
                        <strong>Cao Ly Đầu Hình</strong> là phương pháp xem tuổi vợ chồng theo quan niệm dân gian, sử dụng nguyên tắc <strong>Nam dụng Can – Nữ dụng Chi</strong>: kết hợp 10 Thiên Can năm sinh của nam với 12 Địa Chi năm sinh của nữ tạo thành <strong>120 tổ hợp tra cứu có hướng</strong>. <em>Kết quả mang tính tham khảo văn hóa, không phải dự đoán khoa học về hôn nhân.</em>
                    </p>

                    <div class="mayhen_cao_ly_hero_actions">
                        <a href="#vong-tra-cao-ly" class="mayhen_cao_ly_btn_primary">
                            <span>Mở Vòng Tra</span>
                            <span class="mayhen_cao_ly_btn_pill">Miễn phí</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="#bang-tra-120" class="mayhen_cao_ly_btn_outline">
                            Bảng 120 Quẻ
                        </a>
                        @auth
                            <a href="{{ route('marriage.book.index') }}" class="mayhen_cao_ly_btn_gold">
                                Sổ Nhân Duyên
                            </a>
                        @else
                            <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_cao_ly_btn_gold">
                                Xem Tuổi Tổng Hợp
                            </a>
                        @endauth
                    </div>

                    <div class="mayhen_cao_ly_hero_metrics" aria-label="Điểm nổi bật">
                        <div class="mayhen_cao_ly_hero_metric">
                            <strong>120 Tổ Hợp</strong>
                            <span>10 Thiên Can &times; 12 Địa Chi</span>
                        </div>
                        <div class="mayhen_cao_ly_hero_metric">
                            <strong>6 Lục Cảnh</strong>
                            <span>Diễn giải nhân văn, thực tế</span>
                        </div>
                        <div class="mayhen_cao_ly_hero_metric">
                            <strong>100% Miễn Phí</strong>
                            <span>Tra tức thì, 0 quảng cáo rác</span>
                        </div>
                    </div>
                </div>

                {{-- Cột Phải: Khung Tra Nhanh Năm Sinh & Xem Trước Quẻ Tương Tác --}}
                <div class="mayhen_cao_ly_hero_visual" aria-label="Tra nhanh Cao Ly Đầu Hình theo năm sinh">
                    <div class="mayhen_cao_ly_hero_vbar">
                        <div class="mayhen_cao_ly_presets" role="group" aria-label="Thử nhanh cặp tuổi phổ biến">
                            <span class="mayhen_cao_ly_preset_label">Thử nhanh:</span>
                            <button type="button" class="mayhen_cao_ly_preset_btn is-active" data-cl-pair="2004,2002">04 &times; 02</button>
                            <button type="button" class="mayhen_cao_ly_preset_btn" data-cl-pair="1995,1998">95 &times; 98</button>
                            <button type="button" class="mayhen_cao_ly_preset_btn" data-cl-pair="1997,1999">97 &times; 99</button>
                            <button type="button" class="mayhen_cao_ly_preset_btn" data-cl-pair="2000,2002">00 &times; 02</button>
                        </div>
                        <a href="#vong-tra-cao-ly" class="mayhen_cao_ly_hero_vlink">Vòng tròn &darr;</a>
                    </div>

                    <div class="mayhen_cao_ly_hero_canvas">
                        <div class="mayhen_cao_ly_quick_head">
                            <span class="mayhen_cao_ly_quick_title">Nhập năm sinh Âm lịch</span>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span id="mayhenCaoLyYearReadout" class="mayhen_cao_ly_year_readout">Giáp Thân &times; Nhâm Ngọ</span>
                                <button type="button" id="mayhenCaoLyResetBtn" class="mayhen_cao_ly_preset_btn" title="Đặt lại về mặc định">Đặt lại</button>
                            </div>
                        </div>

                        <div class="mayhen_cao_ly_year_grid">
                            <div class="mayhen_marriage_field">
                                <label for="mayhenCaoLyHusbandYear" class="mayhen_cao_ly_label_jade">Năm sinh chồng (Âm lịch)</label>
                                <input type="number" id="mayhenCaoLyHusbandYear" class="mayhen_marriage_input" value="2004" min="1920" max="2030" inputmode="numeric" placeholder="VD: 2004">
                            </div>
                            <button type="button" id="mayhenCaoLySwapBtn" class="mayhen_cao_ly_swap_btn" title="Đảo vai trò Chồng ↔ Vợ để xem phép tra có hướng" aria-label="Đảo năm sinh chồng và vợ">
                                &#8644;
                            </button>
                            <div class="mayhen_marriage_field">
                                <label for="mayhenCaoLyWifeYear" class="mayhen_cao_ly_label_crimson">Năm sinh vợ (Âm lịch)</label>
                                <input type="number" id="mayhenCaoLyWifeYear" class="mayhen_marriage_input" value="2002" min="1920" max="2030" inputmode="numeric" placeholder="VD: 2002">
                            </div>
                        </div>
                        <p class="mayhen_cao_ly_lunar_warn">
                            Lưu ý lịch âm: Nếu sinh vào tháng 1 hoặc đầu tháng 2 Dương lịch trước Mùng 1 Tết Nguyên Đán, năm Âm lịch thuộc năm trước. <a href="{{ route('calendar.converter') }}" class="mayhen_cao_ly_inline_link">Kiểm tra năm Âm lịch &rarr;</a>
                        </p>

                        {{-- Thẻ kết quả xem nhanh đồng bộ trực tiếp với Vòng Thiên Văn --}}
                        <div id="mayhenCaoLyHeroPreview" class="mayhen_cao_ly_hero_preview">
                            <div class="mayhen_cao_ly_hp_top">
                                <div>
                                    <span class="mayhen_cao_ly_hp_code">{{ $defaultRecord['id'] }} &bull; Quẻ #{{ $defaultRecord['order'] }}/120</span>
                                    <strong class="mayhen_cao_ly_hp_name">{{ $defaultRecord['combination_name'] }}</strong>
                                </div>
                                <span class="mayhen_cao_ly_hp_seal" aria-hidden="true">{{ $defaultRecord['hanzi'] }}</span>
                            </div>
                            <div class="mayhen_cao_ly_hp_badges">
                                <span class="mayhen_marriage_badge">{{ $defaultRecord['scene']['name'] }} &bull; {{ $defaultRecord['scene']['keyword'] }}</span>
                                <span class="mayhen_marriage_badge mayhen_marriage_badge--crimson">{{ $defaultRecord['element_relation'] }}</span>
                            </div>
                            <p class="mayhen_cao_ly_hp_desc">{{ $defaultRecord['modern_guidance'] }}</p>
                        </div>

                        <div class="mayhen_cao_ly_hero_ai_wrap">
                            <a
                                href="{{ route('marriage.compatibility.index') }}"
                                id="mayhenCaoLyGoAiBtn"
                                class="mayhen_cao_ly_hero_ai_btn"
                            >
                                <span>&#10022; Luận Chi Tiết Tuổi Vợ Chồng Bằng AI</span>
                                <span class="mayhen_cao_ly_hero_ai_arrow" aria-hidden="true">&rarr;</span>
                            </a>
                            <span class="mayhen_cao_ly_hero_ai_note">
                                Mang sẵn năm sinh sang trang Xem Tuổi Vợ Chồng để nhập thêm họ tên, ngày tháng sinh &amp; luận chi tiết
                            </span>
                        </div>
                    </div>

                    <div class="mayhen_cao_ly_hero_caps">
                        <span>Vòng Thiên Văn 10&times;12</span>
                        <span>6 Huy Chương Lục Cảnh</span>
                        <span>Chuẩn Lịch Âm UTC+7</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 2: VÒNG THIÊN VĂN ĐỒNG NGỌC & LUẬN GIẢI CHI TIẾT (NỀN TRẮNG)
         ===================================================================== --}}
    <section class="mayhen_cao_ly_band mayhen_cao_ly_band--light" id="vong-tra-cao-ly">
        <div class="mayhen_marriage_container mayhen_marriage_container--wide">
            <div class="mayhen_cao_ly_band_head">
                <span class="mayhen_cao_ly_band_kicker">01 &bull; Vòng Thiên Văn Đồng &amp; Ngọc</span>
                <h2>Chạm Trực Tiếp Lên Vòng Can Chồng &times; Chi Vợ</h2>
                <p>Bấm chọn bất kỳ Thiên Can (vòng trong) và Địa Chi (vòng ngoài) để xem đầy đủ ngữ cảnh cổ truyền, diễn giải hiện đại và gợi ý vun đắp.</p>
            </div>

            <div class="mayhen_cao_ly_stage">
                <div class="mayhen_cao_ly_stage_left">
                    <div class="mayhen_cao_ly_wheel_stage">
                        <div id="mayhenCaoLyWheelSvgWrap"></div>
                        <div class="mayhen_cao_ly_wheel_legend">
                            <span><i class="mayhen_cao_ly_dot mayhen_cao_ly_dot--jade" aria-hidden="true"></i> Vòng trong: Thiên Can chồng</span>
                            <span><i class="mayhen_cao_ly_dot mayhen_cao_ly_dot--crimson" aria-hidden="true"></i> Vòng ngoài: Địa Chi vợ</span>
                        </div>
                    </div>

                    <div class="mayhen_marriage_form_row mayhen_cao_ly_select_row">
                        <div class="mayhen_marriage_field">
                            <label for="mayhenCaoLyStemSelect" class="mayhen_cao_ly_label_jade">Thiên Can chồng</label>
                            <select id="mayhenCaoLyStemSelect" class="mayhen_marriage_select">
                                @foreach ($stems as $idx => $s)
                                    <option value="{{ $idx }}" @selected($idx === 0)>{{ $s['hanzi'] }} – {{ $s['name'] }} ({{ $s['yin_yang'] }} {{ $s['element'] }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mayhen_marriage_field">
                            <label for="mayhenCaoLyBranchSelect" class="mayhen_cao_ly_label_crimson">Địa Chi vợ</label>
                            <select id="mayhenCaoLyBranchSelect" class="mayhen_marriage_select">
                                @foreach ($branches as $idx => $b)
                                    <option value="{{ $idx }}" @selected($idx === 6)>{{ $b['hanzi'] }} – {{ $b['name'] }} ({{ $b['zodiac'] }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mayhen_cao_ly_stage_right">
                    <div id="mayhenCaoLyResultBox" class="mayhen_cao_ly_result_body" aria-live="polite">
                        <div class="mayhen_cao_ly_res_head">
                            <div class="mayhen_cao_ly_res_head_main">
                                <div class="mayhen_cao_ly_res_kicker">TỔ HỢP ĐANG TRA CỨU · {{ $defaultRecord['id'] }} · #{{ $defaultRecord['order'] }}/120</div>
                                <div class="mayhen_cao_ly_res_title">{{ $defaultRecord['combination_name'] }}</div>
                            </div>
                            <div class="mayhen_cao_ly_res_seal" aria-hidden="true">{{ $defaultRecord['hanzi'] }}</div>
                        </div>
                        <div class="mayhen_cao_ly_res_badges">
                            <span class="mayhen_marriage_badge">{{ $defaultRecord['scene']['name'] }} · {{ $defaultRecord['scene']['keyword'] }}</span>
                            <span class="mayhen_marriage_badge mayhen_marriage_badge--crimson">{{ $defaultRecord['element_relation'] }}</span>
                        </div>
                        <div class="mayhen_cao_ly_res_panels">
                            <div class="mayhen_cao_ly_res_panel">
                                <div class="mayhen_cao_ly_res_panel_label">Ngữ cảnh dân gian tham khảo</div>
                                <p>{{ $defaultRecord['tradition_summary'] }}</p>
                            </div>
                            <div class="mayhen_cao_ly_res_panel mayhen_cao_ly_res_panel--modern">
                                <div class="mayhen_cao_ly_res_panel_label">Diễn giải hiện đại Mây Hẹn</div>
                                <p>{{ $defaultRecord['modern_guidance'] }}</p>
                            </div>
                            <div class="mayhen_cao_ly_res_panel mayhen_cao_ly_res_panel--tip">
                                <div class="mayhen_cao_ly_res_panel_label">Gợi ý suy ngẫm thực tế</div>
                                <p>{{ $defaultRecord['couple_tip'] }}</p>
                            </div>
                        </div>
                        <div class="mayhen_cao_ly_res_detail_wrap">
                            <a href="{{ route('marriage.caoly.detail', ['slug' => $defaultRecord['slug']]) }}" class="mayhen_marriage_btn mayhen_marriage_btn--outline mayhen_marriage_btn--sm">Xem trang chi tiết tổ hợp {{ $defaultRecord['combination_name'] }} &rarr;</a>
                        </div>
                    </div>

                    <div class="mayhen_cao_ly_result_foot">
                        <div class="mayhen_cao_ly_source_note">
                            <strong>Minh bạch nguồn dữ liệu:</strong> Cao Ly Đầu Hình là phép tra có hướng (Can chồng &times; Chi vợ); bấm nút <strong>&#8644;</strong> ở trên để thấy khi đảo vai trò sẽ ra tổ hợp khác. Mây Hẹn diễn giải bằng ngôn ngữ nhân văn, không dự đoán chia ly hay tuổi thọ.
                        </div>
                        <div class="mayhen_cao_ly_result_actions">
                            <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_marriage_btn">Xem Tuổi Vợ Chồng Đa Phương Pháp &rarr;</a>
                            <a href="{{ route('bazi.love') }}" class="mayhen_marriage_btn mayhen_marriage_btn--outline">Bát Tự Tình Duyên</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 2B: SHOWCASE ĐANG LUẬN GIẢI NHÂN DUYÊN 6 BƯỚC (ẢNH DEMO THỰC TẾ)
         ===================================================================== --}}
    <section class="mayhen_cao_ly_band mayhen_cao_ly_demo_band" id="demo-luan-giai-6-buoc" aria-labelledby="mayhenCaoLyDemo6StepsHeading">
        <div class="mayhen_marriage_container mayhen_marriage_container--wide">
            <div class="mayhen_cao_ly_band_head">
                <span class="mayhen_cao_ly_band_kicker">Trải Nghiệm Thực Tế &bull; Luận Giải Nhân Duyên 6 Tầng</span>
                <h2 id="mayhenCaoLyDemo6StepsHeading">Quy Trình Luận Giải Cao Ly Đầu Hình &amp; Xem Tuổi Vợ Chồng Trực Quan</h2>
                <p>Khi cặp đôi nhập đầy đủ họ tên và ngày tháng năm sinh để đối chiếu sâu, hệ thống tự động chạy lần lượt 6 bước kiểm chứng minh bạch — từ chuẩn hóa lịch Âm đến đối chiếu 120 tổ hợp Cao Ly, Nạp Âm, Bát Trạch và lưu vào Sổ Nhân Duyên.</p>
            </div>

            <figure class="mayhen_cao_ly_demo_hero_frame">
                <button type="button"
                        class="mayhen_cao_ly_demo_zoom_btn"
                        data-cl-lightbox-src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/luan-giai-nhan-duyen-6-buoc.webp') }}"
                        data-cl-lightbox-caption="Giao diện thực tế màn hình Đang Luận Giải Nhân Duyên 6 bước trên Mây Hẹn (xác định Can Chi, 120 tổ hợp Cao Ly Đầu Hình, Ngũ Hành Nạp Âm, Cung Phi Bát Trạch, Kim Lâu & AI diễn giải)"
                        aria-label="Phóng to ảnh màn hình Đang Luận Giải Nhân Duyên 6 bước">
                    <img src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/luan-giai-nhan-duyen-6-buoc.webp') }}"
                         alt="Màn hình thực tế Đang Luận Giải Nhân Duyên 6 bước tích hợp tra cứu 120 tổ hợp Cao Ly Đầu Hình, Ngũ Hành Nạp Âm và Cung Phi Bát Trạch trên Mây Hẹn"
                         width="1480"
                         height="798"
                         loading="lazy"
                         decoding="async">
                    <span class="mayhen_cao_ly_demo_zoom_pill">Phóng to ảnh</span>
                </button>
                <figcaption class="mayhen_cao_ly_demo_caption">
                    Ảnh thực tế tiến trình luận giải 6 bước: minh bạch từng tầng tra cứu dân gian và hỗ trợ hủy/chỉnh sửa bất cứ lúc nào.
                </figcaption>
            </figure>

            <div class="mayhen_cao_ly_demo_pillars">
                <div class="mayhen_cao_ly_demo_pillar">
                    <span class="mayhen_cao_ly_demo_num">01</span>
                    <h3>Chuẩn hóa Can Chi theo Mùng 1 Tết</h3>
                    <p>Tự động kiểm tra mốc Tết Nguyên Đán Âm lịch, tránh nhầm Can Chi với người sinh tháng 1 hoặc đầu tháng 2 Dương lịch.</p>
                </div>
                <div class="mayhen_cao_ly_demo_pillar">
                    <span class="mayhen_cao_ly_demo_num">02</span>
                    <h3>Đối chiếu độc lập 4 hệ tham khảo</h3>
                    <p>Tách bạch rõ ràng Cao Ly Đầu Hình (120 tổ hợp), Ngũ Hành Nạp Âm, Cung Phi Bát Trạch 8&times;8 và năm cưới Kim Lâu.</p>
                </div>
                <div class="mayhen_cao_ly_demo_pillar">
                    <span class="mayhen_cao_ly_demo_num">03</span>
                    <h3>Diễn giải nhân văn &amp; lưu Sổ Nhân Duyên</h3>
                    <p>Gợi ý định hướng giao tiếp, vun đắp hôn nhân thực tế thay vì phán đoán cực đoan; dễ dàng lưu lại để cả hai cùng xem.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 3: SÁU HUY CHƯƠNG LỤC CẢNH (NỀN KEM ẤM TOÀN CHIỀU NGANG)
         ===================================================================== --}}
    <section class="mayhen_cao_ly_band mayhen_cao_ly_band--warm" id="luc-canh">
        <div class="mayhen_marriage_container mayhen_marriage_container--wide">
            <div class="mayhen_cao_ly_band_head">
                <span class="mayhen_cao_ly_band_kicker">02 &bull; Hệ Thống Lục Cảnh</span>
                <h2>Sáu Huy Chương Lục Cảnh Cao Ly Đầu Hình</h2>
                <p>Mỗi cảnh mang một hình tượng văn hóa trung lập, không sử dụng hình ảnh gây sợ hãi. Chạm vào từng huy chương để xem ý nghĩa lịch sử và gợi ý vun đắp hiện đại.</p>
            </div>

            <div class="mayhen_cao_ly_medals_grid mayhen_cao_ly_medals_grid--six">
                @foreach ($lucCanh as $key => $sc)
                    <button type="button"
                            class="mayhen_cao_ly_medal_card {{ $loop->first ? 'is-active' : '' }}"
                            data-name="{{ $sc['name'] }}"
                            data-hanzi="{{ $sc['hanzi'] }}"
                            data-hist="{{ $sc['historical_note'] }}"
                            data-modern="{{ $sc['modern_insight'] }}"
                            data-tip="{{ $sc['couple_tip'] }}">
                        <svg width="86" height="86" viewBox="0 0 120 120" aria-hidden="true" class="mayhen_cao_ly_medal_svg">
                            <circle cx="60" cy="60" r="56" fill="{{ $sc['color'] }}" stroke="#CFA860" stroke-width="3.5" />
                            <circle cx="60" cy="60" r="42" fill="none" stroke="rgba(250,245,235,0.45)" stroke-width="1.2" />
                            @for ($a = 0; $a < 12; $a++)
                                <ellipse cx="60" cy="11" rx="2.4" ry="5.5" fill="none" stroke="rgba(244,220,170,0.75)" stroke-width="1" transform="rotate({{ $a * 30 }} 60 60)" />
                            @endfor
                            <text x="60" y="69" text-anchor="middle" fill="#FAF5EB" font-size="27" font-weight="700" font-family="serif">{{ $sc['hanzi'] }}</text>
                        </svg>
                        <div class="mayhen_cao_ly_medal_name">{{ $sc['name'] }}</div>
                        <div class="mayhen_cao_ly_medal_kw">{{ $sc['keyword'] }}</div>
                    </button>
                @endforeach
            </div>

            @php $firstScene = reset($lucCanh); @endphp
            <div id="mayhenLucCanhActiveDetail" class="mayhen_cao_ly_medal_detail">
                <strong class="mayhen_cao_ly_medal_detail_title">{{ $firstScene['name'] }} ({{ $firstScene['hanzi'] }})</strong>
                <p><strong>Ngữ cảnh cổ truyền:</strong> {{ $firstScene['historical_note'] }}</p>
                <p class="mayhen_cao_ly_medal_detail_modern"><strong>Diễn giải hiện đại Mây Hẹn:</strong> {{ $firstScene['modern_insight'] }}</p>
                <p><strong>Gợi ý cặp đôi:</strong> {{ $firstScene['couple_tip'] }}</p>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 4: BẢNG TRA 120 TỔ HỢP TƯƠNG TÁC (NỀN TRẮNG)
         ===================================================================== --}}
    <section class="mayhen_cao_ly_band mayhen_cao_ly_band--light" id="bang-tra-120">
        <div class="mayhen_marriage_container mayhen_marriage_container--wide">
            <div class="mayhen_cao_ly_band_head">
                <span class="mayhen_cao_ly_band_kicker">03 &bull; Ma Trận 10 Thiên Can &times; 12 Địa Chi</span>
                <h2>Bảng Tra 120 Tổ Hợp Cao Ly Đầu Hình</h2>
                <p>Chọn bất kỳ ô nào trên ma trận để xác định mã khóa <code>CLDH-{CAN}-{CHI}</code> và đối chiếu ngay với đồ hình ở trên.</p>
            </div>

            <div class="mayhen_cao_ly_matrix_shell">
                <div class="mayhen_cao_ly_matrix_wrap">
                    <table class="mayhen_cao_ly_matrix">
                        <caption class="mayhen_cao_ly_sr_caption">Bảng tra 120 tổ hợp Cao Ly Đầu Hình (10 hàng Thiên Can chồng × 12 cột Địa Chi vợ)</caption>
                        <thead>
                            <tr>
                                <th scope="col">Can / Chi</th>
                                @foreach ($branches as $b)
                                    <th scope="col">{{ $b['name'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stems as $sIdx => $s)
                                <tr>
                                    <th scope="row">{{ $s['name'] }}</th>
                                    @foreach ($branches as $bIdx => $b)
                                        @php $cellRec = $matrixGrid[$sIdx][$bIdx] ?? null; @endphp
                                        <td>
                                            <button
                                                type="button"
                                                class="mayhen_cao_ly_matrix_cell {{ ($sIdx === 0 && $bIdx === 6) ? 'is-selected' : '' }}"
                                                data-s="{{ $sIdx }}"
                                                data-b="{{ $bIdx }}"
                                                data-scene="{{ $cellRec['scene_key'] ?? '' }}"
                                                title="{{ $cellRec ? ($cellRec['combination_name'] . ' (' . $cellRec['id'] . ') — ' . $cellRec['scene']['name']) : ($s['name'] . ' – ' . $b['name']) }}"
                                                aria-label="{{ $cellRec ? ($cellRec['combination_name'] . ' (' . $cellRec['id'] . ') — ' . $cellRec['scene']['name']) : ($s['name'] . ' – ' . $b['name']) }}"
                                                aria-pressed="{{ ($sIdx === 0 && $bIdx === 6) ? 'true' : 'false' }}"
                                            >{{ $cellRec['scene']['short_label'] ?? '·' }}</button>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div id="mayhenCaoLyMatrixDetail" class="mayhen_cao_ly_matrix_detail">
                    <strong>{{ $defaultRecord['combination_name'] }} ({{ $defaultRecord['id'] }}) — {{ $defaultRecord['scene']['name'] }}</strong>: {{ $defaultRecord['modern_guidance'] }}
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 5: CAO LY ĐẦU HÌNH LÀ GÌ & QUY TẮC TRA CỨU 3 BƯỚC (GIỮ 100% SEO CONTENT)
         ===================================================================== --}}
    <section class="mayhen_cao_ly_band mayhen_cao_ly_band--warm">
        <div class="mayhen_marriage_container mayhen_marriage_container--wide">
            <div class="mayhen_cao_ly_band_head mayhen_cao_ly_band_head--wide">
                <span class="mayhen_cao_ly_band_kicker">04 &bull; Nguồn Gốc &amp; Quy Tắc Tra Cứu</span>
                <h2>Cao Ly Đầu Hình Là Gì? Nguồn Gốc Và Ý Nghĩa</h2>
                <p>
                    <strong>Cao Ly Đầu Hình</strong> là phương pháp xem tuổi vợ chồng theo quan niệm dân gian, thường sử dụng quy tắc <strong>Nam dụng Can – Nữ dụng Chi</strong>. Nguồn gốc lịch sử chính xác của Cao Ly Đầu Hình chưa được xác định rõ; tại Việt Nam, phương pháp này chủ yếu được biết đến qua các tài liệu và bản biên soạn dân gian (như các ấn bản gắn tên soạn giả <em>Viên Tài – Hà Tấn Phát</em> hoặc <em>Đoàn Văn Đẩu</em> lưu hành tại miền Nam trước năm 1975).
                </p>
                <p class="mayhen_cao_ly_band_p2">
                    Trong tìm kiếm hằng ngày, người đọc thường gặp các biến thể như <em>Cao Ly Đồ Hình</em>, <em>Cao Ly Toán Số</em>, <em>Cao Linh Đầu Hình</em> hoặc <em>Cao Lý Đầu Hình</em>. Dù cùng được dùng khi tìm bảng tra <strong>10 Thiên Can chồng &times; 12 Địa Chi vợ = 120 tổ hợp</strong>, nội dung chi tiết giữa các bản in dân gian vẫn có dị bản nhất định.
                </p>
            </div>

            <div class="mayhen_cao_ly_subhead">
                <h2>Cách Xem Cao Ly Đầu Hình Theo Năm Sinh &amp; Bảng Xác Định Can Chi</h2>
                <p>Để tra cứu đúng quy tắc <strong>Nam dụng Can – Nữ dụng Chi</strong>, cần xác định năm Âm lịch trước khi tách Thiên Can và Địa Chi:</p>
            </div>

            <div class="mayhen_cao_ly_steps_grid">
                <article class="mayhen_cao_ly_step_item">
                    <span class="mayhen_cao_ly_step_num">01</span>
                    <h3>Bước 1 — Xác định đúng năm Âm lịch</h3>
                    <p>Người sinh vào tháng 1 hoặc đầu tháng 2 Dương lịch trước ngày Mùng 1 Tết Nguyên Đán thuộc <em>Can Chi của năm Âm lịch trước đó</em>. Đối chiếu nhanh tại <a href="{{ route('calendar.converter') }}" class="mayhen_cao_ly_inline_link">Đổi Ngày Âm Dương Mây Hẹn</a>.</p>
                </article>
                <article class="mayhen_cao_ly_step_item">
                    <span class="mayhen_cao_ly_step_num">02</span>
                    <h3>Bước 2 — Tách Can chồng &amp; Chi vợ</h3>
                    <p>Ví dụ: Nam sinh năm Âm lịch 1990 (<strong>Canh</strong> Ngọ), Nữ sinh năm Âm lịch 1991 (Tân <strong>Mùi</strong>) &rarr; tổ hợp cần tra là <strong>Canh – Mùi (<code>CLDH-CANH-MUI</code>)</strong>.</p>
                </article>
                <article class="mayhen_cao_ly_step_item">
                    <span class="mayhen_cao_ly_step_num">03</span>
                    <h3>Bước 3 — Phân biệt tính có hướng</h3>
                    <p>Nếu đảo vai trò: Nam sinh năm Âm lịch 1991 (<strong>Tân</strong> Mùi), Nữ sinh năm Âm lịch 1990 (Canh <strong>Ngọ</strong>) &rarr; tổ hợp trở thành <strong>Tân – Ngọ (<code>CLDH-TAN-NGO</code>)</strong> hoàn toàn khác.</p>
                </article>
            </div>

            {{-- Bảng xác định Thiên Can (chữ số cuối năm Âm lịch) & Địa Chi (phần dư chia 12) --}}
            <div class="mayhen_marriage_seo_table_wrap mayhen_cao_ly_table_clean">
                <table class="mayhen_marriage_seo_table">
                    <caption>Bảng xác định nhanh Thiên Can (theo chữ số cuối năm Âm lịch) và Địa Chi (theo phần dư năm Âm lịch chia 12)</caption>
                    <thead>
                        <tr>
                            <th scope="col">Hệ thống</th>
                            <th scope="col">Quy tắc tính từ năm Âm lịch</th>
                            <th scope="col">Bảng tra tương ứng</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>10 Thiên Can</strong></td>
                            <td>Lấy chữ số cuối của năm Âm lịch (0–9)</td>
                            <td>0: <strong>Canh</strong> · 1: <strong>Tân</strong> · 2: <strong>Nhâm</strong> · 3: <strong>Quý</strong> · 4: <strong>Giáp</strong> · 5: <strong>Ất</strong> · 6: <strong>Bính</strong> · 7: <strong>Đinh</strong> · 8: <strong>Mậu</strong> · 9: <strong>Kỷ</strong></td>
                        </tr>
                        <tr>
                            <td><strong>12 Địa Chi</strong></td>
                            <td>Lấy phần dư của năm Âm lịch chia cho 12 (0–11)</td>
                            <td>0: <strong>Thân</strong> · 1: <strong>Dậu</strong> · 2: <strong>Tuất</strong> · 3: <strong>Hợi</strong> · 4: <strong>Tý</strong> · 5: <strong>Sửu</strong> · 6: <strong>Dần</strong> · 7: <strong>Mão</strong> · 8: <strong>Thìn</strong> · 9: <strong>Tỵ</strong> · 10: <strong>Ngọ</strong> · 11: <strong>Mùi</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mayhen_marriage_seo_callout mayhen_cao_ly_callout_wide">
                <strong>Lưu ý về quy ước chuyển năm:</strong> Bảng trên áp dụng sau khi đã xác định đúng năm Âm lịch theo Mùng 1 Tết Nguyên Đán (khác với quy ước đổi năm theo tiết Lập Xuân trong hệ thống Bát Tự Tứ Trụ).
            </div>

            {{-- 2 Ảnh Demo Minh Họa Trực Quan Vòng Thiên Văn & Ma Trận 120 Tổ Hợp --}}
            <div class="mayhen_cao_ly_demo_pair" aria-label="Ảnh minh họa thực tế Vòng Thiên Văn và Bảng Ma Trận 120 tổ hợp">
                <figure class="mayhen_cao_ly_demo_card_fig">
                    <button type="button"
                            class="mayhen_cao_ly_demo_zoom_btn"
                            data-cl-lightbox-src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/vong-thien-van-dong-ngoc.webp') }}"
                            data-cl-lightbox-caption="Demo Vòng Thiên Văn Đồng Ngọc — chạm chọn Thiên Can chồng (vòng trong) và Địa Chi vợ (vòng ngoài) để xem ngay diễn giải"
                            aria-label="Phóng to ảnh demo Vòng Thiên Văn Đồng Ngọc">
                        <img src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/vong-thien-van-dong-ngoc.webp') }}"
                             alt="Ảnh demo giao diện Vòng Thiên Văn Đồng Ngọc tra cứu Cao Ly Đầu Hình Nam dụng Can Nữ dụng Chi trên Mây Hẹn"
                             width="1200"
                             height="673"
                             loading="lazy"
                             decoding="async">
                        <span class="mayhen_cao_ly_demo_zoom_pill">Phóng to</span>
                    </button>
                    <figcaption>
                        <strong>Demo Vòng Thiên Văn 10&times;12</strong>
                        <span>Chạm xoay trực quan giữa Thiên Can chồng và Địa Chi vợ, đồng bộ tức thì với phần diễn giải bên phải.</span>
                    </figcaption>
                </figure>

                <figure class="mayhen_cao_ly_demo_card_fig">
                    <button type="button"
                            class="mayhen_cao_ly_demo_zoom_btn"
                            data-cl-lightbox-src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/ma-tran-120-to-hop.webp') }}"
                            data-cl-lightbox-caption="Demo Bảng Ma Trận 120 tổ hợp Cao Ly Đầu Hình (10 hàng Thiên Can × 12 cột Địa Chi)"
                            aria-label="Phóng to ảnh demo Ma Trận 120 tổ hợp">
                        <img src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/ma-tran-120-to-hop.webp') }}"
                             alt="Ảnh demo Ma Trận 120 tổ hợp Cao Ly Đầu Hình phân màu theo 6 Lục Cảnh trên Mây Hẹn"
                             width="1200"
                             height="717"
                             loading="lazy"
                             decoding="async">
                        <span class="mayhen_cao_ly_demo_zoom_pill">Phóng to</span>
                    </button>
                    <figcaption>
                        <strong>Demo Ma Trận 120 Tổ Hợp</strong>
                        <span>Toàn bộ 120 khóa mã <code>CLDH-{CAN}-{CHI}</code> phân màu rõ ràng, đối chiếu nhanh mọi cặp tuổi trong 1 màn hình.</span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 6: GIẢI MÃ 6 LỤC CẢNH & VÌ SAO NÊN TRA CỨU TRÊN MÂY HẸN (GIỮ 100% SEO)
         ===================================================================== --}}
    <section class="mayhen_cao_ly_band mayhen_cao_ly_band--light">
        <div class="mayhen_marriage_container mayhen_marriage_container--wide">
            <div class="mayhen_cao_ly_band_head mayhen_cao_ly_band_head--wide">
                <span class="mayhen_cao_ly_band_kicker">05 &bull; Đối Chiếu Ý Nghĩa</span>
                <h2>Giải Mã 6 Lục Cảnh Cao Ly Đầu Hình Theo Góc Nhìn Hiện Đại</h2>
                <p>Trong các tài liệu tổng hợp hiện đại, 120 tổ hợp thường được quy chiếu về <strong>Lục Cảnh</strong> (6 nhóm cảnh ngộ biểu tượng). Thay vì nhìn nhận một chiều gây lo lắng, Mây Hẹn đối chiếu cả ý nghĩa cổ truyền lẫn giá trị ứng dụng cho cặp đôi trẻ:</p>
            </div>

            <div class="mayhen_marriage_seo_table_wrap mayhen_cao_ly_table_clean">
                <table class="mayhen_marriage_seo_table">
                    <thead>
                        <tr>
                            <th>Lục Cảnh</th>
                            <th>Ý nghĩa cổ truyền</th>
                            <th>Diễn giải nhân văn tại Mây Hẹn</th>
                            <th>Điều cặp đôi nên cùng vun đắp</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lucCanh as $sc)
                            <tr>
                                <td>
                                    <strong>{{ $sc['order'] }}. {{ $sc['name'] }}</strong>
                                    @if ($sc['hanzi_is_modern_emblem'])
                                        <div style="font-size: 11.5px; color: #6E6259;">Huy hiệu hiện đại Mây Hẹn: {{ $sc['keyword'] }}</div>
                                    @endif
                                </td>
                                <td>{{ $sc['historical_note'] }}</td>
                                <td>{{ $sc['modern_insight'] }}</td>
                                <td>{{ $sc['couple_tip'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Demo Ảnh Sáu Huy Chương Lục Cảnh --}}
            <figure class="mayhen_cao_ly_demo_inline_fig">
                <button type="button"
                        class="mayhen_cao_ly_demo_zoom_btn"
                        data-cl-lightbox-src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/luc-canh-huy-chuong.webp') }}"
                        data-cl-lightbox-caption="Demo Hệ thống 6 Huy Chương Lục Cảnh Cao Ly Đầu Hình (Nhất Phú Quý đến Lục Tuyệt Mạng) bằng hình tượng trung lập, nhân văn"
                        aria-label="Phóng to ảnh demo 6 Huy Chương Lục Cảnh">
                    <img src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/luc-canh-huy-chuong.webp') }}"
                         alt="Ảnh demo 6 Huy Chương Lục Cảnh Cao Ly Đầu Hình kèm diễn giải hiện đại nhân văn trên Mây Hẹn"
                         width="1240"
                         height="525"
                         loading="lazy"
                         decoding="async">
                    <span class="mayhen_cao_ly_demo_zoom_pill">Phóng to ảnh</span>
                </button>
                <figcaption class="mayhen_cao_ly_demo_caption">
                    Minh họa trực quan 6 Huy Chương Lục Cảnh trên Mây Hẹn: sử dụng biểu tượng Hán tự trang nhã, hoàn toàn không dùng hình ảnh gây hoang mang.
                </figcaption>
            </figure>

            <div class="mayhen_cao_ly_subhead">
                <h2>Cao Ly Đầu Hình Khác Gì Với Các Phương Pháp Xem Tuổi Khác?</h2>
                <p>Trong văn hóa Việt Nam có nhiều hệ thống xem tuổi độc lập. Không nên trộn lẫn kết quả hoặc cộng gộp thành một con số phần trăm hòa hợp chung:</p>
            </div>

            <div class="mayhen_marriage_seo_table_wrap mayhen_cao_ly_table_clean">
                <table class="mayhen_marriage_seo_table">
                    <thead>
                        <tr>
                            <th scope="col">Phương pháp</th>
                            <th scope="col">Dữ liệu đầu vào</th>
                            <th scope="col">Nguyên tắc tra cứu</th>
                            <th scope="col">Giới hạn cần biết</th>
                            <th scope="col">Công cụ liên quan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Cao Ly Đầu Hình</strong></td>
                            <td>Thiên Can chồng &times; Địa Chi vợ</td>
                            <td>Tra có hướng trong bảng 120 tổ hợp và quy chiếu Lục Cảnh</td>
                            <td>Nhiều dị bản dân gian; không xét tháng/ngày/giờ sinh</td>
                            <td>Đang xem</td>
                        </tr>
                        <tr>
                            <td><strong>Ngũ Hành Nạp Âm</strong></td>
                            <td>Năm sinh Âm lịch của cả hai người</td>
                            <td>So sánh tương sinh – tương khắc của 30 Nạp Âm (60 Hoa Giáp)</td>
                            <td>Chỉ phản ánh cấp độ năm sinh, mang tính biểu tượng</td>
                            <td><a href="{{ route('marriage.compatibility.index') }}" class="mayhen_cao_ly_inline_link">Xem Tuổi Vợ Chồng</a></td>
                        </tr>
                        <tr>
                            <td><strong>Cung Phi Bát Trạch (Du Niên)</strong></td>
                            <td>Năm sinh Âm lịch &amp; giới tính hai người</td>
                            <td>Tính 8 quẻ Cung Phi và đối chiếu bảng 8&times;8 Du Niên</td>
                            <td>Hệ phong thủy trạch mệnh, độc lập với Cao Ly Đầu Hình</td>
                            <td><a href="{{ route('marriage.compatibility.index') }}" class="mayhen_cao_ly_inline_link">Bát Trạch Du Niên</a></td>
                        </tr>
                        <tr>
                            <td><strong>Bát Tự Tứ Trụ</strong></td>
                            <td>Năm, tháng, ngày, giờ sinh theo tiết Lập Xuân</td>
                            <td>Phân tích 4 trụ Can Chi, Ngũ Hành &amp; Dụng Thần cá nhân</td>
                            <td>Phức tạp, cần chính xác giờ sinh; vẫn là hệ tri thức cổ học</td>
                            <td><a href="{{ route('bazi.index') }}" class="mayhen_cao_ly_inline_link">Tra Cứu Bát Tự</a></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mayhen_cao_ly_demo_split">
                <div class="mayhen_cao_ly_demo_split_copy">
                    <span class="mayhen_cao_ly_band_kicker">Mở Rộng Đối Chiếu Đa Hệ</span>
                    <h3>Kết Hợp Cao Ly Đầu Hình Cùng Xem Tuổi Vợ Chồng Đa Phương Pháp</h3>
                    <p>Sau khi tra nhanh tổ hợp Can Chồng &times; Chi Vợ tại đây, bạn có thể chuyển thẳng sang trang <strong>Xem Tuổi Vợ Chồng</strong> để đối chiếu đồng thời 4 hệ tham khảo độc lập (Cao Ly Đầu Hình, Ngũ Hành Nạp Âm, Cung Phi Bát Trạch và Kim Lâu năm cưới) trên cùng một báo cáo trực quan.</p>
                    <div class="mayhen_cao_ly_demo_split_actions">
                        <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_marriage_btn">Mở Xem Tuổi Vợ Chồng &rarr;</a>
                        <button type="button"
                                class="mayhen_marriage_btn mayhen_marriage_btn--outline"
                                data-cl-lightbox-src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/xem-tuoi-vo-chong-da-phuong-phap.webp') }}"
                                data-cl-lightbox-caption="Demo giao diện Xem Tuổi Vợ Chồng đa phương pháp kết hợp Cao Ly Đầu Hình trên Mây Hẹn">
                            Xem ảnh demo lớn
                        </button>
                    </div>
                </div>
                <figure class="mayhen_cao_ly_demo_card_fig">
                    <button type="button"
                            class="mayhen_cao_ly_demo_zoom_btn"
                            data-cl-lightbox-src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/xem-tuoi-vo-chong-da-phuong-phap.webp') }}"
                            data-cl-lightbox-caption="Demo giao diện Xem Tuổi Vợ Chồng đa phương pháp kết hợp Cao Ly Đầu Hình trên Mây Hẹn"
                            aria-label="Phóng to ảnh demo Xem Tuổi Vợ Chồng đa phương pháp">
                        <img src="{{ asset_v('assets/client/images/marriage/cao-ly-demo/xem-tuoi-vo-chong-da-phuong-phap.webp') }}"
                             alt="Ảnh demo giao diện Xem Tuổi Vợ Chồng đa phương pháp đối chiếu Cao Ly Đầu Hình, Nạp Âm và Bát Trạch trên Mây Hẹn"
                             width="1400"
                             height="875"
                             loading="lazy"
                             decoding="async">
                        <span class="mayhen_cao_ly_demo_zoom_pill">Phóng to</span>
                    </button>
                </figure>
            </div>

            <div class="mayhen_cao_ly_subhead">
                <h2>Cao Ly Đầu Hình Có Chính Xác Không? Minh Bạch Nguồn Dữ Liệu</h2>
                <p>
                    <strong>Cần phân biệt hai khía cạnh:</strong> về mặt kỹ thuật, công cụ đảm bảo chuyển đổi năm Âm lịch sang Thiên Can – Địa Chi chính xác và tra cứu nhất quán trọn bộ 120 khóa <code>CLDH-{CAN}-{CHI}</code>. Tuy nhiên, về mặt đời sống, Cao Ly Đầu Hình là <strong>quan niệm dân gian mang tính tham khảo văn hóa</strong>, không phải phương pháp khoa học dự đoán hạnh phúc hay kết cục hôn nhân. Những yếu tố thực tế như giao tiếp, tôn trọng, đồng thuận tài chính và cách giải quyết bất đồng mới là nền tảng quyết định.
                </p>
            </div>

            <div class="mayhen_marriage_seo_table_wrap mayhen_cao_ly_table_clean mayhen_cao_ly_table_last">
                <table class="mayhen_marriage_seo_table">
                    <thead>
                        <tr>
                            <th scope="col">Hạng mục minh bạch dữ liệu</th>
                            <th scope="col">Thông tin công bố tại Mây Hẹn</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Nguồn tham khảo chính</strong></td>
                            <td>{{ $datasetSummary['source_label'] }}</td>
                        </tr>
                        <tr>
                            <td><strong>Phiên bản &amp; ngày rà soát</strong></td>
                            <td><code>{{ $datasetSummary['version'] }}</code> · Rà soát gần nhất: {{ $datasetSummary['reviewed_at'] }}</td>
                        </tr>
                        <tr>
                            <td><strong>Độ phủ &amp; tính duy nhất</strong></td>
                            <td>{{ $datasetSummary['total_combinations'] }}/120 tổ hợp ({{ $datasetSummary['unique_keys'] }} khóa mã duy nhất, 0 trùng lặp, 0 thiếu)</td>
                        </tr>
                        <tr>
                            <td><strong>Trạng thái dị bản</strong></td>
                            <td>{{ $datasetSummary['verification_note'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 7: FAQ 2 CỘT EDITORIAL + BANNER KẾT TRANG (NỀN KEM ẤM)
         ===================================================================== --}}
    <section class="mayhen_cao_ly_band mayhen_cao_ly_band--warm mayhen_cao_ly_band--last">
        <div class="mayhen_marriage_container mayhen_marriage_container--wide">
            <div class="mayhen_cao_ly_faq_split">
                <div class="mayhen_cao_ly_faq_aside">
                    <span class="mayhen_cao_ly_band_kicker">06 &bull; Giải Đáp Nhanh</span>
                    <h2>Câu Hỏi Thường Gặp Về Cao Ly Đầu Hình (FAQ)</h2>
                    <p>Những thắc mắc phổ biến nhất khi cặp đôi và gia đình hai bên tham khảo phép tra Cao Ly trước ngày cưới.</p>
                </div>

                <div class="mayhen_marriage_faq_list mayhen_cao_ly_faq_clean" id="mayhenCaoLyFaqList">
                    @foreach ($caoLyFaqs as $idx => $faq)
                        <details class="mayhen_marriage_faq_item" data-caoly-faq="{{ $idx + 1 }}" @if ($idx === 0) open @endif>
                            <summary>{{ $faq['q'] }}</summary>
                            <p>{{ $faq['a'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>

            {{-- Closing Editorial CTA & Related Tools --}}
            <div class="mayhen_cao_ly_closing_cta">
                <div>
                    <span class="mayhen_cao_ly_closing_kicker">Khám phá các công cụ văn hóa cưới hỏi khác</span>
                    <h3>Muốn đối chiếu thêm Lịch Âm, Bát Tự, Xem Ngày Cưới &amp; Thiệp Cưới?</h3>
                    <p>Mọi công cụ tra cứu văn hóa và chuẩn bị cưới hỏi trên {{ $brandName }} đều miễn phí sử dụng trực tiếp trên trình duyệt.</p>
                </div>
                <div class="mayhen_cao_ly_closing_actions">
                    <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_marriage_btn" data-caoly-related="compatibility">Xem Tuổi Vợ Chồng &rarr;</a>
                    <a href="{{ route('calendar.index') }}" class="mayhen_marriage_btn mayhen_marriage_btn--outline" data-caoly-related="calendar">Lịch Âm UTC+7</a>
                    <a href="{{ route('wedding.dates.index') }}" class="mayhen_marriage_btn mayhen_marriage_btn--outline" data-caoly-related="wedding_dates">Xem Ngày Cưới</a>
                    <a href="{{ route('templates.index') }}" class="mayhen_marriage_btn mayhen_marriage_btn--outline" data-caoly-related="templates">Mẫu Thiệp Cưới</a>
                </div>
            </div>
        </div>
    </section>
    {{-- LIGHTBOX PHÓNG TO ẢNH DEMO CAO LY ĐẦU HÌNH --}}
    <div id="mayhenCaoLyLightbox"
         class="mayhen_cao_ly_lightbox"
         role="dialog"
         aria-modal="true"
         aria-label="Xem ảnh demo phóng to"
         hidden>
        <div class="mayhen_cao_ly_lightbox_backdrop" data-cl-lightbox-close></div>
        <div class="mayhen_cao_ly_lightbox_panel">
            <button type="button" class="mayhen_cao_ly_lightbox_close" data-cl-lightbox-close aria-label="Đóng ảnh phóng to">&times;</button>
            <img id="mayhenCaoLyLightboxImg" src="" alt="">
            <p id="mayhenCaoLyLightboxCaption" class="mayhen_cao_ly_lightbox_caption"></p>
        </div>
    </div>
</div>

<script id="mayhenCaoLyDataset" type="application/json">{!! json_encode(['stems' => array_values($stems), 'branches' => array_values($branches), 'records' => $all120], JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/marriage.js') }}"></script>
@endpush

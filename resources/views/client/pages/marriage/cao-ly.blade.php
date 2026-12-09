@extends('client.layouts.master')

@section('title', $pageMeta['title'])
@section('meta_description', $pageMeta['meta_description'])
@section('canonical', $pageMeta['canonical'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/marriage.css') }}?v={{ filemtime(public_path('assets/client/css/pages/marriage.css')) }}">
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
                            <span>Xem Cao Ly Đầu Hình</span> &amp;<br><span>Xem Tuổi Vợ Chồng</span> Online Miễn Phí
                        </h1>
                    @else
                        <h1 class="mayhen_cao_ly_hero_h1">{{ $pageMeta['h1'] }}</h1>
                    @endif

                    <p class="mayhen_cao_ly_hero_lead">
                        Thấu hiểu nhân duyên, cùng nhau vun đắp trăm năm. Tra cứu trọn bộ 120 tổ hợp Cao Ly Đầu Hình theo quy tắc cổ truyền <strong>Nam dụng Thiên Can – Nữ dụng Địa Chi</strong> với Vòng Thiên Văn Đồng Ngọc, 6 Huy Chương Lục Cảnh và Bảng Tra 120 quẻ tương tác miễn phí.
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
                            <span id="mayhenCaoLyYearReadout" class="mayhen_cao_ly_year_readout">Giáp Thân &times; Nhâm Ngọ</span>
                        </div>

                        <div class="mayhen_cao_ly_year_grid">
                            <div class="mayhen_marriage_field">
                                <label for="mayhenCaoLyHusbandYear" class="mayhen_cao_ly_label_jade">Năm sinh chồng</label>
                                <input type="number" id="mayhenCaoLyHusbandYear" class="mayhen_marriage_input" value="2004" min="1920" max="2030" inputmode="numeric" placeholder="VD: 2004">
                            </div>
                            <button type="button" id="mayhenCaoLySwapBtn" class="mayhen_cao_ly_swap_btn" title="Đảo vai trò Chồng ↔ Vợ để xem phép tra có hướng" aria-label="Đảo năm sinh chồng và vợ">
                                &#8644;
                            </button>
                            <div class="mayhen_marriage_field">
                                <label for="mayhenCaoLyWifeYear" class="mayhen_cao_ly_label_crimson">Năm sinh vợ</label>
                                <input type="number" id="mayhenCaoLyWifeYear" class="mayhen_marriage_input" value="2002" min="1920" max="2030" inputmode="numeric" placeholder="VD: 2002">
                            </div>
                        </div>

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
                                href="{{ route('marriage.compatibility.index', ['husband_year' => 2004, 'wife_year' => 2002, 'husband_calendar_type' => 'lunar', 'wife_calendar_type' => 'lunar', 'auto_analyze' => 1, 'use_ai' => 1]) }}"
                                id="mayhenCaoLyGoAiBtn"
                                data-compat-base="{{ route('marriage.compatibility.index') }}"
                                class="mayhen_cao_ly_hero_ai_btn"
                            >
                                <span>&#10022; Luận Chi Tiết Tuổi Vợ Chồng Bằng AI</span>
                                <span class="mayhen_cao_ly_hero_ai_arrow" aria-hidden="true">&rarr;</span>
                            </a>
                            <span class="mayhen_cao_ly_hero_ai_note">
                                Giữ nguyên năm sinh vừa nhập &bull; Đối chiếu 6 lớp cổ truyền &amp; AI diễn giải sâu (tự động dùng phân tích dân gian cổ truyền nếu AI chưa bật)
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
                    <div id="mayhenCaoLyResultBox" class="mayhen_cao_ly_result_body"></div>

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
                        <thead>
                            <tr>
                                <th>Can / Chi</th>
                                @foreach ($branches as $b)
                                    <th>{{ $b['name'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($stems as $sIdx => $s)
                                <tr>
                                    <th>{{ $s['name'] }}</th>
                                    @foreach ($branches as $bIdx => $b)
                                        <td>
                                            <button type="button" class="mayhen_cao_ly_matrix_cell" data-s="{{ $sIdx }}" data-b="{{ $bIdx }}" aria-label="{{ $s['name'] }} – {{ $b['name'] }}">·</button>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div id="mayhenCaoLyMatrixDetail" class="mayhen_cao_ly_matrix_detail"></div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         BAND 5: CAO LY ĐẦU HÌNH LÀ GÌ & QUY TẮC TRA CỨU 3 BƯỚC (GIỮ 100% SEO CONTENT)
         ===================================================================== --}}
    <section class="mayhen_cao_ly_band mayhen_cao_ly_band--warm">
        <div class="mayhen_marriage_container mayhen_marriage_container--wide">
            <div class="mayhen_cao_ly_band_head mayhen_cao_ly_band_head--wide">
                <span class="mayhen_cao_ly_band_kicker">04 &bull; Nguồn Gốc &amp; Quy Tắc Cổ Truyền</span>
                <h2>Cao Ly Đầu Hình Là Gì? Nguồn Gốc &amp; Phân Biệt Với "Cao Linh Đầu Hình"</h2>
                <p>
                    <strong>Cao Ly Đầu Hình</strong> là một phương pháp xem tuổi vợ chồng cổ truyền quen thuộc trong văn hóa cưới hỏi Việt Nam, được phổ biến rộng rãi qua các bản biên soạn dân gian (tiêu biểu là bản của soạn giả <em>Đoàn Văn Đẩu</em>). Trong đời sống thường ngày, nhiều người tìm kiếm với tên gọi <strong>"Cao Linh Đầu Hình"</strong> hoặc <strong>"Cao Lý Đầu Hình"</strong> — đây thực chất là cách đọc chệch âm từ cùng một hệ thống tra cứu 120 tổ hợp <strong>Can chồng – Chi vợ</strong>.
                </p>
                <p class="mayhen_cao_ly_band_p2">
                    Điểm đặc trưng của Cao Ly Đầu Hình là phép tra <strong>không dựa vào 12 con giáp đơn lẻ</strong> mà kết hợp trực tiếp <strong>Thiên Can năm sinh của người chồng</strong> (10 Can) với <strong>Địa Chi năm sinh của người vợ</strong> (12 Chi), tạo nên ma trận đúng <strong>10 &times; 12 = 120 tổ hợp</strong> có mã khóa duy nhất.
                </p>
            </div>

            <div class="mayhen_cao_ly_subhead">
                <h2>Quy Tắc Tra Cứu Chuẩn: Nam Dụng Thiên Can – Nữ Dụng Địa Chi</h2>
                <p>Để tra cứu Cao Ly Đầu Hình chính xác, cần thực hiện đúng 3 bước sau:</p>
            </div>

            <div class="mayhen_cao_ly_steps_grid">
                <article class="mayhen_cao_ly_step_item">
                    <span class="mayhen_cao_ly_step_num">01</span>
                    <h3>Bước 1 — Xác định đúng năm Âm lịch của hai người</h3>
                    <p>Người sinh vào tháng 1 hoặc đầu tháng 2 Dương lịch trước Mùng 1 Tết Nguyên Đán sẽ thuộc <em>Can Chi của năm Âm lịch trước đó</em>. Bạn có thể đối chiếu nhanh tại <a href="{{ route('calendar.index') }}" class="mayhen_cao_ly_inline_link">Lịch Âm &amp; Vạn Niên Lịch Mây Hẹn</a>.</p>
                </article>
                <article class="mayhen_cao_ly_step_item">
                    <span class="mayhen_cao_ly_step_num">02</span>
                    <h3>Bước 2 — Tách Can chồng và Chi vợ</h3>
                    <p>Ví dụ chồng sinh năm 1990 (<strong>Canh</strong> Ngọ), vợ sinh năm 1991 (Tân <strong>Mùi</strong>). Ta lấy Thiên Can <strong>Canh</strong> của chồng ghép với Địa Chi <strong>Mùi</strong> của vợ để tra đúng bản ghi <strong>Canh – Mùi (<code>CLDH-CANH-MUI</code>)</strong>.</p>
                </article>
                <article class="mayhen_cao_ly_step_item">
                    <span class="mayhen_cao_ly_step_num">03</span>
                    <h3>Bước 3 — Hiểu rõ tính có hướng</h3>
                    <p>Cao Ly Đầu Hình là phép tra <em>có hướng</em> (Chồng 1990 &times; Vợ 1991 cho tổ hợp <strong>Canh – Mùi</strong>, còn nếu đảo vai trò Chồng 1991 &times; Vợ 1990 sẽ ra tổ hợp <strong>Tân – Ngọ</strong> hoàn toàn khác).</p>
                </article>
            </div>

            <div class="mayhen_marriage_seo_callout mayhen_cao_ly_callout_wide">
                <strong>Nguyên tắc minh bạch tại Mây Hẹn – Duyên Hợp:</strong> Nhiều bản in dân gian của Cao Ly Đầu Hình tồn tại dị bản về phân loại Cát – Bình – Hung. Mây Hẹn giữ trung thực thuật ngữ lịch sử để tham khảo văn hóa, đồng thời diễn giải bằng ngôn ngữ nhân văn hiện đại — tuyệt đối không chấm điểm <code>%</code> may rủi và không khuyên hủy hôn hay bán lễ giải hạn.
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
                        <tr>
                            <td><strong>1. Nhất Phú Quý (富貴)</strong></td>
                            <td>Biểu trưng sự sung túc, gia đạo đủ đầy</td>
                            <td>Gợi mở tinh thần hoạch định tài chính rõ ràng</td>
                            <td>Thống nhất quỹ chung và mục tiêu 3–5 năm</td>
                        </tr>
                        <tr>
                            <td><strong>2. Nhì Bần Tiện (勤儉)</strong></td>
                            <td>Nhắc giai đoạn đầu cần nhiều nỗ lực vật chất</td>
                            <td>Đề cao tinh thần Cần Kiệm, sẻ chia đồng lòng</td>
                            <td>Lập ngân sách cưới vừa sức, tránh áp lực nợ</td>
                        </tr>
                        <tr>
                            <td><strong>3. Tam Vinh Hiển (榮顯)</strong></td>
                            <td>Biểu trưng uy tín, thuận đường công danh</td>
                            <td>Ủng hộ nhau phát triển sự nghiệp &amp; bản thân</td>
                            <td>Cân bằng lịch công việc với thời gian cho tổ ấm</td>
                        </tr>
                        <tr>
                            <td><strong>4. Tứ Đạt Đạo (達道)</strong></td>
                            <td>Biểu trưng sự hanh thông, vợ chồng đồng tâm</td>
                            <td>Phối hợp nhịp nhàng, tôn trọng thế mạnh nhau</td>
                            <td>Giữ thói quen trò chuyện sâu mỗi cuối tuần</td>
                        </tr>
                        <tr>
                            <td><strong>5. Ngũ Biệt Ly (相思)</strong></td>
                            <td>Cảnh báo sự xa cách về không gian hoặc nhịp sống</td>
                            <td>Không phải kết luận ly hôn — nhắc giữ kết nối</td>
                            <td>Giải quyết bất đồng trong ngày, tránh im lặng</td>
                        </tr>
                        <tr>
                            <td><strong>6. Lục Tuyệt Mạng (珍重)</strong></td>
                            <td>Thuật ngữ cảnh báo mạnh trong văn bản xưa</td>
                            <td><strong>Không liên quan tuổi thọ hay cái chết</strong> — nhắc trân trọng nhau</td>
                            <td>Rèn giao tiếp mềm mỏng và tôn trọng ranh giới</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mayhen_cao_ly_subhead">
                <h2>Vì Sao Nên Tra Cứu Cao Ly Đầu Hình Trên Mây Hẹn?</h2>
            </div>

            <div class="mayhen_marriage_seo_table_wrap mayhen_cao_ly_table_clean mayhen_cao_ly_table_last">
                <table class="mayhen_marriage_seo_table">
                    <thead>
                        <tr>
                            <th>Tiêu chí</th>
                            <th>Các trang bói toán phổ thông</th>
                            <th>Mây Hẹn – Duyên Hợp</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Trải nghiệm tra cứu</strong></td>
                            <td>Nhiều quảng cáo bật lên, bảng chữ dài khó đọc trên điện thoại</td>
                            <td>0 quảng cáo rác, Vòng Thiên Văn Đồng Ngọc &amp; Ma trận 120 ô tương tác 60fps</td>
                        </tr>
                        <tr>
                            <td><strong>Độ chuẩn lịch pháp</strong></td>
                            <td>Thường chỉ lấy năm Dương lịch, sai Can Chi với người sinh trước Tết</td>
                            <td>Tích hợp lõi <a href="{{ route('calendar.index') }}" class="mayhen_cao_ly_inline_link">Lịch Âm Việt Nam UTC+7</a> xử lý chuẩn trước/sau Tết</td>
                        </tr>
                        <tr>
                            <td><strong>Đa phương pháp</strong></td>
                            <td>Phán xét một chiều hoặc cộng điểm <code>%</code> hợp nhau thiếu căn cứ</td>
                            <td>Kết nối trực tiếp sang <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_cao_ly_inline_link">Xem Tuổi Vợ Chồng</a>, <a href="{{ route('bazi.love') }}" class="mayhen_cao_ly_inline_link">Bát Tự Tình Duyên</a> &amp; <a href="{{ route('templates.index') }}" class="mayhen_cao_ly_inline_link">Thiệp Cưới Online</a></td>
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

                <div class="mayhen_marriage_faq_list mayhen_cao_ly_faq_clean">
                    <details class="mayhen_marriage_faq_item" open>
                        <summary>Cao Ly Đầu Hình có phải là phép xem tuổi duy nhất khi kết hôn không?</summary>
                        <p>Không. Cao Ly Đầu Hình chỉ là một lớp tham khảo dân gian dựa trên Can chồng và Chi vợ. Để có góc nhìn đầy đủ và khách quan hơn, bạn nên đối chiếu thêm Ngũ Hành Nạp Âm, Cung Phi Bát Trạch Du Niên tại công cụ <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_cao_ly_inline_link">Xem Tuổi Vợ Chồng Tổng Hợp</a> và quan trọng nhất là sự thấu hiểu thực tế giữa hai người.</p>
                    </details>
                    <details class="mayhen_marriage_faq_item">
                        <summary>Gặp cảnh Ngũ Biệt Ly hoặc Lục Tuyệt Mạng có phải không nên cưới nhau không?</summary>
                        <p>Hoàn toàn không. Đây là thuật ngữ mang tính ước lệ của văn bản cổ học, không phải chẩn đoán về tuổi thọ, bệnh tật hay kết cục ly hôn. Hôn nhân bền vững được quyết định bởi cách hai người giao tiếp, tôn trọng, sẻ chia tài chính và đồng hành cùng nhau mỗi ngày.</p>
                    </details>
                    <details class="mayhen_marriage_faq_item">
                        <summary>Sinh vào tháng 1 Dương lịch thì tra Cao Ly theo năm nào?</summary>
                        <p>Nếu bạn sinh trước ngày Mùng 1 Tết Nguyên Đán của năm đó, Can Chi năm sinh theo lịch Việt Nam vẫn thuộc năm Âm lịch trước. Hãy nhập đủ ngày tháng năm sinh tại trang Xem Tuổi Vợ Chồng để hệ thống tự động quy đổi chuẩn UTC+7.</p>
                    </details>
                    <details class="mayhen_marriage_faq_item">
                        <summary>Vì sao cùng một tổ hợp Can – Chi nhưng hai website lại ghi Cát/Hung khác nhau?</summary>
                        <p>Do Cao Ly Đầu Hình lưu truyền qua nhiều bản in và bản sao chép dân gian khác nhau theo vùng miền. Vì vậy Mây Hẹn luôn hiển thị rõ mã tổ hợp, nguồn tham khảo và tập trung vào gợi ý ứng dụng thực tế thay vì phán xét cực đoan.</p>
                    </details>
                </div>
            </div>

            {{-- Closing Editorial CTA Banner --}}
            <div class="mayhen_cao_ly_closing_cta">
                <div>
                    <span class="mayhen_cao_ly_closing_kicker">Bước tiếp theo cho ngày chung đôi</span>
                    <h3>Muốn xem trọn bộ Ngũ Hành, Cung Phi Bát Trạch &amp; Kim Lâu năm cưới?</h3>
                    <p>Đối chiếu đa phương pháp hoàn toàn miễn phí và chuẩn bị bộ thiệp cưới online tinh tế cho ngày trọng đại.</p>
                </div>
                <div class="mayhen_cao_ly_closing_actions">
                    <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_marriage_btn">Xem Tuổi Vợ Chồng Tổng Hợp &rarr;</a>
                    <a href="{{ route('templates.index') }}" class="mayhen_marriage_btn mayhen_marriage_btn--outline">Xem Mẫu Thiệp Cưới</a>
                </div>
            </div>
        </div>
    </section>
</div>

@php
    $caoLySchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebApplication',
                'name' => 'Xem Cao Ly Đầu Hình Online Miễn Phí — Mây Hẹn Duyên Hợp',
                'url' => $pageMeta['canonical'],
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'All',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'VND'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang Chủ', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Xem Cao Ly Đầu Hình', 'item' => route('marriage.caoly.index')],
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    ['@type' => 'Question', 'name' => 'Cao Ly Đầu Hình có phải là phép xem tuổi duy nhất khi kết hôn không?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Không. Cao Ly Đầu Hình chỉ là một lớp tham khảo dựa trên Thiên Can chồng và Địa Chi vợ; nên kết hợp thêm Nạp Âm, Cung Phi Bát Trạch và sự thấu hiểu thực tế của cặp đôi.']],
                    ['@type' => 'Question', 'name' => 'Gặp cảnh Ngũ Biệt Ly hoặc Lục Tuyệt Mạng có phải không nên cưới nhau không?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Không. Đây là thuật ngữ ước lệ trong văn bản cổ học, hoàn toàn không phải kết luận về tuổi thọ hay ly hôn; hạnh phúc hôn nhân phụ thuộc vào sự giao tiếp, tôn trọng và đồng hành của hai vợ chồng.']],
                    ['@type' => 'Question', 'name' => 'Sinh vào tháng 1 Dương lịch thì tra Cao Ly theo năm nào?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Người sinh trước Mùng 1 Tết Nguyên Đán thuộc Can Chi của năm Âm lịch trước đó. Mây Hẹn hỗ trợ quy đổi tự động theo lịch Việt Nam UTC+7 khi bạn nhập đủ ngày tháng năm sinh.']],
                    ['@type' => 'Question', 'name' => 'Vì sao cùng một tổ hợp Can – Chi nhưng hai website lại ghi Cát/Hung khác nhau?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Do Cao Ly Đầu Hình lưu truyền qua nhiều dị bản in ấn dân gian khác nhau. Mây Hẹn công khai mã tổ hợp, nguồn tham chiếu và diễn giải theo hướng nhân văn, thực tế.']],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($caoLySchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<script id="mayhenCaoLyDataset" type="application/json">{!! json_encode(['stems' => array_values($stems), 'branches' => array_values($branches), 'records' => $all120], JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/marriage.js') }}"></script>
@endpush

@extends('client.layouts.master')

@section('title', $pageMeta['title'])
@section('meta_description', $pageMeta['meta_description'])
@section('canonical', $pageMeta['canonical'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/bazi.css') }}?v={{ filemtime(public_path('assets/client/css/pages/bazi.css')) }}">
@endpush

@section('content')
<div class="mayhen_bazi_page">
    {{-- HERO: PHẦN ĐẦU EDITORIAL NỀN MỞ 1400PX + 4 CỘT TỨ TRỤ × NGŨ HÀNH 60FPS --}}
    <section class="mayhen_bazi_hero mayhen_bazi_hero--editorial">
        <div class="mayhen_bazi_hero_container">
            <div class="mayhen_bazi_hero_top mayhen_bazi_hero_top--editorial">
                <div class="mayhen_bazi_hero_intro">
                    <div class="mayhen_bazi_eyebrow mayhen_bazi_eyebrow--editorial">
                        <span class="mayhen_bazi_eyebrow_dot" aria-hidden="true"></span>
                        <span>Mây Hẹn – Tứ Trụ Nhân Sinh &bull; Chuẩn Tử Bình &amp; Thiên Văn Việt Nam</span>
                    </div>

                    @if ($topic === null)
                        <h1 class="mayhen_bazi_h1 mayhen_bazi_h1--editorial">
                            <span>Tra Cứu Bát Tự</span> &amp; <span>Lập Lá Số Tứ Trụ</span> Online Miễn Phí
                        </h1>
                    @else
                        <h1 class="mayhen_bazi_h1 mayhen_bazi_h1--editorial">{{ $pageMeta['h1'] }}</h1>
                    @endif

                    <p class="mayhen_bazi_lead mayhen_bazi_lead--editorial">
                        Hiểu bản thân, thấu hiểu nhân duyên, vun đắp cuộc sống. Lập lá số Bát Tự xác định 100% độc lập AI — đổi năm tại Lập Xuân, đổi tháng theo 12 mốc Tiết, hỗ trợ Giờ Mặt Trời Thực (True Solar Time), Tàng Can, Thập Thần, Cách Cục, Dụng Thần đa phương pháp và Đại Vận miễn phí.
                    </p>

                    <div class="mayhen_bazi_metrics_hairline" aria-label="Tiêu chuẩn lập lá số Bát Tự">
                        <div class="mayhen_bazi_metric_item">
                            <strong>100% Xác Định</strong>
                            <span>Đổi năm Lập Xuân &amp; 12 Tiết</span>
                        </div>
                        <div class="mayhen_bazi_metric_item">
                            <strong>Giờ Mặt Trời</strong>
                            <span>Hiệu chỉnh True Solar Time</span>
                        </div>
                        <div class="mayhen_bazi_metric_item">
                            <strong>Tứ Trụ 3D</strong>
                            <span>Tàng Can · Thập Thần · Đại Vận</span>
                        </div>
                    </div>

                    <div class="mayhen_bazi_hero_cta_row mayhen_bazi_hero_cta_row--editorial">
                        <a href="{{ route('bazi.love') }}" class="mayhen_bazi_hero_btn_primary">
                            <span>Bát Tự Tình Duyên</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                        @auth
                            <a href="{{ route('bazi.profiles') }}" class="mayhen_bazi_hero_btn_gold">
                                Hồ Sơ Của Tôi
                            </a>
                        @else
                            <a href="{{ route('bazi.library') }}" class="mayhen_bazi_hero_btn_gold">
                                Bách Khoa Bát Tự
                            </a>
                        @endauth
                    </div>
                </div>

                {{-- Sân khấu Độc Bản: 4 Cột Tứ Trụ (Năm-Tháng-Ngày-Giờ) kết nối Vòng Ngũ Hành Tương Sinh 60fps --}}
                <div class="mayhen_bazi_hero_stage" aria-hidden="true">
                    <svg class="mayhen_bazi_hero_svg" viewBox="0 0 470 276" fill="none">
                        {{-- Đường nối 4 Cột Tứ Trụ (Trái) → Vòng Ngũ Hành Tương Sinh (Phải) --}}
                        <path id="mhBzLink1" d="M 186 68 C 220 68, 240 82, 266 106" stroke="rgba(184, 139, 66, 0.38)" stroke-width="1.15" stroke-dasharray="4 7" class="mayhen_bazi_flow_line"/>
                        <path id="mhBzLink2" d="M 186 138 C 224 138, 238 138, 264 138" stroke="rgba(133, 24, 42, 0.48)" stroke-width="1.35" stroke-dasharray="4 7" class="mayhen_bazi_flow_line"/>
                        <path id="mhBzLink3" d="M 186 208 C 220 208, 240 194, 266 170" stroke="rgba(30, 77, 59, 0.4)" stroke-width="1.15" stroke-dasharray="4 7" class="mayhen_bazi_flow_line"/>

                        {{-- 4 Cột Tứ Trụ Kiến Trúc (Năm · Tháng · Ngày Nhật Chủ · Giờ) --}}
                        <g>
                            <rect x="10" y="38" width="38" height="196" rx="8" fill="#FFFDF8" stroke="rgba(184, 139, 66, 0.45)" stroke-width="1.1"/>
                            <text x="29" y="64" text-anchor="middle" fill="#6E6259" font-size="9.5" font-weight="600">NĂM</text>
                            <line x1="18" y1="76" x2="40" y2="76" stroke="rgba(184, 139, 66, 0.35)"/>
                            <text x="29" y="114" text-anchor="middle" fill="#1E4D3B" font-size="14" font-weight="700">Can</text>
                            <text x="29" y="164" text-anchor="middle" fill="#4E342E" font-size="14" font-weight="700">Chi</text>
                            <text x="29" y="216" text-anchor="middle" fill="#9A7228" font-size="8.5">Niên</text>

                            <rect x="56" y="38" width="38" height="196" rx="8" fill="#FFFDF8" stroke="rgba(184, 139, 66, 0.45)" stroke-width="1.1"/>
                            <text x="75" y="64" text-anchor="middle" fill="#6E6259" font-size="9.5" font-weight="600">THÁNG</text>
                            <line x1="64" y1="76" x2="86" y2="76" stroke="rgba(184, 139, 66, 0.35)"/>
                            <text x="75" y="114" text-anchor="middle" fill="#1E4D3B" font-size="14" font-weight="700">Can</text>
                            <text x="75" y="164" text-anchor="middle" fill="#4E342E" font-size="14" font-weight="700">Chi</text>
                            <text x="75" y="216" text-anchor="middle" fill="#9A7228" font-size="8.5">Nguyệt</text>

                            {{-- Cột Nhật Chủ nhấn Đỏ Son --}}
                            <rect x="102" y="28" width="42" height="216" rx="9" fill="#FFFDF8" stroke="#85182A" stroke-width="1.5"/>
                            <rect x="107" y="34" width="32" height="18" rx="4" fill="rgba(133, 24, 42, 0.1)"/>
                            <text x="123" y="46" text-anchor="middle" fill="#85182A" font-size="8.5" font-weight="700">NHẬT</text>
                            <text x="123" y="70" text-anchor="middle" fill="#85182A" font-size="9.5" font-weight="700">NGÀY</text>
                            <line x1="110" y1="80" x2="136" y2="80" stroke="rgba(133, 24, 42, 0.28)"/>
                            <text x="123" y="118" text-anchor="middle" fill="#85182A" font-size="15" font-weight="700">Chủ</text>
                            <text x="123" y="168" text-anchor="middle" fill="#4E342E" font-size="14" font-weight="700">Chi</text>
                            <text x="123" y="226" text-anchor="middle" fill="#85182A" font-size="8.5" font-weight="600">Bản Mệnh</text>

                            <rect x="152" y="38" width="36" height="196" rx="8" fill="#FFFDF8" stroke="rgba(184, 139, 66, 0.45)" stroke-width="1.1"/>
                            <text x="170" y="64" text-anchor="middle" fill="#6E6259" font-size="9.5" font-weight="600">GIỜ</text>
                            <line x1="158" y1="76" x2="182" y2="76" stroke="rgba(184, 139, 66, 0.35)"/>
                            <text x="170" y="114" text-anchor="middle" fill="#1E4D3B" font-size="14" font-weight="700">Can</text>
                            <text x="170" y="164" text-anchor="middle" fill="#4E342E" font-size="14" font-weight="700">Chi</text>
                            <text x="170" y="216" text-anchor="middle" fill="#9A7228" font-size="8.5">Thời</text>
                        </g>

                        {{-- Vòng Tròn Ngũ Hành Tương Sinh (Kim → Thủy → Mộc → Hỏa → Thổ) --}}
                        <g class="mayhen_bazi_wu_orbit">
                            <circle cx="352" cy="138" r="98" stroke="rgba(184, 139, 66, 0.3)" stroke-width="1" stroke-dasharray="3 6"/>
                        </g>
                        <circle id="mhBzWuRing" cx="352" cy="138" r="82" stroke="rgba(184, 139, 66, 0.42)" stroke-width="1.25"/>
                        {{-- Ngôi sao tương khắc mờ siêu mảnh bên trong --}}
                        <polygon points="352,56 400,204 274,113 430,113 304,204" stroke="rgba(184, 139, 66, 0.2)" stroke-width="0.95" fill="none"/>

                        {{-- Tâm Dụng Thần & Cân Bằng --}}
                        <circle cx="352" cy="138" r="24" fill="#FFFDF8" stroke="#B88B42" stroke-width="1.25"/>
                        <text x="352" y="135" text-anchor="middle" fill="#85182A" font-size="9.5" font-weight="700">DỤNG</text>
                        <text x="352" y="148" text-anchor="middle" fill="#1E4D3B" font-size="9.5" font-weight="700">THẦN</text>

                        {{-- 5 Hành Ngũ Hành --}}
                        <g>
                            <circle cx="352" cy="56" r="19" fill="#FFFDF8" stroke="#85182A" stroke-width="1.3"/>
                            <text x="352" y="60" text-anchor="middle" fill="#85182A" font-size="11" font-weight="700">Hỏa</text>

                            <circle cx="430" cy="113" r="19" fill="#FFFDF8" stroke="#B88B42" stroke-width="1.3"/>
                            <text x="430" y="117" text-anchor="middle" fill="#7D5E24" font-size="11" font-weight="700">Thổ</text>

                            <circle cx="400" cy="204" r="19" fill="#FFFDF8" stroke="#6E6259" stroke-width="1.3"/>
                            <text x="400" y="208" text-anchor="middle" fill="#4E453F" font-size="11" font-weight="700">Kim</text>

                            <circle cx="304" cy="204" r="19" fill="#FFFDF8" stroke="#2D5A7B" stroke-width="1.3"/>
                            <text x="304" y="208" text-anchor="middle" fill="#2D5A7B" font-size="11" font-weight="700">Thủy</text>

                            <circle cx="274" cy="113" r="19" fill="#FFFDF8" stroke="#1E4D3B" stroke-width="1.3"/>
                            <text x="274" y="117" text-anchor="middle" fill="#1E4D3B" font-size="11" font-weight="700">Mộc</text>
                        </g>

                        {{-- 5 Hạt xung Tứ Trụ → Ngũ Hành 60fps --}}
                        <circle r="2.8" fill="#85182A">
                            <animateMotion dur="3.0s" repeatCount="indefinite"><mpath href="#mhBzLink2"/></animateMotion>
                        </circle>
                        <circle r="2.4" fill="#B88B42">
                            <animateMotion dur="3.4s" begin="0.5s" repeatCount="indefinite"><mpath href="#mhBzLink1"/></animateMotion>
                        </circle>
                        <circle r="2.4" fill="#1E4D3B">
                            <animateMotion dur="3.6s" begin="1.0s" repeatCount="indefinite"><mpath href="#mhBzLink3"/></animateMotion>
                        </circle>
                        <circle r="3" fill="#85182A">
                            <animateMotion dur="7.5s" repeatCount="indefinite" path="M 352 56 A 82 82 0 1 1 351.9 56 Z"/>
                        </circle>
                        <circle r="2.6" fill="#1E4D3B">
                            <animateMotion dur="7.5s" begin="3.75s" repeatCount="indefinite" path="M 352 56 A 82 82 0 1 1 351.9 56 Z"/>
                        </circle>
                    </svg>
                </div>
            </div>

            <nav class="mayhen_bazi_quick_nav mayhen_bazi_quick_nav--editorial" aria-label="Phân mục Bát Tự">
                <a href="{{ route('bazi.index') }}" class="mayhen_bazi_pill {{ $topic === null ? 'is-active' : '' }}">Lập Lá Số Tứ Trụ</a>
                <a href="{{ route('bazi.love') }}" class="mayhen_bazi_pill">Bát Tự Tình Duyên</a>
                <a href="{{ route('bazi.topic', ['topic' => 'dung-than']) }}" class="mayhen_bazi_pill {{ $topic === 'dung-than' ? 'is-active' : '' }}">Dụng Thần</a>
                <a href="{{ route('bazi.topic', ['topic' => 'nhat-chu']) }}" class="mayhen_bazi_pill {{ $topic === 'nhat-chu' ? 'is-active' : '' }}">Nhật Chủ</a>
                <a href="{{ route('bazi.topic', ['topic' => 'thap-than']) }}" class="mayhen_bazi_pill {{ $topic === 'thap-than' ? 'is-active' : '' }}">Thập Thần</a>
                <a href="{{ route('bazi.topic', ['topic' => 'dai-van']) }}" class="mayhen_bazi_pill {{ $topic === 'dai-van' ? 'is-active' : '' }}">Đại Vận &amp; Lưu Niên</a>
                <a href="{{ route('bazi.reverse') }}" class="mayhen_bazi_pill">Tra Cứu Ngược</a>
                <a href="{{ route('bazi.library') }}" class="mayhen_bazi_pill">Bách Khoa Bát Tự</a>
                @auth
                    <a href="{{ route('bazi.profiles') }}" class="mayhen_bazi_pill">Hồ Sơ Của Tôi</a>
                @endauth
            </nav>
        </div>
    </section>

    <section class="mayhen_bazi_workspace_section">
        <div class="mayhen_bazi_container mayhen_bazi_container--wide">
            <div class="mayhen_bazi_hero_grid">
                {{-- Form Lập Lá Số --}}
                <div class="mayhen_bazi_card">
                    <h2 class="mayhen_bazi_card_title">Thông Tin Lập Lá Số Tứ Trụ</h2>
                    <p class="mayhen_bazi_card_sub">Tra cứu cơ bản miễn phí, không bắt buộc đăng nhập. Lưu hồ sơ, AI luận giải 10 tầng &amp; công cụ nâng cao áp dụng theo gói dịch vụ.</p>

                    {{-- Thanh trạng thái gói cước & hạn mức --}}
                    <div class="mayhen_bazi_plan_bar" id="mayhenBaziPlanBar">
                        @if ($baziQuota['is_logged_in'])
                            <div>
                                <span class="mayhen_bazi_badge">Gói {{ $baziQuota['plan_label'] }}</span>
                                <span id="mayhenBaziQuotaText" style="font-size:12.5px;color:#4E342E;margin-left:6px;">
                                    Còn <strong>{{ $baziQuota['remaining_today'] }}/{{ $baziQuota['daily_limit'] }}</strong> lượt lưu &amp; AI hôm nay · {{ $baziQuota['cooldown_label'] }} · Hỏi sâu tối đa {{ $baziQuota['max_followups'] }} câu/hồ sơ
                                </span>
                            </div>
                            @if ($baziQuota['plan_slug'] === 'premium')
                                <a href="{{ route('pricing') }}" style="font-size:12px;font-weight:600;color:#85182A;text-decoration:none;">Nâng cấp Plus/Pro &rarr;</a>
                            @endif
                        @else
                            <div style="font-size:12.5px;color:#4E342E;">
                                <strong>Chế độ Khách:</strong> Lập lá số cơ bản miễn phí. <a href="{{ route('login') }}" style="color:#1E4D3B;font-weight:600;">Đăng nhập (Premium 0đ)</a> để nhận 5 lượt lưu hồ sơ &amp; AI 10 tầng/ngày.
                            </div>
                        @endif
                    </div>

                    <form id="mayhenBaziForm" data-endpoint="{{ route('bazi.calculate') }}">
                        <div class="mayhen_bazi_form_grid mayhen_bazi_form_grid--2">
                            <div class="mayhen_bazi_field">
                                <label for="baziName">Họ tên hoặc biệt danh (tùy chọn)</label>
                                <input id="baziName" name="name" type="text" class="mayhen_bazi_input" placeholder="Ví dụ: Minh Anh">
                            </div>
                            <div class="mayhen_bazi_field">
                                <label for="baziGender">Phân loại Đại Vận (tùy chọn)</label>
                                <select id="baziGender" name="gender" class="mayhen_bazi_select">
                                    <option value="female">Nữ (theo quy ước Đại Vận)</option>
                                    <option value="male">Nam (theo quy ước Đại Vận)</option>
                                    <option value="unspecified">Không chọn (xem cả 2 chiều)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mayhen_bazi_form_grid">
                            <div class="mayhen_bazi_field">
                                <label for="mayhenBaziCalendarType">Loại lịch</label>
                                <select id="mayhenBaziCalendarType" name="calendar_type" class="mayhen_bazi_select">
                                    <option value="solar">Dương lịch</option>
                                    <option value="lunar">Âm lịch Việt Nam</option>
                                </select>
                            </div>
                            <div class="mayhen_bazi_field">
                                <label for="baziDay">Ngày</label>
                                <input id="baziDay" name="day" type="number" min="1" max="31" value="15" class="mayhen_bazi_input" required>
                            </div>
                            <div class="mayhen_bazi_field">
                                <label for="baziMonth">Tháng</label>
                                <input id="baziMonth" name="month" type="number" min="1" max="12" value="5" class="mayhen_bazi_input" required>
                            </div>
                        </div>

                        <div class="mayhen_bazi_form_grid">
                            <div class="mayhen_bazi_field">
                                <label for="baziYear">Năm (1900–2100)</label>
                                <input id="baziYear" name="year" type="number" min="1900" max="2100" value="1995" class="mayhen_bazi_input" required>
                            </div>
                            <div class="mayhen_bazi_field">
                                <label for="mayhenBaziTimeAccuracy">Độ chính xác giờ sinh</label>
                                <select id="mayhenBaziTimeAccuracy" name="time_accuracy" class="mayhen_bazi_select">
                                    <option value="exact">Biết chính xác</option>
                                    <option value="approx">Gần đúng</option>
                                    <option value="window">Khoảng giờ</option>
                                    <option value="session">Chỉ biết buổi</option>
                                    <option value="unknown">Không biết giờ sinh</option>
                                </select>
                            </div>
                            <div class="mayhen_bazi_field" id="mayhenBaziHourInputs">
                                <label for="baziHour">Giờ : Phút (24h)</label>
                                <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
                                    <input id="baziHour" name="hour" type="number" min="0" max="23" value="9" class="mayhen_bazi_input" aria-label="Giờ sinh">
                                    <input name="minute" type="number" min="0" max="59" value="30" class="mayhen_bazi_input" aria-label="Phút sinh">
                                </div>
                            </div>
                        </div>

                        <div class="mayhen_bazi_form_grid mayhen_bazi_form_grid--2">
                            <div class="mayhen_bazi_field">
                                <label for="baziLocation">Địa điểm sinh (Kinh độ &amp; Múi giờ)</label>
                                <select id="baziLocation" name="location_key" class="mayhen_bazi_select">
                                    @foreach ($locations as $key => $loc)
                                        <option value="{{ $key }}" @selected($key === 'ha-noi')>{{ $loc['name'] }} ({{ $loc['country'] }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mayhen_bazi_field">
                                <label for="baziMethod">Phương pháp lập lá số (Method Profile)</label>
                                <select id="baziMethod" name="method_id" class="mayhen_bazi_select">
                                    @foreach ($methods as $mid => $m)
                                        @php
                                            $isPlusMethod = in_array($mid, ['tu_binh_true_solar_v1', 'tu_binh_lmst_v1'], true);
                                        @endphp
                                        <option value="{{ $mid }}">{{ $m['name'] }}@if ($isPlusMethod && ! $baziQuota['allow_solar_time']) [Gói {{ app(\App\Services\FeatureAccess::class)->planName('bazi_advanced') }}+]@endif</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mayhen_bazi_check_row">
                            <label id="mayhenBaziLeapWrap" style="display:none;align-items:center;gap:6px;">
                                <input type="checkbox" name="is_leap_month" value="1"> Tháng nhuận Âm lịch
                            </label>
                            @auth
                                <label style="display:inline-flex;align-items:center;gap:6px;">
                                    <input type="checkbox" name="save_profile" value="1" checked> Lưu vào Hồ Sơ Cá Nhân
                                </label>
                                <label style="display:inline-flex;align-items:center;gap:6px;">
                                    <input type="checkbox" name="use_ai" value="1"> Bật AI luận giải 10 tầng
                                </label>
                            @endauth
                        </div>

                        <div id="mayhenBaziFormError" style="color:#85182A;font-size:13px;margin-bottom:8px;"></div>
                        <div id="mayhenBaziSavedNotice" style="display:none;margin-bottom:10px;padding:10px 12px;background:rgba(30,77,59,0.08);border-radius:10px;font-size:13px;"></div>

                        <div style="display:flex;flex-wrap:wrap;gap:10px;">
                            <button type="submit" class="mayhen_bazi_btn" style="flex:1;">Lập Lá Số Tứ Trụ Ngay</button>
                            <button type="button" id="mayhenBaziCompareBtn" data-endpoint="{{ route('bazi.compare') }}" class="mayhen_bazi_btn mayhen_bazi_btn--outline">
                                So Sánh Trường Phái @if (! $baziQuota['allow_compare_methods']) <span style="font-size:11px;color:#85182A;">({{ app(\App\Services\FeatureAccess::class)->planName('bazi_advanced') }}+)</span> @endif
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Không Gian Tứ Trụ 3D & Bảng 2D --}}
                <div class="mayhen_bazi_stage_card" id="mayhenBaziStageCard">
                    <div class="mayhen_bazi_stage_top">
                        <div>
                            <div style="font-size:11px;letter-spacing:0.12em;text-transform:uppercase;color:#CFA860;">KHÔNG GIAN TỨ TRỤ 3D</div>
                            <div id="mayhenBaziStageMeta" style="font-size:13px;color:rgba(250,245,235,0.82);margin-top:2px;">Đang hiển thị lá số minh họa</div>
                        </div>
                        <div class="mayhen_bazi_stage_controls">
                            <button type="button" class="mayhen_bazi_stage_btn is-active" data-bazi-view="3d">Tứ Trụ 3D</button>
                            <button type="button" class="mayhen_bazi_stage_btn" data-bazi-view="2d">Bảng 2D</button>
                            <label style="font-size:11.5px;color:#F4DCAA;display:inline-flex;align-items:center;gap:6px;">
                                Xoay 3D
                                <input id="mayhenBaziTiltRange" type="range" min="-18" max="18" value="0" style="width:74px;">
                            </label>
                        </div>
                    </div>

                    <div id="mayhenBaziViewport3D" class="mayhen_bazi_pillars_viewport">
                        <div id="mayhenBaziPillars3D" class="mayhen_bazi_pillars_3d"></div>
                    </div>

                    <div id="mayhenBaziTable2D" class="mayhen_bazi_table_wrap" style="display:none;color:#292524;"></div>

                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:12px;padding-top:12px;border-top:1px solid rgba(250,245,235,0.16);">
                        <span style="font-size:12px;color:rgba(250,245,235,0.75);">Xuất bản nghệ thuật (ẩn ngày giờ sinh):</span>
                        <div style="display:flex;gap:6px;">
                            <button type="button" class="mayhen_bazi_stage_btn" data-bazi-export="1:1">PNG 1:1</button>
                            <button type="button" class="mayhen_bazi_stage_btn" data-bazi-export="4:5">PNG 4:5</button>
                            <button type="button" class="mayhen_bazi_stage_btn" data-bazi-export="9:16">PNG 9:16</button>
                        </div>
                    </div>
                </div>
            </div>

            <div id="mayhenBaziCompareResult" style="margin-top:16px;"></div>
        </div>
    </section>

    {{-- KẾT QUẢ PHÂN TÍCH CHUYÊN SÂU --}}
    <div class="mayhen_bazi_container">
        <div id="mayhenBaziWarnings" class="mayhen_bazi_warning_box" style="display:none;margin-top:20px;"></div>

        {{-- Chi tiết Thời gian sinh, Lập Xuân & Giờ Mặt Trời --}}
        <section class="mayhen_bazi_section">
            <div class="mayhen_bazi_card">
                <h2 class="mayhen_bazi_card_title">Căn Cứ Thời Gian Sinh, Lập Xuân &amp; Giờ Mặt Trời</h2>
                <div id="mayhenBaziTimeDetail"></div>
            </div>
        </section>

        {{-- Ngũ Hành 3 Chế Độ & Thập Thần Orbit --}}
        <section class="mayhen_bazi_section">
            <div class="mayhen_bazi_two_col">
                <div class="mayhen_bazi_card">
                    <h2 class="mayhen_bazi_card_title">Phân Tích Ngũ Hành (3 Chế Độ Độc Lập)</h2>
                    <div class="mayhen_bazi_tabs">
                        <button type="button" class="mayhen_bazi_tab_btn mayhen_bazi_el_mode_btn is-active" data-el-mode="eight_chars">8 Chữ</button>
                        <button type="button" class="mayhen_bazi_tab_btn mayhen_bazi_el_mode_btn" data-el-mode="with_hidden">Mở Rộng Tàng Can</button>
                        <button type="button" class="mayhen_bazi_tab_btn mayhen_bazi_el_mode_btn" data-el-mode="seasonal_qi">Khí Thế Nguyệt Lệnh</button>
                    </div>
                    <div id="mayhenBaziElementsSvg" class="mayhen_bazi_svg_box"></div>
                    <div id="mayhenBaziElementsBars"></div>
                </div>

                <div class="mayhen_bazi_card">
                    <h2 class="mayhen_bazi_card_title">Thập Thần Orbit (Xoay Quanh Nhật Chủ)</h2>
                    <p class="mayhen_bazi_card_sub">Bấm vào từng Thập Thần để xem định nghĩa và vị trí xuất hiện trong lá số (phân biệt rõ hiện diện vs thư viện).</p>
                    <div id="mayhenBaziTenGodsSvg" class="mayhen_bazi_svg_box"></div>
                    <div id="mayhenBaziTenGodsDetail"></div>
                </div>
            </div>
        </section>

        {{-- Cách Cục, Dụng Thần Đa Phương Pháp & Thần Sát --}}
        <section class="mayhen_bazi_section">
            <div class="mayhen_bazi_two_col">
                <div class="mayhen_bazi_card">
                    <h2 class="mayhen_bazi_card_title">Cách Cục, Quan Hệ Can Chi &amp; Dụng Thần Đa Phương Pháp</h2>
                    <div id="mayhenBaziStructureBox"></div>
                </div>
                <div class="mayhen_bazi_card">
                    <h2 class="mayhen_bazi_card_title">Thần Sát Bát Tự &amp; Thai Nguyên / Mệnh Cung</h2>
                    <p class="mayhen_bazi_card_sub">Lớp thông tin bổ sung theo Tam Mệnh Thông Hội (phân biệt hoàn toàn với hệ thống sao của Tử Vi Đẩu Số).</p>
                    <div id="mayhenBaziStarsBox"></div>
                </div>
            </div>
        </section>

        {{-- Timeline Đại Vận & Time Travel Lưu Niên / Lưu Nguyệt --}}
        <section class="mayhen_bazi_section">
            <div class="mayhen_bazi_card">
                <h2 class="mayhen_bazi_card_title">Timeline Đại Vận 10 Năm &amp; Time Travel (Lưu Niên · Lưu Nguyệt)</h2>
                <div id="mayhenBaziLuckBox" style="margin-bottom:20px;"></div>

                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding-top:16px;border-top:1px solid var(--mayhen-bazi-border);margin-bottom:14px;">
                    <label for="mayhenBaziAnnualYear" style="font-weight:600;font-size:13.5px;">Chọn năm Time Travel (Lưu Niên &amp; 12 Lưu Nguyệt):</label>
                    <input id="mayhenBaziAnnualYear" type="number" min="1900" max="2100" value="{{ now('Asia/Ho_Chi_Minh')->year }}" data-endpoint="{{ route('bazi.annual_flow') }}" class="mayhen_bazi_input" style="width:120px;">
                    <span style="font-size:12.5px;color:#6E6259;">(Không làm thay đổi 4 trụ gốc)</span>
                </div>
                <div id="mayhenBaziAnnualBox"></div>
            </div>
        </section>

        {{-- Cây Lập Luận (Evidence Graph) --}}
        <section class="mayhen_bazi_section">
            <div class="mayhen_bazi_card">
                <h2 class="mayhen_bazi_card_title">Cây Lập Luận &amp; Căn Cứ Quy Tắc (Evidence Graph)</h2>
                <p class="mayhen_bazi_card_sub">Mọi nhận định của hệ thống và AI đều truy xuất được về đúng Rule ID, Can Chi và tác phẩm cổ điển tương ứng.</p>
                <div id="mayhenBaziEvidenceBox" class="mayhen_bazi_evidence_list"></div>
            </div>
        </section>

        {{-- Báo Cáo Luận Giải 10 Tầng --}}
        <section class="mayhen_bazi_section">
            <div class="mayhen_bazi_card">
                <h2 class="mayhen_bazi_card_title">Luận Giải Bát Tự 10 Tầng Có Căn Cứ</h2>
                <div id="mayhenBaziReportBox" class="mayhen_bazi_report_grid"></div>
            </div>
        </section>

        {{-- Nội Dung Kiến Thức Chuẩn SEO & Liên Kết Hệ Sinh Thái Mây Hẹn --}}
        <section class="mayhen_bazi_section">
            <div class="mayhen_bazi_card">
                <h2 class="mayhen_bazi_card_title">Bát Tự – Tứ Trụ Là Gì? Phân Biệt Với Tử Vi &amp; Nạp Âm Năm Sinh</h2>
                <div style="font-size:14px;line-height:1.72;color:var(--mayhen-bazi-ink);display:grid;gap:12px;">
                    <p><strong>Bát Tự (Tứ Trụ)</strong> là hệ thống mệnh lý cổ học phương Đông dựa trên 4 trụ thời gian sinh: <em>Trụ Năm, Trụ Tháng, Trụ Ngày và Trụ Giờ</em> (gồm 4 Thiên Can và 4 Địa Chi, hợp thành 8 chữ). Trung tâm của toàn bộ lá số là <strong>Nhật Chủ (Thiên Can Trụ Ngày)</strong> — hoàn toàn khác với việc chỉ xem mệnh Nạp Âm theo năm sinh hay xem tuổi con giáp.</p>
                    <p>Khác với <a href="{{ route('tuvi.index') }}" style="color:#1E4D3B;font-weight:600;">Tử Vi Đẩu Số</a> (an hơn 100 sao vào 12 cung theo ngày giờ Âm lịch), Bát Tự tính Trụ Năm theo <strong>thời điểm Lập Xuân</strong> và Trụ Tháng theo <strong>12 mốc Tiết Khí</strong> trên quỹ đạo Mặt Trời. Bạn cũng có thể đối chiếu ngày âm dương chuẩn Việt Nam tại <a href="{{ route('calendar.index') }}" style="color:#1E4D3B;font-weight:600;">Vạn Niên Lịch Mây Hẹn</a> hoặc khám phá thêm <a href="{{ route('bazi.love') }}" style="color:#85182A;font-weight:600;">Bát Tự Tình Duyên &amp; Hôn Nhân</a> trước khi chuẩn bị <a href="{{ route('templates.index') }}" style="color:#1E4D3B;font-weight:600;">Thiệp Cưới Online</a>.</p>
                </div>
            </div>
        </section>
    </div>
</div>

<script id="mayhenBaziInitialData" type="application/json">{!! json_encode(['chart' => $sampleChart, 'report' => $sampleReport], JSON_UNESCAPED_UNICODE) !!}</script>

{{-- MÀN HÌNH PHỦ ANIMATION CHỜ TOÀN TRANG (60fps GPU, KHÓA TƯƠNG TÁC CHỐNG BẤM NHẦM) --}}
<div id="mayhenBaziLoadingOverlay" class="mayhen_bazi_loading_overlay" aria-hidden="true" role="status" aria-live="polite">
    <div class="mayhen_bazi_loading_card">
        <div class="mayhen_bazi_loading_emblem" aria-hidden="true">
            <div class="mayhen_bazi_loading_ring mayhen_bazi_loading_ring--outer"></div>
            <div class="mayhen_bazi_loading_ring mayhen_bazi_loading_ring--inner"></div>
            <span class="mayhen_bazi_loading_kanji">八字</span>
        </div>
        <h3 id="mayhenBaziLoadingTitle" class="mayhen_bazi_loading_title">Đang Khởi Lập Lá Số Tứ Trụ...</h3>
        <p id="mayhenBaziLoadingSub" class="mayhen_bazi_loading_sub">Hệ thống đang đối chiếu Tiết Khí thiên văn và quy tắc Tử Bình.</p>
        <ol class="mayhen_bazi_loading_steps" id="mayhenBaziLoadingSteps">
            <li data-step="0"><span>1</span> Quy đổi Lịch Pháp Việt Nam &amp; 12 mốc Tiết Khí</li>
            <li data-step="1"><span>2</span> An Tứ Trụ, Tàng Can &amp; Ma trận Thập Thần</li>
            <li data-step="2"><span>3</span> Phân tích Nguyệt Lệnh, Cách Cục &amp; Dụng Thần</li>
            <li data-step="3"><span>4</span> Hoàn thiện Luận Giải 10 Tầng &amp; Lưu Hồ Sơ</li>
        </ol>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/bazi.js') }}"></script>
@endpush

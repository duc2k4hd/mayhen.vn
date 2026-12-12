@extends('client.layouts.master')

@section('title', $pageMeta['title'] ?? 'Xem Lịch Âm & Lịch Vạn Niên Online Miễn Phí Hôm Nay')
@section('meta_description', $pageMeta['meta_description'] ?? 'Xem Lịch Âm hôm nay và Lịch Vạn Niên online miễn phí chuẩn Việt Nam UTC+7 tại Mây Hẹn.')
@section('canonical', $pageMeta['canonical'] ?? route('calendar.index'))
@if (empty($isIndexable))
    @section('robots', 'noindex, follow')
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/calendar.css') }}?v={{ filemtime(public_path('assets/client/css/pages/calendar.css')) }}">
@endpush

@php
    $calFaqs = [
        [
            'q' => 'Hôm nay âm lịch là ngày mấy và xem lịch âm ở đâu chính xác nhất?',
            'a' => 'Ngay đầu trang Lịch Âm Mây Hẹn hiển thị trực tiếp ngày Dương lịch, ngày Âm lịch hôm nay theo giờ Việt Nam (UTC+7), Can Chi ngày/tháng/năm, Nạp Âm Ngũ Hành, Ngày Hoàng Đạo hay Hắc Đạo, Tiết Khí hiện hành và 12 khung Giờ Hoàng Đạo. Dữ liệu được tính xác định từ thuật toán thiên văn hiện đại nên luôn nhất quán tuyệt đối.',
        ],
        [
            'q' => 'Lịch âm Việt Nam tại Mây Hẹn tính theo múi giờ và quy tắc nào?',
            'a' => 'Mây Hẹn áp dụng chuẩn Lịch Việt Nam hiện hành theo múi giờ UTC+7 (Asia/Ho_Chi_Minh), tính trực tiếp thời điểm Sóc (mùng 1) và Trung Khí (tháng nhuận) theo thuật toán thiên văn Hồ Ngọc Đức / Jean Meeus trong phạm vi 1900–2100.',
        ],
        [
            'q' => 'Vì sao lịch âm Việt Nam đôi khi khác lịch Trung Quốc 1 ngày hoặc khác tháng nhuận?',
            'a' => 'Lịch Việt Nam quy chiếu theo múi giờ UTC+7 (Hà Nội) còn lịch Trung Quốc quy chiếu theo UTC+8 (Bắc Kinh). Khi thời điểm Sóc hoặc Trung Khí rơi vào khoảng 23:00–23:59 giờ Việt Nam (tức 00:00–00:59 ngày hôm sau tại Bắc Kinh), ngày mùng 1 hoặc tháng nhuận của hai nước có thể lệch nhau — chẳng hạn Tết Ất Sửu 1985 hay tháng nhuận năm 2030.',
        ],
        [
            'q' => 'Ngày Hoàng Đạo và Giờ Hoàng Đạo có ý nghĩa gì khi chọn ngày tốt?',
            'a' => 'Theo Ngọc Hạp Thông Thư cổ truyền, mỗi tháng Âm lịch có 6 vị thần Hoàng Đạo (Thanh Long, Minh Đường, Kim Quỹ, Bảo Quang, Ngọc Đường, Tư Mệnh) và 6 vị Hắc Đạo luân phiên theo Địa Chi ngày và 12 Thời Thần (Tý đến Hợi). Người Việt thường ưu tiên ngày và giờ Hoàng Đạo cho cưới hỏi, khai trương, xuất hành, nhập trạch, đồng thời kết hợp thêm 12 Trực và 28 Tú.',
        ],
        [
            'q' => 'Cách đổi ngày Dương lịch sang Âm lịch và tính ngày giỗ hàng năm chuẩn nhất?',
            'a' => 'Bạn có thể dùng công cụ Đổi Ngày Âm ↔ Dương ngay trên trang này cho mọi mốc từ năm 1900 đến 2100 (hỗ trợ cả tháng nhuận). Riêng với ngày giỗ hay sinh nhật Âm lịch, tab Tính Ngày Giỗ sẽ tự động quy đổi ra ngày Dương lịch cho 6 năm liên tiếp, đồng thời xử lý minh bạch trường hợp tháng thiếu 29 ngày hoặc năm có tháng nhuận.',
        ],
        [
            'q' => '24 Tiết Khí trong lịch vạn niên được xác định như thế nào?',
            'a' => '24 Tiết Khí (từ Lập Xuân đến Đại Hàn) là hệ mốc dương lịch – thiên văn chia vòng hoàng đạo 360° thành 24 phần đều nhau, mỗi tiết khí ứng với 15° kinh độ Mặt Trời. Thời điểm giao tiết thay đổi từng phút mỗi năm theo quỹ đạo Trái Đất và được Mây Hẹn tính chính xác theo giờ Việt Nam (UTC+7).',
        ],
        [
            'q' => 'Ngày 15 Âm lịch có luôn trùng chính xác với thời điểm Trăng Tròn (Full Moon) không?',
            'a' => 'Không nhất thiết. Do quỹ đạo Mặt Trăng hình elip, thời điểm Trăng Tròn thiên văn (góc pha 180°) thường rơi vào ngày 15, 16 hoặc đôi khi 14, 17 Âm lịch. Mây Hẹn hiển thị tách biệt cả ngày Âm lịch lẫn thời điểm Trăng Tròn, Trăng Non thiên văn chính xác đến từng phút.',
        ],
    ];
@endphp

@if (!empty($isIndexable))
@push('structured_data')
    @php
        $calSchemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => 'Xem Lịch Âm & Lịch Vạn Niên Online Miễn Phí Hôm Nay — Mây Hẹn',
                'url' => $pageMeta['canonical'] ?? route('calendar.index'),
                'applicationCategory' => 'UtilitiesApplication',
                'operatingSystem' => 'All',
                'inLanguage' => 'vi',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'VND'],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Xem Lịch Âm Hôm Nay', 'item' => route('calendar.index')],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => array_map(static fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => $item['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $item['a'],
                    ],
                ], $calFaqs),
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($calSchemas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush
@endif

@section('content')
@php
    $d = $dayBundle['day'];
    $alm = $dayBundle['almanac'];
    $moon = $dayBundle['moon_phase'];
    $sun = $dayBundle['sun_times'];
    $term = $dayBundle['solar_term'];
    $hols = $dayBundle['holidays'] ?? [];
    $activeToolTab = match ($focusSection ?? null) {
        'anniversary' => 'anniversary',
        default => 'converter',
    };
@endphp

<div class="mayhen_calendar_page">
    <!-- 1. Hero: Masthead Thiên Văn Nền Mở 1400px + Tờ Lịch Bloc 3D & Pha Mặt Trăng -->
    <section class="mayhen_calendar_hero mayhen_calendar_hero--editorial">
        <div class="mayhen_calendar_hero_container">
            <div class="mayhen_calendar_hero_top mayhen_calendar_hero_top--editorial">
                <div class="mayhen_calendar_masthead_copy">
                    <div class="mayhen_calendar_eyebrow mayhen_calendar_eyebrow--editorial">
                        <span class="mayhen_calendar_live_dot" aria-hidden="true"></span>
                        <span>MÂY HẸN – VẠN NIÊN LỊCH · CHUẨN VIỆT NAM UTC+7</span>
                    </div>
                    <h1 class="mayhen_calendar_h1 mayhen_calendar_h1--editorial">{{ $pageMeta['h1'] ?? 'Xem Lịch Âm & Lịch Vạn Niên Online Miễn Phí Hôm Nay' }}</h1>

                    <div class="mayhen_calendar_quick_links mayhen_calendar_quick_links--editorial">
                        <a href="{{ route('calendar.converter') }}" class="mayhen_calendar_pill_link">Đổi Ngày Âm Dương</a>
                        <a href="{{ route('calendar.year', ['year' => $d['solar']['year']]) }}" class="mayhen_calendar_pill_link">Lịch Năm {{ $d['solar']['year'] }}</a>
                        <a href="{{ route('calendar.solar_terms') }}" class="mayhen_calendar_pill_link">24 Tiết Khí</a>
                        <a href="{{ route('calendar.anniversary') }}" class="mayhen_calendar_pill_link">Tính Ngày Giỗ</a>
                        <a href="{{ route('calendar.my_events') }}" class="mayhen_calendar_pill_link">Lịch Gia Đình</a>
                    </div>
                </div>

                {{-- Sân khấu Thiên Văn Ngang: Đường Chân Trời Mặt Trời & Chu Kỳ 8 Pha Mặt Trăng (Pure SVG + CSS 60fps) --}}
                <div class="mayhen_calendar_ephemeris_stage" aria-hidden="true">
                    <svg class="mayhen_calendar_ephemeris_svg" viewBox="0 0 460 124" fill="none">
                        {{-- Đường chân trời mảnh --}}
                        <line x1="18" y1="84" x2="442" y2="84" stroke="rgba(184, 139, 66, 0.42)" stroke-width="1"/>
                        <line x1="230" y1="12" x2="230" y2="84" stroke="rgba(184, 139, 66, 0.24)" stroke-width="1" stroke-dasharray="3 4"/>

                        {{-- Cung Mặt Trời từ Bình Minh → Chính Ngọ → Hoàng Hôn --}}
                        <path id="mhCalSunArc" d="M 38 84 Q 230 -16 422 84" stroke="rgba(184, 139, 66, 0.34)" stroke-width="1.2"/>
                        <path d="M 38 84 Q 230 -16 422 84" stroke="rgba(133, 24, 42, 0.48)" stroke-width="1.35" stroke-dasharray="4 8" class="mayhen_calendar_arc_flow"/>

                        {{-- Hạt Mặt Trời lướt êm dọc cung chân trời --}}
                        <circle r="6" fill="rgba(184, 139, 66, 0.24)">
                            <animateMotion dur="9s" repeatCount="indefinite"><mpath href="#mhCalSunArc"/></animateMotion>
                        </circle>
                        <circle r="3.4" fill="#85182A">
                            <animateMotion dur="9s" repeatCount="indefinite"><mpath href="#mhCalSunArc"/></animateMotion>
                        </circle>

                        {{-- 3 Điểm mốc Bình Minh · Chính Ngọ · Hoàng Hôn --}}
                        <circle cx="38" cy="84" r="3.2" fill="#FAF6EE" stroke="#B88B42" stroke-width="1.4"/>
                        <circle cx="230" cy="34" r="3.2" fill="#FAF6EE" stroke="#85182A" stroke-width="1.4"/>
                        <circle cx="422" cy="84" r="3.2" fill="#FAF6EE" stroke="#1E4D3B" stroke-width="1.4"/>

                        <text x="38" y="72" text-anchor="middle" fill="#6B6156" font-size="9.5" font-weight="600">{{ $sun['sunrise'] ?? '06:00' }}</text>
                        <text x="230" y="23" text-anchor="middle" fill="#85182A" font-size="9.5" font-weight="700">Chính Ngọ · {{ $sun['solar_noon'] ?? '11:50' }}</text>
                        <text x="422" y="72" text-anchor="middle" fill="#6B6156" font-size="9.5" font-weight="600">{{ $sun['sunset'] ?? '17:30' }}</text>

                        {{-- Chu kỳ 8 Pha Mặt Trăng dọc chân đường chân trời --}}
                        <g transform="translate(0, 102)">
                            <circle cx="62" cy="0" r="6.5" fill="#1F1915" stroke="#B88B42" stroke-width="1"/>
                            <g transform="translate(110, 0)">
                                <circle cx="0" cy="0" r="6.5" fill="#1F1915" stroke="#B88B42" stroke-width="1"/>
                                <path d="M 0 -6.5 A 6.5 6.5 0 0 1 0 6.5 A 3.6 6.5 0 0 0 0 -6.5 Z" fill="#E6C98C"/>
                            </g>
                            <g transform="translate(158, 0)">
                                <circle cx="0" cy="0" r="6.5" fill="#1F1915" stroke="#B88B42" stroke-width="1"/>
                                <path d="M 0 -6.5 A 6.5 6.5 0 0 1 0 6.5 Z" fill="#E6C98C"/>
                            </g>
                            <g transform="translate(206, 0)">
                                <circle cx="0" cy="0" r="6.5" fill="#E6C98C" stroke="#B88B42" stroke-width="1"/>
                                <path d="M 0 -6.5 A 6.5 6.5 0 0 0 0 6.5 A 3.4 6.5 0 0 1 0 -6.5 Z" fill="#1F1915"/>
                            </g>
                            <circle cx="254" cy="0" r="6.5" fill="#E6C98C" stroke="#85182A" stroke-width="1.3"/>
                            <g transform="translate(302, 0)">
                                <circle cx="0" cy="0" r="6.5" fill="#E6C98C" stroke="#B88B42" stroke-width="1"/>
                                <path d="M 0 -6.5 A 6.5 6.5 0 0 1 0 6.5 A 3.4 6.5 0 0 0 0 -6.5 Z" fill="#1F1915"/>
                            </g>
                            <g transform="translate(350, 0)">
                                <circle cx="0" cy="0" r="6.5" fill="#1F1915" stroke="#B88B42" stroke-width="1"/>
                                <path d="M 0 -6.5 A 6.5 6.5 0 0 0 0 6.5 Z" fill="#E6C98C"/>
                            </g>
                            <g transform="translate(398, 0)">
                                <circle cx="0" cy="0" r="6.5" fill="#1F1915" stroke="#B88B42" stroke-width="1"/>
                                <path d="M 0 -6.5 A 6.5 6.5 0 0 0 0 6.5 A 3.6 6.5 0 0 1 0 -6.5 Z" fill="#E6C98C"/>
                            </g>
                        </g>
                    </svg>
                    <div class="mayhen_calendar_ephemeris_caption">
                        <span>{{ $d['can_chi']['day']['label'] ?? '' }}</span>
                        <span>·</span>
                        <span>Tiết {{ $term['current']['name'] ?? '' }}</span>
                        <span>·</span>
                        <span>{{ $moon['name'] ?? 'Chu kỳ Mặt Trăng' }}</span>
                    </div>
                </div>
            </div>

            <div class="mayhen_calendar_hero_grid">
                <!-- Left: 3D Bloc Tear-Off Card -->
                <div class="mayhen_calendar_bloc_stage">
                    <div class="mayhen_calendar_bloc_card" id="calBlocCard">
                        <div class="mayhen_calendar_bloc_header">
                            <span class="mayhen_calendar_bloc_month_label" id="calBlocMonthLabel">
                                THÁNG {{ str_pad((string) $d['solar']['month'], 2, '0', STR_PAD_LEFT) }} · NĂM {{ $d['solar']['year'] }}
                            </span>
                            <div class="mayhen_calendar_bloc_nav">
                                <button type="button" id="calPrevDayBtn" class="mayhen_calendar_bloc_btn" aria-label="Ngày trước">‹ Hôm qua</button>
                                <button type="button" id="calTodayBtn" class="mayhen_calendar_bloc_btn">Hôm nay</button>
                                <button type="button" id="calNextDayBtn" class="mayhen_calendar_bloc_btn" aria-label="Ngày sau">Ngày mai ›</button>
                            </div>
                        </div>

                        <div class="mayhen_calendar_bloc_body">
                            <div class="mayhen_calendar_solar_focus">
                                <div class="mayhen_calendar_weekday" id="calWeekday">{{ $d['solar']['weekday_name'] }}</div>
                                <div class="mayhen_calendar_big_day" id="calBigDay">{{ $d['solar']['day'] }}</div>
                                <div class="mayhen_calendar_solar_full" id="calSolarFull">Dương lịch: {{ $d['solar']['label'] }}</div>
                            </div>

                            <div class="mayhen_calendar_lunar_panel">
                                <div class="mayhen_calendar_lunar_badge_row">
                                    <span id="calQualityTag" class="mayhen_calendar_tag mayhen_calendar_tag--{{ $alm['day_quality']['type'] }}">
                                        ✦ {{ $alm['day_quality']['label'] }} ({{ $alm['day_quality']['god_name'] }})
                                    </span>
                                    @if ($d['lunar']['is_leap_month'])
                                        <span class="mayhen_calendar_tag mayhen_calendar_tag--leap">Tháng Nhuận</span>
                                    @endif
                                </div>

                                <div class="mayhen_calendar_lunar_big" id="calLunarBig">
                                    {{ str_pad((string) $d['lunar']['day'], 2, '0', STR_PAD_LEFT) }}/{{ str_pad((string) $d['lunar']['month'], 2, '0', STR_PAD_LEFT) }}{{ $d['lunar']['is_leap_month'] ? ' (Nhuận)' : '' }} Âm Lịch
                                </div>
                                <div style="font-size: 13px; color: #57534E;" id="calLunarSub">
                                    Năm {{ $d['can_chi']['year']['label'] }} ({{ $d['can_chi']['year']['zodiac'] }}) · {{ $d['lunar']['month_size_label'] }}
                                </div>

                                <div class="mayhen_calendar_canchi_grid">
                                    <div class="mayhen_calendar_canchi_item">
                                        <span>Can Chi Ngày</span>
                                        <strong id="calCanChiDay">{{ $d['can_chi']['day']['label'] }}</strong>
                                    </div>
                                    <div class="mayhen_calendar_canchi_item">
                                        <span>Nạp Âm Ngày</span>
                                        <strong id="calNapAmDay">{{ $d['can_chi']['day']['nap_am']['name'] }} ({{ $d['can_chi']['day']['nap_am']['element'] }})</strong>
                                    </div>
                                    <div class="mayhen_calendar_canchi_item">
                                        <span>Can Chi Tháng</span>
                                        <strong id="calCanChiMonth">{{ $d['can_chi']['month']['label'] }}</strong>
                                    </div>
                                    <div class="mayhen_calendar_canchi_item">
                                        <span>Tiết Khí Hiện Hành</span>
                                        <strong id="calSolarTermName">{{ $term['current']['name'] }} ({{ $term['sun_longitude_deg'] }}°)</strong>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mayhen_calendar_bloc_footer">
                            <span id="calBlocFooterTerm">Tiết {{ $term['current']['name'] }} · Còn {{ $term['days_until_next'] }} ngày tới {{ $term['next']['name'] }}</span>
                            @if (! empty($hols))
                                <strong style="color: #85182A;">🎉 {{ collect($hols)->pluck('name')->implode(' · ') }}</strong>
                            @else
                                <span style="color: #57534E;">Chuẩn lịch Việt Nam · Múi giờ UTC+7</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Right: Luminous Astronomical Moonphase & Solar Dial (Sáng sang chuẩn đồng hồ thiên văn) -->
                <div class="mayhen_calendar_night_card mayhen_calendar_night_card--luminous">
                    <div class="mayhen_calendar_moon_row">
                        <div class="mayhen_calendar_moon_bezel">
                            <span class="mayhen_calendar_moon_ring" aria-hidden="true"></span>
                            <canvas id="calMoonCanvas" class="mayhen_calendar_moon_canvas" width="272" height="272" aria-label="Mô hình pha Mặt Trăng thiên văn"></canvas>
                        </div>
                        <div class="mayhen_calendar_moon_copy">
                            <div class="mayhen_calendar_night_kicker">✦ PHA MẶT TRĂNG THIÊN VĂN</div>
                            <h2 class="mayhen_calendar_moon_name" id="calMoonName">{{ $moon['phase_name'] }}</h2>
                            <p class="mayhen_calendar_night_meta" id="calMoonMeta">
                                Chiếu sáng {{ $moon['illumination_pct'] }}% · Tuổi Trăng {{ $moon['age_days'] }} ngày · {{ $moon['trend_label'] }}
                            </p>
                            <p class="mayhen_calendar_night_next" id="calMoonNext">
                                Trăng tròn kế tiếp: {{ $moon['next_full_moon_vn'] }} · Trăng non: {{ $moon['next_new_moon_vn'] }}
                            </p>
                        </div>
                    </div>

                    <div class="mayhen_calendar_sun_section">
                        <div class="mayhen_calendar_sun_head">
                            <span class="mayhen_calendar_night_kicker">MẶT TRỜI MỌC &amp; LẶN THEO THÀNH PHỐ</span>
                            <select id="calCitySelect" class="mayhen_calendar_city_select" aria-label="Chọn thành phố Việt Nam">
                                @foreach ($cities as $cKey => $cMeta)
                                    <option value="{{ $cKey }}" @selected($sun['city_key'] === $cKey)>{{ $cMeta['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mayhen_calendar_sun_bar">
                            <div class="mayhen_calendar_sun_cell">
                                <span>Mặt Trời mọc</span>
                                <strong id="calSunRise">{{ $sun['sunrise'] }}</strong>
                            </div>
                            <div class="mayhen_calendar_sun_cell">
                                <span>Chính Ngọ</span>
                                <strong id="calSunNoon">{{ $sun['solar_noon'] }}</strong>
                            </div>
                            <div class="mayhen_calendar_sun_cell">
                                <span>Mặt Trời lặn</span>
                                <strong id="calSunSet">{{ $sun['sunset'] }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="mayhen_calendar_container">
        <!-- 2. Lịch Tháng Tương Tác & Đồng Hồ 12 Thời Thần -->
        <section class="mayhen_calendar_section">
            <div class="mayhen_calendar_two_col">
                <div class="mayhen_calendar_card">
                    <div class="mayhen_calendar_month_head">
                        <h2 id="calMonthLabel" style="margin: 0;">{{ $monthGrid['label'] }}</h2>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <button type="button" id="calPrevMonthBtn" class="mayhen_calendar_btn_outline">‹ Tháng trước</button>
                            <button type="button" id="calNextMonthBtn" class="mayhen_calendar_btn_outline">Tháng sau ›</button>
                            <a href="{{ route('calendar.year', ['year' => $d['solar']['year']]) }}" class="mayhen_calendar_btn_outline">Xem cả năm</a>
                        </div>
                    </div>

                    <div class="mayhen_calendar_month_grid_head">
                        <div>T2</div><div>T3</div><div>T4</div><div>T5</div><div>T6</div><div style="color:#85182A;">T7</div><div style="color:#85182A;">CN</div>
                    </div>
                    <div class="mayhen_calendar_month_grid" id="calMonthGrid">
                        @foreach ($monthGrid['cells'] as $cell)
                            @if ($cell === null)
                                <div class="mayhen_calendar_cell is-empty"></div>
                            @else
                                <button type="button"
                                        class="mayhen_calendar_cell {{ $cell['is_weekend'] ? 'is-weekend' : '' }} {{ $cell['iso'] === $todayIso ? 'is-today' : '' }} {{ $cell['iso'] === $d['solar']['iso'] ? 'is-selected' : '' }}"
                                        data-iso="{{ $cell['iso'] }}">
                                    @if ($cell['is_hoang_dao'])
                                        <span class="mayhen_calendar_cell_dot" title="Ngày Hoàng Đạo"></span>
                                    @endif
                                    <span class="mayhen_calendar_cell_solar">{{ $cell['solar_day'] }}</span>
                                    <span class="mayhen_calendar_cell_lunar">{{ $cell['lunar_short'] }}</span>
                                    @if (! empty($cell['holiday_name']))
                                        <span class="mayhen_calendar_cell_hol">{{ $cell['holiday_name'] }}</span>
                                    @endif
                                </button>
                            @endif
                        @endforeach
                    </div>
                    <div style="margin-top: 12px; font-size: 12px; color: #57534E; display: flex; gap: 16px; flex-wrap: wrap;">
                        <span><strong style="color:#CFA860;">●</strong> Ngày Hoàng Đạo (Ngọc Hạp Thông Thư)</span>
                        <span>Chạm vào bất kỳ ngày nào để lật tờ lịch 3D</span>
                    </div>
                </div>

                <!-- Đồng Hồ 12 Thời Thần & Giờ Hoàng Đạo -->
                <div class="mayhen_calendar_card">
                    <div class="mayhen_calendar_eyebrow">ĐỒNG HỒ 12 THỜI THẦN</div>
                    <h2>Giờ Hoàng Đạo &amp; Hắc Đạo</h2>
                    <div class="mayhen_calendar_clock_wrap">
                        <div id="calClockWrap"></div>
                        <div class="mayhen_calendar_hours_pills" id="calHoursPills">
                            @foreach ($alm['hours'] as $h)
                                <div class="mayhen_calendar_hour_pill {{ $h['is_hoang_dao'] ? 'is-hoang-dao' : '' }}">
                                    <strong>{{ $h['branch'] }}</strong> ({{ $h['range'] }})<br>
                                    <span style="font-size: 10px; color: #57534E;">{{ $h['god_name'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- 3. Lịch Vạn Niên Dân Gian (12 Trực, 28 Tú, Lục Diệu, Hướng Xuất Hành & Giải Thích — Open Editorial) -->
        <section class="mayhen_calendar_section mayhen_calendar_section--hairline">
            <div class="mayhen_calendar_section_head">
                <div>
                    <div class="mayhen_calendar_eyebrow">THÔNG TIN LỊCH VẠN NIÊN TRUYỀN THỐNG (CÓ NGUỒN MINH BẠCH)</div>
                    <h2 class="mayhen_calendar_section_title">Thập Nhị Kiến Trừ, Nhị Thập Bát Tú &amp; Xuất Hành</h2>
                </div>
            </div>

            <div class="mayhen_calendar_almanac_grid">
                <div class="mayhen_calendar_almanac_box">
                    <span>Thập Nhị Kiến Trừ</span>
                    <strong id="calAlmTruc">Trực {{ $alm['truc']['name'] }}</strong>
                    <p id="calAlmTrucDesc">{{ $alm['truc']['desc'] }}</p>
                </div>
                <div class="mayhen_calendar_almanac_box">
                    <span>Nhị Thập Bát Tú</span>
                    <strong id="calAlmMansion">Tú {{ $alm['mansion']['name'] }} ({{ $alm['mansion']['element'] }})</strong>
                    <p id="calAlmMansionDesc">{{ $alm['mansion']['nature'] }}</p>
                </div>
                <div class="mayhen_calendar_almanac_box">
                    <span>Lục Diệu Dân Gian</span>
                    <strong id="calAlmLucDieu">{{ $alm['luc_dieu']['name'] }}</strong>
                    <p id="calAlmLucDieuDesc">{{ $alm['luc_dieu']['desc'] }}</p>
                </div>
                <div class="mayhen_calendar_almanac_box">
                    <span>Xuất Hành &amp; Tuổi Xung</span>
                    <strong id="calAlmDirections" style="font-size: 15px;">Hỷ Thần: {{ $alm['directions']['hy_than'] }} · Tài Thần: {{ $alm['directions']['tai_than'] }}</strong>
                    <p id="calAlmClash">Tuổi xung theo Chi ngày: {{ $alm['clash_branch'] }}</p>
                </div>
            </div>

            <div class="mayhen_calendar_result_box">
                <div style="font-weight: 700; color: #1E4D3B; margin-bottom: 4px;">Tóm tắt ngày từ Engine Lịch Pháp Mây Hẹn</div>
                <div id="calExplainSummary">{{ $dailyExplain['summary'] ?? '' }}</div>
                <div id="calExplainTraditional" style="font-size: 13.5px; color: #57534E; margin-top: 6px;">{{ $dailyExplain['traditional_note'] ?? '' }}</div>
            </div>
        </section>

        <!-- 4. Bộ Công Cụ 4-trong-1: Đổi Ngày, Tìm Ngày Cưới/Khai Trương, Tính Ngày Giỗ, Hỏi AI -->
        <section class="mayhen_calendar_section mayhen_calendar_section--hairline" id="calToolsSection">
            <div class="mayhen_calendar_section_head">
                <div>
                    <div class="mayhen_calendar_eyebrow">TIỆN ÍCH VẠN NIÊN LỊCH MIỄN PHÍ</div>
                    <h2 class="mayhen_calendar_section_title">Công Cụ Tra Cứu &amp; Lập Kế Hoạch Gia Đình</h2>
                </div>
            </div>

            <div class="mayhen_calendar_card">
                <div class="mayhen_calendar_tabs" role="tablist">
                    <button type="button" class="mayhen_calendar_tab_btn {{ $activeToolTab === 'converter' ? 'is-active' : '' }}" data-cal-tab="converter">Đổi Ngày Âm ↔ Dương</button>
                    <button type="button" class="mayhen_calendar_tab_btn" data-cal-tab="finder">Tìm Ngày Cưới / Khai Trương</button>
                    <button type="button" class="mayhen_calendar_tab_btn {{ $activeToolTab === 'anniversary' ? 'is-active' : '' }}" data-cal-tab="anniversary">Tính Ngày Giỗ Âm Lịch</button>
                    <button type="button" class="mayhen_calendar_tab_btn" data-cal-tab="ai">Hỏi Trợ Lý Vạn Niên Lịch</button>
                </div>

                <!-- Tab 1: Converter -->
                <div class="mayhen_calendar_tab_panel {{ $activeToolTab === 'converter' ? 'is-active' : '' }}" data-cal-panel="converter">
                    <form id="calConvertForm">
                        <div class="mayhen_calendar_form_row">
                            <div class="mayhen_calendar_field">
                                <label>Chiều chuyển đổi</label>
                                <select name="direction" class="mayhen_calendar_select">
                                    <option value="solar_to_lunar">Dương lịch → Âm lịch</option>
                                    <option value="lunar_to_solar">Âm lịch → Dương lịch</option>
                                </select>
                            </div>
                            <div class="mayhen_calendar_field" style="max-width: 100px;">
                                <label>Ngày</label>
                                <input type="number" name="day" min="1" max="31" value="{{ $d['solar']['day'] }}" class="mayhen_calendar_input" required>
                            </div>
                            <div class="mayhen_calendar_field" style="max-width: 100px;">
                                <label>Tháng</label>
                                <input type="number" name="month" min="1" max="12" value="{{ $d['solar']['month'] }}" class="mayhen_calendar_input" required>
                            </div>
                            <div class="mayhen_calendar_field" style="max-width: 120px;">
                                <label>Năm (1900–2100)</label>
                                <input type="number" name="year" min="1900" max="2100" value="{{ $d['solar']['year'] }}" class="mayhen_calendar_input" required>
                            </div>
                            <div class="mayhen_calendar_field">
                                <label>Tháng nhuận (khi đổi Âm→Dương)</label>
                                <select name="is_leap_month" class="mayhen_calendar_select">
                                    <option value="0">Tháng thường</option>
                                    <option value="1">Tháng nhuận</option>
                                </select>
                            </div>
                            <div class="mayhen_calendar_field">
                                <label>Chế độ lịch</label>
                                <select name="mode" class="mayhen_calendar_select">
                                    <option value="vn_modern_utc7">Lịch VN hiện hành (UTC+7)</option>
                                    <option value="vn_historical">Lịch VN lịch sử (1960–1975)</option>
                                </select>
                            </div>
                            <button type="submit" class="mayhen_calendar_btn_primary">Quy Đổi Ngay</button>
                        </div>
                    </form>
                    <div id="calConvertResult" class="mayhen_calendar_result_box" style="display: none;"></div>
                </div>

                <!-- Tab 2: Activity Date Finder -->
                <div class="mayhen_calendar_tab_panel" data-cal-panel="finder">
                    <form id="calFindDatesForm">
                        <div class="mayhen_calendar_form_row">
                            <div class="mayhen_calendar_field">
                                <label>Mục đích xem ngày</label>
                                <select name="activity" class="mayhen_calendar_select">
                                    @foreach ($activities as $aKey => $aMeta)
                                        <option value="{{ $aKey }}">{{ $aMeta['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mayhen_calendar_field">
                                <label>Từ ngày</label>
                                <input type="date" name="from_date" value="{{ $todayIso }}" class="mayhen_calendar_input" required>
                            </div>
                            <div class="mayhen_calendar_field">
                                <label>Đến ngày (tối đa 3 tháng)</label>
                                <input type="date" name="to_date" value="{{ \Carbon\Carbon::parse($todayIso)->addDays(45)->format('Y-m-d') }}" class="mayhen_calendar_input" required>
                            </div>
                            <div class="mayhen_calendar_field">
                                <label>Ưu tiên thực tế</label>
                                <select name="weekends_only" class="mayhen_calendar_select">
                                    <option value="0">Tất cả các ngày trong tuần</option>
                                    <option value="1">Chỉ Thứ 7 &amp; Chủ Nhật (Cuối tuần)</option>
                                </select>
                            </div>
                            <button type="submit" class="mayhen_calendar_btn_primary">Tìm Ngày Phù Hợp</button>
                        </div>
                    </form>
                    <div id="calFindDatesResult" class="mayhen_calendar_result_box" style="display: none;"></div>
                </div>

                <!-- Tab 3: Lunar Anniversary / Ngày Giỗ -->
                <div class="mayhen_calendar_tab_panel {{ $activeToolTab === 'anniversary' ? 'is-active' : '' }}" data-cal-panel="anniversary">
                    <form id="calAnniversaryForm">
                        <div class="mayhen_calendar_form_row">
                            <div class="mayhen_calendar_field" style="max-width: 110px;">
                                <label>Ngày Âm lịch</label>
                                <input type="number" name="lunar_day" min="1" max="30" value="15" class="mayhen_calendar_input" required>
                            </div>
                            <div class="mayhen_calendar_field" style="max-width: 110px;">
                                <label>Tháng Âm lịch</label>
                                <input type="number" name="lunar_month" min="1" max="12" value="7" class="mayhen_calendar_input" required>
                            </div>
                            <div class="mayhen_calendar_field">
                                <label>Nếu gặp tháng thiếu (29 ngày)</label>
                                <select name="short_month_rule" class="mayhen_calendar_select">
                                    <option value="last_day_of_month">Chuyển về ngày cuối tháng (29 Âm)</option>
                                    <option value="skip">Bỏ qua năm tháng thiếu</option>
                                </select>
                            </div>
                            <div class="mayhen_calendar_field">
                                <label>Nếu gặp năm tháng nhuận</label>
                                <select name="leap_month_rule" class="mayhen_calendar_select">
                                    <option value="regular_only">Chỉ tính tháng thường</option>
                                    <option value="leap_if_exists">Tính vào tháng nhuận nếu có</option>
                                    <option value="both">Hiển thị cả 2 tháng</option>
                                </select>
                            </div>
                            <button type="submit" class="mayhen_calendar_btn_primary">Tính 6 Năm Tới</button>
                        </div>
                    </form>
                    <div id="calAnniversaryResult" class="mayhen_calendar_result_box" style="display: none;"></div>
                </div>

                <!-- Tab 4: Grounded AI Q&A -->
                <div class="mayhen_calendar_tab_panel" data-cal-panel="ai">
                    <form id="calAiForm">
                        <div class="mayhen_calendar_form_row">
                            <div class="mayhen_calendar_field">
                                <label>Đặt câu hỏi về ngày đang xem (AI căn cứ 100% dữ liệu Engine)</label>
                                <input type="text" name="question" maxlength="360" class="mayhen_calendar_input" placeholder="Ví dụ: Ngày này có phù hợp tổ chức ăn hỏi không và nên chọn khung giờ nào?" required>
                            </div>
                            <button type="submit" class="mayhen_calendar_btn_primary">Hỏi Trợ Lý</button>
                        </div>
                    </form>
                    <div id="calAiResult" class="mayhen_calendar_result_box" style="display: none;"></div>
                </div>
            </div>
        </section>

        <!-- 5. Đếm Ngược Ngày Lễ Sắp Tới (Open Editorial Hairline) -->
        <section class="mayhen_calendar_section mayhen_calendar_section--hairline">
            <div class="mayhen_calendar_section_head">
                <div>
                    <div class="mayhen_calendar_eyebrow">ĐẾM NGƯỢC SỰ KIỆN TRUYỀN THỐNG</div>
                    <h2 class="mayhen_calendar_section_title">Ngày lễ Âm lịch sắp tới</h2>
                </div>
            </div>
            <div class="mayhen_calendar_countdown_grid">
                @foreach ($countdowns as $cd)
                    <div class="mayhen_calendar_countdown_card">
                        <div style="font-size: 12px; color: #57534E; margin-bottom: 4px;">{{ $cd['target_lunar'] }}</div>
                        <div class="mayhen_calendar_countdown_days">{{ $cd['days_remaining'] }}</div>
                        <div style="font-size: 12px; color: #85182A; font-weight: 600; margin-bottom: 6px;">ngày lịch nữa</div>
                        <strong style="font-size: 14px; display: block;">{{ $cd['name'] }}</strong>
                        <span style="font-size: 12px; color: #57534E;">Dương lịch: {{ $cd['target_solar'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 6. Vòng 24 Tiết Khí Trong Năm (Open Editorial Hairline) -->
        <section class="mayhen_calendar_section mayhen_calendar_section--hairline" id="calSolarTermsSection">
            <div class="mayhen_calendar_section_head">
                <div>
                    <div class="mayhen_calendar_eyebrow">THIÊN VĂN HỌC · 24 TIẾT KHÍ NĂM {{ $d['solar']['year'] }}</div>
                    <h2 class="mayhen_calendar_section_title">Thời điểm giao 24 Tiết Khí chính xác theo giờ Việt Nam (UTC+7)</h2>
                    <p class="mayhen_calendar_section_lead">
                        24 tiết khí chia vòng hoàng đạo 360° thành 24 mốc cách nhau đúng 15°. Thời điểm giao tiết thay đổi từng năm theo chuyển động quỹ đạo Trái Đất (không cố định 00:00 hay ngày cố định).
                    </p>
                </div>
            </div>
            <div class="mayhen_calendar_terms_grid">
                @foreach ($yearTerms as $yt)
                    <div class="mayhen_calendar_term_item {{ $yt['index'] === $term['current']['index'] ? 'is-current' : '' }}">
                        <div style="font-size: 10.5px; color: #85182A; font-weight: 700;">{{ $yt['season'] }} · {{ $yt['deg'] }}°</div>
                        <strong style="display: block; font-size: 13.5px; margin: 2px 0;">{{ $yt['name'] }}</strong>
                        <span style="color: #57534E;">{{ $yt['datetime_vn'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- 7. Cầu Nối Hệ Sinh Thái Mây Hẹn (Editorial CTA Band) -->
        <section class="mayhen_calendar_section mayhen_calendar_section--hairline">
            <div class="mayhen_calendar_cta_band">
                <div>
                    <div class="mayhen_calendar_eyebrow">MÂY HẸN – TỪ NHÂN DUYÊN ĐẾN TRĂM NĂM</div>
                    <h2 class="mayhen_calendar_section_title" style="margin-bottom: 6px;">Đã chọn được ngày lành cho cưới hỏi hoặc sự kiện gia đình?</h2>
                    <p class="mayhen_calendar_section_lead" style="margin-top: 0;">
                        Lưu ngay vào Lịch Gia Đình âm lịch, đối chiếu ngày cưới hợp tuổi hoặc khởi tạo Thiệp Cưới Online miễn phí tại Mây Hẹn.
                    </p>
                </div>
                <div class="mayhen_calendar_cta_actions">
                    <a href="{{ route('calendar.my_events') }}" class="mayhen_calendar_btn_primary">Mở Lịch Gia Đình</a>
                    <a href="{{ route('wedding.dates.index') }}" class="mayhen_calendar_btn_outline">Xem Ngày Cưới Hợp Tuổi</a>
                    <a href="{{ route('templates.index') }}" class="mayhen_calendar_btn_outline">Tạo Thiệp Cưới Online</a>
                </div>
            </div>
        </section>

        <!-- 8. Cẩm Nang & Kiến Thức Lịch Vạn Niên Chuẩn Thiên Văn Việt Nam (Editorial Landing Page SEO) -->
        <section class="mayhen_calendar_section mayhen_calendar_section--hairline" aria-labelledby="calSeoGuideTitle">
            <div class="mayhen_calendar_section_head">
                <div>
                    <div class="mayhen_calendar_eyebrow">CẨM NANG LỊCH PHÁP &amp; THIÊN VĂN HỌC VIỆT NAM</div>
                    <h2 class="mayhen_calendar_section_title" id="calSeoGuideTitle">Hướng Dẫn Xem Lịch Âm Hôm Nay &amp; Lịch Vạn Niên {{ $d['solar']['year'] }} Chuẩn Xác</h2>
                    <p class="mayhen_calendar_section_lead">
                        Hiểu đúng cấu trúc Lịch Âm Dương Việt Nam (múi giờ UTC+7), cách đọc nhanh Ngày Hoàng Đạo – Hắc Đạo, 12 Giờ Hoàng Đạo, Thập Nhị Kiến Trừ và 24 Tiết Khí để chủ động lên kế hoạch cưới hỏi, khai trương, xuất hành và lễ giỗ gia đình.
                    </p>
                </div>
            </div>

            <!-- 8A. Giải mã ngày hôm nay + Sân khấu SVG Kinh Tuyến 105°Đ vs 120°Đ (60fps, không đóng card) -->
            <div class="mayhen_calendar_editorial_split">
                <article class="mayhen_calendar_editorial_story">
                    <div class="mayhen_calendar_chapter_kicker">01 · GIẢI MÃ TỜ LỊCH HÔM NAY</div>
                    <h3>Hôm nay âm lịch là ngày mấy? Cách đọc nhanh lịch vạn niên</h3>
                    <p>
                        Theo chuẩn Lịch Việt Nam UTC+7, ngày Dương lịch <strong>{{ $d['solar']['label'] }}</strong> ({{ $d['solar']['weekday_name'] }}) tương ứng với ngày <strong>{{ str_pad((string) $d['lunar']['day'], 2, '0', STR_PAD_LEFT) }}/{{ str_pad((string) $d['lunar']['month'], 2, '0', STR_PAD_LEFT) }}{{ $d['lunar']['is_leap_month'] ? ' (Nhuận)' : '' }} Âm lịch</strong>, năm <strong>{{ $d['can_chi']['year']['label'] }}</strong>, tháng <strong>{{ $d['can_chi']['month']['label'] }}</strong>, ngày <strong>{{ $d['can_chi']['day']['label'] }}</strong> (Nạp Âm <strong>{{ $d['can_chi']['day']['nap_am']['name'] }}</strong>). Ngày đang xem thuộc <strong>{{ $alm['day_quality']['label'] }} ({{ $alm['day_quality']['god_name'] }})</strong>, Trực <strong>{{ $alm['truc']['name'] }}</strong>, sao <strong>{{ $alm['mansion']['name'] }}</strong> và đang nằm trong tiết khí <strong>{{ $term['current']['name'] }}</strong>.
                    </p>

                    <div class="mayhen_calendar_pillar_list">
                        <div class="mayhen_calendar_pillar_item">
                            <span class="mayhen_calendar_pillar_num">01</span>
                            <div>
                                <strong>Can Chi &amp; Nạp Âm Ngũ Hành</strong>
                                <p>Tổ hợp 10 Thiên Can và 12 Địa Chi theo chu kỳ Lục Thập Hoa Giáp (60 ngày) giúp đối chiếu ngũ hành và tuổi xung khắc.</p>
                            </div>
                        </div>
                        <div class="mayhen_calendar_pillar_item">
                            <span class="mayhen_calendar_pillar_num">02</span>
                            <div>
                                <strong>Thập Nhị Kiến Trừ (12 Trực)</strong>
                                <p>Gồm Kiến, Trừ, Mãn, Bình, Định, Chấp, Phá, Nguy, Thành, Thu, Khai, Bế — cơ sở quan trọng khi chọn ngày động thổ, khai trương, cưới hỏi.</p>
                            </div>
                        </div>
                        <div class="mayhen_calendar_pillar_item">
                            <span class="mayhen_calendar_pillar_num">03</span>
                            <div>
                                <strong>Nhị Thập Bát Tú (28 Sao) &amp; Hướng Xuất Hành</strong>
                                <p>Chu kỳ 28 chòm sao cổ truyền kết hợp cùng Lục Diệu và hướng Hỷ Thần – Tài Thần để chọn khung giờ khởi hành thuận lợi.</p>
                            </div>
                        </div>
                    </div>
                </article>

                <article class="mayhen_calendar_editorial_astro">
                    <div class="mayhen_calendar_chapter_kicker">02 · CHUẨN THIÊN VĂN UTC+7</div>
                    <h3>Vì sao Lịch Âm Việt Nam (UTC+7) khác Lịch Trung Quốc (UTC+8)?</h3>

                    {{-- Đồ họa SVG trực quan kinh tuyến 105°Đ Hà Nội vs 120°Đ Bắc Kinh (Pure SVG + CSS 60fps) --}}
                    <div class="mayhen_calendar_meridian_stage" aria-hidden="true">
                        <svg class="mayhen_calendar_meridian_svg" viewBox="0 0 420 148" fill="none">
                            <ellipse cx="210" cy="82" rx="176" ry="48" stroke="rgba(184, 139, 66, 0.28)" stroke-width="1"/>
                            <ellipse cx="210" cy="82" rx="116" ry="48" stroke="rgba(184, 139, 66, 0.22)" stroke-width="1" stroke-dasharray="3 4"/>
                            <line x1="24" y1="82" x2="396" y2="82" stroke="rgba(184, 139, 66, 0.34)" stroke-width="1"/>

                            {{-- Đường kinh tuyến 105°Đ (Việt Nam UTC+7) & 120°Đ (Trung Quốc UTC+8) --}}
                            <line x1="146" y1="22" x2="146" y2="128" stroke="#85182A" stroke-width="1.4" stroke-dasharray="4 4"/>
                            <line x1="274" y1="22" x2="274" y2="128" stroke="#B88B42" stroke-width="1.2" stroke-dasharray="4 4"/>

                            {{-- Cung chuyển động điểm Sóc (Trăng Non) qua ranh giới 23:00–00:59 --}}
                            <path id="mhCalMeridianArc" d="M 56 82 Q 210 18 364 82" stroke="rgba(133, 24, 42, 0.42)" stroke-width="1.3" stroke-dasharray="4 6" class="mayhen_calendar_arc_flow"/>
                            <circle r="6" fill="rgba(133, 24, 42, 0.16)">
                                <animateMotion dur="8s" repeatCount="indefinite"><mpath href="#mhCalMeridianArc"/></animateMotion>
                            </circle>
                            <circle r="3.4" fill="#85182A">
                                <animateMotion dur="8s" repeatCount="indefinite"><mpath href="#mhCalMeridianArc"/></animateMotion>
                            </circle>

                            {{-- Điểm nút 2 kinh tuyến --}}
                            <circle cx="146" cy="59" r="4.5" fill="#FAF6EE" stroke="#85182A" stroke-width="1.8"/>
                            <circle cx="274" cy="59" r="4.5" fill="#FAF6EE" stroke="#B88B42" stroke-width="1.8"/>

                            <text x="146" y="16" text-anchor="middle" fill="#85182A" font-size="10" font-weight="700">HÀ NỘI · 105°Đ (UTC+7)</text>
                            <text x="146" y="142" text-anchor="middle" fill="#85182A" font-size="9.5" font-weight="600">23:30 Hôm nay</text>

                            <text x="274" y="16" text-anchor="middle" fill="#8C6A3E" font-size="10" font-weight="700">BẮC KINH · 120°Đ (UTC+8)</text>
                            <text x="274" y="142" text-anchor="middle" fill="#6B6156" font-size="9.5" font-weight="600">00:30 Ngày mai</text>
                        </svg>
                    </div>

                    <p>
                        Lịch Âm Việt Nam là <strong>Lịch Âm – Dương (Lunisolar)</strong> định ngày Mùng 1 theo thời điểm <strong>Sóc</strong> (Trăng Non) và định tháng nhuận theo <strong>Trung Khí</strong>. Vì Việt Nam dùng kinh tuyến <strong>105° Đông (UTC+7)</strong> còn Trung Quốc dùng <strong>120° Đông (UTC+8)</strong>, khi điểm Sóc rơi vào khung 23:00–23:59 giờ Việt Nam thì hai nước sẽ lệch nhau 1 ngày hoặc khác tháng nhuận. Toàn bộ lịch 1900–2100 tại Mây Hẹn tính trực tiếp bằng thuật toán thiên văn <strong>Jean Meeus / Hồ Ngọc Đức</strong> đúng múi giờ Việt Nam.
                    </p>
                </article>
            </div>

            <!-- 8B. 3 Cột Mở Hoàng Đạo · Hắc Đạo · 12 Thời Thần (Thay thế bảng kẻ ô khô khan) -->
            <div class="mayhen_calendar_tri_strip" role="region" aria-label="Phân loại 6 Ngày Hoàng Đạo, 6 Ngày Hắc Đạo và 12 Giờ Hoàng Đạo">
                <div class="mayhen_calendar_tri_col mayhen_calendar_tri_col--jade">
                    <div class="mayhen_calendar_tri_kicker">01 · CÁT KHÍ HÒA HỢP</div>
                    <h3>6 Ngày Hoàng Đạo</h3>
                    <div class="mayhen_calendar_tri_tags">
                        <span>Thanh Long</span><span>Minh Đường</span><span>Kim Quỹ</span><span>Bảo Quang</span><span>Ngọc Đường</span><span>Tư Mệnh</span>
                    </div>
                    <p>Biểu trưng cho cát khí thuận hòa theo Ngọc Hạp Thông Thư, thường được ưu tiên khi tổ chức <strong>cưới hỏi, ăn hỏi, khai trương, ký kết, nhập trạch, xuất hành</strong>.</p>
                </div>

                <div class="mayhen_calendar_tri_col mayhen_calendar_tri_col--muted">
                    <div class="mayhen_calendar_tri_kicker">02 · CẦN THẬN TRỌNG</div>
                    <h3>6 Ngày Hắc Đạo</h3>
                    <div class="mayhen_calendar_tri_tags">
                        <span>Thiên Hình</span><span>Chu Tước</span><span>Bạch Hổ</span><span>Thiên Lao</span><span>Nguyên Vũ</span><span>Câu Trận</span>
                    </div>
                    <p>Theo tập quán truyền thống nên cân nhắc khi khởi sự đại sự; nếu lịch thực tế bắt buộc, có thể chọn đúng <strong>Giờ Hoàng Đạo</strong> trong ngày để hài hòa.</p>
                </div>

                <div class="mayhen_calendar_tri_col mayhen_calendar_tri_col--crimson">
                    <div class="mayhen_calendar_tri_kicker">03 · 12 THỜI THẦN TRONG NGÀY</div>
                    <h3>12 Giờ Hoàng Đạo</h3>
                    <div class="mayhen_calendar_tri_tags">
                        <span>Tý 23–01h</span><span>Sửu 01–03h</span><span>Dần 03–05h</span><span>Mão 05–07h</span><span>Thìn 07–09h</span><span>Tỵ 09–11h</span><span>Ngọ 11–13h</span><span>Mùi 13–15h</span><span>Thân 15–17h</span><span>Dậu 17–19h</span><span>Tuất 19–21h</span><span>Hợi 21–23h</span>
                    </div>
                    <p>Mỗi ngày có đúng <strong>6 khung giờ Hoàng Đạo</strong> (tô vàng trên Đồng Hồ 12 Thời Thần phía trên) để chọn giờ rước dâu, cúng lễ hoặc khởi hành.</p>
                </div>
            </div>

            <!-- 8C. Mạng Lưới Tra Cứu Nhanh Kiểu Tạp Chí (Editorial Silo Directory) -->
            <div class="mayhen_calendar_directory">
                <div class="mayhen_calendar_directory_col">
                    <div class="mayhen_calendar_chapter_kicker">TRA CỨU LỊCH ÂM THEO NĂM</div>
                    <div class="mayhen_calendar_year_index">
                        @foreach (range($d['solar']['year'] - 1, $d['solar']['year'] + 4) as $yr)
                            <a href="{{ route('calendar.year', ['year' => $yr]) }}" class="mayhen_calendar_year_link {{ $yr === $d['solar']['year'] ? 'is-current' : '' }}">
                                <span class="mayhen_calendar_year_num">{{ $yr }}</span>
                                <span class="mayhen_calendar_year_sub">Lịch Vạn Niên ↗</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="mayhen_calendar_directory_col">
                    <div class="mayhen_calendar_chapter_kicker">HỆ SINH THÁI CÔNG CỤ LIÊN QUAN</div>
                    <div class="mayhen_calendar_tool_index">
                        <a href="{{ route('calendar.converter') }}" class="mayhen_calendar_tool_link"><span>Đổi Ngày Âm Dương 1900–2100</span><span aria-hidden="true">→</span></a>
                        <a href="{{ route('calendar.solar_terms') }}" class="mayhen_calendar_tool_link"><span>Bảng 24 Tiết Khí Giờ UTC+7</span><span aria-hidden="true">→</span></a>
                        <a href="{{ route('calendar.anniversary') }}" class="mayhen_calendar_tool_link"><span>Tính Ngày Giỗ Âm Lịch 6 Năm</span><span aria-hidden="true">→</span></a>
                        <a href="{{ route('wedding.dates.index') }}" class="mayhen_calendar_tool_link"><span>Xem Ngày Cưới Tốt Hợp Tuổi</span><span aria-hidden="true">→</span></a>
                        <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_calendar_tool_link"><span>Xem Tuổi Vợ Chồng 6 Lớp</span><span aria-hidden="true">→</span></a>
                        <a href="{{ route('bazi.index') }}" class="mayhen_calendar_tool_link"><span>Tra Cứu Bát Tự Tứ Trụ</span><span aria-hidden="true">→</span></a>
                        <a href="{{ route('tuvi.index') }}" class="mayhen_calendar_tool_link"><span>Lập Lá Số Tử Vi Trọn Đời</span><span aria-hidden="true">→</span></a>
                        <a href="{{ route('calendar.my_events') }}" class="mayhen_calendar_tool_link"><span>Lịch Gia Đình &amp; Xuất File ICS</span><span aria-hidden="true">→</span></a>
                    </div>
                </div>
            </div>
        </section>

        <!-- 9. Câu Hỏi Thường Gặp (Editorial 2 Cột Bất Đối Xứng + Số Thứ Tự Tạp Chí khớp 100% JSON-LD FAQPage) -->
        <section class="mayhen_calendar_section mayhen_calendar_section--hairline" aria-labelledby="calFaqTitle">
            <div class="mayhen_calendar_faq_layout">
                <div class="mayhen_calendar_faq_aside">
                    <div class="mayhen_calendar_eyebrow">GIẢI ĐÁP NHANH · CHUẨN THIÊN VĂN</div>
                    <h2 class="mayhen_calendar_section_title" id="calFaqTitle">Câu Hỏi Thường Gặp Về Lịch Âm &amp; Lịch Vạn Niên</h2>
                    <p class="mayhen_calendar_section_lead">
                        Tổng hợp những thắc mắc phổ biến nhất về cách tính lịch âm Việt Nam UTC+7, ngày Hoàng Đạo, tháng nhuận và 24 tiết khí.
                    </p>
                    <div class="mayhen_calendar_faq_metrics">
                        <div><strong>1900–2100</strong><span>Phạm vi lịch</span></div>
                        <div><strong>UTC+7</strong><span>Chuẩn Việt Nam</span></div>
                        <div><strong>24 Tiết</strong><span>Chính xác từng phút</span></div>
                    </div>
                    <a href="{{ route('calendar.converter') }}" class="mayhen_calendar_btn_outline" style="margin-top: 16px;">Mở Công Cụ Đổi Ngày →</a>
                </div>

                <div class="mayhen_calendar_faq_list">
                    @foreach ($calFaqs as $idx => $faq)
                        <details class="mayhen_calendar_faq_item" @if ($idx === 0) open @endif>
                            <summary class="mayhen_calendar_faq_q">
                                <span class="mayhen_calendar_faq_num">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="mayhen_calendar_faq_text">{{ $faq['q'] }}</span>
                            </summary>
                            <div class="mayhen_calendar_faq_a">{{ $faq['a'] }}</div>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</div>

<script type="application/json" id="mayhenCalendarConfig">{!! json_encode([
    'todayIso' => $todayIso,
    'initialBundle' => $dayBundle,
    'monthGrid' => $monthGrid,
    'endpoints' => [
        'apiDay' => route('calendar.api.day'),
        'apiMonth' => route('calendar.api.month'),
        'apiConvert' => route('calendar.api.convert'),
        'apiFindDates' => route('calendar.api.find_dates'),
        'apiAnniversary' => route('calendar.api.anniversary'),
        'apiAskAi' => route('calendar.api.ask_ai'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/calendar.js') }}"></script>
@endpush

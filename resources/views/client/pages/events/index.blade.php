@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandShortName();
    $eventTemplateTotal = count(app(\App\Services\EventInvitationService::class)->getTemplates());
@endphp

@section('title', 'Thiệp Sự Kiện & Lễ Hội Việt Nam: Tết, Trung Thu, Giáng Sinh, Đầy Tháng, Sinh Nhật, Tân Gia')
@section('meta_description', 'Khám phá ' . $eventTemplateTotal . ' mẫu thiệp mời & thiệp chúc mừng chuẩn văn hóa Việt trên ' . $brandName . ': Thiệp Chúc Tết Nguyên Đán, Trung Thu, Giáng Sinh, Đầy Tháng, Thôi Nôi, Sinh Nhật Trẻ Em & Người Lớn, Tân Gia, Tất Niên Công Ty, Tốt Nghiệp, 8/3, 20/10, 20/11. Phong bì 3D lót hoa văn sang trọng.')
@section('meta_keywords', 'thiệp chúc tết online, thiệp trung thu online, thiệp mời tiệc giáng sinh, thiệp mời đầy tháng thôi nôi, thiệp mời sinh nhật cho bé, thiệp mời tân gia, thiệp mời tất niên công ty, thiệp mời lễ tốt nghiệp, ' . mb_strtolower($brandName, 'UTF-8'))
@section('canonical', route('event_invitations.index'))

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/event-invitations.css') }}">
@endpush

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            '@id' => route('event_invitations.index') . '#breadcrumb',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'Trang chủ ' . $brandName,
                    'item' => route('home'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'Thiệp Sự Kiện, Lễ Hội & Chúc Mừng',
                    'item' => route('event_invitations.index'),
                ],
            ],
        ],
        [
            '@type' => 'CollectionPage',
            '@id' => route('event_invitations.index') . '#collection',
            'url' => route('event_invitations.index'),
            'name' => 'Thiệp Sự Kiện Gia Đình, Mùa Lễ Hội & Thiệp Chúc Mừng — ' . $brandName,
            'description' => 'Bộ sưu tập ' . $eventTemplateTotal . ' mẫu thiệp phong bì 3D lót hoa văn dành cho Tết Nguyên Đán, Trung Thu, Giáng Sinh, Đầy Tháng, Thôi Nôi, Sinh Nhật, Tân Gia, Tất Niên, Khai Trương, Tốt Nghiệp, 8/3, 20/10, 20/11.',
            'inLanguage' => 'vi-VN',
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
<div class="mayhen_event_hub_wrapper">
    <div class="mayhen_client_layout_container">

        {{-- 1. HERO HEADER 2 CỘT TỐI GIẢN ĐƠN SẮC + MẠNG KẾT NỐI ĐỘNG (TÁCH BIỆT RÕ VỚI THIỆP CƯỚI) --}}
        <header class="mayhen_event_hero mayhen_event_hero--split">
            <div class="mayhen_event_hero_grid">
                {{-- CỘT TRÁI: NỘI DUNG CHỮ & CHỈ SỐ TINH GỌN --}}
                <div class="mayhen_event_hero_content">
                    <div class="mayhen_event_hero_eyebrow">
                        <span class="mayhen_event_live_dot" aria-hidden="true"></span>
                        <span>{{ count($templates) }} Thiết Kế Phong Bì 3D • Tạo Thử Miễn Phí</span>
                    </div>

                    <h1 class="mayhen_event_hero_title">
                        Thiệp Sự Kiện Gia Đình, Mùa Lễ Hội &amp; Thiệp Chúc Mừng
                    </h1>

                    <p class="mayhen_event_hero_desc">
                        Nghệ thuật thiệp phong bì 3D lót hoa văn thủ công cho mọi dịp lễ và cột mốc Việt Nam: <strong>Tết Nguyên Đán, Trung Thu, Giáng Sinh, Đầy Tháng, Thôi Nôi, Sinh Nhật, Tân Gia, Tất Niên, Khai Trương, Tốt Nghiệp &amp; 8/3 - 20/10 - 20/11</strong>.
                    </p>

                    <div class="mayhen_event_hero_metrics" aria-label="Thông số nổi bật">
                        <div class="mayhen_event_hero_metric">
                            <strong>{{ count($templates) }}</strong>
                            <span>Mẫu 3D thủ công</span>
                        </div>
                        <div class="mayhen_event_hero_metric">
                            <strong>{{ count($categories) }} Dịp</strong>
                            <span>Chuẩn lễ hội Việt</span>
                        </div>
                        <div class="mayhen_event_hero_metric">
                            <strong>1 Chạm</strong>
                            <span>Gửi Zalo &amp; RSVP</span>
                        </div>
                    </div>

                    <div class="mayhen_event_wedding_notice">
                        <span class="mayhen_event_notice_icon" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="14" r="6"></circle><path d="M9 5l3-3 3 3-3 3-3-3z"></path></svg>
                        </span>
                        <span class="mayhen_event_notice_text">Đang tìm <strong>Thiệp Cưới Online</strong> Thành Hôn / Vu Quy?</span>
                        <a href="{{ route('templates.index') }}">Kho Thiệp Cưới {{ $brandName }} &rarr;</a>
                    </div>
                </div>

                {{-- CỘT PHẢI: SÂN KHẤU KẾT NỐI ĐỘNG ĐƠN SẮC (SVG BEZIER + XUNG TÍN HIỆU + PHONG BÌ 3D) --}}
                <div class="mayhen_event_hero_stage" aria-hidden="true">
                    <div class="mayhen_event_stage_grid_bg"></div>
                    <div class="mayhen_event_stage_orbit mayhen_event_stage_orbit--outer"></div>
                    <div class="mayhen_event_stage_orbit mayhen_event_stage_orbit--inner"></div>

                    {{-- Hệ thống đường kết nối Bézier + hạt xung tín hiệu chạy 2 chiều --}}
                    <svg class="mayhen_event_stage_svg" viewBox="0 0 520 340" preserveAspectRatio="xMidYMid meet">
                        <defs>
                            <path id="mhEvtLink1" d="M 260 162 C 205 162, 168 82, 92 66" />
                            <path id="mhEvtLink2" d="M 260 162 C 315 162, 352 82, 428 66" />
                            <path id="mhEvtLink3" d="M 260 162 C 195 162, 150 162, 74 162" />
                            <path id="mhEvtLink4" d="M 260 162 C 325 162, 370 162, 446 162" />
                            <path id="mhEvtLink5" d="M 260 162 C 205 162, 168 242, 96 258" />
                            <path id="mhEvtLink6" d="M 260 162 C 315 162, 352 242, 424 258" />
                        </defs>

                        {{-- Đường nền mảnh --}}
                        <g class="mayhen_event_svg_base_lines">
                            <use href="#mhEvtLink1" />
                            <use href="#mhEvtLink2" />
                            <use href="#mhEvtLink3" />
                            <use href="#mhEvtLink4" />
                            <use href="#mhEvtLink5" />
                            <use href="#mhEvtLink6" />
                        </g>

                        {{-- Đường đứt khúc chuyển động nhịp kết nối --}}
                        <g class="mayhen_event_svg_flow_lines">
                            <use href="#mhEvtLink1" class="is-flow-a" />
                            <use href="#mhEvtLink2" class="is-flow-b" />
                            <use href="#mhEvtLink3" class="is-flow-c" />
                            <use href="#mhEvtLink4" class="is-flow-a" />
                            <use href="#mhEvtLink5" class="is-flow-b" />
                            <use href="#mhEvtLink6" class="is-flow-c" />
                        </g>

                        {{-- Hạt tín hiệu truyền dọc đường kết nối --}}
                        <g class="mayhen_event_svg_pulses">
                            <circle r="3.2" class="mayhen_event_pulse_dot">
                                <animateMotion dur="3.4s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhEvtLink1" />
                                </animateMotion>
                            </circle>
                            <circle r="3.2" class="mayhen_event_pulse_dot">
                                <animateMotion dur="3.9s" begin="0.5s" repeatCount="indefinite" keyPoints="1;0" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhEvtLink2" />
                                </animateMotion>
                            </circle>
                            <circle r="2.8" class="mayhen_event_pulse_dot">
                                <animateMotion dur="3.1s" begin="1.1s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhEvtLink3" />
                                </animateMotion>
                            </circle>
                            <circle r="3.2" class="mayhen_event_pulse_dot">
                                <animateMotion dur="3.6s" begin="0.3s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhEvtLink4" />
                                </animateMotion>
                            </circle>
                            <circle r="2.8" class="mayhen_event_pulse_dot">
                                <animateMotion dur="4.2s" begin="0.9s" repeatCount="indefinite" keyPoints="1;0" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhEvtLink5" />
                                </animateMotion>
                            </circle>
                            <circle r="3.2" class="mayhen_event_pulse_dot">
                                <animateMotion dur="3.5s" begin="1.4s" repeatCount="indefinite" keyPoints="0;1" keyTimes="0;1" calcMode="linear">
                                    <mpath href="#mhEvtLink6" />
                                </animateMotion>
                            </circle>
                        </g>

                        {{-- Các điểm neo nhỏ tại đầu nút --}}
                        <g class="mayhen_event_svg_anchors">
                            <circle cx="92" cy="66" r="2.6" />
                            <circle cx="428" cy="66" r="2.6" />
                            <circle cx="74" cy="162" r="2.6" />
                            <circle cx="446" cy="162" r="2.6" />
                            <circle cx="96" cy="258" r="2.6" />
                            <circle cx="424" cy="258" r="2.6" />
                        </g>
                    </svg>

                    {{-- Trạm Trung Tâm: Phong Bì 3D Tối Giản + Sóng Radar Lan Tỏa --}}
                    <div class="mayhen_event_stage_hub">
                        <span class="mayhen_event_hub_ripple mayhen_event_hub_ripple--1"></span>
                        <span class="mayhen_event_hub_ripple mayhen_event_hub_ripple--2"></span>
                        <span class="mayhen_event_hub_ripple mayhen_event_hub_ripple--3"></span>

                        <div class="mayhen_event_hub_card">
                            <div class="mayhen_event_mini_env">
                                <div class="mayhen_event_mini_env_sheet">
                                    <span></span><span></span><span></span>
                                </div>
                                <div class="mayhen_event_mini_env_flap"></div>
                                <div class="mayhen_event_mini_env_body"></div>
                                <div class="mayhen_event_mini_env_seal">3D</div>
                            </div>
                            <span class="mayhen_event_hub_label">PHONG BÌ 3D</span>
                        </div>
                    </div>

                    {{-- 6 Nút Vệ Tinh Kết Nối Lơ Lửng --}}
                    <div class="mayhen_event_node mayhen_event_node--tl">
                        <span class="mayhen_event_node_dot"></span>
                        <span>Tết &amp; Lễ Hội</span>
                    </div>
                    <div class="mayhen_event_node mayhen_event_node--tr">
                        <span class="mayhen_event_node_dot"></span>
                        <span>Sinh Nhật • Thôi Nôi</span>
                    </div>
                    <div class="mayhen_event_node mayhen_event_node--ml">
                        <span class="mayhen_event_node_dot"></span>
                        <span>Tân Gia • Khai Trương</span>
                    </div>
                    <div class="mayhen_event_node mayhen_event_node--mr">
                        <span class="mayhen_event_node_dot"></span>
                        <span>RSVP Trực Tuyến</span>
                    </div>
                    <div class="mayhen_event_node mayhen_event_node--bl">
                        <span class="mayhen_event_node_dot"></span>
                        <span>Tất Niên • Tốt Nghiệp</span>
                    </div>
                    <div class="mayhen_event_node mayhen_event_node--br">
                        <span class="mayhen_event_node_dot"></span>
                        <span>Gửi Zalo • Mã QR</span>
                    </div>

                    {{-- Thanh trạng thái kết nối đáy sân khấu --}}
                    <div class="mayhen_event_stage_statusbar">
                        <span class="mayhen_event_status_live">
                            <i></i>
                            Kết nối thiệp 3D tức thì
                        </span>
                        <span class="mayhen_event_status_sep">•</span>
                        <span>Xem thử 0đ mọi mẫu</span>
                    </div>
                </div>
            </div>
        </header>

        {{-- 2. KHÁM PHÁ THEO 10 DỊP LỄ & SỰ KIỆN VIỆT NAM (EXPLORE BY CATEGORY) --}}
        <section aria-label="Khám phá theo danh mục dịp lễ Việt Nam">
            <div class="mayhen_event_explore_strip">
                @foreach($categories as $cat)
                    <a href="{{ route('event_invitations.category', $cat['slug']) }}" class="mayhen_event_explore_card {{ $selectedCategorySlug === $cat['slug'] ? 'is-active' : '' }}">
                        <div>
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                                <span style="font-size: 24px;" aria-hidden="true">{{ $cat['icon_symbol'] }}</span>
                                <span style="font-size: 10px; font-weight: 700; text-transform: uppercase; color: #8C6D3F;">{{ $cat['season_badge'] }}</span>
                            </div>
                            <h2 style="font-family: var(--mayhen-font-serif, 'Playfair Display', Georgia, serif); font-size: 16.5px; margin: 0 0 4px; color: #1F1D1A;">
                                {{ $cat['short_name'] }}
                            </h2>
                        </div>
                        <span style="font-size: 11.5px; color: #85182A; font-weight: 600;">Xem bộ sưu tập &rarr;</span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- 3. BỐ CỤC 2 CỘT CHUẨN PAPERLESS POST: BỘ LỌC BÊN TRÁI + LƯỚI THIỆP & PHONG BÌ 3D BÊN PHẢI --}}
        <div class="mayhen_event_catalog_layout">

            {{-- CỘT TRÁI: BỘ LỌC CHUYÊN SÂU --}}
            @php
                $hasActiveEventFilter = !empty($filters['q'])
                    || !empty($filters['mode'])
                    || !empty($filters['envelope_color'])
                    || !empty($filters['card_border'])
                    || !empty($selectedCategorySlug);
            @endphp
            <aside class="mayhen_event_filter_sidebar" aria-label="Bộ lọc mẫu thiệp sự kiện">
                <div class="mayhen_event_filter_top">
                    <span class="mayhen_event_filter_top_title">Bộ lọc mẫu</span>
                    @if($hasActiveEventFilter)
                        <a href="{{ route('event_invitations.index') }}" class="mayhen_event_filter_reset">Xóa lọc</a>
                    @endif
                </div>

                <div class="mayhen_event_filter_group mayhen_event_filter_group--search">
                    <form method="GET" action="{{ route('event_invitations.index') }}" class="mayhen_event_search_box">
                        <svg class="mayhen_event_search_icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input
                            type="search"
                            name="q"
                            value="{{ $filters['q'] ?? '' }}"
                            class="mayhen_event_search_input"
                            placeholder="Tìm Tết, Giáng sinh, Thôi nôi..."
                            aria-label="Tìm kiếm mẫu thiệp sự kiện"
                        >
                    </form>
                </div>

                <div class="mayhen_event_filter_group">
                    <h3 class="mayhen_event_filter_heading">Loại thiệp</h3>
                    <ul class="mayhen_event_filter_list">
                        <li>
                            <a href="{{ route('event_invitations.index') }}" class="mayhen_event_filter_link {{ empty($filters['mode']) && empty($selectedCategorySlug) ? 'is-active' : '' }}">
                                <span>Tất cả mẫu thiệp</span>
                                <span class="mayhen_event_filter_count">{{ $eventTemplateTotal }}</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('event_invitations.index', ['mode' => 'invitation']) }}" class="mayhen_event_filter_link {{ ($filters['mode'] ?? '') === 'invitation' ? 'is-active' : '' }}">
                                <span>Thiệp mời tiệc &amp; RSVP</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('event_invitations.index', ['mode' => 'greeting']) }}" class="mayhen_event_filter_link {{ ($filters['mode'] ?? '') === 'greeting' ? 'is-active' : '' }}">
                                <span>Thiệp chúc mừng &amp; Lì xì</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="mayhen_event_filter_group">
                    <h3 class="mayhen_event_filter_heading">Màu phong bì 3D</h3>
                    <div class="mayhen_event_color_dots">
                        @foreach($envelopeColors as $envKey => $envVal)
                            <a href="{{ route('event_invitations.index', array_filter(['category' => $selectedCategorySlug, 'envelope_color' => $envKey])) }}"
                               class="mayhen_event_color_dot_link {{ ($filters['envelope_color'] ?? '') === $envKey ? 'is-active' : '' }}"
                               style="background-color: {{ $envVal['hex'] }};"
                               title="{{ $envVal['name'] }}"
                               aria-label="Lọc theo màu phong bì {{ $envVal['name'] }}"></a>
                        @endforeach
                    </div>
                </div>

                <details class="mayhen_event_filter_group mayhen_event_filter_details" open>
                    <summary class="mayhen_event_filter_heading mayhen_event_filter_summary">
                        <span>Khung viền mặt thiệp</span>
                        <svg class="mayhen_event_filter_chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </summary>
                    <ul class="mayhen_event_filter_list">
                        @foreach($cardBorders as $bKey => $bVal)
                            <li>
                                <a href="{{ route('event_invitations.index', array_filter(['category' => $selectedCategorySlug, 'card_border' => $bKey])) }}"
                                   class="mayhen_event_filter_link {{ ($filters['card_border'] ?? '') === $bKey ? 'is-active' : '' }}">
                                    <span>{{ $bVal['name'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>

                <details class="mayhen_event_filter_group mayhen_event_filter_details" open>
                    <summary class="mayhen_event_filter_heading mayhen_event_filter_summary">
                        <span>10 dịp lễ Việt Nam</span>
                        <svg class="mayhen_event_filter_chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </summary>
                    <ul class="mayhen_event_filter_list">
                        @foreach($categories as $cat)
                            <li>
                                <a href="{{ route('event_invitations.category', $cat['slug']) }}" class="mayhen_event_filter_link {{ $selectedCategorySlug === $cat['slug'] ? 'is-active' : '' }}">
                                    <span>{{ $cat['icon_symbol'] }} {{ $cat['short_name'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            </aside>

            {{-- CỘT PHẢI: LƯỚI 30 MẪU THIỆP + PHONG BÌ 3D LÓT HOA VĂN --}}
            <div>
                <div class="mayhen_event_tpl_grid">
                    @forelse($templates as $tpl)
                        @php
                            $defaults = $tpl['defaults'];
                        @endphp
                        <article class="mayhen_event_tpl_card mayhen_event_palette_{{ $tpl['default_palette'] }} mayhen_event_env_{{ $tpl['envelope_color'] }}">
                            {{-- Sân khấu Thiệp Chính + Phong Bì Mở Nắp Lót Hoa Văn Phía Sau (Y Hệt Paperless Post) --}}
                            <div class="mayhen_event_pp_showcase">
                                <span class="mayhen_event_tpl_pro_tag">✦ PRO VIP</span>
                                <span class="mayhen_event_tpl_mode_tag">
                                    {{ $tpl['card_mode'] === 'greeting' ? 'Thiệp Chúc & Lì Xì' : 'Thiệp Mời & RSVP' }}
                                </span>

                                {{-- Phong bì 3D mở nắp nghiêng phía sau (Ưu tiên ảnh phong bì thực tế từ Paperless Post nếu có) --}}
                                <div class="mayhen_event_pp_env_back {{ !empty($tpl['envelope_back_img']) ? 'has-real-envelope-img' : '' }}" aria-hidden="true">
                                    @if(!empty($tpl['envelope_back_img']))
                                        <img src="{{ asset($tpl['envelope_back_img']) }}" alt="" class="mayhen_event_pp_real_env_thumb" width="140" height="196" loading="lazy" decoding="async">
                                    @else
                                        <div class="mayhen_event_pp_env_flap"></div>
                                        <div class="mayhen_event_pp_env_liner mayhen_event_liner_{{ $tpl['envelope_liner'] }}"></div>
                                        <div class="mayhen_event_pp_env_pocket"></div>
                                    @endif
                                </div>

                                {{-- Tờ thiệp 1 trang chính đặt phía trước có khung tranh sự kiện bao quanh 4 cạnh --}}
                                <div class="mayhen_event_pp_front_card mayhen_event_border_{{ $tpl['card_border'] }}" style="position: relative; overflow: hidden;">
                                    <div class="mayhen_event_card_scene_layer" aria-hidden="true">
                                        {!! \App\Services\EventInvitationService::renderCardSceneSvg($tpl['artwork_motif']) !!}
                                    </div>

                                    <div style="position: relative; z-index: 2; padding: 14px 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; gap: 6px;">
                                        <span style="font-size: 7.5px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: #8C7A6B; line-height: 1.3;">
                                            {{ \Illuminate\Support\Str::limit($defaults['event_badge'], 34) }}
                                        </span>

                                        <div style="font-family: var(--mayhen-font-serif, 'Playfair Display', Georgia, serif); font-size: 13.5px; font-weight: 700; color: var(--mh-evt-primary); line-height: 1.25;">
                                            {{ \Illuminate\Support\Str::limit($defaults['host_name'], 28) }}
                                        </div>

                                        <div style="font-size: 8.5px; color: #6A635B; line-height: 1.35;">
                                            {{ \Illuminate\Support\Str::limit($defaults['sub_host_name'], 42) }}
                                        </div>

                                        @if(!empty($defaults['show_datetime_venue']))
                                            <div style="font-size: 7.5px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--mh-evt-primary); border-top: 1px solid rgba(207, 168, 96, 0.35); padding-top: 4px; margin-top: 2px;">
                                                {{ \Illuminate\Support\Carbon::parse($defaults['event_date'])->format('d . m . Y') }} &bull; {{ $defaults['party_time'] }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="mayhen_event_tpl_body">
                                <div>
                                    <h3 class="mayhen_event_tpl_name">{{ $tpl['name'] }}</h3>
                                    <p class="mayhen_event_tpl_tagline">{{ $tpl['tagline'] }}</p>
                                </div>

                                <div class="mayhen_event_tpl_actions">
                                    <a href="{{ route('event_invitations.preview', $tpl['slug']) }}" class="mayhen_event_btn_outline">
                                        Xem Thử
                                    </a>
                                    <a href="{{ route('event_invitations.studio', $tpl['slug']) }}" class="mayhen_event_btn_primary">
                                        ✦ Tạo &amp; Sửa Ngay
                                    </a>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div style="grid-column: 1 / -1; text-align: center; padding: 48px 20px; background: #FFFFFF; border-radius: 18px; border: 1px solid #E6DDD0;">
                            <p style="font-size: 15px; color: #6A635B; margin: 0 0 14px;">Không tìm thấy mẫu thiệp nào khớp bộ lọc hiện tại.</p>
                            <a href="{{ route('event_invitations.index') }}" class="mayhen_event_btn_primary">Xem Toàn Bộ {{ $eventTemplateTotal }} Mẫu Thiệp</a>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- 4. BANNER HẠN MỨC CÁC GÓI THIỆP SỰ KIỆN --}}
        <section class="mayhen_event_pro_banner" aria-label="Quyền lợi tạo và xuất bản Thiệp Sự Kiện theo gói">
            <div class="mayhen_event_pro_banner_copy">
                <h2 class="mayhen_event_pro_banner_title">
                    @if($hasProPlan)
                        ✦ Tài khoản Pro VIP của bạn được xuất bản Thiệp Sự Kiện không giới hạn tổng (tối đa 5 thiệp/ngày)!
                    @elseif(!empty($eventQuota['can_publish']))
                        ✦ {{ $eventQuota['plan_label'] }} — {{ $eventQuota['chip_label'] }}
                    @else
                        ✦ Tạo thử &amp; Phối phong bì 3D miễn phí — Đăng nhập để xuất bản đường dẫn gửi Zalo
                    @endif
                </h2>
                <p class="mayhen_event_pro_banner_desc">
                    Mọi khách truy cập đều có thể tạo thử {{ $eventTemplateTotal }} mẫu thiệp sự kiện trong Studio. Khi đăng nhập: tài khoản <strong>Premium</strong> được xuất bản <strong>1 thiệp</strong>, <strong>Gói Plus</strong> được <strong>10 thiệp</strong>, và <strong>Gói Pro VIP</strong> được xuất bản <strong>không giới hạn tổng số thiệp</strong> trong suốt thời hạn gói (tối đa 5 thiệp mới mỗi ngày).
                </p>
            </div>
            @if(!$hasProPlan)
                <a href="{{ route('pricing') }}" class="mayhen_event_pro_banner_cta">
                    Xem Bảng Giá &amp; Nâng Cấp &rarr;
                </a>
            @endif
        </section>

    </div>
</div>
@endsection

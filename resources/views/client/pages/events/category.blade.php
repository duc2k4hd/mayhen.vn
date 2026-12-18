@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $homeUrl = rtrim(route('home'), '/');
    $canonicalUrl = route('event_invitations.category', $category['slug']);
    $layoutVariant = $seoProfile['layout_variant'] ?? 'festive-imperial';
    $sectionOrder = $seoProfile['section_order'] ?? ['pillars', 'special', 'wording', 'editorial', 'steps', 'faq'];
    $faqs = ! empty($seoProfile['faqs']) ? $seoProfile['faqs'] : ($category['faqs'] ?? []);
    $wordingList = ! empty($seoProfile['extended_wording_presets']) ? $seoProfile['extended_wording_presets'] : ($category['wording_presets'] ?? []);
    $hasActiveFilter = ! empty($isFilteredRequest);

    $seoTitle = $seoProfile['seo_title_override'] ?? ($category['seo_title'] . ' | ' . $brandName);
    $seoDesc = $seoProfile['meta_description_override'] ?? $category['seo_description'];
    $h1Title = $seoProfile['h1_title'] ?? $category['name'];
    $firstTemplateSlug = $templates[0]['slug'] ?? null;

    $itemListElements = [];
    $pos = 1;
    foreach ($templates as $tplItem) {
        $entry = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'name' => $tplItem['name'],
            'url' => route('event_invitations.preview', $tplItem['slug']),
        ];
        if (! empty($tplItem['envelope_back_img'])) {
            $entry['image'] = asset($tplItem['envelope_back_img']);
        }
        $itemListElements[] = $entry;
    }

    $schemaGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                '@id' => $homeUrl . '#organization',
                'name' => $brandName,
                'url' => $homeUrl,
            ],
            [
                '@type' => 'WebSite',
                '@id' => $homeUrl . '#website',
                'name' => $brandName,
                'url' => $homeUrl,
                'inLanguage' => 'vi-VN',
                'publisher' => ['@id' => $homeUrl . '#organization'],
            ],
            [
                '@type' => 'CollectionPage',
                '@id' => $canonicalUrl . '#webpage',
                'url' => $canonicalUrl,
                'name' => $seoTitle,
                'description' => $seoDesc,
                'inLanguage' => 'vi-VN',
                'isPartOf' => ['@id' => $homeUrl . '#website'],
                'publisher' => ['@id' => $homeUrl . '#organization'],
                'mainEntity' => ['@id' => $canonicalUrl . '#templates'],
            ],
            [
                '@type' => 'ItemList',
                '@id' => $canonicalUrl . '#templates',
                'name' => 'Bộ sưu tập ' . $h1Title,
                'numberOfItems' => count($itemListElements),
                'itemListElement' => $itemListElements,
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $canonicalUrl . '#breadcrumb',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Trang chủ',
                        'item' => $homeUrl,
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => 'Thiệp Sự Kiện & Lễ Hội',
                        'item' => route('event_invitations.index'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 3,
                        'name' => $category['short_name'],
                        'item' => $canonicalUrl,
                    ],
                ],
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $canonicalUrl . '#faq',
                'mainEntity' => array_map(
                    static fn (array $faq): array => [
                        '@type' => 'Question',
                        'name' => $faq['q'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => $faq['a'],
                        ],
                    ],
                    $faqs
                ),
            ],
        ],
    ];
@endphp

@section('title', $category['seo_title'])
@section('meta_description', $seoDesc)
@section('canonical', $canonicalUrl)
@if($hasActiveFilter)
    @section('meta_robots', 'noindex, follow')
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/event-invitations.css') }}">
@endpush

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/event-invitations.js') }}"></script>
@endpush

@push('schema')
<script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
@php
    $heroShowcaseTemplates = array_slice($templates, 0, 3);
@endphp
<div class="mayhen_event_hub_wrapper mayhen_event_cat_page mayhen_event_cat_layout--{{ $layoutVariant }}"
     data-event-category-slug="{{ $category['slug'] }}">

    {{-- 1. VÙNG MỞ ĐẦU EDITORIAL BẤT ĐỐI XỨNG (OPEN CANVAS — KHÔNG ĐÓNG CARD) --}}
    <div class="mayhen_event_cat_hero_band">
        <div class="mayhen_client_layout_container">
            {{-- Breadcrumb mảnh chuẩn SEO trùng khớp BreadcrumbList JSON-LD --}}
            <nav class="mayhen_event_cat_breadcrumb" aria-label="Đường dẫn trang">
                <ol class="mayhen_event_cat_breadcrumb_list">
                    <li><a href="{{ route('home') }}">Trang chủ</a></li>
                    <li aria-hidden="true" class="mayhen_event_cat_breadcrumb_sep">/</li>
                    <li><a href="{{ route('event_invitations.index') }}">Thiệp Sự Kiện &amp; Lễ Hội</a></li>
                    <li aria-hidden="true" class="mayhen_event_cat_breadcrumb_sep">/</li>
                    <li aria-current="page">{{ $category['short_name'] }}</li>
                </ol>
            </nav>

            <header class="mayhen_event_cat_hero mayhen_event_cat_hero--{{ $layoutVariant }}">
                <div class="mayhen_event_cat_hero_grid">
                    {{-- Cột trái: Phân cấp thông tin biên tập & CTA rõ ràng --}}
                    <div class="mayhen_event_cat_hero_copy">
                        <div class="mayhen_event_cat_hero_eyebrow">
                            <span class="mayhen_event_cat_eyebrow_dot" aria-hidden="true"></span>
                            <span class="mayhen_event_cat_eyebrow_text">{{ $seoProfile['hero_kicker'] ?? $category['season_badge'] }}</span>
                            <span class="mayhen_event_cat_eyebrow_sep" aria-hidden="true">&middot;</span>
                            <span class="mayhen_event_cat_eyebrow_count">{{ $totalCategoryTemplatesCount }} mẫu thuần Việt</span>
                        </div>

                        <h1 class="mayhen_event_cat_hero_title">{{ $h1Title }}</h1>

                        @if(!empty($seoProfile['tagline']))
                            <p class="mayhen_event_cat_hero_tagline">{{ $seoProfile['tagline'] }}</p>
                        @endif

                        <p class="mayhen_event_cat_hero_desc">{{ $seoProfile['direct_answer'] ?? $category['hero_subtitle'] }}</p>

                        <div class="mayhen_event_cat_hero_actions">
                            <a href="#kho-mau" class="mayhen_event_cat_cta_primary">
                                <span>Xem {{ $totalCategoryTemplatesCount }} mẫu thiệp</span>
                                <span aria-hidden="true">&darr;</span>
                            </a>
                            @if($firstTemplateSlug)
                                <a href="{{ route('event_invitations.studio', $firstTemplateSlug) }}"
                                   class="mayhen_event_cat_cta_secondary"
                                   data-event-track-studio="{{ $firstTemplateSlug }}">
                                    Tự tạo thiệp ngay &rarr;
                                </a>
                            @endif
                        </div>

                        @if(!empty($seoProfile['quick_highlights']))
                            <ul class="mayhen_event_cat_highlights">
                                @foreach($seoProfile['quick_highlights'] as $highlight)
                                    <li class="mayhen_event_cat_highlight_item">
                                        <span class="mayhen_event_cat_highlight_dot" aria-hidden="true">&#10022;</span>
                                        <span>{{ $highlight }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <nav class="mayhen_event_cat_jump_nav" aria-label="Mục lục nhanh trang danh mục">
                            <a href="#loi-van-mau" class="mayhen_event_cat_jump_link">Mẫu lời mời hay</a>
                            <span class="mayhen_event_cat_jump_sep" aria-hidden="true">/</span>
                            <a href="#chi-phi-quyen-loi" class="mayhen_event_cat_jump_link">Chi phí &amp; Quyền lợi</a>
                            <span class="mayhen_event_cat_jump_sep" aria-hidden="true">/</span>
                            <a href="#cau-hoi-thuong-gap" class="mayhen_event_cat_jump_link">Câu hỏi thường gặp</a>
                        </nav>
                    </div>

                    {{-- Cột phải: Nghệ thuật xếp lớp 3 mẫu thiệp thật của chính danh mục --}}
                    @if(!empty($heroShowcaseTemplates))
                        <div class="mayhen_event_cat_hero_stage" aria-label="Xem trước mẫu thiệp tiêu biểu {{ $category['short_name'] }}">
                            <div class="mayhen_event_cat_stage_backdrop" aria-hidden="true"></div>
                            <div class="mayhen_event_cat_stage_deck">
                                @foreach($heroShowcaseTemplates as $hIdx => $hTpl)
                                    @php
                                        $hDefaults = $hTpl['defaults'];
                                        $slotClass = $hIdx === 0 ? 'is-center' : ($hIdx === 1 ? 'is-left' : 'is-right');
                                    @endphp
                                    <button
                                        type="button"
                                        class="mayhen_event_cat_deck_item {{ $slotClass }} mayhen_event_palette_{{ $hTpl['default_palette'] }} mayhen_event_env_{{ $hTpl['envelope_color'] }}"
                                        data-event-quick-preview
                                        data-preview-url="{{ route('event_invitations.preview', $hTpl['slug']) }}"
                                        data-studio-url="{{ route('event_invitations.studio', $hTpl['slug']) }}"
                                        data-template-name="{{ $hTpl['name'] }}"
                                        data-template-slug="{{ $hTpl['slug'] }}"
                                        aria-label="Xem nhanh {{ $hTpl['name'] }}"
                                    >
                                        <span class="mayhen_event_cat_deck_card mayhen_event_border_{{ $hTpl['card_border'] }}">
                                            <span class="mayhen_event_card_scene_layer" aria-hidden="true">
                                                {!! \App\Services\EventInvitationService::renderCardSceneSvg($hTpl['artwork_motif']) !!}
                                            </span>
                                            <span class="mayhen_event_cat_card_inner">
                                                <span class="mayhen_event_cat_card_badge">{{ \Illuminate\Support\Str::limit($hDefaults['event_badge'], 28) }}</span>
                                                <span class="mayhen_event_cat_card_host">{{ \Illuminate\Support\Str::limit($hDefaults['host_name'], 24) }}</span>
                                                <span class="mayhen_event_cat_card_sub">{{ \Illuminate\Support\Str::limit($hDefaults['sub_host_name'], 34) }}</span>
                                            </span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                            <div class="mayhen_event_cat_stage_caption">
                                <span>Chạm vào mẫu thiệp để xem trước phong bì mở nắp 3D</span>
                            </div>
                        </div>
                    @endif
                </div>
            </header>
        </div>
    </div>

    {{-- 2. THANH CHUYỂN NHANH 10 DANH MỤC (EDITORIAL UNDERLINE TABS — ẨN SCROLLBAR) --}}
    <div class="mayhen_event_cat_switcher_band">
        <div class="mayhen_client_layout_container">
            <nav class="mayhen_event_cat_switcher" aria-label="Chuyển nhanh danh mục thiệp sự kiện">
                @foreach($categories as $cat)
                    <a href="{{ route('event_invitations.category', $cat['slug']) }}"
                       class="mayhen_event_cat_switch_chip {{ $category['slug'] === $cat['slug'] ? 'is-active' : '' }}">
                        <span class="mayhen_event_cat_switch_icon" aria-hidden="true">{{ $cat['icon_symbol'] }}</span>
                        <span class="mayhen_event_cat_switch_label">{{ $cat['short_name'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </div>

    <div class="mayhen_client_layout_container">

        {{-- 3. THƯ VIỆN MẪU THIỆP PHONG CÁCH LOOKBOOK GALLERY (KHÔNG ĐÓNG CARD HỘP) --}}
        <section id="kho-mau" class="mayhen_event_cat_catalog_section" aria-labelledby="mayhenCatCatalogHeading">
            <div class="mayhen_event_cat_catalog_head">
                <div class="mayhen_event_cat_catalog_title_row">
                    <div>
                        <span class="mayhen_event_cat_kicker">Lookbook Thiết Kế Độc Quyền</span>
                        <h2 id="mayhenCatCatalogHeading" class="mayhen_event_cat_section_title">
                            Bộ sưu tập {{ $category['short_name'] }} mới nhất
                        </h2>
                    </div>
                    <p class="mayhen_event_cat_section_sub">
                        Hiển thị <strong>{{ count($templates) }}/{{ $totalCategoryTemplatesCount }}</strong> mẫu thiết kế một trang kèm phong bì mở nắp 3D &mdash; xem mẫu, đổi màu và tạo bản nháp miễn phí trong Studio.
                    </p>
                </div>

                <form method="GET"
                      action="{{ route('event_invitations.category', $category['slug']) }}"
                      class="mayhen_event_cat_filter_bar"
                      role="search"
                      data-event-filter-form>
                    <div class="mayhen_event_cat_filter_search">
                        <svg class="mayhen_event_cat_filter_icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="m20 20-3.5-3.5"></path>
                        </svg>
                        <input
                            type="search"
                            name="q"
                            value="{{ $filters['q'] ?? '' }}"
                            placeholder="Tìm tên mẫu {{ mb_strtolower($category['short_name']) }}..."
                            aria-label="Tìm kiếm mẫu thiệp trong danh mục"
                            class="mayhen_event_cat_filter_input"
                        >
                    </div>

                    <div class="mayhen_event_cat_filter_controls">
                        <select name="mode" class="mayhen_event_cat_filter_select" aria-label="Lọc theo chế độ thiệp" data-auto-submit-filter>
                            <option value="">Tất cả kiểu thiệp</option>
                            <option value="invitation" {{ ($filters['mode'] ?? '') === 'invitation' ? 'selected' : '' }}>Thiệp Mời &amp; RSVP</option>
                            <option value="greeting" {{ ($filters['mode'] ?? '') === 'greeting' ? 'selected' : '' }}>Thiệp Chúc &amp; Lì Xì</option>
                        </select>

                        <select name="envelope_color" class="mayhen_event_cat_filter_select" aria-label="Lọc theo màu phong bì" data-auto-submit-filter>
                            <option value="">Tất cả màu phong bì</option>
                            @foreach($envelopeColors as $envColor)
                                <option value="{{ $envColor['id'] }}" {{ ($filters['envelope_color'] ?? '') === $envColor['id'] ? 'selected' : '' }}>
                                    {{ $envColor['name'] }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="mayhen_event_cat_filter_btn">Lọc mẫu</button>

                        @if($hasActiveFilter)
                            <a href="{{ route('event_invitations.category', $category['slug']) }}" class="mayhen_event_cat_filter_reset">Xóa lọc</a>
                        @endif
                    </div>
                </form>
            </div>

            @if(empty($templates))
                <div class="mayhen_event_cat_empty_state">
                    <p>Chưa tìm thấy mẫu thiệp nào khớp với bộ lọc hiện tại trong danh mục <strong>{{ $category['short_name'] }}</strong>.</p>
                    <a href="{{ route('event_invitations.category', $category['slug']) }}" class="mayhen_event_cat_cta_primary">Xem lại toàn bộ {{ $totalCategoryTemplatesCount }} mẫu</a>
                </div>
            @else
                <div class="mayhen_event_tpl_grid mayhen_event_lookbook_grid">
                    @foreach($templates as $tpl)
                        @php $defaults = $tpl['defaults']; @endphp
                        <article class="mayhen_event_tpl_card mayhen_event_lookbook_item mayhen_event_palette_{{ $tpl['default_palette'] }} mayhen_event_env_{{ $tpl['envelope_color'] }}"
                                 data-reveal
                                 style="--mh-reveal-delay: {{ ($loop->index % 3) * 60 }}ms">
                            <div class="mayhen_event_pp_showcase mayhen_event_lookbook_stage">
                                <span class="mayhen_event_lookbook_mode_label">
                                    {{ $tpl['card_mode'] === 'greeting' ? 'Thiệp Chúc & Lì Xì' : 'Thiệp Mời & RSVP' }}
                                </span>

                                <button
                                    type="button"
                                    class="mayhen_event_lookbook_quick_btn"
                                    data-event-quick-preview
                                    data-preview-url="{{ route('event_invitations.preview', $tpl['slug']) }}"
                                    data-studio-url="{{ route('event_invitations.studio', $tpl['slug']) }}"
                                    data-template-name="{{ $tpl['name'] }}"
                                    data-template-slug="{{ $tpl['slug'] }}"
                                    aria-label="Xem nhanh mẫu {{ $tpl['name'] }}"
                                >
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <span>Xem nhanh</span>
                                </button>

                                <div class="mayhen_event_pp_env_back {{ !empty($tpl['envelope_back_img']) ? 'has-real-envelope-img' : '' }}">
                                    @if(!empty($tpl['envelope_back_img']))
                                        <img
                                            src="{{ asset($tpl['envelope_back_img']) }}"
                                            alt="{{ $tpl['image_alt'] ?? ('Mẫu ' . $tpl['name']) }}"
                                            width="320"
                                            height="280"
                                            class="mayhen_event_pp_real_env_thumb"
                                            loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}"
                                            @if($loop->first) fetchpriority="high" @endif
                                            decoding="async"
                                        >
                                    @else
                                        <div class="mayhen_event_pp_env_flap" aria-hidden="true"></div>
                                        <div class="mayhen_event_pp_env_liner mayhen_event_liner_{{ $tpl['envelope_liner'] }}" aria-hidden="true"></div>
                                        <div class="mayhen_event_pp_env_pocket" aria-hidden="true"></div>
                                    @endif
                                </div>

                                <div class="mayhen_event_pp_front_card mayhen_event_border_{{ $tpl['card_border'] }} mayhen_event_cat_card_surface">
                                    <div class="mayhen_event_card_scene_layer" aria-hidden="true">
                                        {!! \App\Services\EventInvitationService::renderCardSceneSvg($tpl['artwork_motif']) !!}
                                    </div>

                                    <div class="mayhen_event_cat_card_inner">
                                        <span class="mayhen_event_cat_card_badge">
                                            {{ \Illuminate\Support\Str::limit($defaults['event_badge'], 34) }}
                                        </span>

                                        <div class="mayhen_event_cat_card_host">
                                            {{ \Illuminate\Support\Str::limit($defaults['host_name'], 28) }}
                                        </div>

                                        <div class="mayhen_event_cat_card_sub">
                                            {{ \Illuminate\Support\Str::limit($defaults['sub_host_name'], 42) }}
                                        </div>

                                        @if(!empty($defaults['show_datetime_venue']))
                                            <div class="mayhen_event_cat_card_date">
                                                {{ \Illuminate\Support\Carbon::parse($defaults['event_date'])->format('d . m . Y') }} &bull; {{ $defaults['party_time'] }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="mayhen_event_tpl_body mayhen_event_lookbook_meta">
                                <div class="mayhen_event_lookbook_text">
                                    <div class="mayhen_event_lookbook_top_meta">
                                        <h3 class="mayhen_event_tpl_name">{{ $tpl['name'] }}</h3>
                                        <span class="mayhen_event_lookbook_tier">{{ $tpl['tier_badge'] ?? 'Dùng thử miễn phí' }}</span>
                                    </div>
                                    <p class="mayhen_event_tpl_tagline">{{ $tpl['tagline'] }}</p>
                                </div>

                                <div class="mayhen_event_tpl_actions mayhen_event_lookbook_actions">
                                    <a href="{{ route('event_invitations.preview', $tpl['slug']) }}"
                                       class="mayhen_event_lookbook_link_preview"
                                       data-event-track-preview="{{ $tpl['slug'] }}">
                                        Xem thử mẫu
                                    </a>
                                    <a href="{{ route('event_invitations.studio', $tpl['slug']) }}"
                                       class="mayhen_event_lookbook_btn_use"
                                       data-event-track-studio="{{ $tpl['slug'] }}">
                                        Dùng mẫu này &rarr;
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- 4. CÁC KHỐI NỘI DUNG EDITORIAL PHÂN TẦNG THEO NHỊP ĐIỆU TẠP CHÍ (ZERO REPETITIVE CARDS) --}}
        <div id="cam-nang-seo" class="mayhen_event_cat_seo_stack">
            @foreach($sectionOrder as $sectionKey)
                @if($sectionKey === 'pillars' && !empty($seoProfile['pillars']))
                    <section class="mayhen_event_cat_section mayhen_event_cat_pillars_block" data-reveal>
                        <div class="mayhen_event_cat_section_lead">
                            <span class="mayhen_event_cat_kicker">Điểm Nổi Bật Riêng Của {{ $category['short_name'] }}</span>
                            <h2 class="mayhen_event_cat_block_title">{{ $seoProfile['pillars_title'] }}</h2>
                        </div>
                        <div class="mayhen_event_cat_pillars_grid">
                            @foreach($seoProfile['pillars'] as $pIdx => $pillar)
                                <article class="mayhen_event_cat_pillar_item">
                                    <div class="mayhen_event_cat_pillar_top">
                                        <span class="mayhen_event_cat_pillar_num">0{{ $pIdx + 1 }}</span>
                                        <span class="mayhen_event_cat_pillar_icon" aria-hidden="true">{{ $pillar['icon'] }}</span>
                                    </div>
                                    <h3 class="mayhen_event_cat_pillar_title">{{ $pillar['title'] }}</h3>
                                    <p class="mayhen_event_cat_pillar_desc">{{ $pillar['desc'] }}</p>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($sectionKey === 'special' && !empty($seoProfile['special_block']))
                    @php $special = $seoProfile['special_block']; @endphp
                    <section class="mayhen_event_cat_section mayhen_event_cat_split_section mayhen_event_cat_special--{{ $special['type'] }}" data-reveal>
                        <div class="mayhen_event_cat_split_head">
                            <span class="mayhen_event_cat_kicker">{{ $special['kicker'] }}</span>
                            <h2 class="mayhen_event_cat_block_title">{{ $special['title'] }}</h2>
                        </div>

                        <div class="mayhen_event_cat_split_body">
                            @if($special['type'] === 'comparison')
                                <div class="mayhen_event_cat_table_wrap">
                                    <table class="mayhen_event_cat_compare_table">
                                        <thead>
                                            <tr>
                                                @foreach($special['columns'] as $col)
                                                    <th scope="col">{{ $col }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($special['rows'] as $row)
                                                <tr>
                                                    <th scope="row">{{ $row[0] }}</th>
                                                    <td>{{ $row[1] }}</td>
                                                    <td>{{ $row[2] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @elseif($special['type'] === 'checklist')
                                <div class="mayhen_event_cat_checklist_grid">
                                    @foreach($special['items'] as $idx => $item)
                                        <div class="mayhen_event_cat_checklist_item">
                                            <span class="mayhen_event_cat_checklist_num">0{{ $idx + 1 }}</span>
                                            <div>
                                                <h3 class="mayhen_event_cat_checklist_title">{{ $item['title'] }}</h3>
                                                <p class="mayhen_event_cat_checklist_desc">{{ $item['desc'] }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif($special['type'] === 'timeline')
                                <ol class="mayhen_event_cat_timeline_list">
                                    @foreach($special['items'] as $item)
                                        <li class="mayhen_event_cat_timeline_item">
                                            <span class="mayhen_event_cat_timeline_time">{{ $item['time'] }}</span>
                                            <div class="mayhen_event_cat_timeline_content">
                                                <h3 class="mayhen_event_cat_timeline_title">{{ $item['title'] }}</h3>
                                                <p class="mayhen_event_cat_timeline_desc">{{ $item['desc'] }}</p>
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                    </section>
                @endif

                @if($sectionKey === 'wording' && !empty($wordingList))
                    <section id="loi-van-mau" class="mayhen_event_cat_section mayhen_event_cat_wording_block" data-reveal>
                        <div class="mayhen_event_cat_section_lead">
                            <span class="mayhen_event_cat_kicker">Kho Lời Văn Chuẩn Mực &middot; Sao Chép 1 Chạm</span>
                            <h2 class="mayhen_event_cat_block_title">Mẫu lời mời &amp; lời chúc {{ $category['short_name'] }} hay, lịch sự</h2>
                        </div>
                        <div class="mayhen_event_cat_wording_grid">
                            @foreach($wordingList as $preset)
                                <article class="mayhen_event_cat_wording_item">
                                    <div class="mayhen_event_cat_wording_head">
                                        <h3 class="mayhen_event_cat_wording_label">{{ $preset['label'] }}</h3>
                                        <button
                                            type="button"
                                            class="mayhen_event_cat_copy_btn"
                                            data-copy-wording="{{ $preset['msg'] }}"
                                        >
                                            Sao chép
                                        </button>
                                    </div>
                                    @if(!empty($preset['sub']))
                                        <p class="mayhen_event_cat_wording_sub">{{ $preset['sub'] }}</p>
                                    @endif
                                    <blockquote class="mayhen_event_cat_wording_quote">&ldquo;{{ $preset['msg'] }}&rdquo;</blockquote>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($sectionKey === 'editorial' && !empty($seoProfile['editorial_sections']))
                    <section class="mayhen_event_cat_section mayhen_event_cat_split_section mayhen_event_cat_editorial_block" data-reveal>
                        <div class="mayhen_event_cat_split_head">
                            <span class="mayhen_event_cat_kicker">Cẩm Nang Văn Hóa &amp; Thiết Kế {{ $brandName }}</span>
                            <h2 class="mayhen_event_cat_block_title">Thiết kế {{ $category['name'] }} chuẩn đẹp trên {{ $brandName }}</h2>
                            <p class="mayhen_event_cat_editorial_intro">{{ $category['cultural_intro'] }}</p>
                        </div>

                        <div class="mayhen_event_cat_split_body mayhen_event_cat_editorial_list">
                            @foreach($seoProfile['editorial_sections'] as $article)
                                <article class="mayhen_event_cat_editorial_entry">
                                    <h3 class="mayhen_event_cat_editorial_h3">{{ $article['heading'] }}</h3>
                                    <p class="mayhen_event_cat_editorial_p">{{ $article['body'] }}</p>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($sectionKey === 'steps' && !empty($seoProfile['steps']))
                    <section class="mayhen_event_cat_section mayhen_event_cat_steps_block" data-reveal>
                        <div class="mayhen_event_cat_section_lead">
                            <span class="mayhen_event_cat_kicker">Dễ Sử Dụng Trên Cả Điện Thoại &amp; Máy Tính</span>
                            <h2 class="mayhen_event_cat_block_title">{{ $seoProfile['steps_title'] }}</h2>
                        </div>
                        <ol class="mayhen_event_cat_steps_grid">
                            @foreach($seoProfile['steps'] as $stepIndex => $step)
                                <li class="mayhen_event_cat_step_item">
                                    <span class="mayhen_event_cat_step_num">0{{ $stepIndex + 1 }}</span>
                                    <h3 class="mayhen_event_cat_step_title">{{ $step['title'] }}</h3>
                                    <p class="mayhen_event_cat_step_desc">{{ $step['desc'] }}</p>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if($sectionKey === 'faq' && !empty($faqs))
                    @if(!empty($seoProfile['essential_info_rows']))
                        <section class="mayhen_event_cat_section mayhen_event_cat_info_block" data-reveal>
                            <div class="mayhen_event_cat_section_lead">
                                <span class="mayhen_event_cat_kicker">Checklist Nội Dung Chuẩn</span>
                                <h2 class="mayhen_event_cat_block_title">{{ $seoProfile['essential_info_heading'] }}</h2>
                                <p class="mayhen_event_cat_direct_p">{{ $seoProfile['essential_info_direct'] }}</p>
                            </div>
                            <div class="mayhen_event_cat_table_wrap">
                                <table class="mayhen_event_cat_compare_table">
                                    <thead>
                                        <tr>
                                            <th scope="col">Thông tin trên thiệp</th>
                                            <th scope="col">Phân loại</th>
                                            <th scope="col">Lưu ý trình bày thực tế</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($seoProfile['essential_info_rows'] as $infoRow)
                                            <tr>
                                                <th scope="row">{{ $infoRow[0] }}</th>
                                                <td>{{ $infoRow[1] }}</td>
                                                <td>{{ $infoRow[2] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endif

                    <section class="mayhen_event_cat_section mayhen_event_cat_vs_block" data-reveal>
                        <div class="mayhen_event_cat_section_lead">
                            <span class="mayhen_event_cat_kicker">So Sánh Khách Quan</span>
                            <h2 class="mayhen_event_cat_block_title">Nên Dùng Thiệp {{ $category['short_name'] }} Online Hay Thiệp Giấy?</h2>
                            <p class="mayhen_event_cat_direct_p">Thiệp online phù hợp khi cần gửi nhanh qua Zalo, tích hợp bản đồ chỉ đường và cập nhật linh hoạt; thiệp giấy phù hợp khi muốn trao tận tay hoặc lưu giữ vật phẩm kỷ niệm. Gia chủ hoàn toàn có thể kết hợp cả hai hình thức tùy nhóm khách mời.</p>
                        </div>
                        <div class="mayhen_event_cat_table_wrap">
                            <table class="mayhen_event_cat_compare_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Tiêu chí</th>
                                        <th scope="col">Thiệp Điện Tử Online (Mây Hẹn)</th>
                                        <th scope="col">Thiệp Giấy Truyền Thống</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th scope="row">Cách gửi &amp; thời gian</th>
                                        <td>Gửi qua Zalo, Messenger, SMS ngay sau khi xuất bản</td>
                                        <td>Trao trực tiếp tận tay hoặc gửi chuyển phát</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Chỉnh sửa sau khi gửi</th>
                                        <td>Cập nhật lại ngày giờ, địa điểm trực tiếp trên link cũ</td>
                                        <td>Cần in lại hoặc nhắn tin đính chính riêng</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Bản đồ &amp; RSVP</th>
                                        <td>Tích hợp nút mở Google Maps và xác nhận tham dự</td>
                                        <td>Không có tương tác trực tuyến (trừ khi in kèm mã QR)</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Yêu cầu Internet</th>
                                        <td>Người nhận cần điện thoại có kết nối mạng</td>
                                        <td>Đọc trực tiếp không cần Internet hay thiết bị số</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section id="chi-phi-quyen-loi" class="mayhen_event_cat_section mayhen_event_cat_pricing_block" data-reveal>
                        <div class="mayhen_event_cat_section_lead">
                            <span class="mayhen_event_cat_kicker">Minh Bạch Chi Phí &amp; Hạn Mức</span>
                            <h2 class="mayhen_event_cat_block_title">Tạo Thiệp {{ $category['short_name'] }} Online Giá Bao Nhiêu?</h2>
                            <p class="mayhen_event_cat_direct_p">Mọi người dùng đều được xem mẫu, đổi màu phong bì và tạo bản nháp miễn phí trong Studio. Quyền xuất bản đường dẫn công khai gửi Zalo được đồng bộ trực tiếp theo 4 hạng tài khoản của Mây Hẹn:</p>
                        </div>
                        <div class="mayhen_event_cat_table_wrap">
                            <table class="mayhen_event_cat_compare_table">
                                <thead>
                                    <tr>
                                        <th scope="col">Hạng tài khoản</th>
                                        <th scope="col">Xem mẫu &amp; Tạo bản nháp</th>
                                        <th scope="col">Hạn mức xuất bản thiệp sự kiện</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <th scope="row">Khách (Chưa đăng nhập)</th>
                                        <td>Miễn phí tạo thử trong Studio</td>
                                        <td>Chưa hỗ trợ xuất link công khai (bản nháp được giữ an toàn khi đăng nhập)</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Thành viên Premium (0đ)</th>
                                        <td>Miễn phí đầy đủ</td>
                                        <td>Xuất bản tối đa {{ $eventPricingRules['premium']['max_total'] ?? 1 }} thiệp sự kiện; sửa lại thiệp đã xuất bản không tốn thêm lượt</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Gói Plus (còn hạn)</th>
                                        <td>Miễn phí đầy đủ</td>
                                        <td>Xuất bản tối đa {{ $eventPricingRules['plus']['max_total'] ?? 10 }} thiệp sự kiện</td>
                                    </tr>
                                    <tr>
                                        <th scope="row">Gói Pro (còn hạn)</th>
                                        <td>Miễn phí đầy đủ</td>
                                        <td>Không giới hạn tổng số thiệp trong thời hạn gói (tối đa {{ $eventPricingRules['pro']['max_per_day'] ?? 5 }} thiệp mới/ngày)</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        @if(!empty($seoProfile['timing_heading']))
                            <div class="mayhen_event_cat_timing_box">
                                <h3>{{ $seoProfile['timing_heading'] }}</h3>
                                <p>{{ $seoProfile['timing_direct'] }}</p>
                            </div>
                        @endif
                    </section>

                    <section id="cau-hoi-thuong-gap" class="mayhen_event_cat_section mayhen_event_cat_split_section mayhen_event_cat_faq_block" data-reveal>
                        <div class="mayhen_event_cat_split_head">
                            <span class="mayhen_event_cat_kicker">Giải Đáp Chi Tiết</span>
                            <h2 class="mayhen_event_cat_block_title">Câu hỏi thường gặp về {{ $category['short_name'] }}</h2>
                            <p class="mayhen_event_cat_direct_p">Tổng hợp những câu hỏi thực tế nhất khi chọn mẫu, chỉnh sửa nội dung và gửi thiệp qua Zalo.</p>
                        </div>
                        <div class="mayhen_event_cat_split_body mayhen_event_cat_faq_list">
                            @foreach($faqs as $faq)
                                <details class="mayhen_event_cat_faq_item" data-event-faq="{{ $loop->iteration }}" {{ $loop->first ? 'open' : '' }}>
                                    <summary class="mayhen_event_cat_faq_q">{{ $faq['q'] }}</summary>
                                    <p class="mayhen_event_cat_faq_a">{{ $faq['a'] }}</p>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
        </div>

        {{-- 5. LIÊN KẾT NỘI BỘ THEO CHỦ ĐỀ LIÊN QUAN (EDITORIAL LINKS — KHÔNG ĐÓNG CARD) --}}
        @if(!empty($relatedCategories))
            <section class="mayhen_event_cat_related_section" aria-labelledby="mayhenRelatedCatHeading" data-reveal>
                <div class="mayhen_event_cat_related_head">
                    <div>
                        <span class="mayhen_event_cat_kicker">Hệ Sinh Thái Thiệp Sự Kiện</span>
                        <h2 id="mayhenRelatedCatHeading" class="mayhen_event_cat_section_title">Khám phá thêm dịp lễ &amp; sự kiện liên quan</h2>
                    </div>
                    <a href="{{ route('event_invitations.index') }}" class="mayhen_event_cat_related_all">Xem tất cả 10 danh mục &rarr;</a>
                </div>
                <div class="mayhen_event_cat_related_grid">
                    @foreach($relatedCategories as $rel)
                        <a href="{{ route('event_invitations.category', $rel['slug']) }}" class="mayhen_event_cat_related_item">
                            <div class="mayhen_event_cat_related_top">
                                <span class="mayhen_event_cat_related_icon" aria-hidden="true">{{ $rel['icon_symbol'] }}</span>
                                <span class="mayhen_event_cat_related_arrow" aria-hidden="true">&rarr;</span>
                            </div>
                            <strong class="mayhen_event_cat_related_name">{{ $rel['name'] }}</strong>
                            <p class="mayhen_event_cat_related_desc">{{ \Illuminate\Support\Str::limit($rel['hero_subtitle'], 92) }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 6. CTA CUỐI TRANG CHUYÊN BIỆT CHO CHÍNH DANH MỤC HIỆN TẠI --}}
        <aside class="mayhen_event_pro_banner mayhen_event_cat_closing_cta" data-reveal>
            <div class="mayhen_event_pro_banner_copy">
                <span class="mayhen_event_cat_closing_kicker">Bắt Đầu Miễn Phí Trong Studio</span>
                <h2 class="mayhen_event_pro_banner_title">{{ $seoProfile['cta_heading'] ?? ('Tạo ' . $category['short_name'] . ' Online Trên ' . $brandName) }}</h2>
                <p class="mayhen_event_pro_banner_desc">
                    {{ $seoProfile['cta_desc'] ?? ('Chọn mẫu ' . mb_strtolower($category['short_name']) . ' phù hợp, tự chỉnh sửa nội dung và xuất bản đường dẫn gửi qua Zalo theo đúng quyền lợi gói tài khoản.') }}
                </p>
            </div>
            <div class="mayhen_event_pro_banner_actions">
                <a href="#kho-mau" class="mayhen_event_pro_banner_cta">{{ $seoProfile['cta_primary_label'] ?? ('Chọn mẫu ' . $category['short_name']) }} &rarr;</a>
                <a href="{{ route('pricing') }}" class="mayhen_event_pro_banner_secondary">Xem Bảng Giá</a>
            </div>
        </aside>

    </div>

    {{-- 7. MODAL XEM NHANH MẪU THIỆP (QUICK PREVIEW — HOẠT ĐỘNG MƯỢT TRÊN CẢ DESKTOP & MOBILE) --}}
    <div id="mayhenEventQuickPreviewModal"
         class="mayhen_event_cat_qp_modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="mayhenEventQpTitle"
         aria-hidden="true"
         hidden>
        <div class="mayhen_event_cat_qp_backdrop" data-close-quick-preview></div>
        <div class="mayhen_event_cat_qp_panel">
            <div class="mayhen_event_cat_qp_bar">
                <div class="mayhen_event_cat_qp_info">
                    <span class="mayhen_event_cat_qp_kicker">Xem nhanh thiết kế</span>
                    <strong id="mayhenEventQpTitle" class="mayhen_event_cat_qp_title">Mẫu thiệp sự kiện</strong>
                </div>
                <div class="mayhen_event_cat_qp_actions">
                    <a id="mayhenEventQpFullLink" href="#" class="mayhen_event_cat_qp_link" target="_blank" rel="noopener">Mở trang riêng</a>
                    <a id="mayhenEventQpStudioLink" href="#" class="mayhen_event_cat_qp_cta">Dùng mẫu này &rarr;</a>
                    <button type="button" class="mayhen_event_cat_qp_close" data-close-quick-preview aria-label="Đóng cửa sổ xem nhanh">&times;</button>
                </div>
            </div>
            <div class="mayhen_event_cat_qp_stage">
                <iframe id="mayhenEventQpFrame" class="mayhen_event_cat_qp_iframe" title="Xem nhanh mẫu thiệp" loading="lazy"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection

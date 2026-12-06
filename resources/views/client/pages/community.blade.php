@extends('client.layouts.master')

@section('title', 'Cộng Đồng Đối Tác Cưới Hỏi — Tìm Người Bê Tráp, Thuê Rạp Cưới, Bát Đũa')
@section('meta_description', 'Cộng đồng kết nối đối tác cưới hỏi toàn quốc theo khu vực gần bạn: tìm đội bê tráp ăn hỏi, thuê rạp cưới, bát đũa bàn ghế, trang trí gia tiên, chụp ảnh, MC và dịch vụ tiệc cưới uy tín.')
@section('meta_keywords', 'cộng đồng cưới hỏi, tìm người bê tráp, thuê rạp cưới, thuê bát đũa đám cưới, trang trí gia tiên, đối tác cưới hỏi, dịch vụ đám cưới gần đây')
@section('robots', $robotsDirective)
@section('canonical', $canonicalUrl)
@section('body_class', 'mayhen_community_body')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/community.css') }}">
@endpush

@if (! empty($schemaGraph))
    @push('structured_data')
        <script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endpush
@endif

@section('content')
@php
    $activeLoc = $feed['active_location'] ?? ['province_code' => null, 'province_name' => 'Toàn quốc', 'radius_km' => 50, 'has_coords' => false];
    $feeFormatted = number_format((int) ($stats['fee_vnd'] ?? 299000), 0, ',', '.').'đ';
    $popularProvinces = array_filter($provinces, static fn (array $p): bool => ! empty($p['popular']));
    $initialIds = array_map(static fn (array $c): int => (int) $c['id'], $feed['posts'] ?? []);
    $clientConfig = [
        'isAuth' => auth()->check(),
        'canCreatePost' => (bool) $canCreatePost,
        'loginUrl' => route('login', ['redirect' => request()->fullUrl()]),
        'partnerRegisterUrl' => route('partner.register'),
        'feedUrl' => route('community.feed'),
        'storePostUrl' => route('community.posts.store'),
        'locationUrl' => route('community.viewer_location'),
        'basePostUrl' => url('/community/posts'),
        'baseCommentUrl' => url('/community/comments'),
        'initialIds' => $initialIds,
        'hasMore' => (bool) ($feed['has_more'] ?? false),
        'filters' => $filters,
        'activeLocation' => $activeLoc,
        'feeFormatted' => $feeFormatted,
    ];
@endphp

<div class="mayhen_community_page" id="mayhenCommunityRoot">
    {{-- Mobile-First Compact Sticky Quick-Action Bar (Tận dụng tối đa khoảng trắng trên điện thoại nhỏ) --}}
    <div class="mayhen_community_mobile_bar" role="region" aria-label="Điều khiển nhanh cộng đồng">
        <div class="mayhen_community_mobile_bar_top">
            <button type="button" class="mayhen_community_mchip mayhen_community_mchip_loc" data-action="open-sheet" data-sheet="location">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <span data-active-location-label>{{ $activeLoc['province_name'] }}</span>
                <svg width="11" height="11" viewBox="0 0 12 12" fill="none" aria-hidden="true"><path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            </button>

            <div class="mayhen_community_mobile_bar_actions">
                <button type="button" class="mayhen_community_micon_btn {{ ($filters['q'] !== '' || $filters['post_type'] !== '' || $filters['sort'] !== 'smart') ? 'is-active' : '' }}" data-action="open-sheet" data-sheet="filter" aria-label="Tìm kiếm và bộ lọc">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </button>
                @auth
                    <a href="{{ route('community.saved_posts') }}" class="mayhen_community_micon_btn" aria-label="Bài viết đã lưu" title="Đã lưu">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                    </a>
                @endauth
                @if ($canCreatePost)
                    <button type="button" class="mayhen_community_mchip mayhen_community_mchip_cta" data-action="open-sheet" data-sheet="composer">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Đăng bài</span>
                    </button>
                @else
                    <a href="{{ route('partner.register') }}" class="mayhen_community_mchip mayhen_community_mchip_cta">
                        <span>Đối tác</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Dải danh mục cuộn ngang siêu gọn cho Mobile --}}
        <div class="mayhen_community_mobile_cats" role="tablist" aria-label="Danh mục dịch vụ cưới">
            <button type="button"
                    class="mayhen_community_cat_pill {{ $filters['category'] === '' ? 'is-active' : '' }}"
                    data-action="filter-category"
                    data-category="">Tất cả</button>
            @foreach ($categories as $catKey => $catMeta)
                <button type="button"
                        class="mayhen_community_cat_pill {{ $filters['category'] === $catKey ? 'is-active' : '' }}"
                        data-action="filter-category"
                        data-category="{{ $catKey }}">{{ $catMeta['short'] }}</button>
            @endforeach
        </div>
    </div>

    {{-- Main 3-Column Facebook-Style Quiet-Luxury Shell --}}
    <div class="mayhen_community_shell">
        {{-- LEFT STICKY RAIL (Desktop) --}}
        <aside class="mayhen_community_left_rail" aria-label="Điều hướng cộng đồng">
            <div class="mayhen_community_rail_card">
                <div class="mayhen_community_brand_head">
                    <h1 class="mayhen_community_h1">Cộng Đồng Đối Tác Cưới Hỏi</h1>
                    <p class="mayhen_community_lead_sub">Kết nối tìm người bê tráp, thuê rạp cưới, bát đũa &amp; dịch vụ tiệc cưới gần bạn.</p>
                </div>

                @if ($canCreatePost)
                    <button type="button" class="mayhen_community_primary_btn mayhen_community_btn_full" data-action="open-sheet" data-sheet="composer">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Đăng Tin Đối Tác ({{ $feeFormatted }})</span>
                    </button>
                @else
                    <a href="{{ route('partner.register') }}" class="mayhen_community_primary_btn mayhen_community_btn_full">
                        <span>Trở Thành Đối Tác Đăng Tin</span>
                    </a>
                @endif

                <nav class="mayhen_community_rail_nav" aria-label="Chế độ xem bảng tin">
                    <button type="button" class="mayhen_community_rail_link {{ $filters['sort'] === 'smart' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="smart">
                        <span class="mayhen_community_rail_ico" aria-hidden="true">✦</span>
                        <span>Đề xuất cho bạn</span>
                    </button>
                    <button type="button" class="mayhen_community_rail_link {{ $filters['sort'] === 'nearby' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="nearby">
                        <span class="mayhen_community_rail_ico" aria-hidden="true">📍</span>
                        <span>Gần khu vực bạn</span>
                    </button>
                    <button type="button" class="mayhen_community_rail_link {{ $filters['sort'] === 'newest' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="newest">
                        <span class="mayhen_community_rail_ico" aria-hidden="true">🕒</span>
                        <span>Tin mới nhất</span>
                    </button>
                    <button type="button" class="mayhen_community_rail_link {{ $filters['sort'] === 'featured' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="featured">
                        <span class="mayhen_community_rail_ico" aria-hidden="true">★</span>
                        <span>Tin nổi bật</span>
                    </button>
                    <button type="button" class="mayhen_community_rail_link {{ $filters['sort'] === 'urgent' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="urgent">
                        <span class="mayhen_community_rail_ico" aria-hidden="true">⚡</span>
                        <span>Tuyển / Cần gấp</span>
                    </button>
                </nav>

                @auth
                    <div class="mayhen_community_rail_divider"></div>
                    <div class="mayhen_community_rail_shortcuts">
                        @if ($canCreatePost)
                            <a href="{{ route('community.my_posts') }}" class="mayhen_community_rail_link">
                                <span class="mayhen_community_rail_ico" aria-hidden="true">📋</span>
                                <span>Tin đăng của tôi</span>
                            </a>
                        @endif
                        <a href="{{ route('community.saved_posts') }}" class="mayhen_community_rail_link">
                            <span class="mayhen_community_rail_ico" aria-hidden="true">🔖</span>
                            <span>Bài viết đã lưu</span>
                        </a>
                    </div>
                @endauth
            </div>

            {{-- Danh mục ngành cưới --}}
            <div class="mayhen_community_rail_card">
                <div class="mayhen_community_rail_title">Danh mục dịch vụ</div>
                <div class="mayhen_community_cat_list">
                    <button type="button"
                            class="mayhen_community_cat_row {{ $filters['category'] === '' ? 'is-active' : '' }}"
                            data-action="filter-category"
                            data-category="">
                        <span>Tất cả dịch vụ cưới</span>
                        <span class="mayhen_community_cat_count">{{ $stats['published_posts'] ?? 0 }}</span>
                    </button>
                    @foreach ($categories as $catKey => $catMeta)
                        <button type="button"
                                class="mayhen_community_cat_row {{ $filters['category'] === $catKey ? 'is-active' : '' }}"
                                data-action="filter-category"
                                data-category="{{ $catKey }}">
                            <span>{{ $catMeta['label'] }}</span>
                            <span class="mayhen_community_cat_count">{{ (int) ($categoryCounts[$catKey] ?? 0) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </aside>

        {{-- CENTER FEED STREAM --}}
        <section class="mayhen_community_feed_col" aria-label="Bảng tin cộng đồng cưới hỏi">
            {{-- Facebook-Style Quick Composer / Partner CTA Card --}}
            @if ($canCreatePost)
                <div class="mayhen_community_composer_card">
                    <div class="mayhen_community_composer_top">
                        @php
                            $composerName = $viewer?->partner?->business_name ?: ($viewer?->name ?: 'Đối tác');
                            $composerInitial = mb_strtoupper(mb_substr(trim($composerName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'Đ';
                        @endphp
                        <span class="mayhen_community_avatar mayhen_community_avatar_sm" aria-hidden="true">{{ $composerInitial }}</span>
                        <button type="button" class="mayhen_community_composer_prompt" data-action="open-sheet" data-sheet="composer">
                            {{ $composerName }} ơi, hôm nay bạn cần tìm bê tráp hay đăng dịch vụ cưới gì?
                        </button>
                    </div>
                    <div class="mayhen_community_composer_quick">
                        <button type="button" class="mayhen_community_composer_qbtn" data-action="open-composer-preset" data-preset-cat="be_trap" data-preset-type="hiring">
                            <span aria-hidden="true">🎎</span><span>Tìm đội bê tráp</span>
                        </button>
                        <button type="button" class="mayhen_community_composer_qbtn" data-action="open-composer-preset" data-preset-cat="rap_bat_dua" data-preset-type="service">
                            <span aria-hidden="true">🎪</span><span>Rạp &amp; Bát đũa</span>
                        </button>
                        <button type="button" class="mayhen_community_composer_qbtn" data-action="open-composer-preset" data-preset-cat="gia_tien" data-preset-type="service">
                            <span aria-hidden="true">💐</span><span>Gia tiên &amp; Khác</span>
                        </button>
                    </div>
                </div>
            @else
                <div class="mayhen_community_partner_banner">
                    <div class="mayhen_community_partner_banner_text">
                        <span class="mayhen_community_partner_eyebrow">Dành cho Đối tác Cưới hỏi &bull; {{ $feeFormatted }} / 30 ngày</span>
                        <p class="mayhen_community_partner_desc">
                            Đăng tin tìm đội bê tráp, cho thuê rạp cưới, bát đũa, gia tiên, chụp ảnh, MC — hiển thị ưu tiên đúng khu vực. Thành viên thường tự do thả cảm xúc, bình luận &amp; chia sẻ miễn phí.
                        </p>
                    </div>
                    <div class="mayhen_community_partner_banner_cta">
                        <a href="{{ route('partner.register') }}" class="mayhen_community_primary_btn mayhen_community_btn_sm">Đăng ký Đối tác</a>
                    </div>
                </div>
            @endif

            {{-- Desktop Compact Search + Area + Type Toolbar --}}
            <div class="mayhen_community_toolbar">
                <form class="mayhen_community_search_form" data-search-form>
                    <svg class="mayhen_community_search_ico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="search"
                           name="q"
                           class="mayhen_community_search_input"
                           value="{{ $filters['q'] }}"
                           placeholder="Tìm đội bê tráp, thuê rạp cưới, bát đũa, quận/tỉnh..."
                           autocomplete="off">
                    <button type="submit" class="mayhen_community_search_submit">Tìm</button>
                </form>

                <button type="button" class="mayhen_community_tool_pill" data-action="open-sheet" data-sheet="location">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span data-active-location-label>{{ $activeLoc['province_name'] }}</span>
                </button>

                <select class="mayhen_community_tool_select" data-action="filter-type" aria-label="Loại tin">
                    <option value="">Mọi loại tin</option>
                    @foreach ($postTypes as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" {{ $filters['post_type'] === $typeKey ? 'selected' : '' }}>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Active Filter Chips (chỉ hiển thị khi có bộ lọc đang bật) --}}
            <div class="mayhen_community_active_filters" data-active-filters {{ ($filters['category'] === '' && $filters['province'] === '' && $filters['post_type'] === '' && $filters['q'] === '' && $filters['sort'] === 'smart') ? 'hidden' : '' }}>
                <span class="mayhen_community_af_label">Đang lọc:</span>
                <div class="mayhen_community_af_chips" data-active-filters-list></div>
                <button type="button" class="mayhen_community_af_clear" data-action="reset-filters">Xóa lọc</button>
            </div>

            {{-- Feed Posts Container --}}
            <div class="mayhen_community_feed_list" data-feed-list>
                @forelse ($feed['posts'] as $card)
                    @include('client.components.community.post-card', ['card' => $card, 'isDetail' => false])
                @empty
                    <div class="mayhen_community_empty_state">
                        <div class="mayhen_community_empty_icon" aria-hidden="true">💍</div>
                        <h2 class="mayhen_community_empty_title">Chưa có tin đối tác nào trong bộ lọc này</h2>
                        <p class="mayhen_community_empty_sub">
                            Thử mở rộng phạm vi sang <strong>Toàn quốc</strong> hoặc đổi danh mục dịch vụ cưới khác.
                            @if ($canCreatePost)
                                Bạn cũng có thể trở thành đối tác đầu tiên đăng tin tại khu vực này!
                            @endif
                        </p>
                        <div class="mayhen_community_empty_actions">
                            <button type="button" class="mayhen_community_ghost_btn" data-action="reset-filters">Xem toàn quốc</button>
                            @if ($canCreatePost)
                                <button type="button" class="mayhen_community_primary_btn" data-action="open-sheet" data-sheet="composer">Đăng tin ngay ({{ $feeFormatted }})</button>
                            @else
                                <a href="{{ route('partner.register') }}" class="mayhen_community_primary_btn">Đăng ký Đối tác</a>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- Fresh Feed Status & Load More --}}
            <div class="mayhen_community_feed_footer" data-feed-footer>
                @if (! empty($feed['exhausted_fresh']))
                    <p class="mayhen_community_exhausted_note">
                        Bạn đã xem hết các tin mới nhất trong khu vực này. Hãy mở rộng phạm vi toàn quốc hoặc quay lại sau để đón tin mới!
                    </p>
                @endif
                <button type="button"
                        class="mayhen_community_loadmore_btn"
                        data-action="load-more"
                        {{ empty($feed['has_more']) ? 'hidden' : '' }}>
                    Xem thêm tin mới
                </button>
            </div>
        </section>

        {{-- RIGHT STICKY RAIL (Desktop) --}}
        <aside class="mayhen_community_right_rail" aria-label="Khám phá khu vực và nổi bật">
            {{-- Khu vực & Định vị nhanh --}}
            <div class="mayhen_community_rail_card">
                <div class="mayhen_community_rail_title_row">
                    <span class="mayhen_community_rail_title">Khu vực hiển thị</span>
                    <button type="button" class="mayhen_community_text_btn" data-action="use-gps">Định vị GPS</button>
                </div>
                <p class="mayhen_community_rail_muted">
                    Đang ưu tiên: <strong data-active-location-label>{{ $activeLoc['province_name'] }}</strong>
                    @if (! empty($activeLoc['has_coords']))
                        <span>&bull; bán kính {{ (int) ($activeLoc['radius_km'] ?? 50) }} km</span>
                    @endif
                </p>
                <div class="mayhen_community_quick_cities">
                    <button type="button" class="mayhen_community_city_chip {{ empty($activeLoc['province_code']) ? 'is-active' : '' }}" data-action="pick-province" data-province="">Toàn quốc</button>
                    @foreach (array_slice($popularProvinces, 0, 7, true) as $pCode => $pInfo)
                        <button type="button"
                                class="mayhen_community_city_chip {{ ($activeLoc['province_code'] ?? '') === $pCode ? 'is-active' : '' }}"
                                data-action="pick-province"
                                data-province="{{ $pCode }}">{{ $pInfo['name'] }}</button>
                    @endforeach
                    <button type="button" class="mayhen_community_city_chip" data-action="open-sheet" data-sheet="location">+63 tỉnh</button>
                </div>
            </div>

            {{-- Tin Nổi Bật / Cần Gấp Khu Vực --}}
            @if (! empty($featuredHighlights))
                <div class="mayhen_community_rail_card">
                    <div class="mayhen_community_rail_title">Tin nổi bật &amp; tuyển gấp</div>
                    <div class="mayhen_community_highlight_list">
                        @foreach ($featuredHighlights as $hl)
                            <a href="{{ $hl['url'] }}" class="mayhen_community_highlight_item">
                                <div class="mayhen_community_highlight_top">
                                    <span class="mayhen_community_hl_cat">{{ $hl['category_short'] }}</span>
                                    @if (! empty($hl['is_urgent']))
                                        <span class="mayhen_community_hl_urgent">Gấp</span>
                                    @endif
                                    <span class="mayhen_community_hl_loc">{{ $hl['province_name'] }}</span>
                                </div>
                                <div class="mayhen_community_highlight_title">{{ $hl['title'] }}</div>
                                <div class="mayhen_community_highlight_sub">
                                    <span>{{ $hl['partner_name'] }}</span>
                                    <span>&middot;</span>
                                    <span>{{ $hl['published_human'] }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Gói Đăng Tin Đối Tác 299k --}}
            <div class="mayhen_community_rail_card mayhen_community_perks_card">
                <div class="mayhen_community_perks_price">{{ $feeFormatted }} <span>/ bài &bull; 30 ngày</span></div>
                <h2 class="mayhen_community_perks_title">Quyền lợi Đối tác đăng tin</h2>
                <ul class="mayhen_community_perks_list">
                    <li>Ưu tiên nổi bật 3 ngày đầu ngay khi xác nhận VietQR</li>
                    <li>Phân phối đúng tỉnh/thành &amp; bán kính khách hàng cần cưới</li>
                    <li>Bảo đảm lượt tiếp cận đầu tiên, hạn chế chìm tin</li>
                    <li>Gắn huy hiệu Đối tác xác thực &amp; nút Gọi / Zalo trực tiếp</li>
                </ul>
                @if ($canCreatePost)
                    <button type="button" class="mayhen_community_primary_btn mayhen_community_btn_full" data-action="open-sheet" data-sheet="composer">Tạo tin ngay</button>
                @else
                    <a href="{{ route('partner.register') }}" class="mayhen_community_primary_btn mayhen_community_btn_full">Đăng ký Đối tác ngay</a>
                @endif
            </div>

            {{-- Câu Hỏi Thường Gặp (khớp 100% FAQPage Schema) --}}
            <div class="mayhen_community_rail_card">
                <div class="mayhen_community_rail_title">Giải đáp nhanh</div>
                <div class="mayhen_community_faq_list">
                    @foreach ($faqItems as $faq)
                        <details class="mayhen_community_faq_item">
                            <summary>{{ $faq['question'] }}</summary>
                            <p>{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </aside>
    </div>

    {{-- ================= SLIDE-UP SHEETS / MODALS (0px khi đóng, tối ưu Mobile & Desktop) ================= --}}
    <div class="mayhen_community_backdrop" data-sheet-backdrop hidden></div>

    {{-- Sheet 1: Chọn Khu Vực & Khoảng Cách GPS --}}
    <div class="mayhen_community_sheet" data-sheet-panel="location" role="dialog" aria-modal="true" aria-label="Chọn khu vực hiển thị" hidden>
        <div class="mayhen_community_sheet_head">
            <h3 class="mayhen_community_sheet_title">Khu vực &amp; khoảng cách</h3>
            <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_community_sheet_body">
            <button type="button" class="mayhen_community_gps_btn" data-action="use-gps">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
                <span>Dùng vị trí GPS hiện tại để tìm tin gần nhất</span>
            </button>

            <div class="mayhen_community_field_group">
                <label class="mayhen_community_label">Bán kính ưu tiên</label>
                <div class="mayhen_community_radius_pills">
                    @foreach ([15, 30, 50, 100, 200] as $rad)
                        <button type="button"
                                class="mayhen_community_radius_btn {{ (int) ($filters['radius'] ?? 50) === $rad ? 'is-active' : '' }}"
                                data-action="pick-radius"
                                data-radius="{{ $rad }}">{{ $rad }} km</button>
                    @endforeach
                </div>
            </div>

            <div class="mayhen_community_field_group">
                <label class="mayhen_community_label" for="cmProvinceSearch">Tìm Tỉnh / Thành phố (63 tỉnh thành)</label>
                <input type="search" id="cmProvinceSearch" class="mayhen_community_input" placeholder="Gõ tên tỉnh/thành (vd: Hà Nội, Bình Dương...)" data-province-search>
            </div>

            <div class="mayhen_community_province_grid" data-province-list>
                <button type="button" class="mayhen_community_prov_btn {{ empty($activeLoc['province_code']) ? 'is-active' : '' }}" data-action="pick-province" data-province="" data-search-name="toan quoc tat ca">Toàn quốc</button>
                @foreach ($provinces as $pCode => $pInfo)
                    <button type="button"
                            class="mayhen_community_prov_btn {{ ($activeLoc['province_code'] ?? '') === $pCode ? 'is-active' : '' }}"
                            data-action="pick-province"
                            data-province="{{ $pCode }}"
                            data-search-name="{{ mb_strtolower($pInfo['name'].' '.implode(' ', $pInfo['aliases'] ?? []), 'UTF-8') }}">
                        {{ $pInfo['name'] }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Sheet 2: Tìm Kiếm & Lọc Nhanh (Mobile) --}}
    <div class="mayhen_community_sheet" data-sheet-panel="filter" role="dialog" aria-modal="true" aria-label="Tìm kiếm và bộ lọc" hidden>
        <div class="mayhen_community_sheet_head">
            <h3 class="mayhen_community_sheet_title">Tìm kiếm &amp; Sắp xếp</h3>
            <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_community_sheet_body">
            <form class="mayhen_community_filter_form" data-mobile-filter-form>
                <div class="mayhen_community_field_group">
                    <label class="mayhen_community_label" for="cmMobileSearch">Từ khóa dịch vụ / khu vực</label>
                    <input type="search" id="cmMobileSearch" name="q" class="mayhen_community_input" value="{{ $filters['q'] }}" placeholder="Vd: bê tráp Cầu Giấy, thuê rạp cưới, bát đũa...">
                </div>

                <div class="mayhen_community_field_group">
                    <label class="mayhen_community_label">Chế độ hiển thị</label>
                    <div class="mayhen_community_sort_grid">
                        @foreach (['smart' => 'Đề xuất gần bạn', 'nearby' => 'Gần nhất', 'newest' => 'Mới nhất', 'featured' => 'Nổi bật', 'urgent' => 'Cần gấp'] as $sKey => $sLabel)
                            <button type="button" class="mayhen_community_sort_chip {{ $filters['sort'] === $sKey ? 'is-active' : '' }}" data-action="pick-mobile-sort" data-sort="{{ $sKey }}">{{ $sLabel }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="mayhen_community_field_group">
                    <label class="mayhen_community_label" for="cmMobileType">Loại nhu cầu</label>
                    <select id="cmMobileType" name="post_type" class="mayhen_community_input">
                        <option value="">Tất cả loại tin</option>
                        @foreach ($postTypes as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" {{ $filters['post_type'] === $typeKey ? 'selected' : '' }}>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mayhen_community_sheet_footer_btns">
                    <button type="button" class="mayhen_community_ghost_btn" data-action="reset-filters">Đặt lại</button>
                    <button type="submit" class="mayhen_community_primary_btn">Áp dụng</button>
                </div>
            </form>

            @auth
                <div class="mayhen_community_sheet_quicklinks">
                    @if ($canCreatePost)
                        <a href="{{ route('community.my_posts') }}" class="mayhen_community_sheet_link">📋 Tin đăng của tôi</a>
                    @endif
                    <a href="{{ route('community.saved_posts') }}" class="mayhen_community_sheet_link">🔖 Bài viết đã lưu</a>
                </div>
            @endauth
        </div>
    </div>

    {{-- Sheet 3: Soạn Tin Đối Tác (Chỉ render form khi là Đối tác active / Admin) --}}
    @if ($canCreatePost)
        <div class="mayhen_community_sheet mayhen_community_sheet_lg" data-sheet-panel="composer" role="dialog" aria-modal="true" aria-label="Đăng tin đối tác 299.000đ" hidden>
            <div class="mayhen_community_sheet_head">
                <div>
                    <h3 class="mayhen_community_sheet_title">Đăng Tin Đối Tác Cưới Hỏi</h3>
                    <span class="mayhen_community_sheet_sub">Phí xuất bản {{ $feeFormatted }} / 30 ngày &bull; Tự động mở hiển thị sau khi quét VietQR</span>
                </div>
                <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets" aria-label="Đóng">&times;</button>
            </div>
            <div class="mayhen_community_sheet_body">
                <form class="mayhen_community_composer_form" data-composer-form enctype="multipart/form-data">
                    <div class="mayhen_community_form_row_2">
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmCat">Danh mục dịch vụ *</label>
                            <select id="cmCat" name="category" class="mayhen_community_input" required>
                                @foreach ($categories as $catKey => $catMeta)
                                    <option value="{{ $catKey }}">{{ $catMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmType">Loại tin *</label>
                            <select id="cmType" name="post_type" class="mayhen_community_input" required>
                                @foreach ($postTypes as $typeKey => $typeLabel)
                                    <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mayhen_community_field_group">
                        <label class="mayhen_community_label" for="cmTitle">Tiêu đề tin đăng *</label>
                        <input type="text" id="cmTitle" name="title" class="mayhen_community_input" minlength="10" maxlength="160" placeholder="Vd: Cần tuyển 6 nam nữ bê tráp sáng Chủ nhật khu vực Cầu Giấy..." required>
                    </div>

                    <div class="mayhen_community_field_group">
                        <label class="mayhen_community_label" for="cmContent">Nội dung chi tiết *</label>
                        <textarea id="cmContent" name="content" class="mayhen_community_textarea" rows="4" minlength="25" maxlength="3500" placeholder="Mô tả yêu cầu chiều cao/trang phục, số lượng mâm rạp/bát đũa, thời gian, đãi ngộ hoặc ưu đãi gói dịch vụ..." required></textarea>
                    </div>

                    <div class="mayhen_community_form_row_2">
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmProvince">Tỉnh / Thành phố *</label>
                            <select id="cmProvince" name="province_code" class="mayhen_community_input" required>
                                <option value="">-- Chọn tỉnh/thành --</option>
                                @foreach ($provinces as $pCode => $pInfo)
                                    <option value="{{ $pCode }}" {{ ($activeLoc['province_code'] ?? '') === $pCode ? 'selected' : '' }}>{{ $pInfo['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmDistrict">Quận / Huyện / Khu vực</label>
                            <input type="text" id="cmDistrict" name="district_name" class="mayhen_community_input" maxlength="100" placeholder="Vd: Quận Cầu Giấy, TP. Thủ Đức...">
                        </div>
                    </div>

                    <div class="mayhen_community_form_row_3">
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmBudgetMin">Ngân sách từ (VNĐ)</label>
                            <input type="number" id="cmBudgetMin" name="budget_min" class="mayhen_community_input" min="0" step="10000" placeholder="300000">
                        </div>
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmBudgetMax">Đến (VNĐ)</label>
                            <input type="number" id="cmBudgetMax" name="budget_max" class="mayhen_community_input" min="0" step="10000" placeholder="500000">
                        </div>
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmEventDate">Ngày diễn ra</label>
                            <input type="date" id="cmEventDate" name="event_date" class="mayhen_community_input" min="{{ now()->format('Y-m-d') }}">
                        </div>
                    </div>

                    <div class="mayhen_community_form_row_2">
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmPhone">Số điện thoại liên hệ</label>
                            <input type="tel" id="cmPhone" name="contact_phone" class="mayhen_community_input" value="{{ $viewer?->partner?->phone ?? $viewer?->phone ?? '' }}" placeholder="09xx xxx xxx">
                        </div>
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmZalo">Số Zalo nhận tin</label>
                            <input type="text" id="cmZalo" name="contact_zalo" class="mayhen_community_input" value="{{ $viewer?->partner?->phone ?? $viewer?->phone ?? '' }}" placeholder="09xx xxx xxx">
                        </div>
                    </div>

                    <div class="mayhen_community_field_group">
                        <label class="mayhen_community_label" for="cmImages">Hình ảnh thực tế (tối đa 6 ảnh, tự tối ưu WebP)</label>
                        <input type="file" id="cmImages" name="images[]" class="mayhen_community_file_input" accept="image/jpeg,image/png,image/webp" multiple data-composer-files>
                        <div class="mayhen_community_upload_preview" data-composer-preview></div>
                    </div>

                    <label class="mayhen_community_checkbox_row">
                        <input type="checkbox" name="is_urgent" value="1">
                        <span>Đánh dấu <strong>Cần gấp / Tuyển gấp</strong> để ưu tiên hiển thị tới khu vực gần nhất</span>
                    </label>

                    <div class="mayhen_community_form_error" data-composer-error hidden></div>

                    <div class="mayhen_community_composer_submit_bar">
                        <div class="mayhen_community_fee_summary">
                            <span>Phí đăng tin 30 ngày:</span>
                            <strong>{{ $feeFormatted }}</strong>
                        </div>
                        <button type="submit" class="mayhen_community_primary_btn" data-composer-submit>
                            Tiếp tục thanh toán VietQR
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Sheet 4: Chia Sẻ Bài Viết --}}
    <div class="mayhen_community_sheet" data-sheet-panel="share" role="dialog" aria-modal="true" aria-label="Chia sẻ bài viết" hidden>
        <div class="mayhen_community_sheet_head">
            <h3 class="mayhen_community_sheet_title">Chia sẻ tin này</h3>
            <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_community_sheet_body">
            <p class="mayhen_community_share_title" data-share-title></p>
            <div class="mayhen_community_share_grid">
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="copy_link">
                    <span>🔗</span><span>Sao chép link</span>
                </button>
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="zalo">
                    <span>💬</span><span>Chia sẻ Zalo</span>
                </button>
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="facebook">
                    <span>📘</span><span>Facebook</span>
                </button>
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="native">
                    <span>📤</span><span>Ứng dụng khác</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Sheet 5: Báo Cáo Vi Phạm --}}
    <div class="mayhen_community_sheet" data-sheet-panel="report" role="dialog" aria-modal="true" aria-label="Báo cáo bài viết vi phạm" hidden>
        <div class="mayhen_community_sheet_head">
            <h3 class="mayhen_community_sheet_title">Báo cáo vi phạm</h3>
            <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_community_sheet_body">
            <form class="mayhen_community_report_form" data-report-form>
                <input type="hidden" name="post_uuid" value="">
                <div class="mayhen_community_field_group">
                    <label class="mayhen_community_label">Lý do báo cáo *</label>
                    <div class="mayhen_community_radio_list">
                        @foreach ($reportReasons as $rKey => $rLabel)
                            <label class="mayhen_community_radio_row">
                                <input type="radio" name="reason" value="{{ $rKey }}" {{ $loop->first ? 'checked' : '' }}>
                                <span>{{ $rLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="mayhen_community_field_group">
                    <label class="mayhen_community_label" for="cmReportDetail">Mô tả thêm (tùy chọn)</label>
                    <textarea id="cmReportDetail" name="details" class="mayhen_community_textarea" rows="3" maxlength="450" placeholder="Cung cấp thông tin giúp ban quản trị xác minh nhanh..."></textarea>
                </div>
                <div class="mayhen_community_sheet_footer_btns">
                    <button type="button" class="mayhen_community_ghost_btn" data-action="close-sheets">Hủy</button>
                    <button type="submit" class="mayhen_community_primary_btn">Gửi báo cáo</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Fullscreen Lightbox Xem Ảnh --}}
    <div class="mayhen_community_lightbox" data-lightbox hidden role="dialog" aria-modal="true" aria-label="Xem ảnh phóng to">
        <button type="button" class="mayhen_community_lightbox_close" data-action="close-lightbox" aria-label="Đóng ảnh">&times;</button>
        <img src="" alt="Ảnh bài viết cộng đồng" data-lightbox-img>
    </div>

    {{-- Toast Notification --}}
    <div class="mayhen_community_toast" data-toast role="status" aria-live="polite" hidden></div>
</div>

<script type="application/json" id="mayhenCommunityConfig">{!! json_encode($clientConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/community.js') }}"></script>
@endpush

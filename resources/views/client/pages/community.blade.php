@extends('client.layouts.community')

@section('title', 'Cộng Đồng Cưới Hỏi, Tìm Người Bê Tráp, Thuê Rạp & Bát Đũa')
@section('meta_description', 'Cộng đồng kết nối đối tác cưới hỏi 34 tỉnh thành Việt Nam: tìm đội bê tráp ăn hỏi, thuê rạp cưới, bát đũa bàn ghế, trang trí gia tiên, chụp ảnh, MC và dịch vụ tiệc cưới gần bạn.')
@section('meta_keywords', 'cộng đồng cưới hỏi, tìm người bê tráp, thuê rạp cưới, thuê bát đũa đám cưới, trang trí gia tiên, đối tác cưới hỏi, dịch vụ đám cưới gần đây')
@section('robots', $robotsDirective)
@section('canonical', $canonicalUrl)

@if (! empty($schemaGraph))
    @push('structured_data')
        <script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endpush
@endif

@section('content')
@php
    $activeLoc = $feed['active_location'] ?? ['province_code' => null, 'province_name' => 'Toàn quốc', 'radius_km' => 50, 'has_coords' => false];
    $popularProvinces = array_filter($provinces, static fn (array $p): bool => ! empty($p['popular']));
    $initialIds = array_map(static fn (array $c): int => (int) $c['id'], $feed['posts'] ?? []);
    $hasIncludedQuota = ! empty($quota['can_publish_now']);
    $maxImages = (int) config('community.max_images_per_post', 12);
    $locState = $locationState ?? ['should_prompt' => false, 'prompt_reason' => null, 'province_code' => null, 'province_name' => 'Toàn quốc', 'source' => null];
    $clientConfig = [
        'isAuth' => auth()->check(),
        'canCreatePost' => (bool) $canCreatePost,
        'hasIncludedQuota' => $hasIncludedQuota,
        'maxImages' => $maxImages,
        'debounceMs' => (int) config('community.interaction_shield.client_debounce_ms', 2000),
        'loginUrl' => route('login', ['redirect' => request()->fullUrl()]),
        'partnerSubscribeUrl' => route('community.partner_subscribe'),
        'partnerPlansUrl' => route('community.partner_plans'),
        'settingsUrl' => route('community.settings'),
        'feedUrl' => route('community.feed'),
        'storePostUrl' => route('community.posts.store'),
        'locationUrl' => route('community.viewer_location'),
        'basePostUrl' => url('/community/posts'),
        'baseCommentUrl' => url('/community/comments'),
        'storyStoreUrl' => route('community.stories.store'),
        'baseStoryUrl' => url('/community/stories'),
        'storyGroups' => $storyGroups ?? [],
        'initialIds' => $initialIds,
        'hasMore' => (bool) ($feed['has_more'] ?? false),
        'filters' => $filters,
        'activeLocation' => $activeLoc,
        'locationPrompt' => [
            'shouldPrompt' => (bool) ($locState['should_prompt'] ?? false),
            'reason' => $locState['prompt_reason'] ?? null,
            'savedProvinceName' => $locState['province_name'] ?? 'Toàn quốc',
            'source' => $locState['source'] ?? null,
        ],
    ];
@endphp

<div class="mayhen_community_page" id="mayhenCommunityRoot">
    {{-- Mobile-First Ultra-Compact Single-Row Sticky Bar (1 hàng duy nhất, không lặp nút) --}}
    <div class="mayhen_community_mobile_bar" role="region" aria-label="Khu vực và danh mục nhanh">
        <div class="mayhen_community_mobile_row">
            <button type="button" class="mayhen_community_mchip" data-action="open-sheet" data-sheet="location" aria-label="Chọn khu vực hiển thị">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <span data-active-location-label>{{ $activeLoc['province_name'] }}</span>
                <svg width="10" height="10" viewBox="0 0 12 12" fill="none" aria-hidden="true"><path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
            </button>

            <div class="mayhen_community_mobile_cats" role="tablist" aria-label="Danh mục dịch vụ">
                <button type="button" class="mayhen_community_cat_pill {{ $filters['category'] === '' ? 'is-active' : '' }}" data-action="filter-category" data-category="">Tất cả</button>
                @foreach ($categories as $catKey => $catMeta)
                    <button type="button" class="mayhen_community_cat_pill {{ $filters['category'] === $catKey ? 'is-active' : '' }}" data-action="filter-category" data-category="{{ $catKey }}">{{ $catMeta['short'] }}</button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Clean 3-Column App Shell --}}
    <div class="mayhen_community_shell">
        {{-- LEFT STICKY RAIL --}}
        <aside class="mayhen_community_left_rail" aria-label="Điều hướng cộng đồng">
            <div class="mayhen_community_rail_card">
                <h1 class="mayhen_community_h1">Cộng Đồng Đối Tác Cưới Hỏi</h1>
                <p class="mayhen_community_lead_sub">Kết nối tìm người bê tráp, thuê rạp cưới, bát đũa &amp; dịch vụ tiệc cưới gần bạn.</p>

                <nav class="mayhen_community_rail_nav" aria-label="Chế độ bảng tin">
                    <button type="button" class="mayhen_community_rail_link {{ $filters['sort'] === 'smart' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="smart">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        <span>Đề xuất cho bạn</span>
                    </button>
                    <button type="button" class="mayhen_community_rail_link {{ $filters['sort'] === 'nearby' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="nearby">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>Gần khu vực bạn</span>
                    </button>
                    <button type="button" class="mayhen_community_rail_link {{ $filters['sort'] === 'newest' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="newest">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span>Tin mới nhất</span>
                    </button>
                    <button type="button" class="mayhen_community_rail_link {{ $filters['sort'] === 'featured' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="featured">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 16.8l-6.2 4.5 2.4-7.4L2 9.4h7.6z"/></svg>
                        <span>Tin nổi bật</span>
                    </button>
                    <button type="button" class="mayhen_community_rail_link {{ $filters['sort'] === 'urgent' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="urgent">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                        <span>Tuyển / Cần gấp</span>
                    </button>
                    <a href="{{ route('reels.index') }}" class="mayhen_community_rail_link">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="4"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                        <span>Reels Khoảnh khắc cưới</span>
                    </a>
                </nav>

                @auth
                    <div class="mayhen_community_rail_divider"></div>
                    <div class="mayhen_community_rail_shortcuts">
                        <a href="{{ route('community.my_posts') }}" class="mayhen_community_rail_link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                            <span>Tin đăng của tôi</span>
                        </a>
                        <a href="{{ route('community.saved_posts') }}" class="mayhen_community_rail_link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                            <span>Bài viết đã lưu</span>
                        </a>
                        <a href="{{ route('community.partner_plans') }}" class="mayhen_community_rail_link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                            <span>Gói Đối tác &amp; Gia hạn</span>
                        </a>
                        <a href="{{ route('community.settings') }}" class="mayhen_community_rail_link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            <span>Cài đặt vị trí</span>
                        </a>
                    </div>
                @endauth
            </div>

            <div class="mayhen_community_rail_card">
                <div class="mayhen_community_rail_title">Danh mục dịch vụ</div>
                <div class="mayhen_community_cat_list">
                    <button type="button" class="mayhen_community_cat_row {{ $filters['category'] === '' ? 'is-active' : '' }}" data-action="filter-category" data-category="">
                        <span>Tất cả dịch vụ</span>
                        <span class="mayhen_community_cat_count">{{ $stats['published_posts'] ?? 0 }}</span>
                    </button>
                    @foreach ($categories as $catKey => $catMeta)
                        <button type="button" class="mayhen_community_cat_row {{ $filters['category'] === $catKey ? 'is-active' : '' }}" data-action="filter-category" data-category="{{ $catKey }}">
                            <span>{{ $catMeta['label'] }}</span>
                            <span class="mayhen_community_cat_count">{{ (int) ($categoryCounts[$catKey] ?? 0) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </aside>

        {{-- CENTER FEED COLUMN --}}
        <section class="mayhen_community_feed_col" aria-label="Bảng tin cộng đồng cưới hỏi">
            {{-- 24-Hour Stories Rail (Tạo tin + Xem tin tồn tại 24h) --}}
            @include('client.components.community.stories-rail')

            {{-- Clean Quick Composer (Không show giá/nhãn nội bộ trên màn hình chính) --}}
            <div class="mayhen_community_composer_card">
                <div class="mayhen_community_composer_top">
                    @php
                        $composerName = $viewer?->partner?->business_name ?: ($viewer?->name ?: 'Bạn');
                        $composerAvatar = $viewer?->avatar_url;
                        $composerInitial = mb_strtoupper(mb_substr(trim($composerName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'M';
                    @endphp
                    <span class="mayhen_community_avatar mayhen_community_avatar_sm" aria-hidden="true">
                        @if ($composerAvatar)
                            <img src="{{ $composerAvatar }}" alt="{{ $composerName }}" width="36" height="36" referrerpolicy="no-referrer">
                        @else
                            <span>{{ $composerInitial }}</span>
                        @endif
                    </span>
                    @auth
                        <button type="button" class="mayhen_community_composer_prompt" data-action="open-sheet" data-sheet="composer">
                            Bạn cần tìm đội bê tráp, thuê rạp cưới, bát đũa hay giới thiệu dịch vụ?
                        </button>
                        <button type="button" class="mayhen_community_composer_photo_ico" data-action="open-composer-photos" aria-label="Đăng bài kèm ảnh" title="Đăng bài kèm ảnh">
                            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        </button>
                    @else
                        <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_community_composer_prompt">
                            Đăng nhập để đăng tin hoặc tương tác cùng cộng đồng...
                        </a>
                    @endauth
                </div>

                <div class="mayhen_community_composer_quick">
                    <button type="button" class="mayhen_community_composer_qbtn mayhen_community_composer_qbtn_photo" data-action="open-composer-photos">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        <span>Ảnh / Album</span>
                    </button>
                    <button type="button" class="mayhen_community_composer_qbtn" data-action="open-composer-preset" data-preset-cat="be_trap" data-preset-type="hiring">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Tìm bê tráp</span>
                    </button>
                    <button type="button" class="mayhen_community_composer_qbtn" data-action="open-composer-preset" data-preset-cat="rap_bat_dua" data-preset-type="service">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 20h18L12 4 3 20z"/></svg>
                        <span>Rạp &amp; Bát đũa</span>
                    </button>
                    <button type="button" class="mayhen_community_composer_qbtn" data-action="open-composer-preset" data-preset-cat="gia_tien" data-preset-type="service">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                        <span>Dịch vụ khác</span>
                    </button>
                </div>
            </div>

            {{-- Compact Filter Strip (Desktop) --}}
            <div class="mayhen_community_toolbar">
                <select class="mayhen_community_tool_select" data-action="filter-type" aria-label="Loại tin">
                    <option value="">Tất cả loại tin</option>
                    @foreach ($postTypes as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" {{ $filters['post_type'] === $typeKey ? 'selected' : '' }}>{{ $typeLabel }}</option>
                    @endforeach
                </select>
                <button type="button" class="mayhen_community_tool_pill" data-action="open-sheet" data-sheet="location">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span data-active-location-label>{{ $activeLoc['province_name'] }}</span>
                </button>
                <button type="button" class="mayhen_community_tool_pill" data-action="use-gps">Định vị gần tôi</button>
            </div>

            {{-- Active Filter Chips (CHỈ hiện khi thực sự có bộ lọc đang bật) --}}
            <div class="mayhen_community_active_filters" data-active-filters hidden>
                <div class="mayhen_community_af_chips" data-active-filters-list></div>
                <button type="button" class="mayhen_community_af_clear" data-action="reset-filters">Xóa lọc</button>
            </div>

            {{-- Feed Posts Stream --}}
            <div class="mayhen_community_feed_list" data-feed-list>
                @forelse ($feed['posts'] as $card)
                    @include('client.components.community.post-card', ['card' => $card, 'isDetail' => false])
                @empty
                    <div class="mayhen_community_empty_state">
                        <h2 class="mayhen_community_empty_title">Chưa có tin nào trong bộ lọc này</h2>
                        <p class="mayhen_community_empty_sub">Thử mở rộng phạm vi sang Toàn quốc hoặc đổi danh mục dịch vụ cưới khác.</p>
                        <div class="mayhen_community_empty_actions">
                            <button type="button" class="mayhen_community_ghost_btn" data-action="reset-filters">Xem toàn quốc</button>
                            @auth
                                <button type="button" class="mayhen_community_primary_btn" data-action="open-sheet" data-sheet="composer">Đăng bài ngay</button>
                            @endauth
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="mayhen_community_feed_footer" data-feed-footer>
                @if (! empty($feed['exhausted_fresh']))
                    <p class="mayhen_community_exhausted_note">Bạn đã xem hết tin mới trong khu vực này. Hãy mở rộng phạm vi toàn quốc hoặc quay lại sau.</p>
                @endif
                <button type="button" class="mayhen_community_loadmore_btn" data-action="load-more" {{ empty($feed['has_more']) ? 'hidden' : '' }}>
                    Xem thêm tin mới
                </button>
            </div>
        </section>

        {{-- RIGHT STICKY RAIL (Tinh gọn, KHÔNG hiển thị giá trên màn chính — chuyển sang trang riêng) --}}
        <aside class="mayhen_community_right_rail" aria-label="Khu vực và đối tác">
            {{-- Lối vào trang Đối tác riêng --}}
            <div class="mayhen_community_rail_card mayhen_community_partner_invite">
                <div class="mayhen_community_rail_title">Dành cho Đối tác Cưới hỏi</div>
                <p class="mayhen_community_partner_invite_desc">Mở rộng kết nối với các cặp đôi &amp; đơn vị tổ chức tiệc cưới đang tìm dịch vụ gần khu vực của bạn.</p>
                <a href="{{ route('community.partner_plans') }}" class="mayhen_community_ghost_btn mayhen_community_btn_full">
                    Gói Đối tác &amp; Gia hạn
                </a>
            </div>

            {{-- Chọn nhanh khu vực --}}
            <div class="mayhen_community_rail_card">
                <div class="mayhen_community_rail_title_row">
                    <span class="mayhen_community_rail_title">Khu vực hiển thị</span>
                    @auth
                        <a href="{{ route('community.settings') }}" class="mayhen_community_text_btn">Cài đặt vị trí</a>
                    @else
                        <button type="button" class="mayhen_community_text_btn" data-action="use-gps">Định vị GPS</button>
                    @endauth
                </div>
                <div class="mayhen_community_quick_cities">
                    <button type="button" class="mayhen_community_city_chip {{ empty($activeLoc['province_code']) ? 'is-active' : '' }}" data-action="pick-province" data-province="">Toàn quốc</button>
                    @foreach (array_slice($popularProvinces, 0, 7, true) as $pCode => $pInfo)
                        <button type="button"
                                class="mayhen_community_city_chip {{ ($activeLoc['province_code'] ?? '') === $pCode ? 'is-active' : '' }}"
                                data-action="pick-province"
                                data-province="{{ $pCode }}">{{ $pInfo['name'] }}</button>
                    @endforeach
                    <button type="button" class="mayhen_community_city_chip" data-action="open-sheet" data-sheet="location">Tỉnh/TP khác</button>
                </div>
            </div>

            {{-- Tin Nổi Bật / Cần Gấp --}}
            @if (! empty($featuredHighlights))
                <div class="mayhen_community_rail_card">
                    <div class="mayhen_community_rail_title">Nổi bật &amp; Cần gấp</div>
                    <div class="mayhen_community_highlight_list">
                        @foreach ($featuredHighlights as $hl)
                            <a href="{{ $hl['url'] }}" class="mayhen_community_highlight_item">
                                <div class="mayhen_community_highlight_top">
                                    <span>{{ $hl['category_short'] }}</span>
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

            {{-- Giải Đáp Nhanh (khớp 100% FAQPage Schema) --}}
            <div class="mayhen_community_rail_card">
                <div class="mayhen_community_rail_title">Câu hỏi thường gặp</div>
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

    {{-- ================= SLIDE-UP SHEETS / MODALS ================= --}}
    <div class="mayhen_community_backdrop" data-sheet-backdrop hidden></div>

    {{-- Sheet 1: Chọn 34 Tỉnh / Thành Phố & Khoảng Cách GPS --}}
    <div class="mayhen_community_sheet" data-sheet-panel="location" role="dialog" aria-modal="true" aria-label="Chọn khu vực hiển thị" hidden>
        <div class="mayhen_community_sheet_head">
            <h3 class="mayhen_community_sheet_title">Khu vực &amp; khoảng cách</h3>
            <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_community_sheet_body">
            <button type="button" class="mayhen_community_gps_btn" data-action="use-gps">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
                <span>Dùng vị trí GPS hiện tại để ưu tiên tin gần nhất</span>
            </button>

            <div class="mayhen_community_field_group">
                <label class="mayhen_community_label">Bán kính ưu tiên</label>
                <div class="mayhen_community_radius_pills">
                    @foreach ([15, 30, 50, 100, 200] as $rad)
                        <button type="button" class="mayhen_community_radius_btn {{ (int) ($filters['radius'] ?? 50) === $rad ? 'is-active' : '' }}" data-action="pick-radius" data-radius="{{ $rad }}">{{ $rad }} km</button>
                    @endforeach
                </div>
            </div>

            <div class="mayhen_community_field_group">
                <label class="mayhen_community_label" for="cmProvinceSearch">Chọn Tỉnh / Thành phố</label>
                <input type="search" id="cmProvinceSearch" class="mayhen_community_input" placeholder="Tìm nhanh Tỉnh / Thành phố (vd: Hà Nội, TP.HCM, Đà Nẵng...)" data-province-search>
            </div>

            <div class="mayhen_community_province_grid" data-province-list>
                <button type="button" class="mayhen_community_prov_btn {{ empty($activeLoc['province_code']) ? 'is-active' : '' }}" data-action="pick-province" data-province="" data-search-name="toan quoc tat ca">
                    <span class="mayhen_community_prov_name">Toàn quốc</span>
                    <span class="mayhen_community_prov_sub">Mọi khu vực</span>
                </button>
                @foreach ($provinces as $pCode => $pInfo)
                    @php
                        $mergedFrom = is_array($pInfo['merged_from'] ?? null) ? $pInfo['merged_from'] : [];
                        $mergedText = $mergedFrom !== [] ? 'Gồm ' . implode(', ', $mergedFrom) : '';
                        $searchBlob = mb_strtolower($pInfo['name'].' '.implode(' ', $mergedFrom).' '.implode(' ', $pInfo['aliases'] ?? []), 'UTF-8');
                    @endphp
                    <button type="button"
                            class="mayhen_community_prov_btn {{ ($activeLoc['province_code'] ?? '') === $pCode ? 'is-active' : '' }}"
                            data-action="pick-province"
                            data-province="{{ $pCode }}"
                            data-search-name="{{ $searchBlob }}">
                        <span class="mayhen_community_prov_name">{{ $pInfo['name'] }}</span>
                        @if ($mergedText !== '')
                            <span class="mayhen_community_prov_sub">{{ $mergedText }}</span>
                        @endif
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
                    <input type="search" id="cmMobileSearch" name="q" class="mayhen_community_input" value="{{ $filters['q'] }}" placeholder="Vd: bê tráp, thuê rạp cưới, bát đũa...">
                </div>

                <div class="mayhen_community_field_group">
                    <label class="mayhen_community_label">Chế độ hiển thị</label>
                    <div class="mayhen_community_sort_grid">
                        @foreach (['smart' => 'Đề xuất', 'nearby' => 'Gần nhất', 'newest' => 'Mới nhất', 'featured' => 'Nổi bật', 'urgent' => 'Cần gấp'] as $sKey => $sLabel)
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
                    <a href="{{ route('community.my_posts') }}" class="mayhen_community_sheet_link">Tin đăng của tôi</a>
                    <a href="{{ route('community.saved_posts') }}" class="mayhen_community_sheet_link">Bài viết đã lưu</a>
                    <a href="{{ route('community.partner_plans') }}" class="mayhen_community_sheet_link">Gói Đối tác</a>
                    <a href="{{ route('community.settings') }}" class="mayhen_community_sheet_link">Cài đặt vị trí</a>
                </div>
            @endauth
        </div>
    </div>

    {{-- Sheet 0: Hỏi Định Vị Thông Minh (1 lần dùng cả đời / hỏi lại khi sang thiết bị mới) --}}
    <div class="mayhen_community_sheet mayhen_community_loc_prompt" data-sheet-panel="location-prompt" role="dialog" aria-modal="true" aria-label="Thiết lập khu vực hiển thị" hidden>
        <div class="mayhen_community_sheet_head">
            <h3 class="mayhen_community_sheet_title" data-loc-prompt-title>Chọn khu vực ưu tiên của bạn</h3>
            <button type="button" class="mayhen_community_sheet_close" data-action="dismiss-location-prompt" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_community_sheet_body">
            <p class="mayhen_community_loc_prompt_desc" data-loc-prompt-desc>
                Cho phép định vị hoặc chọn Tỉnh/Thành phố để bảng tin ưu tiên đúng tin tuyển bê tráp, nhà rạp và dịch vụ cưới gần bạn nhất. Bạn chỉ cần chọn một lần duy nhất.
            </p>
            <div class="mayhen_community_loc_prompt_actions">
                <button type="button" class="mayhen_community_primary_btn mayhen_community_btn_full" data-action="prompt-use-gps">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
                    <span data-loc-prompt-gps-label>Cho phép định vị tự động (GPS)</span>
                </button>
                <button type="button" class="mayhen_community_ghost_btn mayhen_community_btn_full" data-action="prompt-pick-manual">
                    Chọn Tỉnh / Thành phố thủ công
                </button>
                <button type="button" class="mayhen_community_ghost_btn mayhen_community_btn_full" data-action="prompt-keep-current" data-loc-prompt-keep hidden>
                    Giữ nguyên khu vực đã lưu
                </button>
            </div>
            <div class="mayhen_community_loc_prompt_foot">
                @auth
                    <a href="{{ route('community.settings') }}" class="mayhen_community_text_btn">Tùy chỉnh cố định trong Cài đặt</a>
                @endauth
                <button type="button" class="mayhen_community_text_btn mayhen_community_text_muted" data-action="dismiss-location-prompt">Để sau</button>
            </div>
        </div>
    </div>

    {{-- Sheet 3: Soạn Tin Mới (Hỗ trợ đầy đủ Đối tác 299k/tháng, Plus 5/tháng, Pro 20/tháng, Trả lẻ 10k/20k) --}}
    @auth
        <div class="mayhen_community_sheet mayhen_community_sheet_lg" data-sheet-panel="composer" role="dialog" aria-modal="true" aria-label="Đăng tin cộng đồng" hidden>
            <div class="mayhen_community_sheet_head">
                <div>
                    <h3 class="mayhen_community_sheet_title">Tạo Bài Đăng Mới</h3>
                    <span class="mayhen_community_sheet_sub">
                        {{ $hasIncludedQuota ? 'Tài khoản của bạn đủ quyền xuất bản ngay (kèm tối đa 1 liên kết website).' : 'Chọn hình thức đăng tin phù hợp và hoàn tất trực tiếp.' }}
                    </span>
                </div>
                <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets" aria-label="Đóng">&times;</button>
            </div>
            <div class="mayhen_community_sheet_body">
                <form class="mayhen_community_composer_form" data-composer-form enctype="multipart/form-data">
                    {{-- Lựa chọn gói lẻ 10k / 20k cho tài khoản Miễn phí hoặc đã hết lượt tháng --}}
                    @if (! $hasIncludedQuota)
                        <div class="mayhen_community_tier_picker">
                            <label class="mayhen_community_tier_opt">
                                <input type="radio" name="single_package" value="single_10k" checked data-package-radio>
                                <span>
                                    <strong>Tin cơ bản — 10.000đ</strong>
                                    <small>Không kèm liên kết website ngoài (hiển thị 30 ngày)</small>
                                </span>
                            </label>
                            <label class="mayhen_community_tier_opt">
                                <input type="radio" name="single_package" value="single_20k" data-package-radio>
                                <span>
                                    <strong>Tin kèm 1 link web — 20.000đ</strong>
                                    <small>Gắn tối đa 1 link HTTPS an toàn đã kiểm định</small>
                                </span>
                            </label>
                        </div>
                        <div class="mayhen_community_tier_upsell">
                            <span>Đăng bài thường xuyên mỗi tháng?</span>
                            <a href="{{ route('community.partner_plans') }}" class="mayhen_community_text_btn">
                                Xem Gói Đối tác &amp; Gia hạn &rarr;
                            </a>
                        </div>
                    @endif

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
                        <textarea id="cmContent" name="content" class="mayhen_community_textarea" rows="4" minlength="25" maxlength="3500" placeholder="Mô tả yêu cầu, thời gian, khu vực, số lượng mâm rạp/bát đũa, mức thù lao hoặc ưu đãi..." required></textarea>
                    </div>

                    <div class="mayhen_community_field_group" data-external-url-wrap {{ ! $hasIncludedQuota ? 'hidden' : '' }}>
                        <label class="mayhen_community_label" for="cmExternalUrl">Liên kết website / fanpage (tối đa 1 link HTTPS an toàn)</label>
                        <input type="url" id="cmExternalUrl" name="external_url" class="mayhen_community_input" maxlength="350" placeholder="https://tenmien.vn (không dùng link rút gọn)">
                    </div>

                    <div class="mayhen_community_form_row_2">
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmProvince">Tỉnh / Thành phố *</label>
                            <select id="cmProvince" name="province_code" class="mayhen_community_input" required>
                                <option value="">-- Chọn Tỉnh / Thành phố --</option>
                                @foreach ($provinces as $pCode => $pInfo)
                                    @php
                                        $mFrom = is_array($pInfo['merged_from'] ?? null) ? $pInfo['merged_from'] : [];
                                        $optLabel = $pInfo['name'].($mFrom !== [] ? ' (gồm '.implode(', ', $mFrom).')' : '');
                                    @endphp
                                    <option value="{{ $pCode }}" {{ ($activeLoc['province_code'] ?? '') === $pCode ? 'selected' : '' }}>{{ $optLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mayhen_community_field_group">
                            <label class="mayhen_community_label" for="cmDistrict">Quận / Huyện / Phường</label>
                            <input type="text" id="cmDistrict" name="district_name" class="mayhen_community_input" maxlength="100" placeholder="Vd: Cầu Giấy, Thủ Đức, Biên Hòa...">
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
                        <div class="mayhen_community_upload_head">
                            <label class="mayhen_community_label" for="cmImages">Hình ảnh đính kèm (tối đa {{ $maxImages }} ảnh)</label>
                            <div class="mayhen_community_upload_head_acts">
                                <span class="mayhen_community_upload_counter" data-composer-photo-count>0 / {{ $maxImages }} ảnh</span>
                                <button type="button" class="mayhen_community_text_btn" data-action="clear-composer-photos" data-composer-clear-btn hidden>Xóa hết</button>
                            </div>
                        </div>

                        <input type="file" id="cmImages" name="images[]" class="mayhen_community_file_input_sr" accept="image/jpeg,image/png,image/webp" multiple data-composer-files>

                        <div class="mayhen_community_dropzone" data-composer-dropzone tabindex="0" role="button" aria-label="Chọn hoặc kéo thả ảnh bài viết">
                            <span class="mayhen_community_dropzone_ico" aria-hidden="true">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            </span>
                            <strong class="mayhen_community_dropzone_title">Thêm ảnh thực tế vào bài viết</strong>
                            <span class="mayhen_community_dropzone_sub">Bấm chọn nhiều ảnh, kéo thả hoặc dán ảnh (Ctrl+V) &bull; JPG, PNG, WebP (tối đa 6MB/ảnh)</span>
                        </div>

                        <div class="mayhen_community_composer_collage_wrap" data-composer-collage-wrap hidden>
                            <div class="mayhen_community_media_grid" data-composer-collage></div>
                            <div class="mayhen_community_composer_thumbs" data-composer-thumbs></div>
                        </div>
                    </div>

                    <label class="mayhen_community_checkbox_row">
                        <input type="checkbox" name="is_urgent" value="1">
                        <span>Đánh dấu <strong>Cần gấp</strong> để ưu tiên khu vực gần nhất</span>
                    </label>

                    <div class="mayhen_community_form_error" data-composer-error hidden></div>

                    <div class="mayhen_community_composer_submit_bar">
                        <div class="mayhen_community_fee_summary" data-composer-fee-summary>
                            @if ($hasIncludedQuota)
                                <span>Trừ vào quyền gói hiện có</span>
                                <strong>0đ — Xuất bản ngay</strong>
                            @else
                                <span>Phí đăng bài lẻ</span>
                                <strong data-single-fee-label>10.000đ</strong>
                            @endif
                        </div>
                        <button type="submit" class="mayhen_community_primary_btn" data-composer-submit>
                            {{ $hasIncludedQuota ? 'Xuất bản bài viết ngay' : 'Tiếp tục thanh toán VietQR' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endauth

    {{-- Sheet 4: Chia Sẻ --}}
    <div class="mayhen_community_sheet" data-sheet-panel="share" role="dialog" aria-modal="true" aria-label="Chia sẻ bài viết" hidden>
        <div class="mayhen_community_sheet_head">
            <h3 class="mayhen_community_sheet_title">Chia sẻ tin này</h3>
            <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets" aria-label="Đóng">&times;</button>
        </div>
        <div class="mayhen_community_sheet_body">
            <p class="mayhen_community_share_title" data-share-title></p>
            <div class="mayhen_community_share_grid">
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="copy_link">Sao chép liên kết</button>
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="zalo">Chia sẻ Zalo</button>
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="facebook">Chia sẻ Facebook</button>
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="native">Ứng dụng khác</button>
            </div>
        </div>
    </div>

    {{-- Sheet 5: Báo Cáo Vi Phạm --}}
    <div class="mayhen_community_sheet" data-sheet-panel="report" role="dialog" aria-modal="true" aria-label="Báo cáo vi phạm" hidden>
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
                    <textarea id="cmReportDetail" name="details" class="mayhen_community_textarea" rows="3" maxlength="450" placeholder="Cung cấp thông tin giúp ban quản trị xác minh..."></textarea>
                </div>
                <div class="mayhen_community_sheet_footer_btns">
                    <button type="button" class="mayhen_community_ghost_btn" data-action="close-sheets">Hủy</button>
                    <button type="submit" class="mayhen_community_primary_btn">Gửi báo cáo</button>
                </div>
            </form>
        </div>
    </div>

    @include('client.components.community.lightbox')

    <div class="mayhen_community_toast" data-toast role="status" aria-live="polite" hidden></div>
</div>

<script type="application/json" id="mayhenCommunityConfig">{!! json_encode($clientConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/community.js') }}"></script>
@endpush

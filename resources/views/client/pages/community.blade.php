@extends('client.layouts.community')

@section('title', 'Cộng Đồng Đối Tác Cưới Hỏi — Tìm Người Bê Tráp, Thuê Rạp Cưới, Bát Đũa')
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
    $partnerFeeFmt = number_format((int) ($stats['partner_monthly_vnd'] ?? 299000), 0, ',', '.').'đ';
    $popularProvinces = array_filter($provinces, static fn (array $p): bool => ! empty($p['popular']));
    $initialIds = array_map(static fn (array $c): int => (int) $c['id'], $feed['posts'] ?? []);
    $hasIncludedQuota = ! empty($quota['can_publish_now']);
    $maxImages = (int) config('community.max_images_per_post', 12);
    $clientConfig = [
        'isAuth' => auth()->check(),
        'canCreatePost' => (bool) $canCreatePost,
        'hasIncludedQuota' => $hasIncludedQuota,
        'maxImages' => $maxImages,
        'debounceMs' => (int) config('community.interaction_shield.client_debounce_ms', 2000),
        'loginUrl' => route('login', ['redirect' => request()->fullUrl()]),
        'partnerSubscribeUrl' => route('community.partner_subscribe'),
        'feedUrl' => route('community.feed'),
        'storePostUrl' => route('community.posts.store'),
        'locationUrl' => route('community.viewer_location'),
        'basePostUrl' => url('/community/posts'),
        'baseCommentUrl' => url('/community/comments'),
        'initialIds' => $initialIds,
        'hasMore' => (bool) ($feed['has_more'] ?? false),
        'filters' => $filters,
        'activeLocation' => $activeLoc,
    ];
@endphp

<div class="mayhen_community_page" id="mayhenCommunityRoot">
    {{-- Mobile-First Compact Sticky Quick Bar (Tận dụng tối đa không gian màn hình nhỏ) --}}
    <div class="mayhen_community_mobile_bar" role="region" aria-label="Điều khiển nhanh">
        <div class="mayhen_community_mobile_bar_top">
            <button type="button" class="mayhen_community_mchip" data-action="open-sheet" data-sheet="location">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                <span data-active-location-label>{{ $activeLoc['province_name'] }}</span>
                <svg width="11" height="11" viewBox="0 0 12 12" fill="none" aria-hidden="true"><path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            </button>

            <div class="mayhen_community_mobile_bar_actions">
                <button type="button" class="mayhen_community_micon_btn {{ ($filters['q'] !== '' || $filters['post_type'] !== '' || $filters['sort'] !== 'smart') ? 'is-active' : '' }}" data-action="open-sheet" data-sheet="filter" aria-label="Tìm kiếm và lọc">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </button>
                @auth
                    <a href="{{ route('community.saved_posts') }}" class="mayhen_community_micon_btn" aria-label="Bài đã lưu" title="Đã lưu">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                    </a>
                    <button type="button" class="mayhen_community_mchip mayhen_community_mchip_cta" data-action="open-sheet" data-sheet="composer">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Đăng bài</span>
                    </button>
                @else
                    <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_community_mchip mayhen_community_mchip_cta">
                        <span>Đăng bài</span>
                    </a>
                @endauth
            </div>
        </div>

        <div class="mayhen_community_mobile_cats" role="tablist" aria-label="Danh mục dịch vụ">
            <button type="button" class="mayhen_community_cat_pill {{ $filters['category'] === '' ? 'is-active' : '' }}" data-action="filter-category" data-category="">Tất cả</button>
            @foreach ($categories as $catKey => $catMeta)
                <button type="button" class="mayhen_community_cat_pill {{ $filters['category'] === $catKey ? 'is-active' : '' }}" data-action="filter-category" data-category="{{ $catKey }}">{{ $catMeta['short'] }}</button>
            @endforeach
        </div>
    </div>

    {{-- Clean 3-Column Facebook-Style Shell --}}
    <div class="mayhen_community_shell">
        {{-- LEFT STICKY RAIL --}}
        <aside class="mayhen_community_left_rail" aria-label="Điều hướng cộng đồng">
            <div class="mayhen_community_rail_card">
                <h1 class="mayhen_community_h1">Cộng Đồng Đối Tác Cưới Hỏi</h1>
                <p class="mayhen_community_lead_sub">Kết nối tìm người bê tráp, thuê rạp cưới, bát đũa &amp; dịch vụ tiệc cưới 34 tỉnh/thành.</p>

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
            {{-- Facebook-Style Quick Composer --}}
            <div class="mayhen_community_composer_card">
                <div class="mayhen_community_composer_top">
                    @php
                        $composerName = $viewer?->partner?->business_name ?: ($viewer?->name ?: 'Bạn');
                        $composerInitial = mb_strtoupper(mb_substr(trim($composerName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'M';
                    @endphp
                    <span class="mayhen_community_avatar mayhen_community_avatar_sm" aria-hidden="true">{{ $composerInitial }}</span>
                    @auth
                        <button type="button" class="mayhen_community_composer_prompt" data-action="open-sheet" data-sheet="composer">
                            Bạn cần tìm đội bê tráp, thuê rạp cưới, bát đũa hay giới thiệu dịch vụ?
                        </button>
                    @else
                        <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_community_composer_prompt">
                            Đăng nhập để đăng bài (chỉ từ 10k) hoặc tương tác cùng cộng đồng...
                        </a>
                    @endauth
                </div>

                @auth
                    <div class="mayhen_community_quota_strip">
                        <span class="mayhen_community_quota_text">{{ $quota['active_mode_label'] }}</span>
                        @if (empty($quota['has_partner_monthly']))
                            <button type="button" class="mayhen_community_quota_upgrade" data-action="subscribe-partner">
                                Đối tác {{ $partnerFeeFmt }}/tháng
                            </button>
                        @endif
                    </div>
                @endauth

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

        {{-- RIGHT STICKY RAIL --}}
        <aside class="mayhen_community_right_rail" aria-label="Khu vực và gói đăng tin">
            {{-- Quyền lợi & Gói Đăng Tin Rõ Ràng --}}
            <div class="mayhen_community_rail_card mayhen_community_plan_card">
                <div class="mayhen_community_plan_head">
                    <span class="mayhen_community_plan_kicker">Gói Đối tác Tháng</span>
                    <div class="mayhen_community_plan_price">{{ $partnerFeeFmt }}<span> / 30 ngày</span></div>
                </div>
                <ul class="mayhen_community_plan_list">
                    <li><strong>Đăng không giới hạn bài</strong> trong suốt 30 ngày</li>
                    <li>Kèm <strong>1 liên kết website an toàn</strong> &amp; huy hiệu Đối tác</li>
                    <li>Tài khoản <strong>Plus: 5 bài/tháng</strong> &bull; <strong>Pro: 20 bài/tháng</strong> (kèm 1 link)</li>
                    <li>Đăng lẻ: <strong>10k</strong> (không link) &bull; <strong>20k</strong> (kèm 1 link)</li>
                </ul>
                @auth
                    <button type="button" class="mayhen_community_primary_btn mayhen_community_btn_full" data-action="subscribe-partner">
                        {{ ! empty($quota['has_partner_monthly']) ? 'Gia hạn thêm 30 ngày (299k)' : 'Đăng ký Đối tác 299k/tháng' }}
                    </button>
                @else
                    <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_community_primary_btn mayhen_community_btn_full">
                        Đăng nhập để đăng tin
                    </a>
                @endauth
            </div>

            {{-- Chọn nhanh khu vực 34 tỉnh/TP --}}
            <div class="mayhen_community_rail_card">
                <div class="mayhen_community_rail_title_row">
                    <span class="mayhen_community_rail_title">Khu vực</span>
                    <button type="button" class="mayhen_community_text_btn" data-action="use-gps">Định vị GPS</button>
                </div>
                <div class="mayhen_community_quick_cities">
                    <button type="button" class="mayhen_community_city_chip {{ empty($activeLoc['province_code']) ? 'is-active' : '' }}" data-action="pick-province" data-province="">Toàn quốc</button>
                    @foreach (array_slice($popularProvinces, 0, 7, true) as $pCode => $pInfo)
                        <button type="button"
                                class="mayhen_community_city_chip {{ ($activeLoc['province_code'] ?? '') === $pCode ? 'is-active' : '' }}"
                                data-action="pick-province"
                                data-province="{{ $pCode }}">{{ $pInfo['name'] }}</button>
                    @endforeach
                    <button type="button" class="mayhen_community_city_chip" data-action="open-sheet" data-sheet="location">+34 tỉnh/TP</button>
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
                <label class="mayhen_community_label" for="cmProvinceSearch">Chọn Tỉnh / Thành phố (34 đơn vị mới — tìm được cả tên cũ)</label>
                <input type="search" id="cmProvinceSearch" class="mayhen_community_input" placeholder="Gõ tên mới hoặc cũ (vd: Hà Nội, Bình Dương, Hải Dương, Nam Định...)" data-province-search>
            </div>

            <div class="mayhen_community_province_grid" data-province-list>
                <button type="button" class="mayhen_community_prov_btn {{ empty($activeLoc['province_code']) ? 'is-active' : '' }}" data-action="pick-province" data-province="" data-search-name="toan quoc tat ca">
                    <span class="mayhen_community_prov_name">Toàn quốc</span>
                    <span class="mayhen_community_prov_sub">Tất cả 34 tỉnh/TP</span>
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
                </div>
            @endauth
        </div>
    </div>

    {{-- Sheet 3: Soạn Tin Mới (Hỗ trợ đầy đủ Đối tác 299k/tháng, Plus 5/tháng, Pro 20/tháng, Trả lẻ 10k/20k) --}}
    @auth
        <div class="mayhen_community_sheet mayhen_community_sheet_lg" data-sheet-panel="composer" role="dialog" aria-modal="true" aria-label="Đăng tin cộng đồng" hidden>
            <div class="mayhen_community_sheet_head">
                <div>
                    <h3 class="mayhen_community_sheet_title">Tạo Bài Đăng Mới</h3>
                    <span class="mayhen_community_sheet_sub">{{ $quota['active_mode_label'] }}</span>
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
                            <span>Đăng nhiều bài mỗi tháng?</span>
                            <button type="button" class="mayhen_community_text_btn" data-action="subscribe-partner">
                                Dùng Gói Đối tác 299.000đ/tháng (Không giới hạn bài) &rarr;
                            </button>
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
                                <option value="">-- Chọn tỉnh/thành (34 đơn vị mới) --</option>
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
                            <label class="mayhen_community_label" for="cmImages">Hình ảnh bài viết (tối đa {{ $maxImages }} ảnh &bull; tự ghép lưới kiểu Facebook)</label>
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

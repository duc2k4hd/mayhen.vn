@extends('client.layouts.community')

@php
    $pageTitle = ! empty($focusedReel)
        ? $focusedReel['title'] . ' — Reels Khoảnh Khắc Cưới'
        : 'Reels Khoảnh Khắc Cưới — Video Cưới Ngắn & Ảnh Cưới Đẹp';
    $pageDesc = ! empty($focusedReel)
        ? \Illuminate\Support\Str::limit(strip_tags((string) ($focusedReel['caption'] ?: $focusedReel['title'])), 155)
        : 'Khám phá khoảnh khắc cưới chân thật: video cưới ngắn dưới 1 phút, bộ ảnh cưới pre-wedding, phóng sự cưới, trang trí gia tiên và hậu trường ngày cưới trên Mây Hẹn.';
@endphp

@section('title', $pageTitle)
@section('meta_description', $pageDesc)
@section('meta_keywords', 'reels cưới, video cưới ngắn, ảnh cưới đẹp, khoảnh khắc cưới, phóng sự cưới, pre-wedding, trang trí gia tiên, mây hẹn')
@section('robots', $robotsDirective)
@section('canonical', $canonicalUrl)
@if (! empty($focusedReel['poster_url']))
    @section('og_image', $focusedReel['poster_url'])
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/reels.css') }}">
@endpush

@if (! empty($schemaGraph))
    @push('structured_data')
        <script type="application/ld+json">{!! json_encode($schemaGraph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endpush
@endif

@section('content')
@php
    $initialIds = array_map(static fn (array $r): int => (int) $r['id'], $reels ?? []);
    $maxPhotos = (int) config('reels.max_photos_per_reel', 6);
    $maxSec = (int) config('reels.max_video_duration_seconds', 60);
    $reelsConfig = [
        'isAuth' => auth()->check(),
        'loginUrl' => route('login', ['redirect' => request()->fullUrl()]),
        'partnerPlansUrl' => route('community.partner_plans'),
        'pricingUrl' => route('pricing'),
        'feedUrl' => route('reels.feed'),
        'storeUrl' => route('reels.store'),
        'baseReelUrl' => url('/reels/items'),
        'baseCommentUrl' => url('/reels/comments'),
        'debounceMs' => 2000,
        'maxVideoSeconds' => $maxSec,
        'maxPhotos' => $maxPhotos,
        'quota' => $reelQuota,
        'initialIds' => $initialIds,
        'hasMore' => (bool) ($hasMore ?? false),
        'filters' => $filters,
        'reels' => $reels,
    ];
@endphp

<div class="mayhen_reels_app" id="mayhenReelsRoot">
    {{-- Left Subtle Sidebar on Wide Desktop (Giống Facebook Reels Desktop — gọn gàng không lèo loẹt) --}}
    <aside class="mayhen_reels_sidebar" aria-label="Lọc Reels Khoảnh khắc cưới">
        <div class="mayhen_reels_side_head">
            <h1 class="mayhen_reels_h1">Reels Cưới Hỏi</h1>
            <p class="mayhen_reels_side_sub">Khoe khoảnh khắc ảnh cưới &amp; video cưới ngắn dưới 1 phút.</p>
        </div>

        @auth
            <button type="button" class="mayhen_reels_create_cta" data-action="open-reel-composer">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                <span>Đăng ảnh / Video cưới</span>
            </button>
        @else
            <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_reels_create_cta">
                <span>Đăng nhập để chia sẻ</span>
            </a>
        @endauth

        <div class="mayhen_reels_side_group">
            <div class="mayhen_reels_side_label">Định dạng</div>
            <div class="mayhen_reels_type_pills">
                <button type="button" class="mayhen_reels_pill {{ $filters['media_type'] === '' ? 'is-active' : '' }}" data-action="filter-media" data-media="">Tất cả</button>
                <button type="button" class="mayhen_reels_pill {{ $filters['media_type'] === 'video' ? 'is-active' : '' }}" data-action="filter-media" data-media="video">Video &lt; 1p</button>
                <button type="button" class="mayhen_reels_pill {{ $filters['media_type'] === 'photo' ? 'is-active' : '' }}" data-action="filter-media" data-media="photo">Ảnh cưới</button>
            </div>
        </div>

        <div class="mayhen_reels_side_group">
            <div class="mayhen_reels_side_label">Chủ đề</div>
            <div class="mayhen_reels_cat_list">
                <button type="button" class="mayhen_reels_cat_btn {{ $filters['category'] === '' ? 'is-active' : '' }}" data-action="filter-cat" data-category="">Tất cả khoảnh khắc</button>
                @foreach ($categories as $cKey => $cMeta)
                    <button type="button" class="mayhen_reels_cat_btn {{ $filters['category'] === $cKey ? 'is-active' : '' }}" data-action="filter-cat" data-category="{{ $cKey }}">{{ $cMeta['label'] }}</button>
                @endforeach
            </div>
        </div>

        @auth
            <div class="mayhen_reels_side_links">
                <a href="{{ route('reels.my_reels') }}" class="mayhen_reels_side_link">Reels của tôi</a>
                <a href="{{ route('reels.saved_reels') }}" class="mayhen_reels_side_link">Reels đã lưu</a>
                <a href="{{ route('community.index') }}" class="mayhen_reels_side_link">Bảng tin Cộng đồng</a>
            </div>
        @endauth
    </aside>

    {{-- Center Immersive Vertical Snap-Scroll Reels Stage --}}
    <section class="mayhen_reels_stage_col" aria-label="Luồng Reels dọc">
        {{-- Mobile Overlay Quick Filter Bar (Siêu gọn đè nhẹ phía trên video) --}}
        <div class="mayhen_reels_mobile_top">
            <div class="mayhen_reels_mobile_pills">
                <button type="button" class="mayhen_reels_mpill {{ $filters['media_type'] === '' && $filters['category'] === '' ? 'is-active' : '' }}" data-action="filter-media" data-media="">Tất cả</button>
                <button type="button" class="mayhen_reels_mpill {{ $filters['media_type'] === 'video' ? 'is-active' : '' }}" data-action="filter-media" data-media="video">Video</button>
                <button type="button" class="mayhen_reels_mpill {{ $filters['media_type'] === 'photo' ? 'is-active' : '' }}" data-action="filter-media" data-media="photo">Ảnh cưới</button>
                @foreach ($categories as $cKey => $cMeta)
                    <button type="button" class="mayhen_reels_mpill {{ $filters['category'] === $cKey ? 'is-active' : '' }}" data-action="filter-cat" data-category="{{ $cKey }}">{{ $cMeta['short'] }}</button>
                @endforeach
            </div>
        </div>

        {{-- Vertical Snap-Scroll Feed --}}
        <div class="mayhen_reels_scroller" data-reels-scroller>
            @forelse ($reels as $idx => $reel)
                @php
                    $author = $reel['author'] ?? [];
                    $stats = $reel['stats'] ?? [];
                    $viewerState = $reel['viewer'] ?? [];
                    $photos = is_array($reel['photos'] ?? null) ? $reel['photos'] : [];
                    $isVideo = ($reel['media_type'] ?? 'photo') === 'video' && ! empty($reel['video_url']);
                @endphp
                <article class="mayhen_reels_slide"
                         data-reel-slide
                         data-reel-id="{{ $reel['id'] }}"
                         data-reel-uuid="{{ $reel['uuid'] }}"
                         data-reel-slug="{{ $reel['slug'] }}"
                         data-reel-url="{{ $reel['url'] }}"
                         data-reel-title="{{ $reel['title'] }}"
                         data-media-type="{{ $isVideo ? 'video' : 'photo' }}"
                         data-synced-liked="{{ ! empty($viewerState['liked']) ? '1' : '0' }}"
                         data-synced-saved="{{ ! empty($viewerState['saved']) ? '1' : '0' }}"
                         data-base-likes="{{ (int) ($stats['likes'] ?? 0) }}">
                    <div class="mayhen_reels_player_wrap">
                        {{-- 9:16 Viewport Frame --}}
                        <div class="mayhen_reels_frame" data-reel-frame>
                            @if ($isVideo)
                                <video class="mayhen_reels_video"
                                       src="{{ $reel['video_url'] }}"
                                       @if (! empty($reel['poster_url'])) poster="{{ $reel['poster_url'] }}" @endif
                                       playsinline
                                       loop
                                       muted
                                       preload="{{ $idx === 0 ? 'auto' : 'metadata' }}"
                                       data-reel-video></video>
                                <div class="mayhen_reels_play_flash" data-reel-play-flash aria-hidden="true">
                                    <svg width="42" height="42" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                                </div>
                                <div class="mayhen_reels_progress_track" aria-hidden="true">
                                    <div class="mayhen_reels_progress_fill" data-reel-progress></div>
                                </div>
                            @else
                                <div class="mayhen_reels_carousel" data-reel-carousel data-slide-index="0" data-slide-total="{{ count($photos) }}">
                                    <div class="mayhen_reels_carousel_track" data-carousel-track>
                                        @foreach ($photos as $pIdx => $pUrl)
                                            <div class="mayhen_reels_carousel_item">
                                                <img src="{{ $pUrl }}" alt="{{ $reel['title'] }} - ảnh {{ $pIdx + 1 }}" loading="{{ $idx === 0 && $pIdx === 0 ? 'eager' : 'lazy' }}">
                                            </div>
                                        @endforeach
                                    </div>
                                    @if (count($photos) > 1)
                                        <button type="button" class="mayhen_reels_cnav mayhen_reels_cnav_prev" data-action="carousel-step" data-dir="-1" aria-label="Ảnh trước">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                                        </button>
                                        <button type="button" class="mayhen_reels_cnav mayhen_reels_cnav_next" data-action="carousel-step" data-dir="1" aria-label="Ảnh tiếp theo">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                                        </button>
                                        <div class="mayhen_reels_cdots" data-carousel-dots>
                                            @foreach ($photos as $pIdx => $_)
                                                <span class="mayhen_reels_cdot {{ $pIdx === 0 ? 'is-active' : '' }}"></span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- Top Badges inside Frame --}}
                            <div class="mayhen_reels_top_badges">
                                <span class="mayhen_reels_cat_badge">{{ $reel['category_short'] }}</span>
                                @if ($isVideo && ! empty($reel['duration_label']))
                                    <span class="mayhen_reels_dur_badge">{{ $reel['duration_label'] }}</span>
                                @elseif (! $isVideo && count($photos) > 1)
                                    <span class="mayhen_reels_dur_badge" data-carousel-badge>1 / {{ count($photos) }}</span>
                                @endif
                            </div>

                            {{-- Top-Right Quick Controls (Mute for Video) --}}
                            @if ($isVideo)
                                <button type="button" class="mayhen_reels_mute_btn" data-action="toggle-mute" aria-label="Bật hoặc tắt tiếng">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" data-mute-ico aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/></svg>
                                </button>
                            @endif

                            {{-- Bottom Scrim + Author & Caption Overlay --}}
                            <div class="mayhen_reels_overlay">
                                <div class="mayhen_reels_author_row">
                                    <span class="mayhen_reels_avatar">
                                        @if (! empty($author['avatar']))
                                            <img src="{{ $author['avatar'] }}" alt="{{ $author['name'] ?? '' }}" width="36" height="36" loading="lazy">
                                        @else
                                            <span>{{ $author['initial'] ?? 'M' }}</span>
                                        @endif
                                    </span>
                                    <div class="mayhen_reels_author_meta">
                                        <div class="mayhen_reels_author_line">
                                            @if (! empty($author['profile_url']))
                                                <a href="{{ $author['profile_url'] }}" class="mayhen_reels_author_name">{{ $author['name'] }}</a>
                                            @else
                                                <span class="mayhen_reels_author_name">{{ $author['name'] ?? 'Thành viên' }}</span>
                                            @endif
                                            @if (! empty($author['verified']))
                                                <span class="mayhen_reels_verified" title="Đối tác xác thực">✓</span>
                                            @endif
                                        </div>
                                        <span class="mayhen_reels_submeta">
                                            {{ $reel['published_human'] ?? 'Mới đăng' }}
                                            @if (! empty($reel['province_name']))
                                                &middot; {{ $reel['province_name'] }}
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                <h2 class="mayhen_reels_title">{{ $reel['title'] }}</h2>
                                @if (! empty($reel['caption']))
                                    <p class="mayhen_reels_caption" data-reel-caption>{{ $reel['caption'] }}</p>
                                @endif
                            </div>
                        </div>

                        {{-- Right-Side Facebook Reels Floating Action Rail --}}
                        <div class="mayhen_reels_actions">
                            <button type="button"
                                    class="mayhen_reels_act_btn {{ ! empty($viewerState['liked']) ? 'is-liked' : '' }}"
                                    data-action="toggle-like"
                                    data-current-liked="{{ ! empty($viewerState['liked']) ? '1' : '0' }}"
                                    aria-label="Thích">
                                <span class="mayhen_reels_act_circle">
                                    <svg width="21" height="21" viewBox="0 0 24 24" fill="{{ ! empty($viewerState['liked']) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                                </span>
                                <span class="mayhen_reels_act_count" data-stat-likes>{{ (int) ($stats['likes'] ?? 0) }}</span>
                            </button>

                            <button type="button" class="mayhen_reels_act_btn" data-action="open-comments" aria-label="Bình luận">
                                <span class="mayhen_reels_act_circle">
                                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                </span>
                                <span class="mayhen_reels_act_count" data-stat-comments>{{ (int) ($stats['comments'] ?? 0) }}</span>
                            </button>

                            <button type="button" class="mayhen_reels_act_btn" data-action="share-reel" aria-label="Chia sẻ">
                                <span class="mayhen_reels_act_circle">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                                </span>
                                <span class="mayhen_reels_act_count" data-stat-shares>{{ (int) ($stats['shares'] ?? 0) }}</span>
                            </button>

                            <button type="button"
                                    class="mayhen_reels_act_btn {{ ! empty($viewerState['saved']) ? 'is-saved' : '' }}"
                                    data-action="toggle-save"
                                    data-current-saved="{{ ! empty($viewerState['saved']) ? '1' : '0' }}"
                                    aria-label="Lưu">
                                <span class="mayhen_reels_act_circle">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="{{ ! empty($viewerState['saved']) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                                </span>
                                <span class="mayhen_reels_act_count" data-save-text>{{ ! empty($viewerState['saved']) ? 'Đã lưu' : 'Lưu' }}</span>
                            </button>

                            @if (! empty($viewerState['can_delete']))
                                <button type="button" class="mayhen_reels_act_btn mayhen_reels_act_danger" data-action="delete-reel" aria-label="Xóa Reel" title="Xóa Reel">
                                    <span class="mayhen_reels_act_circle">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                    </span>
                                </button>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="mayhen_reels_empty">
                    <h2>Chưa có khoảnh khắc cưới nào trong mục này</h2>
                    <p>Hãy là người đầu tiên chia sẻ bộ ảnh cưới đẹp hoặc thước phim ngắn dưới 1 phút!</p>
                    @auth
                        <button type="button" class="mayhen_community_primary_btn" data-action="open-reel-composer">Đăng Reel ngay</button>
                    @else
                        <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_community_primary_btn">Đăng nhập để chia sẻ</a>
                    @endauth
                </div>
            @endforelse
        </div>

        {{-- Desktop Up / Down Floating Stepper (Giống Facebook Reels) --}}
        <div class="mayhen_reels_nav_arrows" aria-label="Chuyển Reel">
            <button type="button" class="mayhen_reels_nav_btn" data-action="step-reel" data-dir="-1" aria-label="Reel trước">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>
            </button>
            <button type="button" class="mayhen_reels_nav_btn" data-action="step-reel" data-dir="1" aria-label="Reel tiếp theo">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
        </div>
    </section>

    {{-- Slide-Out Comments Drawer (Side Panel on Desktop, Bottom Sheet on Mobile) --}}
    <aside class="mayhen_reels_comments_drawer" data-comments-drawer hidden aria-label="Bình luận Reel">
        <header class="mayhen_reels_drawer_head">
            <div>
                <h3>Bình luận</h3>
                <span data-drawer-title></span>
            </div>
            <button type="button" class="mayhen_community_sheet_close" data-action="close-comments" aria-label="Đóng">&times;</button>
        </header>
        <div class="mayhen_reels_drawer_list" data-drawer-list></div>
        @auth
            <form class="mayhen_reels_drawer_form" data-reel-comment-form>
                <input type="text" name="body" class="mayhen_community_comment_input" placeholder="Gửi lời chúc hoặc bình luận về khoảnh khắc này..." maxlength="600" autocomplete="off" required>
                <button type="submit" class="mayhen_community_comment_send">Gửi</button>
            </form>
        @else
            <div class="mayhen_reels_drawer_login">
                <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}">Đăng nhập</a> để bình luận cùng cộng đồng.
            </div>
        @endauth
    </aside>

    {{-- Upload Reel Modal (Video < 60s | Ảnh cưới 1–6 tấm) --}}
    <div class="mayhen_community_backdrop" data-reel-backdrop hidden></div>

    @auth
        <div class="mayhen_community_sheet mayhen_community_sheet_lg" data-reel-composer hidden role="dialog" aria-modal="true" aria-label="Đăng ảnh hoặc video cưới lên Reels">
            <div class="mayhen_community_sheet_head">
                <div>
                    <h3 class="mayhen_community_sheet_title">Đăng Khoảnh Khắc Cưới</h3>
                    <span class="mayhen_community_sheet_sub" data-reel-quota-label>{{ $reelQuota['video_quota_label'] ?? '' }}</span>
                </div>
                <button type="button" class="mayhen_community_sheet_close" data-action="close-reel-composer" aria-label="Đóng">&times;</button>
            </div>
            <div class="mayhen_community_sheet_body">
                <form class="mayhen_reels_upload_form" data-reel-upload-form enctype="multipart/form-data">
                    <input type="hidden" name="media_type" value="{{ ! empty($reelQuota['can_upload_video']) ? 'video' : 'photo' }}" data-reel-type-input>
                    <input type="hidden" name="duration_seconds" value="" data-reel-duration-input>

                    <div class="mayhen_community_story_mode_tabs" role="tablist">
                        <button type="button" class="mayhen_community_story_mode_btn {{ ! empty($reelQuota['can_upload_video']) ? 'is-active' : '' }}" data-action="switch-reel-mode" data-mode="video">Video cưới (&lt; 1 phút)</button>
                        <button type="button" class="mayhen_community_story_mode_btn {{ empty($reelQuota['can_upload_video']) ? 'is-active' : '' }}" data-action="switch-reel-mode" data-mode="photo">Bộ ảnh cưới (1–{{ $maxPhotos }} ảnh)</button>
                    </div>

                    {{-- Upgrade notice shown when switching to Video mode without remaining video quota --}}
                    <div class="mayhen_reels_upgrade_hint" data-reel-video-lock hidden>
                        <p>Đăng video cưới ngắn dưới 1 phút dành cho tài khoản <strong>Plus</strong> (10 video/tháng), <strong>Pro</strong> (30 video/tháng) hoặc <strong>Gói Đối tác</strong>.</p>
                        <div class="mayhen_reels_upgrade_links">
                            <a href="{{ route('community.partner_plans') }}" class="mayhen_community_primary_btn mayhen_community_btn_sm">Gói Đối tác</a>
                            <a href="{{ route('pricing') }}" class="mayhen_community_ghost_btn mayhen_community_btn_sm">Xem gói Plus / Pro</a>
                        </div>
                    </div>

                    <div class="mayhen_reels_builder_grid">
                        {{-- Live 9:16 Preview --}}
                        <div class="mayhen_reels_preview_box" data-reel-preview-box>
                            <video class="mayhen_reels_preview_video" data-reel-preview-video muted playsinline loop hidden></video>
                            <img src="" alt="Xem trước ảnh cưới" class="mayhen_reels_preview_img" data-reel-preview-img hidden>
                            <div class="mayhen_reels_preview_empty" data-reel-preview-empty>
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="4"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                                <span>Xem trước 9:16</span>
                            </div>
                            <span class="mayhen_reels_preview_badge" data-reel-preview-badge hidden></span>
                        </div>

                        <div class="mayhen_reels_builder_fields">
                            <div class="mayhen_community_field_group" data-reel-video-field {{ empty($reelQuota['can_upload_video']) ? 'hidden' : '' }}>
                                <label class="mayhen_community_label" for="rlVideo">Chọn video cưới (MP4 / WebM / MOV • tối đa {{ $maxSec }} giây, ≤ 50MB) *</label>
                                <input type="file" id="rlVideo" name="video" accept="video/mp4,video/webm,video/quicktime" class="mayhen_community_input" data-reel-video-input>
                            </div>

                            <div class="mayhen_community_field_group" data-reel-poster-field {{ empty($reelQuota['can_upload_video']) ? 'hidden' : '' }}>
                                <label class="mayhen_community_label" for="rlPoster">Ảnh bìa video (tùy chọn)</label>
                                <input type="file" id="rlPoster" name="poster" accept="image/jpeg,image/png,image/webp" class="mayhen_community_input">
                            </div>

                            <div class="mayhen_community_field_group" data-reel-photo-field {{ ! empty($reelQuota['can_upload_video']) ? 'hidden' : '' }}>
                                <label class="mayhen_community_label" for="rlPhotos">Chọn ảnh cưới đẹp (1–{{ $maxPhotos }} ảnh, JPG/PNG/WebP) *</label>
                                <input type="file" id="rlPhotos" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="mayhen_community_input" data-reel-photos-input>
                            </div>

                            <div class="mayhen_community_form_row_2">
                                <div class="mayhen_community_field_group">
                                    <label class="mayhen_community_label" for="rlCategory">Chủ đề *</label>
                                    <select id="rlCategory" name="category" class="mayhen_community_input" required>
                                        @foreach ($categories as $cKey => $cMeta)
                                            <option value="{{ $cKey }}">{{ $cMeta['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mayhen_community_field_group">
                                    <label class="mayhen_community_label" for="rlProvince">Khu vực</label>
                                    <select id="rlProvince" name="province_code" class="mayhen_community_input">
                                        <option value="">Toàn quốc</option>
                                        @foreach ($provinces as $pCode => $pInfo)
                                            <option value="{{ $pCode }}" {{ ($viewer?->community_province_code ?? '') === $pCode ? 'selected' : '' }}>{{ $pInfo['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="mayhen_community_field_group">
                                <label class="mayhen_community_label" for="rlTitle">Tiêu đề khoảnh khắc *</label>
                                <input type="text" id="rlTitle" name="title" class="mayhen_community_input" minlength="4" maxlength="140" placeholder="Vd: Khoảnh khắc rước dâu rạng rỡ sáng sớm tại Hà Nội..." required>
                            </div>

                            <div class="mayhen_community_field_group">
                                <label class="mayhen_community_label" for="rlCaption">Mô tả ngắn (tùy chọn)</label>
                                <textarea id="rlCaption" name="caption" class="mayhen_community_textarea" rows="2" maxlength="600" placeholder="Chia sẻ đôi dòng kỷ niệm về tấm ảnh hoặc thước phim cưới này..."></textarea>
                            </div>

                            <div class="mayhen_community_form_error" data-reel-error hidden></div>

                            <div class="mayhen_community_sheet_footer_btns">
                                <button type="button" class="mayhen_community_ghost_btn" data-action="close-reel-composer">Hủy</button>
                                <button type="submit" class="mayhen_community_primary_btn" data-reel-submit>Đăng lên Reels</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endauth

    <div class="mayhen_community_toast" data-toast role="status" aria-live="polite" hidden></div>
</div>

<script type="application/json" id="mayhenReelsConfig">{!! json_encode($reelsConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/reels.js') }}"></script>
@endpush

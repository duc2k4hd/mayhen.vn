@extends('client.layouts.community')

@php
    $pageTitle = match ($mode) {
        'partner_profile' => ($partner?->business_name ?? 'Đối tác') . ' — Cộng Đồng Cưới Hỏi',
        'my_posts' => 'Tin Đăng & Gói Của Tôi — Cộng Đồng',
        default => 'Bài Viết Đã Lưu — Cộng Đồng',
    };
@endphp

@section('title', $pageTitle)
@section('robots', $robotsDirective)

@section('content')
@php
    $clientConfig = [
        'isAuth' => auth()->check(),
        'canCreatePost' => (bool) ($canCreatePost ?? false),
        'hasIncludedQuota' => ! empty($quota['can_publish_now']),
        'debounceMs' => (int) config('community.interaction_shield.client_debounce_ms', 2000),
        'loginUrl' => route('login', ['redirect' => request()->fullUrl()]),
        'partnerSubscribeUrl' => route('community.partner_subscribe'),
        'feedUrl' => route('community.feed'),
        'storePostUrl' => route('community.posts.store'),
        'locationUrl' => route('community.viewer_location'),
        'basePostUrl' => url('/community/posts'),
        'baseCommentUrl' => url('/community/comments'),
        'initialIds' => [],
        'hasMore' => false,
        'filters' => ['category' => '', 'province' => '', 'post_type' => '', 'sort' => 'smart', 'q' => '', 'radius' => 50],
        'activeLocation' => ['province_code' => null, 'province_name' => 'Toàn quốc', 'radius_km' => 50, 'has_coords' => false],
    ];
@endphp

<div class="mayhen_community_page" id="mayhenCommunityRoot">
    <div class="mayhen_community_manage_shell">
        <div class="mayhen_community_manage_top">
            <a href="{{ route('community.index') }}" class="mayhen_community_back_link">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
                <span>Quay lại Bảng tin</span>
            </a>

            @if ($mode === 'partner_profile' && $partner)
                @php
                    $partnerHeroAvatar = $partner->logo_url ?: $partner->user?->avatar_url;
                    $partnerHeroAvatarUrl = is_string($partnerHeroAvatar) && trim($partnerHeroAvatar) !== ''
                        ? (str_starts_with($partnerHeroAvatar, 'http') ? $partnerHeroAvatar : asset(ltrim($partnerHeroAvatar, '/')))
                        : null;
                @endphp
                <div class="mayhen_community_partner_hero">
                    <span class="mayhen_community_avatar mayhen_community_avatar_lg">
                        @if ($partnerHeroAvatarUrl)
                            <img src="{{ $partnerHeroAvatarUrl }}" alt="{{ $partner->business_name }}" width="54" height="54" referrerpolicy="no-referrer">
                        @else
                            {{ mb_strtoupper(mb_substr($partner->business_name, 0, 1, 'UTF-8'), 'UTF-8') }}
                        @endif
                    </span>
                    <div>
                        <h1 class="mayhen_community_manage_h1">{{ $partner->business_name }}</h1>
                        <p class="mayhen_community_rail_muted">
                            Đối tác xác thực Mây Hẹn &bull; {{ $partner->address ?: 'Hoạt động toàn quốc' }}
                            @if ($partner->phone)
                                &bull; <a href="tel:{{ preg_replace('/[^0-9+]/', '', $partner->phone) }}">{{ $partner->phone }}</a>
                            @endif
                        </p>
                    </div>
                </div>
            @elseif ($mode === 'my_posts')
                <div class="mayhen_community_manage_head">
                    <div>
                        <h1 class="mayhen_community_manage_h1">Tin Đăng &amp; Hạn Mức Của Tôi</h1>
                        <p class="mayhen_community_rail_muted">{{ $quota['active_mode_label'] ?? '' }}</p>
                    </div>
                    <div class="mayhen_community_mypost_actions">
                        <a href="{{ route('community.partner_plans') }}" class="mayhen_community_ghost_btn mayhen_community_btn_sm">Gói Đối tác &amp; Gia hạn</a>
                        <a href="{{ route('community.index') }}" class="mayhen_community_primary_btn mayhen_community_btn_sm">+ Tạo tin mới</a>
                    </div>
                </div>
            @else
                <div class="mayhen_community_manage_head">
                    <div>
                        <h1 class="mayhen_community_manage_h1">Bài Viết Đã Lưu</h1>
                        <p class="mayhen_community_rail_muted">Danh sách đối tác và dịch vụ cưới bạn đã đánh dấu quan tâm.</p>
                    </div>
                </div>
            @endif
        </div>

        @if ($mode === 'my_posts')
            <div class="mayhen_community_myposts_list">
                @forelse ($posts as $item)
                    <article class="mayhen_community_mypost_row" data-post-card data-post-uuid="{{ $item->uuid }}">
                        <div class="mayhen_community_mypost_info">
                            <div class="mayhen_community_mypost_badges">
                                <span class="mayhen_community_pill_cat">{{ $item->category_short_label }}</span>
                                <span class="mayhen_community_status_pill is-{{ $item->status }}">
                                    @switch($item->status)
                                        @case('published') Đang hiển thị @break
                                        @case('pending_payment') Chờ thanh toán ({{ number_format((int) $item->fee_amount, 0, ',', '.') }}đ) @break
                                        @case('hidden') Đang tạm ẩn @break
                                        @case('rejected') Bị từ chối @break
                                        @default Hết hạn
                                    @endswitch
                                </span>
                                <span class="mayhen_community_order_code">#{{ $item->payment_order_code }}</span>
                            </div>
                            <h2 class="mayhen_community_mypost_title">
                                <a href="{{ route('community.show', $item->slug) }}">{{ $item->title }}</a>
                            </h2>
                            <div class="mayhen_community_mypost_metrics">
                                <span>{{ $item->province_name }}</span>
                                <span>&middot;</span>
                                <span>{{ number_format($item->unique_views_count) }} người xem</span>
                                <span>&middot;</span>
                                <span>{{ number_format($item->reactions_count) }} cảm xúc</span>
                                <span>&middot;</span>
                                <span>{{ number_format($item->comments_count) }} bình luận</span>
                                @if ($item->expires_at)
                                    <span>&middot; Hạn {{ $item->expires_at->format('d/m/Y') }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="mayhen_community_mypost_actions">
                            @if (! $item->isPaid() && $item->payment_checkout_token)
                                <a href="{{ route('community.checkout', ['orderCode' => $item->payment_order_code, 'token' => $item->payment_checkout_token]) }}" class="mayhen_community_primary_btn mayhen_community_btn_sm">Thanh toán {{ number_format((int) $item->fee_amount, 0, ',', '.') }}đ</a>
                            @else
                                <a href="{{ route('community.show', $item->slug) }}" class="mayhen_community_ghost_btn mayhen_community_btn_sm">Xem tin</a>
                            @endif
                            <button type="button" class="mayhen_community_danger_btn mayhen_community_btn_sm" data-action="delete-post">Xóa</button>
                        </div>
                    </article>
                @empty
                    <div class="mayhen_community_empty_state">
                        <h2 class="mayhen_community_empty_title">Bạn chưa có tin đăng nào</h2>
                        <p class="mayhen_community_empty_sub">Đăng bài ngay để kết nối với cộng đồng cưới hỏi 34 tỉnh/thành.</p>
                        <a href="{{ route('community.index') }}" class="mayhen_community_primary_btn">Về Bảng tin đăng bài</a>
                    </div>
                @endforelse
            </div>
        @else
            <div class="mayhen_community_feed_list" data-feed-list>
                @forelse ($postCards as $card)
                    @include('client.components.community.post-card', ['card' => $card, 'isDetail' => false])
                @empty
                    <div class="mayhen_community_empty_state">
                        <h2 class="mayhen_community_empty_title">Chưa có bài viết nào</h2>
                        <p class="mayhen_community_empty_sub">Khám phá bảng tin cộng đồng để tìm đối tác bê tráp, rạp cưới và bát đũa gần bạn.</p>
                        <a href="{{ route('community.index') }}" class="mayhen_community_primary_btn">Khám phá Bảng tin</a>
                    </div>
                @endforelse
            </div>
        @endif
    </div>

    <div class="mayhen_community_backdrop" data-sheet-backdrop hidden></div>
    <div class="mayhen_community_sheet" data-sheet-panel="share" role="dialog" aria-modal="true" hidden>
        <div class="mayhen_community_sheet_head">
            <h3 class="mayhen_community_sheet_title">Chia sẻ tin này</h3>
            <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets">&times;</button>
        </div>
        <div class="mayhen_community_sheet_body">
            <p class="mayhen_community_share_title" data-share-title></p>
            <div class="mayhen_community_share_grid">
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="copy_link">Sao chép link</button>
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="zalo">Zalo</button>
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="facebook">Facebook</button>
                <button type="button" class="mayhen_community_share_btn" data-action="do-share" data-channel="native">Ứng dụng khác</button>
            </div>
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

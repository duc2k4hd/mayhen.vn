@extends('client.layouts.community')

@section('title', $post->title . ', Cộng Đồng Cưới Hỏi')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($post->content), 155))
@section('robots', 'noindex, follow')
@if (! empty($postCard['media'][0]))
    @section('og_image', asset($postCard['media'][0]))
@endif

@section('content')
@php
    $clientConfig = [
        'isAuth' => auth()->check(),
        'canCreatePost' => false,
        'hasIncludedQuota' => ! empty($quota['can_publish_now']),
        'debounceMs' => (int) config('community.interaction_shield.client_debounce_ms', 2000),
        'loginUrl' => route('login', ['redirect' => request()->fullUrl()]),
        'partnerSubscribeUrl' => route('community.partner_subscribe'),
        'feedUrl' => route('community.feed'),
        'storePostUrl' => route('community.posts.store'),
        'locationUrl' => route('community.viewer_location'),
        'basePostUrl' => url('/community/posts'),
        'baseCommentUrl' => url('/community/comments'),
        'initialIds' => [$post->id],
        'hasMore' => false,
        'filters' => ['category' => '', 'province' => '', 'post_type' => '', 'sort' => 'smart', 'q' => '', 'radius' => 50],
        'activeLocation' => ['province_code' => $post->province_code, 'province_name' => $post->province_name, 'radius_km' => 50, 'has_coords' => false],
    ];
@endphp

<div class="mayhen_community_page mayhen_community_detail_page" id="mayhenCommunityRoot">
    <div class="mayhen_community_detail_shell">
        <nav class="mayhen_community_breadcrumb" aria-label="Đường dẫn">
            <a href="{{ route('community.index') }}" class="mayhen_community_back_link">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
                <span>Quay lại Bảng tin Cộng Đồng</span>
            </a>
        </nav>

        @if (! $post->isPublished())
            <div class="mayhen_community_status_alert">
                <span><strong>Trạng thái tin:</strong> {{ $post->status }} / {{ $post->payment_status }} (chỉ hiển thị với chính chủ &amp; Admin).</span>
                @if (! $post->isPaid() && $post->payment_checkout_token)
                    <a href="{{ route('community.checkout', ['orderCode' => $post->payment_order_code, 'token' => $post->payment_checkout_token]) }}" class="mayhen_community_alert_cta">Hoàn tất thanh toán {{ number_format((int) $post->fee_amount, 0, ',', '.') }}đ</a>
                @endif
            </div>
        @endif

        <div class="mayhen_community_detail_grid">
            <div class="mayhen_community_detail_main">
                @include('client.components.community.post-card', ['card' => $postCard, 'isDetail' => true, 'comments' => $comments])
            </div>

            <aside class="mayhen_community_detail_side">
                @if ($post->partner)
                    <div class="mayhen_community_rail_card">
                        <div class="mayhen_community_rail_title">Đơn vị đăng tin</div>
                        <div class="mayhen_community_detail_partner_box">
                            @php
                                $detailPartnerAvatar = $postCard['partner']['logo_url'] ?? $post->partner->logo_url ?? $post->user?->avatar_url;
                            @endphp
                            <span class="mayhen_community_avatar">
                                @if ($detailPartnerAvatar)
                                    <img src="{{ str_starts_with($detailPartnerAvatar, 'http') ? $detailPartnerAvatar : asset(ltrim($detailPartnerAvatar, '/')) }}" alt="{{ $post->partner->business_name }}" width="40" height="40" referrerpolicy="no-referrer">
                                @else
                                    {{ $postCard['partner']['initial'] ?? 'Đ' }}
                                @endif
                            </span>
                            <div>
                                <div class="mayhen_community_card_author_name">{{ $post->partner->business_name }}</div>
                                <div class="mayhen_community_rail_muted">{{ $post->partner->address ?: $post->province_name }}</div>
                            </div>
                        </div>
                        <a href="{{ route('community.partner', $post->partner->slug) }}" class="mayhen_community_ghost_btn mayhen_community_btn_full">Xem tất cả tin của đối tác</a>
                    </div>
                @endif

                @if (! empty($relatedPosts))
                    <div class="mayhen_community_rail_card">
                        <div class="mayhen_community_rail_title">Tin liên quan cùng khu vực</div>
                        <div class="mayhen_community_highlight_list">
                            @foreach ($relatedPosts as $rel)
                                <a href="{{ $rel['url'] }}" class="mayhen_community_highlight_item">
                                    <div class="mayhen_community_highlight_top">
                                        <span>{{ $rel['category_short'] }}</span>
                                        <span class="mayhen_community_hl_loc">{{ $rel['province_name'] }}</span>
                                    </div>
                                    <div class="mayhen_community_highlight_title">{{ $rel['title'] }}</div>
                                    <div class="mayhen_community_highlight_sub">
                                        <span>{{ $rel['partner']['name'] ?? 'Thành viên' }}</span>
                                        <span>&middot;</span>
                                        <span>{{ $rel['published_human'] }}</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </aside>
        </div>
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

    <div class="mayhen_community_sheet" data-sheet-panel="report" role="dialog" aria-modal="true" hidden>
        <div class="mayhen_community_sheet_head">
            <h3 class="mayhen_community_sheet_title">Báo cáo vi phạm</h3>
            <button type="button" class="mayhen_community_sheet_close" data-action="close-sheets">&times;</button>
        </div>
        <div class="mayhen_community_sheet_body">
            <form class="mayhen_community_report_form" data-report-form>
                <input type="hidden" name="post_uuid" value="{{ $post->uuid }}">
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
                    <label class="mayhen_community_label" for="cmDetailReport">Mô tả thêm</label>
                    <textarea id="cmDetailReport" name="details" class="mayhen_community_textarea" rows="3" maxlength="450"></textarea>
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

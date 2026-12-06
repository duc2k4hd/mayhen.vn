@extends('client.layouts.community')

@section('title', 'Gói Đối Tác & Gia Hạn, Cộng Đồng Cưới Hỏi Mây Hẹn')
@section('robots', 'noindex, nofollow')

@section('content')
@php
    $clientConfig = [
        'isAuth' => auth()->check(),
        'canCreatePost' => false,
        'hasIncludedQuota' => ! empty($quota['can_publish_now']),
        'maxImages' => (int) config('community.max_images_per_post', 12),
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
    $partnerPriceFmt = number_format((int) ($pricing['partner_monthly_vnd'] ?? 299000), 0, ',', '.').'đ';
    $single10kFmt = number_format((int) ($pricing['single_10k_vnd'] ?? 10000), 0, ',', '.').'đ';
    $single20kFmt = number_format((int) ($pricing['single_20k_vnd'] ?? 20000), 0, ',', '.').'đ';
    $hasActivePartner = ! empty($quota['has_partner_monthly']);
@endphp

<div class="mayhen_community_page" id="mayhenCommunityRoot">
    <div class="mayhen_community_manage_shell">
        <a href="{{ route('community.index') }}" class="mayhen_community_back_link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
            <span>Quay lại Bảng tin</span>
        </a>

        <header class="mayhen_community_plans_hero">
            <div>
                <span class="mayhen_community_plan_kicker">Cộng Đồng Đối Tác Cưới Hỏi</span>
                <h1 class="mayhen_community_manage_h1">Gói Đối Tác &amp; Gia Hạn Đăng Tin</h1>
                <p class="mayhen_community_rail_muted">Chọn gói phù hợp để giới thiệu dịch vụ bê tráp, nhà rạp, bát đũa, trang trí gia tiên và kết nối khách hàng gần khu vực của bạn.</p>
            </div>

            @auth
                <div class="mayhen_community_status_box">
                    <span class="mayhen_community_status_box_label">Trạng thái tài khoản</span>
                    @if ($hasActivePartner && ! empty($quota['partner_expires_at']))
                        <strong class="mayhen_community_status_box_val">Đối tác đang hoạt động (còn {{ (int) ($quota['partner_days_left'] ?? 0) }} ngày)</strong>
                        <small>Hiệu lực đến {{ $quota['partner_expires_at']->format('H:i d/m/Y') }} &bull; Gia hạn sớm sẽ tự động cộng dồn thêm 30 ngày.</small>
                    @elseif (in_array($quota['account_plan_slug'] ?? '', ['plus', 'pro'], true))
                        <strong class="mayhen_community_status_box_val">Tài khoản {{ strtoupper($quota['account_plan_slug']) }} — Còn {{ (int) ($quota['monthly_remaining'] ?? 0) }}/{{ (int) ($quota['monthly_limit'] ?? 0) }} bài tháng này</strong>
                        <small>Mỗi bài được gắn tối đa 1 liên kết website an toàn.</small>
                    @else
                        <strong class="mayhen_community_status_box_val">Tài khoản tiêu chuẩn</strong>
                        <small>Bạn có thể đăng tin lẻ trực tiếp hoặc nâng cấp Gói Đối tác để đăng không giới hạn.</small>
                    @endif
                </div>
            @endauth
        </header>

        {{-- 3 Structured Tier Cards --}}
        <div class="mayhen_community_plans_grid">
            {{-- Card 1: Gói Đối tác Tháng (Featured) --}}
            <article class="mayhen_community_plan_tile mayhen_community_plan_tile_featured">
                <div class="mayhen_community_plan_tile_badge">Khuyên dùng cho Đối tác</div>
                <h2 class="mayhen_community_plan_tile_name">Gói Đối Tác Tháng</h2>
                <div class="mayhen_community_plan_tile_price">{{ $partnerPriceFmt }}<span> / {{ (int) ($pricing['partner_monthly_days'] ?? 30) }} ngày</span></div>
                <p class="mayhen_community_plan_tile_desc">Tối ưu cho đơn vị cho thuê rạp, bát đũa, đội bê tráp, studio &amp; dịch vụ cưới chạy show liên tục.</p>
                <ul class="mayhen_community_plan_tile_list">
                    <li><strong>Đăng không giới hạn</strong> số lượng bài viết trong 30 ngày</li>
                    <li>Kèm tối đa <strong>1 liên kết website / fanpage</strong> an toàn mỗi bài</li>
                    <li>Hiển thị <strong>huy hiệu Đối tác xác thực</strong> trên bảng tin</li>
                    <li>Ưu tiên phân phối khu vực gần và xuất bản ngay lập tức</li>
                    <li>Gia hạn sớm tự động <strong>cộng dồn thêm 30 ngày</strong></li>
                </ul>
                @auth
                    <button type="button" class="mayhen_community_primary_btn mayhen_community_btn_full" data-action="subscribe-partner">
                        {{ $hasActivePartner ? 'Gia hạn thêm 30 ngày (' . $partnerPriceFmt . ')' : 'Đăng ký Gói Đối tác (' . $partnerPriceFmt . ')' }}
                    </button>
                @else
                    <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_community_primary_btn mayhen_community_btn_full">
                        Đăng nhập để đăng ký
                    </a>
                @endauth
            </article>

            {{-- Card 2: Đăng Bài Lẻ Theo Nhu Cầu --}}
            <article class="mayhen_community_plan_tile">
                <h2 class="mayhen_community_plan_tile_name">Đăng Tin Lẻ Trực Tiếp</h2>
                <div class="mayhen_community_plan_tile_price">{{ $single10kFmt }}<span> – {{ $single20kFmt }} / bài</span></div>
                <p class="mayhen_community_plan_tile_desc">Phù hợp khi bạn cần đăng nhanh 1–2 tin tuyển người bê tráp hoặc tìm dịch vụ cưới theo đợt.</p>
                <ul class="mayhen_community_plan_tile_list">
                    <li><strong>{{ $single10kFmt }} / bài</strong>: Tin cơ bản, không chèn liên kết website ngoài</li>
                    <li><strong>{{ $single20kFmt }} / bài</strong>: Kèm tối đa <strong>1 liên kết website</strong> HTTPS an toàn</li>
                    <li>Đăng kèm tối đa <strong>12 hình ảnh thực tế</strong> sắc nét</li>
                    <li>Hiển thị liên tục <strong>30 ngày</strong>, kích hoạt tự động qua VietQR</li>
                </ul>
                <a href="{{ route('community.index') }}" class="mayhen_community_ghost_btn mayhen_community_btn_full">
                    Về bảng tin tạo bài lẻ
                </a>
            </article>

            {{-- Card 3: Quyền Lợi Sẵn Có Cho Plus & Pro --}}
            <article class="mayhen_community_plan_tile">
                <h2 class="mayhen_community_plan_tile_name">Đặc Quyền Plus &amp; Pro</h2>
                <div class="mayhen_community_plan_tile_price">Miễn phí<span> theo hạn mức tháng</span></div>
                <p class="mayhen_community_plan_tile_desc">Tự động mở khóa cho mọi tài khoản đang sử dụng gói Plus hoặc Pro trên nền tảng Mây Hẹn.</p>
                <ul class="mayhen_community_plan_tile_list">
                    <li>Tài khoản <strong>Plus</strong>: tặng sẵn <strong>{{ (int) ($pricing['plus_quota'] ?? 5) }} bài / tháng</strong></li>
                    <li>Tài khoản <strong>Pro</strong>: tặng sẵn <strong>{{ (int) ($pricing['pro_quota'] ?? 20) }} bài / tháng</strong></li>
                    <li>Toàn bộ đều được gắn <strong>1 liên kết website an toàn</strong></li>
                    <li>Xuất bản ngay lập tức không cần bước thanh toán lẻ</li>
                </ul>
                <a href="{{ route('pricing') }}" class="mayhen_community_ghost_btn mayhen_community_btn_full">
                    Xem gói tài khoản Plus / Pro
                </a>
            </article>
        </div>

        {{-- Lịch Sử Thanh Toán & Gia Hạn --}}
        @auth
            @if ($subscriptions->isNotEmpty() || $paidPosts->isNotEmpty())
                <section class="mayhen_community_history_card">
                    <h2 class="mayhen_community_section_h2">Lịch sử đăng ký &amp; thanh toán gần đây</h2>
                    <div class="mayhen_community_history_list">
                        @foreach ($subscriptions as $sub)
                            <div class="mayhen_community_history_row">
                                <div>
                                    <strong>Gói Đối tác Tháng (30 ngày)</strong>
                                    <div class="mayhen_community_rail_muted">
                                        Mã #{{ $sub->order_code }} &bull; {{ $sub->created_at?->format('H:i d/m/Y') }}
                                        @if ($sub->expires_at)
                                            &bull; Hết hạn {{ $sub->expires_at->format('d/m/Y') }}
                                        @endif
                                    </div>
                                </div>
                                <div class="mayhen_community_history_right">
                                    <strong>{{ number_format((int) $sub->amount_vnd, 0, ',', '.') }}đ</strong>
                                    @if ($sub->isPaid())
                                        <span class="mayhen_community_status_pill is-published">Đã thanh toán</span>
                                    @elseif ($sub->payment_expires_at && $sub->payment_expires_at->isFuture())
                                        <a href="{{ route('community.checkout', ['orderCode' => $sub->order_code, 'token' => $sub->checkout_token]) }}" class="mayhen_community_primary_btn mayhen_community_btn_sm">Thanh toán</a>
                                    @else
                                        <span class="mayhen_community_status_pill is-expired">Hết hạn phiên</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        @foreach ($paidPosts as $p)
                            <div class="mayhen_community_history_row">
                                <div>
                                    <strong>{{ \Illuminate\Support\Str::limit($p->title, 70) }}</strong>
                                    <div class="mayhen_community_rail_muted">
                                        Mã #{{ $p->payment_order_code }} &bull; {{ $p->created_at?->format('H:i d/m/Y') }}
                                    </div>
                                </div>
                                <div class="mayhen_community_history_right">
                                    <strong>{{ number_format((int) $p->fee_amount, 0, ',', '.') }}đ</strong>
                                    @if ($p->isPaid())
                                        <span class="mayhen_community_status_pill is-published">Đã thanh toán</span>
                                    @else
                                        <a href="{{ route('community.checkout', ['orderCode' => $p->payment_order_code, 'token' => $p->payment_checkout_token]) }}" class="mayhen_community_primary_btn mayhen_community_btn_sm">Thanh toán</a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endauth
    </div>
    <div class="mayhen_community_toast" data-toast role="status" aria-live="polite" hidden></div>
</div>

<script type="application/json" id="mayhenCommunityConfig">{!! json_encode($clientConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/community.js') }}"></script>
@endpush

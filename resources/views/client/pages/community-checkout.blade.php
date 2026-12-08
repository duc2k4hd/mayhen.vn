@extends('client.layouts.community')

@section('title', 'Thanh Toán #' . $checkout['order_code'])
@section('robots', 'noindex, nofollow')

@section('content')
@php
    $checkoutConfig = [
        'mode' => 'checkout',
        'orderCode' => $checkout['order_code'],
        'checkoutToken' => $checkout['checkout_token'],
        'isPaid' => (bool) $checkout['is_paid'],
        'statusUrl' => $checkout['status_url'],
        'verifyUrl' => $checkout['verify_url'],
        'successUrl' => $checkout['success_url'],
        'expiresInSeconds' => (int) ($checkout['expires_in_seconds'] ?? 0),
    ];
@endphp

<div class="mayhen_community_page mayhen_community_checkout_page" id="mayhenCommunityCheckout">
    <div class="mayhen_community_checkout_shell">
        <a href="{{ ($checkout['checkout_kind'] ?? '') === 'partner_monthly' ? route('community.partner_plans') : route('community.index') }}" class="mayhen_community_back_link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
            <span>{{ ($checkout['checkout_kind'] ?? '') === 'partner_monthly' ? 'Quay lại Gói Đối tác' : 'Quay lại Cộng Đồng' }}</span>
        </a>

        <div class="mayhen_community_checkout_card">
            <header class="mayhen_community_checkout_head">
                <div>
                    <span class="mayhen_community_plan_kicker">VietQR &bull; Xác nhận tự động</span>
                    <h1 class="mayhen_community_checkout_title">{{ $checkout['headline'] }}</h1>
                </div>
                <span class="mayhen_community_order_badge">#{{ $checkout['order_code'] }}</span>
            </header>

            <div class="mayhen_community_checkout_summary">
                <div class="mayhen_community_checkout_post_title">{{ $checkout['summary_title'] }}</div>
                <div class="mayhen_community_checkout_post_meta">{{ $checkout['summary_meta'] }}</div>
            </div>

            <div class="mayhen_community_checkout_paid" data-checkout-paid {{ $checkout['is_paid'] ? '' : 'hidden' }}>
                <div class="mayhen_community_paid_icon" aria-hidden="true">✓</div>
                <h2>Thanh toán thành công ({{ $checkout['formatted_amount'] }})!</h2>
                <p>
                    @if (($checkout['checkout_kind'] ?? '') === 'partner_monthly')
                        Gói Đối tác 299.000đ/30 ngày đã kích hoạt. Bạn có thể đăng bài không giới hạn ngay bây giờ!
                    @else
                        Bài viết của bạn đã được xuất bản và đang phân phối tới khu vực mục tiêu.
                    @endif
                </p>
                <div class="mayhen_community_paid_actions">
                    <a href="{{ $checkout['success_url'] }}" class="mayhen_community_primary_btn">Tiếp tục ngay</a>
                    <a href="{{ route('community.my_posts') }}" class="mayhen_community_ghost_btn">Quản lý tin của tôi</a>
                </div>
            </div>

            <div class="mayhen_community_checkout_pending" data-checkout-pending {{ $checkout['is_paid'] ? 'hidden' : '' }}>
                @if (! empty($checkout['payment_maintenance']))
                    <div class="mayhen_community_status_alert">
                        <strong>Hệ thống thanh toán đang bảo trì:</strong>
                        {{ $checkout['maintenance_message'] ?: 'Hệ thống thanh toán đang bảo trì tạm thời. Quý khách vui lòng KHÔNG chuyển khoản lúc này và quay lại sau.' }}
                        (Hỗ trợ: <strong>{{ $supportPhone }}</strong>)
                    </div>
                @elseif (! empty($checkout['has_bank_config']) && ! empty($checkout['bank_info']))
                    <div class="mayhen_community_checkout_grid">
                        <div class="mayhen_community_qr_box">
                            <img src="{{ $checkout['vietqr_url'] }}"
                                 alt="Mã VietQR thanh toán {{ $checkout['order_code'] }}"
                                 class="mayhen_community_qr_img"
                                 data-qr-fallback="{{ $checkout['qr_fallback_url'] ?? $checkout['sepay_qr_url'] }}">
                            <p class="mayhen_community_qr_note">Quét mã bằng ứng dụng ngân hàng. Hệ thống tự kích hoạt sau 5–15 giây.</p>
                        </div>

                        <div class="mayhen_community_bank_details">
                            <div class="mayhen_community_bank_row">
                                <span>Ngân hàng</span>
                                <strong>{{ $checkout['bank_info']['bank_name'] }}</strong>
                            </div>
                            <div class="mayhen_community_bank_row">
                                <span>Số tài khoản</span>
                                <div class="mayhen_community_copy_val">
                                    <strong>{{ $checkout['bank_info']['account_number'] }}</strong>
                                    <button type="button" class="mayhen_community_copy_btn" data-action="copy-text" data-copy="{{ $checkout['bank_info']['account_number'] }}">Sao chép</button>
                                </div>
                            </div>
                            <div class="mayhen_community_bank_row">
                                <span>Chủ tài khoản</span>
                                <strong>{{ $checkout['bank_info']['account_name'] }}</strong>
                            </div>
                            <div class="mayhen_community_bank_row">
                                <span>Số tiền chính xác</span>
                                <div class="mayhen_community_copy_val">
                                    <strong class="mayhen_community_amount_hl">{{ $checkout['formatted_amount'] }}</strong>
                                    <button type="button" class="mayhen_community_copy_btn" data-action="copy-text" data-copy="{{ $checkout['amount'] }}">Sao chép</button>
                                </div>
                            </div>
                            <div class="mayhen_community_bank_row">
                                <span>Nội dung CK bắt buộc</span>
                                <div class="mayhen_community_copy_val">
                                    <strong class="mayhen_community_code_hl">{{ $checkout['order_code'] }}</strong>
                                    <button type="button" class="mayhen_community_copy_btn" data-action="copy-text" data-copy="{{ $checkout['order_code'] }}">Sao chép</button>
                                </div>
                            </div>

                            <div class="mayhen_community_verify_box">
                                <div class="mayhen_community_poll_status" data-checkout-status>
                                    Đang chờ xác nhận chuyển khoản tự động...
                                </div>
                                <button type="button" class="mayhen_community_primary_btn mayhen_community_btn_full" data-action="verify-payment">
                                    Tôi đã chuyển khoản — Kiểm tra giao dịch ngay
                                </button>
                                <p class="mayhen_community_support_hint">
                                    Cần hỗ trợ đối soát? Gọi <strong>{{ $supportPhone }}</strong>
                                    @if ($supportZaloUrl)
                                        hoặc <a href="{{ $supportZaloUrl }}" target="_blank" rel="noopener">nhắn Zalo CSKH</a>.
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="mayhen_community_status_alert">
                        Hệ thống thanh toán chuyển khoản đang bảo trì. Vui lòng liên hệ bộ phận hỗ trợ ({{ $supportPhone }}).
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="mayhen_community_toast" data-toast role="status" aria-live="polite" hidden></div>
</div>

<script type="application/json" id="mayhenCommunityCheckoutConfig">{!! json_encode($checkoutConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/community.js') }}"></script>
@endpush

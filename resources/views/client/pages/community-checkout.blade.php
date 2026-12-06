@extends('client.layouts.master')

@section('title', 'Thanh Toán Tin Đối Tác #' . $post->payment_order_code)
@section('robots', 'noindex, nofollow')
@section('body_class', 'mayhen_community_body')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/community.css') }}">
@endpush

@section('content')
@php
    $checkoutConfig = [
        'mode' => 'checkout',
        'orderCode' => $checkout['order_code'],
        'checkoutToken' => $checkout['checkout_token'],
        'isPaid' => (bool) $checkout['is_paid'],
        'statusUrl' => $checkout['status_url'],
        'verifyUrl' => $checkout['verify_url'],
        'postUrl' => $checkout['post_url'],
        'expiresInSeconds' => (int) ($checkout['expires_in_seconds'] ?? 0),
    ];
@endphp

<div class="mayhen_community_page mayhen_community_checkout_page" id="mayhenCommunityCheckout">
    <div class="mayhen_community_checkout_shell">
        <a href="{{ route('community.my_posts') }}" class="mayhen_community_back_link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
            <span>Quản lý tin đối tác của tôi</span>
        </a>

        <div class="mayhen_community_checkout_card">
            <header class="mayhen_community_checkout_head">
                <div>
                    <span class="mayhen_community_partner_eyebrow">Kích hoạt tin Đối tác &bull; SePay VietQR</span>
                    <h1 class="mayhen_community_checkout_title">Thanh Toán Phí Đăng Tin ({{ $checkout['formatted_amount'] }})</h1>
                </div>
                <span class="mayhen_community_order_badge">#{{ $checkout['order_code'] }}</span>
            </header>

            <div class="mayhen_community_checkout_summary">
                <div class="mayhen_community_checkout_post_title">{{ $post->title }}</div>
                <div class="mayhen_community_checkout_post_meta">
                    <span>{{ $post->category_label }}</span>
                    <span>&middot;</span>
                    <span>{{ $post->province_name }}</span>
                    <span>&middot;</span>
                    <span>Hiển thị 30 ngày + 3 ngày đầu nổi bật</span>
                </div>
            </div>

            <div class="mayhen_community_checkout_paid" data-checkout-paid {{ $checkout['is_paid'] ? '' : 'hidden' }}>
                <div class="mayhen_community_paid_icon" aria-hidden="true">✓</div>
                <h2>Thanh toán thành công — Tin đã xuất bản!</h2>
                <p>Hệ thống đã xác nhận giao dịch <strong>{{ $checkout['formatted_amount'] }}</strong> và đang phân phối tin của bạn tới khu vực <strong>{{ $post->province_name }}</strong>.</p>
                <div class="mayhen_community_paid_actions">
                    <a href="{{ $checkout['post_url'] }}" class="mayhen_community_primary_btn">Xem bài viết đã xuất bản</a>
                    <a href="{{ route('community.index') }}" class="mayhen_community_ghost_btn">Về Cộng đồng</a>
                </div>
            </div>

            <div class="mayhen_community_checkout_pending" data-checkout-pending {{ $checkout['is_paid'] ? 'hidden' : '' }}>
                @if (! empty($checkout['has_bank_config']) && ! empty($checkout['bank_info']))
                    <div class="mayhen_community_checkout_grid">
                        <div class="mayhen_community_qr_box">
                            <img src="{{ $checkout['vietqr_url'] }}"
                                 alt="Mã VietQR thanh toán {{ $checkout['order_code'] }}"
                                 class="mayhen_community_qr_img"
                                 data-qr-fallback="{{ $checkout['sepay_qr_url'] }}">
                            <p class="mayhen_community_qr_note">Quét mã bằng bất kỳ ứng dụng ngân hàng nào. Tin tự động xuất bản sau 5–15 giây.</p>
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
                                    Đang tự động lắng nghe xác nhận từ SePay...
                                </div>
                                <button type="button" class="mayhen_community_primary_btn mayhen_community_btn_full" data-action="verify-payment">
                                    Tôi đã chuyển khoản — Kiểm tra ngay với SePay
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
                        Hệ thống chưa cấu hình tài khoản ngân hàng nhận thanh toán SePay. Vui lòng liên hệ Quản trị viên ({{ $supportPhone }}) để kích hoạt.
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

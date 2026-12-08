@extends('admin.layouts.master')

@section('title', 'Cấu Hình Ngân Hàng & Cổng Thanh Toán')
@section('page_title', 'Cấu Hình Ngân Hàng, SePay & TinoPay')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/settings.css') }}">
@endpush

@section('content')
    @php
        $dual = $dualSettings ?? [
            'active_gateway' => 'tinopay',
            'preflight_check' => true,
            'maintenance_mode' => false,
            'maintenance_message' => '',
            'sepay' => $bankingConfig ?? [],
            'tinopay' => $bankingConfig ?? [],
        ];
        $activeGateway = old('active_gateway', $dual['active_gateway'] ?? 'tinopay');
        $activeLabel = $activeGateway === 'sepay' ? 'SePay' : 'TinoPay';
        $sepayCfg = $dual['sepay'] ?? [];
        $tinoCfg = $dual['tinopay'] ?? [];

        $avail = $paymentAvailability ?? null;
        $sepayAvail = $sepayAvailability ?? null;
        $tinoAvail = $tinopayAvailability ?? null;
        $isMaintenance = (bool) ($avail['maintenance'] ?? false);
        $hasAnyCircuit = ! empty($sepayAvail['circuit']) || ! empty($tinoAvail['circuit']);

        $bankingBrandAsciiUpper = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::ascii(\App\Models\PlatformSetting::getBrandName()));
        $activeCfg = $activeGateway === 'sepay' ? $sepayCfg : $tinoCfg;
        $demoBank = ($activeCfg['bank_code'] ?? '') ?: ($activeGateway === 'sepay' ? 'MB' : 'BIDV');
        $demoVa = $activeGateway === 'tinopay' ? trim((string) ($activeCfg['virtual_account'] ?? '')) : '';
        $demoAcc = $demoVa !== '' ? $demoVa : (($activeCfg['bank_account'] ?? '') ?: ($activeGateway === 'sepay' ? '0000000552004' : '8803470055'));
        $demoHolder = ($activeCfg['bank_account_name'] ?? '') ?: $bankingBrandAsciiUpper;
        $demoShop = trim((string) ($tinoCfg['shop_name'] ?? \App\Services\Payments\TinoPayGatewayService::DEFAULT_TINOPAY_SHOP_NAME));
        $demoTpl = ($activeCfg['qr_template'] ?? '') ?: ($activeGateway === 'tinopay' ? 'compact' : 'compact2');
        if ($activeGateway === 'tinopay') {
            $tinoPreviewParams = [
                'bank' => $demoBank,
                'acc' => $demoAcc,
                'template' => in_array($demoTpl, ['compact', 'standee', 'qronly'], true) ? $demoTpl : 'compact',
                'amount' => 99000,
                'des' => 'MHDEMO12345',
                'holder' => $demoHolder,
            ];
            if ($demoShop !== '') {
                $tinoPreviewParams['shop'] = $demoShop;
            }
            $qrUrl = \App\Services\Payments\TinoPayGatewayService::DEFAULT_TINOPAY_QR_IMAGE_URL.'?'.http_build_query($tinoPreviewParams, '', '&', PHP_QUERY_RFC3986);
        } else {
            $demoName = urlencode($demoHolder);
            $qrUrl = "https://img.vietqr.io/image/{$demoBank}-{$demoAcc}-{$demoTpl}.png?accountName={$demoName}&amount=99000&addInfo=MHDEMO12345";
        }
    @endphp

    <div id="mayhen-admin-banking-app" data-brand-ascii="{{ $bankingBrandAsciiUpper }}">
        <!-- Top Intro & Dual Gateway Health Summary -->
        <div class="mayhen_admin_card mayhen_admin_gateway_intro">
            <div class="mayhen_admin_gateway_intro_head">
                <div>
                    <h3 class="mayhen_admin_gateway_title">
                        Tài Khoản Thu Tiền &amp; Tích Hợp Webhook SePay / TinoPay
                    </h3>
                    <p class="mayhen_admin_gateway_desc">
                        Quản lý song song hai cổng thanh toán tự động <strong>SePay</strong> và <strong>TinoPay</strong> cho {{ \App\Models\PlatformSetting::getBrandName() }}. Chọn nhanh cổng hoạt động bên dưới mà không làm mất cấu hình cổng còn lại. Cả hai cổng đều có cơ chế kiểm tra hạn mức &amp; sức khỏe trước khi hiển thị mã QR để tự chuyển sang <strong>Thanh toán tạm thời bảo trì</strong> khi có lỗi.
                    </p>
                </div>
                <div>
                    @if ($isMaintenance)
                        <span class="mayhen_admin_gateway_pill mayhen_admin_gateway_pill--danger">
                            ● THANH TOÁN TẠM THỜI BẢO TRÌ ({{ $avail['code'] ?? 'MAINTENANCE' }})
                        </span>
                    @else
                        <span class="mayhen_admin_gateway_pill mayhen_admin_gateway_pill--ok">
                            ● Đang chạy: {{ $activeLabel }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="mayhen_admin_gateway_status_grid">
                @foreach ([
                    'sepay' => ['label' => 'Cổng SePay (Truyền thống)', 'avail' => $sepayAvail],
                    'tinopay' => ['label' => 'Cổng TinoPay (Hỗ trợ VA)', 'avail' => $tinoAvail],
                ] as $gwKey => $gwMeta)
                    @php
                        $gAvail = $gwMeta['avail'] ?? [];
                        $gUsage = $gAvail['usage'] ?? ['month' => now()->format('Y-m'), 'used' => 0, 'quota' => 0, 'remaining' => null, 'usage_percent' => 0];
                        $gMaint = (bool) ($gAvail['maintenance'] ?? false);
                        $isCurrent = $activeGateway === $gwKey;
                    @endphp
                    <div class="mayhen_admin_gateway_status_card {{ $isCurrent ? 'is-active' : '' }}">
                        <div class="mayhen_admin_gateway_status_head">
                            <strong>{{ $gwMeta['label'] }} @if ($isCurrent) (Đang chọn) @endif</strong>
                            @if ($gMaint)
                                <span class="mayhen_admin_gateway_pill mayhen_admin_gateway_pill--danger">Bảo trì</span>
                            @else
                                <span class="mayhen_admin_gateway_pill mayhen_admin_gateway_pill--ok">Sẵn sàng</span>
                            @endif
                        </div>
                        <div>
                            Tháng {{ $gUsage['month'] }}:
                            @if ((int) $gUsage['quota'] > 0)
                                <strong>{{ $gUsage['used'] }} / {{ $gUsage['quota'] }}</strong> giao dịch ({{ $gUsage['usage_percent'] }}%) &bull; Còn lại: <strong>{{ $gUsage['remaining'] }}</strong>
                            @else
                                <strong>{{ $gUsage['used'] }}</strong> giao dịch (chưa đặt trần cục bộ — vẫn tự ngắt khi API báo hết hạn mức/lỗi)
                            @endif
                        </div>
                        @if ($gMaint && ! empty($gAvail['reason']))
                            <div class="mayhen_admin_gateway_status_reason">
                                <strong>Lý do:</strong> {{ $gAvail['reason'] }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($hasAnyCircuit)
                <div class="mayhen_admin_gateway_reset_bar">
                    <form action="{{ route('admin.settings.banking.reset_maintenance') }}" method="POST">
                        @csrf
                        <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">
                            Gỡ Trạng Thái Bảo Trì &amp; Làm Mới Kiểm Tra Cổng
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <div class="mayhen_admin_banking_layout">
            <!-- Dual Gateway Form -->
            <div class="mayhen_admin_card" style="padding: 28px;">
                <form action="{{ route('admin.settings.banking.update') }}" method="POST">
                    @csrf

                    <!-- Active Gateway Tick Switcher -->
                    <div class="mayhen_admin_gateway_selector">
                        <label class="mayhen_admin_label">Chọn Cổng Thanh Toán Đang Hoạt Động <span style="color: #C62828;">*</span></label>
                        <div class="mayhen_admin_gateway_radio_grid">
                            <label class="mayhen_admin_gateway_radio_card {{ $activeGateway === 'sepay' ? 'is-selected' : '' }}" data-gateway-card="sepay">
                                <input
                                    type="radio"
                                    name="active_gateway"
                                    value="sepay"
                                    {{ $activeGateway === 'sepay' ? 'checked' : '' }}
                                >
                                <div>
                                    <div class="mayhen_admin_gateway_radio_title">Sử dụng SePay</div>
                                    <div class="mayhen_admin_gateway_radio_sub">
                                        Giữ nguyên toàn bộ luồng SePay VietQR, đối soát SePay User API + tự động ẩn QR báo bảo trì khi hết hạn mức hoặc gặp lỗi.
                                    </div>
                                </div>
                            </label>

                            <label class="mayhen_admin_gateway_radio_card {{ $activeGateway === 'tinopay' ? 'is-selected' : '' }}" data-gateway-card="tinopay">
                                <input
                                    type="radio"
                                    name="active_gateway"
                                    value="tinopay"
                                    {{ $activeGateway === 'tinopay' ? 'checked' : '' }}
                                >
                                <div>
                                    <div class="mayhen_admin_gateway_radio_title">Sử dụng TinoPay</div>
                                    <div class="mayhen_admin_gateway_radio_sub">
                                        Hỗ trợ Tài khoản ảo (VA), Webhook ALLPAY-TOKEN, GET /api/transactions và tự động bảo trì khi hết hạn mức hoặc lỗi API.
                                    </div>
                                </div>
                            </label>
                        </div>
                        @error('active_gateway')
                            <div class="mayhen_admin_gateway_error">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Config Tabs (both panels stay inside form so both profiles persist cleanly) -->
                    <div class="mayhen_admin_gateway_tabs" role="tablist">
                        <button type="button" role="tab" class="mayhen_admin_gateway_tab {{ $activeGateway === 'sepay' ? 'is-active' : '' }}" data-gateway-tab="sepay" aria-selected="{{ $activeGateway === 'sepay' ? 'true' : 'false' }}">
                            1. Cấu Hình SePay
                        </button>
                        <button type="button" role="tab" class="mayhen_admin_gateway_tab {{ $activeGateway === 'tinopay' ? 'is-active' : '' }}" data-gateway-tab="tinopay" aria-selected="{{ $activeGateway === 'tinopay' ? 'true' : 'false' }}">
                            2. Cấu Hình TinoPay
                        </button>
                    </div>

                    <!-- PANEL 1: SEPAY -->
                    <div class="mayhen_admin_gateway_panel" data-gateway-panel="sepay" {{ $activeGateway !== 'sepay' ? 'hidden' : '' }}>
                        <div class="mayhen_admin_gateway_field">
                            <label class="mayhen_admin_label" for="sepay_bank_code">Ngân Hàng Thụ Hưởng SePay (VietQR NAPAS)</label>
                            <select name="sepay[bank_code]" id="sepay_bank_code" class="mayhen_admin_select" style="width: 100%;">
                                @foreach($supportedBanks as $bank)
                                    <option
                                        value="{{ $bank['code'] }}"
                                        data-name="{{ $bank['short_name'] }}"
                                        {{ old('sepay.bank_code', $sepayCfg['bank_code'] ?? 'MB') === $bank['code'] ? 'selected' : '' }}
                                    >
                                        {{ $bank['short_name'] }} ({{ $bank['code'] }}) — {{ $bank['name'] }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="sepay[bank_name]" id="sepay_bank_name" value="{{ old('sepay.bank_name', $sepayCfg['bank_name'] ?? 'MB Bank') }}">
                        </div>

                        <div class="mayhen_admin_gateway_grid_2">
                            <div>
                                <label class="mayhen_admin_label" for="sepay_bank_account">Số Tài Khoản Ngân Hàng SePay</label>
                                <input
                                    type="text"
                                    id="sepay_bank_account"
                                    name="sepay[bank_account]"
                                    value="{{ old('sepay.bank_account', $sepayCfg['bank_account'] ?? '') }}"
                                    class="mayhen_admin_input"
                                    placeholder="Ví dụ: 0000000552004"
                                >
                            </div>
                            <div>
                                <label class="mayhen_admin_label" for="sepay_bank_account_name">Tên Chủ Tài Khoản (Không dấu)</label>
                                <input
                                    type="text"
                                    id="sepay_bank_account_name"
                                    name="sepay[bank_account_name]"
                                    value="{{ old('sepay.bank_account_name', $sepayCfg['bank_account_name'] ?? '') }}"
                                    class="mayhen_admin_input"
                                    placeholder="Ví dụ: {{ $bankingBrandAsciiUpper }}"
                                >
                            </div>
                        </div>

                        <div class="mayhen_admin_gateway_grid_2">
                            <div>
                                <label class="mayhen_admin_label" for="sepay_qr_template">Kiểu Mẫu VietQR SePay</label>
                                <select name="sepay[qr_template]" id="sepay_qr_template" class="mayhen_admin_select" style="width: 100%;">
                                    <option value="compact" {{ old('sepay.qr_template', $sepayCfg['qr_template'] ?? '') === 'compact' ? 'selected' : '' }}>Nhỏ gọn (Compact)</option>
                                    <option value="compact2" {{ old('sepay.qr_template', $sepayCfg['qr_template'] ?? 'compact2') === 'compact2' ? 'selected' : '' }}>Nhỏ gọn viền xanh (Compact2)</option>
                                    <option value="qr_only" {{ old('sepay.qr_template', $sepayCfg['qr_template'] ?? '') === 'qr_only' ? 'selected' : '' }}>Chỉ mã QR thuần (QR Only)</option>
                                    <option value="print" {{ old('sepay.qr_template', $sepayCfg['qr_template'] ?? '') === 'print' ? 'selected' : '' }}>Khung in đầy đủ logo (Print)</option>
                                </select>
                            </div>
                            <div>
                                <label class="mayhen_admin_label" for="sepay_monthly_quota">Hạn Mức Giao Dịch SePay / Tháng (0 = theo API)</label>
                                <input
                                    type="number"
                                    id="sepay_monthly_quota"
                                    name="sepay[monthly_quota]"
                                    min="0"
                                    max="1000000"
                                    value="{{ old('sepay.monthly_quota', (int) ($sepayCfg['monthly_quota'] ?? 0)) }}"
                                    class="mayhen_admin_input"
                                    placeholder="Ví dụ: 50"
                                >
                            </div>
                        </div>

                        <div class="mayhen_admin_gateway_divider">
                            <div class="mayhen_admin_gateway_field">
                                <label class="mayhen_admin_label" for="sepay_webhook_secret">
                                    Webhook SePay API Key / Secret
                                    @if (! empty($sepayCfg['webhook_secret']))
                                        <span class="mayhen_admin_gateway_secret_badge">✓ Đã cấu hình</span>
                                    @endif
                                </label>
                                <input
                                    type="password"
                                    id="sepay_webhook_secret"
                                    name="sepay[webhook_secret]"
                                    value=""
                                    class="mayhen_admin_input"
                                    placeholder="Để trống nếu giữ nguyên khóa hiện tại..."
                                    autocomplete="new-password"
                                >
                                <div class="mayhen_admin_gateway_hint">
                                    URL nhận Webhook SePay: <code>{{ route('webhook.payment') }}</code> (Hỗ trợ <code>Authorization: Apikey &lt;Key&gt;</code> và HMAC SHA-256).
                                </div>
                            </div>

                            <div class="mayhen_admin_gateway_field">
                                <label class="mayhen_admin_label" for="sepay_api_token">
                                    SePay User API Token (Dùng kiểm tra trước QR &amp; đối soát tự động)
                                    @if (! empty($sepayCfg['api_token']))
                                        <span class="mayhen_admin_gateway_secret_badge">✓ Đã cấu hình</span>
                                    @endif
                                </label>
                                <input
                                    type="password"
                                    id="sepay_api_token"
                                    name="sepay[api_token]"
                                    value=""
                                    class="mayhen_admin_input"
                                    placeholder="Để trống nếu giữ nguyên token hiện tại..."
                                    autocomplete="new-password"
                                >
                                <div class="mayhen_admin_gateway_hint">
                                    Khi có API Token và bật kiểm tra trước QR, hệ thống tự động gọi SePay API để phát hiện hết hạn mức hoặc lỗi bất thường và báo <strong>Thanh toán tạm thời bảo trì</strong> trước khi hiện mã QR.
                                </div>
                            </div>

                            <div class="mayhen_admin_gateway_field">
                                <label class="mayhen_admin_label" for="sepay_api_base_url">SePay API Base URL</label>
                                <input
                                    type="url"
                                    id="sepay_api_base_url"
                                    name="sepay[api_base_url]"
                                    value="{{ old('sepay.api_base_url', $sepayCfg['api_base_url'] ?? 'https://userapi.sepay.vn/v2') }}"
                                    class="mayhen_admin_input"
                                    placeholder="https://userapi.sepay.vn/v2 hoặc https://my.sepay.vn/userapi"
                                >
                            </div>
                        </div>
                    </div>

                    <!-- PANEL 2: TINOPAY -->
                    <div class="mayhen_admin_gateway_panel" data-gateway-panel="tinopay" {{ $activeGateway !== 'tinopay' ? 'hidden' : '' }}>
                        <div class="mayhen_admin_gateway_field">
                            <label class="mayhen_admin_label" for="tinopay_bank_code">Ngân Hàng Thụ Hưởng TinoPay (VietQR NAPAS)</label>
                            <select name="tinopay[bank_code]" id="tinopay_bank_code" class="mayhen_admin_select" style="width: 100%;">
                                @foreach($supportedBanks as $bank)
                                    <option
                                        value="{{ $bank['code'] }}"
                                        data-name="{{ $bank['short_name'] }}"
                                        {{ old('tinopay.bank_code', $tinoCfg['bank_code'] ?? 'BIDV') === $bank['code'] ? 'selected' : '' }}
                                    >
                                        {{ $bank['short_name'] }} ({{ $bank['code'] }}) — {{ $bank['name'] }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="tinopay[bank_name]" id="tinopay_bank_name" value="{{ old('tinopay.bank_name', $tinoCfg['bank_name'] ?? 'BIDV') }}">
                        </div>

                        <div class="mayhen_admin_gateway_grid_2">
                            <div>
                                <label class="mayhen_admin_label" for="tinopay_bank_account">Số Tài Khoản Ngân Hàng Gốc</label>
                                <input
                                    type="text"
                                    id="tinopay_bank_account"
                                    name="tinopay[bank_account]"
                                    value="{{ old('tinopay.bank_account', $tinoCfg['bank_account'] ?? '') }}"
                                    class="mayhen_admin_input"
                                    placeholder="Ví dụ: 8803470055"
                                >
                            </div>
                            <div>
                                <label class="mayhen_admin_label" for="tinopay_virtual_account">Số Tài Khoản Ảo TinoPay (VA — Khuyên dùng)</label>
                                <input
                                    type="text"
                                    id="tinopay_virtual_account"
                                    name="tinopay[virtual_account]"
                                    value="{{ old('tinopay.virtual_account', $tinoCfg['virtual_account'] ?? '') }}"
                                    class="mayhen_admin_input"
                                    placeholder="Ví dụ: 963988U7YR76"
                                >
                                <div class="mayhen_admin_gateway_hint">
                                    Nếu nhập VA, mã VietQR tự sinh theo VA để khớp tùy chọn <em>"Chỉ gửi cho các VA"</em> trên TinoPay.
                                </div>
                            </div>
                        </div>

                        <div class="mayhen_admin_gateway_grid_2">
                            <div>
                                <label class="mayhen_admin_label" for="tinopay_bank_account_name">Tên Chủ Tài Khoản (Không dấu)</label>
                                <input
                                    type="text"
                                    id="tinopay_bank_account_name"
                                    name="tinopay[bank_account_name]"
                                    value="{{ old('tinopay.bank_account_name', $tinoCfg['bank_account_name'] ?? '') }}"
                                    class="mayhen_admin_input"
                                    placeholder="Ví dụ: {{ $bankingBrandAsciiUpper }}"
                                >
                            </div>
                            <div>
                                <label class="mayhen_admin_label" for="tinopay_qr_template">Kiểu Khung QR TinoPay (<code>api.tino.vn/vietqr/img</code>)</label>
                                <select name="tinopay[qr_template]" id="tinopay_qr_template" class="mayhen_admin_select" style="width: 100%;">
                                    <option value="compact" {{ old('tinopay.qr_template', $tinoCfg['qr_template'] ?? 'compact') === 'compact' ? 'selected' : '' }}>Compact (VietQR mặc định)</option>
                                    <option value="standee" {{ old('tinopay.qr_template', $tinoCfg['qr_template'] ?? 'compact') === 'standee' ? 'selected' : '' }}>Standee (Khung sang trọng kèm tên hộ kinh doanh)</option>
                                    <option value="qronly" {{ old('tinopay.qr_template', $tinoCfg['qr_template'] ?? 'compact') === 'qronly' ? 'selected' : '' }}>QR Only (Chỉ mã QR thuần)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mayhen_admin_gateway_grid_2">
                            <div>
                                <label class="mayhen_admin_label" for="tinopay_shop_name">Tên Cửa Hàng / Hộ Kinh Doanh trên mã QR (<code>shop</code>)</label>
                                <input
                                    type="text"
                                    id="tinopay_shop_name"
                                    name="tinopay[shop_name]"
                                    value="{{ old('tinopay.shop_name', $tinoCfg['shop_name'] ?? \App\Services\Payments\TinoPayGatewayService::DEFAULT_TINOPAY_SHOP_NAME) }}"
                                    class="mayhen_admin_input"
                                    placeholder="Hộ kinh doanh Thiệp cưới online Mây Hẹn"
                                >
                                <div class="mayhen_admin_gateway_hint">
                                    Truyền vào tham số <code>shop=...</code> trên URL ảnh QR chính thức <code>https://api.tino.vn/vietqr/img</code>.
                                </div>
                            </div>
                            <div>
                                <label class="mayhen_admin_label" for="tinopay_monthly_quota">Hạn Mức Giao Dịch TinoPay / Tháng (0 = theo API)</label>
                                <input
                                    type="number"
                                    id="tinopay_monthly_quota"
                                    name="tinopay[monthly_quota]"
                                    min="0"
                                    max="1000000"
                                    value="{{ old('tinopay.monthly_quota', (int) ($tinoCfg['monthly_quota'] ?? 0)) }}"
                                    class="mayhen_admin_input"
                                    placeholder="Ví dụ: 100"
                                >
                            </div>
                        </div>

                        <div class="mayhen_admin_gateway_divider">
                            <div class="mayhen_admin_gateway_field">
                                <label class="mayhen_admin_label" for="tinopay_webhook_secret">
                                    TinoPay Webhook Token
                                    @if (! empty($tinoCfg['webhook_secret']))
                                        <span class="mayhen_admin_gateway_secret_badge">✓ Đã cấu hình</span>
                                    @endif
                                </label>
                                <input
                                    type="password"
                                    id="tinopay_webhook_secret"
                                    name="tinopay[webhook_secret]"
                                    value=""
                                    class="mayhen_admin_input"
                                    placeholder="Để trống nếu giữ nguyên token hiện tại..."
                                    autocomplete="new-password"
                                >
                                <div class="mayhen_admin_gateway_hint">
                                    URL nhận Webhook TinoPay: <code>{{ route('webhook.tinopay') }}</code> (Hỗ trợ <code>ALLPAY-TOKEN</code>, <code>Authorization: Apikey</code>, <code>Authorization: Bearer</code>; đường dẫn cũ <code>{{ route('webhook.payment') }}</code> vẫn tương thích).
                                </div>
                            </div>

                            <div class="mayhen_admin_gateway_field">
                                <label class="mayhen_admin_label" for="tinopay_api_token">
                                    TinoPay API Bearer Token
                                    @if (! empty($tinoCfg['api_token']))
                                        <span class="mayhen_admin_gateway_secret_badge">✓ Đã cấu hình</span>
                                    @endif
                                </label>
                                <input
                                    type="password"
                                    id="tinopay_api_token"
                                    name="tinopay[api_token]"
                                    value=""
                                    class="mayhen_admin_input"
                                    placeholder="Để trống nếu giữ nguyên token hiện tại..."
                                    autocomplete="new-password"
                                >
                                <div class="mayhen_admin_gateway_hint">
                                    Dùng cho kiểm tra trước khi hiện QR, nút kiểm tra giao dịch <code>GET /api/transactions</code> và Cron đối soát bù.
                                </div>
                            </div>

                            <div class="mayhen_admin_gateway_field">
                                <label class="mayhen_admin_label" for="tinopay_api_base_url">TinoPay API Base URL</label>
                                <input
                                    type="url"
                                    id="tinopay_api_base_url"
                                    name="tinopay[api_base_url]"
                                    value="{{ old('tinopay.api_base_url', $tinoCfg['api_base_url'] ?? 'https://pay.tino.vn') }}"
                                    class="mayhen_admin_input"
                                    placeholder="https://pay.tino.vn"
                                >
                            </div>

                            <div class="mayhen_admin_gateway_hint" style="background: #F8FAFC; border: 1px solid var(--mh-admin-border-subtle); border-radius: 8px; padding: 10px 12px;">
                                <strong>Cấu trúc mã thanh toán chuẩn khớp TinoPay:</strong> Tiền tố <code>MH</code> &bull; Độ dài hậu tố <code>6–10</code> &bull; Kiểu <code>Chữ và số</code>.<br>
                                &bull; Gói Plus/Pro: <code>MH</code> + 10 ký tự &nbsp;|&nbsp; Tin lẻ Cộng đồng: <code>MHPT</code> + 6 ký tự &nbsp;|&nbsp; Đối tác 299k: <code>MHSB</code> + 6 ký tự &nbsp;|&nbsp; Quà 3D: <code>MHGF</code> + 6 ký tự &nbsp;|&nbsp; MC 3D: <code>MHMC</code> + 6 ký tự (tất cả đều có tiền tố <code>MH</code> và hậu tố 8–10 ký tự chữ/số).
                            </div>
                        </div>
                    </div>

                    <!-- Shared Pre-QR Health & Maintenance Protection Box -->
                    <div class="mayhen_admin_gateway_guard_box">
                        <h4 class="mayhen_admin_gateway_guard_title">
                            Bảo Vệ Hạn Mức &amp; Kiểm Tra Sức Khỏe Trước Khi Hiện Mã QR (Áp Dụng Cả SePay &amp; TinoPay)
                        </h4>
                        <p class="mayhen_admin_gateway_hint" style="margin: 0 0 14px 0;">
                            Trước khi hiển thị mã QR trên trang Gói Plus/Pro, Cộng đồng và Metaverse 3D, hệ thống kiểm tra hạn mức tháng và sức khỏe kết nối cổng đang chọn. Nếu hết hạn mức hoặc gặp bất kỳ lỗi nào (401/402/403/5xx/mất kết nối), toàn bộ mã QR &amp; STK sẽ bị ẩn và hiện thông báo <strong>"Thanh toán tạm thời bảo trì"</strong>.
                        </p>

                        <label class="mayhen_admin_gateway_check_row">
                            <input
                                type="checkbox"
                                name="preflight_check"
                                value="1"
                                {{ old('preflight_check', (bool) ($dual['preflight_check'] ?? true)) ? 'checked' : '' }}
                            >
                            <span>
                                <strong>Tự động kiểm tra sức khỏe &amp; hạn mức cổng trước khi hiện mã QR</strong> (khuyên bật — lưu đệm 90 giây để giữ tốc độ tải trang nhanh, gặp lỗi là chặn hiện QR ngay).
                            </span>
                        </label>

                        <label class="mayhen_admin_gateway_check_row mayhen_admin_gateway_check_row--danger">
                            <input
                                type="checkbox"
                                name="maintenance_mode"
                                value="1"
                                {{ old('maintenance_mode', (bool) ($dual['maintenance_mode'] ?? false)) ? 'checked' : '' }}
                            >
                            <span>Bật Thanh Toán Tạm Thời Bảo Trì Thủ Công (Ẩn toàn bộ mã QR ngay lập tức trên toàn website)</span>
                        </label>

                        <div>
                            <label class="mayhen_admin_label" for="maintenance_message">Thông Điệp Hiển Thị Khi Bảo Trì Thanh Toán (Tùy chọn)</label>
                            <textarea
                                id="maintenance_message"
                                name="maintenance_message"
                                rows="2"
                                class="mayhen_admin_input"
                                placeholder="Để trống để dùng thông báo mặc định: Thanh toán tạm thời bảo trì. Quý khách vui lòng KHÔNG thực hiện chuyển khoản lúc này..."
                            >{{ old('maintenance_message', $dual['maintenance_message'] ?? '') }}</textarea>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mayhen_admin_gateway_actions">
                        <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary" style="padding: 10px 24px;">
                            <span>Lưu Cấu Hình Cả 2 Cổng &amp; Áp Dụng</span>
                        </button>

                        <button type="submit" formaction="{{ route('admin.settings.banking.test_sepay') }}" formnovalidate class="mayhen_admin_btn mayhen_admin_btn_outline" style="padding: 10px 16px;">
                            Kiểm Tra SePay API
                        </button>

                        <button type="submit" formaction="{{ route('admin.settings.banking.test_tinopay') }}" formnovalidate class="mayhen_admin_btn mayhen_admin_btn_outline" style="padding: 10px 16px;">
                            Kiểm Tra TinoPay API
                        </button>
                    </div>
                </form>
            </div>

            <!-- Live VietQR Preview Card -->
            <div class="mayhen_admin_qr_preview_card">
                <span class="mayhen_admin_qr_preview_badge" id="mayhen-qr-preview-badge">
                    Đang chọn: {{ $activeLabel }}
                </span>
                <h4 style="font-size: 1rem; font-weight: 700; color: var(--mh-admin-charcoal); margin: 0 0 4px 0;">
                    Xem Trước VietQR Mẫu
                </h4>
                <div style="font-size: 0.8125rem; color: var(--mh-admin-muted); margin-bottom: 16px;">
                    Tự động đổi theo cổng SePay hoặc TinoPay bạn chọn
                </div>

                <div class="mayhen_admin_qr_image_box">
                    <img id="mayhen-qr-preview-img" src="{{ $qrUrl }}" alt="VietQR {{ $activeLabel }} Demo Preview" loading="lazy">
                </div>

                <div id="mayhen-qr-preview-name" style="font-weight: 700; font-size: 0.9375rem; color: var(--mh-admin-charcoal);">
                    {{ ($activeCfg['bank_account_name'] ?? '') ?: $bankingBrandAsciiUpper }}
                </div>
                <div id="mayhen-qr-preview-acc" class="mayhen_admin_qr_preview_acc">
                    {{ $demoVa !== '' ? 'VA nhận tiền: ' : 'STK: ' }}{{ $demoAcc }}
                </div>
                <div id="mayhen-qr-preview-root-acc" class="mayhen_admin_qr_preview_meta" {{ $demoVa !== '' && ! empty($activeCfg['bank_account']) ? '' : 'hidden' }}>
                    @if ($demoVa !== '' && ! empty($activeCfg['bank_account']))
                        TK gốc liên kết: {{ $activeCfg['bank_account'] }}
                    @endif
                </div>
                <div id="mayhen-qr-preview-bank" class="mayhen_admin_qr_preview_meta">
                    Ngân hàng: {{ ($activeCfg['bank_name'] ?? '') ?: $demoBank }} ({{ $demoBank }})
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script type="module" src="{{ asset_v('assets/admin/js/pages/banking-settings.js') }}"></script>
    @endpush
@endsection

@extends('admin.layouts.master')

@section('title', 'Cấu Hình Ngân Hàng & TinoPay')
@section('page_title', 'Cấu Hình Ngân Hàng & Cổng Thanh Toán TinoPay')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/settings.css') }}">
@endpush

@section('content')
    @php
        $avail = $paymentAvailability ?? null;
        $usage = $avail['usage'] ?? ['month' => now()->format('Y-m'), 'used' => 0, 'quota' => 0, 'remaining' => null, 'usage_percent' => 0, 'is_quota_exceeded' => false, 'is_near_limit' => false];
        $circuit = $avail['circuit'] ?? null;
        $isMaintenance = (bool) ($avail['maintenance'] ?? false);
        $bankingBrandAsciiUpper = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::ascii(\App\Models\PlatformSetting::getBrandName()));
    @endphp

    <!-- Intro & Quota Status Card -->
    <div class="mayhen_admin_card" style="margin-bottom: 24px; padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
            <div>
                <h3 style="font-size: 1.25rem; margin-bottom: 4px; color: var(--mh-admin-charcoal);">
                    Tài Khoản Thu Tiền, Tài Khoản Ảo (VA) &amp; Tích Hợp Webhook TinoPay
                </h3>
                <p style="color: var(--mh-admin-muted); font-size: 0.84375rem; margin: 0;">
                    Cấu hình ngân hàng nhận thanh toán của {{ \App\Models\PlatformSetting::getBrandName() }}. Hệ thống tự động ưu tiên Tài khoản ảo (VA) để sinh mã VietQR, đối soát tức thì qua Webhook TinoPay và tự bật <strong>Bảo trì thanh toán</strong> khi hết hạn mức.
                </p>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                @if ($isMaintenance)
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 700; background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5;">
                        ● ĐANG BẢO TRÌ THANH TOÁN ({{ $avail['code'] ?? 'MAINTENANCE' }})
                    </span>
                @else
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 700; background: #DCFCE7; color: #166534; border: 1px solid #86EFAC;">
                        ● Cổng TinoPay Đang Hoạt Động
                    </span>
                @endif
            </div>
        </div>

        <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid var(--mh-admin-border-subtle); display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; font-size: 0.8125rem;">
            <div>
                <strong>Hạn mức tháng {{ $usage['month'] }}:</strong>
                @if ((int) $usage['quota'] > 0)
                    <span>Đã xử lý <strong>{{ $usage['used'] }} / {{ $usage['quota'] }}</strong> giao dịch ({{ $usage['usage_percent'] }}%) — Còn lại: <strong>{{ $usage['remaining'] }}</strong></span>
                @else
                    <span>Đã xử lý <strong>{{ $usage['used'] }}</strong> giao dịch trong tháng (chưa đặt trần hạn mức cục bộ — vẫn tự ngắt nếu TinoPay API báo hết quota)</span>
                @endif
                @if ($isMaintenance && ! empty($avail['reason']))
                    <div style="color: #991B1B; margin-top: 4px;">
                        <strong>Lý do bảo trì:</strong> {{ $avail['reason'] }}
                    </div>
                @endif
            </div>

            @if ($circuit !== null)
                <form action="{{ route('admin.settings.banking.reset_maintenance') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary" style="padding: 8px 14px; background: #166534; border-color: #166534;">
                        Gỡ Cờ Hết Hạn Mức &amp; Mở Lại Thanh Toán
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="mayhen_admin_banking_layout">
        <!-- Form Settings -->
        <div class="mayhen_admin_card" style="padding: 28px;">
            <form action="{{ route('admin.settings.banking.update') }}" method="POST">
                @csrf

                <!-- Bank Selection -->
                <div style="margin-bottom: 20px;">
                    <label class="mayhen_admin_label" for="bank_select">Ngân Hàng Thụ Hưởng (VietQR NAPAS) <span style="color: #C62828;">*</span></label>
                    <select name="bank_code" id="bank_select" class="mayhen_admin_select" style="width: 100%;" required onchange="updateBankName(this)">
                        @foreach($supportedBanks as $bank)
                            <option
                                value="{{ $bank['code'] }}"
                                data-name="{{ $bank['short_name'] }}"
                                {{ ($bankingConfig['bank_code'] ?? '') === $bank['code'] ? 'selected' : '' }}
                            >
                                {{ $bank['short_name'] }} ({{ $bank['code'] }}) — {{ $bank['name'] }}
                            </option>
                        @endforeach
                    </select>
                    <input type="hidden" name="bank_name" id="bank_name_hidden" value="{{ $bankingConfig['bank_name'] ?? 'BIDV' }}">
                    @error('bank_code')
                        <div style="color: #C62828; font-size: 0.75rem; margin-top: 4px;">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Account Number & Virtual Account (VA) -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                    <div>
                        <label class="mayhen_admin_label" for="bank_account">Số Tài Khoản Ngân Hàng Gốc <span style="color: #C62828;">*</span></label>
                        <input
                            type="text"
                            id="bank_account"
                            name="bank_account"
                            value="{{ old('bank_account', $bankingConfig['bank_account'] ?? '') }}"
                            class="mayhen_admin_input"
                            placeholder="Ví dụ: 8803470055"
                            required
                        >
                        @error('bank_account')
                            <div style="color: #C62828; font-size: 0.75rem; margin-top: 4px;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label class="mayhen_admin_label" for="virtual_account">Số Tài Khoản Ảo TinoPay (VA — Khuyên dùng)</label>
                        <input
                            type="text"
                            id="virtual_account"
                            name="virtual_account"
                            value="{{ old('virtual_account', $bankingConfig['virtual_account'] ?? '') }}"
                            class="mayhen_admin_input"
                            placeholder="Ví dụ: 963988U7YR76"
                        >
                        <div style="font-size: 0.72rem; color: var(--mh-admin-muted); margin-top: 4px;">
                            Nếu nhập VA, mã VietQR tự động sinh theo VA này để khớp tùy chọn <em>"Chỉ gửi cho các VA"</em> trên TinoPay.
                        </div>
                        @error('virtual_account')
                            <div style="color: #C62828; font-size: 0.75rem; margin-top: 4px;">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Account Name & QR Template -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                    <div>
                        <label class="mayhen_admin_label" for="bank_account_name">Tên Chủ Tài Khoản (Không dấu) <span style="color: #C62828;">*</span></label>
                        <input
                            type="text"
                            id="bank_account_name"
                            name="bank_account_name"
                            value="{{ old('bank_account_name', $bankingConfig['bank_account_name'] ?? '') }}"
                            class="mayhen_admin_input"
                            placeholder="Ví dụ: {{ $bankingBrandAsciiUpper }}"
                            required
                        >
                        @error('bank_account_name')
                            <div style="color: #C62828; font-size: 0.75rem; margin-top: 4px;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label class="mayhen_admin_label" for="qr_template">Kiểu Mẫu VietQR</label>
                        <select name="qr_template" id="qr_template" class="mayhen_admin_select" style="width: 100%;">
                            <option value="compact" {{ ($bankingConfig['qr_template'] ?? '') === 'compact' ? 'selected' : '' }}>Nhỏ gọn (Compact - Chuẩn cho mobile)</option>
                            <option value="compact2" {{ ($bankingConfig['qr_template'] ?? '') === 'compact2' ? 'selected' : '' }}>Nhỏ gọn viền xanh (Compact2)</option>
                            <option value="qr_only" {{ ($bankingConfig['qr_template'] ?? '') === 'qr_only' ? 'selected' : '' }}>Chỉ mã QR thuần (QR Only)</option>
                            <option value="print" {{ ($bankingConfig['qr_template'] ?? '') === 'print' ? 'selected' : '' }}>Khung in đầy đủ logo (Print)</option>
                        </select>
                    </div>
                </div>

                <!-- Webhook Token & TinoPay API Token -->
                <div style="margin-bottom: 24px; padding-top: 16px; border-top: 1px solid var(--mh-admin-border-subtle);">
                    <div style="margin-bottom: 16px;">
                        <label class="mayhen_admin_label" for="webhook_secret">1. TinoPay Webhook Token (Xác thực callback từ TinoPay)</label>
                        <input
                            type="password"
                            id="webhook_secret"
                            name="webhook_secret"
                            value="{{ old('webhook_secret', $bankingConfig['webhook_secret'] ?? '') }}"
                            class="mayhen_admin_input"
                            placeholder="Nhập Token lấy tại TinoPay → Tích hợp → Webhooks"
                            autocomplete="new-password"
                        >
                        <div style="font-size: 0.75rem; color: var(--mh-admin-muted); margin-top: 6px; line-height: 1.55;">
                            URL nhận Webhook chính thức (điền trên TinoPay): <code>{{ route('webhook.tinopay') }}</code><br>
                            *(Đường dẫn cũ <code>{{ route('webhook.payment') }}</code> vẫn hoạt động tương thích song song.)*<br>
                            Hỗ trợ tự động các chuẩn header TinoPay: <code>ALLPAY-TOKEN</code>, <code>Authorization: Apikey &lt;Token&gt;</code> và <code>Authorization: Bearer &lt;Token&gt;</code>.
                        </div>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label class="mayhen_admin_label" for="api_token">2. TinoPay API Bearer Token (Dùng cho nút Kiểm tra giao dịch &amp; Cron đối soát bù)</label>
                        <input
                            type="password"
                            id="api_token"
                            name="api_token"
                            value="{{ old('api_token', $bankingConfig['api_token'] ?? '') }}"
                            class="mayhen_admin_input"
                            placeholder="Lấy tại TinoPay → Tích hợp → API token (Authorization: Bearer ...)"
                            autocomplete="new-password"
                        >
                        <div style="font-size: 0.75rem; color: var(--mh-admin-muted); margin-top: 6px; line-height: 1.55;">
                            Dùng để hệ thống gọi <code>GET /api/transactions</code> khi Admin bấm <strong>Check TinoPay</strong>, khách bấm <strong>Kiểm tra ngay</strong> và Cron tự động vớt đơn lỡ webhook.
                        </div>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label class="mayhen_admin_label" for="api_base_url">3. TinoPay API Base URL</label>
                        <input
                            type="url"
                            id="api_base_url"
                            name="api_base_url"
                            value="{{ old('api_base_url', $bankingConfig['api_base_url'] ?? 'https://pay.tino.vn') }}"
                            class="mayhen_admin_input"
                            placeholder="https://pay.tino.vn hoặc https://ipn.pay.tino.vn"
                        >
                        <div style="font-size: 0.75rem; color: var(--mh-admin-muted); margin-top: 6px; line-height: 1.55;">
                            Hệ thống tự ghép chuẩn đường dẫn <code>/api/transactions</code> theo tên miền bạn điền (mặc định <code>https://pay.tino.vn</code>).
                        </div>
                    </div>
                </div>

                <!-- Quota & Payment Maintenance Protection -->
                <div style="margin-bottom: 24px; padding: 18px; border-radius: 10px; background: #FFFBF5; border: 1px solid #F3DFC1;">
                    <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--mh-admin-charcoal); margin: 0 0 8px 0;">
                        Bảo Vệ Hạn Mức &amp; Tự Động Bảo Trì Thanh Toán
                    </h4>
                    <p style="font-size: 0.78rem; color: var(--mh-admin-muted); margin: 0 0 14px 0; line-height: 1.5;">
                        Khi số giao dịch trong tháng chạm hạn mức hoặc khi TinoPay API trả về lỗi hết hạn mức, toàn bộ trang thanh toán (Gói Plus/Pro, Cộng đồng, Metaverse 3D) sẽ tự động ẩn mã QR &amp; STK và báo <strong>"Hệ thống thanh toán đang bảo trì"</strong> để khách không chuyển tiền nhầm.
                    </p>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 14px;">
                        <div>
                            <label class="mayhen_admin_label" for="monthly_quota">Hạn Mức Giao Dịch / Tháng (0 = không giới hạn)</label>
                            <input
                                type="number"
                                id="monthly_quota"
                                name="monthly_quota"
                                min="0"
                                max="1000000"
                                value="{{ old('monthly_quota', (int) ($bankingConfig['monthly_quota'] ?? 0)) }}"
                                class="mayhen_admin_input"
                                placeholder="Ví dụ: 100"
                            >
                        </div>

                        <div style="display: flex; align-items: flex-end; padding-bottom: 8px;">
                            <label style="display: inline-flex; align-items: center; gap: 10px; cursor: pointer; font-size: 0.84375rem; font-weight: 600; color: #991B1B;">
                                <input
                                    type="checkbox"
                                    name="maintenance_mode"
                                    value="1"
                                    {{ old('maintenance_mode', (bool) ($bankingConfig['maintenance_mode'] ?? false)) ? 'checked' : '' }}
                                    style="width: 18px; height: 18px; accent-color: #B91C1C;"
                                >
                                <span>Bật Bảo Trì Thanh Toán Thủ Công (Ẩn toàn bộ mã QR ngay lập tức)</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="mayhen_admin_label" for="maintenance_message">Thông Điệp Hiển Thị Khi Bảo Trì Thanh Toán (Tùy chọn)</label>
                        <textarea
                            id="maintenance_message"
                            name="maintenance_message"
                            rows="2"
                            class="mayhen_admin_input"
                            placeholder="Để trống để dùng thông báo mặc định lịch sự nhắc khách không chuyển khoản lúc này."
                        >{{ old('maintenance_message', $bankingConfig['maintenance_message'] ?? '') }}</textarea>
                    </div>
                </div>

                <!-- Submit & Test Buttons -->
                <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                    <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary" style="padding: 10px 24px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                            <polyline points="17 21 17 13 7 13 7 21"></polyline>
                            <polyline points="7 3 7 8 15 8"></polyline>
                        </svg>
                        <span>Lưu Cấu Hình Ngân Hàng &amp; TinoPay</span>
                    </button>

                    <button type="submit" formaction="{{ route('admin.settings.banking.test_tinopay') }}" formnovalidate class="mayhen_admin_btn mayhen_admin_btn_outline" style="padding: 10px 18px;">
                        Kiểm Tra Kết Nối TinoPay API
                    </button>
                </div>
            </form>
        </div>

        <!-- Live VietQR Preview Card -->
        <div class="mayhen_admin_qr_preview_card">
            <h4 style="font-size: 1rem; font-weight: 700; color: var(--mh-admin-charcoal); margin-bottom: 4px;">
                Xem Trước VietQR Mẫu (TinoPay)
            </h4>
            <div style="font-size: 0.8125rem; color: var(--mh-admin-muted); margin-bottom: 16px;">
                Mô phỏng mã QR thanh toán hiển thị cho khách mua gói
            </div>

            @php
                $demoBank = $bankingConfig['bank_code'] ?: 'BIDV';
                $demoVa = trim((string) ($bankingConfig['virtual_account'] ?? ''));
                $demoAcc = $demoVa !== '' ? $demoVa : ($bankingConfig['bank_account'] ?: '8803470055');
                $demoName = urlencode($bankingConfig['bank_account_name'] ?: $bankingBrandAsciiUpper);
                $demoTpl = $bankingConfig['qr_template'] ?: 'compact2';
                $qrUrl = "https://img.vietqr.io/image/{$demoBank}-{$demoAcc}-{$demoTpl}.png?accountName={$demoName}&amount=99000&addInfo=MHDEMO12345";
            @endphp

            <div class="mayhen_admin_qr_image_box">
                <img src="{{ $qrUrl }}" alt="VietQR TinoPay Demo Preview" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('assets/client/images/vietqr-placeholder.png') }}';">
            </div>

            <div style="font-weight: 700; font-size: 0.9375rem; color: var(--mh-admin-charcoal);">
                {{ $bankingConfig['bank_account_name'] ?: $bankingBrandAsciiUpper }}
            </div>
            <div style="font-family: monospace; font-size: 0.875rem; color: var(--mh-admin-gold); font-weight: 600; margin: 4px 0;">
                {{ $demoVa !== '' ? 'VA nhận tiền: ' : 'STK: ' }}{{ $demoAcc }}
            </div>
            @if ($demoVa !== '' && ! empty($bankingConfig['bank_account']))
                <div style="font-size: 0.72rem; color: var(--mh-admin-muted); margin-bottom: 2px;">
                    TK gốc liên kết: {{ $bankingConfig['bank_account'] }}
                </div>
            @endif
            <div style="font-size: 0.75rem; color: var(--mh-admin-muted);">
                Ngân hàng: {{ $bankingConfig['bank_name'] ?: 'BIDV' }} ({{ $demoBank }})
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function updateBankName(select) {
                const opt = select.options[select.selectedIndex];
                const bankName = opt.getAttribute('data-name');
                if (bankName) {
                    document.getElementById('bank_name_hidden').value = bankName;
                }
            }
        </script>
    @endpush
@endsection



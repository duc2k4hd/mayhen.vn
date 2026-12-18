<?php

declare(strict_types=1);

namespace App\Services\PartnerShop;

use App\Models\PartnerShop;
use App\Models\PartnerShopAuditLog;
use App\Models\PartnerShopPayment;
use App\Models\PartnerShopPeriod;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Payments\TinoPayGatewayService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Quản lý thanh toán & gia hạn gian hàng đối tác (299.000 VND / tháng dương lịch).
 * Tái sử dụng cấu hình ngân hàng / VietQR (SePay / TinoPay) hiện có của hệ thống.
 */
class PartnerShopBillingService
{
    public function __construct(
        protected PartnerShopEntitlementService $entitlement,
        protected TinoPayGatewayService $gatewayService
    ) {}

    /**
     * Lấy cấu hình tài khoản nhận tiền thật từ Admin (không bịa tài khoản nếu chưa cấu hình).
     *
     * @return array{configured: bool, gateway: string, bank_name: string, account_number: string, account_name: string, missing_fields: list<string>}
     */
    public function getBankTransferConfig(): array
    {
        $activeGateway = strtolower((string) PlatformSetting::getValue('banking', 'active_gateway', 'sepay'));
        if ($activeGateway === 'tinopay') {
            $bankName = trim((string) PlatformSetting::getValue('banking', 'tinopay_bank_name', ''));
            $accountNumber = trim((string) PlatformSetting::getValue('banking', 'tinopay_account_number', ''));
            $accountName = trim((string) PlatformSetting::getValue('banking', 'tinopay_account_name', ''));
        } else {
            $bankName = trim((string) PlatformSetting::getValue('banking', 'bank_name', ''));
            $accountNumber = trim((string) PlatformSetting::getValue('banking', 'account_number', ''));
            $accountName = trim((string) PlatformSetting::getValue('banking', 'account_name', ''));
        }

        $missing = [];
        if ($bankName === '') {
            $missing[] = 'Ngân hàng thụ hưởng';
        }
        if ($accountNumber === '') {
            $missing[] = 'Số tài khoản thụ hưởng';
        }
        if ($accountName === '') {
            $missing[] = 'Tên chủ tài khoản';
        }

        return [
            'configured' => $missing === [],
            'gateway' => $activeGateway,
            'bank_name' => $bankName,
            'account_number' => $accountNumber,
            'account_name' => $accountName,
            'missing_fields' => $missing,
        ];
    }

    /**
     * Sinh URL ảnh QR chuyển khoản từ cấu hình hiện tại (nếu đã cấu hình).
     */
    public function buildQrUrl(PartnerShopPayment $payment): ?string
    {
        $cfg = $this->getBankTransferConfig();
        if (! $cfg['configured']) {
            return null;
        }

        if ($cfg['gateway'] === 'tinopay') {
            return $this->gatewayService->buildQrUrl(
                $payment->amount_vnd,
                $payment->request_code,
                $cfg['account_number'],
                $cfg['bank_name'],
                $cfg['account_name']
            );
        }

        return 'https://qr.sepay.vn/img?'.http_build_query([
            'acc' => $cfg['account_number'],
            'bank' => $cfg['bank_name'],
            'amount' => $payment->amount_vnd,
            'des' => $payment->request_code,
            'template' => 'compact',
        ]);
    }

    /**
     * Trích xuất mã thanh toán gian hàng đối tác (`PS...`) từ nội dung chuyển khoản webhook.
     */
    public function extractPartnerShopCode(?string $paymentCode, ?string $content): ?string
    {
        $candidates = array_filter([
            is_string($paymentCode) ? strtoupper(trim($paymentCode)) : null,
            is_string($content) ? strtoupper(trim($content)) : null,
        ]);

        foreach ($candidates as $text) {
            if (preg_match('/\b(PS[0-9]{6}[A-Z0-9]{6})\b/', $text, $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * Khởi tạo yêu cầu thanh toán phí gian hàng 299.000 VND.
     * Máy chủ tự quyết định số tiền và gian hàng; nếu đang còn hạn bắt buộc xác nhận không cộng dồn.
     */
    public function createRenewalPayment(
        PartnerShop $shop,
        User $user,
        bool $earlyRenewalConfirmed = false,
        ?Carbon $now = null
    ): PartnerShopPayment {
        $at = $this->entitlement->nowUtc($now);
        $currentlyActive = $this->entitlement->hasSellingEntitlement($shop, $at);
        $previousEndsAt = $this->entitlement->currentExpiresAt($shop);

        if ($currentlyActive && $this->entitlement->hasEverPaid($shop) && ! $earlyRenewalConfirmed) {
            throw ValidationException::withMessages([
                'early_renewal_confirmed' => 'Gian hàng vẫn còn hạn sử dụng. Vui lòng xác nhận bạn đã hiểu phần thời gian còn lại sẽ không được cộng dồn khi gia hạn sớm.',
            ]);
        }

        // Chặn bấm lặp tạo nhiều yêu cầu pending liên tiếp trong 2 phút
        $recentPending = PartnerShopPayment::query()
            ->where('partner_shop_id', $shop->id)
            ->where('status', PartnerShopPayment::STATUS_PENDING)
            ->where('created_at', '>=', $at->copy()->subMinutes(2))
            ->latest('id')
            ->first();

        if ($recentPending) {
            return $recentPending;
        }

        $cfg = $this->getBankTransferConfig();
        $expectedEndsAt = $this->entitlement->calculatePaidPeriodEndsAt($at);

        return PartnerShopPayment::create([
            'request_code' => $this->generateUniqueRequestCode($at),
            'partner_shop_id' => $shop->id,
            'user_id' => $user->id,
            'payment_type' => PartnerShopPayment::TYPE_SUBSCRIPTION,
            'amount_vnd' => PartnerShop::MONTHLY_FEE_VND,
            'currency' => 'VND',
            'payment_method' => 'bank_transfer',
            'gateway_name' => $cfg['configured'] ? $cfg['gateway'] : 'manual_transfer',
            'status' => PartnerShopPayment::STATUS_PENDING,
            'early_renewal_confirmed' => $earlyRenewalConfirmed,
            'previous_ends_at' => $previousEndsAt,
            'expected_starts_at' => $at,
            'expected_ends_at' => $expectedEndsAt,
        ]);
    }

    /**
     * Khởi tạo yêu cầu thanh toán phí chuyển mẫu giao diện (50.000 VNĐ) sau khi đã dùng hết 1 lần miễn phí.
     * Khi thanh toán thành công (webhook hoặc admin đối soát), hệ thống tự động chuyển theme_key sang targetThemeKey.
     */
    public function createThemeSwitchPayment(
        PartnerShop $shop,
        User $user,
        string $targetThemeKey,
        ?Carbon $now = null
    ): PartnerShopPayment {
        $at = $this->entitlement->nowUtc($now);
        if (! in_array($targetThemeKey, PartnerShopThemeRegistry::keys(), true)) {
            throw ValidationException::withMessages(['theme_key' => 'Mẫu giao diện không hợp lệ.']);
        }

        // Hủy yêu cầu chuyển mẫu cũ đang chờ nếu đối tác chọn mẫu khác
        PartnerShopPayment::query()
            ->where('partner_shop_id', $shop->id)
            ->where('payment_type', PartnerShopPayment::TYPE_THEME_SWITCH)
            ->where('status', PartnerShopPayment::STATUS_PENDING)
            ->where('target_theme_key', '!=', $targetThemeKey)
            ->update(['status' => PartnerShopPayment::STATUS_CANCELLED, 'admin_note' => 'Tự động hủy do đổi sang yêu cầu mẫu khác']);

        $existingPending = PartnerShopPayment::query()
            ->where('partner_shop_id', $shop->id)
            ->where('payment_type', PartnerShopPayment::TYPE_THEME_SWITCH)
            ->where('target_theme_key', $targetThemeKey)
            ->where('status', PartnerShopPayment::STATUS_PENDING)
            ->latest('id')
            ->first();

        if ($existingPending) {
            return $existingPending;
        }

        $cfg = $this->getBankTransferConfig();

        return PartnerShopPayment::create([
            'request_code' => $this->generateUniqueRequestCode($at),
            'partner_shop_id' => $shop->id,
            'user_id' => $user->id,
            'payment_type' => PartnerShopPayment::TYPE_THEME_SWITCH,
            'target_theme_key' => $targetThemeKey,
            'amount_vnd' => PartnerShop::THEME_SWITCH_FEE_VND,
            'currency' => 'VND',
            'payment_method' => 'bank_transfer',
            'gateway_name' => $cfg['configured'] ? $cfg['gateway'] : 'manual_transfer',
            'status' => PartnerShopPayment::STATUS_PENDING,
            'early_renewal_confirmed' => false,
        ]);
    }

    /**
     * Ghi nhận thanh toán thành công (từ Webhook cổng thanh toán hoặc đối soát thủ công của Admin).
     * Đảm bảo:
     * - Idempotent 100% (cùng 1 giao dịch hoặc provider_transaction_id chỉ tạo đúng 1 kỳ).
     * - Sai số tiền -> ghi nhận amount_mismatch để đối soát, KHÔNG mở gian hàng.
     * - Thông báo cũ đến muộn không ghi đè kỳ mới hơn.
     * - Gian hàng đang bị Admin khóa -> ghi nhận giao dịch hợp lệ nhưng KHÔNG tự gỡ khóa.
     *
     * @param  array<string, mixed>  $rawPayload
     * @return array{ok: bool, http_status: int, log_level: string, message: string, payment: ?PartnerShopPayment, period: ?PartnerShopPeriod}
     */
    public function settlePayment(
        string $requestCode,
        int $receivedAmountVnd,
        ?string $providerTransactionId = null,
        ?Carbon $verifiedPaidAtUtc = null,
        string $source = 'webhook',
        ?User $confirmedByAdmin = null,
        ?string $adminNote = null,
        array $rawPayload = [],
        string $currency = 'VND'
    ): array {
        $code = strtoupper(trim($requestCode));
        $txId = $providerTransactionId !== null && trim($providerTransactionId) !== ''
            ? trim($providerTransactionId)
            : null;
        $nowUtc = $this->entitlement->nowUtc();
        $appTz = (string) config('app.timezone', PartnerShop::TIMEZONE);
        $effectivePaidAt = $verifiedPaidAtUtc ? $verifiedPaidAtUtc->copy()->setTimezone($appTz) : $nowUtc;

        $result = DB::transaction(function () use (
            $code,
            $receivedAmountVnd,
            $txId,
            $effectivePaidAt,
            $nowUtc,
            $source,
            $confirmedByAdmin,
            $adminNote,
            $rawPayload,
            $currency
        ): array {
            /** @var PartnerShopPayment|null $payment */
            $payment = PartnerShopPayment::query()
                ->where('request_code', $code)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                return [
                    'ok' => false,
                    'http_status' => 404,
                    'log_level' => 'warning',
                    'message' => "Không tìm thấy yêu cầu thanh toán gian hàng {$code}.",
                    'payment' => null,
                    'period' => null,
                ];
            }

            // Chặn trùng provider_transaction_id trên giao dịch khác
            if ($txId !== null) {
                $existingByTx = PartnerShopPayment::query()
                    ->where('provider_transaction_id', $txId)
                    ->where('id', '!=', $payment->id)
                    ->first();

                if ($existingByTx) {
                    return [
                        'ok' => true,
                        'http_status' => 200,
                        'log_level' => 'info',
                        'message' => "Mã giao dịch {$txId} đã được ghi nhận trước đó ở yêu cầu {$existingByTx->request_code}.",
                        'payment' => $existingByTx,
                        'period' => $existingByTx->period,
                    ];
                }
            }

            // Đã ghi nhận thành công trước đó (idempotent)
            if ($payment->status === PartnerShopPayment::STATUS_PAID) {
                return [
                    'ok' => true,
                    'http_status' => 200,
                    'log_level' => 'info',
                    'message' => "Yêu cầu thanh toán {$code} đã được xác nhận trước đó (bỏ qua trùng lặp).",
                    'payment' => $payment,
                    'period' => $payment->period,
                ];
            }

            // Giao dịch đã bị hủy hoặc thất bại
            if (in_array($payment->status, [PartnerShopPayment::STATUS_CANCELLED, PartnerShopPayment::STATUS_FAILED], true)) {
                return [
                    'ok' => false,
                    'http_status' => 409,
                    'log_level' => 'warning',
                    'message' => "Yêu cầu thanh toán {$code} đã ở trạng thái {$payment->status}, không thể tự động kích hoạt.",
                    'payment' => $payment,
                    'period' => null,
                ];
            }

            /** @var PartnerShop $shop */
            $shop = PartnerShop::withTrashed()->where('id', $payment->partner_shop_id)->lockForUpdate()->firstOrFail();

            // Kiểm tra tiền tệ và số tiền thực nhận (bắt buộc đúng 299.000 VND)
            if (strtoupper($currency) !== 'VND' || $receivedAmountVnd !== (int) $payment->amount_vnd) {
                $before = ['status' => $payment->status, 'received_amount_vnd' => $payment->received_amount_vnd];
                $payment->update([
                    'status' => PartnerShopPayment::STATUS_AMOUNT_MISMATCH,
                    'received_amount_vnd' => max(0, $receivedAmountVnd),
                    'provider_transaction_id' => $txId ?? $payment->provider_transaction_id,
                    'raw_payload' => $rawPayload !== [] ? $rawPayload : $payment->raw_payload,
                    'admin_note' => "Sai số tiền hoặc tiền tệ: nhận {$receivedAmountVnd} {$currency} (yêu cầu {$payment->amount_vnd} VND).",
                ]);

                PartnerShopAuditLog::create([
                    'partner_shop_id' => $shop->id,
                    'actor_user_id' => $confirmedByAdmin?->id,
                    'action' => 'payment_amount_mismatch',
                    'reason' => "Ghi nhận sai số tiền cho {$code}: nhận {$receivedAmountVnd} {$currency} thay vì {$payment->amount_vnd} VND",
                    'before_json' => $before,
                    'after_json' => ['status' => PartnerShopPayment::STATUS_AMOUNT_MISMATCH, 'received_amount_vnd' => $receivedAmountVnd],
                    'created_at' => $nowUtc,
                ]);

                return [
                    'ok' => false,
                    'http_status' => 400,
                    'log_level' => 'warning',
                    'message' => "Số tiền thực nhận ({$receivedAmountVnd} {$currency}) không khớp mức phí {$payment->amount_vnd} VND. Đã lưu để đối soát.",
                    'payment' => $payment->fresh(),
                    'period' => null,
                ];
            }

            // Nhánh 1: Thanh toán chuyển mẫu giao diện (50.000 VNĐ) — tự động chuyển mẫu, KHÔNG đụng hạn gian hàng
            if ($payment->payment_type === PartnerShopPayment::TYPE_THEME_SWITCH && ! empty($payment->target_theme_key)) {
                $oldTheme = $shop->theme_key;
                $newTheme = (string) $payment->target_theme_key;

                $payment->update([
                    'status' => PartnerShopPayment::STATUS_PAID,
                    'received_amount_vnd' => $receivedAmountVnd,
                    'provider_transaction_id' => $txId ?? $payment->provider_transaction_id,
                    'paid_at' => $effectivePaidAt,
                    'confirmed_at' => $nowUtc,
                    'confirmed_by' => $confirmedByAdmin?->id,
                    'admin_note' => $adminNote ?: $payment->admin_note,
                    'raw_payload' => $rawPayload !== [] ? $rawPayload : $payment->raw_payload,
                ]);

                $shop->update([
                    'theme_key' => $newTheme,
                    'theme_switch_count' => (int) $shop->theme_switch_count + 1,
                ]);

                PartnerShopAuditLog::create([
                    'partner_shop_id' => $shop->id,
                    'actor_user_id' => $confirmedByAdmin?->id ?? $payment->user_id,
                    'actor_role' => $confirmedByAdmin ? 'admin:'.$confirmedByAdmin->role : 'system:webhook',
                    'action' => 'theme_switched_paid',
                    'resource_type' => 'partner_shop',
                    'resource_id' => $shop->id,
                    'reason' => $adminNote ?: "Tự động chuyển mẫu giao diện sang {$newTheme} sau khi nhận {$receivedAmountVnd} VND ({$code})",
                    'before_json' => ['theme_key' => $oldTheme],
                    'after_json' => ['theme_key' => $newTheme, 'request_code' => $code],
                    'result' => 'success',
                    'created_at' => $nowUtc,
                ]);

                DB::afterCommit(function () use ($shop, $newTheme, $code): void {
                    $this->entitlement->clearShopCache($shop);
                    $themeInfo = PartnerShopThemeRegistry::get($newTheme);
                    app(PartnerShopNotificationService::class)->pushInAppNotification(
                        $shop->id,
                        'billing',
                        'Đã tự động chuyển mẫu giao diện gian hàng',
                        "Thanh toán 50.000đ ({$code}) thành công. Gian hàng của bạn đã được chuyển sang {$themeInfo['name']}.",
                        route('partner_shops.show', $shop->slug),
                        "theme_switch_{$code}"
                    );
                });

                return [
                    'ok' => true,
                    'http_status' => 200,
                    'log_level' => 'success',
                    'message' => "Đã nhận 50.000đ ({$code}) và tự động chuyển gian hàng {$shop->name} sang mẫu {$newTheme}.",
                    'payment' => $payment->fresh(),
                    'period' => null,
                ];
            }

            // Nhánh 2: Thanh toán gia hạn gian hàng 299.000 VNĐ/tháng dương lịch
            $periodStartsAt = $effectivePaidAt->copy()->setTimezone((string) config('app.timezone', PartnerShop::TIMEZONE));
            $periodEndsAt = $this->entitlement->calculatePaidPeriodEndsAt($periodStartsAt);

            $beforeShop = [
                'current_period_starts_at' => $shop->current_period_starts_at?->toIso8601String(),
                'current_period_ends_at' => $shop->current_period_ends_at?->toIso8601String(),
                'is_locked' => (bool) $shop->is_locked,
            ];

            $payment->update([
                'status' => PartnerShopPayment::STATUS_PAID,
                'received_amount_vnd' => $receivedAmountVnd,
                'provider_transaction_id' => $txId ?? $payment->provider_transaction_id,
                'paid_at' => $periodStartsAt,
                'confirmed_at' => $nowUtc,
                'confirmed_by' => $confirmedByAdmin?->id,
                'admin_note' => $adminNote ?: $payment->admin_note,
                'raw_payload' => $rawPayload !== [] ? $rawPayload : $payment->raw_payload,
                'expected_starts_at' => $periodStartsAt,
                'expected_ends_at' => $periodEndsAt,
            ]);

            $period = PartnerShopPeriod::firstOrCreate(
                ['payment_id' => $payment->id],
                [
                    'partner_shop_id' => $shop->id,
                    'source' => $confirmedByAdmin ? PartnerShopPeriod::SOURCE_MANUAL_ADMIN : PartnerShopPeriod::SOURCE_PAYMENT,
                    'starts_at' => $periodStartsAt,
                    'ends_at' => $periodEndsAt,
                    'meta_json' => [
                        'source' => $source,
                        'request_code' => $payment->request_code,
                        'amount_vnd' => $receivedAmountVnd,
                    ],
                ]
            );

            // Chống thông báo cũ đến muộn ghi đè kỳ mới hơn:
            // Chỉ cập nhật hạn hiện tại nếu chưa có kỳ trả phí nào HOẶC kỳ mới kết thúc muộn hơn hạn trả phí hiện hành
            $shouldAdvanceShopPeriod = $shop->current_period_ends_at === null
                || $periodEndsAt->greaterThan($shop->current_period_ends_at->utc());

            if ($shouldAdvanceShopPeriod) {
                $shop->update([
                    'current_period_starts_at' => $periodStartsAt,
                    'current_period_ends_at' => $periodEndsAt,
                ]);
            }

            $afterShop = [
                'current_period_starts_at' => $shop->current_period_starts_at?->toIso8601String(),
                'current_period_ends_at' => $shop->current_period_ends_at?->toIso8601String(),
                'is_locked' => (bool) $shop->is_locked,
                'advanced' => $shouldAdvanceShopPeriod,
            ];

            PartnerShopAuditLog::create([
                'partner_shop_id' => $shop->id,
                'actor_user_id' => $confirmedByAdmin?->id,
                'action' => $confirmedByAdmin ? 'manual_payment_confirmed' : 'webhook_payment_confirmed',
                'reason' => $adminNote ?: "Xác nhận thanh toán {$code} ({$receivedAmountVnd} VND) từ {$source}",
                'before_json' => $beforeShop,
                'after_json' => $afterShop,
                'created_at' => $nowUtc,
            ]);

            if ($confirmedByAdmin) {
                AuditLogger::log(
                    'PARTNER_SHOP_PAYMENT_CONFIRMED',
                    'partner_shop_payment',
                    $payment->id,
                    "Xác nhận thủ công phí gian hàng {$shop->name} ({$code} - 299.000đ): {$adminNote}",
                    ['before' => $beforeShop, 'after' => $afterShop]
                );
            }

            DB::afterCommit(function () use ($shop, $payment, $period): void {
                $this->entitlement->clearShopCache($shop);
                app(PartnerShopNotificationService::class)->notifyPaymentSuccess(
                    $shop->fresh(['owner']) ?? $shop,
                    $payment->fresh() ?? $payment,
                    $period
                );
            });

            return [
                'ok' => true,
                'http_status' => 200,
                'log_level' => 'success',
                'message' => $shop->is_locked
                    ? "Đã ghi nhận thanh toán {$code} (hạn tới {$this->entitlement->formatVnDateTime($shop->current_period_ends_at)}). Gian hàng vẫn đang bị khóa bởi quản trị viên."
                    : "Đã kích hoạt kỳ bán hàng mới cho {$shop->name} đến {$this->entitlement->formatVnDateTime($shop->current_period_ends_at)}.",
                'payment' => $payment->fresh(),
                'period' => $period,
            ];
        });

        return $result;
    }

    /**
     * Đánh dấu giao dịch thất bại hoặc bị hủy — tuyệt đối giữ nguyên hạn hiện tại.
     */
    public function markPaymentStatus(PartnerShopPayment $payment, string $status, ?string $note = null): PartnerShopPayment
    {
        if (! in_array($status, [PartnerShopPayment::STATUS_FAILED, PartnerShopPayment::STATUS_CANCELLED], true)) {
            return $payment;
        }

        if ($payment->status === PartnerShopPayment::STATUS_PENDING) {
            $payment->update([
                'status' => $status,
                'admin_note' => $note ?: $payment->admin_note,
            ]);
        }

        return $payment->fresh();
    }

    protected function generateUniqueRequestCode(Carbon $at): string
    {
        $datePart = $at->copy()->setTimezone(PartnerShop::TIMEZONE)->format('ymd');

        do {
            $code = 'PS'.$datePart.strtoupper(Str::random(6));
        } while (PartnerShopPayment::query()->where('request_code', $code)->exists());

        return $code;
    }
}

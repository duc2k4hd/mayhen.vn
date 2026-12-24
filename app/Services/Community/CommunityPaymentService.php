<?php

declare(strict_types=1);

namespace App\Services\Community;

use App\Models\CommunityPartnerSubscription;
use App\Models\CommunityPost;
use App\Models\Partner;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Payments\TinoPayGatewayService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Thanh toán Cộng Đồng Mây Hẹn qua TinoPay / VietQR:
 * 1. Mã đơn CMSB + 8 ký tự: Đăng ký / Gia hạn Gói Đối tác 299.000đ / 30 ngày (đăng không giới hạn bài + kèm 1 link + huy hiệu Đối tác).
 * 2. Mã đơn CMPT + 8 ký tự: Đăng bài lẻ cho tài khoản miễn phí — 10.000đ (không link) hoặc 20.000đ (kèm 1 link an toàn).
 * Tất cả đối soát đều nguyên tử (DB::transaction + lockForUpdate + chống replay + khớp chính xác số tiền VNĐ).
 */
class CommunityPaymentService
{
    public function __construct(
        protected TinoPayGatewayService $tinoPayGateway
    ) {}

    /**
     * Kiểm tra cổng thanh toán TinoPay có sẵn sàng tiếp nhận đơn Cộng đồng mới hay đang bảo trì/hết hạn mức.
     *
     * @return array<string, mixed>
     */
    public function getPaymentAvailability(): array
    {
        return $this->tinoPayGateway->getPaymentAvailability();
    }

    /**
     * Nhận diện mã đơn Gói Đối tác Cộng đồng (chuẩn mới MHSB* hoặc legacy CMSB*).
     */
    public function isSubscriptionOrderCode(string $orderCode): bool
    {
        $code = strtoupper(trim($orderCode));
        $configured = strtoupper((string) config('community.subscription_order_prefix', 'MHSB'));

        return str_starts_with($code, $configured)
            || str_starts_with($code, 'MHSB')
            || str_starts_with($code, 'CMSB');
    }

    public function generateUniqueOrderCode(): string
    {
        $prefix = strtoupper((string) config('community.order_code_prefix', 'MHPT'));
        for ($i = 0; $i < 15; $i++) {
            $candidate = TinoPayGatewayService::generateScopedOrderCode($prefix, 6);
            if (! CommunityPost::withTrashed()->where('payment_order_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return TinoPayGatewayService::generateScopedOrderCode($prefix, 6);
    }

    public function generateUniqueSubscriptionOrderCode(): string
    {
        $prefix = strtoupper((string) config('community.subscription_order_prefix', 'MHSB'));
        for ($i = 0; $i < 15; $i++) {
            $candidate = TinoPayGatewayService::generateScopedOrderCode($prefix, 6);
            if (! CommunityPartnerSubscription::where('order_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return TinoPayGatewayService::generateScopedOrderCode($prefix, 6);
    }

    /**
     * Khởi tạo (hoặc tiếp tục) phiên thanh toán Gói Đối tác 299.000đ / 30 ngày (đăng không giới hạn bài).
     */
    public function createOrResumePartnerSubscription(User $user): CommunityPartnerSubscription
    {
        $existingPending = CommunityPartnerSubscription::query()
            ->where('user_id', $user->id)
            ->where('status', CommunityPartnerSubscription::STATUS_PENDING)
            ->where('payment_status', CommunityPartnerSubscription::PAY_UNPAID)
            ->where('payment_expires_at', '>', now())
            ->orderByDesc('id')
            ->first();

        if ($existingPending !== null) {
            return $existingPending;
        }

        $amount = (int) config('community.partner_monthly_vnd', 299000);
        $days = max(1, (int) config('community.partner_monthly_days', 30));
        $ttlMin = max(10, (int) config('community.checkout_ttl_minutes', 30));

        return CommunityPartnerSubscription::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'partner_id' => $user->partner?->id,
            'plan_code' => 'partner_monthly',
            'amount_vnd' => $amount,
            'duration_days' => $days,
            'status' => CommunityPartnerSubscription::STATUS_PENDING,
            'payment_status' => CommunityPartnerSubscription::PAY_UNPAID,
            'order_code' => $this->generateUniqueSubscriptionOrderCode(),
            'checkout_token' => bin2hex(random_bytes(32)),
            'payment_expires_at' => now()->addMinutes($ttlMin),
        ]);
    }

    /**
     * Payload checkout cho bài đăng trả lẻ (10k / 20k).
     *
     * @return array<string, mixed>
     */
    public function buildCheckoutPayload(CommunityPost $post): array
    {
        $cfg = $this->tinoPayGateway->getConfig();
        $availability = $this->tinoPayGateway->getPaymentAvailability($cfg);
        $isPaid = $post->isPaid();
        $canShowQr = ! $isPaid && $availability['available'];
        $qr = $canShowQr
            ? $this->tinoPayGateway->buildQrPayloadForCode($post->payment_order_code, (int) $post->fee_amount, $cfg)
            : null;

        $expiresAt = $post->payment_expires_at ?? now()->addMinutes((int) config('community.checkout_ttl_minutes', 30));

        return [
            'checkout_kind' => 'single_post',
            'order_code' => $post->payment_order_code,
            'checkout_token' => $post->payment_checkout_token,
            'amount' => (int) $post->fee_amount,
            'formatted_amount' => number_format((int) $post->fee_amount, 0, ',', '.').'đ',
            'payment_status' => $post->payment_status,
            'post_status' => $post->status,
            'is_paid' => $isPaid,
            'payment_maintenance' => ! $isPaid && $availability['maintenance'],
            'maintenance_message' => $availability['user_message'],
            'has_bank_config' => $canShowQr,
            'vietqr_url' => $qr['vietqr_url'] ?? null,
            'tinopay_qr_url' => $qr['tinopay_qr_url'] ?? null,
            'qr_fallback_url' => $qr['qr_fallback_url'] ?? null,
            'sepay_qr_url' => $qr['sepay_qr_url'] ?? null,
            'bank_info' => $qr['bank_info'] ?? null,
            'expires_at' => $expiresAt->toIso8601String(),
            'expires_in_seconds' => max(0, (int) now()->diffInSeconds($expiresAt, false)),
            'can_manual_verify' => $this->tinoPayGateway->canQueryApi($cfg),
            'status_url' => route('community.payment.status', ['orderCode' => $post->payment_order_code]),
            'verify_url' => route('community.payment.verify', ['orderCode' => $post->payment_order_code]),
            'success_url' => route('community.show', ['slug' => $post->slug]),
            'headline' => $post->allows_external_link
                ? 'Đăng tin kèm 1 liên kết website (20.000đ)'
                : 'Đăng tin cơ bản không liên kết (10.000đ)',
            'summary_title' => $post->title,
            'summary_meta' => "{$post->category_label} • {$post->province_name} • Hiển thị 30 ngày",
        ];
    }

    /**
     * Payload checkout cho Gói Đối tác 299.000đ / 30 ngày (đăng không giới hạn bài).
     *
     * @return array<string, mixed>
     */
    public function buildSubscriptionCheckoutPayload(CommunityPartnerSubscription $sub): array
    {
        $cfg = $this->tinoPayGateway->getConfig();
        $availability = $this->tinoPayGateway->getPaymentAvailability($cfg);
        $isPaid = $sub->isPaid();
        $canShowQr = ! $isPaid && $availability['available'];
        $qr = $canShowQr
            ? $this->tinoPayGateway->buildQrPayloadForCode($sub->order_code, (int) $sub->amount_vnd, $cfg)
            : null;

        $expiresAt = $sub->payment_expires_at ?? now()->addMinutes((int) config('community.checkout_ttl_minutes', 30));

        return [
            'checkout_kind' => 'partner_monthly',
            'order_code' => $sub->order_code,
            'checkout_token' => $sub->checkout_token,
            'amount' => (int) $sub->amount_vnd,
            'formatted_amount' => number_format((int) $sub->amount_vnd, 0, ',', '.').'đ',
            'payment_status' => $sub->payment_status,
            'post_status' => $sub->status,
            'is_paid' => $isPaid,
            'payment_maintenance' => ! $isPaid && $availability['maintenance'],
            'maintenance_message' => $availability['user_message'],
            'has_bank_config' => $canShowQr,
            'vietqr_url' => $qr['vietqr_url'] ?? null,
            'tinopay_qr_url' => $qr['tinopay_qr_url'] ?? null,
            'qr_fallback_url' => $qr['qr_fallback_url'] ?? null,
            'sepay_qr_url' => $qr['sepay_qr_url'] ?? null,
            'bank_info' => $qr['bank_info'] ?? null,
            'expires_at' => $expiresAt->toIso8601String(),
            'expires_in_seconds' => max(0, (int) now()->diffInSeconds($expiresAt, false)),
            'can_manual_verify' => $this->tinoPayGateway->canQueryApi($cfg),
            'status_url' => route('community.payment.status', ['orderCode' => $sub->order_code]),
            'verify_url' => route('community.payment.verify', ['orderCode' => $sub->order_code]),
            'success_url' => route('community.index'),
            'headline' => 'Gói Đối Tác Cộng Đồng — Đăng Không Giới Hạn (299.000đ / 30 ngày)',
            'summary_title' => 'Kích hoạt / Gia hạn đặc quyền Đối Tác 30 ngày',
            'summary_meta' => 'Đăng không giới hạn bài • Gắn 1 link web an toàn • Huy hiệu Đối tác xác thực • Cộng dồn ngày nếu gia hạn sớm',
        ];
    }

    /**
     * Điều phối chốt thanh toán Webhook TinoPay cho cả CMSB* (299k/tháng) và CMPT* (10k/20k bài lẻ).
     *
     * @return array{ok: bool, http_status: int, log_level: string, message: string, order_code: string}
     */
    public function settleFromWebhook(
        string $orderCode,
        int $amountVnd,
        ?string $providerTransId = null,
        string $source = 'TinoPay-Webhook',
        ?User $actor = null
    ): array {
        $code = strtoupper(trim($orderCode));
        if ($this->isSubscriptionOrderCode($code)) {
            return $this->settleSubscriptionFromWebhook($code, $amountVnd, $providerTransId, $source, $actor);
        }

        return $this->settleSinglePostFromWebhook($code, $amountVnd, $providerTransId, $source, $actor);
    }

    /**
     * Chốt thanh toán Gói Đối tác 299.000đ / 30 ngày (CMSB*).
     *
     * @return array{ok: bool, http_status: int, log_level: string, message: string, order_code: string}
     */
    protected function settleSubscriptionFromWebhook(
        string $code,
        int $amountVnd,
        ?string $providerTransId,
        string $source,
        ?User $actor
    ): array {
        $txId = $providerTransId !== null && trim($providerTransId) !== '' ? trim($providerTransId) : null;

        return DB::transaction(function () use ($code, $amountVnd, $txId, $source, $actor): array {
            $sub = CommunityPartnerSubscription::query()
                ->where('order_code', $code)
                ->lockForUpdate()
                ->first();

            if (! $sub) {
                return [
                    'ok' => false,
                    'http_status' => 404,
                    'log_level' => 'warning',
                    'message' => "Không tìm thấy đơn Gói Đối tác #{$code}.",
                    'order_code' => $code,
                ];
            }

            if ($sub->isPaid()) {
                return [
                    'ok' => true,
                    'http_status' => 200,
                    'log_level' => 'info',
                    'message' => "Gói Đối tác #{$code} đã được kích hoạt trước đó.",
                    'order_code' => $code,
                ];
            }

            if ($txId !== null) {
                $replayedSub = CommunityPartnerSubscription::query()
                    ->where('provider_transaction_id', $txId)
                    ->where('id', '!=', $sub->id)
                    ->exists();
                $replayedPost = CommunityPost::withTrashed()
                    ->where('provider_transaction_id', $txId)
                    ->exists();
                if ($replayedSub || $replayedPost) {
                    return [
                        'ok' => false,
                        'http_status' => 409,
                        'log_level' => 'error',
                        'message' => "Phát hiện tái sử dụng mã giao dịch [{$txId}] cho đơn #{$code}.",
                        'order_code' => $code,
                    ];
                }
            }

            $expected = (int) $sub->amount_vnd;
            if ($amountVnd !== $expected) {
                $recFmt = number_format($amountVnd, 0, ',', '.');
                $expFmt = number_format($expected, 0, ',', '.');

                return [
                    'ok' => false,
                    'http_status' => 400,
                    'log_level' => 'error',
                    'message' => "Số tiền chuyển cho Gói Đối tác #{$code} không khớp (nhận {$recFmt}đ / yêu cầu {$expFmt}đ).",
                    'order_code' => $code,
                ];
            }

            $this->activatePartnerSubscription($sub, $txId, $source, $actor);

            return [
                'ok' => true,
                'http_status' => 200,
                'log_level' => 'success',
                'message' => "Đã kích hoạt Gói Đối tác 299.000đ/30 ngày (đăng không giới hạn bài) cho đơn #{$code}.",
                'order_code' => $code,
            ];
        });
    }

    /**
     * Chốt thanh toán bài đăng lẻ 10.000đ / 20.000đ (CMPT*).
     *
     * @return array{ok: bool, http_status: int, log_level: string, message: string, order_code: string}
     */
    protected function settleSinglePostFromWebhook(
        string $code,
        int $amountVnd,
        ?string $providerTransId,
        string $source,
        ?User $actor
    ): array {
        $txId = $providerTransId !== null && trim($providerTransId) !== '' ? trim($providerTransId) : null;

        return DB::transaction(function () use ($code, $amountVnd, $txId, $source, $actor): array {
            $post = CommunityPost::query()
                ->where('payment_order_code', $code)
                ->lockForUpdate()
                ->first();

            if (! $post) {
                return [
                    'ok' => false,
                    'http_status' => 404,
                    'log_level' => 'warning',
                    'message' => "Không tìm thấy tin cộng đồng khớp mã thanh toán #{$code}.",
                    'order_code' => $code,
                ];
            }

            if ($post->isPaid()) {
                return [
                    'ok' => true,
                    'http_status' => 200,
                    'log_level' => 'info',
                    'message' => "Tin #{$code} đã được thanh toán và xuất bản trước đó.",
                    'order_code' => $code,
                ];
            }

            if ($post->payment_status === CommunityPost::PAY_REFUNDED) {
                return [
                    'ok' => false,
                    'http_status' => 409,
                    'log_level' => 'warning',
                    'message' => "Đơn tin #{$code} đã hoàn tiền, không thể kích hoạt lại.",
                    'order_code' => $code,
                ];
            }

            if ($txId !== null) {
                $replayedPost = CommunityPost::withTrashed()
                    ->where('provider_transaction_id', $txId)
                    ->where('id', '!=', $post->id)
                    ->exists();
                $replayedSub = CommunityPartnerSubscription::query()
                    ->where('provider_transaction_id', $txId)
                    ->exists();
                if ($replayedPost || $replayedSub) {
                    return [
                        'ok' => false,
                        'http_status' => 409,
                        'log_level' => 'error',
                        'message' => "Phát hiện tái sử dụng mã giao dịch [{$txId}] cho tin #{$code}.",
                        'order_code' => $code,
                    ];
                }
            }

            $expectedAmount = (int) $post->fee_amount;
            if ($amountVnd !== $expectedAmount) {
                $receivedFmt = number_format($amountVnd, 0, ',', '.');
                $expectedFmt = number_format($expectedAmount, 0, ',', '.');

                return [
                    'ok' => false,
                    'http_status' => 400,
                    'log_level' => 'error',
                    'message' => "Số tiền chuyển cho tin #{$code} không khớp (nhận {$receivedFmt}đ / yêu cầu {$expectedFmt}đ).",
                    'order_code' => $code,
                ];
            }

            $this->activatePaidPost($post, $txId, $source, $actor);

            $fmt = number_format($expectedAmount, 0, ',', '.').'đ';

            return [
                'ok' => true,
                'http_status' => 200,
                'log_level' => 'success',
                'message' => "Đã xác nhận thanh toán {$fmt} và xuất bản tin #{$code} thành công.",
                'order_code' => $code,
            ];
        });
    }

    /**
     * Đối soát trực tiếp với TinoPay API cho bất kỳ mã đơn Cộng đồng nào (CMPT* hoặc CMSB*).
     *
     * @return array{ok: bool, is_paid: bool, http_status: int, status: string, message: string}
     */
    public function reconcileOrderCodeWithSepay(
        string $orderCode,
        int $expectedAmount,
        CarbonInterface $since,
        ?User $actor = null,
        string $trigger = 'member'
    ): array {
        $cfg = $this->tinoPayGateway->getConfig();
        $gwLabel = (string) ($cfg['gateway_label'] ?? $this->tinoPayGateway->getGatewayLabel());
        if (! $this->tinoPayGateway->canQueryApi($cfg)) {
            return [
                'ok' => false,
                'is_paid' => false,
                'http_status' => 503,
                'status' => 'not_configured',
                'message' => 'Hệ thống đang chờ xác nhận tự động từ ngân hàng. Vui lòng đợi 10–30 giây sau khi chuyển khoản.',
            ];
        }

        $targetCode = strtoupper(trim($orderCode));
        $fetched = $this->tinoPayGateway->fetchRecentTransactionsByCode($targetCode, $since, $cfg);

        if (! $fetched['ok']) {
            $isQuota = (bool) ($fetched['quota_exceeded'] ?? false);

            return [
                'ok' => false,
                'is_paid' => false,
                'http_status' => $isQuota ? 503 : ($fetched['http_status'] === 429 ? 429 : 502),
                'status' => $isQuota ? 'payment_maintenance' : 'api_error',
                'message' => $isQuota
                    ? 'Thanh toán tạm thời bảo trì. Vui lòng KHÔNG thực hiện chuyển khoản lúc này và liên hệ hỗ trợ.'
                    : (string) ($fetched['error'] ?? 'Hệ thống đối soát giao dịch tạm bận. Vui lòng thử lại sau ít phút.'),
            ];
        }

        $mismatchTx = null;

        foreach ($fetched['transactions'] as $rawTx) {
            if (! is_array($rawTx)) {
                continue;
            }
            $tx = $this->tinoPayGateway->normalizeRawTransaction($rawTx);
            if ($tx['is_outgoing'] || $tx['amount_in'] === null || $tx['amount_in'] <= 0 || $tx['amount_out'] > 0) {
                continue;
            }

            if (! $this->tinoPayGateway->matchesConfiguredAccount($cfg, $tx['account_number'], $tx['virtual_account'] ?? '', $tx['sub_account'])) {
                continue;
            }

            if ($this->tinoPayGateway->extractCommunityOrderCode($tx['code'], $tx['content']) !== $targetCode) {
                continue;
            }

            if ((int) $tx['amount_in'] === $expectedAmount) {
                $settled = $this->settleFromWebhook(
                    orderCode: $targetCode,
                    amountVnd: (int) $tx['amount_in'],
                    providerTransId: $tx['provider_transaction_id'],
                    source: "{$gwLabel}-API-{$trigger}",
                    actor: $actor
                );

                if ($settled['ok']) {
                    $this->tinoPayGateway->invalidateMonthlyUsageCache();
                }

                $this->tinoPayGateway->recordAuditLog(
                    status: $settled['log_level'],
                    dbStatus: $settled['ok'] ? 'success' : 'mismatch',
                    message: $settled['message'],
                    orderCode: $targetCode,
                    amount: (int) $tx['amount_in'],
                    transactionId: $tx['provider_transaction_id'],
                    ip: request()->ip(),
                    content: $tx['content'],
                    rawPayload: $tx['raw'],
                    gateway: "{$gwLabel}-API"
                );

                return [
                    'ok' => $settled['ok'],
                    'is_paid' => $settled['ok'],
                    'http_status' => $settled['http_status'],
                    'status' => $settled['ok'] ? 'paid' : 'error',
                    'message' => $settled['message'],
                ];
            }

            $mismatchTx = $tx;
        }

        if ($mismatchTx !== null) {
            $recFmt = number_format((int) $mismatchTx['amount_in'], 0, ',', '.');
            $expFmt = number_format($expectedAmount, 0, ',', '.');

            return [
                'ok' => false,
                'is_paid' => false,
                'http_status' => 400,
                'status' => 'amount_mismatch',
                'message' => "Đã thấy giao dịch mã #{$targetCode} nhưng số tiền chưa khớp ({$recFmt}đ / yêu cầu {$expFmt}đ).",
            ];
        }

        $expFmt = number_format($expectedAmount, 0, ',', '.').'đ';

        return [
            'ok' => false,
            'is_paid' => false,
            'http_status' => 200,
            'status' => 'not_found',
            'message' => "Chưa ghi nhận giao dịch chuyển khoản khớp mã #{$targetCode} và số tiền {$expFmt}. Vui lòng thử lại sau 15 giây.",
        ];
    }

    public function adminApprovePayment(CommunityPost $post, User $admin, ?string $note = null): CommunityPost
    {
        return DB::transaction(function () use ($post, $admin, $note): CommunityPost {
            $locked = CommunityPost::query()->whereKey($post->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isPaid()) {
                $this->activatePaidPost($locked, 'ADMIN-MANUAL-'.$locked->id.'-'.now()->timestamp, 'Admin-Manual', $admin, $note);
            }

            return $locked->fresh();
        });
    }

    protected function activatePartnerSubscription(
        CommunityPartnerSubscription $sub,
        ?string $providerTransId,
        string $source,
        ?User $actor = null
    ): void {
        $user = $sub->user()->firstOrFail();
        $days = max(1, (int) ($sub->duration_days ?: config('community.partner_monthly_days', 30)));

        // Nếu đang còn hạn Gói Đối tác -> cộng dồn thêm 30 ngày mượt mà (gia hạn không mất ngày còn lại!)
        $existingLatestExpiry = CommunityPartnerSubscription::query()
            ->where('user_id', $user->id)
            ->where('id', '!=', $sub->id)
            ->currentlyActive()
            ->max('expires_at');

        $anchor = ($existingLatestExpiry && Carbon::parse((string) $existingLatestExpiry)->isFuture())
            ? Carbon::parse((string) $existingLatestExpiry)
            : now();

        // Đảm bảo user có hồ sơ Partner active để hiển thị huy hiệu Đối tác xác thực
        $partner = $user->partner;
        if ($partner === null) {
            $baseSlug = Str::slug($user->name ?: 'doi-tac') ?: 'doi-tac';
            $slug = $baseSlug.'-'.strtolower(Str::random(4));
            $partner = Partner::create([
                'user_id' => $user->id,
                'business_name' => $user->name ?: 'Đối tác Mây Hẹn',
                'slug' => $slug,
                'partner_code' => Partner::generatePartnerCode(),
                'phone' => $user->phone ?: '',
                'email' => $user->email,
                'tier' => 'gold',
                'commission_rate' => 20.00,
                'wallet_balance' => 0.00,
                'status' => 'active',
                // Mua gói Cộng đồng chỉ mở huy hiệu; quyền tạo thiệp khách và hoa hồng vẫn cần admin duyệt.
                'custom_config' => ['studio_access' => false],
            ]);
            if (! $user->isAdmin() && $user->role !== 'manager') {
                $user->forceFill(['role' => 'partner'])->save();
            }
        } elseif ($partner->isPending()) {
            // Đối tác bị đình chỉ không được tự mở khóa bằng cách mua gói.
            $partner->forceFill([
                'status' => 'active',
                'custom_config' => ['studio_access' => false] + ($partner->custom_config ?? []),
            ])->save();
        }

        $sub->forceFill([
            'partner_id' => $partner->id,
            'status' => CommunityPartnerSubscription::STATUS_ACTIVE,
            'payment_status' => CommunityPartnerSubscription::PAY_PAID,
            'paid_at' => now(),
            'starts_at' => $anchor,
            'expires_at' => $anchor->copy()->addDays($days),
            'provider_transaction_id' => $providerTransId,
        ])->save();

        AuditLogger::log(
            action: 'community_partner_subscription.activated',
            targetType: 'CommunityPartnerSubscription',
            targetId: $sub->id,
            description: "Kích hoạt Gói Đối tác 299k/30 ngày #{$sub->order_code} ({$source})",
            details: [
                'order_code' => $sub->order_code,
                'user_id' => $user->id,
                'partner_id' => $partner->id,
                'expires_at' => $sub->expires_at?->toIso8601String(),
                'actor_id' => $actor?->id,
            ]
        );
    }

    protected function activatePaidPost(
        CommunityPost $post,
        ?string $providerTransId,
        string $source,
        ?User $actor = null,
        ?string $note = null
    ): void {
        $durationDays = max(7, (int) config('community.post_duration_days', 30));
        $initialFeaturedDays = $post->billing_tier === CommunityPost::TIER_PARTNER_MONTHLY
            ? max(1, (int) config('community.initial_featured_days', 3))
            : 1;

        $targetStatus = ((float) $post->risk_score >= 80.0 && $actor === null)
            ? CommunityPost::STATUS_HIDDEN
            : CommunityPost::STATUS_PUBLISHED;

        $post->forceFill([
            'payment_status' => CommunityPost::PAY_PAID,
            'paid_at' => now(),
            'provider_transaction_id' => $providerTransId,
            'status' => $targetStatus,
            'published_at' => now(),
            'expires_at' => now()->addDays($durationDays),
            'featured_until' => now()->addDays($initialFeaturedDays),
            'moderation_note' => $note ?: ($targetStatus === CommunityPost::STATUS_HIDDEN ? 'Tạm ẩn để rà soát nội dung an toàn sau thanh toán' : $post->moderation_note),
        ])->save();

        AuditLogger::log(
            action: 'community_post.payment_settled',
            targetType: 'CommunityPost',
            targetId: $post->id,
            description: 'Xác nhận thanh toán '.number_format((int) $post->fee_amount, 0, ',', '.')."đ cho tin #{$post->payment_order_code} ({$source})",
            details: [
                'order_code' => $post->payment_order_code,
                'billing_tier' => $post->billing_tier,
                'amount' => $post->fee_amount,
                'provider_transaction_id' => $providerTransId,
                'status' => $targetStatus,
                'actor_id' => $actor?->id,
            ]
        );
    }
}

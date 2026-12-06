<?php

declare(strict_types=1);

namespace App\Services\Community;

use App\Models\CommunityPost;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Payments\SepayGatewayService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Thanh toán phí đăng bài Đối tác Cộng đồng (299.000đ / bài) qua SePay / VietQR:
 * - Mã đơn độc lập: CMPT + 8 ký tự in hoa (tách biệt hoàn toàn với mã gói thiệp MH và mã Metaverse MVMC/MVGF).
 * - Đối soát Webhook SePay & SePay User API nguyên tử (DB::transaction + lockForUpdate + chống replay + khớp chính xác 299.000đ).
 * - Chỉ kích hoạt xuất bản khi đã xác nhận thanh toán thật.
 */
class CommunityPaymentService
{
    public function __construct(
        protected SepayGatewayService $sepayGateway
    ) {}

    public function generateUniqueOrderCode(): string
    {
        $prefix = strtoupper((string) config('community.order_code_prefix', 'CMPT'));
        for ($i = 0; $i < 15; $i++) {
            $candidate = $prefix.strtoupper(Str::random(8));
            if (! CommunityPost::withTrashed()->where('payment_order_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix.strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
    }

    /**
     * Tạo payload VietQR + SePay QR + thông tin chuyển khoản cho phiên thanh toán 299k.
     *
     * @return array<string, mixed>
     */
    public function buildCheckoutPayload(CommunityPost $post): array
    {
        $cfg = $this->sepayGateway->getConfig();
        $hasBank = $this->sepayGateway->hasValidBankAccount($cfg);
        $qr = $hasBank
            ? $this->sepayGateway->buildQrPayloadForCode($post->payment_order_code, (int) $post->fee_amount, $cfg)
            : null;

        $expiresAt = $post->payment_expires_at ?? now()->addMinutes((int) config('community.checkout_ttl_minutes', 30));
        $remainingSeconds = max(0, (int) now()->diffInSeconds($expiresAt, false));

        return [
            'order_code' => $post->payment_order_code,
            'checkout_token' => $post->payment_checkout_token,
            'amount' => (int) $post->fee_amount,
            'formatted_amount' => number_format((int) $post->fee_amount, 0, ',', '.').'đ',
            'payment_status' => $post->payment_status,
            'post_status' => $post->status,
            'is_paid' => $post->isPaid(),
            'has_bank_config' => $hasBank,
            'vietqr_url' => $qr['vietqr_url'] ?? null,
            'sepay_qr_url' => $qr['sepay_qr_url'] ?? null,
            'bank_info' => $qr['bank_info'] ?? null,
            'expires_at' => $expiresAt->toIso8601String(),
            'expires_in_seconds' => $remainingSeconds,
            'can_manual_verify' => $this->sepayGateway->canQuerySepayApi($cfg),
            'status_url' => route('community.payment.status', ['orderCode' => $post->payment_order_code]),
            'verify_url' => route('community.payment.verify', ['orderCode' => $post->payment_order_code]),
            'post_url' => route('community.show', ['slug' => $post->slug]),
        ];
    }

    /**
     * Chốt thanh toán nguyên tử từ Webhook SePay cho đơn CMPT*.
     *
     * @return array{ok: bool, http_status: int, log_level: string, message: string, order_code: string}
     */
    public function settleFromWebhook(
        string $orderCode,
        int $amountVnd,
        ?string $providerTransId = null,
        string $source = 'SePay-Webhook',
        ?User $actor = null
    ): array {
        $code = strtoupper(trim($orderCode));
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
                    'message' => "Không tìm thấy tin đối tác khớp mã thanh toán #{$code}.",
                    'order_code' => $code,
                ];
            }

            if ($post->isPaid()) {
                return [
                    'ok' => true,
                    'http_status' => 200,
                    'log_level' => 'info',
                    'message' => "Tin đối tác #{$code} đã được thanh toán và xuất bản trước đó.",
                    'order_code' => $code,
                ];
            }

            if ($post->payment_status === CommunityPost::PAY_REFUNDED) {
                return [
                    'ok' => false,
                    'http_status' => 409,
                    'log_level' => 'warning',
                    'message' => "Đơn tin đối tác #{$code} đã hoàn tiền, không thể kích hoạt lại.",
                    'order_code' => $code,
                ];
            }

            // Chống replay mã giao dịch ngân hàng giữa 2 đơn khác nhau
            if ($txId !== null) {
                $replayed = CommunityPost::withTrashed()
                    ->where('provider_transaction_id', $txId)
                    ->where('id', '!=', $post->id)
                    ->exists();
                if ($replayed) {
                    return [
                        'ok' => false,
                        'http_status' => 409,
                        'log_level' => 'error',
                        'message' => "Phát hiện tái sử dụng mã giao dịch [{$txId}] cho tin đối tác #{$code}.",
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
                    'message' => "Số tiền chuyển cho tin đối tác #{$code} không khớp (nhận {$receivedFmt}đ / yêu cầu {$expectedFmt}đ).",
                    'order_code' => $code,
                ];
            }

            $this->activatePaidPost($post, $txId, $source, $actor);

            return [
                'ok' => true,
                'http_status' => 200,
                'log_level' => 'success',
                'message' => "Đã xác nhận thanh toán 299.000đ và xuất bản tin đối tác #{$code} thành công.",
                'order_code' => $code,
            ];
        });
    }

    /**
     * Đối soát trực tiếp với SePay User API khi đối tác nhấn "Tôi đã chuyển khoản — Kiểm tra ngay".
     *
     * @return array{ok: bool, is_paid: bool, http_status: int, status: string, message: string}
     */
    public function reconcileWithSepay(CommunityPost $post, ?User $actor = null, string $trigger = 'partner'): array
    {
        $post->refresh();

        if ($post->isPaid()) {
            return [
                'ok' => true,
                'is_paid' => true,
                'http_status' => 200,
                'status' => 'already_paid',
                'message' => "Tin đối tác #{$post->payment_order_code} đã được thanh toán và hiển thị công khai.",
            ];
        }

        $cfg = $this->sepayGateway->getConfig();
        if (! $this->sepayGateway->canQuerySepayApi($cfg)) {
            $msg = 'Hệ thống đang chờ Webhook tự động từ ngân hàng. Vui lòng đợi 10–30 giây sau khi chuyển khoản.';
            $this->stampCheck($post, $msg);

            return [
                'ok' => false,
                'is_paid' => false,
                'http_status' => 503,
                'status' => 'not_configured',
                'message' => $msg,
            ];
        }

        $since = $post->created_at ? $post->created_at->copy()->subDay() : now()->subDays(2);
        $fetched = $this->sepayGateway->fetchRecentTransactionsByCode($post->payment_order_code, $since, $cfg);

        if (! $fetched['ok']) {
            $msg = (string) ($fetched['error'] ?? 'Không thể kết nối SePay API lúc này.');
            $this->stampCheck($post, $msg);

            return [
                'ok' => false,
                'is_paid' => false,
                'http_status' => $fetched['http_status'] === 429 ? 429 : 502,
                'status' => 'api_error',
                'message' => $msg,
            ];
        }

        $expectedAccount = $cfg['bank_account'];
        $targetCode = strtoupper($post->payment_order_code);
        $mismatchTx = null;

        foreach ($fetched['transactions'] as $rawTx) {
            if (! is_array($rawTx)) {
                continue;
            }
            $tx = $this->sepayGateway->normalizeRawTransaction($rawTx);
            if ($tx['is_outgoing'] || $tx['amount_in'] === null || $tx['amount_in'] <= 0 || $tx['amount_out'] > 0) {
                continue;
            }

            $accountMatches = $tx['account_number'] === $expectedAccount
                || ($tx['sub_account'] !== '' && $tx['sub_account'] === $expectedAccount);
            if (! $accountMatches) {
                continue;
            }

            $detectedCode = $this->sepayGateway->extractCommunityOrderCode($tx['code'], $tx['content']);
            if ($detectedCode !== $targetCode) {
                continue;
            }

            if ((int) $tx['amount_in'] === (int) $post->fee_amount) {
                $settled = $this->settleFromWebhook(
                    orderCode: $targetCode,
                    amountVnd: (int) $tx['amount_in'],
                    providerTransId: $tx['provider_transaction_id'],
                    source: 'SePay-API-'.$trigger,
                    actor: $actor
                );

                $this->sepayGateway->recordAuditLog(
                    status: $settled['log_level'],
                    dbStatus: $settled['ok'] ? 'success' : 'mismatch',
                    message: $settled['message'],
                    orderCode: $targetCode,
                    amount: (int) $tx['amount_in'],
                    transactionId: $tx['provider_transaction_id'],
                    ip: request()->ip(),
                    content: $tx['content'],
                    rawPayload: $tx['raw'],
                    gateway: 'SePay-API'
                );

                $this->stampCheck($post, $settled['message']);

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
            $receivedFmt = number_format((int) $mismatchTx['amount_in'], 0, ',', '.');
            $expectedFmt = number_format((int) $post->fee_amount, 0, ',', '.');
            $msg = "Đã thấy giao dịch chứa mã #{$targetCode} nhưng số tiền chưa khớp ({$receivedFmt}đ / yêu cầu {$expectedFmt}đ).";
            $this->stampCheck($post, $msg);

            return [
                'ok' => false,
                'is_paid' => false,
                'http_status' => 400,
                'status' => 'amount_mismatch',
                'message' => $msg,
            ];
        }

        $msg = "Chưa ghi nhận giao dịch chuyển khoản khớp mã #{$targetCode} và số tiền 299.000đ. Nếu bạn vừa chuyển, vui lòng thử lại sau 15 giây.";
        $this->stampCheck($post, $msg);

        return [
            'ok' => false,
            'is_paid' => false,
            'http_status' => 200,
            'status' => 'not_found',
            'message' => $msg,
        ];
    }

    /**
     * Admin xác nhận thủ công đã nhận tiền chuyển khoản (có ghi AuditLogger).
     */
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

    protected function activatePaidPost(
        CommunityPost $post,
        ?string $providerTransId,
        string $source,
        ?User $actor = null,
        ?string $note = null
    ): void {
        $durationDays = max(7, (int) config('community.post_duration_days', 30));
        $initialFeaturedDays = max(1, (int) config('community.initial_featured_days', 3));

        // Nếu bài bị gắn điểm rủi ro quá cao (>= 80), vẫn ghi nhận đã thanh toán nhưng tạm ẩn chờ duyệt an toàn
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
            description: "Xác nhận thanh toán 299.000đ cho tin đối tác #{$post->payment_order_code} ({$source})",
            details: [
                'order_code' => $post->payment_order_code,
                'amount' => $post->fee_amount,
                'provider_transaction_id' => $providerTransId,
                'status' => $targetStatus,
                'actor_id' => $actor?->id,
            ]
        );
    }

    protected function stampCheck(CommunityPost $post, string $message): void
    {
        $post->forceFill([
            'last_sepay_check_at' => now(),
            'last_sepay_check_message' => mb_substr($message, 0, 185, 'UTF-8'),
        ])->save();
    }
}

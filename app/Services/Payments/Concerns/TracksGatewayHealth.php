<?php

namespace App\Services\Payments\Concerns;

use App\Models\CommunityPartnerSubscription;
use App\Models\CommunityPost;
use App\Models\MetaverseGiftOrder;
use App\Models\MetaverseMcBooking;
use App\Models\Order;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** Lượng giao dịch tháng, cầu dao (circuit breaker) và nhận diện hết hạn mức. Tách từ TinoPayGatewayService. */
trait TracksGatewayHealth
{
    /**
     * Thống kê số giao dịch thanh toán tự động đã dùng trong tháng hiện tại so với hạn mức của cổng.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{month: string, used: int, quota: int, remaining: ?int, usage_percent: float, is_quota_exceeded: bool, is_near_limit: bool}
     */
    public function getMonthlyUsageStats(?array $config = null): array
    {
        $cfg = $config ?? $this->getConfig();
        $quota = max(0, (int) ($cfg['monthly_quota'] ?? 0));
        $monthKey = now()->format('Y-m');
        $cacheKey = self::CACHE_KEY_MONTHLY_USAGE_PREFIX.$monthKey;

        $used = (int) Cache::remember($cacheKey, 60, function (): int {
            $startOfMonth = now()->startOfMonth();
            $totalPaid = 0;

            try {
                if (Schema::hasTable('orders')) {
                    $totalPaid += Order::query()
                        ->where('status', 'paid')
                        ->where('paid_at', '>=', $startOfMonth)
                        ->count();
                }

                if (Schema::hasTable('community_posts')) {
                    $totalPaid += CommunityPost::query()
                        ->where('payment_status', CommunityPost::PAY_PAID)
                        ->where('fee_amount', '>', 0)
                        ->where('paid_at', '>=', $startOfMonth)
                        ->count();
                }

                if (Schema::hasTable('community_partner_subscriptions')) {
                    $totalPaid += CommunityPartnerSubscription::query()
                        ->where('payment_status', CommunityPartnerSubscription::PAY_PAID)
                        ->where('paid_at', '>=', $startOfMonth)
                        ->count();
                }

                if (Schema::hasTable('metaverse_gift_orders')) {
                    $totalPaid += MetaverseGiftOrder::query()
                        ->where('payment_status', MetaverseGiftOrder::PAY_PAID)
                        ->where('paid_at', '>=', $startOfMonth)
                        ->count();
                }

                if (Schema::hasTable('metaverse_mc_bookings')) {
                    $totalPaid += MetaverseMcBooking::query()
                        ->where('payment_status', MetaverseMcBooking::PAY_PAID)
                        ->where('paid_at', '>=', $startOfMonth)
                        ->count();
                }
            } catch (\Throwable) {
                return $totalPaid;
            }

            return $totalPaid;
        });

        $remaining = $quota > 0 ? max(0, $quota - $used) : null;
        $usagePercent = $quota > 0 ? min(100.0, round(($used / $quota) * 100, 1)) : 0.0;
        $isQuotaExceeded = $quota > 0 && $used >= $quota;
        $isNearLimit = $quota > 0 && ! $isQuotaExceeded && $usagePercent >= 85.0;

        return [
            'month' => $monthKey,
            'used' => $used,
            'quota' => $quota,
            'remaining' => $remaining,
            'usage_percent' => $usagePercent,
            'is_quota_exceeded' => $isQuotaExceeded,
            'is_near_limit' => $isNearLimit,
        ];
    }

    /**
     * Xóa bộ đệm thống kê hạn mức tháng ngay khi chốt thanh toán mới.
     */
    public function invalidateMonthlyUsageCache(): void
    {
        Cache::forget(self::CACHE_KEY_MONTHLY_USAGE_PREFIX.now()->format('Y-m'));
    }

    /**
     * Đọc trạng thái mạch bảo vệ của một cổng cụ thể ('sepay' hoặc 'tinopay').
     *
     * @return ?array{gateway: string, kind: string, tripped_at: string, reason: string, expires_at: string}
     */
    public function getCircuitState(?string $gateway = null): ?array
    {
        $gw = $this->normalizeGateway($gateway ?? $this->getActiveGateway());
        $state = Cache::get(self::CACHE_KEY_CIRCUIT_PREFIX.$gw);
        if (! is_array($state) || empty($state['reason'])) {
            return null;
        }

        return [
            'gateway' => $gw,
            'kind' => (string) ($state['kind'] ?? 'error'),
            'tripped_at' => (string) ($state['tripped_at'] ?? now()->toIso8601String()),
            'reason' => (string) $state['reason'],
            'expires_at' => (string) ($state['expires_at'] ?? now()->addMinutes(5)->toIso8601String()),
        ];
    }

    /**
     * Alias tương thích cho tên phương thức cũ.
     *
     * @return ?array{gateway: string, kind: string, tripped_at: string, reason: string, expires_at: string}
     */
    public function getQuotaCircuitState(?string $gateway = null): ?array
    {
        return $this->getCircuitState($gateway);
    }

    /**
     * Bật mạch bảo vệ Bảo Trì Thanh Toán cho một cổng (SePay hoặc TinoPay) khi hết hạn mức hoặc lỗi API/kết nối.
     */
    public function tripGatewayCircuitBreaker(
        string $gateway,
        string $reason,
        string $kind = 'error',
        ?int $ttlSeconds = null
    ): void {
        $gw = $this->normalizeGateway($gateway);
        $gwLabel = $this->getGatewayLabel($gw);
        $ttl = $ttlSeconds ?? ($kind === 'quota' ? self::CIRCUIT_QUOTA_TTL_SECONDS : self::CIRCUIT_TRANSIENT_TTL_SECONDS);
        $ttl = max(60, $ttl);
        $expiresAt = now()->addSeconds($ttl);

        Cache::forget(self::CACHE_KEY_HEALTH_OK_PREFIX.$gw);
        Cache::put(self::CACHE_KEY_CIRCUIT_PREFIX.$gw, [
            'gateway' => $gw,
            'kind' => $kind,
            'tripped_at' => now()->toIso8601String(),
            'reason' => mb_substr(trim($reason), 0, 255),
            'expires_at' => $expiresAt->toIso8601String(),
        ], $ttl);

        try {
            AuditLogger::log(
                "{$gw}_payment_maintenance_tripped",
                'Banking',
                "{$gw}_circuit",
                "Tự động bật chế độ Thanh Toán Tạm Thời Bảo Trì cho cổng {$gwLabel} ({$kind}): ".mb_substr(trim($reason), 0, 220),
                ['gateway' => $gw, 'kind' => $kind, 'reason' => $reason, 'expires_at' => $expiresAt->toIso8601String()]
            );
        } catch (\Throwable) {
            // Không làm gián đoạn luồng xử lý chính
        }
    }

    /**
     * Alias tương thích ngược cho mạch ngắt hạn mức.
     */
    public function tripQuotaCircuitBreaker(string $reason, int $ttlSeconds = self::CIRCUIT_QUOTA_TTL_SECONDS, ?string $gateway = null): void
    {
        $this->tripGatewayCircuitBreaker($gateway ?? $this->getActiveGateway(), $reason, 'quota', $ttlSeconds);
    }

    /**
     * Gỡ mạch bảo vệ bảo trì thanh toán (cho 1 cổng hoặc cả 2 cổng).
     */
    public function clearQuotaCircuitBreaker(?User $actor = null, ?string $gateway = null): void
    {
        $targets = $gateway !== null ? [$this->normalizeGateway($gateway)] : self::SUPPORTED_GATEWAYS;
        $clearedAny = false;

        foreach ($targets as $gw) {
            if ($this->getCircuitState($gw) !== null) {
                $clearedAny = true;
            }
            Cache::forget(self::CACHE_KEY_CIRCUIT_PREFIX.$gw);
            Cache::forget(self::CACHE_KEY_HEALTH_OK_PREFIX.$gw);
        }

        $this->invalidateMonthlyUsageCache();

        if ($clearedAny) {
            try {
                AuditLogger::log(
                    'payment_maintenance_circuit_cleared',
                    'Banking',
                    'payment_circuit',
                    'Đã gỡ cờ tự động Thanh Toán Tạm Thời Bảo Trì và mở lại tiếp nhận đơn hàng ('.implode(', ', $targets).').',
                    ['actor_id' => $actor?->id, 'gateways' => $targets]
                );
            } catch (\Throwable) {
                // Best effort
            }
        }
    }

    /**
     * Kiểm tra phản hồi API có phải lỗi hết hạn mức / vượt quota / hết gói hay không.
     *
     * @param  array<string, mixed>|null  $json
     */
    public function detectQuotaExhaustionReason(int $httpStatus, ?array $json, string $rawBody = '', string $gatewayLabel = 'Cổng thanh toán'): ?string
    {
        if ($httpStatus === 402) {
            $detail = is_array($json) ? ($json['message'] ?? $json['error'] ?? '') : '';
            $detailText = is_string($detail) ? trim($detail) : '';

            return $detailText !== ''
                ? "{$gatewayLabel} trả về HTTP 402 (Hết hạn mức/gói): {$detailText}"
                : "{$gatewayLabel} trả về HTTP 402 — Tài khoản đã hết hạn mức giao dịch hoặc hết hạn gói.";
        }

        if (! in_array($httpStatus, [400, 403, 422, 429, 503], true)) {
            return null;
        }

        $haystackParts = [];
        if (is_array($json)) {
            foreach (['message', 'error', 'error_code', 'code', 'status_text'] as $k) {
                if (isset($json[$k])) {
                    $haystackParts[] = is_string($json[$k]) ? $json[$k] : (string) json_encode($json[$k]);
                }
            }
        }
        if ($rawBody !== '') {
            $haystackParts[] = mb_substr($rawBody, 0, 600);
        }

        $haystack = mb_strtolower(implode(' ', $haystackParts), 'UTF-8');
        if ($haystack === '') {
            return null;
        }

        foreach (self::QUOTA_EXHAUSTED_KEYWORDS as $keyword) {
            if (str_contains($haystack, $keyword)) {
                $snippet = trim((string) ($json['message'] ?? $json['error_code'] ?? $keyword));

                return "{$gatewayLabel} báo hết hạn mức/giới hạn dịch vụ (HTTP {$httpStatus}): {$snippet}";
            }
        }

        return null;
    }
}

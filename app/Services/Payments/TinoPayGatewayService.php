<?php

namespace App\Services\Payments;

use App\Models\CommunityPartnerSubscription;
use App\Models\CommunityPost;
use App\Models\MetaverseGiftOrder;
use App\Models\MetaverseMcBooking;
use App\Models\Order;
use App\Models\PaymentWebhookLog;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\OrderSettlementService;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Single Source of Truth cho toàn bộ giao tiếp cổng thanh toán TinoPay & VietQR:
 * - Hợp nhất cấu hình ngân hàng thụ hưởng (ưu tiên Tài khoản ảo VA cho VietQR), Webhook Token và API Bearer Token.
 * - Xác thực Webhook TinoPay (ALLPAY-TOKEN, Authorization: Apikey / Bearer, X-TinoPay-Token) kèm tương thích ngược HMAC SHA-256.
 * - Gọi chủ động TinoPay API (GET /api/transactions với Authorization: Bearer <token>) để đối soát 5 điều kiện bất biến tài chính.
 * - Bảo vệ hạn mức thanh toán (Quota & Auto-Maintenance Guard): tự động chuyển sang trạng thái "Đang bảo trì thanh toán"
 *   và ẩn toàn bộ mã QR / STK ngay khi hết hạn mức tháng, bật cờ bảo trì thủ công hoặc TinoPay API báo hết hạn mức/gói.
 */
class TinoPayGatewayService
{
    public const CACHE_KEY_MONTHLY_USAGE_PREFIX = 'mayhen_tinopay_monthly_usage_';

    public const CACHE_KEY_QUOTA_CIRCUIT = 'mayhen_tinopay_quota_circuit_tripped';

    public const DEFAULT_API_BASE_URL = 'https://pay.tino.vn';

    public const DEFAULT_MAINTENANCE_MESSAGE = 'Hệ thống thanh toán đang bảo trì tạm thời. Quý khách vui lòng KHÔNG thực hiện chuyển khoản lúc này và quay lại sau để tránh gián đoạn xử lý đơn hàng.';

    /**
     * Các giá trị placeholder mặc định tuyệt đối không dùng làm cấu hình thanh toán thật.
     *
     * @var list<string>
     */
    private const PLACEHOLDER_VALUES = [
        'SEP_TEST_SECRET_KEY_9988',
        'TINOPAY_TEST_SECRET_KEY_9988',
        'SIGN_SECRET_2026',
        '0988888888',
        '998877665544',
        'CONG TY TNHH MAY HEN ATELIER',
        'MAY HEN WEDDING ATELIER',
        'test_sepay_secret_token_123',
    ];

    /**
     * Từ khóa nhận diện phản hồi hết hạn mức / vượt quota / hết gói từ TinoPay API.
     *
     * @var list<string>
     */
    private const QUOTA_EXHAUSTED_KEYWORDS = [
        'quota',
        'out_of_quota',
        'insufficient_quota',
        'quota_exceeded',
        'limit_exceeded',
        'plan_limit',
        'transaction_limit',
        'monthly_limit',
        'max_transactions',
        'usage_limit',
        'service_suspended',
        'account_suspended',
        'plan_expired',
        'subscription_expired',
        'hạn mức',
        'han muc',
        'vượt giới hạn',
        'vuot gioi han',
        'hết lượt',
        'het luot',
        'hết hạn gói',
        'het han goi',
        'tạm ngừng dịch vụ',
    ];

    /**
     * Lấy toàn bộ cấu hình thanh toán TinoPay / VietQR đã chuẩn hóa.
     *
     * @return array{
     *     bank_code: string,
     *     bank_name: string,
     *     bank_account: string,
     *     virtual_account: string,
     *     bank_account_name: string,
     *     qr_template: string,
     *     webhook_secret: string,
     *     api_token: string,
     *     api_base_url: string,
     *     monthly_quota: int,
     *     maintenance_mode: bool,
     *     maintenance_message: string
     * }
     */
    public function getConfig(): array
    {
        $tinoConfig = [
            'bank_code' => $this->normalizeString(config('services.tinopay.bank_code')),
            'bank_name' => $this->normalizeString(config('services.tinopay.bank_name')),
            'bank_account' => $this->normalizeString(config('services.tinopay.bank_account')),
            'virtual_account' => $this->normalizeString(config('services.tinopay.virtual_account')),
            'bank_account_name' => $this->normalizeString(config('services.tinopay.bank_account_name')),
            'qr_template' => $this->normalizeString(config('services.tinopay.qr_template')),
            'webhook_secret' => $this->normalizeString(config('services.tinopay.webhook_secret')),
            'api_token' => $this->normalizeString(config('services.tinopay.api_token')),
            'api_base_url' => rtrim($this->normalizeString(config('services.tinopay.api_base_url')), '/'),
            'monthly_quota' => max(0, (int) config('services.tinopay.monthly_quota', 0)),
            'maintenance_mode' => filter_var(config('services.tinopay.maintenance_mode', false), FILTER_VALIDATE_BOOL),
            'maintenance_message' => $this->normalizeString(config('services.tinopay.maintenance_message')),
        ];

        $legacySepayConfig = [
            'bank_code' => $this->normalizeString(config('services.sepay.bank_code')),
            'bank_name' => $this->normalizeString(config('services.sepay.bank_name')),
            'bank_account' => $this->normalizeString(config('services.sepay.bank_account')),
            'virtual_account' => $this->normalizeString(config('services.sepay.virtual_account')),
            'bank_account_name' => $this->normalizeString(config('services.sepay.bank_account_name')),
            'qr_template' => $this->normalizeString(config('services.sepay.qr_template')),
            'webhook_secret' => $this->normalizeString(config('services.sepay.webhook_secret')),
            'api_token' => $this->normalizeString(config('services.sepay.api_token')),
            'api_base_url' => rtrim($this->normalizeString(config('services.sepay.api_base_url')), '/'),
        ];

        $resolveEnv = function (string $key, string $default = '') use ($tinoConfig, $legacySepayConfig): string {
            $primary = $this->normalizeString($tinoConfig[$key] ?? '');
            if ($primary !== '') {
                return $primary;
            }

            $fallback = $this->normalizeString($legacySepayConfig[$key] ?? '');
            if ($fallback !== '') {
                return $fallback;
            }

            return $default;
        };

        $envConfig = [
            'bank_code' => $resolveEnv('bank_code'),
            'bank_name' => $resolveEnv('bank_name'),
            'bank_account' => $resolveEnv('bank_account'),
            'virtual_account' => $resolveEnv('virtual_account'),
            'bank_account_name' => $resolveEnv('bank_account_name'),
            'qr_template' => $resolveEnv('qr_template', 'compact2'),
            'webhook_secret' => $resolveEnv('webhook_secret'),
            'api_token' => $resolveEnv('api_token'),
            'api_base_url' => rtrim($resolveEnv('api_base_url', self::DEFAULT_API_BASE_URL), '/'),
            'monthly_quota' => $tinoConfig['monthly_quota'],
            'maintenance_mode' => $tinoConfig['maintenance_mode'],
            'maintenance_message' => $tinoConfig['maintenance_message'] !== ''
                ? $tinoConfig['maintenance_message']
                : self::DEFAULT_MAINTENANCE_MESSAGE,
        ];

        // Trong môi trường Unit/Feature test: cô lập 100% theo config('services.tinopay.*') / config('services.sepay.*')
        if (app()->runningUnitTests()) {
            return $envConfig;
        }

        $fileConfig = $this->readBankingJsonFile();
        $dbConfig = $this->readPlatformPaymentSettings();

        $resolve = function (string $key, string $default = '') use ($fileConfig, $envConfig, $dbConfig): string {
            foreach ([$fileConfig[$key] ?? '', $envConfig[$key] ?? '', $dbConfig[$key] ?? ''] as $candidate) {
                $clean = $this->normalizeString($candidate);
                if ($clean !== '' && ! $this->isPlaceholder($clean)) {
                    return $clean;
                }
            }

            return $default;
        };

        $monthlyQuota = $envConfig['monthly_quota'];
        if (array_key_exists('monthly_quota', $fileConfig) && $fileConfig['monthly_quota'] !== '') {
            $monthlyQuota = max(0, (int) $fileConfig['monthly_quota']);
        } elseif (($dbConfig['monthly_quota'] ?? '') !== '') {
            $monthlyQuota = max(0, (int) $dbConfig['monthly_quota']);
        }

        $maintenanceMode = $envConfig['maintenance_mode'];
        if (array_key_exists('maintenance_mode', $fileConfig) && $fileConfig['maintenance_mode'] !== '') {
            $maintenanceMode = filter_var($fileConfig['maintenance_mode'], FILTER_VALIDATE_BOOL);
        } elseif (($dbConfig['maintenance_mode'] ?? '') !== '') {
            $maintenanceMode = filter_var($dbConfig['maintenance_mode'], FILTER_VALIDATE_BOOL);
        }

        $maintenanceMessage = $resolve('maintenance_message', self::DEFAULT_MAINTENANCE_MESSAGE);

        return [
            'bank_code' => $resolve('bank_code'),
            'bank_name' => $resolve('bank_name'),
            'bank_account' => $resolve('bank_account'),
            'virtual_account' => $resolve('virtual_account'),
            'bank_account_name' => $resolve('bank_account_name'),
            'qr_template' => $resolve('qr_template', 'compact2'),
            'webhook_secret' => $resolve('webhook_secret'),
            'api_token' => $resolve('api_token'),
            'api_base_url' => rtrim($resolve('api_base_url', self::DEFAULT_API_BASE_URL), '/'),
            'monthly_quota' => $monthlyQuota,
            'maintenance_mode' => $maintenanceMode,
            'maintenance_message' => $maintenanceMessage,
        ];
    }

    /**
     * Số tài khoản đích để tạo mã VietQR và hiển thị cho khách chuyển khoản:
     * ưu tiên Tài khoản ảo (VA) nếu có cấu hình (bắt buộc khi bật "Chỉ gửi cho các VA" trên TinoPay).
     *
     * @param  array<string, mixed>  $config
     */
    public function resolveQrAccountNumber(array $config): string
    {
        $va = $this->normalizeString($config['virtual_account'] ?? '');
        if ($va !== '') {
            return $va;
        }

        return $this->normalizeString($config['bank_account'] ?? '');
    }

    /**
     * Kiểm tra số tài khoản / tài khoản ảo (VA) trong giao dịch có khớp cấu hình nhận tiền của Mây Hẹn hay không.
     *
     * @param  array<string, mixed>  $config
     */
    public function matchesConfiguredAccount(
        array $config,
        ?string $accountNumber,
        ?string $virtualAccount = null,
        ?string $subAccount = null
    ): bool {
        $expectedVa = strtoupper($this->normalizeString($config['virtual_account'] ?? ''));
        $expectedRoot = strtoupper($this->normalizeString($config['bank_account'] ?? ''));

        $recvAcc = strtoupper($this->normalizeString($accountNumber));
        $recvVa = strtoupper($this->normalizeString($virtualAccount));
        $recvSub = strtoupper($this->normalizeString($subAccount));

        if ($expectedVa !== '') {
            return ($recvVa !== '' && $recvVa === $expectedVa)
                || ($recvSub !== '' && $recvSub === $expectedVa)
                || ($recvAcc !== '' && $recvAcc === $expectedVa);
        }

        if ($expectedRoot === '') {
            return false;
        }

        return ($recvAcc !== '' && $recvAcc === $expectedRoot)
            || ($recvVa !== '' && $recvVa === $expectedRoot)
            || ($recvSub !== '' && $recvSub === $expectedRoot);
    }

    /**
     * Kiểm tra tài khoản ngân hàng nhận thanh toán (hoặc VA) đã hợp lệ chưa.
     *
     * @param  array<string, mixed>|null  $config
     */
    public function hasValidBankAccount(?array $config = null): bool
    {
        $cfg = $config ?? $this->getConfig();
        $targetAccount = $this->resolveQrAccountNumber($cfg);

        return preg_match('/\A[A-Za-z0-9]{1,20}\z/', (string) $cfg['bank_code']) === 1
            && preg_match('/\A[A-Za-z0-9]{1,32}\z/', $targetAccount) === 1
            && $cfg['bank_name'] !== ''
            && $cfg['bank_account_name'] !== '';
    }

    /**
     * Kiểm tra hệ thống có thể chủ động gọi TinoPay API để đối soát hay không.
     *
     * @param  array<string, mixed>|null  $config
     */
    public function canQueryApi(?array $config = null): bool
    {
        $cfg = $config ?? $this->getConfig();

        return $cfg['api_token'] !== '' && $this->resolveQrAccountNumber($cfg) !== '';
    }

    /**
     * Alias tương thích ngược cho tên phương thức cũ.
     *
     * @param  array<string, mixed>|null  $config
     */
    public function canQuerySepayApi(?array $config = null): bool
    {
        return $this->canQueryApi($config);
    }

    /**
     * Kiểm tra xem hệ thống thanh toán có sẵn sàng tiếp nhận giao dịch mới không.
     * Chặn fail-closed toàn diện khi:
     * 1. Bật chế độ bảo trì thủ công (maintenance_mode).
     * 2. Mạch bảo vệ tự ngắt do TinoPay API trả về lỗi hết hạn mức / vượt quota / hết gói.
     * 3. Tổng số giao dịch thành công trong tháng đạt hoặc vượt monthly_quota cấu hình.
     * 4. Chưa cấu hình tài khoản ngân hàng hợp lệ.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{
     *     available: bool,
     *     maintenance: bool,
     *     code: string,
     *     reason: ?string,
     *     user_message: string,
     *     usage: array{month: string, used: int, quota: int, remaining: ?int, usage_percent: float, is_quota_exceeded: bool, is_near_limit: bool},
     *     circuit: ?array{tripped_at: string, reason: string, expires_at: string}
     * }
     */
    public function getPaymentAvailability(?array $config = null): array
    {
        $cfg = $config ?? $this->getConfig();
        $usage = $this->getMonthlyUsageStats($cfg);
        $circuit = $this->getQuotaCircuitState();
        $customMessage = $cfg['maintenance_message'] !== '' ? $cfg['maintenance_message'] : self::DEFAULT_MAINTENANCE_MESSAGE;

        if ($cfg['maintenance_mode']) {
            return [
                'available' => false,
                'maintenance' => true,
                'code' => 'MAINTENANCE_MANUAL',
                'reason' => 'Quản trị viên đang bật chế độ bảo trì thanh toán thủ công.',
                'user_message' => $customMessage,
                'usage' => $usage,
                'circuit' => $circuit,
            ];
        }

        if ($circuit !== null) {
            return [
                'available' => false,
                'maintenance' => true,
                'code' => 'QUOTA_CIRCUIT_TRIPPED',
                'reason' => $circuit['reason'],
                'user_message' => 'Hệ thống thanh toán đang bảo trì do cổng giao dịch tạm hết hạn mức xử lý tự động. Quý khách vui lòng KHÔNG chuyển khoản lúc này và quay lại sau để tránh gián đoạn xử lý đơn hàng.',
                'usage' => $usage,
                'circuit' => $circuit,
            ];
        }

        if ($usage['is_quota_exceeded']) {
            return [
                'available' => false,
                'maintenance' => true,
                'code' => 'QUOTA_EXCEEDED',
                'reason' => "Đã đạt hạn mức giao dịch TinoPay trong tháng {$usage['month']} ({$usage['used']}/{$usage['quota']} giao dịch).",
                'user_message' => 'Hệ thống thanh toán đang bảo trì do đã đạt hạn mức giao dịch tự động trong kỳ. Quý khách vui lòng KHÔNG thực hiện chuyển khoản lúc này và liên hệ bộ phận hỗ trợ hoặc quay lại sau.',
                'usage' => $usage,
                'circuit' => null,
            ];
        }

        if (! $this->hasValidBankAccount($cfg)) {
            return [
                'available' => false,
                'maintenance' => true,
                'code' => 'BANK_NOT_CONFIGURED',
                'reason' => 'Chưa cấu hình tài khoản ngân hàng / VA nhận thanh toán hợp lệ.',
                'user_message' => 'Hệ thống thanh toán đang bảo trì cấu hình ngân hàng. Quý khách vui lòng KHÔNG chuyển khoản lúc này và liên hệ quản trị viên.',
                'usage' => $usage,
                'circuit' => null,
            ];
        }

        return [
            'available' => true,
            'maintenance' => false,
            'code' => 'OK',
            'reason' => null,
            'user_message' => '',
            'usage' => $usage,
            'circuit' => null,
        ];
    }

    /**
     * Thống kê số giao dịch thanh toán tự động đã dùng trong tháng hiện tại so với hạn mức TinoPay.
     * Đệm Cache 60 giây (tự xóa cache ngay khi có giao dịch mới chốt thành công) để tốc độ tải trang O(1).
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
     * Xóa bộ đệm thống kê hạn mức tháng ngay khi chốt thanh toán mới để bộ đếm cập nhật tức thời.
     */
    public function invalidateMonthlyUsageCache(): void
    {
        Cache::forget(self::CACHE_KEY_MONTHLY_USAGE_PREFIX.now()->format('Y-m'));
    }

    /**
     * Đọc trạng thái mạch bảo vệ hết hạn mức tự động (nếu TinoPay API vừa báo hết quota / 402).
     *
     * @return ?array{tripped_at: string, reason: string, expires_at: string}
     */
    public function getQuotaCircuitState(): ?array
    {
        $state = Cache::get(self::CACHE_KEY_QUOTA_CIRCUIT);
        if (! is_array($state) || empty($state['reason'])) {
            return null;
        }

        return [
            'tripped_at' => (string) ($state['tripped_at'] ?? now()->toIso8601String()),
            'reason' => (string) $state['reason'],
            'expires_at' => (string) ($state['expires_at'] ?? now()->addHours(6)->toIso8601String()),
        ];
    }

    /**
     * Bật mạch bảo vệ bảo trì thanh toán tự động khi TinoPay báo hết hạn mức / vượt quota.
     */
    public function tripQuotaCircuitBreaker(string $reason, int $ttlSeconds = 21600): void
    {
        $ttl = max(300, $ttlSeconds);
        $expiresAt = now()->addSeconds($ttl);

        Cache::put(self::CACHE_KEY_QUOTA_CIRCUIT, [
            'tripped_at' => now()->toIso8601String(),
            'reason' => mb_substr(trim($reason), 0, 255),
            'expires_at' => $expiresAt->toIso8601String(),
        ], $ttl);

        try {
            AuditLogger::log(
                'tinopay_quota_maintenance_tripped',
                'Banking',
                'tinopay_quota',
                'Tự động bật chế độ Bảo Trì Thanh Toán do TinoPay báo hết hạn mức / vượt giới hạn: '.mb_substr(trim($reason), 0, 220),
                ['reason' => $reason, 'expires_at' => $expiresAt->toIso8601String()]
            );
        } catch (\Throwable) {
            // Không làm gián đoạn luồng xử lý chính
        }
    }

    /**
     * Gỡ mạch bảo vệ bảo trì thanh toán sau khi Admin nâng hạn mức hoặc kiểm tra kết nối thành công.
     */
    public function clearQuotaCircuitBreaker(?User $actor = null): void
    {
        $hadCircuit = $this->getQuotaCircuitState() !== null;
        Cache::forget(self::CACHE_KEY_QUOTA_CIRCUIT);
        $this->invalidateMonthlyUsageCache();

        if ($hadCircuit) {
            try {
                AuditLogger::log(
                    'tinopay_quota_maintenance_cleared',
                    'Banking',
                    'tinopay_quota',
                    'Đã gỡ cờ tự động Bảo Trì Thanh Toán TinoPay và mở lại tiếp nhận đơn hàng.',
                    ['actor_id' => $actor?->id]
                );
            } catch (\Throwable) {
                // Best effort
            }
        }
    }

    /**
     * Kiểm tra phản hồi API có phải lỗi hết hạn mức / hết gói / vượt giới hạn dịch vụ TinoPay hay không.
     *
     * @param  array<string, mixed>|null  $json
     */
    public function detectQuotaExhaustionReason(int $httpStatus, ?array $json, string $rawBody = ''): ?string
    {
        if ($httpStatus === 402) {
            $detail = is_array($json) ? ($json['message'] ?? $json['error'] ?? '') : '';
            $detailText = is_string($detail) ? trim($detail) : '';

            return $detailText !== ''
                ? "TinoPay trả về HTTP 402 (Hết hạn mức/gói): {$detailText}"
                : 'TinoPay trả về HTTP 402 — Tài khoản TinoPay đã hết hạn mức giao dịch hoặc hết hạn gói.';
        }

        if (! in_array($httpStatus, [400, 403, 422, 429, 503], true)) {
            return null;
        }

        $haystackParts = [];
        if (is_array($json)) {
            foreach (['message', 'error', 'error_code', 'code', 'status_text'] as $k) {
                if (isset($json[$k])) {
                    $haystackParts[] = is_string($json[$k]) ? $json[$k] : json_encode($json[$k]);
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

                return "TinoPay API báo hết hạn mức/giới hạn dịch vụ (HTTP {$httpStatus}): {$snippet}";
            }
        }

        return null;
    }

    /**
     * Nhận diện loại API Base URL để ghép đúng endpoint lấy danh sách giao dịch:
     * - TinoPay công khai: https://pay.tino.vn -> /api/transactions
     * - TinoPay IPN: https://ipn.pay.tino.vn -> /api/transactions
     * - Tino Client API: https://api.tino.vn/v1/service/{id}/tinopay -> /transactions
     * - Tương thích test cũ SePay v2/v1 nếu cấu hình URL chứa userapi.sepay.vn hoặc /userapi
     */
    public function resolveTransactionsEndpoint(string $apiBaseUrl): string
    {
        $base = rtrim(trim($apiBaseUrl), '/');
        $lower = strtolower($base);

        if ($base === '') {
            return self::DEFAULT_API_BASE_URL.'/api/transactions';
        }

        if (str_ends_with($lower, '/transactions') || str_ends_with($lower, '/transactions/list')) {
            return $base;
        }

        // Legacy SePay v1 (/userapi)
        if (str_ends_with($lower, '/userapi') || str_contains($lower, 'my.sepay.vn/userapi')) {
            return $base.'/transactions/list';
        }

        // Legacy SePay v2 hoặc Tino API đã có sẵn /api hoặc /tinopay ở cuối
        if (str_ends_with($lower, '/api')
            || str_ends_with($lower, '/v2')
            || str_contains($lower, 'userapi.sepay.vn')
            || str_contains($lower, 'userapi-sandbox.sepay.vn')
            || str_ends_with($lower, '/tinopay')) {
            return $base.'/transactions';
        }

        return $base.'/api/transactions';
    }

    /**
     * Nhận diện chuẩn SePay API v2 / TinoPay REST (dùng phân trang page/per_page thay vì /transactions/list).
     */
    public function isApiV2(?string $apiBaseUrl = null): bool
    {
        $base = strtolower(rtrim($apiBaseUrl ?? $this->getConfig()['api_base_url'], '/'));

        if (str_ends_with($base, '/userapi') || str_contains($base, 'my.sepay.vn/userapi')) {
            return false;
        }

        return true;
    }

    /**
     * Nhận diện cấu hình hiện tại đang dùng endpoint TinoPay chính thức.
     */
    public function isTinoPayEndpoint(?string $apiBaseUrl = null): bool
    {
        $base = strtolower(rtrim($apiBaseUrl ?? $this->getConfig()['api_base_url'], '/'));

        return str_contains($base, 'tino.vn') || str_contains($base, 'tinopay');
    }

    /**
     * Tạo liên kết mã QR thanh toán VietQR (chính & dự phòng) cho bất kỳ mã đơn và số tiền nào.
     * Tự động ưu tiên Số tài khoản ảo (VA) khi có cấu hình trên TinoPay.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{
     *     vietqr_url: string,
     *     tinopay_qr_url: string,
     *     qr_fallback_url: string,
     *     sepay_qr_url: string,
     *     bank_info: array{
     *         bank_code: string,
     *         bank_name: string,
     *         account_number: string,
     *         root_account_number: string,
     *         virtual_account: string,
     *         is_virtual_account: bool,
     *         account_name: string,
     *         content: string
     *     }
     * }
     */
    public function buildQrPayloadForCode(string $orderCode, int $amount, ?array $config = null): array
    {
        $cfg = $config ?? $this->getConfig();
        $template = preg_match('/\A[A-Za-z0-9_-]{1,30}\z/', (string) $cfg['qr_template']) === 1
            ? (string) $cfg['qr_template']
            : 'compact2';
        $cleanCode = strtoupper(trim($orderCode));
        $qrAccount = $this->resolveQrAccountNumber($cfg);
        $hasVa = $this->normalizeString($cfg['virtual_account'] ?? '') !== '';

        $vietQrUrl = 'https://img.vietqr.io/image/'
            .rawurlencode((string) $cfg['bank_code']).'-'
            .rawurlencode($qrAccount).'-'
            .rawurlencode($template).'.png?'
            .http_build_query([
                'amount' => $amount,
                'addInfo' => $cleanCode,
                'accountName' => $cfg['bank_account_name'],
            ]);

        $fallbackTemplate = $template === 'compact' ? 'qr_only' : 'compact';
        $fallbackQrUrl = 'https://img.vietqr.io/image/'
            .rawurlencode((string) $cfg['bank_code']).'-'
            .rawurlencode($qrAccount).'-'
            .rawurlencode($fallbackTemplate).'.png?'
            .http_build_query([
                'amount' => $amount,
                'addInfo' => $cleanCode,
                'accountName' => $cfg['bank_account_name'],
            ]);

        return [
            'vietqr_url' => $vietQrUrl,
            'tinopay_qr_url' => $vietQrUrl,
            'qr_fallback_url' => $fallbackQrUrl,
            'sepay_qr_url' => $fallbackQrUrl,
            'bank_info' => [
                'bank_code' => (string) $cfg['bank_code'],
                'bank_name' => (string) $cfg['bank_name'],
                'account_number' => $qrAccount,
                'root_account_number' => (string) $cfg['bank_account'],
                'virtual_account' => (string) ($cfg['virtual_account'] ?? ''),
                'is_virtual_account' => $hasVa,
                'account_name' => (string) $cfg['bank_account_name'],
                'content' => $cleanCode,
            ],
        ];
    }

    /**
     * Tạo liên kết mã QR thanh toán VietQR cho đơn hàng Order.
     *
     * @param  array<string, mixed>|null  $config
     * @return array<string, mixed>
     */
    public function buildQrPayload(Order $order, ?array $config = null): array
    {
        return $this->buildQrPayloadForCode($order->order_code, (int) $order->amount, $config);
    }

    /**
     * Xác thực request Webhook từ TinoPay:
     * 1. Chuẩn TinoPay chính thức: `ALLPAY-TOKEN: <TOKEN>`
     * 2. Chuẩn `Authorization: Apikey <TOKEN>` hoặc `Authorization: Bearer <TOKEN>`
     * 3. Header dự phòng: `X-TinoPay-Token`, `X-TinoPay-Api-Key`, `X-Webhook-Token`, `X-SePay-Api-Key`
     * 4. Tương thích ngược HMAC SHA-256 (`X-SePay-Timestamp` + `X-SePay-Signature`).
     *
     * @return array{ok: bool, http_status: int, method: string, error: ?string}
     */
    public function verifyWebhookRequest(Request $request): array
    {
        $cfg = $this->getConfig();
        $secret = $cfg['webhook_secret'];

        if ($secret === '') {
            return [
                'ok' => false,
                'http_status' => 503,
                'method' => 'none',
                'error' => 'Webhook is not configured',
            ];
        }

        // 1. Header ALLPAY-TOKEN (chuẩn chính thức tinovn/laravel-tinopay)
        $allpayToken = $this->normalizeString($request->header('ALLPAY-TOKEN'));
        if ($allpayToken !== '') {
            if (hash_equals($secret, $allpayToken)) {
                return [
                    'ok' => true,
                    'http_status' => 200,
                    'method' => 'tinopay_allpay_token',
                    'error' => null,
                ];
            }

            return [
                'ok' => false,
                'http_status' => 401,
                'method' => 'tinopay_allpay_token',
                'error' => 'Unauthorized',
            ];
        }

        // 2. Authorization: Apikey <TOKEN> hoặc Bearer <TOKEN>
        $authHeader = $this->extractAuthorizationHeader($request);
        if ($authHeader !== '' && preg_match('/\A(Apikey|Bearer)\s+(.+)\z/i', $authHeader, $matches) === 1) {
            $scheme = strtolower($matches[1]);
            $providedKey = trim($matches[2]);
            if ($providedKey !== '' && hash_equals($secret, $providedKey)) {
                return [
                    'ok' => true,
                    'http_status' => 200,
                    'method' => "tinopay_{$scheme}",
                    'error' => null,
                ];
            }

            return [
                'ok' => false,
                'http_status' => 401,
                'method' => "tinopay_{$scheme}",
                'error' => 'Unauthorized',
            ];
        }

        // 3. Header dự phòng khi reverse-proxy/CGI ẩn Authorization
        foreach ([
            'X-TinoPay-Token' => 'tinopay_token_header',
            'X-TinoPay-Api-Key' => 'tinopay_apikey_header',
            'X-Webhook-Token' => 'webhook_token_header',
            'X-SePay-Api-Key' => 'sepay_apikey_header',
        ] as $headerName => $methodName) {
            $val = $this->normalizeString($request->header($headerName));
            if ($val !== '') {
                if (hash_equals($secret, $val)) {
                    return [
                        'ok' => true,
                        'http_status' => 200,
                        'method' => $methodName,
                        'error' => null,
                    ];
                }

                return [
                    'ok' => false,
                    'http_status' => 401,
                    'method' => $methodName,
                    'error' => 'Unauthorized',
                ];
            }
        }

        // 4. Chuẩn HMAC SHA-256 tương thích ngược
        $timestamp = $request->header('X-SePay-Timestamp');
        $signature = $request->header('X-SePay-Signature');
        if (! is_string($timestamp) || preg_match('/\A[0-9]{1,12}\z/', $timestamp) !== 1
            || abs(now()->timestamp - (int) $timestamp) > 300
            || ! is_string($signature) || preg_match('/\Asha256=[a-f0-9]{64}\z/', $signature) !== 1) {
            return [
                'ok' => false,
                'http_status' => 401,
                'method' => 'hmac',
                'error' => 'Unauthorized',
            ];
        }

        $expectedSignature = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        if (! hash_equals($expectedSignature, $signature)) {
            return [
                'ok' => false,
                'http_status' => 401,
                'method' => 'hmac',
                'error' => 'Unauthorized',
            ];
        }

        return [
            'ok' => true,
            'http_status' => 200,
            'method' => 'hmac',
            'error' => null,
        ];
    }

    /**
     * Bóc tách chính xác mã đơn hàng Mây Hẹn (MH + 10 ký tự hoặc legacy 8 ký tự) theo ranh giới từ nghiêm ngặt.
     */
    public function extractOrderCode(?string $paymentCode, string $content): ?string
    {
        if (is_string($paymentCode)) {
            $trimmedCode = trim($paymentCode);
            if (preg_match('/\AMH(?:[A-Z0-9]{10}|[A-Z0-9]{8})\z/i', $trimmedCode) === 1) {
                return strtoupper($trimmedCode);
            }
        }

        if (preg_match('/(?<![A-Z0-9])MH(?:[A-Z0-9]{10}|[A-Z0-9]{8})(?![A-Z0-9])/i', $content, $matches) === 1) {
            return strtoupper($matches[0]);
        }

        return null;
    }

    /**
     * Trích xuất mã đơn dịch vụ bên trong Wedding Metaverse (MVMC* cho Paid MC, MVGF* cho Quà hiệu ứng 3D).
     */
    public function extractMetaverseOrderCode(?string $paymentCode, string $content): ?string
    {
        if (is_string($paymentCode)) {
            $trimmedCode = trim($paymentCode);
            if (preg_match('/\AMV(?:MC|GF)[A-Z0-9]{8}\z/i', $trimmedCode) === 1) {
                return strtoupper($trimmedCode);
            }
        }

        if (preg_match('/(?<![A-Z0-9])MV(?:MC|GF)[A-Z0-9]{8}(?![A-Z0-9])/i', $content, $matches) === 1) {
            return strtoupper($matches[0]);
        }

        return null;
    }

    /**
     * Trích xuất mã đơn Cộng đồng Cưới hỏi (CMPT* bài lẻ, CMSB* gói đối tác 299k/tháng).
     */
    public function extractCommunityOrderCode(?string $paymentCode, string $content): ?string
    {
        if (is_string($paymentCode)) {
            $trimmedCode = trim($paymentCode);
            if (preg_match('/\ACM(?:PT|SB)[A-Z0-9]{8}\z/i', $trimmedCode) === 1) {
                return strtoupper($trimmedCode);
            }
        }

        if (preg_match('/(?<![A-Z0-9])CM(?:PT|SB)[A-Z0-9]{8}(?![A-Z0-9])/i', $content, $matches) === 1) {
            return strtoupper($matches[0]);
        }

        return null;
    }

    /**
     * Parse số tiền dương VNĐ từ giao dịch API (chấp nhận "199000.00" hoặc 199000, từ chối số lẻ ".50").
     */
    public function parseApiAmountVnd(mixed $rawAmount): ?int
    {
        if (is_bool($rawAmount) || $rawAmount === null) {
            return null;
        }

        if (is_int($rawAmount)) {
            return $rawAmount > 0 ? $rawAmount : null;
        }

        if (is_float($rawAmount)) {
            if ($rawAmount <= 0 || floor($rawAmount) !== $rawAmount) {
                return null;
            }

            return (int) $rawAmount;
        }

        if (is_string($rawAmount)) {
            $trimmed = trim($rawAmount);
            if (preg_match('/\A([0-9]+)(?:\.0+)?\z/', $trimmed, $m) === 1) {
                $val = (int) $m[1];

                return $val > 0 ? $val : null;
            }
        }

        return null;
    }

    /**
     * Kiểm tra kết nối trực tiếp tới TinoPay API (GET /api/transactions với Authorization: Bearer).
     * Nếu kết nối thành công -> tự động gỡ mạch ngắt bảo trì quota (nếu có).
     *
     * @return array{ok: bool, latency_ms: float, transaction_count: int, api_version: string, message: string}
     */
    public function testApiConnection(): array
    {
        $start = microtime(true);
        $cfg = $this->getConfig();
        $isTino = $this->isTinoPayEndpoint($cfg['api_base_url']);
        $versionLabel = $isTino ? 'TinoPay' : ($this->isApiV2($cfg['api_base_url']) ? 'v2' : 'v1');

        if ($cfg['api_token'] === '') {
            return [
                'ok' => false,
                'latency_ms' => 0.0,
                'transaction_count' => 0,
                'api_version' => $versionLabel,
                'message' => 'Chưa cấu hình TinoPay API Bearer Token (TINOPAY_API_TOKEN).',
            ];
        }

        $query = $isTino
            ? ['limit' => 5, 'per_page' => 5]
            : ($this->isApiV2($cfg['api_base_url']) ? ['per_page' => 5] : ['limit' => 5]);

        if (! $isTino && ! $this->isApiV2($cfg['api_base_url']) && $cfg['bank_account'] !== '') {
            $query['account_number'] = $cfg['bank_account'];
        }

        $result = $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 10, allowRetry: false);
        $latency = round((microtime(true) - $start) * 1000, 2);

        if (! $result['ok']) {
            return [
                'ok' => false,
                'latency_ms' => $latency,
                'transaction_count' => 0,
                'api_version' => $versionLabel,
                'message' => (string) $result['error'],
            ];
        }

        // API hoạt động bình thường -> gỡ cờ mạch ngắt bảo trì tự động (nếu trước đó từng bị ngắt do hết quota)
        $this->clearQuotaCircuitBreaker();
        $count = count($result['transactions']);

        return [
            'ok' => true,
            'latency_ms' => $latency,
            'transaction_count' => $count,
            'api_version' => $versionLabel,
            'message' => "Kết nối TinoPay API ({$versionLabel}) thành công ({$latency} ms) — truy vấn được {$count} giao dịch gần nhất.",
        ];
    }

    /**
     * Gọi TinoPay API lấy danh sách giao dịch gần đây cho 1 đơn hàng cụ thể.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{ok: bool, http_status: int, retry_after: ?int, quota_exceeded: bool, error: ?string, transactions: array<int, array<string, mixed>>, has_more: bool}
     */
    public function fetchRecentTransactions(Order $order, ?array $config = null): array
    {
        $cfg = $config ?? $this->getConfig();
        if (! $this->canQueryApi($cfg)) {
            return [
                'ok' => false,
                'http_status' => 503,
                'retry_after' => null,
                'quota_exceeded' => false,
                'error' => 'Chưa cấu hình TinoPay API Bearer Token hoặc Số tài khoản thụ hưởng.',
                'transactions' => [],
                'has_more' => false,
            ];
        }

        $minDate = ($order->created_at ? $order->created_at->copy()->subDay() : now()->subDays(7))->format('Y-m-d');
        $query = $this->buildTransactionsQuery($cfg, strtoupper($order->order_code), $minDate, limit: 50);

        return $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 12, allowRetry: true);
    }

    /**
     * Gọi TinoPay API lấy giao dịch gần đây theo mã đơn bất kỳ (phục vụ đối soát tin đối tác CMPT* / CMSB*).
     *
     * @param  array<string, mixed>|null  $config
     * @return array{ok: bool, http_status: int, retry_after: ?int, quota_exceeded: bool, error: ?string, transactions: array<int, array<string, mixed>>, has_more: bool}
     */
    public function fetchRecentTransactionsByCode(string $orderCode, CarbonInterface $since, ?array $config = null): array
    {
        $cfg = $config ?? $this->getConfig();
        if (! $this->canQueryApi($cfg)) {
            return [
                'ok' => false,
                'http_status' => 503,
                'retry_after' => null,
                'quota_exceeded' => false,
                'error' => 'Chưa cấu hình TinoPay API Bearer Token hoặc Số tài khoản thụ hưởng.',
                'transactions' => [],
                'has_more' => false,
            ];
        }

        $minDate = $since->format('Y-m-d');
        $query = $this->buildTransactionsQuery($cfg, strtoupper(trim($orderCode)), $minDate, limit: 50);

        return $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 12, allowRetry: true);
    }

    /**
     * Chuẩn hóa bản ghi giao dịch thô từ TinoPay API cho các dịch vụ đối soát mở rộng.
     *
     * @param  array<string, mixed>  $rawTx
     * @return array<string, mixed>
     */
    public function normalizeRawTransaction(array $rawTx): array
    {
        return $this->normalizeApiTransaction($rawTx);
    }

    /**
     * Đối soát hàng loạt các đơn hàng đang chờ (pending) trong Cron Production chỉ bằng 1–2 HTTP call duy nhất.
     *
     * @param  iterable<int, Order>  $orders
     * @param  array<string, mixed>|null  $config
     * @return array{
     *     ok: bool,
     *     api_requests: int,
     *     scanned_transactions: int,
     *     settled_count: int,
     *     mismatch_count: int,
     *     rate_limited: bool,
     *     quota_exceeded: bool,
     *     error: ?string,
     *     settled_order_codes: array<int, string>
     * }
     */
    public function reconcilePendingOrdersBatch(iterable $orders, ?array $config = null, int $maxPages = 2): array
    {
        $orderList = $orders instanceof Collection ? $orders->values() : collect($orders)->values();
        if ($orderList->isEmpty()) {
            return [
                'ok' => true,
                'api_requests' => 0,
                'scanned_transactions' => 0,
                'settled_count' => 0,
                'mismatch_count' => 0,
                'rate_limited' => false,
                'quota_exceeded' => false,
                'error' => null,
                'settled_order_codes' => [],
            ];
        }

        $cfg = $config ?? $this->getConfig();
        if (! $this->canQueryApi($cfg)) {
            return [
                'ok' => false,
                'api_requests' => 0,
                'scanned_transactions' => 0,
                'settled_count' => 0,
                'mismatch_count' => 0,
                'rate_limited' => false,
                'quota_exceeded' => false,
                'error' => 'Chưa cấu hình TinoPay API Bearer Token hoặc Số tài khoản thụ hưởng.',
                'settled_order_codes' => [],
            ];
        }

        $oldestCreatedAt = $orderList
            ->map(fn (Order $o) => $o->created_at)
            ->filter()
            ->sort()
            ->first();
        $minDate = ($oldestCreatedAt ? $oldestCreatedAt->copy()->subDay() : now()->subDays(2))->format('Y-m-d');

        $isV2 = $this->isApiV2($cfg['api_base_url']);
        $maxPages = max(1, min(3, $maxPages));
        $allRawTransactions = [];
        $apiRequests = 0;

        for ($page = 1; $page <= $maxPages; $page++) {
            if ($page > 1 && ! app()->runningUnitTests()) {
                usleep(360000);
            }

            $query = $this->buildTransactionsQuery($cfg, null, $minDate, limit: 100, page: $page);
            $fetched = $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 12, allowRetry: true);
            $apiRequests++;

            if (! $fetched['ok']) {
                return [
                    'ok' => false,
                    'api_requests' => $apiRequests,
                    'scanned_transactions' => count($allRawTransactions),
                    'settled_count' => 0,
                    'mismatch_count' => 0,
                    'rate_limited' => $fetched['http_status'] === 429 && ! $fetched['quota_exceeded'],
                    'quota_exceeded' => $fetched['quota_exceeded'],
                    'error' => $fetched['error'],
                    'settled_order_codes' => [],
                ];
            }

            foreach ($fetched['transactions'] as $tx) {
                $allRawTransactions[] = $tx;
            }

            if (! $isV2 || ! $fetched['has_more']) {
                break;
            }
        }

        // Lập chỉ mục giao dịch tiền vào hợp lệ theo mã đơn hàng MH... một lần duy nhất O(M)
        $indexedByCode = $this->indexValidIncomingTransactions($allRawTransactions, $cfg);

        $settledCount = 0;
        $mismatchCount = 0;
        $settledOrderCodes = [];

        foreach ($orderList as $order) {
            $order->refresh();
            if ($order->status !== 'pending') {
                continue;
            }

            $targetCode = strtoupper($order->order_code);
            $candidates = $indexedByCode[$targetCode] ?? [];
            if ($candidates === []) {
                continue;
            }

            [$exactMatch, $amountMismatchCandidate] = $this->selectOrderTransactionMatch($order, $candidates);

            if ($exactMatch !== null) {
                $providerTransId = $exactMatch['provider_transaction_id'];
                $settlement = app(OrderSettlementService::class)->settleFromSepayApi(
                    $order->id,
                    (int) $exactMatch['amount_in'],
                    $providerTransId,
                    $exactMatch,
                    null,
                    'cron_reconcile'
                );

                $this->recordAuditLog(
                    status: $settlement['log_level'],
                    dbStatus: $settlement['db_log_status'],
                    message: $settlement['log_message'],
                    orderCode: $order->order_code,
                    amount: (int) $exactMatch['amount_in'],
                    transactionId: $providerTransId,
                    ip: '127.0.0.1',
                    content: $exactMatch['content'],
                    rawPayload: $exactMatch['raw'],
                    gateway: 'TinoPay-Cron'
                );

                $this->stampOrderCheck($order, $settlement['message']);

                if ($settlement['ok'] && $settlement['is_paid']) {
                    $settledCount++;
                    $settledOrderCodes[] = $order->order_code;
                    $this->invalidateMonthlyUsageCache();
                }

                continue;
            }

            if ($amountMismatchCandidate !== null) {
                $mismatchCount++;
                $received = (int) $amountMismatchCandidate['amount_in'];
                $diffLabel = $received < $order->amount ? 'thiếu' : 'thừa';
                $receivedFmt = number_format($received, 0, ',', '.');
                $expectedFmt = number_format($order->amount, 0, ',', '.');
                $ref = $amountMismatchCandidate['provider_transaction_id'] ?? 'N/A';

                $msg = "Cron đối soát phát hiện giao dịch TinoPay [{$ref}] chứa mã đơn #{$order->order_code} nhưng số tiền chuyển {$diffLabel} (nhận {$receivedFmt}đ / yêu cầu {$expectedFmt}đ). Không tự động kích hoạt.";

                $this->stampOrderCheck($order, $msg);
                $this->recordAuditLog(
                    status: 'error',
                    dbStatus: 'mismatch',
                    message: $msg,
                    orderCode: $order->order_code,
                    amount: $received,
                    transactionId: $amountMismatchCandidate['provider_transaction_id'],
                    ip: '127.0.0.1',
                    content: $amountMismatchCandidate['content'],
                    rawPayload: $amountMismatchCandidate['raw'],
                    gateway: 'TinoPay-Cron'
                );
            }
        }

        return [
            'ok' => true,
            'api_requests' => $apiRequests,
            'scanned_transactions' => count($allRawTransactions),
            'settled_count' => $settledCount,
            'mismatch_count' => $mismatchCount,
            'rate_limited' => false,
            'quota_exceeded' => false,
            'error' => null,
            'settled_order_codes' => $settledOrderCodes,
        ];
    }

    /**
     * Đối soát chủ động một đơn hàng trực tiếp với TinoPay API theo đủ 5 điều kiện bất biến tài chính.
     *
     * @return array{
     *     ok: bool,
     *     matched: bool,
     *     is_paid: bool,
     *     status: string,
     *     flash_type: string,
     *     message: string,
     *     http_status: int,
     *     transaction: ?array<string, mixed>
     * }
     */
    public function reconcileOrderWithTinoPay(Order $order, ?User $actor = null, string $trigger = 'admin'): array
    {
        $order->refresh();
        $order->loadMissing(['plan', 'user', 'invitation']);

        if ($order->isPaid()) {
            return [
                'ok' => true,
                'matched' => true,
                'is_paid' => true,
                'status' => 'already_paid',
                'flash_type' => 'info',
                'message' => "Đơn hàng #{$order->order_code} đã được thanh toán và kích hoạt trước đó.",
                'http_status' => 200,
                'transaction' => null,
            ];
        }

        if ($order->isRefunded()) {
            return [
                'ok' => false,
                'matched' => false,
                'is_paid' => false,
                'status' => 'blocked_refunded',
                'flash_type' => 'error',
                'message' => "Đơn hàng #{$order->order_code} đã hoàn tiền, không thể đối soát kích hoạt lại.",
                'http_status' => 409,
                'transaction' => null,
            ];
        }

        if (! $order->canBeVerifiedWithSepay()) {
            return [
                'ok' => false,
                'matched' => false,
                'is_paid' => false,
                'status' => 'invalid_status',
                'flash_type' => 'error',
                'message' => "Đơn hàng #{$order->order_code} đang ở trạng thái [{$order->status}], không thể kiểm tra kích hoạt.",
                'http_status' => 409,
                'transaction' => null,
            ];
        }

        $cfg = $this->getConfig();
        if (! $this->canQueryApi($cfg)) {
            $msg = 'Chưa cấu hình TinoPay API Token hoặc Số tài khoản thụ hưởng. Vui lòng thiết lập tại Cài đặt Ngân hàng & TinoPay hoặc TINOPAY_API_TOKEN trong .env.';
            $this->stampOrderCheck($order, $msg);

            return [
                'ok' => false,
                'matched' => false,
                'is_paid' => false,
                'status' => 'not_configured',
                'flash_type' => 'error',
                'message' => $msg,
                'http_status' => 503,
                'transaction' => null,
            ];
        }

        $fetched = $this->fetchRecentTransactions($order, $cfg);
        if (! $fetched['ok']) {
            $isQuota = $fetched['quota_exceeded'];
            $msg = $isQuota
                ? 'Hệ thống thanh toán đang bảo trì do cổng TinoPay tạm hết hạn mức giao dịch. Vui lòng liên hệ hỗ trợ để kiểm tra thủ công.'
                : (string) $fetched['error'];
            $this->stampOrderCheck($order, $msg);

            return [
                'ok' => false,
                'matched' => false,
                'is_paid' => false,
                'status' => $isQuota ? 'payment_maintenance' : ($fetched['http_status'] === 429 ? 'rate_limited' : 'api_error'),
                'flash_type' => ($isQuota || $fetched['http_status'] === 429) ? 'warning' : 'error',
                'message' => $msg,
                'http_status' => $isQuota ? 503 : ($fetched['http_status'] === 429 ? 429 : 502),
                'transaction' => null,
            ];
        }

        $targetOrderCode = strtoupper($order->order_code);
        $transactions = $fetched['transactions'];
        $indexed = $this->indexValidIncomingTransactions($transactions, $cfg);
        [$exactMatch, $amountMismatchCandidate] = $this->selectOrderTransactionMatch(
            $order,
            $indexed[$targetOrderCode] ?? []
        );

        if ($exactMatch !== null) {
            $providerTransId = $exactMatch['provider_transaction_id'];
            $settlement = app(OrderSettlementService::class)->settleFromSepayApi(
                $order->id,
                $exactMatch['amount_in'],
                $providerTransId,
                $exactMatch,
                $actor,
                $trigger
            );

            $this->recordAuditLog(
                status: $settlement['log_level'],
                dbStatus: $settlement['db_log_status'],
                message: $settlement['log_message'],
                orderCode: $order->order_code,
                amount: $exactMatch['amount_in'],
                transactionId: $providerTransId,
                ip: request()->ip(),
                content: $exactMatch['content'],
                rawPayload: $exactMatch['raw'],
                gateway: 'TinoPay-API'
            );

            $this->stampOrderCheck($order, $settlement['message']);
            if ($settlement['ok'] && $settlement['is_paid']) {
                $this->invalidateMonthlyUsageCache();
            }

            return [
                'ok' => $settlement['ok'],
                'matched' => $settlement['ok'],
                'is_paid' => $settlement['is_paid'],
                'status' => $settlement['status'],
                'flash_type' => $settlement['flash_type'],
                'message' => $settlement['message'],
                'http_status' => $settlement['http_status'],
                'transaction' => $exactMatch,
            ];
        }

        if ($amountMismatchCandidate !== null) {
            $received = (int) $amountMismatchCandidate['amount_in'];
            $diffLabel = $received < $order->amount ? 'thiếu' : 'thừa';
            $receivedFmt = number_format($received, 0, ',', '.');
            $expectedFmt = number_format($order->amount, 0, ',', '.');
            $ref = $amountMismatchCandidate['provider_transaction_id'] ?? 'N/A';

            $msg = "Tìm thấy giao dịch TinoPay [{$ref}] chứa mã đơn #{$order->order_code} nhưng số tiền chuyển {$diffLabel} (nhận {$receivedFmt}đ / yêu cầu {$expectedFmt}đ). Hệ thống không tự động kích hoạt để bảo vệ đối soát tài chính.";

            $this->stampOrderCheck($order, $msg);
            $this->recordAuditLog(
                status: 'error',
                dbStatus: 'mismatch',
                message: $msg,
                orderCode: $order->order_code,
                amount: $received,
                transactionId: $amountMismatchCandidate['provider_transaction_id'],
                ip: request()->ip(),
                content: $amountMismatchCandidate['content'],
                rawPayload: $amountMismatchCandidate['raw'],
                gateway: 'TinoPay-API'
            );

            return [
                'ok' => false,
                'matched' => false,
                'is_paid' => false,
                'status' => 'amount_mismatch',
                'flash_type' => 'error',
                'message' => $msg,
                'http_status' => 400,
                'transaction' => $amountMismatchCandidate,
            ];
        }

        $expectedFmt = number_format($order->amount, 0, ',', '.');
        $scannedCount = count($transactions);
        $msg = "Đã đối soát trực tiếp với TinoPay ({$scannedCount} giao dịch gần nhất) nhưng chưa tìm thấy giao dịch tiền vào khớp mã đơn #{$order->order_code} và số tiền {$expectedFmt}đ.";
        $this->stampOrderCheck($order, $msg);

        return [
            'ok' => false,
            'matched' => false,
            'is_paid' => false,
            'status' => 'not_found',
            'flash_type' => 'warning',
            'message' => $msg,
            'http_status' => 200,
            'transaction' => null,
        ];
    }

    /**
     * Alias tương thích ngược cho tên phương thức cũ.
     *
     * @return array<string, mixed>
     */
    public function reconcileOrderWithSepay(Order $order, ?User $actor = null, string $trigger = 'admin'): array
    {
        return $this->reconcileOrderWithTinoPay($order, $actor, $trigger);
    }

    /**
     * Ghi đồng bộ nhật ký Webhook / Đối soát TinoPay vào cả DB (payment_webhook_logs) lẫn file JSONL.
     *
     * @param  array<string, mixed>|null  $rawPayload
     */
    public function recordAuditLog(
        string $status,
        string $dbStatus,
        string $message,
        ?string $orderCode = null,
        ?int $amount = null,
        ?string $transactionId = null,
        ?string $ip = null,
        ?string $content = null,
        ?array $rawPayload = null,
        string $gateway = 'TinoPay'
    ): void {
        try {
            $logPath = storage_path('logs/payment_webhooks.jsonl');
            $dir = dirname($logPath);
            if (! File::exists($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            $entry = json_encode([
                'timestamp' => now()->toIso8601String(),
                'ip' => $ip ?? request()->ip(),
                'status' => $status,
                'message' => $message,
                'order_code' => $orderCode,
                'transaction_id' => $transactionId,
                'amount' => $amount,
                'content' => $content ?? '',
                'gateway' => $gateway,
            ], JSON_UNESCAPED_UNICODE);

            File::append($logPath, $entry."\n");
        } catch (\Throwable) {
            // Không làm gián đoạn phản hồi webhook nếu lỗi ghi file log
        }

        try {
            PaymentWebhookLog::create([
                'gateway' => strtolower($gateway),
                'transaction_id' => $transactionId ? mb_substr($transactionId, 0, 100) : null,
                'order_code' => $orderCode ? mb_substr(strtoupper($orderCode), 0, 50) : null,
                'amount' => max(0, (int) ($amount ?? 0)),
                'status' => $dbStatus,
                'error_reason' => in_array($dbStatus, ['success', 'duplicate'], true) ? null : mb_substr($message, 0, 255),
                'raw_payload' => $rawPayload ?? [
                    'message' => $message,
                    'content' => $content ?? '',
                ],
                'ip_address' => $ip ?? request()->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Không làm gián đoạn phản hồi webhook nếu lỗi ghi log DB
        }
    }

    /**
     * Xây dựng query parameters phù hợp cho TinoPay GET /api/transactions (và tương thích test cũ).
     *
     * @param  array<string, mixed>  $cfg
     * @return array<string, mixed>
     */
    protected function buildTransactionsQuery(
        array $cfg,
        ?string $orderCode,
        string $minDate,
        int $limit = 50,
        int $page = 1
    ): array {
        if ($this->isTinoPayEndpoint((string) $cfg['api_base_url'])) {
            $query = [
                'transfer_type' => 'in',
                'from_date' => $minDate,
                'limit' => $limit,
                'per_page' => $limit,
                'page' => $page,
            ];

            if ($orderCode !== null && $orderCode !== '') {
                $query['search'] = $orderCode;
            }

            if ($this->normalizeString($cfg['virtual_account'] ?? '') !== '') {
                $query['virtual_account'] = $cfg['virtual_account'];
            }

            return $query;
        }

        if ($this->isApiV2((string) $cfg['api_base_url'])) {
            $query = [
                'transfer_type' => 'in',
                'transaction_date_from' => $minDate,
                'per_page' => $limit,
            ];
            if ($page > 1) {
                $query['page'] = $page;
            }
            if ($orderCode !== null && $orderCode !== '') {
                $query['q'] = $orderCode;
            }

            return $query;
        }

        return [
            'account_number' => $this->resolveQrAccountNumber($cfg),
            'transaction_date_min' => $minDate,
            'limit' => max(100, $limit),
        ];
    }

    /**
     * Thực thi HTTP GET tới endpoint danh sách giao dịch TinoPay (Authorization: Bearer <api_token>).
     * Tự động kích hoạt mạch bảo vệ Bảo Trì Thanh Toán khi TinoPay báo hết hạn mức / 402.
     *
     * @param  array<string, mixed>  $cfg
     * @param  array<string, mixed>  $query
     * @return array{ok: bool, http_status: int, retry_after: ?int, quota_exceeded: bool, error: ?string, transactions: array<int, array<string, mixed>>, has_more: bool}
     */
    protected function executeTransactionsRequest(array $cfg, array $query, int $timeoutSeconds = 12, bool $allowRetry = true): array
    {
        $endpoint = $this->resolveTransactionsEndpoint((string) $cfg['api_base_url']);

        try {
            $client = Http::withToken((string) $cfg['api_token'])
                ->acceptJson()
                ->timeout($timeoutSeconds);

            if ($allowRetry) {
                $client = $client->retry(
                    1,
                    250,
                    fn (\Throwable $exception): bool => $exception instanceof ConnectionException,
                    throw: false
                );
            }

            /** @var Response $response */
            $response = $client->get($endpoint, $query);
            $status = $response->status();
            $json = $response->json();
            $jsonArray = is_array($json) ? $json : null;
            $rawBody = $response->body();

            // Kiểm tra hết hạn mức / vượt quota TRƯỚC tiên để tự động chuyển sang Bảo trì thanh toán
            $quotaReason = $this->detectQuotaExhaustionReason($status, $jsonArray, $rawBody);
            if ($quotaReason !== null) {
                $this->tripQuotaCircuitBreaker($quotaReason);

                return [
                    'ok' => false,
                    'http_status' => 503,
                    'retry_after' => null,
                    'quota_exceeded' => true,
                    'error' => $quotaReason,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            if ($status === 429) {
                $retryAfterRaw = $response->header('Retry-After') ?: $response->header('x-sepay-userapi-retry-after');
                $retryAfter = is_numeric($retryAfterRaw) ? max(1, (int) $retryAfterRaw) : 5;

                return [
                    'ok' => false,
                    'http_status' => 429,
                    'retry_after' => $retryAfter,
                    'quota_exceeded' => false,
                    'error' => "Cổng thanh toán tạm giới hạn tốc độ truy vấn (HTTP 429). Vui lòng thử lại sau {$retryAfter} giây.",
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            if ($status === 401) {
                return [
                    'ok' => false,
                    'http_status' => 401,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => 'TinoPay API Token không hợp lệ hoặc đã hết hạn (HTTP 401). Vui lòng cập nhật lại tại Cài đặt Ngân hàng & TinoPay.',
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            if (! $response->successful()) {
                $detail = is_array($jsonArray)
                    ? ($jsonArray['message'] ?? $jsonArray['error_code'] ?? $jsonArray['error'] ?? null)
                    : null;
                $suffix = is_string($detail) && trim($detail) !== '' ? ' — '.trim($detail) : '';

                return [
                    'ok' => false,
                    'http_status' => $status,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => "TinoPay API phản hồi lỗi HTTP {$status}{$suffix}. Vui lòng kiểm tra lại cấu hình TinoPay API Token.",
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            if (! is_array($jsonArray)) {
                return [
                    'ok' => false,
                    'http_status' => 502,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => 'Dữ liệu phản hồi từ TinoPay API không đúng định dạng JSON.',
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            if (isset($jsonArray['error']) && $jsonArray['error'] !== null && $jsonArray['error'] !== '' && $jsonArray['error'] !== false) {
                $errStr = is_string($jsonArray['error']) ? $jsonArray['error'] : (string) json_encode($jsonArray['error']);
                $errQuotaReason = $this->detectQuotaExhaustionReason(403, $jsonArray, $errStr);
                if ($errQuotaReason !== null) {
                    $this->tripQuotaCircuitBreaker($errQuotaReason);

                    return [
                        'ok' => false,
                        'http_status' => 503,
                        'retry_after' => null,
                        'quota_exceeded' => true,
                        'error' => $errQuotaReason,
                        'transactions' => [],
                        'has_more' => false,
                    ];
                }

                return [
                    'ok' => false,
                    'http_status' => 502,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => 'TinoPay API báo lỗi: '.$errStr,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            $hasMore = (bool) (
                data_get($jsonArray, 'meta.pagination.has_more')
                ?? data_get($jsonArray, 'pagination.has_more')
                ?? (data_get($jsonArray, 'current_page') && data_get($jsonArray, 'last_page') && (int) data_get($jsonArray, 'current_page') < (int) data_get($jsonArray, 'last_page'))
            );

            return [
                'ok' => true,
                'http_status' => $status,
                'retry_after' => null,
                'quota_exceeded' => false,
                'error' => null,
                'transactions' => $this->extractTransactionsArray($jsonArray),
                'has_more' => $hasMore,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'http_status' => 504,
                'retry_after' => null,
                'quota_exceeded' => false,
                'error' => 'Không thể kết nối TinoPay API: '.$e->getMessage(),
                'transactions' => [],
                'has_more' => false,
            ];
        }
    }

    /**
     * Lọc giao dịch tiền vào thỏa 3 điều kiện đầu (tiền vào thật, đúng STK/VA, khớp mã đơn MH...) và lập chỉ mục theo mã đơn.
     *
     * @param  array<int, mixed>  $rawTransactions
     * @param  array<string, mixed>  $cfg
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function indexValidIncomingTransactions(array $rawTransactions, array $cfg): array
    {
        $indexed = [];

        foreach ($rawTransactions as $rawTx) {
            if (! is_array($rawTx)) {
                continue;
            }

            $tx = $this->normalizeApiTransaction($rawTx);

            if ($tx['is_outgoing'] || $tx['amount_in'] === null || $tx['amount_in'] <= 0 || $tx['amount_out'] > 0) {
                continue;
            }

            if (! $this->matchesConfiguredAccount($cfg, $tx['account_number'], $tx['virtual_account'], $tx['sub_account'])) {
                continue;
            }

            $detectedCode = $this->extractOrderCode($tx['code'], $tx['content']);
            if ($detectedCode === null) {
                continue;
            }

            $indexed[$detectedCode][] = $tx;
        }

        return $indexed;
    }

    /**
     * Điều kiện 4: Chọn giao dịch khớp chính xác số tiền của đơn hàng (hoặc ghi nhận giao dịch lệch tiền).
     *
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array{0: ?array<string, mixed>, 1: ?array<string, mixed>}
     */
    protected function selectOrderTransactionMatch(Order $order, array $candidates): array
    {
        $mismatch = null;

        foreach ($candidates as $tx) {
            if ((int) $tx['amount_in'] === $order->amount) {
                return [$tx, null];
            }

            $mismatch = $tx;
        }

        return [null, $mismatch];
    }

    /**
     * Lưu thời điểm và thông điệp lần kiểm tra đối soát gần nhất trên đơn hàng.
     */
    protected function stampOrderCheck(Order $order, string $message): void
    {
        try {
            $order->forceFill([
                'last_sepay_check_at' => now(),
                'last_sepay_check_message' => mb_substr($message, 0, 255),
            ])->save();
        } catch (\Throwable) {
            // Best-effort metadata update
        }
    }

    /**
     * Trích xuất danh sách giao dịch từ response TinoPay / SePay API (hỗ trợ data.transactions, data.items, transactions, data, items).
     *
     * @param  array<string, mixed>  $json
     * @return array<int, array<string, mixed>>
     */
    protected function extractTransactionsArray(array $json): array
    {
        if (isset($json['data']['transactions']) && is_array($json['data']['transactions'])) {
            return $json['data']['transactions'];
        }

        if (isset($json['data']['items']) && is_array($json['data']['items'])) {
            return $json['data']['items'];
        }

        if (isset($json['data']['data']) && is_array($json['data']['data'])) {
            return $json['data']['data'];
        }

        if (isset($json['transactions']) && is_array($json['transactions'])) {
            return $json['transactions'];
        }

        if (isset($json['items']) && is_array($json['items'])) {
            return $json['items'];
        }

        if (isset($json['data']) && is_array($json['data']) && array_is_list($json['data'])) {
            return $json['data'];
        }

        if (array_is_list($json)) {
            return $json;
        }

        return [];
    }

    /**
     * Chuẩn hóa một bản ghi giao dịch từ TinoPay API (và tương thích ngược SePay).
     *
     * @param  array<string, mixed>  $raw
     * @return array{
     *     provider_transaction_id: ?string,
     *     reference_number: ?string,
     *     account_number: string,
     *     virtual_account: string,
     *     sub_account: string,
     *     bank_brand_name: string,
     *     transaction_date: ?string,
     *     is_outgoing: bool,
     *     amount_in: ?int,
     *     amount_out: float,
     *     code: ?string,
     *     content: string,
     *     raw: array<string, mixed>
     * }
     */
    protected function normalizeApiTransaction(array $raw): array
    {
        $txId = $this->normalizeString($raw['transaction_id'] ?? $raw['transactionId'] ?? $raw['id'] ?? null);
        $reference = $this->normalizeString($raw['reference_number'] ?? $raw['referenceCode'] ?? $raw['reference_code'] ?? null);
        $providerTransId = $txId !== '' ? $txId : ($reference !== '' ? $reference : null);

        $transferType = strtolower($this->normalizeString($raw['transfer_type'] ?? $raw['transferType'] ?? $raw['type'] ?? null));
        $isOutgoing = in_array($transferType, ['out', 'debit', 'withdraw'], true);

        $genericAmount = $raw['transferAmount'] ?? $raw['transfer_amount'] ?? $raw['amount'] ?? null;
        $rawAmountIn = $raw['amount_in'] ?? (! $isOutgoing ? $genericAmount : null);
        $rawAmountOut = $raw['amount_out'] ?? ($isOutgoing ? ($genericAmount ?? 0) : 0);

        $virtualAccount = $this->normalizeString(
            $raw['virtualAccount'] ?? $raw['virtual_account'] ?? $raw['va'] ?? $raw['va_number'] ?? null
        );
        $subAccount = $this->normalizeString($raw['sub_account'] ?? $raw['subAccount'] ?? $virtualAccount);

        return [
            'provider_transaction_id' => $providerTransId,
            'reference_number' => $reference !== '' ? $reference : null,
            'account_number' => $this->normalizeString($raw['account_number'] ?? $raw['accountNumber'] ?? null),
            'virtual_account' => $virtualAccount,
            'sub_account' => $subAccount,
            'bank_brand_name' => $this->normalizeString($raw['bank_brand_name'] ?? $raw['gateway'] ?? $raw['bank_code'] ?? null),
            'transaction_date' => $this->normalizeString($raw['transaction_date'] ?? $raw['transactionDate'] ?? $raw['created_at'] ?? null) ?: null,
            'is_outgoing' => $isOutgoing,
            'amount_in' => $this->parseApiAmountVnd($rawAmountIn),
            'amount_out' => is_numeric($rawAmountOut) ? (float) $rawAmountOut : 0.0,
            'code' => $this->normalizeString($raw['code'] ?? $raw['payment_code'] ?? null) ?: null,
            'content' => $this->normalizeString($raw['transaction_content'] ?? $raw['content'] ?? $raw['description'] ?? null),
            'raw' => $raw,
        ];
    }

    protected function extractAuthorizationHeader(Request $request): string
    {
        $candidates = [
            $request->header('Authorization'),
            $request->server('HTTP_AUTHORIZATION'),
            $request->server('REDIRECT_HTTP_AUTHORIZATION'),
        ];

        foreach ($candidates as $header) {
            if (is_string($header) && trim($header) !== '') {
                return trim($header);
            }
        }

        return '';
    }

    /**
     * @return array<string, string>
     */
    protected function readBankingJsonFile(): array
    {
        $path = storage_path('app/settings/banking.json');
        if (! File::exists($path)) {
            return [];
        }

        try {
            $decoded = json_decode((string) File::get($path), true);
            if (! is_array($decoded)) {
                return [];
            }

            $out = [
                'bank_code' => $this->normalizeString($decoded['bank_code'] ?? null),
                'bank_name' => $this->normalizeString($decoded['bank_name'] ?? null),
                'bank_account' => $this->normalizeString($decoded['bank_account'] ?? null),
                'virtual_account' => $this->normalizeString($decoded['virtual_account'] ?? null),
                'bank_account_name' => $this->normalizeString($decoded['bank_account_name'] ?? null),
                'qr_template' => $this->normalizeString($decoded['qr_template'] ?? null),
                'webhook_secret' => $this->normalizeString($decoded['webhook_secret'] ?? null),
                'api_token' => $this->normalizeString($decoded['api_token'] ?? null),
                'api_base_url' => $this->normalizeString($decoded['api_base_url'] ?? null),
                'maintenance_message' => $this->normalizeString($decoded['maintenance_message'] ?? null),
            ];

            if (array_key_exists('monthly_quota', $decoded)) {
                $out['monthly_quota'] = (string) max(0, (int) $decoded['monthly_quota']);
            }
            if (array_key_exists('maintenance_mode', $decoded)) {
                $out['maintenance_mode'] = filter_var($decoded['maintenance_mode'], FILTER_VALIDATE_BOOL) ? '1' : '0';
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, string>
     */
    protected function readPlatformPaymentSettings(): array
    {
        try {
            $rows = PlatformSetting::query()
                ->where('group', PlatformSetting::GROUP_PAYMENT)
                ->get();

            $map = [];
            foreach ($rows as $row) {
                $val = $row->is_secret ? $row->decrypted_value : $row->value;
                $map[$row->key] = $this->normalizeString($val);
            }

            return [
                'bank_code' => $map['bank_code'] ?? '',
                'bank_name' => $map['bank_name'] ?? '',
                'bank_account' => $map['bank_account'] ?? '',
                'virtual_account' => $map['virtual_account'] ?? '',
                'bank_account_name' => $map['bank_account_name'] ?? '',
                'webhook_secret' => $map['webhook_signing_secret'] ?? '',
                'api_token' => ($map['tinopay_api_token'] ?? '') !== '' ? $map['tinopay_api_token'] : ($map['sepay_api_token'] ?? ''),
                'monthly_quota' => $map['tinopay_monthly_quota'] ?? '',
                'maintenance_mode' => $map['payment_maintenance_mode'] ?? '',
                'maintenance_message' => $map['payment_maintenance_message'] ?? '',
            ];
        } catch (\Throwable) {
            return [];
        }
    }

    protected function normalizeString(mixed $value): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return '';
        }

        return trim((string) $value);
    }

    protected function isPlaceholder(string $value): bool
    {
        return in_array($value, self::PLACEHOLDER_VALUES, true);
    }
}

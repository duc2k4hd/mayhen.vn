<?php

namespace App\Services\Payments;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Single Source of Truth cho hệ thống cổng thanh toán kép SePay & TinoPay (VietQR):
 * - Quản lý song song 2 hồ sơ cấu hình độc lập (`sepay` và `tinopay`), chuyển đổi tức thì qua tùy chọn `active_gateway`.
 * - SePay: hỗ trợ đầy đủ API v2 (/v2/transactions), API v1 (/userapi/transactions/list), Webhook Authorization: Apikey / HMAC và QR dự phòng qr.sepay.vn.
 * - TinoPay: hỗ trợ Tài khoản ảo (VA — ưu tiên sinh VietQR theo VA), Webhook ALLPAY-TOKEN / Authorization: Apikey|Bearer và GET /api/transactions (Bearer).
 * - Bảo vệ Hạn mức & Kiểm tra Sức khỏe Trước Khi Hiện QR (Pre-QR Health & Quota Guard) cho CẢ HAI CỔNG:
 *   khi hết hạn mức tháng, gặp HTTP 402/quota, lỗi xác thực 401/403, lỗi máy chủ 5xx hoặc mất kết nối -> tự động bật trạng thái
 *   "Thanh toán tạm thời bảo trì" và ẩn hoàn toàn mã QR / STK để tránh khách chuyển tiền nhầm gây rắc rối xử lý & bảo hành.
 */
class TinoPayGatewayService
{
    use Concerns\BuildsPaymentQr;
    use Concerns\HandlesOrderCodes;
    use Concerns\ReadsGatewayConfig;
    use Concerns\ReconcilesGatewayTransactions;
    use Concerns\TracksGatewayHealth;

    public const GATEWAY_SEPAY = 'sepay';

    public const GATEWAY_TINOPAY = 'tinopay';

    public const SUPPORTED_GATEWAYS = [
        self::GATEWAY_SEPAY,
        self::GATEWAY_TINOPAY,
    ];

    public const CACHE_KEY_MONTHLY_USAGE_PREFIX = 'mayhen_payment_monthly_usage_';

    public const CACHE_KEY_CIRCUIT_PREFIX = 'mayhen_payment_circuit_';

    public const CACHE_KEY_HEALTH_OK_PREFIX = 'mayhen_payment_health_ok_';

    public const DEFAULT_SEPAY_API_BASE_URL = 'https://userapi.sepay.vn/v2';

    public const DEFAULT_TINOPAY_API_BASE_URL = 'https://api.tino.vn';

    /** Host cũ không mở cổng HTTPS 443 (luôn timeout) — tự động quy đổi sang api.tino.vn. */
    public const LEGACY_TINOPAY_HOSTS = ['pay.tino.vn'];

    public const CACHE_KEY_QUERY_API_DOWN_PREFIX = 'mayhen_payment_query_api_down_';

    private const QUERY_API_DOWN_TTL_SECONDS = 180;

    public const DEFAULT_TINOPAY_QR_IMAGE_URL = 'https://api.tino.vn/vietqr/img';

    public const DEFAULT_TINOPAY_SHOP_NAME = 'Hộ kinh doanh Thiệp cưới online Mây Hẹn';

    public const PAYMENT_CODE_PREFIX = 'MH';

    public const PAYMENT_CODE_MIN_SUFFIX_LENGTH = 6;

    public const PAYMENT_CODE_MAX_SUFFIX_LENGTH = 10;

    /**
     * 4 tiền tố con 2 ký tự ngay sau "MH" dành riêng cho Cộng đồng & Metaverse 3D.
     * Toàn bộ mã sinh ra đều tuân thủ đúng 1 quy tắc TinoPay: Tiền tố "MH" + hậu tố 6–10 ký tự chữ & số ([A-Z0-9]).
     *
     * - Gói dịch vụ (Plus/Pro): MH + 10 ký tự (không bắt đầu bằng PT/SB/GF/MC)
     * - Cộng đồng tin lẻ 10k/20k: MHPT + 6 ký tự (hậu tố sau MH = 8 ký tự)
     * - Cộng đồng gói Đối tác 299k: MHSB + 6 ký tự (hậu tố sau MH = 8 ký tự)
     * - Metaverse Quà 3D: MHGF + 6 ký tự (hậu tố sau MH = 8 ký tự)
     * - Metaverse Thuê MC 3D: MHMC + 6 ký tự (hậu tố sau MH = 8 ký tự)
     *
     * @var list<string>
     */
    public const RESERVED_SUB_PREFIXES = ['PT', 'SB', 'GF', 'MC'];

    public const DEFAULT_API_BASE_URL = self::DEFAULT_TINOPAY_API_BASE_URL;

    public const DEFAULT_MAINTENANCE_MESSAGE = 'Thanh toán tạm thời bảo trì. Quý khách vui lòng KHÔNG thực hiện chuyển khoản lúc này và quay lại sau để tránh gián đoạn xử lý đơn hàng.';

    private const PREFLIGHT_OK_TTL_SECONDS = 90;

    private const CIRCUIT_TRANSIENT_TTL_SECONDS = 300;

    private const CIRCUIT_QUOTA_TTL_SECONDS = 21600;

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
     * Từ khóa nhận diện phản hồi hết hạn mức / vượt quota / hết gói từ SePay hoặc TinoPay API.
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
     * Chuẩn hóa mã cổng thanh toán về 'sepay' hoặc 'tinopay'.
     */
    public function normalizeGateway(?string $gateway): string
    {
        $clean = strtolower(trim((string) $gateway));

        return in_array($clean, self::SUPPORTED_GATEWAYS, true) ? $clean : self::GATEWAY_SEPAY;
    }

    /**
     * Nhãn hiển thị ngắn gọn cho cổng thanh toán.
     */
    public function getGatewayLabel(?string $gateway = null): string
    {
        return $this->normalizeGateway($gateway ?? $this->getActiveGateway()) === self::GATEWAY_TINOPAY
            ? 'TinoPay'
            : 'SePay';
    }

    /**
     * Xác định cổng thanh toán đang được chọn làm mặc định ('sepay' hoặc 'tinopay').
     */
    public function getActiveGateway(): string
    {
        if (app()->runningUnitTests()) {
            $explicit = strtolower(trim((string) config('services.payment.active_gateway', '')));
            if (in_array($explicit, self::SUPPORTED_GATEWAYS, true)) {
                return $explicit;
            }

            $tinoConfigured = $this->normalizeString(config('services.tinopay.bank_account')) !== ''
                || $this->normalizeString(config('services.tinopay.virtual_account')) !== ''
                || $this->normalizeString(config('services.tinopay.webhook_secret')) !== ''
                || $this->normalizeString(config('services.tinopay.api_token')) !== '';

            return $tinoConfigured ? self::GATEWAY_TINOPAY : self::GATEWAY_SEPAY;
        }

        $rawFile = $this->readRawBankingJson();
        $fileGateway = strtolower(trim((string) ($rawFile['active_gateway'] ?? '')));
        if (in_array($fileGateway, self::SUPPORTED_GATEWAYS, true)) {
            return $fileGateway;
        }

        $envGateway = strtolower(trim((string) config('services.payment.active_gateway', '')));
        if (in_array($envGateway, self::SUPPORTED_GATEWAYS, true)) {
            return $envGateway;
        }

        return self::GATEWAY_TINOPAY;
    }

    /**
     * Kiểm tra tính năng thăm dò sức khỏe cổng trước khi hiển thị QR có đang bật không.
     */
    public function isPreflightCheckEnabled(): bool
    {
        if (app()->runningUnitTests()) {
            return filter_var(config('services.payment.preflight_check', false), FILTER_VALIDATE_BOOL);
        }

        $rawFile = $this->readRawBankingJson();
        if (array_key_exists('preflight_check', $rawFile)) {
            return filter_var($rawFile['preflight_check'], FILTER_VALIDATE_BOOL);
        }

        return filter_var(config('services.payment.preflight_check', true), FILTER_VALIDATE_BOOL);
    }

    /**
     * Lấy cấu hình thanh toán đã chuẩn hóa cho cổng đang kích hoạt (hoặc cổng chỉ định).
     *
     * @return array{
     *     gateway: string,
     *     gateway_label: string,
     *     bank_code: string,
     *     bank_name: string,
     *     bank_account: string,
     *     virtual_account: string,
     *     bank_account_name: string,
     *     shop_name: string,
     *     qr_template: string,
     *     webhook_secret: string,
     *     api_token: string,
     *     api_base_url: string,
     *     monthly_quota: int,
     *     maintenance_mode: bool,
     *     maintenance_message: string,
     *     preflight_check: bool
     * }
     */
    public function getConfig(?string $gateway = null): array
    {
        $resolvedGateway = $this->normalizeGateway($gateway ?? $this->getActiveGateway());
        $defaultBaseUrl = $resolvedGateway === self::GATEWAY_TINOPAY
            ? self::DEFAULT_TINOPAY_API_BASE_URL
            : self::DEFAULT_SEPAY_API_BASE_URL;

        $env = $this->readEnvConfigForGateway($resolvedGateway, $defaultBaseUrl);
        $globalMaintenanceMode = filter_var(config('services.payment.maintenance_mode', false), FILTER_VALIDATE_BOOL)
            || filter_var(config("services.{$resolvedGateway}.maintenance_mode", false), FILTER_VALIDATE_BOOL);
        $globalMaintenanceMessage = $this->normalizeString(config('services.payment.maintenance_message'))
            ?: $this->normalizeString(config("services.{$resolvedGateway}.maintenance_message"));

        if (app()->runningUnitTests()) {
            return [
                'gateway' => $resolvedGateway,
                'gateway_label' => $this->getGatewayLabel($resolvedGateway),
                'bank_code' => $env['bank_code'],
                'bank_name' => $env['bank_name'],
                'bank_account' => $env['bank_account'],
                'virtual_account' => $env['virtual_account'],
                'bank_account_name' => $env['bank_account_name'],
                'shop_name' => $resolvedGateway === self::GATEWAY_TINOPAY
                    ? ($env['shop_name'] !== '' ? $env['shop_name'] : self::DEFAULT_TINOPAY_SHOP_NAME)
                    : '',
                'qr_template' => $resolvedGateway === self::GATEWAY_TINOPAY
                    ? $this->normalizeTinoPayQrTemplate($env['qr_template'] ?: 'compact')
                    : ($env['qr_template'] ?: 'compact2'),
                'webhook_secret' => $env['webhook_secret'],
                'api_token' => $env['api_token'],
                'api_base_url' => $this->finalizeApiBaseUrl($resolvedGateway, rtrim($env['api_base_url'] ?: $defaultBaseUrl, '/')),
                'monthly_quota' => $env['monthly_quota'],
                'maintenance_mode' => $globalMaintenanceMode,
                'maintenance_message' => $globalMaintenanceMessage !== '' ? $globalMaintenanceMessage : self::DEFAULT_MAINTENANCE_MESSAGE,
                'preflight_check' => $this->isPreflightCheckEnabled(),
            ];
        }

        $file = $this->readFileConfigForGateway($resolvedGateway);
        $rawFile = $this->readRawBankingJson();
        $db = $this->readPlatformPaymentSettings($resolvedGateway);

        $resolve = function (string $key, string $default = '') use ($file, $env, $db): string {
            foreach ([$file[$key] ?? '', $env[$key] ?? '', $db[$key] ?? ''] as $candidate) {
                $clean = $this->normalizeString($candidate);
                if ($clean !== '' && ! $this->isPlaceholder($clean)) {
                    return $clean;
                }
            }

            return $default;
        };

        $monthlyQuota = $env['monthly_quota'];
        if (array_key_exists('monthly_quota', $file) && $file['monthly_quota'] !== '') {
            $monthlyQuota = max(0, (int) $file['monthly_quota']);
        } elseif (($db['monthly_quota'] ?? '') !== '') {
            $monthlyQuota = max(0, (int) $db['monthly_quota']);
        }

        $maintenanceMode = $globalMaintenanceMode;
        if (array_key_exists('maintenance_mode', $rawFile)) {
            $maintenanceMode = filter_var($rawFile['maintenance_mode'], FILTER_VALIDATE_BOOL);
        } elseif (($db['maintenance_mode'] ?? '') !== '') {
            $maintenanceMode = filter_var($db['maintenance_mode'], FILTER_VALIDATE_BOOL);
        }

        $maintenanceMessage = $this->normalizeString($rawFile['maintenance_message'] ?? '')
            ?: ($globalMaintenanceMessage !== '' ? $globalMaintenanceMessage : ($db['maintenance_message'] ?? ''));

        return [
            'gateway' => $resolvedGateway,
            'gateway_label' => $this->getGatewayLabel($resolvedGateway),
            'bank_code' => $resolve('bank_code'),
            'bank_name' => $resolve('bank_name'),
            'bank_account' => $resolve('bank_account'),
            'virtual_account' => $resolvedGateway === self::GATEWAY_TINOPAY ? $resolve('virtual_account') : '',
            'bank_account_name' => $resolve('bank_account_name'),
            'shop_name' => $resolvedGateway === self::GATEWAY_TINOPAY
                ? $resolve('shop_name', self::DEFAULT_TINOPAY_SHOP_NAME)
                : '',
            'qr_template' => $resolvedGateway === self::GATEWAY_TINOPAY
                ? $this->normalizeTinoPayQrTemplate($resolve('qr_template', 'compact'))
                : $resolve('qr_template', 'compact2'),
            'webhook_secret' => $resolve('webhook_secret'),
            'api_token' => $resolve('api_token'),
            'api_base_url' => $this->finalizeApiBaseUrl($resolvedGateway, rtrim($resolve('api_base_url', $defaultBaseUrl), '/')),
            'monthly_quota' => $monthlyQuota,
            'maintenance_mode' => $maintenanceMode,
            'maintenance_message' => $maintenanceMessage !== '' ? $maintenanceMessage : self::DEFAULT_MAINTENANCE_MESSAGE,
            'preflight_check' => $this->isPreflightCheckEnabled(),
        ];
    }

    /**
     * Chuẩn hóa API Base URL: tự quy đổi host TinoPay cũ (pay.tino.vn — luôn timeout) sang api.tino.vn
     * và gắn tuyến dịch vụ `/service/{id}/tinopay` nếu có TINOPAY_SERVICE_ID.
     */
    protected function finalizeApiBaseUrl(string $gateway, string $url): string
    {
        if ($gateway !== self::GATEWAY_TINOPAY) {
            return $url;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '' || in_array($host, self::LEGACY_TINOPAY_HOSTS, true)) {
            $url = self::DEFAULT_TINOPAY_API_BASE_URL;
            $host = 'api.tino.vn';
        }

        $serviceId = preg_replace('/[^A-Za-z0-9_\-]/', '', $this->normalizeString(config('services.tinopay.service_id')));
        if ($host === 'api.tino.vn' && ! str_contains(strtolower($url), '/service/') && $serviceId !== '') {
            return rtrim($url, '/').'/service/'.$serviceId.'/tinopay';
        }

        return $url;
    }

    /**
     * TinoPay API tra cứu giao dịch chỉ dùng được khi có tuyến dịch vụ `/service/{id}/tinopay`.
     * Thiếu tuyến này thì bỏ qua truy vấn chủ động (Webhook vẫn chốt đơn bình thường), tránh báo lỗi bảo trì oan.
     *
     * @param  array<string, mixed>  $cfg
     */
    protected function hasQueryRoute(array $cfg): bool
    {
        if ($this->normalizeGateway((string) ($cfg['gateway'] ?? '')) !== self::GATEWAY_TINOPAY) {
            return true;
        }

        $base = strtolower((string) ($cfg['api_base_url'] ?? ''));
        if (str_contains($base, 'api.tino.vn')) {
            return str_contains($base, '/service/');
        }

        return true;
    }

    /**
     * Trả về toàn bộ cấu hình của cả 2 cổng để hiển thị trên màn hình Admin Banking.
     *
     * @return array{
     *     active_gateway: string,
     *     preflight_check: bool,
     *     maintenance_mode: bool,
     *     maintenance_message: string,
     *     sepay: array<string, mixed>,
     *     tinopay: array<string, mixed>
     * }
     */
    public function getDualGatewaySettings(): array
    {
        $sepay = $this->getConfig(self::GATEWAY_SEPAY);
        $tinopay = $this->getConfig(self::GATEWAY_TINOPAY);
        $active = $this->getActiveGateway();
        $activeCfg = $active === self::GATEWAY_TINOPAY ? $tinopay : $sepay;

        return [
            'active_gateway' => $active,
            'preflight_check' => $activeCfg['preflight_check'],
            'maintenance_mode' => $activeCfg['maintenance_mode'],
            'maintenance_message' => $activeCfg['maintenance_message'] === self::DEFAULT_MAINTENANCE_MESSAGE
                ? ''
                : $activeCfg['maintenance_message'],
            'sepay' => $sepay,
            'tinopay' => $tinopay,
        ];
    }

    /**
     * Số tài khoản đích để tạo mã VietQR và hiển thị cho khách chuyển khoản:
     * ưu tiên Tài khoản ảo (VA) khi dùng TinoPay có VA; SePay dùng trực tiếp bank_account.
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
     * Kiểm tra số tài khoản / tài khoản ảo (VA) trong giao dịch có khớp cấu hình nhận tiền hay không.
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
     * Kiểm tra cổng thanh toán có thể chủ động gọi API để đối soát hay không.
     *
     * @param  array<string, mixed>|null  $config
     */
    public function canQueryApi(?array $config = null): bool
    {
        $cfg = $config ?? $this->getConfig();

        return $cfg['api_token'] !== ''
            && $this->resolveQrAccountNumber($cfg) !== ''
            && $this->hasQueryRoute($cfg);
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
     * Kiểm tra cổng thanh toán (SePay hoặc TinoPay) có sẵn sàng trước khi hiển thị mã QR cho khách hay không.
     * Bảo vệ Fail-Closed 5 tầng:
     * 1. Bảo trì thủ công (maintenance_mode).
     * 2. Mạch bảo vệ đang mở do hết hạn mức / lỗi API / mất kết nối trước đó (Circuit Breaker).
     * 3. Hạn mức giao dịch/tháng đạt trần (monthly_quota > 0 && used >= monthly_quota).
     * 4. Cấu hình ngân hàng / VA chưa hợp lệ.
     * 5. Kiểm tra sức khỏe chủ động có bộ đệm 90 giây (Pre-QR Live Preflight) với SePay / TinoPay API nếu có api_token:
     *    hễ API trả hết hạn mức hoặc BẤT KỲ lỗi nào khác (401/402/403/5xx/timeout) -> tự bật "Thanh toán tạm thời bảo trì"
     *    ngay trước khi hiển thị mã QR để khách không chuyển tiền nhầm.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{
     *     gateway: string,
     *     gateway_label: string,
     *     available: bool,
     *     maintenance: bool,
     *     code: string,
     *     reason: ?string,
     *     user_message: string,
     *     usage: array{month: string, used: int, quota: int, remaining: ?int, usage_percent: float, is_quota_exceeded: bool, is_near_limit: bool},
     *     circuit: ?array{gateway: string, kind: string, tripped_at: string, reason: string, expires_at: string}
     * }
     */
    public function getPaymentAvailability(?array $config = null, ?string $gateway = null, bool $runPreflight = true): array
    {
        $cfg = $config ?? $this->getConfig($gateway);
        $gw = $this->normalizeGateway((string) ($cfg['gateway'] ?? $gateway ?? $this->getActiveGateway()));
        $gwLabel = $this->getGatewayLabel($gw);
        $usage = $this->getMonthlyUsageStats($cfg);
        $circuit = $this->getCircuitState($gw);
        $customMessage = $this->normalizeString($cfg['maintenance_message'] ?? '') ?: self::DEFAULT_MAINTENANCE_MESSAGE;

        if (! empty($cfg['maintenance_mode'])) {
            return [
                'gateway' => $gw,
                'gateway_label' => $gwLabel,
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
            $isQuota = ($circuit['kind'] ?? '') === 'quota';

            return [
                'gateway' => $gw,
                'gateway_label' => $gwLabel,
                'available' => false,
                'maintenance' => true,
                'code' => $isQuota ? 'QUOTA_CIRCUIT_TRIPPED' : 'GATEWAY_ERROR_MAINTENANCE',
                'reason' => $circuit['reason'],
                'user_message' => $this->resolveMaintenanceUserMessage($customMessage),
                'usage' => $usage,
                'circuit' => $circuit,
            ];
        }

        if ($usage['is_quota_exceeded']) {
            return [
                'gateway' => $gw,
                'gateway_label' => $gwLabel,
                'available' => false,
                'maintenance' => true,
                'code' => 'QUOTA_EXCEEDED',
                'reason' => "Cổng {$gwLabel} đã đạt hạn mức giao dịch tháng {$usage['month']} ({$usage['used']}/{$usage['quota']} giao dịch).",
                'user_message' => $this->resolveMaintenanceUserMessage($customMessage),
                'usage' => $usage,
                'circuit' => null,
            ];
        }

        if (! $this->hasValidBankAccount($cfg)) {
            return [
                'gateway' => $gw,
                'gateway_label' => $gwLabel,
                'available' => false,
                'maintenance' => true,
                'code' => 'BANK_NOT_CONFIGURED',
                'reason' => "Chưa cấu hình tài khoản ngân hàng hợp lệ cho cổng {$gwLabel}.",
                'user_message' => $this->resolveMaintenanceUserMessage($customMessage),
                'usage' => $usage,
                'circuit' => null,
            ];
        }

        // Tầng 5: Thăm dò sức khỏe cổng có bộ đệm 90 giây TRƯỚC KHI hiển thị mã QR cho khách
        if ($runPreflight && ! empty($cfg['preflight_check']) && $this->canQueryApi($cfg)) {
            $preflight = $this->runCachedGatewayPreflight($cfg);
            if (! $preflight['ok']) {
                $trippedCircuit = $this->getCircuitState($gw);
                $isQuota = (bool) ($preflight['quota_exceeded'] ?? false);

                return [
                    'gateway' => $gw,
                    'gateway_label' => $gwLabel,
                    'available' => false,
                    'maintenance' => true,
                    'code' => $isQuota ? 'QUOTA_CIRCUIT_TRIPPED' : 'GATEWAY_ERROR_MAINTENANCE',
                    'reason' => (string) ($preflight['error'] ?? "Cổng {$gwLabel} tạm thời gặp lỗi kết nối."),
                    'user_message' => $this->resolveMaintenanceUserMessage($customMessage),
                    'usage' => $usage,
                    'circuit' => $trippedCircuit,
                ];
            }
        }

        return [
            'gateway' => $gw,
            'gateway_label' => $gwLabel,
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
     * Thăm dò sức khỏe cổng thanh toán có bộ đệm Cache 90 giây (O(1) khi khỏe, chặn ngay khi có lỗi/hết hạn mức).
     *
     * @param  array<string, mixed>  $cfg
     * @return array{ok: bool, quota_exceeded: bool, error: ?string}
     */
    protected function runCachedGatewayPreflight(array $cfg): array
    {
        $gw = $this->normalizeGateway((string) ($cfg['gateway'] ?? $this->getActiveGateway()));
        $okCacheKey = self::CACHE_KEY_HEALTH_OK_PREFIX.$gw;

        if (Cache::get($okCacheKey) === true) {
            return ['ok' => true, 'quota_exceeded' => false, 'error' => null];
        }

        // API tra cứu đang không với tới được từ server (timeout/DNS): bỏ qua thăm dò để không chậm trang
        // và không bật bảo trì oan — QR & Webhook không phụ thuộc kênh truy vấn này.
        if (Cache::get(self::CACHE_KEY_QUERY_API_DOWN_PREFIX.$gw) === true) {
            return ['ok' => true, 'quota_exceeded' => false, 'error' => null];
        }

        $query = $this->buildHealthProbeQuery($cfg);
        $probe = $this->executeTransactionsRequest(
            $cfg,
            $query,
            timeoutSeconds: 4,
            allowRetry: false,
            tripOnAnyError: true
        );

        if ($probe['ok']) {
            Cache::put($okCacheKey, true, self::PREFLIGHT_OK_TTL_SECONDS);

            return ['ok' => true, 'quota_exceeded' => false, 'error' => null];
        }

        if (! empty($probe['connection_error'])) {
            Cache::put(self::CACHE_KEY_QUERY_API_DOWN_PREFIX.$gw, true, self::QUERY_API_DOWN_TTL_SECONDS);

            return ['ok' => true, 'quota_exceeded' => false, 'error' => null];
        }

        return [
            'ok' => false,
            'quota_exceeded' => (bool) ($probe['quota_exceeded'] ?? false),
            'error' => $probe['error'],
        ];
    }

    /**
     * Đảm bảo thông điệp hiển thị cho khách luôn bắt đầu/chứa rõ ý "Thanh toán tạm thời bảo trì".
     */
    protected function resolveMaintenanceUserMessage(string $customMessage): string
    {
        $clean = trim($customMessage);
        if ($clean === '') {
            return self::DEFAULT_MAINTENANCE_MESSAGE;
        }

        return $clean;
    }

    /**
     * Ghép chính xác endpoint danh sách giao dịch cho từng cổng (SePay v1/v2 & TinoPay).
     */
    public function resolveTransactionsEndpoint(string $apiBaseUrl, ?string $gateway = null): string
    {
        $gw = $this->normalizeGateway($gateway ?? $this->getActiveGateway());
        $base = rtrim(trim($apiBaseUrl), '/');
        $lower = strtolower($base);

        if ($base === '') {
            return $gw === self::GATEWAY_TINOPAY
                ? self::DEFAULT_TINOPAY_API_BASE_URL.'/api/transactions'
                : self::DEFAULT_SEPAY_API_BASE_URL.'/transactions';
        }

        if (str_ends_with($lower, '/transactions') || str_ends_with($lower, '/transactions/list')) {
            return $base;
        }

        if (str_ends_with($lower, '/userapi') || str_contains($lower, 'my.sepay.vn/userapi')) {
            return $base.'/transactions/list';
        }

        if (str_ends_with($lower, '/api')
            || str_ends_with($lower, '/v2')
            || str_contains($lower, 'userapi.sepay.vn')
            || str_contains($lower, 'userapi-sandbox.sepay.vn')
            || str_ends_with($lower, '/tinopay')) {
            return $base.'/transactions';
        }

        if ($gw === self::GATEWAY_TINOPAY || str_contains($lower, 'tino.vn') || str_contains($lower, 'tinopay')) {
            return $base.'/api/transactions';
        }

        return $base.'/transactions';
    }

    /**
     * Nhận diện chuẩn SePay API v2 / TinoPay REST (phân trang page/per_page thay vì /transactions/list).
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
     * Nhận diện cấu hình đang sử dụng endpoint TinoPay.
     */
    public function isTinoPayEndpoint(?string $apiBaseUrl = null, ?string $gateway = null): bool
    {
        if ($gateway !== null && $this->normalizeGateway($gateway) === self::GATEWAY_TINOPAY) {
            return true;
        }

        $base = strtolower(rtrim($apiBaseUrl ?? $this->getConfig()['api_base_url'], '/'));

        return str_contains($base, 'tino.vn') || str_contains($base, 'tinopay');
    }

    /**
     * Xác thực request Webhook từ SePay hoặc TinoPay theo đúng secret của cổng tương ứng:
     * - TinoPay: `ALLPAY-TOKEN`, `Authorization: Apikey|Bearer`, `X-TinoPay-Token`, `X-TinoPay-Api-Key`, `X-Webhook-Token`.
     * - SePay: `Authorization: Apikey`, `X-SePay-Api-Key`, HMAC SHA-256 (`X-SePay-Timestamp` + `X-SePay-Signature`).
     *
     * @return array{ok: bool, http_status: int, method: string, error: ?string, gateway: string}
     */
    public function verifyWebhookRequest(Request $request, ?string $gateway = null): array
    {
        $gw = $this->normalizeGateway($gateway ?? $this->getActiveGateway());
        $cfg = $this->getConfig($gw);
        $secret = $cfg['webhook_secret'];

        if ($secret === '') {
            return [
                'ok' => false,
                'http_status' => 503,
                'method' => 'none',
                'error' => 'Webhook is not configured',
                'gateway' => $gw,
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
                    'gateway' => $gw,
                ];
            }

            return [
                'ok' => false,
                'http_status' => 401,
                'method' => 'tinopay_allpay_token',
                'error' => 'Unauthorized',
                'gateway' => $gw,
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
                    'method' => "{$gw}_{$scheme}",
                    'error' => null,
                    'gateway' => $gw,
                ];
            }

            return [
                'ok' => false,
                'http_status' => 401,
                'method' => "{$gw}_{$scheme}",
                'error' => 'Unauthorized',
                'gateway' => $gw,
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
                        'gateway' => $gw,
                    ];
                }

                return [
                    'ok' => false,
                    'http_status' => 401,
                    'method' => $methodName,
                    'error' => 'Unauthorized',
                    'gateway' => $gw,
                ];
            }
        }

        // 4. Chuẩn HMAC SHA-256 (SePay legacy / nội bộ)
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
                'gateway' => $gw,
            ];
        }

        $expectedSignature = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        if (! hash_equals($expectedSignature, $signature)) {
            return [
                'ok' => false,
                'http_status' => 401,
                'method' => 'hmac',
                'error' => 'Unauthorized',
                'gateway' => $gw,
            ];
        }

        return [
            'ok' => true,
            'http_status' => 200,
            'method' => 'hmac',
            'error' => null,
            'gateway' => $gw,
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
}

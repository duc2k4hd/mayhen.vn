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
     * Chuẩn hóa kiểu khung QR hợp lệ của TinoPay (`compact`, `standee`, `qronly`).
     */
    public function normalizeTinoPayQrTemplate(?string $template): string
    {
        $clean = strtolower(trim((string) $template));

        return match ($clean) {
            'standee', 'print' => 'standee',
            'qronly', 'qr_only' => 'qronly',
            default => 'compact',
        };
    }

    /**
     * Tạo liên kết mã QR thanh toán VietQR (chính & dự phòng) cho cổng đang kích hoạt (SePay hoặc TinoPay).
     * - SePay: VietQR (`img.vietqr.io`) chính + `qr.sepay.vn` dự phòng (giữ nguyên 100% luồng SePay cũ).
     * - TinoPay: Endpoint chính thức `https://api.tino.vn/vietqr/img` (bank, acc ưu tiên VA, template compact|standee|qronly, amount, des, holder, shop) + `img.vietqr.io` dự phòng.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{
     *     gateway: string,
     *     gateway_label: string,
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
     *         shop_name: string,
     *         content: string
     *     }
     * }
     */
    public function buildQrPayloadForCode(string $orderCode, int $amount, ?array $config = null, ?string $gateway = null): array
    {
        $cfg = $config ?? $this->getConfig($gateway);
        $gw = $this->normalizeGateway((string) ($cfg['gateway'] ?? $gateway ?? $this->getActiveGateway()));
        $cleanCode = strtoupper(trim($orderCode));
        $qrAccount = $this->resolveQrAccountNumber($cfg);
        $hasVa = $gw === self::GATEWAY_TINOPAY && $this->normalizeString($cfg['virtual_account'] ?? '') !== '';
        $shopName = $gw === self::GATEWAY_TINOPAY
            ? ($this->normalizeString($cfg['shop_name'] ?? '') ?: self::DEFAULT_TINOPAY_SHOP_NAME)
            : '';

        if ($gw === self::GATEWAY_TINOPAY) {
            $tinoTemplate = $this->normalizeTinoPayQrTemplate((string) ($cfg['qr_template'] ?? 'compact'));
            $holderName = $this->normalizeString($cfg['bank_account_name'] ?? '');
            $tinoParams = [
                'bank' => (string) $cfg['bank_code'],
                'acc' => $qrAccount,
                'template' => $tinoTemplate,
            ];
            if ($amount > 0) {
                $tinoParams['amount'] = $amount;
            }
            if ($cleanCode !== '') {
                $tinoParams['des'] = mb_substr($cleanCode, 0, 50);
            }
            if ($holderName !== '') {
                $tinoParams['holder'] = $holderName;
            }
            if ($shopName !== '') {
                $tinoParams['shop'] = $shopName;
            }

            $tinopayUpstreamQrUrl = self::DEFAULT_TINOPAY_QR_IMAGE_URL.'?'.http_build_query($tinoParams, '', '&', PHP_QUERY_RFC3986);
            $primaryQrUrl = route('checkout.tinopay_qr', $tinoParams);

            $vietQrFallbackTpl = match ($tinoTemplate) {
                'standee' => 'print',
                'qronly' => 'qr_only',
                default => 'compact2',
            };
            $fallbackQrUrl = 'https://img.vietqr.io/image/'
                .rawurlencode((string) $cfg['bank_code']).'-'
                .rawurlencode($qrAccount).'-'
                .rawurlencode($vietQrFallbackTpl).'.png?'
                .http_build_query([
                    'amount' => $amount,
                    'addInfo' => $cleanCode,
                    'accountName' => $cfg['bank_account_name'],
                ]);
        } else {
            $template = preg_match('/\A[A-Za-z0-9_-]{1,30}\z/', (string) $cfg['qr_template']) === 1
                ? (string) $cfg['qr_template']
                : 'compact2';
            $primaryQrUrl = 'https://img.vietqr.io/image/'
                .rawurlencode((string) $cfg['bank_code']).'-'
                .rawurlencode($qrAccount).'-'
                .rawurlencode($template).'.png?'
                .http_build_query([
                    'amount' => $amount,
                    'addInfo' => $cleanCode,
                    'accountName' => $cfg['bank_account_name'],
                ]);
            $tinopayUpstreamQrUrl = $primaryQrUrl;
            $fallbackQrUrl = 'https://qr.sepay.vn/img?'.http_build_query([
                'acc' => $qrAccount,
                'bank' => $cfg['bank_code'],
                'amount' => $amount,
                'des' => $cleanCode,
                'template' => 'compact',
            ]);
        }

        return [
            'gateway' => $gw,
            'gateway_label' => $this->getGatewayLabel($gw),
            'vietqr_url' => $primaryQrUrl,
            'tinopay_qr_url' => $tinopayUpstreamQrUrl,
            'qr_fallback_url' => $fallbackQrUrl,
            'sepay_qr_url' => $fallbackQrUrl,
            'bank_info' => [
                'bank_code' => (string) $cfg['bank_code'],
                'bank_name' => (string) $cfg['bank_name'],
                'account_number' => $qrAccount,
                'root_account_number' => (string) $cfg['bank_account'],
                'virtual_account' => $hasVa ? (string) $cfg['virtual_account'] : '',
                'is_virtual_account' => $hasVa,
                'account_name' => (string) $cfg['bank_account_name'],
                'shop_name' => $shopName,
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
    public function buildQrPayload(Order $order, ?array $config = null, ?string $gateway = null): array
    {
        return $this->buildQrPayloadForCode($order->order_code, (int) $order->amount, $config, $gateway);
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

    /**
     * Sinh chuỗi chữ in hoa & số ngẫu nhiên [A-Z0-9] chuẩn mật mã cho hậu tố mã thanh toán.
     */
    public static function randomAlphanumericUpper(int $length): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $maxIndex)];
        }

        return $out;
    }

    /**
     * Sinh mã thanh toán Gói dịch vụ (Plus/Pro): `MH` + 10 ký tự [A-Z0-9] (khớp chuẩn TinoPay MH + 6..10),
     * đảm bảo 2 ký tự đầu sau `MH` không trùng phân hệ Cộng đồng/Metaverse (`PT`, `SB`, `GF`, `MC`).
     */
    public static function generatePlanOrderCode(): string
    {
        for ($i = 0; $i < 25; $i++) {
            $suffix = self::randomAlphanumericUpper(self::PAYMENT_CODE_MAX_SUFFIX_LENGTH);
            if (in_array(substr($suffix, 0, 2), self::RESERVED_SUB_PREFIXES, true)) {
                continue;
            }

            $candidate = self::PAYMENT_CODE_PREFIX.$suffix;
            if (! Order::where('order_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        $fallbackSuffix = 'PL'.self::randomAlphanumericUpper(self::PAYMENT_CODE_MAX_SUFFIX_LENGTH - 2);

        return self::PAYMENT_CODE_PREFIX.$fallbackSuffix;
    }

    /**
     * Sinh mã thanh toán có tiền tố phân hệ (MHPT, MHSB, MHGF, MHMC + 6 ký tự [A-Z0-9]).
     * Hậu tố sau `MH` = 8 ký tự chữ và số (nằm gọn trong cấu hình TinoPay: MH + 6..10).
     */
    public static function generateScopedOrderCode(string $prefix, int $randomLength = 6): string
    {
        $cleanPrefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefix) ?: self::PAYMENT_CODE_PREFIX);
        if (! str_starts_with($cleanPrefix, self::PAYMENT_CODE_PREFIX)) {
            $cleanPrefix = self::PAYMENT_CODE_PREFIX.$cleanPrefix;
        }

        $subLen = strlen($cleanPrefix) - strlen(self::PAYMENT_CODE_PREFIX);
        $maxRandom = max(1, self::PAYMENT_CODE_MAX_SUFFIX_LENGTH - $subLen);
        $minRandom = max(1, self::PAYMENT_CODE_MIN_SUFFIX_LENGTH - $subLen);
        $targetLen = max($minRandom, min($maxRandom, $randomLength));

        return $cleanPrefix.self::randomAlphanumericUpper($targetLen);
    }

    /**
     * Bóc tách chính xác mã đơn Gói dịch vụ Mây Hẹn (Tiền tố `MH` + 6..10 ký tự [A-Z0-9], loại trừ 4 mã phân hệ con PT/SB/GF/MC).
     */
    public function extractOrderCode(?string $paymentCode, string $content): ?string
    {
        if (is_string($paymentCode)) {
            $trimmedCode = trim($paymentCode);
            if (preg_match('/\AMH(?!PT|SB|GF|MC)[A-Z0-9]{6,10}\z/i', $trimmedCode) === 1) {
                return strtoupper($trimmedCode);
            }
        }

        if (preg_match('/(?<![A-Z0-9])MH(?!PT|SB|GF|MC)[A-Z0-9]{6,10}(?![A-Z0-9])/i', $content, $matches) === 1) {
            return strtoupper($matches[0]);
        }

        return null;
    }

    /**
     * Trích xuất mã đơn dịch vụ bên trong Wedding Metaverse:
     * - Chuẩn thống nhất TinoPay (`MH` + 6..10): `MHMC*` (Paid MC), `MHGF*` (Quà hiệu ứng 3D).
     * - Tương thích ngược mã cũ: `MVMC*`, `MVGF*`.
     */
    public function extractMetaverseOrderCode(?string $paymentCode, string $content): ?string
    {
        if (is_string($paymentCode)) {
            $trimmedCode = trim($paymentCode);
            if (preg_match('/\A(?:MH(?:MC|GF)[A-Z0-9]{4,8}|MV(?:MC|GF)[A-Z0-9]{6,8})\z/i', $trimmedCode) === 1) {
                return strtoupper($trimmedCode);
            }
        }

        if (preg_match('/(?<![A-Z0-9])(?:MH(?:MC|GF)[A-Z0-9]{4,8}|MV(?:MC|GF)[A-Z0-9]{6,8})(?![A-Z0-9])/i', $content, $matches) === 1) {
            return strtoupper($matches[0]);
        }

        return null;
    }

    /**
     * Trích xuất mã đơn Cộng đồng Cưới hỏi:
     * - Chuẩn thống nhất TinoPay (`MH` + 6..10): `MHPT*` (bài lẻ 10k/20k), `MHSB*` (gói đối tác 299k/30 ngày).
     * - Tương thích ngược mã cũ: `CMPT*`, `CMSB*`.
     */
    public function extractCommunityOrderCode(?string $paymentCode, string $content): ?string
    {
        if (is_string($paymentCode)) {
            $trimmedCode = trim($paymentCode);
            if (preg_match('/\A(?:MH(?:PT|SB)[A-Z0-9]{4,8}|CM(?:PT|SB)[A-Z0-9]{6,8})\z/i', $trimmedCode) === 1) {
                return strtoupper($trimmedCode);
            }
        }

        if (preg_match('/(?<![A-Z0-9])(?:MH(?:PT|SB)[A-Z0-9]{4,8}|CM(?:PT|SB)[A-Z0-9]{6,8})(?![A-Z0-9])/i', $content, $matches) === 1) {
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
     * Kiểm tra kết nối trực tiếp tới API của cổng được chọn (SePay hoặc TinoPay).
     * Nếu kết nối thành công -> tự động gỡ cờ bảo trì mạch ngắt của cổng đó và làm mới cache khỏe 90s.
     *
     * @return array{ok: bool, gateway: string, latency_ms: float, transaction_count: int, api_version: string, message: string}
     */
    public function testApiConnection(?string $gateway = null): array
    {
        $start = microtime(true);
        $cfg = $this->getConfig($gateway);
        $gw = $cfg['gateway'];
        $gwLabel = $cfg['gateway_label'];
        $versionLabel = $gw === self::GATEWAY_TINOPAY
            ? 'TinoPay'
            : ($this->isApiV2($cfg['api_base_url']) ? 'SePay v2' : 'SePay v1');

        if ($cfg['api_token'] === '') {
            $envName = $gw === self::GATEWAY_TINOPAY ? 'TINOPAY_API_TOKEN' : 'SEPAY_API_TOKEN';

            return [
                'ok' => false,
                'gateway' => $gw,
                'latency_ms' => 0.0,
                'transaction_count' => 0,
                'api_version' => $versionLabel,
                'message' => "Chưa cấu hình {$gwLabel} API Token ({$envName}).",
            ];
        }

        if (! $this->hasQueryRoute($cfg)) {
            $this->clearQuotaCircuitBreaker(gateway: $gw);

            return [
                'ok' => true,
                'gateway' => $gw,
                'latency_ms' => 0.0,
                'transaction_count' => 0,
                'api_version' => 'TinoPay Webhook',
                'message' => 'TinoPay đang chạy theo chế độ Webhook (ALLPAY-TOKEN / Authorization: Apikey) & VietQR — sẵn sàng nhận thanh toán. Nếu muốn bật thêm API đối soát chủ động, vui lòng điền URL đầy đủ dạng https://api.tino.vn/service/{ID_DICH_VU}/tinopay/transactions hoặc biến TINOPAY_SERVICE_ID trong .env.',
            ];
        }

        $query = $this->buildHealthProbeQuery($cfg);
        $result = $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 10, allowRetry: false, tripOnAnyError: false);
        $latency = round((microtime(true) - $start) * 1000, 2);

        if (! $result['ok']) {
            return [
                'ok' => false,
                'gateway' => $gw,
                'latency_ms' => $latency,
                'transaction_count' => 0,
                'api_version' => $versionLabel,
                'message' => (string) $result['error'],
            ];
        }

        $this->clearQuotaCircuitBreaker(gateway: $gw);
        Cache::put(self::CACHE_KEY_HEALTH_OK_PREFIX.$gw, true, self::PREFLIGHT_OK_TTL_SECONDS);
        $count = count($result['transactions']);

        return [
            'ok' => true,
            'gateway' => $gw,
            'latency_ms' => $latency,
            'transaction_count' => $count,
            'api_version' => $versionLabel,
            'message' => "Kết nối {$versionLabel} API thành công ({$latency} ms) — truy vấn được {$count} giao dịch gần nhất.",
        ];
    }

    /**
     * Gọi API cổng thanh toán lấy danh sách giao dịch gần đây cho 1 đơn hàng cụ thể.
     *
     * @param  array<string, mixed>|null  $config
     * @return array{ok: bool, http_status: int, retry_after: ?int, quota_exceeded: bool, error: ?string, transactions: array<int, array<string, mixed>>, has_more: bool}
     */
    public function fetchRecentTransactions(Order $order, ?array $config = null, ?string $gateway = null): array
    {
        $cfg = $config ?? $this->getConfig($gateway);
        $gwLabel = $cfg['gateway_label'];

        if (! $this->canQueryApi($cfg)) {
            return [
                'ok' => false,
                'http_status' => 503,
                'retry_after' => null,
                'quota_exceeded' => false,
                'error' => "Chưa cấu hình {$gwLabel} API Token hoặc Số tài khoản thụ hưởng.",
                'transactions' => [],
                'has_more' => false,
            ];
        }

        $minDate = ($order->created_at ? $order->created_at->copy()->subDay() : now()->subDays(7))->format('Y-m-d');
        $query = $this->buildTransactionsQuery($cfg, strtoupper($order->order_code), $minDate, limit: 50);

        return $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 12, allowRetry: true, tripOnAnyError: false);
    }

    /**
     * Gọi API cổng thanh toán lấy giao dịch gần đây theo mã đơn bất kỳ (CMPT* / CMSB*).
     *
     * @param  array<string, mixed>|null  $config
     * @return array{ok: bool, http_status: int, retry_after: ?int, quota_exceeded: bool, error: ?string, transactions: array<int, array<string, mixed>>, has_more: bool}
     */
    public function fetchRecentTransactionsByCode(string $orderCode, CarbonInterface $since, ?array $config = null, ?string $gateway = null): array
    {
        $cfg = $config ?? $this->getConfig($gateway);
        $gwLabel = $cfg['gateway_label'];

        if (! $this->canQueryApi($cfg)) {
            return [
                'ok' => false,
                'http_status' => 503,
                'retry_after' => null,
                'quota_exceeded' => false,
                'error' => "Chưa cấu hình {$gwLabel} API Token hoặc Số tài khoản thụ hưởng.",
                'transactions' => [],
                'has_more' => false,
            ];
        }

        $minDate = $since->format('Y-m-d');
        $query = $this->buildTransactionsQuery($cfg, strtoupper(trim($orderCode)), $minDate, limit: 50);

        return $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 12, allowRetry: true, tripOnAnyError: false);
    }

    /**
     * Chuẩn hóa bản ghi giao dịch thô từ SePay / TinoPay API.
     *
     * @param  array<string, mixed>  $rawTx
     * @return array<string, mixed>
     */
    public function normalizeRawTransaction(array $rawTx): array
    {
        return $this->normalizeApiTransaction($rawTx);
    }

    /**
     * Đối soát hàng loạt các đơn hàng đang chờ (pending) trong Cron Production cho cổng đang hoạt động.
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
    public function reconcilePendingOrdersBatch(iterable $orders, ?array $config = null, int $maxPages = 2, ?string $gateway = null): array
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

        $cfg = $config ?? $this->getConfig($gateway);
        $gwLabel = $cfg['gateway_label'];
        if (! $this->canQueryApi($cfg)) {
            return [
                'ok' => false,
                'api_requests' => 0,
                'scanned_transactions' => 0,
                'settled_count' => 0,
                'mismatch_count' => 0,
                'rate_limited' => false,
                'quota_exceeded' => false,
                'error' => "Chưa cấu hình {$gwLabel} API Token hoặc Số tài khoản thụ hưởng.",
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
            $fetched = $this->executeTransactionsRequest($cfg, $query, timeoutSeconds: 12, allowRetry: true, tripOnAnyError: false);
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
                    $exactMatch + ['gateway_label' => $gwLabel],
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
                    gateway: "{$gwLabel}-Cron"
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

                $msg = "Cron đối soát phát hiện giao dịch {$gwLabel} [{$ref}] chứa mã đơn #{$order->order_code} nhưng số tiền chuyển {$diffLabel} (nhận {$receivedFmt}đ / yêu cầu {$expectedFmt}đ). Không tự động kích hoạt.";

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
                    gateway: "{$gwLabel}-Cron"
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
     * Đối soát chủ động một đơn hàng trực tiếp với API cổng đang chọn (SePay hoặc TinoPay).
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
    public function reconcileOrderWithGateway(Order $order, ?User $actor = null, string $trigger = 'admin', ?string $gateway = null): array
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

        $resolvedGateway = $gateway
            ?? (in_array($order->payment_method, self::SUPPORTED_GATEWAYS, true) ? $order->payment_method : $this->getActiveGateway());
        $cfg = $this->getConfig($resolvedGateway);
        $gwLabel = $cfg['gateway_label'];

        if (! $this->canQueryApi($cfg)) {
            $envName = $cfg['gateway'] === self::GATEWAY_TINOPAY ? 'TINOPAY_API_TOKEN' : 'SEPAY_API_TOKEN';
            $msg = "Chưa cấu hình {$gwLabel} API Token hoặc Số tài khoản thụ hưởng. Vui lòng thiết lập tại Cài đặt Ngân hàng hoặc {$envName} trong .env.";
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
                ? "Thanh toán tạm thời bảo trì do cổng {$gwLabel} hết hạn mức giao dịch. Vui lòng liên hệ hỗ trợ để đối soát thủ công."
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
                $exactMatch + ['gateway_label' => $gwLabel],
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
                gateway: "{$gwLabel}-API"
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

            $msg = "Tìm thấy giao dịch {$gwLabel} [{$ref}] chứa mã đơn #{$order->order_code} nhưng số tiền chuyển {$diffLabel} (nhận {$receivedFmt}đ / yêu cầu {$expectedFmt}đ). Hệ thống không tự động kích hoạt để bảo vệ đối soát tài chính.";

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
                gateway: "{$gwLabel}-API"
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
        $msg = "Đã đối soát trực tiếp với {$gwLabel} ({$scannedCount} giao dịch gần nhất) nhưng chưa tìm thấy giao dịch tiền vào khớp mã đơn #{$order->order_code} và số tiền {$expectedFmt}đ.";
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
     * Alias đối soát TinoPay / cổng hiện hành.
     *
     * @return array<string, mixed>
     */
    public function reconcileOrderWithTinoPay(Order $order, ?User $actor = null, string $trigger = 'admin'): array
    {
        return $this->reconcileOrderWithGateway($order, $actor, $trigger);
    }

    /**
     * Alias tương thích ngược cho tên phương thức cũ.
     *
     * @return array<string, mixed>
     */
    public function reconcileOrderWithSepay(Order $order, ?User $actor = null, string $trigger = 'admin'): array
    {
        return $this->reconcileOrderWithGateway($order, $actor, $trigger);
    }

    /**
     * Ghi đồng bộ nhật ký Webhook / Đối soát vào cả DB (payment_webhook_logs) lẫn file JSONL.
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
     * Xây dựng query thăm dò siêu nhẹ cho Pre-QR Preflight / Test Connection.
     *
     * @param  array<string, mixed>  $cfg
     * @return array<string, mixed>
     */
    protected function buildHealthProbeQuery(array $cfg): array
    {
        $gw = $this->normalizeGateway((string) ($cfg['gateway'] ?? $this->getActiveGateway()));
        if ($this->isTinoPayEndpoint((string) $cfg['api_base_url'], $gw)) {
            return ['limit' => 1, 'per_page' => 1];
        }

        if ($this->isApiV2((string) $cfg['api_base_url'])) {
            return ['per_page' => 1];
        }

        $query = ['limit' => 1];
        if ($cfg['bank_account'] !== '') {
            $query['account_number'] = $cfg['bank_account'];
        }

        return $query;
    }

    /**
     * Xây dựng query parameters phù hợp cho TinoPay GET /api/transactions và SePay v2/v1.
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
        $gw = $this->normalizeGateway((string) ($cfg['gateway'] ?? $this->getActiveGateway()));

        if ($this->isTinoPayEndpoint((string) $cfg['api_base_url'], $gw)) {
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
     * Thực thi HTTP GET tới API danh sách giao dịch của SePay hoặc TinoPay.
     * Tự động kích hoạt mạch bảo vệ "Thanh toán tạm thời bảo trì" khi phát hiện hết hạn mức hoặc lỗi nghiêm trọng.
     *
     * @param  array<string, mixed>  $cfg
     * @param  array<string, mixed>  $query
     * @return array{ok: bool, http_status: int, retry_after: ?int, quota_exceeded: bool, error: ?string, transactions: array<int, array<string, mixed>>, has_more: bool}
     */
    protected function executeTransactionsRequest(
        array $cfg,
        array $query,
        int $timeoutSeconds = 12,
        bool $allowRetry = true,
        bool $tripOnAnyError = false
    ): array {
        $gw = $this->normalizeGateway((string) ($cfg['gateway'] ?? $this->getActiveGateway()));
        $gwLabel = $this->getGatewayLabel($gw);
        $endpoint = $this->resolveTransactionsEndpoint((string) $cfg['api_base_url'], $gw);

        try {
            $client = Http::withToken((string) $cfg['api_token'])
                ->acceptJson()
                ->connectTimeout(min(4, $timeoutSeconds))
                ->timeout($timeoutSeconds)
                ->withOptions(['force_ip_resolve' => 'v4']);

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

            // 1. Hết hạn mức / vượt quota / hết gói (402 hoặc thông điệp quota) -> luôn bật mạch bảo trì 6 giờ
            $quotaReason = $this->detectQuotaExhaustionReason($status, $jsonArray, $rawBody, $gwLabel);
            if ($quotaReason !== null) {
                $this->tripGatewayCircuitBreaker($gw, $quotaReason, 'quota', self::CIRCUIT_QUOTA_TTL_SECONDS);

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

            // 2. Giới hạn tốc độ giây (429 thuần không phải hết hạn mức)
            if ($status === 429) {
                $retryAfterRaw = $response->header('Retry-After') ?: $response->header('x-sepay-userapi-retry-after');
                $retryAfter = is_numeric($retryAfterRaw) ? max(1, (int) $retryAfterRaw) : 5;
                $msg = "{$gwLabel} API tạm giới hạn tốc độ truy vấn (HTTP 429). Vui lòng thử lại sau {$retryAfter} giây.";

                if ($tripOnAnyError) {
                    $this->tripGatewayCircuitBreaker($gw, $msg, 'error', min(120, max(60, $retryAfter)));
                }

                return [
                    'ok' => false,
                    'http_status' => 429,
                    'retry_after' => $retryAfter,
                    'quota_exceeded' => false,
                    'error' => $msg,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            // 3. Lỗi xác thực 401 -> token sai/hết hạn
            if ($status === 401) {
                $msg = "{$gwLabel} API Token không hợp lệ hoặc đã hết hạn (HTTP 401). Vui lòng cập nhật lại tại Cài đặt Ngân hàng.";
                if ($tripOnAnyError) {
                    $this->tripGatewayCircuitBreaker($gw, $msg, 'auth', self::CIRCUIT_QUOTA_TTL_SECONDS);
                }

                return [
                    'ok' => false,
                    'http_status' => 401,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => $msg,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            // 4. Mọi lỗi HTTP khác (403, 404, 422, 500, 502, 503, 504...)
            if (! $response->successful()) {
                $detail = is_array($jsonArray)
                    ? ($jsonArray['message'] ?? $jsonArray['error_code'] ?? $jsonArray['error'] ?? null)
                    : null;
                $suffix = is_string($detail) && trim($detail) !== '' ? ' — '.trim($detail) : '';
                $msg = "{$gwLabel} API phản hồi lỗi HTTP {$status}{$suffix}.";

                if ($tripOnAnyError || $status >= 500 || $status === 403) {
                    $this->tripGatewayCircuitBreaker($gw, $msg, 'error', self::CIRCUIT_TRANSIENT_TTL_SECONDS);
                }

                return [
                    'ok' => false,
                    'http_status' => $status,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => $msg,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            if (! is_array($jsonArray)) {
                $msg = "Dữ liệu phản hồi từ {$gwLabel} API không đúng định dạng JSON.";
                if ($tripOnAnyError) {
                    $this->tripGatewayCircuitBreaker($gw, $msg, 'error', self::CIRCUIT_TRANSIENT_TTL_SECONDS);
                }

                return [
                    'ok' => false,
                    'http_status' => 502,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => $msg,
                    'transactions' => [],
                    'has_more' => false,
                ];
            }

            if (isset($jsonArray['error']) && $jsonArray['error'] !== null && $jsonArray['error'] !== '' && $jsonArray['error'] !== false) {
                $errStr = is_string($jsonArray['error']) ? $jsonArray['error'] : (string) json_encode($jsonArray['error']);
                $errQuotaReason = $this->detectQuotaExhaustionReason(403, $jsonArray, $errStr, $gwLabel);
                if ($errQuotaReason !== null) {
                    $this->tripGatewayCircuitBreaker($gw, $errQuotaReason, 'quota', self::CIRCUIT_QUOTA_TTL_SECONDS);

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

                $msg = "{$gwLabel} API báo lỗi: {$errStr}";
                if ($tripOnAnyError) {
                    $this->tripGatewayCircuitBreaker($gw, $msg, 'error', self::CIRCUIT_TRANSIENT_TTL_SECONDS);
                }

                return [
                    'ok' => false,
                    'http_status' => 502,
                    'retry_after' => null,
                    'quota_exceeded' => false,
                    'error' => $msg,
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
            // Lỗi mạng (timeout/DNS) giữa server và API tra cứu KHÔNG đồng nghĩa cổng ngừng nhận tiền:
            // không bật mạch bảo trì, chỉ trả lỗi để hiển thị ở Admin.
            $msg = "Không thể kết nối {$gwLabel} API: ".$e->getMessage();

            return [
                'ok' => false,
                'http_status' => 504,
                'retry_after' => null,
                'quota_exceeded' => false,
                'connection_error' => true,
                'error' => $msg,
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
     * Chọn giao dịch khớp chính xác số tiền của đơn hàng (hoặc ghi nhận giao dịch lệch tiền).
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
     * Trích xuất danh sách giao dịch từ response SePay (v1/v2) hoặc TinoPay API.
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
     * Chuẩn hóa một bản ghi giao dịch từ SePay (v1/v2) hoặc TinoPay API.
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
     * @return array<string, mixed>
     */
    protected function readEnvConfigForGateway(string $gateway, string $defaultBaseUrl): array
    {
        return [
            'bank_code' => $this->normalizeString(config("services.{$gateway}.bank_code")),
            'bank_name' => $this->normalizeString(config("services.{$gateway}.bank_name")),
            'bank_account' => $this->normalizeString(config("services.{$gateway}.bank_account")),
            'virtual_account' => $gateway === self::GATEWAY_TINOPAY
                ? $this->normalizeString(config('services.tinopay.virtual_account'))
                : '',
            'bank_account_name' => $this->normalizeString(config("services.{$gateway}.bank_account_name")),
            'shop_name' => $gateway === self::GATEWAY_TINOPAY
                ? $this->normalizeString(config('services.tinopay.shop_name'))
                : '',
            'qr_template' => $this->normalizeString(config("services.{$gateway}.qr_template"))
                ?: ($gateway === self::GATEWAY_TINOPAY ? 'compact' : 'compact2'),
            'webhook_secret' => $this->normalizeString(config("services.{$gateway}.webhook_secret")),
            'api_token' => $this->normalizeString(config("services.{$gateway}.api_token")),
            'api_base_url' => rtrim($this->normalizeString(config("services.{$gateway}.api_base_url")) ?: $defaultBaseUrl, '/'),
            'monthly_quota' => max(0, (int) config("services.{$gateway}.monthly_quota", 0)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function readRawBankingJson(): array
    {
        $path = storage_path('app/settings/banking.json');
        if (! File::exists($path)) {
            return [];
        }

        try {
            $decoded = json_decode((string) File::get($path), true);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Đọc phần cấu hình riêng của từng cổng trong banking.json (hỗ trợ cả định dạng dual-gateway mới và phẳng legacy).
     *
     * @return array<string, string>
     */
    protected function readFileConfigForGateway(string $gateway): array
    {
        $decoded = $this->readRawBankingJson();
        if ($decoded === []) {
            return [];
        }

        $section = is_array($decoded[$gateway] ?? null) ? $decoded[$gateway] : null;
        if ($section === null) {
            // Tương thích ngược file phẳng cũ: chỉ áp dụng cho cổng phù hợp với active_gateway cũ
            $legacyGw = strtolower(trim((string) ($decoded['active_gateway'] ?? self::GATEWAY_SEPAY)));
            if ($legacyGw !== $gateway) {
                return [];
            }
            $section = $decoded;
        }

        $out = [
            'bank_code' => $this->normalizeString($section['bank_code'] ?? null),
            'bank_name' => $this->normalizeString($section['bank_name'] ?? null),
            'bank_account' => $this->normalizeString($section['bank_account'] ?? null),
            'virtual_account' => $this->normalizeString($section['virtual_account'] ?? null),
            'bank_account_name' => $this->normalizeString($section['bank_account_name'] ?? null),
            'shop_name' => $this->normalizeString($section['shop_name'] ?? null),
            'qr_template' => $this->normalizeString($section['qr_template'] ?? null),
            'webhook_secret' => $this->normalizeString($section['webhook_secret'] ?? null),
            'api_token' => $this->normalizeString($section['api_token'] ?? null),
            'api_base_url' => $this->normalizeString($section['api_base_url'] ?? null),
        ];

        if (array_key_exists('monthly_quota', $section)) {
            $out['monthly_quota'] = (string) max(0, (int) $section['monthly_quota']);
        }

        return $out;
    }

    /**
     * @return array<string, string>
     */
    protected function readPlatformPaymentSettings(string $gateway): array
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

            if ($gateway === self::GATEWAY_TINOPAY) {
                return [
                    'bank_code' => $map['tinopay_bank_code'] ?? $map['bank_code'] ?? '',
                    'bank_name' => $map['tinopay_bank_name'] ?? $map['bank_name'] ?? '',
                    'bank_account' => $map['tinopay_bank_account'] ?? $map['bank_account'] ?? '',
                    'virtual_account' => $map['virtual_account'] ?? '',
                    'bank_account_name' => $map['tinopay_bank_account_name'] ?? $map['bank_account_name'] ?? '',
                    'shop_name' => $map['tinopay_shop_name'] ?? '',
                    'webhook_secret' => $map['tinopay_webhook_secret'] ?? $map['webhook_signing_secret'] ?? '',
                    'api_token' => $map['tinopay_api_token'] ?? '',
                    'monthly_quota' => $map['tinopay_monthly_quota'] ?? '',
                    'maintenance_mode' => $map['payment_maintenance_mode'] ?? '',
                    'maintenance_message' => $map['payment_maintenance_message'] ?? '',
                ];
            }

            return [
                'bank_code' => $map['bank_code'] ?? '',
                'bank_name' => $map['bank_name'] ?? '',
                'bank_account' => $map['bank_account'] ?? '',
                'virtual_account' => '',
                'bank_account_name' => $map['bank_account_name'] ?? '',
                'webhook_secret' => $map['webhook_signing_secret'] ?? '',
                'api_token' => $map['sepay_api_token'] ?? '',
                'monthly_quota' => $map['sepay_monthly_quota'] ?? '',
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

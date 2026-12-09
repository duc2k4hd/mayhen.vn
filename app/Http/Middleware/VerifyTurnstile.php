<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Xác thực Cloudflare Turnstile cho đúng 4 điểm đăng nhập / đăng ký:
 * /dang-nhap, /dang-ky, /admin/login và /staff/login.
 *
 * Cơ chế thông minh "Chặt Khi Khỏe — Tự Bỏ Qua Khi Lỗi Khóa/Kết Nối":
 * - Khi Admin TẮT: bỏ qua hoàn toàn, không nạp JS/widget, mọi luồng đăng nhập hoạt động bình thường.
 * - Khi Cloudflare & khóa đang KHỎE: bắt buộc khách xác minh thành công (tick xanh),
 *   chặn tuyệt đối token rỗng, token giả, hết hạn, trùng lặp hoặc tái sử dụng từ tên miền khác.
 * - Khi Cloudflare gặp LỖI KẾT NỐI hoặc LỖI KHÓA (thiếu khóa, sai định dạng khóa, invalid-input-secret,
 *   missing-input-secret, lỗi máy chủ Cloudflare 5xx/timeout, hoặc lỗi Site Key / tên miền 110100/110200/tải script):
 *   tự động bỏ qua chức năng Turnstile & mở mạch ngắt tạm thời để KHÔNG làm gián đoạn luồng đăng nhập khách hàng.
 */
class VerifyTurnstile
{
    public const VERIFY_ENDPOINT = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public const TOKEN_FIELD = 'cf-turnstile-response';

    public const FALLBACK_CODE_FIELD = 'cf-turnstile-fallback-code';

    public const FALLBACK_TS_FIELD = 'cf-turnstile-fallback-ts';

    public const FALLBACK_SIG_FIELD = 'cf-turnstile-fallback-sig';

    public const CACHE_AUTO_BYPASS_KEY = 'mayhen_turnstile_auto_bypass';

    public const CACHE_HEALTH_PREFIX = 'mayhen_turnstile_health_ok_';

    public const CACHE_LAST_CLIENT_ERROR_KEY = 'mayhen_turnstile_last_client_error';

    public const HEALTH_CACHE_TTL_SECONDS = 300;

    /**
     * Các mã lỗi siteverify chứng minh Secret Key sai/thiếu hoặc dịch vụ Cloudflare đang lỗi.
     *
     * @var array<int, string>
     */
    public const SERVER_KEY_OR_OUTAGE_ERRORS = [
        'missing-input-secret',
        'invalid-input-secret',
        'internal-error',
        'bad-request',
    ];

    /**
     * Các mã lỗi widget trình duyệt chứng minh lỗi Site Key, tên miền chưa cấp phép, cấu hình hoặc không tải được script.
     * Cố ý KHÔNG bao gồm 600010 (Cloudflare chủ động chặn bot tự động).
     *
     * @var array<int, string>
     */
    public const CLIENT_KEY_OR_CONNECTION_ERRORS = [
        '110100',
        '110110',
        '110200',
        '110420',
        '110430',
        '110500',
        '110510',
        'script_load_failed',
        'render_exception',
    ];

    /**
     * Kiểm tra Admin có đang bật xác minh Cloudflare Turnstile hay không.
     * Ưu tiên: Cài đặt trong Admin (PlatformSetting: security.turnstile_enabled) -> TURNSTILE_ENABLED (.env) -> tự bật nếu có đủ 2 khóa trong .env.
     */
    public static function isEnabled(): bool
    {
        $dbToggle = self::readSettingRaw('turnstile_enabled');
        if ($dbToggle !== null && $dbToggle !== '') {
            return filter_var($dbToggle, FILTER_VALIDATE_BOOL);
        }

        $envEnabled = config('services.turnstile.enabled');
        if ($envEnabled !== null && $envEnabled !== '') {
            return filter_var($envEnabled, FILTER_VALIDATE_BOOL);
        }

        return self::hasConfiguredKeys();
    }

    /**
     * Giá trị mặc định từ cấu hình môi trường (.env / config) khi Admin chưa lưu trong DB.
     */
    public static function defaultEnabledFromConfig(): bool
    {
        $envEnabled = config('services.turnstile.enabled');
        if ($envEnabled !== null && $envEnabled !== '') {
            return filter_var($envEnabled, FILTER_VALIDATE_BOOL);
        }

        return trim((string) config('services.turnstile.site_key', '')) !== ''
            && trim((string) config('services.turnstile.secret_key', '')) !== '';
    }

    /**
     * Kiểm tra đã nhập đủ cả Site Key và Secret Key chưa (từ Admin hoặc .env).
     */
    public static function hasConfiguredKeys(): bool
    {
        return self::siteKey() !== '' && self::secretKey() !== '';
    }

    /**
     * Kiểm tra cả Site Key và Secret Key đều có giá trị, không bị dán trùng nhau và đúng chuẩn định dạng Cloudflare Turnstile.
     */
    public static function hasValidConfiguredKeys(): bool
    {
        $siteKey = self::siteKey();
        $secretKey = self::secretKey();

        if ($siteKey === '' || $secretKey === '' || $siteKey === $secretKey) {
            return false;
        }

        return preg_match('/^[0-3]x[0-9A-Za-z_-]{10,128}$/', $siteKey) === 1
            && preg_match('/^[0-3]x[0-9A-Za-z_-]{10,128}$/', $secretKey) === 1;
    }

    public static function siteKey(): string
    {
        $dbVal = self::readSettingRaw('turnstile_site_key');
        if ($dbVal !== null && $dbVal !== '' && $dbVal !== PlatformSetting::MASKED_SECRET) {
            return $dbVal;
        }

        return trim((string) config('services.turnstile.site_key', ''));
    }

    protected static function secretKey(): string
    {
        $dbVal = self::readSecretSetting('turnstile_secret_key');
        if ($dbVal !== null && $dbVal !== '' && $dbVal !== PlatformSetting::MASKED_SECRET) {
            return $dbVal;
        }

        return trim((string) config('services.turnstile.secret_key', ''));
    }

    /**
     * Quyết định cuối cùng liệu trang đăng nhập có nên nạp & bắt buộc Cloudflare Turnstile ngay lúc này không.
     * Tự động trả về false (bỏ chức năng) nếu Admin tắt, thiếu/sai khóa, hoặc Cloudflare đang lỗi kết nối/Secret Key.
     */
    public static function shouldEnforce(): bool
    {
        if (! self::isEnabled()) {
            return false;
        }

        if (! self::hasValidConfiguredKeys()) {
            return false;
        }

        if (self::isAutoBypassed()) {
            return false;
        }

        if (self::isPreflightEnabled()) {
            return self::checkServerHealth();
        }

        return true;
    }

    public static function isPreflightEnabled(): bool
    {
        return (bool) config('services.turnstile.preflight_enabled', true);
    }

    /**
     * Thăm dò kết nối máy chủ Cloudflare & xác thực tính hợp lệ của Secret Key (có cache 5 phút, 0ms khi cache ấm).
     * Khi Cloudflare trả về invalid-input-response cho token thăm dò -> chứng tỏ kết nối + Secret Key đều KHỎE.
     * Khi timeout, HTTP != 200, invalid-input-secret, missing-input-secret, internal-error -> tự động tạm bỏ qua Turnstile.
     */
    public static function checkServerHealth(bool $forceFresh = false): bool
    {
        if (! self::hasValidConfiguredKeys()) {
            return false;
        }

        $healthKey = self::healthCacheKey();
        if (! $forceFresh && Cache::get($healthKey) === true) {
            return true;
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(2.5)
                ->timeout(3.5)
                ->post(self::VERIFY_ENDPOINT, [
                    'secret' => self::secretKey(),
                    'response' => 'mayhen-preflight-healthcheck',
                ]);
        } catch (\Throwable $e) {
            self::tripAutoBypass(
                'connection_error',
                'Không thể kết nối máy chủ Cloudflare Turnstile. Hệ thống đã tự động tạm bỏ qua xác minh để không làm gián đoạn đăng nhập.',
                ['phase' => 'preflight', 'error' => $e->getMessage()]
            );

            return false;
        }

        $payload = $response->json();
        if (! $response->successful() || ! is_array($payload)) {
            self::tripAutoBypass(
                'http_'.$response->status(),
                'Máy chủ Cloudflare Turnstile phản hồi bất thường (HTTP '.$response->status().'). Hệ thống đã tự động tạm bỏ qua xác minh.',
                ['phase' => 'preflight', 'http_status' => $response->status()]
            );

            return false;
        }

        $errorCodes = is_array($payload['error-codes'] ?? null) ? $payload['error-codes'] : [];
        $serverError = self::findServerKeyOrOutageError($errorCodes);
        if ($serverError !== null) {
            self::tripAutoBypass(
                $serverError,
                self::describeServerError($serverError),
                ['phase' => 'preflight', 'error_codes' => $errorCodes]
            );

            return false;
        }

        Cache::forget(self::CACHE_AUTO_BYPASS_KEY);
        Cache::put($healthKey, true, self::HEALTH_CACHE_TTL_SECONDS);

        return true;
    }

    /**
     * Kích hoạt mạch ngắt tự động bỏ qua Turnstile tạm thời khi Cloudflare lỗi khóa hoặc lỗi kết nối.
     *
     * @param  array<string, mixed>  $context
     */
    public static function tripAutoBypass(string $code, string $reason, array $context = []): void
    {
        $ttl = max(60, (int) config('services.turnstile.bypass_ttl_seconds', 900));

        Cache::forget(self::healthCacheKey());
        Cache::put(self::CACHE_AUTO_BYPASS_KEY, [
            'code' => $code,
            'reason' => $reason,
            'triggered_at' => now()->toIso8601String(),
            'expires_at' => now()->addSeconds($ttl)->toIso8601String(),
        ], $ttl);

        Log::warning('Cloudflare Turnstile auto-bypassed due to key or connectivity error', array_merge([
            'code' => $code,
            'reason' => $reason,
            'ttl_seconds' => $ttl,
        ], $context));
    }

    /**
     * @return array{code: string, reason: string, triggered_at: string, expires_at: string}|null
     */
    public static function getAutoBypassState(): ?array
    {
        $state = Cache::get(self::CACHE_AUTO_BYPASS_KEY);

        return is_array($state) ? $state : null;
    }

    public static function isAutoBypassed(): bool
    {
        return self::getAutoBypassState() !== null;
    }

    /**
     * @return array{code: string, host: string, path: string, occurred_at: string}|null
     */
    public static function getLastClientErrorState(): ?array
    {
        $state = Cache::get(self::CACHE_LAST_CLIENT_ERROR_KEY);

        return is_array($state) ? $state : null;
    }

    /**
     * Xóa trạng thái mạch ngắt & cache sức khỏe (gọi khi Admin cập nhật khóa hoặc bấm kiểm tra lại).
     */
    public static function clearHealthState(): void
    {
        Cache::forget(self::CACHE_AUTO_BYPASS_KEY);
        Cache::forget(self::CACHE_LAST_CLIENT_ERROR_KEY);
        if (self::hasConfiguredKeys()) {
            Cache::forget(self::healthCacheKey());
        }
    }

    /**
     * Tổng hợp trạng thái chẩn đoán hiển thị cho Quản trị viên.
     *
     * @return array{
     *     enabled: bool,
     *     has_keys: bool,
     *     keys_valid_format: bool,
     *     auto_bypassed: bool,
     *     auto_bypass: array<string, string>|null,
     *     last_client_error: array<string, string>|null,
     *     actively_protecting: bool
     * }
     */
    public static function getDiagnosticStatus(): array
    {
        $enabled = self::isEnabled();
        $hasKeys = self::hasConfiguredKeys();
        $validKeys = self::hasValidConfiguredKeys();
        $bypass = self::getAutoBypassState();

        return [
            'enabled' => $enabled,
            'has_keys' => $hasKeys,
            'keys_valid_format' => $validKeys,
            'auto_bypassed' => $bypass !== null,
            'auto_bypass' => $bypass,
            'last_client_error' => self::getLastClientErrorState(),
            'actively_protecting' => $enabled && $validKeys && $bypass === null,
        ];
    }

    /**
     * Sinh chữ ký HMAC gắn chặt phiên + tên miền + Site Key để chỉ cho phép trình duyệt tự động bỏ qua
     * khi widget Cloudflare thực sự báo lỗi khóa/tên miền/tải script (chống bot gọi POST thô bỏ qua).
     *
     * @return array{ts: int, sig: string}
     */
    public static function createClientFallbackSignature(?Request $request = null): array
    {
        $req = $request ?? request();
        $ts = now()->getTimestamp();
        $sessionBinding = self::resolveSessionBinding($req);
        $host = strtolower(trim($req->getHost()));

        return [
            'ts' => $ts,
            'sig' => self::computeClientFallbackHmac($sessionBinding, $host, $ts),
        ];
    }

    public static function isAllowedClientFallbackCode(string $code): bool
    {
        $normalized = trim($code);
        if ($normalized === '') {
            return false;
        }

        if (in_array($normalized, self::CLIENT_KEY_OR_CONNECTION_ERRORS, true)) {
            return true;
        }

        return preg_match('/^[234]00\d{3}$/', $normalized) === 1;
    }

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::isEnabled()) {
            return $next($request);
        }

        // Tự động bỏ qua khi thiếu hoặc sai định dạng khóa để không khóa chết luồng đăng nhập của khách hàng
        if (! self::hasValidConfiguredKeys()) {
            Log::warning('Cloudflare Turnstile auto-bypassed: missing or malformed Site Key / Secret Key', [
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            return $next($request);
        }

        // Nếu mạch ngắt lỗi kết nối/khóa đang mở -> tự động cho đăng nhập bình thường
        if (self::isAutoBypassed()) {
            return $next($request);
        }

        // Nếu trình duyệt phát hiện lỗi Site Key / tên miền chưa cấp phép / không tải được script Cloudflare (có chữ ký phiên hợp lệ)
        if ($this->isValidClientKeyErrorFallback($request)) {
            return $next($request);
        }

        $token = $request->input(self::TOKEN_FIELD);
        if (! is_string($token) || trim($token) === '' || strlen($token) > 2048) {
            return $this->reject(
                $request,
                'Vui lòng đợi Cloudflare Turnstile xác minh thành công (tick xanh) trước khi đăng nhập.'
            );
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(2.5)
                ->timeout(4)
                ->post(self::VERIFY_ENDPOINT, [
                    'secret' => self::secretKey(),
                    'response' => trim($token),
                    'remoteip' => $request->ip(),
                ]);
        } catch (ConnectionException $e) {
            self::tripAutoBypass(
                'connection_error',
                'Không thể kết nối máy chủ Cloudflare Turnstile. Hệ thống đã tự động tạm bỏ qua để không gián đoạn đăng nhập.',
                ['path' => $request->path(), 'ip' => $request->ip(), 'error' => $e->getMessage()]
            );

            return $next($request);
        } catch (\Throwable $e) {
            self::tripAutoBypass(
                'unexpected_error',
                'Xác minh Cloudflare Turnstile gặp sự cố kết nối. Hệ thống đã tự động tạm bỏ qua để không gián đoạn đăng nhập.',
                ['path' => $request->path(), 'ip' => $request->ip(), 'error' => $e->getMessage()]
            );

            return $next($request);
        }

        $payload = $response->json();
        if (! $response->successful() || ! is_array($payload)) {
            self::tripAutoBypass(
                'http_'.$response->status(),
                'Máy chủ Cloudflare Turnstile phản hồi lỗi (HTTP '.$response->status().'). Hệ thống đã tự động tạm bỏ qua để không gián đoạn đăng nhập.',
                ['path' => $request->path(), 'ip' => $request->ip(), 'http_status' => $response->status()]
            );

            return $next($request);
        }

        $errorCodes = is_array($payload['error-codes'] ?? null) ? $payload['error-codes'] : [];
        $serverError = self::findServerKeyOrOutageError($errorCodes);
        if ($serverError !== null) {
            self::tripAutoBypass(
                $serverError,
                self::describeServerError($serverError),
                ['path' => $request->path(), 'ip' => $request->ip(), 'error_codes' => $errorCodes]
            );

            return $next($request);
        }

        $success = ($payload['success'] ?? null) === true;
        if (! $success || $errorCodes !== []) {
            Log::notice('Cloudflare Turnstile verification rejected', [
                'path' => $request->path(),
                'ip' => $request->ip(),
                'http_status' => $response->status(),
                'error_codes' => $errorCodes,
            ]);

            return $this->reject(
                $request,
                'Xác minh bảo mật Cloudflare chưa thành công hoặc đã hết hạn. Vui lòng xác minh lại (tick xanh) rồi thử lại.'
            );
        }

        // Kiểm tra hostname trả về từ Cloudflare khớp với tên miền đang truy cập (chống tái sử dụng token từ tên miền khác)
        $verifiedHost = strtolower(trim((string) ($payload['hostname'] ?? '')));
        $expectedHost = strtolower(trim($request->getHost()));
        if ($verifiedHost !== '' && $expectedHost !== '' && $verifiedHost !== $expectedHost) {
            Log::warning('Cloudflare Turnstile hostname mismatch rejected', [
                'path' => $request->path(),
                'ip' => $request->ip(),
                'verified_host' => $verifiedHost,
                'expected_host' => $expectedHost,
            ]);

            return $this->reject(
                $request,
                'Tên miền xác minh bảo mật Cloudflare không khớp với website hiện tại. Vui lòng kiểm tra cấu hình tên miền trên Cloudflare.'
            );
        }

        Cache::put(self::healthCacheKey(), true, self::HEALTH_CACHE_TTL_SECONDS);

        return $next($request);
    }

    protected function isValidClientKeyErrorFallback(Request $request): bool
    {
        $code = trim((string) $request->input(self::FALLBACK_CODE_FIELD, ''));
        $tsRaw = $request->input(self::FALLBACK_TS_FIELD);
        $sig = trim((string) $request->input(self::FALLBACK_SIG_FIELD, ''));

        if ($code === '' || $sig === '' || ! is_numeric($tsRaw)) {
            return false;
        }

        if (! self::isAllowedClientFallbackCode($code)) {
            return false;
        }

        $ts = (int) $tsRaw;
        $nowTs = now()->getTimestamp();
        if ($ts < ($nowTs - 1800) || $ts > ($nowTs + 60)) {
            return false;
        }

        $sessionBinding = self::resolveSessionBinding($request);
        $host = strtolower(trim($request->getHost()));
        $expectedSig = self::computeClientFallbackHmac($sessionBinding, $host, $ts);

        if (! hash_equals($expectedSig, $sig)) {
            return false;
        }

        // Chống bot lạm dụng mã fallback từ trình duyệt để brute-force đăng nhập hàng loạt
        $ipCapKey = 'mayhen_turnstile_fb_ip_'.sha1((string) $request->ip());
        $usedFallbackCount = (int) Cache::get($ipCapKey, 0);
        if ($usedFallbackCount >= 5) {
            return false;
        }
        Cache::put($ipCapKey, $usedFallbackCount + 1, 900);

        Cache::put(self::CACHE_LAST_CLIENT_ERROR_KEY, [
            'code' => $code,
            'host' => $host,
            'path' => $request->path(),
            'occurred_at' => now()->toIso8601String(),
        ], 1800);

        Log::warning('Cloudflare Turnstile auto-bypassed due to client key/domain/script error', [
            'code' => $code,
            'host' => $host,
            'path' => $request->path(),
            'ip' => $request->ip(),
        ]);

        return true;
    }

    protected static function resolveSessionBinding(Request $request): string
    {
        if (! $request->hasSession()) {
            return '';
        }

        $token = (string) $request->session()->token();

        return $token !== '' ? $token : (string) $request->session()->getId();
    }

    protected static function computeClientFallbackHmac(string $sessionBinding, string $host, int $ts): string
    {
        $key = (string) config('app.key', 'mayhen-turnstile-fallback-key');
        $payload = implode('|', [
            'mayhen-turnstile-fallback',
            $sessionBinding,
            $host,
            hash('sha256', self::siteKey()),
            (string) $ts,
        ]);

        return hash_hmac('sha256', $payload, $key);
    }

    protected static function healthCacheKey(): string
    {
        return self::CACHE_HEALTH_PREFIX.hash('sha256', self::siteKey().'|'.self::secretKey());
    }

    /**
     * @param  array<int, mixed>  $errorCodes
     */
    protected static function findServerKeyOrOutageError(array $errorCodes): ?string
    {
        foreach ($errorCodes as $code) {
            $normalized = strtolower(trim((string) $code));
            if (in_array($normalized, self::SERVER_KEY_OR_OUTAGE_ERRORS, true)) {
                return $normalized;
            }
        }

        return null;
    }

    protected static function describeServerError(string $code): string
    {
        return match ($code) {
            'invalid-input-secret', 'missing-input-secret' => 'Khóa bí mật TURNSTILE_SECRET_KEY không hợp lệ hoặc đã bị thu hồi trên Cloudflare ('.$code.'). Hệ thống đã tự động tạm bỏ qua xác minh để không ảnh hưởng đăng nhập khách hàng.',
            'internal-error' => 'Máy chủ Cloudflare Turnstile đang gặp sự cố nội bộ (internal-error). Hệ thống đã tự động tạm bỏ qua xác minh.',
            default => 'Cấu hình hoặc kết nối Cloudflare Turnstile gặp lỗi ('.$code.'). Hệ thống đã tự động tạm bỏ qua xác minh.',
        };
    }

    protected static function readSettingRaw(string $key): ?string
    {
        try {
            $value = PlatformSetting::getValue(PlatformSetting::GROUP_SECURITY, $key, null);

            return $value === null ? null : trim((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    protected static function readSecretSetting(string $key): ?string
    {
        try {
            $record = PlatformSetting::query()
                ->where('group', PlatformSetting::GROUP_SECURITY)
                ->where('key', $key)
                ->first();

            if (! $record) {
                return null;
            }

            $value = $record->is_secret ? $record->decrypted_value : $record->value;

            return $value === null ? null : trim((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function reject(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'errors' => [
                    self::TOKEN_FIELD => [$message],
                ],
            ], 422);
        }

        if ($request->isMethod('GET')) {
            $referer = trim((string) $request->headers->get('referer', ''));
            if ($referer === '') {
                return redirect()->route('login')->withErrors([
                    self::TOKEN_FIELD => $message,
                ]);
            }

            return back()->withErrors([
                self::TOKEN_FIELD => $message,
            ]);
        }

        return back()
            ->withInput($request->except('password', 'password_confirmation', '_token', self::TOKEN_FIELD))
            ->withErrors([
                self::TOKEN_FIELD => $message,
            ]);
    }
}

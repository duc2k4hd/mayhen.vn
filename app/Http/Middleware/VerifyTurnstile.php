<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Xác thực Cloudflare Turnstile cho đúng 4 điểm đăng nhập / đăng ký:
 * /dang-nhap, /dang-ky, /admin/login và /staff/login theo cơ chế Fail-Closed tuyệt đối.
 *
 * - Quản trị viên có thể Bật/Tắt linh hoạt tại Admin -> Thiết Lập Nền Tảng (An Ninh) hoặc An Ninh & Rate Limits.
 * - Khi TẮT: bỏ qua hoàn toàn, không nạp JS/widget, mọi luồng đăng nhập hoạt động bình thường.
 * - Khi BẬT: Fail-Closed 100% — bắt buộc có đủ Site Key & Secret Key, bắt buộc nhận token hợp lệ,
 *   Cloudflare siteverify trả HTTP 2xx + success === true + không có error-codes + khớp hostname.
 */
class VerifyTurnstile
{
    public const VERIFY_ENDPOINT = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public const TOKEN_FIELD = 'cf-turnstile-response';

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
     * Kiểm tra đã cấu hình đầy đủ cả Site Key và Secret Key chưa (từ Admin hoặc .env).
     */
    public static function hasConfiguredKeys(): bool
    {
        return self::siteKey() !== '' && self::secretKey() !== '';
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
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::isEnabled()) {
            return $next($request);
        }

        // Fail-Closed tuyệt đối: khi Admin đã BẬT Turnstile mà thiếu khóa -> CHẶN đăng nhập, không bao giờ âm thầm cho qua
        if (! self::hasConfiguredKeys()) {
            Log::error('Cloudflare Turnstile is enabled but missing Site Key or Secret Key', [
                'path' => $request->path(),
                'ip' => $request->ip(),
            ]);

            return $this->reject(
                $request,
                'Xác minh bảo mật Cloudflare Turnstile đang được bật nhưng thiếu khóa cấu hình (Site Key / Secret Key). Vui lòng kiểm tra lại cấu hình hệ thống.'
            );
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
                ->timeout(6)
                ->post(self::VERIFY_ENDPOINT, [
                    'secret' => self::secretKey(),
                    'response' => trim($token),
                    'remoteip' => $request->ip(),
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Cloudflare Turnstile connection failed', [
                'path' => $request->path(),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return $this->reject(
                $request,
                'Không thể kết nối máy chủ bảo mật Cloudflare Turnstile. Chưa thể đăng nhập cho đến khi xác minh thành công.'
            );
        } catch (\Throwable $e) {
            Log::warning('Cloudflare Turnstile unexpected error', [
                'path' => $request->path(),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return $this->reject(
                $request,
                'Xác minh bảo mật Cloudflare gặp sự cố tạm thời. Vui lòng tải lại trang và xác minh lại.'
            );
        }

        $payload = $response->json();
        $success = $response->successful() && is_array($payload) && ($payload['success'] ?? null) === true;
        $errorCodes = is_array($payload['error-codes'] ?? null) ? $payload['error-codes'] : [];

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

        return $next($request);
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

        return back()
            ->withInput($request->except('password', 'password_confirmation', '_token', self::TOKEN_FIELD))
            ->withErrors([
                self::TOKEN_FIELD => $message,
            ]);
    }
}

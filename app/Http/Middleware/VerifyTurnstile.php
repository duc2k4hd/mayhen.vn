<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Xác thực Cloudflare Turnstile cho các form đăng nhập & đăng ký nhạy cảm
 * (/dang-nhap, /dang-ky, /admin/login, /staff/login) theo cơ chế Fail-Closed.
 */
class VerifyTurnstile
{
    public const VERIFY_ENDPOINT = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public const TOKEN_FIELD = 'cf-turnstile-response';

    /**
     * Chỉ bật Turnstile khi cả site_key và secret_key đều được cấu hình hợp lệ.
     */
    public static function isEnabled(): bool
    {
        return self::siteKey() !== '' && self::secretKey() !== '';
    }

    public static function siteKey(): string
    {
        return trim((string) config('services.turnstile.site_key', ''));
    }

    protected static function secretKey(): string
    {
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

        $token = $request->input(self::TOKEN_FIELD);
        if (! is_string($token) || trim($token) === '' || strlen($token) > 2048) {
            return $this->reject(
                $request,
                'Vui lòng tích chọn xác minh bạn là con người (Cloudflare Turnstile) trước khi tiếp tục.'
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
                'Không thể kết nối máy chủ xác minh bảo mật lúc này. Vui lòng thử lại sau vài giây.'
            );
        } catch (\Throwable $e) {
            Log::warning('Cloudflare Turnstile unexpected error', [
                'path' => $request->path(),
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return $this->reject(
                $request,
                'Xác minh bảo mật gặp sự cố tạm thời. Vui lòng tải lại trang và thử lại.'
            );
        }

        $isValid = $response->successful() && (bool) $response->json('success') === true;

        if (! $isValid) {
            Log::notice('Cloudflare Turnstile verification rejected', [
                'path' => $request->path(),
                'ip' => $request->ip(),
                'http_status' => $response->status(),
                'error_codes' => $response->json('error-codes', []),
            ]);

            return $this->reject(
                $request,
                'Xác minh bảo mật chưa thành công hoặc đã hết hạn. Vui lòng xác minh lại rồi tiếp tục.'
            );
        }

        return $next($request);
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

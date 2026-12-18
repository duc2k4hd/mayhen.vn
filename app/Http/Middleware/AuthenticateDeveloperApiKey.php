<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\DeveloperApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Xác thực Khóa API Nhà Phát Triển (DeveloperApiKey) qua Header:
 * - Authorization: Bearer mh_live_...
 * - Hoặc X-API-Key: mh_live_...
 *
 * Bảo vệ đa tầng chống phá web:
 * 1. Chặn brute-force theo IP trước khi chạm CSDL (tối đa 20 lần sai/phút/IP).
 * 2. Kiểm tra định dạng key trong RAM (0 DB query với chuỗi rác).
 * 3. Áp rate limit theo từng khóa (rate_limit_per_minute).
 * 4. Debounce cập nhật last_used_at (tối đa 1 lần/60s để không khóa bảng DB).
 * 5. Gắn X-Robots-Tag: noindex & Cache-Control: no-store lên mọi phản hồi.
 */
class AuthenticateDeveloperApiKey
{
    private const AUTH_FAIL_LIMIT_PER_MINUTE = 20;

    public function handle(Request $request, Closure $next, ?string $requiredScope = null): Response
    {
        $ip = (string) ($request->ip() ?: 'unknown');
        $failLimiterKey = 'dev_api_auth_fail:'.sha1($ip);

        if (RateLimiter::tooManyAttempts($failLimiterKey, self::AUTH_FAIL_LIMIT_PER_MINUTE)) {
            $retryAfter = RateLimiter::availableIn($failLimiterKey);

            return $this->applyApiSecurityHeaders(
                response()->json([
                    'ok' => false,
                    'error' => 'TOO_MANY_AUTH_FAILURES',
                    'message' => "IP của bạn gửi quá nhiều yêu cầu xác thực không hợp lệ. Vui lòng thử lại sau {$retryAfter} giây.",
                    'retry_after' => $retryAfter,
                ], 429)->withHeaders(['Retry-After' => (string) $retryAfter])
            );
        }

        $plainKey = $this->extractApiKey($request);

        if ($plainKey === '') {
            RateLimiter::hit($failLimiterKey, 60);

            return $this->applyApiSecurityHeaders(
                response()->json([
                    'ok' => false,
                    'error' => 'MISSING_API_KEY',
                    'message' => 'Thiếu khóa API. Vui lòng gửi qua header "Authorization: Bearer <API_KEY>" hoặc "X-API-Key: <API_KEY>".',
                ], 401)
            );
        }

        // Chặn nhanh chuỗi sai định dạng trước khi chạm DB
        if (preg_match('/^mh_(live|test)_[A-Za-z0-9]{24,64}$/', $plainKey) !== 1) {
            RateLimiter::hit($failLimiterKey, 60);

            return $this->applyApiSecurityHeaders(
                response()->json([
                    'ok' => false,
                    'error' => 'INVALID_API_KEY',
                    'message' => 'Định dạng khóa API không hợp lệ.',
                ], 401)
            );
        }

        $keyHash = hash('sha256', $plainKey);
        $apiKey = DeveloperApiKey::query()->where('key_hash', $keyHash)->first();

        if (! $apiKey) {
            RateLimiter::hit($failLimiterKey, 60);

            return $this->applyApiSecurityHeaders(
                response()->json([
                    'ok' => false,
                    'error' => 'INVALID_API_KEY',
                    'message' => 'Khóa API không hợp lệ hoặc đã bị xóa.',
                ], 401)
            );
        }

        if ($apiKey->status === 'revoked') {
            RateLimiter::hit($failLimiterKey, 60);

            return $this->applyApiSecurityHeaders(
                response()->json([
                    'ok' => false,
                    'error' => 'REVOKED_API_KEY',
                    'message' => 'Khóa API này đã bị thu hồi.',
                ], 401)
            );
        }

        if ($apiKey->isExpired()) {
            RateLimiter::hit($failLimiterKey, 60);

            return $this->applyApiSecurityHeaders(
                response()->json([
                    'ok' => false,
                    'error' => 'EXPIRED_API_KEY',
                    'message' => 'Khóa API này đã hết hạn sử dụng.',
                ], 401)
            );
        }

        if ($requiredScope !== null && $requiredScope !== '' && ! $apiKey->hasScope($requiredScope)) {
            return $this->applyApiSecurityHeaders(
                response()->json([
                    'ok' => false,
                    'error' => 'INSUFFICIENT_SCOPE',
                    'message' => "Khóa API không có quyền '{$requiredScope}' để truy cập endpoint này.",
                    'required_scope' => $requiredScope,
                ], 403)
            );
        }

        $limit = max(10, min(1000, (int) ($apiKey->rate_limit_per_minute ?: 60)));
        $limiterKey = 'dev_api_key:'.$apiKey->id;

        if (RateLimiter::tooManyAttempts($limiterKey, $limit)) {
            $retryAfter = RateLimiter::availableIn($limiterKey);

            return $this->applyApiSecurityHeaders(
                response()->json([
                    'ok' => false,
                    'error' => 'RATE_LIMIT_EXCEEDED',
                    'message' => "Vượt quá giới hạn {$limit} yêu cầu/phút. Vui lòng thử lại sau {$retryAfter} giây.",
                    'retry_after' => $retryAfter,
                ], 429)->withHeaders([
                    'Retry-After' => (string) $retryAfter,
                    'X-RateLimit-Limit' => (string) $limit,
                    'X-RateLimit-Remaining' => '0',
                ])
            );
        }

        RateLimiter::hit($limiterKey, 60);
        $remaining = max(0, $limit - RateLimiter::attempts($limiterKey));

        // Debounce ghi nhận lần dùng cuối (tối đa 1 câu UPDATE mỗi 60 giây cho mỗi khóa để tránh khóa bảng DB)
        if (app()->runningUnitTests() || Cache::add('dev_api_last_used_'.$apiKey->id, 1, 60)) {
            $apiKey->recordUsage($ip);
        }

        $request->attributes->set('developer_api_key', $apiKey);

        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', (string) $limit);
        $response->headers->set('X-RateLimit-Remaining', (string) $remaining);

        return $this->applyApiSecurityHeaders($response);
    }

    protected function extractApiKey(Request $request): string
    {
        $bearer = trim((string) $request->bearerToken());
        if ($bearer !== '') {
            return $bearer;
        }

        return trim((string) $request->header('X-API-Key', ''));
    }

    protected function applyApiSecurityHeaders(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\DeveloperApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Xác thực Khóa API Nhà Phát Triển (DeveloperApiKey) qua Header:
 * - Authorization: Bearer mh_live_...
 * - Hoặc X-API-Key: mh_live_...
 */
class AuthenticateDeveloperApiKey
{
    public function handle(Request $request, Closure $next, ?string $requiredScope = null): Response
    {
        $plainKey = $this->extractApiKey($request);

        if ($plainKey === '') {
            return response()->json([
                'ok' => false,
                'error' => 'MISSING_API_KEY',
                'message' => 'Thiếu khóa API. Vui lòng gửi qua header "Authorization: Bearer <API_KEY>" hoặc "X-API-Key: <API_KEY>".',
            ], 401);
        }

        $keyHash = hash('sha256', $plainKey);
        $apiKey = DeveloperApiKey::query()->where('key_hash', $keyHash)->first();

        if (! $apiKey) {
            return response()->json([
                'ok' => false,
                'error' => 'INVALID_API_KEY',
                'message' => 'Khóa API không hợp lệ hoặc đã bị xóa.',
            ], 401);
        }

        if ($apiKey->status === 'revoked') {
            return response()->json([
                'ok' => false,
                'error' => 'REVOKED_API_KEY',
                'message' => 'Khóa API này đã bị thu hồi.',
            ], 401);
        }

        if ($apiKey->isExpired()) {
            return response()->json([
                'ok' => false,
                'error' => 'EXPIRED_API_KEY',
                'message' => 'Khóa API này đã hết hạn sử dụng.',
            ], 401);
        }

        if ($requiredScope !== null && $requiredScope !== '' && ! $apiKey->hasScope($requiredScope)) {
            return response()->json([
                'ok' => false,
                'error' => 'INSUFFICIENT_SCOPE',
                'message' => "Khóa API không có quyền '{$requiredScope}' để truy cập endpoint này.",
                'required_scope' => $requiredScope,
            ], 403);
        }

        $limit = max(10, (int) ($apiKey->rate_limit_per_minute ?: 60));
        $limiterKey = 'dev_api_key:'.$apiKey->id;

        if (RateLimiter::tooManyAttempts($limiterKey, $limit)) {
            $retryAfter = RateLimiter::availableIn($limiterKey);

            return response()->json([
                'ok' => false,
                'error' => 'RATE_LIMIT_EXCEEDED',
                'message' => "Vượt quá giới hạn {$limit} yêu cầu/phút. Vui lòng thử lại sau {$retryAfter} giây.",
                'retry_after' => $retryAfter,
            ], 429)->withHeaders([
                'Retry-After' => (string) $retryAfter,
                'X-RateLimit-Limit' => (string) $limit,
                'X-RateLimit-Remaining' => '0',
            ]);
        }

        RateLimiter::hit($limiterKey, 60);
        $remaining = max(0, $limit - RateLimiter::attempts($limiterKey));

        $apiKey->recordUsage($request->ip());
        $request->attributes->set('developer_api_key', $apiKey);

        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', (string) $limit);
        $response->headers->set('X-RateLimit-Remaining', (string) $remaining);

        return $response;
    }

    protected function extractApiKey(Request $request): string
    {
        $bearer = trim((string) $request->bearerToken());
        if ($bearer !== '') {
            return $bearer;
        }

        return trim((string) $request->header('X-API-Key', ''));
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Community;

use App\Models\CommunityViewerSignal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Định danh ẩn danh an toàn (HMAC SHA-256) và xử lý tọa độ địa lý 34 tỉnh/thành Việt Nam (sau sáp nhập 2025, tương thích ngược tên cũ).
 */
class CommunityViewerIdentityService
{
    public const VIEWER_COOKIE = 'mh_cm_vid';

    /**
     * Trả về viewer_hash ổn định cho cả người dùng đăng nhập lẫn khách vãng lai.
     *
     * @return array{viewer_hash: string, user_id: ?int, raw_cookie_token: ?string, should_queue_cookie: bool}
     */
    public function resolveViewer(Request $request): array
    {
        $user = $request->user();
        $secret = (string) config('app.key', 'mayhen-community-key');

        if ($user instanceof User) {
            return [
                'viewer_hash' => hash_hmac('sha256', 'user:'.$user->id, $secret),
                'user_id' => $user->id,
                'raw_cookie_token' => null,
                'should_queue_cookie' => false,
            ];
        }

        $cookieVal = $request->cookie(self::VIEWER_COOKIE);
        $shouldQueue = false;

        if (! is_string($cookieVal) || preg_match('/\A[a-zA-Z0-9_-]{24,64}\z/', $cookieVal) !== 1) {
            $cookieVal = Str::random(40);
            $shouldQueue = true;
            Cookie::queue(cookie(
                name: self::VIEWER_COOKIE,
                value: $cookieVal,
                minutes: 60 * 24 * 180,
                path: '/',
                domain: null,
                secure: $request->isSecure(),
                httpOnly: true,
                raw: false,
                sameSite: 'lax'
            ));
        }

        return [
            'viewer_hash' => hash_hmac('sha256', 'guest:'.$cookieVal, $secret),
            'user_id' => null,
            'raw_cookie_token' => $cookieVal,
            'should_queue_cookie' => $shouldQueue,
        ];
    }

    public function getOrCreateSignal(string $viewerHash, ?int $userId = null): CommunityViewerSignal
    {
        $signal = CommunityViewerSignal::firstOrCreate(
            ['viewer_hash' => $viewerHash],
            [
                'user_id' => $userId,
                'radius_km' => (int) config('community.ranking.default_radius_km', 50),
                'category_weights_json' => [],
                'recent_intents_json' => [],
                'last_active_at' => now(),
            ]
        );

        if ($userId !== null && $signal->user_id !== $userId) {
            $signal->forceFill(['user_id' => $userId])->save();
        }

        return $signal;
    }

    /**
     * Lưu khu vực & tọa độ người xem (từ lựa chọn tỉnh thành hoặc GPS tùy chọn).
     */
    public function updateViewerLocation(
        string $viewerHash,
        ?int $userId,
        ?string $provinceCode,
        ?float $latitude,
        ?float $longitude,
        ?int $radiusKm = null
    ): CommunityViewerSignal {
        $signal = $this->getOrCreateSignal($viewerHash, $userId);

        $resolvedProvince = $provinceCode ? $this->findProvince($provinceCode) : null;
        if ($resolvedProvince !== null && ($latitude === null || $longitude === null)) {
            $latitude = (float) $resolvedProvince['lat'];
            $longitude = (float) $resolvedProvince['lng'];
        }

        if ($resolvedProvince === null && $latitude !== null && $longitude !== null) {
            $nearest = $this->findNearestProvince($latitude, $longitude);
            if ($nearest !== null) {
                $provinceCode = $nearest['code'];
            }
        }

        $signal->forceFill([
            'user_id' => $userId ?? $signal->user_id,
            'province_code' => $resolvedProvince !== null ? $resolvedProvince['code'] : ($provinceCode === '' ? null : ($this->normalizeProvinceCode($provinceCode) ?? $signal->province_code)),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius_km' => $radiusKm !== null ? max(5, min(500, $radiusKm)) : $signal->radius_km,
            'last_active_at' => now(),
        ])->save();

        return $signal;
    }

    /**
     * Chuẩn hóa mã tỉnh/thành (tự động chuyển đổi mã tỉnh cũ trước sáp nhập 12/6/2025 sang đúng 1 trong 34 đơn vị mới).
     */
    public function normalizeProvinceCode(?string $code): ?string
    {
        if (! is_string($code) || trim($code) === '') {
            return null;
        }

        $clean = strtolower(trim($code));
        $provinces = config('community.provinces', []);
        if (isset($provinces[$clean]) && is_array($provinces[$clean])) {
            return $clean;
        }

        $legacyMap = config('community.legacy_province_map', []);
        if (isset($legacyMap[$clean]) && is_string($legacyMap[$clean]) && isset($provinces[$legacyMap[$clean]])) {
            return $legacyMap[$clean];
        }

        return null;
    }

    /**
     * @return array{code: string, name: string, region: string, lat: float, lng: float, popular?: bool, merged_from?: list<string>, aliases?: list<string>}|null
     */
    public function findProvince(?string $code): ?array
    {
        $canonical = $this->normalizeProvinceCode($code);
        if ($canonical === null) {
            return null;
        }

        $provinces = config('community.provinces', []);
        if (! isset($provinces[$canonical]) || ! is_array($provinces[$canonical])) {
            return null;
        }

        return array_merge(['code' => $canonical], $provinces[$canonical]);
    }

    /**
     * Tìm tỉnh/thành gần tọa độ GPS nhất theo khoảng cách Haversine.
     *
     * @return array{code: string, name: string, region: string, lat: float, lng: float, distance_km: float}|null
     */
    public function findNearestProvince(float $lat, float $lng): ?array
    {
        $provinces = config('community.provinces', []);
        $best = null;
        $bestDist = INF;

        foreach ($provinces as $code => $info) {
            if (! is_array($info) || ! isset($info['lat'], $info['lng'])) {
                continue;
            }
            $dist = $this->haversineKm($lat, $lng, (float) $info['lat'], (float) $info['lng']);
            if ($dist < $bestDist) {
                $bestDist = $dist;
                $best = [
                    'code' => (string) $code,
                    'name' => (string) $info['name'],
                    'region' => (string) ($info['region'] ?? 'north'),
                    'lat' => (float) $info['lat'],
                    'lng' => (float) $info['lng'],
                    'distance_km' => round($dist, 1),
                ];
            }
        }

        return $best;
    }

    /**
     * Dò tỉnh/thành từ văn bản tiếng Việt tự do (dùng cho chuẩn hóa nội bộ).
     *
     * @return array{code: string, name: string, region: string, lat: float, lng: float}|null
     */
    public function detectProvinceFromText(string $text): ?array
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $ascii = Str::ascii($lower);
        $provinces = config('community.provinces', []);

        foreach ($provinces as $code => $info) {
            $nameLower = mb_strtolower((string) ($info['name'] ?? ''), 'UTF-8');
            if ($nameLower !== '' && str_contains($lower, $nameLower)) {
                return [
                    'code' => (string) $code,
                    'name' => (string) $info['name'],
                    'region' => (string) ($info['region'] ?? 'north'),
                    'lat' => (float) $info['lat'],
                    'lng' => (float) $info['lng'],
                ];
            }

            foreach (($info['aliases'] ?? []) as $alias) {
                $aLower = mb_strtolower((string) $alias, 'UTF-8');
                $aAscii = Str::ascii($aLower);
                if (mb_strlen($aAscii, 'UTF-8') < 3) {
                    continue;
                }
                if (preg_match('/(?<=^|[^a-z0-9])'.preg_quote($aAscii, '/').'(?=$|[^a-z0-9])/i', $ascii) === 1) {
                    return [
                        'code' => (string) $code,
                        'name' => (string) $info['name'],
                        'region' => (string) ($info['region'] ?? 'north'),
                        'lat' => (float) $info['lat'],
                        'lng' => (float) $info['lng'],
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Tính khoảng cách Haversine (km) giữa 2 tọa độ địa lý.
     */
    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return $earthRadiusKm * $c;
    }
}

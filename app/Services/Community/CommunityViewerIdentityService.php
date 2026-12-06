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

    public const DEVICE_COOKIE = 'mh_cm_dev';

    /**
     * Mã định danh thiết bị bền vững (1 năm) để phân biệt cùng máy (hỏi 1 lần dùng cả đời) hay sang máy mới (hỏi lại).
     */
    public function resolveDeviceHash(Request $request): string
    {
        $secret = (string) config('app.key', 'mayhen-community-key');
        $rawDev = $request->attributes->get('_cm_dev_raw') ?: $request->cookie(self::DEVICE_COOKIE);

        if (! is_string($rawDev) || preg_match('/\A[a-zA-Z0-9_-]{24,64}\z/', $rawDev) !== 1) {
            $rawDev = Str::random(40);
            Cookie::queue(cookie(
                name: self::DEVICE_COOKIE,
                value: $rawDev,
                minutes: 60 * 24 * 365,
                path: '/',
                domain: null,
                secure: $request->isSecure(),
                httpOnly: true,
                raw: false,
                sameSite: 'lax'
            ));
        }

        $request->attributes->set('_cm_dev_raw', $rawDev);

        return hash_hmac('sha256', 'dev:'.$rawDev, $secret);
    }

    /**
     * Trả về viewer_hash ổn định cho cả người dùng đăng nhập lẫn khách vãng lai.
     *
     * @return array{viewer_hash: string, user_id: ?int, device_hash: string, raw_cookie_token: ?string, should_queue_cookie: bool}
     */
    public function resolveViewer(Request $request): array
    {
        $user = $request->user();
        $secret = (string) config('app.key', 'mayhen-community-key');
        $deviceHash = $this->resolveDeviceHash($request);

        if ($user instanceof User) {
            return [
                'viewer_hash' => hash_hmac('sha256', 'user:'.$user->id, $secret),
                'user_id' => $user->id,
                'device_hash' => $deviceHash,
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
                minutes: 60 * 24 * 365,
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
            'device_hash' => $deviceHash,
            'raw_cookie_token' => $cookieVal,
            'should_queue_cookie' => $shouldQueue,
        ];
    }

    /**
     * Xác định vị trí hiện hành và việc có cần hỏi định vị không:
     * 1. Nếu người dùng đã cài cố định trong Cài đặt (`source = settings`) -> LUÔN dùng theo Cài đặt, không hỏi lại.
     * 2. Nếu tài khoản đã có vị trí lưu trên thiết bị này -> Dùng suốt đời, không hỏi lại.
     * 3. Nếu đăng nhập sang thiết bị mới khác `community_location_device_hash` -> Hỏi lại để cập nhật vị trí mới.
     * 4. Lần đầu vào chưa có vị trí -> Hỏi 1 lần duy nhất.
     *
     * @return array{
     *     province_code: ?string,
     *     province_name: string,
     *     latitude: ?float,
     *     longitude: ?float,
     *     radius_km: int,
     *     source: ?string,
     *     has_saved_location: bool,
     *     should_prompt: bool,
     *     prompt_reason: ?string
     * }
     */
    public function resolveLocationState(Request $request, ?User $user, CommunityViewerSignal $signal): array
    {
        $deviceHash = $this->resolveDeviceHash($request);
        $defaultRadius = (int) config('community.ranking.default_radius_km', 50);

        if ($user instanceof User && ! empty($user->community_province_code)) {
            $prov = $this->findProvince($user->community_province_code);
            $source = (string) ($user->community_location_source ?: 'manual');
            $radius = (int) ($user->community_radius_km ?: $defaultRadius);
            $lat = $user->community_latitude !== null ? (float) $user->community_latitude : ($prov['lat'] ?? null);
            $lng = $user->community_longitude !== null ? (float) $user->community_longitude : ($prov['lng'] ?? null);

            // Đồng bộ vào signal để bộ xếp hạng luôn nhận đúng vị trí chuẩn
            if ($signal->province_code !== ($prov['code'] ?? $user->community_province_code) || $signal->latitude !== $lat) {
                $signal->forceFill([
                    'province_code' => $prov['code'] ?? $user->community_province_code,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'radius_km' => $radius,
                ])->save();
            }

            // Cài đặt luôn có độ ưu tiên cao nhất — không bao giờ hỏi ghi đè
            if ($source === 'settings') {
                return [
                    'province_code' => $prov['code'] ?? $user->community_province_code,
                    'province_name' => $prov['name'] ?? 'Toàn quốc',
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'radius_km' => $radius,
                    'source' => 'settings',
                    'has_saved_location' => true,
                    'should_prompt' => false,
                    'prompt_reason' => null,
                ];
            }

            // Cùng thiết bị đã xác nhận -> hỏi 1 lần dùng cả đời; đổi sang thiết bị mới -> hỏi lại
            $savedDevice = (string) ($user->community_location_device_hash ?? '');
            $isNewDevice = $savedDevice !== '' && ! hash_equals($savedDevice, $deviceHash);

            return [
                'province_code' => $prov['code'] ?? $user->community_province_code,
                'province_name' => $prov['name'] ?? 'Toàn quốc',
                'latitude' => $lat,
                'longitude' => $lng,
                'radius_km' => $radius,
                'source' => $source,
                'has_saved_location' => true,
                'should_prompt' => $isNewDevice,
                'prompt_reason' => $isNewDevice ? 'new_device' : null,
            ];
        }

        // Khách vãng lai hoặc tài khoản mới chưa lưu vào DB
        if (! empty($signal->province_code)) {
            $prov = $this->findProvince($signal->province_code);

            return [
                'province_code' => $prov['code'] ?? $signal->province_code,
                'province_name' => $prov['name'] ?? 'Toàn quốc',
                'latitude' => $signal->latitude !== null ? (float) $signal->latitude : ($prov['lat'] ?? null),
                'longitude' => $signal->longitude !== null ? (float) $signal->longitude : ($prov['lng'] ?? null),
                'radius_km' => (int) ($signal->radius_km ?: $defaultRadius),
                'source' => 'device',
                'has_saved_location' => true,
                'should_prompt' => false,
                'prompt_reason' => null,
            ];
        }

        return [
            'province_code' => null,
            'province_name' => 'Toàn quốc',
            'latitude' => null,
            'longitude' => null,
            'radius_km' => (int) ($signal->radius_km ?: $defaultRadius),
            'source' => null,
            'has_saved_location' => false,
            'should_prompt' => true,
            'prompt_reason' => 'first_visit',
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
     * Lưu khu vực & tọa độ người xem (từ Cài đặt, GPS hoặc chọn tỉnh thành) đồng bộ cả thiết bị lẫn tài khoản.
     */
    public function updateViewerLocation(
        string $viewerHash,
        ?int $userId,
        ?string $provinceCode,
        ?float $latitude,
        ?float $longitude,
        ?int $radiusKm = null,
        ?string $source = 'manual',
        ?string $deviceHash = null,
        bool $persistToAccount = true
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
                $resolvedProvince = $this->findProvince($provinceCode);
            }
        }

        $finalProvinceCode = $resolvedProvince !== null
            ? $resolvedProvince['code']
            : ($provinceCode === '' ? null : ($this->normalizeProvinceCode($provinceCode) ?? $signal->province_code));
        $finalRadius = $radiusKm !== null ? max(5, min(500, $radiusKm)) : (int) ($signal->radius_km ?: 50);

        $signal->forceFill([
            'user_id' => $userId ?? $signal->user_id,
            'province_code' => $finalProvinceCode,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius_km' => $finalRadius,
            'last_active_at' => now(),
        ])->save();

        // Lưu vĩnh viễn vào tài khoản người dùng (tôn trọng khóa Cài đặt nếu đã set trong Cài đặt)
        if ($persistToAccount && $userId !== null) {
            $user = User::query()->find($userId);
            if ($user instanceof User) {
                $isLockedBySettings = $user->community_location_source === 'settings';
                if (! $isLockedBySettings || $source === 'settings') {
                    $user->forceFill([
                        'community_province_code' => $finalProvinceCode,
                        'community_latitude' => $latitude,
                        'community_longitude' => $longitude,
                        'community_radius_km' => $finalRadius,
                        'community_location_source' => $source ?: 'manual',
                        'community_location_device_hash' => $deviceHash ?? $user->community_location_device_hash,
                        'community_location_updated_at' => now(),
                    ])->save();
                } elseif ($deviceHash !== null && $source === 'keep_current') {
                    $user->forceFill([
                        'community_location_device_hash' => $deviceHash,
                        'community_location_updated_at' => now(),
                    ])->save();
                }
            }
        }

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

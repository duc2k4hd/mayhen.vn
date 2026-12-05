<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseEvent;
use App\Models\MetaverseParticipant;
use Illuminate\Support\Str;

/**
 * Cấp và xác thực JWT ngắn hạn (15 phút) + Refresh Token xoay vòng cho phiên khách mời Metaverse.
 * Thuần PHP (HMAC-SHA256), không phụ thuộc gói bên thứ 3, thu hồi JTI tức thì qua Redis/Cache.
 */
class MetaverseTokenService
{
    public function __construct(protected MetaverseCacheResolver $cache) {}

    /**
     * @return array{access_token: string, refresh_token: string, expires_in: int, jti: string}
     */
    public function issueTokens(MetaverseEvent $event, MetaverseParticipant $participant): array
    {
        $ttl = max(120, (int) config('metaverse.jwt_ttl_seconds', 900));
        $now = time();
        $jti = (string) Str::uuid();
        $sessionId = bin2hex(random_bytes(16));
        $refreshPlain = bin2hex(random_bytes(32));

        // Thu hồi phiên cũ nếu có (chống mở 2 tab nhân bản avatar cùng 1 khách VIP)
        $previousSession = $participant->session_id;
        if (is_string($previousSession) && $previousSession !== '') {
            $this->revokeSession($previousSession);
        }

        $participant->forceFill([
            'session_id' => $sessionId,
            'refresh_token_hash' => hash('sha256', $refreshPlain),
            'last_seen_at' => now(),
        ])->save();

        $payload = [
            'iss' => 'mayhen-metaverse',
            'sub' => $participant->participant_uuid,
            'jti' => $jti,
            'sid' => $sessionId,
            'evt' => $event->uuid,
            'eid' => $event->id,
            'role' => $participant->role,
            'vip' => (bool) $participant->is_vip,
            'gid' => $participant->guest_id,
            'inst' => $participant->last_instance_id ?: 'main-0',
            'iat' => $now,
            'exp' => $now + $ttl,
        ];

        $accessToken = $this->encodeJwt($payload);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshPlain,
            'expires_in' => $ttl,
            'jti' => $jti,
        ];
    }

    /**
     * Xác thực chữ ký, thời hạn, trạng thái thu hồi JTI/Session và trạng thái cấm người dùng.
     *
     * @return array<string, mixed>|null
     */
    public function verifyAccessToken(?string $token, ?MetaverseEvent $expectedEvent = null): ?array
    {
        if (! is_string($token) || trim($token) === '') {
            return null;
        }

        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            return null;
        }

        [$headB64, $bodyB64, $sigB64] = $parts;
        $expectedSig = $this->base64UrlEncode(hash_hmac('sha256', $headB64.'.'.$bodyB64, $this->signingKey(), true));
        if (! hash_equals($expectedSig, $sigB64)) {
            return null;
        }

        $payload = json_decode($this->base64UrlDecode($bodyB64), true);
        if (! is_array($payload)) {
            return null;
        }

        $now = time();
        if (($payload['exp'] ?? 0) < $now) {
            return null;
        }

        if ($expectedEvent !== null && ($payload['evt'] ?? null) !== $expectedEvent->uuid) {
            return null;
        }

        $jti = (string) ($payload['jti'] ?? '');
        $sid = (string) ($payload['sid'] ?? '');
        $sub = (string) ($payload['sub'] ?? '');

        if ($jti === '' || $sub === '') {
            return null;
        }

        if ($this->isJtiRevoked($jti) || ($sid !== '' && $this->isSessionRevoked($sid)) || $this->isParticipantBanned($sub)) {
            return null;
        }

        return $payload;
    }

    public function resolveParticipantFromToken(?string $token, MetaverseEvent $event): ?MetaverseParticipant
    {
        $claims = $this->verifyAccessToken($token, $event);
        if ($claims === null) {
            return null;
        }

        $uuid = (string) $claims['sub'];
        $cacheKey = MetaverseParticipant::sessionCacheKey((int) $event->id, $uuid);
        $store = $this->cache->store();
        $cached = $store->get($cacheKey);
        $participant = null;

        if (is_array($cached) && ! empty($cached['id'])) {
            $participant = new MetaverseParticipant;
            $participant->setRawAttributes($cached, true);
            $participant->exists = true;
        } else {
            $participant = MetaverseParticipant::where('metaverse_event_id', $event->id)
                ->where('participant_uuid', $uuid)
                ->first();
            if ($participant) {
                $store->put($cacheKey, $participant->getAttributes(), 60);
            }
        }

        if (! $participant || $participant->isBanned()) {
            return null;
        }

        if ($participant->session_id !== (string) ($claims['sid'] ?? '')) {
            return null;
        }

        return $participant;
    }

    public function revokeJti(string $jti): void
    {
        $ttl = max(120, (int) config('metaverse.jwt_ttl_seconds', 900));
        $this->cache->store()->put('mv:jti:revoked:'.$jti, 1, $ttl);
    }

    public function revokeSession(string $sessionId): void
    {
        $ttl = max(120, (int) config('metaverse.jwt_ttl_seconds', 900));
        $this->cache->store()->put('mv:sid:revoked:'.$sessionId, 1, $ttl);
    }

    public function markParticipantBanned(string $participantUuid, int $ttlHours = 74): void
    {
        $this->cache->store()->put('mv:ban:'.$participantUuid, 1, $ttlHours * 3600);
    }

    public function isJtiRevoked(string $jti): bool
    {
        return (bool) $this->cache->store()->get('mv:jti:revoked:'.$jti, false);
    }

    public function isSessionRevoked(string $sessionId): bool
    {
        return (bool) $this->cache->store()->get('mv:sid:revoked:'.$sessionId, false);
    }

    public function isParticipantBanned(string $participantUuid): bool
    {
        return (bool) $this->cache->store()->get('mv:ban:'.$participantUuid, false);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function encodeJwt(array $payload): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $h = $this->base64UrlEncode((string) json_encode($header, JSON_UNESCAPED_SLASHES));
        $p = $this->base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_SLASHES));
        $s = $this->base64UrlEncode(hash_hmac('sha256', $h.'.'.$p, $this->signingKey(), true));

        return $h.'.'.$p.'.'.$s;
    }

    protected function signingKey(): string
    {
        $explicit = config('metaverse.jwt_secret');
        if (is_string($explicit) && trim($explicit) !== '') {
            return hash('sha256', trim($explicit), true);
        }

        return hash('sha256', 'mayhen-metaverse-jwt-v1|'.(string) config('app.key'), true);
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function base64UrlDecode(string $data): string
    {
        $padding = strlen($data) % 4;
        if ($padding > 0) {
            $data .= str_repeat('=', 4 - $padding);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}

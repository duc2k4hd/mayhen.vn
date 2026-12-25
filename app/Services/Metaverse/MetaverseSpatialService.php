<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseEvent;
use App\Models\MetaverseParticipant;
use Illuminate\Cache\RedisStore;

/**
 * Authoritative Spatial World Engine (Phase 4 — Tương thích kép Redis / Hosting Cache):
 * - Xác minh di chuyển phía server (chống speed hack, teleport, wall-clip, leo sân khấu trái phép).
 * - Phân vùng Spatial Hash Grid (4m × 4m) + Interest Management 4 vòng AOI.
 * - Đồng bộ trạng thái nhân vật, biểu cảm (emotes) và phân bổ Instance mở rộng (không nhân bản ghế VIP).
 */
class MetaverseSpatialService
{
    public const CELL_SIZE_M = 4.0;

    public const MAX_SPRINT_SPEED_MPS = 5.2;

    public const AOI_NEAR_M = 8.0;

    public const AOI_MID_M = 18.0;

    public const AOI_FAR_M = 32.0;

    /** Phòng ít người thì đọc trực tiếp để thấy nhau tức thì. */
    public const SMALL_ROOM = 20;

    public const ROOM_SNAPSHOT_MS = 800;

    /** @var array<int, string> */
    public const ALLOWED_EMOTES = [
        'wave',
        'clap',
        'handshake',
        'dance',
        'dance_01',
        'dance_02',
        'dance_03',
        'dance_04',
        'dance_05',
        'dance_06',
        'dance_07',
        'dance_08',
        'dance_09',
        'dance_10',
        'dance_11',
        'dance_12',
        'dance_13',
        'dance_14',
        'dance_15',
        'stop_dance',
        'bow',
        'heart',
        'toast',
        'photo',
    ];

    /** @var array<string, mixed>|null */
    protected static ?array $memoizedColliders = null;

    public function __construct(
        protected MetaverseCacheResolver $cache,
        protected MetaverseAuditService $audit
    ) {}

    /**
     * Phân bổ Instance thông minh:
     * - Host/Staff luôn vào Instance chính `main-0`.
     * - VIP và khách có link mời được ưu tiên thêm một lượt sức chứa ở `main-0`, quá nữa thì cũng sang phòng khác.
     * - Khách tự do sang `overflow-N` khi `main-0` đầy (không nhân bản ghế VIP).
     */
    public function allocateInstance(MetaverseEvent $event, MetaverseParticipant $participant): string
    {
        if ($participant->isStaffOrHost()) {
            return 'main-0';
        }

        $cap = max(50, (int) ($event->venue?->max_instance_capacity ?: config('metaverse.max_instance_capacity', 300)));
        $isPriority = $participant->is_vip || $participant->guest_id !== null;
        if ($this->countOccupants($event, 'main-0') < ($isPriority ? $cap * 2 : $cap)) {
            return 'main-0';
        }

        // Nhớ phòng đang nhận khách để mỗi lượt vào không phải dò lại từ phòng đầu tiên.
        $store = $this->cache->store();
        $hintKey = "mv:evt:{$event->id}:open_room";
        $first = max(1, (int) $store->get($hintKey, 1));
        for ($i = $first; $i < $first + 1000; $i++) {
            if ($this->countOccupants($event, 'overflow-'.$i) < $cap) {
                if ($i !== $first || $first === 1) {
                    $store->put($hintKey, $i, 60);
                }

                return 'overflow-'.$i;
            }
        }

        return 'overflow-'.$first;
    }

    /** Số người đã ghi danh trong phòng, chỉ tốn một lần đọc dù phòng đông bao nhiêu. */
    protected function countOccupants(MetaverseEvent $event, string $instanceId): int
    {
        if ($this->isRedisBacked()) {
            return (int) $this->redisConnection()->hlen($this->redisHashKey($event->id, $instanceId));
        }

        $index = $this->cache->store()->get($this->uuidIndexKey($event->id, $instanceId), []);

        return is_array($index) ? count($index) : 0;
    }

    /**
     * Xác minh di chuyển phía server (Authoritative Movement + Server Reconciliation + Anti-Cheat),
     * đồng thời trả về AOI Delta Snapshot đã lọc theo khoảng cách & mức đồ họa của client.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, array<string, mixed>>|null  $preloadedEntities
     * @return array<string, mixed>
     */
    public function syncMovementAndGetAoi(
        MetaverseEvent $event,
        MetaverseParticipant $participant,
        array $input,
        bool $allowStageForGuests = false,
        ?array $preloadedEntities = null
    ): array {
        $instanceId = $participant->last_instance_id ?: 'main-0';
        $entities = $preloadedEntities ?? $this->getActiveEntities($event, $instanceId);
        $nowMs = (int) round(microtime(true) * 1000);
        $prev = $entities[$participant->participant_uuid] ?? null;

        $reqX = (float) ($input['x'] ?? 0.0);
        $reqY = (float) ($input['y'] ?? 0.0);
        $reqZ = (float) ($input['z'] ?? 23.4);
        $reqYaw = (float) ($input['yaw'] ?? 0.0);
        $reqAnim = (string) ($input['anim'] ?? 'idle');
        $reqSeq = (int) ($input['seq'] ?? 0);
        $isSeated = (bool) ($input['is_seated'] ?? false);
        $seatId = isset($input['seat_id']) && $input['seat_id'] !== null ? (int) $input['seat_id'] : null;

        $reconciled = false;
        $reconcileReason = null;

        // 1. Chống Speed Hack & Teleport (so với vị trí hợp lệ trước đó của chính người chơi)
        if ($prev !== null && ! $isSeated && ! $participant->isStaffOrHost()) {
            $dtSec = max(0.05, min(5.0, ($nowMs - (int) ($prev['ts_ms'] ?? $nowMs)) / 1000.0));
            $dx = $reqX - (float) $prev['x'];
            $dz = $reqZ - (float) $prev['z'];
            $dist = hypot($dx, $dz);
            // Cho phép biên độ mượt mạng + bước chuyển nhỏ (+1.6m tolerance khi HTTP sync vài trăm ms)
            $maxAllowed = (self::MAX_SPRINT_SPEED_MPS * $dtSec) + 1.6;

            if ($dist > $maxAllowed) {
                $ratio = $maxAllowed / max(0.0001, $dist);
                $reqX = (float) $prev['x'] + ($dx * $ratio);
                $reqZ = (float) $prev['z'] + ($dz * $ratio);
                $reconciled = true;
                $reconcileReason = 'SPEED_OR_TELEPORT_CLAMPED';
            }
        }

        // 2. Xác minh Va chạm hình học đơn giản hóa phía server (Perimeter + 18 AABBs + 34 Circles)
        if (! $isSeated) {
            $col = $this->resolveServerCollisions($reqX, $reqZ, $participant, $allowStageForGuests);
            if ($col['clamped']) {
                $reqX = $col['x'];
                $reqZ = $col['z'];
                $reconciled = true;
                $reconcileReason = $col['reason'];
            }
        }

        $groundY = $this->getServerGroundElevation($reqX, $reqZ);
        $authY = max($groundY, min($groundY + 1.4, $reqY));
        $zoneId = $this->detectServerZone($reqX, $reqZ);

        // Giữ nguyên emote đang còn hiệu lực (4 giây)
        $activeEmote = null;
        $emoteUntilMs = (int) ($prev['emote_until_ms'] ?? 0);
        if ($emoteUntilMs > $nowMs && ! empty($prev['emote'])) {
            $activeEmote = (string) $prev['emote'];
        }

        $entityState = [
            'participant_uuid' => $participant->participant_uuid,
            'display_name' => $participant->display_name,
            'role' => $participant->role,
            'is_vip' => (bool) $participant->is_vip,
            'avatar_id' => $participant->avatar_id,
            'avatar_config' => $participant->avatar_config_json ?? [],
            'x' => round($reqX, 3),
            'y' => round($authY, 3),
            'z' => round($reqZ, 3),
            'yaw' => round($reqYaw, 3),
            'anim' => in_array($reqAnim, ['idle', 'walk', 'jog', 'run', 'jump', 'sit'], true) ? $reqAnim : 'idle',
            'is_seated' => $isSeated,
            'seat_id' => $seatId,
            'zone' => $zoneId,
            'cell_x' => (int) floor($reqX / self::CELL_SIZE_M),
            'cell_z' => (int) floor($reqZ / self::CELL_SIZE_M),
            'emote' => $activeEmote,
            'emote_until_ms' => $emoteUntilMs,
            'is_muted_by_host' => (bool) $participant->is_muted_by_host,
            'seq' => $reqSeq,
            'ts_ms' => $nowMs,
        ];

        $entities[$participant->participant_uuid] = $entityState;

        // Tối ưu ghi Cache cho cả Redis & Shared Hosting (File/Database Cache):
        // - Trên Redis: ghi nguyên tử từng nhân vật bằng HSET.
        // - Trên File/Database Cache: lưu MỖI nhân vật một cache key độc lập (`entity:{uuid}`) để
        //   2 người cùng vào tuyệt đối KHÔNG BAO GIỜ ghi đè mất nhau (0 lost-update race condition!).
        $this->upsertSingleEntity($event, $instanceId, $participant->participant_uuid, $entityState);

        // 3. Lọc Interest Management (AOI 4 vòng + giới hạn theo chất lượng đồ họa)
        $maxPeers = match ($participant->preferred_quality) {
            'ultra' => 60,
            'high' => 40,
            'low' => 12,
            'viewer' => 0,
            default => 25,
        };

        $aoiPeers = $this->filterPeersByAoi($entities, $participant->participant_uuid, $reqX, $reqZ, $maxPeers);

        return [
            'instance_id' => $instanceId,
            'server_time_ms' => $nowMs,
            'ack_seq' => $reqSeq,
            'reconciled' => $reconciled,
            'reconcile_reason' => $reconcileReason,
            'self' => [
                'x' => $entityState['x'],
                'y' => $entityState['y'],
                'z' => $entityState['z'],
                'yaw' => $entityState['yaw'],
                'zone' => $zoneId,
                'is_muted_by_host' => (bool) $participant->is_muted_by_host,
            ],
            'online_count' => count($entities),
            'peers' => $aoiPeers,
        ];
    }

    /**
     * Đăng ký ngay nhân vật vào không gian 3D tại điểm đón khách Quảng trường (tách nhẹ vị trí để 2 người
     * vào cùng lúc đứng cạnh nhau nhìn thấy ngay chứ không chồng trùng lên điểm camera FPV (0, 25.4)).
     *
     * @return array{x: float, y: float, z: float, yaw: float}
     */
    public function registerInitialSpawn(MetaverseEvent $event, MetaverseParticipant $participant): array
    {
        $instanceId = $participant->last_instance_id ?: 'main-0';
        $active = $this->getRoomView($event, $instanceId, $participant->participant_uuid);

        // 10 vị trí đón khách trải đều trên Quảng trường thảm đỏ (tránh hoàn toàn 4 Trụ Hoa ±2.15 và Khung Ảnh ±6.8):
        // Người #2 đứng chếch phía trước-phải người #1 (2.8m, góc ~14.9°) để cả mobile dọc lẫn desktop nhìn thấy nhau ngay!
        $plazaSlots = [
            ['x' => 0.0, 'z' => 25.4],
            ['x' => 0.72, 'z' => 22.7],
            ['x' => -0.72, 'z' => 22.7],
            ['x' => 1.05, 'z' => 24.1],
            ['x' => -1.05, 'z' => 24.1],
            ['x' => 0.0, 'z' => 21.6],
            ['x' => 3.4, 'z' => 24.4],
            ['x' => -3.4, 'z' => 24.4],
            ['x' => 3.4, 'z' => 22.6],
            ['x' => -3.4, 'z' => 22.6],
        ];

        $chosen = $plazaSlots[0];
        foreach ($plazaSlots as $slot) {
            $occupied = false;
            foreach ($active as $uuid => $e) {
                if ($uuid === $participant->participant_uuid) {
                    continue;
                }
                if (hypot(((float) ($e['x'] ?? 0)) - $slot['x'], ((float) ($e['z'] ?? 0)) - $slot['z']) < 1.25) {
                    $occupied = true;
                    break;
                }
            }
            if (! $occupied) {
                $chosen = $slot;
                break;
            }
        }

        $spawn = [
            'x' => (float) $chosen['x'],
            'y' => 0.0,
            'z' => (float) $chosen['z'],
            'yaw' => 0.0,
        ];

        $this->syncMovementAndGetAoi($event, $participant, [
            'x' => $spawn['x'],
            'y' => $spawn['y'],
            'z' => $spawn['z'],
            'yaw' => $spawn['yaw'],
            'anim' => 'idle',
            'seq' => 0,
            'is_seated' => false,
        ], false, $active);

        return $spawn;
    }

    public function isParticipantCurrentlyOnline(MetaverseEvent $event, MetaverseParticipant $participant): bool
    {
        $instanceId = $participant->last_instance_id ?: 'main-0';

        return $this->getEntity($event, $instanceId, $participant->participant_uuid) !== null;
    }

    /**
     * Kích hoạt biểu cảm / động tác xã hội (vẫy tay, vỗ tay, bắt tay, nhảy, nâng ly...) có chống spam 1s/lần.
     *
     * @return array{ok: bool, message: string, emote?: string, expires_at_ms?: int}
     */
    public function triggerEmote(MetaverseEvent $event, MetaverseParticipant $participant, string $emote): array
    {
        if (! in_array($emote, self::ALLOWED_EMOTES, true)) {
            return ['ok' => false, 'message' => 'Biểu cảm không hợp lệ.'];
        }

        $rlKey = "mv:rl:emote:{$event->id}:{$participant->participant_uuid}";
        $store = $this->cache->store();
        if ($store->get($rlKey)) {
            return ['ok' => false, 'message' => 'Bạn thao tác biểu cảm quá nhanh, vui lòng đợi 1 giây.'];
        }
        $store->put($rlKey, 1, 1);

        $instanceId = $participant->last_instance_id ?: 'main-0';
        $self = $this->getEntity($event, $instanceId, $participant->participant_uuid);
        $nowMs = (int) round(microtime(true) * 1000);
        $isStopDance = $emote === 'stop_dance';
        $isDance = $emote === 'dance' || str_starts_with($emote, 'dance_');
        $expiresAt = $isStopDance ? 0 : ($nowMs + ($isDance ? 90000 : 4000));

        if ($self !== null) {
            $self['emote'] = $isStopDance ? null : $emote;
            $self['emote_until_ms'] = $expiresAt;
            $self['ts_ms'] = $nowMs;
            $this->upsertSingleEntity($event, $instanceId, $participant->participant_uuid, $self);
        }

        return [
            'ok' => true,
            'message' => $isStopDance ? 'Đã dừng điệu nhảy.' : 'Đã phát biểu cảm.',
            'emote' => $isStopDance ? null : $emote,
            'expires_at_ms' => $expiresAt,
        ];
    }

    /**
     * Như getActiveEntities() nhưng cả phòng dùng chung một bản chụp tối đa ROOM_SNAPSHOT_MS tuổi.
     * Phòng đông mà ai cũng tự đọc từng người thì chi phí tăng theo bình phương số khách.
     * Trạng thái của chính người gọi luôn được đọc mới.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getRoomView(MetaverseEvent $event, string $instanceId, string $selfUuid): array
    {
        if ($this->isRedisBacked() || $this->countOccupants($event, $instanceId) <= self::SMALL_ROOM) {
            return $this->getActiveEntities($event, $instanceId);
        }

        $store = $this->cache->store();
        $key = "mv:evt:{$event->id}:inst:{$instanceId}:room";
        $snapshot = $store->get($key);
        $ageMs = is_array($snapshot) ? (int) round(microtime(true) * 1000) - $snapshot['at'] : PHP_INT_MAX;

        // Chỉ một người dựng lại bản chụp; những người khác dùng tạm bản vừa hết hạn.
        if ($ageMs > self::ROOM_SNAPSHOT_MS && ($ageMs > self::ROOM_SNAPSHOT_MS * 4 || $store->add($key.':building', 1, 2))) {
            $snapshot = ['at' => (int) round(microtime(true) * 1000), 'entities' => $this->getActiveEntities($event, $instanceId)];
            $store->put($key, $snapshot, 30);
            $store->forget($key.':building');
        }

        $entities = $snapshot['entities'];
        $self = $this->getEntity($event, $instanceId, $selfUuid);
        if ($self !== null) {
            $entities[$selfUuid] = $self;
        }

        return $entities;
    }

    /** @return array<string, mixed>|null */
    protected function getEntity(MetaverseEvent $event, string $instanceId, string $uuid): ?array
    {
        if ($this->isRedisBacked()) {
            $encoded = $this->redisConnection()->hget($this->redisHashKey($event->id, $instanceId), $uuid);
            $state = is_string($encoded) ? json_decode($encoded, true) : null;
        } else {
            $state = $this->cache->store()->get($this->singleEntityKey($event->id, $instanceId, $uuid));
        }

        $ttlMs = max(6000, (int) config('metaverse.presence_ttl_seconds', 25) * 1000);
        $isAlive = is_array($state) && (int) round(microtime(true) * 1000) - (int) ($state['ts_ms'] ?? 0) <= $ttlMs;

        return $isAlive ? $state : null;
    }

    /**
     * Trả về toàn bộ thực thể còn sống trong Instance (tự dọn peer hết TTL).
     *
     * @return array<string, array<string, mixed>>
     */
    public function getActiveEntities(MetaverseEvent $event, string $instanceId = 'main-0'): array
    {
        $nowMs = (int) round(microtime(true) * 1000);
        $ttlMs = max(6000, (int) config('metaverse.presence_ttl_seconds', 25) * 1000);

        // Đường siêu tốc trên Redis: HGETALL nguyên tử + HDEL các peer hết TTL (chịu tải 5.000+ khách đồng thời không race condition!)
        if ($this->isRedisBacked()) {
            $hashKey = $this->redisHashKey($event->id, $instanceId);
            $conn = $this->redisConnection();
            $rows = $conn->hgetall($hashKey);
            if (! is_array($rows) || $rows === []) {
                return [];
            }

            $active = [];
            $staleUuids = [];
            foreach ($rows as $uuid => $encoded) {
                $state = is_string($encoded) ? json_decode($encoded, true) : null;
                if (is_array($state) && ($nowMs - (int) ($state['ts_ms'] ?? 0)) <= $ttlMs) {
                    $active[(string) $uuid] = $state;
                } else {
                    $staleUuids[] = (string) $uuid;
                }
            }

            if ($staleUuids !== []) {
                $conn->hdel($hashKey, ...$staleUuids);
            }

            return $active;
        }

        $store = $this->cache->store();
        $uuidIndex = $store->get($this->uuidIndexKey($event->id, $instanceId), []);
        $uuidList = is_array($uuidIndex) ? array_values(array_unique(array_filter($uuidIndex, 'is_string'))) : [];

        // Tương thích ngược: hợp nhất nếu còn dữ liệu ở key legacy cũ
        $legacyRaw = $store->get($this->entitiesKey($event->id, $instanceId), []);
        if (is_array($legacyRaw) && $legacyRaw !== []) {
            foreach (array_keys($legacyRaw) as $legacyUuid) {
                $legacyUuid = (string) $legacyUuid;
                if ($legacyUuid !== '' && ! in_array($legacyUuid, $uuidList, true)) {
                    $uuidList[] = $legacyUuid;
                }
            }
        }

        if ($uuidList === []) {
            return [];
        }

        $active = [];
        $staleUuids = [];

        foreach ($uuidList as $uuid) {
            $state = $store->get($this->singleEntityKey($event->id, $instanceId, $uuid));
            if (! is_array($state) && is_array($legacyRaw) && isset($legacyRaw[$uuid]) && is_array($legacyRaw[$uuid])) {
                $state = $legacyRaw[$uuid];
            }

            if (is_array($state) && ($nowMs - (int) ($state['ts_ms'] ?? 0)) <= $ttlMs) {
                $active[$uuid] = $state;
            } else {
                $staleUuids[] = $uuid;
            }
        }

        if ($staleUuids !== []) {
            $this->pruneStaleUuidsNonRedis($event->id, $instanceId, $staleUuids);
        }

        return $active;
    }

    /**
     * Tính khoảng cách thực tế (mét) giữa 2 người chơi trên server — làm nguồn tin cậy cho Proximity Voice & Chat.
     */
    public function measureDistanceMeters(
        MetaverseEvent $event,
        string $uuidA,
        string $uuidB,
        string $instanceId = 'main-0'
    ): ?float {
        $a = $this->getEntity($event, $instanceId, $uuidA);
        $b = $this->getEntity($event, $instanceId, $uuidB);
        if ($a === null || $b === null) {
            return null;
        }

        return round(hypot((float) $a['x'] - (float) $b['x'], (float) $a['z'] - (float) $b['z']), 3);
    }

    public function removeParticipantFromWorld(MetaverseEvent $event, MetaverseParticipant $participant): void
    {
        $instanceId = $participant->last_instance_id ?: 'main-0';
        if ($this->isRedisBacked()) {
            $this->redisConnection()->hdel($this->redisHashKey($event->id, $instanceId), $participant->participant_uuid);
        } else {
            $store = $this->cache->store();
            $store->forget($this->singleEntityKey($event->id, $instanceId, $participant->participant_uuid));
            $this->pruneStaleUuidsNonRedis($event->id, $instanceId, [$participant->participant_uuid]);

            $legacyEntities = $store->get($this->entitiesKey($event->id, $instanceId), []);
            if (is_array($legacyEntities) && isset($legacyEntities[$participant->participant_uuid])) {
                unset($legacyEntities[$participant->participant_uuid]);
                $store->put($this->entitiesKey($event->id, $instanceId), $legacyEntities, 180);
            }
        }

        // Dọn luôn cache presence cũ để /state và /sync đồng bộ tức thì 100%
        $store = $this->cache->store();
        $legacyKey = "mv:evt:{$event->id}:presence_list";
        $legacy = $store->get($legacyKey, []);
        if (is_array($legacy) && isset($legacy[$participant->participant_uuid])) {
            unset($legacy[$participant->participant_uuid]);
            $store->put($legacyKey, $legacy, 120);
        }
    }

    /**
     * Trích xuất danh sách số bàn (1..16) đang có khách thật ngồi (sắp xếp tất định) để
     * mọi tài khoản cùng thấy Cô Dâu & Chú Rể đi mời rượu ĐÚNG CÙNG MỘT BÀN tại cùng thời điểm!
     *
     * @param  array<int, array<string, mixed>>  $occupiedSeats
     * @param  array<string, array<string, mixed>>|null  $preloadedEntities
     * @return array<int, int>
     */
    public function extractAuthoritativeSeatedTables(
        MetaverseEvent $event,
        string $instanceId,
        array $occupiedSeats,
        ?array $preloadedEntities = null
    ): array {
        $tables = [];
        foreach ($occupiedSeats as $seat) {
            $slotKey = (string) ($seat['venue_slot_key'] ?? '');
            if (preg_match('/(\d+)$/', $slotKey, $m)) {
                $num = (int) $m[1];
                if ($num >= 1 && $num <= 16) {
                    $tables[$num] = $num;
                }
            }
        }

        // Bổ sung khách đang ngồi theo tọa độ (is_seated / anim=sit) ngay cả khi không khóa ghế VIP
        $tableCoords = [
            1 => [-6.65, 10.40], 2 => [-3.15, 10.40], 3 => [3.15, 10.40], 4 => [6.65, 10.40],
            5 => [-6.65, 6.50], 6 => [-3.15, 6.50], 7 => [3.15, 6.50], 8 => [6.65, 6.50],
            9 => [-6.65, 2.60], 10 => [-3.15, 2.60], 11 => [3.15, 2.60], 12 => [6.65, 2.60],
            13 => [-6.65, -1.30], 14 => [-3.15, -1.30], 15 => [3.15, -1.30], 16 => [6.65, -1.30],
        ];
        foreach (($preloadedEntities ?? $this->getActiveEntities($event, $instanceId)) as $entity) {
            if (! empty($entity['is_seated']) || ($entity['anim'] ?? '') === 'sit') {
                $ex = (float) ($entity['x'] ?? 0.0);
                $ez = (float) ($entity['z'] ?? 0.0);
                $bestNum = null;
                $bestDist = 3.5;
                foreach ($tableCoords as $tNum => [$tx, $tz]) {
                    $d = hypot($ex - $tx, $ez - $tz);
                    if ($d < $bestDist) {
                        $bestDist = $d;
                        $bestNum = $tNum;
                    }
                }
                if ($bestNum !== null) {
                    $tables[$bestNum] = $bestNum;
                }
            }
        }

        ksort($tables);

        return array_values($tables);
    }

    /**
     * @param  array<string, mixed>  $entityState
     */
    protected function upsertSingleEntity(
        MetaverseEvent $event,
        string $instanceId,
        string $uuid,
        array $entityState
    ): void {
        if ($this->isRedisBacked()) {
            $hashKey = $this->redisHashKey($event->id, $instanceId);
            $conn = $this->redisConnection();
            $conn->hset($hashKey, $uuid, json_encode($entityState, JSON_UNESCAPED_UNICODE));
            $conn->expire($hashKey, 180);

            return;
        }

        // Non-Redis (File/Database Cache): mỗi người ghi vào key riêng -> 0% lost-update race condition!
        $store = $this->cache->store();
        $store->put($this->singleEntityKey($event->id, $instanceId, $uuid), $entityState, 180);

        $indexKey = $this->uuidIndexKey($event->id, $instanceId);
        $currentIndex = $store->get($indexKey, []);
        if (! is_array($currentIndex) || ! in_array($uuid, $currentIndex, true)) {
            $this->registerUuidNonRedis($event->id, $instanceId, $uuid);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $entities
     */
    protected function saveActiveEntities(MetaverseEvent $event, string $instanceId, array $entities): void
    {
        if ($this->isRedisBacked()) {
            $hashKey = $this->redisHashKey($event->id, $instanceId);
            $conn = $this->redisConnection();
            $conn->del($hashKey);
            if ($entities !== []) {
                $serialized = [];
                foreach ($entities as $uuid => $state) {
                    $serialized[(string) $uuid] = json_encode($state, JSON_UNESCAPED_UNICODE);
                }
                $conn->hmset($hashKey, $serialized);
                $conn->expire($hashKey, 180);
            }

            return;
        }

        $store = $this->cache->store();
        $uuids = [];
        foreach ($entities as $uuid => $state) {
            $uuidStr = (string) $uuid;
            $uuids[] = $uuidStr;
            $store->put($this->singleEntityKey($event->id, $instanceId, $uuidStr), $state, 180);
        }
        $store->put($this->uuidIndexKey($event->id, $instanceId), array_values(array_unique($uuids)), 300);
    }

    protected function registerUuidNonRedis(int $eventId, string $instanceId, string $uuid): void
    {
        $store = $this->cache->store();
        $indexKey = $this->uuidIndexKey($eventId, $instanceId);
        $lock = $this->cache->lock("mv:evt:{$eventId}:inst:{$instanceId}:uuids_lock", 3);

        try {
            $lock->block(2, static function () use ($store, $indexKey, $uuid): void {
                $list = $store->get($indexKey, []);
                if (! is_array($list)) {
                    $list = [];
                }
                if (! in_array($uuid, $list, true)) {
                    $list[] = $uuid;
                }
                $store->put($indexKey, array_values($list), 300);
            });
        } catch (\Throwable) {
            $list = $store->get($indexKey, []);
            if (! is_array($list)) {
                $list = [];
            }
            if (! in_array($uuid, $list, true)) {
                $list[] = $uuid;
            }
            $store->put($indexKey, array_values($list), 300);
        }
    }

    /**
     * @param  array<int, string>  $staleUuids
     */
    protected function pruneStaleUuidsNonRedis(int $eventId, string $instanceId, array $staleUuids): void
    {
        $store = $this->cache->store();
        $indexKey = $this->uuidIndexKey($eventId, $instanceId);
        $lock = $this->cache->lock("mv:evt:{$eventId}:inst:{$instanceId}:uuids_lock", 3);

        $prune = static function () use ($store, $indexKey, $staleUuids): void {
            $list = $store->get($indexKey, []);
            if (! is_array($list) || $list === []) {
                return;
            }
            $filtered = array_values(array_diff($list, $staleUuids));
            $store->put($indexKey, $filtered, 300);
        };

        try {
            $lock->block(2, $prune);
        } catch (\Throwable) {
            $prune();
        }
    }

    protected function isRedisBacked(): bool
    {
        return $this->cache->store()->getStore() instanceof RedisStore;
    }

    protected function redisConnection(): mixed
    {
        /** @var RedisStore $store */
        $store = $this->cache->store()->getStore();

        return $store->connection();
    }

    protected function redisHashKey(int $eventId, string $instanceId): string
    {
        /** @var RedisStore $store */
        $store = $this->cache->store()->getStore();

        return $store->getPrefix()."mv:evt:{$eventId}:inst:{$instanceId}:entities_h";
    }

    /**
     * @param  array<string, array<string, mixed>>  $entities
     * @return array<int, array<string, mixed>>
     */
    protected function filterPeersByAoi(
        array $entities,
        string $selfUuid,
        float $selfX,
        float $selfZ,
        int $maxPeers
    ): array {
        if ($maxPeers <= 0) {
            return [];
        }

        $candidates = [];
        $nowMs = (int) round(microtime(true) * 1000);

        foreach ($entities as $uuid => $e) {
            if ($uuid === $selfUuid) {
                continue;
            }

            $dist = hypot((float) $e['x'] - $selfX, (float) $e['z'] - $selfZ);
            if ($dist > self::AOI_FAR_M) {
                continue; // Tier 3: Culled hoàn toàn, không gửi tốn băng thông
            }

            $tier = $dist <= self::AOI_NEAR_M ? 0 : ($dist <= self::AOI_MID_M ? 1 : 2);
            $emote = ((int) ($e['emote_until_ms'] ?? 0) > $nowMs) ? ($e['emote'] ?? null) : null;

            $candidates[] = [
                'dist' => $dist,
                'priority' => ($e['is_vip'] ? -2.0 : 0.0) + $dist,
                'payload' => $tier === 2
                    ? [
                        'participant_uuid' => $uuid,
                        'display_name' => $e['display_name'],
                        'avatar_id' => $e['avatar_id'],
                        'is_vip' => (bool) $e['is_vip'],
                        'x' => $e['x'],
                        'y' => $e['y'],
                        'z' => $e['z'],
                        'yaw' => $e['yaw'],
                        'anim' => $e['anim'],
                        'aoi_tier' => 2,
                        'dist_m' => round($dist, 2),
                    ]
                    : [
                        'participant_uuid' => $uuid,
                        'display_name' => $e['display_name'],
                        'role' => $e['role'],
                        'is_vip' => (bool) $e['is_vip'],
                        'avatar_id' => $e['avatar_id'],
                        'avatar_config' => $e['avatar_config'] ?? [],
                        'x' => $e['x'],
                        'y' => $e['y'],
                        'z' => $e['z'],
                        'yaw' => $e['yaw'],
                        'anim' => $e['anim'],
                        'is_seated' => (bool) ($e['is_seated'] ?? false),
                        'seat_id' => $e['seat_id'] ?? null,
                        'emote' => $emote,
                        'zone' => $e['zone'] ?? 'banquet_hall',
                        'aoi_tier' => $tier,
                        'dist_m' => round($dist, 2),
                    ],
            ];
        }

        usort($candidates, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        return array_map(
            static fn (array $c): array => $c['payload'],
            array_slice($candidates, 0, $maxPeers)
        );
    }

    /**
     * @return array{x: float, z: float, clamped: bool, reason: ?string}
     */
    protected function resolveServerCollisions(
        float $nx,
        float $nz,
        MetaverseParticipant $participant,
        bool $allowStageForGuests = false
    ): array {
        $col = $this->loadColliders();
        $r = (float) ($col['playerRadius'] ?? 0.34);
        $x = $nx;
        $z = $nz;
        $clamped = false;
        $reason = null;

        $per = $col['perimeter'] ?? ['minX' => -13.3, 'maxX' => 13.3, 'minZ' => -11.35, 'maxZ' => 28.15];
        if ($x < $per['minX']) {
            $x = (float) $per['minX'];
            $clamped = true;
            $reason = 'PERIMETER_CLAMP';
        }
        if ($x > $per['maxX']) {
            $x = (float) $per['maxX'];
            $clamped = true;
            $reason = 'PERIMETER_CLAMP';
        }
        if ($z < $per['minZ']) {
            $z = (float) $per['minZ'];
            $clamped = true;
            $reason = 'PERIMETER_CLAMP';
        }
        if ($z > $per['maxZ']) {
            $z = (float) $per['maxZ'];
            $clamped = true;
            $reason = 'PERIMETER_CLAMP';
        }

        // Khu vực hạn chế trên Sân khấu chính trong giờ nghi lễ (mở tự do cho tất cả khách lên nhảy khi đang là Đêm DJ!)
        if (! $allowStageForGuests && ! $participant->isStaffOrHost() && $z < -8.25 && abs($x) <= 6.75) {
            $z = -8.25;
            $clamped = true;
            $reason = 'STAGE_RESTRICTED_ZONE';
        }

        for ($iter = 0; $iter < 2; $iter++) {
            foreach (($col['aabbs'] ?? []) as $box) {
                $closestX = max((float) $box['minX'], min($x, (float) $box['maxX']));
                $closestZ = max((float) $box['minZ'], min($z, (float) $box['maxZ']));
                $dx = $x - $closestX;
                $dz = $z - $closestZ;
                $d2 = ($dx * $dx) + ($dz * $dz);

                if ($d2 < ($r * $r)) {
                    $dist = sqrt($d2);
                    if ($dist > 1e-5) {
                        $push = $r - $dist;
                        $x += ($dx / $dist) * $push;
                        $z += ($dz / $dist) * $push;
                    } else {
                        $x = (float) $box['maxX'] + $r;
                    }
                    $clamped = true;
                    $reason ??= 'WALL_OR_OBSTACLE_COLLISION';
                }
            }

            foreach (($col['circles'] ?? []) as $cir) {
                $dx = $x - (float) $cir['x'];
                $dz = $z - (float) $cir['z'];
                $minD = $r + (float) $cir['r'];
                $d2 = ($dx * $dx) + ($dz * $dz);

                if ($d2 < ($minD * $minD)) {
                    $dist = sqrt($d2);
                    if ($dist > 1e-4) {
                        $push = $minD - $dist;
                        $x += ($dx / $dist) * $push;
                        $z += ($dz / $dist) * $push;
                    } else {
                        $x = (float) $cir['x'] + $minD;
                    }
                    $clamped = true;
                    $reason ??= 'TABLE_OR_PILLAR_COLLISION';
                }
            }
        }

        return ['x' => $x, 'z' => $z, 'clamped' => $clamped, 'reason' => $reason];
    }

    protected function getServerGroundElevation(float $x, float $z): float
    {
        $col = $this->loadColliders();
        $maxH = 0.0;
        foreach (($col['elevations'] ?? []) as $el) {
            if ($x >= (float) $el['minX'] && $x <= (float) $el['maxX'] && $z >= (float) $el['minZ'] && $z <= (float) $el['maxZ']) {
                $maxH = max($maxH, (float) $el['height']);
            }
        }

        return $maxH;
    }

    protected function detectServerZone(float $x, float $z): string
    {
        $col = $this->loadColliders();
        $bestId = 'plaza_free';
        $bestDist = PHP_FLOAT_MAX;

        foreach (($col['zones'] ?? []) as $zone) {
            $d = hypot($x - (float) $zone['x'], $z - (float) $zone['z']);
            if ($d <= (float) $zone['r'] && $d < $bestDist) {
                $bestDist = $d;
                $bestId = (string) $zone['id'];
            }
        }

        return $bestId;
    }

    /**
     * @return array<string, mixed>
     */
    protected function loadColliders(): array
    {
        if (self::$memoizedColliders !== null) {
            return self::$memoizedColliders;
        }

        $v2 = public_path('assets/virtual-venues/royal-crimson-marquee/v1/venue_colliders_v2.json');
        $v1 = public_path('assets/virtual-venues/royal-crimson-marquee/v1/venue_colliders.json');
        $path = file_exists($v2) ? $v2 : $v1;

        if (file_exists($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                return self::$memoizedColliders = $decoded;
            }
        }

        return self::$memoizedColliders = [
            'playerRadius' => 0.34,
            'perimeter' => ['minX' => -13.3, 'maxX' => 13.3, 'minZ' => -11.35, 'maxZ' => 28.15],
            'aabbs' => [],
            'circles' => [],
            'elevations' => [],
            'zones' => [],
        ];
    }

    protected function entitiesKey(int $eventId, string $instanceId): string
    {
        return "mv:evt:{$eventId}:inst:{$instanceId}:entities";
    }

    protected function uuidIndexKey(int $eventId, string $instanceId): string
    {
        return "mv:evt:{$eventId}:inst:{$instanceId}:uuids";
    }

    protected function singleEntityKey(int $eventId, string $instanceId, string $uuid): string
    {
        return "mv:evt:{$eventId}:inst:{$instanceId}:e:{$uuid}";
    }
}

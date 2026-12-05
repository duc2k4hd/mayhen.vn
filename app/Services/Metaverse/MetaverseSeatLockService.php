<?php

namespace App\Services\Metaverse;

use App\Models\Guest;
use App\Models\MetaverseEvent;
use App\Models\MetaverseParticipant;
use App\Models\MetaverseSeat;
use App\Models\MetaverseTableMapping;

/**
 * Quản lý khóa ghế nguyên tử (Redis / Hosting Cache Lock), xử lý tranh chấp đồng thời,
 * kiểm tra quyền bàn VIP & giữ chỗ 120 giây khi khách mất kết nối.
 */
class MetaverseSeatLockService
{
    public function __construct(protected MetaverseCacheResolver $cache) {}

    /**
     * Chiếm 1 ghế cụ thể một cách nguyên tử.
     *
     * @return array{ok: bool, code: string, message: string, seat?: array<string, mixed>}
     */
    public function occupySeat(
        MetaverseEvent $event,
        MetaverseParticipant $participant,
        MetaverseSeat $seat,
        string $instanceId = 'main-0'
    ): array {
        if ((int) $seat->metaverse_event_id !== (int) $event->id) {
            return ['ok' => false, 'code' => 'SEAT_NOT_FOUND', 'message' => 'Ghế không thuộc sự kiện này.'];
        }

        $table = $seat->tableMapping;
        if (! $table) {
            return ['ok' => false, 'code' => 'TABLE_NOT_FOUND', 'message' => 'Không tìm thấy thông tin bàn tiệc.'];
        }

        // Quy tắc bảo vệ bàn VIP & ghế đã chỉ định đích danh
        if (! $this->canParticipantUseSeat($participant, $table, $seat)) {
            return [
                'ok' => false,
                'code' => 'SEAT_FORBIDDEN',
                'message' => $table->table_type === MetaverseTableMapping::TYPE_VIP || $seat->is_vip_seat
                    ? 'Đây là khu vực ghế VIP. Vui lòng sử dụng mã VIP hoặc ngồi tại bàn khách mời.'
                    : 'Ghế này đã được chỉ định cho khách mời khác.',
            ];
        }

        $mutexKey = "mv:seat_mutex:{$event->id}:{$instanceId}:{$seat->id}";
        $stateKey = $this->seatStateKey($event->id, $instanceId, $seat->id);
        $holderKey = $this->participantSeatKey($event->id, $instanceId, $participant->participant_uuid);
        $graceTtl = max(30, (int) config('metaverse.seat_grace_seconds', 120));

        $lock = $this->cache->lock($mutexKey, 5);
        if (! $lock->get()) {
            return [
                'ok' => false,
                'code' => 'SEAT_CONTENTION',
                'message' => 'Ghế này vừa có khách khác chọn cùng lúc. Vui lòng chọn ghế kế bên.',
            ];
        }

        try {
            $store = $this->cache->store();
            $current = $store->get($stateKey);

            if (is_array($current) && ($current['participant_uuid'] ?? '') !== $participant->participant_uuid) {
                return [
                    'ok' => false,
                    'code' => 'SEAT_OCCUPIED',
                    'message' => 'Ghế này đang có khách ngồi. Bạn có thể chọn ghế trống khác hoặc đứng xem lễ.',
                ];
            }

            // Giải phóng ghế cũ nếu khách đang ngồi ghế khác
            $previousSeatId = $store->get($holderKey);
            if ($previousSeatId && (int) $previousSeatId !== (int) $seat->id) {
                $store->forget($this->seatStateKey($event->id, $instanceId, (int) $previousSeatId));
            }

            $payload = [
                'seat_id' => $seat->id,
                'table_mapping_id' => $table->id,
                'venue_slot_key' => $table->venue_slot_key,
                'table_name' => $table->display_name,
                'seat_index' => $seat->seat_index,
                'participant_uuid' => $participant->participant_uuid,
                'display_name' => $participant->display_name,
                'occupied_at' => now()->toIso8601String(),
                'grace_expires_at' => now()->addSeconds($graceTtl)->toIso8601String(),
            ];

            $store->put($stateKey, $payload, $graceTtl);
            $store->put($holderKey, $seat->id, $graceTtl);
            $this->registerOccupiedSeatIndex($event->id, $instanceId, $seat->id);

            $inwardYaw = round(atan2(-((float) $table->pos_x - (float) $seat->world_x), -((float) $table->pos_z - (float) $seat->world_z)), 3);

            return [
                'ok' => true,
                'code' => 'SEAT_OCCUPIED_OK',
                'message' => "Bạn đã ngồi vào {$table->display_name} — Ghế số {$seat->seat_index}.",
                'seat' => array_merge($payload, [
                    'world_x' => $seat->world_x,
                    'world_y' => $seat->world_y,
                    'world_z' => $seat->world_z,
                    'facing_yaw' => $inwardYaw,
                ]),
            ];
        } finally {
            $lock->release();
        }
    }

    public function releaseParticipantSeat(MetaverseEvent $event, MetaverseParticipant $participant, string $instanceId = 'main-0'): bool
    {
        $store = $this->cache->store();
        $holderKey = $this->participantSeatKey($event->id, $instanceId, $participant->participant_uuid);
        $seatId = $store->get($holderKey);
        if (! $seatId) {
            return false;
        }

        $stateKey = $this->seatStateKey($event->id, $instanceId, (int) $seatId);
        $current = $store->get($stateKey);
        if (is_array($current) && ($current['participant_uuid'] ?? '') === $participant->participant_uuid) {
            $store->forget($stateKey);
        }
        $store->forget($holderKey);

        return true;
    }

    /**
     * Trả về danh sách các ghế đang có người ngồi trong Instance hiện tại.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOccupiedSeats(MetaverseEvent $event, string $instanceId = 'main-0'): array
    {
        $store = $this->cache->store();
        $indexKey = $this->occupiedIndexKey($event->id, $instanceId);
        $seatIds = $store->get($indexKey, []);
        if (! is_array($seatIds) || empty($seatIds)) {
            return [];
        }

        $active = [];
        $liveIds = [];
        foreach ($seatIds as $seatId) {
            $data = $store->get($this->seatStateKey($event->id, $instanceId, (int) $seatId));
            if (is_array($data)) {
                $active[] = $data;
                $liveIds[] = (int) $seatId;
            }
        }

        if (count($liveIds) !== count($seatIds)) {
            $store->put($indexKey, array_values(array_unique($liveIds)), 7200);
        }

        return $active;
    }

    /**
     * Tìm bàn tiệc & ghế chỉ định của khách mời từ dữ liệu wedding_tables + metaverse_seats.
     *
     * @return array<string, mixed>|null
     */
    public function findMyAssignedSeat(MetaverseEvent $event, MetaverseParticipant $participant): ?array
    {
        $seat = null;
        if ($participant->guest_id) {
            $seat = MetaverseSeat::with('tableMapping.weddingTable')
                ->where('metaverse_event_id', $event->id)
                ->where('assigned_guest_id', $participant->guest_id)
                ->orderBy('assigned_guest_slot')
                ->first();

            // Nếu khách đã được xếp vào wedding_tables.id nhưng chưa gắn cụ thể ghế -> chọn ghế trống đầu tiên của bàn đó
            if (! $seat) {
                $guest = Guest::find($participant->guest_id);
                if ($guest && $guest->table_id) {
                    $mapping = MetaverseTableMapping::where('metaverse_event_id', $event->id)
                        ->where('wedding_table_id', $guest->table_id)
                        ->first();
                    if ($mapping) {
                        $seat = MetaverseSeat::with('tableMapping.weddingTable')
                            ->where('table_mapping_id', $mapping->id)
                            ->whereNull('assigned_guest_id')
                            ->orderBy('seat_index')
                            ->first()
                            ?? MetaverseSeat::with('tableMapping.weddingTable')
                                ->where('table_mapping_id', $mapping->id)
                                ->orderBy('seat_index')
                                ->first();
                    }
                }
            }
        }

        if (! $seat || ! $seat->tableMapping) {
            return null;
        }

        $table = $seat->tableMapping;
        $tableMates = [];
        if ($table->wedding_table_id) {
            $tableMates = Guest::where('wedding_id', $event->wedding_id)
                ->where('table_id', $table->wedding_table_id)
                ->when($participant->guest_id, fn ($q) => $q->where('id', '!=', $participant->guest_id))
                ->limit(10)
                ->pluck('name')
                ->all();
        }

        return [
            'seat_id' => $seat->id,
            'seat_index' => $seat->seat_index,
            'table_mapping_id' => $table->id,
            'wedding_table_id' => $table->wedding_table_id,
            'venue_slot_key' => $table->venue_slot_key,
            'table_name' => $table->display_name,
            'table_type' => $table->table_type,
            'zone_id' => $table->zone_id,
            'is_vip_seat' => (bool) $seat->is_vip_seat,
            'table_coords' => ['x' => $table->pos_x, 'y' => $table->pos_y, 'z' => $table->pos_z],
            'seat_coords' => [
                'x' => $seat->world_x,
                'y' => $seat->world_y,
                'z' => $seat->world_z,
                'yaw' => round(atan2(-((float) $table->pos_x - (float) $seat->world_x), -((float) $table->pos_z - (float) $seat->world_z)), 3),
            ],
            'table_mates' => $tableMates,
        ];
    }

    protected function canParticipantUseSeat(
        MetaverseParticipant $participant,
        MetaverseTableMapping $table,
        MetaverseSeat $seat
    ): bool {
        if ($participant->isStaffOrHost()) {
            return true;
        }

        if ($seat->assigned_guest_id !== null) {
            if ($participant->guest_id !== null && (int) $participant->guest_id === (int) $seat->assigned_guest_id) {
                return true;
            }

            return false;
        }

        if ($table->access_rule === 'vip_only' || $table->table_type === MetaverseTableMapping::TYPE_VIP || $seat->is_vip_seat) {
            return (bool) $participant->is_vip;
        }

        if ($table->access_rule === 'family_only') {
            return $participant->is_vip || in_array($participant->role, ['family_bride', 'family_groom'], true);
        }

        if ($table->access_rule === 'assigned_only') {
            return $participant->guest_id !== null && $table->wedding_table_id !== null
                && Guest::where('id', $participant->guest_id)->where('table_id', $table->wedding_table_id)->exists();
        }

        return true;
    }

    protected function registerOccupiedSeatIndex(int $eventId, string $instanceId, int $seatId): void
    {
        $store = $this->cache->store();
        $key = $this->occupiedIndexKey($eventId, $instanceId);
        $ids = $store->get($key, []);
        if (! is_array($ids)) {
            $ids = [];
        }
        if (! in_array($seatId, $ids, true)) {
            $ids[] = $seatId;
            $store->put($key, $ids, 7200);
        }
    }

    protected function seatStateKey(int $eventId, string $instanceId, int $seatId): string
    {
        return "mv:evt:{$eventId}:inst:{$instanceId}:seat:{$seatId}";
    }

    protected function participantSeatKey(int $eventId, string $instanceId, string $participantUuid): string
    {
        return "mv:evt:{$eventId}:inst:{$instanceId}:holder:{$participantUuid}";
    }

    protected function occupiedIndexKey(int $eventId, string $instanceId): string
    {
        return "mv:evt:{$eventId}:inst:{$instanceId}:occupied_seats";
    }
}

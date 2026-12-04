<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseEvent;
use App\Models\MetaverseLivestream;
use App\Models\MetaverseTimelineItem;

/**
 * Động cơ Biên đạo Lịch trình & NPC Đám cưới 3D (Server-Authoritative):
 * - Đồng bộ trạng thái NPC (Phục vụ, MC, Cô dâu/Chú rể, Ban nhạc, Nhiếp ảnh) theo đồng hồ lịch trình 72h.
 * - Tự động nhường sân khấu & giảm nhạc nền khi Chủ thiệp Livestream hoặc Paid MC lên phát biểu.
 * - Zero-Waste CPU: chỉ tính toán trạng thái khi có người dùng truy vấn /sync, không chạy tiến trình nền nặng.
 */
class MetaverseChoreographyService
{
    /**
     * @param  array<string, mixed>  $liveState
     * @param  array<string, mixed>  $mcQueue
     * @param  array<string, mixed>|null  $announcement
     * @return array<string, mixed>
     */
    public function buildSnapshot(
        MetaverseEvent $event,
        ?MetaverseTimelineItem $activeTimeline,
        array $liveState,
        array $mcQueue,
        ?array $announcement = null
    ): array {
        $isLive = ($liveState['status'] ?? '') === MetaverseLivestream::STATUS_LIVE;
        $isPaidMcLive = ! empty($mcQueue['active_mc']);

        $activity = $activeTimeline?->activity_type ?? 'ceremony';
        $lighting = $activeTimeline?->lighting_preset ?? 'night';

        if (! empty($announcement['lighting_override']) && $announcement['lighting_override'] !== 'auto') {
            $lighting = (string) $announcement['lighting_override'];
        }

        if ($event->status === MetaverseEvent::STATUS_ENDING) {
            $phase = 'ending';
            $waiterMode = 'clearing';
            $coupleLocation = 'foyer_farewell';
        } else {
            $phase = match ($activity) {
                'preparation' => 'preparation',
                'guest_arrival' => 'guest_arrival',
                'ceremony' => 'ceremony',
                'banquet' => 'banquet',
                'entertainment' => 'gala',
                default => 'ceremony',
            };

            $waiterMode = match ($phase) {
                'preparation' => 'setting_tables',
                'guest_arrival' => 'welcoming',
                'banquet' => 'serving_dishes',
                'gala' => 'clearing_and_drinks',
                default => 'standby',
            };

            $coupleLocation = match ($phase) {
                'preparation' => 'backstage',
                'guest_arrival' => 'foyer_photobooth',
                'ceremony' => 'stage_altar',
                'banquet', 'gala' => 'banquet_toast',
                default => 'stage_altar',
            };
        }

        $bgmDuck = 1.0;
        if ($isLive) {
            $bgmDuck = (float) ($liveState['audio_duck_factor'] ?? 0.15);
        } elseif ($isPaidMcLive) {
            $bgmDuck = 0.25;
        } elseif ($event->status === MetaverseEvent::STATUS_ENDING) {
            $bgmDuck = 0.45;
        }

        return [
            'phase' => $phase,
            'lighting_preset' => $lighting,
            'bgm_duck_factor' => $bgmDuck,
            'npc_mc_suppressed' => $isLive || $isPaidMcLive,
            'waiter_mode' => $waiterMode,
            'couple_location' => $coupleLocation,
            'stage_spotlight' => $isLive ? 'livestream' : ($isPaidMcLive ? 'paid_mc' : $phase),
        ];
    }
}

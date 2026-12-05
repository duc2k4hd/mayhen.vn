<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseEvent;
use App\Models\MetaverseLivestream;
use App\Models\MetaverseTimelineItem;
use Carbon\Carbon;
use Database\Seeders\MetaverseVenueSeeder;

/**
 * Động cơ Biên đạo Lịch trình 72 Giờ & NPC Đám cưới 3D (100% Server-Authoritative):
 * - Đồng bộ tuyệt đối trạng thái Cô dâu, Chú rể, Song thân 2 họ, DJ, Phục vụ bàn và ánh sáng theo đồng hồ máy chủ
 *   để 100% tài khoản cùng vào 1 đám cưới nhìn thấy CHÍNH XÁC CÙNG MỘT HÀNH ĐỘNG & VỊ TRÍ tại cùng thời điểm.
 * - Phủ kín 100% 72 tiếng (40 chương từ 05:00 D-1 -> 05:00 D+2), tự động bổ sung nếu sự kiện cũ thiếu lịch Ngày D+1.
 * - Tự động nhường sân khấu & giảm nhạc nền khi Chủ thiệp Livestream hoặc Paid MC lên phát biểu.
 */
class MetaverseChoreographyService
{
    /**
     * @param  array<string, mixed>  $liveState
     * @param  array<string, mixed>  $mcQueue
     * @param  array<string, mixed>|null  $announcement
     * @param  array<int, int>  $seatedTables
     * @return array<string, mixed>
     */
    public function buildSnapshot(
        MetaverseEvent $event,
        ?MetaverseTimelineItem $activeTimeline,
        array $liveState,
        array $mcQueue,
        ?array $announcement = null,
        array $seatedTables = [],
        ?Carbon $now = null
    ): array {
        $clock = ($now ?? now())->copy();
        $isLive = ($liveState['status'] ?? '') === MetaverseLivestream::STATUS_LIVE;
        $isPaidMcLive = ! empty($mcQueue['active_mc']);

        $chapter = $this->resolveEffectiveChapter($event, $activeTimeline, $clock);
        $activity = (string) $chapter['activity_type'];
        $lighting = (string) $chapter['lighting_preset'];

        if (! empty($announcement['lighting_override']) && $announcement['lighting_override'] !== 'auto') {
            $lighting = (string) $announcement['lighting_override'];
        }

        if ($event->status === MetaverseEvent::STATUS_ENDING) {
            $stageMode = 'farewell';
            $phase = 'ending';
            $waiterMode = 'clearing';
            $coupleLocation = 'foyer_farewell';
            $coupleVisible = true;
            $parentsVisible = true;
            $djMode = false;
        } else {
            $profile = $this->mapActivityToStageProfile($activity);
            $stageMode = $profile['stage_mode'];
            $phase = $profile['phase'];
            $waiterMode = $profile['waiter_mode'];
            $coupleLocation = $profile['couple_location'];
            $coupleVisible = $profile['couple_visible'];
            $parentsVisible = $profile['parents_visible'];
            $djMode = $profile['dj_mode'];
        }

        $bgmDuck = 1.0;
        if ($isLive) {
            $bgmDuck = (float) ($liveState['audio_duck_factor'] ?? 0.15);
        } elseif ($isPaidMcLive) {
            $bgmDuck = 0.25;
        } elseif ($event->status === MetaverseEvent::STATUS_ENDING) {
            $bgmDuck = 0.45;
        }

        $serverNowMs = $now !== null
            ? (int) round(($clock->getTimestamp() * 1000) + ($clock->micro / 1000))
            : (int) round(microtime(true) * 1000);

        $opensAtMs = $event->opens_at ? (int) ($event->opens_at->getTimestamp() * 1000) : ($serverNowMs - 3600000);
        $closesAtMs = $event->closes_at ? (int) ($event->closes_at->getTimestamp() * 1000) : ($opensAtMs + 72 * 3600 * 1000);
        $worldSeed = abs((int) crc32((string) ($event->uuid ?: ('mv-'.$event->id))));

        $sortedSeated = array_values(array_unique(array_map('intval', $seatedTables)));
        sort($sortedSeated);

        return [
            'phase' => $phase,
            'stage_mode' => $stageMode,
            'activity_type' => $activity,
            'lighting_preset' => $lighting,
            'bgm_duck_factor' => $bgmDuck,
            'npc_mc_suppressed' => $isLive || $isPaidMcLive || $djMode || ! $coupleVisible,
            'waiter_mode' => $waiterMode,
            'couple_location' => $coupleLocation,
            'couple_visible' => $coupleVisible,
            'parents_visible' => $parentsVisible,
            'dj_mode' => $djMode,
            'stage_spotlight' => $isLive ? 'livestream' : ($isPaidMcLive ? 'paid_mc' : ($djMode ? 'dj_concert' : $phase)),
            'world_seed' => $worldSeed,
            'server_now_ms' => $serverNowMs,
            'opens_at_ms' => $opensAtMs,
            'closes_at_ms' => $closesAtMs,
            'seated_tables' => $sortedSeated,
            'active_chapter' => $chapter,
        ];
    }

    /**
     * Trả về chương trình đang diễn ra (ưu tiên lịch trình DB của sự kiện; nếu rơi vào khoảng trống
     * như sự kiện cũ tạo trước khi có lịch D+1 thì tự nội suy chuẩn từ kịch bản 72 giờ mặc định).
     *
     * @return array{id: ?int, title: string, activity_type: string, lighting_preset: string, day_offset: int, day_label: string, time_range: string, stage_mode: string}
     */
    public function resolveEffectiveChapter(
        MetaverseEvent $event,
        ?MetaverseTimelineItem $activeTimeline,
        ?Carbon $now = null
    ): array {
        $tz = $event->getVietnamTimezone();
        $clockLocal = ($now ?? now())->copy()->setTimezone($tz);

        if ($activeTimeline !== null) {
            $dayOffset = (int) ($activeTimeline->day_offset ?? 0);
            $startLocal = $activeTimeline->starts_at->copy()->setTimezone($tz);
            $endLocal = $activeTimeline->ends_at->copy()->setTimezone($tz);
            $startStr = $startLocal->format('H:i');
            $endStr = ($endLocal->format('H:i') === '00:00' && $endLocal->gt($startLocal)) ? '24:00' : $endLocal->format('H:i');
            $profile = $this->mapActivityToStageProfile((string) $activeTimeline->activity_type);

            return [
                'id' => (int) $activeTimeline->id,
                'title' => (string) $activeTimeline->title,
                'activity_type' => (string) $activeTimeline->activity_type,
                'lighting_preset' => (string) ($activeTimeline->lighting_preset ?: 'night'),
                'day_offset' => $dayOffset,
                'day_label' => $this->formatDayLabel($dayOffset),
                'date_label' => $startLocal->format('d/m/Y'),
                'time_range' => "{$startStr} – {$endStr}",
                'stage_mode' => $profile['stage_mode'],
            ];
        }

        // Fallback chuẩn 72 giờ theo đúng Ngày Cưới giờ Việt Nam (không bao giờ trả null giữa chừng 72 tiếng!)
        $weddingLocal = $event->getCanonicalWeddingDate();

        $schedule = MetaverseVenueSeeder::default72HourSchedule();
        foreach ($schedule as $tpl) {
            $dOff = (int) ($tpl['day_offset'] ?? 0);
            [$sh, $sm] = array_pad(explode(':', (string) ($tpl['start'] ?? '00:00')), 2, '00');
            [$eh, $em] = array_pad(explode(':', (string) ($tpl['end'] ?? '24:00')), 2, '00');
            $sAt = $weddingLocal->copy()->addDays($dOff)->setTime((int) $sh, (int) $sm, 0);
            $eAt = (int) $eh >= 24
                ? $weddingLocal->copy()->addDays($dOff + 1)->setTime(0, 0, 0)
                : $weddingLocal->copy()->addDays($dOff)->setTime((int) $eh, (int) $em, 0);

            if ($clockLocal->gte($sAt) && $clockLocal->lt($eAt)) {
                $profile = $this->mapActivityToStageProfile((string) $tpl['type']);

                return [
                    'id' => null,
                    'title' => (string) $tpl['title'],
                    'activity_type' => (string) $tpl['type'],
                    'lighting_preset' => (string) ($tpl['lighting'] ?? 'night'),
                    'day_offset' => $dOff,
                    'day_label' => $this->formatDayLabel($dOff),
                    'date_label' => $sAt->format('d/m/Y'),
                    'time_range' => "{$tpl['start']} – {$tpl['end']}",
                    'stage_mode' => $profile['stage_mode'],
                ];
            }
        }

        // Nếu đang ở chế độ Host Preview trước ngày mở cửa -> hiển thị kịch bản theo đúng giờ trong ngày D0
        $timeMin = ($clockLocal->hour * 60) + $clockLocal->minute;
        foreach ($schedule as $tpl) {
            if ((int) ($tpl['day_offset'] ?? 0) !== 0) {
                continue;
            }
            [$sh, $sm] = array_pad(explode(':', (string) ($tpl['start'] ?? '00:00')), 2, '00');
            [$eh, $em] = array_pad(explode(':', (string) ($tpl['end'] ?? '24:00')), 2, '00');
            $sMin = ((int) $sh * 60) + (int) $sm;
            $eMin = ((int) $eh >= 24 ? 24 * 60 : (((int) $eh * 60) + (int) $em));
            if ($timeMin >= $sMin && $timeMin < $eMin) {
                $profile = $this->mapActivityToStageProfile((string) $tpl['type']);

                return [
                    'id' => null,
                    'title' => (string) $tpl['title'],
                    'activity_type' => (string) $tpl['type'],
                    'lighting_preset' => (string) ($tpl['lighting'] ?? 'night'),
                    'day_offset' => 0,
                    'day_label' => 'Ngày Cưới Chính Thức (Xem Trước)',
                    'date_label' => $weddingLocal->format('d/m/Y'),
                    'time_range' => "{$tpl['start']} – {$tpl['end']}",
                    'stage_mode' => $profile['stage_mode'],
                ];
            }
        }

        return [
            'id' => null,
            'title' => 'Nghi thức Hôn Lễ Hoàng Gia & Chúc Phúc Đôi Uyên Ương',
            'activity_type' => 'ceremony_vows',
            'lighting_preset' => 'night',
            'day_offset' => 0,
            'day_label' => 'Ngày Cưới Chính Thức',
            'date_label' => $weddingLocal->format('d/m/Y'),
            'time_range' => '11:30 – 12:00',
            'stage_mode' => 'ceremony',
        ];
    }

    /**
     * Xuất toàn bộ bảng lịch trình 72 giờ (giờ Việt Nam Asia/Ho_Chi_Minh) thống nhất 100% giữa
     * Bảng Điều Hành (Control Center) và Ngăn Lịch Trình 3D của khách mời.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildFullProgramPayload(MetaverseEvent $event, ?Carbon $now = null): array
    {
        $tz = $event->getVietnamTimezone();
        $clockLocal = ($now ?? now())->copy()->setTimezone($tz);
        $weddingLocal = $event->getCanonicalWeddingDate();

        $dbItems = $event->relationLoaded('timelineItems')
            ? $event->timelineItems
            : $event->timelineItems()->get();

        // Ưu tiên tuyệt đối dữ liệu timelineItems đã đồng bộ trong DB (Single Source of Truth với Control Center!)
        if ($dbItems->isNotEmpty()) {
            $activeWinnerId = null;
            $bestPriority = -1;
            foreach ($dbItems as $ti) {
                $sAt = $ti->starts_at->copy()->setTimezone($tz);
                $eAt = $ti->ends_at->copy()->setTimezone($tz);
                if ($clockLocal->gte($sAt) && $clockLocal->lt($eAt) && (int) $ti->priority > $bestPriority) {
                    $bestPriority = (int) $ti->priority;
                    $activeWinnerId = (int) $ti->id;
                }
            }

            $rows = [];
            foreach ($dbItems->values() as $idx => $ti) {
                $sAt = $ti->starts_at->copy()->setTimezone($tz);
                $eAt = $ti->ends_at->copy()->setTimezone($tz);
                $dOff = (int) ($ti->day_offset ?? 0);
                $startStr = $sAt->format('H:i');
                $endStr = ($eAt->format('H:i') === '00:00' && $eAt->gt($sAt)) ? '24:00' : $eAt->format('H:i');
                $profile = $this->mapActivityToStageProfile((string) $ti->activity_type);

                $rows[] = [
                    'id' => (int) $ti->id,
                    'idx' => $idx + 1,
                    'day_offset' => $dOff,
                    'day_label' => $this->formatDayLabel($dOff),
                    'date_label' => $sAt->format('d/m/Y'),
                    'start' => $startStr,
                    'end' => $endStr,
                    'time_range' => "{$startStr} – {$endStr}",
                    'title' => (string) $ti->title,
                    'activity_type' => (string) $ti->activity_type,
                    'stage_mode' => $profile['stage_mode'],
                    'dj_mode' => $profile['dj_mode'],
                    'is_active' => $activeWinnerId !== null && (int) $ti->id === $activeWinnerId,
                    'is_past' => $clockLocal->gte($eAt),
                ];
            }

            return $rows;
        }

        $active = $this->resolveEffectiveChapter($event, null, $now);
        $rows = [];

        foreach (MetaverseVenueSeeder::default72HourSchedule() as $idx => $tpl) {
            $dOff = (int) ($tpl['day_offset'] ?? 0);
            [$sh, $sm] = array_pad(explode(':', (string) ($tpl['start'] ?? '00:00')), 2, '00');
            [$eh, $em] = array_pad(explode(':', (string) ($tpl['end'] ?? '24:00')), 2, '00');
            $sAt = $weddingLocal->copy()->addDays($dOff)->setTime((int) $sh, (int) $sm, 0);
            $eAt = (int) $eh >= 24
                ? $weddingLocal->copy()->addDays($dOff + 1)->setTime(0, 0, 0)
                : $weddingLocal->copy()->addDays($dOff)->setTime((int) $eh, (int) $em, 0);

            $profile = $this->mapActivityToStageProfile((string) $tpl['type']);
            $isActive = $clockLocal->gte($sAt) && $clockLocal->lt($eAt);
            if (! $isActive && $event->status === MetaverseEvent::STATUS_SCHEDULED) {
                $isActive = $dOff === 0 && $active['activity_type'] === $tpl['type'] && $active['time_range'] === "{$tpl['start']} – {$tpl['end']}";
            }

            $rows[] = [
                'id' => null,
                'idx' => $idx + 1,
                'day_offset' => $dOff,
                'day_label' => $this->formatDayLabel($dOff),
                'date_label' => $sAt->format('d/m/Y'),
                'start' => (string) $tpl['start'],
                'end' => (string) $tpl['end'],
                'time_range' => "{$tpl['start']} – {$tpl['end']}",
                'title' => (string) $tpl['title'],
                'activity_type' => (string) $tpl['type'],
                'stage_mode' => $profile['stage_mode'],
                'dj_mode' => $profile['dj_mode'],
                'is_active' => $isActive,
                'is_past' => $clockLocal->gte($eAt),
            ];
        }

        return $rows;
    }

    /**
     * @return array{stage_mode: string, phase: string, waiter_mode: string, couple_location: string, couple_visible: bool, parents_visible: bool, dj_mode: bool}
     */
    protected function mapActivityToStageProfile(string $activity): array
    {
        return match ($activity) {
            'open_doors', 'dawn_prep', 'night_cleanup_d1', 'midday_cleanup', 'night_cleanup_d0', 'morning_cleanup_d1', 'final_cleanup' => [
                'stage_mode' => 'cleanup',
                'phase' => 'preparation',
                'waiter_mode' => 'cleaning',
                'couple_location' => 'backstage',
                'couple_visible' => false,
                'parents_visible' => false,
                'dj_mode' => false,
            ],
            'staff_prep', 'table_setup', 'preparation' => [
                'stage_mode' => 'setup',
                'phase' => 'preparation',
                'waiter_mode' => 'setting_tables',
                'couple_location' => 'backstage',
                'couple_visible' => false,
                'parents_visible' => false,
                'dj_mode' => false,
            ],
            'night_watch' => [
                'stage_mode' => 'night_quiet',
                'phase' => 'preparation',
                'waiter_mode' => 'standby',
                'couple_location' => 'backstage',
                'couple_visible' => false,
                'parents_visible' => false,
                'dj_mode' => false,
            ],
            'lunch_prep', 'breakfast_family', 'pre_wedding_welcome', 'guest_welcome', 'photo_session', 'sunset_welcome', 'morning_tea_d1', 'guest_arrival' => [
                'stage_mode' => 'foyer_welcome',
                'phase' => 'guest_arrival',
                'waiter_mode' => 'welcoming',
                'couple_location' => 'foyer_photobooth',
                'couple_visible' => true,
                'parents_visible' => true,
                'dj_mode' => false,
            ],
            'bride_procession', 'couple_entrance' => [
                'stage_mode' => 'procession',
                'phase' => 'ceremony',
                'waiter_mode' => 'standby',
                'couple_location' => 'aisle_procession',
                'couple_visible' => true,
                'parents_visible' => true,
                'dj_mode' => false,
            ],
            'stage_check', 'ancestral_blessing', 'ceremony_start', 'ceremony_vows', 'family_reunion_d1', 'ceremony' => [
                'stage_mode' => 'ceremony',
                'phase' => 'ceremony',
                'waiter_mode' => 'standby',
                'couple_location' => 'stage_altar',
                'couple_visible' => true,
                'parents_visible' => true,
                'dj_mode' => false,
            ],
            'champagne_cake', 'bouquet_photos' => [
                'stage_mode' => 'cake_champagne',
                'phase' => 'ceremony',
                'waiter_mode' => 'serving_drinks',
                'couple_location' => 'stage_cake',
                'couple_visible' => true,
                'parents_visible' => true,
                'dj_mode' => false,
            ],
            'food_service', 'food_service_lunch', 'rehearsal_dinner', 'mc_speech', 'banquet_lunch_toast', 'wishes_exchange', 'gala_dinner', 'family_lunch_d1', 'farewell_dinner_d1', 'banquet' => [
                'stage_mode' => 'banquet_toast',
                'phase' => 'banquet',
                'waiter_mode' => 'serving_dishes',
                'couple_location' => 'banquet_toast',
                'couple_visible' => true,
                'parents_visible' => true,
                'dj_mode' => false,
            ],
            'acoustic_evening', 'first_dance_show', 'sunset_cocktail_d1', 'afternoon_gallery_d1', 'entertainment' => [
                'stage_mode' => 'first_dance',
                'phase' => 'gala',
                'waiter_mode' => 'serving_drinks',
                'couple_location' => 'stage_altar',
                'couple_visible' => true,
                'parents_visible' => true,
                'dj_mode' => false,
            ],
            'dj_party_night', 'afterparty_dj_d1', 'dj_dance' => [
                'stage_mode' => 'dj_party',
                'phase' => 'gala',
                'waiter_mode' => 'serving_drinks',
                'couple_location' => 'stage_dj',
                'couple_visible' => true,
                'parents_visible' => true,
                'dj_mode' => true,
            ],
            'late_night_snack', 'wind_down', 'closing_farewell' => [
                'stage_mode' => 'farewell',
                'phase' => 'ending',
                'waiter_mode' => 'clearing',
                'couple_location' => 'foyer_farewell',
                'couple_visible' => true,
                'parents_visible' => true,
                'dj_mode' => false,
            ],
            default => [
                'stage_mode' => 'ceremony',
                'phase' => 'ceremony',
                'waiter_mode' => 'standby',
                'couple_location' => 'stage_altar',
                'couple_visible' => true,
                'parents_visible' => true,
                'dj_mode' => false,
            ],
        };
    }

    protected function formatDayLabel(int $dayOffset): string
    {
        return match ($dayOffset) {
            -1 => 'Ngày 1 (Trước lễ cưới)',
            0 => 'Ngày 2 (Ngày cưới chính thức)',
            1 => 'Ngày 3 (Lễ Lại Mặt & Hậu tiệc)',
            default => 'Sáng ngày đóng cửa (Kết thúc 72h)',
        };
    }
}

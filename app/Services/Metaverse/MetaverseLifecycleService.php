<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseEvent;
use App\Models\MetaverseTimelineItem;
use Carbon\Carbon;

class MetaverseLifecycleService
{
    public function __construct(
        protected MetaverseAuditService $audit,
        protected MetaverseCacheResolver $cache
    ) {}

    /**
     * Tính cửa sổ hoạt động chuẩn 72 giờ theo giờ Việt Nam (mặc định 05:00 ngày D-1 -> 05:00 ngày D+2).
     *
     * @return array{timezone: string, opens_at: Carbon, ending_starts_at: Carbon, closes_at: Carbon}
     */
    public function computeEventWindow(Carbon|string $weddingDate, ?string $timezone = null): array
    {
        $tz = $timezone ?: (string) config('metaverse.timezone', 'Asia/Ho_Chi_Minh');
        $dayOffset = (int) config('metaverse.open_day_offset', -1);
        $openTime = (string) config('metaverse.open_time', '05:00');
        $durationHours = max(1, (int) config('metaverse.duration_hours', 72));
        $endingMinutes = max(5, (int) config('metaverse.ending_window_minutes', 60));

        if ($weddingDate instanceof Carbon) {
            $dateString = $weddingDate->format('Y-m-d');
        } else {
            $raw = trim($weddingDate);
            $dateString = preg_match('/^(\d{4}-\d{2}-\d{2})/', $raw, $m)
                ? $m[1]
                : Carbon::parse($raw, $tz)->setTimezone($tz)->format('Y-m-d');
        }

        [$hour, $minute] = array_pad(explode(':', $openTime), 2, '00');

        $opensLocal = Carbon::createFromFormat('Y-m-d', $dateString, $tz)
            ->addDays($dayOffset)
            ->setTime((int) $hour, (int) $minute, 0);

        $closesLocal = $opensLocal->copy()->addHours($durationHours);
        $endingLocal = $closesLocal->copy()->subMinutes($endingMinutes);
        $appTz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');

        return [
            'timezone' => $tz,
            'wedding_date' => $dateString,
            'opens_at' => $opensLocal->copy()->setTimezone($appTz),
            'ending_starts_at' => $endingLocal->copy()->setTimezone($appTz),
            'closes_at' => $closesLocal->copy()->setTimezone($appTz),
        ];
    }

    /**
     * Xác định trạng thái sự kiện tức thời dựa hoàn toàn vào đồng hồ server.
     * - Tạo sớm (< opens_at): SCHEDULED.
     * - Tạo muộn (trong khung 72h): ACTIVE (hoặc ENDING) ngay lập tức, KHÔNG cộng thêm 72h.
     * - Đã quá closes_at: EXPIRED.
     */
    public function evaluateStatusForTime(
        Carbon $opensAt,
        Carbon $endingStartsAt,
        Carbon $closesAt,
        ?Carbon $now = null
    ): string {
        $clock = ($now ?? now())->copy();

        if ($clock->lt($opensAt)) {
            return MetaverseEvent::STATUS_SCHEDULED;
        }

        if ($clock->lt($endingStartsAt)) {
            return MetaverseEvent::STATUS_ACTIVE;
        }

        if ($clock->lt($closesAt)) {
            return MetaverseEvent::STATUS_ENDING;
        }

        return MetaverseEvent::STATUS_EXPIRED;
    }

    /**
     * Đồng bộ trạng thái sự kiện & trạng thái từng mục lịch trình theo giờ server hiện tại.
     * Phục hồi tất định khi server restart hoặc tạo muộn (không phát lại hoạt động đã qua).
     *
     * @return array{previous_status: string, current_status: string, active_item: ?MetaverseTimelineItem}
     */
    public function syncEventState(MetaverseEvent $event, ?Carbon $now = null): array
    {
        $clock = ($now ?? now())->copy();
        $previous = $event->status;

        if (! in_array($previous, [MetaverseEvent::STATUS_CANCELLED, MetaverseEvent::STATUS_ARCHIVED, MetaverseEvent::STATUS_DRAFT], true)) {
            $next = $this->evaluateStatusForTime($event->opens_at, $event->ending_starts_at, $event->closes_at, $clock);

            if ($next !== $previous) {
                $updates = ['status' => $next];
                if ($next === MetaverseEvent::STATUS_ACTIVE && $event->activated_at === null) {
                    $updates['activated_at'] = $clock;
                }
                $event->forceFill($updates)->save();

                $this->audit->record(
                    $event,
                    'lifecycle.transition',
                    "Chuyển trạng thái sự kiện từ {$previous} sang {$next} theo đồng hồ máy chủ.",
                    'system',
                    null,
                    'MetaverseEvent',
                    (string) $event->id,
                    ['from' => $previous, 'to' => $next, 'server_time_utc' => $clock->copy()->utc()->toIso8601String()]
                );
            }
        }

        $activeItem = $this->syncTimelineItems($event, $clock);

        return [
            'previous_status' => $previous,
            'current_status' => $event->status,
            'active_item' => $activeItem,
        ];
    }

    /**
     * Phiên bản siêu nhẹ (0 truy vấn SQL trong trạng thái ổn định) dành cho đường nóng /sync của hàng nghìn khách:
     * - Kiểm tra chuyển pha sự kiện tức thì trong RAM; chỉ ghi DB đúng khoảnh khắc sự kiện đổi trạng thái.
     * - Đọc danh sách lịch trình 40 chương từ Cache và chọn chương đang diễn ra ngay trong RAM theo mốc giờ thực.
     * - Chỉ cập nhật cột `execution_state` trong DB tối đa 1 lần mỗi 30 giây / sự kiện (thay vì 1.500 lần/giây).
     *
     * @return array{previous_status: string, current_status: string, active_item: ?MetaverseTimelineItem}
     */
    public function syncEventStateHotPath(MetaverseEvent $event, ?Carbon $now = null): array
    {
        $clock = ($now ?? now())->copy();
        $previous = $event->status;

        if (! in_array($previous, [MetaverseEvent::STATUS_CANCELLED, MetaverseEvent::STATUS_ARCHIVED, MetaverseEvent::STATUS_DRAFT], true)) {
            $next = $this->evaluateStatusForTime($event->opens_at, $event->ending_starts_at, $event->closes_at, $clock);
            if ($next !== $previous) {
                return $this->syncEventState($event, $clock);
            }
        }

        $store = $this->cache->store();
        $rowsKey = "mv:evt:{$event->id}:timeline_rows";
        $cachedRows = $store->get($rowsKey);

        if (! is_array($cachedRows)) {
            // Làm mới DB state một lần và lưu toàn bộ 40 chương vào Cache (TTL 60s)
            $active = $this->syncTimelineItems($event, $clock);
            $freshRows = $event->timelineItems()->get()->map(static fn (MetaverseTimelineItem $ti): array => $ti->getAttributes())->all();
            $store->put($rowsKey, $freshRows, 60);
            $store->put("mv:evt:{$event->id}:tl_db_sync", 1, 30);

            return [
                'previous_status' => $previous,
                'current_status' => $event->status,
                'active_item' => $active,
            ];
        }

        // Chọn chương đang diễn ra hoàn toàn trong RAM (0 SQL queries!)
        $clockTs = $clock->getTimestamp();
        $winnerAttrs = null;
        $winnerPriority = PHP_INT_MIN;
        foreach ($cachedRows as $attrs) {
            if (! is_array($attrs) || empty($attrs['starts_at']) || empty($attrs['ends_at'])) {
                continue;
            }
            $sTs = strtotime((string) $attrs['starts_at']);
            $eTs = strtotime((string) $attrs['ends_at']);
            if ($sTs !== false && $eTs !== false && $sTs <= $clockTs && $eTs > $clockTs) {
                $prio = (int) ($attrs['priority'] ?? 0);
                if ($winnerAttrs === null || $prio > $winnerPriority) {
                    $winnerAttrs = $attrs;
                    $winnerPriority = $prio;
                }
            }
        }

        $activeItem = null;
        if ($winnerAttrs !== null) {
            $activeItem = new MetaverseTimelineItem;
            $activeItem->setRawAttributes($winnerAttrs, true);
            $activeItem->exists = true;
        }

        return [
            'previous_status' => $previous,
            'current_status' => $event->status,
            'active_item' => $activeItem,
        ];
    }

    /**
     * Đánh giá lịch trình tất định tại mốc $clock:
     * - Mục đã qua (ends_at <= now): đánh dấu completed/skipped (không phát lại).
     * - Mục đang chứa now: chọn priority cao nhất làm running.
     * - Mục tương lai: pending.
     */
    public function syncTimelineItems(MetaverseEvent $event, ?Carbon $now = null): ?MetaverseTimelineItem
    {
        $clock = ($now ?? now())->copy();
        $items = $event->timelineItems()->get();
        if ($items->isEmpty()) {
            return null;
        }

        $activeWinner = null;
        foreach ($items as $item) {
            if ($item->starts_at->lte($clock) && $item->ends_at->gt($clock)) {
                if ($activeWinner === null || $item->priority > $activeWinner->priority) {
                    $activeWinner = $item;
                }
            }
        }

        foreach ($items as $item) {
            $desiredState = MetaverseTimelineItem::STATE_PENDING;

            if ($item->ends_at->lte($clock)) {
                $desiredState = $item->last_executed_at !== null
                    ? MetaverseTimelineItem::STATE_COMPLETED
                    : MetaverseTimelineItem::STATE_SKIPPED;
            } elseif ($activeWinner !== null && (int) $item->id === (int) $activeWinner->id && $event->isGuestEnterable()) {
                $desiredState = MetaverseTimelineItem::STATE_RUNNING;
            }

            if ($item->execution_state !== $desiredState) {
                $patch = ['execution_state' => $desiredState];
                if ($desiredState === MetaverseTimelineItem::STATE_RUNNING && $item->last_executed_at === null) {
                    $patch['last_executed_at'] = $clock;
                }
                $item->forceFill($patch)->save();
            }
        }

        return $activeWinner;
    }

    /**
     * Quét đồng bộ toàn bộ sự kiện đang mở/chờ (chạy từ cron hosting mỗi phút).
     */
    public function syncAllOpenEvents(): int
    {
        $events = MetaverseEvent::whereIn('status', [
            MetaverseEvent::STATUS_SCHEDULED,
            MetaverseEvent::STATUS_ACTIVE,
            MetaverseEvent::STATUS_ENDING,
        ])->get();

        foreach ($events as $event) {
            $this->syncEventState($event);
        }

        return $events->count();
    }
}

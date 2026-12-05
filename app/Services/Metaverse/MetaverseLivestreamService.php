<?php

namespace App\Services\Metaverse;

use App\Models\MetaverseEvent;
use App\Models\MetaverseLivestream;
use App\Models\MetaverseMcBooking;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Điều phối Livestream trực tiếp từ điện thoại Chủ thiệp lên 2 màn hình LED 16:9 trong không gian 3D:
 * - Chế độ 1 (100% Shared Hosting / Redis): Camera điện thoại chủ thiệp đẩy khung hình WebP/JPEG nén lên bộ đệm cache (<= 220 KB/frame),
 *   toàn bộ khách 3D chiếu mượt trực tiếp lên Mat_LED_Screen mà không cần cài server RTMP/Media riêng.
 * - Chế độ 2 (Scale lớn): Hỗ trợ gắn nguồn HLS/MP4/LiveKit ngoài nếu chủ thiệp hoặc hạ tầng cấu hình.
 * - Tự động tạm dừng Paid MC / giảm nhạc nền (-16 dB) khi phát trực tiếp và khôi phục êm ái khi kết thúc.
 */
class MetaverseLivestreamService
{
    public const MAX_FRAME_BYTES = 225280; // 220 KB max per uploaded mobile frame

    public const MAX_AUDIO_BYTES = 204800; // 200 KB max per ~1.5s live mic audio chunk

    public function __construct(
        protected MetaverseCacheResolver $cache,
        protected MetaverseAuditService $audit
    ) {}

    /**
     * Bắt đầu phiên Livestream trực tiếp (tự động tạm dừng MC trả phí đang phát nếu có).
     *
     * @param  array{mode?: string, title?: ?string, stream_url?: ?string}  $options
     */
    public function startLivestream(MetaverseEvent $event, User $host, array $options = []): MetaverseLivestream
    {
        $mode = in_array($options['mode'] ?? '', [
            MetaverseLivestream::MODE_MOBILE_CAMERA,
            MetaverseLivestream::MODE_EXTERNAL_URL,
            MetaverseLivestream::MODE_LIVEKIT,
        ], true) ? (string) $options['mode'] : MetaverseLivestream::MODE_MOBILE_CAMERA;

        $title = trim(strip_tags((string) ($options['title'] ?? 'Phát Trực Tiếp Lễ Cưới Từ Sân Khấu Thật')));
        if ($title === '') {
            $title = 'Phát Trực Tiếp Lễ Cưới Từ Sân Khấu Thật';
        }

        $streamUrl = $mode === MetaverseLivestream::MODE_EXTERNAL_URL
            ? trim((string) ($options['stream_url'] ?? ''))
            : null;

        $stream = DB::transaction(function () use ($event, $host, $mode, $title, $streamUrl): MetaverseLivestream {
            // Đóng mọi phiên live cũ còn sót
            MetaverseLivestream::where('metaverse_event_id', $event->id)
                ->where('status', MetaverseLivestream::STATUS_LIVE)
                ->update([
                    'status' => MetaverseLivestream::STATUS_ENDED,
                    'ended_at' => now(),
                ]);

            // Tạm dừng lượt Paid MC đang phát nếu có (không làm mất quyền lợi khách, giữ nguyên remaining_seconds)
            $pausedMcId = null;
            $activeMc = MetaverseMcBooking::where('metaverse_event_id', $event->id)
                ->where('queue_status', MetaverseMcBooking::QUEUE_LIVE)
                ->lockForUpdate()
                ->first();

            if ($activeMc) {
                $elapsed = $activeMc->started_at ? max(0, (int) now()->diffInSeconds($activeMc->started_at, true)) : 0;
                $remaining = max(15, (int) $activeMc->remaining_seconds - $elapsed);
                $activeMc->update([
                    'queue_status' => MetaverseMcBooking::QUEUE_QUEUED,
                    'remaining_seconds' => $remaining,
                    'started_at' => null,
                ]);
                $pausedMcId = $activeMc->id;
            }

            return MetaverseLivestream::create([
                'metaverse_event_id' => $event->id,
                'host_user_id' => $host->id,
                'status' => MetaverseLivestream::STATUS_LIVE,
                'mode' => $mode,
                'title' => $title,
                'stream_url' => $streamUrl ?: null,
                'paused_mc_booking_id' => $pausedMcId,
                'started_at' => now(),
            ]);
        });

        $payload = [
            'id' => $stream->id,
            'status' => MetaverseLivestream::STATUS_LIVE,
            'mode' => $stream->mode,
            'title' => $stream->title,
            'stream_url' => $stream->stream_url,
            'frame_seq' => 0,
            'audio_seq' => 0,
            'audio_duck_factor' => 0.15,
            'started_at_utc' => $stream->started_at?->utc()->toIso8601String(),
            'updated_at_ms' => (int) round(microtime(true) * 1000),
        ];

        $this->cache->store()->put($this->stateKey($event->id), $payload, 7200);

        $this->audit->record(
            $event,
            'livestream.started',
            "Chủ thiệp bắt đầu phát Livestream ({$stream->mode}): {$stream->title}",
            'host',
            $host->id,
            'MetaverseLivestream',
            (string) $stream->id,
            ['mode' => $stream->mode, 'paused_mc_booking_id' => $stream->paused_mc_booking_id]
        );

        return $stream;
    }

    /**
     * Tiếp nhận khung hình trực tiếp từ camera điện thoại Chủ thiệp và đẩy vào bộ đệm nhanh cho 2 màn LED 3D.
     *
     * @return array{ok: bool, frame_seq?: int, bytes?: int, message?: string}
     */
    public function pushMobileCameraFrame(MetaverseEvent $event, User $host, string $dataUri): array
    {
        $state = $this->getLiveState($event);
        if (($state['status'] ?? MetaverseLivestream::STATUS_IDLE) !== MetaverseLivestream::STATUS_LIVE) {
            return ['ok' => false, 'message' => 'Phiên Livestream chưa được bật.'];
        }

        if (! preg_match('/\Adata:(image\/(?:jpeg|webp));base64,([A-Za-z0-9+\/=]+)\z/', trim($dataUri), $m)) {
            return ['ok' => false, 'message' => 'Định dạng khung hình không hợp lệ (chỉ chấp nhận JPEG/WebP).'];
        }

        $mime = $m[1];
        $binary = base64_decode($m[2], true);
        if ($binary === false || strlen($binary) < 64 || strlen($binary) > self::MAX_FRAME_BYTES) {
            return ['ok' => false, 'message' => 'Kích thước khung hình vượt quá giới hạn 220 KB.'];
        }

        $nextSeq = ((int) ($state['frame_seq'] ?? 0)) + 1;
        $nowMs = (int) round(microtime(true) * 1000);

        $store = $this->cache->store();
        $store->put($this->frameKey($event->id), [
            'seq' => $nextSeq,
            'mime' => $mime,
            'b64' => $m[2],
            'ts_ms' => $nowMs,
        ], 15);

        $state['frame_seq'] = $nextSeq;
        $state['updated_at_ms'] = $nowMs;
        $store->put($this->stateKey($event->id), $state, 7200);

        return [
            'ok' => true,
            'frame_seq' => $nextSeq,
            'bytes' => strlen($binary),
        ];
    }

    /**
     * Lấy khung hình trực tiếp mới nhất cho endpoint ảnh LED 3D.
     *
     * @return array{seq: int, mime: string, binary: string, ts_ms: int}|null
     */
    public function getLatestFrame(MetaverseEvent $event): ?array
    {
        $raw = $this->cache->store()->get($this->frameKey($event->id));
        if (! is_array($raw) || empty($raw['b64']) || empty($raw['mime'])) {
            return null;
        }

        $bin = base64_decode((string) $raw['b64'], true);
        if ($bin === false) {
            return null;
        }

        return [
            'seq' => (int) ($raw['seq'] ?? 0),
            'mime' => (string) $raw['mime'],
            'binary' => $bin,
            'ts_ms' => (int) ($raw['ts_ms'] ?? 0),
        ];
    }

    /**
     * Tiếp nhận đoạn âm thanh trực tiếp (~1.5s Opus/AAC) từ micro điện thoại/máy tính Chủ thiệp để phát ngay trong thế giới 3D.
     *
     * @return array{ok: bool, audio_seq?: int, bytes?: int, message?: string}
     */
    public function pushMobileAudioChunk(MetaverseEvent $event, User $host, string $dataUri): array
    {
        $state = $this->getLiveState($event);
        if (($state['status'] ?? MetaverseLivestream::STATUS_IDLE) !== MetaverseLivestream::STATUS_LIVE) {
            return ['ok' => false, 'message' => 'Phiên Livestream chưa được bật.'];
        }

        if (! preg_match('/\Adata:(audio\/(?:webm|ogg|mp4|mpeg|aac)(?:;\s*codecs=[A-Za-z0-9.,_-]+)?);base64,([A-Za-z0-9+\/=]+)\z/', trim($dataUri), $m)) {
            return ['ok' => false, 'message' => 'Định dạng âm thanh Livestream không hợp lệ (chỉ hỗ trợ WebM/Opus/MP4/OGG/AAC).'];
        }

        $mime = preg_replace('/\s+/', '', $m[1]) ?: 'audio/webm';
        $binary = base64_decode($m[2], true);
        if ($binary === false || strlen($binary) < 64 || strlen($binary) > self::MAX_AUDIO_BYTES) {
            return ['ok' => false, 'message' => 'Kích thước đoạn âm thanh vượt quá giới hạn 200 KB.'];
        }

        $nextSeq = ((int) ($state['audio_seq'] ?? 0)) + 1;
        $nowMs = (int) round(microtime(true) * 1000);
        $entry = [
            'seq' => $nextSeq,
            'mime' => $mime,
            'b64' => $m[2],
            'ts_ms' => $nowMs,
        ];

        $store = $this->cache->store();
        $store->put($this->audioKey($event->id), $entry, 18);
        $store->put($this->audioSeqKey($event->id, $nextSeq), $entry, 18);

        $state['audio_seq'] = $nextSeq;
        $state['updated_at_ms'] = $nowMs;
        $store->put($this->stateKey($event->id), $state, 7200);

        return [
            'ok' => true,
            'audio_seq' => $nextSeq,
            'bytes' => strlen($binary),
        ];
    }

    /**
     * Lấy đoạn âm thanh Livestream mới nhất (hoặc đúng thứ tự seq yêu cầu) cho khách trong cung điện 3D.
     *
     * @return array{seq: int, mime: string, binary: string, ts_ms: int}|null
     */
    public function getLatestAudioChunk(MetaverseEvent $event, ?int $seq = null): ?array
    {
        $store = $this->cache->store();
        $raw = ($seq !== null && $seq > 0)
            ? ($store->get($this->audioSeqKey($event->id, $seq)) ?? $store->get($this->audioKey($event->id)))
            : $store->get($this->audioKey($event->id));

        if (! is_array($raw) || empty($raw['b64']) || empty($raw['mime'])) {
            return null;
        }

        $bin = base64_decode((string) $raw['b64'], true);
        if ($bin === false) {
            return null;
        }

        return [
            'seq' => (int) ($raw['seq'] ?? 0),
            'mime' => (string) $raw['mime'],
            'binary' => $bin,
            'ts_ms' => (int) ($raw['ts_ms'] ?? 0),
        ];
    }

    /**
     * Kết thúc Livestream, khôi phục âm lượng nhạc nền & bàn giao sân khấu lại cho lịch trình / hàng đợi MC.
     */
    public function stopLivestream(MetaverseEvent $event, User $host): ?MetaverseLivestream
    {
        $stream = MetaverseLivestream::where('metaverse_event_id', $event->id)
            ->where('status', MetaverseLivestream::STATUS_LIVE)
            ->latest('id')
            ->first();

        if ($stream) {
            $stream->update([
                'status' => MetaverseLivestream::STATUS_ENDED,
                'ended_at' => now(),
            ]);
        }

        $store = $this->cache->store();
        $store->forget($this->frameKey($event->id));
        $store->forget($this->audioKey($event->id));
        $store->put($this->stateKey($event->id), [
            'id' => $stream?->id,
            'status' => MetaverseLivestream::STATUS_ENDED,
            'mode' => $stream?->mode ?? MetaverseLivestream::MODE_MOBILE_CAMERA,
            'title' => $stream?->title,
            'stream_url' => null,
            'frame_seq' => 0,
            'audio_seq' => 0,
            'audio_duck_factor' => 1.0,
            'ended_at_utc' => now()->utc()->toIso8601String(),
            'updated_at_ms' => (int) round(microtime(true) * 1000),
        ], 600);

        $this->audit->record(
            $event,
            'livestream.ended',
            'Chủ thiệp đã kết thúc phiên Livestream trực tiếp và khôi phục lịch trình sân khấu 3D.',
            'host',
            $host->id,
            'MetaverseLivestream',
            $stream ? (string) $stream->id : null
        );

        return $stream;
    }

    /**
     * Trạng thái Livestream đọc 100% từ Cache (Zero SQL trên đường nóng /sync).
     *
     * @return array<string, mixed>
     */
    public function getLiveState(MetaverseEvent $event): array
    {
        $cached = $this->cache->store()->get($this->stateKey($event->id));
        if (is_array($cached)) {
            return $cached;
        }

        return [
            'id' => null,
            'status' => MetaverseLivestream::STATUS_IDLE,
            'mode' => MetaverseLivestream::MODE_MOBILE_CAMERA,
            'title' => null,
            'stream_url' => null,
            'frame_seq' => 0,
            'audio_seq' => 0,
            'audio_duck_factor' => 1.0,
            'updated_at_ms' => 0,
        ];
    }

    protected function stateKey(int $eventId): string
    {
        return "mv:evt:{$eventId}:livestream";
    }

    protected function frameKey(int $eventId): string
    {
        return "mv:evt:{$eventId}:live_frame";
    }

    protected function audioKey(int $eventId): string
    {
        return "mv:evt:{$eventId}:live_audio";
    }

    protected function audioSeqKey(int $eventId, int $seq): string
    {
        return "mv:evt:{$eventId}:live_audio:{$seq}";
    }
}

<?php

namespace App\Services;

use App\Jobs\DispatchSlideshowVideoRenderJob;
use App\Models\Invitation;
use App\Models\SlideshowVideoRender;
use App\Models\User;
use App\Models\WeddingSlideshow;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Psr\Http\Message\ResponseInterface;

/**
 * Điều phối xuất video MP4 cho Slide Trình Chiếu 16:9:
 * phân quyền chất lượng theo gói (kiểm tra ở backend), cache theo hash cấu hình, giới hạn đồng thời / chống spam,
 * tạo job queue và giao tiếp có chữ ký HMAC với Video Render Worker độc lập (Node.js + Chromium + FFmpeg).
 */
class SlideshowVideoRenderService
{
    public const QUALITY_1080P = '1080p';

    public const QUALITY_4K = '4k';

    /** @var array<string, array{width: int, height: int, label: string}> */
    public const QUALITY_SPECS = [
        self::QUALITY_1080P => ['width' => 1920, 'height' => 1080, 'label' => 'Full HD 1920×1080'],
        self::QUALITY_4K => ['width' => 3840, 'height' => 2160, 'label' => '4K 3840×2160'],
    ];

    public function __construct(protected PlanAccessService $planAccess) {}

    public function isEnabled(): bool
    {
        return (bool) config('services.video_worker.enabled') && config('services.video_worker.secret') !== '';
    }

    /**
     * Quyền xuất video theo gói: Plus = Full HD 30 FPS; Pro (và Admin) = Full HD hoặc 4K, 30 hoặc 60 FPS.
     *
     * @return array{qualities: list<string>, fps: list<int>, tier: string}
     */
    public function allowedOptions(User $user, Invitation $invitation): array
    {
        if ($user->isAdmin()) {
            return ['qualities' => [self::QUALITY_1080P, self::QUALITY_4K], 'fps' => [30, 60], 'tier' => 'pro'];
        }

        $slug = $this->planAccess->getEffectivePlanSlug($user, $invitation);
        $rank = PlanAccessService::TIER_RANK[$slug] ?? 0;

        if ($rank >= PlanAccessService::TIER_RANK['pro']) {
            return ['qualities' => [self::QUALITY_1080P, self::QUALITY_4K], 'fps' => [30, 60], 'tier' => 'pro'];
        }
        if ($rank >= PlanAccessService::TIER_RANK['plus']) {
            return ['qualities' => [self::QUALITY_1080P], 'fps' => [30], 'tier' => 'plus'];
        }

        return ['qualities' => [], 'fps' => [], 'tier' => $slug];
    }

    /**
     * Hash toàn bộ yếu tố ảnh hưởng tới video: cấu hình slide, theme, ảnh (nằm trong slides_json), nhạc,
     * phiên bản engine, độ phân giải và FPS. Giống hệt → dùng lại video đã tạo.
     */
    public function configHash(WeddingSlideshow $slideshow, string $quality, int $fps): string
    {
        $music = (string) $slideshow->music_url;
        $musicStamp = null;
        if ($music !== '' && str_starts_with($music, '/') && ! str_starts_with($music, '//')) {
            $path = public_path(ltrim($music, '/'));
            $musicStamp = is_file($path) ? filemtime($path).':'.filesize($path) : null;
        }

        $payload = [
            'engine' => config('services.video_worker.engine_version'),
            'template' => $slideshow->template_key,
            'theme' => $slideshow->theme_config,
            'slides' => $slideshow->slides_json,
            'default_duration' => $slideshow->slide_duration_ms,
            'music' => $music,
            'music_stamp' => $musicStamp,
            'music_volume' => $slideshow->music_volume,
            'quality' => $quality,
            'fps' => $fps,
        ];

        return hash('sha256', (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Tạo (hoặc tái sử dụng) yêu cầu xuất video.
     *
     * @return array{render: SlideshowVideoRender, cached: bool}
     *
     * @throws SlideshowVideoRenderException
     */
    public function request(User $user, Invitation $invitation, WeddingSlideshow $slideshow, string $quality, int $fps): array
    {
        if (! $this->isEnabled()) {
            throw new SlideshowVideoRenderException('Tính năng xuất video đang tạm bảo trì. Vui lòng thử lại sau.', 503, 'worker_disabled');
        }
        if ($invitation->isExpired() || $invitation->isPurged()) {
            throw new SlideshowVideoRenderException('Link thiệp cưới đã hết hạn nên không thể xuất video. Vui lòng gia hạn thiệp trước.', 410, 'invitation_expired');
        }

        $this->assertQualityAllowed($user, $invitation, $quality, $fps);

        $hash = $this->configHash($slideshow, $quality, $fps);

        // Khóa theo người dùng để hai request song song không vượt giới hạn / tạo trùng job.
        return Cache::lock("slideshow-video-render:user:{$user->id}", 10)->block(5, function () use ($user, $invitation, $slideshow, $quality, $fps, $hash): array {
            $cached = SlideshowVideoRender::query()
                ->where('wedding_slideshow_id', $slideshow->id)
                ->where('config_hash', $hash)
                ->where('status', SlideshowVideoRender::STATUS_COMPLETED)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest('id')
                ->first();
            if ($cached) {
                return ['render' => $cached, 'cached' => true];
            }

            $inFlight = SlideshowVideoRender::query()
                ->where('wedding_slideshow_id', $slideshow->id)
                ->where('config_hash', $hash)
                ->whereIn('status', SlideshowVideoRender::ACTIVE_STATUSES)
                ->latest('id')
                ->first();
            if ($inFlight) {
                return ['render' => $inFlight, 'cached' => false];
            }

            $this->assertWithinLimits($user);

            $render = SlideshowVideoRender::create([
                'wedding_slideshow_id' => $slideshow->id,
                'invitation_id' => $invitation->id,
                'user_id' => $user->id,
                'status' => SlideshowVideoRender::STATUS_QUEUED,
                'quality' => $quality,
                'fps' => $fps,
                'config_hash' => $hash,
                'phase' => 'queued',
            ]);

            DispatchSlideshowVideoRenderJob::dispatch($render->id);

            return ['render' => $render, 'cached' => false];
        });
    }

    /**
     * @throws SlideshowVideoRenderException
     */
    public function assertQualityAllowed(User $user, Invitation $invitation, string $quality, int $fps): void
    {
        $allowed = $this->allowedOptions($user, $invitation);

        if ($allowed['qualities'] === []) {
            throw new SlideshowVideoRenderException('Tải video slide dành cho tài khoản gói Plus trở lên.', 403, 'plan_required');
        }
        if (! in_array($quality, $allowed['qualities'], true)) {
            throw new SlideshowVideoRenderException('Video 4K chỉ dành cho tài khoản gói Pro VIP. Gói Plus được xuất Full HD 1920×1080.', 403, 'quality_not_allowed');
        }
        if (! in_array($fps, $allowed['fps'], true)) {
            throw new SlideshowVideoRenderException('Tốc độ 60 FPS chỉ dành cho tài khoản gói Pro VIP. Gói Plus được xuất 30 FPS.', 403, 'fps_not_allowed');
        }
    }

    /**
     * @throws SlideshowVideoRenderException
     */
    protected function assertWithinLimits(User $user): void
    {
        $perUser = max(1, (int) config('services.video_worker.max_active_per_user'));
        $global = max(1, (int) config('services.video_worker.max_active_global'));
        $daily = max(1, (int) config('services.video_worker.daily_limit_per_user'));

        $userActive = SlideshowVideoRender::query()->where('user_id', $user->id)->whereIn('status', SlideshowVideoRender::ACTIVE_STATUSES)->count();
        if ($userActive >= $perUser) {
            throw new SlideshowVideoRenderException('Bạn đang có một video đang được dựng. Vui lòng chờ hoàn tất hoặc hủy trước khi tạo video mới.', 429, 'too_many_active');
        }

        $dailyCount = SlideshowVideoRender::query()->where('user_id', $user->id)->where('created_at', '>=', now()->startOfDay())->count();
        if ($dailyCount >= $daily) {
            throw new SlideshowVideoRenderException("Bạn đã dùng hết {$daily} lượt xuất video trong hôm nay. Vui lòng quay lại vào ngày mai.", 429, 'daily_limit');
        }

        $globalActive = SlideshowVideoRender::query()->whereIn('status', SlideshowVideoRender::ACTIVE_STATUSES)->count();
        if ($globalActive >= $global) {
            throw new SlideshowVideoRenderException('Hệ thống dựng video đang rất bận. Vui lòng thử lại sau ít phút.', 503, 'system_busy');
        }
    }

    /**
     * Tạo lại job cho một render đã lỗi/hủy (giữ nguyên chất lượng, quyền được kiểm tra lại).
     *
     * @throws SlideshowVideoRenderException
     */
    public function retry(User $user, Invitation $invitation, SlideshowVideoRender $render): SlideshowVideoRender
    {
        if (! in_array($render->status, [SlideshowVideoRender::STATUS_FAILED, SlideshowVideoRender::STATUS_CANCELLED], true)) {
            throw new SlideshowVideoRenderException('Chỉ có thể thử lại video bị lỗi hoặc đã hủy.', 409, 'not_retryable');
        }
        if (! $this->isEnabled()) {
            throw new SlideshowVideoRenderException('Tính năng xuất video đang tạm bảo trì. Vui lòng thử lại sau.', 503, 'worker_disabled');
        }
        $this->assertQualityAllowed($user, $invitation, $render->quality, $render->fps);

        return Cache::lock("slideshow-video-render:user:{$user->id}", 10)->block(5, function () use ($user, $render): SlideshowVideoRender {
            $this->assertWithinLimits($user);

            $slideshow = $render->slideshow;
            $render->update([
                'status' => SlideshowVideoRender::STATUS_QUEUED,
                'phase' => 'queued',
                'config_hash' => $slideshow ? $this->configHash($slideshow, $render->quality, $render->fps) : $render->config_hash,
                'progress_frame' => 0,
                'total_frames' => 0,
                'error' => null,
                'worker_job_id' => null,
                'started_at' => null,
                'finished_at' => null,
            ]);

            DispatchSlideshowVideoRenderJob::dispatch($render->id);

            return $render->fresh();
        });
    }

    public function cancel(SlideshowVideoRender $render): SlideshowVideoRender
    {
        if (! $render->isActive()) {
            return $render;
        }

        $workerJobId = $render->worker_job_id;
        $render->update([
            'status' => SlideshowVideoRender::STATUS_CANCELLED,
            'phase' => 'cancelled',
            'finished_at' => now(),
        ]);

        if ($workerJobId) {
            try {
                $this->workerRequest('DELETE', "/jobs/{$workerJobId}");
            } catch (\Throwable $e) {
                Log::warning('Không gửi được lệnh hủy tới Video Render Worker', ['render' => $render->id, 'error' => $e->getMessage()]);
            }
        }

        return $render->fresh();
    }

    /**
     * Gửi job dựng video sang worker (chạy trong queue, không nằm trong HTTP request của người dùng).
     *
     * @throws RequestException
     */
    public function dispatchToWorker(SlideshowVideoRender $render): void
    {
        $slideshow = $render->slideshow;
        if (! $slideshow) {
            throw new SlideshowVideoRenderException('Không tìm thấy slide để dựng video.', 404, 'slideshow_missing');
        }

        $jobId = 'r'.$render->id.'-'.Str::lower(Str::random(8));
        $render->update([
            'worker_job_id' => $jobId,
            'status' => SlideshowVideoRender::STATUS_QUEUED,
            'phase' => 'queued',
            'attempts' => $render->attempts + 1,
        ]);

        $appUrl = config('services.video_worker.app_url');
        // Chữ ký tương đối (không gồm host) để worker truy cập Laravel qua địa chỉ nội bộ vẫn hợp lệ.
        $framePath = URL::temporarySignedRoute('video_render.frame', now()->addHours(3), ['renderId' => $render->id, 'render' => 1], false);

        $music = (string) $slideshow->music_url;
        $audio = null;
        if ($music !== '') {
            $audioUrl = str_starts_with($music, '/') && ! str_starts_with($music, '//') ? $appUrl.$music : $music;
            $audio = ['url' => $audioUrl, 'volume' => (int) $slideshow->music_volume, 'loop' => true];
        }

        $this->workerRequest('POST', '/jobs', [
            'jobId' => $jobId,
            'renderUrl' => $appUrl.$framePath,
            'quality' => $render->quality,
            'fps' => $render->fps,
            'audio' => $audio,
            'callbackUrl' => $appUrl.route('video_render.callback', [], false),
            'ttlDays' => (int) config('services.video_worker.file_ttl_days'),
        ])->throw();
    }

    /**
     * Xử lý callback có chữ ký từ worker (tiến trình, hoàn tất, lỗi).
     *
     * @param  array<string, mixed>  $data
     */
    public function handleCallback(array $data): void
    {
        $render = SlideshowVideoRender::query()->where('worker_job_id', (string) ($data['jobId'] ?? ''))->first();
        if (! $render || $render->status === SlideshowVideoRender::STATUS_CANCELLED) {
            return; // job cũ / đã hủy: bỏ qua
        }

        $event = (string) ($data['event'] ?? '');
        switch ($event) {
            case 'progress':
                $phase = (string) ($data['phase'] ?? 'render');
                $render->update([
                    'status' => $phase === 'encode' ? SlideshowVideoRender::STATUS_ENCODING : SlideshowVideoRender::STATUS_RENDERING,
                    'phase' => $phase,
                    'progress_frame' => max(0, (int) ($data['frame'] ?? 0)),
                    'total_frames' => max(0, (int) ($data['total'] ?? 0)),
                    'started_at' => $render->started_at ?? now(),
                ]);
                break;

            case 'completed':
                $probe = is_array($data['probe'] ?? null) ? $data['probe'] : [];
                if (! $this->probeMatches($render, $probe)) {
                    $render->update([
                        'status' => SlideshowVideoRender::STATUS_FAILED,
                        'phase' => 'failed',
                        'error' => 'Video tạo ra không đạt kiểm tra kỹ thuật (độ phân giải, FPS, codec hoặc âm thanh).',
                        'probe' => $probe,
                        'finished_at' => now(),
                    ]);
                    break;
                }
                $render->update([
                    'status' => SlideshowVideoRender::STATUS_COMPLETED,
                    'phase' => 'done',
                    'progress_frame' => $render->total_frames,
                    'file_name' => (string) ($data['file']['name'] ?? ''),
                    'file_size' => (int) ($data['file']['size'] ?? 0),
                    'probe' => $probe,
                    'error' => null,
                    'finished_at' => now(),
                    'expires_at' => Carbon::now()->addDays(max(1, (int) config('services.video_worker.file_ttl_days'))),
                ]);
                break;

            case 'failed':
                $render->update([
                    'status' => SlideshowVideoRender::STATUS_FAILED,
                    'phase' => 'failed',
                    'error' => Str::limit((string) ($data['error'] ?? 'Dựng video thất bại.'), 500, ''),
                    'finished_at' => now(),
                ]);
                break;
        }
    }

    /**
     * Đối chiếu kết quả ffprobe của worker với yêu cầu: codec, kích thước, FPS, pix_fmt, audio khi slide có nhạc.
     *
     * @param  array<string, mixed>  $probe
     */
    public function probeMatches(SlideshowVideoRender $render, array $probe): bool
    {
        $spec = self::QUALITY_SPECS[$render->quality] ?? null;
        if (! $spec) {
            return false;
        }

        $expectsAudio = (bool) ($probe['audio_expected'] ?? ((string) ($render->slideshow?->music_url ?? '') !== ''));

        return ($probe['video_codec'] ?? null) === 'h264'
            && (int) ($probe['width'] ?? 0) === $spec['width']
            && (int) ($probe['height'] ?? 0) === $spec['height']
            && (int) round((float) ($probe['fps'] ?? 0)) === $render->fps
            && ($probe['pix_fmt'] ?? null) === 'yuv420p'
            && (float) ($probe['duration'] ?? 0) > 0
            && (! $expectsAudio || ($probe['audio_codec'] ?? null) === 'aac');
    }

    /**
     * Đánh dấu lỗi các job treo (không có cập nhật quá lâu) để người dùng có thể thử lại.
     */
    public function failStaleRenders(int $minutes = 45): int
    {
        return SlideshowVideoRender::query()
            ->whereIn('status', SlideshowVideoRender::ACTIVE_STATUSES)
            ->where('updated_at', '<', now()->subMinutes($minutes))
            ->update([
                'status' => SlideshowVideoRender::STATUS_FAILED,
                'phase' => 'failed',
                'error' => 'Quá trình dựng video bị gián đoạn. Vui lòng bấm thử lại.',
                'finished_at' => now(),
            ]);
    }

    /**
     * Mở luồng tải file từ worker (Laravel chỉ chuyển tiếp, không lưu file trên hosting).
     */
    public function openDownloadStream(SlideshowVideoRender $render): ResponseInterface
    {
        $response = $this->workerRequest('GET', "/jobs/{$render->worker_job_id}/file", [], stream: true);
        if (! $response->successful()) {
            throw new SlideshowVideoRenderException('Không tải được file video từ máy chủ dựng video. Vui lòng tạo lại video.', 502, 'file_unavailable');
        }

        return $response->toPsrResponse();
    }

    /**
     * Chữ ký HMAC dùng cho cả hai chiều Laravel ⇄ worker.
     */
    public function sign(string $body): string
    {
        return 'sha256='.hash_hmac('sha256', $body, (string) config('services.video_worker.secret'));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function workerRequest(string $method, string $path, array $payload = [], bool $stream = false): Response
    {
        $body = $payload === [] ? '' : (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $timestamp = (string) time();

        /** @var PendingRequest $http */
        $http = Http::withHeaders([
            'X-Worker-Timestamp' => $timestamp,
            'X-Worker-Signature' => $this->sign($timestamp.'.'.$method.'.'.$path.'.'.$body),
            'Accept' => 'application/json',
        ])->timeout($stream ? 0 : 15)->connectTimeout(5);

        if ($stream) {
            $http = $http->withOptions(['stream' => true]);
        }

        $url = config('services.video_worker.url').$path;

        return match ($method) {
            'POST' => $http->withBody($body, 'application/json')->post($url),
            'DELETE' => $http->delete($url),
            default => $http->get($url),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toPayload(SlideshowVideoRender $render): array
    {
        $spec = self::QUALITY_SPECS[$render->quality] ?? null;

        return [
            'id' => $render->id,
            'status' => $render->status,
            'phase' => $render->phase,
            'quality' => $render->quality,
            'quality_label' => $spec['label'] ?? $render->quality,
            'fps' => $render->fps,
            'progress' => $render->progressPercent(),
            'progress_frame' => $render->progress_frame,
            'total_frames' => $render->total_frames,
            'error' => $render->status === SlideshowVideoRender::STATUS_FAILED ? $render->error : null,
            'file_size' => $render->file_size,
            'downloadable' => $render->isDownloadable(),
            'download_url' => $render->isDownloadable() ? route('account.slideshow.video.download', [$render->invitation_id, $render->id]) : null,
            'expires_at' => $render->expires_at?->toIso8601String(),
            'created_at' => $render->created_at?->toIso8601String(),
        ];
    }
}

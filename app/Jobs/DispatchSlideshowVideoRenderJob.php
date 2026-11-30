<?php

namespace App\Jobs;

use App\Models\SlideshowVideoRender;
use App\Services\SlideshowVideoRenderException;
use App\Services\SlideshowVideoRenderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Gửi yêu cầu dựng video sang Video Render Worker. Việc dựng nặng chạy hoàn toàn trên worker,
 * job này chỉ mất vài giây nên không gây timeout/treo hosting.
 */
class DispatchSlideshowVideoRenderJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    /** @return list<int> */
    public function backoff(): array
    {
        return [20, 90];
    }

    public function __construct(public int $renderId) {}

    public function handle(SlideshowVideoRenderService $service): void
    {
        $render = SlideshowVideoRender::query()->find($this->renderId);
        if (! $render || $render->status !== SlideshowVideoRender::STATUS_QUEUED) {
            return; // đã bị hủy / xử lý rồi
        }

        try {
            $service->dispatchToWorker($render);
        } catch (SlideshowVideoRenderException $e) {
            $this->markFailed($render, $e->getMessage());
        }
        // Lỗi kết nối tới worker: để exception nổi lên cho queue retry theo backoff.
    }

    public function failed(Throwable $exception): void
    {
        $render = SlideshowVideoRender::query()->find($this->renderId);
        if ($render && $render->status === SlideshowVideoRender::STATUS_QUEUED) {
            Log::error('Không gửi được job dựng video tới worker', ['render' => $this->renderId, 'error' => $exception->getMessage()]);
            $this->markFailed($render, 'Không kết nối được máy chủ dựng video. Vui lòng bấm thử lại sau ít phút.');
        }
    }

    protected function markFailed(SlideshowVideoRender $render, string $message): void
    {
        $render->update([
            'status' => SlideshowVideoRender::STATUS_FAILED,
            'phase' => 'failed',
            'error' => $message,
            'finished_at' => now(),
        ]);
    }
}

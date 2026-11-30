<?php

namespace App\Console\Commands;

use App\Services\SlideshowVideoRenderService;
use Illuminate\Console\Command;

class ReapStaleSlideshowVideoRendersCommand extends Command
{
    protected $signature = 'mayhen:reap-slideshow-video-renders
                            {--minutes=45 : Số phút không có cập nhật để coi job dựng video là bị treo}';

    protected $description = 'Đánh dấu lỗi các job xuất video slide bị treo (worker mất kết nối) để khách hàng có thể bấm thử lại.';

    public function handle(SlideshowVideoRenderService $renders): int
    {
        $count = $renders->failStaleRenders(max(5, (int) $this->option('minutes')));
        $this->info("Đã đánh dấu {$count} job video bị treo.");

        return self::SUCCESS;
    }
}

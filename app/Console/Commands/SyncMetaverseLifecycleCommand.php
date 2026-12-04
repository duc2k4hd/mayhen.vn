<?php

namespace App\Console\Commands;

use App\Services\Metaverse\MetaverseLifecycleService;
use Illuminate\Console\Command;

class SyncMetaverseLifecycleCommand extends Command
{
    protected $signature = 'mayhen:sync-metaverse-lifecycle';

    protected $description = 'Đồng bộ trạng thái 72h (SCHEDULED -> ACTIVE -> ENDING -> EXPIRED) và lịch trình tự động của các sự kiện Đám cưới 3D Online theo đồng hồ server.';

    public function handle(MetaverseLifecycleService $lifecycle): int
    {
        $count = $lifecycle->syncAllOpenEvents();
        $this->info("Đã đồng bộ vòng đời cho {$count} sự kiện Wedding Metaverse.");

        return self::SUCCESS;
    }
}

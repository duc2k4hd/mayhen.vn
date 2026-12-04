<?php

namespace App\Console\Commands;

use App\Models\MetaverseEvent;
use App\Services\Metaverse\MetaverseCommerceService;
use App\Services\Metaverse\MetaverseLifecycleService;
use Illuminate\Console\Command;

class SyncMetaverseLifecycleCommand extends Command
{
    protected $signature = 'mayhen:sync-metaverse-lifecycle';

    protected $description = 'Đồng bộ trạng thái 72h (SCHEDULED -> ACTIVE -> ENDING -> EXPIRED), lịch trình tự động và hàng đợi MC của các sự kiện Đám cưới 3D Online theo đồng hồ server.';

    public function handle(MetaverseLifecycleService $lifecycle, MetaverseCommerceService $commerce): int
    {
        $count = $lifecycle->syncAllOpenEvents();

        MetaverseEvent::whereIn('status', [MetaverseEvent::STATUS_ACTIVE, MetaverseEvent::STATUS_ENDING])
            ->chunkById(50, static function ($events) use ($commerce): void {
                foreach ($events as $event) {
                    $commerce->advanceMcQueue($event);
                }
            });

        $this->info("Đã đồng bộ vòng đời & hàng đợi MC cho {$count} sự kiện Wedding Metaverse.");

        return self::SUCCESS;
    }
}

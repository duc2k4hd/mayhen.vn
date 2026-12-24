<?php

namespace App\Models\Concerns;

use App\Services\AiUsageLedger;
use Carbon\CarbonInterface;

trait ChargesQuotaAfterDelete
{
    public static function bootChargesQuotaAfterDelete(): void
    {
        static::deleting(function (self $model): void {
            $usage = $model->quotaUsage();
            if ($model->user_id && $usage !== null) {
                AiUsageLedger::record((int) $model->user_id, $usage[0], $usage[1]);
            }
        });
    }

    /**
     * @return array{0: string, 1: CarbonInterface}|null null nếu dòng này không tốn lượt
     */
    abstract public function quotaUsage(): ?array;
}

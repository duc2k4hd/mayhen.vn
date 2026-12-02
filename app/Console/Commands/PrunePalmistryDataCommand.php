<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PalmistryAiLog;
use App\Models\PalmistryAttemptLog;
use App\Models\PalmistryImage;
use App\Services\Palmistry\PalmistrySettingsService;
use App\Services\Palmistry\PalmistryUploadSecurityService;
use Illuminate\Console\Command;

class PrunePalmistryDataCommand extends Command
{
    protected $signature = 'mayhen:prune-palmistry-data';

    protected $description = 'Dọn dẹp ảnh chỉ tay quá hạn lưu trữ (quarantine, rejected-safe, accepted) và log kỹ thuật theo chính sách bảo mật dữ liệu.';

    public function handle(
        PalmistrySettingsService $settings,
        PalmistryUploadSecurityService $uploadSecurity
    ): int {
        $expiredImages = PalmistryImage::query()
            ->whereNotNull('retention_until')
            ->where('retention_until', '<=', now())
            ->get();

        $purgedFiles = 0;
        foreach ($expiredImages as $img) {
            $uploadSecurity->purgeAllFiles($img);
            $img->update([
                'quarantine_path' => null,
                'sanitized_path' => null,
                'storage_path' => null,
                'thumbnail_path' => null,
                'moderation_status' => 'EXPIRED_PURGED',
            ]);
            $purgedFiles++;
        }

        $logDays = max(7, $settings->int('retention_logs_days', 90));
        $cutoff = now()->subDays($logDays);

        $deletedAttempts = PalmistryAttemptLog::query()->where('occurred_at', '<', $cutoff)->delete();
        $deletedAiLogs = PalmistryAiLog::query()->where('created_at', '<', $cutoff)->delete();

        $this->info("Đã dọn dẹp {$purgedFiles} ảnh quá hạn, {$deletedAttempts} attempt logs và {$deletedAiLogs} AI logs.");

        return self::SUCCESS;
    }
}

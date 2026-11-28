<?php

declare(strict_types=1);

use App\Models\PlatformSetting;
use App\Services\Intelligence\AiGovernanceService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_settings')) {
            return;
        }

        $row = PlatformSetting::query()
            ->where('group', AiGovernanceService::SETTING_GROUP)
            ->where('key', AiGovernanceService::SETTING_PREFIX.'learning_request_timeout')
            ->first();

        if ($row !== null && (int) $row->value < 120) {
            $row->update([
                'value' => '150',
                'version' => ((int) $row->version) + 1,
            ]);
        }

        PlatformSetting::clearRuntimeCache();
        Cache::forget(AiGovernanceService::CACHE_KEY);
    }

    public function down(): void
    {
        // Không hạ ngược timeout để tránh làm ngắt các model AI suy luận chậm
    }
};

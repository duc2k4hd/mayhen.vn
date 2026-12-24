<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Cập nhật quyền lợi 4 gói theo đúng những gì hệ thống thực sự khóa/mở (rà soát code ngày 2026-12-24).
 * Chỉ ghi cột `features`; danh sách cũ được ghi vào log trước khi thay.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }

        foreach (Plan::query()->whereIn('slug', array_keys(Plan::DEFAULT_FEATURES))->get() as $plan) {
            Log::info('Quyền lợi gói trước khi cập nhật theo hệ thống', ['slug' => $plan->slug, 'features' => $plan->features]);
            $plan->update(['features' => Plan::DEFAULT_FEATURES[$plan->slug]]);
        }
    }

    public function down(): void
    {
        // Không tự khôi phục: danh sách cũ nằm trong storage/logs nếu cần nhập lại.
    }
};

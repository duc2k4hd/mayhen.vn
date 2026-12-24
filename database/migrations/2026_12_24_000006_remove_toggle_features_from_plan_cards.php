<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Tính năng bật/tắt giờ được thẻ giá sinh tự động theo bảng tích ở /admin/plans,
 * nên gỡ khỏi phần chữ viết tay. Danh sách cũ được ghi vào log trước khi thay.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }

        foreach (Plan::query()->whereIn('slug', array_keys(Plan::DEFAULT_FEATURES))->get() as $plan) {
            Log::info('Quyền lợi gói trước khi chuyển sang dòng tính năng tự sinh', ['slug' => $plan->slug, 'features' => $plan->features]);
            $plan->update(['features' => Plan::DEFAULT_FEATURES[$plan->slug]]);
        }
    }

    public function down(): void
    {
        // Không tự khôi phục: danh sách cũ nằm trong storage/logs nếu cần nhập lại.
    }
};

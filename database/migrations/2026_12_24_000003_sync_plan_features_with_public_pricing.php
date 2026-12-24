<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Đưa quyền lợi đang công bố trên /bang-gia vào database để Admin và trang khách dùng chung một nguồn.
 * Chỉ ghi cột `features` của 4 gói chuẩn; danh sách cũ được ghi vào log trước khi thay.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('plans')) {
            return;
        }

        foreach (Plan::query()->whereIn('slug', array_keys(Plan::DEFAULT_FEATURES))->get() as $plan) {
            Log::info('Quyền lợi gói trước khi đồng bộ với /bang-gia', ['slug' => $plan->slug, 'features' => $plan->features]);
            $plan->update(['features' => Plan::DEFAULT_FEATURES[$plan->slug]]);
        }
    }

    public function down(): void
    {
        // Không tự khôi phục: danh sách cũ nằm trong storage/logs nếu cần nhập lại.
    }
};

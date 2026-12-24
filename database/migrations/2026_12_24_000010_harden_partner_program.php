<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Chương trình đối tác: mã giới thiệu trên đơn hàng, quyền studio sau bàn giao,
 * và hạn cho các thiệp đối tác cũ vốn không có ngày hết hạn.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('referral_partner_id')->nullable()->index();
        });

        Schema::table('weddings', function (Blueprint $table) {
            $table->boolean('studio_access_granted')->default(false);
        });

        // Thiệp đối tác cũ: cho đủ 6 tháng kể từ hôm nay để không thiệp nào tắt đột ngột. Thiệp Plus/Pro giữ nguyên.
        DB::table('invitations')
            ->whereNull('expires_at')
            ->where(fn ($q) => $q->whereNull('plan_slug')->orWhereNotIn('plan_slug', ['plus', 'pro']))
            ->whereIn('wedding_id', DB::table('weddings')->whereNotNull('partner_id')->select('id'))
            ->update(['expires_at' => now()->addMonths(6)]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['referral_partner_id']);
            $table->dropColumn('referral_partner_id');
        });
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn('studio_access_granted');
        });
    }
};

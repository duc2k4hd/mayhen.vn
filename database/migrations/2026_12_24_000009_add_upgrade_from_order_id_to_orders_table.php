<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Đơn nâng cấp bù chênh lệch ghi lại đơn Plus đã được trừ tiền. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('upgrade_from_order_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['upgrade_from_order_id']);
            $table->dropColumn('upgrade_from_order_id');
        });
    }
};

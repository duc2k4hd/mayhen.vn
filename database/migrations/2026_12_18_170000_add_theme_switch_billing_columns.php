<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partner_shops', function (Blueprint $table): void {
            if (! Schema::hasColumn('partner_shops', 'theme_switch_count')) {
                $table->unsignedInteger('theme_switch_count')->default(0);
            }
        });

        Schema::table('partner_shop_payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('partner_shop_payments', 'payment_type')) {
                $table->string('payment_type', 30)->default('subscription'); // subscription, theme_switch
            }
            if (! Schema::hasColumn('partner_shop_payments', 'target_theme_key')) {
                $table->string('target_theme_key', 40)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('partner_shops', function (Blueprint $table): void {
            if (Schema::hasColumn('partner_shops', 'theme_switch_count')) {
                $table->dropColumn('theme_switch_count');
            }
        });

        Schema::table('partner_shop_payments', function (Blueprint $table): void {
            if (Schema::hasColumn('partner_shop_payments', 'target_theme_key')) {
                $table->dropColumn('target_theme_key');
            }
            if (Schema::hasColumn('partner_shop_payments', 'payment_type')) {
                $table->dropColumn('payment_type');
            }
        });
    }
};

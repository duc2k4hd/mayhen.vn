<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('community_posts', function (Blueprint $table): void {
            $table->string('external_url', 500)->nullable()->after('contact_visible');
            $table->string('external_url_domain', 190)->nullable()->after('external_url');
            $table->string('billing_tier', 32)->default('partner_monthly')->after('fee_amount');
            $table->boolean('allows_external_link')->default(false)->after('billing_tier');

            $table->index(['user_id', 'billing_tier', 'created_at'], 'cm_posts_quota_idx');
        });

        Schema::create('community_partner_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();

            $table->string('plan_code', 32)->default('partner_monthly');
            $table->unsignedInteger('amount_vnd')->default(299000);
            $table->unsignedSmallInteger('duration_days')->default(30);

            $table->string('status', 24)->default('pending');
            $table->string('payment_status', 24)->default('unpaid');
            $table->string('order_code', 40)->unique();
            $table->string('checkout_token', 96)->nullable();
            $table->timestamp('payment_expires_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('provider_transaction_id', 120)->nullable()->unique();
            $table->timestamp('last_sepay_check_at')->nullable();
            $table->string('last_sepay_check_message', 190)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'expires_at'], 'cm_subs_user_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_partner_subscriptions');

        Schema::table('community_posts', function (Blueprint $table): void {
            $table->dropIndex('cm_posts_quota_idx');
            $table->dropColumn([
                'external_url',
                'external_url_domain',
                'billing_tier',
                'allows_external_link',
            ]);
        });
    }
};

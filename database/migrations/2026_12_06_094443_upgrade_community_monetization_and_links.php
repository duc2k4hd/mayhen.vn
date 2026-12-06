<?php

declare(strict_types=1);

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('community_posts', function (Blueprint $table): void {
            if (! Schema::hasColumn('community_posts', 'external_url')) {
                $table->string('external_url', 500)->nullable()->after('contact_visible');
            }
            if (! Schema::hasColumn('community_posts', 'external_url_domain')) {
                $table->string('external_url_domain', 190)->nullable()->after('external_url');
            }
            if (! Schema::hasColumn('community_posts', 'billing_tier')) {
                $table->string('billing_tier', 32)->default('partner_monthly')->after('fee_amount');
            }
            if (! Schema::hasColumn('community_posts', 'allows_external_link')) {
                $table->boolean('allows_external_link')->default(false)->after('billing_tier');
            }
        });

        try {
            Schema::table('community_posts', function (Blueprint $table): void {
                $table->index(['user_id', 'billing_tier', 'created_at'], 'cm_posts_quota_idx');
            });
        } catch (Throwable) {
            // Index đã tồn tại
        }

        if (SafeMigrationHelper::shouldCreateTable('community_partner_subscriptions')) {
            $subFks = [
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                ['column' => 'partner_id', 'parent' => 'partners', 'onDelete' => 'null'],
            ];

            Schema::create('community_partner_subscriptions', function (Blueprint $table) use ($subFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->uuid('uuid')->unique();
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users');
                SafeMigrationHelper::foreignColumn($table, 'partner_id', 'partners')->nullable()->index();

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
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $subFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_partner_subscriptions', $subFks);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('community_partner_subscriptions');

        try {
            Schema::table('community_posts', function (Blueprint $table): void {
                $table->dropIndex('cm_posts_quota_idx');
            });
        } catch (Throwable) {
            // Bỏ qua nếu index không tồn tại
        }

        $cols = array_values(array_filter(
            ['external_url', 'external_url_domain', 'billing_tier', 'allows_external_link'],
            static fn (string $c): bool => Schema::hasColumn('community_posts', $c)
        ));

        if ($cols !== []) {
            Schema::table('community_posts', function (Blueprint $table) use ($cols): void {
                $table->dropColumn($cols);
            });
        }
    }
};

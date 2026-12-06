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
        SafeMigrationHelper::dropEmptyHalfCreatedTables([
            'community_viewer_signals',
            'community_post_reports',
            'community_post_impressions',
            'community_post_shares',
            'community_post_saves',
            'community_post_comments',
            'community_post_reactions',
            'community_posts',
        ]);

        if (SafeMigrationHelper::shouldCreateTable('community_posts')) {
            $postFks = [
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                ['column' => 'partner_id', 'parent' => 'partners', 'onDelete' => 'null'],
                ['column' => 'moderated_by', 'parent' => 'users', 'onDelete' => 'null'],
            ];

            Schema::create('community_posts', function (Blueprint $table) use ($postFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('slug', 190)->unique();
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->index();
                SafeMigrationHelper::foreignColumn($table, 'partner_id', 'partners')->nullable();

                $table->string('category', 50)->index();
                $table->string('post_type', 40)->default('service');
                $table->string('title', 190);
                $table->text('content');

                $table->string('province_code', 60)->index();
                $table->string('province_name', 100);
                $table->string('district_name', 120)->nullable();
                $table->string('address_detail', 190)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();

                $table->unsignedBigInteger('budget_min')->nullable();
                $table->unsignedBigInteger('budget_max')->nullable();
                $table->string('budget_unit', 40)->nullable();
                $table->date('event_date')->nullable();

                $table->string('contact_phone', 30)->nullable();
                $table->string('contact_zalo', 60)->nullable();
                $table->boolean('contact_visible')->default(true);

                $table->json('media_json')->nullable();
                $table->json('tags_json')->nullable();

                $table->string('status', 32)->default('pending_payment');
                $table->boolean('is_featured')->default(false);
                $table->boolean('is_urgent')->default(false);
                $table->timestamp('featured_until')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamp('expires_at')->nullable();

                // Monetization: 299,000 VND / bài đối tác (SePay VietQR)
                $table->unsignedInteger('fee_amount')->default(299000);
                $table->string('payment_status', 24)->default('unpaid');
                $table->string('payment_order_code', 40)->unique();
                $table->string('payment_checkout_token', 96)->nullable();
                $table->timestamp('payment_expires_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->string('provider_transaction_id', 120)->nullable()->unique();
                $table->timestamp('last_sepay_check_at')->nullable();
                $table->string('last_sepay_check_message', 190)->nullable();

                // Counters & ranking telemetry
                $table->unsignedInteger('impressions_count')->default(0);
                $table->unsignedInteger('unique_views_count')->default(0);
                $table->unsignedInteger('reactions_count')->default(0);
                $table->unsignedInteger('comments_count')->default(0);
                $table->unsignedInteger('shares_count')->default(0);
                $table->unsignedInteger('saves_count')->default(0);

                // Stealth server-side intelligence signals (NEVER exposed publicly)
                $table->float('quality_score')->default(70.0);
                $table->float('risk_score')->default(0.0);
                $table->json('ai_signals_json')->nullable();

                $table->string('moderation_note', 190)->nullable();
                SafeMigrationHelper::foreignColumn($table, 'moderated_by', 'users')->nullable()->index();
                $table->timestamp('moderated_at')->nullable();

                $table->timestamps();
                $table->softDeletes();

                $table->index(['status', 'payment_status', 'published_at'], 'cm_posts_pub_idx');
                $table->index(['status', 'payment_status', 'category', 'province_code'], 'cm_posts_cat_prov_idx');
                $table->index(['status', 'payment_status', 'latitude', 'longitude'], 'cm_posts_geo_idx');
                $table->index(['partner_id', 'status'], 'cm_posts_partner_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $postFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_posts', $postFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_post_reactions')) {
            $reactFks = [
                ['column' => 'post_id', 'parent' => 'community_posts', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
            ];

            Schema::create('community_post_reactions', function (Blueprint $table) use ($reactFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'post_id', 'community_posts');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->index();
                $table->string('reaction_type', 20)->default('like');
                $table->timestamps();

                $table->unique(['post_id', 'user_id'], 'cm_react_unique');
                $table->index(['post_id', 'reaction_type'], 'cm_react_type_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $reactFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_post_reactions', $reactFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_post_comments')) {
            $commentFks = [
                ['column' => 'post_id', 'parent' => 'community_posts', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                ['column' => 'parent_id', 'parent' => 'community_post_comments', 'onDelete' => 'cascade'],
            ];

            Schema::create('community_post_comments', function (Blueprint $table) use ($commentFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'post_id', 'community_posts');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->index();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->text('body');
                $table->string('status', 20)->default('visible');
                $table->unsignedInteger('likes_count')->default(0);
                $table->timestamps();
                $table->softDeletes();

                $table->index(['post_id', 'status', 'created_at'], 'cm_comments_post_idx');
                $table->index(['parent_id', 'status'], 'cm_comments_parent_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $commentFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_post_comments', $commentFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_post_saves')) {
            $saveFks = [
                ['column' => 'post_id', 'parent' => 'community_posts', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
            ];

            Schema::create('community_post_saves', function (Blueprint $table) use ($saveFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'post_id', 'community_posts');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users');
                $table->timestamps();

                $table->unique(['post_id', 'user_id'], 'cm_saves_unique');
                $table->index(['user_id', 'created_at'], 'cm_saves_user_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $saveFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_post_saves', $saveFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_post_shares')) {
            $shareFks = [
                ['column' => 'post_id', 'parent' => 'community_posts', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'null'],
            ];

            Schema::create('community_post_shares', function (Blueprint $table) use ($shareFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'post_id', 'community_posts');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->nullable()->index();
                $table->string('viewer_hash', 64);
                $table->string('channel', 32)->default('copy_link');
                $table->timestamps();

                $table->index(['post_id', 'viewer_hash', 'created_at'], 'cm_shares_dedupe_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $shareFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_post_shares', $shareFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_post_impressions')) {
            $imprFks = [
                ['column' => 'post_id', 'parent' => 'community_posts', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'null'],
            ];

            Schema::create('community_post_impressions', function (Blueprint $table) use ($imprFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'post_id', 'community_posts');
                $table->string('viewer_hash', 64);
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->nullable()->index();
                $table->unsignedSmallInteger('seen_count')->default(1);
                $table->timestamp('first_seen_at');
                $table->timestamp('last_seen_at');
                $table->timestamps();

                $table->unique(['post_id', 'viewer_hash'], 'cm_impr_unique');
                $table->index(['viewer_hash', 'last_seen_at'], 'cm_impr_viewer_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $imprFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_post_impressions', $imprFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_post_reports')) {
            $reportFks = [
                ['column' => 'post_id', 'parent' => 'community_posts', 'onDelete' => 'cascade'],
                ['column' => 'comment_id', 'parent' => 'community_post_comments', 'onDelete' => 'null'],
                ['column' => 'reporter_user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                ['column' => 'handled_by', 'parent' => 'users', 'onDelete' => 'null'],
            ];

            Schema::create('community_post_reports', function (Blueprint $table) use ($reportFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'post_id', 'community_posts');
                SafeMigrationHelper::foreignColumn($table, 'comment_id', 'community_post_comments')->nullable()->index();
                SafeMigrationHelper::foreignColumn($table, 'reporter_user_id', 'users');
                $table->string('reason', 40);
                $table->string('details', 500)->nullable();
                $table->string('status', 24)->default('pending');
                SafeMigrationHelper::foreignColumn($table, 'handled_by', 'users')->nullable()->index();
                $table->timestamp('handled_at')->nullable();
                $table->string('resolution_note', 255)->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at'], 'cm_reports_status_idx');
                $table->index(['post_id', 'reporter_user_id'], 'cm_reports_post_user_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $reportFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_post_reports', $reportFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_viewer_signals')) {
            $signalFks = [
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'null'],
            ];

            Schema::create('community_viewer_signals', function (Blueprint $table) use ($signalFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->string('viewer_hash', 64)->unique();
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->nullable();
                $table->string('province_code', 60)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->unsignedSmallInteger('radius_km')->default(50);
                $table->json('category_weights_json')->nullable();
                $table->json('recent_intents_json')->nullable();
                $table->timestamp('last_active_at')->nullable();
                $table->timestamps();

                $table->index(['user_id'], 'cm_viewer_user_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $signalFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_viewer_signals', $signalFks);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('community_viewer_signals');
        Schema::dropIfExists('community_post_reports');
        Schema::dropIfExists('community_post_impressions');
        Schema::dropIfExists('community_post_shares');
        Schema::dropIfExists('community_post_saves');
        Schema::dropIfExists('community_post_comments');
        Schema::dropIfExists('community_post_reactions');
        Schema::dropIfExists('community_posts');
    }
};

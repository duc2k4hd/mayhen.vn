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
            'community_reel_views',
            'community_reel_saves',
            'community_reel_comments',
            'community_reel_likes',
            'community_reels',
        ]);

        if (SafeMigrationHelper::shouldCreateTable('community_reels')) {
            $reelFks = [
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                ['column' => 'partner_id', 'parent' => 'partners', 'onDelete' => 'null'],
            ];

            Schema::create('community_reels', function (Blueprint $table) use ($reelFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('slug', 190)->unique();
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users');
                SafeMigrationHelper::foreignColumn($table, 'partner_id', 'partners')->nullable()->index();
                $table->string('media_type', 16)->default('photo'); // video | photo
                $table->string('category', 40)->default('khoanh_khac');
                $table->string('title', 140);
                $table->text('caption')->nullable();
                $table->string('video_url', 255)->nullable();
                $table->string('poster_url', 255)->nullable();
                $table->unsignedSmallInteger('duration_seconds')->nullable();
                $table->json('photos_json')->nullable();
                $table->string('province_code', 64)->nullable();
                $table->string('province_name', 100)->nullable();
                $table->json('tags_json')->nullable();
                $table->string('status', 20)->default('published'); // published | hidden | rejected
                $table->boolean('is_featured')->default(false);
                $table->unsignedInteger('views_count')->default(0);
                $table->unsignedInteger('likes_count')->default(0);
                $table->unsignedInteger('comments_count')->default(0);
                $table->unsignedInteger('saves_count')->default(0);
                $table->unsignedInteger('shares_count')->default(0);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['status', 'published_at'], 'cm_reels_pub_idx');
                $table->index(['user_id', 'media_type', 'created_at'], 'cm_reels_quota_idx');
                $table->index(['category', 'status', 'published_at'], 'cm_reels_cat_idx');
                $table->index(['media_type', 'status', 'published_at'], 'cm_reels_type_idx');
                $table->index(['province_code', 'status', 'published_at'], 'cm_reels_prov_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $reelFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_reels', $reelFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_reel_likes')) {
            $likeFks = [
                ['column' => 'reel_id', 'parent' => 'community_reels', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
            ];

            Schema::create('community_reel_likes', function (Blueprint $table) use ($likeFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'reel_id', 'community_reels');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->index();
                $table->timestamps();

                $table->unique(['reel_id', 'user_id'], 'cm_reel_likes_uniq');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $likeFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_reel_likes', $likeFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_reel_comments')) {
            $commentFks = [
                ['column' => 'reel_id', 'parent' => 'community_reels', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                ['column' => 'parent_id', 'parent' => 'community_reel_comments', 'onDelete' => 'cascade'],
            ];

            Schema::create('community_reel_comments', function (Blueprint $table) use ($commentFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'reel_id', 'community_reels');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->index();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->text('body');
                $table->string('status', 20)->default('visible');
                $table->timestamps();

                $table->index(['reel_id', 'status', 'created_at'], 'cm_reel_cmts_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $commentFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_reel_comments', $commentFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_reel_saves')) {
            $saveFks = [
                ['column' => 'reel_id', 'parent' => 'community_reels', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
            ];

            Schema::create('community_reel_saves', function (Blueprint $table) use ($saveFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'reel_id', 'community_reels');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->index();
                $table->timestamps();

                $table->unique(['reel_id', 'user_id'], 'cm_reel_saves_uniq');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $saveFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_reel_saves', $saveFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_reel_views')) {
            $viewFks = [
                ['column' => 'reel_id', 'parent' => 'community_reels', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'null'],
            ];

            Schema::create('community_reel_views', function (Blueprint $table) use ($viewFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'reel_id', 'community_reels');
                $table->string('viewer_hash', 64);
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->nullable()->index();
                $table->timestamp('viewed_at');

                $table->unique(['reel_id', 'viewer_hash'], 'cm_reel_views_uniq');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $viewFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_reel_views', $viewFks);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('community_reel_views');
        Schema::dropIfExists('community_reel_saves');
        Schema::dropIfExists('community_reel_comments');
        Schema::dropIfExists('community_reel_likes');
        Schema::dropIfExists('community_reels');
    }
};

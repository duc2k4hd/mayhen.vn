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
            'community_story_reactions',
            'community_story_views',
            'community_stories',
        ]);

        if (SafeMigrationHelper::shouldCreateTable('community_stories')) {
            $storyFks = [
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                ['column' => 'partner_id', 'parent' => 'partners', 'onDelete' => 'null'],
            ];

            Schema::create('community_stories', function (Blueprint $table) use ($storyFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->uuid('uuid')->unique();
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users');
                SafeMigrationHelper::foreignColumn($table, 'partner_id', 'partners')->nullable()->index();
                $table->string('story_type', 16)->default('photo'); // photo | text
                $table->string('media_url', 255)->nullable();
                $table->text('caption')->nullable();
                $table->string('bg_theme', 32)->default('burgundy');
                $table->string('province_code', 64)->nullable();
                $table->string('province_name', 100)->nullable();
                $table->string('contact_phone', 24)->nullable();
                $table->string('status', 20)->default('active'); // active | hidden | expired
                $table->unsignedInteger('views_count')->default(0);
                $table->unsignedInteger('reactions_count')->default(0);
                $table->timestamp('expires_at');
                $table->timestamps();

                $table->index(['status', 'expires_at'], 'cm_stories_active_idx');
                $table->index(['user_id', 'expires_at'], 'cm_stories_user_exp_idx');
                $table->index(['province_code', 'status', 'expires_at'], 'cm_stories_prov_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $storyFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_stories', $storyFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_story_views')) {
            $viewFks = [
                ['column' => 'story_id', 'parent' => 'community_stories', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'null'],
            ];

            Schema::create('community_story_views', function (Blueprint $table) use ($viewFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'story_id', 'community_stories');
                $table->string('viewer_hash', 64);
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->nullable()->index();
                $table->timestamp('viewed_at');

                $table->unique(['story_id', 'viewer_hash'], 'cm_story_views_uniq');
                $table->index(['viewer_hash', 'story_id'], 'cm_story_views_hash_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $viewFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_story_views', $viewFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_story_reactions')) {
            $reactFks = [
                ['column' => 'story_id', 'parent' => 'community_stories', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
            ];

            Schema::create('community_story_reactions', function (Blueprint $table) use ($reactFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'story_id', 'community_stories');
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->index();
                $table->string('reaction_type', 20)->default('love');
                $table->timestamps();

                $table->unique(['story_id', 'user_id'], 'cm_story_react_uniq');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $reactFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_story_reactions', $reactFks);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('community_story_reactions');
        Schema::dropIfExists('community_story_views');
        Schema::dropIfExists('community_stories');
    }
};

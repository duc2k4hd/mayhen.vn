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
            'community_auto_publish_sources',
            'community_auto_publish_schedules',
        ]);

        if (SafeMigrationHelper::shouldCreateTable('community_auto_publish_schedules')) {
            $scheduleFks = [
                ['column' => 'published_post_id', 'parent' => 'community_posts', 'onDelete' => 'null'],
                ['column' => 'published_reel_id', 'parent' => 'community_reels', 'onDelete' => 'null'],
            ];

            Schema::create('community_auto_publish_schedules', function (Blueprint $table) use ($scheduleFks): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->date('schedule_date');
                $table->string('target_channel', 20); // community | reels
                $table->unsignedTinyInteger('slot_index'); // 1..N trong ngày
                $table->dateTime('scheduled_at');
                $table->string('status', 20)->default('pending'); // pending | running | published | failed | skipped
                $table->string('source_type', 40)->nullable(); // facebook_graph | public_search | ai_editorial
                $table->string('source_hash', 64)->nullable();
                $table->string('source_title', 200)->nullable();
                SafeMigrationHelper::foreignColumn($table, 'published_post_id', 'community_posts')->nullable()->index();
                SafeMigrationHelper::foreignColumn($table, 'published_reel_id', 'community_reels')->nullable()->index();
                $table->string('ai_model', 120)->nullable();
                $table->unsignedInteger('prompt_tokens')->default(0);
                $table->unsignedInteger('completion_tokens')->default(0);
                $table->string('error_message', 300)->nullable();
                $table->dateTime('executed_at')->nullable();
                $table->timestamps();

                $table->unique(['schedule_date', 'target_channel', 'slot_index'], 'cm_autopub_date_chan_slot_uq');
                $table->index(['status', 'scheduled_at'], 'cm_autopub_status_time_idx');
                $table->index(['schedule_date', 'target_channel'], 'cm_autopub_date_chan_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $scheduleFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('community_auto_publish_schedules', $scheduleFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('community_auto_publish_sources')) {
            Schema::create('community_auto_publish_sources', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->string('source_hash', 64)->unique();
                $table->string('target_channel', 20); // community | reels
                $table->string('source_type', 40);
                $table->string('source_domain', 120)->nullable();
                $table->string('source_title', 200)->nullable();
                $table->string('image_hash', 64)->nullable()->index();
                $table->dateTime('used_at');
                $table->timestamps();

                $table->index(['target_channel', 'used_at'], 'cm_autopub_src_chan_used_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('community_auto_publish_sources');
        Schema::dropIfExists('community_auto_publish_schedules');
    }
};

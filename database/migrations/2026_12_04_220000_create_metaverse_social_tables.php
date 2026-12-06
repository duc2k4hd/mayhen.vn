<?php

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SafeMigrationHelper::dropEmptyHalfCreatedTables([
            'metaverse_abuse_reports',
            'metaverse_social_blocks',
        ]);

        if (SafeMigrationHelper::shouldCreateTable('metaverse_social_blocks')) {
            $blockFks = [
                ['column' => 'metaverse_event_id', 'parent' => 'metaverse_events', 'onDelete' => 'cascade'],
            ];

            Schema::create('metaverse_social_blocks', function (Blueprint $table) use ($blockFks) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'metaverse_event_id', 'metaverse_events');
                $table->char('blocker_uuid', 36)->index();
                $table->char('blocked_uuid', 36)->index();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['metaverse_event_id', 'blocker_uuid', 'blocked_uuid'], 'mv_blocks_unique');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $blockFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('metaverse_social_blocks', $blockFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('metaverse_abuse_reports')) {
            $reportFks = [
                ['column' => 'metaverse_event_id', 'parent' => 'metaverse_events', 'onDelete' => 'cascade'],
            ];

            Schema::create('metaverse_abuse_reports', function (Blueprint $table) use ($reportFks) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'metaverse_event_id', 'metaverse_events');
                $table->char('reporter_uuid', 36)->index();
                $table->char('target_uuid', 36)->index();
                $table->string('category', 40)->default('harassment');
                $table->text('detail')->nullable();
                $table->string('status', 24)->default('open')->index();
                $table->timestamps();

                $table->index(['metaverse_event_id', 'status'], 'mv_reports_event_status_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $reportFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('metaverse_abuse_reports', $reportFks);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('metaverse_abuse_reports');
        Schema::dropIfExists('metaverse_social_blocks');
    }
};

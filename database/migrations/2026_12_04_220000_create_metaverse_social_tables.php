<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('metaverse_social_blocks')) {
            Schema::create('metaverse_social_blocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('metaverse_event_id')->constrained('metaverse_events')->cascadeOnDelete();
                $table->char('blocker_uuid', 36)->index();
                $table->char('blocked_uuid', 36)->index();
                $table->timestamp('created_at')->useCurrent();

                $table->unique(['metaverse_event_id', 'blocker_uuid', 'blocked_uuid'], 'mv_blocks_unique');
            });
        }

        if (! Schema::hasTable('metaverse_abuse_reports')) {
            Schema::create('metaverse_abuse_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('metaverse_event_id')->constrained('metaverse_events')->cascadeOnDelete();
                $table->char('reporter_uuid', 36)->index();
                $table->char('target_uuid', 36)->index();
                $table->string('category', 40)->default('harassment');
                $table->text('detail')->nullable();
                $table->string('status', 24)->default('open')->index();
                $table->timestamps();

                $table->index(['metaverse_event_id', 'status'], 'mv_reports_event_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('metaverse_abuse_reports');
        Schema::dropIfExists('metaverse_social_blocks');
    }
};

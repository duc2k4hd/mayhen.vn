<?php

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (SafeMigrationHelper::shouldCreateTable('metaverse_dj_tracks')) {
            Schema::create('metaverse_dj_tracks', function (Blueprint $table) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->string('title', 180);
                $table->string('artist', 160)->nullable();
                $table->string('category', 32)->default('dj_party'); // dj_party | wedding_bgm | both
                $table->string('source_type', 20)->default('upload'); // upload | url | youtube
                $table->string('audio_path', 500)->nullable();
                $table->string('external_url', 1000)->nullable();
                $table->string('youtube_id', 32)->nullable();
                $table->unsignedInteger('duration_seconds')->default(210);
                $table->unsignedSmallInteger('bpm')->default(124);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['is_active', 'sort_order'], 'idx_mv_dj_tracks_active_sort');
                $table->index(['category', 'is_active'], 'idx_mv_dj_tracks_cat_active');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('metaverse_dj_tracks');
    }
};

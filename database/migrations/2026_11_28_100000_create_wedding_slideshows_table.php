<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('wedding_slideshows')) {
            return;
        }

        Schema::create('wedding_slideshows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invitation_id')->unique()->constrained('invitations')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('template_key', 64)->default('dinh-menh-co-em');
            $table->string('title', 180)->nullable();
            $table->boolean('is_published')->default(true);
            $table->string('music_url', 500)->nullable();
            $table->unsignedTinyInteger('music_volume')->default(70);
            $table->boolean('loop_mode')->default(true);
            $table->unsignedInteger('slide_duration_ms')->default(6500);
            $table->string('transition_style', 32)->default('cinematic');
            $table->json('theme_config')->nullable();
            $table->longText('slides_json')->nullable();
            $table->unsignedInteger('view_count')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'updated_at']);
            $table->index('template_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wedding_slideshows');
    }
};

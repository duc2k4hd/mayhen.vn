<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_stories', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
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
        });

        Schema::create('community_story_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('story_id')->constrained('community_stories')->cascadeOnDelete();
            $table->string('viewer_hash', 64);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('viewed_at');

            $table->unique(['story_id', 'viewer_hash'], 'cm_story_views_uniq');
            $table->index(['viewer_hash', 'story_id'], 'cm_story_views_hash_idx');
        });

        Schema::create('community_story_reactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('story_id')->constrained('community_stories')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reaction_type', 20)->default('love');
            $table->timestamps();

            $table->unique(['story_id', 'user_id'], 'cm_story_react_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_story_reactions');
        Schema::dropIfExists('community_story_views');
        Schema::dropIfExists('community_stories');
    }
};

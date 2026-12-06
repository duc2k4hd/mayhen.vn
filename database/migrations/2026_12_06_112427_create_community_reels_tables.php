<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_reels', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('slug', 190)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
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
        });

        Schema::create('community_reel_likes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reel_id')->constrained('community_reels')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['reel_id', 'user_id'], 'cm_reel_likes_uniq');
        });

        Schema::create('community_reel_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reel_id')->constrained('community_reels')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('community_reel_comments')->cascadeOnDelete();
            $table->text('body');
            $table->string('status', 20)->default('visible');
            $table->timestamps();

            $table->index(['reel_id', 'status', 'created_at'], 'cm_reel_cmts_idx');
        });

        Schema::create('community_reel_saves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reel_id')->constrained('community_reels')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['reel_id', 'user_id'], 'cm_reel_saves_uniq');
        });

        Schema::create('community_reel_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reel_id')->constrained('community_reels')->cascadeOnDelete();
            $table->string('viewer_hash', 64);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('viewed_at');

            $table->unique(['reel_id', 'viewer_hash'], 'cm_reel_views_uniq');
        });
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

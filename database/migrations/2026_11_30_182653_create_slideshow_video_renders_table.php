<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Không dùng khóa ngoại cứng (hosting có thể lệch kiểu cột id) — ràng buộc được bảo đảm ở tầng service.
     */
    public function up(): void
    {
        Schema::create('slideshow_video_renders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('wedding_slideshow_id')->index();
            $table->unsignedBigInteger('invitation_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('status', 20)->default('queued')->index(); // queued|rendering|encoding|completed|failed|cancelled
            $table->string('quality', 10); // 1080p|4k
            $table->unsignedSmallInteger('fps')->default(30);
            $table->string('config_hash', 64)->index();
            $table->string('phase', 20)->nullable();
            $table->unsignedInteger('progress_frame')->default(0);
            $table->unsignedInteger('total_frames')->default(0);
            $table->string('worker_job_id', 64)->nullable()->index();
            $table->string('file_name')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->json('probe')->nullable();
            $table->text('error')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->index(['wedding_slideshow_id', 'config_hash', 'status'], 'ssvr_cache_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slideshow_video_renders');
    }
};

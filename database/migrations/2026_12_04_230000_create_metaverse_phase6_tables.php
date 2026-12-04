<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metaverse_livestreams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('metaverse_event_id')->constrained('metaverse_events')->cascadeOnDelete();
            $table->foreignId('host_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('idle'); // idle, live, ended
            $table->string('mode', 32)->default('mobile_camera'); // mobile_camera, external_url, livekit
            $table->string('title', 160)->nullable();
            $table->string('stream_url', 500)->nullable();
            $table->unsignedInteger('peak_viewers')->default(0);
            $table->unsignedBigInteger('paused_mc_booking_id')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['metaverse_event_id', 'status']);
        });

        Schema::create('metaverse_mc_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('metaverse_event_id')->constrained('metaverse_events')->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained('metaverse_participants')->cascadeOnDelete();
            $table->string('order_code', 24)->unique(); // MVMC + 8 chars
            $table->string('idempotency_key', 80)->nullable()->unique();
            $table->string('display_name', 100);
            $table->unsignedInteger('duration_seconds')->default(180);
            $table->unsignedInteger('remaining_seconds')->default(180);
            $table->unsignedBigInteger('amount_vnd');
            $table->string('payment_status', 24)->default('pending'); // pending, paid, expired, refund_eligible, refunded
            $table->string('queue_status', 32)->default('waiting_payment'); // waiting_payment, queued, calling, live, paused_disconnect, completed, no_show, terminated_by_host, cancelled
            $table->string('provider_transaction_id', 100)->nullable()->unique();
            $table->unsignedTinyInteger('no_show_requeued_count')->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('disconnected_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();

            $table->index(['metaverse_event_id', 'queue_status', 'paid_at', 'id'], 'mv_mc_queue_order_idx');
        });

        Schema::create('metaverse_gift_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('metaverse_event_id')->constrained('metaverse_events')->cascadeOnDelete();
            $table->foreignId('participant_id')->nullable()->constrained('metaverse_participants')->nullOnDelete();
            $table->string('order_code', 24)->unique(); // MVGF + 8 chars
            $table->string('idempotency_key', 80)->nullable()->unique();
            $table->string('gift_type', 48);
            $table->string('sender_name', 100);
            $table->string('wish_message', 280)->nullable();
            $table->unsignedBigInteger('amount_vnd');
            $table->string('payment_status', 24)->default('pending'); // pending, paid, expired, refunded
            $table->string('provider_transaction_id', 100)->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('triggered_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();

            $table->index(['metaverse_event_id', 'payment_status', 'paid_at'], 'mv_gift_paid_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metaverse_gift_orders');
        Schema::dropIfExists('metaverse_mc_bookings');
        Schema::dropIfExists('metaverse_livestreams');
    }
};

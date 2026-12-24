<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lượt AI đã dùng của kết quả bị xóa, để "xóa rồi tạo lại" không hoàn lượt. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_usage_tombstones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tool', 30);
            $table->timestamp('used_at');
            $table->index(['user_id', 'tool', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_tombstones');
    }
};

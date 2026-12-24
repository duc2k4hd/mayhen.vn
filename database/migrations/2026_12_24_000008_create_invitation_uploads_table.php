<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sổ dung lượng: mọi tệp tải lên cho một thiệp, kể cả tệp nằm trên R2. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_uploads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            // Không đánh chỉ mục cột này: MyISAM/utf8mb4 giới hạn khóa 1000 byte; truy vấn lọc theo invitation_id.
            $table->string('path', 500);
            $table->string('url', 700);
            $table->unsignedBigInteger('bytes');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_uploads');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Xuất video chuyển sang dựng ở trình duyệt khách nên không còn bảng theo dõi job render phía máy chủ.
     */
    public function up(): void
    {
        Schema::dropIfExists('slideshow_video_renders');
    }

    public function down(): void
    {
        // Không khôi phục: kiến trúc render phía máy chủ đã bị gỡ bỏ.
    }
};

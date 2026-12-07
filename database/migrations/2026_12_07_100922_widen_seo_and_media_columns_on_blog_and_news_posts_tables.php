<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mở rộng an toàn các cột tiêu đề, ảnh bìa và từ khóa SEO trên bảng blog_posts & news_posts
     * (khắc phục giới hạn mặc định VARCHAR(191) của Schema::defaultStringLength(191) gây lỗi SQLSTATE[22001]).
     * Giữ nguyên cột slug VARCHAR(191) để bảo toàn chỉ mục UNIQUE trên mọi phiên bản MySQL/MariaDB utf8mb4.
     */
    public function up(): void
    {
        foreach (['blog_posts', 'news_posts'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (Schema::hasColumn($tableName, 'title')) {
                    $table->string('title', 255)->change();
                }
                if (Schema::hasColumn($tableName, 'cover_image_url')) {
                    $table->string('cover_image_url', 500)->nullable()->change();
                }
                if (Schema::hasColumn($tableName, 'meta_title')) {
                    $table->string('meta_title', 255)->nullable()->change();
                }
                if (Schema::hasColumn($tableName, 'meta_keywords')) {
                    $table->text('meta_keywords')->nullable()->change();
                }
            });
        }
    }

    /**
     * Hoàn nguyên độ dài cột về mặc định (chỉ dùng khi rollback môi trường phát triển).
     */
    public function down(): void
    {
        foreach (['blog_posts', 'news_posts'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if (Schema::hasColumn($tableName, 'title')) {
                    $table->string('title', 191)->change();
                }
                if (Schema::hasColumn($tableName, 'cover_image_url')) {
                    $table->string('cover_image_url', 191)->nullable()->change();
                }
                if (Schema::hasColumn($tableName, 'meta_title')) {
                    $table->string('meta_title', 191)->nullable()->change();
                }
                if (Schema::hasColumn($tableName, 'meta_keywords')) {
                    $table->string('meta_keywords', 191)->nullable()->change();
                }
            });
        }
    }
};

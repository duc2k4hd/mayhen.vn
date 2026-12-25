<?php

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lượt AI đã dùng của kết quả bị xóa, để "xóa rồi tạo lại" không hoàn lượt. */
return new class extends Migration
{
    private const FOREIGN_KEYS = [['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade']];

    public function up(): void
    {
        // Lần chạy trước có thể đã tạo bảng rồi dừng ở bước gắn khóa ngoại (errno 150).
        if (! SafeMigrationHelper::shouldCreateTable('ai_usage_tombstones')) {
            return;
        }

        Schema::create('ai_usage_tombstones', function (Blueprint $table) {
            SafeMigrationHelper::useInnoDb($table);
            $table->id();
            SafeMigrationHelper::foreignColumn($table, 'user_id', 'users');
            $table->string('tool', 30);
            $table->timestamp('used_at');
            $table->index(['user_id', 'tool', 'used_at']);
            SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, self::FOREIGN_KEYS);
        });

        SafeMigrationHelper::attachMySqlForeignKeys('ai_usage_tombstones', self::FOREIGN_KEYS);
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_tombstones');
    }
};

<?php

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sổ dung lượng: mọi tệp tải lên cho một thiệp, kể cả tệp nằm trên R2. */
return new class extends Migration
{
    private const FOREIGN_KEYS = [['column' => 'invitation_id', 'parent' => 'invitations', 'onDelete' => 'cascade']];

    public function up(): void
    {
        // Lần chạy trước có thể đã tạo bảng rồi dừng ở bước gắn khóa ngoại (errno 150).
        if (! SafeMigrationHelper::shouldCreateTable('invitation_uploads')) {
            return;
        }

        Schema::create('invitation_uploads', function (Blueprint $table) {
            SafeMigrationHelper::useInnoDb($table);
            $table->id();
            SafeMigrationHelper::foreignColumn($table, 'invitation_id', 'invitations')->index();
            // Không đánh chỉ mục cột này: MyISAM/utf8mb4 giới hạn khóa 1000 byte; truy vấn lọc theo invitation_id.
            $table->string('path', 500);
            $table->string('url', 700);
            $table->unsignedBigInteger('bytes');
            $table->timestamp('created_at')->nullable();
            SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, self::FOREIGN_KEYS);
        });

        SafeMigrationHelper::attachMySqlForeignKeys('invitation_uploads', self::FOREIGN_KEYS);
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_uploads');
    }
};

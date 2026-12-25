<?php

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bản dịch máy cho phần chữ do chủ thiệp tự nhập. Sửa câu gốc thì mã băm đổi và câu mới được dịch lại. */
return new class extends Migration
{
    public function up(): void
    {
        if (! SafeMigrationHelper::shouldCreateTable('invitation_translations')) {
            return;
        }

        Schema::create('invitation_translations', function (Blueprint $table) {
            SafeMigrationHelper::useInnoDb($table);
            $table->id();
            $table->unsignedBigInteger('invitation_id');
            $table->string('locale', 5);
            $table->char('source_hash', 40);
            $table->text('source');
            $table->text('translation');
            $table->timestamps();
            $table->unique(['invitation_id', 'locale', 'source_hash'], 'invitation_translation_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_translations');
    }
};

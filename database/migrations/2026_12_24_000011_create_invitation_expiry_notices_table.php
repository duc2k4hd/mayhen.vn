<?php

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Mỗi mốc nhắc hết hạn chỉ gửi một lần cho mỗi hạn dùng; gia hạn (đổi expires_on) thì chu kỳ nhắc bắt đầu lại. */
return new class extends Migration
{
    public function up(): void
    {
        if (! SafeMigrationHelper::shouldCreateTable('invitation_expiry_notices')) {
            return;
        }

        Schema::create('invitation_expiry_notices', function (Blueprint $table) {
            SafeMigrationHelper::useInnoDb($table);
            $table->id();
            $table->unsignedBigInteger('invitation_id');
            $table->string('stage', 20);
            $table->date('expires_on');
            $table->timestamp('sent_at');
            $table->unique(['invitation_id', 'stage', 'expires_on'], 'expiry_notice_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_expiry_notices');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_mailboxes')) {
            Schema::create('admin_mailboxes', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 40)->unique();
                $table->string('label', 120);
                $table->string('email', 191)->unique();
                $table->string('display_name', 120)->nullable();
                $table->boolean('is_no_reply')->default(false);

                // Cấu hình kéo thư đến (IMAP)
                $table->string('imap_host', 191)->nullable();
                $table->unsignedSmallInteger('imap_port')->default(993);
                $table->string('imap_encryption', 16)->default('ssl');

                // Cấu hình gửi thư đi (SMTP)
                $table->string('smtp_host', 191)->nullable();
                $table->unsignedSmallInteger('smtp_port')->default(587);
                $table->string('smtp_encryption', 16)->default('tls');

                // Tài khoản đăng nhập & mật khẩu mã hóa
                $table->string('username', 191)->nullable();
                $table->text('password_encrypted')->nullable();
                $table->text('signature_html')->nullable();

                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('last_uid')->default(0);
                $table->timestamp('last_synced_at')->nullable();
                $table->string('last_sync_status', 32)->nullable();
                $table->text('last_sync_error')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('admin_mail_messages')) {
            Schema::create('admin_mail_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('mailbox_id')->index();
                $table->string('folder', 20)->default('inbox')->index();
                $table->string('direction', 16)->default('inbound');
                $table->unsignedBigInteger('imap_uid')->nullable();
                $table->string('message_id', 191)->nullable()->index();
                $table->string('in_reply_to', 191)->nullable();

                $table->string('from_name', 191)->nullable();
                $table->string('from_email', 191)->index();
                $table->json('to_emails')->nullable();
                $table->json('cc_emails')->nullable();
                $table->json('bcc_emails')->nullable();

                $table->string('subject', 500)->default('(Không có tiêu đề)');
                $table->string('snippet', 500)->nullable();
                $table->longText('body_text')->nullable();
                $table->longText('body_html')->nullable();
                $table->json('attachments_json')->nullable();

                $table->boolean('is_read')->default(false)->index();
                $table->boolean('is_starred')->default(false)->index();
                $table->unsignedBigInteger('sent_by_user_id')->nullable();
                $table->timestamp('received_at')->nullable()->index();
                $table->timestamps();

                $table->unique(['mailbox_id', 'folder', 'imap_uid'], 'admin_mail_messages_mailbox_folder_uid_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_mail_messages');
        Schema::dropIfExists('admin_mailboxes');
    }
};

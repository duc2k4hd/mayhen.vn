<?php

declare(strict_types=1);

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Khởi tạo 6 bảng cho ứng dụng Đếm Ngày Yêu "Chúng Mình" (/dem-ngay-yeu).
     * 1 cặp đôi chỉ gắn kết đúng 2 email duy nhất, đồng bộ dữ liệu thời gian thực giữa 2 tài khoản.
     */
    public function up(): void
    {
        SafeMigrationHelper::dropEmptyHalfCreatedTables([
            'love_notes',
            'love_moods',
            'love_wishes',
            'love_events',
            'love_memories',
            'love_couples',
        ]);

        if (SafeMigrationHelper::shouldCreateTable('love_couples')) {
            Schema::create('love_couples', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);

                $table->id();

                SafeMigrationHelper::foreignColumn($table, 'partner_one_user_id', 'users')->index();
                $table->string('partner_one_email', 190)->index();
                $table->string('partner_one_name', 80);
                $table->string('partner_one_nickname', 80)->nullable();
                $table->date('partner_one_birthday')->nullable();
                $table->string('partner_one_avatar', 255)->nullable();
                $table->string('partner_one_status', 140)->nullable();

                SafeMigrationHelper::foreignColumn($table, 'partner_two_user_id', 'users')->nullable()->index();
                $table->string('partner_two_email', 190)->nullable()->index();
                $table->string('partner_two_name', 80)->default('Người thương');
                $table->string('partner_two_nickname', 80)->nullable();
                $table->date('partner_two_birthday')->nullable();
                $table->string('partner_two_avatar', 255)->nullable();
                $table->string('partner_two_status', 140)->nullable();

                $table->string('invite_token', 64)->nullable()->unique();
                $table->string('invite_status', 20)->default('solo')->index();
                $table->timestamp('invited_at')->nullable();
                $table->timestamp('paired_at')->nullable();

                $table->date('start_date');
                $table->string('cover_photo_url', 255)->nullable();
                $table->string('polaroid_one_url', 255)->nullable();
                $table->string('polaroid_two_url', 255)->nullable();
                $table->string('today_moment_photo_url', 255)->nullable();
                $table->string('today_moment_caption', 255)->nullable();

                $table->text('love_note_content')->nullable();
                $table->string('love_note_author', 80)->nullable();

                $table->string('accent_theme', 24)->default('terracotta');
                $table->boolean('floating_hearts_enabled')->default(true);

                $table->unsignedSmallInteger('base_trips_count')->default(0);
                $table->unsignedInteger('base_photos_count')->default(0);
                $table->unsignedSmallInteger('base_dates_count')->default(0);

                $table->json('milestone_photos_json')->nullable();
                $table->json('settings_json')->nullable();

                $table->timestamps();

                $table->index(['partner_two_email', 'invite_status'], 'love_couples_p2_email_status_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'partner_one_user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                    ['column' => 'partner_two_user_id', 'parent' => 'users', 'onDelete' => 'set null'],
                ]);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('love_couples', [
                ['column' => 'partner_one_user_id', 'parent' => 'users', 'onDelete' => 'cascade', 'name' => 'fk_love_couples_p1_user'],
                ['column' => 'partner_two_user_id', 'parent' => 'users', 'onDelete' => 'set null', 'name' => 'fk_love_couples_p2_user'],
            ]);
        }

        if (SafeMigrationHelper::shouldCreateTable('love_memories')) {
            Schema::create('love_memories', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);

                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'love_couple_id', 'love_couples')->index();
                SafeMigrationHelper::foreignColumn($table, 'created_by_user_id', 'users')->nullable()->index();

                $table->string('title', 160);
                $table->date('memory_date')->index();
                $table->string('category', 24)->default('date')->index();
                $table->text('content');
                $table->string('photo_url', 255)->nullable();
                $table->json('hashtags_json')->nullable();
                $table->unsignedInteger('likes_count')->default(0);
                $table->json('liked_by_json')->nullable();
                $table->json('comments_json')->nullable();

                $table->timestamps();

                $table->index(['love_couple_id', 'memory_date'], 'love_memories_couple_date_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade'],
                    ['column' => 'created_by_user_id', 'parent' => 'users', 'onDelete' => 'set null'],
                ]);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('love_memories', [
                ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade', 'name' => 'fk_love_memories_couple'],
                ['column' => 'created_by_user_id', 'parent' => 'users', 'onDelete' => 'set null', 'name' => 'fk_love_memories_creator'],
            ]);
        }

        if (SafeMigrationHelper::shouldCreateTable('love_events')) {
            Schema::create('love_events', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);

                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'love_couple_id', 'love_couples')->index();

                $table->string('title', 140);
                $table->date('event_date')->index();
                $table->boolean('is_recurring')->default(false);
                $table->string('theme_tone', 20)->default('blush');
                $table->string('note', 255)->nullable();

                $table->timestamps();

                $table->index(['love_couple_id', 'event_date'], 'love_events_couple_date_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade'],
                ]);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('love_events', [
                ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade', 'name' => 'fk_love_events_couple'],
            ]);
        }

        if (SafeMigrationHelper::shouldCreateTable('love_wishes')) {
            Schema::create('love_wishes', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);

                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'love_couple_id', 'love_couples')->index();

                $table->string('title', 160);
                $table->string('plan_note', 120)->nullable();
                $table->boolean('is_completed')->default(false)->index();
                $table->date('completed_at')->nullable();
                $table->string('photo_url', 255)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);

                $table->timestamps();

                $table->index(['love_couple_id', 'is_completed', 'sort_order'], 'love_wishes_couple_order_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade'],
                ]);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('love_wishes', [
                ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade', 'name' => 'fk_love_wishes_couple'],
            ]);
        }

        if (SafeMigrationHelper::shouldCreateTable('love_moods')) {
            Schema::create('love_moods', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);

                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'love_couple_id', 'love_couples')->index();

                $table->unsignedTinyInteger('user_slot')->default(1);
                $table->date('mood_date');
                $table->unsignedTinyInteger('score')->default(4);
                $table->string('mood_label', 60);
                $table->string('note', 200)->nullable();

                $table->timestamps();

                $table->unique(['love_couple_id', 'user_slot', 'mood_date'], 'love_moods_couple_slot_date_unique');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade'],
                ]);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('love_moods', [
                ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade', 'name' => 'fk_love_moods_couple'],
            ]);
        }

        if (SafeMigrationHelper::shouldCreateTable('love_notes')) {
            Schema::create('love_notes', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);

                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'love_couple_id', 'love_couples')->index();
                SafeMigrationHelper::foreignColumn($table, 'sender_user_id', 'users')->nullable()->index();

                $table->string('sender_name', 80);
                $table->string('type', 20)->default('note')->index();
                $table->string('message', 500);
                $table->boolean('is_read')->default(false)->index();

                $table->timestamps();

                $table->index(['love_couple_id', 'created_at'], 'love_notes_couple_created_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade'],
                    ['column' => 'sender_user_id', 'parent' => 'users', 'onDelete' => 'set null'],
                ]);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('love_notes', [
                ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade', 'name' => 'fk_love_notes_couple'],
                ['column' => 'sender_user_id', 'parent' => 'users', 'onDelete' => 'set null', 'name' => 'fk_love_notes_sender'],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('love_notes');
        Schema::dropIfExists('love_moods');
        Schema::dropIfExists('love_wishes');
        Schema::dropIfExists('love_events');
        Schema::dropIfExists('love_memories');
        Schema::dropIfExists('love_couples');
    }
};

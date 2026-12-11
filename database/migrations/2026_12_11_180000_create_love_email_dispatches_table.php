<?php

declare(strict_types=1);

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SafeMigrationHelper::dropEmptyHalfCreatedTables(['love_email_dispatches']);

        if (SafeMigrationHelper::shouldCreateTable('love_email_dispatches')) {
            Schema::create('love_email_dispatches', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);

                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'love_couple_id', 'love_couples');
                $table->string('category', 40);
                $table->string('dispatch_key', 140);
                $table->string('recipient_email', 190);
                $table->timestamp('sent_at');
                $table->timestamps();

                $table->unique(['love_couple_id', 'dispatch_key'], 'love_email_dispatches_couple_key_unique');
                $table->index(['love_couple_id', 'category', 'sent_at'], 'love_email_dispatches_couple_cat_sent_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade'],
                ]);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('love_email_dispatches', [
                ['column' => 'love_couple_id', 'parent' => 'love_couples', 'onDelete' => 'cascade', 'name' => 'fk_love_email_dispatches_couple'],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('love_email_dispatches');
    }
};

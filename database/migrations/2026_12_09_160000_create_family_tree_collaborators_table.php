<?php

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SafeMigrationHelper::dropEmptyHalfCreatedTables(['family_tree_collaborators']);

        if (SafeMigrationHelper::shouldCreateTable('family_tree_collaborators')) {
            Schema::create('family_tree_collaborators', function (Blueprint $table): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'family_tree_id', 'family_trees')->index();
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->nullable()->index();
                $table->string('invited_email', 190)->index();
                $table->string('invited_phone', 30)->nullable()->index();
                $table->string('relation_note', 100)->nullable();
                $table->string('permission', 20)->default('view');
                SafeMigrationHelper::foreignColumn($table, 'invited_by', 'users')->nullable();
                $table->timestamps();

                $table->unique(['family_tree_id', 'invited_email'], 'ft_collab_tree_email_unique');
                $table->index(['family_tree_id', 'user_id'], 'ft_collab_tree_user_idx');
                $table->index(['user_id', 'permission'], 'ft_collab_user_perm_idx');

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, [
                    ['column' => 'family_tree_id', 'parent' => 'family_trees', 'onDelete' => 'cascade'],
                    ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                    ['column' => 'invited_by', 'parent' => 'users', 'onDelete' => 'null'],
                ]);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('family_tree_collaborators', [
                ['column' => 'family_tree_id', 'parent' => 'family_trees', 'onDelete' => 'cascade'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                ['column' => 'invited_by', 'parent' => 'users', 'onDelete' => 'null'],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('family_tree_collaborators');
    }
};

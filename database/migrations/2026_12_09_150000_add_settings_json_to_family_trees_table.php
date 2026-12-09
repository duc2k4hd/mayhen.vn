<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('family_trees') && ! Schema::hasColumn('family_trees', 'settings_json')) {
            Schema::table('family_trees', function (Blueprint $table): void {
                $table->longText('settings_json')->nullable()->after('members_json');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('family_trees') && Schema::hasColumn('family_trees', 'settings_json')) {
            Schema::table('family_trees', function (Blueprint $table): void {
                $table->dropColumn('settings_json');
            });
        }
    }
};

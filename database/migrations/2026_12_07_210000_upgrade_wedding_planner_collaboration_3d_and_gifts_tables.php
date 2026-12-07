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
        SafeMigrationHelper::dropEmptyHalfCreatedTables([
            'wedding_project_gifts',
        ]);

        if (Schema::hasTable('wedding_projects')) {
            Schema::table('wedding_projects', function (Blueprint $table): void {
                if (! Schema::hasColumn('wedding_projects', 'co_planner_user_id')) {
                    $table->unsignedBigInteger('co_planner_user_id')->nullable()->index()->after('user_id');
                }
                if (! Schema::hasColumn('wedding_projects', 'co_planner_role')) {
                    $table->string('co_planner_role', 30)->default('partner')->after('co_planner_user_id');
                }
                if (! Schema::hasColumn('wedding_projects', 'co_planner_joined_at')) {
                    $table->timestamp('co_planner_joined_at')->nullable()->after('co_planner_role');
                }
                if (! Schema::hasColumn('wedding_projects', 'invite_token')) {
                    $table->string('invite_token', 64)->nullable()->unique()->after('slug');
                }
                if (! Schema::hasColumn('wedding_projects', 'public_share_token')) {
                    $table->string('public_share_token', 64)->nullable()->unique()->after('invite_token');
                }
                if (! Schema::hasColumn('wedding_projects', 'public_share_enabled')) {
                    $table->boolean('public_share_enabled')->default(true)->after('public_share_token');
                }
                if (! Schema::hasColumn('wedding_projects', 'hall_theme')) {
                    $table->string('hall_theme', 40)->default('royal_champagne')->after('wedding_style');
                }
                if (! Schema::hasColumn('wedding_projects', 'venue_name')) {
                    $table->string('venue_name', 180)->nullable()->after('hall_theme');
                }
                if (! Schema::hasColumn('wedding_projects', 'venue_address')) {
                    $table->string('venue_address', 255)->nullable()->after('venue_name');
                }
                if (! Schema::hasColumn('wedding_projects', 'ceremony_dates_json')) {
                    $table->json('ceremony_dates_json')->nullable()->after('candidates_json');
                }
                if (! Schema::hasColumn('wedding_projects', 'guests_pool_json')) {
                    $table->json('guests_pool_json')->nullable()->after('floorplan_json');
                }
                if (! Schema::hasColumn('wedding_projects', 'crew_roles_json')) {
                    $table->json('crew_roles_json')->nullable()->after('guests_pool_json');
                }
                if (! Schema::hasColumn('wedding_projects', 'last_updated_by_name')) {
                    $table->string('last_updated_by_name', 120)->nullable()->after('ceremony_notes');
                }
            });
        }

        if (SafeMigrationHelper::shouldCreateTable('wedding_project_gifts')) {
            $giftForeignKeys = [
                ['column' => 'wedding_project_id', 'parent' => 'wedding_projects', 'onDelete' => 'cascade'],
            ];

            Schema::create('wedding_project_gifts', function (Blueprint $table) use ($giftForeignKeys): void {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'wedding_project_id', 'wedding_projects')->index();
                $table->string('guest_name', 140);
                $table->string('side', 20)->default('joint');
                $table->string('group_name', 60)->default('Bạn bè');
                $table->string('gift_type', 20)->default('cash');
                $table->unsignedBigInteger('amount_vnd')->default(0);
                $table->decimal('gold_chi', 6, 2)->default(0);
                $table->string('reciprocation_note', 255)->nullable();
                $table->boolean('thanked')->default(false);
                $table->string('source_ref', 80)->nullable()->index();
                $table->timestamps();

                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $giftForeignKeys);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('wedding_project_gifts', $giftForeignKeys);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wedding_project_gifts');

        if (Schema::hasTable('wedding_projects')) {
            $dropCols = array_values(array_filter([
                'co_planner_user_id',
                'co_planner_role',
                'co_planner_joined_at',
                'invite_token',
                'public_share_token',
                'public_share_enabled',
                'hall_theme',
                'venue_name',
                'venue_address',
                'ceremony_dates_json',
                'guests_pool_json',
                'crew_roles_json',
                'last_updated_by_name',
            ], static fn (string $c): bool => Schema::hasColumn('wedding_projects', $c)));

            if ($dropCols !== []) {
                Schema::table('wedding_projects', function (Blueprint $table) use ($dropCols): void {
                    $table->dropColumn($dropCols);
                });
            }
        }
    }
};

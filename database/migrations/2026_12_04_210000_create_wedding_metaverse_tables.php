<?php

use App\Support\SafeMigrationHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        SafeMigrationHelper::dropEmptyHalfCreatedTables([
            'metaverse_audit_logs',
            'metaverse_timeline_items',
            'metaverse_seats',
            'metaverse_table_mappings',
            'metaverse_participants',
            'metaverse_access_codes',
            'metaverse_events',
            'metaverse_venues',
        ]);

        if (SafeMigrationHelper::shouldCreateTable('metaverse_venues')) {
            Schema::create('metaverse_venues', function (Blueprint $table) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->string('slug', 100)->unique();
                $table->string('name', 160);
                $table->string('version', 20)->default('1.0.0');
                $table->text('description')->nullable();
                $table->string('thumbnail_url', 500)->nullable();
                $table->json('asset_manifest_json');
                $table->json('slot_blueprint_json');
                $table->json('default_schedule_json');
                $table->unsignedSmallInteger('max_official_tables')->default(16);
                $table->unsignedSmallInteger('max_instance_capacity')->default(300);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (SafeMigrationHelper::shouldCreateTable('metaverse_events')) {
            $eventFks = [
                ['column' => 'invitation_id', 'parent' => 'invitations', 'onDelete' => 'cascade'],
                ['column' => 'wedding_id', 'parent' => 'weddings', 'onDelete' => 'cascade'],
                ['column' => 'owner_user_id', 'parent' => 'users', 'onDelete' => 'cascade'],
                ['column' => 'venue_id', 'parent' => 'metaverse_venues', 'onDelete' => 'restrict'],
            ];

            Schema::create('metaverse_events', function (Blueprint $table) use ($eventFks) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->char('uuid', 36)->unique();
                SafeMigrationHelper::foreignColumn($table, 'invitation_id', 'invitations')->unique();
                SafeMigrationHelper::foreignColumn($table, 'wedding_id', 'weddings');
                SafeMigrationHelper::foreignColumn($table, 'owner_user_id', 'users');
                SafeMigrationHelper::foreignColumn($table, 'venue_id', 'metaverse_venues')->index();
                $table->string('slug', 150)->unique();
                $table->string('status', 20)->default('draft')->index();
                $table->string('timezone', 64)->default('Asia/Ho_Chi_Minh');
                $table->date('wedding_date')->index();
                $table->timestamp('opens_at')->index();
                $table->timestamp('ending_starts_at');
                $table->timestamp('closes_at')->index();
                $table->timestamp('activated_at')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->json('hydrated_snapshot_json');
                $table->json('custom_overrides_json')->nullable();
                $table->json('customized_fields_json')->nullable();
                $table->json('settings_json');
                $table->string('idempotency_key', 64)->nullable()->unique();
                $table->timestamp('last_synced_from_invitation_at')->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->index(['wedding_id', 'status']);
                $table->index(['owner_user_id', 'status']);
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $eventFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('metaverse_events', $eventFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('metaverse_access_codes')) {
            $codeFks = [
                ['column' => 'metaverse_event_id', 'parent' => 'metaverse_events', 'onDelete' => 'cascade'],
                ['column' => 'guest_id', 'parent' => 'guests', 'onDelete' => 'null'],
                ['column' => 'created_by', 'parent' => 'users', 'onDelete' => 'null'],
            ];

            Schema::create('metaverse_access_codes', function (Blueprint $table) use ($codeFks) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'metaverse_event_id', 'metaverse_events');
                $table->string('code_type', 24)->index();
                $table->char('code_hash', 64);
                $table->string('code_preview', 32)->nullable();
                SafeMigrationHelper::foreignColumn($table, 'guest_id', 'guests')->nullable()->index();
                $table->string('label', 120)->nullable();
                $table->string('role_granted', 24)->default('guest');
                $table->boolean('grants_vip')->default(false);
                $table->unsignedInteger('max_uses')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('revoked_at')->nullable()->index();
                SafeMigrationHelper::foreignColumn($table, 'created_by', 'users')->nullable()->index();
                $table->timestamps();

                $table->unique(['metaverse_event_id', 'code_hash'], 'mv_codes_event_hash_unique');
                $table->index(['metaverse_event_id', 'code_type']);
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $codeFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('metaverse_access_codes', $codeFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('metaverse_participants')) {
            $participantFks = [
                ['column' => 'metaverse_event_id', 'parent' => 'metaverse_events', 'onDelete' => 'cascade'],
                ['column' => 'guest_id', 'parent' => 'guests', 'onDelete' => 'null'],
                ['column' => 'user_id', 'parent' => 'users', 'onDelete' => 'null'],
                ['column' => 'access_code_id', 'parent' => 'metaverse_access_codes', 'onDelete' => 'null'],
            ];

            Schema::create('metaverse_participants', function (Blueprint $table) use ($participantFks) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                $table->char('participant_uuid', 36)->unique();
                SafeMigrationHelper::foreignColumn($table, 'metaverse_event_id', 'metaverse_events');
                SafeMigrationHelper::foreignColumn($table, 'guest_id', 'guests')->nullable();
                SafeMigrationHelper::foreignColumn($table, 'user_id', 'users')->nullable()->index();
                SafeMigrationHelper::foreignColumn($table, 'access_code_id', 'metaverse_access_codes')->nullable()->index();
                $table->string('session_id', 64)->nullable()->index();
                $table->string('display_name', 80);
                $table->string('role', 24)->default('guest')->index();
                $table->boolean('is_vip')->default(false)->index();
                $table->string('avatar_id', 64)->default('gentleman_vest_navy');
                $table->json('avatar_config_json')->nullable();
                $table->string('preferred_quality', 20)->default('auto');
                $table->char('refresh_token_hash', 64)->nullable()->index();
                $table->string('last_instance_id', 64)->default('main-0');
                $table->string('last_zone_id', 40)->nullable();
                $table->json('last_position_json')->nullable();
                $table->boolean('is_muted_by_host')->default(false);
                $table->timestamp('banned_at')->nullable()->index();
                $table->string('ban_reason', 255)->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();

                $table->index(['metaverse_event_id', 'guest_id']);
                $table->index(['metaverse_event_id', 'role']);
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $participantFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('metaverse_participants', $participantFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('metaverse_table_mappings')) {
            $mappingFks = [
                ['column' => 'metaverse_event_id', 'parent' => 'metaverse_events', 'onDelete' => 'cascade'],
                ['column' => 'wedding_table_id', 'parent' => 'wedding_tables', 'onDelete' => 'null'],
            ];

            Schema::create('metaverse_table_mappings', function (Blueprint $table) use ($mappingFks) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'metaverse_event_id', 'metaverse_events');
                SafeMigrationHelper::foreignColumn($table, 'wedding_table_id', 'wedding_tables')->nullable();
                $table->string('venue_slot_key', 40);
                $table->string('display_name', 100);
                $table->string('table_type', 24)->default('standard')->index();
                $table->unsignedSmallInteger('capacity')->default(10);
                $table->decimal('pos_x', 8, 3)->default(0);
                $table->decimal('pos_y', 8, 3)->default(0);
                $table->decimal('pos_z', 8, 3)->default(0);
                $table->decimal('rotation_y', 8, 3)->default(0);
                $table->string('zone_id', 40)->default('banquet_hall');
                $table->string('access_rule', 24)->default('open');
                $table->boolean('is_official')->default(true);
                $table->timestamps();

                $table->unique(['metaverse_event_id', 'venue_slot_key'], 'mv_table_map_slot_unique');
                $table->index(['metaverse_event_id', 'wedding_table_id'], 'mv_table_map_wedding_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $mappingFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('metaverse_table_mappings', $mappingFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('metaverse_seats')) {
            $seatFks = [
                ['column' => 'metaverse_event_id', 'parent' => 'metaverse_events', 'onDelete' => 'cascade'],
                ['column' => 'table_mapping_id', 'parent' => 'metaverse_table_mappings', 'onDelete' => 'cascade'],
                ['column' => 'assigned_guest_id', 'parent' => 'guests', 'onDelete' => 'null'],
            ];

            Schema::create('metaverse_seats', function (Blueprint $table) use ($seatFks) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'metaverse_event_id', 'metaverse_events');
                SafeMigrationHelper::foreignColumn($table, 'table_mapping_id', 'metaverse_table_mappings');
                $table->unsignedTinyInteger('seat_index');
                $table->decimal('world_x', 8, 3)->default(0);
                $table->decimal('world_y', 8, 3)->default(0);
                $table->decimal('world_z', 8, 3)->default(0);
                $table->decimal('facing_yaw', 8, 3)->default(0);
                SafeMigrationHelper::foreignColumn($table, 'assigned_guest_id', 'guests')->nullable();
                $table->unsignedTinyInteger('assigned_guest_slot')->default(1);
                $table->boolean('is_vip_seat')->default(false)->index();
                $table->timestamps();

                $table->unique(['table_mapping_id', 'seat_index'], 'mv_seat_table_idx_unique');
                $table->index(['metaverse_event_id', 'assigned_guest_id'], 'mv_seat_event_guest_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $seatFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('metaverse_seats', $seatFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('metaverse_timeline_items')) {
            $timelineFks = [
                ['column' => 'metaverse_event_id', 'parent' => 'metaverse_events', 'onDelete' => 'cascade'],
            ];

            Schema::create('metaverse_timeline_items', function (Blueprint $table) use ($timelineFks) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'metaverse_event_id', 'metaverse_events');
                $table->string('title', 160);
                $table->string('activity_type', 40)->index();
                $table->tinyInteger('day_offset')->default(0);
                $table->timestamp('starts_at')->index();
                $table->timestamp('ends_at')->index();
                $table->unsignedTinyInteger('priority')->default(50);
                $table->json('trigger_condition_json')->nullable();
                $table->json('npc_script_json')->nullable();
                $table->string('lighting_preset', 40)->default('daylight');
                $table->json('audio_cue_json')->nullable();
                $table->string('animation_cue', 64)->nullable();
                $table->unsignedSmallInteger('transition_sec')->default(8);
                $table->json('affected_zones_json')->nullable();
                $table->string('interrupt_policy', 32)->default('yield_to_livestream');
                $table->unsignedSmallInteger('display_order')->default(0);
                $table->string('execution_state', 20)->default('pending')->index();
                $table->timestamp('last_executed_at')->nullable();
                $table->timestamps();

                $table->index(['metaverse_event_id', 'starts_at', 'priority'], 'mv_timeline_eval_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $timelineFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('metaverse_timeline_items', $timelineFks);
        }

        if (SafeMigrationHelper::shouldCreateTable('metaverse_audit_logs')) {
            $auditFks = [
                ['column' => 'metaverse_event_id', 'parent' => 'metaverse_events', 'onDelete' => 'cascade'],
            ];

            Schema::create('metaverse_audit_logs', function (Blueprint $table) use ($auditFks) {
                SafeMigrationHelper::useInnoDb($table);
                $table->id();
                SafeMigrationHelper::foreignColumn($table, 'metaverse_event_id', 'metaverse_events');
                $table->string('actor_type', 24)->default('host');
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('action', 80)->index();
                $table->string('target_type', 50)->nullable();
                $table->string('target_id', 64)->nullable();
                $table->text('description')->nullable();
                $table->json('metadata_json')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['metaverse_event_id', 'created_at'], 'mv_audit_event_time_idx');
                SafeMigrationHelper::addInlineForeignKeysForNonMySql($table, $auditFks);
            });

            SafeMigrationHelper::attachMySqlForeignKeys('metaverse_audit_logs', $auditFks);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('metaverse_audit_logs');
        Schema::dropIfExists('metaverse_timeline_items');
        Schema::dropIfExists('metaverse_seats');
        Schema::dropIfExists('metaverse_table_mappings');
        Schema::dropIfExists('metaverse_participants');
        Schema::dropIfExists('metaverse_access_codes');
        Schema::dropIfExists('metaverse_events');
        Schema::dropIfExists('metaverse_venues');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'community_province_code')) {
                $table->string('community_province_code', 64)->nullable()->after('avatar');
            }
            if (! Schema::hasColumn('users', 'community_latitude')) {
                $table->decimal('community_latitude', 10, 7)->nullable()->after('community_province_code');
            }
            if (! Schema::hasColumn('users', 'community_longitude')) {
                $table->decimal('community_longitude', 10, 7)->nullable()->after('community_latitude');
            }
            if (! Schema::hasColumn('users', 'community_radius_km')) {
                $table->unsignedSmallInteger('community_radius_km')->default(50)->after('community_longitude');
            }
            if (! Schema::hasColumn('users', 'community_location_source')) {
                $table->string('community_location_source', 20)->nullable()->after('community_radius_km');
            }
            if (! Schema::hasColumn('users', 'community_location_device_hash')) {
                $table->string('community_location_device_hash', 64)->nullable()->after('community_location_source');
            }
            if (! Schema::hasColumn('users', 'community_location_updated_at')) {
                $table->timestamp('community_location_updated_at')->nullable()->after('community_location_device_hash');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $cols = [
                'community_province_code',
                'community_latitude',
                'community_longitude',
                'community_radius_km',
                'community_location_source',
                'community_location_device_hash',
                'community_location_updated_at',
            ];
            $existing = array_values(array_filter($cols, static fn (string $c): bool => Schema::hasColumn('users', $c)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};

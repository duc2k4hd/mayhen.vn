<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('wedding_slideshows')) {
            // Nếu lần chạy trước bị lỗi ở bước thêm khóa ngoại (MySQL non-transactional DDL),
            // dọn bảng rỗng bị tạo dở để chạy lại sạch sẽ.
            if (! DB::table('wedding_slideshows')->exists()) {
                Schema::dropIfExists('wedding_slideshows');
            } else {
                return;
            }
        }

        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();
        $isMySqlFamily = in_array($driver, ['mysql', 'mariadb'], true);

        if (! $isMySqlFamily) {
            Schema::create('wedding_slideshows', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('invitation_id')->unique()->constrained('invitations')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $this->defineSharedColumns($table);
            });

            return;
        }

        $invMeta = $this->inspectParentColumn('invitations', 'id');
        $userMeta = $this->inspectParentColumn('users', 'id');
        $targetEngine = $invMeta['engine'] === 'InnoDB' ? 'InnoDB' : null;

        Schema::create('wedding_slideshows', function (Blueprint $table) use ($invMeta, $userMeta, $targetEngine): void {
            if ($targetEngine !== null) {
                $table->engine = $targetEngine;
            }

            $table->id();
            $this->addMatchingIntColumn($table, 'invitation_id', $invMeta)->unique();
            $this->addMatchingIntColumn($table, 'user_id', $userMeta)->nullable();
            $this->defineSharedColumns($table);
        });

        // Gắn khóa ngoại tách riêng cho MySQL/MariaDB để tương thích cả hosting có MyISAM hoặc INT/BIGINT khác chuẩn
        if ($targetEngine === 'InnoDB' && $invMeta['engine'] === 'InnoDB') {
            try {
                Schema::table('wedding_slideshows', function (Blueprint $table): void {
                    $table->foreign('invitation_id')
                        ->references('id')
                        ->on('invitations')
                        ->cascadeOnDelete();
                });
            } catch (Throwable) {
                // Giữ unique index trên invitation_id khi engine/charset bảng cha không hỗ trợ FK
            }
        }

        if ($targetEngine === 'InnoDB' && $userMeta['engine'] === 'InnoDB') {
            try {
                Schema::table('wedding_slideshows', function (Blueprint $table): void {
                    $table->foreign('user_id')
                        ->references('id')
                        ->on('users')
                        ->nullOnDelete();
                });
            } catch (Throwable) {
                // Giữ index trên user_id nếu bảng users không tương thích FK
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wedding_slideshows');
    }

    protected function defineSharedColumns(Blueprint $table): void
    {
        $table->string('template_key', 64)->default('dinh-menh-co-em');
        $table->string('title', 180)->nullable();
        $table->boolean('is_published')->default(true);
        $table->string('music_url', 500)->nullable();
        $table->unsignedTinyInteger('music_volume')->default(70);
        $table->boolean('loop_mode')->default(true);
        $table->unsignedInteger('slide_duration_ms')->default(6500);
        $table->string('transition_style', 32)->default('cinematic');
        $table->json('theme_config')->nullable();
        $table->longText('slides_json')->nullable();
        $table->unsignedInteger('view_count')->default(0);
        $table->timestamps();

        $table->index(['user_id', 'updated_at']);
        $table->index('template_key');
    }

    /**
     * Đọc đúng kiểu dữ liệu (INT vs BIGINT, UNSIGNED vs SIGNED) và Engine (InnoDB vs MyISAM) của cột khóa chính bảng cha trên MySQL.
     *
     * @return array{data_type: string, is_unsigned: bool, engine: string}
     */
    protected function inspectParentColumn(string $tableName, string $columnName): array
    {
        $prefixedTable = Schema::getConnection()->getTablePrefix().$tableName;
        $dbName = (string) Schema::getConnection()->getDatabaseName();

        try {
            $tableInfo = DB::selectOne(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? LIMIT 1',
                [$dbName, $prefixedTable]
            );
            $colInfo = DB::selectOne(
                'SELECT DATA_TYPE, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
                [$dbName, $prefixedTable, $columnName]
            );

            $dataType = strtolower((string) ($colInfo->DATA_TYPE ?? 'bigint'));
            $columnType = strtolower((string) ($colInfo->COLUMN_TYPE ?? 'bigint unsigned'));

            return [
                'data_type' => $dataType,
                'is_unsigned' => str_contains($columnType, 'unsigned'),
                'engine' => (string) ($tableInfo->ENGINE ?? 'InnoDB'),
            ];
        } catch (Throwable) {
            return [
                'data_type' => 'bigint',
                'is_unsigned' => true,
                'engine' => 'InnoDB',
            ];
        }
    }

    /**
     * @param  array{data_type: string, is_unsigned: bool, engine: string}  $meta
     */
    protected function addMatchingIntColumn(Blueprint $table, string $column, array $meta): ColumnDefinition
    {
        $isBigInt = str_contains($meta['data_type'], 'bigint');

        if ($isBigInt) {
            return $meta['is_unsigned']
                ? $table->unsignedBigInteger($column)
                : $table->bigInteger($column);
        }

        return $meta['is_unsigned']
            ? $table->unsignedInteger($column)
            : $table->integer($column);
    }
};

<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Hỗ trợ chạy Migration an toàn trên mọi môi trường (SQLite, MySQL 8, MariaDB & Hosting cPanel).
 *
 * Giải quyết triệt để lỗi MySQL errno 150 ("Foreign key constraint is incorrectly formed"):
 * 1. Dọn dẹp an toàn các bảng rỗng bị tạo dở từ lần chạy migrate thất bại trước đó (MySQL non-transactional DDL).
 * 2. Tự động đọc kiểu cột (INT vs BIGINT, UNSIGNED vs SIGNED) và Engine (InnoDB vs MyISAM) của bảng cha.
 * 3. Ép các bảng mới dùng InnoDB và gắn Foreign Key tách bước có phòng vệ cho MySQL/MariaDB,
 *    đồng thời giữ nguyên 100% ràng buộc khóa ngoại chuẩn trên SQLite/PostgreSQL.
 */
final class SafeMigrationHelper
{
    /**
     * @var array<string, array{data_type: string, is_unsigned: bool, engine: string, exists: bool}>
     */
    private static array $columnMetaCache = [];

    public static function isMySqlFamily(): bool
    {
        return in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    public static function clearCache(): void
    {
        self::$columnMetaCache = [];
    }

    /**
     * Dọn dẹp danh sách các bảng RỖNG bị tạo dở trong thứ tự ngược (bảng con trước, bảng cha sau).
     * Tuyệt đối KHÔNG bao giờ xóa bảng đã có dữ liệu thật.
     *
     * @param  list<string>  $tablesInReverseOrder
     */
    public static function dropEmptyHalfCreatedTables(array $tablesInReverseOrder): void
    {
        $hasAnyEmpty = false;
        foreach ($tablesInReverseOrder as $tableName) {
            if (Schema::hasTable($tableName) && ! DB::table($tableName)->exists()) {
                $hasAnyEmpty = true;
                break;
            }
        }

        if (! $hasAnyEmpty) {
            return;
        }

        foreach ($tablesInReverseOrder as $tableName) {
            if (Schema::hasTable($tableName) && ! DB::table($tableName)->exists()) {
                try {
                    Schema::dropIfExists($tableName);
                } catch (Throwable) {
                    // Nếu còn ràng buộc từ bảng đã có dữ liệu khác thì giữ nguyên an toàn
                }
            }
        }

        self::clearCache();
    }

    /**
     * Đảm bảo bảng đích sẵn sàng để tạo mới:
     * - Trả về true nếu bảng chưa tồn tại (hoặc là bảng rỗng đã được dọn sạch).
     * - Trả về false nếu bảng đã tồn tại và có dữ liệu thật (bỏ qua tạo lại để bảo toàn dữ liệu).
     */
    public static function shouldCreateTable(string $tableName): bool
    {
        if (! Schema::hasTable($tableName)) {
            return true;
        }

        if (! DB::table($tableName)->exists()) {
            try {
                Schema::dropIfExists($tableName);
                self::clearCache();

                return true;
            } catch (Throwable) {
                return false;
            }
        }

        return false;
    }

    /**
     * Cấu hình Engine InnoDB chuẩn cho bảng mới trên MySQL/MariaDB.
     */
    public static function useInnoDb(Blueprint $table): void
    {
        if (self::isMySqlFamily()) {
            $table->engine = 'InnoDB';
        }
    }

    /**
     * Tạo cột khóa ngoại khớp tuyệt đối kiểu dữ liệu (INT/BIGINT, UNSIGNED/SIGNED) với cột khóa chính của bảng cha.
     * - Trên SQLite/PostgreSQL: tạo unsignedBigInteger chuẩn.
     * - Trên MySQL/MariaDB: tự soi information_schema để khớp 100% với bảng cha hiện có trên server.
     */
    public static function foreignColumn(
        Blueprint $table,
        string $column,
        string $parentTable,
        string $parentColumn = 'id'
    ): ColumnDefinition {
        if (! self::isMySqlFamily()) {
            return $table->unsignedBigInteger($column);
        }

        $meta = self::inspectParentColumn($parentTable, $parentColumn);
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

    /**
     * Khai báo khóa ngoại inline CHỈ dành cho SQLite/PostgreSQL (vì SQLite không hỗ trợ ALTER TABLE ADD FOREIGN KEY).
     * Trên MySQL/MariaDB bỏ qua bước inline để gắn an toàn ở bước attachForeignKeys() ngay sau Schema::create().
     *
     * @param  list<array{column: string, parent: string, onDelete?: string, parentColumn?: string, name?: string}>  $foreignKeys
     */
    public static function addInlineForeignKeysForNonMySql(Blueprint $table, array $foreignKeys): void
    {
        if (self::isMySqlFamily()) {
            return;
        }

        foreach ($foreignKeys as $fk) {
            $column = $fk['column'];
            $parent = $fk['parent'];
            $parentColumn = $fk['parentColumn'] ?? 'id';
            $onDelete = $fk['onDelete'] ?? 'cascade';
            $name = $fk['name'] ?? null;

            $constraint = $table->foreign($column, $name)->references($parentColumn)->on($parent);
            match ($onDelete) {
                'cascade' => $constraint->cascadeOnDelete(),
                'null', 'set null' => $constraint->nullOnDelete(),
                'restrict' => $constraint->restrictOnDelete(),
                default => null,
            };
        }
    }

    /**
     * Gắn các ràng buộc khóa ngoại sau khi CREATE TABLE trên MySQL/MariaDB.
     * Chỉ gắn khi bảng cha tồn tại và dùng InnoDB; nếu hosting dùng MyISAM hoặc bảng cha lệch charset/engine,
     * vẫn giữ index trên cột khóa ngoại mà không làm sập tiến trình migrate.
     *
     * @param  list<array{column: string, parent: string, onDelete?: string, parentColumn?: string, name?: string}>  $foreignKeys
     */
    public static function attachMySqlForeignKeys(string $tableName, array $foreignKeys): void
    {
        if (! self::isMySqlFamily() || ! Schema::hasTable($tableName)) {
            return;
        }

        // Xóa cache cũ của chính bảng vừa tạo (đặc biệt quan trọng cho khóa ngoại tự tham chiếu như parent_id)
        self::forgetTableCache($tableName);

        $childMeta = self::inspectParentColumn($tableName, 'id');
        if (! $childMeta['exists'] || strcasecmp($childMeta['engine'], 'InnoDB') !== 0) {
            return;
        }

        foreach ($foreignKeys as $fk) {
            $column = $fk['column'];
            $parent = $fk['parent'];
            $parentColumn = $fk['parentColumn'] ?? 'id';
            $onDelete = $fk['onDelete'] ?? 'cascade';
            $name = $fk['name'] ?? null;

            $parentMeta = self::inspectParentColumn($parent, $parentColumn);
            if (! $parentMeta['exists'] || strcasecmp($parentMeta['engine'], 'InnoDB') !== 0) {
                self::ensureColumnIndex($tableName, $column);

                continue;
            }

            try {
                Schema::table($tableName, static function (Blueprint $table) use ($column, $parent, $parentColumn, $onDelete, $name): void {
                    $constraint = $table->foreign($column, $name)->references($parentColumn)->on($parent);
                    match ($onDelete) {
                        'cascade' => $constraint->cascadeOnDelete(),
                        'null', 'set null' => $constraint->nullOnDelete(),
                        'restrict' => $constraint->restrictOnDelete(),
                        default => null,
                    };
                });
            } catch (Throwable) {
                // Phòng vệ cho môi trường MySQL/MariaDB không tương thích ràng buộc FK (đảm bảo vẫn có index tra cứu)
                self::ensureColumnIndex($tableName, $column);
            }
        }
    }

    /**
     * @return array{data_type: string, is_unsigned: bool, engine: string, exists: bool}
     */
    public static function inspectParentColumn(string $tableName, string $columnName = 'id'): array
    {
        $cacheKey = $tableName.'.'.$columnName;
        if (isset(self::$columnMetaCache[$cacheKey])) {
            return self::$columnMetaCache[$cacheKey];
        }

        if (! self::isMySqlFamily()) {
            return self::$columnMetaCache[$cacheKey] = [
                'data_type' => 'bigint',
                'is_unsigned' => true,
                'engine' => 'InnoDB',
                'exists' => Schema::hasTable($tableName),
            ];
        }

        $connection = Schema::getConnection();
        $prefixedTable = $connection->getTablePrefix().$tableName;
        $dbName = (string) $connection->getDatabaseName();

        try {
            $tableInfo = DB::selectOne(
                'SELECT ENGINE AS table_engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? LIMIT 1',
                [$dbName, $prefixedTable]
            );
            $colInfo = DB::selectOne(
                'SELECT DATA_TYPE AS data_type, COLUMN_TYPE AS column_type FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
                [$dbName, $prefixedTable, $columnName]
            );

            if ($tableInfo === null || $colInfo === null) {
                return self::$columnMetaCache[$cacheKey] = [
                    'data_type' => 'bigint',
                    'is_unsigned' => true,
                    'engine' => 'InnoDB',
                    'exists' => false,
                ];
            }

            $dataType = strtolower((string) ($colInfo->data_type ?? 'bigint'));
            $columnType = strtolower((string) ($colInfo->column_type ?? 'bigint unsigned'));

            return self::$columnMetaCache[$cacheKey] = [
                'data_type' => $dataType,
                'is_unsigned' => str_contains($columnType, 'unsigned'),
                'engine' => (string) ($tableInfo->table_engine ?? 'InnoDB'),
                'exists' => true,
            ];
        } catch (Throwable) {
            return self::$columnMetaCache[$cacheKey] = [
                'data_type' => 'bigint',
                'is_unsigned' => true,
                'engine' => 'InnoDB',
                'exists' => Schema::hasTable($tableName),
            ];
        }
    }

    private static function forgetTableCache(string $tableName): void
    {
        $prefix = $tableName.'.';
        foreach (array_keys(self::$columnMetaCache) as $key) {
            if (str_starts_with($key, $prefix)) {
                unset(self::$columnMetaCache[$key]);
            }
        }
    }

    private static function ensureColumnIndex(string $tableName, string $column): void
    {
        try {
            Schema::table($tableName, static function (Blueprint $table) use ($column): void {
                $table->index($column);
            });
        } catch (Throwable) {
            // Cột đã có sẵn index hoặc unique index
        }
    }
}

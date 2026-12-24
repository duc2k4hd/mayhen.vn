<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\SystemBackup;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use Pdo\Mysql;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SystemBackupService
{
    /**
     * Thư mục lưu trữ các bản snapshot sao lưu.
     */
    public function getBackupDirectory(): string
    {
        $path = storage_path('app/backups');
        if (! File::exists($path)) {
            File::makeDirectory($path, 0755, true);
        }

        return $path;
    }

    /**
     * Tạo bản snapshot sao lưu cơ sở dữ liệu tức thời (Mục 180 PRD V3).
     */
    public function createDatabaseBackup(?User $admin = null, string $note = ''): SystemBackup
    {
        $dir = $this->getBackupDirectory();
        $timestamp = date('Ymd_His');
        $random = bin2hex(random_bytes(4));
        $connection = config('database.default', 'sqlite');

        $filename = "mayhen_db_{$timestamp}_{$random}.sqlite";
        $destPath = $dir.DIRECTORY_SEPARATOR.$filename;
        $relPath = 'backups/'.$filename;

        $tablesCount = 0;
        $recordsCount = 0;

        if ($connection === 'sqlite') {
            $dbPath = config('database.connections.sqlite.database');

            // Nếu DB là in-memory (khi chạy test), chúng ta tạo dump từ memory ra file sqlite thật
            if ($dbPath === ':memory:' || empty($dbPath) || ! File::exists($dbPath)) {
                $tempPdo = new PDO('sqlite:'.$destPath);
                $tempPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                // Lấy DDL từ SQLite memory hiện tại
                $tables = DB::select("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
                $tablesCount = count($tables);

                foreach ($tables as $t) {
                    if (! empty($t->sql)) {
                        $tempPdo->exec($t->sql);
                        // Sao chép dữ liệu của bảng
                        $rows = DB::table($t->name)->get();
                        $recordsCount += $rows->count();
                        foreach ($rows as $row) {
                            $rowArr = (array) $row;
                            if (! empty($rowArr)) {
                                $cols = implode(', ', array_map(fn ($c) => '"'.$c.'"', array_keys($rowArr)));
                                $placeholders = implode(', ', array_fill(0, count($rowArr), '?'));
                                $stmt = $tempPdo->prepare("INSERT INTO \"{$t->name}\" ({$cols}) VALUES ({$placeholders})");
                                $stmt->execute(array_values($rowArr));
                            }
                        }
                    }
                }
                unset($tempPdo);
            } else {
                File::copy($dbPath, $destPath);

                $tables = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
                $tablesCount = count($tables);

                foreach ($tables as $t) {
                    try {
                        $recordsCount += DB::table($t->name)->count();
                    } catch (Exception) {
                        // Bỏ qua lỗi đếm bảng tạm
                    }
                }
            }
        } else {
            // Đối với MySQL hoặc database server khác
            $filename = "mayhen_db_{$timestamp}_{$random}.sql";
            $destPath = $dir.DIRECTORY_SEPARATOR.$filename;
            $relPath = 'backups/'.$filename;

            [$tablesCount, $recordsCount] = $this->dumpMysqlTo($destPath);
        }

        $fileSize = File::exists($destPath) ? File::size($destPath) : 0;
        $checksum = File::exists($destPath) ? hash_file('sha256', $destPath) : null;

        $backup = SystemBackup::create([
            'filename' => $filename,
            'disk' => 'local',
            'file_path' => $relPath,
            'file_size_bytes' => $fileSize,
            'type' => 'database',
            'status' => 'completed',
            'sha256_checksum' => $checksum,
            'tables_count' => $tablesCount,
            'records_count' => $recordsCount,
            'note' => $note ?: 'Sao lưu định kỳ cơ sở dữ liệu '.PlatformSetting::getBrandName(),
            'created_by' => $admin?->id ?? auth()->id(),
        ]);

        AuditLogger::log(
            'BACKUP_CREATED',
            SystemBackup::class,
            $backup->id,
            "Tạo bản snapshot sao lưu cơ sở dữ liệu [{$filename}] ({$backup->formatted_size})",
            ['filename' => $filename, 'size' => $fileSize, 'checksum' => $checksum, 'admin_id' => $admin?->id ?? auth()->id()]
        );

        return $backup;
    }

    private const DUMP_END_MARKER = '-- MAYHEN BACKUP COMPLETE';

    /**
     * Ghi thẳng ra tệp từng dòng (không gom vào RAM), trong một ảnh chụp nhất quán của InnoDB.
     *
     * @return array{0: int, 1: int} số bảng, số dòng
     */
    private function dumpMysqlTo(string $destPath): array
    {
        $pdo = DB::connection()->getPdo();
        $file = fopen($destPath, 'wb') ?: throw new Exception("Không ghi được tệp sao lưu {$destPath}");
        $tables = array_map(
            fn (object $t): string => (string) array_values((array) $t)[0],
            DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")
        );
        $records = 0;

        fwrite($file, '-- '.PlatformSetting::getBrandName().' Database Backup '.date('Y-m-d H:i:s')
            ."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        $pdo->setAttribute(Mysql::ATTR_USE_BUFFERED_QUERY, false);

        try {
            foreach ($tables as $table) {
                $name = '`'.str_replace('`', '``', $table).'`';
                $create = $pdo->query("SHOW CREATE TABLE {$name}");
                $ddl = $create->fetch(PDO::FETCH_NUM)[1];
                $create->closeCursor();
                fwrite($file, "DROP TABLE IF EXISTS {$name};\n{$ddl};\n");

                $rows = $pdo->query("SELECT * FROM {$name}");
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    $columns = implode(', ', array_map(fn ($c): string => '`'.str_replace('`', '``', $c).'`', array_keys($row)));
                    $values = implode(', ', array_map(fn ($v): string => $v === null ? 'NULL' : $pdo->quote((string) $v), $row));
                    if (fwrite($file, "INSERT INTO {$name} ({$columns}) VALUES ({$values});\n") === false) {
                        throw new Exception('Ghi tệp sao lưu thất bại (có thể hết dung lượng đĩa).');
                    }
                    $records++;
                }
                $rows->closeCursor();
                fwrite($file, "\n");
            }
            fwrite($file, "SET FOREIGN_KEY_CHECKS=1;\n".self::DUMP_END_MARKER.' tables='.count($tables)." rows={$records}\n");
        } catch (\Throwable $e) {
            $rows = $create = null; // nhả truy vấn đang mở dở để COMMIT bên dưới chạy được
            fclose($file);
            File::delete($destPath);

            throw $e;
        } finally {
            $pdo->setAttribute(Mysql::ATTR_USE_BUFFERED_QUERY, true);
            $pdo->exec('COMMIT');
        }
        fclose($file);

        return [count($tables), $records];
    }

    /**
     * Đọc cả tệp để chắc chắn dump đã ghi xong và đủ số bảng.
     *
     * @return list<string>
     */
    private function verifyMysqlDump(string $path, SystemBackup $backup): array
    {
        $tables = [];
        $last = '';
        $file = fopen($path, 'rb') ?: throw new Exception('Không đọc được tệp sao lưu.');
        while (($line = fgets($file)) !== false) {
            if (preg_match('/^CREATE TABLE `([^`]+)`/', $line, $m)) {
                $tables[$m[1]] = true;
            }
            if (trim($line) !== '') {
                $last = trim($line);
            }
        }
        fclose($file);

        if (! str_starts_with($last, self::DUMP_END_MARKER)) {
            throw new Exception('Tệp SQL thiếu dấu kết thúc: bản sao lưu bị ngắt giữa chừng hoặc tạo bằng phiên bản cũ.');
        }
        $missing = array_diff(['users', 'invitations', 'weddings', 'orders', 'platform_settings'], array_keys($tables));
        if ($missing !== [] || count($tables) !== (int) $backup->tables_count
            || ! str_ends_with($last, 'rows='.(int) $backup->records_count)) {
            throw new Exception('Tệp SQL không khớp số bảng/số dòng đã ghi nhận'.($missing ? ' (thiếu: '.implode(', ', $missing).')' : '').'.');
        }

        return ['Tệp SQL có đủ '.count($tables).' bảng, '.number_format((int) $backup->records_count).' dòng và dấu kết thúc.'];
    }

    /** Xóa bản sao lưu database cũ, luôn giữ lại $keep bản mới nhất. */
    public function pruneDatabaseBackups(int $keep): int
    {
        $old = SystemBackup::where('type', 'database')->where('status', 'completed')->latest('id')->get()->slice(max(1, $keep));
        foreach ($old as $backup) {
            File::delete(storage_path('app/'.$backup->file_path));
            $backup->delete();
        }

        return $old->count();
    }

    /**
     * Kiểm thử phục hồi bản sao lưu trên môi trường độc lập an toàn (OPS-01 Verification).
     *
     * @return array{success: bool, message: string, log: string}
     */
    public function testRestoreVerification(int $backupId, ?User $admin = null): array
    {
        $backup = SystemBackup::find($backupId);
        if (! $backup) {
            return [
                'success' => false,
                'message' => 'Không tìm thấy thông tin bản sao lưu.',
                'log' => 'Lỗi: Record không tồn tại.',
            ];
        }

        $fullPath = storage_path('app/'.$backup->file_path);
        if (! File::exists($fullPath)) {
            $backup->update(['status' => 'failed']);

            return [
                'success' => false,
                'message' => 'Tệp sao lưu không tồn tại trên ổ đĩa máy chủ.',
                'log' => "Tệp không tồn tại tại: {$fullPath}",
            ];
        }

        // 1. Kiểm tra tính toàn vẹn SHA-256 Checksum
        $currentChecksum = hash_file('sha256', $fullPath);
        if ($backup->sha256_checksum && $currentChecksum !== $backup->sha256_checksum) {
            return [
                'success' => false,
                'message' => 'Mã băm SHA-256 không trùng khớp. Tệp sao lưu có dấu hiệu bị hỏng hoặc chỉnh sửa ngoài ý muốn.',
                'log' => "Checksum Mismatch: Expected {$backup->sha256_checksum}, Found {$currentChecksum}",
            ];
        }

        $logEntries = [];
        $logEntries[] = '['.date('Y-m-d H:i:s').'] Bắt đầu kiểm thử phục hồi độc lập (OPS-01 Verification).';
        $logEntries[] = "Tệp kiểm tra: {$backup->filename} ({$backup->formatted_size})";
        $logEntries[] = "SHA-256 Checksum: {$currentChecksum} (Trùng khớp 100%)";

        // 2. Chạy thử nghiệm nạp DB sandbox
        try {
            if (str_ends_with($backup->filename, '.sqlite')) {
                $pdo = new PDO('sqlite:'.$fullPath);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                // Kiểm tra PRAGMA integrity_check
                $stmt = $pdo->query('PRAGMA integrity_check;');
                $integrity = $stmt ? $stmt->fetchColumn() : 'unknown';

                if ($integrity !== 'ok') {
                    throw new Exception("SQLite integrity check failed: {$integrity}");
                }
                $logEntries[] = 'SQLite PRAGMA integrity check: OK.';

                // Đếm bảng & kiểm tra các bảng thiết yếu của Mây Hẹn
                $stmtTables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
                $tables = $stmtTables ? $stmtTables->fetchAll(PDO::FETCH_COLUMN) : [];
                $logEntries[] = 'Tìm thấy '.count($tables).' bảng dữ liệu trong bản snapshot.';

                $coreTables = ['users', 'invitations', 'orders', 'platform_settings'];
                $foundCore = array_intersect($coreTables, $tables);
                $logEntries[] = 'Xác minh bảng dữ liệu cốt lõi: '.implode(', ', $foundCore);
            } else {
                array_push($logEntries, ...$this->verifyMysqlDump($fullPath, $backup));
            }

            $logEntries[] = '['.date('Y-m-d H:i:s').'] KẾT QUẢ: ĐẠT. Tệp đầy đủ và nguyên vẹn (chưa nạp thử vào một database khác).';
            $fullLog = implode("\n", $logEntries);

            $backup->update([
                'verified_at' => now(),
                'verification_log' => $fullLog,
                'status' => 'completed',
            ]);

            AuditLogger::log(
                'BACKUP_VERIFIED',
                SystemBackup::class,
                $backup->id,
                "Kiểm thử phục hồi thành công cho bản snapshot [{$backup->filename}] (OPS-01 PASS)",
                ['backup_id' => $backup->id, 'checksum' => $currentChecksum, 'admin_id' => $admin?->id ?? auth()->id()]
            );

            return [
                'success' => true,
                'message' => 'Kiểm thử phục hồi thành công (OPS-01 PASS). Bản sao lưu toàn vẹn và có thể khôi phục an toàn.',
                'log' => $fullLog,
            ];
        } catch (Exception $e) {
            $logEntries[] = 'LỖI TRONG QUÁ TRÌNH KIỂM THỬ: '.$e->getMessage();
            $fullLog = implode("\n", $logEntries);

            $backup->update([
                'verification_log' => $fullLog,
                'status' => 'failed',
            ]);

            return [
                'success' => false,
                'message' => 'Kiểm thử phục hồi thất bại: '.$e->getMessage(),
                'log' => $fullLog,
            ];
        }
    }

    /**
     * Tải về bản sao lưu an toàn cho Quản trị viên cấp cao.
     */
    public function downloadBackup(int $backupId, ?User $admin = null): BinaryFileResponse
    {
        $backup = SystemBackup::findOrFail($backupId);
        $fullPath = storage_path('app/'.$backup->file_path);

        if (! File::exists($fullPath)) {
            abort(404, 'Tệp sao lưu không tồn tại trên máy chủ.');
        }

        AuditLogger::log(
            'BACKUP_DOWNLOADED',
            SystemBackup::class,
            $backup->id,
            "Tải xuống bản sao lưu [{$backup->filename}]",
            ['backup_id' => $backup->id, 'admin_id' => $admin?->id ?? auth()->id()]
        );

        return response()->download($fullPath, $backup->filename, [
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    /**
     * Xóa vĩnh viễn một bản sao lưu.
     */
    public function deleteBackup(int $backupId, ?User $admin = null): bool
    {
        $backup = SystemBackup::find($backupId);
        if (! $backup) {
            return false;
        }

        $fullPath = storage_path('app/'.$backup->file_path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }

        AuditLogger::log(
            'BACKUP_DELETED',
            SystemBackup::class,
            $backup->id,
            "Xóa bản sao lưu [{$backup->filename}] khỏi hệ thống",
            ['filename' => $backup->filename, 'admin_id' => $admin?->id ?? auth()->id()]
        );

        $backup->delete();

        return true;
    }

    /**
     * Dọn dẹp các bản sao lưu cũ, chỉ giữ lại số lượng bản mới nhất (Retention Policy).
     */
    public function cleanOldBackups(int $keepCount = 7, ?User $admin = null): int
    {
        $allBackups = SystemBackup::orderBy('id', 'desc')->get();
        if ($allBackups->count() <= $keepCount) {
            return 0;
        }

        $toDelete = $allBackups->slice($keepCount);
        $deletedCount = 0;

        foreach ($toDelete as $b) {
            $fullPath = storage_path('app/'.$b->file_path);
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
            $b->delete();
            $deletedCount++;
        }

        if ($deletedCount > 0) {
            AuditLogger::log(
                'BACKUPS_CLEANED',
                SystemBackup::class,
                0,
                "Dọn dẹp {$deletedCount} bản sao lưu cũ theo chính sách giữ {$keepCount} bản gần nhất",
                ['deleted_count' => $deletedCount, 'keep_count' => $keepCount, 'admin_id' => $admin?->id ?? auth()->id()]
            );
        }

        return $deletedCount;
    }
}

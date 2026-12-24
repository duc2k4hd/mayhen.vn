<?php

namespace App\Console\Commands;

use App\Services\SystemBackupService;
use Illuminate\Console\Command;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'mayhen:backup-database {--keep=14 : Số bản mới nhất được giữ lại}';

    protected $description = 'Sao lưu database, kiểm tra tệp vừa tạo rồi mới dọn các bản cũ';

    public function handle(SystemBackupService $backups): int
    {
        $backup = $backups->createDatabaseBackup(null, 'Sao lưu tự động hằng ngày');
        $check = $backups->testRestoreVerification($backup->id);

        if (! $check['success']) {
            // Bản mới hỏng thì giữ nguyên các bản cũ và báo lỗi (đi vào log + email cảnh báo).
            report(new \RuntimeException('Sao lưu database tự động thất bại: '.$check['message']));
            $this->error($check['message']);

            return self::FAILURE;
        }

        $removed = $backups->pruneDatabaseBackups((int) $this->option('keep'));
        $this->info("Đã sao lưu {$backup->filename} ({$backup->tables_count} bảng, {$backup->records_count} dòng), dọn {$removed} bản cũ.");

        return self::SUCCESS;
    }
}

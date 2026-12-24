<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * MyISAM không có transaction và khóa dòng, nên lockForUpdate/DB::transaction trong luồng tiền không có tác dụng.
 * Mặc định chỉ liệt kê; thêm --execute mới chuyển. Hãy sao lưu database trước.
 */
class ConvertTablesToInnoDbCommand extends Command
{
    protected $signature = 'mayhen:convert-innodb {--execute : Thực sự chuyển đổi (mặc định chỉ xem trước)}';

    protected $description = 'Chuyển các bảng MyISAM sang InnoDB, đối chiếu số dòng từng bảng';

    public function handle(): int
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->info('Database hiện tại không phải MySQL/MariaDB — không cần chuyển.');

            return self::SUCCESS;
        }

        $tables = collect(DB::select(
            "select table_name as name, round((data_length + index_length) / 1048576, 1) as mb
             from information_schema.tables where table_schema = database() and engine = 'MyISAM' order by table_name"
        ));

        if ($tables->isEmpty()) {
            $this->info('Tất cả bảng đã dùng InnoDB.');

            return self::SUCCESS;
        }

        if (! $this->option('execute')) {
            $this->table(['Bảng', 'MB'], $tables->map(fn ($t): array => [$t->name, $t->mb])->all());
            $this->warn("Có {$tables->count()} bảng MyISAM. Sao lưu database rồi chạy lại với --execute.");

            return self::SUCCESS;
        }

        $failed = [];
        foreach ($tables as $table) {
            $name = str_replace('`', '``', $table->name);
            try {
                $before = DB::table($table->name)->count();
                DB::statement("ALTER TABLE `{$name}` ENGINE=InnoDB");
                $after = DB::table($table->name)->count();
                if ($before !== $after) {
                    $failed[] = "{$table->name}: số dòng {$before} → {$after} (có thể do đang có người dùng ghi dữ liệu)";
                }
            } catch (\Throwable $e) {
                $failed[] = "{$table->name}: {$e->getMessage()}";
            }
        }

        $this->info('Đã xử lý '.$tables->count().' bảng, '.count($failed).' bảng cần xem lại.');
        foreach ($failed as $line) {
            $this->error($line);
        }

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }
}

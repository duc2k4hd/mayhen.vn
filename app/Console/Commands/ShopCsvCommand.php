<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Shop\ShopCsvService;
use App\Services\SitemapGeneratorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ShopCsvCommand extends Command
{
    protected $signature = 'mayhen:shop-csv
        {action : Hành động thực hiện: export hoặc import}
        {file : Đường dẫn tệp CSV đầu ra hoặc đầu vào}
        {--batch=500 : Kích thước mỗi batch khi import (50-2000)}
        {--category=0 : Lọc theo category_id khi export}
        {--status= : Lọc trạng thái khi export (active, hidden, featured)}';

    protected $description = 'Nhập / Xuất CSV sản phẩm Shop Cưới hiệu năng cao O(1) RAM (hỗ trợ hàng triệu dòng)';

    public function handle(ShopCsvService $csvService): int
    {
        $action = strtolower(trim((string) $this->argument('action')));
        $file = trim((string) $this->argument('file'));

        if ($file === '') {
            $this->error('Vui lòng chỉ định đường dẫn tệp CSV.');

            return self::FAILURE;
        }

        $startedAt = microtime(true);

        if ($action === 'export') {
            $dir = dirname($file);
            if ($dir !== '' && $dir !== '.' && ! is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }

            $out = @fopen($file, 'wb');
            if ($out === false) {
                $this->error("Không thể mở tệp để ghi: {$file}");

                return self::FAILURE;
            }

            $count = $csvService->streamExportToResource($out, [
                'category_id' => max(0, (int) $this->option('category')),
                'status' => trim((string) $this->option('status')),
            ], flushOutput: false);
            fclose($out);

            $elapsed = round(microtime(true) - $startedAt, 2);
            $peakMb = round(memory_get_peak_usage(true) / 1048576, 2);
            $this->info("Đã xuất {$count} sản phẩm ra {$file} trong {$elapsed}s (RAM đỉnh: {$peakMb} MB).");

            return self::SUCCESS;
        }

        if ($action === 'import') {
            if (! is_file($file) || ! is_readable($file)) {
                $this->error("Không tìm thấy hoặc không đọc được tệp CSV: {$file}");

                return self::FAILURE;
            }

            $batchSize = max(50, min(2000, (int) $this->option('batch')));
            $stats = $csvService->importCsvFileStream($file, $batchSize);

            Cache::forget('shop:active_categories_with_counts');
            Cache::forget('shop:featured_products_top8');
            try {
                app(SitemapGeneratorService::class)->generateShopSitemap();
            } catch (Throwable) {
                // Không làm gián đoạn CLI nếu thư mục public bị khóa tạm thời
            }

            $elapsed = round(microtime(true) - $startedAt, 2);
            $peakMb = round(memory_get_peak_usage(true) / 1048576, 2);

            $this->info(
                "Hoàn tất nhập CSV trong {$elapsed}s (RAM đỉnh: {$peakMb} MB) | "
                ."Tạo mới: {$stats['created']} | "
                ."Cập nhật: {$stats['updated']} ({$stats['updated_cells']} ô thay đổi) | "
                ."Giữ nguyên (0 SQL): {$stats['unchanged']} | "
                ."Bỏ qua: {$stats['skipped']}"
            );

            foreach ($stats['errors'] as $err) {
                $this->warn("Dòng {$err['line']}: {$err['reason']}");
            }

            return self::SUCCESS;
        }

        $this->error('Hành động không hợp lệ. Chỉ hỗ trợ: export hoặc import.');

        return self::FAILURE;
    }
}

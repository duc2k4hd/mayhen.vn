<?php

declare(strict_types=1);

namespace App\Services\PartnerShop;

use App\Models\PartnerShop;
use App\Models\PartnerShopCategory;
use App\Models\PartnerShopInventoryLog;
use App\Models\PartnerShopProduct;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Xử lý Import / Export CSV-Excel an toàn cho Partner Center & Admin.
 * - Chống Formula Injection (CSV Injection) bằng cách escape tiền tố =, +, -, @, \t, \r.
 * - Kiểm tra chặt quyền sở hữu danh mục, SKU, giá và tồn kho trên từng dòng khi Import.
 */
class PartnerShopCsvService
{
    /**
     * Chống CSV / Excel Formula Injection.
     */
    public function safeCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) === 1) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Xuất file CSV chuẩn UTF-8 BOM (mở trực tiếp bằng Excel không lỗi tiếng Việt).
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<mixed>>  $rows
     */
    public function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $safeFilename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) ?: 'export.csv';

        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'wb');
            if (! is_resource($out)) {
                return;
            }
            // UTF-8 BOM
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(fn ($h) => $this->safeCell($h), $headers));

            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($cell) => $this->safeCell($cell), $row));
            }
            fclose($out);
        }, $safeFilename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Import sản phẩm từ CSV cho gian hàng của Partner.
     * Cột chuẩn: sku, name, category_slug, price_vnd, original_price_vnd, stock_quantity, status, short_description
     *
     * @return array{imported: int, updated: int, errors: list<string>}
     */
    public function importProductsCsv(PartnerShop $shop, UploadedFile $file, User $actor): array
    {
        $handle = fopen($file->getRealPath(), 'rb');
        if (! is_resource($handle)) {
            return ['imported' => 0, 'updated' => 0, 'errors' => ['Không thể đọc tệp tải lên.']];
        }

        $categoriesBySlug = PartnerShopCategory::query()
            ->where('partner_shop_id', $shop->id)
            ->pluck('id', 'slug')
            ->all();

        $imported = 0;
        $updated = 0;
        $errors = [];
        $lineNumber = 0;
        $maxRows = 500;

        while (($row = fgetcsv($handle)) !== false) {
            $lineNumber++;
            if ($lineNumber === 1) {
                // Bỏ qua dòng tiêu đề (loại BOM nếu có)
                $first = ltrim((string) ($row[0] ?? ''), "\xEF\xBB\xBF");
                if (strtolower(trim($first)) === 'sku' || str_contains(strtolower($first), 'tên')) {
                    continue;
                }
            }

            if ($lineNumber > $maxRows + 1) {
                $errors[] = "Vượt quá giới hạn {$maxRows} dòng mỗi lần nhập.";
                break;
            }

            $sku = trim((string) ($row[0] ?? ''));
            $name = trim((string) ($row[1] ?? ''));
            $categorySlug = trim((string) ($row[2] ?? ''));
            $priceRaw = trim((string) ($row[3] ?? ''));
            $origRaw = trim((string) ($row[4] ?? ''));
            $stockRaw = trim((string) ($row[5] ?? '0'));
            $statusRaw = strtolower(trim((string) ($row[6] ?? 'active')));
            $shortDesc = trim((string) ($row[7] ?? ''));

            if ($name === '') {
                $errors[] = "Dòng {$lineNumber}: Thiếu tên sản phẩm.";

                continue;
            }

            if (! is_numeric($priceRaw) || (int) $priceRaw < 0) {
                $errors[] = "Dòng {$lineNumber} ({$name}): Giá bán không hợp lệ.";

                continue;
            }

            if (! is_numeric($stockRaw) || (int) $stockRaw < 0) {
                $errors[] = "Dòng {$lineNumber} ({$name}): Số lượng tồn kho không hợp lệ.";

                continue;
            }

            $categoryId = null;
            if ($categorySlug !== '') {
                if (! isset($categoriesBySlug[$categorySlug])) {
                    $errors[] = "Dòng {$lineNumber} ({$name}): Danh mục '{$categorySlug}' không thuộc gian hàng của bạn.";

                    continue;
                }
                $categoryId = (int) $categoriesBySlug[$categorySlug];
            }

            $status = in_array($statusRaw, [PartnerShopProduct::STATUS_ACTIVE, PartnerShopProduct::STATUS_DRAFT, PartnerShopProduct::STATUS_HIDDEN], true)
                ? $statusRaw
                : PartnerShopProduct::STATUS_ACTIVE;

            $price = (int) $priceRaw;
            $origPrice = ($origRaw !== '' && is_numeric($origRaw) && (int) $origRaw > $price) ? (int) $origRaw : null;
            $stock = (int) $stockRaw;

            // Chỉ tìm theo SKU trong chính gian hàng này (tuyệt đối không đụng sản phẩm shop khác)
            $existing = null;
            if ($sku !== '') {
                $existing = PartnerShopProduct::query()
                    ->where('partner_shop_id', $shop->id)
                    ->where('sku', $sku)
                    ->first();
            }

            if ($existing) {
                $oldStock = (int) $existing->stock_quantity;
                $oldPrice = (int) $existing->price_vnd;
                $existing->update([
                    'name' => mb_substr($name, 0, 200),
                    'category_id' => $categoryId ?? $existing->category_id,
                    'price_vnd' => $price,
                    'original_price_vnd' => $origPrice,
                    'stock_quantity' => $stock,
                    'status' => $status,
                    'is_draft' => $status === PartnerShopProduct::STATUS_DRAFT,
                    'short_description' => $shortDesc !== '' ? mb_substr($shortDesc, 0, 500) : $existing->short_description,
                ]);

                if ($oldStock !== $stock || $oldPrice !== $price) {
                    PartnerShopInventoryLog::create([
                        'partner_shop_id' => $shop->id,
                        'product_id' => $existing->id,
                        'actor_user_id' => $actor->id,
                        'change_type' => 'import',
                        'quantity_before' => $oldStock,
                        'quantity_after' => $stock,
                        'quantity_delta' => $stock - $oldStock,
                        'price_before_vnd' => $oldPrice,
                        'price_after_vnd' => $price,
                        'reason' => 'Cập nhật từ tệp Import CSV/Excel',
                        'created_at' => now(),
                    ]);
                }
                $updated++;
            } else {
                $baseSlug = Str::slug($name) ?: 'san-pham';
                $slug = $baseSlug;
                $i = 1;
                while (PartnerShopProduct::query()->where('partner_shop_id', $shop->id)->where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$i++;
                }

                $created = PartnerShopProduct::create([
                    'partner_shop_id' => $shop->id,
                    'category_id' => $categoryId,
                    'name' => mb_substr($name, 0, 200),
                    'slug' => $slug,
                    'sku' => $sku !== '' ? mb_substr($sku, 0, 80) : null,
                    'price_vnd' => $price,
                    'original_price_vnd' => $origPrice,
                    'stock_quantity' => $stock,
                    'status' => $status,
                    'is_draft' => $status === PartnerShopProduct::STATUS_DRAFT,
                    'short_description' => $shortDesc !== '' ? mb_substr($shortDesc, 0, 500) : null,
                ]);

                PartnerShopInventoryLog::create([
                    'partner_shop_id' => $shop->id,
                    'product_id' => $created->id,
                    'actor_user_id' => $actor->id,
                    'change_type' => 'import',
                    'quantity_before' => 0,
                    'quantity_after' => $stock,
                    'quantity_delta' => $stock,
                    'price_before_vnd' => null,
                    'price_after_vnd' => $price,
                    'reason' => 'Tạo mới từ tệp Import CSV/Excel',
                    'created_at' => now(),
                ]);
                $imported++;
            }
        }

        fclose($handle);

        return [
            'imported' => $imported,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }
}

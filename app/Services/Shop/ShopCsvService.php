<?php

declare(strict_types=1);

namespace App\Services\Shop;

use App\Models\ShopProduct;
use App\Services\CsvSanitizerService;
use Database\Seeders\ShopInitialCategorySeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Động cơ Nhập / Xuất CSV sản phẩm Shop Cưới hiệu năng cao (chịu tải hàng triệu dòng, O(1) RAM, an toàn cho hosting yếu):
 *
 * 1. XUẤT CSV (`streamExportToResource`):
 *    - Dùng Keyset Pagination (`WHERE id > $lastId ORDER BY id ASC LIMIT 2000`) trên Raw Query Builder (0 Eloquent hydration, 0 OFFSET O(N²)).
 *    - Tốn cố định ~2–4 MB RAM dù xuất 100 dòng hay 5.000.000 dòng.
 *    - Bao gồm cột `id` để đối chiếu cập nhật & cột `images` (danh sách tên ảnh kèm đuôi cách nhau dấu phẩy, ảnh đầu = ảnh chính, ảnh sau = ảnh phụ).
 *
 * 2. NHẬP CSV THEO BATCH (`processBatch` & `importCsvFileStream`):
 *    - Quy tắc đối chiếu nghiêm ngặt:
 *      (1) Có `id` hợp lệ và tồn tại trong DB -> cập nhật theo `id`.
 *      (2) Trống `id` (hoặc `id` không tồn tại) -> đối chiếu theo `slug` -> trùng `slug` thì cập nhật theo `slug`.
 *      (3) Không trùng cả `id` lẫn `slug` -> tạo mới sản phẩm.
 *    - Diff từng ô (Cell-Level Diff):
 *      Chỉ ghi SQL UPDATE đúng các cột thực sự có giá trị thay đổi; nếu toàn bộ ô không đổi -> BỎ QUA HOÀN TOÀN không phát sinh truy vấn UPDATE.
 *      Hỗ trợ CSV cập nhật cục bộ vài cột (VD chỉ gửi `id,price_vnd,images`) mà tuyệt đối không làm mất dữ liệu các cột khác.
 *    - Gom tra cứu `WHERE id IN (...)` & `WHERE slug IN (...)` (tối đa 2 SELECT / 500 dòng), chèn mới bằng Bulk Multi-Row INSERT, gói trong 1 Transaction duy nhất.
 */
class ShopCsvService
{
    public const EXPORT_BATCH_SIZE = 2000;

    public const DEFAULT_IMPORT_BATCH_SIZE = 500;

    /**
     * Danh sách đầy đủ các cột xuất ra CSV (mở trực tiếp bằng Excel, sửa xong nhập lại được ngay).
     *
     * @var list<string>
     */
    public const EXPORT_COLUMNS = [
        'id',
        'category_slug',
        'name',
        'slug',
        'sku',
        'price_vnd',
        'original_price_vnd',
        'affiliate_url',
        'images',
        'image_alt',
        'wedding_stage_tag',
        'recommended_days_before',
        'voucher_code',
        'voucher_note',
        'platform_label',
        'sold_display',
        'short_summary',
        'highlights',
        'specs',
        'wedding_tip_note',
        'editorial_rating',
        'editorial_review_note',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'is_featured',
        'is_active',
        'in_stock',
        'sort_order',
        'view_count',
        'click_count',
    ];

    /**
     * Các cột có trong file CSV mẫu cho người dùng nhập mới / cập nhật.
     *
     * @var list<string>
     */
    public const TEMPLATE_COLUMNS = [
        'id',
        'category_slug',
        'name',
        'slug',
        'sku',
        'price_vnd',
        'original_price_vnd',
        'affiliate_url',
        'images',
        'image_alt',
        'wedding_stage_tag',
        'recommended_days_before',
        'voucher_code',
        'voucher_note',
        'platform_label',
        'sold_display',
        'short_summary',
        'highlights',
        'specs',
        'wedding_tip_note',
        'editorial_rating',
        'editorial_review_note',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'is_featured',
        'is_active',
        'in_stock',
        'sort_order',
    ];

    /**
     * Bản đồ alias tên cột thân thiện khi Admin tự gõ tiêu đề trong Excel.
     *
     * @var array<string, string>
     */
    protected const HEADER_ALIASES = [
        'product_id' => 'id',
        'ma_sp' => 'sku',
        'danh_muc' => 'category_slug',
        'ten' => 'name',
        'ten_san_pham' => 'name',
        'gia' => 'price_vnd',
        'gia_ban' => 'price_vnd',
        'gia_goc' => 'original_price_vnd',
        'link_shopee' => 'affiliate_url',
        'link_affiliate' => 'affiliate_url',
        'anh' => 'images',
        'hinh_anh' => 'images',
        'image' => 'images',
    ];

    /**
     * Các cột DB cần lấy ra khi so sánh diff từng ô.
     *
     * @var list<string>
     */
    protected const PRODUCT_COMPARE_COLUMNS = [
        'id',
        'category_id',
        'public_code',
        'name',
        'slug',
        'sku',
        'price_vnd',
        'original_price_vnd',
        'discount_percent',
        'voucher_code',
        'voucher_note',
        'affiliate_url',
        'platform_label',
        'sold_display',
        'thumbnail_url',
        'cover_image_url',
        'image_alt',
        'gallery_json',
        'short_summary',
        'highlights_json',
        'specs_json',
        'wedding_stage_tag',
        'recommended_days_before',
        'wedding_tip_note',
        'editorial_rating',
        'editorial_review_note',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'is_featured',
        'is_active',
        'in_stock',
        'sort_order',
    ];

    public function __construct(
        protected ShopImageService $imageService
    ) {}

    /**
     * Xuất toàn bộ sản phẩm (hàng triệu dòng vẫn O(1) RAM) trực tiếp ra stream resource `php://output` hoặc file.
     *
     * @param  resource  $out
     * @param  array{category_id?: int, status?: string, min_id?: int, max_id?: int}  $filters
     */
    public function streamExportToResource($out, array $filters = [], bool $flushOutput = true): int
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        DB::connection()->disableQueryLog();

        // Nạp bản đồ danh mục gọn nhẹ 1 lần (chỉ vài KB RAM)
        $categoriesById = DB::table('shop_categories')->pluck('slug', 'id')->all();

        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, self::EXPORT_COLUMNS);

        $lastId = max(0, (int) ($filters['min_id'] ?? 0) - 1);
        $maxId = isset($filters['max_id']) && (int) $filters['max_id'] > 0 ? (int) $filters['max_id'] : null;
        $categoryId = isset($filters['category_id']) && (int) $filters['category_id'] > 0 ? (int) $filters['category_id'] : null;
        $status = trim((string) ($filters['status'] ?? ''));

        $exportedTotal = 0;

        while (true) {
            $query = DB::table('shop_products')
                ->select([
                    'id',
                    'category_id',
                    'name',
                    'slug',
                    'sku',
                    'price_vnd',
                    'original_price_vnd',
                    'affiliate_url',
                    'cover_image_url',
                    'gallery_json',
                    'image_alt',
                    'wedding_stage_tag',
                    'recommended_days_before',
                    'voucher_code',
                    'voucher_note',
                    'platform_label',
                    'sold_display',
                    'short_summary',
                    'highlights_json',
                    'specs_json',
                    'wedding_tip_note',
                    'editorial_rating',
                    'editorial_review_note',
                    'meta_title',
                    'meta_description',
                    'meta_keywords',
                    'is_featured',
                    'is_active',
                    'in_stock',
                    'sort_order',
                    'view_count',
                    'click_count',
                ])
                ->where('id', '>', $lastId)
                ->orderBy('id')
                ->limit(self::EXPORT_BATCH_SIZE);

            if ($maxId !== null) {
                $query->where('id', '<=', $maxId);
            }
            if ($categoryId !== null) {
                $query->where('category_id', $categoryId);
            }
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'hidden') {
                $query->where('is_active', false);
            } elseif ($status === 'featured') {
                $query->where('is_featured', true);
            }

            $rows = $query->get();
            if ($rows->isEmpty()) {
                break;
            }

            foreach ($rows as $p) {
                $lastId = (int) $p->id;
                $imagesCsv = $this->formatImagesForCsv($p->cover_image_url, $p->gallery_json);
                $highlightsCsv = $this->formatHighlightsForCsv($p->highlights_json);
                $specsCsv = $this->formatSpecsForCsv($p->specs_json);

                fputcsv($out, CsvSanitizerService::row([
                    $lastId,
                    $categoriesById[$p->category_id] ?? '',
                    $p->name,
                    $p->slug,
                    $p->sku ?? '',
                    (int) $p->price_vnd,
                    $p->original_price_vnd !== null ? (int) $p->original_price_vnd : '',
                    (string) $p->affiliate_url,
                    $imagesCsv,
                    $p->image_alt ?? '',
                    $p->wedding_stage_tag ?? '',
                    $p->recommended_days_before ?? '',
                    $p->voucher_code ?? '',
                    $p->voucher_note ?? '',
                    $p->platform_label ?? '',
                    $p->sold_display ?? '',
                    $p->short_summary ?? '',
                    $highlightsCsv,
                    $specsCsv,
                    $p->wedding_tip_note ?? '',
                    $p->editorial_rating !== null ? number_format((float) $p->editorial_rating, 1, '.', '') : '',
                    $p->editorial_review_note ?? '',
                    $p->meta_title ?? '',
                    $p->meta_description ?? '',
                    $p->meta_keywords ?? '',
                    $p->is_featured ? 1 : 0,
                    $p->is_active ? 1 : 0,
                    $p->in_stock ? 1 : 0,
                    (int) $p->sort_order,
                    (int) $p->view_count,
                    (int) $p->click_count,
                ]));
                $exportedTotal++;
            }

            unset($rows);

            if ($flushOutput) {
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                @flush();
            }
        }

        return $exportedTotal;
    }

    /**
     * Xuất file CSV mẫu minh họa đầy đủ cột `id` và cột `images` (ảnh đầu chính, ảnh sau phụ).
     *
     * @param  resource  $out
     */
    public function writeTemplateToResource($out): void
    {
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, self::TEMPLATE_COLUMNS);

        fputcsv($out, [
            '',
            'hop-nhan-khay-trau-phong-bao',
            'Hộp Đựng Nhẫn Cưới Gỗ Óc Chó Khắc Tên',
            'hop-dung-nhan-cuoi-go-oc-cho-khac-ten',
            'MH-NHAN-01',
            '119000',
            '185000',
            'https://s.shopee.vn/example-affiliate-code',
            'hop-nhan-go-chinh.webp, hop-nhan-go-goc-2.webp, hop-nhan-go-mo-nap.webp',
            'Hộp đựng nhẫn cưới gỗ óc chó khắc tên cô dâu chú rể',
            'co-dau-chu-re',
            '14',
            '',
            'Miễn phí vận chuyển đơn từ 99k',
            'Gian Hàng Chính Hãng',
            'Đã chọn 950+',
            'Hộp gỗ óc chó lót nhung kem sang trọng bảo vệ cặp nhẫn cưới và chụp ảnh phóng sự tuyệt đẹp.',
            'Gỗ óc chó tự nhiên vân đẹp | Đệm nhung kem giữ đứng 2 nhẫn | Đóng mở nam châm êm tay',
            'Chất liệu: Gỗ óc chó & nhung | Kích thước: 6 x 6 x 4.5 cm | Số khe: 2 khe đôi',
            'Đặt sớm trước ngày cưới 2 tuần nếu có yêu cầu khắc tên riêng lên nắp hộp.',
            '4.9',
            'Hoàn thiện gỗ mịn tay, nắp nam châm chắc chắn và lên ảnh phóng sự cực kỳ tinh tế.',
            'Hộp Đựng Nhẫn Cưới Gỗ Óc Chó Khắc Tên — Ưu Đãi 119.000đ',
            'Mua hộp đựng nhẫn cưới gỗ óc chó lót nhung kem 2 khe đôi sang trọng, khắc tên theo yêu cầu với giá ưu đãi 119.000đ.',
            'hộp đựng nhẫn cưới gỗ, hộp nhẫn cưới khắc tên, phụ kiện lễ cưới',
            '1',
            '1',
            '1',
            '10',
        ]);
    }

    /**
     * Nhập toàn bộ file CSV theo luồng streaming O(1) RAM (chia từng batch 500 dòng, dùng được cho cả form truyền thống lẫn CLI).
     *
     * @return array{created: int, updated: int, unchanged: int, updated_cells: int, skipped: int, processed: int, errors: list<array{line: int, reason: string}>}
     */
    public function importCsvFileStream(string $filePath, int $batchSize = self::DEFAULT_IMPORT_BATCH_SIZE): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        DB::connection()->disableQueryLog();

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            return $this->emptyStats('Không mở được tệp CSV.');
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);

            return $this->emptyStats('Tệp CSV rỗng hoặc sai cấu trúc dòng tiêu đề.');
        }

        $normalizedHeader = $this->normalizeHeader($header);
        $batchSize = max(50, min(2000, $batchSize));

        $totals = [
            'created' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'updated_cells' => 0,
            'skipped' => 0,
            'processed' => 0,
            'errors' => [],
        ];

        $batchRows = [];
        $lineNumber = 1;
        $batchStartLine = 2;

        while (($row = fgetcsv($handle)) !== false) {
            $lineNumber++;
            if ($this->isEmptyCsvRow($row)) {
                continue;
            }

            if ($batchRows === []) {
                $batchStartLine = $lineNumber;
            }
            $batchRows[] = $row;

            if (count($batchRows) >= $batchSize) {
                $res = $this->processBatch($normalizedHeader, $batchRows, $batchStartLine);
                $this->mergeStats($totals, $res);
                $batchRows = [];
            }
        }

        if ($batchRows !== []) {
            $res = $this->processBatch($normalizedHeader, $batchRows, $batchStartLine);
            $this->mergeStats($totals, $res);
            $batchRows = [];
        }

        fclose($handle);

        return $totals;
    }

    /**
     * Chuẩn hóa dòng tiêu đề CSV (xóa BOM, trim, lowercase, áp alias).
     *
     * @param  array<int, mixed>  $rawHeader
     * @return list<string>
     */
    public function normalizeHeader(array $rawHeader): array
    {
        $result = [];
        foreach ($rawHeader as $col) {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col) ?? '';
            $key = strtolower(trim($clean));
            $result[] = self::HEADER_ALIASES[$key] ?? $key;
        }

        return $result;
    }

    /**
     * Xử lý 1 batch CSV (200–1000 dòng) với độ phức tạp truy vấn O(1) cho đọc & bulk insert + cell-level diff update:
     * - Trùng `id` -> chỉ cập nhật đúng các ô thay đổi của hàng có `id` đó; nếu 0 ô đổi -> bỏ qua SQL UPDATE.
     * - Trống `id` (hoặc `id` chưa tồn tại) -> tìm theo `slug` -> trùng `slug` thì chỉ cập nhật ô thay đổi; 0 ô đổi -> bỏ qua.
     * - Không trùng cả `id` và `slug` -> gom tạo mới bằng Bulk Multi-Row INSERT.
     *
     * @param  list<string>  $normalizedHeader
     * @param  list<array<int, mixed>>  $rawRows
     * @return array{created: int, updated: int, unchanged: int, updated_cells: int, skipped: int, processed: int, errors: list<array{line: int, reason: string}>}
     */
    public function processBatch(array $normalizedHeader, array $rawRows, int $startLineNumber = 2): array
    {
        $this->imageService->ensureDefaultPlaceholders();

        $presentCols = array_fill_keys(array_filter($normalizedHeader, static fn (string $k): bool => $k !== ''), true);
        $categoriesBySlug = DB::table('shop_categories')->pluck('id', 'slug')->all();
        if ($categoriesBySlug === []) {
            app(ShopInitialCategorySeeder::class)->run();
            $categoriesBySlug = DB::table('shop_categories')->pluck('id', 'slug')->all();
        }
        $fallbackCategoryId = (int) reset($categoriesBySlug);

        // Bước 1: Giải mã nhanh các dòng hợp lệ trong batch và thu thập tập ID + Slug để tra cứu 1 lần (0 N+1)
        $parsedRows = [];
        $lookupIds = [];
        $lookupSlugs = [];

        foreach ($rawRows as $idx => $rawRow) {
            if (! is_array($rawRow) || $this->isEmptyCsvRow($rawRow)) {
                continue;
            }

            $lineNo = $startLineNumber + $idx;
            $assoc = [];
            foreach ($normalizedHeader as $colIdx => $colKey) {
                if ($colKey !== '') {
                    $cell = isset($rawRow[$colIdx]) ? trim((string) $rawRow[$colIdx]) : '';
                    // Gỡ dấu nháy đơn chống công thức Excel do CsvSanitizerService thêm khi export
                    if (str_starts_with($cell, "'") && strlen($cell) > 1 && in_array($cell[1], ['=', '+', '-', '@'], true)) {
                        $cell = substr($cell, 1);
                    }
                    $assoc[$colKey] = $cell;
                }
            }

            $rawId = trim((string) ($assoc['id'] ?? ''));
            $idVal = ($rawId !== '' && ctype_digit($rawId) && (int) $rawId > 0) ? (int) $rawId : null;

            $nameVal = trim((string) ($assoc['name'] ?? ''));
            $rawSlug = trim((string) ($assoc['slug'] ?? ''));
            $slugVal = Str::slug($rawSlug !== '' ? $rawSlug : $nameVal);

            if ($idVal !== null) {
                $lookupIds[$idVal] = true;
            }
            if ($slugVal !== '') {
                $lookupSlugs[$slugVal] = true;
            }

            $parsedRows[] = [
                'line' => $lineNo,
                'id' => $idVal,
                'slug' => $slugVal,
                'assoc' => $assoc,
            ];
        }

        if ($parsedRows === []) {
            return $this->emptyStats();
        }

        // Bước 2: Tra cứu batch hiện có trong DB (tối đa 2 câu SELECT gọn nhẹ, không Eloquent overhead)
        /** @var array<int, array<string, mixed>> $byId */
        $byId = [];
        /** @var array<string, array<string, mixed>> $bySlug */
        $bySlug = [];

        if ($lookupIds !== []) {
            $idRows = DB::table('shop_products')
                ->select(self::PRODUCT_COMPARE_COLUMNS)
                ->whereIn('id', array_keys($lookupIds))
                ->get();

            foreach ($idRows as $r) {
                $arr = (array) $r;
                $byId[(int) $arr['id']] = $arr;
                $bySlug[(string) $arr['slug']] = $arr;
            }
        }

        if ($lookupSlugs !== []) {
            $missingSlugs = array_values(array_diff(array_keys($lookupSlugs), array_keys($bySlug)));
            if ($missingSlugs !== []) {
                $slugRows = DB::table('shop_products')
                    ->select(self::PRODUCT_COMPARE_COLUMNS)
                    ->whereIn('slug', $missingSlugs)
                    ->get();

                foreach ($slugRows as $r) {
                    $arr = (array) $r;
                    $byId[(int) $arr['id']] = $arr;
                    $bySlug[(string) $arr['slug']] = $arr;
                }
            }
        }

        $nowStr = now()->toDateTimeString();

        $createdCount = 0;
        $updatedCount = 0;
        $unchangedCount = 0;
        $updatedCellsCount = 0;
        $skippedCount = 0;
        $errors = [];

        /** @var array<int, array<string, mixed>> $pendingUpdatesById */
        $pendingUpdatesById = [];
        /** @var array<string, array<string, mixed>> $pendingInsertsBySlug */
        $pendingInsertsBySlug = [];

        // Bước 3: Đối chiếu từng dòng (ID -> Slug -> Tạo mới) & Diff chính xác từng ô
        foreach ($parsedRows as $entry) {
            $lineNo = $entry['line'];
            $idVal = $entry['id'];
            $slugVal = $entry['slug'];
            $assoc = $entry['assoc'];

            // 3.1. Xác định bản ghi mục tiêu: ưu tiên trùng ID, sau đó trùng Slug
            $existing = null;
            $matchedById = false;

            if ($idVal !== null && isset($byId[$idVal])) {
                $existing = $byId[$idVal];
                $matchedById = true;
            } elseif ($slugVal !== '' && isset($bySlug[$slugVal])) {
                $existing = $bySlug[$slugVal];
            }

            if ($existing !== null) {
                $existingId = (int) $existing['id'];
                $candidateAttrs = $this->extractAttributesForUpdate(
                    $assoc,
                    $presentCols,
                    $existing,
                    $categoriesBySlug,
                    $matchedById
                );

                // Kiểm tra lỗi validation cơ bản nếu ô affiliate_url có mặt và không rỗng nhưng sai định dạng URL
                if (array_key_exists('affiliate_url', $candidateAttrs)) {
                    $candUrl = (string) $candidateAttrs['affiliate_url'];
                    if ($candUrl === '' || filter_var($candUrl, FILTER_VALIDATE_URL) === false || ! preg_match('/^https?:\/\//i', $candUrl)) {
                        $skippedCount++;
                        $this->pushError($errors, $lineNo, 'Link Affiliate không hợp lệ (phải bắt đầu bằng https:// hoặc http://).');

                        continue;
                    }
                }

                // Phòng vệ xung đột slug khi cập nhật theo ID mà đổi sang slug của sản phẩm khác
                if (array_key_exists('slug', $candidateAttrs)) {
                    $newSlug = (string) $candidateAttrs['slug'];
                    if ($newSlug === '') {
                        unset($candidateAttrs['slug']);
                    } elseif ($newSlug !== (string) $existing['slug']) {
                        $owner = $bySlug[$newSlug] ?? null;
                        if (($owner !== null && (int) $owner['id'] !== $existingId) || isset($pendingInsertsBySlug[$newSlug])) {
                            $skippedCount++;
                            $this->pushError($errors, $lineNo, "Slug \"{$newSlug}\" đã thuộc về sản phẩm khác.");

                            continue;
                        }
                    }
                }

                // Tính toán diff từng ô (chỉ giữ lại các ô THỰC SỰ THAY ĐỔI)
                $dirty = [];
                foreach ($candidateAttrs as $col => $newVal) {
                    $currentVal = $existing[$col] ?? null;
                    if (! $this->isCellEqual($col, $currentVal, $newVal)) {
                        $dirty[$col] = $newVal;
                    }
                }

                // Tự động tính lại discount_percent nếu giá thay đổi
                if (array_key_exists('price_vnd', $dirty) || array_key_exists('original_price_vnd', $dirty)) {
                    $effPrice = array_key_exists('price_vnd', $dirty) ? (int) $dirty['price_vnd'] : (int) $existing['price_vnd'];
                    $effOrig = array_key_exists('original_price_vnd', $dirty)
                        ? ($dirty['original_price_vnd'] !== null ? (int) $dirty['original_price_vnd'] : null)
                        : ($existing['original_price_vnd'] !== null ? (int) $existing['original_price_vnd'] : null);
                    $newDiscount = ShopProduct::computeDiscountPercent($effPrice, $effOrig);
                    if ($newDiscount !== (int) $existing['discount_percent']) {
                        $dirty['discount_percent'] = $newDiscount;
                    }
                }

                // KHÔNG CÓ Ô NÀO THAY ĐỔI -> BỎ QUA 100% SQL UPDATE!
                if ($dirty === []) {
                    $unchangedCount++;

                    continue;
                }

                $updatedCellsCount += count($dirty);

                // Cập nhật snapshot RAM để nếu dòng sau trong cùng batch đụng lại sản phẩm này vẫn tính diff chính xác
                $oldSlug = (string) $existing['slug'];
                $mergedSnapshot = array_merge($existing, $dirty);
                $byId[$existingId] = $mergedSnapshot;
                if (isset($dirty['slug']) && (string) $dirty['slug'] !== $oldSlug) {
                    unset($bySlug[$oldSlug]);
                }
                $bySlug[(string) $mergedSnapshot['slug']] = $mergedSnapshot;

                if (! isset($pendingUpdatesById[$existingId])) {
                    $pendingUpdatesById[$existingId] = $dirty;
                    $updatedCount++;
                } else {
                    $pendingUpdatesById[$existingId] = array_merge($pendingUpdatesById[$existingId], $dirty);
                }

                continue;
            }

            // 3.2. Không trùng cả ID lẫn Slug -> TẠO MỚI SẢN PHẨM
            $name = trim((string) ($assoc['name'] ?? ''));
            $affUrl = trim((string) ($assoc['affiliate_url'] ?? ''));
            if ($name === '' || $affUrl === '' || filter_var($affUrl, FILTER_VALIDATE_URL) === false || ! preg_match('/^https?:\/\//i', $affUrl)) {
                $skippedCount++;
                $this->pushError($errors, $lineNo, 'Thiếu tên sản phẩm hoặc link Affiliate hợp lệ để tạo mới.');

                continue;
            }

            if ($slugVal === '') {
                $skippedCount++;
                $this->pushError($errors, $lineNo, 'Không thể tạo slug hợp lệ từ tên sản phẩm.');

                continue;
            }

            $newRecord = $this->buildInsertPayload($assoc, $slugVal, $categoriesBySlug, $fallbackCategoryId, $nowStr);

            // Nếu trong cùng batch có 2 dòng tạo mới trùng slug -> cập nhật ngay trên bản ghi đang chờ insert
            if (isset($pendingInsertsBySlug[$slugVal])) {
                $existingPending = $pendingInsertsBySlug[$slugVal];
                $newRecord['public_code'] = $existingPending['public_code'];
                $newRecord['created_at'] = $existingPending['created_at'];
                $pendingInsertsBySlug[$slugVal] = $newRecord;
            } else {
                $pendingInsertsBySlug[$slugVal] = $newRecord;
                $createdCount++;
            }
        }

        // Bước 4: Ghi DB siêu tốc trong 1 Transaction (Bulk Multi-Row INSERT + Column-Minimal UPDATE)
        if ($pendingInsertsBySlug !== [] || $pendingUpdatesById !== []) {
            try {
                DB::transaction(static function () use ($pendingInsertsBySlug, $pendingUpdatesById, $nowStr): void {
                    if ($pendingInsertsBySlug !== []) {
                        foreach (array_chunk(array_values($pendingInsertsBySlug), 150) as $insertChunk) {
                            DB::table('shop_products')->insert($insertChunk);
                        }
                    }

                    foreach ($pendingUpdatesById as $prodId => $dirtyCols) {
                        $dirtyCols['updated_at'] = $nowStr;
                        DB::table('shop_products')->where('id', $prodId)->update($dirtyCols);
                    }
                });
            } catch (QueryException $e) {
                // Phòng vệ đa luồng song song: nếu 2 luồng vô tình chèn cùng 1 slug mới tại cùng thời điểm -> xử lý an toàn từng dòng
                $fallback = $this->commitBatchIndividuallyOnRace(
                    $pendingInsertsBySlug,
                    $pendingUpdatesById,
                    $nowStr,
                    $errors
                );
                $createdCount = $fallback['created'];
                $updatedCount = $fallback['updated'];
                $unchangedCount += $fallback['unchanged'];
                $skippedCount += $fallback['skipped'];
            }
        }

        return [
            'created' => $createdCount,
            'updated' => $updatedCount,
            'unchanged' => $unchangedCount,
            'updated_cells' => $updatedCellsCount,
            'skipped' => $skippedCount,
            'processed' => count($parsedRows),
            'errors' => $errors,
        ];
    }

    /**
     * Trích xuất giá trị chuẩn hóa CHỈ cho những cột thực sự có mặt trong tiêu đề CSV.
     *
     * @param  array<string, string>  $assoc
     * @param  array<string, bool>  $presentCols
     * @param  array<string, mixed>  $existing
     * @param  array<string, int>  $categoriesBySlug
     * @return array<string, mixed>
     */
    protected function extractAttributesForUpdate(
        array $assoc,
        array $presentCols,
        array $existing,
        array $categoriesBySlug,
        bool $matchedById
    ): array {
        $attrs = [];
        $effectiveName = isset($presentCols['name']) && trim($assoc['name'] ?? '') !== ''
            ? Str::limit(trim($assoc['name']), 220, '')
            : (string) $existing['name'];

        if (isset($presentCols['category_slug']) && trim($assoc['category_slug'] ?? '') !== '') {
            $catSlug = Str::slug($assoc['category_slug']);
            if (isset($categoriesBySlug[$catSlug])) {
                $attrs['category_id'] = (int) $categoriesBySlug[$catSlug];
            }
        }

        if (isset($presentCols['name']) && trim($assoc['name'] ?? '') !== '') {
            $attrs['name'] = $effectiveName;
        }

        if ($matchedById && isset($presentCols['slug']) && trim($assoc['slug'] ?? '') !== '') {
            $attrs['slug'] = Str::limit(Str::slug($assoc['slug']), 190, '');
        }

        if (isset($presentCols['sku']) && trim($assoc['sku'] ?? '') !== '') {
            $attrs['sku'] = Str::limit(trim($assoc['sku']), 60, '');
        }

        if (isset($presentCols['price_vnd']) && trim($assoc['price_vnd'] ?? '') !== '') {
            $attrs['price_vnd'] = $this->parseVndInt($assoc['price_vnd']);
        }

        if (isset($presentCols['original_price_vnd'])) {
            $orig = trim($assoc['original_price_vnd'] ?? '');
            $attrs['original_price_vnd'] = $orig !== '' ? max(0, $this->parseVndInt($orig)) ?: null : null;
        }

        if (isset($presentCols['affiliate_url']) && trim($assoc['affiliate_url'] ?? '') !== '') {
            $attrs['affiliate_url'] = trim($assoc['affiliate_url']);
        }

        // Cột `images`: tên ảnh kèm đuôi cách nhau dấu phẩy -> ảnh đầu = ảnh chính, ảnh sau = ảnh phụ
        if (isset($presentCols['images'])) {
            $rawImages = trim($assoc['images'] ?? '');
            if ($rawImages !== '') {
                if (in_array(strtoupper($rawImages), ['CLEAR', 'NONE', '-'], true)) {
                    $attrs['cover_image_url'] = null;
                    $attrs['thumbnail_url'] = null;
                    $attrs['gallery_json'] = json_encode([], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                } else {
                    $parsedMedia = $this->parseImagesColumn($rawImages, $effectiveName);
                    if ($parsedMedia['cover'] !== null) {
                        $attrs['cover_image_url'] = $parsedMedia['cover'];
                        if (! $this->isCellEqual('cover_image_url', $existing['cover_image_url'] ?? null, $parsedMedia['cover']) || empty($existing['thumbnail_url'])) {
                            $attrs['thumbnail_url'] = $parsedMedia['cover'];
                        }
                        $attrs['gallery_json'] = json_encode($parsedMedia['gallery'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    }
                }
            }
        }

        if (isset($presentCols['image_alt'])) {
            $val = trim($assoc['image_alt'] ?? '');
            if ($val !== '') {
                $attrs['image_alt'] = Str::limit($val, 220, '');
            }
        }

        if (isset($presentCols['wedding_stage_tag'])) {
            $val = trim($assoc['wedding_stage_tag'] ?? '');
            $attrs['wedding_stage_tag'] = $val !== '' ? Str::limit($val, 80, '') : null;
        }

        if (isset($presentCols['recommended_days_before'])) {
            $val = trim($assoc['recommended_days_before'] ?? '');
            $attrs['recommended_days_before'] = $val !== '' ? max(0, min(365, (int) $val)) : null;
        }

        if (isset($presentCols['voucher_code'])) {
            $val = trim($assoc['voucher_code'] ?? '');
            $attrs['voucher_code'] = $val !== '' ? Str::limit($val, 80, '') : null;
        }

        if (isset($presentCols['voucher_note'])) {
            $val = trim($assoc['voucher_note'] ?? '');
            $attrs['voucher_note'] = $val !== '' ? Str::limit($val, 220, '') : null;
        }

        if (isset($presentCols['platform_label']) && trim($assoc['platform_label'] ?? '') !== '') {
            $attrs['platform_label'] = Str::limit(trim($assoc['platform_label']), 80, '');
        }

        if (isset($presentCols['sold_display'])) {
            $val = trim($assoc['sold_display'] ?? '');
            $attrs['sold_display'] = $val !== '' ? Str::limit($val, 60, '') : null;
        }

        if (isset($presentCols['short_summary'])) {
            $val = trim($assoc['short_summary'] ?? '');
            $attrs['short_summary'] = $val !== '' ? Str::limit($val, 400, '') : null;
        }

        if (isset($presentCols['highlights'])) {
            $highlights = $this->parseHighlightsColumn($assoc['highlights'] ?? '');
            $attrs['highlights_json'] = json_encode($highlights, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        if (isset($presentCols['specs'])) {
            $specs = $this->parseSpecsColumn($assoc['specs'] ?? '');
            $attrs['specs_json'] = json_encode($specs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        if (isset($presentCols['wedding_tip_note'])) {
            $val = trim($assoc['wedding_tip_note'] ?? '');
            $attrs['wedding_tip_note'] = $val !== '' ? Str::limit($val, 360, '') : null;
        }

        if (isset($presentCols['editorial_rating'])) {
            $rawRating = trim($assoc['editorial_rating'] ?? '');
            if ($rawRating === '') {
                $attrs['editorial_rating'] = null;
            } else {
                $num = (float) str_replace(',', '.', $rawRating);
                $attrs['editorial_rating'] = ($num >= 1.0 && $num <= 5.0) ? round($num, 1) : null;
            }
        }

        if (isset($presentCols['editorial_review_note'])) {
            $val = trim($assoc['editorial_review_note'] ?? '');
            $attrs['editorial_review_note'] = $val !== '' ? Str::limit($val, 2000, '') : null;
        }

        if (isset($presentCols['meta_title'])) {
            $val = trim($assoc['meta_title'] ?? '');
            $attrs['meta_title'] = $val !== '' ? Str::limit($val, 180, '') : null;
        }

        if (isset($presentCols['meta_description'])) {
            $val = trim($assoc['meta_description'] ?? '');
            $attrs['meta_description'] = $val !== '' ? Str::limit($val, 320, '') : null;
        }

        if (isset($presentCols['meta_keywords'])) {
            $val = trim($assoc['meta_keywords'] ?? '');
            $attrs['meta_keywords'] = $val !== '' ? Str::limit($val, 255, '') : null;
        }

        if (isset($presentCols['is_featured']) && trim($assoc['is_featured'] ?? '') !== '') {
            $attrs['is_featured'] = $this->parseBoolInt($assoc['is_featured'], false);
        }

        if (isset($presentCols['is_active']) && trim($assoc['is_active'] ?? '') !== '') {
            $attrs['is_active'] = $this->parseBoolInt($assoc['is_active'], true);
        }

        if (isset($presentCols['in_stock']) && trim($assoc['in_stock'] ?? '') !== '') {
            $attrs['in_stock'] = $this->parseBoolInt($assoc['in_stock'], true);
        }

        if (isset($presentCols['sort_order']) && trim($assoc['sort_order'] ?? '') !== '') {
            $attrs['sort_order'] = max(0, (int) $assoc['sort_order']);
        }

        return $attrs;
    }

    /**
     * Xây dựng bản ghi đầy đủ để Bulk INSERT 1 sản phẩm mới.
     *
     * @param  array<string, string>  $assoc
     * @param  array<string, int>  $categoriesBySlug
     * @return array<string, mixed>
     */
    protected function buildInsertPayload(
        array $assoc,
        string $slugVal,
        array $categoriesBySlug,
        int $fallbackCategoryId,
        string $nowStr
    ): array {
        $name = Str::limit(trim($assoc['name'] ?? ''), 220, '');
        $catSlug = Str::slug($assoc['category_slug'] ?? '');
        $catId = (int) ($categoriesBySlug[$catSlug] ?? $fallbackCategoryId);

        $priceVnd = $this->parseVndInt($assoc['price_vnd'] ?? '0');
        $origRaw = trim($assoc['original_price_vnd'] ?? '');
        $origVnd = $origRaw !== '' ? ($this->parseVndInt($origRaw) ?: null) : null;

        $publicCode = bin2hex(random_bytes(6));
        $rawSku = trim($assoc['sku'] ?? '');
        $sku = $rawSku !== '' ? Str::limit($rawSku, 60, '') : ('MH-SP-'.strtoupper(substr($publicCode, 0, 6)));

        $parsedMedia = $this->parseImagesColumn($assoc['images'] ?? '', $name);
        $highlights = $this->parseHighlightsColumn($assoc['highlights'] ?? '');
        $specs = $this->parseSpecsColumn($assoc['specs'] ?? '');

        $rawRating = trim($assoc['editorial_rating'] ?? '');
        $rating = null;
        if ($rawRating !== '') {
            $num = (float) str_replace(',', '.', $rawRating);
            if ($num >= 1.0 && $num <= 5.0) {
                $rating = round($num, 1);
            }
        }

        $daysRaw = trim($assoc['recommended_days_before'] ?? '');
        $daysBefore = $daysRaw !== '' ? max(0, min(365, (int) $daysRaw)) : 14;

        $imageAlt = trim($assoc['image_alt'] ?? '') !== ''
            ? Str::limit(trim($assoc['image_alt']), 220, '')
            : Str::limit($name.' — Phụ kiện cưới tuyển chọn Mây Hẹn', 220, '');

        return [
            'category_id' => $catId,
            'public_code' => $publicCode,
            'name' => $name,
            'slug' => Str::limit($slugVal, 190, ''),
            'sku' => $sku,
            'price_vnd' => $priceVnd,
            'original_price_vnd' => $origVnd,
            'discount_percent' => ShopProduct::computeDiscountPercent($priceVnd, $origVnd),
            'voucher_code' => trim($assoc['voucher_code'] ?? '') !== '' ? Str::limit(trim($assoc['voucher_code']), 80, '') : null,
            'voucher_note' => trim($assoc['voucher_note'] ?? '') !== '' ? Str::limit(trim($assoc['voucher_note']), 220, '') : null,
            'affiliate_url' => trim($assoc['affiliate_url'] ?? ''),
            'platform_label' => trim($assoc['platform_label'] ?? '') !== '' ? Str::limit(trim($assoc['platform_label']), 80, '') : 'Gian Hàng Chính Hãng',
            'sold_display' => trim($assoc['sold_display'] ?? '') !== '' ? Str::limit(trim($assoc['sold_display']), 60, '') : null,
            'thumbnail_url' => $parsedMedia['cover'],
            'cover_image_url' => $parsedMedia['cover'],
            'image_alt' => $imageAlt,
            'gallery_json' => json_encode($parsedMedia['gallery'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'short_summary' => trim($assoc['short_summary'] ?? '') !== '' ? Str::limit(trim($assoc['short_summary']), 400, '') : null,
            'highlights_json' => json_encode($highlights, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'specs_json' => json_encode($specs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'wedding_stage_tag' => trim($assoc['wedding_stage_tag'] ?? '') !== '' ? Str::limit(trim($assoc['wedding_stage_tag']), 80, '') : null,
            'recommended_days_before' => $daysBefore,
            'wedding_tip_note' => trim($assoc['wedding_tip_note'] ?? '') !== '' ? Str::limit(trim($assoc['wedding_tip_note']), 360, '') : null,
            'content_html' => null,
            'editorial_rating' => $rating,
            'editorial_review_note' => trim($assoc['editorial_review_note'] ?? '') !== '' ? Str::limit(trim($assoc['editorial_review_note']), 2000, '') : null,
            'meta_title' => trim($assoc['meta_title'] ?? '') !== '' ? Str::limit(trim($assoc['meta_title']), 180, '') : null,
            'meta_description' => trim($assoc['meta_description'] ?? '') !== '' ? Str::limit(trim($assoc['meta_description']), 320, '') : null,
            'meta_keywords' => trim($assoc['meta_keywords'] ?? '') !== '' ? Str::limit(trim($assoc['meta_keywords']), 255, '') : null,
            'canonical_override' => null,
            'is_featured' => $this->parseBoolInt($assoc['is_featured'] ?? '0', false),
            'is_active' => $this->parseBoolInt($assoc['is_active'] ?? '1', true),
            'in_stock' => $this->parseBoolInt($assoc['in_stock'] ?? '1', true),
            'sort_order' => max(0, (int) ($assoc['sort_order'] ?? 0)),
            'view_count' => 0,
            'click_count' => 0,
            'related_product_ids_json' => json_encode([], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => $nowStr,
            'updated_at' => $nowStr,
        ];
    }

    /**
     * Phân tích cột `images` (`anh-1.jpg, anh-2.jpg, anh-3.webp`):
     * - Ảnh đầu tiên = ảnh chính (`cover_image_url` + `thumbnail_url`).
     * - Các ảnh tiếp theo = danh sách ảnh phụ (`gallery_json`).
     *
     * @return array{cover: ?string, gallery: list<array{cover: string, thumb: string, alt: string}>}
     */
    public function parseImagesColumn(string $rawImages, string $productName = ''): array
    {
        $parts = preg_split('/\s*[,;\r\n]+\s*/', trim($rawImages)) ?: [];
        $resolvedUrls = [];

        foreach ($parts as $token) {
            $url = $this->imageService->resolveCsvImageTokenToUrl($token);
            if ($url !== null && ! in_array($url, $resolvedUrls, true)) {
                $resolvedUrls[] = $url;
            }
        }

        if ($resolvedUrls === []) {
            return ['cover' => null, 'gallery' => []];
        }

        $cover = array_shift($resolvedUrls);
        $gallery = [];
        foreach (array_slice($resolvedUrls, 0, 12) as $idx => $subUrl) {
            $gallery[] = [
                'cover' => $subUrl,
                'thumb' => $subUrl,
                'alt' => $productName !== '' ? ($productName.' - góc '.($idx + 2)) : '',
            ];
        }

        return [
            'cover' => $cover,
            'gallery' => $gallery,
        ];
    }

    /**
     * So sánh đẳng thức chuẩn hóa từng ô để tuyệt đối không update thừa khi dữ liệu giống hệt DB.
     */
    protected function isCellEqual(string $col, mixed $currentVal, mixed $newVal): bool
    {
        // Cột số nguyên
        if (in_array($col, ['category_id', 'price_vnd', 'original_price_vnd', 'discount_percent', 'recommended_days_before', 'sort_order'], true)) {
            if ($currentVal === null && $newVal === null) {
                return true;
            }
            if ($currentVal === null || $newVal === null) {
                return false;
            }

            return (int) $currentVal === (int) $newVal;
        }

        // Cột boolean (0/1)
        if (in_array($col, ['is_featured', 'is_active', 'in_stock'], true)) {
            return (int) ((bool) $currentVal) === (int) ((bool) $newVal);
        }

        // Cột điểm thập phân (1 chữ số thập phân)
        if ($col === 'editorial_rating') {
            if ($currentVal === null && $newVal === null) {
                return true;
            }
            if ($currentVal === null || $newVal === null) {
                return false;
            }

            return number_format((float) $currentVal, 1, '.', '') === number_format((float) $newVal, 1, '.', '');
        }

        // Cột JSON ảnh phụ: so sánh đúng thứ tự URL ảnh phụ (bỏ qua khác biệt alt phụ tự sinh)
        if ($col === 'gallery_json') {
            $curArr = is_string($currentVal) ? (json_decode($currentVal, true) ?: []) : (is_array($currentVal) ? $currentVal : []);
            $newArr = is_string($newVal) ? (json_decode($newVal, true) ?: []) : (is_array($newVal) ? $newVal : []);

            $curUrls = array_values(array_map(static fn ($g): string => is_array($g) ? trim((string) ($g['cover'] ?? '')) : '', $curArr));
            $newUrls = array_values(array_map(static fn ($g): string => is_array($g) ? trim((string) ($g['cover'] ?? '')) : '', $newArr));

            return $curUrls === $newUrls;
        }

        // Cột JSON mảng highlights / specs
        if (in_array($col, ['highlights_json', 'specs_json'], true)) {
            $curArr = is_string($currentVal) ? (json_decode($currentVal, true) ?: []) : (is_array($currentVal) ? $currentVal : []);
            $newArr = is_string($newVal) ? (json_decode($newVal, true) ?: []) : (is_array($newVal) ? $newVal : []);

            return $curArr === $newArr;
        }

        // Cột chuỗi thông thường
        $curStr = $currentVal === null ? '' : trim((string) $currentVal);
        $newStr = $newVal === null ? '' : trim((string) $newVal);

        return $curStr === $newStr;
    }

    /**
     * Phòng vệ an toàn khi 2 luồng nhập song song đụng trùng khóa unique: xử lý lại từng dòng không mất dữ liệu.
     *
     * @param  array<string, array<string, mixed>>  $pendingInsertsBySlug
     * @param  array<int, array<string, mixed>>  $pendingUpdatesById
     * @param  list<array{line: int, reason: string}>  $errors
     * @return array{created: int, updated: int, unchanged: int, skipped: int}
     */
    protected function commitBatchIndividuallyOnRace(
        array $pendingInsertsBySlug,
        array $pendingUpdatesById,
        string $nowStr,
        array &$errors
    ): array {
        $created = 0;
        $updated = 0;
        $unchanged = 0;
        $skipped = 0;

        foreach ($pendingUpdatesById as $prodId => $dirtyCols) {
            try {
                $dirtyCols['updated_at'] = $nowStr;
                DB::table('shop_products')->where('id', $prodId)->update($dirtyCols);
                $updated++;
            } catch (QueryException) {
                $skipped++;
                $this->pushError($errors, 0, "Không thể cập nhật ID #{$prodId} do xung đột dữ liệu song song.");
            }
        }

        foreach ($pendingInsertsBySlug as $slug => $record) {
            try {
                DB::table('shop_products')->insert($record);
                $created++;
            } catch (QueryException) {
                $existing = DB::table('shop_products')->where('slug', $slug)->first();
                if ($existing !== null) {
                    $existingArr = (array) $existing;
                    $dirty = [];
                    foreach ($record as $k => $v) {
                        if (in_array($k, ['public_code', 'created_at', 'updated_at', 'view_count', 'click_count', 'related_product_ids_json'], true)) {
                            continue;
                        }
                        if (! $this->isCellEqual($k, $existingArr[$k] ?? null, $v)) {
                            $dirty[$k] = $v;
                        }
                    }
                    if ($dirty === []) {
                        $unchanged++;
                    } else {
                        $dirty['updated_at'] = $nowStr;
                        DB::table('shop_products')->where('id', (int) $existing->id)->update($dirty);
                        $updated++;
                    }
                } else {
                    $skipped++;
                }
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'unchanged' => $unchanged,
            'skipped' => $skipped,
        ];
    }

    protected function formatImagesForCsv(?string $coverUrl, mixed $galleryJson): string
    {
        $names = [];
        $coverName = $this->imageService->extractCsvImageFilename($coverUrl);
        if ($coverName !== '') {
            $names[] = $coverName;
        }

        $gallery = is_string($galleryJson) ? (json_decode($galleryJson, true) ?: []) : (is_array($galleryJson) ? $galleryJson : []);
        foreach ($gallery as $item) {
            if (! is_array($item)) {
                continue;
            }
            $name = $this->imageService->extractCsvImageFilename((string) ($item['cover'] ?? $item['url'] ?? ''));
            if ($name !== '' && ! in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        return implode(', ', $names);
    }

    protected function formatHighlightsForCsv(mixed $highlightsJson): string
    {
        $arr = is_string($highlightsJson) ? (json_decode($highlightsJson, true) ?: []) : (is_array($highlightsJson) ? $highlightsJson : []);
        $clean = array_values(array_filter(array_map(static fn ($v): string => trim((string) $v), $arr)));

        return implode(' | ', $clean);
    }

    protected function formatSpecsForCsv(mixed $specsJson): string
    {
        $arr = is_string($specsJson) ? (json_decode($specsJson, true) ?: []) : (is_array($specsJson) ? $specsJson : []);
        $pairs = [];
        foreach ($arr as $spec) {
            if (is_array($spec) && ! empty($spec['label']) && ! empty($spec['value'])) {
                $pairs[] = trim((string) $spec['label']).': '.trim((string) $spec['value']);
            }
        }

        return implode(' | ', $pairs);
    }

    /**
     * @return list<string>
     */
    protected function parseHighlightsColumn(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        $parts = preg_split('/\s*\|\s*|\r\n|\r|\n/', $trimmed) ?: [];
        $out = [];
        foreach ($parts as $line) {
            $clean = trim(preg_replace('/^[\-\•\✦\*]+\s*/u', '', trim($line)) ?? '');
            if ($clean !== '') {
                $out[] = Str::limit($clean, 220, '');
            }
        }

        return array_slice($out, 0, 8);
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    protected function parseSpecsColumn(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        $parts = preg_split('/\s*\|\s*|\r\n|\r|\n/', $trimmed) ?: [];
        $out = [];
        foreach ($parts as $part) {
            if (! str_contains($part, ':')) {
                continue;
            }
            [$lbl, $val] = explode(':', $part, 2);
            $lbl = trim($lbl);
            $val = trim($val);
            if ($lbl !== '' && $val !== '') {
                $out[] = [
                    'label' => Str::limit($lbl, 100, ''),
                    'value' => Str::limit($val, 220, ''),
                ];
            }
        }

        return array_slice($out, 0, 16);
    }

    protected function parseVndInt(string $raw): int
    {
        $digits = preg_replace('/[^0-9]/', '', $raw) ?: '0';

        return max(0, (int) $digits);
    }

    protected function parseBoolInt(string $raw, bool $default): int
    {
        $lower = strtolower(trim($raw));
        if ($lower === '') {
            return $default ? 1 : 0;
        }
        if (in_array($lower, ['1', 'true', 'yes', 'co', 'có', 'on'], true)) {
            return 1;
        }
        if (in_array($lower, ['0', 'false', 'no', 'khong', 'không', 'off'], true)) {
            return 0;
        }

        return $default ? 1 : 0;
    }

    /**
     * @param  array<int, mixed>  $row
     */
    protected function isEmptyCsvRow(array $row): bool
    {
        if ($row === [null]) {
            return true;
        }

        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $totals
     * @param  array<string, mixed>  $res
     */
    protected function mergeStats(array &$totals, array $res): void
    {
        $totals['created'] += $res['created'];
        $totals['updated'] += $res['updated'];
        $totals['unchanged'] += $res['unchanged'];
        $totals['updated_cells'] += $res['updated_cells'];
        $totals['skipped'] += $res['skipped'];
        $totals['processed'] += $res['processed'];

        foreach ($res['errors'] as $err) {
            if (count($totals['errors']) < 50) {
                $totals['errors'][] = $err;
            }
        }
    }

    /**
     * @param  list<array{line: int, reason: string}>  $errors
     */
    protected function pushError(array &$errors, int $line, string $reason): void
    {
        if (count($errors) < 50) {
            $errors[] = ['line' => $line, 'reason' => $reason];
        }
    }

    /**
     * @return array{created: int, updated: int, unchanged: int, updated_cells: int, skipped: int, processed: int, errors: list<array{line: int, reason: string}>}
     */
    protected function emptyStats(?string $errorReason = null): array
    {
        return [
            'created' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'updated_cells' => 0,
            'skipped' => 0,
            'processed' => 0,
            'errors' => $errorReason !== null ? [['line' => 0, 'reason' => $errorReason]] : [],
        ];
    }
}

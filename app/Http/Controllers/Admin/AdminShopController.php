<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Client\SitemapController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveShopCategoryRequest;
use App\Http\Requests\Admin\SaveShopProductRequest;
use App\Models\ShopCategory;
use App\Models\ShopOutboundClick;
use App\Models\ShopProduct;
use App\Services\Admin\AdminSidebarBadgeService;
use App\Services\AuditLogger;
use App\Services\Shop\ShopCsvService;
use App\Services\Shop\ShopImageService;
use Database\Seeders\ShopInitialCategorySeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminShopController extends Controller
{
    public function __construct(
        protected ShopImageService $imageService,
        protected ShopCsvService $csvService
    ) {}

    /**
     * Bảng điều khiển KPI Affiliate & Danh sách sản phẩm có Sửa nhanh trực tiếp trên bảng (/admin/shop).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('category_id', 0);
        $stage = trim((string) $request->query('stage', ''));
        $status = trim((string) $request->query('status', ''));
        $sort = trim((string) $request->query('sort', 'priority'));

        $query = ShopProduct::query()->with('category');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%')
                    ->orWhere('public_code', 'like', '%'.$search.'%');
            });
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        if ($stage !== '') {
            $query->where('wedding_stage_tag', $stage);
        }

        match ($status) {
            'active' => $query->where('is_active', true),
            'hidden' => $query->where('is_active', false),
            'featured' => $query->where('is_featured', true),
            'out_of_stock' => $query->where('in_stock', false),
            default => null,
        };

        match ($sort) {
            'clicks_desc' => $query->orderByDesc('click_count')->orderByDesc('id'),
            'views_desc' => $query->orderByDesc('view_count')->orderByDesc('id'),
            'newest' => $query->orderByDesc('id'),
            'price_asc' => $query->orderBy('price_vnd')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price_vnd')->orderBy('id'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id'),
        };

        $products = $query->paginate(20)->withQueryString();
        $categories = ShopCategory::query()->withCount('products')->orderBy('sort_order')->orderBy('name')->get();

        // KPI Doanh thu & Chuyển đổi Affiliate
        $totalProducts = ShopProduct::query()->count();
        $activeProducts = ShopProduct::query()->where('is_active', true)->count();
        $totalViews = (int) ShopProduct::query()->sum('view_count');
        $totalClicks = (int) ShopProduct::query()->sum('click_count');
        $clicks7d = ShopOutboundClick::query()->where('clicked_at', '>=', now()->subDays(7))->count();
        $clicks30d = ShopOutboundClick::query()->where('clicked_at', '>=', now()->subDays(30))->count();
        $overallCtr = $totalViews > 0 ? round(($totalClicks / $totalViews) * 100, 1) : 0.0;

        $topPerformers = ShopProduct::query()
            ->with('category')
            ->where('click_count', '>', 0)
            ->orderByDesc('click_count')
            ->limit(5)
            ->get();

        $placementBreakdown = ShopOutboundClick::query()
            ->select('placement', DB::raw('COUNT(*) as total'))
            ->where('clicked_at', '>=', now()->subDays(30))
            ->groupBy('placement')
            ->pluck('total', 'placement')
            ->all();

        return view('admin.pages.shop.index', [
            'products' => $products,
            'categories' => $categories,
            'stages' => ShopProduct::WEDDING_STAGES,
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'stage' => $stage,
                'status' => $status,
                'sort' => $sort,
            ],
            'kpis' => [
                'total_products' => $totalProducts,
                'active_products' => $activeProducts,
                'active_categories' => $categories->where('is_active', true)->count(),
                'total_views' => $totalViews,
                'total_clicks' => $totalClicks,
                'clicks_7d' => $clicks7d,
                'clicks_30d' => $clicks30d,
                'overall_ctr' => $overallCtr,
            ],
            'topPerformers' => $topPerformers,
            'placementBreakdown' => $placementBreakdown,
        ]);
    }

    /**
     * Form thêm mới sản phẩm siêu tốc (/admin/shop/products/create).
     */
    public function create(): View|RedirectResponse
    {
        $categories = ShopCategory::query()->orderBy('sort_order')->orderBy('name')->get();
        if ($categories->isEmpty()) {
            app(ShopInitialCategorySeeder::class)->run();
            $categories = ShopCategory::query()->orderBy('sort_order')->orderBy('name')->get();
        }

        $candidateBundles = ShopProduct::query()
            ->select(['id', 'name', 'price_vnd', 'category_id'])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(150)
            ->get();

        return view('admin.pages.shop.form', [
            'product' => new ShopProduct([
                'is_active' => true,
                'in_stock' => true,
                'is_featured' => false,
                'sort_order' => 0,
                'platform_label' => 'Gian Hàng Chính Hãng',
                'recommended_days_before' => 14,
                'editorial_rating' => 4.9,
            ]),
            'categories' => $categories,
            'stages' => ShopProduct::WEDDING_STAGES,
            'candidateBundles' => $candidateBundles,
            'isEdit' => false,
        ]);
    }

    /**
     * Lưu sản phẩm mới.
     */
    public function store(SaveShopProductRequest $request): RedirectResponse
    {
        $payload = $this->extractProductPayload($request);
        $product = DB::transaction(static fn (): ShopProduct => ShopProduct::query()->create($payload));

        $this->refreshShopCaches();

        AuditLogger::log(
            'SHOP_PRODUCT_CREATED',
            'ShopProduct',
            $product->id,
            "Thêm sản phẩm Shop Affiliate: \"{$product->name}\" ({$product->formattedPrice()})"
        );

        if ($request->input('after_save') === 'create_another') {
            return redirect()
                ->route('admin.shop.products.create')
                ->with('success', "Đã thêm \"{$product->name}\"! Bạn có thể tiếp tục nhập sản phẩm tiếp theo ngay.");
        }

        return redirect()
            ->route('admin.shop.index')
            ->with('success', "Đã thêm sản phẩm \"{$product->name}\" và cập nhật sitemap-shop.xml thành công.");
    }

    /**
     * Form chỉnh sửa chi tiết sản phẩm (/admin/shop/products/{id}/edit).
     */
    public function edit(int $id): View
    {
        $product = ShopProduct::query()->findOrFail($id);
        $categories = ShopCategory::query()->orderBy('sort_order')->orderBy('name')->get();
        $candidateBundles = ShopProduct::query()
            ->select(['id', 'name', 'price_vnd', 'category_id'])
            ->where('id', '!=', $product->id)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(150)
            ->get();

        return view('admin.pages.shop.form', [
            'product' => $product,
            'categories' => $categories,
            'stages' => ShopProduct::WEDDING_STAGES,
            'candidateBundles' => $candidateBundles,
            'isEdit' => true,
        ]);
    }

    /**
     * Cập nhật chi tiết sản phẩm.
     */
    public function update(SaveShopProductRequest $request, int $id): RedirectResponse
    {
        $product = ShopProduct::query()->findOrFail($id);
        $payload = $this->extractProductPayload($request, $product);

        DB::transaction(static function () use ($product, $payload): void {
            $product->update($payload);
        });

        $this->refreshShopCaches();

        AuditLogger::log(
            'SHOP_PRODUCT_UPDATED',
            'ShopProduct',
            $product->id,
            "Cập nhật sản phẩm Shop Affiliate: \"{$product->name}\" ({$product->formattedPrice()})"
        );

        if ($request->input('after_save') === 'stay') {
            return redirect()
                ->route('admin.shop.products.edit', $product->id)
                ->with('success', "Đã lưu thay đổi cho \"{$product->name}\".");
        }

        return redirect()
            ->route('admin.shop.index')
            ->with('success', "Đã cập nhật sản phẩm \"{$product->name}\" thành công.");
    }

    /**
     * Sửa nhanh trực tiếp trên bảng danh sách (Giá, Giá gốc, Link Shopee, Thứ tự, Ẩn/Hiện, Nhãn Hot).
     */
    public function quickUpdate(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $product = ShopProduct::query()->findOrFail($id);

        if ($request->has('toggle_field')) {
            $field = (string) $request->input('toggle_field');
            if (in_array($field, ['is_active', 'is_featured', 'in_stock'], true)) {
                $product->{$field} = ! (bool) $product->{$field};
                $product->save();
                $this->refreshShopCaches();

                $msg = "Đã cập nhật trạng thái sản phẩm \"{$product->name}\".";
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'field' => $field,
                        'value' => (bool) $product->{$field},
                        'message' => $msg,
                    ]);
                }

                return back()->with('success', $msg);
            }
        }

        $cleanPrice = (int) (preg_replace('/[^0-9]/', '', (string) $request->input('price_vnd', (string) $product->price_vnd)) ?: '0');
        $origRaw = trim((string) $request->input('original_price_vnd', ''));
        $cleanOrig = $origRaw !== '' ? (int) (preg_replace('/[^0-9]/', '', $origRaw) ?: '0') : null;
        if ($cleanOrig !== null && $cleanOrig <= 0) {
            $cleanOrig = null;
        }

        $affiliateUrl = trim((string) $request->input('affiliate_url', $product->getRawOriginal('affiliate_url') ?: $product->affiliate_url));
        if ($affiliateUrl === '' || filter_var($affiliateUrl, FILTER_VALIDATE_URL) === false || ! preg_match('/^https?:\/\//i', $affiliateUrl)) {
            $err = 'Đường dẫn Shopee Affiliate không hợp lệ (cần bắt đầu bằng https:// hoặc http://).';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $err], 422);
            }

            return back()->with('error', $err);
        }

        $product->update([
            'price_vnd' => max(0, $cleanPrice),
            'original_price_vnd' => $cleanOrig,
            'affiliate_url' => $affiliateUrl,
            'sort_order' => max(0, (int) $request->input('sort_order', $product->sort_order)),
        ]);

        $this->refreshShopCaches();

        $msg = "Đã lưu nhanh giá & link Affiliate cho \"{$product->name}\" ({$product->formattedPrice()}, -{$product->discount_percent}%).";
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'formatted_price' => $product->formattedPrice(),
                'discount_percent' => $product->discount_percent,
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Nhân bản 1 chạm sản phẩm cùng nhóm -> mở thẳng màn hình sửa bản sao để thay ảnh & link Shopee trong 15 giây.
     */
    public function duplicate(int $id): RedirectResponse
    {
        $source = ShopProduct::query()->findOrFail($id);
        $copySuffix = strtolower(Str::random(4));

        $clone = $source->replicate([
            'public_code',
            'slug',
            'sku',
            'view_count',
            'click_count',
        ]);

        $clone->public_code = ShopProduct::generateUniquePublicCode();
        $clone->name = Str::limit($source->name.' (Bản sao)', 220, '');
        $clone->slug = Str::limit($source->slug, 175, '').'-'.$copySuffix;
        $clone->sku = 'MH-SP-'.strtoupper(substr($clone->public_code, 0, 6));
        $clone->affiliate_url = (string) $source->getAttribute('affiliate_url');
        $clone->view_count = 0;
        $clone->click_count = 0;
        $clone->is_active = false;
        $clone->save();

        $this->refreshShopCaches();

        return redirect()
            ->route('admin.shop.products.edit', $clone->id)
            ->with('success', 'Đã nhân bản sản phẩm! Bản sao đang tạm ẩn — bạn chỉ cần thay Tên, Ảnh và Link Shopee rồi bật Hiển thị.');
    }

    /**
     * Xóa sản phẩm.
     */
    public function destroy(int $id): RedirectResponse
    {
        $product = ShopProduct::query()->findOrFail($id);
        $name = $product->name;

        $this->imageService->deleteOwnedProductImage($product->cover_image_url, $product->id);
        $this->imageService->deleteOwnedProductImage($product->thumbnail_url, $product->id);
        foreach ((array) ($product->gallery_json ?? []) as $g) {
            if (is_array($g)) {
                $this->imageService->deleteOwnedProductImage($g['cover'] ?? null, $product->id);
                $this->imageService->deleteOwnedProductImage($g['thumb'] ?? null, $product->id);
            }
        }

        $product->delete();
        $this->refreshShopCaches();

        AuditLogger::log(
            'SHOP_PRODUCT_DELETED',
            'ShopProduct',
            $id,
            "Xóa sản phẩm Shop Affiliate: \"{$name}\""
        );

        return redirect()
            ->route('admin.shop.index')
            ->with('success', "Đã xóa sản phẩm \"{$name}\" và cập nhật lại sitemap.");
    }

    /**
     * API Upload Ảnh 3-trong-1: Kéo thả file, Dán Ctrl+V từ bộ nhớ tạm (Base64) hoặc Tải ảnh từ URL ngoài -> nén WebP 800×800 & 400×400 cục bộ.
     */
    public function uploadMediaAjax(Request $request): JsonResponse
    {
        $slugHint = trim((string) $request->input('slug_hint', 'phu-kien-cuoi')) ?: 'phu-kien-cuoi';

        try {
            if ($request->hasFile('image_file')) {
                $request->validate([
                    'image_file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,avif', 'max:12288'],
                ]);
                $stored = $this->imageService->storeUploadedProductImage($request->file('image_file'), $slugHint);
            } elseif ($request->filled('image_base64')) {
                $stored = $this->imageService->storeBase64ProductImage((string) $request->input('image_base64'), $slugHint);
            } elseif ($request->filled('image_url')) {
                $stored = $this->imageService->storeRemoteProductImage((string) $request->input('image_url'), $slugHint);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy dữ liệu ảnh (tệp tải lên, ảnh dán Ctrl+V hoặc đường dẫn ảnh).',
                ], 422);
            }

            return response()->json([
                'success' => true,
                'cover' => $stored['cover'],
                'thumb' => $stored['thumb'],
                'filename' => $stored['filename'],
                'replaced' => $stored['replaced'],
                'cover_full_url' => asset(ltrim($stored['cover'], '/')),
                'thumb_full_url' => asset(ltrim($stored['thumb'], '/')),
                'message' => $stored['replaced']
                    ? "Đã ghi đè ảnh \"{$stored['filename']}\" giữ nguyên tên gốc!"
                    : "Đã lưu ảnh \"{$stored['filename']}\" giữ nguyên tên gốc!",
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * API Tải Lên Hàng Loạt Ảnh Sản Phẩm Theo Batch (Giữ nguyên 100% tên gốc, trùng tên tự ghi đè, không tiền tố/hậu tố).
     */
    public function bulkUploadMediaAjax(Request $request): JsonResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:20'],
            'images.*' => ['required', 'file', 'max:12288'],
        ], [
            'images.required' => 'Vui lòng chọn ít nhất 1 tệp ảnh để tải lên.',
        ]);

        $uploaded = [];
        $replacedCount = 0;
        $createdCount = 0;
        $errors = [];

        foreach ((array) $request->file('images', []) as $file) {
            if ($file === null) {
                continue;
            }
            $origName = (string) $file->getClientOriginalName();
            try {
                $stored = $this->imageService->storeUploadedProductImage($file);
                if ($stored['replaced']) {
                    $replacedCount++;
                } else {
                    $createdCount++;
                }
                $uploaded[] = [
                    'filename' => $stored['filename'],
                    'url' => $stored['cover'],
                    'replaced' => $stored['replaced'],
                ];
            } catch (InvalidArgumentException $e) {
                $errors[] = [
                    'filename' => $origName,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'created' => $createdCount,
            'replaced' => $replacedCount,
            'failed' => count($errors),
            'files' => $uploaded,
            'errors' => $errors,
        ]);
    }

    /**
     * Xuất toàn bộ sản phẩm ra tệp CSV chuẩn UTF-8 BOM (Keyset Cursor O(1) RAM — chịu tải hàng triệu dòng).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filename = 'mayhen-shop-products-'.now()->format('Ymd-His').'.csv';
        $filters = [
            'category_id' => (int) $request->query('category_id', 0),
            'status' => trim((string) $request->query('status', '')),
            'min_id' => (int) $request->query('min_id', 0),
            'max_id' => (int) $request->query('max_id', 0),
        ];

        return response()->streamDownload(function () use ($filters): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            $this->csvService->streamExportToResource($out, $filters, flushOutput: true);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * Tải tệp CSV mẫu có đầy đủ cột `id` và cột `images` (tên ảnh kèm đuôi cách nhau dấu phẩy).
     */
    public function downloadCsvTemplate(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }

            $this->csvService->writeTemplateToResource($out);
            fclose($out);
        }, 'mau-nhap-san-pham-shop-mayhen.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * API Nhập 1 Batch CSV siêu tốc cho trình nhập đa luồng (mỗi request 200–1000 dòng, O(1) RAM, an toàn hosting yếu).
     */
    public function importCsvBatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'header' => ['required', 'array', 'min:1', 'max:60'],
            'header.*' => ['nullable', 'string', 'max:80'],
            'rows' => ['required', 'array', 'min:1', 'max:2000'],
            'rows.*' => ['required', 'array'],
            'start_line' => ['nullable', 'integer', 'min:1'],
        ]);

        $normalizedHeader = $this->csvService->normalizeHeader($validated['header']);
        $startLine = (int) ($validated['start_line'] ?? 2);

        $stats = $this->csvService->processBatch($normalizedHeader, $validated['rows'], $startLine);

        return response()->json([
            'success' => true,
            'stats' => $stats,
        ]);
    }

    /**
     * Kết thúc phiên nhập CSV đa luồng: chỉ làm mới sitemap-shop.xml & ghi Audit Log đúng 1 lần duy nhất.
     */
    public function finalizeCsvImport(Request $request): JsonResponse
    {
        $created = max(0, (int) $request->input('created', 0));
        $updated = max(0, (int) $request->input('updated', 0));
        $unchanged = max(0, (int) $request->input('unchanged', 0));
        $updatedCells = max(0, (int) $request->input('updated_cells', 0));
        $skipped = max(0, (int) $request->input('skipped', 0));

        $this->refreshShopCaches();

        AuditLogger::log(
            'SHOP_CSV_BATCH_IMPORTED',
            'ShopProduct',
            0,
            "Nhập CSV Shop đa luồng: thêm mới {$created}, cập nhật {$updated} ({$updatedCells} ô thay đổi), giữ nguyên {$unchanged}, bỏ qua {$skipped}"
        );

        return response()->json([
            'success' => true,
            'message' => "Hoàn tất nhập CSV! Thêm mới {$created}, cập nhật {$updated} sản phẩm ({$updatedCells} ô thay đổi), giữ nguyên {$unchanged} sản phẩm không đổi, bỏ qua {$skipped}. Đã cập nhật sitemap-shop.xml.",
        ]);
    }

    /**
     * Nhập hàng loạt sản phẩm từ tệp CSV (chế độ truyền thống / fallback không JS — vẫn streaming từng batch 500 dòng O(1) RAM).
     */
    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:51200'],
        ], [
            'csv_file.required' => 'Vui lòng chọn tệp CSV để nhập sản phẩm.',
        ]);

        $file = $request->file('csv_file');
        $path = $file?->getRealPath();
        if (! $path || ! is_readable($path)) {
            return back()->with('error', 'Không đọc được tệp CSV tải lên.');
        }

        $stats = $this->csvService->importCsvFileStream($path, ShopCsvService::DEFAULT_IMPORT_BATCH_SIZE);
        $this->refreshShopCaches();

        AuditLogger::log(
            'SHOP_CSV_IMPORTED',
            'ShopProduct',
            0,
            "Nhập CSV Shop Affiliate: thêm mới {$stats['created']}, cập nhật {$stats['updated']} ({$stats['updated_cells']} ô), giữ nguyên {$stats['unchanged']}, bỏ qua {$stats['skipped']}"
        );

        return redirect()
            ->route('admin.shop.index')
            ->with('success', "Nhập CSV hoàn tất: Thêm mới {$stats['created']}, cập nhật {$stats['updated']} SP ({$stats['updated_cells']} ô thay đổi), giữ nguyên {$stats['unchanged']} SP không đổi".($stats['skipped'] > 0 ? ", bỏ qua {$stats['skipped']} dòng lỗi." : '.'));
    }

    /**
     * Trang quản lý Danh mục Shop Cưới (/admin/shop/categories).
     */
    public function categories(Request $request): View
    {
        $categories = ShopCategory::query()
            ->withCount(['products', 'activeProducts'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $editingCategory = null;
        if ($request->filled('edit')) {
            $editingCategory = ShopCategory::query()->find((int) $request->query('edit'));
        }

        return view('admin.pages.shop.categories', [
            'categories' => $categories,
            'editingCategory' => $editingCategory,
        ]);
    }

    public function storeCategory(SaveShopCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $iconUrl = trim((string) ($validated['icon_url'] ?? ''));

        if ($request->hasFile('icon_file')) {
            $stored = $this->imageService->storeUploadedProductImage($request->file('icon_file'), 'cat-'.$validated['slug']);
            $iconUrl = $stored['thumb'];
        }

        $category = ShopCategory::query()->create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'icon_url' => $iconUrl !== '' ? $iconUrl : null,
            'short_description' => $validated['short_description'] ?? null,
            'seo_intro_html' => $validated['seo_intro_html'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->refreshShopCaches();

        AuditLogger::log(
            'SHOP_CATEGORY_CREATED',
            'ShopCategory',
            $category->id,
            "Tạo danh mục Shop Cưới: \"{$category->name}\" (/shop/danh-muc/{$category->slug})"
        );

        return redirect()
            ->route('admin.shop.categories.index')
            ->with('success', "Đã tạo danh mục \"{$category->name}\" thành công.");
    }

    public function updateCategory(SaveShopCategoryRequest $request, int $id): RedirectResponse
    {
        $category = ShopCategory::query()->findOrFail($id);
        $validated = $request->validated();
        $iconUrl = trim((string) ($validated['icon_url'] ?? ($category->icon_url ?? '')));

        if ($request->hasFile('icon_file')) {
            $stored = $this->imageService->storeUploadedProductImage($request->file('icon_file'), 'cat-'.$validated['slug']);
            if ($category->icon_url !== $stored['thumb']) {
                $this->imageService->deleteOwnedProductImage($category->icon_url);
            }
            $iconUrl = $stored['thumb'];
        }

        $category->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'icon_url' => $iconUrl !== '' ? $iconUrl : null,
            'short_description' => $validated['short_description'] ?? null,
            'seo_intro_html' => $validated['seo_intro_html'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->refreshShopCaches();

        return redirect()
            ->route('admin.shop.categories.index')
            ->with('success', "Đã cập nhật danh mục \"{$category->name}\".");
    }

    public function toggleCategory(int $id): RedirectResponse
    {
        $category = ShopCategory::query()->findOrFail($id);
        $category->update(['is_active' => ! $category->is_active]);
        $this->refreshShopCaches();

        return back()->with('success', "Đã chuyển trạng thái danh mục \"{$category->name}\".");
    }

    public function destroyCategory(int $id): RedirectResponse
    {
        $category = ShopCategory::query()->withCount('products')->findOrFail($id);
        if ($category->products_count > 0) {
            return back()->with('error', "Danh mục \"{$category->name}\" đang chứa {$category->products_count} sản phẩm. Vui lòng chuyển sản phẩm sang danh mục khác trước khi xóa.");
        }

        $name = $category->name;
        $this->imageService->deleteOwnedProductImage($category->icon_url);
        $category->delete();
        $this->refreshShopCaches();

        return redirect()
            ->route('admin.shop.categories.index')
            ->with('success', "Đã xóa danh mục \"{$name}\".");
    }

    /**
     * Khởi tạo nhanh 8 danh mục cưới thực chiến (1 chạm nếu CSDL mới tinh).
     */
    public function seedDefaultCategories(): RedirectResponse
    {
        app(ShopInitialCategorySeeder::class)->run();
        $this->refreshShopCaches();

        return back()->with('success', 'Đã nạp bộ 8 danh mục phụ kiện cưới tiêu chuẩn thành công!');
    }

    /**
     * @return array<string, mixed>
     */
    protected function extractProductPayload(SaveShopProductRequest $request, ?ShopProduct $existing = null): array
    {
        $validated = $request->validated();
        $slug = $validated['slug'];

        $coverUrl = trim((string) ($validated['cover_image_url'] ?? ($existing?->cover_image_url ?? '')));
        $thumbUrl = trim((string) ($validated['thumbnail_url'] ?? ($existing?->thumbnail_url ?? '')));

        if ($request->hasFile('cover_file')) {
            $stored = $this->imageService->storeUploadedProductImage($request->file('cover_file'), $slug);
            if ($existing !== null) {
                if ($existing->cover_image_url !== $stored['cover']) {
                    $this->imageService->deleteOwnedProductImage($existing->cover_image_url, $existing->id);
                }
                if ($existing->thumbnail_url !== $stored['thumb'] && $existing->thumbnail_url !== $stored['cover']) {
                    $this->imageService->deleteOwnedProductImage($existing->thumbnail_url, $existing->id);
                }
            }
            $coverUrl = $stored['cover'];
            $thumbUrl = $stored['thumb'];
        } elseif ($coverUrl !== '' && (str_starts_with($coverUrl, 'http://') || str_starts_with($coverUrl, 'https://')) && ! str_contains($coverUrl, parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'mayhen.vn')) {
            // Phòng vệ: nếu Admin dán thẳng URL ảnh ngoài vào ô đường dẫn -> tự tải về nén WebP cục bộ để không bao giờ lộ CDN ngoài!
            $stored = $this->imageService->storeRemoteProductImage($coverUrl, $slug);
            $coverUrl = $stored['cover'];
            $thumbUrl = $stored['thumb'];
        }

        // Gallery ảnh phụ
        $gallery = [];
        $rawGalleryJson = trim((string) ($validated['gallery_payload_json'] ?? ''));
        if ($rawGalleryJson !== '') {
            $decoded = json_decode($rawGalleryJson, true);
            if (is_array($decoded)) {
                foreach ($decoded as $item) {
                    if (is_array($item) && ! empty($item['cover'])) {
                        $gallery[] = [
                            'cover' => trim((string) $item['cover']),
                            'thumb' => trim((string) ($item['thumb'] ?? $item['cover'])),
                            'alt' => trim((string) ($item['alt'] ?? '')),
                        ];
                    }
                }
            }
        } elseif ($existing !== null && ! $request->has('gallery_payload_json')) {
            $gallery = is_array($existing->gallery_json) ? $existing->gallery_json : [];
        }

        if ($request->hasFile('gallery_files')) {
            foreach ((array) $request->file('gallery_files') as $gFile) {
                if ($gFile !== null) {
                    $storedG = $this->imageService->storeUploadedProductImage($gFile, $slug.'-phu');
                    $gallery[] = [
                        'cover' => $storedG['cover'],
                        'thumb' => $storedG['thumb'],
                        'alt' => $validated['name'],
                    ];
                }
            }
        }

        if ($coverUrl === '' && $gallery !== []) {
            $coverUrl = $gallery[0]['cover'];
            $thumbUrl = $gallery[0]['thumb'];
        }

        // Tách gạch đầu dòng ưu điểm (1 dòng = 1 gạch đầu dòng)
        $highlights = [];
        $rawHighlights = (string) ($validated['highlights_text'] ?? '');
        foreach (preg_split('/\r\n|\r|\n/', $rawHighlights) ?: [] as $line) {
            $cleanLine = trim(preg_replace('/^[\-\•\✦\*]+\s*/u', '', trim($line)) ?? '');
            if ($cleanLine !== '') {
                $highlights[] = Str::limit($cleanLine, 220, '');
            }
        }

        // Bảng thông số kỹ thuật (cặp Nhãn - Giá trị)
        $specs = [];
        $labels = (array) ($validated['spec_labels'] ?? []);
        $values = (array) ($validated['spec_values'] ?? []);
        foreach ($labels as $idx => $lbl) {
            $cleanLbl = trim((string) $lbl);
            $cleanVal = trim((string) ($values[$idx] ?? ''));
            if ($cleanLbl !== '' && $cleanVal !== '') {
                $specs[] = [
                    'label' => $cleanLbl,
                    'value' => $cleanVal,
                ];
            }
        }

        $relatedIds = array_values(array_unique(array_map(
            'intval',
            array_filter((array) ($validated['related_product_ids'] ?? []))
        )));

        return [
            'category_id' => (int) $validated['category_id'],
            'name' => $validated['name'],
            'slug' => $slug,
            'sku' => trim((string) ($validated['sku'] ?? '')) ?: ($existing?->sku ?: null),
            'price_vnd' => (int) $validated['price_vnd'],
            'original_price_vnd' => $validated['original_price_vnd'] !== null ? (int) $validated['original_price_vnd'] : null,
            'voucher_code' => trim((string) ($validated['voucher_code'] ?? '')) ?: null,
            'voucher_note' => trim((string) ($validated['voucher_note'] ?? '')) ?: null,
            'affiliate_url' => $validated['affiliate_url'],
            'platform_label' => trim((string) ($validated['platform_label'] ?? '')) ?: 'Gian Hàng Chính Hãng',
            'sold_display' => trim((string) ($validated['sold_display'] ?? '')) ?: null,
            'cover_image_url' => $coverUrl !== '' ? $coverUrl : null,
            'thumbnail_url' => $thumbUrl !== '' ? $thumbUrl : ($coverUrl !== '' ? $coverUrl : null),
            'image_alt' => trim((string) ($validated['image_alt'] ?? '')) ?: ($validated['name'].' — Phụ kiện cưới tuyển chọn Mây Hẹn'),
            'gallery_json' => array_slice($gallery, 0, 10),
            'short_summary' => trim((string) ($validated['short_summary'] ?? '')) ?: null,
            'highlights_json' => array_slice($highlights, 0, 8),
            'specs_json' => array_slice($specs, 0, 16),
            'wedding_stage_tag' => trim((string) ($validated['wedding_stage_tag'] ?? '')) ?: null,
            'recommended_days_before' => $validated['recommended_days_before'],
            'wedding_tip_note' => trim((string) ($validated['wedding_tip_note'] ?? '')) ?: null,
            'content_html' => trim((string) ($validated['content_html'] ?? '')) ?: null,
            'editorial_rating' => $validated['editorial_rating'],
            'editorial_review_note' => trim((string) ($validated['editorial_review_note'] ?? '')) ?: null,
            'meta_title' => trim((string) ($validated['meta_title'] ?? '')) ?: null,
            'meta_description' => trim((string) ($validated['meta_description'] ?? '')) ?: null,
            'meta_keywords' => trim((string) ($validated['meta_keywords'] ?? '')) ?: null,
            'canonical_override' => trim((string) ($validated['canonical_override'] ?? '')) ?: null,
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
            'in_stock' => $request->boolean('in_stock', true),
            'sort_order' => (int) $validated['sort_order'],
            'related_product_ids_json' => $relatedIds,
        ];
    }

    protected function refreshShopCaches(): void
    {
        AdminSidebarBadgeService::clearCache();
        SitemapController::clearCache();
    }
}

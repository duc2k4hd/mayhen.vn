<?php

declare(strict_types=1);

namespace App\Http\Controllers\PartnerCenter;

use App\Http\Controllers\Controller;
use App\Models\PartnerShop;
use App\Models\PartnerShopCategory;
use App\Models\PartnerShopInventoryLog;
use App\Models\PartnerShopProduct;
use App\Models\ShopProduct;
use App\Services\PartnerShop\PartnerCenterAccessService;
use App\Services\PartnerShop\PartnerShopCsvService;
use App\Services\PartnerShop\PartnerShopEntitlementService;
use App\Services\PartnerShop\PartnerShopMediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Quản lý Sản phẩm, Danh mục (cha/con chống vòng lặp), Tồn kho & Hình ảnh trong Partner Center.
 * 100% truy vấn đều cô lập theo `partner_shop_id` từ phiên đăng nhập (trả 404 nếu ngoài quyền sở hữu).
 */
class PartnerCatalogController extends Controller
{
    public function __construct(
        protected PartnerShopEntitlementService $entitlement,
        protected PartnerCenterAccessService $access,
        protected PartnerShopCsvService $csv,
        protected PartnerShopMediaService $media
    ) {}

    /**
     * @return array{shop: PartnerShop, actor_role: string, is_owner: bool, staff: mixed, permissions: list<string>}
     */
    protected function ctx(Request $request): array
    {
        return $request->attributes->get('partner_context');
    }

    // ==================== SẢN PHẨM ====================

    public function products(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $query = PartnerShopProduct::query()
            ->with('category:id,name')
            ->where('partner_shop_id', $shop->id);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($status = trim((string) $request->query('status', ''))) {
            if (in_array($status, ['active', 'draft', 'hidden', 'locked'], true)) {
                $query->where('status', $status);
            }
        }

        if ($catId = (int) $request->query('category_id', 0)) {
            $query->where('category_id', $catId);
        }

        $sort = (string) $request->query('sort', 'latest');
        match ($sort) {
            'price_asc' => $query->orderBy('price_vnd'),
            'price_desc' => $query->orderByDesc('price_vnd'),
            'stock_asc' => $query->orderBy('stock_quantity'),
            default => $query->latest('id'),
        };

        return view('client.pages.partner-center.products.index', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'products' => $query->paginate(20)->withQueryString(),
            'categories' => $shop->categories()->get(),
        ]);
    }

    public function createProduct(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        return view('client.pages.partner-center.products.form', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'product' => new PartnerShopProduct(['status' => PartnerShopProduct::STATUS_ACTIVE, 'low_stock_threshold' => 5]),
            'categories' => $shop->categories()->get(),
            'sharedProducts' => ShopProduct::query()->where('is_active', true)->orderBy('name')->limit(100)->get(['id', 'name', 'public_code']),
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $data = $this->validateProductData($request, $shop);

        $product = PartnerShopProduct::create(array_merge($data, [
            'partner_shop_id' => $shop->id,
        ]));

        PartnerShopInventoryLog::create([
            'partner_shop_id' => $shop->id,
            'product_id' => $product->id,
            'actor_user_id' => $request->user()->id,
            'change_type' => 'import',
            'quantity_before' => 0,
            'quantity_after' => (int) $product->stock_quantity,
            'quantity_delta' => (int) $product->stock_quantity,
            'price_before_vnd' => null,
            'price_after_vnd' => (int) $product->price_vnd,
            'reason' => 'Khởi tạo sản phẩm mới',
            'created_at' => now(),
        ]);

        $this->access->recordAudit($shop, $request->user(), $ctx['actor_role'], 'product_created', 'partner_shop_product', $product->id, null, null, ['name' => $product->name, 'price_vnd' => $product->price_vnd], 'success', $request);

        return redirect()->route('partner_center.products')->with('success', 'Đã thêm sản phẩm mới.');
    }

    public function editProduct(Request $request, int $id): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $product = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        $priceStockHistory = PartnerShopInventoryLog::query()
            ->with('actor:id,name')
            ->where('partner_shop_id', $shop->id)
            ->where('product_id', $product->id)
            ->latest('id')
            ->limit(20)
            ->get();

        return view('client.pages.partner-center.products.form', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'product' => $product,
            'categories' => $shop->categories()->get(),
            'sharedProducts' => ShopProduct::query()->where('is_active', true)->orderBy('name')->limit(100)->get(['id', 'name', 'public_code']),
            'priceStockHistory' => $priceStockHistory,
        ]);
    }

    public function updateProduct(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $product = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        $oldPrice = (int) $product->price_vnd;
        $oldStock = (int) $product->stock_quantity;
        $data = $this->validateProductData($request, $shop, $product);

        $product->update($data);

        if ($oldPrice !== (int) $product->price_vnd || $oldStock !== (int) $product->stock_quantity) {
            PartnerShopInventoryLog::create([
                'partner_shop_id' => $shop->id,
                'product_id' => $product->id,
                'actor_user_id' => $request->user()->id,
                'change_type' => $oldStock !== (int) $product->stock_quantity ? 'adjustment' : 'price_change',
                'quantity_before' => $oldStock,
                'quantity_after' => (int) $product->stock_quantity,
                'quantity_delta' => (int) $product->stock_quantity - $oldStock,
                'price_before_vnd' => $oldPrice,
                'price_after_vnd' => (int) $product->price_vnd,
                'reason' => 'Chỉnh sửa sản phẩm',
                'created_at' => now(),
            ]);
        }

        $this->access->recordAudit($shop, $request->user(), $ctx['actor_role'], 'product_updated', 'partner_shop_product', $product->id, null, ['price_vnd' => $oldPrice, 'stock_quantity' => $oldStock], ['price_vnd' => $product->price_vnd, 'stock_quantity' => $product->stock_quantity], 'success', $request);

        return redirect()->route('partner_center.products')->with('success', 'Đã cập nhật sản phẩm.');
    }

    public function quickUpdateProduct(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $product = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'price_vnd' => ['required', 'integer', 'min:0', 'max:999999999'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'status' => ['required', 'in:active,draft,hidden'],
        ]);

        $oldPrice = (int) $product->price_vnd;
        $oldStock = (int) $product->stock_quantity;

        $product->update([
            'price_vnd' => (int) $validated['price_vnd'],
            'stock_quantity' => (int) $validated['stock_quantity'],
            'status' => $validated['status'],
            'is_draft' => $validated['status'] === PartnerShopProduct::STATUS_DRAFT,
        ]);

        if ($oldPrice !== (int) $product->price_vnd || $oldStock !== (int) $product->stock_quantity) {
            PartnerShopInventoryLog::create([
                'partner_shop_id' => $shop->id,
                'product_id' => $product->id,
                'actor_user_id' => $request->user()->id,
                'change_type' => 'adjustment',
                'quantity_before' => $oldStock,
                'quantity_after' => (int) $product->stock_quantity,
                'quantity_delta' => (int) $product->stock_quantity - $oldStock,
                'price_before_vnd' => $oldPrice,
                'price_after_vnd' => (int) $product->price_vnd,
                'reason' => 'Cập nhật nhanh giá/tồn kho',
                'created_at' => now(),
            ]);
        }

        return back()->with('success', "Đã cập nhật nhanh sản phẩm {$product->name}.");
    }

    public function duplicateProduct(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $original = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        $copy = $original->replicate();
        $copy->name = mb_substr($original->name.' (Bản sao)', 0, 200);
        $copy->slug = $this->uniqueProductSlug($shop->id, $original->slug.'-copy');
        $copy->sku = $original->sku ? mb_substr($original->sku.'-COPY', 0, 80) : null;
        $copy->status = PartnerShopProduct::STATUS_DRAFT;
        $copy->is_draft = true;
        $copy->view_count = 0;
        $copy->save();

        return redirect()->route('partner_center.products.edit', $copy->id)->with('success', 'Đã nhân bản sản phẩm sang trạng thái bản nháp.');
    }

    public function destroyProduct(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $product = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        $product->delete();
        $this->access->recordAudit($shop, $request->user(), $ctx['actor_role'], 'product_deleted', 'partner_shop_product', $id, 'Xóa sản phẩm', ['name' => $product->name], null, 'success', $request);

        return redirect()->route('partner_center.products')->with('success', 'Đã xóa sản phẩm.');
    }

    public function bulkProductAction(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $validated = $request->validate([
            'action' => ['required', 'in:activate,hide,draft,delete,move_category'],
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer'],
            'target_category_id' => ['nullable', 'integer'],
        ]);

        // Kiểm tra chặt: tất cả ID gửi lên PHẢI thuộc chính gian hàng này
        $requestedIds = array_values(array_unique(array_map('intval', $validated['product_ids'])));
        $ownedCount = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->whereIn('id', $requestedIds)
            ->count();

        if ($ownedCount !== count($requestedIds)) {
            abort(404, 'Một hoặc nhiều sản phẩm không thuộc gian hàng của bạn.');
        }

        $query = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->whereIn('id', $requestedIds);

        if ($validated['action'] === 'move_category') {
            $targetCatId = $validated['target_category_id'] ?? null;
            if ($targetCatId !== null) {
                $catExists = PartnerShopCategory::query()
                    ->where('partner_shop_id', $shop->id)
                    ->where('id', $targetCatId)
                    ->exists();
                if (! $catExists) {
                    return back()->withErrors(['target_category_id' => 'Danh mục đích không thuộc gian hàng của bạn.']);
                }
            }
            $query->update(['category_id' => $targetCatId]);
        } elseif ($validated['action'] === 'activate') {
            $query->update(['status' => PartnerShopProduct::STATUS_ACTIVE, 'is_draft' => false]);
        } elseif ($validated['action'] === 'hide') {
            $query->update(['status' => PartnerShopProduct::STATUS_HIDDEN, 'is_draft' => false]);
        } elseif ($validated['action'] === 'draft') {
            $query->update(['status' => PartnerShopProduct::STATUS_DRAFT, 'is_draft' => true]);
        } elseif ($validated['action'] === 'delete') {
            $query->delete();
        }

        $this->access->recordAudit($shop, $request->user(), $ctx['actor_role'], 'products_bulk_'.$validated['action'], 'partner_shop_product', null, 'Thao tác hàng loạt sản phẩm', null, ['count' => count($requestedIds)], 'success', $request);

        return back()->with('success', 'Đã áp dụng thao tác hàng loạt cho '.count($requestedIds).' sản phẩm.');
    }

    public function exportProducts(Request $request): StreamedResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $products = PartnerShopProduct::query()
            ->with('category:id,slug,name')
            ->where('partner_shop_id', $shop->id)
            ->orderBy('id')
            ->get();

        $rows = [];
        foreach ($products as $p) {
            $rows[] = [
                $p->sku ?? '',
                $p->name,
                $p->category?->slug ?? '',
                $p->price_vnd,
                $p->original_price_vnd ?? '',
                $p->stock_quantity,
                $p->status,
                $p->short_description ?? '',
            ];
        }

        return $this->csv->streamCsv(
            "san-pham-{$shop->slug}-".now()->format('Ymd').'.csv',
            ['sku', 'name', 'category_slug', 'price_vnd', 'original_price_vnd', 'stock_quantity', 'status', 'short_description'],
            $rows
        );
    }

    public function importProducts(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $result = $this->csv->importProductsCsv($ctx['shop'], $request->file('file'), $request->user());
        $msg = "Import hoàn tất: thêm mới {$result['imported']}, cập nhật {$result['updated']} sản phẩm.";

        return back()
            ->with('success', $msg)
            ->with('import_errors', $result['errors']);
    }

    // ==================== DANH MỤC (CHA/CON CHỐNG VÒNG LẶP) ====================

    public function categories(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $categories = PartnerShopCategory::query()
            ->with('parent:id,name')
            ->withCount('products')
            ->where('partner_shop_id', $shop->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('client.pages.partner-center.categories', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'categories' => $categories,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'parent_id' => ['nullable', 'integer'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $parentId = null;
        if (! empty($validated['parent_id'])) {
            $parent = PartnerShopCategory::query()
                ->where('partner_shop_id', $shop->id)
                ->where('id', (int) $validated['parent_id'])
                ->first();
            if (! $parent) {
                return back()->withErrors(['parent_id' => 'Danh mục cha không thuộc gian hàng của bạn.']);
            }
            $parentId = $parent->id;
        }

        $baseSlug = Str::slug($validated['name']) ?: 'danh-muc';
        $slug = $baseSlug;
        $i = 1;
        while (PartnerShopCategory::query()->where('partner_shop_id', $shop->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$i++;
        }

        $imageUrl = $request->hasFile('image_file')
            ? $this->media->storeImage($shop, $request->file('image_file'), 'cat', 'image_file')
            : null;

        PartnerShopCategory::create([
            'partner_shop_id' => $shop->id,
            'parent_id' => $parentId,
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'image_url' => $imageUrl,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()->route('partner_center.categories')->with('success', 'Đã tạo danh mục mới.');
    }

    public function updateCategory(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $category = PartnerShopCategory::query()
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'parent_id' => ['nullable', 'integer'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $parentId = ! empty($validated['parent_id']) ? (int) $validated['parent_id'] : null;
        if ($parentId !== null) {
            if ($parentId === $category->id || $this->wouldCreateCategoryCycle($shop->id, $category->id, $parentId)) {
                return back()->withErrors(['parent_id' => 'Không thể chọn danh mục cha gây vòng lặp phân cấp.']);
            }
            $parentOwned = PartnerShopCategory::query()
                ->where('partner_shop_id', $shop->id)
                ->where('id', $parentId)
                ->exists();
            if (! $parentOwned) {
                return back()->withErrors(['parent_id' => 'Danh mục cha không hợp lệ.']);
            }
        }

        $category->update([
            'parent_id' => $parentId,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'image_url' => $validated['image_url'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? $category->sort_order),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('partner_center.categories')->with('success', 'Đã cập nhật danh mục.');
    }

    public function destroyCategory(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $category = PartnerShopCategory::query()
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        $productCount = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->where('category_id', $category->id)
            ->count();

        if ($productCount > 0) {
            return back()->withErrors(['category' => "Danh mục đang có {$productCount} sản phẩm. Hãy di chuyển sản phẩm sang danh mục khác trước khi xóa."]);
        }

        PartnerShopCategory::query()
            ->where('partner_shop_id', $shop->id)
            ->where('parent_id', $category->id)
            ->update(['parent_id' => $category->parent_id]);

        $category->delete();

        return redirect()->route('partner_center.categories')->with('success', 'Đã xóa danh mục.');
    }

    // ==================== TỒN KHO ====================

    public function inventory(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $filter = (string) $request->query('filter', 'all');
        $query = PartnerShopProduct::query()->where('partner_shop_id', $shop->id);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%"));
        }

        if ($filter === 'out') {
            $query->where('stock_quantity', '<=', 0);
        } elseif ($filter === 'low') {
            $query->where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'low_stock_threshold');
        } elseif ($filter === 'in') {
            $query->where('stock_quantity', '>', 0);
        }

        $products = $query->orderBy('stock_quantity')->paginate(25)->withQueryString();
        $logs = PartnerShopInventoryLog::query()
            ->with(['product:id,name,sku', 'actor:id,name'])
            ->where('partner_shop_id', $shop->id)
            ->latest('id')
            ->limit(30)
            ->get();

        return view('client.pages.partner-center.inventory', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'products' => $products,
            'logs' => $logs,
            'filter' => $filter,
        ]);
    }

    public function adjustInventory(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'change_type' => ['required', 'in:import,export,adjustment'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reason' => ['required', 'string', 'min:3', 'max:400'],
        ]);

        DB::transaction(function () use ($shop, $validated, $request, $ctx): void {
            /** @var PartnerShopProduct $product */
            $product = PartnerShopProduct::query()
                ->where('partner_shop_id', $shop->id)
                ->where('id', (int) $validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $before = (int) $product->stock_quantity;
            $qty = (int) $validated['quantity'];
            $after = match ($validated['change_type']) {
                'import' => $before + $qty,
                'export' => max(0, $before - $qty),
                default => $qty,
            };

            $product->update(['stock_quantity' => $after]);

            PartnerShopInventoryLog::create([
                'partner_shop_id' => $shop->id,
                'product_id' => $product->id,
                'actor_user_id' => $request->user()->id,
                'change_type' => $validated['change_type'],
                'quantity_before' => $before,
                'quantity_after' => $after,
                'quantity_delta' => $after - $before,
                'reason' => trim($validated['reason']),
                'created_at' => now(),
            ]);

            $this->access->recordAudit($shop, $request->user(), $ctx['actor_role'], 'inventory_adjusted', 'partner_shop_product', $product->id, $validated['reason'], ['stock' => $before], ['stock' => $after], 'success', $request);
        });

        return back()->with('success', 'Đã cập nhật tồn kho và ghi lịch sử.');
    }

    // ==================== HÌNH ẢNH (MEDIA) ====================

    public function media(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $dir = public_path("uploads/partner-shops/{$shop->id}");
        $files = [];

        if (File::isDirectory($dir)) {
            foreach (File::files($dir) as $f) {
                $name = $f->getFilename();
                $files[] = [
                    'name' => $name,
                    'url' => "/uploads/partner-shops/{$shop->id}/{$name}",
                    'size_kb' => round($f->getSize() / 1024, 1),
                    'modified_at' => date('d/m/Y H:i', $f->getMTime()),
                ];
            }
        }

        return view('client.pages.partner-center.media', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'files' => array_reverse($files),
        ]);
    }

    public function uploadMedia(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $file = $request->file('image');
        // Kiểm tra nội dung ảnh thực tế (magic bytes / getimagesize) chống file giả mạo MIME
        $imageInfo = @getimagesize($file->getRealPath());
        if ($imageInfo === false || ! in_array($imageInfo['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return back()->withErrors(['image' => 'Tệp tải lên không phải hình ảnh hợp lệ (JPG, PNG, WebP).']);
        }

        $dir = public_path("uploads/partner-shops/{$shop->id}");
        File::ensureDirectoryExists($dir);

        // Giới hạn tối đa 100 ảnh / gian hàng
        if (count(File::files($dir)) >= 100) {
            return back()->withErrors(['image' => 'Đã đạt giới hạn 100 ảnh lưu trữ trên gian hàng. Hãy xóa ảnh cũ trước khi tải lên thêm.']);
        }

        $ext = match ($imageInfo['mime']) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $safeName = now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$ext;
        $file->move($dir, $safeName);

        return redirect()->route('partner_center.media')->with('success', "Đã tải lên ảnh {$safeName}.");
    }

    public function deleteMedia(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];
        $filename = basename((string) $request->input('filename', ''));

        if ($filename === '' || ! preg_match('/^[a-zA-Z0-9._-]+$/', $filename)) {
            abort(404);
        }

        $fullPath = public_path("uploads/partner-shops/{$shop->id}/{$filename}");
        if (! File::exists($fullPath)) {
            abort(404);
        }

        File::delete($fullPath);

        return redirect()->route('partner_center.media')->with('success', "Đã xóa ảnh {$filename}.");
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateProductData(Request $request, PartnerShop $shop, ?PartnerShopProduct $editing = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:200'],
            'sku' => ['nullable', 'string', 'max:80'],
            'category_id' => ['nullable', 'integer'],
            'shared_product_id' => ['nullable', 'integer', 'exists:shop_products,id'],
            'price_vnd' => ['required', 'integer', 'min:0', 'max:999999999'],
            'original_price_vnd' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'thumbnail_file' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'gallery_files' => ['nullable', 'array', 'max:6'],
            'gallery_files.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', 'in:active,draft,hidden'],
            'variants_text' => ['nullable', 'string', 'max:4000'],
            'attributes_text' => ['nullable', 'string', 'max:4000'],
        ]);

        $categoryId = null;
        if (! empty($validated['category_id'])) {
            $ownedCat = PartnerShopCategory::query()
                ->where('partner_shop_id', $shop->id)
                ->where('id', (int) $validated['category_id'])
                ->exists();
            if (! $ownedCat) {
                abort(404, 'Danh mục không thuộc gian hàng của bạn.');
            }
            $categoryId = (int) $validated['category_id'];
        }

        // Parse biến thể: mỗi dòng "Tên phân loại | Giá | Tồn kho | SKU"
        $variants = [];
        if (! empty($validated['variants_text'])) {
            foreach (preg_split('/\r\n|\r|\n/', $validated['variants_text']) as $line) {
                $parts = array_map('trim', explode('|', trim($line)));
                if (empty($parts[0])) {
                    continue;
                }
                $variants[] = [
                    'label' => mb_substr($parts[0], 0, 120),
                    'price_vnd' => max(0, (int) ($parts[1] ?? $validated['price_vnd'])),
                    'stock_quantity' => max(0, (int) ($parts[2] ?? 0)),
                    'sku' => mb_substr((string) ($parts[3] ?? ''), 0, 60),
                ];
            }
        }

        // Parse thông số kỹ thuật: mỗi dòng "Thuộc tính: Giá trị"
        $attributes = [];
        if (! empty($validated['attributes_text'])) {
            foreach (preg_split('/\r\n|\r|\n/', $validated['attributes_text']) as $line) {
                $parts = array_map('trim', explode(':', trim($line), 2));
                if (! empty($parts[0]) && isset($parts[1]) && $parts[1] !== '') {
                    $attributes[] = ['key' => mb_substr($parts[0], 0, 100), 'value' => mb_substr($parts[1], 0, 300)];
                }
            }
        }

        $origPrice = ! empty($validated['original_price_vnd']) && (int) $validated['original_price_vnd'] > (int) $validated['price_vnd']
            ? (int) $validated['original_price_vnd']
            : null;

        $thumbnailUrl = $editing?->thumbnail_url;
        if ($request->hasFile('thumbnail_file')) {
            $thumbnailUrl = $this->media->storeImage($shop, $request->file('thumbnail_file'), 'prod', 'thumbnail_file');
        }

        $gallery = is_array($editing?->gallery_json) ? $editing->gallery_json : [];
        if ($request->hasFile('gallery_files')) {
            foreach ($request->file('gallery_files') as $gFile) {
                $gallery[] = $this->media->storeImage($shop, $gFile, 'gallery', 'gallery_files');
            }
            $gallery = array_slice($gallery, -8);
        }

        return [
            'category_id' => $categoryId,
            'shared_product_id' => $validated['shared_product_id'] ?? null,
            'name' => trim($validated['name']),
            'slug' => $editing ? $editing->slug : $this->uniqueProductSlug($shop->id, Str::slug($validated['name']) ?: 'san-pham'),
            'sku' => ! empty($validated['sku']) ? trim($validated['sku']) : null,
            'price_vnd' => (int) $validated['price_vnd'],
            'original_price_vnd' => $origPrice,
            'stock_quantity' => (int) $validated['stock_quantity'],
            'low_stock_threshold' => (int) ($validated['low_stock_threshold'] ?? 5),
            'thumbnail_url' => $thumbnailUrl,
            'gallery_json' => $gallery,
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'variants_json' => $variants,
            'attributes_json' => $attributes,
            'status' => $validated['status'],
            'is_draft' => $validated['status'] === PartnerShopProduct::STATUS_DRAFT,
        ];
    }

    protected function uniqueProductSlug(int $shopId, string $base): string
    {
        $slug = Str::slug($base) ?: 'san-pham';
        $candidate = $slug;
        $i = 1;
        while (PartnerShopProduct::query()->where('partner_shop_id', $shopId)->where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$i++;
        }

        return $candidate;
    }

    protected function wouldCreateCategoryCycle(int $shopId, int $categoryId, int $candidateParentId): bool
    {
        $cursor = $candidateParentId;
        $visited = [$categoryId => true];
        for ($depth = 0; $depth < 20 && $cursor !== null; $depth++) {
            if (isset($visited[$cursor])) {
                return true;
            }
            $visited[$cursor] = true;
            $cursor = PartnerShopCategory::query()
                ->where('partner_shop_id', $shopId)
                ->where('id', $cursor)
                ->value('parent_id');
        }

        return false;
    }
}

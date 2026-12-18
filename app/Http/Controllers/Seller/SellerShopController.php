<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\PartnerShop;
use App\Models\PartnerShopCategory;
use App\Models\PartnerShopEntitlementMarker;
use App\Models\PartnerShopOrder;
use App\Models\PartnerShopPayment;
use App\Models\PartnerShopProduct;
use App\Models\ShopProduct;
use App\Services\PartnerShop\PartnerShopBillingService;
use App\Services\PartnerShop\PartnerShopEntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerShopController extends Controller
{
    public function __construct(
        protected PartnerShopEntitlementService $entitlement,
        protected PartnerShopBillingService $billing
    ) {}

    /**
     * GET /seller/register — Biểu mẫu đăng ký mở gian hàng.
     */
    public function showRegister(Request $request): View|RedirectResponse
    {
        $existing = $this->findOwnedShop($request->user()->id);
        if ($existing) {
            return redirect()->route('seller.dashboard');
        }

        $hasUsedTrialBefore = PartnerShopEntitlementMarker::query()
            ->where('user_id', $request->user()->id)
            ->exists();

        return view('client.pages.seller.register', [
            'user' => $request->user(),
            'hasUsedTrialBefore' => $hasUsedTrialBefore,
            'monthlyFeeVnd' => PartnerShop::MONTHLY_FEE_VND,
        ]);
    }

    /**
     * POST /seller/register — Tạo gian hàng đối tác.
     */
    public function storeRegister(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'slug' => ['required', 'string', 'min:3', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'public_phone' => ['nullable', 'string', 'max:30'],
            'public_email' => ['nullable', 'email', 'max:160'],
            'public_address' => ['nullable', 'string', 'max:300'],
            'shipping_contact_name' => ['required', 'string', 'max:160'],
            'shipping_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:400'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'accept_terms' => ['accepted'],
        ], [
            'name.required' => 'Vui lòng nhập tên gian hàng.',
            'slug.required' => 'Vui lòng nhập đường dẫn gian hàng.',
            'shipping_contact_name.required' => 'Vui lòng nhập tên người phụ trách xử lý đơn.',
            'shipping_phone.required' => 'Vui lòng nhập số điện thoại xử lý đơn.',
            'shipping_address.required' => 'Vui lòng nhập địa chỉ lấy/giao hàng.',
            'accept_terms.accepted' => 'Vui lòng xác nhận đồng ý mức phí 299.000 đ/tháng và quy tắc thời hạn gian hàng.',
        ]);

        $logoUrl = null;
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('partner-shops/logos', 'public');
            $logoUrl = Storage::url($path);
        }

        $shop = $this->entitlement->registerShop($request->user(), [
            ...$validated,
            'logo_url' => $logoUrl,
        ]);

        $status = $this->entitlement->describeStatus($shop);
        $message = $status['has_entitlement']
            ? "Đã mở gian hàng '{$shop->name}' thành công! Hạn 7 ngày đầu đến {$status['expires_at_vn']}."
            : "Đã tạo gian hàng '{$shop->name}'. Tài khoản đã dùng quyền 7 ngày đầu trước đó — vui lòng thanh toán 299.000 đ/tháng để kích hoạt bán hàng.";

        return redirect()->route('seller.dashboard')->with('success', $message)->with('just_registered', true);
    }

    /**
     * GET /seller — Trang tổng quan kênh người bán.
     */
    public function dashboard(Request $request): View|RedirectResponse
    {
        $shop = $this->findOwnedShop($request->user()->id);
        if (! $shop) {
            return redirect()->route('seller.register');
        }

        $status = $this->entitlement->describeStatus($shop);
        $counts = [
            'products_total' => $shop->products()->count(),
            'products_active' => $shop->products()->where('status', PartnerShopProduct::STATUS_ACTIVE)->count(),
            'categories_total' => $shop->categories()->count(),
            'orders_pending' => $shop->orders()->where('status', PartnerShopOrder::STATUS_PENDING)->count(),
            'orders_total' => $shop->orders()->count(),
        ];

        $recentOrders = $shop->orders()->with('items')->limit(5)->get();

        return view('client.pages.seller.dashboard', [
            'shop' => $shop,
            'status' => $status,
            'counts' => $counts,
            'recentOrders' => $recentOrders,
        ]);
    }

    /**
     * GET /seller/preview — Xem trước gian hàng có kiểm tra quyền chủ sở hữu (khi hết hạn/ẩn vẫn xem được riêng tư).
     */
    public function preview(Request $request): View
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $categories = $shop->categories()->orderBy('sort_order')->get();
        $products = $shop->products()->with('category:id,name,slug')->orderBy('sort_order')->orderByDesc('id')->paginate(12);

        return view('client.pages.partner-shop.show', [
            'shop' => $shop,
            'categories' => $categories,
            'products' => $products,
            'activeCategory' => null,
            'searchQuery' => '',
            'sort' => 'default',
            'cartCount' => 0,
            'isPreview' => true,
        ]);
    }

    /**
     * GET /seller/profile & POST /seller/profile — Sửa thông tin gian hàng.
     */
    public function editProfile(Request $request): View
    {
        $shop = $this->requireOwnedShop($request->user()->id);

        return view('client.pages.seller.profile', [
            'shop' => $shop,
            'status' => $this->entitlement->describeStatus($shop),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'slug' => ['required', 'string', 'min:3', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'public_phone' => ['nullable', 'string', 'max:30'],
            'public_email' => ['nullable', 'email', 'max:160'],
            'public_address' => ['nullable', 'string', 'max:300'],
            'shipping_contact_name' => ['required', 'string', 'max:160'],
            'shipping_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:400'],
            'is_visible' => ['nullable', 'boolean'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $oldSlug = $shop->slug;
        $newSlug = $this->entitlement->normalizeAndValidateSlug($validated['slug'], $shop->id);

        $logoUrl = $shop->logo_url;
        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('partner-shops/logos', 'public');
            $logoUrl = Storage::url($path);
        }

        $shop->update([
            'name' => trim($validated['name']),
            'slug' => $newSlug,
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'logo_url' => $logoUrl,
            'public_phone' => $validated['public_phone'] ?? null,
            'public_email' => $validated['public_email'] ?? null,
            'public_address' => $validated['public_address'] ?? null,
            'shipping_contact_name' => trim($validated['shipping_contact_name']),
            'shipping_phone' => trim($validated['shipping_phone']),
            'shipping_address' => trim($validated['shipping_address']),
            'is_visible' => $request->boolean('is_visible'),
        ]);

        if ($oldSlug !== $newSlug) {
            Cache::forget("partner_shop_public_{$oldSlug}");
        }
        $this->entitlement->clearShopCache($shop);

        return redirect()->route('seller.profile')->with('success', 'Đã cập nhật hồ sơ gian hàng.');
    }

    /**
     * Quản lý danh mục riêng của gian hàng.
     */
    public function categories(Request $request): View
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $categories = $shop->categories()->withCount('products')->get();

        return view('client.pages.seller.categories', [
            'shop' => $shop,
            'status' => $this->entitlement->describeStatus($shop),
            'categories' => $categories,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $baseSlug = Str::slug($validated['name'], '-', 'vi') ?: 'danh-muc';
        $slug = $baseSlug;
        $i = 2;
        while (PartnerShopCategory::where('partner_shop_id', $shop->id)->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$i++;
        }

        PartnerShopCategory::create([
            'partner_shop_id' => $shop->id,
            'name' => trim($validated['name']),
            'slug' => $slug,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()->route('seller.categories')->with('success', 'Đã tạo danh mục mới.');
    }

    public function updateCategory(Request $request, int $id): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $category = PartnerShopCategory::where('id', $id)->where('partner_shop_id', $shop->id)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('seller.categories')->with('success', 'Đã cập nhật danh mục.');
    }

    public function destroyCategory(Request $request, int $id): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $category = PartnerShopCategory::where('id', $id)->where('partner_shop_id', $shop->id)->firstOrFail();
        $category->delete();

        return redirect()->route('seller.categories')->with('success', 'Đã xóa danh mục.');
    }

    /**
     * Quản lý sản phẩm của gian hàng (CRUD, nhân bản, sửa nhanh giá/tồn/ẩn-hiện, hàng loạt).
     */
    public function products(Request $request): View
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $query = $shop->products()->with('category:id,name');

        if ($request->filled('status') && in_array($request->query('status'), ['active', 'draft', 'hidden', 'locked'], true)) {
            $query->where('status', (string) $request->query('status'));
        }
        if ($request->filled('q')) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim((string) $request->query('q'))).'%';
            $query->where(static fn ($q) => $q->where('name', 'like', $like)->orWhere('sku', 'like', $like));
        }

        $products = $query->orderBy('sort_order')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('client.pages.seller.products', [
            'shop' => $shop,
            'status' => $this->entitlement->describeStatus($shop),
            'products' => $products,
        ]);
    }

    public function createProduct(Request $request): View
    {
        $shop = $this->requireOwnedShop($request->user()->id);

        return view('client.pages.seller.product-form', [
            'shop' => $shop,
            'status' => $this->entitlement->describeStatus($shop),
            'product' => new PartnerShopProduct(['status' => PartnerShopProduct::STATUS_ACTIVE, 'stock_quantity' => 10]),
            'categories' => $shop->categories()->get(),
            'sharedProducts' => ShopProduct::query()->where('is_active', true)->orderBy('name')->limit(100)->get(['id', 'name', 'slug']),
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $data = $this->validateProductPayload($request, $shop);
        $data['partner_shop_id'] = $shop->id;
        $data['slug'] = $this->generateUniqueProductSlug($shop->id, $data['name']);

        PartnerShopProduct::create($data);
        $this->entitlement->clearShopCache($shop);

        return redirect()->route('seller.products')->with('success', 'Đã đăng sản phẩm mới thành công.');
    }

    public function editProduct(Request $request, int $id): View
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $product = PartnerShopProduct::where('id', $id)->where('partner_shop_id', $shop->id)->firstOrFail();

        return view('client.pages.seller.product-form', [
            'shop' => $shop,
            'status' => $this->entitlement->describeStatus($shop),
            'product' => $product,
            'categories' => $shop->categories()->get(),
            'sharedProducts' => ShopProduct::query()->where('is_active', true)->orderBy('name')->limit(100)->get(['id', 'name', 'slug']),
        ]);
    }

    public function updateProduct(Request $request, int $id): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $product = PartnerShopProduct::where('id', $id)->where('partner_shop_id', $shop->id)->firstOrFail();

        if ($product->status === PartnerShopProduct::STATUS_LOCKED) {
            return back()->with('error', 'Sản phẩm đang bị quản trị viên khóa, không thể tự mở bán.');
        }

        $data = $this->validateProductPayload($request, $shop, $product);
        $product->update($data);
        $this->entitlement->clearShopCache($shop);

        return redirect()->route('seller.products')->with('success', 'Đã cập nhật sản phẩm.');
    }

    public function quickUpdateProduct(Request $request, int $id): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $product = PartnerShopProduct::where('id', $id)->where('partner_shop_id', $shop->id)->firstOrFail();

        if ($product->status === PartnerShopProduct::STATUS_LOCKED) {
            return back()->with('error', 'Sản phẩm đang bị khóa bởi quản trị viên.');
        }

        $validated = $request->validate([
            'price_vnd' => ['required', 'integer', 'min:0', 'max:999999999'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:999999'],
            'status' => ['required', 'in:active,draft,hidden'],
        ]);

        $product->update($validated);
        $this->entitlement->clearShopCache($shop);

        return redirect()->route('seller.products')->with('success', "Đã cập nhật nhanh '{$product->name}'.");
    }

    public function duplicateProduct(Request $request, int $id): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $source = PartnerShopProduct::where('id', $id)->where('partner_shop_id', $shop->id)->firstOrFail();

        $copy = $source->replicate();
        $copy->name = $source->name.' (Bản sao)';
        $copy->slug = $this->generateUniqueProductSlug($shop->id, $copy->name);
        $copy->status = PartnerShopProduct::STATUS_DRAFT;
        $copy->save();

        return redirect()->route('seller.products')->with('success', 'Đã nhân bản sản phẩm sang bản nháp.');
    }

    public function destroyProduct(Request $request, int $id): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $product = PartnerShopProduct::where('id', $id)->where('partner_shop_id', $shop->id)->firstOrFail();
        $product->delete();
        $this->entitlement->clearShopCache($shop);

        return redirect()->route('seller.products')->with('success', 'Đã xóa sản phẩm.');
    }

    public function bulkProductAction(Request $request): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'action' => ['required', 'in:activate,hide,draft,delete'],
        ]);

        // Luôn lọc chặt theo partner_shop_id của chính chủ shop
        $query = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->whereIn('id', $validated['ids'])
            ->where('status', '!=', PartnerShopProduct::STATUS_LOCKED);

        $affected = match ($validated['action']) {
            'activate' => $query->update(['status' => PartnerShopProduct::STATUS_ACTIVE]),
            'hide' => $query->update(['status' => PartnerShopProduct::STATUS_HIDDEN]),
            'draft' => $query->update(['status' => PartnerShopProduct::STATUS_DRAFT]),
            'delete' => $query->delete(),
        };

        $this->entitlement->clearShopCache($shop);

        return redirect()->route('seller.products')->with('success', "Đã cập nhật {$affected} sản phẩm thuộc gian hàng của bạn.");
    }

    /**
     * Quản lý đơn hàng của gian hàng (đơn cũ vẫn xử lý được kể cả khi hết hạn).
     */
    public function orders(Request $request): View
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $query = $shop->orders()->with('items');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        $orders = $query->paginate(20)->withQueryString();

        return view('client.pages.seller.orders', [
            'shop' => $shop,
            'status' => $this->entitlement->describeStatus($shop),
            'orders' => $orders,
        ]);
    }

    public function updateOrderStatus(Request $request, int $id): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $order = PartnerShopOrder::where('id', $id)->where('partner_shop_id', $shop->id)->firstOrFail();

        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,shipping,completed,cancelled,refunded'],
            'seller_note' => ['nullable', 'string', 'max:500'],
        ]);

        $order->update([
            'status' => $validated['status'],
            'seller_note' => $validated['seller_note'] ?? $order->seller_note,
        ]);

        return redirect()->route('seller.orders')->with('success', "Đã cập nhật trạng thái đơn #{$order->order_code}.");
    }

    /**
     * GET /seller/billing — Thanh toán & gia hạn quyền bán hàng (299.000đ/tháng).
     */
    public function billing(Request $request): View
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $status = $this->entitlement->describeStatus($shop);
        $nowUtc = $this->entitlement->nowUtc();
        $expectedEndsAt = $this->entitlement->calculatePaidPeriodEndsAt($nowUtc);
        $needsEarlyConfirm = $status['has_entitlement'] && $this->entitlement->hasEverPaid($shop);

        $payments = $shop->payments()->with('period')->paginate(15);
        $activePending = $shop->payments()->where('status', PartnerShopPayment::STATUS_PENDING)->latest('id')->first();
        $bankConfig = $this->billing->getBankTransferConfig();
        $qrUrl = $activePending ? $this->billing->buildQrUrl($activePending) : null;

        return view('client.pages.seller.billing', [
            'shop' => $shop,
            'status' => $status,
            'monthlyFeeVnd' => PartnerShop::MONTHLY_FEE_VND,
            'expectedEndsAtVn' => $this->entitlement->formatVnDateTime($expectedEndsAt),
            'needsEarlyConfirm' => $needsEarlyConfirm,
            'payments' => $payments,
            'activePending' => $activePending,
            'bankConfig' => $bankConfig,
            'qrUrl' => $qrUrl,
        ]);
    }

    /**
     * POST /seller/billing/checkout — Tạo yêu cầu thanh toán gia hạn 299.000 VND.
     */
    public function createBillingPayment(Request $request): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $payment = $this->billing->createRenewalPayment(
            shop: $shop,
            user: $request->user(),
            earlyRenewalConfirmed: $request->boolean('early_renewal_confirmed')
        );

        return redirect()->route('seller.billing')
            ->with('success', "Đã tạo yêu cầu thanh toán #{$payment->request_code} (299.000 đ). Vui lòng chuyển khoản đúng nội dung để hệ thống tự kích hoạt.");
    }

    /**
     * POST /seller/billing/{id}/cancel — Hủy yêu cầu đang chờ thanh toán.
     */
    public function cancelBillingPayment(Request $request, int $id): RedirectResponse
    {
        $shop = $this->requireOwnedShop($request->user()->id);
        $payment = PartnerShopPayment::where('id', $id)->where('partner_shop_id', $shop->id)->firstOrFail();

        $this->billing->markPaymentStatus($payment, PartnerShopPayment::STATUS_CANCELLED, 'Người bán chủ động hủy yêu cầu chờ thanh toán');

        return redirect()->route('seller.billing')->with('success', "Đã hủy yêu cầu #{$payment->request_code}.");
    }

    protected function findOwnedShop(int $userId): ?PartnerShop
    {
        return PartnerShop::query()->where('user_id', $userId)->whereNull('deleted_at')->first();
    }

    protected function requireOwnedShop(int $userId): PartnerShop
    {
        $shop = $this->findOwnedShop($userId);
        if (! $shop) {
            abort(404, 'Bạn chưa có gian hàng đối tác.');
        }

        return $shop;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateProductPayload(Request $request, PartnerShop $shop, ?PartnerShopProduct $existing = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:220'],
            'category_id' => ['nullable', 'integer'],
            'shared_product_id' => ['nullable', 'integer', 'exists:shop_products,id'],
            'sku' => ['nullable', 'string', 'max:80'],
            'price_vnd' => ['required', 'integer', 'min:0', 'max:999999999'],
            'original_price_vnd' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:999999'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['required', 'in:active,draft,hidden'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'variants_text' => ['nullable', 'string', 'max:3000'],
        ]);

        // Bắt buộc category_id phải thuộc ĐÚNG gian hàng của người bán
        $categoryId = null;
        if (! empty($validated['category_id'])) {
            $ownsCat = PartnerShopCategory::where('id', (int) $validated['category_id'])
                ->where('partner_shop_id', $shop->id)
                ->exists();
            if (! $ownsCat) {
                abort(403, 'Danh mục không thuộc gian hàng của bạn.');
            }
            $categoryId = (int) $validated['category_id'];
        }

        $thumbnailUrl = $existing?->thumbnail_url;
        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('partner-shops/products', 'public');
            $thumbnailUrl = Storage::url($path);
        }

        $variants = $this->parseVariantsText((string) ($validated['variants_text'] ?? ''), (int) $validated['price_vnd']);
        $stock = $variants !== [] ? array_sum(array_column($variants, 'stock_quantity')) : (int) $validated['stock_quantity'];

        return [
            'name' => trim($validated['name']),
            'category_id' => $categoryId,
            'shared_product_id' => ! empty($validated['shared_product_id']) ? (int) $validated['shared_product_id'] : null,
            'sku' => isset($validated['sku']) ? trim((string) $validated['sku']) : null,
            'price_vnd' => (int) $validated['price_vnd'],
            'original_price_vnd' => ! empty($validated['original_price_vnd']) ? (int) $validated['original_price_vnd'] : null,
            'stock_quantity' => $stock,
            'thumbnail_url' => $thumbnailUrl,
            'short_description' => isset($validated['short_description']) ? trim((string) $validated['short_description']) : null,
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'variants_json' => $variants !== [] ? $variants : null,
            'status' => $validated['status'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }

    /**
     * Phân tích danh sách biến thể dạng mỗi dòng: `Tên phân loại | Giá VND | Tồn kho | SKU`.
     *
     * @return list<array{sku: string, label: string, price_vnd: int, stock_quantity: int}>
     */
    protected function parseVariantsText(string $text, int $defaultPrice): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = array_map('trim', explode('|', $line));
            $label = $parts[0] ?? '';
            if ($label === '') {
                continue;
            }
            $out[] = [
                'label' => mb_substr($label, 0, 100),
                'price_vnd' => isset($parts[1]) && is_numeric($parts[1]) ? max(0, (int) $parts[1]) : $defaultPrice,
                'stock_quantity' => isset($parts[2]) && is_numeric($parts[2]) ? max(0, (int) $parts[2]) : 0,
                'sku' => isset($parts[3]) ? mb_substr($parts[3], 0, 60) : '',
            ];
        }

        return $out;
    }

    protected function generateUniqueProductSlug(int $shopId, string $name): string
    {
        $base = Str::slug($name, '-', 'vi') ?: 'san-pham';
        $slug = $base;
        $i = 2;
        while (PartnerShopProduct::where('partner_shop_id', $shopId)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}

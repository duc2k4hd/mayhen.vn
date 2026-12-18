<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\PartnerShop;
use App\Models\PartnerShopCategory;
use App\Models\PartnerShopProduct;
use App\Services\PartnerShop\PartnerShopCartOrderService;
use App\Services\PartnerShop\PartnerShopEntitlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class PartnerShopPublicController extends Controller
{
    public function __construct(
        protected PartnerShopEntitlementService $entitlement,
        protected PartnerShopCartOrderService $cartService
    ) {}

    /**
     * GET /shops/{shopSlug} — Trang chủ gian hàng đối tác.
     */
    public function show(Request $request, string $shopSlug): Response
    {
        $shop = $this->resolvePublicShopOrAbort($shopSlug);
        $categories = $this->loadShopCategories($shop);
        $products = $this->queryShopProducts($shop, $request)->paginate(12)->withQueryString();

        return $this->makePublicResponse(
            view('client.pages.partner-shop.show', [
                'shop' => $shop,
                'categories' => $categories,
                'products' => $products,
                'activeCategory' => null,
                'searchQuery' => trim((string) $request->query('q', '')),
                'sort' => (string) $request->query('sort', 'default'),
                'cartCount' => $this->cartService->cartItemCount(),
                'isPreview' => false,
            ])
        );
    }

    /**
     * GET /shops/{shopSlug}/categories — Danh sách danh mục của gian hàng.
     */
    public function categories(string $shopSlug): Response
    {
        $shop = $this->resolvePublicShopOrAbort($shopSlug);
        $categories = $shop->categories()
            ->where('is_active', true)
            ->withCount(['products as active_products_count' => static fn ($q) => $q->where('status', PartnerShopProduct::STATUS_ACTIVE)])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return $this->makePublicResponse(
            view('client.pages.partner-shop.categories', [
                'shop' => $shop,
                'categories' => $categories,
                'cartCount' => $this->cartService->cartItemCount(),
            ])
        );
    }

    /**
     * GET /shops/{shopSlug}/categories/{categorySlug} — Chi tiết danh mục trong gian hàng.
     */
    public function category(Request $request, string $shopSlug, string $categorySlug): Response
    {
        $shop = $this->resolvePublicShopOrAbort($shopSlug);
        $category = PartnerShopCategory::query()
            ->where('partner_shop_id', $shop->id)
            ->where('slug', $categorySlug)
            ->where('is_active', true)
            ->first();

        if (! $category || ! $this->entitlement->isCategoryPublic($category)) {
            abort(404);
        }

        $categories = $this->loadShopCategories($shop);
        $products = $this->queryShopProducts($shop, $request, $category->id)->paginate(12)->withQueryString();

        return $this->makePublicResponse(
            view('client.pages.partner-shop.show', [
                'shop' => $shop,
                'categories' => $categories,
                'products' => $products,
                'activeCategory' => $category,
                'searchQuery' => trim((string) $request->query('q', '')),
                'sort' => (string) $request->query('sort', 'default'),
                'cartCount' => $this->cartService->cartItemCount(),
                'isPreview' => false,
            ])
        );
    }

    /**
     * GET /shops/{shopSlug}/products — Danh sách sản phẩm trong gian hàng.
     */
    public function products(Request $request, string $shopSlug): Response
    {
        return $this->show($request, $shopSlug);
    }

    /**
     * GET /shops/{shopSlug}/search — Tìm kiếm sản phẩm chỉ trong phạm vi gian hàng.
     */
    public function search(Request $request, string $shopSlug): Response
    {
        return $this->show($request, $shopSlug);
    }

    /**
     * GET /shops/{shopSlug}/products/{productSlug} — Chi tiết sản phẩm của gian hàng.
     */
    public function product(string $shopSlug, string $productSlug): Response
    {
        $shop = $this->resolvePublicShopOrAbort($shopSlug);
        $product = PartnerShopProduct::with('category')
            ->where('partner_shop_id', $shop->id)
            ->where('slug', $productSlug)
            ->first();

        if (! $product || ! $this->entitlement->isProductPublic($product)) {
            abort(404);
        }

        $relatedProducts = PartnerShopProduct::query()
            ->where('partner_shop_id', $shop->id)
            ->where('status', PartnerShopProduct::STATUS_ACTIVE)
            ->where('id', '!=', $product->id)
            ->when($product->category_id, static fn ($q) => $q->where('category_id', $product->category_id))
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        return $this->makePublicResponse(
            view('client.pages.partner-shop.product', [
                'shop' => $shop,
                'product' => $product,
                'relatedProducts' => $relatedProducts,
                'cartCount' => $this->cartService->cartItemCount(),
            ])
        );
    }

    /**
     * GET /api/shops/{shopSlug}/products — API công khai danh sách sản phẩm gian hàng (hết hạn trả 404).
     */
    public function apiShopProducts(Request $request, string $shopSlug): JsonResponse
    {
        $shop = PartnerShop::query()->where('slug', $shopSlug)->first();
        if (! $shop || ! $this->entitlement->isShopPublic($shop)) {
            return response()->json(['ok' => false, 'message' => 'Gian hàng không tồn tại hoặc không khả dụng.'], 404)
                ->header('Cache-Control', 'no-store, private')
                ->header('X-Robots-Tag', 'noindex, follow');
        }

        $products = $this->queryShopProducts($shop, $request)->paginate(12);

        return response()->json([
            'ok' => true,
            'shop' => ['id' => $shop->id, 'name' => $shop->name, 'slug' => $shop->slug],
            'data' => $products->getCollection()->map(static fn (PartnerShopProduct $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'sku' => $p->sku,
                'price_vnd' => $p->price_vnd,
                'stock_quantity' => $p->effectiveStock(),
                'has_variants' => $p->hasVariants(),
                'thumbnail_url' => $p->thumbnail_url,
                'url' => route('partner_shops.product', [$shop->slug, $p->slug]),
            ])->values(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'total' => $products->total(),
                'last_page' => $products->lastPage(),
            ],
        ])->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, follow');
    }

    /**
     * GET /api/shops/products/{id} — API công khai truy vấn trực tiếp sản phẩm bằng ID (hết hạn trả 404).
     */
    public function apiProductById(int $id): JsonResponse
    {
        $product = PartnerShopProduct::with('shop')->find($id);
        if (! $product || ! $this->entitlement->isProductPublic($product)) {
            return response()->json(['ok' => false, 'message' => 'Sản phẩm không tồn tại hoặc không khả dụng.'], 404)
                ->header('Cache-Control', 'no-store, private')
                ->header('X-Robots-Tag', 'noindex, follow');
        }

        return response()->json([
            'ok' => true,
            'data' => [
                'id' => $product->id,
                'shop_slug' => $product->shop->slug,
                'shop_name' => $product->shop->name,
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'price_vnd' => $product->price_vnd,
                'stock_quantity' => $product->effectiveStock(),
                'variants' => $product->normalizedVariants(),
            ],
        ])->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, follow');
    }

    /**
     * Tìm gian hàng công khai theo slug; kiểm tra quyền bán TRƯỚC khi trả bất kỳ nội dung nào.
     * Nếu hết hạn, bị khóa, ẩn hoặc xóa -> trả HTTP 404 thật (không redirect).
     */
    protected function resolvePublicShopOrAbort(string $shopSlug): PartnerShop
    {
        $cacheKey = "partner_shop_public_{$shopSlug}";
        $cached = Cache::get($cacheKey);
        $shop = null;

        if (is_array($cached) && ! empty($cached['id'])) {
            $shop = (new PartnerShop)->newFromBuilder($cached);
        } elseif ($cached !== null) {
            // Dọn bản cache cũ dạng object nếu có (tương thích Laravel 13 serializable_classes=false)
            Cache::forget($cacheKey);
        }

        if (! $shop instanceof PartnerShop) {
            $shop = PartnerShop::query()->where('slug', $shopSlug)->first();
            if ($shop && $this->entitlement->isShopPublic($shop)) {
                $expiresAt = $this->entitlement->currentExpiresAt($shop);
                $remainingSeconds = $expiresAt ? max(0, (int) now()->utc()->diffInSeconds($expiresAt, false)) : 0;
                $ttl = min(300, $remainingSeconds);
                if ($ttl > 0) {
                    Cache::put($cacheKey, $shop->getAttributes(), $ttl);
                }
            }
        }

        // Luôn kiểm tra lại quyền bán theo đồng hồ máy chủ hiện tại (chống phục vụ bản cache sau hạn)
        if (! $shop || ! $this->entitlement->isShopPublic($shop)) {
            Cache::forget($cacheKey);
            abort(404);
        }

        return $shop;
    }

    protected function loadShopCategories(PartnerShop $shop)
    {
        return $shop->categories()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    protected function queryShopProducts(PartnerShop $shop, Request $request, ?int $categoryId = null)
    {
        $query = PartnerShopProduct::query()
            ->with('category:id,name,slug')
            ->where('partner_shop_id', $shop->id)
            ->where('status', PartnerShopProduct::STATUS_ACTIVE);

        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        } elseif ($request->filled('category')) {
            $catSlug = trim((string) $request->query('category'));
            $query->whereHas('category', static fn ($q) => $q->where('partner_shop_id', $shop->id)->where('slug', $catSlug)->where('is_active', true));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_substr($search, 0, 80)).'%';
            $query->where(static function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('short_description', 'like', $like);
            });
        }

        if ($request->boolean('in_stock')) {
            $query->where('stock_quantity', '>', 0);
        }

        return match ((string) $request->query('sort', 'default')) {
            'price_asc' => $query->orderBy('price_vnd')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price_vnd')->orderByDesc('id'),
            'newest' => $query->orderByDesc('id'),
            default => $query->orderBy('sort_order')->orderByDesc('id'),
        };
    }

    protected function makePublicResponse($view): Response
    {
        return response($view)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('X-Robots-Tag', 'noindex, follow');
    }
}

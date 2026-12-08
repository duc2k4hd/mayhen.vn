<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ShopCategory;
use App\Models\ShopOutboundClick;
use App\Models\ShopProduct;
use App\Services\Shop\ShopSeoSchemaService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public const ALLOWED_PLACEMENTS = [
        'grid_card',
        'quick_view',
        'detail_hero',
        'voucher_box',
        'sticky_bar',
        'bundle_rail',
        'similar_grid',
        'lightbox',
    ];

    public function __construct(
        protected ShopSeoSchemaService $schemaService
    ) {}

    /**
     * Trang chủ Cửa hàng Phụ kiện & Sính lễ Cưới (/shop).
     */
    public function index(Request $request): View
    {
        $categories = ShopCategory::query()
            ->active()
            ->withCount('activeProducts')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $filters = $this->extractCatalogFilters($request);

        $productsQuery = ShopProduct::query()
            ->active()
            ->whereHas('category', static fn (Builder $q): Builder => $q->where('is_active', true))
            ->with('category');

        $this->applyCatalogFilters($productsQuery, $filters);

        $products = $productsQuery->paginate(20)->withQueryString();

        $canonicalUrl = route('shop.index');
        $pageTitle = 'Shop Phụ Kiện Cưới, Sính Lễ Ăn Hỏi & Trang Trí Phòng Tân Hôn Tuyển Chọn';
        $pageDesc = 'Mua sắm nhanh phụ kiện đám cưới, sính lễ ăn hỏi, hộp đựng nhẫn, chữ Hỷ phòng tân hôn, khung ảnh bàn Gallery và quà cảm ơn khách mời đẹp tinh tế với giá ưu đãi tốt nhất.';

        $jsonLd = $this->schemaService->encodeJsonLd(
            $this->schemaService->buildCatalogGraph(
                $canonicalUrl,
                $pageTitle,
                $pageDesc,
                $products->getCollection()
            )
        );

        return view('client.pages.shop.index', [
            'categories' => $categories,
            'products' => $products,
            'filters' => $filters,
            'stages' => ShopProduct::WEDDING_STAGES,
            'canonicalUrl' => $canonicalUrl,
            'pageTitle' => $pageTitle,
            'pageDesc' => $pageDesc,
            'jsonLd' => $jsonLd,
        ]);
    }

    /**
     * Trang Danh mục sản phẩm chuẩn SEO ngách (/shop/danh-muc/{categorySlug}).
     */
    public function category(Request $request, string $categorySlug): View
    {
        $category = ShopCategory::query()
            ->active()
            ->where('slug', $categorySlug)
            ->firstOrFail();

        $categories = ShopCategory::query()
            ->active()
            ->withCount('activeProducts')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $filters = $this->extractCatalogFilters($request);

        $productsQuery = ShopProduct::query()
            ->active()
            ->where('category_id', $category->id)
            ->with('category');

        $this->applyCatalogFilters($productsQuery, $filters);

        $products = $productsQuery->paginate(20)->withQueryString();

        $canonicalUrl = route('shop.category', ['categorySlug' => $category->slug]);
        $pageTitle = $category->resolvedMetaTitle();
        $pageDesc = $category->resolvedMetaDescription();

        $jsonLd = $this->schemaService->encodeJsonLd(
            $this->schemaService->buildCatalogGraph(
                $canonicalUrl,
                $category->name,
                $pageDesc,
                $products->getCollection(),
                $category
            )
        );

        return view('client.pages.shop.category', [
            'activeCategory' => $category,
            'categories' => $categories,
            'products' => $products,
            'filters' => $filters,
            'stages' => ShopProduct::WEDDING_STAGES,
            'canonicalUrl' => $canonicalUrl,
            'pageTitle' => $pageTitle,
            'pageDesc' => $pageDesc,
            'jsonLd' => $jsonLd,
        ]);
    }

    /**
     * Trang Chi tiết sản phẩm mật độ cao, 0 khoảng trắng thừa (/shop/{productSlug}).
     */
    public function show(Request $request, string $productSlug): View
    {
        $product = ShopProduct::query()
            ->active()
            ->where('slug', $productSlug)
            ->whereHas('category', static fn (Builder $q): Builder => $q->where('is_active', true))
            ->with('category')
            ->firstOrFail();

        $this->recordUniqueProductView($request, $product);

        $categories = ShopCategory::query()
            ->active()
            ->withCount('activeProducts')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // 1. Khối "Mua Kèm Trọn Bộ" ở cột phải / dưới giá (ưu tiên sản phẩm Admin chọn, sau đó cùng dịp cưới)
        $relatedIds = array_values(array_filter(array_map('intval', (array) ($product->related_product_ids_json ?? []))));
        $bundleProducts = collect();
        if ($relatedIds !== []) {
            $bundleProducts = ShopProduct::query()
                ->active()
                ->whereIn('id', $relatedIds)
                ->where('id', '!=', $product->id)
                ->whereHas('category', static fn (Builder $q): Builder => $q->where('is_active', true))
                ->limit(4)
                ->get();
        }

        if ($bundleProducts->count() < 4) {
            $excludeIds = array_merge([$product->id], $bundleProducts->pluck('id')->all());
            $filler = ShopProduct::query()
                ->active()
                ->whereNotIn('id', $excludeIds)
                ->whereHas('category', static fn (Builder $q): Builder => $q->where('is_active', true))
                ->when(
                    $product->wedding_stage_tag,
                    fn (Builder $q) => $q->orderByRaw('CASE WHEN wedding_stage_tag = ? THEN 0 ELSE 1 END', [$product->wedding_stage_tag])
                )
                ->orderByDesc('is_featured')
                ->orderByDesc('click_count')
                ->limit(4 - $bundleProducts->count())
                ->get();

            $bundleProducts = $bundleProducts->concat($filler);
        }

        // 2. Lưới sản phẩm gợi ý bên dưới (10 sản phẩm = vừa khít 2 hàng 5 cột Desktop & 5 hàng 2 cột Mobile)
        $excludeForSimilar = array_merge([$product->id], $bundleProducts->pluck('id')->all());
        $similarProducts = ShopProduct::query()
            ->active()
            ->whereNotIn('id', $excludeForSimilar)
            ->whereHas('category', static fn (Builder $q): Builder => $q->where('is_active', true))
            ->with('category')
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(10)
            ->get();

        if ($similarProducts->count() < 4 && $bundleProducts->isNotEmpty()) {
            $similarProducts = ShopProduct::query()
                ->active()
                ->where('id', '!=', $product->id)
                ->whereHas('category', static fn (Builder $q): Builder => $q->where('is_active', true))
                ->with('category')
                ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id])
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->limit(10)
                ->get();
        }

        $canonicalUrl = trim((string) $product->canonical_override) !== ''
            ? trim((string) $product->canonical_override)
            : route('shop.show', ['productSlug' => $product->slug]);

        $jsonLd = $this->schemaService->encodeJsonLd(
            $this->schemaService->buildProductGraph($product, $canonicalUrl)
        );

        return view('client.pages.shop.show', [
            'product' => $product,
            'galleryItems' => $product->resolvedGalleryItems(),
            'categories' => $categories,
            'bundleProducts' => $bundleProducts,
            'similarProducts' => $similarProducts,
            'canonicalUrl' => $canonicalUrl,
            'jsonLd' => $jsonLd,
        ]);
    }

    /**
     * Cổng kích hoạt mua hàng ẩn link 100% (POST /shop/di/{publicCode}).
     * Chỉ người dùng thật bấm nút form POST mới kích hoạt chuyển hướng 302 sang Shopee App / Web.
     */
    public function redirectOutbound(Request $request, string $publicCode): RedirectResponse
    {
        $product = ShopProduct::query()
            ->active()
            ->where('public_code', $publicCode)
            ->firstOrFail();

        $targetUrl = trim((string) $product->getAttribute('affiliate_url'));
        if ($targetUrl === '' || ! preg_match('/^https?:\/\//i', $targetUrl)) {
            return redirect()
                ->route('shop.show', ['productSlug' => $product->slug])
                ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        $ua = (string) $request->userAgent();
        if (! $this->isKnownCrawlerUserAgent($ua)) {
            $rawPlacement = strtolower(trim((string) $request->input('placement', 'grid_card')));
            $placement = in_array($rawPlacement, self::ALLOWED_PLACEMENTS, true) ? $rawPlacement : 'grid_card';
            $isMobile = (bool) preg_match('/Mobile|Android|iPhone|iPad|iPod|Zalo/i', $ua);

            $ipHash = hash('sha256', ((string) $request->ip()).'|'.now()->format('Y-m-d').'|'.config('app.key'));
            $refererPath = null;
            $rawReferer = (string) $request->headers->get('referer', '');
            if ($rawReferer !== '') {
                $parsedPath = parse_url($rawReferer, PHP_URL_PATH);
                if (is_string($parsedPath) && $parsedPath !== '') {
                    $refererPath = substr($parsedPath, 0, 250);
                }
            }

            // Chống đếm trùng khi khách bấm đúp liên tiếp trong 12 giây
            $recentDuplicate = ShopOutboundClick::query()
                ->where('product_id', $product->id)
                ->where('ip_hash', $ipHash)
                ->where('clicked_at', '>=', now()->subSeconds(12))
                ->exists();

            if (! $recentDuplicate) {
                ShopOutboundClick::query()->create([
                    'product_id' => $product->id,
                    'placement' => $placement,
                    'device_type' => $isMobile ? 'mobile' : 'desktop',
                    'referer_path' => $refererPath,
                    'ip_hash' => $ipHash,
                    'clicked_at' => now(),
                ]);

                ShopProduct::query()->whereKey($product->id)->increment('click_count');
            }
        }

        return redirect()
            ->away($targetUrl, 302)
            ->withHeaders([
                'X-Robots-Tag' => 'noindex, nofollow, noarchive',
                'Referrer-Policy' => 'no-referrer',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            ]);
    }

    /**
     * Phòng vệ: Mọi truy cập GET trực tiếp vào /shop/di/{publicCode} (từ bot hoặc gõ tay URL)
     * tuyệt đối KHÔNG tiết lộ link Shopee mà quay về trang chi tiết sản phẩm trên mayhen.vn.
     */
    public function redirectOutboundGetFallback(string $publicCode): RedirectResponse
    {
        $product = ShopProduct::query()
            ->active()
            ->where('public_code', $publicCode)
            ->firstOrFail();

        return redirect()
            ->route('shop.show', ['productSlug' => $product->slug], 302)
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
    }

    /**
     * @return array{q: string, dip: string, gia: string, sap_xep: string}
     */
    protected function extractCatalogFilters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'dip' => trim((string) $request->query('dip', '')),
            'gia' => trim((string) $request->query('gia', '')),
            'sap_xep' => trim((string) $request->query('sap-xep', '')),
        ];
    }

    /**
     * @param  Builder<ShopProduct>  $query
     * @param  array{q: string, dip: string, gia: string, sap_xep: string}  $filters
     */
    protected function applyCatalogFilters(Builder $query, array $filters): void
    {
        if ($filters['q'] !== '') {
            $kw = $filters['q'];
            $query->where(static function (Builder $sub) use ($kw): void {
                $sub->where('name', 'like', '%'.$kw.'%')
                    ->orWhere('short_summary', 'like', '%'.$kw.'%')
                    ->orWhere('sku', 'like', '%'.$kw.'%');
            });
        }

        if ($filters['dip'] !== '' && array_key_exists($filters['dip'], ShopProduct::WEDDING_STAGES)) {
            $query->where('wedding_stage_tag', $filters['dip']);
        }

        match ($filters['gia']) {
            'duoi-99k' => $query->where('price_vnd', '<=', 99_000),
            '100k-299k' => $query->whereBetween('price_vnd', [100_000, 299_000]),
            'tren-300k' => $query->where('price_vnd', '>=', 300_000),
            'giam-sau' => $query->where('discount_percent', '>=', 30),
            default => null,
        };

        match ($filters['sap_xep']) {
            'ban-chay' => $query->orderByDesc('click_count')->orderByDesc('is_featured')->orderBy('sort_order'),
            'giam-nhieu' => $query->orderByDesc('discount_percent')->orderBy('price_vnd'),
            'gia-thap' => $query->orderBy('price_vnd')->orderBy('id'),
            'gia-cao' => $query->orderByDesc('price_vnd')->orderBy('id'),
            'moi-nhat' => $query->orderByDesc('id'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('id'),
        };
    }

    protected function recordUniqueProductView(Request $request, ShopProduct $product): void
    {
        if ($this->isKnownCrawlerUserAgent((string) $request->userAgent())) {
            return;
        }

        if ($request->hasSession()) {
            $sessionKey = 'mayhen_shop_viewed_'.$product->id;
            if ($request->session()->has($sessionKey)) {
                return;
            }
            $request->session()->put($sessionKey, 1);
        }

        ShopProduct::query()->whereKey($product->id)->increment('view_count');
    }

    protected function isKnownCrawlerUserAgent(string $ua): bool
    {
        if ($ua === '') {
            return false;
        }

        return (bool) preg_match('/Googlebot|bingbot|YandexBot|Baiduspider|DuckDuckBot|Slurp|AhrefsBot|SemrushBot|MJ12bot|DotBot|PetalBot|facebookexternalhit|Twitterbot|LinkedInBot/i', $ua);
    }
}

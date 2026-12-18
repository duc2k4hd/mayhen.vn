<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\PartnerShopProduct;
use App\Models\ShopCategory;
use App\Models\ShopOutboundClick;
use App\Models\ShopProduct;
use App\Services\Shop\ShopSeoSchemaService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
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
        'board_moodboard',
        'board_list',
        'board_drawer',
        'board_suggest',
    ];

    public const BOARD_BG_THEMES = ['linen', 'gallery', 'walnut', 'crimson'];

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

        $partnerOffers = PartnerShopProduct::query()
            ->publiclyVisible()
            ->with('shop:id,name,slug,public_address')
            ->where('shared_product_id', $product->id)
            ->orderBy('price_vnd')
            ->limit(12)
            ->get();

        return view('client.pages.shop.show', [
            'product' => $product,
            'galleryItems' => $product->resolvedGalleryItems(),
            'categories' => $categories,
            'bundleProducts' => $bundleProducts,
            'similarProducts' => $similarProducts,
            'partnerOffers' => $partnerOffers,
            'canonicalUrl' => $canonicalUrl,
            'jsonLd' => $jsonLd,
        ]);
    }

    /**
     * Trang "Góc Phối & Dự Trù Đồ Cưới" (/shop/goc-phoi-cuoi) — hỗ trợ cả bảng cá nhân (localStorage)
     * lẫn mở link chia sẻ qua Zalo (?s=code1:2,code2:1&bg=linen&t=...).
     * Luôn gắn noindex, follow để bảo vệ SEO sạch cho /shop.
     */
    public function board(Request $request): View
    {
        $categories = ShopCategory::query()
            ->active()
            ->withCount('activeProducts')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $rawShared = trim((string) $request->query('s', ''));
        $rawBg = strtolower(trim((string) $request->query('bg', 'linen')));
        $sharedBg = in_array($rawBg, self::BOARD_BG_THEMES, true) ? $rawBg : 'linen';
        $sharedLayout = strtolower(trim((string) $request->query('l', 'grid'))) === 'canvas' ? 'canvas' : 'grid';
        $sharedTitle = mb_substr(trim(strip_tags((string) $request->query('t', ''))), 0, 80, 'UTF-8');

        $sharedPositions = [];
        $rawPos = trim((string) $request->query('p', ''));
        if ($rawPos !== '') {
            foreach (array_slice(explode(',', $rawPos), 0, 40) as $idx => $pTok) {
                $coords = explode('_', trim($pTok));
                if (count($coords) >= 2 && is_numeric($coords[0]) && is_numeric($coords[1])) {
                    $sharedPositions[$idx] = [
                        'x' => max(0.0, min(95.0, round((float) $coords[0], 1))),
                        'y' => max(0.0, min(95.0, round((float) $coords[1], 1))),
                        'scale' => isset($coords[2]) && is_numeric($coords[2])
                            ? max(0.75, min(1.45, round((float) $coords[2], 2)))
                            : 1.0,
                    ];
                }
            }
        }

        $sharedEntries = [];
        if ($rawShared !== '') {
            foreach (array_slice(explode(',', $rawShared), 0, 40) as $token) {
                $parts = explode(':', trim($token), 2);
                $code = trim((string) ($parts[0] ?? ''));
                if ($code === '' || ! preg_match('/^[a-zA-Z0-9_-]{4,32}$/', $code)) {
                    continue;
                }
                $qty = isset($parts[1]) && ctype_digit($parts[1]) ? max(1, min(999, (int) $parts[1])) : 1;
                $sharedEntries[$code] = $qty;
            }
        }

        $sharedMode = $sharedEntries !== [];
        $sharedItems = [];

        if ($sharedMode) {
            $foundProducts = ShopProduct::query()
                ->active()
                ->whereIn('public_code', array_keys($sharedEntries))
                ->whereHas('category', static fn (Builder $q): Builder => $q->where('is_active', true))
                ->with('category')
                ->get()
                ->keyBy('public_code');

            $posCursor = 0;
            foreach ($sharedEntries as $code => $qty) {
                $prod = $foundProducts->get($code);
                if ($prod !== null) {
                    $payload = $prod->toPublicBoardPayload();
                    $payload['qty'] = $qty;
                    $payload['checked'] = false;
                    if (isset($sharedPositions[$posCursor])) {
                        $payload['x'] = $sharedPositions[$posCursor]['x'];
                        $payload['y'] = $sharedPositions[$posCursor]['y'];
                        $payload['scale'] = $sharedPositions[$posCursor]['scale'];
                    }
                    $sharedItems[] = $payload;
                }
                $posCursor++;
            }
        }

        $suggestedProducts = $this->resolveBoardSuggestions(array_keys($sharedEntries), [], [], 8);

        return view('client.pages.shop.board', [
            'categories' => $categories,
            'stages' => ShopProduct::WEDDING_STAGES,
            'sharedMode' => $sharedMode,
            'sharedItems' => $sharedItems,
            'sharedBg' => $sharedBg,
            'sharedLayout' => $sharedLayout,
            'sharedTitle' => $sharedTitle,
            'suggestedProducts' => $suggestedProducts,
            'canonicalUrl' => route('shop.board'),
        ]);
    }

    /**
     * API đồng bộ giá, ảnh, tình trạng hàng mới nhất & gợi ý lấp đầy góc cưới (POST /shop/api/goc-phoi).
     * 100% chỉ trả dữ liệu công khai, tuyệt đối KHÔNG bao giờ lộ affiliate_url.
     */
    public function hydrateBoard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'codes' => ['nullable', 'array', 'max:40'],
            'codes.*' => ['string', 'regex:/^[a-zA-Z0-9_-]{4,32}$/'],
        ]);

        $requestedCodes = array_values(array_unique(array_map('strval', (array) ($validated['codes'] ?? []))));

        $items = [];
        $presentStages = [];
        $presentCategoryIds = [];

        if ($requestedCodes !== []) {
            $found = ShopProduct::query()
                ->active()
                ->whereIn('public_code', $requestedCodes)
                ->whereHas('category', static fn (Builder $q): Builder => $q->where('is_active', true))
                ->with('category')
                ->get()
                ->keyBy('public_code');

            foreach ($requestedCodes as $code) {
                $prod = $found->get($code);
                if ($prod === null) {
                    continue;
                }
                $items[] = $prod->toPublicBoardPayload();
                if (trim((string) $prod->wedding_stage_tag) !== '') {
                    $presentStages[] = (string) $prod->wedding_stage_tag;
                }
                if ($prod->category_id) {
                    $presentCategoryIds[] = (int) $prod->category_id;
                }
            }
        }

        $suggestions = $this->resolveBoardSuggestions(
            $requestedCodes,
            array_values(array_unique($presentStages)),
            array_values(array_unique($presentCategoryIds)),
            6
        );

        return response()
            ->json([
                'success' => true,
                'items' => $items,
                'suggestions' => array_map(
                    static fn (ShopProduct $p): array => $p->toPublicBoardPayload(),
                    $suggestions->all()
                ),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * @param  list<string>  $excludeCodes
     * @param  list<string>  $priorityStages
     * @param  list<int>  $priorityCategoryIds
     * @return Collection<int, ShopProduct>
     */
    protected function resolveBoardSuggestions(
        array $excludeCodes,
        array $priorityStages,
        array $priorityCategoryIds,
        int $limit = 6
    ): Collection {
        $query = ShopProduct::query()
            ->active()
            ->whereHas('category', static fn (Builder $q): Builder => $q->where('is_active', true))
            ->with('category');

        if ($excludeCodes !== []) {
            $query->whereNotIn('public_code', $excludeCodes);
        }

        if ($priorityStages !== []) {
            $placeholders = implode(',', array_fill(0, count($priorityStages), '?'));
            $query->orderByRaw("CASE WHEN wedding_stage_tag IN ({$placeholders}) THEN 0 ELSE 1 END", $priorityStages);
        } elseif ($priorityCategoryIds !== []) {
            $placeholders = implode(',', array_fill(0, count($priorityCategoryIds), '?'));
            $query->orderByRaw("CASE WHEN category_id IN ({$placeholders}) THEN 0 ELSE 1 END", $priorityCategoryIds);
        }

        return $query
            ->orderByDesc('is_featured')
            ->orderByDesc('click_count')
            ->orderBy('sort_order')
            ->limit($limit)
            ->get();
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

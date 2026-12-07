<?php

declare(strict_types=1);

namespace App\Services\Shop;

use App\Models\PlatformSetting;
use App\Models\ShopCategory;
use App\Models\ShopProduct;
use Illuminate\Support\Collection;

/**
 * Xây dựng dữ liệu có cấu trúc JSON-LD chuẩn Google Search Central 2025–2026 cho /shop:
 * - BreadcrumbList + Product + Offer (VND số nguyên khớp 100% giao diện, Offer.url trỏ về canonical mayhen.vn, 0 rò rỉ link ngoài).
 * - Chỉ xuất Editorial Review khi sản phẩm có bài nhận định hiển thị thật trên trang (tuyệt đối không sinh AggregateRating ảo).
 * - CollectionPage + ItemList cho /shop và /shop/danh-muc/{slug}.
 */
class ShopSeoSchemaService
{
    /**
     * Schema cho trang chủ cửa hàng (/shop) hoặc trang danh mục (/shop/danh-muc/{slug}).
     *
     * @param  Collection<int, ShopProduct>  $products
     * @return array<string, mixed>
     */
    public function buildCatalogGraph(
        string $pageUrl,
        string $pageName,
        string $pageDescription,
        Collection $products,
        ?ShopCategory $category = null
    ): array {
        $brandName = PlatformSetting::getBrandName();

        $breadcrumbs = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Trang chủ',
                'item' => route('home'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Shop Phụ Kiện & Sính Lễ Cưới',
                'item' => route('shop.index'),
            ],
        ];

        if ($category !== null) {
            $breadcrumbs[] = [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => $category->name,
                'item' => route('shop.category', ['categorySlug' => $category->slug]),
            ];
        }

        $itemListElements = [];
        foreach ($products->values() as $index => $product) {
            $itemListElements[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'url' => route('shop.show', ['productSlug' => $product->slug]),
                'name' => $product->name,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $pageUrl.'#breadcrumb',
                    'itemListElement' => $breadcrumbs,
                ],
                [
                    '@type' => 'CollectionPage',
                    '@id' => $pageUrl.'#collection',
                    'url' => $pageUrl,
                    'name' => $pageName,
                    'description' => $pageDescription,
                    'inLanguage' => 'vi-VN',
                    'isPartOf' => [
                        '@type' => 'WebSite',
                        'name' => $brandName,
                        'url' => route('home'),
                    ],
                    'breadcrumb' => ['@id' => $pageUrl.'#breadcrumb'],
                    'mainEntity' => [
                        '@type' => 'ItemList',
                        'numberOfItems' => count($itemListElements),
                        'itemListOrder' => 'https://schema.org/ItemListOrderAscending',
                        'itemListElement' => $itemListElements,
                    ],
                ],
            ],
        ];
    }

    /**
     * Schema chuẩn Rich Snippet cho trang chi tiết sản phẩm (/shop/{productSlug}).
     *
     * @return array<string, mixed>
     */
    public function buildProductGraph(ShopProduct $product, string $canonicalUrl): array
    {
        $brandName = PlatformSetting::getBrandName();
        $category = $product->category;

        $breadcrumbs = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Trang chủ',
                'item' => route('home'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Shop Cưới',
                'item' => route('shop.index'),
            ],
        ];

        $pos = 3;
        if ($category !== null) {
            $breadcrumbs[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'name' => $category->name,
                'item' => route('shop.category', ['categorySlug' => $category->slug]),
            ];
        }

        $breadcrumbs[] = [
            '@type' => 'ListItem',
            'position' => $pos,
            'name' => $product->name,
            'item' => $canonicalUrl,
        ];

        $images = array_values(array_unique(array_map(
            static fn (array $item): string => $item['cover'],
            $product->resolvedGalleryItems()
        )));

        $productEntity = [
            '@type' => 'Product',
            '@id' => $canonicalUrl.'#product',
            'name' => $product->name,
            'sku' => (string) ($product->sku ?: ('MH-SP-'.strtoupper($product->public_code))),
            'image' => $images,
            'description' => $product->resolvedMetaDescription(),
            'brand' => [
                '@type' => 'Brand',
                'name' => $brandName.' Curated',
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => $canonicalUrl,
                'priceCurrency' => 'VND',
                'price' => (string) ((int) $product->price_vnd),
                'priceValidUntil' => now()->addMonths(6)->format('Y-m-d'),
                'itemCondition' => 'https://schema.org/NewCondition',
                'availability' => $product->in_stock
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            ],
        ];

        if ($category !== null) {
            $productEntity['category'] = $category->name;
        }

        // Chỉ đính kèm Review biên tập khi trang thực sự hiển thị hộp đánh giá biên tập
        $reviewNote = trim((string) ($product->editorial_review_note ?? ''));
        $ratingVal = $product->editorial_rating !== null ? (float) $product->editorial_rating : 0.0;
        if ($reviewNote !== '' && $ratingVal >= 1.0 && $ratingVal <= 5.0) {
            $productEntity['review'] = [
                '@type' => 'Review',
                'author' => [
                    '@type' => 'Organization',
                    'name' => 'Ban Biên Tập Phụ Kiện Cưới '.$brandName,
                ],
                'datePublished' => ($product->updated_at ?? now())->format('Y-m-d'),
                'reviewBody' => $reviewNote,
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => number_format($ratingVal, 1, '.', ''),
                    'bestRating' => '5',
                    'worstRating' => '1',
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $canonicalUrl.'#breadcrumb',
                    'itemListElement' => $breadcrumbs,
                ],
                $productEntity,
            ],
        ];
    }

    /**
     * Render thẻ <script type="application/ld+json"> an toàn.
     *
     * @param  array<string, mixed>  $graph
     */
    public function encodeJsonLd(array $graph): string
    {
        return (string) json_encode(
            $graph,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
        );
    }
}

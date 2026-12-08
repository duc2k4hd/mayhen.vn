<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ShopProduct extends Model
{
    protected $table = 'shop_products';

    /**
     * Danh sách các giai đoạn/dịp lễ chuẩn cho bộ lọc nhanh & tư vấn đám cưới.
     *
     * @var array<string, string>
     */
    public const WEDDING_STAGES = [
        'le-an-hoi' => 'Lễ Ăn Hỏi & Gia Tiên',
        'phong-tan-hon' => 'Phòng Tân Hôn',
        'co-dau-chu-re' => 'Cô Dâu & Chú Rể',
        'ban-gallery' => 'Bàn Gallery & Đón Khách',
        'qua-cam-on' => 'Quà Cảm Ơn Khách Mời',
        'dao-cu-chup-anh' => 'Pháo Giấy & Đạo Cụ Lễ Cưới',
    ];

    protected $fillable = [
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
        'content_html',
        'editorial_rating',
        'editorial_review_note',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_override',
        'is_featured',
        'is_active',
        'in_stock',
        'sort_order',
        'view_count',
        'click_count',
        'related_product_ids_json',
    ];

    /**
     * BẢO MẬT AFFILIATE TUYỆT ĐỐI: Không bao giờ serialize affiliate_url ra JSON/Array công khai.
     *
     * @var list<string>
     */
    protected $hidden = [
        'affiliate_url',
    ];

    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'price_vnd' => 'integer',
            'original_price_vnd' => 'integer',
            'discount_percent' => 'integer',
            'gallery_json' => 'array',
            'highlights_json' => 'array',
            'specs_json' => 'array',
            'recommended_days_before' => 'integer',
            'editorial_rating' => 'float',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'in_stock' => 'boolean',
            'sort_order' => 'integer',
            'view_count' => 'integer',
            'click_count' => 'integer',
            'related_product_ids_json' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $product): void {
            if (trim((string) $product->public_code) === '') {
                $product->public_code = self::generateUniquePublicCode();
            }

            if (trim((string) $product->sku) === '') {
                $product->sku = 'MH-SP-'.strtoupper(substr($product->public_code, 0, 6));
            }

            $product->discount_percent = self::computeDiscountPercent(
                (int) $product->price_vnd,
                $product->original_price_vnd !== null ? (int) $product->original_price_vnd : null
            );
        });
    }

    public static function generateUniquePublicCode(): string
    {
        do {
            $code = strtolower(Str::random(10));
        } while (self::query()->where('public_code', $code)->exists());

        return $code;
    }

    public static function computeDiscountPercent(int $priceVnd, ?int $originalPriceVnd): int
    {
        if ($originalPriceVnd === null || $originalPriceVnd <= 0 || $priceVnd <= 0 || $originalPriceVnd <= $priceVnd) {
            return 0;
        }

        return min(95, max(1, (int) round((($originalPriceVnd - $priceVnd) / $originalPriceVnd) * 100)));
    }

    /**
     * @return BelongsTo<ShopCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ShopCategory::class, 'category_id');
    }

    /**
     * @return HasMany<ShopOutboundClick, $this>
     */
    public function outboundClicks(): HasMany
    {
        return $this->hasMany(ShopOutboundClick::class, 'product_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function formattedPrice(): string
    {
        return number_format((int) $this->price_vnd, 0, ',', '.').'đ';
    }

    public function formattedOriginalPrice(): ?string
    {
        $orig = (int) ($this->original_price_vnd ?? 0);
        if ($orig <= (int) $this->price_vnd) {
            return null;
        }

        return number_format($orig, 0, ',', '.').'đ';
    }

    public function savingsVnd(): int
    {
        $orig = (int) ($this->original_price_vnd ?? 0);
        if ($orig <= (int) $this->price_vnd) {
            return 0;
        }

        return $orig - (int) $this->price_vnd;
    }

    public function formattedSavings(): ?string
    {
        $savings = $this->savingsVnd();
        if ($savings <= 0) {
            return null;
        }

        return number_format($savings, 0, ',', '.').'đ';
    }

    public function resolvedThumbnailUrl(): string
    {
        $path = trim((string) ($this->thumbnail_url ?: $this->cover_image_url));
        if ($path === '') {
            return asset('assets/client/images/shop/default-product-400.webp');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }

    public function resolvedCoverUrl(): string
    {
        $path = trim((string) ($this->cover_image_url ?: $this->thumbnail_url));
        if ($path === '') {
            return asset('assets/client/images/shop/default-product-800.webp');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }

    public function resolvedImageAlt(): string
    {
        $alt = trim((string) $this->image_alt);

        return $alt !== '' ? $alt : $this->name.' — Phụ kiện cưới tuyển chọn Mây Hẹn';
    }

    /**
     * @return list<array{thumb: string, cover: string, alt: string}>
     */
    public function resolvedGalleryItems(): array
    {
        $items = [
            [
                'thumb' => $this->resolvedThumbnailUrl(),
                'cover' => $this->resolvedCoverUrl(),
                'alt' => $this->resolvedImageAlt(),
            ],
        ];

        $rawGallery = is_array($this->gallery_json) ? $this->gallery_json : [];
        foreach ($rawGallery as $idx => $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $coverRaw = trim((string) ($entry['cover'] ?? $entry['url'] ?? ''));
            if ($coverRaw === '') {
                continue;
            }
            $thumbRaw = trim((string) ($entry['thumb'] ?? $coverRaw));
            $coverUrl = (str_starts_with($coverRaw, 'http://') || str_starts_with($coverRaw, 'https://'))
                ? $coverRaw
                : asset(ltrim($coverRaw, '/'));
            $thumbUrl = (str_starts_with($thumbRaw, 'http://') || str_starts_with($thumbRaw, 'https://'))
                ? $thumbRaw
                : asset(ltrim($thumbRaw, '/'));

            if ($coverUrl === $items[0]['cover']) {
                continue;
            }

            $items[] = [
                'thumb' => $thumbUrl,
                'cover' => $coverUrl,
                'alt' => trim((string) ($entry['alt'] ?? '')) ?: ($this->name.' - góc chụp '.($idx + 2)),
            ];
        }

        return $items;
    }

    public function stageLabel(): ?string
    {
        $key = trim((string) $this->wedding_stage_tag);
        if ($key === '') {
            return null;
        }

        return self::WEDDING_STAGES[$key] ?? $key;
    }

    public function ctrPercent(): float
    {
        $views = (int) $this->view_count;
        $clicks = (int) $this->click_count;
        if ($views <= 0) {
            return $clicks > 0 ? 100.0 : 0.0;
        }

        return round(($clicks / $views) * 100, 1);
    }

    public function resolvedMetaTitle(): string
    {
        $custom = trim((string) $this->meta_title);
        if ($custom !== '') {
            return $custom;
        }

        return Str::limit($this->name.' — Giá Ưu Đãi '.$this->formattedPrice(), 65, '');
    }

    public function resolvedMetaDescription(): string
    {
        $custom = trim((string) $this->meta_description);
        if ($custom !== '') {
            return $custom;
        }

        $summary = trim((string) $this->short_summary);
        if ($summary !== '') {
            return Str::limit($summary.' Giá ưu đãi '.$this->formattedPrice().'.', 158);
        }

        return Str::limit('Mua '.$this->name.' đẹp chuẩn đám cưới, giá ưu đãi '.$this->formattedPrice().', giao hàng tận nơi nhanh chóng.', 158);
    }

    /**
     * Dữ liệu an toàn 100% cho ngăn kéo "Xem nhanh" trên Mobile/Desktop (0 rò rỉ affiliate_url).
     *
     * @return array<string, mixed>
     */
    public function toPublicQuickViewPayload(): array
    {
        return [
            'code' => (string) $this->public_code,
            'name' => $this->name,
            'slug' => (string) $this->slug,
            'sku' => (string) $this->sku,
            'thumb' => $this->resolvedThumbnailUrl(),
            'cover' => $this->resolvedCoverUrl(),
            'alt' => $this->resolvedImageAlt(),
            'price' => $this->formattedPrice(),
            'price_vnd' => (int) $this->price_vnd,
            'original_price' => $this->formattedOriginalPrice(),
            'original_price_vnd' => $this->original_price_vnd !== null ? (int) $this->original_price_vnd : null,
            'discount_percent' => (int) $this->discount_percent,
            'savings' => $this->formattedSavings(),
            'voucher_code' => $this->voucher_code ? (string) $this->voucher_code : null,
            'voucher_note' => $this->voucher_note ? (string) $this->voucher_note : null,
            'sold_display' => $this->sold_display ? (string) $this->sold_display : null,
            'stage_key' => trim((string) ($this->wedding_stage_tag ?? '')),
            'stage_label' => $this->stageLabel(),
            'category_name' => $this->category?->name ?? 'Phụ kiện cưới',
            'days_before' => $this->recommended_days_before ? (int) $this->recommended_days_before : null,
            'summary' => (string) ($this->short_summary ?? ''),
            'highlights' => array_slice(array_values(array_filter((array) ($this->highlights_json ?? []))), 0, 4),
            'specs' => array_slice(array_values(array_filter((array) ($this->specs_json ?? []))), 0, 4),
            'detail_url' => route('shop.show', ['productSlug' => $this->slug]),
            'go_url' => route('shop.go', ['publicCode' => $this->public_code]),
        ];
    }

    /**
     * Dữ liệu công khai gọn nhẹ cho "Góc Phối & Dự Trù Đồ Cưới" (0 rò rỉ affiliate_url).
     *
     * @return array<string, mixed>
     */
    public function toPublicBoardPayload(): array
    {
        return [
            'code' => (string) $this->public_code,
            'name' => (string) $this->name,
            'slug' => (string) $this->slug,
            'sku' => (string) ($this->sku ?? ''),
            'thumb' => $this->resolvedThumbnailUrl(),
            'cover' => $this->resolvedCoverUrl(),
            'alt' => $this->resolvedImageAlt(),
            'price_vnd' => (int) $this->price_vnd,
            'original_price_vnd' => $this->original_price_vnd !== null ? (int) $this->original_price_vnd : null,
            'discount_percent' => (int) $this->discount_percent,
            'price_formatted' => $this->formattedPrice(),
            'original_price_formatted' => $this->formattedOriginalPrice(),
            'stage_key' => trim((string) ($this->wedding_stage_tag ?? '')),
            'stage_label' => $this->stageLabel() ?: ($this->category?->name ?? 'Phụ kiện cưới'),
            'category_name' => $this->category?->name ?? 'Phụ kiện cưới',
            'days_before' => $this->recommended_days_before ? (int) $this->recommended_days_before : null,
            'voucher_code' => $this->voucher_code ? (string) $this->voucher_code : null,
            'voucher_note' => $this->voucher_note ? (string) $this->voucher_note : null,
            'in_stock' => (bool) $this->in_stock,
            'detail_url' => route('shop.show', ['productSlug' => $this->slug]),
            'go_url' => route('shop.go', ['publicCode' => $this->public_code]),
        ];
    }
}

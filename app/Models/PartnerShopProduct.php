<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class PartnerShopProduct extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUS_LOCKED = 'locked';

    protected $table = 'partner_shop_products';

    protected $fillable = [
        'partner_shop_id',
        'category_id',
        'shared_product_id',
        'name',
        'slug',
        'sku',
        'price_vnd',
        'original_price_vnd',
        'stock_quantity',
        'low_stock_threshold',
        'thumbnail_url',
        'gallery_json',
        'short_description',
        'description',
        'variants_json',
        'attributes_json',
        'status',
        'is_draft',
        'view_count',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_vnd' => 'integer',
            'original_price_vnd' => 'integer',
            'stock_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'gallery_json' => 'array',
            'variants_json' => 'array',
            'attributes_json' => 'array',
            'is_draft' => 'boolean',
            'view_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PartnerShopCategory::class, 'category_id');
    }

    public function sharedProduct(): BelongsTo
    {
        return $this->belongsTo(ShopProduct::class, 'shared_product_id');
    }

    public function scopePubliclyVisible(Builder $query, ?Carbon $now = null): Builder
    {
        return $query
            ->where('partner_shop_products.status', self::STATUS_ACTIVE)
            ->whereHas('shop', static fn (Builder $q) => $q->publiclyVisible($now));
    }

    /**
     * @return array<int, array{sku: string, label: string, price_vnd: int, stock_quantity: int}>
     */
    public function normalizedVariants(): array
    {
        $raw = is_array($this->variants_json) ? $this->variants_json : [];
        $out = [];
        foreach ($raw as $v) {
            if (! is_array($v) || empty($v['label'])) {
                continue;
            }
            $out[] = [
                'sku' => (string) ($v['sku'] ?? ''),
                'label' => trim((string) $v['label']),
                'price_vnd' => max(0, (int) ($v['price_vnd'] ?? $this->price_vnd)),
                'stock_quantity' => max(0, (int) ($v['stock_quantity'] ?? 0)),
            ];
        }

        return $out;
    }

    public function hasVariants(): bool
    {
        return count($this->normalizedVariants()) > 0;
    }

    public function effectiveStock(?string $variantLabel = null): int
    {
        $variants = $this->normalizedVariants();
        if ($variants === []) {
            return max(0, (int) $this->stock_quantity);
        }

        if ($variantLabel !== null && $variantLabel !== '') {
            foreach ($variants as $variant) {
                if ($variant['label'] === $variantLabel) {
                    return $variant['stock_quantity'];
                }
            }

            return 0;
        }

        return array_sum(array_column($variants, 'stock_quantity'));
    }

    public function effectivePrice(?string $variantLabel = null): int
    {
        if ($variantLabel !== null && $variantLabel !== '') {
            foreach ($this->normalizedVariants() as $variant) {
                if ($variant['label'] === $variantLabel) {
                    return $variant['price_vnd'];
                }
            }
        }

        return max(0, (int) $this->price_vnd);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'Đang bán',
            self::STATUS_DRAFT => 'Bản nháp',
            self::STATUS_HIDDEN => 'Đang ẩn',
            self::STATUS_LOCKED => 'Bị khóa',
            default => $this->status,
        };
    }
}

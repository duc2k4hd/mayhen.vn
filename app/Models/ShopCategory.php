<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ShopCategory extends Model
{
    protected $table = 'shop_categories';

    protected $fillable = [
        'name',
        'slug',
        'icon_url',
        'short_description',
        'seo_intro_html',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<ShopProduct, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(ShopProduct::class, 'category_id');
    }

    /**
     * @return HasMany<ShopProduct, $this>
     */
    public function activeProducts(): HasMany
    {
        return $this->hasMany(ShopProduct::class, 'category_id')->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function resolvedIconUrl(): string
    {
        $path = trim((string) $this->icon_url);
        if ($path === '') {
            return asset('assets/client/images/shop/default-product-400.webp');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }

    public function resolvedMetaTitle(): string
    {
        $custom = trim((string) $this->meta_title);
        if ($custom !== '') {
            return $custom;
        }

        return $this->name.' Đám Cưới Đẹp, Chọn Lọc Giá Tốt';
    }

    public function resolvedMetaDescription(): string
    {
        $custom = trim((string) $this->meta_description);
        if ($custom !== '') {
            return $custom;
        }

        $short = trim((string) $this->short_description);
        if ($short !== '') {
            return Str::limit($short, 156);
        }

        return 'Tuyển chọn '.mb_strtolower($this->name, 'UTF-8').' tinh tế cho lễ ăn hỏi, thành hôn và tiệc cưới với mức giá ưu đãi tốt nhất.';
    }
}

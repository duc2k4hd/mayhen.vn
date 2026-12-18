<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PartnerShopCategory extends Model
{
    protected $table = 'partner_shop_categories';

    protected $fillable = [
        'partner_shop_id',
        'parent_id',
        'name',
        'slug',
        'description',
        'image_url',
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

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(PartnerShopProduct::class, 'category_id');
    }

    public function scopePubliclyVisible(Builder $query, ?Carbon $now = null): Builder
    {
        return $query
            ->where('partner_shop_categories.is_active', true)
            ->whereHas('shop', static fn (Builder $q) => $q->publiclyVisible($now));
    }
}

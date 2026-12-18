<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerShopInventoryLog extends Model
{
    public $timestamps = false;

    protected $table = 'partner_shop_inventory_logs';

    protected $fillable = [
        'partner_shop_id',
        'product_id',
        'variant_label',
        'actor_user_id',
        'change_type',
        'quantity_before',
        'quantity_after',
        'quantity_delta',
        'price_before_vnd',
        'price_after_vnd',
        'reason',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity_before' => 'integer',
            'quantity_after' => 'integer',
            'quantity_delta' => 'integer',
            'price_before_vnd' => 'integer',
            'price_after_vnd' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id')->withTrashed();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PartnerShopProduct::class, 'product_id')->withTrashed();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}

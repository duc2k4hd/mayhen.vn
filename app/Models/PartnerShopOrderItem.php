<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerShopOrderItem extends Model
{
    protected $table = 'partner_shop_order_items';

    protected $fillable = [
        'partner_shop_order_id',
        'partner_shop_product_id',
        'product_name_snapshot',
        'sku_snapshot',
        'variant_label_snapshot',
        'thumbnail_snapshot',
        'unit_price_vnd',
        'quantity',
        'line_total_vnd',
    ];

    protected function casts(): array
    {
        return [
            'unit_price_vnd' => 'integer',
            'quantity' => 'integer',
            'line_total_vnd' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PartnerShopOrder::class, 'partner_shop_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PartnerShopProduct::class, 'partner_shop_product_id');
    }
}

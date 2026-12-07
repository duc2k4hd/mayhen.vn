<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShopOutboundClick extends Model
{
    protected $table = 'shop_outbound_clicks';

    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'placement',
        'device_type',
        'referer_path',
        'ip_hash',
        'clicked_at',
    ];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'clicked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ShopProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(ShopProduct::class, 'product_id');
    }
}

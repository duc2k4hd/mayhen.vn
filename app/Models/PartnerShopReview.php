<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerShopReview extends Model
{
    protected $table = 'partner_shop_reviews';

    protected $fillable = [
        'partner_shop_id',
        'product_id',
        'order_id',
        'buyer_user_id',
        'buyer_name',
        'rating',
        'comment',
        'seller_reply',
        'replied_at',
        'replied_by',
        'is_reported',
        'report_reason',
        'reported_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'replied_at' => 'datetime',
            'is_reported' => 'boolean',
            'reported_at' => 'datetime',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(PartnerShopOrder::class, 'order_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }
}

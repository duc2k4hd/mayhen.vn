<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerShopPeriod extends Model
{
    public const SOURCE_TRIAL = 'trial';

    public const SOURCE_PAYMENT = 'payment';

    public const SOURCE_MANUAL_ADMIN = 'manual_admin';

    protected $table = 'partner_shop_periods';

    protected $fillable = [
        'partner_shop_id',
        'source',
        'starts_at',
        'ends_at',
        'payment_id',
        'meta_json',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'meta_json' => 'array',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id')->withTrashed();
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(PartnerShopPayment::class, 'payment_id');
    }
}

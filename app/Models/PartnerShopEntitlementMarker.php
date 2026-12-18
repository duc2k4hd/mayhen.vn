<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerShopEntitlementMarker extends Model
{
    protected $table = 'partner_shop_entitlement_markers';

    protected $fillable = [
        'user_id',
        'first_shop_id',
        'first_registered_at',
        'trial_granted_at',
        'trial_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'first_registered_at' => 'datetime',
            'trial_granted_at' => 'datetime',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function firstShop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'first_shop_id');
    }
}

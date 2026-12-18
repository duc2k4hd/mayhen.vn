<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerShopCustomerNote extends Model
{
    protected $table = 'partner_shop_customer_notes';

    protected $fillable = [
        'partner_shop_id',
        'customer_key',
        'customer_user_id',
        'customer_name',
        'customer_phone',
        'note',
        'updated_by',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id')->withTrashed();
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

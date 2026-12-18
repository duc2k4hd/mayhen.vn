<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerShopNotification extends Model
{
    public $timestamps = false;

    protected $table = 'partner_shop_notifications';

    protected $fillable = [
        'partner_shop_id',
        'type',
        'title',
        'body',
        'action_url',
        'dedupe_key',
        'read_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id')->withTrashed();
    }
}

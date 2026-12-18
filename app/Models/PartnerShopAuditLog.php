<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerShopAuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'partner_shop_audit_logs';

    protected $fillable = [
        'partner_shop_id',
        'actor_user_id',
        'actor_role',
        'action',
        'resource_type',
        'resource_id',
        'reason',
        'before_json',
        'after_json',
        'result',
        'ip_address',
        'user_agent',
        'request_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'before_json' => 'array',
            'after_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id')->withTrashed();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}

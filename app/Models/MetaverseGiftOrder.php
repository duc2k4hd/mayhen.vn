<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaverseGiftOrder extends Model
{
    public const PAY_PENDING = 'pending';

    public const PAY_PAID = 'paid';

    public const PAY_EXPIRED = 'expired';

    public const PAY_REFUNDED = 'refunded';

    protected $fillable = [
        'metaverse_event_id',
        'participant_id',
        'order_code',
        'idempotency_key',
        'gift_type',
        'sender_name',
        'wish_message',
        'amount_vnd',
        'payment_status',
        'provider_transaction_id',
        'paid_at',
        'triggered_at',
        'expires_at',
        'meta_json',
    ];

    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
            'paid_at' => 'datetime',
            'triggered_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(MetaverseEvent::class, 'metaverse_event_id');
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(MetaverseParticipant::class, 'participant_id');
    }
}

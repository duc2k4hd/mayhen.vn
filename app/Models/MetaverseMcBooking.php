<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaverseMcBooking extends Model
{
    public const PAY_PENDING = 'pending';

    public const PAY_PAID = 'paid';

    public const PAY_EXPIRED = 'expired';

    public const PAY_REFUND_ELIGIBLE = 'refund_eligible';

    public const PAY_REFUNDED = 'refunded';

    public const QUEUE_WAITING_PAYMENT = 'waiting_payment';

    public const QUEUE_QUEUED = 'queued';

    public const QUEUE_CALLING = 'calling';

    public const QUEUE_LIVE = 'live';

    public const QUEUE_PAUSED_DISCONNECT = 'paused_disconnect';

    public const QUEUE_COMPLETED = 'completed';

    public const QUEUE_NO_SHOW = 'no_show';

    public const QUEUE_TERMINATED_BY_HOST = 'terminated_by_host';

    public const QUEUE_CANCELLED = 'cancelled';

    protected $fillable = [
        'metaverse_event_id',
        'participant_id',
        'order_code',
        'idempotency_key',
        'display_name',
        'duration_seconds',
        'remaining_seconds',
        'amount_vnd',
        'payment_status',
        'queue_status',
        'provider_transaction_id',
        'no_show_requeued_count',
        'paid_at',
        'called_at',
        'started_at',
        'disconnected_at',
        'ended_at',
        'expires_at',
        'meta_json',
    ];

    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
            'paid_at' => 'datetime',
            'called_at' => 'datetime',
            'started_at' => 'datetime',
            'disconnected_at' => 'datetime',
            'ended_at' => 'datetime',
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

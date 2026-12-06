<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityPartnerSubscription extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    public const PAY_UNPAID = 'unpaid';

    public const PAY_PAID = 'paid';

    public const PAY_REFUNDED = 'refunded';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'user_id',
        'partner_id',
        'plan_code',
        'amount_vnd',
        'duration_days',
        'status',
        'payment_status',
        'order_code',
        'checkout_token',
        'payment_expires_at',
        'starts_at',
        'expires_at',
        'paid_at',
        'provider_transaction_id',
        'last_sepay_check_at',
        'last_sepay_check_message',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'checkout_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_vnd' => 'integer',
            'duration_days' => 'integer',
            'payment_expires_at' => 'datetime',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'last_sepay_check_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where('payment_status', self::PAY_PAID)
            ->where('expires_at', '>', now());
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAY_PAID;
    }

    public function isCurrentlyActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && $this->isPaid()
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    public function hasValidCheckoutToken(?string $token): bool
    {
        if (! is_string($token) || $token === '' || ! is_string($this->checkout_token) || $this->checkout_token === '') {
            return false;
        }

        return hash_equals($this->checkout_token, trim($token));
    }
}

<?php

namespace App\Models;

use App\Services\Payments\TinoPayGatewayService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    /** Đơn nâng cấp đã nhận tiền nhưng không được cấp quyền, chờ admin xử lý. */
    public const RECONCILIATION_UPGRADE_HOLD = 'upgrade_hold';

    protected $fillable = [
        'order_code',
        'checkout_token',
        'provider_transaction_id',
        'user_id',
        'plan_id',
        'invitation_id',
        'coupon_id',
        'coupon_code',
        'amount',
        'discount_amount',
        'status',
        'reconciliation_status',
        'payment_method',
        'period_months',
        'paid_at',
        'checkout_expires_at',
        'last_sepay_check_at',
        'last_sepay_check_message',
        'starts_at',
        'expires_at',
        'is_renewal',
        'refunded_at',
        'refund_amount',
        'upgrade_from_order_id',
        'referral_partner_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'discount_amount' => 'integer',
            'refund_amount' => 'integer',
            'period_months' => 'integer',
            'is_renewal' => 'boolean',
            'paid_at' => 'datetime',
            'checkout_expires_at' => 'datetime',
            'last_sepay_check_at' => 'datetime',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->order_code)) {
                $order->order_code = TinoPayGatewayService::generatePlanOrderCode();
            }
            if (empty($order->checkout_token)) {
                $order->checkout_token = bin2hex(random_bytes(32));
            }
        });

        // Chặn ở model để mọi đường hoàn tiền đều phải tuân: hoàn đơn nâng cấp trước, rồi mới tới đơn Plus.
        static::updating(function (Order $order) {
            if ($order->isDirty('status') && $order->status === 'refunded') {
                $order->assertNotBackingAnUpgrade();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Trả lại 1 lượt sử dụng mã giảm giá khi đơn pending bị hủy hoặc quá hạn chưa thanh toán.
     */
    public function releaseCouponUsageIfNeeded(): void
    {
        if (! $this->coupon_id) {
            return;
        }

        $coupon = Coupon::whereKey($this->coupon_id)->lockForUpdate()->first();
        if ($coupon && $coupon->used_count > 0) {
            $coupon->decrement('used_count');
        }
    }

    public function reconciliations(): HasMany
    {
        return $this->hasMany(OrderReconciliation::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isRefunded(): bool
    {
        return $this->status === 'refunded';
    }

    /**
     * Đơn nâng cấp bị giữ có starts_at = expires_at. Dựa vào thời hạn chứ không dựa vào reconciliation_status,
     * vì cột đó bị các bước đối soát khác ghi đè.
     */
    public function isUpgradeHeld(): bool
    {
        return $this->upgrade_from_order_id !== null && $this->isPaid()
            && $this->starts_at !== null && $this->expires_at !== null && $this->expires_at->lessThanOrEqualTo($this->starts_at);
    }

    public function scopeUpgradeHeld(Builder $query): Builder
    {
        return $query->whereNotNull('upgrade_from_order_id')->where('status', 'paid')->whereColumn('expires_at', '<=', 'starts_at');
    }

    /** Đơn nâng cấp đã thực sự cấp quyền Pro. */
    public function scopeGrantedUpgrade(Builder $query): Builder
    {
        return $query->whereNotNull('upgrade_from_order_id')->where('status', 'paid')->whereColumn('expires_at', '>', 'starts_at');
    }

    public function assertNotBackingAnUpgrade(): void
    {
        $upgrade = static::where('upgrade_from_order_id', $this->id)
            ->grantedUpgrade()
            ->value('order_code');

        if ($upgrade) {
            throw new \InvalidArgumentException("Đơn này đã được trừ vào đơn nâng cấp #{$upgrade}. Vui lòng hoàn tiền đơn nâng cấp trước.");
        }
    }

    public function isRefundPending(): bool
    {
        return $this->reconciliation_status === 'refund_pending';
    }

    public function isReconciliationPending(): bool
    {
        return $this->reconciliation_status === 'pending_approval';
    }

    public function isCancelled(): bool
    {
        return in_array($this->status, ['cancelled', 'failed'], true);
    }

    public function canBeVerifiedWithSepay(): bool
    {
        return in_array($this->status, ['pending', 'failed', 'cancelled'], true);
    }

    public function hasValidCheckoutToken(?string $token): bool
    {
        if (! is_string($token) || $token === '' || ! is_string($this->checkout_token) || $this->checkout_token === '') {
            return false;
        }

        return hash_equals($this->checkout_token, trim($token));
    }
}

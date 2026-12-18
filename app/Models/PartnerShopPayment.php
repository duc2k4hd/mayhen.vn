<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PartnerShopPayment extends Model
{
    public const TYPE_SUBSCRIPTION = 'subscription';

    public const TYPE_THEME_SWITCH = 'theme_switch';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_AMOUNT_MISMATCH = 'amount_mismatch';

    protected $table = 'partner_shop_payments';

    protected $fillable = [
        'request_code',
        'partner_shop_id',
        'user_id',
        'payment_type',
        'target_theme_key',
        'amount_vnd',
        'received_amount_vnd',
        'currency',
        'payment_method',
        'gateway_name',
        'provider_transaction_id',
        'status',
        'early_renewal_confirmed',
        'previous_ends_at',
        'expected_starts_at',
        'expected_ends_at',
        'paid_at',
        'confirmed_at',
        'confirmed_by',
        'admin_note',
        'raw_payload',
    ];

    protected function casts(): array
    {
        return [
            'amount_vnd' => 'integer',
            'received_amount_vnd' => 'integer',
            'early_renewal_confirmed' => 'boolean',
            'previous_ends_at' => 'datetime',
            'expected_starts_at' => 'datetime',
            'expected_ends_at' => 'datetime',
            'paid_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'raw_payload' => 'array',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function period(): HasOne
    {
        return $this->hasOne(PartnerShopPeriod::class, 'payment_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PAID => 'Thành công',
            self::STATUS_FAILED => 'Thất bại',
            self::STATUS_CANCELLED => 'Đã hủy',
            self::STATUS_AMOUNT_MISMATCH => 'Sai số tiền (cần đối soát)',
            default => 'Đang chờ thanh toán',
        };
    }
}

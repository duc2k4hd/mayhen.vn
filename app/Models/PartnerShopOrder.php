<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerShopOrder extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_SHIPPING = 'shipping';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_REFUNDED = 'refunded';

    protected $table = 'partner_shop_orders';

    protected $fillable = [
        'order_code',
        'partner_shop_id',
        'buyer_user_id',
        'shop_name_snapshot',
        'buyer_name',
        'buyer_phone',
        'buyer_email',
        'shipping_address',
        'buyer_note',
        'subtotal_vnd',
        'discount_vnd',
        'coupon_code',
        'shipping_fee_vnd',
        'total_vnd',
        'status',
        'payment_method',
        'payment_status',
        'seller_note',
        'shipping_carrier',
        'tracking_code',
        'internal_note',
        'status_history_json',
        'cancel_reason',
        'return_status',
        'return_reason',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_vnd' => 'integer',
            'discount_vnd' => 'integer',
            'shipping_fee_vnd' => 'integer',
            'total_vnd' => 'integer',
            'status_history_json' => 'array',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id')->withTrashed();
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PartnerShopOrderItem::class, 'partner_shop_order_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Chờ xác nhận',
            self::STATUS_CONFIRMED => 'Đã xác nhận',
            self::STATUS_SHIPPING => 'Đang giao hàng',
            self::STATUS_COMPLETED => 'Hoàn thành',
            self::STATUS_CANCELLED => 'Đã hủy',
            self::STATUS_REFUNDED => 'Đã hoàn tiền',
            default => $this->status,
        };
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerCommission extends Model
{
    use HasFactory;

    protected $fillable = [
        'partner_id',
        'order_id',
        'wedding_id',
        'amount',
        'type',
        'status',
        'description',
        'payout_reference_code',
        'reconciled_at',
        'reconciled_by',
        'reconciliation_note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'reconciled_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function reconciledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }

    /**
     * Số tiền thực cần chuyển khi quyết toán, sau khi cấn trừ khoản ví đang âm.
     *
     * @return array{offset: float, payable: float}
     */
    public function netPayable(?Partner $partner = null): array
    {
        $partner ??= $this->partner;
        $debt = $this->type === 'payout' ? 0.0 : max(0.0, -(float) $partner?->wallet_balance);
        $offset = min($debt, (float) $this->amount);

        return ['offset' => $offset, 'payable' => (float) $this->amount - $offset];
    }

    public function getFormattedAmountAttribute(): string
    {
        $sign = $this->type === 'payout' ? '-' : '+';

        return $sign.number_format((float) $this->amount, 0, ',', '.').' ₫';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'Đã Duyệt',
            'paid' => 'Đã Chi Trả',
            'cancelled' => 'Đã Hủy (Hoàn Tiền)',
            default => 'Chờ Xử Lý',
        };
    }
}

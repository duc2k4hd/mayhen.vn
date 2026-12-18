<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class PartnerShopPromotion extends Model
{
    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    protected $table = 'partner_shop_promotions';

    protected $fillable = [
        'partner_shop_id',
        'name',
        'code',
        'type',
        'discount_value',
        'max_discount_vnd',
        'min_order_vnd',
        'budget_vnd',
        'used_budget_vnd',
        'usage_limit',
        'used_count',
        'scope',
        'scope_ids_json',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'max_discount_vnd' => 'integer',
            'min_order_vnd' => 'integer',
            'budget_vnd' => 'integer',
            'used_budget_vnd' => 'integer',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'scope_ids_json' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(PartnerShop::class, 'partner_shop_id')->withTrashed();
    }

    public function isApplicableNow(?Carbon $at = null): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $now = $at ?? now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && $now->gte($this->ends_at)) {
            return false;
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }
        if ($this->budget_vnd !== null && $this->used_budget_vnd >= $this->budget_vnd) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(int $eligibleSubtotalVnd): int
    {
        if ($eligibleSubtotalVnd < $this->min_order_vnd || $eligibleSubtotalVnd <= 0) {
            return 0;
        }

        $raw = $this->type === self::TYPE_PERCENT
            ? (int) floor($eligibleSubtotalVnd * min(100, $this->discount_value) / 100)
            : $this->discount_value;

        if ($this->max_discount_vnd !== null && $this->max_discount_vnd > 0) {
            $raw = min($raw, $this->max_discount_vnd);
        }

        if ($this->budget_vnd !== null) {
            $remainingBudget = max(0, $this->budget_vnd - $this->used_budget_vnd);
            $raw = min($raw, $remainingBudget);
        }

        return max(0, min($raw, $eligibleSubtotalVnd));
    }
}

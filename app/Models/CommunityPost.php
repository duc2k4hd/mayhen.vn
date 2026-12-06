<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommunityPost extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING_PAYMENT = 'pending_payment';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_EXPIRED = 'expired';

    public const PAY_UNPAID = 'unpaid';

    public const PAY_PAID = 'paid';

    public const PAY_REFUNDED = 'refunded';

    public const TIER_PARTNER_MONTHLY = 'partner_monthly';

    public const TIER_PLAN_PRO = 'plan_pro';

    public const TIER_PLAN_PLUS = 'plan_plus';

    public const TIER_SINGLE_10K = 'single_10k';

    public const TIER_SINGLE_20K = 'single_20k';

    public const TIER_ADMIN = 'admin';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'uuid',
        'slug',
        'user_id',
        'partner_id',
        'category',
        'post_type',
        'title',
        'content',
        'province_code',
        'province_name',
        'district_name',
        'address_detail',
        'latitude',
        'longitude',
        'budget_min',
        'budget_max',
        'budget_unit',
        'event_date',
        'contact_phone',
        'contact_zalo',
        'contact_visible',
        'external_url',
        'external_url_domain',
        'media_json',
        'tags_json',
        'status',
        'is_featured',
        'is_urgent',
        'featured_until',
        'published_at',
        'expires_at',
        'fee_amount',
        'billing_tier',
        'allows_external_link',
        'payment_status',
        'payment_order_code',
        'payment_checkout_token',
        'payment_expires_at',
        'paid_at',
        'provider_transaction_id',
        'last_sepay_check_at',
        'last_sepay_check_message',
        'impressions_count',
        'unique_views_count',
        'reactions_count',
        'comments_count',
        'shares_count',
        'saves_count',
        'quality_score',
        'risk_score',
        'ai_signals_json',
        'moderation_note',
        'moderated_by',
        'moderated_at',
    ];

    /**
     * Tuyệt đối ẩn toàn bộ thông tin nội bộ (phân tích tự động, rủi ro, token thanh toán) khỏi JSON công khai.
     *
     * @var list<string>
     */
    protected $hidden = [
        'ai_signals_json',
        'risk_score',
        'payment_checkout_token',
        'moderation_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'budget_min' => 'integer',
            'budget_max' => 'integer',
            'event_date' => 'date',
            'contact_visible' => 'boolean',
            'allows_external_link' => 'boolean',
            'media_json' => 'array',
            'tags_json' => 'array',
            'is_featured' => 'boolean',
            'is_urgent' => 'boolean',
            'featured_until' => 'datetime',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'fee_amount' => 'integer',
            'payment_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'last_sepay_check_at' => 'datetime',
            'impressions_count' => 'integer',
            'unique_views_count' => 'integer',
            'reactions_count' => 'integer',
            'comments_count' => 'integer',
            'shares_count' => 'integer',
            'saves_count' => 'integer',
            'quality_score' => 'float',
            'risk_score' => 'float',
            'ai_signals_json' => 'array',
            'moderated_at' => 'datetime',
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

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(CommunityPostReaction::class, 'post_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CommunityPostComment::class, 'post_id');
    }

    public function saves(): HasMany
    {
        return $this->hasMany(CommunityPostSave::class, 'post_id');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(CommunityPostShare::class, 'post_id');
    }

    public function impressions(): HasMany
    {
        return $this->hasMany(CommunityPostImpression::class, 'post_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CommunityPostReport::class, 'post_id');
    }

    /**
     * Chỉ lấy các bài đã thanh toán hợp lệ, đang hiển thị và còn hạn.
     */
    public function scopeVisiblePublicly(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->where('payment_status', self::PAY_PAID)
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function isPaid(): bool
    {
        return $this->payment_status === self::PAY_PAID;
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && $this->isPaid()
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isActiveFeatured(): bool
    {
        if ($this->is_featured) {
            return true;
        }

        return $this->featured_until !== null && $this->featured_until->isFuture();
    }

    public function hasValidCheckoutToken(?string $token): bool
    {
        if (! is_string($token) || $token === '' || ! is_string($this->payment_checkout_token) || $this->payment_checkout_token === '') {
            return false;
        }

        return hash_equals($this->payment_checkout_token, trim($token));
    }

    public function getCategoryLabelAttribute(): string
    {
        $categories = config('community.categories', []);

        return (string) ($categories[$this->category]['label'] ?? 'Dịch Vụ Cưới');
    }

    public function getCategoryShortLabelAttribute(): string
    {
        $categories = config('community.categories', []);

        return (string) ($categories[$this->category]['short'] ?? 'Dịch vụ');
    }

    public function getPostTypeLabelAttribute(): string
    {
        $types = config('community.post_types', []);

        return (string) ($types[$this->post_type] ?? 'Tin hợp tác');
    }

    public function getFormattedBudgetAttribute(): ?string
    {
        if ($this->budget_min === null && $this->budget_max === null) {
            return null;
        }

        $unit = $this->budget_unit ? '/'.$this->budget_unit : '';
        if ($this->budget_min !== null && $this->budget_max !== null && $this->budget_max > $this->budget_min) {
            return number_format($this->budget_min, 0, ',', '.').' – '.number_format($this->budget_max, 0, ',', '.').'đ'.$unit;
        }

        $val = $this->budget_min ?? $this->budget_max;

        return number_format((int) $val, 0, ',', '.').'đ'.$unit;
    }
}

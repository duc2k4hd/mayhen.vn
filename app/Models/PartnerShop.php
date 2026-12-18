<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class PartnerShop extends Model
{
    use SoftDeletes;

    public const MONTHLY_FEE_VND = 299000;

    public const THEME_SWITCH_FEE_VND = 50000;

    public const FREE_THEME_SWITCHES = 1;

    public const TRIAL_HOURS = 168;

    public const TIMEZONE = 'Asia/Ho_Chi_Minh';

    /**
     * Danh sách slug dành riêng không cho phép đăng ký làm đường dẫn gian hàng.
     *
     * @var list<string>
     */
    public const RESERVED_SLUGS = [
        'admin', 'api', 'app', 'auth', 'billing', 'cart', 'categories', 'category',
        'checkout', 'contact', 'create', 'dashboard', 'docs', 'doi-tac', 'edit',
        'gio-hang', 'help', 'home', 'index', 'login', 'logout', 'mayhen', 'may-hen',
        'new', 'order', 'orders', 'partner', 'partners', 'payment', 'payments',
        'preview', 'pricing', 'product', 'products', 'register', 'search', 'seller',
        'settings', 'shop', 'shops', 'staff', 'support', 'system', 'tai-khoan',
        'thanh-toan', 'tim-kiem', 'user', 'users', 'www',
    ];

    protected $table = 'partner_shops';

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'logo_url',
        'cover_url',
        'theme_key',
        'theme_switch_count',
        'public_phone',
        'public_email',
        'public_address',
        'shipping_contact_name',
        'shipping_phone',
        'shipping_address',
        'working_hours',
        'sales_policy',
        'warranty_policy',
        'return_policy',
        'social_links_json',
        'is_visible',
        'is_locked',
        'moderation_status',
        'moderation_note',
        'view_count',
        'locked_reason',
        'locked_at',
        'locked_by',
        'first_registered_at',
        'trial_granted_at',
        'trial_ends_at',
        'current_period_starts_at',
        'current_period_ends_at',
        'active_owner_guard',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'is_locked' => 'boolean',
            'social_links_json' => 'array',
            'view_count' => 'integer',
            'theme_switch_count' => 'integer',
            'locked_at' => 'datetime',
            'first_registered_at' => 'datetime',
            'trial_granted_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'current_period_starts_at' => 'datetime',
            'current_period_ends_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function lockedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function periods(): HasMany
    {
        return $this->hasMany(PartnerShopPeriod::class, 'partner_shop_id')->orderByDesc('ends_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PartnerShopPayment::class, 'partner_shop_id')->latest('id');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(PartnerShopCategory::class, 'partner_shop_id')->orderBy('sort_order')->orderBy('id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(PartnerShopProduct::class, 'partner_shop_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(PartnerShopOrder::class, 'partner_shop_id')->latest('id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(PartnerShopAuditLog::class, 'partner_shop_id')->latest('id');
    }

    public function staffMembers(): HasMany
    {
        return $this->hasMany(PartnerShopStaff::class, 'partner_shop_id')->latest('id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(PartnerShopPromotion::class, 'partner_shop_id')->latest('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(PartnerShopReview::class, 'partner_shop_id')->latest('id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(PartnerShopNotification::class, 'partner_shop_id')->latest('id');
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(PartnerShopSupportTicket::class, 'partner_shop_id')->latest('id');
    }

    public function inventoryLogs(): HasMany
    {
        return $this->hasMany(PartnerShopInventoryLog::class, 'partner_shop_id')->latest('id');
    }

    /**
     * Scope công khai duy nhất dùng chung cho mọi truy vấn gian hàng, tìm kiếm và API:
     * - Không bị khóa, được phép hiển thị, chưa bị xóa
     * - Có kỳ trả phí hợp lệ [starts_at <= now < ends_at]
     *   HOẶC chưa từng có kỳ trả phí và đang trong 7 ngày đầu [trial_granted_at <= now < trial_ends_at]
     */
    public function scopePubliclyVisible(Builder $query, ?Carbon $now = null): Builder
    {
        $appTz = (string) config('app.timezone', self::TIMEZONE);
        $at = ($now ? $now->copy() : Carbon::now())->setTimezone($appTz);

        return $query
            ->where('partner_shops.is_visible', true)
            ->where('partner_shops.is_locked', false)
            ->whereNull('partner_shops.deleted_at')
            ->where(function (Builder $q) use ($at): void {
                $q->where(function (Builder $paid) use ($at): void {
                    $paid->whereNotNull('partner_shops.current_period_starts_at')
                        ->whereNotNull('partner_shops.current_period_ends_at')
                        ->where('partner_shops.current_period_starts_at', '<=', $at)
                        ->where('partner_shops.current_period_ends_at', '>', $at);
                })->orWhere(function (Builder $trial) use ($at): void {
                    $trial->whereNull('partner_shops.current_period_starts_at')
                        ->whereNull('partner_shops.current_period_ends_at')
                        ->whereNotNull('partner_shops.trial_granted_at')
                        ->whereNotNull('partner_shops.trial_ends_at')
                        ->where('partner_shops.trial_granted_at', '<=', $at)
                        ->where('partner_shops.trial_ends_at', '>', $at);
                });
            });
    }
}

<?php

namespace App\Models;

use App\Services\AdminRbacService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'google_id',
        'phone',
        'avatar',
        'community_province_code',
        'community_latitude',
        'community_longitude',
        'community_radius_km',
        'community_location_source',
        'community_location_device_hash',
        'community_location_updated_at',
        'email_verified_at',
        'password',
        'role',
        'current_plan_slug',
        'plan_started_at',
        'plan_expires_at',
        'active_plan_order_id',
        'is_locked',
        'lock_reason',
        'locked_at',
        'last_password_reset_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (empty($user->current_plan_slug)) {
                $user->current_plan_slug = ($user->email === 'guest@mayhen.vn') ? 'free' : 'premium';
            }
        });
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'community_location_device_hash',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'datetime',
            'plan_started_at' => 'datetime',
            'plan_expires_at' => 'datetime',
            'active_plan_order_id' => 'integer',
            'is_locked' => 'boolean',
            'locked_at' => 'datetime',
            'last_password_reset_at' => 'datetime',
            'community_latitude' => 'float',
            'community_longitude' => 'float',
            'community_radius_km' => 'integer',
            'community_location_updated_at' => 'datetime',
        ];
    }

    /**
     * Đường dẫn ảnh đại diện hiển thị an toàn (ưu tiên ảnh cục bộ đã lưu từ Google hoặc tải lên).
     */
    public function getAvatarUrlAttribute(): ?string
    {
        $raw = is_string($this->avatar) ? trim($this->avatar) : '';
        if ($raw === '') {
            return null;
        }

        if (str_starts_with($raw, 'https://') || str_starts_with($raw, 'http://')) {
            return $raw;
        }

        return asset(ltrim($raw, '/'));
    }

    public function isLocked(): bool
    {
        return (bool) $this->is_locked;
    }

    public function weddings(): HasMany
    {
        return $this->hasMany(Wedding::class);
    }

    public function invitations(): HasManyThrough
    {
        return $this->hasManyThrough(Invitation::class, Wedding::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function partner(): HasOne
    {
        return $this->hasOne(Partner::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'manager'], true);
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isPartner(): bool
    {
        return $this->role === 'partner' || ($this->relationLoaded('partner') ? (bool) $this->partner : $this->partner()->exists());
    }

    public function isCustomer(): bool
    {
        return in_array($this->role, ['customer', 'user', null], true);
    }

    /**
     * Các vai trò được phép vào Cổng Nhân Viên (/staff).
     *
     * @var list<string>
     */
    public const STAFF_PORTAL_ROLES = [
        'admin',
        'manager',
        'designer',
        'content',
        'finance',
        'support',
        'staff',
    ];

    /**
     * Các vai trò được phép truy cập phòng quản trị cấp cao (/admin).
     *
     * @var list<string>
     */
    public const ADMIN_PANEL_ROLES = [
        'admin',
        'manager',
    ];

    public function canAccessAdminPanel(): bool
    {
        return in_array($this->role, self::ADMIN_PANEL_ROLES, true);
    }

    public function canAccessStaffPortal(): bool
    {
        return in_array($this->role, self::STAFF_PORTAL_ROLES, true);
    }

    public function hasStaffPermission(string $permission): bool
    {
        return app(AdminRbacService::class)->hasPermission($this, $permission);
    }

    /**
     * @param  list<string>  $permissions
     */
    public function hasAnyStaffPermission(array $permissions): bool
    {
        return app(AdminRbacService::class)->hasAnyPermission($this, $permissions);
    }

    /**
     * Xác định tài khoản quản trị/nhân viên được miễn trừ các hạn chế quên mật khẩu (cooldown 7 ngày & link in-flight).
     */
    public function isExemptFromPasswordResetRestrictions(): bool
    {
        return $this->isAdmin() || $this->isStaff() || $this->canAccessAdminPanel() || $this->canAccessStaffPortal();
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'admin' => 'Quản Trị Viên',
            'manager' => 'Quản Lý Vận Hành',
            'designer' => 'Chuyên Viên Mẫu Thiệp',
            'content' => 'Biên Tập Nội Dung & Shop',
            'finance' => 'Kế Toán & Tài Chính',
            'support' => 'Chăm Sóc Khách Hàng',
            'staff' => 'Nhân Viên Sự Kiện',
            'partner' => 'Cộng Tác Viên',
            default => 'Người Dùng',
        };
    }
}

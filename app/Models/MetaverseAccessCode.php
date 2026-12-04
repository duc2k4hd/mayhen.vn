<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaverseAccessCode extends Model
{
    public const TYPE_VIP = 'vip';

    public const TYPE_STANDARD = 'standard';

    public const TYPE_BRIDE_FAMILY = 'bride_family';

    public const TYPE_GROOM_FAMILY = 'groom_family';

    public const TYPE_STAFF = 'staff';

    public const TYPE_MC = 'mc';

    public const TYPE_ADMIN = 'admin';

    public const TYPE_PUBLIC = 'public';

    public const TYPE_PERSONAL_GUEST = 'personal_guest';

    /** @var array<int, string> */
    public const TYPES = [
        self::TYPE_VIP,
        self::TYPE_STANDARD,
        self::TYPE_BRIDE_FAMILY,
        self::TYPE_GROOM_FAMILY,
        self::TYPE_STAFF,
        self::TYPE_MC,
        self::TYPE_ADMIN,
        self::TYPE_PUBLIC,
        self::TYPE_PERSONAL_GUEST,
    ];

    protected $fillable = [
        'metaverse_event_id',
        'code_type',
        'code_hash',
        'code_preview',
        'guest_id',
        'label',
        'role_granted',
        'grants_vip',
        'max_uses',
        'used_count',
        'expires_at',
        'revoked_at',
        'created_by',
    ];

    protected $casts = [
        'grants_vip' => 'boolean',
        'max_uses' => 'integer',
        'used_count' => 'integer',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(MetaverseEvent::class, 'metaverse_event_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isUsable(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }
        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }
        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return false;
        }

        return true;
    }

    public static function defaultRoleForType(string $type): string
    {
        return match ($type) {
            self::TYPE_VIP => 'vip',
            self::TYPE_BRIDE_FAMILY => 'family_bride',
            self::TYPE_GROOM_FAMILY => 'family_groom',
            self::TYPE_STAFF => 'staff',
            self::TYPE_MC => 'mc',
            self::TYPE_ADMIN => 'cohost',
            default => 'guest',
        };
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            self::TYPE_VIP => 'Khách VIP',
            self::TYPE_STANDARD => 'Khách Thông Thường',
            self::TYPE_BRIDE_FAMILY => 'Gia Đình Cô Dâu',
            self::TYPE_GROOM_FAMILY => 'Gia Đình Chú Rể',
            self::TYPE_STAFF => 'Nhân Viên / Điều Phối',
            self::TYPE_MC => 'MC Chương Trình',
            self::TYPE_ADMIN => 'Quản Trị / Đồng Chủ Tiệc',
            self::TYPE_PUBLIC => 'Khách Công Khai',
            self::TYPE_PERSONAL_GUEST => 'Mã Riêng Từng Khách',
            default => $type,
        };
    }
}

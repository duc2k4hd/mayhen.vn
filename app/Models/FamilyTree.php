<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FamilyTree extends Model
{
    use SoftDeletes;

    public const ACCESS_OWNER = 'owner';

    public const ACCESS_EDIT = 'edit';

    public const ACCESS_VIEW = 'view';

    public const ACCESS_NONE = 'none';

    protected $fillable = [
        'user_id',
        'slug',
        'title',
        'family_surname',
        'ancestral_hall',
        'template_style',
        'layout_mode',
        'intro_chronicle',
        'clan_rules',
        'members_json',
        'settings_json',
        'visibility',
        'access_password',
        'plan_slug',
        'expires_at',
        'view_count',
        'is_published',
    ];

    protected $hidden = [
        'access_password',
    ];

    protected function casts(): array
    {
        return [
            'members_json' => 'array',
            'settings_json' => 'array',
            'expires_at' => 'datetime',
            'view_count' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function collaborators(): HasMany
    {
        return $this->hasMany(FamilyTreeCollaborator::class)->orderByDesc('id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Xác định quyền thực tế của tài khoản trên gia phả:
     * 'owner' (chủ sở hữu/admin), 'edit' (con cháu quyền sửa), 'view' (con cháu quyền xem), 'none' (khách ngoài).
     */
    public function resolveUserAccessRole(?User $user): string
    {
        if (! $user) {
            return self::ACCESS_NONE;
        }

        if ($this->user_id === $user->id || $user->isAdmin()) {
            return self::ACCESS_OWNER;
        }

        $email = mb_strtolower(trim((string) $user->email));
        $match = $this->collaborators()
            ->where(function ($q) use ($user, $email): void {
                $q->where('user_id', $user->id);
                if ($email !== '') {
                    $q->orWhere('invited_email', $email);
                }
            })
            ->first();

        if (! $match) {
            return self::ACCESS_NONE;
        }

        // Tự động gắn user_id nếu trước đó chủ cây mời sẵn theo email trước khi con cháu đăng ký tài khoản
        if ($match->user_id === null) {
            $match->forceFill(['user_id' => $user->id])->saveQuietly();
        }

        return $match->permission === FamilyTreeCollaborator::PERMISSION_EDIT
            ? self::ACCESS_EDIT
            : self::ACCESS_VIEW;
    }

    public function canUserEdit(?User $user): bool
    {
        return in_array($this->resolveUserAccessRole($user), [self::ACCESS_OWNER, self::ACCESS_EDIT], true);
    }

    public function canUserViewPrivileged(?User $user): bool
    {
        return in_array($this->resolveUserAccessRole($user), [self::ACCESS_OWNER, self::ACCESS_EDIT, self::ACCESS_VIEW], true);
    }

    public function canUserManageCollaborators(?User $user): bool
    {
        return $this->resolveUserAccessRole($user) === self::ACCESS_OWNER;
    }
}

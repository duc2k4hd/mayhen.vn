<?php

namespace App\Models;

use App\Services\Metaverse\MetaverseHydrationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;

class Invitation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'wedding_id',
        'owner_user_id',
        'guest_device_id',
        'plan_slug',
        'plan_cycle_order_id',
        'template_id',
        'slug',
        'title',
        'version_type',
        'template_version',
        'schema_version',
        'revision_id',
        'custom_config',
        'draft_config',
        'last_autosaved_at',
        'is_published',
        'published_at',
        'expires_at',
        'deleted_by_user_at',
        'purge_queued_at',
        'purged_at',
        'admin_archive_snapshot',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'owner_user_id' => 'integer',
            'plan_cycle_order_id' => 'integer',
            'revision_id' => 'integer',
            'custom_config' => 'array',
            'draft_config' => 'array',
            'last_autosaved_at' => 'datetime',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'deleted_by_user_at' => 'datetime',
            'purge_queued_at' => 'datetime',
            'purged_at' => 'datetime',
            'admin_archive_snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Invitation $invitation): void {
            if ($invitation->owner_user_id === null && $invitation->wedding_id !== null) {
                $invitation->owner_user_id = Wedding::whereKey($invitation->wedding_id)->value('user_id');
            }
            if (empty($invitation->plan_slug)) {
                $invitation->plan_slug = 'free';
            }
        });

        static::updated(function (Invitation $invitation): void {
            if (! $invitation->wasChanged(['title', 'custom_config', 'slug'])) {
                return;
            }

            $mvEvent = MetaverseEvent::where('invitation_id', $invitation->id)->first();
            if ($mvEvent) {
                $mvEvent->setRelation('invitation', $invitation);
                app(MetaverseHydrationService::class)->syncSnapshotFromSourceInvitationIfNeeded($mvEvent, true);
            }
        });
    }

    /**
     * Cấu hình dùng cho bản sao: quyền lợi admin cấp riêng chỉ thuộc về thiệp gốc, không nhân theo.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function configForCopy(array $config): array
    {
        return array_diff_key($config, array_flip([
            'entitlement_overrides', 'entitlement_override_meta', 'admin_notes', '_previous_published_snapshot',
        ]));
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function isPurged(): bool
    {
        return $this->purged_at !== null;
    }

    public function isDeletedByUser(): bool
    {
        return $this->deleted_by_user_at !== null;
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(InvitationTemplate::class, 'template_id');
    }

    public function views(): HasMany
    {
        return $this->hasMany(InvitationView::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function domain(): HasOne
    {
        return $this->hasOne(WeddingDomain::class);
    }

    public function slideshow(): HasOne
    {
        return $this->hasOne(WeddingSlideshow::class);
    }

    public function metaverseEvent(): HasOne
    {
        return $this->hasOne(MetaverseEvent::class, 'invitation_id');
    }

    public function timeCapsules(): HasMany
    {
        return $this->hasMany(WeddingTimeCapsule::class)->orderBy('unlock_date');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(InvitationRevision::class)->orderByDesc('version_number');
    }

    public function latestRevision(): HasOne
    {
        return $this->hasOne(InvitationRevision::class)->latestOfMany('version_number');
    }

    /**
     * Check if the current visitor or authenticated user is the owner/creator of this invitation.
     */
    public function isOwner(?User $user = null, ?Request $request = null): bool
    {
        $request = $request ?? request();
        $user = $user ?? (auth()->check() ? auth()->user() : null);

        // 1. Nếu đã đăng nhập và là chủ sở hữu gắn với wedding
        if ($user && $this->wedding && (int) $this->wedding->user_id === (int) $user->id) {
            return true;
        }

        // 2. Nếu tạo thiệp khi chưa đăng nhập (lưu trong session)
        if ($request && $request->hasSession()) {
            $ownedSlugs = (array) $request->session()->get('owned_invitation_slugs', []);
            if (in_array($this->slug, $ownedSlugs, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Kiểm tra thiệp có đang bị quản trị viên khóa hay không.
     */
    public function isLocked(): bool
    {
        $config = is_array($this->custom_config)
            ? $this->custom_config
            : (json_decode((string) $this->custom_config, true) ?? []);

        return ! empty($config['is_locked']);
    }

    /**
     * Kiểm tra thiệp đã hết hạn lưu trữ trực tuyến hay chưa.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Kiểm tra khách vãng lai có được phép tương tác với thiệp hay không (Invariants: Published, Not Locked, Not Expired).
     */
    public function isInteractable(?User $user = null, ?Request $request = null): bool
    {
        if ($this->isOwner($user, $request)) {
            return true;
        }

        if ($this->isLocked() || ! $this->is_published || $this->isExpired()) {
            return false;
        }

        return true;
    }

    /**
     * Kiểm tra xác nhận tham dự (RSVP) có đang bị đóng băng hậu sự kiện hay không.
     */
    public function isRsvpFrozen(): bool
    {
        $config = is_array($this->custom_config)
            ? $this->custom_config
            : (json_decode((string) $this->custom_config, true) ?? []);

        $postWedding = $config['post_wedding'] ?? [];

        // Đã chủ động đóng băng
        if (! empty($postWedding['freeze_rsvp'])) {
            return true;
        }

        return false;
    }

    /**
     * Kiểm tra có tự động chuyển hướng khách từ thiệp sang Bảo Tàng Kỷ Niệm Số hay không.
     */
    public function shouldRedirectToMemoryVault(): bool
    {
        $config = is_array($this->custom_config)
            ? $this->custom_config
            : (json_decode((string) $this->custom_config, true) ?? []);

        return ! empty($config['post_wedding']['redirect_to_vault']);
    }

    /**
     * Lấy cấu hình hậu sự kiện.
     */
    public function getPostWeddingConfig(): array
    {
        $config = is_array($this->custom_config)
            ? $this->custom_config
            : (json_decode((string) $this->custom_config, true) ?? []);

        return $config['post_wedding'] ?? [];
    }

    /**
     * Lấy hoặc khởi tạo mã PIN tiếp tân 6 chữ số thống nhất toàn hệ thống (dùng chung cho Check-in, Điều phối & Bộ dự phòng).
     */
    public function ensureReceptionistPin(): string
    {
        $config = is_array($this->custom_config)
            ? $this->custom_config
            : (json_decode((string) $this->custom_config, true) ?? []);

        if (! empty($config['checkin_pin'])) {
            return (string) $config['checkin_pin'];
        }

        $securePin = (string) random_int(100000, 999999);
        $config['checkin_pin'] = $securePin;
        $this->custom_config = $config;
        $this->saveQuietly();

        return $securePin;
    }

    /**
     * Cập nhật cấu hình hậu sự kiện.
     */
    public function setPostWeddingConfig(array $data): void
    {
        $config = is_array($this->custom_config)
            ? $this->custom_config
            : (json_decode((string) $this->custom_config, true) ?? []);

        $config['post_wedding'] = array_merge($config['post_wedding'] ?? [], $data);
        $this->update(['custom_config' => $config]);
    }
}

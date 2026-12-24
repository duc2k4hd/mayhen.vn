<?php

namespace App\Models;

use App\Services\Metaverse\MetaverseCacheResolver;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MetaverseEvent extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ENDING = 'ending';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_ARCHIVED = 'archived';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var array<int, string> */
    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SCHEDULED,
        self::STATUS_ACTIVE,
        self::STATUS_ENDING,
        self::STATUS_EXPIRED,
        self::STATUS_ARCHIVED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'uuid',
        'invitation_id',
        'wedding_id',
        'owner_user_id',
        'venue_id',
        'slug',
        'status',
        'timezone',
        'wedding_date',
        'opens_at',
        'ending_starts_at',
        'closes_at',
        'activated_at',
        'archived_at',
        'hydrated_snapshot_json',
        'custom_overrides_json',
        'customized_fields_json',
        'settings_json',
        'idempotency_key',
        'last_synced_from_invitation_at',
    ];

    protected $casts = [
        'wedding_date' => 'date',
        'opens_at' => 'datetime',
        'ending_starts_at' => 'datetime',
        'closes_at' => 'datetime',
        'activated_at' => 'datetime',
        'archived_at' => 'datetime',
        'hydrated_snapshot_json' => 'array',
        'custom_overrides_json' => 'array',
        'customized_fields_json' => 'array',
        'settings_json' => 'array',
        'last_synced_from_invitation_at' => 'datetime',
    ];

    /**
     * Cài đặt nằm trong settings_json, không phải cột riêng; thiếu thì coi là sự kiện riêng tư.
     */
    protected function allowPublicAccess(): Attribute
    {
        return Attribute::get(fn (): bool => (bool) ($this->settings_json['allow_public_access'] ?? false));
    }

    protected static function booted(): void
    {
        static::creating(function (self $event) {
            if (empty($event->uuid)) {
                $event->uuid = (string) Str::uuid();
            }
        });

        $invalidate = static function (self $event): void {
            $store = app(MetaverseCacheResolver::class)->store();
            $store->forget(self::slugCacheKey((string) $event->slug));
            $origSlug = (string) $event->getOriginal('slug');
            if ($origSlug !== '' && $origSlug !== (string) $event->slug) {
                $store->forget(self::slugCacheKey($origSlug));
            }
            $store->forget("mv:evt:{$event->id}:timeline_rows");
            $store->forget("mv:evt:{$event->id}:tl_db_sync");
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public static function slugCacheKey(string $slug): string
    {
        return 'mv:evt_slug:'.hash('sha256', strtolower(trim($slug)));
    }

    /**
     * Tra cứu MetaverseEvent từ bộ đệm Cache (0 truy vấn SQL trên đường nóng /sync, /livestream/*, /dj-deck/*).
     * Tự động hủy cache tức thì mỗi khi sự kiện được lưu/cập nhật/xóa.
     */
    public static function findCachedBySlug(string $slug): ?self
    {
        $clean = trim($slug);
        if ($clean === '') {
            return null;
        }

        $store = app(MetaverseCacheResolver::class)->store();
        $key = self::slugCacheKey($clean);
        $cached = $store->get($key);

        if (is_array($cached) && ! empty($cached['id'])) {
            $model = new self;
            $model->setRawAttributes($cached, true);
            $model->exists = true;

            return $model;
        }

        $found = self::where('slug', $clean)->first();
        if (! $found) {
            return null;
        }

        $store->put($key, $found->getAttributes(), 30);

        return $found;
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(MetaverseVenue::class, 'venue_id');
    }

    public function accessCodes(): HasMany
    {
        return $this->hasMany(MetaverseAccessCode::class, 'metaverse_event_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(MetaverseParticipant::class, 'metaverse_event_id');
    }

    public function tableMappings(): HasMany
    {
        return $this->hasMany(MetaverseTableMapping::class, 'metaverse_event_id')->orderBy('venue_slot_key');
    }

    public function seats(): HasMany
    {
        return $this->hasMany(MetaverseSeat::class, 'metaverse_event_id');
    }

    public function timelineItems(): HasMany
    {
        return $this->hasMany(MetaverseTimelineItem::class, 'metaverse_event_id')
            ->orderBy('starts_at')
            ->orderByDesc('priority');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(MetaverseAuditLog::class, 'metaverse_event_id')->latest('created_at');
    }

    public function livestreams(): HasMany
    {
        return $this->hasMany(MetaverseLivestream::class, 'metaverse_event_id')->latest('id');
    }

    public function mcBookings(): HasMany
    {
        return $this->hasMany(MetaverseMcBooking::class, 'metaverse_event_id');
    }

    public function giftOrders(): HasMany
    {
        return $this->hasMany(MetaverseGiftOrder::class, 'metaverse_event_id')->latest('id');
    }

    /**
     * Luôn chuẩn hóa múi giờ Việt Nam (Asia/Ho_Chi_Minh) cho toàn bộ sự kiện Đám cưới 3D.
     */
    public function getVietnamTimezone(): string
    {
        $configured = trim((string) config('metaverse.timezone', 'Asia/Ho_Chi_Minh'));

        return $configured !== '' ? $configured : 'Asia/Ho_Chi_Minh';
    }

    /**
     * Trả về Ngày Tổ Chức Hôn Lễ chuẩn (00:00:00 theo giờ Việt Nam) làm nguồn chân lý duy nhất
     * cho khung 72 giờ, bảng lịch trình, biển bảng 3D và trung tâm điều hành.
     */
    public function getCanonicalWeddingDate(): Carbon
    {
        $tz = $this->getVietnamTimezone();

        $overrides = is_array($this->custom_overrides_json) ? $this->custom_overrides_json : [];
        $snapshot = is_array($this->hydrated_snapshot_json) ? $this->hydrated_snapshot_json : [];
        $candidates = [
            $overrides['wedding_date'] ?? null,
            $snapshot['wedding_date'] ?? null,
            $this->wedding_date?->format('Y-m-d'),
            $this->attributes['wedding_date'] ?? null,
        ];

        foreach ($candidates as $raw) {
            $str = is_string($raw) ? trim($raw) : '';
            if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $str, $m)) {
                $parsed = Carbon::createFromFormat('Y-m-d', $m[1], $tz);
                if ($parsed) {
                    return $parsed->startOfDay();
                }
            }
        }

        if ($this->opens_at) {
            $dayOffset = (int) config('metaverse.open_day_offset', -1);

            return $this->opens_at->copy()->setTimezone($tz)->subDays($dayOffset)->startOfDay();
        }

        return now($tz)->startOfDay();
    }

    /**
     * Hợp nhất dữ liệu gốc đã hút từ thiệp với các trường chủ thiệp đã tùy chỉnh riêng cho 3D.
     *
     * @return array<string, mixed>
     */
    public function getEffectiveProfile(): array
    {
        $base = is_array($this->hydrated_snapshot_json) ? $this->hydrated_snapshot_json : [];
        $overrides = is_array($this->custom_overrides_json) ? $this->custom_overrides_json : [];

        $merged = array_replace_recursive($base, $overrides);

        // Luôn đồng bộ định dạng ngày cưới chuẩn Việt Nam từ nguồn ngày cưới thống nhất
        $canonicalDate = $this->getCanonicalWeddingDate();
        $merged['wedding_date'] = $canonicalDate->format('Y-m-d');
        $merged['wedding_date_text'] = $canonicalDate->format('d.m.Y');
        $merged['wedding_date_display'] = $canonicalDate->format('d/m/Y');
        $merged['timezone'] = $this->getVietnamTimezone();
        $merged['wedding_video_url'] = trim((string) ($merged['wedding_video_url'] ?? ''));

        // Luôn tính lại Monogram khớp với tên Chú Rể & Cô Dâu thực tế sau khi gộp override
        if (! empty($merged['groom_name']) || ! empty($merged['bride_name'])) {
            $pick = static function (string $name, string $fallback): string {
                $clean = trim(preg_replace('/\s+/', ' ', $name) ?? '');
                if ($clean === '') {
                    return $fallback;
                }
                $parts = explode(' ', $clean);
                $last = end($parts) ?: $clean;
                $ch = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($last)) ?: '', 0, 1));

                return $ch !== '' ? $ch : $fallback;
            };
            $merged['monogram'] = $pick((string) ($merged['groom_name'] ?? ''), 'M')
                .$pick((string) ($merged['bride_name'] ?? ''), 'H');
        }

        return $merged;
    }

    public function isGuestEnterable(): bool
    {
        return in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_ENDING], true);
    }

    public function isHostPreviewable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_SCHEDULED, self::STATUS_ACTIVE, self::STATUS_ENDING], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Bản nháp',
            self::STATUS_SCHEDULED => 'Đang chờ mở cửa',
            self::STATUS_ACTIVE => 'Đang diễn ra',
            self::STATUS_ENDING => 'Sắp kết thúc',
            self::STATUS_EXPIRED => 'Đã hết hạn',
            self::STATUS_ARCHIVED => 'Đã lưu trữ kỷ niệm',
            self::STATUS_CANCELLED => 'Đã hủy',
            default => strtoupper((string) $this->status),
        };
    }
}

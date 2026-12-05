<?php

namespace App\Models;

use App\Services\Metaverse\MetaverseCacheResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MetaverseParticipant extends Model
{
    protected $fillable = [
        'participant_uuid',
        'metaverse_event_id',
        'guest_id',
        'user_id',
        'access_code_id',
        'session_id',
        'display_name',
        'role',
        'is_vip',
        'avatar_id',
        'avatar_config_json',
        'preferred_quality',
        'refresh_token_hash',
        'last_instance_id',
        'last_zone_id',
        'last_position_json',
        'is_muted_by_host',
        'banned_at',
        'ban_reason',
        'last_seen_at',
    ];

    protected $casts = [
        'is_vip' => 'boolean',
        'avatar_config_json' => 'array',
        'last_position_json' => 'array',
        'is_muted_by_host' => 'boolean',
        'banned_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $participant) {
            if (empty($participant->participant_uuid)) {
                $participant->participant_uuid = (string) Str::uuid();
            }
            if (empty($participant->session_id)) {
                $participant->session_id = bin2hex(random_bytes(16));
            }
        });

        $invalidate = static function (self $participant): void {
            if ($participant->metaverse_event_id && $participant->participant_uuid) {
                app(MetaverseCacheResolver::class)->store()->forget(
                    self::sessionCacheKey((int) $participant->metaverse_event_id, (string) $participant->participant_uuid)
                );
            }
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public static function sessionCacheKey(int $eventId, string $participantUuid): string
    {
        return "mv:part:{$eventId}:{$participantUuid}";
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(MetaverseEvent::class, 'metaverse_event_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function accessCode(): BelongsTo
    {
        return $this->belongsTo(MetaverseAccessCode::class, 'access_code_id');
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    public function isStaffOrHost(): bool
    {
        return in_array($this->role, ['host', 'cohost', 'mc', 'staff'], true);
    }

    /**
     * Chỉ khách có mã VIP (is_vip / role vip) hoặc Chủ tiệc (host / cohost) mới có quyền đổi bài, tạm dừng và tua nhạc DJ.
     */
    public function canControlDjDeck(): bool
    {
        return (bool) $this->is_vip
            || in_array($this->role, ['vip', 'host', 'cohost'], true);
    }
}

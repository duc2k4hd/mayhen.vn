<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaverseDjTrack extends Model
{
    public const CATEGORY_DJ_PARTY = 'dj_party';

    public const CATEGORY_WEDDING_BGM = 'wedding_bgm';

    public const CATEGORY_BOTH = 'both';

    public const SOURCE_UPLOAD = 'upload';

    public const SOURCE_URL = 'url';

    public const SOURCE_YOUTUBE = 'youtube';

    protected $table = 'metaverse_dj_tracks';

    protected $fillable = [
        'title',
        'artist',
        'category',
        'source_type',
        'audio_path',
        'external_url',
        'youtube_id',
        'duration_seconds',
        'bpm',
        'sort_order',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'duration_seconds' => 'integer',
        'bpm' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
        'created_by' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActiveOrdered(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function resolvePlayableUrl(): ?string
    {
        if ($this->source_type === self::SOURCE_YOUTUBE) {
            return $this->external_url ?: ($this->youtube_id ? 'https://www.youtube.com/watch?v='.$this->youtube_id : null);
        }

        if ($this->source_type === self::SOURCE_URL && ! empty($this->external_url)) {
            return (string) $this->external_url;
        }

        $path = trim((string) ($this->audio_path ?? ''));
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return '/storage/'.ltrim($path, '/');
    }

    public function getDurationFormattedAttribute(): string
    {
        return self::formatSeconds((int) $this->duration_seconds);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            self::CATEGORY_WEDDING_BGM => 'Nhạc Nền Lễ Cưới',
            self::CATEGORY_BOTH => 'Cả Đêm DJ & Sảnh Cưới',
            default => 'Đêm Nhạc DJ / Quán Bar',
        };
    }

    public static function formatSeconds(int $totalSeconds): string
    {
        $sec = max(0, $totalSeconds);
        $h = intdiv($sec, 3600);
        $m = intdiv($sec % 3600, 60);
        $s = $sec % 60;

        if ($h > 0) {
            return sprintf('%d:%02d:%02d', $h, $m, $s);
        }

        return sprintf('%02d:%02d', $m, $s);
    }

    public static function parseDurationInput(?string $raw, int $fallback = 210): int
    {
        $clean = trim((string) ($raw ?? ''));
        if ($clean === '') {
            return max(10, $fallback);
        }

        if (ctype_digit($clean)) {
            return max(10, min(86400, (int) $clean));
        }

        $parts = array_map('intval', explode(':', $clean));
        if (count($parts) === 2) {
            return max(10, min(86400, ($parts[0] * 60) + $parts[1]));
        }
        if (count($parts) === 3) {
            return max(10, min(86400, ($parts[0] * 3600) + ($parts[1] * 60) + $parts[2]));
        }

        return max(10, $fallback);
    }

    public static function extractYoutubeId(?string $url): ?string
    {
        $clean = trim((string) ($url ?? ''));
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $clean) === 1) {
            return $clean;
        }

        $parsed = parse_url($clean);
        if (! is_array($parsed)) {
            return null;
        }

        $host = strtolower((string) ($parsed['host'] ?? ''));
        $host = preg_replace('/^(www|m|music)\./', '', $host) ?? $host;
        $path = (string) ($parsed['path'] ?? '');
        $ytId = null;

        if ($host === 'youtu.be') {
            $ytId = trim($path, '/');
            $ytId = explode('/', $ytId)[0] ?? null;
        } elseif ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
            if ($path === '/watch') {
                parse_str((string) ($parsed['query'] ?? ''), $q);
                $ytId = is_string($q['v'] ?? null) ? $q['v'] : null;
            } elseif (preg_match('#^/(embed|shorts|live|v)/([A-Za-z0-9_-]{6,20})#', $path, $m) === 1) {
                $ytId = $m[2];
            }
        }

        if (is_string($ytId) && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $ytId) === 1) {
            return $ytId;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toDeckPayload(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'artist' => $this->artist ?: 'DJ Mây Hẹn',
            'category' => $this->category,
            'category_label' => $this->category_label,
            'source_type' => $this->source_type,
            'url' => $this->resolvePlayableUrl(),
            'youtube_id' => $this->youtube_id,
            'duration_seconds' => max(15, (int) $this->duration_seconds),
            'duration_formatted' => $this->duration_formatted,
            'bpm' => (int) ($this->bpm ?: 124),
            'sort_order' => (int) $this->sort_order,
        ];
    }
}

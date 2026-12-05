<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class MetaverseDjTrack extends Model
{
    public const CATEGORY_DJ_PARTY = 'dj_party';

    public const CATEGORY_WEDDING_BGM = 'wedding_bgm';

    public const CATEGORY_BOTH = 'both';

    public const SOURCE_UPLOAD = 'upload';

    public const SOURCE_URL = 'url';

    public const SOURCE_YOUTUBE = 'youtube';

    public const PRIVATE_DISK = 'local';

    public const PRIVATE_DIR = 'metaverse/dj-tracks';

    /** @var array<int, string> */
    public const ALLOWED_EXTENSIONS = ['mp3', 'm4a', 'mp4', 'wav', 'ogg', 'aac', 'webm'];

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

    protected static function booted(): void
    {
        $invalidate = static function (self $track): void {
            if ($track->id) {
                Cache::forget("mv:global:dj_track_row:{$track->id}");
            }
            Cache::forget('mv:global:dj_tracks:active_v2');
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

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

    public function isPrivateStoragePath(): bool
    {
        if ($this->source_type !== self::SOURCE_UPLOAD) {
            return false;
        }

        $path = trim((string) ($this->audio_path ?? ''));

        return $path !== ''
            && ! str_starts_with($path, '/')
            && ! str_starts_with($path, 'http://')
            && ! str_starts_with($path, 'https://');
    }

    /**
     * Trả về đường dẫn vật lý an toàn trên ổ cứng (chỉ cho phép đọc từ storage/app/private hoặc public/assets).
     */
    public function resolveAbsoluteFilePath(): ?string
    {
        if ($this->source_type !== self::SOURCE_UPLOAD) {
            return null;
        }

        $path = trim((string) ($this->audio_path ?? ''));
        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        if ($this->isPrivateStoragePath()) {
            $cleanRel = ltrim(str_replace('\\', '/', $path), '/');
            $privateDisk = Storage::disk(self::PRIVATE_DISK);
            if ($privateDisk->exists($cleanRel)) {
                $abs = $privateDisk->path($cleanRel);
                $realFile = realpath($abs);
                $realRoot = realpath($privateDisk->path(''));
                if ($realFile !== false && $realRoot !== false && str_starts_with($realFile, $realRoot) && is_file($realFile)) {
                    return $realFile;
                }
            }

            // Fallback an toàn cho dữ liệu cũ nếu từng nằm ở disk public trước khi chuyển sang private
            $publicDisk = Storage::disk('public');
            if ($publicDisk->exists($cleanRel)) {
                $abs = $publicDisk->path($cleanRel);
                $realFile = realpath($abs);
                $realRoot = realpath($publicDisk->path(''));
                if ($realFile !== false && $realRoot !== false && str_starts_with($realFile, $realRoot) && is_file($realFile)) {
                    return $realFile;
                }
            }

            return null;
        }

        if (str_starts_with($path, '/assets/')) {
            $abs = public_path(ltrim($path, '/'));
            $realFile = realpath($abs);
            $realRoot = realpath(public_path('assets'));
            if ($realFile !== false && $realRoot !== false && str_starts_with($realFile, $realRoot) && is_file($realFile)) {
                return $realFile;
            }
        }

        return null;
    }

    public function canStreamLocally(): bool
    {
        return $this->source_type === self::SOURCE_UPLOAD && $this->resolveAbsoluteFilePath() !== null;
    }

    public function resolveMimeType(): string
    {
        $source = (string) ($this->audio_path ?? $this->external_url ?? '');
        $ext = strtolower((string) pathinfo($source, PATHINFO_EXTENSION));

        return match ($ext) {
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'mp4' => 'video/mp4',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
            'aac' => 'audio/aac',
            'webm' => 'audio/webm',
            default => 'application/octet-stream',
        };
    }

    public function getFormatBadgeAttribute(): string
    {
        if ($this->source_type === self::SOURCE_YOUTUBE) {
            return 'YOUTUBE';
        }
        if ($this->source_type === self::SOURCE_URL) {
            $ext = strtoupper((string) pathinfo((string) parse_url((string) $this->external_url, PHP_URL_PATH), PATHINFO_EXTENSION));

            return $ext !== '' ? $ext : 'URL';
        }

        $ext = strtoupper((string) pathinfo((string) $this->audio_path, PATHINFO_EXTENSION));

        return $ext !== '' ? $ext : 'AUDIO';
    }

    public function resolvePlayableUrl(): ?string
    {
        if ($this->source_type === self::SOURCE_YOUTUBE) {
            return $this->external_url ?: ($this->youtube_id ? 'https://www.youtube.com/watch?v='.$this->youtube_id : null);
        }

        if ($this->source_type === self::SOURCE_URL && ! empty($this->external_url)) {
            return (string) $this->external_url;
        }

        // File upload lưu trong storage/app/private KHÔNG bao giờ có URL công khai — chỉ phát qua route stream có xác thực!
        if ($this->isPrivateStoragePath()) {
            return null;
        }

        $path = trim((string) ($this->audio_path ?? ''));
        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return null;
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
        $hasStream = $this->canStreamLocally();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'artist' => $this->artist ?: 'DJ Mây Hẹn',
            'category' => $this->category,
            'category_label' => $this->category_label,
            'source_type' => $this->source_type,
            'format' => $this->format_badge,
            'has_stream' => $hasStream,
            'is_private' => $this->isPrivateStoragePath(),
            // Không bao giờ để lộ đường dẫn file trong storage/app/private ra JSON API!
            'url' => $this->source_type === self::SOURCE_UPLOAD ? null : $this->resolvePlayableUrl(),
            'youtube_id' => $this->youtube_id,
            'duration_seconds' => max(15, (int) $this->duration_seconds),
            'duration_formatted' => $this->duration_formatted,
            'bpm' => (int) ($this->bpm ?: 124),
            'sort_order' => (int) $this->sort_order,
            'updated_at_ms' => $this->updated_at ? (int) round($this->updated_at->getTimestamp() * 1000) : 0,
        ];
    }
}

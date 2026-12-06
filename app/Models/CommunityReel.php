<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommunityReel extends Model
{
    use SoftDeletes;

    public const TYPE_VIDEO = 'video';

    public const TYPE_PHOTO = 'photo';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'uuid',
        'slug',
        'user_id',
        'partner_id',
        'media_type',
        'category',
        'title',
        'caption',
        'video_url',
        'poster_url',
        'duration_seconds',
        'photos_json',
        'province_code',
        'province_name',
        'tags_json',
        'status',
        'is_featured',
        'views_count',
        'likes_count',
        'comments_count',
        'saves_count',
        'shares_count',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'photos_json' => 'array',
            'tags_json' => 'array',
            'is_featured' => 'boolean',
            'duration_seconds' => 'integer',
            'views_count' => 'integer',
            'likes_count' => 'integer',
            'comments_count' => 'integer',
            'saves_count' => 'integer',
            'shares_count' => 'integer',
            'published_at' => 'datetime',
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

    public function likes(): HasMany
    {
        return $this->hasMany(CommunityReelLike::class, 'reel_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CommunityReelComment::class, 'reel_id');
    }

    public function saves(): HasMany
    {
        return $this->hasMany(CommunityReelSave::class, 'reel_id');
    }

    public function views(): HasMany
    {
        return $this->hasMany(CommunityReelView::class, 'reel_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED && $this->published_at !== null;
    }

    public function getCategoryLabelAttribute(): string
    {
        return (string) config('reels.categories.'.$this->category.'.label', 'Khoảnh khắc cưới');
    }

    public function getCategoryShortLabelAttribute(): string
    {
        return (string) config('reels.categories.'.$this->category.'.short', 'Khoảnh khắc');
    }

    public function getFormattedDurationAttribute(): ?string
    {
        if ($this->duration_seconds === null || $this->duration_seconds <= 0) {
            return null;
        }
        $mins = intdiv($this->duration_seconds, 60);
        $secs = $this->duration_seconds % 60;

        return sprintf('%d:%02d', $mins, $secs);
    }
}

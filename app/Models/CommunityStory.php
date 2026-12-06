<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityStory extends Model
{
    public const TYPE_PHOTO = 'photo';

    public const TYPE_TEXT = 'text';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_HIDDEN = 'hidden';

    public const STATUS_EXPIRED = 'expired';

    public const THEMES = [
        'burgundy' => 'Đỏ rượu',
        'obsidian' => 'Than chì',
        'emerald' => 'Xanh rêu',
        'champagne' => 'Cát ấm',
        'midnight' => 'Xanh đêm',
        'rose' => 'Hồng trầm',
    ];

    protected $fillable = [
        'uuid',
        'user_id',
        'partner_id',
        'story_type',
        'media_url',
        'caption',
        'bg_theme',
        'province_code',
        'province_name',
        'contact_phone',
        'status',
        'views_count',
        'reactions_count',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'views_count' => 'integer',
            'reactions_count' => 'integer',
            'expires_at' => 'datetime',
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

    public function views(): HasMany
    {
        return $this->hasMany(CommunityStoryView::class, 'story_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(CommunityStoryReaction::class, 'story_id');
    }

    /**
     * Chỉ trả về các tin còn hiệu lực trong vòng 24 giờ.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where('expires_at', '>', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast() || $this->status !== self::STATUS_ACTIVE;
    }

    public function getResolvedMediaUrlAttribute(): ?string
    {
        $raw = is_string($this->media_url) ? trim($this->media_url) : '';
        if ($raw === '') {
            return null;
        }

        if (str_starts_with($raw, 'https://') || str_starts_with($raw, 'http://')) {
            return $raw;
        }

        return asset(ltrim($raw, '/'));
    }
}

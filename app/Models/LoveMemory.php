<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoveMemory extends Model
{
    public const CATEGORY_TRIP = 'trip';

    public const CATEGORY_DATE = 'date';

    public const CATEGORY_MILESTONE = 'milestone';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'love_couple_id',
        'created_by_user_id',
        'title',
        'memory_date',
        'category',
        'content',
        'photo_url',
        'hashtags_json',
        'likes_count',
        'liked_by_json',
        'comments_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'memory_date' => 'date',
            'hashtags_json' => 'array',
            'likes_count' => 'integer',
            'liked_by_json' => 'array',
            'comments_json' => 'array',
        ];
    }

    public function couple(): BelongsTo
    {
        return $this->belongsTo(LoveCouple::class, 'love_couple_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}

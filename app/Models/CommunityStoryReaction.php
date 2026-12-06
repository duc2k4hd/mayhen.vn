<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityStoryReaction extends Model
{
    protected $fillable = [
        'story_id',
        'user_id',
        'reaction_type',
    ];

    public function story(): BelongsTo
    {
        return $this->belongsTo(CommunityStory::class, 'story_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

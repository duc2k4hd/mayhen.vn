<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityReelSave extends Model
{
    protected $fillable = ['reel_id', 'user_id'];

    public function reel(): BelongsTo
    {
        return $this->belongsTo(CommunityReel::class, 'reel_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

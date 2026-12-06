<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityReelView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'reel_id',
        'viewer_hash',
        'user_id',
        'viewed_at',
    ];

    protected function casts(): array
    {
        return ['viewed_at' => 'datetime'];
    }

    public function reel(): BelongsTo
    {
        return $this->belongsTo(CommunityReel::class, 'reel_id');
    }
}

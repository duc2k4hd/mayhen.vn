<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityViewerSignal extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'viewer_hash',
        'user_id',
        'province_code',
        'latitude',
        'longitude',
        'radius_km',
        'category_weights_json',
        'recent_intents_json',
        'last_active_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'viewer_hash',
        'category_weights_json',
        'recent_intents_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_km' => 'integer',
            'category_weights_json' => 'array',
            'recent_intents_json' => 'array',
            'last_active_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoveWish extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'love_couple_id',
        'title',
        'plan_note',
        'is_completed',
        'completed_at',
        'photo_url',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_completed' => 'boolean',
            'completed_at' => 'date',
            'sort_order' => 'integer',
        ];
    }

    public function couple(): BelongsTo
    {
        return $this->belongsTo(LoveCouple::class, 'love_couple_id');
    }
}

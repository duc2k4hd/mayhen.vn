<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoveMood extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'love_couple_id',
        'user_slot',
        'mood_date',
        'score',
        'mood_label',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_slot' => 'integer',
            'mood_date' => 'date',
            'score' => 'integer',
        ];
    }

    public function couple(): BelongsTo
    {
        return $this->belongsTo(LoveCouple::class, 'love_couple_id');
    }
}

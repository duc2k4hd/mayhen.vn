<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoveEvent extends Model
{
    public const TONE_BLUSH = 'blush';

    public const TONE_SAGE = 'sage';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'love_couple_id',
        'title',
        'event_date',
        'is_recurring',
        'theme_tone',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'is_recurring' => 'boolean',
        ];
    }

    public function couple(): BelongsTo
    {
        return $this->belongsTo(LoveCouple::class, 'love_couple_id');
    }
}

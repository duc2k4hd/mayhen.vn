<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoveEmailDispatch extends Model
{
    public const CATEGORY_EVENT_DAY = 'event_day';

    public const CATEGORY_MILESTONE_DAY = 'milestone_day';

    public const CATEGORY_BIRTHDAY_DAY = 'birthday_day';

    public const CATEGORY_LOVE_NOTE = 'love_note';

    public const CATEGORY_COUPLE_PAIRED = 'couple_paired';

    public const CATEGORY_WISH_COMPLETED = 'wish_completed';

    public const CATEGORY_WARM_CHECKIN = 'warm_checkin';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'love_couple_id',
        'category',
        'dispatch_key',
        'recipient_email',
        'sent_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function couple(): BelongsTo
    {
        return $this->belongsTo(LoveCouple::class, 'love_couple_id');
    }
}

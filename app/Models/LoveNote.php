<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoveNote extends Model
{
    public const TYPE_NOTE = 'note';

    public const TYPE_PING = 'ping';

    public const TYPE_SYSTEM = 'system';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'love_couple_id',
        'sender_user_id',
        'sender_name',
        'type',
        'message',
        'is_read',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    public function couple(): BelongsTo
    {
        return $this->belongsTo(LoveCouple::class, 'love_couple_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }
}

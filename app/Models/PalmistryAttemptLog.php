<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PalmistryAttemptLog extends Model
{
    protected $table = 'palmistry_attempt_logs';

    protected $fillable = [
        'user_id',
        'request_id',
        'attempt_type',
        'result',
        'reason_code',
        'ip_hash',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PalmistryRequest::class, 'request_id');
    }
}

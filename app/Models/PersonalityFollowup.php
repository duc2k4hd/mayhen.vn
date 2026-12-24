<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ChargesQuotaAfterDelete;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonalityFollowup extends Model
{
    use ChargesQuotaAfterDelete;

    public function quotaUsage(): ?array
    {
        return $this->created_at ? ['personality', $this->created_at] : null;
    }

    protected $table = 'personality_followups';

    protected $fillable = [
        'session_id',
        'user_id',
        'topic_code',
        'question',
        'answer',
        'evidence_refs_json',
    ];

    protected function casts(): array
    {
        return [
            'evidence_refs_json' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(PersonalitySession::class, 'session_id');
    }
}

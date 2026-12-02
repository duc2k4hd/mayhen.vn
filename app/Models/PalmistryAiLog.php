<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PalmistryAiLog extends Model
{
    protected $table = 'palmistry_ai_logs';

    protected $fillable = [
        'request_id',
        'stage',
        'model_alias',
        'resolved_model_version',
        'prompt_version',
        'provider_request_id',
        'status',
        'finish_reason',
        'input_tokens',
        'output_tokens',
        'latency_ms',
        'estimated_cost',
        'error_code',
    ];

    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'latency_ms' => 'integer',
            'estimated_cost' => 'float',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PalmistryRequest::class, 'request_id');
    }
}

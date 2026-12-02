<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PalmistryVisionResult extends Model
{
    protected $table = 'palmistry_vision_results';

    protected $fillable = [
        'request_id',
        'model_config_id',
        'prompt_version',
        'schema_version',
        'decision',
        'validated_output',
        'validation_status',
        'validation_errors',
    ];

    protected function casts(): array
    {
        return [
            'validated_output' => 'array',
            'validation_errors' => 'array',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PalmistryRequest::class, 'request_id');
    }

    public function modelConfig(): BelongsTo
    {
        return $this->belongsTo(PalmistryModelConfig::class, 'model_config_id');
    }
}

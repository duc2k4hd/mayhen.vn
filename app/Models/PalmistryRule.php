<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PalmistryRule extends Model
{
    protected $table = 'palmistry_rules';

    protected $fillable = [
        'rule_key',
        'method_version',
        'feature_type',
        'condition_json',
        'traditional_interpretation',
        'modern_reflection',
        'contraindications',
        'limitations',
        'source_id',
        'version',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'condition_json' => 'array',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(PalmistrySource::class, 'source_id');
    }
}

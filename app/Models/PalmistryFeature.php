<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PalmistryFeature extends Model
{
    protected $table = 'palmistry_features';

    protected $fillable = [
        'canonical_data_id',
        'feature_key',
        'feature_type',
        'visibility',
        'attributes_json',
        'geometry_json',
        'verification_status',
    ];

    protected function casts(): array
    {
        return [
            'attributes_json' => 'array',
            'geometry_json' => 'array',
        ];
    }

    public function canonicalData(): BelongsTo
    {
        return $this->belongsTo(PalmistryCanonicalData::class, 'canonical_data_id');
    }
}

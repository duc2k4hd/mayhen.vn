<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PalmistryCanonicalData extends Model
{
    protected $table = 'palmistry_canonical_data';

    protected $fillable = [
        'request_id',
        'version',
        'data_json',
        'data_hash',
        'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'data_json' => 'array',
            'locked_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PalmistryRequest::class, 'request_id');
    }

    public function features(): HasMany
    {
        return $this->hasMany(PalmistryFeature::class, 'canonical_data_id');
    }
}

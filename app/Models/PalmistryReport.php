<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PalmistryReport extends Model
{
    protected $table = 'palmistry_reports';

    protected $fillable = [
        'request_id',
        'canonical_data_id',
        'version',
        'report_json',
        'display_json',
        'overlay_json',
        'mesh_config_json',
        'report_hash',
        'validation_status',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'report_json' => 'array',
            'display_json' => 'array',
            'overlay_json' => 'array',
            'mesh_config_json' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PalmistryRequest::class, 'request_id');
    }

    public function canonicalData(): BelongsTo
    {
        return $this->belongsTo(PalmistryCanonicalData::class, 'canonical_data_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(PalmistryReportAsset::class, 'report_id');
    }
}

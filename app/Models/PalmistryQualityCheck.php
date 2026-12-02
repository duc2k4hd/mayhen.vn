<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PalmistryQualityCheck extends Model
{
    protected $table = 'palmistry_quality_checks';

    protected $fillable = [
        'request_id',
        'detector_version',
        'blur_metrics',
        'exposure_metrics',
        'palm_roi_metrics',
        'result',
        'reason_codes',
    ];

    protected function casts(): array
    {
        return [
            'blur_metrics' => 'array',
            'exposure_metrics' => 'array',
            'palm_roi_metrics' => 'array',
            'reason_codes' => 'array',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PalmistryRequest::class, 'request_id');
    }
}

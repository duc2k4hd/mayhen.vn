<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PalmistryReportAsset extends Model
{
    protected $table = 'palmistry_report_assets';

    protected $fillable = [
        'report_id',
        'asset_type',
        'storage_path',
        'version',
        'checksum',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(PalmistryReport::class, 'report_id');
    }
}

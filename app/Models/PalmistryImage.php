<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PalmistryImage extends Model
{
    protected $table = 'palmistry_images';

    protected $fillable = [
        'request_id',
        'storage_disk',
        'quarantine_path',
        'sanitized_path',
        'storage_path',
        'thumbnail_path',
        'mime_type',
        'file_size',
        'width',
        'height',
        'sha256',
        'canonical_pixel_hash',
        'perceptual_hash',
        'normalization_version',
        'retention_until',
        'moderation_status',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'retention_until' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PalmistryRequest::class, 'request_id');
    }
}

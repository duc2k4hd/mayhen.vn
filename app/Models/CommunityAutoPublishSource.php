<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunityAutoPublishSource extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'source_hash',
        'target_channel',
        'source_type',
        'source_domain',
        'source_title',
        'image_hash',
        'used_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }
}

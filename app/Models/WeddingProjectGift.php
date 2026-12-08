<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeddingProjectGift extends Model
{
    protected $table = 'wedding_project_gifts';

    protected $fillable = [
        'wedding_project_id',
        'guest_name',
        'side',
        'group_name',
        'gift_type',
        'amount_vnd',
        'gold_chi',
        'reciprocation_note',
        'thanked',
        'source_ref',
    ];

    protected function casts(): array
    {
        return [
            'amount_vnd' => 'integer',
            'gold_chi' => 'float',
            'thanked' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(WeddingProject::class, 'wedding_project_id');
    }
}

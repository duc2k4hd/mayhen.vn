<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PalmistryModelConfig extends Model
{
    protected $table = 'palmistry_model_configs';

    protected $fillable = [
        'role',
        'provider',
        'model_alias',
        'config_json',
        'version',
        'status',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'config_json' => 'array',
            'version' => 'integer',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

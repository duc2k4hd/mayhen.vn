<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PalmistrySetting extends Model
{
    protected $table = 'palmistry_settings';

    protected $fillable = [
        'setting_key',
        'setting_value',
        'value_type',
        'updated_by',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

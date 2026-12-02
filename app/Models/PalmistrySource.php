<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PalmistrySource extends Model
{
    protected $table = 'palmistry_sources';

    protected $fillable = [
        'source_key',
        'title',
        'author',
        'edition',
        'reference',
        'url',
        'method_family',
        'license',
        'review_status',
        'limitations',
    ];

    public function rules(): HasMany
    {
        return $this->hasMany(PalmistryRule::class, 'source_id');
    }
}

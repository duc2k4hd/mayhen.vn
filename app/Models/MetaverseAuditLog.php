<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaverseAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'metaverse_event_id',
        'actor_type',
        'actor_id',
        'action',
        'target_type',
        'target_id',
        'description',
        'metadata_json',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'metadata_json' => 'array',
        'created_at' => 'datetime',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(MetaverseEvent::class, 'metaverse_event_id');
    }
}

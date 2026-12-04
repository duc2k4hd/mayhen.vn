<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaverseSeat extends Model
{
    protected $fillable = [
        'metaverse_event_id',
        'table_mapping_id',
        'seat_index',
        'world_x',
        'world_y',
        'world_z',
        'facing_yaw',
        'assigned_guest_id',
        'assigned_guest_slot',
        'is_vip_seat',
    ];

    protected $casts = [
        'seat_index' => 'integer',
        'world_x' => 'float',
        'world_y' => 'float',
        'world_z' => 'float',
        'facing_yaw' => 'float',
        'assigned_guest_slot' => 'integer',
        'is_vip_seat' => 'boolean',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(MetaverseEvent::class, 'metaverse_event_id');
    }

    public function tableMapping(): BelongsTo
    {
        return $this->belongsTo(MetaverseTableMapping::class, 'table_mapping_id');
    }

    public function assignedGuest(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'assigned_guest_id');
    }
}

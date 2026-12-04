<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetaverseTableMapping extends Model
{
    public const TYPE_VIP = 'vip';

    public const TYPE_FAMILY = 'family';

    public const TYPE_BRIDE = 'bride';

    public const TYPE_GROOM = 'groom';

    public const TYPE_STANDARD = 'standard';

    public const TYPE_STANDING = 'standing_zone';

    public const TYPE_FREE = 'free_zone';

    protected $fillable = [
        'metaverse_event_id',
        'wedding_table_id',
        'venue_slot_key',
        'display_name',
        'table_type',
        'capacity',
        'pos_x',
        'pos_y',
        'pos_z',
        'rotation_y',
        'zone_id',
        'access_rule',
        'is_official',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'pos_x' => 'float',
        'pos_y' => 'float',
        'pos_z' => 'float',
        'rotation_y' => 'float',
        'is_official' => 'boolean',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(MetaverseEvent::class, 'metaverse_event_id');
    }

    public function weddingTable(): BelongsTo
    {
        return $this->belongsTo(WeddingTable::class, 'wedding_table_id');
    }

    public function seats(): HasMany
    {
        return $this->hasMany(MetaverseSeat::class, 'table_mapping_id')->orderBy('seat_index');
    }
}

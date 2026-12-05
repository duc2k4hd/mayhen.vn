<?php

namespace App\Models;

use App\Services\Metaverse\MetaverseCacheResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaverseTimelineItem extends Model
{
    public const STATE_PENDING = 'pending';

    public const STATE_RUNNING = 'running';

    public const STATE_PAUSED = 'paused';

    public const STATE_COMPLETED = 'completed';

    public const STATE_SKIPPED = 'skipped';

    protected $fillable = [
        'metaverse_event_id',
        'title',
        'activity_type',
        'day_offset',
        'starts_at',
        'ends_at',
        'priority',
        'trigger_condition_json',
        'npc_script_json',
        'lighting_preset',
        'audio_cue_json',
        'animation_cue',
        'transition_sec',
        'affected_zones_json',
        'interrupt_policy',
        'display_order',
        'execution_state',
        'last_executed_at',
    ];

    protected $casts = [
        'day_offset' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'priority' => 'integer',
        'trigger_condition_json' => 'array',
        'npc_script_json' => 'array',
        'audio_cue_json' => 'array',
        'transition_sec' => 'integer',
        'affected_zones_json' => 'array',
        'display_order' => 'integer',
        'last_executed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        $invalidate = static function (self $item): void {
            if ($item->metaverse_event_id) {
                $store = app(MetaverseCacheResolver::class)->store();
                $store->forget("mv:evt:{$item->metaverse_event_id}:timeline_rows");
                $store->forget("mv:evt:{$item->metaverse_event_id}:tl_db_sync");
            }
        };

        static::saved($invalidate);
        static::deleted($invalidate);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(MetaverseEvent::class, 'metaverse_event_id');
    }
}

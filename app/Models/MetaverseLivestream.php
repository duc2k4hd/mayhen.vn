<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaverseLivestream extends Model
{
    public const STATUS_IDLE = 'idle';

    public const STATUS_LIVE = 'live';

    public const STATUS_ENDED = 'ended';

    public const MODE_MOBILE_CAMERA = 'mobile_camera';

    public const MODE_EXTERNAL_URL = 'external_url';

    public const MODE_LIVEKIT = 'livekit';

    protected $fillable = [
        'metaverse_event_id',
        'host_user_id',
        'status',
        'mode',
        'title',
        'stream_url',
        'peak_viewers',
        'paused_mc_booking_id',
        'meta_json',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(MetaverseEvent::class, 'metaverse_event_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }
}

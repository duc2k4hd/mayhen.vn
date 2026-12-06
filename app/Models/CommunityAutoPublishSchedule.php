<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityAutoPublishSchedule extends Model
{
    public const CHANNEL_COMMUNITY = 'community';

    public const CHANNEL_REELS = 'reels';

    public const STATUS_PENDING = 'pending';

    public const STATUS_RUNNING = 'running';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'schedule_date',
        'target_channel',
        'slot_index',
        'scheduled_at',
        'status',
        'source_type',
        'source_hash',
        'source_title',
        'published_post_id',
        'published_reel_id',
        'ai_model',
        'prompt_tokens',
        'completion_tokens',
        'error_message',
        'executed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schedule_date' => 'date',
            'slot_index' => 'integer',
            'scheduled_at' => 'datetime',
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'executed_at' => 'datetime',
        ];
    }

    public function publishedPost(): BelongsTo
    {
        return $this->belongsTo(CommunityPost::class, 'published_post_id');
    }

    public function publishedReel(): BelongsTo
    {
        return $this->belongsTo(CommunityReel::class, 'published_reel_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SlideshowVideoRender extends Model
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_RENDERING = 'rendering';

    public const STATUS_ENCODING = 'encoding';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_CANCELLED = 'cancelled';

    /** Trạng thái đang chiếm một "slot" render (tính vào giới hạn đồng thời). */
    public const ACTIVE_STATUSES = [self::STATUS_QUEUED, self::STATUS_RENDERING, self::STATUS_ENCODING];

    protected $fillable = [
        'wedding_slideshow_id',
        'invitation_id',
        'user_id',
        'status',
        'quality',
        'fps',
        'config_hash',
        'phase',
        'progress_frame',
        'total_frames',
        'worker_job_id',
        'file_name',
        'file_size',
        'probe',
        'error',
        'attempts',
        'started_at',
        'finished_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'fps' => 'integer',
            'progress_frame' => 'integer',
            'total_frames' => 'integer',
            'file_size' => 'integer',
            'attempts' => 'integer',
            'probe' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function slideshow(): BelongsTo
    {
        return $this->belongsTo(WeddingSlideshow::class, 'wedding_slideshow_id');
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isDownloadable(): bool
    {
        return $this->status === self::STATUS_COMPLETED
            && $this->file_name !== null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /** Tiến độ 0-100: 92% đầu là dựng frame, phần còn lại là encode/kiểm tra. */
    public function progressPercent(): int
    {
        if ($this->status === self::STATUS_COMPLETED) {
            return 100;
        }
        if ($this->total_frames <= 0) {
            return 0;
        }
        $framePct = min(1, $this->progress_frame / $this->total_frames) * 92;
        $encodePct = $this->status === self::STATUS_ENCODING ? 6 : 0;

        return (int) min(99, round($framePct + $encodePct));
    }
}

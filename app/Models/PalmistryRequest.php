<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PalmistryRequest extends Model
{
    protected $table = 'palmistry_requests';

    protected $fillable = [
        'uuid',
        'user_id',
        'subscription_id',
        'plan_snapshot',
        'status',
        'current_stage',
        'message_key',
        'config_snapshot_json',
        'idempotency_key',
        'reused_from_request_id',
        'error_code',
        'trace_id',
        'ip_hash',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'config_snapshot_json' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function image(): HasOne
    {
        return $this->hasOne(PalmistryImage::class, 'request_id');
    }

    public function qualityChecks(): HasMany
    {
        return $this->hasMany(PalmistryQualityCheck::class, 'request_id');
    }

    public function visionResults(): HasMany
    {
        return $this->hasMany(PalmistryVisionResult::class, 'request_id');
    }

    public function canonicalData(): HasOne
    {
        return $this->hasOne(PalmistryCanonicalData::class, 'request_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(PalmistryReport::class, 'request_id');
    }

    public function latestReport(): HasOne
    {
        return $this->hasOne(PalmistryReport::class, 'request_id')->latestOfMany('version');
    }

    public function quotaReservation(): HasOne
    {
        return $this->hasOne(PalmistryQuotaReservation::class, 'request_id');
    }

    public function aiLogs(): HasMany
    {
        return $this->hasMany(PalmistryAiLog::class, 'request_id');
    }

    public function abuseFlags(): HasMany
    {
        return $this->hasMany(PalmistryAbuseFlag::class, 'request_id');
    }
}

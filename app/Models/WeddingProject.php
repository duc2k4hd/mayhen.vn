<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeddingProject extends Model
{
    protected $fillable = [
        'user_id',
        'co_planner_user_id',
        'co_planner_role',
        'co_planner_joined_at',
        'invite_token',
        'public_share_token',
        'public_share_enabled',
        'slug',
        'title',
        'groom_name',
        'bride_name',
        'groom_birth_year',
        'bride_birth_year',
        'wedding_date',
        'status',
        'region_style',
        'wedding_style',
        'hall_theme',
        'venue_name',
        'venue_address',
        'budget_total_vnd',
        'guest_target',
        'invitation_id',
        'candidates_json',
        'ceremony_dates_json',
        'floorplan_json',
        'guests_pool_json',
        'crew_roles_json',
        'ceremony_notes',
        'last_updated_by_name',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'co_planner_user_id' => 'integer',
            'co_planner_joined_at' => 'datetime',
            'public_share_enabled' => 'boolean',
            'wedding_date' => 'date',
            'budget_total_vnd' => 'integer',
            'guest_target' => 'integer',
            'groom_birth_year' => 'integer',
            'bride_birth_year' => 'integer',
            'invitation_id' => 'integer',
            'candidates_json' => 'array',
            'ceremony_dates_json' => 'array',
            'floorplan_json' => 'array',
            'guests_pool_json' => 'array',
            'crew_roles_json' => 'array',
        ];
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user): void {
            $q->where('user_id', $user->id)
                ->orWhere('co_planner_user_id', $user->id);
        });
    }

    public function canBeAccessedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return (int) $this->user_id === (int) $user->id
            || ($this->co_planner_user_id !== null && (int) $this->co_planner_user_id === (int) $user->id);
    }

    public function isOwner(?User $user): bool
    {
        return $user !== null && (int) $this->user_id === (int) $user->id;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coPlanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'co_planner_user_id');
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class, 'invitation_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(WeddingTask::class)->orderBy('sort_order')->orderBy('id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(WeddingExpense::class)->orderBy('id');
    }

    public function timelineItems(): HasMany
    {
        return $this->hasMany(WeddingTimelineItem::class)->orderBy('start_time')->orderBy('sort_order');
    }

    public function vendors(): HasMany
    {
        return $this->hasMany(WeddingJourneyVendor::class, 'wedding_project_id')->orderBy('id');
    }

    public function gifts(): HasMany
    {
        return $this->hasMany(WeddingProjectGift::class, 'wedding_project_id')->latest('id');
    }

    public function scripts(): HasMany
    {
        return $this->hasMany(WeddingScript::class)->latest();
    }
}

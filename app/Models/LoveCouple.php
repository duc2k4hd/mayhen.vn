<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoveCouple extends Model
{
    public const STATUS_SOLO = 'solo';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAIRED = 'paired';

    public const THEME_TERRACOTTA = 'terracotta';

    public const THEME_DUSTY_ROSE = 'dusty_rose';

    public const THEME_SAGE = 'sage';

    public const THEME_BURGUNDY = 'burgundy';

    public const THEME_LAVENDER = 'lavender';

    public const THEME_OCEAN_MIST = 'ocean_mist';

    public const THEME_CHAMPAGNE_GOLD = 'champagne_gold';

    public const THEME_PEONY_BLUSH = 'peony_blush';

    public const THEME_ESPRESSO = 'espresso';

    /**
     * @var list<string>
     */
    public const ALLOWED_THEMES = [
        self::THEME_TERRACOTTA,
        self::THEME_DUSTY_ROSE,
        self::THEME_SAGE,
        self::THEME_BURGUNDY,
        self::THEME_LAVENDER,
        self::THEME_OCEAN_MIST,
        self::THEME_CHAMPAGNE_GOLD,
        self::THEME_PEONY_BLUSH,
        self::THEME_ESPRESSO,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'partner_one_user_id',
        'partner_one_email',
        'partner_one_name',
        'partner_one_nickname',
        'partner_one_birthday',
        'partner_one_avatar',
        'partner_one_status',
        'partner_two_user_id',
        'partner_two_email',
        'partner_two_name',
        'partner_two_nickname',
        'partner_two_birthday',
        'partner_two_avatar',
        'partner_two_status',
        'invite_token',
        'invite_status',
        'invited_at',
        'paired_at',
        'start_date',
        'cover_photo_url',
        'polaroid_one_url',
        'polaroid_two_url',
        'today_moment_photo_url',
        'today_moment_caption',
        'love_note_content',
        'love_note_author',
        'accent_theme',
        'floating_hearts_enabled',
        'base_trips_count',
        'base_photos_count',
        'base_dates_count',
        'milestone_photos_json',
        'settings_json',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'partner_one_birthday' => 'date',
            'partner_two_birthday' => 'date',
            'start_date' => 'date',
            'invited_at' => 'datetime',
            'paired_at' => 'datetime',
            'floating_hearts_enabled' => 'boolean',
            'base_trips_count' => 'integer',
            'base_photos_count' => 'integer',
            'base_dates_count' => 'integer',
            'milestone_photos_json' => 'array',
            'settings_json' => 'array',
        ];
    }

    public function partnerOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_one_user_id');
    }

    public function partnerTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_two_user_id');
    }

    public function memories(): HasMany
    {
        return $this->hasMany(LoveMemory::class, 'love_couple_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(LoveEvent::class, 'love_couple_id');
    }

    public function wishes(): HasMany
    {
        return $this->hasMany(LoveWish::class, 'love_couple_id');
    }

    public function moods(): HasMany
    {
        return $this->hasMany(LoveMood::class, 'love_couple_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(LoveNote::class, 'love_couple_id');
    }

    public function emailDispatches(): HasMany
    {
        return $this->hasMany(LoveEmailDispatch::class, 'love_couple_id');
    }

    public function isMember(User $user): bool
    {
        return (int) $this->partner_one_user_id === (int) $user->id
            || ($this->partner_two_user_id !== null && (int) $this->partner_two_user_id === (int) $user->id);
    }

    public function slotForUser(User $user): int
    {
        if ($this->partner_two_user_id !== null && (int) $this->partner_two_user_id === (int) $user->id) {
            return 2;
        }

        return 1;
    }

    public function isPaired(): bool
    {
        return $this->invite_status === self::STATUS_PAIRED && $this->partner_two_user_id !== null;
    }
}

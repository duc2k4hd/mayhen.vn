<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeddingSlideshow extends Model
{
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'user_id',
        'template_key',
        'title',
        'is_published',
        'music_url',
        'music_volume',
        'loop_mode',
        'slide_duration_ms',
        'transition_style',
        'theme_config',
        'slides_json',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'invitation_id' => 'integer',
            'user_id' => 'integer',
            'is_published' => 'boolean',
            'music_volume' => 'integer',
            'loop_mode' => 'boolean',
            'slide_duration_ms' => 'integer',
            'theme_config' => 'array',
            'slides_json' => 'array',
            'view_count' => 'integer',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

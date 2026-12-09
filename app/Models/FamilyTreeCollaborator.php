<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FamilyTreeCollaborator extends Model
{
    public const PERMISSION_VIEW = 'view';

    public const PERMISSION_EDIT = 'edit';

    public const ALLOWED_PERMISSIONS = [
        self::PERMISSION_VIEW,
        self::PERMISSION_EDIT,
    ];

    protected $fillable = [
        'family_tree_id',
        'user_id',
        'invited_email',
        'invited_phone',
        'relation_note',
        'permission',
        'invited_by',
    ];

    public function familyTree(): BelongsTo
    {
        return $this->belongsTo(FamilyTree::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * @return array<string, mixed>
     */
    public function toApiPayload(): array
    {
        $linkedUser = $this->relationLoaded('user') ? $this->user : null;

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $linkedUser?->name ?: '',
            'email' => $this->invited_email,
            'phone' => $linkedUser?->phone ?: ($this->invited_phone ?? ''),
            'avatar' => $linkedUser?->avatar ?: '',
            'relation_note' => $this->relation_note ?? '',
            'permission' => $this->permission === self::PERMISSION_EDIT ? self::PERMISSION_EDIT : self::PERMISSION_VIEW,
            'is_registered' => $linkedUser !== null,
            'created_at_label' => $this->created_at?->format('d/m/Y') ?? '',
        ];
    }
}

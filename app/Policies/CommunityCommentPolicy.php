<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CommunityPostComment;
use App\Models\User;

class CommunityCommentPolicy
{
    public function delete(User $user, CommunityPostComment $comment): bool
    {
        if ($user->isLocked()) {
            return false;
        }

        if ($user->isAdmin() || $user->id === $comment->user_id) {
            return true;
        }

        return $comment->post !== null && $user->id === $comment->post->user_id;
    }
}

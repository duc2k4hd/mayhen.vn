<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\MetaverseEvent;
use App\Models\User;
use App\Services\FeatureAccess;
use App\Services\PlanAccessService;

class MetaverseEventPolicy
{
    public function __construct(protected PlanAccessService $planAccess) {}

    public function createForInvitation(User $user, Invitation $invitation): bool
    {
        if (! $this->ownsInvitation($user, $invitation)) {
            return false;
        }

        return app(FeatureAccess::class)->allows($user, 'metaverse', $invitation);
    }

    public function manage(User $user, MetaverseEvent $event): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) $event->owner_user_id === (int) $user->id) {
            return true;
        }

        return $event->wedding && (int) $event->wedding->user_id === (int) $user->id;
    }

    public function preview(User $user, MetaverseEvent $event): bool
    {
        return $this->manage($user, $event);
    }

    protected function ownsInvitation(User $user, Invitation $invitation): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) ($invitation->owner_user_id ?? 0) === (int) $user->id) {
            return true;
        }

        return $invitation->wedding && (int) $invitation->wedding->user_id === (int) $user->id;
    }
}

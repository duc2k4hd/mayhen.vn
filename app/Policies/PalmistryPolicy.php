<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PalmistryRequest;
use App\Models\User;

class PalmistryPolicy
{
    public function view(User $user, PalmistryRequest $request): bool
    {
        return $user->id === $request->user_id || $user->isAdmin();
    }

    public function retry(User $user, PalmistryRequest $request): bool
    {
        return $user->id === $request->user_id;
    }

    public function delete(User $user, PalmistryRequest $request): bool
    {
        return $user->id === $request->user_id || $user->isAdmin();
    }
}

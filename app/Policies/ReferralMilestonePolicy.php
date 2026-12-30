<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ReferralMilestone;

class ReferralMilestonePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            && (bool) $user->is_active;
    }

    public function view(User $user, ReferralMilestone $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ReferralMilestone $record): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ReferralMilestone $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, ReferralMilestone $record): bool
    {
        return false;
    }

    public function restore(User $user, ReferralMilestone $record): bool
    {
        return false;
    }

    public function forceDelete(User $user, ReferralMilestone $record): bool
    {
        return false;
    }
}

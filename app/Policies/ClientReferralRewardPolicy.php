<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ClientReferralReward;

class ClientReferralRewardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            && (bool) $user->is_active;
    }

    public function view(User $user, ClientReferralReward $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ClientReferralReward $record): bool
    {
        return false;
    }

    public function delete(User $user, ClientReferralReward $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, ClientReferralReward $record): bool
    {
        return false;
    }

    public function restore(User $user, ClientReferralReward $record): bool
    {
        return false;
    }

    public function forceDelete(User $user, ClientReferralReward $record): bool
    {
        return false;
    }
}

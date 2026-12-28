<?php

namespace App\Policies;

use App\Models\User;
use App\Models\SubscriptionPlan;

class SubscriptionPlanPolicy
{
    private function isAdmin(User $user): bool
    {
        return $user->role === 'admin'
            && (bool) $user->is_active;
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(
        User $user,
        SubscriptionPlan $plan
    ): bool {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(
        User $user,
        SubscriptionPlan $plan
    ): bool {
        return $this->isAdmin($user);
    }

    public function delete(
        User $user,
        SubscriptionPlan $plan
    ): bool {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}

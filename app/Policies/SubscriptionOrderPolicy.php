<?php

namespace App\Policies;

use App\Models\SubscriptionOrder;
use App\Models\User;

class SubscriptionOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            && (bool) $user->is_active;
    }

    public function view(User $user, SubscriptionOrder $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, SubscriptionOrder $record): bool
    {
        return false;
    }

    public function delete(User $user, SubscriptionOrder $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, SubscriptionOrder $record): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, SubscriptionOrder $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, SubscriptionOrder $record): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}

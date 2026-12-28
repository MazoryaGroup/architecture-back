<?php

namespace App\Policies;

use App\Models\ClientSubscription;
use App\Models\User;

class ClientSubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            && (bool) $user->is_active;
    }

    public function view(User $user, ClientSubscription $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ClientSubscription $record): bool
    {
        return false;
    }

    public function delete(User $user, ClientSubscription $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, ClientSubscription $record): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, ClientSubscription $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, ClientSubscription $record): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}

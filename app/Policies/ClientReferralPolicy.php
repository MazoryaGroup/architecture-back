<?php

namespace App\Policies;

use App\Models\ClientReferral;
use App\Models\User;

class ClientReferralPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin' && (bool) $user->is_active;
    }

    public function view(User $user, ClientReferral $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool { return false; }
    public function update(User $user, ClientReferral $record): bool { return false; }
    public function delete(User $user, ClientReferral $record): bool { return false; }
    public function deleteAny(User $user): bool { return false; }
    public function restore(User $user, ClientReferral $record): bool { return false; }
    public function restoreAny(User $user): bool { return false; }
    public function forceDelete(User $user, ClientReferral $record): bool { return false; }
    public function forceDeleteAny(User $user): bool { return false; }
}

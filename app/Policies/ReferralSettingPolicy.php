<?php

namespace App\Policies;

use App\Models\ReferralSetting;
use App\Models\User;

class ReferralSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin' && (bool) $user->is_active;
    }

    public function view(User $user, ReferralSetting $record): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ReferralSetting $record): bool
    {
        return $this->viewAny($user)
            && (int) $record->id === ReferralSetting::SETTINGS_ID;
    }

    public function create(User $user): bool { return false; }
    public function delete(User $user, ReferralSetting $record): bool { return false; }
    public function deleteAny(User $user): bool { return false; }
    public function restore(User $user, ReferralSetting $record): bool { return false; }
    public function restoreAny(User $user): bool { return false; }
    public function forceDelete(User $user, ReferralSetting $record): bool { return false; }
    public function forceDeleteAny(User $user): bool { return false; }
}

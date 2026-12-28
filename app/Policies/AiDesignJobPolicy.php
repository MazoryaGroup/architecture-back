<?php

namespace App\Policies;

use App\Models\AiDesignJob;
use App\Models\User;

class AiDesignJobPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            && (bool) $user->is_active;
    }

    public function view(User $user, AiDesignJob $job): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AiDesignJob $job): bool
    {
        return false;
    }

    public function delete(User $user, AiDesignJob $job): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, AiDesignJob $job): bool
    {
        return false;
    }

    public function forceDelete(User $user, AiDesignJob $job): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}

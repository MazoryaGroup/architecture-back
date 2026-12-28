<?php

namespace App\Policies;

use App\Models\AiDesignResult;
use App\Models\User;

class AiDesignResultPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin'
            && (bool) $user->is_active;
    }

    public function view(User $user, AiDesignResult $result): bool
    {
        return $this->viewAny($user)
            && $result->job?->status === 'completed';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AiDesignResult $result): bool
    {
        return false;
    }

    public function delete(User $user, AiDesignResult $result): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, AiDesignResult $result): bool
    {
        return false;
    }

    public function forceDelete(User $user, AiDesignResult $result): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}

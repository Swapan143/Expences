<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function view(User $user, User $account): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, User $account): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, User $account): bool
    {
        return $this->manage($user);
    }

    private function manage(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}

<?php

namespace App\Policies;

use App\Models\ExpenseCategory;
use App\Models\User;

class ExpenseCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manage($user);
    }

    public function view(User $user, ExpenseCategory $category): bool
    {
        return $this->manage($user);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, ExpenseCategory $category): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, ExpenseCategory $category): bool
    {
        return $this->manage($user);
    }

    private function manage(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}

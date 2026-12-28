<?php

namespace App\Policies;

use App\Models\Discussion;
use App\Models\User;

class DiscussionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Discussion $discussion): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function reply(User $user, Discussion $discussion): bool
    {
        return true;
    }

    public function delete(User $user, Discussion $discussion): bool
    {
        return $user->isSuperAdmin() || (int) $discussion->user_id === (int) $user->id;
    }
}

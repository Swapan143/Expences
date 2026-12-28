<?php

namespace App\Policies;

use App\Models\Meeting;
use App\Models\User;

class MeetingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, Meeting $meeting): bool
    {
        return $user->isSuperAdmin() || (int) $meeting->created_by === (int) $user->id;
    }
}

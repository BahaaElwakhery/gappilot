<?php

namespace App\Policies;

use App\Models\Scan;
use App\Models\User;

class ScanPolicy
{
    public function create(User $user, \App\Models\Project $project): bool
    {
        return $project->organization->memberships()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function view(User $user, Scan $scan): bool
    {
        return $scan->organization->memberships()
            ->where('user_id', $user->id)
            ->exists();
    }
}

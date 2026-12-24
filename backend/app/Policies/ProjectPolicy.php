<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $project->organization->memberships()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function create(User $user, \App\Models\Organization $organization): bool
    {
        return $organization->memberships()
            ->where('user_id', $user->id)
            ->whereIn('role', ['owner', 'admin'])
            ->exists();
    }
}

<?php

namespace App\Services\Organizations;

use App\Models\Organization;
use App\Models\OrganizationMembership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateOrganization
{
    public function handle(User $owner, string $name): Organization
    {
        return DB::transaction(function () use ($owner, $name) {
            $organization = new Organization();

            $organization->name = $name;
            $organization->slug = Str::slug($name).'-'.Str::lower(Str::random(10));
            $organization->owner()->associate($owner);
            $organization->save();

            $membership = new OrganizationMembership();
            $membership->role = OrganizationMembership::OWNER;
            $membership->user()->associate($owner);
            $membership->organization()->associate($organization);
            $membership->save();

            return $organization;
        });
    }
}

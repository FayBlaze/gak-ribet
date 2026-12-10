<?php

namespace App\Policies;

use App\Models\Building;
use App\Models\User;

class BuildingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isBuildingAdmin();
    }

    public function view(User $user, Building $building): bool
    {
        return $user->isSuperAdmin() || $user->managesBuilding($building->id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Building $building): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, Building $building): bool
    {
        return $user->isSuperAdmin();
    }

    public function assignAdmins(User $user, Building $building): bool
    {
        return $user->isSuperAdmin();
    }
}
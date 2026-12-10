<?php

namespace App\Policies;

use App\Models\Building;
use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isBuildingAdmin();
    }

    public function create(User $user, ?Building $building = null): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($building) {
            return $user->managesBuilding($building->id);
        }

        return $user->isBuildingAdmin();
    }

    public function update(User $user, Room $room): bool
    {
        return $user->managesBuilding($room->building_id);
    }

    public function delete(User $user, Room $room): bool
    {
        return $user->managesBuilding($room->building_id);
    }
}
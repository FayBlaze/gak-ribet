<?php

namespace App\Policies;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function view(User $user, Reservation $reservation): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($user->isBuildingAdmin()) {
            return $user->managesBuilding($reservation->building_id);
        }

        return $user->isOrganizationUser()
            && $user->organization_id !== null
            && $user->organization_id === $reservation->organization_id;
    }

    public function create(User $user): bool
    {
        return $user->isOrganizationUser()
            && $user->is_active
            && $user->organization !== null
            && $user->organization->isVerified();
    }

    public function decide(User $user, Reservation $reservation): bool
    {
        if ($reservation->status !== ReservationStatus::PENDING) {
            return false;
        }

        return $user->managesBuilding($reservation->building_id);
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        if ($reservation->status !== ReservationStatus::PENDING) {
            return false;
        }

        return $user->isOrganizationUser()
            && $user->organization_id === $reservation->organization_id;
    }
}
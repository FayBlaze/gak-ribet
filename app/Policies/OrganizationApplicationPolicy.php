<?php

namespace App\Policies;

use App\Models\OrganizationApplication;
use App\Models\User;

class OrganizationApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function review(User $user, OrganizationApplication $application): bool
    {
        return $user->isSuperAdmin();
    }
}
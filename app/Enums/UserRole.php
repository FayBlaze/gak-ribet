<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case BUILDING_ADMIN = 'building_admin';
    case ORGANIZATION_USER = 'organization_user';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::BUILDING_ADMIN => 'Building Admin',
            self::ORGANIZATION_USER => 'Organization User',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'super-admin.dashboard',
            self::BUILDING_ADMIN => 'building-admin.dashboard',
            self::ORGANIZATION_USER => 'organization.dashboard',
        };
    }
}
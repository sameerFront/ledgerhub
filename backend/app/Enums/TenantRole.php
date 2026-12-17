<?php

namespace App\Enums;

/**
 * Role of a user inside one company (tenant_user.role). The role → permission
 * matrix lives in code, so it's versioned and needs no seeding or cache.
 */
enum TenantRole: string
{
    case Owner = 'owner';
    case Accountant = 'accountant';
    case Viewer = 'viewer';

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => Permission::cases(),
            self::Accountant => [
                Permission::DashboardView,
                Permission::ActivityView,
            ],
            self::Viewer => [
                Permission::DashboardView,
            ],
        };
    }

    public function allows(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }
}

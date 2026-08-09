<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Permissions grouped by the clinic resource they guard.
     */
    private const PERMISSIONS = [
        'clinics' => ['view', 'create', 'update', 'delete', 'manage-settings', 'manage-status'],
        'doctors' => ['view', 'create', 'update', 'delete'],
        'patients' => ['view', 'create', 'update', 'delete'],
        'appointments' => ['view', 'create', 'update', 'cancel'],
        'users' => ['view', 'create', 'update', 'delete', 'assign-roles'],
        'settings' => ['view', 'update'],
    ];

    /**
     * Role => permission wildcards. 'resource.*' expands to every action for that resource.
     */
    private const ROLES = [
        'global_admin' => ['*'],
        'admin' => ['*'],
        'practice_owner' => [
            'clinics.view', 'clinics.update', 'clinics.manage-settings',
            'doctors.*',
            'patients.view',
            'appointments.*',
            'users.view',
        ],
        'clinic-manager' => [
            'clinics.view', 'clinics.update',
            'doctors.*',
            'patients.*',
            'appointments.*',
            'users.view',
        ],
        'doctor' => [
            'doctors.view',
            'patients.view',
            'appointments.view', 'appointments.update', 'appointments.cancel',
        ],
        'receptionist' => [
            'doctors.view',
            'patients.*',
            'appointments.*',
        ],
        'patient' => [
            'appointments.view', 'appointments.create', 'appointments.cancel',
        ],
    ];

    public function run(): void
    {
        Cache::forget('spatie.permission.cache');

        $permissions = [];
        foreach (self::PERMISSIONS as $resource => $actions) {
            foreach ($actions as $action) {
                $permissions[] = "{$resource}.{$action}";
            }
        }

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        foreach (self::ROLES as $roleName => $grants) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);

            if ($grants === ['*']) {
                $role->syncPermissions($permissions);

                continue;
            }

            $resolved = collect($grants)->flatMap(function (string $grant) use ($permissions) {
                if (str_ends_with($grant, '.*')) {
                    $resource = substr($grant, 0, -2);

                    return collect($permissions)->filter(
                        fn (string $permission) => str_starts_with($permission, "{$resource}.")
                    );
                }

                return [$grant];
            })->unique()->values()->all();

            $role->syncPermissions($resolved);
        }
    }
}

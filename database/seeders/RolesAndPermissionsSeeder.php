<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const string OWNER_ROLE = 'Owner/Super Administrator';

    /**
     * Seed default roles and baseline module permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $modules = ['identity', 'settings', 'customers', 'marketing', 'cms', 'reporting'];

        $actions = ['view', 'create', 'update', 'delete', 'approve', 'manage', 'export'];

        $permissions = collect($modules)
            ->flatMap(fn (string $module): array => collect($actions)
                ->map(fn (string $action): string => sprintf('%s.%s', $module, $action))
                ->all())
            ->merge([
                'users.assign_roles',
                'roles.manage',
                'audit.view',
                'approvals.manage',
                'sessions.revoke',
            ])
            ->unique()
            ->values();

        $permissions->each(fn (string $permission): Permission => Permission::firstOrCreate([
            'name' => $permission,
            'guard_name' => 'web',
        ]));

        $allPermissionNames = Permission::query()->pluck('name')->values();

        $roles = [
            self::OWNER_ROLE => [
                'all' => true,
            ],
            'Administrator' => [
                'all' => true,
            ],
            'Customer Service' => [
                'prefixes' => ['customers.'],
                'actions' => ['view', 'create', 'update'],
            ],
            'Marketing/Content Editor' => [
                'prefixes' => ['marketing.', 'cms.'],
                'actions' => ['view', 'create', 'update', 'approve', 'export'],
            ],
        ];

        foreach ($roles as $roleName => $ruleSet) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            if (Arr::get($ruleSet, 'all', false) === true) {
                $role->syncPermissions($allPermissionNames);

                continue;
            }

            $allowed = $allPermissionNames->filter(function (string $permissionName) use ($ruleSet): bool {
                $prefixes = Arr::get($ruleSet, 'prefixes', []);
                $actions = Arr::get($ruleSet, 'actions', []);

                return collect($prefixes)->contains(function (string $prefix) use ($permissionName, $actions): bool {
                    if (! Str::startsWith($permissionName, $prefix)) {
                        return false;
                    }

                    return collect($actions)->contains(function (string $action) use ($permissionName): bool {
                        return Str::endsWith($permissionName, '.'.$action);
                    });
                });
            })->values();

            $role->syncPermissions($allowed);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application roles and their assigned permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $rolesWithPermissions = [
            'HR' => [
                'ViewAny:ContributionMatrix',
                'View:ContributionMatrix',
                'Create:ContributionMatrix',
                'Update:ContributionMatrix',
                'Delete:ContributionMatrix',
                'DeleteAny:ContributionMatrix',
                'ViewAny:Ddo',
                'View:Ddo',
                'Create:Ddo',
                'Update:Ddo',
                'Delete:Ddo',
                'DeleteAny:Ddo',
                'ViewAny:Employee',
                'View:Employee',
                'Create:Employee',
                'Update:Employee',
                'Delete:Employee',
                'DeleteAny:Employee',
                'ViewAny:User',
                'View:User',
                'Create:User',
                'Update:User',
                'Delete:User',
                'DeleteAny:User',
                'View:LatestDdosWidget',
                'View:WelcomeWidget',
            ],
            'DDO' => [
                'ViewAny:ContributionMatrix',
                'View:ContributionMatrix',
                'Create:ContributionMatrix',
                'Update:ContributionMatrix',
                'ViewAny:Employee',
                'View:Employee',
                'Create:Employee',
                'Update:Employee',
                'Delete:Employee',
                'DeleteAny:Employee',
                'ViewAny:EmployeeContribution',
                'View:EmployeeContribution',
                'Create:EmployeeContribution',
                'Update:EmployeeContribution',
                'View:DdoStatsOverviewWidget',
                'View:LatestDdosWidget',
                'View:MonthlyContributionChartWidget',
                'View:WelcomeWidget',
            ],
        ];

        foreach ($rolesWithPermissions as $roleName => $permissions) {
            $role = Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            foreach ($permissions as $permission) {
                Permission::firstOrCreate([
                    'name' => $permission,
                    'guard_name' => 'web',
                ]);
            }

            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

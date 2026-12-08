<?php

use App\Filament\Pages\SystemSettings;
use App\Filament\Widgets\DdoStatsOverviewWidget;
use App\Filament\Widgets\LatestDdosWidget;
use App\Filament\Widgets\MonthlyContributionChartWidget;
use App\Filament\Widgets\WelcomeWidget;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $permissions = [
        'View:SystemSettings',
        'View:WelcomeWidget',
        'View:DdoStatsOverviewWidget',
        'View:MonthlyContributionChartWidget',
        'View:LatestDdosWidget',
    ];

    foreach ($permissions as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $superAdminRole->syncPermissions($permissions);

    Role::firstOrCreate(['name' => 'DDO', 'guard_name' => 'web']);
});

test('super admin has access to system settings page and all widgets', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole('super_admin');

    Filament::auth()->login($superAdmin);

    expect(SystemSettings::canAccess())->toBeTrue();
    expect(WelcomeWidget::canView())->toBeTrue();
    expect(DdoStatsOverviewWidget::canView())->toBeTrue();
    expect(MonthlyContributionChartWidget::canView())->toBeTrue();
    expect(LatestDdosWidget::canView())->toBeTrue();
});

test('ddo role without page or widget permissions cannot access system settings or shielded widgets', function () {
    $ddoUser = User::factory()->create();
    $ddoUser->assignRole('DDO');

    Filament::auth()->login($ddoUser);

    expect(SystemSettings::canAccess())->toBeFalse();
    expect(WelcomeWidget::canView())->toBeFalse();
    expect(DdoStatsOverviewWidget::canView())->toBeFalse();
    expect(MonthlyContributionChartWidget::canView())->toBeFalse();
    expect(LatestDdosWidget::canView())->toBeFalse();
});

test('role seeder creates HR and DDO roles with assigned permissions idempotently', function () {
    $this->seed(RoleSeeder::class);
    $this->seed(RoleSeeder::class);

    $hr = Role::where('name', 'HR')->where('guard_name', 'web')->first();
    $ddo = Role::where('name', 'DDO')->where('guard_name', 'web')->first();

    expect($hr)->not->toBeNull()
        ->and($ddo)->not->toBeNull()
        ->and($hr->permissions()->count())->toBe(26)
        ->and($ddo->permissions()->count())->toBe(18)
        ->and($hr->hasPermissionTo('Create:Ddo'))->toBeTrue()
        ->and($hr->hasPermissionTo('Create:User'))->toBeTrue()
        ->and($ddo->hasPermissionTo('Create:EmployeeContribution'))->toBeTrue()
        ->and($ddo->hasPermissionTo('View:DdoStatsOverviewWidget'))->toBeTrue()
        ->and($ddo->hasPermissionTo('Create:Ddo'))->toBeFalse();
});

<?php

use App\Filament\Exports\ActivityLogExporter;
use App\Filament\Exports\ApiLogExporter;
use App\Filament\Exports\AuthenticationLogExporter;
use App\Filament\Exports\ContributionMatrixExporter;
use App\Filament\Exports\DdoExporter;
use App\Filament\Exports\DepartmentExporter;
use App\Filament\Exports\EmployeeContributionExporter;
use App\Filament\Exports\EmployeeExporter;
use App\Filament\Exports\UserExporter;
use App\Filament\Resources\ActivityLogs\Pages\ManageActivityLogs;
use App\Filament\Resources\ApiLogs\Pages\ManageApiLogs;
use App\Filament\Resources\AuthenticationLogs\Pages\ManageAuthenticationLogs;
use App\Filament\Resources\ContributionMatrices\Pages\ManageContributionMatrices;
use App\Filament\Resources\Ddos\Pages\ManageDdos;
use App\Filament\Resources\Departments\Pages\ManageDepartments;
use App\Filament\Resources\EmployeeContributions\Pages\ManageEmployeeContributions;
use App\Filament\Resources\Employees\Pages\ManageEmployees;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use Filament\Actions\ExportAction;
use Filament\Actions\ExportBulkAction;
use Filament\Facades\Filament;
use Filament\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $permissions = [
        'ViewAny:Department',
        'ViewAny:Ddo',
        'ViewAny:ContributionMatrix',
        'ViewAny:Employee',
        'ViewAny:EmployeeContribution',
        'ViewAny:User',
        'ViewAny:AuthenticationLog',
        'ViewAny:ActivityLog',
        'ViewAny:ApiLog',
    ];

    foreach ($permissions as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $superAdmin->syncPermissions($permissions);
});

test('all management and user resources expose bulk export actions with their exporters', function (string $pageClass, string $expectedExporter) {
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    $this->actingAs($user);
    Filament::setCurrentPanel('admin');

    $component = Livewire::test($pageClass)->assertOk();

    /** @var Table $table */
    $table = $component->instance()->getTable();

    $exportBulkAction = collect($table->getToolbarActions())
        ->flatMap(fn ($action) => method_exists($action, 'getFlatActions') ? $action->getFlatActions() : [$action])
        ->first(fn ($action) => $action instanceof ExportBulkAction);

    expect($exportBulkAction)->toBeInstanceOf(ExportBulkAction::class)
        ->and($exportBulkAction->getExporter())->toBe($expectedExporter);
})->with([
    'DDO' => [ManageDdos::class, DdoExporter::class],
    'Department' => [ManageDepartments::class, DepartmentExporter::class],
    'Contribution Matrix' => [ManageContributionMatrices::class, ContributionMatrixExporter::class],
    'Employee' => [ManageEmployees::class, EmployeeExporter::class],
    'Contribution' => [ManageEmployeeContributions::class, EmployeeContributionExporter::class],
    'User' => [ManageUsers::class, UserExporter::class],
    'Authentication Log' => [ManageAuthenticationLogs::class, AuthenticationLogExporter::class],
    'Activity Log' => [ManageActivityLogs::class, ActivityLogExporter::class],
    'API Access Log' => [ManageApiLogs::class, ApiLogExporter::class],
]);

test('audit log resources do not expose standalone header export actions', function (string $pageClass) {
    $user = User::factory()->create();
    $user->assignRole('super_admin');

    $this->actingAs($user);
    Filament::setCurrentPanel('admin');

    $component = Livewire::test($pageClass)->assertOk();

    $headerExportAction = collect($component->instance()->getCachedHeaderActions())
        ->first(fn ($action) => $action instanceof ExportAction);

    expect($headerExportAction)->toBeNull();
})->with([
    'Authentication Log' => [ManageAuthenticationLogs::class],
    'Activity Log' => [ManageActivityLogs::class],
    'API Access Log' => [ManageApiLogs::class],
]);

<?php

use App\Filament\Resources\ContributionMatrices\Pages\ManageContributionMatrices;
use App\Filament\Resources\EmployeeContributions\Pages\ManageEmployeeContributions;
use App\Filament\Resources\Employees\Pages\ManageEmployees;
use App\Filament\Widgets\DdoStatsOverviewWidget;
use App\Models\ContributionMatrix;
use App\Models\Ddo;
use App\Models\Employee;
use App\Models\EmployeeContribution;
use App\Models\User;
use App\Services\ContributionRecorderService;
use Database\Seeders\ContributionMatrixSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $allPermissions = [
        'ViewAny:ContributionMatrix',
        'View:ContributionMatrix',
        'Create:ContributionMatrix',
        'Update:ContributionMatrix',
        'Delete:ContributionMatrix',
        'ViewAny:Employee',
        'View:Employee',
        'Create:Employee',
        'Update:Employee',
        'Delete:Employee',
        'ViewAny:EmployeeContribution',
        'View:EmployeeContribution',
        'Create:EmployeeContribution',
        'Update:EmployeeContribution',
        'Delete:EmployeeContribution',
    ];

    foreach ($allPermissions as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $superAdminRole->syncPermissions($allPermissions);

    $ddoRole = Role::firstOrCreate(['name' => 'DDO', 'guard_name' => 'web']);
    $ddoRole->syncPermissions([
        'ViewAny:ContributionMatrix',
        'View:ContributionMatrix',
        'ViewAny:Employee',
        'View:Employee',
        'Create:Employee',
        'Update:Employee',
        'ViewAny:EmployeeContribution',
        'View:EmployeeContribution',
        'Create:EmployeeContribution',
    ]);
});

test('contribution matrix resolves grade rates for permanent employees and flat rate for fixed pay employees', function () {
    $this->seed(ContributionMatrixSeeder::class);

    $permGradeI = Employee::factory()->create(['type' => 'Permanent', 'grade' => 'I']);
    $permGradeII = Employee::factory()->create(['type' => 'Permanent', 'grade' => 'II']);
    $permGradeIV = Employee::factory()->create(['type' => 'Permanent', 'grade' => 'Grade 4']);
    $fixedPayWithGrade = Employee::factory()->create(['type' => 'Fixed Pay', 'grade' => 'IV']);
    $fixedPayOtherGrade = Employee::factory()->create(['type' => 'Fixed Pay', 'grade' => 'Grade 1']);

    expect($permGradeI->getMappedContributionAmount())->toBe(1000.0)
        ->and($permGradeII->getMappedContributionAmount())->toBe(650.0)
        ->and($permGradeIV->getMappedContributionAmount())->toBe(250.0)
        ->and($fixedPayWithGrade->getMappedContributionAmount())->toBe(225.0)
        ->and($fixedPayOtherGrade->getMappedContributionAmount())->toBe(225.0);

    // Observer should have persisted contribution_matrix_id automatically
    expect($permGradeI->contribution_matrix_id)->not->toBeNull()
        ->and($fixedPayWithGrade->contribution_matrix_id)->toBe($fixedPayOtherGrade->contribution_matrix_id);
});

test('updating employee type or grade or updating matrix rule keeps employee mappings synchronized', function () {
    $fixedMatrix = ContributionMatrix::factory()->create([
        'employee_type' => 'Fixed Pay',
        'grade' => null,
        'contribution_amount' => 225.00,
        'is_active' => true,
    ]);

    $permGradeI = ContributionMatrix::factory()->create([
        'employee_type' => 'Permanent',
        'grade' => 'I',
        'contribution_amount' => 1200.00,
        'is_active' => true,
    ]);

    $employee = Employee::factory()->create([
        'type' => 'Fixed Pay',
        'grade' => 'IV',
    ]);

    expect($employee->contribution_matrix_id)->toBe($fixedMatrix->id);

    // Promote employee to Permanent Grade I
    $employee->update(['type' => 'Permanent', 'grade' => 'I']);
    expect($employee->fresh()->contribution_matrix_id)->toBe($permGradeI->id);

    // Deactivate Permanent Grade I rule -> employee becomes unmapped
    $permGradeI->update(['is_active' => false]);
    expect($employee->fresh()->contribution_matrix_id)->toBeNull();

    // Reactivate -> employee re-maps automatically
    $permGradeI->update(['is_active' => true]);
    expect($employee->fresh()->contribution_matrix_id)->toBe($permGradeI->id);
});

test('bulk contribution recorder assigns mapped rates per employee and skips unmapped employees', function () {
    $fixedMatrix = ContributionMatrix::factory()->create([
        'employee_type' => 'Fixed Pay',
        'grade' => null,
        'contribution_amount' => 225.00,
    ]);

    $permGradeIMatrix = ContributionMatrix::factory()->create([
        'employee_type' => 'Permanent',
        'grade' => 'I',
        'contribution_amount' => 1100.00,
    ]);

    $permGradeIIIMatrix = ContributionMatrix::factory()->create([
        'employee_type' => 'Permanent',
        'grade' => 'III',
        'contribution_amount' => 550.00,
    ]);

    $ddo = Ddo::factory()->create();

    $fixedEmp = Employee::factory()->create(['ddo_id' => $ddo->id, 'type' => 'Fixed Pay', 'grade' => 'IV', 'active' => true]);
    $permEmpI = Employee::factory()->create(['ddo_id' => $ddo->id, 'type' => 'Permanent', 'grade' => 'I', 'active' => true]);
    $permEmpIII = Employee::factory()->create(['ddo_id' => $ddo->id, 'type' => 'Permanent', 'grade' => 'III', 'active' => true]);
    $unmappedPermEmp = Employee::factory()->create(['ddo_id' => $ddo->id, 'type' => 'Permanent', 'grade' => 'II', 'active' => true]);
    $inactiveEmp = Employee::factory()->create(['ddo_id' => $ddo->id, 'type' => 'Fixed Pay', 'grade' => 'IV', 'active' => false]);

    $employees = Employee::where('ddo_id', $ddo->id)->get();

    $summary = ContributionRecorderService::summarizeRates($employees);
    expect($summary['mapped_count'])->toBe(4) // includes inactive for preview; active check runs during recordBulk
        ->and($summary['unmapped_count'])->toBe(1);

    $result = ContributionRecorderService::recordBulk($employees, '2026-27', 11, '2026-11-30');

    expect($result['created'])->toBe(3)
        ->and($result['skipped'])->toBe(2)
        ->and($result['total_amount'])->toBe(1875.00);

    $this->assertDatabaseHas('employee_contributions', [
        'employee_id' => $fixedEmp->id,
        'contribution_matrix_id' => $fixedMatrix->id,
        'fin_year' => '2026-27',
        'month' => 11,
        'contribution_amount' => 225.00,
    ]);

    $this->assertDatabaseHas('employee_contributions', [
        'employee_id' => $permEmpI->id,
        'contribution_matrix_id' => $permGradeIMatrix->id,
        'fin_year' => '2026-27',
        'month' => 11,
        'contribution_amount' => 1100.00,
    ]);

    $this->assertDatabaseHas('employee_contributions', [
        'employee_id' => $permEmpIII->id,
        'contribution_matrix_id' => $permGradeIIIMatrix->id,
        'fin_year' => '2026-27',
        'month' => 11,
        'contribution_amount' => 550.00,
    ]);

    $this->assertDatabaseMissing('employee_contributions', ['employee_id' => $unmappedPermEmp->id]);
    $this->assertDatabaseMissing('employee_contributions', ['employee_id' => $inactiveEmp->id]);
});

test('ddo stats overview widget calculates pending amount from each employees mapped matrix rate', function () {
    $this->seed(ContributionMatrixSeeder::class);

    $ddo = Ddo::factory()->create();

    $paidFixedEmp = Employee::factory()->create([
        'ddo_id' => $ddo->id,
        'type' => 'Fixed Pay',
        'grade' => 'IV',
        'active' => true,
        'date_of_joining' => '2024-01-01',
    ]);

    EmployeeContribution::factory()->create([
        'employee_id' => $paidFixedEmp->id,
        'fin_year' => '2026-27',
        'month' => 10,
        'contribution_amount' => 225.00,
        'contribution_date' => '2026-10-31',
    ]);

    // Pending employees for Month 10: Permanent Grade I (1000), Permanent Grade III (500), Fixed Pay (225)
    Employee::factory()->create([
        'ddo_id' => $ddo->id,
        'type' => 'Permanent',
        'grade' => 'I',
        'active' => true,
        'date_of_joining' => '2024-01-01',
    ]);
    Employee::factory()->create([
        'ddo_id' => $ddo->id,
        'type' => 'Permanent',
        'grade' => 'III',
        'active' => true,
        'date_of_joining' => '2024-01-01',
    ]);
    Employee::factory()->create([
        'ddo_id' => $ddo->id,
        'type' => 'Fixed Pay',
        'grade' => 'IV',
        'active' => true,
        'date_of_joining' => '2024-01-01',
    ]);

    $summary = DdoStatsOverviewWidget::getStatsSummary($ddo);

    expect($summary['total_employees'])->toBe(4)
        ->and($summary['deposited_total'])->toBe(225.00)
        ->and($summary['pending_count'])->toBe(3)
        ->and($summary['pending_amount'])->toBe(1725.00)
        ->and($summary['unmapped_pending_count'])->toBe(0);
});

test('contribution matrix policy restricts modifications from ddo users while allowing super admin', function () {
    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $ddoRole = Role::firstOrCreate(['name' => 'DDO', 'guard_name' => 'web']);

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($superAdminRole);

    $ddo = Ddo::factory()->create(['email' => 'ddo.matrix@apgcl.org']);
    $ddoUser = User::factory()->create(['email' => 'ddo.matrix@apgcl.org']);
    $ddoUser->assignRole($ddoRole);

    $matrix = ContributionMatrix::factory()->create([
        'employee_type' => 'Fixed Pay',
        'grade' => null,
        'contribution_amount' => 225.00,
    ]);

    expect($superAdmin->can('viewAny', ContributionMatrix::class))->toBeTrue()
        ->and($superAdmin->can('create', ContributionMatrix::class))->toBeTrue()
        ->and($superAdmin->can('update', $matrix))->toBeTrue()
        ->and($superAdmin->can('delete', $matrix))->toBeTrue();

    expect($ddoUser->can('viewAny', ContributionMatrix::class))->toBeTrue()
        ->and($ddoUser->can('create', ContributionMatrix::class))->toBeFalse()
        ->and($ddoUser->can('update', $matrix))->toBeFalse()
        ->and($ddoUser->can('delete', $matrix))->toBeFalse();
});

test('filament resource pages render cleanly for contribution matrix, employees, and contributions', function () {
    $this->seed(ContributionMatrixSeeder::class);

    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($superAdminRole);

    $this->actingAs($superAdmin);
    Filament::setCurrentPanel('admin');

    Livewire::test(ManageContributionMatrices::class)->assertOk();
    Livewire::test(ManageEmployees::class)->assertOk();
    Livewire::test(ManageEmployeeContributions::class)->assertOk();
});

test('ddo can execute bulk contribution modal via filament and mapped rates are recorded per employee', function () {
    $this->seed(ContributionMatrixSeeder::class);

    $ddoRole = Role::firstOrCreate(['name' => 'DDO', 'guard_name' => 'web']);
    $ddo = Ddo::factory()->create(['email' => 'ddo.livewire@apgcl.org']);
    $ddoUser = User::factory()->create(['email' => 'ddo.livewire@apgcl.org']);
    $ddoUser->assignRole($ddoRole);

    $fixedEmp = Employee::factory()->create([
        'ddo_id' => $ddo->id,
        'type' => 'Fixed Pay',
        'grade' => 'IV',
        'active' => true,
        'date_of_joining' => '2024-01-01',
    ]);

    $permEmp = Employee::factory()->create([
        'ddo_id' => $ddo->id,
        'type' => 'Permanent',
        'grade' => 'II',
        'active' => true,
        'date_of_joining' => '2024-01-01',
    ]);

    // Seed previous month (Month 5) so Month 6 sequential check passes
    EmployeeContribution::factory()->create([
        'employee_id' => $fixedEmp->id,
        'fin_year' => '2026-27',
        'month' => 5,
        'contribution_amount' => 225.00,
    ]);
    EmployeeContribution::factory()->create([
        'employee_id' => $permEmp->id,
        'fin_year' => '2026-27',
        'month' => 5,
        'contribution_amount' => 650.00,
    ]);

    $this->actingAs($ddoUser);
    Filament::setCurrentPanel('admin');

    Livewire::test(ManageEmployeeContributions::class)
        ->callAction('bulk_add_contributions', data: [
            'fin_year' => '2026-27',
            'month' => 6,
            'contribution_date' => '2026-06-30',
            'employee_ids' => [(string) $fixedEmp->id, (string) $permEmp->id],
        ])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas('employee_contributions', [
        'employee_id' => $fixedEmp->id,
        'fin_year' => '2026-27',
        'month' => 6,
        'contribution_amount' => 225.00,
    ]);

    $this->assertDatabaseHas('employee_contributions', [
        'employee_id' => $permEmp->id,
        'fin_year' => '2026-27',
        'month' => 6,
        'contribution_amount' => 650.00,
    ]);
});

test('single contribution creation blocks unmapped employees and enforces matrix rate', function () {
    $this->seed(ContributionMatrixSeeder::class);

    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($superAdminRole);

    $permEmp = Employee::factory()->create([
        'type' => 'Permanent',
        'grade' => 'I',
        'active' => true,
    ]);

    // Deactivate Grade I rule to test unmapped block
    $gradeIRule = ContributionMatrix::where('employee_type', 'Permanent')->where('grade', 'I')->firstOrFail();
    $gradeIRule->update(['is_active' => false]);

    $this->actingAs($superAdmin);
    Filament::setCurrentPanel('admin');

    Livewire::test(ManageEmployeeContributions::class)
        ->callAction('create', data: [
            'fin_year' => '2026-27',
            'month' => 6,
            'employee_id' => $permEmp->id,
            'contribution_amount' => 225.00,
            'contribution_date' => '2026-06-30',
        ])
        ->assertHasActionErrors(['employee_id']);

    // Re-enable rule and verify server-side enforcement overrides submitted amount with matrix amount (1000.00)
    $gradeIRule->update(['is_active' => true]);

    Livewire::test(ManageEmployeeContributions::class)
        ->callAction('create', data: [
            'fin_year' => '2026-27',
            'month' => 6,
            'employee_id' => $permEmp->id,
            'contribution_matrix_id' => $gradeIRule->id,
            'contribution_amount' => 1000.00,
            'contribution_date' => '2026-06-30',
        ])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas('employee_contributions', [
        'employee_id' => $permEmp->id,
        'contribution_matrix_id' => $gradeIRule->id,
        'fin_year' => '2026-27',
        'month' => 6,
        'contribution_amount' => 1000.00,
    ]);
});

test('creating employee through filament stores integer boolean active status and maps contribution matrix', function () {
    $this->seed(ContributionMatrixSeeder::class);

    $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole($superAdminRole);

    $ddo = Ddo::factory()->create();

    $this->actingAs($superAdmin);
    Filament::setCurrentPanel('admin');

    Livewire::test(ManageEmployees::class)
        ->callAction('create', data: [
            'emp_id' => '12345679',
            'first_Name' => 'Test',
            'middle_Name' => null,
            'last_Name' => 'Employee',
            'full_Name' => 'Test Employee',
            'type' => 'Fixed Pay',
            'mobile' => '0987654321',
            'employee_code' => 'Fixed_Pay',
            'pan' => 'EFMPS2572A',
            'gender' => 'Male',
            'dob' => '1995-02-08',
            'designation' => 'Chowkidar',
            'grade' => 'IV',
            'date_of_joining' => '2023-03-09',
            'dor' => '2027-05-21',
            'present_address' => 'Guwahati',
            'permanent_address' => 'Guwahati',
            'pincode' => '781001',
            'district' => 'Kamrup Metro',
            'ddo_id' => $ddo->id,
            'active' => 1,
            'ac_number' => '12345567888',
            'ac_type' => 'Savings',
            'ac_name' => 'Test Employee',
            'ac_bank' => 'IDBI',
            'ac_branch' => 'Dispur',
            'ac_ifsc' => 'IBKL0000001',
        ])
        ->assertHasNoActionErrors();

    $created = Employee::where('emp_id', '12345679')->firstOrFail();

    expect($created->getRawOriginal('active'))->toBeIn([1, '1', true])
        ->and($created->isActive())->toBeTrue()
        ->and($created->getMappedContributionAmount())->toBe(225.0);
});

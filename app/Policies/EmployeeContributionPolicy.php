<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\EmployeeContribution;
use Illuminate\Auth\Access\HandlesAuthorization;

class EmployeeContributionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EmployeeContribution');
    }

    public function view(AuthUser $authUser, EmployeeContribution $employeeContribution): bool
    {
        return $authUser->can('View:EmployeeContribution');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EmployeeContribution');
    }

    public function update(AuthUser $authUser, EmployeeContribution $employeeContribution): bool
    {
        return $authUser->can('Update:EmployeeContribution');
    }

    public function delete(AuthUser $authUser, EmployeeContribution $employeeContribution): bool
    {
        return $authUser->can('Delete:EmployeeContribution');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EmployeeContribution');
    }

    public function restore(AuthUser $authUser, EmployeeContribution $employeeContribution): bool
    {
        return $authUser->can('Restore:EmployeeContribution');
    }

    public function forceDelete(AuthUser $authUser, EmployeeContribution $employeeContribution): bool
    {
        return $authUser->can('ForceDelete:EmployeeContribution');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EmployeeContribution');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EmployeeContribution');
    }

    public function replicate(AuthUser $authUser, EmployeeContribution $employeeContribution): bool
    {
        return $authUser->can('Replicate:EmployeeContribution');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EmployeeContribution');
    }

}
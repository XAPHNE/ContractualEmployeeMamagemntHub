<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ContributionMatrix;
use Illuminate\Auth\Access\HandlesAuthorization;

class ContributionMatrixPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ContributionMatrix');
    }

    public function view(AuthUser $authUser, ContributionMatrix $contributionMatrix): bool
    {
        return $authUser->can('View:ContributionMatrix');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ContributionMatrix');
    }

    public function update(AuthUser $authUser, ContributionMatrix $contributionMatrix): bool
    {
        return $authUser->can('Update:ContributionMatrix');
    }

    public function delete(AuthUser $authUser, ContributionMatrix $contributionMatrix): bool
    {
        return $authUser->can('Delete:ContributionMatrix');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ContributionMatrix');
    }

    public function restore(AuthUser $authUser, ContributionMatrix $contributionMatrix): bool
    {
        return $authUser->can('Restore:ContributionMatrix');
    }

    public function forceDelete(AuthUser $authUser, ContributionMatrix $contributionMatrix): bool
    {
        return $authUser->can('ForceDelete:ContributionMatrix');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ContributionMatrix');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ContributionMatrix');
    }

    public function replicate(AuthUser $authUser, ContributionMatrix $contributionMatrix): bool
    {
        return $authUser->can('Replicate:ContributionMatrix');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ContributionMatrix');
    }

}
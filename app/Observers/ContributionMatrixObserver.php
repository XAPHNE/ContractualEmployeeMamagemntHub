<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\ContributionMatrix;
use Illuminate\Support\Facades\Auth;

class ContributionMatrixObserver
{
    public function creating(ContributionMatrix $matrix): void
    {
        if ($matrix->employee_type === 'Fixed Pay' && blank($matrix->grade)) {
            $matrix->grade = null;
        }

        if (Auth::check()) {
            $matrix->created_by ??= Auth::id();
            $matrix->updated_by ??= Auth::id();
        }
    }

    public function created(ContributionMatrix $matrix): void
    {
        ContributionMatrix::syncEmployeesForType($matrix->employee_type);
        ActivityLog::log("Created contribution matrix '{$matrix->displayLabel()}'", $matrix);
    }

    public function updating(ContributionMatrix $matrix): void
    {
        if ($matrix->employee_type === 'Fixed Pay' && blank($matrix->grade)) {
            $matrix->grade = null;
        }

        if (Auth::check()) {
            $matrix->updated_by = Auth::id();
        }
    }

    public function updated(ContributionMatrix $matrix): void
    {
        $dirty = $matrix->getDirty();
        unset($dirty['updated_at']);

        if ($matrix->wasChanged(['employee_type', 'grade', 'is_active'])) {
            $originalType = $matrix->getOriginal('employee_type');
            if ($originalType && strcasecmp($originalType, $matrix->employee_type) !== 0) {
                ContributionMatrix::syncEmployeesForType($originalType);
            }
            ContributionMatrix::syncEmployeesForType($matrix->employee_type);
        }

        if (! empty($dirty)) {
            ActivityLog::log("Updated contribution matrix '{$matrix->displayLabel()}'", $matrix, ['changes' => $dirty]);
        }
    }

    public function deleting(ContributionMatrix $matrix): void
    {
        if (Auth::check() && ! $matrix->isForceDeleting()) {
            $matrix->deleted_by = Auth::id();
            $matrix->saveQuietly();
        }

        ActivityLog::log("Deleted contribution matrix '{$matrix->displayLabel()}'", $matrix);
    }

    public function deleted(ContributionMatrix $matrix): void
    {
        ContributionMatrix::syncEmployeesForType($matrix->employee_type);
    }

    public function restored(ContributionMatrix $matrix): void
    {
        $matrix->deleted_by = null;
        $matrix->saveQuietly();
        ContributionMatrix::syncEmployeesForType($matrix->employee_type);
        ActivityLog::log("Restored contribution matrix '{$matrix->displayLabel()}'", $matrix);
    }
}


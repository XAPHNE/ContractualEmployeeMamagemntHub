<?php

namespace App\Models;

use App\Observers\ContributionMatrixObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy([ContributionMatrixObserver::class])]
class ContributionMatrix extends Model
{
    use HasFactory, SoftDeletes;

    public const EMPLOYEE_TYPES = [
        'Permanent' => 'Permanent',
        'Fixed Pay' => 'Fixed Pay',
    ];

    public const GRADES = [
        'I' => 'Grade I',
        'II' => 'Grade II',
        'III' => 'Grade III',
        'IV' => 'Grade IV',
    ];

    protected $fillable = [
        'employee_type',
        'grade',
        'contribution_amount',
        'description',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'contribution_amount' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public static function normalizeGrade(?string $grade): ?string
    {
        $trimmed = trim((string) $grade);
        if ($trimmed === '') {
            return null;
        }

        return match (strtoupper(preg_replace('/[\s_-]+/', ' ', $trimmed))) {
            'I', '1', 'GRADE I', 'GRADE 1' => 'I',
            'II', '2', 'GRADE II', 'GRADE 2' => 'II',
            'III', '3', 'GRADE III', 'GRADE 3' => 'III',
            'IV', '4', 'GRADE IV', 'GRADE 4' => 'IV',
            default => $trimmed,
        };
    }

    /**
     * Resolve the active contribution matrix rule for an employee type and grade.
     *
     * Prefers an exact grade match for the employee type, then falls back to a
     * flat-rate rule (where grade is null/empty) for that employee type.
     */
    public static function resolveFor(?string $employeeType, ?string $grade = null): ?self
    {
        $type = trim((string) $employeeType);
        if ($type === '') {
            return null;
        }

        $rules = static::query()
            ->active()
            ->whereRaw('LOWER(employee_type) = ?', [strtolower($type)])
            ->get();

        if ($rules->isEmpty()) {
            return null;
        }

        $trimmedGrade = trim((string) $grade);
        $normalizedGrade = static::normalizeGrade($grade);

        if ($trimmedGrade !== '') {
            $gradeMatch = $rules->first(function (self $rule) use ($trimmedGrade, $normalizedGrade) {
                $ruleGrade = trim((string) $rule->grade);
                if ($ruleGrade === '') {
                    return false;
                }

                if (strcasecmp($ruleGrade, $trimmedGrade) === 0) {
                    return true;
                }

                return $normalizedGrade !== null
                    && strcasecmp((string) static::normalizeGrade($ruleGrade), $normalizedGrade) === 0;
            });

            if ($gradeMatch) {
                return $gradeMatch;
            }
        }

        // Flat-rate fallback (e.g. Fixed Pay applies a single rate regardless of grade)
        return $rules->first(fn (self $rule) => blank($rule->grade));
    }

    public static function resolveForEmployee(Employee $employee): ?self
    {
        return static::resolveFor($employee->type, $employee->grade);
    }

    /**
     * Re-sync contribution_matrix_id on all matching employees without firing Employee observers.
     */
    public static function syncEmployeesForType(?string $employeeType = null): int
    {
        $updated = 0;

        Employee::query()
            ->when(filled($employeeType), fn ($q) => $q->whereRaw('LOWER(type) = ?', [strtolower(trim((string) $employeeType))]))
            ->chunkById(200, function ($employees) use (&$updated) {
                foreach ($employees as $employee) {
                    $resolvedId = static::resolveForEmployee($employee)?->id;

                    if ($employee->contribution_matrix_id !== $resolvedId) {
                        Employee::whereKey($employee->id)->update(['contribution_matrix_id' => $resolvedId]);
                        $updated++;
                    }
                }
            });

        return $updated;
    }

    public function displayLabel(): string
    {
        $gradeLabel = filled($this->grade)
            ? (self::GRADES[$this->grade] ?? "Grade {$this->grade}")
            : 'Flat Rate';

        return "{$this->employee_type} — {$gradeLabel} (₹".number_format((float) $this->contribution_amount, 2).')';
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'contribution_matrix_id');
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(EmployeeContribution::class, 'contribution_matrix_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}


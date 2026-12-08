<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeContribution extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'contribution_matrix_id',
        'month',
        'fin_year',
        'contribution_amount',
        'contribution_date',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'contribution_amount' => 'float',
            'contribution_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (EmployeeContribution $contribution) {
            if (empty($contribution->contribution_matrix_id) && $contribution->employee) {
                $contribution->contribution_matrix_id = $contribution->employee->resolveContributionMatrix()?->id;
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function contributionMatrix(): BelongsTo
    {
        return $this->belongsTo(ContributionMatrix::class, 'contribution_matrix_id');
    }
}

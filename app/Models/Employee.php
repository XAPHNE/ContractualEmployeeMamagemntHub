<?php

namespace App\Models;

use App\Observers\EmployeeObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy([EmployeeObserver::class])]
class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'emp_id',
        'full_Name',
        'first_Name',
        'middle_Name',
        'last_Name',
        'type',
        'mobile',
        'employee_code',
        'pan',
        'gender',
        'dob',
        'designation',
        'grade',
        'pay_band',
        'grade_pay',
        'contribution_matrix_id',
        'date_of_joining',
        'dor',
        'gpf_nps',
        'email',
        'present_address',
        'permanent_address',
        'pincode',
        'district',
        'ddo_id',
        'active',
        'ac_number',
        'ac_type',
        'ac_name',
        'ac_bank',
        'ac_branch',
        'ac_ifsc',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'date_of_joining' => 'date',
            'dor' => 'date',
            'active' => 'boolean',
        ];
    }

    public function isActive(): bool
    {
        return filter_var($this->active, FILTER_VALIDATE_BOOLEAN)
            || in_array(strtolower(trim((string) $this->active)), ['1', 'true', 'yes']);
    }

    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->where('active', true)
                ->orWhere('active', 1);
        });
    }

    public function ddo()
    {
        return $this->belongsTo(Ddo::class, 'ddo_id');
    }

    public function contributionMatrix()
    {
        return $this->belongsTo(ContributionMatrix::class, 'contribution_matrix_id');
    }

    public function resolveContributionMatrix(): ?ContributionMatrix
    {
        if (
            $this->relationLoaded('contributionMatrix')
            && $this->contributionMatrix
            && $this->contributionMatrix->is_active
            && ! $this->isDirty(['type', 'grade'])
        ) {
            return $this->contributionMatrix;
        }

        return ContributionMatrix::resolveForEmployee($this);
    }

    public function getMappedContributionAmount(): ?float
    {
        $matrix = $this->resolveContributionMatrix();

        return $matrix ? (float) $matrix->contribution_amount : null;
    }

    public function contributions()
    {
        return $this->hasMany(EmployeeContribution::class, 'employee_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}

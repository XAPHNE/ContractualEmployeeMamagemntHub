<?php

namespace Database\Seeders;

use App\Models\ContributionMatrix;
use Illuminate\Database\Seeder;

class ContributionMatrixSeeder extends Seeder
{
    /**
     * Seed default contribution matrix rates for Fixed Pay and Permanent grades.
     * Exact amounts can be customized by administrators via the Contribution Matrix page.
     */
    public function run(): void
    {
        $defaults = [
            [
                'employee_type' => 'Fixed Pay',
                'grade' => null,
                'contribution_amount' => 225.00,
                'description' => 'Flat monthly contribution rate for Fixed Pay employees',
                'is_active' => true,
            ],
            [
                'employee_type' => 'Permanent',
                'grade' => 'I',
                'contribution_amount' => 1000.00,
                'description' => 'Monthly contribution rate for Permanent Grade I employees',
                'is_active' => true,
            ],
            [
                'employee_type' => 'Permanent',
                'grade' => 'II',
                'contribution_amount' => 650.00,
                'description' => 'Monthly contribution rate for Permanent Grade II employees',
                'is_active' => true,
            ],
            [
                'employee_type' => 'Permanent',
                'grade' => 'III',
                'contribution_amount' => 500.00,
                'description' => 'Monthly contribution rate for Permanent Grade III employees',
                'is_active' => true,
            ],
            [
                'employee_type' => 'Permanent',
                'grade' => 'IV',
                'contribution_amount' => 250.00,
                'description' => 'Monthly contribution rate for Permanent Grade IV employees',
                'is_active' => true,
            ],
        ];

        foreach ($defaults as $row) {
            ContributionMatrix::updateOrCreate(
                [
                    'employee_type' => $row['employee_type'],
                    'grade' => $row['grade'],
                ],
                [
                    'contribution_amount' => $row['contribution_amount'],
                    'description' => $row['description'],
                    'is_active' => $row['is_active'],
                ]
            );
        }

        ContributionMatrix::syncEmployeesForType();
    }
}

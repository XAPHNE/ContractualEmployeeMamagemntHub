<?php

namespace App\Services;

use App\Models\ContributionMatrix;
use App\Models\Employee;
use App\Models\EmployeeContribution;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

class ContributionRecorderService
{
    /**
     * @return array<string, string>
     */
    public static function financialYearOptions(int $minOffset = -1, int $maxOffset = 2): array
    {
        $currentYear = now()->month >= 4 ? now()->year : now()->year - 1;

        return collect(range($minOffset, $maxOffset))->mapWithKeys(function ($offset) use ($currentYear) {
            $start = $currentYear + $offset;
            $fy = $start.'-'.substr((string) ($start + 1), -2);

            return [$fy => $fy];
        })->all();
    }

    public static function defaultFinancialYear(): string
    {
        $currentYear = now()->month >= 4 ? now()->year : now()->year - 1;

        return $currentYear.'-'.substr((string) ($currentYear + 1), -2);
    }

    /**
     * @return array<int, string>
     */
    public static function monthOptions(): array
    {
        return [
            1 => 'January (Month 1)',
            2 => 'February (Month 2)',
            3 => 'March (Month 3)',
            4 => 'April (Month 4)',
            5 => 'May (Month 5)',
            6 => 'June (Month 6)',
            7 => 'July (Month 7)',
            8 => 'August (Month 8)',
            9 => 'September (Month 9)',
            10 => 'October (Month 10)',
            11 => 'November (Month 11)',
            12 => 'December (Month 12)',
        ];
    }

    public static function formatRateSummaryHtml(Collection $employees): HtmlString
    {
        if ($employees->isEmpty()) {
            return new HtmlString('<span class="text-sm text-gray-500">Select employees to preview their mapped contribution rates.</span>');
        }

        $summary = static::summarizeRates($employees);
        $lines = [];

        foreach ($summary['breakdown'] as $row) {
            $label = e($row['label']);
            $count = $row['count'];
            $unit = number_format($row['unit_amount'], 2);
            $subtotal = number_format($row['subtotal'], 2);
            $lines[] = "<li><strong>{$label}</strong>: {$count} × ₹{$unit} = <strong>₹{$subtotal}</strong></li>";
        }

        $total = number_format($summary['total_amount'], 2);
        $html = '<div class="space-y-2 text-sm">';

        if (! empty($lines)) {
            $html .= '<ul class="list-disc pl-5 space-y-1">'.implode('', $lines).'</ul>';
            $html .= "<div class=\"pt-1 font-semibold\">Total Mapped Contribution ({$summary['mapped_count']} employee(s)): ₹{$total}</div>";
        }

        if ($summary['unmapped_count'] > 0) {
            $names = e(implode(', ', array_slice($summary['unmapped_names'], 0, 5)));
            $more = $summary['unmapped_count'] > 5 ? ' and '.($summary['unmapped_count'] - 5).' more' : '';
            $html .= "<div class=\"text-danger-600 font-medium\">⚠ {$summary['unmapped_count']} selected employee(s) have no active Contribution Matrix mapping and will be skipped: {$names}{$more}</div>";
        }

        $html .= '</div>';

        return new HtmlString($html);
    }

    /**
     * Record monthly contributions for a collection of employees using each
     * employee's active ContributionMatrix rate.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array{created: int, skipped: int, reasons: array<int, string>, total_amount: float}
     */
    public static function recordBulk(Collection $employees, string $finYear, int $month, mixed $date): array
    {
        $employees->loadMissing('contributionMatrix');

        $successCount = 0;
        $skippedCount = 0;
        $totalAmount = 0.0;
        $reasons = [];

        DB::transaction(function () use ($employees, $finYear, $month, $date, &$successCount, &$skippedCount, &$totalAmount, &$reasons) {
            foreach ($employees as $employee) {
                // Rule 1: Must be active
                if (! $employee->isActive()) {
                    $skippedCount++;
                    $reasons[] = "{$employee->full_Name} is marked inactive.";

                    continue;
                }

                // Rule 2: Must have an active contribution matrix mapping
                $matrix = $employee->resolveContributionMatrix();
                if (! $matrix) {
                    $skippedCount++;
                    $gradeLabel = filled($employee->grade) ? $employee->grade : 'N/A';
                    $reasons[] = "{$employee->full_Name} has no active Contribution Matrix rate for Type '{$employee->type}' / Grade '{$gradeLabel}'.";

                    continue;
                }

                // Rule 3: Chronological check within the same financial year
                $latestMonth = $employee->contributions()
                    ->where('fin_year', $finYear)
                    ->max('month');

                if ($latestMonth !== null && $month <= $latestMonth) {
                    $skippedCount++;
                    $reasons[] = "{$employee->full_Name} already has contribution up to Month {$latestMonth} in {$finYear}.";

                    continue;
                }

                $amount = (float) $matrix->contribution_amount;

                EmployeeContribution::create([
                    'employee_id' => $employee->id,
                    'contribution_matrix_id' => $matrix->id,
                    'fin_year' => $finYear,
                    'month' => $month,
                    'contribution_amount' => $amount,
                    'contribution_date' => $date,
                ]);

                $successCount++;
                $totalAmount += $amount;
            }
        });

        return [
            'created' => $successCount,
            'skipped' => $skippedCount,
            'reasons' => $reasons,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * Build a breakdown summary of mapped rates and unmapped employees for previewing bulk submissions.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array{
     *     mapped_count: int,
     *     unmapped_count: int,
     *     total_amount: float,
     *     breakdown: array<string, array{label: string, count: int, unit_amount: float, subtotal: float}>,
     *     unmapped_names: array<int, string>
     * }
     */
    public static function summarizeRates(Collection $employees): array
    {
        $employees->loadMissing('contributionMatrix');

        $breakdown = [];
        $unmappedNames = [];
        $mappedCount = 0;
        $totalAmount = 0.0;

        foreach ($employees as $employee) {
            $matrix = $employee->resolveContributionMatrix();

            if (! $matrix) {
                $unmappedNames[] = "{$employee->full_Name} ({$employee->type}".(filled($employee->grade) ? " / Grade {$employee->grade}" : '').')';

                continue;
            }

            $mappedCount++;
            $unitAmount = (float) $matrix->contribution_amount;
            $totalAmount += $unitAmount;

            $key = (string) $matrix->id;
            if (! isset($breakdown[$key])) {
                $gradeText = filled($matrix->grade)
                    ? (ContributionMatrix::GRADES[$matrix->grade] ?? "Grade {$matrix->grade}")
                    : 'Flat Rate';

                $breakdown[$key] = [
                    'label' => "{$matrix->employee_type} — {$gradeText}",
                    'count' => 0,
                    'unit_amount' => $unitAmount,
                    'subtotal' => 0.0,
                ];
            }

            $breakdown[$key]['count']++;
            $breakdown[$key]['subtotal'] += $unitAmount;
        }

        return [
            'mapped_count' => $mappedCount,
            'unmapped_count' => count($unmappedNames),
            'total_amount' => $totalAmount,
            'breakdown' => array_values($breakdown),
            'unmapped_names' => $unmappedNames,
        ];
    }
}

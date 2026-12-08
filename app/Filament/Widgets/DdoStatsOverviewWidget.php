<?php

namespace App\Filament\Widgets;

use App\Models\Ddo;
use App\Models\Employee;
use App\Models\EmployeeContribution;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DdoStatsOverviewWidget extends BaseWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 1;

    /**
     * Calculate pending employees and expected contribution total using each employee's mapped matrix rate.
     *
     * @return array{
     *     total_employees: int,
     *     month_name: string,
     *     month_short: string,
     *     deposited_total: float,
     *     pending_count: int,
     *     pending_amount: float,
     *     unmapped_pending_count: int
     * }
     */
    public static function getStatsSummary(?Ddo $ddo = null): array
    {
        $employeeQuery = Employee::active()->when($ddo, fn ($q) => $q->where('ddo_id', $ddo->id));
        $totalEmployees = (clone $employeeQuery)->count();

        $latestContribution = EmployeeContribution::query()
            ->when($ddo, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('ddo_id', $ddo->id)))
            ->latest('contribution_date')
            ->first();

        if ($latestContribution) {
            $contributedMonth = (int) $latestContribution->month;
            $contributedFinYear = $latestContribution->fin_year;
            $monthDate = Carbon::createFromDate(null, $contributedMonth, 1);
            $monthName = $monthDate->format('F');
            $monthShort = $monthDate->format('M');
        } else {
            $lastMonth = now()->subMonth();
            $contributedMonth = $lastMonth->month;
            $contributedFinYear = ($contributedMonth >= 4 ? $lastMonth->year : $lastMonth->year - 1).'-'.substr((string) (($contributedMonth >= 4 ? $lastMonth->year : $lastMonth->year - 1) + 1), -2);
            $monthDate = $lastMonth->copy()->startOfMonth();
            $monthName = $lastMonth->format('F');
            $monthShort = $lastMonth->format('M');
        }

        $contributionsQuery = EmployeeContribution::query()
            ->when($ddo, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('ddo_id', $ddo->id)))
            ->where('month', $contributedMonth)
            ->when($contributedFinYear, fn ($q) => $q->where('fin_year', $contributedFinYear));

        $lastContributedMonthTotal = (float) (clone $contributionsQuery)->sum('contribution_amount');

        $contributedEmployeeIds = (clone $contributionsQuery)->pluck('employee_id');
        $contributedMonthEndDate = $monthDate->copy()->endOfMonth();

        $pendingEmployees = (clone $employeeQuery)
            ->with('contributionMatrix')
            ->whereNotIn('id', $contributedEmployeeIds)
            ->where(function ($q) use ($contributedMonthEndDate) {
                $q->whereNull('date_of_joining')
                    ->orWhere('date_of_joining', '<=', $contributedMonthEndDate);
            })
            ->get();

        $pendingContributionAmount = 0.0;
        $unmappedPendingCount = 0;

        foreach ($pendingEmployees as $employee) {
            $rate = $employee->getMappedContributionAmount();
            if ($rate === null) {
                $unmappedPendingCount++;

                continue;
            }
            $pendingContributionAmount += $rate;
        }

        return [
            'total_employees' => $totalEmployees,
            'month_name' => $monthName,
            'month_short' => $monthShort,
            'deposited_total' => $lastContributedMonthTotal,
            'pending_count' => $pendingEmployees->count(),
            'pending_amount' => $pendingContributionAmount,
            'unmapped_pending_count' => $unmappedPendingCount,
        ];
    }

    protected function getStats(): array
    {
        $summary = static::getStatsSummary(auth()->user()?->ddo);

        $pendingAmountDescription = 'Awaiting deposit for '.$summary['month_name'];
        if ($summary['unmapped_pending_count'] > 0) {
            $pendingAmountDescription .= " ({$summary['unmapped_pending_count']} unmapped)";
        }

        return [
            Stat::make('Active Employees', number_format($summary['total_employees']))
                ->description('Registered active staff')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('primary'),

            Stat::make($summary['month_name'].' Contribution', '₹'.number_format($summary['deposited_total'], 2))
                ->description('Total deposited for last contributed month')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Pending ('.$summary['month_short'].')', '₹'.number_format($summary['pending_amount'], 2))
                ->description($pendingAmountDescription)
                ->descriptionIcon('heroicon-m-clock')
                ->color($summary['pending_amount'] > 0 ? 'danger' : 'success'),

            Stat::make('Pending ('.$summary['month_short'].')', number_format($summary['pending_count']).' Employees')
                ->description('Awaiting deposit for '.$summary['month_name'])
                ->descriptionIcon('heroicon-m-clock')
                ->color($summary['pending_count'] > 0 ? 'danger' : 'success'),
        ];
    }
}

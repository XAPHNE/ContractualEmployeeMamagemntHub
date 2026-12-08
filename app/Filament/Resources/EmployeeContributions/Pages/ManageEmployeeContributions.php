<?php

namespace App\Filament\Resources\EmployeeContributions\Pages;

use App\Filament\Resources\EmployeeContributions\EmployeeContributionResource;
use App\Models\Employee;
use App\Models\Setting;
use App\Services\ContributionRecorderService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class ManageEmployeeContributions extends ManageRecords
{
    protected static string $resource = EmployeeContributionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('bulk_add_contributions')
                ->label('Bulk Add Contributions')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('primary')
                ->modalHeading('Bulk Contribution Entry')
                ->modalDescription('Record monthly health insurance contributions deposited to GoA Treasury. Amounts are automatically assigned per employee from the active Contribution Matrix.')
                ->schema([
                    Grid::make(3)->schema([
                        Select::make('fin_year')
                            ->label('Financial Year')
                            ->options(ContributionRecorderService::financialYearOptions())
                            ->default(ContributionRecorderService::defaultFinancialYear())
                            ->live()
                            ->required(),

                        Select::make('month')
                            ->label('Contribution Month')
                            ->options(ContributionRecorderService::monthOptions())
                            ->default(now()->month)
                            ->live()
                            ->rules([
                                fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                    $finYear = $get('fin_year');
                                    $month = (int) $value;

                                    if (! $finYear || ! $month) {
                                        return;
                                    }

                                    $user = auth()->user();
                                    $ddoId = $user?->ddo?->id;

                                    $missed = ManageEmployeeContributions::getMissedPreviousMonthEmployees($finYear, $month, $ddoId);

                                    if ($missed->isNotEmpty()) {
                                        $prev = ManageEmployeeContributions::getPreviousMonthAndFinYear($finYear, $month);
                                        $count = $missed->count();
                                        $names = $missed->take(3)->pluck('full_Name')->implode(', ');
                                        $more = $count > 3 ? ' and '.($count - 3).' more' : '';

                                        $fail("Cannot contribute for Month {$month}: {$count} active employee(s) ({$names}{$more}) have not had their Month {$prev['month']} ({$prev['fin_year']}) contributions deposited. Please clear Month {$prev['month']} backlog first.");
                                    }
                                },
                            ])
                            ->required(),

                        DatePicker::make('contribution_date')
                            ->label('Contribution Date')
                            ->default(today())
                            ->maxDate(today())
                            ->required(),
                    ]),

                    CheckboxList::make('employee_ids')
                        ->label('Select Active Employees')
                        ->bulkToggleable()
                        ->searchable()
                        ->live()
                        ->options(function (Get $get) {
                            $user = auth()->user();
                            $query = Employee::query()->active();

                            if ($user && ($ddo = $user->ddo)) {
                                $query->where('ddo_id', $ddo->id);
                            }

                            $selectedFinYear = $get('fin_year');
                            $selectedMonth = (int) ($get('month') ?: now()->month);

                            return $query->with([
                                'contributionMatrix',
                                'contributions' => function ($q) use ($selectedFinYear) {
                                    if ($selectedFinYear) {
                                        $q->where('fin_year', $selectedFinYear);
                                    }
                                },
                            ])
                                ->orderBy('full_Name')
                                ->get()
                                ->filter(function ($emp) use ($selectedMonth) {
                                    // Rule: Exclude if already contributed for this or a later month in this fin_year
                                    $maxMonth = $emp->contributions->max('month');

                                    return $maxMonth === null || $selectedMonth > $maxMonth;
                                })
                                ->mapWithKeys(function (Employee $emp) {
                                    $rate = $emp->getMappedContributionAmount();
                                    $gradeText = filled($emp->grade) ? " / Grade {$emp->grade}" : '';
                                    $rateText = $rate !== null
                                        ? '₹'.number_format($rate, 2)
                                        : '⚠ Unmapped (No Matrix Rate)';

                                    return [$emp->id => "{$emp->full_Name} ({$emp->emp_id}) — {$emp->type}{$gradeText} • {$rateText}"];
                                })
                                ->all();
                        })
                        ->disableOptionWhen(function (string $value): bool {
                            $emp = Employee::with('contributionMatrix')->find($value);

                            return $emp ? $emp->resolveContributionMatrix() === null : true;
                        })
                        ->helperText(function () {
                            $allowSkip = filter_var(Setting::get('allow_skipping_contribution_months', false), FILTER_VALIDATE_BOOLEAN);

                            $base = $allowSkip
                                ? 'Only active employees who have not already contributed for this or later months in the selected financial year are displayed.'
                                : 'Sequential contribution enforced: DDO must ensure all active employees have previous month contributions recorded before progressing to the next month.';

                            return "{$base} Employees without an active Contribution Matrix mapping cannot be selected.";
                        })
                        ->required(),

                    TextEntry::make('rate_summary')
                        ->label('Contribution Breakdown Preview')
                        ->state(function (Get $get): mixed {
                            $ids = $get('employee_ids') ?? [];
                            $employees = empty($ids)
                                ? collect()
                                : Employee::with('contributionMatrix')->whereIn('id', $ids)->get();

                            return ContributionRecorderService::formatRateSummaryHtml($employees);
                        })
                        ->html(),
                ])
                ->action(function (array $data): void {
                    $finYear = $data['fin_year'];
                    $month = (int) $data['month'];
                    $date = $data['contribution_date'];
                    $employeeIds = $data['employee_ids'] ?? [];

                    if (empty($employeeIds)) {
                        Notification::make()
                            ->title('No Employees Selected')
                            ->warning()
                            ->send();

                        return;
                    }

                    $user = auth()->user();
                    $ddoId = $user?->ddo?->id;

                    $targetDdoIds = $ddoId
                        ? collect([$ddoId])
                        : Employee::whereIn('id', $employeeIds)->pluck('ddo_id')->unique()->filter();

                    $missedEmployees = collect();
                    foreach ($targetDdoIds as $dId) {
                        $missedEmployees = $missedEmployees->merge(
                            static::getMissedPreviousMonthEmployees($finYear, $month, (int) $dId)
                        );
                    }

                    if ($missedEmployees->isNotEmpty()) {
                        $prev = static::getPreviousMonthAndFinYear($finYear, $month);
                        $count = $missedEmployees->count();
                        $names = $missedEmployees->take(3)->pluck('full_Name')->implode(', ');
                        $more = $count > 3 ? ' and '.($count - 3).' more' : '';

                        Notification::make()
                            ->title('Previous Month Contribution Incomplete')
                            ->body("Cannot record Month {$month} contributions: {$count} active employee(s) ({$names}{$more}) have not had their Month {$prev['month']} ({$prev['fin_year']}) contributions deposited. Please clear all pending Month {$prev['month']} contributions first.")
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    $employees = Employee::with('contributionMatrix')->whereIn('id', $employeeIds)->get();
                    $result = ContributionRecorderService::recordBulk($employees, $finYear, $month, $date);

                    if ($result['created'] > 0) {
                        $totalFormatted = number_format($result['total_amount'], 2);
                        Notification::make()
                            ->title('Bulk Contributions Recorded')
                            ->body("Successfully created {$result['created']} contribution record(s) totaling ₹{$totalFormatted} for Month {$month} ({$finYear}).".($result['skipped'] > 0 ? " ({$result['skipped']} skipped due to rules)" : ''))
                            ->success()
                            ->send();
                    }

                    if ($result['skipped'] > 0) {
                        Notification::make()
                            ->title($result['created'] > 0 ? 'Some Employees Skipped' : 'No Contributions Created')
                            ->body(implode("\n", array_slice($result['reasons'], 0, 5)))
                            ->warning()
                            ->send();
                    }
                }),
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    $employee = Employee::with('contributionMatrix')->find($data['employee_id'] ?? null);
                    $matrix = $employee?->resolveContributionMatrix();

                    if ($matrix) {
                        $data['contribution_matrix_id'] = $matrix->id;
                        $data['contribution_amount'] = (float) $matrix->contribution_amount;
                    }

                    return $data;
                }),
        ];
    }

    /**
     * Resolve the previous month and financial year:
     * - Month 4 (April) checks Month 3 (March) of previous financial year.
     * - Month 1 (January) checks Month 12 (December) of the same financial year.
     * - Any other month checks (month - 1) of the same financial year.
     *
     * @return array{fin_year: string, month: int}
     */
    public static function getPreviousMonthAndFinYear(string $finYear, int $month): array
    {
        if ($month === 4) {
            $startYear = (int) explode('-', $finYear)[0];
            $prevStart = $startYear - 1;
            $prevFinYear = $prevStart.'-'.substr((string) ($prevStart + 1), -2);

            return [
                'fin_year' => $prevFinYear,
                'month' => 3,
            ];
        }

        if ($month === 1) {
            return [
                'fin_year' => $finYear,
                'month' => 12,
            ];
        }

        return [
            'fin_year' => $finYear,
            'month' => $month - 1,
        ];
    }

    /**
     * Get the calendar start date of the selected contribution month.
     * Months 4-12 are in the first year of the financial year.
     * Months 1-3 are in the second year of the financial year.
     */
    public static function getMonthStartDate(string $finYear, int $month): Carbon
    {
        $startYear = (int) explode('-', $finYear)[0];
        $calendarYear = ($month >= 4 && $month <= 12) ? $startYear : $startYear + 1;

        return Carbon::createFromDate($calendarYear, $month, 1)->startOfDay();
    }

    /**
     * Retrieve active employees of the DDO who missed contributing in the previous month.
     * Employees whose date_of_joining falls in or after the current month are excluded.
     * Returns an empty collection if skipping months is allowed in System Settings.
     */
    public static function getMissedPreviousMonthEmployees(string $finYear, int $month, ?int $ddoId = null): Collection
    {
        if (filter_var(Setting::get('allow_skipping_contribution_months', false), FILTER_VALIDATE_BOOLEAN)) {
            return new Collection;
        }

        $prev = static::getPreviousMonthAndFinYear($finYear, $month);
        $monthStart = static::getMonthStartDate($finYear, $month);

        return Employee::query()
            ->active()
            ->when($ddoId, fn ($q) => $q->where('ddo_id', $ddoId))
            ->where(function ($q) use ($monthStart) {
                $q->whereNull('date_of_joining')
                    ->orWhere('date_of_joining', '<', $monthStart);
            })
            ->whereDoesntHave('contributions', function ($q) use ($prev) {
                $q->where('fin_year', $prev['fin_year'])
                    ->where('month', $prev['month']);
            })
            ->orderBy('full_Name')
            ->get();
    }
}

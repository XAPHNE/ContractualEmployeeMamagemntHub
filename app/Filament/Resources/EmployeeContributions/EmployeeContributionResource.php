<?php

namespace App\Filament\Resources\EmployeeContributions;

use App\Filament\Exports\EmployeeContributionExporter;
use App\Filament\Resources\EmployeeContributions\Pages\ManageEmployeeContributions;
use App\Models\Employee;
use App\Models\EmployeeContribution;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeContributionResource extends Resource
{
    protected static ?string $model = EmployeeContribution::class;

    protected static ?string $navigationLabel = 'Contributions';

    protected static \UnitEnum|string|null $navigationGroup = 'Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 5;

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('fin_year')
                    ->label('Financial Year')
                    ->default(function () {
                        $currentYear = now()->month >= 4 ? now()->year : now()->year - 1;

                        return $currentYear.'-'.substr((string) ($currentYear + 1), -2);
                    })
                    ->regex('/^\d{4}-\d{2}$/')
                    ->datalist(function () {
                        $currentYear = now()->month >= 4 ? now()->year : now()->year - 1;

                        return collect(range(-1, 1))->mapWithKeys(function ($offset) use ($currentYear) {
                            $start = $currentYear + $offset;
                            $fy = $start.'-'.substr((string) ($start + 1), -2);

                            return [$fy => $fy];
                        })->values()->all();
                    })
                    ->live(onBlur: true)
                    ->required(),
                Select::make('month')
                    ->label('Month')
                    ->options([
                        4 => 'April',
                        5 => 'May',
                        6 => 'June',
                        7 => 'July',
                        8 => 'August',
                        9 => 'September',
                        10 => 'October',
                        11 => 'November',
                        12 => 'December',
                        1 => 'January',
                        2 => 'February',
                        3 => 'March',
                    ])
                    ->live()
                    ->default(fn () => now()->month - 1)
                    ->required(),
                Select::make('employee_id')
                    ->label('Employee')
                    ->relationship(
                        'employee',
                        'full_Name',
                        modifyQueryUsing: fn (Builder $query, Get $get, ?EmployeeContribution $record = null) => $query
                            ->active()
                            ->when(auth()->user()?->ddo, fn ($q, $ddo) => $q->where('ddo_id', $ddo->id))
                            ->when(
                                $get('fin_year') && $get('month'),
                                fn ($q) => $q->whereDoesntHave('contributions', function ($subQuery) use ($get, $record) {
                                    $subQuery->where('fin_year', $get('fin_year'))
                                        ->where('month', (int) $get('month'))
                                        ->when($record, fn ($sq) => $sq->where('id', '!=', $record->id));
                                })
                            )
                    )
                    ->getOptionLabelFromRecordUsing(function (Employee $record): string {
                        $rate = $record->getMappedContributionAmount();
                        $rateLabel = $rate !== null ? '₹'.number_format($rate, 2) : 'Unmapped';
                        $grade = filled($record->grade) ? " / Grade {$record->grade}" : '';

                        return "{$record->full_Name} ({$record->emp_id}) — {$record->type}{$grade} • {$rateLabel}";
                    })
                    ->searchable(['emp_id', 'full_Name'])
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        if (! $state) {
                            $set('contribution_matrix_id', null);
                            $set('contribution_amount', null);

                            return;
                        }

                        $employee = Employee::with('contributionMatrix')->find($state);
                        $matrix = $employee?->resolveContributionMatrix();

                        $set('contribution_matrix_id', $matrix?->id);
                        $set('contribution_amount', $matrix ? (float) $matrix->contribution_amount : null);
                    })
                    ->rules([
                        fn (?EmployeeContribution $record = null): \Closure => function (string $attribute, $value, \Closure $fail) use ($record): void {
                            if (! $value) {
                                return;
                            }

                            // Allow editing an existing record without re-requiring an active matrix if employee didn't change
                            if ($record && (int) $record->employee_id === (int) $value) {
                                return;
                            }

                            $employee = Employee::with('contributionMatrix')->find($value);
                            if (! $employee) {
                                return;
                            }

                            if (! $employee->resolveContributionMatrix()) {
                                $gradeLabel = filled($employee->grade) ? $employee->grade : 'N/A';
                                $fail("No active Contribution Matrix rule exists for {$employee->full_Name} (Type: {$employee->type}, Grade: {$gradeLabel}).");
                            }
                        },
                    ])
                    ->required(),
                Hidden::make('contribution_matrix_id')
                    ->dehydrated(),
                TextEntry::make('matrix_rule_preview')
                    ->label('Mapped Contribution Matrix Rule')
                    ->state(function (Get $get): string {
                        $employeeId = $get('employee_id');
                        if (! $employeeId) {
                            return 'Select an employee to view their mapped rate.';
                        }

                        $employee = Employee::with('contributionMatrix')->find($employeeId);
                        if (! $employee) {
                            return 'Employee not found.';
                        }

                        $matrix = $employee->resolveContributionMatrix();
                        if (! $matrix) {
                            return "⚠ Unmapped: No active rule for Type '{$employee->type}' / Grade '{$employee->grade}'.";
                        }

                        return $matrix->displayLabel();
                    }),
                TextInput::make('contribution_amount')
                    ->label('Contribution Amount')
                    ->prefix('₹')
                    ->numeric()
                    ->readOnly()
                    ->minValue(0)
                    ->maxValue(999999)
                    ->helperText('Automatically assigned from the employee\'s Contribution Matrix rule.')
                    ->required(),
                DatePicker::make('contribution_date')
                    ->label('Contribution Date')
                    ->default(today())
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.full_Name')
                    ->label('Employee')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.emp_id')
                    ->label('Employee ID')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Permanent' => 'info',
                        'Fixed Pay' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('employee.grade')
                    ->label('Grade')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('fin_year')
                    ->label('Financial Year')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('month')
                    ->label('Month')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('contribution_amount')
                    ->label('Amount')
                    ->money('INR')
                    ->sortable(),
                TextColumn::make('contribution_date')
                    ->label('Contribution Date')
                    ->date()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(EmployeeContributionExporter::class),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (auth()->check() && ($ddo = auth()->user()->ddo)) {
            $query->whereHas('employee', fn ($q) => $q->where('ddo_id', $ddo->id));
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEmployeeContributions::route('/'),
        ];
    }
}

<?php

namespace App\Filament\Resources\Employees;

use App\Filament\Exports\EmployeeExporter;
use App\Filament\Resources\Employees\Pages\ManageEmployees;
use App\Models\ContributionMatrix;
use App\Models\Employee;
use App\Services\ContributionRecorderService;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static \UnitEnum|string|null $navigationGroup = 'Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'Employee';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
    }

    public static function form(Schema $schema): Schema
    {
        $updateFullName = function (Get $get, Set $set): void {
            $parts = array_filter([$get('first_Name'), $get('middle_Name'), $get('last_Name')], fn ($part) => filled($part));
            $fullName = implode(' ', $parts);
            $set('full_Name', $fullName);

            if (! filled($get('ac_name')) || $get('ac_name') === $get('full_Name')) {
                $set('ac_name', $fullName);
            }
        };

        return $schema
            ->components([
                TextInput::make('emp_id')
                    ->label('Employee ID')
                    ->required(),
                TextInput::make('full_Name')
                    ->label('Full Name')
                    ->disabled()
                    ->dehydrated()
                    ->required(),
                TextInput::make('first_Name')
                    ->label('First Name')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated($updateFullName),
                TextInput::make('middle_Name')
                    ->label('Middle Name')
                    ->nullable()
                    ->live(onBlur: true)
                    ->afterStateUpdated($updateFullName),
                TextInput::make('last_Name')
                    ->label('Last Name')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated($updateFullName),
                Select::make('type')
                    ->options(ContributionMatrix::EMPLOYEE_TYPES)
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        if ($state === 'Fixed Pay' && blank($get('employee_code'))) {
                            $set('employee_code', 'Fixed_Pay');
                        } elseif ($state === 'Permanent' && in_array($get('employee_code'), [null, '', 'Fixed_Pay'], true)) {
                            $set('employee_code', 'Permanent');
                        }

                        $matrix = ContributionMatrix::resolveFor($state, $get('grade'));
                        $set('contribution_matrix_id', $matrix?->id);
                    })
                    ->required(),
                TextInput::make('mobile')
                    ->mask('9999999999')
                    ->length(10)
                    ->rules(['digits:10'])
                    ->required(),
                TextInput::make('employee_code')
                    ->label('Employee Code')
                    ->datalist([
                        'Fixed_Pay',
                        'Permanent',
                    ])
                    ->required(),
                TextInput::make('pan')
                    ->label('PAN No.')
                    ->maxLength(10)
                    ->required(),
                Select::make('gender')
                    ->options([
                        'Male' => 'Male',
                        'Female' => 'Female',
                        'Other' => 'Other',
                    ])
                    ->required(),
                DatePicker::make('dob')
                    ->label('Date of Birth')
                    ->required(),
                TextInput::make('designation')
                    ->datalist([
                        'Asst.',
                        'Asst.Teacher',
                        'Aya',
                        'Chowkidar',
                        'Cleaner',
                        'CLEANER(Engaged as Pump Operator)',
                        'Computer Typist',
                        'Cook',
                        'Driver',
                        'Ex. Serviceman',
                        'Fix Pay Security',
                        'Gardener',
                        'Helper',
                        'Helper to Mali',
                        'LDA Cum Typist',
                        'Mali',
                        'OCFA',
                        'Office Cleaner',
                        'Office Peon',
                        'Peon',
                        'PTSC',
                        'Sahayak',
                        'Sanitary Cleaner',
                        'Secuirty Guard',
                        'Teacher',
                        'Ward Attendant (Male)',
                    ])
                    ->required(),
                Select::make('grade')
                    ->options(ContributionMatrix::GRADES)
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        $matrix = ContributionMatrix::resolveFor($get('type'), $state);
                        $set('contribution_matrix_id', $matrix?->id);
                    })
                    ->required(),
                TextInput::make('pay_band')
                    ->nullable(),
                TextInput::make('grade_pay')
                    ->nullable(),
                Select::make('contribution_matrix_id')
                    ->label('Mapped Contribution Matrix')
                    ->relationship('contributionMatrix', 'id')
                    ->getOptionLabelFromRecordUsing(fn (ContributionMatrix $record): string => $record->displayLabel())
                    ->disabled()
                    ->dehydrated()
                    ->placeholder('No active matrix rule matches this Type & Grade')
                    ->helperText('Automatically resolved from Employee Type and Grade via the Contribution Matrix.'),
                DatePicker::make('date_of_joining')
                    ->label('Date of Joining')
                    ->required(),
                DatePicker::make('dor')
                    ->label('Date of Retirement')
                    ->required(),
                TextInput::make('gpf_nps')
                    ->label('GPF/NPS')
                    ->nullable(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->nullable(),
                TextInput::make('present_address')
                    ->required(),
                TextInput::make('permanent_address')
                    ->required(),
                TextInput::make('pincode')
                    ->required(),
                TextInput::make('district')
                    ->required(),
                Select::make('ddo_id')
                    ->label('Assigned DDO')
                    ->relationship('ddo', 'ddoName')
                    ->searchable()
                    ->preload()
                    ->default(fn () => auth()->user()?->ddo?->id)
                    ->disabled(fn () => (bool) auth()->user()?->ddo)
                    ->dehydrated()
                    ->nullable(),
                Select::make('active')
                    ->options([
                        1 => 'Active',
                        0 => 'Inactive',
                    ])
                    ->default(1)
                    ->formatStateUsing(fn ($state): int => filter_var($state, FILTER_VALIDATE_BOOLEAN) ? 1 : 0)
                    ->required(),
                TextInput::make('ac_number')
                    ->label('Account Number')
                    ->required(),
                Select::make('ac_type')
                    ->label('Account Type')
                    ->options([
                        'Savings' => 'Savings',
                        'Salary' => 'Salary',
                    ])
                    ->required(),
                TextInput::make('ac_name')
                    ->label('Account Name')
                    ->default(fn (Get $get) => $get('full_Name'))
                    ->required(),
                Select::make('ac_bank')
                    ->label('Account Bank')
                    ->options([
                        'SBI' => 'State Bank of India',
                        'BOB' => 'Bank of Baroda',
                        'BOI' => 'Bank of India',
                        'UCO' => 'UCO Bank',
                        'Canara' => 'Canara Bank',
                        'Bandhan' => 'Bandhan Bank',
                        'Allahabad' => 'Allahabad Bank',
                        'Corporation' => 'Corporation Bank',
                        'IDBI' => 'IDBI Bank',
                        'United Bank of India' => 'United Bank of India',
                        'Indian Bank' => 'Indian Bank',
                        'Indian Overseas Bank' => 'Indian Overseas Bank',
                        'Punjab National Bank' => 'Punjab National Bank',
                        'Union Bank of India' => 'Union Bank of India',
                        'ICICI Bank' => 'ICICI Bank',
                        'HDFC Bank' => 'HDFC Bank',
                        'Axis Bank' => 'Axis Bank',
                        'IndusInd Bank' => 'IndusInd Bank',
                        'Kotak Mahindra Bank' => 'Kotak Mahindra Bank',
                        'Yes Bank' => 'Yes Bank',
                        'IDFC First Bank' => 'IDFC First Bank',
                        'Bandhan Bank' => 'Bandhan Bank',
                        'RBL Bank' => 'RBL Bank',
                        'Federal Bank' => 'Federal Bank',
                    ])
                    ->required(),
                TextInput::make('ac_branch')
                    ->label('Account Branch')
                    ->required(),
                TextInput::make('ac_ifsc')
                    ->label('Account IFSC')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('Employee')
            ->columns([
                TextColumn::make('emp_id')
                    ->searchable(),
                TextColumn::make('full_Name')
                    ->searchable(),
                TextColumn::make('first_Name')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('middle_Name')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('N/A')
                    ->searchable(),
                TextColumn::make('last_Name')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('type')
                    ->searchable(),
                TextColumn::make('mobile')
                    ->searchable(),
                TextColumn::make('employee_code')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('pan')
                    ->searchable(),
                TextColumn::make('gender')
                    ->searchable(),
                TextColumn::make('dob')
                    ->placeholder('N/A')
                    ->date()
                    ->searchable(),
                TextColumn::make('designation')
                    ->searchable(),
                TextColumn::make('grade')
                    ->searchable(),
                TextColumn::make('contributionMatrix.contribution_amount')
                    ->label('Monthly Rate')
                    ->money('INR')
                    ->badge()
                    ->color(fn ($state): string => $state !== null ? 'success' : 'danger')
                    ->placeholder('Unmapped')
                    ->sortable(),
                TextColumn::make('pay_band')
                    ->placeholder('N/A')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('grade_pay')
                    ->placeholder('N/A')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('date_of_joining')
                    ->date()
                    ->sortable(),
                TextColumn::make('dor')
                    ->date()
                    ->sortable(),
                TextColumn::make('gpf_nps')
                    ->placeholder('N/A')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')
                    ->label('Email address')
                    ->placeholder('N/A')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('present_address')
                    ->wrap()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('permanent_address')
                    ->wrap()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('pincode')
                    ->searchable(),
                TextColumn::make('district')
                    ->searchable(),
                TextColumn::make('ddo.ddoName')
                    ->label('Assigned DDO')
                    ->placeholder('None')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('active')
                    ->formatStateUsing(fn ($state): string => filter_var($state, FILTER_VALIDATE_BOOLEAN) ? 'Active' : 'Inactive')
                    ->badge()
                    ->color(fn ($state): string => filter_var($state, FILTER_VALIDATE_BOOLEAN) ? 'success' : 'danger')
                    ->sortable(),
                TextColumn::make('ac_number')
                    ->searchable(),
                TextColumn::make('ac_type')
                    ->searchable(),
                TextColumn::make('ac_name')
                    ->searchable(),
                TextColumn::make('ac_bank')
                    ->searchable(),
                TextColumn::make('ac_branch')
                    ->searchable(),
                TextColumn::make('ac_ifsc')
                    ->searchable(),
                TextColumn::make('createdBy.name')
                    ->label('Created By')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updatedBy.name')
                    ->label('Updated By')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deletedBy.name')
                    ->label('Deleted By')
                    ->placeholder('N/A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Employee Type')
                    ->options(ContributionMatrix::EMPLOYEE_TYPES),
                SelectFilter::make('grade')
                    ->label('Grade')
                    ->options(ContributionMatrix::GRADES),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulk_contribution')
                        ->label('Record Monthly Contribution')
                        ->icon(Heroicon::OutlinedBanknotes)
                        ->color('success')
                        ->modalHeading('Deposit Monthly Contribution for Selected Employees')
                        ->modalDescription('Contribution amounts are automatically assigned from the active Contribution Matrix based on each employee\'s Type and Grade.')
                        ->schema(fn (BulkAction $action): array => [
                            Grid::make(2)->schema([
                                Select::make('fin_year')
                                    ->label('Financial Year')
                                    ->options(ContributionRecorderService::financialYearOptions())
                                    ->default(ContributionRecorderService::defaultFinancialYear())
                                    ->required(),
                                Select::make('month')
                                    ->label('Contribution Month')
                                    ->options(ContributionRecorderService::monthOptions())
                                    ->default(now()->month)
                                    ->required(),
                                DatePicker::make('contribution_date')
                                    ->label('Treasury Deposit Date')
                                    ->default(today())
                                    ->maxDate(today())
                                    ->required()
                                    ->columnSpanFull(),
                            ]),
                            TextEntry::make('rate_summary')
                                ->label('Mapped Contribution Breakdown')
                                ->state(fn (): mixed => ContributionRecorderService::formatRateSummaryHtml($action->getSelectedRecords()))
                                ->html(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $result = ContributionRecorderService::recordBulk(
                                $records,
                                $data['fin_year'],
                                (int) $data['month'],
                                $data['contribution_date']
                            );

                            $month = (int) $data['month'];
                            $finYear = $data['fin_year'];

                            if ($result['created'] > 0) {
                                $totalFormatted = number_format($result['total_amount'], 2);
                                Notification::make()
                                    ->title('Contributions Recorded')
                                    ->body("Created {$result['created']} contribution record(s) totaling ₹{$totalFormatted} for Month {$month} ({$finYear}).".($result['skipped'] > 0 ? " ({$result['skipped']} skipped)" : ''))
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
                    ExportBulkAction::make()
                        ->exporter(EmployeeExporter::class),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (auth()->check() && ($ddo = auth()->user()->ddo)) {
            $query->where('ddo_id', $ddo->id);
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEmployees::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}

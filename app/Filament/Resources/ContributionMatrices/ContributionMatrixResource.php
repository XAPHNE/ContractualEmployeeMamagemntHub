<?php

namespace App\Filament\Resources\ContributionMatrices;

use App\Filament\Exports\ContributionMatrixExporter;
use App\Filament\Resources\ContributionMatrices\Pages\ManageContributionMatrices;
use App\Models\ContributionMatrix;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class ContributionMatrixResource extends Resource
{
    protected static ?string $model = ContributionMatrix::class;

    protected static ?string $navigationLabel = 'Contribution Matrix';

    protected static ?string $modelLabel = 'Contribution Matrix Rule';

    protected static ?string $pluralModelLabel = 'Contribution Matrix';

    protected static UnitEnum|string|null $navigationGroup = 'Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::active()->count();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('employee_type')
                    ->label('Employee Type')
                    ->options(ContributionMatrix::EMPLOYEE_TYPES)
                    ->live()
                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                        if ($state === 'Fixed Pay') {
                            $set('grade', null);
                        }
                    })
                    ->required(),

                Select::make('grade')
                    ->label('Employee Grade')
                    ->options(ContributionMatrix::GRADES)
                    ->placeholder('Flat Rate (All Grades)')
                    ->nullable()
                    ->required(fn (Get $get): bool => $get('employee_type') === 'Permanent')
                    ->disabled(fn (Get $get): bool => $get('employee_type') === 'Fixed Pay')
                    ->dehydrated()
                    ->helperText('Required for Permanent employees (Grades I–IV). Leave empty for Fixed Pay flat rate.')
                    ->rules([
                        fn (Get $get, ?ContributionMatrix $record = null): \Closure => function (string $attribute, $value, \Closure $fail) use ($get, $record): void {
                            $employeeType = $get('employee_type');
                            if (! filled($employeeType)) {
                                return;
                            }

                            $grade = $employeeType === 'Fixed Pay' ? null : (filled($value) ? $value : null);

                            $exists = ContributionMatrix::query()
                                ->whereRaw('LOWER(employee_type) = ?', [strtolower($employeeType)])
                                ->when(
                                    $grade === null,
                                    fn ($q) => $q->whereNull('grade'),
                                    fn ($q) => $q->where('grade', $grade)
                                )
                                ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                                ->exists();

                            if ($exists) {
                                $label = $grade ? "Grade {$grade}" : 'Flat Rate';
                                $fail("A contribution matrix rule already exists for {$employeeType} ({$label}).");
                            }
                        },
                    ]),

                TextInput::make('contribution_amount')
                    ->label('Monthly Contribution / Deduction Rate')
                    ->prefix('₹')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(999999)
                    ->step(0.01)
                    ->required(),

                TextInput::make('description')
                    ->label('Description / Remarks')
                    ->placeholder('e.g. Monthly health insurance deduction for Grade II')
                    ->maxLength(255)
                    ->nullable(),

                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true)
                    ->helperText('Only active rules are mapped to employees for DDO deductions.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('employee_type', 'asc')
            ->columns([
                TextColumn::make('employee_type')
                    ->label('Employee Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Permanent' => 'info',
                        'Fixed Pay' => 'warning',
                        default => 'gray',
                    })
                    ->sortable()
                    ->searchable(),

                TextColumn::make('grade')
                    ->label('Grade')
                    ->formatStateUsing(fn (?string $state): string => filled($state)
                        ? (ContributionMatrix::GRADES[$state] ?? "Grade {$state}")
                        : 'Flat Rate (All Grades)')
                    ->badge()
                    ->color(fn (?string $state): string => filled($state) ? 'primary' : 'gray')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('contribution_amount')
                    ->label('Monthly Rate')
                    ->money('INR')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('employees_count')
                    ->label('Mapped Employees')
                    ->counts('employees')
                    ->badge()
                    ->color('success')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Description')
                    ->placeholder('—')
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('updated_at')
                    ->label('Last Updated')
                    ->dateTime('M d, Y h:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('employee_type')
                    ->label('Employee Type')
                    ->options(ContributionMatrix::EMPLOYEE_TYPES),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalWidth('lg'),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(ContributionMatrixExporter::class),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContributionMatrices::route('/'),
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

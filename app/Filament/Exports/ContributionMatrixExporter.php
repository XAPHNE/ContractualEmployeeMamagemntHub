<?php

namespace App\Filament\Exports;

use App\Models\ContributionMatrix;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class ContributionMatrixExporter extends Exporter
{
    protected static ?string $model = ContributionMatrix::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('Rule ID'),
            ExportColumn::make('employee_type')->label('Employee Type'),
            ExportColumn::make('grade')
                ->label('Grade')
                ->formatStateUsing(fn (?string $state): string => filled($state)
                    ? (ContributionMatrix::GRADES[$state] ?? "Grade {$state}")
                    : 'Flat Rate (All Grades)'),
            ExportColumn::make('contribution_amount')->label('Monthly Rate'),
            ExportColumn::make('employees_count')->counts('employees')->label('Mapped Employees'),
            ExportColumn::make('is_active')
                ->label('Active')
                ->formatStateUsing(fn (mixed $state): string => $state ? 'Yes' : 'No'),
            ExportColumn::make('description')->label('Description'),
            ExportColumn::make('created_at')->label('Created At'),
            ExportColumn::make('createdBy.name')->label('Created By'),
            ExportColumn::make('updated_at')->label('Updated At'),
            ExportColumn::make('updatedBy.name')->label('Updated By'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your contribution matrix export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}


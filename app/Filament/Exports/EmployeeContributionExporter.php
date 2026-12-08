<?php

namespace App\Filament\Exports;

use App\Models\EmployeeContribution;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class EmployeeContributionExporter extends Exporter
{
    protected static ?string $model = EmployeeContribution::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('Contribution ID'),
            ExportColumn::make('employee.emp_id')->label('Employee ID'),
            ExportColumn::make('employee.full_Name')->label('Employee Name'),
            ExportColumn::make('employee.type')->label('Employee Type'),
            ExportColumn::make('employee.grade')->label('Grade'),
            ExportColumn::make('employee.ddo.ddoName')->label('Assigned DDO'),
            ExportColumn::make('fin_year')->label('Financial Year'),
            ExportColumn::make('month')->label('Month'),
            ExportColumn::make('contribution_amount')->label('Contribution Amount'),
            ExportColumn::make('contribution_date')->label('Contribution Date'),
            ExportColumn::make('created_at')->label('Created At'),
            ExportColumn::make('updated_at')->label('Updated At'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your employee contributions export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}


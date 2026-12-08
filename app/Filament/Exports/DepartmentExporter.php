<?php

namespace App\Filament\Exports;

use App\Models\Department;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class DepartmentExporter extends Exporter
{
    protected static ?string $model = Department::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('dept_id')->label('Dept ID'),
            ExportColumn::make('name')->label('Department Name'),
            ExportColumn::make('code')->label('Code'),
            ExportColumn::make('ddos_count')->counts('ddos')->label('Linked DDOs'),
            ExportColumn::make('created_at')->label('Created At'),
            ExportColumn::make('createdBy.name')->label('Created By'),
            ExportColumn::make('updated_at')->label('Updated At'),
            ExportColumn::make('updatedBy.name')->label('Updated By'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your department records export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}


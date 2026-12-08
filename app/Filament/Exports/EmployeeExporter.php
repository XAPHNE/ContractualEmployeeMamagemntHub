<?php

namespace App\Filament\Exports;

use App\Models\Employee;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class EmployeeExporter extends Exporter
{
    protected static ?string $model = Employee::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('emp_id')->label('Employee ID'),
            ExportColumn::make('full_Name')->label('Full Name'),
            ExportColumn::make('first_Name')->label('First Name'),
            ExportColumn::make('middle_Name')->label('Middle Name'),
            ExportColumn::make('last_Name')->label('Last Name'),
            ExportColumn::make('type')->label('Type'),
            ExportColumn::make('mobile')->label('Mobile'),
            ExportColumn::make('employee_code')->label('Employee Code'),
            ExportColumn::make('pan')->label('PAN'),
            ExportColumn::make('gender')->label('Gender'),
            ExportColumn::make('dob')->label('Date of Birth'),
            ExportColumn::make('designation')->label('Designation'),
            ExportColumn::make('grade')->label('Grade'),
            ExportColumn::make('pay_band')->label('Pay Band'),
            ExportColumn::make('grade_pay')->label('Grade Pay'),
            ExportColumn::make('contributionMatrix.contribution_amount')->label('Monthly Rate'),
            ExportColumn::make('date_of_joining')->label('Date of Joining'),
            ExportColumn::make('dor')->label('Date of Retirement'),
            ExportColumn::make('gpf_nps')->label('GPF/NPS'),
            ExportColumn::make('email')->label('Email'),
            ExportColumn::make('present_address')->label('Present Address'),
            ExportColumn::make('permanent_address')->label('Permanent Address'),
            ExportColumn::make('pincode')->label('Pincode'),
            ExportColumn::make('district')->label('District'),
            ExportColumn::make('ddo.ddoName')->label('Assigned DDO'),
            ExportColumn::make('active')
                ->label('Status')
                ->formatStateUsing(fn (mixed $state): string => filter_var($state, FILTER_VALIDATE_BOOLEAN) ? 'Active' : 'Inactive'),
            ExportColumn::make('ac_number')->label('Account Number'),
            ExportColumn::make('ac_type')->label('Account Type'),
            ExportColumn::make('ac_name')->label('Account Name'),
            ExportColumn::make('ac_bank')->label('Account Bank'),
            ExportColumn::make('ac_branch')->label('Account Branch'),
            ExportColumn::make('ac_ifsc')->label('Account IFSC'),
            ExportColumn::make('created_at')->label('Created At'),
            ExportColumn::make('createdBy.name')->label('Created By'),
            ExportColumn::make('updated_at')->label('Updated At'),
            ExportColumn::make('updatedBy.name')->label('Updated By'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your employee records export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}


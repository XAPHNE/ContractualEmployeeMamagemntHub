<?php

namespace App\Filament\Exports;

use App\Models\ApiLog;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class ApiLogExporter extends Exporter
{
    protected static ?string $model = ApiLog::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('Log ID'),
            ExportColumn::make('client_name')->label('Client Application'),
            ExportColumn::make('method')->label('HTTP Method'),
            ExportColumn::make('endpoint')->label('Endpoint'),
            ExportColumn::make('ip_address')->label('Caller IP'),
            ExportColumn::make('status_code')->label('Status Code'),
            ExportColumn::make('records_count')->label('Records Count'),
            ExportColumn::make('duration_ms')->label('Latency (ms)'),
            ExportColumn::make('request_params')
                ->label('Request Parameters')
                ->formatStateUsing(fn (mixed $state): string => is_array($state) ? json_encode($state) : (string) ($state ?? '')),
            ExportColumn::make('created_at')->label('Timestamp'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your API access logs export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }
}


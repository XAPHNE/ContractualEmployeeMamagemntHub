<?php

namespace App\Filament\Resources\ContributionMatrices\Pages;

use App\Filament\Resources\ContributionMatrices\ContributionMatrixResource;
use App\Models\ContributionMatrix;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageContributionMatrices extends ManageRecords
{
    protected static string $resource = ContributionMatrixResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_employees')
                ->label('Sync Employee Mappings')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => ! (auth()->user()?->isDdo() ?? false))
                ->requiresConfirmation()
                ->modalHeading('Re-sync All Employee Matrix Mappings')
                ->modalDescription('Re-evaluates every employee\'s Type and Grade against active Contribution Matrix rules.')
                ->action(function (): void {
                    $updated = ContributionMatrix::syncEmployeesForType();

                    Notification::make()
                        ->title('Employee Mappings Synced')
                        ->body("{$updated} employee record(s) updated to match current active matrix rules.")
                        ->success()
                        ->send();
                }),

            CreateAction::make()
                ->modalWidth('lg'),
        ];
    }
}


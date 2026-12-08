<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeadSubmissions\Pages;

use App\Enums\CrmSyncStatus;
use App\Filament\Resources\LeadSubmissions\LeadSubmissionResource;
use App\Filament\Support\CrmSyncHelper;
use App\Models\LeadSubmission;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewLeadSubmission extends ViewRecord
{
    protected static string $resource = LeadSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openInCrm')
                ->label('Открыть в Vtiger CRM')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->visible(function (): bool {
                    $record = $this->getRecord();

                    return $record instanceof LeadSubmission
                        && CrmSyncHelper::vtigerLeadUrl($record->vtiger_lead_id) !== null;
                })
                ->url(function (): ?string {
                    $record = $this->getRecord();

                    return $record instanceof LeadSubmission
                        ? CrmSyncHelper::vtigerLeadUrl($record->vtiger_lead_id)
                        : null;
                })
                ->openUrlInNewTab(),

            Action::make('retryCrmSync')
                ->label('Повторить отправку в CRM')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->requiresConfirmation()
                ->visible(function (): bool {
                    $record = $this->getRecord();

                    return $record instanceof LeadSubmission
                        && in_array($record->crm_status, [CrmSyncStatus::Failed, CrmSyncStatus::Pending], true);
                })
                ->action(function (): void {
                    $record = $this->getRecord();

                    if ($record instanceof LeadSubmission) {
                        CrmSyncHelper::retryLeadSync($record);
                    }
                }),
        ];
    }
}

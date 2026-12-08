<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Enums\CrmSyncStatus;
use App\Models\LeadSubmission;
use App\Services\CatalogCacheService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

final class CrmSyncHelper
{
    public static function syncCatalogHeaderAction(): Action
    {
        return Action::make('syncCrmCatalog')
            ->label('Синхронизировать с CRM')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Синхронизация каталога с Vtiger CRM')
            ->modalDescription('Обновить цены, пакеты, дополнительные услуги и FAQ из Vtiger CRM и сбросить кэш сайта?')
            ->modalSubmitActionLabel('Синхронизировать')
            ->action(static function (): void {
                // Stage 4 will wire App\Actions\Crm\SyncCrmCatalogAction here.
                resolve(CatalogCacheService::class)->forgetAllCatalog();

                Notification::make()
                    ->title('Синхронизация с Vtiger CRM будет подключена на этапе 4')
                    ->body('Кэш каталога и FAQ на сайте успешно сброшен.')
                    ->info()
                    ->send();
            });
    }

    public static function retryLeadSync(LeadSubmission $lead): void
    {
        // Stage 4 will dispatch PushLeadToVtigerJob here after resetting status.
        $lead->update([
            'crm_status' => CrmSyncStatus::Pending,
            'crm_last_error' => null,
        ]);

        Notification::make()
            ->title('Статус заявки переведён в «Ожидает отправки»')
            ->body('Автоматическая отправка в Vtiger CRM будет подключена на этапе 4.')
            ->info()
            ->send();
    }

    public static function vtigerLeadUrl(?string $vtigerLeadId): ?string
    {
        if ($vtigerLeadId === null || trim($vtigerLeadId) === '') {
            return null;
        }

        $baseUrl = config('services.vtiger.url');

        if (! is_string($baseUrl) || trim($baseUrl) === '') {
            return null;
        }

        $recordId = str_contains($vtigerLeadId, 'x')
            ? substr($vtigerLeadId, (int) strpos($vtigerLeadId, 'x') + 1)
            : trim($vtigerLeadId);

        if ($recordId === '') {
            return null;
        }

        return rtrim($baseUrl, '/').'/index.php?module=Leads&view=Detail&record='.urlencode($recordId);
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Actions\Crm\SyncCrmCatalogAction;
use App\Enums\CrmSyncStatus;
use App\Enums\LeadFormId;
use App\Jobs\SyncCallTrackingLeadToVtigerJob;
use App\Jobs\SyncLeadToVtigerJob;
use App\Models\LeadSubmission;
use App\Services\CatalogCacheService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Log;
use Throwable;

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
                self::executeCatalogSync();
            });
    }

    public static function executeCatalogSync(): void
    {
        try {
            $result = SyncCrmCatalogAction::make()->handle();
        } catch (Throwable $exception) {
            Log::error('Manual Vtiger catalog synchronization failed in Filament.', [
                'error' => $exception->getMessage(),
            ]);

            Notification::make()
                ->title('Ошибка синхронизации с Vtiger CRM')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        if (! $result->synced) {
            resolve(CatalogCacheService::class)->forgetAllCatalog();

            Notification::make()
                ->title('Интеграция с Vtiger CRM отключена')
                ->body('Установите VTIGER_ENABLED=true для синка. Локальный кэш каталога и FAQ сброшен.')
                ->warning()
                ->send();

            return;
        }

        $summary = sprintf(
            'Пакеты: %d обн. / %d созд. / %d скрыто · Услуги: %d обн. / %d созд. / %d скрыто · FAQ: %d обн. / %d созд. / %d скрыто.',
            $result->packagesUpdated,
            $result->packagesCreated,
            $result->packagesDeactivated,
            $result->servicesUpdated,
            $result->servicesCreated,
            $result->servicesDeactivated,
            $result->faqsUpdated,
            $result->faqsCreated,
            $result->faqsDeactivated,
        );

        Notification::make()
            ->title('Каталог и FAQ синхронизированы с Vtiger CRM')
            ->body($summary)
            ->success()
            ->send();
    }

    public static function retryLeadSync(LeadSubmission $lead): void
    {
        $lead->update([
            'crm_status' => CrmSyncStatus::Pending,
            'crm_last_error' => null,
        ]);

        if ($lead->form_id === LeadFormId::Call) {
            dispatch(new SyncCallTrackingLeadToVtigerJob($lead->id))->afterCommit();
        } else {
            dispatch(new SyncLeadToVtigerJob($lead->id))->afterCommit();
        }

        Notification::make()
            ->title('Заявка поставлена в очередь на отправку в Vtiger CRM')
            ->body(sprintf('Внешний ID: %s. Статус переведён в «Ожидает отправки».', $lead->external_lead_id))
            ->info()
            ->send();
    }

    public static function vtigerLeadUrl(?string $vtigerLeadId): ?string
    {
        if ($vtigerLeadId === null || trim($vtigerLeadId) === '') {
            return null;
        }

        $baseUrl = config('vtiger.crm_public_url');

        if (! is_string($baseUrl) || trim($baseUrl) === '') {
            $baseUrl = config('services.vtiger.url');
        }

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

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Crm\SyncCrmCatalogAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Description('Synchronize packages, addon services, and FAQs from Vtiger CRM into the local database mirror and refresh caches.')]
#[Signature('crm:sync-catalog')]
class SyncCrmCatalogCommand extends Command
{
    public function handle(SyncCrmCatalogAction $syncAction): int
    {
        try {
            $result = $syncAction->handle();
        } catch (Throwable $exception) {
            Log::error('Vtiger catalog synchronization failed.', [
                'error' => $exception->getMessage(),
            ]);

            $this->components->error('Vtiger CRM catalog sync failed: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (! $result->synced) {
            $this->components->warn($result->skippedReason ?? 'Vtiger CRM catalog sync skipped.');

            return self::SUCCESS;
        }

        $this->components->info('Vtiger CRM catalog synchronized successfully.');

        $this->table(
            ['Entity', 'Updated', 'Created', 'Deactivated'],
            [
                ['Packages (Products)', (string) $result->packagesUpdated, (string) $result->packagesCreated, (string) $result->packagesDeactivated],
                ['Addon Services (Services)', (string) $result->servicesUpdated, (string) $result->servicesCreated, (string) $result->servicesDeactivated],
                ['FAQs (Faq)', (string) $result->faqsUpdated, (string) $result->faqsCreated, (string) $result->faqsDeactivated],
            ],
        );

        return self::SUCCESS;
    }
}

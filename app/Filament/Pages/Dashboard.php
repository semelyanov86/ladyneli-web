<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Support\CrmSyncHelper;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected function getHeaderActions(): array
    {
        return [
            CrmSyncHelper::syncCatalogHeaderAction(),
        ];
    }
}

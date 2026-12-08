<?php

declare(strict_types=1);

namespace App\Filament\Resources\AddonServices\Pages;

use App\Filament\Resources\AddonServices\AddonServiceResource;
use App\Filament\Support\CrmSyncHelper;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAddonServices extends ListRecords
{
    protected static string $resource = AddonServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CrmSyncHelper::syncCatalogHeaderAction(),
            CreateAction::make(),
        ];
    }
}

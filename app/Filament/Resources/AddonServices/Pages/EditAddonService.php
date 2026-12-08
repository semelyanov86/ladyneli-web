<?php

declare(strict_types=1);

namespace App\Filament\Resources\AddonServices\Pages;

use App\Filament\Resources\AddonServices\AddonServiceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAddonService extends EditRecord
{
    protected static string $resource = AddonServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

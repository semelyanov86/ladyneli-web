<?php

declare(strict_types=1);

namespace App\Filament\Resources\AddonServices\Pages;

use App\Filament\Resources\AddonServices\AddonServiceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAddonService extends CreateRecord
{
    protected static string $resource = AddonServiceResource::class;
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\Packages\Pages;

use App\Filament\Resources\Packages\PackageResource;
use App\Filament\Support\SitePreviewUrl;
use App\Models\Package;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPackage extends EditRecord
{
    protected static string $resource = PackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openOnSite')
                ->label('Открыть на сайте')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(function (): string {
                    $record = $this->getRecord();

                    return $record instanceof Package ? SitePreviewUrl::forPackage($record) : url('/');
                })
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}

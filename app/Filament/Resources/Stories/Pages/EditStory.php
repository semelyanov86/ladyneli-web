<?php

declare(strict_types=1);

namespace App\Filament\Resources\Stories\Pages;

use App\Filament\Resources\Stories\StoryResource;
use App\Filament\Support\SitePreviewUrl;
use App\Models\Story;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditStory extends EditRecord
{
    protected static string $resource = StoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openOnSite')
                ->label('Открыть на сайте')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(function (): string {
                    $record = $this->getRecord();

                    return $record instanceof Story ? SitePreviewUrl::forStory($record) : url('/');
                })
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeadSubmissions\Pages;

use App\Filament\Resources\LeadSubmissions\LeadSubmissionResource;
use Filament\Resources\Pages\ListRecords;

class ListLeadSubmissions extends ListRecords
{
    protected static string $resource = LeadSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\CrmSyncStatus;
use App\Enums\LeadFormId;
use App\Enums\Locale;
use App\Filament\Resources\LeadSubmissions\LeadSubmissionResource;
use App\Models\LeadSubmission;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentLeadsWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Последние 10 заявок')
            ->query(
                LeadSubmission::query()
                    ->latest('created_at')
                    ->limit(10)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i'),

                TextColumn::make('form_id')
                    ->label('Форма')
                    ->badge()
                    ->formatStateUsing(static fn (LeadFormId|string|null $state): string => $state instanceof LeadFormId ? $state->value : (string) $state)
                    ->color('primary'),

                TextColumn::make('full_name')
                    ->label('Имя')
                    ->state(static fn (LeadSubmission $record): string => trim(($record->first_name ?? '').' '.($record->last_name ?? '')) ?: 'Без имени'),

                TextColumn::make('contact')
                    ->label('Контакт')
                    ->state(static fn (LeadSubmission $record): string => $record->phone ?: ($record->email ?: '—'))
                    ->description(static fn (LeadSubmission $record): string => (string) ($record->contact_channel ?? '—')),

                TextColumn::make('city')
                    ->label('Город / пакет')
                    ->placeholder('—')
                    ->description(static fn (LeadSubmission $record): string => (string) ($record->package_tier ?? '—')),

                TextColumn::make('locale')
                    ->label('Язык')
                    ->badge()
                    ->formatStateUsing(static function (Locale|string|null $state): string {
                        $locale = $state instanceof Locale ? $state : Locale::fromString(is_string($state) ? $state : null);

                        return strtoupper($locale->value);
                    })
                    ->color('gray'),

                TextColumn::make('crm_status')
                    ->label('CRM')
                    ->badge()
                    ->formatStateUsing(static fn (CrmSyncStatus|string|null $state): string => LeadSubmissionResource::statusLabel($state))
                    ->color(static fn (CrmSyncStatus|string|null $state): string => LeadSubmissionResource::statusColor($state)),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('Открыть')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(static fn (LeadSubmission $record): string => LeadSubmissionResource::getUrl('view', ['record' => $record])),
            ])
            ->emptyStateHeading('Заявок пока нет')
            ->emptyStateDescription('После отправки форм на сайте (F01–F06) новые лиды появятся здесь автоматически.');
    }
}

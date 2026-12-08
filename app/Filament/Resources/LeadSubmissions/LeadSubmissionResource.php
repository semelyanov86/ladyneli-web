<?php

declare(strict_types=1);

namespace App\Filament\Resources\LeadSubmissions;

use App\Enums\CrmSyncStatus;
use App\Enums\LeadFormId;
use App\Enums\Locale;
use App\Filament\Resources\LeadSubmissions\Pages\ListLeadSubmissions;
use App\Filament\Resources\LeadSubmissions\Pages\ViewLeadSubmission;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\CrmSyncHelper;
use App\Models\LeadSubmission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class LeadSubmissionResource extends Resource
{
    protected static ?string $model = LeadSubmission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::LeadsAndCrm;

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Заявка';

    protected static ?string $pluralModelLabel = 'Заявки (Лиды)';

    protected static ?string $navigationLabel = 'Заявки (Лиды)';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $attentionCount = LeadSubmission::query()
            ->whereIn('crm_status', [CrmSyncStatus::Pending->value, CrmSyncStatus::Failed->value])
            ->count();

        return $attentionCount > 0 ? (string) $attentionCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $hasFailed = LeadSubmission::query()->failedSync()->exists();

        return $hasFailed ? 'danger' : 'warning';
    }

    public static function getRecordTitle(?Model $record): ?string
    {
        if (! $record instanceof LeadSubmission) {
            return null;
        }

        $name = trim(($record->first_name ?? '').' '.($record->last_name ?? ''));

        return $name !== '' ? $name : $record->external_lead_id;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Синхронизация с Vtiger CRM')
                    ->icon(Heroicon::OutlinedCloudArrowUp)
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('crm_status')
                                ->label('Статус синка')
                                ->badge()
                                ->formatStateUsing(static fn (CrmSyncStatus|string|null $state): string => self::statusLabel($state))
                                ->color(static fn (CrmSyncStatus|string|null $state): string => self::statusColor($state)),

                            TextEntry::make('vtiger_lead_id')
                                ->label('Лид в Vtiger CRM')
                                ->placeholder('Ещё не создан')
                                ->url(static fn (LeadSubmission $record): ?string => CrmSyncHelper::vtigerLeadUrl($record->vtiger_lead_id))
                                ->openUrlInNewTab()
                                ->color(static fn (LeadSubmission $record): ?string => CrmSyncHelper::vtigerLeadUrl($record->vtiger_lead_id) !== null ? 'primary' : null),

                            TextEntry::make('crm_attempts')
                                ->label('Попыток отправки')
                                ->numeric(),

                            TextEntry::make('crm_synced_at')
                                ->label('Отправлено в CRM')
                                ->dateTime('d.m.Y H:i:s')
                                ->placeholder('—'),
                        ]),

                        TextEntry::make('crm_last_error')
                            ->label('Текст последней ошибки CRM')
                            ->color('danger')
                            ->visible(static fn (LeadSubmission $record): bool => filled($record->crm_last_error))
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Контакты пары')
                    ->icon(Heroicon::OutlinedUser)
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('full_name')
                                ->label('Имя и фамилия')
                                ->state(static fn (LeadSubmission $record): string => trim(($record->first_name ?? '').' '.($record->last_name ?? '')) ?: '—'),

                            TextEntry::make('phone')
                                ->label('Телефон / мессенджер')
                                ->placeholder('—')
                                ->copyable(),

                            TextEntry::make('email')
                                ->label('Email')
                                ->placeholder('—')
                                ->copyable(),

                            TextEntry::make('contact_channel')
                                ->label('Предпочитаемый канал')
                                ->badge()
                                ->color('info')
                                ->placeholder('—'),

                            TextEntry::make('locale')
                                ->label('Язык сайта')
                                ->badge()
                                ->formatStateUsing(static function (Locale|string|null $state): string {
                                    $locale = $state instanceof Locale ? $state : Locale::fromString(is_string($state) ? $state : null);

                                    return strtoupper($locale->value).' — '.$locale->nativeLabel();
                                }),

                            TextEntry::make('created_at')
                                ->label('Дата поступления')
                                ->dateTime('d.m.Y H:i:s'),

                            TextEntry::make('external_lead_id')
                                ->label('Внешний ID заявки')
                                ->copyable()
                                ->columnSpan(2),
                        ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Детали анкеты и запроса')
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('form_id')
                                ->label('Форма')
                                ->badge()
                                ->color('primary')
                                ->formatStateUsing(static fn (LeadFormId|string|null $state): string => $state instanceof LeadFormId ? $state->label() : (string) $state),

                            TextEntry::make('city')
                                ->label('Город')
                                ->placeholder('Не выбран'),

                            TextEntry::make('package_tier')
                                ->label('Пакет / формат')
                                ->placeholder('Не выбран'),

                            TextEntry::make('desired_date')
                                ->label('Желаемая дата')
                                ->date('d.m.Y')
                                ->placeholder('—'),

                            TextEntry::make('desired_date_note')
                                ->label('Комментарий по дате')
                                ->placeholder('—')
                                ->columnSpan(2),

                            TextEntry::make('partner1_citizenship')
                                ->label('Гражданство партнёра 1')
                                ->placeholder('—'),

                            TextEntry::make('partner2_citizenship')
                                ->label('Гражданство партнёра 2')
                                ->placeholder('—'),

                            TextEntry::make('legalization_country')
                                ->label('Страна легализации')
                                ->placeholder('—'),
                        ]),

                        TextEntry::make('inquiry_topics')
                            ->label('Отмеченные темы запроса')
                            ->badge()
                            ->placeholder('—')
                            ->columnSpanFull(),

                        TextEntry::make('message')
                            ->label('Сообщение от пары')
                            ->placeholder('—')
                            ->columnSpanFull(),

                        KeyValueEntry::make('form_payload_flat')
                            ->label('Дополнительные ответы анкеты')
                            ->keyLabel('Поле')
                            ->valueLabel('Значение')
                            ->state(static fn (LeadSubmission $record): array => self::flattenArray($record->form_payload))
                            ->visible(static fn (LeadSubmission $record): bool => is_array($record->form_payload) && $record->form_payload !== [])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Маркетинговая атрибуция и GDPR')
                    ->icon(Heroicon::OutlinedChartBar)
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('lead_source')
                                ->label('Источник (lead_source)')
                                ->badge()
                                ->color('gray')
                                ->placeholder('—'),

                            TextEntry::make('attribution_gclid')
                                ->label('GCLID')
                                ->state(static fn (LeadSubmission $record): ?string => self::attributionValue($record, 'gclid'))
                                ->placeholder('—')
                                ->copyable(),

                            TextEntry::make('attribution_source_page')
                                ->label('Страница отправки (source_page)')
                                ->state(static fn (LeadSubmission $record): ?string => self::attributionValue($record, 'source_page') ?? self::attributionValue($record, 'landing_page'))
                                ->placeholder('—'),

                            TextEntry::make('attribution_source_article')
                                ->label('Статья (source_article)')
                                ->state(static fn (LeadSubmission $record): ?string => self::attributionValue($record, 'source_article'))
                                ->placeholder('—'),

                            TextEntry::make('attribution_cta_id')
                                ->label('Кнопка / CTA ID')
                                ->state(static fn (LeadSubmission $record): ?string => self::attributionValue($record, 'cta_id'))
                                ->placeholder('—'),

                            IconEntry::make('consent_analytics')
                                ->label('Согласие на аналитику (GDPR)')
                                ->boolean(),

                            IconEntry::make('consent_marketing')
                                ->label('Согласие на маркетинг (GDPR)')
                                ->boolean(),

                            TextEntry::make('ip_hash')
                                ->label('Хэш IP (SHA-256)')
                                ->limit(20)
                                ->placeholder('—'),
                        ]),

                        KeyValueEntry::make('attribution_flat')
                            ->label('Полные UTM-метки (First / Last Touch) и параметры атрибуции')
                            ->keyLabel('Параметр')
                            ->valueLabel('Значение')
                            ->state(static fn (LeadSubmission $record): array => self::flattenArray($record->attribution))
                            ->visible(static fn (LeadSubmission $record): bool => is_array($record->attribution) && $record->attribution !== [])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),

                TextColumn::make('form_id')
                    ->label('Форма')
                    ->badge()
                    ->formatStateUsing(static fn (LeadFormId|string|null $state): string => $state instanceof LeadFormId ? $state->value : (string) $state)
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('full_name')
                    ->label('Имя')
                    ->state(static fn (LeadSubmission $record): string => trim(($record->first_name ?? '').' '.($record->last_name ?? '')) ?: 'Без имени')
                    ->description(static fn (LeadSubmission $record): string => $record->external_lead_id)
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('external_lead_id', 'like', "%{$search}%")
                            ->orWhere('vtiger_lead_id', 'like', "%{$search}%");
                    })),

                TextColumn::make('contact')
                    ->label('Контакт и канал')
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

                TextColumn::make('lead_source')
                    ->label('Источник')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('crm_status')
                    ->label('CRM')
                    ->badge()
                    ->formatStateUsing(static fn (CrmSyncStatus|string|null $state): string => self::statusLabel($state))
                    ->color(static fn (CrmSyncStatus|string|null $state): string => self::statusColor($state))
                    ->description(static fn (LeadSubmission $record): ?string => $record->vtiger_lead_id)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('crm_status')
                    ->label('Статус CRM')
                    ->options([
                        CrmSyncStatus::Pending->value => 'Ожидает (Pending)',
                        CrmSyncStatus::Synced->value => 'Синхронизирован (Synced)',
                        CrmSyncStatus::Failed->value => 'Ошибка (Failed)',
                    ]),

                SelectFilter::make('form_id')
                    ->label('Форма')
                    ->options(self::formOptions()),

                SelectFilter::make('locale')
                    ->label('Язык')
                    ->options(self::localeOptions()),
            ])
            ->recordActions([
                ViewAction::make()->label('Открыть'),
                Action::make('retryCrmSync')
                    ->label('Повторить в CRM')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(static fn (LeadSubmission $record): bool => in_array($record->crm_status, [CrmSyncStatus::Failed, CrmSyncStatus::Pending], true))
                    ->action(static fn (LeadSubmission $record) => CrmSyncHelper::retryLeadSync($record)),
            ])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeadSubmissions::route('/'),
            'view' => ViewLeadSubmission::route('/{record}'),
        ];
    }

    public static function statusLabel(CrmSyncStatus|string|null $status): string
    {
        $resolved = $status instanceof CrmSyncStatus
            ? $status
            : CrmSyncStatus::tryFrom(is_string($status) ? $status : '');

        return match ($resolved) {
            CrmSyncStatus::Pending => 'Pending',
            CrmSyncStatus::Synced => 'Synced',
            CrmSyncStatus::Failed => 'Failed',
            null => '—',
        };
    }

    public static function statusColor(CrmSyncStatus|string|null $status): string
    {
        $resolved = $status instanceof CrmSyncStatus
            ? $status
            : CrmSyncStatus::tryFrom(is_string($status) ? $status : '');

        return match ($resolved) {
            CrmSyncStatus::Pending => 'warning',
            CrmSyncStatus::Synced => 'success',
            CrmSyncStatus::Failed => 'danger',
            null => 'gray',
        };
    }

    private static function attributionValue(LeadSubmission $record, string $key): ?string
    {
        $attribution = $record->attribution;

        if (! is_array($attribution)) {
            return null;
        }

        $direct = $attribution[$key] ?? null;

        if (is_string($direct) && trim($direct) !== '') {
            return $direct;
        }

        foreach (['last_touch', 'first_touch'] as $nestedKey) {
            $nested = $attribution[$nestedKey] ?? null;

            if (is_array($nested) && isset($nested[$key]) && is_string($nested[$key]) && trim($nested[$key]) !== '') {
                return $nested[$key];
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private static function flattenArray(mixed $data, string $prefix = ''): array
    {
        if (! is_array($data)) {
            return [];
        }

        $result = [];

        foreach ($data as $key => $value) {
            $fullKey = $prefix === '' ? (string) $key : "{$prefix}.{$key}";

            if (is_array($value)) {
                $nested = self::flattenArray($value, $fullKey);
                $result = [...$result, ...$nested];

                continue;
            }

            if (is_bool($value)) {
                $result[$fullKey] = $value ? 'Да' : 'Нет';

                continue;
            }

            if (is_scalar($value) && trim((string) $value) !== '') {
                $result[$fullKey] = (string) $value;
            }
        }

        return $result;
    }

    /**
     * @return array<string, string>
     */
    private static function formOptions(): array
    {
        $options = [];

        foreach (LeadFormId::cases() as $form) {
            $options[$form->value] = $form->label();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function localeOptions(): array
    {
        $options = [];

        foreach (Locale::supported() as $locale) {
            $options[$locale->value] = strtoupper($locale->value).' — '.$locale->nativeLabel();
        }

        return $options;
    }
}

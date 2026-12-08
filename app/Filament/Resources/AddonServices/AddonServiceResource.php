<?php

declare(strict_types=1);

namespace App\Filament\Resources\AddonServices;

use App\Enums\AddonCategory;
use App\Enums\Locale;
use App\Filament\Resources\AddonServices\Pages\CreateAddonService;
use App\Filament\Resources\AddonServices\Pages\EditAddonService;
use App\Filament\Resources\AddonServices\Pages\ListAddonServices;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\TranslatableTabs;
use App\Models\AddonService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AddonServiceResource extends Resource
{
    protected static ?string $model = AddonService::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquaresPlus;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'Дополнительная услуга';

    protected static ?string $pluralModelLabel = 'Дополнительные услуги';

    protected static ?string $navigationLabel = 'Дополнительные услуги';

    /** @var array<string, string> */
    private const array CITY_SCOPE_OPTIONS = [
        'all' => 'Все города (All)',
        'tbilisi' => 'Тбилиси (Tbilisi)',
        'batumi' => 'Батуми (Batumi)',
        'kutaisi' => 'Кутаиси (Kutaisi)',
    ];

    /** @var array<string, string> */
    private const array PRICE_UNIT_OPTIONS = [
        'per_order' => 'За заказ (per_order)',
        'per_document' => 'За документ (per_document)',
        'per_hour' => 'За час (per_hour)',
        'per_route' => 'За маршрут (per_route)',
    ];

    public static function getRecordTitle(?Model $record): ?string
    {
        if (! $record instanceof AddonService) {
            return null;
        }

        return $record->getTranslation('title', Locale::Ru) ?? $record->slug;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Данные из Vtiger CRM (модуль Services)')
                    ->description('Цены EUR, единица расчёта, охват по городам и активность синхронизируются с Vtiger CRM.')
                    ->icon(Heroicon::OutlinedCloudArrowDown)
                    ->iconColor('info')
                    ->afterHeader([
                        TextEntry::make('crm_sync_indicator')
                            ->hiddenLabel()
                            ->badge()
                            ->state(static fn (?AddonService $record): string => filled($record?->vtiger_id) || $record?->synced_at !== null
                                ? 'CRM Synced'
                                : (filled($record?->crm_code) ? 'Готова к CRM Sync' : 'Локальная'))
                            ->color(static fn (?AddonService $record): string => filled($record?->vtiger_id) || $record?->synced_at !== null
                                ? 'success'
                                : (filled($record?->crm_code) ? 'info' : 'gray')),
                    ])
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('crm_code')
                                ->label('CRM-код (ln_web_code)')
                                ->placeholder('ADDON-URGENT-APOSTILLE')
                                ->maxLength(64)
                                ->unique(ignoreRecord: true),

                            TextInput::make('vtiger_id')
                                ->label('Vtiger ID')
                                ->disabled()
                                ->dehydrated(false)
                                ->placeholder('Ожидает синхронизации'),

                            DateTimePicker::make('synced_at')
                                ->label('Синхронизирована с CRM')
                                ->disabled()
                                ->dehydrated(false),

                            TextInput::make('slug')
                                ->label('URL-слаг')
                                ->required()
                                ->maxLength(120)
                                ->unique(ignoreRecord: true)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),

                            Select::make('category')
                                ->label('Категория услуги')
                                ->options(self::categoryOptions())
                                ->required(),

                            Select::make('city_scope')
                                ->label('Охват по городам')
                                ->options(self::CITY_SCOPE_OPTIONS)
                                ->default('all')
                                ->required(),

                            TextInput::make('price_eur')
                                ->label('Цена (EUR)')
                                ->numeric()
                                ->minValue(0)
                                ->suffix('€')
                                ->required(),

                            Select::make('price_unit')
                                ->label('Единица расчёта')
                                ->options(self::PRICE_UNIT_OPTIONS)
                                ->default('per_order')
                                ->required(),

                            TextInput::make('sort_order')
                                ->label('Порядок сортировки')
                                ->numeric()
                                ->integer()
                                ->default(10)
                                ->required(),

                            Toggle::make('price_is_from')
                                ->label('Цена «от» (price_is_from)')
                                ->default(false)
                                ->inline(false),

                            Toggle::make('is_active')
                                ->label('Активна на сайте')
                                ->default(true)
                                ->inline(false),
                        ]),
                    ])
                    ->columnSpanFull(),

                TranslatableTabs::make(
                    label: 'Маркетинговые переводы услуги (7 языков)',
                    schemaForLocale: static function (Locale $locale): array {
                        $code = $locale->value;
                        $isPrimary = $locale === Locale::Ru;

                        return [
                            TextInput::make("title.{$code}")
                                ->label('Название услуги')
                                ->required($isPrimary)
                                ->maxLength(200),

                            Textarea::make("description.{$code}")
                                ->label('Описание услуги')
                                ->rows(3),

                            Textarea::make("note.{$code}")
                                ->label('Примечание / условия')
                                ->rows(2),
                        ];
                    },
                    trackedAttributes: ['title', 'description'],
                ),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label('Услуга (RU)')
                    ->state(static fn (AddonService $record): string => $record->getTranslation('title', Locale::Ru) ?? $record->slug)
                    ->description(static fn (AddonService $record): string => $record->crm_code ?? $record->slug)
                    ->wrap()
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('slug', 'like', "%{$search}%")
                            ->orWhere('crm_code', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%");
                    })),

                TextColumn::make('category')
                    ->label('Категория')
                    ->badge()
                    ->formatStateUsing(static fn (AddonCategory|string|null $state): string => $state instanceof AddonCategory ? $state->label() : (string) $state)
                    ->color('primary'),

                TextColumn::make('city_scope')
                    ->label('Города')
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => self::CITY_SCOPE_OPTIONS[$state ?? 'all'] ?? (string) $state)
                    ->color('gray'),

                TextColumn::make('price_eur')
                    ->label('Цена EUR')
                    ->state(static function (AddonService $record): string {
                        $amount = number_format((float) $record->price_eur, 0, '.', ' ');

                        return ($record->price_is_from ? 'от ' : '')."{$amount} €";
                    })
                    ->description(static fn (AddonService $record): string => self::PRICE_UNIT_OPTIONS[$record->price_unit ?? ''] ?? (string) $record->price_unit)
                    ->sortable(),

                TextColumn::make('crm_sync_state')
                    ->label('CRM')
                    ->badge()
                    ->state(static fn (AddonService $record): string => filled($record->vtiger_id) || $record->synced_at !== null
                        ? 'CRM Synced'
                        : (filled($record->crm_code) ? 'Код задан' : 'Локальная'))
                    ->color(static fn (AddonService $record): string => filled($record->vtiger_id) || $record->synced_at !== null
                        ? 'success'
                        : (filled($record->crm_code) ? 'info' : 'gray')),

                ToggleColumn::make('is_active')
                    ->label('Активна')
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Сортировка')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Категория')
                    ->options(self::categoryOptions()),

                SelectFilter::make('city_scope')
                    ->label('Город')
                    ->options(self::CITY_SCOPE_OPTIONS),

                TernaryFilter::make('is_active')
                    ->label('Активность'),
            ])
            ->recordActions([
                EditAction::make()->label('Редактировать'),
                DeleteAction::make()->label('Удалить'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAddonServices::route('/'),
            'create' => CreateAddonService::route('/create'),
            'edit' => EditAddonService::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function categoryOptions(): array
    {
        $options = [];

        foreach (AddonCategory::cases() as $category) {
            $options[$category->value] = $category->label();
        }

        return $options;
    }
}

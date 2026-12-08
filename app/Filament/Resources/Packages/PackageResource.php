<?php

declare(strict_types=1);

namespace App\Filament\Resources\Packages;

use App\Enums\Locale;
use App\Enums\PackageFormat;
use App\Enums\PackageTier;
use App\Filament\Resources\Packages\Pages\CreatePackage;
use App\Filament\Resources\Packages\Pages\EditPackage;
use App\Filament\Resources\Packages\Pages\ListPackages;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\SitePreviewUrl;
use App\Filament\Support\TranslatableTabs;
use App\Models\City;
use App\Models\Package;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PackageResource extends Resource
{
    protected static ?string $model = Package::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Пакет';

    protected static ?string $pluralModelLabel = 'Пакеты';

    protected static ?string $navigationLabel = 'Пакеты';

    public static function getRecordTitle(?Model $record): ?string
    {
        if (! $record instanceof Package) {
            return null;
        }

        return $record->getTranslation('title', Locale::Ru) ?? $record->slug;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Данные из Vtiger CRM (коммерческие параметры)')
                    ->description('Источник истины по ценам EUR и активности — модуль Products в Vtiger CRM. При синхронизации эти поля обновляются автоматически.')
                    ->icon(Heroicon::OutlinedCloudArrowDown)
                    ->iconColor('info')
                    ->afterHeader([
                        TextEntry::make('crm_sync_indicator')
                            ->hiddenLabel()
                            ->badge()
                            ->state(static fn (?Package $record): string => filled($record?->vtiger_id) || $record?->synced_at !== null
                                ? 'CRM Synced'
                                : (filled($record?->crm_code) ? 'Готов к CRM Sync' : 'Локальный'))
                            ->color(static fn (?Package $record): string => filled($record?->vtiger_id) || $record?->synced_at !== null
                                ? 'success'
                                : (filled($record?->crm_code) ? 'info' : 'gray')),
                    ])
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('crm_code')
                                ->label('CRM-код (ln_web_code)')
                                ->placeholder('PKG-TBILISI-MIN')
                                ->maxLength(64)
                                ->unique(ignoreRecord: true),

                            TextInput::make('vtiger_id')
                                ->label('Vtiger ID')
                                ->disabled()
                                ->dehydrated(false)
                                ->placeholder('Ожидает синхронизации'),

                            DateTimePicker::make('synced_at')
                                ->label('Синхронизирован с CRM')
                                ->disabled()
                                ->dehydrated(false),

                            Select::make('city_id')
                                ->label('Город')
                                ->relationship('city', 'slug')
                                ->getOptionLabelFromRecordUsing(
                                    static fn (City $record): string => $record->getTranslation('name', Locale::Ru) ?? $record->slug,
                                )
                                ->preload()
                                ->required(),

                            TextInput::make('slug')
                                ->label('URL-слаг')
                                ->required()
                                ->maxLength(120)
                                ->unique(ignoreRecord: true)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),

                            TextInput::make('processing_days')
                                ->label('Сроки оформления')
                                ->placeholder('1–4 рабочих дня')
                                ->maxLength(120),

                            Select::make('tier')
                                ->label('Уровень пакета (Tier)')
                                ->options(self::tierOptions())
                                ->required(),

                            Select::make('format')
                                ->label('Формат (Format)')
                                ->options(self::formatOptions())
                                ->required(),

                            TextInput::make('sort_order')
                                ->label('Порядок сортировки')
                                ->numeric()
                                ->integer()
                                ->default(10)
                                ->required(),

                            TextInput::make('price_eur')
                                ->label('Цена (EUR)')
                                ->numeric()
                                ->minValue(0)
                                ->suffix('€')
                                ->required(),

                            TextInput::make('weekend_price_eur')
                                ->label('Цена в выходные (EUR)')
                                ->numeric()
                                ->minValue(0)
                                ->suffix('€')
                                ->nullable(),

                            Toggle::make('price_is_from')
                                ->label('Цена «от» (price_is_from)')
                                ->default(false)
                                ->inline(false),

                            Toggle::make('is_active')
                                ->label('Активен на сайте')
                                ->default(true)
                                ->inline(false),

                            Toggle::make('is_featured')
                                ->label('Рекомендуемый пакет (Featured)')
                                ->default(false)
                                ->inline(false),
                        ]),
                    ])
                    ->columnSpanFull(),

                TranslatableTabs::make(
                    label: 'Маркетинговые переводы пакета (7 языков)',
                    schemaForLocale: static function (Locale $locale): array {
                        $code = $locale->value;
                        $isPrimary = $locale === Locale::Ru;

                        return [
                            TextInput::make("title.{$code}")
                                ->label('Название пакета')
                                ->required($isPrimary)
                                ->maxLength(200),

                            Textarea::make("pitch.{$code}")
                                ->label('Короткий оффер (Pitch)')
                                ->rows(2),

                            Textarea::make("description.{$code}")
                                ->label('Подробное описание')
                                ->rows(4),

                            Repeater::make("includes.{$code}")
                                ->label('Что входит в пакет')
                                ->simple(
                                    TextInput::make('item')
                                        ->label('Позиция')
                                        ->required()
                                )
                                ->defaultItems(0)
                                ->addActionLabel('Добавить пункт')
                                ->columnSpanFull(),

                            Textarea::make("note.{$code}")
                                ->label('Примечание / условия')
                                ->rows(2),
                        ];
                    },
                    trackedAttributes: ['title', 'pitch', 'includes'],
                ),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('city'))
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label('Пакет (RU)')
                    ->state(static fn (Package $record): string => $record->getTranslation('title', Locale::Ru) ?? $record->slug)
                    ->description(static fn (Package $record): string => $record->crm_code ?? $record->slug)
                    ->wrap()
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('slug', 'like', "%{$search}%")
                            ->orWhere('crm_code', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%");
                    })),

                TextColumn::make('city.slug')
                    ->label('Город')
                    ->state(static fn (Package $record): string => $record->city instanceof City
                        ? ($record->city->getTranslation('name', Locale::Ru) ?? $record->city->slug)
                        : '—')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('tier')
                    ->label('Уровень')
                    ->badge()
                    ->formatStateUsing(static fn (PackageTier|string|null $state): string => $state instanceof PackageTier ? $state->label() : (string) $state)
                    ->color('primary'),

                TextColumn::make('price_eur')
                    ->label('Цена EUR')
                    ->state(static function (Package $record): string {
                        $amount = number_format((float) $record->price_eur, 0, '.', ' ');

                        return ($record->price_is_from ? 'от ' : '')."{$amount} €";
                    })
                    ->description(static function (Package $record): ?string {
                        if ($record->weekend_price_eur === null) {
                            return null;
                        }

                        return 'Выходные: '.number_format((float) $record->weekend_price_eur, 0, '.', ' ').' €';
                    })
                    ->sortable(),

                TextColumn::make('crm_sync_state')
                    ->label('CRM')
                    ->badge()
                    ->state(static fn (Package $record): string => filled($record->vtiger_id) || $record->synced_at !== null
                        ? 'CRM Synced'
                        : (filled($record->crm_code) ? 'Код задан' : 'Локальный'))
                    ->color(static fn (Package $record): string => filled($record->vtiger_id) || $record->synced_at !== null
                        ? 'success'
                        : (filled($record->crm_code) ? 'info' : 'gray')),

                IconColumn::make('is_featured')
                    ->label('Хит')
                    ->boolean()
                    ->toggleable(),

                ToggleColumn::make('is_active')
                    ->label('Активен')
                    ->sortable(),

                TextColumn::make('synced_at')
                    ->label('Синк')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('city_id')
                    ->label('Город')
                    ->relationship('city', 'slug')
                    ->getOptionLabelFromRecordUsing(
                        static fn (City $record): string => $record->getTranslation('name', Locale::Ru) ?? $record->slug,
                    ),

                SelectFilter::make('tier')
                    ->label('Уровень')
                    ->options(self::tierOptions()),

                SelectFilter::make('format')
                    ->label('Формат')
                    ->options(self::formatOptions()),

                TernaryFilter::make('is_active')
                    ->label('Активность'),

                TernaryFilter::make('is_featured')
                    ->label('Рекомендуемый'),
            ])
            ->recordActions([
                Action::make('openOnSite')
                    ->label('На сайте')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(static fn (Package $record): string => SitePreviewUrl::forPackage($record))
                    ->openUrlInNewTab(),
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
            'index' => ListPackages::route('/'),
            'create' => CreatePackage::route('/create'),
            'edit' => EditPackage::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function tierOptions(): array
    {
        $options = [];

        foreach (PackageTier::cases() as $tier) {
            $options[$tier->value] = $tier->label();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function formatOptions(): array
    {
        $options = [];

        foreach (PackageFormat::cases() as $format) {
            $options[$format->value] = $format->label();
        }

        return $options;
    }
}

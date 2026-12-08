<?php

declare(strict_types=1);

namespace App\Filament\Resources\Cities;

use App\Enums\Locale;
use App\Filament\Resources\Cities\Pages\CreateCity;
use App\Filament\Resources\Cities\Pages\EditCity;
use App\Filament\Resources\Cities\Pages\ListCities;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\MediaUpload;
use App\Filament\Support\SitePreviewUrl;
use App\Filament\Support\TranslatableTabs;
use App\Models\City;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CityResource extends Resource
{
    protected static ?string $model = City::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Catalog;

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Город';

    protected static ?string $pluralModelLabel = 'Города';

    protected static ?string $navigationLabel = 'Города';

    public static function getRecordTitle(?Model $record): ?string
    {
        if (! $record instanceof City) {
            return null;
        }

        return $record->getTranslation('name', Locale::Ru) ?? $record->slug;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Синхронизация с CRM и системные параметры')
                    ->description('Код города используется для сопоставления с полем ln_city в Vtiger CRM (Tbilisi, Batumi, Kutaisi).')
                    ->icon(Heroicon::OutlinedCloudArrowDown)
                    ->iconColor('info')
                    ->afterHeader([
                        TextEntry::make('crm_sync_indicator')
                            ->hiddenLabel()
                            ->badge()
                            ->state(static fn (?City $record): string => filled($record?->crm_code) ? 'CRM Synced' : 'Локальный')
                            ->color(static fn (?City $record): string => filled($record?->crm_code) ? 'info' : 'gray'),
                    ])
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('slug')
                                ->label('URL-слаг')
                                ->required()
                                ->maxLength(80)
                                ->unique(ignoreRecord: true)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),

                            TextInput::make('crm_code')
                                ->label('CRM-код (ln_city)')
                                ->placeholder('Tbilisi / Batumi / Kutaisi')
                                ->maxLength(64)
                                ->unique(ignoreRecord: true),

                            TextInput::make('sort_order')
                                ->label('Порядок сортировки')
                                ->numeric()
                                ->integer()
                                ->default(10)
                                ->required(),

                            Toggle::make('is_active')
                                ->label('Активен на сайте')
                                ->default(true)
                                ->inline(false),
                        ]),

                        MediaUpload::field('hero_image', 'cities')
                            ->label('Главное фото города (Hero)')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                TranslatableTabs::make(
                    label: 'Маркетинговые переводы города (7 языков)',
                    schemaForLocale: static function (Locale $locale): array {
                        $code = $locale->value;
                        $isPrimary = $locale === Locale::Ru;

                        return [
                            Grid::make(2)->schema([
                                TextInput::make("name.{$code}")
                                    ->label('Название города')
                                    ->required($isPrimary)
                                    ->maxLength(120),

                                TextInput::make("locative.{$code}")
                                    ->label('Предложный падеж (например, «в Тбилиси»)')
                                    ->maxLength(120),

                                TextInput::make("region.{$code}")
                                    ->label('Регион / краткая подпись')
                                    ->maxLength(200),

                                TextInput::make("tagline.{$code}")
                                    ->label('Слоган / ценовой ориентир')
                                    ->maxLength(200),
                            ]),

                            Textarea::make("intro.{$code}")
                                ->label('Описание города')
                                ->rows(4)
                                ->columnSpanFull(),

                            Textarea::make("route_advice.{$code}")
                                ->label('Рекомендации по маршруту и срокам')
                                ->rows(3)
                                ->columnSpanFull(),

                            Repeater::make("places_json.{$code}")
                                ->label('Ключевые локации для регистрации и фотосессии')
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Название локации')
                                        ->required()
                                        ->maxLength(180),

                                    Textarea::make('description')
                                        ->label('Описание локации')
                                        ->rows(2)
                                        ->required(),
                                ])
                                ->collapsible()
                                ->collapsed()
                                ->defaultItems(0)
                                ->itemLabel(static fn (array $state): string => is_string($state['title'] ?? null) && $state['title'] !== ''
                                    ? $state['title']
                                    : 'Локация')
                                ->addActionLabel('Добавить локацию')
                                ->columnSpanFull(),

                            Fieldset::make('SEO-метаданные')
                                ->schema([
                                    TextInput::make("seo_title.{$code}")
                                        ->label('SEO Title')
                                        ->maxLength(180),

                                    Textarea::make("seo_description.{$code}")
                                        ->label('SEO Description')
                                        ->rows(2)
                                        ->maxLength(320),
                                ])
                                ->columns(1)
                                ->columnSpanFull(),
                        ];
                    },
                    trackedAttributes: ['name', 'intro', 'seo_title'],
                ),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                MediaUpload::column('hero_image')
                    ->label('Фото')
                    ->imageHeight(42)
                    ->imageWidth(64),

                TextColumn::make('name')
                    ->label('Город (RU)')
                    ->state(static fn (City $record): string => $record->getTranslation('name', Locale::Ru) ?? $record->slug)
                    ->description(static fn (City $record): string => $record->getTranslation('tagline', Locale::Ru) ?? '/cities/'.$record->slug)
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('slug', 'like', "%{$search}%")
                            ->orWhere('crm_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    })),

                TextColumn::make('crm_code')
                    ->label('CRM-код')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),

                TextColumn::make('packages_count')
                    ->label('Пакетов')
                    ->counts('packages')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('translations_count')
                    ->label('Языки')
                    ->state(static fn (City $record): string => TranslatableTabs::filledLocalesSummary($record, 'name'))
                    ->badge()
                    ->color(static fn (City $record): string => TranslatableTabs::filledLocalesColor($record, 'name')),

                ToggleColumn::make('is_active')
                    ->label('Активен')
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Сортировка')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Активность'),
            ])
            ->recordActions([
                Action::make('openOnSite')
                    ->label('На сайте')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(static fn (City $record): string => SitePreviewUrl::forCity($record))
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
            'index' => ListCities::route('/'),
            'create' => CreateCity::route('/create'),
            'edit' => EditCity::route('/{record}/edit'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\Stories;

use App\Enums\Locale;
use App\Filament\Resources\Stories\Pages\CreateStory;
use App\Filament\Resources\Stories\Pages\EditStory;
use App\Filament\Resources\Stories\Pages\ListStories;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\MediaUpload;
use App\Filament\Support\SitePreviewUrl;
use App\Filament\Support\TranslatableTabs;
use App\Models\City;
use App\Models\Story;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnitEnum;

class StoryResource extends Resource
{
    protected static ?string $model = Story::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Content;

    protected static ?int $navigationSort = 40;

    protected static ?string $modelLabel = 'История пары';

    protected static ?string $pluralModelLabel = 'Истории пар';

    protected static ?string $navigationLabel = 'Истории пар';

    public static function getRecordTitle(?Model $record): ?string
    {
        if (! $record instanceof Story) {
            return null;
        }

        return $record->getTranslation('title', Locale::Ru) ?? $record->slug;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Детали кейса / истории пары')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('slug')
                                ->label('URL-слаг')
                                ->required()
                                ->maxLength(160)
                                ->unique(ignoreRecord: true)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),

                            Select::make('city_id')
                                ->label('Город регистрации')
                                ->relationship('city', 'slug')
                                ->getOptionLabelFromRecordUsing(
                                    static fn (City $record): string => $record->getTranslation('name', Locale::Ru) ?? $record->slug,
                                )
                                ->preload()
                                ->nullable(),

                            TextInput::make('couple_label')
                                ->label('Подпись пары / кейса')
                                ->placeholder('Например: Анна и Давид · Тбилиси')
                                ->maxLength(160),

                            TextInput::make('jurisdictions')
                                ->label('Юрисдикции (страны)')
                                ->placeholder('Israel + Ukraine · STUPRO')
                                ->maxLength(180),

                            TextInput::make('sort_order')
                                ->label('Порядок сортировки')
                                ->numeric()
                                ->integer()
                                ->default(10)
                                ->required(),

                            Toggle::make('is_published')
                                ->label('Опубликована на сайте')
                                ->default(true)
                                ->inline(false),
                        ]),

                        MediaUpload::field('photo', 'stories')
                            ->label('Фотография истории')
                            ->helperText('Поддерживаются WebP, JPG, PNG до 5 МБ.')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                TranslatableTabs::make(
                    label: 'Тексты истории (7 языков)',
                    schemaForLocale: static function (Locale $locale): array {
                        $code = $locale->value;
                        $isPrimary = $locale === Locale::Ru;

                        $titleInput = TextInput::make("title.{$code}")
                            ->label('Заголовок истории')
                            ->required($isPrimary)
                            ->maxLength(255);

                        if ($isPrimary) {
                            $titleInput
                                ->live(onBlur: true)
                                ->afterStateUpdated(static function (Get $get, Set $set, ?string $state): void {
                                    if (filled($get('slug')) || ! is_string($state) || trim($state) === '') {
                                        return;
                                    }

                                    $set('slug', Str::slug($state));
                                });
                        }

                        return [
                            $titleInput,

                            Textarea::make("summary.{$code}")
                                ->label('Краткое описание (лид карточки)')
                                ->rows(3),

                            Textarea::make("quote.{$code}")
                                ->label('Цитата или ключевой вывод')
                                ->rows(2),

                            Textarea::make("body.{$code}")
                                ->label('Полный разбор кейса')
                                ->rows(6),
                        ];
                    },
                    trackedAttributes: ['title', 'summary', 'body'],
                ),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('city'))
            ->defaultSort('sort_order')
            ->columns([
                MediaUpload::column('photo')
                    ->label('Фото')
                    ->imageHeight(42)
                    ->imageWidth(60),

                TextColumn::make('title')
                    ->label('Заголовок (RU)')
                    ->state(static fn (Story $record): string => $record->getTranslation('title', Locale::Ru) ?? $record->slug)
                    ->description(static fn (Story $record): string => (string) ($record->couple_label ?? $record->slug))
                    ->wrap()
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('slug', 'like', "%{$search}%")
                            ->orWhere('couple_label', 'like', "%{$search}%")
                            ->orWhere('jurisdictions', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%");
                    })),

                TextColumn::make('city.slug')
                    ->label('Город')
                    ->state(static fn (Story $record): string => $record->city instanceof City
                        ? ($record->city->getTranslation('name', Locale::Ru) ?? $record->city->slug)
                        : '—')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('jurisdictions')
                    ->label('Юрисдикции')
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('translations_count')
                    ->label('Языки')
                    ->state(static fn (Story $record): string => TranslatableTabs::filledLocalesSummary($record, 'title'))
                    ->badge()
                    ->color(static fn (Story $record): string => TranslatableTabs::filledLocalesColor($record, 'title')),

                ToggleColumn::make('is_published')
                    ->label('Опубликована')
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Сортировка')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('city_id')
                    ->label('Город')
                    ->relationship('city', 'slug')
                    ->getOptionLabelFromRecordUsing(
                        static fn (City $record): string => $record->getTranslation('name', Locale::Ru) ?? $record->slug,
                    ),

                TernaryFilter::make('is_published')
                    ->label('Статус публикации'),
            ])
            ->recordActions([
                Action::make('openOnSite')
                    ->label('На сайте')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(static fn (Story $record): string => SitePreviewUrl::forStory($record))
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
            'index' => ListStories::route('/'),
            'create' => CreateStory::route('/create'),
            'edit' => EditStory::route('/{record}/edit'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages;

use App\Enums\Locale;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\SitePreviewUrl;
use App\Filament\Support\TranslatableTabs;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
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

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Content;

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'Страница';

    protected static ?string $pluralModelLabel = 'Страницы';

    protected static ?string $navigationLabel = 'Страницы';

    /** @var array<string, string> */
    private const array TEMPLATE_OPTIONS = [
        'default' => 'Стандартная SEO-страница',
        'about' => 'О компании (about)',
        'guide' => 'Общая памятка (guide)',
        'documents' => 'Документы и легализация (documents)',
        'legal' => 'Юридическая страница (privacy / terms)',
    ];

    public static function getRecordTitle(?Model $record): ?string
    {
        if (! $record instanceof Page) {
            return null;
        }

        return $record->getTranslation('title', Locale::Ru) ?? $record->slug;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Настройки страницы')
                    ->description('Ключевые страницы сайта (about, guide, documents-overview, apostille-translation, privacy, terms) и дополнительные SEO-страницы.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('slug')
                                ->label('URL-слаг')
                                ->required()
                                ->maxLength(160)
                                ->unique(ignoreRecord: true)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                ->helperText('Например: about, guide, apostille-translation или новый SEO-слаг.'),

                            Select::make('template')
                                ->label('Шаблон отображения')
                                ->options(self::TEMPLATE_OPTIONS)
                                ->default('default')
                                ->required(),

                            Toggle::make('is_published')
                                ->label('Опубликована на сайте')
                                ->default(true)
                                ->inline(false),
                        ]),
                    ])
                    ->columnSpanFull(),

                TranslatableTabs::make(
                    label: 'Контент страницы (7 языков)',
                    schemaForLocale: static function (Locale $locale): array {
                        $code = $locale->value;
                        $isPrimary = $locale === Locale::Ru;

                        $titleInput = TextInput::make("title.{$code}")
                            ->label('Заголовок страницы (H1)')
                            ->required($isPrimary)
                            ->maxLength(255)
                            ->columnSpanFull();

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

                            Textarea::make("subtitle.{$code}")
                                ->label('Подзаголовок')
                                ->rows(2)
                                ->columnSpanFull(),

                            RichEditor::make("body.{$code}")
                                ->label('Основной контент')
                                ->toolbarButtons([
                                    ['bold', 'italic', 'underline', 'link'],
                                    ['h2', 'h3', 'blockquote', 'bulletList', 'orderedList'],
                                    ['undo', 'redo'],
                                ])
                                ->columnSpanFull(),

                            Repeater::make("sections_json.{$code}")
                                ->label('Структурированные блоки страницы')
                                ->helperText('Разделы с якорями (например, for-germany, for-israel, steps, checklist).')
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextInput::make('id')
                                            ->label('ID блока (якорь)')
                                            ->required()
                                            ->maxLength(80),

                                        TextInput::make('heading')
                                            ->label('Заголовок блока')
                                            ->required()
                                            ->maxLength(255),
                                    ]),

                                    Repeater::make('items')
                                        ->label('Пункты блока')
                                        ->simple(
                                            TextInput::make('item')
                                                ->label('Пункт')
                                                ->required()
                                        )
                                        ->defaultItems(0)
                                        ->addActionLabel('Добавить пункт')
                                        ->columnSpanFull(),
                                ])
                                ->collapsible()
                                ->collapsed()
                                ->defaultItems(0)
                                ->itemLabel(static fn (array $state): string => is_string($state['heading'] ?? null) && $state['heading'] !== ''
                                    ? $state['heading']
                                    : (is_string($state['id'] ?? null) ? '#'.$state['id'] : 'Блок'))
                                ->addActionLabel('Добавить блок')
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
                    trackedAttributes: ['title', 'body', 'seo_title'],
                ),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('slug')
            ->columns([
                TextColumn::make('title')
                    ->label('Заголовок (RU)')
                    ->state(static fn (Page $record): string => $record->getTranslation('title', Locale::Ru) ?? $record->slug)
                    ->description(static fn (Page $record): string => '/'.$record->slug)
                    ->wrap()
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('slug', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%");
                    })),

                TextColumn::make('template')
                    ->label('Шаблон')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(static fn (?string $state): string => self::TEMPLATE_OPTIONS[$state ?? ''] ?? (string) $state),

                TextColumn::make('translations_count')
                    ->label('Языки')
                    ->state(static fn (Page $record): string => TranslatableTabs::filledLocalesSummary($record, 'title'))
                    ->badge()
                    ->color(static fn (Page $record): string => TranslatableTabs::filledLocalesColor($record, 'title')),

                ToggleColumn::make('is_published')
                    ->label('Опубликована')
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Обновлена')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('template')
                    ->label('Шаблон')
                    ->options(self::TEMPLATE_OPTIONS),

                TernaryFilter::make('is_published')
                    ->label('Статус публикации'),
            ])
            ->recordActions([
                Action::make('openOnSite')
                    ->label('На сайте')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(static fn (Page $record): string => SitePreviewUrl::forPage($record))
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
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}

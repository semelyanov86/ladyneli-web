<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts;

use App\Enums\Locale;
use App\Enums\PostTargetForm;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\MediaUpload;
use App\Filament\Support\SitePreviewUrl;
use App\Filament\Support\TranslatableTabs;
use App\Models\Post;
use App\Models\PostCategory;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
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

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Content;

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'Статья';

    protected static ?string $pluralModelLabel = 'Статьи блога';

    protected static ?string $navigationLabel = 'Статьи блога';

    public static function getRecordTitle(?Model $record): ?string
    {
        if (! $record instanceof Post) {
            return null;
        }

        return $record->getTranslation('title', Locale::Ru) ?? $record->slug;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Основные параметры статьи')
                    ->description('Код, URL, категория, обложка и настройки публикации.')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('code')
                                ->label('Код статьи')
                                ->placeholder('B01–B16 (опционально)')
                                ->maxLength(16)
                                ->unique(ignoreRecord: true)
                                ->helperText('Служебный код для контент-карты и аналитики (например, B01).'),

                            TextInput::make('slug')
                                ->label('URL-слаг')
                                ->required()
                                ->maxLength(160)
                                ->unique(ignoreRecord: true)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                                ->helperText('Латиница, цифры и дефисы. Используется в адресе /{locale}/blog/{slug}.'),

                            Select::make('category_id')
                                ->label('Категория блога')
                                ->relationship('category', 'slug')
                                ->getOptionLabelFromRecordUsing(
                                    static fn (PostCategory $record): string => $record->getTranslation('name', Locale::Ru) ?? $record->slug,
                                )
                                ->searchable()
                                ->preload()
                                ->nullable(),

                            Select::make('target_form')
                                ->label('Целевая форма CTA')
                                ->options(self::targetFormOptions())
                                ->default(PostTargetForm::F01->value)
                                ->required(),

                            TextInput::make('reading_time_minutes')
                                ->label('Время чтения')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(60)
                                ->default(5)
                                ->suffix('мин')
                                ->required(),

                            TextInput::make('source_topic')
                                ->label('Тема для CRM (source_topic)')
                                ->maxLength(160)
                                ->placeholder('marriage-documents-georgia')
                                ->helperText('Передаётся в аналитику и Vtiger CRM при отправке формы со статьи.'),

                            TextInput::make('sort_order')
                                ->label('Порядок сортировки')
                                ->numeric()
                                ->integer()
                                ->default(100)
                                ->required(),

                            DateTimePicker::make('published_at')
                                ->label('Дата публикации')
                                ->seconds(false)
                                ->default(now()),

                            Toggle::make('is_published')
                                ->label('Опубликована на сайте')
                                ->default(false)
                                ->inline(false),
                        ]),

                        MediaUpload::field('cover_image', 'blog/covers')
                            ->label('Обложка статьи')
                            ->helperText('Рекомендуемый формат: WebP или JPG, до 5 МБ, соотношение 16:9.')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                TranslatableTabs::make(
                    label: 'Переводы статьи (7 языков)',
                    schemaForLocale: static function (Locale $locale): array {
                        $code = $locale->value;
                        $isPrimary = $locale === Locale::Ru;

                        $titleInput = TextInput::make("title.{$code}")
                            ->label('Заголовок статьи')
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

                            Textarea::make("lead.{$code}")
                                ->label('Лид (краткое введение)')
                                ->rows(3)
                                ->columnSpanFull(),

                            Grid::make(2)->schema([
                                Textarea::make("audience.{$code}")
                                    ->label('Для кого эта статья (аудитория)')
                                    ->rows(2),

                                Textarea::make("goal.{$code}")
                                    ->label('Главная цель статьи')
                                    ->rows(2),
                            ]),

                            RichEditor::make("body.{$code}")
                                ->label('Основной текст статьи')
                                ->toolbarButtons([
                                    ['bold', 'italic', 'underline', 'strike', 'link'],
                                    ['h2', 'h3', 'blockquote', 'bulletList', 'orderedList'],
                                    ['undo', 'redo'],
                                ])
                                ->columnSpanFull(),

                            Repeater::make("sections_json.{$code}")
                                ->label('Структурированные секции с якорями (#p01–#p07)')
                                ->helperText('Используются для оглавления статьи и якорных переходов.')
                                ->schema([
                                    Grid::make(2)->schema([
                                        TextInput::make('id')
                                            ->label('ID секции (якорь)')
                                            ->placeholder('p01')
                                            ->required()
                                            ->maxLength(80),

                                        TagsInput::make('anchors')
                                            ->label('Дополнительные якоря')
                                            ->placeholder('p01'),
                                    ]),

                                    TextInput::make('heading')
                                        ->label('Заголовок секции')
                                        ->required()
                                        ->maxLength(255)
                                        ->columnSpanFull(),

                                    RichEditor::make('html')
                                        ->label('Текст секции')
                                        ->toolbarButtons([
                                            ['bold', 'italic', 'link'],
                                            ['bulletList', 'orderedList', 'blockquote'],
                                            ['undo', 'redo'],
                                        ])
                                        ->columnSpanFull(),
                                ])
                                ->collapsible()
                                ->collapsed()
                                ->defaultItems(0)
                                ->itemLabel(static fn (array $state): string => is_string($state['heading'] ?? null) && $state['heading'] !== ''
                                    ? $state['heading']
                                    : (is_string($state['id'] ?? null) ? '#'.$state['id'] : 'Секция'))
                                ->addActionLabel('Добавить секцию')
                                ->columnSpanFull(),

                            Fieldset::make('Блок призыва к действию (CTA)')
                                ->schema([
                                    TextInput::make("cta_title.{$code}")
                                        ->label('Заголовок CTA')
                                        ->maxLength(255),

                                    TextInput::make("cta_button.{$code}")
                                        ->label('Текст кнопки CTA')
                                        ->maxLength(120),
                                ])
                                ->columns(2)
                                ->columnSpanFull(),

                            Fieldset::make('SEO-метаданные')
                                ->schema([
                                    TextInput::make("seo_title.{$code}")
                                        ->label('SEO Title')
                                        ->maxLength(180)
                                        ->helperText('Оптимально до 60–70 символов.'),

                                    Textarea::make("seo_description.{$code}")
                                        ->label('SEO Description')
                                        ->rows(2)
                                        ->maxLength(320)
                                        ->helperText('Оптимально 140–160 символов.'),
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
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('category'))
            ->defaultSort('sort_order')
            ->columns([
                MediaUpload::column('cover_image')
                    ->label('Обложка')
                    ->imageHeight(42)
                    ->imageWidth(64),

                TextColumn::make('code')
                    ->label('Код')
                    ->badge()
                    ->color('primary')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('title')
                    ->label('Заголовок (RU)')
                    ->state(static fn (Post $record): string => $record->getTranslation('title', Locale::Ru) ?? $record->slug)
                    ->description(static fn (Post $record): string => '/blog/'.$record->slug)
                    ->wrap()
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('slug', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%")
                            ->orWhere('source_topic', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%");
                    })),

                TextColumn::make('category.slug')
                    ->label('Категория')
                    ->state(static fn (Post $record): string => $record->category instanceof PostCategory
                        ? ($record->category->getTranslation('name', Locale::Ru) ?? $record->category->slug)
                        : '—')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('target_form')
                    ->label('CTA')
                    ->badge()
                    ->formatStateUsing(static fn (PostTargetForm|string|null $state): string => $state instanceof PostTargetForm ? $state->value : (string) $state)
                    ->color('info'),

                TextColumn::make('translations_count')
                    ->label('Языки')
                    ->state(static fn (Post $record): string => TranslatableTabs::filledLocalesSummary($record, 'title'))
                    ->badge()
                    ->color(static fn (Post $record): string => TranslatableTabs::filledLocalesColor($record, 'title')),

                TextColumn::make('reading_time_minutes')
                    ->label('Чтение')
                    ->suffix(' мин')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                ToggleColumn::make('is_published')
                    ->label('Опубликована')
                    ->sortable(),

                TextColumn::make('published_at')
                    ->label('Дата публикации')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Категория')
                    ->relationship('category', 'slug')
                    ->getOptionLabelFromRecordUsing(
                        static fn (PostCategory $record): string => $record->getTranslation('name', Locale::Ru) ?? $record->slug,
                    ),

                TernaryFilter::make('is_published')
                    ->label('Статус публикации')
                    ->trueLabel('Только опубликованные')
                    ->falseLabel('Только черновики'),

                SelectFilter::make('target_form')
                    ->label('Целевая форма CTA')
                    ->options(self::targetFormOptions()),
            ])
            ->recordActions([
                Action::make('openOnSite')
                    ->label('На сайте')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(static fn (Post $record): string => SitePreviewUrl::forPost($record))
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
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function targetFormOptions(): array
    {
        $options = [];

        foreach (PostTargetForm::cases() as $form) {
            $options[$form->value] = $form->label();
        }

        return $options;
    }
}

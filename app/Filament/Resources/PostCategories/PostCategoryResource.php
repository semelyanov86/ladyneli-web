<?php

declare(strict_types=1);

namespace App\Filament\Resources\PostCategories;

use App\Enums\Locale;
use App\Filament\Resources\PostCategories\Pages\CreatePostCategory;
use App\Filament\Resources\PostCategories\Pages\EditPostCategory;
use App\Filament\Resources\PostCategories\Pages\ListPostCategories;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\TranslatableTabs;
use App\Models\PostCategory;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnitEnum;

class PostCategoryResource extends Resource
{
    protected static ?string $model = PostCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Content;

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Категория блога';

    protected static ?string $pluralModelLabel = 'Категории блога';

    protected static ?string $navigationLabel = 'Категории блога';

    public static function getRecordTitle(?Model $record): ?string
    {
        if (! $record instanceof PostCategory) {
            return null;
        }

        return $record->getTranslation('name', Locale::Ru) ?? $record->slug;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Параметры категории')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('slug')
                                ->label('URL-слаг')
                                ->required()
                                ->maxLength(120)
                                ->unique(ignoreRecord: true)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/'),

                            TextInput::make('sort_order')
                                ->label('Порядок сортировки')
                                ->numeric()
                                ->integer()
                                ->default(10)
                                ->required(),
                        ]),
                    ])
                    ->columnSpanFull(),

                TranslatableTabs::make(
                    label: 'Названия и описания категории (7 языков)',
                    schemaForLocale: static function (Locale $locale): array {
                        $code = $locale->value;
                        $isPrimary = $locale === Locale::Ru;

                        $nameInput = TextInput::make("name.{$code}")
                            ->label('Название категории')
                            ->required($isPrimary)
                            ->maxLength(160);

                        if ($isPrimary) {
                            $nameInput
                                ->live(onBlur: true)
                                ->afterStateUpdated(static function (Get $get, Set $set, ?string $state): void {
                                    if (filled($get('slug')) || ! is_string($state) || trim($state) === '') {
                                        return;
                                    }

                                    $set('slug', Str::slug($state));
                                });
                        }

                        return [
                            $nameInput,
                            Textarea::make("description.{$code}")
                                ->label('Описание категории')
                                ->rows(3),
                        ];
                    },
                    trackedAttributes: ['name', 'description'],
                ),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Название (RU)')
                    ->state(static fn (PostCategory $record): string => $record->getTranslation('name', Locale::Ru) ?? $record->slug)
                    ->description(static fn (PostCategory $record): string => $record->slug)
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('slug', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    })),

                TextColumn::make('posts_count')
                    ->label('Статей')
                    ->counts('posts')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('translations_count')
                    ->label('Языки')
                    ->state(static fn (PostCategory $record): string => TranslatableTabs::filledLocalesSummary($record, 'name'))
                    ->badge()
                    ->color(static fn (PostCategory $record): string => TranslatableTabs::filledLocalesColor($record, 'name')),

                TextColumn::make('sort_order')
                    ->label('Сортировка')
                    ->sortable(),
            ])
            ->filters([])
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
            'index' => ListPostCategories::route('/'),
            'create' => CreatePostCategory::route('/create'),
            'edit' => EditPostCategory::route('/{record}/edit'),
        ];
    }
}

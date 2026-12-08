<?php

declare(strict_types=1);

namespace App\Filament\Resources\TeamMembers;

use App\Enums\Locale;
use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\MediaUpload;
use App\Filament\Support\TranslatableTabs;
use App\Models\TeamMember;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::CompanyAndSettings;

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'Участник команды';

    protected static ?string $pluralModelLabel = 'Команда';

    protected static ?string $navigationLabel = 'Команда';

    public static function getRecordTitle(?Model $record): ?string
    {
        if (! $record instanceof TeamMember) {
            return null;
        }

        return $record->getTranslation('name', Locale::Ru) ?? ('#'.$record->id);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Профиль участника команды')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('sort_order')
                                ->label('Порядок сортировки')
                                ->numeric()
                                ->integer()
                                ->default(10)
                                ->required(),

                            Toggle::make('is_founder')
                                ->label('Основатель (Founder)')
                                ->default(false)
                                ->inline(false),

                            Toggle::make('is_published')
                                ->label('Показывать на сайте')
                                ->default(true)
                                ->inline(false),
                        ]),

                        MediaUpload::field('photo', 'team')
                            ->label('Фотография')
                            ->avatar()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                TranslatableTabs::make(
                    label: 'Имя, роль и биография (7 языков)',
                    schemaForLocale: static function (Locale $locale): array {
                        $code = $locale->value;
                        $isPrimary = $locale === Locale::Ru;

                        return [
                            TextInput::make("name.{$code}")
                                ->label('Имя')
                                ->required($isPrimary)
                                ->maxLength(160),

                            TextInput::make("role.{$code}")
                                ->label('Роль / должность')
                                ->required($isPrimary)
                                ->maxLength(240),

                            Textarea::make("bio.{$code}")
                                ->label('Биография и опыт')
                                ->rows(4),
                        ];
                    },
                    trackedAttributes: ['name', 'role', 'bio'],
                ),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                MediaUpload::column('photo')
                    ->label('Фото')
                    ->circular()
                    ->imageHeight(42),

                TextColumn::make('name')
                    ->label('Имя (RU)')
                    ->state(static fn (TeamMember $record): string => $record->getTranslation('name', Locale::Ru) ?? '—')
                    ->description(static fn (TeamMember $record): string => $record->getTranslation('role', Locale::Ru) ?? '')
                    ->wrap()
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('role', 'like', "%{$search}%");
                    })),

                IconColumn::make('is_founder')
                    ->label('Основатель')
                    ->boolean(),

                TextColumn::make('translations_count')
                    ->label('Языки')
                    ->state(static fn (TeamMember $record): string => TranslatableTabs::filledLocalesSummary($record, 'name'))
                    ->badge()
                    ->color(static fn (TeamMember $record): string => TranslatableTabs::filledLocalesColor($record, 'name')),

                ToggleColumn::make('is_published')
                    ->label('Опубликован')
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Сортировка')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Статус публикации'),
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
            'index' => ListTeamMembers::route('/'),
            'create' => CreateTeamMember::route('/create'),
            'edit' => EditTeamMember::route('/{record}/edit'),
        ];
    }
}

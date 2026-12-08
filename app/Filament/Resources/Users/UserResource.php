<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::CompanyAndSettings;

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'Администратор';

    protected static ?string $pluralModelLabel = 'Администраторы';

    protected static ?string $navigationLabel = 'Администраторы';

    protected static ?string $recordTitleAttribute = 'name';

    public static function canDelete(Model $record): bool
    {
        return $record->getKey() !== Auth::id();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Учётная запись администратора')
                    ->description('Доступ в админ-панель разрешён только пользователям с флагом администратора и подтверждённым email.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Имя')
                                ->required()
                                ->maxLength(160),

                            TextInput::make('email')
                                ->label('Email')
                                ->email()
                                ->required()
                                ->maxLength(255)
                                ->unique(ignoreRecord: true),

                            TextInput::make('password')
                                ->label('Пароль')
                                ->password()
                                ->revealable()
                                ->required(static fn (string $operation): bool => $operation === 'create')
                                ->rule(Password::min(8))
                                ->dehydrated(static fn (?string $state): bool => filled($state))
                                ->helperText('При редактировании оставьте пустым, чтобы не менять пароль.')
                                ->columnSpanFull(),

                            Toggle::make('is_admin')
                                ->label('Права администратора панели')
                                ->default(true)
                                ->disabled(static fn (?User $record): bool => $record instanceof User && $record->getKey() === Auth::id())
                                ->helperText('Нельзя снять права администратора со своей текущей учётной записи.')
                                ->inline(false),

                            Toggle::make('is_email_verified')
                                ->label('Email подтверждён')
                                ->default(true)
                                ->disabled(static fn (?User $record): bool => $record instanceof User && $record->getKey() === Auth::id())
                                ->inline(false),
                        ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                IconColumn::make('is_admin')
                    ->label('Админ')
                    ->boolean()
                    ->sortable(),

                IconColumn::make('email_verified_at')
                    ->label('Подтверждён')
                    ->boolean()
                    ->state(static fn (User $record): bool => $record->hasVerifiedEmail()),

                TextColumn::make('created_at')
                    ->label('Создан')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_admin')
                    ->label('Права администратора'),
            ])
            ->recordActions([
                EditAction::make()->label('Редактировать'),
                DeleteAction::make()
                    ->label('Удалить')
                    ->hidden(static fn (User $record): bool => $record->getKey() === Auth::id()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(static function (Collection $records): void {
                            $currentId = Auth::id();

                            $records->each(static function (Model $record) use ($currentId): void {
                                if ($record->getKey() !== $currentId) {
                                    $record->delete();
                                }
                            });
                        }),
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
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}

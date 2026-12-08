<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs;

use App\Enums\FaqSource;
use App\Enums\Locale;
use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Support\AdminNavigationGroup;
use App\Models\Faq;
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
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::Content;

    protected static ?int $navigationSort = 50;

    protected static ?string $modelLabel = 'Вопрос FAQ';

    protected static ?string $pluralModelLabel = 'FAQ';

    protected static ?string $navigationLabel = 'FAQ';

    /** @var array<string, string> */
    private const array CATEGORY_OPTIONS = [
        'Pricing & Payment' => 'Цены и оплата (Pricing & Payment)',
        'Timeline & Travel' => 'Сроки и поездка (Timeline & Travel)',
        'Documents' => 'Документы (Documents)',
        'Legalization' => 'Легализация и апостиль (Legalization)',
        'Ceremony' => 'Церемония и организация (Ceremony)',
    ];

    public static function getRecordTitle(?Model $record): ?string
    {
        if (! $record instanceof Faq) {
            return null;
        }

        return $record->question;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Источник и привязка к CRM')
                    ->description('Вопросы из Vtiger CRM синхронизируются по связке crm_code + локаль.')
                    ->schema([
                        Grid::make(4)->schema([
                            Select::make('source')
                                ->label('Источник')
                                ->options([
                                    FaqSource::Local->value => 'Локальный (Local)',
                                    FaqSource::Crm->value => 'Vtiger CRM (CRM)',
                                ])
                                ->default(FaqSource::Local->value)
                                ->required(),

                            TextInput::make('crm_code')
                                ->label('CRM-код (ln_web_code)')
                                ->placeholder('FAQ-COST')
                                ->maxLength(64),

                            TextInput::make('vtiger_id')
                                ->label('Vtiger ID')
                                ->disabled()
                                ->dehydrated(false)
                                ->placeholder('Не привязан'),

                            DateTimePicker::make('synced_at')
                                ->label('Последняя синхронизация')
                                ->disabled()
                                ->dehydrated(false),
                        ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Содержание вопроса и ответа')
                    ->schema([
                        Grid::make(4)->schema([
                            Select::make('locale')
                                ->label('Язык')
                                ->options(self::localeOptions())
                                ->default(Locale::Ru->value)
                                ->live()
                                ->required(),

                            Select::make('category')
                                ->label('Категория')
                                ->options(self::CATEGORY_OPTIONS)
                                ->default('Documents')
                                ->searchable()
                                ->required(),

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

                        TextInput::make('question')
                            ->label('Вопрос')
                            ->required()
                            ->maxLength(500)
                            ->extraInputAttributes(static fn (Get $get): array => self::directionAttributes($get('locale')))
                            ->columnSpanFull(),

                        Textarea::make('answer')
                            ->label('Ответ')
                            ->required()
                            ->rows(6)
                            ->extraInputAttributes(static fn (Get $get): array => self::directionAttributes($get('locale')))
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('locale')
                    ->label('Язык')
                    ->badge()
                    ->formatStateUsing(static function (Locale|string|null $state): string {
                        $locale = $state instanceof Locale ? $state : Locale::fromString(is_string($state) ? $state : null);

                        return strtoupper($locale->value).($locale->isRtl() ? ' · RTL' : '');
                    })
                    ->color(static function (Locale|string|null $state): string {
                        $locale = $state instanceof Locale ? $state : Locale::fromString(is_string($state) ? $state : null);

                        return $locale->isRtl() ? 'warning' : 'gray';
                    })
                    ->sortable(),

                TextColumn::make('question')
                    ->label('Вопрос')
                    ->limit(85)
                    ->wrap()
                    ->searchable(),

                TextColumn::make('category')
                    ->label('Категория')
                    ->badge()
                    ->color('primary')
                    ->sortable(),

                TextColumn::make('source')
                    ->label('Источник')
                    ->badge()
                    ->formatStateUsing(static fn (FaqSource|string|null $state): string => $state instanceof FaqSource ? $state->label() : (string) $state)
                    ->color(static fn (FaqSource|string|null $state): string => $state === FaqSource::Crm || $state === FaqSource::Crm->value ? 'info' : 'gray')
                    ->sortable(),

                TextColumn::make('crm_code')
                    ->label('CRM-код')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),

                ToggleColumn::make('is_active')
                    ->label('Активен')
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Сортировка')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('locale')
                    ->label('Язык')
                    ->options(self::localeOptions()),

                SelectFilter::make('category')
                    ->label('Категория')
                    ->options(self::CATEGORY_OPTIONS),

                SelectFilter::make('source')
                    ->label('Источник')
                    ->options([
                        FaqSource::Crm->value => 'CRM',
                        FaqSource::Local->value => 'Local',
                    ]),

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
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'edit' => EditFaq::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function localeOptions(): array
    {
        $options = [];

        foreach (Locale::supported() as $locale) {
            $options[$locale->value] = strtoupper($locale->value).' — '.$locale->nativeLabel().($locale->isRtl() ? ' (RTL)' : '');
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function directionAttributes(mixed $localeValue): array
    {
        $locale = $localeValue instanceof Locale
            ? $localeValue
            : Locale::tryFrom(is_string($localeValue) ? strtolower($localeValue) : '');

        if ($locale instanceof Locale && $locale->isRtl()) {
            return [
                'dir' => 'rtl',
                'style' => 'text-align: right;',
            ];
        }

        return ['dir' => 'ltr'];
    }
}

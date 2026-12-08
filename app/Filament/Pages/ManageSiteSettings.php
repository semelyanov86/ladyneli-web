<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\Locale;
use App\Filament\Support\AdminNavigationGroup;
use App\Filament\Support\TranslatableTabs;
use App\Models\SiteSetting;
use App\Services\CatalogCacheService;
use App\Services\ContentCacheService;
use App\Services\SiteSettingsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class ManageSiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = AdminNavigationGroup::CompanyAndSettings;

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Настройки сайта';

    protected static ?string $title = 'Настройки сайта';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $settings = $this->resolveSettings();

        $this->form->fill([
            'brand_name' => $settings->brand_name,
            'phone' => $settings->phone,
            'email' => $settings->email,
            'whatsapp_url' => $settings->whatsapp_url,
            'telegram_url' => $settings->telegram_url,
            'viber_url' => $settings->viber_url,
            'working_hours' => $settings->working_hours ?? [],
            'legal_name' => $settings->legal_name,
            'legal_registration_number' => $settings->legal_registration_number,
            'legal_address' => $settings->legal_address ?? [],
            'legal_notice' => $settings->legal_notice ?? [],
            'ga4_measurement_id' => $settings->ga4_measurement_id,
            'gtm_id' => $settings->gtm_id,
            'google_ads_id' => $settings->google_ads_id,
            'social_links' => $settings->social_links ?? [],
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('site-settings-form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Сохранить настройки')
                                ->submit('save'),
                        ]),
                    ]),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Контакты и мессенджеры')
                    ->description('Основные каналы связи Lady Neli LLC, отображаемые в шапке, футере и на странице контактов.')
                    ->icon(Heroicon::OutlinedPhone)
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('brand_name')
                                ->label('Название бренда')
                                ->required()
                                ->maxLength(120),

                            TextInput::make('phone')
                                ->label('Телефон')
                                ->tel()
                                ->maxLength(64),

                            TextInput::make('email')
                                ->label('Email')
                                ->email()
                                ->maxLength(160),

                            TextInput::make('whatsapp_url')
                                ->label('WhatsApp URL')
                                ->url()
                                ->maxLength(255)
                                ->placeholder('https://wa.me/995...'),

                            TextInput::make('telegram_url')
                                ->label('Telegram URL')
                                ->url()
                                ->maxLength(255)
                                ->placeholder('https://t.me/...'),

                            TextInput::make('viber_url')
                                ->label('Viber URL')
                                ->maxLength(255)
                                ->placeholder('viber://chat?number=...'),
                        ]),

                        TranslatableTabs::make(
                            label: 'Часы работы (7 языков)',
                            schemaForLocale: static fn (Locale $locale): array => [
                                TextInput::make("working_hours.{$locale->value}")
                                    ->label('График работы')
                                    ->maxLength(255),
                            ],
                            trackedAttributes: ['working_hours'],
                        ),
                    ])
                    ->columnSpanFull(),

                Section::make('Юридические реквизиты Lady Neli LLC')
                    ->description('Официальные данные юридического лица в Грузии и правовое уведомление для футера (7 языков).')
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('legal_name')
                                ->label('Юридическое наименование')
                                ->required()
                                ->maxLength(160),

                            TextInput::make('legal_registration_number')
                                ->label('Регистрационные данные')
                                ->maxLength(255),
                        ]),

                        TranslatableTabs::make(
                            label: 'Адрес и правовое уведомление (7 языков)',
                            schemaForLocale: static fn (Locale $locale): array => [
                                TextInput::make("legal_address.{$locale->value}")
                                    ->label('Адрес офиса')
                                    ->maxLength(255),

                                Textarea::make("legal_notice.{$locale->value}")
                                    ->label('Правовое уведомление (футер)')
                                    ->rows(3),
                            ],
                            trackedAttributes: ['legal_address', 'legal_notice'],
                        ),
                    ])
                    ->columnSpanFull(),

                Section::make('Аналитика и маркетинг')
                    ->description('Идентификаторы счётчиков и рекламных кабинетов (подключаются с учётом GDPR-согласий).')
                    ->icon(Heroicon::OutlinedChartBarSquare)
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('ga4_measurement_id')
                                ->label('Google Analytics 4 (Measurement ID)')
                                ->placeholder('G-XXXXXXXXXX')
                                ->maxLength(64),

                            TextInput::make('gtm_id')
                                ->label('Google Tag Manager (GTM ID)')
                                ->placeholder('GTM-XXXXXXX')
                                ->maxLength(64),

                            TextInput::make('google_ads_id')
                                ->label('Google Ads (AW ID)')
                                ->placeholder('AW-XXXXXXXXX')
                                ->maxLength(64),
                        ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Соцсети')
                    ->description('Ссылки на официальные аккаунты Lady Neli (например, instagram, facebook, telegram).')
                    ->icon(Heroicon::OutlinedShare)
                    ->schema([
                        KeyValue::make('social_links')
                            ->label('Ссылки на соцсети')
                            ->keyLabel('Соцсеть (ключ)')
                            ->valueLabel('URL')
                            ->addActionLabel('Добавить соцсеть')
                            ->reorderable()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $settings = $this->resolveSettings();
        $settings->fill($state);
        $settings->save();

        resolve(SiteSettingsService::class)->clearCache();

        Notification::make()
            ->title('Настройки сайта сохранены')
            ->body('Кэш настроек автоматически обновлён.')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('clearSiteCache')
                ->label('Очистить кэш сайта')
                ->icon(Heroicon::OutlinedTrash)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Очистить кэш сайта')
                ->modalDescription('Будут сброшены кэши настроек сайта, каталога (города, пакеты, услуги, FAQ) и контента (блог, страницы, истории, команда).')
                ->modalSubmitActionLabel('Очистить кэш')
                ->action(static function (): void {
                    resolve(SiteSettingsService::class)->clearCache();
                    resolve(CatalogCacheService::class)->forgetAllCatalog();
                    resolve(ContentCacheService::class)->forgetAllContent();

                    Notification::make()
                        ->title('Кэш сайта очищен')
                        ->success()
                        ->send();
                }),
        ];
    }

    private function resolveSettings(): SiteSetting
    {
        return SiteSetting::query()->first() ?? SiteSetting::query()->create([
            'brand_name' => 'Lady Neli',
            'legal_name' => 'Lady Neli LLC',
        ]);
    }
}

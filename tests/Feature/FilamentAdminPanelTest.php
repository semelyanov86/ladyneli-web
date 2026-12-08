<?php

declare(strict_types=1);

use App\Enums\CrmSyncStatus;
use App\Enums\LeadFormId;
use App\Enums\Locale;
use App\Enums\PostTargetForm;
use App\Filament\Pages\ManageSiteSettings;
use App\Filament\Resources\AddonServices\AddonServiceResource;
use App\Filament\Resources\AddonServices\Pages\ListAddonServices;
use App\Filament\Resources\Cities\CityResource;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Resources\LeadSubmissions\LeadSubmissionResource;
use App\Filament\Resources\LeadSubmissions\Pages\ListLeadSubmissions;
use App\Filament\Resources\LeadSubmissions\Pages\ViewLeadSubmission;
use App\Filament\Resources\Packages\PackageResource;
use App\Filament\Resources\Packages\Pages\ListPackages;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\PostCategories\PostCategoryResource;
use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Stories\Pages\CreateStory;
use App\Filament\Resources\Stories\Pages\EditStory;
use App\Filament\Resources\Stories\Pages\ListStories;
use App\Filament\Resources\Stories\StoryResource;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\RecentLeadsWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use App\Models\City;
use App\Models\LeadSubmission;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\SiteSetting;
use App\Models\Story;
use App\Models\User;
use App\Services\CatalogCacheService;
use App\Services\ContentCacheService;
use App\Services\SiteSettingsService;
use App\Support\CacheKeys;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

test('regular users receive 403 and verified admins receive 200 across all admin panel routes', function (): void {
    $regularUser = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $urls = [
        '/admin',
        PostResource::getUrl('index'),
        PostCategoryResource::getUrl('index'),
        PageResource::getUrl('index'),
        StoryResource::getUrl('index'),
        FaqResource::getUrl('index'),
        CityResource::getUrl('index'),
        PackageResource::getUrl('index'),
        AddonServiceResource::getUrl('index'),
        LeadSubmissionResource::getUrl('index'),
        TeamMemberResource::getUrl('index'),
        UserResource::getUrl('index'),
        ManageSiteSettings::getUrl(),
    ];

    actingAs($regularUser);
    foreach ($urls as $url) {
        get($url)->assertForbidden();
    }

    actingAs($admin);
    foreach ($urls as $url) {
        get($url)->assertOk();
    }
});

test('dashboard renders business widgets and omits default FilamentInfoWidget', function (): void {
    $admin = User::factory()->admin()->create();
    LeadSubmission::factory()->count(2)->create();
    LeadSubmission::factory()->failed()->create();

    actingAs($admin);

    get('/admin')
        ->assertOk()
        ->assertSee('Заявки за 7 дней')
        ->assertSee('Ошибки синка CRM')
        ->assertSee('Последние 10 заявок')
        ->assertDontSee('Filament v');

    Livewire::test(StatsOverviewWidget::class)->assertOk();
    Livewire::test(RecentLeadsWidget::class)->assertOk();
});

test('admin can create, edit, and delete posts with 7-language tabs, RTL attributes, and cache invalidation', function (): void {
    $admin = User::factory()->admin()->create();
    $category = PostCategory::factory()->create([
        'slug' => 'documents',
        'name' => ['ru' => 'Документы', 'en' => 'Documents'],
    ]);

    actingAs($admin);

    // Warm content cache
    resolve(ContentCacheService::class)->publishedPosts();
    expect(Cache::has(CacheKeys::POSTS_PUBLISHED))->toBeTrue();

    // Verify RTL attributes exist on Hebrew and Arabic tabs
    Livewire::test(CreatePost::class)
        ->assertSeeHtml('dir="rtl"')
        ->fillForm([
            'code' => 'B99',
            'slug' => 'test-marriage-guide',
            'category_id' => $category->id,
            'target_form' => PostTargetForm::F02->value,
            'reading_time_minutes' => 6,
            'source_topic' => 'test-topic',
            'sort_order' => 15,
            'is_published' => true,
            'title' => [
                'ru' => 'Тестовая статья о документах',
                'en' => 'Test Marriage Documents Guide',
                'he' => 'מדריך מסמכים לנישואין',
                'ar' => 'دليل مستندات الزواج',
            ],
            'lead' => [
                'ru' => 'Короткий лид статьи.',
            ],
            'body' => [
                'ru' => '<p>Основной текст статьи.</p>',
                'he' => '<p>טקסט בעברית.</p>',
            ],
            'cta_title' => [
                'ru' => 'Проверить документы',
            ],
            'cta_button' => [
                'ru' => 'Отправить запрос',
            ],
            'seo_title' => [
                'ru' => 'SEO заголовок статьи',
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Cache::has(CacheKeys::POSTS_PUBLISHED))->toBeFalse();

    $post = Post::query()->where('slug', 'test-marriage-guide')->firstOrFail();

    expect($post->code)->toBe('B99')
        ->and($post->getTranslation('title', Locale::Ru))->toBe('Тестовая статья о документах')
        ->and($post->getTranslation('title', Locale::He))->toBe('מדריך מסמכים לנישואין')
        ->and($post->getTranslation('title', Locale::Ar))->toBe('دليل مستندات الزواج');

    Livewire::test(ListPosts::class)
        ->assertCanSeeTableRecords([$post])
        ->searchTable('B99')
        ->assertCanSeeTableRecords([$post]);

    // Warm single-post cache and verify edit invalidates it
    resolve(ContentCacheService::class)->publishedPostBySlug('test-marriage-guide');
    expect(Cache::has(CacheKeys::post('test-marriage-guide')))->toBeTrue();

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->fillForm([
            'title' => [
                'ru' => 'Обновлённая статья о документах',
                'en' => 'Updated Guide',
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Cache::has(CacheKeys::post('test-marriage-guide')))->toBeFalse();

    $post->refresh();
    expect($post->getTranslation('title', Locale::Ru))->toBe('Обновлённая статья о документах');

    Livewire::test(EditPost::class, ['record' => $post->id])
        ->callAction(DeleteAction::class);

    assertDatabaseMissing(Post::class, ['id' => $post->id]);
});

test('admin can create, edit, and delete CMS pages with cache invalidation', function (): void {
    $admin = User::factory()->admin()->create();

    actingAs($admin);

    resolve(ContentCacheService::class)->publishedPages();
    expect(Cache::has(CacheKeys::PAGES_PUBLISHED))->toBeTrue();

    Livewire::test(CreatePage::class)
        ->fillForm([
            'slug' => 'wedding-in-georgia-for-eu',
            'template' => 'default',
            'is_published' => true,
            'title' => [
                'ru' => 'Брак в Грузии для граждан ЕС',
                'en' => 'Marriage in Georgia for EU Citizens',
            ],
            'subtitle' => [
                'ru' => 'Подробное руководство для европейских пар',
            ],
            'body' => [
                'ru' => '<p>Полный текст SEO-страницы.</p>',
            ],
            'seo_title' => [
                'ru' => 'Брак в Грузии для граждан ЕС | Lady Neli',
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Cache::has(CacheKeys::PAGES_PUBLISHED))->toBeFalse();

    $page = Page::query()->where('slug', 'wedding-in-georgia-for-eu')->firstOrFail();

    Livewire::test(ListPages::class)
        ->assertCanSeeTableRecords([$page]);

    resolve(ContentCacheService::class)->publishedPageBySlug('wedding-in-georgia-for-eu');
    expect(Cache::has(CacheKeys::page('wedding-in-georgia-for-eu')))->toBeTrue();

    Livewire::test(EditPage::class, ['record' => $page->id])
        ->fillForm([
            'template' => 'documents',
            'title' => [
                'ru' => 'Обновлённая SEO-страница',
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Cache::has(CacheKeys::page('wedding-in-georgia-for-eu')))->toBeFalse();

    $page->refresh();
    expect($page->template)->toBe('documents')
        ->and($page->getTranslation('title', Locale::Ru))->toBe('Обновлённая SEO-страница');

    Livewire::test(EditPage::class, ['record' => $page->id])
        ->callAction(DeleteAction::class);

    assertDatabaseMissing(Page::class, ['id' => $page->id]);
});

test('admin can create, edit, and delete couple stories', function (): void {
    $admin = User::factory()->admin()->create();
    $city = City::factory()->create([
        'slug' => 'tbilisi',
        'name' => ['ru' => 'Тбилиси', 'en' => 'Tbilisi'],
    ]);

    actingAs($admin);

    Livewire::test(CreateStory::class)
        ->fillForm([
            'city_id' => $city->id,
            'slug' => 'anna-and-david-tbilisi',
            'couple_label' => 'Анна и Давид · Тбилиси',
            'jurisdictions' => 'Israel + Germany',
            'sort_order' => 5,
            'is_published' => true,
            'title' => [
                'ru' => 'Регистрация брака Анны и Давида в Тбилиси',
                'en' => 'Anna & David Marriage in Tbilisi',
            ],
            'summary' => [
                'ru' => 'Быстрое оформление за 3 дня с апостилем.',
            ],
            'quote' => [
                'ru' => 'Всё прошло спокойно и точно по графику.',
            ],
            'body' => [
                'ru' => 'Подробное описание истории пары.',
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $story = Story::query()->where('slug', 'anna-and-david-tbilisi')->firstOrFail();

    Livewire::test(ListStories::class)
        ->assertCanSeeTableRecords([$story]);

    Livewire::test(EditStory::class, ['record' => $story->id])
        ->fillForm([
            'couple_label' => 'Анна и Давид · Грузия',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    assertDatabaseHas(Story::class, [
        'id' => $story->id,
        'couple_label' => 'Анна и Давид · Грузия',
    ]);

    Livewire::test(EditStory::class, ['record' => $story->id])
        ->callAction(DeleteAction::class);

    assertDatabaseMissing(Story::class, ['id' => $story->id]);
});

test('admin can save site settings and clear all site caches', function (): void {
    $admin = User::factory()->admin()->create();
    SiteSetting::factory()->create([
        'brand_name' => 'Lady Neli',
        'legal_name' => 'Lady Neli LLC',
        'email' => 'old@ladyneli.ge',
    ]);

    actingAs($admin);

    // Warm settings, catalog, and content caches
    resolve(SiteSettingsService::class)->get();
    resolve(CatalogCacheService::class)->activeCities();
    resolve(ContentCacheService::class)->publishedPosts();

    expect(Cache::has(CacheKeys::SITE_SETTINGS))->toBeTrue()
        ->and(Cache::has(CacheKeys::CITIES_ACTIVE))->toBeTrue()
        ->and(Cache::has(CacheKeys::POSTS_PUBLISHED))->toBeTrue();

    Livewire::test(ManageSiteSettings::class)
        ->fillForm([
            'brand_name' => 'Lady Neli',
            'phone' => '+995 599 11 22 33',
            'email' => 'concierge@ladyneli.ge',
            'whatsapp_url' => 'https://wa.me/995599112233',
            'telegram_url' => 'https://t.me/ladyneli_official',
            'legal_name' => 'Lady Neli LLC',
            'legal_registration_number' => 'ID 405000001',
            'legal_address' => [
                'ru' => 'Тбилиси, ул. Руставели',
                'en' => 'Tbilisi, Rustaveli Ave',
                'he' => 'טביליסי, גאורגיה',
            ],
            'legal_notice' => [
                'ru' => 'Официальная компания Lady Neli LLC в Грузии.',
            ],
            'ga4_measurement_id' => 'G-LADYNE1234',
            'gtm_id' => 'GTM-LADYNE1',
            'google_ads_id' => 'AW-123456789',
            'social_links' => [
                'instagram' => 'https://instagram.com/ladyneli.ge',
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(Cache::has(CacheKeys::SITE_SETTINGS))->toBeFalse();

    $settings = resolve(SiteSettingsService::class)->get();
    expect($settings->email)->toBe('concierge@ladyneli.ge')
        ->and($settings->ga4_measurement_id)->toBe('G-LADYNE1234')
        ->and($settings->gtm_id)->toBe('GTM-LADYNE1')
        ->and($settings->google_ads_id)->toBe('AW-123456789')
        ->and($settings->getTranslation('legal_address', Locale::Ru))->toBe('Тбилиси, ул. Руставели');

    Livewire::test(ManageSiteSettings::class)
        ->callAction('clearSiteCache')
        ->assertNotified();

    expect(Cache::has(CacheKeys::SITE_SETTINGS))->toBeFalse()
        ->and(Cache::has(CacheKeys::CITIES_ACTIVE))->toBeFalse()
        ->and(Cache::has(CacheKeys::POSTS_PUBLISHED))->toBeFalse();
});

test('admin can view lead submission infolist with attribution and retry failed CRM sync', function (): void {
    $admin = User::factory()->admin()->create();
    $failedLead = LeadSubmission::factory()->failed()->create([
        'form_id' => LeadFormId::F01,
        'first_name' => 'Elena',
        'last_name' => 'Morozova',
        'email' => 'elena@example.com',
        'phone' => '+972501234567',
        'contact_channel' => 'WhatsApp',
        'city' => 'Tbilisi',
        'package_tier' => 'Classic for Two',
        'lead_source' => 'Website Form',
        'attribution' => [
            'gclid' => 'TeSter-GCLID-9988',
            'utm_source' => 'google',
            'utm_medium' => 'cpc',
            'source_page' => '/ru/blog/01-documents',
            'source_article' => 'B01',
            'cta_id' => 'blog-b01-bottom',
        ],
        'crm_last_error' => 'Vtiger 503 Service Unavailable',
    ]);

    actingAs($admin);

    expect(LeadSubmissionResource::canCreate())->toBeFalse()
        ->and(LeadSubmissionResource::canEdit($failedLead))->toBeFalse();

    Livewire::test(ListLeadSubmissions::class)
        ->assertCanSeeTableRecords([$failedLead]);

    Livewire::test(ViewLeadSubmission::class, ['record' => $failedLead->id])
        ->assertOk()
        ->assertSee('Elena Morozova')
        ->assertSee('TeSter-GCLID-9988')
        ->assertSee('blog-b01-bottom')
        ->assertSee('Vtiger 503 Service Unavailable')
        ->callAction('retryCrmSync')
        ->assertNotified();

    $failedLead->refresh();
    expect($failedLead->crm_status)->toBe(CrmSyncStatus::Pending)
        ->and($failedLead->crm_last_error)->toBeNull();
});

test('catalog and FAQ tables expose syncCrmCatalog header action that clears catalog cache', function (): void {
    $admin = User::factory()->admin()->create();
    actingAs($admin);

    foreach ([ListPackages::class, ListAddonServices::class, ListFaqs::class] as $pageClass) {
        resolve(CatalogCacheService::class)->activePackages();
        expect(Cache::has(CacheKeys::PACKAGES_ACTIVE))->toBeTrue();

        Livewire::test($pageClass)
            ->callAction('syncCrmCatalog')
            ->assertNotified();

        expect(Cache::has(CacheKeys::PACKAGES_ACTIVE))->toBeFalse();
    }
});

test('user resource assigns is_admin via forceFill and protects admin from self-deletion and self-demotion', function (): void {
    $admin = User::factory()->admin()->create();
    $otherUser = User::factory()->create(['is_admin' => false]);

    actingAs($admin);

    expect(UserResource::canDelete($admin))->toBeFalse()
        ->and(UserResource::canDelete($otherUser))->toBeTrue();

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'New Editor Admin',
            'email' => 'editor@ladyneli.ge',
            'password' => 'StrongPass123!',
            'is_admin' => true,
            'is_email_verified' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $created = User::query()->where('email', 'editor@ladyneli.ge')->firstOrFail();
    expect($created->isAdmin())->toBeTrue()
        ->and($created->hasVerifiedEmail())->toBeTrue();

    // Attempt to demote self must keep is_admin = true
    Livewire::test(EditUser::class, ['record' => $admin->id])
        ->fillForm([
            'name' => 'Self Updated Name',
            'is_admin' => false,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $admin->refresh();
    expect($admin->name)->toBe('Self Updated Name')
        ->and($admin->isAdmin())->toBeTrue();
});

test('cached settings, catalog, and content survive database cache serialization with serializable_classes disabled', function (): void {
    config()->set('cache.default', 'database');
    config()->set('cache.serializable_classes', false);
    Cache::setDefaultDriver('database');

    SiteSetting::factory()->create(['brand_name' => 'Lady Neli', 'email' => 'cache@ladyneli.ge']);
    $city = City::factory()->create(['slug' => 'tbilisi', 'is_active' => true]);
    $category = PostCategory::factory()->create(['slug' => 'documents']);
    Post::factory()->create([
        'category_id' => $category->id,
        'slug' => 'cached-post',
        'is_published' => true,
        'title' => ['ru' => 'Кэшированная статья'],
    ]);

    // First call populates database cache; second call deserializes with serializable_classes=false
    resolve(SiteSettingsService::class)->get();
    $hydratedSettings = resolve(SiteSettingsService::class)->get();

    resolve(CatalogCacheService::class)->activeCities();
    $hydratedCities = resolve(CatalogCacheService::class)->activeCities();

    resolve(ContentCacheService::class)->publishedPosts();
    $hydratedPosts = resolve(ContentCacheService::class)->publishedPosts();

    expect($hydratedSettings)->toBeInstanceOf(SiteSetting::class)
        ->and($hydratedSettings->email)->toBe('cache@ladyneli.ge')
        ->and($hydratedCities->first())->toBeInstanceOf(City::class)
        ->and($hydratedCities->first()?->slug)->toBe($city->slug)
        ->and($hydratedPosts->first())->toBeInstanceOf(Post::class)
        ->and($hydratedPosts->first()?->category)->toBeInstanceOf(PostCategory::class)
        ->and($hydratedPosts->first()?->getTranslation('title', Locale::Ru))->toBe('Кэшированная статья');
});

<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Enums\PostTargetForm;
use App\Models\AddonService;
use App\Models\City;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\SiteSetting;
use App\Models\Story;
use App\Models\TeamMember;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

test('site content seeder is strictly idempotent and preserves manual admin edits', function (): void {
    seed(SiteContentSeeder::class);

    $initialCounts = [
        'site_settings' => SiteSetting::query()->count(),
        'cities' => City::query()->count(),
        'packages' => Package::query()->count(),
        'addon_services' => AddonService::query()->count(),
        'post_categories' => PostCategory::query()->count(),
        'posts' => Post::query()->count(),
        'pages' => Page::query()->count(),
        'faqs' => Faq::query()->count(),
        'team_members' => TeamMember::query()->count(),
        'stories' => Story::query()->count(),
    ];

    $post = Post::query()->where('code', 'B01')->firstOrFail();
    $post->setTranslation('title', Locale::Ru, 'Отредактированный заголовок B01')->save();

    $settings = SiteSetting::query()->firstOrFail();
    $settings->update(['phone' => '+995 599 12 34 56']);

    $package = Package::query()->where('crm_code', 'PKG-TBILISI-MIN')->firstOrFail();
    $package->update(['price_eur' => 825.00]);

    seed(SiteContentSeeder::class);

    expect([
        'site_settings' => SiteSetting::query()->count(),
        'cities' => City::query()->count(),
        'packages' => Package::query()->count(),
        'addon_services' => AddonService::query()->count(),
        'post_categories' => PostCategory::query()->count(),
        'posts' => Post::query()->count(),
        'pages' => Page::query()->count(),
        'faqs' => Faq::query()->count(),
        'team_members' => TeamMember::query()->count(),
        'stories' => Story::query()->count(),
    ])->toBe($initialCounts);

    expect($post->refresh()->getTranslation('title', Locale::Ru, false))->toBe('Отредактированный заголовок B01')
        ->and($settings->refresh()->phone)->toBe('+995 599 12 34 56')
        ->and((float) $package->refresh()->price_eur)->toBe(825.0);
});

test('site content seeder populates exact brandbook v2.0 catalog, crm codes, 16 posts, 6 pages, faqs, team, and stories', function (): void {
    seed(SiteContentSeeder::class);

    expect(SiteSetting::query()->count())->toBe(1)
        ->and(City::query()->count())->toBe(3)
        ->and(Package::query()->count())->toBe(9)
        ->and(AddonService::query()->count())->toBe(10)
        ->and(PostCategory::query()->count())->toBe(6)
        ->and(Post::query()->count())->toBe(16)
        ->and(Page::query()->count())->toBe(6)
        ->and(Faq::query()->count())->toBe(56)
        ->and(TeamMember::query()->count())->toBe(2)
        ->and(Story::query()->count())->toBe(3);

    $expectedPackages = [
        'PKG-TBILISI-MIN' => [800.0, false],
        'PKG-TBILISI-CLASSIC' => [1450.0, false],
        'PKG-TBILISI-INTIMATE' => [2800.0, false],
        'PKG-TBILISI-PREMIUM' => [4900.0, true],
        'PKG-BATUMI-MIN' => [900.0, false],
        'PKG-BATUMI-CLASSIC' => [1550.0, false],
        'PKG-BATUMI-COAST' => [2800.0, false],
        'PKG-KUTAISI-MIN' => [850.0, false],
        'PKG-KUTAISI-CLASSIC' => [1450.0, false],
    ];

    foreach ($expectedPackages as $crmCode => [$expectedPrice, $expectedIsFrom]) {
        $package = Package::query()->where('crm_code', $crmCode)->first();
        expect($package)->not->toBeNull();
        assert($package instanceof Package);

        expect((float) $package->price_eur)->toBe($expectedPrice)
            ->and($package->price_is_from)->toBe($expectedIsFrom);

        foreach (Locale::cases() as $locale) {
            expect($package->hasTranslation('title', $locale))->toBeTrue()
                ->and($package->getTranslationList('includes', $locale, false))->not->toBeEmpty();
        }
    }

    $expectedAddons = [
        'ADDON-URGENT-APOSTILLE' => 150.0,
        'ADDON-SECOND-CERTIFICATE' => 120.0,
        'ADDON-CONSULAR-LEGALIZATION' => 250.0,
        'ADDON-TBILISI-AIRPORT-TRANSFER' => 50.0,
        'ADDON-INTERCITY-TRANSFER' => 180.0,
        'ADDON-BRIDAL-MAKEUP-HAIR' => 220.0,
        'ADDON-EXTRA-PHOTO-HOUR' => 100.0,
        'ADDON-DRONE-VIDEO' => 200.0,
        'ADDON-FLORAL-ARCH' => 400.0,
        'ADDON-CEREMONY-MASTER' => 180.0,
    ];

    foreach ($expectedAddons as $crmCode => $expectedPrice) {
        $addon = AddonService::query()->where('crm_code', $crmCode)->first();
        expect($addon)->not->toBeNull();
        assert($addon instanceof AddonService);

        expect((float) $addon->price_eur)->toBe($expectedPrice);

        foreach (Locale::cases() as $locale) {
            expect($addon->hasTranslation('title', $locale))->toBeTrue()
                ->and($addon->hasTranslation('description', $locale))->toBeTrue();
        }
    }

    $expectedPostForms = [
        'B01' => PostTargetForm::F01,
        'B02' => PostTargetForm::F02,
        'B03' => PostTargetForm::F02,
        'B04' => PostTargetForm::F02,
        'B05' => PostTargetForm::F02,
        'B06' => PostTargetForm::F01,
        'B07' => PostTargetForm::F01,
        'B08' => PostTargetForm::F04,
        'B09' => PostTargetForm::F02,
        'B10' => PostTargetForm::F03,
        'B11' => PostTargetForm::F04,
        'B12' => PostTargetForm::F03,
        'B13' => PostTargetForm::F04,
        'B14' => PostTargetForm::F03,
        'B15' => PostTargetForm::F03,
        'B16' => PostTargetForm::F03,
    ];

    foreach ($expectedPostForms as $code => $expectedForm) {
        $post = Post::query()->where('code', $code)->first();
        expect($post)->not->toBeNull();
        assert($post instanceof Post);

        expect($post->target_form)->toBe($expectedForm)
            ->and($post->is_published)->toBeTrue();

        foreach (Locale::cases() as $locale) {
            expect($post->hasTranslation('title', $locale))->toBeTrue()
                ->and($post->hasTranslation('lead', $locale))->toBeTrue()
                ->and($post->hasTranslation('body', $locale))->toBeTrue()
                ->and($post->getTranslationData('sections_json', $locale, false))->not->toBeEmpty();
        }
    }

    $expectedPages = [
        'about',
        'guide',
        'documents-overview',
        'apostille-translation',
        'privacy',
        'terms',
    ];

    foreach ($expectedPages as $slug) {
        $page = Page::query()->where('slug', $slug)->first();
        expect($page)->not->toBeNull();
        assert($page instanceof Page);

        foreach (Locale::cases() as $locale) {
            expect($page->hasTranslation('title', $locale))->toBeTrue()
                ->and($page->hasTranslation('body', $locale))->toBeTrue();
        }
    }

    $expectedFaqCodes = [
        'FAQ-COST',
        'FAQ-TIMING',
        'FAQ-BUDGET',
        'FAQ-LEGALIZATION',
        'FAQ-AFTER-REGISTRATION',
        'FAQ-DELIVERY',
    ];

    foreach ($expectedFaqCodes as $faqCode) {
        foreach (Locale::cases() as $locale) {
            expect(
                Faq::query()
                    ->where('crm_code', $faqCode)
                    ->where('locale', $locale->value)
                    ->exists(),
            )->toBeTrue();
        }
    }
});

test('seeded database records contain zero legacy bineli mentions or mockup approval markers', function (): void {
    seed(SiteContentSeeder::class);

    $models = [
        SiteSetting::query()->get()->toArray(),
        City::query()->get()->toArray(),
        Package::query()->get()->toArray(),
        AddonService::query()->get()->toArray(),
        PostCategory::query()->get()->toArray(),
        Post::query()->get()->toArray(),
        Page::query()->get()->toArray(),
        Faq::query()->get()->toArray(),
        TeamMember::query()->get()->toArray(),
        Story::query()->get()->toArray(),
    ];

    $serialized = json_encode($models, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    expect(preg_match('/bineli/i', $serialized))->toBe(0)
        ->and(str_contains($serialized, '★ №'))->toBeFalse()
        ->and(str_contains($serialized, '★'))->toBeFalse()
        ->and(str_contains($serialized, 'B0051'))->toBeFalse()
        ->and(preg_match('/100%\s*гаранти/iu', $serialized))->toBe(0);
});

test('brand assets and seeded content images exist on disk', function (): void {
    seed(SiteContentSeeder::class);

    $requiredBrandFiles = [
        'favicon.ico',
        'favicon.svg',
        'images/brand/Lady-Neli-Wordmark.svg',
        'images/brand/Lady-Neli-Wordmark.png',
        'images/brand/Lady-Neli-Logo-Compact.svg',
        'images/brand/Lady-Neli-Logo-Compact-480.png',
        'images/brand/Lady-Neli-Logo-Compact-960.png',
    ];

    foreach ($requiredBrandFiles as $relativePath) {
        expect(is_file(public_path($relativePath)))->toBeTrue();
    }

    $imagePaths = [
        ...City::query()->pluck('hero_image')->filter()->all(),
        ...Post::query()->pluck('cover_image')->filter()->all(),
        ...Story::query()->pluck('photo')->filter()->all(),
    ];

    expect($imagePaths)->not->toBeEmpty();

    foreach ($imagePaths as $imagePath) {
        expect(is_string($imagePath))->toBeTrue();
        assert(is_string($imagePath));

        $relative = ltrim($imagePath, '/');
        expect(is_file(public_path($relative)))->toBeTrue()
            ->and(is_file(public_path(str_replace('.webp', '.jpg', $relative))))->toBeTrue();
    }
});

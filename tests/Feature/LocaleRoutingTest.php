<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Listeners\ResetLocaleViewState;
use App\Services\LocalizedUrlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\View;
use Laravel\Octane\Events\RequestReceived;

use function Pest\Laravel\get;
use function Pest\Laravel\withHeaders;

uses(RefreshDatabase::class);

test('root route redirects 302 to default locale when Accept-Language is absent or unsupported', function (): void {
    Config::set('locales.default', 'ru');

    withHeaders(['Accept-Language' => ''])
        ->get('/')
        ->assertStatus(302)
        ->assertRedirect(route('localized.home', ['locale' => 'ru']));

    withHeaders(['Accept-Language' => 'fr-FR,fr;q=0.9,ja;q=0.8'])
        ->get('/')
        ->assertStatus(302)
        ->assertRedirect(route('localized.home', ['locale' => 'ru']));
});

test('root route negotiates best supported locale from Accept-Language header', function (string $header, string $expectedLocale): void {
    withHeaders(['Accept-Language' => $header])
        ->get('/')
        ->assertStatus(302)
        ->assertRedirect(route('localized.home', ['locale' => $expectedLocale]));
})->with([
    'russian primary' => ['ru-RU,ru;q=0.9,en;q=0.8', 'ru'],
    'english regional' => ['en-GB,en;q=0.9', 'en'],
    'german weighted higher than english' => ['en-US;q=0.5,de-DE;q=0.9', 'de'],
    'turkish' => ['tr-TR,tr;q=0.9', 'tr'],
    'georgian' => ['ka-GE,ka;q=0.9', 'ka'],
    'hebrew rtl' => ['he-IL,he;q=0.9,en;q=0.7', 'he'],
    'arabic rtl' => ['ar-AE,ar;q=0.9', 'ar'],
    'fallback skips zero quality' => ['de;q=0,en;q=0.8', 'en'],
]);

test('all 7 localized routes set application locale and share currentLocale and isRtl with views', function (Locale $locale): void {
    $response = get('/'.$locale->value);

    $response->assertOk();

    expect(App::getLocale())->toBe($locale->value)
        ->and(View::shared('currentLocale'))->toBe($locale)
        ->and(View::shared('isRtl'))->toBe($locale->isRtl());
})->with([
    'ru' => [Locale::Ru],
    'en' => [Locale::En],
    'de' => [Locale::De],
    'tr' => [Locale::Tr],
    'ka' => [Locale::Ka],
    'he' => [Locale::He],
    'ar' => [Locale::Ar],
]);

test('unsupported locale prefix returns 404', function (): void {
    get('/fr')->assertNotFound();
    get('/xx')->assertNotFound();
});

test('locale state does not leak across sequential requests and octane resets shared view state', function (): void {
    Config::set('locales.default', 'ru');

    get('/he')->assertOk();
    expect(App::getLocale())->toBe('he')
        ->and(View::shared('currentLocale'))->toBe(Locale::He)
        ->and(View::shared('isRtl'))->toBeTrue();

    resolve(ResetLocaleViewState::class)->handle(
        new RequestReceived(app(), app(), Request::create('/up')),
    );

    expect(View::shared('currentLocale'))->toBe(Locale::Ru)
        ->and(View::shared('isRtl'))->toBeFalse();

    get('/en')->assertOk();
    expect(App::getLocale())->toBe('en')
        ->and(View::shared('currentLocale'))->toBe(Locale::En)
        ->and(View::shared('isRtl'))->toBeFalse();

    get('/ar')->assertOk();
    expect(App::getLocale())->toBe('ar')
        ->and(View::shared('currentLocale'))->toBe(Locale::Ar)
        ->and(View::shared('isRtl'))->toBeTrue();
});

test('localized url service generates locale switches and hreflang alternates preserving path and query', function (): void {
    $service = resolve(LocalizedUrlService::class);
    $request = Request::create('/ru/cities/tbilisi?mode=estimate', 'GET');

    expect($service->urlForLocale(Locale::He, $request))
        ->toEndWith('/he/cities/tbilisi?mode=estimate')
        ->and($service->urlForLocale(Locale::De, $request))
        ->toEndWith('/de/cities/tbilisi?mode=estimate');

    $alternates = $service->hreflangAlternates($request);

    expect($alternates)->toHaveCount(8)
        ->and(array_keys($alternates))->toBe(['ru', 'en', 'de', 'tr', 'ka', 'he', 'ar', 'x-default'])
        ->and($alternates['he'])->toEndWith('/he/cities/tbilisi?mode=estimate')
        ->and($alternates['x-default'])->toEndWith('/'.Locale::default()->value.'/cities/tbilisi?mode=estimate');
});

test('locale enum exposes expected metadata for all 7 languages', function (): void {
    expect(Locale::cases())->toHaveCount(7)
        ->and(Locale::He->isRtl())->toBeTrue()
        ->and(Locale::He->direction())->toBe('rtl')
        ->and(Locale::He->fontFamily())->toBe('Noto Sans Hebrew')
        ->and(Locale::He->ogLocale())->toBe('he_IL')
        ->and(Locale::Ar->isRtl())->toBeTrue()
        ->and(Locale::Ar->direction())->toBe('rtl')
        ->and(Locale::Ar->fontFamily())->toBe('Noto Sans Arabic')
        ->and(Locale::Ar->ogLocale())->toBe('ar_AR')
        ->and(Locale::Ka->isRtl())->toBeFalse()
        ->and(Locale::Ka->direction())->toBe('ltr')
        ->and(Locale::Ka->fontFamily())->toBe('Noto Sans Georgian')
        ->and(Locale::Ka->ogLocale())->toBe('ka_GE')
        ->and(Locale::Ru->fontFamily())->toBe('Noto Sans')
        ->and(Locale::Ru->nativeLabel())->toBe('Русский')
        ->and(Locale::En->label())->toBe('English')
        ->and(Locale::De->hreflang())->toBe('de')
        ->and(Locale::Tr->ogLocale())->toBe('tr_TR');
});

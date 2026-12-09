<?php

declare(strict_types=1);

use App\Enums\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;
use function Pest\Laravel\withHeaders;

uses(RefreshDatabase::class);

test('the application redirects root to the default locale and renders the localized homepage', function (): void {
    $defaultLocale = Locale::default()->value;

    withHeaders(['Accept-Language' => ''])
        ->get('/')
        ->assertRedirect(route('localized.home', ['locale' => $defaultLocale]));

    get('/'.$defaultLocale)->assertOk();
});

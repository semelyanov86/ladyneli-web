<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Services\LocalizedUrlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request, LocalizedUrlService $localizedUrls): RedirectResponse {
    $locale = $localizedUrls->negotiateLocale($request);

    return to_route('localized.home', ['locale' => $locale->value], 302);
})->name('root');

Route::prefix('{locale}')
    ->whereIn('locale', Locale::values())
    ->middleware('set.locale')
    ->group(function (): void {
        Route::get('/', fn () => view('welcome'))->name('localized.home');
    });

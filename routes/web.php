<?php

declare(strict_types=1);

use App\Enums\Locale;
use App\Http\Controllers\AboutController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\CmsPageController;
use App\Http\Controllers\ContactsController;
use App\Http\Controllers\DocumentsController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadSubmissionController;
use App\Http\Controllers\PackagesController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SiteSectionController;
use App\Http\Controllers\StoriesController;
use App\Services\LocalizedUrlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', SitemapController::class)
    ->withoutMiddleware('web')
    ->name('sitemap');
Route::get('/robots.txt', RobotsController::class)
    ->withoutMiddleware('web')
    ->name('robots');

Route::get('/', function (Request $request, LocalizedUrlService $localizedUrls): RedirectResponse {
    $locale = $localizedUrls->negotiateLocale($request);

    return to_route('localized.home', ['locale' => $locale->value], 302);
})->name('root');

Route::prefix('{locale}')
    ->whereIn('locale', Locale::values())
    ->middleware('set.locale')
    ->group(function (): void {
        Route::get('/', [HomeController::class, 'index'])->name('localized.home');

        Route::post('/leads', [LeadSubmissionController::class, 'store'])
            ->middleware('throttle:lead-submissions')
            ->name('localized.leads.store');

        Route::get('/documents', DocumentsController::class)->name('localized.documents');
        Route::get('/guide', GuideController::class)->name('localized.guide');
        Route::get('/packages', PackagesController::class)->name('localized.packages');
        Route::get('/services', ServicesController::class)->name('localized.services');
        Route::get('/cities/{slug}', CityController::class)
            ->where('slug', '[a-z0-9-]+')
            ->name('localized.city.show');
        Route::get('/about', AboutController::class)->name('localized.about');
        Route::get('/stories', StoriesController::class)->name('localized.stories');
        Route::get('/contacts', ContactsController::class)->name('localized.contacts');
        Route::get('/blog', [BlogController::class, 'index'])->name('localized.blog.index');
        Route::get('/blog/{slug}', [BlogController::class, 'show'])
            ->where('slug', '[a-z0-9-]+')
            ->name('localized.blog.show');
        Route::get('/privacy', [CmsPageController::class, 'privacy'])->name('localized.privacy');
        Route::get('/terms', [CmsPageController::class, 'terms'])->name('localized.terms');
        Route::get('/photo-credits', [SiteSectionController::class, 'credits'])->name('localized.credits');

        Route::get('/pages/{slug}', [CmsPageController::class, 'show'])
            ->where('slug', '[a-z0-9-]+')
            ->name('localized.page.show');

        Route::get('/{slug}', [CmsPageController::class, 'show'])
            ->where('slug', '[a-z0-9-]+')
            ->name('localized.page.alias');
    });

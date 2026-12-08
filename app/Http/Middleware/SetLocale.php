<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Locale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeLocale = $request->route('locale');

        if (! is_string($routeLocale)) {
            abort(404);
        }

        $locale = Locale::tryFrom(strtolower($routeLocale));

        if (! $locale instanceof Locale || ! in_array($locale, Locale::supported(), true)) {
            abort(404);
        }

        App::setLocale($locale->value);
        URL::defaults(['locale' => $locale->value]);

        View::share('currentLocale', $locale);
        View::share('isRtl', $locale->isRtl());

        return $next($request);
    }
}

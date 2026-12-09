<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Locale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;

final class LocalizedUrlService
{
    public function negotiateLocale(Request $request): Locale
    {
        $supported = Locale::supported();
        $supportedMap = [];

        foreach ($supported as $locale) {
            $supportedMap[$locale->value] = $locale;
        }

        $header = $request->header('Accept-Language');

        if (! is_string($header) || trim($header) === '') {
            return Locale::default();
        }

        $candidates = [];

        foreach (explode(',', $header) as $index => $part) {
            $segments = array_map(trim(...), explode(';', trim($part)));
            $tag = strtolower($segments[0]);

            if ($tag === '' || $tag === '*') {
                continue;
            }

            $quality = 1.0;

            foreach (array_slice($segments, 1) as $param) {
                if (str_starts_with(strtolower($param), 'q=')) {
                    $parsed = substr($param, 2);

                    if (is_numeric($parsed)) {
                        $quality = max(0.0, min(1.0, (float) $parsed));
                    }
                }
            }

            if ($quality <= 0.0) {
                continue;
            }

            $primaryTag = explode('-', str_replace('_', '-', $tag))[0];

            $candidates[] = [
                'tag' => $tag,
                'primary' => $primaryTag,
                'quality' => $quality,
                'index' => $index,
            ];
        }

        usort($candidates, static function (array $a, array $b): int {
            $qualityCmp = $b['quality'] <=> $a['quality'];

            if ($qualityCmp !== 0) {
                return $qualityCmp;
            }

            return $a['index'] <=> $b['index'];
        });

        foreach ($candidates as $candidate) {
            if (isset($supportedMap[$candidate['tag']])) {
                return $supportedMap[$candidate['tag']];
            }

            if (isset($supportedMap[$candidate['primary']])) {
                return $supportedMap[$candidate['primary']];
            }
        }

        return Locale::default();
    }

    public function urlForLocale(Locale $targetLocale, ?Request $request = null): string
    {
        $activeRequest = $request ?? request();
        $segments = array_values(array_filter(
            $activeRequest->segments(),
            static fn (mixed $segment): bool => is_string($segment) && $segment !== '',
        ));

        if ($segments !== [] && Locale::tryFrom(strtolower($segments[0])) instanceof Locale) {
            $segments[0] = $targetLocale->value;
        } else {
            array_unshift($segments, $targetLocale->value);
        }

        $path = '/'.implode('/', $segments);
        $url = URL::to($path);
        $queryString = $activeRequest->getQueryString();

        if (is_string($queryString) && $queryString !== '') {
            return $url.'?'.$queryString;
        }

        return $url;
    }

    /**
     * @return array<string, string>
     */
    public function hreflangAlternates(?Request $request = null): array
    {
        $alternates = [];

        foreach (Locale::supported() as $locale) {
            $alternates[$locale->hreflang()] = $this->urlForLocale($locale, $request);
        }

        $alternates['x-default'] = $this->urlForLocale(Locale::default(), $request);

        return $alternates;
    }

    /**
     * Build a clean canonical URL (without UTM/tracking/UI query parameters) for the given locale.
     */
    public function canonicalUrlForLocale(
        Locale $targetLocale,
        ?Request $request = null,
        ?string $canonicalRelativePath = null,
    ): string {
        $relativePath = $canonicalRelativePath ?? $this->resolveCanonicalRelativePath($request ?? request());
        $path = '/'.$targetLocale->value.$relativePath;

        return URL::to($path);
    }

    /**
     * Build clean hreflang alternates (without tracking query parameters) for SEO `<link rel="alternate">`.
     *
     * @return array<string, string>
     */
    public function canonicalHreflangAlternates(?Request $request = null, ?string $canonicalRelativePath = null): array
    {
        $activeRequest = $request ?? request();
        $relativePath = $canonicalRelativePath ?? $this->resolveCanonicalRelativePath($activeRequest);
        $alternates = [];

        foreach (Locale::supported() as $locale) {
            $alternates[$locale->hreflang()] = $this->canonicalUrlForLocale($locale, $activeRequest, $relativePath);
        }

        $alternates['x-default'] = $this->canonicalUrlForLocale(Locale::default(), $activeRequest, $relativePath);

        return $alternates;
    }

    /**
     * Resolve the locale-agnostic canonical path (e.g. '', '/packages', '/pages/documents-overview').
     */
    public function resolveCanonicalRelativePath(Request $request): string
    {
        $segments = array_values(array_filter(
            $request->segments(),
            static fn (mixed $segment): bool => is_string($segment) && $segment !== '',
        ));

        if ($segments !== [] && Locale::tryFrom(strtolower($segments[0])) instanceof Locale) {
            array_shift($segments);
        }

        if ($segments === []) {
            return '';
        }

        $routeName = $request->route()?->getName();

        if ($routeName === 'localized.page.alias' || $routeName === 'localized.page.show') {
            $slug = strtolower((string) ($request->route('slug') ?? ($segments[count($segments) - 1] ?? '')));

            if ($slug !== '') {
                return match ($slug) {
                    'about' => '/about',
                    'guide' => '/guide',
                    'privacy' => '/privacy',
                    'terms' => '/terms',
                    default => '/pages/'.$slug,
                };
            }
        }

        return '/'.implode('/', $segments);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function localizedRoute(string $name, array $parameters = [], ?Locale $locale = null, bool $absolute = true): string
    {
        $resolvedLocale = $locale ?? Locale::fromString(App::getLocale());

        return route($name, ['locale' => $resolvedLocale->value, ...$parameters], $absolute);
    }
}

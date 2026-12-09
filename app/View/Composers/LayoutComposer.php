<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Enums\Locale;
use App\Services\LocalizedUrlService;
use App\Services\SiteSettingsService;
use App\Services\StructuredDataService;
use Illuminate\View\View;

final readonly class LayoutComposer
{
    public function __construct(
        private SiteSettingsService $siteSettings,
        private LocalizedUrlService $localizedUrls,
        private StructuredDataService $structuredData,
    ) {}

    public function compose(View $view): void
    {
        $request = request();
        $currentLocale = $view->getData()['currentLocale'] ?? Locale::fromString(app()->getLocale());

        if (! $currentLocale instanceof Locale) {
            $currentLocale = Locale::default();
        }

        /** @var array<string, array{locale: Locale, url: string, active: bool}> $localeLinks */
        $localeLinks = [];
        /** @var list<string> $ogAlternateLocales */
        $ogAlternateLocales = [];

        foreach (Locale::supported() as $supportedLocale) {
            $localeLinks[$supportedLocale->value] = [
                'locale' => $supportedLocale,
                'url' => $this->localizedUrls->urlForLocale($supportedLocale, $request),
                'active' => $supportedLocale === $currentLocale,
            ];

            if ($supportedLocale !== $currentLocale) {
                $ogAlternateLocales[] = $supportedLocale->ogLocale();
            }
        }

        $canonicalUrl = $this->localizedUrls->canonicalUrlForLocale($currentLocale, $request);
        $hreflangAlternates = $this->localizedUrls->canonicalHreflangAlternates($request);
        $organizationJsonLd = $this->structuredData->encode(
            $this->structuredData->organization($currentLocale),
        );

        $view->with([
            'currentLocale' => $currentLocale,
            'isRtl' => $currentLocale->isRtl(),
            'siteSettings' => $this->siteSettings,
            'structuredData' => $this->structuredData,
            'hreflangAlternates' => $hreflangAlternates,
            'canonicalUrl' => $canonicalUrl,
            'localeLinks' => $localeLinks,
            'ogAlternateLocales' => $ogAlternateLocales,
            'organizationJsonLd' => $organizationJsonLd,
        ]);
    }
}

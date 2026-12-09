<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Enums\Locale;
use App\Services\LocalizedUrlService;
use App\Services\SiteSettingsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

final readonly class LayoutComposer
{
    public function __construct(
        private SiteSettingsService $siteSettings,
        private LocalizedUrlService $localizedUrls,
        private Request $request,
    ) {}

    public function compose(View $view): void
    {
        $currentLocale = $view->getData()['currentLocale'] ?? Locale::fromString(app()->getLocale());

        if (! $currentLocale instanceof Locale) {
            $currentLocale = Locale::default();
        }

        /** @var array<string, array{locale: Locale, url: string, active: bool}> $localeLinks */
        $localeLinks = [];

        foreach (Locale::supported() as $supportedLocale) {
            $localeLinks[$supportedLocale->value] = [
                'locale' => $supportedLocale,
                'url' => $this->localizedUrls->urlForLocale($supportedLocale, $this->request),
                'active' => $supportedLocale === $currentLocale,
            ];
        }

        $view->with([
            'currentLocale' => $currentLocale,
            'isRtl' => $currentLocale->isRtl(),
            'siteSettings' => $this->siteSettings,
            'hreflangAlternates' => $this->localizedUrls->hreflangAlternates($this->request),
            'canonicalUrl' => $this->localizedUrls->urlForLocale($currentLocale, $this->request),
            'localeLinks' => $localeLinks,
        ]);
    }
}

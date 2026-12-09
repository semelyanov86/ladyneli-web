<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Locale;
use App\Models\AddonService;
use App\Models\City;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

final readonly class StructuredDataService
{
    public function __construct(
        private SiteSettingsService $siteSettings,
    ) {}

    /**
     * Global Organization / LocalBusiness schema for Lady Neli LLC (Georgia).
     *
     * @return array<string, mixed>
     */
    public function organization(Locale $locale, ?string $baseUrl = null): array
    {
        $root = $this->resolveBaseUrl($baseUrl);
        $legalName = $this->siteSettings->legalName();
        $brandName = $this->siteSettings->brandName();
        $rawPhone = $this->siteSettings->phone();
        $phone = is_string($rawPhone) && ! preg_match('/00\s*00\s*00/', $rawPhone) ? trim($rawPhone) : null;
        $email = $this->siteSettings->email();
        $legalAddress = $this->siteSettings->legalAddress($locale);
        $sameAs = array_values(array_filter(
            $this->siteSettings->socialLinks(),
            static fn (string $url): bool => str_starts_with($url, 'http://') || str_starts_with($url, 'https://'),
        ));

        $address = [
            '@type' => 'PostalAddress',
            'addressLocality' => 'Tbilisi',
            'addressCountry' => 'GE',
        ];

        if (is_string($legalAddress) && trim($legalAddress) !== '') {
            $address['streetAddress'] = trim($legalAddress);
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => ['Organization', 'LocalBusiness'],
            '@id' => $root.'/#organization',
            'name' => $legalName,
            'alternateName' => $brandName,
            'url' => $root.'/'.$locale->value,
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $root.'/images/brand/Lady-Neli-Logo-Compact-960.png',
                'width' => 960,
                'height' => 536,
            ],
            'image' => $root.'/images/content/b13-wedding-ceremony.jpg',
            'description' => (string) __('site.meta.default_description', [], $locale->value),
            'priceRange' => '€€',
            'address' => $address,
            'areaServed' => [
                ['@type' => 'Country', 'name' => 'Georgia'],
                ['@type' => 'City', 'name' => 'Tbilisi'],
                ['@type' => 'City', 'name' => 'Batumi'],
                ['@type' => 'City', 'name' => 'Kutaisi'],
            ],
            'availableLanguage' => Locale::values(),
        ];

        if (is_string($email) && trim($email) !== '') {
            $schema['email'] = trim($email);
        }

        if ($phone !== null && $phone !== '') {
            $schema['telephone'] = $phone;
        }

        if ($sameAs !== []) {
            $schema['sameAs'] = $sameAs;
        }

        return $schema;
    }

    /**
     * BreadcrumbList JSON-LD for inner pages.
     *
     * @param  list<array{label: string, url?: string|null}>  $items
     * @return array<string, mixed>
     */
    public function breadcrumbs(Locale $locale, array $items, string $currentUrl): array
    {
        $listItems = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => (string) __('pages.breadcrumbs.home', [], $locale->value),
                'item' => route('localized.home', ['locale' => $locale->value]),
            ],
        ];

        $position = 2;

        foreach ($items as $item) {
            $label = trim($item['label']);

            if ($label === '') {
                continue;
            }

            $itemUrl = is_string($item['url'] ?? null) && trim($item['url']) !== ''
                ? trim($item['url'])
                : $currentUrl;

            $listItems[] = [
                '@type' => 'ListItem',
                'position' => $position,
                'name' => $label,
                'item' => $itemUrl,
            ];
            $position++;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }

    /**
     * FAQPage JSON-LD for the homepage.
     *
     * @param  Collection<int, Faq>  $faqs
     * @return array<string, mixed>|null
     */
    public function faqPage(Collection $faqs): ?array
    {
        $entities = [];

        foreach ($faqs as $faq) {
            $question = trim($faq->question);
            $answer = trim(preg_replace('/\s+/u', ' ', strip_tags($faq->answer)) ?? '');

            if ($question === '' || $answer === '') {
                continue;
            }

            $entities[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $answer,
                ],
            ];
        }

        if ($entities === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    /**
     * Article JSON-LD for blog posts (B01-B16).
     *
     * @return array<string, mixed>
     */
    public function article(Post $post, Locale $locale, string $canonicalUrl, ?string $baseUrl = null): array
    {
        $root = $this->resolveBaseUrl($baseUrl);
        $title = $post->getTranslation('title', $locale) ?? $post->slug;
        $description = $post->getTranslation('seo_description', $locale)
            ?? $post->getTranslation('lead', $locale)
            ?? (string) __('site.meta.default_description', [], $locale->value);
        $coverPath = is_string($post->cover_image) && trim($post->cover_image) !== ''
            ? trim($post->cover_image)
            : '/images/content/b13-civil-registration.webp';
        $imageUrl = $this->absoluteImageUrl($coverPath, $root);
        $publishedAt = $this->formatIsoDate($post->published_at ?? $post->created_at);
        $modifiedAt = $this->formatIsoDate($post->updated_at ?? $post->published_at ?? $post->created_at);
        $categoryName = $post->category?->getTranslation('name', $locale);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $title,
            'description' => $description,
            'inLanguage' => $locale->hreflang(),
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl,
            ],
            'image' => [$imageUrl],
            'author' => [
                '@type' => 'Organization',
                '@id' => $root.'/#organization',
                'name' => $this->siteSettings->legalName(),
            ],
            'publisher' => [
                '@type' => 'Organization',
                '@id' => $root.'/#organization',
                'name' => $this->siteSettings->legalName(),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $root.'/images/brand/Lady-Neli-Logo-Compact-960.png',
                ],
            ],
        ];

        if ($publishedAt !== null) {
            $schema['datePublished'] = $publishedAt;
        }

        if ($modifiedAt !== null) {
            $schema['dateModified'] = $modifiedAt;
        }

        if (is_string($categoryName) && trim($categoryName) !== '') {
            $schema['articleSection'] = trim($categoryName);
        }

        return $schema;
    }

    /**
     * Service + Offer JSON-LD for a city page (Tbilisi, Batumi, Kutaisi).
     *
     * @param  Collection<int, Package>  $packages
     * @return array<string, mixed>
     */
    public function cityService(
        City $city,
        Collection $packages,
        Locale $locale,
        string $canonicalUrl,
        ?string $baseUrl = null,
    ): array {
        $root = $this->resolveBaseUrl($baseUrl);
        $cityName = $city->getTranslation('name', $locale) ?? ucfirst($city->slug);
        $cityEnglishName = $city->getTranslation('name', Locale::En) ?? ucfirst($city->slug);
        $description = $city->getTranslation('seo_description', $locale)
            ?? $city->getTranslation('intro', $locale)
            ?? (string) __('site.meta.default_description', [], $locale->value);

        $offers = [];
        $packagesBaseUrl = route('localized.packages', ['locale' => $locale->value]);

        foreach ($packages as $package) {
            $offers[] = $this->packageOffer($package, $locale, $packagesBaseUrl.'#'.$package->slug);
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $cityName.' — '.(string) __('pages.city.packages_title', [], $locale->value),
            'description' => $description,
            'serviceType' => 'Marriage Registration & Wedding Planning',
            'url' => $canonicalUrl,
            'provider' => [
                '@type' => 'Organization',
                '@id' => $root.'/#organization',
                'name' => $this->siteSettings->legalName(),
            ],
            'areaServed' => [
                '@type' => 'City',
                'name' => $cityEnglishName,
                'containedInPlace' => [
                    '@type' => 'Country',
                    'name' => 'Georgia',
                ],
            ],
        ];

        if ($offers !== []) {
            $schema['offers'] = $offers;
        }

        return $schema;
    }

    /**
     * Service + OfferCatalog JSON-LD for the Packages catalog page.
     *
     * @param  Collection<int, Package>  $packages
     * @return array<string, mixed>
     */
    public function packagesService(
        Collection $packages,
        Locale $locale,
        string $canonicalUrl,
        ?string $baseUrl = null,
    ): array {
        $root = $this->resolveBaseUrl($baseUrl);
        $offers = [];

        foreach ($packages as $package) {
            $offers[] = $this->packageOffer($package, $locale, $canonicalUrl.'#'.$package->slug);
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => (string) __('pages.packages.title', [], $locale->value),
            'description' => (string) __('pages.packages.meta_description', [], $locale->value),
            'serviceType' => 'Marriage Registration & Wedding Planning',
            'url' => $canonicalUrl,
            'provider' => [
                '@type' => 'Organization',
                '@id' => $root.'/#organization',
                'name' => $this->siteSettings->legalName(),
            ],
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'Georgia',
            ],
        ];

        if ($offers !== []) {
            $schema['hasOfferCatalog'] = [
                '@type' => 'OfferCatalog',
                'name' => (string) __('pages.packages.title', [], $locale->value),
                'itemListElement' => $offers,
            ];
        }

        return $schema;
    }

    /**
     * Service + OfferCatalog JSON-LD for the Additional Services page.
     *
     * @param  Collection<int, AddonService>  $services
     * @return array<string, mixed>
     */
    public function addonServicesCatalog(
        Collection $services,
        Locale $locale,
        string $canonicalUrl,
        ?string $baseUrl = null,
    ): array {
        $root = $this->resolveBaseUrl($baseUrl);
        $offers = [];

        foreach ($services as $service) {
            $title = $service->getTranslation('title', $locale) ?? $service->slug;
            $description = $service->getTranslation('description', $locale);

            $offer = [
                '@type' => 'Offer',
                'name' => $title,
                'price' => $this->formatPrice((float) $service->price_eur),
                'priceCurrency' => 'EUR',
                'availability' => 'https://schema.org/InStock',
                'url' => $canonicalUrl.'#category-'.$service->category->value,
            ];

            if (is_string($description) && trim($description) !== '') {
                $offer['description'] = trim($description);
            }

            if (trim($service->crm_code) !== '') {
                $offer['sku'] = trim($service->crm_code);
            }

            $offers[] = $offer;
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => (string) __('pages.services.title', [], $locale->value),
            'description' => (string) __('pages.services.meta_description', [], $locale->value),
            'serviceType' => 'Wedding & Marriage Registration Add-On Services',
            'url' => $canonicalUrl,
            'provider' => [
                '@type' => 'Organization',
                '@id' => $root.'/#organization',
                'name' => $this->siteSettings->legalName(),
            ],
            'areaServed' => [
                '@type' => 'Country',
                'name' => 'Georgia',
            ],
        ];

        if ($offers !== []) {
            $schema['hasOfferCatalog'] = [
                '@type' => 'OfferCatalog',
                'name' => (string) __('pages.services.title', [], $locale->value),
                'itemListElement' => $offers,
            ];
        }

        return $schema;
    }

    /**
     * Safely JSON-encode structured data for inline `<script type="application/ld+json">`.
     *
     * @param  array<string, mixed>  $schema
     */
    public function encode(array $schema): string
    {
        return json_encode(
            $schema,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Resolve an absolute public URL for an image path, preferring a `.jpg` fallback when available on disk for social/schema compatibility.
     */
    public function socialImageUrl(string $path, ?string $baseUrl = null): string
    {
        $root = $this->resolveBaseUrl($baseUrl);
        $trimmed = trim($path);

        if ($trimmed === '') {
            return $root.'/images/content/b13-wedding-ceremony.jpg';
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        $normalized = '/'.ltrim($trimmed, '/');

        if (str_ends_with($normalized, '.webp')) {
            $jpgCandidate = substr($normalized, 0, -5).'.jpg';

            if (is_file(public_path(ltrim($jpgCandidate, '/')))) {
                return $root.$jpgCandidate;
            }
        }

        return $root.$normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function packageOffer(Package $package, Locale $locale, string $url): array
    {
        $title = $package->getTranslation('title', $locale) ?? $package->slug;
        $pitch = $package->getTranslation('pitch', $locale);
        $cityName = $package->city?->getTranslation('name', $locale);

        $offer = [
            '@type' => 'Offer',
            'name' => is_string($cityName) && $cityName !== '' ? $title.' ('.$cityName.')' : $title,
            'price' => $this->formatPrice((float) $package->price_eur),
            'priceCurrency' => 'EUR',
            'availability' => 'https://schema.org/InStock',
            'url' => $url,
        ];

        if (is_string($pitch) && trim($pitch) !== '') {
            $offer['description'] = trim($pitch);
        }

        if (trim($package->crm_code) !== '') {
            $offer['sku'] = trim($package->crm_code);
        }

        return $offer;
    }

    private function formatIsoDate(CarbonInterface|string|null $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toAtomString();
        }

        if (is_string($value) && trim($value) !== '') {
            return CarbonImmutable::parse($value)->toAtomString();
        }

        return null;
    }

    private function formatPrice(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    private function absoluteImageUrl(string $path, string $root): string
    {
        return $this->socialImageUrl($path, $root);
    }

    private function resolveBaseUrl(?string $baseUrl): string
    {
        if (is_string($baseUrl) && trim($baseUrl) !== '') {
            return rtrim(trim($baseUrl), '/');
        }

        $configured = config('app.url');

        if (is_string($configured) && trim($configured) !== '') {
            return rtrim(trim($configured), '/');
        }

        return rtrim(URL::to('/'), '/');
    }
}

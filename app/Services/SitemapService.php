<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Locale;
use App\Models\Page;
use App\Support\CacheKeys;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

final readonly class SitemapService
{
    private const int TTL_SECONDS = 3600;

    /**
     * Dedicated routes that already represent CMS page slugs, so they are not duplicated under /pages/{slug}.
     *
     * @var list<string>
     */
    private const array DEDICATED_PAGE_SLUGS = [
        'about',
        'guide',
        'privacy',
        'terms',
    ];

    public function __construct(
        private CatalogCacheService $catalogCache,
        private ContentCacheService $contentCache,
    ) {}

    public function renderXml(?string $baseUrl = null): string
    {
        $resolvedBaseUrl = $this->resolveBaseUrl($baseUrl);
        $cached = Cache::get(CacheKeys::SITEMAP_XML);

        if (
            is_array($cached)
            && ($cached['base_url'] ?? null) === $resolvedBaseUrl
            && is_string($cached['xml'] ?? null)
            && $cached['xml'] !== ''
        ) {
            return $cached['xml'];
        }

        $xml = $this->buildXml($resolvedBaseUrl);

        Cache::put(
            CacheKeys::SITEMAP_XML,
            [
                'base_url' => $resolvedBaseUrl,
                'xml' => $xml,
            ],
            self::TTL_SECONDS,
        );

        return $xml;
    }

    public function forgetCache(): void
    {
        Cache::forget(CacheKeys::SITEMAP_XML);
    }

    private function buildXml(string $baseUrl): string
    {
        $locales = Locale::supported();
        $defaultLocale = Locale::default();
        $entries = $this->collectPathEntries();

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">',
        ];

        foreach ($entries as $entry) {
            $relativePath = $entry['path'];
            $lastmod = $entry['lastmod'];
            $changefreq = $entry['changefreq'];
            $priority = $entry['priority'];

            foreach ($locales as $locale) {
                $loc = $this->escapeXml($baseUrl.'/'.$locale->value.$relativePath);
                $lines[] = '    <url>';
                $lines[] = '        <loc>'.$loc.'</loc>';

                if ($lastmod !== null) {
                    $lines[] = '        <lastmod>'.$this->escapeXml($lastmod).'</lastmod>';
                }

                $lines[] = '        <changefreq>'.$changefreq.'</changefreq>';
                $lines[] = '        <priority>'.$priority.'</priority>';

                foreach ($locales as $altLocale) {
                    $altHref = $this->escapeXml($baseUrl.'/'.$altLocale->value.$relativePath);
                    $lines[] = '        <xhtml:link rel="alternate" hreflang="'.$this->escapeXml($altLocale->hreflang()).'" href="'.$altHref.'" />';
                }

                $xDefaultHref = $this->escapeXml($baseUrl.'/'.$defaultLocale->value.$relativePath);
                $lines[] = '        <xhtml:link rel="alternate" hreflang="x-default" href="'.$xDefaultHref.'" />';
                $lines[] = '    </url>';
            }
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    /**
     * @return list<array{path: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function collectPathEntries(): array
    {
        $cities = $this->catalogCache->activeCities();
        $posts = $this->contentCache->publishedPosts();
        $pages = $this->contentCache->publishedPages();

        /** @var array<string, Page> $pagesBySlug */
        $pagesBySlug = [];

        foreach ($pages as $page) {
            $pagesBySlug[$page->slug] = $page;
        }

        $allTimestamps = [];
        foreach ($cities as $city) {
            $allTimestamps[] = $this->toCarbon($city->updated_at);
        }
        foreach ($posts as $post) {
            $allTimestamps[] = $this->toCarbon($post->updated_at ?? $post->published_at);
        }
        foreach ($pages as $page) {
            $allTimestamps[] = $this->toCarbon($page->updated_at);
        }

        $latestContentDate = $this->latestTimestamp($allTimestamps);

        $postTimestamps = [];
        foreach ($posts as $post) {
            $postTimestamps[] = $this->toCarbon($post->updated_at ?? $post->published_at);
        }

        $latestPostDate = $this->latestTimestamp($postTimestamps);

        /** @var list<array{path: string, lastmod: ?string, changefreq: string, priority: string}> $entries */
        $entries = [
            ['path' => '', 'lastmod' => $latestContentDate, 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['path' => '/documents', 'lastmod' => $latestContentDate, 'changefreq' => 'monthly', 'priority' => '0.9'],
            ['path' => '/packages', 'lastmod' => $latestContentDate, 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['path' => '/services', 'lastmod' => $latestContentDate, 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['path' => '/guide', 'lastmod' => $this->formatDate($pagesBySlug['guide']->updated_at ?? null) ?? $latestContentDate, 'changefreq' => 'monthly', 'priority' => '0.8'],
            ['path' => '/about', 'lastmod' => $this->formatDate($pagesBySlug['about']->updated_at ?? null) ?? $latestContentDate, 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['path' => '/stories', 'lastmod' => $latestContentDate, 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['path' => '/contacts', 'lastmod' => $latestContentDate, 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['path' => '/blog', 'lastmod' => $latestPostDate ?? $latestContentDate, 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['path' => '/privacy', 'lastmod' => $this->formatDate($pagesBySlug['privacy']->updated_at ?? null), 'changefreq' => 'yearly', 'priority' => '0.4'],
            ['path' => '/terms', 'lastmod' => $this->formatDate($pagesBySlug['terms']->updated_at ?? null), 'changefreq' => 'yearly', 'priority' => '0.4'],
        ];

        foreach ($cities as $city) {
            $entries[] = [
                'path' => '/cities/'.$city->slug,
                'lastmod' => $this->formatDate($city->updated_at) ?? $latestContentDate,
                'changefreq' => 'weekly',
                'priority' => '0.9',
            ];
        }

        foreach ($posts as $post) {
            $entries[] = [
                'path' => '/blog/'.$post->slug,
                'lastmod' => $this->formatDate($this->toCarbon($post->updated_at ?? $post->published_at)),
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ];
        }

        foreach ($pages as $page) {
            if (in_array($page->slug, self::DEDICATED_PAGE_SLUGS, true)) {
                continue;
            }

            $entries[] = [
                'path' => '/pages/'.$page->slug,
                'lastmod' => $this->formatDate($page->updated_at),
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ];
        }

        return $entries;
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

    /**
     * @param  list<CarbonInterface|null>  $timestamps
     */
    private function latestTimestamp(array $timestamps): ?string
    {
        $latest = null;

        foreach ($timestamps as $timestamp) {
            if (! $timestamp instanceof CarbonInterface) {
                continue;
            }

            if ($latest === null || $timestamp->greaterThan($latest)) {
                $latest = $timestamp;
            }
        }

        return $this->formatDate($latest);
    }

    private function toCarbon(CarbonInterface|string|null $value): ?CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '') {
            return CarbonImmutable::parse($value);
        }

        return null;
    }

    private function formatDate(?CarbonInterface $timestamp): ?string
    {
        return $timestamp?->toAtomString();
    }

    private function escapeXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

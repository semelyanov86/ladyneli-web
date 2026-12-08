<?php

declare(strict_types=1);

namespace App\Services\Vtiger;

use App\Enums\LeadFormId;

final class LeadSourceResolver
{
    /** @var list<string> */
    private const array PAID_MEDIUMS = [
        'cpc',
        'ppc',
        'paid',
        'paid_search',
        'paidsearch',
        'display',
        'pmax',
        'ads',
        'cpm',
    ];

    /** @var list<string> */
    private const array SOCIAL_MEDIUMS = [
        'social',
        'social-network',
        'social-media',
        'social_media',
        'sm',
        'paid_social',
        'paidsocial',
    ];

    /** @var list<string> */
    private const array SOCIAL_SOURCES = [
        'instagram',
        'ig',
        'facebook',
        'fb',
        'tiktok',
        'linkedin',
        'youtube',
        'vk',
        'pinterest',
        'twitter',
        'x',
    ];

    /** @var list<string> */
    private const array SOCIAL_DOMAINS = [
        'instagram.com',
        'facebook.com',
        'fb.com',
        'tiktok.com',
        'linkedin.com',
        'youtube.com',
        'youtu.be',
        'vk.com',
        'pinterest.com',
        'twitter.com',
        'x.com',
        't.co',
    ];

    /** @var list<string> */
    private const array SEARCH_DOMAINS = [
        'google.',
        'bing.com',
        'yandex.',
        'duckduckgo.com',
        'yahoo.com',
        'ecosia.org',
        'baidu.com',
        'search.brave.com',
    ];

    /**
     * Resolve Vtiger `leadsource` strictly according to Section 2 of crm-analytics-contract.md.
     *
     * @param  array<string, mixed>  $attribution
     */
    public static function resolve(array $attribution, LeadFormId $formId): string
    {
        if (self::hasGoogleAdsAttribution($attribution)) {
            return 'Google Ads';
        }

        $utmSource = strtolower(self::extractString($attribution, ['utm_source', 'last_utm_source']) ?? '');
        $utmMedium = strtolower(self::extractString($attribution, ['utm_medium', 'last_utm_medium']) ?? '');

        if ($utmSource === 'whatsapp') {
            return 'WhatsApp';
        }

        if ($utmSource === 'telegram') {
            return 'Telegram';
        }

        if ($utmSource === 'viber') {
            return 'Viber';
        }

        $referrer = self::extractString($attribution, ['referrer', 'landing_referrer', 'referrer_page']);
        $referrerHost = self::extractHost($referrer);

        if (
            self::extractString($attribution, ['fbclid', 'ttclid']) !== null
            || in_array($utmMedium, self::SOCIAL_MEDIUMS, true)
            || in_array($utmSource, self::SOCIAL_SOURCES, true)
            || self::matchesAnyDomain($referrerHost, self::SOCIAL_DOMAINS)
        ) {
            return 'Social Media';
        }

        if (
            $utmMedium === 'organic'
            || self::matchesSearchEngine($referrerHost)
        ) {
            return 'Organic Search';
        }

        if (
            in_array($utmMedium, ['referral', 'partner', 'affiliate'], true)
            || ($referrerHost !== null && ! self::isOwnHost($referrerHost))
        ) {
            return 'Referral';
        }

        return $formId === LeadFormId::Call ? 'Call Tracking' : 'Website Form';
    }

    /**
     * Extract a non-empty string value from flat or first_touch/last_touch nested attribution arrays.
     *
     * @param  array<string, mixed>  $attribution
     * @param  list<string>  $keys
     */
    public static function extractString(array $attribution, array $keys): ?string
    {
        foreach ($keys as $key) {
            $direct = $attribution[$key] ?? null;

            if (is_scalar($direct) && trim((string) $direct) !== '') {
                return trim((string) $direct);
            }
        }

        foreach (['first_touch', 'last_touch'] as $nestedGroup) {
            $nested = $attribution[$nestedGroup] ?? null;

            if (! is_array($nested)) {
                continue;
            }

            foreach ($keys as $key) {
                $value = $nested[$key] ?? null;

                if (is_scalar($value) && trim((string) $value) !== '') {
                    return trim((string) $value);
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $attribution
     */
    private static function hasGoogleAdsAttribution(array $attribution): bool
    {
        if (self::extractString($attribution, ['gclid', 'gbraid', 'wbraid', 'last_gclid']) !== null) {
            return true;
        }

        $firstSource = strtolower(self::extractString($attribution, ['utm_source']) ?? '');
        $firstMedium = strtolower(self::extractString($attribution, ['utm_medium']) ?? '');

        if (self::isGooglePaidPair($firstSource, $firstMedium)) {
            return true;
        }

        $lastSource = strtolower(self::extractString($attribution, ['last_utm_source']) ?? '');
        $lastMedium = strtolower(self::extractString($attribution, ['last_utm_medium']) ?? '');

        return self::isGooglePaidPair($lastSource, $lastMedium);
    }

    private static function isGooglePaidPair(string $source, string $medium): bool
    {
        return in_array($source, ['google', 'adwords', 'google_ads', 'googleads'], true)
            && in_array($medium, self::PAID_MEDIUMS, true);
    }

    private static function extractHost(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || trim($host) === '') {
            return null;
        }

        return strtolower(trim($host));
    }

    /**
     * @param  list<string>  $domains
     */
    private static function matchesAnyDomain(?string $host, array $domains): bool
    {
        if ($host === null) {
            return false;
        }

        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    private static function matchesSearchEngine(?string $host): bool
    {
        if ($host === null) {
            return false;
        }

        foreach (self::SEARCH_DOMAINS as $pattern) {
            if (str_ends_with($pattern, '.')) {
                if (str_starts_with($host, $pattern) || str_contains($host, '.'.$pattern)) {
                    return true;
                }

                continue;
            }

            if ($host === $pattern || str_ends_with($host, '.'.$pattern)) {
                return true;
            }
        }

        return false;
    }

    private static function isOwnHost(string $host): bool
    {
        if ($host === 'localhost' || $host === '127.0.0.1') {
            return true;
        }

        $appHost = self::extractHost(is_string(config('app.url')) ? config('app.url') : null);

        if ($appHost !== null && ($host === $appHost || str_ends_with($host, '.'.$appHost))) {
            return true;
        }

        return str_contains($host, 'ladyneli');
    }
}

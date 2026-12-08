<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Locale;
use App\Models\SiteSetting;
use App\Support\CacheKeys;
use App\Support\CacheModelHydrator;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

final class SiteSettingsService
{
    private const int TTL_SECONDS = 3600;

    public function get(): SiteSetting
    {
        $cached = Cache::get(CacheKeys::SITE_SETTINGS);

        if (is_array($cached) && is_array($cached['attributes'] ?? null)) {
            return CacheModelHydrator::hydrate(SiteSetting::class, $cached);
        }

        $setting = SiteSetting::query()->first();

        if (! $setting instanceof SiteSetting) {
            return new SiteSetting([
                'brand_name' => 'Lady Neli',
                'legal_name' => 'Lady Neli LLC',
            ]);
        }

        Cache::put(
            CacheKeys::SITE_SETTINGS,
            CacheModelHydrator::dehydrate($setting),
            self::TTL_SECONDS,
        );

        return $setting;
    }

    public function clearCache(): void
    {
        Cache::forget(CacheKeys::SITE_SETTINGS);
    }

    public function brandName(): string
    {
        return $this->get()->brand_name ?: 'Lady Neli';
    }

    public function legalName(): string
    {
        return $this->get()->legal_name ?: 'Lady Neli LLC';
    }

    public function phone(): ?string
    {
        return $this->get()->phone;
    }

    public function email(): ?string
    {
        return $this->get()->email;
    }

    public function whatsappUrl(): ?string
    {
        return $this->get()->whatsapp_url;
    }

    public function telegramUrl(): ?string
    {
        return $this->get()->telegram_url;
    }

    public function viberUrl(): ?string
    {
        return $this->get()->viber_url;
    }

    public function workingHours(string|Locale|null $locale = null): ?string
    {
        return $this->get()->getTranslation('working_hours', $locale);
    }

    public function legalAddress(string|Locale|null $locale = null): ?string
    {
        return $this->get()->getTranslation('legal_address', $locale);
    }

    public function legalNotice(string|Locale|null $locale = null): ?string
    {
        return $this->get()->getTranslation('legal_notice', $locale);
    }

    /**
     * @return array<string, string>
     */
    public function socialLinks(): array
    {
        $raw = $this->get()->social_links;

        if (! is_array($raw)) {
            return [];
        }

        $links = [];

        foreach ($raw as $network => $url) {
            if (trim($url) !== '') {
                $links[$network] = $url;
            }
        }

        return $links;
    }

    public function ga4MeasurementId(): ?string
    {
        return $this->get()->ga4_measurement_id;
    }

    public function gtmId(): ?string
    {
        return $this->get()->gtm_id;
    }

    public function googleAdsId(): ?string
    {
        return $this->get()->google_ads_id;
    }

    public function lastCrmSyncAt(): ?CarbonInterface
    {
        return $this->get()->last_crm_sync_at;
    }
}

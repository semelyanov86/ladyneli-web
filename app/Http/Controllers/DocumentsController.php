<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Models\City;
use App\Models\Package;
use App\Models\Post;
use App\Services\CatalogCacheService;
use App\Services\ContentCacheService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class DocumentsController extends Controller
{
    public function __construct(
        private readonly CatalogCacheService $catalogCache,
        private readonly ContentCacheService $contentCache,
    ) {}

    public function __invoke(Request $request, string $locale): View
    {
        $currentLocale = Locale::fromString($locale);

        $rawMode = strtolower(trim((string) $request->query('mode', 'plan')));
        $initialMode = in_array($rawMode, ['plan', 'check', 'estimate'], true) ? $rawMode : 'plan';

        $cities = $this->catalogCache->activeCities();
        $packages = $this->catalogCache->activePackages();
        $addonServices = $this->catalogCache->activeAddonServices();

        $rawCity = strtolower(trim((string) $request->query('city', '')));
        $matchedCity = $cities->first(static fn (City $city): bool => $city->slug === $rawCity);
        $initialCity = $matchedCity instanceof City ? $matchedCity->slug : '';

        $rawPackage = strtolower(trim((string) $request->query('package', '')));
        $matchedPackage = $packages->first(
            static fn (Package $package): bool => $package->slug === $rawPackage
                || strtolower((string) ($package->crm_code ?? '')) === $rawPackage
        );
        $initialPackage = $matchedPackage instanceof Package ? $matchedPackage->slug : '';

        if ($initialCity === '' && $matchedPackage instanceof Package && $matchedPackage->city instanceof City) {
            $initialCity = $matchedPackage->city->slug;
        }

        $rawAddons = trim((string) $request->query('addons', ''));
        /** @var list<string> $initialAddons */
        $initialAddons = [];

        if ($rawAddons !== '') {
            $validAddonSlugs = $addonServices->pluck('slug')->all();

            foreach (explode(',', $rawAddons) as $candidate) {
                $clean = strtolower(trim($candidate));

                if ($clean !== '' && in_array($clean, $validAddonSlugs, true)) {
                    $initialAddons[] = $clean;
                }
            }

            $initialAddons = array_values(array_unique($initialAddons));
        }

        $rawArticle = strtoupper(trim((string) $request->query('source_article', '')));
        /** @var Post|null $sourcePost */
        $sourcePost = $rawArticle !== ''
            ? $this->contentCache->publishedPosts()->first(
                static fn (Post $post): bool => is_string($post->code) && strtoupper($post->code) === $rawArticle
            )
            : null;

        $sourceArticle = $sourcePost instanceof Post && is_string($sourcePost->code)
            ? $sourcePost->code
            : ($rawArticle !== '' ? $rawArticle : '');
        $sourceTopic = trim((string) $request->query('source_topic', ''));

        if ($sourceTopic === '' && $sourcePost instanceof Post && is_string($sourcePost->source_topic)) {
            $sourceTopic = $sourcePost->source_topic;
        }

        $ctaId = trim((string) $request->query('cta_id', ''));

        $sourcePostTitle = $sourcePost instanceof Post
            ? ($sourcePost->getTranslation('title', $currentLocale) ?? $sourcePost->code)
            : '';

        /** @var list<array{slug: string, name: string, crm_value: string}> $cityOptions */
        $cityOptions = [];

        foreach ($cities as $city) {
            $cityOptions[] = [
                'slug' => $city->slug,
                'name' => $city->getTranslation('name', $currentLocale) ?? ucfirst($city->slug),
                'crm_value' => ucfirst($city->slug),
            ];
        }

        /** @var list<array{slug: string, crm_code: string, city_slug: string, city_name: string, tier: string, crm_tier: string, title: string, price_eur: float, price_is_from: bool, weekend_price_eur: ?float}> $packageOptions */
        $packageOptions = [];

        foreach ($packages as $package) {
            $citySlug = $package->city instanceof City ? $package->city->slug : '';
            $cityName = $package->city instanceof City
                ? ($package->city->getTranslation('name', $currentLocale) ?? ucfirst($citySlug))
                : '';

            $packageOptions[] = [
                'slug' => $package->slug,
                'crm_code' => $package->crm_code ?? $package->slug,
                'city_slug' => $citySlug,
                'city_name' => $cityName,
                'tier' => $package->tier->value,
                'crm_tier' => $package->tier->crmValue(),
                'title' => $package->getTranslation('title', $currentLocale) ?? $package->slug,
                'price_eur' => (float) $package->price_eur,
                'price_is_from' => $package->price_is_from,
                'weekend_price_eur' => $package->weekend_price_eur !== null ? (float) $package->weekend_price_eur : null,
            ];
        }

        /** @var list<array{slug: string, crm_code: string, title: string, category: string, category_label: string, city_scope: string, price_eur: float, price_is_from: bool, price_unit: string}> $addonOptions */
        $addonOptions = [];

        foreach ($addonServices as $service) {
            $addonOptions[] = [
                'slug' => $service->slug,
                'crm_code' => $service->crm_code ?? $service->slug,
                'title' => $service->getTranslation('title', $currentLocale) ?? $service->slug,
                'category' => $service->category->value,
                'category_label' => (string) __('site.categories.'.$service->category->value),
                'city_scope' => $service->city_scope,
                'price_eur' => (float) $service->price_eur,
                'price_is_from' => $service->price_is_from,
                'price_unit' => $service->price_unit,
            ];
        }

        $f01Config = [
            'sourceArticle' => $sourceArticle,
            'sourceTopic' => $sourceTopic !== '' ? $sourceTopic : 'personal-plan',
            'ctaId' => $ctaId,
            'i18n' => [
                'progress' => (string) __('forms.f01.progress'),
                'reviewProgress' => (string) __('forms.f01.review_progress'),
                'errorRequired' => (string) __('forms.validation.required'),
                'errorDate' => (string) __('forms.validation.date'),
                'errorRange' => (string) __('forms.validation.date_range'),
                'errorChannel' => (string) __('forms.validation.channel'),
                'errorContact' => (string) __('forms.validation.contact'),
                'contactPlaceholder' => (string) __('forms.common.contact_placeholder'),
                'contactHint' => (string) __('forms.common.contact_hint'),
                'channelPlaceholders' => [
                    'WhatsApp' => (string) __('forms.channel_placeholders.WhatsApp'),
                    'Telegram' => (string) __('forms.channel_placeholders.Telegram'),
                    'Viber' => (string) __('forms.channel_placeholders.Viber'),
                    'Phone' => (string) __('forms.channel_placeholders.Phone'),
                    'Email' => (string) __('forms.channel_placeholders.Email'),
                ],
                'channelHints' => [
                    'WhatsApp' => (string) __('forms.channel_hints.WhatsApp'),
                    'Telegram' => (string) __('forms.channel_hints.Telegram'),
                    'Viber' => (string) __('forms.channel_hints.Viber'),
                    'Phone' => (string) __('forms.channel_hints.Phone'),
                    'Email' => (string) __('forms.channel_hints.Email'),
                ],
                'labels' => [
                    'citizenship1' => (string) __('forms.f01.labels.citizenship1'),
                    'citizenship2' => (string) __('forms.f01.labels.citizenship2'),
                    'marriage1' => (string) __('forms.f01.labels.marriage1'),
                    'marriage_end1' => (string) __('forms.f01.labels.marriage_end1'),
                    'marriage2' => (string) __('forms.f01.labels.marriage2'),
                    'marriage_end2' => (string) __('forms.f01.labels.marriage_end2'),
                    'stay1' => (string) __('forms.f01.labels.stay1'),
                    'stay2' => (string) __('forms.f01.labels.stay2'),
                    'legalization_country' => (string) __('forms.f01.labels.legalization_country'),
                    'city' => (string) __('forms.f01.labels.city'),
                    'preferred_date' => (string) __('forms.f01.labels.preferred_date'),
                    'contact' => (string) __('forms.f01.labels.contact'),
                ],
                'valueLabels' => [
                    'marriage.no' => (string) __('forms.f01.answers.no'),
                    'marriage.yes' => (string) __('forms.f01.answers.yes'),
                    'marriage_end.divorce' => (string) __('forms.f01.answers.divorce'),
                    'marriage_end.death' => (string) __('forms.f01.answers.death'),
                    'stay.georgian' => (string) __('forms.f01.answers.georgian'),
                    'stay.visa_free' => (string) __('forms.f01.answers.visa_free'),
                    'stay.visa' => (string) __('forms.f01.answers.visa'),
                    'stay.permit' => (string) __('forms.f01.answers.permit'),
                    'city.Tbilisi' => (string) __('nav.cities.tbilisi'),
                    'city.Batumi' => (string) __('nav.cities.batumi'),
                    'city.Kutaisi' => (string) __('nav.cities.kutaisi'),
                    'city.Undecided' => (string) __('forms.f03.city_undecided'),
                    'date_mode.flexible' => (string) __('forms.f01.date_modes.flexible'),
                    'channel.WhatsApp' => (string) __('forms.channels.whatsapp'),
                    'channel.Telegram' => (string) __('forms.channels.telegram'),
                    'channel.Viber' => (string) __('forms.channels.viber'),
                    'channel.Phone' => (string) __('forms.channels.phone'),
                    'channel.Email' => (string) __('forms.channels.email'),
                ],
            ],
        ];

        $f02Config = [
            'sourceArticle' => $sourceArticle,
            'sourceTopic' => $sourceTopic !== '' ? $sourceTopic : 'document-check',
            'ctaId' => $ctaId,
            'prefillQuestion' => $sourcePostTitle !== '' ? $sourcePostTitle : '',
        ];

        $f03Config = [
            'cities' => $cityOptions,
            'packages' => $packageOptions,
            'addons' => $addonOptions,
            'initialCity' => $initialCity,
            'initialPackage' => $initialPackage,
            'initialAddons' => $initialAddons,
            'sourceArticle' => $sourceArticle,
            'sourceTopic' => $sourceTopic !== '' ? $sourceTopic : 'format-estimate',
            'ctaId' => $ctaId,
        ];

        return view('pages.documents', [
            'initialMode' => $initialMode,
            'sourcePost' => $sourcePost,
            'sourcePostTitle' => $sourcePostTitle,
            'sourceArticle' => $sourceArticle,
            'sourceTopic' => $sourceTopic,
            'ctaId' => $ctaId,
            'cities' => $cities,
            'f01Config' => $f01Config,
            'f02Config' => $f02Config,
            'f03Config' => $f03Config,
        ]);
    }
}

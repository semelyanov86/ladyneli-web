@extends ('layouts.app')

@section ('title',
    $city->getTranslation('seo_title', $currentLocale) ??
        $city->getTranslation('name', $currentLocale) . ' | Lady Neli')
@section ('description',
    $city->getTranslation('seo_description', $currentLocale) ??
        ($city->getTranslation('intro', $currentLocale) ??
            __('site.meta.default_description')))
@section ('og_image',
    $structuredData->socialImageUrl(
        match ($city->slug) {
            'batumi' => '/images/content/catalog-batumi.webp',
            'kutaisi' => '/images/content/catalog-kutaisi.webp',
            default => '/images/content/catalog-tbilisi.webp'
        }
    ))

@php
    $cityServiceJsonLd = $structuredData->encode(
        $structuredData->cityService($city, $packages, $currentLocale, $canonicalUrl),
    );
@endphp

@push ('head')
    @php
        $cityLcpWebp = match ($city->slug) {
            'batumi' => '/images/content/catalog-batumi-720w.webp',
            'kutaisi' => '/images/content/catalog-kutaisi-800w.webp',
            default => '/images/content/catalog-tbilisi-720w.webp',
        };
    @endphp
    <link
        rel="preload"
        as="image"
        type="image/webp"
        href="{{ $cityLcpWebp }}"
        fetchpriority="high"
    />
@endpush

@push ('json_ld')
    <script type="application/ld+json">
        {!! $cityServiceJsonLd !!}
    </script>
@endpush

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $citySlug = $city->slug;
        $cityName = $city->getTranslation('name', $currentLocale) ?? ucfirst($citySlug);
        $cityLocative = $city->getTranslation('locative', $currentLocale) ?? $cityName;
        $cityRegion = $city->getTranslation('region', $currentLocale);
        $cityIntro = $city->getTranslation('intro', $currentLocale);
        $routeAdvice = $city->getTranslation('route_advice', $currentLocale);
        $documentsUrl = route('localized.documents', ['locale' => $localeCode]);
        $packagesUrl = route('localized.packages', ['locale' => $localeCode]);
        $servicesUrl = route('localized.services', ['locale' => $localeCode]);

        $heroMediaMap = [
            'tbilisi' => [
                ...\App\Support\ResponsiveImage::forPath('/images/content/catalog-tbilisi.webp'),
                'jpg' => '/images/content/catalog-tbilisi.jpg',
            ],
            'batumi' => [
                ...\App\Support\ResponsiveImage::forPath('/images/content/catalog-batumi.webp'),
                'jpg' => '/images/content/catalog-batumi.jpg',
            ],
            'kutaisi' => [
                ...\App\Support\ResponsiveImage::forPath('/images/content/catalog-kutaisi.webp'),
                'jpg' => '/images/content/catalog-kutaisi.jpg',
            ],
        ];

        $heroMedia = $heroMediaMap[$citySlug] ?? [
            ...\App\Support\ResponsiveImage::forPath(
                $city->hero_image ?: '/images/content/catalog-tbilisi.webp',
            ),
            'jpg' => '/images/content/catalog-tbilisi.jpg',
        ];

        $otherCityMediaMap = [
            'tbilisi' => [
                'src' => '/assets/img/photo-f99415291-500.webp',
                'srcset' =>
                    '/assets/img/photo-f99415291-500.webp 500w, /assets/img/photo-f99415291-960.webp 960w',
                'width' => 500,
                'height' => 502,
            ],
            'batumi' => [
                'src' => '/assets/img/photo-f45854879-500.webp',
                'srcset' =>
                    '/assets/img/photo-f45854879-500.webp 500w, /assets/img/photo-f45854879-960.webp 960w',
                'width' => 500,
                'height' => 320,
            ],
            'kutaisi' => [
                'src' => '/images/content/catalog-kutaisi-480w.webp',
                'srcset' =>
                    '/images/content/catalog-kutaisi-480w.webp 480w, /images/content/catalog-kutaisi-800w.webp 800w',
                'width' => 480,
                'height' => 320,
            ],
        ];

        $cityEstimateUrl =
            $documentsUrl .
            '?' .
            http_build_query([
                'mode' => 'estimate',
                'city' => $citySlug,
            ]) .
            '#estimate-form';
    @endphp

    {{-- 1. LOCALIZED CITY PHOTO HERO --}}
    <section class="ln-inner-hero" data-enter aria-labelledby="city-hero-h">
        <div class="wrap">
            <x-site.breadcrumbs
                :items="[
                    ['label' => __('nav.items.packages'), 'url' => $packagesUrl],
                    ['label' => $cityName],
                ]"
            />

            <div class="ln-inner-hero__split">
                <div class="ln-inner-hero__body">
                    <div class="flex flex-wrap items-center gap-2">
                        @if (is_string($cityRegion) && $cityRegion !== '')
                            <span class="ln-badge ln-badge--neutral">{{ $cityRegion }}</span>
                        @endif
                        @if ($startingPrice !== null)
                            <span class="ln-badge">
                                {{ $cityName }} ·
                                <x-site.price
                                    class="font-bold text-[#984830]"
                                    :amount="$startingPrice"
                                    :is-from="true"
                                />
                            </span>
                        @endif
                    </div>

                    <h1 id="city-hero-h" class="ln-inner-hero__title">
                        {{ $cityName }} — {{ __('pages.city.packages_title') }}
                    </h1>

                    @if (is_string($cityIntro) && $cityIntro !== '')
                        <p class="ln-inner-hero__lead">{{ $cityIntro }}</p>
                    @endif

                    <div class="btn-row pt-1">
                        <a
                            class="btn btn--primary"
                            href="{{ $cityEstimateUrl }}"
                            data-cta-id="city-hero-f03-{{ $citySlug }}"
                        >
                            {{ __('pages.city.cta_estimate') }}
                        </a>
                        <a
                            class="btn btn--secondary"
                            href="#city-packages"
                            data-cta-id="city-hero-packages-{{ $citySlug }}"
                        >
                            {{ __('pages.city.cta_packages') }}
                        </a>
                    </div>
                </div>

                <div class="ln-inner-hero__media">
                    <picture>
                        <source
                            srcset="{{ $heroMedia['srcset'] !== '' ? $heroMedia['srcset'] : $heroMedia['src'] }}"
                            sizes="(max-width: 639px) 360px, (max-width: 1023px) 720px, 480px"
                            type="image/webp"
                        />
                        <img
                            src="{{ $heroMedia['jpg'] }}"
                            alt="{{ __('home.cities_packages.city_alts.' . $citySlug) }}"
                            width="{{ $heroMedia['width'] }}"
                            height="{{ $heroMedia['height'] }}"
                            fetchpriority="high"
                            decoding="async"
                            data-source="client"
                        />
                    </picture>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. CITY PACKAGES (LIGHT BACKGROUND, CLEAR PRICES, F03 CTA) --}}
    <section
        class="ln-page-section ground-surface"
        id="city-packages"
        aria-labelledby="city-packages-h"
    >
        <div class="wrap">
            <div class="ln-section-head">
                <h2 id="city-packages-h">
                    {{ __('pages.city.packages_title') }} {{ $cityLocative }}
                </h2>
                <p>{{ __('pages.city.packages_lead') }}</p>
            </div>

            <div class="ln-grid-2">
                @foreach ($packages as $package)
                    <x-site.package-card
                        :package="$package"
                        :show-city-badge="false"
                        :show-city-link="false"
                        :cta-prefix="'city-' . $citySlug"
                    />
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. REGISTRATION LOCATIONS & ROUTE ADVICE --}}
    <section class="ln-page-section" id="city-places" aria-labelledby="city-places-h">
        <div class="wrap">
            <div class="ln-section-head">
                <h2 id="city-places-h">{{ __('pages.city.places_title') }}</h2>
                <p>{{ __('pages.city.places_lead') }}</p>
            </div>

            @if ($places !== [])
                <div class="ln-grid-2">
                    @foreach ($places as $index => $place)
                        <article class="card ln-card m-nolift">
                            <span class="ln-step-num w-fit" dir="ltr">
                                {{
                                    str_pad(
                                        (string) ($index + 1),
                                        2,
                                        '0',
                                        STR_PAD_LEFT,
                                    )
                                }}
                            </span>
                            <h3 class="m-0 text-lg font-semibold text-[#302923]">
                                {{ $place['title'] }}
                            </h3>
                            @if ($place['description'] !== '')
                                <p class="m-0 text-sm leading-relaxed text-[#554E48]">
                                    {{ $place['description'] }}
                                </p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif

            @if (is_string($routeAdvice) && $routeAdvice !== '')
                <div class="card ln-card m-nolift mt-6 border-[#D9D8CF] bg-[#FFFFFF]">
                    <span class="ln-badge ln-badge--sage w-fit">
                        {{ __('pages.city.route_badge') }}
                    </span>
                    <h3 class="m-0 text-xl font-semibold text-[#302923]">
                        {{ __('pages.city.route_title') }}
                    </h3>
                    <p class="m-0 max-w-3xl text-base leading-relaxed text-[#302923]">
                        {{ $routeAdvice }}
                    </p>
                </div>
            @endif
        </div>
    </section>

    {{-- 4. RELEVANT ADD-ON SERVICES FOR THIS CITY --}}
    @if ($addonServices->isNotEmpty())
        <section
            class="ln-page-section ground-surface"
            id="city-addons"
            aria-labelledby="city-addons-h"
        >
            <div class="wrap">
                <div class="ln-section-head ln-section-head--split">
                    <div>
                        <h2 id="city-addons-h">{{ __('pages.city.addons_title') }}</h2>
                        <p>{{ __('pages.city.addons_lead') }}</p>
                    </div>
                    <a
                        class="btn btn--secondary shrink-0"
                        href="{{ $servicesUrl }}?city={{ $citySlug }}"
                        data-cta-id="city-addons-builder-{{ $citySlug }}"
                    >
                        {{ __('pages.city.addons_cta') }}
                    </a>
                </div>

                <div class="ln-grid-2">
                    @foreach ($addonServices as $service)
                        <article class="card ln-card m-nolift">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="m-0 text-xs font-medium text-[#554E48]">
                                        {{
                                            __(
                                                'site.categories.' . $service->category->value,
                                            )
                                        }}
                                    </p>
                                    <h3 class="mt-1 mb-0 text-base font-semibold text-[#302923]">
                                        {{
                                            $service->getTranslation(
                                                'title',
                                                $currentLocale,
                                            )
                                        }}
                                    </h3>
                                </div>
                                <x-site.price
                                    class="shrink-0 text-base font-bold text-[#984830]"
                                    :amount="$service->price_eur"
                                    :is-from="$service->price_is_from"
                                    :unit="$service->price_unit"
                                />
                            </div>
                            @php
                                $serviceDescription = $service->getTranslation('description', $currentLocale);
                            @endphp
                            @if (is_string($serviceDescription) && $serviceDescription !== '')
                                <p class="m-0 text-sm leading-relaxed text-[#554E48]">
                                    {{ $serviceDescription }}
                                </p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 5. LINKS TO THE 2 OTHER CITIES --}}
    @if ($otherCities->isNotEmpty())
        <section class="ln-page-section" id="other-cities" aria-labelledby="other-cities-h">
            <div class="wrap">
                <div class="ln-section-head">
                    <h2 id="other-cities-h">
                        {{
                            __(
                                'pages.city.other_cities_title',
                            )
                        }}
                    </h2>
                    <p>{{ __('pages.city.other_cities_lead') }}</p>
                </div>

                <div class="ln-grid-2">
                    @foreach ($otherCities as $otherCity)
                        @php
                            $otherSlug = $otherCity->slug;
                            $otherPrice = $cityMinPrices[$otherSlug] ?? 850;
                            $otherMedia = $otherCityMediaMap[$otherSlug] ?? $otherCityMediaMap['kutaisi'];
                            $otherUrl = route('localized.city.show', ['locale' => $localeCode, 'slug' => $otherSlug]);
                            $otherIntro = (string) ($otherCity->getTranslation('intro', $currentLocale) ?? '');
                            $otherSummary = preg_split('/(?<=[.!?])\s+/u', trim($otherIntro), 2)[0] ?? $otherIntro;
                        @endphp
                        <article class="card ln-city-card">
                            <a
                                class="ln-city-card__media m-zoom"
                                href="{{ $otherUrl }}"
                                tabindex="-1"
                                aria-hidden="true"
                            >
                                <img
                                    class="frame__img"
                                    src="{{ $otherMedia['src'] }}"
                                    srcset="{{ $otherMedia['srcset'] }}"
                                    sizes="(max-width: 639px) 342px, 600px"
                                    alt="{{ __('home.cities_packages.city_alts.' . $otherSlug) }}"
                                    width="{{ $otherMedia['width'] }}"
                                    height="{{ $otherMedia['height'] }}"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </a>
                            <div class="ln-city-card__body">
                                <h3 class="ln-city-card__headline">
                                    <span>{{
                                        $otherCity->getTranslation(
                                            'name',
                                            $currentLocale,
                                        )
                                    }}</span>
                                    <span aria-hidden="true" class="text-[#554E48]">·</span>
                                    <x-site.price
                                        class="ln-city-card__price"
                                        :amount="$otherPrice"
                                        :is-from="true"
                                    />
                                </h3>
                                <p class="m-0 flex-1 text-sm text-[#302923]">{{ $otherSummary }}</p>
                                <a
                                    class="link mt-2 text-sm"
                                    href="{{ $otherUrl }}"
                                    data-cta-id="city-other-{{ $otherSlug }}"
                                >
                                    {{ __('pages.city.other_city_cta') }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

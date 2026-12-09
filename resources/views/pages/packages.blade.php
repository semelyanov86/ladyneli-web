@extends ('layouts.app')

@section ('title', __('pages.packages.meta_title'))
@section ('description', __('pages.packages.meta_description'))
@section ('og_image', $structuredData->socialImageUrl('/images/content/b14-georgian-wedding.webp'))

@php
    $packagesServiceJsonLd = $structuredData->encode(
        $structuredData->packagesService($packages, $currentLocale, $canonicalUrl),
    );
@endphp

@push ('json_ld')
    <script type="application/ld+json">
        {!! $packagesServiceJsonLd !!}
    </script>
@endpush

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $documentsUrl = route('localized.documents', ['locale' => $localeCode]);
        $guideUrl = route('localized.guide', ['locale' => $localeCode]);
        $defaultCityPrices = [
            'tbilisi' => 800,
            'batumi' => 900,
            'kutaisi' => 850,
        ];
        $cityMediaMap = [
            'tbilisi' => [
                'src' => '/assets/img/photo-f99415291-500.webp',
                'srcset' =>
                    '/assets/img/photo-f99415291-500.webp 500w, /assets/img/photo-f99415291-960.webp 960w',
                'width' => 500,
                'height' => 502,
                'source' => 'stand-in',
            ],
            'batumi' => [
                'src' => '/assets/img/photo-f45854879-500.webp',
                'srcset' =>
                    '/assets/img/photo-f45854879-500.webp 500w, /assets/img/photo-f45854879-960.webp 960w',
                'width' => 500,
                'height' => 320,
                'source' => 'stand-in',
            ],
            'kutaisi' => [
                'src' => '/images/content/catalog-kutaisi-480w.webp',
                'srcset' =>
                    '/images/content/catalog-kutaisi-480w.webp 480w, /images/content/catalog-kutaisi-800w.webp 800w',
                'width' => 480,
                'height' => 320,
                'source' => 'client',
            ],
        ];

        $filterEntries = [];
        foreach ($packages as $pkg) {
            $filterEntries[] = [
                'slug' => $pkg->slug,
                'city' => $pkg->city?->slug ?? '',
                'format' => $pkg->format->value,
            ];
        }
    @endphp

    {{-- 1. PAGE HERO --}}
    <section class="ln-inner-hero" data-enter aria-labelledby="packages-hero-h">
        <div class="wrap">
            <x-site.breadcrumbs :items="[['label' => __('nav.items.packages')]]" />
            <div class="ln-inner-hero__split">
                <div class="ln-inner-hero__body">
                    <p class="t-label m-0 text-[#554E48]">{{ __('pages.packages.eyebrow') }}</p>
                    <h1 id="packages-hero-h" class="ln-inner-hero__title">
                        {{ __('pages.packages.title') }}
                    </h1>
                    <p class="ln-inner-hero__lead">{{ __('pages.packages.lead') }}</p>
                    <div class="btn-row pt-1">
                        <a
                            class="btn btn--primary"
                            href="{{ $documentsUrl }}?mode=estimate#estimate-form"
                            data-cta-id="packages-hero-f03"
                        >
                            {{ __('pages.packages.cta_estimate') }}
                        </a>
                        <a
                            class="btn btn--secondary"
                            href="{{ $guideUrl }}"
                            data-cta-id="packages-hero-guide"
                        >
                            {{ __('pages.packages.cta_guide') }}
                        </a>
                    </div>
                </div>
                <div class="ln-inner-hero__media">
                    <img
                        src="/images/content/b14-georgian-wedding-960w.webp"
                        srcset="
                            /images/content/b14-georgian-wedding-540w.webp   540w,
                            /images/content/b14-georgian-wedding-960w.webp   960w,
                            /images/content/b14-georgian-wedding-1280w.webp 1280w
                        "
                        sizes="(max-width: 1023px) 100vw, 480px"
                        alt="{{ __('home.photos.packages.0') }}"
                        width="960"
                        height="720"
                        fetchpriority="high"
                        decoding="async"
                        data-source="client"
                    />
                </div>
            </div>
        </div>
    </section>

    {{-- 2. FOUR CORE PACKAGES COMPARATIVE SHOWCASE --}}
    <section
        class="ln-page-section ground-surface"
        id="core-packages"
        aria-labelledby="core-packages-h"
    >
        <div class="wrap">
            <div class="ln-section-head">
                <h2 id="core-packages-h">
                    {{
                        __(
                            'pages.packages.showcase_title',
                        )
                    }}
                </h2>
                <p>{{ __('pages.packages.showcase_lead') }}</p>
            </div>

            <div class="ln-grid-4">
                @foreach ($featuredPackages as $featured)
                    @php
                        $featuredCitySlug = $featured->city?->slug ?? 'tbilisi';
                        $featuredEstimateUrl =
                            $documentsUrl .
                            '?' .
                            http_build_query([
                                'mode' => 'estimate',
                                'city' => $featuredCitySlug,
                                'package' => $featured->slug,
                            ]) .
                            '#estimate-form';
                    @endphp
                    <article class="card ln-card ln-tier-card">
                        <span class="ln-badge w-fit">
                            {{
                                __(
                                    'site.formats.' . $featured->format->value,
                                )
                            }}
                        </span>
                        <h3 class="m-0 text-lg font-semibold text-[#302923]">
                            {{
                                $featured->getTranslation(
                                    'title',
                                    $currentLocale,
                                )
                            }}
                        </h3>
                        <p class="m-0 text-2xl font-bold text-[#984830]">
                            <x-site.price
                                :amount="$featured->price_eur"
                                :is-from="$featured->price_is_from"
                            />
                        </p>
                        <p class="m-0 flex-1 text-sm leading-relaxed text-[#554E48]">
                            {{
                                $featured->getTranslation(
                                    'pitch',
                                    $currentLocale,
                                )
                            }}
                        </p>
                        <div class="mt-auto flex flex-col gap-2 pt-2">
                            <a
                                class="btn btn--secondary w-full justify-center"
                                href="{{ $featuredEstimateUrl }}"
                                data-cta-id="packages-core-f03-{{ $featured->slug }}"
                            >
                                {{
                                    __(
                                        'pages.packages.cta_calculate_package',
                                    )
                                }}
                            </a>
                            <a class="link self-start text-sm" href="#{{ $featured->slug }}">
                                {{ __('site.actions.learn_more') }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. INTERACTIVE CITY & FORMAT CATALOG FILTER --}}
    <section
        class="ln-page-section"
        id="catalog"
        aria-labelledby="catalog-h"
        x-data="packageCatalogFilter(@js($filterEntries))"
    >
        <div class="wrap">
            <div class="ln-section-head">
                <h2 id="catalog-h">{{ __('pages.packages.filter_title') }}</h2>
                <p>{{ __('pages.packages.filter_lead') }}</p>
            </div>

            <div class="ln-filter-panel">
                <div class="ln-filter-group">
                    <p class="ln-filter-group__label">
                        {{
                            __(
                                'pages.packages.filter_city_label',
                            )
                        }}
                    </p>
                    <div
                        class="ln-filter-pills"
                        role="group"
                        aria-label="{{ __('pages.packages.filter_city_label') }}"
                    >
                        <button
                            type="button"
                            class="ln-filter-pill"
                            :aria-pressed="(selectedCity === 'all').toString()"
                            @click="setCity('all')"
                        >
                            {{ __('pages.packages.all_cities') }}
                        </button>
                        @foreach ($cities as $city)
                            <button
                                type="button"
                                class="ln-filter-pill"
                                :aria-pressed="(selectedCity === '{{ $city->slug }}').toString()"
                                @click="setCity('{{ $city->slug }}')"
                            >
                                {{
                                    $city->getTranslation(
                                        'name',
                                        $currentLocale,
                                    )
                                }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="ln-filter-group">
                    <p class="ln-filter-group__label">
                        {{
                            __(
                                'pages.packages.filter_format_label',
                            )
                        }}
                    </p>
                    <div
                        class="ln-filter-pills"
                        role="group"
                        aria-label="{{ __('pages.packages.filter_format_label') }}"
                    >
                        <button
                            type="button"
                            class="ln-filter-pill"
                            :aria-pressed="(selectedFormat === 'all').toString()"
                            @click="setFormat('all')"
                        >
                            {{ __('pages.packages.all_formats') }}
                        </button>
                        @foreach ($formats as $format)
                            <button
                                type="button"
                                class="ln-filter-pill"
                                :aria-pressed="(selectedFormat === '{{ $format->value }}').toString()"
                                @click="setFormat('{{ $format->value }}')"
                            >
                                {{
                                    __(
                                        'site.formats.' . $format->value,
                                    )
                                }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="ln-filter-status">
                    <span>
                        {{
                            __(
                                'pages.packages.packages_count',
                            )
                        }}
                        <strong x-text="visibleCount">{{ $packages->count() }}</strong>
                    </span>
                    <button
                        type="button"
                        class="link min-h-[44px] cursor-pointer border-0 bg-transparent p-0 text-sm"
                        x-show="selectedCity !== 'all' || selectedFormat !== 'all'"
                        x-cloak
                        @click="reset()"
                    >
                        {{ __('pages.packages.reset_filters') }}
                    </button>
                </div>
            </div>

            <div class="ln-grid-2 mt-6">
                @foreach ($packages as $package)
                    @php
                        $pkgCitySlug = $package->city?->slug ?? '';
                    @endphp
                    <div
                        x-show="matches('{{ $pkgCitySlug }}', '{{ $package->format->value }}')"
                        class="flex"
                    >
                        <x-site.package-card
                            :package="$package"
                            :show-city-badge="true"
                            :show-city-link="true"
                            cta-prefix="packages"
                            class="w-full"
                        />
                    </div>
                @endforeach
            </div>

            <div class="card ln-card m-nolift mt-6 items-start" x-show="visibleCount === 0" x-cloak>
                <p class="m-0 text-base text-[#302923]">{{ __('pages.packages.empty_filter') }}</p>
                <div class="btn-row">
                    <button type="button" class="btn btn--secondary" @click="reset()">
                        {{ __('pages.packages.reset_filters') }}
                    </button>
                    <a
                        class="btn btn--primary"
                        href="{{ $documentsUrl }}?mode=estimate#estimate-form"
                    >
                        {{ __('pages.packages.cta_estimate') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. TRANSPARENCY: INCLUDED VS SEPARATE --}}
    <section
        class="ln-page-section ground-surface"
        id="transparency"
        aria-labelledby="transparency-h"
    >
        <div class="wrap">
            <div class="ln-section-head">
                <h2 id="transparency-h">
                    {{
                        __(
                            'pages.packages.transparency_title',
                        )
                    }}
                </h2>
                <p>{{
                    __(
                        'pages.packages.transparency_lead',
                    )
                }}</p>
            </div>

            <div class="ln-grid-2">
                <div class="card ln-card m-nolift">
                    <span class="ln-badge ln-badge--sage w-fit">
                        {{
                            __(
                                'pages.packages.included_title',
                            )
                        }}
                    </span>
                    <ul class="ln-checklist">
                        @foreach (__('pages.packages.included_items') as $includedItem)
                            <li>{{ $includedItem }}</li>
                        @endforeach
                    </ul>
                </div>

                <div class="card ln-card m-nolift">
                    <span class="ln-badge w-fit">
                        {{
                            __(
                                'pages.packages.separate_title',
                            )
                        }}
                    </span>
                    <ul class="ln-checklist ln-checklist--neutral">
                        @foreach (__('pages.packages.separate_items') as $separateItem)
                            <li>{{ $separateItem }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. CITY LINKS --}}
    <section class="ln-page-section" id="cities-compare" aria-labelledby="cities-compare-h">
        <div class="wrap">
            <div class="ln-section-head">
                <h2 id="cities-compare-h">{{ __('pages.packages.cities_title') }}</h2>
                <p>{{ __('pages.packages.cities_lead') }}</p>
            </div>

            <div class="ln-grid-3">
                @foreach ($cities as $city)
                    @php
                        $citySlug = $city->slug;
                        $cityPrice = $cityMinPrices[$citySlug] ?? ($defaultCityPrices[$citySlug] ?? 800);
                        $media = $cityMediaMap[$citySlug] ?? $cityMediaMap['kutaisi'];
                        $cityUrl = route('localized.city.show', ['locale' => $localeCode, 'slug' => $citySlug]);
                        $cityIntro = (string) ($city->getTranslation('intro', $currentLocale) ?? '');
                        $citySummary = preg_split('/(?<=[.!?])\s+/u', trim($cityIntro), 2)[0] ?? $cityIntro;
                    @endphp
                    <article class="card ln-city-card">
                        <a
                            class="ln-city-card__media m-zoom"
                            href="{{ $cityUrl }}"
                            tabindex="-1"
                            aria-hidden="true"
                        >
                            <img
                                class="frame__img"
                                src="{{ $media['src'] }}"
                                srcset="{{ $media['srcset'] }}"
                                sizes="(max-width: 639px) 342px, (max-width: 1023px) 672px, 410px"
                                alt="{{ __('home.cities_packages.city_alts.' . $citySlug) }}"
                                width="{{ $media['width'] }}"
                                height="{{ $media['height'] }}"
                                loading="lazy"
                                decoding="async"
                                data-source="{{ $media['source'] }}"
                            />
                        </a>
                        <div class="ln-city-card__body">
                            <h3 class="ln-city-card__headline">
                                <span>{{
                                    $city->getTranslation(
                                        'name',
                                        $currentLocale,
                                    )
                                }}</span>
                                <span aria-hidden="true" class="text-[#554E48]">·</span>
                                <x-site.price
                                    class="ln-city-card__price"
                                    :amount="$cityPrice"
                                    :is-from="true"
                                />
                            </h3>
                            <p class="m-0 flex-1 text-sm text-[#302923]">{{ $citySummary }}</p>
                            <a
                                class="link mt-2 text-sm"
                                href="{{ $cityUrl }}"
                                data-cta-id="packages-city-card-{{ $citySlug }}"
                            >
                                {{ __('pages.packages.cities_cta') }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endsection

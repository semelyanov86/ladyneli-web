@extends ('layouts.app')

@section ('title', __('pages.services.meta_title'))
@section ('description', __('pages.services.meta_description'))

@php
    $servicesCatalogJsonLd = $structuredData->encode(
        $structuredData->addonServicesCatalog($addonServices, $currentLocale, $canonicalUrl),
    );
@endphp

@push ('json_ld')
    <script type="application/ld+json">
        {!! $servicesCatalogJsonLd !!}
    </script>
@endpush

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $documentsUrl = route('localized.documents', ['locale' => $localeCode]);
        $requestedCity = strtolower((string) request()->query('city', 'all'));
        $validCitySlugs = $cities->pluck('slug')->all();
        $initialCity = in_array($requestedCity, $validCitySlugs, true) ? $requestedCity : 'all';

        $builderConfig = [
            'items' => $builderCatalog,
            'baseUrl' => $documentsUrl,
            'initialCity' => $initialCity,
        ];
    @endphp

    {{-- 1. HERO --}}
    <section class="ln-inner-hero" data-enter aria-labelledby="services-hero-h">
        <div class="wrap">
            <x-site.breadcrumbs :items="[['label' => __('nav.items.services')]]" />
            <div class="ln-inner-hero__compact">
                <p class="t-label m-0 text-[#554E48]">{{ __('pages.services.eyebrow') }}</p>
                <h1 id="services-hero-h" class="ln-inner-hero__title">
                    {{ __('pages.services.title') }}
                </h1>
                <p class="ln-inner-hero__lead">{{ __('pages.services.lead') }}</p>
            </div>
        </div>
    </section>

    {{-- 2. INTERACTIVE ADD-ON CATALOG & BUILDER --}}
    <section
        class="ln-page-section ground-surface"
        id="addon-builder"
        aria-labelledby="builder-summary-h"
        x-data="addonBuilder(@js($builderConfig))"
    >
        <div class="wrap">
            {{-- Filter bar: City + Category --}}
            <div class="ln-filter-panel mb-8">
                <div class="ln-filter-group">
                    <p class="ln-filter-group__label">
                        {{
                            __(
                                'pages.services.city_filter_label',
                            )
                        }}
                    </p>
                    <div
                        class="ln-filter-pills"
                        role="group"
                        aria-label="{{ __('pages.services.city_filter_label') }}"
                    >
                        <button
                            type="button"
                            class="ln-filter-pill"
                            :aria-pressed="(activeCity === 'all').toString()"
                            @click="setCity('all')"
                        >
                            {{ __('pages.services.city_all') }}
                        </button>
                        @foreach ($cities as $city)
                            <button
                                type="button"
                                class="ln-filter-pill"
                                :aria-pressed="(activeCity === '{{ $city->slug }}').toString()"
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
                    <div
                        class="ln-filter-pills"
                        role="group"
                        aria-label="{{ __('nav.items.services') }}"
                    >
                        <button
                            type="button"
                            class="ln-filter-pill"
                            :aria-pressed="(activeCategory === 'all').toString()"
                            @click="setCategory('all')"
                        >
                            {{ __('pages.services.category_all') }}
                        </button>
                        @foreach ($groupedServices as $group)
                            <button
                                type="button"
                                class="ln-filter-pill"
                                :aria-pressed="(activeCategory === '{{ $group['category']->value }}').toString()"
                                @click="setCategory('{{ $group['category']->value }}')"
                            >
                                {{
                                    __(
                                        'site.categories.' . $group['category']->value,
                                    )
                                }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="ln-builder-layout">
                {{-- Left column: Categorized add-on cards --}}
                <div class="flex min-w-0 flex-col gap-8">
                    @foreach ($groupedServices as $group)
                        @php
                            $categoryKey = $group['category']->value;
                        @endphp
                        <div
                            class="flex flex-col gap-4"
                            id="category-{{ $categoryKey }}"
                            x-show="isGroupVisible('{{ $categoryKey }}')"
                        >
                            <h2 class="m-0 text-2xl font-semibold text-[#302923]">
                                {{
                                    __(
                                        'site.categories.' . $categoryKey,
                                    )
                                }}
                            </h2>

                            <div class="ln-grid-2">
                                @foreach ($group['services'] as $service)
                                    @php
                                        $cityLabel =
                                            $service->city_scope === 'all'
                                                ? __('pages.services.city_scope_all')
                                                : __('pages.services.city_scope_only', [
                                                    'city' => __('nav.cities_list.' . $service->city_scope),
                                                ]);
                                        $serviceDesc = $service->getTranslation('description', $currentLocale);
                                        $serviceNote = $service->getTranslation('note', $currentLocale);
                                    @endphp
                                    <article
                                        class="card ln-card ln-addon-card"
                                        x-show="isCardVisible('{{ $categoryKey }}', '{{ $service->city_scope }}')"
                                        :class="{ 'ln-addon-card--selected': isSelected('{{ $service->slug }}') }"
                                    >
                                        <div
                                            class="flex flex-wrap items-center justify-between gap-2"
                                        >
                                            <span
                                                class="ln-badge ln-badge--neutral"
                                                >{{ $cityLabel }}</span
                                            >
                                            @if ($service->price_is_from)
                                                <span class="ln-badge">{{
                                                    __(
                                                        'pages.services.on_quote_badge',
                                                    )
                                                }}</span>
                                            @endif
                                        </div>

                                        <div
                                            class="flex flex-wrap items-baseline justify-between gap-3"
                                        >
                                            <h3
                                                class="m-0 min-w-0 flex-1 text-lg font-semibold text-[#302923]"
                                            >
                                                {{
                                                    $service->getTranslation(
                                                        'title',
                                                        $currentLocale,
                                                    )
                                                }}
                                            </h3>
                                            <p class="m-0 shrink-0 text-xl font-bold text-[#984830]">
                                                <x-site.price
                                                    :amount="$service->price_eur"
                                                    :is-from="$service->price_is_from"
                                                    :unit="$service->price_unit"
                                                />
                                            </p>
                                        </div>

                                        @if (is_string($serviceDesc) && $serviceDesc !== '')
                                            <p class="m-0 flex-1 text-sm leading-relaxed text-[#302923]">
                                                {{ $serviceDesc }}
                                            </p>
                                        @endif

                                        @if (is_string($serviceNote) && $serviceNote !== '')
                                            <p class="m-0 text-xs leading-relaxed text-[#554E48]">
                                                {{ $serviceNote }}
                                            </p>
                                        @endif

                                        <div class="mt-auto pt-2">
                                            <button
                                                type="button"
                                                class="ln-addon-toggle"
                                                :aria-pressed="isSelected('{{ $service->slug }}').toString()"
                                                @click="toggle('{{ $service->slug }}')"
                                                data-addon-slug="{{ $service->slug }}"
                                            >
                                                <span x-show="!isSelected('{{ $service->slug }}')">
                                                    + {{ __('pages.services.select_add') }}
                                                </span>
                                                <span
                                                    x-show="isSelected('{{ $service->slug }}')"
                                                    x-cloak
                                                >
                                                    ✓ {{ __('pages.services.select_added') }}
                                                </span>
                                            </button>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Right column: Live sticky Add-On Builder Summary --}}
                <aside class="ln-builder-aside" aria-labelledby="builder-summary-h">
                    <div class="card ln-card m-nolift ln-builder-summary">
                        <div>
                            <h2
                                id="builder-summary-h"
                                class="m-0 text-xl font-semibold text-[#302923]"
                            >
                                {{ __('pages.services.builder_title') }}
                            </h2>
                            <p class="mt-1.5 mb-0 text-sm leading-relaxed text-[#554E48]">
                                {{
                                    __(
                                        'pages.services.builder_subtitle',
                                    )
                                }}
                            </p>
                        </div>

                        <div
                            class="rounded border border-[#EEE6D8] bg-[#FAF5EF] p-3.5 text-sm text-[#554E48]"
                            x-show="selectedItems.length === 0"
                        >
                            {{ __('pages.services.builder_empty') }}
                        </div>

                        <div class="flex flex-col gap-3" x-show="selectedItems.length > 0" x-cloak>
                            <div
                                class="flex items-center justify-between gap-2 text-sm text-[#554E48]"
                            >
                                <span>
                                    {{
                                        __(
                                            'pages.services.builder_selected_count',
                                        )
                                    }}
                                    <strong
                                        class="text-[#302923]"
                                        x-text="selectedItems.length"
                                    ></strong>
                                </span>
                                <button
                                    type="button"
                                    class="link min-h-[44px] cursor-pointer border-0 bg-transparent p-0 text-xs"
                                    @click="reset()"
                                >
                                    {{ __('pages.services.builder_reset') }}
                                </button>
                            </div>

                            <ul class="ln-builder-selected-list">
                                <template x-for="item in selectedItems" :key="item.slug">
                                    <li>
                                        <div class="min-w-0 flex-1">
                                            <p
                                                class="m-0 text-sm font-medium text-[#302923]"
                                                x-text="item.title"
                                            ></p>
                                            <p class="m-0 text-xs text-[#554E48]">
                                                <template x-if="item.price_is_from">
                                                    <span>
                                                        {{ __('site.pricing.from') }}
                                                        <span
                                                            class="ln-ltr"
                                                            dir="ltr"
                                                            x-text="
                                                                Math.round(item.price_eur) + ' €'
                                                            "
                                                        ></span>
                                                        · {{ __('pages.services.on_quote_badge') }}
                                                    </span>
                                                </template>
                                                <template x-if="!item.price_is_from">
                                                    <span
                                                        class="ln-ltr"
                                                        dir="ltr"
                                                        x-text="Math.round(item.price_eur) + ' €'"
                                                    ></span>
                                                </template>
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            class="ln-icon-btn !h-9 !w-9 shrink-0"
                                            @click="remove(item.slug)"
                                            :aria-label="'{{ __('pages.services.remove_item') }}: ' + item.title"
                                        >
                                            <svg width="14" height="14" viewBox="0 0 14 14" aria-hidden="true">
                                                <path d="M3 3l8 8M11 3l-8 8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                                            </svg>
                                        </button>
                                    </li>
                                </template>
                            </ul>

                            <div class="rounded border border-[#EEE6D8] bg-[#FAF5EF] p-4">
                                <p class="m-0 text-xs font-medium tracking-wide text-[#554E48] uppercase">
                                    {{
                                        __(
                                            'pages.services.builder_fixed_total',
                                        )
                                    }}
                                </p>
                                <p
                                    class="mt-1 mb-0 text-2xl font-bold text-[#984830]"
                                    x-show="hasFixedItems"
                                >
                                    <span
                                        class="ln-ltr"
                                        dir="ltr"
                                        x-text="'+ ' + formattedFixedTotal"
                                    ></span>
                                </p>
                                <p
                                    class="mt-1 mb-0 text-base font-semibold text-[#302923]"
                                    x-show="!hasFixedItems && hasVariableItems"
                                >
                                    {{
                                        __(
                                            'pages.services.builder_variable_only',
                                        )
                                    }}
                                </p>
                                <p
                                    class="mt-2 mb-0 text-xs font-medium text-[#984830]"
                                    x-show="hasVariableItems"
                                >
                                    {{
                                        __(
                                            'pages.services.builder_variable_note',
                                        )
                                    }}
                                </p>
                            </div>
                        </div>

                        <a
                            class="btn btn--primary w-full justify-center"
                            :href="estimateUrl"
                            href="{{ $documentsUrl }}?mode=estimate#estimate-form"
                            data-cta-id="services-builder-to-f03"
                        >
                            <span x-show="selectedItems.length > 0" x-cloak>
                                {{ __('pages.services.builder_cta') }}
                            </span>
                            <span x-show="selectedItems.length === 0">
                                {{
                                    __(
                                        'pages.services.builder_cta_empty',
                                    )
                                }}
                            </span>
                        </a>

                        <p class="m-0 text-xs leading-relaxed text-[#554E48]">
                            {{
                                __(
                                    'pages.services.builder_disclaimer',
                                )
                            }}
                        </p>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- 3. HOW ADD-ONS WORK --}}
    <section class="ln-page-section" aria-labelledby="services-how-h">
        <div class="wrap">
            <div class="ln-section-head">
                <h2 id="services-how-h">{{ __('pages.services.how_title') }}</h2>
            </div>
            <div class="ln-grid-3">
                @foreach (__('pages.services.how_steps') as $stepIndex => $stepText)
                    <article class="card ln-card m-nolift">
                        <span class="ln-step-num w-fit" dir="ltr">
                            {{
                                str_pad(
                                    (string) ($stepIndex + 1),
                                    2,
                                    '0',
                                    STR_PAD_LEFT,
                                )
                            }}
                        </span>
                        <p class="m-0 text-base leading-relaxed text-[#302923]">{{ $stepText }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endsection

@props ([
    'package',
    'showCityBadge' => true,
    'showCityLink' => false,
    'ctaPrefix' => 'packages',
])

@php
    $localeCode = $currentLocale->value;
    $city = $package->city;
    $citySlug = $city?->slug ?? '';
    $cityName = $city?->getTranslation('name', $currentLocale);
    $includes = $package->getTranslationList('includes', $currentLocale);
    $note = $package->getTranslation('note', $currentLocale);
    $pitch = $package->getTranslation('pitch', $currentLocale);
    $estimateParams = array_filter([
        'mode' => 'estimate',
        'city' => $citySlug !== '' ? $citySlug : null,
        'package' => $package->slug,
    ]);
    $estimateUrl =
        route('localized.documents', ['locale' => $localeCode]) .
        '?' .
        http_build_query($estimateParams) .
        '#estimate-form';
@endphp

<article
    id="{{ $package->slug }}"
    {{
        $attributes->merge([
            'class' => 'card ln-card ln-pkg-detail-card',
        ])
    }}
>
    <div class="flex flex-wrap items-center gap-2">
        <span class="ln-badge">{{
            __(
                'site.formats.' . $package->format->value,
            )
        }}</span>
        @if ($showCityBadge && is_string($cityName) && $cityName !== '')
            <span class="ln-badge ln-badge--neutral">{{ $cityName }}</span>
        @endif
        @if ($package->is_featured)
            <span class="ln-badge ln-badge--sage">{{ __('pages.packages.popular_badge') }}</span>
        @endif
    </div>

    <div class="ln-pkg-detail-card__head">
        <h3 class="m-0 text-xl font-semibold text-[#302923]">
            {{
                $package->getTranslation(
                    'title',
                    $currentLocale,
                )
            }}
        </h3>
        @if (is_string($pitch) && $pitch !== '')
            <p class="mt-1.5 mb-0 text-sm leading-relaxed text-[#554E48]">{{ $pitch }}</p>
        @endif
    </div>

    <div class="ln-pkg-detail-card__pricing">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <span class="text-xs font-medium tracking-wide text-[#554E48] uppercase">
                {{ __('pages.packages.weekday_price') }}
            </span>
            <p class="m-0 text-2xl font-bold text-[#984830]">
                <x-site.price :amount="$package->price_eur" :is-from="$package->price_is_from" />
            </p>
        </div>

        @if ($package->weekend_price_eur !== null)
            <div
                class="flex flex-wrap items-baseline justify-between gap-2 border-t border-[#EEE6D8] pt-2"
            >
                <span class="text-xs font-medium tracking-wide text-[#554E48] uppercase">
                    {{ __('pages.packages.weekend_price') }}
                </span>
                <p class="m-0 text-base font-semibold text-[#302923]">
                    <x-site.price
                        :amount="$package->weekend_price_eur"
                        :is-from="$package->price_is_from"
                    />
                </p>
            </div>
        @endif

        @if (is_string($package->processing_days) && trim($package->processing_days) !== '')
            <div
                class="flex flex-wrap items-baseline justify-between gap-2 border-t border-[#EEE6D8] pt-2 text-sm"
            >
                <span class="text-[#554E48]">{{
                    __(
                        'pages.packages.processing_days',
                    )
                }}</span>
                <span class="font-medium text-[#302923]">{{ $package->processing_days }}</span>
            </div>
        @endif
    </div>

    @if ($includes !== [])
        <div class="flex-1">
            <p class="mb-2 text-xs font-semibold tracking-wide text-[#554E48] uppercase">
                {{
                    __(
                        'pages.packages.includes_heading',
                    )
                }}
            </p>
            <ul class="ln-checklist">
                @foreach ($includes as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (is_string($note) && $note !== '')
        <p class="m-0 rounded border border-[#EEE6D8] bg-[#FAF5EF] px-3 py-2.5 text-xs leading-relaxed text-[#554E48]">
            {{ $note }}
        </p>
    @endif

    <div class="mt-auto flex flex-col gap-2.5 pt-2">
        <a
            class="btn btn--primary w-full justify-center"
            href="{{ $estimateUrl }}"
            data-cta-id="{{ $ctaPrefix }}-f03-{{ $package->slug }}"
        >
            {{
                __(
                    'pages.packages.cta_calculate_package',
                )
            }}
        </a>

        @if ($showCityLink && $citySlug !== '' && is_string($cityName) && $cityName !== '')
            <a
                class="link self-start text-sm"
                href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => $citySlug]) }}"
                data-cta-id="{{ $ctaPrefix }}-city-{{ $citySlug }}"
            >
                {{ __('pages.packages.cta_city_page') }}: {{ $cityName }}
            </a>
        @endif
    </div>
</article>

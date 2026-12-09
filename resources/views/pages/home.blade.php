@extends ('layouts.app', ['enableMoments' => true])

@section ('title', __('home.meta.title'))
@section ('description', __('home.meta.description'))

@push ('head')
    <link
        rel="preload"
        as="image"
        type="image/webp"
        media="(max-width: 639px)"
        href="/images/content/b13-wedding-ceremony-mobile.webp"
        fetchpriority="high"
    />
    <link
        rel="preload"
        as="image"
        type="image/webp"
        media="(min-width: 640px)"
        href="/images/content/b13-wedding-ceremony.webp"
        fetchpriority="high"
    />
@endpush

@php
    $faqSchema = $structuredData->faqPage($faqs);
@endphp

@if ($faqSchema !== null)
    @push ('json_ld')
        <script type="application/ld+json">
            {!! $structuredData->encode($faqSchema) !!}
        </script>
    @endpush
@endif

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $documentsUrl = route('localized.documents', ['locale' => $localeCode]);
        $guideUrl = route('localized.guide', ['locale' => $localeCode]);
        $packagesUrl = route('localized.packages', ['locale' => $localeCode]);
        $servicesUrl = route('localized.services', ['locale' => $localeCode]);
        $aboutUrl = route('localized.about', ['locale' => $localeCode]);
        $blogUrl = route('localized.blog.index', ['locale' => $localeCode]);
        $leadsUrl = route('localized.leads.store', ['locale' => $localeCode]);

        $cityMediaMap = [
            'tbilisi' => [
                'src' => '/assets/img/photo-f99415291-500.webp',
                'srcset' =>
                    '/assets/img/photo-f99415291-500.webp 500w, /assets/img/photo-f99415291-960.webp 960w',
                'sizes' => '(max-width: 639px) 342px, (max-width: 1023px) 672px, 410px',
                'width' => 500,
                'height' => 502,
                'source' => 'stand-in',
            ],
            'batumi' => [
                'src' => '/assets/img/photo-f45854879-500.webp',
                'srcset' =>
                    '/assets/img/photo-f45854879-500.webp 500w, /assets/img/photo-f45854879-960.webp 960w',
                'sizes' => '(max-width: 639px) 342px, (max-width: 1023px) 672px, 410px',
                'width' => 500,
                'height' => 320,
                'source' => 'stand-in',
            ],
            'kutaisi' => [
                'src' => '/images/content/catalog-kutaisi-480w.webp',
                'srcset' =>
                    '/images/content/catalog-kutaisi-480w.webp 480w, /images/content/catalog-kutaisi-800w.webp 800w',
                'sizes' => '(max-width: 639px) 342px, (max-width: 1023px) 672px, 410px',
                'width' => 480,
                'height' => 320,
                'source' => 'client',
            ],
        ];

        $defaultCityPrices = [
            'tbilisi' => 800,
            'batumi' => 900,
            'kutaisi' => 850,
        ];

        $blogMedia = [
            [
                'src' => '/assets/img/photo-f64310184-500.webp',
                'srcset' =>
                    '/assets/img/photo-f64310184-500.webp 500w, /assets/img/photo-f64310184-960.webp 960w',
                'width' => 500,
                'height' => 256,
                'subject' => 'gergeti-trinity-kazbek',
            ],
            [
                'src' => '/assets/img/photo-f49193969-500.webp',
                'srcset' =>
                    '/assets/img/photo-f49193969-500.webp 500w, /assets/img/photo-f49193969-960.webp 960w',
                'width' => 500,
                'height' => 333,
                'subject' => 'old-tbilisi-balconies',
            ],
            [
                'src' => '/assets/img/photo-f133480551-500.webp',
                'srcset' =>
                    '/assets/img/photo-f133480551-500.webp 500w, /assets/img/photo-f133480551-960.webp 960w',
                'width' => 500,
                'height' => 333,
                'subject' => 'kakheti-alazani-vineyards',
            ],
        ];

        $topicsMap = [];
        foreach ($topicPosts as $topicPost) {
            $topicsMap[$topicPost->code] =
                $topicPost->getTranslation('title', $currentLocale) ?? $topicPost->code;
        }
    @endphp

    {{-- 1. HERO (dealt: hero--photo, data-enter, Brandbook v2.0 format switcher) --}}
    <section class="hero hero--photo ln-hero" data-enter data-calm="left" aria-labelledby="hero-h">
        <picture class="hero__bg">
            <source
                media="(max-width: 639px)"
                srcset="/images/content/b13-wedding-ceremony-mobile.webp"
                type="image/webp"
            />
            <source srcset="/images/content/b13-wedding-ceremony.webp" type="image/webp" />
            <img
                src="/images/content/b13-wedding-ceremony.jpg"
                alt="{{ __('home.hero.photo_alt') }}"
                width="1536"
                height="1024"
                style="--ly-pos: 75% 26%; --ly-pos-phone: 56% 22%"
                fetchpriority="high"
                decoding="async"
                data-source="client"
                data-subject="georgia-wedding-ceremony"
            />
        </picture>

        <div class="wrap">
            <div class="hero-text">
                <div class="hero__text" x-data="heroFormatSwitcher('couple')">
                    <h1 id="hero-h">{{ __('home.hero.title') }}</h1>
                    <p class="hero__lead">{{ __('home.hero.subtitle') }}</p>

                    <div
                        class="ln-format-switch"
                        role="group"
                        aria-label="{{ __('home.hero.format_label') }}"
                    >
                        <button
                            type="button"
                            class="ln-format-switch__opt"
                            :aria-pressed="(format === 'couple').toString()"
                            @click="select('couple')"
                        >
                            {{ __('site.hero.format_couple') }}
                        </button>
                        <button
                            type="button"
                            class="ln-format-switch__opt"
                            :aria-pressed="(format === 'guests').toString()"
                            @click="select('guests')"
                        >
                            {{ __('site.hero.format_guests') }}
                        </button>
                    </div>

                    <p class="ln-hero-fact" x-show="format === 'couple'">
                        {{ __('home.hero.fact_couple') }}
                    </p>
                    <p class="ln-hero-fact" x-show="format === 'guests'" x-cloak>
                        {{ __('home.hero.fact_guests') }}
                    </p>

                    <div class="btn-row">
                        <a
                            class="btn btn--primary"
                            :href="'{{ $documentsUrl }}?mode=plan&format=' + format + '#plan-form'"
                            href="{{ $documentsUrl }}?mode=plan&format=couple#plan-form"
                            data-cta-id="hero-cta-f01"
                        >
                            {{ __('home.hero.cta_primary') }}
                        </a>
                        <a
                            class="btn btn--secondary"
                            href="{{ $guideUrl }}"
                            data-cta-id="hero-cta-guide"
                        >
                            {{ __('home.hero.cta_secondary') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. DOCUMENTS + dealt moment picture-develops (film look) --}}
    <section class="section" id="documents" aria-labelledby="documents-h">
        <div class="wrap grid--top grid">
            <div class="span-6 flex flex-col gap-5">
                <div class="section-head !mb-0">
                    <h2 id="documents-h">{{ __('home.documents.title') }}</h2>
                    <p>{{ __('home.documents.lead') }}</p>
                </div>
                <p class="t-body measure text-[#302923]">{{ __('home.documents.body') }}</p>
                <div class="btn-row pt-2">
                    <a
                        class="btn btn--primary"
                        href="{{ $documentsUrl }}?mode=plan#plan-form"
                        data-cta-id="documents-f01"
                    >
                        {{ __('home.hero.cta_primary') }}
                    </a>
                    <a
                        class="btn btn--secondary"
                        href="{{ $guideUrl }}"
                        data-cta-id="documents-guide"
                    >
                        {{ __('home.documents.cta_guide') }}
                    </a>
                </div>
                <div>
                    <button
                        type="button"
                        class="link min-h-[44px] cursor-pointer border-0 bg-transparent p-0 text-base"
                        x-data
                        @click="
                            $dispatch('ln:open-f04', {
                                topic: 'documents',
                                ctaId: 'documents-ask-f04',
                            })
                        "
                    >
                        {{ __('home.documents.cta_ask') }}
                    </button>
                </div>
            </div>

            <figure class="ln-develop span-6 start-7" data-moment="picture-develops">
                <img
                    src="/images/content/b13-civil-registration-1080w.webp"
                    srcset="
                        /images/content/b13-civil-registration-480w.webp   480w,
                        /images/content/b13-civil-registration-1080w.webp 1080w
                    "
                    sizes="(max-width: 639px) 342px, (max-width: 1023px) 672px, 980px"
                    alt="{{ __('home.documents.photo_alt') }}"
                    width="1080"
                    height="720"
                    loading="lazy"
                    decoding="async"
                    data-source="client"
                    data-subject="document-consultation"
                />
            </figure>
        </div>
    </section>

    {{-- 3. FORMATS + dealt moment pinned-chapters (2 screens live) --}}
    <section
        class="section ground-surface"
        id="formats"
        style="--h: 2"
        data-moment="pinned-chapters"
        aria-labelledby="formats-h"
    >
        <div class="wrap mo-pc__grid">
            <div class="mo-pc__text">
                <h2 id="formats-h">{{ __('home.formats.title') }}</h2>
                <ol class="mo-pc__steps">
                    <li class="mo-pc__step">
                        <h3>
                            {{
                                __(
                                    'home.formats.chapters.registration.title',
                                )
                            }}
                        </h3>
                        <p>{{
                            __(
                                'home.formats.chapters.registration.body',
                            )
                        }}</p>
                        <figure class="mo-pc__visual">
                            <img
                                src="/images/content/catalog-tbilisi-720w.webp"
                                srcset="
                                    /images/content/catalog-tbilisi-480w.webp   480w,
                                    /images/content/catalog-tbilisi-720w.webp   720w,
                                    /images/content/catalog-tbilisi-1080w.webp 1080w
                                "
                                sizes="(max-width: 639px) 342px, (max-width: 1023px) 672px, 628px"
                                alt="{{ __('home.formats.chapters.registration.alt') }}"
                                width="720"
                                height="480"
                                loading="lazy"
                                decoding="async"
                                data-source="client"
                                data-subject="tbilisi-public-service-hall"
                            />
                        </figure>
                    </li>
                    <li class="mo-pc__step">
                        <h3>
                            {{
                                __(
                                    'home.formats.chapters.ceremony.title',
                                )
                            }}
                        </h3>
                        <p>{{
                            __(
                                'home.formats.chapters.ceremony.body',
                            )
                        }}</p>
                        <figure class="mo-pc__visual">
                            <img
                                src="/assets/img/photo-f61711770-960.webp"
                                srcset="
                                    /assets/img/photo-f61711770-500.webp 500w,
                                    /assets/img/photo-f61711770-960.webp 960w
                                "
                                sizes="(max-width: 639px) 342px, (max-width: 1023px) 672px, 628px"
                                alt="{{ __('home.formats.chapters.ceremony.alt') }}"
                                width="960"
                                height="640"
                                loading="lazy"
                                decoding="async"
                                data-source="stand-in"
                                data-subject="bridal-bouquet"
                            />
                        </figure>
                    </li>
                    <li class="mo-pc__step">
                        <h3>
                            {{
                                __(
                                    'home.formats.chapters.wedding.title',
                                )
                            }}
                        </h3>
                        <p>{{
                            __(
                                'home.formats.chapters.wedding.body',
                            )
                        }}</p>
                        <figure class="mo-pc__visual">
                            <img
                                src="/assets/img/photo-f123093486-960.webp"
                                srcset="
                                    /assets/img/photo-f123093486-500.webp 500w,
                                    /assets/img/photo-f123093486-960.webp 960w
                                "
                                sizes="(max-width: 639px) 342px, (max-width: 1023px) 672px, 628px"
                                alt="{{ __('home.formats.chapters.wedding.alt') }}"
                                width="960"
                                height="540"
                                loading="lazy"
                                decoding="async"
                                data-source="stand-in"
                                data-subject="sighnaghi-kakheti"
                            />
                        </figure>
                    </li>
                </ol>
            </div>
            <div class="mo-pc__visuals frame"></div>
        </div>
    </section>

    {{-- 4. 7 PREPARATION STEPS + SHORT FORM F05 --}}
    <section class="section" id="steps-request" aria-labelledby="steps-h">
        <div class="wrap grid--top grid">
            <div class="span-6">
                <div class="section-head !mb-4">
                    <h2 id="steps-h">{{ __('home.steps.title') }}</h2>
                    <p>{{ __('home.steps.lead') }}</p>
                </div>

                <ol class="ln-steps-list">
                    @foreach (['01', '02', '03', '04', '05', '06', '07'] as $stepKey)
                        <li class="ln-step-row">
                            <h3 class="m-0 text-base font-semibold text-[#302923]">
                                <span class="ln-step-num" dir="ltr">{{ $stepKey }}</span>{{
                                    __(
                                        'home.steps.items.' . $stepKey . '.title',
                                    )
                                }}
                            </h3>
                            <p class="mt-0.5 mb-0 text-sm leading-snug text-[#302923]">
                                {{
                                    __(
                                        'home.steps.items.' . $stepKey . '.body',
                                    )
                                }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="span-6 start-7" id="home-request" x-data="inlineLeadForm">
                <div class="card ln-city-card m-nolift">
                    <div class="ln-split-media ln-split-media--steps">
                        <img
                            src="/assets/img/photo-f35236470-960.webp"
                            srcset="
                                /assets/img/photo-f35236470-500.webp 500w,
                                /assets/img/photo-f35236470-960.webp 960w
                            "
                            sizes="(max-width: 639px) 342px, (max-width: 1023px) 672px, 628px"
                            alt="{{ __('home.photos.steps') }}"
                            width="960"
                            height="808"
                            loading="lazy"
                            decoding="async"
                            data-source="stand-in"
                            data-subject="wedding-ring-exchange"
                        />
                    </div>

                    <div class="ln-city-card__body !gap-2.5 !py-4">
                        <h3 class="m-0 text-lg font-semibold text-[#302923]">
                            {{ __('forms.f05.title') }}
                        </h3>

                        <template x-if="submitted">
                            <div class="ln-form-status" role="status" aria-live="polite">
                                <p class="mb-1 font-semibold">{{ __('forms.f05.done_title') }}</p>
                                <p class="m-0">{{ __('forms.f05.done_body') }}</p>
                                <p class="mt-2 mb-0 text-sm font-medium" x-show="leadRef">
                                    <span>{{ __('forms.common.reference_number') }}:</span>
                                    <span class="ln-ltr font-mono" x-text="leadRef"></span>
                                </p>
                            </div>
                        </template>

                        <form
                            x-show="!submitted"
                            method="POST"
                            action="{{ $leadsUrl }}"
                            data-form-id="F05"
                            data-error-generic="{{ __('forms.common.error_generic') }}"
                            @submit.prevent="submit($event)"
                            novalidate
                            class="ln-form-stack"
                        >
                            <x-site.lead-guard id-prefix="home-f05" />
                            <input type="hidden" name="form_id" value="F05" />

                            <div class="ln-form-row-2">
                                <div class="ln-field">
                                    <label for="f05-name">
                                        {{ __('forms.common.name_label') }}
                                        <span class="font-normal text-[#554E48]"
                                            >({{ __('forms.common.optional') }})</span
                                        >
                                    </label>
                                    <input
                                        id="f05-name"
                                        name="name"
                                        type="text"
                                        autocomplete="name"
                                        class="ln-input"
                                        placeholder="{{ __('forms.common.name_placeholder') }}"
                                    />
                                </div>

                                <div class="ln-field">
                                    <label for="f05-channel">
                                        {{ __('forms.common.channel_label') }}
                                        <span aria-hidden="true">*</span>
                                    </label>
                                    <select
                                        id="f05-channel"
                                        name="contact_channel"
                                        x-model="channel"
                                        class="ln-select"
                                        required
                                    >
                                        <option value="">
                                            {{ __('forms.channels.placeholder') }}
                                        </option>
                                        <option value="WhatsApp">
                                            {{ __('forms.channels.whatsapp') }}
                                        </option>
                                        <option value="Telegram">
                                            {{ __('forms.channels.telegram') }}
                                        </option>
                                        <option value="Viber">
                                            {{ __('forms.channels.viber') }}
                                        </option>
                                        <option value="Phone">
                                            {{ __('forms.channels.phone') }}
                                        </option>
                                        <option value="Email">
                                            {{ __('forms.channels.email') }}
                                        </option>
                                    </select>
                                    <p
                                        class="ln-field-error"
                                        x-show="fieldErrors.contact_channel"
                                        x-text="fieldErrors.contact_channel?.[0]"
                                    ></p>
                                </div>
                            </div>

                            <div class="ln-form-row-2">
                                <div class="ln-field">
                                    <label for="f05-contact">
                                        {{ __('forms.common.contact_label') }}
                                        <span aria-hidden="true">*</span>
                                    </label>
                                    <input
                                        id="f05-contact"
                                        name="contact_value"
                                        type="text"
                                        dir="ltr"
                                        class="ln-input"
                                        placeholder="{{ __('forms.common.contact_placeholder') }}"
                                        required
                                    />
                                    <p
                                        class="ln-field-error"
                                        x-show="fieldErrors.contact_value"
                                        x-text="fieldErrors.contact_value?.[0]"
                                    ></p>
                                </div>

                                <div class="ln-field">
                                    <label for="f05-message">
                                        {{ __('forms.common.comment_label') }}
                                        <span class="font-normal text-[#554E48]"
                                            >({{ __('forms.common.optional') }})</span
                                        >
                                    </label>
                                    <input
                                        id="f05-message"
                                        name="message"
                                        type="text"
                                        class="ln-input"
                                        placeholder="{{ __('forms.common.comment_placeholder') }}"
                                    />
                                </div>
                            </div>

                            <p
                                class="ln-form-status ln-form-status--error"
                                role="alert"
                                x-show="errorMessage"
                                x-text="errorMessage"
                            ></p>

                            <button
                                type="submit"
                                class="btn btn--primary w-full justify-center"
                                :disabled="submitting"
                                data-cta-id="home-f05-submit"
                            >
                                <span x-show="!submitting">{{ __('forms.f05.submit') }}</span>
                                <span
                                    x-show="submitting"
                                    x-cloak
                                    >{{ __('forms.common.submitting') }}</span
                                >
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. ADDITIONAL SERVICES SHOWCASE (cached AddonService catalog) --}}
    <section class="section ground-surface" id="addons" aria-labelledby="addons-h">
        <div class="wrap">
            <div class="section-head--split mb-6">
                <div>
                    <h2 id="addons-h">{{ __('home.addons.title') }}</h2>
                    <p class="t-lead">{{ __('home.addons.lead') }}</p>
                </div>
                <a class="link" href="{{ $servicesUrl }}" data-cta-id="addons-view-all">
                    {{ __('home.addons.cta') }}
                </a>
            </div>

            <div class="grid--top grid">
                <ul class="ln-addon-rows span-6">
                    @foreach ($addonServices->take(8) as $service)
                        <li>
                            <div>
                                <p class="m-0 text-xs font-medium text-[#554E48]">
                                    {{
                                        __(
                                            'site.categories.' . $service->category->value,
                                        )
                                    }}
                                </p>
                                <p class="m-0 text-base font-medium text-[#302923]">
                                    {{
                                        $service->getTranslation(
                                            'title',
                                            $currentLocale,
                                        )
                                    }}
                                </p>
                            </div>
                            <x-site.price
                                class="shrink-0 text-base font-semibold text-[#984830]"
                                :amount="$service->price_eur"
                                :is-from="$service->price_is_from"
                                :unit="$service->price_unit"
                            />
                        </li>
                    @endforeach
                </ul>

                <div class="span-6 start-7">
                    <div class="ln-split-media ln-split-media--addons">
                        <img
                            src="/assets/img/photo-f191539837-960.webp"
                            srcset="
                                /assets/img/photo-f191539837-500.webp 500w,
                                /assets/img/photo-f191539837-960.webp 960w
                            "
                            sizes="(max-width: 639px) 342px, (max-width: 1023px) 672px, 628px"
                            alt="{{ __('home.photos.addons') }}"
                            width="960"
                            height="720"
                            loading="lazy"
                            decoding="async"
                            data-source="stand-in"
                            data-subject="kakheti-winery-qvevri"
                        />
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 6. CITIES (Tbilisi from 800 €, Batumi from 900 €, Kutaisi from 850 €) --}}
    <section class="section" id="cities" aria-labelledby="cities-h">
        <div class="wrap">
            <div class="section-head--split mb-8">
                <div>
                    <h2 id="cities-h">{{ __('home.cities_packages.title') }}</h2>
                    <p class="t-lead">{{ __('home.cities_packages.lead') }}</p>
                </div>
                <button
                    type="button"
                    class="link min-h-[44px] cursor-pointer border-0 bg-transparent p-0 text-base"
                    x-data
                    @click="
                        $dispatch('ln:open-f04', {
                            topic: 'city-package-choice',
                            ctaId: 'cities-help-f04',
                        })
                    "
                >
                    {{
                        __(
                            'home.cities_packages.cta_choose',
                        )
                    }}
                </button>
            </div>

            <div class="grid">
                @foreach ($cities as $city)
                    @php
                        $citySlug = $city->slug;
                        $cityPrice = $cityMinPrices[$citySlug] ?? ($defaultCityPrices[$citySlug] ?? 800);
                        $media = $cityMediaMap[$citySlug] ?? $cityMediaMap['kutaisi'];
                        $cityUrl = route('localized.city.show', ['locale' => $localeCode, 'slug' => $citySlug]);
                    @endphp
                    <article class="card ln-city-card span-4">
                        <a
                            class="ln-city-card__media m-zoom"
                            href="{{ $cityUrl }}"
                            tabindex="-1"
                            aria-hidden="true"
                        >
                            <img
                                class="frame__img"
                                src="{{ $media['src'] }}"
                                @if ($media['srcset'] !== '')
                                    srcset="{{ $media['srcset'] }}"
                                    sizes="{{ $media['sizes'] }}"
                                @endif
                                alt="{{ __('home.cities_packages.city_alts.' . $citySlug) }}"
                                width="{{ $media['width'] }}"
                                height="{{ $media['height'] }}"
                                loading="lazy"
                                decoding="async"
                                data-source="{{ $media['source'] }}"
                                data-subject="city-{{ $citySlug }}"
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
                            @php
                                $cityIntro = (string) ($city->getTranslation('intro', $currentLocale) ?? '');
                                $citySummary = preg_split('/(?<=[.!?])\s+/u', trim($cityIntro), 2)[0] ?? $cityIntro;
                            @endphp
                            <p class="m-0 flex-1 text-sm text-[#302923]">{{ $citySummary }}</p>
                            <a
                                class="link mt-2 text-sm"
                                href="{{ $cityUrl }}"
                                data-cta-id="city-card-{{ $citySlug }}"
                            >
                                {{
                                    __(
                                        'home.cities_packages.cta_city',
                                    )
                                }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 7. FOUR PACKAGES OVERVIEW (split: package comparison rows + 2x2 Georgia locations mosaic) --}}
    <section class="section ground-surface" id="packages" aria-labelledby="packages-h">
        <div class="wrap">
            <div class="section-head--split mb-6">
                <div>
                    <h2 id="packages-h">
                        {{
                            __(
                                'home.cities_packages.packages_heading',
                            )
                        }}
                    </h2>
                    <p class="t-lead">{{ __('home.cities_packages.lead') }}</p>
                </div>
                <a class="link" href="{{ $packagesUrl }}" data-cta-id="packages-compare-all">
                    {{
                        __(
                            'home.cities_packages.cta_all_packages',
                        )
                    }}
                </a>
            </div>

            <div class="grid--top grid">
                <ol class="ln-package-rows span-6">
                    @foreach ($featuredPackages->values() as $package)
                        @php
                            $packageUrl = $packagesUrl . '#' . $package->slug;
                        @endphp
                        <li class="ln-package-row">
                            <div class="flex min-w-0 flex-col gap-1">
                                <span class="ln-badge w-fit">{{
                                    __(
                                        'site.formats.' . $package->format->value,
                                    )
                                }}</span>
                                <h3 class="m-0 text-lg font-semibold text-[#302923]">
                                    <a
                                        class="inline-flex items-center text-inherit no-underline hover:text-[#984830] max-md:min-h-[44px]"
                                        href="{{ $packageUrl }}"
                                        data-cta-id="package-{{ $package->slug }}"
                                    >
                                        {{
                                            $package->getTranslation(
                                                'title',
                                                $currentLocale,
                                            )
                                        }}
                                    </a>
                                </h3>
                                <p class="m-0 text-sm leading-snug text-[#302923]">
                                    {{
                                        $package->getTranslation(
                                            'pitch',
                                            $currentLocale,
                                        )
                                    }}
                                </p>
                            </div>
                            <div class="ln-package-row__meta">
                                <p class="m-0 text-xl font-bold text-[#984830]">
                                    <x-site.price
                                        :amount="$package->price_eur"
                                        :is-from="$package->price_is_from"
                                    />
                                </p>
                                <a
                                    class="link text-sm"
                                    href="{{ $packageUrl }}"
                                    data-cta-id="package-link-{{ $package->slug }}"
                                >
                                    {{
                                        __(
                                            'home.cities_packages.cta_city',
                                        )
                                    }}
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <div class="span-6 start-7">
                    <div class="ln-split-media ln-split-media--packages">
                        <img
                            src="/assets/img/photo-f203265649-960.webp"
                            srcset="
                                /assets/img/photo-f203265649-500.webp 500w,
                                /assets/img/photo-f203265649-960.webp 960w
                            "
                            sizes="(max-width: 639px) 342px, (max-width: 1023px) 672px, 628px"
                            alt="{{ __('home.photos.packages.0') }}"
                            width="960"
                            height="720"
                            loading="lazy"
                            decoding="async"
                            data-source="stand-in"
                            data-subject="kazbegi-morning"
                        />
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 8. TEAM & TRUST CONTOUR LADY NELI --}}
    <section class="section" id="team" aria-labelledby="team-h">
        <div class="wrap grid--top grid">
            <div class="span-6 flex flex-col gap-4">
                <div class="section-head !mb-0">
                    <h2 id="team-h">{{ __('home.team.title') }}</h2>
                    <p>{{ __('home.team.lead') }}</p>
                </div>

                <div class="ln-team-stack">
                    @foreach ($teamMembers as $member)
                        @php
                            $bioRaw = (string) ($member->getTranslation('bio', $currentLocale) ?? '');
                            $bioSummary = preg_split('/(?<=[.!?])\s+/u', trim($bioRaw), 2)[0] ?? $bioRaw;
                        @endphp
                        <article class="card ln-card m-nolift">
                            <span
                                @class (['ln-badge w-fit', 'ln-badge--sage' => !$member->is_founder])
                            >
                                {{
                                    $member->is_founder
                                        ? __('home.team.founder_badge')
                                        : __('home.team.local_badge')
                                }}
                            </span>
                            <div>
                                <h3 class="m-0 text-lg font-semibold text-[#302923]">
                                    {{
                                        $member->getTranslation(
                                            'name',
                                            $currentLocale,
                                        )
                                    }}
                                </h3>
                                <p class="mt-0.5 mb-0 text-sm font-medium text-[#554E48]">
                                    {{
                                        $member->getTranslation(
                                            'role',
                                            $currentLocale,
                                        )
                                    }}
                                </p>
                            </div>
                            <p class="m-0 text-sm leading-snug text-[#302923]">{{ $bioSummary }}</p>
                        </article>
                    @endforeach
                </div>
            </div>

            <div class="span-6 start-7">
                <div class="card ln-city-card m-nolift">
                    <div class="ln-split-media ln-split-media--team">
                        <img
                            src="/images/content/b14-tbilisi-wedding-couple.webp"
                            alt="{{ __('home.photos.team') }}"
                            width="544"
                            height="782"
                            loading="lazy"
                            decoding="async"
                            data-source="client"
                            data-subject="old-tbilisi-couple"
                        />
                    </div>
                    <div class="ln-city-card__body">
                        <p class="m-0 text-sm leading-relaxed text-[#302923]">
                            {{ __('home.team.trust_note') }}
                        </p>
                        @if ($siteSettings->legalAddress($currentLocale))
                            <p class="m-0 text-xs text-[#554E48]">
                                {{ $siteSettings->legalName() }} · {{ $siteSettings->legalAddress($currentLocale) }}
                            </p>
                        @endif
                        <div class="border-t border-[#EEE6D8] pt-2">
                            <a class="link text-sm" href="{{ $aboutUrl }}" data-cta-id="team-about">
                                {{ __('home.team.cta_about') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 9. FAQ ACCORDION (cached faqs for current locale) --}}
    <section
        class="section ground-surface"
        id="faq"
        aria-labelledby="faq-h"
        x-data="faqAccordion(0)"
    >
        <div class="wrap grid--top grid">
            <div class="span-6">
                <div class="section-head !mb-0">
                    <h2 id="faq-h">{{ __('home.faq.title') }}</h2>
                    <p>{{ __('home.faq.lead') }}</p>
                </div>
            </div>

            <div class="span-6 start-7">
                <div class="ln-faq-list">
                    @foreach ($faqs->take(6) as $index => $faq)
                        <div class="card ln-faq-item m-nolift">
                            <button
                                type="button"
                                class="ln-faq-trigger"
                                id="faq-btn-{{ $index }}"
                                aria-controls="faq-panel-{{ $index }}"
                                :aria-expanded="isOpen({{ $index }}).toString()"
                                @click="toggle({{ $index }})"
                            >
                                <span
                                    class="text-base font-semibold text-[#302923]"
                                    >{{ $faq->question }}</span
                                >
                                <svg
                                    width="16"
                                    height="16"
                                    viewBox="0 0 16 16"
                                    aria-hidden="true"
                                    class="shrink-0 transition-transform duration-150"
                                    :class="isOpen({{ $index }}) ? 'rotate-180' : ''"
                                >
                                    <path
                                        d="M4 6l4 4 4-4"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.6"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </button>
                            <div
                                id="faq-panel-{{ $index }}"
                                role="region"
                                aria-labelledby="faq-btn-{{ $index }}"
                                class="ln-faq-panel"
                                x-show="isOpen({{ $index }})"
                                @if ($index !== 0) x-cloak @endif
                            >
                                <p class="m-0">{{ $faq->answer }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 10. CONSULTATION BY SELECTED TOPICS (F06 with chip selection & ln_inquiry_topics) --}}
    <section
        class="section"
        id="topic-consultation"
        aria-labelledby="topics-h"
        x-data="topicConsultationForm(@js($topicsMap))"
    >
        <div class="wrap grid--top grid">
            <div class="span-6 flex flex-col gap-3">
                <div class="section-head !mb-0">
                    <h2 id="topics-h">{{ __('home.topics.title') }}</h2>
                    <p>{{ __('home.topics.lead') }}</p>
                </div>

                <div
                    class="flex flex-wrap gap-1.5"
                    role="group"
                    aria-label="{{ __('forms.f06.selected_topics') }}"
                >
                    @foreach ($topicPosts->take(5) as $topicPost)
                        @php
                            $topicTitle = $topicPost->getTranslation('title', $currentLocale) ?? $topicPost->code;
                        @endphp
                        <button
                            type="button"
                            class="ln-topic-chip"
                            :aria-pressed="isSelected('{{ $topicPost->code }}').toString()"
                            @click="toggleTopic('{{ $topicPost->code }}')"
                        >
                            <span>{{ $topicTitle }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="ln-split-media ln-split-media--topics">
                    <img
                        src="/assets/img/photo-f135594021-960.webp"
                        srcset="
                            /assets/img/photo-f135594021-500.webp 500w,
                            /assets/img/photo-f135594021-960.webp 960w
                        "
                        sizes="(max-width: 639px) 480px, (max-width: 1023px) 672px, 628px"
                        alt="{{ __('home.photos.topics') }}"
                        width="960"
                        height="720"
                        loading="lazy"
                        decoding="async"
                        data-source="stand-in"
                        data-subject="kazbegi-green-valley"
                    />
                </div>
            </div>

            <div class="span-6 start-7">
                <div class="ln-card">
                    <div>
                        <p class="t-label mb-1 text-[#554E48]">{{ __('forms.f06.eyebrow') }}</p>
                        <h3 class="m-0 text-xl font-semibold text-[#302923]">
                            {{ __('forms.f06.title') }}
                        </h3>
                    </div>

                    <div class="flex flex-wrap gap-2" aria-live="polite">
                        <template x-if="selectedTopics.length === 0">
                            <p class="m-0 text-sm text-[#554E48]">{{ __('home.topics.empty_selection') }}</p>
                        </template>
                        <template x-for="code in selectedTopics" :key="code">
                            <span class="ln-selected-chip">
                                <span x-text="topicLabel(code)"></span>
                                <button
                                    type="button"
                                    @click="removeTopic(code)"
                                    :aria-label="'{{ __('forms.f06.remove_topic') }}: ' + topicLabel(code)"
                                >
                                    ×
                                </button>
                            </span>
                        </template>
                    </div>

                    <template x-if="submitted">
                        <div class="ln-form-status" role="status" aria-live="polite">
                            <p class="mb-1 font-semibold">{{ __('forms.f06.done_title') }}</p>
                            <p class="m-0">{{ __('forms.f06.done_body') }}</p>
                            <p class="mt-2 mb-0 text-sm font-medium" x-show="leadRef">
                                <span>{{ __('forms.common.reference_number') }}:</span>
                                <span class="ln-ltr font-mono" x-text="leadRef"></span>
                            </p>
                        </div>
                    </template>

                    <form
                        x-show="!submitted"
                        method="POST"
                        action="{{ $leadsUrl }}"
                        data-form-id="F06"
                        data-error-generic="{{ __('forms.common.error_generic') }}"
                        @submit.prevent="submit($event)"
                        novalidate
                        class="ln-form-stack"
                    >
                        <x-site.lead-guard id-prefix="home-f06" />
                        <input type="hidden" name="form_id" value="F06" />

                        <div class="ln-form-row-2">
                            <div class="ln-field">
                                <label for="f06-channel">
                                    {{ __('forms.common.channel_label') }}
                                    <span aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="f06-channel"
                                    name="contact_channel"
                                    x-model="channel"
                                    class="ln-select"
                                    required
                                >
                                    <option value="">{{ __('forms.channels.placeholder') }}</option>
                                    <option value="WhatsApp">
                                        {{ __('forms.channels.whatsapp') }}
                                    </option>
                                    <option value="Telegram">
                                        {{ __('forms.channels.telegram') }}
                                    </option>
                                    <option value="Viber">{{ __('forms.channels.viber') }}</option>
                                    <option value="Phone">{{ __('forms.channels.phone') }}</option>
                                    <option value="Email">{{ __('forms.channels.email') }}</option>
                                </select>
                                <p
                                    class="ln-field-error"
                                    x-show="fieldErrors.contact_channel"
                                    x-text="fieldErrors.contact_channel?.[0]"
                                ></p>
                            </div>

                            <div class="ln-field">
                                <label for="f06-contact">
                                    {{ __('forms.common.contact_label') }}
                                    <span aria-hidden="true">*</span>
                                </label>
                                <input
                                    id="f06-contact"
                                    name="contact_value"
                                    type="text"
                                    dir="ltr"
                                    class="ln-input"
                                    placeholder="{{ __('forms.common.contact_placeholder') }}"
                                    required
                                />
                                <p
                                    class="ln-field-error"
                                    x-show="fieldErrors.contact_value"
                                    x-text="fieldErrors.contact_value?.[0]"
                                ></p>
                            </div>
                        </div>

                        <div class="ln-field">
                            <label for="f06-message">
                                {{ __('forms.common.comment_label') }}
                                <span class="font-normal text-[#554E48]"
                                    >({{ __('forms.common.optional') }})</span
                                >
                            </label>
                            <input
                                id="f06-message"
                                name="message"
                                type="text"
                                class="ln-input"
                                placeholder="{{ __('forms.common.comment_placeholder') }}"
                            />
                        </div>

                        <p
                            class="ln-form-status ln-form-status--error"
                            role="alert"
                            x-show="errorMessage"
                            x-text="errorMessage"
                        ></p>

                        <button
                            type="submit"
                            class="btn btn--primary w-full justify-center"
                            :disabled="submitting"
                            data-cta-id="home-f06-submit"
                        >
                            <span x-show="!submitting">{{ __('forms.f06.submit') }}</span>
                            <span
                                x-show="submitting"
                                x-cloak
                                >{{ __('forms.common.submitting') }}</span
                            >
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- 11. USEFUL BLOG ARTICLES (from Post catalog, 3-column static grid) --}}
    <section class="section ground-surface" id="blog" aria-labelledby="blog-h">
        <div class="wrap">
            <div class="section-head--split mb-6">
                <div>
                    <h2 id="blog-h">{{ __('home.blog.title') }}</h2>
                    <p class="t-lead">{{ __('home.blog.lead') }}</p>
                </div>
                <a class="link" href="{{ $blogUrl }}" data-cta-id="blog-view-all">
                    {{ __('home.blog.cta_all') }}
                </a>
            </div>

            <div class="grid">
                @foreach ($featuredPosts->values() as $postIndex => $post)
                    @php
                        $postUrl = route('localized.blog.show', ['locale' => $localeCode, 'slug' => $post->slug]);
                        $categoryName = $post->category?->getTranslation('name', $currentLocale);
                        $postImg = $blogMedia[$postIndex % count($blogMedia)];
                        $postAlt = __('home.photos.blog.' . $postIndex % 3);
                    @endphp
                    <article class="card ln-city-card span-4">
                        <a
                            class="ln-blog-card__media m-zoom"
                            href="{{ $postUrl }}"
                            tabindex="-1"
                            aria-hidden="true"
                        >
                            <img
                                class="frame__img"
                                src="{{ $postImg['src'] }}"
                                srcset="{{ $postImg['srcset'] }}"
                                sizes="(max-width: 639px) 342px, (max-width: 1023px) 672px, 410px"
                                alt="{{ $postAlt }}"
                                width="{{ $postImg['width'] }}"
                                height="{{ $postImg['height'] }}"
                                loading="lazy"
                                decoding="async"
                                data-source="stand-in"
                                data-subject="{{ $postImg['subject'] }}"
                            />
                        </a>
                        <div class="ln-city-card__body">
                            <div
                                class="flex items-center justify-between gap-2 text-xs text-[#554E48]"
                            >
                                @if ($categoryName)
                                    <span class="ln-badge">{{ $categoryName }}</span>
                                @endif
                                <span>{{
                                    __('site.reading_time', [
                                        'minutes' => $post->reading_time_minutes,
                                    ])
                                }}</span>
                            </div>
                            <h3 class="m-0 text-lg leading-snug font-semibold text-[#302923]">
                                <a
                                    class="inline-flex min-h-[44px] items-center text-inherit no-underline hover:text-[#984830]"
                                    href="{{ $postUrl }}"
                                >
                                    {{
                                        $post->getTranslation(
                                            'title',
                                            $currentLocale,
                                        )
                                    }}
                                </a>
                            </h3>
                            <p class="m-0 flex-1 text-sm leading-snug text-[#302923]">
                                {{
                                    $post->getTranslation(
                                        'lead',
                                        $currentLocale,
                                    )
                                }}
                            </p>
                            <a
                                class="link mt-1 text-sm"
                                href="{{ $postUrl }}"
                                data-cta-id="blog-card-{{ $post->code }}"
                            >
                                {{ __('site.actions.read_article') }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endsection

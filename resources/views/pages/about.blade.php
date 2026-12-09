@extends ('layouts.app')

@section ('title',
    $page?->getTranslation('seo_title', $currentLocale) ??
        ($page?->getTranslation('title', $currentLocale) ?? __('nav.items.about')))
@section ('description',
    $page?->getTranslation('seo_description', $currentLocale) ??
        ($page?->getTranslation('subtitle', $currentLocale) ??
            __('site.meta.default_description')))

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $packagesUrl = route('localized.packages', ['locale' => $localeCode]);
        $storiesUrl = route('localized.stories', ['locale' => $localeCode]);
        $title = $page?->getTranslation('title', $currentLocale) ?? (string) __('nav.items.about');
        $subtitle = $page?->getTranslation('subtitle', $currentLocale) ?? '';
        $bodyHtml = $page?->getTranslation('body', $currentLocale) ?? '';
    @endphp

    {{-- 1. HERO --}}
    <section class="ln-inner-hero" data-enter aria-labelledby="about-hero-h">
        <div class="wrap">
            <x-site.breadcrumbs :items="[['label' => __('nav.items.about')]]" />
            <div class="ln-inner-hero__split">
                <div class="ln-inner-hero__body">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="ln-badge ln-badge--sage"
                            >{{ __('pages.about.trust_badge') }}</span
                        >
                        <span class="t-label text-[#554E48]">{{ __('pages.about.eyebrow') }}</span>
                    </div>
                    <h1 id="about-hero-h" class="ln-inner-hero__title">{{ $title }}</h1>
                    @if ($subtitle !== '')
                        <p class="ln-inner-hero__lead">{{ $subtitle }}</p>
                    @endif
                    <div class="btn-row pt-1">
                        <a
                            class="btn btn--primary"
                            href="{{ $packagesUrl }}"
                            data-cta-id="about-hero-packages"
                        >
                            {{ __('pages.about.cta_packages') }}
                        </a>
                        <a
                            class="btn btn--secondary"
                            href="{{ $storiesUrl }}"
                            data-cta-id="about-hero-stories"
                        >
                            {{ __('pages.about.cta_stories') }}
                        </a>
                    </div>
                </div>
                <div class="ln-inner-hero__media">
                    <img
                        src="/images/content/b13-civil-registration-1080w.webp"
                        srcset="
                            /images/content/b13-civil-registration-480w.webp   480w,
                            /images/content/b13-civil-registration-1080w.webp 1080w
                        "
                        sizes="(max-width: 1023px) 100vw, 480px"
                        alt="{{ __('home.photos.team') }}"
                        width="1080"
                        height="720"
                        fetchpriority="high"
                        decoding="async"
                        data-source="client"
                    />
                </div>
            </div>
        </div>
    </section>

    {{-- 2. STORY & TRUST CONTOUR --}}
    <section
        class="ln-page-section ground-surface"
        id="about-story"
        aria-labelledby="about-principles-h"
    >
        <div class="wrap">
            <div class="ln-grid-2 items-start">
                <div class="ln-prose">
                    @if ($bodyHtml !== '')
                        {!! $bodyHtml !!}
                    @endif
                </div>

                <div class="flex flex-col gap-5">
                    <h2 id="about-principles-h" class="m-0 text-2xl font-semibold text-[#302923]">
                        {{ __('pages.about.principles_title') }}
                    </h2>
                    @foreach ($sections as $section)
                        <article class="card ln-card m-nolift" id="about-{{ $section['id'] }}">
                            <h3 class="m-0 text-lg font-semibold text-[#302923]">
                                {{ $section['heading'] }}
                            </h3>
                            @if ($section['items'] !== [])
                                <ul class="ln-checklist">
                                    @foreach ($section['items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 3. TEAM BLOCK (FROM TeamMember) --}}
    <section class="ln-page-section" id="about-team" aria-labelledby="about-team-h">
        <div class="wrap">
            <div class="ln-section-head">
                <h2 id="about-team-h">{{ __('pages.about.team_title') }}</h2>
                <p>{{ __('pages.about.team_lead') }}</p>
            </div>

            <div class="ln-grid-2">
                @foreach ($teamMembers as $member)
                    <article class="card ln-card m-nolift">
                        <span
                            class="ln-badge {{ $member->is_founder ? '' : 'ln-badge--sage' }} w-fit"
                        >
                            {{
                                $member->is_founder
                                    ? __('pages.about.founder_badge')
                                    : __('pages.about.coordinator_badge')
                            }}
                        </span>

                        @if (is_string($member->photo) && trim($member->photo) !== '')
                            <div class="ln-team-photo">
                                <img
                                    src="{{ str_starts_with($member->photo, '/') ? $member->photo : \Illuminate\Support\Facades\Storage::url($member->photo) }}"
                                    alt="{{ $member->getTranslation('name', $currentLocale) }}"
                                    width="600"
                                    height="400"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </div>
                        @endif

                        <div>
                            <h3 class="m-0 text-xl font-semibold text-[#302923]">
                                {{
                                    $member->getTranslation(
                                        'name',
                                        $currentLocale,
                                    )
                                }}
                            </h3>
                            <p class="mt-1 mb-0 text-sm font-medium text-[#984830]">
                                {{
                                    $member->getTranslation(
                                        'role',
                                        $currentLocale,
                                    )
                                }}
                            </p>
                        </div>

                        <p class="m-0 text-base leading-relaxed text-[#302923]">
                            {{
                                $member->getTranslation(
                                    'bio',
                                    $currentLocale,
                                )
                            }}
                        </p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. EMBEDDED F04 QUESTION FORM --}}
    <section
        class="ln-page-section ground-surface"
        id="about-question"
        aria-labelledby="about-f04-heading"
    >
        <div class="wrap">
            <div class="ln-grid-2 items-start">
                <div class="flex flex-col gap-4">
                    <div class="ln-inner-hero__media">
                        <img
                            src="/assets/img/photo-f135594021-960.webp"
                            srcset="
                                /assets/img/photo-f135594021-500.webp 500w,
                                /assets/img/photo-f135594021-960.webp 960w
                            "
                            sizes="(max-width: 1023px) 100vw, 560px"
                            alt="{{ __('home.photos.team') }}"
                            width="960"
                            height="640"
                            loading="lazy"
                            decoding="async"
                            data-source="stand-in"
                        />
                    </div>
                </div>

                <x-site.inline-f04
                    source-topic="about"
                    id-prefix="about-f04"
                    cta-id="about-f04-submit"
                    :title="__('pages.about.form_title')"
                    :lead="__('pages.about.form_lead')"
                />
            </div>
        </div>
    </section>
@endsection

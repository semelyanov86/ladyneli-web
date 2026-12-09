@extends ('layouts.app')

@section ('title', __('pages.stories.meta_title'))
@section ('description', __('pages.stories.meta_description'))

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $documentsUrl = route('localized.documents', ['locale' => $localeCode]);
        $packagesUrl = route('localized.packages', ['locale' => $localeCode]);
    @endphp

    {{-- 1. HERO + HONEST PUBLISHING POLICY --}}
    <section class="ln-inner-hero" data-enter aria-labelledby="stories-hero-h">
        <div class="wrap">
            <x-site.breadcrumbs :items="[['label' => __('nav.items.stories')]]" />
            <div class="ln-inner-hero__compact">
                <p class="t-label m-0 text-[#554E48]">{{ __('pages.stories.eyebrow') }}</p>
                <h1 id="stories-hero-h" class="ln-inner-hero__title">
                    {{ __('pages.stories.title') }}
                </h1>
                <p class="ln-inner-hero__lead">{{ __('pages.stories.lead') }}</p>
            </div>

            <div class="card ln-card m-nolift mt-6 border-[#D9D8CF] bg-[#FFFFFF]">
                <span class="ln-badge ln-badge--sage w-fit">
                    {{
                        __(
                            'pages.stories.privacy_notice_title',
                        )
                    }}
                </span>
                <p class="m-0 max-w-3xl text-base leading-relaxed text-[#302923]">
                    {{
                        __(
                            'pages.stories.privacy_notice_body',
                        )
                    }}
                </p>
            </div>
        </div>
    </section>

    {{-- 2. STORIES / CASE SCENARIOS FROM DB/CACHE --}}
    <section
        class="ln-page-section ground-surface"
        id="stories-list"
        aria-label="{{ __('nav.items.stories') }}"
    >
        <div class="wrap">
            <div class="flex flex-col gap-8">
                @foreach ($stories as $story)
                    @php
                        $storyCity = $story->city;
                        $storyCityName = $storyCity?->getTranslation('name', $currentLocale);
                        $storyTitle = $story->getTranslation('title', $currentLocale) ?? $story->slug;
                        $storySummary = $story->getTranslation('summary', $currentLocale) ?? '';
                        $storyQuote = $story->getTranslation('quote', $currentLocale) ?? '';
                        $storyBody = trim((string) ($story->getTranslation('body', $currentLocale) ?? ''));
                        $paragraphs =
                            $storyBody !== ''
                                ? array_values(
                                    array_filter(
                                        preg_split('/\R{2,}/u', $storyBody) ?: [],
                                        static fn(string $p): bool => trim($p) !== '',
                                    ),
                                )
                                : [];
                        $photoRaw =
                            is_string($story->photo) && trim($story->photo) !== ''
                                ? (str_starts_with($story->photo, '/')
                                    ? $story->photo
                                    : \Illuminate\Support\Facades\Storage::url($story->photo))
                                : '/images/content/b13-civil-registration.webp';
                        $photoMedia = \App\Support\ResponsiveImage::forPath($photoRaw, 960, 640);
                    @endphp
                    <article id="{{ $story->slug }}" class="card ln-card m-nolift ln-story-card">
                        <div class="ln-story-card__grid">
                            <div class="ln-story-card__media">
                                <img
                                    src="{{ $photoMedia['src'] }}"
                                    @if ($photoMedia['srcset'] !== '')
                                        srcset="{{ $photoMedia['srcset'] }}"
                                        sizes="(max-width: 1023px) 100vw, 480px"
                                    @endif
                                    alt="{{ $storyTitle }}"
                                    width="{{ $photoMedia['width'] }}"
                                    height="{{ $photoMedia['height'] }}"
                                    loading="lazy"
                                    decoding="async"
                                    data-source="client"
                                />
                            </div>

                            <div class="flex min-w-0 flex-col gap-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if (is_string($storyCityName) && $storyCityName !== '')
                                        <span class="ln-badge">{{ $storyCityName }}</span>
                                    @endif
                                    @if (is_string($story->jurisdictions) && trim($story->jurisdictions) !== '')
                                        <span class="ln-badge ln-badge--neutral">
                                            {{ $story->jurisdictions }}
                                        </span>
                                    @endif
                                </div>

                                <h2 class="m-0 text-2xl font-semibold text-[#302923]">
                                    {{ $storyTitle }}
                                </h2>

                                @if ($storySummary !== '')
                                    <p class="m-0 text-base leading-relaxed text-[#302923]">
                                        {{ $storySummary }}
                                    </p>
                                @endif

                                @if ($storyQuote !== '')
                                    <blockquote class="ln-story-quote">
                                        {{ $storyQuote }}
                                    </blockquote>
                                @endif

                                @if ($paragraphs !== [])
                                    <details class="ln-story-details">
                                        <summary>{{ __('pages.stories.details_toggle') }}</summary>
                                        <div class="ln-story-details__body">
                                            @foreach ($paragraphs as $paragraph)
                                                <p class="m-0 text-sm leading-relaxed whitespace-pre-line text-[#302923]">
                                                    {{ trim($paragraph) }}
                                                </p>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif

                                <div class="btn-row pt-1">
                                    <button
                                        type="button"
                                        class="btn btn--primary"
                                        x-data
                                        @click="
                                            $dispatch('ln:open-f04', {
                                                topic: 'story-{{ $story->slug }}',
                                                ctaId: 'story-f04-{{ $story->slug }}',
                                            })
                                        "
                                    >
                                        {{ __('pages.stories.cta_similar') }}
                                    </button>
                                    @if ($storyCity !== null)
                                        <a
                                            class="btn btn--secondary"
                                            href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => $storyCity->slug]) }}"
                                        >
                                            {{ $storyCityName }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. BOTTOM CTA --}}
    <section class="ln-page-section" aria-label="{{ __('pages.stories.cta_plan') }}">
        <div class="wrap">
            <div
                class="card ln-card m-nolift flex-row flex-wrap items-center justify-between gap-4"
            >
                <div class="min-w-0 flex-1">
                    <h2 class="m-0 text-xl font-semibold text-[#302923]">
                        {{ __('pages.cms.cta_title') }}
                    </h2>
                    <p class="mt-1 mb-0 text-sm text-[#554E48]">{{ __('pages.cms.cta_lead') }}</p>
                </div>
                <div class="btn-row">
                    <a
                        class="btn btn--primary"
                        href="{{ $documentsUrl }}?mode=plan#plan-form"
                        data-cta-id="stories-bottom-f01"
                    >
                        {{ __('pages.stories.cta_plan') }}
                    </a>
                    <a class="btn btn--secondary" href="{{ $packagesUrl }}">
                        {{ __('pages.stories.cta_packages') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection

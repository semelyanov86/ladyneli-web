@extends ('layouts.app')

@section ('title',
    $post->getTranslation('seo_title', $currentLocale) ??
        ($post->getTranslation('title', $currentLocale) ?? $post->slug))
@section ('description',
    $post->getTranslation('seo_description', $currentLocale) ??
        ($post->getTranslation('lead', $currentLocale) ??
            __('site.meta.default_description')))
@section ('og_type', 'article')
@section ('og_image',
    $structuredData->socialImageUrl(
        is_string($post->cover_image) && $post->cover_image !== ''
            ? $post->cover_image
            : '/images/content/b13-civil-registration.webp'
    ))

@php
    $articleJsonLd = $structuredData->encode(
        $structuredData->article($post, $currentLocale, $canonicalUrl),
    );
    $articlePublishedIso = ($post->published_at ?? $post->created_at)?->toAtomString();
    $articleModifiedIso = (
        $post->updated_at ??
        ($post->published_at ?? $post->created_at)
    )?->toAtomString();
    $articleCategoryName = $post->category?->getTranslation('name', $currentLocale);
@endphp

@push ('og_extra')
    @if ($articlePublishedIso !== null)
        <meta property="article:published_time" content="{{ $articlePublishedIso }}" />
    @endif
    @if ($articleModifiedIso !== null)
        <meta property="article:modified_time" content="{{ $articleModifiedIso }}" />
    @endif
    @if (is_string($articleCategoryName) && $articleCategoryName !== '')
        <meta property="article:section" content="{{ $articleCategoryName }}" />
    @endif
@endpush

@push ('json_ld')
    <script type="application/ld+json">
        {!! $articleJsonLd !!}
    </script>
@endpush

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $blogUrl = route('localized.blog.index', ['locale' => $localeCode]);
        $title = $post->getTranslation('title', $currentLocale) ?? $post->slug;
        $lead = $post->getTranslation('lead', $currentLocale) ?? '';
        $audience = $post->getTranslation('audience', $currentLocale) ?? '';
        $goal = $post->getTranslation('goal', $currentLocale) ?? '';
        $bodyHtml = $post->getTranslation('body', $currentLocale) ?? '';
        $categoryName = $post->category?->getTranslation('name', $currentLocale);
        $coverRaw =
            is_string($post->cover_image) && $post->cover_image !== ''
                ? $post->cover_image
                : '/images/content/b13-civil-registration.webp';
        $coverMedia = \App\Support\ResponsiveImage::forPath($coverRaw, 1200, 720);

        $breadcrumbs = [['label' => __('nav.items.blog'), 'url' => $blogUrl]];

        if ($categoryName && $post->category !== null) {
            $breadcrumbs[] = [
                'label' => $categoryName,
                'url' => route('localized.blog.index', [
                    'locale' => $localeCode,
                    'category' => $post->category->slug,
                ]),
            ];
        }

        $breadcrumbs[] = ['label' => $title];
    @endphp

    {{-- 1. ARTICLE HERO --}}
    <section class="ln-inner-hero" data-enter aria-labelledby="article-h">
        <div class="wrap">
            <x-site.breadcrumbs :items="$breadcrumbs" />

            <div class="ln-article-header">
                <div class="flex flex-wrap items-center gap-3 text-sm text-[#554E48]">
                    @if ($categoryName)
                        <span class="ln-badge">{{ $categoryName }}</span>
                    @endif
                    <span>{{
                        __('site.reading_time', [
                            'minutes' => $post->reading_time_minutes,
                        ])
                    }}</span>
                </div>

                <h1 id="article-h" class="ln-inner-hero__title">{{ $title }}</h1>

                @if ($lead !== '')
                    <p class="ln-inner-hero__lead">{{ $lead }}</p>
                @endif
            </div>
        </div>
    </section>

    {{-- 2. EDITORIAL COLUMN (65-72ch) + STICKY TOC --}}
    <section class="ln-page-section ground-surface" aria-label="{{ $title }}">
        <div class="wrap">
            <div class="ln-cms-layout">
                <article class="ln-article-column min-w-0">
                    {{-- Cover Image (WebP, no caption under photo per design-taste-frontend rule #1) --}}
                    <div class="ln-article-cover mb-8">
                        <img
                            src="{{ $coverMedia['src'] }}"
                            @if ($coverMedia['srcset'] !== '')
                                srcset="{{ $coverMedia['srcset'] }}"
                                sizes="(max-width: 639px) 100vw, (max-width: 1023px) 92vw, 760px"
                            @endif
                            alt="{{ $title }}"
                            width="{{ $coverMedia['width'] }}"
                            height="{{ $coverMedia['height'] }}"
                            fetchpriority="high"
                            decoding="async"
                        />
                    </div>

                    @if ($audience !== '' || $goal !== '')
                        <div class="card ln-card m-nolift mb-8 border-[#D9D8CF] bg-[#FAF5EF]">
                            @if ($audience !== '')
                                <div>
                                    <p class="t-label m-0 text-[#554E48]">
                                        {{ __('pages.blog.audience_label') }}
                                    </p>
                                    <p class="mt-1 mb-0 text-sm leading-relaxed text-[#302923]">
                                        {{ $audience }}
                                    </p>
                                </div>
                            @endif
                            @if ($goal !== '')
                                <div>
                                    <p class="t-label m-0 text-[#554E48]">
                                        {{ __('pages.blog.goal_label') }}
                                    </p>
                                    <p class="mt-1 mb-0 text-sm leading-relaxed text-[#302923]">
                                        {{ $goal }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Structured sections (#p01-#p07) or fallback body HTML --}}
                    <div class="ln-article-body ln-prose">
                        @if ($sections !== [])
                            @foreach ($sections as $section)
                                <section
                                    id="{{ $section['id'] }}"
                                    class="ln-article-section"
                                    aria-labelledby="sec-h-{{ $section['id'] }}"
                                >
                                    @foreach ($section['anchors'] as $extraAnchor)
                                        <span
                                            id="{{ $extraAnchor }}"
                                            class="ln-anchor-target"
                                            aria-hidden="true"
                                        ></span>
                                    @endforeach

                                    @if ($section['heading'] !== '')
                                        <h2 id="sec-h-{{ $section['id'] }}">
                                            {{ $section['heading'] }}
                                        </h2>
                                    @endif

                                    {!! $section['html'] !!}
                                </section>
                            @endforeach
                        @elseif ($bodyHtml !== '')
                            {!! $bodyHtml !!}
                        @endif
                    </div>

                    {{-- Contextual CTA block driven by post.target_form --}}
                    <div
                        class="card ln-card m-nolift mt-10 border-[#D9D8CF] bg-[#FAF5EF]"
                        data-article-cta="{{ $cta['form'] }}"
                    >
                        <p class="t-label m-0 text-[#554E48]">{{ __('pages.blog.cta_eyebrow') }}</p>
                        <h2 class="m-0 text-xl font-semibold text-[#302923]">
                            {{ $cta['title'] }}
                        </h2>
                        <p class="m-0 text-sm text-[#554E48]">{{ __('pages.blog.cta_note') }}</p>

                        <div class="btn-row pt-1">
                            @if ($cta['type'] === 'modal')
                                <button
                                    type="button"
                                    class="btn btn--primary"
                                    x-data
                                    @click="
                                        $dispatch('ln:open-f04', {
                                            topic: @js($cta['topic']),
                                            article: @js($cta['article']),
                                            ctaId: @js($cta['cta_id']),
                                        })
                                    "
                                    data-cta-id="{{ $cta['cta_id'] }}"
                                    data-article-cta-trigger
                                >
                                    {{ $cta['button'] }}
                                </button>
                                <a class="btn btn--secondary" href="{{ $cta['url'] }}">
                                    {{ __('nav.items.contacts') }}
                                </a>
                            @else
                                <a
                                    class="btn btn--primary"
                                    href="{{ $cta['url'] }}"
                                    data-cta-id="{{ $cta['cta_id'] }}"
                                    data-article-cta-trigger
                                >
                                    {{ $cta['button'] }}
                                </a>
                            @endif
                        </div>
                    </div>
                </article>

                {{-- Sticky Sidebar: Table of Contents (#p01-#p07) --}}
                <aside class="ln-cms-aside">
                    @if ($sections !== [])
                        <div class="card ln-card m-nolift">
                            <h2 class="m-0 text-base font-semibold text-[#302923]">
                                {{ __('pages.blog.toc_title') }}
                            </h2>
                            <nav
                                class="flex flex-col gap-2 text-sm"
                                aria-label="{{ __('pages.blog.toc_title') }}"
                            >
                                @foreach ($sections as $section)
                                    @if ($section['heading'] !== '')
                                        <a class="link" href="#{{ $section['id'] }}">
                                            {{ $section['heading'] }}
                                        </a>
                                    @endif
                                @endforeach
                            </nav>
                        </div>
                    @endif

                    <div class="card ln-card m-nolift">
                        <a class="link text-sm font-medium" href="{{ $blogUrl }}">
                            {{ __('pages.blog.back_to_blog') }}
                        </a>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- 3. RELATED ARTICLES --}}
    @if ($relatedPosts->isNotEmpty())
        <section class="ln-page-section" aria-labelledby="related-articles-h">
            <div class="wrap">
                <div class="section-head--split mb-6">
                    <h2 id="related-articles-h" class="m-0">
                        {{ __('pages.blog.related_title') }}
                    </h2>
                    <a class="link text-sm" href="{{ $blogUrl }}">
                        {{ __('pages.blog.back_to_blog') }}
                    </a>
                </div>

                <div class="ln-grid-3">
                    @foreach ($relatedPosts as $related)
                        @php
                            $relatedUrl = route('localized.blog.show', ['locale' => $localeCode, 'slug' => $related->slug]);
                            $relatedTitle = $related->getTranslation('title', $currentLocale) ?? $related->slug;
                            $relatedLead = $related->getTranslation('lead', $currentLocale) ?? '';
                            $relatedCat = $related->category?->getTranslation('name', $currentLocale);
                            $relatedImgRaw =
                                is_string($related->cover_image) && $related->cover_image !== ''
                                    ? $related->cover_image
                                    : '/images/content/b13-civil-registration.webp';
                            $relatedMedia = \App\Support\ResponsiveImage::forPath($relatedImgRaw, 800, 533);
                        @endphp
                        <article class="card ln-city-card">
                            <a
                                class="ln-blog-card__media m-zoom"
                                href="{{ $relatedUrl }}"
                                tabindex="-1"
                                aria-hidden="true"
                            >
                                <img
                                    class="frame__img"
                                    src="{{ $relatedMedia['src'] }}"
                                    @if ($relatedMedia['srcset'] !== '')
                                        srcset="{{ $relatedMedia['srcset'] }}"
                                        sizes="(max-width: 639px) 342px, (max-width: 1023px) 46vw, 400px"
                                    @endif
                                    alt="{{ $relatedTitle }}"
                                    width="{{ $relatedMedia['width'] }}"
                                    height="{{ $relatedMedia['height'] }}"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </a>
                            <div class="ln-city-card__body">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2 text-xs text-[#554E48]"
                                >
                                    @if ($relatedCat)
                                        <span class="ln-badge">{{ $relatedCat }}</span>
                                    @endif
                                    <span>{{
                                        __('site.reading_time', [
                                            'minutes' => $related->reading_time_minutes,
                                        ])
                                    }}</span>
                                </div>
                                <h3 class="m-0 text-lg leading-snug font-semibold text-[#302923]">
                                    <a
                                        class="inline-flex min-h-[44px] items-center text-inherit no-underline hover:text-[#984830]"
                                        href="{{ $relatedUrl }}"
                                    >
                                        {{ $relatedTitle }}
                                    </a>
                                </h3>
                                @if ($relatedLead !== '')
                                    <p class="m-0 flex-1 text-sm leading-relaxed text-[#554E48]">
                                        {{ $relatedLead }}
                                    </p>
                                @endif
                                <a class="link mt-1 text-sm" href="{{ $relatedUrl }}">
                                    {{ __('site.actions.read_article') }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection

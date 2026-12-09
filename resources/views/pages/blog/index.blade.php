@extends ('layouts.app')

@section ('title', __('pages.blog.meta_title'))
@section ('description', __('pages.blog.meta_description'))

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $blogUrl = route('localized.blog.index', ['locale' => $localeCode]);
        $documentsUrl = route('localized.documents', ['locale' => $localeCode]);
    @endphp

    {{-- 1. HERO --}}
    <section class="ln-inner-hero" data-enter aria-labelledby="blog-index-h">
        <div class="wrap">
            <x-site.breadcrumbs :items="[['label' => __('nav.items.blog')]]" />

            <div class="ln-inner-hero__compact">
                <p class="t-label m-0 text-[#554E48]">{{ __('pages.blog.eyebrow') }}</p>
                <h1 id="blog-index-h" class="ln-inner-hero__title">{{ __('pages.blog.title') }}</h1>
                <p class="ln-inner-hero__lead">{{ __('pages.blog.lead') }}</p>
            </div>
        </div>
    </section>

    {{-- 2. CATEGORY FILTERS + EDITORIAL GRID --}}
    <section class="ln-page-section ground-surface" aria-label="{{ __('pages.blog.title') }}">
        <div class="wrap">
            <div class="ln-filter-panel mb-8">
                <div class="ln-filter-group">
                    <div
                        class="ln-filter-pills"
                        role="navigation"
                        aria-label="{{ __('nav.items.blog') }}"
                    >
                        <a
                            href="{{ $blogUrl }}"
                            class="ln-filter-pill no-underline"
                            aria-current="{{ $activeCategory === null ? 'page' : 'false' }}"
                            @if ($activeCategory === null) aria-pressed="true" @endif
                            data-blog-category="all"
                        >
                            {{ __('pages.blog.all_categories') }} ({{ $totalPostsCount }})
                        </a>

                        @foreach ($categories as $category)
                            @php
                                $catCount = $categoryCounts[$category->id] ?? 0;
                                $isCurrent = $activeCategory?->id === $category->id;
                            @endphp
                            <a
                                href="{{ route('localized.blog.index', ['locale' => $localeCode, 'category' => $category->slug]) }}"
                                class="ln-filter-pill no-underline"
                                aria-current="{{ $isCurrent ? 'page' : 'false' }}"
                                @if ($isCurrent) aria-pressed="true" @endif
                                data-blog-category="{{ $category->slug }}"
                            >
                                {{
                                    $category->getTranslation('name', $currentLocale) ??
                                        $category->slug
                                }} ({{ $catCount }})
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="ln-filter-status">
                    <span>
                        {{ __('pages.blog.articles_count') }}
                        <strong>{{ $filteredCount }}</strong>
                    </span>
                    @if ($activeCategory !== null)
                        <a class="link text-sm" href="{{ $blogUrl }}">
                            {{ __('pages.blog.reset_category') }}
                        </a>
                    @endif
                </div>
            </div>

            @if ($posts->isEmpty())
                <div class="card ln-card m-nolift items-start">
                    <p class="m-0 text-base text-[#554E48]">{{ __('pages.blog.empty_category') }}</p>
                    <a class="btn btn--secondary" href="{{ $blogUrl }}">
                        {{ __('pages.blog.reset_category') }}
                    </a>
                </div>
            @else
                <div class="ln-grid-3">
                    @foreach ($posts as $post)
                        @php
                            $postUrl = route('localized.blog.show', ['locale' => $localeCode, 'slug' => $post->slug]);
                            $postTitle = $post->getTranslation('title', $currentLocale) ?? $post->slug;
                            $postLead = $post->getTranslation('lead', $currentLocale) ?? '';
                            $categoryName = $post->category?->getTranslation('name', $currentLocale);
                            $coverRaw =
                                is_string($post->cover_image) && $post->cover_image !== ''
                                    ? $post->cover_image
                                    : '/images/content/b13-civil-registration.webp';
                            $coverMedia = \App\Support\ResponsiveImage::forPath($coverRaw, 800, 533);
                        @endphp
                        <article class="card ln-city-card" data-blog-card="{{ $post->code }}">
                            <a
                                class="ln-blog-card__media m-zoom"
                                href="{{ $postUrl }}"
                                tabindex="-1"
                                aria-hidden="true"
                            >
                                <img
                                    class="frame__img"
                                    src="{{ $coverMedia['src'] }}"
                                    @if ($coverMedia['srcset'] !== '')
                                        srcset="{{ $coverMedia['srcset'] }}"
                                        sizes="(max-width: 639px) 342px, (max-width: 1023px) 46vw, 400px"
                                    @endif
                                    alt="{{ $postTitle }}"
                                    width="{{ $coverMedia['width'] }}"
                                    height="{{ $coverMedia['height'] }}"
                                    loading="lazy"
                                    decoding="async"
                                />
                            </a>
                            <div class="ln-city-card__body">
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2 text-xs text-[#554E48]"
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

                                <h2 class="m-0 text-lg leading-snug font-semibold text-[#302923]">
                                    <a
                                        class="inline-flex min-h-[44px] items-center text-inherit no-underline hover:text-[#984830]"
                                        href="{{ $postUrl }}"
                                    >
                                        {{ $postTitle }}
                                    </a>
                                </h2>

                                @if ($postLead !== '')
                                    <p class="m-0 flex-1 text-sm leading-relaxed text-[#554E48]">
                                        {{ $postLead }}
                                    </p>
                                @endif

                                <a
                                    class="link mt-2 text-sm"
                                    href="{{ $postUrl }}"
                                    data-cta-id="blog-index-{{ strtolower($post->code) }}"
                                >
                                    {{ __('site.actions.read_article') }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Pagination --}}
                @if ($posts->hasPages())
                    <nav
                        class="ln-pagination mt-10"
                        role="navigation"
                        aria-label="{{ __('pages.blog.pagination_label') }}"
                    >
                        @if ($posts->onFirstPage())
                            <span class="ln-page-btn is-disabled" aria-disabled="true">
                                {{ __('pages.blog.pagination_prev') }}
                            </span>
                        @else
                            <a
                                class="ln-page-btn"
                                href="{{ $posts->previousPageUrl() }}"
                                rel="prev"
                            >
                                {{ __('pages.blog.pagination_prev') }}
                            </a>
                        @endif

                        @for ($p = 1; $p <= $posts->lastPage(); $p++)
                            @if ($p === $posts->currentPage())
                                <span
                                    class="ln-page-btn is-current"
                                    aria-current="page"
                                    >{{ $p }}</span
                                >
                            @else
                                <a class="ln-page-btn" href="{{ $posts->url($p) }}">{{ $p }}</a>
                            @endif
                        @endfor

                        @if ($posts->hasMorePages())
                            <a class="ln-page-btn" href="{{ $posts->nextPageUrl() }}" rel="next">
                                {{ __('pages.blog.pagination_next') }}
                            </a>
                        @else
                            <span class="ln-page-btn is-disabled" aria-disabled="true">
                                {{ __('pages.blog.pagination_next') }}
                            </span>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </section>

    {{-- 3. BOTTOM CTA --}}
    <section class="ln-page-section" aria-labelledby="blog-bottom-cta-h">
        <div class="wrap">
            <div
                class="card ln-card m-nolift flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
            >
                <div class="flex flex-col gap-1.5">
                    <h2 id="blog-bottom-cta-h" class="m-0 text-xl font-semibold text-[#302923]">
                        {{ __('pages.blog.bottom_cta_title') }}
                    </h2>
                    <p class="m-0 text-base text-[#554E48]">
                        {{ __('pages.blog.bottom_cta_lead') }}
                    </p>
                </div>
                <a
                    class="btn btn--primary shrink-0"
                    href="{{ $documentsUrl }}?mode=plan&amp;cta_id=blog-index-bottom-f01#plan-form"
                    data-cta-id="blog-index-bottom-f01"
                >
                    {{ __('pages.blog.bottom_cta_button') }}
                </a>
            </div>
        </div>
    </section>
@endsection

@extends ('layouts.app')

@section ('title',
    $page->getTranslation('seo_title', $currentLocale) ??
        ($page->getTranslation('title', $currentLocale) ?? $page->slug))
@section ('description',
    $page->getTranslation('seo_description', $currentLocale) ??
        ($page->getTranslation('subtitle', $currentLocale) ??
            __('site.meta.default_description')))

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $title = $page->getTranslation('title', $currentLocale) ?? $page->slug;
        $subtitle = $page->getTranslation('subtitle', $currentLocale) ?? '';
        $bodyHtml = $page->getTranslation('body', $currentLocale) ?? '';
        $isLegal = $page->template === 'legal' || in_array($page->slug, ['privacy', 'terms'], true);

        $documentsUrl = route('localized.documents', ['locale' => $localeCode]);
        $guideUrl = route('localized.guide', ['locale' => $localeCode]);
        $packagesUrl = route('localized.packages', ['locale' => $localeCode]);
        $servicesUrl = route('localized.services', ['locale' => $localeCode]);
        $contactsUrl = route('localized.contacts', ['locale' => $localeCode]);
    @endphp

    {{-- 1. HERO --}}
    <section class="ln-inner-hero" data-enter aria-labelledby="cms-hero-h">
        <div class="wrap">
            <x-site.breadcrumbs :items="[['label' => $title]]" />
            <div class="ln-inner-hero__compact">
                <p class="t-label m-0 text-[#554E48]">
                    {{
                        $isLegal
                            ? __('pages.cms.legal_eyebrow')
                            : __('pages.cms.eyebrow')
                    }}
                </p>
                <h1 id="cms-hero-h" class="ln-inner-hero__title">{{ $title }}</h1>
                @if ($subtitle !== '')
                    <p class="ln-inner-hero__lead">{{ $subtitle }}</p>
                @endif
            </div>
        </div>
    </section>

    {{-- 2. MAIN CONTENT & SIDEBAR --}}
    <section class="ln-page-section ground-surface" aria-label="{{ $title }}">
        <div class="wrap">
            <div class="ln-cms-layout">
                <div class="flex min-w-0 flex-col gap-8">
                    @if ($bodyHtml !== '')
                        <div class="ln-prose">{!! $bodyHtml !!}</div>
                    @endif

                    @foreach ($sections as $section)
                        <section
                            id="{{ $section['id'] }}"
                            class="card ln-card m-nolift"
                            aria-labelledby="cms-sec-{{ $section['id'] }}"
                        >
                            <h2
                                id="cms-sec-{{ $section['id'] }}"
                                class="m-0 text-xl font-semibold text-[#302923]"
                            >
                                {{ $section['heading'] }}
                            </h2>
                            @if ($section['items'] !== [])
                                <ul class="ln-checklist">
                                    @foreach ($section['items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    @endforeach

                    {{-- Contextual CTA --}}
                    <div class="card ln-card m-nolift border-[#D9D8CF] bg-[#FAF5EF]">
                        <h2 class="m-0 text-xl font-semibold text-[#302923]">
                            {{ __('pages.cms.cta_title') }}
                        </h2>
                        <p class="m-0 text-base leading-relaxed text-[#554E48]">
                            {{ __('pages.cms.cta_lead') }}
                        </p>
                        <div class="btn-row pt-1">
                            <a
                                class="btn btn--primary"
                                href="{{ $documentsUrl }}?mode=plan#plan-form"
                                data-cta-id="cms-{{ $page->slug }}-f01"
                            >
                                {{ __('pages.cms.cta_plan') }}
                            </a>
                            <a
                                class="btn btn--secondary"
                                href="{{ $documentsUrl }}?mode=estimate#estimate-form"
                                data-cta-id="cms-{{ $page->slug }}-f03"
                            >
                                {{ __('pages.cms.cta_estimate') }}
                            </a>
                            <button
                                type="button"
                                class="link min-h-[44px] cursor-pointer border-0 bg-transparent p-0 text-sm"
                                x-data
                                @click="
                                    $dispatch('ln:open-f04', {
                                        topic: 'cms-{{ $page->slug }}',
                                        ctaId: 'cms-{{ $page->slug }}-f04',
                                    })
                                "
                            >
                                {{ __('pages.cms.cta_ask') }}
                            </button>
                        </div>
                    </div>
                </div>

                <aside class="ln-cms-aside">
                    @if (count($sections) >= 2)
                        <div class="card ln-card m-nolift">
                            <h2 class="m-0 text-base font-semibold text-[#302923]">
                                {{ __('pages.cms.toc_title') }}
                            </h2>
                            <nav class="flex flex-col gap-2 text-sm">
                                @foreach ($sections as $section)
                                    <a class="link" href="#{{ $section['id'] }}">
                                        {{ $section['heading'] }}
                                    </a>
                                @endforeach
                            </nav>
                        </div>
                    @endif

                    <div class="card ln-card m-nolift">
                        <h2 class="m-0 text-base font-semibold text-[#302923]">
                            {{ __('pages.cms.related_title') }}
                        </h2>
                        <nav class="flex flex-col gap-2.5 text-sm">
                            <a class="link" href="{{ $guideUrl }}">
                                {{
                                    __(
                                        'pages.cms.related_links.guide',
                                    )
                                }}
                            </a>
                            <a class="link" href="{{ $packagesUrl }}">
                                {{
                                    __(
                                        'pages.cms.related_links.packages',
                                    )
                                }}
                            </a>
                            <a class="link" href="{{ $servicesUrl }}">
                                {{
                                    __(
                                        'pages.cms.related_links.services',
                                    )
                                }}
                            </a>
                            <a class="link" href="{{ $contactsUrl }}">
                                {{
                                    __(
                                        'pages.cms.related_links.contacts',
                                    )
                                }}
                            </a>
                            @foreach ($relatedPages as $relatedPage)
                                @php
                                    $relatedUrl = match ($relatedPage->slug) {
                                        'privacy' => route('localized.privacy', ['locale' => $localeCode]),
                                        'terms' => route('localized.terms', ['locale' => $localeCode]),
                                        default => route('localized.page.show', [
                                            'locale' => $localeCode,
                                            'slug' => $relatedPage->slug,
                                        ]),
                                    };
                                @endphp
                                <a class="link" href="{{ $relatedUrl }}">
                                    {{
                                        $relatedPage->getTranslation(
                                            'title',
                                            $currentLocale,
                                        )
                                    }}
                                </a>
                            @endforeach
                        </nav>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection

@extends ('layouts.app')

@section ('title',
    $page?->getTranslation('seo_title', $currentLocale) ??
        ($page?->getTranslation('title', $currentLocale) ?? __('nav.items.guide')))
@section ('description',
    $page?->getTranslation('seo_description', $currentLocale) ??
        ($page?->getTranslation('subtitle', $currentLocale) ??
            __('site.meta.default_description')))

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $documentsUrl = route('localized.documents', ['locale' => $localeCode]);
        $packagesUrl = route('localized.packages', ['locale' => $localeCode]);
        $title = $page?->getTranslation('title', $currentLocale) ?? (string) __('nav.items.guide');
        $subtitle = $page?->getTranslation('subtitle', $currentLocale) ?? '';
        $bodyHtml = $page?->getTranslation('body', $currentLocale) ?? '';

        $stepsSection = $sectionsById['steps'] ?? null;
        $budgetSection = $sectionsById['budget'] ?? null;
        $checklistSection = $sectionsById['checklist'] ?? null;
        $extraSections = array_filter(
            $sectionsById,
            static fn(string $key): bool => !in_array($key, ['steps', 'budget', 'checklist'], true),
            ARRAY_FILTER_USE_KEY,
        );
    @endphp

    {{-- 1. HERO (OPEN IMMEDIATELY, NO CONTACT WALL, PRINT BUTTON) --}}
    <section class="ln-inner-hero" data-enter aria-labelledby="guide-hero-h">
        <div class="wrap">
            <x-site.breadcrumbs :items="[['label' => __('nav.items.guide')]]" />
            <div class="ln-inner-hero__compact">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="ln-badge ln-badge--sage">{{ __('pages.guide.open_badge') }}</span>
                    <span class="t-label text-[#554E48]">{{ __('pages.guide.eyebrow') }}</span>
                </div>
                <h1 id="guide-hero-h" class="ln-inner-hero__title">{{ $title }}</h1>
                @if ($subtitle !== '')
                    <p class="ln-inner-hero__lead">{{ $subtitle }}</p>
                @endif
                <div class="btn-row ln-print-hide pt-1">
                    <button
                        type="button"
                        class="btn btn--secondary"
                        onclick="window.print()"
                        data-cta-id="guide-print"
                    >
                        {{ __('pages.guide.print_button') }}
                    </button>
                    <a
                        class="btn btn--primary"
                        href="{{ $documentsUrl }}?mode=plan#plan-form"
                        data-cta-id="guide-hero-f01"
                    >
                        {{ __('pages.guide.cta_plan') }}
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. INTRO & QUICK TOC --}}
    <section class="ln-page-section ground-surface" aria-label="{{ __('pages.guide.toc_title') }}">
        <div class="wrap">
            <div class="ln-cms-layout">
                <div class="ln-prose">
                    @if ($bodyHtml !== '')
                        {!! $bodyHtml !!}
                    @endif
                </div>

                <aside class="ln-cms-aside ln-print-hide">
                    <div class="card ln-card m-nolift">
                        <h2 class="m-0 text-base font-semibold text-[#302923]">
                            {{ __('pages.guide.toc_title') }}
                        </h2>
                        <nav class="flex flex-col gap-2 text-sm">
                            @if ($stepsSection !== null)
                                <a
                                    class="link"
                                    href="#guide-steps"
                                    >{{ $stepsSection['heading'] }}</a
                                >
                            @endif
                            @if ($budgetSection !== null)
                                <a
                                    class="link"
                                    href="#guide-budget"
                                    >{{ $budgetSection['heading'] }}</a
                                >
                            @endif
                            <a class="link" href="#guide-comparison">
                                {{ __('pages.guide.comparison_title') }}
                            </a>
                            @if ($checklistSection !== null)
                                <a
                                    class="link"
                                    href="#guide-checklist"
                                    >{{ $checklistSection['heading'] }}</a
                                >
                            @endif
                        </nav>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- 3. 7 PREPARATION STEPS --}}
    @if ($stepsSection !== null)
        <section class="ln-page-section" id="guide-steps" aria-labelledby="guide-steps-h">
            <div class="wrap">
                <div class="ln-section-head">
                    <span class="ln-badge w-fit">{{ __('pages.guide.steps_badge') }}</span>
                    <h2 id="guide-steps-h">{{ $stepsSection['heading'] }}</h2>
                </div>

                <ol class="ln-guide-steps">
                    @foreach ($stepsSection['items'] as $index => $stepText)
                        @php
                            $cleanText = preg_replace('/^\d+\.\s*/u', '', $stepText) ?? $stepText;
                        @endphp
                        <li class="card ln-card m-nolift ln-guide-step">
                            <span class="ln-step-num" dir="ltr">
                                {{
                                    str_pad(
                                        (string) ($index + 1),
                                        2,
                                        '0',
                                        STR_PAD_LEFT,
                                    )
                                }}
                            </span>
                            <p class="m-0 text-base leading-relaxed text-[#302923]">
                                {{ $cleanText }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    {{-- 4. 4 BUDGET CATEGORIES --}}
    @if ($budgetSection !== null)
        <section
            class="ln-page-section ground-surface"
            id="guide-budget"
            aria-labelledby="guide-budget-h"
        >
            <div class="wrap">
                <div class="ln-section-head">
                    <span
                        class="ln-badge ln-badge--sage w-fit"
                        >{{ __('pages.guide.budget_badge') }}</span
                    >
                    <h2 id="guide-budget-h">{{ $budgetSection['heading'] }}</h2>
                </div>

                <div class="ln-grid-2">
                    @foreach ($budgetSection['items'] as $index => $budgetItem)
                        @php
                            $parts = explode(':', $budgetItem, 2);
                            $itemTitle = count($parts) === 2 ? trim($parts[0]) : '';
                            $itemBody = count($parts) === 2 ? trim($parts[1]) : $budgetItem;
                        @endphp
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
                            @if ($itemTitle !== '')
                                <h3 class="m-0 text-lg font-semibold text-[#302923]">
                                    {{ $itemTitle }}
                                </h3>
                            @endif
                            <p class="m-0 text-base leading-relaxed text-[#554E48]">
                                {{ $itemBody }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 5. OFFER COMPARISON TABLE & CHECKLIST --}}
    <section class="ln-page-section" id="guide-comparison" aria-labelledby="guide-comparison-h">
        <div class="wrap">
            <div class="ln-section-head">
                <h2 id="guide-comparison-h">{{ __('pages.guide.comparison_title') }}</h2>
                <p>{{ __('pages.guide.comparison_lead') }}</p>
            </div>

            <div class="ln-table-wrap">
                <table class="ln-compare-table">
                    <thead>
                        <tr>
                            <th scope="col">
                                {{
                                    __(
                                        'pages.guide.comparison_col_criterion',
                                    )
                                }}
                            </th>
                            <th scope="col">
                                {{
                                    __(
                                        'pages.guide.comparison_col_check',
                                    )
                                }}
                            </th>
                            <th scope="col">
                                {{
                                    __(
                                        'pages.guide.comparison_col_ladyneli',
                                    )
                                }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (__('pages.guide.comparison_rows') as $row)
                            <tr>
                                <th scope="row">{{ $row['criterion'] }}</th>
                                <td>{{ $row['check'] }}</td>
                                <td>{{ $row['ladyneli'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($checklistSection !== null)
                <div class="card ln-card m-nolift mt-8" id="guide-checklist">
                    <h3 class="m-0 text-xl font-semibold text-[#302923]">
                        {{ $checklistSection['heading'] }}
                    </h3>
                    <ul class="ln-checklist">
                        @foreach ($checklistSection['items'] as $checkItem)
                            <li>{{ $checkItem }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @foreach ($extraSections as $extraSection)
                <div class="card ln-card m-nolift mt-6" id="guide-{{ $extraSection['id'] }}">
                    <h3 class="m-0 text-xl font-semibold text-[#302923]">
                        {{ $extraSection['heading'] }}
                    </h3>
                    <ul class="ln-checklist">
                        @foreach ($extraSection['items'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 6. NEXT STEPS CTA --}}
    <section class="ln-page-section ground-surface ln-print-hide" aria-labelledby="guide-next-h">
        <div class="wrap">
            <div class="card ln-card m-nolift">
                <h2 id="guide-next-h" class="m-0 text-2xl font-semibold text-[#302923]">
                    {{ __('pages.guide.next_title') }}
                </h2>
                <p class="m-0 max-w-2xl text-base leading-relaxed text-[#554E48]">
                    {{ __('pages.guide.next_lead') }}
                </p>
                <div class="btn-row pt-2">
                    <a
                        class="btn btn--primary"
                        href="{{ $documentsUrl }}?mode=plan#plan-form"
                        data-cta-id="guide-bottom-f01"
                    >
                        {{ __('pages.guide.cta_plan') }}
                    </a>
                    <a
                        class="btn btn--secondary"
                        href="{{ $documentsUrl }}?mode=estimate#estimate-form"
                        data-cta-id="guide-bottom-f03"
                    >
                        {{ __('pages.guide.cta_estimate') }}
                    </a>
                    <a class="link" href="{{ $packagesUrl }}">
                        {{ __('pages.guide.cta_packages') }}
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection

@extends ('layouts.app')

@section ('title', __('forms.hub.meta_title'))
@section ('description', __('forms.hub.meta_description'))

@section ('content')
    @php
        $localeCode = $currentLocale->value;
        $documentsUrl = route('localized.documents', ['locale' => $localeCode]);
        $guideUrl = route('localized.guide', ['locale' => $localeCode]);
        $leadsUrl = route('localized.leads.store', ['locale' => $localeCode]);
    @endphp

    <div x-data="documentsHub(@js($initialMode))">
        {{-- 1. HERO + SCENARIO CARDS --}}
        <section class="ln-inner-hero" data-enter aria-labelledby="documents-hero-h">
            <div class="wrap">
                <x-site.breadcrumbs :items="[['label' => __('nav.items.documents')]]" />

                <div class="ln-inner-hero__compact">
                    <p class="t-label m-0 text-[#554E48]">{{ __('forms.hub.eyebrow') }}</p>
                    <h1 id="documents-hero-h" class="ln-inner-hero__title">
                        {{ __('forms.hub.title') }}
                    </h1>
                    <p class="ln-inner-hero__lead">{{ __('forms.hub.lead') }}</p>
                </div>

                <div
                    class="ln-mode-tabs mt-8"
                    role="tablist"
                    aria-label="{{ __('forms.hub.switcher_label') }}"
                >
                    <button
                        type="button"
                        role="tab"
                        id="tab-plan"
                        aria-controls="plan-form"
                        :aria-selected="(mode === 'plan').toString()"
                        class="ln-mode-tab"
                        :class="{ 'is-active': mode === 'plan' }"
                        @click="selectMode('plan', false)"
                        data-mode-tab="plan"
                    >
                        <span class="ln-mode-tab__title">{{ __('forms.hub.tab_plan') }}</span>
                        <span class="ln-mode-tab__hint">{{ __('forms.hub.tab_plan_hint') }}</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        id="tab-check"
                        aria-controls="check-form"
                        :aria-selected="(mode === 'check').toString()"
                        class="ln-mode-tab"
                        :class="{ 'is-active': mode === 'check' }"
                        @click="selectMode('check', false)"
                        data-mode-tab="check"
                    >
                        <span class="ln-mode-tab__title">{{ __('forms.hub.tab_check') }}</span>
                        <span class="ln-mode-tab__hint">{{ __('forms.hub.tab_check_hint') }}</span>
                    </button>

                    <button
                        type="button"
                        role="tab"
                        id="tab-estimate"
                        aria-controls="estimate-form"
                        :aria-selected="(mode === 'estimate').toString()"
                        class="ln-mode-tab"
                        :class="{ 'is-active': mode === 'estimate' }"
                        @click="selectMode('estimate', false)"
                        data-mode-tab="estimate"
                    >
                        <span class="ln-mode-tab__title">{{ __('forms.hub.tab_estimate') }}</span>
                        <span
                            class="ln-mode-tab__hint"
                            >{{ __('forms.hub.tab_estimate_hint') }}</span
                        >
                    </button>
                </div>
            </div>
        </section>

        {{-- 2. ACTIVE FORM PANEL --}}
        <section class="ln-page-section ground-surface" aria-label="{{ __('forms.hub.title') }}">
            <div class="wrap">
                @if (session('lead_submitted'))
                    <div class="ln-form-status mb-6" role="status" aria-live="polite">
                        <p class="mb-1 font-semibold">{{ session('lead_submitted.title') }}</p>
                        <p class="m-0">{{ session('lead_submitted.message') }}</p>
                        @if (session('lead_submitted.external_lead_id'))
                            <p class="mt-2 mb-0 text-sm font-medium">
                                <span>{{ __('forms.common.reference_number') }}:</span>
                                <span class="ln-ltr font-mono">{{
                                    session(
                                        'lead_submitted.external_lead_id',
                                    )
                                }}</span>
                            </p>
                        @endif
                    </div>
                @endif

                <div
                    id="plan-form"
                    role="tabpanel"
                    aria-labelledby="tab-plan"
                    x-show="mode === 'plan'"
                    @if ($initialMode !== 'plan') x-cloak @endif
                >
                    @include ('pages.partials.form-f01',
                        [
                            'leadsUrl' => $leadsUrl,
                            'guideUrl' => $guideUrl,
                            'f01Config' => $f01Config
                        ])
                </div>

                <div
                    id="check-form"
                    role="tabpanel"
                    aria-labelledby="tab-check"
                    x-show="mode === 'check'"
                    @if ($initialMode !== 'check') x-cloak @endif
                >
                    @include ('pages.partials.form-f02',
                        [
                            'leadsUrl' => $leadsUrl,
                            'sourcePostTitle' => $sourcePostTitle,
                            'sourceArticle' => $sourceArticle,
                            'sourceTopic' => $sourceTopic,
                            'ctaId' => $ctaId,
                            'f02Config' => $f02Config
                        ])
                </div>

                <div
                    id="estimate-form"
                    role="tabpanel"
                    aria-labelledby="tab-estimate"
                    x-show="mode === 'estimate'"
                    @if ($initialMode !== 'estimate') x-cloak @endif
                >
                    @include ('pages.partials.form-f03',
                        [
                            'leadsUrl' => $leadsUrl,
                            'f03Config' => $f03Config
                        ])
                </div>
            </div>
        </section>

        {{-- 3. OPEN GUIDE BANNER (ZERO CONTACTS) --}}
        <section class="ln-page-section" aria-labelledby="documents-guide-h">
            <div class="wrap">
                <div
                    class="card ln-card m-nolift flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
                >
                    <div class="flex flex-col gap-1.5">
                        <h2 id="documents-guide-h" class="m-0 text-xl font-semibold text-[#302923]">
                            {{ __('forms.hub.guide_banner_title') }}
                        </h2>
                        <p class="m-0 text-base text-[#554E48]">
                            {{ __('forms.hub.guide_banner_body') }}
                        </p>
                    </div>
                    <a
                        class="btn btn--secondary shrink-0"
                        href="{{ $guideUrl }}"
                        data-cta-id="documents-open-guide"
                    >
                        {{ __('forms.hub.guide_banner_cta') }}
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection

@props ([
    'sourceTopic' => 'general',
    'idPrefix' => 'inline-f04',
    'ctaId' => 'inline-f04-submit',
    'title' => null,
    'lead' => null,
])

@php
    $localeCode = $currentLocale->value;
    $leadsUrl = route('localized.leads.store', ['locale' => $localeCode]);
@endphp

<div
    {{
        $attributes->merge([
            'class' => 'card ln-card m-nolift',
        ])
    }}
    x-data="inlineLeadForm"
>
    @if (is_string($title) && $title !== '')
        <div>
            <p class="t-label mb-1 text-[#554E48]">{{ __('forms.f04.eyebrow') }}</p>
            <h2 id="{{ $idPrefix }}-heading" class="m-0 text-2xl font-semibold text-[#302923]">
                {{ $title }}
            </h2>
            @if (is_string($lead) && $lead !== '')
                <p class="mt-2 mb-0 text-base leading-relaxed text-[#554E48]">{{ $lead }}</p>
            @endif
        </div>
    @endif

    @if (session('lead_submitted.form_id') === 'F04')
        <div class="ln-form-status" role="status" aria-live="polite">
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

    <template x-if="submitted">
        <div class="ln-form-status" role="status" aria-live="polite">
            <p class="mb-1 font-semibold">{{ __('forms.f04.done_title') }}</p>
            <p class="m-0">{{ __('forms.f04.done_body') }}</p>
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
        data-form-id="F04"
        data-error-generic="{{ __('forms.common.error_generic') }}"
        @submit.prevent="submit($event)"
        novalidate
        class="ln-form-stack"
    >
        <x-site.lead-guard :id-prefix="$idPrefix" />
        <input type="hidden" name="form_id" value="F04" />
        <input type="hidden" name="source_topic" value="{{ $sourceTopic }}" />

        <div class="ln-field">
            <label for="{{ $idPrefix }}-message">
                {{ __('forms.f04.question_label') }} <span aria-hidden="true">*</span>
            </label>
            <textarea
                id="{{ $idPrefix }}-message"
                name="message"
                rows="4"
                class="ln-textarea"
                placeholder="{{ __('forms.f04.question_placeholder') }}"
                required
            ></textarea>
            <p
                class="ln-field-error"
                x-show="fieldErrors.message"
                x-text="fieldErrors.message?.[0]"
            ></p>
        </div>

        <div class="ln-form-row-2">
            <div class="ln-field">
                <label for="{{ $idPrefix }}-channel">
                    {{ __('forms.common.channel_label') }} <span aria-hidden="true">*</span>
                </label>
                <select
                    id="{{ $idPrefix }}-channel"
                    name="contact_channel"
                    x-model="channel"
                    class="ln-select"
                    required
                >
                    <option value="">{{ __('forms.channels.placeholder') }}</option>
                    <option value="WhatsApp">{{ __('forms.channels.whatsapp') }}</option>
                    <option value="Telegram">{{ __('forms.channels.telegram') }}</option>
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
                <label for="{{ $idPrefix }}-contact">
                    {{ __('forms.common.contact_label') }} <span aria-hidden="true">*</span>
                </label>
                <input
                    id="{{ $idPrefix }}-contact"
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
            <label for="{{ $idPrefix }}-name">
                {{ __('forms.common.name_label') }}
                <span class="font-normal text-[#554E48]">({{ __('forms.common.optional') }})</span>
            </label>
            <input
                id="{{ $idPrefix }}-name"
                name="name"
                type="text"
                autocomplete="name"
                class="ln-input"
                placeholder="{{ __('forms.common.name_placeholder') }}"
            />
        </div>

        <p
            class="ln-form-status ln-form-status--error"
            role="alert"
            x-show="errorMessage"
            x-text="errorMessage"
        ></p>

        <div class="flex flex-wrap items-center gap-3 pt-1">
            <button
                type="submit"
                class="btn btn--primary"
                :disabled="submitting"
                data-cta-id="{{ $ctaId }}"
            >
                <span x-show="!submitting">{{ __('forms.f04.submit') }}</span>
                <span x-show="submitting" x-cloak>{{ __('forms.common.submitting') }}</span>
            </button>
            <p class="m-0 text-xs text-[#554E48]">{{ __('forms.common.privacy_notice') }}</p>
        </div>
    </form>
</div>

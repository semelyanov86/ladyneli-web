<div class="ln-wizard-shell" x-data="f02CheckForm(@js($f02Config))">
    <div class="card ln-card m-nolift ln-wizard-card">
        <div class="flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <p class="t-label m-0 text-[#554E48]">{{ __('forms.f02.eyebrow') }}</p>
                <span class="ln-badge">{{ __('forms.f02.no_files_badge') }}</span>
            </div>
            <h2 class="m-0 text-2xl font-semibold text-[#302923]">{{ __('forms.f02.title') }}</h2>
            <p class="m-0 text-base leading-relaxed text-[#554E48]">{{ __('forms.f02.intro') }}</p>
        </div>

        @if ($sourcePostTitle !== '')
            <div class="ln-source-banner" data-f02-source-banner>
                <p class="m-0 text-sm font-semibold text-[#302923]">
                    {{
                        __(
                            'forms.f02.source_context_title',
                        )
                    }}
                    <span>{{ $sourcePostTitle }}</span>
                    <span class="ln-badge ms-1">{{ $sourceArticle }}</span>
                </p>
                <p class="mt-1 mb-0 text-sm text-[#554E48]">
                    {{
                        __(
                            'forms.f02.source_context_note',
                        )
                    }}
                </p>
            </div>
        @endif

        <template x-if="submitted">
            <div class="ln-form-status" role="status" aria-live="polite" data-f02-done>
                <p class="mb-1 text-lg font-semibold">{{ __('forms.f02.done_title') }}</p>
                <p class="m-0">{{ __('forms.f02.done_body') }}</p>
                <p class="mt-3 mb-0 text-sm font-semibold" x-show="leadRef">
                    <span>{{ __('forms.common.reference_number') }}:</span>
                    <span class="ln-ltr font-mono" x-text="leadRef" data-lead-ref></span>
                </p>
            </div>
        </template>

        <form
            x-show="!submitted"
            method="POST"
            action="{{ $leadsUrl }}"
            data-form-id="F02"
            data-error-generic="{{ __('forms.common.error_generic') }}"
            @submit.prevent="submit($event)"
            novalidate
            class="ln-form-stack"
        >
            <x-site.lead-guard id-prefix="doc-f02" />
            <input type="hidden" name="form_id" value="F02" />
            <input type="hidden" name="source_article" value="{{ $sourceArticle }}" />
            <input
                type="hidden"
                name="source_topic"
                value="{{ $sourceTopic !== '' ? $sourceTopic : 'document-check' }}"
            />
            <input type="hidden" name="cta_id" value="{{ $ctaId }}" />

            <div class="ln-field">
                <label for="f02-question">
                    {{ __('forms.f02.question_label') }} <span aria-hidden="true">*</span>
                </label>
                <textarea
                    id="f02-question"
                    name="message"
                    rows="3"
                    x-model="message"
                    class="ln-textarea"
                    placeholder="{{ __('forms.f02.question_placeholder') }}"
                    required
                ></textarea>
                <p
                    class="ln-field-error"
                    x-show="fieldErrors.message"
                    x-text="fieldErrors.message?.[0]"
                ></p>
            </div>

            <div class="ln-field">
                <label for="f02-details">
                    {{ __('forms.f02.details_label') }}
                    <span class="font-normal text-[#554E48]"
                        >({{ __('forms.common.optional') }})</span
                    >
                </label>
                <textarea
                    id="f02-details"
                    name="details"
                    rows="3"
                    x-model="details"
                    class="ln-textarea"
                    placeholder="{{ __('forms.f02.details_placeholder') }}"
                ></textarea>
            </div>

            <div class="ln-form-row-2">
                <div class="ln-field">
                    <label for="f02-channel">
                        {{ __('forms.common.channel_label') }} <span aria-hidden="true">*</span>
                    </label>
                    <select
                        id="f02-channel"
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
                    <label for="f02-contact">
                        {{ __('forms.common.contact_label') }} <span aria-hidden="true">*</span>
                    </label>
                    <input
                        id="f02-contact"
                        name="contact_value"
                        type="text"
                        dir="ltr"
                        x-model="contactValue"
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
                <label for="f02-name">
                    {{ __('forms.common.name_label') }}
                    <span class="font-normal text-[#554E48]"
                        >({{ __('forms.common.optional') }})</span
                    >
                </label>
                <input
                    id="f02-name"
                    name="name"
                    type="text"
                    autocomplete="name"
                    x-model="name"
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
                    data-cta-id="documents-f02-submit"
                >
                    <span x-show="!submitting">{{ __('forms.f02.submit') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('forms.common.submitting') }}</span>
                </button>
                <p class="m-0 text-xs text-[#554E48]">{{ __('forms.common.privacy_notice') }}</p>
            </div>
        </form>
    </div>
</div>

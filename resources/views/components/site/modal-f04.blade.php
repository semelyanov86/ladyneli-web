@php
    $localeCode = $currentLocale->value;
@endphp

<div
    x-data="leadModal"
    x-show="open"
    x-cloak
    @keydown.escape.window="if (open) close();"
    class="ln-modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-f04-title"
>
    <div class="ln-modal-panel" @click.outside="close()">
        <div class="mb-4 flex items-start justify-between gap-4">
            <div>
                <p class="t-label mb-1 text-[#706963]">{{ __('forms.f04.eyebrow') }}</p>
                <h2 id="modal-f04-title" class="text-2xl font-semibold text-[#302923]">
                    {{ __('forms.f04.title') }}
                </h2>
            </div>
            <button
                type="button"
                class="ln-icon-btn shrink-0"
                @click="close()"
                aria-label="{{ __('site.actions.close') }}"
            >
                <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true">
                    <path d="M4 4l10 10M14 4L4 14" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        <p class="mb-5 text-base text-[#302923]">{{ __('forms.f04.intro') }}</p>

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
            action="{{ route('localized.leads.store', ['locale' => $localeCode]) }}"
            data-form-id="F04"
            data-error-generic="{{ __('forms.common.error_generic') }}"
            @submit.prevent="submit($event)"
            novalidate
            class="ln-form-stack"
        >
            <x-site.lead-guard id-prefix="modal-f04" />
            <input type="hidden" name="form_id" value="F04" />
            <input type="hidden" name="source_topic" :value="topic" />
            <input type="hidden" name="source_article" :value="article" />
            <input type="hidden" name="cta_id" :value="ctaId" />

            <div class="ln-field">
                <label for="f04-message"> {{ __('forms.f04.question_label') }} </label>
                <textarea
                    id="f04-message"
                    name="message"
                    x-ref="firstField"
                    rows="3"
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
                    <label for="f04-channel">
                        {{ __('forms.common.channel_label') }} <span aria-hidden="true">*</span>
                    </label>
                    <select
                        id="f04-channel"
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
                    <label for="f04-contact">
                        {{ __('forms.common.contact_label') }} <span aria-hidden="true">*</span>
                    </label>
                    <input
                        id="f04-contact"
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
                <label for="f04-name">
                    {{ __('forms.common.name_label') }}
                    <span class="font-normal text-[#706963]"
                        >({{ __('forms.common.optional') }})</span
                    >
                </label>
                <input
                    id="f04-name"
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
                <button type="submit" class="btn btn--primary" :disabled="submitting">
                    <span x-show="!submitting">{{ __('forms.f04.submit') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('forms.common.submitting') }}</span>
                </button>
                <p class="m-0 text-xs text-[#706963]">{{ __('forms.common.privacy_notice') }}</p>
            </div>
        </form>
    </div>
</div>

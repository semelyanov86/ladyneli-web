<div x-data="f03EstimateWizard(@js($f03Config))">
    <div class="ln-builder-layout">
        <div class="card ln-card m-nolift">
            <div class="flex flex-col gap-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="t-label m-0 text-[#554E48]">{{ __('forms.f03.eyebrow') }}</p>
                    <span
                        class="ln-badge"
                        x-text="@js(__('forms.f03.step_indicator')).replace(':current', String(step))"
                    ></span>
                </div>
                <h2 class="m-0 text-2xl font-semibold text-[#302923]">
                    {{ __('forms.f03.title') }}
                </h2>
                <p class="m-0 text-base leading-relaxed text-[#554E48]">{{ __('forms.f03.intro') }}</p>
            </div>

            <template x-if="submitted">
                <div class="ln-form-status" role="status" aria-live="polite" data-f03-done>
                    <p class="mb-1 text-lg font-semibold">{{ __('forms.f03.done_title') }}</p>
                    <p class="m-0">{{ __('forms.f03.done_body') }}</p>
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
                data-form-id="F03"
                data-error-generic="{{ __('forms.common.error_generic') }}"
                @submit.prevent="submit($event)"
                novalidate
                class="ln-form-stack"
            >
                <x-site.lead-guard id-prefix="doc-f03" />
                <input type="hidden" name="form_id" value="F03" />
                <input type="hidden" name="source_article" :value="sourceArticle" />
                <input type="hidden" name="source_topic" :value="sourceTopic" />
                <input type="hidden" name="cta_id" :value="ctaId" />

                {{-- Step 1: City, Package, Guests, Add-ons --}}
                <div class="ln-form-stack" x-show="step === 1">
                    <div class="ln-form-row-2">
                        <div class="ln-field">
                            <label for="f03-city">{{ __('forms.f03.city_label') }}</label>
                            <select
                                id="f03-city"
                                name="city"
                                x-model="selectedCity"
                                @change="onCityChange()"
                                class="ln-select"
                            >
                                <option value="">{{ __('forms.f03.city_undecided') }}</option>
                                <template x-for="city in cities" :key="city.slug">
                                    <option :value="city.slug" x-text="city.name"></option>
                                </template>
                            </select>
                        </div>

                        <div class="ln-field">
                            <label for="f03-guests">{{ __('forms.f03.guests_label') }}</label>
                            <select
                                id="f03-guests"
                                name="guests"
                                x-model="guests"
                                class="ln-select"
                            >
                                <option value="">{{ __('forms.f03.guests_undecided') }}</option>
                                <option value="couple_only">
                                    {{ __('forms.f03.guests.couple_only') }}
                                </option>
                                <option value="up_to_10">
                                    {{ __('forms.f03.guests.up_to_10') }}
                                </option>
                                <option value="more_than_10">
                                    {{
                                        __(
                                            'forms.f03.guests.more_than_10',
                                        )
                                    }}
                                </option>
                                <option value="unknown">
                                    {{ __('forms.f03.guests.unknown') }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="ln-field">
                        <label for="f03-package">{{ __('forms.f03.package_label') }}</label>
                        <select
                            id="f03-package"
                            name="package_slug"
                            x-model="selectedPackageSlug"
                            class="ln-select"
                        >
                            <option value="">{{ __('forms.f03.package_undecided') }}</option>
                            <template x-for="pkg in filteredPackages" :key="pkg.slug">
                                <option
                                    :value="pkg.slug"
                                    x-text="pkg.title + ' (' + pkg.city_name + ') — ' + (pkg.price_is_from ? @js(__('forms.f03.estimate_from_prefix')) + ' ' : '') + formatEur(pkg.price_eur)"
                                ></option>
                            </template>
                        </select>
                    </div>

                    <div class="flex flex-col gap-2 pt-2">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <p class="m-0 text-sm font-semibold text-[#302923]">
                                {{ __('forms.f03.addons_label') }}
                            </p>
                            <button
                                type="button"
                                class="link cursor-pointer border-0 bg-transparent p-0 text-xs"
                                x-show="
                                    selectedCity ||
                                    selectedPackageSlug ||
                                    selectedAddons.length > 0 ||
                                    guests
                                "
                                @click="resetScenario()"
                            >
                                {{ __('forms.common.reset') }}
                            </button>
                        </div>
                        <p class="m-0 text-sm text-[#554E48]">{{ __('forms.f03.addons_hint') }}</p>

                        <div class="ln-f03-addons-grid">
                            <template x-for="addon in filteredAddons" :key="addon.slug">
                                <button
                                    type="button"
                                    class="ln-f03-addon-item"
                                    :aria-pressed="isAddonSelected(addon.slug).toString()"
                                    @click="toggleAddon(addon.slug)"
                                    :data-f03-addon="addon.slug"
                                >
                                    <span class="min-w-0 text-start">
                                        <span
                                            class="block text-xs text-[#554E48]"
                                            x-text="addon.category_label"
                                        ></span>
                                        <span
                                            class="block text-sm font-medium text-[#302923]"
                                            x-text="addon.title"
                                        ></span>
                                    </span>
                                    <span
                                        class="ln-ltr shrink-0 text-sm font-semibold text-[#984830]"
                                    >
                                        <span x-show="addon.price_is_from"
                                            >{{
                                                __(
                                                    'forms.f03.estimate_from_prefix',
                                                )
                                            }}
                                        </span>
                                        <span x-text="formatEur(addon.price_eur)"></span>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <button
                            type="button"
                            class="btn btn--primary"
                            @click="goToStep(2)"
                            data-f03-next
                        >
                            {{ __('forms.f03.next_to_contact') }}
                        </button>
                    </div>
                </div>

                {{-- Step 2: Period, Wishes & Contact --}}
                <div class="ln-form-stack" x-show="step === 2" x-cloak>
                    <div class="ln-source-banner flex flex-wrap items-center justify-between gap-3">
                        <div class="text-sm text-[#302923]">
                            <p class="m-0 font-semibold">{{ __('forms.f03.summary_title') }}</p>
                            <p class="mt-1 mb-0 text-[#554E48]">
                                <span
                                    x-text="selectedPackage ? selectedPackage.title : @js(__('forms.f03.no_package_selected'))"
                                ></span>
                                <span x-show="selectedAddonObjects.length > 0">
                                    · {{ __('forms.f03.selected_addons_count') }}
                                    <strong x-text="selectedAddonObjects.length"></strong>
                                </span>
                            </p>
                        </div>
                        <button
                            type="button"
                            class="btn btn--secondary ln-review-edit-btn"
                            @click="goToStep(1)"
                            data-f03-back
                        >
                            {{ __('forms.f03.change_scenario') }}
                        </button>
                    </div>

                    <div class="ln-field">
                        <label for="f03-period">{{ __('forms.f03.period_label') }}</label>
                        <select
                            id="f03-period"
                            name="desired_date_note"
                            x-model="period"
                            class="ln-select"
                        >
                            <option value="">{{ __('forms.f03.period_undecided') }}</option>
                            <option value="flexible">{{ __('forms.f03.periods.flexible') }}</option>
                            <option value="soon">{{ __('forms.f03.periods.soon') }}</option>
                            <option value="approx_month">
                                {{
                                    __(
                                        'forms.f03.periods.approx_month',
                                    )
                                }}
                            </option>
                            <option value="later">{{ __('forms.f03.periods.later') }}</option>
                        </select>
                    </div>

                    <div class="ln-form-row-2">
                        <div class="ln-field">
                            <label for="f03-channel">
                                {{ __('forms.common.channel_label') }}
                                <span aria-hidden="true">*</span>
                            </label>
                            <select
                                id="f03-channel"
                                name="contact_channel"
                                x-model="channel"
                                class="ln-select"
                                required
                            >
                                <option value="">{{ __('forms.channels.placeholder') }}</option>
                                <option value="WhatsApp">
                                    {{ __('forms.channels.whatsapp') }}
                                </option>
                                <option value="Telegram">
                                    {{ __('forms.channels.telegram') }}
                                </option>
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
                            <label for="f03-contact">
                                {{ __('forms.common.contact_label') }}
                                <span aria-hidden="true">*</span>
                            </label>
                            <input
                                id="f03-contact"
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
                        <label for="f03-name">
                            {{ __('forms.common.name_label') }}
                            <span class="font-normal text-[#554E48]"
                                >({{ __('forms.common.optional') }})</span
                            >
                        </label>
                        <input
                            id="f03-name"
                            name="name"
                            type="text"
                            autocomplete="name"
                            x-model="name"
                            class="ln-input"
                            placeholder="{{ __('forms.common.name_placeholder') }}"
                        />
                    </div>

                    <div class="ln-field">
                        <label for="f03-wishes">
                            {{ __('forms.f03.wishes_label') }}
                            <span class="font-normal text-[#554E48]"
                                >({{ __('forms.common.optional') }})</span
                            >
                        </label>
                        <textarea
                            id="f03-wishes"
                            name="message"
                            rows="3"
                            x-model="wishes"
                            class="ln-textarea"
                            placeholder="{{ __('forms.f03.wishes_placeholder') }}"
                        ></textarea>
                    </div>

                    <p
                        class="ln-form-status ln-form-status--error"
                        role="alert"
                        x-show="errorMessage"
                        x-text="errorMessage"
                    ></p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <button type="button" class="btn btn--secondary" @click="goToStep(1)">
                            {{ __('forms.common.back') }}
                        </button>
                        <button
                            type="submit"
                            class="btn btn--primary"
                            :disabled="submitting"
                            data-cta-id="documents-f03-submit"
                        >
                            <span x-show="!submitting">{{ __('forms.f03.submit') }}</span>
                            <span
                                x-show="submitting"
                                x-cloak
                                >{{ __('forms.common.submitting') }}</span
                            >
                        </button>
                    </div>
                    <p class="m-0 text-xs text-[#554E48]">{{ __('forms.common.privacy_notice') }}</p>
                </div>
            </form>
        </div>

        {{-- Live EUR Estimate Aside --}}
        <aside class="ln-builder-aside" aria-live="polite" data-f03-estimate-box>
            <div class="card ln-card m-nolift ln-builder-summary">
                <h3 class="m-0 text-lg font-semibold text-[#302923]">
                    {{ __('forms.f03.estimate_box_title') }}
                </h3>

                <template x-if="!selectedPackage && selectedAddonObjects.length === 0">
                    <p class="m-0 text-sm text-[#554E48]">{{ __('forms.f03.estimate_empty') }}</p>
                </template>

                <template x-if="selectedPackage || selectedAddonObjects.length > 0">
                    <div class="flex flex-col gap-3">
                        <div
                            class="flex items-baseline justify-between gap-3 border-b border-[#EEE6D8] pb-2 text-sm"
                        >
                            <span class="text-[#554E48]">{{
                                __(
                                    'forms.f03.estimate_base_label',
                                )
                            }}</span>
                            <strong class="ln-ltr text-[#302923]">
                                <span x-show="selectedPackage && selectedPackage.price_is_from"
                                    >{{
                                        __(
                                            'forms.f03.estimate_from_prefix',
                                        )
                                    }}
                                </span>
                                <span x-text="selectedPackage ? formattedBasePrice : '0 €'"></span>
                            </strong>
                        </div>

                        <div
                            x-show="selectedAddonObjects.length > 0"
                            class="flex flex-col gap-2 border-b border-[#EEE6D8] pb-2"
                        >
                            <p class="m-0 text-xs font-semibold tracking-wide text-[#554E48] uppercase">
                                {{
                                    __(
                                        'forms.f03.estimate_addons_label',
                                    )
                                }}
                            </p>
                            <ul class="ln-builder-selected-list">
                                <template x-for="addon in selectedAddonObjects" :key="addon.slug">
                                    <li>
                                        <span
                                            class="min-w-0 text-xs font-medium text-[#302923]"
                                            x-text="addon.title"
                                        ></span>
                                        <span
                                            class="ln-ltr shrink-0 text-xs font-semibold text-[#984830]"
                                        >
                                            <span x-show="addon.price_is_from"
                                                >{{
                                                    __(
                                                        'forms.f03.estimate_from_prefix',
                                                    )
                                                }}
                                            </span>
                                            <span x-text="formatEur(addon.price_eur)"></span>
                                        </span>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <div class="flex items-baseline justify-between gap-3">
                            <span class="text-sm font-semibold text-[#302923]">
                                {{
                                    __(
                                        'forms.f03.estimate_total_label',
                                    )
                                }}
                            </span>
                            <span class="ln-ltr text-2xl font-bold text-[#984830]" data-f03-total>
                                <span x-show="hasVariablePrice"
                                    >{{
                                        __(
                                            'forms.f03.estimate_from_prefix',
                                        )
                                    }}
                                </span>
                                <span x-text="formattedTotalEur"></span>
                            </span>
                        </div>

                        <p
                            class="ln-badge m-0 w-full text-xs leading-snug"
                            x-show="hasVariablePrice"
                            x-cloak
                        >
                            {{
                                __(
                                    'forms.f03.estimate_variable_note',
                                )
                            }}
                        </p>
                    </div>
                </template>

                <p class="m-0 border-t border-[#EEE6D8] pt-3 text-xs leading-relaxed text-[#554E48]">
                    {{
                        __(
                            'forms.f03.estimate_disclaimer',
                        )
                    }}
                </p>
            </div>
        </aside>
    </div>
</div>

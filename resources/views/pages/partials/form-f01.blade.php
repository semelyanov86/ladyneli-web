<div class="ln-wizard-shell" x-data="f01Wizard(@js($f01Config))">
    <div class="card ln-card m-nolift ln-wizard-card">
        <div class="flex flex-col gap-2">
            <p class="t-label m-0 text-[#554E48]">{{ __('forms.f01.eyebrow') }}</p>
            <h2 class="m-0 text-2xl font-semibold text-[#302923]">{{ __('forms.f01.title') }}</h2>
            <p class="m-0 text-base leading-relaxed text-[#554E48]">{{ __('forms.f01.intro') }}</p>
        </div>

        <template x-if="submitted">
            <div class="ln-form-status" role="status" aria-live="polite" data-f01-done>
                <p class="mb-1 text-lg font-semibold">{{ __('forms.f01.done_title') }}</p>
                <p class="m-0">{{ __('forms.f01.done_body') }}</p>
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
            data-form-id="F01"
            data-error-generic="{{ __('forms.common.error_generic') }}"
            @submit.prevent="submit($event)"
            novalidate
            class="ln-form-stack"
        >
            <x-site.lead-guard id-prefix="doc-f01" />
            <input type="hidden" name="form_id" value="F01" />
            <input type="hidden" name="source_article" :value="sourceArticle" />
            <input type="hidden" name="source_topic" :value="sourceTopic" />
            <input type="hidden" name="cta_id" :value="ctaId" />

            {{-- Progress bar --}}
            <div class="ln-progress-block">
                <div
                    class="flex items-center justify-between gap-2 text-sm font-medium text-[#554E48]"
                >
                    <span x-text="progressText" aria-live="polite" data-f01-progress></span>
                    <span
                        class="ln-ltr font-semibold text-[#984830]"
                        x-text="progressPercent + '%'"
                    ></span>
                </div>
                <div
                    class="ln-progress-track"
                    role="progressbar"
                    aria-label="{{ __('forms.f01.progress_label') }}"
                    aria-valuemin="1"
                    :aria-valuemax="totalQuestions"
                    :aria-valuenow="currentQuestionNumber"
                >
                    <div class="ln-progress-fill" :style="'width: ' + progressPercent + '%'"></div>
                </div>
            </div>

            {{-- STEP 1: Partner 1 Citizenship & Residence --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'p1_identity'">
                <p class="ln-badge w-fit">{{ __('forms.f01.people.p1') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{
                        __(
                            'forms.f01.questions.citizenship',
                        )
                    }}
                </h3>
                <div class="ln-form-row-2">
                    <div class="ln-field">
                        <label for="f01-p1-citizenship">
                            {{
                                __(
                                    'forms.f01.labels.citizenship1',
                                )
                            }} <span aria-hidden="true">*</span>
                        </label>
                        <input
                            id="f01-p1-citizenship"
                            name="partner1_citizenship"
                            type="text"
                            x-model="answers.partner1_citizenship"
                            class="ln-input"
                            placeholder="{{ __('forms.f01.citizenship_placeholder') }}"
                            @keydown.enter.prevent="goNext()"
                            required
                        />
                    </div>
                    <div class="ln-field">
                        <label for="f01-p1-residence">
                            {{ __('forms.f01.residence_label') }}
                            <span class="font-normal text-[#554E48]"
                                >({{ __('forms.common.optional') }})</span
                            >
                        </label>
                        <input
                            id="f01-p1-residence"
                            type="text"
                            x-model="answers.partner1_residence"
                            class="ln-input"
                            placeholder="{{ __('forms.f01.residence_placeholder') }}"
                            @keydown.enter.prevent="goNext()"
                        />
                    </div>
                </div>
            </div>

            {{-- STEP 2: Partner 1 Previous Marriage --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'p1_marriage'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.p1') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{ __('forms.f01.questions.marriage') }}
                </h3>
                <div class="ln-choice-grid">
                    <button
                        type="button"
                        class="ln-choice-btn"
                        :aria-pressed="(answers.partner1_previous_marriage === 'no').toString()"
                        @click="chooseOption('partner1_previous_marriage', 'no')"
                        data-f01-choice="p1_marriage:no"
                    >
                        {{ __('forms.f01.answers.no') }}
                    </button>
                    <button
                        type="button"
                        class="ln-choice-btn"
                        :aria-pressed="(answers.partner1_previous_marriage === 'yes').toString()"
                        @click="chooseOption('partner1_previous_marriage', 'yes')"
                        data-f01-choice="p1_marriage:yes"
                    >
                        {{ __('forms.f01.answers.yes') }}
                    </button>
                </div>
            </div>

            {{-- STEP 3 (Conditional): Partner 1 How previous marriage ended --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'p1_marriage_end'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.p1') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{
                        __(
                            'forms.f01.questions.marriage_end',
                        )
                    }}
                </h3>
                <div class="ln-choice-grid">
                    <button
                        type="button"
                        class="ln-choice-btn"
                        :aria-pressed="(answers.partner1_marriage_end === 'divorce').toString()"
                        @click="chooseOption('partner1_marriage_end', 'divorce')"
                        data-f01-choice="p1_marriage_end:divorce"
                    >
                        {{ __('forms.f01.answers.divorce') }}
                    </button>
                    <button
                        type="button"
                        class="ln-choice-btn"
                        :aria-pressed="(answers.partner1_marriage_end === 'death').toString()"
                        @click="chooseOption('partner1_marriage_end', 'death')"
                        data-f01-choice="p1_marriage_end:death"
                    >
                        {{ __('forms.f01.answers.death') }}
                    </button>
                </div>
            </div>

            {{-- STEP 4: Partner 1 Stay Basis --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'p1_stay'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.p1') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{ __('forms.f01.questions.stay') }}
                </h3>
                <div class="ln-choice-grid">
                    @foreach (['georgian', 'visa_free', 'visa', 'permit'] as $stayKey)
                        <button
                            type="button"
                            class="ln-choice-btn"
                            :aria-pressed="(answers.partner1_stay === '{{ $stayKey }}').toString()"
                            @click="chooseOption('partner1_stay', '{{ $stayKey }}')"
                            data-f01-choice="p1_stay:{{ $stayKey }}"
                        >
                            {{
                                __(
                                    'forms.f01.answers.' . $stayKey,
                                )
                            }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- STEP 5: Partner 2 Citizenship & Residence --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'p2_identity'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.p2') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{
                        __(
                            'forms.f01.questions.citizenship',
                        )
                    }}
                </h3>
                <div class="ln-form-row-2">
                    <div class="ln-field">
                        <label for="f01-p2-citizenship">
                            {{
                                __(
                                    'forms.f01.labels.citizenship2',
                                )
                            }} <span aria-hidden="true">*</span>
                        </label>
                        <input
                            id="f01-p2-citizenship"
                            name="partner2_citizenship"
                            type="text"
                            x-model="answers.partner2_citizenship"
                            class="ln-input"
                            placeholder="{{ __('forms.f01.citizenship_placeholder') }}"
                            @keydown.enter.prevent="goNext()"
                            required
                        />
                    </div>
                    <div class="ln-field">
                        <label for="f01-p2-residence">
                            {{ __('forms.f01.residence_label') }}
                            <span class="font-normal text-[#554E48]"
                                >({{ __('forms.common.optional') }})</span
                            >
                        </label>
                        <input
                            id="f01-p2-residence"
                            type="text"
                            x-model="answers.partner2_residence"
                            class="ln-input"
                            placeholder="{{ __('forms.f01.residence_placeholder') }}"
                            @keydown.enter.prevent="goNext()"
                        />
                    </div>
                </div>
            </div>

            {{-- STEP 6: Partner 2 Previous Marriage --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'p2_marriage'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.p2') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{ __('forms.f01.questions.marriage') }}
                </h3>
                <div class="ln-choice-grid">
                    <button
                        type="button"
                        class="ln-choice-btn"
                        :aria-pressed="(answers.partner2_previous_marriage === 'no').toString()"
                        @click="chooseOption('partner2_previous_marriage', 'no')"
                        data-f01-choice="p2_marriage:no"
                    >
                        {{ __('forms.f01.answers.no') }}
                    </button>
                    <button
                        type="button"
                        class="ln-choice-btn"
                        :aria-pressed="(answers.partner2_previous_marriage === 'yes').toString()"
                        @click="chooseOption('partner2_previous_marriage', 'yes')"
                        data-f01-choice="p2_marriage:yes"
                    >
                        {{ __('forms.f01.answers.yes') }}
                    </button>
                </div>
            </div>

            {{-- STEP 7 (Conditional): Partner 2 How previous marriage ended --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'p2_marriage_end'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.p2') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{
                        __(
                            'forms.f01.questions.marriage_end',
                        )
                    }}
                </h3>
                <div class="ln-choice-grid">
                    <button
                        type="button"
                        class="ln-choice-btn"
                        :aria-pressed="(answers.partner2_marriage_end === 'divorce').toString()"
                        @click="chooseOption('partner2_marriage_end', 'divorce')"
                        data-f01-choice="p2_marriage_end:divorce"
                    >
                        {{ __('forms.f01.answers.divorce') }}
                    </button>
                    <button
                        type="button"
                        class="ln-choice-btn"
                        :aria-pressed="(answers.partner2_marriage_end === 'death').toString()"
                        @click="chooseOption('partner2_marriage_end', 'death')"
                        data-f01-choice="p2_marriage_end:death"
                    >
                        {{ __('forms.f01.answers.death') }}
                    </button>
                </div>
            </div>

            {{-- STEP 8: Partner 2 Stay Basis --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'p2_stay'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.p2') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{ __('forms.f01.questions.stay') }}
                </h3>
                <div class="ln-choice-grid">
                    @foreach (['georgian', 'visa_free', 'visa', 'permit'] as $stayKey)
                        <button
                            type="button"
                            class="ln-choice-btn"
                            :aria-pressed="(answers.partner2_stay === '{{ $stayKey }}').toString()"
                            @click="chooseOption('partner2_stay', '{{ $stayKey }}')"
                            data-f01-choice="p2_stay:{{ $stayKey }}"
                        >
                            {{
                                __(
                                    'forms.f01.answers.' . $stayKey,
                                )
                            }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- STEP 9: Legalization Country --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'legalization'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.couple') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{
                        __(
                            'forms.f01.questions.legalization_country',
                        )
                    }}
                </h3>
                <div class="flex flex-wrap gap-2">
                    @foreach (['israel', 'germany', 'usa', 'eu', 'georgia'] as $suggestionKey)
                        @php $suggestionText = __('forms.f01.legalization_suggestions.' . $suggestionKey); @endphp
                        <button
                            type="button"
                            class="ln-topic-chip"
                            :aria-pressed="(answers.legalization_country === @js($suggestionText)).toString()"
                            @click="answers.legalization_country = @js($suggestionText); stepError = '';"
                        >
                            {{ $suggestionText }}
                        </button>
                    @endforeach
                </div>
                <div class="ln-field">
                    <label for="f01-legalization">
                        {{
                            __(
                                'forms.f01.labels.legalization_country',
                            )
                        }} <span aria-hidden="true">*</span>
                    </label>
                    <input
                        id="f01-legalization"
                        name="legalization_country"
                        type="text"
                        x-model="answers.legalization_country"
                        class="ln-input"
                        placeholder="{{ __('forms.f01.legalization_placeholder') }}"
                        @keydown.enter.prevent="goNext()"
                        required
                    />
                </div>
            </div>

            {{-- STEP 10: Preferred City --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'city'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.couple') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{ __('forms.f01.questions.city') }}
                </h3>
                <div class="ln-choice-grid">
                    @foreach ([
                            'Tbilisi' => __('nav.cities.tbilisi'),
                            'Batumi' => __('nav.cities.batumi'),
                            'Kutaisi' => __('nav.cities.kutaisi'),
                            'Undecided' => __('forms.f03.city_undecided')
                        ]
                        as $cityVal => $cityLabel)
                        <button
                            type="button"
                            class="ln-choice-btn"
                            :aria-pressed="(answers.city === '{{ $cityVal }}').toString()"
                            @click="chooseOption('city', '{{ $cityVal }}')"
                            data-f01-choice="city:{{ $cityVal }}"
                        >
                            {{ $cityLabel }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- STEP 11: Preferred Date (Exact / Range / Flexible) --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'date'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.couple') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{
                        __(
                            'forms.f01.questions.preferred_date',
                        )
                    }}
                </h3>
                <p class="m-0 text-sm text-[#554E48]">{{ __('forms.f01.date_note') }}</p>

                <div class="ln-filter-pills">
                    @foreach (['exact', 'range', 'flexible'] as $dateModeKey)
                        <button
                            type="button"
                            class="ln-filter-pill"
                            :aria-pressed="(answers.date_mode === '{{ $dateModeKey }}').toString()"
                            @click="answers.date_mode = '{{ $dateModeKey }}'; stepError = '';"
                            data-f01-date-mode="{{ $dateModeKey }}"
                        >
                            {{
                                __(
                                    'forms.f01.date_modes.' . $dateModeKey,
                                )
                            }}
                        </button>
                    @endforeach
                </div>

                <div class="ln-field" x-show="answers.date_mode === 'exact'">
                    <label for="f01-desired-date">{{ __('forms.f01.date_label') }}</label>
                    <input
                        id="f01-desired-date"
                        name="desired_date"
                        type="date"
                        dir="ltr"
                        x-model="answers.desired_date"
                        class="ln-input"
                    />
                </div>

                <div class="ln-form-row-2" x-show="answers.date_mode === 'range'" x-cloak>
                    <div class="ln-field">
                        <label for="f01-date-start">{{ __('forms.f01.date_start') }}</label>
                        <input
                            id="f01-date-start"
                            type="date"
                            dir="ltr"
                            x-model="answers.desired_date"
                            class="ln-input"
                        />
                    </div>
                    <div class="ln-field">
                        <label for="f01-date-end">{{ __('forms.f01.date_end') }}</label>
                        <input
                            id="f01-date-end"
                            name="desired_date_end"
                            type="date"
                            dir="ltr"
                            :min="answers.desired_date || undefined"
                            x-model="answers.desired_date_end"
                            class="ln-input"
                        />
                    </div>
                </div>

                <div class="ln-field" x-show="answers.date_mode === 'flexible'">
                    <label for="f01-date-note">
                        {{
                            __(
                                'forms.f01.date_modes.flexible',
                            )
                        }}
                        <span class="font-normal text-[#554E48]"
                            >({{ __('forms.common.optional') }})</span
                        >
                    </label>
                    <input
                        id="f01-date-note"
                        name="desired_date_note"
                        type="text"
                        x-model="answers.desired_date_note"
                        class="ln-input"
                        placeholder="{{ __('forms.f01.date_flexible_placeholder') }}"
                    />
                </div>
            </div>

            {{-- STEP 12: Contact details --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'contact'" x-cloak>
                <p class="ln-badge w-fit">{{ __('forms.f01.people.contact') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{ __('forms.f01.questions.contact') }}
                </h3>

                <div class="ln-form-row-2">
                    <div class="ln-field">
                        <label for="f01-channel">
                            {{ __('forms.common.channel_label') }} <span aria-hidden="true">*</span>
                        </label>
                        <select
                            id="f01-channel"
                            name="contact_channel"
                            x-model="answers.contact_channel"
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
                    </div>

                    <div class="ln-field">
                        <label for="f01-contact">
                            {{ __('forms.common.contact_label') }} <span aria-hidden="true">*</span>
                        </label>
                        <input
                            id="f01-contact"
                            name="contact_value"
                            type="text"
                            dir="ltr"
                            x-model="answers.contact_value"
                            class="ln-input"
                            :placeholder="contactPlaceholder"
                            required
                        />
                        <p class="m-0 text-xs text-[#554E48]" x-text="contactHint"></p>
                    </div>
                </div>

                <div class="ln-form-row-2">
                    <div class="ln-field">
                        <label for="f01-name">
                            {{ __('forms.common.name_label') }}
                            <span class="font-normal text-[#554E48]"
                                >({{ __('forms.common.optional') }})</span
                            >
                        </label>
                        <input
                            id="f01-name"
                            name="name"
                            type="text"
                            autocomplete="name"
                            x-model="answers.name"
                            class="ln-input"
                            placeholder="{{ __('forms.common.name_placeholder') }}"
                        />
                    </div>
                    <div class="ln-field">
                        <label for="f01-comment">
                            {{ __('forms.common.comment_label') }}
                            <span class="font-normal text-[#554E48]"
                                >({{ __('forms.common.optional') }})</span
                            >
                        </label>
                        <input
                            id="f01-comment"
                            name="message"
                            type="text"
                            x-model="answers.message"
                            class="ln-input"
                            placeholder="{{ __('forms.common.comment_placeholder') }}"
                        />
                    </div>
                </div>
            </div>

            {{-- STEP 13: Review Screen --}}
            <div class="ln-wizard-step" x-show="currentStepId === 'review'" x-cloak data-f01-review>
                <p class="ln-badge ln-badge--sage w-fit">{{ __('forms.f01.people.review') }}</p>
                <h3 class="m-0 text-xl font-semibold text-[#302923]">
                    {{ __('forms.f01.review_title') }}
                </h3>
                <p class="m-0 text-sm text-[#554E48]">{{ __('forms.f01.review_intro') }}</p>

                <dl class="ln-review-list">
                    <template x-for="item in reviewItems" :key="item.stepId">
                        <div class="ln-review-row">
                            <div class="min-w-0">
                                <dt x-text="item.label"></dt>
                                <dd x-text="item.value"></dd>
                            </div>
                            <button
                                type="button"
                                class="btn btn--secondary ln-review-edit-btn shrink-0"
                                @click="editStep(item.stepId)"
                                :data-f01-edit="item.stepId"
                            >
                                {{ __('forms.common.edit') }}
                            </button>
                        </div>
                    </template>
                </dl>

                <p
                    class="ln-form-status ln-form-status--error"
                    role="alert"
                    x-show="errorMessage"
                    x-text="errorMessage"
                ></p>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <button
                        type="submit"
                        class="btn btn--primary"
                        :disabled="submitting"
                        data-cta-id="documents-f01-submit"
                    >
                        <span x-show="!submitting">{{ __('forms.f01.submit') }}</span>
                        <span x-show="submitting" x-cloak>{{ __('forms.common.submitting') }}</span>
                    </button>
                    <p class="m-0 text-xs text-[#554E48]">{{ __('forms.common.privacy_notice') }}</p>
                </div>
            </div>

            {{-- Step validation error --}}
            <p class="ln-field-error" role="alert" x-show="stepError" x-text="stepError"></p>

            {{-- Navigation buttons --}}
            <div class="ln-wizard-nav" x-show="currentStepId !== 'review'">
                <button
                    type="button"
                    class="btn btn--secondary"
                    x-show="canGoBack || returnToReview"
                    @click="goBack()"
                    data-f01-back
                >
                    {{ __('forms.common.back') }}
                </button>
                <button type="button" class="btn btn--primary" @click="goNext()" data-f01-next>
                    <span x-show="!returnToReview">{{ __('forms.common.next') }}</span>
                    <span
                        x-show="returnToReview"
                        x-cloak
                        >{{ __('forms.f01.return_to_review') }}</span
                    >
                </button>
            </div>
        </form>

        <div class="border-t border-[#EEE6D8] pt-4">
            <a class="link text-sm" href="{{ $guideUrl }}" data-cta-id="f01-open-guide">
                {{ __('forms.f01.guide_link') }}
            </a>
        </div>
    </div>
</div>

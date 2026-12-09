import { setSourceContext } from './attribution.js';
import { submitLeadForm, validateContactForChannel } from './lead-form.js';

const MODE_HASH_MAP = {
    plan: '#plan-form',
    check: '#check-form',
    estimate: '#estimate-form',
};

const HASH_MODE_MAP = {
    '#plan-form': 'plan',
    '#check-form': 'check',
    '#estimate-form': 'estimate',
};

function formatEurAmount(amount) {
    const rounded = Math.round(Number(amount || 0));

    return `${String(rounded).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00A0')}\u00A0€`;
}

export function registerFormsHubComponents(Alpine) {
    Alpine.data('documentsHub', (initialMode = 'plan') => ({
        mode: ['plan', 'check', 'estimate'].includes(initialMode) ? initialMode : 'plan',
        init() {
            const hashMode = HASH_MODE_MAP[window.location.hash];

            if (hashMode) {
                this.mode = hashMode;
            }

            window.addEventListener('hashchange', () => {
                const updated = HASH_MODE_MAP[window.location.hash];

                if (updated) {
                    this.mode = updated;
                }
            });
        },
        selectMode(nextMode, scrollToPanel = false) {
            if (!['plan', 'check', 'estimate'].includes(nextMode)) {
                return;
            }

            this.mode = nextMode;

            try {
                const url = new URL(window.location.href);

                url.searchParams.set('mode', nextMode);
                url.hash = MODE_HASH_MAP[nextMode];
                window.history.replaceState({}, '', url.toString());
            } catch {
                // Ignore history restrictions
            }

            if (scrollToPanel) {
                this.$nextTick(() => {
                    const target = document.querySelector(MODE_HASH_MAP[nextMode]);

                    target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }
        },
    }));

    Alpine.data('f01Wizard', (config = {}) => ({
        i18n: config.i18n || {},
        sourceArticle: config.sourceArticle || '',
        sourceTopic: config.sourceTopic || 'personal-plan',
        ctaId: config.ctaId || '',
        currentStepId: 'p1_identity',
        returnToReview: false,
        stepError: '',
        submitting: false,
        submitted: false,
        leadRef: '',
        errorMessage: '',
        fieldErrors: {},
        answers: {
            partner1_citizenship: '',
            partner1_residence: '',
            partner1_previous_marriage: '',
            partner1_marriage_end: '',
            partner1_stay: '',
            partner2_citizenship: '',
            partner2_residence: '',
            partner2_previous_marriage: '',
            partner2_marriage_end: '',
            partner2_stay: '',
            legalization_country: '',
            city: '',
            date_mode: 'flexible',
            desired_date: '',
            desired_date_end: '',
            desired_date_note: '',
            contact_channel: '',
            contact_value: '',
            name: '',
            message: '',
        },
        init() {
            if (this.sourceArticle || this.sourceTopic || this.ctaId) {
                setSourceContext({
                    article: this.sourceArticle,
                    topic: this.sourceTopic,
                    ctaId: this.ctaId,
                });
            }
        },
        get activeSteps() {
            const steps = ['p1_identity', 'p1_marriage'];

            if (this.answers.partner1_previous_marriage === 'yes') {
                steps.push('p1_marriage_end');
            }

            steps.push('p1_stay', 'p2_identity', 'p2_marriage');

            if (this.answers.partner2_previous_marriage === 'yes') {
                steps.push('p2_marriage_end');
            }

            steps.push('p2_stay', 'legalization', 'city', 'date', 'contact', 'review');

            return steps;
        },
        get questionSteps() {
            return this.activeSteps.filter((step) => step !== 'review');
        },
        get currentIndex() {
            return this.activeSteps.indexOf(this.currentStepId);
        },
        get currentQuestionNumber() {
            const idx = this.questionSteps.indexOf(this.currentStepId);

            return idx === -1 ? this.questionSteps.length : idx + 1;
        },
        get totalQuestions() {
            return this.questionSteps.length;
        },
        get progressPercent() {
            if (this.currentStepId === 'review') {
                return 100;
            }

            return Math.round(
                (this.currentQuestionNumber / Math.max(1, this.totalQuestions)) * 100,
            );
        },
        get progressText() {
            if (this.currentStepId === 'review') {
                return this.i18n.reviewProgress || '';
            }

            return String(this.i18n.progress || 'Question :current of :total')
                .replace(':current', String(this.currentQuestionNumber))
                .replace(':total', String(this.totalQuestions));
        },
        get canGoBack() {
            return this.currentIndex > 0;
        },
        get contactPlaceholder() {
            const placeholders = this.i18n.channelPlaceholders || {};

            return placeholders[this.answers.contact_channel] || this.i18n.contactPlaceholder || '';
        },
        get contactHint() {
            const hints = this.i18n.channelHints || {};

            return hints[this.answers.contact_channel] || this.i18n.contactHint || '';
        },
        chooseOption(field, value) {
            this.answers[field] = value;
            this.stepError = '';

            if (field === 'partner1_previous_marriage' && value !== 'yes') {
                this.answers.partner1_marriage_end = '';
            }

            if (field === 'partner2_previous_marriage' && value !== 'yes') {
                this.answers.partner2_marriage_end = '';
            }

            if (this.returnToReview) {
                if (
                    field === 'partner1_previous_marriage' &&
                    value === 'yes' &&
                    !this.answers.partner1_marriage_end
                ) {
                    this.currentStepId = 'p1_marriage_end';

                    return;
                }

                if (
                    field === 'partner2_previous_marriage' &&
                    value === 'yes' &&
                    !this.answers.partner2_marriage_end
                ) {
                    this.currentStepId = 'p2_marriage_end';

                    return;
                }

                this.returnToReview = false;
                this.currentStepId = 'review';

                return;
            }

            this.goNext();
        },
        validateCurrentStep() {
            this.stepError = '';

            if (this.currentStepId === 'p1_identity') {
                if (this.answers.partner1_citizenship.trim() === '') {
                    this.stepError = this.i18n.errorRequired || '';

                    return false;
                }
            }

            if (this.currentStepId === 'p1_marriage' && !this.answers.partner1_previous_marriage) {
                this.stepError = this.i18n.errorRequired || '';

                return false;
            }

            if (this.currentStepId === 'p1_marriage_end' && !this.answers.partner1_marriage_end) {
                this.stepError = this.i18n.errorRequired || '';

                return false;
            }

            if (this.currentStepId === 'p1_stay' && !this.answers.partner1_stay) {
                this.stepError = this.i18n.errorRequired || '';

                return false;
            }

            if (this.currentStepId === 'p2_identity') {
                if (this.answers.partner2_citizenship.trim() === '') {
                    this.stepError = this.i18n.errorRequired || '';

                    return false;
                }
            }

            if (this.currentStepId === 'p2_marriage' && !this.answers.partner2_previous_marriage) {
                this.stepError = this.i18n.errorRequired || '';

                return false;
            }

            if (this.currentStepId === 'p2_marriage_end' && !this.answers.partner2_marriage_end) {
                this.stepError = this.i18n.errorRequired || '';

                return false;
            }

            if (this.currentStepId === 'p2_stay' && !this.answers.partner2_stay) {
                this.stepError = this.i18n.errorRequired || '';

                return false;
            }

            if (
                this.currentStepId === 'legalization' &&
                this.answers.legalization_country.trim() === ''
            ) {
                this.stepError = this.i18n.errorRequired || '';

                return false;
            }

            if (this.currentStepId === 'city' && !this.answers.city) {
                this.stepError = this.i18n.errorRequired || '';

                return false;
            }

            if (this.currentStepId === 'date') {
                if (this.answers.date_mode === 'exact' && !this.answers.desired_date) {
                    this.stepError = this.i18n.errorDate || '';

                    return false;
                }

                if (this.answers.date_mode === 'range') {
                    if (
                        !this.answers.desired_date ||
                        !this.answers.desired_date_end ||
                        this.answers.desired_date_end < this.answers.desired_date
                    ) {
                        this.stepError = this.i18n.errorRange || '';

                        return false;
                    }
                }
            }

            if (this.currentStepId === 'contact') {
                if (!this.answers.contact_channel) {
                    this.stepError = this.i18n.errorChannel || '';

                    return false;
                }

                if (
                    !validateContactForChannel(
                        this.answers.contact_channel,
                        this.answers.contact_value,
                    )
                ) {
                    this.stepError = this.i18n.errorContact || '';

                    return false;
                }
            }

            return true;
        },
        goNext() {
            if (!this.validateCurrentStep()) {
                return;
            }

            if (this.returnToReview) {
                this.returnToReview = false;
                this.currentStepId = 'review';

                return;
            }

            const steps = this.activeSteps;
            const nextIndex = this.currentIndex + 1;

            if (nextIndex < steps.length) {
                this.currentStepId = steps[nextIndex];
            }
        },
        goBack() {
            this.stepError = '';

            if (this.returnToReview) {
                this.returnToReview = false;
                this.currentStepId = 'review';

                return;
            }

            const steps = this.activeSteps;
            const prevIndex = this.currentIndex - 1;

            if (prevIndex >= 0) {
                this.currentStepId = steps[prevIndex];
            }
        },
        editStep(stepId) {
            this.stepError = '';
            this.returnToReview = true;
            this.currentStepId = stepId;
        },
        formatAnswerValue(key, value) {
            if (!value) {
                return '—';
            }

            const dict = this.i18n.valueLabels || {};

            return dict[`${key}.${value}`] || dict[value] || value;
        },
        get formattedDateSummary() {
            if (this.answers.date_mode === 'exact' && this.answers.desired_date) {
                return this.answers.desired_date;
            }

            if (
                this.answers.date_mode === 'range' &&
                this.answers.desired_date &&
                this.answers.desired_date_end
            ) {
                return `${this.answers.desired_date} — ${this.answers.desired_date_end}`;
            }

            return this.answers.desired_date_note.trim() !== ''
                ? this.answers.desired_date_note.trim()
                : this.formatAnswerValue('date_mode', 'flexible');
        },
        get reviewItems() {
            const labels = this.i18n.labels || {};
            const items = [
                {
                    stepId: 'p1_identity',
                    label: labels.citizenship1 || 'Partner 1',
                    value: this.answers.partner1_residence.trim()
                        ? `${this.answers.partner1_citizenship} (${this.answers.partner1_residence})`
                        : this.answers.partner1_citizenship,
                },
                {
                    stepId: 'p1_marriage',
                    label: labels.marriage1 || 'Partner 1 previous marriage',
                    value: this.formatAnswerValue(
                        'marriage',
                        this.answers.partner1_previous_marriage,
                    ),
                },
            ];

            if (this.answers.partner1_previous_marriage === 'yes') {
                items.push({
                    stepId: 'p1_marriage_end',
                    label: labels.marriage_end1 || 'Partner 1 marriage end',
                    value: this.formatAnswerValue(
                        'marriage_end',
                        this.answers.partner1_marriage_end,
                    ),
                });
            }

            items.push(
                {
                    stepId: 'p1_stay',
                    label: labels.stay1 || 'Partner 1 stay',
                    value: this.formatAnswerValue('stay', this.answers.partner1_stay),
                },
                {
                    stepId: 'p2_identity',
                    label: labels.citizenship2 || 'Partner 2',
                    value: this.answers.partner2_residence.trim()
                        ? `${this.answers.partner2_citizenship} (${this.answers.partner2_residence})`
                        : this.answers.partner2_citizenship,
                },
                {
                    stepId: 'p2_marriage',
                    label: labels.marriage2 || 'Partner 2 previous marriage',
                    value: this.formatAnswerValue(
                        'marriage',
                        this.answers.partner2_previous_marriage,
                    ),
                },
            );

            if (this.answers.partner2_previous_marriage === 'yes') {
                items.push({
                    stepId: 'p2_marriage_end',
                    label: labels.marriage_end2 || 'Partner 2 marriage end',
                    value: this.formatAnswerValue(
                        'marriage_end',
                        this.answers.partner2_marriage_end,
                    ),
                });
            }

            items.push(
                {
                    stepId: 'p2_stay',
                    label: labels.stay2 || 'Partner 2 stay',
                    value: this.formatAnswerValue('stay', this.answers.partner2_stay),
                },
                {
                    stepId: 'legalization',
                    label: labels.legalization_country || 'Legalization country',
                    value: this.answers.legalization_country,
                },
                {
                    stepId: 'city',
                    label: labels.city || 'City',
                    value: this.formatAnswerValue('city', this.answers.city),
                },
                {
                    stepId: 'date',
                    label: labels.preferred_date || 'Preferred date',
                    value: this.formattedDateSummary,
                },
                {
                    stepId: 'contact',
                    label: labels.contact || 'Contact',
                    value: `${this.formatAnswerValue('channel', this.answers.contact_channel)}: ${this.answers.contact_value}${this.answers.name.trim() ? ` (${this.answers.name.trim()})` : ''}`,
                },
            );

            return items;
        },
        async submit(event) {
            this.submitting = true;
            this.errorMessage = '';
            this.fieldErrors = {};

            const form = event.target;
            const desiredDate =
                this.answers.date_mode === 'exact' || this.answers.date_mode === 'range'
                    ? this.answers.desired_date || null
                    : null;
            const desiredDateEnd =
                this.answers.date_mode === 'range' ? this.answers.desired_date_end || null : null;

            const result = await submitLeadForm(form, {
                form_id: 'F01',
                name: this.answers.name.trim(),
                contact_channel: this.answers.contact_channel,
                contact_value: this.answers.contact_value.trim(),
                message: this.answers.message.trim(),
                city: this.answers.city || 'Undecided',
                desired_date: desiredDate,
                desired_date_end: desiredDateEnd,
                desired_date_note:
                    this.answers.date_mode === 'flexible'
                        ? this.answers.desired_date_note.trim() || 'Flexible / no date yet'
                        : this.answers.desired_date_note.trim() || null,
                partner1_citizenship: this.answers.partner1_citizenship.trim(),
                partner2_citizenship: this.answers.partner2_citizenship.trim(),
                legalization_country: this.answers.legalization_country.trim(),
                source_article: this.sourceArticle || null,
                source_topic: this.sourceTopic || 'personal-plan',
                cta_id: this.ctaId || null,
                inquiry_topics: ['personal-plan'],
                form_payload: {
                    partner1_residence: this.answers.partner1_residence.trim() || null,
                    partner1_previous_marriage: this.answers.partner1_previous_marriage || null,
                    partner1_marriage_end: this.answers.partner1_marriage_end || null,
                    partner1_stay: this.answers.partner1_stay || null,
                    partner2_residence: this.answers.partner2_residence.trim() || null,
                    partner2_previous_marriage: this.answers.partner2_previous_marriage || null,
                    partner2_marriage_end: this.answers.partner2_marriage_end || null,
                    partner2_stay: this.answers.partner2_stay || null,
                    date_mode: this.answers.date_mode,
                },
            });

            this.submitting = false;

            if (!result.ok) {
                this.fieldErrors = result.errors || {};
                this.errorMessage = result.message || form.dataset.errorGeneric || '';

                return;
            }

            this.leadRef = result.externalLeadId || '';
            this.submitted = true;
        },
    }));

    Alpine.data('f02CheckForm', (config = {}) => ({
        sourceArticle: config.sourceArticle || '',
        sourceTopic: config.sourceTopic || '',
        ctaId: config.ctaId || '',
        channel: '',
        contactValue: '',
        message: config.prefillQuestion || '',
        details: '',
        name: '',
        submitting: false,
        submitted: false,
        leadRef: '',
        errorMessage: '',
        fieldErrors: {},
        init() {
            if (this.sourceArticle || this.sourceTopic || this.ctaId) {
                setSourceContext({
                    article: this.sourceArticle,
                    topic: this.sourceTopic,
                    ctaId: this.ctaId,
                });
            }
        },
        async submit(event) {
            this.submitting = true;
            this.errorMessage = '';
            this.fieldErrors = {};

            const form = event.target;
            const result = await submitLeadForm(form, {
                form_id: 'F02',
                name: this.name.trim(),
                contact_channel: this.channel,
                contact_value: this.contactValue.trim(),
                message: this.message.trim(),
                details: this.details.trim() || null,
                source_article: this.sourceArticle || null,
                source_topic: this.sourceTopic || 'document-check',
                cta_id: this.ctaId || null,
            });

            this.submitting = false;

            if (!result.ok) {
                this.fieldErrors = result.errors || {};
                this.errorMessage = result.message || form.dataset.errorGeneric || '';

                return;
            }

            this.leadRef = result.externalLeadId || '';
            this.submitted = true;
        },
    }));

    Alpine.data('f03EstimateWizard', (config = {}) => ({
        cities: Array.isArray(config.cities) ? config.cities : [],
        packages: Array.isArray(config.packages) ? config.packages : [],
        addons: Array.isArray(config.addons) ? config.addons : [],
        sourceArticle: config.sourceArticle || '',
        sourceTopic: config.sourceTopic || 'format-estimate',
        ctaId: config.ctaId || '',
        step: 1,
        selectedCity: config.initialCity || '',
        selectedPackageSlug: config.initialPackage || '',
        guests: '',
        selectedAddons: Array.isArray(config.initialAddons) ? [...config.initialAddons] : [],
        period: '',
        wishes: '',
        channel: '',
        contactValue: '',
        name: '',
        submitting: false,
        submitted: false,
        leadRef: '',
        errorMessage: '',
        fieldErrors: {},
        init() {
            if (this.selectedPackageSlug && !this.selectedCity) {
                const matched = this.packages.find((pkg) => pkg.slug === this.selectedPackageSlug);

                if (matched && matched.city_slug) {
                    this.selectedCity = matched.city_slug;
                }
            }

            if (this.sourceArticle || this.sourceTopic || this.ctaId) {
                setSourceContext({
                    article: this.sourceArticle,
                    topic: this.sourceTopic,
                    ctaId: this.ctaId,
                });
            }
        },
        onCityChange() {
            if (this.selectedCity && this.selectedCity !== 'undecided') {
                const currentPkg = this.selectedPackage;

                if (currentPkg && currentPkg.city_slug !== this.selectedCity) {
                    const sameTier = this.packages.find(
                        (pkg) =>
                            pkg.city_slug === this.selectedCity && pkg.tier === currentPkg.tier,
                    );

                    this.selectedPackageSlug = sameTier ? sameTier.slug : '';
                }

                this.selectedAddons = this.selectedAddons.filter((slug) => {
                    const addon = this.addons.find((item) => item.slug === slug);

                    return Boolean(
                        addon &&
                        (addon.city_scope === 'all' || addon.city_scope === this.selectedCity),
                    );
                });
            }
        },
        get filteredPackages() {
            if (!this.selectedCity || this.selectedCity === 'undecided') {
                return this.packages;
            }

            return this.packages.filter((pkg) => pkg.city_slug === this.selectedCity);
        },
        get filteredAddons() {
            if (!this.selectedCity || this.selectedCity === 'undecided') {
                return this.addons;
            }

            return this.addons.filter(
                (addon) => addon.city_scope === 'all' || addon.city_scope === this.selectedCity,
            );
        },
        get selectedPackage() {
            return this.packages.find((pkg) => pkg.slug === this.selectedPackageSlug) || null;
        },
        get selectedCityObject() {
            return this.cities.find((city) => city.slug === this.selectedCity) || null;
        },
        get selectedAddonObjects() {
            return this.selectedAddons
                .map((slug) => this.addons.find((item) => item.slug === slug))
                .filter(Boolean);
        },
        toggleAddon(slug) {
            if (this.selectedAddons.includes(slug)) {
                this.selectedAddons = this.selectedAddons.filter((item) => item !== slug);

                return;
            }

            this.selectedAddons = [...this.selectedAddons, slug];
        },
        isAddonSelected(slug) {
            return this.selectedAddons.includes(slug);
        },
        resetScenario() {
            this.selectedCity = '';
            this.selectedPackageSlug = '';
            this.guests = '';
            this.selectedAddons = [];
        },
        get basePackagePrice() {
            return this.selectedPackage ? Number(this.selectedPackage.price_eur || 0) : 0;
        },
        get addonsFixedTotal() {
            return this.selectedAddonObjects
                .filter((addon) => !addon.price_is_from)
                .reduce((sum, addon) => sum + Number(addon.price_eur || 0), 0);
        },
        get hasVariablePrice() {
            const pkgFrom = Boolean(this.selectedPackage?.price_is_from);
            const addonFrom = this.selectedAddonObjects.some((addon) =>
                Boolean(addon.price_is_from),
            );

            return pkgFrom || addonFrom;
        },
        get totalFixedEur() {
            return this.basePackagePrice + this.addonsFixedTotal;
        },
        get formattedBasePrice() {
            return formatEurAmount(this.basePackagePrice);
        },
        get formattedAddonsTotal() {
            return formatEurAmount(this.addonsFixedTotal);
        },
        get formattedTotalEur() {
            return formatEurAmount(this.totalFixedEur);
        },
        formatEur(amount) {
            return formatEurAmount(amount);
        },
        goToStep(targetStep) {
            this.errorMessage = '';
            this.fieldErrors = {};
            this.step = targetStep;
        },
        async submit(event) {
            this.submitting = true;
            this.errorMessage = '';
            this.fieldErrors = {};

            const form = event.target;
            const pkg = this.selectedPackage;
            const cityValue =
                this.selectedCity && this.selectedCity !== 'undecided'
                    ? this.selectedCity
                    : pkg?.city_slug || 'Undecided';

            const result = await submitLeadForm(form, {
                form_id: 'F03',
                name: this.name.trim(),
                contact_channel: this.channel,
                contact_value: this.contactValue.trim(),
                message: this.wishes.trim(),
                city: cityValue,
                package_slug: pkg ? pkg.slug : null,
                package_tier: pkg ? pkg.crm_tier : null,
                desired_date_note: this.period || null,
                guests: this.guests || null,
                addons: this.selectedAddons,
                source_article: this.sourceArticle || null,
                source_topic: this.sourceTopic || 'format-estimate',
                cta_id: this.ctaId || null,
                form_payload: {
                    estimated_total_eur: this.totalFixedEur,
                    has_variable_price: this.hasVariablePrice,
                    period_code: this.period || null,
                },
            });

            this.submitting = false;

            if (!result.ok) {
                this.fieldErrors = result.errors || {};
                this.errorMessage = result.message || form.dataset.errorGeneric || '';

                return;
            }

            this.leadRef = result.externalLeadId || '';
            this.submitted = true;
        },
    }));
}

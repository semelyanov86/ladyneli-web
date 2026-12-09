import Alpine from 'alpinejs';
import { initAttribution, setCtaId } from './attribution.js';
import { applyConsent, getConsentFlags, initConsentDefaults } from './consent.js';
import { submitLeadForm } from './lead-form.js';

function initAlpineComponents() {
    Alpine.data('siteHeader', () => ({
        mobileOpen: false,
        langOpen: false,
        toggleMobile() {
            this.mobileOpen = !this.mobileOpen;
            this.langOpen = false;
            document.body.style.overflow = this.mobileOpen ? 'hidden' : '';
        },
        closeMobile() {
            this.mobileOpen = false;
            document.body.style.overflow = '';
        },
        toggleLang() {
            this.langOpen = !this.langOpen;
        },
        closeLang() {
            this.langOpen = false;
        },
    }));

    Alpine.data('heroFormatSwitcher', (initialFormat = 'couple') => ({
        format: initialFormat,
        select(value) {
            this.format = value;
        },
    }));

    Alpine.data('faqAccordion', (defaultOpenIndex = 0) => ({
        openIndex: defaultOpenIndex,
        toggle(index) {
            this.openIndex = this.openIndex === index ? -1 : index;
        },
        isOpen(index) {
            return this.openIndex === index;
        },
    }));

    Alpine.data('consentBanner', () => ({
        visible: false,
        showSettings: false,
        analytics: false,
        marketing: false,
        init() {
            const flags = getConsentFlags();

            this.analytics = flags.analytics;
            this.marketing = flags.marketing;

            if (!flags.decided) {
                const revealOnInteract = () => {
                    this.visible = true;
                    window.removeEventListener('pointerdown', revealOnInteract);
                    window.removeEventListener('keydown', revealOnInteract);
                };

                window.addEventListener('pointerdown', revealOnInteract, {
                    once: true,
                    passive: true,
                });
                window.addEventListener('keydown', revealOnInteract, { once: true, passive: true });
            }

            window.addEventListener('ln:open-consent', () => {
                const latest = getConsentFlags();

                this.analytics = latest.analytics;
                this.marketing = latest.marketing;
                this.showSettings = true;
                this.visible = true;
            });
        },
        acceptAll() {
            this.analytics = true;
            this.marketing = true;
            applyConsent(true, true, true);
            this.visible = false;
            this.showSettings = false;
        },
        necessaryOnly() {
            this.analytics = false;
            this.marketing = false;
            applyConsent(false, false, true);
            this.visible = false;
            this.showSettings = false;
        },
        savePreferences() {
            applyConsent(this.analytics, this.marketing, true);
            this.visible = false;
            this.showSettings = false;
        },
    }));

    Alpine.data('leadModal', () => ({
        open: false,
        topic: '',
        submitting: false,
        submitted: false,
        errorMessage: '',
        fieldErrors: {},
        channel: '',
        init() {
            window.addEventListener('ln:open-f04', (event) => {
                const detail = event.detail || {};

                this.topic = detail.topic || '';
                this.submitted = false;
                this.errorMessage = '';
                this.fieldErrors = {};

                if (detail.ctaId) {
                    setCtaId(detail.ctaId);
                }

                this.open = true;
                document.body.style.overflow = 'hidden';

                this.$nextTick(() => {
                    this.$refs.firstField?.focus();
                });
            });
        },
        close() {
            this.open = false;
            document.body.style.overflow = '';
        },
        async submit(event) {
            this.submitting = true;
            this.errorMessage = '';
            this.fieldErrors = {};

            const form = event.target;
            const result = await submitLeadForm(form, {
                source_topic: this.topic || null,
            });

            this.submitting = false;

            if (!result.ok) {
                this.fieldErrors = result.errors || {};
                this.errorMessage = result.message || form.dataset.errorGeneric || '';

                return;
            }

            this.submitted = true;
            form.reset();
            this.channel = '';
        },
    }));

    Alpine.data('inlineLeadForm', () => ({
        submitting: false,
        submitted: false,
        errorMessage: '',
        fieldErrors: {},
        channel: '',
        async submit(event) {
            this.submitting = true;
            this.errorMessage = '';
            this.fieldErrors = {};

            const form = event.target;
            const result = await submitLeadForm(form);

            this.submitting = false;

            if (!result.ok) {
                this.fieldErrors = result.errors || {};
                this.errorMessage = result.message || form.dataset.errorGeneric || '';

                return;
            }

            this.submitted = true;
            form.reset();
            this.channel = '';
        },
    }));

    Alpine.data('topicConsultationForm', (topicsMap = {}) => ({
        topicsMap,
        selectedTopics: [],
        submitting: false,
        submitted: false,
        errorMessage: '',
        fieldErrors: {},
        channel: '',
        toggleTopic(code) {
            if (this.selectedTopics.includes(code)) {
                this.selectedTopics = this.selectedTopics.filter((item) => item !== code);

                return;
            }

            this.selectedTopics = [...this.selectedTopics, code];
        },
        removeTopic(code) {
            this.selectedTopics = this.selectedTopics.filter((item) => item !== code);
        },
        isSelected(code) {
            return this.selectedTopics.includes(code);
        },
        topicLabel(code) {
            return this.topicsMap[code] || code;
        },
        async submit(event) {
            this.submitting = true;
            this.errorMessage = '';
            this.fieldErrors = {};

            const form = event.target;
            const result = await submitLeadForm(form, {
                inquiry_topics: this.selectedTopics,
            });

            this.submitting = false;

            if (!result.ok) {
                this.fieldErrors = result.errors || {};
                this.errorMessage = result.message || form.dataset.errorGeneric || '';

                return;
            }

            this.submitted = true;
            form.reset();
            this.channel = '';
            this.selectedTopics = [];
        },
    }));
}

initConsentDefaults();
initAlpineComponents();

window.Alpine = Alpine;
Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAttribution);
} else {
    initAttribution();
}

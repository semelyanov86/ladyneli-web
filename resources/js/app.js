import Alpine from 'alpinejs';
import { initAttribution, setCtaId, setSourceContext } from './attribution.js';
import { applyConsent, getConsentFlags, initConsentDefaults } from './consent.js';
import { registerFormsHubComponents } from './forms-hub.js';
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
        article: '',
        ctaId: '',
        submitting: false,
        submitted: false,
        leadRef: '',
        errorMessage: '',
        fieldErrors: {},
        channel: '',
        init() {
            window.addEventListener('ln:open-f04', (event) => {
                const detail = event.detail || {};

                this.topic = detail.topic || '';
                this.article = detail.article || '';
                this.ctaId = detail.ctaId || '';
                this.submitted = false;
                this.leadRef = '';
                this.errorMessage = '';
                this.fieldErrors = {};

                if (detail.ctaId) {
                    setCtaId(detail.ctaId);
                }

                if (detail.article || detail.topic || detail.ctaId) {
                    setSourceContext({
                        article: detail.article || '',
                        topic: detail.topic || '',
                        ctaId: detail.ctaId || '',
                    });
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
                source_article: this.article || null,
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
            form.reset();
            this.channel = '';
        },
    }));

    Alpine.data('inlineLeadForm', () => ({
        submitting: false,
        submitted: false,
        leadRef: '',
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

            this.leadRef = result.externalLeadId || '';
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
        leadRef: '',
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

            this.leadRef = result.externalLeadId || '';
            this.submitted = true;
            form.reset();
            this.channel = '';
            this.selectedTopics = [];
        },
    }));

    Alpine.data('packageCatalogFilter', (entries = []) => ({
        entries,
        selectedCity: 'all',
        selectedFormat: 'all',
        setCity(citySlug) {
            this.selectedCity = citySlug;
        },
        setFormat(formatValue) {
            this.selectedFormat = formatValue;
        },
        reset() {
            this.selectedCity = 'all';
            this.selectedFormat = 'all';
        },
        matches(citySlug, formatValue) {
            const cityOk = this.selectedCity === 'all' || this.selectedCity === citySlug;
            const formatOk = this.selectedFormat === 'all' || this.selectedFormat === formatValue;

            return cityOk && formatOk;
        },
        get visibleCount() {
            return this.entries.filter((entry) => this.matches(entry.city, entry.format)).length;
        },
    }));

    Alpine.data('addonBuilder', (config = {}) => ({
        items: Array.isArray(config.items) ? config.items : [],
        baseUrl: typeof config.baseUrl === 'string' ? config.baseUrl : '',
        activeCity:
            typeof config.initialCity === 'string' && config.initialCity !== ''
                ? config.initialCity
                : 'all',
        activeCategory: 'all',
        selectedSlugs: [],
        setCity(citySlug) {
            this.activeCity = citySlug;

            if (citySlug !== 'all') {
                this.selectedSlugs = this.selectedSlugs.filter((slug) => {
                    const item = this.items.find((entry) => entry.slug === slug);

                    return Boolean(
                        item && (item.city_scope === 'all' || item.city_scope === citySlug),
                    );
                });
            }
        },
        setCategory(category) {
            this.activeCategory = category;
        },
        isCardVisible(category, cityScope) {
            const categoryOk = this.activeCategory === 'all' || this.activeCategory === category;
            const cityOk =
                this.activeCity === 'all' || cityScope === 'all' || cityScope === this.activeCity;

            return categoryOk && cityOk;
        },
        isGroupVisible(category) {
            if (this.activeCategory !== 'all' && this.activeCategory !== category) {
                return false;
            }

            return this.items.some(
                (item) =>
                    item.category === category &&
                    (this.activeCity === 'all' ||
                        item.city_scope === 'all' ||
                        item.city_scope === this.activeCity),
            );
        },
        toggle(slug) {
            if (this.selectedSlugs.includes(slug)) {
                this.selectedSlugs = this.selectedSlugs.filter((entry) => entry !== slug);

                return;
            }

            this.selectedSlugs = [...this.selectedSlugs, slug];
        },
        remove(slug) {
            this.selectedSlugs = this.selectedSlugs.filter((entry) => entry !== slug);
        },
        reset() {
            this.selectedSlugs = [];
        },
        isSelected(slug) {
            return this.selectedSlugs.includes(slug);
        },
        get selectedItems() {
            return this.selectedSlugs
                .map((slug) => this.items.find((entry) => entry.slug === slug))
                .filter(Boolean);
        },
        get fixedTotal() {
            return this.selectedItems
                .filter((item) => !item.price_is_from)
                .reduce((sum, item) => sum + Number(item.price_eur || 0), 0);
        },
        get hasFixedItems() {
            return this.selectedItems.some((item) => !item.price_is_from);
        },
        get hasVariableItems() {
            return this.selectedItems.some((item) => Boolean(item.price_is_from));
        },
        get formattedFixedTotal() {
            const rounded = Math.round(this.fixedTotal);

            return `${String(rounded).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00A0')}\u00A0€`;
        },
        get estimateUrl() {
            const params = new URLSearchParams();
            params.set('mode', 'estimate');

            if (this.activeCity !== 'all') {
                params.set('city', this.activeCity);
            }

            if (this.selectedSlugs.length > 0) {
                params.set('addons', this.selectedSlugs.join(','));
            }

            return `${this.baseUrl}?${params.toString()}#estimate-form`;
        },
    }));

    registerFormsHubComponents(Alpine);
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

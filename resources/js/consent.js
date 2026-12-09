const CONSENT_STORAGE_KEY = 'ln_consent_v2';

let trackingLoaded = false;

function readSavedConsent() {
    try {
        const raw = window.localStorage.getItem(CONSENT_STORAGE_KEY);

        if (!raw) {
            return null;
        }

        const parsed = JSON.parse(raw);

        if (parsed && typeof parsed === 'object') {
            return {
                analytics: Boolean(parsed.analytics),
                marketing: Boolean(parsed.marketing),
                decidedAt: parsed.decidedAt || null,
            };
        }

        return null;
    } catch {
        return null;
    }
}

function writeSavedConsent(analytics, marketing) {
    const record = {
        analytics: Boolean(analytics),
        marketing: Boolean(marketing),
        decidedAt: new Date().toISOString(),
    };

    try {
        window.localStorage.setItem(CONSENT_STORAGE_KEY, JSON.stringify(record));
    } catch {
        // Storage unavailable
    }

    return record;
}

function ensureGtag() {
    window.dataLayer = window.dataLayer || [];

    if (typeof window.gtag !== 'function') {
        window.gtag = function gtag() {
            window.dataLayer.push(arguments);
        };
    }
}

function loadAnalyticsScripts(analyticsGranted, marketingGranted) {
    if (trackingLoaded || (!analyticsGranted && !marketingGranted)) {
        return;
    }

    const body = document.body;

    if (!body) {
        return;
    }

    const gtmId = (body.dataset.gtmId || '').trim();
    const ga4Id = (body.dataset.ga4Id || '').trim();
    const gadsId = (body.dataset.gadsId || '').trim();

    if (gtmId) {
        trackingLoaded = true;
        window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });

        const gtmScript = document.createElement('script');

        gtmScript.async = true;
        gtmScript.src = `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(gtmId)}`;
        document.head.appendChild(gtmScript);

        return;
    }

    const primaryTag = ga4Id || gadsId;

    if (!primaryTag) {
        return;
    }

    trackingLoaded = true;

    const gtagScript = document.createElement('script');

    gtagScript.async = true;
    gtagScript.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(primaryTag)}`;
    document.head.appendChild(gtagScript);

    window.gtag('js', new Date());

    if (ga4Id) {
        window.gtag('config', ga4Id, { anonymize_ip: true });
    }

    if (gadsId) {
        window.gtag('config', gadsId);
    }
}

export function getConsentFlags() {
    const saved = readSavedConsent();

    return {
        analytics: saved ? saved.analytics : false,
        marketing: saved ? saved.marketing : false,
        decided: saved !== null,
    };
}

export function syncConsentToForms(analytics, marketing) {
    const forms = document.querySelectorAll('form[data-form-id]');

    for (const form of forms) {
        for (const [name, value] of [
            ['consent_analytics', analytics ? '1' : '0'],
            ['consent_marketing', marketing ? '1' : '0'],
        ]) {
            let input = form.querySelector(`input[name="${name}"]`);

            if (!input) {
                input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                form.appendChild(input);
            }

            input.value = value;
        }
    }
}

export function applyConsent(analytics, marketing, persist = true) {
    ensureGtag();

    if (persist) {
        writeSavedConsent(analytics, marketing);
    }

    window.gtag('consent', 'update', {
        analytics_storage: analytics ? 'granted' : 'denied',
        ad_storage: marketing ? 'granted' : 'denied',
        ad_user_data: marketing ? 'granted' : 'denied',
        ad_personalization: marketing ? 'granted' : 'denied',
    });

    syncConsentToForms(analytics, marketing);
    loadAnalyticsScripts(analytics, marketing);

    window.dispatchEvent(
        new CustomEvent('ln:consent-updated', {
            detail: { analytics: Boolean(analytics), marketing: Boolean(marketing) },
        }),
    );
}

export function initConsentDefaults() {
    ensureGtag();

    const saved = readSavedConsent();

    window.gtag('consent', 'default', {
        analytics_storage: saved && saved.analytics ? 'granted' : 'denied',
        ad_storage: saved && saved.marketing ? 'granted' : 'denied',
        ad_user_data: saved && saved.marketing ? 'granted' : 'denied',
        ad_personalization: saved && saved.marketing ? 'granted' : 'denied',
        functionality_storage: 'granted',
        security_storage: 'granted',
    });

    syncConsentToForms(Boolean(saved?.analytics), Boolean(saved?.marketing));

    if (saved && (saved.analytics || saved.marketing)) {
        loadAnalyticsScripts(saved.analytics, saved.marketing);
    }

    window.LadyNeliConsent = {
        getFlags: getConsentFlags,
        apply: applyConsent,
        syncForms: () => {
            const flags = getConsentFlags();

            syncConsentToForms(flags.analytics, flags.marketing);
        },
    };
}

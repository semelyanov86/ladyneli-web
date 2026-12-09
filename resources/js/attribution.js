const STORAGE_KEY = 'ln_attribution_v1';
const SESSION_KEY = 'ln_site_session_id';

const FIRST_TOUCH_PARAMS = [
    'utm_source',
    'utm_medium',
    'utm_campaign',
    'utm_content',
    'utm_term',
    'gclid',
    'gbraid',
    'wbraid',
    'fbclid',
    'msclkid',
    'yclid',
    'ttclid',
];

const LAST_TOUCH_MAP = {
    utm_source: 'last_utm_source',
    utm_medium: 'last_utm_medium',
    utm_campaign: 'last_utm_campaign',
    utm_content: 'last_utm_content',
    utm_term: 'last_utm_term',
    gclid: 'last_gclid',
};

function generateSessionId() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }

    const randomPart = Math.random().toString(36).slice(2, 12);

    return `ln_${Date.now().toString(36)}_${randomPart}`;
}

function safeReadStorage(storage, key) {
    try {
        return storage.getItem(key);
    } catch {
        return null;
    }
}

function safeWriteStorage(storage, key, value) {
    try {
        storage.setItem(key, value);
    } catch {
        // Storage unavailable (private browsing / restricted context)
    }
}

function getOrCreateSessionId() {
    const existing = safeReadStorage(window.sessionStorage, SESSION_KEY);

    if (existing) {
        return existing;
    }

    const created = generateSessionId();

    safeWriteStorage(window.sessionStorage, SESSION_KEY, created);

    return created;
}

function readCookies() {
    const cookies = {};

    if (!document.cookie) {
        return cookies;
    }

    for (const pair of document.cookie.split(';')) {
        const index = pair.indexOf('=');

        if (index === -1) {
            continue;
        }

        const name = pair.slice(0, index).trim();
        const value = pair.slice(index + 1).trim();

        if (name) {
            cookies[name] = decodeURIComponent(value);
        }
    }

    return cookies;
}

function parseGaClientId(cookies) {
    const raw = cookies._ga;

    if (!raw) {
        return '';
    }

    const parts = raw.split('.');

    if (parts.length >= 4) {
        return `${parts[2]}.${parts[3]}`;
    }

    return raw;
}

function parseGaSessionId(cookies) {
    for (const [name, value] of Object.entries(cookies)) {
        if (!name.startsWith('_ga_') || !value) {
            continue;
        }

        if (value.startsWith('GS1.')) {
            const parts = value.split('.');

            if (parts[2]) {
                return parts[2];
            }
        }

        const gs2Match = value.match(/s(\d+)/);

        if (gs2Match && gs2Match[1]) {
            return gs2Match[1];
        }
    }

    return '';
}

function loadStoredState() {
    const raw = safeReadStorage(window.localStorage, STORAGE_KEY);

    if (!raw) {
        return {};
    }

    try {
        const parsed = JSON.parse(raw);

        if (parsed && typeof parsed === 'object') {
            return parsed;
        }

        return {};
    } catch {
        return {};
    }
}

function saveStoredState(state) {
    safeWriteStorage(window.localStorage, STORAGE_KEY, JSON.stringify(state));
}

let activeCtaId = '';
let activeSourceArticle = '';
let activeSourceTopic = '';

function captureCurrentVisit() {
    const state = loadStoredState();
    const params = new URLSearchParams(window.location.search);
    const currentPath = `${window.location.pathname}${window.location.search}`;

    if (!state.landing_page) {
        state.landing_page = currentPath;
    }

    if (!state.referrer && document.referrer) {
        try {
            const refUrl = new URL(document.referrer);

            if (refUrl.origin !== window.location.origin) {
                state.referrer = document.referrer.slice(0, 500);
            }
        } catch {
            // Ignore malformed referrer
        }
    }

    for (const key of FIRST_TOUCH_PARAMS) {
        const incoming = params.get(key);

        if (!incoming) {
            continue;
        }

        const sanitized = incoming.trim().slice(0, 255);

        if (!sanitized) {
            continue;
        }

        if (!state[key]) {
            state[key] = sanitized;
        }

        const lastTouchKey = LAST_TOUCH_MAP[key];

        if (lastTouchKey) {
            state[lastTouchKey] = sanitized;
        }
    }

    const queryArticle = (params.get('source_article') || '').trim().slice(0, 100);
    const queryTopic = (params.get('source_topic') || '').trim().slice(0, 150);
    const queryCta = (params.get('cta_id') || '').trim().slice(0, 100);

    if (queryArticle) {
        activeSourceArticle = queryArticle;
    }

    if (queryTopic) {
        activeSourceTopic = queryTopic;
    }

    if (queryCta) {
        activeCtaId = queryCta;
    }

    saveStoredState(state);

    return state;
}

export function setCtaId(ctaId) {
    if (typeof ctaId === 'string' && ctaId.trim() !== '') {
        activeCtaId = ctaId.trim().slice(0, 100);
    }
}

export function setSourceContext({ article = '', topic = '', ctaId = '' } = {}) {
    if (typeof article === 'string' && article.trim() !== '') {
        activeSourceArticle = article.trim().slice(0, 100);
    }

    if (typeof topic === 'string' && topic.trim() !== '') {
        activeSourceTopic = topic.trim().slice(0, 150);
    }

    if (typeof ctaId === 'string' && ctaId.trim() !== '') {
        activeCtaId = ctaId.trim().slice(0, 100);
    }
}

export function getAttributionPayload() {
    const stored = loadStoredState();
    const cookies = readCookies();
    const currentPath = `${window.location.pathname}${window.location.search}`;

    return {
        utm_source: stored.utm_source || '',
        utm_medium: stored.utm_medium || '',
        utm_campaign: stored.utm_campaign || '',
        utm_content: stored.utm_content || '',
        utm_term: stored.utm_term || '',
        last_utm_source: stored.last_utm_source || '',
        last_utm_medium: stored.last_utm_medium || '',
        last_utm_campaign: stored.last_utm_campaign || '',
        last_utm_content: stored.last_utm_content || '',
        last_utm_term: stored.last_utm_term || '',
        gclid: stored.gclid || '',
        last_gclid: stored.last_gclid || '',
        gbraid: stored.gbraid || '',
        wbraid: stored.wbraid || '',
        fbclid: stored.fbclid || '',
        msclkid: stored.msclkid || '',
        yclid: stored.yclid || '',
        ttclid: stored.ttclid || '',
        ga_client_id: parseGaClientId(cookies),
        ga_session_id: parseGaSessionId(cookies),
        landing_page: stored.landing_page || currentPath,
        source_page: currentPath,
        source_article: activeSourceArticle,
        source_topic: activeSourceTopic,
        referrer: stored.referrer || '',
        site_session_id: getOrCreateSessionId(),
        cta_id: activeCtaId,
    };
}

export function syncAttributionToForm(form) {
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const payload = getAttributionPayload();

    for (const [key, value] of Object.entries(payload)) {
        const fieldName = `attribution[${key}]`;
        let input = form.querySelector(`input[name="${fieldName}"]`);

        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = fieldName;
            form.appendChild(input);
        }

        input.value = String(value ?? '');
    }
}

export function syncAllForms() {
    const forms = document.querySelectorAll('form[data-form-id]');

    for (const form of forms) {
        syncAttributionToForm(form);
    }
}

export function initAttribution() {
    captureCurrentVisit();
    getOrCreateSessionId();
    syncAllForms();

    document.addEventListener('click', (event) => {
        const target =
            event.target instanceof Element ? event.target.closest('[data-cta-id]') : null;

        if (!target) {
            return;
        }

        const id = target.getAttribute('data-cta-id');

        if (id) {
            setCtaId(id);
            syncAllForms();
        }
    });

    document.addEventListener(
        'submit',
        (event) => {
            if (
                event.target instanceof HTMLFormElement &&
                event.target.hasAttribute('data-form-id')
            ) {
                syncAttributionToForm(event.target);
            }
        },
        true,
    );

    window.LadyNeliAttribution = {
        getPayload: getAttributionPayload,
        setCtaId,
        setSourceContext,
        syncForm: syncAttributionToForm,
        syncAllForms,
    };
}

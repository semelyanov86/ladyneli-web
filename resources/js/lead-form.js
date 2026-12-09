import { getAttributionPayload, syncAttributionToForm } from './attribution.js';
import { getConsentFlags, syncConsentToForms } from './consent.js';

export async function submitLeadForm(form, extraData = {}) {
    syncAttributionToForm(form);

    const consent = getConsentFlags();

    syncConsentToForms(consent.analytics, consent.marketing);

    const formData = new FormData(form);
    const payload = {
        form_id: form.dataset.formId || 'F04',
        name: String(formData.get('name') || '').trim(),
        contact_channel: String(formData.get('contact_channel') || '').trim(),
        contact_value: String(formData.get('contact_value') || '').trim(),
        message: String(formData.get('message') || '').trim(),
        city: String(formData.get('city') || '').trim() || null,
        package_tier: String(formData.get('package_tier') || '').trim() || null,
        source_topic: String(formData.get('source_topic') || '').trim() || null,
        inquiry_topics: Array.isArray(extraData.inquiry_topics) ? extraData.inquiry_topics : [],
        consent_analytics: consent.analytics,
        consent_marketing: consent.marketing,
        attribution: getAttributionPayload(),
        ...extraData,
    };

    const csrfToken =
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const response = await fetch(form.action, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(payload),
    });

    const body = await response.json().catch(() => ({}));

    if (!response.ok) {
        return {
            ok: false,
            status: response.status,
            errors: body.errors || {},
            message: body.message || '',
        };
    }

    if (typeof window.gtag === 'function' && consent.analytics) {
        window.gtag('event', 'generate_lead', {
            form_id: payload.form_id,
            contact_channel: payload.contact_channel,
        });
    }

    return {
        ok: true,
        status: response.status,
        data: body,
    };
}

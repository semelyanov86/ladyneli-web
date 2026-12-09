import { getAttributionPayload, syncAttributionToForm } from './attribution.js';
import { getConsentFlags, syncConsentToForms } from './consent.js';

export function validateContactForChannel(channel, rawValue) {
    const value = String(rawValue || '').trim();

    if (!channel || !value) {
        return false;
    }

    if (channel === 'Email') {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
    }

    const strippedPhone = value.replace(/[\s\-().\u00A0/]+/g, '');
    const isPhone = /^\+?\d{7,15}$/.test(strippedPhone);

    if (channel === 'Phone' || channel === 'WhatsApp' || channel === 'Viber') {
        return isPhone;
    }

    if (channel === 'Telegram') {
        if (isPhone) {
            return true;
        }

        return /^(?:@|(?:https?:\/\/)?t\.me\/)?[A-Za-z][A-Za-z0-9_]{3,31}$/.test(value);
    }

    return false;
}

export async function submitLeadForm(form, extraData = {}) {
    syncAttributionToForm(form);

    const consent = getConsentFlags();

    syncConsentToForms(consent.analytics, consent.marketing);

    const formData = new FormData(form);
    const readField = (name) => String(formData.get(name) || '').trim();
    const readNullable = (name) => {
        const value = readField(name);

        return value !== '' ? value : null;
    };

    const startedAtRaw = readField('form_started_at');
    const baseAttribution = getAttributionPayload();
    const mergedAttribution = {
        ...baseAttribution,
        ...(extraData.attribution && typeof extraData.attribution === 'object'
            ? extraData.attribution
            : {}),
    };

    const explicitArticle =
        typeof extraData.source_article === 'string' && extraData.source_article.trim() !== ''
            ? extraData.source_article.trim()
            : readNullable('source_article');
    const explicitTopic =
        typeof extraData.source_topic === 'string' && extraData.source_topic.trim() !== ''
            ? extraData.source_topic.trim()
            : readNullable('source_topic');
    const explicitCtaId =
        typeof extraData.cta_id === 'string' && extraData.cta_id.trim() !== ''
            ? extraData.cta_id.trim()
            : readNullable('cta_id');

    if (explicitArticle) {
        mergedAttribution.source_article = explicitArticle;
    }

    if (explicitTopic) {
        mergedAttribution.source_topic = explicitTopic;
    }

    if (explicitCtaId) {
        mergedAttribution.cta_id = explicitCtaId;
    }

    const payload = {
        form_id: form.dataset.formId || readField('form_id') || 'F04',
        website_url: readField('website_url'),
        form_started_at: startedAtRaw !== '' ? Number(startedAtRaw) : null,
        name: readField('name'),
        contact_channel: readField('contact_channel'),
        contact_value: readField('contact_value'),
        message: readField('message'),
        details: readNullable('details'),
        city: readNullable('city'),
        package_tier: readNullable('package_tier'),
        package_slug: readNullable('package_slug'),
        desired_date: readNullable('desired_date'),
        desired_date_end: readNullable('desired_date_end'),
        desired_date_note: readNullable('desired_date_note'),
        partner1_citizenship: readNullable('partner1_citizenship'),
        partner2_citizenship: readNullable('partner2_citizenship'),
        legalization_country: readNullable('legalization_country'),
        guests: readNullable('guests'),
        source_article: explicitArticle,
        source_topic: explicitTopic,
        cta_id: explicitCtaId,
        inquiry_topics: Array.isArray(extraData.inquiry_topics) ? extraData.inquiry_topics : [],
        consent_analytics: consent.analytics,
        consent_marketing: consent.marketing,
        ...extraData,
        attribution: mergedAttribution,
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

    if (consent.analytics) {
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({
            event: 'lead_submitted',
            form_id: body.form_id || payload.form_id,
            city: body.city || payload.city || '',
            package: body.package_tier || payload.package_tier || '',
        });
    }

    return {
        ok: true,
        status: response.status,
        data: body,
        externalLeadId: typeof body.external_lead_id === 'string' ? body.external_lead_id : '',
    };
}

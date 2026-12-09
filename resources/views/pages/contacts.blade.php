@extends ('layouts.app')

@section ('title', __('pages.contacts.meta_title'))
@section ('description', __('pages.contacts.meta_description'))

@section ('content')
    @php
        $telHref = is_string($phone) ? preg_replace('/[^\d+]/', '', $phone) : '';
    @endphp

    {{-- 1. HERO --}}
    <section class="ln-inner-hero" data-enter aria-labelledby="contacts-hero-h">
        <div class="wrap">
            <x-site.breadcrumbs :items="[['label' => __('nav.items.contacts')]]" />
            <div class="ln-inner-hero__compact">
                <p class="t-label m-0 text-[#554E48]">{{ __('pages.contacts.eyebrow') }}</p>
                <h1 id="contacts-hero-h" class="ln-inner-hero__title">
                    {{ __('pages.contacts.title') }}
                </h1>
                <p class="ln-inner-hero__lead">{{ __('pages.contacts.lead') }}</p>
            </div>
        </div>
    </section>

    {{-- 2. CHANNELS + EMBEDDED F04 FORM --}}
    <section
        class="ln-page-section ground-surface"
        id="contact-channels"
        aria-labelledby="channels-h"
    >
        <div class="wrap">
            <div class="ln-grid-2 items-start">
                <div class="flex flex-col gap-5">
                    <div class="card ln-card m-nolift">
                        <h2 id="channels-h" class="m-0 text-xl font-semibold text-[#302923]">
                            {{
                                __(
                                    'pages.contacts.channels_title',
                                )
                            }}
                        </h2>

                        <dl class="ln-contact-dl">
                            @if ($whatsappUrl || $telegramUrl || $viberUrl)
                                <div>
                                    <dt>
                                        {{
                                            __(
                                                'pages.contacts.messengers_label',
                                            )
                                        }}
                                    </dt>
                                    <dd class="flex flex-wrap gap-2">
                                        @if ($whatsappUrl)
                                            <a
                                                class="btn btn--secondary !min-h-[44px] !px-4 !text-sm"
                                                href="{{ $whatsappUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                data-cta-id="contacts-whatsapp"
                                            >
                                                WhatsApp
                                            </a>
                                        @endif
                                        @if ($telegramUrl)
                                            <a
                                                class="btn btn--secondary !min-h-[44px] !px-4 !text-sm"
                                                href="{{ $telegramUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                data-cta-id="contacts-telegram"
                                            >
                                                Telegram
                                            </a>
                                        @endif
                                        @if ($viberUrl)
                                            <a
                                                class="btn btn--secondary !min-h-[44px] !px-4 !text-sm"
                                                href="{{ $viberUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                data-cta-id="contacts-viber"
                                            >
                                                Viber
                                            </a>
                                        @endif
                                    </dd>
                                </div>
                            @endif

                            @if (is_string($phone) && trim($phone) !== '')
                                <div>
                                    <dt>{{ __('pages.contacts.phone_label') }}</dt>
                                    <dd>
                                        <a
                                            class="link ln-ltr text-lg font-semibold"
                                            dir="ltr"
                                            href="tel:{{ $telHref }}"
                                            data-cta-id="contacts-phone"
                                        >
                                            {{ $phone }}
                                        </a>
                                    </dd>
                                </div>
                            @endif

                            @if (is_string($email) && trim($email) !== '')
                                <div>
                                    <dt>{{ __('pages.contacts.email_label') }}</dt>
                                    <dd>
                                        <a
                                            class="link ln-ltr text-base font-medium"
                                            dir="ltr"
                                            href="mailto:{{ $email }}"
                                            data-cta-id="contacts-email"
                                        >
                                            {{ $email }}
                                        </a>
                                    </dd>
                                </div>
                            @endif

                            @if (is_string($workingHours) && trim($workingHours) !== '')
                                <div>
                                    <dt>{{ __('pages.contacts.hours_label') }}</dt>
                                    <dd class="text-sm text-[#302923]">{{ $workingHours }}</dd>
                                </div>
                            @endif

                            @if (is_string($legalAddress) && trim($legalAddress) !== '')
                                <div>
                                    <dt>{{ __('pages.contacts.office_label') }}</dt>
                                    <dd class="text-sm text-[#302923]">{{ $legalAddress }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <div class="card ln-card m-nolift">
                        <h2 class="m-0 text-xl font-semibold text-[#302923]">
                            {{ __('pages.contacts.legal_title') }}
                        </h2>
                        <dl class="ln-contact-dl">
                            <div>
                                <dt>
                                    {{
                                        __(
                                            'pages.contacts.legal_entity_label',
                                        )
                                    }}
                                </dt>
                                <dd class="font-semibold text-[#302923]">
                                    <span class="ln-ltr" dir="ltr">{{ $legalName }}</span>
                                </dd>
                            </div>
                            @if (is_string($legalRegistrationNumber) && trim($legalRegistrationNumber) !== '')
                                <div>
                                    <dt>
                                        {{
                                            __(
                                                'pages.contacts.legal_registry_label',
                                            )
                                        }}
                                    </dt>
                                    <dd class="text-sm text-[#302923]">
                                        {{ $legalRegistrationNumber }}
                                    </dd>
                                </div>
                            @endif
                        </dl>
                        @if (is_string($legalNotice) && trim($legalNotice) !== '')
                            <p class="m-0 text-sm leading-relaxed text-[#554E48]">
                                {{ $legalNotice }}
                            </p>
                        @endif
                    </div>

                    <div class="card ln-card m-nolift">
                        <h2 class="m-0 text-lg font-semibold text-[#302923]">
                            {{ __('pages.contacts.prepare_title') }}
                        </h2>
                        <ul class="ln-checklist">
                            @foreach (__('pages.contacts.prepare_items') as $prepItem)
                                <li>{{ $prepItem }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <x-site.inline-f04
                    source-topic="contacts"
                    id-prefix="contacts-f04"
                    cta-id="contacts-f04-submit"
                    :title="__('pages.contacts.form_title')"
                    :lead="__('pages.contacts.form_lead')"
                />
            </div>
        </div>
    </section>
@endsection

@php
    $localeCode = $currentLocale->value;
    $rawPhone = $siteSettings->phone();
    $phone = is_string($rawPhone) && !preg_match('/00\s*00\s*00/', $rawPhone) ? $rawPhone : null;
    $email = $siteSettings->email();
    $whatsappUrl = $siteSettings->whatsappUrl();
    $telegramUrl = $siteSettings->telegramUrl();
    $viberUrl = $siteSettings->viberUrl();
    $workingHours = $siteSettings->workingHours($currentLocale);
    $legalAddress = $siteSettings->legalAddress($currentLocale);
    $legalNotice = $siteSettings->legalNotice($currentLocale);
@endphp

<footer class="footer closing footer--dark ground-inverse" id="contact" aria-labelledby="close-h">
    <div class="wrap">
        <div class="closing__cta close--photo">
            <div class="section-head--split">
                <div>
                    <h2 id="close-h">{{ __('home.close.title') }}</h2>
                    <p class="t-lead">{{ __('home.close.lead') }}</p>
                </div>
                <a
                    class="btn btn--primary"
                    href="{{ route('localized.documents', ['locale' => $localeCode]) }}?mode=plan#plan-form"
                    data-cta-id="footer-close-f01"
                >
                    {{ __('home.hero.cta_primary') }}
                </a>
            </div>
            <div class="close__media">
                <img
                    src="/images/content/b14-georgian-wedding-960w.webp"
                    srcset="
                        /images/content/b14-georgian-wedding-540w.webp   540w,
                        /images/content/b14-georgian-wedding-960w.webp   960w,
                        /images/content/b14-georgian-wedding-1280w.webp 1280w
                    "
                    sizes="(max-width: 639px) 342px, (max-width: 1023px) 672px, 1280px"
                    alt="{{ __('home.close.photo_alt') }}"
                    width="960"
                    height="720"
                    loading="lazy"
                    decoding="async"
                    data-source="client"
                    data-subject="georgian-wedding-ceremony"
                />
            </div>
        </div>

        <div class="closing__links">
            <div class="grid">
                <div class="span-4 stack-4">
                    <a
                        class="ln-footer-logo-box"
                        href="{{ route('localized.home', ['locale' => $localeCode]) }}"
                        dir="ltr"
                        aria-label="Lady Neli"
                    >
                        <img
                            src="/images/brand/Lady-Neli-Logo-Compact.svg"
                            alt="Lady Neli"
                            width="136"
                            height="76"
                            loading="lazy"
                            decoding="async"
                        />
                    </a>
                    <p class="footer__lede">{{
                        $legalNotice ?:
                            __('footer.legal_notice')
                    }}</p>
                </div>

                <div class="span-2 footer__col">
                    <h3>{{ __('footer.sections.navigation') }}</h3>
                    <ul>
                        <li>
                            <a
                                href="{{ route('localized.documents', ['locale' => $localeCode]) }}"
                                >{{ __('footer.links.documents') }}</a
                            >
                        </li>
                        <li>
                            <a
                                href="{{ route('localized.guide', ['locale' => $localeCode]) }}"
                                >{{ __('footer.links.guide') }}</a
                            >
                        </li>
                        <li>
                            <a
                                href="{{ route('localized.packages', ['locale' => $localeCode]) }}"
                                >{{ __('footer.links.packages') }}</a
                            >
                        </li>
                        <li>
                            <a
                                href="{{ route('localized.services', ['locale' => $localeCode]) }}"
                                >{{ __('footer.links.services') }}</a
                            >
                        </li>
                    </ul>
                </div>

                <div class="span-2 footer__col">
                    <h3>{{ __('footer.sections.cities') }}</h3>
                    <ul>
                        <li>
                            <a
                                href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => 'tbilisi']) }}"
                                >{{ __('nav.cities_list.tbilisi') }}</a
                            >
                        </li>
                        <li>
                            <a
                                href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => 'batumi']) }}"
                                >{{ __('nav.cities_list.batumi') }}</a
                            >
                        </li>
                        <li>
                            <a
                                href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => 'kutaisi']) }}"
                                >{{ __('nav.cities_list.kutaisi') }}</a
                            >
                        </li>
                        <li>
                            <a
                                href="{{ route('localized.blog.index', ['locale' => $localeCode]) }}"
                                >{{ __('footer.links.blog') }}</a
                            >
                        </li>
                    </ul>
                </div>

                <div class="span-4 footer__col">
                    <h3>{{ __('footer.sections.contacts') }}</h3>
                    <ul>
                        <li class="flex flex-wrap gap-3">
                            @if ($whatsappUrl)
                                <a
                                    href="{{ $whatsappUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    >WhatsApp</a
                                >
                            @endif
                            @if ($telegramUrl)
                                <a
                                    href="{{ $telegramUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    >Telegram</a
                                >
                            @endif
                            @if ($viberUrl)
                                <a href="{{ $viberUrl }}" target="_blank" rel="noopener noreferrer"
                                    >Viber</a
                                >
                            @endif
                        </li>
                        @if ($email)
                            <li>
                                <a
                                    class="ln-ltr"
                                    dir="ltr"
                                    href="mailto:{{ $email }}"
                                    >{{ $email }}</a
                                >
                            </li>
                        @endif
                        @if ($phone)
                            <li><span class="ln-ltr" dir="ltr">{{ $phone }}</span></li>
                        @endif
                        @if ($legalAddress)
                            <li>{{ $legalAddress }}</li>
                        @endif
                        @if ($workingHours)
                            <li>{{ $workingHours }}</li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="footer__legal">
                <span class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <span>{{
                        __('footer.copyright', [
                            'year' => now()->year,
                        ])
                    }}</span>
                    <a
                        href="{{ route('localized.privacy', ['locale' => $localeCode]) }}"
                        >{{ __('footer.links.privacy') }}</a
                    >
                    <a
                        href="{{ route('localized.terms', ['locale' => $localeCode]) }}"
                        >{{ __('footer.links.terms') }}</a
                    >
                    <button
                        type="button"
                        class="min-h-[44px] cursor-pointer border-0 bg-transparent p-0 text-sm text-inherit underline"
                        x-data
                        @click="$dispatch('ln:open-consent')"
                    >
                        {{ __('home.close.cookie_settings') }}
                    </button>
                </span>
                <a
                    class="credits"
                    href="{{ route('localized.credits', ['locale' => $localeCode]) }}"
                >
                    {{ __('home.close.credits_label') }}
                </a>
            </div>
        </div>
    </div>
</footer>

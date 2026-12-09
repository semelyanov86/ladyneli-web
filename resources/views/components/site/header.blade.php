@php
    $localeCode = $currentLocale->value;
    $whatsappUrl = $siteSettings->whatsappUrl();
    $telegramUrl = $siteSettings->telegramUrl();
    $rawPhone = $siteSettings->phone();
    $phone = is_string($rawPhone) && !preg_match('/00\s*00\s*00/', $rawPhone) ? $rawPhone : null;
@endphp

<header
    class="nav ln-header"
    x-data="siteHeader"
    @keydown.escape.window="
        closeMobile();
        closeLang();
    "
>
    <div class="wrap nav__bar">
        <a class="skip-link" href="#top">{{ __('nav.skip_to_content') }}</a>

        <a
            class="nav__logo ln-brand-logo shrink-0"
            href="{{ route('localized.home', ['locale' => $localeCode]) }}"
            dir="ltr"
            aria-label="Lady Neli"
        >
            <img
                src="/images/brand/Lady-Neli-Wordmark.svg"
                alt="Lady Neli"
                width="115"
                height="32"
                decoding="async"
            />
        </a>

        <nav class="nav__links" aria-label="{{ __('nav.menu_label') }}">
            <div class="nav__item">
                <a
                    class="nav__link"
                    href="{{ route('localized.documents', ['locale' => $localeCode]) }}"
                >
                    {{ __('nav.items.documents') }}
                </a>
            </div>
            <div class="nav__item">
                <a
                    class="nav__link"
                    href="{{ route('localized.packages', ['locale' => $localeCode]) }}"
                >
                    {{ __('nav.items.packages') }}
                </a>
            </div>
            <div class="nav__item">
                <a
                    class="nav__link"
                    href="{{ route('localized.services', ['locale' => $localeCode]) }}"
                >
                    {{ __('nav.items.services') }}
                </a>
            </div>
            <div class="nav__item">
                <a
                    class="nav__link"
                    href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => 'tbilisi']) }}"
                >
                    {{ __('nav.items.cities') }}
                    <svg class="chev" viewBox="0 0 12 12" aria-hidden="true">
                        <path
                            d="M3 4.5l3 3 3-3"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </a>
                <div class="nav__menu">
                    <div class="wrap grid">
                        <div class="menu-col span-4">
                            <p class="t-label">{{ __('nav.items.cities') }}</p>
                            <a
                                href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => 'tbilisi']) }}"
                            >
                                {{ __('nav.cities_list.tbilisi') }}
                                <span class="ln-ltr" dir="ltr"
                                    >{{ __('site.pricing.from') }} 800 €</span
                                >
                            </a>
                            <a
                                href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => 'batumi']) }}"
                            >
                                {{ __('nav.cities_list.batumi') }}
                                <span class="ln-ltr" dir="ltr"
                                    >{{ __('site.pricing.from') }} 900 €</span
                                >
                            </a>
                            <a
                                href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => 'kutaisi']) }}"
                            >
                                {{ __('nav.cities_list.kutaisi') }}
                                <span class="ln-ltr" dir="ltr"
                                    >{{ __('site.pricing.from') }} 850 €</span
                                >
                            </a>
                        </div>
                        <div class="menu-col span-4">
                            <p class="t-label">{{ __('footer.sections.information') }}</p>
                            <a href="{{ route('localized.guide', ['locale' => $localeCode]) }}">
                                {{ __('nav.items.guide') }}
                                <span>{{ __('site.actions.open_guide') }}</span>
                            </a>
                            <a href="{{ route('localized.stories', ['locale' => $localeCode]) }}">
                                {{ __('nav.items.stories') }}
                                <span>{{ __('site.sections.stories') }}</span>
                            </a>
                            <a href="{{ route('localized.contacts', ['locale' => $localeCode]) }}">
                                {{ __('nav.items.contacts') }}
                                <span>{{ __('site.sections.contact') }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="nav__item">
                <a
                    class="nav__link"
                    href="{{ route('localized.blog.index', ['locale' => $localeCode]) }}"
                >
                    {{ __('nav.items.blog') }}
                </a>
            </div>
            <div class="nav__item">
                <a
                    class="nav__link"
                    href="{{ route('localized.about', ['locale' => $localeCode]) }}"
                >
                    {{ __('nav.items.about') }}
                </a>
            </div>
        </nav>

        <div class="ms-auto flex shrink-0 items-center gap-2">
            <div class="ln-nav-contacts hidden 2xl:inline-flex">
                @if ($whatsappUrl)
                    <a
                        class="ln-icon-btn"
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="WhatsApp"
                        data-cta-id="header-whatsapp"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M20.4 11.8a8.4 8.4 0 0 1-12.4 7.4L3 20.5l1.3-4.8A8.4 8.4 0 1 1 20.4 11.8Z" />
                        </svg>
                    </a>
                @endif
                @if ($telegramUrl)
                    <a
                        class="ln-icon-btn"
                        href="{{ $telegramUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Telegram"
                        data-cta-id="header-telegram"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="m21.4 3.4-3.2 16.1c-.2 1.1-.8 1.3-1.7.8l-4.8-3.6-2.3 2.2c-.3.3-.5.5-1 .5l.4-4.9 8.9-8.1c.4-.4-.1-.6-.6-.2L6.1 13.3 1.4 11.8c-1-.3-1-1 .2-1.5L20 3.2c.9-.3 1.7.2 1.4.2Z" />
                        </svg>
                    </a>
                @endif
            </div>

            <div class="relative" @click.outside="closeLang()">
                <button
                    type="button"
                    class="ln-lang-trigger"
                    @click="toggleLang()"
                    :aria-expanded="langOpen.toString()"
                    aria-haspopup="menu"
                    aria-label="{{ __('nav.language_switcher') }} ({{ strtoupper($localeCode) }})"
                >
                    <span class="uppercase">{{ $localeCode }}</span>
                    <svg width="12" height="12" viewBox="0 0 12 12" aria-hidden="true">
                        <path
                            d="M3 4.5l3 3 3-3"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </button>

                <div class="ln-lang-menu" role="menu" x-show="langOpen" x-cloak x-transition>
                    @foreach ($localeLinks as $item)
                        <a
                            href="{{ $item['url'] }}"
                            hreflang="{{ $item['locale']->hreflang() }}"
                            lang="{{ $item['locale']->value }}"
                            dir="{{ $item['locale']->direction() }}"
                            class="ln-lang-option"
                            role="menuitem"
                            @if ($item['active']) aria-current="true" @endif
                        >
                            <span>{{ $item['locale']->nativeLabel() }}</span>
                            <span
                                class="text-xs text-[#706963] uppercase"
                                >{{ $item['locale']->value }}</span
                            >
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="hidden items-center md:flex">
                <a
                    class="btn btn--primary"
                    href="{{ route('localized.documents', ['locale' => $localeCode]) }}?mode=plan#plan-form"
                    data-cta-id="header-cta-f01"
                >
                    {{ __('home.hero.cta_primary') }}
                </a>
            </div>

            <button
                type="button"
                class="ln-icon-btn lg:hidden"
                @click="toggleMobile()"
                :aria-expanded="mobileOpen.toString()"
                aria-controls="mobile-nav-drawer"
                aria-label="{{ __('nav.menu_open') }}"
            >
                <svg
                    x-show="!mobileOpen"
                    width="20"
                    height="20"
                    viewBox="0 0 20 20"
                    aria-hidden="true"
                >
                    <path d="M3 6h14M3 10h14M3 14h14" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                </svg>
                <svg
                    x-show="mobileOpen"
                    x-cloak
                    width="20"
                    height="20"
                    viewBox="0 0 20 20"
                    aria-hidden="true"
                >
                    <path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                </svg>
            </button>
        </div>
    </div>

    <div
        id="mobile-nav-drawer"
        class="ln-mobile-drawer lg:hidden"
        x-show="mobileOpen"
        x-cloak
        x-transition
        role="region"
        aria-label="{{ __('nav.menu_label') }}"
    >
        <div class="flex flex-col gap-1">
            <a
                class="ln-mobile-link"
                href="{{ route('localized.documents', ['locale' => $localeCode]) }}"
                @click="closeMobile()"
            >
                {{ __('nav.items.documents') }}
            </a>
            <a
                class="ln-mobile-link"
                href="{{ route('localized.packages', ['locale' => $localeCode]) }}"
                @click="closeMobile()"
            >
                {{ __('nav.items.packages') }}
            </a>
            <a
                class="ln-mobile-link"
                href="{{ route('localized.services', ['locale' => $localeCode]) }}"
                @click="closeMobile()"
            >
                {{ __('nav.items.services') }}
            </a>
            <a
                class="ln-mobile-link"
                href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => 'tbilisi']) }}"
                @click="closeMobile()"
            >
                {{ __('nav.cities_list.tbilisi') }}
            </a>
            <a
                class="ln-mobile-link"
                href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => 'batumi']) }}"
                @click="closeMobile()"
            >
                {{ __('nav.cities_list.batumi') }}
            </a>
            <a
                class="ln-mobile-link"
                href="{{ route('localized.city.show', ['locale' => $localeCode, 'slug' => 'kutaisi']) }}"
                @click="closeMobile()"
            >
                {{ __('nav.cities_list.kutaisi') }}
            </a>
            <a
                class="ln-mobile-link"
                href="{{ route('localized.blog.index', ['locale' => $localeCode]) }}"
                @click="closeMobile()"
            >
                {{ __('nav.items.blog') }}
            </a>
            <a
                class="ln-mobile-link"
                href="{{ route('localized.about', ['locale' => $localeCode]) }}"
                @click="closeMobile()"
            >
                {{ __('nav.items.about') }}
            </a>
            <a
                class="ln-mobile-link"
                href="{{ route('localized.contacts', ['locale' => $localeCode]) }}"
                @click="closeMobile()"
            >
                {{ __('nav.items.contacts') }}
            </a>
        </div>

        <div class="mt-6 flex flex-col gap-3">
            <a
                class="btn btn--primary w-full justify-center"
                href="{{ route('localized.documents', ['locale' => $localeCode]) }}?mode=plan#plan-form"
                @click="closeMobile()"
                data-cta-id="mobile-nav-cta-f01"
            >
                {{ __('home.hero.cta_primary') }}
            </a>
            <button
                type="button"
                class="btn btn--secondary w-full justify-center"
                @click="
                    closeMobile();
                    $dispatch('ln:open-f04', { topic: 'mobile-menu', ctaId: 'mobile-nav-f04' });
                "
            >
                {{ __('site.actions.ask_question') }}
            </button>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-[#EEE6D8] pt-5 text-sm">
            @if ($phone)
                <a
                    class="link ln-ltr"
                    dir="ltr"
                    href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}"
                >
                    {{ $phone }}
                </a>
            @endif
            @if ($whatsappUrl)
                <a class="link" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"
                    >WhatsApp</a
                >
            @endif
            @if ($telegramUrl)
                <a class="link" href="{{ $telegramUrl }}" target="_blank" rel="noopener noreferrer"
                    >Telegram</a
                >
            @endif
        </div>
    </div>
</header>

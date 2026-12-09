<!DOCTYPE html>
<html
    lang="{{ $currentLocale->value }}"
    dir="{{ $currentLocale->direction() }}"
    data-type="service"
    data-radius="sharp"
    data-buttons="arrow"
    data-motion
>
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="site-kind" content="other" />
    <meta name="page-type" content="service" />
    <meta name="theme-color" content="#FAF5EF" />

    <title>@yield ('title', __('site.meta.default_title'))</title>
    <meta name="description" content="@yield('description', __('site.meta.default_description'))" />

    <link rel="canonical" href="{{ $canonicalUrl }}" />
    @foreach ($hreflangAlternates as $hreflang => $alternateUrl)
        <link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $alternateUrl }}" />
    @endforeach

    <meta property="og:type" content="@yield('og_type', 'website')" />
    <meta property="og:site_name" content="{{ $siteSettings->brandName() }}" />
    <meta property="og:locale" content="{{ $currentLocale->ogLocale() }}" />
    @foreach ($ogAlternateLocales as $alternateOgLocale)
        <meta property="og:locale:alternate" content="{{ $alternateOgLocale }}" />
    @endforeach
    <meta property="og:url" content="{{ $canonicalUrl }}" />
    <meta
        property="og:title"
        content="@yield('og_title', trim($__env->yieldContent('title', __('site.meta.default_title'))))"
    />
    <meta
        property="og:description"
        content="@yield('og_description', trim($__env->yieldContent('description', __('site.meta.default_description'))))"
    />
    <meta
        property="og:image"
        content="@yield('og_image', url('/images/content/b13-wedding-ceremony.jpg'))"
    />
    @stack ('og_extra')
    <meta name="twitter:card" content="summary_large_image" />
    <meta
        name="twitter:title"
        content="@yield('og_title', trim($__env->yieldContent('title', __('site.meta.default_title'))))"
    />
    <meta
        name="twitter:description"
        content="@yield('og_description', trim($__env->yieldContent('description', __('site.meta.default_description'))))"
    />
    <meta
        name="twitter:image"
        content="@yield('og_image', url('/images/content/b13-wedding-ceremony.jpg'))"
    />

    <script type="application/ld+json">
        {!! $organizationJsonLd !!}
    </script>
    @stack ('json_ld')

    <link rel="icon" href="/favicon.svg" type="image/svg+xml" />
    <link rel="icon" href="/favicon.ico" sizes="any" />

    <link rel="stylesheet" href="/assets/system.css" />
    <link rel="stylesheet" href="/assets/ui/cards.css" />
    <link rel="stylesheet" href="/assets/motion/motion.css" />
    <link rel="stylesheet" href="/assets/layout/layout.css" />

    @vite (['resources/css/app.css', 'resources/js/app.js'])

    @include ('partials.fonts')

    <script>
        document.documentElement.classList.add('m-enter');
        setTimeout(() => document.documentElement.classList.add('m-enter-done'), 700);
    </script>
    @if (!empty($enableMoments))
        <script>
            document.documentElement.classList.add('mo-js');
            setTimeout(() => document.documentElement.classList.add('mo-safe'), 2500);
        </script>
        <link rel="modulepreload" href="/assets/moments/moments.js" />
        <link rel="modulepreload" href="/assets/moments/lib.js" />
        <link rel="modulepreload" href="/assets/moments/pinned-chapters/moment.js" />
        <link rel="modulepreload" href="/assets/moments/picture-develops/moment.js" />
    @endif

    @stack ('head')
</head>
<body
    data-locale="{{ $currentLocale->value }}"
    data-ga4-id="{{ $siteSettings->ga4MeasurementId() ?? '' }}"
    data-gtm-id="{{ $siteSettings->gtmId() ?? '' }}"
    data-gads-id="{{ $siteSettings->googleAdsId() ?? '' }}"
>
    <!-- type: service | site-kind: other
             deal: hero photo, nav nav-split, close close-photo, footer footer-dark, rhythm surface-pairs, buttons arrow, mark client-wordmark
             moments: pinned-chapters (#formats), picture-develops (#documents) -->

    <x-site.header />

    <main id="top">
        @yield ('content')
    </main>

    <x-site.footer />

    <x-site.modal-f04 />
    <x-site.consent-banner />

    <script type="module" src="/assets/system.js"></script>
    <script type="module" src="/assets/motion/motion.js"></script>
    <script type="module" src="/assets/layout/layout.js"></script>
    @stack ('scripts')
</body>
</html>

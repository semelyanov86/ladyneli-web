@php
    $firstSegment = request()->segment(1);
    $resolvedLocale = is_string($firstSegment)
        ? \App\Enums\Locale::tryFrom(strtolower($firstSegment))
        : null;
    $errorLocale = $resolvedLocale ?? \App\Enums\Locale::fromString(app()->getLocale());
    app()->setLocale($errorLocale->value);
    $localeCode = $errorLocale->value;
    $homeUrl = url('/' . $localeCode);
    $documentsUrl = url('/' . $localeCode . '/documents');
    $packagesUrl = url('/' . $localeCode . '/packages');
    $contactsUrl = url('/' . $localeCode . '/contacts');
@endphp

<!DOCTYPE html>
<html lang="{{ $localeCode }}" dir="{{ $errorLocale->direction() }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="robots" content="noindex, follow" />
    <meta name="theme-color" content="#FAF5EF" />
    <title>{{ __($titleKey, [], $localeCode) }} | Lady Neli</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml" />
    <link rel="icon" href="/favicon.ico" sizes="any" />
    @include ('partials.fonts', ['currentLocale' => $errorLocale])
    <style>
        :root {
            --bg: #faf5ef;
            --surface: #ffffff;
            --ink: #302923;
            --muted: #554e48;
            --accent: #984830;
            --accent-hover: #7f3a25;
            --border: #eee6d8;
            --field: #d9d8cf;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            min-height: 100svh;
            display: flex;
            flex-direction: column;
            background: var(--bg);
            color: var(--ink);
            font-family: var(--font-text, 'Noto Sans', system-ui, sans-serif);
            font-size: 16px;
            line-height: 1.6;
        }
        .err-header {
            border-bottom: 1px solid var(--border);
            background: var(--surface);
        }
        .err-wrap {
            width: 100%;
            max-width: 1120px;
            margin: 0 auto;
            padding: 0 24px;
        }
        .err-header__bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            min-height: 72px;
            flex-wrap: wrap;
        }
        .err-logo {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            direction: ltr;
        }
        .err-langs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .err-lang-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 40px;
            min-height: 40px;
            padding: 0 10px;
            border: 1px solid var(--border);
            border-radius: 4px;
            color: var(--ink);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .err-lang-link[aria-current='true'] {
            border-color: var(--accent);
            color: var(--accent);
            background: var(--bg);
        }
        .err-main {
            flex: 1;
            display: flex;
            align-items: center;
            padding: 56px 0;
        }
        .err-card {
            max-width: 680px;
            width: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 40px 32px;
        }
        .err-code {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 4px;
            background: #f3d9c8;
            color: var(--ink);
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.06em;
            direction: ltr;
        }
        .err-title {
            margin: 18px 0 12px;
            font-size: clamp(1.75rem, 3vw, 2.35rem);
            line-height: 1.2;
            font-weight: 700;
            color: var(--ink);
        }
        .err-text {
            margin: 0 0 28px;
            font-size: 1rem;
            color: var(--muted);
        }
        .err-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }
        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 12px 22px;
            border-radius: 4px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition:
                background-color 0.15s ease,
                border-color 0.15s ease;
        }
        .err-btn--primary {
            background: var(--accent);
            color: #ffffff;
            border: 1px solid var(--accent);
        }
        .err-btn--primary:hover {
            background: var(--accent-hover);
            border-color: var(--accent-hover);
        }
        .err-btn--secondary {
            background: var(--surface);
            color: var(--ink);
            border: 1px solid var(--field);
        }
        .err-btn--secondary:hover {
            border-color: var(--accent);
            color: var(--accent);
        }
        .err-footer {
            border-top: 1px solid var(--border);
            padding: 20px 0;
            font-size: 13px;
            color: var(--muted);
        }
        @media (max-width: 480px) {
            .err-card {
                padding: 28px 20px;
            }
            .err-btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header class="err-header">
        <div class="err-wrap err-header__bar">
            <a class="err-logo" href="{{ $homeUrl }}" dir="ltr" aria-label="Lady Neli">
                <img
                    src="/images/brand/Lady-Neli-Wordmark.svg"
                    alt="Lady Neli"
                    width="115"
                    height="32"
                    decoding="async"
                />
            </a>
            <nav class="err-langs" aria-label="{{ __('nav.language_switcher') }}">
                @foreach (\App\Enums\Locale::supported() as $supported)
                    <a
                        class="err-lang-link"
                        href="{{ url('/' . $supported->value) }}"
                        hreflang="{{ $supported->hreflang() }}"
                        lang="{{ $supported->value }}"
                        @if ($supported === $errorLocale) aria-current="true" @endif
                    >
                        {{ $supported->value }}
                    </a>
                @endforeach
            </nav>
        </div>
    </header>

    <main class="err-main">
        <div class="err-wrap">
            <section class="err-card" aria-labelledby="error-heading">
                <span class="err-code" dir="ltr">{{ $errorCode }}</span>
                <h1 id="error-heading" class="err-title">{{ __($titleKey, [], $localeCode) }}</h1>
                <p class="err-text">{{ __($textKey, [], $localeCode) }}</p>
                <div class="err-actions">
                    <a class="err-btn err-btn--primary" href="{{ $homeUrl }}">
                        {{ __('site.errors.back_home') }}
                    </a>
                    <a class="err-btn err-btn--secondary" href="{{ $documentsUrl }}">
                        {{ __('nav.items.documents') }}
                    </a>
                    <a class="err-btn err-btn--secondary" href="{{ $packagesUrl }}">
                        {{ __('nav.items.packages') }}
                    </a>
                    <a class="err-btn err-btn--secondary" href="{{ $contactsUrl }}">
                        {{ __('nav.items.contacts') }}
                    </a>
                </div>
            </section>
        </div>
    </main>

    <footer class="err-footer">
        <div class="err-wrap">
            {{
                __('footer.copyright', [
                    'year' => now()->year,
                ])
            }}
        </div>
    </footer>
</body>
</html>

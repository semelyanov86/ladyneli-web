@props ([
    'items' => [],
])

@php
    $localeCode = $currentLocale->value;
    $breadcrumbJsonLd = $structuredData->encode(
        $structuredData->breadcrumbs($currentLocale, $items, $canonicalUrl),
    );
@endphp

@push ('json_ld')
    <script type="application/ld+json">
        {!! $breadcrumbJsonLd !!}
    </script>
@endpush

<nav class="ln-breadcrumbs" aria-label="{{ __('pages.breadcrumbs.label') }}">
    <ol>
        <li>
            <a href="{{ route('localized.home', ['locale' => $localeCode]) }}">
                {{ __('pages.breadcrumbs.home') }}
            </a>
        </li>
        @foreach ($items as $item)
            <li aria-hidden="true" class="ln-breadcrumbs__sep">/</li>
            <li>
                @if (!empty($item['url']))
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @else
                    <span aria-current="page">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

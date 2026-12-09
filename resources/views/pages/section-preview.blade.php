@extends ('layouts.app')

@section ('title', $heading . ' — Lady Neli')
@section ('description', $lead ?: __('site.meta.default_description'))

@section ('content')
    @php
        $localeCode = $currentLocale->value;
    @endphp

    <section class="section" style="height: auto; min-height: 70svh" aria-labelledby="page-h">
        <div class="wrap flex flex-col gap-8">
            <div class="section-head !mb-0">
                <h1 id="page-h" class="text-4xl font-bold text-[#302923]">{{ $heading }}</h1>
                @if ($lead !== '')
                    <p class="t-lead">{{ $lead }}</p>
                @endif
            </div>

            @if (!empty($bodyHtml))
                <div class="max-w-3xl space-y-4 text-base leading-relaxed text-[#302923]">
                    {!! $bodyHtml !!}
                </div>
            @endif

            @if (!empty($packages))
                <div class="grid">
                    @foreach ($packages as $package)
                        <article class="card ln-card span-6" id="{{ $package->slug }}">
                            <h2 class="m-0 text-xl font-semibold text-[#302923]">
                                {{
                                    $package->getTranslation(
                                        'title',
                                        $currentLocale,
                                    )
                                }}
                            </h2>
                            <p class="m-0 text-2xl font-bold text-[#984830]">
                                <x-site.price
                                    :amount="$package->price_eur"
                                    :is-from="$package->price_is_from"
                                />
                            </p>
                            <p class="m-0 text-sm text-[#302923]">
                                {{
                                    $package->getTranslation('description', $currentLocale) ?:
                                        $package->getTranslation('pitch', $currentLocale)
                                }}
                            </p>
                        </article>
                    @endforeach
                </div>
            @endif

            @if (!empty($addonServices))
                <ul class="ln-addon-rows max-w-3xl">
                    @foreach ($addonServices as $service)
                        <li>
                            <div>
                                <p class="m-0 text-base font-medium text-[#302923]">
                                    {{
                                        $service->getTranslation(
                                            'title',
                                            $currentLocale,
                                        )
                                    }}
                                </p>
                                @if ($service->getTranslation('description', $currentLocale))
                                    <p class="mt-1 mb-0 text-sm text-[#706963]">
                                        {{
                                            $service->getTranslation(
                                                'description',
                                                $currentLocale,
                                            )
                                        }}
                                    </p>
                                @endif
                            </div>
                            <x-site.price
                                class="shrink-0 text-base font-semibold text-[#984830]"
                                :amount="$service->price_eur"
                                :is-from="$service->price_is_from"
                                :unit="$service->price_unit"
                            />
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (!empty($posts))
                <div class="grid">
                    @foreach ($posts as $post)
                        <article class="card ln-card span-4">
                            <h2 class="m-0 text-lg font-semibold text-[#302923]">
                                <a
                                    class="text-inherit no-underline"
                                    href="{{ route('localized.blog.show', ['locale' => $localeCode, 'slug' => $post->slug]) }}"
                                >
                                    {{
                                        $post->getTranslation(
                                            'title',
                                            $currentLocale,
                                        )
                                    }}
                                </a>
                            </h2>
                            <p class="m-0 flex-1 text-sm text-[#706963]">
                                {{
                                    $post->getTranslation(
                                        'lead',
                                        $currentLocale,
                                    )
                                }}
                            </p>
                            <a
                                class="link text-sm"
                                href="{{ route('localized.blog.show', ['locale' => $localeCode, 'slug' => $post->slug]) }}"
                            >
                                {{ __('site.actions.read_article') }}
                            </a>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="pt-4">
                <a class="link" href="{{ route('localized.home', ['locale' => $localeCode]) }}">
                    {{ __('site.errors.back_home') }}
                </a>
            </div>
        </div>
    </section>
@endsection

@extends ('layouts.app')

@section ('title', __('home.credits_page.title') . ' — Lady Neli')
@section ('description', __('home.credits_page.lead'))

@section ('content')
    <section class="section" style="height: auto; min-height: 70svh" aria-labelledby="credits-h">
        <div class="wrap flex flex-col gap-8">
            <div class="section-head !mb-0">
                <h1 id="credits-h" class="text-4xl font-bold text-[#302923]">
                    {{ __('home.credits_page.title') }}
                </h1>
                <p class="t-lead">{{ __('home.credits_page.lead') }}</p>
            </div>

            <ul class="ln-addon-rows max-w-3xl">
                @foreach ($credits as $credit)
                    <li>
                        <div>
                            <p class="m-0 text-base font-medium text-[#302923]">
                                {{
                                    $credit['alt'] ??
                                        ($credit['file'] ?? '')
                                }}
                            </p>
                            <p class="mt-1 mb-0 text-sm text-[#706963]">
                                {{ $credit['by'] ?? '' }} · {{ $credit['licence'] ?? '' }} · {{ $credit['source'] ?? 'Wikimedia Commons' }}
                            </p>
                        </div>
                        @if (!empty($credit['page']))
                            <a
                                class="link shrink-0 text-sm"
                                href="{{ $credit['page'] }}"
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                Wikimedia Commons
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>

            <div class="pt-4">
                <a
                    class="link"
                    href="{{ route('localized.home', ['locale' => $currentLocale->value]) }}"
                >
                    {{ __('site.errors.back_home') }}
                </a>
            </div>
        </div>
    </section>
@endsection

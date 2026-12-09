<aside
    x-data="consentBanner"
    x-show="visible"
    x-cloak
    x-transition
    class="ln-consent-banner"
    role="region"
    aria-label="{{ __('site.cookies.title') }}"
>
    <div class="flex flex-col gap-3">
        <div>
            <p class="m-0 text-base font-semibold text-[#302923]">{{ __('site.cookies.title') }}</p>
            <p class="mt-1 mb-0 text-sm text-[#706963]">{{ __('site.cookies.description') }}</p>
        </div>

        <div x-show="showSettings" x-cloak class="grid gap-2 border-t border-[#EEE6D8] pt-2">
            <label class="flex min-h-[44px] items-center justify-between gap-3 text-sm">
                <span>{{ __('site.cookies.necessary') }}</span>
                <input type="checkbox" checked disabled class="h-4 w-4 accent-[#984830]" />
            </label>
            <label
                class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3 text-sm"
            >
                <span>{{ __('site.cookies.analytics') }}</span>
                <input type="checkbox" x-model="analytics" class="h-4 w-4 accent-[#984830]" />
            </label>
            <label
                class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3 text-sm"
            >
                <span>{{ __('site.cookies.marketing') }}</span>
                <input type="checkbox" x-model="marketing" class="h-4 w-4 accent-[#984830]" />
            </label>
        </div>

        <div class="flex flex-wrap items-center gap-2 pt-1">
            <button type="button" class="btn btn--primary" @click="acceptAll()">
                {{ __('site.cookies.accept_all') }}
            </button>
            <button type="button" class="btn btn--secondary" @click="necessaryOnly()">
                {{ __('site.cookies.necessary_only') }}
            </button>
            <button
                type="button"
                class="btn btn--secondary"
                x-show="!showSettings"
                @click="showSettings = true"
            >
                {{ __('site.cookies.settings') }}
            </button>
            <button
                type="button"
                class="btn btn--primary"
                x-show="showSettings"
                x-cloak
                @click="savePreferences()"
            >
                {{
                    __(
                        'site.cookies.save_preferences',
                    )
                }}
            </button>
        </div>
    </div>
</aside>

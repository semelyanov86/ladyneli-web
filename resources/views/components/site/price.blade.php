@props (['amount', 'isFrom' => false, 'unit' => null,])

@php
    $numeric = (float) $amount;
    $formatted = number_format($numeric, 0, '.', ' ');
    $unitLabel =
        is_string($unit) && $unit !== '' && $unit !== 'per_order' && $unit !== 'per_couple'
            ? __('site.pricing.units.' . $unit)
            : null;
@endphp

<span
    {{
        $attributes->merge([
            'class' => 'inline-flex items-baseline gap-1',
        ])
    }}
>
    @if ($isFrom)
        <span>{{ __('site.pricing.from') }}</span>
    @endif
    <span class="ln-ltr" dir="ltr">{{ $formatted }}&nbsp;€</span>
    @if (is_string($unitLabel) &&
        $unitLabel !== '' &&
        !str_starts_with($unitLabel, 'site.pricing.units.'))
        <span class="text-sm font-normal text-[#554E48]">/ {{ $unitLabel }}</span>
    @endif
</span>

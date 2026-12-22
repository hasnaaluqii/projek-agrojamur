@props([
    'label',
    'value',
    'unit' => null,
    'icon' => null,
    'trend' => null,
    'trendText' => '',
    'chip' => null,
    'chipIcon' => null,
])

@php
    $adaTrend = $trend !== null;
    $naik = $adaTrend && $trend >= 0;
@endphp

<section {{ $attributes->merge(['class' => 'hero']) }}>
    <div class="hero__top">
        <div>
            <p class="hero__label">{{ $label }}</p>

            <div class="hero__value">
                <span class="hero__number">{{ $value }}</span>

                @if ($unit)
                    <span class="hero__unit">{{ $unit }}</span>
                @endif
            </div>
        </div>

        @isset($aside)
            <div class="hero__aside">{{ $aside }}</div>
        @endisset
    </div>

    @if ($adaTrend)
        <span class="hero__chip {{ $naik ? 'hero__chip--up' : 'hero__chip--down' }}">
            {{ ($naik ? '+' : '').angka($trend, 1) }}% {{ $trendText }}
        </span>
    @elseif ($chip)
        <span class="hero__chip">{{ $chip }}</span>
    @endif

    @if (trim($slot) !== '')
        <div class="hero__footer">{{ $slot }}</div>
    @endif
</section>

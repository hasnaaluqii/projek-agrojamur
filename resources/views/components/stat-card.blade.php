@props([
    'label',
    'value',
    'unit' => null,
    'caption' => null,
    'captionVariant' => 'default',
    'icon' => null,
    'badge' => null,
    'badgeVariant' => 'soft',
    'variant' => 'default',
    'href' => null,
])

@php
    $tag = $href ? 'a' : 'div';

    $kelas = 'stat'.(
        $variant !== 'default' ? ' stat--'.$variant : ''
    );
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => $kelas]) }}>

    <div class="stat__top">

        <span class="stat__label">{{ $label }}</span>

        @if ($badge)
            <x-badge :variant="$badgeVariant">
                {{ $badge }}
            </x-badge>
        @endif

    </div>

    <span class="stat__value">
        {{ $value }}

        @if ($unit)
            <small>{{ $unit }}</small>
        @endif
    </span>

    @if ($caption)
        <span class="stat__caption{{ $captionVariant !== 'default' ? ' stat__caption--'.$captionVariant : '' }}">
            {{ $caption }}
        </span>
    @endif

    {{ $slot }}

</{{ $tag }}>
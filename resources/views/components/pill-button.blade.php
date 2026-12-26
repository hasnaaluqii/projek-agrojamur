{{-- Komponen tombol utama aplikasi --}}

@props([
    'variant' => 'primary',
    'type' => 'submit',
    'href' => null,
    'icon' => null,
    'iconRight' => null,
    'block' => true,
    'size' => 'md',
    'loadingText' => null,
])

@php
    $kelas = 'btn btn--'.$variant
        .($block ? ' btn--block' : '')
        .match ($size) {
            'sm' => ' btn--sm',
            'lg' => ' btn--lg',
            default => '',
        };
@endphp

@if ($href)

    <a href="{{ $href }}"
       {{ $attributes->merge(['class' => $kelas]) }}>
        <span>{{ $slot }}</span>
    </a>

@else

    <button type="{{ $type }}"
        {{ $attributes->merge(['class' => $kelas]) }}

        @if ($loadingText)
            data-loading-text="{{ $loadingText }}"
        @endif
    >
        <span>{{ $slot }}</span>
    </button>

@endif
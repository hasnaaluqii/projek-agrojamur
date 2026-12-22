@props([
    'file',
    'alt',
    'icon' => null,
    'opsional' => false,
])

@php
    $ada = is_file(public_path('images/'.$file));
@endphp

@if (! $ada && $opsional)

    {{-- Foto tidak tersedia, tidak menampilkan apa pun --}}

@elseif ($ada)

    <figure {{ $attributes->merge(['class' => 'foto']) }}
            style="margin:0">

        <img
            src="{{ asset('images/'.$file) }}?v={{ filemtime(public_path('images/'.$file)) }}"
            alt="{{ $alt }}"
            loading="lazy"
            decoding="async"
        >

    </figure>

@else

    <div {{ $attributes->merge([
        'class' => 'foto foto--kosong'
    ]) }}
         role="img"
         aria-label="{{ $alt }}">

        @if ($icon)
            <i data-lucide="{{ $icon }}"
               aria-hidden="true"></i>
        @endif

    </div>

@endif
{{-- Komponen badge untuk status --}}

@props([
    'variant' => 'success',
    'icon' => null,
])

<span {{ $attributes->merge([
    'class' => 'badge badge--'.$variant
]) }}>
    {{ $slot }}
</span>

@props([
    'variant' => 'danger',
    'layout' => null,
    'eyebrow' => null,
    'title' => null,
    'icon' => null,
])

@php
    $layout = $layout ??
        ($variant === 'danger' ? 'stack' : 'row');

    $ikonDefault = [
        'danger' => 'triangle-alert',
        'warning' => 'triangle-alert',
        'success' => 'check',
        'info' => 'info',
    ];
@endphp

<div {{ $attributes->merge([
    'class' => 'alert alert--'.$variant.
        ($layout === 'stack' ? ' alert--stack' : '')
]) }} role="alert">

    <div class="alert__main">

        <div class="alert__body">

            @if ($eyebrow)
                <span class="alert__eyebrow">
                    {{ $eyebrow }}
                </span>
            @endif

            @if ($title)
                <strong class="alert__title">
                    {{ $title }}
                </strong>
            @endif

            @if (trim($slot) !== '')
                <div class="alert__text">
                    {{ $slot }}
                </div>
            @endif

        </div>

    </div>

    @isset($actions)

        <div class="alert__actions">
            {{ $actions }}
        </div>

    @endisset

</div>
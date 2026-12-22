@props([
    'title',
    'meta' => null,
    'value' => null,
    'valueClass' => '',
    'icon' => null,
    'initials' => null,
    'variant' => 'default',
    'href' => null,
])

<div {{ $attributes->merge(['class' => 'history-item']) }}>

    @if ($initials)
        <span class="history-item__icon--initials" aria-hidden="true">
            {{ $initials }}
        </span>
    @endif

    <div class="history-item__body">

        @if ($href)
            <a href="{{ $href }}" class="history-item__title">
                {{ $title }}
            </a>
        @else
            <p class="history-item__title">{{ $title }}</p>
        @endif

        @if ($meta)
            <p class="history-item__meta">{{ $meta }}</p>
        @endif

        {{ $slot }}
    </div>

    @if ($value !== null)
        <span class="history-item__value {{ $valueClass }}">
            {{ $value }}
        </span>
    @endif

    @isset($actions)
        <div class="history-item__actions">
            {{ $actions }}
        </div>
    @endisset

</div>
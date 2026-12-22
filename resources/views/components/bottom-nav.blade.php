{{-- Navigasi bawah untuk HP dan tablet --}}

@php
    $menu = config(
        'agro.menu.'.auth()->user()->divisi,
        []
    );
@endphp

<nav class="bottom-nav" aria-label="Menu utama">

    @foreach ($menu as $item)

        @php
            $aktif = request()->routeIs(...$item['active']);
        @endphp

        <a href="{{ route($item['route']) }}"
           class="bottom-nav__item{{ $aktif ? ' is-active' : '' }}"
           @if ($aktif) aria-current="page" @endif>

            <span>{{ $item['label'] }}</span>

        </a>

    @endforeach

</nav>
{{-- Sidebar desktop berdasarkan role pengguna --}}

@php
    $user = auth()->user();

    $menu = config('agro.menu.'.$user->divisi, []);

    $tambahan = $user->isOwner()
        ? config('agro.menu_owner_tambahan', [])
        : [];
@endphp

<aside class="sidebar" aria-label="Navigasi samping">

    <div class="sidebar__brand">
        <img src="{{ logo_url() }}" alt="Logo Oyster">

        <div>
            <strong>{{ config('agro.nama_usaha') }}</strong>
            <small>Kebun Jamur Tiram Pabuaran, Purwokerto</small>
        </div>
    </div>

    <p class="sidebar__section">
        Menu {{ $user->labelRole() }}
    </p>

    <nav class="sidebar__nav">

        @foreach ($menu as $item)

            @php
                $aktif = request()->routeIs(...$item['active']);
            @endphp

            <a href="{{ route($item['route']) }}"
               class="sidebar__link{{ $aktif ? ' is-active' : '' }}"
               @if ($aktif) aria-current="page" @endif>

                <span>{{ $item['label'] }}</span>

            </a>

        @endforeach

    </nav>

    @if (count($tambahan))

        <p class="sidebar__section">Kelola</p>

        <nav class="sidebar__nav">

            @foreach ($tambahan as $item)

                @php
                    $aktif = request()->routeIs(...$item['active']);
                @endphp

                <a href="{{ route($item['route']) }}"
                   class="sidebar__link{{ $aktif ? ' is-active' : '' }}">

                    <span>{{ $item['label'] }}</span>

                </a>

            @endforeach

        </nav>

    @endif

    <div class="sidebar__bottom">

        <a href="{{ route('profil.edit') }}"
           class="sidebar__profile">

            @if ($user->foto_profil)

                <img class="sidebar__avatar"
                     src="{{ $user->fotoUrl() }}"
                     alt="">

            @else

                <span class="sidebar__avatar" aria-hidden="true">
                    {{ $user->inisial() }}
                </span>

            @endif

            <div>
                <strong>{{ $user->nama_lengkap }}</strong>
                <small>Akses: {{ $user->labelRole() }}</small>
            </div>

        </a>

        <form method="POST"
              action="{{ route('logout') }}"
              data-confirm="Anda akan keluar dari sistem."
              data-confirm-title="Keluar Akun?"
              data-confirm-button="Ya, keluar"
              data-confirm-variant="danger">

            @csrf

            <x-pill-button
                variant="danger-soft"
                size="sm"
                icon="log-out"
                class="sidebar__logout">

                Keluar Akun

            </x-pill-button>

        </form>

    </div>

</aside>
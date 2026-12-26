@props([
    'title',
    'label' => null,
    'subtitle' => null,
    'badge' => null,
    'badgeIcon' => null,
    'userChip' => null,
    'notif' => null,
    'notifHref' => '#',
])

@php
    $user = auth()->user();

    $tampilChip = $userChip ?? ($badge === null);

    $teksSubjudul = $subtitle === false
        ? null
        : ($subtitle ?? ($label ? null : config('agro.nama_usaha')));
@endphp

<header {{ $attributes->merge(['class' => 'app-header']) }}>

    <img class="app-header__logo"
         src="{{ logo_url() }}"
         alt="Logo Oyster">

    <div class="app-header__text">

        @if ($label)
            <p class="app-header__label">{{ $label }}</p>
        @endif

        <h1 class="app-header__title">{{ $title }}</h1>

        @if ($teksSubjudul)
            <p class="app-header__subtitle">
                {{ $teksSubjudul }}
            </p>
        @endif

    </div>

    <div class="app-header__right">

        {{ $actions ?? '' }}

        @if ($notif !== null)

            <a href="{{ $notifHref }}"
               class="icon-btn"
               aria-label="Notifikasi{{ $notif ? ' (ada peringatan)' : '' }}">

                <i data-lucide="bell"></i>

                @if ($notif)
                    <span class="icon-btn__dot"></span>
                @endif

            </a>

        @endif

        @if ($badge)

            <x-badge variant="header" :icon="$badgeIcon">
                {{ $badge }}
            </x-badge>

        @endif

        @if ($tampilChip && $user)

            <a href="{{ route('profil.edit') }}"
               class="chip-user"
               title="Buka Profil & Akun">

                @if ($user->foto_profil)

                    <img class="chip-user__avatar"
                         src="{{ $user->fotoUrl() }}"
                         alt="">

                @else

                    <span class="chip-user__avatar"
                          aria-hidden="true">
                        {{ $user->inisial() }}
                    </span>

                @endif

                <span class="chip-user__name">
                    {{ $user->namaDepan() }}
                </span>

                <span class="chip-user__role">
                    {{ $user->labelRole() }}
                </span>

            </a>

        @endif

    </div>

</header>
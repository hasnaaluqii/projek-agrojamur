@extends('layouts.auth')

@section('title', 'Masuk')

@section('body_class', 'auth-body--login')

{{--
    Halaman login Agro Jamur Pabuaran.

    Satu halaman untuk tiga peran:
    Owner, Farm, dan Office.

    Placeholder username berubah sesuai peran.
--}}

@php
    $peran = [
        'owner' => [
            'label' => 'Owner',
            'attrs' => [
                'data-placeholder' => 'Nama Owner',
                'data-akses' => 'Owner',
            ],
        ],

        'farm' => [
            'label' => 'Farm',
            'attrs' => [
                'data-placeholder' => 'Nama Petugas Farm',
                'data-akses' => 'Farm',
            ],
        ],

        'office' => [
            'label' => 'Office',
            'attrs' => [
                'data-placeholder' => 'Nama Staf Office',
                'data-akses' => 'Office',
            ],
        ],
    ];

    $roleAktif = array_key_exists(
        old('role', $role),
        $peran
    )
        ? old('role', $role)
        : 'owner';
@endphp

{{-- Foto kumbung ditampilkan jika tersedia --}}

@if (is_file(public_path('images/foto-kumbung.webp')))

    @section('aside')

        <x-foto
            file="foto-kumbung.webp"
            alt="Rak baglog jamur tiram di dalam kumbung Pabuaran"
        />

        <div class="auth-side__text">

            <h1 class="auth-side__title">
                {{ config('agro.nama_usaha') }}
            </h1>

            <p class="auth-side__sub">
                Kebun Jamur Tiram Pabuaran, Purwokerto
            </p>

        </div>

    @endsection

@endif

@section('content')

    {{-- Logo dan nama usaha --}}

    <div class="auth-brand">

        <img
            class="auth-brand__logo"
            src="{{ logo_url() }}"
            alt="Logo Oyster – {{ config('agro.nama_usaha') }}"
        >

        <h1 class="auth-brand__title">
            {{ config('agro.nama_usaha') }}
        </h1>

        <p class="auth-brand__subtitle">
            Kebun Jamur Tiram Pabuaran, Purwokerto
        </p>

    </div>

    {{-- Form login --}}

    <form
        method="POST"
        action="{{ route('login.store') }}"
        id="form-login"
        novalidate
    >

        @csrf

        <div class="auth-panel">

            {{-- Pilihan role --}}

            <div class="form-group">

                <span class="form-label" id="label-peran">
                    Masuk sebagai
                </span>

                <x-segmented
                    name="role"
                    :options="$peran"
                    :value="$roleAktif"
                    aria-labelledby="label-peran"
                />

            </div>

            {{-- Username --}}

            <div class="form-group">

                <label class="form-label" for="username">
                    Nama Pengguna
                </label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    value="{{ old('username') }}"
                    class="form-control @error('username') is-invalid @enderror"
                    placeholder="{{ $peran[$roleAktif]['attrs']['data-placeholder'] }}"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    required
                    autofocus
                >

                @error('username')

                    <p class="form-error">
                        {{ $message }}
                    </p>

                @enderror

            </div>

            {{-- Password --}}

            <div class="form-group">

                <label class="form-label" for="password">
                    Kata Sandi
                </label>

                <div class="input-group">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Masukkan kata sandi"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="input-group__btn"
                        data-toggle-password="#password"
                        aria-label="Tampilkan kata sandi"
                    >

                        <i data-lucide="eye"></i>

                    </button>

                </div>

                @error('password')

                    <p class="form-error">
                        {{ $message }}
                    </p>

                @enderror

            </div>

            {{-- Ingat Saya dan Lupa Kata Sandi --}}

            <div class="auth-row">

                <label class="check">

                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                    >

                    Ingat Saya

                </label>

                <a
                    href="{{ route('password.lupa') }}"
                    id="link-lupa"
                >
                    Lupa Kata Sandi?
                </a>

            </div>

            {{-- Tombol login --}}

            <x-pill-button
                size="lg"
                loading-text="Memeriksa..."
            >

                Masuk ke Sistem

            </x-pill-button>

        </div>

    </form>

@endsection

{{-- JavaScript untuk pilihan role --}}

@push('scripts')

<script>
    (function () {
        const username = document.getElementById('username');

        const lupa = document.getElementById('link-lupa');

        const dasarLupa = lupa.getAttribute('href');

        // Placeholder username mengikuti role yang dipilih.
        document.querySelectorAll('input[name="role"]')
            .forEach(function (radio) {

                radio.addEventListener('change', function () {
                    username.placeholder =
                        radio.dataset.placeholder;
                });

            });

        // Membawa username ke halaman lupa kata sandi.
        lupa.addEventListener('click', function (e) {

            if (username.value.trim() !== '') {

                e.preventDefault();

                window.location.href =
                    dasarLupa +
                    '?username=' +
                    encodeURIComponent(username.value.trim());
            }

        });

    })();
</script>

@endpush
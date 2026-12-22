@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi')

@section('content')

    {{-- Logo dan judul halaman --}}

    <div class="auth-brand">

        <img
            class="auth-brand__logo"
            src="{{ logo_url() }}"
            alt="Logo Oyster"
        >

        <h1 class="auth-brand__title">
            Lupa Kata Sandi?
        </h1>

        <p class="auth-brand__subtitle">
            {{ config('agro.nama_usaha') }}
        </p>

    </div>

    <div class="auth-panel">

        {{-- Informasi reset password --}}

        <x-alert-card
            variant="info"
            title="Reset kata sandi dilakukan oleh Owner"
            icon="shield-check"
        >

            Sistem ini tidak memakai email.

            Hubungi Owner melalui WhatsApp, lalu Owner akan
            mereset kata sandi Anda dari menu

            <strong>Kelola Karyawan</strong>.

        </x-alert-card>

        {{-- Input username --}}

        <div class="form-group">

            <label
                class="form-label"
                for="username"
            >
                Nama Pengguna Anda
            </label>

            <input
                type="text"
                id="username"
                value="{{ $username }}"
                class="form-control"
                placeholder="Contoh: siti_farm"
                autocapitalize="none"
                spellcheck="false"
                maxlength="50"
            >

            <p class="form-hint">
                Nama pengguna akan disertakan otomatis
                pada pesan WhatsApp.
            </p>

        </div>

        {{-- Tombol WhatsApp Owner --}}

        <x-pill-button
            variant="wa"
            icon="message-circle"
            :href="wa_link(
                $waOwner,
                'Halo Owner, saya lupa kata sandi akun Agro Jamur Pabuaran. Username: '.($username ?: '-')
            )"
            id="btn-wa"
            target="_blank"
            rel="noopener"
        >

            Hubungi Owner via WhatsApp

        </x-pill-button>

        {{-- Tombol kembali ke login --}}

        <x-pill-button
            variant="ghost"
            icon="arrow-left"
            :href="route('login')"
        >

            Kembali ke Halaman Masuk

        </x-pill-button>

    </div>

@endsection

{{-- JavaScript untuk memperbarui pesan WhatsApp --}}


@push('scripts')
<script>
    (function () {
        const input = document.getElementById('username');
        const tombol = document.getElementById('btn-wa');
        const nomor = @json($waOwner);

        function perbarui() {
            const pesan =
                'Halo Owner, saya lupa kata sandi akun Agro Jamur Pabuaran. Username: ' +
                (input.value.trim() || '-');

            tombol.href = 'https://wa.me/' + nomor + '?text=' +
                encodeURIComponent(pesan);
        }

        input.addEventListener('input', perbarui);
        perbarui();
    })();
</script>
@endpush



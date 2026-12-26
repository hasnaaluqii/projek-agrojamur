@extends('layouts.app')

@section('title', 'Tambah Karyawan')

@section('content')

<x-app-header
    title="Tambah Karyawan"
    subtitle="Daftarkan akun Farm atau Office"
/>

<section class="card">

    <form
        method="POST"
        action="{{ route('owner.karyawan.store') }}"
        class="stack"
    >
        @csrf

        <div class="form-group">
            <label class="form-label" for="nama_lengkap">
                Nama Lengkap
            </label>

            <input
                type="text"
                name="nama_lengkap"
                id="nama_lengkap"
                class="form-control"
                value="{{ old('nama_lengkap') }}"
                required
            >

            @error('nama_lengkap')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="username">
                Username
            </label>

            <input
                type="text"
                name="username"
                id="username"
                class="form-control"
                value="{{ old('username') }}"
                required
            >

            @error('username')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="no_whatsapp">
                Nomor WhatsApp
            </label>

            <input
                type="text"
                name="no_whatsapp"
                id="no_whatsapp"
                class="form-control"
                placeholder="08xxxxxxxxxx"
                value="{{ old('no_whatsapp') }}"
                required
            >

            @error('no_whatsapp')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="divisi">
                Divisi
            </label>

            <select
                name="divisi"
                id="divisi"
                class="form-control"
                required
            >
                <option value="">Pilih Divisi</option>

                <option value="farm"
                    @selected(old('divisi') === 'farm')>
                    Farm
                </option>

                <option value="office"
                    @selected(old('divisi') === 'office')>
                    Office
                </option>
            </select>

            @error('divisi')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="jabatan">
                Jabatan
            </label>

            <input
                type="text"
                name="jabatan"
                id="jabatan"
                class="form-control"
                value="{{ old('jabatan') }}"
                required
            >

            @error('jabatan')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password">
                Kata Sandi
            </label>

            <input
                type="password"
                name="password"
                id="password"
                class="form-control"
                minlength="8"
                required
            >

            @error('password')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="password_confirmation">
                Konfirmasi Kata Sandi
            </label>

            <input
                type="password"
                name="password_confirmation"
                id="password_confirmation"
                class="form-control"
                minlength="8"
                required
            >
        </div>

        <x-pill-button loading-text="Menyimpan...">
            Simpan Karyawan
        </x-pill-button>

        <x-pill-button
            variant="ghost"
            :href="route('owner.karyawan.index')"
        >
            Batal
        </x-pill-button>

    </form>

</section>

@endsection
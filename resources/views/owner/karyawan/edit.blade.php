@extends('layouts.app')

@section('title', 'Edit Karyawan')

@section('content')

<x-app-header
    title="Edit Karyawan"
    subtitle="Perbarui informasi karyawan"
/>

<section class="card">

    <form
        method="POST"
        action="{{ route('owner.karyawan.update', $karyawan) }}"
        class="stack"
    >
        @csrf
        @method('PUT')

        <div class="form-group">
            <label class="form-label" for="nama_lengkap">
                Nama Lengkap
            </label>

            <input
                type="text"
                name="nama_lengkap"
                id="nama_lengkap"
                class="form-control"
                value="{{ old('nama_lengkap', $karyawan->nama_lengkap) }}"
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
                value="{{ old('username', $karyawan->username) }}"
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
                value="{{ old('no_whatsapp', $karyawan->no_whatsapp) }}"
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
                <option value="farm"
                    @selected(old('divisi', $karyawan->divisi) === 'farm')>
                    Farm
                </option>

                <option value="office"
                    @selected(old('divisi', $karyawan->divisi) === 'office')>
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
                value="{{ old('jabatan', $karyawan->jabatan) }}"
                required
            >

            @error('jabatan')
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>

        <x-pill-button loading-text="Menyimpan...">
            Simpan Perubahan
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
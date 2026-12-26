@extends('layouts.app')

@section('title', 'Kelola Karyawan')

@section('content')

    {{-- Password sementara setelah reset --}}
    @if (session('password_baru'))
        <x-alert-card
            variant="warning"
            title="Password Sementara Karyawan"
        >
            <p>
                Password baru untuk
                <strong>{{ session('nama_karyawan') }}</strong>:
            </p>

            <p class="mono">
                <strong>{{ session('password_baru') }}</strong>
            </p>

            <p>
                Salin password ini sekarang dan berikan
                langsung kepada karyawan yang bersangkutan.
                Jangan membagikannya ke grup WhatsApp.
            </p>
        </x-alert-card>
    @endif

    {{-- Header halaman --}}
    <x-app-header
        title="Kelola Karyawan"
        subtitle="Kelola akun petugas Farm dan Office"
    />

    {{-- ========================================= --}}
    {{-- STATISTIK KARYAWAN --}}
    {{-- ========================================= --}}

    <div class="grid-3">

        <x-stat-card
            label="Total Karyawan"
            :value="$totalKaryawan"
            unit="orang"
        />

        <x-stat-card
            label="Karyawan Aktif"
            :value="$totalAktif"
            unit="orang"
            caption="Akun aktif"
            caption-variant="success"
        />

        <x-stat-card
            label="Karyawan Nonaktif"
            :value="$totalNonaktif"
            unit="orang"
            caption="Akun nonaktif"
            caption-variant="danger"
        />

    </div>

    {{-- ========================================= --}}
    {{-- TOMBOL TAMBAH KARYAWAN --}}
    {{-- ========================================= --}}

    <x-pill-button
        :href="route('owner.karyawan.create')"
    >
        + Tambah Karyawan
    </x-pill-button>

    {{-- ========================================= --}}
    {{-- PENCARIAN DAN FILTER --}}
    {{-- ========================================= --}}

    <section class="card">

        <div class="card__head">
            <h2 class="card__title">
                Daftar Karyawan
            </h2>
        </div>

        <form
            method="GET"
            action="{{ route('owner.karyawan.index') }}"
            class="stack"
        >

            {{-- Pencarian --}}
            <div class="form-group">

                <label
                    class="form-label"
                    for="cari"
                >
                    Cari Karyawan
                </label>

                <input
                    type="text"
                    name="cari"
                    id="cari"
                    class="form-control"
                    placeholder="Nama atau username"
                    value="{{ request('cari') }}"
                >

            </div>

            {{-- Filter --}}
            <div class="grid-2">

                <div class="form-group">

                    <label class="form-label" for="divisi">
                        Divisi
                    </label>

                    <select
                        name="divisi"
                        id="divisi"
                        class="form-control"
                    >
                        <option value="">
                            Semua Divisi
                        </option>

                        <option
                            value="farm"
                            @selected(request('divisi') === 'farm')
                        >
                            Farm
                        </option>

                        <option
                            value="office"
                            @selected(request('divisi') === 'office')
                        >
                            Office
                        </option>
                    </select>

                </div>

                <div class="form-group">

                    <label class="form-label" for="status">
                        Status
                    </label>

                    <select
                        name="status"
                        id="status"
                        class="form-control"
                    >
                        <option value="">
                            Semua Status
                        </option>

                        <option
                            value="aktif"
                            @selected(request('status') === 'aktif')
                        >
                            Aktif
                        </option>

                        <option
                            value="nonaktif"
                            @selected(request('status') === 'nonaktif')
                        >
                            Nonaktif
                        </option>
                    </select>

                </div>

            </div>

            <x-pill-button type="submit">
                Terapkan Filter
            </x-pill-button>

            <x-pill-button
                variant="ghost"
                :href="route('owner.karyawan.index')"
            >
                Reset Filter
            </x-pill-button>

        </form>

    </section>

    {{-- ========================================= --}}
    {{-- TABEL DAFTAR KARYAWAN --}}
    {{-- ========================================= --}}

    <section class="card">

        @if ($karyawan->isEmpty())

            <x-empty-state
                title="Belum ada karyawan"
                :image="null"
            >
                Tidak ada data karyawan yang sesuai
                dengan pencarian atau filter.
            </x-empty-state>

        @else

            <div class="table-wrap">

                <table class="table">

                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Username</th>
                            <th>Divisi</th>
                            <th>Jabatan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($karyawan as $user)

                            <tr>

                                {{-- Nama --}}
                                <td>
                                    {{ $user->nama_lengkap }}
                                </td>

                                {{-- Username --}}
                                <td>
                                    {{ $user->username }}
                                </td>

                                {{-- Divisi --}}
                                <td>
                                    {{ ucfirst($user->divisi) }}
                                </td>

                                {{-- Jabatan --}}
                                <td>
                                    {{ $user->jabatan }}
                                </td>

                                {{-- Status --}}
                                <td>

                                    @if ($user->status_aktif)

                                        <x-badge variant="success">
                                            Aktif
                                        </x-badge>

                                    @else

                                        <x-badge variant="danger">
                                            Nonaktif
                                        </x-badge>

                                    @endif

                                </td>

                                {{-- AKSI KARYAWAN --}}
                                <td>

                                    <div class="stack">

                                        {{-- Edit --}}
                                        <a
                                            href="{{ route('owner.karyawan.edit', $user) }}"
                                            class="btn btn--outline btn--sm"
                                        >
                                            Edit
                                        </a>

                                        {{-- Aktifkan / Nonaktifkan --}}
                                        <form
                                            method="POST"
                                            action="{{ route('owner.karyawan.status', $user) }}"
                                            data-confirm="Yakin ingin mengubah status akun karyawan ini?"
                                            data-confirm-title="Ubah Status Akun?"
                                            data-confirm-button="Ya, ubah status"
                                            data-confirm-variant="danger"
                                        >
                                            @csrf
                                            @method('PATCH')

                                            <button
                                                type="submit"
                                                class="btn btn--sm {{ $user->status_aktif ? 'btn--danger-soft' : 'btn--outline' }}"
                                            >
                                                {{ $user->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>

                                        </form>

                                        {{-- Reset Password --}}
                                        <form
                                            method="POST"
                                            action="{{ route('owner.karyawan.reset-password', $user) }}"
                                            data-confirm="Password lama akan diganti dengan password sementara."
                                            data-confirm-title="Reset Password?"
                                            data-confirm-button="Ya, reset password"
                                            data-confirm-variant="danger"
                                        >
                                            @csrf

                                            <button
                                                type="submit"
                                                class="btn btn--outline btn--sm"
                                            >
                                                Reset Password
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            {{-- Pagination --}}
            <div class="mt-2">
                {{ $karyawan->links('pagination.agro') }}
            </div>

        @endif

    </section>

@endsection
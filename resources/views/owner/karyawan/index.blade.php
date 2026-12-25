@extends('layouts.app')

@section('title', 'Kelola Karyawan')

@section('content')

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

            {{-- Pencarian nama atau username --}}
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

            {{-- Filter divisi dan status --}}
            <div class="grid-2">

                <div class="form-group">

                    <label
                        class="form-label"
                        for="divisi"
                    >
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

                    <label
                        class="form-label"
                        for="status"
                    >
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

            {{-- Tombol filter --}}
            <x-pill-button type="submit">
                Terapkan Filter
            </x-pill-button>

            {{-- Tombol reset filter --}}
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

            {{-- Jika belum ada data --}}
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

                                {{-- Nama lengkap --}}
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

                                {{-- Status akun --}}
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

                                {{-- Tombol edit --}}
                                <td>

                                    <a
                                        href="{{ route('owner.karyawan.edit', $user) }}"
                                        class="btn btn--outline btn--sm"
                                    >
                                        Edit
                                    </a>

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
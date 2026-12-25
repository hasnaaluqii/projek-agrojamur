@extends('layouts.app')

@section('title', 'Kelola Karyawan')

@section('content')

<x-app-header
    title="Kelola Karyawan"
    subtitle="Kelola akun petugas Farm dan Office"
/>

{{-- Statistik karyawan --}}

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

{{-- Pencarian dan filter --}}

<section class="card">

    <div class="card__head">
        <h2 class="card__title">Daftar Karyawan</h2>
    </div>

    <form method="GET"
          action="{{ route('owner.karyawan.index') }}"
          class="stack">

        <div class="form-group">

            <label class="form-label" for="cari">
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
                    <option value="">Semua Divisi</option>

                    <option value="farm"
                        @selected(request('divisi') === 'farm')>
                        Farm
                    </option>

                    <option value="office"
                        @selected(request('divisi') === 'office')>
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
                    <option value="">Semua Status</option>

                    <option value="aktif"
                        @selected(request('status') === 'aktif')>
                        Aktif
                    </option>

                    <option value="nonaktif"
                        @selected(request('status') === 'nonaktif')>
                        Nonaktif
                    </option>

                </select>

            </div>

        </div>

        <x-pill-button type="submit">
            Terapkan Filter
        </x-pill-button>

    </form>

</section>

{{-- Tabel karyawan --}}

<section class="card">

    @if ($karyawan->isEmpty())

        <x-empty-state
            title="Belum ada karyawan"
            :image="null"
        >
            Tidak ada data karyawan yang sesuai.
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
                    </tr>
                </thead>

                <tbody>

                    @foreach ($karyawan as $user)

                        <tr>

                            <td>
                                {{ $user->nama_lengkap }}
                            </td>

                            <td>
                                {{ $user->username }}
                            </td>

                            <td>
                                {{ ucfirst($user->divisi) }}
                            </td>

                            <td>
                                {{ $user->jabatan }}
                            </td>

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

                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

        <div class="mt-2">
            {{ $karyawan->links('pagination.agro') }}
        </div>

    @endif

</section>

@endsection
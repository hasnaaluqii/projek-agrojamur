{{--
    Riwayat Kas (Read pada CRUD Transaksi Kas) - Anggota 5.
    Filter tanggal, jenis arus (Owner saja), kategori, beserta total.
    Office hanya melihat uang keluar; kas otomatis hanya bisa dilihat.
--}}
@extends('layouts.app')

@section('title', 'Riwayat Kas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/kas-stok.css') }}?v={{ filemtime(public_path('css/modules/kas-stok.css')) }}">
@endpush

@php $adaFilter = (bool) array_filter($filter, fn ($v) => trim((string) $v) !== ''); @endphp

@section('content')
    <x-app-header title="Riwayat Kas" :subtitle="$owner ? 'Uang masuk dan uang keluar' : 'Uang keluar operasional'" badge="Kas Operasional" />

    <div class="row-wrap">
        <a href="{{ route('office.kas') }}" class="link-back">
            <i data-lucide="arrow-left"></i> Catat Uang Keluar
        </a>
        <x-pill-button :block="false" size="sm" :href="route('office.kas')">Tambah Pengeluaran</x-pill-button>
    </div>

    <form method="GET" action="{{ route('office.kas.index') }}" class="filter-bar" data-no-loading>
        <div class="form-group">
            <label class="form-label" for="f_tanggal">Tanggal</label>
            <input type="date" id="f_tanggal" name="tanggal" class="form-control @error('tanggal') is-invalid @enderror"
                   value="{{ $filter['tanggal'] ?? '' }}" max="{{ today()->toDateString() }}">
            @error('tanggal') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        @if ($owner)
            <div class="form-group">
                <label class="form-label" for="f_jenis">Jenis arus</label>
                <select id="f_jenis" name="jenis_arus" class="form-control @error('jenis_arus') is-invalid @enderror">
                    <option value="">Masuk dan keluar</option>
                    @foreach (['Masuk' => 'Uang masuk', 'Keluar' => 'Uang keluar'] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(($filter['jenis_arus'] ?? '') === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('jenis_arus') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        @endif
        <div class="form-group">
            <label class="form-label" for="f_kategori">Kategori</label>
            <select id="f_kategori" name="kategori" class="form-control @error('kategori') is-invalid @enderror">
                <option value="">Semua kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k }}" @selected(($filter['kategori'] ?? '') === $k)>{{ $k }}</option>
                @endforeach
            </select>
            @error('kategori') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        @if (! $owner)
            @error('jenis_arus') <p class="form-error filter-bar__wide">{{ $message }}</p> @enderror
        @endif
        <div class="filter-bar__actions">
            <button type="submit" class="btn btn--outline btn--sm">Tampilkan</button>
            @if ($adaFilter)
                <a href="{{ route('office.kas.index') }}" class="btn btn--ghost btn--sm">Hapus filter</a>
            @endif
        </div>
    </form>

    <section class="card card--plain">
        <div class="card__head">
            <h2 class="card__title">{{ $adaFilter ? 'Total hasil filter' : 'Total semua transaksi' }}</h2>
            <span class="card__subtitle">{{ angka($total['jumlah']) }} transaksi</span>
        </div>
        <div class="ringkas">
            @if ($owner)
                <div class="ringkas__item"><span class="ringkas__label">Uang masuk</span><span class="ringkas__value">{{ rupiah($total['masuk']) }}</span> </div>
            @endif
            <div class="ringkas__item"><span class="ringkas__label">Uang keluar</span><span class="ringkas__value ringkas__value--danger">{{ rupiah($total['keluar']) }}</span></div>
            @if ($owner)
                <div class="ringkas__item"><span class="ringkas__label">Selisih</span>
                    <span class="ringkas__value{{ $total['bersih'] < 0 ? ' ringkas__value--danger' : '' }}">{{ rupiah($total['bersih']) }}</span></div>
            @endif
            <div class="ringkas__item"><span class="ringkas__label">Transaksi</span><span class="ringkas__value">{{ angka($total['jumlah']) }}</span></div>
        </div>
    </section>

    <section class="card card--plain">
        <div class="card__head">
            <h2 class="card__title">Daftar transaksi</h2>
            <span class="card__subtitle">Kas otomatis hanya bisa dilihat</span>
        </div>

        @if ($data->isEmpty())
            <x-empty-state :title="$adaFilter ? 'Data tidak ditemukan.' : 'Belum ada catatan pada periode ini.'">
                @if ($adaFilter)
                    Coba ganti tanggal atau kategori.
                @else
                    Pengeluaran muncul di sini setelah dicatat.
                @endif
            </x-empty-state>
        @else
            <div class="history">
                @foreach ($data as $kas)
                    @include('office.kas._item', ['kas' => $kas, 'denganTanggal' => true])
                @endforeach
            </div>
        @endif
    </section>

    {{ $data->links() }}
@endsection
{{--
    Riwayat Produksi (Read pada CRUD Produksi Harian) – Anggota 2.
    Filter rentang tanggal, total periode, ubah, dan hapus dengan konfirmasi SweetAlert2.
--}}
@extends('layouts.app')

@section('title', 'Riwayat Produksi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/produksi.css') }}?v={{ filemtime(public_path('css/modules/produksi.css')) }}">
@endpush

@php $adaFilter = (bool) array_filter($filter); @endphp

@section('content')
    <x-app-header title="Riwayat Produksi" subtitle="Catatan baglog dan panen harian" />

    <div class="row-wrap">
        <a href="{{ route('farm.panen') }}" class="link-back">
            <i data-lucide="arrow-left"></i> Baglog &amp; Panen
        </a>
        <x-pill-button :block="false" size="sm" :href="route('farm.produksi.create')">Tambah Produksi</x-pill-button>
    </div>

    {{-- Filter rentang tanggal --}}
    <form method="GET" action="{{ route('farm.produksi.index') }}" class="filter-bar" data-no-loading>
        <div class="form-group">
            <label class="form-label" for="f_dari">Dari tanggal</label>
            <input type="date" id="f_dari" name="tanggal_dari" class="form-control @error('tanggal_dari') is-invalid @enderror"
                   value="{{ $filter['tanggal_dari'] ?? '' }}" max="{{ today()->toDateString() }}">
            @error('tanggal_dari') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="f_sampai">Sampai tanggal</label>
            <input type="date" id="f_sampai" name="tanggal_sampai" class="form-control @error('tanggal_sampai') is-invalid @enderror"
                   value="{{ $filter['tanggal_sampai'] ?? '' }}" max="{{ today()->toDateString() }}">
            @error('tanggal_sampai') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="filter-bar__actions">
            <button type="submit" class="btn btn--outline btn--sm">Tampilkan</button>
            @if ($adaFilter)
                <a href="{{ route('farm.produksi.index') }}" class="btn btn--ghost btn--sm">Hapus filter</a>
            @endif
        </div>
    </form>

    {{-- Total periode --}}
    <section class="card card--plain">
        <div class="card__head">
            <h2 class="card__title">{{ $adaFilter ? 'Total periode ini' : 'Total semua catatan' }}</h2>
            @if ($total['efisiensi'] !== null)
                <x-badge :variant="$total['efisiensi'] >= 90 ? 'success' : 'warning'">Efisiensi {{ angka($total['efisiensi'], 1) }}%</x-badge>
            @endif
        </div>
        <div class="ringkas">
            <div class="ringkas__item"><span class="ringkas__label">Panen</span><span class="ringkas__value">{{ angka($total['panen']) }} Kg</span></div>
            <div class="ringkas__item"><span class="ringkas__label">Baglog baru</span><span class="ringkas__value">{{ angka($total['baru']) }}</span></div>
            <div class="ringkas__item"><span class="ringkas__label">Baglog bagus</span><span class="ringkas__value">{{ angka($total['bagus']) }}</span></div>
            <div class="ringkas__item"><span class="ringkas__label">Baglog rusak</span><span class="ringkas__value">{{ angka($total['rusak']) }}</span></div>
        </div>
    </section>

    <section class="card card--plain">
        <div class="card__head">
            <h2 class="card__title">Daftar catatan</h2>
            <span class="card__subtitle">{{ angka($data->total()) }} catatan</span>
        </div>
        @if ($data->isEmpty())
            <x-empty-state image="foto-panen.webp" image-alt="Jamur tiram hasil panen"
                           :title="$adaFilter ? 'Data tidak ditemukan.' : 'Belum ada catatan pada periode ini.'">
                @if ($adaFilter)
                    Coba ganti rentang tanggalnya.
                @else
                    Catatan muncul di sini setelah data disimpan di layar Baglog &amp; Panen.
                @endif
            </x-empty-state>
        @else
            <div class="history">
                @foreach ($data as $p)
                    @include('farm.produksi._item', ['p' => $p, 'denganTanggal' => true])
                @endforeach
            </div>
        @endif
    </section>

    {{ $data->links() }}
@endsection
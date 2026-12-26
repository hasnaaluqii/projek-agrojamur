@extends('layouts.app')

@section('title', 'Riwayat Pengecekan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pengecekan.css') }}?v={{ filemtime(public_path('css/modules/pengecekan.css')) }}">
@endpush

@section('content')
    <x-app-header title="Riwayat Pengecekan" subtitle="Catatan suhu dan kelembapan kumbung" />

    <div class="row-between">
        <a href="{{ route('farm.suhu', ['kumbung' => $filter['id_kumbung'] ?? null]) }}" class="link-back">
            <i data-lucide="arrow-left"></i> Suhu &amp; Siram
        </a>
        <x-pill-button :block="false" size="sm" icon="plus" :href="route('farm.pengecekan.create', ['kumbung' => $filter['id_kumbung'] ?? null])">
            Tambah Pengecekan
        </x-pill-button>
    </div>

    <form method="GET" action="{{ route('farm.pengecekan.index') }}" class="filter-bar" data-no-loading>
        <div class="form-group">
            <label class="form-label" for="f_kumbung">Kumbung</label>
            <select id="f_kumbung" name="id_kumbung" class="form-control">
                <option value="">Semua kumbung</option>
                @foreach ($daftarKumbung as $k)
                    <option value="{{ $k->id }}" @selected((string) ($filter['id_kumbung'] ?? '') === (string) $k->id)>{{ $k->nama_kumbung }}</option>
                @endforeach
            </select>
            @error('id_kumbung') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="f_tanggal">Tanggal</label>
            <input type="date" id="f_tanggal" name="tanggal" class="form-control" value="{{ $filter['tanggal'] ?? '' }}" max="{{ today()->toDateString() }}">
            @error('tanggal') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="filter-bar__actions">
            <button type="submit" class="btn btn--outline btn--sm">Tampilkan</button>
            @if (array_filter($filter))
                <a href="{{ route('farm.pengecekan.index') }}" class="btn btn--ghost btn--sm">Hapus filter</a>
            @endif
        </div>
    </form>

    <section class="card card--plain">
        <div class="card__head">
            <h2 class="card__title">Daftar catatan</h2>
            <span class="card__subtitle">{{ angka($data->total()) }} catatan</span>
        </div>

        @if ($data->isEmpty())
            <x-empty-state icon="search-x" image="foto-kumbung.webp" image-alt="Kumbung jamur tiram"
                           :title="array_filter($filter) ? 'Data tidak ditemukan.' : 'Belum ada catatan pada periode ini.'">
                @if (array_filter($filter))
                    Coba ganti kumbung atau tanggalnya.
                @else
                    Catatan muncul di sini setelah suhu dicek di layar Suhu &amp; Siram.
                @endif
            </x-empty-state>
        @else
            <div class="history">
                @foreach ($data as $r)
                    @include('farm.pengecekan._item', ['r' => $r, 'denganTanggal' => true])
                @endforeach
            </div>
        @endif
    </section>

    {{ $data->links() }}
@endsection
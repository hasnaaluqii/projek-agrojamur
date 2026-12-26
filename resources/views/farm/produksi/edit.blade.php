{{--
    Edit Produksi (Update pada CRUD Produksi Harian) – Anggota 2.
    Saat disimpan: stok dari pemakaian lama dikembalikan, lalu dipotong ulang sesuai nilai baru.
--}}
@extends('layouts.app')

@section('title', 'Ubah Produksi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/produksi.css') }}?v={{ filemtime(public_path('css/modules/produksi.css')) }}">
@endpush

@php
    $lama = $produksi->pemakaianBahan->groupBy('id_bahan')->map(fn ($g) => (float) $g->sum('jumlah_dipakai'))->all();
    $kembali = request()->only(['tanggal_dari', 'tanggal_sampai', 'page']);
@endphp

@section('content')
    <x-app-header title="Ubah Produksi"
                  :subtitle="tanggal_id($produksi->tanggal).', dicatat '.($produksi->pengguna?->namaDepan() ?? '-')" />

    <form method="POST" action="{{ route('farm.produksi.update', $produksi) }}" class="stack">
        @csrf
        @method('PUT')
        <input type="hidden" name="kembali_dari" value="{{ request('tanggal_dari') }}">
        <input type="hidden" name="kembali_sampai" value="{{ request('tanggal_sampai') }}">
        <input type="hidden" name="kembali_page" value="{{ request('page') }}">

        <div class="layout-split">
            <section class="card form-produksi">
                <div class="form-group">
                    <label class="form-label" for="tanggal">Tanggal produksi</label>
                    <input type="date" id="tanggal" name="tanggal" class="form-control @error('tanggal') is-invalid @enderror"
                           value="{{ old('tanggal', $produksi->tanggal->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                    @error('tanggal') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <x-stepper name="jumlah_baglog_baru" label="Baglog baru" hint="Satuan kantong bibit"
                           :value="$produksi->jumlah_baglog_baru" max="100000" />

                <x-stepper name="jumlah_baglog_rusak" label="Baglog rusak" hint="Terkontaminasi atau busuk"
                           :value="$produksi->jumlah_baglog_rusak" max="100000">
                    <x-slot:badge><x-badge variant="afkir">Afkir</x-badge></x-slot:badge>
                </x-stepper>

                <x-stepper name="berat_panen_kg" label="Panen" unit="Kg" hint="Jamur tiram siap kirim"
                           :value="(float) $produksi->berat_panen_kg" step="0.5" max="100000" inputmode="decimal"
                           :quick="[5, 10, 25]" quick-suffix=" kg" />
            </section>

            <div class="stack">
                @include('farm.produksi._bahan', ['bahan' => $bahan, 'inputId' => 'jumlah_baglog_baru', 'lama' => $lama])

                @if ($produksi->pemakaianBahan->isNotEmpty())
                    <section class="card card--plain">
                        <div class="card__head">
                            <h2 class="card__title">Terpakai saat ini</h2>
                            <span class="card__subtitle">{{ angka($produksi->jumlah_baglog_baru) }} baglog</span>
                        </div>
                        <div class="info-list">
                            @foreach ($produksi->pemakaianBahan as $pb)
                                <div class="info-list__row">
                                    <span>{{ $pb->bahan?->nama_bahan ?? '-' }}</span>
                                    <strong>{{ angka($pb->jumlah_dipakai) }} {{ $pb->bahan?->satuan }}</strong>
                                </div>
                            @endforeach
                        </div>
                        <p class="form-hint">Jumlah ini dikembalikan ke stok dulu, lalu dihitung ulang dari nilai baru.</p>
                    </section>
                @endif
            </div>
        </div>

        <div class="form-actions">
            <x-pill-button variant="outline" :href="route('farm.produksi.index', $kembali)">Batal</x-pill-button>
            <x-pill-button icon="save" loading-text="Menyimpan...">Simpan Perubahan</x-pill-button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/produksi.js') }}?v={{ filemtime(public_path('js/modules/produksi.js')) }}"></script>
@endpush
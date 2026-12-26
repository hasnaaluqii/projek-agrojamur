{{--
    Ubah Bahan Masuk - Anggota 5.
    Stok dikoreksi lewat StokService (ditolak jika stok jadi minus); kas Beli Bahan ikut disesuaikan.
--}}
@extends('layouts.app')
@section('title', 'Ubah Bahan Masuk')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/kas-stok.css') }}?v={{ filemtime(public_path('css/modules/kas-stok.css')) }}">
@endpush

@section('content')
    <x-app-header title="Ubah Bahan Masuk"
                  :subtitle="tanggal_id($masuk->tanggal_masuk).', dicatat '. ($masuk->pengguna?->namaDepan() ?? '-')"
                  badge="Bagian Kantor" />

    <form method="POST" action="{{ route('office.stok.masuk.update', $masuk) }}" class="stack" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="layout-split">
            <section class="card form-stack">
                <div class="form-group">
                    <label class="form-label" for="tanggal_masuk">Tanggal dan jam masuk</label>
                    <input type="datetime-local" id="tanggal_masuk" name="tanggal_masuk"
                           class="form-control @error('tanggal_masuk') is-invalid @enderror"
                           value="{{ old('tanggal_masuk', $masuk->tanggal_masuk->format('Y-m-d\TH:i')) }}"
                           max="{{ now()->format('Y-m-d\TH:i') }}" required>
                    @error('tanggal_masuk') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                @include('office.stok._form-masuk', ['bahan' => $bahan, 'masuk' => $masuk])
            </section>

            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Data sebelum diubah</h2>
                </div>
                <div class="info-list">
                    <div class="info-list__row"><span>Bahan</span><strong>{{ $masuk->bahan?->nama_bahan }}</strong></div>
                    <div class="info-list__row"><span>Jumlah</span><strong>{{ angka($masuk->jumlah) }} {{ $masuk->bahan?->satuan }}</strong></div>
                    <div class="info-list__row"><span>Stok sekarang</span> <strong>{{ angka($masuk->bahan?->stok_saat_ini) }} {{ $masuk->bahan?->satuan }}</strong></div>
                    <div class="info-list__row"><span>Pengeluaran</span> <strong>{{ $masuk->transaksiKas ? rupiah($masuk->transaksiKas->nominal) : 'Tidak dicatat' }}</strong></div>
                </div>
                <p class="form-hint">Stok disesuaikan dengan selisih jumlah. Perubahan ditolak jika stok menjadi minus karena bahan sudah terpakai produksi.</p>
            </section>
        </div>

        <div class="form-actions">
            <x-pill-button variant="outline" :href="route('office.stok')">Batal</x-pill-button>
            <x-pill-button loading-text="Menyimpan...">Simpan Perubahan</x-pill-button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/kas-stok.js') }}?v={{ filemtime(public_path('js/modules/kas-stok.js')) }}" defer></script>
@endpush
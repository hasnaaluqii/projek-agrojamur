{{--
    Pengaturan bahan (Owner) - Anggota 5: batas minimum dan takaran per baglog.
    Route dilindungi middleware role:owner.
--}}
@extends('layouts.app')

@section('title', 'Atur Bahan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/kas-stok.css') }}?v={{ filemtime(public_path('css/modules/kas-stok.css')) }}">
@endpush
@section('content')
    <x-app-header :title="'Atur '.$bahan->nama_bahan" subtitle="Batas minimum dan takaran per baglog" badge="Owner" />

    <form method="POST" action="{{ route('office.bahan.update', $bahan) }}" class="stack">
        @csrf
        @method('PUT')

        <div class="layout-split">
            <section class="card form-stack">
                <div class="form-group">
                    <label class="form-label" for="batas_minimum">Batas minimum stok</label>
                    <div class="input-satuan">
                        <input type="text" id="batas_minimum" name="batas_minimum" inputmode="decimal" maxlength="10"
                               class="form-control @error('batas_minimum') is-invalid @enderror"
                               value="{{ old('batas_minimum', rtrim(rtrim(number_format((float) $bahan->batas_minimum, 2, ',', ''), '0'), ',') ?: '0') }}" required>
                        <span class="input-satuan__label">{{ $bahan->satuan }}</span>
                    </div>
                    <p class="form-hint">Stok di bawah angka ini ditandai Menipis.</p>
                    @error('batas_minimum') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="takaran_per_baglog">Takaran per baglog</label>
                    <div class="input-satuan">
                        <input type="text" id="takaran_per_baglog" name="takaran_per_baglog" inputmode="decimal" maxlength="7"
                               class="form-control @error('takaran_per_baglog') is-invalid @enderror"
                               value="{{ old('takaran_per_baglog', rtrim(rtrim(number_format((float) $bahan->takaran_per_baglog, 2, ',', ''), '0'), ',') ?: '0') }}" required>
                        <span class="input-satuan__label">{{ $bahan->satuan }}</span>
                    </div>
                    <p class="form-hint">Dipakai untuk memotong stok otomatis saat produksi baglog baru dicatat.</p>
                    @error('takaran_per_baglog') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Catatan</h2>
                </div>
                <div class="info-list">
                    <div class="info-list__row"><span>Stok sekarang</span> <strong>{{ angka($bahan->stok_saat_ini) }} {{ $bahan->satuan }}</strong> </div>
                    <div class="info-list__row"><span>Status</span><strong>{{ $bahan->statusStok() }}</strong></div>
                </div>
                <p class="form-hint">Takaran awal berasal dari data contoh dan perlu dikonfirmasi ke pemilik usaha, bukan SOP resmi. Perubahan takaran hanya berlaku untuk produksi berikutnya.</p>
            </section>
        </div>

        <div class="form-actions">
            <x-pill-button variant="outline" :href="route('office.stok')">Batal</x-pill-button>
            <x-pill-button loading-text="Menyimpan...">Simpan Pengaturan</x-pill-button>
        </div>
    </form>
@endsection
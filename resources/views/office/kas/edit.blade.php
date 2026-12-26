{{--
    Ubah Transaksi Kas (Update pada CRUD Transaksi Kas) - Anggota 5.
    Hanya transaksi manual; kas otomatis ditolak di controller.
--}}
@extends('layouts.app')

@section('title', 'Ubah Transaksi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/kas-stok.css') }}?v={{ filemtime(public_path('css/modules/kas-stok.css')) }}">
@endpush

@section('content')
    <x-app-header title="Ubah Transaksi"
                  :subtitle="tanggal_id($kas->waktu_transaksi).', dicatat '. ($kas->pengguna?->namaDepan() ?? '-')"
                  badge="Kas Operasional" />

    <form method="POST" action="{{ route('office.kas.update', $kas) }}" class="stack">
        @csrf
        @method('PUT')
        @foreach (['tanggal' => 'kembali_tanggal', 'jenis_arus' => 'kembali_jenis', 'kategori' => 'kembali_kategori', 'page' => 'kembali_page'] as $asal => $nama)
            @if (request($asal) || old($nama))
                <input type="hidden" name="{{ $nama }}" value="{{ old($nama, request($asal)) }}">
            @endif
        @endforeach

        <div class="layout-split">
            <section class="card form-stack">
                @include('office.kas._form', ['kategori' => $kategori, 'kas' => $kas])
            </section>

            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Data sebelum diubah</h2>
                </div>
                <div class="info-list">
                    <div class="info-list__row"><span>Kategori</span><strong> {{ $kas->kategori }}</strong></div>
                    <div class="info-list__row"><span>Nominal</span><strong> {{ rupiah($kas->nominal) }}</strong></div>
                    <div class="info-list__row"><span>Waktu</span><strong>{{ waktu_id($kas->waktu_transaksi) }}</strong></div>
                    <div class="info-list__row"><span>Dicatat oleh</span> <strong>{{ $kas->pengguna?->nama_lengkap ?? '-' }}</strong></div>
                </div>
                <p class="form-hint">Perubahan langsung memengaruhi total uang keluar bulanan di Dashboard Untung.</p>
            </section>
        </div>

        <div class="form-actions">
            <x-pill-button variant="outline" :href="route('office.kas.index')">Batal</x-pill-button>
            <x-pill-button loading-text="Menyimpan...">Simpan Perubahan</x-pill-button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/kas-stok.js') }}?v={{ filemtime(public_path('js/modules/kas-stok.js')) }}" defer></script>
@endpush
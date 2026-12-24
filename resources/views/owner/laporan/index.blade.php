@extends('layouts.app')

@section('title', 'Laporan Bulanan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pesanan.css') }}?v={{ filemtime(public_path('css/modules/pesanan.css')) }}">
@endpush

@php
    $r = $rekap['ringkasan'];
    $param = ['bulan' => $rekap['bulan'], 'tahun' => $rekap['tahun']];
    $namaBulan = collect(range(1, 12))->mapWithKeys(fn ($b) => [$b => \Illuminate\Support\Carbon::create(2000, $b, 1)->locale('id')->translatedFormat('F')]);
    $kosong = $rekap['pesanan']->isEmpty() && $rekap['pengeluaran']->isEmpty() && $rekap['produksi']->isEmpty() && $rekap['retur']->isEmpty(); @endphp
@section('content')
    <x-app-header title="Laporan Bulanan" :subtitle="'Periode '.$rekap['periode']" />

    <a href="{{ route('owner.kantor') }}" class="link-back">
        <i data-lucide="arrow-left"></i> Pantau Office
    </a>

    @if ($errors->any())
        <x-alert-card variant="warning" title="Periode tidak valid">
            {{ $errors->first() }} Ditampilkan bulan berjalan.
        </x-alert-card>
    @endif

    <div class="layout-split">
        <div class="stack">
            <form method="GET" action="{{ route('owner.laporan.index') }}" class="card stack" data-no-loading>
                <h2 class="card__title">Pilih periode</h2>
                <div class="filter-bar">
                    <div class="form-group">
                        <label class="form-label" for="bulan">Bulan</label>
                        <select id="bulan" name="bulan" class="form-control">
                            @foreach ($namaBulan as $nomor => $nama)
                                <option value="{{ $nomor }}" @selected($rekap['bulan'] === $nomor)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="tahun">Tahun</label>
                        <select id="tahun" name="tahun" class="form-control">
                            @foreach ($pilihanTahun as $th)
                                <option value="{{ $th }}" @selected($rekap['tahun'] === $th)>{{ $th }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="filter-bar__actions">
                        <button type="submit" class="btn btn--outline btn--sm">Tampilkan</button>
                    </div>
                </div>
            </form>

            <section class="card stack">
                <h2 class="card__title">Unduh atau cetak</h2>
                <p class="form-hint">Laporan {{ $rekap['periode'] }} berisi ringkasan, pesanan, pengeluaran per kategori, panen dan produksi baglog, retur, serta stok bahan akhir periode.</p>
                <div class="laporan-aksi">
                    <x-pill-button :href="route('owner.laporan.pdf', $param)">Unduh Laporan PDF</x-pill-button>
                    <x-pill-button variant="outline" :href="route('owner.laporan.cetak', $param)" target="_blank" rel="noopener">Versi Cetak</x-pill-button>
                </div>
                <p class="form-hint">Versi Cetak dibuka di tab baru, ukuran A4, lalu tekan Cetak Halaman.</p>
            </section>
        </div>

        <section class="card">
            <div class="card__head">
                <h2 class="card__title">Ringkasan {{ $rekap['periode'] }} </h2>
                <x-badge :variant="$r['untung'] >= 0 ? 'success' : 'danger'"> {{ $r['untung'] >= 0 ? 'Untung' : 'Rugi' }}</x-badge>
            </div>
            @if ($kosong)
                <x-empty-state :image="false" title="Belum ada catatan pada periode ini." />
            @endif
            <table class="tabel-ringkas">
                <tr><th scope="row">Uang masuk</th><td>{{ rupiah($r['uang_masuk']) }}</td></tr>
                <tr><th scope="row">Uang keluar</th><td class="text-danger"> {{ rupiah($r['uang_keluar']) }}</td></tr>
                <tr><th scope="row">Untung bersih</th><td>{{ rupiah($r['untung']) }}</td></tr>
                <tr><th scope="row">Total panen</th><td>{{ angka($r['total_panen']) }} Kg</td></tr>
                <tr><th scope="row">Rata-rata panen</th><td>{{ angka($r['rata_panen']) }} Kg/hari</td></tr>
                <tr><th scope="row">Efisiensi baglog</th><td>{{ $r['efisiensi'] !== null ? angka($r['efisiensi'], 1).'%' : '–' }}</td></tr>
                <tr><th scope="row">Pesanan</th><td>{{ angka($rekap['pesanan']->count()) }}</td></tr>
                <tr><th scope="row">Transaksi pengeluaran</th><td>{{ angka($rekap['pengeluaran']->count()) }}</td></tr>
                <tr><th scope="row">Retur</th><td>{{ angka($rekap['retur']->count()) }}</td></tr>
            </table>
        </section>
    </div>
@endsection
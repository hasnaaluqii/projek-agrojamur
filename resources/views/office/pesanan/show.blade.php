@extends('layouts.app')

@section('title', 'Detail Pesanan')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pesanan.css') }}?v={{ filemtime(public_path('css/modules/pesanan.css')) }}">
@endpush

@php
    $kas = $pesanan->transaksiKas;
    $metode = $pesanan->metode_kirim === 'Gojek Grab' ? 'Gojek/Grab' : $pesanan->metode_kirim;
    $adaRetur = $pesanan->retur->isNotEmpty();
@endphp

@section('content')
    <x-app-header title="Detail Pesanan" :subtitle="$pesanan->nama_pembeli" />

    <a href="{{ route('office.pesanan.index') }}" class="link-back">
        <i data-lucide="arrow-left"></i> Daftar Pesanan
    </a>

    <div class="layout-split">
        <div class="stack">
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Data pesanan</h2>
                    <x-badge :variant="$pesanan->status_bayar === 'Lunas' ? 'success' : 'warning'">
                        {{ $pesanan->status_bayar === 'Lunas' ? 'Lunas' : 'Belum bayar' }}
                    </x-badge>
                </div>
                <div class="info-list">
                    <div class="info-list__row"><span>Waktu pesan</span> <strong>{{ waktu_id($pesanan->tanggal_pesan) }}</strong></div>
                    <div class="info-list__row"><span>Pembeli</span><strong> {{ $pesanan->nama_pembeli }}</strong></div>
                    <div class="info-list__row"><span>Jumlah jamur</span> <strong>{{ angka($pesanan->jumlah_kg) }} Kg</strong></div>
                    <div class="info-list__row"><span>Harga per Kg</span> <strong>{{ rupiah($pesanan->harga_per_kg) }}</strong></div>
                    <div class="info-list__row"><span>Metode kirim</span> <strong>{{ $metode }}</strong></div>
                    <div class="info-list__row"><span>Dicatat oleh</span> <strong>{{ $pesanan->pengguna?->nama_lengkap ?? '-' }}</strong></div>
                    <div class="info-list__row info-list__row--total"> <span>Total</span><strong>{{ rupiah($pesanan->total_harga) }}</strong></div>
                </div>
            </section>

            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Uang masuk</h2>
                    @if ($kas)
                        <x-badge variant="success">Tercatat</x-badge>
                    @endif
                </div>
                @if ($kas)
                    <div class="info-list">
                        <div class="info-list__row"><span>Nominal</span> <strong>{{ rupiah($kas->nominal) }}</strong></div>
                        <div class="info-list__row"><span>Waktu</span> <strong>{{ waktu_id($kas->waktu_transaksi) }}</strong></div>
                        <div class="info-list__row"><span>Kategori</span> <strong>{{ $kas->kategori }}</strong></div>
                    </div>
                    <p class="form-hint">Dicatat otomatis dari pesanan ini. Ikut berubah saat pesanan diubah, dan ikut terhapus saat pesanan dihapus.</p>
                @else
                    <p class="form-hint">Belum ada uang masuk karena pesanan belum dibayar.</p>
                    <form method="POST" action="{{ route('office.pesanan.lunas', $pesanan) }}"
                          data-confirm="Pesanan {{ $pesanan->nama_pembeli }} ditandai Lunas dan {{ rupiah($pesanan->total_harga) }} dicatat sebagai uang masuk."
                          data-confirm-title="Tandai Lunas?" data-confirm-button="Ya, Lunas">
                        @csrf
                        @method('PATCH')
                        <x-pill-button loading-text="Menyimpan...">Tandai Lunas</x-pill-button>
                    </form>
                @endif
            </section>
        </div>

        <div class="stack">
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Retur jamur</h2>
                    <span class="card__subtitle">Sisa {{ angka($sisaRetur) }} dari {{ angka($pesanan->jumlah_kg) }} Kg</span>
                </div>

                @if (! $adaRetur)
                    <p class="form-hint">Belum ada retur untuk pesanan ini. </p>
                @else
                    <div class="history">
                        @foreach ($pesanan->retur as $r)
                            <x-history-item :title="angka($r->jumlah).' '. ($r->jenis_retur === 'Baglog' ? 'baglog' : 'Kg')"
                                            :meta="waktu_id($r->tanggal_retur).', oleh '.($r->pengguna?->nama_lengkap ?? '-')">
                                <div class="badge-row">
                                    <x-badge :variant="$r->status === 'Selesai' ? 'success' : 'warning'">{{ $r->status }}</x-badge>
                                </div>
                            </x-history-item>
                        @endforeach
                    </div>
                @endif

                @if ($sisaRetur > 0)
                    <x-pill-button variant="outline" :href="route('office.retur.index', ['pesanan' => $pesanan->id])">Catat Retur Jamur</x-pill-button>
                @else
                    <p class="form-hint">Seluruh jamur pada pesanan ini sudah diretur.</p>
                @endif
                @if ($adaRetur)
                    <a href="{{ route('office.retur.index', ['jenis' => 'Jamur']) }}" class="link-more">
                        Kelola data retur <i data-lucide="chevron-right"></i>
                    </a>
                @endif
            </section>

            <section class="card aksi-pesanan">
                <x-pill-button :href="route('office.pesanan.edit', $pesanan)">Ubah Pesanan</x-pill-button>
                <form method="POST" action="{{ route('office.pesanan.destroy', $pesanan) }}"
                      data-confirm="Pesanan {{ $pesanan->nama_pembeli }} ({{ angka($pesanan->jumlah_kg) }} Kg) akan dihapus beserta kas masuknya."
                      data-confirm-title="Hapus pesanan?" data-confirm-button="Ya, hapus" data-confirm-variant="danger">
                    @csrf
                    @method('DELETE')
                    <x-pill-button variant="danger-soft" loading-text="Menghapus...">Hapus Pesanan</x-pill-button>
                </form>
                @if ($adaRetur)
                    <p class="form-hint">Pesanan yang masih punya data retur tidak bisa dihapus. Hapus data returnya terlebih dahulu.</p>
                @endif
            </section>
        </div>
    </div>
@endsection
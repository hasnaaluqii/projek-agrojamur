@extends('layouts.app')

@section('title', 'Pantau Office')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pesanan.css') }}?v={{ filemtime(public_path('css/modules/pesanan.css')) }}">
@endpush

@section('content')
    <x-app-header title="Rangkuman Office" :subtitle="tanggal_id(today(), true)" />

    {{-- Uang masuk hari ini --}}
    <x-hero-card label="Uang masuk office hari ini" :value="rupiah($kas['masuk'])"
                 :trend="$kas['masuk'] > 0 && ! $kemarinKosong ? $trenMasuk : null" trend-text="vs kemarin"
                 :chip="$kas['masuk'] > 0 && $kemarinKosong ? 'Kemarin belum ada uang masuk' : null">
        Saldo hari ini {{ rupiah($kas['bersih']) }}
    </x-hero-card>

    @if ($kas['transaksi'] === 0 && $pesananHariIni['jumlah'] === 0)
        <x-empty-state :image="false" title="Belum ada catatan pada periode ini.">
            Belum ada pesanan atau transaksi kas hari ini.
        </x-empty-state>
    @endif

    @if ($palingMenipis && $palingMenipis->isMenipis())
        <x-alert-card variant="warning" :title="'Stok '.$palingMenipis->nama_bahan.' menipis'">
            Sisa {{ angka($palingMenipis->stok_saat_ini) }} {{ $palingMenipis->satuan }},
            batas minimum {{ angka($palingMenipis->batas_minimum) }} {{ $palingMenipis->satuan }}.
            <x-slot:actions>
                <a href="{{ wa_link(config('agro.wa_supplier'), 'Halo, kami ingin memesan '.$palingMenipis->nama_bahan.' untuk '.config('agro.nama_usaha').'.') }}"
                   class="btn btn--amber btn--sm" target="_blank" rel="noopener">Pesan</a>
            </x-slot:actions>
        </x-alert-card>
    @endif

    <div class="grid-2">
        <x-stat-card label="Pesanan masuk" :value="angka($pesananHariIni['jumlah'])" unit=" order"
                     :caption="'Retur hari ini: '.angka($returHariIni)"
                     :caption-variant="$returHariIni > 0 ? 'danger' : 'default'"
                     :href="route('office.pesanan')" />
        <x-stat-card label="Stok gudang"
                     :value="$palingMenipis ? $palingMenipis->nama_bahan : '–'"
                     :caption="$palingMenipis
                        ? 'Paling menipis, sisa '.angka($palingMenipis->stok_saat_ini).' '.$palingMenipis->satuan
                        : 'Belum ada data bahan'"
                     :caption-variant="$palingMenipis && $palingMenipis->isMenipis() ? 'danger' : 'default'"
                     :href="route('office.stok')" />
    </div>

    <div class="layout-split">
        <div class="stack">
            {{-- Arus kas hari ini --}}
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Arus kas hari ini</h2>
                    <x-badge :variant="$kas['bersih'] >= 0 ? 'success' : 'danger'">{{ rupiah($kas['bersih']) }} bersih</x-badge>
                </div>
                <div class="info-list">
                    <div class="info-list__row"><span>Uang masuk</span> <strong>{{ rupiah($kas['masuk']) }}</strong></div>
                    <div class="info-list__row"><span>Uang keluar</span> <strong class="text-danger">{{ rupiah($kas['keluar']) }}</strong></div>
                    <div class="info-list__row"><span>Jumlah transaksi</span> <strong>{{ angka($kas['transaksi']) }}</strong></div>
                    <div class="info-list__row"><span>Jamur dipesan hari ini</span><strong>{{ angka($pesananHariIni['kg']) }} Kg</strong></div>
                    <div class="info-list__row">
                        <span>Belum dibayar (semua)</span>
                        <strong class="{{ $belumLunas['jumlah'] > 0 ? 'text-danger' : '' }}">{{ angka($belumLunas['jumlah']) }} pesanan, {{ rupiah($belumLunas['nilai']) }}</strong>
                    </div>
                </div>
            </section>

            {{-- Bahan baku & kemasan --}}
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Bahan baku dan kemasan</h2>
                    <x-badge :variant="$jumlahMenipis > 0 ? 'danger' : 'success'">
                        {{ $jumlahMenipis > 0 ? angka($jumlahMenipis).' menipis' : 'Semua aman' }}
                    </x-badge>
                </div>
                @if ($bahan->isEmpty())
                    <p class="form-hint">Data bahan belum diisi.</p>
                @else
                    @if ($kemasan)
                        <div class="info-list">
                            <div class="info-list__row">
                                <span>{{ $kemasan->nama_bahan }}</span>
                                <strong class="{{ $kemasan->isMenipis() ? 'text-danger' : '' }}">{{ angka($kemasan->stok_saat_ini) }} {{ $kemasan->satuan }}</strong>
                            </div>
                        </div>
                    @endif
                    <div class="bahan-chips">
                        @foreach ($bahanLain as $b)
                            <span class="bahan-chip{{ $b->isMenipis() ? ' is-menipis' : '' }}">
                                {{ $b->nama_bahan }} <strong>{{ angka($b->stok_saat_ini) }} {{ $b->satuan }}</strong>
                            </span>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="stack">
            {{-- Retur terbaru --}}
            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Retur terbaru</h2>
                    <a href="{{ route('office.retur.index') }}" class="link-more">Semua retur <i data-lucide="chevron-right"></i></a>
                </div>
                @if ($returTerbaru->isEmpty())
                    <x-empty-state :image="false" title="Belum ada catatan pada periode ini." />
                @else
                    <div class="history">
                        @foreach ($returTerbaru as $r)
                            <x-history-item :title="$r->nama_pelanggan.', '.angka($r->jumlah).' '.($r->jenis_retur === 'Baglog' ? 'baglog' : 'Kg')"
                                            :meta="waktu_id($r->tanggal_retur)">
                                <div class="badge-row">
                                    <x-badge :variant="$r->jenis_retur === 'Baglog' ? 'info' : 'muted'">{{ $r->jenis_retur === 'Baglog' ? 'Retur Garansi' : 'Retur Jamur' }}</x-badge>
                                    <x-badge :variant="$r->status === 'Selesai' ? 'success' : 'warning'">{{ $r->status }}</x-badge>
                                </div>
                            </x-history-item>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Tautan --}}
            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Lihat detail</h2>
                </div>
                <nav class="detail-links" aria-label="Detail modul Office">
                    <a href="{{ route('office.stok') }}">Stok gudang <i data-lucide="chevron-right"></i></a>
                    <a href="{{ route('office.pesanan') }}">Pesanan dan retur <i data-lucide="chevron-right"></i></a>
                    <a href="{{ route('office.pesanan.index') }}">Daftar pesanan <i data-lucide="chevron-right"></i></a>
                    <a href="{{ route('office.kas') }}">Uang keluar <i data-lucide="chevron-right"></i></a>
                    <a href="{{ route('owner.laporan.index') }}">Laporan bulanan (PDF dan cetak) <i data-lucide="chevron-right"></i></a>
                </nav>
            </section>
        </div>
    </div>
@endsection
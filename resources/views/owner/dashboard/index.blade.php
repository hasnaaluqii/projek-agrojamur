{{--
    Dashboard Untung (Dashboard Pemilik) - Anggota 5. Hanya Owner.
    Controller: Owner\DashboardController, data dari App\Services\DashboardService.
    Semua angka dari database; periode kosong tampil 0 atau "Belum ada data". --}}
@extends('layouts.app')
@section('title', 'Dashboard Pemilik')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/dashboard.css') }}?v= {{ filemtime(public_path('css/modules/dashboard.css')) }}">
@endpush

@php
    $ef = $efisiensi;
    $lingkar = 2 * M_PI * 52;
    $isiLingkar = $ef['persen'] !== null ? $lingkar * $ef['persen'] / 100 : 0;
    $paramLaporan = ['bulan' => $hariIni->month, 'tahun' => $hariIni->year];
    $grafikIncome = collect($income['data'])->map(fn ($d) => ['label' => $d['label'], 'nama' => $d['nama'], 'nilai' => $d['total'], 'sorot' => $d['berjalan']]);
    $grafikPanen = collect($mingguan['data'])->map(fn ($d) => ['label' => $d['label'], 'nama' => $d['nama'], 'nilai' => $d['total'], 'sorot' => $d['hariIni']]);
@endphp

@section('content')
    <x-app-header title="Dashboard Pemilik" :subtitle="'Periode '.$periode" />

    {{-- 1. Untung bersih bulan ini --}}
    <x-hero-card label="Untung bersih bulan ini" :value="rupiah_singkat($kas['untung'])"
                 :trend="$trenUntung" trend-text="vs bulan lalu"
                 :chip="$trenUntung === null ? '- vs bulan lalu' : null">
        <div class="hero-aksi">
            <span class="hero-aksi__periode">Periode: {{ $periode }}</span>
            <a href="{{ route('owner.laporan.index', $paramLaporan) }}" class="btn btn--white btn--sm">Laporan bulanan</a>
        </div>
    </x-hero-card>

    {{-- 2. Uang masuk & keluar --}}
    <div class="grid-2">
        <x-stat-card label="Uang masuk" :value="rupiah_singkat($kas['masuk'])" caption="Penjualan Panen" />
        <x-stat-card label="Uang keluar" :value="rupiah_singkat($kas['keluar'])"
                     :caption="$keluarTerbesar ? 'Terbesar: '.$keluarTerbesar['kategori'] : 'Belum ada data'"
                     :caption-variant="$kas['keluar'] > $kas['masuk'] ? 'danger' : 'default'" />
    </div>

    {{-- 3. Total panen bulan ini --}}
    <x-stat-card label="Total panen jamur bulan ini" :value="angka($panen['total'])" unit=" Kg"
                 :caption="$panen['total'] > 0 ? 'Dari '.$panen['hari'].' hari berjalan' : 'Belum ada data'"
                 :badge="'Rata-rata '.angka($panen['rata']).' Kg/hari'" badge-variant="soft" />

    {{-- 7. Peringatan stok menipis --}}
    @foreach ($stokMenipis as $s)
        @php $b = $s['bahan']; @endphp
        <x-alert-card variant="warning" :title="'Stok '.$b->nama_bahan.' menipis'">
            Sisa {{ angka($b->stok_saat_ini) }} {{ $b->satuan }} (batas {{ angka($b->batas_minimum) }} {{ $b->satuan }}).
            @if ($s['tahan_hari'] !== null)
                Estimasi tahan {{ angka($s['tahan_hari']) }} hari, rata-rata pemakaian {{ angka($s['rata_harian']) }} {{ $b->satuan }}/hari.
            @else
                Belum ada data pemakaian {{ \App\Services\DashboardService::HARI_PEMAKAIAN }} hari terakhir.
            @endif
            <x-slot:actions>
                <a href="{{ wa_link(config('agro.wa_supplier'), 'Halo, kami ingin memesan '.$b->nama_bahan.' untuk '.config('agro.nama_usaha').'.') }}"
                   class="btn btn--amber btn--sm" target="_blank" rel="noopener">Pesan</a>
            </x-slot:actions>
        </x-alert-card>
    @endforeach

    <div class="layout-split">
        <div class="stack">
            {{-- 4. Grafik income bulanan --}}
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Grafik income bulanan</h2>
                    <span class="card__subtitle">6 bulan terakhir</span>
                </div>
                <div class="grafik-info">
                    <div><span class="grafik-info__label">Total 6 bulan</span><strong>{{ rupiah($income['total']) }}</strong></div>
                    <div><span class="grafik-info__label">Tren vs bulan lalu</span>
                        @if ($income['tren'] === null)
                            <strong>-</strong>
                        @else
                            <x-badge :variant="$income['tren'] >= 0 ? 'success' : 'danger'">{{ ($income['tren'] >= 0 ? '+' : '').angka($income['tren'], 1) }}%</x-badge>
                        @endif
                    </div>
                </div>
                @if ($income['total'] <= 0)
                    <x-empty-state :image="false" title="Belum ada data" >Uang masuk 6 bulan terakhir masih 0.</x-empty-state>
                @else
                    <div class="grafik">
                        <canvas data-grafik="income" data-satuan="rupiah" role="img"
                                aria-label="Grafik batang uang masuk 6 bulan terakhir"></canvas>
                        <script type="application/json" data-grafik-data="income">@json($grafikIncome)</script>
                    </div>
                    <p class="grafik-catatan">Puncak: {{ rupiah($income['puncak']['total']) }} ({{ $income['puncak']['nama'] }}). Batang gelap = bulan berjalan.</p>
                    <details class="tabel-data">
                        <summary>Lihat tabel data</summary>
                        <table>
                            @foreach ($income['data'] as $d)
                                <tr><th scope="row">{{ $d['nama'] }}</th><td> {{ rupiah($d['total']) }}</td></tr>
                            @endforeach
                        </table>
                    </details>
                @endif
            </section>

            {{-- 5. Grafik panen mingguan --}}
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Panen mingguan</h2>
                    <span class="card__subtitle">7 hari terakhir, {{ angka($mingguan['total']) }} Kg</span>
                </div>
                @if ($mingguan['total'] <= 0)
                    <x-empty-state :image="false" title="Belum ada data">Belum ada panen dalam 7 hari terakhir.</x-empty-state>
                @else
                    <div class="grafik">
                        <canvas data-grafik="panen" data-satuan="kg" role="img"
                                aria-label="Grafik batang panen 7 hari terakhir"></canvas>
                        <script type="application/json" data-grafik-data="panen">@json($grafikPanen)</script>
                    </div>
                    <p class="grafik-catatan">Puncak: {{ angka($mingguan['puncak']['total']) }} Kg ({{ $mingguan['puncak']['nama'] }}). Batang gelap = hari ini.</p>
                    <details class="tabel-data">
                        <summary>Lihat tabel data</summary>
                        <table>
                            @foreach ($mingguan['data'] as $d)
                                <tr><th scope="row">{{ $d['nama'] }}</th><td> {{ angka($d['total']) }} Kg</td></tr>
                            @endforeach
                        </table>
                    </details>
                @endif
            </section>
        </div>

        <div class="stack">
            {{-- 6. Efisiensi baglog --}}
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Efisiensi baglog</h2>
                    <span class="card__subtitle">Bulan ini</span>
                </div>
                <div class="efisiensi">
                    <svg class="efisiensi__ring" viewBox="0 0 120 120" role="img"
                         aria-label="Efisiensi baglog {{ $ef['persen'] !== null ? angka($ef['persen'], 1).' persen' : 'belum ada data' }}">
                        <circle cx="60" cy="60" r="52" class="efisiensi__jalur" />
                        @if ($ef['persen'] !== null)
                            <circle cx="60" cy="60" r="52" class="efisiensi__isi"
                                    stroke-dasharray="{{ round($isiLingkar, 2) }} {{ round($lingkar, 2) }}" transform="rotate(-90 60 60)" />
                        @endif
                        <text x="60" y="66" text-anchor="middle" class="efisiensi__angka">{{ $ef['persen'] !== null ? angka($ef['persen'], 1).'%' : '–' }}</text>
                    </svg>
                    <div class="efisiensi__teks">
                        @if ($ef['baru'] > 0)
                            <strong>{{ angka($ef['berhasil']) }} berhasil</strong>
                            <span>dari {{ angka($ef['baru']) }} baglog baru</span>
                            <span>Rusak {{ angka($ef['rusak']) }}</span>
                        @else
                            <strong>Belum ada data</strong>
                            <span>Belum ada baglog baru bulan ini.</span>
                        @endif
                    </div>
                </div>
            </section>

            {{-- 8. Laporan & karyawan --}}
            <section class="card stack">
                <h2 class="card__title">Laporan dan karyawan</h2>
                <x-pill-button :href="route('owner.laporan.pdf', $paramLaporan)">Cetak Laporan PDF</x-pill-button>
                <x-pill-button variant="outline" :href="route('owner.laporan.index', $paramLaporan)">Pilih bulan laporan</x-pill-button>
            </section>

            <a href="{{ route('owner.karyawan.create') }}" class="card kartu-tautan">
                <span>
                    <strong>Registrasi Karyawan</strong>
                    <span>Tambah staf Farm atau Office baru</span>
                </span>
                <i data-lucide="chevron-right"></i>
            </a>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/dashboard.js') }}?v={{ filemtime(public_path('js/modules/dashboard.js')) }}" defer></script> @endpush
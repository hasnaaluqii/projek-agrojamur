{{--
    Pantau Farm (Dashboard Pemilik – Rangkuman Farm) – fitur pendukung Anggota 2.
    Controller: Owner\PantauFarmController. Role: owner. Semua angka dari database.
--}}
@extends('layouts.app')

@section('title', 'Pantau Farm')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/produksi.css') }}?v={{ filemtime(public_path('css/modules/produksi.css')) }}">
@endpush

@php
    $maksMinggu = max(1, (float) $mingguan->max('panen'));
    $adaPuncak = ($puncakMinggu['panen'] ?? 0) > 0;
@endphp

@section('content')
    <x-app-header title="Rangkuman Farm" :subtitle="tanggal_id(today(), true)" />

    {{-- Panen hari ini --}}
    <x-hero-card label="Hasil panen hari ini" :value="angka($hariIni['panen'])" unit="Kg"
                 :trend="$hariIni['panen'] > 0 ? $trenPanen : null" trend-text="vs kemarin"
                 :chip="angka($kumbungAktif).' dari '.angka($totalKumbung).' kumbung aktif'">
        @if ($hariIni['panen'] > 0 && $trenPanen !== null)
            {{ angka($kumbungAktif) }} dari {{ angka($totalKumbung) }} kumbung aktif
        @endif
    </x-hero-card>

    {{-- Peringatan suhu --}}
    @foreach ($kumbungPanas as $c)
        <x-alert-card variant="danger" layout="row"
                      :title="'Suhu '.$c->kumbung?->nama_kumbung.' panas'">
            {{ angka($c->suhu_celsius, 1) }} °C, kelembapan {{ angka($c->kelembapan_persen, 1) }}%,
            dicek pukul {{ jam_id($c->waktu_cek) }}. Belum disiram.
            <x-slot:actions>
                <a href="{{ route('farm.suhu', ['kumbung' => $c->id_kumbung]) }}" class="btn btn--outline btn--sm">Lihat</a>
            </x-slot:actions>
        </x-alert-card>
    @endforeach

    <div class="grid-2">
        <x-stat-card label="Baglog prima" :value="angka($hariIni['bagus'])" :unit="'/ '.angka($hariIni['baru']).' log'"
                     :caption="$hariIni['baru'] > 0 ? 'Afkir '.angka($hariIni['rusak']).' ('.angka($hariIni['persenAfkir'], 1).'%)' : 'Belum ada baglog baru'"
                     :caption-variant="$hariIni['rusak'] > 0 ? 'danger' : 'default'"
                     :badge="$hariIni['efisiensi'] !== null ? angka($hariIni['efisiensi'], 1).'%' : null"
                     :badge-variant="($hariIni['efisiensi'] ?? 100) >= 90 ? 'success' : 'warning'" />
        <x-stat-card label="Iklim kumbung"
                     :value="$cekTerakhir ? angka($cekTerakhir->suhu_celsius, 1).'°C' : '–'"
                     :unit="$cekTerakhir ? angka($cekTerakhir->kelembapan_persen, 1).'%' : null"
                     :caption="$cekTerakhir
                        ? $cekTerakhir->kumbung?->nama_kumbung.', '.jam_id($cekTerakhir->waktu_cek)
                        : 'Belum dicek hari ini'" />
    </div>

    <div class="layout-split">
        <div class="stack">
            {{-- Kepatuhan SOP --}}
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Kepatuhan SOP</h2>
                    <x-badge :variant="$jumlahPatuh === $kepatuhan->count() && $kepatuhan->count() > 0 ? 'success' : 'warning'">
                        {{ $jumlahPatuh }} dari {{ $kepatuhan->count() }} selesai
                    </x-badge>
                </div>
                @if ($kepatuhan->isEmpty())
                    <p class="form-hint">Daftar SOP perawatan belum diisi.</p>
                @else
                    @php
                        // Jadwal mengikuti sesi yang sedang berjalan (jam server), sama dengan halaman Perawatan.
                        $sopEval = app(\App\Services\SopEvaluator::class);
                        $sesiBerjalan = $sopEval->sesiSekarang();
                    @endphp
                    <div class="kepatuhan">
                        @foreach ($kepatuhan as $k)
                            <div class="kepatuhan__item{{ $k['selesai'] ? ' is-selesai' : '' }}">
                                <span class="kepatuhan__name">{{ $k['sop']->nama_sop }}</span>
                                <span class="kepatuhan__meta">
                                    @if ($k['selesai'])
                                        Selesai {{ $k['jam'] ? $k['jam'].' WIB' : '' }}, {{ $k['kumbung'] }} kumbung
                                    @else
                                        Jadwal {{ $sopEval->jadwalSesi($k['sop']->jadwal, $sesiBerjalan) }}
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Sterilisasi & pengecekan --}}
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Sterilisasi dan pengecekan</h2>
                </div>
                <div class="info-list">
                    <div class="info-list__row">
                        <span>Timer sterilisasi</span>
                        <strong>
                            @if (! $sesi)
                                Tidak berjalan
                            @elseif ($sesi->status === 'Dijeda')
                                Dijeda
                            @else
                                @php $s = $sesi->sisaDetik(); @endphp
                                Sisa {{ sprintf('%02d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60) }}
                            @endif
                        </strong>
                    </div>
                    <div class="info-list__row">
                        <span>Kumbung dicek hari ini</span>
                        <strong>{{ angka($jumlahDicek) }} dari {{ angka($totalKumbung) }}</strong>
                    </div>
                    <div class="info-list__row">
                        <span>Perlu disiram</span>
                        <strong>{{ $kumbungPanas->isEmpty() ? 'Tidak ada' : angka($kumbungPanas->count()).' kumbung' }}</strong>
                    </div>
                    <div class="info-list__row">
                        <span>Batas aman</span>
                        <strong>{{ angka($sop->suhuMin()) }}–{{ angka($sop->suhuMax()) }} °C, {{ angka($sop->kelembapanMin()) }}–{{ angka($sop->kelembapanMax()) }}%</strong>
                    </div>
                </div>
            </section>
        </div>

        <div class="stack">
            {{-- Panen 7 hari --}}
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Panen 7 hari terakhir</h2>
                    @if ($adaPuncak)
                        <span class="card__subtitle">Puncak {{ angka($puncakMinggu['panen']) }} Kg ({{ $puncakMinggu['tanggal']->locale('id')->translatedFormat('l') }})</span>
                    @endif
                </div>
                @if (! $adaPuncak)
                    <x-empty-state :image="false" title="Belum ada catatan pada periode ini." />
                @else
                    <div class="panen-minggu">
                        @foreach ($mingguan as $m)
                            <div class="panen-minggu__row{{ $adaPuncak && $m['tanggal']->isSameDay($puncakMinggu['tanggal']) ? ' is-puncak' : '' }}">
                                <span class="panen-minggu__hari">{{ $m['tanggal']->locale('id')->translatedFormat('D, j M') }}</span>
                                <span class="panen-minggu__bar" aria-hidden="true"><span style="width: {{ round($m['panen'] / $maksMinggu * 100, 1) }}%"></span></span>
                                <span class="panen-minggu__nilai">{{ angka($m['panen']) }} Kg</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Lihat detail --}}
            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Lihat detail</h2>
                </div>
                <nav class="detail-links" aria-label="Detail modul Farm">
                    <a href="{{ route('farm.produksi.index') }}">Riwayat panen dan baglog <i data-lucide="chevron-right"></i></a>
                    <a href="{{ route('farm.pengecekan.index') }}">Log suhu dan kelembapan <i data-lucide="chevron-right"></i></a>
                    <a href="{{ route('farm.kukusan.index') }}">Riwayat sterilisasi <i data-lucide="chevron-right"></i></a>
                    <a href="{{ route('farm.perawatan') }}">Checklist perawatan <i data-lucide="chevron-right"></i></a>
                </nav>
            </section>
        </div>
    </div>
@endsection
@extends('layouts.app')

@section('title', 'Suhu & Siram')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pengecekan.css') }}?v={{ filemtime(public_path('css/modules/pengecekan.css')) }}">
@endpush

@php
    $evalSuhu = $sop->evaluasiSuhu(old('suhu_celsius', $suhuAwal));
    $evalLembap = $sop->evaluasiKelembapan(old('kelembapan_persen', $kelembapanAwal));
@endphp

@section('content')
    <x-app-header title="Suhu & Siram" :subtitle="$kumbung->nama_kumbung.', '.tanggal_id(today())">
        <x-slot:actions>@include('farm._partials.tombol-bantuan')</x-slot:actions>
    </x-app-header>

    <x-foto file="foto-kumbung.webp" alt="Bagian dalam kumbung jamur tiram" class="page-banner" :opsional="true" />

    <div class="layout-split">

        <div class="stack">
            @include('farm._partials.pilih-kumbung', ['route' => 'farm.suhu'])

            <form method="POST" action="{{ route('farm.pengecekan.store') }}" class="card form-cek" data-sop-form
                  data-sop='@json($sop->batasUntukJs())'>
                @csrf
                <input type="hidden" name="id_kumbung" value="{{ $kumbung->id }}">

                <div class="form-cek__head">
                    <h2 class="card__title">Catat suhu &amp; kelembapan</h2>
                    <p class="form-cek__note">Isi sesuai angka di alat ukur</p>
                </div>

                @error('id_kumbung')
                    <p class="form-error">{{ $message }}</p>
                @enderror

                <div class="panel-sop">
                    <x-stepper name="suhu_celsius" label="Suhu" unit="°C" class="stepper--panel"
                               :value="$suhuAwal" step="0.5" max="60" inputmode="decimal"
                               :preset="[26, 28, 31]" preset-suffix="°C">
                        <x-slot:badge>
                            <x-badge :variant="$evalSuhu['variant']" data-eval-badge="suhu">{{ $evalSuhu['label'] }}</x-badge>
                        </x-slot:badge>
                    </x-stepper>

                    <x-stepper name="kelembapan_persen" label="Kelembapan" unit="%" class="stepper--panel"
                               :value="$kelembapanAwal" step="1" max="100" inputmode="decimal">
                        <x-slot:badge>
                            <x-badge :variant="$evalLembap['variant']" data-eval-badge="kelembapan">{{ $evalLembap['label'] }}</x-badge>
                        </x-slot:badge>
                    </x-stepper>
                </div>

                <p class="form-hint">
                    Batas aman: suhu {{ angka($sop->suhuMin()) }}–{{ angka($sop->suhuMax()) }} °C,
                    kelembapan {{ angka($sop->kelembapanMin()) }}–{{ angka($sop->kelembapanMax()) }}%.
                </p>

                <x-pill-button icon="save" loading-text="Menyimpan...">Simpan Pengecekan</x-pill-button>
            </form>

            @if ($cekTerakhir && $perluSiram && ! $cekTerakhir->sudah_disiram)
                <x-alert-card variant="danger" eyebrow="Perhatian"
                              :title="'Kumbung Panas (>'.angka($sop->suhuMax()).'°C)'" icon="thermometer-sun">
                    Semprot air kabut sekarang agar jamur tidak layu.
                    Dicek pukul {{ jam_id($cekTerakhir->waktu_cek) }}: {{ angka($cekTerakhir->suhu_celsius, 1) }} °C,
                    kelembapan {{ angka($cekTerakhir->kelembapan_persen, 1) }}%.
                    <x-slot:actions>
                        <form method="POST" action="{{ route('farm.pengecekan.siram', $cekTerakhir) }}">
                            @csrf
                            @method('PATCH')
                            <x-pill-button icon="droplets" loading-text="Menyimpan...">Sudah Disiram</x-pill-button>
                        </form>
                    </x-slot:actions>
                </x-alert-card>
            @elseif ($cekTerakhir && $perluSiram)
                <x-alert-card variant="success" title="Telah Disiram" icon="droplets">
                    {{ $kumbung->nama_kumbung }} disiram pukul {{ jam_id($cekTerakhir->waktu_siram) }}.
                </x-alert-card>
            @elseif ($cekTerakhir)
                <x-alert-card variant="success" title="Kondisi aman" icon="leaf">
                    Dicek pukul {{ jam_id($cekTerakhir->waktu_cek) }}. Belum perlu disiram.
                </x-alert-card>
            @else
                <x-alert-card variant="info" title="Belum dicek hari ini" icon="info">
                    Ukur suhu dan kelembapan {{ $kumbung->nama_kumbung }}, lalu catat di atas.
                </x-alert-card>
            @endif
        </div>

        <div class="stack">
            @include('farm.kukusan._timer', ['sesi' => $sesi])

            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">Semua kumbung hari ini</h2>
                </div>
                <div class="grid-kumbung">
                    @foreach ($gridStatus as $g)
                        <a href="{{ route('farm.suhu', ['kumbung' => $g['kumbung']->id]) }}"
                           class="grid-kumbung__item grid-kumbung__item--{{ $g['status']['kode'] }}{{ $g['kumbung']->id === $kumbung->id ? ' is-active' : '' }}"
                           title="{{ $g['kumbung']->nama_kumbung }}: {{ $g['status']['label'] }}"
                           @if ($g['kumbung']->id === $kumbung->id) aria-current="true" @endif>
                            <strong>{{ preg_replace('/\D/', '', $g['kumbung']->nama_kumbung) ?: $loop->iteration }}</strong>
                            <span>{{ $g['status']['label'] }}</span>
                        </a>
                    @endforeach
                </div>
                <div class="grid-kumbung__legend">
                    <span><i class="swatch swatch--success"></i> Aman / sudah disiram</span>
                    <span><i class="swatch swatch--warning"></i> Perlu disiram</span>
                    <span><i class="swatch swatch--muted"></i> Belum dicek</span>
                </div>
            </section>

            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Catatan hari ini</h2>
                    <a href="{{ route('farm.pengecekan.index', ['id_kumbung' => $kumbung->id]) }}" class="link-more">
                        Riwayat Pengecekan <i data-lucide="chevron-right"></i>
                    </a>
                </div>

                @if ($riwayatHariIni->isEmpty())
                    <x-empty-state icon="thermometer" image="foto-kumbung.webp" image-alt="Kumbung jamur yang belum dicek"
                                   title="Belum ada catatan hari ini.">
                        {{ $kumbung->nama_kumbung }} belum dicek hari ini.
                    </x-empty-state>
                @else
                    <div class="history">
                        @foreach ($riwayatHariIni as $r)
                            @include('farm.pengecekan._item', ['r' => $r])
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/pengecekan.js') }}?v={{ filemtime(public_path('js/modules/pengecekan.js')) }}"></script>
    <script src="{{ asset('js/modules/farm-panduan.js') }}?v={{ filemtime(public_path('js/modules/farm-panduan.js')) }}"></script>
@endpush
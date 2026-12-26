@extends('layouts.app')

@section('title', 'Perawatan Kumbung')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pengecekan.css') }}?v={{ filemtime(public_path('css/modules/pengecekan.css')) }}">
@endpush

@php
    $hari = $kumbung->hariSiklus();
    $subjudul = $kumbung->nama_kumbung.', '.($hari ? 'hari ke-'.$hari.' siklus tumbuh' : 'tanggal siklus belum diisi');
@endphp

@section('content')
    <x-app-header title="Perawatan Kumbung" :subtitle="$subjudul">
        <x-slot:actions>@include('farm._partials.tombol-bantuan')</x-slot:actions>
    </x-app-header>

    <div class="pilih-grid">
        @include('farm._partials.pilih-kumbung', ['route' => 'farm.perawatan', 'tambahan' => ['sesi' => $sesiKe]])

        <form method="GET" action="{{ route('farm.perawatan') }}" data-auto-submit data-no-loading>
            <input type="hidden" name="kumbung" value="{{ $kumbung->id }}">
            <x-segmented name="sesi" label="Sesi" :value="(string) $sesiKe" variant="light" :options="[
                '1' => ['label' => 'Pagi', 'icon' => 'sunrise'],
                '2' => ['label' => 'Sore', 'icon' => 'sunset'],
            ]" />
            <noscript><button type="submit" class="btn btn--outline btn--sm">Tampilkan</button></noscript>
        </form>
    </div>

    @if ($kumbung->status === 'Kosong')
        <x-alert-card variant="info" title="Kumbung ini sedang kosong" icon="info">
            Checklist tetap bisa diisi bila kumbung sedang dibersihkan.
        </x-alert-card>
    @endif

    <div class="grid-2">
        <x-stat-card label="Kondisi rata-rata"
                     :value="$adaKondisi ? angka($suhuRata, 1).'°C' : '–'"
                     :unit="$adaKondisi ? angka($kelembapanRata, 1).'%' : null"
                     :caption="$adaKondisi ? null : 'Belum dicek hari ini'">
            @if ($adaKondisi && $optimal)
                <x-badge variant="success">Status Optimal</x-badge>
            @elseif ($adaKondisi)
                <x-badge variant="danger">Perlu Tindakan</x-badge>
            @endif
        </x-stat-card>

        <x-stat-card label="Tugas selesai"
                     :value="$jumlahSelesai" :unit="'dari '.$totalTugas"
                     :caption="$persenSelesai.'% sudah dikerjakan'"
                     :caption-variant="$persenSelesai === 100 ? 'success' : 'default'" />
    </div>

    @if ($suhuPanas)
        <x-alert-card variant="warning" title="Suhu rata-rata {{ angka($suhuRata, 1) }}°C, di atas ideal" icon="thermometer-sun">
            Dahulukan penyiraman kabut dan buka ventilasi.
        </x-alert-card>
    @elseif (! $adaKondisi)
        <x-alert-card variant="info" title="Suhu belum dicek" icon="info">
            Tugas yang perlu didahulukan baru terlihat setelah suhu {{ $kumbung->nama_kumbung }} dicatat di
            <a href="{{ route('farm.suhu', ['kumbung' => $kumbung->id]) }}">Suhu &amp; Siram</a>.
        </x-alert-card>
    @endif

    <form method="POST" action="{{ route('farm.perawatan.store') }}" class="card checklist" data-checklist-form>
        @csrf
        <input type="hidden" name="id_kumbung" value="{{ $kumbung->id }}">
        <input type="hidden" name="sesi_ke" value="{{ $sesiKe }}">

        <div class="checklist__head">
            <h2 class="card__title">Tugas perawatan</h2>
            <p class="checklist__subtitle">{{ $labelSesi }}, {{ $totalTugas }} tugas. Pilih Selesai untuk yang sudah dikerjakan.</p>
            @unless ($sesiTerbuka)
                <p class="checklist__kunci" data-sesi-terkunci>Bisa diisi mulai {{ $mulaiSesi }}</p>
            @endunless
        </div>

        @if ($errors->has('status') || $errors->has('status.*') || $errors->has('id_kumbung') || $errors->has('sesi_ke'))
            <p class="form-error">
                {{ $errors->first('status') ?: ($errors->first('status.*') ?: ($errors->first('id_kumbung') ?: $errors->first('sesi_ke'))) }}
            </p>
        @endif

        @if ($tugas->isEmpty())
            <x-empty-state icon="clipboard-x" image="foto-baglog.webp" image-alt="Baglog di rak kumbung" title="Belum ada daftar tugas.">
                Daftar tugas perawatan diisi oleh pengelola sistem.
            </x-empty-state>
        @else

            <fieldset class="checklist__isi" @disabled(! $sesiTerbuka)>
            <legend class="sr-only">Status tugas {{ $labelSesi }}</legend>
            <div class="checklist__list">
                @foreach ($tugas as $t)
                    @php
                        $c = $t['checklist'];
                        $status = $c?->status ?? 'Belum';
                    @endphp
                    <div class="tugas{{ $t['prioritas'] ? ' tugas--prioritas' : '' }}">
                        <div class="tugas__text">
                            <h3 class="tugas__name">
                                {{ $t['sop']->nama_sop }}
                                @if ($t['prioritas'])
                                    <x-badge variant="danger">Prioritas</x-badge>
                                @endif
                            </h3>
                            <p class="tugas__desc">{{ $t['sop']->deskripsi }}</p>
                            <p class="tugas__meta">
                                @if ($status === 'Selesai' && $c?->jam_selesai)
                                    Selesai pukul {{ substr($c->jam_selesai, 0, 5) }}
                                @else
                                    Jadwal {{ $t['jadwal'] }}
                                @endif
                            </p>
                        </div>
                        <x-segmented :name="'status['.$t['sop']->id.']'" :value="$status" class="segmented--mini"
                                     :options="['Selesai' => 'Selesai', 'Belum' => 'Belum']"
                                     aria-label="Status {{ $t['sop']->nama_sop }}" />
                    </div>
                @endforeach
            </div>

            <x-pill-button icon="save" loading-text="Menyimpan...">Simpan Checklist</x-pill-button>
            @if (! $sesiTerbuka)
                <p class="form-hint text-center">Bisa diisi mulai {{ $mulaiSesi }}. Setelah jadwal lewat, checklist tetap bisa diisi.</p>
            @elseif ($sudahDisimpan)
                <p class="form-hint text-center">Checklist {{ strtolower($labelSesi) }} hari ini sudah pernah disimpan. Simpan lagi untuk memperbarui.</p>
            @endif
            </fieldset>
        @endif
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/perawatan.js') }}?v={{ filemtime(public_path('js/modules/perawatan.js')) }}"></script>
    <script src="{{ asset('js/modules/farm-panduan.js') }}?v={{ filemtime(public_path('js/modules/farm-panduan.js')) }}"></script>
@endpush
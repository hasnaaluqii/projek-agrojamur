@extends('layouts.app')

@section('title', 'Riwayat Sterilisasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pengecekan.css') }}?v={{ filemtime(public_path('css/modules/pengecekan.css')) }}">
@endpush

@php
    $warnaStatus = ['Berjalan' => 'success', 'Dijeda' => 'warning', 'Selesai' => 'muted', 'Dibatalkan' => 'danger'];
    $durasi = function (int $detik): string {
        $j = intdiv($detik, 3600);
        $m = intdiv($detik % 3600, 60);
        return $j > 0 ? "{$j} jam {$m} menit" : "{$m} menit";
    };
@endphp

@section('content')
    <x-app-header title="Riwayat Sterilisasi" subtitle="Timer Kukusan 8 Jam" />

    <a href="{{ route('farm.suhu') }}" class="link-back"><i data-lucide="arrow-left"></i> Suhu &amp; Siram</a>

    <div class="layout-split">
        <div class="stack">
            @include('farm.kukusan._timer', ['sesi' => $aktif])
        </div>

        <section class="card card--plain">
            <div class="card__head">
                <h2 class="card__title">Sesi Sterilisasi</h2>
                <span class="card__subtitle">{{ angka($riwayat->total()) }} sesi</span>
            </div>

            @if ($riwayat->isEmpty())
                <x-empty-state icon="flame" image="foto-baglog.webp" image-alt="Baglog jamur yang siap disterilisasi"
                               title="Belum ada sesi sterilisasi.">
                    Tekan Mulai pada timer untuk memulai sterilisasi pertama.
                </x-empty-state>
            @else
                <div class="history">
                    @foreach ($riwayat as $s)
                        <x-history-item icon="flame"
                            :variant="$s->status === 'Dibatalkan' ? 'danger' : ($s->status === 'Dijeda' ? 'warning' : 'default')"
                            :title="waktu_id($s->waktu_mulai)"
                            :meta="'Oleh '.($s->pengguna?->nama_lengkap ?? '-').'. Selesai '.($s->waktu_selesai ? 'pukul '.jam_id($s->waktu_selesai) : 'belum').', total jeda '.$durasi($s->total_detik_jeda).'.'">
                            @if ($s->catatan)
                                <p class="sesi-catatan">{{ $s->catatan }}</p>
                            @endif
                            <x-slot:actions>
                                <x-badge :variant="$warnaStatus[$s->status] ?? 'muted'">{{ $s->status }}</x-badge>
                            </x-slot:actions>
                        </x-history-item>
                    @endforeach
                </div>
            @endif

            <div class="mt-2">{{ $riwayat->links() }}</div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/pengecekan.js') }}?v={{ filemtime(public_path('js/modules/pengecekan.js')) }}"></script>
@endpush
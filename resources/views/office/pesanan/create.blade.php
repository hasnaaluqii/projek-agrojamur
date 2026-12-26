@extends('layouts.app')
@section('title', 'Pesanan & Retur')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pesanan.css') }}?v={{ filemtime(public_path('css/modules/pesanan.css')) }}">
@endpush

@section('content')
    <x-app-header title="Pesanan & Retur" :subtitle="'Pesanan WhatsApp, '.tanggal_id(today())" />

    <nav class="tab-nav" aria-label="Pesanan dan retur">
        <a href="{{ route('office.pesanan') }}" class="tab-nav__item is-active" aria-current="page">Pesanan WA</a>
        <a href="{{ route('office.retur.index') }}" class="tab-nav__item">Retur Baglog</a>
    </nav>

    <div class="layout-split">
        {{-- ===== Kolom kiri: form pesanan ===== --}}
        <form method="POST" action="{{ route('office.pesanan.store') }}" class="card form-pesanan">
            @csrf
            <div class="form-pesanan__head">
                <h2 class="card__title">Catat pesanan baru</h2>
                <x-badge variant="wa">WhatsApp</x-badge>
            </div>

            @include('office.pesanan._form', ['hargaAwal' => $hargaAwal])

            <x-pill-button loading-text="Menyimpan...">Simpan Pesanan</x-pill-button>
        </form>

        {{-- ===== Kolom kanan: ringkasan dan pesanan hari ini ===== --}}
        <div class="stack">
            <div class="grid-2">
                <x-stat-card label="Pesanan hari ini" :value="angka($ringkasan['order'])" unit=" order"
                             :caption="angka($ringkasan['kg']).' Kg jamur'" />
                <x-stat-card label="Sudah dibayar" :value="rupiah_singkat($ringkasan['lunas'])"
                             :caption="$ringkasan['belum'] > 0 ? angka($ringkasan['belum']).' belum bayar' : 'Semua lunas'"
                             :caption-variant="$ringkasan['belum'] > 0 ? 'danger' : 'default'" />
            </div>

            @if ($belumLunas > 0)
                <x-alert-card variant="warning" :title="angka($belumLunas).' pesanan belum dibayar'">
                    Tandai Lunas setelah pembayaran diterima agar tercatat sebagai uang masuk.
                    <x-slot:actions>
                        <a href="{{ route('office.pesanan.index', ['status_bayar' => 'Belum']) }}" class="btn btn--outline btn--sm">Lihat</a>
                    </x-slot:actions>
                </x-alert-card>
            @endif

            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Pesanan hari ini</h2>
                    <a href="{{ route('office.pesanan.index') }}" class="link-more">
                        Daftar Pesanan <i data-lucide="chevron-right"></i>
                    </a>
                </div>

                @if ($hariIni->isEmpty())
                    <x-empty-state image="foto-panen.webp" image-alt="Jamur tiram siap kirim" title="Belum ada pesanan hari ini.">
                        Pesanan dari WhatsApp yang dicatat muncul di sini.
                    </x-empty-state>
                @else
                    <div class="history">
                        @foreach ($hariIni as $ps)
                            @include('office.pesanan._item', ['ps' => $ps])
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/pesanan.js') }}?v={{ filemtime(public_path('js/modules/pesanan.js')) }}"></script>
@endpush
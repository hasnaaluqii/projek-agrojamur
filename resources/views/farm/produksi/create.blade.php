{{--
    Layar "Baglog & Panen" (Create pada CRUD Produksi Harian) – Anggota 2.
    Controller: Farm\ProduksiController@create. Semua angka dari database.
--}}
@extends('layouts.app')

@section('title', 'Baglog & Panen')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/produksi.css') }}?v={{ filemtime(public_path('css/modules/produksi.css')) }}">
@endpush

@section('content')
    <x-app-header title="Baglog & Panen" :subtitle="config('agro.nama_unit').', '.tanggal_id(today())"
                  :notif="$adaPeringatan" :notif-href="route('farm.suhu')">
        <x-slot:actions>@include('farm._partials.tombol-bantuan')</x-slot:actions>
    </x-app-header>

    <x-foto file="foto-panen.webp" alt="Jamur tiram hasil panen di kumbung Pabuaran" class="page-banner" :opsional="true" />

    {{-- Ringkasan hari ini --}}
    <x-hero-card label="Panen hari ini" :value="angka($hariIni['panen'])" unit="Kg"
                 :trend="$hariIni['panen'] > 0 ? $trenPanen : null" trend-text="dari kemarin"
                 :chip="$hariIni['panen'] > 0 && $kemarinKosong ? 'Data pertama hari ini' : null" />

    <div class="grid-2">
        <x-stat-card label="Baglog baru" :value="angka($hariIni['baru'])" caption="Pcs tersusun" />
        <x-stat-card label="Baglog bagus" :value="angka($hariIni['bagus'])" caption="Kondisi prima"
                     :badge="$hariIni['efisiensi'] !== null ? angka($hariIni['efisiensi'], 1).'%' : null"
                     :badge-variant="($hariIni['efisiensi'] ?? 100) >= 90 ? 'success' : 'warning'" />
    </div>

    <div class="layout-split">
        {{-- ===== Kolom kiri: form input harian ===== --}}
        <div class="stack">
            <form method="POST" action="{{ route('farm.produksi.store') }}" class="card form-produksi">
                @csrf
                <div class="form-produksi__head">
                    <h2 class="card__title">Input harian petani</h2>
                    <span class="form-produksi__note">Input manual</span>
                </div>

                <x-stepper name="jumlah_baglog_baru" label="Buat baglog baru" hint="Satuan kantong bibit"
                           :value="0" max="100000" />

                <x-stepper name="jumlah_baglog_rusak" label="Baglog rusak" hint="Terkontaminasi atau busuk"
                           :value="0" max="100000">
                    <x-slot:badge><x-badge variant="afkir">Afkir</x-badge></x-slot:badge>
                </x-stepper>
                <x-stepper name="berat_panen_kg" label="Input panen" unit="Kg" hint="Jamur tiram siap kirim"
                           :value="0" step="0.5" max="100000" inputmode="decimal"
                           :quick="[5, 10, 25]" quick-suffix=" kg" />

                <x-pill-button icon="save" loading-text="Menyimpan...">Simpan Data Panen</x-pill-button>
            </form>

            @include('farm.produksi._bahan', ['bahan' => $bahan, 'inputId' => 'jumlah_baglog_baru'])
        </div>

        {{-- ===== Kolom kanan: riwayat hari ini ===== --}}
        <section class="card card--plain">
            <div class="card__head">
                <h2 class="card__title">Catatan hari ini</h2>
                <a href="{{ route('farm.produksi.index') }}" class="link-more">
                    Riwayat Produksi <i data-lucide="chevron-right"></i>
                </a>
            </div>

            @if ($riwayatHariIni->isEmpty())
                <x-empty-state image="foto-baglog.webp" image-alt="Baglog di rak kumbung" title="Belum ada catatan hari ini.">
                    Catatan panen dan baglog hari ini muncul di sini setelah disimpan.
                </x-empty-state>
            @else
                <div class="history">
                    @foreach ($riwayatHariIni as $p)
                        @include('farm.produksi._item', ['p' => $p])
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/produksi.js') }}?v={{ filemtime(public_path('js/modules/produksi.js')) }}"></script>
    <script src="{{ asset('js/modules/farm-panduan.js') }}?v={{ filemtime(public_path('js/modules/farm-panduan.js')) }}"></script>
@endpush
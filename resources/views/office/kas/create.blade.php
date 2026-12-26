{{--
    Layar "Pencatatan Uang Keluar" (Create pada CRUD Transaksi Kas) - Anggota 5.
    Controller: Office\TransaksiKasController@create. Role: office, owner. --}}
@extends('layouts.app')

@section('title', 'Catat Uang Keluar')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/kas-stok.css') }}?v={{ filemtime(public_path('css/modules/kas-stok.css')) }}">
@endpush
@section('content')
    <x-app-header title="Catat Uang Keluar" :subtitle="tanggal_id(today())" badge="Kas Operasional" />

    <div class="layout-split">
        <form method="POST" action="{{ route('office.kas.store') }}" class="card form-stack">
            @csrf
            <div class="card__head">
                <h2 class="card__title">Pengeluaran baru</h2>
            </div>

            @include('office.kas._form', ['kategori' => $kategori])

            <x-pill-button loading-text="Menyimpan...">Simpan Pengeluaran</x-pill-button>
        </form>

        <section class="card card--plain">
            <div class="card__head">
                <h2 class="card__title">Riwayat hari ini</h2>
                <a href="{{ route('office.kas.index') }}" class="link-more">
                    Riwayat Kas <i data-lucide="chevron-right"></i>
                </a>
            </div>

            <div class="total-hari">
                <strong>{{ rupiah($totalHariIni) }}</strong>
                <span>Total keluar, {{ angka($hariIni->count()) }} transaksi</span>
            </div>

            @if ($hariIni->isEmpty())
                <x-empty-state title="Belum ada pengeluaran hari ini.">
                    Pengeluaran yang dicatat muncul di sini.
                </x-empty-state>
            @else
                <div class="history">
                    @foreach ($hariIni as $kas)
                        @include('office.kas._item', ['kas' => $kas])
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
@push('scripts')
    <script src="{{ asset('js/modules/kas-stok.js') }}?v={{ filemtime(public_path('js/modules/kas-stok.js')) }}" defer></script>
@endpush
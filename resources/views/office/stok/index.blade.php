
{{--
    Layar "Stok Gudang" - Anggota 5.
    Kartu stok per bahan (Aman / Menipis), peringatan menipis, Catat Bahan Masuk, bahan masuk terbaru.
    Controller: Office\BahanController@index. Role: office, owner.
--}}
@extends('layouts.app')
@section('title', 'Stok Gudang')
 
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/kas-stok.css') }}?v={{ filemtime(public_path('css/modules/kas-stok.css')) }}">
@endpush
 
@section('content')
    <x-app-header title="Stok Gudang Bahan" :subtitle="tanggal_id(today())" badge="Bagian Kantor" />
 
    @foreach ($menipis as $b)
        <x-alert-card variant="warning" :title="'Stok '.$b->nama_bahan.' menipis'">
            Sisa {{ angka($b->stok_saat_ini) }} {{ $b->satuan }}, batas minimum {{ angka($b->batas_minimum) }} {{ $b->satuan }}.
            <x-slot:actions>
                <a href="{{ wa_link(config('agro.wa_supplier'), 'Halo, kami ingin memesan '.$b->nama_bahan.' untuk '.config('agro.nama_usaha').'.') }}"
                   class="btn btn--amber btn--sm" target="_blank" rel="noopener">Pesan</a>
            </x-slot:actions>
        </x-alert-card>
    @endforeach
 
    <div class="layout-split">
        <section class="stack">
            <div class="row-wrap">
                <div>
                    <h2 class="card__title">Inventaris bahan mentah</h2>
                    <span class="card__subtitle">Total {{ angka($bahan->count()) }} komoditas</span>
                </div>
                <a href="{{ route('office.stok.riwayat') }}" class="link-more">Riwayat Stok <i data-lucide="chevron-right"></i></a>
            </div>
 
            @if ($bahan->isEmpty())
                <x-empty-state title="Belum ada data bahan.">Data bahan dibuat dari seeder data master.</x-empty-state>
            @else
                <div class="stok-grid">
                    @foreach ($bahan as $b)
                        @php $masukMinggu = (float) ($masukMingguIni[$b->id] ?? 0); @endphp
                        <article class="card stok-kartu{{ $b->isMenipis() ? ' card--danger' : '' }}">
                            <div class="stok-kartu__atas">
                                <span class="stok-kartu__nama">{{ $b->nama_bahan }}</span>
                                <x-badge :variant="$b->isMenipis() ? 'danger' : 'success'">{{ $b->statusStok() }}</x-badge>
                            </div>
                            <span class="stok-kartu__angka">{{ angka($b->stok_saat_ini) }}<small>{{ $b->satuan }}</small></span>
                            <span class="stok-kartu__meta">Batas minimum {{ angka($b->batas_minimum) }} {{ $b->satuan }}, takaran {{ angka($b->takaran_per_baglog) }} {{ $b->satuan }}/baglog</span>
                            @if ($masukMinggu > 0)
                                <span class="stok-kartu__masuk">+ {{ angka($masukMinggu) }} {{ $b->satuan }} minggu ini</span>
                            @endif
                            @if (auth()->user()->isOwner())
                                <a href="{{ route('office.bahan.edit', $b) }}" class="link-more stok-kartu__aksi">Atur batas dan takaran <i data-lucide="chevron-right"></i></a>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
 
        <div class="stack">
            <form method="POST" action="{{ route('office.stok.masuk.store') }}" class="card form-stack" enctype="multipart/form-data">
                @csrf
                <div class="card__head">
                    <h2 class="card__title">Catat bahan masuk</h2>
                    <x-badge variant="muted">Input Manual</x-badge>
                </div>
 
                @include('office.stok._form-masuk', ['bahan' => $bahan])
 
                <x-pill-button loading-text="Menyimpan...">+ Tambah Stok</x-pill-button>
            </form>
 
            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Bahan masuk terbaru</h2>
                    <a href="{{ route('office.stok.riwayat') }}" class="link-more">Riwayat <i data-lucide="chevron-right"></i></a>
                </div>
                @if ($terbaru->isEmpty())
                    <x-empty-state title="Belum ada bahan masuk.">Bahan yang dicatat masuk muncul di sini.</x-empty-state>
                @else
                    <div class="history">
                        @foreach ($terbaru as $m)
                            @include('office.stok._item-masuk', ['m' => $m])
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
 
@push('scripts')
    <script src="{{ asset('js/modules/kas-stok.js') }}?v={{ filemtime(public_path('js/modules/kas-stok.js')) }}" defer></script>
@endpush
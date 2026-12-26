@extends('layouts.app')

@section('title', 'Daftar Pesanan')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pesanan.css') }}?v={{ filemtime(public_path('css/modules/pesanan.css')) }}">
@endpush

@php $adaFilter = (bool) array_filter($filter, fn ($v) => trim((string) $v) !== ''); @endphp

@section('content')
    <x-app-header title="Daftar Pesanan" subtitle="Riwayat pesanan WhatsApp" />

    <div class="row-wrap">
        <a href="{{ route('office.pesanan') }}" class="link-back">
            <i data-lucide="arrow-left"></i> Pesanan &amp; Retur
        </a>
        <x-pill-button :block="false" size="sm" :href="route('office.pesanan')">Tambah Pesanan</x-pill-button>
    </div>

    <form method="GET" action="{{ route('office.pesanan.index') }}" class="filter-bar" data-no-loading>
        <div class="form-group filter-bar__wide">
            <label class="form-label" for="f_q">Cari nama pembeli</label>
            <input type="search" id="f_q" name="q" maxlength="100" class="form-control @error('q') is-invalid @enderror"
                   value="{{ $filter['q'] ?? '' }}" placeholder="Contoh: Bu Dewi">
            @error('q') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="f_tanggal">Tanggal</label>
            <input type="date" id="f_tanggal" name="tanggal" class="form-control @error('tanggal') is-invalid @enderror"
                   value="{{ $filter['tanggal'] ?? '' }}" max="{{ today()->toDateString() }}">
            @error('tanggal') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="f_status">Status bayar</label>
            <select id="f_status" name="status_bayar" class="form-control @error('status_bayar') is-invalid @enderror">
                <option value="">Semua status</option>
                @foreach (['Lunas' => 'Lunas', 'Belum' => 'Belum bayar'] as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(($filter['status_bayar'] ?? '') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
            @error('status_bayar') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="filter-bar__actions">
            <button type="submit" class="btn btn--outline btn--sm">Tampilkan</button>
            @if ($adaFilter)
                <a href="{{ route('office.pesanan.index') }}" class="btn btn--ghost btn--sm">Hapus filter</a>
            @endif
        </div>
    </form>

    <section class="card card--plain">
        <div class="card__head">
            <h2 class="card__title">{{ $adaFilter ? 'Total hasil filter' : 'Total semua pesanan' }}</h2>
            <span class="card__subtitle">{{ angka($total['jumlah']) }} pesanan</span>
        </div>
        <div class="ringkas">
            <div class="ringkas__item"><span class="ringkas__label">Jamur</span><span class="ringkas__value">{{ angka($total['kg']) }} Kg</span></div>
            <div class="ringkas__item"><span class="ringkas__label">Nilai pesanan</span><span class="ringkas__value">{{ rupiah($total['nilai']) }} </span></div>
            <div class="ringkas__item"><span class="ringkas__label">Sudah lunas</span><span class="ringkas__value">{{ rupiah($total['lunas']) }}</span> </div>
            <div class="ringkas__item"><span class="ringkas__label">Belum dibayar</span>
                <span class="ringkas__value{{ $total['belum'] > 0 ? ' ringkas__value--danger' : '' }}">{{ rupiah($total['belum']) }}</span></div>
        </div>
    </section>

    <section class="card card--plain">
        <div class="card__head">
            <h2 class="card__title">Daftar pesanan</h2>
            <span class="card__subtitle">Ketuk nama untuk detail dan retur</span>
        </div>

        @if ($data->isEmpty())
            <x-empty-state image="foto-panen.webp" image-alt="Jamur tiram siap kirim"
                           :title="$adaFilter ? 'Data tidak ditemukan.' : 'Belum ada catatan pada periode ini.'">
                @if ($adaFilter)
                    Coba ganti kata kunci, tanggal, atau status bayar.
                @else
                    Pesanan muncul di sini setelah dicatat di tab Pesanan WA.
                @endif
            </x-empty-state>
        @else
            <div class="history">
                @foreach ($data as $ps)
                    @include('office.pesanan._item', ['ps' => $ps, 'denganTanggal' => true])
                @endforeach
            </div>
        @endif
    </section>

    {{ $data->links() }}
@endsection
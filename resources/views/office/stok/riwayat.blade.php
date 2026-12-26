{{--
    Riwayat pergerakan stok - Anggota 5.
    Gabungan bahan_masuk (masuk) dan pemakaian_bahan (keluar otomatis dari produksi),
    filter bahan dan rentang tanggal.
--}}
@extends('layouts.app')

@section('title', 'Riwayat Stok')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/kas-stok.css') }}?v={{ filemtime(public_path('css/modules/kas-stok.css')) }}">
@endpush
@php $adaFilter = (bool) array_filter($filter, fn ($v) => trim((string) $v) !== ''); @endphp

@section('content')
    <x-app-header title="Riwayat Stok" subtitle="Bahan masuk dan pemakaian produksi" badge="Bagian Kantor" />

    <a href="{{ route('office.stok') }}" class="link-back">
        <i data-lucide="arrow-left"></i> Stok Gudang
    </a>

    <form method="GET" action="{{ route('office.stok.riwayat') }}" class="filter-bar" data-no-loading>
        <div class="form-group filter-bar__wide">
            <label class="form-label" for="f_bahan">Bahan</label>
            <select id="f_bahan" name="bahan" class="form-control @error('bahan') is-invalid @enderror">
                <option value="">Semua bahan</option>
                @foreach ($bahan as $b)
                    <option value="{{ $b->id }}" @selected((string) ($filter['bahan'] ?? '') === (string) $b->id)>{{ $b->nama_bahan }}</option>
                @endforeach
            </select>
            @error('bahan') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="f_dari">Dari tanggal</label>
            <input type="date" id="f_dari" name="tanggal_dari" class="form-control @error('tanggal_dari') is-invalid @enderror"
                   value="{{ $filter['tanggal_dari'] ?? '' }}" max="{{ today()->toDateString() }}">
            @error('tanggal_dari') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="f_sampai">Sampai tanggal</label>
            <input type="date" id="f_sampai" name="tanggal_sampai" class="form-control @error('tanggal_sampai') is-invalid @enderror"
                   value="{{ $filter['tanggal_sampai'] ?? '' }}" max="{{ today()->toDateString() }}">
            @error('tanggal_sampai') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="filter-bar__actions">
            <button type="submit" class="btn btn--outline btn--sm">Tampilkan</button>
            @if ($adaFilter)
                <a href="{{ route('office.stok.riwayat') }}" class="btn btn--ghost btn--sm">Hapus filter</a>
            @endif
        </div>
    </form>

    <section class="card card--plain">
        <div class="card__head">
            <h2 class="card__title">{{ $adaFilter ? 'Total hasil filter' : 'Total semua pergerakan' }}</h2>
            <span class="card__subtitle">{{ angka($total['jumlah']) }} catatan</span>
        </div>
        @if ($satuan)
            <div class="ringkas">
                <div class="ringkas__item"><span class="ringkas__label">Masuk</span><span class="ringkas__value">{{ angka($total['masuk']) }} {{ $satuan }}</span></div>
                <div class="ringkas__item"><span class="ringkas__label">Keluar</span><span class="ringkas__value ringkas__value--danger">{{ angka($total['keluar']) }} {{ $satuan }}</span> </div>
            </div>
        @else
            <p class="form-hint">Pilih satu bahan untuk melihat total masuk dan keluar dalam satuannya.</p>
        @endif
    </section>

    <section class="card card--plain">
        <div class="card__head">
            <h2 class="card__title">Pergerakan stok</h2>
        </div>

        @if ($data->isEmpty())
            <x-empty-state :title="$adaFilter ? 'Data tidak ditemukan.' : 'Belum ada catatan pada periode ini.'">
                @if ($adaFilter)
                    Coba ganti bahan atau rentang tanggal.
                @else
                    Bahan masuk dan pemakaian produksi muncul di sini.
                @endif
            </x-empty-state>
        @else
            <div class="history">
                @foreach ($data as $row)
                    @php
                        $b = $bahan[$row->id_bahan] ?? null;
                        $masuk = $row->arah === 'Masuk';
                        $waktu = \Illuminate\Support\Carbon::parse($row->waktu);
                        $meta = ($masuk ? waktu_id($waktu) : tanggal_id($waktu)).', oleh '.($pengguna[$row->id_pengguna] ?? '-');
                        $nilai = ($masuk ? '+ ' : '- ').angka($row->jumlah).' '.($b?->satuan ?? '');
                    @endphp
                    <x-history-item :title="$b?->nama_bahan ?? '-'" :meta="$meta" :value="$nilai" :value-class="$masuk ? 'is-masuk' : 'is-keluar'">
                        <div class="badge-row">
                            @include('office.stok._nota', ['path' => $row->foto_nota, 'judul' => $b?->nama_bahan])
                            <x-badge :variant="$masuk ? 'success' : 'muted'"> {{ $masuk ? 'Bahan masuk' : 'Pemakaian produksi' }}</x-badge>
                        </div>
                    </x-history-item>
                @endforeach
            </div>
        @endif
    </section>

    {{ $data->links() }}
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/kas-stok.js') }}?v={{ filemtime(public_path('js/modules/kas-stok.js')) }}" defer></script>
@endpush
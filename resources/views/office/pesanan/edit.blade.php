@extends('layouts.app')

@section('title', 'Ubah Pesanan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/modules/pesanan.css') }}?v={{ filemtime(public_path('css/modules/pesanan.css')) }}">
@endpush

@section('content')
    <x-app-header title="Ubah Pesanan"
                  :subtitle="tanggal_id($pesanan->tanggal_pesan).', dicatat '.($pesanan->pengguna?->namaDepan() ?? '-')" />

    <form method="POST" action="{{ route('office.pesanan.update', $pesanan) }}" class="stack">
        @csrf
        @method('PUT')

        <div class="layout-split">
            <section class="card form-pesanan">
                <div class="form-group">
                    <label class="form-label" for="tanggal_pesan">Tanggal dan jam pesan</label>
                    <input type="datetime-local" id="tanggal_pesan" name="tanggal_pesan"
                           class="form-control @error('tanggal_pesan') is-invalid @enderror"
                           value="{{ old('tanggal_pesan', $pesanan->tanggal_pesan->format('Y-m-d\TH:i')) }}"
                           max="{{ now()->format('Y-m-d\TH:i') }}" required>
                    @error('tanggal_pesan') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                @include('office.pesanan._form', ['pesanan' => $pesanan, 'hargaAwal' => (int) config('agro.harga_jamur_per_kg')])
            </section>

            <section class="card card--plain">
                <div class="card__head">
                    <h2 class="card__title">Yang terjadi saat disimpan</h2>
                </div>
                <div class="info-list">
                    <div class="info-list__row"><span>Status sekarang</span> <strong>{{ $pesanan->status_bayar === 'Lunas' ? 'Lunas' : 'Belum bayar' }} </strong></div>
                    <div class="info-list__row"><span>Uang masuk tercatat</span><strong>{{ $pesanan->transaksiKas ? rupiah($pesanan->transaksiKas->nominal) : 'Belum ada' }}</strong></div>
                    @if ($sudahRetur > 0)
                        <div class="info-list__row"><span>Sudah diretur</span><strong>{{ angka($sudahRetur) }} Kg</strong></div>
                    @endif
                </div>
                <p class="form-hint">Belum ke Lunas: uang masuk dicatat. Lunas ke Belum: uang masuk dihapus. Tetap Lunas: nominal uang masuk mengikuti total baru.</p>
                @if ($sudahRetur > 0)
                    <p class="form-hint">Jumlah jamur tidak boleh kurang dari {{ angka($sudahRetur) }} Kg yang sudah diretur.</p>
                @endif
            </section>
        </div>

        <div class="form-actions">
            <x-pill-button variant="outline" :href="route('office.pesanan.show', $pesanan)">Batal</x-pill-button>
            <x-pill-button loading-text="Menyimpan...">Simpan Perubahan</x-pill-button>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/modules/pesanan.js') }}?v={{ filemtime(public_path('js/modules/pesanan.js')) }}"></script>
@endpush
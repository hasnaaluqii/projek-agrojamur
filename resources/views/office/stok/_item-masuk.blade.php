{{--
    Satu baris bahan masuk terbaru - Anggota 5.
    Data: $m (BahanMasuk dengan relasi bahan, pengguna, transaksiKas)
--}}
@php
    $judul = $m->bahan?->nama_bahan ?? '-';
    $meta = waktu_id($m->tanggal_masuk).', oleh '.($m->pengguna?->nama_lengkap ?? '-');
@endphp

<x-history-item :title="$judul" :meta="$meta" :value="'+ '.angka($m->jumlah).' '.$m->bahan?->satuan" value-class="is-masuk">
    @if ($m->transaksiKas || $m->foto_nota)
        <div class="badge-row">
            @include('office.stok._nota', ['path' => $m->foto_nota, 'judul' => $judul])
            @if ($m->transaksiKas)
                <x-badge variant="muted">Pengeluaran {{ rupiah($m->transaksiKas->nominal) }}</x-badge>
            @endif
        </div>
    @endif

    <x-slot:actions>
        <a href="{{ route('office.stok.masuk.edit', $m) }}" class="icon-btn" aria-label="Ubah bahan masuk {{ $judul }}" title="Ubah">
            <i data-lucide="pencil"></i>
        </a>
        <form method="POST" action="{{ route('office.stok.masuk.destroy', $m) }}"
              data-confirm="Bahan masuk {{ $judul }} {{ angka($m->jumlah) }} {{ $m->bahan?->satuan }} akan dihapus. Stok dikurangi{{ $m->transaksiKas ? ' dan pengeluaran '.rupiah($m->transaksiKas->nominal).' ikut dihapus' : '' }}."
              data-confirm-title="Hapus bahan masuk?" data-confirm-button="Ya, hapus" data-confirm-variant="danger">
            @csrf
            @method('DELETE')
            <button type="submit" class="icon-btn icon-btn--danger" aria-label="Hapus bahan masuk {{ $judul }}" title="Hapus">
                <i data-lucide="trash-2"></i>
            </button>
        </form>
    </x-slot:actions>
</x-history-item>
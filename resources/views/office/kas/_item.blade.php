{{--
    Satu baris transaksi kas (layar Catat Uang Keluar dan Riwayat Kas) - Anggota 5.
    Data: $kas (TransaksiKas dengan relasi pengguna, pesanan, bahanMasuk.bahan), $denganTanggal (opsional)
    Kas otomatis (dari pesanan atau bahan masuk) hanya bisa dilihat: tidak ada tombol ubah/hapus.
--}}
@php
    $masuk = $kas->jenis_arus === 'Masuk';
    $judul = $kas->keterangan ?: $kas->kategori;
    $waktu = ($denganTanggal ?? false) ? waktu_id($kas->waktu_transaksi) : 'Pukul '.jam_id($kas->waktu_transaksi);
    $meta = $waktu.', '.$kas->kategori.', oleh '.($kas->pengguna?->nama_lengkap ?? '-');
    $nilai = ($masuk ? '+ ' : '- ').rupiah($kas->nominal);
    $manual = ! $kas->isOtomatisDariPesanan() && $kas->id_bahan_masuk === null;
@endphp

<x-history-item :title="$judul" :meta="$meta" :value="$nilai" :value-class="$masuk ? 'is-masuk' : 'is-keluar'">
    <div class="badge-row">
        <x-badge :variant="$masuk ? 'success' : 'danger'">{{ $masuk ? 'Uang masuk' : 'Uang keluar' }}</x-badge>
        @if ($kas->isOtomatisDariPesanan())
            <a href="{{ route('office.pesanan.show', $kas->id_pesanan) }}"> <x-badge variant="muted">Otomatis dari pesanan</x-badge></a>
        @elseif ($kas->id_bahan_masuk !== null)
            <a href="{{ route('office.stok') }}"><x-badge variant="muted">Dari bahan masuk</x-badge></a>
        @endif
    </div>

    @if ($manual)
        <x-slot:actions>
            <a href="{{ route('office.kas.edit', ['kas' => $kas] + array_filter(request()->only(['tanggal', 'jenis_arus', 'kategori', 'page']))) }}" class="icon-btn" aria-label="Ubah transaksi {{ $judul }}" title="Ubah">
                <i data-lucide="pencil"></i>
            </a>
            <form method="POST" action="{{ route('office.kas.destroy', $kas) }}"
                  data-confirm="Transaksi {{ $kas->kategori }} {{ rupiah($kas->nominal) }} ({{ waktu_id($kas->waktu_transaksi) }}) akan dihapus."
                  data-confirm-title="Hapus transaksi?" data-confirm-button="Ya, hapus" data-confirm-variant="danger">
                @csrf
                @method('DELETE')
                <button type="submit" class="icon-btn icon-btn--danger" aria-label="Hapus transaksi {{ $judul }}" title="Hapus">
                    <i data-lucide="trash-2"></i>
                </button>
            </form>
        </x-slot:actions>
    @endif
</x-history-item>
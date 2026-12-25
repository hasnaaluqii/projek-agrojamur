{{--
    Satu baris riwayat produksi (dipakai layar Baglog & Panen dan Riwayat Produksi).
    Data: $p (ProduksiHarian dengan relasi pengguna), $denganTanggal (opsional)
--}}
@php
    $bagian = [];
    if ((float) $p->berat_panen_kg > 0) { $bagian[] = 'Panen '.angka($p->berat_panen_kg).' Kg'; }
    if ($p->jumlah_baglog_baru > 0) { $bagian[] = angka($p->jumlah_baglog_baru).' baglog baru'; }
    if ($p->jumlah_baglog_rusak > 0) { $bagian[] = angka($p->jumlah_baglog_rusak).' rusak'; }
    $judul = $bagian ? implode(', ', $bagian) : 'Tanpa nilai';

    $petugas = $p->pengguna?->nama_lengkap ?? '-';
    $meta = ($denganTanggal ?? false)
        ? tanggal_id($p->tanggal).', dicatat '.$petugas.' pukul '.jam_id($p->created_at)
        : $petugas.', pukul '.jam_id($p->created_at);
    $efisiensi = $p->efisiensi();
@endphp

<x-history-item :title="$judul" :meta="$meta">
    @if ($efisiensi !== null || $p->jumlah_baglog_rusak > 0)
        <div class="badge-row">
            @if ($efisiensi !== null)
                <x-badge :variant="$efisiensi >= 90 ? 'success' : 'warning'">Efisiensi {{ angka($efisiensi, 1) }}%</x-badge>
            @endif
            @if ($p->jumlah_baglog_rusak > 0)
                <x-badge variant="afkir">Afkir {{ angka($p->jumlah_baglog_rusak) }}</x-badge>
            @endif
        </div>
    @endif

    <x-slot:actions>
        <a href="{{ route('farm.produksi.edit', ['produksi' => $p] + request()->only(['tanggal_dari', 'tanggal_sampai', 'page'])) }}"
           class="icon-btn" aria-label="Ubah data produksi {{ tanggal_id($p->tanggal) }}" title="Ubah">
            <i data-lucide="pencil"></i>
        </a>
        <form method="POST" action="{{ route('farm.produksi.destroy', $p) }}"
              data-confirm="Data produksi {{ tanggal_id($p->tanggal) }} ({{ $judul }}) akan dihapus. Stok bahan yang terpakai dikembalikan ke gudang."
              data-confirm-title="Hapus data produksi?" data-confirm-button="Ya, hapus" data-confirm-variant="danger">
            @csrf
            @method('DELETE')
            <button type="submit" class="icon-btn icon-btn--danger" aria-label="Hapus data produksi {{ tanggal_id($p->tanggal) }}" title="Hapus">
                <i data-lucide="trash-2"></i>
            </button>
        </form>
    </x-slot:actions>
</x-history-item>
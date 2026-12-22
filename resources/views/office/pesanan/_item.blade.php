@php
    $judul = $ps->nama_pembeli.', '.angka($ps->jumlah_kg).' Kg';
    $metode = $ps->metode_kirim === 'Gojek Grab' ? 'Gojek/Grab' : $ps->metode_kirim;
    $waktu = ($denganTanggal ?? false) ? waktu_id($ps->tanggal_pesan) : 'Pukul '.jam_id($ps->tanggal_pesan);
    $meta = $waktu.', '.$metode.', oleh '.($ps->pengguna?->nama_lengkap ?? '-');
@endphp

<x-history-item :title="$judul" :meta="$meta" :value="rupiah($ps->total_harga)" :href="route('office.pesanan.show', $ps)">
    <div class="badge-row">
        <x-badge :variant="$ps->status_bayar === 'Lunas' ? 'success' : 'warning'">{{ $ps->status_bayar === 'Lunas' ? 'Lunas' : 'Belum bayar' }}</x-badge>
        <x-badge variant="wa">WhatsApp</x-badge>
        @if (($ps->retur_count ?? 0) > 0)
            <x-badge variant="muted">Ada retur</x-badge>
        @endif
    </div>

    <x-slot:actions>
        <a href="{{ route('office.pesanan.edit', $ps) }}"
           class="icon-btn" aria-label="Ubah pesanan {{ $ps->nama_pembeli }}" title="Ubah">
            <i data-lucide="pencil"></i>
        </a>
        <form method="POST" action="{{ route('office.pesanan.destroy', $ps) }}"
              data-confirm="Pesanan {{ $judul }} ({{ waktu_id($ps->tanggal_pesan) }}) akan dihapus beserta kas masuknya."
              data-confirm-title="Hapus pesanan?" data-confirm-button="Ya, hapus" data-confirm-variant="danger">
            @csrf
            @method('DELETE')
            <button type="submit" class="icon-btn icon-btn--danger" aria-label="Hapus pesanan {{ $ps->nama_pembeli }}" title="Hapus">
                <i data-lucide="trash-2"></i>
            </button>
        </form>
    </x-slot:actions>
</x-history-item>